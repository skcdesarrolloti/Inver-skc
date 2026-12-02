<?php
declare(strict_types=1);

class ValoracionPropuestasController extends BaseController
{
    public function index(): void
    {
        $usuario = usuario_actual();
        $usuarioId = (int)($usuario['id'] ?? 0);
        $modelo = new ValoracionPropuesta();
        $clienteModelo = new ClientePropuesta();
        $claveSolicitada = trim((string)($_GET['analisis_clave'] ?? ''));
        $clienteSolicitadoId = (int)numero_seguro($_GET['cliente_id'] ?? 0);
        $requerimientoSolicitadoId = (int)numero_seguro($_GET['requerimiento_id'] ?? 0);
        $operacionContextoId = (int)numero_seguro($_GET['operacion_id'] ?? 0);
        $registro = null;
        $clientes = [];
        $requerimientos = [];
        $clienteSeleccionado = null;
        $requerimientoSeleccionado = null;
        $operacionContexto = null;

        if ($usuarioId > 0 && $claveSolicitada !== '') {
            $registro = $modelo->obtener($usuarioId, $claveSolicitada);
        }

        if ($usuarioId > 0 && $registro === null) {
            $registro = $modelo->obtenerUltimo($usuarioId);
        }

        if ($operacionContextoId <= 0 && is_array($registro)) {
            $payloadRegistro = json_decode((string)($registro['payload_json'] ?? ''), true);
            if (is_array($payloadRegistro)) {
                $operacionContextoId = (int)numero_seguro($payloadRegistro['operacion_id'] ?? 0);
            }
        }

        if ($operacionContextoId > 0) {
            try {
                $operacionContexto = (new OperacionEstructurada(\App\Infrastructure\Database::getInstance()))->find($operacionContextoId);
            } catch (Throwable $error) {
                $operacionContexto = null;
            }
        }

        if ($usuarioId > 0) {
            $clientePrueba = $clienteModelo->asegurarClientePrueba($usuarioId);
            $clientes = $clienteModelo->listarClientes($usuarioId);
            $clienteId = $clienteSolicitadoId > 0 ? $clienteSolicitadoId : (int)($registro['cliente_id'] ?? ($clientePrueba['id'] ?? 0));
            $requerimientoId = $requerimientoSolicitadoId > 0 ? $requerimientoSolicitadoId : (int)($registro['requerimiento_id'] ?? 0);

            $clienteSeleccionado = $clienteId > 0 ? $clienteModelo->obtenerCliente($usuarioId, $clienteId) : null;
            if ($clienteSeleccionado === null && !empty($clientePrueba)) {
                $clienteSeleccionado = $clientePrueba;
                $clienteId = (int)($clientePrueba['id'] ?? 0);
            }

            $requerimientos = $clienteModelo->listarRequerimientos($usuarioId, $clienteId);
            if ($requerimientoId > 0) {
                $requerimientoSeleccionado = $clienteModelo->obtenerRequerimiento($usuarioId, $requerimientoId);
            }
            if ($requerimientoSeleccionado === null && $requerimientos !== []) {
                $requerimientoSeleccionado = $requerimientos[0];
            }
        }

        $this->render('propuestas/valoracion', [
            'tituloPagina' => 'Valoracion de Propuestas',
            'rutaActiva' => 'valoracion-propuestas',
            'valoracionRegistro' => $registro,
            'vpClientes' => $clientes,
            'vpRequerimientos' => $requerimientos,
            'vpClienteSeleccionado' => $clienteSeleccionado,
            'vpRequerimientoSeleccionado' => $requerimientoSeleccionado,
            'operacionContexto' => $operacionContexto,
            'operacionContextoId' => $operacionContextoId,
        ]);
    }

