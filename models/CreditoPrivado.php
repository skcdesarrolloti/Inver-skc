<?php
declare(strict_types=1);

class CreditoPrivado extends BaseModel
{
    private ?string $nombreBaseDatos = null;
    private array $cacheTablas = [];
    private array $cacheColumnas = [];
    private bool $tablasCupoVerificadas = false;

    public function iniciarTransaccion(): void
    {
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
        }
    }

    public function confirmarTransaccion(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }

    public function revertirTransaccion(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    public function crearCliente(array $data): int
    {
        $sql = 'INSERT INTO clientes_credito (
                    nombre_completo, identificacion, telefono, correo, direccion, tipo_cliente
                ) VALUES (
                    :nombre_completo, :identificacion, :telefono, :correo, :direccion, :tipo_cliente
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'nombre_completo' => $data['nombre_completo'],
            'identificacion' => $data['identificacion'],
            'telefono' => $data['telefono'],
            'correo' => $data['correo'],
            'direccion' => $data['direccion'],
            'tipo_cliente' => $data['tipo_cliente'],
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function guardarRelacionInmobiliaria(array $data): void
    {
        $sql = 'INSERT INTO relacion_inmobiliaria (
                    cliente_id, tipo_cliente, inmueble_id, contrato_id, codigo_cliente_inmobiliaria, observaciones
                ) VALUES (
                    :cliente_id, :tipo_cliente, :inmueble_id, :contrato_id, :codigo_cliente_inmobiliaria, :observaciones
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cliente_id' => $data['cliente_id'],
            'tipo_cliente' => $data['tipo_cliente'],
            'inmueble_id' => $data['inmueble_id'] ?? null,
            'contrato_id' => $data['contrato_id'] ?? null,
            'codigo_cliente_inmobiliaria' => $data['codigo_cliente_inmobiliaria'] ?? null,
            'observaciones' => $data['observaciones'] ?? null,
        ]);
    }

    public function obtenerClientes(): array
    {
        $sql = 'SELECT c.*, r.inmueble_id, r.contrato_id, r.codigo_cliente_inmobiliaria
                FROM clientes_credito c
                LEFT JOIN relacion_inmobiliaria r ON r.cliente_id = c.id
                ORDER BY c.created_at DESC, c.id DESC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerClientePorId(int $id): ?array
    {
        $sql = 'SELECT c.*, r.inmueble_id, r.contrato_id, r.codigo_cliente_inmobiliaria, r.observaciones AS relacion_observaciones
                FROM clientes_credito c
                LEFT JOIN relacion_inmobiliaria r ON r.cliente_id = c.id
                WHERE c.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function crearCodeudorCliente(array $data): int
    {
        if (!$this->existeTabla('clientes_codeudores')) {
            throw new RuntimeException('No existe la tabla de codeudores. Ejecuta la migracion de clientes codeudores.');
        }

        $clienteId = (int)($data['cliente_id'] ?? 0);
        $nombre = trim((string)($data['nombre_completo'] ?? ''));
        $identificacion = trim((string)($data['identificacion'] ?? ''));

        if ($clienteId <= 0 || $nombre === '' || $identificacion === '') {
            throw new InvalidArgumentException('Cliente, nombre e identificacion del codeudor son obligatorios.');
        }

        $sqlDup = 'SELECT id
                   FROM clientes_codeudores
                   WHERE cliente_id = :cliente_id
                     AND identificacion = :identificacion
                     AND activo = 1
                   LIMIT 1';
        $stmtDup = $this->db->prepare($sqlDup);
        $stmtDup->execute([
            'cliente_id' => $clienteId,
            'identificacion' => $identificacion,
        ]);
        if ($stmtDup->fetch()) {
            throw new RuntimeException('Ya existe un codeudor activo con esa identificacion para el cliente.');
        }

        $sql = 'INSERT INTO clientes_codeudores (
                    cliente_id, nombre_completo, identificacion, telefono, correo, parentesco, observaciones, activo
                ) VALUES (
                    :cliente_id, :nombre_completo, :identificacion, :telefono, :correo, :parentesco, :observaciones, 1
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cliente_id' => $clienteId,
            'nombre_completo' => $nombre,
            'identificacion' => $identificacion,
            'telefono' => trim((string)($data['telefono'] ?? '')) !== '' ? trim((string)$data['telefono']) : null,
            'correo' => trim((string)($data['correo'] ?? '')) !== '' ? trim((string)$data['correo']) : null,
            'parentesco' => trim((string)($data['parentesco'] ?? '')) !== '' ? trim((string)$data['parentesco']) : null,
            'observaciones' => trim((string)($data['observaciones'] ?? '')) !== '' ? trim((string)$data['observaciones']) : null,
        ]);

        return (int)$this->db->lastInsertId();
    }
    public function obtenerCodeudoresPorCliente(int $clienteId): array
    {
        if ($clienteId <= 0 || !$this->existeTabla('clientes_codeudores')) {
            return [];
        }

        $sql = 'SELECT id, cliente_id, nombre_completo, identificacion, telefono, correo, parentesco, observaciones, activo, created_at
                FROM clientes_codeudores
                WHERE cliente_id = :cliente_id
                  AND activo = 1
                ORDER BY created_at DESC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['cliente_id' => $clienteId]);
        return $stmt->fetchAll();
    }

    public function obtenerCodeudoresAgrupadosPorCliente(): array
    {
        if (!$this->existeTabla('clientes_codeudores')) {
            return [];
        }

        $sql = 'SELECT id, cliente_id, nombre_completo, identificacion, telefono, correo, parentesco, observaciones
                FROM clientes_codeudores
                WHERE activo = 1
                ORDER BY cliente_id ASC, nombre_completo ASC, id DESC';

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $idCliente = (int)($row['cliente_id'] ?? 0);
            if ($idCliente <= 0) {
                continue;
            }
            if (!isset($map[$idCliente])) {
                $map[$idCliente] = [];
            }
            $map[$idCliente][] = $row;
        }

        return $map;
    }

    public function obtenerCuposPropietarios(): array
    {
        $this->asegurarTablasCupo();
        if (!$this->existeTabla('cupos_credito_propietarios')) {
            return [];
        }

        $sql = 'SELECT *
                FROM cupos_credito_propietarios
                ORDER BY updated_at DESC, id DESC';
        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $clienteId = (int)($row['cliente_id'] ?? 0);
            if ($clienteId <= 0) {
                continue;
            }
            $map[$clienteId] = $row;
        }
        return $map;
    }

    public function obtenerCupoPropietario(int $clienteId): ?array
    {
        if ($clienteId <= 0) {
            return null;
        }

        $this->asegurarTablasCupo();
        if (!$this->existeTabla('cupos_credito_propietarios')) {
            return null;
        }

        $sql = 'SELECT *
                FROM cupos_credito_propietarios
                WHERE cliente_id = :cliente_id
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['cliente_id' => $clienteId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function guardarCupoPropietario(array $data): int
    {
        $this->asegurarTablasCupo();

        $clienteId = (int)($data['cliente_id'] ?? 0);
        if ($clienteId <= 0) {
            throw new InvalidArgumentException('Cliente invalido para asignar cupo.');
        }

        $cupoTotal = max(0.0, (float)($data['cupo_total'] ?? 0));
        $cupoDisponible = max(0.0, (float)($data['cupo_disponible'] ?? $cupoTotal));
        if ($cupoDisponible > $cupoTotal) {
            $cupoDisponible = $cupoTotal;
        }

        $estado = strtolower(trim((string)($data['estado'] ?? 'activo')));
        if (!in_array($estado, ['activo', 'suspendido', 'agotado'], true)) {
            $estado = 'activo';
        }

        $sql = 'INSERT INTO cupos_credito_propietarios (
                    cliente_id, cupo_total, cupo_disponible, porcentaje_canon_referencia,
                    vigencia_desde, vigencia_hasta, estado, observaciones, usuario_asigno_id
                ) VALUES (
                    :cliente_id, :cupo_total, :cupo_disponible, :porcentaje_canon_referencia,
                    :vigencia_desde, :vigencia_hasta, :estado, :observaciones, :usuario_asigno_id
                )
                ON DUPLICATE KEY UPDATE
                    cupo_total = VALUES(cupo_total),
                    cupo_disponible = VALUES(cupo_disponible),
                    porcentaje_canon_referencia = VALUES(porcentaje_canon_referencia),
                    vigencia_desde = VALUES(vigencia_desde),
                    vigencia_hasta = VALUES(vigencia_hasta),
                    estado = VALUES(estado),
                    observaciones = VALUES(observaciones),
                    usuario_asigno_id = VALUES(usuario_asigno_id),
                    updated_at = CURRENT_TIMESTAMP';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cliente_id' => $clienteId,
            'cupo_total' => $cupoTotal,
            'cupo_disponible' => $cupoDisponible,
            'porcentaje_canon_referencia' => max(0.0, min(100.0, (float)($data['porcentaje_canon_referencia'] ?? 0))),
            'vigencia_desde' => (string)($data['vigencia_desde'] ?? date('Y-m-d')),
            'vigencia_hasta' => (string)($data['vigencia_hasta'] ?? date('Y-m-d')),
            'estado' => $estado,
            'observaciones' => trim((string)($data['observaciones'] ?? '')) !== '' ? trim((string)$data['observaciones']) : null,
            'usuario_asigno_id' => (int)($data['usuario_asigno_id'] ?? 0) > 0 ? (int)$data['usuario_asigno_id'] : null,
        ]);

        $this->registrarMovimientoCupo([
            'cliente_id' => $clienteId,
            'tipo_movimiento' => 'asignacion',
            'valor' => $cupoDisponible,
            'saldo_resultante' => $cupoDisponible,
            'observacion' => 'Actualizacion de cupo propietario desde menu Clientes.',
            'usuario_id' => (int)($data['usuario_asigno_id'] ?? 0) > 0 ? (int)$data['usuario_asigno_id'] : null,
            'credito_id' => null,
        ]);

        $row = $this->obtenerCupoPropietario($clienteId);
        return (int)($row['id'] ?? 0);
    }

    public function consumirCupoPropietario(int $clienteId, float $valor, string $observacion = '', ?int $creditoId = null, ?int $usuarioId = null): void
    {
        $this->asegurarTablasCupo();
        if ($clienteId <= 0 || $valor <= 0) {
            throw new InvalidArgumentException('Datos invalidos para consumir cupo.');
        }

        $stmt = $this->db->prepare('SELECT * FROM cupos_credito_propietarios WHERE cliente_id = :cliente_id LIMIT 1 FOR UPDATE');
        $stmt->execute(['cliente_id' => $clienteId]);
        $cupo = $stmt->fetch();
        if (!$cupo) {
            throw new RuntimeException('El cliente no tiene cupo registrado.');
        }

        $estado = strtolower((string)($cupo['estado'] ?? ''));
        if ($estado !== 'activo') {
            throw new RuntimeException('El cupo del cliente no esta activo.');
        }

        $disponible = max(0.0, (float)($cupo['cupo_disponible'] ?? 0));
        if ($valor > ($disponible + 0.01)) {
            throw new RuntimeException('El valor adicional supera el cupo disponible del propietario.');
        }

        $nuevoDisponible = max(0.0, $disponible - $valor);
        $nuevoEstado = $nuevoDisponible <= 0.0 ? 'agotado' : 'activo';

        $sql = 'UPDATE cupos_credito_propietarios
                SET cupo_disponible = :cupo_disponible,
                    estado = :estado,
                    updated_at = CURRENT_TIMESTAMP
                WHERE cliente_id = :cliente_id';
        $upd = $this->db->prepare($sql);
        $upd->execute([
            'cupo_disponible' => $nuevoDisponible,
            'estado' => $nuevoEstado,
            'cliente_id' => $clienteId,
        ]);

        $this->registrarMovimientoCupo([
            'cliente_id' => $clienteId,
            'tipo_movimiento' => 'consumo_refinanciacion',
            'valor' => $valor,
            'saldo_resultante' => $nuevoDisponible,
            'observacion' => $observacion !== '' ? $observacion : 'Consumo de cupo en refinanciacion.',
            'usuario_id' => $usuarioId,
            'credito_id' => $creditoId,
        ]);
    }
    public function crearCredito(array $data): int
    {
        $columnas = [
            'cliente_id',
            'tipo_credito',
            'credito_padre_id',
            'estado',
            'destino_credito',
            'monto_solicitado',
            'monto_aprobado',
            'saldo_actual',
            'plazo_meses',
            'tasa_corriente_anual',
            'tasa_mora_anual',
            'periodicidad',
            'sistema_amortizacion',
            'garantia_texto',
            'observaciones',
            'fecha_solicitud',
            'fecha_aprobacion',
            'cuota_estimada',
            'total_intereses_estimado',
            'total_pagar_estimado',
            'flujo_esperado',
        ];

        $parametros = [
            'cliente_id' => $data['cliente_id'],
            'tipo_credito' => $data['tipo_credito'],
            'credito_padre_id' => $data['credito_padre_id'] ?? null,
            'estado' => $data['estado'],
            'destino_credito' => $data['destino_credito'],
            'monto_solicitado' => $data['monto_solicitado'],
            'monto_aprobado' => $data['monto_aprobado'],
            'saldo_actual' => $data['saldo_actual'],
            'plazo_meses' => $data['plazo_meses'],
            'tasa_corriente_anual' => $data['tasa_corriente_anual'],
            'tasa_mora_anual' => $data['tasa_mora_anual'],
            'periodicidad' => $data['periodicidad'],
            'sistema_amortizacion' => $data['sistema_amortizacion'],
            'garantia_texto' => $data['garantia_texto'],
            'observaciones' => $data['observaciones'],
            'fecha_solicitud' => $data['fecha_solicitud'],
            'fecha_aprobacion' => $data['fecha_aprobacion'] ?? null,
            'cuota_estimada' => $data['cuota_estimada'],
            'total_intereses_estimado' => $data['total_intereses_estimado'],
            'total_pagar_estimado' => $data['total_pagar_estimado'],
            'flujo_esperado' => $data['flujo_esperado'],
        ];

        $opcionales = [
            'linea_producto' => $data['linea_producto'] ?? null,
            'origen_operacion' => $data['origen_operacion'] ?? null,
            'riesgo_operacion' => $data['riesgo_operacion'] ?? null,
            'tasa_referencia_corriente' => $data['tasa_referencia_corriente'] ?? null,
            'tasa_referencia_mora' => $data['tasa_referencia_mora'] ?? null,
            'numero_resolucion_tasa' => $data['numero_resolucion_tasa'] ?? null,
            'fecha_actualizacion_tasa' => $data['fecha_actualizacion_tasa'] ?? null,
            'descuento_tasa_puntos' => $data['descuento_tasa_puntos'] ?? null,
            'usuario_autorizo_descuento_id' => $data['usuario_autorizo_descuento_id'] ?? null,
            'justificacion_descuento' => $data['justificacion_descuento'] ?? null,
            'modalidad_refinanciacion' => $data['modalidad_refinanciacion'] ?? null,
            'modo_monto_refinanciacion' => $data['modo_monto_refinanciacion'] ?? null,
            'abono_extraordinario' => $data['abono_extraordinario'] ?? null,
            'periodo_gracia_meses' => $data['periodo_gracia_meses'] ?? null,
            'requiere_codeudor_refinanciacion' => $data['requiere_codeudor_refinanciacion'] ?? null,
            'requiere_cupo_refinanciacion' => $data['requiere_cupo_refinanciacion'] ?? null,
            'descripcion_modalidad_refinanciacion' => $data['descripcion_modalidad_refinanciacion'] ?? null,
            'modalidad_compra_cartera' => $data['modalidad_compra_cartera'] ?? null,
            'entidad_origen_cartera' => $data['entidad_origen_cartera'] ?? null,
            'obligacion_origen_cartera' => $data['obligacion_origen_cartera'] ?? null,
            'saldo_certificado_cartera' => $data['saldo_certificado_cartera'] ?? null,
            'porcentaje_descuento_cartera' => $data['porcentaje_descuento_cartera'] ?? null,
            'valor_negociado_cartera' => $data['valor_negociado_cartera'] ?? null,
            'giro_cliente_cartera' => $data['giro_cliente_cartera'] ?? null,
            'margen_bruto_cartera' => $data['margen_bruto_cartera'] ?? null,
        ];

        foreach ($opcionales as $columna => $valor) {
            if ($this->existeColumna('creditos', $columna)) {
                $columnas[] = $columna;
                $parametros[$columna] = $valor;
            }
        }

        $marcadores = array_map(static fn(string $col): string => ':' . $col, $columnas);

        $sql = 'INSERT INTO creditos (' . implode(', ', $columnas) . ') VALUES (' . implode(', ', $marcadores) . ')';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);

        return (int)$this->db->lastInsertId();
    }

    public function obtenerReferenciaTasaVigente(): array
    {
        $predeterminado = [
            'id' => 0,
            'tasa_corriente' => 24.00,
            'tasa_mora' => 36.00,
            'numero_resolucion' => 'Pendiente por parametrizar',
            'fecha_resolucion' => date('Y-m-d'),
            'fecha_actualizacion' => date('Y-m-d'),
            'entidad_fuente' => 'Banco de la Republica (referencia) / SFC (resolucion vigente)',
            'observaciones' => 'Registra la tasa EA consumo y ordinario vigente y su tasa moratoria para cumplimiento normativo.',
        ];

        if (!$this->existeTabla('tasas_referencia_credito_fnb')) {
            return $predeterminado;
        }

        $sql = "SELECT *
                FROM tasas_referencia_credito_fnb
                WHERE estado = 'vigente'
                ORDER BY id DESC
                LIMIT 1";
        $stmt = $this->db->query($sql);
        $row = $stmt->fetch();

        if (!$row) {
            $stmt = $this->db->query('SELECT * FROM tasas_referencia_credito_fnb ORDER BY id DESC LIMIT 1');
            $row = $stmt->fetch();
        }

        if (!$row) {
            return $predeterminado;
        }

        return [
            'id' => (int)$row['id'],
            'tasa_corriente' => (float)$row['tasa_efectiva_anual_corriente'],
            'tasa_mora' => (float)$row['tasa_mora_anual'],
            'numero_resolucion' => (string)$row['numero_resolucion'],
            'fecha_resolucion' => (string)$row['fecha_resolucion'],
            'fecha_actualizacion' => (string)$row['fecha_actualizacion'],
            'entidad_fuente' => (string)($row['entidad_fuente'] ?? ''),
            'observaciones' => (string)($row['observaciones'] ?? ''),
        ];
    }

    public function guardarReferenciaTasa(array $data): int
    {
        if (!$this->existeTabla('tasas_referencia_credito_fnb')) {
            throw new RuntimeException('No existe la tabla de tasas de referencia. Ejecuta la migracion SQL FNB.');
        }

        $this->db->exec("UPDATE tasas_referencia_credito_fnb SET estado = 'historica' WHERE estado = 'vigente'");

        $sql = 'INSERT INTO tasas_referencia_credito_fnb (
                    tasa_efectiva_anual_corriente,
                    tasa_mora_anual,
                    numero_resolucion,
                    fecha_resolucion,
                    fecha_actualizacion,
                    entidad_fuente,
                    observaciones,
                    usuario_registro_id,
                    estado
                ) VALUES (
                    :tasa_efectiva_anual_corriente,
                    :tasa_mora_anual,
                    :numero_resolucion,
                    :fecha_resolucion,
                    :fecha_actualizacion,
                    :entidad_fuente,
                    :observaciones,
                    :usuario_registro_id,
                    :estado
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'tasa_efectiva_anual_corriente' => $data['tasa_corriente'],
            'tasa_mora_anual' => $data['tasa_mora'],
            'numero_resolucion' => $data['numero_resolucion'],
            'fecha_resolucion' => $data['fecha_resolucion'],
            'fecha_actualizacion' => $data['fecha_actualizacion'],
            'entidad_fuente' => $data['entidad_fuente'] ?? 'Banco de la Republica (referencia) / SFC (resolucion vigente)',
            'observaciones' => $data['observaciones'] ?? null,
            'usuario_registro_id' => $data['usuario_registro_id'] ?? null,
            'estado' => 'vigente',
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function obtenerHistorialTasas(int $limite = 8): array
    {
        if (!$this->existeTabla('tasas_referencia_credito_fnb')) {
            return [];
        }

        $limite = max(1, min($limite, 50));
        $sql = 'SELECT *
                FROM tasas_referencia_credito_fnb
                ORDER BY fecha_actualizacion DESC, id DESC
                LIMIT ' . $limite;

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function guardarGarantia(int $creditoId, string $descripcion, float $valor = 0): void
    {
        $sql = 'INSERT INTO garantias (credito_id, tipo_garantia, descripcion, valor_garantia, estado)
                VALUES (:credito_id, :tipo_garantia, :descripcion, :valor_garantia, :estado)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'credito_id' => $creditoId,
            'tipo_garantia' => 'general',
            'descripcion' => $descripcion,
            'valor_garantia' => $valor,
            'estado' => 'vigente',
        ]);
    }

    public function crearCuotas(int $creditoId, array $cuotas): void
    {
        $sql = 'INSERT INTO cuotas_credito (
                    credito_id, numero_cuota, fecha_vencimiento,
                    capital_programado, interes_programado, cuota_total_programada,
                    saldo_credito, saldo_cuota, estado
                ) VALUES (
                    :credito_id, :numero_cuota, :fecha_vencimiento,
                    :capital_programado, :interes_programado, :cuota_total_programada,
                    :saldo_credito, :saldo_cuota, :estado
                )';

        $stmt = $this->db->prepare($sql);

        foreach ($cuotas as $cuota) {
            $stmt->execute([
                'credito_id' => $creditoId,
                'numero_cuota' => $cuota['numero_cuota'],
                'fecha_vencimiento' => $cuota['fecha_vencimiento'],
                'capital_programado' => $cuota['capital'],
                'interes_programado' => $cuota['interes'],
                'cuota_total_programada' => $cuota['cuota_total'],
                'saldo_credito' => $cuota['saldo_credito'],
                'saldo_cuota' => $cuota['cuota_total'],
                'estado' => 'pendiente',
            ]);
        }
    }

    public function marcarCuotasRecalculadas(int $creditoId): void
    {
        $sql = "UPDATE cuotas_credito
                SET estado = 'recalculada'
                WHERE credito_id = :credito_id
                  AND estado IN ('pendiente', 'parcial', 'vencida')
                  AND saldo_cuota > 0";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
    }

    public function obtenerMaxNumeroCuota(int $creditoId): int
    {
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(numero_cuota), 0) AS maximo FROM cuotas_credito WHERE credito_id = :credito_id');
        $stmt->execute(['credito_id' => $creditoId]);
        $row = $stmt->fetch();

        return (int)($row['maximo'] ?? 0);
    }

    public function obtenerCuotasPorCredito(int $creditoId): array
    {
        $sql = 'SELECT * FROM cuotas_credito WHERE credito_id = :credito_id ORDER BY numero_cuota ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
        return $stmt->fetchAll();
    }

    public function obtenerCuotasActivas(int $creditoId): array
    {
        $sql = "SELECT *
                FROM cuotas_credito
                WHERE credito_id = :credito_id
                  AND estado IN ('pendiente', 'parcial', 'vencida')
                  AND saldo_cuota > 0
                ORDER BY numero_cuota ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
        return $stmt->fetchAll();
    }

    public function contarCuotasActivas(int $creditoId): int
    {
        $sql = "SELECT COUNT(*) AS total
                FROM cuotas_credito
                WHERE credito_id = :credito_id
                  AND estado IN ('pendiente', 'parcial', 'vencida', 'pagada')";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
        $row = $stmt->fetch();

        return (int)($row['total'] ?? 0);
    }

    public function obtenerCreditos(): array
    {
        $sql = 'SELECT cr.*, c.nombre_completo AS cliente_nombre, c.identificacion, c.tipo_cliente
                FROM creditos cr
                INNER JOIN clientes_credito c ON c.id = cr.cliente_id
                ORDER BY cr.created_at DESC, cr.id DESC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerCreditosRefinanciables(): array
    {
        $sql = "SELECT cr.id, cr.cliente_id, cr.saldo_actual, cr.estado, c.nombre_completo AS cliente_nombre
                FROM creditos cr
                INNER JOIN clientes_credito c ON c.id = cr.cliente_id
                WHERE cr.estado NOT IN ('cancelado', 'rechazado', 'refinanciado')
                  AND cr.saldo_actual > 0
                ORDER BY cr.id DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerCreditoPorId(int $creditoId): ?array
    {
        $sql = 'SELECT cr.*, c.nombre_completo AS cliente_nombre, c.identificacion, c.tipo_cliente, c.telefono, c.correo, c.direccion,
                       r.inmueble_id, r.contrato_id, r.codigo_cliente_inmobiliaria
                FROM creditos cr
                INNER JOIN clientes_credito c ON c.id = cr.cliente_id
                LEFT JOIN relacion_inmobiliaria r ON r.cliente_id = c.id
                WHERE cr.id = :credito_id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function actualizarCredito(int $creditoId, array $data): void
    {
        $partes = [];
        $params = ['id' => $creditoId];

        foreach ($data as $campo => $valor) {
            $partes[] = "{$campo} = :{$campo}";
            $params[$campo] = $valor;
        }

        if (empty($partes)) {
            return;
        }

        $sql = 'UPDATE creditos SET ' . implode(', ', $partes) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function cerrarCreditoRefinanciado(int $creditoId): void
    {
        $sql = "UPDATE creditos
                SET estado = 'refinanciado', saldo_actual = 0, fecha_cierre = CURRENT_DATE
                WHERE id = :credito_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);
    }

    public function registrarRefinanciacion(array $data): void
    {
        $columnas = [
            'credito_anterior_id',
            'credito_nuevo_id',
            'saldo_anterior',
            'valor_adicional',
            'total_nuevo',
            'fecha',
        ];
        $parametros = [
            'credito_anterior_id' => $data['credito_anterior_id'],
            'credito_nuevo_id' => $data['credito_nuevo_id'],
            'saldo_anterior' => $data['saldo_anterior'],
            'valor_adicional' => $data['valor_adicional'],
            'total_nuevo' => $data['total_nuevo'],
            'fecha' => $data['fecha'],
        ];

        $opcionales = [
            'modalidad_refinanciacion' => $data['modalidad_refinanciacion'] ?? null,
            'modo_monto_refinanciacion' => $data['modo_monto_refinanciacion'] ?? null,
            'abono_extraordinario' => $data['abono_extraordinario'] ?? null,
            'periodo_gracia_meses' => $data['periodo_gracia_meses'] ?? null,
            'requiere_codeudor_refinanciacion' => $data['requiere_codeudor_refinanciacion'] ?? null,
            'requiere_cupo_refinanciacion' => $data['requiere_cupo_refinanciacion'] ?? null,
            'descripcion_modalidad_refinanciacion' => $data['descripcion_modalidad_refinanciacion'] ?? null,
        ];

        foreach ($opcionales as $columna => $valor) {
            if ($this->existeColumna('refinanciaciones', $columna)) {
                $columnas[] = $columna;
                $parametros[$columna] = $valor;
            }
        }

        $marcadores = array_map(static fn(string $col): string => ':' . $col, $columnas);
        $sql = 'INSERT INTO refinanciaciones (' . implode(', ', $columnas) . ') VALUES (' . implode(', ', $marcadores) . ')';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($parametros);
    }

    public function guardarDocumento(int $creditoId, string $tipoDocumento, string $contenidoHtml): void
    {
        $sql = 'INSERT INTO documentos_credito (credito_id, tipo_documento, contenido_html, generado_en, estado)
                VALUES (:credito_id, :tipo_documento, :contenido_html, NOW(), :estado)
                ON DUPLICATE KEY UPDATE
                    contenido_html = VALUES(contenido_html),
                    generado_en = VALUES(generado_en),
                    estado = VALUES(estado)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'credito_id' => $creditoId,
            'tipo_documento' => $tipoDocumento,
            'contenido_html' => $contenidoHtml,
            'estado' => 'generado',
        ]);
    }

    public function contarDocumentosGenerados(int $creditoId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS total FROM documentos_credito WHERE credito_id = :credito_id AND estado = :estado');
        $stmt->execute([
            'credito_id' => $creditoId,
            'estado' => 'generado',
        ]);
        $row = $stmt->fetch();

        return (int)($row['total'] ?? 0);
    }

    public function obtenerDocumentosPorCredito(int $creditoId): array
    {
        $sql = 'SELECT * FROM documentos_credito WHERE credito_id = :credito_id ORDER BY tipo_documento ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);

        return $stmt->fetchAll();
    }

    public function obtenerDocumento(int $creditoId, string $tipoDocumento): ?array
    {
        $sql = 'SELECT * FROM documentos_credito WHERE credito_id = :credito_id AND tipo_documento = :tipo LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'credito_id' => $creditoId,
            'tipo' => $tipoDocumento,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function registrarPago(array $data): int
    {
        $sql = 'INSERT INTO pagos_credito (
                    credito_id, cuota_id, fecha_pago, valor_pagado, tipo_pago,
                    tipo_abono_anticipado, recalcular_automatico,
                    valor_capital_aplicado, valor_interes_aplicado, valor_mora_aplicado,
                    saldo_resultante, observacion
                ) VALUES (
                    :credito_id, :cuota_id, :fecha_pago, :valor_pagado, :tipo_pago,
                    :tipo_abono_anticipado, :recalcular_automatico,
                    :valor_capital_aplicado, :valor_interes_aplicado, :valor_mora_aplicado,
                    :saldo_resultante, :observacion
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'credito_id' => $data['credito_id'],
            'cuota_id' => $data['cuota_id'] ?? null,
            'fecha_pago' => $data['fecha_pago'],
            'valor_pagado' => $data['valor_pagado'],
            'tipo_pago' => $data['tipo_pago'],
            'tipo_abono_anticipado' => $data['tipo_abono_anticipado'] ?? null,
            'recalcular_automatico' => $data['recalcular_automatico'],
            'valor_capital_aplicado' => $data['valor_capital_aplicado'],
            'valor_interes_aplicado' => $data['valor_interes_aplicado'],
            'valor_mora_aplicado' => $data['valor_mora_aplicado'],
            'saldo_resultante' => $data['saldo_resultante'],
            'observacion' => $data['observacion'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function actualizarCuota(int $cuotaId, array $data): void
    {
        $partes = [];
        $params = ['id' => $cuotaId];

        foreach ($data as $campo => $valor) {
            $partes[] = "{$campo} = :{$campo}";
            $params[$campo] = $valor;
        }

        if (empty($partes)) {
            return;
        }

        $sql = 'UPDATE cuotas_credito SET ' . implode(', ', $partes) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function registrarHistorial(array $data): void
    {
        $sql = 'INSERT INTO historial_credito (
                    credito_id, tipo_evento, fecha_evento, valor, saldo_resultante, observacion
                ) VALUES (
                    :credito_id, :tipo_evento, :fecha_evento, :valor, :saldo_resultante, :observacion
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'credito_id' => $data['credito_id'],
            'tipo_evento' => $data['tipo_evento'],
            'fecha_evento' => $data['fecha_evento'],
            'valor' => $data['valor'] ?? 0,
            'saldo_resultante' => $data['saldo_resultante'] ?? null,
            'observacion' => $data['observacion'] ?? null,
        ]);
    }

    public function obtenerHistorialCredito(int $creditoId): array
    {
        $sql = 'SELECT * FROM historial_credito WHERE credito_id = :credito_id ORDER BY fecha_evento DESC, id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['credito_id' => $creditoId]);

        return $stmt->fetchAll();
    }

    public function registrarAsientoContable(array $data): void
    {
        $sql = 'INSERT INTO asientos_contables_credito (
                    credito_id, periodo_anio, periodo_mes, fecha_asiento,
                    tipo_movimiento, descripcion, cuenta_debito, cuenta_credito,
                    valor, referencia
                ) VALUES (
                    :credito_id, :periodo_anio, :periodo_mes, :fecha_asiento,
                    :tipo_movimiento, :descripcion, :cuenta_debito, :cuenta_credito,
                    :valor, :referencia
                )';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'credito_id' => $data['credito_id'],
            'periodo_anio' => $data['periodo_anio'],
            'periodo_mes' => $data['periodo_mes'],
            'fecha_asiento' => $data['fecha_asiento'],
            'tipo_movimiento' => $data['tipo_movimiento'],
            'descripcion' => $data['descripcion'],
            'cuenta_debito' => $data['cuenta_debito'],
            'cuenta_credito' => $data['cuenta_credito'],
            'valor' => $data['valor'],
            'referencia' => $data['referencia'] ?? null,
        ]);
    }

    public function obtenerReporteContableMensual(int $anio, int $mes, int $clienteId = 0): array
    {
        $sql = 'SELECT ac.*, c.id AS cliente_id, c.nombre_completo AS cliente_nombre
                FROM asientos_contables_credito ac
                LEFT JOIN creditos cr ON cr.id = ac.credito_id
                LEFT JOIN clientes_credito c ON c.id = cr.cliente_id
                WHERE ac.periodo_anio = :anio
                  AND ac.periodo_mes = :mes';

        $params = [
            'anio' => $anio,
            'mes' => $mes,
        ];

        if ($clienteId > 0) {
            $sql .= ' AND c.id = :cliente_id';
            $params['cliente_id'] = $clienteId;
        }

        $sql .= '
                ORDER BY ac.fecha_asiento ASC, ac.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function obtenerPagosRecientesPorCliente(int $clienteId, int $limite = 20): array
    {
        $limite = max(1, min($limite, 100));

        $sql = 'SELECT
                    p.id,
                    p.credito_id,
                    p.fecha_pago,
                    p.valor_pagado,
                    p.tipo_pago,
                    p.tipo_abono_anticipado,
                    p.observacion,
                    cr.estado AS estado_credito
                FROM pagos_credito p
                INNER JOIN creditos cr ON cr.id = p.credito_id
                WHERE cr.cliente_id = :cliente_id
                ORDER BY p.fecha_pago DESC, p.id DESC
                LIMIT ' . $limite;

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['cliente_id' => $clienteId]);

        return $stmt->fetchAll();
    }
    public function obtenerControlCartera(): array
    {
        $sql = 'SELECT
                    c.id AS cliente_id,
                    c.nombre_completo,
                    c.tipo_cliente,
                    COALESCE(SUM(CASE WHEN cr.estado NOT IN ("rechazado", "cancelado", "refinanciado") THEN cr.saldo_actual ELSE 0 END), 0) AS saldo_cliente,
                    COALESCE(SUM(CASE WHEN cu.fecha_vencimiento < CURRENT_DATE AND cu.saldo_cuota > 0 AND cu.estado IN ("pendiente", "parcial", "vencida") THEN cu.saldo_cuota ELSE 0 END), 0) AS cartera_vencida,
                    COALESCE(SUM(CASE WHEN cu.estado IN ("pendiente", "parcial", "vencida") THEN (cu.interes_mora_acumulado - cu.mora_pagada) ELSE 0 END), 0) AS interes_mora,
                    COALESCE(MAX(CASE WHEN cu.fecha_vencimiento < CURRENT_DATE AND cu.saldo_cuota > 0 THEN DATEDIFF(CURRENT_DATE, cu.fecha_vencimiento) ELSE 0 END), 0) AS dias_mora
                FROM clientes_credito c
                LEFT JOIN creditos cr ON cr.cliente_id = c.id
                LEFT JOIN cuotas_credito cu ON cu.credito_id = cr.id
                GROUP BY c.id, c.nombre_completo, c.tipo_cliente
                ORDER BY saldo_cliente DESC, c.nombre_completo ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenerDashboard(int $clienteId = 0): array
    {
        $clienteId = max(0, $clienteId);
        $paramsCliente = [];
        $filtroCredito = '';
        $filtroCreditoAlias = '';
        $filtroClienteTabla = '';

        if ($clienteId > 0) {
            $paramsCliente['cliente_id'] = $clienteId;
            $filtroCredito = ' AND cliente_id = :cliente_id';
            $filtroCreditoAlias = ' AND cr.cliente_id = :cliente_id';
            $filtroClienteTabla = ' AND c.id = :cliente_id';
        }

        $obtenerTotal = function (string $sql, array $params = []): float {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();
            return (float)($row['total'] ?? 0);
        };

        $obtenerFecha = function (string $sql, array $params = []): string {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();
            return trim((string)($row['fecha'] ?? ''));
        };

        $conteoEstados = [
            'en_estudio' => 0,
            'aprobado' => 0,
            'rechazado' => 0,
            'desembolsado' => 0,
            'cancelado' => 0,
            'refinanciado' => 0,
        ];

        $sqlEstados = 'SELECT estado, COUNT(*) AS total
                       FROM creditos
                       WHERE 1 = 1' . $filtroCredito . '
                       GROUP BY estado';
        $stmtEstados = $this->db->prepare($sqlEstados);
        $stmtEstados->execute($paramsCliente);

        foreach ($stmtEstados->fetchAll() as $fila) {
            $estado = (string)($fila['estado'] ?? '');
            if (array_key_exists($estado, $conteoEstados)) {
                $conteoEstados[$estado] = (int)($fila['total'] ?? 0);
            }
        }

        $activos = $conteoEstados['aprobado'] + $conteoEstados['desembolsado'];
        $totalCreditos = array_sum($conteoEstados);

        $carteraTotal = $obtenerTotal(
            'SELECT COALESCE(SUM(saldo_actual), 0) AS total
             FROM creditos
             WHERE estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCredito,
            $paramsCliente
        );

        $carteraVencida = $obtenerTotal(
            'SELECT COALESCE(SUM(cu.saldo_cuota), 0) AS total
             FROM cuotas_credito cu
             INNER JOIN creditos cr ON cr.id = cu.credito_id
             WHERE cu.fecha_vencimiento < CURRENT_DATE
               AND cu.saldo_cuota > 0
               AND cu.estado IN ("pendiente", "parcial", "vencida")
               AND cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCreditoAlias,
            $paramsCliente
        );

        $interesesCausados = $obtenerTotal(
            'SELECT COALESCE(SUM(cu.interes_programado - cu.interes_pagado), 0) AS total
             FROM cuotas_credito cu
             INNER JOIN creditos cr ON cr.id = cu.credito_id
             WHERE cu.fecha_vencimiento <= CURRENT_DATE
               AND cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCreditoAlias,
            $paramsCliente
        );

        $recaudoMes = $obtenerTotal(
            'SELECT COALESCE(SUM(p.valor_pagado), 0) AS total
             FROM pagos_credito p
             INNER JOIN creditos cr ON cr.id = p.credito_id
             WHERE YEAR(p.fecha_pago) = YEAR(CURRENT_DATE)
               AND MONTH(p.fecha_pago) = MONTH(CURRENT_DATE)' . $filtroCreditoAlias,
            $paramsCliente
        );

        $recaudoTotal = $obtenerTotal(
            'SELECT COALESCE(SUM(p.valor_pagado), 0) AS total
             FROM pagos_credito p
             INNER JOIN creditos cr ON cr.id = p.credito_id
             WHERE 1 = 1' . $filtroCreditoAlias,
            $paramsCliente
        );

        $moraTotal = $obtenerTotal(
            'SELECT COALESCE(SUM(cu.interes_mora_acumulado - cu.mora_pagada), 0) AS total
             FROM cuotas_credito cu
             INNER JOIN creditos cr ON cr.id = cu.credito_id
             WHERE cu.estado IN ("pendiente", "parcial", "vencida")
               AND cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCreditoAlias,
            $paramsCliente
        );

        $creditosConMora = (int)$obtenerTotal(
            'SELECT COUNT(DISTINCT cr.id) AS total
             FROM creditos cr
             INNER JOIN cuotas_credito cu ON cu.credito_id = cr.id
             WHERE cu.fecha_vencimiento < CURRENT_DATE
               AND cu.saldo_cuota > 0
               AND cu.estado IN ("pendiente", "parcial", "vencida")
               AND cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCreditoAlias,
            $paramsCliente
        );

        $diasMoraMaxima = (int)$obtenerTotal(
            'SELECT COALESCE(MAX(CASE
                         WHEN cu.fecha_vencimiento < CURRENT_DATE
                          AND cu.saldo_cuota > 0
                          AND cu.estado IN ("pendiente", "parcial", "vencida")
                         THEN DATEDIFF(CURRENT_DATE, cu.fecha_vencimiento)
                         ELSE 0
                     END), 0) AS total
             FROM cuotas_credito cu
             INNER JOIN creditos cr ON cr.id = cu.credito_id
             WHERE cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCreditoAlias,
            $paramsCliente
        );

        $proximoVencimiento = $obtenerFecha(
            'SELECT MIN(cu.fecha_vencimiento) AS fecha
             FROM cuotas_credito cu
             INNER JOIN creditos cr ON cr.id = cu.credito_id
             WHERE cu.estado IN ("pendiente", "parcial", "vencida")
               AND cu.saldo_cuota > 0
               AND cu.fecha_vencimiento >= CURRENT_DATE
               AND cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")' . $filtroCreditoAlias,
            $paramsCliente
        );

        $sqlCarteraTipo = 'SELECT
                               c.tipo_cliente,
                               COALESCE(SUM(CASE
                                   WHEN cr.estado NOT IN ("rechazado", "cancelado", "refinanciado")
                                   THEN cr.saldo_actual
                                   ELSE 0
                               END), 0) AS total
                           FROM clientes_credito c
                           LEFT JOIN creditos cr ON cr.cliente_id = c.id
                           WHERE 1 = 1' . $filtroClienteTabla . '
                           GROUP BY c.tipo_cliente';
        $stmtCarteraTipo = $this->db->prepare($sqlCarteraTipo);
        $stmtCarteraTipo->execute($paramsCliente);
        $porTipo = $stmtCarteraTipo->fetchAll();

        $carteraTipos = [
            'propietario' => 0.0,
            'arrendatario' => 0.0,
            'externo' => 0.0,
            'aliado' => 0.0,
        ];

        foreach ($porTipo as $fila) {
            $tipo = (string)($fila['tipo_cliente'] ?? '');
            if (array_key_exists($tipo, $carteraTipos)) {
                $carteraTipos[$tipo] = (float)($fila['total'] ?? 0);
            }
        }

        if ($clienteId > 0) {
            $sqlRefinanciaciones = 'SELECT COUNT(*) AS total
                                    FROM refinanciaciones r
                                    INNER JOIN creditos ca ON ca.id = r.credito_anterior_id
                                    INNER JOIN creditos cn ON cn.id = r.credito_nuevo_id
                                    WHERE ca.cliente_id = :cliente_id_anterior OR cn.cliente_id = :cliente_id_nuevo';
            $stmtRefinanciaciones = $this->db->prepare($sqlRefinanciaciones);
            $stmtRefinanciaciones->execute([
                'cliente_id_anterior' => $clienteId,
                'cliente_id_nuevo' => $clienteId,
            ]);
            $refinanciacionesActivas = (int)($stmtRefinanciaciones->fetch()['total'] ?? 0);
        } else {
            $refinanciacionesActivas = (int)$obtenerTotal('SELECT COUNT(*) AS total FROM refinanciaciones');
        }

        $pagosAnticipados = (int)$obtenerTotal(
            'SELECT COUNT(*) AS total
             FROM pagos_credito p
             INNER JOIN creditos cr ON cr.id = p.credito_id
             WHERE p.tipo_pago = "anticipado"' . $filtroCreditoAlias,
            $paramsCliente
        );

        $rotacionCapital = $carteraTotal > 0 ? round(($recaudoMes / $carteraTotal) * 100, 2) : 0;

        return [
            'creditos_activos' => $activos,
            'total_creditos' => $totalCreditos,
            'creditos_en_estudio' => $conteoEstados['en_estudio'],
            'creditos_desembolsados' => $conteoEstados['desembolsado'],
            'creditos_en_mora' => $creditosConMora,
            'creditos_rechazados' => $conteoEstados['rechazado'],
            'creditos_cancelados' => $conteoEstados['cancelado'],
            'creditos_refinanciados' => $conteoEstados['refinanciado'],
            'cartera_total' => $carteraTotal,
            'cartera_vencida' => $carteraVencida,
            'intereses_causados' => $interesesCausados,
            'recaudo_mes' => $recaudoMes,
            'recaudo_total' => $recaudoTotal,
            'mora_total' => $moraTotal,
            'dias_mora_maxima' => $diasMoraMaxima,
            'proximo_vencimiento' => $proximoVencimiento,
            'cartera_propietarios' => $carteraTipos['propietario'],
            'cartera_arrendatarios' => $carteraTipos['arrendatario'],
            'cartera_externa' => $carteraTipos['externo'],
            'cartera_aliados' => $carteraTipos['aliado'],
            'refinanciaciones_activas' => $refinanciacionesActivas,
            'pagos_anticipados' => $pagosAnticipados,
            'rotacion_capital' => $rotacionCapital,
        ];
    }

    private function obtenerNombreBaseDatos(): string
    {
        if ($this->nombreBaseDatos === null) {
            $base = $this->db->query('SELECT DATABASE()')->fetchColumn();
            $this->nombreBaseDatos = is_string($base) ? $base : '';
        }

        return $this->nombreBaseDatos;
    }

    private function existeTabla(string $tabla): bool
    {
        $clave = strtolower($tabla);
        if (array_key_exists($clave, $this->cacheTablas)) {
            return $this->cacheTablas[$clave];
        }

        $db = $this->obtenerNombreBaseDatos();
        if ($db === '') {
            $this->cacheTablas[$clave] = false;
            return false;
        }

        $sql = 'SELECT COUNT(*) AS total
                FROM information_schema.tables
                WHERE table_schema = :db
                  AND table_name = :tabla';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'db' => $db,
            'tabla' => $tabla,
        ]);

        $existe = (int)($stmt->fetch()['total'] ?? 0) > 0;
        $this->cacheTablas[$clave] = $existe;

        return $existe;
    }

    private function existeColumna(string $tabla, string $columna): bool
    {
        $clave = strtolower($tabla . '.' . $columna);
        if (array_key_exists($clave, $this->cacheColumnas)) {
            return $this->cacheColumnas[$clave];
        }

        $db = $this->obtenerNombreBaseDatos();
        if ($db === '') {
            $this->cacheColumnas[$clave] = false;
            return false;
        }

        $sql = 'SELECT COUNT(*) AS total
                FROM information_schema.columns
                WHERE table_schema = :db
                  AND table_name = :tabla
                  AND column_name = :columna';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'db' => $db,
            'tabla' => $tabla,
            'columna' => $columna,
        ]);

        $existe = (int)($stmt->fetch()['total'] ?? 0) > 0;
        $this->cacheColumnas[$clave] = $existe;

        return $existe;
    }

    private function asegurarTablasCupo(): void
    {
        if ($this->tablasCupoVerificadas) {
            return;
        }

        $this->tablasCupoVerificadas = true;

        $this->db->exec("CREATE TABLE IF NOT EXISTS cupos_credito_propietarios (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL UNIQUE,
            cupo_total DECIMAL(18,2) NOT NULL DEFAULT 0,
            cupo_disponible DECIMAL(18,2) NOT NULL DEFAULT 0,
            porcentaje_canon_referencia DECIMAL(8,2) NOT NULL DEFAULT 0,
            vigencia_desde DATE NULL,
            vigencia_hasta DATE NULL,
            estado ENUM('activo','suspendido','agotado') NOT NULL DEFAULT 'activo',
            observaciones TEXT NULL,
            usuario_asigno_id INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_cupo_cliente FOREIGN KEY (cliente_id) REFERENCES clientes_credito(id) ON DELETE CASCADE,
            CONSTRAINT fk_cupo_usuario FOREIGN KEY (usuario_asigno_id) REFERENCES usuarios(id) ON DELETE SET NULL
        ) ENGINE=InnoDB");

        $this->db->exec("CREATE TABLE IF NOT EXISTS cupos_credito_movimientos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL,
            credito_id INT UNSIGNED NULL,
            tipo_movimiento ENUM('asignacion','consumo_refinanciacion','reintegro','ajuste_manual') NOT NULL DEFAULT 'ajuste_manual',
            valor DECIMAL(18,2) NOT NULL DEFAULT 0,
            saldo_resultante DECIMAL(18,2) NOT NULL DEFAULT 0,
            observacion TEXT NULL,
            usuario_id INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_cupo_mov_cliente (cliente_id),
            CONSTRAINT fk_cupo_mov_cliente FOREIGN KEY (cliente_id) REFERENCES clientes_credito(id) ON DELETE CASCADE,
            CONSTRAINT fk_cupo_mov_credito FOREIGN KEY (credito_id) REFERENCES creditos(id) ON DELETE SET NULL,
            CONSTRAINT fk_cupo_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
        ) ENGINE=InnoDB");
    }

    private function registrarMovimientoCupo(array $data): void
    {
        if (!$this->existeTabla('cupos_credito_movimientos')) {
            return;
        }

        $sql = 'INSERT INTO cupos_credito_movimientos (
                    cliente_id, credito_id, tipo_movimiento, valor, saldo_resultante, observacion, usuario_id
                ) VALUES (
                    :cliente_id, :credito_id, :tipo_movimiento, :valor, :saldo_resultante, :observacion, :usuario_id
                )';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cliente_id' => (int)($data['cliente_id'] ?? 0),
            'credito_id' => (int)($data['credito_id'] ?? 0) > 0 ? (int)$data['credito_id'] : null,
            'tipo_movimiento' => (string)($data['tipo_movimiento'] ?? 'ajuste_manual'),
            'valor' => (float)($data['valor'] ?? 0),
            'saldo_resultante' => (float)($data['saldo_resultante'] ?? 0),
            'observacion' => trim((string)($data['observacion'] ?? '')) !== '' ? trim((string)$data['observacion']) : null,
            'usuario_id' => (int)($data['usuario_id'] ?? 0) > 0 ? (int)$data['usuario_id'] : null,
        ]);
    }
}










