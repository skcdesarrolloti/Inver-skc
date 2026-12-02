<?php
declare(strict_types=1);

class OperacionesEstructuradasController extends BaseController
{
    private OperacionEstructurada $model;
    private OperacionParticipante $participanteModel;
    private OperacionFinanciacion $financiacionModel;
    private OperacionModeloOperador $modeloOperadorModel;
    private Proyecto $proyectoModel;

    public function __construct()
    {
        $pdo = Database::getInstance();
        $this->model = new OperacionEstructurada($pdo);
        $this->participanteModel = new OperacionParticipante($pdo);
        $this->financiacionModel = new OperacionFinanciacion($pdo);
        $this->modeloOperadorModel = new OperacionModeloOperador($pdo);
        $this->proyectoModel = new Proyecto($pdo);
    }

    public function index(): void
    {
        requerir_autenticacion();

        $filtros = $this->filtrosDesdeRequest($_GET);
        $catalogos = $this->model->obtenerCatalogosConOpciones();

        $this->render('operaciones_estructuradas/index', [
            'tituloPagina' => 'Operaciones',
            'rutaActiva' => 'operaciones-estructuradas',
            'operaciones' => $this->model->listar($filtros),
            'proyectos' => $this->model->listarProyectos(),
            'catalogosOperacion' => $catalogos,
            'estadosOperacion' => OperacionEstructurada::estados(),
            'filtrosOperacion' => $filtros,
            'etiquetasTipoOperacion' => $this->model->etiquetasCatalogo('tipo_operacion'),
            'etiquetasTipoOperador' => $this->model->etiquetasCatalogo('tipo_operador'),
        ]);
    }

    public function form(): void
    {
        requerir_autenticacion();

        $proyectoId = max(0, (int)numero_seguro($_GET['proyecto_id'] ?? 0));
        $this->render('operaciones_estructuradas/form', [
            'tituloPagina' => 'Nueva operacion estructurada',
            'rutaActiva' => 'operaciones-estructuradas-form',
            'modoFormulario' => 'create',
            'operacion' => [
                'proyecto_id' => $proyectoId > 0 ? $proyectoId : null,
                'estado' => 'borrador',
                'moneda' => 'COP',
            ],
            'proyectos' => $this->model->listarProyectos(),
            'catalogosOperacion' => $this->model->obtenerCatalogosConOpciones(),
            'estadosOperacion' => OperacionEstructurada::estados(),
        ]);
    }

    public function store(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('operaciones-estructuradas-form')) {
            return;
        }

