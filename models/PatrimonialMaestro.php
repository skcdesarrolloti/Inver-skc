<?php
declare(strict_types=1);

class PatrimonialMaestro extends BaseModel
{
    private bool $tablasVerificadas = false;

    public function __construct()
    {
        parent::__construct();
        $this->asegurarTablas();
    }

    public function listarClientes(int $limite = 500): array
    {
        $limite = max(1, min(5000, $limite));
        $sql = 'SELECT
                    id,
                    codigo_cliente,
                    nombre,
                    identificacion,
                    telefono,
                    correo,
                    tipo_cliente,
                    fuente,
                    updated_at
                FROM patrimonial_maestro_clientes
                ORDER BY updated_at DESC, id DESC
                LIMIT ' . (int)$limite;

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    public function listarInmuebles(int $limite = 500): array
    {
        $limite = max(1, min(5000, $limite));
        $sql = 'SELECT
                    i.id,
                    i.codigo_inmueble,
                    i.cliente_id,
                    i.cliente_identificacion,
                    i.nombre,
                    i.ciudad,
                    i.barrio,
                    i.direccion,
                    i.tipo_activo,
                    i.categoria,
                    i.uso,
                    i.area_m2,
                    i.valor_comercial,
                    i.valor_catastral,
                    i.canon_mensual,
                    i.otros_ingresos_anuales,
                    i.gastos_anuales,
                    i.estado_ocupacional,
                    i.vacancia_pct,
                    i.fuente,
                    c.nombre AS propietario_nombre,
                    c.identificacion AS propietario_identificacion_ref,
                    (((i.canon_mensual * 12) * (1 - (i.vacancia_pct / 100))) + i.otros_ingresos_anuales) AS ingresos_anuales_efectivos,
                    CASE
                        WHEN i.valor_comercial > 0
                            THEN ((((i.canon_mensual * 12) * (1 - (i.vacancia_pct / 100))) + i.otros_ingresos_anuales) / i.valor_comercial) * 100
                        ELSE 0
                    END AS rentabilidad_bruta_pct,
                    CASE
                        WHEN i.valor_comercial > 0
                            THEN (((((i.canon_mensual * 12) * (1 - (i.vacancia_pct / 100))) + i.otros_ingresos_anuales) - i.gastos_anuales) / i.valor_comercial) * 100
                        ELSE 0
                    END AS rentabilidad_neta_pct
                FROM patrimonial_maestro_inmuebles i
                LEFT JOIN patrimonial_maestro_clientes c ON c.id = i.cliente_id
                ORDER BY i.updated_at DESC, i.id DESC
                LIMIT ' . (int)$limite;

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll() ?: [];
    }

    public function obtenerResumen(): array
    {
        $sql = 'SELECT
                    (SELECT COUNT(*) FROM patrimonial_maestro_clientes) AS total_clientes,
                    (SELECT COUNT(*) FROM patrimonial_maestro_inmuebles) AS total_inmuebles,
                    (SELECT COALESCE(SUM(valor_comercial), 0) FROM patrimonial_maestro_inmuebles) AS valor_portafolio,
                    (SELECT COALESCE(AVG(CASE
                        WHEN valor_comercial > 0 THEN ((((canon_mensual * 12) * (1 - (vacancia_pct / 100))) + otros_ingresos_anuales) / valor_comercial) * 100
                        ELSE 0 END), 0) FROM patrimonial_maestro_inmuebles) AS rentabilidad_promedio_bruta_pct,
                    (SELECT COALESCE(AVG(CASE
                        WHEN valor_comercial > 0 THEN (((((canon_mensual * 12) * (1 - (vacancia_pct / 100))) + otros_ingresos_anuales - gastos_anuales) / valor_comercial) * 100)
                        ELSE 0 END), 0) FROM patrimonial_maestro_inmuebles) AS rentabilidad_promedio_neta_pct';
        $stmt = $this->db->query($sql);
        $fila = $stmt->fetch() ?: [];
        return [
            'total_clientes' => (int)($fila['total_clientes'] ?? 0),
            'total_inmuebles' => (int)($fila['total_inmuebles'] ?? 0),
            'valor_portafolio' => (float)($fila['valor_portafolio'] ?? 0),
            'rentabilidad_promedio_bruta_pct' => (float)($fila['rentabilidad_promedio_bruta_pct'] ?? 0),
            'rentabilidad_promedio_neta_pct' => (float)($fila['rentabilidad_promedio_neta_pct'] ?? 0),
        ];
    }

    public function importarClientesDesdeCsv(array $archivo, int $usuarioId = 0): array
    {
        $datos = $this->leerCsv($archivo);
        $filas = $datos['filas'];
        $total = count($filas);
        $ok = 0;
        $errores = [];

        $sql = 'INSERT INTO patrimonial_maestro_clientes
                (codigo_cliente, nombre, identificacion, telefono, correo, tipo_cliente, fuente)
                VALUES
                (:codigo_cliente, :nombre, :identificacion, :telefono, :correo, :tipo_cliente, :fuente)
                ON DUPLICATE KEY UPDATE
                    codigo_cliente = VALUES(codigo_cliente),
                    nombre = VALUES(nombre),
                    telefono = VALUES(telefono),
                    correo = VALUES(correo),
                    tipo_cliente = VALUES(tipo_cliente),
                    fuente = VALUES(fuente)';
        $stmt = $this->db->prepare($sql);

        foreach ($filas as $index => $fila) {
            $linea = $index + 2;
            $nombre = trim((string)$this->valorFila($fila, ['nombre', 'nombre_cliente', 'cliente', 'nombre_completo']));
            $identificacion = trim((string)$this->valorFila($fila, ['identificacion', 'documento', 'cedula', 'nit', 'id_cliente']));
            $codigo = trim((string)$this->valorFila($fila, ['codigo_cliente', 'codigo', 'cliente_codigo', 'codigo_externo']));
            $telefono = trim((string)$this->valorFila($fila, ['telefono', 'celular', 'movil']));
            $correo = trim((string)$this->valorFila($fila, ['correo', 'email', 'mail']));
            $tipo = strtolower(trim((string)$this->valorFila($fila, ['tipo_cliente', 'tipo'])));

            if ($tipo === '') {
                $tipo = 'propietario';
            }

            if ($nombre === '' || $identificacion === '') {
                $errores[] = 'Linea ' . $linea . ': nombre e identificacion son obligatorios.';
                continue;
            }

            try {
                $stmt->execute([
                    'codigo_cliente' => $codigo !== '' ? $codigo : null,
                    'nombre' => $nombre,
                    'identificacion' => $identificacion,
                    'telefono' => $telefono !== '' ? $telefono : null,
                    'correo' => $correo !== '' ? $correo : null,
                    'tipo_cliente' => $tipo !== '' ? $tipo : null,
                    'fuente' => 'csv_excel',
                ]);
                $ok++;
            } catch (Throwable $e) {
                $errores[] = 'Linea ' . $linea . ': ' . $e->getMessage();
            }
        }

        $this->registrarImportacion('clientes', (string)($archivo['name'] ?? 'archivo.csv'), $total, $ok, count($errores), $errores, $usuarioId);

        return [
            'tipo' => 'clientes',
            'total' => $total,
            'ok' => $ok,
            'error' => count($errores),
            'errores' => $errores,
        ];
    }

    public function importarInmueblesDesdeCsv(array $archivo, int $usuarioId = 0): array
    {
        $datos = $this->leerCsv($archivo);
        $filas = $datos['filas'];
        $total = count($filas);
        $ok = 0;
        $errores = [];

        $sql = 'INSERT INTO patrimonial_maestro_inmuebles
                (codigo_inmueble, cliente_id, cliente_identificacion, nombre, ciudad, barrio, direccion, tipo_activo, categoria, uso, area_m2, valor_comercial, valor_catastral, canon_mensual, otros_ingresos_anuales, gastos_anuales, estado_ocupacional, vacancia_pct, fuente)
                VALUES
                (:codigo_inmueble, :cliente_id, :cliente_identificacion, :nombre, :ciudad, :barrio, :direccion, :tipo_activo, :categoria, :uso, :area_m2, :valor_comercial, :valor_catastral, :canon_mensual, :otros_ingresos_anuales, :gastos_anuales, :estado_ocupacional, :vacancia_pct, :fuente)
                ON DUPLICATE KEY UPDATE
                    cliente_id = VALUES(cliente_id),
                    cliente_identificacion = VALUES(cliente_identificacion),
                    nombre = VALUES(nombre),
                    ciudad = VALUES(ciudad),
                    barrio = VALUES(barrio),
                    direccion = VALUES(direccion),
                    tipo_activo = VALUES(tipo_activo),
                    categoria = VALUES(categoria),
                    uso = VALUES(uso),
                    area_m2 = VALUES(area_m2),
                    valor_comercial = VALUES(valor_comercial),
                    valor_catastral = VALUES(valor_catastral),
                    canon_mensual = VALUES(canon_mensual),
                    otros_ingresos_anuales = VALUES(otros_ingresos_anuales),
                    gastos_anuales = VALUES(gastos_anuales),
                    estado_ocupacional = VALUES(estado_ocupacional),
                    vacancia_pct = VALUES(vacancia_pct),
                    fuente = VALUES(fuente)';
        $stmt = $this->db->prepare($sql);

        foreach ($filas as $index => $fila) {
            $linea = $index + 2;

            $codigo = trim((string)$this->valorFila($fila, ['codigo_inmueble', 'codigo', 'id_inmueble', 'inmueble_codigo', 'codigo_web', 'referencia']));
            $nombre = trim((string)$this->valorFila($fila, ['nombre_inmueble', 'nombre', 'titulo_publicacion', 'titulo', 'inmueble', 'activo']));
            $ciudad = trim((string)$this->valorFila($fila, ['ciudad', 'municipio']));
            $barrio = trim((string)$this->valorFila($fila, ['barrio', 'barrio_sector', 'sector', 'zona']));
            $direccion = trim((string)$this->valorFila($fila, ['direccion', 'ubicacion']));
            if ($direccion === '') {
                $direccion = $barrio;
            }
            $tipoActivo = trim((string)$this->valorFila($fila, ['tipo_activo', 'tipo_inmueble', 'tipo']));
            $categoria = trim((string)$this->valorFila($fila, ['categoria', 'segmento']));
            $modalidadNegocio = strtolower(trim((string)$this->valorFila($fila, ['modalidad_negocio', 'tipo_negocio', 'negocio', 'modalidad'])));
            if ($modalidadNegocio === '') {
                $modalidadNegocio = 'arriendo_venta';
            }
            $modalidadNegocio = $this->normalizarModalidadNegocio($modalidadNegocio);
            $uso = trim((string)$this->valorFila($fila, ['uso', 'uso_objetivo', 'tipo_uso']));
            if ($uso === '') {
                if ($modalidadNegocio === 'venta') {
                    $uso = 'Valorizacion';
                } elseif ($modalidadNegocio === 'arriendo') {
                    $uso = 'Renta';
                } else {
                    $uso = 'Mixto';
                }
            }
            $areaDirecta = max(0.0, numero_seguro($this->valorFila($fila, ['area_m2', 'm2', 'metraje']), 0.0));
            $areaConstruida = max(0.0, numero_seguro($this->valorFila($fila, ['area_construida_m2', 'area_construida']), 0.0));
            $areaPrivada = max(0.0, numero_seguro($this->valorFila($fila, ['area_privada_m2', 'area_privada']), 0.0));
            $areaTerreno = max(0.0, numero_seguro($this->valorFila($fila, ['area_terreno_m2', 'area_terreno', 'area_lote_m2', 'area_lote']), 0.0));
            $tipoLower = strtolower($tipoActivo);
            $esLote = str_contains($tipoLower, 'lote') || str_contains($tipoLower, 'terreno');
            $areaM2 = $areaDirecta;
            if ($areaM2 <= 0.0) {
                if ($esLote) {
                    $areaM2 = $areaTerreno > 0 ? $areaTerreno : max($areaConstruida, $areaPrivada);
                } else {
                    $areaM2 = $areaConstruida > 0 ? $areaConstruida : ($areaPrivada > 0 ? $areaPrivada : $areaTerreno);
                }
            }
            $valorComercial = max(0.0, numero_seguro($this->valorFila($fila, ['valor_venta', 'precio_venta', 'precio', 'precio_de_venta', 'valor_comercial']), 0.0));
            $valorCatastral = max(0.0, numero_seguro($this->valorFila($fila, ['valor_catastral', 'valor_fiscal', 'avaluo_catastral']), 0.0));
            $canonMensual = max(0.0, numero_seguro($this->valorFila($fila, ['canon_mensual', 'canon', 'arriendo_mensual', 'valor_arriendo', 'canon_arriendo', 'arriendo']), 0.0));
            $adminMensual = max(0.0, numero_seguro($this->valorFila($fila, ['administracion_mensual', 'administracion', 'admin_mensual', 'cuota_administracion']), 0.0));
            $totalMensualPublicado = max(0.0, numero_seguro($this->valorFila($fila, ['total_mensual_publicado', 'total_mensual', 'canon_mas_administracion']), 0.0));
            if ($canonMensual <= 0.0 && $totalMensualPublicado > 0.0 && $adminMensual > 0.0) {
                $canonMensual = max(0.0, $totalMensualPublicado - $adminMensual);
            }
            if ($adminMensual <= 0.0 && $totalMensualPublicado > 0.0 && $canonMensual > 0.0 && $totalMensualPublicado > $canonMensual) {
                $adminMensual = $totalMensualPublicado - $canonMensual;
            }
            $predialAnual = max(0.0, numero_seguro($this->valorFila($fila, ['predial_anual', 'impuesto_predial_anual']), 0.0));
            $segurosAnual = max(0.0, numero_seguro($this->valorFila($fila, ['seguros_anual', 'seguro_anual']), 0.0));
            $mantenimientoAnual = max(0.0, numero_seguro($this->valorFila($fila, ['mantenimiento_anual']), 0.0));
            $capexAnual = max(0.0, numero_seguro($this->valorFila($fila, ['capex_anual']), 0.0));
            $otrosEgresosAnual = max(0.0, numero_seguro($this->valorFila($fila, ['otros_egresos_anual', 'otros_egresos']), 0.0));
            $otrosIngresosAnuales = max(0.0, numero_seguro($this->valorFila($fila, ['otros_ingresos_anuales', 'otros_ingresos']), 0.0));
            $gastosAnuales = max(0.0, numero_seguro($this->valorFila($fila, ['gastos_anuales', 'egresos_anuales', 'gastos']), 0.0));
            if ($gastosAnuales <= 0.0) {
                $gastosAnuales = ($adminMensual * 12.0) + $predialAnual + $segurosAnual + $mantenimientoAnual + $capexAnual + $otrosEgresosAnual;
            }
            $estadoOcupacional = trim((string)$this->valorFila($fila, ['estado_ocupacional', 'estado']));
            if ($estadoOcupacional === '') {
                $estadoOcupacional = trim((string)$this->valorFila($fila, ['estado_publicacion', 'estado_aviso']));
            }
            $vacancia = max(0.0, min(100.0, numero_seguro($this->valorFila($fila, ['vacancia_pct', 'vacancia', 'desocupacion_pct']), 0.0)));
            $fuenteUrl = trim((string)$this->valorFila($fila, ['fuente_url', 'url', 'url_publicacion', 'link']));
            $fuenteRegistro = 'csv_excel';
            if ($fuenteUrl !== '' && str_contains(strtolower($fuenteUrl), 'sucasainmobiliaria.com.co')) {
                $fuenteRegistro = 'web_sucasa_csv';
            }

            $clienteIdentificacion = trim((string)$this->valorFila($fila, ['cliente_identificacion', 'propietario_identificacion', 'identificacion_cliente']));
            $clienteCodigo = trim((string)$this->valorFila($fila, ['cliente_codigo', 'codigo_cliente']));
            $propietarioNombre = trim((string)$this->valorFila($fila, ['propietario_nombre', 'nombre_propietario', 'cliente_nombre']));
            $clienteId = $this->resolverClienteIdConCreacion($clienteIdentificacion, $clienteCodigo, $propietarioNombre);

            if ($codigo === '') {
                $codigo = 'AUTO-' . str_pad((string)$linea, 5, '0', STR_PAD_LEFT);
            }

            if ($nombre === '') {
                $errores[] = 'Linea ' . $linea . ': nombre del inmueble es obligatorio.';
                continue;
            }
            if ($valorComercial <= 0) {
                $errores[] = 'Linea ' . $linea . ': valor comercial debe ser mayor a cero.';
                continue;
            }

            try {
                $stmt->execute([
                    'codigo_inmueble' => $codigo,
                    'cliente_id' => $clienteId > 0 ? $clienteId : null,
                    'cliente_identificacion' => $clienteIdentificacion !== '' ? $clienteIdentificacion : null,
                    'nombre' => $nombre,
                    'ciudad' => $ciudad !== '' ? $ciudad : null,
                    'barrio' => $barrio !== '' ? $barrio : null,
                    'direccion' => $direccion !== '' ? $direccion : null,
                    'tipo_activo' => $tipoActivo !== '' ? $tipoActivo : 'Inmueble',
                    'categoria' => $categoria !== '' ? $categoria : null,
                    'uso' => $uso !== '' ? $uso : 'Renta',
                    'area_m2' => $areaM2,
                    'valor_comercial' => $valorComercial,
                    'valor_catastral' => $valorCatastral,
                    'canon_mensual' => $canonMensual,
                    'otros_ingresos_anuales' => $otrosIngresosAnuales,
                    'gastos_anuales' => $gastosAnuales,
                    'estado_ocupacional' => $estadoOcupacional !== '' ? $estadoOcupacional : null,
                    'vacancia_pct' => $vacancia,
                    'fuente' => $fuenteRegistro,
                ]);
                $ok++;
            } catch (Throwable $e) {
                $errores[] = 'Linea ' . $linea . ': ' . $e->getMessage();
            }
        }

        $this->registrarImportacion('inmuebles', (string)($archivo['name'] ?? 'archivo.csv'), $total, $ok, count($errores), $errores, $usuarioId);

        return [
            'tipo' => 'inmuebles',
            'total' => $total,
            'ok' => $ok,
            'error' => count($errores),
            'errores' => $errores,
        ];
    }

    public function sincronizarInmueblesArriendoVentaDesdeWeb(int $usuarioId = 0, array $opciones = []): array
    {
        $endpoint = trim((string)($opciones['endpoint'] ?? 'https://sucasainmobiliaria.com.co/wp-json/jet-cct/inmuebles'));
        $timeout = max(10, min(120, (int)numero_seguro($opciones['timeout'] ?? 45)));

        if ($endpoint === '' || preg_match('/^https?:\/\//i', $endpoint) !== 1) {
            throw new RuntimeException('La URL de sincronizacion web no es valida.');
        }

        $json = $this->httpGetTexto($endpoint, $timeout);
        if ($json === null || trim($json) === '') {
            throw new RuntimeException('No fue posible leer datos desde la web de inmuebles.');
        }

        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            throw new RuntimeException('La respuesta de la web no tiene formato JSON valido.');
        }

        $registros = $this->extraerRegistrosApi($raw);
        if ($registros === []) {
            throw new RuntimeException('La API no devolvio registros de inmuebles para sincronizar.');
        }

        $stmtExiste = $this->db->prepare('SELECT id FROM patrimonial_maestro_inmuebles WHERE codigo_inmueble = :codigo LIMIT 1');
        $stmtUpsert = $this->db->prepare('INSERT INTO patrimonial_maestro_inmuebles
            (codigo_inmueble, cliente_id, cliente_identificacion, nombre, ciudad, barrio, direccion, tipo_activo, categoria, uso, area_m2, valor_comercial, valor_catastral, canon_mensual, otros_ingresos_anuales, gastos_anuales, estado_ocupacional, vacancia_pct, fuente)
            VALUES
            (:codigo_inmueble, :cliente_id, :cliente_identificacion, :nombre, :ciudad, :barrio, :direccion, :tipo_activo, :categoria, :uso, :area_m2, :valor_comercial, :valor_catastral, :canon_mensual, :otros_ingresos_anuales, :gastos_anuales, :estado_ocupacional, :vacancia_pct, :fuente)
            ON DUPLICATE KEY UPDATE
                cliente_id = VALUES(cliente_id),
                cliente_identificacion = VALUES(cliente_identificacion),
                nombre = VALUES(nombre),
                ciudad = VALUES(ciudad),
                barrio = VALUES(barrio),
                direccion = VALUES(direccion),
                tipo_activo = VALUES(tipo_activo),
                categoria = VALUES(categoria),
                uso = VALUES(uso),
                area_m2 = VALUES(area_m2),
                valor_comercial = VALUES(valor_comercial),
                valor_catastral = VALUES(valor_catastral),
                canon_mensual = VALUES(canon_mensual),
                otros_ingresos_anuales = VALUES(otros_ingresos_anuales),
                gastos_anuales = VALUES(gastos_anuales),
                estado_ocupacional = VALUES(estado_ocupacional),
                vacancia_pct = VALUES(vacancia_pct),
                fuente = VALUES(fuente)');

        $totalApi = count($registros);
        $totalFiltrados = 0;
        $ok = 0;
        $creados = 0;
        $actualizados = 0;
        $depurados = 0;
        $errores = [];
        $codigosVigentes = [];

        foreach ($registros as $i => $row) {
            $linea = $i + 1;
            if (!is_array($row)) {
                continue;
            }
            if (!$this->registroEsArriendoVenta($row)) {
                continue;
            }
            $totalFiltrados++;

            $codigo = trim((string)($row['codigo'] ?? ''));
            if ($codigo === '') {
                $codigo = trim((string)($row['_ID'] ?? ''));
            }
            if ($codigo === '') {
                $errores[] = 'Fila API ' . $linea . ': no trae codigo del inmueble.';
                continue;
            }
            $codigo = preg_replace('/\s+/', '', $codigo) ?? $codigo;
            if ($codigo === '') {
                $errores[] = 'Fila API ' . $linea . ': codigo invalido.';
                continue;
            }

            $tipoActivo = trim((string)($row['tipo_inmueble'] ?? 'Inmueble'));
            $ciudad = trim((string)($row['ciudad'] ?? ''));
            $barrio = trim((string)($row['barrio'] ?? ''));
            $nombre = trim((string)($row['titulo'] ?? ''));
            if ($nombre === '') {
                $partesNombre = array_values(array_filter([$tipoActivo, $barrio, $ciudad], static fn ($v): bool => trim((string)$v) !== ''));
                $nombre = $partesNombre !== [] ? implode(' - ', $partesNombre) : ('Inmueble ' . $codigo);
            }

            $direccion = trim((string)($row['direccion_fisica'] ?? ''));
            if ($direccion === '') {
                $direccion = trim((string)($row['direccion'] ?? ''));
            }
            if ($direccion === '') {
                $direccion = $barrio;
            }

            $modalidadNegocio = $this->normalizarModalidadNegocio((string)($row['tipo_negocio'] ?? ''));
            $uso = 'Mixto';
            if ($modalidadNegocio === 'arriendo') {
                $uso = 'Renta';
            } elseif ($modalidadNegocio === 'venta') {
                $uso = 'Valorizacion';
            }

            $categoria = trim((string)($row['destinacion'] ?? ''));
            if ($categoria === '') {
                $categoria = 'General';
            }

            $areaConstruida = max(0.0, numero_seguro($row['area_construida'] ?? 0, 0.0));
            $areaPrivada = max(0.0, numero_seguro($row['area_privada'] ?? 0, 0.0));
            $areaTerreno = max(0.0, numero_seguro($row['area_terreno'] ?? 0, 0.0));
            $tipoLower = strtolower($tipoActivo);
            $esLote = str_contains($tipoLower, 'lote') || str_contains($tipoLower, 'terreno');
            $areaM2 = $esLote
                ? ($areaTerreno > 0 ? $areaTerreno : max($areaConstruida, $areaPrivada))
                : ($areaConstruida > 0 ? $areaConstruida : ($areaPrivada > 0 ? $areaPrivada : $areaTerreno));
            if ($areaM2 <= 0.0) {
                $areaM2 = max($areaConstruida, $areaPrivada, $areaTerreno, 0.0);
            }

            $valorComercial = max(0.0, numero_seguro($row['precio_venta'] ?? 0, 0.0));
            if ($valorComercial <= 0) {
                $errores[] = 'Codigo ' . $codigo . ': sin precio de venta (valor comercial) para analisis.';
                continue;
            }

            $canonMensual = max(0.0, numero_seguro($row['precio_arriendo'] ?? 0, 0.0));
            $adminMensual = max(0.0, numero_seguro($row['precio_admin'] ?? 0, 0.0));
            $valorCatastral = max(0.0, numero_seguro($row['valor_catastral'] ?? 0, 0.0));
            $gastosAnuales = $adminMensual > 0 ? ($adminMensual * 12.0) : 0.0;

            $clienteId = 0;
            $clienteIdentificacion = '';
            $propietarioNombre = trim((string)($row['propietario'] ?? ''));
            $idPropietario = trim((string)($row['id_propietario'] ?? ''));
            if ($idPropietario !== '') {
                $clienteIdentificacion = 'WEB-PROP-' . preg_replace('/\s+/', '', $idPropietario);
                $clienteCodigo = $clienteIdentificacion;
                if ($propietarioNombre === '') {
                    $propietarioNombre = 'Propietario #' . $idPropietario;
                }
                $clienteId = $this->resolverClienteIdConCreacion($clienteIdentificacion, $clienteCodigo, $propietarioNombre, 'web_sucasa_api');
            }

            $estado = trim((string)($row['estado'] ?? ''));
            if ($estado === '') {
                $estado = 'Publico';
            }

            $stmtExiste->execute(['codigo' => $codigo]);
            $existe = (int)($stmtExiste->fetch()['id'] ?? 0) > 0;

            try {
                $stmtUpsert->execute([
                    'codigo_inmueble' => $codigo,
                    'cliente_id' => $clienteId > 0 ? $clienteId : null,
                    'cliente_identificacion' => $clienteIdentificacion !== '' ? $clienteIdentificacion : null,
                    'nombre' => $nombre,
                    'ciudad' => $ciudad !== '' ? $ciudad : null,
                    'barrio' => $barrio !== '' ? $barrio : null,
                    'direccion' => $direccion !== '' ? $direccion : null,
                    'tipo_activo' => $tipoActivo !== '' ? $tipoActivo : 'Inmueble',
                    'categoria' => $categoria,
                    'uso' => $uso,
                    'area_m2' => $areaM2,
                    'valor_comercial' => $valorComercial,
                    'valor_catastral' => $valorCatastral,
                    'canon_mensual' => $canonMensual,
                    'otros_ingresos_anuales' => 0.0,
                    'gastos_anuales' => $gastosAnuales,
                    'estado_ocupacional' => $estado,
                    'vacancia_pct' => 0.0,
                    'fuente' => 'web_sucasa_api',
                ]);
                $ok++;
                $codigosVigentes[] = $codigo;
                if ($existe) {
                    $actualizados++;
                } else {
                    $creados++;
                }
            } catch (Throwable $e) {
                $errores[] = 'Codigo ' . $codigo . ': ' . $e->getMessage();
            }
        }

        $codigosVigentes = array_values(array_unique($codigosVigentes));
        if ($totalFiltrados > 0) {
            if ($codigosVigentes === []) {
                $stmtDepuraAll = $this->db->prepare('DELETE FROM patrimonial_maestro_inmuebles WHERE fuente = :fuente');
                $stmtDepuraAll->execute(['fuente' => 'web_sucasa_api']);
                $depurados = (int)$stmtDepuraAll->rowCount();
            } else {
                $params = ['fuente' => 'web_sucasa_api'];
                $placeholders = [];
                foreach ($codigosVigentes as $idx => $cod) {
                    $key = ':cod' . $idx;
                    $placeholders[] = $key;
                    $params[$key] = $cod;
                }
                $sqlDepura = 'DELETE FROM patrimonial_maestro_inmuebles
                              WHERE fuente = :fuente
                                AND codigo_inmueble NOT IN (' . implode(', ', $placeholders) . ')';
                $stmtDepura = $this->db->prepare($sqlDepura);
                $stmtDepura->execute($params);
                $depurados = (int)$stmtDepura->rowCount();
            }
        }

        $this->registrarImportacion(
            'inmuebles_web',
            $endpoint,
            $totalFiltrados,
            $ok,
            count($errores),
            $errores,
            $usuarioId
        );

        return [
            'tipo' => 'inmuebles_web',
            'endpoint' => $endpoint,
            'total_api' => $totalApi,
            'total_filtrados' => $totalFiltrados,
            'ok' => $ok,
            'creados' => $creados,
            'actualizados' => $actualizados,
            'depurados' => $depurados,
            'error' => count($errores),
            'errores' => $errores,
        ];
    }

    public function sincronizarClientesDesdeWeb(int $usuarioId = 0, array $opciones = []): array
    {
        $endpoint = trim((string)($opciones['endpoint'] ?? 'https://sucasainmobiliaria.com.co/wp-json/jet-cct/inmuebles'));
        $timeout = max(10, min(120, (int)numero_seguro($opciones['timeout'] ?? 45)));

        if ($endpoint === '' || preg_match('/^https?:\/\//i', $endpoint) !== 1) {
            throw new RuntimeException('La URL de sincronizacion web de clientes no es valida.');
        }

        $json = $this->httpGetTexto($endpoint, $timeout);
        if ($json === null || trim($json) === '') {
            throw new RuntimeException('No fue posible leer datos de clientes desde la web.');
        }

        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            throw new RuntimeException('La respuesta de clientes web no tiene formato JSON valido.');
        }

        $registros = $this->extraerRegistrosApi($raw);
        if ($registros === []) {
            throw new RuntimeException('La API no devolvio registros para sincronizar clientes.');
        }

        $clientes = $this->extraerClientesDesdeRegistrosApi($registros);
        if ($clientes === []) {
            throw new RuntimeException('No se pudieron identificar clientes validos en la respuesta web.');
        }

        $stmtExiste = $this->db->prepare('SELECT id FROM patrimonial_maestro_clientes WHERE identificacion = :identificacion LIMIT 1');
        $stmtUpsert = $this->db->prepare('INSERT INTO patrimonial_maestro_clientes
            (codigo_cliente, nombre, identificacion, telefono, correo, tipo_cliente, fuente)
            VALUES
            (:codigo_cliente, :nombre, :identificacion, :telefono, :correo, :tipo_cliente, :fuente)
            ON DUPLICATE KEY UPDATE
                codigo_cliente = VALUES(codigo_cliente),
                nombre = VALUES(nombre),
                telefono = VALUES(telefono),
                correo = VALUES(correo),
                tipo_cliente = VALUES(tipo_cliente),
                fuente = VALUES(fuente)');

        $ok = 0;
        $creados = 0;
        $actualizados = 0;
        $errores = [];

        foreach ($clientes as $idx => $cliente) {
            $nombre = trim((string)($cliente['nombre'] ?? ''));
            $identificacion = trim((string)($cliente['identificacion'] ?? ''));
            if ($nombre === '' || $identificacion === '') {
                $errores[] = 'Cliente API ' . ($idx + 1) . ': nombre e identificacion son obligatorios.';
                continue;
            }

            $stmtExiste->execute(['identificacion' => $identificacion]);
            $existe = (int)($stmtExiste->fetch()['id'] ?? 0) > 0;

            try {
                $stmtUpsert->execute([
                    'codigo_cliente' => trim((string)($cliente['codigo_cliente'] ?? '')) !== '' ? trim((string)$cliente['codigo_cliente']) : null,
                    'nombre' => $nombre,
                    'identificacion' => $identificacion,
                    'telefono' => trim((string)($cliente['telefono'] ?? '')) !== '' ? trim((string)$cliente['telefono']) : null,
                    'correo' => trim((string)($cliente['correo'] ?? '')) !== '' ? trim((string)$cliente['correo']) : null,
                    'tipo_cliente' => trim((string)($cliente['tipo_cliente'] ?? '')) !== '' ? trim((string)$cliente['tipo_cliente']) : 'inversionista',
                    'fuente' => trim((string)($cliente['fuente'] ?? '')) !== '' ? trim((string)$cliente['fuente']) : 'web_sucasa_clientes',
                ]);
                $ok++;
                if ($existe) {
                    $actualizados++;
                } else {
                    $creados++;
                }
            } catch (Throwable $e) {
                $errores[] = 'Cliente ' . $identificacion . ': ' . $e->getMessage();
            }
        }

        $this->registrarImportacion(
            'clientes_web',
            $endpoint,
            count($clientes),
            $ok,
            count($errores),
            $errores,
            $usuarioId
        );

        return [
            'tipo' => 'clientes_web',
            'endpoint' => $endpoint,
            'total_api' => count($registros),
            'total_filtrados' => count($clientes),
            'ok' => $ok,
            'creados' => $creados,
            'actualizados' => $actualizados,
            'error' => count($errores),
            'errores' => $errores,
        ];
    }

    public function plantillaClientesCabeceras(): array
    {
        return ['codigo_cliente', 'nombre', 'identificacion', 'telefono', 'correo', 'tipo_cliente'];
    }

    public function plantillaClientesEjemplo(): array
    {
        return ['CLI-001', 'Maria Perez', '1012345678', '3001234567', 'maria@correo.com', 'propietario'];
    }

    public function plantillaInmueblesCabeceras(): array
    {
        return [
            'fuente_url',
            'modalidad_negocio',
            'codigo_inmueble',
            'nombre_inmueble',
            'tipo_inmueble',
            'categoria',
            'ciudad',
            'barrio_sector',
            'direccion',
            'estado_publicacion',
            'uso_objetivo',
            'habitaciones',
            'banos',
            'parqueaderos',
            'estrato',
            'piso',
            'antiguedad_anios',
            'area_m2',
            'area_construida_m2',
            'area_privada_m2',
            'area_terreno_m2',
            'valor_venta',
            'canon_mensual',
            'administracion_mensual',
            'total_mensual_publicado',
            'valor_catastral',
            'predial_anual',
            'seguros_anual',
            'mantenimiento_anual',
            'capex_anual',
            'otros_egresos_anual',
            'otros_ingresos_anuales',
            'gastos_anuales',
            'estado_ocupacional',
            'vacancia_pct',
            'propietario_identificacion',
            'propietario_nombre',
            'cliente_codigo',
            'descripcion_breve',
            'fecha_captura',
        ];
    }

    public function plantillaInmueblesEjemplo(): array
    {
        return [
            'https://sucasainmobiliaria.com.co/inmuebles/apartamento-para-arriendo-en-manzanillo-cartagena/',
            'arriendo_venta',
            'INM-1001',
            'Apartamento',
            'Residencial',
            'Cartagena',
            'Manzanillo',
            'Manzanillo del Mar',
            'Activo',
            'Mixto',
            '2',
            '2',
            '1',
            '4',
            '8',
            '6',
            '72',
            '72',
            '68',
            '0',
            '420000000',
            '2400000',
            '320000',
            '2720000',
            '250000000',
            '1250000',
            '980000',
            '2400000',
            '1200000',
            '650000',
            '0',
            '4800000',
            'Ocupado 100%',
            '0',
            '1012345678',
            'Carlos Perez',
            'CLI-001',
            'Apartamento con opcion arriendo/venta en zona de alta demanda.',
            date('Y-m-d'),
        ];
    }

    private function asegurarTablas(): void
    {
        if ($this->tablasVerificadas) {
            return;
        }
        $this->tablasVerificadas = true;

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_maestro_clientes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            codigo_cliente VARCHAR(60) NULL,
            nombre VARCHAR(180) NOT NULL,
            identificacion VARCHAR(60) NOT NULL,
            telefono VARCHAR(60) NULL,
            correo VARCHAR(180) NULL,
            tipo_cliente VARCHAR(40) NULL,
            fuente VARCHAR(80) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_patrimonial_maestro_clientes_identificacion (identificacion),
            KEY idx_patrimonial_maestro_clientes_codigo (codigo_cliente)
        ) ENGINE=InnoDB');

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_maestro_inmuebles (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            codigo_inmueble VARCHAR(80) NOT NULL,
            cliente_id INT UNSIGNED NULL,
            cliente_identificacion VARCHAR(60) NULL,
            nombre VARCHAR(220) NOT NULL,
            ciudad VARCHAR(120) NULL,
            barrio VARCHAR(120) NULL,
            direccion VARCHAR(255) NULL,
            tipo_activo VARCHAR(120) NULL,
            categoria VARCHAR(120) NULL,
            uso VARCHAR(120) NULL,
            area_m2 DECIMAL(12,2) NOT NULL DEFAULT 0,
            valor_comercial DECIMAL(18,2) NOT NULL DEFAULT 0,
            valor_catastral DECIMAL(18,2) NOT NULL DEFAULT 0,
            canon_mensual DECIMAL(18,2) NOT NULL DEFAULT 0,
            otros_ingresos_anuales DECIMAL(18,2) NOT NULL DEFAULT 0,
            gastos_anuales DECIMAL(18,2) NOT NULL DEFAULT 0,
            estado_ocupacional VARCHAR(100) NULL,
            vacancia_pct DECIMAL(10,4) NOT NULL DEFAULT 0,
            fuente VARCHAR(80) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_patrimonial_maestro_inmuebles_codigo (codigo_inmueble),
            KEY idx_patrimonial_maestro_inmuebles_cliente_id (cliente_id),
            CONSTRAINT fk_patrimonial_maestro_inmuebles_cliente
                FOREIGN KEY (cliente_id) REFERENCES patrimonial_maestro_clientes(id)
                ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB');

        $this->asegurarColumna(
            'patrimonial_maestro_inmuebles',
            'barrio',
            'VARCHAR(120) NULL AFTER ciudad'
        );

        $this->db->exec('CREATE TABLE IF NOT EXISTS patrimonial_maestro_importaciones (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            tipo VARCHAR(30) NOT NULL,
            archivo VARCHAR(255) NULL,
            filas_total INT NOT NULL DEFAULT 0,
            filas_ok INT NOT NULL DEFAULT 0,
            filas_error INT NOT NULL DEFAULT 0,
            detalle_error LONGTEXT NULL,
            usuario_id INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_patrimonial_maestro_importaciones_tipo_fecha (tipo, created_at)
        ) ENGINE=InnoDB');
    }

    private function leerCsv(array $archivo): array
    {
        $nombre = strtolower(trim((string)($archivo['name'] ?? '')));
        if ($nombre === '' || (!str_ends_with($nombre, '.csv') && !str_ends_with($nombre, '.txt'))) {
            throw new RuntimeException('El archivo debe ser CSV (si viene de Excel, usa "Guardar como CSV UTF-8").');
        }

        $rutaTmp = (string)($archivo['tmp_name'] ?? '');
        if ($rutaTmp === '' || !is_uploaded_file($rutaTmp)) {
            throw new RuntimeException('No se pudo leer el archivo cargado.');
        }

        $lineas = file($rutaTmp, FILE_IGNORE_NEW_LINES);
        if (!is_array($lineas) || $lineas === []) {
            throw new RuntimeException('El archivo CSV esta vacio.');
        }

        $lineaCabecera = '';
        foreach ($lineas as $linea) {
            $linea = trim((string)$linea);
            if ($linea !== '') {
                $lineaCabecera = $linea;
                break;
            }
        }
        if ($lineaCabecera === '') {
            throw new RuntimeException('No se encontro cabecera valida en el CSV.');
        }

        $delimitador = $this->detectarDelimitador($lineaCabecera);
        $fh = fopen($rutaTmp, 'rb');
        if ($fh === false) {
            throw new RuntimeException('No fue posible abrir el CSV.');
        }

        $cabeceras = [];
        $filas = [];
        while (($raw = fgetcsv($fh, 0, $delimitador)) !== false) {
            if (!is_array($raw)) {
                continue;
            }
            if ($cabeceras === []) {
                $cabeceras = $this->normalizarCabeceras($raw);
                continue;
            }
            $vacia = true;
            foreach ($raw as $v) {
                if (trim((string)$v) !== '') {
                    $vacia = false;
                    break;
                }
            }
            if ($vacia) {
                continue;
            }
            $fila = [];
            foreach ($cabeceras as $idx => $clave) {
                if ($clave === '') {
                    continue;
                }
                $fila[$clave] = isset($raw[$idx]) ? trim((string)$raw[$idx]) : '';
            }
            $filas[] = $fila;
        }
        fclose($fh);

        if ($cabeceras === [] || $filas === []) {
            throw new RuntimeException('El CSV debe incluir cabecera y al menos una fila de datos.');
        }

        return ['cabeceras' => $cabeceras, 'filas' => $filas];
    }

    private function detectarDelimitador(string $linea): string
    {
        $candidatos = [';', ',', "\t", '|'];
        $mejor = ';';
        $maxCols = 0;
        foreach ($candidatos as $cand) {
            $cols = str_getcsv($linea, $cand);
            $cantidad = is_array($cols) ? count($cols) : 0;
            if ($cantidad > $maxCols) {
                $maxCols = $cantidad;
                $mejor = $cand;
            }
        }
        return $mejor;
    }

    private function normalizarCabeceras(array $cabeceras): array
    {
        $resultado = [];
        foreach ($cabeceras as $col) {
            $resultado[] = $this->normalizarCabecera((string)$col);
        }
        return $resultado;
    }

    private function normalizarCabecera(string $texto): string
    {
        $texto = trim($texto);
        if (str_starts_with($texto, "\xEF\xBB\xBF")) {
            $texto = substr($texto, 3);
        }
        $txt = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        if ($txt === false) {
            $txt = $texto;
        }
        $txt = strtolower(trim($txt));
        $txt = preg_replace('/[^a-z0-9]+/', '_', $txt) ?? '';
        return trim($txt, '_');
    }

    private function valorFila(array $fila, array $candidatos): string
    {
        foreach ($candidatos as $cand) {
            $k = $this->normalizarCabecera((string)$cand);
            if ($k !== '' && array_key_exists($k, $fila)) {
                return trim((string)$fila[$k]);
            }
        }
        return '';
    }

    private function resolverClienteId(string $identificacion, string $codigo): int
    {
        if ($identificacion !== '') {
            $stmt = $this->db->prepare('SELECT id FROM patrimonial_maestro_clientes WHERE identificacion = :identificacion LIMIT 1');
            $stmt->execute(['identificacion' => $identificacion]);
            $id = (int)($stmt->fetch()['id'] ?? 0);
            if ($id > 0) {
                return $id;
            }
        }
        if ($codigo !== '') {
            $stmt = $this->db->prepare('SELECT id FROM patrimonial_maestro_clientes WHERE codigo_cliente = :codigo LIMIT 1');
            $stmt->execute(['codigo' => $codigo]);
            $id = (int)($stmt->fetch()['id'] ?? 0);
            if ($id > 0) {
                return $id;
            }
        }
        return 0;
    }

    private function resolverClienteIdConCreacion(string $identificacion, string $codigo, string $nombre, string $fuente = 'csv_excel'): int
    {
        $id = $this->resolverClienteId($identificacion, $codigo);
        if ($id > 0) {
            return $id;
        }
        if ($identificacion === '' || $nombre === '') {
            return 0;
        }

        try {
            $stmtIns = $this->db->prepare('INSERT INTO patrimonial_maestro_clientes
                (codigo_cliente, nombre, identificacion, tipo_cliente, fuente)
                VALUES (:codigo_cliente, :nombre, :identificacion, :tipo_cliente, :fuente)');
            $stmtIns->execute([
                'codigo_cliente' => $codigo !== '' ? $codigo : null,
                'nombre' => $nombre,
                'identificacion' => $identificacion,
                'tipo_cliente' => 'propietario',
                'fuente' => $fuente !== '' ? $fuente : 'csv_excel',
            ]);
        } catch (Throwable $e) {
            // Si hay carrera o duplicado, intentamos resolver nuevamente por identificacion/codigo.
        }
        return $this->resolverClienteId($identificacion, $codigo);
    }

    private function extraerClientesDesdeRegistrosApi(array $registros): array
    {
        $clientes = [];

        $agregar = function (array $cliente) use (&$clientes): void {
            $identificacion = trim((string)($cliente['identificacion'] ?? ''));
            $nombre = trim((string)($cliente['nombre'] ?? ''));
            if ($identificacion === '' || $nombre === '') {
                return;
            }
            if (!isset($clientes[$identificacion])) {
                $clientes[$identificacion] = $cliente;
                return;
            }

            $actual = $clientes[$identificacion];
            foreach (['codigo_cliente', 'telefono', 'correo', 'tipo_cliente', 'fuente'] as $campo) {
                $nuevo = trim((string)($cliente[$campo] ?? ''));
                $viejo = trim((string)($actual[$campo] ?? ''));
                if ($viejo === '' && $nuevo !== '') {
                    $actual[$campo] = $nuevo;
                }
            }
            if (trim((string)($actual['nombre'] ?? '')) === '' && $nombre !== '') {
                $actual['nombre'] = $nombre;
            }
            $clientes[$identificacion] = $actual;
        };

        foreach ($registros as $row) {
            if (!is_array($row)) {
                continue;
            }

            // 1) Registros de cliente directos (cuando exista endpoint dedicado).
            $nombreDirecto = $this->valorApi($row, ['nombre', 'nombre_completo', 'nombre_cliente', 'cliente', 'full_name']);
            $identificacionDirecta = $this->valorApi($row, ['identificacion', 'documento', 'cedula', 'nit', 'numero_documento']);
            $codigoDirecto = $this->valorApi($row, ['codigo_cliente', 'cliente_codigo', 'codigo', 'codigo_externo']);
            if ($identificacionDirecta === '' && $nombreDirecto !== '') {
                $idInterno = $this->valorApi($row, ['id_cliente', '_ID', 'id']);
                if ($idInterno !== '') {
                    $identificacionDirecta = 'WEB-CLI-' . $this->limpiarIdentificador($idInterno);
                }
            }
            if ($nombreDirecto !== '' && $identificacionDirecta !== '') {
                $agregar([
                    'codigo_cliente' => $codigoDirecto !== '' ? $codigoDirecto : $identificacionDirecta,
                    'nombre' => $nombreDirecto,
                    'identificacion' => $identificacionDirecta,
                    'telefono' => $this->valorApi($row, ['telefono', 'celular', 'movil', 'telefono_cliente']),
                    'correo' => $this->valorApi($row, ['correo', 'email', 'mail', 'correo_cliente']),
                    'tipo_cliente' => strtolower(trim((string)($this->valorApi($row, ['tipo_cliente', 'tipo', 'segmento']) ?: 'inversionista'))),
                    'fuente' => 'web_sucasa_clientes',
                ]);
            }

            // 2) Propietario proveniente de inmuebles web.
            $nombrePropietario = $this->valorApi($row, ['propietario', 'propietario_nombre', 'nombre_propietario']);
            $idPropietario = $this->valorApi($row, ['id_propietario', 'propietario_id']);
            if ($nombrePropietario !== '' || $idPropietario !== '') {
                $identProp = $idPropietario !== ''
                    ? 'WEB-PROP-' . $this->limpiarIdentificador($idPropietario)
                    : 'WEB-PROP-NOM-' . substr(sha1(strtolower($nombrePropietario)), 0, 16);
                $nombreFinal = $nombrePropietario !== '' ? $nombrePropietario : ('Propietario #' . $this->limpiarIdentificador($idPropietario));
                $agregar([
                    'codigo_cliente' => $identProp,
                    'nombre' => $nombreFinal,
                    'identificacion' => $identProp,
                    'telefono' => $this->valorApi($row, ['telefono_propietario', 'celular_propietario', 'telefono', 'celular']),
                    'correo' => $this->valorApi($row, ['correo_propietario', 'email_propietario', 'correo', 'email']),
                    'tipo_cliente' => 'propietario',
                    'fuente' => 'web_sucasa_propietario',
                ]);
            }

            // 3) Arrendatario (si existe en la fuente).
            $nombreArrendatario = $this->valorApi($row, ['arrendatario', 'arrendatario_nombre', 'nombre_arrendatario']);
            $idArrendatario = $this->valorApi($row, ['id_arrendatario', 'arrendatario_id']);
            if ($nombreArrendatario !== '' || $idArrendatario !== '') {
                $identArr = $idArrendatario !== ''
                    ? 'WEB-ARR-' . $this->limpiarIdentificador($idArrendatario)
                    : 'WEB-ARR-NOM-' . substr(sha1(strtolower($nombreArrendatario)), 0, 16);
                $nombreArrFinal = $nombreArrendatario !== '' ? $nombreArrendatario : ('Arrendatario #' . $this->limpiarIdentificador($idArrendatario));
                $agregar([
                    'codigo_cliente' => $identArr,
                    'nombre' => $nombreArrFinal,
                    'identificacion' => $identArr,
                    'telefono' => $this->valorApi($row, ['telefono_arrendatario', 'celular_arrendatario', 'telefono', 'celular']),
                    'correo' => $this->valorApi($row, ['correo_arrendatario', 'email_arrendatario', 'correo', 'email']),
                    'tipo_cliente' => 'arrendatario',
                    'fuente' => 'web_sucasa_arrendatario',
                ]);
            }
        }

        return array_values($clientes);
    }

    private function valorApi(array $fila, array $candidatos): string
    {
        foreach ($candidatos as $cand) {
            if (!array_key_exists($cand, $fila)) {
                continue;
            }
            $raw = $fila[$cand];
            if (is_array($raw)) {
                $raw = implode(' ', array_map(static fn ($v): string => trim((string)$v), $raw));
            }
            $valor = trim((string)$raw);
            if ($valor !== '') {
                return $valor;
            }
        }
        return '';
    }

    private function limpiarIdentificador(string $valor): string
    {
        $limpio = preg_replace('/[^A-Za-z0-9_-]+/', '', trim($valor)) ?? '';
        return $limpio !== '' ? $limpio : '0';
    }

    private function normalizarModalidadNegocio(string $valor): string
    {
        $v = strtolower(trim($valor));
        if ($v === '') {
            return 'arriendo_venta';
        }
        $v = str_replace([' ', '-'], '_', $v);
        $tieneArriendo = str_contains($v, 'arriendo') || str_contains($v, 'arrendamiento') || str_contains($v, 'renta');
        $tieneVenta = str_contains($v, 'venta');
        if ($tieneArriendo && $tieneVenta) {
            return 'arriendo_venta';
        }
        if ($tieneArriendo) {
            return 'arriendo';
        }
        if ($tieneVenta) {
            return 'venta';
        }
        if (in_array($v, ['mixto', 'arriendo_venta'], true)) {
            return 'arriendo_venta';
        }
        return 'arriendo_venta';
    }

    private function registrarImportacion(string $tipo, string $archivo, int $total, int $ok, int $error, array $errores, int $usuarioId): void
    {
        $stmt = $this->db->prepare('INSERT INTO patrimonial_maestro_importaciones
            (tipo, archivo, filas_total, filas_ok, filas_error, detalle_error, usuario_id)
            VALUES (:tipo, :archivo, :filas_total, :filas_ok, :filas_error, :detalle_error, :usuario_id)');
        $stmt->execute([
            'tipo' => $tipo,
            'archivo' => $archivo,
            'filas_total' => $total,
            'filas_ok' => $ok,
            'filas_error' => $error,
            'detalle_error' => $errores !== [] ? json_encode($errores, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'usuario_id' => $usuarioId,
        ]);
    }

    private function extraerRegistrosApi(array $raw): array
    {
        if ($this->esLista($raw)) {
            return $raw;
        }
        if (isset($raw['data']) && is_array($raw['data']) && $this->esLista($raw['data'])) {
            return $raw['data'];
        }
        if (isset($raw['items']) && is_array($raw['items']) && $this->esLista($raw['items'])) {
            return $raw['items'];
        }
        return [];
    }

    private function esLista(array $arr): bool
    {
        $i = 0;
        foreach ($arr as $k => $_) {
            if ($k !== $i) {
                return false;
            }
            $i++;
        }
        return true;
    }

    private function registroEsArriendoVenta(array $row): bool
    {
        $tipoNegocio = strtolower(trim((string)($row['tipo_negocio'] ?? '')));
        $modalidad = $this->normalizarModalidadNegocio($tipoNegocio);
        if ($modalidad !== 'arriendo_venta') {
            return false;
        }

        $status = strtolower(trim((string)($row['cct_status'] ?? 'publish')));
        if ($status !== '' && $status !== 'publish') {
            return false;
        }

        $estado = $this->normalizarTexto((string)($row['estado'] ?? ''));
        if ($estado !== 'publico') {
            return false;
        }

        return true;
    }

    private function normalizarTexto(string $txt): string
    {
        $tmp = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $txt);
        if ($tmp === false) {
            $tmp = $txt;
        }
        $tmp = strtolower(trim($tmp));
        $tmp = preg_replace('/\s+/', ' ', $tmp) ?? '';
        return $tmp;
    }

    private function asegurarColumna(string $tabla, string $columna, string $definicionSql): void
    {
        $sql = 'SELECT COUNT(*) AS total
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :tabla
                  AND COLUMN_NAME = :columna';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tabla' => $tabla, 'columna' => $columna]);
        $existe = (int)($stmt->fetch()['total'] ?? 0) > 0;
        if ($existe) {
            return;
        }
        $this->db->exec('ALTER TABLE ' . $tabla . ' ADD COLUMN ' . $columna . ' ' . $definicionSql);
    }

    private function httpGetTexto(string $url, int $timeoutSegundos): ?string
    {
        $timeout = max(5, min(120, $timeoutSegundos));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_TIMEOUT => $timeout,
                    CURLOPT_CONNECTTIMEOUT => min(20, $timeout),
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_USERAGENT => 'INVERSKC-PatrimonialSync/1.0',
                ]);
                $resp = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_close($ch);
                if (is_string($resp) && $resp !== '' && $httpCode >= 200 && $httpCode < 400) {
                    return $resp;
                }
            }
        }

        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'ignore_errors' => true,
                'method' => 'GET',
                'header' => "User-Agent: INVERSKC-PatrimonialSync/1.0\r\n",
            ],
        ]);
        try {
            $raw = @file_get_contents($url, false, $ctx);
        } catch (Throwable) {
            return null;
        }
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        return $raw;
    }
}
