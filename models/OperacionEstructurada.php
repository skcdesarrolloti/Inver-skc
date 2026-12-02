<?php
declare(strict_types=1);

class OperacionEstructurada
{
    private const TABLA = 'operaciones_estructuradas';
    private const TABLA_CATALOGOS = 'operacion_estructurada_catalogos';
    private const TABLA_OPCIONES = 'operacion_estructurada_catalogo_opciones';

    private const ESTADOS = [
        'borrador' => 'Borrador',
        'en_estudio' => 'En estudio',
        'en_negociacion' => 'En negociacion',
        'aprobada' => 'Aprobada',
        'contratada' => 'Contratada',
        'en_ejecucion' => 'En ejecucion',
        'finalizada' => 'Finalizada',
        'descartada' => 'Descartada',
    ];

    private const DEFAULT_CATALOGOS = [
        ['codigo' => 'tipo_operacion', 'nombre' => 'Que vamos a hacer', 'descripcion' => 'Decision inicial del negocio inmobiliario: construir, arrendar, vender, comprar, mejorar, operar o combinar alternativas.'],
        ['codigo' => 'tipo_operador', 'nombre' => 'Tipo de operador', 'descripcion' => 'Clasificacion del operador que explotara el inmueble.'],
        ['codigo' => 'rol_participante', 'nombre' => 'Roles de participantes', 'descripcion' => 'Roles disponibles para participantes de operaciones estructuradas.'],
    ];

    private const DEFAULT_OPCIONES = [
        'tipo_operacion' => [
            ['codigo' => 'arrendar', 'etiqueta' => 'Arrendar'],
            ['codigo' => 'vender', 'etiqueta' => 'Vender'],
            ['codigo' => 'comprar', 'etiqueta' => 'Comprar'],
            ['codigo' => 'arrendar_opcion_compra', 'etiqueta' => 'Arrendar con opcion de compra'],
            ['codigo' => 'construir_vender', 'etiqueta' => 'Construir para vender'],
            ['codigo' => 'construir_arrendar', 'etiqueta' => 'Construir para arrendar'],
            ['codigo' => 'mejorar_arrendar', 'etiqueta' => 'Mejorar o adecuar para arrendar'],
            ['codigo' => 'mejorar_arrendar_opcion_compra', 'etiqueta' => 'Mejorar y arrendar con opcion de compra'],
            ['codigo' => 'operar_activo', 'etiqueta' => 'Operar el activo'],
            ['codigo' => 'alianza_operativa', 'etiqueta' => 'Alianza operativa'],
            ['codigo' => 'aporte_recuperable_arrendamiento', 'etiqueta' => 'Aporte recuperable mediante arriendo'],
            ['codigo' => 'adecuacion_compensada', 'etiqueta' => 'Adecuacion compensada con meses de gracia'],
            ['codigo' => 'canon_fijo_variable', 'etiqueta' => 'Canon fijo mas variable'],
            ['codigo' => 'mixto', 'etiqueta' => 'Mixto / por definir'],
            ['codigo' => 'otro', 'etiqueta' => 'Otro'],
        ],
        'tipo_operador' => [
            ['codigo' => 'geriatrico', 'etiqueta' => 'Geriatrico'],
            ['codigo' => 'clinica', 'etiqueta' => 'Clinica'],
            ['codigo' => 'ips', 'etiqueta' => 'IPS'],
            ['codigo' => 'hotel', 'etiqueta' => 'Hotel'],
            ['codigo' => 'colegio', 'etiqueta' => 'Colegio'],
            ['codigo' => 'coliving', 'etiqueta' => 'Coliving'],
            ['codigo' => 'comercio', 'etiqueta' => 'Comercio'],
            ['codigo' => 'bodega', 'etiqueta' => 'Bodega'],
            ['codigo' => 'otro', 'etiqueta' => 'Otro'],
        ],
        'rol_participante' => [
            ['codigo' => 'propietario', 'etiqueta' => 'Propietario del inmueble'],
            ['codigo' => 'operador', 'etiqueta' => 'Operador'],
            ['codigo' => 'constructor', 'etiqueta' => 'Constructor'],
            ['codigo' => 'financiador', 'etiqueta' => 'Financiador'],
            ['codigo' => 'garante', 'etiqueta' => 'Garante'],
            ['codigo' => 'interventor', 'etiqueta' => 'Interventor'],
            ['codigo' => 'asesor', 'etiqueta' => 'Asesor'],
            ['codigo' => 'otro', 'etiqueta' => 'Otro'],
        ],
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->asegurarEstructura();
        $this->sincronizarDefaultsCatalogos();
    }

