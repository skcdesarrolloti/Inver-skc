<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Proyecto.php';

class ProyectoController
{
    private Proyecto $model;

    public function __construct(PDO $pdo)
    {
        $this->model = new Proyecto($pdo);
    }

    public function index(): array
    {
        return ['proyectos' => $this->model->getAllProyectos()];
    }

    public function show(int $id): array
    {
        $proyecto = $this->model->getProyectoById($id);
        if (!$proyecto) throw new RuntimeException('Proyecto no encontrado');
        return ['proyecto' => $proyecto, 'residual' => $proyecto['residual'] ?? null];
    }

    public function store(array $input): array
    {
        $payload = $this->buildPayload($input);

        $id = $this->model->saveProyecto(
            $payload['proyecto'],
            $payload['tipologias'],
            $payload['costos'],
            $payload['cronograma']
        );

        return ['ok' => true, 'id' => $id, 'message' => 'Proyecto creado'];
    }

    public function update(int $id, array $input): array
    {
        $payload = $this->buildPayload($input);

        $this->model->updateProyecto(
            $id,
            $payload['proyecto'],
            $payload['tipologias'],
            $payload['costos'],
            $payload['cronograma']
        );

        return ['ok' => true, 'id' => $id, 'message' => 'Proyecto actualizado'];
    }

    public function delete(int $id): array
    {
        $ok = $this->model->deleteProyecto($id);
        return ['ok' => $ok, 'id' => $id, 'message' => $ok ? 'Proyecto eliminado' : 'Proyecto no encontrado'];
    }

    public function calcular(int $id): array
    {
        return $this->model->recalcularIndicadores($id);
    }

    public function calcularResidual(int $proyectoId, array $input): array
    {
        $id = $this->model->saveResidual($proyectoId, $input);
        return ['ok' => true, 'residual_id' => $id, 'message' => 'Residual creado'];
    }

    // Alias de compatibilidad con nomenclatura v2
    public function recalcular(int $id): array
    {
        return $this->calcular($id);
    }

    public function residual(int $proyectoId, array $input): array
    {
        return $this->calcularResidual($proyectoId, $input);
    }

