<?php
declare(strict_types=1);

class Empresa extends BaseModel
{
    private ?array $columnasEmpresas = null;
    private bool $esquemaVerificado = false;
    public function crear(array $data): int
    {
        $payload = $this->normalizarPayload($data);

        $columnas = array_keys($payload);
        $placeholders = array_map(static fn(string $col): string => ':' . $col, $columnas);

        $sql = 'INSERT INTO empresas (' . implode(', ', $columnas) . ') VALUES (' . implode(', ', $placeholders) . ')';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($payload);

        return (int)$this->db->lastInsertId();
    }

    public function guardarSubordinada(array $data): int
    {
        $actual = $this->obtenerSubordinadaPrincipal();
        if (!$actual) {
            return $this->crear($data);
        }

        $id = (int)$actual['id'];
        $this->actualizar($id, $data);

        return $id;
    }

    public function actualizar(int $id, array $data): void
    {
        $payload = $this->normalizarPayload($data);

        $sets = [];
        foreach (array_keys($payload) as $columna) {
            $sets[] = $columna . ' = :' . $columna;
        }

        $payload['id'] = $id;

        $sql = 'UPDATE empresas SET ' . implode(', ', $sets) . ' WHERE id = :id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($payload);
    }


    private function asegurarColumnaTasaCrecimientoAporte(): void
    {
        if ($this->esquemaVerificado) {
            return;
        }

        $this->esquemaVerificado = true;

        $alterPendientes = [
            "ALTER TABLE empresas ADD COLUMN tasa_crecimiento_aporte DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER aporte_anual_estimado",
            "ALTER TABLE empresas ADD COLUMN incluir_capital_inicial TINYINT(1) NOT NULL DEFAULT 0 AFTER tasa_crecimiento_aporte",
            "ALTER TABLE empresas ADD COLUMN gastos_constitucion_inicial DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER incluir_capital_inicial",
            "ALTER TABLE empresas ADD COLUMN gastos_operativos_anio1 DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER gastos_constitucion_inicial",
            "ALTER TABLE empresas ADD COLUMN tasa_crecimiento_gastos DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER gastos_operativos_anio1",
            "ALTER TABLE empresas ADD COLUMN concepto_art_319 TEXT NULL AFTER inmuebles_traslado",
            "ALTER TABLE empresas ADD COLUMN contabilizacion_aportante TEXT NULL AFTER concepto_art_319",
            "ALTER TABLE empresas ADD COLUMN contabilizacion_receptora TEXT NULL AFTER contabilizacion_aportante",
            "ALTER TABLE empresas ADD COLUMN costo_traslado_empresa DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER contabilizacion_receptora",
            "ALTER TABLE empresas ADD COLUMN gastos_notariales DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER costo_traslado_empresa",
            "ALTER TABLE empresas ADD COLUMN gastos_registro DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER gastos_notariales",
            "ALTER TABLE empresas ADD COLUMN documentos_soporte_dian TEXT NULL AFTER gastos_registro",
        ];

        foreach ($alterPendientes as $sql) {
            try {
                $this->db->exec($sql);
            } catch (Throwable $error) {
                // Ignora si la columna ya existe o no hay permisos de ALTER.
            }
        }

        $this->columnasEmpresas = null;
    }
    private function filtrarPayloadPorEsquema(array $payload): array
    {
        $columnas = array_flip($this->obtenerColumnasEmpresas());

        return array_filter(
            $payload,
            static fn(string $columna): bool => isset($columnas[$columna]),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function obtenerColumnasEmpresas(): array
    {
        if ($this->columnasEmpresas !== null) {
            return $this->columnasEmpresas;
        }

        $this->asegurarColumnaTasaCrecimientoAporte();

        $stmt = $this->db->query('SHOW COLUMNS FROM empresas');
        $filas = $stmt->fetchAll();
        $this->columnasEmpresas = array_map(
            static fn(array $fila): string => (string)($fila['Field'] ?? ''),
            $filas
        );

        return $this->columnasEmpresas;
    }
    private function normalizarPayload(array $data): array
    {
        $payload = [
            'nombre' => $data['nombre'],
            'tipo' => $data['tipo'] ?? 'subordinada',
            'capital_autorizado' => $data['capital_autorizado'],
            'capital_suscrito' => $data['capital_suscrito'],
            'capital_pagado' => $data['capital_pagado'],
            'numero_acciones' => $data['numero_acciones'],
            'valor_nominal' => $data['valor_nominal'],
            'accionista_unico' => $data['accionista_unico'],
            'objeto_social' => $data['objeto_social'],
            'costos_anuales_funcionamiento' => $data['costos_anuales_funcionamiento'],
            'fecha_creacion' => $data['fecha_creacion'],
            'porcentaje_propiedad' => $data['porcentaje_propiedad'] ?? 100,
            'estado' => $data['estado'] ?? 'en proceso',
            'tipo_sociedad' => $data['tipo_sociedad'] ?? 'patrimonial',
            'objetivo_empresa' => $data['objetivo_empresa'] ?? '',
            'estrategia_activos_renta' => $data['estrategia_activos_renta'] ?? 1,
            'estrategia_activos_valorizacion' => $data['estrategia_activos_valorizacion'] ?? 1,
            'estrategia_oportunidades' => $data['estrategia_oportunidades'] ?? 1,
            'estrategia_proyectos_desarrollo' => $data['estrategia_proyectos_desarrollo'] ?? 1,
            'estrategia_participacion_empresas' => $data['estrategia_participacion_empresas'] ?? 1,
            'estrategia_analista' => $data['estrategia_analista'] ?? '',
            'porcentaje_minimo_capitalizacion' => $data['porcentaje_minimo_capitalizacion'] ?? 100,
            'porcentaje_capitalizacion_matriz' => $data['porcentaje_capitalizacion_matriz'] ?? 100,
            'porcentaje_capitalizacion_subordinada' => $data['porcentaje_capitalizacion_subordinada'] ?? 100,
            'frecuencia_capitalizacion' => $data['frecuencia_capitalizacion'] ?? 'mensual',
            'metodo_aporte' => $data['metodo_aporte'] ?? 'futuras_capitalizaciones',
            'origen_recursos_aporte' => $data['origen_recursos_aporte'] ?? 'matriz',
            'aporte_mensual_estimado' => $data['aporte_mensual_estimado'] ?? 0,
            'aporte_anual_estimado' => $data['aporte_anual_estimado'] ?? 0,
            'tasa_crecimiento_aporte' => $data['tasa_crecimiento_aporte'] ?? 0,
            'incluir_capital_inicial' => $data['incluir_capital_inicial'] ?? 0,
            'gastos_constitucion_inicial' => $data['gastos_constitucion_inicial'] ?? 0,
            'gastos_operativos_anio1' => $data['gastos_operativos_anio1'] ?? 0,
            'tasa_crecimiento_gastos' => $data['tasa_crecimiento_gastos'] ?? 0,
            'rentabilidad_esperada' => $data['rentabilidad_esperada'] ?? 0,
            'horizonte_anios' => $data['horizonte_anios'] ?? 10,
            'activos_objetivo' => $data['activos_objetivo'] ?? '[]',
            'participaciones_negocios_json' => $data['participaciones_negocios_json'] ?? '[]',
            'participaciones_inmuebles_json' => $data['participaciones_inmuebles_json'] ?? '[]',
            'estrategia_tributaria' => $data['estrategia_tributaria'] ?? '',
            'proyecta_traslado_inmuebles' => $data['proyecta_traslado_inmuebles'] ?? 0,
            'metodo_traslado' => $data['metodo_traslado'] ?? 'aporte en especie',
            'fundamento_traslado' => $data['fundamento_traslado'] ?? 'Articulo 319 ET',
            'inmuebles_traslado' => $data['inmuebles_traslado'] ?? '',
            'concepto_art_319' => $data['concepto_art_319'] ?? '',
            'contabilizacion_aportante' => $data['contabilizacion_aportante'] ?? '',
            'contabilizacion_receptora' => $data['contabilizacion_receptora'] ?? '',
            'costo_traslado_empresa' => $data['costo_traslado_empresa'] ?? 0,
            'gastos_notariales' => $data['gastos_notariales'] ?? 0,
            'gastos_registro' => $data['gastos_registro'] ?? 0,
            'documentos_soporte_dian' => $data['documentos_soporte_dian'] ?? '',
            'resumen_ejecutivo_auto' => $data['resumen_ejecutivo_auto'] ?? '',
            'impacto_estrategico_auto' => $data['impacto_estrategico_auto'] ?? '',
            'capital_proyectado' => $data['capital_proyectado'] ?? 0,
            'activar_fnb' => $data['activar_fnb'] ?? 0,
            'nivel_fnb' => $data['nivel_fnb'] ?? 'basico',
            'tipos_operacion_fnb' => $data['tipos_operacion_fnb'] ?? '[]',
            'tasa_fnb' => $data['tasa_fnb'] ?? 0,
            'plazo_fnb' => $data['plazo_fnb'] ?? 0,
            'riesgo_fnb' => $data['riesgo_fnb'] ?? 'medio',
            'porcentaje_fnb' => $data['porcentaje_fnb'] ?? 0,
            'rotacion_fnb' => $data['rotacion_fnb'] ?? 0,
            'politica_fnb' => $data['politica_fnb'] ?? '',
            'porcentaje_inmobiliario' => $data['porcentaje_inmobiliario'] ?? 100,
            'rentabilidad_inmobiliaria' => $data['rentabilidad_inmobiliaria'] ?? 0,
            'rentabilidad_ponderada' => $data['rentabilidad_ponderada'] ?? 0,
            'capital_fnb_anual' => $data['capital_fnb_anual'] ?? 0,
            'capital_inmobiliario_anual' => $data['capital_inmobiliario_anual'] ?? 0,
            'capital_proyectado_fnb' => $data['capital_proyectado_fnb'] ?? 0,
            'capital_proyectado_inmobiliario' => $data['capital_proyectado_inmobiliario'] ?? 0,
        ];

        return $this->filtrarPayloadPorEsquema($payload);
    }

    public function obtenerTodas(): array
    {
        $sql = 'SELECT * FROM empresas ORDER BY fecha_creacion DESC, id DESC';
        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    public function obtenerSubordinadaPrincipal(): ?array
    {
        $sql = "SELECT * FROM empresas WHERE tipo = 'subordinada' ORDER BY id DESC LIMIT 1";
        $stmt = $this->db->query($sql);
        $empresa = $stmt->fetch();

        return $empresa ?: null;
    }

    public function contarEmpresas(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS total FROM empresas');
        $row = $stmt->fetch();

        return (int)($row['total'] ?? 0);
    }
}



