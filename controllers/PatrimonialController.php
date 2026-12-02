<?php
declare(strict_types=1);

class PatrimonialController extends BaseController
{
    private Patrimonial $patrimonialModel;
    private Configuracion $configModel;
    private CreditoPrivado $creditoModel;
    private Inmueble $inmuebleModel;
    private PatrimonialMaestro $patrimonialMaestroModel;
    private PatrimonialResidual $patrimonialResidualModel;

    public function __construct()
    {
        $this->patrimonialModel = new Patrimonial();
        $this->configModel = new Configuracion();
        $this->creditoModel = new CreditoPrivado();
        $this->inmuebleModel = new Inmueble();
        $this->patrimonialMaestroModel = new PatrimonialMaestro();
        $this->patrimonialResidualModel = new PatrimonialResidual();
    }

    public function residualExperto(): void
    {
        requerir_autenticacion();

        $proyectoId = max(0, (int)numero_seguro($_GET['proyecto_id'] ?? 0));
        $residualId = max(0, (int)numero_seguro($_GET['residual_id'] ?? 0));

        $this->render('patrimonial/residual_experto', [
            'tituloPagina' => 'Metodo Residual',
            'titulo' => 'Metodo Residual',
            'modulo' => 'Gestion Valuatoria',
            'rutaActiva' => 'patrimonial-residual-experto',
            'breadcrumb' => ['Gestion Valuatoria', 'Metodo Residual'],
            'proyectosResidual' => $this->patrimonialResidualModel->listarProyectosDisponibles(),
            'residualesPatrimonial' => $this->patrimonialResidualModel->listarValoraciones(),
            'proyectoResidualDetalle' => $proyectoId > 0 ? $this->patrimonialResidualModel->obtenerProyectoFuente($proyectoId) : null,
            'residualPatrimonialDetalle' => $residualId > 0 ? $this->patrimonialResidualModel->obtenerValoracionCompleta($residualId) : null,
            'proyectoResidualSeleccionadoId' => $proyectoId,
            'residualPatrimonialSeleccionadoId' => $residualId,
        ]);
    }

    public function crearResidualExperto(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('patrimonial-residual-experto')) {
            return;
        }

