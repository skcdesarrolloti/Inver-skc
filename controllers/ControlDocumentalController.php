<?php
declare(strict_types=1);

class ControlDocumentalController extends BaseController
{
    private ControlDocumental $model;
    private FirmaDigital $firmaDigitalModel;
    private FirmaDigitalGateway $firmaGateway;

    public function __construct()
    {
        $this->model = new ControlDocumental();
        $this->firmaDigitalModel = new FirmaDigital();
        $this->firmaGateway = new FirmaDigitalGateway();
    }

    public function index(): void
    {
        requerir_autenticacion();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validarPostYCsrf('control-documental-pagare')) {
                return;
            }
            $this->procesarAccion((string)($_POST['accion_documental'] ?? ''));
        }

        $filtros = [
            'estado' => trim((string)($_GET['estado'] ?? '')),
            'estado_juridico' => trim((string)($_GET['estado_juridico'] ?? '')),
            'filtro_rapido' => trim((string)($_GET['filtro_rapido'] ?? '')),
            'semaforo' => trim((string)($_GET['semaforo'] ?? '')),
            'credito_id' => (int)numero_seguro($_GET['credito_id'] ?? 0),
        ];

        $creditos = $this->model->obtenerCreditosDisponibles();
        $expedientes = $this->model->obtenerExpedientes($filtros);

        $hojasPermitidas = ['resumen', 'crear', 'expediente', 'checklist', 'cargue', 'historial', 'reportes'];
        $hojaActiva = trim((string)($_GET['hoja'] ?? 'resumen'));
        if (!in_array($hojaActiva, $hojasPermitidas, true)) {
            $hojaActiva = 'resumen';
        }

        $expedienteId = (int)numero_seguro($_GET['expediente_id'] ?? 0);
        if ($expedienteId <= 0 && !empty($expedientes)) {
            $expedienteId = (int)$expedientes[0]['id'];
        }

        $expedienteSeleccionado = $expedienteId > 0 ? $this->model->obtenerExpedientePorId($expedienteId) : null;
        if ($expedienteSeleccionado === null && in_array($hojaActiva, ['expediente', 'checklist', 'cargue', 'historial'], true)) {
            $hojaActiva = 'resumen';
        }

        $checklist = $expedienteSeleccionado ? $this->model->obtenerChecklistExpediente((int)$expedienteSeleccionado['id']) : [];
        $documentosExpediente = $expedienteSeleccionado ? $this->model->obtenerDocumentosPorExpediente((int)$expedienteSeleccionado['id']) : [];
        $historialExpediente = $expedienteSeleccionado ? $this->model->obtenerHistorialExpediente((int)$expedienteSeleccionado['id']) : [];
        $solicitudesFirmaPorDocumento = !empty($documentosExpediente)
            ? $this->firmaDigitalModel->obtenerUltimasSolicitudesPorDocumentos(array_column($documentosExpediente, 'id'))
            : [];

        $this->render('control_documental/index', [
            'tituloPagina' => 'Control documental de pagares',
            'rutaActiva' => 'control-documental-pagare',
            'hojaActiva' => $hojaActiva,
            'filtros' => $filtros,
            'creditos' => $creditos,
            'codeudoresPorCliente' => $this->model->obtenerCodeudoresPorClienteMap(),
            'expedientes' => $expedientes,
            'expedienteSeleccionado' => $expedienteSeleccionado,
            'checklist' => $checklist,
            'documentosExpediente' => $documentosExpediente,
            'historialExpediente' => $historialExpediente,
            'solicitudesFirmaPorDocumento' => $solicitudesFirmaPorDocumento,
            'firmaDigitalCfg' => $this->firmaGateway->obtenerResumenConfiguracion(),
            'estadosFirmaDigital' => $this->firmaDigitalModel->obtenerEstados(),
            'reportes' => $this->model->obtenerReportes(),
            'estadosExpediente' => $this->model->obtenerEstadosExpediente(),
            'estadosJuridicos' => $this->model->obtenerEstadosJuridicos(),
            'estadosDocumento' => $this->model->obtenerEstadosDocumento(),
            'tiposDocumento' => $this->model->obtenerTiposDocumento(),
            'rolUsuario' => (string)(usuario_actual()['rol'] ?? 'analista'),
        ]);
    }

    public function descargarDocumento(): void
    {
        requerir_autenticacion();

        $documentoId = (int)numero_seguro($_GET['documento_id'] ?? 0);
        if ($documentoId <= 0) {
            http_response_code(400);
            echo 'Documento invalido.';
            return;
        }

        $doc = $this->model->obtenerDocumentoPorId($documentoId);
        if (!$doc) {
            http_response_code(404);
            echo 'Documento no encontrado.';
            return;
        }

        $rutaRelativa = (string)($doc['ruta_archivo'] ?? '');
        $rutaAbsoluta = realpath(__DIR__ . '/../' . $rutaRelativa);
        $basePermitida = realpath(__DIR__ . '/../assets/uploads/expedientes_pagare');

        if ($rutaAbsoluta === false || $basePermitida === false || !str_starts_with($rutaAbsoluta, $basePermitida)) {
            http_response_code(403);
            echo 'Ruta no permitida.';
            return;
        }

        if (!is_file($rutaAbsoluta)) {
            http_response_code(404);
            echo 'Archivo fisico no disponible.';
            return;
        }

        $nombre = basename((string)($doc['nombre_archivo'] ?: basename($rutaAbsoluta)));
        $inline = ((string)($_GET['inline'] ?? '') === '1');

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $nombre . '"');
        header('Content-Length: ' . (string)filesize($rutaAbsoluta));
        readfile($rutaAbsoluta);
        exit;
    }

    public function webhookFirmaDigital(): void
    {
        $proveedor = $this->firmaGateway->normalizarProveedor((string)($_GET['proveedor'] ?? $_POST['proveedor'] ?? 'signio'));
        $raw = file_get_contents('php://input');
        $body = json_decode((string)$raw, true);
        if (!is_array($body)) {
            $body = [];
        }

        $externalId = trim((string)($body['external_id'] ?? $body['request_id'] ?? $_POST['external_id'] ?? ''));
        $estadoRaw = trim((string)($body['status'] ?? $body['estado'] ?? $_POST['status'] ?? ''));
        $signUrl = trim((string)($body['sign_url'] ?? $body['signing_url'] ?? $body['url'] ?? ''));

        if ($externalId === '' || $estadoRaw === '') {
            $this->emitirJson([
                'ok' => false,
                'mensaje' => 'Webhook incompleto: external_id y status son obligatorios.',
            ], 400);
            return;
        }

        $secretEsperado = trim($this->firmaGateway->obtenerWebhookSecret($proveedor));
        $secretRecibido = trim((string)($_SERVER['HTTP_X_FIRMA_WEBHOOK_SECRET'] ?? ($_GET['secret'] ?? $_POST['secret'] ?? ($body['secret'] ?? ''))));
        if ($secretEsperado !== '' && !hash_equals($secretEsperado, $secretRecibido)) {
            $this->emitirJson([
                'ok' => false,
                'mensaje' => 'Webhook no autorizado para proveedor ' . $proveedor . '.',
            ], 401);
            return;
        }

        $solicitud = $this->firmaDigitalModel->obtenerSolicitudPorExterno($proveedor, $externalId);
        if (!$solicitud) {
            $this->emitirJson([
                'ok' => false,
                'mensaje' => 'No se encontro solicitud para provider/external_id.',
            ], 404);
            return;
        }

        $estado = $this->firmaGateway->normalizarEstado($estadoRaw);
        $usuarioSistemaId = $this->obtenerUsuarioSistemaId();

        $this->firmaDigitalModel->actualizarEstadoSolicitud(
            (int)$solicitud['id'],
            $estado,
            $body,
            '',
            $signUrl !== '' ? $signUrl : null,
            $usuarioSistemaId > 0 ? $usuarioSistemaId : null
        );

        if ($usuarioSistemaId > 0) {
            $this->aplicarEstadoFirmaADocumento($solicitud, $estado, $usuarioSistemaId, true);
        }

        $this->model->registrarAuditoria(
            (int)$solicitud['expediente_pagare_id'],
            (int)$solicitud['documento_expediente_id'],
            $usuarioSistemaId,
            'alerta',
            'Webhook firma digital ' . $proveedor . ': estado ' . $estado,
            null,
            [
                'proveedor' => $proveedor,
                'external_id' => $externalId,
                'estado' => $estado,
            ]
        );

        $this->emitirJson([
            'ok' => true,
            'mensaje' => 'Webhook procesado',
            'estado' => $estado,
            'solicitud_id' => (int)$solicitud['id'],
        ], 200);
    }
    private function procesarAccion(string $accion): void
    {
        switch ($accion) {
            case 'crear_expediente':
                $this->procesarCrearExpediente();
                return;
            case 'actualizar_expediente':
                $this->procesarActualizarExpediente();
                return;
            case 'cambiar_estado_expediente':
                $this->procesarCambioEstado();
                return;
            case 'cargar_documento':
                $this->procesarCargarDocumento();
                return;
            case 'revisar_documento':
                $this->procesarRevisionDocumento();
                return;
            case 'enviar_firma_digital':
                $this->procesarEnviarFirmaDigital();
                return;
            case 'sincronizar_firma_digital':
                $this->procesarSincronizarFirmaDigital();
                return;
            default:
                establecer_flash('error', 'Accion documental no reconocida.');
                $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
                return;
        }
    }

    private function procesarCrearExpediente(): void
    {
        $usuarioId = (int)(usuario_actual()['id'] ?? 0);
        $data = $this->capturarDatosExpediente();

        $redirectCrear = ['hoja' => 'crear'];
        if ($data['credito_id'] > 0) {
            $redirectCrear['credito_id'] = $data['credito_id'];
        }

        if ($data['credito_id'] <= 0) {
            establecer_flash('error', 'Debes seleccionar un credito para crear el expediente.');
            $this->redirect('control-documental-pagare', $redirectCrear);
        }

        if ($data['nombre_obligado'] === '' || $data['identificacion_obligado'] === '') {
            establecer_flash('error', 'El nombre e identificacion del obligado son obligatorios.');
            $this->redirect('control-documental-pagare', $redirectCrear);
        }

        if ($data['firmante_nombre'] === '' || $data['firmante_identificacion'] === '') {
            establecer_flash('error', 'El firmante del pagare es obligatorio.');
            $this->redirect('control-documental-pagare', $redirectCrear);
        }

        $expedienteId = $this->model->crearExpediente($data, $usuarioId);
        establecer_flash('exito', 'Expediente de pagare creado correctamente.');
        $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
    }

    private function procesarActualizarExpediente(): void
    {
        $usuarioId = (int)(usuario_actual()['id'] ?? 0);
        $expedienteId = (int)numero_seguro($_POST['expediente_id'] ?? 0);

        if ($expedienteId <= 0) {
            establecer_flash('error', 'Expediente no valido para actualizar.');
            $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
        }

        $expedienteActual = $this->model->obtenerExpedientePorId($expedienteId);
        if (!$expedienteActual) {
            establecer_flash('error', 'No se encontro el expediente para actualizar.');
            $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
        }

        $capturado = $this->capturarDatosExpediente();
        $data = [
            'nombre_obligado' => $capturado['nombre_obligado'],
            'identificacion_obligado' => $capturado['identificacion_obligado'],
            'firmante_nombre' => $capturado['firmante_nombre'],
            'firmante_identificacion' => $capturado['firmante_identificacion'],
            'codeudor_nombre' => $capturado['codeudor_nombre'],
            'codeudor_identificacion' => $capturado['codeudor_identificacion'],
            'responsable_custodia' => $capturado['responsable_custodia'],
            'ubicacion_original' => $capturado['ubicacion_original'],
            'archivo_original_registrado' => $capturado['archivo_original_registrado'],
            'observaciones' => $capturado['observaciones'],
        ];

        if ($data['nombre_obligado'] === '' || $data['identificacion_obligado'] === '') {
            establecer_flash('error', 'El nombre e identificacion del obligado son obligatorios.');
            $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
        }

        if ($data['firmante_nombre'] === '' || $data['firmante_identificacion'] === '') {
            establecer_flash('error', 'El firmante del pagare es obligatorio.');
            $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
        }

        $this->model->actualizarExpediente($expedienteId, $data, $usuarioId);
        establecer_flash('exito', 'Expediente actualizado.');
        $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
    }

    private function procesarCambioEstado(): void
    {
        $usuario = usuario_actual();
        $rol = (string)($usuario['rol'] ?? 'analista');
        $usuarioId = (int)($usuario['id'] ?? 0);

        $expedienteId = (int)numero_seguro($_POST['expediente_id'] ?? 0);
        $estado = trim((string)($_POST['estado_expediente_nuevo'] ?? ''));

        if ($expedienteId <= 0 || !isset($this->model->obtenerEstadosExpediente()[$estado])) {
            establecer_flash('error', 'Estado de expediente no valido.');
            $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
        }

        $estadosRestringidos = ['completo', 'custodiado', 'listo_para_cobro', 'cerrado', 'cancelado'];
        if ($rol !== 'administrador' && in_array($estado, $estadosRestringidos, true)) {
            establecer_flash('error', 'Tu rol no tiene permiso para ese estado.');
            $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
        }

        if ($estado === 'completo') {
            $validacion = $this->model->validarAntesDeCompletar($expedienteId);
            if (!($validacion['ok'] ?? false)) {
                establecer_flash('error', 'No se puede marcar como completo. ' . ($validacion['mensaje'] ?? ''));
                $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
            }
        }

        $this->model->actualizarExpediente(
            $expedienteId,
            ['estado_expediente' => $estado],
            $usuarioId,
            'cambio_estado_expediente',
            'Cambio de estado a ' . $estado
        );

        establecer_flash('exito', 'Estado del expediente actualizado.');
        $this->redirect('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => $expedienteId]);
    }

    private function procesarCargarDocumento(): void
    {
        $usuarioId = (int)(usuario_actual()['id'] ?? 0);

        $expedienteId = (int)numero_seguro($_POST['expediente_id'] ?? 0);
        $tipoDocumento = trim((string)($_POST['tipo_documento'] ?? ''));

        if ($expedienteId <= 0) {
            establecer_flash('error', 'Expediente invalido para cargar documento.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue']);
        }

        $tiposValidos = array_keys($this->model->obtenerTiposDocumento());
        if (!in_array($tipoDocumento, $tiposValidos, true)) {
            establecer_flash('error', 'Tipo de documento no permitido.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        if (!isset($_FILES['archivo_documental']) || !is_array($_FILES['archivo_documental'])) {
            establecer_flash('error', 'No se recibio archivo para el expediente.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $archivo = $_FILES['archivo_documental'];
        if ((int)$archivo['error'] !== UPLOAD_ERR_OK) {
            establecer_flash('error', 'Error de carga del archivo. Codigo: ' . (string)$archivo['error']);
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        if ((int)$archivo['size'] > (8 * 1024 * 1024)) {
            establecer_flash('error', 'El archivo excede 8 MB.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $nombreOriginal = (string)$archivo['name'];
        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) {
            establecer_flash('error', 'Formato no permitido. Usa PDF/JPG/JPEG/PNG/WEBP.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $tmpPath = (string)$archivo['tmp_name'];
        $hash = hash_file('sha256', $tmpPath);
        if ($hash === false) {
            establecer_flash('error', 'No se pudo calcular hash de archivo.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        if ($this->model->existeHashActivo($expedienteId, $tipoDocumento, $hash)) {
            establecer_flash('error', 'Documento duplicado exacto detectado por hash.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $version = $this->model->obtenerSiguienteVersionDocumento($expedienteId, $tipoDocumento);

        $baseDir = __DIR__ . '/../assets/uploads/expedientes_pagare/' . $expedienteId;
        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            establecer_flash('error', 'No fue posible crear carpeta de custodia digital.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $nombreLimpio = 'exp_' . $expedienteId . '_' . $tipoDocumento . '_v' . $version . '_' . date('Ymd_His') . '.' . $extension;
        $destino = $baseDir . '/' . $nombreLimpio;

        if (!move_uploaded_file($tmpPath, $destino)) {
            establecer_flash('error', 'No se pudo guardar el archivo cargado.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $rutaRelativa = 'assets/uploads/expedientes_pagare/' . $expedienteId . '/' . $nombreLimpio;
        $esObligatorio = in_array($tipoDocumento, ['pagare', 'carta_instrucciones', 'cedula_firmante', 'certificado_existencia', 'autorizacion_firma', 'contrato_base', 'soporte_negocio'], true) ? 1 : (int)numero_seguro($_POST['es_obligatorio'] ?? 0);

        $this->model->registrarDocumento($expedienteId, [
            'tipo_documento' => $tipoDocumento,
            'nombre_archivo' => $nombreOriginal,
            'ruta_archivo' => $rutaRelativa,
            'extension' => $extension,
            'peso' => (int)$archivo['size'],
            'estado_documento' => 'cargado',
            'observacion_revision' => trim((string)($_POST['observacion_cargue'] ?? '')),
            'es_obligatorio' => $esObligatorio,
            'vigencia_desde' => trim((string)($_POST['vigencia_desde'] ?? '')),
            'vigencia_hasta' => trim((string)($_POST['vigencia_hasta'] ?? '')),
            'hash_archivo' => $hash,
            'version' => $version,
        ], $usuarioId);

        $siguienteTipo = $this->resolverSiguienteTipoDocumentoSugerido($expedienteId);
        establecer_flash('exito', 'Documento cargado correctamente en version ' . $version . '.');
        $this->redirect('control-documental-pagare', [
            'hoja' => 'cargue',
            'expediente_id' => $expedienteId,
            'tipo_documento_sugerido' => $siguienteTipo,
            'continuar_cargue' => 1,
        ]);
    }

    private function procesarRevisionDocumento(): void
    {
        $rol = (string)(usuario_actual()['rol'] ?? 'analista');
        $usuarioId = (int)(usuario_actual()['id'] ?? 0);

        $documentoId = (int)numero_seguro($_POST['documento_id'] ?? 0);
        $estado = trim((string)($_POST['estado_documento_revision'] ?? ''));
        $observacion = trim((string)($_POST['observacion_revision'] ?? ''));

        if ($documentoId <= 0 || !isset($this->model->obtenerEstadosDocumento()[$estado])) {
            establecer_flash('error', 'Revision documental invalida.');
            $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
        }

        if ($estado === 'aprobado' && $rol !== 'administrador') {
            establecer_flash('error', 'Solo el administrador puede aprobar documentos.');
            $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
        }

        $documento = $this->model->obtenerDocumentoPorId($documentoId);
        if (!$documento) {
            establecer_flash('error', 'Documento no encontrado para revision.');
            $this->redirect('control-documental-pagare', ['hoja' => 'resumen']);
        }

        $this->model->actualizarRevisionDocumento($documentoId, $estado, $observacion, $usuarioId);

        if ($estado === 'rechazado') {
            $this->model->actualizarExpediente(
                (int)$documento['expediente_id'],
                ['estado_expediente' => 'observado'],
                $usuarioId,
                'cambio_estado_expediente',
                'Estado automatico observado por rechazo documental'
            );
        }

        establecer_flash('exito', 'Revision documental registrada.');
        $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => (int)$documento['expediente_id']]);
    }

    private function procesarEnviarFirmaDigital(): void
    {
        $usuarioId = (int)(usuario_actual()['id'] ?? 0);
        $expedienteId = (int)numero_seguro($_POST['expediente_id'] ?? 0);
        $documentoId = (int)numero_seguro($_POST['documento_id'] ?? 0);
        $proveedor = $this->firmaGateway->normalizarProveedor((string)($_POST['proveedor_firma'] ?? ''));

        if ($expedienteId <= 0 || $documentoId <= 0) {
            establecer_flash('error', 'No se pudo identificar expediente/documento para firma digital.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue']);
        }

        $expediente = $this->model->obtenerExpedientePorId($expedienteId);
        if (!$expediente) {
            establecer_flash('error', 'Expediente no encontrado para envio a firma digital.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue']);
        }

        $documento = $this->model->obtenerDocumentoPorId($documentoId);
        if (!$documento || (int)($documento['expediente_id'] ?? 0) !== $expedienteId) {
            establecer_flash('error', 'Documento invalido para el expediente seleccionado.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $rutaAbsoluta = $this->resolverRutaDocumentoAbsoluta((string)($documento['ruta_archivo'] ?? ''));
        if ($rutaAbsoluta === null) {
            establecer_flash('error', 'Ruta de archivo invalida para firma digital.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $resultado = $this->firmaGateway->enviarDocumento($proveedor, $documento, $expediente, $rutaAbsoluta);

        $solicitudId = $this->firmaDigitalModel->crearSolicitud([
            'expediente_pagare_id' => $expedienteId,
            'documento_expediente_id' => $documentoId,
            'proveedor' => $proveedor,
            'estado_solicitud' => (string)($resultado['estado'] ?? 'error'),
            'external_id' => (string)($resultado['external_id'] ?? ''),
            'sign_url' => (string)($resultado['sign_url'] ?? ''),
            'request_payload_json' => json_encode($resultado['request_payload'] ?? [], JSON_UNESCAPED_UNICODE),
            'response_payload_json' => json_encode($resultado['response_payload'] ?? [], JSON_UNESCAPED_UNICODE),
            'mensaje_error' => (string)($resultado['error'] ?? ''),
            'fecha_envio' => date('Y-m-d H:i:s'),
        ], $usuarioId);

        $this->model->registrarAuditoria(
            $expedienteId,
            $documentoId,
            $usuarioId,
            'alerta',
            'Envio a firma digital (' . $proveedor . ')',
            null,
            [
                'solicitud_id' => $solicitudId,
                'estado' => (string)($resultado['estado'] ?? 'error'),
                'external_id' => (string)($resultado['external_id'] ?? ''),
            ]
        );

        if (!($resultado['ok'] ?? false)) {
            establecer_flash('error', 'No se pudo enviar a firma digital: ' . (string)($resultado['error'] ?? 'Error no especificado.'));
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
        }

        $this->aplicarEstadoFirmaADocumento([
            'documento_expediente_id' => $documentoId,
            'expediente_pagare_id' => $expedienteId,
            'proveedor' => $proveedor,
        ], (string)($resultado['estado'] ?? 'enviado'), $usuarioId, false);

        $mensaje = 'Documento enviado a firma digital con ' . ucfirst($proveedor) . '.';
        if (trim((string)($resultado['sign_url'] ?? '')) !== '') {
            $mensaje .= ' Ya puedes abrir el enlace de firma.';
        }

        establecer_flash('exito', $mensaje);
        $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => $expedienteId]);
    }

    private function procesarSincronizarFirmaDigital(): void
    {
        $usuarioId = (int)(usuario_actual()['id'] ?? 0);
        $solicitudId = (int)numero_seguro($_POST['solicitud_firma_id'] ?? 0);

        if ($solicitudId <= 0) {
            establecer_flash('error', 'Solicitud de firma digital invalida.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue']);
        }

        $solicitud = $this->firmaDigitalModel->obtenerSolicitudPorId($solicitudId);
        if (!$solicitud) {
            establecer_flash('error', 'No se encontro la solicitud de firma digital.');
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue']);
        }

        $resultado = $this->firmaGateway->consultarEstado((string)$solicitud['proveedor'], (string)($solicitud['external_id'] ?? ''));

        if (!($resultado['ok'] ?? false)) {
            $this->firmaDigitalModel->actualizarEstadoSolicitud(
                $solicitudId,
                'error',
                (array)($resultado['response_payload'] ?? []),
                (string)($resultado['error'] ?? 'No se pudo consultar estado de firma digital.'),
                null,
                $usuarioId
            );

            establecer_flash('error', 'No se pudo consultar estado en proveedor: ' . (string)($resultado['error'] ?? 'Error no especificado.'));
            $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => (int)$solicitud['expediente_pagare_id']]);
        }

        $estado = (string)($resultado['estado'] ?? 'en_proceso');
        $this->firmaDigitalModel->actualizarEstadoSolicitud(
            $solicitudId,
            $estado,
            (array)($resultado['response_payload'] ?? []),
            '',
            (string)($resultado['sign_url'] ?? ''),
            $usuarioId
        );

        $this->aplicarEstadoFirmaADocumento($solicitud, $estado, $usuarioId, false);

        $this->model->registrarAuditoria(
            (int)$solicitud['expediente_pagare_id'],
            (int)$solicitud['documento_expediente_id'],
            $usuarioId,
            'alerta',
            'Sincronizacion firma digital (' . (string)$solicitud['proveedor'] . '): ' . $estado,
            null,
            [
                'solicitud_id' => $solicitudId,
                'estado' => $estado,
            ]
        );

        establecer_flash('exito', 'Estado de firma digital actualizado: ' . str_replace('_', ' ', ucfirst($estado)) . '.');
        $this->redirect('control-documental-pagare', ['hoja' => 'cargue', 'expediente_id' => (int)$solicitud['expediente_pagare_id']]);
    }

    private function aplicarEstadoFirmaADocumento(array $solicitud, string $estadoFirma, int $usuarioId, bool $desdeWebhook): void
    {
        $documentoId = (int)($solicitud['documento_expediente_id'] ?? 0);
        if ($documentoId <= 0 || $usuarioId <= 0) {
            return;
        }

        $proveedor = (string)($solicitud['proveedor'] ?? 'proveedor');

        if ($estadoFirma === 'firmado') {
            if ($this->firmaGateway->debeAutoAprobar()) {
                $obs = 'Aprobado por firma digital (' . $proveedor . ')' . ($desdeWebhook ? ' via webhook.' : ' via sincronizacion.');
                $this->model->actualizarRevisionDocumento($documentoId, 'aprobado', $obs, $usuarioId);
            } else {
                $obs = 'Firma digital completada (' . $proveedor . '). Pendiente aprobacion interna.';
                $this->model->actualizarRevisionDocumento($documentoId, 'en_revision', $obs, $usuarioId);
            }
            return;
        }

        if ($estadoFirma === 'rechazado') {
            $obs = 'Firma digital rechazada en proveedor ' . $proveedor . '.';
            $this->model->actualizarRevisionDocumento($documentoId, 'rechazado', $obs, $usuarioId);
            return;
        }

        if (in_array($estadoFirma, ['enviado', 'en_proceso'], true)) {
            $obs = 'Solicitud de firma digital en curso con proveedor ' . $proveedor . '.';
            $this->model->actualizarRevisionDocumento($documentoId, 'en_revision', $obs, $usuarioId);
        }
    }

    private function resolverRutaDocumentoAbsoluta(string $rutaRelativa): ?string
    {
        $ruta = trim($rutaRelativa);
        if ($ruta === '') {
            return null;
        }

        $rutaAbsoluta = realpath(__DIR__ . '/../' . $ruta);
        $basePermitida = realpath(__DIR__ . '/../assets/uploads/expedientes_pagare');

        if ($rutaAbsoluta === false || $basePermitida === false || !str_starts_with($rutaAbsoluta, $basePermitida)) {
            return null;
        }

        return $rutaAbsoluta;
    }

    private function emitirJson(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    private function obtenerUsuarioSistemaId(): int
    {
        try {
            $sql = 'SELECT id FROM usuarios ORDER BY CASE WHEN rol = "administrador" THEN 0 ELSE 1 END, id ASC LIMIT 1';
            $row = Database::getInstance()->query($sql)->fetch();
            return (int)($row['id'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function resolverSiguienteTipoDocumentoSugerido(int $expedienteId): string
    {
        $tiposValidos = $this->model->obtenerTiposDocumento();
        $checklist = $this->model->obtenerChecklistExpediente($expedienteId);
        if (empty($checklist)) {
            return isset($tiposValidos['pagare']) ? 'pagare' : (string)array_key_first($tiposValidos);
        }

        $prioridad = [
            'pagare',
            'carta_instrucciones',
            'cedula_firmante',
            'documento_base_asociado',
            'certificado_existencia',
            'autorizacion_firma',
        ];

        foreach ($prioridad as $tipo) {
            foreach ($checklist as $item) {
                if ((string)($item['tipo_documento'] ?? '') !== $tipo) {
                    continue;
                }
                if (empty($item['es_obligatorio']) || !empty($item['cumple'])) {
                    continue;
                }

                if ($tipo === 'documento_base_asociado') {
                    return isset($tiposValidos['contrato_base']) ? 'contrato_base' : 'soporte_negocio';
                }
                if (isset($tiposValidos[$tipo])) {
                    return $tipo;
                }
            }
        }

        $secundarios = ['evidencia_firma', 'contrato_base', 'soporte_negocio', 'otro'];
        foreach ($secundarios as $tipo) {
            if (!isset($tiposValidos[$tipo])) {
                continue;
            }
            $encontrado = null;
            foreach ($checklist as $item) {
                if ((string)($item['tipo_documento'] ?? '') === $tipo) {
                    $encontrado = $item;
                    break;
                }
            }
            if ($encontrado !== null && empty($encontrado['cumple'])) {
                return $tipo;
            }
        }

        return isset($tiposValidos['pagare']) ? 'pagare' : (string)array_key_first($tiposValidos);
    }
    private function capturarDatosExpediente(): array
    {
        $estadoExpediente = trim((string)($_POST['estado_expediente'] ?? 'borrador'));
        if (!isset($this->model->obtenerEstadosExpediente()[$estadoExpediente])) {
            $estadoExpediente = 'borrador';
        }

        $estadoJuridico = trim((string)($_POST['estado_juridico'] ?? 'pendiente'));
        if (!isset($this->model->obtenerEstadosJuridicos()[$estadoJuridico])) {
            $estadoJuridico = 'pendiente';
        }

        $tipoOperacion = trim((string)($_POST['tipo_operacion'] ?? 'credito_privado'));
        if ($tipoOperacion === '') {
            $tipoOperacion = 'credito_privado';
        }

        return [
            'credito_id' => (int)numero_seguro($_POST['credito_id'] ?? 0),
            'tipo_operacion' => $tipoOperacion,
            'negocio_id' => trim((string)($_POST['negocio_id'] ?? '')),
            'contrato_id' => trim((string)($_POST['contrato_id'] ?? '')),
            'tipo_obligado' => ((string)($_POST['tipo_obligado'] ?? 'natural') === 'juridica') ? 'juridica' : 'natural',
            'nombre_obligado' => trim((string)($_POST['nombre_obligado'] ?? '')),
            'identificacion_obligado' => trim((string)($_POST['identificacion_obligado'] ?? '')),
            'nombre_beneficiario' => trim((string)($_POST['nombre_beneficiario'] ?? 'Inversiones Inmobiliarias SAS')),
            'firmante_nombre' => trim((string)($_POST['firmante_nombre'] ?? '')),
            'firmante_identificacion' => trim((string)($_POST['firmante_identificacion'] ?? '')),
            'codeudor_nombre' => trim((string)($_POST['codeudor_nombre'] ?? '')),
            'codeudor_identificacion' => trim((string)($_POST['codeudor_identificacion'] ?? '')),
            'obligado_contrato_nombre' => trim((string)($_POST['obligado_contrato_nombre'] ?? '')),
            'obligado_contrato_identificacion' => trim((string)($_POST['obligado_contrato_identificacion'] ?? '')),
            'fecha_suscripcion' => trim((string)($_POST['fecha_suscripcion'] ?? '')),
            'fecha_vencimiento' => trim((string)($_POST['fecha_vencimiento'] ?? '')),
            'monto_base' => numero_seguro($_POST['monto_base'] ?? 0),
            'monto_maximo_autorizado' => numero_seguro($_POST['monto_maximo_autorizado'] ?? 0),
            'estado_expediente' => $estadoExpediente,
            'estado_juridico' => $estadoJuridico,
            'responsable_custodia' => trim((string)($_POST['responsable_custodia'] ?? '')),
            'ubicacion_original' => trim((string)($_POST['ubicacion_original'] ?? '')),
            'archivo_original_registrado' => isset($_POST['archivo_original_registrado']) ? 1 : 0,
            'observaciones' => trim((string)($_POST['observaciones'] ?? '')),
        ];
    }
}








