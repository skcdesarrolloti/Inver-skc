<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\DTO;

use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\Domain\FinancialAnalysis;

final class CashFlowCalculationConfig
{
    /**
     * @param array<int,array<string,mixed>> $informationScenarios
     * @param array<int,array<string,mixed>> $contractScenarios
     * @param array<int,ActivatedFactor> $activeFactors
     * @param array<string,mixed> $sources
     * @param array<string,mixed> $financing
     * @param array<string,mixed> $taxation
     * @param array<string,mixed> $overrides
     */
    public function __construct(
        public readonly FinancialAnalysis $analysis,
        public readonly string $informationScenarioCode,
        public readonly string $contractScenarioCode,
        public readonly array $informationScenarios = [],
        public readonly array $contractScenarios = [],
        public readonly array $activeFactors = [],
        public readonly array $sources = [],
        public readonly array $financing = ['active' => false],
        public readonly array $taxation = ['active' => false, 'basis' => 'pre_tax'],
        public readonly array $overrides = [],
    ) {
        if (trim($informationScenarioCode) === '') {
            throw new \InvalidArgumentException('Debe indicarse escenario de informacion.');
        }
        if (trim($contractScenarioCode) === '') {
            throw new \InvalidArgumentException('Debe indicarse escenario contractual.');
        }
        foreach ($activeFactors as $factor) {
            if (!$factor instanceof ActivatedFactor) {
                throw new \InvalidArgumentException('activeFactors solo acepta ActivatedFactor.');
            }
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function toArray(): array
    {
        return [
            'analysis' => $this->analysis->toArray(),
            'information_scenario_code' => $this->informationScenarioCode,
            'contract_scenario_code' => $this->contractScenarioCode,
            'information_scenarios' => $this->informationScenarios,
            'contract_scenarios' => $this->contractScenarios,
            'active_factors' => array_map(
                static fn(ActivatedFactor $factor): array => $factor->toArray(),
                $this->activeFactors
            ),
            'sources' => $this->sources,
            'financing' => $this->financing,
            'taxation' => $this->taxation,
            'overrides' => $this->overrides,
        ];
    }

    /**
     * @param array<string,mixed> $overrides
     */
    public function withOverrides(array $overrides): self
    {
        return new self(
            analysis: $this->analysis,
            informationScenarioCode: $this->informationScenarioCode,
            contractScenarioCode: $this->contractScenarioCode,
            informationScenarios: $this->informationScenarios,
            contractScenarios: $this->contractScenarios,
            activeFactors: $this->activeFactors,
            sources: $this->sources,
            financing: $this->financing,
            taxation: $this->taxation,
            overrides: array_replace_recursive($this->overrides, $overrides),
        );
    }
}
