<?php
declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\PosesionAHPService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PosesionAHPServiceTest extends TestCase
{
    private PosesionAHPService $service;

    protected function setUp(): void
    {
        $this->service = new PosesionAHPService();
    }

    public function testGeometricPriorityVectorAndConsistencyForPerfectMatrix(): void
    {
        $source = [1.0, 2.0, 4.0, 7.0, 9.0];
        $matrix = $this->ratioMatrix($source);
        $metrics = $this->service->analyzeMatrix($matrix);

        self::assertEqualsWithDelta(1.0, array_sum($metrics['weights']), 1.0e-12);
        self::assertEqualsWithDelta(0.0, $metrics['cr'], 1.0e-12);
        self::assertEqualsWithDelta(9.0 / 23.0, $metrics['weights'][4], 1.0e-12);
    }

    public function testPanelMatricesAreAggregatedCellByCellWithGeometricMean(): void
    {
        $first = $this->ratioMatrix([1, 2, 3, 5, 8]);
        $second = $this->ratioMatrix([1, 3, 4, 7, 9]);
        $aggregate = $this->service->aggregateMatrices([$first, $second]);

        self::assertEqualsWithDelta(sqrt($first[0][4] * $second[0][4]), $aggregate[0][4], 1.0e-12);
        self::assertEqualsWithDelta(1.0, $aggregate[0][4] * $aggregate[4][0], 1.0e-12);
    }

    public function testRecoveredFourFactorConsultantMatricesUseTheAuthoritativeServiceCr(): void
    {
        $matrices = [
            'Laura' => [
                [1, 1 / 6, 1 / 9, 1],
                [6, 1, 1 / 6, 4],
                [9, 6, 1, 9],
                [1, 1 / 4, 1 / 9, 1],
            ],
            'Katty' => [
                [1, 1 / 4, 1 / 9, 1],
                [4, 1, 1 / 2, 3],
                [9, 2, 1, 7],
                [1, 1 / 3, 1 / 7, 1],
            ],
            'Julliane' => [
                [1, 1 / 6, 1 / 9, 1],
                [6, 1, 1 / 6, 3],
                [9, 6, 1, 7],
                [1, 1 / 3, 1 / 7, 1],
            ],
        ];

        $expectedCr = [
            'Laura' => 0.07197512582889816,
            'Katty' => 0.004253409532311097,
            'Julliane' => 0.07932271763704685,
        ];
        $vectors = [];

        foreach ($matrices as $name => $matrix) {
            $metrics = $this->service->analyzeMatrix($matrix);
            $vectors[] = $metrics['weights'];

            self::assertEqualsWithDelta($expectedCr[$name], $metrics['cr'], 1.0e-12, $name);
            self::assertLessThanOrEqual($this->service->consistencyThreshold(4), $metrics['cr'], $name);
        }

        $consolidated = $this->service->aggregateVectorsGeometric($vectors);

        self::assertEqualsWithDelta(0.05994752775238848, $consolidated[0], 1.0e-12);
        self::assertEqualsWithDelta(0.22437432211294078, $consolidated[1], 1.0e-12);
        self::assertEqualsWithDelta(0.6455110241683596, $consolidated[2], 1.0e-12);
        self::assertEqualsWithDelta(0.07016712596631115, $consolidated[3], 1.0e-12);
    }

    public function testIdealizationMakesTheMostFavorablePriorityEqualOne(): void
    {
        $idealized = $this->service->idealizeLevelPriorities([0.04, 0.08, 0.16, 0.28, 0.44]);

        self::assertSame(1.0, $idealized['muy_favorable']);
        self::assertEqualsWithDelta(0.16 / 0.44, $idealized['intermedio'], 1.0e-12);
    }

    public function testGlobalWeightUsesOnlyNeutralFactorAndLocalWeights(): void
    {
        self::assertEqualsWithDelta(0.12, $this->service->globalWeight(0.30, 0.40), 1.0e-12);
    }

    public function testCoefficientComplementAndMonetaryValueUseFullPrecision(): void
    {
        $weights = [
            ['subfactor_code' => 'SF1', 'global_weight' => 0.40],
            ['subfactor_code' => 'SF2', 'global_weight' => 0.60],
        ];
        $ratings = [
            'SF1' => ['level' => 'favorable', 'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Prueba coherente'],
            'SF2' => ['level' => 'intermedio', 'evidence' => 'Visita', 'source' => 'Inspeccion', 'justification' => 'Prueba mixta'],
        ];
        $levels = [
            'muy_desfavorable' => 0.10,
            'desfavorable' => 0.25,
            'intermedio' => 0.50,
            'favorable' => 0.80,
            'muy_favorable' => 1.00,
        ];
        $result = $this->service->calculateResult($weights, $ratings, $levels, 123456789.25);

        self::assertEqualsWithDelta(0.62, $result['coefficient'], 1.0e-12);
        self::assertEqualsWithDelta(0.38, $result['affectation'], 1.0e-12);
        self::assertEqualsWithDelta(1.0, $result['coefficient'] + $result['affectation'], 1.0e-12);
        self::assertEqualsWithDelta(76543209.335, $result['possession_value'], 1.0e-6);
        self::assertEqualsWithDelta(1.0, $result['global_weight_sum'], 1.0e-12);
    }

    public function testMissingEvidenceNeverProducesAnAutomaticRating(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta evidencia observada del subfactor SF1.');
        $this->service->calculateResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 1.0]],
            ['SF1' => ['level' => 'favorable', 'evidence' => '', 'source' => 'Expediente', 'justification' => 'Texto']],
            array_combine(PosesionAHPService::LEVELS, [0.1, 0.2, 0.4, 0.7, 1.0]),
            1000000.0
        );
    }

    public function testMissingCategoryNeverProducesAnAutomaticValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('no es valida');
        $this->service->calculateResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 1.0]],
            ['SF1' => ['level' => '', 'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Texto']],
            array_combine(PosesionAHPService::LEVELS, [0.1, 0.2, 0.4, 0.7, 1.0]),
            1000000.0
        );
    }

    public function testGlobalWeightsMustSumToOne(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('deben sumar 1,0000');
        $this->service->calculateResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 0.9]],
            ['SF1' => ['level' => 'favorable', 'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Texto']],
            array_combine(PosesionAHPService::LEVELS, [0.1, 0.2, 0.4, 0.7, 1.0]),
            1000000.0
        );
    }

    public function testDirectIncidenceConsolidationProducesAuditableCoefficient(): void
    {
        $weights = [
            ['subfactor_code' => 'SF1', 'global_weight' => 0.40],
            ['subfactor_code' => 'SF2', 'global_weight' => 0.60],
        ];
        $ratings = [
            'SF1' => [
                'consultant_incidence' => ['C1' => 0.20, 'C2' => 0.30],
                'observed_degree' => 0.50,
                'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Prueba suficiente',
            ],
            'SF2' => [
                'consultant_incidence' => ['C1' => 0.10, 'C2' => 0.20],
                'observed_degree' => 0.80,
                'evidence' => 'Visita', 'source' => 'Inspeccion', 'justification' => 'Prueba directa',
            ],
        ];

        $result = $this->service->calculateIncidenceResult($weights, $ratings, ['C1', 'C2'], 1000000.0);

        self::assertEqualsWithDelta(0.68, $result['coefficient'], 1.0e-12);
        self::assertEqualsWithDelta(0.68, $result['affectation'], 1.0e-12);
        self::assertEqualsWithDelta(0.32, $result['complement'], 1.0e-12);
        self::assertEqualsWithDelta(680000.0, $result['possession_value'], 1.0e-8);
        self::assertEqualsWithDelta(1.0, $result['global_weight_sum'], 1.0e-12);
        self::assertEqualsWithDelta(0.25, $result['rows'][0]['consensus']['median'], 1.0e-12);
        self::assertEqualsWithDelta(0.10, $result['rows'][0]['consensus']['range'], 1.0e-12);
        self::assertSame('green', $result['rows'][0]['consensus']['color']);
        self::assertSame(2, $result['rows'][0]['consensus']['count']);
    }

    public function testFourFactorVersionUsesObservedSubfactorDegreesWithoutAutomaticOverride(): void
    {
        $weights = [
            ['factor_code' => 'F1', 'subfactor_code' => 'F1_S1', 'global_weight' => 0.06],
            ['factor_code' => 'F6', 'subfactor_code' => 'F6_S1', 'global_weight' => 0.22],
            ['factor_code' => 'F2', 'subfactor_code' => 'F2_S1', 'global_weight' => 0.65],
            ['factor_code' => 'F3', 'subfactor_code' => 'F3_S1', 'global_weight' => 0.07],
        ];
        $ratings = [];
        foreach ($weights as $row) {
            $ratings[$row['subfactor_code']] = [
                'consultant_incidence' => ['C1' => 0.10],
                'observed_degree' => 0.10,
                'evidence' => 'Acta',
                'source' => 'Expediente',
                'justification' => 'Soporte revisado',
            ];
        }

        $result = $this->service->calculateIncidenceResult($weights, $ratings, ['C1'], 1000000.0);

        self::assertSame('subfactor_favorable_degree_by_nature_v3', $result['method']);
        self::assertEqualsWithDelta(0.10, $result['coefficient'], 1.0e-12);
        self::assertEqualsWithDelta(100000.0, $result['possession_value'], 1.0e-8);
        self::assertEqualsWithDelta(0.10, $result['rows'][0]['entered_observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.10, $result['rows'][0]['observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.10, $result['rows'][0]['favorable_degree'], 1.0e-12);
        self::assertFalse($result['rows'][0]['recovered_intensity_applied']);
    }

    public function testInverseSubfactorUsesComplementAsFavorableDegree(): void
    {
        $weights = [
            ['subfactor_code' => 'F2_S1', 'global_weight' => 1.0, 'nature' => 'Inversa'],
        ];
        $ratings = [
            'F2_S1' => [
                'consultant_incidence' => ['C1' => 0.70],
                'observed_degree' => 0.75,
                'evidence' => 'Actuacion judicial',
                'source' => 'Expediente',
                'justification' => 'La oposicion observada es alta y reduce el grado favorable.',
            ],
        ];

        $result = $this->service->calculateIncidenceResult($weights, $ratings, ['C1'], 1000000.0);

        self::assertSame('subfactor_favorable_degree_by_nature_v3', $result['method']);
        self::assertEqualsWithDelta(0.25, $result['coefficient'], 1.0e-12);
        self::assertEqualsWithDelta(0.75, $result['rows'][0]['entered_observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.25, $result['rows'][0]['observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.25, $result['rows'][0]['favorable_degree'], 1.0e-12);
        self::assertSame('Inversa', $result['rows'][0]['degree_conversion']['nature']);
        self::assertSame('D favorable = 1 - riesgo/oposicion observada', $result['rows'][0]['degree_conversion']['formula']);
    }

    public function testRecoveredFourFactorMatricesProduceTheReferencePossessionValue(): void
    {
        $matrices = [
            [
                [1, 1 / 6, 1 / 9, 1],
                [6, 1, 1 / 6, 4],
                [9, 6, 1, 9],
                [1, 1 / 4, 1 / 9, 1],
            ],
            [
                [1, 1 / 4, 1 / 9, 1],
                [4, 1, 1 / 2, 3],
                [9, 2, 1, 7],
                [1, 1 / 3, 1 / 7, 1],
            ],
            [
                [1, 1 / 6, 1 / 9, 1],
                [6, 1, 1 / 6, 3],
                [9, 6, 1, 7],
                [1, 1 / 3, 1 / 7, 1],
            ],
        ];
        $factorCodes = ['F1', 'F6', 'F2', 'F3'];
        $vectors = array_map(fn(array $matrix): array => $this->service->analyzeMatrix($matrix)['weights'], $matrices);
        $consolidated = $this->service->aggregateVectorsGeometric($vectors);
        $weights = [];
        $ratings = [];
        foreach ($factorCodes as $index => $factorCode) {
            $subfactorCode = $factorCode . '_S1';
            $weights[] = [
                'factor_code' => $factorCode,
                'subfactor_code' => $subfactorCode,
                'global_weight' => $consolidated[$index],
            ];
            $observedDegrees = [
                'F1' => 0.75,
                'F6' => 0.50,
                'F2' => 0.25,
                'F3' => 0.75,
            ];
            $ratings[$subfactorCode] = [
                'consultant_incidence' => ['C1' => 0.10],
                'observed_degree' => $observedDegrees[$factorCode],
                'evidence' => 'Acta',
                'source' => 'Expediente',
                'justification' => 'Soporte revisado',
            ];
        }

        $result = $this->service->calculateIncidenceResult($weights, $ratings, ['C1'], 290047500.0);

        self::assertSame('subfactor_favorable_degree_by_nature_v3', $result['method']);
        self::assertEqualsWithDelta(0.371150907388, $result['coefficient'], 1.0e-12);
        self::assertEqualsWithDelta(107651392.81, $result['possession_value'], 0.01);
        self::assertEqualsWithDelta(0.75, $result['rows'][0]['observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.50, $result['rows'][1]['observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.25, $result['rows'][2]['observed_degree'], 1.0e-12);
        self::assertEqualsWithDelta(0.75, $result['rows'][3]['observed_degree'], 1.0e-12);
    }

    public function testDirectIncidenceRequiresEveryConsultant(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('incidencia individual');
        $this->service->calculateIncidenceResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 1.0]],
            ['SF1' => [
                'consultant_incidence' => ['C1' => 0.20],
                'observed_degree' => 0.50,
                'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Texto',
            ]],
            ['C1', 'C2'],
            1000000.0
        );
    }

    public function testDirectIncidenceRequiresEvidenceAndObservedDegree(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('grado observado');
        $this->service->calculateIncidenceResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 1.0]],
            ['SF1' => [
                'consultant_incidence' => ['C1' => 0.20],
                'observed_degree' => '',
                'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Texto',
            ]],
            ['C1'],
            1000000.0
        );
    }

    public function testRedConsensusRequiresTechnicalDivergenceJustification(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('semaforo estadistico');
        $this->service->calculateIncidenceResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 1.0]],
            ['SF1' => [
                'consultant_incidence' => ['C1' => 0.10, 'C2' => 0.80],
                'observed_degree' => 0.50,
                'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Texto',
            ]],
            ['C1', 'C2'],
            1000000.0
        );
    }

    public function testRedConsensusIsAcceptedAndAuditedWhenDivergenceIsExplained(): void
    {
        $result = $this->service->calculateIncidenceResult(
            [['subfactor_code' => 'SF1', 'global_weight' => 1.0]],
            ['SF1' => [
                'consultant_incidence' => ['C1' => 0.10, 'C2' => 0.80],
                'observed_degree' => 0.50,
                'evidence' => 'Acta', 'source' => 'Expediente', 'justification' => 'Texto',
                'divergence_justification' => 'Los participantes valoraron antecedentes probatorios de alcance diferente.',
            ]],
            ['C1', 'C2'],
            1000000.0
        );

        self::assertSame('red', $result['rows'][0]['consensus']['color']);
        self::assertTrue($result['rows'][0]['consensus']['requires_justification']);
        self::assertEqualsWithDelta(0.70, $result['rows'][0]['consensus']['range'], 1.0e-12);
        self::assertSame(
            'Los participantes valoraron antecedentes probatorios de alcance diferente.',
            $result['rows'][0]['divergence_justification']
        );
    }

    /** @param array<int,int|float> $priorities */
    private function ratioMatrix(array $priorities): array
    {
        $matrix = [];
        foreach ($priorities as $i => $left) {
            $matrix[$i] = [];
            foreach ($priorities as $right) {
                $matrix[$i][] = (float)$left / (float)$right;
            }
        }
        return $matrix;
    }
}
