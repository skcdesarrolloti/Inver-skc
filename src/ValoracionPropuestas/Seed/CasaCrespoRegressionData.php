<?php
declare(strict_types=1);

namespace App\ValoracionPropuestas\Seed;

final class CasaCrespoRegressionData
{
    public const ANALYSIS_KEY = 'CASA_CRESPO_REGRESSION';
    public const INFORMATION_SCENARIO = 'INFO_ACTUAL';

    /**
     * @return array<string,mixed>
     */
    public static function parameters(): array
    {
        return [
            'horizon_months' => 180,
            'property_value' => 2550000000,
            'property_appreciation_annual' => 0.04,
            'discount_rate_annual' => 0.14,
            'mirr_finance_rate_annual' => 0.14,
            'mirr_reinvestment_rate_annual' => 0.14,
            'canon_growth_annual' => 0.04,
            'collection_loss_rate' => 0,
            'sales_cost_rate' => 0,
            'owner_opex_annual' => 0,
            'capex_benchmark' => 0,
            'residual_improvements_value' => 0,
            'deposit' => 15000000,
            'vacancy_months' => 2,
            'relet_rent' => 17000000,
            'benchmark_contract_scenario_code' => 'S01',
            'benchmark_canon_route_code' => 'benchmark',
            'indexers' => [
                'IPC' => ['annual_rate' => 0.04],
                'Valorizacion' => ['annual_rate' => 0.04],
            ],
            'canon_routes' => [
                'benchmark' => [
                    'segments' => [
                        ['from_month' => 1, 'to_month' => 180, 'amount' => 17000000, 'growth_origin_month' => 1],
                    ],
                ],
                'propuesta' => [
                    'segments' => [
                        ['from_month' => 1, 'to_month' => 6, 'amount' => 2000000, 'growth_rate' => 0],
                        ['from_month' => 7, 'to_month' => 24, 'amount' => 5000000, 'growth_rate' => 0],
                        ['from_month' => 25, 'to_month' => 60, 'amount' => 17000000, 'growth_origin_month' => 25],
                        ['from_month' => 61, 'to_month' => 180, 'amount' => 20000000, 'growth_origin_month' => 61],
                    ],
                ],
                'canon_equilibrado' => [
                    'base_route' => 'propuesta',
                    'adjustments' => [
                        ['from_month' => 25, 'to_month' => 180, 'amount' => 4912940.332543261, 'growth_origin_month' => 25],
                    ],
                ],
                'solver' => [
                    'segments' => [
                        ['from_month' => 1, 'to_month' => 6, 'amount' => 2000000, 'growth_rate' => 0],
                        ['from_month' => 7, 'to_month' => 24, 'amount' => 8000000, 'growth_rate' => 0],
                        ['from_month' => 25, 'to_month' => 60, 'amount' => 19000000, 'growth_origin_month' => 25],
                        ['from_month' => 61, 'to_month' => 180, 'amount' => 24500000, 'growth_origin_month' => 61],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function contractScenarios(): array
    {
        return [
            ['code' => 'S01', 'is_benchmark' => true, 'structure' => 'Benchmark', 'outcome' => 'Retiene', 'canon_route_code' => 'benchmark', 'event_month' => 180, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false],
            ['code' => 'S02', 'structure' => 'Propuesta original', 'outcome' => 'Compra', 'canon_route_code' => 'propuesta', 'event_month' => 60, 'purchase_price_method' => 'fixed', 'purchase_price_base' => 3300000000, 'stop_rent_after_event' => true, 'relet_after_event' => false, 'purchase_credit_percent' => 0, 'purchase_credit_start_month' => 1, 'purchase_credit_end_month' => 60],
            ['code' => 'S03', 'structure' => 'Propuesta original', 'outcome' => 'No compra', 'canon_route_code' => 'propuesta', 'event_month' => 180, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false],
            ['code' => 'S04', 'structure' => 'Propuesta original', 'outcome' => 'Licencia negada', 'canon_route_code' => 'propuesta', 'event_month' => 6, 'purchase_price_method' => 'none', 'stop_rent_after_event' => true, 'relet_after_event' => true],
            ['code' => 'S05', 'structure' => 'Precio opcion indexado IPC', 'outcome' => 'Compra', 'canon_route_code' => 'propuesta', 'event_month' => 60, 'purchase_price_method' => 'indexed', 'purchase_price_base' => 3300000000, 'purchase_indexer_code' => 'IPC', 'stop_rent_after_event' => true, 'relet_after_event' => false],
            ['code' => 'S08', 'structure' => 'Canon equilibrado', 'outcome' => 'No compra', 'canon_route_code' => 'canon_equilibrado', 'event_month' => 180, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false],
            ['code' => 'S09', 'structure' => 'Precio de equilibrio', 'outcome' => 'Compra', 'canon_route_code' => 'propuesta', 'event_month' => 60, 'purchase_price_method' => 'equilibrium', 'purchase_price_base' => 3403712012.5202737, 'stop_rent_after_event' => true, 'relet_after_event' => false],
            ['code' => 'S14', 'structure' => 'Contraoferta Solver', 'outcome' => 'Compra', 'canon_route_code' => 'solver', 'event_month' => 60, 'purchase_price_method' => 'fixed', 'purchase_price_base' => 3300000000, 'stop_rent_after_event' => true, 'relet_after_event' => false],
            ['code' => 'S15', 'structure' => 'Contraoferta Solver', 'outcome' => 'No compra', 'canon_route_code' => 'solver', 'event_month' => 180, 'purchase_price_method' => 'none', 'stop_rent_after_event' => false, 'relet_after_event' => false, 'contractual_payments' => [['month' => 60, 'amount' => 100000000]]],
            ['code' => 'S16', 'structure' => 'Contraoferta Solver', 'outcome' => 'Licencia negada', 'canon_route_code' => 'solver', 'event_month' => 6, 'purchase_price_method' => 'none', 'stop_rent_after_event' => true, 'relet_after_event' => true, 'contractual_payments' => [['month' => 6, 'amount' => 80000000]]],
        ];
    }
}
