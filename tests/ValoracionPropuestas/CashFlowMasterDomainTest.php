<?php
declare(strict_types=1);

namespace App\Tests\ValoracionPropuestas;

use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\Domain\FactorAmountRule;
use App\ValoracionPropuestas\Domain\FactorTimingRule;
use App\ValoracionPropuestas\Domain\FinancialAnalysis;
use App\ValoracionPropuestas\Domain\ModelVersionRef;
use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;
use App\ValoracionPropuestas\Service\Financial\ScenarioExpectedValueCalculator;
use App\ValoracionPropuestas\Support\CanonicalJson;
use App\Tests\ValoracionPropuestas\Fixtures\CasaCrespoFixture;
use PHPUnit\Framework\TestCase;

final class CashFlowMasterDomainTest extends TestCase
{
    public function testCalculationConfigAcceptsArbitraryScenarioCounts(): void
    {
        $analysis = $this->analysis(horizonMonths: 240);
        $infoScenarios = [];
        for ($i = 1; $i <= 5; $i++) {
            $infoScenarios[] = ['code' => 'INFO_' . $i, 'variables' => ['ipc' => 0.04 + ($i / 1000)]];
        }
        $contractScenarios = [];
        for ($i = 1; $i <= 23; $i++) {
            $contractScenarios[] = ['code' => 'CONTRATO_' . $i, 'outcome' => 'parametrizado'];
        }

        $config = new CashFlowCalculationConfig(
            analysis: $analysis,
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
            informationScenarios: $infoScenarios,
            contractScenarios: $contractScenarios,
            activeFactors: [$this->factor()],
        );

        $array = $config->toArray();

        self::assertCount(5, $array['information_scenarios']);
        self::assertCount(23, $array['contract_scenarios']);
        self::assertSame(240, $array['analysis']['horizon_months']);
        self::assertSame('evento_contractual', $array['active_factors'][0]['timing']['timing_mode']);
        self::assertSame('0.01', $array['active_factors'][0]['amount']['percentage']);
    }

    public function testSnapshotChecksumIsStableForSameInputAndResult(): void
    {
        $snapshot = new CashFlowResultSnapshot(
            calculationKey: 'calc_001',
            engineVersion: CashFlowMasterEngine::VERSION,
            modelVersionCode: 'lease_option_master_v1',
            informationScenarioCode: 'INFO_BASE',
            contractScenarioCode: 'CONTRATO_COMPRA',
            calculatedAt: '2026-08-25 10:00:00',
            monthlyFlow: [
                ['month' => 0, 'cash_flow' => -1000],
                ['month' => 1, 'cash_flow' => 120],
            ],
            metrics: [
                'vpn' => ['value' => 10.5, 'unit' => 'COP'],
                'dscr' => ['value' => 'N/A'],
            ],
            effectiveParameters: ['discount_rate' => 0.12],
            effectiveFactors: [$this->factor()->toArray()],
        );
        $input = ['analysis' => $this->analysis()->toArray()];

        self::assertSame($snapshot->checksum($input), $snapshot->checksum($input));
        self::assertSame('N/A', $snapshot->toArray()['metrics']['dscr']['value']);

        $sameEconomicsDifferentRun = new CashFlowResultSnapshot(
            calculationKey: 'calc_002',
            engineVersion: CashFlowMasterEngine::VERSION,
            modelVersionCode: 'lease_option_master_v1',
            informationScenarioCode: 'INFO_BASE',
            contractScenarioCode: 'CONTRATO_COMPRA',
            calculatedAt: '2026-08-25 11:00:00',
            monthlyFlow: $snapshot->monthlyFlow,
            metrics: $snapshot->metrics,
            effectiveParameters: $snapshot->effectiveParameters,
            effectiveFactors: $snapshot->effectiveFactors,
        );
        $inputWithDbNoise = $input;
        $inputWithDbNoise['analysis']['id'] = 999;
        $inputWithDbNoise['analysis']['modelo_version_id'] = 777;
        $inputWithDbNoise['analysis']['catalog_snapshot']['factor_definitions'][] = [
            'id' => 1,
            'modelo_version_id' => 2,
            'codigo' => 'F001',
            'actualizado_at' => '2026-08-25 11:00:00',
        ];
        $inputWithoutDbNoise = $input;
        $inputWithoutDbNoise['analysis']['catalog_snapshot']['factor_definitions'][] = ['codigo' => 'F001'];

        self::assertSame(
            $snapshot->checksum($inputWithoutDbNoise),
            $sameEconomicsDifferentRun->checksum($inputWithDbNoise)
        );
    }

