<?php
declare(strict_types=1);

use App\Infrastructure\Database;
use App\ValoracionPropuestas\Application\FinancialAnalysisAssembler;
use App\ValoracionPropuestas\Application\FinancialAnalysisCalculationService;
use App\ValoracionPropuestas\Application\IntegrityService;
use App\ValoracionPropuestas\Repository\AnalysisRepository;
use App\ValoracionPropuestas\Repository\CatalogRepository;
use App\ValoracionPropuestas\Seed\CasaCrespoAnalysisSeeder;
use App\ValoracionPropuestas\Seed\CasaCrespoRegressionData;
use App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;

$root = dirname(__DIR__);
$GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
require $root . '/vendor/autoload.php';

$db = Database::getInstance();
$catalog = new CatalogRepository($db);
$analyses = new AnalysisRepository($db);

$seedCounts = (new LeaseOptionMasterV1Seeder($db))->run();
$analysisId = (new CasaCrespoAnalysisSeeder($analyses, $catalog))->run('S02');

$assembler = new FinancialAnalysisAssembler($analyses);
$integrity = new IntegrityService();
$engine = new CashFlowMasterEngine();
$service = new FinancialAnalysisCalculationService($analyses, $assembler, $integrity, $engine);

$snapshotId = $service->calculateAndSave($analysisId, CasaCrespoRegressionData::INFORMATION_SCENARIO, 'S02');
$saved = $analyses->latestSnapshot($analysisId);
if ($saved === null) {
    throw new RuntimeException('No se encontro snapshot despues de calcular.');
}

$config = $assembler->assemble($analysisId, CasaCrespoRegressionData::INFORMATION_SCENARIO, 'S02');
$integritySnapshot = $integrity->evaluate($config);
$reproduced = $engine->calculate($config->withOverrides(['integrity' => $integritySnapshot]));
$reproducedChecksum = $reproduced->checksum($config->toArray());

$checksumBeforeCatalogChange = (string)$saved['checksum_sha256'];
$db->prepare(
    'UPDATE vp_definiciones_factor
     SET metadata_json = :metadata_json
     WHERE modelo_version_id = (SELECT id FROM vp_modelo_versiones WHERE codigo = :model_code)
       AND codigo = "F045"'
)->execute([
    ':model_code' => LeaseOptionMasterV1Seeder::MODEL_CODE,
    ':metadata_json' => json_encode([
        'initial_model' => LeaseOptionMasterV1Seeder::MODEL_CODE,
        'excel_code' => 'F045',
        'runtime_logic' => 'service_translation',
        'audit_catalog_change_at' => date('Y-m-d H:i:s'),
    ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
]);
$savedAfterCatalogChange = $analyses->snapshotByKey($analysisId, (string)$saved['calculation_key']);

$metrics = $saved['metricas_json'];
$flow = $saved['flujo_mensual_snapshot_json'];
$factorCount = count($saved['factores_efectivos_json']);
$findings = $saved['integridad_snapshot_json']['findings'] ?? [];

echo 'modelo=' . LeaseOptionMasterV1Seeder::MODEL_CODE . PHP_EOL;
echo 'analysis_id=' . $analysisId . PHP_EOL;
echo 'analysis_key=' . CasaCrespoRegressionData::ANALYSIS_KEY . PHP_EOL;
echo 'snapshot_id=' . $snapshotId . PHP_EOL;
echo 'calculation_key=' . $saved['calculation_key'] . PHP_EOL;
echo 'escenario_info=' . CasaCrespoRegressionData::INFORMATION_SCENARIO . PHP_EOL;
echo 'escenario_contractual=S02' . PHP_EOL;
echo 'meses=' . count($flow) . PHP_EOL;
echo 'factores_aplicados=' . $factorCount . PHP_EOL;
echo 'vpn=' . metric($metrics, 'vpn') . PHP_EOL;
echo 'delta_vpn=' . metric($metrics, 'delta_vpn') . PHP_EOL;
echo 'tir_anual=' . metric($metrics, 'tir_anual') . PHP_EOL;
echo 'mirr_anual=' . metric($metrics, 'mirr_anual') . PHP_EOL;
echo 'pi=' . metric($metrics, 'indice_rentabilidad') . PHP_EOL;
echo 'dscr_minimo=' . metric($metrics, 'dscr_minimo') . PHP_EOL;
echo 'integridad_status=' . ($saved['integridad_snapshot_json']['status'] ?? 'N/A') . PHP_EOL;
echo 'integridad_hallazgos=' . count($findings) . PHP_EOL;
echo 'checksum=' . $saved['checksum_sha256'] . PHP_EOL;
echo 'reproducible_checksum=' . ($reproducedChecksum === $saved['checksum_sha256'] ? 'yes' : 'no') . PHP_EOL;
echo 'historico_inmutable_catalog_change=' . (
    $savedAfterCatalogChange !== null
    && (string)$savedAfterCatalogChange['checksum_sha256'] === $checksumBeforeCatalogChange ? 'yes' : 'no'
) . PHP_EOL;
foreach ($seedCounts as $label => $count) {
    echo 'seed_' . $label . '=' . $count . PHP_EOL;
}

function metric(array $metrics, string $code): string
{
    $value = $metrics[$code]['value'] ?? 'N/A';
    if (is_float($value) || is_int($value)) {
        return rtrim(rtrim(number_format((float)$value, 12, '.', ''), '0'), '.');
    }

    return (string)$value;
}
