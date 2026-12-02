<?php
declare(strict_types=1);

use App\Infrastructure\Database;
use App\Infrastructure\Migrations\MigrationRepository;
use App\Infrastructure\Migrations\MigrationRunner;

$root = dirname(__DIR__);
$GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
require $root . '/vendor/autoload.php';

$db = Database::getInstance();
$version = '9999_partial_failure_probe_' . date('YmdHis');
$table = 'tmp_vp_partial_probe_' . date('YmdHis');
$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vp_migration_probe_' . bin2hex(random_bytes(4));
mkdir($dir);
$file = $dir . DIRECTORY_SEPARATOR . $version . '.php';

$migrationCode = <<<'PHP'
<?php
declare(strict_types=1);

use App\Infrastructure\Migrations\MigrationInterface;

return new class implements MigrationInterface {
    public function version(): string
    {
        return '__VERSION__';
    }

    public function description(): string
    {
        return 'Probe de falla parcial controlada';
    }

    public function up(\PDO $db): void
    {
        $db->exec('CREATE TABLE __TABLE__ (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB');
        $db->exec('ALTER TABLE __TABLE__ ADD CONSTRAINT fk_probe_missing FOREIGN KEY (id) REFERENCES tabla_que_no_existe (id)');
    }
};
PHP;

file_put_contents($file, str_replace(['__VERSION__', '__TABLE__'], [$version, $table], $migrationCode));

try {
    $runner = new MigrationRunner($db, new MigrationRepository($db));
    $failed = false;
    try {
        $runner->runDirectory($dir);
    } catch (Throwable $error) {
        $failed = true;
        echo 'migration_failed=yes' . PHP_EOL;
        echo 'failure_class=' . get_class($error) . PHP_EOL;
    }

    echo 'failure_caught=' . ($failed ? 'yes' : 'no') . PHP_EOL;
    echo 'version_marked=' . (migrationMarked($db, $version) ? 'yes' : 'no') . PHP_EOL;
    echo 'partial_table_exists=' . (tableExists($db, $table) ? 'yes' : 'no') . PHP_EOL;
} finally {
    $db->exec('DROP TABLE IF EXISTS ' . $table);
    @unlink($file);
    @rmdir($dir);
    echo 'cleanup_partial_table_exists=' . (tableExists($db, $table) ? 'yes' : 'no') . PHP_EOL;
}

function migrationMarked(PDO $db, string $version): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM app_migrations WHERE version = :version');
    $stmt->execute([':version' => $version]);

    return (int)$stmt->fetchColumn() > 0;
}

function tableExists(PDO $db, string $table): bool
{
    $stmt = $db->prepare(
        'SELECT COUNT(*)
         FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = :table_name'
    );
    $stmt->execute([':table_name' => $table]);

    return (int)$stmt->fetchColumn() > 0;
}