    public function testCanonicalJsonMakesChecksumIndependentFromAssociativeKeyOrder(): void
    {
        $left = [
            'b' => ['z' => 1, 'a' => ['two' => 2, 'one' => 1]],
            'a' => 10,
        ];
        $right = [
            'a' => 10,
            'b' => ['a' => ['one' => 1, 'two' => 2], 'z' => 1],
        ];

        self::assertSame(CanonicalJson::encode($left), CanonicalJson::encode($right));
        self::assertSame(CanonicalJson::hash($left), CanonicalJson::hash($right));
    }

    public function testEconomicChecksumChangesWhenRelevantFactorDefinitionChanges(): void
    {
        $factor = $this->factor();
        $input = [
            'analysis' => $this->analysis()->toArray(),
            'active_factors' => [$factor->toArray()],
        ];
        $snapshot = new CashFlowResultSnapshot(
            calculationKey: 'calc_001',
            engineVersion: CashFlowMasterEngine::VERSION,
            modelVersionCode: 'lease_option_master_v1',
            informationScenarioCode: 'INFO_BASE',
            contractScenarioCode: 'CONTRATO_COMPRA',
            calculatedAt: '2026-08-25 10:00:00',
            monthlyFlow: [['month' => 0, 'cash_flow_total' => -1000]],
            metrics: ['vpn' => ['value' => -1000]],
            effectiveParameters: ['indexers' => ['IPC' => ['annual_rate' => 0.04]]],
            effectiveFactors: [$factor->toArray()],
        );

        $changedFactor = $factor->toArray();
        $changedFactor['amount']['calculation_method_code'] = 'porcentaje_base';
        $changedFactor['amount']['percentage'] = '0.01';
        $changedFactor['amount']['base_code'] = 'purchase_price';
        $changedFactor['indexer_code'] = 'IPC';
        $changedInput = $input;
        $changedInput['active_factors'] = [$changedFactor];
        $changedSnapshot = new CashFlowResultSnapshot(
            calculationKey: 'calc_002',
            engineVersion: CashFlowMasterEngine::VERSION,
            modelVersionCode: 'lease_option_master_v1',
            informationScenarioCode: 'INFO_BASE',
            contractScenarioCode: 'CONTRATO_COMPRA',
            calculatedAt: '2026-08-25 10:05:00',
            monthlyFlow: $snapshot->monthlyFlow,
            metrics: $snapshot->metrics,
            effectiveParameters: $snapshot->effectiveParameters,
            effectiveFactors: [$changedFactor],
        );

        self::assertNotSame(
            $snapshot->checksum($input),
            $changedSnapshot->checksum($changedInput)
        );
    }

    public function testCasaCrespoFixedPurchaseYearFiveMatchesExcelRegression(): void
    {
        $result = (new CashFlowMasterEngine())->calculate(CasaCrespoFixture::config('S02'));
        $metrics = $result->metrics;

        self::assertEqualsWithDelta(-339630426.6332555, $metrics['vpn']['value'], 0.05);
        self::assertEqualsWithDelta(-285765657.2125323, $metrics['vpn_benchmark']['value'], 0.05);
        self::assertEqualsWithDelta(-53864769.4207232, $metrics['delta_vpn']['value'], 0.05);
        self::assertEqualsWithDelta(0.10475967344533599, $metrics['tir_anual']['value'], 0.00000001);
        self::assertEqualsWithDelta(0.129120163941151, $metrics['mirr_anual']['value'], 0.00000001);
        self::assertSame(60, $metrics['payback_simple']['value']);
        self::assertSame('NO_RECUPERA', $metrics['payback_descontado']['value']);
        self::assertEqualsWithDelta(0.8660235003419117, $metrics['indice_rentabilidad']['value'], 0.00000001);
        self::assertSame('NEGOCIAR', $metrics['decision']['value']);
        self::assertSame('N/A', $metrics['dscr_minimo']['value']);
    }

    public function testCasaCrespoScenarioDeltasMatchExcelRegression(): void
    {
        $expected = [
            'S03' => -323022051.2650753,
            'S04' => -154495878.79514027,
            'S05' => 317460234.7915251,
            'S08' => 12898552.768958807,
            'S09' => 0.0,
            'S14' => 39045711.2501516,
            'S15' => 855615.93272,
            'S16' => -79569013.868604,
        ];
        foreach ($expected as $scenarioCode => $deltaVpn) {
            $metrics = (new CashFlowMasterEngine())->calculate(CasaCrespoFixture::config($scenarioCode))->metrics;
            self::assertEqualsWithDelta($deltaVpn, $metrics['delta_vpn']['value'], 0.10, $scenarioCode);
        }

        $indexedMetrics = (new CashFlowMasterEngine())->calculate(CasaCrespoFixture::config('S05'))->metrics;
        self::assertEqualsWithDelta(0.1409447123108376, $indexedMetrics['mirr_anual']['value'], 0.00000001);
    }

