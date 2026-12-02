<?php
declare(strict_types=1);

class CreditoPrivadoController extends BaseController
{
    private CreditoPrivado $creditoModel;
    private ControlDocumental $docModel;
    private Configuracion $configModel;
    private Empresa $empresaModel;

    private const MENUS = ['clientes', 'credito', 'cartera'];
    private const HOJAS = ['base', 'solicitud', 'simulacion', 'operacion', 'cartera', 'recaudo'];
    private const SISTEMAS_DEFECTO = ['frances', 'aleman', 'americano'];
    private const PERIODICIDADES_DEFECTO = ['mensual', 'quincenal', 'semanal', 'trimestral'];

    private ?array $catalogosCreditoCache = null;

    public function __construct()
    {
        $this->creditoModel = new CreditoPrivado();
        $this->docModel = new ControlDocumental();
        $this->configModel = new Configuracion();
        $this->empresaModel = new Empresa();
    }

    public function index(): void
    {
        requerir_autenticacion();
        $ctx = $this->capturarContexto();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!validar_csrf()) {
                establecer_flash('error', 'La solicitud no es valida o la sesion expiro.');
                $this->redirigirConContexto($ctx);
                return;
            }

            $accion = trim((string)($_POST['accion_credito'] ?? ''));
            $this->procesarAccion($accion, $ctx);
            return;
        }

        $datos = $this->construirDatosVista($ctx);
        $this->render('credito_privado/index', array_merge($datos, [
            'tituloPagina' => 'Administracion de credito privado',
            'rutaActiva' => 'credito-privado',
        ]));
    }

    public function documento(): void
    {
        requerir_autenticacion();

        $creditoId = (int)numero_seguro($_GET['credito_id'] ?? 0);
        $tipo = strtolower(trim((string)($_GET['tipo'] ?? '')));
        $tiposValidos = ['pagare', 'carta_instrucciones', 'contrato_mutuo', 'cronograma_pagos', 'certificado_desembolso'];

        if ($creditoId <= 0 || !in_array($tipo, $tiposValidos, true)) {
            http_response_code(400);
            echo 'Solicitud de documento invalida.';
            return;
        }

        $documento = $this->creditoModel->obtenerDocumento($creditoId, $tipo);
        if (!$documento) {
            http_response_code(404);
            echo 'Documento no encontrado.';
            return;
        }

        $this->render('credito_privado/documento', [
            'documentoHtml' => (string)$documento['contenido_html'],
        ], false);
    }

    public function cotizacion(): void
    {
        requerir_autenticacion();

        $creditoId = (int)numero_seguro($_GET['credito_id'] ?? 0);
        $clienteId = (int)numero_seguro($_GET['cliente_id'] ?? 0);
        $sim = $this->obtenerSimulacionSesion();
        $simEntradas = is_array($sim['entradas'] ?? null) ? $sim['entradas'] : [];
        $simResultado = is_array($sim['resultado'] ?? null) ? $sim['resultado'] : [];

        $credito = null;
        if ($creditoId > 0) {
            $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
            if (!$credito) {
                establecer_flash('error', 'No se encontro el credito solicitado para cotizacion.');
                $this->redirect('credito-privado', ['menu_credito' => 'credito', 'hoja_credito' => 'simulacion']);
                return;
            }
            $clienteId = (int)($credito['cliente_id'] ?? 0);
        }

        if ($clienteId <= 0) {
            $clienteId = (int)($simEntradas['cliente_id'] ?? 0);
        }
        if ($clienteId <= 0) {
            establecer_flash('error', 'Selecciona un cliente para cotizar.');
            $this->redirect('credito-privado', ['menu_credito' => 'credito', 'hoja_credito' => 'simulacion']);
            return;
        }

        $cliente = $this->creditoModel->obtenerClientePorId($clienteId);
        if (!$cliente) {
            establecer_flash('error', 'Cliente no encontrado para cotizacion.');
            $this->redirect('credito-privado', ['menu_credito' => 'credito', 'hoja_credito' => 'simulacion']);
            return;
        }

        if (!$credito) {
            $lista = array_values(array_filter($this->creditoModel->obtenerCreditos(), static fn(array $r): bool => (int)($r['cliente_id'] ?? 0) === $clienteId));
            $credito = $lista[0] ?? null;
            $creditoId = $credito ? (int)$credito['id'] : 0;
        }

        $cuotas = $credito ? $this->creditoModel->obtenerCuotasPorCredito((int)$credito['id']) : [];
        if (empty($cuotas)) {
            $cuotas = is_array($simResultado['cuotas'] ?? null) ? $simResultado['cuotas'] : [];
        }

        $defaultsOperacion = $this->defaultsOperacionCredito();
        $monto = (float)($credito['monto_solicitado'] ?? ($simEntradas['monto_solicitado'] ?? (float)($defaultsOperacion['monto_solicitado'] ?? 10000000)));
        $plazo = (int)($credito['plazo_meses'] ?? ($simEntradas['plazo_meses'] ?? (int)($defaultsOperacion['plazo_meses'] ?? 12)));
        $tasaCorriente = (float)($credito['tasa_corriente_anual'] ?? ($simEntradas['tasa_corriente_anual'] ?? 24));
        $tasaMora = (float)($credito['tasa_mora_anual'] ?? ($simEntradas['tasa_mora_anual'] ?? 36));
        $periodicidad = (string)($credito['periodicidad'] ?? ($simEntradas['periodicidad'] ?? $this->periodicidadDefecto()));
        $sistema = strtolower((string)($credito['sistema_amortizacion'] ?? ($simEntradas['sistema_amortizacion'] ?? $this->sistemaDefecto())));

        if (!in_array($periodicidad, $this->periodicidadesPermitidas(), true)) {
            $periodicidad = $this->periodicidadDefecto();
        }
        if (!in_array($sistema, $this->sistemasPermitidos(), true)) {
            $sistema = $this->sistemaDefecto();
        }

        $comparativo = $this->construirComparativo([
            'monto' => $monto,
            'plazo_meses' => $plazo,
            'tasa_corriente_anual' => $tasaCorriente,
            'periodicidad' => $periodicidad,
        ], $sistema);

        $resumen = [
            'referencia' => 'Simulacion preliminar',
            'estado' => (string)($credito['estado'] ?? 'simulado'),
            'tipo_credito' => (string)($credito['tipo_credito'] ?? ($simEntradas['tipo_credito'] ?? 'nuevo')),
            'destino_credito' => (string)($credito['destino_credito'] ?? ($simEntradas['destino_credito'] ?? 'Analisis de credito')),
            'monto' => $monto,
            'plazo_meses' => $plazo,
            'tasa_corriente' => $tasaCorriente,
            'tasa_mora' => $tasaMora,
            'cuota_estimada' => (float)($credito['cuota_estimada'] ?? ($simResultado['cuota_estimada'] ?? 0)),
            'total_intereses' => (float)($credito['total_intereses_estimado'] ?? ($simResultado['total_intereses'] ?? 0)),
            'total_pagar' => (float)($credito['total_pagar_estimado'] ?? ($simResultado['total_pagar'] ?? 0)),
            'periodicidad' => $periodicidad,
            'sistema_amortizacion' => $sistema,
            'modalidad_compra_cartera' => (string)($credito['modalidad_compra_cartera'] ?? ($simEntradas['modalidad_compra_cartera'] ?? '')),
            'compra_entidad_origen' => (string)($credito['entidad_origen_cartera'] ?? ($simEntradas['compra_entidad_origen'] ?? '')),
            'compra_obligacion_origen' => (string)($credito['obligacion_origen_cartera'] ?? ($simEntradas['compra_obligacion_origen'] ?? '')),
            'compra_saldo_certificado' => (float)($credito['saldo_certificado_cartera'] ?? ($simEntradas['compra_saldo_certificado'] ?? 0)),
            'compra_descuento_pct' => (float)($credito['porcentaje_descuento_cartera'] ?? ($simEntradas['compra_descuento_pct'] ?? 0)),
            'compra_valor_negociado' => (float)($credito['valor_negociado_cartera'] ?? ($simEntradas['compra_valor_negociado'] ?? 0)),
            'compra_giro_cliente' => (float)($credito['giro_cliente_cartera'] ?? ($simEntradas['compra_giro_cliente'] ?? 0)),
            'compra_margen_bruto' => (float)($credito['margen_bruto_cartera'] ?? ($simEntradas['compra_margen_bruto'] ?? 0)),
        ];

        $empresa = $this->obtenerEmpresaDocumento();
        $cfg = $this->obtenerConfigCotizacion();

        $expediente = null;
        $integridad = null;
        $checklist = [];
        if ($creditoId > 0) {
            $expediente = $this->obtenerExpedienteSeguro($creditoId);
            if ($expediente) {
                $integridad = is_array($expediente['integridad'] ?? null)
                    ? $expediente['integridad']
                    : $this->calcularIntegridadSeguro((int)$expediente['id']);
                $checklist = $this->obtenerChecklistSeguro((int)$expediente['id']);
            }
        }

        $fechaEmision = date('Y-m-d');
        $validez = max(1, (int)($cfg['validez_dias'] ?? 15));
        $fechaVencimiento = date('Y-m-d', strtotime('+' . $validez . ' days'));
        $codigoCotizacion = 'COT-' . date('Ymd') . '-' . str_pad((string)($creditoId > 0 ? $creditoId : $clienteId), 4, '0', STR_PAD_LEFT);

        $this->render('credito_privado/cotizacion', [
            'empresa' => $empresa,
            'configCotizacion' => $cfg,
            'cliente' => $cliente,
            'resumenOferta' => $resumen,
            'cuotasCotizacion' => $cuotas,
            'comparativoSistemas' => $comparativo,
            'requisitos' => $this->textoALista((string)($cfg['requisitos'] ?? ''), $this->requisitosDefecto()),
            'terminos' => $this->textoALista((string)($cfg['terminos'] ?? ''), $this->terminosDefecto()),
            'integridadDocumental' => $integridad,
            'expedienteDocumental' => $expediente,
            'checklistDocumental' => $checklist,
            'codigoCotizacion' => $codigoCotizacion,
            'fechaEmision' => $fechaEmision,
            'fechaVencimiento' => $fechaVencimiento,
            'rutaVolverCotizacion' => ruta_url('credito-privado', [
                'menu_credito' => 'credito',
                'hoja_credito' => 'simulacion',
                'cliente_id' => $clienteId,
                'credito_id' => $creditoId,
            ]),
        ], false);
    }

    public function exportarReporteContable(): void
    {
        requerir_autenticacion();

        $anio = (int)numero_seguro($_GET['anio'] ?? date('Y'));
        $mes = (int)numero_seguro($_GET['mes'] ?? date('n'));
        $clienteId = (int)numero_seguro($_GET['cliente_id'] ?? 0);

        if ($anio < 2020 || $anio > 2100) {
            $anio = (int)date('Y');
        }
        if ($mes < 1 || $mes > 12) {
            $mes = (int)date('n');
        }

        $rows = $this->creditoModel->obtenerReporteContableMensual($anio, $mes, $clienteId);

        $nombre = 'reporte_contable_credito_' . $anio . '_' . str_pad((string)$mes, 2, '0', STR_PAD_LEFT) . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');

        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }

        fputcsv($out, ['Fecha', 'Tipo', 'Debito', 'Credito', 'Valor', 'Descripcion', 'Referencia', 'Credito', 'Cliente'], ';');
        foreach ($rows as $row) {
            fputcsv($out, [
                (string)($row['fecha_asiento'] ?? ''),
                (string)($row['tipo_movimiento'] ?? ''),
                (string)($row['cuenta_debito'] ?? ''),
                (string)($row['cuenta_credito'] ?? ''),
                number_format((float)($row['valor'] ?? 0), 2, '.', ''),
                (string)($row['descripcion'] ?? ''),
                (string)($row['referencia'] ?? ''),
                (string)($row['credito_id'] ?? ''),
                (string)($row['cliente_nombre'] ?? ''),
            ], ';');
        }
        fclose($out);
        exit;
    }

    private function procesarAccion(string $accion, array $ctx): void
    {
        switch ($accion) {
            case 'crear_cliente':
                $this->accionCrearCliente($ctx);
                return;
            case 'crear_codeudor_cliente':
                $this->accionCrearCodeudorCliente($ctx);
                return;
            case 'guardar_cupo_propietario':
                $this->accionGuardarCupoPropietario($ctx);
                return;
            case 'simular_credito':
                $this->accionSimularCredito($ctx);
                return;
            case 'crear_credito':
                $this->accionCrearCredito($ctx);
                return;
            case 'actualizar_estado':
                $this->accionActualizarEstado($ctx);
                return;
            case 'desembolsar_credito':
                $this->accionDesembolsar($ctx);
                return;
            case 'registrar_pago':
                $this->accionRegistrarPago($ctx);
                return;
            case 'generar_documentos':
                $this->accionGenerarDocumentos($ctx);
                return;
            case 'actualizar_tasa_referencia':
                $this->accionActualizarTasaReferencia($ctx);
                return;
            default:
                establecer_flash('error', 'Accion no soportada.');
                $this->redirigirConContexto($ctx);
                return;
        }
    }
    private function accionCrearCliente(array $ctx): void
    {
        $nombre = trim((string)($_POST['nombre_completo'] ?? $_POST['cliente'] ?? ''));
        $identificacion = trim((string)($_POST['identificacion'] ?? ''));
        $telefono = trim((string)($_POST['telefono'] ?? ''));
        $correo = trim((string)($_POST['correo'] ?? ''));
        $direccion = trim((string)($_POST['direccion'] ?? ''));
        $tipo = strtolower(trim((string)($_POST['tipo_cliente'] ?? 'externo')));
        if (!in_array($tipo, ['propietario', 'arrendatario', 'externo', 'aliado'], true)) {
            $tipo = 'externo';
        }

        if ($nombre === '' || $identificacion === '') {
            establecer_flash('error', 'Nombre e identificacion son obligatorios para crear cliente.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'solicitud']);
            return;
        }

        try {
            $clienteId = $this->creditoModel->crearCliente([
                'nombre_completo' => $nombre,
                'identificacion' => $identificacion,
                'telefono' => $telefono,
                'correo' => $correo,
                'direccion' => $direccion,
                'tipo_cliente' => $tipo,
            ]);

            $this->creditoModel->guardarRelacionInmobiliaria([
                'cliente_id' => $clienteId,
                'tipo_cliente' => $tipo,
                'inmueble_id' => trim((string)($_POST['inmueble_id'] ?? $_POST['inmueble_asociado'] ?? '')),
                'contrato_id' => trim((string)($_POST['contrato_id'] ?? $_POST['contrato_asociado'] ?? '')),
                'codigo_cliente_inmobiliaria' => trim((string)($_POST['codigo_cliente_inmobiliaria'] ?? '')),
                'observaciones' => trim((string)($_POST['observaciones_relacion'] ?? '')),
            ]);
        } catch (Throwable $e) {
            establecer_flash('error', 'No fue posible crear el cliente.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'solicitud']);
            return;
        }

        establecer_flash('exito', 'Cliente creado y vinculado al flujo de credito.');
        $this->redirigirConContexto($ctx, ['hoja_credito' => 'solicitud', 'cliente_id' => $clienteId]);
    }

    private function accionCrearCodeudorCliente(array $ctx): void
    {
        $clienteId = (int)numero_seguro($_POST['cliente_id_codeudor'] ?? $_POST['cliente_id_contexto'] ?? ($ctx['cliente_id'] ?? 0));
        $nombre = trim((string)($_POST['nombre_codeudor'] ?? ''));
        $identificacion = trim((string)($_POST['identificacion_codeudor'] ?? ''));
        $telefono = trim((string)($_POST['telefono_codeudor'] ?? ''));
        $correo = trim((string)($_POST['correo_codeudor'] ?? ''));
        $parentesco = trim((string)($_POST['parentesco_codeudor'] ?? ''));
        $observaciones = trim((string)($_POST['observaciones_codeudor'] ?? ''));

        if ($clienteId <= 0) {
            establecer_flash('error', 'Selecciona un cliente para registrar el codeudor.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base']);
            return;
        }

        if ($nombre === '' || $identificacion === '') {
            establecer_flash('error', 'Nombre e identificacion del codeudor son obligatorios.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
            return;
        }

        $cliente = $this->creditoModel->obtenerClientePorId($clienteId);
        if (!$cliente) {
            establecer_flash('error', 'El cliente seleccionado no existe.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base']);
            return;
        }

        try {
            $this->creditoModel->crearCodeudorCliente([
                'cliente_id' => $clienteId,
                'nombre_completo' => $nombre,
                'identificacion' => $identificacion,
                'telefono' => $telefono,
                'correo' => $correo,
                'parentesco' => $parentesco,
                'observaciones' => $observaciones,
            ]);
        } catch (Throwable $e) {
            establecer_flash('error', 'No fue posible registrar el codeudor. Verifica que la tabla clientes_codeudores este creada y que no exista duplicado.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
            return;
        }

        establecer_flash('exito', 'Codeudor registrado y vinculado al cliente.');
        $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
    }

    private function accionGuardarCupoPropietario(array $ctx): void
    {
        $clienteId = (int)numero_seguro($_POST['cliente_id_cupo'] ?? $_POST['cliente_id_contexto'] ?? ($ctx['cliente_id'] ?? 0));
        if ($clienteId <= 0) {
            establecer_flash('error', 'Selecciona un cliente propietario para asignar cupo.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base']);
            return;
        }

        $politicaCupo = $this->politicaCupoPropietario();
        if (empty($politicaCupo['habilitado'])) {
            establecer_flash('error', 'El flujo de cupos esta deshabilitado en Configuracion.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
            return;
        }

        $cliente = $this->creditoModel->obtenerClientePorId($clienteId);
        if (!$cliente) {
            establecer_flash('error', 'Cliente no encontrado para asignar cupo.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base']);
            return;
        }

        $tipoCliente = strtolower((string)($cliente['tipo_cliente'] ?? 'externo'));
        if ($tipoCliente !== 'propietario') {
            establecer_flash('error', 'Solo los clientes tipo propietario pueden manejar cupo en este flujo.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
            return;
        }

        $cupoTotal = max(0.0, (float)numero_seguro($_POST['cupo_total'] ?? 0));
        $cupoDisponible = (float)numero_seguro($_POST['cupo_disponible'] ?? $cupoTotal);
        $cupoDisponible = max(0.0, min($cupoTotal, $cupoDisponible));
        $estado = strtolower(trim((string)($_POST['estado_cupo'] ?? 'activo')));
        if (!in_array($estado, ['activo', 'suspendido', 'agotado'], true)) {
            $estado = 'activo';
        }

        $hoy = date('Y-m-d');
        $vigenciaDesde = trim((string)($_POST['vigencia_desde_cupo'] ?? $hoy));
        $vigenciaHasta = trim((string)($_POST['vigencia_hasta_cupo'] ?? ''));
        if (strtotime($vigenciaDesde) === false) {
            $vigenciaDesde = $hoy;
        }
        if ($vigenciaHasta === '' || strtotime($vigenciaHasta) === false) {
            $meses = max(1, (int)($politicaCupo['vigencia_meses'] ?? 12));
            $vigenciaHasta = date('Y-m-d', strtotime('+' . $meses . ' months'));
        }

        if (strtotime($vigenciaHasta) < strtotime($vigenciaDesde)) {
            establecer_flash('error', 'La vigencia final del cupo no puede ser anterior a la vigencia inicial.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
            return;
        }

        try {
            $this->creditoModel->guardarCupoPropietario([
                'cliente_id' => $clienteId,
                'cupo_total' => $cupoTotal,
                'cupo_disponible' => $cupoDisponible,
                'porcentaje_canon_referencia' => (float)($politicaCupo['porcentaje_canon_referencia'] ?? 0),
                'vigencia_desde' => $vigenciaDesde,
                'vigencia_hasta' => $vigenciaHasta,
                'estado' => $estado,
                'observaciones' => trim((string)($_POST['observaciones_cupo'] ?? '')),
                'usuario_asigno_id' => (int)(usuario_actual()['id'] ?? 0),
            ]);
        } catch (Throwable $e) {
            establecer_flash('error', 'No fue posible guardar el cupo del propietario.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
            return;
        }

        establecer_flash('exito', 'Cupo guardado para el propietario. Ya se puede usar en refinanciacion sobre cupo.');
        $this->redirigirConContexto($ctx, ['hoja_credito' => 'base', 'cliente_id' => $clienteId]);
    }

    private function accionSimularCredito(array $ctx): void
    {
        $sol = $this->capturarSolicitud();
        $errores = $this->validarSolicitud($sol, false);
        if (!empty($errores)) {
            establecer_flash('error', implode(' ', $errores));
            $this->redirigirConContexto($ctx, [
                'hoja_credito' => 'solicitud',
                'cliente_id' => (int)($sol['cliente_id'] ?? 0),
            ]);
            return;
        }

        $res = $this->simular($sol);
        $this->guardarSimulacionSesion($sol, $res);

        establecer_flash('exito', 'Simulacion actualizada. Revisa comparativo, serie y cotizacion.');
        $this->redirigirConContexto($ctx, [
            'hoja_credito' => 'simulacion',
            'cliente_id' => (int)($sol['cliente_id'] ?? 0),
        ]);
    }

    private function accionCrearCredito(array $ctx): void
    {
        $sol = $this->capturarSolicitud();
        $errores = $this->validarSolicitud($sol, true);
        if (!empty($errores)) {
            establecer_flash('error', implode(' ', $errores));
            $this->redirigirConContexto($ctx, [
                'hoja_credito' => 'solicitud',
                'cliente_id' => (int)($sol['cliente_id'] ?? 0),
            ]);
            return;
        }

        $res = $this->simular($sol);
        $hoy = date('Y-m-d');

        $desembolsoDirectoSolicitado = ((string)($sol['estado'] ?? '') === 'desembolsado');
        if ($desembolsoDirectoSolicitado) {
            $sol['estado'] = 'aprobado';
        }

        $payloadCredito = [
            'cliente_id' => (int)$sol['cliente_id'],
            'tipo_credito' => (string)$sol['tipo_credito'],
            'credito_padre_id' => $sol['credito_padre_id'] ? (int)$sol['credito_padre_id'] : null,
            'estado' => (string)$sol['estado'],
            'destino_credito' => (string)$sol['destino_credito'],
            'monto_solicitado' => (float)$sol['monto_solicitado'],
            'monto_aprobado' => (float)$sol['monto_solicitado'],
            'saldo_actual' => (float)$sol['monto_solicitado'],
            'plazo_meses' => (int)$sol['plazo_meses'],
            'tasa_corriente_anual' => (float)$sol['tasa_corriente_anual'],
            'tasa_mora_anual' => (float)$sol['tasa_mora_anual'],
            'periodicidad' => (string)$sol['periodicidad'],
            'sistema_amortizacion' => (string)$sol['sistema_amortizacion'],
            'garantia_texto' => (string)$sol['garantia_texto'],
            'observaciones' => (string)$sol['observaciones'],
            'fecha_solicitud' => $hoy,
            'fecha_aprobacion' => in_array((string)$sol['estado'], ['aprobado', 'desembolsado'], true) ? $hoy : null,
            'cuota_estimada' => (float)($res['cuota_estimada'] ?? 0),
            'total_intereses_estimado' => (float)($res['total_intereses'] ?? 0),
            'total_pagar_estimado' => (float)($res['total_pagar'] ?? 0),
            'flujo_esperado' => (float)($res['flujo_esperado'] ?? 0),
            'linea_producto' => (string)$sol['linea_producto'],
            'origen_operacion' => (string)$sol['origen_operacion'],
            'riesgo_operacion' => (string)$sol['riesgo_operacion'],
            'tasa_referencia_corriente' => (float)$sol['tasa_referencia_corriente'],
            'tasa_referencia_mora' => (float)$sol['tasa_referencia_mora'],
            'numero_resolucion_tasa' => (string)$sol['numero_resolucion_tasa'],
            'fecha_actualizacion_tasa' => (string)$sol['fecha_actualizacion_tasa'],
            'descuento_tasa_puntos' => (float)$sol['descuento_tasa_puntos'],
            'usuario_autorizo_descuento_id' => $sol['usuario_autorizo_descuento_id'],
            'justificacion_descuento' => (string)$sol['justificacion_descuento'],
            'modalidad_refinanciacion' => (string)($sol['modalidad_refinanciacion'] ?? ''),
            'modo_monto_refinanciacion' => (string)($sol['modo_monto_refinanciacion'] ?? ''),
            'abono_extraordinario' => (float)($sol['abono_extraordinario'] ?? 0),
            'periodo_gracia_meses' => (int)($sol['periodo_gracia_meses'] ?? 0),
            'requiere_codeudor_refinanciacion' => (int)($sol['requiere_codeudor_refinanciacion'] ?? 0),
            'requiere_cupo_refinanciacion' => (int)($sol['requiere_cupo_refinanciacion'] ?? 0),
            'descripcion_modalidad_refinanciacion' => (string)($sol['descripcion_modalidad_refinanciacion'] ?? ''),
            'modalidad_compra_cartera' => (string)($sol['modalidad_compra_cartera'] ?? ''),
            'entidad_origen_cartera' => (string)($sol['compra_entidad_origen'] ?? ''),
            'obligacion_origen_cartera' => (string)($sol['compra_obligacion_origen'] ?? ''),
            'saldo_certificado_cartera' => (float)($sol['compra_saldo_certificado'] ?? 0),
            'porcentaje_descuento_cartera' => (float)($sol['compra_descuento_pct'] ?? 0),
            'valor_negociado_cartera' => (float)($sol['compra_valor_negociado'] ?? 0),
            'giro_cliente_cartera' => (float)($sol['compra_giro_cliente'] ?? 0),
            'margen_bruto_cartera' => (float)($sol['compra_margen_bruto'] ?? 0),
        ];

        $creditoId = 0;

        try {
            $this->creditoModel->iniciarTransaccion();

            $creditoId = $this->creditoModel->crearCredito($payloadCredito);
            $this->creditoModel->guardarGarantia($creditoId, (string)$sol['garantia_texto'], 0);
            $this->creditoModel->crearCuotas($creditoId, (array)($res['cuotas'] ?? []));

            $this->creditoModel->registrarHistorial([
                'credito_id' => $creditoId,
                'tipo_evento' => 'creacion',
                'fecha_evento' => date('Y-m-d H:i:s'),
                'valor' => (float)$sol['monto_solicitado'],
                'saldo_resultante' => (float)$sol['monto_solicitado'],
                'observacion' => 'Solicitud creada desde modulo credito privado.',
            ]);

            if ((string)$sol['tipo_credito'] === 'refinanciacion' && (int)$sol['credito_padre_id'] > 0) {
                $padre = $this->creditoModel->obtenerCreditoPorId((int)$sol['credito_padre_id']);
                if (!$padre) {
                    throw new RuntimeException('El credito anterior de refinanciacion no existe.');
                }

                if ((int)($padre['cliente_id'] ?? 0) !== (int)$sol['cliente_id']) {
                    throw new RuntimeException('El credito anterior no pertenece al cliente de la solicitud.');
                }

                $estadoPadre = strtolower((string)($padre['estado'] ?? ''));
                if (in_array($estadoPadre, ['cancelado', 'rechazado', 'refinanciado'], true)) {
                    throw new RuntimeException('El credito anterior no esta habilitado para refinanciacion.');
                }

                $saldoAnterior = max(0.0, (float)($padre['saldo_actual'] ?? 0));
                if ($saldoAnterior <= 0) {
                    throw new RuntimeException('El credito anterior no tiene saldo pendiente para refinanciar.');
                }

                $this->creditoModel->cerrarCreditoRefinanciado((int)$sol['credito_padre_id']);
                $this->creditoModel->registrarHistorial([
                    'credito_id' => (int)$sol['credito_padre_id'],
                    'tipo_evento' => 'refinanciacion',
                    'fecha_evento' => date('Y-m-d H:i:s'),
                    'valor' => $saldoAnterior,
                    'saldo_resultante' => 0.0,
                    'observacion' => 'Credito refinanciado por nueva operacion #' . $creditoId . '.',
                ]);

                $valorAdicional = max(0.0, (float)($sol['valor_adicional_solicitado'] ?? 0));
                $this->creditoModel->registrarRefinanciacion([
                    'credito_anterior_id' => (int)$sol['credito_padre_id'],
                    'credito_nuevo_id' => $creditoId,
                    'saldo_anterior' => $saldoAnterior,
                    'valor_adicional' => $valorAdicional,
                    'total_nuevo' => (float)$sol['monto_solicitado'],
                    'fecha' => $hoy,
                    'modalidad_refinanciacion' => (string)($sol['modalidad_refinanciacion'] ?? ''),
                    'modo_monto_refinanciacion' => (string)($sol['modo_monto_refinanciacion'] ?? ''),
                    'abono_extraordinario' => (float)($sol['abono_extraordinario'] ?? 0),
                    'periodo_gracia_meses' => (int)($sol['periodo_gracia_meses'] ?? 0),
                    'requiere_codeudor_refinanciacion' => (int)($sol['requiere_codeudor_refinanciacion'] ?? 0),
                    'requiere_cupo_refinanciacion' => (int)($sol['requiere_cupo_refinanciacion'] ?? 0),
                    'descripcion_modalidad_refinanciacion' => (string)($sol['descripcion_modalidad_refinanciacion'] ?? ''),
                ]);
            }

            if ((int)($sol['requiere_cupo_refinanciacion'] ?? 0) === 1) {
                $valorCupo = max(0.0, (float)($sol['valor_adicional_solicitado'] ?? 0));
                if ((string)($sol['tipo_credito'] ?? '') === 'compra_cartera') {
                    $valorCupo = max($valorCupo, (float)($sol['compra_giro_cliente'] ?? 0));
                }
                if ($valorCupo > 0) {
                    $detalle = ((string)($sol['tipo_credito'] ?? '') === 'compra_cartera')
                        ? 'Consumo en compra de cartera #' . $creditoId . '.'
                        : 'Consumo en refinanciacion #' . $creditoId . '.';
                    $this->creditoModel->consumirCupoPropietario(
                        (int)$sol['cliente_id'],
                        $valorCupo,
                        $detalle,
                        $creditoId,
                        (int)(usuario_actual()['id'] ?? 0)
                    );
                }
            }

            $this->creditoModel->confirmarTransaccion();
        } catch (Throwable $e) {
            $this->creditoModel->revertirTransaccion();
            $mensajeError = $e instanceof RuntimeException ? $e->getMessage() : 'No fue posible guardar el credito.';
            establecer_flash('error', $mensajeError);
            $this->redirigirConContexto($ctx, [
                'hoja_credito' => 'solicitud',
                'cliente_id' => (int)$sol['cliente_id'],
            ]);
            return;
        }

        $notaDoc = '';
        if (in_array((string)$sol['estado'], ['aprobado', 'desembolsado'], true)) {
            $docs = $this->generarDocumentosSeguro($creditoId);
            $exp = $this->asegurarExpedienteSeguro($creditoId);
            if ($docs > 0) {
                $notaDoc .= ' Documentos: ' . $docs . '.';
            }
            if ($exp !== '') {
                $notaDoc .= ' ' . $exp;
            }
        }

        $this->guardarSimulacionSesion($sol, $res);
        $notaProceso = $desembolsoDirectoSolicitado
            ? ' El estado inicial quedo en aprobado; para desembolsar debes tener checklist documental en verde (listo).'
            : '';

        establecer_flash('exito', 'Credito #' . $creditoId . ' creado.' . $notaDoc . $notaProceso);
        $this->redirigirConContexto($ctx, [
            'hoja_credito' => 'operacion',
            'cliente_id' => (int)$sol['cliente_id'],
            'credito_id' => $creditoId,
        ]);
    }
    private function accionActualizarEstado(array $ctx): void
    {
        $creditoId = (int)numero_seguro($_POST['credito_id'] ?? 0);
        $estado = strtolower(trim((string)($_POST['estado_credito'] ?? '')));
        $permitidos = $this->estadosOperacionPermitidos();

        if ($creditoId <= 0 || !in_array($estado, $permitidos, true)) {
            establecer_flash('error', 'Estado de credito invalido.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
        if (!$credito) {
            establecer_flash('error', 'Credito no encontrado.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        if ($estado === 'desembolsado') {
            $validacionChecklist = $this->validarChecklistListoDesembolso($creditoId);
            if (!($validacionChecklist['ok'] ?? false)) {
                establecer_flash('error', (string)($validacionChecklist['mensaje'] ?? 'Checklist documental no listo para desembolso.'));
                $this->redirigirConContexto($ctx, [
                    'hoja_credito' => 'operacion',
                    'cliente_id' => (int)($credito['cliente_id'] ?? 0),
                    'credito_id' => $creditoId,
                ]);
                return;
            }
        }

        $actualizar = ['estado' => $estado];
        if (in_array($estado, ['aprobado', 'desembolsado'], true) && empty($credito['fecha_aprobacion'])) {
            $actualizar['fecha_aprobacion'] = date('Y-m-d');
        }

        $this->creditoModel->actualizarCredito($creditoId, $actualizar);
        $this->creditoModel->registrarHistorial([
            'credito_id' => $creditoId,
            'tipo_evento' => 'estado',
            'fecha_evento' => date('Y-m-d H:i:s'),
            'valor' => 0,
            'saldo_resultante' => (float)($credito['saldo_actual'] ?? 0),
            'observacion' => 'Cambio de estado a ' . $estado,
        ]);

        $extra = '';
        if (in_array($estado, ['aprobado', 'desembolsado'], true)) {
            $docs = $this->generarDocumentosSeguro($creditoId);
            $exp = $this->asegurarExpedienteSeguro($creditoId);
            if ($docs > 0) {
                $extra .= ' Documentos listos: ' . $docs . '.';
            }
            if ($exp !== '') {
                $extra .= ' ' . $exp;
            }
        }

        establecer_flash('exito', 'Estado actualizado.' . $extra);
        $this->redirigirConContexto($ctx, [
            'hoja_credito' => 'operacion',
            'cliente_id' => (int)($credito['cliente_id'] ?? 0),
            'credito_id' => $creditoId,
        ]);
    }

    private function accionDesembolsar(array $ctx): void
    {
        $creditoId = (int)numero_seguro($_POST['credito_id'] ?? 0);
        $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
        if (!$credito) {
            establecer_flash('error', 'Credito no encontrado para desembolso.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        $validacionChecklist = $this->validarChecklistListoDesembolso($creditoId);
        if (!($validacionChecklist['ok'] ?? false)) {
            establecer_flash('error', (string)($validacionChecklist['mensaje'] ?? 'Checklist documental no listo para desembolso.'));
            $this->redirigirConContexto($ctx, [
                'hoja_credito' => 'operacion',
                'cliente_id' => (int)($credito['cliente_id'] ?? 0),
                'credito_id' => $creditoId,
            ]);
            return;
        }

        $fecha = trim((string)($_POST['fecha_desembolso'] ?? date('Y-m-d')));
        if (strtotime($fecha) === false) {
            $fecha = date('Y-m-d');
        }

        $valor = (float)numero_seguro($_POST['valor_desembolso'] ?? ($credito['monto_solicitado'] ?? 0));
        if ($valor <= 0) {
            $valor = (float)($credito['monto_solicitado'] ?? 0);
        }
        if ($valor <= 0) {
            establecer_flash('error', 'Valor de desembolso invalido.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion', 'credito_id' => $creditoId]);
            return;
        }

        $cuenta = trim((string)($_POST['cuenta_salida'] ?? '111005 - Bancos'));
        $obs = trim((string)($_POST['observacion_desembolso'] ?? 'Desembolso registrado'));

        $this->creditoModel->actualizarCredito($creditoId, [
            'estado' => 'desembolsado',
            'fecha_aprobacion' => (string)($credito['fecha_aprobacion'] ?: $fecha),
            'fecha_desembolso' => $fecha,
            'valor_desembolso' => $valor,
            'cuenta_salida' => $cuenta,
            'observacion_desembolso' => $obs,
        ]);

        $this->creditoModel->registrarHistorial([
            'credito_id' => $creditoId,
            'tipo_evento' => 'desembolso',
            'fecha_evento' => date('Y-m-d H:i:s'),
            'valor' => $valor,
            'saldo_resultante' => (float)($credito['saldo_actual'] ?? 0),
            'observacion' => $obs,
        ]);

        $this->registrarAsiento($creditoId, $fecha, 'desembolso', 'Desembolso de credito privado', '130505 - Cartera de creditos', $cuenta !== '' ? $cuenta : '111005 - Bancos', $valor, 'Credito #' . $creditoId);

        $docs = $this->generarDocumentosSeguro($creditoId);
        $exp = $this->asegurarExpedienteSeguro($creditoId);

        $msg = 'Desembolso registrado.';
        if ($docs > 0) {
            $msg .= ' Documentos: ' . $docs . '.';
        }
        if ($exp !== '') {
            $msg .= ' ' . $exp;
        }

        establecer_flash('exito', $msg);
        $this->redirigirConContexto($ctx, [
            'hoja_credito' => 'operacion',
            'cliente_id' => (int)($credito['cliente_id'] ?? 0),
            'credito_id' => $creditoId,
        ]);
    }

    private function accionRegistrarPago(array $ctx): void
    {
        $creditoId = (int)numero_seguro($_POST['credito_id'] ?? 0);
        $fechaPago = trim((string)($_POST['fecha_pago'] ?? date('Y-m-d')));
        $valorPago = (float)numero_seguro($_POST['valor_pago'] ?? 0);
        $tipoPago = strtolower(trim((string)($_POST['tipo_pago'] ?? $this->valorPorDefectoCatalogo($this->tiposPagoPermitidos(), 'parcial'))));
        $tipoAbono = strtolower(trim((string)($_POST['tipo_abono_anticipado'] ?? $this->valorPorDefectoCatalogo($this->tiposAbonoPermitidos(), 'abono_capital'))));
        if (!in_array($tipoAbono, $this->tiposAbonoPermitidos(), true)) {
            $tipoAbono = $this->valorPorDefectoCatalogo($this->tiposAbonoPermitidos(), 'abono_capital');
        }
        $recalcOpciones = $this->opcionesRecalculo();
        $valorRecalc = strtolower(trim((string)($_POST['recalcular_automatico'] ?? $this->valorPorDefectoCatalogo($recalcOpciones, 'si'))));
        if (!in_array($valorRecalc, $recalcOpciones, true)) {
            $valorRecalc = $this->valorPorDefectoCatalogo($recalcOpciones, 'si');
        }
        $recalc = in_array($valorRecalc, ['si', '1', 'true', 'yes'], true);
        $obs = trim((string)($_POST['observacion_pago'] ?? ''));

        if ($creditoId <= 0 || $valorPago <= 0 || !in_array($tipoPago, $this->tiposPagoPermitidos(), true)) {
            establecer_flash('error', 'Datos invalidos para registrar pago.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        if (strtotime($fechaPago) === false) {
            $fechaPago = date('Y-m-d');
        }

        $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
        if (!$credito) {
            establecer_flash('error', 'Credito no encontrado para pago.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        $cuotas = $this->creditoModel->obtenerCuotasActivas($creditoId);
        if (empty($cuotas)) {
            establecer_flash('error', 'No hay cuotas activas para aplicar el pago.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion', 'credito_id' => $creditoId]);
            return;
        }

        $ap = $this->aplicarPagoSimple($cuotas, $valorPago, $tipoPago);
        if ((float)$ap['valor_aplicado'] <= 0) {
            establecer_flash('error', 'El pago no pudo aplicarse sobre cuotas vigentes.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion', 'credito_id' => $creditoId]);
            return;
        }

        foreach ($ap['cuotas_actualizadas'] as $row) {
            $this->creditoModel->actualizarCuota((int)$row['id'], [
                'capital_pagado' => $row['capital_pagado'],
                'interes_pagado' => $row['interes_pagado'],
                'mora_pagada' => $row['mora_pagada'],
                'saldo_cuota' => $row['saldo_cuota'],
                'estado' => $row['estado'],
            ]);
        }

        $saldoActual = $this->calcularSaldoActual($creditoId);
        $nuevoEstado = $saldoActual <= 0.01 ? 'cancelado' : (string)($credito['estado'] ?? 'desembolsado');
        $this->creditoModel->actualizarCredito($creditoId, [
            'saldo_actual' => $saldoActual,
            'estado' => $nuevoEstado,
            'fecha_cierre' => $nuevoEstado === 'cancelado' ? $fechaPago : ($credito['fecha_cierre'] ?? null),
        ]);

        $pagoId = $this->creditoModel->registrarPago([
            'credito_id' => $creditoId,
            'cuota_id' => $ap['cuota_referencia_id'],
            'fecha_pago' => $fechaPago,
            'valor_pagado' => $ap['valor_aplicado'],
            'tipo_pago' => $tipoPago,
            'tipo_abono_anticipado' => $tipoPago === 'anticipado' ? $tipoAbono : null,
            'recalcular_automatico' => $recalc ? 1 : 0,
            'valor_capital_aplicado' => $ap['capital_aplicado'],
            'valor_interes_aplicado' => $ap['interes_aplicado'],
            'valor_mora_aplicado' => $ap['mora_aplicada'],
            'saldo_resultante' => $saldoActual,
            'observacion' => $obs !== '' ? $obs : null,
        ]);

        $this->creditoModel->registrarHistorial([
            'credito_id' => $creditoId,
            'tipo_evento' => 'pago',
            'fecha_evento' => date('Y-m-d H:i:s'),
            'valor' => $ap['valor_aplicado'],
            'saldo_resultante' => $saldoActual,
            'observacion' => 'Pago #' . $pagoId . ' (' . $tipoPago . ')',
        ]);

        $this->registrarAsiento($creditoId, $fechaPago, 'recaudo', 'Recaudo de credito', '111005 - Bancos', '130505 - Cartera de creditos', (float)$ap['capital_aplicado'] + (float)$ap['interes_aplicado'], 'Pago #' . $pagoId);
        if ((float)$ap['mora_aplicada'] > 0) {
            $this->registrarAsiento($creditoId, $fechaPago, 'mora', 'Recaudo de mora', '111005 - Bancos', '417505 - Ingreso por mora', (float)$ap['mora_aplicada'], 'Pago #' . $pagoId);
        }

        $msg = 'Pago aplicado. Capital ' . $this->formatoMoneda((float)$ap['capital_aplicado']) . ' | Interes ' . $this->formatoMoneda((float)$ap['interes_aplicado']) . ' | Mora ' . $this->formatoMoneda((float)$ap['mora_aplicada']) . '.';
        if ((float)$ap['valor_no_aplicado'] > 0) {
            $msg .= ' No aplicado: ' . $this->formatoMoneda((float)$ap['valor_no_aplicado']) . '.';
        }

        establecer_flash('exito', $msg);
        $this->redirigirConContexto($ctx, [
            'hoja_credito' => 'operacion',
            'cliente_id' => (int)($credito['cliente_id'] ?? 0),
            'credito_id' => $creditoId,
        ]);
    }
    private function accionGenerarDocumentos(array $ctx): void
    {
        $creditoId = (int)numero_seguro($_POST['credito_id'] ?? 0);
        if ($creditoId <= 0) {
            establecer_flash('error', 'Selecciona un credito para generar documentos.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
        if (!$credito) {
            establecer_flash('error', 'Credito no encontrado.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion']);
            return;
        }

        if (!in_array((string)$credito['estado'], ['aprobado', 'desembolsado'], true)) {
            establecer_flash('error', 'Primero aprueba el credito para generar documentos.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'operacion', 'credito_id' => $creditoId]);
            return;
        }

        $docs = $this->generarDocumentosSeguro($creditoId);
        $exp = $this->asegurarExpedienteSeguro($creditoId);

        $msg = 'Documentos generados: ' . $docs . '.';
        if ($exp !== '') {
            $msg .= ' ' . $exp;
        }
        establecer_flash('exito', $msg);
        $this->redirigirConContexto($ctx, [
            'hoja_credito' => 'operacion',
            'cliente_id' => (int)($credito['cliente_id'] ?? 0),
            'credito_id' => $creditoId,
        ]);
    }

    private function accionActualizarTasaReferencia(array $ctx): void
    {
        $rol = strtolower((string)(usuario_actual()['rol'] ?? 'analista'));
        if ($rol !== 'administrador') {
            establecer_flash('error', 'Solo administrador puede sincronizar tasa de referencia.');
            $this->redirigirConContexto($ctx, ['hoja_credito' => 'base']);
            return;
        }

        $vigente = $this->creditoModel->obtenerReferenciaTasaVigente();
        $payload = [
            'tasa_corriente' => (float)($vigente['tasa_corriente'] ?? 24),
            'tasa_mora' => (float)($vigente['tasa_mora'] ?? 36),
            'numero_resolucion' => (string)($vigente['numero_resolucion'] ?? 'Pendiente por parametrizar'),
            'fecha_resolucion' => (string)($vigente['fecha_resolucion'] ?? date('Y-m-d')),
            'fecha_actualizacion' => date('Y-m-d'),
            'entidad_fuente' => (string)($vigente['entidad_fuente'] ?? 'Banco de la Republica / SFC'),
            'estado' => 'vigente',
            'observaciones' => 'Sincronizacion manual desde modulo de credito privado.',
        ];

        try {
            $this->creditoModel->guardarReferenciaTasa($payload);
            $_SESSION['estado_sincronizacion_tasa'] = ['estado' => 'ok', 'mensaje' => 'Tasa de referencia sincronizada correctamente.'];
            establecer_flash('exito', 'Tasa de referencia sincronizada.');
        } catch (Throwable $e) {
            $_SESSION['estado_sincronizacion_tasa'] = ['estado' => 'error', 'mensaje' => 'No se pudo sincronizar la tasa de referencia.'];
            establecer_flash('error', 'No se pudo sincronizar la tasa de referencia.');
        }

        $this->redirigirConContexto($ctx, ['hoja_credito' => 'base']);
    }

    private function capturarContexto(): array
    {
        $menu = strtolower(trim((string)($_POST['menu_credito'] ?? $_GET['menu_credito'] ?? 'credito')));
        if (!in_array($menu, self::MENUS, true)) {
            $menu = 'credito';
        }

        $hoja = strtolower(trim((string)($_POST['hoja_credito'] ?? $_GET['hoja_credito'] ?? 'solicitud')));
        if (!in_array($hoja, self::HOJAS, true)) {
            $hoja = $menu === 'cartera' ? 'cartera' : 'solicitud';
        }

        $clienteId = (int)numero_seguro($_POST['cliente_id_contexto'] ?? $_POST['cliente_id'] ?? $_GET['cliente_id'] ?? 0);
        $creditoId = (int)numero_seguro($_POST['credito_id'] ?? $_GET['credito_id'] ?? 0);
        $anio = (int)numero_seguro($_GET['anio'] ?? date('Y'));
        $mes = (int)numero_seguro($_GET['mes'] ?? date('n'));

        return [
            'menu_credito' => $menu,
            'hoja_credito' => $hoja,
            'cliente_id' => max(0, $clienteId),
            'credito_id' => max(0, $creditoId),
            'reporte_anio' => ($anio >= 2020 && $anio <= 2100) ? $anio : (int)date('Y'),
            'reporte_mes' => ($mes >= 1 && $mes <= 12) ? $mes : (int)date('n'),
        ];
    }

    private function redirigirConContexto(array $ctx, array $extra = []): void
    {
        $params = [
            'menu_credito' => (string)($ctx['menu_credito'] ?? 'credito'),
            'hoja_credito' => (string)($ctx['hoja_credito'] ?? 'solicitud'),
        ];

        $clienteId = (int)($ctx['cliente_id'] ?? 0);
        if ($clienteId > 0) {
            $params['cliente_id'] = $clienteId;
        }

        $creditoId = (int)($ctx['credito_id'] ?? 0);
        if ($creditoId > 0) {
            $params['credito_id'] = $creditoId;
        }

        if (isset($ctx['reporte_anio'])) {
            $params['anio'] = (int)$ctx['reporte_anio'];
        }
        if (isset($ctx['reporte_mes'])) {
            $params['mes'] = (int)$ctx['reporte_mes'];
        }

        foreach ($extra as $k => $v) {
            if ($v === null || $v === '') {
                unset($params[$k]);
                continue;
            }
            $params[$k] = $v;
        }

        $this->redirect('credito-privado', $params);
    }
    private function construirDatosVista(array $ctx): array
    {
        $clienteSeleccionadoId = (int)($ctx['cliente_id'] ?? 0);
        $creditoIdCtx = (int)($ctx['credito_id'] ?? 0);

        $clientes = $this->creditoModel->obtenerClientes();
        $clienteSeleccionado = $clienteSeleccionadoId > 0 ? $this->creditoModel->obtenerClientePorId($clienteSeleccionadoId) : null;

        $creditosTodos = $this->creditoModel->obtenerCreditos();
        $creditos = $clienteSeleccionadoId > 0
            ? array_values(array_filter($creditosTodos, static fn(array $r): bool => (int)($r['cliente_id'] ?? 0) === $clienteSeleccionadoId))
            : $creditosTodos;

        $creditoSeleccionado = null;
        if ($creditoIdCtx > 0) {
            $creditoSeleccionado = $this->creditoModel->obtenerCreditoPorId($creditoIdCtx);
            if ($creditoSeleccionado && $clienteSeleccionadoId <= 0) {
                $clienteSeleccionadoId = (int)($creditoSeleccionado['cliente_id'] ?? 0);
                $clienteSeleccionado = $clienteSeleccionadoId > 0 ? $this->creditoModel->obtenerClientePorId($clienteSeleccionadoId) : null;
            }
        }
        if (!$creditoSeleccionado && !empty($creditos)) {
            $creditoSeleccionado = $creditos[0];
        }

        $controlCarteraFull = $this->creditoModel->obtenerControlCartera();
        $controlCartera = $clienteSeleccionadoId > 0
            ? array_values(array_filter($controlCarteraFull, static fn(array $r): bool => (int)($r['cliente_id'] ?? 0) === $clienteSeleccionadoId))
            : $controlCarteraFull;

        $dashboard = $this->creditoModel->obtenerDashboard($clienteSeleccionadoId);

        $pagosCliente = $clienteSeleccionadoId > 0
            ? $this->creditoModel->obtenerPagosRecientesPorCliente($clienteSeleccionadoId, 20)
            : [];

        $cuotasCredito = [];
        $documentosCredito = [];
        $historialCredito = [];
        $integridad = null;
        if ($creditoSeleccionado) {
            $credId = (int)$creditoSeleccionado['id'];
            $cuotasCredito = $this->creditoModel->obtenerCuotasPorCredito($credId);
            $documentosCredito = $this->creditoModel->obtenerDocumentosPorCredito($credId);
            $historialCredito = $this->creditoModel->obtenerHistorialCredito($credId);

            $exp = $this->obtenerExpedienteSeguro($credId);
            if ($exp) {
                $integridad = is_array($exp['integridad'] ?? null)
                    ? $exp['integridad']
                    : $this->calcularIntegridadSeguro((int)$exp['id']);
            }
        }

        $tasaVigente = $this->creditoModel->obtenerReferenciaTasaVigente();
        $historialTasas = $this->creditoModel->obtenerHistorialTasas(8);
        $estadoSync = [];
        if (isset($_SESSION['estado_sincronizacion_tasa']) && is_array($_SESSION['estado_sincronizacion_tasa'])) {
            $estadoSync = $_SESSION['estado_sincronizacion_tasa'];
            unset($_SESSION['estado_sincronizacion_tasa']);
        }

        $simulacionActual = $this->obtenerSimulacionSesion();
        $simEntradas = is_array($simulacionActual['entradas'] ?? null) ? $simulacionActual['entradas'] : [];
        if ($clienteSeleccionadoId > 0 && (int)($simEntradas['cliente_id'] ?? 0) !== $clienteSeleccionadoId) {
            $simulacionActual = [];
        }

        $simVisual = is_array($simulacionActual['resultado'] ?? null) ? $simulacionActual['resultado'] : null;
        $simVisualFuente = 'simulada';
        if ($simVisual === null && $creditoSeleccionado) {
            $simVisual = $this->simulacionDesdeCredito($creditoSeleccionado, $cuotasCredito);
            $simVisualFuente = $simVisual ? 'referencia' : 'simulada';
        }

        $defaultsOperacion = $this->defaultsOperacionCredito();
        $politicaCupo = $this->politicaCupoPropietario();
        $cuposPorCliente = $this->creditoModel->obtenerCuposPropietarios();
        $cupoCliente = $clienteSeleccionadoId > 0 ? ($cuposPorCliente[$clienteSeleccionadoId] ?? null) : null;

        $baseComparativo = [
            'monto' => (float)($simEntradas['monto_solicitado'] ?? ($creditoSeleccionado['monto_solicitado'] ?? (float)($defaultsOperacion['monto_solicitado'] ?? 10000000))),
            'plazo_meses' => (int)($simEntradas['plazo_meses'] ?? ($creditoSeleccionado['plazo_meses'] ?? (int)($defaultsOperacion['plazo_meses'] ?? 12))),
            'tasa_corriente_anual' => (float)($simEntradas['tasa_corriente_anual'] ?? ($creditoSeleccionado['tasa_corriente_anual'] ?? (float)($tasaVigente['tasa_corriente'] ?? 24))),
            'periodicidad' => (string)($simEntradas['periodicidad'] ?? ($creditoSeleccionado['periodicidad'] ?? $this->periodicidadDefecto())),
        ];
        $sistemaComparativo = strtolower((string)($simEntradas['sistema_amortizacion'] ?? ($creditoSeleccionado['sistema_amortizacion'] ?? $this->sistemaDefecto())));
        if (!in_array($sistemaComparativo, $this->sistemasPermitidos(), true)) {
            $sistemaComparativo = $this->sistemaDefecto();
        }

        $comparativo = $this->construirComparativo($baseComparativo, $sistemaComparativo);
        $catalogosCredito = $this->obtenerCatalogosCredito();
        $codeudoresPorCliente = $this->creditoModel->obtenerCodeudoresAgrupadosPorCliente();
        $codeudoresCliente = $clienteSeleccionadoId > 0 ? ($codeudoresPorCliente[$clienteSeleccionadoId] ?? []) : [];

        $anio = (int)($ctx['reporte_anio'] ?? date('Y'));
        $mes = (int)($ctx['reporte_mes'] ?? date('n'));
        $reporte = $this->creditoModel->obtenerReporteContableMensual($anio, $mes, $clienteSeleccionadoId);

        $lineaDefectoCfg = $this->lineaDefecto();
        $politicaDefecto = $this->politicaLinea((string)($lineaDefectoCfg['value'] ?? ''));

        return [
            'menuCreditoVista' => (string)($ctx['menu_credito'] ?? 'credito'),
            'clienteSeleccionadoId' => $clienteSeleccionadoId,
            'clienteSeleccionado' => $clienteSeleccionado,
            'clientes' => $clientes,
            'clientesCatalogo' => $clientes,
            'dashboard' => $dashboard,
            'controlCartera' => $controlCartera,
            'creditos' => $creditos,
            'creditosRefinanciables' => $this->creditoModel->obtenerCreditosRefinanciables(),
            'creditoSeleccionado' => $creditoSeleccionado,
            'cuotasCredito' => $cuotasCredito,
            'documentosCredito' => $documentosCredito,
            'historialCredito' => $historialCredito,
            'pagosCliente' => $pagosCliente,
            'catalogosCredito' => $catalogosCredito,
            'codeudoresCliente' => $codeudoresCliente,
            'codeudoresPorCliente' => $codeudoresPorCliente,
            'cupoCliente' => $cupoCliente,
            'cuposPorCliente' => $cuposPorCliente,
            'simulacionActual' => $simulacionActual,
            'simulacionVisual' => $simVisual,
            'simulacionVisualFuente' => $simVisualFuente,
            'comparativoSistemas' => $comparativo,
            'parametrosComparativo' => $baseComparativo,
            'sistemaComparativoSeleccionado' => $sistemaComparativo,
            'integridadDocumental' => $integridad,
            'tasaVigente' => $tasaVigente,
            'historialTasas' => $historialTasas,
            'estadoSincronizacionTasa' => $estadoSync,
            'valoresDefecto' => [
                'monto_solicitado' => (float)($defaultsOperacion['monto_solicitado'] ?? 10000000),
                'plazo' => (int)($defaultsOperacion['plazo_meses'] ?? 12),
                'linea_producto' => (string)($lineaDefectoCfg['value'] ?? 'traslado_propietarios'),
                'modalidad_refinanciacion' => $this->valorPorDefectoCatalogo($this->modalidadesRefinanciacionPermitidas(), 'recoge_y_gira_diferencia'),
                'modalidad_compra_cartera' => $this->valorPorDefectoCatalogo($this->modalidadesCompraCarteraPermitidas(), 'compra_saldo_mas_giro'),
                'destino_credito' => (string)($defaultsOperacion['destino_credito'] ?? 'Capital de trabajo y ajustes de liquidez'),
                'garantia_texto' => (string)($defaultsOperacion['garantia_texto'] ?? 'Garantia personal y pagare'),
                'periodo_gracia_max' => (int)($defaultsOperacion['periodo_gracia_max'] ?? 24),
                'compra_descuento_pct' => (float)($defaultsOperacion['compra_descuento_pct'] ?? 5),
                'origen_operacion' => (string)($politicaDefecto['origen'] ?? 'traslado_matriz'),
                'riesgo_operacion' => (string)($politicaDefecto['riesgo'] ?? 'bajo'),
                'tasa_corriente' => (float)($tasaVigente['tasa_corriente'] ?? 24),
                'tasa_mora' => (float)($tasaVigente['tasa_mora'] ?? 36),
                'numero_resolucion_tasa' => (string)($tasaVigente['numero_resolucion'] ?? 'Pendiente por parametrizar'),
                'fecha_actualizacion_tasa' => (string)($tasaVigente['fecha_actualizacion'] ?? date('Y-m-d')),
            ],
            'politicaCupoPropietario' => $politicaCupo,
            'reporteAnio' => $anio,
            'reporteMes' => $mes,
            'reporteContable' => $reporte,
            'rolUsuario' => (string)(usuario_actual()['rol'] ?? 'analista'),
        ];
    }

    private function capturarSolicitud(): array
    {
        $tasaVigente = $this->creditoModel->obtenerReferenciaTasaVigente();
        $defaultsOperacion = $this->defaultsOperacionCredito();

        $tipoCredito = strtolower(trim((string)($_POST['tipo_credito'] ?? $this->valorPorDefectoCatalogo($this->tiposCreditoPermitidos(), 'nuevo'))));
        if (!in_array($tipoCredito, $this->tiposCreditoPermitidos(), true)) {
            $tipoCredito = $this->valorPorDefectoCatalogo($this->tiposCreditoPermitidos(), 'nuevo');
        }

        $lineaProducto = strtolower(trim((string)($_POST['linea_producto'] ?? (string)($this->lineaDefecto()['value'] ?? 'traslado_propietarios'))));
        if (!in_array($lineaProducto, $this->lineasPermitidas(), true)) {
            $lineaProducto = (string)($this->lineaDefecto()['value'] ?? 'traslado_propietarios');
        }
        $politicaLinea = $this->politicaLinea($lineaProducto);

        $clienteId = (int)numero_seguro($_POST['cliente_id'] ?? 0);
        $cliente = $clienteId > 0 ? $this->creditoModel->obtenerClientePorId($clienteId) : null;
        $tipoCliente = strtolower((string)($cliente['tipo_cliente'] ?? 'externo'));
        $esPropietario = $tipoCliente === 'propietario';
        $rol = strtolower((string)(usuario_actual()['rol'] ?? 'analista'));
        $esAdmin = $rol === 'administrador';

        $descuentoTasa = max(0, (float)numero_seguro($_POST['descuento_tasa_puntos'] ?? 0));
        if (!($esAdmin && $esPropietario)) {
            $descuentoTasa = 0.0;
        }

        $tasaRefCorriente = (float)numero_seguro(
            $_POST['tasa_referencia_corriente'] ?? ($tasaVigente['tasa_corriente'] ?? 24),
            (float)($tasaVigente['tasa_corriente'] ?? 24)
        );
        $tasaRefMora = (float)numero_seguro(
            $_POST['tasa_referencia_mora'] ?? ($tasaVigente['tasa_mora'] ?? 36),
            (float)($tasaVigente['tasa_mora'] ?? 36)
        );

        $tasaCorrienteAplicada = max(0.0, $tasaRefCorriente - $descuentoTasa);
        $tasaCorriente = $tasaCorrienteAplicada;
        if ($tasaCorriente <= 0) {
            $tasaCorriente = (float)numero_seguro($_POST['tasa_corriente'] ?? $tasaRefCorriente, $tasaRefCorriente);
        }

        $tasaMora = (float)numero_seguro($_POST['tasa_mora'] ?? $tasaRefMora, $tasaRefMora);
        if ($tasaMora < $tasaCorriente) {
            $tasaMora = $tasaCorriente;
        }

        $periodicidad = strtolower(trim((string)($_POST['periodicidad'] ?? $this->periodicidadDefecto())));
        if (!in_array($periodicidad, $this->periodicidadesPermitidas(), true)) {
            $periodicidad = $this->periodicidadDefecto();
        }

        $sistema = strtolower(trim((string)($_POST['sistema_amortizacion'] ?? $this->sistemaDefecto())));
        if (!in_array($sistema, $this->sistemasPermitidos(), true)) {
            $sistema = $this->sistemaDefecto();
        }

        $estadoInicial = strtolower(trim((string)($_POST['estado_inicial'] ?? $this->valorPorDefectoCatalogo($this->estadosInicialesPermitidos(), 'en_estudio'))));
        if (!in_array($estadoInicial, $this->estadosInicialesPermitidos(), true)) {
            $estadoInicial = $this->valorPorDefectoCatalogo($this->estadosInicialesPermitidos(), 'en_estudio');
        }

        $riesgoOperacion = strtolower(trim((string)($_POST['riesgo_operacion'] ?? (string)($politicaLinea['riesgo'] ?? 'medio'))));
        if (!in_array($riesgoOperacion, $this->riesgosPermitidos(), true)) {
            $riesgoOperacion = (string)($politicaLinea['riesgo'] ?? $this->valorPorDefectoCatalogo($this->riesgosPermitidos(), 'medio'));
        }

        $fechaActualizacionTasa = trim((string)($_POST['fecha_actualizacion_tasa'] ?? ($tasaVigente['fecha_actualizacion'] ?? date('Y-m-d'))));
        if (strtotime($fechaActualizacionTasa) === false) {
            $fechaActualizacionTasa = date('Y-m-d');
        }

        $numeroResolucionTasa = trim((string)($_POST['numero_resolucion_tasa'] ?? ($tasaVigente['numero_resolucion'] ?? 'Pendiente por parametrizar')));
        if ($numeroResolucionTasa === '') {
            $numeroResolucionTasa = 'Pendiente por parametrizar';
        }

        $creditoPadreId = (int)numero_seguro($_POST['credito_anterior_id'] ?? 0);
        $valorAdicionalSolicitado = max(0.0, (float)numero_seguro($_POST['valor_adicional_solicitado'] ?? 0));
        $abonoExtraordinario = max(0.0, (float)numero_seguro($_POST['abono_extraordinario'] ?? 0));
        $periodoGraciaMax = max(0, (int)($defaultsOperacion['periodo_gracia_max'] ?? 24));
        $periodoGraciaMeses = min($periodoGraciaMax, max(0, (int)numero_seguro($_POST['periodo_gracia_meses'] ?? 0)));
        $saldoRefinanciado = 0.0;
        $modalidadRefinanciacion = '';
        $metaModalidad = [];
        $modoMontoRefi = 'manual';
        $permiteAdicionalRefi = false;
        $permiteAbonoRefi = false;
        $permiteGraciaRefi = false;
        $requiereCodeudorRefi = false;
        $requiereCupoRefi = false;

        $modalidadCompraCartera = '';
        $metaCompraCartera = [];
        $permiteDescuentoCompra = true;
        $permiteGiroClienteCompra = true;
        $requiereCodeudorCompra = false;
        $requiereCupoCompra = false;
        $compraEntidadOrigen = trim((string)($_POST['compra_entidad_origen'] ?? ''));
        $compraObligacionOrigen = trim((string)($_POST['compra_obligacion_origen'] ?? ''));
        $compraSaldoCertificado = max(0.0, (float)numero_seguro($_POST['compra_saldo_certificado'] ?? 0));
        $compraDescuentoPct = max(0.0, min(80.0, (float)numero_seguro($_POST['compra_descuento_pct'] ?? ($defaultsOperacion['compra_descuento_pct'] ?? 5))));
        $compraValorNegociado = 0.0;
        $compraGiroCliente = max(0.0, (float)numero_seguro($_POST['compra_giro_cliente'] ?? 0));
        $compraMargenBruto = 0.0;

        if ($tipoCredito === 'refinanciacion') {
            $modalidadRefinanciacion = strtolower(trim((string)($_POST['modalidad_refinanciacion'] ?? $this->valorPorDefectoCatalogo($this->modalidadesRefinanciacionPermitidas(), 'recoge_y_gira_diferencia'))));
            if (!in_array($modalidadRefinanciacion, $this->modalidadesRefinanciacionPermitidas(), true)) {
                $modalidadRefinanciacion = $this->valorPorDefectoCatalogo($this->modalidadesRefinanciacionPermitidas(), 'recoge_y_gira_diferencia');
            }

            $metaModalidad = $this->modalidadRefinanciacion($modalidadRefinanciacion);
            $modoMontoRefi = (string)($metaModalidad['modo_monto'] ?? 'saldo_mas_adicional');
            $permiteAdicionalRefi = (bool)($metaModalidad['permite_adicional'] ?? true);
            $permiteAbonoRefi = (bool)($metaModalidad['permite_abono'] ?? false);
            $permiteGraciaRefi = (bool)($metaModalidad['permite_gracia'] ?? false);
            $requiereCodeudorRefi = (bool)($metaModalidad['requiere_codeudor'] ?? false);
            $requiereCupoRefi = (bool)($metaModalidad['requiere_cupo'] ?? false);

            if (!$permiteAdicionalRefi) {
                $valorAdicionalSolicitado = 0.0;
            }
            if (!$permiteAbonoRefi) {
                $abonoExtraordinario = 0.0;
            }
            if (!$permiteGraciaRefi) {
                $periodoGraciaMeses = 0;
            }

            if ($creditoPadreId > 0) {
                $creditoPadre = $this->creditoModel->obtenerCreditoPorId($creditoPadreId);
                if ($creditoPadre) {
                    $saldoRefinanciado = max(0.0, (float)($creditoPadre['saldo_actual'] ?? 0));
                }
            }
        } elseif ($tipoCredito === 'compra_cartera') {
            $modalidadCompraCartera = strtolower(trim((string)($_POST['modalidad_compra_cartera'] ?? $this->valorPorDefectoCatalogo($this->modalidadesCompraCarteraPermitidas(), 'compra_saldo_mas_giro'))));
            if (!in_array($modalidadCompraCartera, $this->modalidadesCompraCarteraPermitidas(), true)) {
                $modalidadCompraCartera = $this->valorPorDefectoCatalogo($this->modalidadesCompraCarteraPermitidas(), 'compra_saldo_mas_giro');
            }

            $metaCompraCartera = $this->modalidadCompraCartera($modalidadCompraCartera);
            $permiteDescuentoCompra = (bool)($metaCompraCartera['permite_descuento'] ?? true);
            $permiteGiroClienteCompra = (bool)($metaCompraCartera['permite_giro_cliente'] ?? true);
            $requiereCodeudorCompra = (bool)($metaCompraCartera['requiere_codeudor'] ?? false);
            $requiereCupoCompra = (bool)($metaCompraCartera['requiere_cupo'] ?? false);

            if (!$permiteDescuentoCompra) {
                $compraDescuentoPct = 0.0;
            }
            if (!$permiteGiroClienteCompra) {
                $compraGiroCliente = 0.0;
            }

            $compraValorNegociado = max(0.0, $compraSaldoCertificado - ($compraSaldoCertificado * ($compraDescuentoPct / 100)));
            $compraMargenBruto = max(0.0, $compraSaldoCertificado - $compraValorNegociado);

            $saldoRefinanciado = $compraSaldoCertificado;
            $valorAdicionalSolicitado = $compraGiroCliente;
            $modalidadRefinanciacion = 'compra_cartera';
            $modoMontoRefi = 'saldo_mas_adicional';
            $permiteAdicionalRefi = true;
            $permiteAbonoRefi = false;
            $permiteGraciaRefi = false;
            $requiereCodeudorRefi = $requiereCodeudorCompra;
            $requiereCupoRefi = $requiereCupoCompra;
            $abonoExtraordinario = 0.0;
            $periodoGraciaMeses = 0;
            $metaModalidad = [
                'descripcion' => (string)($metaCompraCartera['descripcion'] ?? 'Compra de cartera parametrizada.'),
            ];
        }

        $montoSolicitado = max(0.0, (float)numero_seguro($_POST['monto_solicitado'] ?? 0));
        if ($tipoCredito === 'refinanciacion') {
            switch ($modoMontoRefi) {
                case 'saldo_menos_abono':
                    $saldoBase = max(0.0, $saldoRefinanciado - $abonoExtraordinario);
                    $montoSolicitado = $permiteAdicionalRefi
                        ? max(0.0, $saldoBase + $valorAdicionalSolicitado)
                        : $saldoBase;
                    break;
                case 'solo_saldo':
                    $montoSolicitado = $permiteAdicionalRefi
                        ? max(0.0, $saldoRefinanciado + $valorAdicionalSolicitado)
                        : max(0.0, $saldoRefinanciado);
                    break;
                case 'manual':
                    $montoSolicitado = max(0.0, (float)numero_seguro($_POST['monto_solicitado'] ?? 0));
                    break;
                case 'saldo_mas_adicional':
                default:
                    $montoSolicitado = max(0.0, $saldoRefinanciado + $valorAdicionalSolicitado);
                    break;
            }
        } elseif ($tipoCredito === 'compra_cartera') {
            $montoSolicitado = max(0.0, $compraValorNegociado + $compraGiroCliente);
        }

        $destinoCredito = trim((string)($_POST['destino_credito'] ?? ''));
        if ($destinoCredito === '') {
            $destinoCredito = (string)($politicaLinea['destino'] ?? (string)($defaultsOperacion['destino_credito'] ?? 'Capital de trabajo y ajustes de liquidez'));
        }

        $garantiaTexto = trim((string)($_POST['garantia'] ?? ''));
        if ($garantiaTexto === '') {
            $garantiaTexto = (string)($defaultsOperacion['garantia_texto'] ?? 'Garantia personal y pagare');
        }

        return [
            'cliente_id' => $clienteId,
            'tipo_credito' => $tipoCredito,
            'credito_padre_id' => $creditoPadreId,
            'estado' => $estadoInicial,
            'destino_credito' => $destinoCredito,
            'monto_solicitado' => $montoSolicitado,
            'plazo_meses' => max(1, (int)numero_seguro($_POST['plazo'] ?? (int)($defaultsOperacion['plazo_meses'] ?? 12))),
            'tasa_corriente_anual' => max(0.0, $tasaCorriente),
            'tasa_mora_anual' => max(0.0, $tasaMora),
            'periodicidad' => $periodicidad,
            'sistema_amortizacion' => $sistema,
            'garantia_texto' => $garantiaTexto,
            'observaciones' => trim((string)($_POST['observaciones'] ?? '')),
            'linea_producto' => $lineaProducto,
            'origen_operacion' => (string)($politicaLinea['origen'] ?? 'operacion_privada'),
            'riesgo_operacion' => $riesgoOperacion,
            'tasa_referencia_corriente' => $tasaRefCorriente,
            'tasa_referencia_mora' => $tasaRefMora,
            'numero_resolucion_tasa' => $numeroResolucionTasa,
            'fecha_actualizacion_tasa' => $fechaActualizacionTasa,
            'descuento_tasa_puntos' => $descuentoTasa,
            'usuario_autorizo_descuento_id' => $descuentoTasa > 0 ? (int)(usuario_actual()['id'] ?? 0) : null,
            'justificacion_descuento' => trim((string)($_POST['justificacion_descuento'] ?? '')),
            'valor_adicional_solicitado' => $valorAdicionalSolicitado,
            'saldo_refinanciado' => $saldoRefinanciado,
            'modalidad_refinanciacion' => $modalidadRefinanciacion,
            'modo_monto_refinanciacion' => $modoMontoRefi,
            'abono_extraordinario' => $abonoExtraordinario,
            'periodo_gracia_meses' => $periodoGraciaMeses,
            'requiere_codeudor_refinanciacion' => $requiereCodeudorRefi ? 1 : 0,
            'requiere_cupo_refinanciacion' => $requiereCupoRefi ? 1 : 0,
            'descripcion_modalidad_refinanciacion' => (string)($metaModalidad['descripcion'] ?? ''),
            'permite_adicional_refinanciacion' => $permiteAdicionalRefi ? 1 : 0,
            'permite_abono_refinanciacion' => $permiteAbonoRefi ? 1 : 0,
            'permite_gracia_refinanciacion' => $permiteGraciaRefi ? 1 : 0,
            'modalidad_compra_cartera' => $modalidadCompraCartera,
            'compra_entidad_origen' => $compraEntidadOrigen,
            'compra_obligacion_origen' => $compraObligacionOrigen,
            'compra_saldo_certificado' => $compraSaldoCertificado,
            'compra_descuento_pct' => $compraDescuentoPct,
            'compra_valor_negociado' => $compraValorNegociado,
            'compra_giro_cliente' => $compraGiroCliente,
            'compra_margen_bruto' => $compraMargenBruto,
            'compra_requiere_descuento' => $permiteDescuentoCompra ? 1 : 0,
            'compra_requiere_giro' => $permiteGiroClienteCompra ? 1 : 0,
        ];
    }

    private function validarSolicitud(array $sol, bool $validarParaGuardar): array
    {
        $errores = [];

        $clienteId = (int)($sol['cliente_id'] ?? 0);
        $cliente = $clienteId > 0 ? $this->creditoModel->obtenerClientePorId($clienteId) : null;
        if ($clienteId <= 0 || !$cliente) {
            $errores[] = 'Selecciona un cliente valido.';
        }

        if (!in_array((string)($sol['tipo_credito'] ?? ''), $this->tiposCreditoPermitidos(), true)) {
            $errores[] = 'Tipo de credito no valido.';
        }

        if ((string)($sol['tipo_credito'] ?? '') === 'refinanciacion') {
            $creditoPadreId = (int)($sol['credito_padre_id'] ?? 0);
            $modalidadRefi = strtolower(trim((string)($sol['modalidad_refinanciacion'] ?? '')));
            $modalidadesPermitidas = $this->modalidadesRefinanciacionPermitidas();

            if (!in_array($modalidadRefi, $modalidadesPermitidas, true)) {
                $errores[] = 'Selecciona una modalidad valida de refinanciacion.';
                $modalidadRefi = $this->valorPorDefectoCatalogo($modalidadesPermitidas, 'recoge_y_gira_diferencia');
            }

            $metaModalidad = $this->modalidadRefinanciacion($modalidadRefi);
            $modoMonto = (string)($metaModalidad['modo_monto'] ?? 'saldo_mas_adicional');
            $permiteAdicional = (bool)($metaModalidad['permite_adicional'] ?? true);
            $permiteAbono = (bool)($metaModalidad['permite_abono'] ?? false);
            $permiteGracia = (bool)($metaModalidad['permite_gracia'] ?? false);
            $requiereCodeudor = (bool)($metaModalidad['requiere_codeudor'] ?? false);
            $requiereCupo = (bool)($metaModalidad['requiere_cupo'] ?? false);

            $valorAdicional = max(0.0, (float)($sol['valor_adicional_solicitado'] ?? 0));
            $abonoExtra = max(0.0, (float)($sol['abono_extraordinario'] ?? 0));
            $periodoGracia = max(0, (int)($sol['periodo_gracia_meses'] ?? 0));

            if ($creditoPadreId <= 0) {
                $errores[] = 'Para refinanciacion debes seleccionar un credito anterior.';
            } else {
                $creditoPadre = $this->creditoModel->obtenerCreditoPorId($creditoPadreId);
                if (!$creditoPadre) {
                    $errores[] = 'El credito anterior seleccionado no existe.';
                } else {
                    if ((int)($creditoPadre['cliente_id'] ?? 0) !== $clienteId) {
                        $errores[] = 'El credito anterior debe pertenecer al cliente en contexto.';
                    }

                    $estadoPadre = strtolower((string)($creditoPadre['estado'] ?? ''));
                    if (in_array($estadoPadre, ['cancelado', 'rechazado', 'refinanciado'], true)) {
                        $errores[] = 'El credito anterior no esta habilitado para refinanciacion.';
                    }

                    $saldoPadre = max(0.0, (float)($creditoPadre['saldo_actual'] ?? 0));
                    if ($saldoPadre <= 0) {
                        $errores[] = 'El credito anterior no tiene saldo pendiente para refinanciar.';
                    }

                    if (!$permiteAdicional && $valorAdicional > 0) {
                        $errores[] = 'La modalidad seleccionada no permite valor adicional.';
                    }
                    if (!$permiteAbono && $abonoExtra > 0) {
                        $errores[] = 'La modalidad seleccionada no permite abono extraordinario.';
                    }
                    if ($modoMonto === 'saldo_menos_abono' && $abonoExtra <= 0) {
                        $errores[] = 'Para esta modalidad debes registrar un abono extraordinario mayor a cero.';
                    }
                    if ($abonoExtra > ($saldoPadre + 1)) {
                        $errores[] = 'El abono extraordinario no puede superar el saldo del credito anterior.';
                    }

                    if ($permiteGracia) {
                        if ($periodoGracia <= 0) {
                            $errores[] = 'Define el periodo de gracia en meses para esta modalidad.';
                        }
                        $plazoValidacion = max(1, (int)($sol['plazo_meses'] ?? 1));
                        if ($periodoGracia >= $plazoValidacion) {
                            $errores[] = 'El periodo de gracia debe ser menor al plazo total del credito.';
                        }
                    } elseif ($periodoGracia > 0) {
                        $errores[] = 'La modalidad seleccionada no admite periodo de gracia.';
                    }

                    if ($requiereCodeudor) {
                        $codeudoresCliente = $this->creditoModel->obtenerCodeudoresPorCliente($clienteId);
                        if (empty($codeudoresCliente)) {
                            $errores[] = 'Esta modalidad exige codeudor complementario. Crea primero un codeudor en el menu Cliente.';
                        }
                    }

                    if ($requiereCupo) {
                        $politicaCupo = $this->politicaCupoPropietario();
                        if (empty($politicaCupo['habilitado'])) {
                            $errores[] = 'La modalidad seleccionada requiere cupo, pero el control de cupos esta deshabilitado en Configuracion.';
                        } else {
                            $tipoCliente = strtolower((string)($cliente['tipo_cliente'] ?? 'externo'));
                            if ($tipoCliente !== 'propietario') {
                                $errores[] = 'La modalidad seleccionada requiere cliente tipo propietario.';
                            }

                            if ($valorAdicional <= 0) {
                                $errores[] = 'La modalidad sobre cupo requiere valor adicional mayor a cero.';
                            }

                            $cupoCliente = $this->creditoModel->obtenerCupoPropietario($clienteId);
                            if (!$cupoCliente) {
                                $errores[] = 'El cliente no tiene cupo registrado. Asignalo en menu Cliente > Cupo propietario.';
                            } else {
                                $estadoCupo = strtolower((string)($cupoCliente['estado'] ?? ''));
                                if ($estadoCupo !== 'activo') {
                                    $errores[] = 'El cupo del propietario no esta activo.';
                                }
                                $vigenciaHasta = (string)($cupoCliente['vigencia_hasta'] ?? '');
                                if ($vigenciaHasta !== '' && strtotime($vigenciaHasta) !== false && strtotime($vigenciaHasta) < strtotime(date('Y-m-d'))) {
                                    $errores[] = 'El cupo del propietario esta vencido.';
                                }

                                $cupoDisponible = max(0.0, (float)($cupoCliente['cupo_disponible'] ?? 0));
                                if ($valorAdicional > ($cupoDisponible + 1)) {
                                    $errores[] = 'El valor adicional supera el cupo disponible del propietario.';
                                }
                            }
                        }
                    }

                    $montoSolicitado = (float)($sol['monto_solicitado'] ?? 0);
                    $montoEsperado = $saldoPadre + max(0, $valorAdicional);
                    switch ($modoMonto) {
                        case 'saldo_menos_abono':
                            $base = max(0.0, $saldoPadre - $abonoExtra);
                            $montoEsperado = $permiteAdicional ? ($base + max(0, $valorAdicional)) : $base;
                            break;
                        case 'solo_saldo':
                            $montoEsperado = $permiteAdicional ? ($saldoPadre + max(0, $valorAdicional)) : $saldoPadre;
                            break;
                        case 'manual':
                            $montoEsperado = $montoSolicitado;
                            break;
                        case 'saldo_mas_adicional':
                        default:
                            $montoEsperado = $saldoPadre + max(0, $valorAdicional);
                            break;
                    }

                    if ($modoMonto !== 'manual' && abs($montoEsperado - $montoSolicitado) > 1) {
                        $errores[] = 'El monto refinanciado no coincide con la modalidad seleccionada.';
                    }
                }
            }
        } elseif ((string)($sol['tipo_credito'] ?? '') === 'compra_cartera') {
            $modalidadCompra = strtolower(trim((string)($sol['modalidad_compra_cartera'] ?? '')));
            $modalidadesCompra = $this->modalidadesCompraCarteraPermitidas();

            if (!in_array($modalidadCompra, $modalidadesCompra, true)) {
                $errores[] = 'Selecciona una modalidad valida de compra de cartera.';
                $modalidadCompra = $this->valorPorDefectoCatalogo($modalidadesCompra, 'compra_saldo_mas_giro');
            }

            $metaCompra = $this->modalidadCompraCartera($modalidadCompra);
            $permiteDescuento = (bool)($metaCompra['permite_descuento'] ?? true);
            $permiteGiro = (bool)($metaCompra['permite_giro_cliente'] ?? false);
            $requiereCodeudor = (bool)($metaCompra['requiere_codeudor'] ?? false);
            $requiereCupo = (bool)($metaCompra['requiere_cupo'] ?? false);

            $saldoCertificado = max(0.0, (float)($sol['compra_saldo_certificado'] ?? 0));
            $descuentoPct = max(0.0, (float)($sol['compra_descuento_pct'] ?? 0));
            $giroCliente = max(0.0, (float)($sol['compra_giro_cliente'] ?? 0));
            $valorNegociado = max(0.0, (float)($sol['compra_valor_negociado'] ?? 0));
            $montoSolicitado = max(0.0, (float)($sol['monto_solicitado'] ?? 0));
            $entidadOrigen = trim((string)($sol['compra_entidad_origen'] ?? ''));
            $obligacionOrigen = trim((string)($sol['compra_obligacion_origen'] ?? ''));

            if ($entidadOrigen === '') {
                $errores[] = 'En compra de cartera debes registrar la entidad o acreedor origen.';
            }
            if ($obligacionOrigen === '') {
                $errores[] = 'En compra de cartera debes registrar el numero de obligacion o factura origen.';
            }
            if ($saldoCertificado <= 0) {
                $errores[] = 'El saldo certificado de compra debe ser mayor a cero.';
            }

            if (!$permiteDescuento && $descuentoPct > 0) {
                $errores[] = 'La modalidad seleccionada no permite descuento financiero.';
            }
            if ($descuentoPct < 0 || $descuentoPct > 80) {
                $errores[] = 'El descuento de compra debe estar entre 0% y 80%.';
            }

            if (!$permiteGiro && $giroCliente > 0) {
                $errores[] = 'La modalidad seleccionada no permite giro diferencial al cliente.';
            }

            if ($requiereCodeudor) {
                $codeudoresCliente = $this->creditoModel->obtenerCodeudoresPorCliente($clienteId);
                if (empty($codeudoresCliente)) {
                    $errores[] = 'Esta modalidad de compra exige codeudor complementario. Crea primero un codeudor en el menu Cliente.';
                }
            }

            if ($requiereCupo) {
                $politicaCupo = $this->politicaCupoPropietario();
                if (empty($politicaCupo['habilitado'])) {
                    $errores[] = 'La modalidad de compra seleccionada requiere cupo, pero el control de cupos esta deshabilitado en Configuracion.';
                } else {
                    $tipoCliente = strtolower((string)($cliente['tipo_cliente'] ?? 'externo'));
                    if ($tipoCliente !== 'propietario') {
                        $errores[] = 'La modalidad de compra con giro requiere cliente tipo propietario.';
                    }

                    if ($giroCliente <= 0) {
                        $errores[] = 'La modalidad de compra con cupo requiere giro diferencial mayor a cero.';
                    }

                    $cupoCliente = $this->creditoModel->obtenerCupoPropietario($clienteId);
                    if (!$cupoCliente) {
                        $errores[] = 'El cliente no tiene cupo registrado. Asignalo en menu Cliente > Cupo propietario.';
                    } else {
                        $estadoCupo = strtolower((string)($cupoCliente['estado'] ?? ''));
                        if ($estadoCupo !== 'activo') {
                            $errores[] = 'El cupo del propietario no esta activo.';
                        }
                        $vigenciaHasta = (string)($cupoCliente['vigencia_hasta'] ?? '');
                        if ($vigenciaHasta !== '' && strtotime($vigenciaHasta) !== false && strtotime($vigenciaHasta) < strtotime(date('Y-m-d'))) {
                            $errores[] = 'El cupo del propietario esta vencido.';
                        }

                        $cupoDisponible = max(0.0, (float)($cupoCliente['cupo_disponible'] ?? 0));
                        if ($giroCliente > ($cupoDisponible + 1)) {
                            $errores[] = 'El giro diferencial supera el cupo disponible del propietario.';
                        }
                    }
                }
            }

            $valorNegociadoEsperado = max(0.0, $saldoCertificado - ($saldoCertificado * ($descuentoPct / 100)));
            if (abs($valorNegociadoEsperado - $valorNegociado) > 1) {
                $errores[] = 'El valor negociado no coincide con saldo y descuento de compra.';
            }

            $montoEsperado = $valorNegociadoEsperado + $giroCliente;
            if (abs($montoEsperado - $montoSolicitado) > 1) {
                $errores[] = 'El monto total de compra no coincide con valor negociado + giro diferencial.';
            }
        }
        if ((float)($sol['monto_solicitado'] ?? 0) <= 0) {
            $errores[] = 'El monto solicitado debe ser mayor que cero.';
        }

        $plazo = (int)($sol['plazo_meses'] ?? 0);
        if ($plazo < 1 || $plazo > 360) {
            $errores[] = 'El plazo debe estar entre 1 y 360 meses.';
        }

        $tasaCorriente = (float)($sol['tasa_corriente_anual'] ?? 0);
        $tasaMora = (float)($sol['tasa_mora_anual'] ?? 0);
        if ($tasaCorriente < 0 || $tasaCorriente > 200) {
            $errores[] = 'La tasa corriente esta fuera de rango.';
        }
        if ($tasaMora < $tasaCorriente) {
            $errores[] = 'La tasa de mora no puede ser menor que la tasa corriente.';
        }

        if (!in_array((string)($sol['periodicidad'] ?? ''), $this->periodicidadesPermitidas(), true)) {
            $errores[] = 'Periodicidad no valida.';
        }

        if (!in_array((string)($sol['sistema_amortizacion'] ?? ''), $this->sistemasPermitidos(), true)) {
            $errores[] = 'Sistema de amortizacion no valido.';
        }

        if (!in_array((string)($sol['estado'] ?? ''), $this->estadosInicialesPermitidos(), true)) {
            $errores[] = 'Estado inicial no valido.';
        }

        if (!in_array((string)($sol['linea_producto'] ?? ''), $this->lineasPermitidas(), true)) {
            $errores[] = 'Linea de operacion FNB no valida.';
        }

        if (!in_array((string)($sol['riesgo_operacion'] ?? ''), $this->riesgosPermitidos(), true)) {
            $errores[] = 'Riesgo operativo no valido.';
        }

        if (trim((string)($sol['destino_credito'] ?? '')) === '') {
            $errores[] = 'El destino del credito es obligatorio.';
        }

        if ($validarParaGuardar && trim((string)($sol['garantia_texto'] ?? '')) === '') {
            $errores[] = 'La garantia es obligatoria para guardar la solicitud.';
        }

        $descuento = (float)($sol['descuento_tasa_puntos'] ?? 0);
        if ($descuento > 0) {
            $rol = strtolower((string)(usuario_actual()['rol'] ?? 'analista'));
            $tipoCliente = strtolower((string)($cliente['tipo_cliente'] ?? 'externo'));
            if ($rol !== 'administrador' || $tipoCliente !== 'propietario') {
                $errores[] = 'El descuento de tasa solo se permite para administrador con cliente propietario.';
            }

            if (trim((string)($sol['justificacion_descuento'] ?? '')) === '') {
                $errores[] = 'Debes registrar justificacion para el descuento de tasa.';
            }
        }

        return $errores;
    }
    private function simular(array $sol): array
    {
        $defaultsOperacion = $this->defaultsOperacionCredito();
        $periodos = $this->periodosDesdeMeses((int)($sol['plazo_meses'] ?? 0), (string)($sol['periodicidad'] ?? $this->periodicidadDefecto()));

        return $this->simularPorPeriodos([
            'monto' => (float)($sol['monto_solicitado'] ?? 0),
            'plazo_meses' => (int)($sol['plazo_meses'] ?? (int)($defaultsOperacion['plazo_meses'] ?? 12)),
            'tasa_corriente_anual' => (float)($sol['tasa_corriente_anual'] ?? 24),
            'periodicidad' => (string)($sol['periodicidad'] ?? $this->periodicidadDefecto()),
        ], $periodos, (string)($sol['sistema_amortizacion'] ?? $this->sistemaDefecto()));
    }

    private function simularPorPeriodos(array $base, int $periodos, string $sistema): array
    {
        $monto = max(0.0, (float)($base['monto'] ?? 0));
        $periodicidad = strtolower(trim((string)($base['periodicidad'] ?? $this->periodicidadDefecto())));
        if (!in_array($periodicidad, $this->periodicidadesPermitidas(), true)) {
            $periodicidad = $this->periodicidadDefecto();
        }

        $sistemaNormalizado = strtolower(trim($sistema));
        if (!in_array($sistemaNormalizado, ['frances', 'aleman', 'americano'], true)) {
            $sistemaNormalizado = 'frances';
        }

        $periodos = max(1, $periodos);
        $tasaAnual = max(0.0, (float)($base['tasa_corriente_anual'] ?? 0));
        $periodosAnio = max(1, $this->periodosPorAnio($periodicidad));
        $tasaPeriodica = $tasaAnual > 0
            ? pow(1 + ($tasaAnual / 100), 1 / $periodosAnio) - 1
            : 0.0;

        $saldo = $monto;
        $cuotas = [];
        $totalIntereses = 0.0;
        $totalPagar = 0.0;

        $cuotaFrances = 0.0;
        if ($sistemaNormalizado === 'frances') {
            if ($tasaPeriodica > 0) {
                $cuotaFrances = $monto * ($tasaPeriodica / (1 - pow(1 + $tasaPeriodica, -$periodos)));
            } else {
                $cuotaFrances = $monto / $periodos;
            }
        }

        $capitalConstante = $periodos > 0 ? ($monto / $periodos) : 0.0;

        for ($i = 1; $i <= $periodos; $i++) {
            $interes = $saldo * $tasaPeriodica;
            $capital = 0.0;
            $cuotaTotal = 0.0;

            if ($sistemaNormalizado === 'aleman') {
                $capital = ($i === $periodos) ? $saldo : $capitalConstante;
                $cuotaTotal = $capital + $interes;
            } elseif ($sistemaNormalizado === 'americano') {
                if ($i === $periodos) {
                    $capital = $saldo;
                    $cuotaTotal = $capital + $interes;
                } else {
                    $capital = 0.0;
                    $cuotaTotal = $interes;
                }
            } else {
                $capital = $cuotaFrances - $interes;
                if ($i === $periodos || $capital > $saldo) {
                    $capital = $saldo;
                }
                if ($capital < 0) {
                    $capital = 0;
                }
                $cuotaTotal = $capital + $interes;
            }

            $saldo = max(0.0, $saldo - $capital);
            if ($i === $periodos && $saldo > 0) {
                $capital += $saldo;
                $cuotaTotal += $saldo;
                $saldo = 0.0;
            }

            $totalIntereses += $interes;
            $totalPagar += $cuotaTotal;

            $cuotas[] = [
                'numero_cuota' => $i,
                'fecha_vencimiento' => $this->sumarDias(date('Y-m-d'), $this->diasIntervalo($periodicidad) * $i),
                'capital' => round($capital, 2),
                'interes' => round($interes, 2),
                'cuota_total' => round($cuotaTotal, 2),
                'saldo_credito' => round($saldo, 2),
            ];
        }

        $cuotaInicial = !empty($cuotas) ? (float)$cuotas[0]['cuota_total'] : 0.0;
        $cuotaFinal = !empty($cuotas) ? (float)$cuotas[count($cuotas) - 1]['cuota_total'] : 0.0;

        return [
            'sistema' => $sistemaNormalizado,
            'periodicidad' => $periodicidad,
            'periodos' => $periodos,
            'tasa_periodica' => $tasaPeriodica * 100,
            'cuota_estimada' => round($cuotaInicial, 2),
            'cuota_inicial' => round($cuotaInicial, 2),
            'cuota_final' => round($cuotaFinal, 2),
            'total_intereses' => round($totalIntereses, 2),
            'total_pagar' => round($totalPagar, 2),
            'flujo_esperado' => round($totalPagar, 2),
            'cuotas' => $cuotas,
        ];
    }

    private function construirComparativo(array $base, string $sistemaSeleccionado): array
    {
        $defaultsOperacion = $this->defaultsOperacionCredito();
        $catalogos = $this->obtenerCatalogosCredito();
        $sistemasCatalogo = is_array($catalogos['sistemas'] ?? null) ? $catalogos['sistemas'] : [];
        if (empty($sistemasCatalogo)) {
            $sistemasCatalogo = $this->catalogoSistemasDefecto();
        }

        $periodicidad = strtolower(trim((string)($base['periodicidad'] ?? $this->periodicidadDefecto())));
        if (!in_array($periodicidad, $this->periodicidadesPermitidas(), true)) {
            $periodicidad = $this->periodicidadDefecto();
        }

        $baseNormal = [
            'monto' => max(0.0, (float)($base['monto'] ?? 0)),
            'plazo_meses' => max(1, (int)($base['plazo_meses'] ?? (int)($defaultsOperacion['plazo_meses'] ?? 12))),
            'tasa_corriente_anual' => max(0.0, (float)($base['tasa_corriente_anual'] ?? 24)),
            'periodicidad' => $periodicidad,
        ];
        $periodos = $this->periodosDesdeMeses((int)$baseNormal['plazo_meses'], $periodicidad);

        $seleccionado = strtolower(trim($sistemaSeleccionado));
        if (!in_array($seleccionado, $this->sistemasPermitidos(), true)) {
            $seleccionado = $this->sistemaDefecto();
        }

        $items = [];
        foreach ($sistemasCatalogo as $sistemaItem) {
            $codigo = strtolower(trim((string)($sistemaItem['value'] ?? '')));
            if ($codigo === '') {
                continue;
            }

            $sim = $this->simularPorPeriodos($baseNormal, $periodos, $codigo);
            $items[] = [
                'codigo' => $codigo,
                'nombre' => (string)($sistemaItem['label'] ?? ucfirst($codigo)),
                'cuota_inicial' => (float)($sim['cuota_inicial'] ?? 0),
                'cuota_final' => (float)($sim['cuota_final'] ?? 0),
                'total_intereses' => (float)($sim['total_intereses'] ?? 0),
                'total_pagar' => (float)($sim['total_pagar'] ?? 0),
                'perfil' => (string)($sistemaItem['perfil'] ?? ''),
                'ventaja' => (string)($sistemaItem['ventaja'] ?? ''),
                'alerta' => (string)($sistemaItem['alerta'] ?? ''),
                'seleccionado' => ($codigo === $seleccionado),
            ];
        }

        if (empty($items)) {
            return [
                'items' => [],
                'recomendado_menor_costo' => $this->sistemaDefecto(),
                'recomendado_cuota_estable' => $this->sistemaDefecto(),
                'sistema_seleccionado' => $seleccionado,
            ];
        }

        $menorCosto = $items[0];
        $masEstable = $items[0];
        foreach ($items as $item) {
            if ((float)$item['total_intereses'] < (float)$menorCosto['total_intereses']) {
                $menorCosto = $item;
            }
            $estabilidadActual = abs((float)$item['cuota_inicial'] - (float)$item['cuota_final']);
            $estabilidadRef = abs((float)$masEstable['cuota_inicial'] - (float)$masEstable['cuota_final']);
            if ($estabilidadActual < $estabilidadRef) {
                $masEstable = $item;
            }
        }

        return [
            'items' => $items,
            'recomendado_menor_costo' => (string)($menorCosto['codigo'] ?? $this->sistemaDefecto()),
            'recomendado_cuota_estable' => (string)($masEstable['codigo'] ?? $this->sistemaDefecto()),
            'sistema_seleccionado' => $seleccionado,
        ];
    }
    private function aplicarPagoSimple(array $cuotas, float $valorPago, string $tipoPago): array
    {
        $restante = max(0.0, $valorPago);
        $tipo = strtolower(trim($tipoPago));

        $cuotasActualizadas = [];
        $capitalAplicado = 0.0;
        $interesAplicado = 0.0;
        $moraAplicada = 0.0;
        $cuotaReferenciaId = null;

        foreach ($cuotas as $cuota) {
            if ($restante <= 0) {
                break;
            }

            $saldoCuota = max(0.0, (float)($cuota['saldo_cuota'] ?? 0));
            if ($saldoCuota <= 0) {
                continue;
            }

            $moraPendiente = max(0.0, (float)($cuota['interes_mora_acumulado'] ?? 0) - (float)($cuota['mora_pagada'] ?? 0));
            $interesPendiente = max(0.0, (float)($cuota['interes_programado'] ?? 0) - (float)($cuota['interes_pagado'] ?? 0));
            $capitalPendiente = max(0.0, (float)($cuota['capital_programado'] ?? 0) - (float)($cuota['capital_pagado'] ?? 0));

            $pagoMora = 0.0;
            $pagoInteres = 0.0;
            $pagoCapital = 0.0;

            if ($tipo === 'mora') {
                $pagoMora = min($restante, $moraPendiente);
                $restante -= $pagoMora;
            } elseif ($tipo === 'anticipado') {
                $pagoCapital = min($restante, $capitalPendiente);
                $restante -= $pagoCapital;

                if ($restante > 0) {
                    $pagoInteres = min($restante, $interesPendiente);
                    $restante -= $pagoInteres;
                }

                if ($restante > 0) {
                    $pagoMora = min($restante, $moraPendiente);
                    $restante -= $pagoMora;
                }
            } else {
                $pagoMora = min($restante, $moraPendiente);
                $restante -= $pagoMora;

                if ($restante > 0) {
                    $pagoInteres = min($restante, $interesPendiente);
                    $restante -= $pagoInteres;
                }

                if ($restante > 0) {
                    $pagoCapital = min($restante, $capitalPendiente);
                    $restante -= $pagoCapital;
                }
            }

            $aplicadoCuota = $pagoMora + $pagoInteres + $pagoCapital;
            if ($aplicadoCuota <= 0) {
                continue;
            }

            if ($cuotaReferenciaId === null) {
                $cuotaReferenciaId = (int)($cuota['id'] ?? 0);
            }

            $capitalAplicado += $pagoCapital;
            $interesAplicado += $pagoInteres;
            $moraAplicada += $pagoMora;

            $nuevoSaldoCuota = max(0.0, $saldoCuota - $aplicadoCuota);
            $nuevoEstado = $nuevoSaldoCuota <= 0.01 ? 'pagada' : 'parcial';

            $cuotasActualizadas[] = [
                'id' => (int)($cuota['id'] ?? 0),
                'capital_pagado' => (float)($cuota['capital_pagado'] ?? 0) + $pagoCapital,
                'interes_pagado' => (float)($cuota['interes_pagado'] ?? 0) + $pagoInteres,
                'mora_pagada' => (float)($cuota['mora_pagada'] ?? 0) + $pagoMora,
                'saldo_cuota' => $nuevoSaldoCuota,
                'estado' => $nuevoEstado,
            ];
        }

        $valorAplicado = $valorPago - $restante;

        return [
            'valor_aplicado' => round($valorAplicado, 2),
            'valor_no_aplicado' => round(max(0.0, $restante), 2),
            'capital_aplicado' => round($capitalAplicado, 2),
            'interes_aplicado' => round($interesAplicado, 2),
            'mora_aplicada' => round($moraAplicada, 2),
            'cuotas_actualizadas' => $cuotasActualizadas,
            'cuota_referencia_id' => $cuotaReferenciaId,
        ];
    }

    private function calcularSaldoActual(int $creditoId): float
    {
        if ($creditoId <= 0) {
            return 0.0;
        }

        $cuotas = $this->creditoModel->obtenerCuotasPorCredito($creditoId);
        $saldo = 0.0;
        foreach ($cuotas as $cuota) {
            $saldo += max(0.0, (float)($cuota['saldo_cuota'] ?? 0));
        }

        return round($saldo, 2);
    }

    private function registrarAsiento(
        int $creditoId,
        string $fecha,
        string $tipoMovimiento,
        string $descripcion,
        string $cuentaDebito,
        string $cuentaCredito,
        float $valor,
        ?string $referencia = null
    ): void {
        if ($creditoId <= 0 || $valor <= 0) {
            return;
        }

        $ts = strtotime($fecha);
        if ($ts === false) {
            $ts = time();
            $fecha = date('Y-m-d');
        }

        $this->creditoModel->registrarAsientoContable([
            'credito_id' => $creditoId,
            'periodo_anio' => (int)date('Y', $ts),
            'periodo_mes' => (int)date('n', $ts),
            'fecha_asiento' => $fecha,
            'tipo_movimiento' => $tipoMovimiento,
            'descripcion' => $descripcion,
            'cuenta_debito' => $cuentaDebito,
            'cuenta_credito' => $cuentaCredito,
            'valor' => round($valor, 2),
            'referencia' => $referencia,
        ]);
    }

    private function generarDocumentosSeguro(int $creditoId): int
    {
        if ($creditoId <= 0) {
            return 0;
        }

        $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
        if (!$credito) {
            return 0;
        }

        $cuotas = $this->creditoModel->obtenerCuotasPorCredito($creditoId);
        $tipos = ['pagare', 'carta_instrucciones', 'contrato_mutuo', 'cronograma_pagos', 'certificado_desembolso'];

        foreach ($tipos as $tipo) {
            try {
                $html = $this->construirHtmlDocumento($tipo, $credito, $cuotas);
                $this->creditoModel->guardarDocumento($creditoId, $tipo, $html);
            } catch (Throwable $e) {
                continue;
            }
        }

        return $this->creditoModel->contarDocumentosGenerados($creditoId);
    }

    private function generarDocumentos(int $creditoId): int
    {
        return $this->generarDocumentosSeguro($creditoId);
    }

    private function construirHtmlDocumento(string $tipo, array $credito, array $cuotas): string
    {
        $cliente = (string)($credito['cliente_nombre'] ?? 'Cliente');
        $identificacion = (string)($credito['identificacion'] ?? '-');
        $monto = (float)($credito['monto_solicitado'] ?? 0);
        $plazo = (int)($credito['plazo_meses'] ?? 0);
        $tasa = (float)($credito['tasa_corriente_anual'] ?? 0);
        $fecha = date('Y-m-d');

        $empresa = $this->obtenerEmpresaDocumento();
        $empresaNombre = (string)($empresa['nombre'] ?? 'InversKC');
        $plantillasDocumento = $this->obtenerPlantillasDocumentalesConfig();
        $variablesPlantilla = [
            'empresa_nombre' => $empresaNombre,
            'cliente' => $cliente,
            'identificacion' => $identificacion,
            'credito_id' => (string)($credito['id'] ?? '0'),
            'monto' => $this->formatoMoneda($monto),
            'plazo_meses' => (string)$plazo,
            'tasa_ea' => number_format($tasa, 2, ',', '.') . '%',
            'fecha_emision' => $fecha,
            'ciudad' => (string)($empresa['ciudad'] ?? 'Bogota D.C.'),
        ];

        $titulo = match ($tipo) {
            'pagare' => 'Pagare',
            'carta_instrucciones' => 'Carta de instrucciones',
            'contrato_mutuo' => 'Contrato de mutuo',
            'cronograma_pagos' => 'Cronograma de pagos',
            'certificado_desembolso' => 'Certificado de desembolso',
            default => 'Documento de credito',
        };

        $contenido = '<h1>' . $this->esc($titulo) . '</h1>';
        $contenido .= '<p><strong>Empresa:</strong> ' . $this->esc($empresaNombre) . '</p>';
        $contenido .= '<p><strong>Cliente:</strong> ' . $this->esc($cliente) . ' | <strong>ID:</strong> ' . $this->esc($identificacion) . '</p>';
        $contenido .= '<p><strong>Credito #:</strong> ' . $this->esc((string)($credito['id'] ?? '0')) . ' | <strong>Fecha:</strong> ' . $this->esc($fecha) . '</p>';
        $contenido .= '<p><strong>Monto:</strong> ' . $this->esc($this->formatoMoneda($monto)) . ' | <strong>Plazo:</strong> ' . $this->esc((string)$plazo) . ' meses | <strong>Tasa EA:</strong> ' . $this->esc(number_format($tasa, 2, ',', '.')) . '%</p>';

        if ($tipo === 'cronograma_pagos') {
            $contenido .= '<table border="1" cellspacing="0" cellpadding="6" style="border-collapse:collapse;width:100%;">';
            $contenido .= '<thead><tr><th>#</th><th>Vencimiento</th><th>Capital</th><th>Interes</th><th>Cuota</th><th>Saldo</th></tr></thead><tbody>';
            foreach ($cuotas as $cuota) {
                $contenido .= '<tr>';
                $contenido .= '<td>' . $this->esc((string)($cuota['numero_cuota'] ?? 0)) . '</td>';
                $contenido .= '<td>' . $this->esc((string)($cuota['fecha_vencimiento'] ?? '-')) . '</td>';
                $contenido .= '<td>' . $this->esc($this->formatoMoneda((float)($cuota['capital_programado'] ?? $cuota['capital'] ?? 0))) . '</td>';
                $contenido .= '<td>' . $this->esc($this->formatoMoneda((float)($cuota['interes_programado'] ?? $cuota['interes'] ?? 0))) . '</td>';
                $contenido .= '<td>' . $this->esc($this->formatoMoneda((float)($cuota['cuota_total_programada'] ?? $cuota['cuota_total'] ?? 0))) . '</td>';
                $contenido .= '<td>' . $this->esc($this->formatoMoneda((float)($cuota['saldo_credito'] ?? 0))) . '</td>';
                $contenido .= '</tr>';
            }
            $contenido .= '</tbody></table>';
        }

        $clausulas = $this->resolverClausulasDocumento($tipo, $plantillasDocumento, $variablesPlantilla);
        if ($clausulas !== '') {
            $contenido .= $clausulas;
        }
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>' . $this->esc($titulo) . '</title></head><body style="font-family:Arial,Helvetica,sans-serif;font-size:13px;">' . $contenido . '</body></html>';
    }
    private function asegurarExpedienteSeguro(int $creditoId): string
    {
        if ($creditoId <= 0) {
            return '';
        }

        try {
            $expediente = $this->docModel->obtenerExpedienteActivoPorCredito($creditoId);
            if ($expediente) {
                return 'Expediente documental #' . (int)$expediente['id'] . ' en seguimiento.';
            }
        } catch (Throwable $e) {
            return '';
        }

        $credito = $this->creditoModel->obtenerCreditoPorId($creditoId);
        if (!$credito) {
            return '';
        }

        $usuarioId = (int)(usuario_actual()['id'] ?? 0);
        $empresa = $this->obtenerEmpresaDocumento();

        $cuotas = $this->creditoModel->obtenerCuotasPorCredito($creditoId);
        $fechaVencimiento = date('Y-m-d', strtotime('+12 months'));
        if (!empty($cuotas)) {
            $ultimaCuota = $cuotas[count($cuotas) - 1];
            $fechaUltima = (string)($ultimaCuota['fecha_vencimiento'] ?? '');
            if ($fechaUltima !== '') {
                $fechaVencimiento = $fechaUltima;
            }
        }

        $tipoCliente = strtolower((string)($credito['tipo_cliente'] ?? 'externo'));
        $tipoObligado = $tipoCliente === 'juridica' ? 'juridica' : 'natural';

        $payload = [
            'credito_id' => $creditoId,
            'tipo_operacion' => 'credito_privado',
            'negocio_id' => (string)($credito['codigo_cliente_inmobiliaria'] ?? ''),
            'contrato_id' => (string)($credito['contrato_id'] ?? ''),
            'tipo_obligado' => $tipoObligado,
            'nombre_obligado' => (string)($credito['cliente_nombre'] ?? ''),
            'identificacion_obligado' => (string)($credito['identificacion'] ?? ''),
            'nombre_beneficiario' => (string)($empresa['nombre'] ?? 'InversKC'),
            'firmante_nombre' => (string)($credito['cliente_nombre'] ?? ''),
            'firmante_identificacion' => (string)($credito['identificacion'] ?? ''),
            'obligado_contrato_nombre' => (string)($credito['cliente_nombre'] ?? ''),
            'obligado_contrato_identificacion' => (string)($credito['identificacion'] ?? ''),
            'fecha_suscripcion' => date('Y-m-d'),
            'fecha_vencimiento' => $fechaVencimiento,
            'monto_base' => (float)($credito['monto_solicitado'] ?? 0),
            'monto_maximo_autorizado' => (float)($credito['monto_aprobado'] ?? ($credito['monto_solicitado'] ?? 0)),
            'estado_expediente' => 'pendiente_documentos',
            'estado_juridico' => 'pendiente',
            'responsable_custodia' => (string)(usuario_actual()['nombre'] ?? ''),
            'ubicacion_original' => '',
            'archivo_original_registrado' => 0,
            'observaciones' => 'Expediente creado automaticamente desde flujo de credito privado.',
        ];

        try {
            $expedienteId = $this->docModel->crearExpediente($payload, $usuarioId);
            return 'Expediente documental #' . $expedienteId . ' creado para diligenciamiento.';
        } catch (Throwable $e) {
            return '';
        }
    }

    private function obtenerExpedienteSeguro(int $creditoId): ?array
    {
        if ($creditoId <= 0) {
            return null;
        }

        try {
            $expediente = $this->docModel->obtenerExpedienteActivoPorCredito($creditoId);
            return $expediente ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function calcularIntegridadSeguro(int $expedienteId): array
    {
        if ($expedienteId <= 0) {
            return [
                'semaforo' => 'rojo',
                'faltantes' => ['Sin expediente'],
                'pendientes_revision' => [],
                'alertas' => ['No existe expediente para evaluar integridad.'],
                'completo_validado' => false,
            ];
        }

        try {
            return $this->docModel->calcularIntegridadExpediente($expedienteId);
        } catch (Throwable $e) {
            return [
                'semaforo' => 'rojo',
                'faltantes' => ['Error de integridad'],
                'pendientes_revision' => [],
                'alertas' => ['No fue posible calcular integridad documental.'],
                'completo_validado' => false,
            ];
        }
    }

    private function obtenerChecklistSeguro(int $expedienteId): array
    {
        if ($expedienteId <= 0) {
            return [];
        }

        try {
            return $this->docModel->obtenerChecklistExpediente($expedienteId);
        } catch (Throwable $e) {
            return [];
        }
    }

    private function validarChecklistListoDesembolso(int $creditoId): array
    {
        $expediente = $this->obtenerExpedienteSeguro($creditoId);
        if (!$expediente) {
            return [
                'ok' => false,
                'mensaje' => 'No existe expediente documental activo. Genera documentos y completa checklist antes de desembolsar.',
            ];
        }

        $integridad = is_array($expediente['integridad'] ?? null)
            ? $expediente['integridad']
            : $this->calcularIntegridadSeguro((int)$expediente['id']);

        if (($integridad['completo_validado'] ?? false) && (string)($integridad['semaforo'] ?? '') === 'verde') {
            return [
                'ok' => true,
                'mensaje' => 'Checklist documental completo para desembolso.',
                'integridad' => $integridad,
            ];
        }

        $partes = [];
        if (!empty($integridad['faltantes'])) {
            $partes[] = 'Faltan: ' . implode(', ', (array)$integridad['faltantes']) . '.';
        }
        if (!empty($integridad['pendientes_revision'])) {
            $partes[] = 'Pendientes revision/aprobacion: ' . implode(', ', (array)$integridad['pendientes_revision']) . '.';
        }
        if (!empty($integridad['alertas'])) {
            $partes[] = implode(' ', (array)$integridad['alertas']);
        }

        $mensaje = implode(' ', $partes);
        if ($mensaje === '') {
            $mensaje = 'Checklist documental no listo para desembolso.';
        }

        return [
            'ok' => false,
            'mensaje' => $mensaje,
            'integridad' => $integridad,
        ];
    }

    private function simulacionDesdeCredito(array $credito, array $cuotas): ?array
    {
        if (empty($credito)) {
            return null;
        }

        if (empty($cuotas)) {
            $sim = $this->simularPorPeriodos([
                'monto' => (float)($credito['monto_solicitado'] ?? 0),
                'plazo_meses' => (int)($credito['plazo_meses'] ?? 12),
                'tasa_corriente_anual' => (float)($credito['tasa_corriente_anual'] ?? 24),
                'periodicidad' => (string)($credito['periodicidad'] ?? $this->periodicidadDefecto()),
            ], $this->periodosDesdeMeses((int)($credito['plazo_meses'] ?? 12), (string)($credito['periodicidad'] ?? $this->periodicidadDefecto())), (string)($credito['sistema_amortizacion'] ?? $this->sistemaDefecto()));

            $sim['cuota_estimada'] = (float)($credito['cuota_estimada'] ?? ($sim['cuota_estimada'] ?? 0));
            $sim['total_intereses'] = (float)($credito['total_intereses_estimado'] ?? ($sim['total_intereses'] ?? 0));
            $sim['total_pagar'] = (float)($credito['total_pagar_estimado'] ?? ($sim['total_pagar'] ?? 0));
            $sim['flujo_esperado'] = (float)($credito['flujo_esperado'] ?? ($sim['flujo_esperado'] ?? 0));
            return $sim;
        }

        $serie = [];
        $totalIntereses = 0.0;
        $totalPagar = 0.0;
        foreach ($cuotas as $row) {
            $capital = (float)($row['capital_programado'] ?? 0);
            $interes = (float)($row['interes_programado'] ?? 0);
            $cuotaTotal = (float)($row['cuota_total_programada'] ?? ($capital + $interes));
            $totalIntereses += $interes;
            $totalPagar += $cuotaTotal;

            $serie[] = [
                'numero_cuota' => (int)($row['numero_cuota'] ?? 0),
                'fecha_vencimiento' => (string)($row['fecha_vencimiento'] ?? ''),
                'capital' => $capital,
                'interes' => $interes,
                'cuota_total' => $cuotaTotal,
                'saldo_credito' => (float)($row['saldo_credito'] ?? 0),
            ];
        }

        $cuotaInicial = !empty($serie) ? (float)$serie[0]['cuota_total'] : 0.0;
        $cuotaFinal = !empty($serie) ? (float)$serie[count($serie) - 1]['cuota_total'] : 0.0;

        return [
            'sistema' => (string)($credito['sistema_amortizacion'] ?? $this->sistemaDefecto()),
            'periodicidad' => (string)($credito['periodicidad'] ?? $this->periodicidadDefecto()),
            'periodos' => count($serie),
            'cuota_estimada' => (float)($credito['cuota_estimada'] ?? $cuotaInicial),
            'cuota_inicial' => $cuotaInicial,
            'cuota_final' => $cuotaFinal,
            'total_intereses' => (float)($credito['total_intereses_estimado'] ?? $totalIntereses),
            'total_pagar' => (float)($credito['total_pagar_estimado'] ?? $totalPagar),
            'flujo_esperado' => (float)($credito['flujo_esperado'] ?? $totalPagar),
            'cuotas' => $serie,
        ];
    }

    private function obtenerSimulacionSesion(): array
    {
        $sim = $_SESSION['credito_privado_simulacion'] ?? [];
        return is_array($sim) ? $sim : [];
    }

    private function guardarSimulacionSesion(array $entradas, array $resultado): void
    {
        $_SESSION['credito_privado_simulacion'] = [
            'entradas' => $entradas,
            'resultado' => $resultado,
            'actualizado_en' => date('Y-m-d H:i:s'),
        ];
    }

    private function obtenerConfigCotizacion(): array
    {
        $cfg = $this->configModel->obtenerTodo();

        return [
            'titulo' => trim((string)($cfg['cotizacion_titulo'] ?? '')) !== ''
                ? trim((string)$cfg['cotizacion_titulo'])
                : 'Cotizacion de credito privado',
            'subtitulo' => trim((string)($cfg['cotizacion_subtitulo'] ?? '')),
            'validez_dias' => max(1, (int)numero_seguro($cfg['cotizacion_validez_dias'] ?? 15)),
            'requisitos' => (string)($cfg['cotizacion_requisitos'] ?? ''),
            'terminos' => (string)($cfg['cotizacion_terminos'] ?? ''),
            'notas' => (string)($cfg['cotizacion_notas'] ?? ''),
            'incluir_checklist_doc' => ((string)($cfg['cotizacion_incluir_checklist_doc'] ?? '1')) !== '0',
        ];
    }

    private function obtenerEmpresaDocumento(): array
    {
        $empresaDb = $this->empresaModel->obtenerSubordinadaPrincipal();
        $cfg = $this->configModel->obtenerTodo();

        $nombre = trim((string)($cfg['empresa_nombre'] ?? ''));
        if ($nombre === '') {
            $nombre = trim((string)($empresaDb['nombre'] ?? ''));
        }
        if ($nombre === '') {
            $nombre = (string)app_cfg('nombre_aplicacion', 'InversKC');
        }

        return [
            'nombre' => $nombre,
            'nit' => trim((string)($cfg['empresa_nit'] ?? ($empresaDb['nit'] ?? ''))),
            'representante_legal' => trim((string)($cfg['representante_legal'] ?? ($empresaDb['representante_legal'] ?? ''))),
            'ciudad' => trim((string)($cfg['ciudad'] ?? ($empresaDb['ciudad'] ?? 'Bogota D.C.'))),
            'direccion' => trim((string)($cfg['empresa_direccion'] ?? ($empresaDb['direccion'] ?? ''))),
            'telefono' => trim((string)($cfg['empresa_telefono'] ?? ($empresaDb['telefono'] ?? ''))),
            'correo' => trim((string)($cfg['empresa_correo'] ?? ($empresaDb['correo'] ?? ''))),
        ];
    }

    private function obtenerPlantillasDocumentalesConfig(): array
    {
        $cfg = $this->configModel->obtenerTodo();
        $def = $this->clausulasDocumentoDefecto();

        return [
            'pagare' => trim((string)($cfg['doc_pagare_clausulas'] ?? '')) !== ''
                ? trim((string)$cfg['doc_pagare_clausulas'])
                : $def['pagare'],
            'carta_instrucciones' => trim((string)($cfg['doc_carta_instrucciones_clausulas'] ?? '')) !== ''
                ? trim((string)$cfg['doc_carta_instrucciones_clausulas'])
                : $def['carta_instrucciones'],
            'contrato_mutuo' => trim((string)($cfg['doc_contrato_mutuo_clausulas'] ?? '')) !== ''
                ? trim((string)$cfg['doc_contrato_mutuo_clausulas'])
                : $def['contrato_mutuo'],
            'certificado_desembolso' => trim((string)($cfg['doc_certificado_desembolso_clausulas'] ?? '')) !== ''
                ? trim((string)$cfg['doc_certificado_desembolso_clausulas'])
                : $def['certificado_desembolso'],
        ];
    }

    private function clausulasDocumentoDefecto(): array
    {
        return [
            'pagare' => implode("\n", [
                'El deudor {{cliente}} identificado con {{identificacion}} se obliga incondicionalmente a pagar a favor de {{empresa_nombre}} la suma de {{monto}} derivada del credito #{{credito_id}}.',
                'El plazo pactado es de {{plazo_meses}} meses con tasa corriente de referencia {{tasa_ea}} EA, conforme a las condiciones comerciales aceptadas.',
                'En caso de incumplimiento, el presente pagare presta merito ejecutivo con exigibilidad inmediata conforme a la carta de instrucciones suscrita.',
            ]),
            'carta_instrucciones' => implode("\n", [
                'El firmante autoriza a {{empresa_nombre}} para diligenciar el pagare asociado al credito #{{credito_id}} por el saldo exigible, intereses y gastos permitidos.',
                'El diligenciamiento se realizara exclusivamente conforme a las condiciones del negocio principal y a los soportes de mora o incumplimiento.',
                'El deudor declara conocer que esta carta de instrucciones integra el control documental del expediente y la trazabilidad de cobro.',
            ]),
            'contrato_mutuo' => implode("\n", [
                'Entre {{empresa_nombre}} y {{cliente}} se celebra contrato de mutuo por {{monto}} correspondiente al credito #{{credito_id}}.',
                'El deudor se obliga a pagar el capital e intereses en el plazo de {{plazo_meses}} meses, bajo las condiciones aprobadas en la solicitud.',
                'Las partes reconocen como soporte de formalizacion el pagare, la carta de instrucciones y los documentos del expediente.',
            ]),
            'certificado_desembolso' => implode("\n", [
                '{{empresa_nombre}} certifica que el credito #{{credito_id}} a nombre de {{cliente}} se encuentra en proceso de desembolso por valor de {{monto}}.',
                'La presente constancia se emite en {{ciudad}} el {{fecha_emision}} para fines comerciales y de formalizacion.',
            ]),
        ];
    }

    private function resolverClausulasDocumento(string $tipo, array $plantillas, array $variables): string
    {
        $texto = trim((string)($plantillas[$tipo] ?? ''));
        if ($texto === '') {
            return '';
        }

        $texto = $this->reemplazarVariablesPlantilla($texto, $variables);
        return $this->textoAParrafosHtml($texto);
    }

    private function reemplazarVariablesPlantilla(string $texto, array $variables): string
    {
        foreach ($variables as $clave => $valor) {
            $texto = str_replace('{{' . $clave . '}}', (string)$valor, $texto);
        }

        return $texto;
    }

    private function textoAParrafosHtml(string $texto): string
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $lineas = array_values(array_filter(array_map(static fn(string $linea): string => trim($linea), $lineas), static fn(string $linea): bool => $linea !== ''));

        if (empty($lineas)) {
            return '';
        }

        $html = '';
        foreach ($lineas as $linea) {
            $html .= '<p>' . $this->esc($linea) . '</p>';
        }

        return $html;
    }
    private function textoALista(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $lineas = array_values(array_filter(array_map(static fn(string $linea): string => trim($linea), $lineas), static fn(string $linea): bool => $linea !== ''));

        return !empty($lineas) ? $lineas : $fallback;
    }

    private function requisitosDefecto(): array
    {
        return [
            'Documento de identidad vigente del solicitante.',
            'Soporte de ingresos o extractos para analisis de capacidad de pago.',
            'Soporte del negocio o destino del credito.',
            'Pagare y carta de instrucciones firmados para formalizacion.',
        ];
    }

    private function terminosDefecto(): array
    {
        return [
            'La aprobacion final esta sujeta a validacion de riesgo y verificacion documental.',
            'Las tasas se mantienen durante la vigencia de la oferta, salvo cambios regulatorios.',
            'La firma de documentos contractuales perfecciona el desembolso.',
        ];
    }
    private function catalogoTiposCreditoDefecto(): array
    {
        return [
            ['value' => 'nuevo', 'label' => 'Nuevo'],
            ['value' => 'refinanciacion', 'label' => 'Refinanciacion'],
            ['value' => 'compra_cartera', 'label' => 'Compra de cartera'],
        ];
    }

    private function catalogoLineasFnbDefecto(): array
    {
        return [
            [
                'value' => 'traslado_propietarios',
                'label' => 'Traslado credito propietarios (matriz)',
                'origen' => 'traslado_matriz',
                'riesgo' => 'bajo',
                'destino' => 'Traslado de operaciones de credito a propietarios de la inmobiliaria matriz.',
            ],
            [
                'value' => 'poliza_arrendatarios',
                'label' => 'Producto arrendatarios - Polizas',
                'origen' => 'operacion_privada',
                'riesgo' => 'bajo',
                'destino' => 'Financiacion de polizas de seguros para arrendatarios con cobertura cancelable por no pago.',
            ],
            [
                'value' => 'mantenimiento_arrendatarios',
                'label' => 'Producto arrendatarios - Mantenimiento',
                'origen' => 'operacion_privada',
                'riesgo' => 'bajo',
                'destino' => 'Plan de mantenimiento preventivo de aires acondicionados para arrendatarios, con prestacion condicionada al pago.',
            ],
            [
                'value' => 'credito_esporadico',
                'label' => 'Credito esporadico seguro',
                'origen' => 'operacion_privada',
                'riesgo' => 'medio',
                'destino' => 'Credito esporadico evaluado caso a caso bajo enfoque conservador.',
            ],
            [
                'value' => 'negociacion_documentos',
                'label' => 'Negociacion de documentos',
                'origen' => 'operacion_privada',
                'riesgo' => 'medio',
                'destino' => 'Negociacion privada de documentos y derechos economicos con prioridad en operaciones seguras.',
            ],
            [
                'value' => 'descuento_facturas',
                'label' => 'Descuento de facturas',
                'origen' => 'operacion_privada',
                'riesgo' => 'medio',
                'destino' => 'Descuento financiero de facturas de terceros con analisis de riesgo y respaldo documental.',
            ],
        ];
    }

    private function catalogoRiesgosDefecto(): array
    {
        return [
            ['value' => 'bajo', 'label' => 'Bajo'],
            ['value' => 'medio', 'label' => 'Medio'],
            ['value' => 'alto', 'label' => 'Alto'],
        ];
    }

    private function catalogoEstadosInicialesDefecto(): array
    {
        return [
            ['value' => 'en_estudio', 'label' => 'En estudio'],
            ['value' => 'aprobado', 'label' => 'Aprobado'],
            ['value' => 'rechazado', 'label' => 'Rechazado'],
            ['value' => 'desembolsado', 'label' => 'Desembolsado'],
        ];
    }

    private function catalogoEstadosOperacionDefecto(): array
    {
        return [
            ['value' => 'en_estudio', 'label' => 'En estudio'],
            ['value' => 'aprobado', 'label' => 'Aprobado'],
            ['value' => 'rechazado', 'label' => 'Rechazado'],
            ['value' => 'desembolsado', 'label' => 'Desembolsado'],
            ['value' => 'cancelado', 'label' => 'Cancelado'],
            ['value' => 'refinanciado', 'label' => 'Refinanciado'],
        ];
    }

    private function catalogoPeriodicidadesDefecto(): array
    {
        return [
            ['value' => 'mensual', 'label' => 'Mensual', 'periodos_anio' => 12, 'dias_intervalo' => 30],
            ['value' => 'quincenal', 'label' => 'Quincenal', 'periodos_anio' => 24, 'dias_intervalo' => 15],
            ['value' => 'semanal', 'label' => 'Semanal', 'periodos_anio' => 52, 'dias_intervalo' => 7],
            ['value' => 'trimestral', 'label' => 'Trimestral', 'periodos_anio' => 4, 'dias_intervalo' => 90],
        ];
    }

    private function catalogoSistemasDefecto(): array
    {
        return [
            [
                'value' => 'frances',
                'label' => 'Frances',
                'perfil' => 'Cliente que prioriza estabilidad de cuota.',
                'ventaja' => 'Cuota fija y facil de presupuestar.',
                'alerta' => 'Suele generar mayor interes total que aleman.',
            ],
            [
                'value' => 'aleman',
                'label' => 'Aleman',
                'perfil' => 'Cliente con capacidad de pago inicial mayor.',
                'ventaja' => 'Menor costo financiero total.',
                'alerta' => 'La cuota inicia mas alta y baja gradualmente.',
            ],
            [
                'value' => 'americano',
                'label' => 'Americano',
                'perfil' => 'Cliente con flujo fuerte al final del plazo.',
                'ventaja' => 'Cuotas periodicas bajas en el tramo inicial.',
                'alerta' => 'Concentra riesgo en la ultima cuota.',
            ],
        ];
    }

    private function catalogoTiposPagoDefecto(): array
    {
        return [
            ['value' => 'parcial', 'label' => 'Pago parcial'],
            ['value' => 'total', 'label' => 'Pago total'],
            ['value' => 'anticipado', 'label' => 'Pago anticipado'],
            ['value' => 'mora', 'label' => 'Pago mora'],
        ];
    }

    private function catalogoTiposAbonoDefecto(): array
    {
        return [
            ['value' => 'abono_capital', 'label' => 'Abono a capital (reduce plazo)'],
            ['value' => 'abono_cuota', 'label' => 'Abono a cuota (reduce valor mensual)'],
        ];
    }

    private function catalogoRecalculoDefecto(): array
    {
        return [
            ['value' => 'si', 'label' => 'Si'],
            ['value' => 'no', 'label' => 'No'],
        ];
    }


    private function catalogoModalidadesRefinanciacionDefecto(): array
    {
        return [
            [
                'value' => 'abono_reduce_plazo',
                'label' => 'Abono extraordinario (reduce plazo)',
                'modo_monto' => 'saldo_menos_abono',
                'permite_adicional' => false,
                'permite_abono' => true,
                'permite_gracia' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'El cliente abona capital para reducir tiempo total del credito.',
            ],
            [
                'value' => 'abono_reduce_cuota',
                'label' => 'Abono extraordinario (reduce cuota)',
                'modo_monto' => 'saldo_menos_abono',
                'permite_adicional' => false,
                'permite_abono' => true,
                'permite_gracia' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'El cliente abona capital para bajar la cuota periodica estimada.',
            ],
            [
                'value' => 'recoge_y_gira_diferencia',
                'label' => 'Nuevo credito que recoge saldo y gira diferencia',
                'modo_monto' => 'saldo_mas_adicional',
                'permite_adicional' => true,
                'permite_abono' => false,
                'permite_gracia' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Cancela credito vigente y desembolsa valor adicional al cliente.',
            ],
            [
                'value' => 'reestructuracion_sin_abono',
                'label' => 'Reestructuracion sin abono (amplia plazo)',
                'modo_monto' => 'solo_saldo',
                'permite_adicional' => false,
                'permite_abono' => false,
                'permite_gracia' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Redisena el plan de pagos sobre el saldo actual sin abono inicial.',
            ],
            [
                'value' => 'gracia_capital',
                'label' => 'Periodo de gracia a capital',
                'modo_monto' => 'solo_saldo',
                'permite_adicional' => false,
                'permite_abono' => false,
                'permite_gracia' => true,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Permite pagar intereses mientras se difiere la amortizacion de capital.',
            ],
            [
                'value' => 'gracia_total',
                'label' => 'Periodo de gracia total',
                'modo_monto' => 'solo_saldo',
                'permite_adicional' => false,
                'permite_abono' => false,
                'permite_gracia' => true,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Difiere temporalmente capital e intereses segun politica del analista.',
            ],
            [
                'value' => 'refi_con_codeudor',
                'label' => 'Refinanciacion con codeudor complementario',
                'modo_monto' => 'solo_saldo',
                'permite_adicional' => false,
                'permite_abono' => false,
                'permite_gracia' => false,
                'requiere_codeudor' => true,
                'requiere_cupo' => false,
                'descripcion' => 'Mantiene saldo y exige codeudor adicional para fortalecer garantia.',
            ],
            [
                'value' => 'refi_con_cupo',
                'label' => 'Refinanciacion sobre cupo preaprobado',
                'modo_monto' => 'saldo_mas_adicional',
                'permite_adicional' => true,
                'permite_abono' => false,
                'permite_gracia' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => true,
                'descripcion' => 'Usa cupo aprobado para adicionar recursos y refinanciar en una sola operacion.',
            ],
        ];
    }

    private function academiaRefinanciacionDefecto(): array
    {
        return [
            [
                'value' => 'periodo_gracia_capital',
                'label' => 'Periodo de gracia a capital',
                'descripcion' => 'Durante el periodo de gracia se pagan intereses, pero no se amortiza capital. El saldo de capital se mantiene y se redistribuye en las cuotas restantes.',
            ],
            [
                'value' => 'periodo_gracia_total',
                'label' => 'Periodo de gracia total',
                'descripcion' => 'Durante el periodo de gracia no se pagan capital ni intereses. Los valores se difieren segun politica y se reexpresan en el cronograma posterior.',
            ],
            [
                'value' => 'abono_extraordinario',
                'label' => 'Abono extraordinario',
                'descripcion' => 'Pago adicional al cronograma ordinario que se aplica al capital para reducir plazo o reducir cuota, segun modalidad.',
            ],
            [
                'value' => 'cupo_propietario',
                'label' => 'Cupo de propietario',
                'descripcion' => 'Limite rotativo asignado al propietario vinculado a la inmobiliaria para operaciones rapidas con control de monto, vigencia y trazabilidad.',
            ],
        ];
    }

    private function catalogoModalidadesCompraCarteraDefecto(): array
    {
        return [
            [
                'value' => 'compra_directa_saldo',
                'label' => 'Compra directa de saldo (sin giro)',
                'permite_descuento' => true,
                'permite_giro_cliente' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Se paga directamente al acreedor actual y no se gira excedente al cliente.',
            ],
            [
                'value' => 'compra_saldo_mas_giro',
                'label' => 'Compra de saldo + giro diferencial',
                'permite_descuento' => true,
                'permite_giro_cliente' => true,
                'requiere_codeudor' => false,
                'requiere_cupo' => true,
                'descripcion' => 'Se cancela la obligacion y se gira una diferencia al cliente, sujeto a cupo.',
            ],
            [
                'value' => 'factoring_con_recurso',
                'label' => 'Factoring con recurso',
                'permite_descuento' => true,
                'permite_giro_cliente' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Compra de factura con recurso contra cedente ante incumplimiento del pagador.',
            ],
            [
                'value' => 'factoring_sin_recurso',
                'label' => 'Factoring sin recurso',
                'permite_descuento' => true,
                'permite_giro_cliente' => false,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Compra de factura asumiendo riesgo principal del pagador cedido.',
            ],
            [
                'value' => 'compra_pagare_endoso',
                'label' => 'Compra de pagare endosado',
                'permite_descuento' => true,
                'permite_giro_cliente' => false,
                'requiere_codeudor' => true,
                'requiere_cupo' => false,
                'descripcion' => 'Compra de titulo valor endosado con validacion reforzada de firmantes.',
            ],
            [
                'value' => 'cartera_negociada_masiva',
                'label' => 'Cartera negociada masiva',
                'permite_descuento' => true,
                'permite_giro_cliente' => true,
                'requiere_codeudor' => false,
                'requiere_cupo' => false,
                'descripcion' => 'Compra de paquete de obligaciones con precio negociado y posible componente de liquidez.',
            ],
        ];
    }

    private function academiaCompraCarteraDefecto(): array
    {
        return [
            [
                'value' => 'compra_cartera',
                'label' => 'Compra de cartera',
                'descripcion' => 'Operacion donde INVERSKC paga una obligacion vigente del cliente ante un tercero y el cliente pasa a deberle a INVERSKC.',
            ],
            [
                'value' => 'factoring',
                'label' => 'Factoring',
                'descripcion' => 'Compra de facturas o derechos economicos por un valor menor al nominal. El margen surge de la diferencia entre nominal y valor de compra.',
            ],
            [
                'value' => 'factoring_con_recurso',
                'label' => 'Factoring con recurso',
                'descripcion' => 'Si el pagador final no paga, el cedente responde. Reduce riesgo para INVERSKC y mejora precio de compra.',
            ],
            [
                'value' => 'factoring_sin_recurso',
                'label' => 'Factoring sin recurso',
                'descripcion' => 'El riesgo principal de no pago recae en quien compra la cartera. Requiere analisis mas estricto del pagador.',
            ],
            [
                'value' => 'desembolso_diferencial',
                'label' => 'Giro diferencial',
                'descripcion' => 'Valor adicional entregado al cliente despues de cancelar su deuda base. Debe estar soportado por cupo y politica.',
            ],
            [
                'value' => 'margen_bruto',
                'label' => 'Margen bruto estimado',
                'descripcion' => 'Diferencia entre saldo nominal certificado y valor negociado de compra, antes de costos operativos.',
            ],
        ];
    }

    private function defaultsOperacionCreditoDefecto(): array
    {
        return [
            'monto_solicitado' => 10000000.0,
            'plazo_meses' => 12,
            'destino_credito' => 'Capital de trabajo y ajustes de liquidez',
            'garantia_texto' => 'Garantia personal y pagare',
            'periodo_gracia_max' => 24,
            'compra_descuento_pct' => 5.0,
        ];
    }

    private function cupoPropietarioDefecto(): array
    {
        return [
            'habilitado' => true,
            'tope' => 50000000.0,
            'porcentaje_canon_referencia' => 35.0,
            'vigencia_meses' => 12,
        ];
    }

    private function baseEstrategicaDefecto(): array
    {
        return [
            'Traslado de cartera de propietarios desde la inmobiliaria matriz.',
            'Productos para arrendatarios con control de servicio (polizas y mantenimiento).',
            'Operaciones especiales bajo criterio conservador y sin captacion de publico.',
            'Referencia de tasa legal basada en fuente oficial y resolucion vigente.',
        ];
    }

    private function parsearCatalogoSimple(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if ($value === '') {
                continue;
            }

            $label = (string)($partes[1] ?? '');
            if ($label === '') {
                $label = ucfirst(str_replace('_', ' ', $value));
            }

            $resultado[$value] = [
                'value' => $value,
                'label' => $label,
            ];
        }

        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function parsearCatalogoLineas(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if ($value === '') {
                continue;
            }

            $label = (string)($partes[1] ?? '');
            if ($label === '') {
                $label = ucfirst(str_replace('_', ' ', $value));
            }

            $origen = strtolower((string)($partes[2] ?? 'operacion_privada'));
            if (!in_array($origen, ['traslado_matriz', 'operacion_privada'], true)) {
                $origen = 'operacion_privada';
            }

            $riesgo = strtolower((string)($partes[3] ?? 'medio'));
            if (!in_array($riesgo, ['bajo', 'medio', 'alto'], true)) {
                $riesgo = 'medio';
            }

            $destino = (string)($partes[4] ?? 'Capital de trabajo y ajustes de liquidez');

            $resultado[$value] = [
                'value' => $value,
                'label' => $label,
                'origen' => $origen,
                'riesgo' => $riesgo,
                'destino' => $destino,
            ];
        }

        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function parsearCatalogoPeriodicidades(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if (!in_array($value, ['mensual', 'quincenal', 'semanal', 'trimestral'], true)) {
                continue;
            }

            $label = (string)($partes[1] ?? ucfirst($value));
            $periodosAnio = max(1, (int)numero_seguro($partes[2] ?? 12));
            $diasIntervalo = max(1, (int)numero_seguro($partes[3] ?? 30));

            $resultado[$value] = [
                'value' => $value,
                'label' => $label,
                'periodos_anio' => $periodosAnio,
                'dias_intervalo' => $diasIntervalo,
            ];
        }

        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function parsearCatalogoSistemas(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if (!in_array($value, ['frances', 'aleman', 'americano'], true)) {
                continue;
            }

            $resultado[$value] = [
                'value' => $value,
                'label' => (string)($partes[1] ?? ucfirst($value)),
                'perfil' => (string)($partes[2] ?? ''),
                'ventaja' => (string)($partes[3] ?? ''),
                'alerta' => (string)($partes[4] ?? ''),
            ];
        }

        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function parsearCatalogoModalidadesRefinanciacion(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if ($value === '') {
                continue;
            }

            $label = (string)($partes[1] ?? '');
            if ($label === '') {
                $label = ucfirst(str_replace('_', ' ', $value));
            }

            $modoMonto = strtolower((string)($partes[2] ?? 'saldo_mas_adicional'));
            if (!in_array($modoMonto, ['saldo_mas_adicional', 'saldo_menos_abono', 'solo_saldo', 'manual'], true)) {
                $modoMonto = 'saldo_mas_adicional';
            }

            $permiteAdicional = $this->boolDesdeTextoCatalogo((string)($partes[3] ?? 'si'), true);
            $permiteAbono = $this->boolDesdeTextoCatalogo((string)($partes[4] ?? 'no'), false);
            $permiteGracia = $this->boolDesdeTextoCatalogo((string)($partes[5] ?? 'no'), false);
            $requiereCodeudor = $this->boolDesdeTextoCatalogo((string)($partes[6] ?? 'no'), false);
            $descripcion = (string)($partes[7] ?? '');
            $requiereCupo = $this->boolDesdeTextoCatalogo((string)($partes[8] ?? ''), false);
            if (!isset($partes[8]) || trim((string)$partes[8]) === '') {
                $requiereCupo = $value === 'refi_con_cupo';
            }

            $resultado[$value] = [
                'value' => $value,
                'label' => $label,
                'modo_monto' => $modoMonto,
                'permite_adicional' => $permiteAdicional,
                'permite_abono' => $permiteAbono,
                'permite_gracia' => $permiteGracia,
                'requiere_codeudor' => $requiereCodeudor,
                'descripcion' => $descripcion,
                'requiere_cupo' => $requiereCupo,
            ];
        }
        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function parsearCatalogoModalidadesCompraCartera(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if ($value === '' || $value === 'compra_cartera') {
                continue;
            }

            $label = (string)($partes[1] ?? '');
            if ($label === '') {
                $label = ucfirst(str_replace('_', ' ', $value));
            }

            $permiteDescuento = $this->boolDesdeTextoCatalogo((string)($partes[2] ?? 'si'), true);
            $permiteGiroCliente = $this->boolDesdeTextoCatalogo((string)($partes[3] ?? 'no'), false);
            $requiereCodeudor = $this->boolDesdeTextoCatalogo((string)($partes[4] ?? 'no'), false);
            $requiereCupo = $this->boolDesdeTextoCatalogo((string)($partes[5] ?? 'no'), false);
            $descripcion = (string)($partes[6] ?? '');

            $resultado[$value] = [
                'value' => $value,
                'label' => $label,
                'permite_descuento' => $permiteDescuento,
                'permite_giro_cliente' => $permiteGiroCliente,
                'requiere_codeudor' => $requiereCodeudor,
                'requiere_cupo' => $requiereCupo,
                'descripcion' => $descripcion,
            ];
        }

        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function parsearAcademiaRefinanciacion(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $resultado = [];

        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '') {
                continue;
            }

            $partes = array_map(static fn(string $v): string => trim($v), explode('|', $linea));
            $value = $this->normalizarCodigoCatalogo((string)($partes[0] ?? ''));
            if ($value === '') {
                continue;
            }

            $label = (string)($partes[1] ?? '');
            if ($label === '') {
                $label = ucfirst(str_replace('_', ' ', $value));
            }

            $descripcion = (string)($partes[2] ?? '');
            if ($descripcion === '') {
                continue;
            }

            $resultado[$value] = [
                'value' => $value,
                'label' => $label,
                'descripcion' => $descripcion,
            ];
        }

        if (empty($resultado)) {
            return $fallback;
        }

        return array_values($resultado);
    }

    private function boolDesdeTextoCatalogo(string $valor, bool $default = false): bool
    {
        $normal = strtolower(trim($valor));
        if ($normal === '') {
            return $default;
        }

        if (in_array($normal, ['si', '1', 'true', 'yes', 'y', 'x'], true)) {
            return true;
        }
        if (in_array($normal, ['no', '0', 'false', 'n'], true)) {
            return false;
        }

        return $default;
    }

    private function parsearListaSimple(string $texto, array $fallback): array
    {
        $lineas = preg_split('/\R/u', trim($texto)) ?: [];
        $lineas = array_values(array_filter(array_map(static fn(string $linea): string => trim($linea), $lineas), static fn(string $linea): bool => $linea !== ''));

        return !empty($lineas) ? $lineas : $fallback;
    }

    private function normalizarCodigoCatalogo(string $valor): string
    {
        $valor = strtolower(trim($valor));
        if ($valor === '') {
            return '';
        }

        $valor = str_replace(['-', ' '], '_', $valor);
        $valor = preg_replace('/[^a-z0-9_]/', '', $valor) ?? '';

        return trim($valor, '_');
    }

    private function obtenerCatalogosCredito(): array
    {
        if ($this->catalogosCreditoCache !== null) {
            return $this->catalogosCreditoCache;
        }

        $cfg = $this->configModel->obtenerTodo();

        $tiposDefecto = $this->catalogoTiposCreditoDefecto();
        $lineasDefecto = $this->catalogoLineasFnbDefecto();
        $riesgosDefecto = $this->catalogoRiesgosDefecto();
        $estadosInicialesDefecto = $this->catalogoEstadosInicialesDefecto();
        $estadosOperacionDefecto = $this->catalogoEstadosOperacionDefecto();
        $periodicidadesDefecto = $this->catalogoPeriodicidadesDefecto();
        $sistemasDefecto = $this->catalogoSistemasDefecto();
        $tiposPagoDefecto = $this->catalogoTiposPagoDefecto();
        $tiposAbonoDefecto = $this->catalogoTiposAbonoDefecto();
        $recalculoDefecto = $this->catalogoRecalculoDefecto();
        $modalidadesRefiDefecto = $this->catalogoModalidadesRefinanciacionDefecto();
        $academiaRefiDefecto = $this->academiaRefinanciacionDefecto();
        $modalidadesCompraDefecto = $this->catalogoModalidadesCompraCarteraDefecto();
        $academiaCompraDefecto = $this->academiaCompraCarteraDefecto();
        $defaultsOperacionDefecto = $this->defaultsOperacionCreditoDefecto();
        $cupoPropietarioDefecto = $this->cupoPropietarioDefecto();
        $baseDefecto = $this->baseEstrategicaDefecto();

        $catalogos = [
            'tipos_credito' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_tipos'] ?? ''), $tiposDefecto),
            'lineas_fnb' => $this->parsearCatalogoLineas((string)($cfg['credito_catalogo_lineas_fnb'] ?? ''), $lineasDefecto),
            'riesgos' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_riesgos'] ?? ''), $riesgosDefecto),
            'estados_iniciales' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_estados_iniciales'] ?? ''), $estadosInicialesDefecto),
            'estados_operacion' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_estados_operacion'] ?? ''), $estadosOperacionDefecto),
            'periodicidades' => $this->parsearCatalogoPeriodicidades((string)($cfg['credito_catalogo_periodicidades'] ?? ''), $periodicidadesDefecto),
            'sistemas' => $this->parsearCatalogoSistemas((string)($cfg['credito_catalogo_sistemas_amortizacion'] ?? ''), $sistemasDefecto),
            'tipos_pago' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_tipos_pago'] ?? ''), $tiposPagoDefecto),
            'tipos_abono' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_tipos_abono_anticipado'] ?? ''), $tiposAbonoDefecto),
            'recalculo' => $this->parsearCatalogoSimple((string)($cfg['credito_catalogo_recalculo_automatico'] ?? ''), $recalculoDefecto),
            'modalidades_refinanciacion' => $this->parsearCatalogoModalidadesRefinanciacion((string)($cfg['credito_catalogo_modalidades_refinanciacion'] ?? ''), $modalidadesRefiDefecto),
            'academia_refinanciacion' => $this->parsearAcademiaRefinanciacion((string)($cfg['credito_academia_refinanciacion'] ?? ''), $academiaRefiDefecto),
            'modalidades_compra_cartera' => $this->parsearCatalogoModalidadesCompraCartera((string)($cfg['credito_catalogo_modalidades_compra_cartera'] ?? ''), $modalidadesCompraDefecto),
            'academia_compra_cartera' => $this->parsearAcademiaRefinanciacion((string)($cfg['credito_academia_compra_cartera'] ?? ''), $academiaCompraDefecto),
            'operacion_defaults' => [
                'monto_solicitado' => max(100000.0, (float)numero_seguro($cfg['credito_default_monto_solicitado'] ?? $defaultsOperacionDefecto['monto_solicitado'], (float)$defaultsOperacionDefecto['monto_solicitado'])),
                'plazo_meses' => max(1, (int)numero_seguro($cfg['credito_default_plazo_meses'] ?? $defaultsOperacionDefecto['plazo_meses'], (int)$defaultsOperacionDefecto['plazo_meses'])),
                'destino_credito' => trim((string)($cfg['credito_default_destino_credito'] ?? $defaultsOperacionDefecto['destino_credito'])) !== ''
                    ? trim((string)($cfg['credito_default_destino_credito'] ?? $defaultsOperacionDefecto['destino_credito']))
                    : (string)$defaultsOperacionDefecto['destino_credito'],
                'garantia_texto' => trim((string)($cfg['credito_default_garantia'] ?? $defaultsOperacionDefecto['garantia_texto'])) !== ''
                    ? trim((string)($cfg['credito_default_garantia'] ?? $defaultsOperacionDefecto['garantia_texto']))
                    : (string)$defaultsOperacionDefecto['garantia_texto'],
                'periodo_gracia_max' => max(0, (int)numero_seguro($cfg['credito_default_periodo_gracia_max'] ?? $defaultsOperacionDefecto['periodo_gracia_max'], (int)$defaultsOperacionDefecto['periodo_gracia_max'])),
                'compra_descuento_pct' => max(0.0, min(80.0, (float)numero_seguro($cfg['credito_default_compra_descuento_pct'] ?? $defaultsOperacionDefecto['compra_descuento_pct'], (float)$defaultsOperacionDefecto['compra_descuento_pct']))),
            ],
            'cupo_propietario' => [
                'habilitado' => $this->boolDesdeTextoCatalogo((string)($cfg['credito_cupo_propietario_habilitado'] ?? ($cupoPropietarioDefecto['habilitado'] ? '1' : '0')), (bool)$cupoPropietarioDefecto['habilitado']),
                'tope' => max(0.0, (float)numero_seguro($cfg['credito_cupo_propietario_tope'] ?? $cupoPropietarioDefecto['tope'], (float)$cupoPropietarioDefecto['tope'])),
                'porcentaje_canon_referencia' => max(0.0, min(100.0, (float)numero_seguro($cfg['credito_cupo_propietario_porcentaje_canon'] ?? $cupoPropietarioDefecto['porcentaje_canon_referencia'], (float)$cupoPropietarioDefecto['porcentaje_canon_referencia']))),
                'vigencia_meses' => max(1, (int)numero_seguro($cfg['credito_cupo_propietario_vigencia_meses'] ?? $cupoPropietarioDefecto['vigencia_meses'], (int)$cupoPropietarioDefecto['vigencia_meses'])),
            ],
            'base_estrategica' => $this->parsearListaSimple((string)($cfg['credito_base_estrategica_items'] ?? ''), $baseDefecto),
        ];

        $this->catalogosCreditoCache = $catalogos;

        return $catalogos;
    }

    private function extraerValoresCatalogo(array $items): array
    {
        $valores = [];
        foreach ($items as $item) {
            $valor = strtolower(trim((string)($item['value'] ?? '')));
            if ($valor === '') {
                continue;
            }
            $valores[] = $valor;
        }

        return array_values(array_unique($valores));
    }

    private function tiposCreditoPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['tipos_credito'] ?? []));
    }

    private function lineasPermitidas(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['lineas_fnb'] ?? []));
    }

    private function riesgosPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['riesgos'] ?? []));
    }

    private function estadosInicialesPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['estados_iniciales'] ?? []));
    }

    private function estadosOperacionPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['estados_operacion'] ?? []));
    }

    private function periodicidadesPermitidas(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['periodicidades'] ?? []));
    }

    private function sistemasPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['sistemas'] ?? []));
    }

    private function tiposPagoPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['tipos_pago'] ?? []));
    }

    private function tiposAbonoPermitidos(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['tipos_abono'] ?? []));
    }

    private function opcionesRecalculo(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['recalculo'] ?? []));
    }

    private function modalidadesRefinanciacionPermitidas(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['modalidades_refinanciacion'] ?? []));
    }

    private function modalidadesCompraCarteraPermitidas(): array
    {
        return $this->extraerValoresCatalogo((array)($this->obtenerCatalogosCredito()['modalidades_compra_cartera'] ?? []));
    }

    private function defaultsOperacionCredito(): array
    {
        $fallback = $this->defaultsOperacionCreditoDefecto();
        $defaults = (array)($this->obtenerCatalogosCredito()['operacion_defaults'] ?? []);
        return [
            'monto_solicitado' => max(100000.0, (float)($defaults['monto_solicitado'] ?? $fallback['monto_solicitado'])),
            'plazo_meses' => max(1, (int)($defaults['plazo_meses'] ?? $fallback['plazo_meses'])),
            'destino_credito' => trim((string)($defaults['destino_credito'] ?? $fallback['destino_credito'])) !== ''
                ? trim((string)($defaults['destino_credito'] ?? $fallback['destino_credito']))
                : (string)$fallback['destino_credito'],
            'garantia_texto' => trim((string)($defaults['garantia_texto'] ?? $fallback['garantia_texto'])) !== ''
                ? trim((string)($defaults['garantia_texto'] ?? $fallback['garantia_texto']))
                : (string)$fallback['garantia_texto'],
            'periodo_gracia_max' => max(0, (int)($defaults['periodo_gracia_max'] ?? $fallback['periodo_gracia_max'])),
            'compra_descuento_pct' => max(0.0, min(80.0, (float)($defaults['compra_descuento_pct'] ?? $fallback['compra_descuento_pct']))),
        ];
    }

    private function politicaCupoPropietario(): array
    {
        $fallback = $this->cupoPropietarioDefecto();
        $politica = (array)($this->obtenerCatalogosCredito()['cupo_propietario'] ?? []);
        return [
            'habilitado' => !empty($politica['habilitado']),
            'tope' => max(0.0, (float)($politica['tope'] ?? $fallback['tope'])),
            'porcentaje_canon_referencia' => max(0.0, min(100.0, (float)($politica['porcentaje_canon_referencia'] ?? $fallback['porcentaje_canon_referencia']))),
            'vigencia_meses' => max(1, (int)($politica['vigencia_meses'] ?? $fallback['vigencia_meses'])),
        ];
    }

    private function modalidadRefinanciacion(string $codigo): array
    {
        $codigo = strtolower(trim($codigo));
        $items = (array)($this->obtenerCatalogosCredito()['modalidades_refinanciacion'] ?? []);
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (strtolower((string)($item['value'] ?? '')) === $codigo) {
                return $item;
            }
        }

        if (!empty($items) && is_array($items[0])) {
            return $items[0];
        }

        $fallback = $this->catalogoModalidadesRefinanciacionDefecto();
        return $fallback[0];
    }

    private function modalidadCompraCartera(string $codigo): array
    {
        $codigo = strtolower(trim($codigo));
        $items = (array)($this->obtenerCatalogosCredito()['modalidades_compra_cartera'] ?? []);
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (strtolower((string)($item['value'] ?? '')) === $codigo) {
                return $item;
            }
        }

        if (!empty($items) && is_array($items[0])) {
            return $items[0];
        }

        $fallback = $this->catalogoModalidadesCompraCarteraDefecto();
        return $fallback[0];
    }

    private function valorPorDefectoCatalogo(array $permitidos, string $fallback): string
    {
        if (in_array($fallback, $permitidos, true)) {
            return $fallback;
        }

        return !empty($permitidos) ? (string)$permitidos[0] : $fallback;
    }

    private function lineaDefecto(): array
    {
        $lineas = (array)($this->obtenerCatalogosCredito()['lineas_fnb'] ?? []);
        if (!empty($lineas) && is_array($lineas[0])) {
            return $lineas[0];
        }

        $fallback = $this->catalogoLineasFnbDefecto();
        return $fallback[0];
    }

    private function periodicidadDefecto(): string
    {
        return $this->valorPorDefectoCatalogo($this->periodicidadesPermitidas(), 'mensual');
    }

    private function sistemaDefecto(): string
    {
        return $this->valorPorDefectoCatalogo($this->sistemasPermitidos(), 'frances');
    }

    private function politicaLinea(string $linea): array
    {
        $codigo = strtolower(trim($linea));
        $lineas = (array)($this->obtenerCatalogosCredito()['lineas_fnb'] ?? []);
        foreach ($lineas as $item) {
            $valor = strtolower(trim((string)($item['value'] ?? '')));
            if ($valor !== '' && $valor === $codigo) {
                return [
                    'value' => $valor,
                    'label' => (string)($item['label'] ?? ucfirst($valor)),
                    'origen' => (string)($item['origen'] ?? 'operacion_privada'),
                    'riesgo' => (string)($item['riesgo'] ?? 'medio'),
                    'destino' => (string)($item['destino'] ?? 'Capital de trabajo y ajustes de liquidez'),
                ];
            }
        }

        $defecto = $this->lineaDefecto();
        return [
            'value' => (string)($defecto['value'] ?? 'traslado_propietarios'),
            'label' => (string)($defecto['label'] ?? 'Traslado credito propietarios (matriz)'),
            'origen' => (string)($defecto['origen'] ?? 'operacion_privada'),
            'riesgo' => (string)($defecto['riesgo'] ?? 'medio'),
            'destino' => (string)($defecto['destino'] ?? 'Capital de trabajo y ajustes de liquidez'),
        ];
    }

    private function periodosDesdeMeses(int $plazoMeses, string $periodicidad): int
    {
        $plazoMeses = max(1, $plazoMeses);
        $periodosAnio = max(1, $this->periodosPorAnio($periodicidad));
        return max(1, (int)round($plazoMeses * ($periodosAnio / 12)));
    }

    private function periodosPorAnio(string $periodicidad): int
    {
        $codigo = strtolower(trim($periodicidad));
        $periodicidades = (array)($this->obtenerCatalogosCredito()['periodicidades'] ?? []);
        foreach ($periodicidades as $item) {
            if (strtolower((string)($item['value'] ?? '')) === $codigo) {
                return max(1, (int)($item['periodos_anio'] ?? 12));
            }
        }

        return match ($codigo) {
            'quincenal' => 24,
            'semanal' => 52,
            'trimestral' => 4,
            default => 12,
        };
    }

    private function diasIntervalo(string $periodicidad): int
    {
        $codigo = strtolower(trim($periodicidad));
        $periodicidades = (array)($this->obtenerCatalogosCredito()['periodicidades'] ?? []);
        foreach ($periodicidades as $item) {
            if (strtolower((string)($item['value'] ?? '')) === $codigo) {
                return max(1, (int)($item['dias_intervalo'] ?? 30));
            }
        }

        return match ($codigo) {
            'quincenal' => 15,
            'semanal' => 7,
            'trimestral' => 90,
            default => 30,
        };
    }

    private function sumarDias(string $fechaBase, int $dias): string
    {
        try {
            $dt = new DateTime($fechaBase);
            $dt->modify('+' . max(0, $dias) . ' days');
            return $dt->format('Y-m-d');
        } catch (Throwable $e) {
            return date('Y-m-d', strtotime('+' . max(0, $dias) . ' days'));
        }
    }

    private function formatoMoneda(float $valor): string
    {
        return '$' . number_format($valor, 0, ',', '.');
    }

    private function esc(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}

