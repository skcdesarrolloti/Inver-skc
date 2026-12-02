<?php
declare(strict_types=1);

namespace App\Tests\ValoracionPropuestas;

use App\Infrastructure\Database;
use PHPUnit\Framework\TestCase;

final class ValoracionPropuestasAutosaveTest extends TestCase
{
    private \PDO $db;
    private \ValoracionPropuesta $model;
    private string $analysisKey;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 2);
        $GLOBALS['APP_CONFIG'] = require $root . '/config/app.php';
        require_once $root . '/models/ValoracionPropuesta.php';
        Database::reset();

        try {
            $this->db = Database::getInstance();
        } catch (\Throwable $error) {
            self::markTestSkipped('MySQL local no disponible: ' . $error->getMessage());
        }

        $this->model = new \ValoracionPropuesta();
        $this->model->asegurarTabla();
        $this->analysisKey = 'PHPUNIT_AUTOSAVE_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (!isset($this->db, $this->analysisKey)) {
            return;
        }

        $this->db->exec(
            'DELETE FROM valoracion_propuestas_autosave_log WHERE analisis_clave = ' . $this->db->quote($this->analysisKey)
        );
        $this->db->exec(
            'DELETE FROM valoracion_propuestas WHERE analisis_clave = ' . $this->db->quote($this->analysisKey)
        );
    }

    public function testAutosavePersistsPartialDraftAndDoesNotCreateOfficialSnapshot(): void
    {
        $snapshotsBefore = $this->officialSnapshotCount();

        $response = $this->model->autosave(
            1,
            $this->analysisKey,
            'Borrador parcial',
            ['canonReferencia' => 17000000],
            [],
            0,
            'datos-base',
            null,
            null
        );

        $row = $this->model->obtener(1, $this->analysisKey);
        self::assertTrue($response['ok']);
        self::assertSame(1, $response['revision']);
        self::assertIsArray($row);
        self::assertSame(1, (int)$row['revision']);
        self::assertSame(['canonReferencia' => 17000000], json_decode((string)$row['payload_json'], true));
        self::assertNotEmpty($row['borrador_checksum']);
        self::assertSame($snapshotsBefore, $this->officialSnapshotCount());
    }

    public function testAutosaveRejectsStaleRevisionWithoutOverwritingCurrentDraft(): void
    {
        $first = $this->model->autosave(
            1,
            $this->analysisKey,
            'Primera version',
            ['canonReferencia' => 17000000],
            ['vpn_benchmark' => -100],
            null,
            'datos-base'
        );

        $conflict = $this->model->autosave(
            1,
            $this->analysisKey,
            'Respuesta vieja',
            ['canonReferencia' => 1],
            ['vpn_benchmark' => 1],
            0,
            'datos-base'
        );

        $row = $this->model->obtener(1, $this->analysisKey);
        self::assertTrue($first['ok']);
        self::assertFalse($conflict['ok']);
        self::assertTrue($conflict['conflict']);
        self::assertSame(1, $conflict['revision']);
        self::assertIsArray($row);
        self::assertSame(['canonReferencia' => 17000000], json_decode((string)$row['payload_json'], true));
    }

    public function testAutosaveRetryWithCurrentRevisionPersistsAndCreatesAuditLog(): void
    {
        $first = $this->model->autosave(
            1,
            $this->analysisKey,
            'Version uno',
            ['canonReferencia' => 17000000],
            [],
            null,
            'datos-base'
        );
        $second = $this->model->autosave(
            1,
            $this->analysisKey,
            'Version dos',
            ['canonReferencia' => 18000000, 'precioOpcion' => 3300000000],
            ['vpn_benchmark' => -200],
            (int)$first['revision'],
            'propuesta'
        );

        $logs = $this->model->listarAutosaveLogs(1, $this->analysisKey);
        $row = $this->model->obtener(1, $this->analysisKey);
        self::assertTrue($second['ok']);
        self::assertSame(2, $second['revision']);
        self::assertCount(2, $logs);
        self::assertIsArray($row);
        self::assertSame(2, (int)$row['revision']);
        self::assertSame('Version dos', $row['titulo']);
        self::assertSame(['canonReferencia' => 18000000, 'precioOpcion' => 3300000000], json_decode((string)$row['payload_json'], true));
    }

    private function officialSnapshotCount(): int
    {
        $stmt = $this->db->query(
            'SELECT COUNT(*)
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = "vp_calculo_snapshots"'
        );
        if ((int)$stmt->fetchColumn() === 0) {
            return 0;
        }

        return (int)$this->db->query('SELECT COUNT(*) FROM vp_calculo_snapshots')->fetchColumn();
    }
}