    private function buildPayload(array $input): array
    {
        return [
            'proyecto' => [
                'activo_id' => $input['activo_id'] ?? null,
                'nombre' => trim((string)($input['nombre'] ?? '')),
                'tipo_proyecto' => $input['tipo_proyecto'] ?? 'desarrollo_residencial',
                'uso_principal' => $input['uso_principal'] ?? null,
                'ciudad' => $input['ciudad'] ?? null,
                'sector' => $input['sector'] ?? null,
                'estado' => $input['estado'] ?? 'analisis',
                'fecha_analisis' => $input['fecha_analisis'] ?? null,
                'responsable' => $input['responsable'] ?? null,
                'escenario' => $input['escenario'] ?? 'esperado',
                'area_lote' => (float)($input['area_lote'] ?? 0),
                'area_construible' => (float)($input['area_construible'] ?? 0),
                'area_vendible' => (float)($input['area_vendible'] ?? 0),
                'area_rentable' => (float)($input['area_rentable'] ?? 0),
                'valor_terreno' => (float)($input['valor_terreno'] ?? 0),
                'costo_demolicion' => (float)($input['costo_demolicion'] ?? 0),
                'costo_adecuacion_inicial' => (float)($input['costo_adecuacion_inicial'] ?? 0),
                'tasa_descuento' => isset($input['tasa_descuento']) ? (float)$input['tasa_descuento'] : null,
                'tasa_objetivo' => isset($input['tasa_objetivo']) ? (float)$input['tasa_objetivo'] : null,
                'plazo_meses' => (int)($input['plazo_meses'] ?? 0),
                'observaciones' => $input['observaciones'] ?? null,

                'clasificacion_suelo' => $input['clasificacion_suelo'] ?? null,
                'uso_permitido' => $input['uso_permitido'] ?? null,
                'indice_construccion' => (float)($input['indice_construccion'] ?? 0),
                'indice_ocupacion' => (float)($input['indice_ocupacion'] ?? 0),
                'altura_permitida' => $input['altura_permitida'] ?? null,
                'retiros' => $input['retiros'] ?? null,
                'retiro_anterior' => (float)($input['retiro_anterior'] ?? 0),
                'retiro_posterior' => (float)($input['retiro_posterior'] ?? 0),
                'retiro_lateral_izquierdo' => (float)($input['retiro_lateral_izquierdo'] ?? 0),
                'retiro_lateral_derecho' => (float)($input['retiro_lateral_derecho'] ?? 0),
                'exigencia_parqueaderos' => $input['exigencia_parqueaderos'] ?? null,
                'area_neta_urbanizable' => (float)($input['area_neta_urbanizable'] ?? 0),
                'restricciones_normativas' => $input['restricciones_normativas'] ?? null,
                'necesidad_licencia' => (int)($input['necesidad_licencia'] ?? 0),
                'tipo_licencia' => $input['tipo_licencia'] ?? null,
                'observaciones_normativas' => $input['observaciones_normativas'] ?? null,

                'fuente_valor_terreno' => $input['fuente_valor_terreno'] ?? null,
                'fecha_valor_terreno' => $input['fecha_valor_terreno'] ?? null,
                'area_terreno' => (float)($input['area_terreno'] ?? 0),
                'topografia' => $input['topografia'] ?? null,
                'estado_juridico_inmueble' => $input['estado_juridico_inmueble'] ?? null,
                'existencia_gravamenes' => (int)($input['existencia_gravamenes'] ?? 0),
                'costo_gravamenes' => (float)($input['costo_gravamenes'] ?? 0),
                'tipos_gravamenes' => $input['tipos_gravamenes'] ?? null,
                'costo_gravamenes_detalle' => $input['costo_gravamenes_detalle'] ?? null,
                'necesidad_saneamiento_previo' => (int)($input['necesidad_saneamiento_previo'] ?? 0),
                'tipos_saneamiento' => $input['tipos_saneamiento'] ?? null,
                'costo_saneamiento' => (float)($input['costo_saneamiento'] ?? 0),
                'costo_saneamiento_detalle' => $input['costo_saneamiento_detalle'] ?? null,
                'demoliciones_requeridas' => $input['demoliciones_requeridas'] ?? null,
                'adecuaciones_preliminares' => $input['adecuaciones_preliminares'] ?? null,

                'numero_unidades' => (int)($input['numero_unidades'] ?? 0),
                'tipologia_resumen' => $input['tipologia_resumen'] ?? null,
                'area_promedio_unidad' => (float)($input['area_promedio_unidad'] ?? 0),
                'area_comun' => (float)($input['area_comun'] ?? 0),
                'area_tecnica' => (float)($input['area_tecnica'] ?? 0),
                'area_circulacion' => (float)($input['area_circulacion'] ?? 0),
                'parqueaderos' => (int)($input['parqueaderos'] ?? 0),
                'depositos' => (int)($input['depositos'] ?? 0),
                'locales_complementarios' => (int)($input['locales_complementarios'] ?? 0),
                'amenidades' => $input['amenidades'] ?? null,
                'programa_areas_json' => $input['programa_areas_json'] ?? null,
                'amenidades_detalle_json' => $input['amenidades_detalle_json'] ?? null,
                'planos_generales_json' => $input['planos_generales_json'] ?? null,
                'costos_directos_insumos_json' => $input['costos_directos_insumos_json'] ?? null,
                'presupuesto_capitulos_json' => $input['presupuesto_capitulos_json'] ?? null,
                'apu_presupuesto_json' => $input['apu_presupuesto_json'] ?? null,
                'porcentaje_areas_no_vendibles' => (float)($input['porcentaje_areas_no_vendibles'] ?? 0),
                'porcentaje_eficiencia' => (float)($input['porcentaje_eficiencia'] ?? 0),

                'tipo_ingreso_principal' => $input['tipo_ingreso_principal'] ?? null,
                'precio_venta_m2_base' => (float)($input['precio_venta_m2_base'] ?? 0),
                'ingresos_renta_temporal' => (float)($input['ingresos_renta_temporal'] ?? 0),
                'otros_ingresos' => (float)($input['otros_ingresos'] ?? 0),

                'duracion_predesarrollo' => (int)($input['duracion_predesarrollo'] ?? 0),
                'duracion_licenciamiento' => (int)($input['duracion_licenciamiento'] ?? 0),
                'duracion_construccion' => (int)($input['duracion_construccion'] ?? 0),
                'duracion_comercializacion' => (int)($input['duracion_comercializacion'] ?? 0),
                'duracion_total' => (int)($input['duracion_total'] ?? 0),
                'fecha_inicio_estimada' => $input['fecha_inicio_estimada'] ?? null,
                'fecha_cierre_estimada' => $input['fecha_cierre_estimada'] ?? null,
                'hitos_proyecto' => $input['hitos_proyecto'] ?? null,

                'porcentaje_preventa' => (float)($input['porcentaje_preventa'] ?? 0),
                'velocidad_mensual_ventas' => (float)($input['velocidad_mensual_ventas'] ?? 0),
                'absorcion_esperada' => (float)($input['absorcion_esperada'] ?? 0),
                'porcentaje_financiable_ventas' => (float)($input['porcentaje_financiable_ventas'] ?? 0),
                'meta_colocacion_minima' => (float)($input['meta_colocacion_minima'] ?? 0),
                'sensibilidad_comercial' => $input['sensibilidad_comercial'] ?? null,

                'inflacion_esperada' => (float)($input['inflacion_esperada'] ?? 0),
                'crecimiento_costos' => (float)($input['crecimiento_costos'] ?? 0),
                'crecimiento_precios_venta' => (float)($input['crecimiento_precios_venta'] ?? 0),
                'valor_residual_esperado' => (float)($input['valor_residual_esperado'] ?? 0),
                'margen_objetivo' => (float)($input['margen_objetivo'] ?? 0),
                'rentabilidad_minima_esperada' => (float)($input['rentabilidad_minima_esperada'] ?? 0),

                'riesgo_normativo' => $input['riesgo_normativo'] ?? null,
                'riesgo_comercial' => $input['riesgo_comercial'] ?? null,
                'riesgo_tecnico' => $input['riesgo_tecnico'] ?? null,
                'riesgo_financiero' => $input['riesgo_financiero'] ?? null,
                'riesgo_juridico' => $input['riesgo_juridico'] ?? null,
                'riesgo_operativo' => $input['riesgo_operativo'] ?? null,

                'costos_directos' => $input['costos_directos'] ?? [],
                'costos_indirectos' => $input['costos_indirectos'] ?? [],
                'costos_financieros' => $input['costos_financieros'] ?? [],
                'otros_costos_detalle' => $input['otros_costos_detalle'] ?? [],
                'ingresos_detalle' => $input['ingresos_detalle'] ?? [],
                'riesgos_detalle' => $input['riesgos_detalle'] ?? [],
            ],
            'tipologias' => $input['tipologias'] ?? [],
            'costos' => $input['costos'] ?? [],
            'cronograma' => $input['cronograma'] ?? [],
        ];
    }
}
