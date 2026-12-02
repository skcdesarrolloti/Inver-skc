<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use App\Infrastructure\Database;

/**
 * BaseModel: conexión PDO lista y helpers comunes (prepare/execute).
 *
 * Las clases Model extienden de aquí y heredan:
 *   - $this->db (PDO)
 *   - $this->fetchAll($sql, $params)
 *   - $this->fetchOne($sql, $params)
 *   - $this->execute($sql, $params) -> int (filas afectadas)
 *   - $this->insert($tabla, $data) -> string (last insert id)
 *   - $this->update($tabla, $data, $where, $whereParams) -> int
 *   - $this->delete($tabla, $where, $whereParams) -> int
 */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    /**
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string,mixed> $params
     */
    protected function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * @param array<string,mixed> $data
     */
    protected function insert(string $tabla, array $data): string
    {
        $columnas = array_keys($data);
        $placeholders = array_map(static fn(string $c): string => ':' . $c, $columnas);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $tabla,
            implode(', ', $columnas),
            implode(', ', $placeholders)
        );
        $stmt = $this->db->prepare($sql);
        $params = [];
        foreach ($data as $col => $val) {
            $params[':' . $col] = $val;
        }
        $stmt->execute($params);
        return $this->db->lastInsertId();
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $whereParams
     */
    protected function update(string $tabla, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        $params = [];
        foreach ($data as $col => $val) {
            $sets[] = $col . ' = :set_' . $col;
            $params[':set_' . $col] = $val;
        }
        foreach ($whereParams as $k => $v) {
            $params[':' . ltrim($k, ':')] = $v;
        }
        $sql = sprintf('UPDATE %s SET %s WHERE %s', $tabla, implode(', ', $sets), $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * @param array<string,mixed> $whereParams
     */
    protected function delete(string $tabla, string $where, array $whereParams = []): int
    {
        $sql = sprintf('DELETE FROM %s WHERE %s', $tabla, $where);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($whereParams);
        return $stmt->rowCount();
    }
}
