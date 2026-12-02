<?php
declare(strict_types=1);

class ControlDocumental extends BaseModel
{
    private const ESTADOS_EXPEDIENTE = [
        'borrador' => 'Borrador',
        'pendiente_documentos' => 'Pendiente documentos',
        'en_revision' => 'En revision',
        'observado' => 'Observado',
        'completo' => 'Completo',
        'custodiado' => 'Custodiado',
        'listo_para_cobro' => 'Listo para cobro',
        'cerrado' => 'Cerrado',
        'cancelado' => 'Cancelado',
    ];

    private const ESTADOS_JURIDICOS = [
        'pendiente' => 'Pendiente',
        'en_revision' => 'En revision',
        'observado' => 'Observado',
        'viable' => 'Viable',
        'aprobado' => 'Aprobado',
        'en_cobro' => 'En cobro',
        'cerrado' => 'Cerrado',
    ];

    private const ESTADOS_DOCUMENTO = [
        'pendiente' => 'Pendiente',
        'cargado' => 'Cargado',
        'en_revision' => 'En revision',
        'aprobado' => 'Aprobado',
        'rechazado' => 'Rechazado',
        'vencido' => 'Vencido',
        'reemplazado' => 'Reemplazado',
    ];

    private const TIPOS_DOCUMENTO = [
        'pagare' => 'Pagare',
        'carta_instrucciones' => 'Carta de instrucciones',
        'cedula_firmante' => 'Identificacion del firmante',
        'certificado_existencia' => 'Certificado de existencia',
        'autorizacion_firma' => 'Autorizacion de firma',
        'contrato_base' => 'Contrato base',
        'soporte_negocio' => 'Soporte del negocio',
        'evidencia_firma' => 'Evidencia de firma',
        'otro' => 'Otro',
    ];

    private ?array $columnasExpedienteCache = null;

    public function obtenerEstadosExpediente(): array { return self::ESTADOS_EXPEDIENTE; }
    public function obtenerEstadosJuridicos(): array { return self::ESTADOS_JURIDICOS; }
    public function obtenerEstadosDocumento(): array { return self::ESTADOS_DOCUMENTO; }
    public function obtenerTiposDocumento(): array { return self::TIPOS_DOCUMENTO; }

