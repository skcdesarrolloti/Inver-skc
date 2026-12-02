<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service\Financial;

final class FactorEvaluator
{
    public function __construct(
        private readonly TimingResolver $timingResolver,
        private readonly AmountResolver $amountResolver,
    ) {
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public function apply(CalculationContext $context, array $rows): array
    {
        foreach ($context->config->activeFactors as $factor) {
            if (!$factor->active || !$this->appliesToScenario($factor, $context)) {
                continue;
            }
            foreach ($this->timingResolver->monthsForFactor($factor, $context) as $month) {
                if (!isset($rows[$month])) {
                    continue;
                }
                $amount = $this->amountResolver->amountForFactor($factor, $context, $rows[$month], $month) * $factor->sign;
                $bucket = $this->bucket($factor);
                if ($bucket === 'taxation' && ($context->config->taxation['active'] ?? false) !== true) {
                    continue;
                }
                if ($bucket === 'debt_service' && ($context->config->financing['active'] ?? false) !== true) {
                    continue;
                }
                $rows[$month][$bucket] = (float)($rows[$month][$bucket] ?? 0.0) + $amount;
                $rows[$month]['factor_details'][] = [
                    'factor_instance_code' => $factor->instanceCode,
                    'bucket' => $bucket,
                    'amount' => $amount,
                    'source_code' => $factor->sourceCode,
                ];
            }
        }

        return $rows;
    }

    private function appliesToScenario(object $factor, CalculationContext $context): bool
    {
        if ($factor->informationScenarioCode !== null && $factor->informationScenarioCode !== $context->config->informationScenarioCode) {
            return false;
        }

        return $factor->contractScenarioCode === null
            || $factor->contractScenarioCode === (string)($context->scenario['code'] ?? '');
    }

    private function bucket(object $factor): string
    {
        if (($factor->trace['bucket'] ?? null) === 'debt_service') {
            return 'debt_service';
        }
        if (($factor->trace['bucket'] ?? null) === 'tax') {
            return 'taxation';
        }

        return 'additional_factors';
    }
}