    public function testSyntheticDimensionsExerciseGenericEngine(): void
    {
        $factorMonthly = new ActivatedFactor(
            definitionCode: 'F_POS',
            instanceCode: 'F_POS_MENSUAL',
            name: 'Ingreso mensual',
            flowRoute: 'event',
            sign: 1,
            amount: new FactorAmountRule(100, null, null, 'valor_fijo'),
            timing: new FactorTimingRule('mes_proyecto', startMonth: 1, endMonth: 12, frequencyMonths: 1),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
        );
        $factorQuarterly = new ActivatedFactor(
            definitionCode: 'F_NEG',
            instanceCode: 'F_NEG_TRIMESTRAL',
            name: 'Egreso trimestral',
            flowRoute: 'event',
            sign: -1,
            amount: new FactorAmountRule(30, null, null, 'valor_fijo'),
            timing: new FactorTimingRule('mes_proyecto', startMonth: 3, endMonth: 12, frequencyMonths: 3),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
        );
        $factorAnnualIndexed = new ActivatedFactor(
            definitionCode: 'F_IDX',
            instanceCode: 'F_IDX_ANUAL',
            name: 'Ingreso anual indexado',
            flowRoute: 'event',
            sign: 1,
            amount: new FactorAmountRule(120, null, null, 'valor_fijo'),
            timing: new FactorTimingRule('mes_proyecto', startMonth: 12, endMonth: 24, frequencyMonths: 12),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
            indexerCode: 'IPC',
        );
        $factorByDate = new ActivatedFactor(
            definitionCode: 'F_DATE',
            instanceCode: 'F_DATE_REAL',
            name: 'Factor fecha real',
            flowRoute: 'event',
            sign: 1,
            amount: new FactorAmountRule(77, null, null, 'valor_fijo'),
            timing: new FactorTimingRule('fecha_real', startDate: '2026-04-01'),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
        );
        $factorEventOffset = new ActivatedFactor(
            definitionCode: 'F_EVENT',
            instanceCode: 'F_EVENT_OFFSET',
            name: 'Evento antes de compra',
            flowRoute: 'event',
            sign: -1,
            amount: new FactorAmountRule(null, 0.01, 'purchase_price', 'porcentaje_base'),
            timing: new FactorTimingRule('evento_contractual', eventReferenceCode: 'compra', eventOffsetMonths: -2),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
        );
        $taxFactor = new ActivatedFactor(
            definitionCode: 'F_TAX',
            instanceCode: 'F_TAX_INACTIVE',
            name: 'Tributo parametrizado inactivo',
            flowRoute: 'tax',
            sign: -1,
            amount: new FactorAmountRule(999, null, null, 'valor_fijo'),
            timing: new FactorTimingRule('mes_proyecto', startMonth: 1),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: 'CONTRATO_23',
            trace: ['bucket' => 'tax'],
        );

        $config = $this->syntheticConfig('CONTRATO_23', [$factorMonthly, $factorQuarterly, $factorAnnualIndexed, $factorByDate, $factorEventOffset, $taxFactor]);
        $result = (new CashFlowMasterEngine())->calculate($config);
        $rows = $result->monthlyFlow;

        self::assertCount(25, $rows);
        self::assertCount(5, $config->informationScenarios);
        self::assertCount(23, $config->contractScenarios);
        self::assertEqualsWithDelta(147.0, $rows[3]['additional_factors'], 0.000001);
        self::assertGreaterThan(0.0, $rows[12]['additional_factors']);
        self::assertLessThan(0.0, $rows[10]['additional_factors']);
        self::assertEqualsWithDelta(500.0, $rows[12]['purchase_credit_from_rent'], 0.000001);
        self::assertEqualsWithDelta(0.0, $rows[1]['taxation'], 0.000001);
        self::assertSame('N/A', $result->metrics['dscr_minimo']['value']);

        $debtResult = (new CashFlowMasterEngine())->calculate($this->syntheticConfig('CONTRATO_23', [], ['active' => true, 'principal' => 10000, 'annual_rate' => 0.12, 'term_months' => 12, 'start_month' => 0]));
        self::assertIsFloat($debtResult->metrics['dscr_minimo']['value']);
    }

    public function testExpectedValueRequiresProbabilitiesToSumToOne(): void
    {
        $calculator = new ScenarioExpectedValueCalculator();

        self::assertEqualsWithDelta(15.0, $calculator->expectedValue([
            ['probability' => 0.25, 'value' => 0.0],
            ['probability' => 0.75, 'value' => 20.0],
        ]), 0.000001);

        $this->expectException(\InvalidArgumentException::class);
        $calculator->expectedValue([
            ['probability' => 0.20, 'value' => 0.0],
            ['probability' => 0.20, 'value' => 20.0],
        ]);
    }

