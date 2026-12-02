<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Domain;

final class ActivatedFactor
{
    public readonly ?string $fixedAnnualRate;

    /**
     * @param array<string,mixed> $trace
     * @param array<string,mixed> $effectiveSnapshot
     */
    public function __construct(
        public readonly string $definitionCode,
        public readonly string $instanceCode,
        public readonly string $name,
        public readonly string $flowRoute,
        public readonly int $sign,
        public readonly FactorAmountRule $amount,
        public readonly FactorTimingRule $timing,
        public readonly ?string $informationScenarioCode = null,
        public readonly ?string $contractScenarioCode = null,
        public readonly ?string $sourceCode = null,
        public readonly ?string $indexerCode = null,
        int|float|string|null $fixedAnnualRate = null,
        public readonly bool $active = true,
        public readonly ?string $notes = null,
        public readonly array $trace = [],
        public readonly array $effectiveSnapshot = [],
    ) {
        foreach (['definitionCode' => $definitionCode, 'instanceCode' => $instanceCode, 'name' => $name, 'flowRoute' => $flowRoute] as $field => $value) {
            if (trim($value) === '') {
                throw new \InvalidArgumentException('ActivatedFactor requiere ' . $field . '.');
            }
        }
        if (!in_array($sign, [-1, 1], true)) {
            throw new \InvalidArgumentException('El signo efectivo debe ser 1 o -1.');
        }
        $this->fixedAnnualRate = $this->normalizeDecimal($fixedAnnualRate);
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'definition_code' => $this->definitionCode,
            'instance_code' => $this->instanceCode,
            'name' => $this->name,
            'flow_route' => $this->flowRoute,
            'sign' => $this->sign,
            'amount' => $this->amount->toArray(),
            'timing' => $this->timing->toArray(),
            'information_scenario_code' => $this->informationScenarioCode,
            'contract_scenario_code' => $this->contractScenarioCode,
            'source_code' => $this->sourceCode,
            'indexer_code' => $this->indexerCode,
            'fixed_annual_rate' => $this->fixedAnnualRate,
            'active' => $this->active,
            'notes' => $this->notes,
            'trace' => $this->trace,
            'effective_snapshot' => $this->effectiveSnapshot,
        ];
    }

    private function normalizeDecimal(int|float|string|null $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('La tasa fija anual debe ser numerica.');
        }

        return (string)$value;
    }
}
