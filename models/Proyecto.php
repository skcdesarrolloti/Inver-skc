<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/ProyectoCalculator.php';

class Proyecto
{
    private PDO $pdo;
    private array $cacheTablas = [];

    private const CAPITULO_COLUMNS = [
        'clasificacion_suelo',
        'uso_permitido',
        'indice_construccion',
        'indice_ocupacion',
        'altura_permitida',
        'retiros',
        'retiro_anterior',
        'retiro_posterior',
        'retiro_lateral_izquierdo',
        'retiro_lateral_derecho',
        'exigencia_parqueaderos',
        'area_neta_urbanizable',
        'restricciones_normativas',
        'necesidad_licencia',
        'tipo_licencia',
        'pot_fuente_normativa',
        'pot_fecha_consulta',
        'pot_tratamiento_zona',
        'pot_uso_actual_inmueble',
        'pot_uso_propuesto',
        'pot_compatibilidad_uso',
        'pot_usos_permitidos_detalle',
        'pot_usos_condicionados_detalle',
        'pot_usos_no_permitidos',
        'pot_norma_edificabilidad',
        'pot_restricciones_afectaciones',
        'pot_potencial_aprovechamiento',
        'pot_tramites_requeridos',
        'pot_impacto_financiero',
        'pot_conclusion_analista',
        'observaciones_normativas',
        'fuente_valor_terreno',
        'fecha_valor_terreno',
        'valor_construccion_existente',
        'valor_catastral_total',
        'valor_comercial_inmueble',
        'tipo_base_calculo_juridico',
        'base_calculo_juridico',
        'area_terreno',
        'topografia',
        'estado_juridico_inmueble',
        'existencia_gravamenes',
        'costo_gravamenes',
        'tipos_gravamenes',
        'costo_gravamenes_detalle',
        'necesidad_saneamiento_previo',
        'tipos_saneamiento',
        'costo_saneamiento',
        'costo_saneamiento_detalle',
        'demoliciones_requeridas',
        'adecuaciones_preliminares',
        'numero_unidades',
        'tipologia_resumen',
        'area_promedio_unidad',
        'area_comun',
        'area_tecnica',
        'area_circulacion',
        'parqueaderos',
        'depositos',
        'locales_complementarios',
        'amenidades',
        'programa_areas_json',
        'amenidades_detalle_json',
        'planos_generales_json',
        'costos_directos_insumos_json',
        'presupuesto_capitulos_json',
        'apu_presupuesto_json',
        'porcentaje_areas_no_vendibles',
        'porcentaje_eficiencia',
        'tipo_ingreso_principal',
        'precio_venta_m2_base',
        'ingresos_renta_temporal',
        'otros_ingresos',
        'duracion_predesarrollo',
        'duracion_licenciamiento',
        'duracion_construccion',
        'duracion_comercializacion',
        'duracion_total',
        'fecha_inicio_estimada',
        'fecha_cierre_estimada',
        'hitos_proyecto',
        'porcentaje_preventa',
        'velocidad_mensual_ventas',
        'absorcion_esperada',
        'porcentaje_financiable_ventas',
        'meta_colocacion_minima',
        'sensibilidad_comercial',
        'inflacion_esperada',
        'crecimiento_costos',
        'crecimiento_precios_venta',
        'valor_residual_esperado',
        'margen_objetivo',
        'rentabilidad_minima_esperada',
        'riesgo_normativo',
        'riesgo_comercial',
        'riesgo_tecnico',
        'riesgo_financiero',
        'riesgo_juridico',
        'riesgo_operativo',
    ];

    private const CAPITULO_INT_COLUMNS = [
        'numero_unidades',
        'parqueaderos',
        'depositos',
        'locales_complementarios',
        'duracion_predesarrollo',
        'duracion_licenciamiento',
        'duracion_construccion',
        'duracion_comercializacion',
        'duracion_total',
    ];

    private const CAPITULO_DECIMAL_COLUMNS = [
        'indice_construccion',
        'indice_ocupacion',
        'retiro_anterior',
        'retiro_posterior',
        'retiro_lateral_izquierdo',
        'retiro_lateral_derecho',
        'area_neta_urbanizable',
        'valor_construccion_existente',
        'valor_catastral_total',
        'valor_comercial_inmueble',
        'base_calculo_juridico',
        'area_terreno',
        'costo_gravamenes',
        'costo_saneamiento',
        'area_promedio_unidad',
        'area_comun',
        'area_tecnica',
        'area_circulacion',
        'porcentaje_areas_no_vendibles',
        'porcentaje_eficiencia',
        'precio_venta_m2_base',
        'ingresos_renta_temporal',
        'otros_ingresos',
        'porcentaje_preventa',
        'velocidad_mensual_ventas',
        'absorcion_esperada',
        'porcentaje_financiable_ventas',
        'meta_colocacion_minima',
        'inflacion_esperada',
        'crecimiento_costos',
        'crecimiento_precios_venta',
        'valor_residual_esperado',
        'margen_objetivo',
        'rentabilidad_minima_esperada',
    ];

    private const CAPITULO_BOOL_COLUMNS = [
        'necesidad_licencia',
        'existencia_gravamenes',
        'necesidad_saneamiento_previo',
    ];

    private const CAPITULO_DATE_COLUMNS = [
        'fecha_valor_terreno',
        'pot_fecha_consulta',
        'fecha_inicio_estimada',
        'fecha_cierre_estimada',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function tablaExiste(string $tabla): bool
    {
        if (array_key_exists($tabla, $this->cacheTablas)) {
            return $this->cacheTablas[$tabla];
        }

        try {
            $db = (string)$this->pdo->query('SELECT DATABASE()')->fetchColumn();
            if ($db === '') {
                $this->cacheTablas[$tabla] = false;
                return false;
            }

            $sql = "SELECT 1
                    FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :tabla
                    LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':schema' => $db,
                ':tabla' => $tabla,
            ]);
            $existe = $stmt->fetchColumn() !== false;
        } catch (Throwable) {
            $existe = false;
        }

