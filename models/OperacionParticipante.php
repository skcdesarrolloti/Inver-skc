<?php
declare(strict_types=1);

class OperacionParticipante
{
    private const TABLA = 'operaciones_participantes';

    private const TIPOS_PERSONA = [
        'natural' => 'Persona natural',
        'juridica' => 'Persona juridica',
    ];

    private const ESTADOS = [
        'activo' => 'Activo',
        'inactivo' => 'Inactivo',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->asegurarEstructura();
    }

    public static function tiposPersona(): array
    {
        return self::TIPOS_PERSONA;
    }

    public static function estados(): array
    {
        return self::ESTADOS;
    }

    public function listarPorOperacion(int $operacionId, bool $incluirInactivos = true): array
    {
        $sql = "SELECT * FROM " . self::TABLA . " WHERE operacion_id = :operacion_id";
        if (!$incluirInactivos) {
            $sql .= " AND estado = 'activo'";
        }
        $sql .= ' ORDER BY estado ASC, es_principal DESC, rol ASC, nombre_razon_social ASC, id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':operacion_id' => $operacionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM " . self::TABLA . " WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function crear(array $data, ?int $usuarioId = null): int
    {
        $payload = $this->normalizar($data);
        $this->validar($payload);

        $sql = "INSERT INTO " . self::TABLA . " (
                    operacion_id, tipo_persona, tipo_documento, numero_documento,
                    nombre_razon_social, correo, telefono, direccion, ciudad, rol,
                    es_principal, participacion_conjunta, porcentaje_participacion,
                    representante_legal, documento_representante, observaciones,
                    estado, created_by, updated_by
                ) VALUES (
                    :operacion_id, :tipo_persona, :tipo_documento, :numero_documento,
                    :nombre_razon_social, :correo, :telefono, :direccion, :ciudad, :rol,
                    :es_principal, :participacion_conjunta, :porcentaje_participacion,
                    :representante_legal, :documento_representante, :observaciones,
                    :estado, :created_by, :updated_by
                )";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [
            ':created_by' => $usuarioId,
            ':updated_by' => $usuarioId,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $data, ?int $usuarioId = null): void
    {
        if ($this->find($id) === null) {
            throw new RuntimeException('Participante no encontrado.');
        }

        $payload = $this->normalizar($data);
        $this->validar($payload, $id);

        $sql = "UPDATE " . self::TABLA . "
                SET operacion_id = :operacion_id,
                    tipo_persona = :tipo_persona,
                    tipo_documento = :tipo_documento,
                    numero_documento = :numero_documento,
                    nombre_razon_social = :nombre_razon_social,
                    correo = :correo,
                    telefono = :telefono,
                    direccion = :direccion,
                    ciudad = :ciudad,
                    rol = :rol,
                    es_principal = :es_principal,
                    participacion_conjunta = :participacion_conjunta,
                    porcentaje_participacion = :porcentaje_participacion,
                    representante_legal = :representante_legal,
                    documento_representante = :documento_representante,
                    observaciones = :observaciones,
                    estado = :estado,
                    updated_by = :updated_by
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [
            ':updated_by' => $usuarioId,
            ':id' => $id,
        ]);
    }

    public function inactivar(int $id, ?int $usuarioId = null): void
    {
        $participante = $this->find($id);
        if ($participante === null) {
            throw new RuntimeException('Participante no encontrado para inactivar.');
        }

        if ((string)($participante['rol'] ?? '') === 'propietario' && (int)($participante['es_principal'] ?? 0) === 1 && (string)($participante['estado'] ?? '') === 'activo') {
            if ($this->contarPrincipalesActivos((int)$participante['operacion_id'], 'propietario', $id) <= 0) {
                throw new InvalidArgumentException('No se puede dejar la operacion sin propietario principal activo.');
            }
        }

        $stmt = $this->pdo->prepare("UPDATE " . self::TABLA . " SET estado = 'inactivo', updated_by = :updated_by WHERE id = :id");
        $stmt->execute([
            ':id' => $id,
            ':updated_by' => $usuarioId,
        ]);
    }

    public function existePrincipalActivo(int $operacionId, string $rol): bool
    {
        return $this->contarPrincipalesActivos($operacionId, $rol) > 0;
    }

    public function validarOperacionPuedeNegociar(int $operacionId): void
    {
        if (!$this->existePrincipalActivo($operacionId, 'operador')) {
            throw new InvalidArgumentException('No se puede pasar a en_negociacion sin un operador principal activo.');
        }
    }

    private function validar(array $payload, int $exceptoId = 0): void
    {
        $operacionId = (int)$payload[':operacion_id'];
        $rol = (string)$payload[':rol'];
        $documento = (string)($payload[':numero_documento'] ?? '');

        if ($operacionId <= 0) {
            throw new InvalidArgumentException('La operacion es obligatoria.');
        }
        if (!$this->operacionExiste($operacionId)) {
            throw new InvalidArgumentException('La operacion relacionada no existe.');
        }
        if ((string)$payload[':nombre_razon_social'] === '') {
            throw new InvalidArgumentException('El nombre o razon social es obligatorio.');
        }
        if (!array_key_exists((string)$payload[':tipo_persona'], self::TIPOS_PERSONA)) {
            throw new InvalidArgumentException('El tipo de persona es obligatorio.');
        }
        if ($rol === '') {
            throw new InvalidArgumentException('El rol es obligatorio.');
        }
        if (!array_key_exists((string)$payload[':estado'], self::ESTADOS)) {
            throw new InvalidArgumentException('El estado del participante no es valido.');
        }

        $porcentaje = (float)$payload[':porcentaje_participacion'];
        if ($porcentaje < 0 || $porcentaje > 100) {
            throw new InvalidArgumentException('El porcentaje de participacion debe estar entre 0 y 100.');
        }

        if ($documento !== '' && $this->documentoExisteEnRol($operacionId, $rol, $documento, $exceptoId)) {
            throw new InvalidArgumentException('El documento ya existe dentro de esta operacion con el mismo rol.');
        }

        if ((int)$payload[':es_principal'] === 1 && (string)$payload[':estado'] === 'activo') {
            $this->validarPrincipal($operacionId, $rol, (int)$payload[':participacion_conjunta'], $exceptoId);
        }

        $this->validarSumaPorcentajes($operacionId, $rol, $porcentaje, $exceptoId);

        if ($exceptoId > 0) {
            $actual = $this->find($exceptoId);
            if ($actual !== null && (string)($actual['rol'] ?? '') === 'propietario' && (int)($actual['es_principal'] ?? 0) === 1 && (string)($actual['estado'] ?? '') === 'activo') {
                $mantienePropietarioPrincipal = (string)$payload[':estado'] === 'activo'
                    && (string)$payload[':rol'] === 'propietario'
                    && (int)$payload[':es_principal'] === 1;
                if (!$mantienePropietarioPrincipal && $this->contarPrincipalesActivos($operacionId, 'propietario', $exceptoId) <= 0) {
                    throw new InvalidArgumentException('No se puede dejar la operacion sin propietario principal activo.');
                }
            }
        }
    }

    private function validarPrincipal(int $operacionId, string $rol, int $participacionConjunta, int $exceptoId): void
    {
        $sql = "SELECT id, participacion_conjunta
                FROM " . self::TABLA . "
                WHERE operacion_id = :operacion_id
                  AND rol = :rol
                  AND es_principal = 1
                  AND estado = 'activo'";
        $params = [':operacion_id' => $operacionId, ':rol' => $rol];
        if ($exceptoId > 0) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $principales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($principales === []) {
            return;
        }

        if ($participacionConjunta !== 1) {
            throw new InvalidArgumentException('Ya existe un participante principal activo con el mismo rol. Marca participacion conjunta para permitir coparticipantes.');
        }
        foreach ($principales as $principal) {
            if ((int)($principal['participacion_conjunta'] ?? 0) !== 1) {
                throw new InvalidArgumentException('Ya existe un principal del mismo rol sin participacion conjunta.');
            }
        }
    }

    private function validarSumaPorcentajes(int $operacionId, string $rol, float $porcentaje, int $exceptoId): void
    {
        $sql = "SELECT COALESCE(SUM(porcentaje_participacion), 0)
                FROM " . self::TABLA . "
                WHERE operacion_id = :operacion_id
                  AND rol = :rol
                  AND estado = 'activo'";
        $params = [':operacion_id' => $operacionId, ':rol' => $rol];
        if ($exceptoId > 0) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $suma = (float)$stmt->fetchColumn();
        if (($suma + $porcentaje) > 100.0001) {
            throw new InvalidArgumentException('La suma de porcentajes por rol no debe superar 100 %.');
        }
    }

    private function contarPrincipalesActivos(int $operacionId, string $rol, int $exceptoId = 0): int
    {
        $sql = "SELECT COUNT(*) FROM " . self::TABLA . "
                WHERE operacion_id = :operacion_id
                  AND rol = :rol
                  AND es_principal = 1
                  AND estado = 'activo'";
        $params = [':operacion_id' => $operacionId, ':rol' => $rol];
        if ($exceptoId > 0) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    private function documentoExisteEnRol(int $operacionId, string $rol, string $documento, int $exceptoId = 0): bool
    {
        $sql = "SELECT 1 FROM " . self::TABLA . "
                WHERE operacion_id = :operacion_id
                  AND rol = :rol
                  AND numero_documento = :numero_documento";
        $params = [':operacion_id' => $operacionId, ':rol' => $rol, ':numero_documento' => $documento];
        if ($exceptoId > 0) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    private function normalizar(array $data): array
    {
        $tipoPersona = $this->normalizarCodigo((string)($data['tipo_persona'] ?? 'natural'));
        $esJuridica = $tipoPersona === 'juridica';

        return [
            ':operacion_id' => max(0, (int)numero_seguro($data['operacion_id'] ?? 0)),
            ':tipo_persona' => $tipoPersona,
            ':tipo_documento' => $this->cadenaONull($data['tipo_documento'] ?? null),
            ':numero_documento' => $this->cadenaONull($data['numero_documento'] ?? null),
            ':nombre_razon_social' => trim((string)($data['nombre_razon_social'] ?? '')),
            ':correo' => $this->cadenaONull($data['correo'] ?? null),
            ':telefono' => $this->cadenaONull($data['telefono'] ?? null),
            ':direccion' => $this->cadenaONull($data['direccion'] ?? null),
            ':ciudad' => $this->cadenaONull($data['ciudad'] ?? null),
            ':rol' => $this->normalizarCodigo((string)($data['rol'] ?? '')),
            ':es_principal' => isset($data['es_principal']) && (int)$data['es_principal'] === 1 ? 1 : 0,
            ':participacion_conjunta' => isset($data['participacion_conjunta']) && (int)$data['participacion_conjunta'] === 1 ? 1 : 0,
            ':porcentaje_participacion' => numero_seguro($data['porcentaje_participacion'] ?? 0),
            ':representante_legal' => $esJuridica ? $this->cadenaONull($data['representante_legal'] ?? null) : null,
            ':documento_representante' => $esJuridica ? $this->cadenaONull($data['documento_representante'] ?? null) : null,
            ':observaciones' => $this->cadenaONull($data['observaciones'] ?? null),
            ':estado' => $this->normalizarCodigo((string)($data['estado'] ?? 'activo')) ?: 'activo',
        ];
    }

    private function asegurarEstructura(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            operacion_id INT UNSIGNED NOT NULL,
            tipo_persona VARCHAR(20) NOT NULL,
            tipo_documento VARCHAR(40) NULL,
            numero_documento VARCHAR(80) NULL,
            nombre_razon_social VARCHAR(180) NOT NULL,
            correo VARCHAR(160) NULL,
            telefono VARCHAR(80) NULL,
            direccion VARCHAR(180) NULL,
            ciudad VARCHAR(120) NULL,
            rol VARCHAR(80) NOT NULL,
            es_principal TINYINT(1) NOT NULL DEFAULT 0,
            participacion_conjunta TINYINT(1) NOT NULL DEFAULT 0,
            porcentaje_participacion DECIMAL(8,4) NOT NULL DEFAULT 0,
            representante_legal VARCHAR(180) NULL,
            documento_representante VARCHAR(80) NULL,
            observaciones TEXT NULL,
            estado VARCHAR(20) NOT NULL DEFAULT 'activo',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by INT NULL,
            updated_by INT NULL,
            KEY idx_operaciones_participantes_operacion (operacion_id),
            KEY idx_operaciones_participantes_rol (rol),
            KEY idx_operaciones_participantes_estado (estado),
            KEY idx_operaciones_participantes_documento (operacion_id, rol, numero_documento),
            CONSTRAINT fk_operaciones_participantes_operacion FOREIGN KEY (operacion_id) REFERENCES operaciones_estructuradas(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private function operacionExiste(int $operacionId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM operaciones_estructuradas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $operacionId]);
        return $stmt->fetchColumn() !== false;
    }

    private function normalizarCodigo(string $valor): string
    {
        $valor = strtolower(trim($valor));
        $valor = preg_replace('/[^a-z0-9_]+/', '_', $valor) ?? '';
        return trim($valor, '_');
    }

    private function cadenaONull(mixed $valor): ?string
    {
        $texto = trim((string)($valor ?? ''));
        return $texto === '' ? null : $texto;
    }
}
