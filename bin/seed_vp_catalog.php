<?php
declare(strict_types=1);

use App\Infrastructure\Database;
use App\ValoracionPropuestas\Seed\LeaseOptionMasterV1Seeder;

$root = dirname(__DIR__);
$GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
require $root . '/vendor/autoload.php';

$result = (new LeaseOptionMasterV1Seeder(Database::getInstance()))->run();

foreach ($result as $label => $count) {
    echo $label . '=' . $count . PHP_EOL;
}
