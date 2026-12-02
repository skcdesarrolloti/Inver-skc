<?php
declare(strict_types=1);

class InformeGRI extends BaseModel
{
    private array $plantilla = [
        'carta_representante' => 'Carta del representante legal',
        'perfil_organizacion' => 'Perfil de la organizacion',
        'gobierno_corporativo' => 'Gobierno corporativo',
        'resultados_economicos' => 'Resultados economicos',
        'estrategia_empresarial' => 'Estrategia empresarial',
        'sostenibilidad_transparencia' => 'Sostenibilidad y transparencia',
        'perspectivas_siguiente_anio' => 'Perspectivas del siguiente ano',
    ];

    public function seccionesPlantilla(): array
    {
        $secciones = [];
        $orden = 1;

        foreach ($this->plantilla as $clave => $titulo) {
            $secciones[$clave] = [
                'titulo' => $titulo,
                'contenido' => '',
                'orden' => $orden,
            ];
            $orden++;
        }

        return $secciones;
    }

    public function obtenerUltimo(): ?array
    {
        $sql = 'SELECT * FROM informes_gri ORDER BY id DESC LIMIT 1';
        $stmt = $this->db->query($sql);
        $informe = $stmt->fetch();

        if (!$informe) {
            return null;
        }

        return $this->hidratar((array)$informe);
    }

    public function obtenerPorId(int $id): ?array
    {
        $sql = 'SELECT * FROM informes_gri WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $informe = $stmt->fetch();

        if (!$informe) {
            return null;
        }

        return $this->hidratar((array)$informe);
    }

    public function guardar(array $informe, array $secciones, int $idUsuario): int
    {
        $this->db->beginTransaction();

        try {
            $idInforme = (int)($informe['id'] ?? 0);

            if ($idInforme > 0) {
                $sqlActualizar = 'UPDATE informes_gri
                                 SET titulo = :titulo, anio_informe = :anio_informe, estado = :estado, updated_at = NOW()
                                 WHERE id = :id';
                $stmt = $this->db->prepare($sqlActualizar);
                $stmt->execute([
                    'titulo' => $informe['titulo'],
                    'anio_informe' => $informe['anio_informe'],
                    'estado' => $informe['estado'],
                    'id' => $idInforme,
                ]);
            } else {
                $sqlCrear = 'INSERT INTO informes_gri (titulo, anio_informe, estado, creado_por)
                            VALUES (:titulo, :anio_informe, :estado, :creado_por)';
                $stmt = $this->db->prepare($sqlCrear);
                $stmt->execute([
                    'titulo' => $informe['titulo'],
                    'anio_informe' => $informe['anio_informe'],
                    'estado' => $informe['estado'],
                    'creado_por' => $idUsuario,
                ]);

                $idInforme = (int)$this->db->lastInsertId();
            }

            $sqlSeccion = 'INSERT INTO secciones_informe (informe_id, clave, titulo, contenido, orden_seccion)
                           VALUES (:informe_id, :clave, :titulo, :contenido, :orden_seccion)
                           ON DUPLICATE KEY UPDATE
                               titulo = VALUES(titulo),
                               contenido = VALUES(contenido),
                               orden_seccion = VALUES(orden_seccion)';

            $stmtSeccion = $this->db->prepare($sqlSeccion);
            $orden = 1;

            foreach ($this->plantilla as $clave => $titulo) {
                $stmtSeccion->execute([
                    'informe_id' => $idInforme,
                    'clave' => $clave,
                    'titulo' => $titulo,
                    'contenido' => trim((string)($secciones[$clave] ?? '')),
                    'orden_seccion' => $orden,
                ]);
                $orden++;
            }

            $this->db->commit();
            return $idInforme;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function hidratar(array $informe): array
    {
        $informe['secciones'] = $this->obtenerSecciones((int)$informe['id']);
        return $informe;
    }

    private function obtenerSecciones(int $idInforme): array
    {
        $secciones = $this->seccionesPlantilla();

        $sql = 'SELECT clave, titulo, contenido, orden_seccion
                FROM secciones_informe
                WHERE informe_id = :informe_id
                ORDER BY orden_seccion ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['informe_id' => $idInforme]);

        foreach ($stmt->fetchAll() as $fila) {
            $clave = $fila['clave'];
            if (!isset($secciones[$clave])) {
                continue;
            }

            $secciones[$clave]['titulo'] = $fila['titulo'];
            $secciones[$clave]['contenido'] = $fila['contenido'];
            $secciones[$clave]['orden'] = (int)$fila['orden_seccion'];
        }

        return $secciones;
    }
}