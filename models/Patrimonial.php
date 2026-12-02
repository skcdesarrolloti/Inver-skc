<?php
declare(strict_types=1);

class Patrimonial extends BaseModel
{
    private bool $tablasVerificadas = false;
    private Configuracion $configModel;

    public function __construct()
    {
        parent::__construct();
        $this->configModel = new Configuracion();
        $this->asegurarTablas();
    }

    public function obtenerConfiguracion(): array
    {
        $this->asegurarTablas();

        $global = $this->obtenerConfiguracionDesdeModuloGlobal();
        if ($global !== null) {
            return $global;
        }

        $stmt = $this->db->query('SELECT * FROM patrimonial_configuracion ORDER BY id ASC LIMIT 1');
        $fila = $stmt->fetch();

        if ($fila) {
            return $this->normalizarConfiguracion($fila);
        }

        $defecto = $this->configuracionPorDefecto();
        $this->guardarConfiguracion($defecto);

        return $defecto;
    }

    public function guardarConfiguracion(array $data): void
    {
        $this->asegurarTablas();

        $cfg = $this->normalizarConfiguracion($data);

        $sql = 'INSERT INTO patrimonial_configuracion
                (
                    id, tasa_descuento_base, tasa_objetivo, inflacion, crecimiento_ingresos, crecimiento_egresos, reglas,
                    catalogo_tipos_activo, catalogo_categorias, catalogo_usos, catalogo_ciudades, catalogo_frecuencias,
                    capitulo_1_vision, capitulo_2_modelo_datos, capitulo_3_logica_financiera, capitulo_4_motor_decision,
                    capitulo_5_endpoints, capitulo_6_configuracion_avanzada, capitulo_7_instrucciones_ia
                )
                VALUES (
                    1, :tasa_descuento_base, :tasa_objetivo, :inflacion, :crecimiento_ingresos, :crecimiento_egresos, :reglas,
                    :catalogo_tipos_activo, :catalogo_categorias, :catalogo_usos, :catalogo_ciudades, :catalogo_frecuencias,
                    :capitulo_1_vision, :capitulo_2_modelo_datos, :capitulo_3_logica_financiera, :capitulo_4_motor_decision,
                    :capitulo_5_endpoints, :capitulo_6_configuracion_avanzada, :capitulo_7_instrucciones_ia
                )
                ON DUPLICATE KEY UPDATE
                    tasa_descuento_base = VALUES(tasa_descuento_base),
                    tasa_objetivo = VALUES(tasa_objetivo),
                    inflacion = VALUES(inflacion),
                    crecimiento_ingresos = VALUES(crecimiento_ingresos),
                    crecimiento_egresos = VALUES(crecimiento_egresos),
                    reglas = VALUES(reglas),
                    catalogo_tipos_activo = VALUES(catalogo_tipos_activo),
                    catalogo_categorias = VALUES(catalogo_categorias),
                    catalogo_usos = VALUES(catalogo_usos),
                    catalogo_ciudades = VALUES(catalogo_ciudades),
                    catalogo_frecuencias = VALUES(catalogo_frecuencias),
                    capitulo_1_vision = VALUES(capitulo_1_vision),
                    capitulo_2_modelo_datos = VALUES(capitulo_2_modelo_datos),
                    capitulo_3_logica_financiera = VALUES(capitulo_3_logica_financiera),
                    capitulo_4_motor_decision = VALUES(capitulo_4_motor_decision),
                    capitulo_5_endpoints = VALUES(capitulo_5_endpoints),
                    capitulo_6_configuracion_avanzada = VALUES(capitulo_6_configuracion_avanzada),
                    capitulo_7_instrucciones_ia = VALUES(capitulo_7_instrucciones_ia)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'tasa_descuento_base' => $cfg['tasa_descuento_base'],
            'tasa_objetivo' => $cfg['tasa_objetivo'],
            'inflacion' => $cfg['inflacion'],
            'crecimiento_ingresos' => $cfg['crecimiento_ingresos'],
            'crecimiento_egresos' => $cfg['crecimiento_egresos'],
            'reglas' => $cfg['reglas'],
            'catalogo_tipos_activo' => $cfg['catalogo_tipos_activo'],
            'catalogo_categorias' => $cfg['catalogo_categorias'],
            'catalogo_usos' => $cfg['catalogo_usos'],
            'catalogo_ciudades' => $cfg['catalogo_ciudades'],
            'catalogo_frecuencias' => $cfg['catalogo_frecuencias'],
            'capitulo_1_vision' => $cfg['capitulo_1_vision'],
            'capitulo_2_modelo_datos' => $cfg['capitulo_2_modelo_datos'],
            'capitulo_3_logica_financiera' => $cfg['capitulo_3_logica_financiera'],
            'capitulo_4_motor_decision' => $cfg['capitulo_4_motor_decision'],
            'capitulo_5_endpoints' => $cfg['capitulo_5_endpoints'],
            'capitulo_6_configuracion_avanzada' => $cfg['capitulo_6_configuracion_avanzada'],
            'capitulo_7_instrucciones_ia' => $cfg['capitulo_7_instrucciones_ia'],
        ]);

        $this->sincronizarConfiguracionGlobal($cfg);
    }

    public function guardarEvaluacion(array $data): int
    {
        $this->asegurarTablas();
        $config = $this->obtenerConfiguracion();

        $pertenecePh = $this->normalizarPertenenciaPh((string)($data['pertenece_ph'] ?? 'no'));
        $tipoActivo = trim((string)($data['tipo_activo'] ?? 'Inmueble'));
        $areaTerreno = max(0.0, numero_seguro($data['area_terreno_m2'] ?? 0));
        $areaConstruida = max(0.0, numero_seguro($data['area_construida_m2'] ?? ($data['area_m2'] ?? 0)));
        $areaPrivada = max(0.0, numero_seguro($data['area_privada_m2'] ?? 0));
        if ($pertenecePh === 'si') {
            $areaTerreno = 0.0;
            $areaConstruida = 0.0;
        } else {
            $areaPrivada = 0.0;
        }
        $areaBaseM2 = $this->resolverAreaAnalisis($tipoActivo, $pertenecePh, $areaTerreno, $areaConstruida, $areaPrivada);
        $vacanciaPct = max(0.0, min(100.0, (float)numero_seguro($data['vacancia_pct'] ?? 0)));

        $evaluacion = [
            'objetivo_inversion' => strtolower(trim((string)($data['objetivo_inversion'] ?? 'renta'))),
            'perfil_riesgo_objetivo' => strtolower(trim((string)($data['perfil_riesgo_objetivo'] ?? 'moderado'))),
            'prioridad_decision' => strtolower(trim((string)($data['prioridad_decision'] ?? 'rentabilidad'))),
            'cliente_contexto_id' => max(0, (int)numero_seguro($data['cliente_contexto_id'] ?? 0)),
            'cliente_contexto_nombre' => trim((string)($data['cliente_contexto_nombre'] ?? '')),
            'cliente_contexto_identificacion' => trim((string)($data['cliente_contexto_identificacion'] ?? '')),
            'inmueble_contexto_id' => max(0, (int)numero_seguro($data['inmueble_contexto_id'] ?? 0)),
            'inmueble_contexto_nombre' => trim((string)($data['inmueble_contexto_nombre'] ?? '')),
            'nombre_activo' => trim((string)($data['nombre_activo'] ?? '')),
            'tipo_activo' => $tipoActivo,
            'categoria' => trim((string)($data['categoria'] ?? '')),
            'uso' => trim((string)($data['uso'] ?? '')),
            'ciudad' => trim((string)($data['ciudad'] ?? 'Bogota')),
            'valor_comercial' => max(0.0, numero_seguro($data['valor_comercial'] ?? 0)),
            'valor_catastral' => max(0.0, numero_seguro($data['valor_catastral'] ?? 0)),
            'valor_salida' => max(0.0, numero_seguro($data['valor_salida'] ?? 0)),
            'inversion_modo_costos' => in_array(strtolower(trim((string)($data['inversion_modo_costos'] ?? 'estimado_api'))), ['estimado_api', 'manual'], true)
                ? strtolower(trim((string)($data['inversion_modo_costos'] ?? 'estimado_api')))
                : 'estimado_api',
            'inversion_valor_compra' => max(0.0, numero_seguro($data['inversion_valor_compra'] ?? ($data['valor_comercial'] ?? 0))),
            'inversion_tasa_notaria_pct' => max(0.0, numero_seguro($data['inversion_tasa_notaria_pct'] ?? 0.30)),
            'inversion_tasa_registro_pct' => max(0.0, numero_seguro($data['inversion_tasa_registro_pct'] ?? 1.67)),
            'inversion_tasa_impuestos_pct' => max(0.0, numero_seguro($data['inversion_tasa_impuestos_pct'] ?? 1.00)),
            'inversion_tasa_comision_pct' => max(0.0, numero_seguro($data['inversion_tasa_comision_pct'] ?? 0.00)),
            'inversion_costo_notaria' => max(0.0, numero_seguro($data['inversion_costo_notaria'] ?? 0)),
            'inversion_costo_registro' => max(0.0, numero_seguro($data['inversion_costo_registro'] ?? 0)),
            'inversion_costo_impuestos' => max(0.0, numero_seguro($data['inversion_costo_impuestos'] ?? 0)),
            'inversion_costo_comision' => max(0.0, numero_seguro($data['inversion_costo_comision'] ?? 0)),
            'inversion_costo_estudio_titulos' => max(0.0, numero_seguro($data['inversion_costo_estudio_titulos'] ?? 0)),
            'inversion_costo_adecuaciones' => max(0.0, numero_seguro($data['inversion_costo_adecuaciones'] ?? 0)),
            'inversion_costo_otros' => max(0.0, numero_seguro($data['inversion_costo_otros'] ?? 0)),
            'inversion_costos_incurridos_total' => max(0.0, numero_seguro($data['inversion_costos_incurridos_total'] ?? 0)),
            'inversion_inicial_total' => max(0.0, numero_seguro($data['inversion_inicial_total'] ?? 0)),
            'horizonte' => max(1, min(40, (int)numero_seguro($data['horizonte'] ?? 10))),
            'pertenece_ph' => $pertenecePh,
            'area_terreno_m2' => $areaTerreno,
            'area_construida_m2' => $areaConstruida,
            'area_privada_m2' => $areaPrivada,
            'area_m2' => $areaBaseM2,
            'vacancia_pct' => $vacanciaPct,
            'antiguedad_anios' => max(0, (int)numero_seguro($data['antiguedad_anios'] ?? 0)),
            'fecha_avaluo' => trim((string)($data['fecha_avaluo'] ?? '')) !== '' ? trim((string)$data['fecha_avaluo']) : null,
            'fuente_valor_comercial' => trim((string)($data['fuente_valor_comercial'] ?? '')),
            'estado_ocupacional' => trim((string)($data['estado_ocupacional'] ?? '')),
            'observaciones_activo' => trim((string)($data['observaciones_activo'] ?? '')),
            'tasa_descuento' => (float)numero_seguro($data['tasa_descuento'] ?? $config['tasa_descuento_base']),
            'tasa_objetivo' => (float)numero_seguro($data['tasa_objetivo'] ?? $config['tasa_objetivo']),
            'fecha_analisis' => trim((string)($data['fecha_analisis'] ?? date('Y-m-d'))),
            'criterio_riesgo' => trim((string)($data['criterio_riesgo'] ?? 'moderado')),
            'umbral_vpn_min' => (float)numero_seguro($data['umbral_vpn_min'] ?? 0),
            'umbral_tir_min' => (float)numero_seguro($data['umbral_tir_min'] ?? 0),
            'umbral_roi_min' => (float)numero_seguro($data['umbral_roi_min'] ?? 0),
            'umbral_payback_max' => (float)numero_seguro($data['umbral_payback_max'] ?? 0),
            'fuente_datos' => trim((string)($data['fuente_datos'] ?? '')),
            'metodo_valuacion' => trim((string)($data['metodo_valuacion'] ?? '')),
            'responsable_analisis' => trim((string)($data['responsable_analisis'] ?? '')),
            'periodicidad_revision' => trim((string)($data['periodicidad_revision'] ?? '')),
            'observacion_integracion' => trim((string)($data['observacion_integracion'] ?? '')),
        ];
        if ((string)$evaluacion['area_m2'] < 0) {
            $evaluacion['area_m2'] = 0.0;
        }

        $ingresos = [
            'canon' => max(0.0, numero_seguro($data['canon'] ?? 0)),
            'ocupacion' => max(0.0, min(100.0, (float)numero_seguro($data['ocupacion'] ?? 100))),
            'otros_ingresos' => max(0.0, numero_seguro($data['otros_ingresos'] ?? 0)),
            'crecimiento' => (float)numero_seguro($data['crecimiento_ingresos'] ?? $config['crecimiento_ingresos']),
            'frecuencia' => trim((string)($data['frecuencia'] ?? 'mensual')),
            'ipc_proyectado_pct' => (float)numero_seguro($data['ipc_proyectado_pct'] ?? 0),
            'puntos_adicionales_ingresos_pct' => (float)numero_seguro($data['puntos_adicionales_ingresos_pct'] ?? 0),
            'tendencia_ingresos_pp_anual' => (float)numero_seguro($data['tendencia_ingresos_pp_anual'] ?? 0),
            'incremento_contrato_anio1_pct' => (float)numero_seguro($data['incremento_contrato_anio1_pct'] ?? ($data['crecimiento_ingresos'] ?? $config['crecimiento_ingresos'])),
            'ipc_modo' => trim((string)($data['ipc_modo'] ?? 'automatico')),
            'ipc_metodo' => trim((string)($data['ipc_metodo'] ?? 'mejor_error')),
            'ipc_ajuste_anual_pp' => (float)numero_seguro($data['ipc_ajuste_anual_pp'] ?? 0),
            'ipc_historial_json' => trim((string)($data['ipc_historial_json'] ?? '')),
            'ipc_proyeccion_json' => trim((string)($data['ipc_proyeccion_json'] ?? '')),
        ];
        if ($vacanciaPct > 0) {
            $ingresos['ocupacion'] = min($ingresos['ocupacion'], max(0.0, 100.0 - $vacanciaPct));
        }

        $egresos = [
            'administracion' => max(0.0, numero_seguro($data['administracion'] ?? 0)),
            'predial' => max(0.0, numero_seguro($data['predial'] ?? 0)),
            'seguros' => max(0.0, numero_seguro($data['seguros'] ?? 0)),
            'mantenimiento' => max(0.0, numero_seguro($data['mantenimiento'] ?? 0)),
            'capex' => max(0.0, numero_seguro($data['capex'] ?? 0)),
            'otros' => max(0.0, numero_seguro($data['otros_egresos'] ?? 0)),
            'crecimiento' => (float)numero_seguro($data['crecimiento_egresos'] ?? $config['crecimiento_egresos']),
            'modo' => trim((string)($data['egresos_modo'] ?? 'porcentaje_constante')),
            'proyeccion_json' => trim((string)($data['egresos_proyeccion_json'] ?? '')),
        ];

        if ($evaluacion['nombre_activo'] === '') {
            throw new RuntimeException('El nombre del activo es obligatorio.');
        }
        if ($evaluacion['valor_comercial'] <= 0) {
            throw new RuntimeException('El valor comercial debe ser mayor a cero.');
        }
        if ($evaluacion['inversion_costos_incurridos_total'] <= 0.0) {
            $evaluacion['inversion_costos_incurridos_total'] =
                (float)$evaluacion['inversion_costo_notaria']
                + (float)$evaluacion['inversion_costo_registro']
                + (float)$evaluacion['inversion_costo_impuestos']
                + (float)$evaluacion['inversion_costo_comision']
                + (float)$evaluacion['inversion_costo_estudio_titulos']
                + (float)$evaluacion['inversion_costo_adecuaciones']
                + (float)$evaluacion['inversion_costo_otros'];
        }
        if ($evaluacion['inversion_inicial_total'] <= 0.0) {
            $evaluacion['inversion_inicial_total'] =
                (float)$evaluacion['inversion_valor_compra']
                + (float)$evaluacion['inversion_costos_incurridos_total'];
        }

        $this->db->beginTransaction();

        try {
            $stmtEval = $this->db->prepare('INSERT INTO patrimonial_evaluaciones
                (objetivo_inversion, perfil_riesgo_objetivo, prioridad_decision, cliente_contexto_id, cliente_contexto_nombre, cliente_contexto_identificacion, inmueble_contexto_id, inmueble_contexto_nombre, nombre_activo, tipo_activo, categoria, uso, ciudad, valor_comercial, valor_catastral, valor_salida, inversion_modo_costos, inversion_valor_compra, inversion_tasa_notaria_pct, inversion_tasa_registro_pct, inversion_tasa_impuestos_pct, inversion_tasa_comision_pct, inversion_costo_notaria, inversion_costo_registro, inversion_costo_impuestos, inversion_costo_comision, inversion_costo_estudio_titulos, inversion_costo_adecuaciones, inversion_costo_otros, inversion_costos_incurridos_total, inversion_inicial_total, horizonte, pertenece_ph, area_terreno_m2, area_construida_m2, area_privada_m2, area_m2, vacancia_pct, antiguedad_anios, fecha_avaluo, fuente_valor_comercial, estado_ocupacional, observaciones_activo, tasa_descuento, tasa_objetivo, fecha_analisis, criterio_riesgo, umbral_vpn_min, umbral_tir_min, umbral_roi_min, umbral_payback_max, fuente_datos, metodo_valuacion, responsable_analisis, periodicidad_revision, observacion_integracion)
                VALUES
                (:objetivo_inversion, :perfil_riesgo_objetivo, :prioridad_decision, :cliente_contexto_id, :cliente_contexto_nombre, :cliente_contexto_identificacion, :inmueble_contexto_id, :inmueble_contexto_nombre, :nombre_activo, :tipo_activo, :categoria, :uso, :ciudad, :valor_comercial, :valor_catastral, :valor_salida, :inversion_modo_costos, :inversion_valor_compra, :inversion_tasa_notaria_pct, :inversion_tasa_registro_pct, :inversion_tasa_impuestos_pct, :inversion_tasa_comision_pct, :inversion_costo_notaria, :inversion_costo_registro, :inversion_costo_impuestos, :inversion_costo_comision, :inversion_costo_estudio_titulos, :inversion_costo_adecuaciones, :inversion_costo_otros, :inversion_costos_incurridos_total, :inversion_inicial_total, :horizonte, :pertenece_ph, :area_terreno_m2, :area_construida_m2, :area_privada_m2, :area_m2, :vacancia_pct, :antiguedad_anios, :fecha_avaluo, :fuente_valor_comercial, :estado_ocupacional, :observaciones_activo, :tasa_descuento, :tasa_objetivo, :fecha_analisis, :criterio_riesgo, :umbral_vpn_min, :umbral_tir_min, :umbral_roi_min, :umbral_payback_max, :fuente_datos, :metodo_valuacion, :responsable_analisis, :periodicidad_revision, :observacion_integracion)');
            $stmtEval->execute($evaluacion);

            $evaluacionId = (int)$this->db->lastInsertId();

            $stmtIng = $this->db->prepare('INSERT INTO patrimonial_ingresos
                (evaluacion_id, canon, ocupacion, otros_ingresos, crecimiento, frecuencia, ipc_proyectado_pct, puntos_adicionales_ingresos_pct, tendencia_ingresos_pp_anual, incremento_contrato_anio1_pct, ipc_modo, ipc_metodo, ipc_ajuste_anual_pp, ipc_historial_json, ipc_proyeccion_json)
                VALUES
                (:evaluacion_id, :canon, :ocupacion, :otros_ingresos, :crecimiento, :frecuencia, :ipc_proyectado_pct, :puntos_adicionales_ingresos_pct, :tendencia_ingresos_pp_anual, :incremento_contrato_anio1_pct, :ipc_modo, :ipc_metodo, :ipc_ajuste_anual_pp, :ipc_historial_json, :ipc_proyeccion_json)');
            $stmtIng->execute([
                'evaluacion_id' => $evaluacionId,
                'canon' => $ingresos['canon'],
                'ocupacion' => $ingresos['ocupacion'],
                'otros_ingresos' => $ingresos['otros_ingresos'],
                'crecimiento' => $ingresos['crecimiento'],
                'frecuencia' => $ingresos['frecuencia'],
                'ipc_proyectado_pct' => $ingresos['ipc_proyectado_pct'],
                'puntos_adicionales_ingresos_pct' => $ingresos['puntos_adicionales_ingresos_pct'],
                'tendencia_ingresos_pp_anual' => $ingresos['tendencia_ingresos_pp_anual'],
                'incremento_contrato_anio1_pct' => $ingresos['incremento_contrato_anio1_pct'],
                'ipc_modo' => $ingresos['ipc_modo'],
                'ipc_metodo' => $ingresos['ipc_metodo'],
                'ipc_ajuste_anual_pp' => $ingresos['ipc_ajuste_anual_pp'],
                'ipc_historial_json' => $ingresos['ipc_historial_json'],
                'ipc_proyeccion_json' => $ingresos['ipc_proyeccion_json'],
            ]);

            $stmtEgr = $this->db->prepare('INSERT INTO patrimonial_egresos
                (evaluacion_id, administracion, predial, seguros, mantenimiento, capex, otros, crecimiento, modo_proyeccion, proyeccion_json)
                VALUES
                (:evaluacion_id, :administracion, :predial, :seguros, :mantenimiento, :capex, :otros, :crecimiento, :modo_proyeccion, :proyeccion_json)');
            $stmtEgr->execute([
                'evaluacion_id' => $evaluacionId,
                'administracion' => $egresos['administracion'],
                'predial' => $egresos['predial'],
                'seguros' => $egresos['seguros'],
                'mantenimiento' => $egresos['mantenimiento'],
                'capex' => $egresos['capex'],
                'otros' => $egresos['otros'],
                'crecimiento' => $egresos['crecimiento'],
                'modo_proyeccion' => $egresos['modo'],
                'proyeccion_json' => $egresos['proyeccion_json'],
            ]);

            $this->recalcularEvaluacion($evaluacionId);
            $this->db->commit();

            return $evaluacionId;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function recalcularEvaluacion(int $evaluacionId): array
    {
        $this->asegurarTablas();
        $detalle = $this->obtenerDetalle($evaluacionId);
        if (!$detalle) {
            throw new RuntimeException('No se encontro la evaluacion patrimonial solicitada.');
        }

        $config = $this->obtenerConfiguracion();
        $reglas = $this->parsearReglas((string)$config['reglas']);

        $horizonte = max(1, (int)($detalle['horizonte'] ?? 10));
        $inversionInicial = max(
            0.0,
            (float)($detalle['inversion_inicial_total'] ?? 0)
        );
        if ($inversionInicial <= 0.0) {
            $inversionInicial = max(0.0, (float)($detalle['inversion_valor_compra'] ?? ($detalle['valor_comercial'] ?? 0)));
        }
        $valorSalida = max(0.0, (float)($detalle['valor_salida'] ?? 0));

        $canonMensual = max(0.0, (float)($detalle['canon'] ?? 0));
        $ocupacion = max(0.0, min(100.0, (float)($detalle['ocupacion'] ?? 100)));
        $vacanciaPct = max(0.0, min(100.0, (float)($detalle['vacancia_pct'] ?? 0)));
        if ($vacanciaPct > 0) {
            $ocupacion = min($ocupacion, max(0.0, 100.0 - $vacanciaPct));
        }
        $otrosIngresos = max(0.0, (float)($detalle['otros_ingresos'] ?? 0));
        $crecimientoIngresosAplicadoPct = (float)($detalle['crecimiento_ingresos'] ?? 0);
        $crecimientoIngresosConstante = $this->porcentajeADecimal($crecimientoIngresosAplicadoPct);
        $ipcProyectadoPct = (float)($detalle['ipc_proyectado_pct'] ?? 0);
        $puntosIngresosPct = (float)($detalle['puntos_adicionales_ingresos_pct'] ?? 0);
        $tendenciaIngresosPpAnual = (float)($detalle['tendencia_ingresos_pp_anual'] ?? 0);
        $incrementoContratoAnio1Pct = (float)($detalle['incremento_contrato_anio1_pct'] ?? $crecimientoIngresosAplicadoPct);
        $ipcProyeccionPorAnio = $this->normalizarSerieProyeccionPorAnio(
            (string)($detalle['ipc_proyeccion_json'] ?? ''),
            $horizonte
        );
        $crecimientoIngresosBasePct = $ipcProyectadoPct + $puntosIngresosPct;
        $usaTendenciaIngresos = abs($crecimientoIngresosBasePct) > 0.000001 || abs($tendenciaIngresosPpAnual) > 0.000001;

        $egresoBase = max(0.0, (float)($detalle['administracion'] ?? 0))
            + max(0.0, (float)($detalle['predial'] ?? 0))
            + max(0.0, (float)($detalle['seguros'] ?? 0))
            + max(0.0, (float)($detalle['mantenimiento'] ?? 0))
            + max(0.0, (float)($detalle['capex'] ?? 0))
            + max(0.0, (float)($detalle['otros'] ?? 0));
        $egresosModo = strtolower(trim((string)($detalle['egresos_modo'] ?? 'porcentaje_constante')));
        if (!in_array($egresosModo, ['porcentaje_constante', 'valor_fijo_anual', 'porcentaje_anual_manual'], true)) {
            $egresosModo = 'porcentaje_constante';
        }
        $egresosProyeccionPorAnio = $this->normalizarSerieProyeccionPorAnio(
            (string)($detalle['egresos_proyeccion_json'] ?? ''),
            $horizonte
        );
        $crecimientoEgresos = $this->porcentajeADecimal((float)($detalle['crecimiento_egresos'] ?? 0));

        $frecuencia = strtolower(trim((string)($detalle['frecuencia'] ?? 'mensual')));
        $factorFrecuencia = match ($frecuencia) {
            'anual' => 1,
            'trimestral' => 4,
            'semestral' => 2,
            default => 12,
        };

        $ingresoBase = (($canonMensual * $factorFrecuencia) * ($ocupacion / 100)) + ($otrosIngresos * $factorFrecuencia);

        $tasaDescuentoPct = (float)($detalle['tasa_descuento'] ?? $config['tasa_descuento_base']);
        if ($tasaDescuentoPct <= 0) {
            $tasaDescuentoPct = (float)$config['tasa_descuento_base'];
        }
        $tasaDescuento = $this->porcentajeADecimal($tasaDescuentoPct);

        $tasaObjetivoPct = (float)($detalle['tasa_objetivo'] ?? $config['tasa_objetivo']);
        if ($tasaObjetivoPct <= 0) {
            $tasaObjetivoPct = (float)$config['tasa_objetivo'];
        }

        $serie = [];
        $flujos = [];
        $cashflowsTir = [-$inversionInicial];
        $vpn = -$inversionInicial;
        $flujoTotal = 0.0;
        $ingresoAnual = $ingresoBase;
        $egresoAnual = $egresoBase;

        for ($anio = 1; $anio <= $horizonte; $anio++) {
            if ($anio > 1) {
                if ($anio === 2) {
                    $tasaIngresoAnualPct = max(-95.0, $incrementoContratoAnio1Pct);
                    $ingresoAnual *= (1 + ($tasaIngresoAnualPct / 100));
                } elseif (isset($ipcProyeccionPorAnio[$anio])) {
                    $tasaIngresoAnualPct = max(-95.0, (float)$ipcProyeccionPorAnio[$anio] + $puntosIngresosPct);
                    $ingresoAnual *= (1 + ($tasaIngresoAnualPct / 100));
                } elseif ($usaTendenciaIngresos) {
                    $tasaIngresoAnualPct = max(-95.0, $crecimientoIngresosBasePct + ($tendenciaIngresosPpAnual * ($anio - 1)));
                    $ingresoAnual *= (1 + ($tasaIngresoAnualPct / 100));
                } else {
                    $ingresoAnual *= (1 + $crecimientoIngresosConstante);
                }
                if ($egresosModo === 'valor_fijo_anual') {
                    $egresoAnual = $egresoBase;
                } elseif ($egresosModo === 'porcentaje_anual_manual') {
                    $tasaEgresoPct = (float)($egresosProyeccionPorAnio[$anio] ?? (($detalle['crecimiento_egresos'] ?? 0)));
                    $egresoAnual *= (1 + $this->porcentajeADecimal($tasaEgresoPct));
                } else {
                    $egresoAnual *= (1 + $crecimientoEgresos);
                }
            }
            $flujoAnual = $ingresoAnual - $egresoAnual;

            if ($anio === $horizonte) {
                $flujoAnual += $valorSalida;
            }

            $flujoDescontado = $flujoAnual / pow(1 + $tasaDescuento, $anio);

            $vpn += $flujoDescontado;
            $flujoTotal += $flujoAnual;
            $flujos[] = $flujoAnual;
            $cashflowsTir[] = $flujoAnual;

            $serie[] = [
                'anio' => $anio,
                'ingreso' => round($ingresoAnual, 2),
                'egreso' => round($egresoAnual, 2),
                'flujo' => round($flujoAnual, 2),
                'flujo_descontado' => round($flujoDescontado, 2),
            ];
        }

        $tirDecimal = $this->calcularTir($cashflowsTir);
        $tirPct = $tirDecimal !== null ? round($tirDecimal * 100, 6) : 0.0;

        $roi = $inversionInicial > 0 ? (($flujoTotal - $inversionInicial) / $inversionInicial) * 100 : 0.0;
        $payback = $this->calcularPayback($inversionInicial, $flujos);
        $flujoPromedio = $horizonte > 0 ? ($flujoTotal / $horizonte) : 0.0;
        $tipoActivoDetalle = strtolower(trim((string)($detalle['tipo_activo'] ?? '')));
        $esPh = $this->normalizarPertenenciaPh((string)($detalle['pertenece_ph'] ?? 'no')) === 'si';
        if (str_contains($tipoActivoDetalle, 'lote')) {
            $areaReferenciaM2 = max(0.0, (float)($detalle['area_terreno_m2'] ?? ($detalle['area_m2'] ?? 0)));
        } elseif ($esPh) {
            $areaReferenciaM2 = max(0.0, (float)($detalle['area_privada_m2'] ?? ($detalle['area_m2'] ?? 0)));
        } else {
            $areaReferenciaM2 = max(0.0, (float)($detalle['area_construida_m2'] ?? ($detalle['area_m2'] ?? 0)));
        }
        $flujoPorM2 = $areaReferenciaM2 > 0 ? ($flujoPromedio / $areaReferenciaM2) : 0.0;
        $vpnPorM2 = $areaReferenciaM2 > 0 ? ($vpn / $areaReferenciaM2) : 0.0;

        [$recomendacion, $explicacion] = $this->motorDecision([
            'vpn' => $vpn,
            'tir_pct' => $tirPct,
            'roi_pct' => $roi,
            'payback' => $payback,
            'tasa_objetivo_pct' => $tasaObjetivoPct,
            'flujo_promedio' => $flujoPromedio,
            'inversion_inicial' => $inversionInicial,
            'capex_base' => max(0.0, (float)($detalle['capex'] ?? 0)),
            'ingreso_base' => $ingresoBase,
            'valor_salida' => $valorSalida,
            'ocupacion' => $ocupacion,
            'criterio_riesgo' => (string)($detalle['criterio_riesgo'] ?? 'moderado'),
            'objetivo_inversion' => (string)($detalle['objetivo_inversion'] ?? 'renta'),
            'perfil_riesgo_objetivo' => (string)($detalle['perfil_riesgo_objetivo'] ?? 'moderado'),
            'prioridad_decision' => (string)($detalle['prioridad_decision'] ?? 'rentabilidad'),
            'umbral_vpn_min' => (float)($detalle['umbral_vpn_min'] ?? 0),
            'umbral_tir_min' => (float)($detalle['umbral_tir_min'] ?? 0),
            'umbral_roi_min' => (float)($detalle['umbral_roi_min'] ?? 0),
            'umbral_payback_max' => (float)($detalle['umbral_payback_max'] ?? 0),
        ], $reglas);

        $resultado = [
            'evaluacion_id' => $evaluacionId,
            'flujo' => round($flujoPromedio, 2),
            'vpn' => round($vpn, 2),
            'tir' => round($tirPct, 4),
            'roi' => round($roi, 4),
            'payback' => $payback !== null ? round($payback, 4) : null,
            'recomendacion' => $recomendacion,
            'explicacion' => $explicacion,
            'serie' => $serie,
            'supuestos' => [
                'tasa_descuento_pct' => $tasaDescuentoPct,
                'tasa_objetivo_pct' => $tasaObjetivoPct,
                'crecimiento_ingresos_pct' => round($crecimientoIngresosAplicadoPct, 4),
                'crecimiento_ingresos_base_pct' => round($crecimientoIngresosBasePct, 4),
                'tendencia_ingresos_pp_anual' => round($tendenciaIngresosPpAnual, 4),
                'incremento_contrato_anio1_pct' => round($incrementoContratoAnio1Pct, 4),
                'crecimiento_egresos_pct' => round($crecimientoEgresos * 100, 4),
                'egresos_modo' => $egresosModo,
                'vacancia_pct' => round($vacanciaPct, 4),
            ],
            'area_referencia_m2' => round($areaReferenciaM2, 4),
            'flujo_m2' => round($flujoPorM2, 2),
            'vpn_m2' => round($vpnPorM2, 2),
        ];

        $stmtResultado = $this->db->prepare('INSERT INTO patrimonial_resultados
            (evaluacion_id, flujo, vpn, tir, roi, payback, recomendacion, explicacion)
            VALUES (:evaluacion_id, :flujo, :vpn, :tir, :roi, :payback, :recomendacion, :explicacion)
            ON DUPLICATE KEY UPDATE
                flujo = VALUES(flujo),
                vpn = VALUES(vpn),
                tir = VALUES(tir),
                roi = VALUES(roi),
                payback = VALUES(payback),
                recomendacion = VALUES(recomendacion),
                explicacion = VALUES(explicacion)');
        $stmtResultado->execute([
            'evaluacion_id' => $resultado['evaluacion_id'],
            'flujo' => $resultado['flujo'],
            'vpn' => $resultado['vpn'],
            'tir' => $resultado['tir'],
            'roi' => $resultado['roi'],
            'payback' => $resultado['payback'],
            'recomendacion' => $resultado['recomendacion'],
            'explicacion' => $resultado['explicacion'],
        ]);

        return $resultado;
    }

    public function listarEvaluaciones(int $limite = 200): array
    {
        $this->asegurarTablas();

        $limite = max(1, min(1000, $limite));
        $sql = 'SELECT
                    e.id,
                    e.nombre_activo,
                    e.tipo_activo,
                    e.categoria,
                    e.ciudad,
                    e.valor_comercial,
                    e.valor_salida,
                    e.horizonte,
                    e.fecha_analisis,
                    r.flujo,
                    r.vpn,
                    r.tir,
                    r.roi,
                    r.payback,
                    r.recomendacion
                FROM patrimonial_evaluaciones e
                LEFT JOIN patrimonial_resultados r ON r.evaluacion_id = e.id
                ORDER BY e.id DESC
                LIMIT ' . (int)$limite;

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    public function obtenerDetalle(int $evaluacionId): ?array
    {
        $this->asegurarTablas();

        $stmt = $this->db->prepare('SELECT
                e.*,
                i.canon,
                i.ocupacion,
                i.otros_ingresos,
                i.crecimiento AS crecimiento_ingresos,
                i.frecuencia,
                i.ipc_proyectado_pct,
                i.puntos_adicionales_ingresos_pct,
                i.tendencia_ingresos_pp_anual,
                i.incremento_contrato_anio1_pct,
                i.ipc_modo,
                i.ipc_metodo,
                i.ipc_ajuste_anual_pp,
                i.ipc_historial_json,
                i.ipc_proyeccion_json,
                g.administracion,
                g.predial,
                g.seguros,
                g.mantenimiento,
                g.capex,
                g.otros,
                g.crecimiento AS crecimiento_egresos,
                g.modo_proyeccion AS egresos_modo,
                g.proyeccion_json AS egresos_proyeccion_json,
                r.flujo,
                r.vpn,
                r.tir,
                r.roi,
                r.payback,
                r.recomendacion,
                r.explicacion
            FROM patrimonial_evaluaciones e
            LEFT JOIN patrimonial_ingresos i ON i.evaluacion_id = e.id
            LEFT JOIN patrimonial_egresos g ON g.evaluacion_id = e.id
            LEFT JOIN patrimonial_resultados r ON r.evaluacion_id = e.id
            WHERE e.id = :id
            LIMIT 1');
        $stmt->execute(['id' => $evaluacionId]);
        $fila = $stmt->fetch();

        return $fila ?: null;
    }

    public function obtenerResultados(int $evaluacionId): ?array
    {
        $detalle = $this->obtenerDetalle($evaluacionId);
        if (!$detalle) {
            return null;
        }

        return $this->recalcularEvaluacion($evaluacionId);
    }

    private function motorDecision(array $contexto, array $reglas): array
    {
        $vpn = (float)($contexto['vpn'] ?? 0);
        $tirPct = (float)($contexto['tir_pct'] ?? 0);
        $roiPct = (float)($contexto['roi_pct'] ?? 0);
        $payback = $contexto['payback'] !== null ? (float)$contexto['payback'] : null;
        $tasaObjetivo = (float)($contexto['tasa_objetivo_pct'] ?? 0);
        $flujoPromedio = (float)($contexto['flujo_promedio'] ?? 0);
        $inversionInicial = max(0.0, (float)($contexto['inversion_inicial'] ?? 0));
        $capexBase = max(0.0, (float)($contexto['capex_base'] ?? 0));
        $ingresoBase = max(0.0, (float)($contexto['ingreso_base'] ?? 0));
        $valorSalida = max(0.0, (float)($contexto['valor_salida'] ?? 0));
        $ocupacion = max(0.0, min(100.0, (float)($contexto['ocupacion'] ?? 100)));
        $criterioRiesgo = strtolower(trim((string)($contexto['criterio_riesgo'] ?? 'moderado')));
        $objetivoInversion = strtolower(trim((string)($contexto['objetivo_inversion'] ?? 'renta')));
        $perfilRiesgoObjetivo = strtolower(trim((string)($contexto['perfil_riesgo_objetivo'] ?? 'moderado')));
        $prioridadDecision = strtolower(trim((string)($contexto['prioridad_decision'] ?? 'rentabilidad')));
        $umbralVpnMin = (float)($contexto['umbral_vpn_min'] ?? 0);
        $umbralTirMin = (float)($contexto['umbral_tir_min'] ?? 0);
        $umbralRoiMin = (float)($contexto['umbral_roi_min'] ?? 0);
        $umbralPaybackMax = max(0.0, (float)($contexto['umbral_payback_max'] ?? 0));

        $flujoBajoPct = (float)($reglas['flujo_bajo_pct'] ?? 0.03);
        $capexAltoPctIngreso = (float)($reglas['capex_alto_pct_ingreso'] ?? 0.25);
        $ocupacionRiesgoAlto = (float)($reglas['ocupacion_riesgo_alto_pct'] ?? 60);
        $tirRiesgoAlto = (float)($reglas['tir_riesgo_alto_pct'] ?? 0);

        if (!in_array($objetivoInversion, ['renta', 'valorizacion', 'mixto', 'preservacion'], true)) {
            $objetivoInversion = 'renta';
        }
        if (!in_array($perfilRiesgoObjetivo, ['conservador', 'moderado', 'agresivo'], true)) {
            $perfilRiesgoObjetivo = 'moderado';
        }
        if (!in_array($prioridadDecision, ['rentabilidad', 'liquidez', 'equilibrio', 'seguridad'], true)) {
            $prioridadDecision = 'rentabilidad';
        }

        $perfilPolitica = [
            'conservador' => ['tir_delta' => 1.8, 'roi_delta' => 1.0, 'vpn_mult' => 0.015, 'payback_base' => 8.0, 'ocup_extra' => 10.0, 'flujo_mult' => 1.2],
            'moderado' => ['tir_delta' => 0.0, 'roi_delta' => 0.0, 'vpn_mult' => 0.0, 'payback_base' => 10.0, 'ocup_extra' => 4.0, 'flujo_mult' => 1.0],
            'agresivo' => ['tir_delta' => -1.2, 'roi_delta' => -0.6, 'vpn_mult' => -0.003, 'payback_base' => 13.0, 'ocup_extra' => -6.0, 'flujo_mult' => 0.78],
        ];

        $objetivoPolitica = [
            'renta' => ['tir_delta' => 0.2, 'roi_delta' => 0.1, 'flujo_mult' => 1.18, 'salida_min' => 0.95, 'vpn_mult' => 0.0],
            'valorizacion' => ['tir_delta' => -0.2, 'roi_delta' => -0.3, 'flujo_mult' => 0.75, 'salida_min' => 1.12, 'vpn_mult' => 0.0],
            'mixto' => ['tir_delta' => 0.0, 'roi_delta' => 0.0, 'flujo_mult' => 1.0, 'salida_min' => 1.05, 'vpn_mult' => 0.0],
            'preservacion' => ['tir_delta' => 0.9, 'roi_delta' => 0.7, 'flujo_mult' => 1.05, 'salida_min' => 1.0, 'vpn_mult' => 0.012],
        ];

        $prioridadPolitica = [
            'rentabilidad' => ['tir_delta' => 0.8, 'roi_delta' => 0.8, 'payback_delta' => 0.0, 'flujo_mult' => 0.95, 'vpn_mult' => 0.0],
            'liquidez' => ['tir_delta' => -0.4, 'roi_delta' => -0.2, 'payback_delta' => -2.0, 'flujo_mult' => 1.3, 'vpn_mult' => 0.0],
            'equilibrio' => ['tir_delta' => 0.1, 'roi_delta' => 0.1, 'payback_delta' => -0.5, 'flujo_mult' => 1.05, 'vpn_mult' => 0.004],
            'seguridad' => ['tir_delta' => 0.5, 'roi_delta' => 0.3, 'payback_delta' => -1.2, 'flujo_mult' => 1.12, 'vpn_mult' => 0.01],
        ];

        $perfilSel = $perfilPolitica[$perfilRiesgoObjetivo];
        $objetivoSel = $objetivoPolitica[$objetivoInversion];
        $prioridadSel = $prioridadPolitica[$prioridadDecision];

        // Jerarquia para evitar doble ajuste:
        // 1) Si el analista define umbral manual en cap4 (>0), ese valor manda.
        // 2) Si no hay umbral manual, se usa politica estrategica (cap4).
        $tirManualCap4 = $umbralTirMin > 0.0;
        $roiManualCap4 = $umbralRoiMin > 0.0;
        $vpnManualCap4 = abs($umbralVpnMin) > 0.0000001;
        $paybackManualCap4 = $umbralPaybackMax > 0.0;

        $tirMinPolitica = $tasaObjetivo
            + (float)$perfilSel['tir_delta']
            + (float)$objetivoSel['tir_delta']
            + (float)$prioridadSel['tir_delta'];
        $tirMinPolitica = max(0.0, $tirMinPolitica);
        $tirMinEfectiva = $tirManualCap4
            ? max($tasaObjetivo, $umbralTirMin)
            : max($tasaObjetivo, $tirMinPolitica);

        $roiMinPolitica = (float)$perfilSel['roi_delta']
            + (float)$objetivoSel['roi_delta']
            + (float)$prioridadSel['roi_delta'];
        $roiMinPolitica = max(0.0, $roiMinPolitica);
        $roiMinEfectiva = $roiManualCap4
            ? max(0.0, $umbralRoiMin)
            : $roiMinPolitica;

        $vpnMultiplicador = max(
            -0.005,
            (float)$perfilSel['vpn_mult'] + (float)$objetivoSel['vpn_mult'] + (float)$prioridadSel['vpn_mult']
        );
        $vpnMinPolitica = $inversionInicial * $vpnMultiplicador;
        $vpnMinEfectivo = $vpnManualCap4 ? $umbralVpnMin : $vpnMinPolitica;

        $paybackPolitica = max(2.0, (float)$perfilSel['payback_base'] + (float)$prioridadSel['payback_delta']);
        $paybackMaxEfectivo = $paybackManualCap4
            ? max(2.0, $umbralPaybackMax)
            : $paybackPolitica;

        $flujoMinEfectivo = $inversionInicial * max(
            0.005,
            $flujoBajoPct
                * (float)$perfilSel['flujo_mult']
                * (float)$objetivoSel['flujo_mult']
                * (float)$prioridadSel['flujo_mult']
        );

        $ocupacionMinima = $ocupacionRiesgoAlto
            + (float)$perfilSel['ocup_extra']
            + ($prioridadDecision === 'seguridad' ? 4.0 : 0.0)
            + ($objetivoInversion === 'renta' ? 2.0 : 0.0);
        $ocupacionMinima = max(45.0, min(95.0, $ocupacionMinima));

        $tirRiesgoEfectiva = $tirRiesgoAlto + ($perfilRiesgoObjetivo === 'conservador' ? 0.6 : ($perfilRiesgoObjetivo === 'agresivo' ? -0.6 : 0.0));
        $tirRiesgoEfectiva = max(-50.0, $tirRiesgoEfectiva);

        $ratioSalida = $inversionInicial > 0 ? ($valorSalida / $inversionInicial) : 0.0;
        $salidaMinima = (float)$objetivoSel['salida_min'];

        $cumpleRentabilidad = $vpn >= $vpnMinEfectivo && $tirPct >= $tirMinEfectiva && $roiPct >= $roiMinEfectiva;
        $cumpleLiquidez = $flujoPromedio >= $flujoMinEfectivo && ($payback === null || $payback <= $paybackMaxEfectivo);

        $cumpleObjetivo = match ($objetivoInversion) {
            'renta' => $cumpleLiquidez,
            'valorizacion' => $ratioSalida >= $salidaMinima,
            'mixto' => ($flujoPromedio >= ($flujoMinEfectivo * 0.85)) && $ratioSalida >= $salidaMinima,
            'preservacion' => $vpn >= $vpnMinEfectivo && $ratioSalida >= $salidaMinima && ($payback === null || $payback <= ($paybackMaxEfectivo + 1.0)),
            default => $cumpleRentabilidad,
        };

        $labelsObjetivo = [
            'renta' => 'Renta',
            'valorizacion' => 'Valorizacion',
            'mixto' => 'Mixto',
            'preservacion' => 'Preservacion de capital',
        ];
        $labelsPerfil = [
            'conservador' => 'Conservador',
            'moderado' => 'Moderado',
            'agresivo' => 'Agresivo',
        ];
        $labelsPrioridad = [
            'rentabilidad' => 'Rentabilidad',
            'liquidez' => 'Liquidez',
            'equilibrio' => 'Equilibrio riesgo-retorno',
            'seguridad' => 'Seguridad juridica y operativa',
        ];

        $resumenAcademico = sprintf(
            ' Parametros estrategicos capitulo 4 aplicados: objetivo=%s, perfil=%s, prioridad=%s. Criterio riesgo=%s (se usa para sugerir umbrales visibles, sin ajuste oculto adicional). Umbrales efectivos: VPN >= %s [%s], TIR >= %s%% [%s], ROI >= %s%% [%s], flujo >= %s y payback <= %s anos [%s].',
            $labelsObjetivo[$objetivoInversion] ?? $objetivoInversion,
            $labelsPerfil[$perfilRiesgoObjetivo] ?? $perfilRiesgoObjetivo,
            $labelsPrioridad[$prioridadDecision] ?? $prioridadDecision,
            ucfirst($criterioRiesgo),
            formato_moneda($vpnMinEfectivo),
            $vpnManualCap4 ? 'manual cap4' : 'politica estrategica',
            number_format($tirMinEfectiva, 2, '.', ''),
            $tirManualCap4 ? 'manual cap4' : 'politica estrategica',
            number_format($roiMinEfectiva, 2, '.', ''),
            $roiManualCap4 ? 'manual cap4' : 'politica estrategica',
            formato_moneda($flujoMinEfectivo),
            number_format($paybackMaxEfectivo, 2, '.', ''),
            $paybackManualCap4 ? 'manual cap4' : 'politica estrategica'
        );

        $respuesta = static function (string $decision, string $motivo, string $resumen) : array {
            return [$decision, $motivo . $resumen];
        };

        if ($ocupacion < $ocupacionMinima || $tirPct <= $tirRiesgoEfectiva) {
            if ($vpn > $vpnMinEfectivo) {
                return $respuesta('FINANCIAR', 'Riesgo operativo alto por ocupacion/tir; conviene ajustar estructura antes de comprometer mas capital.', $resumenAcademico);
            }
            return $respuesta('DESCARTAR', 'Riesgo operativo alto y valor economico insuficiente para el marco de decision seleccionado.', $resumenAcademico);
        }

        if ($paybackManualCap4 && $payback !== null && $payback > $paybackMaxEfectivo) {
            if ($vpn > $vpnMinEfectivo) {
                return $respuesta('FINANCIAR', 'Payback supera el limite configurado por analista; se recomienda ajustar flujo o estructura financiera.', $resumenAcademico);
            }
            return $respuesta('DESCARTAR', 'Payback superior al limite y retorno economico insuficiente.', $resumenAcademico);
        }

        if (!$cumpleObjetivo) {
            if ($vpn < $vpnMinEfectivo) {
                return $respuesta('VENDER', 'El activo no cumple el objetivo estrategico seleccionado y ademas no supera el umbral de valor economico.', $resumenAcademico);
            }
            return $respuesta('FINANCIAR', 'El objetivo estrategico no se cumple plenamente; se sugiere ajustar variables antes de inversion directa.', $resumenAcademico);
        }

        if ($prioridadDecision === 'liquidez' && !$cumpleLiquidez) {
            if ($vpn >= $vpnMinEfectivo) {
                return $respuesta('FINANCIAR', 'La prioridad de liquidez exige recuperacion mas rapida; conviene estructurar financiacion o reprogramacion.', $resumenAcademico);
            }
            return $respuesta('DESCARTAR', 'Con prioridad de liquidez, el flujo no compensa el capital comprometido.', $resumenAcademico);
        }

        if ($cumpleRentabilidad && $cumpleLiquidez) {
            return $respuesta('INVERTIR', 'Cumple simultaneamente retorno, liquidez y coherencia con objetivo de inversion.', $resumenAcademico);
        }

        if ($ingresoBase > 0 && $capexBase > ($ingresoBase * $capexAltoPctIngreso) && $valorSalida >= $inversionInicial) {
            return $respuesta('DESARROLLAR', 'CAPEX alto pero con potencial de salida suficiente; conviene plan de desarrollo y seguimiento tecnico.', $resumenAcademico);
        }

        if ($vpn < $vpnMinEfectivo) {
            return $respuesta('VENDER', 'VPN por debajo del umbral efectivo; se recomienda rotacion del activo.', $resumenAcademico);
        }

        if ($flujoPromedio > 0 && $flujoPromedio < $flujoMinEfectivo) {
            return $respuesta('FINANCIAR', 'Flujo positivo pero insuficiente frente a la meta definida en capitulo 4.', $resumenAcademico);
        }

        if ($cumpleRentabilidad && $prioridadDecision === 'rentabilidad') {
            return $respuesta('INVERTIR', 'Prioridad de rentabilidad cumplida segun TIR, ROI y VPN efectivos.', $resumenAcademico);
        }

        return $respuesta('FINANCIAR', 'Escenario intermedio: se recomienda optimizar estructura operativa y volver a recalcular.', $resumenAcademico);
    }

    private function calcularPayback(float $inversionInicial, array $flujos): ?float
    {
        if ($inversionInicial <= 0) {
            return 0.0;
        }

        $acumulado = 0.0;
        foreach ($flujos as $indice => $flujo) {
            $anterior = $acumulado;
            $acumulado += (float)$flujo;

            if ($acumulado >= $inversionInicial) {
                $anio = $indice + 1;
                $faltante = $inversionInicial - $anterior;
                if ($flujo <= 0) {
                    return (float)$anio;
                }

                $fraccion = $faltante / $flujo;
                return (($anio - 1) + max(0.0, min(1.0, $fraccion)));
            }
        }

        return null;
    }

    private function calcularTir(array $cashflows): ?float
    {
        if (count($cashflows) < 2) {
            return null;
        }

        $min = -0.99;
        $max = 5.0;
        $npvMin = $this->calcularNpv($cashflows, $min);
        $npvMax = $this->calcularNpv($cashflows, $max);

        if ($npvMin === 0.0) {
            return $min;
        }
        if ($npvMax === 0.0) {
            return $max;
        }

        if ($npvMin * $npvMax > 0) {
            return null;
        }

        for ($i = 0; $i < 120; $i++) {
            $mid = ($min + $max) / 2;
            $npvMid = $this->calcularNpv($cashflows, $mid);

            if (abs($npvMid) < 0.0000001) {
                return $mid;
            }

            if ($npvMin * $npvMid < 0) {
                $max = $mid;
                $npvMax = $npvMid;
            } else {
                $min = $mid;
                $npvMin = $npvMid;
            }
        }

        return ($min + $max) / 2;
    }

    private function calcularNpv(array $cashflows, float $rate): float
    {
        $npv = 0.0;
        foreach ($cashflows as $periodo => $valor) {
            $npv += (float)$valor / pow(1 + $rate, (int)$periodo);
        }
        return $npv;
    }

    private function porcentajeADecimal(float $valorPct): float
    {
        return $valorPct / 100;
    }

    private function normalizarSerieProyeccionPorAnio(string $json, int $horizonte): array
    {
        $h = max(1, min(40, $horizonte));
        if ($h <= 1) {
            return [];
        }
        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            return [];
        }

        $serie = [];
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
            $serie[$anio] = max(-95.0, min(100.0, $valor));
        }

        ksort($serie);
        return $serie;
    }

    private function parsearReglas(string $reglasRaw): array
    {
        $reglasRaw = trim($reglasRaw);
        if ($reglasRaw === '') {
            return $this->parsearReglas((string)$this->configuracionPorDefecto()['reglas']);
        }

        $json = json_decode($reglasRaw, true);
        if (is_array($json)) {
            return $json;
        }

        $reglas = [];
        $lineas = preg_split('/\r\n|\r|\n/', $reglasRaw) ?: [];
        foreach ($lineas as $linea) {
            $linea = trim($linea);
            if ($linea === '' || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = array_map('trim', explode('=', $linea, 2));
            if ($clave === '') {
                continue;
            }
            $reglas[$clave] = is_numeric($valor) ? (float)$valor : $valor;
        }

        return $reglas;
    }

    private function normalizarConfiguracion(array $data): array
    {
        $reglas = $data['reglas'] ?? '';
        if (is_array($reglas)) {
            $reglas = json_encode($reglas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $reglasTexto = trim((string)$reglas);
        if ($reglasTexto === '') {
            $reglasTexto = (string)$this->configuracionPorDefecto()['reglas'];
        }

        return [
            'id' => 1,
            'tasa_descuento_base' => max(0.01, (float)numero_seguro($data['tasa_descuento_base'] ?? 12)),
            'tasa_objetivo' => max(0.01, (float)numero_seguro($data['tasa_objetivo'] ?? 18)),
            'inflacion' => max(0.0, (float)numero_seguro($data['inflacion'] ?? 5)),
            'crecimiento_ingresos' => (float)numero_seguro($data['crecimiento_ingresos'] ?? 3),
            'crecimiento_egresos' => (float)numero_seguro($data['crecimiento_egresos'] ?? 4),
            'reglas' => $reglasTexto,
            'catalogo_tipos_activo' => $this->normalizarTextoConfig($data['catalogo_tipos_activo'] ?? null, (string)$this->configuracionPorDefecto()['catalogo_tipos_activo']),
            'catalogo_categorias' => $this->normalizarTextoConfig($data['catalogo_categorias'] ?? null, (string)$this->configuracionPorDefecto()['catalogo_categorias']),
            'catalogo_usos' => $this->normalizarTextoConfig($data['catalogo_usos'] ?? null, (string)$this->configuracionPorDefecto()['catalogo_usos']),
            'catalogo_ciudades' => $this->normalizarTextoConfig($data['catalogo_ciudades'] ?? null, (string)$this->configuracionPorDefecto()['catalogo_ciudades']),
            'catalogo_frecuencias' => $this->normalizarTextoConfig($data['catalogo_frecuencias'] ?? null, (string)$this->configuracionPorDefecto()['catalogo_frecuencias']),
            'capitulo_1_vision' => $this->normalizarTextoConfig($data['capitulo_1_vision'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_1_vision']),
            'capitulo_2_modelo_datos' => $this->normalizarTextoConfig($data['capitulo_2_modelo_datos'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_2_modelo_datos']),
            'capitulo_3_logica_financiera' => $this->normalizarTextoConfig($data['capitulo_3_logica_financiera'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_3_logica_financiera']),
            'capitulo_4_motor_decision' => $this->normalizarTextoConfig($data['capitulo_4_motor_decision'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_4_motor_decision']),
            'capitulo_5_endpoints' => $this->normalizarTextoConfig($data['capitulo_5_endpoints'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_5_endpoints']),
            'capitulo_6_configuracion_avanzada' => $this->normalizarTextoConfig($data['capitulo_6_configuracion_avanzada'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_6_configuracion_avanzada']),
            'capitulo_7_instrucciones_ia' => $this->normalizarTextoConfig($data['capitulo_7_instrucciones_ia'] ?? null, (string)$this->configuracionPorDefecto()['capitulo_7_instrucciones_ia']),
        ];
    }

    private function obtenerConfiguracionDesdeModuloGlobal(): ?array
    {
        $cfg = $this->configModel->obtenerTodo();
        $clavesRelevantes = [
            'patrimonial_tasa_descuento_base',
            'patrimonial_tasa_objetivo',
            'patrimonial_inflacion',
            'patrimonial_crecimiento_ingresos',
            'patrimonial_crecimiento_egresos',
            'patrimonial_catalogo_tipos_activo',
            'patrimonial_capitulo_1_vision',
        ];

        $hayGlobal = false;
        foreach ($clavesRelevantes as $clave) {
            if (isset($cfg[$clave]) && trim((string)$cfg[$clave]) !== '') {
                $hayGlobal = true;
                break;
            }
        }

        if (!$hayGlobal) {
            return null;
        }

        $defecto = $this->configuracionPorDefecto();
        $reglasDefecto = $this->parsearReglas((string)$defecto['reglas']);

        $reglas = [
            'flujo_bajo_pct' => (float)numero_seguro($cfg['patrimonial_regla_flujo_bajo_pct'] ?? $reglasDefecto['flujo_bajo_pct'] ?? 0.03, 0.03),
            'capex_alto_pct_ingreso' => (float)numero_seguro($cfg['patrimonial_regla_capex_alto_pct_ingreso'] ?? $reglasDefecto['capex_alto_pct_ingreso'] ?? 0.25, 0.25),
            'ocupacion_riesgo_alto_pct' => max(0.0, min(100.0, (float)numero_seguro($cfg['patrimonial_regla_ocupacion_riesgo_alto_pct'] ?? $reglasDefecto['ocupacion_riesgo_alto_pct'] ?? 60, 60))),
            'tir_riesgo_alto_pct' => (float)numero_seguro($cfg['patrimonial_regla_tir_riesgo_alto_pct'] ?? $reglasDefecto['tir_riesgo_alto_pct'] ?? 0, 0),
        ];

        return [
            'id' => 1,
            'tasa_descuento_base' => max(0.01, (float)numero_seguro($cfg['patrimonial_tasa_descuento_base'] ?? $defecto['tasa_descuento_base'], (float)$defecto['tasa_descuento_base'])),
            'tasa_objetivo' => max(0.01, (float)numero_seguro($cfg['patrimonial_tasa_objetivo'] ?? $defecto['tasa_objetivo'], (float)$defecto['tasa_objetivo'])),
            'inflacion' => max(0.0, (float)numero_seguro($cfg['patrimonial_inflacion'] ?? $defecto['inflacion'], (float)$defecto['inflacion'])),
            'crecimiento_ingresos' => (float)numero_seguro($cfg['patrimonial_crecimiento_ingresos'] ?? $defecto['crecimiento_ingresos'], (float)$defecto['crecimiento_ingresos']),
            'crecimiento_egresos' => (float)numero_seguro($cfg['patrimonial_crecimiento_egresos'] ?? $defecto['crecimiento_egresos'], (float)$defecto['crecimiento_egresos']),
            'reglas' => (string)json_encode($reglas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'catalogo_tipos_activo' => $this->normalizarTextoConfig($cfg['patrimonial_catalogo_tipos_activo'] ?? null, (string)$defecto['catalogo_tipos_activo']),
            'catalogo_categorias' => $this->normalizarTextoConfig($cfg['patrimonial_catalogo_categorias'] ?? null, (string)$defecto['catalogo_categorias']),
            'catalogo_usos' => $this->normalizarTextoConfig($cfg['patrimonial_catalogo_usos'] ?? null, (string)$defecto['catalogo_usos']),
            'catalogo_ciudades' => $this->normalizarTextoConfig($cfg['patrimonial_catalogo_ciudades'] ?? null, (string)$defecto['catalogo_ciudades']),
            'catalogo_frecuencias' => $this->normalizarTextoConfig($cfg['patrimonial_catalogo_frecuencias'] ?? null, (string)$defecto['catalogo_frecuencias']),
            'capitulo_1_vision' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_1_vision'] ?? null, (string)$defecto['capitulo_1_vision']),
            'capitulo_2_modelo_datos' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_2_modelo_datos'] ?? null, (string)$defecto['capitulo_2_modelo_datos']),
            'capitulo_3_logica_financiera' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_3_logica_financiera'] ?? null, (string)$defecto['capitulo_3_logica_financiera']),
            'capitulo_4_motor_decision' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_4_motor_decision'] ?? null, (string)$defecto['capitulo_4_motor_decision']),
            'capitulo_5_endpoints' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_5_endpoints'] ?? null, (string)$defecto['capitulo_5_endpoints']),
            'capitulo_6_configuracion_avanzada' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_6_configuracion_avanzada'] ?? null, (string)$defecto['capitulo_6_configuracion_avanzada']),
            'capitulo_7_instrucciones_ia' => $this->normalizarTextoConfig($cfg['patrimonial_capitulo_7_instrucciones_ia'] ?? null, (string)$defecto['capitulo_7_instrucciones_ia']),
        ];
    }

    private function sincronizarConfiguracionGlobal(array $cfg): void
    {
        $reglas = $this->parsearReglas((string)($cfg['reglas'] ?? ''));
        $payload = [
            'patrimonial_tasa_descuento_base' => (string)$cfg['tasa_descuento_base'],
            'patrimonial_tasa_objetivo' => (string)$cfg['tasa_objetivo'],
            'patrimonial_inflacion' => (string)$cfg['inflacion'],
            'patrimonial_crecimiento_ingresos' => (string)$cfg['crecimiento_ingresos'],
            'patrimonial_crecimiento_egresos' => (string)$cfg['crecimiento_egresos'],
            'patrimonial_regla_flujo_bajo_pct' => (string)($reglas['flujo_bajo_pct'] ?? 0.03),
            'patrimonial_regla_capex_alto_pct_ingreso' => (string)($reglas['capex_alto_pct_ingreso'] ?? 0.25),
            'patrimonial_regla_ocupacion_riesgo_alto_pct' => (string)($reglas['ocupacion_riesgo_alto_pct'] ?? 60),
            'patrimonial_regla_tir_riesgo_alto_pct' => (string)($reglas['tir_riesgo_alto_pct'] ?? 0),
            'patrimonial_catalogo_tipos_activo' => (string)($cfg['catalogo_tipos_activo'] ?? ''),
            'patrimonial_catalogo_categorias' => (string)($cfg['catalogo_categorias'] ?? ''),
            'patrimonial_catalogo_usos' => (string)($cfg['catalogo_usos'] ?? ''),
            'patrimonial_catalogo_ciudades' => (string)($cfg['catalogo_ciudades'] ?? ''),
            'patrimonial_catalogo_frecuencias' => (string)($cfg['catalogo_frecuencias'] ?? ''),
            'patrimonial_capitulo_1_vision' => (string)($cfg['capitulo_1_vision'] ?? ''),
            'patrimonial_capitulo_2_modelo_datos' => (string)($cfg['capitulo_2_modelo_datos'] ?? ''),
            'patrimonial_capitulo_3_logica_financiera' => (string)($cfg['capitulo_3_logica_financiera'] ?? ''),
            'patrimonial_capitulo_4_motor_decision' => (string)($cfg['capitulo_4_motor_decision'] ?? ''),
            'patrimonial_capitulo_5_endpoints' => (string)($cfg['capitulo_5_endpoints'] ?? ''),
            'patrimonial_capitulo_6_configuracion_avanzada' => (string)($cfg['capitulo_6_configuracion_avanzada'] ?? ''),
            'patrimonial_capitulo_7_instrucciones_ia' => (string)($cfg['capitulo_7_instrucciones_ia'] ?? ''),
        ];

        $descripciones = [
            'patrimonial_tasa_descuento_base' => 'Gestion Patrimonial: tasa descuento base (%)',
            'patrimonial_tasa_objetivo' => 'Gestion Patrimonial: tasa objetivo (%)',
            'patrimonial_inflacion' => 'Gestion Patrimonial: inflacion (%)',
            'patrimonial_crecimiento_ingresos' => 'Gestion Patrimonial: crecimiento ingresos (%)',
            'patrimonial_crecimiento_egresos' => 'Gestion Patrimonial: crecimiento egresos (%)',
            'patrimonial_regla_flujo_bajo_pct' => 'Gestion Patrimonial: regla flujo bajo',
            'patrimonial_regla_capex_alto_pct_ingreso' => 'Gestion Patrimonial: regla CAPEX alto',
            'patrimonial_regla_ocupacion_riesgo_alto_pct' => 'Gestion Patrimonial: umbral ocupacion de riesgo alto (%)',
            'patrimonial_regla_tir_riesgo_alto_pct' => 'Gestion Patrimonial: umbral TIR de riesgo alto (%)',
            'patrimonial_catalogo_tipos_activo' => 'Gestion Patrimonial: catalogo de tipos de activo',
            'patrimonial_catalogo_categorias' => 'Gestion Patrimonial: catalogo de categorias',
            'patrimonial_catalogo_usos' => 'Gestion Patrimonial: catalogo de usos',
            'patrimonial_catalogo_ciudades' => 'Gestion Patrimonial: catalogo de ciudades',
            'patrimonial_catalogo_frecuencias' => 'Gestion Patrimonial: catalogo de frecuencias',
            'patrimonial_capitulo_1_vision' => 'Gestion Patrimonial: academia capitulo 1 vision',
            'patrimonial_capitulo_2_modelo_datos' => 'Gestion Patrimonial: academia capitulo 2 modelo de datos',
            'patrimonial_capitulo_3_logica_financiera' => 'Gestion Patrimonial: academia capitulo 3 logica financiera',
            'patrimonial_capitulo_4_motor_decision' => 'Gestion Patrimonial: academia capitulo 4 motor de decision',
            'patrimonial_capitulo_5_endpoints' => 'Gestion Patrimonial: academia capitulo 5 gobierno financiero',
            'patrimonial_capitulo_6_configuracion_avanzada' => 'Gestion Patrimonial: academia capitulo 6 configuracion avanzada',
            'patrimonial_capitulo_7_instrucciones_ia' => 'Gestion Patrimonial: academia capitulo 7 instrucciones para IA',
        ];

        $this->configModel->guardarMultiples($payload, $descripciones);
    }

    private function configuracionPorDefecto(): array
    {
        $reglas = [
            'flujo_bajo_pct' => 0.03,
            'capex_alto_pct_ingreso' => 0.25,
            'ocupacion_riesgo_alto_pct' => 60,
            'tir_riesgo_alto_pct' => 0,
        ];

        return [
            'id' => 1,
            'tasa_descuento_base' => 12.0,
            'tasa_objetivo' => 18.0,
            'inflacion' => 5.0,
            'crecimiento_ingresos' => 3.0,
            'crecimiento_egresos' => 4.0,
            'reglas' => (string)json_encode($reglas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'catalogo_tipos_activo' => "Apartaestudio\nApartamento\nBodega\nCasa\nCasa lote\nConsultorio\nEdificio\nFinca\nHotel\nLocal\nLote\nOficina\nProyecto",
            'catalogo_categorias' => "Residencial\nComercial\nIndustrial\nMixto",
            'catalogo_usos' => "Renta\nValorizacion\nMixto\nDesarrollo",
            'catalogo_ciudades' => "Bogota\nMedellin\nCali\nBarranquilla\nCartagena\nBucaramanga",
            'catalogo_frecuencias' => "mensual\ntrimestral\nsemestral\nanual",
            'capitulo_1_vision' => "Este modulo es el nucleo analitico de INVERSKC. Permite evaluar activos, modelar escenarios, calcular TIR, VPN y flujo de caja para soportar decisiones ejecutivas. Debe ser completamente parametrizable y escalable.",
            'capitulo_2_modelo_datos' => "Tablas base: patrimonial_evaluaciones, patrimonial_ingresos, patrimonial_egresos, patrimonial_resultados y patrimonial_configuracion. Relacion principal: evaluacion_id.",
            'capitulo_3_logica_financiera' => "Flujo anual = ingresos - egresos. VPN = suma de flujos descontados - inversion inicial. TIR = tasa donde VPN = 0. Payback = tiempo de recuperacion. ROI = utilidad/inversion.",
            'capitulo_4_motor_decision' => "Reglas: VPN>0 y TIR>objetivo => INVERTIR. VPN<0 => VENDER. Flujo bajo positivo => FINANCIAR. CAPEX alto con potencial => DESARROLLAR. Riesgo alto => DESCARTAR.",
            'capitulo_5_endpoints' => "Gobierno financiero: define fuente de datos, metodo de valuacion, responsable del analisis y periodicidad de revision para trazabilidad operativa.",
            'capitulo_6_configuracion_avanzada' => "Parametros configurables: tasas, inflacion, crecimientos, reglas de decision, catalogos desplegables y textos academicos.",
            'capitulo_7_instrucciones_ia' => "No omitir bloques funcionales. Mantener MVC. No fijar logica en frontend. Validar datos y reutilizar funciones.",
        ];
    }

    private function normalizarTextoConfig(mixed $valor, string $default): string
    {
        $texto = trim((string)$valor);
        return $texto !== '' ? $texto : $default;
    }

    private function asegurarTablas(): void
    {
        if ($this->tablasVerificadas) {
            return;
        }
        $this->tablasVerificadas = true;

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_evaluaciones (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            objetivo_inversion VARCHAR(60) NOT NULL DEFAULT "renta",
            perfil_riesgo_objetivo VARCHAR(60) NOT NULL DEFAULT "moderado",
            prioridad_decision VARCHAR(80) NOT NULL DEFAULT "rentabilidad",
            cliente_contexto_id INT UNSIGNED NOT NULL DEFAULT 0,
            cliente_contexto_nombre VARCHAR(180) NULL,
            cliente_contexto_identificacion VARCHAR(60) NULL,
            inmueble_contexto_id INT UNSIGNED NOT NULL DEFAULT 0,
            inmueble_contexto_nombre VARCHAR(200) NULL,
            nombre_activo VARCHAR(180) NOT NULL,
            tipo_activo VARCHAR(100) NOT NULL,
            categoria VARCHAR(100) NULL,
            uso VARCHAR(120) NULL,
            ciudad VARCHAR(120) NULL,
            valor_comercial DECIMAL(18,2) NOT NULL DEFAULT 0,
            valor_catastral DECIMAL(18,2) NOT NULL DEFAULT 0,
            valor_salida DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_modo_costos VARCHAR(20) NOT NULL DEFAULT "estimado_api",
            inversion_valor_compra DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_tasa_notaria_pct DECIMAL(10,4) NOT NULL DEFAULT 0.3000,
            inversion_tasa_registro_pct DECIMAL(10,4) NOT NULL DEFAULT 1.6700,
            inversion_tasa_impuestos_pct DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
            inversion_tasa_comision_pct DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            inversion_costo_notaria DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costo_registro DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costo_impuestos DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costo_comision DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costo_estudio_titulos DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costo_adecuaciones DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costo_otros DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_costos_incurridos_total DECIMAL(18,2) NOT NULL DEFAULT 0,
            inversion_inicial_total DECIMAL(18,2) NOT NULL DEFAULT 0,
            horizonte INT NOT NULL DEFAULT 10,
            pertenece_ph VARCHAR(10) NOT NULL DEFAULT "no",
            area_terreno_m2 DECIMAL(12,2) NOT NULL DEFAULT 0,
            area_construida_m2 DECIMAL(12,2) NOT NULL DEFAULT 0,
            area_privada_m2 DECIMAL(12,2) NOT NULL DEFAULT 0,
            area_m2 DECIMAL(12,2) NOT NULL DEFAULT 0,
            vacancia_pct DECIMAL(10,4) NOT NULL DEFAULT 0,
            antiguedad_anios INT NOT NULL DEFAULT 0,
            fecha_avaluo DATE NULL,
            fuente_valor_comercial VARCHAR(160) NULL,
            estado_ocupacional VARCHAR(80) NULL,
            observaciones_activo TEXT NULL,
            tasa_descuento DECIMAL(10,4) NOT NULL DEFAULT 12.0000,
            tasa_objetivo DECIMAL(10,4) NOT NULL DEFAULT 18.0000,
            fecha_analisis DATE NOT NULL,
            criterio_riesgo VARCHAR(30) NOT NULL DEFAULT "moderado",
            umbral_vpn_min DECIMAL(18,2) NOT NULL DEFAULT 0,
            umbral_tir_min DECIMAL(12,4) NOT NULL DEFAULT 0,
            umbral_roi_min DECIMAL(12,4) NOT NULL DEFAULT 0,
            umbral_payback_max DECIMAL(12,4) NULL,
            fuente_datos VARCHAR(160) NULL,
            metodo_valuacion VARCHAR(160) NULL,
            responsable_analisis VARCHAR(160) NULL,
            periodicidad_revision VARCHAR(40) NULL,
            observacion_integracion TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB');

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_ingresos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            evaluacion_id INT UNSIGNED NOT NULL,
            canon DECIMAL(18,2) NOT NULL DEFAULT 0,
            ocupacion DECIMAL(10,4) NOT NULL DEFAULT 100.0000,
            otros_ingresos DECIMAL(18,2) NOT NULL DEFAULT 0,
            crecimiento DECIMAL(10,4) NOT NULL DEFAULT 3.0000,
            frecuencia VARCHAR(40) NOT NULL DEFAULT "mensual",
            ipc_proyectado_pct DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            puntos_adicionales_ingresos_pct DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            tendencia_ingresos_pp_anual DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            incremento_contrato_anio1_pct DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            ipc_modo VARCHAR(20) NOT NULL DEFAULT "automatico",
            ipc_metodo VARCHAR(30) NOT NULL DEFAULT "mejor_error",
            ipc_ajuste_anual_pp DECIMAL(10,4) NOT NULL DEFAULT 0.0000,
            ipc_historial_json LONGTEXT NULL,
            ipc_proyeccion_json LONGTEXT NULL,
            CONSTRAINT fk_patrimonial_ingresos_eval
                FOREIGN KEY (evaluacion_id) REFERENCES patrimonial_evaluaciones(id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB');

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_egresos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            evaluacion_id INT UNSIGNED NOT NULL,
            administracion DECIMAL(18,2) NOT NULL DEFAULT 0,
            predial DECIMAL(18,2) NOT NULL DEFAULT 0,
            seguros DECIMAL(18,2) NOT NULL DEFAULT 0,
            mantenimiento DECIMAL(18,2) NOT NULL DEFAULT 0,
            capex DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros DECIMAL(18,2) NOT NULL DEFAULT 0,
            crecimiento DECIMAL(10,4) NOT NULL DEFAULT 4.0000,
            modo_proyeccion VARCHAR(30) NOT NULL DEFAULT "porcentaje_constante",
            proyeccion_json LONGTEXT NULL,
            CONSTRAINT fk_patrimonial_egresos_eval
                FOREIGN KEY (evaluacion_id) REFERENCES patrimonial_evaluaciones(id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB');

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_resultados (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            evaluacion_id INT UNSIGNED NOT NULL,
            flujo DECIMAL(18,2) NOT NULL DEFAULT 0,
            vpn DECIMAL(18,2) NOT NULL DEFAULT 0,
            tir DECIMAL(12,6) NOT NULL DEFAULT 0,
            roi DECIMAL(12,6) NOT NULL DEFAULT 0,
            payback DECIMAL(12,6) NULL,
            recomendacion VARCHAR(60) NOT NULL DEFAULT "FINANCIAR",
            explicacion TEXT NULL,
            CONSTRAINT uk_patrimonial_resultado_eval UNIQUE (evaluacion_id),
            CONSTRAINT fk_patrimonial_resultados_eval
                FOREIGN KEY (evaluacion_id) REFERENCES patrimonial_evaluaciones(id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB');

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_configuracion (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tasa_descuento_base DECIMAL(10,4) NOT NULL DEFAULT 12.0000,
            tasa_objetivo DECIMAL(10,4) NOT NULL DEFAULT 18.0000,
            inflacion DECIMAL(10,4) NOT NULL DEFAULT 5.0000,
            crecimiento_ingresos DECIMAL(10,4) NOT NULL DEFAULT 3.0000,
            crecimiento_egresos DECIMAL(10,4) NOT NULL DEFAULT 4.0000,
            reglas TEXT NULL,
            catalogo_tipos_activo TEXT NULL,
            catalogo_categorias TEXT NULL,
            catalogo_usos TEXT NULL,
            catalogo_ciudades TEXT NULL,
            catalogo_frecuencias TEXT NULL,
            capitulo_1_vision TEXT NULL,
            capitulo_2_modelo_datos TEXT NULL,
            capitulo_3_logica_financiera TEXT NULL,
            capitulo_4_motor_decision TEXT NULL,
            capitulo_5_endpoints TEXT NULL,
            capitulo_6_configuracion_avanzada TEXT NULL,
            capitulo_7_instrucciones_ia TEXT NULL
        ) ENGINE=InnoDB');

        $this->asegurarColumnasEvaluaciones();
        $this->asegurarColumnasIngresos();
        $this->asegurarColumnasEgresos();
        $this->asegurarColumnasConfiguracion();
    }

    private function asegurarColumnasEvaluaciones(): void
    {
        $columnas = [
            'objetivo_inversion' => 'VARCHAR(60) NOT NULL DEFAULT "renta"',
            'perfil_riesgo_objetivo' => 'VARCHAR(60) NOT NULL DEFAULT "moderado"',
            'prioridad_decision' => 'VARCHAR(80) NOT NULL DEFAULT "rentabilidad"',
            'cliente_contexto_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'cliente_contexto_nombre' => 'VARCHAR(180) NULL',
            'cliente_contexto_identificacion' => 'VARCHAR(60) NULL',
            'inmueble_contexto_id' => 'INT UNSIGNED NOT NULL DEFAULT 0',
            'inmueble_contexto_nombre' => 'VARCHAR(200) NULL',
            'valor_catastral' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_modo_costos' => 'VARCHAR(20) NOT NULL DEFAULT "estimado_api"',
            'inversion_valor_compra' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_tasa_notaria_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.3000',
            'inversion_tasa_registro_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 1.6700',
            'inversion_tasa_impuestos_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 1.0000',
            'inversion_tasa_comision_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.0000',
            'inversion_costo_notaria' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costo_registro' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costo_impuestos' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costo_comision' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costo_estudio_titulos' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costo_adecuaciones' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costo_otros' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_costos_incurridos_total' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'inversion_inicial_total' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'pertenece_ph' => 'VARCHAR(10) NOT NULL DEFAULT "no"',
            'area_terreno_m2' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'area_construida_m2' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'area_privada_m2' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'area_m2' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
            'vacancia_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 0',
            'antiguedad_anios' => 'INT NOT NULL DEFAULT 0',
            'fecha_avaluo' => 'DATE NULL',
            'fuente_valor_comercial' => 'VARCHAR(160) NULL',
            'estado_ocupacional' => 'VARCHAR(80) NULL',
            'observaciones_activo' => 'TEXT NULL',
            'criterio_riesgo' => 'VARCHAR(30) NOT NULL DEFAULT "moderado"',
            'umbral_vpn_min' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'umbral_tir_min' => 'DECIMAL(12,4) NOT NULL DEFAULT 0',
            'umbral_roi_min' => 'DECIMAL(12,4) NOT NULL DEFAULT 0',
            'umbral_payback_max' => 'DECIMAL(12,4) NULL',
            'fuente_datos' => 'VARCHAR(160) NULL',
            'metodo_valuacion' => 'VARCHAR(160) NULL',
            'responsable_analisis' => 'VARCHAR(160) NULL',
            'periodicidad_revision' => 'VARCHAR(40) NULL',
            'observacion_integracion' => 'TEXT NULL',
        ];

        foreach ($columnas as $nombre => $definicion) {
            if ($this->columnaExiste('patrimonial_evaluaciones', $nombre)) {
                continue;
            }
            $this->db->exec('ALTER TABLE patrimonial_evaluaciones ADD COLUMN ' . $nombre . ' ' . $definicion);
        }
    }

    private function asegurarColumnasConfiguracion(): void
    {
        $columnas = [
            'catalogo_tipos_activo' => 'TEXT NULL',
            'catalogo_categorias' => 'TEXT NULL',
            'catalogo_usos' => 'TEXT NULL',
            'catalogo_ciudades' => 'TEXT NULL',
            'catalogo_frecuencias' => 'TEXT NULL',
            'capitulo_1_vision' => 'TEXT NULL',
            'capitulo_2_modelo_datos' => 'TEXT NULL',
            'capitulo_3_logica_financiera' => 'TEXT NULL',
            'capitulo_4_motor_decision' => 'TEXT NULL',
            'capitulo_5_endpoints' => 'TEXT NULL',
            'capitulo_6_configuracion_avanzada' => 'TEXT NULL',
            'capitulo_7_instrucciones_ia' => 'TEXT NULL',
        ];

        foreach ($columnas as $nombre => $definicion) {
            if ($this->columnaExiste('patrimonial_configuracion', $nombre)) {
                continue;
            }
            $this->db->exec('ALTER TABLE patrimonial_configuracion ADD COLUMN ' . $nombre . ' ' . $definicion);
        }
    }

    private function asegurarColumnasIngresos(): void
    {
        $columnas = [
            'ipc_proyectado_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.0000',
            'puntos_adicionales_ingresos_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.0000',
            'tendencia_ingresos_pp_anual' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.0000',
            'incremento_contrato_anio1_pct' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.0000',
            'ipc_modo' => 'VARCHAR(20) NOT NULL DEFAULT "automatico"',
            'ipc_metodo' => 'VARCHAR(30) NOT NULL DEFAULT "mejor_error"',
            'ipc_ajuste_anual_pp' => 'DECIMAL(10,4) NOT NULL DEFAULT 0.0000',
            'ipc_historial_json' => 'LONGTEXT NULL',
            'ipc_proyeccion_json' => 'LONGTEXT NULL',
        ];

        foreach ($columnas as $nombre => $definicion) {
            if ($this->columnaExiste('patrimonial_ingresos', $nombre)) {
                continue;
            }
            $this->db->exec('ALTER TABLE patrimonial_ingresos ADD COLUMN ' . $nombre . ' ' . $definicion);
        }
    }

    private function asegurarColumnasEgresos(): void
    {
        $columnas = [
            'modo_proyeccion' => 'VARCHAR(30) NOT NULL DEFAULT "porcentaje_constante"',
            'proyeccion_json' => 'LONGTEXT NULL',
        ];

        foreach ($columnas as $nombre => $definicion) {
            if ($this->columnaExiste('patrimonial_egresos', $nombre)) {
                continue;
            }
            $this->db->exec('ALTER TABLE patrimonial_egresos ADD COLUMN ' . $nombre . ' ' . $definicion);
        }
    }

    private function columnaExiste(string $tabla, string $columna): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS total
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = :tabla
                AND COLUMN_NAME = :columna');
        $stmt->execute([
            'tabla' => $tabla,
            'columna' => $columna,
        ]);

        return ((int)($stmt->fetch()['total'] ?? 0)) > 0;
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

    // ==================== VARIABLES DE MERCADO ====================

    /**
     * Obtiene variables de mercado de un inmueble (precio m², canon, validaciones)
     */
    public function obtenerVariablesMercado(int $inmuebleId): ?array
    {
        if ($inmuebleId <= 0) {
            return null;
        }

        try {
            $sql = 'SELECT * FROM patrimonial_variables_mercado WHERE inmueble_id = :id LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $inmuebleId]);
            $fila = $stmt->fetch();

            if (!$fila) {
                return null;
            }

            return $this->normalizarVariablesMercado($fila);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Guarda o actualiza variables de mercado de un inmueble
     */
    public function guardarVariablesMercado(int $inmuebleId, array $data): bool
    {
        if ($inmuebleId <= 0) {
            return false;
        }

        try {
            $normalizado = [
                'inmueble_id' => $inmuebleId,
                'precio_venta_m2_zona' => (float)($data['precio_venta_m2_zona'] ?? 0),
                'precio_venta_m2_minimo' => (float)($data['precio_venta_m2_minimo'] ?? 0),
                'precio_venta_m2_maximo' => (float)($data['precio_venta_m2_maximo'] ?? 0),
                'precio_venta_m2_fuente' => trim((string)($data['precio_venta_m2_fuente'] ?? '')),
                'precio_venta_m2_fecha' => trim((string)($data['precio_venta_m2_fecha'] ?? '')),
                'precio_venta_confiabilidad_pct' => (float)($data['precio_venta_confiabilidad_pct'] ?? 0),
                'precio_venta_comparables' => (int)($data['precio_venta_comparables'] ?? 0),
                'precio_venta_tendencia' => trim((string)($data['precio_venta_tendencia'] ?? '')),
                'canon_m2_mes_zona' => (float)($data['canon_m2_mes_zona'] ?? 0),
                'canon_m2_mes_minimo' => (float)($data['canon_m2_mes_minimo'] ?? 0),
                'canon_m2_mes_maximo' => (float)($data['canon_m2_mes_maximo'] ?? 0),
                'canon_m2_mes_fuente' => trim((string)($data['canon_m2_mes_fuente'] ?? '')),
                'canon_m2_mes_fecha' => trim((string)($data['canon_m2_mes_fecha'] ?? '')),
                'canon_confiabilidad_pct' => (float)($data['canon_confiabilidad_pct'] ?? 0),
                'canon_comparables' => (int)($data['canon_comparables'] ?? 0),
                'canon_tendencia' => trim((string)($data['canon_tendencia'] ?? '')),
                'tiempo_promedio_mercado_dias' => (int)($data['tiempo_promedio_mercado_dias'] ?? 0),
                'rotacion_anual_pct' => (float)($data['rotacion_anual_pct'] ?? 0),
                'infraestructura_puntaje' => (int)($data['infraestructura_puntaje'] ?? 0),
                'valorization_proyectada_5a_pct' => (float)($data['valorization_proyectada_5a_pct'] ?? 0),
                'estrato' => (int)($data['estrato'] ?? 0),
                'segmento' => trim((string)($data['segmento'] ?? '')),
                'validado' => (int)($data['validado'] ?? 0),
                'observaciones_validacion' => trim((string)($data['observaciones_validacion'] ?? '')),
                'sincronizado_desde' => trim((string)($data['sincronizado_desde'] ?? '')),
            ];

            $sql = 'INSERT INTO patrimonial_variables_mercado
                    (inmueble_id, precio_venta_m2_zona, precio_venta_m2_minimo, precio_venta_m2_maximo,
                     precio_venta_m2_fuente, precio_venta_m2_fecha, precio_venta_confiabilidad_pct,
                     precio_venta_comparables, precio_venta_tendencia,
                     canon_m2_mes_zona, canon_m2_mes_minimo, canon_m2_mes_maximo,
                     canon_m2_mes_fuente, canon_m2_mes_fecha, canon_confiabilidad_pct, canon_comparables,
                     canon_tendencia, tiempo_promedio_mercado_dias, rotacion_anual_pct,
                     infraestructura_puntaje, valorization_proyectada_5a_pct, estrato, segmento,
                     validado, observaciones_validacion, sincronizado_desde, last_sync_at)
                    VALUES (:inm_id, :precio_m2_zona, :precio_m2_min, :precio_m2_max,
                            :precio_fuente, :precio_fecha, :precio_conf, :precio_comp, :precio_tend,
                            :canon_m2_zona, :canon_m2_min, :canon_m2_max,
                            :canon_fuente, :canon_fecha, :canon_conf, :canon_comp,
                            :canon_tend, :tiempo_dias, :rotacion,
                            :infra_punt, :valo_5a, :estrato, :segmento,
                            :validado, :obs_val, :sincro, NOW())
                    ON DUPLICATE KEY UPDATE
                        precio_venta_m2_zona = VALUES(precio_venta_m2_zona),
                        precio_venta_m2_minimo = VALUES(precio_venta_m2_minimo),
                        precio_venta_m2_maximo = VALUES(precio_venta_m2_maximo),
                        precio_venta_m2_fuente = VALUES(precio_venta_m2_fuente),
                        precio_venta_m2_fecha = VALUES(precio_venta_m2_fecha),
                        precio_venta_confiabilidad_pct = VALUES(precio_venta_confiabilidad_pct),
                        precio_venta_comparables = VALUES(precio_venta_comparables),
                        precio_venta_tendencia = VALUES(precio_venta_tendencia),
                        canon_m2_mes_zona = VALUES(canon_m2_mes_zona),
                        canon_m2_mes_minimo = VALUES(canon_m2_mes_minimo),
                        canon_m2_mes_maximo = VALUES(canon_m2_mes_maximo),
                        canon_m2_mes_fuente = VALUES(canon_m2_mes_fuente),
                        canon_m2_mes_fecha = VALUES(canon_m2_mes_fecha),
                        canon_confiabilidad_pct = VALUES(canon_confiabilidad_pct),
                        canon_comparables = VALUES(canon_comparables),
                        canon_tendencia = VALUES(canon_tendencia),
                        tiempo_promedio_mercado_dias = VALUES(tiempo_promedio_mercado_dias),
                        rotacion_anual_pct = VALUES(rotacion_anual_pct),
                        infraestructura_puntaje = VALUES(infraestructura_puntaje),
                        valorization_proyectada_5a_pct = VALUES(valorization_proyectada_5a_pct),
                        estrato = VALUES(estrato),
                        segmento = VALUES(segmento),
                        validado = VALUES(validado),
                        observaciones_validacion = VALUES(observaciones_validacion),
                        sincronizado_desde = VALUES(sincronizado_desde),
                        last_sync_at = NOW(),
                        updated_at = NOW()';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'inm_id' => $inmuebleId,
                'precio_m2_zona' => $normalizado['precio_venta_m2_zona'],
                'precio_m2_min' => $normalizado['precio_venta_m2_minimo'],
                'precio_m2_max' => $normalizado['precio_venta_m2_maximo'],
                'precio_fuente' => $normalizado['precio_venta_m2_fuente'],
                'precio_fecha' => $normalizado['precio_venta_m2_fecha'],
                'precio_conf' => $normalizado['precio_venta_confiabilidad_pct'],
                'precio_comp' => $normalizado['precio_venta_comparables'],
                'precio_tend' => $normalizado['precio_venta_tendencia'],
                'canon_m2_zona' => $normalizado['canon_m2_mes_zona'],
                'canon_m2_min' => $normalizado['canon_m2_mes_minimo'],
                'canon_m2_max' => $normalizado['canon_m2_mes_maximo'],
                'canon_fuente' => $normalizado['canon_m2_mes_fuente'],
                'canon_fecha' => $normalizado['canon_m2_mes_fecha'],
                'canon_conf' => $normalizado['canon_confiabilidad_pct'],
                'canon_comp' => $normalizado['canon_comparables'],
                'canon_tend' => $normalizado['canon_tendencia'],
                'tiempo_dias' => $normalizado['tiempo_promedio_mercado_dias'],
                'rotacion' => $normalizado['rotacion_anual_pct'],
                'infra_punt' => $normalizado['infraestructura_puntaje'],
                'valo_5a' => $normalizado['valorization_proyectada_5a_pct'],
                'estrato' => $normalizado['estrato'],
                'segmento' => $normalizado['segmento'],
                'validado' => $normalizado['validado'],
                'obs_val' => $normalizado['observaciones_validacion'],
                'sincro' => $normalizado['sincronizado_desde'],
            ]);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Normaliza datos de variables de mercado
     */
    private function normalizarVariablesMercado(array $data): array
    {
        return [
            'id' => (int)($data['id'] ?? 0),
            'inmueble_id' => (int)($data['inmueble_id'] ?? 0),
            'precio_venta_m2_zona' => (float)($data['precio_venta_m2_zona'] ?? 0),
            'precio_venta_m2_minimo' => (float)($data['precio_venta_m2_minimo'] ?? 0),
            'precio_venta_m2_maximo' => (float)($data['precio_venta_m2_maximo'] ?? 0),
            'precio_venta_m2_fuente' => (string)($data['precio_venta_m2_fuente'] ?? ''),
            'precio_venta_m2_fecha' => (string)($data['precio_venta_m2_fecha'] ?? ''),
            'precio_venta_confiabilidad_pct' => (float)($data['precio_venta_confiabilidad_pct'] ?? 0),
            'precio_venta_comparables' => (int)($data['precio_venta_comparables'] ?? 0),
            'precio_venta_tendencia' => (string)($data['precio_venta_tendencia'] ?? ''),
            'canon_m2_mes_zona' => (float)($data['canon_m2_mes_zona'] ?? 0),
            'canon_m2_mes_minimo' => (float)($data['canon_m2_mes_minimo'] ?? 0),
            'canon_m2_mes_maximo' => (float)($data['canon_m2_mes_maximo'] ?? 0),
            'canon_m2_mes_fuente' => (string)($data['canon_m2_mes_fuente'] ?? ''),
            'canon_m2_mes_fecha' => (string)($data['canon_m2_mes_fecha'] ?? ''),
            'canon_confiabilidad_pct' => (float)($data['canon_confiabilidad_pct'] ?? 0),
            'canon_comparables' => (int)($data['canon_comparables'] ?? 0),
            'canon_tendencia' => (string)($data['canon_tendencia'] ?? ''),
            'tiempo_promedio_mercado_dias' => (int)($data['tiempo_promedio_mercado_dias'] ?? 0),
            'rotacion_anual_pct' => (float)($data['rotacion_anual_pct'] ?? 0),
            'infraestructura_puntaje' => (int)($data['infraestructura_puntaje'] ?? 0),
            'valorization_proyectada_5a_pct' => (float)($data['valorization_proyectada_5a_pct'] ?? 0),
            'estrato' => (int)($data['estrato'] ?? 0),
            'segmento' => (string)($data['segmento'] ?? ''),
            'validado' => (int)($data['validado'] ?? 0),
            'observaciones_validacion' => (string)($data['observaciones_validacion'] ?? ''),
        ];
    }

    // ==================== EVALUACIÓN DESCRIPTIVA ====================

    /**
     * Genera evaluación descriptiva integrada basada en historial comercial y variables de mercado
     */
    public function generarEvaluacionDescriptiva(int $evaluacionId): array
    {
        $evaluacion = $this->obtenerEvaluacionPorId($evaluacionId);
        if (!$evaluacion) {
            return ['exito' => false, 'msg' => 'Evaluacion no encontrada'];
        }

        $inmuebleId = (int)($evaluacion['inmueble_contexto_id'] ?? 0);
        $variablesMercado = $inmuebleId > 0 ? $this->obtenerVariablesMercado($inmuebleId) : null;

        // Cargar historial comercial desde patrimonial_evaluaciones
        $historial = $this->extraerHistorialComercial($evaluacion);

        // Calcular métricas comerciales
        $metricas = $this->calcularTasasComerciales($historial);

        // Puntuaciones cualitativas
        $puntajes = $this->calcularPuntajes($evaluacion, $variablesMercado, $metricas, $historial);

        // Generar narrativa
        $narrativa = $this->generarNarrativaDescriptiva($evaluacion, $variablesMercado, $metricas, $puntajes);

        // Guardar evaluación descriptiva
        try {
            $sql = 'INSERT INTO patrimonial_evaluaciones_descriptivas
                    (evaluacion_id, tasa_conversion_contactos_cierres, tasa_eficiencia_visitas,
                     dias_promedio_venta, rotacion_estimada_pct,
                     puntuacion_atractivo_mercado, puntuacion_competitividad_precio, puntuacion_potencial_valorizacion,
                     resumen_ejecutivo, fortalezas, debilidades, riesgos_mercado, oportunidades,
                     recomendacion_cualitativa, impacto_en_precio_pct)
                    VALUES (:eval_id, :conversion, :eficiencia, :dias, :rotacion,
                            :atractivo, :competitividad, :valorizacion,
                            :resumen, :fortalezas, :debilidades, :riesgos, :oportunidades,
                            :recomendacion, :impacto)
                    ON DUPLICATE KEY UPDATE
                        tasa_conversion_contactos_cierres = VALUES(tasa_conversion_contactos_cierres),
                        tasa_eficiencia_visitas = VALUES(tasa_eficiencia_visitas),
                        dias_promedio_venta = VALUES(dias_promedio_venta),
                        rotacion_estimada_pct = VALUES(rotacion_estimada_pct),
                        puntuacion_atractivo_mercado = VALUES(puntuacion_atractivo_mercado),
                        puntuacion_competitividad_precio = VALUES(puntuacion_competitividad_precio),
                        puntuacion_potencial_valorizacion = VALUES(puntuacion_potencial_valorizacion),
                        resumen_ejecutivo = VALUES(resumen_ejecutivo),
                        fortalezas = VALUES(fortalezas),
                        debilidades = VALUES(debilidades),
                        riesgos_mercado = VALUES(riesgos_mercado),
                        oportunidades = VALUES(oportunidades),
                        recomendacion_cualitativa = VALUES(recomendacion_cualitativa),
                        impacto_en_precio_pct = VALUES(impacto_en_precio_pct),
                        updated_at = NOW()';

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'eval_id' => $evaluacionId,
                'conversion' => $metricas['tasa_conversion'] ?? null,
                'eficiencia' => $metricas['tasa_eficiencia'] ?? null,
                'dias' => $metricas['dias_promedio'] ?? null,
                'rotacion' => $metricas['rotacion_estimada'] ?? null,
                'atractivo' => $puntajes['atractivo_mercado'] ?? 0,
                'competitividad' => $puntajes['competitividad_precio'] ?? 0,
                'valorizacion' => $puntajes['potencial_valorizacion'] ?? 0,
                'resumen' => $narrativa['resumen_ejecutivo'] ?? '',
                'fortalezas' => $narrativa['fortalezas'] ?? '',
                'debilidades' => $narrativa['debilidades'] ?? '',
                'riesgos' => $narrativa['riesgos_mercado'] ?? '',
                'oportunidades' => $narrativa['oportunidades'] ?? '',
                'recomendacion' => $narrativa['recomendacion_cualitativa'] ?? '',
                'impacto' => $narrativa['impacto_en_precio_pct'] ?? 0,
            ]);

            return ['exito' => true, 'msg' => 'Evaluacion descriptiva generada correctamente', 'puntajes' => $puntajes];
        } catch (Throwable $e) {
            return ['exito' => false, 'msg' => 'Error al guardar evaluacion descriptiva: ' . $e->getMessage()];
        }
    }

    /**
     * Extrae historial comercial desde los campos json de la evaluación
     */
    private function extraerHistorialComercial(array $evaluacion): array
    {
        $hist = [];

        // Intentar decodificar historial_comercial_json si existe
        $historialJson = trim((string)($evaluacion['historial_comercial_json'] ?? ''));
        if ($historialJson !== '' && str_starts_with($historialJson, '{')) {
            try {
                $decoded = json_decode($historialJson, true, 10, JSON_THROW_ON_ERROR);
                if (is_array($decoded)) {
                    $hist = $decoded;
                }
            } catch (Throwable) {
                // fallback
            }
        }

        return [
            'presentaciones' => (int)($hist['hist_presentaciones_total'] ?? 0),
            'clientes_unicos' => (int)($hist['hist_clientes_unicos'] ?? 0),
            'contactos_recibidos' => (int)($hist['hist_contactos_recibidos'] ?? 0),
            'interesados_calificados' => (int)($hist['hist_interesados_calificados'] ?? 0),
            'visitas_agendadas' => (int)($hist['hist_visitas_agendadas'] ?? 0),
            'visitas_efectivas' => (int)($hist['hist_visitas_efectivas'] ?? 0),
            'ofertas_recibidas' => (int)($hist['hist_ofertas_recibidas'] ?? 0),
            'cierres_logrados' => (int)($hist['hist_cierres_logrados'] ?? 0),
        ];
    }

    /**
     * Calcula tasas comerciales desde historial (conversión, eficiencia, etc)
     */
    private function calcularTasasComerciales(array $historial): array
    {
        $presentaciones = (int)($historial['presentaciones'] ?? 0);
        $contactos = (int)($historial['contactos_recibidos'] ?? 0);
        $visitas = (int)($historial['visitas_efectivas'] ?? 0);
        $cierres = (int)($historial['cierres_logrados'] ?? 0);

        $tasaConversion = 0.0;
        if ($contactos > 0) {
            $tasaConversion = ($cierres / $contactos) * 100;
        }

        $tasaEficiencia = 0.0;
        if ($visitas > 0) {
            $tasaEficiencia = ($cierres / $visitas) * 100;
        }

        // Estimación días en mercado basada en cierres y tasas
        $diasPromedio = 0;
        if ($cierres > 0) {
            $diasPromedio = (int)(180 / max(0.1, ($tasaConversion / 100)));
        }

        // Rotación estimada anual
        $rotacionAnual = 0.0;
        if ($diasPromedio > 0) {
            $rotacionAnual = (365 / $diasPromedio) * 100;
        }

        return [
            'tasa_conversion' => min(100.0, round($tasaConversion, 2)),
            'tasa_eficiencia' => min(100.0, round($tasaEficiencia, 2)),
            'dias_promedio' => max(0, $diasPromedio),
            'rotacion_estimada' => round($rotacionAnual, 2),
            'contactos_total' => $contactos,
            'cierres_total' => $cierres,
        ];
    }

    /**
     * Calcula puntajes cualitativos 0-100
     */
    private function calcularPuntajes(array $evaluacion, ?array $variablesMercado, array $metricas, array $historial): array
    {
        // Puntaje atractivo de mercado: infraestructura, valorización, rotación
        $atractivo = 50;
        if ($variablesMercado) {
            $infraPunt = (int)($variablesMercado['infraestructura_puntaje'] ?? 0);
            $valorizacion = (float)($variablesMercado['valorization_proyectada_5a_pct'] ?? 0);
            $dias = (int)($variablesMercado['tiempo_promedio_mercado_dias'] ?? 180);

            // Ajustar base sobre infraestructura
            $atractivo = min(100, 40 + $infraPunt);

            // Bonus por valorización positiva
            if ($valorizacion > 5) {
                $atractivo = min(100, $atractivo + 10);
            }

            // Bonus por rotación rápida
            if ($dias < 90) {
                $atractivo = min(100, $atractivo + 10);
            }

            // Penalidad si rotación es lenta
            if ($dias > 180) {
                $atractivo = max(0, $atractivo - 15);
            }
        }

        // Puntaje competitividad: comparación precio con mercado (si está dentro de rango)
        $competitividad = 50;
        if ($variablesMercado) {
            $precioActual = (float)($evaluacion['valor_comercial'] ?? 0);
            $areaM2 = (float)($evaluacion['area_m2'] ?? 1);
            if ($areaM2 > 0) {
                $precioM2 = $precioActual / $areaM2;
                $precioZonaMin = (float)($variablesMercado['precio_venta_m2_minimo'] ?? 0);
                $precioZonaMax = (float)($variablesMercado['precio_venta_m2_maximo'] ?? 0);

                if ($precioZonaMin > 0 && $precioZonaMax > 0) {
                    if ($precioM2 >= $precioZonaMin && $precioM2 <= $precioZonaMax) {
                        $competitividad = 75; // Dentro de rango
                    } elseif ($precioM2 < $precioZonaMin) {
                        $competitividad = 85; // Por debajo (oportunidad)
                    } else {
                        $competitividad = 40; // Por encima (desventaja)
                    }
                }
            }
        }

        // Puntaje potencial de valorización
        $valorizacion = 50;
        if ($variablesMercado) {
            $valo5a = (float)($variablesMercado['valorization_proyectada_5a_pct'] ?? 0);
            $tendencia = trim((string)($variablesMercado['precio_venta_tendencia'] ?? ''));

            $base = max(0, min(100, 50 + ($valo5a * 2))); // Rango 50-90 según valo

            if ($tendencia === 'subiendo') {
                $valorizacion = min(100, $base + 10);
            } elseif ($tendencia === 'estable') {
                $valorizacion = $base;
            } else {
                $valorizacion = max(0, $base - 15);
            }
        }

        // Bonus por métricas comerciales (si hay historial)
        $tasaConversion = (float)($metricas['tasa_conversion'] ?? 0);
        if ($tasaConversion > 30) {
            $atractivo = min(100, $atractivo + 15);
        }

        return [
            'atractivo_mercado' => (int)$atractivo,
            'competitividad_precio' => (int)$competitividad,
            'potencial_valorizacion' => (int)$valorizacion,
        ];
    }

    /**
     * Genera narrativa descriptiva completa
     */
    private function generarNarrativaDescriptiva(array $evaluacion, ?array $variablesMercado, array $metricas, array $puntajes): array
    {
        $nombreActivo = trim((string)($evaluacion['nombre_activo'] ?? 'Activo'));
        $ciudad = trim((string)($evaluacion['ciudad'] ?? ''));
        $tipoActivo = trim((string)($evaluacion['tipo_activo'] ?? 'Inmueble'));

        // Resumen ejecutivo
        $resumen = "El activo {$nombreActivo} ";
        if ($ciudad !== '') {
            $resumen .= "ubicado en {$ciudad} ";
        }
        $resumen .= "presenta una evaluación ";

        if ($puntajes['atractivo_mercado'] > 70) {
            $resumen .= "ALTAMENTE ATRACTIVA con ";
        } elseif ($puntajes['atractivo_mercado'] > 50) {
            $resumen .= "MODERADAMENTE ATRACTIVA con ";
        } else {
            $resumen .= "LIMITADAMENTE ATRACTIVA con ";
        }

        $resumen .= "perspectivas de mercado ";
        $tasaConv = (float)($metricas['tasa_conversion'] ?? 0);
        if ($tasaConv > 30) {
            $resumen .= "dinámicas y alta conversión comercial.";
        } elseif ($tasaConv > 10) {
            $resumen .= "moderadas en actividad comercial.";
        } else {
            $resumen .= "bajas o sin historial comercial establecido.";
        }

        // Fortalezas
        $fortalezas = [];
        if ($puntajes['competitividad_precio'] > 70) {
            $fortalezas[] = "Precio competitivo dentro de la zona";
        }
        if ($puntajes['potencial_valorizacion'] > 70) {
            $fortalezas[] = "Alto potencial de valorización a mediano plazo";
        }
        if ($variablesMercado && (int)($variablesMercado['infraestructura_puntaje'] ?? 0) > 7) {
            $fortalezas[] = "Excelente infraestructura y accesibilidad en la zona";
        }
        if ($tasaConv > 30) {
            $fortalezas[] = "Historial comercial activo con buena tasa de conversión";
        }

        // Debilidades
        $debilidades = [];
        if ($puntajes['competitividad_precio'] < 40) {
            $debilidades[] = "Precio por encima del rango de mercado en la zona";
        }
        if ((int)($metricas['dias_promedio'] ?? 180) > 180) {
            $debilidades[] = "Potencial rotación lenta en el mercado";
        }
        if (!$variablesMercado) {
            $debilidades[] = "Datos de mercado no disponibles para validación";
        }

        // Riesgos
        $riesgos = [];
        if ($variablesMercado && trim((string)($variablesMercado['precio_venta_tendencia'] ?? '')) === 'bajando') {
            $riesgos[] = "Tendencia de precios a la baja en la zona";
        }
        if ((float)($evaluacion['vacancia_pct'] ?? 0) > 20) {
            $riesgos[] = "Alto porcentaje de vacancia en activos similares";
        }

        // Oportunidades
        $oportunidades = [];
        if ($puntajes['potencial_valorizacion'] > 60) {
            $oportunidades[] = "Potencial de captura de plusvalía en los próximos 5 años";
        }
        if ($variablesMercado && (float)($variablesMercado['rotacion_anual_pct'] ?? 0) > 40) {
            $oportunidades[] = "Alta rotación de activos sugiere mercado dinámico para reposicionamiento";
        }

        // Recomendación cualitativa
        $fvpn = (float)($evaluacion['vpn'] ?? 0);
        $ftir = (float)($evaluacion['tir'] ?? 0);
        $objetivo = trim((string)($evaluacion['objetivo_inversion'] ?? 'renta'));

        $recomendacion = "";
        if ($fvpn > 0 && $ftir > 12) {
            if ($puntajes['atractivo_mercado'] > 70) {
                $recomendacion = "FORTALECER: Evaluar incremento de inversión. Métricas cuantitativas positivas reforzadas por contexto de mercado favorable.";
            } else {
                $recomendacion = "PROCEDER CON CAUTELA: Fondos viables pero mercado presenta limitaciones. Monitorear tendencias.";
            }
        } elseif ($fvpn > 0) {
            $recomendacion = "VIABILIDAD LIMITADA: Proyecto viable en números pero sin atractivo de mercado significativo.";
        } else {
            if ($puntajes['potencial_valorizacion'] > 60) {
                $recomendacion = "DESARROLLAR A LARGO PLAZO: VPN negativo en renta pero potencial valorizacion sugiere estrategia tenencia.";
            } else {
                $recomendacion = "NO RECOMENDADO: Ni rentabilidad actual ni perspectivas de valorización justifican inversión.";
            }
        }

        // Impacto en precio
        $impactoPrecio = 0.0;
        if ($puntajes['competitividad_precio'] > 70) {
            $impactoPrecio = -5.0; // Reduce precio sugerido %
        } elseif ($puntajes['competitividad_precio'] < 40) {
            $impactoPrecio = 10.0; // Aumenta sugerencia
        }

        if ($puntajes['atractivo_mercado'] > 80) {
            $impactoPrecio -= 5.0;
        }

        return [
            'resumen_ejecutivo' => $resumen,
            'fortalezas' => implode("\n", $fortalezas) ?: 'Sin fortalezas documentadas.',
            'debilidades' => implode("\n", $debilidades) ?: 'Sin debilidades documentadas.',
            'riesgos_mercado' => implode("\n", $riesgos) ?: 'Sin riesgos de mercado identificados.',
            'oportunidades' => implode("\n", $oportunidades) ?: 'Oportunidades limitadas en el corto plazo.',
            'recomendacion_cualitativa' => $recomendacion,
            'impacto_en_precio_pct' => round($impactoPrecio, 2),
        ];
    }
}