    public static function estados(): array
    {
        return self::ESTADOS;
    }

    public function listar(array $filtros = []): array
    {
        $where = ['o.archived_at IS NULL'];
        $params = [];

        $proyectoId = max(0, (int)numero_seguro($filtros['proyecto_id'] ?? 0));
        if ($proyectoId > 0) {
            $where[] = 'o.proyecto_id = :proyecto_id';
            $params[':proyecto_id'] = $proyectoId;
        }

        foreach (['tipo_operacion', 'estado'] as $campo) {
            $valor = trim((string)($filtros[$campo] ?? ''));
            if ($valor !== '') {
                $where[] = 'o.' . $campo . ' = :' . $campo;
                $params[':' . $campo] = $valor;
            }
        }

        $tipoOperador = trim((string)($filtros['tipo_operador'] ?? ''));
        if ($tipoOperador !== '') {
            $where[] = "(o.tipo_operador = :tipo_operador_exacto OR FIND_IN_SET(:tipo_operador_lista, REPLACE(o.tipo_operador, '|', ',')) > 0)";
            $params[':tipo_operador_exacto'] = $tipoOperador;
            $params[':tipo_operador_lista'] = $tipoOperador;
        }

        $fechaDesde = $this->fechaONull($filtros['fecha_desde'] ?? null);
        if ($fechaDesde !== null) {
            $where[] = 'o.fecha_inicio_negociacion >= :fecha_desde';
            $params[':fecha_desde'] = $fechaDesde;
        }

        $fechaHasta = $this->fechaONull($filtros['fecha_hasta'] ?? null);
        if ($fechaHasta !== null) {
            $where[] = 'o.fecha_inicio_negociacion <= :fecha_hasta';
            $params[':fecha_hasta'] = $fechaHasta;
        }

        $sql = "SELECT o.*, p.nombre AS proyecto_nombre, p.ciudad AS proyecto_ciudad, p.sector AS proyecto_sector
                FROM " . self::TABLA . " o
                INNER JOIN proyectos p ON p.id = o.proyecto_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY o.updated_at DESC, o.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $sql = "SELECT o.*, p.nombre AS proyecto_nombre, p.ciudad AS proyecto_ciudad, p.sector AS proyecto_sector
                FROM " . self::TABLA . " o
                INNER JOIN proyectos p ON p.id = o.proyecto_id
                WHERE o.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function crear(array $data, ?int $usuarioId = null): int
    {
        $payload = $this->normalizarOperacion($data);
        $this->validarOperacion($payload);
        $this->validarCodigoUnico((string)$payload[':codigo']);

        $sql = "INSERT INTO " . self::TABLA . " (
                    proyecto_id, codigo, nombre, tipo_operacion, tipo_operador, uso_previsto,
                    descripcion, objetivo_operacion, estado, fecha_inicio_negociacion,
                    fecha_estimada_entrega, duracion_contractual_meses, moneda, observaciones,
                    created_by, updated_by
                ) VALUES (
                    :proyecto_id, :codigo, :nombre, :tipo_operacion, :tipo_operador, :uso_previsto,
                    :descripcion, :objetivo_operacion, :estado, :fecha_inicio_negociacion,
                    :fecha_estimada_entrega, :duracion_contractual_meses, :moneda, :observaciones,
                    :created_by, :updated_by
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
            throw new RuntimeException('Operacion no encontrada.');
        }

        $payload = $this->normalizarOperacion($data);
        $this->validarOperacion($payload);
        $this->validarCodigoUnico((string)$payload[':codigo'], $id);

        $sql = "UPDATE " . self::TABLA . "
                SET proyecto_id = :proyecto_id,
                    codigo = :codigo,
                    nombre = :nombre,
                    tipo_operacion = :tipo_operacion,
                    tipo_operador = :tipo_operador,
                    uso_previsto = :uso_previsto,
                    descripcion = :descripcion,
                    objetivo_operacion = :objetivo_operacion,
                    estado = :estado,
                    fecha_inicio_negociacion = :fecha_inicio_negociacion,
                    fecha_estimada_entrega = :fecha_estimada_entrega,
                    duracion_contractual_meses = :duracion_contractual_meses,
                    moneda = :moneda,
                    observaciones = :observaciones,
                    updated_by = :updated_by
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [
            ':updated_by' => $usuarioId,
            ':id' => $id,
        ]);
    }

    public function duplicar(int $id, ?int $usuarioId = null): int
    {
        $operacion = $this->find($id);
        if ($operacion === null) {
            throw new RuntimeException('Operacion no encontrada para duplicar.');
        }

        $data = $operacion;
        $data['codigo'] = $this->codigoDuplicado((string)$operacion['codigo']);
        $data['nombre'] = trim((string)$operacion['nombre']) . ' (copia)';
        $data['estado'] = 'borrador';

        return $this->crear($data, $usuarioId);
    }

    public function archivar(int $id, ?int $usuarioId = null): void
    {
        $stmt = $this->pdo->prepare("UPDATE " . self::TABLA . "
            SET estado = 'descartada', archived_at = NOW(), updated_by = :updated_by
            WHERE id = :id AND archived_at IS NULL");
        $stmt->execute([
            ':id' => $id,
            ':updated_by' => $usuarioId,
        ]);
    }

    public function listarProyectos(): array
    {
        $sql = "SELECT id, nombre, ciudad, sector
                FROM proyectos
                ORDER BY nombre ASC, id ASC";
        $proyectos = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'formatearProyectoParaSelector'], $proyectos);
    }

    public function formatearProyectoParaSelector(array $proyecto): array
    {
        $id = (int)($proyecto['id'] ?? 0);
        $codigo = 'PR-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
        $nombre = trim((string)($proyecto['nombre'] ?? ('Proyecto ' . $id)));
        $ciudad = trim((string)($proyecto['ciudad'] ?? ''));
        $sector = trim((string)($proyecto['sector'] ?? ''));
        $ubicacion = $ciudad !== '' ? $ciudad : $sector;
        $etiqueta = $codigo . ' — ' . $nombre;
        if ($ubicacion !== '') {
            $etiqueta .= ' — ' . $ubicacion;
        }

        return $proyecto + [
            'codigo' => $codigo,
            'ubicacion' => $ubicacion,
            'etiqueta_selector' => $etiqueta,
            'busqueda_selector' => strtolower(trim($codigo . ' ' . $nombre . ' ' . $ciudad . ' ' . $sector)),
        ];
    }

    public function listarCatalogos(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM " . self::TABLA_CATALOGOS . " WHERE activo = 1 ORDER BY nombre ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarOpcionesPorCatalogo(string $codigoCatalogo, bool $soloActivas = true): array
    {
        $sql = "SELECT o.*, c.codigo AS catalogo_codigo, c.nombre AS catalogo_nombre
                FROM " . self::TABLA_OPCIONES . " o
                INNER JOIN " . self::TABLA_CATALOGOS . " c ON c.id = o.catalogo_id
                WHERE c.codigo = :codigo_catalogo";
        if ($soloActivas) {
            $sql .= ' AND o.activo = 1';
        }
        $sql .= ' ORDER BY o.orden ASC, o.id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':codigo_catalogo' => trim($codigoCatalogo)]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCatalogosConOpciones(bool $soloActivas = true): array
    {
        $resultado = [];
        foreach ($this->listarCatalogos() as $catalogo) {
            $codigo = (string)($catalogo['codigo'] ?? '');
            if ($codigo === '') {
                continue;
            }
            $resultado[$codigo] = [
                'catalogo' => $catalogo,
                'opciones' => $this->listarOpcionesPorCatalogo($codigo, $soloActivas),
            ];
        }
        return $resultado;
    }

    public function findOpcion(int $id): ?array
    {
        $sql = "SELECT o.*, c.codigo AS catalogo_codigo, c.nombre AS catalogo_nombre
                FROM " . self::TABLA_OPCIONES . " o
                INNER JOIN " . self::TABLA_CATALOGOS . " c ON c.id = o.catalogo_id
                WHERE o.id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function guardarOpcion(array $data): int
    {
        $catalogoCodigo = $this->normalizarCodigo((string)($data['catalogo_codigo'] ?? 'tipo_operacion'));
        $catalogoId = $this->obtenerCatalogoId($catalogoCodigo);
        if ($catalogoId <= 0) {
            throw new InvalidArgumentException('Catalogo invalido.');
        }

        $id = max(0, (int)numero_seguro($data['id'] ?? 0));
        $codigo = $this->normalizarCodigo((string)($data['codigo'] ?? ''));
        $etiqueta = trim((string)($data['etiqueta'] ?? ''));
        $descripcion = $this->cadenaONull($data['descripcion'] ?? null);
        $orden = max(0, (int)numero_seguro($data['orden'] ?? 100));
        $activo = isset($data['activo']) && (int)$data['activo'] === 0 ? 0 : 1;

        if ($etiqueta === '') {
            throw new InvalidArgumentException('La etiqueta es obligatoria.');
        }
        if ($codigo === '') {
            $codigo = $this->normalizarCodigo($etiqueta);
        }
        if ($codigo === '') {
            throw new InvalidArgumentException('No fue posible generar el codigo.');
        }

        if ($id > 0) {
            $sql = "UPDATE " . self::TABLA_OPCIONES . "
                    SET codigo = :codigo, etiqueta = :etiqueta, descripcion = :descripcion, orden = :orden, activo = :activo
                    WHERE id = :id AND catalogo_id = :catalogo_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':codigo' => $codigo,
                ':etiqueta' => $etiqueta,
                ':descripcion' => $descripcion,
                ':orden' => $orden,
                ':activo' => $activo,
                ':id' => $id,
                ':catalogo_id' => $catalogoId,
            ]);
            return $id;
        }

        $sql = "INSERT INTO " . self::TABLA_OPCIONES . " (catalogo_id, codigo, etiqueta, descripcion, orden, activo)
                VALUES (:catalogo_id, :codigo, :etiqueta, :descripcion, :orden, :activo)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':catalogo_id' => $catalogoId,
            ':codigo' => $codigo,
            ':etiqueta' => $etiqueta,
            ':descripcion' => $descripcion,
            ':orden' => $orden,
            ':activo' => $activo,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function eliminarOpcion(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE " . self::TABLA_OPCIONES . " SET activo = 0 WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function etiquetasCatalogo(string $codigoCatalogo): array
    {
        $mapa = [];
        foreach ($this->listarOpcionesPorCatalogo($codigoCatalogo, true) as $opcion) {
            $codigo = (string)($opcion['codigo'] ?? '');
            if ($codigo !== '') {
                $mapa[$codigo] = (string)($opcion['etiqueta'] ?? $codigo);
            }
        }
        return $mapa;
    }

    private function asegurarEstructura(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            proyecto_id INT NOT NULL,
            codigo VARCHAR(60) NOT NULL,
            nombre VARCHAR(180) NOT NULL,
            tipo_operacion VARCHAR(80) NOT NULL,
            tipo_operador VARCHAR(80) NULL,
            uso_previsto VARCHAR(180) NULL,
            descripcion TEXT NULL,
            objetivo_operacion TEXT NULL,
            estado VARCHAR(40) NOT NULL DEFAULT 'borrador',
            fecha_inicio_negociacion DATE NULL,
            fecha_estimada_entrega DATE NULL,
            duracion_contractual_meses INT UNSIGNED NULL,
            moneda VARCHAR(10) NOT NULL DEFAULT 'COP',
            observaciones TEXT NULL,
            archived_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by INT NULL,
            updated_by INT NULL,
            UNIQUE KEY uq_operaciones_estructuradas_codigo (codigo),
            KEY idx_operaciones_estructuradas_proyecto (proyecto_id),
            KEY idx_operaciones_estructuradas_tipo_operacion (tipo_operacion),
            KEY idx_operaciones_estructuradas_tipo_operador (tipo_operador),
            KEY idx_operaciones_estructuradas_estado (estado),
            CONSTRAINT fk_operaciones_estructuradas_proyecto FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA_CATALOGOS . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(80) NOT NULL,
            nombre VARCHAR(160) NOT NULL,
            descripcion TEXT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_operacion_catalogos_codigo (codigo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA_OPCIONES . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            catalogo_id INT UNSIGNED NOT NULL,
            codigo VARCHAR(100) NOT NULL,
            etiqueta VARCHAR(180) NOT NULL,
            descripcion TEXT NULL,
            orden INT NOT NULL DEFAULT 100,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_operacion_catalogo_opcion (catalogo_id, codigo),
            KEY idx_operacion_catalogo_opciones_catalogo (catalogo_id),
            CONSTRAINT fk_operacion_catalogo_opciones_catalogo FOREIGN KEY (catalogo_id) REFERENCES " . self::TABLA_CATALOGOS . "(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private function sincronizarDefaultsCatalogos(): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmtCatalogo = $this->pdo->prepare("INSERT INTO " . self::TABLA_CATALOGOS . " (codigo, nombre, descripcion, activo)
                VALUES (:codigo, :nombre, :descripcion, 1)
                ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion), activo = 1");
            foreach (self::DEFAULT_CATALOGOS as $catalogo) {
                $stmtCatalogo->execute([
                    ':codigo' => $catalogo['codigo'],
                    ':nombre' => $catalogo['nombre'],
                    ':descripcion' => $catalogo['descripcion'],
                ]);
            }

            $catalogos = $this->pdo->query("SELECT id, codigo FROM " . self::TABLA_CATALOGOS)->fetchAll(PDO::FETCH_ASSOC);
            $ids = [];
            foreach ($catalogos as $catalogo) {
                $ids[(string)$catalogo['codigo']] = (int)$catalogo['id'];
            }

            $stmtOpcion = $this->pdo->prepare("INSERT INTO " . self::TABLA_OPCIONES . " (catalogo_id, codigo, etiqueta, descripcion, orden, activo)
                VALUES (:catalogo_id, :codigo, :etiqueta, NULL, :orden, 1)
                ON DUPLICATE KEY UPDATE etiqueta = VALUES(etiqueta), orden = VALUES(orden), activo = 1");
            foreach (self::DEFAULT_OPCIONES as $codigoCatalogo => $opciones) {
                $catalogoId = $ids[$codigoCatalogo] ?? 0;
                if ($catalogoId <= 0) {
                    continue;
                }
                foreach ($opciones as $orden => $opcion) {
                    $stmtOpcion->execute([
                        ':catalogo_id' => $catalogoId,
                        ':codigo' => $opcion['codigo'],
                        ':etiqueta' => $opcion['etiqueta'],
                        ':orden' => ($orden + 1) * 10,
                    ]);
                }
            }

            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    private function normalizarOperacion(array $data): array
    {
        $duracionRaw = trim((string)($data['duracion_contractual_meses'] ?? ''));

        return [
            ':proyecto_id' => max(0, (int)numero_seguro($data['proyecto_id'] ?? 0)),
            ':codigo' => $this->normalizarCodigoOperacion((string)($data['codigo'] ?? '')),
            ':nombre' => trim((string)($data['nombre'] ?? '')),
            ':tipo_operacion' => $this->normalizarCodigo((string)($data['tipo_operacion'] ?? '')),
            ':tipo_operador' => $this->codigosONull($data['tipo_operador'] ?? null),
            ':uso_previsto' => $this->cadenaONull($data['uso_previsto'] ?? null),
            ':descripcion' => $this->cadenaONull($data['descripcion'] ?? null),
            ':objetivo_operacion' => $this->cadenaONull($data['objetivo_operacion'] ?? null),
            ':estado' => $this->normalizarCodigo((string)($data['estado'] ?? 'borrador')),
            ':fecha_inicio_negociacion' => $this->fechaONull($data['fecha_inicio_negociacion'] ?? null),
            ':fecha_estimada_entrega' => $this->fechaONull($data['fecha_estimada_entrega'] ?? null),
            ':duracion_contractual_meses' => $duracionRaw === '' ? null : max(0, (int)numero_seguro($duracionRaw)),
            ':moneda' => strtoupper(trim((string)($data['moneda'] ?? 'COP'))) ?: 'COP',
            ':observaciones' => $this->cadenaONull($data['observaciones'] ?? null),
        ];
    }

    private function validarOperacion(array $payload): void
    {
        if ((int)$payload[':proyecto_id'] <= 0) {
            throw new InvalidArgumentException('Debe seleccionar o crear una ficha base antes de guardar la operacion.');
        }
        if (!$this->proyectoExiste((int)$payload[':proyecto_id'])) {
            throw new InvalidArgumentException('La ficha base relacionada no existe.');
        }
        if ((string)$payload[':nombre'] === '') {
            throw new InvalidArgumentException('El nombre de la operacion es obligatorio.');
        }
        if ((string)$payload[':tipo_operacion'] === '') {
            throw new InvalidArgumentException('El tipo de operacion es obligatorio.');
        }
        if ((string)$payload[':estado'] === '' || !array_key_exists((string)$payload[':estado'], self::ESTADOS)) {
            throw new InvalidArgumentException('El estado de la operacion no es valido.');
        }
        if ($payload[':duracion_contractual_meses'] !== null && (int)$payload[':duracion_contractual_meses'] <= 0) {
            throw new InvalidArgumentException('La duracion contractual debe ser mayor que cero.');
        }
        if ((string)$payload[':codigo'] === '') {
            throw new InvalidArgumentException('El codigo de la operacion es obligatorio.');
        }
    }

    private function validarCodigoUnico(string $codigo, int $exceptoId = 0): void
    {
        $sql = "SELECT id FROM " . self::TABLA . " WHERE codigo = :codigo";
        $params = [':codigo' => $codigo];
        if ($exceptoId > 0) {
            $sql .= ' AND id <> :id';
            $params[':id'] = $exceptoId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetchColumn() !== false) {
            throw new InvalidArgumentException('El codigo de la operacion ya existe.');
        }
    }

    private function proyectoExiste(int $proyectoId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM proyectos WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $proyectoId]);
        return $stmt->fetchColumn() !== false;
    }

    private function codigoDuplicado(string $codigoBase): string
    {
        $base = $this->normalizarCodigoOperacion($codigoBase);
        if ($base === '') {
            $base = 'operacion';
        }
        for ($i = 1; $i <= 999; $i++) {
            $codigo = $base . '-COPIA' . ($i > 1 ? '-' . $i : '');
            $stmt = $this->pdo->prepare("SELECT 1 FROM " . self::TABLA . " WHERE codigo = :codigo LIMIT 1");
            $stmt->execute([':codigo' => $codigo]);
            if ($stmt->fetchColumn() === false) {
                return $codigo;
            }
        }
        throw new RuntimeException('No fue posible generar un codigo unico para la copia.');
    }

    private function obtenerCatalogoId(string $codigo): int
    {
        $stmt = $this->pdo->prepare("SELECT id FROM " . self::TABLA_CATALOGOS . " WHERE codigo = :codigo LIMIT 1");
        $stmt->execute([':codigo' => $codigo]);
        $id = $stmt->fetchColumn();
        return $id === false ? 0 : (int)$id;
    }

    private function normalizarCodigo(string $valor): string
    {
        $valor = strtolower(trim($valor));
        $valor = preg_replace('/[^a-z0-9_]+/', '_', $valor) ?? '';
        return trim($valor, '_');
    }

    private function normalizarCodigoOperacion(string $valor): string
    {
        $valor = strtoupper(trim($valor));
        $valor = preg_replace('/[^A-Z0-9_-]+/', '-', $valor) ?? '';
        return trim($valor, '-_');
    }

    private function cadenaONull(mixed $valor): ?string
    {
        $texto = trim((string)($valor ?? ''));
        return $texto === '' ? null : $texto;
    }

    private function codigosONull(mixed $valor): ?string
    {
        $items = is_array($valor) ? $valor : preg_split('/[,|]+/', (string)($valor ?? ''));
        $codigos = [];
        foreach ($items ?: [] as $item) {
            $codigo = $this->normalizarCodigo((string)$item);
            if ($codigo !== '') {
                $codigos[$codigo] = $codigo;
            }
        }
        return $codigos === [] ? null : implode(',', array_values($codigos));
    }

    private function fechaONull(mixed $valor): ?string
    {
        $texto = trim((string)($valor ?? ''));
        if ($texto === '') {
            return null;
        }
        $timestamp = strtotime($texto);
        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }
}
