<?php
declare(strict_types=1);

class Inmueble extends BaseModel
{
    public function resumenGeneral(): array
    {
        $sql = 'SELECT COUNT(*) AS total_inmuebles, COALESCE(SUM(valor_comercial), 0) AS valor_patrimonial
                FROM inmuebles
                WHERE estado = "activo"';

        $stmt = $this->db->query($sql);
        $resumen = $stmt->fetch();

        return [
            'total_inmuebles' => (int)($resumen['total_inmuebles'] ?? 0),
            'valor_patrimonial' => (float)($resumen['valor_patrimonial'] ?? 0),
        ];
    }

    public function listarParaContextoPatrimonial(int $limite = 500): array
    {
        $limite = max(1, min(2000, $limite));

        try {
            $sql = 'SELECT
                        id,
                        nombre,
                        valor_comercial,
                        valor_fiscal,
                        tipo_uso,
                        estado,
                        fecha_adquisicion
                    FROM inmuebles
                    WHERE estado IN ("activo", "en_analisis")
                    ORDER BY created_at DESC, id DESC
                    LIMIT ' . (int)$limite;

            $stmt = $this->db->query($sql);
            return $stmt->fetchAll() ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    public function obtenerPorId(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        try {
            $sql = 'SELECT
                        id,
                        nombre,
                        valor_comercial,
                        valor_fiscal,
                        tipo_uso,
                        estado,
                        fecha_adquisicion
                    FROM inmuebles
                    WHERE id = :id
                    LIMIT 1';

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $id]);
            $fila = $stmt->fetch();
            return $fila ?: null;
        } catch (Throwable) {
            return null;
        }
    }
}
