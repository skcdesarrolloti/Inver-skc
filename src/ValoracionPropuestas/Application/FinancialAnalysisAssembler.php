<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Application;

use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\Domain\FactorAmountRule;
use App\ValoracionPropuestas\Domain\FactorTimingRule;
use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\Repository\AnalysisRepository;

final class FinancialAnalysisAssembler
{
    public function __construct(private readonly AnalysisRepository $analyses)
    {
    }

    public function assemble(
        int $analysisId,
        ?string $informationScenarioCode = null,
        ?string $contractScenarioCode = null
    ): CashFlowCalculationConfig {
        $graph = $this->analyses->loadAnalysisGraph($analysisId);
        $analysis = $graph['domain_analysis'];
        if ($analysis === null) {
            throw new \InvalidArgumentException('Analisis financiero no encontrado: ' . $analysisId);
        }

        $infoCode = $informationScenarioCode ?? $analysis->activeInformationScenarioCode;
        $contractCode = $contractScenarioCode ?? $analysis->activeContractScenarioCode;
        if ($infoCode === null || $infoCode === '') {
            throw new \InvalidArgumentException('El analisis no tiene escenario de informacion activo.');
        }
        if ($contractCode === null || $contractCode === '') {
            throw new \InvalidArgumentException('El analisis no tiene escenario contractual activo.');
        }

        return new CashFlowCalculationConfig(
            analysis: $analysis,
            informationScenarioCode: $infoCode,
            contractScenarioCode: $contractCode,
            informationScenarios: $this->informationScenarios($graph),
            contractScenarios: $this->contractScenarios($graph),
            activeFactors: $this->activeFactors($graph),
            sources: $this->sources($graph),
            financing: $this->financing($graph),
            taxation: $this->taxation($graph),
        );
    }

    /**
     * @param array<string,mixed> $graph
     * @return array<int,array<string,mixed>>
     */
    private function informationScenarios(array $graph): array
    {
        $valuesByScenario = [];
        foreach ($graph['information_values'] as $value) {
            $scenarioCode = (string)$value['escenario_codigo'];
            $valuesByScenario[$scenarioCode][(string)$value['variable_codigo']] = $this->typedValue($value);
        }

        $scenarios = [];
        foreach ($graph['information_scenarios'] as $row) {
            $code = (string)$row['codigo'];
            $scenario = [
                'code' => $code,
                'name' => (string)$row['nombre'],
                'probability' => $row['probabilidad'] !== null ? (float)$row['probabilidad'] : null,
                'variables' => $valuesByScenario[$code] ?? [],
            ];
            if (is_array($row['metadata_json'] ?? null)) {
                $scenario = array_replace_recursive($scenario, $row['metadata_json']);
            }
            $scenarios[] = $scenario;
        }

        return $scenarios;
    }

    /**
     * @param array<string,mixed> $graph
     * @return array<int,array<string,mixed>>
     */
    private function contractScenarios(array $graph): array
    {
        $scenarios = [];
        foreach ($graph['contract_scenarios'] as $row) {
            $scenario = is_array($row['overrides_json'] ?? null) ? $row['overrides_json'] : [];
            $scenario = array_replace_recursive([
                'code' => (string)$row['codigo'],
                'structure' => $row['estructura_codigo'],
                'outcome' => $row['desenlace_codigo'],
                'canon_route_code' => $row['ruta_canon_codigo'],
                'timing_mode' => $row['modo_tiempo'],
                'event_date' => $row['fecha_evento'],
                'event_month' => $row['mes_evento_efectivo'] !== null ? (int)$row['mes_evento_efectivo'] : null,
                'purchase_price_method' => $row['metodo_precio_compra_codigo'],
                'purchase_price_base' => $row['precio_compra_base'] !== null ? (float)$row['precio_compra_base'] : null,
                'purchase_indexer_code' => $row['indexador_precio_codigo'],
                'stop_rent_after_event' => $row['detener_canon_post_evento'] !== null ? ((int)$row['detener_canon_post_evento'] === 1) : null,
                'relet_after_event' => $row['re_arrendar_post_evento'] !== null ? ((int)$row['re_arrendar_post_evento'] === 1) : null,
                'vacancy_months' => $row['vacancia_override_meses'] !== null ? (int)$row['vacancia_override_meses'] : null,
                'relet_rent_override' => $row['canon_rearriendo_override'] !== null ? (float)$row['canon_rearriendo_override'] : null,
                'probability_method' => $row['probabilidad_metodo_codigo'],
                'probability' => $row['probabilidad_efectiva'] !== null ? (float)$row['probabilidad_efectiva'] : null,
                'probability_group_code' => $row['probabilidad_grupo_codigo'],
            ], $scenario);
            $scenarios[] = $this->withoutNulls($scenario);
        }

        return $scenarios;
    }

