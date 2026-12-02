<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Domain;

final class FinancialAnalysis
{
    /**
     * @param array<string,mixed> $catalogSnapshot
     * @param array<string,mixed> $parameters
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $analysisKey,
        public readonly string $name,
        public readonly ModelVersionRef $modelVersion,
        public readonly string $currency = 'COP',
        public readonly ?string $startDate = null,
        public readonly ?string $valuationDate = null,
        public readonly ?int $horizonMonths = null,
        public readonly ?string $activeInformationScenarioCode = null,
        public readonly ?string $activeContractScenarioCode = null,
        public readonly array $catalogSnapshot = [],
        public readonly array $parameters = [],
    ) {
        if ($userId < 1) {
            throw new \InvalidArgumentException('FinancialAnalysis requiere usuario valido.');
        }
        foreach (['analysisKey' => $analysisKey, 'name' => $name, 'currency' => $currency] as $field => $value) {
            if (trim($value) === '') {
                throw new \InvalidArgumentException('FinancialAnalysis requiere ' . $field . '.');
            }
        }
        if ($horizonMonths !== null && $horizonMonths < 1) {
            throw new \InvalidArgumentException('El horizonte debe ser positivo cuando exista.');
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'analysis_key' => $this->analysisKey,
            'name' => $this->name,
            'model_version' => $this->modelVersion->toArray(),
            'currency' => $this->currency,
            'start_date' => $this->startDate,
            'valuation_date' => $this->valuationDate,
            'horizon_months' => $this->horizonMonths,
            'active_information_scenario_code' => $this->activeInformationScenarioCode,
            'active_contract_scenario_code' => $this->activeContractScenarioCode,
            'catalog_snapshot' => $this->catalogSnapshot,
            'parameters' => $this->parameters,
        ];
    }
}
