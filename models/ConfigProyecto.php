<?php
declare(strict_types=1);

class ConfigProyecto
{
    private const TABLA = 'config_proyectos';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT clave, valor, tipo, descripcion FROM ' . self::TABLA . ' ORDER BY clave ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByClave(string $clave): ?array
    {
        $sql = 'SELECT clave, valor, tipo, descripcion
                FROM ' . self::TABLA . '
                WHERE clave = :clave
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['clave' => trim($clave)]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    public function saveMany(array $items): void
    {
        if ($items === []) {
            return;
        }

        $sql = "INSERT INTO " . self::TABLA . " (clave, valor, tipo, descripcion)
                VALUES (:clave, :valor, :tipo, :descripcion)
                ON DUPLICATE KEY UPDATE valor = VALUES(valor), tipo = VALUES(tipo), descripcion = VALUES(descripcion)";
        $stmt = $this->pdo->prepare($sql);

        $this->pdo->beginTransaction();

        try {
            foreach ($items as $index => $item) {
                if (!is_array($item)) {
                    throw new InvalidArgumentException(sprintf('El item %d de configuracion no es valido.', (int)$index + 1));
                }

                $stmt->execute($this->normalizarItem($item, (int)$index + 1));
            }

            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $error;
        }
    }

    public function deleteByClave(string $clave): bool
    {
        $clave = trim($clave);
        if ($clave === '') {
            return false;
        }

        $stmt = $this->pdo->prepare('DELETE FROM ' . self::TABLA . ' WHERE clave = :clave LIMIT 1');
        $stmt->execute(['clave' => $clave]);

        return $stmt->rowCount() > 0;
    }

    private function normalizarItem(array $item, int $posicion): array
    {
        $clave = trim((string)($item['clave'] ?? ''));
        if ($clave === '') {
            throw new InvalidArgumentException(sprintf('El item %d no contiene una clave valida.', $posicion));
        }

        if (!array_key_exists('valor', $item)) {
            throw new InvalidArgumentException(sprintf('El item %d no contiene el campo valor.', $posicion));
        }

        $tipo = trim((string)($item['tipo'] ?? 'string'));
        if ($tipo === '') {
            $tipo = 'string';
        }

        $descripcion = $item['descripcion'] ?? null;
        if ($descripcion !== null) {
            $descripcion = trim((string)$descripcion);
            if ($descripcion === '') {
                $descripcion = null;
            }
        }

        return [
            'clave' => $clave,
            'valor' => (string)$item['valor'],
            'tipo' => $tipo,
            'descripcion' => $descripcion,
        ];
    }
}