        $proyectoId = max(0, (int)numero_seguro($_POST['proyecto_id'] ?? 0));
        try {
            $residualId = $this->patrimonialResidualModel->crearValoracionDesdeProyecto($_POST);
            establecer_flash('exito', 'Residual experto generado correctamente.');
            $this->redirect('patrimonial-residual-experto', [
                'proyecto_id' => $proyectoId,
                'residual_id' => $residualId,
            ]);
        } catch (Throwable $error) {
            establecer_flash('error', 'No fue posible generar el residual experto: ' . $error->getMessage());
            $this->redirect('patrimonial-residual-experto', [
                'proyecto_id' => $proyectoId,
            ]);
        }
    }

    public function index(): void
    {
        requerir_autenticacion();

        $evaluacionId = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        $seccionActiva = $this->normalizarSeccionPatrimonial((string)($_GET['seccion_patrimonial'] ?? 'operacion'));
        $evaluaciones = $this->patrimonialModel->listarEvaluaciones(200);
        $config = $this->patrimonialModel->obtenerConfiguracion();
        $cfgGlobal = $this->configModel->obtenerTodo();
        $forzarSyncIpc = ((string)($_GET['ipc_sync_forzar'] ?? '') === '1');
        $ipcSync = $this->sincronizarIpcPatrimonialMensual($cfgGlobal, $forzarSyncIpc);
        $ipcHistoricoDefecto = is_array($ipcSync['serie'] ?? null) ? (array)$ipcSync['serie'] : $this->ipcHistoricoDefecto();
        if (isset($ipcSync['ultimo_valor']) && is_numeric($ipcSync['ultimo_valor'])) {
            $cfgGlobal['patrimonial_inflacion'] = number_format((float)$ipcSync['ultimo_valor'], 4, '.', '');
        }
        $reglas = $this->parsearReglas((string)($config['reglas'] ?? ''));
        $borrador = $this->obtenerBorradorPatrimonial();
        $clientesContextoBase = $this->creditoModel->obtenerClientes();
        $inmueblesContextoBase = $this->inmuebleModel->listarParaContextoPatrimonial(500);
        $clientesMaestro = $this->patrimonialMaestroModel->listarClientes(1000);
        $inmueblesMaestro = $this->patrimonialMaestroModel->listarInmuebles(1000);
        $resumenMaestro = $this->patrimonialMaestroModel->obtenerResumen();
        $usarMaestroClientes = $clientesMaestro !== [];
        $usarMaestroInmuebles = $inmueblesMaestro !== [];

        $clientesContexto = $usarMaestroClientes
            ? array_map(static function (array $row): array {
                return [
                    'id' => (int)($row['id'] ?? 0),
                    'nombre_completo' => (string)($row['nombre'] ?? ''),
                    'identificacion' => (string)($row['identificacion'] ?? ''),
                    'telefono' => (string)($row['telefono'] ?? ''),
                    'correo' => (string)($row['correo'] ?? ''),
                    'tipo_cliente' => (string)($row['tipo_cliente'] ?? 'propietario'),
                    'codigo_cliente' => (string)($row['codigo_cliente'] ?? ''),
                    'updated_at' => (string)($row['updated_at'] ?? ''),
                ];
            }, $clientesMaestro)
            : $clientesContextoBase;

        $inmueblesContexto = $usarMaestroInmuebles
            ? array_map(static function (array $row): array {
                return [
                    'id' => (int)($row['id'] ?? 0),
                    'nombre' => (string)($row['nombre'] ?? ''),
                    'codigo_inmueble' => (string)($row['codigo_inmueble'] ?? ''),
                    'valor_comercial' => (float)($row['valor_comercial'] ?? 0),
                    'valor_fiscal' => (float)($row['valor_catastral'] ?? 0),
                    'tipo_uso' => (string)($row['uso'] ?? ''),
                    'estado' => (string)($row['estado_ocupacional'] ?? 'activo'),
                    'categoria' => (string)($row['categoria'] ?? ''),
                    'tipo_activo' => (string)($row['tipo_activo'] ?? 'Inmueble'),
                    'barrio' => (string)($row['barrio'] ?? ''),
                    'ciudad' => (string)($row['ciudad'] ?? ''),
                    'direccion' => (string)($row['direccion'] ?? ''),
                    'area_m2' => (float)($row['area_m2'] ?? 0),
                    'canon_mensual' => (float)($row['canon_mensual'] ?? 0),
                    'otros_ingresos_anuales' => (float)($row['otros_ingresos_anuales'] ?? 0),
                    'gastos_anuales' => (float)($row['gastos_anuales'] ?? 0),
                    'vacancia_pct' => (float)($row['vacancia_pct'] ?? 0),
                    'rentabilidad_bruta_pct' => (float)($row['rentabilidad_bruta_pct'] ?? 0),
                    'rentabilidad_neta_pct' => (float)($row['rentabilidad_neta_pct'] ?? 0),
                    'ingresos_anuales_efectivos' => (float)($row['ingresos_anuales_efectivos'] ?? 0),
                    'propietario_nombre' => (string)($row['propietario_nombre'] ?? ''),
                    'propietario_identificacion' => (string)($row['propietario_identificacion_ref'] ?? ($row['cliente_identificacion'] ?? '')),
                    'fuente' => (string)($row['fuente'] ?? ''),
                    'updated_at' => (string)($row['updated_at'] ?? ''),
                ];
            }, $inmueblesMaestro)
            : $inmueblesContextoBase;

        $origenContexto = ($usarMaestroClientes || $usarMaestroInmuebles) ? 'maestro' : 'sistema';
        $flujo = $this->construirFlujoPatrimonial($borrador);
        $catalogoGastosOperativos = $this->parsearCatalogoGastosOperativos(
            (string)($cfgGlobal['patrimonial_catalogo_gastos_operativos'] ?? ''),
            $this->catalogoGastosOperativosDefecto()
        );
        $catalogoGastosOperativos = $this->anexarRubrosBaseGastos($catalogoGastosOperativos);
        $catalogoPlantillasGasto = $this->parsearCatalogoPlantillaGasto(
            (string)($cfgGlobal['patrimonial_catalogo_plantillas_gasto'] ?? ''),
            $this->catalogoPlantillasGastoDefecto()
        );
        $catalogoPlantillasGastoDetalle = $this->parsearCatalogoPlantillaGastoDetalle(
            (string)($cfgGlobal['patrimonial_catalogo_plantillas_gasto_detalle'] ?? ''),
            $this->catalogoPlantillasGastoDetalleDefecto()
        );
        $catalogoPlantillasGastoDetalle = $this->anexarRubrosBasePlantillasDetalle(
            $catalogoPlantillasGastoDetalle,
            $catalogoPlantillasGasto
        );
        $catalogos = [
            'tipos_activo' => $this->normalizarCatalogoTiposActivo(
                $this->parsearCatalogo((string)($config['catalogo_tipos_activo'] ?? ''))
            ),
            'categorias' => $this->parsearCatalogo((string)($config['catalogo_categorias'] ?? '')),
            'usos' => $this->parsearCatalogo((string)($config['catalogo_usos'] ?? '')),
            'ciudades' => $this->parsearCatalogo((string)($config['catalogo_ciudades'] ?? '')),
            'frecuencias' => $this->parsearCatalogo((string)($config['catalogo_frecuencias'] ?? '')),
            'objetivos_inversion' => $this->parsearCatalogoConAyuda(
                (string)($cfgGlobal['patrimonial_catalogo_objetivos_inversion'] ?? ''),
                $this->catalogoObjetivosInversionDefecto()
            ),
            'perfiles_riesgo' => $this->parsearCatalogoConAyuda(
                (string)($cfgGlobal['patrimonial_catalogo_perfiles_riesgo'] ?? ''),
                $this->catalogoPerfilesRiesgoDefecto()
            ),
            'prioridades_decision' => $this->parsearCatalogoConAyuda(
                (string)($cfgGlobal['patrimonial_catalogo_prioridades_decision'] ?? ''),
                $this->catalogoPrioridadesDecisionDefecto()
            ),
            'fuentes_valor_comercial' => $this->parsearCatalogoConAyuda(
                (string)($cfgGlobal['patrimonial_catalogo_fuentes_valor_comercial'] ?? ''),
                $this->catalogoFuentesValorComercialDefecto()
            ),
            'estados_ocupacionales' => $this->parsearCatalogoConAyuda(
                (string)($cfgGlobal['patrimonial_catalogo_estados_ocupacionales'] ?? ''),
                $this->catalogoEstadosOcupacionalesDefecto()
            ),
            'pertenencia_ph' => $this->parsearCatalogoConAyuda(
                (string)($cfgGlobal['patrimonial_catalogo_pertenencia_ph'] ?? ''),
                $this->catalogoPertenenciaPhDefecto()
            ),
            'gastos_operativos' => $catalogoGastosOperativos,
            'plantillas_gasto' => $catalogoPlantillasGasto,
            'plantillas_gasto_detalle' => $catalogoPlantillasGastoDetalle,
            'plantillas_gasto_mapa' => $this->construirMapaPlantillasGasto(
                $catalogoPlantillasGasto,
                $catalogoPlantillasGastoDetalle,
                $catalogoGastosOperativos
            ),
        ];
        $capitulos = $this->obtenerCapitulosAcademiaPatrimonial();
        $importancias = $this->obtenerImportanciasPatrimoniales();
        $paramGastos = [
            'admin_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_gasto_admin_pct'] ?? 8)),
            'predial_tasa_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_gasto_predial_tasa_pct'] ?? 1)),
            'seguros_tasa_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_gasto_seguros_tasa_pct'] ?? 0.35)),
            'mantenimiento_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_gasto_mantenimiento_pct'] ?? 1.2)),
            'capex_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_gasto_capex_pct'] ?? 0.8)),
            'otros_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_gasto_otros_pct'] ?? 1.5)),
            'escenario_base_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_escenario_egresos_base_pct'] ?? ($cfgGlobal['patrimonial_crecimiento_egresos'] ?? 4))),
            'escenario_conservador_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_escenario_egresos_conservador_pct'] ?? 6)),
            'escenario_estres_pct' => max(0.0, (float)numero_seguro($cfgGlobal['patrimonial_escenario_egresos_estres_pct'] ?? 8)),
            'tendencia_ingresos_pp_anual' => (float)numero_seguro($cfgGlobal['patrimonial_tendencia_ingresos_pp_anual'] ?? 0),
        ];

        $detalle = $evaluacionId > 0 ? $this->patrimonialModel->obtenerDetalle($evaluacionId) : null;
        $resultados = $evaluacionId > 0 ? $this->patrimonialModel->obtenerResultados($evaluacionId) : null;

        $resumen = $this->armarResumen($evaluaciones);

        $this->render('patrimonial/index', [
            'tituloPagina' => 'Gestion Patrimonial',
            'rutaActiva' => 'gestion-patrimonial',
            'evaluaciones' => $evaluaciones,
            'evaluacionDetalle' => $detalle,
            'resultadosDetalle' => $resultados,
            'resumenPatrimonial' => $resumen,
            'configPatrimonial' => $config,
            'reglasPatrimonial' => $reglas,
            'catalogosPatrimonial' => $catalogos,
            'capitulosPatrimonial' => $capitulos,
            'seccionPatrimonialActiva' => $seccionActiva,
            'borradorPatrimonial' => $borrador,
            'flujoPatrimonial' => $flujo,
            'importanciasPatrimonial' => $importancias,
            'paramGastosPatrimonial' => $paramGastos,
            'ipcHistoricoDefectoPatrimonial' => $ipcHistoricoDefecto,
            'ipcSyncPatrimonial' => $ipcSync,
            'clientesPatrimonialContexto' => $clientesContexto,
            'inmueblesPatrimonialContexto' => $inmueblesContexto,
            'origenContextoPatrimonial' => $origenContexto,
            'resumenMaestroPatrimonial' => $resumenMaestro,
            'usarMaestroClientesPatrimonial' => $usarMaestroClientes,
            'usarMaestroInmueblesPatrimonial' => $usarMaestroInmuebles,
            'syncInmueblesUltimaOkAtPatrimonial' => (string)($cfgGlobal['patrimonial_sync_inmuebles_ultima_ok_at'] ?? ''),
            'syncInmueblesUltimoResultadoPatrimonial' => (string)($cfgGlobal['patrimonial_sync_inmuebles_ultima_total'] ?? ''),
            'syncClientesUltimaOkAtPatrimonial' => (string)($cfgGlobal['patrimonial_sync_clientes_ultima_ok_at'] ?? ''),
            'syncClientesUltimoResultadoPatrimonial' => (string)($cfgGlobal['patrimonial_sync_clientes_ultima_total'] ?? ''),
            'syncClientesUltimoErrorPatrimonial' => (string)($cfgGlobal['patrimonial_sync_clientes_ultima_error'] ?? ''),
        ]);
    }

    public function guardar(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        try {
            $evaluacionId = $this->patrimonialModel->guardarEvaluacion($_POST);
            establecer_flash('exito', 'Evaluacion patrimonial creada y calculada correctamente.');
            $this->redirect('gestion-patrimonial', ['id' => $evaluacionId]);
        } catch (Throwable $error) {
            establecer_flash('error', $error->getMessage());
            $this->redirect('gestion-patrimonial');
        }
    }

    public function calcular(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        $evaluacionId = max(0, (int)numero_seguro($_POST['evaluacion_id'] ?? 0));
        if ($evaluacionId <= 0) {
            establecer_flash('error', 'Selecciona una evaluacion valida para recalcular.');
            $this->redirect('gestion-patrimonial');
        }

        try {
            $this->patrimonialModel->recalcularEvaluacion($evaluacionId);
            establecer_flash('exito', 'Calculo actualizado con parametros vigentes.');
            $this->redirect('gestion-patrimonial', ['id' => $evaluacionId]);
        } catch (Throwable $error) {
            establecer_flash('error', $error->getMessage());
            $this->redirect('gestion-patrimonial', ['id' => $evaluacionId]);
        }
    }

    public function guardarConfiguracion(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        establecer_flash('exito', 'La configuracion de Gestion Patrimonial se edita en Config patrimonial.');
        $this->redirect('config-patrimonial', ['seccion_config' => 'cfg-patrimonial']);
    }

    public function descargarPlantillaMaestroCsv(): void
    {
        requerir_autenticacion();

        $tipo = strtolower(trim((string)($_GET['tipo'] ?? 'inmuebles_arriendo_venta')));
        if (!in_array($tipo, ['clientes', 'inmuebles', 'inmuebles_arriendo_venta'], true)) {
            $tipo = 'inmuebles_arriendo_venta';
        }

        $nombreArchivo = $tipo === 'clientes'
            ? 'plantilla_maestro_clientes_patrimonial.csv'
            : 'plantilla_maestro_inmuebles_arriendo_venta_patrimonial.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "\xEF\xBB\xBF";

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }

        if ($tipo === 'clientes') {
            fputcsv($out, $this->patrimonialMaestroModel->plantillaClientesCabeceras(), ';');
            fputcsv($out, $this->patrimonialMaestroModel->plantillaClientesEjemplo(), ';');
        } else {
            fputcsv($out, $this->patrimonialMaestroModel->plantillaInmueblesCabeceras(), ';');
            fputcsv($out, $this->patrimonialMaestroModel->plantillaInmueblesEjemplo(), ';');
        }

        fclose($out);
        exit;
    }

    public function importarMaestroCsv(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        $seccionRetornoRaw = trim((string)($_POST['redirect_seccion'] ?? 'operacion'));
        $seccionRetorno = $this->normalizarSeccionPatrimonial($seccionRetornoRaw);
        if (!in_array($seccionRetorno, ['cap2', 'operacion'], true)) {
            $seccionRetorno = 'operacion';
        }

        $tipo = strtolower(trim((string)($_POST['tipo_maestro'] ?? 'inmuebles_arriendo_venta')));
        if (!in_array($tipo, ['clientes', 'inmuebles', 'inmuebles_arriendo_venta'], true)) {
            establecer_flash('error', 'Tipo de importacion invalido. Usa clientes o inmuebles arriendo/venta.');
            $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => $seccionRetorno]);
        }

        $archivo = $_FILES['archivo_excel'] ?? null;
        if (!is_array($archivo) || ((int)($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) {
            establecer_flash('error', 'Debes seleccionar un archivo CSV valido para importar.');
            $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => $seccionRetorno]);
        }

        $usuarioId = (int)($_SESSION['usuario']['id'] ?? 0);

        try {
            $esCargaClientes = $tipo === 'clientes';
            $resultado = $esCargaClientes
                ? $this->patrimonialMaestroModel->importarClientesDesdeCsv($archivo, $usuarioId)
                : $this->patrimonialMaestroModel->importarInmueblesDesdeCsv($archivo, $usuarioId);

            $etiquetaTipo = $esCargaClientes ? 'clientes' : 'inmuebles arriendo/venta';
            $mensaje = 'Importacion ' . $etiquetaTipo . ': '
                . (int)($resultado['ok'] ?? 0) . ' filas correctas de '
                . (int)($resultado['total'] ?? 0) . '.';
            if ((int)($resultado['error'] ?? 0) > 0) {
                $mensaje .= ' Con ' . (int)$resultado['error'] . ' filas con error.';
                $errores = array_slice((array)($resultado['errores'] ?? []), 0, 3);
                if ($errores !== []) {
                    establecer_flash('error', 'Detalle importacion: ' . implode(' | ', $errores));
                }
            }
            establecer_flash('exito', $mensaje);
        } catch (Throwable $e) {
            establecer_flash('error', 'No fue posible importar el archivo: ' . $e->getMessage());
        }

        $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => $seccionRetorno]);
    }

    public function sincronizarMaestroWeb(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        $seccionRetornoRaw = trim((string)($_POST['redirect_seccion'] ?? 'operacion'));
        $seccionRetorno = $this->normalizarSeccionPatrimonial($seccionRetornoRaw);
        if (!in_array($seccionRetorno, ['cap2', 'operacion'], true)) {
            $seccionRetorno = 'operacion';
        }

        $usuarioId = (int)($_SESSION['usuario']['id'] ?? 0);
        $cfgGlobal = $this->configModel->obtenerTodo();
        $syncTipo = strtolower(trim((string)($_POST['sync_tipo'] ?? 'inmuebles')));
        if (!in_array($syncTipo, ['inmuebles', 'clientes'], true)) {
            $syncTipo = 'inmuebles';
        }

        try {
            if ($syncTipo === 'clientes') {
                $endpointClientes = trim((string)($cfgGlobal['patrimonial_sync_clientes_url'] ?? ($cfgGlobal['patrimonial_sync_inmuebles_url'] ?? 'https://sucasainmobiliaria.com.co/wp-json/jet-cct/inmuebles')));
                $timeoutClientes = max(10, min(120, (int)numero_seguro($cfgGlobal['patrimonial_sync_clientes_timeout'] ?? ($cfgGlobal['patrimonial_sync_inmuebles_timeout'] ?? 45))));

                $resultado = $this->patrimonialMaestroModel->sincronizarClientesDesdeWeb($usuarioId, [
                    'endpoint' => $endpointClientes,
                    'timeout' => $timeoutClientes,
                ]);

                if ((int)($resultado['error'] ?? 0) > 0) {
                    $errores = array_slice((array)($resultado['errores'] ?? []), 0, 3);
                    if ($errores !== []) {
                        establecer_flash('error', 'Detalle sync clientes: ' . implode(' | ', $errores));
                    }
                }

                $resumenSync = 'Leidos ' . (int)($resultado['total_api'] ?? 0)
                    . ', Filtrados ' . (int)($resultado['total_filtrados'] ?? 0)
                    . ', Creados ' . (int)($resultado['creados'] ?? 0)
                    . ', Actualizados ' . (int)($resultado['actualizados'] ?? 0)
                    . ', Errores ' . (int)($resultado['error'] ?? 0) . '.';
                $this->configModel->guardarMultiples([
                    'patrimonial_sync_clientes_ultima_ok_at' => date('Y-m-d H:i:s'),
                    'patrimonial_sync_clientes_ultima_total' => $resumenSync,
                    'patrimonial_sync_clientes_ultima_error' => '',
                ], [
                    'patrimonial_sync_clientes_ultima_ok_at' => 'Gestion Patrimonial: fecha/hora de ultima sincronizacion de clientes web exitosa',
                    'patrimonial_sync_clientes_ultima_total' => 'Gestion Patrimonial: resumen de ultimo resultado de sincronizacion de clientes web',
                    'patrimonial_sync_clientes_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error en sincronizacion de clientes web',
                ]);

                $mensaje = 'Sync web de clientes completada. '
                    . 'Leidos: ' . (int)($resultado['total_api'] ?? 0)
                    . ' | Filtrados: ' . (int)($resultado['total_filtrados'] ?? 0)
                    . ' | Creados: ' . (int)($resultado['creados'] ?? 0)
                    . ' | Actualizados: ' . (int)($resultado['actualizados'] ?? 0)
                    . ' | Errores: ' . (int)($resultado['error'] ?? 0) . '.';
                establecer_flash('exito', $mensaje);
            } else {
                $endpoint = trim((string)($cfgGlobal['patrimonial_sync_inmuebles_url'] ?? 'https://sucasainmobiliaria.com.co/wp-json/jet-cct/inmuebles'));
                $timeout = max(10, min(120, (int)numero_seguro($cfgGlobal['patrimonial_sync_inmuebles_timeout'] ?? 45)));

                $resultado = $this->patrimonialMaestroModel->sincronizarInmueblesArriendoVentaDesdeWeb($usuarioId, [
                    'endpoint' => $endpoint,
                    'timeout' => $timeout,
                ]);

                $mensaje = 'Sync web arriendo/venta (estado Publico) completada. '
                    . 'Leidos: ' . (int)($resultado['total_api'] ?? 0)
                    . ' | Filtrados: ' . (int)($resultado['total_filtrados'] ?? 0)
                    . ' | Creados: ' . (int)($resultado['creados'] ?? 0)
                    . ' | Actualizados: ' . (int)($resultado['actualizados'] ?? 0)
                    . ' | Depurados: ' . (int)($resultado['depurados'] ?? 0)
                    . ' | Errores: ' . (int)($resultado['error'] ?? 0) . '.';

                if ((int)($resultado['error'] ?? 0) > 0) {
                    $errores = array_slice((array)($resultado['errores'] ?? []), 0, 3);
                    if ($errores !== []) {
                        establecer_flash('error', 'Detalle sync: ' . implode(' | ', $errores));
                    }
                }

                $resumenSync = 'Leidos ' . (int)($resultado['total_api'] ?? 0)
                    . ', Filtrados ' . (int)($resultado['total_filtrados'] ?? 0)
                    . ', Creados ' . (int)($resultado['creados'] ?? 0)
                    . ', Actualizados ' . (int)($resultado['actualizados'] ?? 0)
                    . ', Depurados ' . (int)($resultado['depurados'] ?? 0)
                    . ', Errores ' . (int)($resultado['error'] ?? 0) . '.';
                $this->configModel->guardarMultiples([
                    'patrimonial_sync_inmuebles_ultima_ok_at' => date('Y-m-d H:i:s'),
                    'patrimonial_sync_inmuebles_ultima_total' => $resumenSync,
                    'patrimonial_sync_inmuebles_ultima_error' => '',
                ], [
                    'patrimonial_sync_inmuebles_ultima_ok_at' => 'Gestion Patrimonial: fecha/hora de ultima sincronizacion de inmuebles web exitosa',
                    'patrimonial_sync_inmuebles_ultima_total' => 'Gestion Patrimonial: resumen de ultimo resultado de sincronizacion de inmuebles web',
                    'patrimonial_sync_inmuebles_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error en sincronizacion de inmuebles web',
                ]);

                establecer_flash('exito', $mensaje);
            }
        } catch (Throwable $e) {
            if ($syncTipo === 'clientes') {
                $this->configModel->guardarMultiples([
                    'patrimonial_sync_clientes_ultima_error' => mb_substr(trim((string)$e->getMessage()), 0, 500),
                ], [
                    'patrimonial_sync_clientes_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error en sincronizacion de clientes web',
                ]);
            } else {
                $this->configModel->guardarMultiples([
                    'patrimonial_sync_inmuebles_ultima_error' => mb_substr(trim((string)$e->getMessage()), 0, 500),
                ], [
                    'patrimonial_sync_inmuebles_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error en sincronizacion de inmuebles web',
                ]);
            }
            establecer_flash('error', 'No fue posible sincronizar desde la web: ' . $e->getMessage());
        }

        $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => $seccionRetorno]);
    }

    public function estimarCostosAdquisicion(): void
    {
        requerir_autenticacion();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validar_csrf()) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'Solicitud no valida. Refresca la pagina e intenta de nuevo.',
            ], 422);
            return;
        }

        $valorCompra = max(0.0, (float)numero_seguro($_POST['inversion_valor_compra'] ?? 0));
        if ($valorCompra <= 0.0) {
            $this->responderJson([
                'ok' => false,
                'mensaje' => 'El valor de compra debe ser mayor a cero para estimar costos.',
            ], 422);
            return;
        }

        $tasaNotaria = max(0.0, min(100.0, (float)numero_seguro($_POST['inversion_tasa_notaria_pct'] ?? 0.30)));
        $tasaRegistro = max(0.0, min(100.0, (float)numero_seguro($_POST['inversion_tasa_registro_pct'] ?? 1.67)));
        $tasaImpuestos = max(0.0, min(100.0, (float)numero_seguro($_POST['inversion_tasa_impuestos_pct'] ?? 1.00)));
        $tasaComision = max(0.0, min(100.0, (float)numero_seguro($_POST['inversion_tasa_comision_pct'] ?? 0.00)));
        $costoEstudioTitulos = max(0.0, (float)numero_seguro($_POST['inversion_costo_estudio_titulos'] ?? 0));
        $costoAdecuaciones = max(0.0, (float)numero_seguro($_POST['inversion_costo_adecuaciones'] ?? 0));
        $costoOtros = max(0.0, (float)numero_seguro($_POST['inversion_costo_otros'] ?? 0));

        $estimado = $this->calcularCostosAdquisicionLocal(
            $valorCompra,
            [
                'notaria_pct' => $tasaNotaria,
                'registro_pct' => $tasaRegistro,
                'impuestos_pct' => $tasaImpuestos,
                'comision_pct' => $tasaComision,
            ],
            [
                'estudio_titulos' => $costoEstudioTitulos,
                'adecuaciones' => $costoAdecuaciones,
                'otros' => $costoOtros,
            ]
        );

        $fuente = 'estimado_local';
        $detalleFuente = 'Estimacion local por tasas parametrizadas en capitulo 3.';
        $apiError = '';

        $cfgGlobal = $this->configModel->obtenerTodo();
        $endpointApi = trim((string)($cfgGlobal['patrimonial_api_costos_adquisicion_url'] ?? ''));
        $timeoutApi = max(5, min(120, (int)numero_seguro($cfgGlobal['patrimonial_api_costos_adquisicion_timeout'] ?? 20)));
        $usarApi = strtolower(trim((string)($_POST['inversion_modo_costos'] ?? 'estimado_api'))) === 'estimado_api' && $endpointApi !== '';

        if ($usarApi) {
            $respuestaApi = $this->consumirApiCostosAdquisicion($endpointApi, $timeoutApi, [
                'valor_compra' => $valorCompra,
                'notaria_pct' => $tasaNotaria,
                'registro_pct' => $tasaRegistro,
                'impuestos_pct' => $tasaImpuestos,
                'comision_pct' => $tasaComision,
            ]);

            if ($respuestaApi !== null) {
                $estimado = $this->calcularCostosAdquisicionLocal(
                    $valorCompra,
                    [
                        'notaria_pct' => (float)($respuestaApi['notaria_pct'] ?? $tasaNotaria),
                        'registro_pct' => (float)($respuestaApi['registro_pct'] ?? $tasaRegistro),
                        'impuestos_pct' => (float)($respuestaApi['impuestos_pct'] ?? $tasaImpuestos),
                        'comision_pct' => (float)($respuestaApi['comision_pct'] ?? $tasaComision),
                    ],
                    [
                        'notaria' => max(0.0, (float)($respuestaApi['notaria'] ?? $estimado['notaria'])),
                        'registro' => max(0.0, (float)($respuestaApi['registro'] ?? $estimado['registro'])),
                        'impuestos' => max(0.0, (float)($respuestaApi['impuestos'] ?? $estimado['impuestos'])),
                        'comision' => max(0.0, (float)($respuestaApi['comision'] ?? $estimado['comision'])),
                        'estudio_titulos' => $costoEstudioTitulos,
                        'adecuaciones' => $costoAdecuaciones,
                        'otros' => $costoOtros,
                    ]
                );
                $fuente = 'api_externa';
                $detalleFuente = 'Estimacion recibida desde API externa de costos de adquisicion.';
            } else {
                $apiError = 'No fue posible consumir API externa; se aplico estimacion local.';
            }
        }

        $this->responderJson([
            'ok' => true,
            'fuente' => $fuente,
            'detalle_fuente' => $detalleFuente,
            'api_error' => $apiError,
            'estimado' => $estimado,
            'mensaje' => $fuente === 'api_externa'
                ? 'Costos estimados con API externa.'
                : 'Costos estimados con tasas locales parametrizadas.',
        ]);
    }

    public function guardarBorrador(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        $seccion = $this->normalizarSeccionPatrimonial((string)($_POST['seccion_patrimonial'] ?? 'cap1'));
        $borrador = $this->obtenerBorradorPatrimonial();

        switch ($seccion) {
            case 'cap1':
                // Capitulo 1 queda academico/descriptivo.
                $borrador['nota_vision'] = trim((string)($_POST['nota_vision'] ?? ''));
                break;
            case 'cap2':
                $clienteOrigen = strtolower(trim((string)($_POST['cliente_origen'] ?? ($borrador['cliente_origen'] ?? 'bd'))));
                if (!in_array($clienteOrigen, ['bd', 'manual'], true)) {
                    $clienteOrigen = 'bd';
                }
                $clienteContextoId = max(0, (int)numero_seguro($_POST['cliente_contexto_id'] ?? 0));
                $inmuebleContextoId = max(0, (int)numero_seguro($_POST['inmueble_contexto_id'] ?? 0));
                $inmuebleContextoPrevioId = max(0, (int)($borrador['inmueble_contexto_id'] ?? 0));
                $clienteContexto = $clienteContextoId > 0 ? $this->creditoModel->obtenerClientePorId($clienteContextoId) : null;
                $inmuebleContexto = $inmuebleContextoId > 0 ? $this->inmuebleModel->obtenerPorId($inmuebleContextoId) : null;
                $borrador['cliente_origen'] = $clienteOrigen;
                $borrador['cliente_manual_nombre'] = trim((string)($_POST['cliente_manual_nombre'] ?? ($borrador['cliente_manual_nombre'] ?? '')));
                $borrador['cliente_manual_identificacion'] = trim((string)($_POST['cliente_manual_identificacion'] ?? ($borrador['cliente_manual_identificacion'] ?? '')));
                $borrador['cliente_manual_telefono'] = trim((string)($_POST['cliente_manual_telefono'] ?? ($borrador['cliente_manual_telefono'] ?? '')));
                $borrador['cliente_manual_correo'] = trim((string)($_POST['cliente_manual_correo'] ?? ($borrador['cliente_manual_correo'] ?? '')));
                $borrador['cliente_manual_tipo'] = trim((string)($_POST['cliente_manual_tipo'] ?? ($borrador['cliente_manual_tipo'] ?? 'propietario')));
                if ($clienteOrigen === 'manual') {
                    $borrador['cliente_contexto_id'] = 0;
                    $borrador['cliente_contexto_nombre'] = $borrador['cliente_manual_nombre'] !== ''
                        ? $borrador['cliente_manual_nombre']
                        : trim((string)($_POST['cliente_contexto_nombre'] ?? ''));
                    $borrador['cliente_contexto_identificacion'] = $borrador['cliente_manual_identificacion'] !== ''
                        ? $borrador['cliente_manual_identificacion']
                        : trim((string)($_POST['cliente_contexto_identificacion'] ?? ''));
                } else {
                    $borrador['cliente_contexto_id'] = $clienteContextoId;
                    $borrador['cliente_contexto_nombre'] = trim((string)($clienteContexto['nombre_completo'] ?? ($_POST['cliente_contexto_nombre'] ?? '')));
                    $borrador['cliente_contexto_identificacion'] = trim((string)($clienteContexto['identificacion'] ?? ($_POST['cliente_contexto_identificacion'] ?? '')));
                }
                $requerimientoOrigen = strtolower(trim((string)($_POST['requerimiento_origen'] ?? ($borrador['requerimiento_origen'] ?? 'manual'))));
                if (!in_array($requerimientoOrigen, ['inmobiliaria', 'manual'], true)) {
                    $requerimientoOrigen = 'manual';
                }
                $borrador['requerimiento_origen'] = $requerimientoOrigen;
                $borrador['requerimiento_codigo'] = trim((string)($_POST['requerimiento_codigo'] ?? ($borrador['requerimiento_codigo'] ?? '')));
                $borrador['requerimiento_descripcion'] = trim((string)($_POST['requerimiento_descripcion'] ?? ($borrador['requerimiento_descripcion'] ?? '')));
                $borrador['requerimiento_tipo_inmueble'] = trim((string)($_POST['requerimiento_tipo_inmueble'] ?? ($borrador['requerimiento_tipo_inmueble'] ?? '')));
                $borrador['requerimiento_ciudad'] = trim((string)($_POST['requerimiento_ciudad'] ?? ($borrador['requerimiento_ciudad'] ?? '')));
                $borrador['requerimiento_presupuesto'] = max(0.0, (float)numero_seguro($_POST['requerimiento_presupuesto'] ?? ($borrador['requerimiento_presupuesto'] ?? 0)));
                $borrador['requerimiento_area_min_m2'] = max(0.0, (float)numero_seguro($_POST['requerimiento_area_min_m2'] ?? ($borrador['requerimiento_area_min_m2'] ?? 0)));
                $borrador['requerimiento_notas'] = trim((string)($_POST['requerimiento_notas'] ?? ($borrador['requerimiento_notas'] ?? '')));
                $borrador['inmueble_contexto_id'] = $inmuebleContextoId;
                $borrador['inmueble_contexto_nombre'] = trim((string)($inmuebleContexto['nombre'] ?? ($_POST['inmueble_contexto_nombre'] ?? '')));
                $borrador['inmueble_contexto_propietario'] = trim((string)($inmuebleContexto['propietario_nombre'] ?? ($_POST['inmueble_contexto_propietario'] ?? '')));
                $borrador['nombre_activo'] = trim((string)($_POST['nombre_activo'] ?? ''));
                $borrador['tipo_activo'] = trim((string)($_POST['tipo_activo'] ?? ''));
                $borrador['categoria'] = trim((string)($_POST['categoria'] ?? ''));
                $borrador['uso'] = trim((string)($_POST['uso'] ?? ''));
                $borrador['ciudad'] = trim((string)($_POST['ciudad'] ?? ''));
                $borrador['fecha_analisis'] = trim((string)($_POST['fecha_analisis'] ?? date('Y-m-d')));
                $borrador['valor_comercial'] = max(0.0, (float)numero_seguro($_POST['valor_comercial'] ?? 0));
                $borrador['valor_catastral'] = max(0.0, (float)numero_seguro($_POST['valor_catastral'] ?? 0));
                $borrador['valor_salida'] = max(0.0, (float)numero_seguro($_POST['valor_salida'] ?? 0));
                $borrador['horizonte'] = max(1, min(40, (int)numero_seguro($_POST['horizonte'] ?? 10)));
                $borrador['pertenece_ph'] = $this->normalizarPertenenciaPh((string)($_POST['pertenece_ph'] ?? 'no'));
                if ($borrador['pertenece_ph'] === 'si') {
                    $borrador['area_terreno_m2'] = 0.0;
                    $borrador['area_construida_m2'] = 0.0;
                    $borrador['area_privada_m2'] = max(0.0, (float)numero_seguro($_POST['area_privada_m2'] ?? 0));
                } else {
                    $borrador['area_terreno_m2'] = max(0.0, (float)numero_seguro($_POST['area_terreno_m2'] ?? 0));
                    $borrador['area_construida_m2'] = max(0.0, (float)numero_seguro($_POST['area_construida_m2'] ?? ($_POST['area_m2'] ?? 0)));
                    $borrador['area_privada_m2'] = 0.0;
                }
                $borrador['vacancia_pct'] = max(0.0, min(100.0, (float)numero_seguro($_POST['vacancia_pct'] ?? 0)));
                $borrador['antiguedad_anios'] = max(0, (int)numero_seguro($_POST['antiguedad_anios'] ?? 0));
                $borrador['fecha_avaluo'] = trim((string)($_POST['fecha_avaluo'] ?? ''));
                $borrador['fuente_valor_comercial'] = trim((string)($_POST['fuente_valor_comercial'] ?? ''));
                $borrador['estado_ocupacional'] = trim((string)($_POST['estado_ocupacional'] ?? ''));
                $borrador['observaciones_activo'] = trim((string)($_POST['observaciones_activo'] ?? ''));
                $borrador['area_m2'] = $this->resolverAreaAnalisis(
                    (string)$borrador['tipo_activo'],
                    (string)$borrador['pertenece_ph'],
                    (float)$borrador['area_terreno_m2'],
                    (float)$borrador['area_construida_m2'],
                    (float)$borrador['area_privada_m2']
                );

                // Amarre operativo cap2 -> cap3: base cuantitativa del inmueble seleccionado.
                $canonCtx = array_key_exists('inmueble_contexto_canon_mensual', $_POST)
                    ? max(0.0, (float)numero_seguro($_POST['inmueble_contexto_canon_mensual'] ?? 0))
                    : max(0.0, (float)($inmuebleContexto['canon_mensual'] ?? 0));
                $otrosIngresosCtxAnual = array_key_exists('inmueble_contexto_otros_ingresos_anuales', $_POST)
                    ? max(0.0, (float)numero_seguro($_POST['inmueble_contexto_otros_ingresos_anuales'] ?? 0))
                    : max(0.0, (float)($inmuebleContexto['otros_ingresos_anuales'] ?? 0));
                $gastosCtxAnual = array_key_exists('inmueble_contexto_gastos_anuales', $_POST)
                    ? max(0.0, (float)numero_seguro($_POST['inmueble_contexto_gastos_anuales'] ?? 0))
                    : max(0.0, (float)($inmuebleContexto['gastos_anuales'] ?? 0));
                $borrador['inmueble_contexto_canon_mensual'] = $canonCtx;
                $borrador['inmueble_contexto_otros_ingresos_anuales'] = $otrosIngresosCtxAnual;
                $borrador['inmueble_contexto_gastos_anuales'] = $gastosCtxAnual;
                $borrador['inmueble_contexto_sync_at'] = date('Y-m-d H:i:s');

                if ($inmuebleContextoId > 0) {
                    $factorFrecuenciaCap3 = $this->factorFrecuenciaPatrimonial((string)($borrador['frecuencia'] ?? 'mensual'));
                    $otrosIngresosPeriodo = $factorFrecuenciaCap3 > 0
                        ? round($otrosIngresosCtxAnual / $factorFrecuenciaCap3, 2)
                        : $otrosIngresosCtxAnual;
                    $inmuebleContextoCambio = $inmuebleContextoId !== $inmuebleContextoPrevioId;

                    // Siempre se alinea con el inmueble en contexto (valores base del modelo).
                    $borrador['inversion_valor_compra'] = max(0.0, (float)$borrador['valor_comercial']);
                    $borrador['canon'] = $canonCtx;
                    $borrador['otros_ingresos'] = $otrosIngresosPeriodo;
                    $borrador['otros_egresos'] = $gastosCtxAnual;
                    $borrador['gastos_origen_anual'] = $gastosCtxAnual;

                    // Si el modo no es manual, recalcula costos de adquisicion sobre el valor compra actual.
                    $modoCostosCap3 = strtolower(trim((string)($borrador['inversion_modo_costos'] ?? 'estimado_api')));
                    if (!in_array($modoCostosCap3, ['estimado_api', 'manual'], true)) {
                        $modoCostosCap3 = 'estimado_api';
                    }
                    if ($modoCostosCap3 !== 'manual' || $inmuebleContextoCambio) {
                        $tasaNotaria = max(0.0, (float)numero_seguro($borrador['inversion_tasa_notaria_pct'] ?? 0.30));
                        $tasaRegistro = max(0.0, (float)numero_seguro($borrador['inversion_tasa_registro_pct'] ?? 1.67));
                        $tasaImpuestos = max(0.0, (float)numero_seguro($borrador['inversion_tasa_impuestos_pct'] ?? 1.00));
                        $tasaComision = max(0.0, (float)numero_seguro($borrador['inversion_tasa_comision_pct'] ?? 0.00));
                        $valorCompraCap3 = max(0.0, (float)$borrador['inversion_valor_compra']);
                        $borrador['inversion_tasa_notaria_pct'] = $tasaNotaria;
                        $borrador['inversion_tasa_registro_pct'] = $tasaRegistro;
                        $borrador['inversion_tasa_impuestos_pct'] = $tasaImpuestos;
                        $borrador['inversion_tasa_comision_pct'] = $tasaComision;
                        $borrador['inversion_costo_notaria'] = round($valorCompraCap3 * ($tasaNotaria / 100.0), 2);
                        $borrador['inversion_costo_registro'] = round($valorCompraCap3 * ($tasaRegistro / 100.0), 2);
                        $borrador['inversion_costo_impuestos'] = round($valorCompraCap3 * ($tasaImpuestos / 100.0), 2);
                        $borrador['inversion_costo_comision'] = round($valorCompraCap3 * ($tasaComision / 100.0), 2);
                    }
                    $borrador['inversion_costo_estudio_titulos'] = max(0.0, (float)numero_seguro($borrador['inversion_costo_estudio_titulos'] ?? 0));
                    $borrador['inversion_costo_adecuaciones'] = max(0.0, (float)numero_seguro($borrador['inversion_costo_adecuaciones'] ?? 0));
                    $borrador['inversion_costo_otros'] = max(0.0, (float)numero_seguro($borrador['inversion_costo_otros'] ?? 0));
                    $totalCostosCap3 =
                        max(0.0, (float)numero_seguro($borrador['inversion_costo_notaria'] ?? 0))
                        + max(0.0, (float)numero_seguro($borrador['inversion_costo_registro'] ?? 0))
                        + max(0.0, (float)numero_seguro($borrador['inversion_costo_impuestos'] ?? 0))
                        + max(0.0, (float)numero_seguro($borrador['inversion_costo_comision'] ?? 0))
                        + max(0.0, (float)numero_seguro($borrador['inversion_costo_estudio_titulos'] ?? 0))
                        + max(0.0, (float)numero_seguro($borrador['inversion_costo_adecuaciones'] ?? 0))
                        + max(0.0, (float)numero_seguro($borrador['inversion_costo_otros'] ?? 0));
                    $borrador['inversion_costos_incurridos_total'] = round($totalCostosCap3, 2);
                    $borrador['inversion_inicial_total'] = round(max(0.0, (float)$borrador['inversion_valor_compra']) + $totalCostosCap3, 2);
                }

                // Variables complementarias de mercado (capitulo 2).
                $mercadoDemanda = strtolower(trim((string)($_POST['mercado_demanda_zona'] ?? ($borrador['mercado_demanda_zona'] ?? 'media'))));
                if (!in_array($mercadoDemanda, ['alta', 'media', 'baja'], true)) {
                    $mercadoDemanda = 'media';
                }
                $borrador['mercado_precio_m2_zona'] = max(0.0, (float)numero_seguro($_POST['mercado_precio_m2_zona'] ?? ($borrador['mercado_precio_m2_zona'] ?? 0)));
                $borrador['mercado_renta_m2_zona'] = max(0.0, (float)numero_seguro($_POST['mercado_renta_m2_zona'] ?? ($borrador['mercado_renta_m2_zona'] ?? 0)));
                $borrador['mercado_vacancia_zona_pct'] = max(0.0, min(100.0, (float)numero_seguro($_POST['mercado_vacancia_zona_pct'] ?? ($borrador['mercado_vacancia_zona_pct'] ?? 0))));
                $borrador['mercado_liquidez_meses'] = max(0, (int)numero_seguro($_POST['mercado_liquidez_meses'] ?? ($borrador['mercado_liquidez_meses'] ?? 0)));
                $borrador['mercado_demanda_zona'] = $mercadoDemanda;
                $borrador['mercado_nota'] = trim((string)($_POST['mercado_nota'] ?? ($borrador['mercado_nota'] ?? '')));

                // Historial comercial e interacciones (capitulo 2).
                $leerEnteroCap2 = static function (array $post, array $borr, string $key, int $def = 0): int {
                    return max(0, (int)numero_seguro($post[$key] ?? ($borr[$key] ?? $def)));
                };
                $leerDecimalCap2 = static function (array $post, array $borr, string $key, float $def = 0.0): float {
                    return max(0.0, (float)numero_seguro($post[$key] ?? ($borr[$key] ?? $def)));
                };
                $leerTextoCap2 = static function (array $post, array $borr, string $key, string $def = ''): string {
                    return trim((string)($post[$key] ?? ($borr[$key] ?? $def)));
                };
                $normalizarFechaCap2 = static function (string $valor): string {
                    $v = trim($valor);
                    if ($v === '') {
                        return '';
                    }
                    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
                };
                $diasDesdeFechaCap2 = static function (string $fechaIso): int {
                    $f = trim($fechaIso);
                    if ($f === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) {
                        return 0;
                    }
                    try {
                        $origen = new DateTime($f . ' 00:00:00');
                        $hoy = new DateTime('today');
                        $diff = $origen->diff($hoy);
                        $dias = (int)($diff->days ?? 0);
                        if ($origen > $hoy) {
                            return 0;
                        }
                        return max(0, $dias);
                    } catch (Throwable) {
                        return 0;
                    }
                };
                $calcPctCap2 = static function (float $num, float $den): float {
                    if ($den <= 0.0) {
                        return 0.0;
                    }
                    return round(($num / $den) * 100.0, 4);
                };

                $segmentosPermitidos = [
                    'inversionista',
                    'usuario_final',
                    'arrendatario',
                    'empresa',
                    'comerciante',
                    'fondo',
                    'constructor',
                    'otro',
                ];
                $segmentosRaw = $_POST['hist_segmentos_impactados'] ?? ($borrador['hist_segmentos_impactados'] ?? []);
                if (!is_array($segmentosRaw)) {
                    $segmentosRaw = $segmentosRaw !== '' ? explode(',', (string)$segmentosRaw) : [];
                }
                $segmentos = [];
                foreach ($segmentosRaw as $segRaw) {
                    $seg = strtolower(trim((string)$segRaw));
                    if ($seg === '' || !in_array($seg, $segmentosPermitidos, true) || in_array($seg, $segmentos, true)) {
                        continue;
                    }
                    $segmentos[] = $seg;
                }
                $borrador['hist_segmentos_impactados'] = $segmentos;

                $tiposAjustePermitidos = [
                    'precio',
                    'fotos',
                    'descripcion',
                    'canal',
                    'asesor',
                    'segmento',
                    'tipo_negocio',
                    'uso',
                ];
                $tiposAjusteRaw = $_POST['hist_tipos_ajuste'] ?? ($borrador['hist_tipos_ajuste'] ?? []);
                if (!is_array($tiposAjusteRaw)) {
                    $tiposAjusteRaw = $tiposAjusteRaw !== '' ? explode(',', (string)$tiposAjusteRaw) : [];
                }
                $tiposAjuste = [];
                foreach ($tiposAjusteRaw as $ajRaw) {
                    $aj = strtolower(trim((string)$ajRaw));
                    if ($aj === '' || !in_array($aj, $tiposAjustePermitidos, true) || in_array($aj, $tiposAjuste, true)) {
                        continue;
                    }
                    $tiposAjuste[] = $aj;
                }
                $borrador['hist_tipos_ajuste'] = $tiposAjuste;

                $objecionesPermitidas = [
                    'precio_alto',
                    'ubicacion',
                    'area_insuficiente',
                    'estado_fisico',
                    'administracion_alta',
                    'baja_rentabilidad',
                    'parqueadero',
                    'norma_uso',
                    'financiacion',
                    'comparacion_opcion',
                    'falta_valorizacion',
                    'no_ajusta_perfil',
                ];
                $objecionesRaw = $_POST['hist_objecion_frecuencia'] ?? ($borrador['hist_objecion_frecuencia'] ?? []);
                if (!is_array($objecionesRaw)) {
                    $objecionesRaw = [];
                }
                $objecionesFreq = [];
                foreach ($objecionesPermitidas as $objCode) {
                    $objecionesFreq[$objCode] = max(0, (int)numero_seguro($objecionesRaw[$objCode] ?? 0));
                }
                $totalObj = array_sum($objecionesFreq);
                $objecionesParticipacion = [];
                foreach ($objecionesFreq as $objCode => $objVal) {
                    $objecionesParticipacion[$objCode] = $totalObj > 0 ? round(($objVal / $totalObj) * 100, 4) : 0.0;
                }
                $borrador['hist_objecion_frecuencia'] = $objecionesFreq;
                $borrador['hist_objecion_participacion'] = $objecionesParticipacion;
                $borrador['hist_objecion_total'] = $totalObj;
                $borrador['hist_obj_observacion'] = $leerTextoCap2($_POST, $borrador, 'hist_obj_observacion');

                $borrador['hist_presentaciones_total'] = $leerEnteroCap2($_POST, $borrador, 'hist_presentaciones_total');
                $borrador['hist_clientes_unicos'] = $leerEnteroCap2($_POST, $borrador, 'hist_clientes_unicos');
                $borrador['hist_cotizaciones_enviadas'] = $leerEnteroCap2($_POST, $borrador, 'hist_cotizaciones_enviadas');

                $borrador['hist_contactos_recibidos'] = $leerEnteroCap2($_POST, $borrador, 'hist_contactos_recibidos');
                $borrador['hist_interesados_calificados'] = $leerEnteroCap2($_POST, $borrador, 'hist_interesados_calificados');
                $borrador['hist_visitas_agendadas'] = $leerEnteroCap2($_POST, $borrador, 'hist_visitas_agendadas');
                $borrador['hist_visitas_efectivas'] = $leerEnteroCap2($_POST, $borrador, 'hist_visitas_efectivas');
                $borrador['hist_ofertas_recibidas'] = $leerEnteroCap2($_POST, $borrador, 'hist_ofertas_recibidas');
                $borrador['hist_cierres_logrados'] = $leerEnteroCap2($_POST, $borrador, 'hist_cierres_logrados');

                $contactos = (float)$borrador['hist_contactos_recibidos'];
                $interesados = (float)$borrador['hist_interesados_calificados'];
                $visitasEfec = (float)$borrador['hist_visitas_efectivas'];
                $cierres = (float)$borrador['hist_cierres_logrados'];
                $borrador['hist_tasa_interes_pct'] = $calcPctCap2($interesados, $contactos);
                $borrador['hist_tasa_visita_pct'] = $calcPctCap2($visitasEfec, $interesados);
                $borrador['hist_tasa_cierre_pct'] = $calcPctCap2($cierres, $interesados);

                foreach (['web', 'portal', 'whatsapp', 'referidos', 'broker'] as $canal) {
                    $kContactos = 'hist_canal_' . $canal . '_contactos';
                    $kResultados = 'hist_canal_' . $canal . '_resultados';
                    $kEfectividad = 'hist_canal_' . $canal . '_efectividad_pct';
                    $borrador[$kContactos] = $leerEnteroCap2($_POST, $borrador, $kContactos);
                    $borrador[$kResultados] = $leerEnteroCap2($_POST, $borrador, $kResultados);
                    $borrador[$kEfectividad] = $calcPctCap2((float)$borrador[$kResultados], (float)$borrador[$kContactos]);
                }

                $borrador['hist_cambios_precio_num'] = $leerEnteroCap2($_POST, $borrador, 'hist_cambios_precio_num');
                $borrador['hist_precio_inicial'] = $leerDecimalCap2($_POST, $borrador, 'hist_precio_inicial');
                $borrador['hist_precio_actual'] = $leerDecimalCap2($_POST, $borrador, 'hist_precio_actual');
                $precioInicial = (float)$borrador['hist_precio_inicial'];
                $precioActual = (float)$borrador['hist_precio_actual'];
                $borrador['hist_variacion_precio_pct'] = $precioInicial > 0.0
                    ? round((($precioActual - $precioInicial) / $precioInicial) * 100.0, 4)
                    : 0.0;
                $borrador['hist_cambios_estrategia_num'] = $leerEnteroCap2($_POST, $borrador, 'hist_cambios_estrategia_num');
                $borrador['hist_fecha_ultimo_ajuste'] = $normalizarFechaCap2($leerTextoCap2($_POST, $borrador, 'hist_fecha_ultimo_ajuste'));

                $borrador['hist_fecha_subida_sistema'] = $normalizarFechaCap2($leerTextoCap2($_POST, $borrador, 'hist_fecha_subida_sistema'));
                $borrador['hist_fecha_ultima_gestion'] = $normalizarFechaCap2($leerTextoCap2($_POST, $borrador, 'hist_fecha_ultima_gestion'));
                $borrador['hist_fecha_ultima_visita'] = $normalizarFechaCap2($leerTextoCap2($_POST, $borrador, 'hist_fecha_ultima_visita'));
                $borrador['hist_fecha_ultimo_cambio_precio'] = $normalizarFechaCap2($leerTextoCap2($_POST, $borrador, 'hist_fecha_ultimo_cambio_precio'));
                $borrador['hist_dias_inventario'] = $diasDesdeFechaCap2((string)$borrador['hist_fecha_subida_sistema']);
                $borrador['hist_dias_sin_gestion'] = $diasDesdeFechaCap2((string)$borrador['hist_fecha_ultima_gestion']);
                $borrador['hist_dias_desde_ultima_visita'] = $diasDesdeFechaCap2((string)$borrador['hist_fecha_ultima_visita']);
                $borrador['hist_dias_desde_cambio_precio'] = $diasDesdeFechaCap2((string)$borrador['hist_fecha_ultimo_cambio_precio']);

                $borrador['hist_acc_llamadas'] = $leerEnteroCap2($_POST, $borrador, 'hist_acc_llamadas');
                $borrador['hist_acc_correos'] = $leerEnteroCap2($_POST, $borrador, 'hist_acc_correos');
                $borrador['hist_acc_mensajes'] = $leerEnteroCap2($_POST, $borrador, 'hist_acc_mensajes');
                $borrador['hist_acc_visitas'] = $leerEnteroCap2($_POST, $borrador, 'hist_acc_visitas');
                $borrador['hist_acc_seguimientos'] = $leerEnteroCap2($_POST, $borrador, 'hist_acc_seguimientos');
                $borrador['hist_intensidad_gestion_total'] =
                    (int)$borrador['hist_acc_llamadas']
                    + (int)$borrador['hist_acc_correos']
                    + (int)$borrador['hist_acc_mensajes']
                    + (int)$borrador['hist_acc_visitas']
                    + (int)$borrador['hist_acc_seguimientos'];
                break;
            case 'cap3':
                $borrador['canon'] = max(0.0, (float)numero_seguro($_POST['canon'] ?? 0));
                $vacancia = max(0.0, min(100.0, (float)($borrador['vacancia_pct'] ?? 0)));
                $ocupacionAuto = max(0.0, 100.0 - $vacancia);
                $borrador['ocupacion'] = max(0.0, min(100.0, (float)numero_seguro($_POST['ocupacion'] ?? $ocupacionAuto)));
                $borrador['otros_ingresos'] = max(0.0, (float)numero_seguro($_POST['otros_ingresos'] ?? 0));
                $borrador['frecuencia'] = trim((string)($_POST['frecuencia'] ?? 'mensual'));
                $modoCostosAdq = strtolower(trim((string)($_POST['inversion_modo_costos'] ?? 'estimado_api')));
                if (!in_array($modoCostosAdq, ['estimado_api', 'manual'], true)) {
                    $modoCostosAdq = 'estimado_api';
                }
                $borrador['inversion_modo_costos'] = $modoCostosAdq;
                $borrador['inversion_valor_compra'] = max(0.0, (float)numero_seguro(
                    $_POST['inversion_valor_compra'] ?? ($borrador['valor_comercial'] ?? 0)
                ));
                $borrador['inversion_tasa_notaria_pct'] = max(0.0, (float)numero_seguro($_POST['inversion_tasa_notaria_pct'] ?? 0.30));
                $borrador['inversion_tasa_registro_pct'] = max(0.0, (float)numero_seguro($_POST['inversion_tasa_registro_pct'] ?? 1.67));
                $borrador['inversion_tasa_impuestos_pct'] = max(0.0, (float)numero_seguro($_POST['inversion_tasa_impuestos_pct'] ?? 1.00));
                $borrador['inversion_tasa_comision_pct'] = max(0.0, (float)numero_seguro($_POST['inversion_tasa_comision_pct'] ?? 0.00));
                $borrador['inversion_costo_notaria'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_notaria'] ?? 0));
                $borrador['inversion_costo_registro'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_registro'] ?? 0));
                $borrador['inversion_costo_impuestos'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_impuestos'] ?? 0));
                $borrador['inversion_costo_comision'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_comision'] ?? 0));
                $borrador['inversion_costo_estudio_titulos'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_estudio_titulos'] ?? 0));
                $borrador['inversion_costo_adecuaciones'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_adecuaciones'] ?? 0));
                $borrador['inversion_costo_otros'] = max(0.0, (float)numero_seguro($_POST['inversion_costo_otros'] ?? 0));
                $totalCostosIncurridos =
                    (float)$borrador['inversion_costo_notaria']
                    + (float)$borrador['inversion_costo_registro']
                    + (float)$borrador['inversion_costo_impuestos']
                    + (float)$borrador['inversion_costo_comision']
                    + (float)$borrador['inversion_costo_estudio_titulos']
                    + (float)$borrador['inversion_costo_adecuaciones']
                    + (float)$borrador['inversion_costo_otros'];
                $borrador['inversion_costos_incurridos_total'] = max(0.0, $totalCostosIncurridos);
                $borrador['inversion_inicial_total'] = max(0.0, (float)$borrador['inversion_valor_compra'] + $totalCostosIncurridos);
                $cfgGlobalCap3 = $this->configModel->obtenerTodo();
                $plantillasCap3 = $this->parsearCatalogoPlantillaGasto(
                    (string)($cfgGlobalCap3['patrimonial_catalogo_plantillas_gasto'] ?? ''),
                    $this->catalogoPlantillasGastoDefecto()
                );
                $codigoPlantillaGasto = trim((string)($_POST['gastos_plantilla_codigo'] ?? ''));
                $borrador['gastos_plantilla_codigo'] = $this->normalizarCodigoPlantillaGasto(
                    $codigoPlantillaGasto,
                    $plantillasCap3
                );
                $ipcDefecto = max(0.0, (float)numero_seguro($cfgGlobalCap3['patrimonial_inflacion'] ?? 5));
                $ipcProyectado = max(0.0, (float)numero_seguro($_POST['ipc_proyectado_pct'] ?? $ipcDefecto));
                $puntosIngresos = (float)numero_seguro($_POST['puntos_adicionales_ingresos_pct'] ?? 0);
                $ipcModo = strtolower(trim((string)($_POST['ipc_modo'] ?? 'automatico')));
                if (!in_array($ipcModo, ['automatico', 'manual'], true)) {
                    $ipcModo = 'automatico';
                }
                $ipcMetodo = strtolower(trim((string)($_POST['ipc_metodo'] ?? 'mejor_error')));
                if (!in_array($ipcMetodo, ['mejor_error', 'promedio_movil', 'promedio_ponderado', 'suavizamiento_exp', 'tendencia_lineal', 'drift'], true)) {
                    $ipcMetodo = 'mejor_error';
                }
                $ipcAjusteAnual = (float)numero_seguro($_POST['ipc_ajuste_anual_pp'] ?? 0);
                $baseEgresosDefecto = max(0.0, (float)numero_seguro($cfgGlobalCap3['patrimonial_escenario_egresos_base_pct'] ?? ($cfgGlobalCap3['patrimonial_crecimiento_egresos'] ?? 4)));
                $conservadorEgresosDefecto = max(0.0, (float)numero_seguro($cfgGlobalCap3['patrimonial_escenario_egresos_conservador_pct'] ?? 6));
                $estresEgresosDefecto = max(0.0, (float)numero_seguro($cfgGlobalCap3['patrimonial_escenario_egresos_estres_pct'] ?? 8));
                $escenarioEgresos = strtolower(trim((string)($_POST['escenario_egresos'] ?? 'base')));
                if (!in_array($escenarioEgresos, ['base', 'conservador', 'estres', 'manual'], true)) {
                    $escenarioEgresos = 'base';
                }
                $mapaEscenarios = [
                    'base' => $baseEgresosDefecto,
                    'conservador' => $conservadorEgresosDefecto,
                    'estres' => $estresEgresosDefecto,
                    'manual' => $baseEgresosDefecto,
                ];
                $valorEscenarioPost = trim((string)($_POST['crecimiento_egresos_escenario_pct'] ?? ''));
                $crecEgresosEscenario = $valorEscenarioPost === ''
                    ? (float)$mapaEscenarios[$escenarioEgresos]
                    : max(0.0, (float)numero_seguro($valorEscenarioPost));
                $tendenciaIngresosAnual = (float)numero_seguro(
                    $_POST['tendencia_ingresos_pp_anual'] ?? ($cfgGlobalCap3['patrimonial_tendencia_ingresos_pp_anual'] ?? 0)
                );
                $crecIngresosBase = $ipcProyectado + $puntosIngresos;
                $horizonte = max(1, min(40, (int)($borrador['horizonte'] ?? 10)));
                $ipcHistorial = $this->normalizarSerieIpcDesdeJson(
                    (string)($_POST['ipc_historial_json'] ?? ''),
                    $this->ipcHistoricoDefecto()
                );
                $ipcProyeccion = $this->normalizarSerieProyeccionDesdeJson(
                    (string)($_POST['ipc_proyeccion_json'] ?? ''),
                    $horizonte
                );
                $descuentosAnalistaIngresos = $this->normalizarSerieProyeccionDesdeJson(
                    (string)($_POST['descuentos_ingresos_json'] ?? ''),
                    $horizonte
                );
                foreach ($descuentosAnalistaIngresos as &$filaDesc) {
                    // Ajuste analista: puede ser positivo (descuento) o negativo (incremento adicional).
                    $filaDesc['valor'] = max(-95.0, min(100.0, (float)($filaDesc['valor'] ?? 0)));
                }
                unset($filaDesc);
                $descuentoAnio2 = 0.0;
                foreach ($descuentosAnalistaIngresos as $filaDesc) {
                    if ((int)($filaDesc['anio'] ?? 0) === 2) {
                        $descuentoAnio2 = max(-95.0, min(100.0, (float)($filaDesc['valor'] ?? 0)));
                        break;
                    }
                }
                if ($ipcProyeccion !== []) {
                    $ipcProyectado = max(0.0, (float)($ipcProyeccion[0]['valor'] ?? $ipcProyectado));
                    $crecIngresosBase = $ipcProyectado + $puntosIngresos;
                }
                $incrementoContratoAnio1 = (float)numero_seguro($_POST['incremento_contrato_anio1_pct'] ?? $ipcProyectado);
                $crecIngresos = $horizonte > 1
                    ? max(-95.0, min(100.0, $ipcProyectado + $puntosIngresos - $descuentoAnio2))
                    : max(-95.0, $crecIngresosBase);
                $egresosModo = strtolower(trim((string)($_POST['egresos_modo'] ?? 'porcentaje_constante')));
                if (!in_array($egresosModo, ['porcentaje_constante', 'valor_fijo_anual', 'porcentaje_anual_manual'], true)) {
                    $egresosModo = 'porcentaje_constante';
                }
                $egresosProyeccion = $this->normalizarSerieProyeccionDesdeJson(
                    (string)($_POST['egresos_proyeccion_json'] ?? ''),
                    $horizonte
                );
                $borrador['ipc_proyectado_pct'] = $ipcProyectado;
                $borrador['puntos_adicionales_ingresos_pct'] = $puntosIngresos;
                $borrador['tendencia_ingresos_pp_anual'] = $tendenciaIngresosAnual;
                $borrador['incremento_contrato_anio1_pct'] = $incrementoContratoAnio1;
                $borrador['ipc_modo'] = $ipcModo;
                $borrador['ipc_metodo'] = $ipcMetodo;
                $borrador['ipc_ajuste_anual_pp'] = $ipcAjusteAnual;
                $borrador['ipc_historial'] = $ipcHistorial;
                $borrador['ipc_proyeccion'] = $ipcProyeccion;
                $borrador['descuentos_analista_ingresos'] = $descuentosAnalistaIngresos;
                $borrador['crecimiento_ingresos_base_pct'] = $crecIngresosBase;
                $borrador['escenario_egresos'] = $escenarioEgresos;
                $borrador['crecimiento_egresos_escenario_pct'] = $crecEgresosEscenario;
                $borrador['egresos_modo'] = $egresosModo;
                $borrador['egresos_proyeccion'] = $egresosProyeccion;
                $borrador['crecimiento_ingresos'] = $crecIngresos;
                $borrador['admin_pct_sugerido'] = max(0.0, (float)numero_seguro($_POST['admin_pct_sugerido'] ?? 8));
                $borrador['predial_metodo'] = trim((string)($_POST['predial_metodo'] ?? 'tasa_catastral'));
                $borrador['predial_factura_valor'] = max(0.0, (float)numero_seguro($_POST['predial_factura_valor'] ?? 0));
                $borrador['predial_tasa_pct'] = max(0.0, (float)numero_seguro($_POST['predial_tasa_pct'] ?? 1));
                $borrador['seguros_metodo'] = trim((string)($_POST['seguros_metodo'] ?? 'tasa_comercial'));
                $borrador['seguros_factura_valor'] = max(0.0, (float)numero_seguro($_POST['seguros_factura_valor'] ?? 0));
                $borrador['seguros_tasa_pct'] = max(0.0, (float)numero_seguro($_POST['seguros_tasa_pct'] ?? 0.35));
                $borrador['mantenimiento_pct_sugerido'] = max(0.0, (float)numero_seguro($_POST['mantenimiento_pct_sugerido'] ?? 1.2));
                $borrador['capex_pct_sugerido'] = max(0.0, (float)numero_seguro($_POST['capex_pct_sugerido'] ?? 0.8));
                $borrador['otros_pct_sugerido'] = max(0.0, (float)numero_seguro($_POST['otros_pct_sugerido'] ?? 1.5));
                $borrador['administracion'] = max(0.0, (float)numero_seguro($_POST['administracion'] ?? 0));
                $borrador['predial'] = max(0.0, (float)numero_seguro($_POST['predial'] ?? 0));
                $borrador['seguros'] = max(0.0, (float)numero_seguro($_POST['seguros'] ?? 0));
                $borrador['mantenimiento'] = max(0.0, (float)numero_seguro($_POST['mantenimiento'] ?? 0));
                $borrador['capex'] = max(0.0, (float)numero_seguro($_POST['capex'] ?? 0));
                $otrosEgresosManual = max(0.0, (float)numero_seguro($_POST['otros_egresos'] ?? 0));
                $detalleGastosOperativos = $this->normalizarDetalleGastosOperativosDesdePost($_POST);
                $totalDetalleGastosOperativos = 0.0;
                foreach ($detalleGastosOperativos as $itemDetalle) {
                    $totalDetalleGastosOperativos += max(0.0, (float)($itemDetalle['valor_final'] ?? 0));
                }
                $usarDetalleOtros = isset($_POST['usar_detalle_otros_egresos']) ? '1' : '0';
                $borrador['gastos_operativos_detalle'] = $detalleGastosOperativos;
                $borrador['gastos_operativos_detalle_total'] = $totalDetalleGastosOperativos;
                $borrador['usar_detalle_otros_egresos'] = $usarDetalleOtros;
                $borrador['otros_egresos'] = $usarDetalleOtros === '1'
                    ? $totalDetalleGastosOperativos
                    : $otrosEgresosManual;
                $borrador['crecimiento_egresos'] = $crecEgresosEscenario;
                $tasaDescuentoPrev = (float)($borrador['tasa_descuento'] ?? numero_seguro($cfgGlobalCap3['patrimonial_tasa_descuento_base'] ?? 12));
                $tasaObjetivoPrev = (float)($borrador['tasa_objetivo'] ?? numero_seguro($cfgGlobalCap3['patrimonial_tasa_objetivo'] ?? 18));
                $borrador['tasa_descuento'] = max(0.01, (float)numero_seguro($_POST['tasa_descuento'] ?? $tasaDescuentoPrev));
                $borrador['tasa_objetivo'] = max(0.01, (float)numero_seguro($_POST['tasa_objetivo'] ?? $tasaObjetivoPrev));
                break;
            case 'cap4':
                $borrador['peso_vpn'] = max(0, (int)numero_seguro($_POST['peso_vpn'] ?? 35));
                $borrador['peso_tir'] = max(0, (int)numero_seguro($_POST['peso_tir'] ?? 30));
                $borrador['peso_roi'] = max(0, (int)numero_seguro($_POST['peso_roi'] ?? 20));
                $borrador['peso_payback'] = max(0, (int)numero_seguro($_POST['peso_payback'] ?? 15));
                $objetivoInversion = strtolower(trim((string)($_POST['objetivo_inversion'] ?? ($borrador['objetivo_inversion'] ?? 'renta'))));
                if (!in_array($objetivoInversion, ['renta', 'valorizacion', 'mixto', 'preservacion'], true)) {
                    $objetivoInversion = 'renta';
                }
                $borrador['objetivo_inversion'] = $objetivoInversion;
                $perfilRiesgoObjetivo = strtolower(trim((string)($_POST['perfil_riesgo_objetivo'] ?? ($borrador['perfil_riesgo_objetivo'] ?? 'moderado'))));
                if (!in_array($perfilRiesgoObjetivo, ['conservador', 'moderado', 'agresivo'], true)) {
                    $perfilRiesgoObjetivo = 'moderado';
                }
                $borrador['perfil_riesgo_objetivo'] = $perfilRiesgoObjetivo;
                $prioridadDecision = strtolower(trim((string)($_POST['prioridad_decision'] ?? ($borrador['prioridad_decision'] ?? 'rentabilidad'))));
                if (!in_array($prioridadDecision, ['rentabilidad', 'liquidez', 'equilibrio', 'seguridad'], true)) {
                    $prioridadDecision = 'rentabilidad';
                }
                $borrador['prioridad_decision'] = $prioridadDecision;
                $nivelExigencia = strtolower(trim((string)($_POST['nivel_exigencia'] ?? 'medio')));
                if (!in_array($nivelExigencia, ['estricto', 'medio', 'flexible'], true)) {
                    $nivelExigencia = 'medio';
                }
                $borrador['nivel_exigencia'] = $nivelExigencia;
                $criterioRiesgo = strtolower(trim((string)($_POST['criterio_riesgo'] ?? 'moderado')));
                if (!in_array($criterioRiesgo, ['conservador', 'moderado', 'agresivo'], true)) {
                    $criterioRiesgo = 'moderado';
                }
                $borrador['criterio_riesgo'] = $criterioRiesgo;
                $borrador['tasa_descuento'] = max(0.01, (float)numero_seguro($_POST['tasa_descuento'] ?? ($borrador['tasa_descuento'] ?? 12)));
                $borrador['tasa_objetivo'] = max(0.01, (float)numero_seguro($_POST['tasa_objetivo'] ?? ($borrador['tasa_objetivo'] ?? 18)));
                $borrador['umbral_vpn_min'] = (float)numero_seguro($_POST['umbral_vpn_min'] ?? 0);
                $borrador['umbral_tir_min'] = (float)numero_seguro($_POST['umbral_tir_min'] ?? 0);
                $borrador['umbral_roi_min'] = (float)numero_seguro($_POST['umbral_roi_min'] ?? 0);
                $borrador['umbral_payback_max'] = max(0.0, (float)numero_seguro($_POST['umbral_payback_max'] ?? 0));
                // Gobierno del dato integrado al capitulo 4 (sin capitulo separado).
                $borrador['fuente_datos'] = trim((string)($_POST['fuente_datos'] ?? ($borrador['fuente_datos'] ?? '')));
                $borrador['metodo_valuacion'] = trim((string)($_POST['metodo_valuacion'] ?? ($borrador['metodo_valuacion'] ?? '')));
                $borrador['responsable_analisis'] = trim((string)($_POST['responsable_analisis'] ?? ($borrador['responsable_analisis'] ?? '')));
                $periodicidadCap4 = strtolower(trim((string)($_POST['periodicidad_revision'] ?? ($borrador['periodicidad_revision'] ?? ''))));
                if ($periodicidadCap4 !== '' && !in_array($periodicidadCap4, ['mensual', 'trimestral', 'semestral', 'anual'], true)) {
                    $periodicidadCap4 = 'mensual';
                }
                $borrador['periodicidad_revision'] = $periodicidadCap4;
                $borrador['observacion_integracion'] = trim((string)($_POST['observacion_integracion'] ?? ($borrador['observacion_integracion'] ?? '')));
                // Sensibilidad y escenario (antes capitulo aparte, ahora integrado en cap4).
                $borrador['escenario'] = trim((string)($_POST['escenario'] ?? ($borrador['escenario'] ?? 'base')));
                $borrador['sensibilidad_ingresos_pct'] = max(0.0, (float)numero_seguro($_POST['sensibilidad_ingresos_pct'] ?? ($borrador['sensibilidad_ingresos_pct'] ?? 0)));
                $borrador['sensibilidad_egresos_pct'] = max(0.0, (float)numero_seguro($_POST['sensibilidad_egresos_pct'] ?? ($borrador['sensibilidad_egresos_pct'] ?? 0)));
                $borrador['sensibilidad_salida_pct'] = max(0.0, (float)numero_seguro($_POST['sensibilidad_salida_pct'] ?? ($borrador['sensibilidad_salida_pct'] ?? 0)));
                $borrador['nota_config_avanzada'] = trim((string)($_POST['nota_config_avanzada'] ?? ($borrador['nota_config_avanzada'] ?? '')));
                break;
            case 'cap6':
                // Compatibilidad temporal con enlaces antiguos.
                $borrador['escenario'] = trim((string)($_POST['escenario'] ?? ($borrador['escenario'] ?? 'base')));
                $borrador['sensibilidad_ingresos_pct'] = max(0.0, (float)numero_seguro($_POST['sensibilidad_ingresos_pct'] ?? ($borrador['sensibilidad_ingresos_pct'] ?? 0)));
                $borrador['sensibilidad_egresos_pct'] = max(0.0, (float)numero_seguro($_POST['sensibilidad_egresos_pct'] ?? ($borrador['sensibilidad_egresos_pct'] ?? 0)));
                $borrador['sensibilidad_salida_pct'] = max(0.0, (float)numero_seguro($_POST['sensibilidad_salida_pct'] ?? ($borrador['sensibilidad_salida_pct'] ?? 0)));
                $borrador['nota_config_avanzada'] = trim((string)($_POST['nota_config_avanzada'] ?? ($borrador['nota_config_avanzada'] ?? '')));
                break;
        }

        $this->guardarBorradorPatrimonial($borrador);
        $siguienteDefecto = $this->siguienteSeccion($seccion);
        $siguientePostRaw = trim((string)($_POST['siguiente_seccion'] ?? ''));
        $siguientePost = $siguientePostRaw === '' ? '' : $this->normalizarSeccionPatrimonial($siguientePostRaw);
        $siguiente = $siguientePost !== '' ? $siguientePost : $siguienteDefecto;
        if ($siguiente === $seccion && $seccion !== 'operacion' && $seccion !== 'historial') {
            $siguiente = $siguienteDefecto;
        }
        // Regla operativa: desde cap3 siempre debe avanzar a cap4 al guardar/continuar.
        if ($seccion === 'cap3') {
            $siguiente = 'cap4';
        }
        establecer_flash('exito', 'Informacion guardada en ' . strtoupper($seccion) . '. Avanzando a ' . strtoupper($siguiente) . '.');
        $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => $siguiente]);
    }

    public function calcularDesdeBorrador(): void
    {
        requerir_autenticacion();

        if (!$this->validarPostYCsrf('gestion-patrimonial')) {
            return;
        }

        $borrador = $this->obtenerBorradorPatrimonial();
        $faltantes = $this->faltantesParaCalculo($borrador);
        if ($faltantes !== []) {
            establecer_flash('error', 'Faltan datos obligatorios para calcular: ' . implode(', ', $faltantes) . '.');
            $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => 'operacion']);
        }

        $payload = $this->armarPayloadCalculoDesdeBorrador($borrador);

        try {
            $evaluacionId = $this->patrimonialModel->guardarEvaluacion($payload);
            establecer_flash('exito', 'Evaluacion calculada con el flujo completo de informacion.');
            $this->redirect('gestion-patrimonial', ['id' => $evaluacionId, 'seccion_patrimonial' => 'operacion']);
        } catch (Throwable $error) {
            establecer_flash('error', $error->getMessage());
            $this->redirect('gestion-patrimonial', ['seccion_patrimonial' => 'operacion']);
        }
    }

    public function listar(): void
    {
        requerir_autenticacion();
        $this->responderJson([
            'ok' => true,
            'data' => $this->patrimonialModel->listarEvaluaciones(500),
        ]);
    }

    public function detalle(): void
    {
        requerir_autenticacion();
        $evaluacionId = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($evaluacionId <= 0) {
            $this->responderJson(['ok' => false, 'mensaje' => 'Parametro id requerido.'], 422);
            return;
        }

        $detalle = $this->patrimonialModel->obtenerDetalle($evaluacionId);
        if (!$detalle) {
            $this->responderJson(['ok' => false, 'mensaje' => 'Evaluacion no encontrada.'], 404);
            return;
        }

        $this->responderJson(['ok' => true, 'data' => $detalle]);
    }

    public function resultados(): void
    {
        requerir_autenticacion();
        $evaluacionId = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($evaluacionId <= 0) {
            $this->responderJson(['ok' => false, 'mensaje' => 'Parametro id requerido.'], 422);
            return;
        }

        try {
            $data = $this->patrimonialModel->obtenerResultados($evaluacionId);
            if ($data === null) {
                $this->responderJson(['ok' => false, 'mensaje' => 'Evaluacion no encontrada.'], 404);
                return;
            }

            $this->responderJson(['ok' => true, 'data' => $data]);
        } catch (Throwable $error) {
            $this->responderJson(['ok' => false, 'mensaje' => $error->getMessage()], 500);
        }
    }

    private function armarResumen(array $evaluaciones): array
    {
        $total = count($evaluaciones);
        $invertir = 0;
        $vpnPositivo = 0;
        $valorPortafolio = 0.0;

        foreach ($evaluaciones as $fila) {
            $valorPortafolio += (float)($fila['valor_comercial'] ?? 0);
            if (((float)($fila['vpn'] ?? 0)) > 0) {
                $vpnPositivo++;
            }
            if (strtoupper(trim((string)($fila['recomendacion'] ?? ''))) === 'INVERTIR') {
                $invertir++;
            }
        }

        return [
            'total' => $total,
            'recomendadas_invertir' => $invertir,
            'vpn_positivo' => $vpnPositivo,
            'valor_portafolio' => $valorPortafolio,
        ];
    }

    private function parsearReglas(string $reglasRaw): array
    {
        $json = json_decode($reglasRaw, true);
        if (is_array($json)) {
            return $json;
        }

        return [
            'flujo_bajo_pct' => 0.03,
            'capex_alto_pct_ingreso' => 0.25,
            'ocupacion_riesgo_alto_pct' => 60,
            'tir_riesgo_alto_pct' => 0,
        ];
    }

    private function parsearCatalogo(string $raw): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $catalogo = [];
        foreach ($lineas as $linea) {
            $valor = trim((string)$linea);
            if ($valor === '') {
                continue;
            }
            $catalogo[] = $valor;
        }

        return $catalogo;
    }

    private function normalizarCatalogoTiposActivo(array $catalogo): array
    {
        $base = [
            'Apartaestudio',
            'Apartamento',
            'Bodega',
            'Casa',
            'Casa lote',
            'Consultorio',
            'Edificio',
            'Finca',
            'Hotel',
            'Local',
            'Lote',
            'Oficina',
            'Proyecto',
        ];

        $normalizado = [];
        foreach (array_merge($catalogo, $base) as $item) {
            $valor = trim((string)$item);
            if ($valor === '') {
                continue;
            }
            $llave = strtolower($valor);
            if (isset($normalizado[$llave])) {
                continue;
            }
            $normalizado[$llave] = $valor;
        }

        return array_values($normalizado);
    }

    private function parsearCatalogoConAyuda(string $raw, array $fallback): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $catalogo = [];

        foreach ($lineas as $linea) {
            $valor = trim((string)$linea);
            if ($valor === '') {
                continue;
            }

            $partes = array_map(static fn ($item): string => trim((string)$item), explode('|', $valor));
            $codigo = (string)($partes[0] ?? '');
            $etiqueta = (string)($partes[1] ?? $codigo);
            $ayuda = (string)($partes[2] ?? '');
            $extraVacancia = (string)($partes[3] ?? '');

            if ($codigo === '') {
                $codigo = $etiqueta;
            }
            if ($etiqueta === '') {
                $etiqueta = $codigo;
            }
            if ($codigo === '') {
                continue;
            }

            $catalogo[] = [
                'codigo' => $codigo,
                'etiqueta' => $etiqueta,
                'ayuda' => $ayuda,
                'vacancia_pct' => $extraVacancia !== '' ? max(0.0, min(100.0, (float)numero_seguro($extraVacancia))) : null,
            ];
        }

        return $catalogo !== [] ? $catalogo : $fallback;
    }

    private function parsearCatalogoGastosOperativos(string $raw, array $fallback): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $catalogo = [];
        $basesPermitidas = ['ingreso_bruto', 'canon_anual', 'valor_comercial', 'valor_catastral', 'area_m2', 'manual'];

        foreach ($lineas as $linea) {
            $valor = trim((string)$linea);
            if ($valor === '') {
                continue;
            }
            $partes = array_map(static fn ($item): string => trim((string)$item), explode('|', $valor));
            $codigo = (string)($partes[0] ?? '');
            $etiqueta = (string)($partes[1] ?? $codigo);
            $baseDefault = strtolower((string)($partes[2] ?? 'ingreso_bruto'));
            $pctSugerido = (float)numero_seguro($partes[3] ?? 0);
            $ayuda = (string)($partes[4] ?? '');

            if ($codigo === '') {
                continue;
            }
            if ($etiqueta === '') {
                $etiqueta = $codigo;
            }
            if (!in_array($baseDefault, $basesPermitidas, true)) {
                $baseDefault = 'ingreso_bruto';
            }

            $catalogo[] = [
                'codigo' => $codigo,
                'etiqueta' => $etiqueta,
                'base_default' => $baseDefault,
                'pct_sugerido' => $pctSugerido,
                'ayuda' => $ayuda,
            ];
        }

        return $catalogo !== [] ? $catalogo : $fallback;
    }

    private function parsearCatalogoPlantillasGasto(string $raw, array $fallback): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $catalogo = [];

        foreach ($lineas as $linea) {
            $valor = trim((string)$linea);
            if ($valor === '') {
                continue;
            }

            $partes = array_map(static fn ($item): string => trim((string)$item), explode('|', $valor));
            $codigo = strtolower((string)($partes[0] ?? ''));
            $etiqueta = (string)($partes[1] ?? $codigo);
            $tiposCsv = (string)($partes[2] ?? '*');
            $descripcion = (string)($partes[3] ?? '');

            if ($codigo === '') {
                continue;
            }
            if ($etiqueta === '') {
                $etiqueta = $codigo;
            }

            $tipos = [];
            foreach (explode(',', $tiposCsv) as $tipo) {
                $tipoLimpio = strtolower(trim((string)$tipo));
                if ($tipoLimpio === '') {
                    continue;
                }
                if (!in_array($tipoLimpio, $tipos, true)) {
                    $tipos[] = $tipoLimpio;
                }
            }
            if ($tipos === []) {
                $tipos = ['*'];
            }

            $catalogo[] = [
                'codigo' => $codigo,
                'etiqueta' => $etiqueta,
                'tipos' => $tipos,
                'descripcion' => $descripcion,
            ];
        }

        return $catalogo !== [] ? $catalogo : $fallback;
    }

    private function parsearCatalogoPlantillaGasto(string $raw, array $fallback): array
    {
        return $this->parsearCatalogoPlantillasGasto($raw, $fallback);
    }

    private function parsearCatalogoPlantillasGastoDetalle(string $raw, array $fallback): array
    {
        $lineas = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $catalogo = [];
        $basesPermitidas = ['ingreso_bruto', 'canon_anual', 'valor_comercial', 'valor_catastral', 'area_m2', 'manual'];

        foreach ($lineas as $linea) {
            $valor = trim((string)$linea);
            if ($valor === '') {
                continue;
            }

            $partes = array_map(static fn ($item): string => trim((string)$item), explode('|', $valor));
            $plantillaCodigo = strtolower((string)($partes[0] ?? ''));
            $gastoCodigo = strtolower(trim((string)($partes[1] ?? '')));
            $aplica = strtolower((string)($partes[2] ?? 'si')) === 'no' ? 'no' : 'si';
            $baseDefault = strtolower((string)($partes[3] ?? 'ingreso_bruto'));
            $pctSugerido = max(0.0, (float)numero_seguro($partes[4] ?? 0));

            if ($plantillaCodigo === '' || $gastoCodigo === '') {
                continue;
            }
            if (!in_array($baseDefault, $basesPermitidas, true)) {
                $baseDefault = 'ingreso_bruto';
            }

            $catalogo[] = [
                'plantilla_codigo' => $plantillaCodigo,
                'gasto_codigo' => $gastoCodigo,
                'aplica' => $aplica,
                'base_default' => $baseDefault,
                'pct_sugerido' => $pctSugerido,
            ];
        }

        return $catalogo !== [] ? $catalogo : $fallback;
    }

    private function parsearCatalogoPlantillaGastoDetalle(string $raw, array $fallback): array
    {
        return $this->parsearCatalogoPlantillasGastoDetalle($raw, $fallback);
    }

    private function anexarRubrosBaseGastos(array $catalogo): array
    {
        $baseMinimo = [
            'comision_administracion' => [
                'codigo' => 'comision_administracion',
                'etiqueta' => 'Comision inmobiliaria (administracion)',
                'base_default' => 'ingreso_bruto',
                'pct_sugerido' => 1.5,
                'ayuda' => 'Porcentaje que cobra la inmobiliaria por administrar el inmueble y su cartera.',
            ],
            'predial_principal' => [
                'codigo' => 'predial_principal',
                'etiqueta' => 'Predial principal',
                'base_default' => 'valor_catastral',
                'pct_sugerido' => 1.0,
                'ayuda' => 'Impuesto predial anual del inmueble. Puede modelarse por tasa o por valor real anual.',
            ],
            'seguros_principales' => [
                'codigo' => 'seguros_principales',
                'etiqueta' => 'Seguros principales',
                'base_default' => 'valor_comercial',
                'pct_sugerido' => 0.35,
                'ayuda' => 'Polizas del activo (todo riesgo, incendio, responsabilidad civil u otras aplicables).',
            ],
            'mantenimiento_base' => [
                'codigo' => 'mantenimiento_base',
                'etiqueta' => 'Mantenimiento base',
                'base_default' => 'valor_comercial',
                'pct_sugerido' => 1.2,
                'ayuda' => 'Conservacion anual recurrente del activo para sostener su operacion.',
            ],
            'capex_base' => [
                'codigo' => 'capex_base',
                'etiqueta' => 'CAPEX base',
                'base_default' => 'valor_comercial',
                'pct_sugerido' => 0.8,
                'ayuda' => 'Reinversion anual en mejoras o reposiciones relevantes de mediano/largo plazo.',
            ],
        ];

        $mapa = [];
        foreach ($catalogo as $item) {
            if (!is_array($item)) {
                continue;
            }
            $codigo = strtolower(trim((string)($item['codigo'] ?? '')));
            if ($codigo === '') {
                continue;
            }
            $mapa[$codigo] = [
                'codigo' => $codigo,
                'etiqueta' => trim((string)($item['etiqueta'] ?? $codigo)),
                'base_default' => strtolower(trim((string)($item['base_default'] ?? 'ingreso_bruto'))),
                'pct_sugerido' => max(0.0, (float)($item['pct_sugerido'] ?? 0)),
                'ayuda' => trim((string)($item['ayuda'] ?? '')),
            ];
        }

        foreach ($baseMinimo as $codigo => $def) {
            if (!isset($mapa[$codigo])) {
                $mapa[$codigo] = $def;
                continue;
            }
            if ($codigo === 'comision_administracion') {
                // Homologa nombre academico para evitar confusion en analistas.
                $mapa[$codigo]['etiqueta'] = $def['etiqueta'];
                $mapa[$codigo]['ayuda'] = $def['ayuda'];
            }
        }

        $prioridad = array_flip(array_keys($baseMinimo));
        $salida = array_values($mapa);
        usort($salida, static function (array $a, array $b) use ($prioridad): int {
            $ca = strtolower(trim((string)($a['codigo'] ?? '')));
            $cb = strtolower(trim((string)($b['codigo'] ?? '')));
            $pa = $prioridad[$ca] ?? 9999;
            $pb = $prioridad[$cb] ?? 9999;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strcmp((string)($a['etiqueta'] ?? ''), (string)($b['etiqueta'] ?? ''));
        });

        return $salida;
    }

    private function anexarRubrosBasePlantillasDetalle(array $detalles, array $plantillas): array
    {
        $defaults = [
            'comision_administracion' => ['aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.5],
            'predial_principal' => ['aplica' => 'si', 'base_default' => 'valor_catastral', 'pct_sugerido' => 1.0],
            'seguros_principales' => ['aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.35],
            'mantenimiento_base' => ['aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 1.2],
            'capex_base' => ['aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.8],
        ];

        $mapa = [];
        foreach ($detalles as $item) {
            if (!is_array($item)) {
                continue;
            }
            $p = strtolower(trim((string)($item['plantilla_codigo'] ?? '')));
            $g = strtolower(trim((string)($item['gasto_codigo'] ?? '')));
            if ($p === '' || $g === '') {
                continue;
            }
            $mapa[$p . '|' . $g] = [
                'plantilla_codigo' => $p,
                'gasto_codigo' => $g,
                'aplica' => strtolower(trim((string)($item['aplica'] ?? 'si'))) === 'no' ? 'no' : 'si',
                'base_default' => strtolower(trim((string)($item['base_default'] ?? 'ingreso_bruto'))),
                'pct_sugerido' => max(0.0, (float)($item['pct_sugerido'] ?? 0)),
            ];
        }

        foreach ($plantillas as $plantilla) {
            $p = strtolower(trim((string)($plantilla['codigo'] ?? '')));
            if ($p === '') {
                continue;
            }
            foreach ($defaults as $g => $def) {
                $k = $p . '|' . $g;
                if (!isset($mapa[$k])) {
                    $mapa[$k] = [
                        'plantilla_codigo' => $p,
                        'gasto_codigo' => $g,
                        'aplica' => $def['aplica'],
                        'base_default' => $def['base_default'],
                        'pct_sugerido' => $def['pct_sugerido'],
                    ];
                }
            }
        }

        return array_values($mapa);
    }

    private function construirMapaPlantillasGasto(array $plantillas, array $detalles, array $gastosCatalogo): array
    {
        $gastosPermitidos = [];
        foreach ($gastosCatalogo as $gasto) {
            $codigo = strtolower(trim((string)($gasto['codigo'] ?? '')));
            if ($codigo === '') {
                continue;
            }
            $gastosPermitidos[$codigo] = true;
        }
        if (isset($gastosPermitidos['impuestos_adicionales']) && !isset($gastosPermitidos['impuestos_no_predial'])) {
            $gastosPermitidos['impuestos_no_predial'] = true;
        }
        if (isset($gastosPermitidos['impuestos_no_predial']) && !isset($gastosPermitidos['impuestos_adicionales'])) {
            $gastosPermitidos['impuestos_adicionales'] = true;
        }

        $mapa = [];
        foreach ($plantillas as $plantilla) {
            $codigo = strtolower(trim((string)($plantilla['codigo'] ?? '')));
            if ($codigo === '') {
                continue;
            }
            $mapa[$codigo] = [
                'codigo' => $codigo,
                'etiqueta' => trim((string)($plantilla['etiqueta'] ?? $codigo)),
                'tipos' => array_values(array_unique(array_map(
                    static fn ($item): string => strtolower(trim((string)$item)),
                    is_array($plantilla['tipos'] ?? null) ? $plantilla['tipos'] : []
                ))),
                'descripcion' => trim((string)($plantilla['descripcion'] ?? '')),
                'items' => [],
            ];
        }

        foreach ($detalles as $itemDetalle) {
            $plantillaCodigo = strtolower(trim((string)($itemDetalle['plantilla_codigo'] ?? '')));
            $gastoCodigo = strtolower(trim((string)($itemDetalle['gasto_codigo'] ?? '')));
            if ($plantillaCodigo === '' || $gastoCodigo === '') {
                continue;
            }
            if (!isset($mapa[$plantillaCodigo])) {
                continue;
            }
            if (!isset($gastosPermitidos[$gastoCodigo])) {
                continue;
            }
            if ($gastoCodigo === 'impuestos_no_predial' && isset($gastosPermitidos['impuestos_adicionales'])) {
                $gastoCodigo = 'impuestos_adicionales';
            }
            if ($gastoCodigo === 'impuestos_adicionales' && isset($gastosPermitidos['impuestos_no_predial'])) {
                $gastoCodigo = isset($gastosPermitidos['impuestos_adicionales']) ? 'impuestos_adicionales' : 'impuestos_no_predial';
            }

            $mapa[$plantillaCodigo]['items'][$gastoCodigo] = [
                'aplica' => strtolower(trim((string)($itemDetalle['aplica'] ?? 'si'))) === 'no' ? 'no' : 'si',
                'base' => strtolower(trim((string)($itemDetalle['base_default'] ?? 'ingreso_bruto'))),
                'pct_sugerido' => max(0.0, (float)($itemDetalle['pct_sugerido'] ?? 0)),
            ];
        }

        return $mapa;
    }

    private function catalogoObjetivosInversionDefecto(): array
    {
        return [
            ['codigo' => 'renta', 'etiqueta' => 'Renta', 'ayuda' => 'Significa priorizar caja periodica. Impacto: el motor exige mayor flujo y ocupacion.'],
            ['codigo' => 'valorizacion', 'etiqueta' => 'Valorizacion', 'ayuda' => 'Significa priorizar valor de salida. Impacto: se exige mejor relacion salida/inversion.'],
            ['codigo' => 'mixto', 'etiqueta' => 'Mixto', 'ayuda' => 'Significa equilibrio entre caja y salida. Impacto: umbrales intermedios en ambos frentes.'],
            ['codigo' => 'preservacion', 'etiqueta' => 'Preservacion de capital', 'ayuda' => 'Significa proteger principal. Impacto: umbrales mas estrictos de VPN y riesgo.'],
        ];
    }

    private function catalogoPerfilesRiesgoDefecto(): array
    {
        return [
            ['codigo' => 'conservador', 'etiqueta' => 'Conservador', 'ayuda' => 'Tolera baja volatilidad. Impacto: sube exigencia de TIR/ROI y reduce payback maximo.'],
            ['codigo' => 'moderado', 'etiqueta' => 'Moderado', 'ayuda' => 'Balancea retorno y riesgo. Impacto: conserva umbrales base del modelo.'],
            ['codigo' => 'agresivo', 'etiqueta' => 'Agresivo', 'ayuda' => 'Acepta mayor volatilidad. Impacto: flexibiliza umbrales y amplia ventana de recuperacion.'],
        ];
    }

    private function catalogoPrioridadesDecisionDefecto(): array
    {
        return [
            ['codigo' => 'rentabilidad', 'etiqueta' => 'Rentabilidad', 'ayuda' => 'Prioriza retorno. Impacto: mayor peso de TIR, ROI y VPN.'],
            ['codigo' => 'liquidez', 'etiqueta' => 'Liquidez', 'ayuda' => 'Prioriza caja. Impacto: exige flujo anual alto y payback mas corto.'],
            ['codigo' => 'equilibrio', 'etiqueta' => 'Equilibrio riesgo-retorno', 'ayuda' => 'Prioriza balance. Impacto: combina retorno y liquidez sin extremos.'],
            ['codigo' => 'seguridad', 'etiqueta' => 'Seguridad juridica y operativa', 'ayuda' => 'Prioriza control. Impacto: endurece filtros de riesgo operativo.'],
        ];
    }

    private function catalogoFuentesValorComercialDefecto(): array
    {
        return [
            ['codigo' => 'avaluo_externo', 'etiqueta' => 'Avaluo externo', 'ayuda' => 'Valor soportado por avaluador independiente o firma especializada.'],
            ['codigo' => 'comparables_mercado', 'etiqueta' => 'Comparables de mercado', 'ayuda' => 'Valor estimado con operaciones similares recientes en la misma zona.'],
            ['codigo' => 'broker_inmobiliario', 'etiqueta' => 'Broker inmobiliario', 'ayuda' => 'Valor referencial definido por comercializador experto del segmento.'],
            ['codigo' => 'interno_comite', 'etiqueta' => 'Comite interno', 'ayuda' => 'Valor definido por comite tecnico interno con soporte documental.'],
        ];
    }

    private function catalogoEstadosOcupacionalesDefecto(): array
    {
        return [
            ['codigo' => 'ocupado_total', 'etiqueta' => 'Ocupado 100%', 'ayuda' => 'Activo con ocupacion plena y estabilidad operativa.', 'vacancia_pct' => 0.0],
            ['codigo' => 'ocupado_parcial', 'etiqueta' => 'Ocupado parcial', 'ayuda' => 'Activo con ocupacion parcial y exposicion moderada a vacancia.', 'vacancia_pct' => 30.0],
            ['codigo' => 'vacante_total', 'etiqueta' => 'Vacante total', 'ayuda' => 'Activo sin ocupacion vigente; requiere estrategia de colocacion.', 'vacancia_pct' => 100.0],
            ['codigo' => 'en_adecuacion', 'etiqueta' => 'En adecuacion', 'ayuda' => 'Activo en obra o ajuste tecnico previo a la operacion comercial.', 'vacancia_pct' => 100.0],
        ];
    }

    private function catalogoPertenenciaPhDefecto(): array
    {
        return [
            ['codigo' => 'si', 'etiqueta' => 'Pertenece a PH', 'ayuda' => 'Aplica para propiedad horizontal. Debe capturarse area privada.'],
            ['codigo' => 'no', 'etiqueta' => 'No pertenece a PH', 'ayuda' => 'No aplica area privada en el modelo de datos del activo.'],
        ];
    }

    private function catalogoGastosOperativosDefecto(): array
    {
        return [
            ['codigo' => 'servicios_no_recuperables', 'etiqueta' => 'Servicios no recuperables', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.0, 'ayuda' => 'Servicios publicos o cuotas que no se trasladan al arrendatario.'],
            ['codigo' => 'aseo_vigilancia', 'etiqueta' => 'Aseo y vigilancia', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.8, 'ayuda' => 'Costos de operacion y seguridad del activo.'],
            ['codigo' => 'comision_administracion', 'etiqueta' => 'Comision administracion externa', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.5, 'ayuda' => 'Comision por gestion comercial/administrativa del activo.'],
            ['codigo' => 'vacancia_comercial', 'etiqueta' => 'Costo comercial vacancia', 'base_default' => 'canon_anual', 'pct_sugerido' => 0.5, 'ayuda' => 'Publicidad, corretaje y alistamiento para recolocacion.'],
            ['codigo' => 'gastos_juridicos', 'etiqueta' => 'Gastos juridicos y notariales', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.4, 'ayuda' => 'Contratos, cobranzas y gestion legal.'],
            ['codigo' => 'impuestos_adicionales', 'etiqueta' => 'Impuestos y tasas adicionales', 'base_default' => 'valor_catastral', 'pct_sugerido' => 0.15, 'ayuda' => 'Impuestos distintos al predial y tasas locales.'],
            ['codigo' => 'tecnologia_operativa', 'etiqueta' => 'Tecnologia operativa', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.2, 'ayuda' => 'Software, plataformas y monitoreo operativo.'],
            ['codigo' => 'seguimiento_cartera', 'etiqueta' => 'Gestion de recaudo y cartera', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.35, 'ayuda' => 'Seguimiento de pagos, recaudo y cobranza administrativa.'],
            ['codigo' => 'reserva_imprevistos', 'etiqueta' => 'Reserva de imprevistos', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.0, 'ayuda' => 'Bolsa para contingencias no previstas.'],
            ['codigo' => 'adecuaciones_menores', 'etiqueta' => 'Adecuaciones menores', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.25, 'ayuda' => 'Ajustes menores para mantener el activo en operacion.'],
        ];
    }

    private function catalogoPlantillasGastoDefecto(): array
    {
        return [
            [
                'codigo' => 'residencial_estandar',
                'etiqueta' => 'Residencial estandar',
                'tipos' => ['apartaestudio', 'apartamento', 'casa', 'casa lote'],
                'descripcion' => 'Plantilla recomendada para renta residencial tradicional.',
            ],
            [
                'codigo' => 'comercial_urbano',
                'etiqueta' => 'Comercial urbano',
                'tipos' => ['local', 'oficina', 'bodega', 'consultorio', 'edificio'],
                'descripcion' => 'Plantilla para activos comerciales con mayor operacion y vacancia tecnica.',
            ],
            [
                'codigo' => 'lote_desarrollo',
                'etiqueta' => 'Lote y desarrollo',
                'tipos' => ['lote', 'proyecto', 'finca'],
                'descripcion' => 'Plantilla orientada a suelo, preoperativos y costos de desarrollo.',
            ],
            [
                'codigo' => 'hospitalidad',
                'etiqueta' => 'Hospitalidad',
                'tipos' => ['hotel'],
                'descripcion' => 'Plantilla para activos de hoteleria y servicios intensivos.',
            ],
            [
                'codigo' => 'general_mixto',
                'etiqueta' => 'General mixto',
                'tipos' => ['*'],
                'descripcion' => 'Plantilla comodin para tipologias no clasificadas.',
            ],
        ];
    }

    private function catalogoPlantillasGastoDetalleDefecto(): array
    {
        return [
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'servicios_no_recuperables', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.2],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'aseo_vigilancia', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.9],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'comision_administracion', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.5],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'vacancia_comercial', 'aplica' => 'si', 'base_default' => 'canon_anual', 'pct_sugerido' => 0.6],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'gastos_juridicos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.4],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'impuestos_adicionales', 'aplica' => 'si', 'base_default' => 'valor_catastral', 'pct_sugerido' => 0.12],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'tecnologia_operativa', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.15],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'seguimiento_cartera', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.35],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'reserva_imprevistos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.0],
            ['plantilla_codigo' => 'residencial_estandar', 'gasto_codigo' => 'adecuaciones_menores', 'aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.2],

            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'servicios_no_recuperables', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.5],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'aseo_vigilancia', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.3],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'comision_administracion', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 2.0],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'vacancia_comercial', 'aplica' => 'si', 'base_default' => 'canon_anual', 'pct_sugerido' => 0.9],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'gastos_juridicos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.7],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'impuestos_adicionales', 'aplica' => 'si', 'base_default' => 'valor_catastral', 'pct_sugerido' => 0.18],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'tecnologia_operativa', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.3],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'seguimiento_cartera', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.5],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'reserva_imprevistos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.3],
            ['plantilla_codigo' => 'comercial_urbano', 'gasto_codigo' => 'adecuaciones_menores', 'aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.35],

            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'servicios_no_recuperables', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.5],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'aseo_vigilancia', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.6],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'comision_administracion', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.6],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'vacancia_comercial', 'aplica' => 'si', 'base_default' => 'canon_anual', 'pct_sugerido' => 0.3],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'gastos_juridicos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.8],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'impuestos_adicionales', 'aplica' => 'si', 'base_default' => 'valor_catastral', 'pct_sugerido' => 0.25],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'tecnologia_operativa', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.1],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'seguimiento_cartera', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.2],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'reserva_imprevistos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.4],
            ['plantilla_codigo' => 'lote_desarrollo', 'gasto_codigo' => 'adecuaciones_menores', 'aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.5],

            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'servicios_no_recuperables', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 2.0],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'aseo_vigilancia', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.8],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'comision_administracion', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 2.2],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'vacancia_comercial', 'aplica' => 'si', 'base_default' => 'canon_anual', 'pct_sugerido' => 1.2],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'gastos_juridicos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.6],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'impuestos_adicionales', 'aplica' => 'si', 'base_default' => 'valor_catastral', 'pct_sugerido' => 0.16],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'tecnologia_operativa', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.45],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'seguimiento_cartera', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.5],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'reserva_imprevistos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.6],
            ['plantilla_codigo' => 'hospitalidad', 'gasto_codigo' => 'adecuaciones_menores', 'aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.45],

            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'servicios_no_recuperables', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.0],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'aseo_vigilancia', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.8],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'comision_administracion', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.5],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'vacancia_comercial', 'aplica' => 'si', 'base_default' => 'canon_anual', 'pct_sugerido' => 0.5],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'gastos_juridicos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.4],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'impuestos_adicionales', 'aplica' => 'si', 'base_default' => 'valor_catastral', 'pct_sugerido' => 0.15],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'tecnologia_operativa', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.2],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'seguimiento_cartera', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 0.35],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'reserva_imprevistos', 'aplica' => 'si', 'base_default' => 'ingreso_bruto', 'pct_sugerido' => 1.0],
            ['plantilla_codigo' => 'general_mixto', 'gasto_codigo' => 'adecuaciones_menores', 'aplica' => 'si', 'base_default' => 'valor_comercial', 'pct_sugerido' => 0.25],
        ];
    }

    private function normalizarCodigoPlantillaGasto(string $codigo, array $catalogoPlantillas): string
    {
        $codigoLimpio = strtolower(trim($codigo));
        if ($codigoLimpio === '') {
            return '';
        }
        foreach ($catalogoPlantillas as $plantilla) {
            $codigoPlantilla = strtolower(trim((string)($plantilla['codigo'] ?? '')));
            if ($codigoPlantilla !== '' && $codigoPlantilla === $codigoLimpio) {
                return $codigoPlantilla;
            }
        }
        return '';
    }

    private function normalizarSeccionPatrimonial(string $seccion): string
    {
        $seccion = strtolower(trim($seccion));
        if ($seccion === 'cap5') {
            return 'operacion';
        }
        if ($seccion === 'cap6') {
            return 'historial';
        }
        $permitidas = ['operacion', 'cap1', 'cap2', 'cap3', 'cap4', 'historial'];
        return in_array($seccion, $permitidas, true) ? $seccion : 'operacion';
    }

    private function obtenerCapitulosAcademiaPatrimonial(): array
    {
        return [
            [
                'id' => 'cap1',
                'titulo' => '1. Vision y proposito',
                'texto' => 'Capitulo academico para contextualizar al analista sobre el alcance del modelo, su enfoque estrategico y su uso profesional.',
            ],
            [
                'id' => 'cap2',
                'titulo' => '2. Modelo de datos completo',
                'texto' => 'Estructura de captura del activo, variables base y horizonte. Sin dato de entrada consistente no hay resultado confiable.',
            ],
            [
                'id' => 'cap3',
                'titulo' => '3. Logica financiera detallada',
                'texto' => 'Transforma ingresos y egresos en flujo proyectado para calcular VPN, TIR, ROI y payback con supuestos explicitos.',
            ],
            [
                'id' => 'cap4',
                'titulo' => '4. Motor de decision',
                'texto' => 'Capitulo de parametrizacion estrategica y umbrales: aqui se define como el motor tomara la decision final.',
            ],
        ];
    }

    private function obtenerImportanciasPatrimoniales(): array
    {
        return [
            'cap1' => 'Orienta al analista con criterio academico para interpretar el activo como oportunidad de negocio.',
            'cap2' => 'Define la calidad de la base de datos. Sin datos estructurados no hay calculo confiable.',
            'cap3' => 'Convierte datos en flujo financiero para medir rentabilidad y riesgo con rigor tecnico.',
            'cap4' => 'Parametriza objetivo, riesgo, prioridad y umbrales para estandarizar recomendaciones.',
        ];
    }

    private function obtenerBorradorPatrimonial(): array
    {
        $borrador = $_SESSION['patrimonial_borrador'] ?? [];
        return is_array($borrador) ? $borrador : [];
    }

    private function guardarBorradorPatrimonial(array $borrador): void
    {
        $_SESSION['patrimonial_borrador'] = $borrador;
    }

    private function construirFlujoPatrimonial(array $borrador): array
    {
        $objetivo = strtolower(trim((string)($borrador['objetivo_inversion'] ?? 'renta')));
        if (!in_array($objetivo, ['renta', 'valorizacion', 'mixto', 'preservacion'], true)) {
            $objetivo = 'renta';
        }
        $perfil = strtolower(trim((string)($borrador['perfil_riesgo_objetivo'] ?? 'moderado')));
        if (!in_array($perfil, ['conservador', 'moderado', 'agresivo'], true)) {
            $perfil = 'moderado';
        }
        $prioridad = strtolower(trim((string)($borrador['prioridad_decision'] ?? 'rentabilidad')));
        if (!in_array($prioridad, ['rentabilidad', 'liquidez', 'equilibrio', 'seguridad'], true)) {
            $prioridad = 'rentabilidad';
        }
        $criterio = strtolower(trim((string)($borrador['criterio_riesgo'] ?? 'moderado')));
        if (!in_array($criterio, ['conservador', 'moderado', 'agresivo'], true)) {
            $criterio = 'moderado';
        }
        $nivel = strtolower(trim((string)($borrador['nivel_exigencia'] ?? 'medio')));
        if (!in_array($nivel, ['estricto', 'medio', 'flexible'], true)) {
            $nivel = 'medio';
        }
        $cap1Completo = true; // Capitulo 1 es academico/descriptivo.
        $cap2Completo = trim((string)($borrador['nombre_activo'] ?? '')) !== ''
            && trim((string)($borrador['tipo_activo'] ?? '')) !== ''
            && trim((string)($borrador['categoria'] ?? '')) !== ''
            && trim((string)($borrador['uso'] ?? '')) !== ''
            && trim((string)($borrador['ciudad'] ?? '')) !== ''
            && (float)($borrador['valor_comercial'] ?? 0) > 0
            && (int)($borrador['horizonte'] ?? 0) > 0;
        $cap3Completo = (float)($borrador['canon'] ?? 0) > 0
            && trim((string)($borrador['frecuencia'] ?? '')) !== ''
            && (float)($borrador['tasa_descuento'] ?? 0) > 0
            && (float)($borrador['tasa_objetivo'] ?? 0) > 0;
        $cap4Completo = $objetivo !== '' && $perfil !== '' && $prioridad !== '' && $criterio !== '' && $nivel !== '';
        return [
            'cap1' => $cap1Completo,
            'cap2' => $cap2Completo,
            'cap3' => $cap3Completo,
            'cap4' => $cap4Completo,
            'operacion' => $cap2Completo && $cap3Completo,
            'faltantes_calculo' => $this->faltantesParaCalculo($borrador),
        ];
    }

    private function faltantesParaCalculo(array $borrador): array
    {
        $faltantes = [];
        if (trim((string)($borrador['nombre_activo'] ?? '')) === '') {
            $faltantes[] = 'Nombre activo';
        }
        if (trim((string)($borrador['tipo_activo'] ?? '')) === '') {
            $faltantes[] = 'Tipo activo';
        }
        if (trim((string)($borrador['categoria'] ?? '')) === '') {
            $faltantes[] = 'Categoria';
        }
        if (trim((string)($borrador['uso'] ?? '')) === '') {
            $faltantes[] = 'Uso';
        }
        if (trim((string)($borrador['ciudad'] ?? '')) === '') {
            $faltantes[] = 'Ciudad';
        }
        if ((float)($borrador['valor_comercial'] ?? 0) <= 0) {
            $faltantes[] = 'Valor comercial';
        }
        if ((int)($borrador['horizonte'] ?? 0) <= 0) {
            $faltantes[] = 'Horizonte';
        }
        if ((float)($borrador['canon'] ?? 0) <= 0) {
            $faltantes[] = 'Canon base';
        }
        if ((float)($borrador['tasa_descuento'] ?? 0) <= 0) {
            $faltantes[] = 'Tasa de descuento';
        }
        if ((float)($borrador['tasa_objetivo'] ?? 0) <= 0) {
            $faltantes[] = 'Tasa objetivo';
        }
        return $faltantes;
    }

    private function armarPayloadCalculoDesdeBorrador(array $borrador): array
    {
        $pertenecePh = $this->normalizarPertenenciaPh((string)($borrador['pertenece_ph'] ?? 'no'));
        $areaTerreno = (float)($borrador['area_terreno_m2'] ?? 0);
        $areaConstruida = (float)($borrador['area_construida_m2'] ?? ($borrador['area_m2'] ?? 0));
        $areaPrivada = (float)($borrador['area_privada_m2'] ?? 0);
        if ($pertenecePh === 'si') {
            $areaTerreno = 0.0;
            $areaConstruida = 0.0;
        } else {
            $areaPrivada = 0.0;
        }
        $tipoActivo = (string)($borrador['tipo_activo'] ?? 'Inmueble');
        $areaBaseM2 = $this->resolverAreaAnalisis($tipoActivo, $pertenecePh, $areaTerreno, $areaConstruida, $areaPrivada);
        $vacanciaPct = max(0.0, min(100.0, (float)($borrador['vacancia_pct'] ?? 0)));
        $ocupacionCap3 = max(0.0, min(100.0, (float)($borrador['ocupacion'] ?? 95)));
        $ocupacionPorVacancia = max(0.0, 100.0 - $vacanciaPct);
        $ocupacionEfectiva = $vacanciaPct > 0 ? min($ocupacionCap3, $ocupacionPorVacancia) : $ocupacionCap3;

        $payload = [
            'objetivo_inversion' => (string)($borrador['objetivo_inversion'] ?? 'renta'),
            'perfil_riesgo_objetivo' => (string)($borrador['perfil_riesgo_objetivo'] ?? 'moderado'),
            'prioridad_decision' => (string)($borrador['prioridad_decision'] ?? 'rentabilidad'),
            'cliente_contexto_id' => (int)($borrador['cliente_contexto_id'] ?? 0),
            'cliente_contexto_nombre' => (string)($borrador['cliente_contexto_nombre'] ?? ''),
            'cliente_contexto_identificacion' => (string)($borrador['cliente_contexto_identificacion'] ?? ''),
            'inmueble_contexto_id' => (int)($borrador['inmueble_contexto_id'] ?? 0),
            'inmueble_contexto_nombre' => (string)($borrador['inmueble_contexto_nombre'] ?? ''),
            'nombre_activo' => (string)($borrador['nombre_activo'] ?? ''),
            'tipo_activo' => $tipoActivo,
            'categoria' => (string)($borrador['categoria'] ?? ''),
            'uso' => (string)($borrador['uso'] ?? ''),
            'ciudad' => (string)($borrador['ciudad'] ?? 'Bogota'),
            'valor_comercial' => (float)($borrador['valor_comercial'] ?? 0),
            'valor_catastral' => (float)($borrador['valor_catastral'] ?? 0),
            'valor_salida' => (float)($borrador['valor_salida'] ?? 0),
            'inversion_valor_compra' => (float)($borrador['inversion_valor_compra'] ?? ($borrador['valor_comercial'] ?? 0)),
            'inversion_modo_costos' => (string)($borrador['inversion_modo_costos'] ?? 'estimado_api'),
            'inversion_tasa_notaria_pct' => (float)($borrador['inversion_tasa_notaria_pct'] ?? 0),
            'inversion_tasa_registro_pct' => (float)($borrador['inversion_tasa_registro_pct'] ?? 0),
            'inversion_tasa_impuestos_pct' => (float)($borrador['inversion_tasa_impuestos_pct'] ?? 0),
            'inversion_tasa_comision_pct' => (float)($borrador['inversion_tasa_comision_pct'] ?? 0),
            'inversion_costo_notaria' => (float)($borrador['inversion_costo_notaria'] ?? 0),
            'inversion_costo_registro' => (float)($borrador['inversion_costo_registro'] ?? 0),
            'inversion_costo_impuestos' => (float)($borrador['inversion_costo_impuestos'] ?? 0),
            'inversion_costo_comision' => (float)($borrador['inversion_costo_comision'] ?? 0),
            'inversion_costo_estudio_titulos' => (float)($borrador['inversion_costo_estudio_titulos'] ?? 0),
            'inversion_costo_adecuaciones' => (float)($borrador['inversion_costo_adecuaciones'] ?? 0),
            'inversion_costo_otros' => (float)($borrador['inversion_costo_otros'] ?? 0),
            'inversion_costos_incurridos_total' => (float)($borrador['inversion_costos_incurridos_total'] ?? 0),
            'inversion_inicial_total' => (float)($borrador['inversion_inicial_total'] ?? 0),
            'horizonte' => (int)($borrador['horizonte'] ?? 10),
            'pertenece_ph' => $pertenecePh,
            'area_terreno_m2' => $areaTerreno,
            'area_construida_m2' => $areaConstruida,
            'area_privada_m2' => $areaPrivada,
            'area_m2' => $areaBaseM2,
            'vacancia_pct' => $vacanciaPct,
            'antiguedad_anios' => (int)($borrador['antiguedad_anios'] ?? 0),
            'fecha_avaluo' => (string)($borrador['fecha_avaluo'] ?? ''),
            'fuente_valor_comercial' => (string)($borrador['fuente_valor_comercial'] ?? ''),
            'estado_ocupacional' => (string)($borrador['estado_ocupacional'] ?? ''),
            'observaciones_activo' => (string)($borrador['observaciones_activo'] ?? ''),
            'tasa_descuento' => (float)($borrador['tasa_descuento'] ?? 12),
            'tasa_objetivo' => (float)($borrador['tasa_objetivo'] ?? 18),
            'fecha_analisis' => (string)($borrador['fecha_analisis'] ?? date('Y-m-d')),
            'canon' => (float)($borrador['canon'] ?? 0),
            'ocupacion' => $ocupacionEfectiva,
            'otros_ingresos' => (float)($borrador['otros_ingresos'] ?? 0),
            'crecimiento_ingresos' => (float)($borrador['crecimiento_ingresos'] ?? 3),
            'ipc_proyectado_pct' => (float)($borrador['ipc_proyectado_pct'] ?? 0),
            'puntos_adicionales_ingresos_pct' => (float)($borrador['puntos_adicionales_ingresos_pct'] ?? 0),
            'tendencia_ingresos_pp_anual' => (float)($borrador['tendencia_ingresos_pp_anual'] ?? 0),
            'incremento_contrato_anio1_pct' => (float)($borrador['incremento_contrato_anio1_pct'] ?? ($borrador['ipc_proyectado_pct'] ?? 3)),
            'ipc_modo' => (string)($borrador['ipc_modo'] ?? 'automatico'),
            'ipc_metodo' => (string)($borrador['ipc_metodo'] ?? 'mejor_error'),
            'ipc_ajuste_anual_pp' => (float)($borrador['ipc_ajuste_anual_pp'] ?? 0),
            'ipc_historial_json' => json_encode($borrador['ipc_historial'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ipc_proyeccion_json' => json_encode($borrador['ipc_proyeccion'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'descuentos_ingresos_json' => json_encode($borrador['descuentos_analista_ingresos'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'frecuencia' => (string)($borrador['frecuencia'] ?? 'mensual'),
            'administracion' => (float)($borrador['administracion'] ?? 0),
            'predial' => (float)($borrador['predial'] ?? 0),
            'seguros' => (float)($borrador['seguros'] ?? 0),
            'mantenimiento' => (float)($borrador['mantenimiento'] ?? 0),
            'capex' => (float)($borrador['capex'] ?? 0),
            'otros_egresos' => (float)($borrador['otros_egresos'] ?? 0),
            'crecimiento_egresos' => (float)($borrador['crecimiento_egresos'] ?? 4),
            'egresos_modo' => (string)($borrador['egresos_modo'] ?? 'porcentaje_constante'),
            'egresos_proyeccion_json' => json_encode($borrador['egresos_proyeccion'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'criterio_riesgo' => (string)($borrador['criterio_riesgo'] ?? 'moderado'),
            'umbral_vpn_min' => (float)($borrador['umbral_vpn_min'] ?? 0),
            'umbral_tir_min' => (float)($borrador['umbral_tir_min'] ?? 0),
            'umbral_roi_min' => (float)($borrador['umbral_roi_min'] ?? 0),
            'umbral_payback_max' => (float)($borrador['umbral_payback_max'] ?? 0),
            'fuente_datos' => (string)($borrador['fuente_datos'] ?? ''),
            'metodo_valuacion' => (string)($borrador['metodo_valuacion'] ?? ''),
            'responsable_analisis' => (string)($borrador['responsable_analisis'] ?? ''),
            'periodicidad_revision' => (string)($borrador['periodicidad_revision'] ?? ''),
            'observacion_integracion' => (string)($borrador['observacion_integracion'] ?? ''),
        ];

        $escenario = strtolower(trim((string)($borrador['escenario'] ?? 'base')));
        $sensIng = max(0.0, (float)($borrador['sensibilidad_ingresos_pct'] ?? 0));
        $sensEgr = max(0.0, (float)($borrador['sensibilidad_egresos_pct'] ?? 0));
        $sensSal = max(0.0, (float)($borrador['sensibilidad_salida_pct'] ?? 0));

        if ($escenario === 'conservador') {
            $payload['canon'] *= (1 - ($sensIng / 100));
            $payload['otros_ingresos'] *= (1 - ($sensIng / 100));
            $payload['administracion'] *= (1 + ($sensEgr / 100));
            $payload['predial'] *= (1 + ($sensEgr / 100));
            $payload['seguros'] *= (1 + ($sensEgr / 100));
            $payload['mantenimiento'] *= (1 + ($sensEgr / 100));
            $payload['capex'] *= (1 + ($sensEgr / 100));
            $payload['otros_egresos'] *= (1 + ($sensEgr / 100));
            $payload['valor_salida'] *= (1 - ($sensSal / 100));
        } elseif ($escenario === 'agresivo') {
            $payload['canon'] *= (1 + ($sensIng / 100));
            $payload['otros_ingresos'] *= (1 + ($sensIng / 100));
            $payload['valor_salida'] *= (1 + ($sensSal / 100));
        }

        return $payload;
    }

    private function normalizarPertenenciaPh(string $valor): string
    {
        $v = strtolower(trim($valor));
        if (in_array($v, ['si', 's', '1', 'true', 'yes', 'ph', 'pertenece a ph', 'pertenece ph'], true)) {
            return 'si';
        }
        if (str_contains($v, 'pertenece')) {
            return 'si';
        }
        return 'no';
    }

    private function resolverAreaAnalisis(string $tipoActivo, string $pertenecePh, float $areaTerreno, float $areaConstruida, float $areaPrivada): float
    {
        $tipo = strtolower(trim($tipoActivo));
        if (str_contains($tipo, 'lote')) {
            return max(0.0, $areaTerreno);
        }
        if ($pertenecePh === 'si') {
            return max(0.0, $areaPrivada);
        }
        $base = max(0.0, $areaConstruida);
        if ($base <= 0.0) {
            $base = max(0.0, $areaTerreno);
        }
        return $base;
    }

    private function calcularCrecimientoAplicado(float $crecimientoBasePct, float $tendenciaPpAnual, int $horizonte): float
    {
        $h = max(1, min(40, $horizonte));
        if ($h <= 1) {
            return max(-95.0, $crecimientoBasePct);
        }
        return max(-95.0, $crecimientoBasePct + $tendenciaPpAnual);
    }

    private function sincronizarIpcPatrimonialMensual(array $cfgGlobal, bool $forzarSync = false): array
    {
        $serieDefecto = $this->ipcHistoricoDefecto();
        $cacheRaw = (string)($cfgGlobal['patrimonial_ipc_historial_cache_json'] ?? '');
        $serieCache = $this->normalizarSerieIpcDesdeJson($cacheRaw, []);
        $cacheRequiereUpgrade = $this->serieIpcRequiereUpgradePeriodico($serieCache);
        $serieInicial = $serieCache !== [] ? $serieCache : $serieDefecto;

        $estado = $serieCache !== [] ? 'cache' : 'defecto';
        $mensaje = $serieCache !== [] ? 'Serie IPC cargada desde cache local.' : 'Serie IPC cargada desde valores base.';
        $habilitado = ((string)($cfgGlobal['patrimonial_ipc_sync_habilitado'] ?? '1') === '1');
        $url = trim((string)($cfgGlobal['patrimonial_ipc_sync_url'] ?? $this->patrimonialIpcSyncUrlDefecto()));
        $timeout = max(5, min(120, (int)numero_seguro($cfgGlobal['patrimonial_ipc_sync_timeout'] ?? 20)));
        $mesActual = date('Y-m');
        $ultimoMesSync = trim((string)($cfgGlobal['patrimonial_ipc_sync_ultima_ym'] ?? ''));
        $ultimoOk = trim((string)($cfgGlobal['patrimonial_ipc_sync_ultima_ok_at'] ?? ''));
        $ultimoError = trim((string)($cfgGlobal['patrimonial_ipc_sync_ultima_error'] ?? ''));
        $ultimoPeriodo = trim((string)($cfgGlobal['patrimonial_ipc_sync_ultima_periodo'] ?? ''));
        $fuente = trim((string)($cfgGlobal['patrimonial_ipc_sync_fuente'] ?? 'Fuente externa IPC'));
        $actualizoEnMes = false;

        if ($habilitado && $url !== '' && ($forzarSync || $serieCache === [] || $ultimoMesSync !== $mesActual || $cacheRequiereUpgrade)) {
            try {
                $descarga = $this->descargarSerieIpcDesdeFuente($url, $timeout);
            } catch (Throwable $errorConexion) {
                $descarga = [
                    'ok' => false,
                    'error' => 'La fuente externa IPC no esta disponible temporalmente. Se conserva la informacion local.',
                ];
            }
            $actualizoEnMes = true;
            $ultimoMesSync = $mesActual;

            if ((bool)($descarga['ok'] ?? false)) {
                $serieDescargada = $this->normalizarSerieIpcDesdeJson(
                    (string)json_encode($descarga['serie'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    []
                );
                if ($serieDescargada !== []) {
                    $cacheJson = (string)json_encode($serieDescargada, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $ultimoOk = date('Y-m-d H:i:s');
                    $ultimoError = '';
                    $ultimoPeriodo = trim((string)($descarga['ultimo_periodo'] ?? ''));
                    $fuente = trim((string)($descarga['fuente'] ?? 'Fuente externa IPC'));
                    $estado = 'sincronizado';
                    $mensaje = $cacheRequiereUpgrade
                        ? 'Serie IPC sincronizada y actualizada desde cache anual legado a serie periodica.'
                        : 'Serie IPC sincronizada correctamente desde fuente externa.';
                    $serieInicial = $serieDescargada;
                    try {
                        $this->configModel->guardarMultiples([
                            'patrimonial_ipc_historial_cache_json' => $cacheJson,
                            'patrimonial_ipc_sync_ultima_ym' => $mesActual,
                            'patrimonial_ipc_sync_ultima_ok_at' => $ultimoOk,
                            'patrimonial_ipc_sync_ultima_error' => '',
                            'patrimonial_ipc_sync_ultima_periodo' => $ultimoPeriodo,
                            'patrimonial_ipc_sync_fuente' => $fuente,
                            'patrimonial_inflacion' => number_format((float)($serieDescargada[count($serieDescargada) - 1]['valor'] ?? 0), 4, '.', ''),
                        ], [
                            'patrimonial_ipc_historial_cache_json' => 'Cache JSON de IPC periodico usado por Gestion Patrimonial',
                            'patrimonial_ipc_sync_ultima_ym' => 'Ultimo mes (YYYY-MM) de intento de sincronizacion IPC',
                            'patrimonial_ipc_sync_ultima_ok_at' => 'Fecha/hora de ultima sincronizacion IPC exitosa',
                            'patrimonial_ipc_sync_ultima_error' => 'Mensaje de ultimo error en sincronizacion IPC',
                            'patrimonial_ipc_sync_ultima_periodo' => 'Ultimo periodo disponible en la fuente IPC',
                            'patrimonial_ipc_sync_fuente' => 'Descripcion de fuente externa de IPC',
                            'patrimonial_inflacion' => 'Gestion Patrimonial: inflacion (%)',
                        ]);
                    } catch (Throwable $guardadoError) {
                        $estado = 'sincronizado_sin_persistencia';
                        $mensaje = 'IPC sincronizado, pero no se pudo persistir cache local: ' . $guardadoError->getMessage();
                    }
                } else {
                    $estado = $serieCache !== [] ? 'cache' : 'error';
                    $mensaje = 'La fuente respondio, pero no se pudo convertir a serie IPC periodica valida.';
                    $ultimoError = $mensaje;
                    try {
                        $this->configModel->guardarMultiples([
                            'patrimonial_ipc_sync_ultima_ym' => $mesActual,
                            'patrimonial_ipc_sync_ultima_error' => $ultimoError,
                        ]);
                    } catch (Throwable) {
                    }
                }
            } else {
                $errorSync = trim((string)($descarga['error'] ?? 'No fue posible sincronizar IPC desde fuente externa.'));
                $estado = $serieCache !== [] ? 'cache' : 'error';
                $mensaje = $serieCache !== [] ? ('Se mantiene cache local. Fallo de sincronizacion: ' . $errorSync) : ('Sin cache disponible. ' . $errorSync);
                $ultimoError = $errorSync;
                try {
                    $this->configModel->guardarMultiples([
                        'patrimonial_ipc_sync_ultima_ym' => $mesActual,
                        'patrimonial_ipc_sync_ultima_error' => $errorSync,
                    ]);
                } catch (Throwable) {
                }
            }
        } elseif ($habilitado && $serieCache !== []) {
            $estado = 'cache';
            $mensaje = $cacheRequiereUpgrade
                ? 'Serie IPC en cache requiere actualizacion a formato periodico. Recarga para reintentar sincronizacion.'
                : 'Serie IPC tomada de cache periodica (sin nueva consulta este mes).';
        } elseif (!$habilitado) {
            $estado = $serieCache !== [] ? 'cache' : 'manual';
            $mensaje = $serieCache !== []
                ? ($cacheRequiereUpgrade
                    ? 'Sincronizacion IPC deshabilitada y cache legado detectado. Habilita sync para actualizar a serie periodica.'
                    : 'Sincronizacion IPC deshabilitada: se usa cache local.')
                : 'Sincronizacion IPC deshabilitada: se usan valores base.';
        }

        $ultimoValor = null;
        if ($serieInicial !== []) {
            $ult = $serieInicial[count($serieInicial) - 1] ?? null;
            if (is_array($ult) && isset($ult['valor']) && is_numeric($ult['valor'])) {
                $ultimoValor = (float)$ult['valor'];
            }
        }

        return [
            'serie' => $serieInicial,
            'estado' => $estado,
            'mensaje' => $mensaje,
            'fuente' => $fuente,
            'url' => $url,
            'habilitado' => $habilitado ? '1' : '0',
            'ultimo_ok' => $ultimoOk,
            'ultimo_error' => $ultimoError,
            'ultimo_periodo' => $ultimoPeriodo,
            'mes_sync' => $ultimoMesSync !== '' ? $ultimoMesSync : $mesActual,
            'actualizado_en_mes' => $actualizoEnMes ? '1' : '0',
            'ultimo_valor' => $ultimoValor,
        ];
    }

    private function serieIpcRequiereUpgradePeriodico(array $serie): bool
    {
        if ($serie === []) {
            return false;
        }

        $total = count($serie);
        $periodica = 0;
        $trimestral = 0;
        $mensual = 0;
        $subsTrimestral = [];
        $subsMensual = [];
        $aniosTrimestral = [];
        $aniosMensual = [];

        foreach ($serie as $item) {
            if (!is_array($item)) {
                continue;
            }
            $periodo = trim((string)($item['periodo'] ?? ''));
            $frecuencia = strtolower(trim((string)($item['frecuencia'] ?? '')));
            $esMensual = preg_match('/^\d{4}[-\/]\d{2}$/', $periodo) === 1 || $frecuencia === 'mensual';
            $esTrimestral = preg_match('/^\d{4}\s*[-\/]?\s*[TQ]\s*[1-4]$/i', $periodo) === 1 || $frecuencia === 'trimestral';
            $anio = (int)numero_seguro($item['anio'] ?? 0);
            $subperiodo = (int)numero_seguro($item['subperiodo'] ?? 0);
            if ($esMensual || $esTrimestral) {
                $periodica++;
            }
            if ($esTrimestral) {
                $trimestral++;
                if ($anio >= 1900) {
                    $aniosTrimestral[$anio] = true;
                }
                if ($subperiodo >= 1 && $subperiodo <= 4) {
                    $subsTrimestral[] = $subperiodo;
                }
            }
            if ($esMensual) {
                $mensual++;
                if ($anio >= 1900) {
                    $aniosMensual[$anio] = true;
                }
                if ($subperiodo >= 1 && $subperiodo <= 12) {
                    $subsMensual[] = $subperiodo;
                }
            }
        }

        if ($periodica > 0) {
            $degradadaTrimestral = false;
            if ($trimestral > 0 && $subsTrimestral !== []) {
                $unicosTri = array_values(array_unique($subsTrimestral));
                $countAniosTri = count($aniosTrimestral);
                $degradadaTrimestral = (
                    count($unicosTri) === 1
                    && (int)$unicosTri[0] === 4
                    && $countAniosTri > 0
                    && $trimestral <= ($countAniosTri + 1)
                );
            }

            $degradadaMensual = false;
            if ($mensual > 0 && $subsMensual !== []) {
                $unicosMes = array_values(array_unique($subsMensual));
                $countAniosMes = count($aniosMensual);
                $degradadaMensual = (
                    count($unicosMes) === 1
                    && (int)$unicosMes[0] === 12
                    && $countAniosMes > 0
                    && $mensual <= ($countAniosMes + 1)
                );
            }

            $recortadaTrimestral = false;
            if ($trimestral > 0 && $aniosTrimestral !== []) {
                $anios = array_map(static fn ($k): int => (int)$k, array_keys($aniosTrimestral));
                $minAnio = min($anios);
                // Serie trimestral demasiado corta y arrancando en 2021 suele indicar cache recortada.
                $recortadaTrimestral = ($trimestral < 24 && $minAnio >= 2021);
            }

            $recortadaMensual = false;
            if ($mensual > 0 && $aniosMensual !== []) {
                $anios = array_map(static fn ($k): int => (int)$k, array_keys($aniosMensual));
                $minAnio = min($anios);
                // Serie mensual muy corta y arrancando en 2021 suele indicar cache recortada.
                $recortadaMensual = ($mensual < 60 && $minAnio >= 2021);
            }

            return $degradadaTrimestral || $degradadaMensual || $recortadaTrimestral || $recortadaMensual;
        }

        // Si no hay marcas periodicas y la muestra es corta por anio, asumimos cache legado anual.
        return $total <= 12;
    }

    private function descargarSerieIpcDesdeFuente(string $url, int $timeoutSegundos): array
    {
        $urlLimpia = trim($url);
        if ($urlLimpia === '' || preg_match('/^https?:\/\//i', $urlLimpia) !== 1) {
            return ['ok' => false, 'error' => 'URL de sincronizacion IPC invalida.'];
        }

        $html = $this->httpGetTexto($urlLimpia, $timeoutSegundos);
        if ($html === null || trim($html) === '') {
            return ['ok' => false, 'error' => 'No se recibio contenido desde la fuente externa IPC.'];
        }

        if (
            !preg_match('/const\s+labels\s*=\s*(\[[^;]+\]);/m', $html, $matchLabels)
            || !preg_match('/const\s+values\s*=\s*(\[[^;]+\]);/m', $html, $matchValues)
        ) {
            return ['ok' => false, 'error' => 'No se encontraron bloques labels/values en la fuente IPC.'];
        }

        $labels = json_decode((string)$matchLabels[1], true);
        $values = json_decode((string)$matchValues[1], true);
        if (!is_array($labels) || !is_array($values) || $labels === [] || $values === []) {
            return ['ok' => false, 'error' => 'La serie IPC no tiene formato JSON valido en la fuente externa.'];
        }

        $seriePeriodica = $this->construirSerieIpcPeriodicaDesdeLabelsValues($labels, $values);
        if ($seriePeriodica === []) {
            return ['ok' => false, 'error' => 'No fue posible construir serie IPC periodica con datos utiles.'];
        }

        $fuente = 'Fuente externa IPC';
        if (preg_match('/Fuente:\s*([^<\n\r]+)/i', $html, $mFuente)) {
            $fuenteTmp = trim(html_entity_decode((string)$mFuente[1], ENT_QUOTES, 'UTF-8'));
            if ($fuenteTmp !== '') {
                $fuente = $fuenteTmp;
            }
        }

        $ultimoPeriodo = '';
        for ($i = count($labels) - 1; $i >= 0; $i--) {
            $lbl = trim((string)($labels[$i] ?? ''));
            if ($lbl !== '') {
                $ultimoPeriodo = $lbl;
                break;
            }
        }

        return [
            'ok' => true,
            'serie' => $seriePeriodica,
            'fuente' => $fuente,
            'ultimo_periodo' => $ultimoPeriodo,
        ];
    }

    private function construirSerieIpcPeriodicaDesdeLabelsValues(array $labels, array $values): array
    {
        $total = min(count($labels), count($values));
        if ($total <= 0) {
            return [];
        }

        $serieMap = [];
        for ($i = 0; $i < $total; $i++) {
            $label = trim((string)($labels[$i] ?? ''));
            $valor = (float)numero_seguro($values[$i] ?? 0);
            if ($label === '') {
                continue;
            }
            $periodo = $this->parsearPeriodoIpc($label);
            if ($periodo === null) {
                continue;
            }
            $anio = (int)($periodo['anio'] ?? 0);
            if ($anio < 2000 || $anio > 2100) {
                continue;
            }
            $clave = (string)($periodo['clave'] ?? '');
            if ($clave === '') {
                continue;
            }
            $serieMap[$clave] = [
                'periodo' => $clave,
                'anio' => (int)$anio,
                'subperiodo' => (int)($periodo['subperiodo'] ?? 1),
                'frecuencia' => (string)($periodo['frecuencia'] ?? 'anual'),
                'valor' => round(max(-95.0, min(100.0, $valor)), 4),
            ];
        }

        if ($serieMap === []) {
            return [];
        }

        $serie = array_values($serieMap);
        usort($serie, static function (array $a, array $b): int {
            $anioA = (int)($a['anio'] ?? 0);
            $anioB = (int)($b['anio'] ?? 0);
            if ($anioA !== $anioB) {
                return $anioA <=> $anioB;
            }
            $subA = (int)($a['subperiodo'] ?? 1);
            $subB = (int)($b['subperiodo'] ?? 1);
            if ($subA !== $subB) {
                return $subA <=> $subB;
            }
            return strcmp((string)($a['periodo'] ?? ''), (string)($b['periodo'] ?? ''));
        });

        // Conserva toda la historia disponible (hasta 120 puntos) para robustecer el ajuste estadistico.
        // Ej.: trimestral => ~30 anos, mensual => ~10 anos.
        return count($serie) > 120 ? array_slice($serie, -120) : $serie;
    }

    private function parsearPeriodoIpc(string $label): ?array
    {
        $txt = trim($label);
        if ($txt === '') {
            return null;
        }

        if (preg_match('/^(\d{4})\s*[-\/]?\s*[TQ]\s*([1-4])$/iu', $txt, $m)) {
            $anio = (int)$m[1];
            $trimestre = max(1, min(4, (int)$m[2]));
            return [
                'clave' => sprintf('%04d-T%d', $anio, $trimestre),
                'anio' => $anio,
                'subperiodo' => $trimestre,
                'frecuencia' => 'trimestral',
            ];
        }

        if (preg_match('/^(\d{4})[-\/](\d{1,2})$/', $txt, $m)) {
            $anio = (int)$m[1];
            $mes = max(1, min(12, (int)$m[2]));
            return [
                'clave' => sprintf('%04d-%02d', $anio, $mes),
                'anio' => $anio,
                'subperiodo' => $mes,
                'frecuencia' => 'mensual',
            ];
        }

        if (preg_match('/^(\d{1,2})[-\/](\d{4})$/', $txt, $m)) {
            $mes = max(1, min(12, (int)$m[1]));
            $anio = (int)$m[2];
            return [
                'clave' => sprintf('%04d-%02d', $anio, $mes),
                'anio' => $anio,
                'subperiodo' => $mes,
                'frecuencia' => 'mensual',
            ];
        }

        if (preg_match('/^(ene|feb|mar|abr|may|jun|jul|ago|sep|oct|nov|dic)[a-z]*[.\s\-\/]*(\d{4})$/iu', $txt, $m)) {
            $meses = [
                'ene' => 1,
                'feb' => 2,
                'mar' => 3,
                'abr' => 4,
                'may' => 5,
                'jun' => 6,
                'jul' => 7,
                'ago' => 8,
                'sep' => 9,
                'oct' => 10,
                'nov' => 11,
                'dic' => 12,
            ];
            $pref = strtolower(substr((string)$m[1], 0, 3));
            $mes = (int)($meses[$pref] ?? 0);
            $anio = (int)$m[2];
            if ($mes >= 1 && $mes <= 12) {
                return [
                    'clave' => sprintf('%04d-%02d', $anio, $mes),
                    'anio' => $anio,
                    'subperiodo' => $mes,
                    'frecuencia' => 'mensual',
                ];
            }
        }

        if (preg_match('/^(\d{4})$/', $txt, $m)) {
            $anio = (int)$m[1];
            return [
                'clave' => sprintf('%04d', $anio),
                'anio' => $anio,
                'subperiodo' => 1,
                'frecuencia' => 'anual',
            ];
        }

        return null;
    }

    private function httpGetTexto(string $url, int $timeoutSegundos): ?string
    {
        $timeout = max(5, min(120, $timeoutSegundos));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_CONNECTTIMEOUT => min(20, $timeout),
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_USERAGENT => 'INVERSKC-Patrimonial/1.0',
                ]);
                $resp = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_close($ch);
                if (is_string($resp) && $resp !== '' && $httpCode >= 200 && $httpCode < 400) {
                    return $resp;
                }
            }
        }

        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'ignore_errors' => true,
                'method' => 'GET',
                'header' => "User-Agent: INVERSKC-Patrimonial/1.0\r\n",
            ],
        ]);
        try {
            $raw = @file_get_contents($url, false, $ctx);
        } catch (Throwable) {
            return null;
        }
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        return $raw;
    }

    private function patrimonialIpcSyncUrlDefecto(): string
    {
        return 'https://darkorchid-buffalo-281008.hostingersite.com/public/macro_contexto.php?area_id=2&lock_area=1&safe=1&indicator_id=15';
    }

    private function ipcHistoricoDefecto(): array
    {
        return [
            ['periodo' => '2021', 'anio' => 2021, 'subperiodo' => 1, 'frecuencia' => 'anual', 'valor' => 5.6200],
            ['periodo' => '2022', 'anio' => 2022, 'subperiodo' => 1, 'frecuencia' => 'anual', 'valor' => 13.1200],
            ['periodo' => '2023', 'anio' => 2023, 'subperiodo' => 1, 'frecuencia' => 'anual', 'valor' => 9.2800],
            ['periodo' => '2024', 'anio' => 2024, 'subperiodo' => 1, 'frecuencia' => 'anual', 'valor' => 5.2000],
        ];
    }

    private function normalizarSerieIpcDesdeJson(string $json, array $fallback): array
    {
        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            return $fallback;
        }

        $normalizada = [];
        foreach ($raw as $clave => $item) {
            $valor = null;
            $periodo = null;

            if (is_array($item)) {
                $valor = (float)numero_seguro($item['valor'] ?? 0);
                $periodoLabel = trim((string)($item['periodo'] ?? ''));
                if ($periodoLabel !== '') {
                    $periodo = $this->parsearPeriodoIpc($periodoLabel);
                }
                if ($periodo === null) {
                    $anio = (int)numero_seguro($item['anio'] ?? 0);
                    $mes = (int)numero_seguro($item['mes'] ?? 0);
                    $trimestre = (int)numero_seguro($item['trimestre'] ?? 0);
                    $subperiodo = (int)numero_seguro($item['subperiodo'] ?? 0);
                    $frecuencia = strtolower(trim((string)($item['frecuencia'] ?? '')));
                    if ($anio >= 2000 && $anio <= 2100) {
                        if ($mes >= 1 && $mes <= 12) {
                            $periodo = [
                                'clave' => sprintf('%04d-%02d', $anio, $mes),
                                'anio' => $anio,
                                'subperiodo' => $mes,
                                'frecuencia' => 'mensual',
                            ];
                        } elseif ($trimestre >= 1 && $trimestre <= 4) {
                            $periodo = [
                                'clave' => sprintf('%04d-T%d', $anio, $trimestre),
                                'anio' => $anio,
                                'subperiodo' => $trimestre,
                                'frecuencia' => 'trimestral',
                            ];
                        } elseif ($frecuencia === 'mensual' && $subperiodo >= 1 && $subperiodo <= 12) {
                            $periodo = [
                                'clave' => sprintf('%04d-%02d', $anio, $subperiodo),
                                'anio' => $anio,
                                'subperiodo' => $subperiodo,
                                'frecuencia' => 'mensual',
                            ];
                        } elseif ($frecuencia === 'trimestral' && $subperiodo >= 1 && $subperiodo <= 4) {
                            $periodo = [
                                'clave' => sprintf('%04d-T%d', $anio, $subperiodo),
                                'anio' => $anio,
                                'subperiodo' => $subperiodo,
                                'frecuencia' => 'trimestral',
                            ];
                        } else {
                            $freq = $frecuencia === 'trimestral' ? 'trimestral' : ($frecuencia === 'mensual' ? 'mensual' : 'anual');
                            $sub = $freq === 'mensual' ? 12 : ($freq === 'trimestral' ? 4 : 1);
                            $clavePeriodo = $freq === 'mensual'
                                ? sprintf('%04d-%02d', $anio, $sub)
                                : ($freq === 'trimestral' ? sprintf('%04d-T%d', $anio, $sub) : sprintf('%04d', $anio));
                            $periodo = [
                                'clave' => $clavePeriodo,
                                'anio' => $anio,
                                'subperiodo' => $sub,
                                'frecuencia' => $freq,
                            ];
                        }
                    }
                }
            } elseif (is_numeric($clave)) {
                $anio = (int)numero_seguro($clave);
                $valor = (float)numero_seguro($item);
                if ($anio >= 2000 && $anio <= 2100) {
                    $periodo = [
                        'clave' => sprintf('%04d', $anio),
                        'anio' => $anio,
                        'subperiodo' => 1,
                        'frecuencia' => 'anual',
                    ];
                }
            }

            if ($periodo === null) {
                continue;
            }

            $anioPeriodo = (int)($periodo['anio'] ?? 0);
            if ($anioPeriodo < 2000 || $anioPeriodo > 2100) {
                continue;
            }

            $clavePeriodo = (string)($periodo['clave'] ?? '');
            if ($clavePeriodo === '') {
                continue;
            }

            $normalizada[$clavePeriodo] = [
                'periodo' => $clavePeriodo,
                'anio' => $anioPeriodo,
                'subperiodo' => (int)($periodo['subperiodo'] ?? 1),
                'frecuencia' => (string)($periodo['frecuencia'] ?? 'anual'),
                'valor' => round(max(-95.0, min(100.0, $valor ?? 0.0)), 4),
            ];
        }

        if ($normalizada === []) {
            return $fallback;
        }

        $salida = array_values($normalizada);
        usort($salida, static function (array $a, array $b): int {
            $anioA = (int)($a['anio'] ?? 0);
            $anioB = (int)($b['anio'] ?? 0);
            if ($anioA !== $anioB) {
                return $anioA <=> $anioB;
            }
            $subA = (int)($a['subperiodo'] ?? 1);
            $subB = (int)($b['subperiodo'] ?? 1);
            if ($subA !== $subB) {
                return $subA <=> $subB;
            }
            return strcmp((string)($a['periodo'] ?? ''), (string)($b['periodo'] ?? ''));
        });

        return $salida;
    }

    private function normalizarSerieProyeccionDesdeJson(string $json, int $horizonte): array
    {
        $h = max(1, min(40, $horizonte));
        if ($h <= 1) {
            return [];
        }
        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            return [];
        }

        $normalizada = [];
        $indice = 0;
        foreach ($raw as $item) {
            if (!is_array($item) && !is_numeric($item)) {
                continue;
            }
            $anio = is_array($item)
                ? (int)numero_seguro($item['anio'] ?? ($indice + 2))
                : ($indice + 2);
            $valor = is_array($item)
                ? (float)numero_seguro($item['valor'] ?? 0)
                : (float)numero_seguro($item);
            $indice++;
            if ($anio < 2 || $anio > $h) {
                continue;
            }
            $normalizada[$anio] = max(-95.0, min(100.0, $valor));
        }

        if ($normalizada === []) {
            return [];
        }

        ksort($normalizada);
        $salida = [];
        foreach ($normalizada as $anio => $valor) {
            $salida[] = ['anio' => (int)$anio, 'valor' => (float)$valor];
        }
        return $salida;
    }

    private function normalizarDetalleGastosOperativosDesdePost(array $post): array
    {
        $codigos = is_array($post['gastos_detalle_codigo'] ?? null) ? $post['gastos_detalle_codigo'] : [];
        $etiquetas = is_array($post['gastos_detalle_etiqueta'] ?? null) ? $post['gastos_detalle_etiqueta'] : [];
        $aplicas = is_array($post['gastos_detalle_aplica'] ?? null) ? $post['gastos_detalle_aplica'] : [];
        $bases = is_array($post['gastos_detalle_base'] ?? null) ? $post['gastos_detalle_base'] : [];
        $basesManual = is_array($post['gastos_detalle_base_manual'] ?? null) ? $post['gastos_detalle_base_manual'] : [];
        $porcentajes = is_array($post['gastos_detalle_pct'] ?? null) ? $post['gastos_detalle_pct'] : [];
        $valoresFinales = is_array($post['gastos_detalle_final'] ?? null) ? $post['gastos_detalle_final'] : [];

        $max = max(
            count($codigos),
            count($etiquetas),
            count($aplicas),
            count($bases),
            count($basesManual),
            count($porcentajes),
            count($valoresFinales)
        );
        if ($max <= 0) {
            return [];
        }

        $basesPermitidas = ['ingreso_bruto', 'canon_anual', 'valor_comercial', 'valor_catastral', 'area_m2', 'manual'];
        $detalle = [];

        for ($i = 0; $i < $max; $i++) {
            $codigo = trim((string)($codigos[$i] ?? ''));
            if ($codigo === '') {
                continue;
            }
            $etiqueta = trim((string)($etiquetas[$i] ?? $codigo));
            if ($etiqueta === '') {
                $etiqueta = $codigo;
            }

            $aplica = strtolower(trim((string)($aplicas[$i] ?? 'si'))) === 'no' ? 'no' : 'si';
            $base = strtolower(trim((string)($bases[$i] ?? 'ingreso_bruto')));
            if (!in_array($base, $basesPermitidas, true)) {
                $base = 'ingreso_bruto';
            }

            $baseManual = max(0.0, (float)numero_seguro($basesManual[$i] ?? 0));
            $pctSugerido = max(0.0, (float)numero_seguro($porcentajes[$i] ?? 0));
            $valorFinal = max(0.0, (float)numero_seguro($valoresFinales[$i] ?? 0));
            if ($aplica !== 'si') {
                $valorFinal = 0.0;
            }

            $detalle[] = [
                'codigo' => $codigo,
                'etiqueta' => $etiqueta,
                'aplica' => $aplica,
                'base' => $base,
                'base_manual' => $baseManual,
                'pct_sugerido' => $pctSugerido,
                'valor_final' => $valorFinal,
            ];
        }

        return $detalle;
    }

    private function calcularCostosAdquisicionLocal(float $valorCompra, array $tasas, array $extras = []): array
    {
        $notariaPct = max(0.0, min(100.0, (float)($tasas['notaria_pct'] ?? 0)));
        $registroPct = max(0.0, min(100.0, (float)($tasas['registro_pct'] ?? 0)));
        $impuestosPct = max(0.0, min(100.0, (float)($tasas['impuestos_pct'] ?? 0)));
        $comisionPct = max(0.0, min(100.0, (float)($tasas['comision_pct'] ?? 0)));

        $notaria = array_key_exists('notaria', $extras)
            ? max(0.0, (float)($extras['notaria'] ?? 0))
            : max(0.0, $valorCompra * ($notariaPct / 100.0));
        $registro = array_key_exists('registro', $extras)
            ? max(0.0, (float)($extras['registro'] ?? 0))
            : max(0.0, $valorCompra * ($registroPct / 100.0));
        $impuestos = array_key_exists('impuestos', $extras)
            ? max(0.0, (float)($extras['impuestos'] ?? 0))
            : max(0.0, $valorCompra * ($impuestosPct / 100.0));
        $comision = array_key_exists('comision', $extras)
            ? max(0.0, (float)($extras['comision'] ?? 0))
            : max(0.0, $valorCompra * ($comisionPct / 100.0));
        $estudioTitulos = max(0.0, (float)($extras['estudio_titulos'] ?? 0));
        $adecuaciones = max(0.0, (float)($extras['adecuaciones'] ?? 0));
        $otros = max(0.0, (float)($extras['otros'] ?? 0));

        $costosTotal = $notaria + $registro + $impuestos + $comision + $estudioTitulos + $adecuaciones + $otros;
        $inversionTotal = $valorCompra + $costosTotal;

        return [
            'valor_compra' => round($valorCompra, 2),
            'notaria_pct' => round($notariaPct, 4),
            'registro_pct' => round($registroPct, 4),
            'impuestos_pct' => round($impuestosPct, 4),
            'comision_pct' => round($comisionPct, 4),
            'notaria' => round($notaria, 2),
            'registro' => round($registro, 2),
            'impuestos' => round($impuestos, 2),
            'comision' => round($comision, 2),
            'estudio_titulos' => round($estudioTitulos, 2),
            'adecuaciones' => round($adecuaciones, 2),
            'otros' => round($otros, 2),
            'costos_total' => round($costosTotal, 2),
            'inversion_inicial_total' => round($inversionTotal, 2),
        ];
    }

    private function consumirApiCostosAdquisicion(string $endpoint, int $timeout, array $payload): ?array
    {
        $url = trim($endpoint);
        if ($url === '') {
            return null;
        }

        $jsonBody = (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($jsonBody === '' || $jsonBody === 'null') {
            return null;
        }

        if (!function_exists('curl_init')) {
            return null;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_POSTFIELDS => $jsonBody,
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
        if (!is_array($decoded)) {
            return null;
        }

        if (isset($decoded['estimado']) && is_array($decoded['estimado'])) {
            return $decoded['estimado'];
        }
        if (isset($decoded['data']) && is_array($decoded['data'])) {
            return $decoded['data'];
        }

        return $decoded;
    }

    private function siguienteSeccion(string $seccion): string
    {
        return match ($seccion) {
            'cap1' => 'cap2',
            'cap2' => 'cap3',
            'cap3' => 'cap4',
            'cap4' => 'operacion',
            default => 'operacion',
        };
    }

    private function responderJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    // ==================== ENDPOINT JSON: PRE-LLENAR DATOS ====================

    /**
     * Endpoint JSON para obtener datos de inmueble + variables de mercado
     * Se usa para pre-poblar Cap3 y Cap4 cuando el usuario selecciona un inmueble en Cap2
     */
    public function obtenerInmuebleDatos(): void
    {
        requerir_autenticacion();

        $inmuebleId = max(0, (int)numero_seguro($_GET['id'] ?? 0));
        if ($inmuebleId <= 0) {
            $this->responderJson(['exito' => false, 'msg' => 'ID inmueble requerido'], 400);
            return;
        }

        $inmueble = $this->inmuebleModel->obtenerPorId($inmuebleId);
        if (!$inmueble) {
            $this->responderJson(['exito' => false, 'msg' => 'Inmueble no encontrado'], 404);
            return;
        }

        $variablesMercado = $this->patrimonialModel->obtenerVariablesMercado($inmuebleId);
        $config = $this->patrimonialModel->obtenerConfiguracion();
        $creditoAsociado = $this->creditoModel->obtenerCreditoPorId((int)($inmueble['credito_id'] ?? 0));

        $valorComercial = (float)($inmueble['valor_comercial'] ?? 0);
        $areaM2 = (float)($inmueble['area_m2'] ?? 1);
        if ($areaM2 <= 0) {
            $areaM2 = 1;
        }

        // Pre-calcular costos de adquisición (estimado)
        $tasaNotaria = (float)($config['patrimonial_gasto_notaria_pct'] ?? 0.3);
        $tasaRegistro = (float)($config['patrimonial_gasto_registro_pct'] ?? 1.67);
        $tasaImpuestos = (float)($config['patrimonial_gasto_impuestos_pct'] ?? 1.0);
        $tasaComision = (float)($config['patrimonial_gasto_comision_pct'] ?? 0.0);

        $costoNotaria = ($valorComercial * $tasaNotaria) / 100;
        $costoRegistro = ($valorComercial * $tasaRegistro) / 100;
        $costoImpuestos = ($valorComercial * $tasaImpuestos) / 100;
        $costoComision = ($valorComercial * $tasaComision) / 100;

        // Canon y otros ingresos (de inmueble o variables mercado)
        $canonMensual = (float)($inmueble['canon_mensual'] ?? 0);
        $otrosIngresosAnuales = (float)($inmueble['otros_ingresos_anuales'] ?? 0);
        $gastosAnuales = (float)($inmueble['gastos_anuales'] ?? 0);
        $vacancia = (float)($inmueble['vacancia_pct'] ?? 0);

        // Sugerir tasas desde crédito asociado si existe
        $tasaDescuentoSugerida = (float)($config['patrimonial_tasa_descuento_base'] ?? 12.0);
        $tasaObjetivoSugerida = (float)($config['patrimonial_tasa_objetivo'] ?? 18.0);

        if ($creditoAsociado) {
            $tasaCorriente = (float)($creditoAsociado['tasa_corriente_anual'] ?? 0);
            if ($tasaCorriente > 0) {
                // Usar tasa del crédito como tasa de descuento (costo de capital)
                $tasaDescuentoSugerida = min(25.0, $tasaCorriente + 2);
            }
        }

        // Respuesta JSON con datos pre-cargables
        $respuesta = [
            'exito' => true,
            'inmueble' => [
                'id' => (int)($inmueble['id'] ?? 0),
                'nombre' => (string)($inmueble['nombre'] ?? ''),
                'tipo_activo' => (string)($inmueble['tipo_activo'] ?? 'Inmueble'),
                'ciudad' => (string)($inmueble['ciudad'] ?? ''),
                'barrio' => (string)($inmueble['barrio'] ?? ''),
                'direccion' => (string)($inmueble['direccion'] ?? ''),
                'area_m2' => $areaM2,
                'valor_comercial' => $valorComercial,
                'valor_fiscal' => (float)($inmueble['valor_fiscal'] ?? 0),
            ],
            'cap3_prepoblado' => [
                // Bloque inversión inicial
                'inversion_modo_costos' => 'estimado_api',
                'inversion_valor_compra' => $valorComercial,
                'inversion_tasa_notaria_pct' => $tasaNotaria,
                'inversion_tasa_registro_pct' => $tasaRegistro,
                'inversion_tasa_impuestos_pct' => $tasaImpuestos,
                'inversion_tasa_comision_pct' => $tasaComision,
                'inversion_costo_notaria' => $costoNotaria,
                'inversion_costo_registro' => $costoRegistro,
                'inversion_costo_impuestos' => $costoImpuestos,
                'inversion_costo_comision' => $costoComision,
                'inversion_costo_estudio_titulos' => 0,
                'inversion_costo_adecuaciones' => 0,
                'inversion_costo_otros' => 0,
                'inversion_costos_incurridos_total' => $costoNotaria + $costoRegistro + $costoImpuestos + $costoComision,
                'inversion_inicial_total' => $valorComercial + $costoNotaria + $costoRegistro + $costoImpuestos + $costoComision,

                // Bloque ingresos base
                'canon' => $canonMensual,
                'otros_ingresos' => $otrosIngresosAnuales,
                'ocupacion' => max(0, 100 - $vacancia),
                'vacancia_pct' => $vacancia,

                // Bloque proyección ingresos
                'incremento_contrato_anio1_pct' => 0,
                'puntos_adicionales_ingresos_pct' => (float)($config['patrimonial_tendencia_ingresos_pp_anual'] ?? 0),
                'ipc_modo' => 'automatico',
                'ipc_metodo' => 'promedio_movil',
                'ipc_ajuste_anual_pp' => 0,
                'crecimiento_ingresos' => (float)($config['patrimonial_crecimiento_ingresos'] ?? 3.0),

                // Bloque proyección egresos
                'administracion' => ($canonMensual * 12 * 0.08) ?: 0,
                'predial' => ($valorComercial * 0.01) ?: 0,
                'seguros' => ($valorComercial * 0.0035) ?: 0,
                'mantenimiento' => ($canonMensual * 12 * 0.012) ?: 0,
                'capex' => ($canonMensual * 12 * 0.008) ?: 0,
                'otros_egresos' => 0,
                'escenario_egresos' => 'base',
                'crecimiento_egresos_escenario_pct' => (float)($config['patrimonial_crecimiento_egresos'] ?? 4.0),
                'egresos_modo' => 'porcentaje_constante',
            ],
            'cap4_prepoblado' => [
                'objetivo_inversion' => 'renta',
                'perfil_riesgo_objetivo' => 'moderado',
                'prioridad_decision' => 'rentabilidad',
                'criterio_riesgo' => 'moderado',
                'nivel_exigencia' => 'medio',
                'tasa_descuento' => $tasaDescuentoSugerida,
                'tasa_objetivo' => $tasaObjetivoSugerida,
                'umbral_vpn_min' => 0,
                'umbral_tir_min' => 12.0,
                'umbral_roi_min' => 8.0,
                'umbral_payback_max' => 8.0,
            ],
            'variables_mercado' => $variablesMercado ?: [
                'id' => null,
                'precio_venta_m2_zona' => 0,
                'precio_venta_m2_minimo' => 0,
                'precio_venta_m2_maximo' => 0,
                'precio_venta_confiabilidad_pct' => 0,
                'canon_m2_mes_zona' => 0,
                'canon_m2_mes_minimo' => 0,
                'canon_m2_mes_maximo' => 0,
                'canon_confiabilidad_pct' => 0,
                'infraestructura_puntaje' => 0,
                'validado' => 0,
            ],
            'credito_asociado' => $creditoAsociado ? [
                'id' => (int)($creditoAsociado['id'] ?? 0),
                'monto_aprobado' => (float)($creditoAsociado['monto_aprobado'] ?? 0),
                'saldo_actual' => (float)($creditoAsociado['saldo_actual'] ?? 0),
                'tasa_corriente_anual' => (float)($creditoAsociado['tasa_corriente_anual'] ?? 0),
                'cuota_estimada' => (float)($creditoAsociado['cuota_estimada'] ?? 0),
            ] : null,
        ];

        $this->responderJson($respuesta);
    }
}
