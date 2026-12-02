
<?php
$dash = $dashboard ?? [];
$credito = $creditoSeleccionado ?? null;
$sim = $simulacionActual['resultado'] ?? null;
$simVisual = is_array($simulacionVisual ?? null) ? $simulacionVisual : (is_array($sim) ? $sim : null);
$simVisualFuente = (string)($simulacionVisualFuente ?? (is_array($sim) ? 'simulada' : 'referencia'));
$simEntradas = $simulacionActual['entradas'] ?? [];
$simCuotas = (is_array($simVisual) && is_array($simVisual['cuotas'] ?? null)) ? $simVisual['cuotas'] : [];

$rolActualCredito = strtolower((string)($rolUsuario ?? 'analista'));
$esAdminCredito = $rolActualCredito === 'administrador';
$tasaRefActual = $tasaVigente ?? [];
$historialTasas = $historialTasas ?? [];
$estadoSyncTasa = $estadoSincronizacionTasa ?? [];

$tasaCorrienteRef = (float)($tasaRefActual['tasa_corriente'] ?? ($valoresDefecto['tasa_corriente'] ?? 24));
$tasaMoraRef = (float)($tasaRefActual['tasa_mora'] ?? ($valoresDefecto['tasa_mora'] ?? 36));
$numeroResolucionRef = (string)($tasaRefActual['numero_resolucion'] ?? ($valoresDefecto['numero_resolucion_tasa'] ?? 'Pendiente por parametrizar'));
$fechaActualizacionRef = (string)($tasaRefActual['fecha_actualizacion'] ?? ($valoresDefecto['fecha_actualizacion_tasa'] ?? date('Y-m-d')));
$fechaResolucionRef = (string)($tasaRefActual['fecha_resolucion'] ?? $fechaActualizacionRef);
$entidadFuenteRef = (string)($tasaRefActual['entidad_fuente'] ?? 'Banco de la Republica (referencia) / SFC (resolucion vigente)');
$lineaProductoDefault = (string)($valoresDefecto['linea_producto'] ?? 'traslado_propietarios');

$menuCreditoVista = strtolower(trim((string)($menuCreditoVista ?? ($_GET['menu_credito'] ?? 'credito'))));
if (!in_array($menuCreditoVista, ['clientes', 'credito', 'cartera'], true)) {
    $menuCreditoVista = 'credito';
}

$clienteSeleccionadoId = (int)($clienteSeleccionadoId ?? 0);
$clienteSeleccionado = $clienteSeleccionado ?? null;
$clientesCatalogo = $clientesCatalogo ?? ($clientes ?? []);
$clientesListado = $clientesCatalogo;
if ($clienteSeleccionadoId > 0) {
    $clientesListado = array_values(array_filter(
        $clientesListado,
        static fn(array $cli): bool => (int)($cli['id'] ?? 0) === $clienteSeleccionadoId
    ));
}
$pagosCliente = $pagosCliente ?? [];
$codeudoresCliente = is_array($codeudoresCliente ?? null) ? $codeudoresCliente : [];
$codeudoresPorCliente = is_array($codeudoresPorCliente ?? null) ? $codeudoresPorCliente : [];
$cuposPorCliente = is_array($cuposPorCliente ?? null) ? $cuposPorCliente : [];
$cupoCliente = is_array($cupoCliente ?? null) ? $cupoCliente : null;

$comparativoSistemasData = is_array($comparativoSistemas ?? null) ? $comparativoSistemas : [];
$comparativoItems = is_array($comparativoSistemasData['items'] ?? null) ? $comparativoSistemasData['items'] : [];
$sistemaComparativoActivo = strtolower(trim((string)($sistemaComparativoSeleccionado ?? 'frances')));
$parametrosComparativoData = is_array($parametrosComparativo ?? null) ? $parametrosComparativo : [];

$catalogosCreditoData = is_array($catalogosCredito ?? null) ? $catalogosCredito : [];
$tiposCreditoCatalogo = is_array($catalogosCreditoData['tipos_credito'] ?? null) ? $catalogosCreditoData['tipos_credito'] : [];
$lineasFnbCatalogo = is_array($catalogosCreditoData['lineas_fnb'] ?? null) ? $catalogosCreditoData['lineas_fnb'] : [];
$riesgosCatalogo = is_array($catalogosCreditoData['riesgos'] ?? null) ? $catalogosCreditoData['riesgos'] : [];
$estadosInicialesCatalogo = is_array($catalogosCreditoData['estados_iniciales'] ?? null) ? $catalogosCreditoData['estados_iniciales'] : [];
$estadosOperacionCatalogo = is_array($catalogosCreditoData['estados_operacion'] ?? null) ? $catalogosCreditoData['estados_operacion'] : [];
$periodicidadesCatalogo = is_array($catalogosCreditoData['periodicidades'] ?? null) ? $catalogosCreditoData['periodicidades'] : [];
$sistemasCatalogo = is_array($catalogosCreditoData['sistemas'] ?? null) ? $catalogosCreditoData['sistemas'] : [];
$tiposPagoCatalogo = is_array($catalogosCreditoData['tipos_pago'] ?? null) ? $catalogosCreditoData['tipos_pago'] : [];
$tiposAbonoCatalogo = is_array($catalogosCreditoData['tipos_abono'] ?? null) ? $catalogosCreditoData['tipos_abono'] : [];
$recalculoCatalogo = is_array($catalogosCreditoData['recalculo'] ?? null) ? $catalogosCreditoData['recalculo'] : [];
$baseEstrategicaItems = is_array($catalogosCreditoData['base_estrategica'] ?? null) ? $catalogosCreditoData['base_estrategica'] : [];
$modalidadesRefinanciacionCatalogo = is_array($catalogosCreditoData['modalidades_refinanciacion'] ?? null) ? $catalogosCreditoData['modalidades_refinanciacion'] : [];
$academiaRefinanciacionItems = is_array($catalogosCreditoData['academia_refinanciacion'] ?? null) ? $catalogosCreditoData['academia_refinanciacion'] : [];
$modalidadesCompraCarteraCatalogo = is_array($catalogosCreditoData['modalidades_compra_cartera'] ?? null) ? $catalogosCreditoData['modalidades_compra_cartera'] : [];
$academiaCompraCarteraItems = is_array($catalogosCreditoData['academia_compra_cartera'] ?? null) ? $catalogosCreditoData['academia_compra_cartera'] : [];
$politicaCupoPropietario = is_array($catalogosCreditoData['cupo_propietario'] ?? null) ? $catalogosCreditoData['cupo_propietario'] : ['habilitado' => false];
if (empty($modalidadesRefinanciacionCatalogo)) {
    $modalidadesRefinanciacionCatalogo = [[
         'value' => 'recoge_y_gira_diferencia',
         'label' => 'Nuevo credito que recoge saldo y gira diferencia',
         'modo_monto' => 'saldo_mas_adicional',
         'permite_adicional' => true,
         'permite_abono' => false,
         'permite_gracia' => false,
         'requiere_codeudor' => false,
         'descripcion' => 'Cancela el credito vigente y permite girar valor adicional al cliente.',
     ]];
 }
if (empty($modalidadesCompraCarteraCatalogo)) {
    $modalidadesCompraCarteraCatalogo = [[
        'value' => 'compra_saldo_mas_giro',
        'label' => 'Compra de saldo + giro diferencial',
        'permite_descuento' => true,
        'permite_giro_cliente' => true,
        'requiere_codeudor' => false,
        'requiere_cupo' => true,
        'descripcion' => 'Cancela obligacion externa y permite giro adicional al cliente.',
    ]];
}
$modalidadRefinanciacionDefault = strtolower((string)($valoresDefecto['modalidad_refinanciacion'] ?? ''));
if ($modalidadRefinanciacionDefault === '' && !empty($modalidadesRefinanciacionCatalogo)) {
    $modalidadRefinanciacionDefault = strtolower((string)($modalidadesRefinanciacionCatalogo[0]['value'] ?? ''));
}
$modalidadCompraCarteraDefault = strtolower((string)($valoresDefecto['modalidad_compra_cartera'] ?? ''));
if ($modalidadCompraCarteraDefault === '' && !empty($modalidadesCompraCarteraCatalogo)) {
    $modalidadCompraCarteraDefault = strtolower((string)($modalidadesCompraCarteraCatalogo[0]['value'] ?? ''));
}

