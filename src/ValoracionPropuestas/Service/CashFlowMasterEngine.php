<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Service;

use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;
use App\ValoracionPropuestas\Service\Financial\AmountResolver;
use App\ValoracionPropuestas\Service\Financial\BasisResolver;
use App\ValoracionPropuestas\Service\Financial\CalculationContext;
use App\ValoracionPropuestas\Service\Financial\CanonRouteResolver;
use App\ValoracionPropuestas\Service\Financial\ContractScenarioResolver;
use App\ValoracionPropuestas\Service\Financial\DebtServiceCalculator;
use App\ValoracionPropuestas\Service\Financial\FactorEvaluator;
use App\ValoracionPropuestas\Service\Financial\FinancialMetricsCalculator;
use App\ValoracionPropuestas\Service\Financial\FlowScenarioCalculator;
use App\ValoracionPropuestas\Service\Financial\IndexationResolver;
use App\ValoracionPropuestas\Service\Financial\TimingResolver;

final class CashFlowMasterEngine implements CashFlowMasterEngineInterface
{
    public const VERSION = 'CashFlowMasterEngine:v1';

    private readonly ContractScenarioResolver $scenarioResolver;
    private readonly FlowScenarioCalculator $flowCalculator;
    private readonly FinancialMetricsCalculator $metricsCalculator;

    public function __construct(
        ?ContractScenarioResolver $scenarioResolver = null,
        ?FlowScenarioCalculator $flowCalculator = null,
        ?FinancialMetricsCalculator $metricsCalculator = null,
    ) {
        $indexationResolver = new IndexationResolver();
        $this->scenarioResolver = $scenarioResolver ?? new ContractScenarioResolver();
        $this->flowCalculator = $flowCalculator ?? new FlowScenarioCalculator(
            new CanonRouteResolver(),
            $indexationResolver,
            new FactorEvaluator(
                new TimingResolver(),
                new AmountResolver(new BasisResolver(), $indexationResolver),
            ),
            new DebtServiceCalculator(),
        );
        $this->metricsCalculator = $metricsCalculator ?? new FinancialMetricsCalculator();
    }

    public function engineVersion(): string
    {
        return self::VERSION;
    }

    public function calculate(CashFlowCalculationConfig $config): CashFlowResultSnapshot
    {
        $this->validateConfigBoundary($config);

        $activeScenario = $this->scenarioResolver->active($config);
        $benchmarkScenario = $this->scenarioResolver->benchmark($config);
        $activeContext = CalculationContext::fromConfig($config, $activeScenario);
        $benchmarkContext = CalculationContext::fromConfig($config, $benchmarkScenario);

        $active = $this->flowCalculator->calculate($activeContext);
        $benchmark = $this->flowCalculator->calculate($benchmarkContext);
        $metrics = $this->metricsCalculator->metrics(
            $active['cash_flows'],
            $activeContext->discountRateMonthly,
            $activeContext->mirrFinanceRateMonthly,
            $activeContext->mirrReinvestmentRateMonthly,
            $benchmark['cash_flows'],
            $active['rows'],
        );
        $metrics['decision'] = [
            'value' => ((float)($metrics['delta_vpn']['value'] ?? -INF)) >= 0.0 ? 'ACEPTABLE' : 'NEGOCIAR',
        ];

        return new CashFlowResultSnapshot(
            calculationKey: $this->calculationKey($config, (string)($activeScenario['code'] ?? '')),
            engineVersion: $this->engineVersion(),
            modelVersionCode: $config->analysis->modelVersion->code,
            informationScenarioCode: $config->informationScenarioCode,
            contractScenarioCode: (string)($activeScenario['code'] ?? $config->contractScenarioCode),
            calculatedAt: (string)($config->overrides['calculated_at'] ?? date('Y-m-d H:i:s')),
            monthlyFlow: $active['rows'],
            metrics: $metrics,
            integrity: is_array($config->overrides['integrity'] ?? null) ? $config->overrides['integrity'] : [],
            effectiveParameters: $config->analysis->parameters,
            effectiveFactors: array_map(static fn($factor): array => $factor->toArray(), $config->activeFactors),
        );
    }

    private function validateConfigBoundary(CashFlowCalculationConfig $config): void
    {
        $analysis = $config->analysis;
        if ($analysis->horizonMonths !== null && $analysis->horizonMonths < 1) {
            throw new \InvalidArgumentException('El horizonte de calculo debe ser positivo.');
        }
        if (($config->taxation['active'] ?? false) === true && trim((string)($config->taxation['reliable_source'] ?? '')) === '') {
            throw new \InvalidArgumentException('La tributacion activa requiere fuente confiable.');
        }
    }

    private function calculationKey(CashFlowCalculationConfig $config, string $scenarioCode): string
    {
        if (isset($config->overrides['calculation_key']) && trim((string)$config->overrides['calculation_key']) !== '') {
            return (string)$config->overrides['calculation_key'];
        }

        $raw = implode('|', [
            $this->engineVersion(),
            $config->analysis->analysisKey,
            $config->informationScenarioCode,
            $scenarioCode,
            microtime(true),
        ]);

        return 'cfm_' . substr(hash('sha256', $raw), 0, 24);
    }
}
