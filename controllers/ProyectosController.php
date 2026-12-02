<?php
declare(strict_types=1);

class ProyectosController extends BaseController
{
    private ProyectoController $proyectoController;
    private ConfigProyecto $configProyectoModel;
    private ProyectoCatalogo $proyectoCatalogoModel;
    private Inmueble $inmuebleModel;

    public function __construct()
    {
        $pdo = Database::getInstance();
        $this->proyectoController = new ProyectoController($pdo);
        $this->configProyectoModel = new ConfigProyecto($pdo);
        $this->proyectoCatalogoModel = new ProyectoCatalogo($pdo);
        $this->inmuebleModel = new Inmueble();
    }

    public function index(): void
    {
        requerir_autenticacion();

        $respuesta = $this->proyectoController->index();
        $this->render('proyectos/index', [
            'tituloPagina' => 'Activos y Fichas Base',
            'rutaActiva' => 'proyectos',
            'proyectos' => (array)($respuesta['proyectos'] ?? []),
        ]);
    }

    public function form(): void
    {
        requerir_autenticacion();

        $this->render('proyectos/form', [
            'tituloPagina' => 'Nueva Ficha Base',
            'rutaActiva' => 'proyectos-form',
            'modoFormulario' => 'create',
            'proyecto' => [],
            'proyectosDisponibles' => $this->proyectosParaSelector(),
            'documentosNormativos' => [],
            'catalogosProyecto' => $this->proyectoCatalogoModel->obtenerCatalogosConOpciones(),
            'activosOrigen' => $this->inmuebleModel->listarParaContextoPatrimonial(500),
        ]);
    }

    public function store(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos-form')) {
            return;
        }

