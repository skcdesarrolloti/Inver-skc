<?php
declare(strict_types=1);

class OperacionFinanciacion
{
    private const TABLA = 'operaciones_financiacion';
    private const TABLA_HISTORIAL = 'operaciones_financiacion_historial';

    private const ESTADOS_VALIDACION = [
        'estimado' => 'Estimado',
        'declarado' => 'Declarado por la parte',
        'soportado' => 'Con soporte',
        'validado' => 'Validado',
        'aprobado' => 'Aprobado',
    ];

    private const CAMPOS_HISTORIAL = [
        'costo_proyecto_referencia',
        'costos_ejecutados',
        'costo_pendiente_ejecutar',
        'total_fuentes_confirmadas',
        'brecha_financiacion',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->asegurarEstructura();
    }

    public static function estadosValidacion(): array
    {
        return self::ESTADOS_VALIDACION;
    }

    public function obtenerPorOperacion(int $operacionId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . self::TABLA . ' WHERE operacion_id = :operacion_id LIMIT 1');
        $stmt->execute([':operacion_id' => $operacionId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fila === false ? null : $fila;
    }

    public function inicialDesdeProyecto(array $operacion, array $proyecto = []): array
    {
        $costoTotal = (float)($proyecto['costo_total_proyecto'] ?? 0);
        $valorLote = (float)($proyecto['valor_terreno'] ?? 0);

        return [
            'operacion_id' => (int)($operacion['id'] ?? 0),
            'costo_proyecto_referencia' => $costoTotal,
            'costos_ejecutados' => 0,
            'costos_ya_ejecutados' => 0,
            'costo_pendiente_ejecutar' => $costoTotal,
            'valor_lote_referencia' => $valorLote,
            'aporte_propietario_efectivo' => 0,
            'otros_aportes_monetarios_propietario' => 0,
            'otros_aportes_no_monetarios' => 0,
            'credito_externo_estimado' => 0,
            'otras_fuentes_monetarias' => 0,
            'otras_fuentes' => 0,
            'capital_disponible_operador' => 0,
            'aporte_operador_ofrecido' => 0,
            'aporte_operador_aprobado' => 0,
            'total_fuentes_confirmadas' => 0,
            'brecha_financiacion' => $costoTotal,
            'fecha_corte' => date('Y-m-d'),
            'fuente_informacion' => $costoTotal > 0 ? 'Ficha base' : 'Preliminar',
            'estado_validacion' => 'estimado',
            'justificacion_excepciones' => null,
            'observaciones' => null,
        ];
    }

    public function resumenProyecto(array $proyecto): array
    {
        $costoDirecto = (float)($proyecto['costo_directo_total'] ?? 0);
        $costoIndirecto = (float)($proyecto['costo_indirecto_total'] ?? 0);
        $costoFinanciero = (float)($proyecto['costo_financiero_total'] ?? 0);
        $otrosCostos = (float)($proyecto['otros_costos_total'] ?? 0);
        $sumaComponentes = $costoDirecto + $costoIndirecto + $costoFinanciero + $otrosCostos;
        $costoTotal = (float)($proyecto['costo_total_proyecto'] ?? 0);
        $origenCostoTotal = 'Campo costo_total_proyecto de la ficha base';
        if ($costoTotal <= 0) {
            $costoTotal = $sumaComponentes;
            $origenCostoTotal = 'Suma de costos directos, indirectos, financieros y otros';
        }

        return [
            'id' => (int)($proyecto['id'] ?? 0),
            'nombre' => (string)($proyecto['nombre'] ?? ''),
            'tipo_proyecto' => (string)($proyecto['tipo_proyecto'] ?? ''),
            'estado' => (string)($proyecto['estado'] ?? ''),
            'costo_total_registrado' => $costoTotal,
            'costo_total_origen' => $origenCostoTotal,
            'costos_componentes_total' => $sumaComponentes,
            'presupuesto_incompleto' => $costoTotal > 0 && abs($costoTotal - $sumaComponentes) > 0.01,
            'costos_directos' => $costoDirecto,
            'costos_indirectos' => $costoIndirecto,
            'costos_financieros' => $costoFinanciero,
            'otros_costos' => $otrosCostos,
            'valor_lote' => (float)($proyecto['valor_terreno'] ?? 0),
            'updated_at' => $proyecto['updated_at'] ?? ($proyecto['created_at'] ?? null),
            'tiene_presupuesto' => $costoTotal > 0 || ($costoDirecto + $costoIndirecto + $costoFinanciero + $otrosCostos) > 0,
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
            foreach (self::CAMPOS_HISTORIAL as $campo) {
                $this->registrarHistorial($operacionId, $id, $campo, null, (string)$payload[':' . $campo], 'Creacion de financiacion', $usuarioId);
            }
            return $id;
        }

        $id = (int)$actual['id'];
        $this->actualizar($id, $payload, $usuarioId);
        $motivo = $this->cadenaONull($data['motivo_historial'] ?? null) ?? $this->cadenaONull($data['observaciones'] ?? null) ?? 'Actualizacion de financiacion';
        foreach (self::CAMPOS_HISTORIAL as $campo) {
            $anterior = (string)($actual[$campo] ?? '');
            $nuevo = (string)$payload[':' . $campo];
            if ((float)$anterior !== (float)$nuevo) {
                $this->registrarHistorial($operacionId, $id, $campo, $anterior, $nuevo, $motivo, $usuarioId);
            }
        }
        return $id;
    }

    public function actualizarDesdeProyecto(int $operacionId, array $proyecto, ?int $usuarioId = null): int
    {
        $actual = $this->obtenerPorOperacion($operacionId) ?? [];
        $resumen = $this->resumenProyecto($proyecto);
        $data = $actual + [];
        $data['costo_proyecto_referencia'] = $resumen['costo_total_registrado'];
        $data['valor_lote_referencia'] = $resumen['valor_lote'];
        $data['costos_ejecutados'] = $actual['costos_ejecutados'] ?? ($actual['costos_ya_ejecutados'] ?? 0);
        $data['costos_ya_ejecutados'] = $data['costos_ejecutados'];
        $data['costo_pendiente_ejecutar'] = max(0, (float)$data['costo_proyecto_referencia'] - (float)$data['costos_ejecutados']);
        $data['fecha_corte'] = date('Y-m-d');
        $data['fuente_informacion'] = 'Ficha base';
        $data['estado_validacion'] = $actual['estado_validacion'] ?? 'estimado';
        $data['motivo_historial'] = 'Actualizacion desde ficha base';
        return $this->guardar($operacionId, $data, $usuarioId);
    }

    public function historial(int $operacionId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . self::TABLA_HISTORIAL . ' WHERE operacion_id = :operacion_id ORDER BY created_at DESC, id DESC LIMIT 80');
        $stmt->execute([':operacion_id' => $operacionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function totalFuentesConfirmadas(array $financiacion): float
    {
        return (float)($financiacion['aporte_propietario_efectivo'] ?? 0)
            + (float)($financiacion['otros_aportes_monetarios_propietario'] ?? 0)
            + (float)($financiacion['credito_externo_estimado'] ?? 0)
            + (float)($financiacion['otras_fuentes_monetarias'] ?? ($financiacion['otras_fuentes'] ?? 0))
            + (float)($financiacion['aporte_operador_aprobado'] ?? 0);
    }

    private function insertar(array $payload, ?int $usuarioId): int
    {
        $sql = 'INSERT INTO ' . self::TABLA . ' (
            operacion_id, costo_proyecto_referencia, costos_ejecutados, costos_ya_ejecutados, costo_pendiente_ejecutar,
            valor_lote_referencia, aporte_propietario_efectivo, otros_aportes_monetarios_propietario, otros_aportes_no_monetarios,
            credito_externo_estimado, otras_fuentes_monetarias, otras_fuentes, capital_disponible_operador,
            aporte_operador_ofrecido, aporte_operador_aprobado, total_fuentes_confirmadas, brecha_financiacion,
            fecha_corte, fuente_informacion, estado_validacion, justificacion_excepciones,
            observaciones, created_by, updated_by
        ) VALUES (
            :operacion_id, :costo_proyecto_referencia, :costos_ejecutados, :costos_ya_ejecutados, :costo_pendiente_ejecutar,
            :valor_lote_referencia, :aporte_propietario_efectivo, :otros_aportes_monetarios_propietario, :otros_aportes_no_monetarios,
            :credito_externo_estimado, :otras_fuentes_monetarias, :otras_fuentes, :capital_disponible_operador,
            :aporte_operador_ofrecido, :aporte_operador_aprobado, :total_fuentes_confirmadas, :brecha_financiacion,
            :fecha_corte, :fuente_informacion, :estado_validacion, :justificacion_excepciones,
            :observaciones, :created_by, :updated_by
        )';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [':created_by' => $usuarioId, ':updated_by' => $usuarioId]);
        return (int)$this->pdo->lastInsertId();
    }

    private function actualizar(int $id, array $payload, ?int $usuarioId): void
    {
        $sql = 'UPDATE ' . self::TABLA . ' SET
            costo_proyecto_referencia = :costo_proyecto_referencia,
            costos_ejecutados = :costos_ejecutados,
            costos_ya_ejecutados = :costos_ya_ejecutados,
            costo_pendiente_ejecutar = :costo_pendiente_ejecutar,
            valor_lote_referencia = :valor_lote_referencia,
            aporte_propietario_efectivo = :aporte_propietario_efectivo,
            otros_aportes_monetarios_propietario = :otros_aportes_monetarios_propietario,
            otros_aportes_no_monetarios = :otros_aportes_no_monetarios,
            credito_externo_estimado = :credito_externo_estimado,
            otras_fuentes_monetarias = :otras_fuentes_monetarias,
            otras_fuentes = :otras_fuentes,
            capital_disponible_operador = :capital_disponible_operador,
            aporte_operador_ofrecido = :aporte_operador_ofrecido,
            aporte_operador_aprobado = :aporte_operador_aprobado,
            total_fuentes_confirmadas = :total_fuentes_confirmadas,
            brecha_financiacion = :brecha_financiacion,
            fecha_corte = :fecha_corte,
            fuente_informacion = :fuente_informacion,
            estado_validacion = :estado_validacion,
            justificacion_excepciones = :justificacion_excepciones,
            observaciones = :observaciones,
            updated_by = :updated_by
            WHERE id = :id AND operacion_id = :operacion_id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($payload + [':updated_by' => $usuarioId, ':id' => $id]);
    }

    private function normalizar(int $operacionId, array $data): array
    {
        $costoTotal = $this->moneda($data['costo_proyecto_referencia'] ?? 0);
        $costosEjecutados = $this->moneda($data['costos_ejecutados'] ?? ($data['costos_ya_ejecutados'] ?? 0));
        $pendienteCalculado = max(0, $costoTotal - $costosEjecutados);
        $pendiente = array_key_exists('costo_pendiente_ejecutar', $data) && trim((string)$data['costo_pendiente_ejecutar']) !== ''
            ? $this->moneda($data['costo_pendiente_ejecutar'])
            : $pendienteCalculado;

        $aportePropietario = $this->moneda($data['aporte_propietario_efectivo'] ?? 0);
        $otrosAportesMonetariosPropietario = $this->moneda($data['otros_aportes_monetarios_propietario'] ?? 0);
        $credito = $this->moneda($data['credito_externo_estimado'] ?? 0);
        $otras = $this->moneda($data['otras_fuentes_monetarias'] ?? ($data['otras_fuentes'] ?? 0));
        $aprobado = $this->moneda($data['aporte_operador_aprobado'] ?? 0);
        $totalFuentes = $aportePropietario + $otrosAportesMonetariosPropietario + $credito + $otras + $aprobado;
        $brecha = $pendiente - $totalFuentes;

        return [
            ':operacion_id' => $operacionId,
            ':costo_proyecto_referencia' => $costoTotal,
            ':costos_ejecutados' => $costosEjecutados,
            ':costos_ya_ejecutados' => $costosEjecutados,
            ':costo_pendiente_ejecutar' => $pendiente,
            ':valor_lote_referencia' => $this->moneda($data['valor_lote_referencia'] ?? 0),
            ':aporte_propietario_efectivo' => $aportePropietario,
            ':otros_aportes_monetarios_propietario' => $otrosAportesMonetariosPropietario,
            ':otros_aportes_no_monetarios' => $this->moneda($data['otros_aportes_no_monetarios'] ?? 0),
            ':credito_externo_estimado' => $credito,
            ':otras_fuentes_monetarias' => $otras,
            ':otras_fuentes' => $otras,
            ':capital_disponible_operador' => $this->moneda($data['capital_disponible_operador'] ?? 0),
            ':aporte_operador_ofrecido' => $this->moneda($data['aporte_operador_ofrecido'] ?? 0),
            ':aporte_operador_aprobado' => $aprobado,
            ':total_fuentes_confirmadas' => $totalFuentes,
            ':brecha_financiacion' => $brecha,
            ':fecha_corte' => $this->fechaONull($data['fecha_corte'] ?? null),
            ':fuente_informacion' => $this->cadenaONull($data['fuente_informacion'] ?? null),
            ':estado_validacion' => $this->normalizarCodigo((string)($data['estado_validacion'] ?? 'estimado')) ?: 'estimado',
            ':justificacion_excepciones' => $this->cadenaONull($data['justificacion_excepciones'] ?? null),
            ':observaciones' => $this->cadenaONull($data['observaciones'] ?? null),
        ];
    }

    private function validar(array $payload): void
    {
        foreach ($payload as $campo => $valor) {
            if (in_array($campo, [':operacion_id', ':fecha_corte', ':fuente_informacion', ':estado_validacion', ':justificacion_excepciones', ':observaciones', ':brecha_financiacion'], true)) {
                continue;
            }
            if ((float)$valor < 0) {
                throw new InvalidArgumentException('Los valores monetarios no pueden ser negativos.');
            }
        }

        if (!array_key_exists((string)$payload[':estado_validacion'], self::ESTADOS_VALIDACION)) {
            throw new InvalidArgumentException('El estado de validacion no es valido.');
        }

        $justificacion = trim((string)($payload[':justificacion_excepciones'] ?? ''));
        $pendienteCalculado = max(0, (float)$payload[':costo_proyecto_referencia'] - (float)$payload[':costos_ejecutados']);
        if (abs((float)$payload[':costo_pendiente_ejecutar'] - $pendienteCalculado) > 0.01 && $justificacion === '') {
            throw new InvalidArgumentException('Debe justificar el ajuste manual del costo pendiente de ejecutar.');
        }
        if ((float)$payload[':aporte_operador_aprobado'] > (float)$payload[':aporte_operador_ofrecido'] && $justificacion === '') {
            throw new InvalidArgumentException('El aporte aprobado del operador no puede superar el aporte ofrecido salvo justificacion.');
        }
        if ((float)$payload[':aporte_operador_ofrecido'] > (float)$payload[':capital_disponible_operador'] && $justificacion === '') {
            throw new InvalidArgumentException('El aporte ofrecido no puede superar el capital disponible declarado salvo justificacion.');
        }
    }

    private function registrarHistorial(int $operacionId, ?int $financiacionId, string $campo, ?string $anterior, ?string $nuevo, ?string $motivo, ?int $usuarioId): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO ' . self::TABLA_HISTORIAL . ' (operacion_id, financiacion_id, campo_modificado, valor_anterior, valor_nuevo, motivo, created_by)
            VALUES (:operacion_id, :financiacion_id, :campo_modificado, :valor_anterior, :valor_nuevo, :motivo, :created_by)');
        $stmt->execute([
            ':operacion_id' => $operacionId,
            ':financiacion_id' => $financiacionId,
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
            costo_proyecto_referencia DECIMAL(18,2) NOT NULL DEFAULT 0,
            costos_ejecutados DECIMAL(18,2) NOT NULL DEFAULT 0,
            costos_ya_ejecutados DECIMAL(18,2) NOT NULL DEFAULT 0,
            costo_pendiente_ejecutar DECIMAL(18,2) NOT NULL DEFAULT 0,
            valor_lote_referencia DECIMAL(18,2) NOT NULL DEFAULT 0,
            aporte_propietario_efectivo DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros_aportes_monetarios_propietario DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros_aportes_no_monetarios DECIMAL(18,2) NOT NULL DEFAULT 0,
            credito_externo_estimado DECIMAL(18,2) NOT NULL DEFAULT 0,
            otras_fuentes_monetarias DECIMAL(18,2) NOT NULL DEFAULT 0,
            otras_fuentes DECIMAL(18,2) NOT NULL DEFAULT 0,
            capital_disponible_operador DECIMAL(18,2) NOT NULL DEFAULT 0,
            aporte_operador_ofrecido DECIMAL(18,2) NOT NULL DEFAULT 0,
            aporte_operador_aprobado DECIMAL(18,2) NOT NULL DEFAULT 0,
            total_fuentes_confirmadas DECIMAL(18,2) NOT NULL DEFAULT 0,
            brecha_financiacion DECIMAL(18,2) NOT NULL DEFAULT 0,
            fecha_corte DATE NULL,
            fuente_informacion VARCHAR(180) NULL,
            estado_validacion VARCHAR(40) NOT NULL DEFAULT 'estimado',
            justificacion_excepciones TEXT NULL,
            observaciones TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by INT NULL,
            updated_by INT NULL,
            UNIQUE KEY uq_operaciones_financiacion_operacion (operacion_id),
            KEY idx_operaciones_financiacion_estado (estado_validacion),
            CONSTRAINT fk_operaciones_financiacion_operacion FOREIGN KEY (operacion_id) REFERENCES operaciones_estructuradas(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS " . self::TABLA_HISTORIAL . " (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            operacion_id INT UNSIGNED NOT NULL,
            financiacion_id INT UNSIGNED NULL,
            campo_modificado VARCHAR(120) NOT NULL,
            valor_anterior TEXT NULL,
            valor_nuevo TEXT NULL,
            motivo TEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_by INT NULL,
            KEY idx_financiacion_historial_operacion (operacion_id),
            KEY idx_financiacion_historial_financiacion (financiacion_id),
            CONSTRAINT fk_financiacion_historial_operacion FOREIGN KEY (operacion_id) REFERENCES operaciones_estructuradas(id) ON DELETE RESTRICT,
            CONSTRAINT fk_financiacion_historial_financiacion FOREIGN KEY (financiacion_id) REFERENCES " . self::TABLA . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->agregarColumnaSiFalta('costos_ejecutados', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER costo_proyecto_referencia');
        $this->agregarColumnaSiFalta('otros_aportes_monetarios_propietario', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER aporte_propietario_efectivo');
        $this->agregarColumnaSiFalta('otras_fuentes_monetarias', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER credito_externo_estimado');
        $this->agregarColumnaSiFalta('total_fuentes_confirmadas', 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER aporte_operador_aprobado');
        $this->pdo->exec('UPDATE ' . self::TABLA . ' SET costos_ejecutados = costos_ya_ejecutados WHERE costos_ejecutados = 0 AND costos_ya_ejecutados > 0');
        $this->pdo->exec('UPDATE ' . self::TABLA . ' SET otras_fuentes_monetarias = otras_fuentes WHERE otras_fuentes_monetarias = 0 AND otras_fuentes > 0');
        $this->pdo->exec('UPDATE ' . self::TABLA . ' SET total_fuentes_confirmadas = aporte_propietario_efectivo + otros_aportes_monetarios_propietario + credito_externo_estimado + otras_fuentes_monetarias + aporte_operador_aprobado');
        $this->pdo->exec('UPDATE ' . self::TABLA . ' SET brecha_financiacion = costo_pendiente_ejecutar - total_fuentes_confirmadas');
    }

    private function agregarColumnaSiFalta(string $columna, string $definicion): void
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabla AND COLUMN_NAME = :columna LIMIT 1');
        $stmt->execute([':tabla' => self::TABLA, ':columna' => $columna]);
        if ($stmt->fetchColumn() === false) {
            $this->pdo->exec('ALTER TABLE ' . self::TABLA . ' ADD COLUMN ' . $columna . ' ' . $definicion);
        }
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
}
