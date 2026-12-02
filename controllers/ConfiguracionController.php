<?php
declare(strict_types=1);

class ConfiguracionController extends BaseController
{
    private Configuracion $configModel;
    private Empresa $empresaModel;
    private FirmaDigitalGateway $firmaGateway;

    public function __construct()
    {
        $this->configModel = new Configuracion();
        $this->empresaModel = new Empresa();
        $this->firmaGateway = new FirmaDigitalGateway();
    }

    public function index(): void
    {
        requerir_autenticacion();
        $modoConfiguracion = $this->resolverModoConfiguracion((string)($_GET['ruta'] ?? 'configuracion'));
        $rutaModo = $this->rutaConfiguracionPorModo($modoConfiguracion);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validarPostYCsrf($rutaModo)) {
                return;
            }

            $accion = trim((string)($_POST['accion_configuracion'] ?? 'guardar'));
            if (in_array($accion, ['probar_conexion_signio', 'probar_conexion_signatures'], true)) {
                $this->probarConexionFirmaDigital($accion, $modoConfiguracion);
                return;
            }

            $this->guardarConfiguracionCotizacion($modoConfiguracion);
            return;
        }

        $config = $this->configModel->obtenerTodo();
        $empresa = $this->empresaModel->obtenerSubordinadaPrincipal();

        $datos = [
            'empresa_nombre' => $this->valorCfg($config, 'empresa_nombre', (string)($empresa['nombre'] ?? app_cfg('nombre_aplicacion', 'InversKC'))),
            'empresa_nit' => $this->valorCfg($config, 'empresa_nit', ''),
            'representante_legal' => $this->valorCfg($config, 'representante_legal', ''),
            'ciudad' => $this->valorCfg($config, 'ciudad', 'Bogota D.C.'),
            'empresa_direccion' => $this->valorCfg($config, 'empresa_direccion', ''),
            'empresa_telefono' => $this->valorCfg($config, 'empresa_telefono', ''),
            'empresa_correo' => $this->valorCfg($config, 'empresa_correo', ''),
            'cotizacion_titulo' => $this->valorCfg($config, 'cotizacion_titulo', 'Cotizacion de credito privado'),
            'cotizacion_subtitulo' => $this->valorCfg($config, 'cotizacion_subtitulo', 'Propuesta comercial y financiera para cliente en contexto.'),
            'cotizacion_validez_dias' => $this->valorCfg($config, 'cotizacion_validez_dias', '15'),
            'cotizacion_requisitos' => $this->valorCfg($config, 'cotizacion_requisitos', $this->requisitosPorDefecto()),
            'cotizacion_terminos' => $this->valorCfg($config, 'cotizacion_terminos', $this->terminosPorDefecto()),
            'cotizacion_notas' => $this->valorCfg($config, 'cotizacion_notas', 'Cotizacion sujeta a validacion documental y politica de riesgo vigente.'),
            'cotizacion_incluir_checklist_doc' => $this->valorCfg($config, 'cotizacion_incluir_checklist_doc', '1'),
            'doc_pagare_clausulas' => $this->valorCfg($config, 'doc_pagare_clausulas', $this->clausulasPagareDefecto()),
            'doc_carta_instrucciones_clausulas' => $this->valorCfg($config, 'doc_carta_instrucciones_clausulas', $this->clausulasCartaInstruccionesDefecto()),
            'doc_contrato_mutuo_clausulas' => $this->valorCfg($config, 'doc_contrato_mutuo_clausulas', $this->clausulasContratoMutuoDefecto()),
            'doc_certificado_desembolso_clausulas' => $this->valorCfg($config, 'doc_certificado_desembolso_clausulas', $this->clausulasCertificadoDesembolsoDefecto()),
            'credito_catalogo_tipos' => $this->valorCfg($config, 'credito_catalogo_tipos', $this->catalogoTiposCreditoDefecto()),
            'credito_catalogo_lineas_fnb' => $this->valorCfg($config, 'credito_catalogo_lineas_fnb', $this->catalogoLineasFnbDefecto()),
            'credito_catalogo_riesgos' => $this->valorCfg($config, 'credito_catalogo_riesgos', $this->catalogoRiesgoDefecto()),
            'credito_catalogo_estados_iniciales' => $this->valorCfg($config, 'credito_catalogo_estados_iniciales', $this->catalogoEstadosInicialesDefecto()),
            'credito_catalogo_estados_operacion' => $this->valorCfg($config, 'credito_catalogo_estados_operacion', $this->catalogoEstadosOperacionDefecto()),
            'credito_catalogo_periodicidades' => $this->valorCfg($config, 'credito_catalogo_periodicidades', $this->catalogoPeriodicidadesDefecto()),
            'credito_catalogo_sistemas_amortizacion' => $this->valorCfg($config, 'credito_catalogo_sistemas_amortizacion', $this->catalogoSistemasAmortizacionDefecto()),
            'credito_catalogo_tipos_pago' => $this->valorCfg($config, 'credito_catalogo_tipos_pago', $this->catalogoTiposPagoDefecto()),
            'credito_catalogo_tipos_abono_anticipado' => $this->valorCfg($config, 'credito_catalogo_tipos_abono_anticipado', $this->catalogoTiposAbonoDefecto()),
            'credito_catalogo_recalculo_automatico' => $this->valorCfg($config, 'credito_catalogo_recalculo_automatico', $this->catalogoRecalculoDefecto()),
            'credito_catalogo_modalidades_refinanciacion' => $this->valorCfg($config, 'credito_catalogo_modalidades_refinanciacion', $this->catalogoModalidadesRefinanciacionDefecto()),
            'credito_academia_refinanciacion' => $this->valorCfg($config, 'credito_academia_refinanciacion', $this->academiaRefinanciacionDefecto()),
            'credito_catalogo_modalidades_compra_cartera' => $this->valorCfg($config, 'credito_catalogo_modalidades_compra_cartera', $this->catalogoModalidadesCompraCarteraDefecto()),
            'credito_academia_compra_cartera' => $this->valorCfg($config, 'credito_academia_compra_cartera', $this->academiaCompraCarteraDefecto()),
            'credito_default_monto_solicitado' => $this->valorCfg($config, 'credito_default_monto_solicitado', '10000000'),
            'credito_default_plazo_meses' => $this->valorCfg($config, 'credito_default_plazo_meses', '12'),
            'credito_default_destino_credito' => $this->valorCfg($config, 'credito_default_destino_credito', 'Capital de trabajo y ajustes de liquidez'),
            'credito_default_garantia' => $this->valorCfg($config, 'credito_default_garantia', 'Garantia personal y pagare'),
            'credito_default_periodo_gracia_max' => $this->valorCfg($config, 'credito_default_periodo_gracia_max', '24'),
            'credito_default_compra_descuento_pct' => $this->valorCfg($config, 'credito_default_compra_descuento_pct', '5'),
            'credito_cupo_propietario_habilitado' => $this->valorCfg($config, 'credito_cupo_propietario_habilitado', '1'),
            'credito_cupo_propietario_tope' => $this->valorCfg($config, 'credito_cupo_propietario_tope', '50000000'),
            'credito_cupo_propietario_porcentaje_canon' => $this->valorCfg($config, 'credito_cupo_propietario_porcentaje_canon', '35'),
            'credito_cupo_propietario_vigencia_meses' => $this->valorCfg($config, 'credito_cupo_propietario_vigencia_meses', '12'),
            'credito_base_estrategica_items' => $this->valorCfg($config, 'credito_base_estrategica_items', $this->baseEstrategicaDefecto()),
            'patrimonial_tasa_descuento_base' => $this->valorCfg($config, 'patrimonial_tasa_descuento_base', '12'),
            'patrimonial_tasa_objetivo' => $this->valorCfg($config, 'patrimonial_tasa_objetivo', '18'),
            'patrimonial_inflacion' => $this->valorCfg($config, 'patrimonial_inflacion', '5'),
            'patrimonial_crecimiento_ingresos' => $this->valorCfg($config, 'patrimonial_crecimiento_ingresos', '3'),
            'patrimonial_crecimiento_egresos' => $this->valorCfg($config, 'patrimonial_crecimiento_egresos', '4'),
            'patrimonial_tendencia_ingresos_pp_anual' => $this->valorCfg($config, 'patrimonial_tendencia_ingresos_pp_anual', '0'),
            'patrimonial_ipc_sync_habilitado' => $this->valorCfg($config, 'patrimonial_ipc_sync_habilitado', '1'),
            'patrimonial_ipc_sync_url' => $this->valorCfg($config, 'patrimonial_ipc_sync_url', $this->patrimonialIpcSyncUrlDefecto()),
            'patrimonial_ipc_sync_timeout' => $this->valorCfg($config, 'patrimonial_ipc_sync_timeout', '20'),
            'patrimonial_ipc_sync_ultima_ok_at' => $this->valorCfg($config, 'patrimonial_ipc_sync_ultima_ok_at', ''),
            'patrimonial_ipc_sync_ultima_ym' => $this->valorCfg($config, 'patrimonial_ipc_sync_ultima_ym', ''),
            'patrimonial_ipc_sync_ultima_periodo' => $this->valorCfg($config, 'patrimonial_ipc_sync_ultima_periodo', ''),
            'patrimonial_ipc_sync_ultima_error' => $this->valorCfg($config, 'patrimonial_ipc_sync_ultima_error', ''),
            'patrimonial_sync_inmuebles_url' => $this->valorCfg($config, 'patrimonial_sync_inmuebles_url', $this->patrimonialSyncInmueblesUrlDefecto()),
            'patrimonial_sync_inmuebles_timeout' => $this->valorCfg($config, 'patrimonial_sync_inmuebles_timeout', '45'),
            'patrimonial_sync_inmuebles_ultima_ok_at' => $this->valorCfg($config, 'patrimonial_sync_inmuebles_ultima_ok_at', ''),
            'patrimonial_sync_inmuebles_ultima_total' => $this->valorCfg($config, 'patrimonial_sync_inmuebles_ultima_total', ''),
            'patrimonial_sync_inmuebles_ultima_error' => $this->valorCfg($config, 'patrimonial_sync_inmuebles_ultima_error', ''),
            'patrimonial_sync_clientes_url' => $this->valorCfg($config, 'patrimonial_sync_clientes_url', $this->patrimonialSyncClientesUrlDefecto()),
            'patrimonial_sync_clientes_timeout' => $this->valorCfg($config, 'patrimonial_sync_clientes_timeout', '45'),
            'patrimonial_sync_clientes_ultima_ok_at' => $this->valorCfg($config, 'patrimonial_sync_clientes_ultima_ok_at', ''),
            'patrimonial_sync_clientes_ultima_total' => $this->valorCfg($config, 'patrimonial_sync_clientes_ultima_total', ''),
            'patrimonial_sync_clientes_ultima_error' => $this->valorCfg($config, 'patrimonial_sync_clientes_ultima_error', ''),
            'patrimonial_escenario_egresos_base_pct' => $this->valorCfg($config, 'patrimonial_escenario_egresos_base_pct', '4'),
            'patrimonial_escenario_egresos_conservador_pct' => $this->valorCfg($config, 'patrimonial_escenario_egresos_conservador_pct', '6'),
            'patrimonial_escenario_egresos_estres_pct' => $this->valorCfg($config, 'patrimonial_escenario_egresos_estres_pct', '8'),
            'patrimonial_regla_flujo_bajo_pct' => $this->valorCfg($config, 'patrimonial_regla_flujo_bajo_pct', '0.03'),
            'patrimonial_regla_capex_alto_pct_ingreso' => $this->valorCfg($config, 'patrimonial_regla_capex_alto_pct_ingreso', '0.25'),
            'patrimonial_regla_ocupacion_riesgo_alto_pct' => $this->valorCfg($config, 'patrimonial_regla_ocupacion_riesgo_alto_pct', '60'),
            'patrimonial_regla_tir_riesgo_alto_pct' => $this->valorCfg($config, 'patrimonial_regla_tir_riesgo_alto_pct', '0'),
            'patrimonial_gasto_admin_pct' => $this->valorCfg($config, 'patrimonial_gasto_admin_pct', $this->patrimonialGastoAdminPctDefecto()),
            'patrimonial_gasto_predial_tasa_pct' => $this->valorCfg($config, 'patrimonial_gasto_predial_tasa_pct', $this->patrimonialGastoPredialTasaPctDefecto()),
            'patrimonial_gasto_seguros_tasa_pct' => $this->valorCfg($config, 'patrimonial_gasto_seguros_tasa_pct', $this->patrimonialGastoSegurosTasaPctDefecto()),
            'patrimonial_gasto_mantenimiento_pct' => $this->valorCfg($config, 'patrimonial_gasto_mantenimiento_pct', $this->patrimonialGastoMantenimientoPctDefecto()),
            'patrimonial_gasto_capex_pct' => $this->valorCfg($config, 'patrimonial_gasto_capex_pct', $this->patrimonialGastoCapexPctDefecto()),
            'patrimonial_gasto_otros_pct' => $this->valorCfg($config, 'patrimonial_gasto_otros_pct', $this->patrimonialGastoOtrosPctDefecto()),
            'patrimonial_catalogo_tipos_activo' => $this->valorCfg($config, 'patrimonial_catalogo_tipos_activo', $this->patrimonialCatalogoTiposDefecto()),
            'patrimonial_catalogo_categorias' => $this->valorCfg($config, 'patrimonial_catalogo_categorias', $this->patrimonialCatalogoCategoriasDefecto()),
            'patrimonial_catalogo_usos' => $this->valorCfg($config, 'patrimonial_catalogo_usos', $this->patrimonialCatalogoUsosDefecto()),
            'patrimonial_catalogo_ciudades' => $this->valorCfg($config, 'patrimonial_catalogo_ciudades', $this->patrimonialCatalogoCiudadesDefecto()),
            'patrimonial_catalogo_frecuencias' => $this->valorCfg($config, 'patrimonial_catalogo_frecuencias', $this->patrimonialCatalogoFrecuenciasDefecto()),
            'patrimonial_catalogo_objetivos_inversion' => $this->valorCfg($config, 'patrimonial_catalogo_objetivos_inversion', $this->patrimonialCatalogoObjetivosInversionDefecto()),
            'patrimonial_catalogo_perfiles_riesgo' => $this->valorCfg($config, 'patrimonial_catalogo_perfiles_riesgo', $this->patrimonialCatalogoPerfilesRiesgoDefecto()),
            'patrimonial_catalogo_prioridades_decision' => $this->valorCfg($config, 'patrimonial_catalogo_prioridades_decision', $this->patrimonialCatalogoPrioridadesDecisionDefecto()),
            'patrimonial_catalogo_fuentes_valor_comercial' => $this->valorCfg($config, 'patrimonial_catalogo_fuentes_valor_comercial', $this->patrimonialCatalogoFuentesValorComercialDefecto()),
            'patrimonial_catalogo_estados_ocupacionales' => $this->valorCfg($config, 'patrimonial_catalogo_estados_ocupacionales', $this->patrimonialCatalogoEstadosOcupacionalesDefecto()),
            'patrimonial_catalogo_pertenencia_ph' => $this->valorCfg($config, 'patrimonial_catalogo_pertenencia_ph', $this->patrimonialCatalogoPertenenciaPhDefecto()),
            'patrimonial_catalogo_gastos_operativos' => $this->valorCfg($config, 'patrimonial_catalogo_gastos_operativos', $this->patrimonialCatalogoGastosOperativosDefecto()),
            'patrimonial_catalogo_plantillas_gasto' => $this->valorCfg($config, 'patrimonial_catalogo_plantillas_gasto', $this->patrimonialCatalogoPlantillasGastoDefecto()),
            'patrimonial_catalogo_plantillas_gasto_detalle' => $this->valorCfg($config, 'patrimonial_catalogo_plantillas_gasto_detalle', $this->patrimonialCatalogoPlantillasGastoDetalleDefecto()),
            'firma_digital_habilitada' => $this->valorCfg($config, 'firma_digital_habilitada', '0'),
            'firma_digital_proveedor_default' => $this->valorCfg($config, 'firma_digital_proveedor_default', 'signio'),
            'firma_digital_auto_aprobar' => $this->valorCfg($config, 'firma_digital_auto_aprobar', '1'),
            'firma_digital_url_publica' => $this->valorCfg($config, 'firma_digital_url_publica', ''),
            'firma_digital_webhook_url' => $this->valorCfg($config, 'firma_digital_webhook_url', ''),
            'firma_digital_signio_habilitado' => $this->valorCfg($config, 'firma_digital_signio_habilitado', '0'),
            'firma_digital_signio_base_url' => $this->valorCfg($config, 'firma_digital_signio_base_url', ''),
            'firma_digital_signio_endpoint_envio' => $this->valorCfg($config, 'firma_digital_signio_endpoint_envio', '/api/v1/sign-requests'),
            'firma_digital_signio_endpoint_estado' => $this->valorCfg($config, 'firma_digital_signio_endpoint_estado', '/api/v1/sign-requests/{external_id}'),
            'firma_digital_signio_auth_tipo' => $this->valorCfg($config, 'firma_digital_signio_auth_tipo', 'bearer'),
            'firma_digital_signio_auth_header' => $this->valorCfg($config, 'firma_digital_signio_auth_header', 'X-API-Key'),
            'firma_digital_signio_auth_token' => $this->valorCfg($config, 'firma_digital_signio_auth_token', ''),
            'firma_digital_signio_timeout' => $this->valorCfg($config, 'firma_digital_signio_timeout', '30'),
            'firma_digital_signio_webhook_secret' => $this->valorCfg($config, 'firma_digital_signio_webhook_secret', ''),
            'firma_digital_signatures_habilitado' => $this->valorCfg($config, 'firma_digital_signatures_habilitado', '0'),
            'firma_digital_signatures_base_url' => $this->valorCfg($config, 'firma_digital_signatures_base_url', ''),
            'firma_digital_signatures_endpoint_envio' => $this->valorCfg($config, 'firma_digital_signatures_endpoint_envio', '/api/v1/sign-requests'),
            'firma_digital_signatures_endpoint_estado' => $this->valorCfg($config, 'firma_digital_signatures_endpoint_estado', '/api/v1/sign-requests/{external_id}'),
            'firma_digital_signatures_auth_tipo' => $this->valorCfg($config, 'firma_digital_signatures_auth_tipo', 'bearer'),
            'firma_digital_signatures_auth_header' => $this->valorCfg($config, 'firma_digital_signatures_auth_header', 'X-API-Key'),
            'firma_digital_signatures_auth_token' => $this->valorCfg($config, 'firma_digital_signatures_auth_token', ''),
            'firma_digital_signatures_timeout' => $this->valorCfg($config, 'firma_digital_signatures_timeout', '30'),
            'firma_digital_signatures_webhook_secret' => $this->valorCfg($config, 'firma_digital_signatures_webhook_secret', ''),
        ];

        $this->render('configuracion/index', [
            'tituloPagina' => $this->tituloPaginaConfiguracion($modoConfiguracion),
            'rutaActiva' => $rutaModo,
            'datosConfiguracion' => $datos,
            'modoConfiguracion' => $modoConfiguracion,
            'rutaFormularioConfiguracion' => $rutaModo,
        ]);
    }

    private function resolverModoConfiguracion(string $ruta): string
    {
        return match ($ruta) {
            'config-creditos' => 'creditos',
            'config-patrimonial' => 'patrimonial',
            default => 'general',
        };
    }

    private function rutaConfiguracionPorModo(string $modo): string
    {
        return match ($modo) {
            'creditos' => 'config-creditos',
            'patrimonial' => 'config-patrimonial',
            default => 'configuracion',
        };
    }

    private function tituloPaginaConfiguracion(string $modo): string
    {
        return match ($modo) {
            'creditos' => 'Config creditos (Capital)',
            'patrimonial' => 'Config patrimonial',
            default => 'Configuracion del sistema',
        };
    }

    private function clavesPatrimoniales(): array
    {
        return [
            'patrimonial_tasa_descuento_base',
            'patrimonial_tasa_objetivo',
            'patrimonial_inflacion',
            'patrimonial_crecimiento_ingresos',
            'patrimonial_crecimiento_egresos',
            'patrimonial_tendencia_ingresos_pp_anual',
            'patrimonial_ipc_sync_habilitado',
            'patrimonial_ipc_sync_url',
            'patrimonial_ipc_sync_timeout',
            'patrimonial_ipc_historial_cache_json',
            'patrimonial_ipc_sync_ultima_ym',
            'patrimonial_ipc_sync_ultima_ok_at',
            'patrimonial_ipc_sync_ultima_periodo',
            'patrimonial_ipc_sync_ultima_error',
            'patrimonial_ipc_sync_fuente',
            'patrimonial_sync_inmuebles_url',
            'patrimonial_sync_inmuebles_timeout',
            'patrimonial_sync_inmuebles_ultima_ok_at',
            'patrimonial_sync_inmuebles_ultima_total',
            'patrimonial_sync_inmuebles_ultima_error',
            'patrimonial_sync_clientes_url',
            'patrimonial_sync_clientes_timeout',
            'patrimonial_sync_clientes_ultima_ok_at',
            'patrimonial_sync_clientes_ultima_total',
            'patrimonial_sync_clientes_ultima_error',
            'patrimonial_escenario_egresos_base_pct',
            'patrimonial_escenario_egresos_conservador_pct',
            'patrimonial_escenario_egresos_estres_pct',
            'patrimonial_regla_flujo_bajo_pct',
            'patrimonial_regla_capex_alto_pct_ingreso',
            'patrimonial_regla_ocupacion_riesgo_alto_pct',
            'patrimonial_regla_tir_riesgo_alto_pct',
            'patrimonial_gasto_admin_pct',
            'patrimonial_gasto_predial_tasa_pct',
            'patrimonial_gasto_seguros_tasa_pct',
            'patrimonial_gasto_mantenimiento_pct',
            'patrimonial_gasto_capex_pct',
            'patrimonial_gasto_otros_pct',
            'patrimonial_catalogo_tipos_activo',
            'patrimonial_catalogo_categorias',
            'patrimonial_catalogo_usos',
            'patrimonial_catalogo_ciudades',
            'patrimonial_catalogo_frecuencias',
            'patrimonial_catalogo_objetivos_inversion',
            'patrimonial_catalogo_perfiles_riesgo',
            'patrimonial_catalogo_prioridades_decision',
            'patrimonial_catalogo_fuentes_valor_comercial',
            'patrimonial_catalogo_estados_ocupacionales',
            'patrimonial_catalogo_pertenencia_ph',
            'patrimonial_catalogo_gastos_operativos',
            'patrimonial_catalogo_plantillas_gasto',
            'patrimonial_catalogo_plantillas_gasto_detalle',
        ];
    }

    private function preservarClavesConfiguracion(array &$payload, array $configActual, array $claves): void
    {
        foreach ($claves as $clave) {
            if (array_key_exists($clave, $configActual)) {
                $payload[$clave] = trim((string)$configActual[$clave]);
            }
        }
    }


    private function probarConexionFirmaDigital(string $accion, string $modoConfiguracion): void
    {
        $proveedor = ($accion === 'probar_conexion_signatures') ? 'signatures' : 'signio';
        $resultado = $this->firmaGateway->probarConexionProveedor($proveedor);

        $label = ucfirst($proveedor);
        if ($proveedor === 'signatures') {
            $label = 'Signatures';
        } elseif ($proveedor === 'signio') {
            $label = 'Signio';
        }

        $mensaje = (string)($resultado['mensaje'] ?? ('Resultado de conexion con ' . $label . '.'));
        if (!empty($resultado['ok'])) {
            establecer_flash('exito', $mensaje);
        } else {
            establecer_flash('error', $mensaje);
        }

        $modoDestino = $modoConfiguracion === 'patrimonial' ? 'creditos' : $modoConfiguracion;
        $this->redirect($this->rutaConfiguracionPorModo($modoDestino), ['seccion_config' => 'cfg-firma']);
    }
    private function guardarConfiguracionCotizacion(string $modoConfiguracion = 'general'): void
    {
        $configActual = $this->configModel->obtenerTodo();
        $validezDias = (int)numero_seguro($_POST['cotizacion_validez_dias'] ?? 15);
        if ($validezDias < 1) {
            $validezDias = 1;
        }
        if ($validezDias > 365) {
            $validezDias = 365;
        }

        $montoDefault = max(100000.0, (float)numero_seguro($_POST['credito_default_monto_solicitado'] ?? 10000000));
        $plazoDefault = max(1, (int)numero_seguro($_POST['credito_default_plazo_meses'] ?? 12));
        $graciaMaxDefault = max(0, (int)numero_seguro($_POST['credito_default_periodo_gracia_max'] ?? 24));
        $compraDescuentoDefault = max(0.0, min(80.0, (float)numero_seguro($_POST['credito_default_compra_descuento_pct'] ?? 5)));
        $topeCupo = max(0.0, (float)numero_seguro($_POST['credito_cupo_propietario_tope'] ?? 50000000));
        $porcentajeCanon = max(0.0, min(100.0, (float)numero_seguro($_POST['credito_cupo_propietario_porcentaje_canon'] ?? 35)));
        $vigenciaCupo = max(1, (int)numero_seguro($_POST['credito_cupo_propietario_vigencia_meses'] ?? 12));
        $patrimonialTasaDescuento = max(0.01, (float)numero_seguro($_POST['patrimonial_tasa_descuento_base'] ?? 12));
        $patrimonialTasaObjetivo = max(0.01, (float)numero_seguro($_POST['patrimonial_tasa_objetivo'] ?? 18));
        $patrimonialInflacion = max(0.0, (float)numero_seguro($_POST['patrimonial_inflacion'] ?? 5));
        $patrimonialCrecimientoIngresos = (float)numero_seguro($_POST['patrimonial_crecimiento_ingresos'] ?? 3);
        $patrimonialCrecimientoEgresos = (float)numero_seguro($_POST['patrimonial_crecimiento_egresos'] ?? 4);
        $patrimonialTendenciaIngresosAnual = (float)numero_seguro($_POST['patrimonial_tendencia_ingresos_pp_anual'] ?? 0);
        $patrimonialIpcSyncTimeout = max(5, min(120, (int)numero_seguro($_POST['patrimonial_ipc_sync_timeout'] ?? 20)));
        $patrimonialIpcSyncUrl = trim((string)($_POST['patrimonial_ipc_sync_url'] ?? $this->patrimonialIpcSyncUrlDefecto()));
        if ($patrimonialIpcSyncUrl === '') {
            $patrimonialIpcSyncUrl = $this->patrimonialIpcSyncUrlDefecto();
        }
        $patrimonialSyncInmueblesUrl = trim((string)($_POST['patrimonial_sync_inmuebles_url'] ?? $this->patrimonialSyncInmueblesUrlDefecto()));
        if ($patrimonialSyncInmueblesUrl === '') {
            $patrimonialSyncInmueblesUrl = $this->patrimonialSyncInmueblesUrlDefecto();
        }
        $patrimonialSyncInmueblesTimeout = max(10, min(120, (int)numero_seguro($_POST['patrimonial_sync_inmuebles_timeout'] ?? 45)));
        $patrimonialSyncClientesUrl = trim((string)($_POST['patrimonial_sync_clientes_url'] ?? $this->patrimonialSyncClientesUrlDefecto()));
        if ($patrimonialSyncClientesUrl === '') {
            $patrimonialSyncClientesUrl = $this->patrimonialSyncClientesUrlDefecto();
        }
        $patrimonialSyncClientesTimeout = max(10, min(120, (int)numero_seguro($_POST['patrimonial_sync_clientes_timeout'] ?? 45)));
        $patrimonialEscenarioEgresosBase = max(0.0, (float)numero_seguro($_POST['patrimonial_escenario_egresos_base_pct'] ?? 4));
        $patrimonialEscenarioEgresosConservador = max(0.0, (float)numero_seguro($_POST['patrimonial_escenario_egresos_conservador_pct'] ?? 6));
        $patrimonialEscenarioEgresosEstres = max(0.0, (float)numero_seguro($_POST['patrimonial_escenario_egresos_estres_pct'] ?? 8));
        $patrimonialReglaFlujoBajo = max(0.0, (float)numero_seguro($_POST['patrimonial_regla_flujo_bajo_pct'] ?? 0.03));
        $patrimonialReglaCapexAlto = max(0.0, (float)numero_seguro($_POST['patrimonial_regla_capex_alto_pct_ingreso'] ?? 0.25));
        $patrimonialReglaOcupacionRiesgoAlto = max(0.0, min(100.0, (float)numero_seguro($_POST['patrimonial_regla_ocupacion_riesgo_alto_pct'] ?? 60)));
        $patrimonialReglaTirRiesgoAlto = (float)numero_seguro($_POST['patrimonial_regla_tir_riesgo_alto_pct'] ?? 0);
        $patrimonialGastoAdminPct = max(0.0, (float)numero_seguro($_POST['patrimonial_gasto_admin_pct'] ?? 8));
        $patrimonialGastoPredialTasaPct = max(0.0, (float)numero_seguro($_POST['patrimonial_gasto_predial_tasa_pct'] ?? 1));
        $patrimonialGastoSegurosTasaPct = max(0.0, (float)numero_seguro($_POST['patrimonial_gasto_seguros_tasa_pct'] ?? 0.35));
        $patrimonialGastoMantenimientoPct = max(0.0, (float)numero_seguro($_POST['patrimonial_gasto_mantenimiento_pct'] ?? 1.2));
        $patrimonialGastoCapexPct = max(0.0, (float)numero_seguro($_POST['patrimonial_gasto_capex_pct'] ?? 0.8));
        $patrimonialGastoOtrosPct = max(0.0, (float)numero_seguro($_POST['patrimonial_gasto_otros_pct'] ?? 1.5));

        $payload = [
            'empresa_nombre' => trim((string)($_POST['empresa_nombre'] ?? '')),
            'empresa_nit' => trim((string)($_POST['empresa_nit'] ?? '')),
            'representante_legal' => trim((string)($_POST['representante_legal'] ?? '')),
            'ciudad' => trim((string)($_POST['ciudad'] ?? '')),
            'empresa_direccion' => trim((string)($_POST['empresa_direccion'] ?? '')),
            'empresa_telefono' => trim((string)($_POST['empresa_telefono'] ?? '')),
            'empresa_correo' => trim((string)($_POST['empresa_correo'] ?? '')),
            'cotizacion_titulo' => trim((string)($_POST['cotizacion_titulo'] ?? '')),
            'cotizacion_subtitulo' => trim((string)($_POST['cotizacion_subtitulo'] ?? '')),
            'cotizacion_validez_dias' => (string)$validezDias,
            'cotizacion_requisitos' => trim((string)($_POST['cotizacion_requisitos'] ?? '')),
            'cotizacion_terminos' => trim((string)($_POST['cotizacion_terminos'] ?? '')),
            'cotizacion_notas' => trim((string)($_POST['cotizacion_notas'] ?? '')),
            'cotizacion_incluir_checklist_doc' => isset($_POST['cotizacion_incluir_checklist_doc']) ? '1' : '0',
            'doc_pagare_clausulas' => trim((string)($_POST['doc_pagare_clausulas'] ?? '')),
            'doc_carta_instrucciones_clausulas' => trim((string)($_POST['doc_carta_instrucciones_clausulas'] ?? '')),
            'doc_contrato_mutuo_clausulas' => trim((string)($_POST['doc_contrato_mutuo_clausulas'] ?? '')),
            'doc_certificado_desembolso_clausulas' => trim((string)($_POST['doc_certificado_desembolso_clausulas'] ?? '')),
            'credito_catalogo_tipos' => trim((string)($_POST['credito_catalogo_tipos'] ?? '')),
            'credito_catalogo_lineas_fnb' => trim((string)($_POST['credito_catalogo_lineas_fnb'] ?? '')),
            'credito_catalogo_riesgos' => trim((string)($_POST['credito_catalogo_riesgos'] ?? '')),
            'credito_catalogo_estados_iniciales' => trim((string)($_POST['credito_catalogo_estados_iniciales'] ?? '')),
            'credito_catalogo_estados_operacion' => trim((string)($_POST['credito_catalogo_estados_operacion'] ?? '')),
            'credito_catalogo_periodicidades' => trim((string)($_POST['credito_catalogo_periodicidades'] ?? '')),
            'credito_catalogo_sistemas_amortizacion' => trim((string)($_POST['credito_catalogo_sistemas_amortizacion'] ?? '')),
            'credito_catalogo_tipos_pago' => trim((string)($_POST['credito_catalogo_tipos_pago'] ?? '')),
            'credito_catalogo_tipos_abono_anticipado' => trim((string)($_POST['credito_catalogo_tipos_abono_anticipado'] ?? '')),
            'credito_catalogo_recalculo_automatico' => trim((string)($_POST['credito_catalogo_recalculo_automatico'] ?? '')),
            'credito_catalogo_modalidades_refinanciacion' => trim((string)($_POST['credito_catalogo_modalidades_refinanciacion'] ?? '')),
            'credito_academia_refinanciacion' => trim((string)($_POST['credito_academia_refinanciacion'] ?? '')),
            'credito_catalogo_modalidades_compra_cartera' => trim((string)($_POST['credito_catalogo_modalidades_compra_cartera'] ?? '')),
            'credito_academia_compra_cartera' => trim((string)($_POST['credito_academia_compra_cartera'] ?? '')),
            'credito_default_monto_solicitado' => number_format($montoDefault, 2, '.', ''),
            'credito_default_plazo_meses' => (string)$plazoDefault,
            'credito_default_destino_credito' => trim((string)($_POST['credito_default_destino_credito'] ?? '')),
            'credito_default_garantia' => trim((string)($_POST['credito_default_garantia'] ?? '')),
            'credito_default_periodo_gracia_max' => (string)$graciaMaxDefault,
            'credito_default_compra_descuento_pct' => number_format($compraDescuentoDefault, 2, '.', ''),
            'credito_cupo_propietario_habilitado' => isset($_POST['credito_cupo_propietario_habilitado']) ? '1' : '0',
            'credito_cupo_propietario_tope' => number_format($topeCupo, 2, '.', ''),
            'credito_cupo_propietario_porcentaje_canon' => number_format($porcentajeCanon, 2, '.', ''),
            'credito_cupo_propietario_vigencia_meses' => (string)$vigenciaCupo,
            'credito_base_estrategica_items' => trim((string)($_POST['credito_base_estrategica_items'] ?? '')),
            'patrimonial_tasa_descuento_base' => number_format($patrimonialTasaDescuento, 4, '.', ''),
            'patrimonial_tasa_objetivo' => number_format($patrimonialTasaObjetivo, 4, '.', ''),
            'patrimonial_inflacion' => number_format($patrimonialInflacion, 4, '.', ''),
            'patrimonial_crecimiento_ingresos' => number_format($patrimonialCrecimientoIngresos, 4, '.', ''),
            'patrimonial_crecimiento_egresos' => number_format($patrimonialCrecimientoEgresos, 4, '.', ''),
            'patrimonial_tendencia_ingresos_pp_anual' => number_format($patrimonialTendenciaIngresosAnual, 4, '.', ''),
            'patrimonial_ipc_sync_habilitado' => isset($_POST['patrimonial_ipc_sync_habilitado']) ? '1' : '0',
            'patrimonial_ipc_sync_url' => $patrimonialIpcSyncUrl,
            'patrimonial_ipc_sync_timeout' => (string)$patrimonialIpcSyncTimeout,
            'patrimonial_ipc_historial_cache_json' => trim((string)($configActual['patrimonial_ipc_historial_cache_json'] ?? '')),
            'patrimonial_ipc_sync_ultima_ym' => trim((string)($configActual['patrimonial_ipc_sync_ultima_ym'] ?? '')),
            'patrimonial_ipc_sync_ultima_ok_at' => trim((string)($configActual['patrimonial_ipc_sync_ultima_ok_at'] ?? '')),
            'patrimonial_ipc_sync_ultima_periodo' => trim((string)($configActual['patrimonial_ipc_sync_ultima_periodo'] ?? '')),
            'patrimonial_ipc_sync_ultima_error' => trim((string)($configActual['patrimonial_ipc_sync_ultima_error'] ?? '')),
            'patrimonial_ipc_sync_fuente' => trim((string)($configActual['patrimonial_ipc_sync_fuente'] ?? '')),
            'patrimonial_sync_inmuebles_url' => $patrimonialSyncInmueblesUrl,
            'patrimonial_sync_inmuebles_timeout' => (string)$patrimonialSyncInmueblesTimeout,
            'patrimonial_sync_inmuebles_ultima_ok_at' => trim((string)($configActual['patrimonial_sync_inmuebles_ultima_ok_at'] ?? '')),
            'patrimonial_sync_inmuebles_ultima_total' => trim((string)($configActual['patrimonial_sync_inmuebles_ultima_total'] ?? '')),
            'patrimonial_sync_inmuebles_ultima_error' => trim((string)($configActual['patrimonial_sync_inmuebles_ultima_error'] ?? '')),
            'patrimonial_sync_clientes_url' => $patrimonialSyncClientesUrl,
            'patrimonial_sync_clientes_timeout' => (string)$patrimonialSyncClientesTimeout,
            'patrimonial_sync_clientes_ultima_ok_at' => trim((string)($configActual['patrimonial_sync_clientes_ultima_ok_at'] ?? '')),
            'patrimonial_sync_clientes_ultima_total' => trim((string)($configActual['patrimonial_sync_clientes_ultima_total'] ?? '')),
            'patrimonial_sync_clientes_ultima_error' => trim((string)($configActual['patrimonial_sync_clientes_ultima_error'] ?? '')),
            'patrimonial_escenario_egresos_base_pct' => number_format($patrimonialEscenarioEgresosBase, 4, '.', ''),
            'patrimonial_escenario_egresos_conservador_pct' => number_format($patrimonialEscenarioEgresosConservador, 4, '.', ''),
            'patrimonial_escenario_egresos_estres_pct' => number_format($patrimonialEscenarioEgresosEstres, 4, '.', ''),
            'patrimonial_regla_flujo_bajo_pct' => number_format($patrimonialReglaFlujoBajo, 6, '.', ''),
            'patrimonial_regla_capex_alto_pct_ingreso' => number_format($patrimonialReglaCapexAlto, 6, '.', ''),
            'patrimonial_regla_ocupacion_riesgo_alto_pct' => number_format($patrimonialReglaOcupacionRiesgoAlto, 2, '.', ''),
            'patrimonial_regla_tir_riesgo_alto_pct' => number_format($patrimonialReglaTirRiesgoAlto, 4, '.', ''),
            'patrimonial_gasto_admin_pct' => number_format($patrimonialGastoAdminPct, 4, '.', ''),
            'patrimonial_gasto_predial_tasa_pct' => number_format($patrimonialGastoPredialTasaPct, 4, '.', ''),
            'patrimonial_gasto_seguros_tasa_pct' => number_format($patrimonialGastoSegurosTasaPct, 4, '.', ''),
            'patrimonial_gasto_mantenimiento_pct' => number_format($patrimonialGastoMantenimientoPct, 4, '.', ''),
            'patrimonial_gasto_capex_pct' => number_format($patrimonialGastoCapexPct, 4, '.', ''),
            'patrimonial_gasto_otros_pct' => number_format($patrimonialGastoOtrosPct, 4, '.', ''),
            'patrimonial_catalogo_tipos_activo' => trim((string)($_POST['patrimonial_catalogo_tipos_activo'] ?? '')),
            'patrimonial_catalogo_categorias' => trim((string)($_POST['patrimonial_catalogo_categorias'] ?? '')),
            'patrimonial_catalogo_usos' => trim((string)($_POST['patrimonial_catalogo_usos'] ?? '')),
            'patrimonial_catalogo_ciudades' => trim((string)($_POST['patrimonial_catalogo_ciudades'] ?? '')),
            'patrimonial_catalogo_frecuencias' => trim((string)($_POST['patrimonial_catalogo_frecuencias'] ?? '')),
            'patrimonial_catalogo_objetivos_inversion' => trim((string)($_POST['patrimonial_catalogo_objetivos_inversion'] ?? '')),
            'patrimonial_catalogo_perfiles_riesgo' => trim((string)($_POST['patrimonial_catalogo_perfiles_riesgo'] ?? '')),
            'patrimonial_catalogo_prioridades_decision' => trim((string)($_POST['patrimonial_catalogo_prioridades_decision'] ?? '')),
            'patrimonial_catalogo_fuentes_valor_comercial' => trim((string)($_POST['patrimonial_catalogo_fuentes_valor_comercial'] ?? '')),
            'patrimonial_catalogo_estados_ocupacionales' => trim((string)($_POST['patrimonial_catalogo_estados_ocupacionales'] ?? '')),
            'patrimonial_catalogo_pertenencia_ph' => trim((string)($_POST['patrimonial_catalogo_pertenencia_ph'] ?? '')),
            'patrimonial_catalogo_gastos_operativos' => trim((string)($_POST['patrimonial_catalogo_gastos_operativos'] ?? '')),
            'patrimonial_catalogo_plantillas_gasto' => trim((string)($_POST['patrimonial_catalogo_plantillas_gasto'] ?? '')),
            'patrimonial_catalogo_plantillas_gasto_detalle' => trim((string)($_POST['patrimonial_catalogo_plantillas_gasto_detalle'] ?? '')),
            'firma_digital_habilitada' => isset($_POST['firma_digital_habilitada']) ? '1' : '0',
            'firma_digital_proveedor_default' => trim((string)($_POST['firma_digital_proveedor_default'] ?? 'signio')),
            'firma_digital_auto_aprobar' => isset($_POST['firma_digital_auto_aprobar']) ? '1' : '0',
            'firma_digital_url_publica' => trim((string)($_POST['firma_digital_url_publica'] ?? '')),
            'firma_digital_webhook_url' => trim((string)($_POST['firma_digital_webhook_url'] ?? '')),
            'firma_digital_signio_habilitado' => isset($_POST['firma_digital_signio_habilitado']) ? '1' : '0',
            'firma_digital_signio_base_url' => trim((string)($_POST['firma_digital_signio_base_url'] ?? '')),
            'firma_digital_signio_endpoint_envio' => trim((string)($_POST['firma_digital_signio_endpoint_envio'] ?? '')),
            'firma_digital_signio_endpoint_estado' => trim((string)($_POST['firma_digital_signio_endpoint_estado'] ?? '')),
            'firma_digital_signio_auth_tipo' => trim((string)($_POST['firma_digital_signio_auth_tipo'] ?? 'bearer')),
            'firma_digital_signio_auth_header' => trim((string)($_POST['firma_digital_signio_auth_header'] ?? 'X-API-Key')),
            'firma_digital_signio_auth_token' => trim((string)($_POST['firma_digital_signio_auth_token'] ?? '')),
            'firma_digital_signio_timeout' => trim((string)($_POST['firma_digital_signio_timeout'] ?? '30')),
            'firma_digital_signio_webhook_secret' => trim((string)($_POST['firma_digital_signio_webhook_secret'] ?? '')),
            'firma_digital_signatures_habilitado' => isset($_POST['firma_digital_signatures_habilitado']) ? '1' : '0',
            'firma_digital_signatures_base_url' => trim((string)($_POST['firma_digital_signatures_base_url'] ?? '')),
            'firma_digital_signatures_endpoint_envio' => trim((string)($_POST['firma_digital_signatures_endpoint_envio'] ?? '')),
            'firma_digital_signatures_endpoint_estado' => trim((string)($_POST['firma_digital_signatures_endpoint_estado'] ?? '')),
            'firma_digital_signatures_auth_tipo' => trim((string)($_POST['firma_digital_signatures_auth_tipo'] ?? 'bearer')),
            'firma_digital_signatures_auth_header' => trim((string)($_POST['firma_digital_signatures_auth_header'] ?? 'X-API-Key')),
            'firma_digital_signatures_auth_token' => trim((string)($_POST['firma_digital_signatures_auth_token'] ?? '')),
            'firma_digital_signatures_timeout' => trim((string)($_POST['firma_digital_signatures_timeout'] ?? '30')),
            'firma_digital_signatures_webhook_secret' => trim((string)($_POST['firma_digital_signatures_webhook_secret'] ?? '')),
        ];

        if ($modoConfiguracion === 'patrimonial') {
            $clavesPatrimoniales = $this->clavesPatrimoniales();
            $clavesNoPatrimoniales = array_values(array_diff(array_keys($payload), $clavesPatrimoniales));
            $this->preservarClavesConfiguracion($payload, $configActual, $clavesNoPatrimoniales);
        } elseif ($modoConfiguracion === 'creditos') {
            $this->preservarClavesConfiguracion($payload, $configActual, $this->clavesPatrimoniales());
        }

        if ($modoConfiguracion !== 'patrimonial' && $payload['empresa_nombre'] === '') {
            establecer_flash('error', 'El nombre comercial para la cotizacion es obligatorio.');
            $this->redirect($this->rutaConfiguracionPorModo($modoConfiguracion));
        }

        if ($payload['cotizacion_titulo'] === '') {
            $payload['cotizacion_titulo'] = 'Cotizacion de credito privado';
        }

        if ($payload['cotizacion_requisitos'] === '') {
            $payload['cotizacion_requisitos'] = $this->requisitosPorDefecto();
        }

        if ($payload['cotizacion_terminos'] === '') {
            $payload['cotizacion_terminos'] = $this->terminosPorDefecto();
        }

        if ($payload['doc_pagare_clausulas'] === '') {
            $payload['doc_pagare_clausulas'] = $this->clausulasPagareDefecto();
        }
        if ($payload['doc_carta_instrucciones_clausulas'] === '') {
            $payload['doc_carta_instrucciones_clausulas'] = $this->clausulasCartaInstruccionesDefecto();
        }
        if ($payload['doc_contrato_mutuo_clausulas'] === '') {
            $payload['doc_contrato_mutuo_clausulas'] = $this->clausulasContratoMutuoDefecto();
        }
        if ($payload['doc_certificado_desembolso_clausulas'] === '') {
            $payload['doc_certificado_desembolso_clausulas'] = $this->clausulasCertificadoDesembolsoDefecto();
        }

        if ($payload['credito_catalogo_tipos'] === '') {
            $payload['credito_catalogo_tipos'] = $this->catalogoTiposCreditoDefecto();
        }
        if ($payload['credito_catalogo_lineas_fnb'] === '') {
            $payload['credito_catalogo_lineas_fnb'] = $this->catalogoLineasFnbDefecto();
        }
        if ($payload['credito_catalogo_riesgos'] === '') {
            $payload['credito_catalogo_riesgos'] = $this->catalogoRiesgoDefecto();
        }
        if ($payload['credito_catalogo_estados_iniciales'] === '') {
            $payload['credito_catalogo_estados_iniciales'] = $this->catalogoEstadosInicialesDefecto();
        }
        if ($payload['credito_catalogo_estados_operacion'] === '') {
            $payload['credito_catalogo_estados_operacion'] = $this->catalogoEstadosOperacionDefecto();
        }
        if ($payload['credito_catalogo_periodicidades'] === '') {
            $payload['credito_catalogo_periodicidades'] = $this->catalogoPeriodicidadesDefecto();
        }
        if ($payload['credito_catalogo_sistemas_amortizacion'] === '') {
            $payload['credito_catalogo_sistemas_amortizacion'] = $this->catalogoSistemasAmortizacionDefecto();
        }
        if ($payload['credito_catalogo_tipos_pago'] === '') {
            $payload['credito_catalogo_tipos_pago'] = $this->catalogoTiposPagoDefecto();
        }
        if ($payload['credito_catalogo_tipos_abono_anticipado'] === '') {
            $payload['credito_catalogo_tipos_abono_anticipado'] = $this->catalogoTiposAbonoDefecto();
        }
        if ($payload['credito_catalogo_recalculo_automatico'] === '') {
            $payload['credito_catalogo_recalculo_automatico'] = $this->catalogoRecalculoDefecto();
        }
        if ($payload['credito_catalogo_modalidades_refinanciacion'] === '') {
            $payload['credito_catalogo_modalidades_refinanciacion'] = $this->catalogoModalidadesRefinanciacionDefecto();
        }
        if ($payload['credito_academia_refinanciacion'] === '') {
            $payload['credito_academia_refinanciacion'] = $this->academiaRefinanciacionDefecto();
        }
        if ($payload['credito_catalogo_modalidades_compra_cartera'] === '') {
            $payload['credito_catalogo_modalidades_compra_cartera'] = $this->catalogoModalidadesCompraCarteraDefecto();
        }
        if ($payload['credito_academia_compra_cartera'] === '') {
            $payload['credito_academia_compra_cartera'] = $this->academiaCompraCarteraDefecto();
        }
        if ($payload['credito_default_destino_credito'] === '') {
            $payload['credito_default_destino_credito'] = 'Capital de trabajo y ajustes de liquidez';
        }
        if ($payload['credito_default_garantia'] === '') {
            $payload['credito_default_garantia'] = 'Garantia personal y pagare';
        }
        if ($payload['credito_base_estrategica_items'] === '') {
            $payload['credito_base_estrategica_items'] = $this->baseEstrategicaDefecto();
        }
        if ($payload['patrimonial_catalogo_tipos_activo'] === '') {
            $payload['patrimonial_catalogo_tipos_activo'] = $this->patrimonialCatalogoTiposDefecto();
        }
        if ($payload['patrimonial_catalogo_categorias'] === '') {
            $payload['patrimonial_catalogo_categorias'] = $this->patrimonialCatalogoCategoriasDefecto();
        }
        if ($payload['patrimonial_catalogo_usos'] === '') {
            $payload['patrimonial_catalogo_usos'] = $this->patrimonialCatalogoUsosDefecto();
        }
        if ($payload['patrimonial_catalogo_ciudades'] === '') {
            $payload['patrimonial_catalogo_ciudades'] = $this->patrimonialCatalogoCiudadesDefecto();
        }
        if ($payload['patrimonial_catalogo_frecuencias'] === '') {
            $payload['patrimonial_catalogo_frecuencias'] = $this->patrimonialCatalogoFrecuenciasDefecto();
        }
        if ($payload['patrimonial_catalogo_objetivos_inversion'] === '') {
            $payload['patrimonial_catalogo_objetivos_inversion'] = $this->patrimonialCatalogoObjetivosInversionDefecto();
        }
        if ($payload['patrimonial_catalogo_perfiles_riesgo'] === '') {
            $payload['patrimonial_catalogo_perfiles_riesgo'] = $this->patrimonialCatalogoPerfilesRiesgoDefecto();
        }
        if ($payload['patrimonial_catalogo_prioridades_decision'] === '') {
            $payload['patrimonial_catalogo_prioridades_decision'] = $this->patrimonialCatalogoPrioridadesDecisionDefecto();
        }
        if ($payload['patrimonial_catalogo_fuentes_valor_comercial'] === '') {
            $payload['patrimonial_catalogo_fuentes_valor_comercial'] = $this->patrimonialCatalogoFuentesValorComercialDefecto();
        }
        if ($payload['patrimonial_catalogo_estados_ocupacionales'] === '') {
            $payload['patrimonial_catalogo_estados_ocupacionales'] = $this->patrimonialCatalogoEstadosOcupacionalesDefecto();
        }
        if ($payload['patrimonial_catalogo_pertenencia_ph'] === '') {
            $payload['patrimonial_catalogo_pertenencia_ph'] = $this->patrimonialCatalogoPertenenciaPhDefecto();
        }
        if ($payload['patrimonial_catalogo_gastos_operativos'] === '') {
            $payload['patrimonial_catalogo_gastos_operativos'] = $this->patrimonialCatalogoGastosOperativosDefecto();
        }
        if ($payload['patrimonial_catalogo_plantillas_gasto'] === '') {
            $payload['patrimonial_catalogo_plantillas_gasto'] = $this->patrimonialCatalogoPlantillasGastoDefecto();
        }
        if ($payload['patrimonial_catalogo_plantillas_gasto_detalle'] === '') {
            $payload['patrimonial_catalogo_plantillas_gasto_detalle'] = $this->patrimonialCatalogoPlantillasGastoDetalleDefecto();
        }
        if ($payload['patrimonial_gasto_admin_pct'] === '') {
            $payload['patrimonial_gasto_admin_pct'] = $this->patrimonialGastoAdminPctDefecto();
        }
        if ($payload['patrimonial_gasto_predial_tasa_pct'] === '') {
            $payload['patrimonial_gasto_predial_tasa_pct'] = $this->patrimonialGastoPredialTasaPctDefecto();
        }
        if ($payload['patrimonial_gasto_seguros_tasa_pct'] === '') {
            $payload['patrimonial_gasto_seguros_tasa_pct'] = $this->patrimonialGastoSegurosTasaPctDefecto();
        }
        if ($payload['patrimonial_gasto_mantenimiento_pct'] === '') {
            $payload['patrimonial_gasto_mantenimiento_pct'] = $this->patrimonialGastoMantenimientoPctDefecto();
        }
        if ($payload['patrimonial_gasto_capex_pct'] === '') {
            $payload['patrimonial_gasto_capex_pct'] = $this->patrimonialGastoCapexPctDefecto();
        }
        if ($payload['patrimonial_gasto_otros_pct'] === '') {
            $payload['patrimonial_gasto_otros_pct'] = $this->patrimonialGastoOtrosPctDefecto();
        }
        if ($payload['patrimonial_tendencia_ingresos_pp_anual'] === '') {
            $payload['patrimonial_tendencia_ingresos_pp_anual'] = $this->patrimonialTendenciaIngresosPpAnualDefecto();
        }
        if ($payload['patrimonial_escenario_egresos_base_pct'] === '') {
            $payload['patrimonial_escenario_egresos_base_pct'] = $this->patrimonialEscenarioEgresosBasePctDefecto();
        }
        if ($payload['patrimonial_escenario_egresos_conservador_pct'] === '') {
            $payload['patrimonial_escenario_egresos_conservador_pct'] = $this->patrimonialEscenarioEgresosConservadorPctDefecto();
        }
        if ($payload['patrimonial_escenario_egresos_estres_pct'] === '') {
            $payload['patrimonial_escenario_egresos_estres_pct'] = $this->patrimonialEscenarioEgresosEstresPctDefecto();
        }

        if (!in_array($payload['firma_digital_proveedor_default'], ['signio', 'signatures'], true)) {
            $payload['firma_digital_proveedor_default'] = 'signio';
        }
        if ($payload['firma_digital_signio_endpoint_envio'] === '') {
            $payload['firma_digital_signio_endpoint_envio'] = '/api/v1/sign-requests';
        }
        if ($payload['firma_digital_signio_endpoint_estado'] === '') {
            $payload['firma_digital_signio_endpoint_estado'] = '/api/v1/sign-requests/{external_id}';
        }
        if (!in_array($payload['firma_digital_signio_auth_tipo'], ['none', 'bearer', 'x_api_key', 'custom_header'], true)) {
            $payload['firma_digital_signio_auth_tipo'] = 'bearer';
        }
        if ($payload['firma_digital_signio_timeout'] === '') {
            $payload['firma_digital_signio_timeout'] = '30';
        }
        if ($payload['firma_digital_signatures_endpoint_envio'] === '') {
            $payload['firma_digital_signatures_endpoint_envio'] = '/api/v1/sign-requests';
        }
        if ($payload['firma_digital_signatures_endpoint_estado'] === '') {
            $payload['firma_digital_signatures_endpoint_estado'] = '/api/v1/sign-requests/{external_id}';
        }
        if (!in_array($payload['firma_digital_signatures_auth_tipo'], ['none', 'bearer', 'x_api_key', 'custom_header'], true)) {
            $payload['firma_digital_signatures_auth_tipo'] = 'bearer';
        }
        if ($payload['firma_digital_signatures_timeout'] === '') {
            $payload['firma_digital_signatures_timeout'] = '30';
        }

        $descripciones = [
            'empresa_nombre' => 'Nombre comercial usado en documentos y cotizaciones',
            'empresa_nit' => 'NIT usado en encabezados de cotizacion',
            'representante_legal' => 'Representante legal visible en cotizacion y documentos',
            'ciudad' => 'Ciudad de emision de documentos',
            'empresa_direccion' => 'Direccion comercial',
            'empresa_telefono' => 'Telefono comercial',
            'empresa_correo' => 'Correo comercial',
            'cotizacion_titulo' => 'Titulo principal de la cotizacion',
            'cotizacion_subtitulo' => 'Subtitulo de la cotizacion',
            'cotizacion_validez_dias' => 'Numero de dias de validez de la cotizacion',
            'cotizacion_requisitos' => 'Checklist de requisitos para formalizacion',
            'cotizacion_terminos' => 'Terminos y condiciones de la oferta',
            'cotizacion_notas' => 'Notas complementarias de la oferta',
            'cotizacion_incluir_checklist_doc' => 'Permite anexar checklist de control documental en cotizacion',
            'doc_pagare_clausulas' => 'Plantilla de clausulas para documento pagare',
            'doc_carta_instrucciones_clausulas' => 'Plantilla de clausulas para carta de instrucciones',
            'doc_contrato_mutuo_clausulas' => 'Plantilla de clausulas para contrato de mutuo',
            'doc_certificado_desembolso_clausulas' => 'Plantilla de clausulas para certificado de desembolso',
            'credito_catalogo_tipos' => 'Catalogo de tipos de credito: formato codigo|etiqueta',
            'credito_catalogo_lineas_fnb' => 'Catalogo lineas FNB: formato codigo|etiqueta|origen|riesgo|destino',
            'credito_catalogo_riesgos' => 'Catalogo de riesgos: formato codigo|etiqueta',
            'credito_catalogo_estados_iniciales' => 'Catalogo estados iniciales: formato codigo|etiqueta',
            'credito_catalogo_estados_operacion' => 'Catalogo estados operativos: formato codigo|etiqueta',
            'credito_catalogo_periodicidades' => 'Catalogo periodicidades: formato codigo|etiqueta|periodos_anio|dias_intervalo',
            'credito_catalogo_sistemas_amortizacion' => 'Catalogo sistemas: formato codigo|etiqueta|perfil|ventaja|alerta',
            'credito_catalogo_tipos_pago' => 'Catalogo tipos de pago: formato codigo|etiqueta',
            'credito_catalogo_tipos_abono_anticipado' => 'Catalogo tipos de abono anticipado: formato codigo|etiqueta',
            'credito_catalogo_recalculo_automatico' => 'Catalogo recalc automatica: formato codigo|etiqueta',
            'credito_catalogo_modalidades_refinanciacion' => 'Catalogo modalidades refinanciacion: codigo|etiqueta|modo_monto|permite_adicional|permite_abono|permite_gracia|requiere_codeudor|descripcion|requiere_cupo',
            'credito_academia_refinanciacion' => 'Academia refinanciacion: formato codigo|titulo|definicion (una linea por concepto)',
            'credito_catalogo_modalidades_compra_cartera' => 'Catalogo compra cartera: codigo|etiqueta|permite_descuento|permite_giro_cliente|requiere_codeudor|requiere_cupo|descripcion',
            'credito_academia_compra_cartera' => 'Academia compra cartera: formato codigo|titulo|definicion (una linea por concepto)',
            'credito_default_monto_solicitado' => 'Valor por defecto para monto solicitado en formulario de credito',
            'credito_default_plazo_meses' => 'Plazo por defecto en meses para solicitud de credito',
            'credito_default_destino_credito' => 'Texto base destino del credito cuando no hay politica de linea',
            'credito_default_garantia' => 'Texto base garantia para solicitudes de credito',
            'credito_default_periodo_gracia_max' => 'Maximo de meses de gracia permitido en formulario refinanciacion',
            'credito_default_compra_descuento_pct' => 'Descuento % por defecto en compra de cartera para simulacion inicial',
            'credito_cupo_propietario_habilitado' => 'Habilita control de cupos para propietarios vinculados con inmobiliaria',
            'credito_cupo_propietario_tope' => 'Tope global sugerido de cupo por propietario',
            'credito_cupo_propietario_porcentaje_canon' => 'Porcentaje sugerido del canon para calcular cupo inicial',
            'credito_cupo_propietario_vigencia_meses' => 'Vigencia sugerida de cupo en meses',
            'credito_base_estrategica_items' => 'Mensajes de base estrategica FNB (una linea por item)',
            'patrimonial_tasa_descuento_base' => 'Gestion Patrimonial: tasa descuento base (%)',
            'patrimonial_tasa_objetivo' => 'Gestion Patrimonial: tasa objetivo (%)',
            'patrimonial_inflacion' => 'Gestion Patrimonial: inflacion (%)',
            'patrimonial_crecimiento_ingresos' => 'Gestion Patrimonial: crecimiento ingresos (%)',
            'patrimonial_crecimiento_egresos' => 'Gestion Patrimonial: crecimiento egresos (%)',
            'patrimonial_tendencia_ingresos_pp_anual' => 'Gestion Patrimonial: tendencia anual de ingresos en puntos porcentuales',
            'patrimonial_ipc_sync_habilitado' => 'Gestion Patrimonial: habilita sincronizacion mensual automatica de IPC',
            'patrimonial_ipc_sync_url' => 'Gestion Patrimonial: URL de fuente externa para serie IPC',
            'patrimonial_ipc_sync_timeout' => 'Gestion Patrimonial: timeout en segundos para consulta IPC externa',
            'patrimonial_ipc_historial_cache_json' => 'Gestion Patrimonial: cache JSON de serie IPC periodica',
            'patrimonial_ipc_sync_ultima_ym' => 'Gestion Patrimonial: ultimo mes de intento de sincronizacion IPC',
            'patrimonial_ipc_sync_ultima_ok_at' => 'Gestion Patrimonial: fecha/hora de ultima sincronizacion IPC exitosa',
            'patrimonial_ipc_sync_ultima_periodo' => 'Gestion Patrimonial: ultimo periodo detectado en fuente IPC',
            'patrimonial_ipc_sync_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error de sincronizacion IPC',
            'patrimonial_ipc_sync_fuente' => 'Gestion Patrimonial: nombre de la fuente externa IPC',
            'patrimonial_sync_inmuebles_url' => 'Gestion Patrimonial: URL API para sincronizar inmuebles arriendo/venta',
            'patrimonial_sync_inmuebles_timeout' => 'Gestion Patrimonial: timeout en segundos para sincronizacion de inmuebles web',
            'patrimonial_sync_inmuebles_ultima_ok_at' => 'Gestion Patrimonial: fecha/hora de ultima sincronizacion de inmuebles web exitosa',
            'patrimonial_sync_inmuebles_ultima_total' => 'Gestion Patrimonial: resumen de ultimo resultado de sincronizacion de inmuebles web',
            'patrimonial_sync_inmuebles_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error en sincronizacion de inmuebles web',
            'patrimonial_sync_clientes_url' => 'Gestion Patrimonial: URL API para sincronizar clientes inversionistas web',
            'patrimonial_sync_clientes_timeout' => 'Gestion Patrimonial: timeout en segundos para sincronizacion de clientes web',
            'patrimonial_sync_clientes_ultima_ok_at' => 'Gestion Patrimonial: fecha/hora de ultima sincronizacion de clientes web exitosa',
            'patrimonial_sync_clientes_ultima_total' => 'Gestion Patrimonial: resumen de ultimo resultado de sincronizacion de clientes web',
            'patrimonial_sync_clientes_ultima_error' => 'Gestion Patrimonial: detalle de ultimo error en sincronizacion de clientes web',
            'patrimonial_escenario_egresos_base_pct' => 'Gestion Patrimonial: escenario base para crecimiento de egresos (%)',
            'patrimonial_escenario_egresos_conservador_pct' => 'Gestion Patrimonial: escenario conservador para crecimiento de egresos (%)',
            'patrimonial_escenario_egresos_estres_pct' => 'Gestion Patrimonial: escenario de estres para crecimiento de egresos (%)',
            'patrimonial_regla_flujo_bajo_pct' => 'Gestion Patrimonial: regla flujo bajo',
            'patrimonial_regla_capex_alto_pct_ingreso' => 'Gestion Patrimonial: regla CAPEX alto sobre ingreso',
            'patrimonial_regla_ocupacion_riesgo_alto_pct' => 'Gestion Patrimonial: umbral ocupacion para riesgo alto (%)',
            'patrimonial_regla_tir_riesgo_alto_pct' => 'Gestion Patrimonial: umbral TIR para riesgo alto (%)',
            'patrimonial_gasto_admin_pct' => 'Gestion Patrimonial: gasto sugerido de administracion (% anual sobre ingreso bruto)',
            'patrimonial_gasto_predial_tasa_pct' => 'Gestion Patrimonial: tasa sugerida de predial (% anual sobre valor catastral)',
            'patrimonial_gasto_seguros_tasa_pct' => 'Gestion Patrimonial: tasa sugerida de seguros (% anual sobre valor comercial)',
            'patrimonial_gasto_mantenimiento_pct' => 'Gestion Patrimonial: gasto sugerido de mantenimiento (% anual sobre valor comercial)',
            'patrimonial_gasto_capex_pct' => 'Gestion Patrimonial: reserva CAPEX sugerida (% anual sobre valor comercial)',
            'patrimonial_gasto_otros_pct' => 'Gestion Patrimonial: otros gastos sugeridos (% anual sobre ingreso bruto)',
            'patrimonial_catalogo_tipos_activo' => 'Gestion Patrimonial: catalogo de tipos de activo (una linea por opcion)',
            'patrimonial_catalogo_categorias' => 'Gestion Patrimonial: catalogo de categorias (una linea por opcion)',
            'patrimonial_catalogo_usos' => 'Gestion Patrimonial: catalogo de usos (una linea por opcion)',
            'patrimonial_catalogo_ciudades' => 'Gestion Patrimonial: catalogo de ciudades (una linea por opcion)',
            'patrimonial_catalogo_frecuencias' => 'Gestion Patrimonial: catalogo de frecuencias (una linea por opcion)',
            'patrimonial_catalogo_objetivos_inversion' => 'Gestion Patrimonial: catalogo de objetivos de inversion (codigo|etiqueta|ayuda)',
            'patrimonial_catalogo_perfiles_riesgo' => 'Gestion Patrimonial: catalogo de perfiles de riesgo (codigo|etiqueta|ayuda)',
            'patrimonial_catalogo_prioridades_decision' => 'Gestion Patrimonial: catalogo de prioridades de decision (codigo|etiqueta|ayuda)',
            'patrimonial_catalogo_fuentes_valor_comercial' => 'Gestion Patrimonial: catalogo de fuentes de valor comercial (codigo|etiqueta|ayuda)',
            'patrimonial_catalogo_estados_ocupacionales' => 'Gestion Patrimonial: catalogo de estados ocupacionales (codigo|etiqueta|ayuda|vacancia_pct opcional)',
            'patrimonial_catalogo_pertenencia_ph' => 'Gestion Patrimonial: catalogo pertenencia a propiedad horizontal (codigo|etiqueta|ayuda)',
            'patrimonial_catalogo_gastos_operativos' => 'Gestion Patrimonial: catalogo de gastos operativos (codigo|etiqueta|base_default|pct_sugerido|ayuda)',
            'patrimonial_catalogo_plantillas_gasto' => 'Gestion Patrimonial: plantillas de gasto por tipo (codigo|etiqueta|tipos_activo_csv|descripcion)',
            'patrimonial_catalogo_plantillas_gasto_detalle' => 'Gestion Patrimonial: detalle por plantilla (plantilla_codigo|gasto_codigo|aplica|base_default|pct_sugerido)',
            'firma_digital_habilitada' => 'Habilita el flujo de envio a proveedores de firma digital',
            'firma_digital_proveedor_default' => 'Proveedor de firma digital por defecto en operaciones',
            'firma_digital_auto_aprobar' => 'Aprobacion automatica documental cuando proveedor confirma firma',
            'firma_digital_url_publica' => 'URL publica base del sistema para callbacks y referencias',
            'firma_digital_webhook_url' => 'URL webhook global para eventos de firma digital',
            'firma_digital_signio_habilitado' => 'Activa integracion con Signio',
            'firma_digital_signio_base_url' => 'Base URL API de Signio',
            'firma_digital_signio_endpoint_envio' => 'Endpoint para enviar solicitudes de firma en Signio',
            'firma_digital_signio_endpoint_estado' => 'Endpoint para consultar estado en Signio',
            'firma_digital_signio_auth_tipo' => 'Tipo de autenticacion Signio: none|bearer|x_api_key|custom_header',
            'firma_digital_signio_auth_header' => 'Nombre de header cuando auth tipo es custom_header',
            'firma_digital_signio_auth_token' => 'Token/ApiKey para Signio',
            'firma_digital_signio_timeout' => 'Timeout en segundos para Signio',
            'firma_digital_signio_webhook_secret' => 'Secreto de validacion de webhook Signio',
            'firma_digital_signatures_habilitado' => 'Activa integracion con Signatures',
            'firma_digital_signatures_base_url' => 'Base URL API de Signatures',
            'firma_digital_signatures_endpoint_envio' => 'Endpoint para enviar solicitudes de firma en Signatures',
            'firma_digital_signatures_endpoint_estado' => 'Endpoint para consultar estado en Signatures',
            'firma_digital_signatures_auth_tipo' => 'Tipo de autenticacion Signatures: none|bearer|x_api_key|custom_header',
            'firma_digital_signatures_auth_header' => 'Nombre de header cuando auth tipo es custom_header',
            'firma_digital_signatures_auth_token' => 'Token/ApiKey para Signatures',
            'firma_digital_signatures_timeout' => 'Timeout en segundos para Signatures',
            'firma_digital_signatures_webhook_secret' => 'Secreto de validacion de webhook Signatures',
        ];

        $this->configModel->guardarMultiples($payload, $descripciones);

        $mensajeExito = match ($modoConfiguracion) {
            'creditos' => 'Config creditos guardada correctamente.',
            'patrimonial' => 'Config patrimonial guardada correctamente.',
            default => 'Configuracion guardada. Creditos (Capital), Gestion Patrimonial, cupos, documentos y firma digital quedaron parametrizados por modulo.',
        };
        establecer_flash('exito', $mensajeExito);
        $parametros = [];
        if ($modoConfiguracion === 'patrimonial') {
            $parametros['seccion_config'] = 'cfg-patrimonial';
        } elseif ($modoConfiguracion === 'creditos') {
            $parametros['seccion_config'] = 'cfg-catalogos';
        }
        $this->redirect($this->rutaConfiguracionPorModo($modoConfiguracion), $parametros);
    }

    private function valorCfg(array $cfg, string $clave, string $default): string
    {
        $valor = isset($cfg[$clave]) ? trim((string)$cfg[$clave]) : '';
        return $valor !== '' ? $valor : $default;
    }

    private function requisitosPorDefecto(): string
    {
        return implode("\n", [
            'Documento de identidad vigente del solicitante.',
            'Soporte de ingresos o extractos para analisis de capacidad de pago.',
            'Soporte del negocio o destino del credito.',
            'Pagare y carta de instrucciones firmados para formalizacion.',
        ]);
    }

    private function terminosPorDefecto(): string
    {
        return implode("\n", [
            'La aprobacion final esta sujeta a validacion de riesgo y verificacion documental.',
            'Las tasas se mantienen durante la vigencia de la oferta, salvo cambios regulatorios.',
            'La firma de documentos contractuales perfecciona el desembolso.',
        ]);
    }

    private function clausulasPagareDefecto(): string
    {
        return implode("\n", [
            'El deudor {{cliente}} identificado con {{identificacion}} se obliga incondicionalmente a pagar a favor de {{empresa_nombre}} la suma de {{monto}} derivada del credito #{{credito_id}}.',
            'El plazo pactado es de {{plazo_meses}} meses con tasa corriente de referencia {{tasa_ea}} EA, conforme a las condiciones comerciales aceptadas.',
            'En caso de incumplimiento, el presente pagare presta merito ejecutivo con exigibilidad inmediata conforme a la carta de instrucciones suscrita.',
        ]);
    }

    private function clausulasCartaInstruccionesDefecto(): string
    {
        return implode("\n", [
            'El firmante autoriza a {{empresa_nombre}} para diligenciar el pagare asociado al credito #{{credito_id}} por el saldo exigible, intereses y gastos permitidos.',
            'El diligenciamiento se realizara exclusivamente conforme a las condiciones del negocio principal y a los soportes de mora o incumplimiento.',
            'El deudor declara conocer que esta carta de instrucciones integra el control documental del expediente y la trazabilidad de cobro.',
        ]);
    }

    private function clausulasContratoMutuoDefecto(): string
    {
        return implode("\n", [
            'Entre {{empresa_nombre}} y {{cliente}} se celebra contrato de mutuo por {{monto}} correspondiente al credito #{{credito_id}}.',
            'El deudor se obliga a pagar el capital e intereses en el plazo de {{plazo_meses}} meses, bajo las condiciones aprobadas en la solicitud.',
            'Las partes reconocen como soporte de formalizacion el pagare, la carta de instrucciones y los documentos del expediente.',
        ]);
    }

    private function clausulasCertificadoDesembolsoDefecto(): string
    {
        return implode("\n", [
            '{{empresa_nombre}} certifica que el credito #{{credito_id}} a nombre de {{cliente}} se encuentra en proceso de desembolso por valor de {{monto}}.',
            'La presente constancia se emite en {{ciudad}} el {{fecha_emision}} para fines comerciales y de formalizacion.',
        ]);
    }

    private function catalogoTiposCreditoDefecto(): string
    {
        return implode("\n", [
            'nuevo|Nuevo',
            'refinanciacion|Refinanciacion',
            'compra_cartera|Compra de cartera',
        ]);
    }

    private function catalogoLineasFnbDefecto(): string
    {
        return implode("\n", [
            'traslado_propietarios|Traslado credito propietarios (matriz)|traslado_matriz|bajo|Traslado de operaciones de credito a propietarios de la inmobiliaria matriz.',
            'poliza_arrendatarios|Producto arrendatarios - Polizas|operacion_privada|bajo|Financiacion de polizas de seguros para arrendatarios con cobertura cancelable por no pago.',
            'mantenimiento_arrendatarios|Producto arrendatarios - Mantenimiento|operacion_privada|bajo|Plan de mantenimiento preventivo de aires acondicionados para arrendatarios, con prestacion condicionada al pago.',
            'credito_esporadico|Credito esporadico seguro|operacion_privada|medio|Credito esporadico evaluado caso a caso bajo enfoque conservador.',
            'negociacion_documentos|Negociacion de documentos|operacion_privada|medio|Negociacion privada de documentos y derechos economicos con prioridad en operaciones seguras.',
            'descuento_facturas|Descuento de facturas|operacion_privada|medio|Descuento financiero de facturas de terceros con analisis de riesgo y respaldo documental.',
        ]);
    }

    private function catalogoRiesgoDefecto(): string
    {
        return implode("\n", [
            'bajo|Bajo',
            'medio|Medio',
            'alto|Alto',
        ]);
    }

    private function catalogoEstadosInicialesDefecto(): string
    {
        return implode("\n", [
            'en_estudio|En estudio',
            'aprobado|Aprobado',
            'rechazado|Rechazado',
            'desembolsado|Desembolsado',
        ]);
    }

    private function catalogoEstadosOperacionDefecto(): string
    {
        return implode("\n", [
            'en_estudio|En estudio',
            'aprobado|Aprobado',
            'rechazado|Rechazado',
            'desembolsado|Desembolsado',
            'cancelado|Cancelado',
        ]);
    }

    private function catalogoPeriodicidadesDefecto(): string
    {
        return implode("\n", [
            'mensual|Mensual|12|30',
            'quincenal|Quincenal|24|15',
            'semanal|Semanal|52|7',
            'trimestral|Trimestral|4|90',
        ]);
    }

    private function catalogoSistemasAmortizacionDefecto(): string
    {
        return implode("\n", [
            'frances|Frances|Cliente que prioriza estabilidad de cuota.|Cuota fija y facil de presupuestar.|Suele generar mayor interes total que aleman.',
            'aleman|Aleman|Cliente con capacidad de pago inicial mayor.|Menor costo financiero total.|La cuota inicia mas alta y baja gradualmente.',
            'americano|Americano|Cliente con flujo fuerte al final del plazo.|Cuotas periodicas bajas en el tramo inicial.|Concentra riesgo en la ultima cuota.',
        ]);
    }

    private function catalogoTiposPagoDefecto(): string
    {
        return implode("\n", [
            'parcial|Pago parcial',
            'total|Pago total',
            'anticipado|Pago anticipado',
            'mora|Pago mora',
        ]);
    }

    private function catalogoTiposAbonoDefecto(): string
    {
        return implode("\n", [
            'abono_capital|Abono a capital (reduce plazo)',
            'abono_cuota|Abono a cuota (reduce valor mensual)',
        ]);
    }

    private function catalogoRecalculoDefecto(): string
    {
        return implode("\n", [
            'si|Si',
            'no|No',
        ]);
    }


    private function catalogoModalidadesRefinanciacionDefecto(): string
    {
        return implode("\n", [
            'abono_reduce_plazo|Abono extraordinario (reduce plazo)|saldo_menos_abono|no|si|no|no|El cliente abona capital y conserva o mejora su cuota, acortando la vida del credito.|no',
            'abono_reduce_cuota|Abono extraordinario (reduce cuota)|saldo_menos_abono|no|si|no|no|El cliente abona capital y busca reducir el valor de la cuota periodica.|no',
            'recoge_y_gira_diferencia|Nuevo credito que recoge saldo y gira diferencia|saldo_mas_adicional|si|no|no|no|Cancela el credito vigente y desembolsa valor adicional al cliente.|no',
            'reestructuracion_sin_abono|Reestructuracion sin abono (amplia plazo)|solo_saldo|no|no|no|no|Reprograma el saldo vigente en un nuevo plazo sin abono inicial.|no',
            'gracia_capital|Periodo de gracia a capital|solo_saldo|no|no|si|no|Permite pagar intereses durante un tramo inicial y difiere amortizacion de capital.|no',
            'gracia_total|Periodo de gracia total|solo_saldo|no|no|si|no|Difiere pagos de capital e intereses por un periodo limitado segun politica interna.|no',
            'refi_con_codeudor|Refinanciacion con codeudor complementario|solo_saldo|no|no|no|si|Exige codeudor adicional para fortalecer respaldo de la operacion.|no',
            'refi_con_cupo|Refinanciacion sobre cupo preaprobado|saldo_mas_adicional|si|no|no|no|Usa cupo vigente para adicionar recursos manteniendo control de riesgo.|si',
        ]);
    }
    private function academiaRefinanciacionDefecto(): string
    {
        return implode("\n", [
            'periodo_gracia_capital|Periodo de gracia a capital|Durante el periodo de gracia se pagan intereses, pero no se amortiza capital. El saldo de capital se mantiene y se redistribuye en las cuotas restantes.',
            'periodo_gracia_total|Periodo de gracia total|Durante el periodo de gracia no se pagan ni capital ni intereses. Los valores se difieren segun politica y se reexpresan en el cronograma posterior.',
            'abono_extraordinario|Abono extraordinario|Pago adicional al cronograma ordinario que se aplica al capital para reducir plazo o reducir cuota, segun la modalidad seleccionada.',
            'cupo_propietario|Cupo de propietario|Limite rotativo asignado al propietario vinculado a la inmobiliaria para operaciones rapidas con control de monto, vigencia y trazabilidad.',
        ]);
    }
    private function catalogoModalidadesCompraCarteraDefecto(): string
    {
        return implode("\n", [
            'compra_directa_saldo|Compra directa de saldo (sin giro)|si|no|no|no|Se paga directamente al acreedor actual y no se gira excedente al cliente.',
            'compra_saldo_mas_giro|Compra de saldo + giro diferencial|si|si|no|si|Se cancela la obligacion y se gira una diferencia al cliente segun politica de riesgo.',
            'factoring_con_recurso|Factoring con recurso|si|no|no|no|Se compra factura con recurso contra cedente ante incumplimiento del pagador.',
            'factoring_sin_recurso|Factoring sin recurso|si|no|no|no|Se compra factura asumiendo riesgo principal del pagador cedido.',
            'compra_pagare_endoso|Compra de pagare endosado|si|no|si|no|Compra de titulo valor endosado con validacion reforzada de firmantes y trazabilidad.',
            'cartera_negociada_masiva|Cartera negociada masiva|si|si|no|no|Compra de paquete de obligaciones con precio negociado y posible componente de liquidez.',
        ]);
    }
    private function academiaCompraCarteraDefecto(): string
    {
        return implode("\n", [
            'compra_cartera|Compra de cartera|Operacion en la cual INVERSKC paga una obligacion vigente de un cliente ante un tercero y el cliente pasa a deberle a INVERSKC bajo nuevas condiciones.',
            'factoring|Factoring|Compra de facturas o derechos economicos por un valor menor al nominal. El margen financiero surge de la diferencia entre valor nominal y valor de compra.',
            'factoring_con_recurso|Factoring con recurso|Si el pagador final no paga, el cedente responde. Reduce riesgo para INVERSKC y suele implicar mejor precio de compra.',
            'factoring_sin_recurso|Factoring sin recurso|El riesgo de no pago recae principalmente en quien compra la cartera. Requiere analisis mas estricto de pagador y soporte.',
            'desembolso_diferencial|Giro diferencial|Valor adicional entregado al cliente despues de cancelar su deuda base. Debe estar soportado por cupo, politica y capacidad de pago.',
            'margen_bruto|Margen bruto estimado|Diferencia entre saldo nominal certificado y valor negociado de compra. Sirve para medir rentabilidad esperada antes de costos operativos.',
        ]);
    }

    private function patrimonialCatalogoTiposDefecto(): string
    {
        return implode("\n", [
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
        ]);
    }

    private function patrimonialCatalogoCategoriasDefecto(): string
    {
        return implode("\n", ['Residencial', 'Comercial', 'Industrial', 'Mixto']);
    }

    private function patrimonialCatalogoUsosDefecto(): string
    {
        return implode("\n", ['Renta', 'Valorizacion', 'Mixto', 'Desarrollo']);
    }

    private function patrimonialCatalogoCiudadesDefecto(): string
    {
        return implode("\n", ['Bogota', 'Medellin', 'Cali', 'Barranquilla', 'Cartagena', 'Bucaramanga']);
    }

    private function patrimonialCatalogoFrecuenciasDefecto(): string
    {
        return implode("\n", ['mensual', 'trimestral', 'semestral', 'anual']);
    }

    private function patrimonialCatalogoObjetivosInversionDefecto(): string
    {
        return implode("\n", [
            'renta|Renta|Significa enfocarse en caja periodica. Impacto: el motor exige mayor flujo anual y ocupacion.',
            'valorizacion|Valorizacion|Significa enfocarse en ganancia de salida. Impacto: el motor exige mayor relacion valor salida/inversion.',
            'mixto|Mixto|Significa balance entre caja y salida. Impacto: el motor exige cumplimiento intermedio en ambos frentes.',
            'preservacion|Preservacion de capital|Significa proteger principal. Impacto: el motor endurece umbral de VPN y control de riesgo.',
        ]);
    }

    private function patrimonialCatalogoPerfilesRiesgoDefecto(): string
    {
        return implode("\n", [
            'conservador|Conservador|Tolera baja volatilidad. Impacto: sube exigencia de TIR/ROI y baja payback maximo.',
            'moderado|Moderado|Balancea retorno y riesgo. Impacto: mantiene umbrales base del modelo.',
            'agresivo|Agresivo|Acepta mayor volatilidad. Impacto: flexibiliza umbrales y admite mayor ventana de recuperacion.',
        ]);
    }

    private function patrimonialCatalogoPrioridadesDecisionDefecto(): string
    {
        return implode("\n", [
            'rentabilidad|Rentabilidad|Significa priorizar retorno. Impacto: mayor peso de TIR, ROI y VPN en la recomendacion.',
            'liquidez|Liquidez|Significa priorizar caja. Impacto: exige flujo anual y payback mas corto.',
            'equilibrio|Equilibrio riesgo-retorno|Significa evitar extremos. Impacto: combina validacion de retorno y liquidez.',
            'seguridad|Seguridad juridica y operativa|Significa priorizar control. Impacto: endurece filtros de riesgo y consistencia operativa.',
        ]);
    }

    private function patrimonialCatalogoFuentesValorComercialDefecto(): string
    {
        return implode("\n", [
            'avaluo_externo|Avaluo externo|Valor soportado por avaluador independiente o firma especializada.',
            'comparables_mercado|Comparables de mercado|Valor estimado con operaciones comparables recientes en zona y tipologia similar.',
            'broker_inmobiliario|Broker inmobiliario|Valor referencial de comercializador profesional del segmento.',
            'interno_comite|Comite interno|Valor definido por comite tecnico interno con soporte documental.',
        ]);
    }

    private function patrimonialCatalogoEstadosOcupacionalesDefecto(): string
    {
        return implode("\n", [
            'ocupado_total|Ocupado 100%|Activo con ocupacion plena y flujo operativo estable.|0',
            'ocupado_parcial|Ocupado parcial|Activo con ocupacion parcial y riesgo de vacancia moderado.|30',
            'vacante_total|Vacante total|Activo sin ocupacion vigente; requiere plan de colocacion.|100',
            'en_adecuacion|En adecuacion|Activo en obra o ajuste tecnico previo a operacion comercial.|100',
        ]);
    }

    private function patrimonialCatalogoPertenenciaPhDefecto(): string
    {
        return implode("\n", [
            'si|Pertenece a PH|Aplica para inmuebles en propiedad horizontal. Habilita captura de area privada.',
            'no|No pertenece a PH|Activo fuera de propiedad horizontal. No requiere area privada.',
        ]);
    }

    private function patrimonialCatalogoGastosOperativosDefecto(): string
    {
        return implode("\n", [
            'servicios_no_recuperables|Servicios no recuperables|ingreso_bruto|1.0000|Servicios publicos o cuotas no trasladables al arrendatario.',
            'aseo_vigilancia|Aseo y vigilancia|ingreso_bruto|0.8000|Gastos recurrentes de operacion y seguridad.',
            'comision_administracion|Comision de administracion externa|ingreso_bruto|1.5000|Comision por gestion comercial y administrativa.',
            'vacancia_comercial|Costo comercial de vacancia|canon_anual|0.5000|Publicidad, corretaje y alistamiento para nueva colocacion.',
            'gastos_juridicos|Gastos juridicos y notariales|ingreso_bruto|0.4000|Contratos, cobranzas y gestion legal.',
            'impuestos_adicionales|Impuestos y tasas adicionales|valor_catastral|0.1500|Impuestos distintos al predial y estampillas.',
            'tecnologia_operativa|Tecnologia y plataformas|ingreso_bruto|0.2000|Herramientas digitales, software y monitoreo.',
            'seguimiento_cartera|Gestion de recaudo y cartera|ingreso_bruto|0.3500|Costos de seguimiento de pagos y recaudo.',
            'reserva_imprevistos|Reserva de imprevistos|ingreso_bruto|1.0000|Bolsa de contingencia para eventos no previstos.',
            'adecuaciones_menores|Adecuaciones menores recurrentes|valor_comercial|0.2500|Ajustes menores para mantener el activo en uso.',
        ]);
    }

    private function patrimonialCatalogoPlantillasGastoDefecto(): string
    {
        return implode("\n", [
            'residencial_estandar|Residencial estandar|apartaestudio,apartamento,casa,casa lote|Guia base para activos residenciales orientados a renta tradicional.',
            'comercial_urbano|Comercial urbano|local,oficina,bodega,consultorio,edificio|Guia para inmuebles comerciales con mayor intensidad operativa.',
            'lote_desarrollo|Lote y desarrollo|lote,proyecto,finca|Guia para activos de suelo/desarrollo donde prima terreno y preoperativos.',
            'hospitalidad|Hospitalidad|hotel|Guia para activos de hoteleria y operacion intensiva.',
            'general_mixto|General mixto|*|Plantilla transversal cuando no existe tipologia especifica.',
        ]);
    }

    private function patrimonialCatalogoPlantillasGastoDetalleDefecto(): string
    {
        return implode("\n", [
            'residencial_estandar|servicios_no_recuperables|si|ingreso_bruto|1.2000',
            'residencial_estandar|aseo_vigilancia|si|ingreso_bruto|0.9000',
            'residencial_estandar|comision_administracion|si|ingreso_bruto|1.5000',
            'residencial_estandar|vacancia_comercial|si|canon_anual|0.6000',
            'residencial_estandar|gastos_juridicos|si|ingreso_bruto|0.4000',
            'residencial_estandar|impuestos_adicionales|si|valor_catastral|0.1200',
            'residencial_estandar|tecnologia_operativa|si|ingreso_bruto|0.1500',
            'residencial_estandar|seguimiento_cartera|si|ingreso_bruto|0.3500',
            'residencial_estandar|reserva_imprevistos|si|ingreso_bruto|1.0000',
            'residencial_estandar|adecuaciones_menores|si|valor_comercial|0.2000',

            'comercial_urbano|servicios_no_recuperables|si|ingreso_bruto|1.5000',
            'comercial_urbano|aseo_vigilancia|si|ingreso_bruto|1.3000',
            'comercial_urbano|comision_administracion|si|ingreso_bruto|2.0000',
            'comercial_urbano|vacancia_comercial|si|canon_anual|0.9000',
            'comercial_urbano|gastos_juridicos|si|ingreso_bruto|0.7000',
            'comercial_urbano|impuestos_adicionales|si|valor_catastral|0.1800',
            'comercial_urbano|tecnologia_operativa|si|ingreso_bruto|0.3000',
            'comercial_urbano|seguimiento_cartera|si|ingreso_bruto|0.5000',
            'comercial_urbano|reserva_imprevistos|si|ingreso_bruto|1.3000',
            'comercial_urbano|adecuaciones_menores|si|valor_comercial|0.3500',

            'lote_desarrollo|servicios_no_recuperables|si|ingreso_bruto|0.5000',
            'lote_desarrollo|aseo_vigilancia|si|ingreso_bruto|0.6000',
            'lote_desarrollo|comision_administracion|si|ingreso_bruto|0.6000',
            'lote_desarrollo|vacancia_comercial|si|canon_anual|0.3000',
            'lote_desarrollo|gastos_juridicos|si|ingreso_bruto|0.8000',
            'lote_desarrollo|impuestos_adicionales|si|valor_catastral|0.2500',
            'lote_desarrollo|tecnologia_operativa|si|ingreso_bruto|0.1000',
            'lote_desarrollo|seguimiento_cartera|si|ingreso_bruto|0.2000',
            'lote_desarrollo|reserva_imprevistos|si|ingreso_bruto|1.4000',
            'lote_desarrollo|adecuaciones_menores|si|valor_comercial|0.5000',

            'hospitalidad|servicios_no_recuperables|si|ingreso_bruto|2.0000',
            'hospitalidad|aseo_vigilancia|si|ingreso_bruto|1.8000',
            'hospitalidad|comision_administracion|si|ingreso_bruto|2.2000',
            'hospitalidad|vacancia_comercial|si|canon_anual|1.2000',
            'hospitalidad|gastos_juridicos|si|ingreso_bruto|0.6000',
            'hospitalidad|impuestos_adicionales|si|valor_catastral|0.1600',
            'hospitalidad|tecnologia_operativa|si|ingreso_bruto|0.4500',
            'hospitalidad|seguimiento_cartera|si|ingreso_bruto|0.5000',
            'hospitalidad|reserva_imprevistos|si|ingreso_bruto|1.6000',
            'hospitalidad|adecuaciones_menores|si|valor_comercial|0.4500',

            'general_mixto|servicios_no_recuperables|si|ingreso_bruto|1.0000',
            'general_mixto|aseo_vigilancia|si|ingreso_bruto|0.8000',
            'general_mixto|comision_administracion|si|ingreso_bruto|1.5000',
            'general_mixto|vacancia_comercial|si|canon_anual|0.5000',
            'general_mixto|gastos_juridicos|si|ingreso_bruto|0.4000',
            'general_mixto|impuestos_adicionales|si|valor_catastral|0.1500',
            'general_mixto|tecnologia_operativa|si|ingreso_bruto|0.2000',
            'general_mixto|seguimiento_cartera|si|ingreso_bruto|0.3500',
            'general_mixto|reserva_imprevistos|si|ingreso_bruto|1.0000',
            'general_mixto|adecuaciones_menores|si|valor_comercial|0.2500',
        ]);
    }

    private function patrimonialGastoAdminPctDefecto(): string
    {
        return '8';
    }

    private function patrimonialGastoPredialTasaPctDefecto(): string
    {
        return '1';
    }

    private function patrimonialGastoSegurosTasaPctDefecto(): string
    {
        return '0.35';
    }

    private function patrimonialGastoMantenimientoPctDefecto(): string
    {
        return '1.2';
    }

    private function patrimonialGastoCapexPctDefecto(): string
    {
        return '0.8';
    }

    private function patrimonialGastoOtrosPctDefecto(): string
    {
        return '1.5';
    }

    private function patrimonialTendenciaIngresosPpAnualDefecto(): string
    {
        return '0';
    }

    private function patrimonialEscenarioEgresosBasePctDefecto(): string
    {
        return '4';
    }

    private function patrimonialEscenarioEgresosConservadorPctDefecto(): string
    {
        return '6';
    }

    private function patrimonialEscenarioEgresosEstresPctDefecto(): string
    {
        return '8';
    }

    private function patrimonialIpcSyncUrlDefecto(): string
    {
        return 'https://darkorchid-buffalo-281008.hostingersite.com/public/macro_contexto.php?area_id=2&lock_area=1&safe=1&indicator_id=15';
    }

    private function patrimonialSyncInmueblesUrlDefecto(): string
    {
        return 'https://sucasainmobiliaria.com.co/wp-json/jet-cct/inmuebles';
    }

    private function patrimonialSyncClientesUrlDefecto(): string
    {
        return 'https://sucasainmobiliaria.com.co/wp-json/jet-cct/inmuebles';
    }

    private function patrimonialCapitulo1Defecto(): string
    {
        return 'Este modulo es el nucleo analitico de INVERSKC. Permite evaluar activos con criterios financieros para soportar decisiones ejecutivas.';
    }

    private function patrimonialCapitulo2Defecto(): string
    {
        return 'Modelo de datos: evaluacion del activo, bloque de ingresos, bloque de egresos y resultado financiero con trazabilidad historica.';
    }

    private function patrimonialCapitulo3Defecto(): string
    {
        return 'Logica financiera: Flujo = ingresos - egresos; VPN con tasa de descuento; TIR para retorno; ROI y payback para criterio complementario.';
    }

    private function patrimonialCapitulo4Defecto(): string
    {
        return 'Motor de decision: compara VPN, TIR, ocupacion y estructura de egresos para recomendar INVERTIR, FINANCIAR, DESARROLLAR, VENDER o DESCARTAR.';
    }

    private function patrimonialCapitulo5Defecto(): string
    {
        return 'Endpoints: guardar evaluacion, recalcular, listar, consultar detalle y obtener resultados.';
    }

    private function patrimonialCapitulo6Defecto(): string
    {
        return 'Configuracion avanzada: tasas, umbrales de riesgo, catalogos desplegables y academia editable por analista.';
    }

    private function patrimonialImportancia1Defecto(): string
    {
        return 'Alinea la evaluacion con la estrategia del negocio para que la recomendacion responda al objetivo real.';
    }

    private function patrimonialImportancia2Defecto(): string
    {
        return 'Define la calidad del dato base. Sin datos completos de activo no hay evaluacion confiable.';
    }

    private function patrimonialImportancia3Defecto(): string
    {
        return 'Convierte datos en caja proyectada y permite medir rentabilidad con VPN, TIR, ROI y payback.';
    }

    private function patrimonialImportancia4Defecto(): string
    {
        return 'Estandariza criterios para decidir con menos sesgo y mayor trazabilidad analitica.';
    }

    private function patrimonialImportancia5Defecto(): string
    {
        return 'Asegura responsable, fuente y periodicidad para mantener el modelo vivo y auditable.';
    }

    private function patrimonialImportancia6Defecto(): string
    {
        return 'Permite probar escenarios antes de comprometer capital y anticipar desviaciones del negocio.';
    }

    private function baseEstrategicaDefecto(): string
    {
        return implode("\n", [
            'Traslado de cartera de propietarios desde la inmobiliaria matriz.',
            'Productos para arrendatarios con control de servicio (polizas y mantenimiento).',
            'Operaciones especiales bajo criterio conservador y sin captacion de publico.',
            'Referencia de tasa legal basada en fuente oficial y resolucion vigente.',
        ]);
    }
}

