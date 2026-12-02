<?php
declare(strict_types=1);

class Configuracion extends BaseModel
{
    private bool $tablaVerificada = false;

    public function obtenerTodo(): array
    {
        $this->asegurarTabla();

        $stmt = $this->db->query('SELECT clave, valor FROM configuracion');
        $rows = $stmt->fetchAll();

        $config = [];
        foreach ($rows as $row) {
            $config[(string)$row['clave']] = (string)$row['valor'];
        }

        return $config;
    }

    public function obtener(string $clave, string $valorDefault = ''): string
    {
        $this->asegurarTabla();

        $stmt = $this->db->prepare('SELECT valor FROM configuracion WHERE clave = :clave LIMIT 1');
        $stmt->execute(['clave' => $clave]);
        $row = $stmt->fetch();

        return isset($row['valor']) ? (string)$row['valor'] : $valorDefault;
    }

    public function guardar(string $clave, string $valor, ?string $descripcion = null): void
    {
        $this->asegurarTabla();

        $sql = 'INSERT INTO configuracion (clave, valor, descripcion)
                VALUES (:clave, :valor, :descripcion)
                ON DUPLICATE KEY UPDATE
                    valor = VALUES(valor),
                    descripcion = COALESCE(VALUES(descripcion), descripcion)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'clave' => $clave,
            'valor' => $valor,
            'descripcion' => $descripcion,
        ]);
    }

    public function guardarMultiples(array $datos, array $descripciones = []): void
    {
        if ($datos === []) {
            return;
        }

        $this->asegurarTabla();
        $this->db->beginTransaction();

        try {
            foreach ($datos as $clave => $valor) {
                $claveCfg = trim((string)$clave);
                if ($claveCfg === '') {
                    continue;
                }

                $this->guardar(
                    $claveCfg,
                    (string)$valor,
                    isset($descripciones[$claveCfg]) ? (string)$descripciones[$claveCfg] : null
                );
            }

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
    }

    private function asegurarTabla(): void
    {
        if ($this->tablaVerificada) {
            return;
        }

        $this->tablaVerificada = true;

        $this->db->exec('CREATE TABLE IF NOT EXISTS configuracion (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            clave VARCHAR(120) NOT NULL UNIQUE,
            valor TEXT NOT NULL,
            descripcion VARCHAR(255) NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB');
    }
}
