<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Application;

use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;

final class IntegrityService
{
    /**
     * @return array{status:string,blocking_errors:int,warnings:int,findings:array<int,array<string,mixed>>}
     */
    public function evaluate(CashFlowCalculationConfig $config): array
    {
        $findings = [];
        $rules = $this->rulesByCode($config);

        $infoCodes = array_map(static fn(array $scenario): string => (string)($scenario['code'] ?? ''), $config->informationScenarios);
        if (!in_array($config->informationScenarioCode, $infoCodes, true)) {
            $findings[] = $this->finding($rules, 'escenario_info_inexistente', 'error_bloqueante', 'escenario_info', $config->informationScenarioCode, 'Escenario de informacion no existe en la instancia.');
        }

        $contractCodes = array_map(static fn(array $scenario): string => (string)($scenario['code'] ?? ''), $config->contractScenarios);
        if (!in_array($config->contractScenarioCode, $contractCodes, true)) {
            $findings[] = $this->finding($rules, 'escenario_contractual_inexistente', 'error_bloqueante', 'escenario_contractual', $config->contractScenarioCode, 'Escenario contractual no existe en la instancia.');
        }

        foreach ($config->activeFactors as $factor) {
            $this->evaluateFactor($config, $factor, $rules, $findings, $infoCodes, $contractCodes);
        }

        $this->evaluateProbabilities($config, $rules, $findings);
        $this->evaluateFinancing($config, $rules, $findings);
        $this->evaluateTaxation($config, $rules, $findings);
        $this->evaluateDoubleCounting($config, $rules, $findings);

        $blocking = count(array_filter($findings, static fn(array $finding): bool => $finding['severity'] === 'error_bloqueante'));
        $warnings = count(array_filter($findings, static fn(array $finding): bool => $finding['severity'] === 'advertencia'));

        return [
            'status' => $blocking > 0 ? 'CON_ERRORES_BLOQUEANTES' : ($warnings > 0 ? 'ADVERTENCIAS' : 'OK'),
            'blocking_errors' => $blocking,
            'warnings' => $warnings,
            'findings' => $findings,
        ];
    }

    /**
     * @param array<string,array<string,mixed>> $rules
     * @param array<int,array<string,mixed>> $findings
     * @param string[] $infoCodes
     * @param string[] $contractCodes
     */
    private function evaluateFactor(
        CashFlowCalculationConfig $config,
        ActivatedFactor $factor,
        array $rules,
        array &$findings,
        array $infoCodes,
        array $contractCodes
    ): void {
        if (!$factor->active) {
            return;
        }

        if (($factor->trace['source_required'] ?? false) === true && ($factor->sourceCode === null || $factor->sourceCode === '')) {
            $findings[] = $this->finding($rules, 'factor_sin_fuente_obligatoria', 'advertencia', 'factor', $factor->instanceCode, 'Factor activo sin fuente obligatoria.');
        }
        if (!in_array($factor->sign, [-1, 1], true)) {
            $findings[] = $this->finding($rules, 'signo_invalido', 'error_bloqueante', 'factor', $factor->instanceCode, 'El signo debe ser 1 o -1.');
        }
        if ($factor->timing->startMonth !== null && $factor->timing->startMonth < 0) {
            $findings[] = $this->finding($rules, 'fecha_mes_incoherente', 'error_bloqueante', 'factor', $factor->instanceCode, 'El mes inicial no puede ser negativo.');
        }
        if ($factor->timing->endMonth !== null && $factor->timing->endMonth < 0) {
            $findings[] = $this->finding($rules, 'fecha_mes_incoherente', 'error_bloqueante', 'factor', $factor->instanceCode, 'El mes final no puede ser negativo.');
        }
        if ($factor->timing->startMonth !== null && $factor->timing->endMonth !== null && $factor->timing->startMonth > $factor->timing->endMonth) {
            $findings[] = $this->finding($rules, 'inicio_mayor_fin', 'error_bloqueante', 'factor', $factor->instanceCode, 'El inicio del factor es posterior al fin.');
        }
        if ($factor->timing->frequencyMonths !== null && $factor->timing->frequencyMonths < 1) {
            $findings[] = $this->finding($rules, 'frecuencia_invalida', 'error_bloqueante', 'factor', $factor->instanceCode, 'La frecuencia debe ser positiva.');
        }
        if ($factor->amount->percentage !== null && ($factor->amount->baseCode === null || $factor->amount->baseCode === '')) {
            $findings[] = $this->finding($rules, 'base_faltante_porcentual', 'error_bloqueante', 'factor', $factor->instanceCode, 'Un factor porcentual requiere base de calculo.');
        }
        if ($factor->indexerCode !== null && $factor->indexerCode !== '' && $factor->indexerCode !== 'none' && $factor->indexerCode !== 'Ninguno') {
            $indexers = $config->analysis->parameters['indexers'] ?? [];
            if (!is_array($indexers) || !array_key_exists($factor->indexerCode, $indexers)) {
                $findings[] = $this->finding($rules, 'indexador_requerido_ausente', 'error_bloqueante', 'factor', $factor->instanceCode, 'El factor usa un indexador no parametrizado.');
            }
        }
        if ($factor->informationScenarioCode !== null && !in_array($factor->informationScenarioCode, $infoCodes, true)) {
            $findings[] = $this->finding($rules, 'escenario_info_inexistente', 'error_bloqueante', 'factor', $factor->instanceCode, 'El factor referencia un escenario de informacion inexistente.');
        }
        if ($factor->contractScenarioCode !== null && !in_array($factor->contractScenarioCode, $contractCodes, true)) {
            $findings[] = $this->finding($rules, 'escenario_contractual_inexistente', 'error_bloqueante', 'factor', $factor->instanceCode, 'El factor referencia un escenario contractual inexistente.');
        }
    }