        $capituloProyecto = $this->normalizarCapituloProyecto($_POST['capitulo_proyecto'] ?? 'cap1');
        $nombre = trim((string)($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            establecer_flash('error', 'El nombre de la ficha base es obligatorio.');
            $this->redirect('proyectos-form', ['capitulo_proyecto' => $capituloProyecto]);
        }

        try {
            $payload = $this->normalizarInputProyecto($_POST);
            $resultado = $this->proyectoController->store($payload);
            $proyectoId = (int)($resultado['id'] ?? 0);
            $postConPlanos = $_POST;
            $requiereUpdate = $this->incorporarPlanosGeneralesPdf($proyectoId, $postConPlanos);
            $requiereUpdate = $this->incorporarImagenesProgramaProyecto($proyectoId, $postConPlanos) || $requiereUpdate;
            if ($requiereUpdate) {
                $this->proyectoController->update($proyectoId, $this->normalizarInputProyecto($postConPlanos));
            }
            $documentosGuardados = $this->guardarDocumentosNormativos($proyectoId);

            establecer_flash('exito', 'Ficha base creada correctamente.' . ($documentosGuardados > 0 ? ' Documentos normativos cargados: ' . $documentosGuardados . '.' : ''));
            $this->redirect('proyectos-show', ['id' => $proyectoId]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible crear la ficha base: ' . $error->getMessage());
            $this->redirect('proyectos-form', ['capitulo_proyecto' => $capituloProyecto]);
        }
    }

    public function storeRapidoJson(): void
    {
        requerir_autenticacion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'La solicitud no es valida o la sesion expiro.',
            ], 422);
            return;
        }

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $tipoProyecto = $this->normalizarCodigoProyectoRapido($_POST['tipo_proyecto'] ?? '');
        $ciudad = trim((string)($_POST['ciudad'] ?? ''));
        $usoPrincipal = $this->normalizarCodigoProyectoRapido($_POST['uso_principal'] ?? '');

        $errores = [];
        if ($nombre === '') {
            $errores[] = 'El nombre de la ficha base es obligatorio.';
        }
        if ($tipoProyecto === '') {
            $errores[] = 'El tipo de ficha base es obligatorio.';
        }
        if ($ciudad === '') {
            $errores[] = 'La ciudad es obligatoria.';
        }
        if ($usoPrincipal === '') {
            $errores[] = 'El uso principal es obligatorio.';
        }
        if ($errores !== []) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => implode(' ', $errores),
            ], 422);
            return;
        }

        $tipoIngreso = $this->normalizarCodigoProyectoRapido($_POST['tipo_ingreso_principal'] ?? '');
        if ($tipoIngreso === '') {
            $tipoIngreso = in_array($tipoProyecto, ['inmueble_para_renta', 'edificio_renta', 'construccion_para_operador'], true)
                ? 'renta_inmobiliaria'
                : 'mixto';
        }

        $areaEstimada = numero_seguro($_POST['area_estimada'] ?? 0);
        $input = [
            'nombre' => $nombre,
            'tipo_proyecto' => $tipoProyecto,
            'ciudad' => $ciudad,
            'sector' => $this->cadenaONull($_POST['sector'] ?? null),
            'uso_principal' => $usoPrincipal,
            'area_lote' => $areaEstimada,
            'area_construible' => $areaEstimada,
            'area_rentable' => $areaEstimada,
            'fecha_cierre_estimada' => $this->cadenaONull($_POST['fecha_estimada_entrega'] ?? null),
            'responsable' => $this->cadenaONull($_POST['responsable'] ?? null),
            'observaciones' => $this->cadenaONull($_POST['observaciones'] ?? null),
            'estado' => 'borrador',
            'escenario' => 'esperado',
            'tipo_ingreso_principal' => $tipoIngreso,
            'tipologias_json' => '[]',
            'costos_json' => '[]',
            'cronograma_json' => '[]',
            'costos_directos_json' => '[]',
            'costos_indirectos_json' => '[]',
            'costos_financieros_json' => '[]',
            'otros_costos_detalle_json' => '[]',
            'ingresos_detalle_json' => '[]',
            'riesgos_detalle_json' => '[]',
        ];

        try {
            $payload = $this->normalizarInputProyecto($input);
            $resultado = $this->proyectoController->store($payload);
            $proyectoId = (int)($resultado['id'] ?? 0);
            $proyecto = $this->formatearProyectoSelector($this->proyectoController->show($proyectoId)['proyecto'] ?? []);

            $this->responderJson([
                'ok' => true,
                'mensaje' => 'Ficha base creada en borrador correctamente.',
                'proyecto' => $proyecto,
                'proyecto_id' => $proyectoId,
                'url_editar' => ruta_url('proyectos-edit', ['id' => $proyectoId]),
                'url_ver' => ruta_url('proyectos-show', ['id' => $proyectoId]),
            ]);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'No fue posible crear la ficha base rapida: ' . $error->getMessage(),
            ], 500);
        }
    }

    public function edit(): void
    {
        requerir_autenticacion();

        $id = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Debes seleccionar una ficha base valida para editar.');
            $this->redirect('proyectos');
        }

        try {
            $respuesta = $this->proyectoController->show($id);
            $this->render('proyectos/form', [
                'tituloPagina' => 'Editar Ficha Base',
                'rutaActiva' => 'proyectos-edit',
                'modoFormulario' => 'edit',
                'proyecto' => (array)($respuesta['proyecto'] ?? []),
                'proyectosDisponibles' => $this->proyectosParaSelector(),
                'documentosNormativos' => $this->listarDocumentosNormativos($id),
                'catalogosProyecto' => $this->proyectoCatalogoModel->obtenerCatalogosConOpciones(),
                'activosOrigen' => $this->inmuebleModel->listarParaContextoPatrimonial(500),
            ]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible abrir el formulario de edicion: ' . $error->getMessage());
            $this->redirect('proyectos');
        }
    }

    public function update(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos')) {
            return;
        }

        $capituloProyecto = $this->normalizarCapituloProyecto($_POST['capitulo_proyecto'] ?? 'cap1');
        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        $operacionContextoId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        $paramsEdicion = ['id' => $proyectoId, 'capitulo_proyecto' => $capituloProyecto];
        if ($operacionContextoId > 0) {
            $paramsEdicion['operacion_id'] = $operacionContextoId;
        }
        if ($proyectoId <= 0) {
            establecer_flash('error', 'Ficha base invalida para actualizar.');
            $this->redirect('proyectos');
        }

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            establecer_flash('error', 'El nombre de la ficha base es obligatorio.');
            $this->redirect('proyectos-edit', $paramsEdicion);
        }

        try {
            $postConPlanos = $_POST;
            $this->incorporarPlanosGeneralesPdf($proyectoId, $postConPlanos);
            $this->incorporarImagenesProgramaProyecto($proyectoId, $postConPlanos);
            $payload = $this->normalizarInputProyecto($postConPlanos);
            $this->proyectoController->update($proyectoId, $payload);
            $documentosGuardados = $this->guardarDocumentosNormativos($proyectoId);
            establecer_flash('exito', 'Ficha base actualizada correctamente.' . ($documentosGuardados > 0 ? ' Documentos normativos cargados: ' . $documentosGuardados . '.' : ''));
            if ($operacionContextoId > 0) {
                $this->redirect('proyectos-edit', $paramsEdicion);
            }
            $this->redirect('proyectos-show', ['id' => $proyectoId]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible actualizar el proyecto: ' . $error->getMessage());
            $this->redirect('proyectos-edit', $paramsEdicion);
        }
    }

    public function leerPdfPlano(): void
    {
        if (!isset($_SESSION)) {
            @session_start();
        }
        if (!empty($_SESSION['usuario']) || !empty($_SESSION['usuario_id'])) {
            // Sesion activa, continuar.
        } else {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Sesion expirada. Refresca la pagina e inicia sesion antes de leer el PDF.',
            ], 401);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Metodo no permitido.',
            ], 405);
            return;
        }

        if (!validar_csrf()) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'CSRF invalido. Refresca la pagina.',
            ], 422);
            return;
        }

        if (!class_exists('\\Smalot\\PdfParser\\Parser')) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'El plugin smalot/pdfparser no esta disponible en el servidor. Falta vendor/ o composer install.',
            ], 500);
            return;
        }

        if (!class_exists('\\App\\Support\\PdfPlanParser')) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'El servicio App\\Support\\PdfPlanParser no esta disponible.',
            ], 500);
            return;
        }

        if (empty($_FILES['plano_pdf']['name']) || !is_array($_FILES['plano_pdf']['name'])) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Adjunta un archivo PDF para analizar.',
            ], 422);
            return;
        }

        $tmp = (string)($_FILES['plano_pdf']['tmp_name'][0] ?? '');
        $error = (int)($_FILES['plano_pdf']['error'][0] ?? UPLOAD_ERR_NO_FILE);
        $nombre = trim((string)($_FILES['plano_pdf']['name'][0] ?? ''));
        if ($nombre === '' || $error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'No fue posible cargar el PDF (error ' . $error . ').',
            ], 422);
            return;
        }

        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'El archivo debe ser PDF.',
            ], 422);
            return;
        }

        $tipoContexto = trim((string)($_POST['plano_tipo'] ?? 'arquitectonico_general'));

        try {
            $parser = new \App\Support\PdfPlanParser();
            $resultado = $parser->analizarPdf($tmp, $tipoContexto);
            $this->responderJson([
                'ok' => true,
                'mensaje' => 'PDF analizado correctamente.',
                'archivo' => $nombre,
                'analisis' => [
                    'paginas' => $resultado['paginas'],
                    'areas' => $resultado['areas'],
                    'codigos' => $resultado['codigos'],
                    'tipos_detectados' => $resultado['tipos_detectados'],
                    'partidas_sugeridas' => $resultado['partidas_sugeridas'],
                    'laminas' => $resultado['laminas'],
                ],
            ]);
        } catch (Throwable $errorAnalisis) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'No se pudo analizar el PDF: ' . $errorAnalisis->getMessage(),
                'archivo' => $nombre,
            ], 500);
        }
    }

    public function analizarDocumentoNormativo(): void
    {
        requerir_autenticacion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Solicitud no valida. Refresca la pagina e intenta de nuevo.',
            ], 422);
            return;
        }

        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        $documentoId = max(0, (int)numero_seguro($_POST['documento_id'] ?? 0));
        if ($proyectoId <= 0 || $documentoId <= 0) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Debes seleccionar una ficha base y un documento normativo valido.',
            ], 422);
            return;
        }

        try {
            $documento = $this->buscarDocumentoNormativo($proyectoId, $documentoId);
            if ($documento === null) {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => 'No se encontro el documento normativo solicitado para esta ficha.',
                ], 404);
                return;
            }

            $rutaRelativa = trim((string)($documento['ruta_archivo'] ?? ''));
            $rutaAbsoluta = realpath(__DIR__ . '/../' . $rutaRelativa);
            $baseProyecto = realpath(__DIR__ . '/../assets/uploads/proyectos/normativa/proyecto_' . $proyectoId);
            if ($rutaAbsoluta === false || $baseProyecto === false || !str_starts_with($rutaAbsoluta, $baseProyecto . DIRECTORY_SEPARATOR)) {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => 'La ruta del documento normativo no es valida.',
                ], 422);
                return;
            }

            $extension = strtolower(pathinfo((string)($documento['nombre_original'] ?? $rutaAbsoluta), PATHINFO_EXTENSION));
            if (!in_array($extension, ['pdf', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'webp'], true)) {
                $this->responderJson([
                    'ok' => false,
                    'mensaje' => 'Este formato queda como soporte, pero aun no tiene lectura automatica. Usa PDF, DOCX, TXT o imagen.',
                ], 422);
                return;
            }

            $extractor = new \App\Service\CaphReglamentoExtractor();
            $textoOcrCliente = $this->normalizarTextoPot((string)($_POST['texto_ocr'] ?? ''));
            $metodoLectura = '';
            $paginasProcesadas = 0;
            $advertencias = [];

            if ($textoOcrCliente !== '') {
                $texto = $textoOcrCliente;
                $metodoLectura = 'ocr_cliente';
                $paginasProcesadas = max(1, (int)numero_seguro($_POST['paginas_ocr'] ?? 1));
                $advertencias[] = 'Texto obtenido por OCR en el navegador; validar contra el documento original.';
            } else {
                try {
                    $texto = $extractor->extractTextFromFile($rutaAbsoluta, $extension);
                    $texto = $this->normalizarTextoPot($texto);
                    $metodoLectura = $extractor->getLastMethod();
                    $paginasProcesadas = $extractor->getLastPagesProcessed();
                    $advertencias = $extractor->getLastWarnings();
                } catch (Throwable $lecturaError) {
                    if ($extension === 'pdf') {
                        $this->responderJson([
                            'ok' => false,
                            'requiere_ocr_cliente' => true,
                            'mensaje' => 'El PDF se cargo, pero no tiene texto extraible en el servidor. Intentare leerlo con OCR desde el navegador.',
                            'documento' => [
                                'id' => $documentoId,
                                'nombre' => (string)($documento['nombre_original'] ?? ''),
                                'url' => $rutaRelativa,
                            ],
                        ], 422);
                        return;
                    }
                    throw $lecturaError;
                }
            }

            if (mb_strlen($texto, 'UTF-8') < 80) {
                $this->responderJson([
                    'ok' => false,
                    'requiere_ocr_cliente' => $extension === 'pdf' && $textoOcrCliente === '',
                    'mensaje' => 'El documento se cargo, pero no entrego texto suficiente para analizar. Puede ser escaneado, estar protegido o requerir OCR.',
                    'documento' => [
                        'id' => $documentoId,
                        'nombre' => (string)($documento['nombre_original'] ?? ''),
                        'url' => $rutaRelativa,
                    ],
                ], 422);
                return;
            }

            $contexto = $this->contextoPotDesdePost($_POST);
            $analisis = $this->construirAnalisisUrbanisticoPot($texto, $documento, $contexto);

            $this->responderJson([
                'ok' => true,
                'mensaje' => 'Analisis urbanistico generado desde el soporte normativo.',
                'documento' => [
                    'id' => $documentoId,
                    'nombre' => (string)($documento['nombre_original'] ?? ''),
                ],
                'estadisticas' => [
                    'caracteres_extraidos' => mb_strlen($texto, 'UTF-8'),
                    'metodo_lectura' => $metodoLectura,
                    'paginas_procesadas' => $paginasProcesadas,
                    'advertencias' => $advertencias,
                ],
                'campos' => $analisis['campos'],
                'resumen' => $analisis['resumen'],
                'texto_muestra' => mb_substr($texto, 0, 1200, 'UTF-8'),
            ]);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'No fue posible analizar el soporte normativo: ' . $error->getMessage(),
            ], 500);
        }
    }

    public function planosLeerDiagnostico(): void
    {
        $this->responderJson([
            'ok' => true,
            'php_version' => PHP_VERSION,
            'smalot_disponible' => class_exists('\\Smalot\\PdfParser\\Parser'),
            'servicio_disponible' => class_exists('\\App\\Support\\PdfPlanParser'),
            'vendor_path' => realpath(__DIR__ . '/../vendor') ?: 'no-encontrado',
            'autoload_path' => realpath(__DIR__ . '/../vendor/autoload.php') ?: 'no-encontrado',
        ]);
    }

    public function autosave(): void
    {
        requerir_autenticacion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Solicitud no valida. Refresca la pagina e intenta de nuevo.',
            ], 422);
            return;
        }

        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        if ($proyectoId <= 0) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'El guardado automatico se activa despues del primer guardado manual del proyecto.',
            ], 422);
            return;
        }

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'El nombre de la ficha base es obligatorio para autoguardar.',
            ], 422);
            return;
        }

        try {
            $postConPlanos = $_POST;
            $this->incorporarPlanosGeneralesPdf($proyectoId, $postConPlanos);
            $this->incorporarImagenesProgramaProyecto($proyectoId, $postConPlanos);
            $payload = $this->normalizarInputProyecto($postConPlanos);
            $this->proyectoController->update($proyectoId, $payload);
            $this->responderJson([
                'ok' => true,
                'mensaje' => 'Guardado automatico realizado.',
                'hora' => date('H:i:s'),
                'proyecto_id' => $proyectoId,
                'programa_areas_json' => (string)($postConPlanos['programa_areas_json'] ?? ''),
                'amenidades_detalle_json' => (string)($postConPlanos['amenidades_detalle_json'] ?? ''),
            ]);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'No fue posible autoguardar: ' . $error->getMessage(),
            ], 500);
        }
    }

    public function delete(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos')) {
            return;
        }

        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        if ($proyectoId <= 0) {
            establecer_flash('error', 'Ficha base invalida para eliminar.');
            $this->redirect('proyectos');
        }

        try {
            $resultado = $this->proyectoController->delete($proyectoId);
            if ((bool)($resultado['ok'] ?? false)) {
                establecer_flash('exito', 'Ficha base eliminada correctamente.');
            } else {
                establecer_flash('error', 'No se encontro el proyecto para eliminar.');
            }
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible eliminar el proyecto: ' . $error->getMessage());
        }

        $this->redirect('proyectos');
    }

    public function show(): void
    {
        requerir_autenticacion();

        $id = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Debes seleccionar una ficha base valida.');
            $this->redirect('proyectos');
        }

        try {
            $respuesta = $this->proyectoController->show($id);
            $this->render('proyectos/show', [
                'tituloPagina' => 'Detalle de Ficha Base',
                'rutaActiva' => 'proyectos-show',
                'proyecto' => (array)($respuesta['proyecto'] ?? []),
            ]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible abrir el proyecto: ' . $error->getMessage());
            $this->redirect('proyectos');
        }
    }

    public function calcular(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos')) {
            return;
        }

        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        if ($proyectoId <= 0) {
            establecer_flash('error', 'Ficha base invalida para recalculo.');
            $this->redirect('proyectos');
        }

        try {
            $resultado = $this->proyectoController->calcular($proyectoId);
            $mensaje = sprintf(
                'Indicadores recalculados: VPN %s, TIR %.4f%%, Payback %s.',
                formato_moneda((float)($resultado['vpn'] ?? 0)),
                ((float)($resultado['tir'] ?? 0)) * 100,
                ($resultado['payback_meses'] ?? null) === null ? 'N/D' : ((int)$resultado['payback_meses'] . ' meses')
            );
            establecer_flash('exito', $mensaje);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible recalcular: ' . $error->getMessage());
        }

        $this->redirect('proyectos-show', ['id' => $proyectoId]);
    }

    public function residual(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos')) {
            return;
        }

        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        if ($proyectoId <= 0) {
            establecer_flash('error', 'Ficha base invalida para valor residual.');
            $this->redirect('proyectos');
        }

        try {
            $payload = $this->normalizarInputResidual($_POST);
            $resultado = $this->proyectoController->calcularResidual($proyectoId, $payload);
            establecer_flash('exito', 'Residual creado correctamente (ID ' . (int)($resultado['residual_id'] ?? 0) . ').');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible calcular residual: ' . $error->getMessage());
        }

        $this->redirect('proyectos-show', ['id' => $proyectoId]);
    }

    public function config(): void
    {
        requerir_autenticacion();

        $config = $this->configProyectoModel->all();
        $editClave = trim((string)($_GET['edit'] ?? ''));
        $configEdit = $editClave !== '' ? $this->configProyectoModel->findByClave($editClave) : null;
        $this->render('proyectos/config', [
            'tituloPagina' => 'Configuracion de Fichas Base',
            'rutaActiva' => 'proyectos-config',
            'configProyectos' => $config,
            'configProyectoEdit' => $configEdit,
        ]);
    }

    public function configGuardar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos-config')) {
            return;
        }

        $modo = strtolower(trim((string)($_POST['modo'] ?? 'create')));
        if (!in_array($modo, ['create', 'update'], true)) {
            $modo = 'create';
        }

        $clave = trim((string)($_POST['clave'] ?? ''));
        $valor = trim((string)($_POST['valor'] ?? ''));
        $tipo = $this->normalizarTipoConfig((string)($_POST['tipo'] ?? 'string'));
        $descripcion = $this->cadenaONull($_POST['descripcion'] ?? null);

        if ($clave === '') {
            establecer_flash('error', 'La clave de configuracion es obligatoria.');
            $this->redirect('proyectos-config');
        }
        if ($valor === '') {
            establecer_flash('error', 'El valor de configuracion es obligatorio.');
            $this->redirect('proyectos-config', ['edit' => $clave]);
        }

        try {
            $this->configProyectoModel->saveMany([
                [
                    'clave' => $clave,
                    'valor' => $valor,
                    'tipo' => $tipo,
                    'descripcion' => $descripcion,
                ],
            ]);

            if ($modo === 'update') {
                establecer_flash('exito', 'Variable de configuracion actualizada correctamente.');
            } else {
                establecer_flash('exito', 'Variable de configuracion creada correctamente.');
            }
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible guardar la configuracion: ' . $error->getMessage());
        }

        $this->redirect('proyectos-config');
    }

    public function configEliminar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos-config')) {
            return;
        }

        $clave = trim((string)($_POST['clave'] ?? ''));
        if ($clave === '') {
            establecer_flash('error', 'Debes indicar la clave a eliminar.');
            $this->redirect('proyectos-config');
        }

        try {
            $eliminado = $this->configProyectoModel->deleteByClave($clave);
            if ($eliminado) {
                establecer_flash('exito', 'Variable eliminada correctamente.');
            } else {
                establecer_flash('error', 'No se encontro la variable solicitada para eliminar.');
            }
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible eliminar la configuracion: ' . $error->getMessage());
        }

        $this->redirect('proyectos-config');
    }

    public function catalogos(): void
    {
        requerir_autenticacion();

        if (!$this->proyectoCatalogoModel->estructuraLista()) {
            establecer_flash('error', 'No existe la estructura de catalogos de fichas base. Ejecuta la migracion de catalogos maestros.');
            $this->redirect('proyectos');
        }

        $catalogos = $this->proyectoCatalogoModel->listarCatalogos();
        $catalogoCodigo = $this->normalizarCatalogoCodigo($_GET['catalogo'] ?? ($catalogos[0]['codigo'] ?? 'tipo_proyecto'));
        $opcionEditarId = max(0, (int)numero_seguro($_GET['edit'] ?? 0));
        $opcionEdit = $opcionEditarId > 0 ? $this->proyectoCatalogoModel->findOpcion($opcionEditarId) : null;
        if ($opcionEdit !== null && (string)($opcionEdit['catalogo_codigo'] ?? '') !== $catalogoCodigo) {
            $opcionEdit = null;
        }

        $this->render('proyectos/catalogos', [
            'tituloPagina' => 'Listas maestras de Fichas Base',
            'rutaActiva' => 'proyectos-catalogos',
            'catalogosProyecto' => $catalogos,
            'catalogoCodigoActual' => $catalogoCodigo,
            'opcionesCatalogo' => $this->proyectoCatalogoModel->listarOpcionesPorCatalogo($catalogoCodigo, false),
            'opcionCatalogoEdit' => $opcionEdit,
        ]);
    }

    public function catalogosGuardar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos-catalogos')) {
            return;
        }

        $catalogoCodigo = $this->normalizarCatalogoCodigo($_POST['catalogo_codigo'] ?? 'tipo_proyecto');
        try {
            $this->proyectoCatalogoModel->guardarOpcion([
                'id' => max(0, (int)numero_seguro($_POST['id'] ?? 0)),
                'catalogo_codigo' => $catalogoCodigo,
                'codigo' => (string)($_POST['codigo'] ?? ''),
                'etiqueta' => (string)($_POST['etiqueta'] ?? ''),
                'descripcion' => (string)($_POST['descripcion'] ?? ''),
                'orden' => (int)numero_seguro($_POST['orden'] ?? 100),
                'activo' => isset($_POST['activo']) ? 1 : 0,
            ]);
            establecer_flash('exito', 'Opcion guardada correctamente.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible guardar la opcion: ' . $error->getMessage());
        }

        $this->redirect('proyectos-catalogos', ['catalogo' => $catalogoCodigo]);
    }

    public function catalogosEliminar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('proyectos-catalogos')) {
            return;
        }

        $catalogoCodigo = $this->normalizarCatalogoCodigo($_POST['catalogo_codigo'] ?? 'tipo_proyecto');
        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'No se recibio una opcion valida para eliminar.');
            $this->redirect('proyectos-catalogos', ['catalogo' => $catalogoCodigo]);
        }

        try {
            $eliminado = $this->proyectoCatalogoModel->eliminarOpcion($id);
            if ($eliminado) {
                establecer_flash('exito', 'Opcion eliminada correctamente.');
            } else {
                establecer_flash('error', 'No se encontro la opcion solicitada.');
            }
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible eliminar la opcion: ' . $error->getMessage());
        }

        $this->redirect('proyectos-catalogos', ['catalogo' => $catalogoCodigo]);
    }

    public function estimarCostosLegales(): void
    {
        requerir_autenticacion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Solicitud no valida. Refresca la pagina e intenta de nuevo.',
            ], 422);
            return;
        }

        $valorTerreno = max(0.0, (float)numero_seguro($_POST['valor_terreno'] ?? 0));
        $tiposGravamenes = $this->normalizarListaTextos($_POST['tipos_gravamenes'] ?? []);
        $tiposSaneamiento = $this->normalizarListaTextos($_POST['tipos_saneamiento'] ?? []);
        $existenciaGravamenes = $this->booleanoANumero($_POST['existencia_gravamenes'] ?? 0) === 1 || $tiposGravamenes !== [];
        $necesidadSaneamiento = $this->booleanoANumero($_POST['necesidad_saneamiento_previo'] ?? 0) === 1 || $tiposSaneamiento !== [];

        $cfg = $this->obtenerConfigProyectoTipado();
        $tasasGravamen = $this->resolverTasasLegales($cfg, 'tasa_gravamen_', $this->tasasGravamenDefault());
        $tasasSaneamiento = $this->resolverTasasLegales($cfg, 'tasa_saneamiento_', $this->tasasSaneamientoDefault());

        $estimado = $this->calcularCostosLegalesLocal(
            $valorTerreno,
            $tiposGravamenes,
            $tiposSaneamiento,
            $existenciaGravamenes,
            $necesidadSaneamiento,
            $tasasGravamen,
            $tasasSaneamiento
        );

        $fuente = 'estimado_local';
        $apiError = '';
        $detalleFuente = 'Estimacion local segun tasas configuradas en config_proyectos.';

        $endpointApi = trim((string)($cfg['proyectos_api_costos_legales_url'] ?? ''));
        $timeoutApi = max(5, min(120, (int)numero_seguro($cfg['proyectos_api_costos_legales_timeout'] ?? 15)));
        $tokenApi = trim((string)($cfg['proyectos_api_costos_legales_token'] ?? ''));
        $modo = strtolower(trim((string)($_POST['costos_legales_modo'] ?? 'auto')));
        $usarApi = $modo !== 'local' && $endpointApi !== '';

        if ($usarApi) {
            $respuestaApi = $this->consumirApiCostosLegales(
                $endpointApi,
                $timeoutApi,
                [
                    'valor_terreno' => $valorTerreno,
                    'existencia_gravamenes' => $existenciaGravamenes,
                    'necesidad_saneamiento_previo' => $necesidadSaneamiento,
                    'tipos_gravamenes' => $tiposGravamenes,
                    'tipos_saneamiento' => $tiposSaneamiento,
                    'tasas_locales' => [
                        'gravamenes' => $tasasGravamen,
                        'saneamiento' => $tasasSaneamiento,
                    ],
                ],
                $tokenApi === '' ? null : $tokenApi
            );

            if ($respuestaApi !== null) {
                $estimadoApi = $this->normalizarEstimadoCostosLegalesApi($respuestaApi, $estimado);
                if ($estimadoApi !== null) {
                    $estimado = $estimadoApi;
                    $fuente = 'api_externa';
                    $detalleFuente = 'Estimacion actualizada desde API externa de costos legales.';
                } else {
                    $apiError = 'La API respondio con formato no compatible. Se aplico estimacion local.';
                }
            } else {
                $apiError = 'No fue posible consumir la API externa. Se aplico estimacion local.';
            }
        }

        $this->responderJson([
            'ok' => true,
            'fuente' => $fuente,
            'detalle_fuente' => $detalleFuente,
            'api_error' => $apiError,
            'estimado' => $estimado,
            'mensaje' => $fuente === 'api_externa'
                ? 'Costos legales actualizados desde API externa.'
                : 'Costos legales estimados con tasas locales.',
        ]);
    }

    private function responderJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function obtenerConfigProyectoTipado(): array
    {
        $rows = $this->configProyectoModel->all();
        $cfg = [];
        foreach ($rows as $row) {
            $clave = trim((string)($row['clave'] ?? ''));
            if ($clave === '') {
                continue;
            }
            $tipo = strtolower(trim((string)($row['tipo'] ?? 'string')));
            $valor = (string)($row['valor'] ?? '');
            switch ($tipo) {
                case 'decimal':
                    $cfg[$clave] = (float)numero_seguro($valor);
                    break;
                case 'int':
                    $cfg[$clave] = (int)numero_seguro($valor);
                    break;
                case 'bool':
                    $cfg[$clave] = $this->booleanoANumero($valor) === 1;
                    break;
                case 'json':
                    $json = json_decode($valor, true);
                    $cfg[$clave] = is_array($json) ? $json : $valor;
                    break;
                default:
                    $cfg[$clave] = $valor;
                    break;
            }
        }
        return $cfg;
    }

    private function tasasGravamenDefault(): array
    {
        return [
            'hipoteca' => 0.0035,
            'embargo' => 0.0025,
            'servidumbre' => 0.0020,
            'usufructo' => 0.0030,
            'patrimonio_familia' => 0.0015,
            'afectacion_vivienda_familiar' => 0.0015,
            'general' => 0.0020,
        ];
    }

    private function tasasSaneamientoDefault(): array
    {
        return [
            'levantamiento_gravamen' => 0.0020,
            'sucesion_y_particion' => 0.0120,
            'aclaracion_linderos_area' => 0.0080,
            'desenglobe_reenglobe' => 0.0060,
            'formalizacion_titulo' => 0.0100,
            'general' => 0.0040,
        ];
    }

    private function resolverTasasLegales(array $cfg, string $prefijo, array $defaults): array
    {
        $tasas = [];
        $defaultGeneral = $this->normalizarTasaLegal($cfg[$prefijo . 'default'] ?? ($defaults['general'] ?? 0));
        foreach ($defaults as $codigo => $valorDefecto) {
            $key = $prefijo . $codigo;
            $valor = array_key_exists($key, $cfg) ? $cfg[$key] : $valorDefecto;
            $tasa = $this->normalizarTasaLegal($valor);
            if ($tasa <= 0) {
                $tasa = $codigo === 'general' ? $defaultGeneral : $this->normalizarTasaLegal($valorDefecto);
            }
            $tasas[$codigo] = $tasa;
        }
        if (!isset($tasas['general']) || $tasas['general'] <= 0) {
            $tasas['general'] = $defaultGeneral;
        }
        return $tasas;
    }

    private function normalizarTasaLegal(mixed $valor): float
    {
        $tasa = (float)numero_seguro($valor);
        if ($tasa < 0) {
            return 0.0;
        }
        if ($tasa > 1.0 && $tasa <= 100.0) {
            $tasa = $tasa / 100.0;
        }
        if ($tasa > 1.0) {
            $tasa = 1.0;
        }
        return round($tasa, 8);
    }

    private function calcularCostosLegalesLocal(
        float $valorTerreno,
        array $tiposGravamenes,
        array $tiposSaneamiento,
        bool $existenciaGravamenes,
        bool $necesidadSaneamiento,
        array $tasasGravamen,
        array $tasasSaneamiento
    ): array {
        $tiposGravamenCalculo = $existenciaGravamenes ? ($tiposGravamenes === [] ? ['general'] : $tiposGravamenes) : [];
        $tiposSaneamientoCalculo = $necesidadSaneamiento ? ($tiposSaneamiento === [] ? ['general'] : $tiposSaneamiento) : [];

        $detalleGravamenes = [];
        foreach ($tiposGravamenCalculo as $tipo) {
            $codigo = trim((string)$tipo);
            if ($codigo === '') {
                continue;
            }
            $tasa = $this->normalizarTasaLegal($tasasGravamen[$codigo] ?? ($tasasGravamen['general'] ?? 0));
            $detalleGravamenes[] = [
                'tipo' => $codigo,
                'tasa' => $tasa,
                'valor' => round($valorTerreno * $tasa, 2),
            ];
        }

        $detalleSaneamiento = [];
        foreach ($tiposSaneamientoCalculo as $tipo) {
            $codigo = trim((string)$tipo);
            if ($codigo === '') {
                continue;
            }
            $tasa = $this->normalizarTasaLegal($tasasSaneamiento[$codigo] ?? ($tasasSaneamiento['general'] ?? 0));
            $detalleSaneamiento[] = [
                'tipo' => $codigo,
                'tasa' => $tasa,
                'valor' => round($valorTerreno * $tasa, 2),
            ];
        }

        $costoGravamenes = round(array_reduce(
            $detalleGravamenes,
            static fn(float $sum, array $fila): float => $sum + (float)($fila['valor'] ?? 0),
            0.0
        ), 2);
        $costoSaneamiento = round(array_reduce(
            $detalleSaneamiento,
            static fn(float $sum, array $fila): float => $sum + (float)($fila['valor'] ?? 0),
            0.0
        ), 2);

        return [
            'valor_terreno' => round($valorTerreno, 2),
            'existencia_gravamenes' => $existenciaGravamenes ? 1 : 0,
            'necesidad_saneamiento_previo' => $necesidadSaneamiento ? 1 : 0,
            'tipos_gravamenes' => array_values($tiposGravamenCalculo),
            'tipos_saneamiento' => array_values($tiposSaneamientoCalculo),
            'tasas_gravamenes' => $tasasGravamen,
            'tasas_saneamiento' => $tasasSaneamiento,
            'detalle_gravamenes' => $detalleGravamenes,
            'detalle_saneamiento' => $detalleSaneamiento,
            'costo_gravamenes' => $costoGravamenes,
            'costo_saneamiento' => $costoSaneamiento,
            'costo_total_legal' => round($costoGravamenes + $costoSaneamiento, 2),
        ];
    }

    private function consumirApiCostosLegales(string $endpoint, int $timeout, array $payload, ?string $token = null): ?array
    {
        $url = trim($endpoint);
        if ($url === '') {
            return null;
        }
        if (!function_exists('curl_init')) {
            return null;
        }

        $body = (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === '' || $body === 'null') {
            return null;
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($token !== null && $token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => max(5, min(120, $timeout)),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
        ]);

        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!is_string($raw) || $raw === '' || $status >= 400 || $error !== '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function normalizarEstimadoCostosLegalesApi(array $api, array $estimadoBase): ?array
    {
        $bloque = $api;
        if (isset($api['estimado']) && is_array($api['estimado'])) {
            $bloque = $api['estimado'];
        } elseif (isset($api['data']) && is_array($api['data'])) {
            $bloque = $api['data'];
        }

        if (!is_array($bloque)) {
            return null;
        }

        $out = $estimadoBase;
        $valorTerreno = max(0.0, (float)($estimadoBase['valor_terreno'] ?? 0));

        $detalleGravamenes = $this->normalizarDetalleLegalApi(
            $bloque['detalle_gravamenes'] ?? ($bloque['gravamenes'] ?? []),
            $valorTerreno
        );
        $detalleSaneamiento = $this->normalizarDetalleLegalApi(
            $bloque['detalle_saneamiento'] ?? ($bloque['saneamientos'] ?? []),
            $valorTerreno
        );

        if ($detalleGravamenes !== []) {
            $out['detalle_gravamenes'] = $detalleGravamenes;
            $out['costo_gravamenes'] = round(array_reduce(
                $detalleGravamenes,
                static fn(float $sum, array $fila): float => $sum + (float)($fila['valor'] ?? 0),
                0.0
            ), 2);
        } elseif (isset($bloque['costo_gravamenes'])) {
            $out['costo_gravamenes'] = round(max(0.0, (float)numero_seguro($bloque['costo_gravamenes'])), 2);
        }

        if ($detalleSaneamiento !== []) {
            $out['detalle_saneamiento'] = $detalleSaneamiento;
            $out['costo_saneamiento'] = round(array_reduce(
                $detalleSaneamiento,
                static fn(float $sum, array $fila): float => $sum + (float)($fila['valor'] ?? 0),
                0.0
            ), 2);
        } elseif (isset($bloque['costo_saneamiento'])) {
            $out['costo_saneamiento'] = round(max(0.0, (float)numero_seguro($bloque['costo_saneamiento'])), 2);
        }

        $out['costo_total_legal'] = round(
            (float)($out['costo_gravamenes'] ?? 0) + (float)($out['costo_saneamiento'] ?? 0),
            2
        );

        if (isset($bloque['tasas_gravamenes']) && is_array($bloque['tasas_gravamenes'])) {
            $out['tasas_gravamenes'] = $bloque['tasas_gravamenes'];
        }
        if (isset($bloque['tasas_saneamiento']) && is_array($bloque['tasas_saneamiento'])) {
            $out['tasas_saneamiento'] = $bloque['tasas_saneamiento'];
        }

        return $out;
    }

    private function normalizarDetalleLegalApi(mixed $rows, float $valorTerreno): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $tipo = trim((string)($row['tipo'] ?? ($row['codigo'] ?? ($row['nombre'] ?? 'general'))));
            if ($tipo === '') {
                $tipo = 'general';
            }

            $tasa = $this->normalizarTasaLegal($row['tasa'] ?? ($row['porcentaje'] ?? 0));
            $valor = array_key_exists('valor', $row)
                ? max(0.0, (float)numero_seguro($row['valor']))
                : max(0.0, round($valorTerreno * $tasa, 2));

            $out[] = [
                'tipo' => $tipo,
                'tasa' => $tasa,
                'valor' => round($valor, 2),
            ];
        }

        return $out;
    }

    private function normalizarInputProyecto(array $input): array
    {
        $tipologias = $this->normalizarColeccionJson($input['tipologias_json'] ?? null, $input['tipologias'] ?? []);
        $programaAreas = $this->normalizarColeccionJson($input['programa_areas_json'] ?? null, $input['programa_areas'] ?? []);
        $amenidadesDetalle = $this->normalizarColeccionJson($input['amenidades_detalle_json'] ?? null, $input['amenidades_detalle'] ?? []);
        $planosGenerales = $this->normalizarColeccionJson($input['planos_generales_json'] ?? null, $input['planos_generales'] ?? []);
        $costosLegacy = $this->normalizarColeccionJson($input['costos_json'] ?? null, $input['costos'] ?? []);
        $cronograma = $this->normalizarColeccionJson($input['cronograma_json'] ?? null, $input['cronograma'] ?? []);

        $costosDirectos = $this->normalizarColeccionJson($input['costos_directos_json'] ?? null, $input['costos_directos'] ?? []);
        $costosDirectosInsumos = $this->normalizarColeccionJson($input['costos_directos_insumos_json'] ?? null, $input['costos_directos_insumos'] ?? []);
        $presupuestoCapitulos = $this->normalizarColeccionJson($input['presupuesto_capitulos_json'] ?? null, $input['presupuesto_capitulos'] ?? []);
        $apuPresupuesto = $this->normalizarColeccionJson($input['apu_presupuesto_json'] ?? null, $input['apu_presupuesto'] ?? []);
        $costosDirectos = $this->limpiarCostosDirectosAutogenerados($costosDirectos);
        $costosDirectos = array_merge($costosDirectos, $this->costosDirectosDesdePresupuestoCapitulos($presupuestoCapitulos));
        $costosIndirectos = $this->normalizarColeccionJson($input['costos_indirectos_json'] ?? null, $input['costos_indirectos'] ?? []);
        $costosFinancieros = $this->normalizarColeccionJson($input['costos_financieros_json'] ?? null, $input['costos_financieros'] ?? []);
        $otrosCostosDetalle = $this->normalizarColeccionJson($input['otros_costos_detalle_json'] ?? null, $input['otros_costos_detalle'] ?? []);
        $ingresosDetalle = $this->normalizarColeccionJson($input['ingresos_detalle_json'] ?? null, $input['ingresos_detalle'] ?? []);
        $riesgosDetalle = $this->normalizarColeccionJson($input['riesgos_detalle_json'] ?? null, $input['riesgos_detalle'] ?? []);
        $tiposGravamenes = $this->normalizarListaTextos($input['tipos_gravamenes'] ?? []);
        $tiposSaneamiento = $this->normalizarListaTextos($input['tipos_saneamiento'] ?? []);
        $amenidadesLista = $this->normalizarListaTextos($input['amenidades_lista'] ?? []);
        $amenidadesExtra = $this->normalizarListaTextos(explode(',', (string)($input['amenidades_extra'] ?? '')));
        $amenidadesCombinadas = array_values(array_unique(array_merge($amenidadesLista, $amenidadesExtra)));
        $sensibilidadComercial = $this->cadenaONull($input['sensibilidad_comercial'] ?? null);
        if ($sensibilidadComercial === null) {
            $sensibilidadComercial = $this->calcularSensibilidadComercial($input);
        }
        $retiroAnterior = numero_seguro($input['retiro_anterior'] ?? 0);
        $retiroPosterior = numero_seguro($input['retiro_posterior'] ?? 0);
        $retiroLateralIzquierdo = numero_seguro($input['retiro_lateral_izquierdo'] ?? 0);
        $retiroLateralDerecho = numero_seguro($input['retiro_lateral_derecho'] ?? 0);
        $retirosResumen = trim(sprintf(
            'Anterior: %.2f m | Posterior: %.2f m | Lateral izq: %.2f m | Lateral der: %.2f m',
            $retiroAnterior,
            $retiroPosterior,
            $retiroLateralIzquierdo,
            $retiroLateralDerecho
        ));
        $existenciaGravamenes = $this->booleanoANumero($input['existencia_gravamenes'] ?? 0);
        $necesidadSaneamiento = $this->booleanoANumero($input['necesidad_saneamiento_previo'] ?? 0);
        if ($tiposGravamenes !== []) {
            $existenciaGravamenes = 1;
        }
        if ($tiposSaneamiento !== []) {
            $necesidadSaneamiento = 1;
        }

        if ($tipologias === [] && $ingresosDetalle !== []) {
            $tipologias = $this->tipologiasDesdeIngresos($ingresosDetalle);
        }

        $costosConsolidados = array_merge(
            $this->normalizarCostosConCategoria($costosDirectos, 'directo'),
            $this->normalizarCostosConCategoria($costosIndirectos, 'indirecto'),
            $this->normalizarCostosConCategoria($costosFinancieros, 'financiero'),
            $this->normalizarCostosConCategoria($otrosCostosDetalle, 'otro')
        );
        if ($costosLegacy !== []) {
            $costosConsolidados = array_merge($costosConsolidados, $costosLegacy);
        }

        return [
            'activo_id' => ($input['activo_id'] ?? '') === '' ? null : (int)numero_seguro($input['activo_id']),
            'nombre' => trim((string)($input['nombre'] ?? '')),
            'tipo_proyecto' => trim((string)($input['tipo_proyecto'] ?? 'desarrollo_residencial')),
            'uso_principal' => $this->cadenaONull($input['uso_principal'] ?? null),
            'ciudad' => $this->cadenaONull($input['ciudad'] ?? null),
            'sector' => $this->cadenaONull($input['sector'] ?? null),
            'estado' => trim((string)($input['estado'] ?? 'analisis')),
            'fecha_analisis' => $this->cadenaONull($input['fecha_analisis'] ?? null),
            'responsable' => $this->cadenaONull($input['responsable'] ?? null),
            'escenario' => trim((string)($input['escenario'] ?? 'esperado')),
            'area_lote' => numero_seguro($input['area_lote'] ?? 0),
            'area_construible' => numero_seguro($input['area_construible'] ?? 0),
            'area_vendible' => numero_seguro($input['area_vendible'] ?? 0),
            'area_rentable' => numero_seguro($input['area_rentable'] ?? 0),
            'valor_terreno' => numero_seguro($input['valor_terreno'] ?? 0),
            'valor_construccion_existente' => numero_seguro($input['valor_construccion_existente'] ?? 0),
            'valor_catastral_total' => numero_seguro($input['valor_catastral_total'] ?? 0),
            'valor_comercial_inmueble' => numero_seguro($input['valor_comercial_inmueble'] ?? 0),
            'tipo_base_calculo_juridico' => $this->cadenaONull($input['tipo_base_calculo_juridico'] ?? null),
            'base_calculo_juridico' => numero_seguro($input['base_calculo_juridico'] ?? 0),
            'costo_demolicion' => numero_seguro($input['costo_demolicion'] ?? 0),
            'costo_adecuacion_inicial' => numero_seguro($input['costo_adecuacion_inicial'] ?? 0),
            'tasa_descuento' => ($input['tasa_descuento'] ?? '') === '' ? null : numero_seguro($input['tasa_descuento']),
            'tasa_objetivo' => ($input['tasa_objetivo'] ?? '') === '' ? null : numero_seguro($input['tasa_objetivo']),
            'plazo_meses' => (int)numero_seguro($input['plazo_meses'] ?? 0),
            'observaciones' => $this->cadenaONull($input['observaciones'] ?? null),
            'tipologias' => $tipologias,
            'costos' => $costosConsolidados,
            'cronograma' => $cronograma,

            'clasificacion_suelo' => $this->cadenaONull($input['clasificacion_suelo'] ?? null),
            'uso_permitido' => $this->cadenaONull($input['uso_permitido'] ?? null),
            'indice_construccion' => numero_seguro($input['indice_construccion'] ?? 0),
            'indice_ocupacion' => numero_seguro($input['indice_ocupacion'] ?? 0),
            'altura_permitida' => $this->cadenaONull($input['altura_permitida'] ?? null),
            'retiros' => $retirosResumen,
            'retiro_anterior' => $retiroAnterior,
            'retiro_posterior' => $retiroPosterior,
            'retiro_lateral_izquierdo' => $retiroLateralIzquierdo,
            'retiro_lateral_derecho' => $retiroLateralDerecho,
            'exigencia_parqueaderos' => $this->cadenaONull($input['exigencia_parqueaderos'] ?? null),
            'area_neta_urbanizable' => numero_seguro($input['area_neta_urbanizable'] ?? 0),
            'restricciones_normativas' => $this->cadenaONull($input['restricciones_normativas'] ?? null),
            'necesidad_licencia' => $this->booleanoANumero($input['necesidad_licencia'] ?? 0),
            'tipo_licencia' => $this->cadenaONull($input['tipo_licencia'] ?? null),
            'pot_fuente_normativa' => $this->cadenaONull($input['pot_fuente_normativa'] ?? null),
            'pot_fecha_consulta' => $this->cadenaONull($input['pot_fecha_consulta'] ?? null),
            'pot_tratamiento_zona' => $this->cadenaONull($input['pot_tratamiento_zona'] ?? null),
            'pot_uso_actual_inmueble' => $this->cadenaONull($input['pot_uso_actual_inmueble'] ?? null),
            'pot_uso_propuesto' => $this->cadenaONull($input['pot_uso_propuesto'] ?? null),
            'pot_compatibilidad_uso' => $this->cadenaONull($input['pot_compatibilidad_uso'] ?? null),
            'pot_usos_permitidos_detalle' => $this->cadenaONull($input['pot_usos_permitidos_detalle'] ?? null),
            'pot_usos_condicionados_detalle' => $this->cadenaONull($input['pot_usos_condicionados_detalle'] ?? null),
            'pot_usos_no_permitidos' => $this->cadenaONull($input['pot_usos_no_permitidos'] ?? null),
            'pot_norma_edificabilidad' => $this->cadenaONull($input['pot_norma_edificabilidad'] ?? null),
            'pot_restricciones_afectaciones' => $this->cadenaONull($input['pot_restricciones_afectaciones'] ?? null),
            'pot_potencial_aprovechamiento' => $this->cadenaONull($input['pot_potencial_aprovechamiento'] ?? null),
            'pot_tramites_requeridos' => $this->cadenaONull($input['pot_tramites_requeridos'] ?? null),
            'pot_impacto_financiero' => $this->cadenaONull($input['pot_impacto_financiero'] ?? null),
            'pot_conclusion_analista' => $this->cadenaONull($input['pot_conclusion_analista'] ?? null),
            'observaciones_normativas' => $this->cadenaONull($input['observaciones_normativas'] ?? null),

            'fuente_valor_terreno' => $this->cadenaONull($input['fuente_valor_terreno'] ?? null),
            'fecha_valor_terreno' => $this->cadenaONull($input['fecha_valor_terreno'] ?? null),
            'area_terreno' => numero_seguro($input['area_terreno'] ?? 0),
            'topografia' => $this->cadenaONull($input['topografia'] ?? null),
            'estado_juridico_inmueble' => $this->cadenaONull($input['estado_juridico_inmueble'] ?? null),
            'existencia_gravamenes' => $existenciaGravamenes,
            'costo_gravamenes' => numero_seguro($input['costo_gravamenes'] ?? 0),
            'tipos_gravamenes' => $tiposGravamenes === [] ? null : json_encode($tiposGravamenes, JSON_UNESCAPED_UNICODE),
            'costo_gravamenes_detalle' => $this->cadenaONull($input['costo_gravamenes_detalle'] ?? null),
            'necesidad_saneamiento_previo' => $necesidadSaneamiento,
            'tipos_saneamiento' => $tiposSaneamiento === [] ? null : json_encode($tiposSaneamiento, JSON_UNESCAPED_UNICODE),
            'costo_saneamiento' => numero_seguro($input['costo_saneamiento'] ?? 0),
            'costo_saneamiento_detalle' => $this->cadenaONull($input['costo_saneamiento_detalle'] ?? null),
            'demoliciones_requeridas' => $this->cadenaONull($input['demoliciones_requeridas'] ?? null),
            'adecuaciones_preliminares' => $this->cadenaONull($input['adecuaciones_preliminares'] ?? null),

            'numero_unidades' => (int)numero_seguro($input['numero_unidades'] ?? 0),
            'tipologia_resumen' => $this->cadenaONull($input['tipologia_resumen'] ?? null),
            'area_promedio_unidad' => numero_seguro($input['area_promedio_unidad'] ?? 0),
            'area_comun' => numero_seguro($input['area_comun'] ?? 0),
            'area_tecnica' => numero_seguro($input['area_tecnica'] ?? 0),
            'area_circulacion' => numero_seguro($input['area_circulacion'] ?? 0),
            'parqueaderos' => (int)numero_seguro($input['parqueaderos'] ?? 0),
            'depositos' => (int)numero_seguro($input['depositos'] ?? 0),
            'locales_complementarios' => (int)numero_seguro($input['locales_complementarios'] ?? 0),
            'amenidades' => $amenidadesCombinadas === [] ? $this->cadenaONull($input['amenidades'] ?? null) : implode(', ', $amenidadesCombinadas),
            'programa_areas_json' => $programaAreas === [] ? null : json_encode($programaAreas, JSON_UNESCAPED_UNICODE),
            'amenidades_detalle_json' => $amenidadesDetalle === [] ? null : json_encode($amenidadesDetalle, JSON_UNESCAPED_UNICODE),
            'planos_generales_json' => $planosGenerales === [] ? null : json_encode($planosGenerales, JSON_UNESCAPED_UNICODE),
            'costos_directos_insumos_json' => $costosDirectosInsumos === [] ? null : json_encode($costosDirectosInsumos, JSON_UNESCAPED_UNICODE),
            'presupuesto_capitulos_json' => $presupuestoCapitulos === [] ? null : json_encode($presupuestoCapitulos, JSON_UNESCAPED_UNICODE),
            'apu_presupuesto_json' => $apuPresupuesto === [] ? null : json_encode($apuPresupuesto, JSON_UNESCAPED_UNICODE),
            'porcentaje_areas_no_vendibles' => numero_seguro($input['porcentaje_areas_no_vendibles'] ?? 0),
            'porcentaje_eficiencia' => numero_seguro($input['porcentaje_eficiencia'] ?? 0),

            'tipo_ingreso_principal' => $this->cadenaONull($input['tipo_ingreso_principal'] ?? null),
            'precio_venta_m2_base' => numero_seguro($input['precio_venta_m2_base'] ?? 0),
            'ingresos_renta_temporal' => numero_seguro($input['ingresos_renta_temporal'] ?? 0),
            'otros_ingresos' => numero_seguro($input['otros_ingresos'] ?? 0),

            'duracion_predesarrollo' => (int)numero_seguro($input['duracion_predesarrollo'] ?? 0),
            'duracion_licenciamiento' => (int)numero_seguro($input['duracion_licenciamiento'] ?? 0),
            'duracion_construccion' => (int)numero_seguro($input['duracion_construccion'] ?? 0),
            'duracion_comercializacion' => (int)numero_seguro($input['duracion_comercializacion'] ?? 0),
            'duracion_total' => (int)numero_seguro($input['duracion_total'] ?? 0),
            'fecha_inicio_estimada' => $this->cadenaONull($input['fecha_inicio_estimada'] ?? null),
            'fecha_cierre_estimada' => $this->cadenaONull($input['fecha_cierre_estimada'] ?? null),
            'hitos_proyecto' => $this->cadenaONull($input['hitos_proyecto'] ?? null),

            'porcentaje_preventa' => numero_seguro($input['porcentaje_preventa'] ?? 0),
            'velocidad_mensual_ventas' => numero_seguro($input['velocidad_mensual_ventas'] ?? 0),
            'absorcion_esperada' => numero_seguro($input['absorcion_esperada'] ?? 0),
            'porcentaje_financiable_ventas' => numero_seguro($input['porcentaje_financiable_ventas'] ?? 0),
            'meta_colocacion_minima' => numero_seguro($input['meta_colocacion_minima'] ?? 0),
            'sensibilidad_comercial' => $sensibilidadComercial,

            'inflacion_esperada' => numero_seguro($input['inflacion_esperada'] ?? 0),
            'crecimiento_costos' => numero_seguro($input['crecimiento_costos'] ?? 0),
            'crecimiento_precios_venta' => numero_seguro($input['crecimiento_precios_venta'] ?? 0),
            'valor_residual_esperado' => numero_seguro($input['valor_residual_esperado'] ?? 0),
            'margen_objetivo' => numero_seguro($input['margen_objetivo'] ?? 0),
            'rentabilidad_minima_esperada' => numero_seguro($input['rentabilidad_minima_esperada'] ?? 0),

            'riesgo_normativo' => $this->cadenaONull($input['riesgo_normativo'] ?? null),
            'riesgo_comercial' => $this->cadenaONull($input['riesgo_comercial'] ?? null),
            'riesgo_tecnico' => $this->cadenaONull($input['riesgo_tecnico'] ?? null),
            'riesgo_financiero' => $this->cadenaONull($input['riesgo_financiero'] ?? null),
            'riesgo_juridico' => $this->cadenaONull($input['riesgo_juridico'] ?? null),
            'riesgo_operativo' => $this->cadenaONull($input['riesgo_operativo'] ?? null),

            'costos_directos' => $costosDirectos,
            'costos_indirectos' => $costosIndirectos,
            'costos_financieros' => $costosFinancieros,
            'otros_costos_detalle' => $otrosCostosDetalle,
            'ingresos_detalle' => $ingresosDetalle,
            'riesgos_detalle' => $riesgosDetalle,
        ];
    }

    private function normalizarInputResidual(array $input): array
    {
        return [
            'fecha_analisis' => $this->cadenaONull($input['fecha_analisis'] ?? null),
            'analista' => $this->cadenaONull($input['analista'] ?? null),
            'tipo_calculo' => trim((string)($input['tipo_calculo'] ?? 'estatico')) === 'dinamico' ? 'dinamico' : 'estatico',
            'objetivo_estudio' => $this->cadenaONull($input['objetivo_estudio'] ?? null),
            'escenario' => $this->cadenaONull($input['escenario'] ?? null),
            'area_lote' => numero_seguro($input['area_lote'] ?? 0),
            'area_vendible' => numero_seguro($input['area_vendible'] ?? 0),
            'total_ingresos' => numero_seguro($input['total_ingresos'] ?? 0),
            'costo_directo_total' => numero_seguro($input['costo_directo_total'] ?? 0),
            'costo_indirecto_total' => numero_seguro($input['costo_indirecto_total'] ?? 0),
            'costo_financiero_total' => numero_seguro($input['costo_financiero_total'] ?? 0),
            'otros_costos_total' => numero_seguro($input['otros_costos_total'] ?? 0),
            'tipo_utilidad' => trim((string)($input['tipo_utilidad'] ?? 'sobre_ventas')) === 'sobre_costos' ? 'sobre_costos' : 'sobre_ventas',
            'porcentaje_utilidad' => numero_seguro($input['porcentaje_utilidad'] ?? 0.18),
            'tasa_descuento' => numero_seguro($input['tasa_descuento'] ?? 0.12),
            'valor_comercial_referencia' => numero_seguro($input['valor_comercial_referencia'] ?? 0),
            'observaciones' => $this->cadenaONull($input['observaciones'] ?? null),
        ];
    }

    private function normalizarColeccionJson(mixed $jsonInput, mixed $fallback): array
    {
        if (is_string($jsonInput) && trim($jsonInput) !== '') {
            $decodificado = json_decode($jsonInput, true);
            if (!is_array($decodificado)) {
                throw new RuntimeException('El JSON de detalle no es valido.');
            }
            return array_values(array_filter($decodificado, static fn(mixed $item): bool => is_array($item)));
        }

        if (!is_array($fallback)) {
            return [];
        }

        return array_values(array_filter($fallback, static fn(mixed $item): bool => is_array($item)));
    }

    private function normalizarCostosConCategoria(array $rows, string $categoria): array
    {
        $salida = [];
        foreach ($rows as $row) {
            $nombre = trim((string)($row['nombre'] ?? ''));
            $valor = numero_seguro($row['valor'] ?? 0);
            if ($nombre === '' && $valor <= 0) {
                continue;
            }
            $salida[] = [
                'categoria' => $categoria,
                'subcategoria' => $this->cadenaONull($row['subcategoria'] ?? null),
                'nombre' => $nombre === '' ? 'rubro' : $nombre,
                'valor' => $valor,
                'periodicidad' => $this->cadenaONull($row['periodicidad'] ?? null),
                'observacion' => $this->cadenaONull($row['observacion'] ?? null),
            ];
        }
        return $salida;
    }

    private function limpiarCostosDirectosAutogenerados(array $costosDirectos): array
    {
        return array_values(array_filter($costosDirectos, static function (array $row): bool {
            $observacion = (string)($row['observacion'] ?? '');
            return !str_contains($observacion, 'Metodo 5.A - Insumo parametrico')
                && !str_contains($observacion, 'Modulo 5A - Capitulo presupuesto');
        }));
    }

    private function costosDirectosDesdePresupuestoCapitulos(array $capitulos): array
    {
        $salida = [];
        foreach ($capitulos as $capitulo) {
            $activo = $capitulo['activo'] ?? false;
            if ($activo === false || $activo === 0 || $activo === '0') {
                continue;
            }

            $codigo = trim((string)($capitulo['codigo'] ?? ''));
            $nombre = trim((string)($capitulo['nombre'] ?? ($capitulo['capitulo'] ?? '')));
            $tipo = trim((string)($capitulo['tipo'] ?? 'item'));
            $unidad = trim((string)($capitulo['unidad'] ?? ($capitulo['unidad_medida'] ?? '')));
            $cantidad = max(0.0, numero_seguro($capitulo['cantidad'] ?? ($capitulo['cantidad_obra'] ?? 0)));
            $valorUnitario = max(0.0, numero_seguro($capitulo['valor_unitario'] ?? 0));
            $valor = max(0.0, numero_seguro($capitulo['valor'] ?? 0));
            $valorCapitulo = max(0.0, numero_seguro($capitulo['valor_capitulo'] ?? 0));
            if ($valor <= 0 && $cantidad > 0 && $valorUnitario > 0) {
                $valor = round($cantidad * $valorUnitario, 2);
            }
            if ($valor <= 0 && $tipo === 'capitulo' && $valorCapitulo > 0) {
                $valor = round($valorCapitulo, 2);
            }

            if ($nombre === '' && $codigo === '' && $valor <= 0) {
                continue;
            }
            if ($valor <= 0) {
                continue;
            }

            $etiqueta = trim(($codigo !== '' ? $codigo . ' - ' : '') . ($nombre !== '' ? $nombre : 'Capitulo'));
            $observacion = trim((string)($capitulo['observacion'] ?? ''));
            $codigoPadre = trim((string)($capitulo['codigo_padre'] ?? ''));
            $hojaOrigen = trim((string)($capitulo['hoja_origen'] ?? ''));
            $filaOrigen = (int)numero_seguro($capitulo['fila_origen'] ?? 0);
            $salida[] = [
                'categoria' => 'directo',
                'subcategoria' => 'Presupuesto por capitulos',
                'nombre' => $etiqueta,
                'valor' => round($valor, 2),
                'periodicidad' => null,
                'observacion' => 'Modulo 5A - Capitulo presupuesto'
                    . ($tipo !== '' ? ' | Tipo: ' . $tipo : '')
                    . ($unidad !== '' ? ' | Ud: ' . $unidad : '')
                    . ' | Cantidad: ' . rtrim(rtrim(number_format($cantidad, 4, '.', ''), '0'), '.')
                    . ' | Vlr unit: ' . rtrim(rtrim(number_format($valorUnitario, 4, '.', ''), '0'), '.')
                    . ($codigoPadre !== '' ? ' | Padre: ' . $codigoPadre : '')
                    . ($hojaOrigen !== '' ? ' | Hoja: ' . $hojaOrigen : '')
                    . ($filaOrigen > 0 ? ' | Fila: ' . $filaOrigen : '')
                    . ($observacion !== '' ? ' | ' . $observacion : ''),
            ];
        }

        return $salida;
    }

    private function labelFamiliaInsumoDirecto(string $familia): string
    {
        $labels = [
            'insumos' => 'Insumos',
            'materiales' => 'Materiales',
            'mano_obra' => 'Mano de obra',
            'equipos_herramientas' => 'Equipos y herramientas',
            'subcontratos' => 'Subcontratos',
            'hidrosanitarios' => 'Redes hidrosanitarias',
            'electricos_voz_datos' => 'Redes electricas, voz y datos',
            'climatizacion' => 'Climatizacion',
            'acabados_especiales' => 'Acabados especiales',
            'paisajismo_exteriores' => 'Paisajismo y exteriores',
            'otros_directos' => 'Otros insumos directos',
        ];

        return $labels[$familia] ?? ($familia !== '' ? $familia : 'Otros insumos directos');
    }

    private function tipologiasDesdeIngresos(array $ingresos): array
    {
        $tipologias = [];
        foreach ($ingresos as $item) {
            $cantidad = max(0, (int)numero_seguro($item['cantidad'] ?? 0));
            $area = numero_seguro($item['area'] ?? 0);
            $precioUnitario = numero_seguro($item['precio_unitario'] ?? 0);
            $precioM2 = numero_seguro($item['precio_m2'] ?? 0);
            $tipoUnidad = trim((string)($item['unidad'] ?? $item['tipo_ingreso'] ?? ''));
            if ($tipoUnidad === '' && $cantidad <= 0 && $precioUnitario <= 0) {
                continue;
            }

            $tipologias[] = [
                'tipo_unidad' => $tipoUnidad === '' ? 'unidad' : $tipoUnidad,
                'cantidad' => $cantidad,
                'area_unidad' => $area,
                'precio_unitario' => $precioUnitario,
                'precio_m2' => $precioM2,
            ];
        }
        return $tipologias;
    }

    private function booleanoANumero(mixed $valor): int
    {
        if (is_bool($valor)) {
            return $valor ? 1 : 0;
        }
        $texto = strtolower(trim((string)$valor));
        if (in_array($texto, ['1', 'si', 'yes', 'true', 'on'], true)) {
            return 1;
        }
        return 0;
    }

    private function cadenaONull(mixed $valor): ?string
    {
        $texto = trim((string)($valor ?? ''));
        return $texto === '' ? null : $texto;
    }

    private function normalizarListaTextos(mixed $valor): array
    {
        if (is_string($valor)) {
            $valor = explode(',', $valor);
        }
        if (!is_array($valor)) {
            return [];
        }
        $salida = [];
        foreach ($valor as $item) {
            $texto = trim((string)$item);
            if ($texto !== '') {
                $salida[] = $texto;
            }
        }
        return array_values(array_unique($salida));
    }

    private function calcularSensibilidadComercial(array $input): string
    {
        $preventa = max(0.0, (float)numero_seguro($input['porcentaje_preventa'] ?? 0));
        $meta = max(0.0, (float)numero_seguro($input['meta_colocacion_minima'] ?? 0));
        $velocidad = max(0.0, (float)numero_seguro($input['velocidad_mensual_ventas'] ?? 0));
        $absorcion = max(0.0, (float)numero_seguro($input['absorcion_esperada'] ?? 0));

        $indiceColocacion = $meta > 0 ? $preventa / $meta : 1.0;
        $indiceAbsorcion = $velocidad > 0 ? $absorcion / $velocidad : 1.0;
        $indiceTotal = ($indiceColocacion + $indiceAbsorcion) / 2;

        $clasificacion = 'media';
        if ($indiceTotal < 0.80) {
            $clasificacion = 'alta';
        } elseif ($indiceTotal > 1.10) {
            $clasificacion = 'baja';
        }

        return sprintf(
            'indice=%.4f; clasificacion=%s; colocacion=%.4f; absorcion=%.4f',
            $indiceTotal,
            $clasificacion,
            $indiceColocacion,
            $indiceAbsorcion
        );
    }

    private function normalizarCatalogoCodigo(mixed $valor): string
    {
        $codigo = strtolower(trim((string)$valor));
        if ($codigo === '') {
            return 'tipo_proyecto';
        }
        return preg_replace('/[^a-z0-9_]+/', '', $codigo) ?: 'tipo_proyecto';
    }

    private function proyectosParaSelector(): array
    {
        try {
            return (array)($this->proyectoController->index()['proyectos'] ?? []);
        } catch (Throwable) {
            return [];
        }
    }

    private function buscarDocumentoNormativo(int $proyectoId, int $documentoId): ?array
    {
        if ($proyectoId <= 0 || $documentoId <= 0) {
            return null;
        }

        $this->asegurarTablaDocumentosNormativos();
        $stmt = Database::getInstance()->prepare('SELECT * FROM proyecto_documentos_normativos WHERE id = :id AND proyecto_id = :proyecto_id LIMIT 1');
        $stmt->execute([
            ':id' => $documentoId,
            ':proyecto_id' => $proyectoId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    private function contextoPotDesdePost(array $post): array
    {
        $campos = [
            'nombre',
            'ciudad',
            'sector',
            'tipo_proyecto',
            'uso_principal',
            'area_lote',
            'area_construible',
            'area_vendible',
            'area_rentable',
            'clasificacion_suelo',
            'uso_permitido',
            'tipo_licencia',
            'pot_uso_actual_inmueble',
            'pot_uso_propuesto',
        ];

        $contexto = [];
        foreach ($campos as $campo) {
            $contexto[$campo] = trim((string)($post[$campo] ?? ''));
        }
        return $contexto;
    }

    private function construirAnalisisUrbanisticoPot(string $texto, array $documento, array $contexto): array
    {
        $nombreDocumento = trim((string)($documento['nombre_original'] ?? 'Soporte normativo'));
        $usoPropuesto = $contexto['pot_uso_propuesto'] !== '' ? $contexto['pot_uso_propuesto'] : $contexto['uso_principal'];
        $usoActual = $contexto['pot_uso_actual_inmueble'] !== '' ? $contexto['pot_uso_actual_inmueble'] : $this->inferirUsoActualPot($texto, $contexto);

        $tratamiento = $this->extraerSnippetsPot($texto, [
            'tratamiento urbanistico',
            'tratamiento urbanístico',
            'area de actividad',
            'área de actividad',
            'zona normativa',
            'sector normativo',
            'poligono',
            'polígono',
            'clasificacion del suelo',
            'clasificación del suelo',
        ], 520);

        $permitidos = $this->extraerSnippetsPot($texto, [
            'usos permitidos',
            'uso permitido',
            'uso principal',
            'actividad permitida',
            'actividades permitidas',
            'uso dotacional',
            'uso institucional',
            'uso comercial',
            'uso residencial',
            'servicios',
        ], 820);

        $condicionados = $this->extraerSnippetsPot($texto, [
            'uso condicionado',
            'usos condicionados',
            'condicionado',
            'compatibilidad',
            'requiere concepto',
            'previa autorizacion',
            'previa autorización',
            'mitigacion',
            'mitigación',
            'parqueaderos',
            'estacionamientos',
        ], 820);

        $noPermitidos = $this->extraerSnippetsPot($texto, [
            'usos prohibidos',
            'uso prohibido',
            'no permitido',
            'no compatible',
            'incompatible',
            'restriccion de uso',
            'restricción de uso',
        ], 720);

        $edificabilidad = $this->extraerSnippetsPot($texto, [
            'indice de construccion',
            'índice de construcción',
            'indice de ocupacion',
            'índice de ocupación',
            'altura maxima',
            'altura máxima',
            'aislamiento',
            'retiro',
            'antejardin',
            'antejardín',
            'edificabilidad',
            'ocupacion',
            'ocupación',
            'licencia urbanistica',
            'licencia urbanística',
        ], 820);

        $restricciones = $this->extraerSnippetsPot($texto, [
            'patrimonio',
            'conservacion',
            'conservación',
            'riesgo',
            'amenaza',
            'reserva vial',
            'ronda hidrica',
            'ronda hídrica',
            'servidumbre',
            'proteccion ambiental',
            'protección ambiental',
            'afectacion',
            'afectación',
            'restriccion',
            'restricción',
        ], 900);

        $tramites = $this->extraerSnippetsPot($texto, [
            'concepto de uso del suelo',
            'licencia',
            'curaduria',
            'curaduría',
            'planeacion',
            'planeación',
            'permiso',
            'bomberos',
            'sanitario',
            'salud',
            'movilidad',
            'parqueaderos',
            'estacionamientos',
        ], 820);

        $compatibilidad = $this->determinarCompatibilidadPot($texto, $usoPropuesto, $permitidos, $condicionados, $noPermitidos);
        $potencial = $this->construirPotencialAprovechamiento($compatibilidad, $usoPropuesto, $contexto, $edificabilidad, $restricciones);
        $impactoFinanciero = $this->construirImpactoFinancieroPot($compatibilidad, $tramites, $restricciones, $edificabilidad);
        $conclusion = $this->construirConclusionPot($compatibilidad, $usoPropuesto, $potencial, $tramites, $restricciones);

        $observaciones = 'Lectura automatica generada desde "' . $nombreDocumento . '". Validar contra el documento original, la norma vigente y, cuando aplique, concepto oficial de Planeacion o Curaduria.';

        $campos = [
            'pot_fuente_normativa' => $nombreDocumento . ' - lectura automatica',
            'pot_fecha_consulta' => date('Y-m-d'),
            'pot_tratamiento_zona' => $tratamiento,
            'pot_uso_actual_inmueble' => $usoActual,
            'pot_uso_propuesto' => $usoPropuesto,
            'pot_compatibilidad_uso' => $compatibilidad,
            'pot_usos_permitidos_detalle' => $permitidos,
            'pot_usos_condicionados_detalle' => $condicionados,
            'pot_usos_no_permitidos' => $noPermitidos,
            'pot_norma_edificabilidad' => $edificabilidad,
            'pot_restricciones_afectaciones' => $restricciones,
            'pot_potencial_aprovechamiento' => $potencial,
            'pot_tramites_requeridos' => $tramites !== '' ? $tramites : 'Solicitar o validar concepto oficial de uso del suelo y requisitos de licencia segun el uso propuesto.',
            'pot_impacto_financiero' => $impactoFinanciero,
            'pot_conclusion_analista' => $conclusion,
            'restricciones_normativas' => $restricciones,
            'observaciones_normativas' => $observaciones,
        ];

        $resumen = [
            'Documento analizado: ' . $nombreDocumento,
            'Uso propuesto: ' . ($usoPropuesto !== '' ? $usoPropuesto : 'pendiente de definir'),
            'Compatibilidad preliminar: ' . $this->etiquetaCompatibilidadPot($compatibilidad),
        ];

        return [
            'campos' => $campos,
            'resumen' => $resumen,
        ];
    }

    private function normalizarTextoPot(string $texto): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace('/[ \t]+/u', ' ', $texto) ?? $texto;
        $texto = preg_replace('/\n{3,}/u', "\n\n", $texto) ?? $texto;
        return trim($texto);
    }

    private function extraerSnippetsPot(string $texto, array $keywords, int $maxLength): string
    {
        $segmentos = preg_split('/\R+|(?<=[.;:])\s+/u', $texto) ?: [];
        $hits = [];

        foreach ($segmentos as $segmento) {
            $segmento = trim((string)$segmento);
            if ($segmento === '') {
                continue;
            }

            foreach ($keywords as $keyword) {
                if (mb_stripos($segmento, (string)$keyword, 0, 'UTF-8') !== false) {
                    $hits[] = $this->limpiarFragmentoPot($segmento, 280);
                    break;
                }
            }

            if (count($hits) >= 4) {
                break;
            }
        }

        $salida = trim(implode(' ', array_values(array_unique($hits))));
        return $this->limpiarFragmentoPot($salida, $maxLength);
    }

    private function limpiarFragmentoPot(string $texto, int $maxLength): string
    {
        $texto = preg_replace('/\s+/u', ' ', trim($texto)) ?? trim($texto);
        if ($maxLength > 20 && mb_strlen($texto, 'UTF-8') > $maxLength) {
            $texto = mb_substr($texto, 0, $maxLength - 3, 'UTF-8') . '...';
        }
        return $texto;
    }

    private function inferirUsoActualPot(string $texto, array $contexto): string
    {
        $base = mb_strtolower($texto . ' ' . implode(' ', $contexto), 'UTF-8');
        $mapa = [
            'Residencial / vivienda' => ['vivienda', 'residencial', 'casa', 'habitacional'],
            'Comercial / servicios' => ['comercio', 'comercial', 'servicios', 'local'],
            'Institucional / dotacional' => ['institucional', 'dotacional', 'educacion', 'educación', 'salud'],
            'Hotelero / turistico' => ['hotel', 'apartahotel', 'turistico', 'turístico', 'alojamiento'],
        ];

        foreach ($mapa as $etiqueta => $keywords) {
            foreach ($keywords as $keyword) {
                if (mb_stripos($base, $keyword, 0, 'UTF-8') !== false) {
                    return $etiqueta;
                }
            }
        }

        return '';
    }

    private function determinarCompatibilidadPot(string $texto, string $usoPropuesto, string $permitidos, string $condicionados, string $noPermitidos): string
    {
        $keywordsUso = $this->keywordsUsoPot($usoPropuesto);
        if ($keywordsUso === []) {
            return 'requiere_concepto';
        }

        if ($this->textoContieneAlgunaPalabraPot($noPermitidos, $keywordsUso)) {
            return 'no_compatible';
        }
        if ($this->textoContieneAlgunaPalabraPot($condicionados, $keywordsUso)) {
            return 'compatible_condicionado';
        }
        if ($this->textoContieneAlgunaPalabraPot($permitidos, $keywordsUso)) {
            return 'compatible';
        }

        $textoNorma = mb_strtolower($texto, 'UTF-8');
        if ($this->textoContieneAlgunaPalabraPot($textoNorma, ['requiere concepto', 'uso condicionado', 'concepto de uso del suelo'])) {
            return 'requiere_concepto';
        }
        if ($this->textoContieneAlgunaPalabraPot($textoNorma, $keywordsUso)) {
            return 'compatible_condicionado';
        }

        return 'requiere_concepto';
    }

    private function keywordsUsoPot(string $usoPropuesto): array
    {
        $uso = mb_strtolower(trim($usoPropuesto), 'UTF-8');
        if ($uso === '') {
            return [];
        }

        $keywords = preg_split('/[^a-záéíóúñ0-9]+/iu', $uso) ?: [];
        $keywords = array_values(array_filter(array_map('trim', $keywords), static fn(string $item): bool => mb_strlen($item, 'UTF-8') >= 4));

        $mapa = [
            'geriatrico' => ['geriatrico', 'geriátrico', 'adulto mayor', 'salud', 'asistencial', 'bienestar', 'hogar'],
            'clinica' => ['clinica', 'clínica', 'ips', 'salud', 'consultorio'],
            'ips' => ['ips', 'salud', 'clinica', 'clínica', 'consultorio'],
            'hotel' => ['hotel', 'hospedaje', 'alojamiento', 'turistico', 'turístico'],
            'apartahotel' => ['apartahotel', 'hotel', 'hospedaje', 'alojamiento', 'turistico', 'turístico'],
            'comercio' => ['comercio', 'comercial', 'servicios', 'local'],
            'oficina' => ['oficina', 'oficinas', 'servicios'],
            'residencial' => ['residencial', 'vivienda', 'habitacional'],
            'vivienda' => ['residencial', 'vivienda', 'habitacional'],
        ];

        foreach ($mapa as $clave => $extras) {
            if (mb_stripos($uso, $clave, 0, 'UTF-8') !== false) {
                $keywords = array_merge($keywords, $extras);
            }
        }

        return array_values(array_unique($keywords));
    }

    private function textoContieneAlgunaPalabraPot(string $texto, array $keywords): bool
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        foreach ($keywords as $keyword) {
            $keyword = mb_strtolower(trim((string)$keyword), 'UTF-8');
            if ($keyword !== '' && mb_stripos($texto, $keyword, 0, 'UTF-8') !== false) {
                return true;
            }
        }
        return false;
    }

    private function construirPotencialAprovechamiento(string $compatibilidad, string $usoPropuesto, array $contexto, string $edificabilidad, string $restricciones): string
    {
        $uso = trim($usoPropuesto) !== '' ? trim($usoPropuesto) : 'el uso propuesto';
        $areas = [];
        foreach (['area_lote' => 'area lote', 'area_construible' => 'area construible', 'area_rentable' => 'area rentable'] as $campo => $label) {
            $valor = trim((string)($contexto[$campo] ?? ''));
            if ($valor !== '' && (float)numero_seguro($valor) > 0) {
                $areas[] = $label . ' ' . $valor . ' m2';
            }
        }

        $partes = [];
        if ($compatibilidad === 'compatible') {
            $partes[] = 'El soporte permite modelar preliminarmente ' . $uso . ' como escenario viable.';
        } elseif ($compatibilidad === 'compatible_condicionado') {
            $partes[] = 'El soporte sugiere que ' . $uso . ' podria ser viable condicionado a requisitos urbanisticos u operativos.';
        } elseif ($compatibilidad === 'no_compatible') {
            $partes[] = 'El soporte advierte posible incompatibilidad para ' . $uso . '; no conviene cerrar modelo financiero sin validacion oficial.';
        } else {
            $partes[] = 'El soporte no permite cerrar por si solo la compatibilidad de ' . $uso . '; se requiere validacion normativa complementaria.';
        }
        if ($areas !== []) {
            $partes[] = 'La dimension fisica registrada sirve de base para cruzar aprovechamiento: ' . implode(', ', $areas) . '.';
        }
        if ($edificabilidad !== '') {
            $partes[] = 'La edificabilidad extraida debe traducirse en cabida, areas utiles y capacidad operativa.';
        }
        if ($restricciones !== '') {
            $partes[] = 'Las restricciones detectadas deben tratarse como condicionantes de alcance, costo y plazo.';
        }

        return implode(' ', $partes);
    }

    private function construirImpactoFinancieroPot(string $compatibilidad, string $tramites, string $restricciones, string $edificabilidad): string
    {
        $impactos = [];
        if ($compatibilidad !== 'compatible') {
            $impactos[] = 'Mantener contingencia por concepto oficial, ajustes de uso o limitaciones de licencia antes de comprometer canon, opcion de compra o CAPEX.';
        }
        if ($tramites !== '') {
            $impactos[] = 'Los tramites identificados pueden generar costos preoperativos, honorarios tecnicos, derechos, tiempos muertos y riesgo de inicio de operacion.';
        }
        if ($restricciones !== '') {
            $impactos[] = 'Las restricciones o afectaciones pueden exigir adecuaciones, mitigaciones, redisenos, compensaciones o reducir el area economicamente aprovechable.';
        }
        if ($edificabilidad !== '') {
            $impactos[] = 'La norma de edificabilidad debe convertirse en capacidad rentable/vendible para estimar ingresos, inversiones y VPN/VNA.';
        }
        if ($impactos === []) {
            $impactos[] = 'No se detectaron alertas financieras expresas en la lectura automatica, pero se debe validar la vigencia normativa y los soportes oficiales.';
        }
        return implode(' ', $impactos);
    }

    private function construirConclusionPot(string $compatibilidad, string $usoPropuesto, string $potencial, string $tramites, string $restricciones): string
    {
        $uso = trim($usoPropuesto) !== '' ? trim($usoPropuesto) : 'el uso propuesto';
        $estado = $this->etiquetaCompatibilidadPot($compatibilidad);
        $partes = [
            'Conclusion preliminar: la lectura automatica clasifica ' . $uso . ' como "' . $estado . '".',
            $potencial,
        ];
        if ($tramites !== '') {
            $partes[] = 'Antes de decidir, validar tramites, permisos y conceptos requeridos.';
        }
        if ($restricciones !== '') {
            $partes[] = 'Incorporar restricciones y afectaciones al modelo de costos, tiempos y riesgos.';
        }
        $partes[] = 'Este resultado es apoyo de prefactibilidad y no reemplaza concepto oficial ni revision profesional del documento.';
        return $this->limpiarFragmentoPot(implode(' ', array_filter($partes)), 1400);
    }

    private function etiquetaCompatibilidadPot(string $compatibilidad): string
    {
        return [
            'compatible' => 'Compatible',
            'compatible_condicionado' => 'Compatible condicionado',
            'requiere_concepto' => 'Requiere concepto oficial',
            'no_compatible' => 'No compatible',
            'pendiente' => 'Pendiente de verificar',
        ][$compatibilidad] ?? 'Pendiente de verificar';
    }

    private function listarDocumentosNormativos(int $proyectoId): array
    {
        if ($proyectoId <= 0) {
            return [];
        }
        $this->asegurarTablaDocumentosNormativos();
        $stmt = Database::getInstance()->prepare('SELECT * FROM proyecto_documentos_normativos WHERE proyecto_id = :proyecto_id ORDER BY created_at DESC, id DESC');
        $stmt->execute([':proyecto_id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function guardarDocumentosNormativos(int $proyectoId): int
    {
        if ($proyectoId <= 0 || empty($_FILES['documentos_normativos']['name']) || !is_array($_FILES['documentos_normativos']['name'])) {
            return 0;
        }

        $this->asegurarTablaDocumentosNormativos();
        $baseDir = __DIR__ . '/../assets/uploads/proyectos/normativa/proyecto_' . $proyectoId;
        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            throw new RuntimeException('No fue posible crear la carpeta de documentos normativos.');
        }

        $permitidas = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'webp'];
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('INSERT INTO proyecto_documentos_normativos (proyecto_id, nombre_original, ruta_archivo, tipo_mime, tamano_bytes, descripcion, created_by)
            VALUES (:proyecto_id, :nombre_original, :ruta_archivo, :tipo_mime, :tamano_bytes, :descripcion, :created_by)');
        $guardados = 0;

        foreach ($_FILES['documentos_normativos']['name'] as $index => $nombreOriginal) {
            $nombreOriginal = trim((string)$nombreOriginal);
            $tmp = (string)($_FILES['documentos_normativos']['tmp_name'][$index] ?? '');
            $error = (int)($_FILES['documentos_normativos']['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($nombreOriginal === '' || $error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                throw new RuntimeException('No fue posible cargar el documento normativo ' . $nombreOriginal . ': ' . $this->mensajeErrorUpload($error));
            }

            $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
            if (!in_array($extension, $permitidas, true)) {
                throw new RuntimeException('Formato no permitido para documento normativo: ' . $extension . '.');
            }

            $nombreSeguro = preg_replace('/[^A-Za-z0-9_.-]+/', '_', pathinfo($nombreOriginal, PATHINFO_FILENAME)) ?: 'documento';
            $archivoFinal = $nombreSeguro . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $extension;
            $destino = $baseDir . '/' . $archivoFinal;
            if (!move_uploaded_file($tmp, $destino)) {
                throw new RuntimeException('No fue posible guardar el documento normativo ' . $nombreOriginal . '.');
            }

            $rutaRelativa = 'assets/uploads/proyectos/normativa/proyecto_' . $proyectoId . '/' . $archivoFinal;
            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':nombre_original' => $nombreOriginal,
                ':ruta_archivo' => $rutaRelativa,
                ':tipo_mime' => (string)($_FILES['documentos_normativos']['type'][$index] ?? ''),
                ':tamano_bytes' => (int)($_FILES['documentos_normativos']['size'][$index] ?? 0),
                ':descripcion' => $this->cadenaONull($_POST['descripcion_documentos_normativos'] ?? null),
                ':created_by' => (int)(usuario_actual()['id'] ?? 0) ?: null,
            ]);
            $guardados++;
        }

        return $guardados;
    }

    private function mensajeErrorUpload(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'el archivo supera el tamano maximo permitido por el servidor.',
            UPLOAD_ERR_PARTIAL => 'el archivo solo se cargo parcialmente.',
            UPLOAD_ERR_NO_TMP_DIR => 'el servidor no tiene carpeta temporal disponible.',
            UPLOAD_ERR_CANT_WRITE => 'el servidor no pudo escribir el archivo.',
            UPLOAD_ERR_EXTENSION => 'una extension de PHP detuvo la carga.',
            default => 'error de carga no identificado.',
        };
    }

    private function incorporarPlanosGeneralesPdf(int $proyectoId, array &$input): bool
    {
        if ($proyectoId <= 0 || empty($_FILES['planos_generales_pdf']['name']) || !is_array($_FILES['planos_generales_pdf']['name'])) {
            return false;
        }

        $rows = $this->normalizarColeccionJson($input['planos_generales_json'] ?? null, $input['planos_generales'] ?? []);
        if ($rows === []) {
            $rows = [];
        }

        $baseDir = __DIR__ . '/../assets/uploads/proyectos/planos/proyecto_' . $proyectoId;
        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            throw new RuntimeException('No fue posible crear la carpeta de planos generales del proyecto.');
        }

        $changed = false;
        foreach ($_FILES['planos_generales_pdf']['name'] as $index => $nombreOriginal) {
            $nombreOriginal = trim((string)$nombreOriginal);
            $tmp = (string)($_FILES['planos_generales_pdf']['tmp_name'][$index] ?? '');
            $error = (int)($_FILES['planos_generales_pdf']['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($nombreOriginal === '' || $error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                throw new RuntimeException('No fue posible cargar el plano PDF ' . $nombreOriginal . '.');
            }

            $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
            if ($extension !== 'pdf') {
                throw new RuntimeException('El plano general debe subirse en PDF. Archivo rechazado: ' . $nombreOriginal . '.');
            }

            $mime = (string)($_FILES['planos_generales_pdf']['type'][$index] ?? 'application/pdf');
            $nombreSeguro = preg_replace('/[^A-Za-z0-9_.-]+/', '_', pathinfo($nombreOriginal, PATHINFO_FILENAME)) ?: 'plano_general';
            $archivoFinal = $nombreSeguro . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.pdf';
            $destino = $baseDir . '/' . $archivoFinal;
            if (!move_uploaded_file($tmp, $destino)) {
                throw new RuntimeException('No fue posible guardar el plano PDF ' . $nombreOriginal . '.');
            }

            if (!isset($rows[$index]) || !is_array($rows[$index])) {
                $rows[$index] = [];
            }
            $rows[$index]['archivo_nombre'] = $nombreOriginal;
            $rows[$index]['ruta_archivo'] = 'assets/uploads/proyectos/planos/proyecto_' . $proyectoId . '/' . $archivoFinal;
            $rows[$index]['tipo_mime'] = $mime;
            $rows[$index]['tamano_bytes'] = (int)($_FILES['planos_generales_pdf']['size'][$index] ?? 0);
            $rows[$index]['fecha_upload'] = date('Y-m-d H:i:s');
            unset($rows[$index]['imagen_data']);
            $changed = true;
        }

        if ($changed) {
            ksort($rows);
            $input['planos_generales_json'] = json_encode(array_values($rows), JSON_UNESCAPED_UNICODE);
        }

        return $changed;
    }

    private function incorporarImagenesProgramaProyecto(int $proyectoId, array &$input): bool
    {
        if ($proyectoId <= 0) {
            return false;
        }

        $changed = false;
        $map = [
            'programa_areas_json' => 'programa',
            'amenidades_detalle_json' => 'amenidades',
        ];

        foreach ($map as $campo => $carpeta) {
            $rows = $this->normalizarColeccionJson($input[$campo] ?? null, []);
            if ($rows === []) {
                continue;
            }

            foreach ($rows as $index => $row) {
                $imageData = trim((string)($row['imagen_data'] ?? ''));
                if ($imageData === '' || strpos($imageData, 'data:image/') !== 0) {
                    continue;
                }

                if (!preg_match('#^data:image/(png|jpeg|jpg|webp);base64,(.+)$#i', $imageData, $matches)) {
                    continue;
                }

                $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                $binario = base64_decode($matches[2], true);
                if ($binario === false || strlen($binario) < 10) {
                    continue;
                }

                $baseDir = __DIR__ . '/../assets/uploads/proyectos/imagenes/proyecto_' . $proyectoId . '/' . $carpeta;
                if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
                    throw new RuntimeException('No fue posible crear la carpeta de imagenes del proyecto.');
                }

                $archivoFinal = $carpeta . '_' . ($index + 1) . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $extension;
                $destino = $baseDir . '/' . $archivoFinal;
                if (file_put_contents($destino, $binario) === false) {
                    throw new RuntimeException('No fue posible guardar una imagen del proyecto.');
                }

                $rows[$index]['imagen_data'] = 'assets/uploads/proyectos/imagenes/proyecto_' . $proyectoId . '/' . $carpeta . '/' . $archivoFinal;
                $changed = true;
            }

            if ($changed) {
                $input[$campo] = json_encode(array_values($rows), JSON_UNESCAPED_UNICODE);
            }
        }

        return $changed;
    }

    private function asegurarTablaDocumentosNormativos(): void
    {
        Database::getInstance()->exec("CREATE TABLE IF NOT EXISTS proyecto_documentos_normativos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            proyecto_id INT NOT NULL,
            nombre_original VARCHAR(255) NOT NULL,
            ruta_archivo VARCHAR(500) NOT NULL,
            tipo_mime VARCHAR(120) NULL,
            tamano_bytes INT UNSIGNED NOT NULL DEFAULT 0,
            descripcion VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by INT NULL,
            KEY idx_proyecto_documentos_normativos_proyecto (proyecto_id),
            CONSTRAINT fk_proyecto_documentos_normativos_proyecto FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private function normalizarCodigoProyectoRapido(mixed $valor): string
    {
        $codigo = strtolower(trim((string)$valor));
        $codigo = preg_replace('/[^a-z0-9_]+/', '_', $codigo) ?? '';
        return trim($codigo, '_');
    }

    private function formatearProyectoSelector(array $proyecto): array
    {
        $id = (int)($proyecto['id'] ?? 0);
        $codigo = 'PR-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
        $nombre = trim((string)($proyecto['nombre'] ?? ('Proyecto ' . $id)));
        $ciudad = trim((string)($proyecto['ciudad'] ?? ''));
        $sector = trim((string)($proyecto['sector'] ?? ''));
        $ubicacion = $ciudad !== '' ? $ciudad : $sector;
        $etiqueta = $codigo . ' — ' . $nombre;
        if ($ubicacion !== '') {
            $etiqueta .= ' — ' . $ubicacion;
        }

        return $proyecto + [
            'codigo' => $codigo,
            'ubicacion' => $ubicacion,
            'etiqueta_selector' => $etiqueta,
            'busqueda_selector' => strtolower(trim($codigo . ' ' . $nombre . ' ' . $ciudad . ' ' . $sector)),
        ];
    }

    private function normalizarTipoConfig(string $tipo): string
    {
        $tipo = strtolower(trim($tipo));
        $permitidos = ['string', 'decimal', 'int', 'bool', 'json'];
        return in_array($tipo, $permitidos, true) ? $tipo : 'string';
    }

    private function normalizarCapituloProyecto(mixed $valor): string
    {
        $capitulo = strtolower(trim((string)$valor));
        $validos = ['cap1', 'cap2', 'cap3', 'cap4', 'cap5', 'cap6', 'cap7', 'cap8', 'cap9', 'cap10', 'cap11', 'cap12', 'cap13', 'cap14'];
        return in_array($capitulo, $validos, true) ? $capitulo : 'cap1';
    }
}
