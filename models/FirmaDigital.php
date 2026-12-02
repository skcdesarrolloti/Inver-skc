<?php
declare(strict_types=1);

class FirmaDigital extends BaseModel
{
    private bool $tablaVerificada = false;

    private const ESTADOS = [
        'pendiente' => 'Pendiente',
        'enviado' => 'Enviado',
        'en_proceso' => 'En proceso',
        'firmado' => 'Firmado',
        'rechazado' => 'Rechazado',
        'cancelado' => 'Cancelado',
        'error' => 'Error',
    ];

    public function obtenerEstados(): array
    {
        return self::ESTADOS;
    }

    public function obtenerSolicitudPorId(int $id): ?array
    {
        $this->asegurarTabla();

        $sql = 'SELECT s.*,
                       us.nombre AS nombre_usuario_solicitud,
                       uu.nombre AS nombre_usuario_actualizacion
                FROM firma_digital_solicitudes s
                LEFT JOIN usuarios us ON us.id = s.usuario_solicitud
                LEFT JOIN usuarios uu ON uu.id = s.usuario_ultima_actualizacion
                WHERE s.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function obtenerSolicitudPorExterno(string $proveedor, string $externalId): ?array
    {
        $this->asegurarTabla();

        $sql = 'SELECT s.*
                FROM firma_digital_solicitudes s
                WHERE s.proveedor = :proveedor
                  AND s.external_id = :external_id
                ORDER BY s.id DESC
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'proveedor' => $proveedor,
            'external_id' => $externalId,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function obtenerUltimasSolicitudesPorDocumentos(array $documentoIds): array
    {
        $this->asegurarTabla();

        $ids = array_values(array_unique(array_filter(array_map(static fn($v): int => (int)$v, $documentoIds), static fn(int $v): bool => $v > 0)));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = 'SELECT s.*
                FROM firma_digital_solicitudes s
                INNER JOIN (
                    SELECT documento_expediente_id, MAX(id) AS max_id
                    FROM firma_digital_solicitudes
                    WHERE documento_expediente_id IN (' . $placeholders . ')
                    GROUP BY documento_expediente_id
                ) x ON x.max_id = s.id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $docId = (int)($row['documento_expediente_id'] ?? 0);
            if ($docId > 0) {
                $map[$docId] = $row;
            }
        }

        return $map;
    }

    public function crearSolicitud(array $data, int $usuarioId): int
    {
        $this->asegurarTabla();

        $estado = (string)($data['estado_solicitud'] ?? 'pendiente');
        if (!isset(self::ESTADOS[$estado])) {
            $estado = 'pendiente';
        }

        $sql = 'INSERT INTO firma_digital_solicitudes (
                    expediente_pagare_id, documento_expediente_id, proveedor,
                    estado_solicitud, external_id, sign_url, request_payload_json,
                    response_payload_json, mensaje_error, fecha_envio,
                    fecha_actualizacion_estado, usuario_solicitud, usuario_ultima_actualizacion
                ) VALUES (
                    :expediente_id, :documento_id, :proveedor,
                    :estado_solicitud, :external_id, :sign_url, :request_payload_json,
                    :response_payload_json, :mensaje_error, :fecha_envio,
                    NOW(), :usuario_solicitud, :usuario_ultima_actualizacion
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'expediente_id' => (int)($data['expediente_pagare_id'] ?? 0),
            'documento_id' => (int)($data['documento_expediente_id'] ?? 0),
            'proveedor' => (string)($data['proveedor'] ?? ''),
            'estado_solicitud' => $estado,
            'external_id' => (($data['external_id'] ?? '') !== '') ? (string)$data['external_id'] : null,
            'sign_url' => (($data['sign_url'] ?? '') !== '') ? (string)$data['sign_url'] : null,
            'request_payload_json' => (($data['request_payload_json'] ?? '') !== '') ? (string)$data['request_payload_json'] : null,
            'response_payload_json' => (($data['response_payload_json'] ?? '') !== '') ? (string)$data['response_payload_json'] : null,
            'mensaje_error' => (($data['mensaje_error'] ?? '') !== '') ? (string)$data['mensaje_error'] : null,
            'fecha_envio' => (($data['fecha_envio'] ?? '') !== '') ? (string)$data['fecha_envio'] : date('Y-m-d H:i:s'),
            'usuario_solicitud' => $usuarioId > 0 ? $usuarioId : null,
            'usuario_ultima_actualizacion' => $usuarioId > 0 ? $usuarioId : null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizarEstadoSolicitud(
        int $solicitudId,
        string $estado,
        array $responsePayload = [],
        string $mensajeError = '',
        ?string $signUrl = null,
        ?int $usuarioId = null
    ): void {
        $this->asegurarTabla();

        if (!isset(self::ESTADOS[$estado])) {
            $estado = 'en_proceso';
        }

        $sql = 'UPDATE firma_digital_solicitudes
                SET estado_solicitud = :estado,
                    response_payload_json = :response_payload_json,
                    mensaje_error = :mensaje_error,
                    sign_url = COALESCE(:sign_url, sign_url),
                    fecha_actualizacion_estado = NOW(),
                    usuario_ultima_actualizacion = :usuario_ultima_actualizacion
                WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id' => $solicitudId,
            'estado' => $estado,
            'response_payload_json' => !empty($responsePayload) ? (string)json_encode($responsePayload, JSON_UNESCAPED_UNICODE) : null,
            'mensaje_error' => $mensajeError !== '' ? $mensajeError : null,
            'sign_url' => $signUrl !== null && $signUrl !== '' ? $signUrl : null,
            'usuario_ultima_actualizacion' => ($usuarioId ?? 0) > 0 ? (int)$usuarioId : null,
        ]);
    }

