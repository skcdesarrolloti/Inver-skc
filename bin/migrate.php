<?php
declare(strict_types=1);

use App\Infrastructure\Database;
use App\Infrastructure\Migrations\MigrationRepository;
use App\Infrastructure\Migrations\MigrationRunner;

$root = dirname(__DIR__);
$GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
require $root . '/vendor/autoload.php';

$db = Database::getInstance();
$runner = new MigrationRunner($db, new MigrationRepository($db));
$results = $runner->runDirectory($root . '/database/migrations');

foreach ($results as $result) {
    echo '[' . $result['status'] . '] ' . $result['version'] . ' - ' . $result['description'] . PHP_EOL;
}
