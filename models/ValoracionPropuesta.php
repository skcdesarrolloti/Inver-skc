<?php
declare(strict_types=1);

class ValoracionPropuesta extends BaseModel
{
    private const TABLA = 'valoracion_propuestas';
    private const TABLA_AUTOSAVE_LOG = 'valoracion_propuestas_autosave_log';

    public function asegurarTabla(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS ' . self::TABLA . ' (
            usuario_id INT NOT NULL,
            analisis_clave VARCHAR(80) NOT NULL,
            titulo VARCHAR(220) NOT NULL,
            payload_json LONGTEXT NOT NULL,
            resultado_json LONGTEXT NULL,
            fuente_modelo VARCHAR(255) NULL,
            cliente_id INT UNSIGNED NULL,
            requerimiento_id INT UNSIGNED NULL,
            revision INT UNSIGNED NOT NULL DEFAULT 0,
            borrador_checksum CHAR(64) NULL,
            ultimo_autosave_at DATETIME NULL,
            creado_at DATETIME NOT NULL,
            actualizado_at DATETIME NOT NULL,
            PRIMARY KEY (usuario_id, analisis_clave),
            KEY idx_valprop_usuario_fecha (usuario_id, actualizado_at),
            KEY idx_valprop_cliente (cliente_id),
            KEY idx_valprop_requerimiento (requerimiento_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->exec($sql);
        $this->asegurarColumna('cliente_id', 'INT UNSIGNED NULL', 'fuente_modelo');
        $this->asegurarColumna('requerimiento_id', 'INT UNSIGNED NULL', 'cliente_id');
        $this->asegurarColumna('revision', 'INT UNSIGNED NOT NULL DEFAULT 0', 'requerimiento_id');
        $this->asegurarColumna('borrador_checksum', 'CHAR(64) NULL', 'revision');
        $this->asegurarColumna('ultimo_autosave_at', 'DATETIME NULL', 'borrador_checksum');
        $this->asegurarTablaAutosaveLog();
    }

    public function obtener(int $usuarioId, string $clave): ?array
    {
        $this->asegurarTabla();
        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA . ' WHERE usuario_id = :uid AND analisis_clave = :clave LIMIT 1');
        $stmt->execute([
            ':uid' => $usuarioId,
            ':clave' => $clave,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function obtenerUltimo(int $usuarioId): ?array
    {
        $this->asegurarTabla();
        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA . ' WHERE usuario_id = :uid ORDER BY actualizado_at DESC LIMIT 1');
        $stmt->execute([':uid' => $usuarioId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function guardar(int $usuarioId, string $clave, string $titulo, array $payload, array $resultado, string $fuenteModelo, ?int $clienteId = null, ?int $requerimientoId = null): void
    {
        $this->asegurarTabla();

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $resultadoJson = json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $checksum = $this->checksumBorrador($payload, $resultado);

        if (!is_string($payloadJson) || !is_string($resultadoJson)) {
            throw new RuntimeException('No fue posible serializar los datos de la valoracion.');
        }

        $sql = 'INSERT INTO ' . self::TABLA . ' (
                    usuario_id, analisis_clave, titulo, payload_json, resultado_json, fuente_modelo,
                    cliente_id, requerimiento_id, revision, borrador_checksum, creado_at, actualizado_at
                ) VALUES (
                    :uid, :clave, :titulo, :payload_json, :resultado_json, :fuente_modelo,
                    :cliente_id, :requerimiento_id, 1, :borrador_checksum, NOW(), NOW()
                )
                ON DUPLICATE KEY UPDATE
                    titulo = VALUES(titulo),
                    payload_json = VALUES(payload_json),
                    resultado_json = VALUES(resultado_json),
                    fuente_modelo = VALUES(fuente_modelo),
                    cliente_id = VALUES(cliente_id),
                    requerimiento_id = VALUES(requerimiento_id),
                    revision = revision + 1,
                    borrador_checksum = VALUES(borrador_checksum),
                    actualizado_at = NOW()';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':uid' => $usuarioId,
            ':clave' => $clave,
            ':titulo' => $titulo,
            ':payload_json' => $payloadJson,
            ':resultado_json' => $resultadoJson,
            ':fuente_modelo' => $fuenteModelo,
            ':cliente_id' => $clienteId !== null && $clienteId > 0 ? $clienteId : null,
            ':requerimiento_id' => $requerimientoId !== null && $requerimientoId > 0 ? $requerimientoId : null,
            ':borrador_checksum' => $checksum,
        ]);
    }

    /**
     * Persiste un borrador incompleto sin crear snapshots financieros oficiales.
     *
     * @return array<string,mixed>
     */
    public function autosave(
        int $usuarioId,
        string $clave,
        string $titulo,
        array $payload,
        array $resultado,
        ?int $revisionEsperada,
        string $bloque,
        ?int $clienteId = null,
        ?int $requerimientoId = null
    ): array {
        $this->asegurarTabla();

        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $resultadoJson = json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($payloadJson) || !is_string($resultadoJson)) {
            throw new RuntimeException('No fue posible serializar el borrador de la valoracion.');
        }

        $checksumNuevo = $this->checksumBorrador($payload, $resultado);
        $guardadoAt = date('Y-m-d H:i:s');
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA . ' WHERE usuario_id = :uid AND analisis_clave = :clave LIMIT 1 FOR UPDATE');
            $stmt->execute([
                ':uid' => $usuarioId,
                ':clave' => $clave,
            ]);
            $actual = $stmt->fetch() ?: null;
            $revisionActual = is_array($actual) ? (int)($actual['revision'] ?? 0) : 0;

            if ($actual !== null && $revisionEsperada !== null && $revisionEsperada < $revisionActual) {
                $this->db->rollBack();
                return [
                    'ok' => false,
                    'conflict' => true,
                    'revision' => $revisionActual,
                    'actualizado_at' => $actual['actualizado_at'] ?? null,
                    'message' => 'El borrador cambio en otra pestana o sesion.',
                ];
            }

            $revisionNueva = $revisionActual + 1;
            if ($actual === null) {
                $sql = 'INSERT INTO ' . self::TABLA . ' (
                            usuario_id, analisis_clave, titulo, payload_json, resultado_json, fuente_modelo,
                            cliente_id, requerimiento_id, revision, borrador_checksum, ultimo_autosave_at, creado_at, actualizado_at
                        ) VALUES (
                            :uid, :clave, :titulo, :payload_json, :resultado_json, :fuente_modelo,
                            :cliente_id, :requerimiento_id, :revision, :borrador_checksum, :ultimo_autosave_at, NOW(), NOW()
                        )';
            } else {
                $sql = 'UPDATE ' . self::TABLA . '
                        SET titulo = :titulo,
                            payload_json = :payload_json,
                            resultado_json = :resultado_json,
                            fuente_modelo = :fuente_modelo,
                            cliente_id = :cliente_id,
                            requerimiento_id = :requerimiento_id,
                            revision = :revision,
                            borrador_checksum = :borrador_checksum,
                            ultimo_autosave_at = :ultimo_autosave_at,
                            actualizado_at = NOW()
                        WHERE usuario_id = :uid AND analisis_clave = :clave';
            }

            $save = $this->db->prepare($sql);
            $save->execute([
                ':uid' => $usuarioId,
                ':clave' => $clave,
                ':titulo' => $titulo,
                ':payload_json' => $payloadJson,
                ':resultado_json' => $resultadoJson,
                ':fuente_modelo' => 'autosave_valoracion_propuestas_shadow_v1',
                ':cliente_id' => $clienteId !== null && $clienteId > 0 ? $clienteId : null,
                ':requerimiento_id' => $requerimientoId !== null && $requerimientoId > 0 ? $requerimientoId : null,
                ':revision' => $revisionNueva,
                ':borrador_checksum' => $checksumNuevo,
                ':ultimo_autosave_at' => $guardadoAt,
            ]);

            $this->registrarAutosave(
                $usuarioId,
                $clave,
                $bloque,
                $revisionActual,
                $revisionNueva,
                is_array($actual) ? ($actual['borrador_checksum'] ?? null) : null,
                $checksumNuevo,
                is_array($actual) ? $this->decodeJson((string)($actual['payload_json'] ?? '{}')) : [],
                $payload,
                is_array($actual) ? $this->decodeJson((string)($actual['resultado_json'] ?? '{}')) : [],
                $resultado
            );

            $this->db->commit();
            return [
                'ok' => true,
                'conflict' => false,
                'revision' => $revisionNueva,
                'guardado_at' => $guardadoAt,
                'checksum' => $checksumNuevo,
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listarAutosaveLogs(int $usuarioId, string $clave): array
    {
        $this->asegurarTabla();
        $stmt = $this->db->prepare(
            'SELECT * FROM ' . self::TABLA_AUTOSAVE_LOG . '
             WHERE usuario_id = :uid AND analisis_clave = :clave
             ORDER BY id'
        );
        $stmt->execute([
            ':uid' => $usuarioId,
            ':clave' => $clave,
        ]);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    private function asegurarColumna(string $columna, string $definicion, string $despuesDe): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = :tabla
              AND COLUMN_NAME = :columna');
        $stmt->execute([
            ':tabla' => self::TABLA,
            ':columna' => $columna,
        ]);
        if ((int)$stmt->fetchColumn() > 0) {
            return;
        }

        $this->db->exec('ALTER TABLE ' . self::TABLA . ' ADD COLUMN ' . $columna . ' ' . $definicion . ' AFTER ' . $despuesDe);
    }

    private function asegurarTablaAutosaveLog(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS ' . self::TABLA_AUTOSAVE_LOG . ' (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            usuario_id INT NOT NULL,
            analisis_clave VARCHAR(80) NOT NULL,
            bloque VARCHAR(80) NOT NULL,
            revision_anterior INT UNSIGNED NOT NULL DEFAULT 0,
            revision_nueva INT UNSIGNED NOT NULL,
            checksum_anterior CHAR(64) NULL,
            checksum_nuevo CHAR(64) NOT NULL,
            resumen_json LONGTEXT NOT NULL,
            creado_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_valprop_autosave_usuario_clave (usuario_id, analisis_clave, creado_at),
            KEY idx_valprop_autosave_bloque (bloque)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->exec($sql);
    }

    /**
     * @param array<string,mixed> $payloadAnterior
     * @param array<string,mixed> $payloadNuevo
     * @param array<string,mixed> $resultadoAnterior
     * @param array<string,mixed> $resultadoNuevo
     */
    private function registrarAutosave(
        int $usuarioId,
        string $clave,
        string $bloque,
        int $revisionAnterior,
        int $revisionNueva,
        ?string $checksumAnterior,
        string $checksumNuevo,
        array $payloadAnterior,
        array $payloadNuevo,
        array $resultadoAnterior,
        array $resultadoNuevo
    ): void {
        $resumen = [
            'payload_keys_changed' => $this->changedKeys($payloadAnterior, $payloadNuevo),
            'result_keys_changed' => $this->changedKeys($resultadoAnterior, $resultadoNuevo),
        ];
        $resumenJson = json_encode($resumen, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($resumenJson)) {
            $resumenJson = '{}';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO ' . self::TABLA_AUTOSAVE_LOG . ' (
                usuario_id, analisis_clave, bloque, revision_anterior, revision_nueva,
                checksum_anterior, checksum_nuevo, resumen_json, creado_at
            ) VALUES (
                :uid, :clave, :bloque, :revision_anterior, :revision_nueva,
                :checksum_anterior, :checksum_nuevo, :resumen_json, NOW()
            )'
        );
        $stmt->execute([
            ':uid' => $usuarioId,
            ':clave' => $clave,
            ':bloque' => substr($bloque !== '' ? $bloque : 'formulario', 0, 80),
            ':revision_anterior' => $revisionAnterior,
            ':revision_nueva' => $revisionNueva,
            ':checksum_anterior' => $checksumAnterior,
            ':checksum_nuevo' => $checksumNuevo,
            ':resumen_json' => $resumenJson,
        ]);
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $resultado
     */
    private function checksumBorrador(array $payload, array $resultado): string
    {
        $data = [
            'schema' => 'valoracion_propuestas_draft_v1',
            'payload' => $payload,
            'resultado_legacy' => $resultado,
        ];

        if (class_exists(\App\ValoracionPropuestas\Support\CanonicalJson::class)) {
            return \App\ValoracionPropuestas\Support\CanonicalJson::hash($data);
        }

        ksort($data);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            throw new RuntimeException('No fue posible calcular checksum del borrador.');
        }

        return hash('sha256', $json);
    }

    /**
     * @param array<string,mixed> $before
     * @param array<string,mixed> $after
     * @return string[]
     */
    private function changedKeys(array $before, array $after): array
    {
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
        sort($keys);
        $changed = [];
        foreach ($keys as $key) {
            if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                $changed[] = (string)$key;
            }
        }

        return array_slice($changed, 0, 100);
    }

    /**
     * @return array<string,mixed>
     */
    private function decodeJson(string $json): array
    {
        if ($json === '') {
            return [];
        }
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
