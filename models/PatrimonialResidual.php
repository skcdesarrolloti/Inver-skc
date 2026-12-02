<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/ProyectoCalculator.php';

class PatrimonialResidual
{
    private PDO $db;
    private Proyecto $proyectoModel;
    private bool $tablasVerificadas = false;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
        $this->proyectoModel = new Proyecto($this->db);
        $this->asegurarTablas();
    }

    public function listarProyectosDisponibles(int $limite = 300): array
    {
        $limite = max(1, min(1000, $limite));
        $stmt = $this->db->query(
            "SELECT id, nombre, tipo_proyecto, ciudad, estado, ingresos_totales, costo_total_proyecto, utilidad_proyecto
             FROM proyectos ORDER BY id DESC LIMIT {$limite}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerProyectoFuente(int $proyectoId): ?array
    {
        return $proyectoId > 0 ? $this->proyectoModel->find($proyectoId) : null;
    }

    public function listarValoraciones(int $limite = 200): array
    {
        $limite = max(1, min(1000, $limite));
        $stmt = $this->db->query(
            "SELECT rv.id, rv.proyecto_id, p.nombre AS proyecto_nombre, rv.fecha_analisis, rv.tipo_calculo, rv.escenario_base,
                    rv.valor_residual_total, rv.valor_residual_m2, rv.valor_comercial_referencia, rv.diferencia_residual_vs_mercado,
                    rv.indicador_viabilidad, rv.created_at
             FROM patrimonial_residual_valoraciones rv
             LEFT JOIN proyectos p ON p.id = rv.proyecto_id
             ORDER BY rv.id DESC LIMIT {$limite}"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerValoracionCompleta(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT rv.*, p.nombre AS proyecto_nombre
             FROM patrimonial_residual_valoraciones rv
             LEFT JOIN proyectos p ON p.id = rv.proyecto_id
             WHERE rv.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($fila === false) {
            return null;
        }

        $fila['tipologias'] = $this->cargarHijas('patrimonial_residual_tipologias', $id, 'id ASC');
        $fila['costos_detalle'] = $this->cargarHijas('patrimonial_residual_costos_detalle', $id, 'id ASC');
        $fila['escenarios'] = $this->cargarHijas('patrimonial_residual_escenarios', $id, 'id ASC');
        $fila['flujos'] = $this->cargarHijas('patrimonial_residual_flujos', $id, 'periodo ASC, id ASC');
        $fila['sensibilidad'] = $this->cargarHijas('patrimonial_residual_sensibilidad', $id, 'id ASC');
        return $fila;
    }

    public function crearValoracionDesdeProyecto(array $in, int $usuarioId = 0): int
    {
        $proyectoId = max(0, (int)numero_seguro($in['proyecto_id'] ?? 0));
        if ($proyectoId <= 0) {
            throw new RuntimeException('Selecciona un proyecto valido para Metodo Residual.');
        }

        $proyecto = $this->proyectoModel->find($proyectoId);
        if (!$proyecto) {
            throw new RuntimeException('No se encontro el proyecto origen.');
        }

        $tipoCalculo = $this->opt((string)($in['tipo_calculo'] ?? 'estatico'), ['estatico', 'dinamico'], 'estatico');
        $tipoUtilidad = $this->opt((string)($in['tipo_utilidad'] ?? 'sobre_ventas'), ['sobre_ventas', 'sobre_costos'], 'sobre_ventas');
        $escenarioBase = $this->opt((string)($in['escenario_base'] ?? 'esperado'), ['conservador', 'esperado', 'optimista'], 'esperado');
        $objetivo = $this->opt((string)($in['objetivo_estudio'] ?? 'viabilidad'), ['compra', 'negociacion', 'dictamen_privado', 'viabilidad', 'soporte_inversion'], 'viabilidad');

        $tasa = $this->tasa($this->num($in['tasa_descuento'] ?? ($proyecto['tasa_descuento'] ?? 0.12)));
        $pctUtil = $this->tasa($this->num($in['porcentaje_utilidad_promotor'] ?? ($in['porcentaje_utilidad'] ?? 0.18)));

        $tipologias = $this->rows($proyecto['tipologias'] ?? []);
        $costos = $this->rows($proyecto['costos'] ?? []);
        $cronograma = $this->rows($proyecto['cronograma'] ?? []);

        $ingresos = max(0.0, $this->num($in['total_ingresos_proyecto'] ?? ($proyecto['ingresos_totales'] ?? 0)));
        if ($ingresos <= 0.0) {
            foreach ($tipologias as $t) {
                $ingresos += max(0.0, $this->num($t['ingreso_total'] ?? 0));
            }
        }

        $costoDirecto = max(0.0, $this->num($in['costo_directo_total'] ?? ($proyecto['costo_directo_total'] ?? 0)));
        $costoIndirecto = max(0.0, $this->num($in['costo_indirecto_total'] ?? ($proyecto['costo_indirecto_total'] ?? 0)));
        $costoFinanciero = max(0.0, $this->num($in['costo_financiero_total'] ?? ($proyecto['costo_financiero_total'] ?? 0)));
        $otrosCostos = max(0.0, $this->num($in['otros_costos_total'] ?? ($proyecto['otros_costos_total'] ?? 0)));
        $costosTotales = round($costoDirecto + $costoIndirecto + $costoFinanciero + $otrosCostos, 2);

        $utilidad = $tipoUtilidad === 'sobre_costos'
            ? round($costosTotales * $pctUtil, 2)
            : round($ingresos * $pctUtil, 2);

        $areaLote = max(0.0, $this->num($in['area_lote'] ?? ($proyecto['area_lote'] ?? 0)));
        $areaVendible = max(0.0, $this->num($in['area_vendible'] ?? ($proyecto['area_vendible'] ?? 0)));
        $valorMercado = max(0.0, $this->num($in['valor_comercial_referencia'] ?? ($proyecto['valor_terreno'] ?? 0)));

        $flujos = $this->flujos($cronograma, $tasa);
        if ($flujos === []) {
            $flujos = [
                ['periodo' => 0, 'fecha_periodo' => null, 'ingreso' => 0.0, 'egreso' => $costosTotales, 'gasto_financiero' => 0.0, 'utilidad' => 0.0, 'flujo_neto' => -$costosTotales, 'flujo_descuento' => -$costosTotales],
                ['periodo' => 1, 'fecha_periodo' => null, 'ingreso' => $ingresos, 'egreso' => 0.0, 'gasto_financiero' => 0.0, 'utilidad' => 0.0, 'flujo_neto' => $ingresos, 'flujo_descuento' => round($ingresos / pow(1 + $tasa, 1), 2)],
            ];
        }
        $netos = array_map(static fn(array $f): float => (float)($f['flujo_neto'] ?? 0), $flujos);
        $vpn = round(ProyectoCalculator::calcularVPN($netos, $tasa), 2);

        $residual = $tipoCalculo === 'dinamico'
            ? round($vpn - $utilidad, 2)
            : round($ingresos - $costosTotales - $utilidad, 2);
        $residualM2 = $areaLote > 0 ? round($residual / $areaLote, 2) : 0.0;
        $residualAreaUtil = $areaVendible > 0 ? round($residual / $areaVendible, 2) : 0.0;
        $diferencia = round($residual - $valorMercado, 2);
        $pctDif = $valorMercado > 0 ? round($diferencia / $valorMercado, 6) : 0.0;

        $sens = $this->sensibilidad($residual, $ingresos, $costosTotales, $tasa, $pctUtil);
        usort($sens, static fn(array $a, array $b): int => abs((float)$b['impacto_residual']) <=> abs((float)$a['impacto_residual']));
        $variableCritica = (string)($sens[0]['variable'] ?? 'sin_datos');
        $elas = 0.0;
        if ($sens !== []) {
            foreach ($sens as $s) {
                $elas += abs((float)($s['elasticidad'] ?? 0));
            }
            $elas = round($elas / count($sens), 6);
        }

        $indicador = $this->indicador($residual, $valorMercado);
        $escenarios = $this->escenarios($residual, $ingresos, $costosTotales, $tasa);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO patrimonial_residual_valoraciones
                (proyecto_id, fecha_analisis, analista_responsable, tipo_calculo, objetivo_estudio, escenario_base, moneda,
                 area_lote, area_vendible, total_ingresos_proyecto,
                 costo_directo_total, costo_indirecto_total, costo_financiero_total, otros_costos_total, costo_total_proyecto,
                 tipo_utilidad, porcentaje_utilidad_promotor, utilidad_promotor_calculada, tasa_descuento,
                 vpn_proyecto_antes_terreno, valor_residual_total, valor_residual_m2, valor_residual_area_util,
                 valor_comercial_referencia, diferencia_residual_vs_mercado, porcentaje_diferencia,
                 indicador_viabilidad, variable_critica, elasticidad_residual,
                 metodologia_aplicada, supuestos_principales, limitaciones_estudio, fuente_informacion,
                 observaciones_periciales, conclusion_tecnica, creado_por)
                VALUES
                (:proyecto_id, :fecha_analisis, :analista_responsable, :tipo_calculo, :objetivo_estudio, :escenario_base, :moneda,
                 :area_lote, :area_vendible, :total_ingresos_proyecto,
                 :costo_directo_total, :costo_indirecto_total, :costo_financiero_total, :otros_costos_total, :costo_total_proyecto,
                 :tipo_utilidad, :porcentaje_utilidad_promotor, :utilidad_promotor_calculada, :tasa_descuento,
                 :vpn_proyecto_antes_terreno, :valor_residual_total, :valor_residual_m2, :valor_residual_area_util,
                 :valor_comercial_referencia, :diferencia_residual_vs_mercado, :porcentaje_diferencia,
                 :indicador_viabilidad, :variable_critica, :elasticidad_residual,
                 :metodologia_aplicada, :supuestos_principales, :limitaciones_estudio, :fuente_informacion,
                 :observaciones_periciales, :conclusion_tecnica, :creado_por)"
            );
            $stmt->execute([
                'proyecto_id' => $proyectoId,
                'fecha_analisis' => trim((string)($in['fecha_analisis'] ?? date('Y-m-d'))),
                'analista_responsable' => trim((string)($in['analista_responsable'] ?? ($in['analista'] ?? ''))),
                'tipo_calculo' => $tipoCalculo,
                'objetivo_estudio' => $objetivo,
                'escenario_base' => $escenarioBase,
                'moneda' => strtoupper(trim((string)($in['moneda'] ?? 'COP'))),
                'area_lote' => $areaLote,
                'area_vendible' => $areaVendible,
                'total_ingresos_proyecto' => $ingresos,
                'costo_directo_total' => $costoDirecto,
                'costo_indirecto_total' => $costoIndirecto,
                'costo_financiero_total' => $costoFinanciero,
                'otros_costos_total' => $otrosCostos,
                'costo_total_proyecto' => $costosTotales,
                'tipo_utilidad' => $tipoUtilidad,
                'porcentaje_utilidad_promotor' => $pctUtil,
                'utilidad_promotor_calculada' => $utilidad,
                'tasa_descuento' => $tasa,
                'vpn_proyecto_antes_terreno' => $vpn,
                'valor_residual_total' => $residual,
                'valor_residual_m2' => $residualM2,
                'valor_residual_area_util' => $residualAreaUtil,
                'valor_comercial_referencia' => $valorMercado,
                'diferencia_residual_vs_mercado' => $diferencia,
                'porcentaje_diferencia' => $pctDif,
                'indicador_viabilidad' => $indicador,
                'variable_critica' => $variableCritica,
                'elasticidad_residual' => $elas,
                'metodologia_aplicada' => trim((string)($in['metodologia_aplicada'] ?? 'Metodo residual estatico y dinamico.')),
                'supuestos_principales' => trim((string)($in['supuestos_principales'] ?? 'Insumos importados desde Proyectos.')),
                'limitaciones_estudio' => trim((string)($in['limitaciones_estudio'] ?? 'Dependiente de costos, ventas y cronograma.')),
                'fuente_informacion' => trim((string)($in['fuente_informacion'] ?? 'INVERSKC Proyectos + analista.')),
                'observaciones_periciales' => trim((string)($in['observaciones_periciales'] ?? '')),
                'conclusion_tecnica' => trim((string)($in['conclusion_tecnica'] ?? 'Residual calculado con interpretacion automatica.')),
                'creado_por' => $usuarioId > 0 ? $usuarioId : null,
            ]);
            $residualId = (int)$this->db->lastInsertId();

            $stmtTip = $this->db->prepare("INSERT INTO patrimonial_residual_tipologias (residual_id, tipo_unidad, cantidad, area_unidad, area_total, precio_unitario, precio_m2, ingreso_total) VALUES (:residual_id, :tipo_unidad, :cantidad, :area_unidad, :area_total, :precio_unitario, :precio_m2, :ingreso_total)");
            foreach ($tipologias as $t) {
                $stmtTip->execute([
                    'residual_id' => $residualId,
                    'tipo_unidad' => (string)($t['tipo_unidad'] ?? 'unidad'),
                    'cantidad' => max(0, (int)numero_seguro($t['cantidad'] ?? 0)),
                    'area_unidad' => max(0.0, $this->num($t['area_unidad'] ?? 0)),
                    'area_total' => max(0.0, $this->num($t['area_total'] ?? 0)),
                    'precio_unitario' => max(0.0, $this->num($t['precio_unitario'] ?? 0)),
                    'precio_m2' => max(0.0, $this->num($t['precio_m2'] ?? 0)),
                    'ingreso_total' => max(0.0, $this->num($t['ingreso_total'] ?? 0)),
                ]);
            }

            $stmtCost = $this->db->prepare("INSERT INTO patrimonial_residual_costos_detalle (residual_id, categoria, subcategoria, nombre, valor, periodicidad, observacion) VALUES (:residual_id, :categoria, :subcategoria, :nombre, :valor, :periodicidad, :observacion)");
            foreach ($costos as $c) {
                $stmtCost->execute([
                    'residual_id' => $residualId,
                    'categoria' => $this->opt((string)($c['categoria'] ?? 'otro'), ['directo', 'indirecto', 'financiero', 'otro'], 'otro'),
                    'subcategoria' => (string)($c['subcategoria'] ?? ''),
                    'nombre' => (string)($c['nombre'] ?? 'rubro'),
                    'valor' => max(0.0, $this->num($c['valor'] ?? 0)),
                    'periodicidad' => (string)($c['periodicidad'] ?? ''),
                    'observacion' => (string)($c['observacion'] ?? ''),
                ]);
            }

            $stmtFlu = $this->db->prepare("INSERT INTO patrimonial_residual_flujos (residual_id, periodo, fecha_periodo, ingreso, egreso, gasto_financiero, utilidad, flujo_neto, flujo_descuento) VALUES (:residual_id, :periodo, :fecha_periodo, :ingreso, :egreso, :gasto_financiero, :utilidad, :flujo_neto, :flujo_descuento)");
            foreach ($flujos as $f) {
                $stmtFlu->execute([
                    'residual_id' => $residualId,
                    'periodo' => max(0, (int)numero_seguro($f['periodo'] ?? 0)),
                    'fecha_periodo' => trim((string)($f['fecha_periodo'] ?? '')) !== '' ? trim((string)$f['fecha_periodo']) : null,
                    'ingreso' => $this->num($f['ingreso'] ?? 0),
                    'egreso' => $this->num($f['egreso'] ?? 0),
                    'gasto_financiero' => $this->num($f['gasto_financiero'] ?? 0),
                    'utilidad' => $this->num($f['utilidad'] ?? 0),
                    'flujo_neto' => $this->num($f['flujo_neto'] ?? 0),
                    'flujo_descuento' => $this->num($f['flujo_descuento'] ?? 0),
                ]);
            }

            $stmtEsc = $this->db->prepare("INSERT INTO patrimonial_residual_escenarios (residual_id, nombre_escenario, ajuste_ingresos, ajuste_costos, ajuste_velocidad_ventas, ajuste_precio, ajuste_tiempo, ajuste_tasa, valor_residual_resultado, indicador_viabilidad, observacion_riesgo) VALUES (:residual_id, :nombre_escenario, :ajuste_ingresos, :ajuste_costos, :ajuste_velocidad_ventas, :ajuste_precio, :ajuste_tiempo, :ajuste_tasa, :valor_residual_resultado, :indicador_viabilidad, :observacion_riesgo)");
            foreach ($escenarios as $e) {
                $stmtEsc->execute([
                    'residual_id' => $residualId,
                    'nombre_escenario' => (string)$e['nombre_escenario'],
                    'ajuste_ingresos' => (float)$e['ajuste_ingresos'],
                    'ajuste_costos' => (float)$e['ajuste_costos'],
                    'ajuste_velocidad_ventas' => (float)$e['ajuste_velocidad_ventas'],
                    'ajuste_precio' => (float)$e['ajuste_precio'],
                    'ajuste_tiempo' => (float)$e['ajuste_tiempo'],
                    'ajuste_tasa' => (float)$e['ajuste_tasa'],
                    'valor_residual_resultado' => (float)$e['valor_residual_resultado'],
                    'indicador_viabilidad' => (string)$e['indicador_viabilidad'],
                    'observacion_riesgo' => (string)$e['observacion_riesgo'],
                ]);
            }

            $stmtSen = $this->db->prepare("INSERT INTO patrimonial_residual_sensibilidad (residual_id, variable, valor_base, valor_bajo, valor_alto, impacto_residual, elasticidad) VALUES (:residual_id, :variable, :valor_base, :valor_bajo, :valor_alto, :impacto_residual, :elasticidad)");
            foreach ($sens as $s) {
                $stmtSen->execute([
                    'residual_id' => $residualId,
                    'variable' => (string)$s['variable'],
                    'valor_base' => (float)$s['valor_base'],
                    'valor_bajo' => (float)$s['valor_bajo'],
                    'valor_alto' => (float)$s['valor_alto'],
                    'impacto_residual' => (float)$s['impacto_residual'],
                    'elasticidad' => (float)$s['elasticidad'],
                ]);
            }

            $this->db->commit();
            return $residualId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function escenarios(float $baseResidual, float $ingresos, float $costos, float $tasa): array
    {
        $defs = [
            ['nombre_escenario' => 'conservador', 'ajuste_ingresos' => -0.08, 'ajuste_costos' => 0.10, 'ajuste_velocidad_ventas' => -0.10, 'ajuste_precio' => -0.05, 'ajuste_tiempo' => 0.12, 'ajuste_tasa' => 0.015, 'observacion_riesgo' => 'Escenario de estres.'],
            ['nombre_escenario' => 'esperado', 'ajuste_ingresos' => 0.00, 'ajuste_costos' => 0.00, 'ajuste_velocidad_ventas' => 0.00, 'ajuste_precio' => 0.00, 'ajuste_tiempo' => 0.00, 'ajuste_tasa' => 0.000, 'observacion_riesgo' => 'Escenario base.'],
            ['nombre_escenario' => 'optimista', 'ajuste_ingresos' => 0.06, 'ajuste_costos' => -0.05, 'ajuste_velocidad_ventas' => 0.08, 'ajuste_precio' => 0.03, 'ajuste_tiempo' => -0.10, 'ajuste_tasa' => -0.010, 'observacion_riesgo' => 'Escenario favorable.'],
        ];

        $out = [];
        foreach ($defs as $d) {
            $res = $baseResidual;
            $res += $ingresos * ((float)$d['ajuste_ingresos'] + (float)$d['ajuste_precio']);
            $res -= $costos * (float)$d['ajuste_costos'];
            $res -= $baseResidual * ((float)$d['ajuste_tasa'] / max($tasa, 0.0001));
            $res += $baseResidual * (float)$d['ajuste_velocidad_ventas'] * 0.5;
            $res -= $baseResidual * (float)$d['ajuste_tiempo'] * 0.4;
            $d['valor_residual_resultado'] = round($res, 2);
            $d['indicador_viabilidad'] = $res > 0 ? 'viable_condicionado' : 'no_viable';
            $out[] = $d;
        }
        return $out;
    }

    private function sensibilidad(float $base, float $ingresos, float $costos, float $tasa, float $pctUtilidad): array
    {
        $vars = [
            ['variable' => 'precio_venta', 'delta' => 0.10, 'impacto' => $ingresos * 0.10],
            ['variable' => 'costo_construccion', 'delta' => 0.10, 'impacto' => -$costos * 0.10],
            ['variable' => 'velocidad_comercial', 'delta' => 0.15, 'impacto' => $base * 0.12],
            ['variable' => 'tasa_descuento', 'delta' => 0.01, 'impacto' => -$base * (0.01 / max($tasa, 0.0001))],
            ['variable' => 'utilidad_promotor', 'delta' => 0.03, 'impacto' => -($ingresos + $costos) * 0.03 * max($pctUtilidad, 0.1)],
        ];

        $out = [];
        foreach ($vars as $v) {
            $impacto = (float)$v['impacto'];
            $bajo = $base - $impacto;
            $alto = $base + $impacto;
            $el = $base !== 0.0 ? (($alto - $bajo) / max(abs($base), 0.0001)) : 0.0;
            $out[] = [
                'variable' => (string)$v['variable'],
                'valor_base' => round($base, 2),
                'valor_bajo' => round($bajo, 2),
                'valor_alto' => round($alto, 2),
                'impacto_residual' => round(abs($impacto), 2),
                'elasticidad' => round($el, 6),
            ];
        }
        return $out;
    }

    private function flujos(array $cronograma, float $tasa): array
    {
        $out = [];
        foreach ($cronograma as $i => $f) {
            if (!is_array($f)) {
                continue;
            }
            $periodo = max(0, (int)numero_seguro($f['periodo'] ?? $i));
            $ing = max(0.0, $this->num($f['ingreso'] ?? 0));
            $egr = max(0.0, $this->num($f['egreso'] ?? 0));
            $fin = max(0.0, $this->num($f['gasto_financiero_periodo'] ?? 0));
            $uti = max(0.0, $this->num($f['utilidad_periodo'] ?? 0));
            $net = round($ing - $egr - $fin - $uti, 2);
            $out[] = [
                'periodo' => $periodo,
                'fecha_periodo' => trim((string)($f['fecha_periodo'] ?? '')) !== '' ? trim((string)$f['fecha_periodo']) : null,
                'ingreso' => $ing,
                'egreso' => $egr,
                'gasto_financiero' => $fin,
                'utilidad' => $uti,
                'flujo_neto' => $net,
                'flujo_descuento' => round($net / pow(1 + $tasa, $periodo), 2),
            ];
        }
        usort($out, static fn(array $a, array $b): int => (int)$a['periodo'] <=> (int)$b['periodo']);
        return $out;
    }

    private function indicador(float $residual, float $mercado): string
    {
        if ($residual <= 0) return 'no_viable';
        if ($mercado <= 0) return 'sin_referencia';
        if ($residual < $mercado) return 'no_soporta_precio';
        if ($residual > $mercado) return 'oportunidad_compra';
        return 'equilibrio';
    }

    private function cargarHijas(string $tabla, int $id, string $orden): array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$tabla} WHERE residual_id = :id ORDER BY {$orden}");
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function rows(mixed $v): array
    {
        return is_array($v) ? array_values(array_filter($v, static fn($i): bool => is_array($i))) : [];
    }

    private function num(mixed $v): float
    {
        return (float)numero_seguro($v ?? 0);
    }

    private function tasa(float $v): float
    {
        return abs($v) > 1.0 ? round($v / 100.0, 8) : round($v, 8);
    }

    private function opt(string $v, array $ok, string $def): string
    {
        $v = strtolower(trim($v));
        return in_array($v, $ok, true) ? $v : $def;
    }

    private function asegurarTablas(): void
    {
        if ($this->tablasVerificadas) {
            return;
        }

        $ddl = [
            "CREATE TABLE IF NOT EXISTS patrimonial_residual_valoraciones (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                proyecto_id INT NULL,
                fecha_analisis DATE NULL,
                analista_responsable VARCHAR(150) NULL,
                tipo_calculo VARCHAR(20) NOT NULL DEFAULT 'estatico',
                objetivo_estudio VARCHAR(60) NOT NULL DEFAULT 'viabilidad',
                escenario_base VARCHAR(20) NOT NULL DEFAULT 'esperado',
                moneda VARCHAR(10) NOT NULL DEFAULT 'COP',
                area_lote DECIMAL(18,2) NOT NULL DEFAULT 0,
                area_vendible DECIMAL(18,2) NOT NULL DEFAULT 0,
                total_ingresos_proyecto DECIMAL(18,2) NOT NULL DEFAULT 0,
                costo_directo_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                costo_indirecto_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                costo_financiero_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                otros_costos_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                costo_total_proyecto DECIMAL(18,2) NOT NULL DEFAULT 0,
                tipo_utilidad VARCHAR(30) NOT NULL DEFAULT 'sobre_ventas',
                porcentaje_utilidad_promotor DECIMAL(12,8) NOT NULL DEFAULT 0,
                utilidad_promotor_calculada DECIMAL(18,2) NOT NULL DEFAULT 0,
                tasa_descuento DECIMAL(12,8) NOT NULL DEFAULT 0,
                vpn_proyecto_antes_terreno DECIMAL(18,2) NOT NULL DEFAULT 0,
                valor_residual_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                valor_residual_m2 DECIMAL(18,2) NOT NULL DEFAULT 0,
                valor_residual_area_util DECIMAL(18,2) NOT NULL DEFAULT 0,
                valor_comercial_referencia DECIMAL(18,2) NOT NULL DEFAULT 0,
                diferencia_residual_vs_mercado DECIMAL(18,2) NOT NULL DEFAULT 0,
                porcentaje_diferencia DECIMAL(12,8) NOT NULL DEFAULT 0,
                indicador_viabilidad VARCHAR(60) NOT NULL DEFAULT 'sin_referencia',
                variable_critica VARCHAR(80) NULL,
                elasticidad_residual DECIMAL(18,8) NOT NULL DEFAULT 0,
                metodologia_aplicada TEXT NULL,
                supuestos_principales TEXT NULL,
                limitaciones_estudio TEXT NULL,
                fuente_informacion TEXT NULL,
                observaciones_periciales TEXT NULL,
                conclusion_tecnica TEXT NULL,
                creado_por INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_prv_proyecto (proyecto_id),
                CONSTRAINT fk_prv_proyecto FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE SET NULL
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS patrimonial_residual_tipologias (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                residual_id INT UNSIGNED NOT NULL,
                tipo_unidad VARCHAR(120) NOT NULL,
                cantidad INT NOT NULL DEFAULT 0,
                area_unidad DECIMAL(18,2) NOT NULL DEFAULT 0,
                area_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                precio_unitario DECIMAL(18,2) NOT NULL DEFAULT 0,
                precio_m2 DECIMAL(18,2) NOT NULL DEFAULT 0,
                ingreso_total DECIMAL(18,2) NOT NULL DEFAULT 0,
                CONSTRAINT fk_prt_residual FOREIGN KEY (residual_id) REFERENCES patrimonial_residual_valoraciones(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS patrimonial_residual_costos_detalle (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                residual_id INT UNSIGNED NOT NULL,
                categoria VARCHAR(30) NOT NULL,
                subcategoria VARCHAR(120) NULL,
                nombre VARCHAR(180) NOT NULL,
                valor DECIMAL(18,2) NOT NULL DEFAULT 0,
                periodicidad VARCHAR(40) NULL,
                observacion VARCHAR(255) NULL,
                CONSTRAINT fk_prc_residual FOREIGN KEY (residual_id) REFERENCES patrimonial_residual_valoraciones(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS patrimonial_residual_escenarios (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                residual_id INT UNSIGNED NOT NULL,
                nombre_escenario VARCHAR(40) NOT NULL,
                ajuste_ingresos DECIMAL(12,8) NOT NULL DEFAULT 0,
                ajuste_costos DECIMAL(12,8) NOT NULL DEFAULT 0,
                ajuste_velocidad_ventas DECIMAL(12,8) NOT NULL DEFAULT 0,
                ajuste_precio DECIMAL(12,8) NOT NULL DEFAULT 0,
                ajuste_tiempo DECIMAL(12,8) NOT NULL DEFAULT 0,
                ajuste_tasa DECIMAL(12,8) NOT NULL DEFAULT 0,
                valor_residual_resultado DECIMAL(18,2) NOT NULL DEFAULT 0,
                indicador_viabilidad VARCHAR(60) NOT NULL DEFAULT 'sin_referencia',
                observacion_riesgo VARCHAR(255) NULL,
                CONSTRAINT fk_pre_residual FOREIGN KEY (residual_id) REFERENCES patrimonial_residual_valoraciones(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS patrimonial_residual_flujos (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                residual_id INT UNSIGNED NOT NULL,
                periodo INT NOT NULL DEFAULT 0,
                fecha_periodo DATE NULL,
                ingreso DECIMAL(18,2) NOT NULL DEFAULT 0,
                egreso DECIMAL(18,2) NOT NULL DEFAULT 0,
                gasto_financiero DECIMAL(18,2) NOT NULL DEFAULT 0,
                utilidad DECIMAL(18,2) NOT NULL DEFAULT 0,
                flujo_neto DECIMAL(18,2) NOT NULL DEFAULT 0,
                flujo_descuento DECIMAL(18,2) NOT NULL DEFAULT 0,
                CONSTRAINT fk_prf_residual FOREIGN KEY (residual_id) REFERENCES patrimonial_residual_valoraciones(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS patrimonial_residual_sensibilidad (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                residual_id INT UNSIGNED NOT NULL,
                variable VARCHAR(80) NOT NULL,
                valor_base DECIMAL(18,2) NOT NULL DEFAULT 0,
                valor_bajo DECIMAL(18,2) NOT NULL DEFAULT 0,
                valor_alto DECIMAL(18,2) NOT NULL DEFAULT 0,
                impacto_residual DECIMAL(18,2) NOT NULL DEFAULT 0,
                elasticidad DECIMAL(18,8) NOT NULL DEFAULT 0,
                CONSTRAINT fk_prs_residual FOREIGN KEY (residual_id) REFERENCES patrimonial_residual_valoraciones(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
        ];

        foreach ($ddl as $sql) {
            $this->db->exec($sql);
        }

        $this->tablasVerificadas = true;
    }
}
