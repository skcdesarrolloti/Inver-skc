<?php
declare(strict_types=1);

use App\Tests\ValoracionPropuestas\Fixtures\CasaCrespoFixture;
use App\ValoracionPropuestas\Service\CashFlowMasterEngine;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$engine = new CashFlowMasterEngine();
$cases = [
    'S02 Compra fija año 5' => [
        'scenario' => 'S02',
        'vpn' => -339630426.6332555,
        'vpn_benchmark' => -285765657.2125323,
        'delta_vpn' => -53864769.4207232,
        'tir_anual' => 0.10475967344533599,
        'mirr_anual' => 0.129120163941151,
        'payback_simple' => 60,
        'payback_descontado' => 'NO_RECUPERA',
        'indice_rentabilidad' => 0.8660235003419117,
    ],
    'S03 Original sin compra' => ['scenario' => 'S03', 'delta_vpn' => -323022051.2650753],
    'S04 Licencia negada' => ['scenario' => 'S04', 'delta_vpn' => -154495878.79514027],
    'S05 Compra indexada IPC' => ['scenario' => 'S05', 'delta_vpn' => 317460234.7915251, 'mirr_anual' => 0.1409447123108376],
    'S08 Canon equilibrado sin compra' => ['scenario' => 'S08', 'delta_vpn' => 12898552.768958807],
    'S09 Precio de equilibrio' => ['scenario' => 'S09', 'delta_vpn' => 0.0],
    'S14 Solver compra' => ['scenario' => 'S14', 'delta_vpn' => 39045711.2501516],
    'S15 Solver no compra' => ['scenario' => 'S15', 'delta_vpn' => 855615.93272],
    'S16 Solver licencia negada' => ['scenario' => 'S16', 'delta_vpn' => -79569013.868604],
];

foreach ($cases as $label => $case) {
    $metrics = $engine->calculate(CasaCrespoFixture::config($case['scenario']))->metrics;
    echo '## ' . $label . PHP_EOL;
    foreach ($case as $metric => $expected) {
        if ($metric === 'scenario') {
            continue;
        }
        $actual = $metrics[$metric]['value'] ?? null;
        if (is_numeric($expected) && is_numeric($actual)) {
            echo $metric . '|expected=' . formatNumber((float)$expected)
                . '|actual=' . formatNumber((float)$actual)
                . '|error=' . formatNumber((float)$actual - (float)$expected) . PHP_EOL;
        } else {
            echo $metric . '|expected=' . (string)$expected
                . '|actual=' . (string)$actual
                . '|match=' . ($actual === $expected ? 'yes' : 'no') . PHP_EOL;
        }
    }
    echo PHP_EOL;
}

function formatNumber(float $value): string
{
    return rtrim(rtrim(number_format($value, 12, '.', ''), '0'), '.');
}