    public function guardar(): void
    {
        if (!$this->validarPostYCsrf('valoracion-propuestas')) {
            return;
        }

        $usuario = usuario_actual();
        $usuarioId = (int)($usuario['id'] ?? 0);
        if ($usuarioId <= 0) {
            establecer_flash('error', 'Debe iniciar sesion para guardar la valoracion.');
            $this->redirect('login');
            return;
        }

        $clave = trim((string)($_POST['analisis_clave'] ?? ''));
        if ($clave === '') {
            $clave = 'VP_' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        }
        $clave = preg_replace('/[^A-Za-z0-9_.-]/', '-', $clave) ?: ('VP_' . date('Ymd-His'));

        $titulo = trim((string)($_POST['titulo'] ?? ''));
        if ($titulo === '') {
            $titulo = 'Valoracion de propuesta ' . date('Y-m-d H:i');
        }

        $payload = $this->jsonPostArray('payload_json');
        $resultado = $this->jsonPostArray('resultado_json');
        $operacionContextoId = (int)numero_seguro($_POST['operacion_id'] ?? ($payload['operacion_id'] ?? 0));

        if ($payload === []) {
            establecer_flash('error', 'No se recibieron datos para guardar.');
            $this->redirect('valoracion-propuestas', ['analisis_clave' => $clave]);
            return;
        }

        $clienteModelo = new ClientePropuesta();
        $clienteId = $clienteModelo->guardarCliente($usuarioId, [
            'id' => (int)numero_seguro($_POST['vp_cliente_id'] ?? 0),
            'nombre' => $_POST['vp_cliente_nombre'] ?? 'Cliente de Prueba',
            'razon_social' => $_POST['vp_cliente_razon_social'] ?? '',
            'correo' => $_POST['vp_cliente_correo'] ?? '',
            'celular' => $_POST['vp_cliente_celular'] ?? '',
            'whatsapp' => $_POST['vp_cliente_whatsapp'] ?? '',
            'identificacion' => $_POST['vp_cliente_identificacion'] ?? '',
            'tipo_cliente' => $_POST['vp_cliente_tipo'] ?? 'prospecto',
            'estado' => $_POST['vp_cliente_estado'] ?? 'activo',
            'observaciones' => $_POST['vp_cliente_observaciones'] ?? '',
        ]);
        $requerimientoId = $clienteModelo->guardarRequerimiento($usuarioId, $clienteId, [
            'id' => (int)numero_seguro($_POST['vp_requerimiento_id'] ?? 0),
            'titulo' => $_POST['vp_req_titulo'] ?? 'Cliente interesado en Casa en Arriendo',
            'tipo_operacion' => $_POST['vp_req_tipo_operacion'] ?? '',
            'tipo_inmueble' => $_POST['vp_req_tipo_inmueble'] ?? '',
            'uso_propuesto' => $_POST['vp_req_uso_propuesto'] ?? '',
            'destinacion' => $_POST['vp_req_destinacion'] ?? '',
            'finalidad' => $_POST['vp_req_finalidad'] ?? '',
            'presupuesto_mensual' => $_POST['vp_req_presupuesto_mensual'] ?? 0,
            'presupuesto_ampliable' => (string)($_POST['vp_req_presupuesto_ampliable'] ?? '0') === '1' ? 1 : 0,
            'zonas_interes' => $_POST['vp_req_zonas_interes'] ?? '',
            'medio_contacto' => $_POST['vp_req_medio_contacto'] ?? '',
            'inmueble_relacionado' => $_POST['vp_req_inmueble_relacionado'] ?? '',
            'ticket_origen' => $_POST['vp_req_ticket_origen'] ?? '',
            'estado' => $_POST['vp_req_estado'] ?? 'nuevo',
            'mensaje_original' => $_POST['vp_req_mensaje_original'] ?? '',
            'observaciones' => $_POST['vp_req_observaciones'] ?? '',
        ]);

        $payload['cliente_id'] = $clienteId;
        $payload['requerimiento_id'] = $requerimientoId;
        $resultado['cliente_id'] = $clienteId;
        $resultado['requerimiento_id'] = $requerimientoId;
        if ($operacionContextoId > 0) {
            $payload['operacion_id'] = $operacionContextoId;
            $resultado['operacion_id'] = $operacionContextoId;
        }

        (new ValoracionPropuesta())->guardar(
            $usuarioId,
            $clave,
            $titulo,
            $payload,
            $resultado,
            'Modelo_generico_valoracion_propuestas_InversKC',
            $clienteId,
            $requerimientoId
        );

        establecer_flash('exito', 'Cliente, requerimiento y valoracion guardados correctamente en base de datos.');
        $redirectParams = [
            'analisis_clave' => $clave,
            'cliente_id' => $clienteId,
            'requerimiento_id' => $requerimientoId,
        ];
        if ($operacionContextoId > 0) {
            $redirectParams['operacion_id'] = $operacionContextoId;
        }
        $this->redirect('valoracion-propuestas', $redirectParams);
    }

    public function autosave(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson(['ok' => false, 'message' => 'Solicitud no valida.'], 400);
            return;
        }

        $usuario = usuario_actual();
        $usuarioId = (int)($usuario['id'] ?? 0);
        if ($usuarioId <= 0) {
            $this->responderJson(['ok' => false, 'message' => 'Sesion no valida.'], 401);
            return;
        }
        if ((string)($_POST['__test_force_fail'] ?? '') === '1') {
            $this->responderJson(['ok' => false, 'message' => 'Fallo simulado de autosave.'], 500);
            return;
        }

        $clave = $this->normalizarClave((string)($_POST['analisis_clave'] ?? ''));
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        if ($titulo === '') {
            $titulo = 'Valoracion de propuesta ' . date('Y-m-d H:i');
        }

