<?php
declare(strict_types=1);

class Simulacion extends BaseModel
{
    public function guardar(array $data): int
    {
        $sql = 'INSERT INTO simulaciones (
                    nombre_escenario, utilidad_antes_impuestos, tasa_impuesto_renta, tasa_impuesto_dividendos,
                    porcentaje_dividendos, porcentaje_reinversion, porcentaje_subordinada,
                    rentabilidad_subordinada, crecimiento_utilidades, resultados_json, recomendacion, creado_por
                ) VALUES (
                    :nombre_escenario, :utilidad_antes_impuestos, :tasa_impuesto_renta, :tasa_impuesto_dividendos,
                    :porcentaje_dividendos, :porcentaje_reinversion, :porcentaje_subordinada,
                    :rentabilidad_subordinada, :crecimiento_utilidades, :resultados_json, :recomendacion, :creado_por
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre_escenario' => $data['nombre_escenario'],
            'utilidad_antes_impuestos' => $data['utilidad_antes_impuestos'],
            'tasa_impuesto_renta' => $data['tasa_impuesto_renta'],
            'tasa_impuesto_dividendos' => $data['tasa_impuesto_dividendos'],
            'porcentaje_dividendos' => $data['porcentaje_dividendos'],
            'porcentaje_reinversion' => $data['porcentaje_reinversion'],
            'porcentaje_subordinada' => $data['porcentaje_subordinada'],
            'rentabilidad_subordinada' => $data['rentabilidad_subordinada'],
            'crecimiento_utilidades' => $data['crecimiento_utilidades'],
            'resultados_json' => $data['resultados_json'],
            'recomendacion' => $data['recomendacion'],
            'creado_por' => $data['creado_por'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function obtenerUltima(): ?array
    {
        $sql = 'SELECT * FROM simulaciones ORDER BY id DESC LIMIT 1';
        $stmt = $this->db->query($sql);
        $simulacion = $stmt->fetch();

        return $simulacion ?: null;
    }

    public function historial(int $limite = 10): array
    {
        $sql = 'SELECT * FROM simulaciones ORDER BY id DESC LIMIT :limite';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}