        $this->cacheTablas[$tabla] = $existe;
        return $existe;
    }

    private function columnaExiste(string $tabla, string $columna): bool
    {
        try {
            $db = (string)$this->pdo->query('SELECT DATABASE()')->fetchColumn();
            if ($db === '') {
                return false;
            }

            $stmt = $this->pdo->prepare('SELECT 1
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = :schema
                  AND TABLE_NAME = :tabla
                  AND COLUMN_NAME = :columna
                LIMIT 1');
            $stmt->execute([
                ':schema' => $db,
                ':tabla' => $tabla,
                ':columna' => $columna,
            ]);
            return $stmt->fetchColumn() !== false;
        } catch (Throwable) {
            return false;
        }
    }

    public function getConfigMap(): array
    {
        $stmt = $this->pdo->query("SELECT clave, valor, tipo FROM config_proyectos");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $config = [];
        foreach ($rows as $row) {
            $valor = $row['valor'];
            if ($row['tipo'] === 'decimal') $valor = (float)$valor;
            if ($row['tipo'] === 'int') $valor = (int)$valor;
            if ($row['tipo'] === 'bool') $valor = (bool)$valor;
            $config[$row['clave']] = $valor;
        }
        return $config;
    }

    public function saveProyecto(array $proyecto, array $tipologias = [], array $costos = [], array $cronograma = []): int
    {
        $this->pdo->beginTransaction();
        try {
            $costosDirectos = is_array($proyecto['costos_directos'] ?? null) ? $proyecto['costos_directos'] : [];
            $costosIndirectos = is_array($proyecto['costos_indirectos'] ?? null) ? $proyecto['costos_indirectos'] : [];
            $costosFinancieros = is_array($proyecto['costos_financieros'] ?? null) ? $proyecto['costos_financieros'] : [];
            $otrosCostosDetalle = is_array($proyecto['otros_costos_detalle'] ?? null) ? $proyecto['otros_costos_detalle'] : [];
            $ingresosDetalle = is_array($proyecto['ingresos_detalle'] ?? null) ? $proyecto['ingresos_detalle'] : [];
            $riesgosDetalle = is_array($proyecto['riesgos_detalle'] ?? null) ? $proyecto['riesgos_detalle'] : [];

            $config = $this->getConfigMap();
            $proyecto['tasa_descuento'] = $proyecto['tasa_descuento'] ?? ($config['tasa_descuento_default'] ?? 0.12);
            $proyecto['tasa_objetivo'] = $proyecto['tasa_objetivo'] ?? ($config['tasa_objetivo_default'] ?? 0.18);

            $resumen = ProyectoCalculator::calcularResumenProyecto($proyecto, $tipologias, $costos);
            $proyecto = array_merge($proyecto, $resumen);

            $sql = "INSERT INTO proyectos (
                activo_id, nombre, tipo_proyecto, uso_principal, ciudad, sector, estado,
                fecha_analisis, responsable, escenario,
                area_lote, area_construible, area_vendible, area_rentable,
                valor_terreno, costo_demolicion, costo_adecuacion_inicial,
                costo_directo_total, costo_indirecto_total, costo_financiero_total, otros_costos_total, costo_total_proyecto,
                ingresos_totales, utilidad_proyecto, margen_proyecto,
                tasa_descuento, tasa_objetivo, plazo_meses, observaciones
            ) VALUES (
                :activo_id, :nombre, :tipo_proyecto, :uso_principal, :ciudad, :sector, :estado,
                :fecha_analisis, :responsable, :escenario,
                :area_lote, :area_construible, :area_vendible, :area_rentable,
                :valor_terreno, :costo_demolicion, :costo_adecuacion_inicial,
                :costo_directo_total, :costo_indirecto_total, :costo_financiero_total, :otros_costos_total, :costo_total_proyecto,
                :ingresos_totales, :utilidad_proyecto, :margen_proyecto,
                :tasa_descuento, :tasa_objetivo, :plazo_meses, :observaciones
            )";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':activo_id' => $proyecto['activo_id'] ?? null,
                ':nombre' => $proyecto['nombre'] ?? '',
                ':tipo_proyecto' => $proyecto['tipo_proyecto'] ?? 'desarrollo_residencial',
                ':uso_principal' => $proyecto['uso_principal'] ?? null,
                ':ciudad' => $proyecto['ciudad'] ?? null,
                ':sector' => $proyecto['sector'] ?? null,
                ':estado' => $proyecto['estado'] ?? 'analisis',
                ':fecha_analisis' => $proyecto['fecha_analisis'] ?? null,
                ':responsable' => $proyecto['responsable'] ?? null,
                ':escenario' => $proyecto['escenario'] ?? 'esperado',
                ':area_lote' => $proyecto['area_lote'] ?? 0,
                ':area_construible' => $proyecto['area_construible'] ?? 0,
                ':area_vendible' => $proyecto['area_vendible'] ?? 0,
                ':area_rentable' => $proyecto['area_rentable'] ?? 0,
                ':valor_terreno' => $proyecto['valor_terreno'] ?? 0,
                ':costo_demolicion' => $proyecto['costo_demolicion'] ?? 0,
                ':costo_adecuacion_inicial' => $proyecto['costo_adecuacion_inicial'] ?? 0,
                ':costo_directo_total' => $proyecto['costo_directo_total'] ?? 0,
                ':costo_indirecto_total' => $proyecto['costo_indirecto_total'] ?? 0,
                ':costo_financiero_total' => $proyecto['costo_financiero_total'] ?? 0,
                ':otros_costos_total' => $proyecto['otros_costos_total'] ?? 0,
                ':costo_total_proyecto' => $proyecto['costo_total_proyecto'] ?? 0,
                ':ingresos_totales' => $proyecto['ingresos_totales'] ?? 0,
                ':utilidad_proyecto' => $proyecto['utilidad_proyecto'] ?? 0,
                ':margen_proyecto' => $proyecto['margen_proyecto'] ?? 0,
                ':tasa_descuento' => $proyecto['tasa_descuento'] ?? 0.12,
                ':tasa_objetivo' => $proyecto['tasa_objetivo'] ?? 0.18,
                ':plazo_meses' => $proyecto['plazo_meses'] ?? 0,
                ':observaciones' => $proyecto['observaciones'] ?? null,
            ]);

            $proyectoId = (int)$this->pdo->lastInsertId();

            $this->saveTipologias($proyectoId, $tipologias);
            $this->saveCostos($proyectoId, $costos);
            $this->saveCronograma($proyectoId, $cronograma);
            $this->saveCapitulosProyecto($proyectoId, $proyecto);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_costos_directos', $costosDirectos);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_costos_indirectos', $costosIndirectos);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_costos_financieros', $costosFinancieros);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_otros_costos', $otrosCostosDetalle);
            $this->saveIngresosDetalle($proyectoId, $ingresosDetalle);
            $this->saveRiesgosDetalle($proyectoId, $riesgosDetalle);
            $this->recalcularIndicadores($proyectoId);
            $this->guardarResultadosProyecto($proyectoId);

            $this->pdo->commit();
            return $proyectoId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function updateProyecto(int $proyectoId, array $proyecto, array $tipologias = [], array $costos = [], array $cronograma = []): bool
    {
        if ($this->getProyectoById($proyectoId) === null) {
            throw new RuntimeException('Proyecto no encontrado');
        }

        $this->pdo->beginTransaction();
        try {
            $costosDirectos = is_array($proyecto['costos_directos'] ?? null) ? $proyecto['costos_directos'] : [];
            $costosIndirectos = is_array($proyecto['costos_indirectos'] ?? null) ? $proyecto['costos_indirectos'] : [];
            $costosFinancieros = is_array($proyecto['costos_financieros'] ?? null) ? $proyecto['costos_financieros'] : [];
            $otrosCostosDetalle = is_array($proyecto['otros_costos_detalle'] ?? null) ? $proyecto['otros_costos_detalle'] : [];
            $ingresosDetalle = is_array($proyecto['ingresos_detalle'] ?? null) ? $proyecto['ingresos_detalle'] : [];
            $riesgosDetalle = is_array($proyecto['riesgos_detalle'] ?? null) ? $proyecto['riesgos_detalle'] : [];

            $config = $this->getConfigMap();
            $proyecto['tasa_descuento'] = $proyecto['tasa_descuento'] ?? ($config['tasa_descuento_default'] ?? 0.12);
            $proyecto['tasa_objetivo'] = $proyecto['tasa_objetivo'] ?? ($config['tasa_objetivo_default'] ?? 0.18);

            $resumen = ProyectoCalculator::calcularResumenProyecto($proyecto, $tipologias, $costos);
            $proyecto = array_merge($proyecto, $resumen);

            $sql = "UPDATE proyectos SET
                activo_id = :activo_id,
                nombre = :nombre,
                tipo_proyecto = :tipo_proyecto,
                uso_principal = :uso_principal,
                ciudad = :ciudad,
                sector = :sector,
                estado = :estado,
                fecha_analisis = :fecha_analisis,
                responsable = :responsable,
                escenario = :escenario,
                area_lote = :area_lote,
                area_construible = :area_construible,
                area_vendible = :area_vendible,
                area_rentable = :area_rentable,
                valor_terreno = :valor_terreno,
                costo_demolicion = :costo_demolicion,
                costo_adecuacion_inicial = :costo_adecuacion_inicial,
                costo_directo_total = :costo_directo_total,
                costo_indirecto_total = :costo_indirecto_total,
                costo_financiero_total = :costo_financiero_total,
                otros_costos_total = :otros_costos_total,
                costo_total_proyecto = :costo_total_proyecto,
                ingresos_totales = :ingresos_totales,
                utilidad_proyecto = :utilidad_proyecto,
                margen_proyecto = :margen_proyecto,
                tasa_descuento = :tasa_descuento,
                tasa_objetivo = :tasa_objetivo,
                plazo_meses = :plazo_meses,
                observaciones = :observaciones
                WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':activo_id' => $proyecto['activo_id'] ?? null,
                ':nombre' => $proyecto['nombre'] ?? '',
                ':tipo_proyecto' => $proyecto['tipo_proyecto'] ?? 'desarrollo_residencial',
                ':uso_principal' => $proyecto['uso_principal'] ?? null,
                ':ciudad' => $proyecto['ciudad'] ?? null,
                ':sector' => $proyecto['sector'] ?? null,
                ':estado' => $proyecto['estado'] ?? 'analisis',
                ':fecha_analisis' => $proyecto['fecha_analisis'] ?? null,
                ':responsable' => $proyecto['responsable'] ?? null,
                ':escenario' => $proyecto['escenario'] ?? 'esperado',
                ':area_lote' => $proyecto['area_lote'] ?? 0,
                ':area_construible' => $proyecto['area_construible'] ?? 0,
                ':area_vendible' => $proyecto['area_vendible'] ?? 0,
                ':area_rentable' => $proyecto['area_rentable'] ?? 0,
                ':valor_terreno' => $proyecto['valor_terreno'] ?? 0,
                ':costo_demolicion' => $proyecto['costo_demolicion'] ?? 0,
                ':costo_adecuacion_inicial' => $proyecto['costo_adecuacion_inicial'] ?? 0,
                ':costo_directo_total' => $proyecto['costo_directo_total'] ?? 0,
                ':costo_indirecto_total' => $proyecto['costo_indirecto_total'] ?? 0,
                ':costo_financiero_total' => $proyecto['costo_financiero_total'] ?? 0,
                ':otros_costos_total' => $proyecto['otros_costos_total'] ?? 0,
                ':costo_total_proyecto' => $proyecto['costo_total_proyecto'] ?? 0,
                ':ingresos_totales' => $proyecto['ingresos_totales'] ?? 0,
                ':utilidad_proyecto' => $proyecto['utilidad_proyecto'] ?? 0,
                ':margen_proyecto' => $proyecto['margen_proyecto'] ?? 0,
                ':tasa_descuento' => $proyecto['tasa_descuento'] ?? 0.12,
                ':tasa_objetivo' => $proyecto['tasa_objetivo'] ?? 0.18,
                ':plazo_meses' => $proyecto['plazo_meses'] ?? 0,
                ':observaciones' => $proyecto['observaciones'] ?? null,
                ':id' => $proyectoId,
            ]);

            $this->limpiarDetalleProyecto($proyectoId);
            $this->saveTipologias($proyectoId, $tipologias);
            $this->saveCostos($proyectoId, $costos);
            $this->saveCronograma($proyectoId, $cronograma);
            $this->saveCapitulosProyecto($proyectoId, $proyecto);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_costos_directos', $costosDirectos);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_costos_indirectos', $costosIndirectos);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_costos_financieros', $costosFinancieros);
            $this->saveDetalleCostosPorTabla($proyectoId, 'proyecto_otros_costos', $otrosCostosDetalle);
            $this->saveIngresosDetalle($proyectoId, $ingresosDetalle);
            $this->saveRiesgosDetalle($proyectoId, $riesgosDetalle);
            $this->recalcularIndicadores($proyectoId);
            $this->guardarResultadosProyecto($proyectoId);

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function deleteProyecto(int $proyectoId): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM proyectos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $proyectoId]);

        return $stmt->rowCount() > 0;
    }

    private function limpiarDetalleProyecto(int $proyectoId): void
    {
        $tablas = [
            'proyecto_tipologias',
            'proyecto_costos_detalle',
            'proyecto_cronograma',
            'proyecto_capitulos',
            'proyecto_costos_directos',
            'proyecto_costos_indirectos',
            'proyecto_costos_financieros',
            'proyecto_otros_costos',
            'proyecto_ingresos',
            'proyecto_riesgos',
            'proyecto_resultados',
        ];

        foreach ($tablas as $tabla) {
            if (!$this->tablaExiste($tabla)) {
                continue;
            }
            $stmt = $this->pdo->prepare("DELETE FROM {$tabla} WHERE proyecto_id = :id");
            $stmt->execute([':id' => $proyectoId]);
        }
    }

    private function saveTipologias(int $proyectoId, array $tipologias): void
    {
        if (!$tipologias) return;
        $sql = "INSERT INTO proyecto_tipologias (proyecto_id, tipo_unidad, cantidad, area_unidad, area_total, precio_unitario, precio_m2, ingreso_total)
                VALUES (:proyecto_id, :tipo_unidad, :cantidad, :area_unidad, :area_total, :precio_unitario, :precio_m2, :ingreso_total)";
        $stmt = $this->pdo->prepare($sql);
        foreach ($tipologias as $tipologia) {
            $cantidad = (int)($tipologia['cantidad'] ?? 0);
            $areaUnidad = (float)($tipologia['area_unidad'] ?? 0);
            $precioUnitario = (float)($tipologia['precio_unitario'] ?? 0);
            $precioM2 = (float)($tipologia['precio_m2'] ?? 0);
            if ($precioUnitario <= 0 && $precioM2 > 0) {
                $precioUnitario = $areaUnidad * $precioM2;
            }
            $areaTotal = array_key_exists('area_total', $tipologia)
                ? (float)($tipologia['area_total'] ?? 0)
                : ($cantidad * $areaUnidad);
            $ingresoTotal = array_key_exists('ingreso_total', $tipologia)
                ? (float)($tipologia['ingreso_total'] ?? 0)
                : ($cantidad * $precioUnitario);

            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':tipo_unidad' => $tipologia['tipo_unidad'] ?? 'unidad',
                ':cantidad' => $cantidad,
                ':area_unidad' => $areaUnidad,
                ':area_total' => round($areaTotal, 2),
                ':precio_unitario' => round($precioUnitario, 2),
                ':precio_m2' => round($precioM2, 2),
                ':ingreso_total' => round($ingresoTotal, 2),
            ]);
        }
    }

    private function saveCostos(int $proyectoId, array $costos): void
    {
        if (!$costos) return;
        $sql = "INSERT INTO proyecto_costos_detalle (proyecto_id, categoria, subcategoria, nombre, valor, periodicidad, observacion)
                VALUES (:proyecto_id, :categoria, :subcategoria, :nombre, :valor, :periodicidad, :observacion)";
        $stmt = $this->pdo->prepare($sql);
        foreach ($costos as $costo) {
            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':categoria' => $costo['categoria'] ?? 'otro',
                ':subcategoria' => $costo['subcategoria'] ?? null,
                ':nombre' => $costo['nombre'] ?? 'rubro',
                ':valor' => $costo['valor'] ?? 0,
                ':periodicidad' => $costo['periodicidad'] ?? null,
                ':observacion' => $costo['observacion'] ?? null,
            ]);
        }
    }

    private function saveCronograma(int $proyectoId, array $cronograma): void
    {
        if (!$cronograma) return;
        $sql = "INSERT INTO proyecto_cronograma (proyecto_id, periodo, fecha_periodo, actividad, ingreso, egreso, flujo_neto, flujo_descuento)
                VALUES (:proyecto_id, :periodo, :fecha_periodo, :actividad, :ingreso, :egreso, :flujo_neto, :flujo_descuento)";
        $stmt = $this->pdo->prepare($sql);
        foreach ($cronograma as $fila) {
            $flujo = ((float)($fila['ingreso'] ?? 0)) - ((float)($fila['egreso'] ?? 0));
            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':periodo' => $fila['periodo'] ?? 0,
                ':fecha_periodo' => $fila['fecha_periodo'] ?? null,
                ':actividad' => $fila['actividad'] ?? null,
                ':ingreso' => $fila['ingreso'] ?? 0,
                ':egreso' => $fila['egreso'] ?? 0,
                ':flujo_neto' => $flujo,
                ':flujo_descuento' => 0,
            ]);
        }
    }

    private function saveCapitulosProyecto(int $proyectoId, array $data): void
    {
        if (!$this->tablaExiste('proyecto_capitulos')) {
            return;
        }

        $this->asegurarColumnasCapitulosExtendidas();

        $columnas = self::CAPITULO_COLUMNS;
        $insertCols = implode(', ', array_merge(['proyecto_id'], $columnas));
        $insertVals = implode(', ', array_map(static fn(string $c): string => ':' . $c, array_merge(['proyecto_id'], $columnas)));
        $updates = implode(', ', array_map(static fn(string $c): string => $c . ' = VALUES(' . $c . ')', $columnas));

        $sql = "INSERT INTO proyecto_capitulos ({$insertCols}) VALUES ({$insertVals}) ON DUPLICATE KEY UPDATE {$updates}";
        $stmt = $this->pdo->prepare($sql);

        $bind = [':proyecto_id' => $proyectoId];
        foreach ($columnas as $columna) {
            $bind[':' . $columna] = $this->normalizeCapituloValue($columna, $data[$columna] ?? null);
        }

        $stmt->execute($bind);
    }

    private function normalizeCapituloValue(string $columna, mixed $valor): mixed
    {
        if (in_array($columna, self::CAPITULO_BOOL_COLUMNS, true)) {
            return $valor ? 1 : 0;
        }

        if (in_array($columna, self::CAPITULO_INT_COLUMNS, true)) {
            return (int)($valor ?? 0);
        }

        if (in_array($columna, self::CAPITULO_DECIMAL_COLUMNS, true)) {
            return round((float)($valor ?? 0), 8);
        }

        if (in_array($columna, self::CAPITULO_DATE_COLUMNS, true)) {
            $texto = trim((string)($valor ?? ''));
            return $texto === '' ? null : $texto;
        }

        $texto = trim((string)($valor ?? ''));
        return $texto === '' ? null : $texto;
    }

    private function getCapitulosProyecto(int $proyectoId): array
    {
        if (!$this->tablaExiste('proyecto_capitulos')) {
            return [];
        }

        $this->asegurarColumnasCapitulosExtendidas();

        $cols = implode(', ', self::CAPITULO_COLUMNS);
        $stmt = $this->pdo->prepare("SELECT {$cols} FROM proyecto_capitulos WHERE proyecto_id = :id LIMIT 1");
        $stmt->execute([':id' => $proyectoId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? [] : $fila;
    }

    private function asegurarColumnasCapitulosExtendidas(): void
    {
        $columnas = [
            'valor_construccion_existente' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'valor_catastral_total' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'valor_comercial_inmueble' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'tipo_base_calculo_juridico' => 'VARCHAR(80) NULL',
            'base_calculo_juridico' => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
            'pot_fuente_normativa' => 'VARCHAR(180) NULL',
            'pot_fecha_consulta' => 'DATE NULL',
            'pot_tratamiento_zona' => 'VARCHAR(180) NULL',
            'pot_uso_actual_inmueble' => 'VARCHAR(180) NULL',
            'pot_uso_propuesto' => 'VARCHAR(180) NULL',
            'pot_compatibilidad_uso' => 'VARCHAR(80) NULL',
            'pot_usos_permitidos_detalle' => 'LONGTEXT NULL',
            'pot_usos_condicionados_detalle' => 'LONGTEXT NULL',
            'pot_usos_no_permitidos' => 'LONGTEXT NULL',
            'pot_norma_edificabilidad' => 'LONGTEXT NULL',
            'pot_restricciones_afectaciones' => 'LONGTEXT NULL',
            'pot_potencial_aprovechamiento' => 'LONGTEXT NULL',
            'pot_tramites_requeridos' => 'LONGTEXT NULL',
            'pot_impacto_financiero' => 'LONGTEXT NULL',
            'pot_conclusion_analista' => 'LONGTEXT NULL',
            'programa_areas_json' => 'LONGTEXT NULL',
            'amenidades_detalle_json' => 'LONGTEXT NULL',
            'planos_generales_json' => 'LONGTEXT NULL',
            'costos_directos_insumos_json' => 'LONGTEXT NULL',
            'presupuesto_capitulos_json' => 'LONGTEXT NULL',
            'apu_presupuesto_json' => 'LONGTEXT NULL',
        ];

        $db = (string)$this->pdo->query('SELECT DATABASE()')->fetchColumn();
        foreach ($columnas as $columna => $definicion) {
            $stmt = $this->pdo->prepare('SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = "proyecto_capitulos" AND COLUMN_NAME = :columna LIMIT 1');
            $stmt->execute([':schema' => $db, ':columna' => $columna]);
            $tipoActual = $stmt->fetchColumn();
            if ($tipoActual === false) {
                $this->pdo->exec('ALTER TABLE proyecto_capitulos ADD COLUMN ' . $columna . ' ' . $definicion);
                continue;
            }

            if (in_array($columna, ['pot_usos_permitidos_detalle', 'pot_usos_condicionados_detalle', 'pot_usos_no_permitidos', 'pot_norma_edificabilidad', 'pot_restricciones_afectaciones', 'pot_potencial_aprovechamiento', 'pot_tramites_requeridos', 'pot_impacto_financiero', 'pot_conclusion_analista', 'programa_areas_json', 'amenidades_detalle_json', 'planos_generales_json', 'costos_directos_insumos_json', 'presupuesto_capitulos_json', 'apu_presupuesto_json'], true) && strtolower((string)$tipoActual) !== 'longtext') {
                $this->pdo->exec('ALTER TABLE proyecto_capitulos MODIFY COLUMN ' . $columna . ' LONGTEXT NULL');
            }
        }
    }

    private function saveDetalleCostosPorTabla(int $proyectoId, string $tabla, array $rows): void
    {
        $permitidas = ['proyecto_costos_directos', 'proyecto_costos_indirectos', 'proyecto_costos_financieros', 'proyecto_otros_costos'];
        if (!in_array($tabla, $permitidas, true)) {
            throw new InvalidArgumentException('Tabla de costos no permitida: ' . $tabla);
        }
        if (!$this->tablaExiste($tabla)) {
            return;
        }

        if ($rows === []) {
            return;
        }

        $sql = "INSERT INTO {$tabla} (proyecto_id, subcategoria, nombre, valor, periodicidad, observacion)
                VALUES (:proyecto_id, :subcategoria, :nombre, :valor, :periodicidad, :observacion)";
        $stmt = $this->pdo->prepare($sql);

        foreach ($rows as $row) {
            $nombre = trim((string)($row['nombre'] ?? ''));
            $valor = round((float)($row['valor'] ?? 0), 2);
            if ($nombre === '' && $valor <= 0) {
                continue;
            }

            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':subcategoria' => ($txt = trim((string)($row['subcategoria'] ?? ''))) === '' ? null : $txt,
                ':nombre' => $nombre === '' ? 'rubro' : $nombre,
                ':valor' => $valor,
                ':periodicidad' => ($txt = trim((string)($row['periodicidad'] ?? ''))) === '' ? null : $txt,
                ':observacion' => ($txt = trim((string)($row['observacion'] ?? ''))) === '' ? null : $txt,
            ]);
        }
    }

    private function getCostosDesdeTabla(int $proyectoId, string $tabla): array
    {
        $permitidas = ['proyecto_costos_directos', 'proyecto_costos_indirectos', 'proyecto_costos_financieros', 'proyecto_otros_costos'];
        if (!in_array($tabla, $permitidas, true)) {
            return [];
        }
        if (!$this->tablaExiste($tabla)) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM {$tabla} WHERE proyecto_id = :id ORDER BY id ASC");
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function saveIngresosDetalle(int $proyectoId, array $rows): void
    {
        if (!$this->tablaExiste('proyecto_ingresos')) {
            return;
        }

        if ($rows === []) {
            return;
        }

        $sql = "INSERT INTO proyecto_ingresos (
                    proyecto_id, tipo_ingreso, unidad, cantidad, area, precio_unitario, precio_m2, ingreso_total
                ) VALUES (
                    :proyecto_id, :tipo_ingreso, :unidad, :cantidad, :area, :precio_unitario, :precio_m2, :ingreso_total
                )";
        $stmt = $this->pdo->prepare($sql);

        foreach ($rows as $row) {
            $tipoIngreso = trim((string)($row['tipo_ingreso'] ?? ''));
            $unidad = trim((string)($row['unidad'] ?? ''));
            $cantidad = (int)($row['cantidad'] ?? 0);
            $area = round((float)($row['area'] ?? 0), 2);
            $precioUnitario = round((float)($row['precio_unitario'] ?? 0), 2);
            $precioM2 = round((float)($row['precio_m2'] ?? 0), 2);
            if ($precioUnitario <= 0 && $precioM2 > 0 && $area > 0) {
                $precioUnitario = round($precioM2 * $area, 2);
            }
            $ingresoTotal = round((float)($row['ingreso_total'] ?? 0), 2);
            if ($ingresoTotal <= 0 && $cantidad > 0 && $precioUnitario > 0) {
                $ingresoTotal = round($cantidad * $precioUnitario, 2);
            }

            if ($tipoIngreso === '' && $unidad === '' && $ingresoTotal <= 0) {
                continue;
            }

            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':tipo_ingreso' => $tipoIngreso === '' ? 'otro' : $tipoIngreso,
                ':unidad' => $unidad === '' ? null : $unidad,
                ':cantidad' => $cantidad,
                ':area' => $area,
                ':precio_unitario' => $precioUnitario,
                ':precio_m2' => $precioM2,
                ':ingreso_total' => $ingresoTotal,
            ]);
        }
    }

    private function getIngresosDetalle(int $proyectoId): array
    {
        if (!$this->tablaExiste('proyecto_ingresos')) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM proyecto_ingresos WHERE proyecto_id = :id ORDER BY id ASC");
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function saveRiesgosDetalle(int $proyectoId, array $rows): void
    {
        if (!$this->tablaExiste('proyecto_riesgos')) {
            return;
        }

        if ($rows === []) {
            return;
        }

        $sql = "INSERT INTO proyecto_riesgos (proyecto_id, tipo_riesgo, severidad, plan_mitigacion, observaciones)
                VALUES (:proyecto_id, :tipo_riesgo, :severidad, :plan_mitigacion, :observaciones)";
        $stmt = $this->pdo->prepare($sql);

        foreach ($rows as $row) {
            $tipoRiesgo = trim((string)($row['tipo_riesgo'] ?? ''));
            $severidad = strtolower(trim((string)($row['severidad'] ?? 'media')));
            if (!in_array($severidad, ['baja', 'media', 'alta'], true)) {
                $severidad = 'media';
            }

            $planMitigacion = trim((string)($row['plan_mitigacion'] ?? ''));
            $observaciones = trim((string)($row['observaciones'] ?? ''));

            if ($tipoRiesgo === '' && $planMitigacion === '' && $observaciones === '') {
                continue;
            }

            $stmt->execute([
                ':proyecto_id' => $proyectoId,
                ':tipo_riesgo' => $tipoRiesgo === '' ? 'operativo' : $tipoRiesgo,
                ':severidad' => $severidad,
                ':plan_mitigacion' => $planMitigacion === '' ? null : $planMitigacion,
                ':observaciones' => $observaciones === '' ? null : $observaciones,
            ]);
        }
    }

    private function getRiesgosDetalle(int $proyectoId): array
    {
        if (!$this->tablaExiste('proyecto_riesgos')) {
            return [];
        }

        $stmt = $this->pdo->prepare("SELECT * FROM proyecto_riesgos WHERE proyecto_id = :id ORDER BY id ASC");
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function guardarResultadosProyecto(int $proyectoId): void
    {
        if (!$this->tablaExiste('proyecto_resultados')) {
            return;
        }

        $stmt = $this->pdo->prepare("SELECT costo_total_proyecto, ingresos_totales, utilidad_proyecto, margen_proyecto, tir, vpn, payback_meses, tasa_objetivo
                                     FROM proyectos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $proyectoId]);
        $proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($proyecto === false) {
            return;
        }

        $costoTotal = round((float)($proyecto['costo_total_proyecto'] ?? 0), 2);
        $ingresosTotales = round((float)($proyecto['ingresos_totales'] ?? 0), 2);
        $utilidadBruta = round((float)($proyecto['utilidad_proyecto'] ?? 0), 2);
        $utilidadNeta = $utilidadBruta;
        $margen = round((float)($proyecto['margen_proyecto'] ?? 0), 8);
        $tir = round((float)($proyecto['tir'] ?? 0), 8);
        $vpn = round((float)($proyecto['vpn'] ?? 0), 2);
        $paybackMeses = ($proyecto['payback_meses'] ?? null) === null ? null : (int)$proyecto['payback_meses'];
        $tasaObjetivo = round((float)($proyecto['tasa_objetivo'] ?? 0), 8);

        $puntoEquilibrio = $ingresosTotales > 0 ? round($costoTotal / $ingresosTotales, 8) : 0.0;
        $indicadorViabilidad = 'sin_datos';
        if ($ingresosTotales > 0) {
            if ($utilidadNeta <= 0) {
                $indicadorViabilidad = 'no_viable';
            } elseif ($tir < $tasaObjetivo) {
                $indicadorViabilidad = 'margen_insuficiente';
            } else {
                $indicadorViabilidad = 'viable';
            }
        }

        $sql = "INSERT INTO proyecto_resultados (
                    proyecto_id, costo_total_proyecto, inversion_total, ingresos_totales,
                    utilidad_bruta, utilidad_neta, margen, tir, vpn, payback_meses,
                    punto_equilibrio, indicador_viabilidad
                ) VALUES (
                    :proyecto_id, :costo_total_proyecto, :inversion_total, :ingresos_totales,
                    :utilidad_bruta, :utilidad_neta, :margen, :tir, :vpn, :payback_meses,
                    :punto_equilibrio, :indicador_viabilidad
                ) ON DUPLICATE KEY UPDATE
                    costo_total_proyecto = VALUES(costo_total_proyecto),
                    inversion_total = VALUES(inversion_total),
                    ingresos_totales = VALUES(ingresos_totales),
                    utilidad_bruta = VALUES(utilidad_bruta),
                    utilidad_neta = VALUES(utilidad_neta),
                    margen = VALUES(margen),
                    tir = VALUES(tir),
                    vpn = VALUES(vpn),
                    payback_meses = VALUES(payback_meses),
                    punto_equilibrio = VALUES(punto_equilibrio),
                    indicador_viabilidad = VALUES(indicador_viabilidad)";
        $stmtGuardar = $this->pdo->prepare($sql);
        $stmtGuardar->execute([
            ':proyecto_id' => $proyectoId,
            ':costo_total_proyecto' => $costoTotal,
            ':inversion_total' => $costoTotal,
            ':ingresos_totales' => $ingresosTotales,
            ':utilidad_bruta' => $utilidadBruta,
            ':utilidad_neta' => $utilidadNeta,
            ':margen' => $margen,
            ':tir' => $tir,
            ':vpn' => $vpn,
            ':payback_meses' => $paybackMeses,
            ':punto_equilibrio' => $puntoEquilibrio,
            ':indicador_viabilidad' => $indicadorViabilidad,
        ]);
    }

    private function getResultadosProyecto(int $proyectoId): ?array
    {
        if (!$this->tablaExiste('proyecto_resultados')) {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM proyecto_resultados WHERE proyecto_id = :id LIMIT 1");
        $stmt->execute([':id' => $proyectoId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function getProyectoById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM proyectos WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$proyecto) return null;
        $capitulos = $this->getCapitulosProyecto($id);
        if ($capitulos !== []) {
            $proyecto = array_merge($proyecto, $capitulos);
        }
        $proyecto['tipologias'] = $this->getTipologias($id);
        $proyecto['costos'] = $this->getCostos($id);
        $proyecto['cronograma'] = $this->getCronograma($id);
        $proyecto['costos_directos'] = $this->getCostosDesdeTabla($id, 'proyecto_costos_directos');
        $proyecto['costos_indirectos'] = $this->getCostosDesdeTabla($id, 'proyecto_costos_indirectos');
        $proyecto['costos_financieros'] = $this->getCostosDesdeTabla($id, 'proyecto_costos_financieros');
        $proyecto['otros_costos_detalle'] = $this->getCostosDesdeTabla($id, 'proyecto_otros_costos');
        $proyecto['ingresos_detalle'] = $this->getIngresosDetalle($id);
        $proyecto['riesgos_detalle'] = $this->getRiesgosDetalle($id);
        $proyecto['resultados_detalle'] = $this->getResultadosProyecto($id);
        $proyecto['residual'] = $this->residualPorProyecto($id);
        return $proyecto;
    }

    public function getAllProyectos(): array
    {
        $tieneCapitulos = $this->tablaExiste('proyecto_capitulos');
        $valorConstruccionSelect = $tieneCapitulos && $this->columnaExiste('proyecto_capitulos', 'valor_construccion_existente')
            ? 'COALESCE(pc.valor_construccion_existente, 0) AS valor_construccion_existente'
            : '0 AS valor_construccion_existente';
        $joinCapitulos = $tieneCapitulos
            ? ' LEFT JOIN proyecto_capitulos pc ON pc.proyecto_id = p.id'
            : '';

        $stmt = $this->pdo->query("SELECT p.id, p.nombre, p.tipo_proyecto, p.uso_principal, p.ciudad, p.estado,
            p.area_lote, p.area_construible, p.area_vendible, p.area_rentable,
            p.valor_terreno, {$valorConstruccionSelect},
            p.costo_directo_total, p.costo_indirecto_total, p.costo_financiero_total, p.otros_costos_total,
            p.ingresos_totales, p.costo_total_proyecto, p.utilidad_proyecto, p.margen_proyecto,
            p.tir, p.vpn, p.payback_meses, p.created_at, p.updated_at
            FROM proyectos p
            {$joinCapitulos}
            ORDER BY p.id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTipologias(int $proyectoId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM proyecto_tipologias WHERE proyecto_id = :id ORDER BY id ASC");
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCostos(int $proyectoId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM proyecto_costos_detalle WHERE proyecto_id = :id ORDER BY categoria, id ASC");
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCronograma(int $proyectoId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM proyecto_cronograma WHERE proyecto_id = :id ORDER BY periodo ASC");
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recalcularIndicadores(int $proyectoId): array
    {
        $proyecto = $this->getProyectoById($proyectoId);
        if (!$proyecto) throw new RuntimeException("Proyecto no encontrado");
        $cronograma = $proyecto['cronograma'] ?? [];
        $flujos = ProyectoCalculator::construirFlujosBasicos($cronograma);
        if (!$flujos) $flujos = [-(float)$proyecto['costo_total_proyecto'], (float)$proyecto['ingresos_totales']];
        $tasa = (float)($proyecto['tasa_descuento'] ?? 0.12);
        $vpn = ProyectoCalculator::calcularVPN($flujos, $tasa);
        $tir = ProyectoCalculator::calcularTIR($flujos);
        $payback = ProyectoCalculator::calcularPaybackMeses($flujos);
        $sql = "UPDATE proyectos SET vpn = :vpn, tir = :tir, payback_meses = :payback WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':vpn' => $vpn, ':tir' => $tir, ':payback' => $payback, ':id' => $proyectoId]);
        return ['vpn' => $vpn, 'tir' => $tir, 'payback_meses' => $payback];
    }

    public function saveResidual(int $proyectoId, array $payload): int
    {
        $this->pdo->beginTransaction();
        try {
            $proyecto = $this->getProyectoById($proyectoId);
            if (!$proyecto) throw new RuntimeException('Proyecto no encontrado para residual');

            $payload['proyecto_id'] = $proyectoId;
            $payload['area_lote'] = $payload['area_lote'] ?? $proyecto['area_lote'] ?? 0;
            $payload['area_vendible'] = $payload['area_vendible'] ?? $proyecto['area_vendible'] ?? 0;
            $payload['total_ingresos'] = $payload['total_ingresos'] ?? $proyecto['ingresos_totales'] ?? 0;
            $payload['costo_directo_total'] = $payload['costo_directo_total'] ?? $proyecto['costo_directo_total'] ?? 0;
            $payload['costo_indirecto_total'] = $payload['costo_indirecto_total'] ?? $proyecto['costo_indirecto_total'] ?? 0;
            $payload['costo_financiero_total'] = $payload['costo_financiero_total'] ?? $proyecto['costo_financiero_total'] ?? 0;
            $payload['otros_costos_total'] = $payload['otros_costos_total'] ?? $proyecto['otros_costos_total'] ?? 0;
            $payload['costo_total_proyecto'] = ($payload['costo_directo_total'] ?? 0) + ($payload['costo_indirecto_total'] ?? 0) + ($payload['costo_financiero_total'] ?? 0) + ($payload['otros_costos_total'] ?? 0);
            $payload['tasa_descuento'] = $payload['tasa_descuento'] ?? $proyecto['tasa_descuento'] ?? 0.12;

            if (($payload['tipo_calculo'] ?? 'estatico') === 'dinamico') {
                $flujos = ProyectoCalculator::construirFlujosBasicos($this->getCronograma($proyectoId));
                $resultado = ProyectoCalculator::calcularResidualDinamico($payload, $flujos);
            } else {
                $resultado = ProyectoCalculator::calcularResidualEstatico($payload);
            }

            $payload = array_merge($payload, $resultado);

            $sql = "INSERT INTO residual_valoraciones (
                proyecto_id, fecha_analisis, analista, tipo_calculo, objetivo_estudio, escenario,
                area_lote, area_vendible, total_ingresos, costo_directo_total, costo_indirecto_total,
                costo_financiero_total, otros_costos_total, costo_total_proyecto,
                tipo_utilidad, porcentaje_utilidad, utilidad_promotor,
                tasa_descuento, valor_residual_total, valor_residual_m2,
                valor_comercial_referencia, diferencia_vs_mercado, indicador_viabilidad, observaciones
            ) VALUES (
                :proyecto_id, :fecha_analisis, :analista, :tipo_calculo, :objetivo_estudio, :escenario,
                :area_lote, :area_vendible, :total_ingresos, :costo_directo_total, :costo_indirecto_total,
                :costo_financiero_total, :otros_costos_total, :costo_total_proyecto,
                :tipo_utilidad, :porcentaje_utilidad, :utilidad_promotor,
                :tasa_descuento, :valor_residual_total, :valor_residual_m2,
                :valor_comercial_referencia, :diferencia_vs_mercado, :indicador_viabilidad, :observaciones
            )";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':proyecto_id' => $payload['proyecto_id'],
                ':fecha_analisis' => $payload['fecha_analisis'] ?? null,
                ':analista' => $payload['analista'] ?? null,
                ':tipo_calculo' => $payload['tipo_calculo'] ?? 'estatico',
                ':objetivo_estudio' => $payload['objetivo_estudio'] ?? null,
                ':escenario' => $payload['escenario'] ?? 'esperado',
                ':area_lote' => $payload['area_lote'] ?? 0,
                ':area_vendible' => $payload['area_vendible'] ?? 0,
                ':total_ingresos' => $payload['total_ingresos'] ?? 0,
                ':costo_directo_total' => $payload['costo_directo_total'] ?? 0,
                ':costo_indirecto_total' => $payload['costo_indirecto_total'] ?? 0,
                ':costo_financiero_total' => $payload['costo_financiero_total'] ?? 0,
                ':otros_costos_total' => $payload['otros_costos_total'] ?? 0,
                ':costo_total_proyecto' => $payload['costo_total_proyecto'] ?? 0,
                ':tipo_utilidad' => $payload['tipo_utilidad'] ?? 'sobre_ventas',
                ':porcentaje_utilidad' => $payload['porcentaje_utilidad'] ?? 0.18,
                ':utilidad_promotor' => $payload['utilidad_promotor'] ?? 0,
                ':tasa_descuento' => $payload['tasa_descuento'] ?? 0.12,
                ':valor_residual_total' => $payload['valor_residual_total'] ?? 0,
                ':valor_residual_m2' => $payload['valor_residual_m2'] ?? 0,
                ':valor_comercial_referencia' => $payload['valor_comercial_referencia'] ?? 0,
                ':diferencia_vs_mercado' => $payload['diferencia_vs_mercado'] ?? 0,
                ':indicador_viabilidad' => $payload['indicador_viabilidad'] ?? 'sin_referencia',
                ':observaciones' => $payload['observaciones'] ?? null,
            ]);
            $residualId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $residualId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function residualPorProyecto(int $proyectoId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM residual_valoraciones WHERE proyecto_id = :id ORDER BY id DESC LIMIT 1");
        $stmt->execute([':id' => $proyectoId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    // Alias de compatibilidad (plantilla v2)
    public function all(): array
    {
        return $this->getAllProyectos();
    }

    public function find(int $id): ?array
    {
        return $this->getProyectoById($id);
    }

    public function create(array $proyecto, array $tipologias = [], array $costos = [], array $cronograma = []): int
    {
        return $this->saveProyecto($proyecto, $tipologias, $costos, $cronograma);
    }

    public function update(int $proyectoId, array $proyecto, array $tipologias = [], array $costos = [], array $cronograma = []): bool
    {
        return $this->updateProyecto($proyectoId, $proyecto, $tipologias, $costos, $cronograma);
    }

    public function delete(int $proyectoId): bool
    {
        return $this->deleteProyecto($proyectoId);
    }

    public function tipologias(int $proyectoId): array
    {
        return $this->getTipologias($proyectoId);
    }

    public function costos(int $proyectoId): array
    {
        return $this->getCostos($proyectoId);
    }

    public function cronograma(int $proyectoId): array
    {
        return $this->getCronograma($proyectoId);
    }

    public function recalcular(int $proyectoId): array
    {
        return $this->recalcularIndicadores($proyectoId);
    }

    public function crearResidual(int $proyectoId, array $payload): int
    {
        return $this->saveResidual($proyectoId, $payload);
    }
}
