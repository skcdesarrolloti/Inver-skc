<?php
declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use InvalidArgumentException;
use PDO;
use RuntimeException;

final class MigrationRunner
{
    public function __construct(
        private readonly PDO $db,
        private readonly MigrationRepository $repository
    ) {
    }

    /**
     * @return array<int,array{version:string,description:string,status:string}>
     */
    public function runDirectory(string $directory): array
    {
        if (!is_dir($directory)) {
            throw new InvalidArgumentException('Directorio de migraciones no existe: ' . $directory);
        }

        $this->repository->ensureTable();
        $files = glob(rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files, SORT_STRING);

        $results = [];
        foreach ($files as $file) {
            $migration = require $file;
            if (!$migration instanceof MigrationInterface) {
                throw new RuntimeException('La migracion no implementa MigrationInterface: ' . $file);
            }

            if ($this->repository->hasRun($migration->version())) {
                $results[] = [
                    'version' => $migration->version(),
                    'description' => $migration->description(),
                    'status' => 'skipped',
                ];
                continue;
            }

            $migration->up($this->db);
            $this->repository->markRun($migration);

            $results[] = [
                'version' => $migration->version(),
                'description' => $migration->description(),
                'status' => 'executed',
            ];
        }

        return $results;
    }
}