    public function obtenerCreditosDisponibles(): array
    {
        $sql = 'SELECT cr.id, cr.cliente_id, cr.destino_credito, cr.estado, cr.monto_solicitado,
                       c.nombre_completo AS cliente_nombre, c.identificacion,
                       r.contrato_id, r.codigo_cliente_inmobiliaria
                FROM creditos cr
                INNER JOIN clientes_credito c ON c.id = cr.cliente_id
                LEFT JOIN relacion_inmobiliaria r ON r.cliente_id = c.id
                ORDER BY cr.id DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function obtenerCreditoPorId(int $creditoId): ?array
    {
        $sql = 'SELECT cr.id, cr.cliente_id, cr.destino_credito, cr.estado, cr.monto_solicitado,
                       c.nombre_completo AS cliente_nombre, c.identificacion,
                       r.contrato_id, r.codigo_cliente_inmobiliaria
                FROM creditos cr
                INNER JOIN clientes_credito c ON c.id = cr.cliente_id
                LEFT JOIN relacion_inmobiliaria r ON r.cliente_id = c.id
                WHERE cr.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $creditoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function obtenerCodeudoresPorClienteMap(): array
    {
        try {
            $sql = 'SELECT id, cliente_id, nombre_completo, identificacion, telefono, correo, parentesco
                    FROM clientes_codeudores
                    WHERE activo = 1
                    ORDER BY cliente_id ASC, nombre_completo ASC, id DESC';
            $rows = $this->db->query($sql)->fetchAll();
        } catch (Throwable $e) {
            return [];
        }

        $map = [];
        foreach ($rows as $row) {
            $clienteId = (int)($row['cliente_id'] ?? 0);
            if ($clienteId <= 0) {
                continue;
            }
            if (!isset($map[$clienteId])) {
                $map[$clienteId] = [];
            }
            $map[$clienteId][] = [
                'id' => (int)($row['id'] ?? 0),
                'cliente_id' => $clienteId,
                'nombre_completo' => (string)($row['nombre_completo'] ?? ''),
                'identificacion' => (string)($row['identificacion'] ?? ''),
                'telefono' => (string)($row['telefono'] ?? ''),
                'correo' => (string)($row['correo'] ?? ''),
                'parentesco' => (string)($row['parentesco'] ?? ''),
            ];
        }

        return $map;
    }
    public function obtenerExpedienteActivoPorCredito(int $creditoId): ?array
    {
        if ($creditoId <= 0) { return null; }
        $sql = 'SELECT e.*, cr.destino_credito, cr.estado AS estado_credito,
                       c.nombre_completo AS cliente_nombre, c.identificacion AS cliente_identificacion, c.telefono AS cliente_telefono, c.correo AS cliente_correo
                FROM expediente_pagare e
                LEFT JOIN creditos cr ON cr.id = e.credito_id
                LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                WHERE e.activo = 1 AND e.credito_id = :credito_id
                ORDER BY e.updated_at DESC, e.id DESC
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
        $row = $stmt->fetch();
        if (!$row) { return null; }
        $integridad = $this->calcularIntegridadExpediente((int)$row['id'], $row);
        $row['integridad'] = $integridad;
        $row['semaforo'] = $integridad['semaforo'];
        return $row;
    }

    public function obtenerExpedientes(array $filtros = []): array
    {
        $sql = 'SELECT e.*, cr.destino_credito, cr.estado AS estado_credito,
                       c.nombre_completo AS cliente_nombre, c.identificacion AS cliente_identificacion, c.telefono AS cliente_telefono, c.correo AS cliente_correo
                FROM expediente_pagare e
                LEFT JOIN creditos cr ON cr.id = e.credito_id
                LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                WHERE e.activo = 1';
        $params = [];

        if (!empty($filtros['estado']) && isset(self::ESTADOS_EXPEDIENTE[$filtros['estado']])) {
            $sql .= ' AND e.estado_expediente = :estado';
            $params['estado'] = (string)$filtros['estado'];
        }
        if (!empty($filtros['estado_juridico']) && isset(self::ESTADOS_JURIDICOS[$filtros['estado_juridico']])) {
            $sql .= ' AND e.estado_juridico = :estado_juridico';
            $params['estado_juridico'] = (string)$filtros['estado_juridico'];
        }
        if (!empty($filtros['credito_id'])) {
            $sql .= ' AND e.credito_id = :credito_id';
            $params['credito_id'] = (int)$filtros['credito_id'];
        }
        if (!empty($filtros['filtro_rapido'])) {
            $map = [
                'pendientes' => "e.estado_expediente IN ('borrador','pendiente_documentos','en_revision')",
                'incompletos' => "e.estado_expediente IN ('borrador','pendiente_documentos','en_revision','observado')",
                'observados' => "e.estado_expediente = 'observado'",
                'completos' => "e.estado_expediente IN ('completo','custodiado')",
                'listos_para_cobro' => "e.estado_expediente = 'listo_para_cobro'",
                'cancelados' => "e.estado_expediente = 'cancelado'",
            ];
            $filtro = (string)$filtros['filtro_rapido'];
            if (isset($map[$filtro])) { $sql .= ' AND ' . $map[$filtro]; }
        }

        $sql .= ' ORDER BY e.updated_at DESC, e.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $integridad = $this->calcularIntegridadExpediente((int)$row['id'], $row);
            $row['integridad'] = $integridad;
            $row['semaforo'] = $integridad['semaforo'];
            $row['alertas'] = $integridad['alertas'];
            $row['faltantes'] = $integridad['faltantes'];
            $row['pendientes_revision'] = $integridad['pendientes_revision'];
        }
        unset($row);

        if (!empty($filtros['semaforo']) && in_array($filtros['semaforo'], ['rojo', 'amarillo', 'verde'], true)) {
            $sem = (string)$filtros['semaforo'];
            $rows = array_values(array_filter($rows, static fn(array $r): bool => (string)($r['semaforo'] ?? '') === $sem));
        }

        return $rows;
    }

    public function obtenerExpedientePorId(int $id): ?array
    {
        $row = $this->obtenerExpedienteBasePorId($id);
        if (!$row) { return null; }
        $integridad = $this->calcularIntegridadExpediente($id, $row);
        $row['integridad'] = $integridad;
        $row['semaforo'] = $integridad['semaforo'];
        return $row;
    }

    private function obtenerExpedienteBasePorId(int $id): ?array
    {
        $sql = 'SELECT e.*, cr.destino_credito, cr.estado AS estado_credito,
                       c.nombre_completo AS cliente_nombre, c.identificacion AS cliente_identificacion, c.telefono AS cliente_telefono, c.correo AS cliente_correo
                FROM expediente_pagare e
                LEFT JOIN creditos cr ON cr.id = e.credito_id
                LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                WHERE e.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function crearExpediente(array $data, int $usuarioId): int
    {
        $payload = [
            'credito_id' => (int)($data['credito_id'] ?? 0),
            'tipo_operacion' => (string)($data['tipo_operacion'] ?? 'credito_privado'),
            'negocio_id' => ($data['negocio_id'] ?? '') !== '' ? (string)$data['negocio_id'] : null,
            'contrato_id' => ($data['contrato_id'] ?? '') !== '' ? (string)$data['contrato_id'] : null,
            'tipo_obligado' => (string)($data['tipo_obligado'] ?? 'natural'),
            'nombre_obligado' => (string)($data['nombre_obligado'] ?? ''),
            'identificacion_obligado' => (string)($data['identificacion_obligado'] ?? ''),
            'nombre_beneficiario' => (string)($data['nombre_beneficiario'] ?? ''),
            'firmante_nombre' => (string)($data['firmante_nombre'] ?? ''),
            'firmante_identificacion' => (string)($data['firmante_identificacion'] ?? ''),
            'codeudor_nombre' => ($data['codeudor_nombre'] ?? '') !== '' ? (string)$data['codeudor_nombre'] : null,
            'codeudor_identificacion' => ($data['codeudor_identificacion'] ?? '') !== '' ? (string)$data['codeudor_identificacion'] : null,
            'obligado_contrato_nombre' => ($data['obligado_contrato_nombre'] ?? '') !== '' ? (string)$data['obligado_contrato_nombre'] : null,
            'obligado_contrato_identificacion' => ($data['obligado_contrato_identificacion'] ?? '') !== '' ? (string)$data['obligado_contrato_identificacion'] : null,
            'fecha_suscripcion' => ($data['fecha_suscripcion'] ?? '') !== '' ? (string)$data['fecha_suscripcion'] : null,
            'fecha_vencimiento' => ($data['fecha_vencimiento'] ?? '') !== '' ? (string)$data['fecha_vencimiento'] : null,
            'monto_base' => (float)($data['monto_base'] ?? 0),
            'monto_maximo_autorizado' => ((float)($data['monto_maximo_autorizado'] ?? 0) > 0) ? (float)$data['monto_maximo_autorizado'] : null,
            'estado_expediente' => (string)($data['estado_expediente'] ?? 'borrador'),
            'estado_juridico' => (string)($data['estado_juridico'] ?? 'pendiente'),
            'responsable_custodia' => ($data['responsable_custodia'] ?? '') !== '' ? (string)$data['responsable_custodia'] : null,
            'ubicacion_original' => ($data['ubicacion_original'] ?? '') !== '' ? (string)$data['ubicacion_original'] : null,
            'archivo_original_registrado' => (int)($data['archivo_original_registrado'] ?? 0),
            'observaciones' => ($data['observaciones'] ?? '') !== '' ? (string)$data['observaciones'] : null,
            'created_by' => $usuarioId,
            'updated_by' => $usuarioId,
        ];

        $columnasDisponibles = $this->obtenerColumnasExpediente();
        $columnas = [];
        $placeholders = [];
        $params = [];
        foreach ($payload as $col => $val) {
            if (!isset($columnasDisponibles[$col])) { continue; }
            $columnas[] = $col;
            $placeholders[] = ':' . $col;
            $params[$col] = $val;
        }
        if (empty($columnas)) { throw new RuntimeException('No hay columnas disponibles para crear expediente.'); }

        $sql = 'INSERT INTO expediente_pagare (' . implode(', ', $columnas) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $id = (int)$this->db->lastInsertId();
        $this->registrarAuditoria($id, null, $usuarioId, 'creacion_expediente', 'Creacion de expediente de pagare', null, $payload);
        return $id;
    }

    public function actualizarExpediente(int $expedienteId, array $data, int $usuarioId, string $evento = 'actualizacion_expediente', string $detalle = 'Actualizacion de expediente'): void
    {
        $anterior = $this->obtenerExpedienteBasePorId($expedienteId);
        if (!$anterior) { return; }

        $columnasDisponibles = $this->obtenerColumnasExpediente();
        $partes = [];
        $params = ['id' => $expedienteId, 'updated_by' => $usuarioId];
        foreach ($data as $campo => $valor) {
            if (!isset($columnasDisponibles[$campo])) { continue; }
            $partes[] = $campo . ' = :' . $campo;
            $params[$campo] = $valor;
        }
        if (empty($partes)) { return; }
        if (isset($columnasDisponibles['updated_by'])) { $partes[] = 'updated_by = :updated_by'; } else { unset($params['updated_by']); }

        $sql = 'UPDATE expediente_pagare SET ' . implode(', ', $partes) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $nuevo = $this->obtenerExpedienteBasePorId($expedienteId);
        $this->registrarAuditoria($expedienteId, null, $usuarioId, $evento, $detalle, $anterior, $nuevo ?? $data);
    }
    public function obtenerDocumentosPorExpediente(int $expedienteId, bool $soloActivos = false): array
    {
        $sql = 'SELECT d.*, uc.nombre AS nombre_usuario_cargue,
                       ur.nombre AS nombre_usuario_revision,
                       ua.nombre AS nombre_usuario_aprobacion
                FROM documentos_expediente d
                LEFT JOIN usuarios uc ON uc.id = d.usuario_cargue
                LEFT JOIN usuarios ur ON ur.id = d.usuario_revision
                LEFT JOIN usuarios ua ON ua.id = d.usuario_aprobacion
                WHERE d.expediente_pagare_id = :expediente_id';
        if ($soloActivos) { $sql .= ' AND d.es_activo = 1'; }
        $sql .= ' ORDER BY d.tipo_documento ASC, d.version DESC, d.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['expediente_id' => $expedienteId]);
        return $stmt->fetchAll();
    }

    public function obtenerDocumentoPorId(int $documentoId): ?array
    {
        $sql = 'SELECT d.*, e.id AS expediente_id
                FROM documentos_expediente d
                INNER JOIN expediente_pagare e ON e.id = d.expediente_pagare_id
                WHERE d.id = :id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $documentoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existeHashActivo(int $expedienteId, string $tipoDocumento, string $hash): bool
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM documentos_expediente
                WHERE expediente_pagare_id = :expediente_id
                  AND tipo_documento = :tipo_documento
                  AND hash_archivo = :hash_archivo
                  AND es_activo = 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'expediente_id' => $expedienteId,
            'tipo_documento' => $tipoDocumento,
            'hash_archivo' => $hash,
        ]);
        return (int)($stmt->fetch()['total'] ?? 0) > 0;
    }

