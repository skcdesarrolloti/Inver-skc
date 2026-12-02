<?php
declare(strict_types=1);

class OperacionModeloOperador
{
    private const TABLA = 'operaciones_modelo_operador';
    private const TABLA_HISTORIAL = 'operaciones_modelo_operador_historial';

    private const UNIDADES_CAPACIDAD = [
        'residentes' => 'Residentes',
        'camas' => 'Camas',
        'habitaciones' => 'Habitaciones',
        'consultas' => 'Consultas',
        'pacientes' => 'Pacientes',
        'cupos' => 'Cupos',
        'unidades' => 'Unidades',
        'puestos' => 'Puestos',
        'otra' => 'Otra',
    ];

    private const NIVELES_CONFIANZA = [
        'bajo' => 'Bajo',
        'medio' => 'Medio',
        'alto' => 'Alto',
    ];

    private const ESTADOS_VALIDACION = [
        'estimado' => 'Estimado',
        'declarado' => 'Declarado por la parte',
        'soportado' => 'Con soporte',
        'validado' => 'Validado',
    ];

    private const ALCANCES_TARIFA = [
        'todos_los_servicios' => 'Incluye todos los servicios',
        'servicios_basicos' => 'Incluye servicios basicos',
        'sin_servicios_adicionales' => 'No incluye servicios adicionales',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->asegurarEstructura();
    }

    public static function unidadesCapacidad(): array
    {
        return self::UNIDADES_CAPACIDAD;
    }

    public static function nivelesConfianza(): array
    {
        return self::NIVELES_CONFIANZA;
    }

    public static function estadosValidacion(): array
    {
        return self::ESTADOS_VALIDACION;
    }

    public static function alcancesTarifa(): array
    {
        return self::ALCANCES_TARIFA;
    }

