<?php
declare(strict_types=1);

namespace App\Tests\ValoracionPropuestas;

use App\Infrastructure\Database;
use App\ValoracionPropuestas\Application\FinancialAnalysisAssembler;
use App\ValoracionPropuestas\Application\FinancialAnalysisCalculationService;
use App\ValoracionPropuestas\Application\IntegrityService;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;
use App\ValoracionPropuestas\Repository\AnalysisRepository;
use App\ValoracionPropuestas\Repository\CatalogRepository;
use App\ValoracionPropuestas\Seed\CasaCrespoAnalysisSeeder;
use App\ValoracionPropuestas\Seed\CasaCrespoRegressionData;
use App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class FinancialAnalysisPersistenceTest extends TestCase
{
    private PDO $db;
    private AnalysisRepository $analyses;
    private FinancialAnalysisAssembler $assembler;
    private IntegrityService $integrity;
    private CashFlowMasterEngine $engine;
    private FinancialAnalysisCalculationService $service;
    private int $analysisId;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        $GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
        Database::reset();

        try {
            $this->db = Database::getInstance();
        } catch (\Throwable $error) {
            self::markTestSkipped('MySQL local no disponible: ' . $error->getMessage());
        }

        $catalog = new CatalogRepository($this->db);
        $this->analyses = new AnalysisRepository($this->db);
        (new LeaseOptionMasterV1Seeder($this->db))->run();
        $this->analysisId = (new CasaCrespoAnalysisSeeder($this->analyses, $catalog))->run('S02');
        $this->analyses->deleteSnapshotsByPrefix($this->analysisId, 'phpunit_');

        $this->assembler = new FinancialAnalysisAssembler($this->analyses);
        $this->integrity = new IntegrityService();
        $this->engine = new CashFlowMasterEngine();
        $this->service = new FinancialAnalysisCalculationService(
            $this->analyses,
            $this->assembler,
            $this->integrity,
            $this->engine,
        );
    }

    public function testPersistedCasaCrespoCalculationIsReproducibleAndAppendOnly(): void
    {
        $firstKey = 'phpunit_' . bin2hex(random_bytes(4));
        $secondKey = 'phpunit_' . bin2hex(random_bytes(4));

        $firstId = $this->service->calculateAndSave(
            $this->analysisId,
            CasaCrespoRegressionData::INFORMATION_SCENARIO,
            'S02',
            $firstKey,
        );
        $secondId = $this->service->calculateAndSave(
            $this->analysisId,
            CasaCrespoRegressionData::INFORMATION_SCENARIO,
            'S02',
            $secondKey,
        );

        $first = $this->analyses->snapshotByKey($this->analysisId, $firstKey);
        $second = $this->analyses->snapshotByKey($this->analysisId, $secondKey);

        self::assertNotSame($firstId, $secondId);
        self::assertIsArray($first);
        self::assertIsArray($second);
        self::assertEqualsWithDelta(-339630426.6332555, $first['metricas_json']['vpn']['value'], 0.05);
        self::assertSame(181, count($first['flujo_mensual_snapshot_json']));
        self::assertSame('ADVERTENCIAS', $first['integridad_snapshot_json']['status']);
        self::assertSame(1, $first['integridad_snapshot_json']['warnings']);
        self::assertSame('N/A', $first['metricas_json']['dscr_minimo']['value']);

        $config = $this->assembler->assemble($this->analysisId, CasaCrespoRegressionData::INFORMATION_SCENARIO, 'S02');
        $integrity = $this->integrity->evaluate($config);
        $reproduced = $this->engine->calculate($config->withOverrides(['integrity' => $integrity]));

        self::assertSame($first['checksum_sha256'], $reproduced->checksum($config->toArray()));
        self::assertSame($first['input_snapshot_json'], $second['input_snapshot_json']);
        self::assertSame($first['checksum_sha256'], $second['checksum_sha256']);
    }

    public function testSeededAcademyDocumentsEveryFactorAndApplicabilityIsParametric(): void
    {
        $general = (int)$this->db->query(
            'SELECT COUNT(*)
             FROM vp_academia_conceptos
             WHERE codigo REGEXP "^ACA[0-9]{3}$"
             AND modelo_version_id = (SELECT id FROM vp_modelo_versiones WHERE codigo = "lease_option_master_v1")'
        )->fetchColumn();
        $factorCards = (int)$this->db->query(
            'SELECT COUNT(*)
             FROM vp_academia_conceptos
             WHERE codigo REGEXP "^ACA_F[0-9]{3}$"
             AND modelo_version_id = (SELECT id FROM vp_modelo_versiones WHERE codigo = "lease_option_master_v1")'
        )->fetchColumn();
        $missing = (int)$this->db->query(
            'SELECT COUNT(*)
             FROM vp_definiciones_factor f
             LEFT JOIN vp_academia_conceptos a
               ON a.modelo_version_id = f.modelo_version_id
              AND a.codigo = f.academia_codigo
             WHERE f.modelo_version_id = (SELECT id FROM vp_modelo_versiones WHERE codigo = "lease_option_master_v1")
               AND a.id IS NULL'
        )->fetchColumn();

        self::assertSame(48, $general);
        self::assertSame(86, $factorCards);
        self::assertSame(0, $missing);

        $factorId = (int)$this->db->query(
            'SELECT id FROM vp_definiciones_factor
             WHERE codigo = "F045"
             AND modelo_version_id = (SELECT id FROM vp_modelo_versiones WHERE codigo = "lease_option_master_v1")
             LIMIT 1'
        )->fetchColumn();
        $dimensionCode = 'PHPUNIT_ESCENARIO_' . bin2hex(random_bytes(3));
        $stmt = $this->db->prepare(
            'INSERT INTO vp_factor_aplicabilidad (
                factor_definicion_id, dimension_tipo, dimension_codigo, aplica, condicion_json
            ) VALUES (
                :factor_id, "escenario_contractual", :dimension_code, 0, "{}"
            )
            ON DUPLICATE KEY UPDATE aplica = VALUES(aplica)'
        );
        $stmt->execute([':factor_id' => $factorId, ':dimension_code' => $dimensionCode]);

        try {
            $applies = (int)$this->db->query(
                'SELECT aplica
                 FROM vp_factor_aplicabilidad
                 WHERE factor_definicion_id = ' . $factorId . '
                 AND dimension_tipo = "escenario_contractual"
                 AND dimension_codigo = ' . $this->db->quote($dimensionCode)
            )->fetchColumn();

            self::assertSame(0, $applies);
        } finally {
            $this->db->exec(
                'DELETE FROM vp_factor_aplicabilidad
                 WHERE dimension_codigo = ' . $this->db->quote($dimensionCode)
            );
        }
    }

    public function testHistoricalSnapshotIsImmutableAfterCatalogChange(): void
    {
        $key = 'phpunit_immutable_' . bin2hex(random_bytes(4));
        $this->service->calculateAndSave($this->analysisId, CasaCrespoRegressionData::INFORMATION_SCENARIO, 'S02', $key);
        $before = $this->analyses->snapshotByKey($this->analysisId, $key);
        self::assertIsArray($before);

        $this->db->exec(
            'UPDATE vp_definiciones_factor
             SET nombre = CONCAT(nombre, " audit")
             WHERE codigo = "F045"
             AND modelo_version_id = (SELECT id FROM vp_modelo_versiones WHERE codigo = "lease_option_master_v1")'
        );

        $after = $this->analyses->snapshotByKey($this->analysisId, $key);
        self::assertIsArray($after);
        self::assertSame($before['checksum_sha256'], $after['checksum_sha256']);
        self::assertSame($before['input_snapshot_json'], $after['input_snapshot_json']);
        self::assertSame($before['flujo_mensual_snapshot_json'], $after['flujo_mensual_snapshot_json']);
    }

    public function testSnapshotSaveRollsBackWhenStructuredMetricInsertFails(): void
    {
        $config = $this->assembler->assemble($this->analysisId, CasaCrespoRegressionData::INFORMATION_SCENARIO, 'S02');
        $base = $this->engine->calculate($config->withOverrides(['calculation_key' => 'phpunit_bad_metric']));
        $badSnapshot = new CashFlowResultSnapshot(
            calculationKey: 'phpunit_bad_metric_' . bin2hex(random_bytes(4)),
            engineVersion: $base->engineVersion,
            modelVersionCode: $base->modelVersionCode,
            informationScenarioCode: $base->informationScenarioCode,
            contractScenarioCode: $base->contractScenarioCode,
            calculatedAt: $base->calculatedAt,
            monthlyFlow: $base->monthlyFlow,
            metrics: [str_repeat('X', 180) => ['value' => 1]],
            integrity: $base->integrity,
            effectiveParameters: $base->effectiveParameters,
            effectiveFactors: $base->effectiveFactors,
        );

        $this->expectException(\Throwable::class);
        try {
            $this->analyses->saveCalculationSnapshot($this->analysisId, $config, $badSnapshot);
        } finally {
            self::assertNull($this->analyses->snapshotByKey($this->analysisId, $badSnapshot->calculationKey));
        }
    }
}