        if (max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0)) <= 0) {
            establecer_flash('error', 'Debe seleccionar o crear un proyecto antes de guardar la operacion.');
            $this->redirect('operaciones-estructuradas-form');
        }

        try {
            $id = $this->model->crear($_POST, $this->usuarioId());
            establecer_flash('exito', 'Operacion creada correctamente.');
            $this->redirect('operaciones-estructuradas-show', ['id' => $id]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible crear la operacion: ' . $error->getMessage());
            $this->redirect('operaciones-estructuradas-form');
        }
    }

    public function show(): void
    {
        requerir_autenticacion();

        $id = $this->idDesdeGet();
        $operacion = $this->model->find($id);
        if ($operacion === null) {
            establecer_flash('error', 'Operacion no encontrada.');
            $this->redirect('operaciones-estructuradas');
        }

        $proyecto = $this->proyectoModel->getProyectoById((int)($operacion['proyecto_id'] ?? 0)) ?? [];
        $financiacion = $this->financiacionModel->obtenerPorOperacion($id) ?? $this->financiacionModel->inicialDesdeProyecto($operacion, $proyecto);
        $modeloOperador = $this->modeloOperadorModel->obtenerPorOperacion($id) ?? $this->modeloOperadorModel->inicial($id);

        $this->render('operaciones_estructuradas/show', [
            'tituloPagina' => 'Detalle de operacion estructurada',
            'rutaActiva' => 'operaciones-estructuradas-show',
            'operacion' => $operacion,
            'proyecto' => $proyecto,
            'tabActiva' => $this->normalizarTab($_GET['tab'] ?? 'resumen'),
            'participantes' => $this->participanteModel->listarPorOperacion($id),
            'financiacion' => $financiacion,
            'financiacionHistorial' => $this->financiacionModel->historial($id),
            'financiacionProyecto' => $this->financiacionModel->resumenProyecto($proyecto),
            'totalFuentesConfirmadas' => $this->financiacionModel->totalFuentesConfirmadas($financiacion),
            'estadosValidacionFinanciacion' => OperacionFinanciacion::estadosValidacion(),
            'modeloOperador' => $modeloOperador,
            'modeloOperadorEscenarios' => $this->modeloOperadorModel->escenarios($modeloOperador),
            'modeloOperadorHistorial' => $this->modeloOperadorModel->historial($id),
            'unidadesCapacidadOperador' => OperacionModeloOperador::unidadesCapacidad(),
            'alcancesTarifaOperador' => OperacionModeloOperador::alcancesTarifa(),
            'nivelesConfianzaOperador' => OperacionModeloOperador::nivelesConfianza(),
            'estadosValidacionOperador' => OperacionModeloOperador::estadosValidacion(),
            'tienePropietarioPrincipal' => $this->participanteModel->existePrincipalActivo($id, 'propietario'),
            'tieneOperadorPrincipal' => $this->participanteModel->existePrincipalActivo($id, 'operador'),
            'tiposPersona' => OperacionParticipante::tiposPersona(),
            'estadosParticipante' => OperacionParticipante::estados(),
            'estadosOperacion' => OperacionEstructurada::estados(),
            'etiquetasTipoOperacion' => $this->model->etiquetasCatalogo('tipo_operacion'),
            'etiquetasTipoOperador' => $this->model->etiquetasCatalogo('tipo_operador'),
            'etiquetasRolesParticipante' => $this->model->etiquetasCatalogo('rol_participante'),
        ]);
    }

    public function edit(): void
    {
        requerir_autenticacion();

        $id = $this->idDesdeGet();
        $operacion = $this->model->find($id);
        if ($operacion === null) {
            establecer_flash('error', 'Operacion no encontrada para editar.');
            $this->redirect('operaciones-estructuradas');
        }

        $this->render('operaciones_estructuradas/form', [
            'tituloPagina' => 'Editar operacion estructurada',
            'rutaActiva' => 'operaciones-estructuradas-edit',
            'modoFormulario' => 'edit',
            'operacion' => $operacion,
            'proyectos' => $this->model->listarProyectos(),
            'catalogosOperacion' => $this->model->obtenerCatalogosConOpciones(),
            'estadosOperacion' => OperacionEstructurada::estados(),
        ]);
    }

    public function update(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('operaciones-estructuradas')) {
            return;
        }

        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Operacion invalida para actualizar.');
            $this->redirect('operaciones-estructuradas');
        }

        if (max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0)) <= 0) {
            establecer_flash('error', 'Debe seleccionar o crear un proyecto antes de guardar la operacion.');
            $this->redirect('operaciones-estructuradas-edit', ['id' => $id]);
        }

        try {
            if ($this->normalizarCatalogoCodigo($_POST['estado'] ?? '') === 'en_negociacion') {
                $this->participanteModel->validarOperacionPuedeNegociar($id);
            }
            $this->model->actualizar($id, $_POST, $this->usuarioId());
            establecer_flash('exito', 'Operacion actualizada correctamente.');
            $this->redirect('operaciones-estructuradas-show', ['id' => $id]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible actualizar la operacion: ' . $error->getMessage());
            $this->redirect('operaciones-estructuradas-edit', ['id' => $id]);
        }
    }

    public function duplicar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('operaciones-estructuradas')) {
            return;
        }

        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Operacion invalida para duplicar.');
            $this->redirect('operaciones-estructuradas');
        }

        try {
            $nuevoId = $this->model->duplicar($id, $this->usuarioId());
            establecer_flash('exito', 'Operacion duplicada correctamente.');
            $this->redirect('operaciones-estructuradas-edit', ['id' => $nuevoId]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible duplicar la operacion: ' . $error->getMessage());
            $this->redirect('operaciones-estructuradas');
        }
    }

    public function archivar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('operaciones-estructuradas')) {
            return;
        }

        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Operacion invalida para archivar.');
            $this->redirect('operaciones-estructuradas');
        }

        try {
            $this->model->archivar($id, $this->usuarioId());
            establecer_flash('exito', 'Operacion archivada correctamente.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible archivar la operacion: ' . $error->getMessage());
        }

        $this->redirect('operaciones-estructuradas');
    }

    public function config(): void
    {
        requerir_autenticacion();

        $catalogos = $this->model->listarCatalogos();
        $catalogoCodigo = $this->normalizarCatalogoCodigo($_GET['catalogo'] ?? ($catalogos[0]['codigo'] ?? 'tipo_operacion'));
        $opcionEditarId = max(0, (int)numero_seguro($_GET['edit'] ?? 0));
        $opcionEdit = $opcionEditarId > 0 ? $this->model->findOpcion($opcionEditarId) : null;
        if ($opcionEdit !== null && (string)($opcionEdit['catalogo_codigo'] ?? '') !== $catalogoCodigo) {
            $opcionEdit = null;
        }

        $this->render('operaciones_estructuradas/config', [
            'tituloPagina' => 'Configuracion de operaciones estructuradas',
            'rutaActiva' => 'operaciones-estructuradas-config',
            'catalogosOperacionLista' => $catalogos,
            'catalogoCodigoActual' => $catalogoCodigo,
            'opcionesCatalogo' => $this->model->listarOpcionesPorCatalogo($catalogoCodigo, false),
            'opcionCatalogoEdit' => $opcionEdit,
            'estadosOperacion' => OperacionEstructurada::estados(),
        ]);
    }

    public function configGuardar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('operaciones-estructuradas-config')) {
            return;
        }

        $catalogoCodigo = $this->normalizarCatalogoCodigo($_POST['catalogo_codigo'] ?? 'tipo_operacion');
        try {
            $this->model->guardarOpcion([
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

        $this->redirect('operaciones-estructuradas-config', ['catalogo' => $catalogoCodigo]);
    }

    public function configEliminar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('operaciones-estructuradas-config')) {
            return;
        }

        $catalogoCodigo = $this->normalizarCatalogoCodigo($_POST['catalogo_codigo'] ?? 'tipo_operacion');
        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'No se recibio una opcion valida.');
            $this->redirect('operaciones-estructuradas-config', ['catalogo' => $catalogoCodigo]);
        }

        try {
            $this->model->eliminarOpcion($id);
            establecer_flash('exito', 'Opcion archivada correctamente.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible archivar la opcion: ' . $error->getMessage());
        }

        $this->redirect('operaciones-estructuradas-config', ['catalogo' => $catalogoCodigo]);
    }

    public function participanteForm(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_GET['operacion_id'] ?? 0));
        $operacion = $this->model->find($operacionId);
        if ($operacion === null) {
            establecer_flash('error', 'Operacion no encontrada para agregar participante.');
            $this->redirect('operaciones-estructuradas');
        }

        $this->renderParticipanteForm($operacion, [
            'operacion_id' => $operacionId,
            'tipo_persona' => 'natural',
            'estado' => 'activo',
        ], 'create');
    }

    public function financiacionGuardar(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        if (!$this->validarPostYCsrf('operaciones-estructuradas-show')) {
            return;
        }

        try {
            $this->financiacionModel->guardar($operacionId, $_POST, $this->usuarioId());
            establecer_flash('exito', 'Financiacion guardada correctamente.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible guardar la financiacion: ' . $error->getMessage());
        }

        $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'financiacion']);
    }

    public function financiacionActualizarProyecto(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        if (!$this->validarPostYCsrf('operaciones-estructuradas-show')) {
            return;
        }

        try {
            $operacion = $this->model->find($operacionId);
            if ($operacion === null) {
                throw new RuntimeException('Operacion no encontrada.');
            }
            $proyecto = $this->proyectoModel->getProyectoById((int)($operacion['proyecto_id'] ?? 0));
            if ($proyecto === null) {
                throw new RuntimeException('Ficha base no encontrada.');
            }
            $this->financiacionModel->actualizarDesdeProyecto($operacionId, $proyecto, $this->usuarioId());
            establecer_flash('exito', 'Costos de referencia actualizados desde el proyecto.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible actualizar desde proyecto: ' . $error->getMessage());
        }

        $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'financiacion']);
    }

    public function modeloOperadorGuardar(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        if (!$this->validarPostYCsrf('operaciones-estructuradas-show')) {
            return;
        }

        try {
            $this->modeloOperadorModel->guardar($operacionId, $_POST, $this->usuarioId());
            establecer_flash('exito', 'Modelo del operador guardado correctamente.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible guardar el modelo del operador: ' . $error->getMessage());
        }

        $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'modelo-operador']);
    }

    public function participanteStore(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        if (!$this->validarPostYCsrf('operaciones-estructuradas-show')) {
            return;
        }

        try {
            $this->participanteModel->crear($_POST, $this->usuarioId());
            establecer_flash('exito', 'Participante creado correctamente.');
            $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes']);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible crear el participante: ' . $error->getMessage());
            $this->redirect('operaciones-estructuradas-participante-form', ['operacion_id' => $operacionId]);
        }
    }

    public function participanteShow(): void
    {
        requerir_autenticacion();

        $participante = $this->participanteDesdeGet();
        $operacion = $this->model->find((int)$participante['operacion_id']);
        if ($operacion === null) {
            establecer_flash('error', 'Operacion no encontrada para el participante.');
            $this->redirect('operaciones-estructuradas');
        }

        $this->render('operaciones_estructuradas/participante_show', [
            'tituloPagina' => 'Detalle de participante',
            'rutaActiva' => 'operaciones-estructuradas-participante-show',
            'operacion' => $operacion,
            'participante' => $participante,
            'tiposPersona' => OperacionParticipante::tiposPersona(),
            'estadosParticipante' => OperacionParticipante::estados(),
            'etiquetasRolesParticipante' => $this->model->etiquetasCatalogo('rol_participante'),
        ]);
    }

    public function participanteEdit(): void
    {
        requerir_autenticacion();

        $participante = $this->participanteDesdeGet();
        $operacion = $this->model->find((int)$participante['operacion_id']);
        if ($operacion === null) {
            establecer_flash('error', 'Operacion no encontrada para editar participante.');
            $this->redirect('operaciones-estructuradas');
        }

        $this->renderParticipanteForm($operacion, $participante, 'edit');
    }

    public function participanteUpdate(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        if (!$this->validarPostYCsrf('operaciones-estructuradas-show')) {
            return;
        }

        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Participante invalido para actualizar.');
            $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes']);
        }

        try {
            $this->participanteModel->actualizar($id, $_POST, $this->usuarioId());
            establecer_flash('exito', 'Participante actualizado correctamente.');
            $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes']);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible actualizar el participante: ' . $error->getMessage());
            $this->redirect('operaciones-estructuradas-participante-edit', ['id' => $id]);
        }
    }

    public function participanteInactivar(): void
    {
        requerir_autenticacion();

        $operacionId = max(0, (int)numero_seguro($_POST['operacion_id'] ?? 0));
        if (!$this->validarPostYCsrf('operaciones-estructuradas-show')) {
            return;
        }

        $id = max(0, (int)numero_seguro($_POST['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Participante invalido para inactivar.');
            $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes']);
        }

        try {
            $this->participanteModel->inactivar($id, $this->usuarioId());
            establecer_flash('exito', 'Participante inactivado correctamente.');
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible inactivar el participante: ' . $error->getMessage());
        }

        $this->redirect('operaciones-estructuradas-show', ['id' => $operacionId, 'tab' => 'participantes']);
    }

    public function proyectosJson(): void
    {
        requerir_autenticacion();

        $this->responderJson([
            'ok' => true,
            'proyectos' => $this->model->listarProyectos(),
        ]);
    }

    private function filtrosDesdeRequest(array $input): array
    {
        return [
            'proyecto_id' => max(0, (int)numero_seguro($input['proyecto_id'] ?? 0)),
            'tipo_operacion' => $this->normalizarCatalogoCodigo($input['tipo_operacion'] ?? ''),
            'tipo_operador' => $this->normalizarCatalogoCodigo($input['tipo_operador'] ?? ''),
            'estado' => $this->normalizarCatalogoCodigo($input['estado'] ?? ''),
            'fecha_desde' => trim((string)($input['fecha_desde'] ?? '')),
            'fecha_hasta' => trim((string)($input['fecha_hasta'] ?? '')),
        ];
    }

    private function idDesdeGet(): int
    {
        $id = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Debes seleccionar una operacion valida.');
            $this->redirect('operaciones-estructuradas');
        }
        return $id;
    }

    private function usuarioId(): ?int
    {
        $id = (int)(usuario_actual()['id'] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function participanteDesdeGet(): array
    {
        $id = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($id <= 0) {
            establecer_flash('error', 'Debes seleccionar un participante valido.');
            $this->redirect('operaciones-estructuradas');
        }
        $participante = $this->participanteModel->find($id);
        if ($participante === null) {
            establecer_flash('error', 'Participante no encontrado.');
            $this->redirect('operaciones-estructuradas');
        }
        return $participante;
    }

    private function renderParticipanteForm(array $operacion, array $participante, string $modo): void
    {
        $this->render('operaciones_estructuradas/participante_form', [
            'tituloPagina' => $modo === 'edit' ? 'Editar participante' : 'Agregar participante',
            'rutaActiva' => $modo === 'edit' ? 'operaciones-estructuradas-participante-edit' : 'operaciones-estructuradas-participante-form',
            'modoFormulario' => $modo,
            'operacion' => $operacion,
            'participante' => $participante,
            'tiposPersona' => OperacionParticipante::tiposPersona(),
            'estadosParticipante' => OperacionParticipante::estados(),
            'rolesParticipante' => $this->model->listarOpcionesPorCatalogo('rol_participante'),
        ]);
    }

    private function normalizarTab(mixed $valor): string
    {
        $tab = strtolower(trim((string)$valor));
        return in_array($tab, [
            'resumen',
            'participantes',
            'proyecto',
            'propuesta',
            'financiacion',
            'wacc',
            'modelo-operador',
            'negociacion',
            'decision',
            'administracion',
        ], true) ? $tab : 'resumen';
    }

    private function normalizarCatalogoCodigo(mixed $valor): string
    {
        $codigo = strtolower(trim((string)$valor));
        $codigo = preg_replace('/[^a-z0-9_]+/', '_', $codigo) ?? '';
        return trim($codigo, '_');
    }

    private function responderJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