        $clienteId = null;
        $requerimientoId = null;
        try {
            $clienteModelo = new ClientePropuesta();
            $clienteId = $clienteModelo->guardarCliente($usuarioId, [
                'id' => (int)numero_seguro($_POST['vp_cliente_id'] ?? 0),
                'nombre' => $_POST['vp_cliente_nombre'] ?? 'Cliente de Prueba',
                'razon_social' => $_POST['vp_cliente_razon_social'] ?? '',
                'correo' => $_POST['vp_cliente_correo'] ?? '',
                'celular' => $_POST['vp_cliente_celular'] ?? '',
                'whatsapp' => $_POST['vp_cliente_whatsapp'] ?? '',
                'identificacion' => $_POST['vp_cliente_identificacion'] ?? '',
                'tipo_cliente' => $_POST['vp_cliente_tipo'] ?? 'prospecto',
                'estado' => $_POST['vp_cliente_estado'] ?? 'activo',
                'observaciones' => $_POST['vp_cliente_observaciones'] ?? '',
            ]);
            $requerimientoId = $clienteModelo->guardarRequerimiento($usuarioId, $clienteId, [
                'id' => (int)numero_seguro($_POST['vp_requerimiento_id'] ?? 0),
                'titulo' => $_POST['vp_req_titulo'] ?? 'Cliente interesado en Casa en Arriendo',
                'tipo_operacion' => $_POST['vp_req_tipo_operacion'] ?? '',
                'tipo_inmueble' => $_POST['vp_req_tipo_inmueble'] ?? '',
                'uso_propuesto' => $_POST['vp_req_uso_propuesto'] ?? '',
                'destinacion' => $_POST['vp_req_destinacion'] ?? '',
                'finalidad' => $_POST['vp_req_finalidad'] ?? '',
                'presupuesto_mensual' => $_POST['vp_req_presupuesto_mensual'] ?? 0,
                'presupuesto_ampliable' => (string)($_POST['vp_req_presupuesto_ampliable'] ?? '0') === '1' ? 1 : 0,
                'zonas_interes' => $_POST['vp_req_zonas_interes'] ?? '',
                'medio_contacto' => $_POST['vp_req_medio_contacto'] ?? '',
                'inmueble_relacionado' => $_POST['vp_req_inmueble_relacionado'] ?? '',
                'ticket_origen' => $_POST['vp_req_ticket_origen'] ?? '',
                'estado' => $_POST['vp_req_estado'] ?? 'nuevo',
                'mensaje_original' => $_POST['vp_req_mensaje_original'] ?? '',
                'observaciones' => $_POST['vp_req_observaciones'] ?? '',
            ]);

            $payload = $this->jsonPostArray('payload_json');
            $resultado = $this->jsonPostArray('resultado_json');
            $operacionContextoId = (int)numero_seguro($_POST['operacion_id'] ?? ($payload['operacion_id'] ?? 0));
            $payload['cliente_id'] = $clienteId;
            $payload['requerimiento_id'] = $requerimientoId;
            $resultado['cliente_id'] = $clienteId;
            $resultado['requerimiento_id'] = $requerimientoId;
            if ($operacionContextoId > 0) {
                $payload['operacion_id'] = $operacionContextoId;
                $resultado['operacion_id'] = $operacionContextoId;
            }

            $respuesta = (new ValoracionPropuesta())->autosave(
                $usuarioId,
                $clave,
                $titulo,
                $payload,
                $resultado,
                isset($_POST['revision']) && $_POST['revision'] !== '' ? (int)numero_seguro($_POST['revision']) : null,
                $this->normalizarBloque((string)($_POST['bloque'] ?? 'formulario')),
                $clienteId,
                $requerimientoId
            );
            $respuesta['cliente_id'] = $clienteId;
            $respuesta['requerimiento_id'] = $requerimientoId;

            $this->responderJson($respuesta, !empty($respuesta['conflict']) ? 409 : 200);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'message' => 'No fue posible guardar automaticamente el borrador.',
                'detail' => $error->getMessage(),
            ], 500);
        }
    }

    public function masterCatalog(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson(['ok' => false, 'message' => 'Solicitud no valida.'], 400);
            return;
        }

        $usuario = usuario_actual();
        $usuarioId = (int)($usuario['id'] ?? 0);
        if ($usuarioId <= 0) {
            $this->responderJson(['ok' => false, 'message' => 'Sesion no valida.'], 401);
            return;
        }

        try {
            $db = \App\Infrastructure\Database::getInstance();
            $this->ensureMasterCatalog($db);
            $payload = $this->jsonPostArray('payload_json');
            $analysisId = $this->syncShadowAnalysisFromPayload(
                $db,
                $usuarioId,
                $this->normalizarClave((string)($_POST['analisis_clave'] ?? ($_GET['analisis_clave'] ?? ''))),
                trim((string)($_POST['titulo'] ?? ($_GET['titulo'] ?? 'Valoracion sombra'))),
                $payload,
                (string)($_POST['escenario_info_codigo'] ?? 'INFO_ACTUAL'),
                (string)($_POST['escenario_contrato_codigo'] ?? 'S02')
            );
            $graph = (new \App\ValoracionPropuestas\Repository\AnalysisRepository($db))->loadAnalysisGraph($analysisId);

            $this->responderJson([
                'ok' => true,
                'model_version' => \App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder::MODEL_CODE,
                'information_scenarios' => array_map(static fn(array $row): array => [
                    'code' => (string)$row['codigo'],
                    'name' => (string)$row['nombre'],
                ], $graph['information_scenarios']),
                'contract_scenarios' => array_map(static fn(array $row): array => [
                    'code' => (string)$row['codigo'],
                    'name' => trim((string)($row['estructura_codigo'] ?? '') . ' - ' . (string)($row['desenlace_codigo'] ?? '')),
                    'structure' => $row['estructura_codigo'],
                    'outcome' => $row['desenlace_codigo'],
                ], $graph['contract_scenarios']),
                'factors' => $this->factorCatalogPreview($db),
                'academy' => $this->academyPreview($db),
            ]);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'message' => 'No fue posible cargar catalogos del motor maestro.',
                'detail' => $error->getMessage(),
            ], 500);
        }
    }

    public function masterPreview(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson(['ok' => false, 'message' => 'Solicitud no valida.'], 400);
            return;
        }

        $usuario = usuario_actual();
        $usuarioId = (int)($usuario['id'] ?? 0);
        if ($usuarioId <= 0) {
            $this->responderJson(['ok' => false, 'message' => 'Sesion no valida.'], 401);
            return;
        }

        try {
            $db = \App\Infrastructure\Database::getInstance();
            $this->ensureMasterCatalog($db);
            $payload = $this->jsonPostArray('payload_json');
            $analysisId = $this->syncShadowAnalysisFromPayload(
                $db,
                $usuarioId,
                $this->normalizarClave((string)($_POST['analisis_clave'] ?? '')),
                trim((string)($_POST['titulo'] ?? 'Valoracion sombra')),
                $payload,
                (string)($_POST['escenario_info_codigo'] ?? 'INFO_ACTUAL'),
                (string)($_POST['escenario_contrato_codigo'] ?? 'S02')
            );

            $repository = new \App\ValoracionPropuestas\Repository\AnalysisRepository($db);
            $service = new \App\ValoracionPropuestas\Application\FinancialAnalysisCalculationService(
                $repository,
                new \App\ValoracionPropuestas\Application\FinancialAnalysisAssembler($repository),
                new \App\ValoracionPropuestas\Application\IntegrityService(),
                new \App\ValoracionPropuestas\Service\CashFlowMasterEngine()
            );
            $snapshot = $service->preview(
                $analysisId,
                (string)($_POST['escenario_info_codigo'] ?? 'INFO_ACTUAL'),
                (string)($_POST['escenario_contrato_codigo'] ?? 'S02')
            );

            $this->responderJson([
                'ok' => true,
                'analysis_id' => $analysisId,
                'snapshot_saved' => false,
                'engine_version' => $snapshot->engineVersion,
                'model_version_code' => $snapshot->modelVersionCode,
                'information_scenario_code' => $snapshot->informationScenarioCode,
                'contract_scenario_code' => $snapshot->contractScenarioCode,
                'calculated_at' => $snapshot->calculatedAt,
                'monthly_flow_count' => count($snapshot->monthlyFlow),
                'metrics' => $snapshot->metrics,
                'integrity' => $snapshot->integrity,
            ]);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'message' => 'No fue posible calcular la vista sombra del Motor Maestro.',
                'detail' => $error->getMessage(),
            ], 500);
        }
    }

    public function academiaConcepto(): void
    {
        $usuario = usuario_actual();
        if ((int)($usuario['id'] ?? 0) <= 0) {
            $this->responderJson(['ok' => false, 'message' => 'Sesion no valida.'], 401);
            return;
        }

        try {
            $db = \App\Infrastructure\Database::getInstance();
            $this->ensureMasterCatalog($db);
            $codigo = trim((string)($_GET['codigo'] ?? $_POST['codigo'] ?? ''));
            if ($codigo === '') {
                $this->responderJson(['ok' => false, 'message' => 'Codigo de Academia requerido.'], 400);
                return;
            }

            $stmt = $db->prepare(
                'SELECT a.codigo, a.titulo, a.categoria, a.contenido_md
                 FROM vp_academia_conceptos a
                 INNER JOIN vp_modelo_versiones m ON m.id = a.modelo_version_id
                 WHERE m.codigo = :modelo AND a.codigo = :codigo AND a.activo = 1
                 LIMIT 1'
            );
            $stmt->execute([
                ':modelo' => \App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder::MODEL_CODE,
                ':codigo' => $codigo,
            ]);
            $row = $stmt->fetch();

            $this->responderJson([
                'ok' => is_array($row),
                'concept' => is_array($row) ? $row : null,
            ], is_array($row) ? 200 : 404);
        } catch (Throwable $error) {
            $this->responderJson([
                'ok' => false,
                'message' => 'No fue posible consultar Academia.',
                'detail' => $error->getMessage(),
            ], 500);
        }
    }

    private function jsonPostArray(string $campo): array
    {
        $raw = (string)($_POST[$campo] ?? '');
        if ($raw === '') {
            return [];
        }

        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private function responderJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function normalizarClave(string $clave): string
    {
        $clave = trim($clave);
        if ($clave === '') {
            $clave = 'VP_' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
        }

        return substr(preg_replace('/[^A-Za-z0-9_.-]/', '-', $clave) ?: ('VP_' . date('Ymd-His')), 0, 80);
    }

    private function normalizarBloque(string $bloque): string
    {
        $bloque = preg_replace('/[^A-Za-z0-9_.-]/', '-', trim($bloque)) ?: 'formulario';
        return substr($bloque, 0, 80);
    }

    private function ensureMasterCatalog(PDO $db): void
    {
        (new \App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder($db))->run();
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function syncShadowAnalysisFromPayload(PDO $db, int $usuarioId, string $legacyClave, string $titulo, array $payload, string $infoCode, string $contractCode): int
    {
        $catalog = new \App\ValoracionPropuestas\Repository\CatalogRepository($db);
        $analyses = new \App\ValoracionPropuestas\Repository\AnalysisRepository($db);
        $model = $catalog->findModelVersion(\App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder::MODEL_CODE);
        if ($model === null) {
            throw new RuntimeException('Catalogo maestro no disponible.');
        }

        $parameters = $this->legacyPayloadToEngineParameters($payload);
        $analysisKey = 'SHADOW_' . substr(hash('sha256', $usuarioId . '|' . $legacyClave), 0, 24);
        $analysis = new \App\ValoracionPropuestas\Domain\FinancialAnalysis(
            userId: $usuarioId,
            analysisKey: $analysisKey,
            name: $titulo !== '' ? $titulo : 'Valoracion sombra',
            modelVersion: new \App\ValoracionPropuestas\Domain\ModelVersionRef($model->code, $model->semanticVersion, $model->engineVersion, $model->status),
            currency: 'COP',
            startDate: date('Y-m-01'),
            valuationDate: date('Y-m-d'),
            horizonMonths: (int)$parameters['horizon_months'],
            activeInformationScenarioCode: $infoCode !== '' ? $infoCode : 'INFO_ACTUAL',
            activeContractScenarioCode: $contractCode !== '' ? $contractCode : 'S02',
            catalogSnapshot: $catalog->snapshotForModelVersion($model->code),
            parameters: $parameters,
        );

        $analysisId = $analyses->upsertAnalysis($analysis, $legacyClave);
        $sourceId = $analyses->upsertSource($analysisId, [
            'codigo' => 'BORRADOR_AUTOSAVE',
            'tipo' => 'borrador_ui',
            'titulo' => 'Borrador actual de valoracion-propuestas',
            'fecha_referencia' => date('Y-m-d'),
            'notas' => 'Entrada transitoria para preview sombra; no crea snapshot oficial.',
            'metadata' => ['legacy_analisis_clave' => $legacyClave],
        ]);

        $analyses->upsertInformationScenario($analysisId, [
            'code' => 'INFO_ACTUAL',
            'name' => 'Informacion actual',
            'order' => 1,
            'metadata' => ['source' => 'BORRADOR_AUTOSAVE'],
        ]);
        $analyses->upsertParameter($analysisId, [
            'namespace' => 'engine',
            'codigo' => 'engine_config',
            'tipo_valor' => 'json',
            'value' => $parameters,
            'metadata' => ['source' => 'valoracion-propuestas'],
        ], $sourceId);
        foreach ($this->legacyContractScenarios($payload, $parameters) as $scenario) {
            $analyses->upsertContractScenario($analysisId, $scenario);
        }
        $analyses->upsertFinancing($analysisId, ['codigo' => 'principal', 'active' => false]);
        $analyses->upsertTaxation($analysisId, ['codigo' => 'principal', 'active' => false, 'basis' => 'pre_tax']);
        $this->syncShadowFactors($db, $analyses, $analysisId, $payload);

        return $analysisId;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    private function legacyPayloadToEngineParameters(array $payload): array
    {
        $canon = $this->num($payload, 'canonReferencia', 17000000.0);
        $capRate = max(0.0001, $this->num($payload, 'capRate', 0.08));
        $valorManual = $this->num($payload, 'valorManual', 0.0);
        $valorCatastral = $this->num($payload, 'valorCatastral', 0.0);
        $propertyValue = $valorManual > 0 ? $valorManual : max($valorCatastral, ($canon * 12) / $capRate);
        $horizonMonths = max(1, (int)round($this->num($payload, 'plazoAnos', 15.0) * 12));
        $discountRate = $this->discountRateFromLegacyPayload($payload);
        $ipc = $this->num($payload, 'ipc', 0.04);
        $mesEjercicio = max(1, (int)round($this->num($payload, 'mesEjercicio', 60.0)));

        return [
            'horizon_months' => $horizonMonths,
            'property_value' => $propertyValue,
            'property_appreciation_annual' => $this->num($payload, 'apreciacion', 0.04),
            'discount_rate_annual' => $discountRate,
            'mirr_finance_rate_annual' => $discountRate,
            'mirr_reinvestment_rate_annual' => $discountRate,
            'canon_growth_annual' => $ipc,
            'collection_loss_rate' => $this->num($payload, 'perdidaRecaudo', 0.0),
            'sales_cost_rate' => $this->num($payload, 'costoVenta', 0.0),
            'owner_opex_annual' => ($canon * 12 * (
                $this->num($payload, 'factorMantenimientoCanon', 0.0)
                + $this->num($payload, 'factorSegurosCanon', 0.0)
                + $this->num($payload, 'factorAdministracionCanon', 0.0)
            )) + $this->num($payload, 'otrosGastosArriendoAnuales', 0.0),
            'capex_benchmark' => $this->num($payload, 'costoGravamenes', 0.0) + $this->num($payload, 'costoSaneamiento', 0.0),
            'residual_improvements_value' => $this->num($payload, 'valorResidualMejoras', 0.0),
            'deposit' => $this->num($payload, 'deposito', 15000000.0),
            'vacancy_months' => max(0, (int)round($this->num($payload, 'vacanciaMeses', 2.0))),
            'relet_rent' => $this->num($payload, 'canonRearrendamiento', $canon),
            'benchmark_contract_scenario_code' => 'S01',
            'benchmark_canon_route_code' => 'benchmark',
            'exercise_month' => $mesEjercicio,
            'indexers' => [
                'IPC' => ['annual_rate' => $ipc],
                'Valorizacion' => ['annual_rate' => $this->num($payload, 'apreciacion', 0.04)],
            ],
            'canon_routes' => [
                'benchmark' => [
                    'segments' => [
                        ['from_month' => 1, 'to_month' => $horizonMonths, 'amount' => $canon, 'growth_origin_month' => 1],
                    ],
                ],
                'propuesta' => [
                    'segments' => $this->legacyProposalCanonSegments($payload, $horizonMonths, $mesEjercicio, $ipc),
                ],
                'solver' => [
                    'segments' => [
                        ['from_month' => 1, 'to_month' => min(6, $horizonMonths), 'amount' => $this->num($payload, 'coM1_6', 2000000.0), 'growth_rate' => 0],
                        ['from_month' => 7, 'to_month' => min(24, $horizonMonths), 'amount' => $this->num($payload, 'coM7_24', 8000000.0), 'growth_rate' => 0],
                        ['from_month' => 25, 'to_month' => min($mesEjercicio, $horizonMonths), 'amount' => $this->num($payload, 'coA3_5', 19000000.0), 'growth_origin_month' => 25],
                        ['from_month' => $mesEjercicio + 1, 'to_month' => $horizonMonths, 'amount' => $this->num($payload, 'coA6_15', 24500000.0), 'growth_origin_month' => $mesEjercicio + 1],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $parameters
     * @return array<int,array<string,mixed>>
     */
    private function legacyContractScenarios(array $payload, array $parameters): array
    {
        $horizon = (int)$parameters['horizon_months'];
        $exercise = (int)$parameters['exercise_month'];
        $price = $this->num($payload, 'precioOpcion', 3300000000.0);
        $coPrice = $this->num($payload, 'coPrecio', $price);

        return [
            ['code' => 'S01', 'is_benchmark' => true, 'structure' => 'Benchmark', 'outcome' => 'Retiene', 'canon_route_code' => 'benchmark', 'event_month' => $horizon, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false],
            ['code' => 'S02', 'structure' => 'Propuesta original', 'outcome' => 'Compra', 'canon_route_code' => 'propuesta', 'event_month' => $exercise, 'purchase_price_method' => 'fixed', 'purchase_price_base' => $price, 'stop_rent_after_event' => true, 'relet_after_event' => false, 'purchase_credit_percent' => 0, 'purchase_credit_start_month' => 1, 'purchase_credit_end_month' => $exercise],
            ['code' => 'S03', 'structure' => 'Propuesta original', 'outcome' => 'No compra', 'canon_route_code' => 'propuesta', 'event_month' => $horizon, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false],
            ['code' => 'S04', 'structure' => 'Propuesta original', 'outcome' => 'Licencia negada', 'canon_route_code' => 'propuesta', 'event_month' => 6, 'purchase_price_method' => 'none', 'stop_rent_after_event' => true, 'relet_after_event' => true],
            ['code' => 'S05', 'structure' => 'Precio opcion indexado IPC', 'outcome' => 'Compra', 'canon_route_code' => 'propuesta', 'event_month' => $exercise, 'purchase_price_method' => 'indexed', 'purchase_price_base' => $price, 'purchase_indexer_code' => 'IPC', 'stop_rent_after_event' => true, 'relet_after_event' => false],
            ['code' => 'S14', 'structure' => 'Contraoferta Solver', 'outcome' => 'Compra', 'canon_route_code' => 'solver', 'event_month' => $exercise, 'purchase_price_method' => 'fixed', 'purchase_price_base' => $coPrice, 'stop_rent_after_event' => true, 'relet_after_event' => false, 'contractual_payments' => [['month' => 0, 'amount' => $this->num($payload, 'primaHoy', 0.0)]]],
            ['code' => 'S15', 'structure' => 'Contraoferta Solver', 'outcome' => 'No compra', 'canon_route_code' => 'solver', 'event_month' => $horizon, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false, 'contractual_payments' => [['month' => $exercise, 'amount' => $this->num($payload, 'trueUp', 0.0)]]],
            ['code' => 'S16', 'structure' => 'Contraoferta Solver', 'outcome' => 'Licencia negada', 'canon_route_code' => 'solver', 'event_month' => 6, 'purchase_price_method' => 'none', 'stop_rent_after_event' => true, 'relet_after_event' => true, 'contractual_payments' => [['month' => 6, 'amount' => $this->num($payload, 'garantiaLicencia', 0.0)]]],
        ];
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<int,array<string,mixed>>
     */
    private function legacyProposalCanonSegments(array $payload, int $horizonMonths, int $exerciseMonth, float $ipc): array
    {
        $rawSeries = $payload['cliente_canon_series'] ?? $payload['clienteCanonSerie'] ?? null;
        if (is_string($payload['clienteCanonSerieJson'] ?? null)) {
            $decoded = json_decode((string)$payload['clienteCanonSerieJson'], true);
            if (is_array($decoded)) {
                $rawSeries = $decoded;
            }
        }

        $segments = [];
        if (is_array($rawSeries)) {
            foreach ($rawSeries as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $from = max(1, (int)round((float)($item['desde_mes'] ?? $item['from_month'] ?? 1)));
                $to = min($horizonMonths, max($from, (int)round((float)($item['hasta_mes'] ?? $item['to_month'] ?? $from))));
                $amount = (float)($item['canon'] ?? $item['amount'] ?? 0);
                if ($amount <= 0 || $from > $horizonMonths) {
                    continue;
                }

                $indexer = strtolower((string)($item['indexador'] ?? $item['indexer_code'] ?? 'ninguno'));
                $growthRate = (float)($item['crecimiento_anual'] ?? $item['growth_rate'] ?? 0);
                if ($indexer === 'ipc' && $growthRate <= 0) {
                    $growthRate = $ipc;
                }

                $segment = [
                    'from_month' => $from,
                    'to_month' => $to,
                    'amount' => $amount,
                    'growth_rate' => max(0.0, $growthRate),
                    'growth_origin_month' => $from,
                    'source' => 'cliente_canon_series',
                ];
                if ($indexer !== '' && $indexer !== 'ninguno') {
                    $segment['indexer_code'] = strtoupper($indexer);
                }
                $segments[] = $segment;
            }
        }

        if ($segments !== []) {
            usort($segments, static fn(array $a, array $b): int => ($a['from_month'] <=> $b['from_month']));
            return $segments;
        }

        return [
            ['from_month' => 1, 'to_month' => min(6, $horizonMonths), 'amount' => $this->num($payload, 'clienteM1_6', 2000000.0), 'growth_rate' => 0],
            ['from_month' => 7, 'to_month' => min(24, $horizonMonths), 'amount' => $this->num($payload, 'clienteM7_24', 5000000.0), 'growth_rate' => 0],
            ['from_month' => 25, 'to_month' => min($exerciseMonth, $horizonMonths), 'amount' => $this->num($payload, 'clienteA3_5', 17000000.0), 'growth_origin_month' => 25],
            ['from_month' => $exerciseMonth + 1, 'to_month' => $horizonMonths, 'amount' => $this->num($payload, 'clienteA6_15', 20000000.0), 'growth_origin_month' => $exerciseMonth + 1],
        ];
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function syncShadowFactors(PDO $db, \App\ValoracionPropuestas\Repository\AnalysisRepository $analyses, int $analysisId, array $payload): void
    {
        $delete = $db->prepare(
            'DELETE FROM vp_analisis_factores
             WHERE analisis_id = :analysis_id
               AND factor_instancia_codigo LIKE "UI\\_%"'
        );
        $delete->execute([':analysis_id' => $analysisId]);

        $overrides = $payload['master_factor_overrides'] ?? [];
        if (!is_array($overrides)) {
            return;
        }

        $definitionStmt = $db->prepare(
            'SELECT f.*
             FROM vp_definiciones_factor f
             INNER JOIN vp_modelo_versiones m ON m.id = f.modelo_version_id
             WHERE m.codigo = :modelo AND f.codigo = :codigo AND f.activo = 1
             LIMIT 1'
        );

        foreach ($overrides as $code => $override) {
            if (!is_array($override) || ($override['active'] ?? false) !== true) {
                continue;
            }
            $definitionStmt->execute([
                ':modelo' => \App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder::MODEL_CODE,
                ':codigo' => (string)$code,
            ]);
            $definition = $definitionStmt->fetch();
            if (!is_array($definition)) {
                continue;
            }

            $value = is_numeric($override['value'] ?? null) ? (float)$override['value'] : 0.0;
            if ($value == 0.0) {
                continue;
            }

            $sourceCode = null;
            $sourceId = null;
            $sourceText = trim((string)($override['source'] ?? ''));
            if ($sourceText !== '') {
                $sourceCode = 'UI_FACTOR_' . preg_replace('/[^A-Za-z0-9_]/', '_', (string)$code);
                $sourceId = $analyses->upsertSource($analysisId, [
                    'codigo' => $sourceCode,
                    'tipo' => 'fuente_factor_ui',
                    'titulo' => $sourceText,
                    'fecha_referencia' => date('Y-m-d'),
                    'notas' => 'Fuente digitada en panel sombra de factores.',
                    'metadata' => ['factor_codigo' => (string)$code],
                ]);
            }

            $method = (string)($definition['metodo_calculo_codigo'] ?? 'valor_fijo');
            $isPercentage = in_array(strtolower($method), ['porcentaje_base', 'percentage_of_base'], true);
            $factor = new \App\ValoracionPropuestas\Domain\ActivatedFactor(
                definitionCode: (string)$definition['codigo'],
                instanceCode: 'UI_' . (string)$definition['codigo'],
                name: (string)$definition['nombre'],
                flowRoute: (string)$definition['ruta_flujo'],
                sign: (int)$definition['signo_default'] < 0 ? -1 : 1,
                amount: new \App\ValoracionPropuestas\Domain\FactorAmountRule(
                    fixedAmount: $isPercentage ? null : $value,
                    percentage: $isPercentage ? $value : null,
                    baseCode: $isPercentage ? ($definition['base_calculo_codigo'] !== null ? (string)$definition['base_calculo_codigo'] : 'canon_anual') : null,
                    calculationMethodCode: $method !== '' ? $method : 'valor_fijo',
                ),
                timing: new \App\ValoracionPropuestas\Domain\FactorTimingRule(
                    timingMode: (string)($definition['modo_tiempo_default'] ?? 'mes_proyecto'),
                    startMonth: max(0, (int)($override['start_month'] ?? 1)),
                    endMonth: null,
                    frequencyMonths: max(1, (int)($override['frequency_months'] ?? ($definition['frecuencia_meses_default'] ?? 1))),
                ),
                informationScenarioCode: null,
                contractScenarioCode: null,
                sourceCode: $sourceCode,
                indexerCode: $definition['indexador_codigo'] !== null ? (string)$definition['indexador_codigo'] : null,
                active: true,
                notes: 'Factor activado temporalmente en modo sombra.',
                trace: ['bucket' => 'additional_factors', 'source' => 'valoracion-propuestas-ui'],
                effectiveSnapshot: [
                    'catalog_definition_code' => (string)$definition['codigo'],
                    'ui_override' => $override,
                ],
            );
            $analyses->upsertActivatedFactor($analysisId, $factor, $sourceId);
        }
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function discountRateFromLegacyPayload(array $payload): float
    {
        $debtWeight = min(1.0, max(0.0, $this->num($payload, 'deudaPct', 0.4)));
        $debtCost = $this->num($payload, 'costoDeuda', 0.18);
        $tax = min(1.0, max(0.0, $this->num($payload, 'impuestoRenta', 0.35)));
        $taxShield = min(1.0, max(0.0, $this->num($payload, 'escudoFiscalDeuda', 0.0)));
        $equityCost = $this->num($payload, 'costoPatrimonio', 0.16);
        $wacc = ($debtWeight * $debtCost * (1 - ($tax * $taxShield))) + ((1 - $debtWeight) * $equityCost);

        return max(
            $this->num($payload, 'tasaPolitica', 0.12),
            $wacc + $this->num($payload, 'primaRiesgo', 0.02) + $this->num($payload, 'primaIliquidez', 0.01)
        );
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function num(array $payload, string $key, float $default): float
    {
        if (!array_key_exists($key, $payload)) {
            return $default;
        }
        $value = $payload[$key];
        if (is_numeric($value)) {
            return (float)$value;
        }
        if (is_string($value)) {
            return (float)numero_seguro($value);
        }

        return $default;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function factorCatalogPreview(PDO $db): array
    {
        $stmt = $db->prepare(
            'SELECT f.codigo, f.nombre, f.ruta_flujo, f.signo_default, f.metodo_calculo_codigo,
                    f.base_calculo_codigo, f.modo_tiempo_default, f.frecuencia_meses_default,
                    f.indexador_codigo, f.academia_codigo, a.titulo AS academia_titulo
             FROM vp_definiciones_factor f
             INNER JOIN vp_modelo_versiones m ON m.id = f.modelo_version_id
             LEFT JOIN vp_academia_conceptos a ON a.modelo_version_id = f.modelo_version_id AND a.codigo = f.academia_codigo
             WHERE m.codigo = :modelo AND f.activo = 1
             ORDER BY f.codigo
             LIMIT 18'
        );
        $stmt->execute([':modelo' => \App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder::MODEL_CODE]);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function academyPreview(PDO $db): array
    {
        $stmt = $db->prepare(
            'SELECT a.codigo, a.titulo, a.categoria, a.contenido_md
             FROM vp_academia_conceptos a
             INNER JOIN vp_modelo_versiones m ON m.id = a.modelo_version_id
             WHERE m.codigo = :modelo AND a.activo = 1
             ORDER BY CASE a.codigo
                WHEN "ACA003" THEN 1
                WHEN "ACA006" THEN 2
                WHEN "ACA_F049" THEN 3
                WHEN "ACA030" THEN 4
                ELSE 20
             END, CASE WHEN a.categoria = "factor" THEN 1 ELSE 0 END, a.codigo
             LIMIT 12'
        );
        $stmt->execute([':modelo' => \App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder::MODEL_CODE]);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }
}