    private function asegurarTabla(): void
    {
        if ($this->tablaVerificada) {
            return;
        }

        $this->tablaVerificada = true;

        $sql = 'CREATE TABLE IF NOT EXISTS firma_digital_solicitudes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            expediente_pagare_id INT UNSIGNED NOT NULL,
            documento_expediente_id INT UNSIGNED NOT NULL,
            proveedor VARCHAR(40) NOT NULL,
            estado_solicitud ENUM("pendiente","enviado","en_proceso","firmado","rechazado","cancelado","error") NOT NULL DEFAULT "pendiente",
            external_id VARCHAR(180) NULL,
            sign_url VARCHAR(500) NULL,
            request_payload_json LONGTEXT NULL,
            response_payload_json LONGTEXT NULL,
            mensaje_error TEXT NULL,
            fecha_envio DATETIME NULL,
            fecha_actualizacion_estado DATETIME NULL,
            usuario_solicitud INT UNSIGNED NULL,
            usuario_ultima_actualizacion INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_firma_doc (documento_expediente_id),
            INDEX idx_firma_exp (expediente_pagare_id),
            INDEX idx_firma_estado (estado_solicitud),
            INDEX idx_firma_proveedor_ext (proveedor, external_id),
            CONSTRAINT fk_firma_exp FOREIGN KEY (expediente_pagare_id) REFERENCES expediente_pagare(id) ON DELETE CASCADE,
            CONSTRAINT fk_firma_doc FOREIGN KEY (documento_expediente_id) REFERENCES documentos_expediente(id) ON DELETE CASCADE,
            CONSTRAINT fk_firma_user_sol FOREIGN KEY (usuario_solicitud) REFERENCES usuarios(id) ON DELETE SET NULL,
            CONSTRAINT fk_firma_user_upd FOREIGN KEY (usuario_ultima_actualizacion) REFERENCES usuarios(id) ON DELETE SET NULL
        ) ENGINE=InnoDB';

        $this->db->exec($sql);
    }
}
