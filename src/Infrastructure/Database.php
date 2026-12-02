<?php
declare(strict_types=1);

namespace App\Infrastructure;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Singleton de conexión a la base de datos.
 *
 * Wrapper ligero sobre PDO con auto-detección de host/puerto.
 * NO usar esta clase directamente desde controladores: usar App\Model\*.
 */
final class Database
{
    private static ?Database $instance = null;
    private ?PDO $pdo = null;

    /** @var array<string,mixed> */
    private array $config;

    /**
     * @param array<string,mixed> $config
     */
    private function __construct(array $config)
    {
        $this->config = $config;
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $config = self::loadConfig();
            self::$instance = new self($config);
        }
        return self::$instance->pdo();
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    private function pdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $candidatos = $this->buildDsnCandidates();
        $ultimoError = null;
        foreach ($candidatos as $dsn) {
            try {
                $this->pdo = new PDO(
                    $dsn,
                    (string)$this->config['usuario'],
                    (string)$this->config['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES '" . ($this->config['charset'] ?? 'utf8mb4') . "' COLLATE 'utf8mb4_unicode_ci'",
                    ]
                );
                return $this->pdo;
            } catch (PDOException $e) {
                $ultimoError = $e;
            }
        }

        throw new RuntimeException(
            'No fue posible conectar a MySQL con ninguno de los hosts/puertos configurados. Último error: ' . ($ultimoError ? $ultimoError->getMessage() : 'desconocido'),
            0,
            $ultimoError
        );
    }

    /**
     * @return string[]
     */
    private function buildDsnCandidates(): array
    {
        $host = (string)$this->config['host'];
        $puerto = (int)$this->config['puerto'];
        $nombre = (string)$this->config['nombre'];
        $charset = (string)($this->config['charset'] ?? 'utf8mb4');

        $candidatos = [];
        $candidatos[] = "mysql:host={$host};port={$puerto};dbname={$nombre};charset={$charset}";
        if ($host === 'localhost') {
            $candidatos[] = "mysql:host=127.0.0.1;port={$puerto};dbname={$nombre};charset={$charset}";
        }
        if ($puerto === 3306) {
            $candidatos[] = "mysql:host={$host};port=3307;dbname={$nombre};charset={$charset}";
        }
        return $candidatos;
    }

    /**
     * @return array<string,mixed>
     */
    private static function loadConfig(): array
    {
        $global = $GLOBALS['APP_CONFIG'] ?? null;
        if (!is_array($global) || !isset($global['db']) || !is_array($global['db'])) {
            throw new RuntimeException('Configuración de BD no disponible en $GLOBALS["APP_CONFIG"].');
        }
        return $global['db'];
    }
}
