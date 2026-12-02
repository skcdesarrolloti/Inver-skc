<?php
declare(strict_types=1);

class Usuario extends BaseModel
{
    public function asegurarTabla(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS usuarios (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nombre VARCHAR(180) NOT NULL,
            email VARCHAR(180) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            rol VARCHAR(60) NOT NULL DEFAULT "analista",
            activo TINYINT(1) NOT NULL DEFAULT 1,
            documento VARCHAR(60) NULL,
            telefono VARCHAR(60) NULL,
            ultimo_acceso DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_usuarios_email (email),
            KEY idx_usuarios_rol (rol),
            KEY idx_usuarios_activo (activo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->db->exec($sql);
    }

    public function contarUsuarios(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM usuarios');
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0);
    }

    public function sembrarAdminPorDefecto(string $nombre, string $email, string $passwordPlano): bool
    {
        $this->asegurarTabla();
        $existente = $this->buscarPorEmail($email);
        if ($existente) {
            return false;
        }
        $hash = password_hash($passwordPlano, PASSWORD_BCRYPT);
        $sql = 'INSERT INTO usuarios (nombre, email, password_hash, rol, activo, created_at, updated_at)
                VALUES (:nombre, :email, :password_hash, :rol, 1, NOW(), NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':email' => $email,
            ':password_hash' => $hash,
            ':rol' => 'administrador',
        ]);
        return true;
    }

    public function buscarPorEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM usuarios WHERE LOWER(email) = LOWER(:email) LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        return $usuario ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $sql = 'SELECT * FROM usuarios WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function actualizarUltimoAcceso(int $idUsuario): void
    {
        $sql = 'UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $idUsuario]);
    }

    public function listarTodos(): array
    {
        $this->asegurarTabla();
        $stmt = $this->db->query('SELECT id, nombre, email, rol, activo, documento, telefono, ultimo_acceso, created_at FROM usuarios ORDER BY activo DESC, rol ASC, nombre ASC');
        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }

    public function crearUsuario(string $nombre, string $email, string $passwordPlano, string $rol, string $documento = '', string $telefono = ''): array
    {
        $this->asegurarTabla();
        $existente = $this->buscarPorEmail($email);
        if ($existente) {
            return ['ok' => false, 'mensaje' => 'Ya existe un usuario con ese correo electronico.'];
        }
        $hash = password_hash($passwordPlano, PASSWORD_BCRYPT);
        $sql = 'INSERT INTO usuarios (nombre, email, password_hash, rol, activo, documento, telefono, created_at, updated_at)
                VALUES (:nombre, :email, :password_hash, :rol, 1, :documento, :telefono, NOW(), NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre' => $nombre,
            ':email' => $email,
            ':password_hash' => $hash,
            ':rol' => $rol,
            ':documento' => $documento,
            ':telefono' => $telefono,
        ]);
        return ['ok' => true, 'id' => (int)$this->db->lastInsertId()];
    }

    public function actualizarUsuario(int $id, array $cambios): bool
    {
        $sets = [];
        $params = [':id' => $id];
        $permitidos = ['nombre', 'rol', 'documento', 'telefono', 'activo'];
        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $cambios)) {
                $sets[] = "$campo = :$campo";
                $params[":$campo"] = $cambios[$campo];
            }
        }
        if (empty($sets)) {
            return false;
        }
        if (!empty($cambios['password'])) {
            $sets[] = 'password_hash = :password_hash';
            $params[':password_hash'] = password_hash((string)$cambios['password'], PASSWORD_BCRYPT);
        }
        $sets[] = 'updated_at = NOW()';
        $sql = 'UPDATE usuarios SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function eliminarUsuario(int $id): bool
    {
        $sql = 'DELETE FROM usuarios WHERE id = :id LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}