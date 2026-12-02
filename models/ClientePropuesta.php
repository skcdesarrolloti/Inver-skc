<?php
declare(strict_types=1);

class ClientePropuesta extends BaseModel
{
    private const TABLA_CLIENTES = 'vp_clientes';
    private const TABLA_REQUERIMIENTOS = 'vp_cliente_requerimientos';

    public function asegurarTablas(): void
    {
        $this->db->exec('CREATE TABLE IF NOT EXISTS ' . self::TABLA_CLIENTES . ' (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            usuario_id INT NOT NULL,
            nombre VARCHAR(180) NOT NULL,
            razon_social VARCHAR(180) NULL,
            correo VARCHAR(180) NULL,
            celular VARCHAR(40) NULL,
            whatsapp VARCHAR(40) NULL,
            identificacion VARCHAR(80) NULL,
            tipo_cliente VARCHAR(60) NOT NULL DEFAULT "prospecto",
            estado VARCHAR(40) NOT NULL DEFAULT "activo",
            observaciones TEXT NULL,
            creado_at DATETIME NOT NULL,
            actualizado_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_vp_clientes_usuario (usuario_id, actualizado_at),
            KEY idx_vp_clientes_correo (correo),
            KEY idx_vp_clientes_celular (celular)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

        $this->db->exec('CREATE TABLE IF NOT EXISTS ' . self::TABLA_REQUERIMIENTOS . ' (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            cliente_id INT UNSIGNED NOT NULL,
            usuario_id INT NOT NULL,
            titulo VARCHAR(220) NOT NULL,
            tipo_operacion VARCHAR(80) NULL,
            tipo_inmueble VARCHAR(100) NULL,
            uso_propuesto VARCHAR(120) NULL,
            destinacion VARCHAR(120) NULL,
            finalidad VARCHAR(120) NULL,
            presupuesto_mensual DECIMAL(18,2) NOT NULL DEFAULT 0,
            presupuesto_ampliable TINYINT(1) NOT NULL DEFAULT 0,
            zonas_interes TEXT NULL,
            medio_contacto VARCHAR(120) NULL,
            inmueble_relacionado VARCHAR(80) NULL,
            ticket_origen VARCHAR(80) NULL,
            estado VARCHAR(40) NOT NULL DEFAULT "nuevo",
            mensaje_original TEXT NULL,
            observaciones TEXT NULL,
            creado_at DATETIME NOT NULL,
            actualizado_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_vp_req_cliente (cliente_id, actualizado_at),
            KEY idx_vp_req_usuario (usuario_id, actualizado_at),
            CONSTRAINT fk_vp_req_cliente FOREIGN KEY (cliente_id) REFERENCES ' . self::TABLA_CLIENTES . '(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public function asegurarClientePrueba(int $usuarioId): array
    {
        $this->asegurarTablas();

        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA_CLIENTES . ' WHERE usuario_id = :uid AND nombre = :nombre ORDER BY id ASC LIMIT 1');
        $stmt->execute([
            ':uid' => $usuarioId,
            ':nombre' => 'Cliente de Prueba',
        ]);
        $cliente = $stmt->fetch();

        if (!$cliente) {
            $clienteId = $this->guardarCliente($usuarioId, [
                'nombre' => 'Cliente de Prueba',
                'razon_social' => 'Kings Consulting',
                'correo' => 'rosa@kingsconsulting.co',
                'celular' => '3217580955',
                'whatsapp' => '3217580955',
                'identificacion' => '',
                'tipo_cliente' => 'prospecto',
                'estado' => 'activo',
                'observaciones' => 'Cliente creado como base de prueba desde ticket web 10268.',
            ]);
            $cliente = $this->obtenerCliente($usuarioId, $clienteId);
        }

        $clienteId = (int)($cliente['id'] ?? 0);
        if ($clienteId > 0 && $this->obtenerRequerimientoPorTicket($usuarioId, '10268') === null) {
            $this->guardarRequerimiento($usuarioId, $clienteId, [
                'titulo' => 'Cliente interesado en Casa en Arriendo',
                'tipo_operacion' => 'Arriendo',
                'tipo_inmueble' => 'Casa',
                'uso_propuesto' => 'Apartahotel',
                'destinacion' => 'Mixto',
                'finalidad' => 'Inversion',
                'presupuesto_mensual' => 16000000,
                'presupuesto_ampliable' => 1,
                'zonas_interes' => 'Bocagrande, Marbella o zonas cercanas al mar',
                'medio_contacto' => 'Sitio Web',
                'inmueble_relacionado' => '64899',
                'ticket_origen' => '10268',
                'estado' => 'nuevo',
                'mensaje_original' => 'Cliente interesada en casa en arriendo para Apartahotel ubicado en Bocagrande, Marbella o zonas cercanas al Mar. Presupuesto: $16.000.000 con posibilidad de ampliacion. Por favor contactar y brindar opciones disponibles.',
                'observaciones' => 'Datos capturados desde imagen/ticket web para estructurar base de clientes.',
            ]);
        }

        return $this->obtenerCliente($usuarioId, $clienteId) ?? [];
    }

    public function listarClientes(int $usuarioId): array
    {
        $this->asegurarTablas();
        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA_CLIENTES . ' WHERE usuario_id = :uid ORDER BY actualizado_at DESC, id DESC');
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll();
    }

    public function listarRequerimientos(int $usuarioId, int $clienteId = 0): array
    {
        $this->asegurarTablas();
        if ($clienteId > 0) {
            $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA_REQUERIMIENTOS . ' WHERE usuario_id = :uid AND cliente_id = :cliente_id ORDER BY actualizado_at DESC, id DESC');
            $stmt->execute([':uid' => $usuarioId, ':cliente_id' => $clienteId]);
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare('SELECT r.*, c.nombre AS cliente_nombre, c.correo AS cliente_correo, c.celular AS cliente_celular
            FROM ' . self::TABLA_REQUERIMIENTOS . ' r
            INNER JOIN ' . self::TABLA_CLIENTES . ' c ON c.id = r.cliente_id
            WHERE r.usuario_id = :uid
            ORDER BY r.actualizado_at DESC, r.id DESC');
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll();
    }

    public function obtenerCliente(int $usuarioId, int $id): ?array
    {
        $this->asegurarTablas();
        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA_CLIENTES . ' WHERE usuario_id = :uid AND id = :id LIMIT 1');
        $stmt->execute([':uid' => $usuarioId, ':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function obtenerRequerimiento(int $usuarioId, int $id): ?array
    {
        $this->asegurarTablas();
        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA_REQUERIMIENTOS . ' WHERE usuario_id = :uid AND id = :id LIMIT 1');
        $stmt->execute([':uid' => $usuarioId, ':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function obtenerRequerimientoPorTicket(int $usuarioId, string $ticket): ?array
    {
        $this->asegurarTablas();
        $stmt = $this->db->prepare('SELECT * FROM ' . self::TABLA_REQUERIMIENTOS . ' WHERE usuario_id = :uid AND ticket_origen = :ticket ORDER BY id ASC LIMIT 1');
        $stmt->execute([':uid' => $usuarioId, ':ticket' => $ticket]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function guardarCliente(int $usuarioId, array $data): int
    {
        $this->asegurarTablas();

        $id = (int)($data['id'] ?? 0);
        $params = [
            ':uid' => $usuarioId,
            ':nombre' => $this->texto($data['nombre'] ?? 'Cliente sin nombre', 180),
            ':razon_social' => $this->nullable($data['razon_social'] ?? '', 180),
            ':correo' => $this->nullable($data['correo'] ?? '', 180),
            ':celular' => $this->nullable($data['celular'] ?? '', 40),
            ':whatsapp' => $this->nullable($data['whatsapp'] ?? '', 40),
            ':identificacion' => $this->nullable($data['identificacion'] ?? '', 80),
            ':tipo_cliente' => $this->texto($data['tipo_cliente'] ?? 'prospecto', 60),
            ':estado' => $this->texto($data['estado'] ?? 'activo', 40),
            ':observaciones' => $this->nullable($data['observaciones'] ?? '', 5000),
        ];

        if ($id > 0 && $this->obtenerCliente($usuarioId, $id) !== null) {
            $params[':id'] = $id;
            $stmt = $this->db->prepare('UPDATE ' . self::TABLA_CLIENTES . ' SET
                nombre = :nombre,
                razon_social = :razon_social,
                correo = :correo,
                celular = :celular,
                whatsapp = :whatsapp,
                identificacion = :identificacion,
                tipo_cliente = :tipo_cliente,
                estado = :estado,
                observaciones = :observaciones,
                actualizado_at = NOW()
                WHERE usuario_id = :uid AND id = :id');
            $stmt->execute($params);
            return $id;
        }

        $stmt = $this->db->prepare('INSERT INTO ' . self::TABLA_CLIENTES . ' (
            usuario_id, nombre, razon_social, correo, celular, whatsapp, identificacion, tipo_cliente, estado, observaciones, creado_at, actualizado_at
        ) VALUES (
            :uid, :nombre, :razon_social, :correo, :celular, :whatsapp, :identificacion, :tipo_cliente, :estado, :observaciones, NOW(), NOW()
        )');
        $stmt->execute($params);
        return (int)$this->db->lastInsertId();
    }

    public function guardarRequerimiento(int $usuarioId, int $clienteId, array $data): int
    {
        $this->asegurarTablas();
        if ($clienteId <= 0 || $this->obtenerCliente($usuarioId, $clienteId) === null) {
            throw new InvalidArgumentException('Cliente no valido para guardar requerimiento.');
        }

        $id = (int)($data['id'] ?? 0);
        $params = [
            ':uid' => $usuarioId,
            ':cliente_id' => $clienteId,
            ':titulo' => $this->texto($data['titulo'] ?? 'Requerimiento sin titulo', 220),
            ':tipo_operacion' => $this->nullable($data['tipo_operacion'] ?? '', 80),
            ':tipo_inmueble' => $this->nullable($data['tipo_inmueble'] ?? '', 100),
            ':uso_propuesto' => $this->nullable($data['uso_propuesto'] ?? '', 120),
            ':destinacion' => $this->nullable($data['destinacion'] ?? '', 120),
            ':finalidad' => $this->nullable($data['finalidad'] ?? '', 120),
            ':presupuesto_mensual' => numero_seguro($data['presupuesto_mensual'] ?? 0),
            ':presupuesto_ampliable' => !empty($data['presupuesto_ampliable']) ? 1 : 0,
            ':zonas_interes' => $this->nullable($data['zonas_interes'] ?? '', 5000),
            ':medio_contacto' => $this->nullable($data['medio_contacto'] ?? '', 120),
            ':inmueble_relacionado' => $this->nullable($data['inmueble_relacionado'] ?? '', 80),
            ':ticket_origen' => $this->nullable($data['ticket_origen'] ?? '', 80),
            ':estado' => $this->texto($data['estado'] ?? 'nuevo', 40),
            ':mensaje_original' => $this->nullable($data['mensaje_original'] ?? '', 8000),
            ':observaciones' => $this->nullable($data['observaciones'] ?? '', 5000),
        ];

        if ($id > 0 && $this->obtenerRequerimiento($usuarioId, $id) !== null) {
            $params[':id'] = $id;
            $stmt = $this->db->prepare('UPDATE ' . self::TABLA_REQUERIMIENTOS . ' SET
                cliente_id = :cliente_id,
                titulo = :titulo,
                tipo_operacion = :tipo_operacion,
                tipo_inmueble = :tipo_inmueble,
                uso_propuesto = :uso_propuesto,
                destinacion = :destinacion,
                finalidad = :finalidad,
                presupuesto_mensual = :presupuesto_mensual,
                presupuesto_ampliable = :presupuesto_ampliable,
                zonas_interes = :zonas_interes,
                medio_contacto = :medio_contacto,
                inmueble_relacionado = :inmueble_relacionado,
                ticket_origen = :ticket_origen,
                estado = :estado,
                mensaje_original = :mensaje_original,
                observaciones = :observaciones,
                actualizado_at = NOW()
                WHERE usuario_id = :uid AND id = :id');
            $stmt->execute($params);
            return $id;
        }

        $stmt = $this->db->prepare('INSERT INTO ' . self::TABLA_REQUERIMIENTOS . ' (
            cliente_id, usuario_id, titulo, tipo_operacion, tipo_inmueble, uso_propuesto, destinacion, finalidad,
            presupuesto_mensual, presupuesto_ampliable, zonas_interes, medio_contacto, inmueble_relacionado,
            ticket_origen, estado, mensaje_original, observaciones, creado_at, actualizado_at
        ) VALUES (
            :cliente_id, :uid, :titulo, :tipo_operacion, :tipo_inmueble, :uso_propuesto, :destinacion, :finalidad,
            :presupuesto_mensual, :presupuesto_ampliable, :zonas_interes, :medio_contacto, :inmueble_relacionado,
            :ticket_origen, :estado, :mensaje_original, :observaciones, NOW(), NOW()
        )');
        $stmt->execute($params);
        return (int)$this->db->lastInsertId();
    }

    private function texto(mixed $valor, int $max): string
    {
        $texto = trim((string)$valor);
        if ($texto === '') {
            $texto = 'Sin dato';
        }
        return mb_substr($texto, 0, $max);
    }

    private function nullable(mixed $valor, int $max): ?string
    {
        $texto = trim((string)$valor);
        return $texto === '' ? null : mb_substr($texto, 0, $max);
    }
}