    public function obtenerSiguienteVersionDocumento(int $expedienteId, string $tipoDocumento): int
    {
        $sql = 'SELECT MAX(version) AS version_max
                FROM documentos_expediente
                WHERE expediente_pagare_id = :expediente_id
                  AND tipo_documento = :tipo_documento';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['expediente_id' => $expedienteId, 'tipo_documento' => $tipoDocumento]);
        $max = (int)($stmt->fetch()['version_max'] ?? 0);
        return $max + 1;
    }

    public function reemplazarDocumentosActivos(int $expedienteId, string $tipoDocumento): void
    {
        $sql = 'UPDATE documentos_expediente
                SET es_activo = 0,
                    estado_documento = CASE WHEN estado_documento = "aprobado" THEN "aprobado" ELSE "reemplazado" END
                WHERE expediente_pagare_id = :expediente_id
                  AND tipo_documento = :tipo_documento
                  AND es_activo = 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['expediente_id' => $expedienteId, 'tipo_documento' => $tipoDocumento]);
    }

    public function registrarDocumento(int $expedienteId, array $data, int $usuarioId): int
    {
        $exp = $this->obtenerExpedienteBasePorId($expedienteId);
        if (!$exp) { throw new RuntimeException('No existe expediente para registrar documento.'); }

        $tipo = (string)($data['tipo_documento'] ?? '');
        if (!isset(self::TIPOS_DOCUMENTO[$tipo])) { throw new RuntimeException('Tipo de documento no permitido para expediente.'); }

        $this->reemplazarDocumentosActivos($expedienteId, $tipo);

        $sql = 'INSERT INTO documentos_expediente (
                    expediente_pagare_id, tipo_documento, nombre_archivo, ruta_archivo,
                    extension, peso, usuario_cargue, estado_documento, observacion_revision,
                    es_obligatorio, vigencia_desde, vigencia_hasta, hash_archivo, version, es_activo
                ) VALUES (
                    :expediente_id, :tipo_documento, :nombre_archivo, :ruta_archivo,
                    :extension, :peso, :usuario_cargue, :estado_documento, :observacion_revision,
                    :es_obligatorio, :vigencia_desde, :vigencia_hasta, :hash_archivo, :version, 1
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'expediente_id' => $expedienteId,
            'tipo_documento' => $tipo,
            'nombre_archivo' => (string)($data['nombre_archivo'] ?? ''),
            'ruta_archivo' => (string)($data['ruta_archivo'] ?? ''),
            'extension' => (string)($data['extension'] ?? ''),
            'peso' => (int)($data['peso'] ?? 0),
            'usuario_cargue' => $usuarioId,
            'estado_documento' => (string)($data['estado_documento'] ?? 'cargado'),
            'observacion_revision' => (($data['observacion_revision'] ?? '') !== '') ? (string)$data['observacion_revision'] : null,
            'es_obligatorio' => (int)($data['es_obligatorio'] ?? 0),
            'vigencia_desde' => (($data['vigencia_desde'] ?? '') !== '') ? (string)$data['vigencia_desde'] : null,
            'vigencia_hasta' => (($data['vigencia_hasta'] ?? '') !== '') ? (string)$data['vigencia_hasta'] : null,
            'hash_archivo' => (($data['hash_archivo'] ?? '') !== '') ? (string)$data['hash_archivo'] : null,
            'version' => max(1, (int)($data['version'] ?? 1)),
        ]);

        $documentoId = (int)$this->db->lastInsertId();

        if (in_array((string)($exp['estado_expediente'] ?? ''), ['borrador', 'pendiente_documentos'], true)) {
            $this->actualizarExpediente(
                $expedienteId,
                ['estado_expediente' => 'en_revision'],
                $usuarioId,
                'cambio_estado_expediente',
                'Cambio automatico de estado a en_revision por cargue documental'
            );
        }

        $this->registrarAuditoria(
            $expedienteId,
            $documentoId,
            $usuarioId,
            'cargue_documento',
            'Cargue de documento: ' . $tipo,
            null,
            [
                'tipo_documento' => $tipo,
                'version' => (int)($data['version'] ?? 1),
                'nombre_archivo' => (string)($data['nombre_archivo'] ?? ''),
                'hash_archivo' => (string)($data['hash_archivo'] ?? ''),
            ]
        );

        return $documentoId;
    }

    public function actualizarRevisionDocumento(int $documentoId, string $estadoDocumento, string $observacion, int $usuarioId): void
    {
        $doc = $this->obtenerDocumentoPorId($documentoId);
        if (!$doc) { return; }

        $partes = ['estado_documento = :estado_documento', 'observacion_revision = :observacion_revision'];
        $params = [
            'id' => $documentoId,
            'estado_documento' => $estadoDocumento,
            'observacion_revision' => $observacion !== '' ? $observacion : null,
        ];

        $evento = 'revision_documento';
        $detalle = 'Revision documental';

        if ($estadoDocumento === 'aprobado') {
            $partes[] = 'usuario_revision = :usuario_revision';
            $partes[] = 'fecha_revision = NOW()';
            $partes[] = 'usuario_aprobacion = :usuario_aprobacion';
            $partes[] = 'fecha_aprobacion = NOW()';
            $params['usuario_revision'] = $usuarioId;
            $params['usuario_aprobacion'] = $usuarioId;
            $evento = 'aprobacion_documento';
            $detalle = 'Aprobacion documental';
        } else {
            $partes[] = 'usuario_revision = :usuario_revision';
            $partes[] = 'fecha_revision = NOW()';
            $params['usuario_revision'] = $usuarioId;
        }

        $sql = 'UPDATE documentos_expediente SET ' . implode(', ', $partes) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->registrarAuditoria(
            (int)$doc['expediente_id'],
            $documentoId,
            $usuarioId,
            $evento,
            $detalle,
            ['estado_documento' => $doc['estado_documento'] ?? null],
            ['estado_documento' => $estadoDocumento, 'observacion' => $observacion]
        );
    }

    public function obtenerChecklistExpediente(int $expedienteId): array
    {
        $expediente = $this->obtenerExpedienteBasePorId($expedienteId);
        if (!$expediente) { return []; }

        $docs = $this->obtenerDocumentosPorExpediente($expedienteId, true);
        $docsPorTipo = [];
        foreach ($docs as $doc) {
            $tipo = (string)$doc['tipo_documento'];
            if (!isset($docsPorTipo[$tipo])) { $docsPorTipo[$tipo] = $doc; }
        }

        $requeridos = [
            'pagare' => true,
            'carta_instrucciones' => true,
            'cedula_firmante' => true,
            'documento_base_asociado' => true,
            'certificado_existencia' => ((string)$expediente['tipo_obligado'] === 'juridica'),
            'autorizacion_firma' => ((string)$expediente['tipo_obligado'] === 'juridica'),
            'contrato_base' => false,
            'soporte_negocio' => false,
            'evidencia_firma' => false,
            'otro' => false,
        ];

        $etiquetas = self::TIPOS_DOCUMENTO;
        $etiquetas['documento_base_asociado'] = 'Documento base asociado (contrato o soporte negocio)';

        $rows = [];
        foreach ($requeridos as $tipo => $esObligatorio) {
            $doc = null;
            if ($tipo === 'documento_base_asociado') {
                $docContrato = $docsPorTipo['contrato_base'] ?? null;
                $docSoporte = $docsPorTipo['soporte_negocio'] ?? null;
                if ($docContrato && $docSoporte) {
                    $doc = ((int)$docContrato['version'] >= (int)$docSoporte['version']) ? $docContrato : $docSoporte;
                } else {
                    $doc = $docContrato ?: $docSoporte;
                }
            } else {
                $doc = $docsPorTipo[$tipo] ?? null;
            }

            $estado = (string)($doc['estado_documento'] ?? 'pendiente');
            $cumple = $doc !== null;
            $aprobado = $doc !== null && $estado === 'aprobado';

            $rows[] = [
                'tipo_documento' => $tipo,
                'etiqueta' => $etiquetas[$tipo] ?? ucfirst(str_replace('_', ' ', $tipo)),
                'es_obligatorio' => $esObligatorio,
                'cumple' => $cumple,
                'aprobado' => $aprobado,
                'estado_documento' => $estado,
                'fecha_cargue' => $doc['fecha_cargue'] ?? null,
                'nombre_usuario_cargue' => $doc['nombre_usuario_cargue'] ?? null,
                'nombre_usuario_revision' => $doc['nombre_usuario_revision'] ?? null,
                'fecha_revision' => $doc['fecha_revision'] ?? null,
                'nombre_usuario_aprobacion' => $doc['nombre_usuario_aprobacion'] ?? null,
                'fecha_aprobacion' => $doc['fecha_aprobacion'] ?? null,
                'observacion_revision' => $doc['observacion_revision'] ?? null,
                'version' => $doc['version'] ?? null,
                'documento_id' => $doc['id'] ?? null,
                'ruta_archivo' => $doc['ruta_archivo'] ?? null,
                'vigencia_desde' => $doc['vigencia_desde'] ?? null,
                'vigencia_hasta' => $doc['vigencia_hasta'] ?? null,
                'hash_archivo' => $doc['hash_archivo'] ?? null,
                'extension' => $doc['extension'] ?? null,
                'peso' => $doc['peso'] ?? null,
            ];
        }

        return $rows;
    }

    public function calcularIntegridadExpediente(int $expedienteId, ?array $expediente = null): array
    {
        if ($expediente === null) { $expediente = $this->obtenerExpedienteBasePorId($expedienteId); }
        if (!$expediente) {
            return [
                'semaforo' => 'rojo',
                'faltantes' => ['Expediente no encontrado'],
                'pendientes_revision' => [],
                'alertas' => ['No existe expediente para calcular integridad'],
                'completo_validado' => false,
            ];
        }

        $checklist = $this->obtenerChecklistExpediente($expedienteId);
        $docsActivos = $this->obtenerDocumentosPorExpediente($expedienteId, true);
        $faltantes = [];
        $pendientesRevision = [];
        $alertas = [];

        foreach ($checklist as $item) {
            if (!empty($item['es_obligatorio']) && empty($item['cumple'])) { $faltantes[] = (string)$item['etiqueta']; }
            if (!empty($item['es_obligatorio']) && !empty($item['cumple']) && empty($item['aprobado'])) { $pendientesRevision[] = (string)$item['etiqueta']; }
        }

        $hoy = strtotime(date('Y-m-d'));
        $proximo = strtotime('+30 days', $hoy);
        $proximos = [];
        $vencidos = [];
        $hayPagare = false;
        $hayCarta = false;
        $hayFirma = false;

        foreach ($docsActivos as $doc) {
            $tipo = (string)($doc['tipo_documento'] ?? '');
            $estado = (string)($doc['estado_documento'] ?? 'pendiente');

            if ($tipo === 'pagare' && in_array($estado, ['cargado', 'en_revision', 'aprobado'], true)) { $hayPagare = true; }
            if ($tipo === 'carta_instrucciones' && in_array($estado, ['cargado', 'en_revision', 'aprobado'], true)) { $hayCarta = true; }
            if ($tipo === 'evidencia_firma' && in_array($estado, ['cargado', 'en_revision', 'aprobado'], true)) { $hayFirma = true; }

            if (!empty($doc['vigencia_hasta']) && $estado !== 'reemplazado') {
                $vence = strtotime((string)$doc['vigencia_hasta']);
                if ($vence !== false) {
                    if ($vence < $hoy) { $vencidos[] = self::TIPOS_DOCUMENTO[$tipo] ?? $tipo; }
                    elseif ($vence <= $proximo) { $proximos[] = self::TIPOS_DOCUMENTO[$tipo] ?? $tipo; }
                }
            }
        }

        if (!empty($docsActivos) && trim((string)($expediente['ubicacion_original'] ?? '')) === '') {
            $alertas[] = 'Hay archivo digital cargado pero no se ha registrado la ubicacion del original fisico.';
        }
        if (!empty($docsActivos) && (int)($expediente['archivo_original_registrado'] ?? 0) !== 1) {
            $alertas[] = 'Existe soporte digital pero falta marcar el original fisico registrado.';
        }
        if (($hayFirma || $hayPagare) && !$hayCarta) {
            $alertas[] = 'Alerta: existe pagare/evidencia de firma sin carta de instrucciones.';
        }

        $obligadoContrato = $this->normalizarTexto((string)($expediente['obligado_contrato_identificacion'] ?? ''));
        $firmante = $this->normalizarTexto((string)($expediente['firmante_identificacion'] ?? ''));
        if ($obligadoContrato !== '' && $firmante !== '' && $obligadoContrato !== $firmante) {
            $alertas[] = 'El obligado del contrato no coincide con el firmante del pagare.';
        }

        if (!empty($proximos)) { $alertas[] = 'Documentos proximos a vencer: ' . implode(', ', array_values(array_unique($proximos))) . '.'; }
        if (!empty($vencidos)) { $alertas[] = 'Documentos vencidos: ' . implode(', ', array_values(array_unique($vencidos))) . '.'; }

        if ((string)($expediente['estado_expediente'] ?? '') === 'listo_para_cobro' && !$this->tieneTrazabilidadExpediente($expedienteId)) {
            $alertas[] = 'No se puede sostener listo para cobro sin trazabilidad de diligenciamiento.';
        }

        $fallaCritica = !empty($faltantes)
            || in_array('El obligado del contrato no coincide con el firmante del pagare.', $alertas, true)
            || in_array('Alerta: existe pagare/evidencia de firma sin carta de instrucciones.', $alertas, true)
            || in_array('No se puede sostener listo para cobro sin trazabilidad de diligenciamiento.', $alertas, true)
            || !empty($vencidos);

        $advertencia = !empty($pendientesRevision)
            || !empty($proximos)
            || in_array('Hay archivo digital cargado pero no se ha registrado la ubicacion del original fisico.', $alertas, true)
            || in_array('Existe soporte digital pero falta marcar el original fisico registrado.', $alertas, true);

        $semaforo = 'verde';
        if ($fallaCritica) { $semaforo = 'rojo'; }
        elseif ($advertencia) { $semaforo = 'amarillo'; }

        return [
            'semaforo' => $semaforo,
            'faltantes' => $faltantes,
            'pendientes_revision' => $pendientesRevision,
            'alertas' => $alertas,
            'completo_validado' => ($semaforo === 'verde' && empty($faltantes) && empty($pendientesRevision)),
            'checklist' => $checklist,
        ];
    }

    public function validarAntesDeCompletar(int $expedienteId): array
    {
        $integridad = $this->calcularIntegridadExpediente($expedienteId);
        if (!($integridad['completo_validado'] ?? false)) {
            $motivos = [];
            if (!empty($integridad['faltantes'])) { $motivos[] = 'Faltan documentos obligatorios: ' . implode(', ', (array)$integridad['faltantes']); }
            if (!empty($integridad['pendientes_revision'])) { $motivos[] = 'Hay documentos obligatorios sin aprobacion: ' . implode(', ', (array)$integridad['pendientes_revision']); }
            if (!empty($integridad['alertas'])) { $motivos[] = implode(' ', (array)$integridad['alertas']); }
            return ['ok' => false, 'mensaje' => implode(' ', $motivos), 'integridad' => $integridad];
        }
        return ['ok' => true, 'mensaje' => '', 'integridad' => $integridad];
    }

    public function obtenerHistorialExpediente(int $expedienteId): array
    {
        $sql = 'SELECT a.*, u.nombre AS usuario_nombre, u.email AS usuario_email
                FROM auditoria_expediente_pagare a
                LEFT JOIN usuarios u ON u.id = a.usuario_id
                WHERE a.expediente_pagare_id = :expediente_id
                ORDER BY a.created_at DESC, a.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['expediente_id' => $expedienteId]);
        return $stmt->fetchAll();
    }

    public function registrarAuditoria(
        int $expedienteId,
        ?int $documentoId,
        int $usuarioId,
        string $tipoEvento,
        string $detalle,
        mixed $datosPrevios = null,
        mixed $datosNuevos = null
    ): void {
        $sql = 'INSERT INTO auditoria_expediente_pagare (
                    expediente_pagare_id, documento_expediente_id, usuario_id,
                    tipo_evento, detalle, datos_previos_json, datos_nuevos_json
                ) VALUES (
                    :expediente_id, :documento_id, :usuario_id,
                    :tipo_evento, :detalle, :datos_previos_json, :datos_nuevos_json
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'expediente_id' => $expedienteId,
            'documento_id' => $documentoId,
            'usuario_id' => $usuarioId > 0 ? $usuarioId : null,
            'tipo_evento' => $tipoEvento,
            'detalle' => $detalle,
            'datos_previos_json' => $datosPrevios !== null ? json_encode($datosPrevios, JSON_UNESCAPED_UNICODE) : null,
            'datos_nuevos_json' => $datosNuevos !== null ? json_encode($datosNuevos, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    public function obtenerReportes(): array
    {
        $expedientes = $this->obtenerExpedientes();

        $incompletos = array_values(array_filter($expedientes, static function (array $row): bool {
            return in_array((string)($row['estado_expediente'] ?? ''), ['borrador', 'pendiente_documentos', 'en_revision', 'observado'], true)
                || ((string)($row['semaforo'] ?? '') === 'rojo');
        }));

        $sinCarta = [];
        foreach ($expedientes as $exp) {
            $docs = $this->obtenerDocumentosPorExpediente((int)$exp['id'], true);
            $tipos = array_column($docs, 'tipo_documento');
            $hayPagare = in_array('pagare', $tipos, true);
            $hayFirma = in_array('evidencia_firma', $tipos, true);
            $hayCarta = in_array('carta_instrucciones', $tipos, true);
            if (($hayPagare || $hayFirma) && !$hayCarta) { $sinCarta[] = $exp; }
        }

        $sqlPendientes = 'SELECT d.*, e.credito_id, e.nombre_obligado, c.nombre_completo AS cliente_nombre
                          FROM documentos_expediente d
                          INNER JOIN expediente_pagare e ON e.id = d.expediente_pagare_id
                          LEFT JOIN creditos cr ON cr.id = e.credito_id
                          LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                          WHERE d.es_activo = 1 AND d.estado_documento IN ("cargado", "en_revision")
                          ORDER BY d.fecha_cargue DESC';

        $sqlListos = 'SELECT e.*, c.nombre_completo AS cliente_nombre
                      FROM expediente_pagare e
                      LEFT JOIN creditos cr ON cr.id = e.credito_id
                      LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                      WHERE e.activo = 1 AND e.estado_expediente = "listo_para_cobro"
                      ORDER BY e.updated_at DESC';

        $sqlVig = 'SELECT d.*, e.credito_id, e.nombre_obligado, c.nombre_completo AS cliente_nombre
                   FROM documentos_expediente d
                   INNER JOIN expediente_pagare e ON e.id = d.expediente_pagare_id
                   LEFT JOIN creditos cr ON cr.id = e.credito_id
                   LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                   WHERE d.es_activo = 1 AND d.vigencia_hasta IS NOT NULL
                     AND d.vigencia_hasta <= DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY)
                   ORDER BY d.vigencia_hasta ASC';

        $sqlTraza = 'SELECT a.usuario_id, u.nombre, u.email, COUNT(*) AS total_eventos, MAX(a.created_at) AS ultimo_evento
                     FROM auditoria_expediente_pagare a
                     LEFT JOIN usuarios u ON u.id = a.usuario_id
                     GROUP BY a.usuario_id, u.nombre, u.email
                     ORDER BY total_eventos DESC, ultimo_evento DESC';

        $pendientes = $this->db->query($sqlPendientes)->fetchAll();
        $listos = $this->db->query($sqlListos)->fetchAll();
        $vig = $this->db->query($sqlVig)->fetchAll();
        $traza = $this->db->query($sqlTraza)->fetchAll();

        return [
            'incompletos' => $incompletos,
            'sin_carta' => $sinCarta,
            'pendientes_revision' => $pendientes,
            'listos_cobro' => $listos,
            'vencidos_proximos' => $vig,
            'trazabilidad_usuario' => $traza,
            'resumen' => [
                'total_expedientes' => count($expedientes),
                'total_incompletos' => count($incompletos),
                'total_sin_carta' => count($sinCarta),
                'total_pendientes_revision' => count($pendientes),
                'total_listos_cobro' => count($listos),
                'total_vencidos_proximos' => count($vig),
            ],
        ];
    }

    private function tieneTrazabilidadExpediente(int $expedienteId): bool
    {
        $sql = 'SELECT COUNT(*) AS total FROM auditoria_expediente_pagare WHERE expediente_pagare_id = :expediente_id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['expediente_id' => $expedienteId]);
        return (int)($stmt->fetch()['total'] ?? 0) > 0;
    }

    private function normalizarTexto(string $texto): string
    {
        $texto = strtolower(trim($texto));
        $texto = preg_replace('/[^a-z0-9]/', '', $texto) ?? '';
        return $texto;
    }

    private function obtenerColumnasExpediente(): array
    {
        if ($this->columnasExpedienteCache !== null) { return $this->columnasExpedienteCache; }

        $columnas = [];
        try {
            $sql = 'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla';
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['tabla' => 'expediente_pagare']);
            foreach ($stmt->fetchAll() as $row) {
                $nombre = (string)($row['COLUMN_NAME'] ?? '');
                if ($nombre !== '') { $columnas[$nombre] = true; }
            }
        } catch (Throwable $e) {
            $columnas = [
                'credito_id' => true,
                'tipo_operacion' => true,
                'negocio_id' => true,
                'contrato_id' => true,
                'tipo_obligado' => true,
                'nombre_obligado' => true,
                'identificacion_obligado' => true,
                'nombre_beneficiario' => true,
                'firmante_nombre' => true,
                'firmante_identificacion' => true,
                'codeudor_nombre' => true,
                'codeudor_identificacion' => true,
                'obligado_contrato_nombre' => true,
                'obligado_contrato_identificacion' => true,
                'fecha_suscripcion' => true,
                'fecha_vencimiento' => true,
                'monto_base' => true,
                'monto_maximo_autorizado' => true,
                'estado_expediente' => true,
                'estado_juridico' => true,
                'responsable_custodia' => true,
                'ubicacion_original' => true,
                'archivo_original_registrado' => true,
                'observaciones' => true,
                'created_by' => true,
                'updated_by' => true,
            ];
        }

        $this->columnasExpedienteCache = $columnas;
        return $this->columnasExpedienteCache;
    }
}