    public function obtenerPorOperacion(int $operacionId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . self::TABLA . ' WHERE operacion_id = :operacion_id LIMIT 1');
        $stmt->execute([':operacion_id' => $operacionId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function inicial(int $operacionId): array
    {
        return [
            'operacion_id' => $operacionId,
            'unidad_capacidad' => 'residentes',
            'capacidad_instalada' => 0,
            'capacidad_habilitada' => 0,
            'tarifa_minima' => 0,
            'tarifa_probable' => 0,
            'tarifa_maxima' => 0,
            'ocupacion_inicial' => 0,
            'ocupacion_minima' => 0,
            'ocupacion_probable' => 0,
            'ocupacion_maxima' => 0,
            'meses_estabilizacion' => 0,
            'otros_ingresos_mensuales' => 0,
            'otros_ingresos_mensuales_minimos' => 0,
            'otros_ingresos_mensuales_probables' => 0,
            'otros_ingresos_mensuales_maximos' => 0,
            'costo_variable_unitario_minimo' => 0,
            'costo_variable_unitario_probable' => 0,
            'costo_variable_unitario_maximo' => 0,
            'costos_fijos_mensuales_minimos' => 0,
            'costos_fijos_mensuales_probables' => 0,
            'costos_fijos_mensuales_maximos' => 0,
            'margen_minimo_operador' => 0,
            'utilidad_minima_mensual' => 0,
            'canon_maximo_declarado' => 0,
            'alcance_tarifa' => 'servicios_basicos',
            'fuente_informacion' => null,
            'nivel_confianza' => 'medio',
            'fecha_corte' => date('Y-m-d'),
            'estado_validacion' => 'estimado',
            'observaciones' => null,
        ];
    }

    public function guardar(int $operacionId, array $data, ?int $usuarioId = null): int
    {
        if ($operacionId <= 0 || !$this->operacionExiste($operacionId)) {
            throw new InvalidArgumentException('La operacion es obligatoria.');
        }

        $actual = $this->obtenerPorOperacion($operacionId);
        $payload = $this->normalizar($operacionId, $data);
        $this->validar($payload);

        if ($actual === null) {
            $id = $this->insertar($payload, $usuarioId);
            $this->registrarHistorial($operacionId, $id, 'modelo_operador', null, 'Creado', 'Creacion de modelo del operador', $usuarioId);
            return $id;
        }

        $id = (int)$actual['id'];
        $this->actualizar($id, $payload, $usuarioId);
        $motivo = $this->cadenaONull($data['motivo_historial'] ?? null) ?? $this->cadenaONull($data['observaciones'] ?? null) ?? 'Actualizacion de modelo del operador';
        foreach ($this->camposPersistidos() as $campo) {
            $anterior = (string)($actual[$campo] ?? '');
            $nuevo = (string)($payload[':' . $campo] ?? '');
            if ($anterior !== $nuevo) {
                $this->registrarHistorial($operacionId, $id, $campo, $anterior, $nuevo, $motivo, $usuarioId);
            }
        }
        return $id;
    }

    public function historial(int $operacionId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . self::TABLA_HISTORIAL . ' WHERE operacion_id = :operacion_id ORDER BY created_at DESC, id DESC LIMIT 80');
        $stmt->execute([':operacion_id' => $operacionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function escenarios(array $modelo): array
    {
        return [
            'conservador' => $this->calcularEscenario($modelo, 'Conservador', 'tarifa_minima', 'ocupacion_minima', 'otros_ingresos_mensuales_minimos', 'costo_variable_unitario_maximo', 'costos_fijos_mensuales_maximos'),
            'probable' => $this->calcularEscenario($modelo, 'Probable', 'tarifa_probable', 'ocupacion_probable', 'otros_ingresos_mensuales_probables', 'costo_variable_unitario_probable', 'costos_fijos_mensuales_probables'),
            'favorable' => $this->calcularEscenario($modelo, 'Favorable', 'tarifa_maxima', 'ocupacion_maxima', 'otros_ingresos_mensuales_maximos', 'costo_variable_unitario_minimo', 'costos_fijos_mensuales_minimos'),
        ];
    }

    private function calcularEscenario(array $modelo, string $nombre, string $campoTarifa, string $campoOcupacion, string $campoOtrosIngresos, string $campoVariable, string $campoFijos): array
    {
        $capacidad = (float)($modelo['capacidad_habilitada'] ?? 0);
        $tarifa = (float)($modelo[$campoTarifa] ?? 0);
        $ocupacion = (float)($modelo[$campoOcupacion] ?? 0);
        $variable = (float)($modelo[$campoVariable] ?? 0);
        $fijos = (float)($modelo[$campoFijos] ?? 0);
        $otrosIngresos = (float)($modelo[$campoOtrosIngresos] ?? ($modelo['otros_ingresos_mensuales'] ?? 0));
        $utilidadMinima = (float)($modelo['utilidad_minima_mensual'] ?? 0);
        $margenMinimo = (float)($modelo['margen_minimo_operador'] ?? 0);
        $canonDeclarado = (float)($modelo['canon_maximo_declarado'] ?? 0);

        if ($capacidad <= 0 || $tarifa <= 0 || $ocupacion <= 0 || $variable <= 0 || $fijos <= 0) {
            return [
                'nombre' => $nombre,
                'completo' => false,
                'semaforo' => 'secondary',
                'mensaje' => 'Informacion incompleta',
                'interpretacion' => 'Faltan variables indispensables: capacidad habilitada, tarifa, ocupacion estabilizada, costo variable y costos fijos.',
            ];
        }

        $unidadesOcupadas = $capacidad * ($ocupacion / 100);
        $ingresosPrincipales = $unidadesOcupadas * $tarifa;
        $ingresosTotales = $ingresosPrincipales + $otrosIngresos;
        $costosVariables = $unidadesOcupadas * $variable;
        $costosOperativos = $costosVariables + $fijos;
        $ebitda = $ingresosTotales - $costosOperativos;
        $margenEbitda = $ingresosTotales > 0 ? $ebitda / $ingresosTotales : 0;
        $reservaMinima = max($utilidadMinima, $ingresosTotales * ($margenMinimo / 100));
        $canonSostenible = max(0, $ebitda - $reservaMinima);
        $diferenciaCanonDeclarado = $canonSostenible - $canonDeclarado;

        $semaforo = 'success';
        $estadoEscenario = 'Capacidad de canon';
        $mensaje = 'Este escenario presenta capacidad preliminar para asumir un canon.';
        if ($ebitda <= 0) {
            $semaforo = 'danger';
            $estadoEscenario = 'Operacion inviable antes del canon';
            $mensaje = 'La operacion no cubre sus propios costos antes de pagar arrendamiento. No se debe calcular aporte recuperable con este escenario.';
        } elseif ($canonSostenible <= 0) {
            $semaforo = 'warning';
            $estadoEscenario = 'Margen insuficiente';
            $mensaje = 'La operacion genera resultado positivo, pero no conserva el margen minimo requerido por el operador.';
        }

        return [
            'nombre' => $nombre,
            'completo' => true,
            'semaforo' => $semaforo,
            'estado' => $estadoEscenario,
            'mensaje' => $mensaje,
            'interpretacion' => sprintf(
                '%s: con %.2f unidades ocupadas, ingresos por %s y costos operativos por %s, el EBITDA antes de canon seria de %s. Despues de reservar %s para el operador, el canon sostenible seria de %s.',
                $nombre,
                $unidadesOcupadas,
                $this->formatoMoneda($ingresosTotales),
                $this->formatoMoneda($costosOperativos),
                $this->formatoMoneda($ebitda),
                $this->formatoMoneda($reservaMinima),
                $this->formatoMoneda($canonSostenible)
            ),
            'unidades_ocupadas' => $unidadesOcupadas,
            'ingresos_principales' => $ingresosPrincipales,
            'ingresos_totales' => $ingresosTotales,
            'costos_variables' => $costosVariables,
            'costos_fijos' => $fijos,
            'costos_operativos_totales' => $costosOperativos,
            'ebitda_antes_canon' => $ebitda,
            'margen_ebitda' => $margenEbitda,
            'reserva_minima_operador' => $reservaMinima,
            'canon_sostenible' => $canonSostenible,
            'canon_maximo_declarado' => $canonDeclarado,
            'diferencia_canon_declarado' => $diferenciaCanonDeclarado,
        ];
    }

    private function insertar(array $payload, ?int $usuarioId): int
    {
        $campos = $this->camposPersistidos();
        $sql = 'INSERT INTO ' . self::TABLA . ' (' . implode(', ', $campos) . ', created_by, updated_by) VALUES (' . implode(', ', array_map(static fn(string $campo): string => ':' . $campo, $campos)) . ', :created_by, :updated_by)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [':created_by' => $usuarioId, ':updated_by' => $usuarioId]);
        return (int)$this->pdo->lastInsertId();
    }

    private function actualizar(int $id, array $payload, ?int $usuarioId): void
    {
        $asignaciones = array_map(static fn(string $campo): string => $campo . ' = :' . $campo, array_filter($this->camposPersistidos(), static fn(string $campo): bool => $campo !== 'operacion_id'));
        $sql = 'UPDATE ' . self::TABLA . ' SET ' . implode(', ', $asignaciones) . ', updated_by = :updated_by WHERE id = :id AND operacion_id = :operacion_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [':updated_by' => $usuarioId, ':id' => $id]);
    }

    private function normalizar(int $operacionId, array $data): array
    {
        return [
            ':operacion_id' => $operacionId,
            ':unidad_capacidad' => $this->normalizarCodigo((string)($data['unidad_capacidad'] ?? 'residentes')) ?: 'residentes',
            ':capacidad_instalada' => $this->numero($data['capacidad_instalada'] ?? 0),
            ':capacidad_habilitada' => $this->numero($data['capacidad_habilitada'] ?? 0),
            ':tarifa_minima' => $this->moneda($data['tarifa_minima'] ?? 0),
            ':tarifa_probable' => $this->moneda($data['tarifa_probable'] ?? 0),
            ':tarifa_maxima' => $this->moneda($data['tarifa_maxima'] ?? 0),
            ':ocupacion_inicial' => $this->porcentaje($data['ocupacion_inicial'] ?? 0),
            ':ocupacion_minima' => $this->porcentaje($data['ocupacion_minima'] ?? 0),
            ':ocupacion_probable' => $this->porcentaje($data['ocupacion_probable'] ?? 0),
            ':ocupacion_maxima' => $this->porcentaje($data['ocupacion_maxima'] ?? 0),
            ':meses_estabilizacion' => max(0, (int)numero_seguro($data['meses_estabilizacion'] ?? 0)),
            ':otros_ingresos_mensuales' => $this->moneda($data['otros_ingresos_mensuales_probables'] ?? ($data['otros_ingresos_mensuales'] ?? 0)),
            ':otros_ingresos_mensuales_minimos' => $this->moneda($data['otros_ingresos_mensuales_minimos'] ?? ($data['otros_ingresos_mensuales'] ?? 0)),
            ':otros_ingresos_mensuales_probables' => $this->moneda($data['otros_ingresos_mensuales_probables'] ?? ($data['otros_ingresos_mensuales'] ?? 0)),
            ':otros_ingresos_mensuales_maximos' => $this->moneda($data['otros_ingresos_mensuales_maximos'] ?? ($data['otros_ingresos_mensuales'] ?? 0)),
            ':costo_variable_unitario_minimo' => $this->moneda($data['costo_variable_unitario_minimo'] ?? 0),
            ':costo_variable_unitario_probable' => $this->moneda($data['costo_variable_unitario_probable'] ?? 0),
            ':costo_variable_unitario_maximo' => $this->moneda($data['costo_variable_unitario_maximo'] ?? 0),
            ':costos_fijos_mensuales_minimos' => $this->moneda($data['costos_fijos_mensuales_minimos'] ?? 0),
            ':costos_fijos_mensuales_probables' => $this->moneda($data['costos_fijos_mensuales_probables'] ?? 0),
            ':costos_fijos_mensuales_maximos' => $this->moneda($data['costos_fijos_mensuales_maximos'] ?? 0),
            ':margen_minimo_operador' => $this->porcentaje($data['margen_minimo_operador'] ?? 0),
            ':utilidad_minima_mensual' => $this->moneda($data['utilidad_minima_mensual'] ?? 0),
            ':canon_maximo_declarado' => $this->moneda($data['canon_maximo_declarado'] ?? 0),
            ':alcance_tarifa' => $this->normalizarCodigo((string)($data['alcance_tarifa'] ?? 'servicios_basicos')) ?: 'servicios_basicos',
            ':fuente_informacion' => $this->cadenaONull($data['fuente_informacion'] ?? null),
            ':nivel_confianza' => $this->normalizarCodigo((string)($data['nivel_confianza'] ?? 'medio')) ?: 'medio',
            ':fecha_corte' => $this->fechaONull($data['fecha_corte'] ?? null),
            ':estado_validacion' => $this->normalizarCodigo((string)($data['estado_validacion'] ?? 'estimado')) ?: 'estimado',
            ':observaciones' => $this->cadenaONull($data['observaciones'] ?? null),
        ];
    }

    private function validar(array $payload): void
    {
        foreach ($payload as $campo => $valor) {
            if (in_array($campo, [':operacion_id', ':unidad_capacidad', ':alcance_tarifa', ':fuente_informacion', ':nivel_confianza', ':fecha_corte', ':estado_validacion', ':observaciones'], true)) {
                continue;
            }
            if ((float)$valor < 0) {
                throw new InvalidArgumentException('Los valores numericos y monetarios no pueden ser negativos.');
            }
        }

        if (!array_key_exists((string)$payload[':unidad_capacidad'], self::UNIDADES_CAPACIDAD)) {
            throw new InvalidArgumentException('La unidad de capacidad no es valida.');
        }
        if (!array_key_exists((string)$payload[':nivel_confianza'], self::NIVELES_CONFIANZA)) {
            throw new InvalidArgumentException('El nivel de confianza no es valido.');
        }
        if (!array_key_exists((string)$payload[':estado_validacion'], self::ESTADOS_VALIDACION)) {
            throw new InvalidArgumentException('El estado de validacion no es valido.');
        }
        if (!array_key_exists((string)$payload[':alcance_tarifa'], self::ALCANCES_TARIFA)) {
            throw new InvalidArgumentException('El alcance de la tarifa no es valido.');
        }
        if ((float)$payload[':capacidad_habilitada'] > (float)$payload[':capacidad_instalada']) {
            throw new InvalidArgumentException('La capacidad habilitada no puede superar la capacidad instalada.');
        }

        $this->validarOrden(':tarifa_minima', ':tarifa_probable', ':tarifa_maxima', $payload, 'Tarifa: el valor minimo no puede superar al probable, y el probable no puede superar al maximo.');
        $this->validarOrden(':ocupacion_minima', ':ocupacion_probable', ':ocupacion_maxima', $payload, 'Ocupacion: el valor minimo no puede superar al probable, y el probable no puede superar al maximo.');
        $this->validarOrden(':otros_ingresos_mensuales_minimos', ':otros_ingresos_mensuales_probables', ':otros_ingresos_mensuales_maximos', $payload, 'Otros ingresos: el valor minimo no puede superar al probable, y el probable no puede superar al maximo.');
        $this->validarOrden(':costo_variable_unitario_minimo', ':costo_variable_unitario_probable', ':costo_variable_unitario_maximo', $payload, 'Costo variable: el valor minimo no puede superar al probable, y el probable no puede superar al maximo.');
        $this->validarOrden(':costos_fijos_mensuales_minimos', ':costos_fijos_mensuales_probables', ':costos_fijos_mensuales_maximos', $payload, 'Costos fijos: el valor minimo no puede superar al probable, y el probable no puede superar al maximo.');
    }

    private function validarOrden(string $min, string $prob, string $max, array $payload, string $mensaje): void
    {
        if ((float)$payload[$min] > (float)$payload[$prob] || (float)$payload[$prob] > (float)$payload[$max]) {
            throw new InvalidArgumentException($mensaje);
        }
    }

    private function registrarHistorial(int $operacionId, ?int $modeloId, string $campo, ?string $anterior, ?string $nuevo, ?string $motivo, ?int $usuarioId): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO ' . self::TABLA_HISTORIAL . ' (operacion_id, modelo_operador_id, campo_modificado, valor_anterior, valor_nuevo, motivo, created_by)
            VALUES (:operacion_id, :modelo_operador_id, :campo_modificado, :valor_anterior, :valor_nuevo, :motivo, :created_by)');
        $stmt->execute([
            ':operacion_id' => $operacionId,
            ':modelo_operador_id' => $modeloId,
            ':campo_modificado' => $campo,
            ':valor_anterior' => $anterior,
            ':valor_nuevo' => $nuevo,
            ':motivo' => $motivo,
            ':created_by' => $usuarioId,
        ]);
    }

    private function asegurarEstructura(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            operacion_id INT UNSIGNED NOT NULL,
            unidad_capacidad VARCHAR(40) NOT NULL DEFAULT 'residentes',
            capacidad_instalada DECIMAL(18,2) NOT NULL DEFAULT 0,
            capacidad_habilitada DECIMAL(18,2) NOT NULL DEFAULT 0,
            tarifa_minima DECIMAL(18,2) NOT NULL DEFAULT 0,
            tarifa_probable DECIMAL(18,2) NOT NULL DEFAULT 0,
            tarifa_maxima DECIMAL(18,2) NOT NULL DEFAULT 0,
            ocupacion_inicial DECIMAL(8,4) NOT NULL DEFAULT 0,
            ocupacion_minima DECIMAL(8,4) NOT NULL DEFAULT 0,
            ocupacion_probable DECIMAL(8,4) NOT NULL DEFAULT 0,
            ocupacion_maxima DECIMAL(8,4) NOT NULL DEFAULT 0,
            meses_estabilizacion INT NOT NULL DEFAULT 0,
            otros_ingresos_mensuales_minimos DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros_ingresos_mensuales_probables DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros_ingresos_mensuales_maximos DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros_ingresos_mensuales DECIMAL(18,2) NOT NULL DEFAULT 0,
            costo_variable_unitario_minimo DECIMAL(18,2) NOT NULL DEFAULT 0,
            costo_variable_unitario_probable DECIMAL(18,2) NOT NULL DEFAULT 0,
            costo_variable_unitario_maximo DECIMAL(18,2) NOT NULL DEFAULT 0,
            costos_fijos_mensuales_minimos DECIMAL(18,2) NOT NULL DEFAULT 0,
            costos_fijos_mensuales_probables DECIMAL(18,2) NOT NULL DEFAULT 0,
            costos_fijos_mensuales_maximos DECIMAL(18,2) NOT NULL DEFAULT 0,
            margen_minimo_operador DECIMAL(8,4) NOT NULL DEFAULT 0,
            utilidad_minima_mensual DECIMAL(18,2) NOT NULL DEFAULT 0,
            canon_maximo_declarado DECIMAL(18,2) NOT NULL DEFAULT 0,
            alcance_tarifa VARCHAR(60) NOT NULL DEFAULT 'servicios_basicos',
            fuente_informacion VARCHAR(180) NULL,
            nivel_confianza VARCHAR(20) NOT NULL DEFAULT 'medio',
            fecha_corte DATE NULL,
            estado_validacion VARCHAR(40) NOT NULL DEFAULT 'estimado',
            observaciones TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by INT NULL,
            updated_by INT NULL,
            UNIQUE KEY uq_operaciones_modelo_operador_operacion (operacion_id),
            KEY idx_operaciones_modelo_operador_validacion (estado_validacion),
            CONSTRAINT fk_operaciones_modelo_operador_operacion FOREIGN KEY (operacion_id) REFERENCES operaciones_estructuradas(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA_HISTORIAL . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            operacion_id INT UNSIGNED NOT NULL,
            modelo_operador_id INT UNSIGNED NULL,
            campo_modificado VARCHAR(120) NOT NULL,
            valor_anterior TEXT NULL,
            valor_nuevo TEXT NULL,
            motivo TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by INT NULL,
            KEY idx_modelo_operador_historial_operacion (operacion_id),
            KEY idx_modelo_operador_historial_modelo (modelo_operador_id),
            CONSTRAINT fk_modelo_operador_historial_operacion FOREIGN KEY (operacion_id) REFERENCES operaciones_estructuradas(id) ON DELETE RESTRICT,
            CONSTRAINT fk_modelo_operador_historial_modelo FOREIGN KEY (modelo_operador_id) REFERENCES " . self::TABLA . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->agregarColumnaSiFalta('otros_ingresos_mensuales_minimos', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER meses_estabilizacion');
        $this->agregarColumnaSiFalta('otros_ingresos_mensuales_probables', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER otros_ingresos_mensuales_minimos');
        $this->agregarColumnaSiFalta('otros_ingresos_mensuales_maximos', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER otros_ingresos_mensuales_probables');
        $this->agregarColumnaSiFalta('alcance_tarifa', "VARCHAR(60) NOT NULL DEFAULT 'servicios_basicos' AFTER canon_maximo_declarado");
        $this->pdo->exec('UPDATE ' . self::TABLA . ' SET otros_ingresos_mensuales_minimos = otros_ingresos_mensuales, otros_ingresos_mensuales_probables = otros_ingresos_mensuales, otros_ingresos_mensuales_maximos = otros_ingresos_mensuales WHERE otros_ingresos_mensuales > 0 AND otros_ingresos_mensuales_minimos = 0 AND otros_ingresos_mensuales_probables = 0 AND otros_ingresos_mensuales_maximos = 0');
    }

    private function agregarColumnaSiFalta(string $columna, string $definicion): void
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND COLUMN_NAME = :columna LIMIT 1');
        $stmt->execute([':tabla' => self::TABLA, ':columna' => $columna]);
        if ($stmt->fetchColumn() === false) {
            $this->pdo->exec('ALTER TABLE ' . self::TABLA . ' ADD COLUMN ' . $columna . ' ' . $definicion);
        }
    }

    private function camposPersistidos(): array
    {
        return [
            'operacion_id', 'unidad_capacidad', 'capacidad_instalada', 'capacidad_habilitada',
            'tarifa_minima', 'tarifa_probable', 'tarifa_maxima', 'ocupacion_inicial', 'ocupacion_minima',
            'ocupacion_probable', 'ocupacion_maxima', 'meses_estabilizacion', 'otros_ingresos_mensuales',
            'otros_ingresos_mensuales_minimos', 'otros_ingresos_mensuales_probables', 'otros_ingresos_mensuales_maximos',
            'costo_variable_unitario_minimo', 'costo_variable_unitario_probable', 'costo_variable_unitario_maximo',
            'costos_fijos_mensuales_minimos', 'costos_fijos_mensuales_probables', 'costos_fijos_mensuales_maximos',
            'margen_minimo_operador', 'utilidad_minima_mensual', 'canon_maximo_declarado', 'alcance_tarifa',
            'fuente_informacion', 'nivel_confianza', 'fecha_corte', 'estado_validacion', 'observaciones',
        ];
    }

    private function operacionExiste(int $operacionId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM operaciones_estructuradas WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $operacionId]);
        return $stmt->fetchColumn() !== false;
    }

    private function moneda(mixed $valor): float
    {
        return round((float)numero_seguro($valor ?? 0), 2);
    }

    private function numero(mixed $valor): float
    {
        return round((float)numero_seguro($valor ?? 0), 2);
    }

    private function porcentaje(mixed $valor): float
    {
        return min(100, max(0, round((float)numero_seguro($valor ?? 0), 4)));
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

    private function fechaONull(mixed $valor): ?string
    {
        $texto = trim((string)($valor ?? ''));
        if ($texto === '') {
            return null;
        }
        $timestamp = strtotime($texto);
        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }

    private function formatoMoneda(float $valor): string
    {
        return '$ ' . number_format($valor, 0, ',', '.');
    }
}
