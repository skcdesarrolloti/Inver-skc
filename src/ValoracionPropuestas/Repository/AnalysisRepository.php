<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Repository;

use App\ValoracionPropuestas\Domain\FinancialAnalysis;
use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;
use App\ValoracionPropuestas\Support\CanonicalJson;
use PDO;

final class AnalysisRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function createAnalysis(FinancialAnalysis $analysis, ?string $legacyAnalysisKey = null): int
    {
        $modelId = $this->modelVersionId($analysis->modelVersion->code);
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_financieros (
                usuario_id, analisis_clave, legacy_analisis_clave, modelo_version_id, nombre,
                moneda, fecha_inicio, fecha_valoracion, horizonte_meses,
                escenario_info_activo, escenario_contrato_activo, catalogo_snapshot_json
            ) VALUES (
                :usuario_id, :analisis_clave, :legacy_analisis_clave, :modelo_version_id, :nombre,
                :moneda, :fecha_inicio, :fecha_valoracion, :horizonte_meses,
                :escenario_info_activo, :escenario_contrato_activo, :catalogo_snapshot_json
            )'
        );
        $stmt->execute([
            ':usuario_id' => $analysis->userId,
            ':analisis_clave' => $analysis->analysisKey,
            ':legacy_analisis_clave' => $legacyAnalysisKey,
            ':modelo_version_id' => $modelId,
            ':nombre' => $analysis->name,
            ':moneda' => $analysis->currency,
            ':fecha_inicio' => $analysis->startDate,
            ':fecha_valoracion' => $analysis->valuationDate,
            ':horizonte_meses' => $analysis->horizonMonths,
            ':escenario_info_activo' => $analysis->activeInformationScenarioCode,
            ':escenario_contrato_activo' => $analysis->activeContractScenarioCode,
            ':catalogo_snapshot_json' => $this->toJson($analysis->catalogSnapshot),
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function upsertAnalysis(FinancialAnalysis $analysis, ?string $legacyAnalysisKey = null): int
    {
        $existingId = $this->findAnalysisIdByKey($analysis->userId, $analysis->analysisKey);
        if ($existingId === null) {
            return $this->createAnalysis($analysis, $legacyAnalysisKey);
        }

        $stmt = $this->db->prepare(
            'UPDATE vp_analisis_financieros
             SET legacy_analisis_clave = :legacy_analisis_clave,
                 nombre = :nombre,
                 moneda = :moneda,
                 fecha_inicio = :fecha_inicio,
                 fecha_valoracion = :fecha_valoracion,
                 horizonte_meses = :horizonte_meses,
                 escenario_info_activo = :escenario_info_activo,
                 escenario_contrato_activo = :escenario_contrato_activo,
                 catalogo_snapshot_json = :catalogo_snapshot_json
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $existingId,
            ':legacy_analisis_clave' => $legacyAnalysisKey,
            ':nombre' => $analysis->name,
            ':moneda' => $analysis->currency,
            ':fecha_inicio' => $analysis->startDate,
            ':fecha_valoracion' => $analysis->valuationDate,
            ':horizonte_meses' => $analysis->horizonMonths,
            ':escenario_info_activo' => $analysis->activeInformationScenarioCode,
            ':escenario_contrato_activo' => $analysis->activeContractScenarioCode,
            ':catalogo_snapshot_json' => $this->toJson($analysis->catalogSnapshot),
        ]);

        return $existingId;
    }

    public function findAnalysisIdByKey(int $userId, string $analysisKey): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM vp_analisis_financieros
             WHERE usuario_id = :usuario_id AND analisis_clave = :analisis_clave
             LIMIT 1'
        );
        $stmt->execute([
            ':usuario_id' => $userId,
            ':analisis_clave' => $analysisKey,
        ]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int)$id;
    }

    public function findAnalysisById(int $analysisId): ?FinancialAnalysis
    {
        $row = $this->fetchOne(
            'SELECT a.*, m.codigo AS modelo_codigo, m.version_semantica, m.version_motor, m.estado AS modelo_estado
             FROM vp_analisis_financieros a
             INNER JOIN vp_modelo_versiones m ON m.id = a.modelo_version_id
             WHERE a.id = :id
             LIMIT 1',
            [':id' => $analysisId]
        );
        if ($row === null) {
            return null;
        }

        $parameters = $this->effectiveParameters($analysisId);

        return new FinancialAnalysis(
            userId: (int)$row['usuario_id'],
            analysisKey: (string)$row['analisis_clave'],
            name: (string)$row['nombre'],
            modelVersion: new \App\ValoracionPropuestas\Domain\ModelVersionRef(
                (string)$row['modelo_codigo'],
                (string)$row['version_semantica'],
                (string)$row['version_motor'],
                (string)$row['modelo_estado'],
            ),
            currency: (string)$row['moneda'],
            startDate: $row['fecha_inicio'] !== null ? (string)$row['fecha_inicio'] : null,
            valuationDate: $row['fecha_valoracion'] !== null ? (string)$row['fecha_valoracion'] : null,
            horizonMonths: $row['horizonte_meses'] !== null ? (int)$row['horizonte_meses'] : null,
            activeInformationScenarioCode: $row['escenario_info_activo'] !== null ? (string)$row['escenario_info_activo'] : null,
            activeContractScenarioCode: $row['escenario_contrato_activo'] !== null ? (string)$row['escenario_contrato_activo'] : null,
            catalogSnapshot: $this->decodeJson($row['catalogo_snapshot_json']),
            parameters: $parameters,
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function loadAnalysisGraph(int $analysisId): array
    {
        $analysis = $this->fetchOne(
            'SELECT * FROM vp_analisis_financieros WHERE id = :id LIMIT 1',
            [':id' => $analysisId]
        );
        if ($analysis === null) {
            throw new \InvalidArgumentException('Analisis financiero no encontrado: ' . $analysisId);
        }

        $sources = $this->fetchAll(
            'SELECT * FROM vp_analisis_fuentes WHERE analisis_id = :id ORDER BY codigo',
            [':id' => $analysisId]
        );
        $infoScenarios = $this->fetchAll(
            'SELECT * FROM vp_analisis_escenarios_info WHERE analisis_id = :id ORDER BY orden, codigo',
            [':id' => $analysisId]
        );
        $infoValues = $this->fetchAll(
            'SELECT v.*, e.codigo AS escenario_codigo
             FROM vp_analisis_valores_info v
             INNER JOIN vp_analisis_escenarios_info e ON e.id = v.escenario_info_id
             WHERE e.analisis_id = :id
             ORDER BY e.codigo, v.variable_codigo',
            [':id' => $analysisId]
        );

        return [
            'analysis' => $analysis,
            'domain_analysis' => $this->findAnalysisById($analysisId),
            'sources' => $this->decodeRowsJson($sources, ['metadata_json']),
            'parameters' => $this->decodeRowsJson(
                $this->fetchAll('SELECT * FROM vp_analisis_parametros WHERE analisis_id = :id ORDER BY namespace, codigo', [':id' => $analysisId]),
                ['efectivo_json']
            ),
            'information_scenarios' => $this->decodeRowsJson($infoScenarios, ['metadata_json']),
            'information_values' => $this->decodeRowsJson($infoValues, ['metadata_json']),
            'contract_scenarios' => $this->decodeRowsJson(
                $this->fetchAll('SELECT * FROM vp_analisis_escenarios_contrato WHERE analisis_id = :id ORDER BY codigo', [':id' => $analysisId]),
                ['overrides_json', 'metadata_json']
            ),
            'active_factors' => $this->decodeRowsJson(
                $this->fetchAll('SELECT * FROM vp_analisis_factores WHERE analisis_id = :id ORDER BY factor_instancia_codigo', [':id' => $analysisId]),
                ['trazabilidad_json', 'efectivo_snapshot_json']
            ),
            'financing' => $this->decodeRowsJson(
                $this->fetchAll('SELECT * FROM vp_analisis_financiacion WHERE analisis_id = :id ORDER BY codigo', [':id' => $analysisId]),
                ['metadata_json']
            ),
            'taxation' => $this->decodeRowsJson(
                $this->fetchAll('SELECT * FROM vp_analisis_tributacion WHERE analisis_id = :id ORDER BY codigo', [':id' => $analysisId]),
                ['metadata_json']
            ),
        ];
    }

    /**
     * @param array<string,mixed> $source
     */
    public function upsertSource(int $analysisId, array $source): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_fuentes (
                analisis_id, codigo, tipo, titulo, fecha_referencia, url, archivo_ref, notas, metadata_json
            ) VALUES (
                :analisis_id, :codigo, :tipo, :titulo, :fecha_referencia, :url, :archivo_ref, :notas, :metadata_json
            )
            ON DUPLICATE KEY UPDATE
                tipo = VALUES(tipo),
                titulo = VALUES(titulo),
                fecha_referencia = VALUES(fecha_referencia),
                url = VALUES(url),
                archivo_ref = VALUES(archivo_ref),
                notas = VALUES(notas),
                metadata_json = VALUES(metadata_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':codigo' => (string)$source['codigo'],
            ':tipo' => $source['tipo'] ?? null,
            ':titulo' => (string)($source['titulo'] ?? $source['codigo']),
            ':fecha_referencia' => $source['fecha_referencia'] ?? null,
            ':url' => $source['url'] ?? null,
            ':archivo_ref' => $source['archivo_ref'] ?? null,
            ':notas' => $source['notas'] ?? null,
            ':metadata_json' => $this->toJson($source['metadata'] ?? []),
        ]);

        return $this->sourceId($analysisId, (string)$source['codigo']);
    }

    /**
     * @param array<string,mixed> $parameter
     */
    public function upsertParameter(int $analysisId, array $parameter, ?int $sourceId = null): void
    {
        $value = $parameter['value'] ?? null;
        $type = (string)($parameter['tipo_valor'] ?? $this->typeForValue($value));
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_parametros (
                analisis_id, namespace, codigo, tipo_valor, valor_num, valor_texto,
                valor_fecha, valor_bool, unidad, fuente_id, efectivo_json
            ) VALUES (
                :analisis_id, :namespace, :codigo, :tipo_valor, :valor_num, :valor_texto,
                :valor_fecha, :valor_bool, :unidad, :fuente_id, :efectivo_json
            )
            ON DUPLICATE KEY UPDATE
                tipo_valor = VALUES(tipo_valor),
                valor_num = VALUES(valor_num),
                valor_texto = VALUES(valor_texto),
                valor_fecha = VALUES(valor_fecha),
                valor_bool = VALUES(valor_bool),
                unidad = VALUES(unidad),
                fuente_id = VALUES(fuente_id),
                efectivo_json = VALUES(efectivo_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':namespace' => (string)($parameter['namespace'] ?? 'engine'),
            ':codigo' => (string)$parameter['codigo'],
            ':tipo_valor' => $type,
            ':valor_num' => is_numeric($value) && $type === 'number' ? (string)$value : null,
            ':valor_texto' => $type === 'json' ? null : (is_scalar($value) && !is_bool($value) && $type !== 'number' && $type !== 'date' ? (string)$value : null),
            ':valor_fecha' => $type === 'date' ? (string)$value : null,
            ':valor_bool' => is_bool($value) ? ($value ? 1 : 0) : null,
            ':unidad' => $parameter['unidad'] ?? null,
            ':fuente_id' => $sourceId,
            ':efectivo_json' => $this->toJson(['value' => $value, 'metadata' => $parameter['metadata'] ?? []]),
        ]);
    }

    /**
     * @param array<string,mixed> $scenario
     */
    public function upsertInformationScenario(int $analysisId, array $scenario): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_escenarios_info (
                analisis_id, codigo, nombre, orden, probabilidad, metadata_json
            ) VALUES (
                :analisis_id, :codigo, :nombre, :orden, :probabilidad, :metadata_json
            )
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                orden = VALUES(orden),
                probabilidad = VALUES(probabilidad),
                metadata_json = VALUES(metadata_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':codigo' => (string)$scenario['code'],
            ':nombre' => (string)($scenario['name'] ?? $scenario['code']),
            ':orden' => (int)($scenario['order'] ?? 0),
            ':probabilidad' => isset($scenario['probability']) ? (string)$scenario['probability'] : null,
            ':metadata_json' => $this->toJson($scenario['metadata'] ?? []),
        ]);

        return $this->informationScenarioId($analysisId, (string)$scenario['code']);
    }

    /**
     * @param array<string,mixed> $value
     */
    public function upsertInformationValue(int $informationScenarioId, array $value, ?int $sourceId = null): void
    {
        $raw = $value['value'] ?? null;
        $type = (string)($value['tipo_valor'] ?? $this->typeForValue($raw));
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_valores_info (
                escenario_info_id, variable_codigo, tipo_valor, valor_num, valor_texto,
                valor_fecha, valor_bool, unidad, fuente_id, metadata_json
            ) VALUES (
                :escenario_info_id, :variable_codigo, :tipo_valor, :valor_num, :valor_texto,
                :valor_fecha, :valor_bool, :unidad, :fuente_id, :metadata_json
            )
            ON DUPLICATE KEY UPDATE
                tipo_valor = VALUES(tipo_valor),
                valor_num = VALUES(valor_num),
                valor_texto = VALUES(valor_texto),
                valor_fecha = VALUES(valor_fecha),
                valor_bool = VALUES(valor_bool),
                unidad = VALUES(unidad),
                fuente_id = VALUES(fuente_id),
                metadata_json = VALUES(metadata_json)'
        );
        $stmt->execute([
            ':escenario_info_id' => $informationScenarioId,
            ':variable_codigo' => (string)$value['code'],
            ':tipo_valor' => $type,
            ':valor_num' => is_numeric($raw) && $type === 'number' ? (string)$raw : null,
            ':valor_texto' => is_scalar($raw) && !is_bool($raw) && $type !== 'number' && $type !== 'date' ? (string)$raw : null,
            ':valor_fecha' => $type === 'date' ? (string)$raw : null,
            ':valor_bool' => is_bool($raw) ? ($raw ? 1 : 0) : null,
            ':unidad' => $value['unit'] ?? null,
            ':fuente_id' => $sourceId,
            ':metadata_json' => $this->toJson($value['metadata'] ?? []),
        ]);
    }

    /**
     * @param array<string,mixed> $scenario
     */
    public function upsertContractScenario(int $analysisId, array $scenario): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_escenarios_contrato (
                analisis_id, codigo, estructura_codigo, desenlace_codigo, ruta_canon_codigo,
                modo_tiempo, fecha_evento, mes_evento_manual, mes_evento_efectivo,
                metodo_precio_compra_codigo, precio_compra_base, indexador_precio_codigo,
                detener_canon_post_evento, re_arrendar_post_evento, vacancia_override_meses,
                canon_rearriendo_override, probabilidad_metodo_codigo, probabilidad_manual,
                probabilidad_grupo_codigo, probabilidad_efectiva, overrides_json, metadata_json
            ) VALUES (
                :analisis_id, :codigo, :estructura_codigo, :desenlace_codigo, :ruta_canon_codigo,
                :modo_tiempo, :fecha_evento, :mes_evento_manual, :mes_evento_efectivo,
                :metodo_precio_compra_codigo, :precio_compra_base, :indexador_precio_codigo,
                :detener_canon_post_evento, :re_arrendar_post_evento, :vacancia_override_meses,
                :canon_rearriendo_override, :probabilidad_metodo_codigo, :probabilidad_manual,
                :probabilidad_grupo_codigo, :probabilidad_efectiva, :overrides_json, :metadata_json
            )
            ON DUPLICATE KEY UPDATE
                estructura_codigo = VALUES(estructura_codigo),
                desenlace_codigo = VALUES(desenlace_codigo),
                ruta_canon_codigo = VALUES(ruta_canon_codigo),
                modo_tiempo = VALUES(modo_tiempo),
                fecha_evento = VALUES(fecha_evento),
                mes_evento_manual = VALUES(mes_evento_manual),
                mes_evento_efectivo = VALUES(mes_evento_efectivo),
                metodo_precio_compra_codigo = VALUES(metodo_precio_compra_codigo),
                precio_compra_base = VALUES(precio_compra_base),
                indexador_precio_codigo = VALUES(indexador_precio_codigo),
                detener_canon_post_evento = VALUES(detener_canon_post_evento),
                re_arrendar_post_evento = VALUES(re_arrendar_post_evento),
                vacancia_override_meses = VALUES(vacancia_override_meses),
                canon_rearriendo_override = VALUES(canon_rearriendo_override),
                probabilidad_metodo_codigo = VALUES(probabilidad_metodo_codigo),
                probabilidad_manual = VALUES(probabilidad_manual),
                probabilidad_grupo_codigo = VALUES(probabilidad_grupo_codigo),
                probabilidad_efectiva = VALUES(probabilidad_efectiva),
                overrides_json = VALUES(overrides_json),
                metadata_json = VALUES(metadata_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':codigo' => (string)$scenario['code'],
            ':estructura_codigo' => $scenario['structure'] ?? null,
            ':desenlace_codigo' => $scenario['outcome'] ?? null,
            ':ruta_canon_codigo' => $scenario['canon_route_code'] ?? null,
            ':modo_tiempo' => $scenario['timing_mode'] ?? 'mes_proyecto',
            ':fecha_evento' => $scenario['event_date'] ?? null,
            ':mes_evento_manual' => $scenario['event_month_manual'] ?? ($scenario['event_month'] ?? null),
            ':mes_evento_efectivo' => $scenario['event_month'] ?? null,
            ':metodo_precio_compra_codigo' => $scenario['purchase_price_method'] ?? null,
            ':precio_compra_base' => isset($scenario['purchase_price_base']) ? (string)$scenario['purchase_price_base'] : null,
            ':indexador_precio_codigo' => $scenario['purchase_indexer_code'] ?? null,
            ':detener_canon_post_evento' => isset($scenario['stop_rent_after_event']) ? ((bool)$scenario['stop_rent_after_event'] ? 1 : 0) : null,
            ':re_arrendar_post_evento' => isset($scenario['relet_after_event']) ? ((bool)$scenario['relet_after_event'] ? 1 : 0) : null,
            ':vacancia_override_meses' => $scenario['vacancy_months'] ?? null,
            ':canon_rearriendo_override' => isset($scenario['relet_rent_override']) ? (string)$scenario['relet_rent_override'] : null,
            ':probabilidad_metodo_codigo' => $scenario['probability_method'] ?? null,
            ':probabilidad_manual' => isset($scenario['probability']) ? (string)$scenario['probability'] : null,
            ':probabilidad_grupo_codigo' => $scenario['probability_group_code'] ?? null,
            ':probabilidad_efectiva' => isset($scenario['probability']) ? (string)$scenario['probability'] : null,
            ':overrides_json' => $this->toJson($scenario),
            ':metadata_json' => $this->toJson($scenario['metadata'] ?? []),
        ]);
    }

    public function upsertActivatedFactor(int $analysisId, ActivatedFactor $factor, ?int $sourceId = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_factores (
                analisis_id, factor_definicion_codigo, factor_instancia_codigo, grupo_codigo,
                nombre, ruta_flujo, activo, signo, metodo_calculo_codigo, monto_fijo,
                porcentaje, base_calculo_codigo, modo_tiempo, fecha_inicio, fecha_fin,
                mes_inicio, mes_fin, evento_referencia_codigo, desfase_evento_meses,
                frecuencia_meses, indexador_codigo, tasa_fija_anual, escenario_info_codigo,
                escenario_contrato_codigo, fuente_id, observaciones, trazabilidad_json,
                efectivo_snapshot_json
            ) VALUES (
                :analisis_id, :factor_definicion_codigo, :factor_instancia_codigo, :grupo_codigo,
                :nombre, :ruta_flujo, :activo, :signo, :metodo_calculo_codigo, :monto_fijo,
                :porcentaje, :base_calculo_codigo, :modo_tiempo, :fecha_inicio, :fecha_fin,
                :mes_inicio, :mes_fin, :evento_referencia_codigo, :desfase_evento_meses,
                :frecuencia_meses, :indexador_codigo, :tasa_fija_anual, :escenario_info_codigo,
                :escenario_contrato_codigo, :fuente_id, :observaciones, :trazabilidad_json,
                :efectivo_snapshot_json
            )
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                ruta_flujo = VALUES(ruta_flujo),
                activo = VALUES(activo),
                signo = VALUES(signo),
                metodo_calculo_codigo = VALUES(metodo_calculo_codigo),
                monto_fijo = VALUES(monto_fijo),
                porcentaje = VALUES(porcentaje),
                base_calculo_codigo = VALUES(base_calculo_codigo),
                modo_tiempo = VALUES(modo_tiempo),
                fecha_inicio = VALUES(fecha_inicio),
                fecha_fin = VALUES(fecha_fin),
                mes_inicio = VALUES(mes_inicio),
                mes_fin = VALUES(mes_fin),
                evento_referencia_codigo = VALUES(evento_referencia_codigo),
                desfase_evento_meses = VALUES(desfase_evento_meses),
                frecuencia_meses = VALUES(frecuencia_meses),
                indexador_codigo = VALUES(indexador_codigo),
                tasa_fija_anual = VALUES(tasa_fija_anual),
                escenario_info_codigo = VALUES(escenario_info_codigo),
                escenario_contrato_codigo = VALUES(escenario_contrato_codigo),
                fuente_id = VALUES(fuente_id),
                observaciones = VALUES(observaciones),
                trazabilidad_json = VALUES(trazabilidad_json),
                efectivo_snapshot_json = VALUES(efectivo_snapshot_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':factor_definicion_codigo' => $factor->definitionCode,
            ':factor_instancia_codigo' => $factor->instanceCode,
            ':grupo_codigo' => $factor->trace['group'] ?? null,
            ':nombre' => $factor->name,
            ':ruta_flujo' => $factor->flowRoute,
            ':activo' => $factor->active ? 1 : 0,
            ':signo' => $factor->sign,
            ':metodo_calculo_codigo' => $factor->amount->calculationMethodCode,
            ':monto_fijo' => $factor->amount->fixedAmount,
            ':porcentaje' => $factor->amount->percentage,
            ':base_calculo_codigo' => $factor->amount->baseCode,
            ':modo_tiempo' => $factor->timing->timingMode,
            ':fecha_inicio' => $factor->timing->startDate,
            ':fecha_fin' => $factor->timing->endDate,
            ':mes_inicio' => $factor->timing->startMonth,
            ':mes_fin' => $factor->timing->endMonth,
            ':evento_referencia_codigo' => $factor->timing->eventReferenceCode,
            ':desfase_evento_meses' => $factor->timing->eventOffsetMonths,
            ':frecuencia_meses' => $factor->timing->frequencyMonths,
            ':indexador_codigo' => $factor->indexerCode,
            ':tasa_fija_anual' => $factor->fixedAnnualRate,
            ':escenario_info_codigo' => $factor->informationScenarioCode,
            ':escenario_contrato_codigo' => $factor->contractScenarioCode,
            ':fuente_id' => $sourceId,
            ':observaciones' => $factor->notes,
            ':trazabilidad_json' => $this->toJson($factor->trace),
            ':efectivo_snapshot_json' => $this->toJson($factor->toArray()),
        ]);
    }

    /**
     * @param array<string,mixed> $financing
     */
    public function upsertFinancing(int $analysisId, array $financing, ?int $sourceId = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_financiacion (
                analisis_id, codigo, activo, moneda, principal, tasa_codigo, tasa_nominal_anual,
                plazo_meses, periodo_gracia_meses, amortizacion_metodo_codigo, fuente_id, metadata_json
            ) VALUES (
                :analisis_id, :codigo, :activo, :moneda, :principal, :tasa_codigo, :tasa_nominal_anual,
                :plazo_meses, :periodo_gracia_meses, :amortizacion_metodo_codigo, :fuente_id, :metadata_json
            )
            ON DUPLICATE KEY UPDATE
                activo = VALUES(activo), moneda = VALUES(moneda), principal = VALUES(principal),
                tasa_codigo = VALUES(tasa_codigo), tasa_nominal_anual = VALUES(tasa_nominal_anual),
                plazo_meses = VALUES(plazo_meses), periodo_gracia_meses = VALUES(periodo_gracia_meses),
                amortizacion_metodo_codigo = VALUES(amortizacion_metodo_codigo),
                fuente_id = VALUES(fuente_id), metadata_json = VALUES(metadata_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':codigo' => (string)($financing['codigo'] ?? 'principal'),
            ':activo' => ((bool)($financing['active'] ?? false)) ? 1 : 0,
            ':moneda' => $financing['currency'] ?? null,
            ':principal' => isset($financing['principal']) ? (string)$financing['principal'] : null,
            ':tasa_codigo' => $financing['rate_code'] ?? null,
            ':tasa_nominal_anual' => isset($financing['annual_rate']) ? (string)$financing['annual_rate'] : null,
            ':plazo_meses' => $financing['term_months'] ?? null,
            ':periodo_gracia_meses' => $financing['grace_months'] ?? null,
            ':amortizacion_metodo_codigo' => $financing['amortization_method'] ?? null,
            ':fuente_id' => $sourceId,
            ':metadata_json' => $this->toJson($financing),
        ]);
    }

    /**
     * @param array<string,mixed> $taxation
     */
    public function upsertTaxation(int $analysisId, array $taxation, ?int $sourceId = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vp_analisis_tributacion (
                analisis_id, codigo, activo, confiabilidad, politica_codigo, jurisdiccion,
                regimen_codigo, fuente_id, metadata_json
            ) VALUES (
                :analisis_id, :codigo, :activo, :confiabilidad, :politica_codigo, :jurisdiccion,
                :regimen_codigo, :fuente_id, :metadata_json
            )
            ON DUPLICATE KEY UPDATE
                activo = VALUES(activo), confiabilidad = VALUES(confiabilidad),
                politica_codigo = VALUES(politica_codigo), jurisdiccion = VALUES(jurisdiccion),
                regimen_codigo = VALUES(regimen_codigo), fuente_id = VALUES(fuente_id),
                metadata_json = VALUES(metadata_json)'
        );
        $stmt->execute([
            ':analisis_id' => $analysisId,
            ':codigo' => (string)($taxation['codigo'] ?? 'principal'),
            ':activo' => ((bool)($taxation['active'] ?? false)) ? 1 : 0,
            ':confiabilidad' => $taxation['reliability'] ?? null,
            ':politica_codigo' => $taxation['policy_code'] ?? null,
            ':jurisdiccion' => $taxation['jurisdiction'] ?? null,
            ':regimen_codigo' => $taxation['regime_code'] ?? null,
            ':fuente_id' => $sourceId,
            ':metadata_json' => $this->toJson($taxation),
        ]);
    }

    public function saveCalculationSnapshot(
        int $analysisId,
        CashFlowCalculationConfig $config,
        CashFlowResultSnapshot $snapshot
    ): int {
        $inputSnapshot = $config->toArray();
        $checksum = $snapshot->checksum($inputSnapshot);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vp_calculo_snapshots (
                    analisis_id, calculation_key, version_motor, modelo_version_codigo,
                    escenario_info_codigo, escenario_contrato_codigo, calculado_at,
                    input_snapshot_json, parametros_efectivos_json, factores_efectivos_json,
                    flujo_mensual_snapshot_json, metricas_json, integridad_snapshot_json, checksum_sha256
                ) VALUES (
                    :analisis_id, :calculation_key, :version_motor, :modelo_version_codigo,
                    :escenario_info_codigo, :escenario_contrato_codigo, :calculado_at,
                    :input_snapshot_json, :parametros_efectivos_json, :factores_efectivos_json,
                    :flujo_mensual_snapshot_json, :metricas_json, :integridad_snapshot_json, :checksum_sha256
                )'
            );
            $stmt->execute([
                ':analisis_id' => $analysisId,
                ':calculation_key' => $snapshot->calculationKey,
                ':version_motor' => $snapshot->engineVersion,
                ':modelo_version_codigo' => $snapshot->modelVersionCode,
                ':escenario_info_codigo' => $snapshot->informationScenarioCode,
                ':escenario_contrato_codigo' => $snapshot->contractScenarioCode,
                ':calculado_at' => $snapshot->calculatedAt,
                ':input_snapshot_json' => $this->toJson($inputSnapshot),
                ':parametros_efectivos_json' => $this->toJson($snapshot->effectiveParameters),
                ':factores_efectivos_json' => $this->toJson($snapshot->effectiveFactors),
                ':flujo_mensual_snapshot_json' => $this->toJson($snapshot->monthlyFlow),
                ':metricas_json' => $this->toJson($snapshot->metrics),
                ':integridad_snapshot_json' => $this->toJson($snapshot->integrity),
                ':checksum_sha256' => $checksum,
            ]);

            $snapshotId = $this->snapshotId($analysisId, $snapshot->calculationKey);
            $this->replaceStructuredMetrics($snapshotId, $snapshot->metrics);
            $this->replaceIntegrityFindings($snapshotId, $snapshot->integrity['findings'] ?? []);
            $this->db->commit();

            return $snapshotId;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function latestSnapshot(int $analysisId): ?array
    {
        return $this->snapshotRow(
            'SELECT * FROM vp_calculo_snapshots
             WHERE analisis_id = :analysis_id
             ORDER BY calculado_at DESC, id DESC
             LIMIT 1',
            [':analysis_id' => $analysisId]
        );
    }

    public function snapshotByKey(int $analysisId, string $calculationKey): ?array
    {
        return $this->snapshotRow(
            'SELECT * FROM vp_calculo_snapshots
             WHERE analisis_id = :analysis_id AND calculation_key = :calculation_key
             LIMIT 1',
            [':analysis_id' => $analysisId, ':calculation_key' => $calculationKey]
        );
    }

    public function nextCalculationKey(int $analysisId): string
    {
        $stmt = $this->db->prepare(
            'SELECT calculation_key
             FROM vp_calculo_snapshots
             WHERE analisis_id = :analysis_id AND calculation_key REGEXP "^v[0-9]+$"
             ORDER BY CAST(SUBSTRING(calculation_key, 2) AS UNSIGNED) DESC
             LIMIT 1'
        );
        $stmt->execute([':analysis_id' => $analysisId]);
        $last = $stmt->fetchColumn();
        $next = 1;
        if (is_string($last) && preg_match('/^v(\d+)$/', $last, $matches) === 1) {
            $next = ((int)$matches[1]) + 1;
        }

        return 'v' . $next;
    }

    public function deleteSnapshotsByPrefix(int $analysisId, string $prefix): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM vp_calculo_snapshots
             WHERE analisis_id = :analysis_id AND calculation_key LIKE :prefix'
        );
        $stmt->execute([
            ':analysis_id' => $analysisId,
            ':prefix' => $prefix . '%',
        ]);
    }

    private function modelVersionId(string $code): int
    {
        $stmt = $this->db->prepare('SELECT id FROM vp_modelo_versiones WHERE codigo = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \InvalidArgumentException('Version de modelo no existe: ' . $code);
        }

        return (int)$id;
    }

    private function snapshotId(int $analysisId, string $calculationKey): int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM vp_calculo_snapshots
             WHERE analisis_id = :analysis_id AND calculation_key = :calculation_key
             LIMIT 1'
        );
        $stmt->execute([
            ':analysis_id' => $analysisId,
            ':calculation_key' => $calculationKey,
        ]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException('No fue posible recuperar el snapshot guardado.');
        }

        return (int)$id;
    }

    /**
     * @param array<string,mixed> $metrics
     */
    private function replaceStructuredMetrics(int $snapshotId, array $metrics): void
    {
        $delete = $this->db->prepare('DELETE FROM vp_calculo_metricas WHERE snapshot_id = :snapshot_id');
        $delete->execute([':snapshot_id' => $snapshotId]);

        $insert = $this->db->prepare(
            'INSERT INTO vp_calculo_metricas (
                snapshot_id, codigo, tipo_valor, valor_num, valor_texto, unidad, metadata_json
            ) VALUES (
                :snapshot_id, :codigo, :tipo_valor, :valor_num, :valor_texto, :unidad, :metadata_json
            )'
        );

        foreach ($metrics as $code => $metric) {
            if (strlen((string)$code) > 100) {
                throw new \InvalidArgumentException('Codigo de metrica excede 100 caracteres: ' . substr((string)$code, 0, 40));
            }
            $metricData = is_array($metric) ? $metric : ['value' => $metric];
            $value = $metricData['value'] ?? null;
            $type = is_numeric($value) ? 'number' : 'text';
            $insert->execute([
                ':snapshot_id' => $snapshotId,
                ':codigo' => (string)$code,
                ':tipo_valor' => $type,
                ':valor_num' => is_numeric($value) ? (string)$value : null,
                ':valor_texto' => is_numeric($value) ? null : (is_scalar($value) ? (string)$value : null),
                ':unidad' => is_scalar($metricData['unit'] ?? null) ? (string)$metricData['unit'] : null,
                ':metadata_json' => $this->toJson($metricData),
            ]);
        }
    }

    /**
     * @param array<int,array<string,mixed>> $findings
     */
    private function replaceIntegrityFindings(int $snapshotId, array $findings): void
    {
        $delete = $this->db->prepare('DELETE FROM vp_integridad_hallazgos WHERE snapshot_id = :snapshot_id');
        $delete->execute([':snapshot_id' => $snapshotId]);

        $insert = $this->db->prepare(
            'INSERT INTO vp_integridad_hallazgos (
                snapshot_id, regla_codigo, severidad, estado, objetivo_tipo, objetivo_codigo, mensaje, metadata_json
            ) VALUES (
                :snapshot_id, :regla_codigo, :severidad, :estado, :objetivo_tipo, :objetivo_codigo, :mensaje, :metadata_json
            )'
        );

        foreach ($findings as $finding) {
            if (!is_array($finding)) {
                continue;
            }
            $ruleCode = (string)($finding['rule_code'] ?? $finding['regla_codigo'] ?? 'integridad');
            $targetCode = $finding['target_code'] ?? $finding['objetivo_codigo'] ?? null;
            if (strlen($ruleCode) > 100) {
                throw new \InvalidArgumentException('Codigo de regla excede 100 caracteres: ' . substr($ruleCode, 0, 40));
            }
            if ($targetCode !== null && strlen((string)$targetCode) > 100) {
                throw new \InvalidArgumentException('Codigo objetivo excede 100 caracteres: ' . substr((string)$targetCode, 0, 40));
            }
            $insert->execute([
                ':snapshot_id' => $snapshotId,
                ':regla_codigo' => $ruleCode,
                ':severidad' => (string)($finding['severity'] ?? $finding['severidad'] ?? 'advertencia'),
                ':estado' => (string)($finding['status'] ?? $finding['estado'] ?? 'abierto'),
                ':objetivo_tipo' => $finding['target_type'] ?? $finding['objetivo_tipo'] ?? null,
                ':objetivo_codigo' => $targetCode,
                ':mensaje' => (string)($finding['message'] ?? $finding['mensaje'] ?? 'Hallazgo de integridad'),
                ':metadata_json' => $this->toJson($finding['metadata'] ?? []),
            ]);
        }
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    private function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($rows) ? $rows : [];
    }

    /**
     * @return array<string,mixed>
     */
    private function effectiveParameters(int $analysisId): array
    {
        $parameters = [];
        $rows = $this->fetchAll(
            'SELECT namespace, codigo, tipo_valor, valor_num, valor_texto, valor_fecha, valor_bool, efectivo_json
             FROM vp_analisis_parametros
             WHERE analisis_id = :id
             ORDER BY namespace, codigo',
            [':id' => $analysisId]
        );
        foreach ($rows as $row) {
            $snapshot = $this->decodeJson($row['efectivo_json'] ?? null);
            $value = is_array($snapshot) && array_key_exists('value', $snapshot)
                ? $snapshot['value']
                : $this->typedValue($row);
            if ((string)$row['codigo'] === 'engine_config' && is_array($value)) {
                $parameters = array_replace_recursive($parameters, $value);
                continue;
            }
            $parameters[(string)$row['codigo']] = $value;
        }

        return $parameters;
    }

    /**
     * @param array<string,mixed> $row
     */
    private function typedValue(array $row): mixed
    {
        return match ((string)($row['tipo_valor'] ?? 'text')) {
            'number' => $row['valor_num'] !== null ? (float)$row['valor_num'] : null,
            'date' => $row['valor_fecha'],
            'bool' => $row['valor_bool'] === null ? null : ((int)$row['valor_bool'] === 1),
            default => $row['valor_texto'],
        };
    }

    private function typeForValue(mixed $value): string
    {
        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            return 'number';
        }
        if (is_bool($value)) {
            return 'bool';
        }
        if (is_array($value)) {
            return 'json';
        }

        return 'text';
    }

    private function sourceId(int $analysisId, string $code): int
    {
        $stmt = $this->db->prepare('SELECT id FROM vp_analisis_fuentes WHERE analisis_id = :id AND codigo = :code LIMIT 1');
        $stmt->execute([':id' => $analysisId, ':code' => $code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException('Fuente no encontrada despues de guardar: ' . $code);
        }

        return (int)$id;
    }

    private function informationScenarioId(int $analysisId, string $code): int
    {
        $stmt = $this->db->prepare('SELECT id FROM vp_analisis_escenarios_info WHERE analisis_id = :id AND codigo = :code LIMIT 1');
        $stmt->execute([':id' => $analysisId, ':code' => $code]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new \RuntimeException('Escenario de informacion no encontrado despues de guardar: ' . $code);
        }

        return (int)$id;
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    private function snapshotRow(string $sql, array $params): ?array
    {
        $row = $this->fetchOne($sql, $params);
        if ($row === null) {
            return null;
        }

        foreach ([
            'input_snapshot_json',
            'parametros_efectivos_json',
            'factores_efectivos_json',
            'flujo_mensual_snapshot_json',
            'metricas_json',
            'integridad_snapshot_json',
        ] as $field) {
            $row[$field] = $this->decodeJson($row[$field] ?? null);
        }

        return $row;
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @param string[] $jsonFields
     * @return array<int,array<string,mixed>>
     */
    private function decodeRowsJson(array $rows, array $jsonFields): array
    {
        return array_map(function (array $row) use ($jsonFields): array {
            foreach ($jsonFields as $field) {
                if (array_key_exists($field, $row)) {
                    $row[$field] = $this->decodeJson($row[$field]);
                }
            }

            return $row;
        }, $rows);
    }

    private function decodeJson(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (!is_string($value)) {
            return $value;
        }

        return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param mixed $value
     */
    private function toJson(mixed $value): string
    {
        return CanonicalJson::encode($value);
    }
}
