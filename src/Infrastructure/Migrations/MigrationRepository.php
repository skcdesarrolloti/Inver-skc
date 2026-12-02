<?php
declare(strict_types=1);

namespace App\Infrastructure\Migrations;

use PDO;

final class MigrationRepository
{
    private const TABLE = 'app_migrations';

    public function __construct(private readonly PDO $db)
    {
    }

    public function ensureTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
                version VARCHAR(80) NOT NULL,
                description VARCHAR(255) NOT NULL,
                executed_at DATETIME NOT NULL,
                PRIMARY KEY (version)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function hasRun(string $version): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM ' . self::TABLE . ' WHERE version = :version');
        $stmt->execute([':version' => $version]);

        return (int)$stmt->fetchColumn() > 0;
    }

    public function markRun(MigrationInterface $migration): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO ' . self::TABLE . ' (version, description, executed_at)
             VALUES (:version, :description, NOW())'
        );
        $stmt->execute([
            ':version' => $migration->version(),
            ':description' => $migration->description(),
        ]);
    }
}