$lineasFnbCatalogoJson = json_encode($lineasFnbCatalogo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (!is_string($lineasFnbCatalogoJson)) {
    $lineasFnbCatalogoJson = '[]';
}

$modalidadesRefinanciacionJson = json_encode($modalidadesRefinanciacionCatalogo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (!is_string($modalidadesRefinanciacionJson)) {
    $modalidadesRefinanciacionJson = '[]';
}
$modalidadesCompraCarteraJson = json_encode($modalidadesCompraCarteraCatalogo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (!is_string($modalidadesCompraCarteraJson)) {
    $modalidadesCompraCarteraJson = '[]';
}


$nombreSistemaComparativo = static function (string $codigo) use ($sistemasCatalogo): string {
    $codigoNormal = strtolower(trim($codigo));
    foreach ($sistemasCatalogo as $item) {
        if (strtolower((string)($item['value'] ?? '')) === $codigoNormal) {
            return (string)($item['label'] ?? ucfirst($codigoNormal));
        }
    }
    return ucfirst($codigoNormal !== '' ? $codigoNormal : 'frances');
};

$formatoPorcentaje = static function (mixed $valor): string {
    return number_format((float)$valor, 2, ',', '.') . '%';
};

$rutaCreditoContexto = static function (array $extra = []) use ($menuCreditoVista, $clienteSeleccionadoId): string {
    $base = ['menu_credito' => $menuCreditoVista];
    if ($clienteSeleccionadoId > 0) {
        $base['cliente_id'] = $clienteSeleccionadoId;
    }

    return ruta_url('credito-privado', array_merge($base, $extra));
};

$inputsContexto = static function (string $hoja, string $menu, int $clienteId): string {
    $html = '<input type="hidden" name="menu_credito" value="' . e($menu) . '">';
    $html .= '<input type="hidden" name="hoja_credito" value="' . e($hoja) . '">';
    if ($clienteId > 0) {
        $html .= '<input type="hidden" name="cliente_id_contexto" value="' . e((string)$clienteId) . '">';
    }
    return $html;
};

$hojasMenu = [
    'clientes' => [
        ['hoja' => 'solicitud', 'texto' => '1. Dashboard cliente'],
        ['hoja' => 'base', 'texto' => '2. Registro y ficha'],
        ['hoja' => 'operacion', 'texto' => '3. Creditos'],
        ['hoja' => 'cartera', 'texto' => '4. Cartera'],
        ['hoja' => 'recaudo', 'texto' => '5. Recaudo'],
    ],
    'credito' => [
        ['hoja' => 'base', 'texto' => '1. Base FNB y tasa'],
        ['hoja' => 'solicitud', 'texto' => '2. Solicitud'],
        ['hoja' => 'simulacion', 'texto' => '3. Simulacion'],
        ['hoja' => 'operacion', 'texto' => '4. Operacion y documentos'],
    ],
    'cartera' => [
        ['hoja' => 'cartera', 'texto' => '1. Cartera del cliente'],
        ['hoja' => 'recaudo', 'texto' => '2. Facturacion y recaudo'],
    ],
];

$botonesHojas = $hojasMenu[$menuCreditoVista] ?? $hojasMenu['credito'];
$hojasDisponiblesMenu = array_map(static fn(array $btn): string => (string)($btn['hoja'] ?? ''), $botonesHojas);
$hojaCreditoActual = strtolower(trim((string)($_GET['hoja_credito'] ?? '')));
if ($hojaCreditoActual === '' || !in_array($hojaCreditoActual, $hojasDisponiblesMenu, true)) {
    $hojaCreditoActual = $hojasDisponiblesMenu[0] ?? 'solicitud';
}

$contextoDashboardTitulo = $clienteSeleccionado
    ? 'Dashboard ejecutivo de ' . (string)($clienteSeleccionado['nombre_completo'] ?? 'cliente')
    : 'Dashboard consolidado de clientes';
$proximoVencimientoDash = trim((string)($dash['proximo_vencimiento'] ?? ''));

$carteraClienteResumen = null;
if ($clienteSeleccionadoId > 0) {
    foreach ($controlCartera ?? [] as $filaCartera) {
        if ((int)($filaCartera['cliente_id'] ?? 0) === $clienteSeleccionadoId) {
            $carteraClienteResumen = $filaCartera;
            break;
        }
    }
}

$integridadDoc = is_array($integridadDocumental ?? null) ? $integridadDocumental : null;
$semaforoDoc = strtolower(trim((string)($integridadDoc['semaforo'] ?? '')));
$badgeSemaforoDoc = match ($semaforoDoc) {
    'verde' => 'success',
    'amarillo' => 'warning',
    'rojo' => 'danger',
    default => 'secondary',
};
$alertSemaforoDoc = match ($semaforoDoc) {
    'verde' => 'success',
    'amarillo' => 'warning',
    'rojo' => 'danger',
    default => 'light',
};
$estadoDocTexto = $semaforoDoc !== '' ? strtoupper($semaforoDoc) : 'SIN EXPEDIENTE';

$estadoCreditoTexto = 'Sin credito';
$estadoCreditoBadge = 'secondary';
if ($credito) {
    $estadoCreditoActual = strtolower(trim((string)($credito['estado'] ?? 'en_estudio')));
    $estadoCreditoTexto = ucfirst(str_replace('_', ' ', $estadoCreditoActual));
    $estadoCreditoBadge = match ($estadoCreditoActual) {
        'desembolsado', 'aprobado' => 'success',
        'rechazado', 'cancelado' => 'danger',
        default => 'warning',
    };
}

$clienteContextoCotizacion = $clienteSeleccionadoId;
if ($clienteContextoCotizacion <= 0) {
    $clienteContextoCotizacion = (int)($simEntradas['cliente_id'] ?? 0);
}

$parametrosCotizacion = [];
if ($clienteContextoCotizacion > 0) {
    $parametrosCotizacion['cliente_id'] = $clienteContextoCotizacion;
}
if ($credito) {
    $parametrosCotizacion['credito_id'] = (int)($credito['id'] ?? 0);
}

$puedeGenerarCotizacion = $clienteContextoCotizacion > 0 && ($credito !== null || $sim !== null);
$rutaCotizacionContexto = ruta_url('cotizacion-credito', $parametrosCotizacion);
$rutaConfiguracionCotizacion = ruta_url('config-creditos');
$faltantesDoc = count((array)($integridadDoc['faltantes'] ?? []));
$pendientesDoc = count((array)($integridadDoc['pendientes_revision'] ?? []));

$simulacionDisponible = is_array($sim) && !empty($sim);
$creditoDisponible = is_array($credito) && !empty($credito);
$tipoOperacionFlujoCodigo = strtolower(trim((string)($credito['tipo_credito'] ?? ($simEntradas['tipo_credito'] ?? 'nuevo'))));
if (!in_array($tipoOperacionFlujoCodigo, ['nuevo', 'refinanciacion', 'compra_cartera'], true)) {
    $tipoOperacionFlujoCodigo = 'nuevo';
}
$tipoOperacionFlujoLabel = match ($tipoOperacionFlujoCodigo) {
    'refinanciacion' => 'Refinanciacion',
    'compra_cartera' => 'Compra de cartera',
    default => 'Nuevo',
};

$paso1Completo = $clienteSeleccionadoId > 0;
$paso2Completo = $paso1Completo && ($simulacionDisponible || $creditoDisponible);
$paso3Completo = $paso1Completo && $creditoDisponible;
$paso4Bloqueado = !$paso3Completo;
$paso4Completo = $paso3Completo && $integridadDoc && $faltantesDoc === 0 && $pendientesDoc === 0;
$paso4EnProceso = $paso3Completo && $integridadDoc && !$paso4Completo;
$paso5Completo = $paso2Completo && $puedeGenerarCotizacion;

$pasoActualFlujo = 1;
if ($paso1Completo && !$paso2Completo) {
    $pasoActualFlujo = 2;
} elseif ($paso2Completo && !$paso3Completo) {
    $pasoActualFlujo = 3;
} elseif ($paso3Completo && !$paso4Completo) {
    $pasoActualFlujo = 4;
} elseif ($paso4Completo) {
    $pasoActualFlujo = 5;
}

$resolverEstadoTimeline = static function (int $pasoNumero, int $pasoActual): string {
    if ($pasoNumero < $pasoActual) {
        return 'done';
    }
    if ($pasoNumero === $pasoActual) {
        return 'active';
    }

    return 'blocked';
};

$rutaPaso1Timeline = $rutaCreditoContexto(['hoja_credito' => 'solicitud']) . '#panel-contexto-cliente';
$rutaPaso2Timeline = $rutaCreditoContexto(['hoja_credito' => 'solicitud', 'cliente_id' => $clienteSeleccionadoId]) . '#panel-solicitud-credito';
$rutaPaso3Timeline = $rutaPaso2Timeline;
$rutaPaso4Timeline = $credito ? ruta_url('control-documental-pagare', ['hoja' => 'crear', 'credito_id' => (int)($credito['id'] ?? 0)]) : '';
$rutaPaso5Timeline = $puedeGenerarCotizacion ? $rutaCotizacionContexto : '';

$timelineFlujo = [
    [
        'numero' => 1,
        'titulo' => 'Cliente en contexto',
        'detalle' => $paso1Completo ? 'Listo' : 'Seleccionar cliente',
        'estado' => $resolverEstadoTimeline(1, $pasoActualFlujo),
        'url' => $rutaPaso1Timeline,
        'clickable' => true,
        'tooltip' => 'Ir al contexto de cliente',
    ],
    [
        'numero' => 2,
        'titulo' => 'Simulacion financiera',
        'detalle' => !$paso1Completo ? 'Esperando paso 1' : ($paso2Completo ? 'Calculada' : ('Simular ' . $tipoOperacionFlujoLabel)),
        'estado' => $resolverEstadoTimeline(2, $pasoActualFlujo),
        'url' => $rutaPaso2Timeline,
        'clickable' => $paso1Completo,
        'tooltip' => $paso1Completo ? ('Ir a simulacion de ' . $tipoOperacionFlujoLabel) : 'Primero selecciona cliente',
    ],
    [
        'numero' => 3,
        'titulo' => 'Solicitud de credito',
        'detalle' => !$paso2Completo ? 'Esperando paso 2' : ($paso3Completo ? 'Creada' : 'Guardar solicitud'),
        'estado' => $resolverEstadoTimeline(3, $pasoActualFlujo),
        'url' => $rutaPaso3Timeline,
        'clickable' => $paso2Completo,
        'tooltip' => $paso2Completo ? 'Ir a solicitud de credito' : 'Primero calcula simulacion',
    ],
    [
        'numero' => 4,
        'titulo' => 'Control documental',
        'detalle' => $paso4Bloqueado
            ? 'Esperando paso 3'
            : ($paso4Completo ? 'Completo' : ($paso4EnProceso ? 'En proceso' : 'Crear expediente')),
        'estado' => $resolverEstadoTimeline(4, $pasoActualFlujo),
        'url' => $rutaPaso4Timeline,
        'clickable' => $paso3Completo && $rutaPaso4Timeline !== '',
        'tooltip' => $paso3Completo ? 'Ir a control documental' : 'Primero guarda la solicitud',
    ],
    [
        'numero' => 5,
        'titulo' => 'Salida comercial',
        'detalle' => !$paso4Completo ? 'Pendiente expediente' : ($paso5Completo ? 'Cotizacion lista' : 'Generar cotizacion'),
        'estado' => $resolverEstadoTimeline(5, $pasoActualFlujo),
        'url' => $rutaPaso5Timeline,
        'clickable' => $paso4Completo && $rutaPaso5Timeline !== '',
        'new_tab' => true,
        'tooltip' => $paso4Completo ? 'Abrir cotizacion/PDF' : 'Completa expediente documental',
    ],
];
?>

<section class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h6 mb-1"><?= e($contextoDashboardTitulo) ?></h2>
        <p class="small text-secondary mb-0"><?= $clienteSeleccionado ? 'Visualizacion individual del cliente filtrado.' : 'Visualizacion global de toda la cartera de clientes.' ?></p>
    </div>
    <span class="badge text-bg-light border"><?= e($clienteSeleccionado ? 'Contexto individual' : 'Contexto general') ?></span>
</section>

<section class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="metric-card h-100">
            <p class="metric-title">Creditos activos</p>
            <h3 class="metric-value"><?= e((string)($dash['creditos_activos'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="metric-card h-100">
            <p class="metric-title">Cartera total</p>
            <h3 class="metric-value"><?= e(formato_moneda($dash['cartera_total'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="metric-card h-100">
            <p class="metric-title">Cartera vencida</p>
            <h3 class="metric-value text-danger"><?= e(formato_moneda($dash['cartera_vencida'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="metric-card h-100">
            <p class="metric-title">Intereses causados</p>
            <h3 class="metric-value"><?= e(formato_moneda($dash['intereses_causados'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="metric-card h-100">
            <p class="metric-title">Recaudo del mes</p>
            <h3 class="metric-value text-success"><?= e(formato_moneda($dash['recaudo_mes'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="metric-card h-100">
            <p class="metric-title">Mora total</p>
            <h3 class="metric-value text-warning"><?= e(formato_moneda($dash['mora_total'] ?? 0)) ?></h3>
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4" id="panel-contexto-cliente">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2 align-items-end">
            <form method="GET" action="index.php" class="row g-2 flex-grow-1 align-items-end">
                <input type="hidden" name="ruta" value="credito-privado">
                <input type="hidden" name="menu_credito" value="<?= e($menuCreditoVista) ?>">
                <input type="hidden" name="hoja_credito" value="<?= e($hojaCreditoActual) ?>">
                <div class="col-12 col-lg-8">
                    <label class="form-label mb-1">Contexto de cliente</label>
                    <select class="form-select" name="cliente_id">
                        <option value="0">Todos los clientes</option>
                        <?php foreach ($clientesCatalogo as $cli): ?>
                            <?php $idCli = (int)($cli['id'] ?? 0); ?>
                            <option value="<?= e((string)$idCli) ?>" <?= $clienteSeleccionadoId === $idCli ? 'selected' : '' ?>>
                                <?= e((string)($cli['nombre_completo'] ?? '')) ?> - <?= e((string)($cli['identificacion'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-lg-4 d-grid">
                    <button type="submit" class="btn btn-outline-primary">Aplicar contexto</button>
                </div>
            </form>
        </div>

        <?php if ($clienteSeleccionado): ?>
            <div class="alert alert-light border mt-3 mb-0 small">
                <strong>Cliente seleccionado:</strong> <?= e((string)($clienteSeleccionado['nombre_completo'] ?? '')) ?>
                | <strong>Tipo:</strong> <?= e(ucfirst((string)($clienteSeleccionado['tipo_cliente'] ?? ''))) ?>
                | <strong>ID:</strong> <?= e((string)($clienteSeleccionado['identificacion'] ?? '-')) ?>
                | <strong>Contacto:</strong> <?= e((string)($clienteSeleccionado['telefono'] ?? '-')) ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2" id="hojas-credito-nav">
            <?php foreach ($botonesHojas as $index => $btn): ?>
                <button type="button" class="btn btn-sm <?= $index === 0 ? 'btn-primary active' : 'btn-outline-primary' ?> js-hoja-credito" data-hoja="<?= e((string)$btn['hoja']) ?>">
                    <?= e((string)$btn['texto']) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <p class="small text-secondary mb-0 mt-2">Navega por hojas para trabajar cada etapa sin mezclar contenido.</p>
    </div>
</section>
<?php if ($menuCreditoVista !== 'cartera'): ?>
<section class="card border-0 shadow-sm mb-4" data-hoja-credito="<?= e($menuCreditoVista === 'clientes' ? 'solicitud' : 'solicitud,simulacion,operacion') ?>">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h3 class="h6 mb-1">Flujo ejecutivo del cliente</h3>
            <p class="small text-secondary mb-0">Seguimiento secuencial de punta a punta para cotizar, aprobar y formalizar sin perder contexto.</p>
            <span class="badge text-bg-light border mt-2">Producto activo: <?= e($tipoOperacionFlujoLabel) ?></span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($pasoActualFlujo === 1): ?>
                <a class="btn btn-sm btn-primary" href="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud'])) ?>#panel-contexto-cliente">
                    <i class="bi bi-person-check"></i> Paso 1: Seleccionar cliente
                </a>
            <?php elseif ($pasoActualFlujo === 2): ?>
                <a class="btn btn-sm btn-primary" href="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud', 'cliente_id' => $clienteSeleccionadoId])) ?>#panel-solicitud-credito">
                    <i class="bi bi-calculator"></i> Paso 2: Simular <?= e($tipoOperacionFlujoLabel) ?>
                </a>
            <?php elseif ($pasoActualFlujo === 3): ?>
                <a class="btn btn-sm btn-primary" href="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud', 'cliente_id' => $clienteSeleccionadoId])) ?>#panel-solicitud-credito">
                    <i class="bi bi-save2"></i> Paso 3: Guardar solicitud
                </a>
            <?php elseif ($pasoActualFlujo === 4 && $credito): ?>
                <a class="btn btn-sm btn-primary" href="<?= e(ruta_url('control-documental-pagare', ['hoja' => 'crear', 'credito_id' => (int)$credito['id']])) ?>">
                    <i class="bi bi-folder-check"></i> Paso 4: Completar expediente
                </a>
            <?php elseif ($puedeGenerarCotizacion): ?>
                <a class="btn btn-sm btn-primary" target="_blank" rel="noopener noreferrer" href="<?= e($rutaCotizacionContexto) ?>">
                    <i class="bi bi-file-earmark-pdf"></i> Paso 5: Cotizacion y PDF
                </a>
            <?php else: ?>
                <span class="badge text-bg-light border">Sigue el paso activo para avanzar</span>
            <?php endif; ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e($rutaConfiguracionCotizacion) ?>">
                <i class="bi bi-gear"></i> Configurar cotizacion
            </a>
        </div>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="flow-timeline mb-4" role="list" aria-label="Progreso del flujo de cliente">
            <?php foreach ($timelineFlujo as $timelinePaso): ?>
                <?php $timelineClickable = (bool)($timelinePaso['clickable'] ?? false); ?>
                <div class="flow-timeline-item is-<?= e((string)$timelinePaso['estado']) ?><?= $timelineClickable ? '' : ' is-locked' ?>" role="listitem">
                    <?php if ($timelineClickable): ?>
                        <a
                            class="flow-timeline-link"
                            href="<?= e((string)($timelinePaso['url'] ?? '#')) ?>"
                            title="<?= e((string)($timelinePaso['tooltip'] ?? 'Ir al paso')) ?>"
                            <?= !empty($timelinePaso['new_tab']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                        >
                            <div class="flow-timeline-node"><?= e((string)$timelinePaso['numero']) ?></div>
                            <div class="flow-timeline-copy">
                                <p class="flow-timeline-title mb-0"><?= e((string)$timelinePaso['titulo']) ?></p>
                                <p class="flow-timeline-detail mb-0"><?= e((string)$timelinePaso['detalle']) ?></p>
                            </div>
                        </a>
                    <?php else: ?>
                        <div class="flow-timeline-link is-disabled" aria-disabled="true" title="<?= e((string)($timelinePaso['tooltip'] ?? 'Completa el paso anterior para habilitar')) ?>">
                            <div class="flow-timeline-node"><?= e((string)$timelinePaso['numero']) ?></div>
                            <div class="flow-timeline-copy">
                                <p class="flow-timeline-title mb-0"><?= e((string)$timelinePaso['titulo']) ?></p>
                                <p class="flow-timeline-detail mb-0"><?= e((string)$timelinePaso['detalle']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded p-3 h-100">
                    <p class="small text-secondary mb-1">1. Cliente en contexto</p>
                    <span class="badge text-bg-<?= e($paso1Completo ? 'success' : 'secondary') ?>">
                        <?= e($paso1Completo ? 'Listo' : 'Pendiente') ?>
                    </span>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded p-3 h-100">
                    <p class="small text-secondary mb-1">2. Simulacion financiera</p>
                    <?php if (!$paso1Completo): ?>
                        <span class="badge text-bg-secondary">Bloqueado</span>
                    <?php else: ?>
                        <span class="badge text-bg-<?= e($paso2Completo ? 'success' : 'warning') ?>">
                            <?= e($paso2Completo ? 'Calculada' : 'Por simular') ?>
                        </span>
                    <?php endif; ?>
                    <div class="small text-secondary mt-1">Producto: <?= e($tipoOperacionFlujoLabel) ?></div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded p-3 h-100">
                    <p class="small text-secondary mb-1">3. Estado de credito</p>
                    <?php if (!$paso2Completo): ?>
                        <span class="badge text-bg-secondary">Bloqueado</span>
                    <?php else: ?>
                        <span class="badge text-bg-<?= e($estadoCreditoBadge) ?>"><?= e($estadoCreditoTexto) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <div class="border rounded p-3 h-100">
                    <p class="small text-secondary mb-1">4. Control documental</p>
                    <?php if ($paso4Bloqueado): ?>
                        <span class="badge text-bg-secondary">Bloqueado</span>
                    <?php elseif ($paso4Completo): ?>
                        <span class="badge text-bg-success">COMPLETO</span>
                    <?php elseif ($paso4EnProceso): ?>
                        <span class="badge text-bg-warning"><?= e($estadoDocTexto) ?></span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary">SIN EXPEDIENTE</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if ($pasoActualFlujo === 3): ?>
            <div class="alert alert-warning border mb-3">
                <strong>Empieza aqui:</strong> ya tienes simulacion, falta crear el credito.
                <div class="mt-2 d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-primary" href="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud', 'cliente_id' => $clienteSeleccionadoId])) ?>#panel-solicitud-credito">Ir a Solicitud</a>
                    <span class="small text-secondary align-self-center">En Solicitud, usa el boton <strong>Guardar solicitud</strong>.</span>
                </div>
            </div>
        <?php endif; ?>
        <div class="small text-secondary">
            <strong>5. Salida comercial:</strong> la cotizacion incluye propuesta financiera, flujo de formalizacion, requisitos y anexo documental para enviar al cliente.
            <span class="d-inline-block mt-1">Tipo de negocio en curso: <strong><?= e($tipoOperacionFlujoLabel) ?></strong>.</span>
            <?php if ($credito && $integridadDoc): ?>
                <span class="d-inline-block mt-1">Faltantes: <strong><?= e((string)$faltantesDoc) ?></strong> | Pendientes de revision: <strong><?= e((string)$pendientesDoc) ?></strong>.</span>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php if ($menuCreditoVista === 'clientes'): ?>
<section class="row g-4 mb-4" data-hoja-credito="solicitud" id="panel-dashboard-cliente">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1"><?= e($contextoDashboardTitulo) ?></h3>
                <p class="small text-secondary mb-0">Resumen ejecutivo del cliente filtrado para toma de decisiones en credito, cartera y recaudo.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if (!$clienteSeleccionado): ?>
                    <div class="alert alert-info mb-0">Selecciona un cliente en el filtro superior para visualizar su dashboard individual.</div>
                <?php else: ?>
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-lg-2"><div class="border rounded p-3 h-100"><p class="small text-secondary mb-1">Creditos</p><p class="h5 mb-0"><?= e((string)($dash['total_creditos'] ?? 0)) ?></p></div></div>
                        <div class="col-6 col-lg-2"><div class="border rounded p-3 h-100"><p class="small text-secondary mb-1">Activos</p><p class="h5 mb-0"><?= e((string)($dash['creditos_activos'] ?? 0)) ?></p></div></div>
                        <div class="col-6 col-lg-2"><div class="border rounded p-3 h-100"><p class="small text-secondary mb-1">En mora</p><p class="h5 mb-0 text-warning"><?= e((string)($dash['creditos_en_mora'] ?? 0)) ?></p></div></div>
                        <div class="col-6 col-lg-2"><div class="border rounded p-3 h-100"><p class="small text-secondary mb-1">Cartera</p><p class="h6 mb-0"><?= e(formato_moneda($dash['cartera_total'] ?? 0)) ?></p></div></div>
                        <div class="col-6 col-lg-2"><div class="border rounded p-3 h-100"><p class="small text-secondary mb-1">Vencida</p><p class="h6 mb-0 text-danger"><?= e(formato_moneda($dash['cartera_vencida'] ?? 0)) ?></p></div></div>
                        <div class="col-6 col-lg-2"><div class="border rounded p-3 h-100"><p class="small text-secondary mb-1">Recaudo total</p><p class="h6 mb-0 text-success"><?= e(formato_moneda($dash['recaudo_total'] ?? 0)) ?></p></div></div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-lg-7">
                            <div class="table-responsive border rounded">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Estado de credito</th>
                                            <th class="text-end">Cantidad</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr><td>En estudio</td><td class="text-end"><?= e((string)($dash['creditos_en_estudio'] ?? 0)) ?></td></tr>
                                        <tr><td>Aprobados</td><td class="text-end"><?= e((string)max(((int)($dash['creditos_activos'] ?? 0) - (int)($dash['creditos_desembolsados'] ?? 0)), 0)) ?></td></tr>
                                        <tr><td>Desembolsados</td><td class="text-end"><?= e((string)($dash['creditos_desembolsados'] ?? 0)) ?></td></tr>
                                        <tr><td>Rechazados</td><td class="text-end"><?= e((string)($dash['creditos_rechazados'] ?? 0)) ?></td></tr>
                                        <tr><td>Cancelados / refinanciados</td><td class="text-end"><?= e((string)((int)($dash['creditos_cancelados'] ?? 0) + (int)($dash['creditos_refinanciados'] ?? 0))) ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-12 col-lg-5">
                            <div class="border rounded p-3 h-100 small">
                                <p class="mb-2"><strong>Identificacion:</strong> <?= e((string)($clienteSeleccionado['identificacion'] ?? '-')) ?></p>
                                <p class="mb-2"><strong>Tipo de cliente:</strong> <?= e(ucfirst((string)($clienteSeleccionado['tipo_cliente'] ?? '-'))) ?></p>
                                <p class="mb-2"><strong>Proximo vencimiento:</strong> <?= e($proximoVencimientoDash !== '' ? fecha_legible($proximoVencimientoDash) : 'Sin vencimientos programados') ?></p>
                                <p class="mb-2"><strong>Dias max de mora:</strong> <?= e((string)($dash['dias_mora_maxima'] ?? 0)) ?></p>
                                <p class="mb-0"><strong>Saldo en control cartera:</strong> <?= e(formato_moneda($carteraClienteResumen['saldo_cliente'] ?? 0)) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="row g-4 mb-4" data-hoja-credito="base">
    <div class="col-12 col-xl-7" id="panel-clientes-credito">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Clientes de credito privado</h3>
                <p class="small text-secondary mb-0">Este menu centraliza la creacion y validacion del cliente antes de simular o colocar credito.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Identificacion</th>
                                <th>Tipo</th>
                                <th>Telefono</th>
                                <th>Correo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($clientesListado)): ?>
                                <?php foreach ($clientesListado as $cli): ?>
                                    <tr>
                                        <td><?= e((string)($cli['nombre_completo'] ?? '')) ?></td>
                                        <td><?= e((string)($cli['identificacion'] ?? '')) ?></td>
                                        <td class="text-capitalize"><?= e((string)($cli['tipo_cliente'] ?? '')) ?></td>
                                        <td><?= e((string)($cli['telefono'] ?? '-')) ?></td>
                                        <td><?= e((string)($cli['correo'] ?? '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center text-secondary">No hay clientes registrados.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Registro de cliente</h3>
                <p class="small text-secondary mb-0">Formulario ampliado para crear un expediente de cliente utilizable en simulacion, colocacion, cartera y recaudo.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'base'])) ?>" class="row g-3">
                    <?= input_csrf() ?>
                    <?= $inputsContexto('base', $menuCreditoVista, $clienteSeleccionadoId) ?>
                    <input type="hidden" name="accion_credito" value="crear_cliente">

                    <div class="col-12">
                        <label class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" name="cliente" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Identificacion</label>
                        <input type="text" class="form-control" name="identificacion" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Tipo de cliente</label>
                        <select class="form-select" name="tipo_cliente" required>
                            <option value="propietario">Propietario</option>
                            <option value="arrendatario">Arrendatario</option>
                            <option value="externo">Cliente externo</option>
                            <option value="aliado">Aliado / vinculado</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Telefono</label>
                        <input type="text" class="form-control" name="telefono">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Correo</label>
                        <input type="email" class="form-control" name="correo">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Direccion</label>
                        <input type="text" class="form-control" name="direccion">
                    </div>

                    <div class="col-12 border-top pt-3">
                        <h4 class="h6 mb-2">Relacion con inmobiliaria (opcional)</h4>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Inmueble asociado</label>
                        <input type="text" class="form-control" name="inmueble_asociado" placeholder="Codigo o descripcion">
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Contrato asociado</label>
                        <input type="text" class="form-control" name="contrato_asociado" placeholder="Numero de contrato">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Codigo cliente inmobiliaria</label>
                        <input type="text" class="form-control" name="codigo_cliente_inmobiliaria">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Observaciones</label>
                        <textarea class="form-control" name="observaciones_relacion" rows="3"></textarea>
                    </div>

                    <div class="col-12 d-grid">
                        <button type="submit" class="btn btn-primary">Guardar cliente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php if ($clienteSeleccionado): ?>
    <div class="col-12" data-hoja-credito="base" id="ficha-cliente-seleccionado">
        <div class="card border-0 shadow-sm mb-0">
            <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0">Ficha del cliente seleccionado</h3>
                <span class="badge text-bg-light">ID interno: <?= e((string)($clienteSeleccionado['id'] ?? '-')) ?></span>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label text-secondary small mb-1">Nombre completo</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['nombre_completo'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label text-secondary small mb-1">Identificacion</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['identificacion'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label text-secondary small mb-1">Tipo cliente</label>
                        <div class="form-control bg-light-subtle text-capitalize"><?= e((string)($clienteSeleccionado['tipo_cliente'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-secondary small mb-1">Telefono</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['telefono'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-secondary small mb-1">Correo</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['correo'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-secondary small mb-1">Direccion</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['direccion'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 border-top pt-3 mt-2">
                        <h4 class="h6 mb-2">Relacion con inmobiliaria</h4>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-secondary small mb-1">Inmueble asociado</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['inmueble_id'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-secondary small mb-1">Contrato asociado</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['contrato_id'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label text-secondary small mb-1">Codigo cliente inmobiliaria</label>
                        <div class="form-control bg-light-subtle"><?= e((string)($clienteSeleccionado['codigo_cliente_inmobiliaria'] ?? '-')) ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-secondary small mb-1">Observaciones relacion</label>
                        <div class="form-control bg-light-subtle" style="min-height: 72px;"><?= e((string)($clienteSeleccionado['relacion_observaciones'] ?? '-')) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

    <div class="col-12" data-hoja-credito="base" id="panel-cupo-propietario">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Cupo de propietario (menu Clientes)</h3>
                <p class="small text-secondary mb-0">Define el cupo disponible del cliente propietario para operar refinanciacion con cupo, con vigencia y trazabilidad.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if (empty($politicaCupoPropietario['habilitado'])): ?>
                    <div class="alert alert-warning mb-0">El control de cupos esta deshabilitado en Configuracion. Activalo en Catalogos &gt; Defaults operativos y cupos.</div>
                <?php elseif (!$clienteSeleccionado): ?>
                    <div class="alert alert-info mb-0">Selecciona un cliente en contexto para asignar o editar su cupo.</div>
                <?php elseif (strtolower((string)($clienteSeleccionado['tipo_cliente'] ?? '')) !== 'propietario'): ?>
                    <div class="alert alert-secondary mb-0">El cliente seleccionado no es propietario. Este panel aplica unicamente a propietarios vinculados con la inmobiliaria.</div>
                <?php else: ?>
                    <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'base'])) ?>" class="row g-3">
                        <?= input_csrf() ?>
                        <?= $inputsContexto('base', $menuCreditoVista, $clienteSeleccionadoId) ?>
                        <input type="hidden" name="accion_credito" value="guardar_cupo_propietario">
                        <input type="hidden" name="cliente_id_cupo" value="<?= e((string)$clienteSeleccionadoId) ?>">

                        <div class="col-12 col-md-4">
                            <label class="form-label">Cupo total asignado</label>
                            <input type="number" min="0" step="1000" class="form-control" name="cupo_total" value="<?= e((string)($cupoCliente['cupo_total'] ?? ($politicaCupoPropietario['tope'] ?? 0))) ?>" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Cupo disponible</label>
                            <input type="number" min="0" step="1000" class="form-control" name="cupo_disponible" value="<?= e((string)($cupoCliente['cupo_disponible'] ?? ($politicaCupoPropietario['tope'] ?? 0))) ?>" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Estado cupo</label>
                            <?php $estadoCupoSel = strtolower((string)($cupoCliente['estado'] ?? 'activo')); ?>
                            <select class="form-select" name="estado_cupo">
                                <option value="activo" <?= $estadoCupoSel === 'activo' ? 'selected' : '' ?>>Activo</option>
                                <option value="suspendido" <?= $estadoCupoSel === 'suspendido' ? 'selected' : '' ?>>Suspendido</option>
                                <option value="agotado" <?= $estadoCupoSel === 'agotado' ? 'selected' : '' ?>>Agotado</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Vigencia desde</label>
                            <input type="date" class="form-control" name="vigencia_desde_cupo" value="<?= e((string)($cupoCliente['vigencia_desde'] ?? date('Y-m-d'))) ?>">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">Vigencia hasta</label>
                            <input type="date" class="form-control" name="vigencia_hasta_cupo" value="<?= e((string)($cupoCliente['vigencia_hasta'] ?? date('Y-m-d', strtotime('+' . (int)($politicaCupoPropietario['vigencia_meses'] ?? 12) . ' months')))) ?>">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label">% canon referencia</label>
                            <input type="number" class="form-control" value="<?= e((string)($politicaCupoPropietario['porcentaje_canon_referencia'] ?? 0)) ?>" readonly>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observaciones de cupo</label>
                            <textarea class="form-control" name="observaciones_cupo" rows="2"><?= e((string)($cupoCliente['observaciones'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                            <button type="submit" class="btn btn-outline-primary">Guardar cupo propietario</button>
                            <small class="text-secondary">Tope sugerido en configuracion: <?= e(formato_moneda((float)($politicaCupoPropietario['tope'] ?? 0))) ?></small>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12" data-hoja-credito="base" id="panel-codeudores-cliente">
        <div class="row g-4">
            <div class="col-12 col-xl-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <h3 class="h6 mb-1">Registro de codeudor</h3>
                        <p class="small text-secondary mb-0">Crea codeudores en el menu Clientes para vincularlos al titular y reutilizarlos en documentos.</p>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'base'])) ?>" class="row g-3">
                            <?= input_csrf() ?>
                            <?= $inputsContexto('base', $menuCreditoVista, $clienteSeleccionadoId) ?>
                            <input type="hidden" name="accion_credito" value="crear_codeudor_cliente">

                            <div class="col-12">
                                <label class="form-label">Cliente titular</label>
                                <select class="form-select" name="cliente_id_codeudor" required>
                                    <option value="">Selecciona cliente</option>
                                    <?php foreach ($clientesCatalogo as $clienteCodeudor): ?>
                                        <?php $idClienteCodeudor = (int)($clienteCodeudor['id'] ?? 0); ?>
                                        <option value="<?= e((string)$idClienteCodeudor) ?>" <?= $clienteSeleccionadoId === $idClienteCodeudor ? 'selected' : '' ?>>
                                            <?= e((string)($clienteCodeudor['nombre_completo'] ?? '')) ?> - <?= e((string)($clienteCodeudor['identificacion'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label">Nombre completo codeudor</label>
                                <input type="text" class="form-control" name="nombre_codeudor" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Identificacion</label>
                                <input type="text" class="form-control" name="identificacion_codeudor" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Parentesco / rol</label>
                                <input type="text" class="form-control" name="parentesco_codeudor" placeholder="Familiar, socio, avalista">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Telefono</label>
                                <input type="text" class="form-control" name="telefono_codeudor">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label">Correo</label>
                                <input type="email" class="form-control" name="correo_codeudor">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Observaciones</label>
                                <textarea class="form-control" name="observaciones_codeudor" rows="2"></textarea>
                            </div>

                            <div class="col-12 d-grid">
                                <button type="submit" class="btn btn-outline-primary">Guardar codeudor</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                        <h3 class="h6 mb-0">Codeudores del cliente en contexto</h3>
                        <span class="badge text-bg-light"><?= e((string)count($codeudoresCliente)) ?></span>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <?php if ($clienteSeleccionadoId <= 0): ?>
                            <div class="alert alert-info mb-0">Selecciona un cliente en el contexto superior para ver su lista de codeudores dependientes.</div>
                        <?php elseif (empty($codeudoresCliente)): ?>
                            <p class="text-secondary mb-0">Este cliente aun no tiene codeudores registrados.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Codeudor</th>
                                            <th>ID</th>
                                            <th>Telefono</th>
                                            <th>Parentesco</th>
                                            <th>Correo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($codeudoresCliente as $codeudorFila): ?>
                                            <tr>
                                                <td><?= e((string)($codeudorFila['nombre_completo'] ?? '')) ?></td>
                                                <td><?= e((string)($codeudorFila['identificacion'] ?? '')) ?></td>
                                                <td><?= e((string)($codeudorFila['telefono'] ?? '-')) ?></td>
                                                <td><?= e((string)($codeudorFila['parentesco'] ?? '-')) ?></td>
                                                <td><?= e((string)($codeudorFila['correo'] ?? '-')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php else: ?>
<section class="row g-4 mb-4" data-hoja-credito="base,solicitud,simulacion,operacion">
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm mb-4" data-hoja-credito="base">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Base estrategica FNB</h3>
                <p class="small text-secondary mb-0">Marco de politica general y trazabilidad de tasa legal para originacion de credito privado.</p>
            </div>
            <div class="card-body px-4 pb-4 small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($baseEstrategicaItems as $itemBase): ?>
                        <li><?= e((string)$itemBase) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-hoja-credito="solicitud" id="panel-solicitud-credito">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Solicitud de credito</h3>
                <p class="small text-secondary mb-0">La simulacion corresponde al credito del cliente seleccionado y se usa antes de guardar la colocacion.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud'])) ?>" class="row g-3" id="form-credito-privado" data-rol="<?= e($rolActualCredito) ?>" data-lineas-fnb="<?= e($lineasFnbCatalogoJson) ?>" data-modalidades-refi="<?= e($modalidadesRefinanciacionJson) ?>" data-modalidades-compra="<?= e($modalidadesCompraCarteraJson) ?>">
                    <?= input_csrf() ?>
                    <?= $inputsContexto('solicitud', $menuCreditoVista, $clienteSeleccionadoId) ?>
                    <input type="hidden" id="rol_usuario_credito" value="<?= e($rolActualCredito) ?>">

                    <div class="col-12 col-md-6">
                        <label class="form-label">Cliente</label>
                        <select class="form-select" name="cliente_id" id="cliente_id_credito" required>
                            <option value="">Selecciona cliente</option>
                            <?php foreach ($clientesCatalogo as $c): ?>
                                <?php $idClienteOpt = (int)($c['id'] ?? 0); ?>
                                <?php
                                $cupoOpt = $cuposPorCliente[$idClienteOpt] ?? null;
                                $cupoDisponibleOpt = (float)($cupoOpt['cupo_disponible'] ?? 0);
                                $cupoEstadoOpt = strtolower((string)($cupoOpt['estado'] ?? 'sin_cupo'));
                                ?>
                                <option value="<?= e((string)$idClienteOpt) ?>"
                                        data-tipo-cliente="<?= e((string)($c['tipo_cliente'] ?? 'externo')) ?>"
                                        data-cupo-disponible="<?= e((string)$cupoDisponibleOpt) ?>"
                                        data-cupo-estado="<?= e($cupoEstadoOpt) ?>"
                                        <?= $clienteSeleccionadoId === $idClienteOpt ? 'selected' : '' ?>>
                                    <?= e((string)($c['nombre_completo'] ?? '')) ?> - <?= e((string)($c['identificacion'] ?? '')) ?> (<?= e(ucfirst((string)($c['tipo_cliente'] ?? ''))) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Tipo de credito</label>
                        <select class="form-select" name="tipo_credito" id="tipo_credito" required>
                            <?php foreach ($tiposCreditoCatalogo as $tipoItem): ?>
                                <?php $tipoVal = strtolower((string)($tipoItem['value'] ?? '')); if ($tipoVal === '') { continue; } ?>
                                <option value="<?= e($tipoVal) ?>"><?= e((string)($tipoItem['label'] ?? ucfirst(str_replace('_', ' ', $tipoVal)))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Linea de operacion FNB</label>
                        <select class="form-select" name="linea_producto" id="linea_producto" required>
                            <?php foreach ($lineasFnbCatalogo as $lineaItem): ?>
                                <?php $lineaVal = strtolower((string)($lineaItem['value'] ?? '')); if ($lineaVal === '') { continue; } ?>
                                <option value="<?= e($lineaVal) ?>" <?= $lineaProductoDefault === $lineaVal ? 'selected' : '' ?>><?= e((string)($lineaItem['label'] ?? ucfirst(str_replace('_', ' ', $lineaVal)))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label">Origen operacion</label>
                        <input type="text" class="form-control" name="origen_operacion" id="origen_operacion" value="<?= e((string)($valoresDefecto['origen_operacion'] ?? 'traslado_matriz')) ?>" readonly>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Riesgo operativo</label>
                        <?php $riesgoDefecto = (string)($valoresDefecto['riesgo_operacion'] ?? 'bajo'); ?>
                        <select class="form-select" name="riesgo_operacion" id="riesgo_operacion">
                            <?php foreach ($riesgosCatalogo as $riesgoItem): ?>
                                <?php $riesgoVal = strtolower((string)($riesgoItem['value'] ?? '')); if ($riesgoVal === '') { continue; } ?>
                                <option value="<?= e($riesgoVal) ?>" <?= $riesgoDefecto === $riesgoVal ? 'selected' : '' ?>><?= e((string)($riesgoItem['label'] ?? ucfirst($riesgoVal))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="bloque-refinanciacion" class="row g-3 m-0 d-none">
                        <div class="col-12">
                            <div class="alert alert-info border small mb-0">
                                <strong>Flujo refinanciacion:</strong> 1) Selecciona modalidad. 2) Elige credito base del cliente. 3) Define adicionales (abono, gracia o valor extra). 4) Simula y guarda.
                            </div>
                        </div>
                        <?php if (!empty($academiaRefinanciacionItems)): ?>
                            <div class="col-12">
                                <div class="accordion" id="accordion-academia-refi">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="academia-refi-head">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#academia-refi-body" aria-expanded="false" aria-controls="academia-refi-body">
                                                Academia de refinanciacion (glosario operativo)
                                            </button>
                                        </h2>
                                        <div id="academia-refi-body" class="accordion-collapse collapse" aria-labelledby="academia-refi-head" data-bs-parent="#accordion-academia-refi">
                                            <div class="accordion-body small">
                                                <?php foreach ($academiaRefinanciacionItems as $itemAcademia): ?>
                                                    <div class="mb-2">
                                                        <strong><?= e((string)($itemAcademia['label'] ?? 'Concepto')) ?>:</strong>
                                                        <?= e((string)($itemAcademia['descripcion'] ?? '')) ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label">Modalidad de refinanciacion</label>
                            <select class="form-select" name="modalidad_refinanciacion" id="modalidad_refinanciacion">
                                <?php foreach ($modalidadesRefinanciacionCatalogo as $idxModalidad => $modalidadItem): ?>
                                    <?php
                                    $modalidadVal = strtolower((string)($modalidadItem['value'] ?? ''));
                                    if ($modalidadVal === '') { continue; }
                                    $modalidadSel = $modalidadVal === $modalidadRefinanciacionDefault
                                        || ($modalidadRefinanciacionDefault === '' && (int)$idxModalidad === 0);
                                    $modoMontoModal = strtolower((string)($modalidadItem['modo_monto'] ?? 'saldo_mas_adicional'));
                                    $permiteAdicionalModal = !empty($modalidadItem['permite_adicional']);
                                    $permiteAbonoModal = !empty($modalidadItem['permite_abono']);
                                    $permiteGraciaModal = !empty($modalidadItem['permite_gracia']);
                                    $requiereCodeudorModal = !empty($modalidadItem['requiere_codeudor']);
                                    $requiereCupoModal = !empty($modalidadItem['requiere_cupo']);
                                    ?>
                                    <option value="<?= e($modalidadVal) ?>"
                                            data-modo-monto="<?= e($modoMontoModal) ?>"
                                            data-permite-adicional="<?= $permiteAdicionalModal ? '1' : '0' ?>"
                                            data-permite-abono="<?= $permiteAbonoModal ? '1' : '0' ?>"
                                            data-permite-gracia="<?= $permiteGraciaModal ? '1' : '0' ?>"
                                            data-requiere-codeudor="<?= $requiereCodeudorModal ? '1' : '0' ?>"
                                            data-requiere-cupo="<?= $requiereCupoModal ? '1' : '0' ?>"
                                            data-descripcion="<?= e((string)($modalidadItem['descripcion'] ?? '')) ?>"
                                            <?= $modalidadSel ? 'selected' : '' ?>>
                                        <?= e((string)($modalidadItem['label'] ?? ucfirst(str_replace('_', ' ', $modalidadVal)))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Credito anterior</label>
                            <select class="form-select" name="credito_anterior_id" id="credito_anterior_id">
                                <option value="">Selecciona credito del cliente</option>
                                <?php foreach ($creditosRefinanciables as $ref): ?>
                                    <?php
                                    $idRef = (int)($ref['id'] ?? 0);
                                    $clienteRefId = (int)($ref['cliente_id'] ?? 0);
                                    $saldoRef = (float)($ref['saldo_actual'] ?? 0);
                                    $estadoRef = strtolower((string)($ref['estado'] ?? 'en_estudio'));
                                    ?>
                                    <option value="<?= e((string)$idRef) ?>" data-saldo="<?= e((string)$saldoRef) ?>" data-cliente-id="<?= e((string)$clienteRefId) ?>" data-estado="<?= e($estadoRef) ?>">
                                        #<?= e((string)$idRef) ?> - <?= e((string)($ref['cliente_nombre'] ?? '')) ?> (Estado: <?= e(ucfirst(str_replace('_', ' ', $estadoRef))) ?> | Saldo: <?= e(formato_moneda($saldoRef)) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Saldo pendiente</label>
                            <input type="text" class="form-control js-moneda" id="saldo_pendiente_anterior" value="0" readonly>
                        </div>
                        <div class="col-md-3" id="bloque_valor_adicional_refi">
                            <label class="form-label">Valor adicional</label>
                            <input type="text" class="form-control js-moneda" name="valor_adicional_solicitado" id="valor_adicional_solicitado" value="0" inputmode="numeric">
                        </div>
                        <div class="col-md-3" id="bloque_abono_extraordinario_refi">
                            <label class="form-label">Abono extraordinario</label>
                            <input type="text" class="form-control js-moneda" name="abono_extraordinario" id="abono_extraordinario" value="0" inputmode="numeric">
                        </div>
                        <div class="col-md-3" id="bloque_periodo_gracia_refi">
                            <label class="form-label">Periodo de gracia (meses)</label>
                            <input type="number" class="form-control" name="periodo_gracia_meses" id="periodo_gracia_meses" min="0" max="<?= e((string)($valoresDefecto['periodo_gracia_max'] ?? 24)) ?>" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total nuevo credito (segun modalidad)</label>
                            <input type="text" class="form-control js-moneda" id="total_nuevo_credito" value="0" readonly>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Resumen refinanciacion</label>
                            <div class="form-control bg-light-subtle small" id="resumen_refinanciacion" style="min-height: calc(1.5em + .75rem + 2px);">
                                Selecciona modalidad y credito anterior para continuar el flujo de refinanciacion.
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="small text-secondary" id="nota_modalidad_refinanciacion">
                                Esta informacion es parametrizable en Configuracion > Catalogos > Modalidades de refinanciacion.
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-control bg-light-subtle small" id="flag_codeudor_refi">Codeudor complementario: no requerido.</div>
                        </div>

                    </div>

                    <div id="bloque-compra-cartera" class="row g-3 m-0 d-none">
                        <div class="col-12">
                            <div class="alert alert-info border small mb-0">
                                <strong>Flujo compra de cartera:</strong> 1) Selecciona modalidad. 2) Registra obligacion externa (entidad + numero). 3) Define saldo, descuento y giro. 4) Simula y guarda.
                            </div>
                        </div>
                        <?php if (!empty($academiaCompraCarteraItems)): ?>
                            <div class="col-12">
                                <div class="accordion" id="accordion-academia-compra">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="academia-compra-head">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#academia-compra-body" aria-expanded="false" aria-controls="academia-compra-body">
                                                Academia de compra de cartera (glosario operativo)
                                            </button>
                                        </h2>
                                        <div id="academia-compra-body" class="accordion-collapse collapse" aria-labelledby="academia-compra-head" data-bs-parent="#accordion-academia-compra">
                                            <div class="accordion-body small">
                                                <?php foreach ($academiaCompraCarteraItems as $itemAcademiaCompra): ?>
                                                    <div class="mb-2">
                                                        <strong><?= e((string)($itemAcademiaCompra['label'] ?? 'Concepto')) ?>:</strong>
                                                        <?= e((string)($itemAcademiaCompra['descripcion'] ?? '')) ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-6">
                            <label class="form-label">Modalidad de compra de cartera</label>
                            <select class="form-select" name="modalidad_compra_cartera" id="modalidad_compra_cartera">
                                <?php foreach ($modalidadesCompraCarteraCatalogo as $idxCompra => $modalidadCompra): ?>
                                    <?php
                                    $compraVal = strtolower((string)($modalidadCompra['value'] ?? ''));
                                    if ($compraVal === '') { continue; }
                                    $compraSel = $compraVal === $modalidadCompraCarteraDefault
                                        || ($modalidadCompraCarteraDefault === '' && (int)$idxCompra === 0);
                                    $permiteDescuentoCompra = !empty($modalidadCompra['permite_descuento']);
                                    $permiteGiroCompra = !empty($modalidadCompra['permite_giro_cliente']);
                                    $requiereCodeudorCompra = !empty($modalidadCompra['requiere_codeudor']);
                                    $requiereCupoCompra = !empty($modalidadCompra['requiere_cupo']);
                                    ?>
                                    <option value="<?= e($compraVal) ?>"
                                            data-permite-descuento="<?= $permiteDescuentoCompra ? '1' : '0' ?>"
                                            data-permite-giro="<?= $permiteGiroCompra ? '1' : '0' ?>"
                                            data-requiere-codeudor="<?= $requiereCodeudorCompra ? '1' : '0' ?>"
                                            data-requiere-cupo="<?= $requiereCupoCompra ? '1' : '0' ?>"
                                            data-descripcion="<?= e((string)($modalidadCompra['descripcion'] ?? '')) ?>"
                                            <?= $compraSel ? 'selected' : '' ?>>
                                        <?= e((string)($modalidadCompra['label'] ?? ucfirst(str_replace('_', ' ', $compraVal)))) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Entidad / acreedor origen</label>
                            <input type="text" class="form-control" name="compra_entidad_origen" id="compra_entidad_origen" placeholder="Banco, cooperativa o proveedor titular de la obligacion">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Obligacion / factura origen</label>
                            <input type="text" class="form-control" name="compra_obligacion_origen" id="compra_obligacion_origen" placeholder="Numero de credito, factura o titulo">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Saldo certificado</label>
                            <input type="text" class="form-control js-moneda" name="compra_saldo_certificado" id="compra_saldo_certificado" value="0" inputmode="numeric">
                        </div>
                        <div class="col-md-3" id="bloque_compra_descuento_pct">
                            <label class="form-label">Descuento negociado (%)</label>
                            <input type="number" class="form-control" name="compra_descuento_pct" id="compra_descuento_pct" min="0" max="80" step="0.01" value="<?= e(number_format((float)($valoresDefecto['compra_descuento_pct'] ?? 5), 2, '.', '')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Valor negociado compra</label>
                            <input type="text" class="form-control js-moneda" name="compra_valor_negociado" id="compra_valor_negociado" value="0" readonly>
                        </div>
                        <div class="col-md-3" id="bloque_compra_giro_cliente">
                            <label class="form-label">Giro diferencial cliente</label>
                            <input type="text" class="form-control js-moneda" name="compra_giro_cliente" id="compra_giro_cliente" value="0" inputmode="numeric">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Margen bruto estimado</label>
                            <input type="text" class="form-control js-moneda" name="compra_margen_bruto" id="compra_margen_bruto" value="0" readonly>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label">Resumen compra de cartera</label>
                            <div class="form-control bg-light-subtle small" id="resumen_compra_cartera" style="min-height: calc(1.5em + .75rem + 2px);">
                                Selecciona modalidad y registra la obligacion para estructurar compra de cartera.
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="small text-secondary" id="nota_modalidad_compra_cartera">
                                Esta informacion es parametrizable en Configuracion > Catalogos > Modalidades de compra de cartera.
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-control bg-light-subtle small" id="flag_compra_cartera">Codeudor complementario: no requerido. Cupo propietario: no requerido.</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Destino del credito</label>
                        <input type="text" class="form-control" name="destino_credito" id="destino_credito_credito" value="<?= e((string)($valoresDefecto['destino_credito'] ?? 'Capital de trabajo y ajustes de liquidez')) ?>" required>
                    </div>

                    <div class="col-md-4"><label class="form-label">Monto solicitado (COP)</label><input type="text" class="form-control js-moneda" name="monto_solicitado" id="monto_solicitado" value="<?= e((string)($valoresDefecto['monto_solicitado'] ?? 10000000)) ?>" required></div>
                    <div class="col-md-2"><label class="form-label">Plazo (meses)</label><input type="number" class="form-control" name="plazo" id="plazo" value="<?= e((string)($valoresDefecto['plazo'] ?? 12)) ?>" min="1" required></div>
                    <div class="col-md-2"><label class="form-label">Tasa corriente (%)</label><input type="number" class="form-control" name="tasa_corriente" id="tasa_corriente" value="<?= e(number_format($tasaCorrienteRef, 4, '.', '')) ?>" step="0.0001" readonly required></div>
                    <div class="col-md-2"><label class="form-label">Tasa mora (%)</label><input type="number" class="form-control" name="tasa_mora" id="tasa_mora" value="<?= e(number_format($tasaMoraRef, 4, '.', '')) ?>" step="0.0001" readonly required></div>
                                        <div class="col-md-2">
                        <label class="form-label">Estado inicial</label>
                        <select class="form-select" name="estado_inicial">
                            <?php foreach ($estadosInicialesCatalogo as $estadoItem): ?>
                                <?php $estadoVal = strtolower((string)($estadoItem['value'] ?? '')); if ($estadoVal === '') { continue; } ?>
                                <option value="<?= e($estadoVal) ?>"><?= e((string)($estadoItem['label'] ?? ucfirst(str_replace('_', ' ', $estadoVal)))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                                        <div class="col-md-4">
                        <label class="form-label">Periodicidad</label>
                        <select class="form-select" name="periodicidad" id="periodicidad">
                            <?php foreach ($periodicidadesCatalogo as $periodItem): ?>
                                <?php $periodVal = strtolower((string)($periodItem['value'] ?? '')); if ($periodVal === '') { continue; } ?>
                                <option value="<?= e($periodVal) ?>"><?= e((string)($periodItem['label'] ?? ucfirst($periodVal))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                                        <div class="col-md-4">
                        <label class="form-label">Sistema de amortizacion</label>
                        <select class="form-select" name="sistema_amortizacion" id="sistema_amortizacion">
                            <?php foreach ($sistemasCatalogo as $sistemaItem): ?>
                                <?php $sisVal = strtolower((string)($sistemaItem['value'] ?? '')); if ($sisVal === '') { continue; } ?>
                                <option value="<?= e($sisVal) ?>"><?= e((string)($sistemaItem['label'] ?? ucfirst($sisVal))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label">Garantia</label><input type="text" class="form-control" name="garantia" value="<?= e((string)($valoresDefecto['garantia_texto'] ?? 'Garantia personal y pagare')) ?>" required></div>

                    <div class="col-md-4"><label class="form-label">Tasa referencia corriente</label><input type="number" class="form-control" id="tasa_referencia_corriente_display" value="<?= e(number_format($tasaCorrienteRef, 4, '.', '')) ?>" readonly></div>
                    <div class="col-md-4"><label class="form-label">Tasa referencia mora</label><input type="number" class="form-control" id="tasa_referencia_mora_display" value="<?= e(number_format($tasaMoraRef, 4, '.', '')) ?>" readonly></div>
                    <div class="col-md-4"><label class="form-label">Resolucion vigente</label><input type="text" class="form-control" id="numero_resolucion_tasa_display" value="<?= e($numeroResolucionRef) ?>" readonly></div>
                    <div class="col-md-4"><label class="form-label">Fecha actualizacion</label><input type="date" class="form-control" id="fecha_actualizacion_tasa_display" value="<?= e($fechaActualizacionRef) ?>" readonly></div>
                    <div class="col-md-4"><label class="form-label">Descuento tasa (puntos %)</label><input type="number" class="form-control" name="descuento_tasa_puntos" id="descuento_tasa_puntos" value="0" min="0" step="0.01" <?= $esAdminCredito ? '' : 'readonly' ?>></div>
                    <div class="col-md-4"><label class="form-label">Politica descuento</label><input type="text" class="form-control" id="politica_descuento_credito" value="<?= $esAdminCredito ? 'Administrador: solo propietarios' : 'Analista: no autorizado' ?>" readonly></div>

                    <div class="col-12"><label class="form-label">Justificacion de descuento</label><textarea class="form-control" name="justificacion_descuento" id="justificacion_descuento" rows="2" <?= $esAdminCredito ? '' : 'readonly' ?>></textarea><small class="text-secondary" id="aviso_descuento_admin">El descuento solo se permite para clientes tipo propietario y usuario administrador.</small></div>

                    <input type="hidden" name="tasa_referencia_corriente" id="tasa_referencia_corriente" value="<?= e((string)$tasaCorrienteRef) ?>">
                    <input type="hidden" name="tasa_referencia_mora" id="tasa_referencia_mora" value="<?= e((string)$tasaMoraRef) ?>">
                    <input type="hidden" name="numero_resolucion_tasa" id="numero_resolucion_tasa" value="<?= e($numeroResolucionRef) ?>">
                    <input type="hidden" name="fecha_actualizacion_tasa" id="fecha_actualizacion_tasa" value="<?= e($fechaActualizacionRef) ?>">

                    <div class="col-12"><label class="form-label">Observaciones</label><textarea class="form-control" name="observaciones" rows="2"></textarea></div>
                    <div class="col-12 d-flex flex-wrap gap-2"><button type="submit" class="btn btn-outline-primary" name="accion_credito" value="simular_credito"><i class="bi bi-calculator"></i> Simular</button><button type="button" class="btn btn-outline-secondary" id="btn-simulador-credito-js"><i class="bi bi-lightning-charge"></i> Simulacion rapida JS</button><button type="submit" class="btn btn-primary" name="accion_credito" value="crear_credito"><i class="bi bi-save2"></i> Guardar solicitud</button></div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-hoja-credito="simulacion">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Guia academica de sistemas de amortizacion</h3>
                <p class="small text-secondary mb-0">Comparativo tecnico para analista y cliente, bajo el mismo caso base de simulacion.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <p class="small text-secondary mb-2">
                    Caso de analisis: <strong><?= e(formato_moneda($parametrosComparativoData['monto'] ?? 0)) ?></strong>
                    | Plazo: <strong><?= e((string)($parametrosComparativoData['plazo_meses'] ?? 0)) ?> meses</strong>
                    | Tasa corriente: <strong><?= e(number_format((float)($parametrosComparativoData['tasa_corriente_anual'] ?? 0), 2, ',', '.')) ?>%</strong>
                    | Periodicidad: <strong><?= e(ucfirst((string)($parametrosComparativoData['periodicidad'] ?? 'mensual'))) ?></strong>
                </p>

                <?php if (!empty($comparativoItems)): ?>
                    <div class="d-flex flex-wrap gap-2 mb-3 small">
                        <span class="badge text-bg-success">Menor costo financiero: <?= e($nombreSistemaComparativo((string)($comparativoSistemasData['recomendado_menor_costo'] ?? 'aleman'))) ?></span>
                        <span class="badge text-bg-primary">Mayor estabilidad de cuota: <?= e($nombreSistemaComparativo((string)($comparativoSistemasData['recomendado_cuota_estable'] ?? 'frances'))) ?></span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Sistema</th>
                                    <th>Cuota inicial</th>
                                    <th>Cuota final</th>
                                    <th>Total intereses</th>
                                    <th>Total a pagar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($comparativoItems as $itemSistema): ?>
                                    <?php
                                    $codigoSistema = strtolower((string)($itemSistema['codigo'] ?? 'frances'));
                                    $esSistemaActivo = $codigoSistema === $sistemaComparativoActivo;
                                    ?>
                                    <tr class="<?= $esSistemaActivo ? 'table-primary' : '' ?>">
                                        <td>
                                            <strong><?= e((string)($itemSistema['nombre'] ?? $nombreSistemaComparativo($codigoSistema))) ?></strong>
                                            <?php if ($esSistemaActivo): ?>
                                                <span class="badge text-bg-dark ms-1">Seleccionado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e(formato_moneda($itemSistema['cuota_inicial'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($itemSistema['cuota_final'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($itemSistema['total_intereses'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($itemSistema['total_pagar'] ?? 0)) ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="small text-secondary">
                                            <strong>Perfil:</strong> <?= e((string)($itemSistema['perfil'] ?? '-')) ?>
                                            | <strong>Ventaja:</strong> <?= e((string)($itemSistema['ventaja'] ?? '-')) ?>
                                            | <strong>Riesgo/consideracion:</strong> <?= e((string)($itemSistema['alerta'] ?? '-')) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border mb-0">No fue posible construir el comparativo academico con la informacion actual.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card border-0 shadow-sm mb-4" id="panel-simulacion-credito-js" data-hoja-credito="simulacion">
            <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center gap-2">
                <h3 class="h6 mb-1">Resultado del simulador de credito</h3>
                <?php if ($puedeGenerarCotizacion): ?>
                    <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener noreferrer" href="<?= e($rutaCotizacionContexto) ?>">
                        <i class="bi bi-file-earmark-pdf"></i> Exportar cotizacion PDF
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if ($simVisual): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3"><div class="p-3 rounded border"><small>Cuota estimada</small><div class="fw-bold"><?= e(formato_moneda($simVisual['cuota_estimada'] ?? 0)) ?></div></div></div>
                        <div class="col-md-3"><div class="p-3 rounded border"><small>Total intereses</small><div class="fw-bold"><?= e(formato_moneda($simVisual['total_intereses'] ?? 0)) ?></div></div></div>
                        <div class="col-md-3"><div class="p-3 rounded border"><small>Total a pagar</small><div class="fw-bold"><?= e(formato_moneda($simVisual['total_pagar'] ?? 0)) ?></div></div></div>
                        <div class="col-md-3"><div class="p-3 rounded border"><small>Flujo esperado</small><div class="fw-bold"><?= e(formato_moneda($simVisual['flujo_esperado'] ?? 0)) ?></div></div></div>
                    </div>
                    <?php if ($simVisualFuente !== 'simulada'): ?>
                        <div class="alert alert-warning border small mb-3">Vista de referencia activa. Para guardar una simulacion formal usa el boton <strong>Simular</strong>.</div>
                    <?php endif; ?>
                    <?php if (!empty($simCuotas)): ?>
                        <div class="alert alert-light border small mb-3">
                            <strong>Serie de amortizacion:</strong> la cuota inicial es la <strong>cuota #1</strong>. Se observa su composicion de capital e interes en cada periodo.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th># Cuota</th>
                                        <th>Vencimiento</th>
                                        <th>Capital</th>
                                        <th>Interes</th>
                                        <th>Cuota total</th>
                                        <th>Saldo credito</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($simCuotas as $filaCuota): ?>
                                        <?php $numeroCuota = (int)($filaCuota['numero_cuota'] ?? 0); ?>
                                        <tr class="<?= $numeroCuota === 1 ? 'table-primary' : '' ?>">
                                            <td>
                                                <?= e((string)$numeroCuota) ?>
                                                <?php if ($numeroCuota === 1): ?><span class="badge text-bg-dark ms-1">Inicial</span><?php endif; ?>
                                            </td>
                                            <td><?= e(fecha_legible((string)($filaCuota['fecha_vencimiento'] ?? ''))) ?></td>
                                            <td><?= e(formato_moneda($filaCuota['capital'] ?? 0)) ?></td>
                                            <td><?= e(formato_moneda($filaCuota['interes'] ?? 0)) ?></td>
                                            <td><?= e(formato_moneda($filaCuota['cuota_total'] ?? 0)) ?></td>
                                            <td><?= e(formato_moneda($filaCuota['saldo_credito'] ?? 0)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border mb-0">La simulacion actual no incluye el detalle de la serie de cuotas.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="placeholder-empty"><i class="bi bi-graph-up"></i><p class="mb-0">Aun no hay simulacion. Usa <strong>Simular</strong> sobre la solicitud del cliente.</p></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card border-0 shadow-sm mb-4" data-hoja-credito="operacion">
            <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                <h3 class="h6 mb-0">Operacion de credito</h3>
                <?php if ($credito): ?><span class="badge text-bg-light">Credito #<?= e((string)$credito['id']) ?></span><?php endif; ?>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if ($credito): ?>
                    <div class="row g-3">
                        <div class="col-12 col-lg-4">
                            <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'operacion', 'credito_id' => (int)$credito['id']])) ?>" class="p-3 border rounded bg-light-subtle h-100">
                                <?= input_csrf() ?>
                                <?= $inputsContexto('operacion', $menuCreditoVista, $clienteSeleccionadoId) ?>
                                <input type="hidden" name="accion_credito" value="actualizar_estado">
                                <input type="hidden" name="credito_id" value="<?= e((string)$credito['id']) ?>">
                                <h4 class="h6">Aprobacion / estado</h4>
                                <label class="form-label">Nuevo estado</label>
                                <select class="form-select mb-2" name="estado_credito">
                                    <?php foreach ($estadosOperacionCatalogo as $estadoItem): ?>
                                        <?php $estadoVal = strtolower((string)($estadoItem['value'] ?? '')); if ($estadoVal === '') { continue; } ?>
                                        <option value="<?= e($estadoVal) ?>" <?= ((string)$credito['estado'] === $estadoVal) ? 'selected' : '' ?>><?= e((string)($estadoItem['label'] ?? ucfirst(str_replace('_', ' ', $estadoVal)))) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-outline-primary btn-sm w-100">Actualizar estado</button>
                            </form>
                        </div>
                        <div class="col-12 col-lg-4">
                            <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'operacion', 'credito_id' => (int)$credito['id']])) ?>" class="p-3 border rounded bg-light-subtle h-100">
                                <?= input_csrf() ?>
                                <?= $inputsContexto('operacion', $menuCreditoVista, $clienteSeleccionadoId) ?>
                                <input type="hidden" name="accion_credito" value="desembolsar_credito">
                                <input type="hidden" name="credito_id" value="<?= e((string)$credito['id']) ?>">
                                <h4 class="h6">Desembolso</h4>
                                <label class="form-label">Fecha</label>
                                <input type="date" class="form-control mb-2" name="fecha_desembolso" value="<?= e(date('Y-m-d')) ?>" required>
                                <label class="form-label">Valor</label>
                                <input type="text" class="form-control js-moneda mb-2" name="valor_desembolso" value="<?= e(number_format((float)$credito['monto_solicitado'], 0, ',', '.')) ?>" required>
                                <label class="form-label">Cuenta salida</label>
                                <input type="text" class="form-control mb-2" name="cuenta_salida" value="111005 - Bancos">
                                <label class="form-label">Observacion</label>
                                <input type="text" class="form-control mb-2" name="observacion_desembolso" value="Desembolso registrado por tesoreria">
                                <button type="submit" class="btn btn-outline-success btn-sm w-100">Registrar desembolso</button>
                            </form>
                        </div>
                        <div class="col-12 col-lg-4">
                            <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'operacion', 'credito_id' => (int)$credito['id']])) ?>" class="p-3 border rounded bg-light-subtle h-100" id="form-pago-credito">
                                <?= input_csrf() ?>
                                <?= $inputsContexto('operacion', $menuCreditoVista, $clienteSeleccionadoId) ?>
                                <input type="hidden" name="accion_credito" value="registrar_pago">
                                <input type="hidden" name="credito_id" value="<?= e((string)$credito['id']) ?>">
                                <h4 class="h6">Registro de pagos</h4>
                                <label class="form-label">Fecha</label>
                                <input type="date" class="form-control mb-2" name="fecha_pago" value="<?= e(date('Y-m-d')) ?>" required>
                                <label class="form-label">Valor pago</label>
                                <input type="text" class="form-control js-moneda mb-2" name="valor_pago" value="0" required>
                                <label class="form-label">Tipo de pago</label>
                                <select class="form-select mb-2" name="tipo_pago" id="tipo_pago_credito">
                                    <?php foreach ($tiposPagoCatalogo as $tipoPagoItem): ?>
                                        <?php $tpVal = strtolower((string)($tipoPagoItem['value'] ?? '')); if ($tpVal === '') { continue; } ?>
                                        <option value="<?= e($tpVal) ?>"><?= e((string)($tipoPagoItem['label'] ?? ucfirst(str_replace('_', ' ', $tpVal)))) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div id="bloque-pago-anticipado" class="d-none">
                                    <label class="form-label">Tipo de abono</label>
                                    <select class="form-select mb-2" name="tipo_abono_anticipado">
                                        <?php foreach ($tiposAbonoCatalogo as $abonoItem): ?>
                                            <?php $abonoVal = strtolower((string)($abonoItem['value'] ?? '')); if ($abonoVal === '') { continue; } ?>
                                            <option value="<?= e($abonoVal) ?>"><?= e((string)($abonoItem['label'] ?? ucfirst(str_replace('_', ' ', $abonoVal)))) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label class="form-label">Recalcular automaticamente</label>
                                    <select class="form-select mb-2" name="recalcular_automatico">
                                        <?php foreach ($recalculoCatalogo as $recalcItem): ?>
                                            <?php $recalcVal = strtolower((string)($recalcItem['value'] ?? '')); if ($recalcVal === '') { continue; } ?>
                                            <option value="<?= e($recalcVal) ?>"><?= e((string)($recalcItem['label'] ?? ucfirst($recalcVal))) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <label class="form-label">Observacion</label>
                                <input type="text" class="form-control mb-2" name="observacion_pago" value="Pago registrado en caja interna">
                                <button type="submit" class="btn btn-outline-dark btn-sm w-100">Registrar pago</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="placeholder-empty">
                        <i class="bi bi-cash-stack"></i>
                        <p class="mb-2">Aun no hay credito creado para este cliente.</p>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <a class="btn btn-sm btn-primary" href="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud', 'cliente_id' => $clienteSeleccionadoId])) ?>#panel-solicitud-credito">Empezar en Solicitud</a>
                            <span class="small text-secondary align-self-center">Luego haz clic en <strong>Guardar solicitud</strong>.</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm" data-hoja-credito="operacion">
            <div class="card-header bg-white border-0 pt-4 px-4"><h3 class="h6 mb-0">Plan de cuotas del credito seleccionado</h3></div>
            <div class="card-body px-4 pb-4">
                <?php if (!empty($cuotasCredito)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>#</th><th>Vence</th><th>Capital</th><th>Interes</th><th>Mora</th><th>Cuota</th><th>Saldo cuota</th><th>Estado</th></tr></thead>
                            <tbody>
                                <?php foreach ($cuotasCredito as $cuota): ?>
                                    <tr>
                                        <td><?= e((string)$cuota['numero_cuota']) ?></td>
                                        <td><?= e(fecha_legible((string)$cuota['fecha_vencimiento'])) ?></td>
                                        <td><?= e(formato_moneda($cuota['capital_programado'])) ?></td>
                                        <td><?= e(formato_moneda($cuota['interes_programado'])) ?></td>
                                        <td><?= e(formato_moneda(max((float)$cuota['interes_mora_acumulado'] - (float)$cuota['mora_pagada'], 0))) ?></td>
                                        <td><?= e(formato_moneda($cuota['cuota_total_programada'])) ?></td>
                                        <td><?= e(formato_moneda($cuota['saldo_cuota'])) ?></td>
                                        <td class="text-capitalize"><?= e((string)$cuota['estado']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?><p class="text-secondary mb-0">No hay cronograma para mostrar.</p><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm mb-4" data-hoja-credito="base">
            <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center"><h3 class="h6 mb-0">Tasa legal de referencia</h3><span class="badge text-bg-light"><?= e($esAdminCredito ? 'Administrador' : 'Consulta') ?></span></div>
            <div class="card-body px-4 pb-4 small">
                <p class="mb-2"><strong>Fuente:</strong> <?= e($entidadFuenteRef) ?></p>
                <p class="mb-2"><a class="btn btn-link btn-sm p-0" href="https://www.banrep.gov.co/" target="_blank" rel="noopener noreferrer">Banco de la Republica</a> | <a class="btn btn-link btn-sm p-0" href="https://www.superfinanciera.gov.co/" target="_blank" rel="noopener noreferrer">SFC</a></p>
                <p class="mb-2"><strong>Resolucion:</strong> <?= e($numeroResolucionRef) ?></p>
                <p class="mb-2"><strong>Actualizacion:</strong> <?= e(fecha_legible($fechaActualizacionRef)) ?></p>
                <p class="mb-3"><strong>Corriente:</strong> <?= e(number_format($tasaCorrienteRef, 2, ',', '.')) ?>% | <strong>Mora:</strong> <?= e(number_format($tasaMoraRef, 2, ',', '.')) ?>%</p>
                <?php $syncEstado = (string)($estadoSyncTasa['estado'] ?? ''); $syncMensaje = trim((string)($estadoSyncTasa['mensaje'] ?? '')); ?>
                <?php if ($syncMensaje !== ''): ?><div class="alert <?= e($syncEstado === 'error' ? 'alert-warning' : 'alert-light') ?> border mb-3"><?= e($syncMensaje) ?></div><?php endif; ?>
                <?php if ($esAdminCredito): ?>
                    <form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'base'])) ?>" class="d-grid">
                        <?= input_csrf() ?>
                        <?= $inputsContexto('base', $menuCreditoVista, $clienteSeleccionadoId) ?>
                        <input type="hidden" name="accion_credito" value="actualizar_tasa_referencia">
                        <button type="submit" class="btn btn-sm btn-primary">Sincronizar ahora</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4" data-hoja-credito="operacion">
            <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center"><h3 class="h6 mb-0">Motor documental</h3><?php if ($credito && in_array((string)($credito['estado'] ?? ''), ['aprobado', 'desembolsado'], true)): ?><form method="POST" action="<?= e($rutaCreditoContexto(['hoja_credito' => 'operacion', 'credito_id' => (int)$credito['id']])) ?>"><?= input_csrf() ?><?= $inputsContexto('operacion', $menuCreditoVista, $clienteSeleccionadoId) ?><input type="hidden" name="accion_credito" value="generar_documentos"><input type="hidden" name="credito_id" value="<?= e((string)$credito['id']) ?>"><button type="submit" class="btn btn-outline-primary btn-sm">Regenerar</button></form><?php endif; ?></div>
            <div class="card-body px-4 pb-4 small">
                <?php if ($credito): ?>
                    <?php $tipoCreditoOperacion = strtolower((string)($credito['tipo_credito'] ?? 'nuevo')); ?>
                    <div class="alert alert-light border mb-3">
                        <strong>Flujo de aprobacion:</strong> 1) Actualiza estado a aprobado. 2) Regenera documentos contractuales. 3) Diligencia y carga soportes en control documental. 4) El desembolso solo se permite con checklist en verde (listo).
                        <?php if ($tipoCreditoOperacion === 'refinanciacion'): ?>
                            <div class="mt-1"><strong>Contexto refinanciacion:</strong> valida credito base, modalidad y trazabilidad del ajuste antes de formalizar.</div>
                        <?php elseif ($tipoCreditoOperacion === 'compra_cartera'): ?>
                            <div class="mt-1"><strong>Contexto compra de cartera:</strong> valida obligacion origen, valor negociado, giro diferencial y soporte de cesion/endoso.</div>
                        <?php endif; ?>
                        <div class="mt-2">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('control-documental-pagare', ['hoja' => 'crear', 'credito_id' => (int)$credito['id']])) ?>">Abrir control documental</a>
                        </div>
                    </div>
                    <?php if ($integridadDoc): ?>
                        <div class="alert alert-<?= e($alertSemaforoDoc) ?> border mb-3">
                            <strong>Semaforo documental:</strong> <?= e($estadoDocTexto) ?>
                            | Faltantes: <strong><?= e((string)$faltantesDoc) ?></strong>
                            | Pendientes: <strong><?= e((string)$pendientesDoc) ?></strong>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-light border mb-3">Aun no existe expediente documental activo para este credito.</div>
                    <?php endif; ?>
                    <?php $tiposDoc = ['pagare' => 'Pagare','carta_instrucciones' => 'Carta de instrucciones','contrato_mutuo' => 'Contrato de mutuo','cronograma_pagos' => 'Cronograma de pagos','certificado_desembolso' => 'Certificado de desembolso']; $docsMap = []; foreach ($documentosCredito as $docItem) { $docsMap[$docItem['tipo_documento']] = $docItem; } ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($tiposDoc as $clave => $etiqueta): ?>
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center"><span><?= e($etiqueta) ?></span><?php if (isset($docsMap[$clave])): ?><a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= e(ruta_url('documento-credito', ['credito_id' => (int)$credito['id'], 'tipo' => $clave])) ?>">Ver</a><?php else: ?><span class="badge text-bg-warning">Pendiente</span><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-secondary mb-2">No hay credito en contexto para mostrar documentos.</p>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e($rutaCreditoContexto(['hoja_credito' => 'solicitud', 'cliente_id' => $clienteSeleccionadoId])) ?>#panel-solicitud-credito">Ir a crear solicitud</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm" data-hoja-credito="operacion">
            <div class="card-header bg-white border-0 pt-4 px-4"><h3 class="h6 mb-0">Historial del credito</h3></div>
            <div class="card-body px-4 pb-4">
                <?php if (!empty($historialCredito)): ?>
                    <div class="timeline-credito"><?php foreach ($historialCredito as $evento): ?><div class="timeline-item-credito"><div class="timeline-dot"></div><div><p class="mb-1 fw-semibold text-capitalize"><?= e(str_replace('_', ' ', (string)$evento['tipo_evento'])) ?></p><p class="mb-1 small text-secondary"><?= e(fecha_legible(substr((string)$evento['fecha_evento'], 0, 10))) ?> - <?= e((string)$evento['observacion']) ?></p><p class="mb-0 small">Valor: <strong><?= e(formato_moneda($evento['valor'] ?? 0)) ?></strong> | Saldo: <strong><?= e(formato_moneda($evento['saldo_resultante'] ?? 0)) ?></strong></p></div></div><?php endforeach; ?></div>
                <?php else: ?><p class="text-secondary mb-0">Aun no hay historial registrado.</p><?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="card border-0 shadow-sm mb-4" data-hoja-credito="operacion,cartera" id="panel-cartera-recaudo">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0">Creditos registrados<?= $clienteSeleccionado ? ' del cliente' : '' ?></h3>
    </div>
    <div class="card-body px-4 pb-4">
        <?php if ($clienteSeleccionadoId <= 0): ?><div class="alert alert-info small mb-3">Selecciona un cliente en el filtro superior para ver cartera, historial y recaudo individual.</div><?php endif; ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>ID</th><th>Cliente</th><th>Tipo</th><th>Credito</th><th>Linea FNB</th><th>Estado</th><th>Tasa</th><th>Monto</th><th>Saldo</th><th>Accion</th></tr></thead>
                <tbody>
                    <?php if (!empty($creditos)): ?>
                        <?php foreach ($creditos as $row): ?>
                            <tr>
                                <td>#<?= e((string)$row['id']) ?></td>
                                <td><?= e((string)($row['cliente_nombre'] ?? '')) ?></td>
                                <td class="text-capitalize"><?= e((string)($row['tipo_cliente'] ?? '')) ?></td>
                                <td class="text-capitalize"><?= e(str_replace('_', ' ', (string)($row['tipo_credito'] ?? ''))) ?></td>
                                <td class="text-capitalize"><?= e(str_replace('_', ' ', (string)($row['linea_producto'] ?? 'n/a'))) ?></td>
                                <td><span class="badge text-bg-light text-dark text-capitalize"><?= e(str_replace('_', ' ', (string)($row['estado'] ?? ''))) ?></span></td>
                                <td><?= e(number_format((float)($row['tasa_corriente_anual'] ?? 0), 2, ',', '.')) ?>%</td>
                                <td><?= e(formato_moneda($row['monto_solicitado'] ?? 0)) ?></td>
                                <td><?= e(formato_moneda($row['saldo_actual'] ?? 0)) ?></td>
                                <td><a href="<?= e(ruta_url('credito-privado', ['menu_credito' => 'credito', 'hoja_credito' => 'operacion', 'cliente_id' => (int)($row['cliente_id'] ?? 0), 'credito_id' => (int)($row['id'] ?? 0)])) ?>" class="btn btn-sm btn-outline-primary">Ver</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?><tr><td colspan="10" class="text-center text-secondary">No hay creditos para el contexto actual.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="row g-4 mb-4" data-hoja-credito="cartera">
    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4"><h3 class="h6 mb-0">Control de cartera</h3></div>
            <div class="card-body px-4 pb-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>Cliente</th><th>Tipo</th><th>Saldo cliente</th><th>Cartera vencida</th><th>Dias mora</th><th>Interes mora</th></tr></thead>
                        <tbody>
                            <?php if (!empty($controlCartera)): ?>
                                <?php foreach ($controlCartera as $fila): ?>
                                    <tr>
                                        <td><?= e((string)($fila['nombre_completo'] ?? '')) ?></td>
                                        <td class="text-capitalize"><?= e((string)($fila['tipo_cliente'] ?? '')) ?></td>
                                        <td><?= e(formato_moneda($fila['saldo_cliente'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($fila['cartera_vencida'] ?? 0)) ?></td>
                                        <td><?= e((string)($fila['dias_mora'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($fila['interes_mora'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?><tr><td colspan="6" class="text-center text-secondary">No hay registros de cartera para este cliente.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4"><h3 class="h6 mb-0">Historial de pagos del cliente</h3></div>
            <div class="card-body px-4 pb-4">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Fecha</th><th>Credito</th><th>Tipo pago</th><th>Valor</th></tr></thead>
                        <tbody>
                            <?php if (!empty($pagosCliente)): ?>
                                <?php foreach ($pagosCliente as $pago): ?>
                                    <tr>
                                        <td><?= e(fecha_legible((string)($pago['fecha_pago'] ?? ''))) ?></td>
                                        <td>#<?= e((string)($pago['credito_id'] ?? 0)) ?></td>
                                        <td class="text-capitalize"><?= e(str_replace('_', ' ', (string)($pago['tipo_pago'] ?? ''))) ?></td>
                                        <td><?= e(formato_moneda($pago['valor_pagado'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?><tr><td colspan="4" class="text-center text-secondary">No hay pagos registrados para el contexto.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm mt-4" data-hoja-credito="recaudo">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
        <h3 class="h6 mb-0">Facturacion y recaudo del cliente</h3>
        <a class="btn btn-sm btn-outline-success" href="<?= e(ruta_url('exportar-reporte-contable-credito', ['anio' => $reporteAnio, 'mes' => $reporteMes, 'cliente_id' => $clienteSeleccionadoId])) ?>"><i class="bi bi-filetype-csv"></i> Exportar</a>
    </div>
    <div class="card-body px-4 pb-4">
        <form method="GET" action="index.php" class="row g-2 mb-3">
            <input type="hidden" name="ruta" value="credito-privado">
            <input type="hidden" name="menu_credito" value="<?= e($menuCreditoVista) ?>">
            <input type="hidden" name="hoja_credito" value="recaudo">
            <?php if ($clienteSeleccionadoId > 0): ?><input type="hidden" name="cliente_id" value="<?= e((string)$clienteSeleccionadoId) ?>"><?php endif; ?>
            <div class="col-6 col-md-3"><input type="number" class="form-control" name="anio" min="2020" max="2100" value="<?= e((string)$reporteAnio) ?>"></div>
            <div class="col-4 col-md-2"><input type="number" class="form-control" name="mes" min="1" max="12" value="<?= e((string)$reporteMes) ?>"></div>
            <div class="col-2 col-md-2 d-grid"><button class="btn btn-outline-primary" type="submit">Ver</button></div>
        </form>

        <div class="table-responsive mb-3">
            <table class="table table-sm align-middle">
                <thead><tr><th>Fecha</th><th>Tipo</th><th>Debito</th><th>Credito</th><th>Valor</th></tr></thead>
                <tbody>
                    <?php if (!empty($reporteContable)): ?>
                        <?php foreach ($reporteContable as $asiento): ?>
                            <tr>
                                <td><?= e(fecha_legible((string)$asiento['fecha_asiento'])) ?></td>
                                <td class="text-capitalize"><?= e(str_replace('_', ' ', (string)$asiento['tipo_movimiento'])) ?></td>
                                <td><?= e((string)$asiento['cuenta_debito']) ?></td>
                                <td><?= e((string)$asiento['cuenta_credito']) ?></td>
                                <td><?= e(formato_moneda($asiento['valor'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?><tr><td colspan="5" class="text-center text-secondary">No hay movimientos en el periodo para el cliente seleccionado.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-6"><div class="border rounded p-3 h-100"><h4 class="h6 mb-2">Pipeline de facturacion (base de expansion)</h4><p class="small text-secondary mb-0">La etapa de envio de factura, integracion PSE y nota contable automatica queda preparada para siguiente iteracion, manteniendo trazabilidad por cliente.</p></div></div>
            <div class="col-12 col-lg-6"><div class="border rounded p-3 h-100"><h4 class="h6 mb-2">Historial de recaudos</h4><p class="small text-secondary mb-2">Resumen operativo del cliente seleccionado:</p><ul class="small mb-0 ps-3"><li>Pagos registrados: <?= e((string)count($pagosCliente)) ?></li><li>Reportes contables del periodo: <?= e((string)count($reporteContable)) ?></li><li>Cliente en contexto: <?= e($clienteSeleccionado ? (string)($clienteSeleccionado['nombre_completo'] ?? '-') : 'No seleccionado') ?></li></ul></div></div>
        </div>
    </div>
</section>



































