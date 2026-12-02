<?php
declare(strict_types=1);

use App\Infrastructure\Database;
use App\ValoracionPropuestas\Domain\ActivatedFactor;
use App\ValoracionPropuestas\Domain\FactorAmountRule;
use App\ValoracionPropuestas\Domain\FactorTimingRule;
use App\ValoracionPropuestas\Domain\FinancialAnalysis;
use App\ValoracionPropuestas\Domain\ModelVersionRef;
use App\ValoracionPropuestas\DTO\CashFlowCalculationConfig;
use App\ValoracionPropuestas\DTO\CashFlowResultSnapshot;
use App\ValoracionPropuestas\Repository\AnalysisRepository;
use App\ValoracionPropuestas\Repository\CatalogRepository;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;
use App\ValoracionPropuestas\Support\CanonicalJson;

$root = dirname(__DIR__);
$GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
require $root . '/vendor/autoload.php';
require_once $root . '/helpers/functions.php';

$classes = [
    CashFlowMasterEngine::class,
    CashFlowCalculationConfig::class,
    CashFlowResultSnapshot::class,
    AnalysisRepository::class,
    CatalogRepository::class,
    CanonicalJson::class,
];

echo 'autoload=' . (array_reduce(
    $classes,
    static fn(bool $ok, string $class): bool => $ok && class_exists($class),
    true
) ? 'ok' : 'failed') . PHP_EOL;

$db = Database::getInstance();
$catalog = new CatalogRepository($db);
$model = $catalog->findModelVersion('lease_option_master_v1');
if (!$model instanceof ModelVersionRef) {
    throw new RuntimeException('No existe lease_option_master_v1.');
}

$repo = new AnalysisRepository($db);
$analysisKey = 'AUDIT_FASE1_' . date('Ymd_His');
$analysis = new FinancialAnalysis(
    userId: 1,
    analysisKey: $analysisKey,
    name: 'Auditoria Fase 1.1',
    modelVersion: $model,
    currency: 'COP',
    startDate: '2026-08-25',
    valuationDate: '2026-08-25',
    horizonMonths: 240,
    activeInformationScenarioCode: 'INFO_AUDIT',
    activeContractScenarioCode: 'CONTRATO_AUDIT',
    catalogSnapshot: $catalog->snapshotForModelVersion($model->code),
);

$analysisId = $repo->createAnalysis($analysis);
$factor = new ActivatedFactor(
    definitionCode: 'F_AUDIT',
    instanceCode: 'F_AUDIT_001',
    name: 'Factor de auditoria',
    flowRoute: 'audit',
    sign: 1,
    amount: new FactorAmountRule(1000.0, null, null, 'monto_fijo'),
    timing: new FactorTimingRule('mes_proyecto', startMonth: 1, endMonth: 2, frequencyMonths: 1),
    informationScenarioCode: 'INFO_AUDIT',
    contractScenarioCode: 'CONTRATO_AUDIT',
    sourceCode: 'FUENTE_AUDIT',
    effectiveSnapshot: ['audit' => true],
);
$config = new CashFlowCalculationConfig(
    analysis: $analysis,
    informationScenarioCode: 'INFO_AUDIT',
    contractScenarioCode: 'CONTRATO_AUDIT',
    informationScenarios: [['code' => 'INFO_AUDIT']],
    contractScenarios: [['code' => 'CONTRATO_AUDIT']],
    activeFactors: [$factor],
    financing: ['active' => false],
    taxation: ['active' => false, 'basis' => 'pre_tax'],
);

try {
    $firstSnapshot = snapshot('calc_v1', $factor);
    $secondSnapshot = snapshot('calc_v2', $factor);
    $firstId = $repo->saveCalculationSnapshot($analysisId, $config, $firstSnapshot);
    $secondId = $repo->saveCalculationSnapshot($analysisId, $config, $secondSnapshot);

    $count = fetchScalar(
        $db,
        'SELECT COUNT(*) FROM vp_calculo_snapshots WHERE analisis_id = :analysis_id',
        [':analysis_id' => $analysisId]
    );
    echo 'snapshots_for_analysis=' . $count . PHP_EOL;
    echo 'snapshot_ids=' . $firstId . ',' . $secondId . PHP_EOL;

    $duplicateRejected = false;
    try {
        $repo->saveCalculationSnapshot($analysisId, $config, $firstSnapshot);
    } catch (PDOException) {
        $duplicateRejected = true;
    }
    echo 'duplicate_calculation_key_rejected=' . ($duplicateRejected ? 'yes' : 'no') . PHP_EOL;

    $fkRejected = false;
    try {
        $stmt = $db->prepare(
            'INSERT INTO vp_calculo_snapshots (
                analisis_id, calculation_key, version_motor, modelo_version_codigo,
                escenario_info_codigo, escenario_contrato_codigo, calculado_at,
                input_snapshot_json, parametros_efectivos_json, factores_efectivos_json,
                flujo_mensual_snapshot_json, metricas_json, checksum_sha256
            ) VALUES (
                999999999, "fk_probe", "CashFlowMasterEngine:v1", "lease_option_master_v1",
                "INFO", "CONTRATO", NOW(), "{}", "{}", "[]", "[]", "{}", REPEAT("0", 64)
            )'
        );
        $stmt->execute();
    } catch (PDOException) {
        $fkRejected = true;
    }
    echo 'invalid_fk_rejected=' . ($fkRejected ? 'yes' : 'no') . PHP_EOL;
} finally {
    $stmt = $db->prepare('DELETE FROM vp_analisis_financieros WHERE id = :id');
    $stmt->execute([':id' => $analysisId]);
    echo 'cleanup_remaining_snapshots=' . fetchScalar(
        $db,
        'SELECT COUNT(*) FROM vp_calculo_snapshots WHERE analisis_id = :analysis_id',
        [':analysis_id' => $analysisId]
    ) . PHP_EOL;
}

function snapshot(string $key, ActivatedFactor $factor): CashFlowResultSnapshot
{
    return new CashFlowResultSnapshot(
        calculationKey: $key,
        engineVersion: CashFlowMasterEngine::VERSION,
        modelVersionCode: 'lease_option_master_v1',
        informationScenarioCode: 'INFO_AUDIT',
        contractScenarioCode: 'CONTRATO_AUDIT',
        calculatedAt: date('Y-m-d H:i:s'),
        monthlyFlow: [
            ['month' => 0, 'cash_flow' => -1000],
            ['month' => 1, 'cash_flow' => 100],
        ],
        metrics: [
            'vpn' => ['value' => -900, 'unit' => 'COP'],
            'dscr' => ['value' => 'N/A'],
        ],
        effectiveParameters: ['audit' => true],
        effectiveFactors: [$factor->toArray()],
    );
}

/**
 * @param array<string,mixed> $params
 */
function fetchScalar(PDO $db, string $sql, array $params = []): string
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();

    return is_scalar($value) ? (string)$value : '';
}