    /**
     * @param array<string,array<string,mixed>> $rules
     * @param array<int,array<string,mixed>> $findings
     */
    private function evaluateProbabilities(CashFlowCalculationConfig $config, array $rules, array &$findings): void
    {
        $groups = [];
        foreach ($config->contractScenarios as $scenario) {
            if (array_key_exists('probability', $scenario) && $scenario['probability'] !== null) {
                $probability = (float)$scenario['probability'];
                if ($probability < 0.0 || $probability > 1.0) {
                    $findings[] = $this->finding($rules, 'probabilidad_fuera_rango', 'error_bloqueante', 'escenario_contractual', (string)($scenario['code'] ?? ''), 'Probabilidad fuera del rango 0..1.');
                }
                $group = (string)($scenario['probability_group_code'] ?? '');
                if ($group !== '') {
                    $groups[$group] = ($groups[$group] ?? 0.0) + $probability;
                }
            }
        }
        foreach ($groups as $group => $total) {
            if (abs($total - 1.0) > 0.000001) {
                $findings[] = $this->finding($rules, 'grupo_probabilistico_no_suma_100', 'advertencia', 'probabilidad_grupo', $group, 'El grupo probabilistico no suma 100%.', ['total' => $total]);
            }
        }
    }

    /**
     * @param array<string,array<string,mixed>> $rules
     * @param array<int,array<string,mixed>> $findings
     */
    private function evaluateFinancing(CashFlowCalculationConfig $config, array $rules, array &$findings): void
    {
        if (($config->financing['active'] ?? false) !== true) {
            return;
        }
        foreach (['principal', 'annual_rate', 'term_months'] as $key) {
            if (!isset($config->financing[$key]) || $config->financing[$key] === '') {
                $findings[] = $this->finding($rules, 'deuda_incompleta', 'error_bloqueante', 'financiacion', $key, 'La deuda activa tiene parametros incompletos.');
            }
        }
    }

    /**
     * @param array<string,array<string,mixed>> $rules
     * @param array<int,array<string,mixed>> $findings
     */
    private function evaluateTaxation(CashFlowCalculationConfig $config, array $rules, array &$findings): void
    {
        if (($config->taxation['active'] ?? false) !== true) {
            return;
        }
        if (($config->taxation['reliable_source'] ?? '') === '') {
            $findings[] = $this->finding($rules, 'tributacion_activa_sin_parametros', 'error_bloqueante', 'tributacion', 'principal', 'La tributacion activa requiere parametros y fuente confiable.');
        }
    }

    /**
     * @param array<string,array<string,mixed>> $rules
     * @param array<int,array<string,mixed>> $findings
     */
    private function evaluateDoubleCounting(CashFlowCalculationConfig $config, array $rules, array &$findings): void
    {
        $buckets = [];
        foreach ($config->activeFactors as $factor) {
            if (($factor->trace['double_count_group'] ?? '') === '') {
                continue;
            }
            $key = (string)$factor->trace['double_count_group'] . '|' . ($factor->contractScenarioCode ?? '*');
            $buckets[$key][] = $factor->instanceCode;
        }
        foreach ($buckets as $key => $instances) {
            if (count($instances) > 1) {
                $findings[] = $this->finding($rules, 'doble_contabilizacion_nucleo_evento', 'advertencia', 'factor_grupo', $key, 'Posible doble contabilizacion entre nucleo y evento.', ['instances' => $instances]);
            }
        }
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private function rulesByCode(CashFlowCalculationConfig $config): array
    {
        $rules = [];
        foreach (($config->analysis->catalogSnapshot['integrity_rules'] ?? []) as $rule) {
            if (is_array($rule)) {
                $rules[(string)$rule['codigo']] = $rule;
            }
        }

        return $rules;
    }

    /**
     * @param array<string,array<string,mixed>> $rules
     * @param array<string,mixed> $metadata
     * @return array<string,mixed>
     */
    private function finding(
        array $rules,
        string $code,
        string $fallbackSeverity,
        string $targetType,
        string $targetCode,
        string $message,
        array $metadata = []
    ): array {
        $rule = $rules[$code] ?? [];

        return [
            'rule_code' => $code,
            'severity' => (string)($rule['severidad_default'] ?? $fallbackSeverity),
            'status' => 'abierto',
            'target_type' => $targetType,
            'target_code' => $targetCode,
            'message' => (string)($rule['mensaje_default'] ?? $message),
            'metadata' => $metadata,
        ];
    }
}
