<?php
declare(strict_types=1);

class Proyeccion extends BaseModel
{
    public function guardar(array $data): int
    {
        $sql = 'INSERT INTO proyecciones (
                    nombre_proyeccion, capital_inicial, tipo_aporte, aporte_periodico,
                    rentabilidad_anual, crecimiento_utilidades, porcentaje_utilidades_capitalizadas,
                    numero_inmuebles_proyectados, renta_esperada, valorizacion_esperada,
                    detalle_json, creado_por
                ) VALUES (
                    :nombre_proyeccion, :capital_inicial, :tipo_aporte, :aporte_periodico,
                    :rentabilidad_anual, :crecimiento_utilidades, :porcentaje_utilidades_capitalizadas,
                    :numero_inmuebles_proyectados, :renta_esperada, :valorizacion_esperada,
                    :detalle_json, :creado_por
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre_proyeccion' => $data['nombre_proyeccion'],
            'capital_inicial' => $data['capital_inicial'],
            'tipo_aporte' => $data['tipo_aporte'],
            'aporte_periodico' => $data['aporte_periodico'],
            'rentabilidad_anual' => $data['rentabilidad_anual'],
            'crecimiento_utilidades' => $data['crecimiento_utilidades'],
            'porcentaje_utilidades_capitalizadas' => $data['porcentaje_utilidades_capitalizadas'],
            'numero_inmuebles_proyectados' => $data['numero_inmuebles_proyectados'],
            'renta_esperada' => $data['renta_esperada'],
            'valorizacion_esperada' => $data['valorizacion_esperada'],
            'detalle_json' => $data['detalle_json'],
            'creado_por' => $data['creado_por'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function obtenerUltima(): ?array
    {
        $sql = 'SELECT * FROM proyecciones ORDER BY id DESC LIMIT 1';
        $stmt = $this->db->query($sql);
        $proyeccion = $stmt->fetch();

        return $proyeccion ?: null;
    }
}