    public function testTaxationRequiresReliableSourceWhenActivated(): void
    {
        $engine = new CashFlowMasterEngine();
        $config = new CashFlowCalculationConfig(
            analysis: $this->analysis(),
            informationScenarioCode: 'INFO_BASE',
            contractScenarioCode: 'CONTRATO_BASE',
            taxation: ['active' => true]
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('fuente confiable');

        $engine->calculate($config);
    }

    private function analysis(?int $horizonMonths = null): FinancialAnalysis
    {
        return new FinancialAnalysis(
            userId: 1,
            analysisKey: 'VP_TEST',
            name: 'Valoracion generica',
            modelVersion: new ModelVersionRef('lease_option_master_v1', '1.0.0', CashFlowMasterEngine::VERSION),
            horizonMonths: $horizonMonths,
            activeInformationScenarioCode: 'INFO_BASE',
            activeContractScenarioCode: 'CONTRATO_BASE',
            catalogSnapshot: ['frozen' => true],
        );
    }

    private function factor(): ActivatedFactor
    {
        return new ActivatedFactor(
            definitionCode: 'F_CANON',
            instanceCode: 'F_CANON_001',
            name: 'Canon mensual parametrizado',
            flowRoute: 'canon',
            sign: 1,
            amount: new FactorAmountRule(fixedAmount: null, percentage: 0.01, baseCode: 'valor_inmueble', calculationMethodCode: 'porcentaje_base'),
            timing: new FactorTimingRule(timingMode: 'evento_contractual', eventReferenceCode: 'inicio_contrato', eventOffsetMonths: 0, frequencyMonths: 1),
            informationScenarioCode: 'INFO_BASE',
            contractScenarioCode: 'CONTRATO_BASE',
            sourceCode: 'FUENTE_TEST',
            effectiveSnapshot: ['frozen' => true],
        );
    }

    /**
     * @param array<int,ActivatedFactor> $factors
     * @param array<string,mixed> $financing
     */
    private function syntheticConfig(string $scenarioCode, array $factors, array $financing = ['active' => false]): CashFlowCalculationConfig
    {
        $contractScenarios = [];
        for ($i = 1; $i <= 23; $i++) {
            $contractScenarios[] = [
                'code' => 'CONTRATO_' . $i,
                'is_benchmark' => $i === 1,
                'outcome' => $i === 23 ? 'Compra' : 'Retiene',
                'canon_route_code' => $i === 1 ? 'benchmark' : 'custom',
                'event_month' => $i === 23 ? 12 : 24,
                'purchase_price_method' => $i === 23 ? 'fixed' : 'none',
                'purchase_price_base' => 20000,
                'stop_rent_after_event' => $i === 23,
                'relet_after_event' => false,
                'purchase_credit_percent' => $i === 23 ? 0.10 : 0.0,
                'purchase_credit_start_month' => 1,
                'purchase_credit_end_month' => 12,
            ];
        }
        $infoScenarios = [];
        for ($i = 1; $i <= 5; $i++) {
            $infoScenarios[] = ['code' => 'INFO_' . $i, 'name' => 'Info ' . $i];
        }

        return new CashFlowCalculationConfig(
            analysis: new FinancialAnalysis(
                userId: 1,
                analysisKey: 'SYNTHETIC',
                name: 'Sintetico',
                modelVersion: new ModelVersionRef('lease_option_master_v1', '1.0.0', CashFlowMasterEngine::VERSION),
                currency: 'COP',
                startDate: '2026-01-01',
                horizonMonths: 24,
                activeInformationScenarioCode: 'INFO_5',
                activeContractScenarioCode: $scenarioCode,
                catalogSnapshot: ['synthetic' => true],
                parameters: [
                    'property_value' => 100000,
                    'property_appreciation_annual' => 0.03,
                    'discount_rate_annual' => 0.10,
                    'mirr_finance_rate_annual' => 0.10,
                    'mirr_reinvestment_rate_annual' => 0.10,
                    'canon_growth_annual' => 0.02,
                    'deposit' => 0,
                    'benchmark_contract_scenario_code' => 'CONTRATO_1',
                    'benchmark_canon_route_code' => 'benchmark',
                    'indexers' => ['IPC' => ['annual_rate' => 0.04]],
                    'canon_routes' => [
                        'benchmark' => ['segments' => [['from_month' => 1, 'to_month' => 24, 'amount' => 4000, 'growth_origin_month' => 1]]],
                        'custom' => ['segments' => [['from_month' => 1, 'to_month' => 24, 'amount' => 5000, 'growth_origin_month' => 1]]],
                    ],
                ],
            ),
            informationScenarioCode: 'INFO_5',
            contractScenarioCode: $scenarioCode,
            informationScenarios: $infoScenarios,
            contractScenarios: $contractScenarios,
            activeFactors: $factors,
            financing: $financing,
            taxation: ['active' => false, 'basis' => 'pre_tax'],
        );
    }
}