    /**
     * @param array<string,mixed> $graph
     * @return array<int,ActivatedFactor>
     */
    private function activeFactors(array $graph): array
    {
        $factors = [];
        foreach ($graph['active_factors'] as $row) {
            $factors[] = new ActivatedFactor(
                definitionCode: (string)$row['factor_definicion_codigo'],
                instanceCode: (string)$row['factor_instancia_codigo'],
                name: (string)$row['nombre'],
                flowRoute: (string)$row['ruta_flujo'],
                sign: (int)$row['signo'],
                amount: new FactorAmountRule(
                    fixedAmount: $row['monto_fijo'],
                    percentage: $row['porcentaje'],
                    baseCode: $row['base_calculo_codigo'] !== null ? (string)$row['base_calculo_codigo'] : null,
                    calculationMethodCode: $row['metodo_calculo_codigo'] !== null ? (string)$row['metodo_calculo_codigo'] : null,
                ),
                timing: new FactorTimingRule(
                    timingMode: (string)$row['modo_tiempo'],
                    startDate: $row['fecha_inicio'] !== null ? (string)$row['fecha_inicio'] : null,
                    endDate: $row['fecha_fin'] !== null ? (string)$row['fecha_fin'] : null,
                    startMonth: $row['mes_inicio'] !== null ? (int)$row['mes_inicio'] : null,
                    endMonth: $row['mes_fin'] !== null ? (int)$row['mes_fin'] : null,
                    eventReferenceCode: $row['evento_referencia_codigo'] !== null ? (string)$row['evento_referencia_codigo'] : null,
                    eventOffsetMonths: $row['desfase_evento_meses'] !== null ? (int)$row['desfase_evento_meses'] : null,
                    frequencyMonths: $row['frecuencia_meses'] !== null ? (int)$row['frecuencia_meses'] : null,
                ),
                informationScenarioCode: $row['escenario_info_codigo'] !== null ? (string)$row['escenario_info_codigo'] : null,
                contractScenarioCode: $row['escenario_contrato_codigo'] !== null ? (string)$row['escenario_contrato_codigo'] : null,
                sourceCode: $this->sourceCodeFromId($graph, $row['fuente_id']),
                indexerCode: $row['indexador_codigo'] !== null ? (string)$row['indexador_codigo'] : null,
                fixedAnnualRate: $row['tasa_fija_anual'],
                active: (int)$row['activo'] === 1,
                notes: $row['observaciones'] !== null ? (string)$row['observaciones'] : null,
                trace: is_array($row['trazabilidad_json'] ?? null) ? $row['trazabilidad_json'] : [],
                effectiveSnapshot: is_array($row['efectivo_snapshot_json'] ?? null) ? $row['efectivo_snapshot_json'] : [],
            );
        }

        return $factors;
    }

    /**
     * @param array<string,mixed> $graph
     * @return array<string,mixed>
     */
    private function sources(array $graph): array
    {
        $sources = [];
        foreach ($graph['sources'] as $source) {
            $sources[(string)$source['codigo']] = [
                'type' => $source['tipo'],
                'title' => $source['titulo'],
                'date' => $source['fecha_referencia'],
                'url' => $source['url'],
                'file' => $source['archivo_ref'],
                'notes' => $source['notas'],
                'metadata' => $source['metadata_json'] ?? [],
            ];
        }

        return $sources;
    }

    /**
     * @param array<string,mixed> $graph
     * @return array<string,mixed>
     */
    private function financing(array $graph): array
    {
        foreach ($graph['financing'] as $row) {
            if ((int)$row['activo'] === 1) {
                return array_replace([
                    'active' => true,
                    'principal' => $row['principal'] !== null ? (float)$row['principal'] : null,
                    'annual_rate' => $row['tasa_nominal_anual'] !== null ? (float)$row['tasa_nominal_anual'] : null,
                    'term_months' => $row['plazo_meses'] !== null ? (int)$row['plazo_meses'] : null,
                    'grace_months' => $row['periodo_gracia_meses'] !== null ? (int)$row['periodo_gracia_meses'] : null,
                    'amortization_method' => $row['amortizacion_metodo_codigo'],
                ], is_array($row['metadata_json'] ?? null) ? $row['metadata_json'] : []);
            }
        }

        return ['active' => false];
    }

    /**
     * @param array<string,mixed> $graph
     * @return array<string,mixed>
     */
    private function taxation(array $graph): array
    {
        foreach ($graph['taxation'] as $row) {
            if ((int)$row['activo'] === 1) {
                return array_replace([
                    'active' => true,
                    'reliability' => $row['confiabilidad'],
                    'policy_code' => $row['politica_codigo'],
                    'jurisdiction' => $row['jurisdiccion'],
                    'regime_code' => $row['regimen_codigo'],
                ], is_array($row['metadata_json'] ?? null) ? $row['metadata_json'] : []);
            }
        }

        return ['active' => false, 'basis' => 'pre_tax'];
    }

    /**
     * @param array<string,mixed> $row
     */
    private function typedValue(array $row): mixed
    {
        return match ((string)$row['tipo_valor']) {
            'number' => $row['valor_num'] !== null ? (float)$row['valor_num'] : null,
            'date' => $row['valor_fecha'],
            'bool' => $row['valor_bool'] === null ? null : ((int)$row['valor_bool'] === 1),
            default => $row['valor_texto'],
        };
    }

    /**
     * @param array<string,mixed> $graph
     */
    private function sourceCodeFromId(array $graph, mixed $sourceId): ?string
    {
        if ($sourceId === null) {
            return null;
        }
        foreach ($graph['sources'] as $source) {
            if ((int)$source['id'] === (int)$sourceId) {
                return (string)$source['codigo'];
            }
        }

        return null;
    }

    /**
     * @param array<string,mixed> $value
     * @return array<string,mixed>
     */
    private function withoutNulls(array $value): array
    {
        return array_filter($value, static fn(mixed $item): bool => $item !== null);
    }
}
