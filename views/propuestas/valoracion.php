<?php
declare(strict_types=1);

$registroValoracion = is_array($valoracionRegistro ?? null) ? $valoracionRegistro : null;
$payloadGuardado = [];
$resultadoGuardado = [];
if ($registroValoracion !== null) {
    $payloadTmp = json_decode((string)($registroValoracion['payload_json'] ?? ''), true);
    $resultadoTmp = json_decode((string)($registroValoracion['resultado_json'] ?? ''), true);
    $payloadGuardado = is_array($payloadTmp) ? $payloadTmp : [];
    $resultadoGuardado = is_array($resultadoTmp) ? $resultadoTmp : [];
}
$vpValor = static function (string $clave, mixed $default) use ($payloadGuardado): mixed {
    return array_key_exists($clave, $payloadGuardado) ? $payloadGuardado[$clave] : $default;
};
$analisisClave = (string)($registroValoracion['analisis_clave'] ?? ('VP_' . date('Ymd-His')));
$analisisTitulo = (string)($registroValoracion['titulo'] ?? 'Valoracion generica de propuesta inmobiliaria');
$analisisRevision = (int)($registroValoracion['revision'] ?? 0);
$analisisUltimoAutosave = (string)($registroValoracion['ultimo_autosave_at'] ?? '');
$vpClientes = is_array($vpClientes ?? null) ? $vpClientes : [];
$vpRequerimientos = is_array($vpRequerimientos ?? null) ? $vpRequerimientos : [];
$vpClienteSeleccionado = is_array($vpClienteSeleccionado ?? null) ? $vpClienteSeleccionado : [];
$vpRequerimientoSeleccionado = is_array($vpRequerimientoSeleccionado ?? null) ? $vpRequerimientoSeleccionado : [];
$operacionContexto = is_array($operacionContexto ?? null) ? $operacionContexto : [];
$operacionContextoId = (int)($operacionContextoId ?? ($payloadGuardado['operacion_id'] ?? 0));
$urlVolverOperacion = $operacionContextoId > 0 ? ruta_url('operaciones-estructuradas-show', ['id' => $operacionContextoId, 'tab' => 'propuesta']) : '';
?>

<style>
    .vp-shell { max-width: 1420px; margin: 0 auto; }
    .vp-hero { border: 1px solid #d7e3f7; border-radius: 12px; background: #fff; padding: 1.35rem; }
    .vp-section { border: 1px solid #dbe6f3; border-radius: 10px; background: #fff; padding: 1rem; margin-top: 1rem; }
    .vp-muted-box { background: #eef5ff; border-left: 4px solid #2f6fe4; padding: .85rem 1rem; border-radius: 8px; }
    .vp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: .85rem; }
    .vp-input label { font-weight: 800; color: #133b73; font-size: .86rem; margin-bottom: .25rem; }
    .vp-input label .bi { color: #2f6fe4; font-size: .9rem; margin-left: .25rem; }
    .vp-input input[data-vp] { text-align: right; font-variant-numeric: tabular-nums; }
    .vp-input small { color: #65748a; display: block; margin-top: .18rem; }
    .vp-formula-note { color: #24476f; font-size: .78rem; display: block; margin-top: .25rem; background: #f5f8fc; border-left: 3px solid #8db7f5; padding: .25rem .45rem; border-radius: 4px; }
    .vp-category { border-top: 1px solid #dbe6f3; padding-top: 1.15rem; margin-top: 1.15rem; }
    .vp-category:first-of-type { border-top: 0; padding-top: 0; margin-top: 0; }
    .vp-category-title { color: #0e3570; font-weight: 900; font-size: 1.04rem; margin-bottom: .35rem; display: flex; align-items: center; gap: .5rem; }
    .vp-category-help { color: #65748a; margin-bottom: .85rem; max-width: 980px; }
    .vp-input textarea { min-height: 96px; resize: vertical; }
    .vp-input.vp-wide { grid-column: 1 / -1; }
    .vp-card { border: 1px solid #dce7f5; border-radius: 8px; padding: .85rem; background: #f8fbff; height: 100%; }
    .vp-card h3, .vp-card h4 { color: #123a70; }
    .vp-kpi { border-radius: 8px; padding: .85rem; border: 1px solid #d9e6f6; background: #fff; }
    .vp-kpi .label { color: #607087; font-weight: 700; font-size: .82rem; }
    .vp-kpi .value { font-weight: 900; font-size: 1.1rem; color: #0f2f5d; }
    .vp-kpi.good { border-color: #25a55f; background: #ecfdf3; }
    .vp-kpi.warn { border-color: #e0a421; background: #fff8df; }
    .vp-kpi.bad { border-color: #dc3545; background: #fff0f1; }
    .vp-table th { background: #edf4ff; color: #153d72; white-space: nowrap; }
    .vp-table td { white-space: nowrap; }
    .vp-table-scroll { max-height: 560px; overflow: auto; border: 1px solid #dce7f5; border-radius: 8px; }
    .vp-table-scroll table { margin-bottom: 0; }
    .vp-table-scroll thead th { position: sticky; top: 0; z-index: 2; }
    .vp-legal-table td { vertical-align: middle; }
    .vp-legal-table .form-control, .vp-legal-table .form-select { min-width: 150px; }
    .vp-legal-table .vp-legal-type { min-width: 190px; white-space: normal; }
    .vp-legal-table .vp-legal-note { min-width: 280px; white-space: normal; }
    .vp-flow-negative { color: #a31220; font-weight: 800; }
    .vp-flow-positive { color: #0f6b3b; font-weight: 800; }
    .vp-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .25rem .55rem; border-radius: 999px; font-weight: 800; font-size: .78rem; }
    .vp-pill.good { background: #daf7e6; color: #116b39; }
    .vp-pill.warn { background: #fff0c2; color: #875b00; }
    .vp-pill.bad { background: #ffe1e4; color: #9b1725; }
    .vp-save-status { font-size: .86rem; font-weight: 700; color: #5c6b7f; }
    .vp-save-status.dirty { color: #9b5f00; }
    .vp-save-status.saving { color: #0759c7; }
    .vp-save-status.saved { color: #08753f; }
    .vp-save-status.error { color: #b42318; }
    .vp-save-status.pending { color: #875b00; }
    .vp-master-panel { border: 1px solid #bcd0ee; border-left: 4px solid #2f6fe4; border-radius: 8px; background: #f7fbff; padding: 1rem; }
    .vp-master-select { min-width: 240px; }
    .vp-master-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); gap: .75rem; }
    .vp-master-kpi { border: 1px solid #d9e6f6; border-radius: 8px; background: #fff; padding: .7rem; min-height: 82px; }
    .vp-master-kpi .label { color: #607087; font-size: .76rem; font-weight: 800; }
    .vp-master-kpi .value { color: #0f2f5d; font-size: 1rem; font-weight: 900; margin-top: .2rem; word-break: break-word; }
    .vp-master-list { margin: 0; padding-left: 1rem; }
    .vp-formula { font-family: Consolas, monospace; background: #f5f7fb; border: 1px solid #dce4ef; border-radius: 8px; padding: .75rem; white-space: normal; }
    .vp-print-note { color: #5c6b7f; }
    @media print {
        .sidebar-panel, .navbar, .vp-no-print { display: none !important; }
        .layout-main { margin: 0 !important; }
        main.container-fluid { padding: 0 !important; }
        .vp-shell { max-width: none; }
    }
</style>

<div class="vp-shell">
    <div class="vp-hero">
        <div class="d-flex flex-column flex-xl-row justify-content-between gap-3">
            <div>
                <p class="text-uppercase text-primary fw-bold mb-1"><?= $operacionContextoId > 0 ? 'Propuesta vinculada a operacion' : 'Modelo financiero generico InversKC' ?></p>
                <h1 class="display-6 fw-black mb-2">Valoracion de Propuestas</h1>
                <p class="mb-0 text-secondary">
                    Herramienta para convertir cualquier propuesta inmobiliaria en una lectura de negociacion:
                    que recibe el propietario, que alivio conserva el cliente y que contraoferta mantiene el equilibrio financiero.
                </p>
            </div>
            <div class="vp-card" style="min-width: 310px;">
                <h3 class="h6 fw-bold mb-2">Idea central</h3>
                <p class="mb-0">
                    El punto de comparacion es el flujo real del propietario: canon esperado, costos, riesgo, inflacion,
                    valor futuro del inmueble y tasa minima exigida. Si la propuesta queda por debajo, se negocia.
                </p>
            </div>
        </div>
    </div>

    <?php if ($operacionContextoId > 0): ?>
        <div class="vp-section">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 mb-1">Operacion vinculada<?= $operacionContexto !== [] ? ': ' . e((string)($operacionContexto['nombre'] ?? '')) : '' ?></h2>
                    <p class="text-secondary mb-0">Esta valoracion queda marcada con la operacion para trabajar la propuesta desde una sola ruta.</p>
                </div>
                <?php if ($urlVolverOperacion !== ''): ?>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= e($urlVolverOperacion) ?>"><i class="bi bi-arrow-left"></i> Volver a Propuesta</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(ruta_url('valoracion-propuestas-guardar')) ?>" id="vp-save-form"
          data-autosave-url="<?= e(ruta_url('valoracion-propuestas-autosave')) ?>"
          data-master-catalog-url="<?= e(ruta_url('valoracion-propuestas-master-catalog')) ?>"
          data-master-preview-url="<?= e(ruta_url('valoracion-propuestas-master-preview')) ?>"
          data-academia-url="<?= e(ruta_url('valoracion-propuestas-academia')) ?>"
          data-initial-revision="<?= e((string)$analisisRevision) ?>"
          data-last-autosave="<?= e($analisisUltimoAutosave) ?>"
          data-autosave-requests="0"
          data-pending-draft="0">
        <?= input_csrf() ?>
        <input type="hidden" name="analisis_clave" value="<?= e($analisisClave) ?>">
        <input type="hidden" name="operacion_id" value="<?= e((string)$operacionContextoId) ?>" data-vp="operacion_id" data-vp-format="integer">
        <input type="hidden" name="payload_json" id="vp-payload-json">
        <input type="hidden" name="resultado_json" id="vp-resultado-json">

    <div class="vp-section">
        <div class="vp-grid mb-3">
            <div class="vp-input">
                <label for="vp-titulo">Nombre del analisis</label>
                <input id="vp-titulo" class="form-control" type="text" name="titulo" value="<?= e($analisisTitulo) ?>">
                <small>Se guarda por usuario y por clave: <?= e($analisisClave) ?>.</small>
            </div>
            <div class="vp-card">
                <h3 class="h6 fw-bold mb-1">Guardado seguro</h3>
                <p class="mb-2">Los cambios se guardan automaticamente en el servidor mientras trabajas. El boton conserva un guardado explicito del borrador completo.</p>
                <div class="d-flex flex-wrap align-items-center gap-2 vp-no-print">
                    <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-save"></i> Guardar ahora</button>
                    <span class="vp-save-status" id="vp-save-status"><?= $analisisUltimoAutosave !== '' ? 'Guardado ' . e($analisisUltimoAutosave) : 'Sin cambios' ?></span>
                </div>
            </div>
        </div>

        <ul class="nav nav-pills gap-2 vp-no-print" id="vp-tabs" role="tablist">
            <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#vp-panel-objetivo" type="button">1. Objeto y ruta</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-cliente" type="button">2. Datos del Cliente</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-datos" type="button">3. Datos base</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-propuesta" type="button">4. Propuesta recibida</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-analisis-base" type="button">5. Analisis propuesta base</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-resultados" type="button">6. Analisis vs propietario</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-contraoferta" type="button">7. Contra propuesta</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-flujo" type="button">8. Flujo maestro</button></li>
            <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#vp-panel-academia" type="button">9. Academia</button></li>
        </ul>

        <div class="tab-content mt-3">
            <section class="tab-pane fade show active" id="vp-panel-objetivo">
                <div class="vp-muted-box mb-3">
                    <strong>Objeto del modulo.</strong> Estudiar si una propuesta inmobiliaria puede convertirse en un negocio viable para el propietario y para el cliente, usando flujos de caja, escenarios, riesgos, fuentes y criterios de negociacion.
                </div>
                <ul class="nav nav-tabs vp-no-print flex-wrap gap-1 mb-3" id="vp-objetivo-subtabs" role="tablist">
                    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#vp-objetivo-sub-proposito" type="button" role="tab">1. Proposito</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-objetivo-sub-operaciones" type="button" role="tab">2. Operaciones</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-objetivo-sub-ruta" type="button" role="tab">3. Ruta de analisis</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-objetivo-sub-indicadores" type="button" role="tab">4. Indicadores</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-objetivo-sub-decision" type="button" role="tab">5. Decision</button></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="vp-objetivo-sub-proposito" role="tabpanel">
                        <div class="vp-card mb-3">
                            <h3 class="h5 fw-bold mb-2">Para que se usa</h3>
                            <p class="mb-2">Este modulo ordena una propuesta recibida y la compara contra el flujo minimo que protege al propietario. No busca adivinar el futuro: convierte supuestos, riesgos y condiciones en flujos comparables.</p>
                            <div class="vp-table-scroll">
                                <table class="table table-sm table-bordered align-middle vp-table mb-0">
                                    <thead><tr><th>Pregunta</th><th>Respuesta que debe entregar el modulo</th></tr></thead>
                                    <tbody>
                                        <tr><td class="fw-bold">Que ofrece el cliente?</td><td>Canon, precio, opcion, plazos, garantias, condiciones y soportes.</td></tr>
                                        <tr><td class="fw-bold">Que recibe el propietario?</td><td>Flujo neto despues de costos, riesgos, impuestos, deuda, vacancia y valor futuro.</td></tr>
                                        <tr><td class="fw-bold">Que gana o arriesga el cliente?</td><td>Rentabilidad esperada, esfuerzo de inversion, probabilidad de compra y exposicion si no compra.</td></tr>
                                        <tr><td class="fw-bold">Que se debe negociar?</td><td>Canon, precio, prima, garantias, eventos, plazos, condiciones de salida y fuentes pendientes.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="vp-objetivo-sub-operaciones" role="tabpanel">
                        <div class="vp-card mb-3">
                            <h3 class="h5 fw-bold mb-2">Operaciones que debe soportar</h3>
                            <div class="vp-table-scroll">
                                <table class="table table-sm table-bordered align-middle vp-table mb-0">
                                    <thead><tr><th>Operacion</th><th>Que se analiza</th><th>Resultado esperado</th></tr></thead>
                                    <tbody>
                                        <tr><td class="fw-bold">Arriendo</td><td>Canon, crecimiento, costos recurrentes, vacancia, garantias y duracion.</td><td>Canon neto aceptable y condiciones minimas de proteccion.</td></tr>
                                        <tr><td class="fw-bold">Venta</td><td>Precio, costos de cierre, impuestos, deudas, saneamiento y oportunidad.</td><td>Valor neto recibido y comparacion contra conservar el activo.</td></tr>
                                        <tr><td class="fw-bold">Arriendo con opcion de compra</td><td>Canon por etapas, precio futuro, opcion, mejoras, licencia, probabilidad de compra y salida si no compra.</td><td>Decision de aceptar, negociar o rechazar con contraoferta sustentada.</td></tr>
                                        <tr><td class="fw-bold">Estructuras mixtas futuras</td><td>Pagos, eventos, condiciones, probabilidades y factores configurables.</td><td>Flujo parametrizado sin crear un modelo especial por caso.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="vp-objetivo-sub-ruta" role="tabpanel">
                        <div class="vp-card mb-3">
                            <h3 class="h5 fw-bold mb-2">Ruta de trabajo del analista</h3>
                            <div class="vp-table-scroll">
                                <table class="table table-sm table-bordered align-middle vp-table mb-0">
                                    <thead><tr><th>Paso</th><th>Objetivo</th><th>Salida</th></tr></thead>
                                    <tbody>
                                        <tr><td class="fw-bold">1. Identificar</td><td>Cliente, requerimiento, inmueble o inmuebles opcionados y fuente.</td><td>Caso trazable.</td></tr>
                                        <tr><td class="fw-bold">2. Fijar datos base</td><td>Valor, areas, deudas, costos, tasas, fechas y horizonte.</td><td>Base limpia para calcular.</td></tr>
                                        <tr><td class="fw-bold">3. Transcribir propuesta</td><td>Registrar lo que el cliente ofrece sin juzgarlo todavia.</td><td>Propuesta recibida parametrizada.</td></tr>
                                        <tr><td class="fw-bold">4. Definir escenarios</td><td>Separar informacion, estructura contractual, desenlace y probabilidad.</td><td>Escenarios comparables.</td></tr>
                                        <tr><td class="fw-bold">5. Llevar factores al flujo</td><td>Todo factor se expresa como cuanto, cuando, suma/resta y escenario.</td><td>Flujo maestro mensual.</td></tr>
                                        <tr><td class="fw-bold">6. Diagnosticar y negociar</td><td>Leer indicadores, fuentes faltantes, riesgos y brechas.</td><td>Decision y contraoferta.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="vp-objetivo-sub-indicadores" role="tabpanel">
                        <div class="vp-card mb-3">
                            <h3 class="h5 fw-bold mb-2">Indicadores financieros</h3>
                            <div class="vp-table-scroll">
                                <table class="table table-sm table-bordered align-middle vp-table mb-0">
                                    <thead><tr><th>Indicador</th><th>Que mide</th><th>Como se interpreta</th></tr></thead>
                                    <tbody>
                                        <tr><td class="fw-bold">VPN / VAN</td><td>Valor presente de los flujos descontados a la tasa exigida.</td><td>Si mejora el benchmark del propietario, la propuesta crea valor relativo.</td></tr>
                                        <tr><td class="fw-bold">Delta VPN</td><td>Diferencia entre propuesta y flujo minimo o benchmark.</td><td>Positivo favorece aceptar; negativo marca brecha de negociacion.</td></tr>
                                        <tr><td class="fw-bold">TIR</td><td>Rentabilidad interna de los flujos.</td><td>Debe leerse junto con VPN; por si sola puede confundir en flujos no convencionales.</td></tr>
                                        <tr><td class="fw-bold">MIRR</td><td>Rentabilidad modificada con tasa de reinversion y financiacion.</td><td>Da una lectura mas estable cuando hay entradas y salidas en distintos momentos.</td></tr>
                                        <tr><td class="fw-bold">Payback</td><td>Mes en que se recupera la inversion nominal.</td><td>Sirve para liquidez, no reemplaza la rentabilidad.</td></tr>
                                        <tr><td class="fw-bold">Payback descontado</td><td>Mes en que se recupera la inversion descontada.</td><td>Si no recupera, advierte que el tiempo no compensa el costo de capital.</td></tr>
                                        <tr><td class="fw-bold">Indice de rentabilidad</td><td>Relacion entre valor presente de beneficios e inversion o sacrificio.</td><td>Mayor que 1 indica eficiencia economica; menor que 1 exige ajuste.</td></tr>
                                        <tr><td class="fw-bold">DSCR</td><td>Cobertura del servicio de deuda cuando existe financiacion.</td><td>Si no hay deuda, debe mostrarse como N/A.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="vp-objetivo-sub-decision" role="tabpanel">
                        <div class="vp-card mb-3">
                            <h3 class="h5 fw-bold mb-2">Criterio de decision</h3>
                            <div class="vp-table-scroll">
                                <table class="table table-sm table-bordered align-middle vp-table mb-0">
                                    <thead><tr><th>Actor</th><th>Se puede aceptar si</th><th>Se debe negociar si</th></tr></thead>
                                    <tbody>
                                        <tr><td class="fw-bold">Propietario</td><td>El flujo neto esperado supera o iguala su benchmark, las fuentes son suficientes y los riesgos tienen garantia o compensacion.</td><td>El delta VPN es negativo, hay precio fijo que transfiere valorizacion, faltan garantias o existen costos/deudas sin responsable claro.</td></tr>
                                        <tr><td class="fw-bold">Cliente / arrendatario</td><td>La inversion, el canon, la opcion y el desenlace esperado permiten rentabilidad compatible con su tasa minima.</td><td>El negocio no recupera inversion, exige demasiada caja inicial, depende de licencias inciertas o no tiene fuente de compra verificable.</td></tr>
                                        <tr><td class="fw-bold">Analista</td><td>Puede sustentar la recomendacion con flujo, fuentes, escenarios, integridad y trazabilidad.</td><td>Falta informacion clave, hay doble conteo, fechas incoherentes, supuestos sin fuente o escenarios incompletos.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="vp-panel-cliente">
                <div class="vp-muted-box mb-3">
                    <strong>Primero se identifica el cliente y su requerimiento.</strong> Este capitulo solo guarda la informacion del ticket o lead:
                    contacto, necesidad, presupuesto, zona, medio de llegada y trazabilidad. La propuesta financiera se diligencia despues.
                </div>
                <div class="vp-card mb-3">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Cliente y requerimiento guardados</h3>
                            <p class="text-secondary mb-0">Esta informacion se guarda en tablas del servidor. No se usa almacenamiento local del navegador.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-self-start vp-no-print">
                            <button class="btn btn-outline-primary btn-sm" type="button" data-vp-new-client><i class="bi bi-person-plus"></i> Nuevo cliente</button>
                            <button class="btn btn-outline-primary btn-sm" type="button" data-vp-new-requirement><i class="bi bi-file-earmark-plus"></i> Nuevo requerimiento</button>
                            <span class="vp-pill good"><i class="bi bi-database-fill-check"></i> Base de datos</span>
                        </div>
                    </div>
                    <div class="vp-grid mb-3">
                        <div class="vp-input">
                            <label for="vp-cliente-selector">Cliente guardado<i class="bi bi-info-circle" title="Permite cargar un cliente existente desde base de datos."></i></label>
                            <select id="vp-cliente-selector" class="form-select" data-vp-client-select>
                                <?php foreach ($vpClientes as $cliente): ?>
                                    <option value="<?= e((string)($cliente['id'] ?? 0)) ?>" <?= (int)($cliente['id'] ?? 0) === (int)($vpClienteSeleccionado['id'] ?? 0) ? 'selected' : '' ?>>
                                        <?= e((string)($cliente['nombre'] ?? 'Cliente sin nombre')) ?><?= trim((string)($cliente['correo'] ?? '')) !== '' ? ' - ' . e((string)$cliente['correo']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small>Cambiar el selector carga el cliente desde la base de datos.</small>
                        </div>
                        <div class="vp-input">
                            <label for="vp-requerimiento-selector">Requerimiento guardado<i class="bi bi-info-circle" title="Cada cliente puede tener varios requerimientos."></i></label>
                            <select id="vp-requerimiento-selector" class="form-select" data-vp-requirement-select>
                                <?php foreach ($vpRequerimientos as $req): ?>
                                    <option value="<?= e((string)($req['id'] ?? 0)) ?>" <?= (int)($req['id'] ?? 0) === (int)($vpRequerimientoSeleccionado['id'] ?? 0) ? 'selected' : '' ?>>
                                        <?= e((string)($req['titulo'] ?? 'Requerimiento sin titulo')) ?><?= trim((string)($req['ticket_origen'] ?? '')) !== '' ? ' - Ticket ' . e((string)$req['ticket_origen']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small>El requerimiento queda vinculado a la valoracion al guardar.</small>
                        </div>
                    </div>
                    <input type="hidden" name="vp_cliente_id" value="<?= e((string)($vpClienteSeleccionado['id'] ?? 0)) ?>">
                    <input type="hidden" name="vp_requerimiento_id" value="<?= e((string)($vpRequerimientoSeleccionado['id'] ?? 0)) ?>">
                    <div class="vp-category">
                        <h4 class="vp-category-title">01 - Datos del cliente</h4>
                        <div class="vp-grid">
                            <div class="vp-input"><label>Nombre del cliente</label><input class="form-control" name="vp_cliente_nombre" value="<?= e((string)($vpClienteSeleccionado['nombre'] ?? 'Cliente de Prueba')) ?>"><small>Persona de contacto o nombre comercial visible.</small></div>
                            <div class="vp-input"><label>Razon social / empresa</label><input class="form-control" name="vp_cliente_razon_social" value="<?= e((string)($vpClienteSeleccionado['razon_social'] ?? 'Kings Consulting')) ?>"><small>Empresa o entidad relacionada.</small></div>
                            <div class="vp-input"><label>Correo electronico</label><input class="form-control" type="email" name="vp_cliente_correo" value="<?= e((string)($vpClienteSeleccionado['correo'] ?? 'rosa@kingsconsulting.co')) ?>"><small>Correo de contacto.</small></div>
                            <div class="vp-input"><label>Celular</label><input class="form-control" name="vp_cliente_celular" value="<?= e((string)($vpClienteSeleccionado['celular'] ?? '3217580955')) ?>"><small>Numero telefonico principal.</small></div>
                            <div class="vp-input"><label>WhatsApp</label><input class="form-control" name="vp_cliente_whatsapp" value="<?= e((string)($vpClienteSeleccionado['whatsapp'] ?? '3217580955')) ?>"><small>Numero para contacto por WhatsApp.</small></div>
                            <div class="vp-input"><label>Identificacion / NIT</label><input class="form-control" name="vp_cliente_identificacion" value="<?= e((string)($vpClienteSeleccionado['identificacion'] ?? '')) ?>"><small>Documento si se conoce.</small></div>
                            <div class="vp-input"><label>Tipo cliente</label><input class="form-control" name="vp_cliente_tipo" value="<?= e((string)($vpClienteSeleccionado['tipo_cliente'] ?? 'prospecto')) ?>"><small>Prospecto, propietario, arrendatario, inversionista, etc.</small></div>
                            <div class="vp-input"><label>Estado cliente</label><input class="form-control" name="vp_cliente_estado" value="<?= e((string)($vpClienteSeleccionado['estado'] ?? 'activo')) ?>"><small>Activo, inactivo o prospecto.</small></div>
                            <div class="vp-input vp-wide"><label>Observaciones cliente</label><textarea class="form-control" name="vp_cliente_observaciones"><?= e((string)($vpClienteSeleccionado['observaciones'] ?? 'Cliente creado como base de prueba desde ticket web 10268.')) ?></textarea><small>Comentarios internos del analista.</small></div>
                        </div>
                    </div>
                    <div class="vp-category">
                        <h4 class="vp-category-title">02 - Datos del ticket / requerimiento</h4>
                        <div class="vp-grid">
                            <div class="vp-input vp-wide"><label>Titulo del requerimiento</label><input class="form-control" name="vp_req_titulo" value="<?= e((string)($vpRequerimientoSeleccionado['titulo'] ?? 'Cliente interesado en Casa en Arriendo')) ?>"><small>Nombre corto para identificar la necesidad.</small></div>
                            <div class="vp-input"><label>Tipo de operacion</label><input class="form-control" name="vp_req_tipo_operacion" value="<?= e((string)($vpRequerimientoSeleccionado['tipo_operacion'] ?? 'Arriendo')) ?>"><small>Operacion indicada en el ticket.</small></div>
                            <div class="vp-input"><label>Tipo de inmueble</label><input class="form-control" name="vp_req_tipo_inmueble" value="<?= e((string)($vpRequerimientoSeleccionado['tipo_inmueble'] ?? 'Casa')) ?>"><small>Tipo de activo solicitado.</small></div>
                            <div class="vp-input"><label>Uso propuesto</label><input class="form-control" name="vp_req_uso_propuesto" value="<?= e((string)($vpRequerimientoSeleccionado['uso_propuesto'] ?? 'Apartahotel')) ?>"><small>Actividad prevista por el cliente.</small></div>
                            <div class="vp-input"><label>Destinacion</label><input class="form-control" name="vp_req_destinacion" value="<?= e((string)($vpRequerimientoSeleccionado['destinacion'] ?? 'Mixto')) ?>"><small>Residencial, comercial, mixto, etc.</small></div>
                            <div class="vp-input"><label>Finalidad</label><input class="form-control" name="vp_req_finalidad" value="<?= e((string)($vpRequerimientoSeleccionado['finalidad'] ?? 'Inversion')) ?>"><small>Uso, inversion, desarrollo, renta, etc.</small></div>
                            <div class="vp-input"><label>Presupuesto mensual del ticket</label><input class="form-control" name="vp_req_presupuesto_mensual" value="<?= e(formato_moneda($vpRequerimientoSeleccionado['presupuesto_mensual'] ?? 16000000)) ?>"><small>Presupuesto indicado en el lead; no reemplaza el canon de la propuesta recibida.</small></div>
                            <div class="vp-input"><label>Presupuesto ampliable</label><select class="form-select" name="vp_req_presupuesto_ampliable"><option value="1" <?= (int)($vpRequerimientoSeleccionado['presupuesto_ampliable'] ?? 1) === 1 ? 'selected' : '' ?>>Si</option><option value="0" <?= (int)($vpRequerimientoSeleccionado['presupuesto_ampliable'] ?? 1) === 0 ? 'selected' : '' ?>>No</option></select><small>Indica si puede ampliar presupuesto.</small></div>
                            <div class="vp-input vp-wide"><label>Zonas de interes</label><textarea class="form-control" name="vp_req_zonas_interes"><?= e((string)($vpRequerimientoSeleccionado['zonas_interes'] ?? 'Bocagrande, Marbella o zonas cercanas al mar')) ?></textarea><small>Zonas o barrios solicitados.</small></div>
                            <div class="vp-input"><label>Medio de contacto</label><input class="form-control" name="vp_req_medio_contacto" value="<?= e((string)($vpRequerimientoSeleccionado['medio_contacto'] ?? 'Sitio Web')) ?>"><small>Fuente del lead.</small></div>
                            <div class="vp-input"><label>Inmueble relacionado</label><input class="form-control" name="vp_req_inmueble_relacionado" value="<?= e((string)($vpRequerimientoSeleccionado['inmueble_relacionado'] ?? '64899')) ?>"><small>Codigo o referencia si existe.</small></div>
                            <div class="vp-input"><label>Ticket origen</label><input class="form-control" name="vp_req_ticket_origen" value="<?= e((string)($vpRequerimientoSeleccionado['ticket_origen'] ?? '10268')) ?>"><small>Codigo del ticket o fuente.</small></div>
                            <div class="vp-input"><label>Estado requerimiento</label><input class="form-control" name="vp_req_estado" value="<?= e((string)($vpRequerimientoSeleccionado['estado'] ?? 'nuevo')) ?>"><small>Nuevo, en analisis, contactado, cerrado, descartado.</small></div>
                            <div class="vp-input vp-wide"><label>Mensaje original</label><textarea class="form-control" name="vp_req_mensaje_original"><?= e((string)($vpRequerimientoSeleccionado['mensaje_original'] ?? 'Cliente interesada en casa en arriendo para Apartahotel ubicado en Bocagrande, Marbella o zonas cercanas al Mar. Presupuesto: $16.000.000 con posibilidad de ampliacion. Por favor contactar y brindar opciones disponibles.')) ?></textarea><small>Texto recibido del ticket o canal de entrada.</small></div>
                            <div class="vp-input vp-wide"><label>Observaciones del requerimiento</label><textarea class="form-control" name="vp_req_observaciones"><?= e((string)($vpRequerimientoSeleccionado['observaciones'] ?? 'Datos capturados desde imagen/ticket web para estructurar base de clientes.')) ?></textarea><small>Trazabilidad interna del requerimiento.</small></div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3 vp-no-print">
                        <button class="btn btn-success" type="submit"><i class="bi bi-save"></i> Guardar cliente y requerimiento</button>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="vp-panel-datos">
                <div class="vp-muted-box mb-3">
                    <strong>Primero se fija el espejo.</strong> Este bloque define contra que se compara la propuesta:
                    canon normal, curva de inflacion, WACC, valor del inmueble principal, inmuebles opcionados y costos PRE del propietario.
                </div>
                <textarea class="d-none" data-vp-text="inmueblesOpcionadosJson" id="vp-inmuebles-opcionados-json"><?= e((string)$vpValor('inmueblesOpcionadosJson', '')) ?></textarea>
                <?php
                $renderCampo = static function (array $input) use ($vpValor): void {
                    $clave = (string)$input['clave'];
                    $tipo = (string)($input['tipo'] ?? 'number');
                    $tooltip = (string)($input['tooltip'] ?? $input['ayuda'] ?? '');
                    $formula = (string)($input['formula'] ?? '');
                    $formato = (string)($input['formato'] ?? 'decimal');
                    $wide = !empty($input['wide']) || $tipo === 'textarea';
                    ?>
                    <div class="vp-input<?= $wide ? ' vp-wide' : '' ?>">
                        <label for="vp-<?= e($clave) ?>"><?= e((string)$input['label']) ?><i class="bi bi-info-circle" title="<?= e($tooltip) ?>"></i></label>
                        <?php if ($tipo === 'textarea'): ?>
                            <textarea
                                id="vp-<?= e($clave) ?>"
                                class="form-control"
                                data-vp-text="<?= e($clave) ?>"
                                title="<?= e($tooltip) ?>"
                            ><?= e((string)$vpValor($clave, $input['default'])) ?></textarea>
                        <?php else: ?>
                            <input
                                id="vp-<?= e($clave) ?>"
                                class="form-control"
                                type="<?= $tipo === 'number' ? 'text' : e($tipo) ?>"
                                <?= $tipo === 'number' ? 'inputmode="decimal" data-vp="' . e($clave) . '" data-vp-format="' . e($formato) . '"' : 'data-vp-text="' . e($clave) . '"' ?>
                                value="<?= e((string)$vpValor($clave, $input['default'])) ?>"
                                title="<?= e($tooltip) ?>"
                            >
                        <?php endif; ?>
                        <small><?= e((string)$input['ayuda']) ?></small>
                        <?php if ($formula !== ''): ?><span class="vp-formula-note">Formula: <?= e($formula) ?></span><?php endif; ?>
                    </div>
                    <?php
                };
                $categoriasBase = [
                    '01 - Inmuebles opcionados' => [
                        '_ayuda' => 'Identificacion juridica y catastral minima para saber exactamente que activo o activos se estan evaluando. Si hay varios, uno debe quedar como principal para alimentar la comparacion legacy actual.',
                        ['clave' => 'direccionInmueble', 'label' => 'Direccion del inmueble', 'default' => 'K 3 67 58', 'tipo' => 'text', 'ayuda' => 'Direccion tomada del predial; editable si el certificado o escritura usa otra nomenclatura.', 'tooltip' => 'Identifica fisicamente el activo que se esta evaluando.'],
                        ['clave' => 'matriculaInmobiliaria', 'label' => 'Matricula inmobiliaria', 'default' => '060-48927', 'tipo' => 'text', 'ayuda' => 'Folio de matricula para validar tradicion, gravamenes y titularidad.', 'tooltip' => 'Sirve para cruzar la informacion juridica del inmueble con registro.'],
                        ['clave' => 'referenciaCatastral', 'label' => 'Referencia catastral', 'default' => '01-02-0585-0008-000', 'tipo' => 'text', 'ayuda' => 'Codigo catastral usado para predial, avaluo catastral y deuda.', 'tooltip' => 'Permite consultar informacion catastral y obligaciones tributarias.'],
                        ['clave' => 'identificacionPredio', 'label' => 'Identificacion predial', 'default' => '01-02-00-00-0585-0008-0-00-00-0000', 'tipo' => 'text', 'ayuda' => 'Identificador completo que aparece en el recibo oficial.', 'tooltip' => 'Dato de trazabilidad para comparar documentos del distrito y del inmueble.'],
                        ['clave' => 'responsablePredial', 'label' => 'Responsable predial', 'default' => 'LAURINA CABALLERO DIAZ', 'tipo' => 'text', 'ayuda' => 'Responsable principal que aparece en el recibo predial.', 'tooltip' => 'No reemplaza el estudio de titulos, pero ayuda a detectar inconsistencias.'],
                    ],
                    '02 - Areas y valor del activo' => [
                        '_ayuda' => 'Aqui se cruza el dato fisico del predio con su valor catastral, valor comercial y valor implicito por renta.',
                        ['clave' => 'areaTerreno', 'label' => 'Area terreno M2', 'default' => 813, 'formato' => 'integer', 'ayuda' => 'Area de lote reportada en el predial.', 'tooltip' => 'Base fisica para revisar valor por metro cuadrado de terreno.', 'formula' => 'Valor catastral por m2 de terreno = valor catastral / area terreno'],
                        ['clave' => 'areaConstruida', 'label' => 'Area construida M2', 'default' => 227, 'formato' => 'integer', 'ayuda' => 'Area construida reportada en el predial.', 'tooltip' => 'Base fisica para revisar intensidad de construccion y soporte del canon.', 'formula' => 'Indice construccion = area construida / area terreno'],
                        ['clave' => 'valorCatastral', 'label' => 'Avaluo / valor catastral', 'default' => 1419501000, 'formato' => 'money', 'ayuda' => 'Valor catastral reportado en el predial. Es tributario, no necesariamente comercial.', 'tooltip' => 'Sirve como piso de contraste y como base para predial.', 'formula' => 'Valor catastral m2 terreno = valor catastral / area terreno'],
                        ['clave' => 'valorManual', 'label' => 'Valor comercial manual', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Avaluo comercial real si existe; si queda en cero, el modelo estima un valor de referencia.', 'tooltip' => 'Debe venir de avaluo comercial, comparables o criterio tecnico sustentado.', 'formula' => 'Si es mayor que cero, este valor manda sobre los valores estimados'],
                        ['clave' => 'capRate', 'label' => 'Rentabilidad bruta del canon', 'default' => 0.08, 'formato' => 'percent', 'ayuda' => 'Tambien llamado cap rate. Mide que porcentaje del valor comercial representa el canon anual.', 'tooltip' => 'Ejemplo: $17M x 12 / $2.550M = 8 %. Si no tenemos valor comercial, despejamos valor = canon anual / 8 %.', 'formula' => 'Cap rate = canon anual / valor comercial; Valor implicito = canon anual / cap rate'],
                        ['clave' => 'apreciacion', 'label' => 'Apreciacion anual inmueble', 'default' => 0.04, 'formato' => 'percent', 'ayuda' => 'Crecimiento esperado del valor del activo.', 'tooltip' => 'Ayuda a medir el riesgo de dejar fijo el precio de compra.', 'formula' => 'Valor futuro = valor actual x (1 + apreciacion)^(mes/12)'],
                    ],
                    '03 - Predial, catastro y deuda' => [
                        '_ayuda' => 'Estas obligaciones reducen la caja real del propietario y pueden convertirse en un escollo de negociacion. Se debe separar capital, intereses, vigencias y posible revision juridica. Ver explicacion juridica en Academia.',
                        '_link' => ['href' => '#vp-acad-deuda-predial', 'label' => 'Ir a Academia: deuda predial'],
                        ['clave' => 'vigenciasAdeudadas', 'label' => 'Vigencias adeudadas reportadas', 'default' => '2013, 2014, 2015, 2016, 2017, 2018, 2019, 2020, 2021, 2022, 2023, 2024, 2025, 2026', 'tipo' => 'text', 'wide' => true, 'ayuda' => 'Anios de deuda que aparecen en el recibo oficial.', 'tooltip' => 'Este dato permite identificar que vigencias requieren revision de prescripcion, beneficio o acuerdo de pago.'],
                        ['clave' => 'anioInicialDeudaPredial', 'label' => 'Anio inicial de deuda', 'default' => 2013, 'formato' => 'integer', 'ayuda' => 'Primera vigencia reportada con deuda.', 'tooltip' => 'Ayuda a medir la antiguedad de la obligacion.', 'formula' => 'Anios en deuda = anio final - anio inicial + 1'],
                        ['clave' => 'anioFinalDeudaPredial', 'label' => 'Anio final de deuda', 'default' => 2026, 'formato' => 'integer', 'ayuda' => 'Ultima vigencia reportada con deuda.', 'tooltip' => 'Permite separar vigencia actual de vigencias anteriores.', 'formula' => 'Anios en deuda = anio final - anio inicial + 1'],
                        ['clave' => 'tarifaPredial', 'label' => 'Tarifa predial', 'default' => 0.0065, 'formato' => 'percent', 'ayuda' => 'Tarifa reportada: 6,5 por mil, equivalente a 0,65 %.', 'tooltip' => 'Sirve para estimar el predial anual cuando no se tenga liquidacion futura.', 'formula' => 'Predial estimado = valor catastral x tarifa predial'],
                        ['clave' => 'capitalPredialAdeudado', 'label' => 'Capital predial adeudado', 'default' => 87557603, 'formato' => 'money', 'ayuda' => 'Capital pendiente segun el recibo.', 'tooltip' => 'Parte de la deuda tributaria sin intereses.', 'formula' => 'Total deuda predial = capital + intereses'],
                        ['clave' => 'interesPredialAdeudado', 'label' => 'Intereses predial adeudado', 'default' => 118394520, 'formato' => 'money', 'ayuda' => 'Intereses pendientes segun el recibo.', 'tooltip' => 'Costo financiero acumulado de la obligacion predial.', 'formula' => 'Total deuda predial = capital + intereses'],
                        ['clave' => 'predialAdeudado', 'label' => 'Total predial / catastro adeudado', 'default' => 205952123, 'formato' => 'money', 'ayuda' => 'Valor total a pagar reportado en el predial.', 'tooltip' => 'Obligacion completa que debe entrar al analisis PRE.', 'formula' => 'Capital predial + intereses predial'],
                        ['clave' => 'descuentoInteresesPredialPct', 'label' => 'Descuento negociable intereses predial', 'default' => 0, 'formato' => 'percent', 'ayuda' => 'Porcentaje de reduccion de intereses si existe beneficio, acuerdo o liquidacion especial vigente.', 'tooltip' => 'No se presume. Debe venir de norma vigente, Secretaria de Hacienda o liquidacion oficial.', 'formula' => 'Intereses a pagar = intereses adeudados x (1 - descuento intereses)'],
                        ['clave' => 'porcentajeCapitalPredialAPagar', 'label' => 'Capital predial a pagar', 'default' => 1, 'formato' => 'percent', 'ayuda' => 'Normalmente el capital se paga al 100 %. Solo cambiar si existe liquidacion oficial o acuerdo que lo permita.', 'tooltip' => 'Los beneficios suelen aplicar sobre intereses, no sobre capital. Mantener 100 % salvo soporte formal.', 'formula' => 'Capital a pagar = capital adeudado x porcentaje capital a pagar'],
                        ['clave' => 'valorPredialNegociadoManual', 'label' => 'Valor negociado / liquidacion oficial', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Si Hacienda entrega una liquidacion exacta para paz y salvo, este valor manda sobre el calculo estimado.', 'tooltip' => 'Use este campo cuando exista recibo, simulacion oficial o acuerdo de pago documentado.', 'formula' => 'Si es mayor que 0, valor paz y salvo = valor manual'],
                        ['clave' => 'tasaInteresMoraPredialAnual', 'label' => 'Tasa interes mora anual cobrada', 'default' => 0.2766, 'formato' => 'percent', 'ayuda' => 'Tasa anual que aparece en el recibo: 27,6600 %.', 'tooltip' => 'No es supuesto nuestro; viene del recibo oficial de pago.', 'formula' => 'Interes diario segun recibo = 0,0758 % diario'],
                        ['clave' => 'tasaInteresMoraPredialDiaria', 'label' => 'Tasa interes mora diaria cobrada', 'default' => 0.000758, 'formato' => 'percent', 'ayuda' => 'Tasa diaria que aparece en el recibo: 0,0758 %.', 'tooltip' => 'Sirve para explicar por que la deuda crece rapido si no se resuelve.', 'formula' => 'Tasa diaria aproximada = tasa anual / 365'],
                        ['clave' => 'vigenciaTasaMoraPredial', 'label' => 'Vigencia de la tasa de mora', 'default' => '01/08/2026 hasta 31/08/2026', 'tipo' => 'text', 'ayuda' => 'Periodo de vigencia de la tasa indicada en el recibo.', 'tooltip' => 'La tasa de mora puede cambiar por periodo; conviene dejar constancia de la fecha consultada.'],
                        ['clave' => 'predialAnual', 'label' => 'Predial anual proyectado', 'default' => 11356009, 'formato' => 'money', 'ayuda' => 'Predial corriente estimado antes de otros costos recurrentes.', 'tooltip' => 'Costo anual que reduce el flujo neto del propietario.', 'formula' => 'Valor catastral x tarifa predial, o valor real liquidado'],
                        ['clave' => 'deudasInmueble', 'label' => 'Otras deudas del inmueble', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Hipotecas, administracion, servicios, embargos u obligaciones distintas al predial.', 'tooltip' => 'Permite sumar cargas que afectan la negociacion.', 'formula' => 'Costo inicial PRE = predial adeudado + otras deudas + costos juridicos + CAPEX'],
                        ['clave' => 'vigenciasRevisionJuridicaPredial', 'label' => 'Vigencias a revisar juridicamente', 'default' => 'Revisar vigencias antiguas frente a prescripcion de accion de cobro, mandamientos de pago, acuerdos de pago o interrupciones.', 'tipo' => 'textarea', 'ayuda' => 'Campo del analista para dejar hipotesis de prescripcion, alivio o negociacion ante Hacienda.', 'tooltip' => 'No implica exoneracion automatica; documenta lo que debe validarse con la autoridad tributaria.'],
                        ['clave' => 'observacionesDeudaPredial', 'label' => 'Observaciones del analista sobre la deuda', 'default' => '', 'tipo' => 'textarea', 'ayuda' => 'Comentarios sobre impacto en negociacion, documentos pendientes, riesgos y estrategia de pago o solicitud.', 'tooltip' => 'Sirve para registrar criterio profesional mientras se analiza el caso.'],
                    ],
                    '04 - Indicadores macroeconomicos' => [
                        '_ayuda' => 'Supuestos externos que afectan el poder adquisitivo, los reajustes y la lectura de largo plazo.',
                        ['clave' => 'ipcAno1', 'label' => 'IPC proyectado anio 1', 'default' => 0.06, 'formato' => 'percent', 'ayuda' => 'Inflacion esperada para el primer anio.', 'tooltip' => 'Evita trabajar con una inflacion unica para todo el contrato.', 'formula' => 'Canon actualizado = canon base x producto de IPC aplicables'],
                        ['clave' => 'ipcAno2', 'label' => 'IPC proyectado anio 2', 'default' => 0.05, 'formato' => 'percent', 'ayuda' => 'Inflacion esperada para el segundo anio.', 'tooltip' => 'Permite sensibilizar el flujo si la inflacion baja gradualmente.', 'formula' => 'Factor IPC acumulado = (1 + IPC1) x (1 + IPC2)...'],
                        ['clave' => 'ipcAno3', 'label' => 'IPC proyectado anio 3', 'default' => 0.045, 'formato' => 'percent', 'ayuda' => 'Inflacion esperada para el tercer anio.', 'tooltip' => 'Puente entre inflacion cercana y largo plazo.', 'formula' => 'Se aplica al reajuste anual correspondiente'],
                        ['clave' => 'ipc', 'label' => 'IPC largo plazo', 'default' => 0.04, 'formato' => 'percent', 'ayuda' => 'Inflacion usada desde el anio 4 en adelante.', 'tooltip' => 'Supuesto de inflacion normalizada para contratos largos.', 'formula' => 'Desde anio 4: factor anual = 1 + IPC largo plazo'],
                        ['clave' => 'plazoAnos', 'label' => 'Plazo contractual modelable', 'default' => 15, 'formato' => 'decimal', 'ayuda' => 'Anios del contrato. Cambiarlo recalcula todo el flujo.', 'tooltip' => 'Permite comparar si conviene bajar plazo o cambiar condiciones.', 'formula' => 'Meses modelados = plazo contractual x 12'],
                    ],
                    '05 - WACC y tasa minima exigida' => [
                        '_ayuda' => 'El WACC no se muestra como jerga para el propietario: se traduce como la rentabilidad minima que compensa deuda, capital propio, riesgo e iliquidez. La tasa que usa el modelo para descontar los flujos es la tasa minima exigida.',
                        '_link' => ['href' => '#vp-acad-wacc-modelo', 'label' => 'Ir a Academia: uso de tasas'],
                        ['clave' => 'deudaPct', 'label' => 'Peso de deuda en la tasa', 'default' => 0.4, 'formato' => 'percent', 'ayuda' => 'Porcentaje del analisis financiado o afectado por deuda. 40 % significa que la deuda pesa 40 % en la tasa minima.', 'tooltip' => 'No es necesariamente la deuda actual del inmueble; es el peso financiero que queremos reconocer en el costo de capital.', 'formula' => '% patrimonio = 100 % - % deuda'],
                        ['clave' => 'costoDeuda', 'label' => 'Costo de deuda bancaria', 'default' => 0.18, 'formato' => 'percent', 'ayuda' => 'Tasa bancaria anual estimada antes de impuestos.', 'tooltip' => 'Representa cuanto cuesta financiarse o el costo alternativo de usar deuda en el entorno actual.', 'formula' => 'Costo deuda despues de impuesto = costo deuda x (1 - impuesto)'],
                        ['clave' => 'impuestoRenta', 'label' => 'Tasa de impuesto aplicable', 'default' => 0.35, 'formato' => 'percent', 'ayuda' => 'Tasa usada solo si aplica beneficio fiscal real por intereses deducibles.', 'tooltip' => 'No siempre aplica. En este modelo no se descuenta automaticamente a menos que el campo de escudo fiscal sea mayor a cero.', 'formula' => 'Costo deuda neto = costo deuda x (1 - impuesto x factor escudo fiscal)'],
                        ['clave' => 'escudoFiscalDeuda', 'label' => 'Factor escudo fiscal deuda', 'default' => 0, 'formato' => 'percent', 'ayuda' => '0 % significa no aplicar escudo fiscal. 100 % significa aplicarlo completo si el asesor tributario lo valida.', 'tooltip' => 'Evita asumir que todo interes genera beneficio fiscal. Para persona natural o mora predial puede no aplicar.', 'formula' => 'Si es 0 %, costo deuda neto = costo deuda bancaria'],
                        ['clave' => 'costoPatrimonio', 'label' => 'Retorno exigido al patrimonio', 'default' => 0.16, 'formato' => 'percent', 'ayuda' => 'Rentabilidad anual que espera el propietario por comprometer su capital.', 'tooltip' => 'Es el costo de oportunidad: lo minimo que el propietario esperaria por inmovilizar su activo.', 'formula' => 'Componente patrimonio WACC = % patrimonio x retorno exigido'],
                        ['clave' => 'tasaPolitica', 'label' => 'Piso de tasa minima', 'default' => 0.12, 'formato' => 'percent', 'ayuda' => 'La tasa minima exigida no puede quedar por debajo de este piso.', 'tooltip' => 'Evita aceptar una tasa de descuento demasiado baja frente al mercado.', 'formula' => 'Tasa minima = max(WACC + primas, piso de tasa minima)'],
                        ['clave' => 'primaRiesgo', 'label' => 'Prima por riesgo de operacion', 'default' => 0.02, 'formato' => 'percent', 'ayuda' => 'Riesgo por inmueble, contraparte, plazo, licencia o incertidumbre juridica.', 'tooltip' => 'Compensa riesgos especificos que no estan en el costo bancario ni en el retorno patrimonial.', 'formula' => 'Tasa minima = WACC + prima riesgo + prima iliquidez'],
                        ['clave' => 'primaIliquidez', 'label' => 'Prima por iliquidez', 'default' => 0.01, 'formato' => 'percent', 'ayuda' => 'Costo de dejar comprometido el inmueble durante varios anios.', 'tooltip' => 'Mientras el inmueble queda amarrado al contrato, el propietario pierde flexibilidad comercial.', 'formula' => 'Tasa minima = WACC + prima riesgo + prima iliquidez'],
                    ],
                    '06 - Costos de arriendo y operacion' => [
                        '_ayuda' => 'Costos recurrentes asociados a conservar el inmueble arrendado. Se proyectan preferiblemente como factores sobre el canon anual para que el supuesto sea explicable y reutilizable.',
                        '_link' => ['href' => '#vp-acad-costos-arriendo-venta', 'label' => 'Ir a Academia: costos'],
                        ['clave' => 'canonReferencia', 'label' => 'Canon mensual de referencia', 'default' => 17000000, 'formato' => 'money', 'ayuda' => 'Arriendo alternativo esperado para el propietario.', 'tooltip' => 'Es el espejo contra el cual se compara la propuesta del cliente.', 'formula' => 'Benchmark mensual = canon referencia x factor IPC x (1 - perdida recaudo)'],
                        ['clave' => 'factorMantenimientoCanon', 'label' => 'Factor reparaciones sobre canon anual', 'default' => 0.03, 'formato' => 'percent', 'ayuda' => 'Reserva anual para reparaciones necesarias. 3 % significa 3 % del canon anual de referencia.', 'tooltip' => 'Sirve para no inventar un mantenimiento fijo sin relacionarlo con el ingreso del activo.', 'formula' => 'Reparaciones anuales = canon mensual x 12 x factor reparaciones'],
                        ['clave' => 'factorSegurosCanon', 'label' => 'Factor seguros sobre canon anual', 'default' => 0.01, 'formato' => 'percent', 'ayuda' => 'Reserva anual para polizas no trasladadas al cliente.', 'tooltip' => 'Puede reemplazarse por cotizacion real si existe.', 'formula' => 'Seguros anuales = canon mensual x 12 x factor seguros'],
                        ['clave' => 'factorAdministracionCanon', 'label' => 'Factor administracion / gestion', 'default' => 0, 'formato' => 'percent', 'ayuda' => 'Costo de administracion, supervision o gestion como porcentaje del canon anual.', 'tooltip' => 'Util para contratos donde el propietario o la inmobiliaria asume gestion operativa adicional.', 'formula' => 'Administracion anual = canon mensual x 12 x factor administracion'],
                        ['clave' => 'otrosGastosArriendoAnuales', 'label' => 'Otros gastos anuales de arriendo', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Gastos recurrentes no trasladados al cliente y no cubiertos por factores.', 'tooltip' => 'Use este campo para gastos concretos con soporte o criterio independiente.', 'formula' => 'Costo anual arriendo = predial anual + factores sobre canon + otros gastos'],
                        ['clave' => 'perdidaRecaudo', 'label' => 'Perdida de recaudo', 'default' => 0, 'formato' => 'percent', 'ayuda' => 'Riesgo de no pago, mora o recaudo incompleto. 2 % significa castigar el canon esperado en 2 %.', 'tooltip' => 'Reduce el canon esperado para reflejar riesgo de cobro.', 'formula' => 'Canon efectivo = canon nominal x (1 - perdida recaudo)'],
                        ['clave' => 'valorResidualMejoras', 'label' => 'Valor residual mejoras si no compra', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Beneficio final para el inmueble al terminar el plazo si no hay compra.', 'tooltip' => 'Reconoce mejoras que quedan en el activo.', 'formula' => 'Flujo final no compra = valor inmueble futuro + valor residual mejoras'],
                    ],
                    '07 - Costos de venta y transferencia' => [
                        '_ayuda' => 'Costos que solo deben afectar el escenario de venta: avalúo comercial, escrituración, retención, registro, beneficencia, comisión y otros gastos de cierre.',
                        '_link' => ['href' => '#vp-acad-costos-arriendo-venta', 'label' => 'Ir a Academia: costos'],
                        ['clave' => 'costoAvaluoVenta', 'label' => 'Costo del avaluo para venta', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Costo del avaluo comercial necesario para soportar precio, banco, comprador o negociacion.', 'tooltip' => 'Debe cargarse al escenario de venta, no al flujo recurrente de arriendo.', 'formula' => 'Costo venta total = avaluo + precio venta x tasas de venta + otros costos'],
                        ['clave' => 'gastosEscrituracionPct', 'label' => 'Gastos de escrituracion vendedor', 'default' => 0.0027, 'formato' => 'percent', 'ayuda' => 'Porcentaje referencial sobre precio de venta. Ajustar segun notaria, acuerdo entre partes y soporte.', 'tooltip' => 'Uselo como estimacion preliminar hasta tener liquidacion notarial.', 'formula' => 'Escrituracion = precio venta x tasa escrituracion'],
                        ['clave' => 'retencionFuenteVentaPct', 'label' => 'Retencion en la fuente venta', 'default' => 0.01, 'formato' => 'percent', 'ayuda' => 'Retencion estimada sobre el precio de venta cuando aplique.', 'tooltip' => 'Debe validarse tributariamente segun vendedor, naturaleza del activo y operacion.', 'formula' => 'Retencion = precio venta x tasa retencion'],
                        ['clave' => 'registroBeneficenciaPct', 'label' => 'Registro / beneficencia vendedor', 'default' => 0, 'formato' => 'percent', 'ayuda' => 'Tasa para gastos registrales, beneficencia u otros cargos si quedan a cargo del vendedor.', 'tooltip' => 'En algunos negocios los asume comprador; aqui se incluye solo si afecta al propietario.', 'formula' => 'Registro y beneficencia = precio venta x tasa'],
                        ['clave' => 'comisionVentaPct', 'label' => 'Comision comercial venta', 'default' => 0.03, 'formato' => 'percent', 'ayuda' => 'Comision de intermediacion o estructuracion si aplica sobre la venta.', 'tooltip' => 'Permite medir el valor neto que realmente recibe el propietario.', 'formula' => 'Comision venta = precio venta x tasa comision'],
                        ['clave' => 'otrosCostosVenta', 'label' => 'Otros costos de cierre venta', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Paz y salvos, certificados, poderes, tramites o costos pactados no clasificados.', 'tooltip' => 'Campo para costos fijos de cierre que no dependen del precio.', 'formula' => 'Costo venta total = costos porcentuales + costos fijos'],
                    ],
                    '08 - Costos juridicos y afectaciones' => [
                        '_ayuda' => 'Costos para sanear, levantar gravamenes o resolver afectaciones antes de arrendar, vender o financiar. La logica viene del modulo de proyectos: base de calculo x tasa segun tramite.',
                        '_link' => ['href' => '#vp-acad-costos-arriendo-venta', 'label' => 'Ir a Academia: costos'],
                        ['clave' => 'baseCalculoJuridico', 'label' => 'Base de calculo juridico', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Base monetaria para estimar tramites juridicos. Puede ser valor comercial, catastral, valor del acto, gravamen u honorarios.', 'tooltip' => 'Debe validarse segun tramite y documento soporte.', 'formula' => 'Costo afectacion = base juridica x tasa del tramite'],
                        ['clave' => 'costoGravamenes', 'label' => 'Costo estimado gravamenes', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Costo para gestionar hipoteca, embargo, servidumbre, usufructo u otra limitacion.', 'tooltip' => 'Puede calcularse en proyectos con tasas referenciales o diligenciarse manualmente aqui.', 'formula' => 'Ejemplo referencia: base juridica x tasa de gravamen'],
                        ['clave' => 'costoSaneamiento', 'label' => 'Costo estimado saneamiento', 'default' => 0, 'formato' => 'money', 'ayuda' => 'Costo para sucesion, linderos, desenglobe/reenglobe, formalizacion u otros tramites previos.', 'tooltip' => 'Si bloquea la venta o arriendo, debe entrar al costo PRE.', 'formula' => 'Ejemplo referencia: base juridica x tasa de saneamiento'],
                        ['clave' => 'observacionesAfectaciones', 'label' => 'Observaciones sobre afectaciones', 'default' => '', 'tipo' => 'textarea', 'ayuda' => 'Detalle de gravamenes, saneamientos o afectaciones y criterio usado para estimar su costo.', 'tooltip' => 'Campo de analista para dejar trazabilidad de supuestos y documentos pendientes.'],
                    ],
                ];
                $datosBaseTitulos = array_keys($categoriasBase);
                ?>
                <ul class="nav nav-tabs vp-no-print flex-wrap gap-1 mb-3" id="vp-datos-base-subtabs" role="tablist">
                    <?php foreach ($datosBaseTitulos as $datosBaseIndice => $tituloBase): ?>
                        <?php $datosBasePaneId = 'vp-datos-base-sub-' . ((int)$datosBaseIndice + 1); ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link<?= $datosBaseIndice === 0 ? ' active' : '' ?>" data-bs-toggle="tab" data-bs-target="#<?= e($datosBasePaneId) ?>" type="button" role="tab">
                                <?= e((string)$tituloBase) ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="tab-content" id="vp-datos-base-subtab-content">
                <?php $datosBaseIndice = 0; ?>
                <?php foreach ($categoriasBase as $tituloCategoria => $inputsCategoria): ?>
                    <?php $datosBasePaneId = 'vp-datos-base-sub-' . ((int)$datosBaseIndice + 1); ?>
                    <div class="tab-pane fade<?= $datosBaseIndice === 0 ? ' show active' : '' ?>" id="<?= e($datosBasePaneId) ?>" role="tabpanel">
                    <div class="vp-category">
                        <h3 class="vp-category-title"><?= e((string)$tituloCategoria) ?></h3>
                        <?php if (isset($inputsCategoria['_ayuda'])): ?>
                            <p class="vp-category-help">
                                <?= e((string)$inputsCategoria['_ayuda']) ?>
                                <?php if (isset($inputsCategoria['_link']) && is_array($inputsCategoria['_link'])): ?>
                                    <a class="fw-bold ms-1" href="<?= e((string)$inputsCategoria['_link']['href']) ?>"><?= e((string)$inputsCategoria['_link']['label']) ?></a>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <?php if ((string)$tituloCategoria === '01 - Inmuebles opcionados'): ?>
                            <div class="vp-card mb-3">
                                <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-2">
                                    <div>
                                        <h4 class="h6 fw-bold mb-1">Lista de inmuebles del analisis</h4>
                                        <p class="text-secondary mb-0">Agregue todos los inmuebles candidatos. El inmueble marcado como principal sincroniza los campos de compatibilidad que hoy alimentan el flujo actual.</p>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 align-self-start vp-no-print">
                                        <button class="btn btn-outline-primary btn-sm" type="button" data-vp-add-property-option><i class="bi bi-plus-lg"></i> Agregar inmueble</button>
                                        <button class="btn btn-outline-secondary btn-sm" type="button" data-vp-sync-primary-property><i class="bi bi-arrow-repeat"></i> Sincronizar principal</button>
                                    </div>
                                </div>
                                <div class="vp-table-scroll" style="max-height: 430px;">
                                    <table class="table table-sm table-bordered align-middle vp-table" id="vp-property-options-table">
                                        <thead>
                                        <tr>
                                            <th style="min-width: 135px;">Rol</th>
                                            <th style="min-width: 165px;">Propuesta</th>
                                            <th style="min-width: 165px;">Ref. propuesta</th>
                                            <th style="min-width: 150px;">Referencia</th>
                                            <th style="min-width: 230px;">Direccion</th>
                                            <th style="min-width: 150px;">Matricula</th>
                                            <th style="min-width: 170px;">Ref. catastral</th>
                                            <th style="min-width: 190px;">Ident. predial</th>
                                            <th style="min-width: 200px;">Responsable</th>
                                            <th style="min-width: 140px;">Tipo</th>
                                            <th style="min-width: 150px;">Uso actual</th>
                                            <th style="min-width: 160px;">Uso propuesto</th>
                                            <th style="min-width: 115px;">Area lote</th>
                                            <th style="min-width: 130px;">Area constr.</th>
                                            <th style="min-width: 160px;">Valor catastral</th>
                                            <th style="min-width: 170px;">Valor comercial</th>
                                            <th style="min-width: 160px;">Canon ref.</th>
                                            <th style="min-width: 190px;">Fuente</th>
                                            <th style="min-width: 220px;">Observacion</th>
                                            <th class="vp-no-print" style="width: 54px;"></th>
                                        </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <small class="text-secondary d-block mt-2">El inmueble principal alimenta los campos legacy. La propuesta recibida se vincula explicitamente a un inmueble para evitar aplicar valores al activo equivocado.</small>
                            </div>
                            <h4 class="h6 fw-bold mb-2">Campos del inmueble principal / compatibilidad</h4>
                        <?php endif; ?>
                        <div class="vp-grid">
                            <?php foreach ($inputsCategoria as $inputClave => $input) {
                                if (is_string($inputClave) && str_starts_with($inputClave, '_')) {
                                    continue;
                                }
                                if (!is_array($input)) {
                                    continue;
                                }
                                $renderCampo($input);
                            } ?>
                        </div>
                        <?php if ((string)$tituloCategoria === '08 - Costos juridicos y afectaciones'): ?>
                            <textarea class="d-none" data-vp-text="costosJuridicosDetalle" id="vp-costos-juridicos-json"><?= e((string)$vpValor('costosJuridicosDetalle', '[]')) ?></textarea>
                            <div class="vp-card mt-3">
                                <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-2">
                                    <div>
                                        <h4 class="h6 fw-bold mb-1">Matriz generica de afectaciones</h4>
                                        <p class="text-secondary mb-0">Seleccione los tramites que aplican. El estimado se calcula como base x tasa y alimenta automaticamente los costos PRE.</p>
                                    </div>
                                    <div class="text-lg-end">
                                        <small class="text-secondary d-block">Total estimado juridico</small>
                                        <strong id="vp-legal-cost-total">$ 0</strong>
                                    </div>
                                </div>
                                <div class="vp-table-scroll" style="max-height: 420px;">
                                    <table class="table table-sm table-bordered align-middle vp-table vp-legal-table" id="vp-legal-costs-table">
                                        <thead>
                                        <tr>
                                            <th>Aplica</th>
                                            <th>Categoria</th>
                                            <th>Tramite / afectacion</th>
                                            <th>Base sugerida</th>
                                            <th>Fuente base</th>
                                            <th>Valor base</th>
                                            <th>Tasa</th>
                                            <th>Estimado</th>
                                        </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <small class="text-secondary d-block mt-2">Las tasas son referenciales del modulo de proyectos y deben ajustarse con soporte juridico, notarial, registral o cotizacion real.</small>
                            </div>
                        <?php endif; ?>
                    </div>
                    </div>
                    <?php $datosBaseIndice++; ?>
                <?php endforeach; ?>
                </div>
            </section>

            <section class="tab-pane fade" id="vp-panel-propuesta">
                <div class="vp-muted-box mb-3">
                    <strong>Despues se transcribe la propuesta del cliente.</strong> Aqui no se decide todavia; solo se deja visible
                    que paga en cada etapa y cual es el precio de opcion.
                </div>
                <ul class="nav nav-tabs vp-no-print flex-wrap gap-1 mb-3" id="vp-propuesta-subtabs" role="tablist">
                    <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#vp-propuesta-sub-clasificacion" type="button" role="tab">1. Clasificacion</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-propuesta-sub-canon" type="button" role="tab">2. Canon y opcion</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-propuesta-sub-escenarios" type="button" role="tab">3. Escenarios probabilisticos</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-propuesta-sub-contractuales" type="button" role="tab">4. Factores contractuales</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-propuesta-sub-genericos" type="button" role="tab">5. Factores genericos</button></li>
                    <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-propuesta-sub-cierre" type="button" role="tab">6. Cierre y comunicacion</button></li>
                </ul>
                <div class="tab-content" id="vp-propuesta-subtab-content">
                    <div class="tab-pane fade show active" id="vp-propuesta-sub-clasificacion" role="tabpanel">
                <div class="vp-card mb-3">
                    <h3 class="h6 fw-bold mb-2">Clasificacion de la propuesta</h3>
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="fw-bold text-primary" for="vp-tipoPropuesta">Tipo de propuesta</label>
                            <select id="vp-tipoPropuesta" class="form-select" data-vp-text="tipoPropuesta" title="Define que estructura de analisis se activa para la propuesta recibida.">
                                <?php $tipoPropuestaActual = (string)$vpValor('tipoPropuesta', 'arriendo_venta'); ?>
                                <option value="arriendo_venta" <?= $tipoPropuestaActual === 'arriendo_venta' ? 'selected' : '' ?>>03 - Arriendo con opcion de compra</option>
                                <option value="arriendo" <?= $tipoPropuestaActual === 'arriendo' ? 'selected' : '' ?>>01 - Arriendo solo</option>
                                <option value="venta" <?= $tipoPropuestaActual === 'venta' ? 'selected' : '' ?>>02 - Venta solo</option>
                                <option value="mixta" <?= $tipoPropuestaActual === 'mixta' ? 'selected' : '' ?>>04 - Mixta / estructurada</option>
                            </select>
                            <small class="text-secondary">Por ahora analizamos la opcion 03; las otras quedan estructuradas para pruebas posteriores.</small>
                        </div>
                        <div class="col-md-4">
                            <?php $propuestaInmuebleActual = (string)$vpValor('propuestaInmuebleReferencia', ''); ?>
                            <label class="fw-bold text-primary" for="vp-propuesta-inmueble-ref">Inmueble de la propuesta</label>
                            <select id="vp-propuesta-inmueble-ref" class="form-select" data-vp-text="propuestaInmuebleReferencia" title="Define a que inmueble opcionado pertenece la propuesta recibida.">
                                <option value="<?= e($propuestaInmuebleActual) ?>"><?= $propuestaInmuebleActual !== '' ? e($propuestaInmuebleActual) : 'Seleccione un inmueble' ?></option>
                            </select>
                            <small class="text-secondary" id="vp-propuesta-inmueble-status">Seleccione el inmueble antes de diligenciar valores de la propuesta.</small>
                        </div>
                        <div class="col-md-4">
                            <div class="vp-muted-box py-2">
                                <strong>Metodo de trabajo:</strong> primero entendemos la propuesta sola; despues la enfrentamos al flujo minimo que protege al propietario.
                            </div>
                        </div>
                    </div>
                </div>
                    </div>
                    <div class="tab-pane fade" id="vp-propuesta-sub-canon" role="tabpanel">
                <div class="vp-card mb-3">
                    <input type="hidden" data-vp="clienteM1_6" value="<?= e((string)$vpValor('clienteM1_6', 2000000)) ?>">
                    <input type="hidden" data-vp="clienteM7_24" value="<?= e((string)$vpValor('clienteM7_24', 5000000)) ?>">
                    <input type="hidden" data-vp="clienteA3_5" value="<?= e((string)$vpValor('clienteA3_5', 17000000)) ?>">
                    <input type="hidden" data-vp="clienteA6_15" value="<?= e((string)$vpValor('clienteA6_15', 20000000)) ?>">
                    <input type="hidden" id="vp-cliente-canon-serie-json" data-vp-text="clienteCanonSerieJson" value="<?= e((string)$vpValor('clienteCanonSerieJson', '')) ?>">

                    <div class="vp-muted-box mb-3" id="vp-propuesta-inmueble-canon-summary">
                        <strong>Inmueble de la propuesta:</strong> seleccione el inmueble en la clasificacion antes de diligenciar canon, opcion y garantias.
                    </div>

                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Serie de canon propuesta</h3>
                            <p class="text-secondary mb-0">Configura los tramos de canon por mes del proyecto. Los cuatro campos legacy quedan sincronizados solo como compatibilidad transitoria.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-self-start vp-no-print">
                            <input class="form-control form-control-sm" style="min-width: 230px;" id="vp-client-rent-new-name" type="text" placeholder="Nombre del nuevo tramo" title="Nombre libre para agregar una nueva fila de canon." data-vp-transient>
                            <button class="btn btn-outline-primary btn-sm" type="button" data-vp-add-client-rent-segment><i class="bi bi-plus-lg"></i> Agregar nombre/tramo</button>
                            <button class="btn btn-outline-secondary btn-sm" type="button" data-vp-reset-client-rent-segments><i class="bi bi-arrow-counterclockwise"></i> Restaurar guia</button>
                        </div>
                    </div>

                    <ul class="nav nav-tabs vp-no-print" role="tablist">
                        <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#vp-propuesta-serie-canon" type="button">Canon por tramos</button></li>
                        <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#vp-propuesta-opcion" type="button">Opcion y garantias</button></li>
                    </ul>

                    <div class="tab-content pt-3">
                        <div class="tab-pane fade show active" id="vp-propuesta-serie-canon">
                            <div class="vp-table-scroll">
                                <table class="table table-sm table-bordered align-middle vp-table mb-0" id="vp-client-rent-series-table">
                                    <thead>
                                        <tr>
                                            <th style="min-width: 260px;">Nombre editable</th>
                                            <th style="min-width: 105px;">Desde mes</th>
                                            <th style="min-width: 105px;">Hasta mes</th>
                                            <th style="min-width: 160px;">Canon</th>
                                            <th style="min-width: 150px;">Indexador</th>
                                            <th style="min-width: 135px;">Crec. anual</th>
                                            <th style="min-width: 220px;">Observacion</th>
                                            <th class="vp-no-print" style="width: 54px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $canonSerieInicial = [
                                            ['nombre' => 'Licenciamiento', 'desde_mes' => 1, 'hasta_mes' => 6, 'canon' => $vpValor('clienteM1_6', 2000000), 'indexador' => 'ninguno', 'crecimiento_anual' => 0, 'observacion' => 'Tramo inicial.'],
                                            ['nombre' => 'Obra o adecuaciones', 'desde_mes' => 7, 'hasta_mes' => 24, 'canon' => $vpValor('clienteM7_24', 5000000), 'indexador' => 'ninguno', 'crecimiento_anual' => 0, 'observacion' => 'Tramo de maduracion.'],
                                            ['nombre' => 'Canon estabilizado', 'desde_mes' => 25, 'hasta_mes' => $vpValor('mesEjercicio', 60), 'canon' => $vpValor('clienteA3_5', 17000000), 'indexador' => 'IPC', 'crecimiento_anual' => $vpValor('ipc', 0.04), 'observacion' => 'Hasta ejercicio de opcion.'],
                                            ['nombre' => 'Continuidad sin compra', 'desde_mes' => ((int)$vpValor('mesEjercicio', 60)) + 1, 'hasta_mes' => max(180, ((int)$vpValor('plazoAnos', 15)) * 12), 'canon' => $vpValor('clienteA6_15', 20000000), 'indexador' => 'IPC', 'crecimiento_anual' => $vpValor('ipc', 0.04), 'observacion' => 'Aplica si no compra.'],
                                        ];
                                        foreach ($canonSerieInicial as $segmento): ?>
                                            <tr data-vp-client-rent-segment>
                                                <td><input class="form-control form-control-sm" data-series-field="nombre" value="<?= e((string)$segmento['nombre']) ?>" placeholder="Nombre del tramo"></td>
                                                <td><input class="form-control form-control-sm text-end" inputmode="numeric" data-series-field="desde_mes" value="<?= e((string)$segmento['desde_mes']) ?>"></td>
                                                <td><input class="form-control form-control-sm text-end" inputmode="numeric" data-series-field="hasta_mes" value="<?= e((string)$segmento['hasta_mes']) ?>"></td>
                                                <td><input class="form-control form-control-sm text-end" inputmode="decimal" data-series-field="canon" value="<?= e((string)$segmento['canon']) ?>"></td>
                                                <td>
                                                    <select class="form-select form-select-sm" data-series-field="indexador">
                                                        <option value="ninguno" <?= $segmento['indexador'] === 'ninguno' ? 'selected' : '' ?>>Sin indexar</option>
                                                        <option value="IPC" <?= $segmento['indexador'] === 'IPC' ? 'selected' : '' ?>>IPC</option>
                                                        <option value="manual" <?= $segmento['indexador'] === 'manual' ? 'selected' : '' ?>>Manual</option>
                                                    </select>
                                                </td>
                                                <td><input class="form-control form-control-sm text-end" inputmode="decimal" data-series-field="crecimiento_anual" value="<?= e((string)$segmento['crecimiento_anual']) ?>"></td>
                                                <td><input class="form-control form-control-sm" data-series-field="observacion" value="<?= e((string)$segmento['observacion']) ?>"></td>
                                                <td class="text-center vp-no-print"><button class="btn btn-outline-danger btn-sm" type="button" data-vp-remove-client-rent-segment title="Eliminar tramo"><i class="bi bi-trash"></i></button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <small class="text-secondary d-block mt-2">Principio del motor: cuanto + cuando + suma/resta + escenario. Aqui parametrizamos cuanto y cuando; el escenario se elige en el Motor Maestro.</small>
                        </div>

                        <div class="tab-pane fade" id="vp-propuesta-opcion">
                            <div class="vp-grid">
                                <?php
                                $inputsPropuestaContrato = [
                                    ['precioOpcion', 'Precio opcion de compra', 3300000000, 'Precio propuesto para ejercicio.'],
                                    ['mesEjercicio', 'Mes de ejercicio', 60, 'Mes en que se puede ejercer la opcion.'],
                                    ['deposito', 'Deposito de garantia', 15000000, 'Reembolsable o imputable al precio.'],
                                    ['costoVenta', 'Otros costos porcentuales de venta', 0, 'Porcentaje adicional sobre precio no cubierto por escrituracion, retencion, registro o comision.'],
                                ];
                                foreach ($inputsPropuestaContrato as $input): ?>
                                    <div class="vp-input">
                                        <label for="vp-<?= e($input[0]) ?>"><?= e($input[1]) ?><i class="bi bi-info-circle" title="<?= e($input[3]) ?>"></i></label>
                                        <input id="vp-<?= e($input[0]) ?>" class="form-control" type="text" inputmode="decimal" data-vp="<?= e($input[0]) ?>" value="<?= e((string)$vpValor((string)$input[0], $input[2])) ?>" title="<?= e($input[3]) ?>">
                                        <small><?= e($input[3]) ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                    </div>
                    <div class="tab-pane fade" id="vp-propuesta-sub-escenarios" role="tabpanel">
                <div class="vp-card mt-3" id="vp-client-scenarios-card">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Escenarios probabilisticos de inversion del cliente</h3>
                            <p class="text-secondary mb-0">Diligencia aqui los supuestos del cliente. Cada fila alimenta el flujo mensual del numeral 4 en escenario conservador, base y optimista.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-self-start vp-no-print">
                            <button class="btn btn-primary btn-sm" type="button" data-vp-load-client-guide><i class="bi bi-lightbulb"></i> Cargar guia InversKC</button>
                        </div>
                    </div>
                    <?php
                    $baseEsc = [
                        'inversionEstimadaCliente' => (float)numero_seguro($vpValor('inversionEstimadaCliente', 1200000000)),
                        'costoEstudiosTramitesCliente' => (float)numero_seguro($vpValor('costoEstudiosTramitesCliente', 120000000)),
                        'plazoObrasClienteMeses' => (float)numero_seguro($vpValor('plazoObrasClienteMeses', 12)),
                        'mesInicioCapexCliente' => (float)numero_seguro($vpValor('mesInicioCapexCliente', 7)),
                        'mesInicioEstudiosCliente' => (float)numero_seguro($vpValor('mesInicioEstudiosCliente', 1)),
                        'plazoEstudiosClienteMeses' => (float)numero_seguro($vpValor('plazoEstudiosClienteMeses', 6)),
                        'mesInicioIngresoCliente' => (float)numero_seguro($vpValor('mesInicioIngresoCliente', 25)),
                        'mesAporteSaneamientoPredialCliente' => (float)numero_seguro($vpValor('mesAporteSaneamientoPredialCliente', 0)),
                        'aporteSaneamientoPredialCliente' => (float)numero_seguro($vpValor('aporteSaneamientoPredialCliente', 100000000)),
                        'flujoOperativoMensualCliente' => (float)numero_seguro($vpValor('flujoOperativoMensualCliente', 70000000)),
                        'factorFlujoOperacionInicialCliente' => (float)numero_seguro($vpValor('factorFlujoOperacionInicialCliente', 0.7)),
                        'tasaMinimaCliente' => (float)numero_seguro($vpValor('tasaMinimaCliente', 0.22)),
                        'valorEsperadoCompraCliente' => (float)numero_seguro($vpValor('valorEsperadoCompraCliente', 3900000000)),
                        'valorRecuperableMejorasCliente' => (float)numero_seguro($vpValor('valorRecuperableMejorasCliente', 150000000)),
                        'probRecuperacionMejorasCliente' => (float)numero_seguro($vpValor('probRecuperacionMejorasCliente', 0.70)),
                        'garantiaAdicionalCliente' => (float)numero_seguro($vpValor('garantiaAdicionalCliente', 50000000)),
                        'pagoInicialOpcionCliente' => (float)numero_seguro($vpValor('pagoInicialOpcionCliente', 0)),
                        'comisionInmobiliariaCliente' => (float)numero_seguro($vpValor('comisionInmobiliariaCliente', 3600000)),
                    ];
                    $escenarioDefault = static function (string $esc, string $clave) use ($baseEsc): float {
                        $guide = [
                            'inversionEstimadaCliente' => ['conservador' => 1450000000, 'base' => 1200000000, 'optimista' => 1000000000],
                            'costoEstudiosTramitesCliente' => ['conservador' => 180000000, 'base' => 120000000, 'optimista' => 80000000],
                            'plazoObrasClienteMeses' => ['conservador' => 18, 'base' => 12, 'optimista' => 7],
                            'mesInicioCapexCliente' => ['conservador' => 7, 'base' => 7, 'optimista' => 7],
                            'mesInicioEstudiosCliente' => ['conservador' => 1, 'base' => 1, 'optimista' => 1],
                            'plazoEstudiosClienteMeses' => ['conservador' => 6, 'base' => 6, 'optimista' => 4],
                            'mesInicioIngresoCliente' => ['conservador' => 25, 'base' => 25, 'optimista' => 19],
                            'mesAporteSaneamientoPredialCliente' => ['conservador' => 0, 'base' => 0, 'optimista' => 0],
                            'aporteSaneamientoPredialCliente' => ['conservador' => 0, 'base' => 100000000, 'optimista' => 205952123],
                            'flujoOperativoMensualCliente' => ['conservador' => 45000000, 'base' => 70000000, 'optimista' => 95000000],
                            'factorFlujoOperacionInicialCliente' => ['conservador' => 0.60, 'base' => 0.70, 'optimista' => 0.80],
                            'tasaMinimaCliente' => ['conservador' => 0.26, 'base' => 0.22, 'optimista' => 0.18],
                            'valorEsperadoCompraCliente' => ['conservador' => 3550000000, 'base' => 3900000000, 'optimista' => 4300000000],
                            'valorRecuperableMejorasCliente' => ['conservador' => 60000000, 'base' => 150000000, 'optimista' => 250000000],
                            'probRecuperacionMejorasCliente' => ['conservador' => 0.50, 'base' => 0.70, 'optimista' => 0.90],
                            'garantiaAdicionalCliente' => ['conservador' => 0, 'base' => 50000000, 'optimista' => 100000000],
                            'pagoInicialOpcionCliente' => ['conservador' => 0, 'base' => 0, 'optimista' => 100000000],
                            'comisionInmobiliariaCliente' => ['conservador' => 3600000, 'base' => 3600000, 'optimista' => 3600000],
                        ];
                        $value = (float)($guide[$clave][$esc] ?? ($baseEsc[$clave] ?? 0));
                        return in_array($clave, ['plazoObrasClienteMeses', 'mesInicioCapexCliente', 'mesInicioEstudiosCliente', 'plazoEstudiosClienteMeses', 'mesInicioIngresoCliente', 'mesAporteSaneamientoPredialCliente'], true) ? max(0, round($value)) : $value;
                    };
                    $escenariosCliente = [
                        'conservador' => ['label' => 'Conservador', 'prefix' => 'escConservador', 'help' => 'Mas costo, mas demora, menor caja o menor recuperacion.'],
                        'base' => ['label' => 'Base', 'prefix' => 'escBase', 'help' => 'Escenario razonable con la informacion disponible.'],
                        'optimista' => ['label' => 'Optimista', 'prefix' => 'escOptimista', 'help' => 'Menor costo, menor plazo, mejor caja o mayor recuperacion.'],
                    ];
                    $variablesEscenario = [
                        ['clave' => 'inversionEstimadaCliente', 'label' => 'Inversion obras / CAPEX', 'formato' => 'money', 'tooltip' => 'Dinero que el cliente estima invertir en adecuaciones. No es ingreso del propietario; es una variable para medir apalancamiento.', 'formula' => 'Flujo mensual obra = inversion / meses de obra'],
                        ['clave' => 'costoEstudiosTramitesCliente', 'label' => 'Estudios y tramites', 'formato' => 'money', 'tooltip' => 'Arquitectura, planos, renders, estudios, licencias y permisos. Puede variar por autoridad, alcance y tiempos.', 'formula' => 'Estudios mensuales = estudios / plazo estudios'],
                        ['clave' => 'plazoObrasClienteMeses', 'label' => 'Plazo obras / CAPEX', 'formato' => 'integer', 'tooltip' => 'Meses esperados para ejecutar la inversion de obra o adecuaciones. Afecta cuanto tiempo el cliente financia sin operar.', 'formula' => 'CAPEX mensual = CAPEX / plazo obras'],
                        ['clave' => 'mesInicioCapexCliente', 'label' => 'Mes inicio CAPEX / obras', 'formato' => 'integer', 'tooltip' => 'Digite solo el numero de mes, no pesos. Mes desde el cual se empieza a ejecutar la inversion de obra.', 'formula' => 'CAPEX mensual = CAPEX / plazo obras, desde mes inicio CAPEX'],
                        ['clave' => 'mesInicioEstudiosCliente', 'label' => 'Mes inicio estudios/licencias', 'formato' => 'integer', 'tooltip' => 'Digite solo el numero de mes, no pesos. Mes desde el cual se pagan estudios, disenos, licencias, permisos o tramites previos.', 'formula' => 'Estudios mensuales = estudios / plazo estudios, desde mes inicio estudios'],
                        ['clave' => 'plazoEstudiosClienteMeses', 'label' => 'Plazo estudios/licencias', 'formato' => 'integer', 'tooltip' => 'Meses durante los cuales se distribuyen estudios y tramites. Si se pagan de contado, usar plazo 1.', 'formula' => 'Estudios mensuales = estudios / plazo estudios'],
                        ['clave' => 'mesInicioIngresoCliente', 'label' => 'Mes inicio ingresos operativos', 'formato' => 'integer', 'tooltip' => 'Digite solo el numero de mes, no pesos. Antes de este mes el flujo operativo es cero.', 'formula' => 'Flujo operativo = 0 antes del mes de inicio; desde ese mes aplica flujo x factor'],
                        ['clave' => 'mesAporteSaneamientoPredialCliente', 'label' => 'Mes del aporte predial', 'formato' => 'integer', 'tooltip' => 'Digite solo el numero de mes, no pesos. Use 0 si el aporte se haria en la firma.', 'formula' => 'Aporte predial se registra en el mes indicado'],
                        ['clave' => 'aporteSaneamientoPredialCliente', 'label' => 'Aporte predial en pesos', 'formato' => 'money', 'tooltip' => 'Valor en pesos que el cliente asumiria para resolver paz y salvo. Si no cubre la deuda, queda brecha.', 'formula' => 'Brecha = deuda negociada - aporte cliente'],
                        ['clave' => 'flujoOperativoMensualCliente', 'label' => 'Flujo operativo mensual', 'formato' => 'money', 'tooltip' => 'Caja esperada del negocio antes de pagar arriendo. Es pronostico, por eso debe verse por escenarios.', 'formula' => 'Flujo operativo = 0 antes del inicio; luego flujo x factor de arranque'],
                        ['clave' => 'factorFlujoOperacionInicialCliente', 'label' => 'Factor operacion inicial', 'formato' => 'percent', 'tooltip' => 'Porcentaje del flujo estabilizado durante arranque. Reconoce que el negocio no nace al 100 %.', 'formula' => 'Flujo arranque = flujo operativo x factor'],
                        ['clave' => 'tasaMinimaCliente', 'label' => 'Tasa minima cliente', 'formato' => 'percent', 'tooltip' => 'Tasa exigida por el inversionista/cliente. Si no la informa, es supuesto del analista.', 'formula' => 'VPN = flujos descontados a esta tasa'],
                        ['clave' => 'valorEsperadoCompraCliente', 'label' => 'Valor esperado al comprar', 'formato' => 'money', 'tooltip' => 'Valor que tendria el activo/proyecto para el cliente al ejercer la opcion. Si queda en cero se usa precio de opcion.', 'formula' => 'Beneficio compra = valor esperado - precio opcion + deposito'],
                        ['clave' => 'valorRecuperableMejorasCliente', 'label' => 'Recuperable si no compra', 'formato' => 'money', 'tooltip' => 'Equipos, mobiliario o inversiones que el cliente podria recuperar si no compra. Mejoras adheridas no siempre son recuperables.', 'formula' => 'Final no compra = deposito + recuperable x probabilidad'],
                        ['clave' => 'probRecuperacionMejorasCliente', 'label' => 'Prob. recuperacion mejoras', 'formato' => 'percent', 'tooltip' => 'Probabilidad de que el valor recuperable realmente se materialice. Un valor de $60M con 50 % se lee como valor esperado de $30M.', 'formula' => 'Valor esperado recuperable = recuperable x probabilidad'],
                        ['clave' => 'garantiaAdicionalCliente', 'label' => 'Garantia adicional', 'formato' => 'money', 'tooltip' => 'Cobertura adicional a deposito: poliza, garantia bancaria, codeudor, fiducia u otra garantia cuantificable.', 'formula' => 'Cobertura = deposito + garantia adicional'],
                        ['clave' => 'pagoInicialOpcionCliente', 'label' => 'Prima opcion inicial', 'formato' => 'money', 'tooltip' => 'Pago no reembolsable o imputable por reservar la opcion. Compensa al propietario por inmovilizar el activo.', 'formula' => 'Compromiso inicial = deposito + prima + garantia + comision'],
                        ['clave' => 'comisionInmobiliariaCliente', 'label' => 'Comision asumida por cliente', 'formato' => 'money', 'tooltip' => 'Valor que el cliente ofrece pagar a la inmobiliaria. No es ingreso del propietario y debe separarse del flujo del dueno.', 'formula' => 'Comision = valor pactado asumido por cliente; no ingresa al propietario'],
                    ];
                    ?>
                    <div class="vp-table-scroll" style="max-height: 560px;">
                        <table class="table table-sm table-bordered align-middle vp-table">
                            <thead>
                            <tr>
                                <th>Variable</th>
                                <?php foreach ($escenariosCliente as $esc): ?>
                                    <th><?= e($esc['label']) ?> <i class="bi bi-info-circle" title="<?= e($esc['help']) ?>"></i></th>
                                <?php endforeach; ?>
                                <th>Calculo / lectura</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($variablesEscenario as $variable): ?>
                                <tr>
                                    <td class="fw-bold" style="min-width: 220px;"><?= e($variable['label']) ?> <i class="bi bi-info-circle" title="<?= e($variable['tooltip']) ?>"></i></td>
                                    <?php foreach ($escenariosCliente as $escClave => $esc): ?>
                                        <?php
                                        $fieldName = $esc['prefix'] . ucfirst($variable['clave']);
                                        $defaultValue = $escenarioDefault((string)$escClave, (string)$variable['clave']);
                                        ?>
                                        <td style="min-width: 170px;">
                                            <input class="form-control form-control-sm text-end" type="text" inputmode="decimal" data-vp="<?= e($fieldName) ?>" data-vp-format="<?= e($variable['formato']) ?>" value="<?= e((string)$vpValor($fieldName, $defaultValue)) ?>" title="<?= e($variable['tooltip']) ?>">
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="vp-scenario-reading" data-vp-scenario-reading="<?= e($variable['clave']) ?>" data-vp-scenario-formula="<?= e($variable['formula']) ?>">
                                        <span class="vp-formula-note"><?= e($variable['formula']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="vp-muted-box mt-3">
                        <strong>Lectura:</strong> el escenario no afirma una certeza. Solo dice: si la inversion, el plazo, el flujo y las garantias se comportan asi, el flujo del cliente queda de esta forma. Esa es la base para pedir mejor canon, mejor precio, prima, aporte predial o garantia.
                    </div>
                </div>
                    </div>
                    <div class="tab-pane fade" id="vp-propuesta-sub-contractuales" role="tabpanel">
                <div class="vp-card mb-3">
                    <?php
                    $factoresCualitativosCliente = [
                        ['clave' => 'destinoUsoCliente', 'label' => 'Destino / uso propuesto', 'default' => 'Apartahotel / hospedaje turistico en zona cercana al mar', 'tooltip' => 'Define licencias, riesgos, adecuaciones, permisos y compatibilidad urbanistica.', 'lectura' => 'Afecta permisos, riesgo operativo y compatibilidad del inmueble.'],
                        ['clave' => 'fuentePagoCompraCliente', 'label' => 'Fuente de pago compra', 'default' => 'Recursos propios, financiacion bancaria o inversionistas por confirmar', 'tooltip' => 'Permite medir la probabilidad real de que ejerza la opcion de compra.', 'lectura' => 'Si no esta clara, baja la probabilidad de compra.'],
                        ['clave' => 'tipoGarantiaCliente', 'label' => 'Tipo de garantia ofrecida', 'default' => 'Deposito de seguridad de $15.000.000; polizas a acordar; aplica como respaldo si aseguradora no aprueba.', 'tooltip' => 'Distingue garantias firmes de promesas sujetas a estudio o acuerdo posterior.', 'lectura' => 'Una garantia debil exige mayor prima, canon o cobertura.'],
                        ['clave' => 'polizasAseguradoraCliente', 'label' => 'Polizas / aseguradora', 'default' => 'El cliente indica que mantendra vigentes las polizas que se acuerden y entregara documentos a propietarios y aseguradora.', 'tooltip' => 'Si no hay aseguradora aprobada, el deposito de $15M puede ser insuficiente para cubrir el riesgo real.', 'lectura' => 'Debe quedar claro si hay poliza real o solo deposito sustituto.'],
                        ['clave' => 'alcanceObrasCliente', 'label' => 'Alcance de obras e inversion', 'default' => 'Supuesto guia: adecuacion para apartahotel, mejoras locativas, redes, habitaciones, mobiliario operativo, estudios, tramites y apertura. Requiere presupuesto, cronograma y soporte tecnico del cliente.', 'tooltip' => 'Sin este dato no sabemos si las mejoras agregan valor, deterioran el inmueble o solo sirven al negocio del cliente.', 'lectura' => 'Define si la inversion agrega valor al inmueble o solo apalanca el negocio del cliente.'],
                        ['clave' => 'tratamientoSaneamientoPredialCliente', 'label' => 'Tratamiento predial / catastro', 'default' => 'Supuesto guia: el cliente deberia proponer aporte, anticipo o pago imputable para resolver paz y salvo predial/catastral antes de licencias; si no cubre el total, queda brecha de negociacion.', 'tooltip' => 'Debe quedar por escrito porque el paz y salvo puede ser condicion practica para permisos, licencias y financiacion.', 'lectura' => 'Si no resuelve el paz y salvo, la propuesta nace con escollo operativo.'],
                        ['clave' => 'condicionesSuspensivasCliente', 'label' => 'Condiciones para obligarse', 'default' => 'Licencia de Curaduria Urbana, autorizacion IPCC y posibles restricciones de autoridad aeronautica por cercania al aeropuerto.', 'tooltip' => 'Toda condicion debe tener plazo, responsable, consecuencia y soporte.', 'lectura' => 'Cada condicion debe tener fecha limite y efecto si no se cumple.'],
                        ['clave' => 'terminacionLicenciaCliente', 'label' => 'Salida si niegan licencia', 'default' => 'Terminacion inmediata y automatica sin indemnizacion ni penalidad; el cliente restituye el inmueble y asume sus estudios y tramites.', 'tooltip' => 'Debe evaluarse si protege suficientemente al propietario frente a vacancia, desgaste, tiempo perdido y costos de restitucion.', 'lectura' => 'Si la salida no compensa al propietario, se negocia garantia o penalidad.'],
                        ['clave' => 'abonosAnticipadosCliente', 'label' => 'Abonos anticipados al precio', 'default' => 'Podran acordarse abonos anuales al precio antes del anio 5, de comun acuerdo entre las partes.', 'tooltip' => 'Debe definirse si son obligatorios u opcionales, imputables al precio, reembolsables o no reembolsables.', 'lectura' => 'Si son opcionales, no se cuentan como flujo cierto.'],
                        ['clave' => 'mejorasCliente', 'label' => 'Tratamiento de mejoras', 'default' => 'Las mejoras quedan en beneficio del inmueble al terminar el contrato, sin reclamo de valor, salvo terminacion por causa imputable al propietario.', 'tooltip' => 'Este punto evita discusiones al final del contrato o si no ejerce la compra.', 'lectura' => 'Define valor residual y obliga a separar mejoras adheridas de activos retirables.'],
                        ['clave' => 'observacionesCliente', 'label' => 'Observaciones del analista', 'default' => 'Supuestos guia InversKC para reunion: validar inversion real, plazo de licencias, flujo operativo, fuente de compra, garantias, tratamiento de predial y mejoras. No son datos confirmados por el cliente.', 'tooltip' => 'Trazabilidad del analisis comercial antes de pasar al benchmark del propietario.', 'lectura' => 'Registro interno de supuestos, pendientes y alertas.'],
                    ];
                    ?>
                    <h3 class="h6 fw-bold mt-3 mb-2">Factores contractuales y cualitativos</h3>
                    <div class="vp-table-scroll mt-3" style="max-height: 520px;">
                        <table class="table table-sm table-bordered align-middle vp-table">
                            <thead>
                            <tr>
                                <th>Factor contractual / cualitativo</th>
                                <th>Dato o criterio</th>
                                <th>Lectura para el flujo</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($factoresCualitativosCliente as $factor): ?>
                                <tr>
                                    <td class="fw-bold" style="min-width: 220px;"><?= e($factor['label']) ?> <i class="bi bi-info-circle" title="<?= e($factor['tooltip']) ?>"></i></td>
                                    <td style="min-width: 420px;">
                                        <textarea class="form-control form-control-sm" rows="2" data-vp-text="<?= e($factor['clave']) ?>" title="<?= e($factor['tooltip']) ?>"><?= e((string)$vpValor((string)$factor['clave'], $factor['default'])) ?></textarea>
                                    </td>
                                    <td class="text-secondary"><?= e($factor['lectura']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                    </div>
                    <div class="tab-pane fade" id="vp-propuesta-sub-genericos" role="tabpanel">
                <div class="vp-card mb-3">
                    <?php
                    $factoresGenericosCliente = [
                        ['clave' => 'mobiliario_dotacion', 'categoria' => 'Obra', 'factor' => 'Mobiliario y dotacion', 'inicio' => 'Mes de montaje o apertura', 'probabilidad' => 'Probabilidad de compra, reposicion o retiro', 'uso' => 'Separar activos retirables de mejoras adheridas.', 'movimiento' => 'egreso'],
                        ['clave' => 'contingencia_obra', 'categoria' => 'Obra', 'factor' => 'Contingencia de obra', 'inicio' => 'Durante CAPEX', 'probabilidad' => 'Probabilidad de sobrecosto', 'uso' => 'Modelar imprevistos sin inflar artificialmente el CAPEX base.', 'movimiento' => 'egreso'],
                        ['clave' => 'reproceso_licencias', 'categoria' => 'Licencias', 'factor' => 'Reproceso o ajuste por curaduria/IPCC', 'inicio' => 'Mes de tramite', 'probabilidad' => 'Probabilidad de requerimiento', 'uso' => 'Reconocer demoras o costos extra por aprobaciones.', 'movimiento' => 'egreso'],
                        ['clave' => 'vacancia_arranque', 'categoria' => 'Operacion', 'factor' => 'Vacancia de arranque', 'inicio' => 'Mes inicio ingresos', 'probabilidad' => 'Probabilidad de ocupacion real', 'uso' => 'Bajar flujo operativo si el negocio no arranca lleno.', 'movimiento' => 'egreso'],
                        ['clave' => 'gastos_apertura', 'categoria' => 'Operacion', 'factor' => 'Gastos de apertura', 'inicio' => 'Antes de operar', 'probabilidad' => 'Probabilidad de incurrir', 'uso' => 'Publicidad, personal, permisos menores, tecnologia o inventarios.', 'movimiento' => 'egreso'],
                        ['clave' => 'garantia_licencia_negada', 'categoria' => 'Riesgo juridico', 'factor' => 'Garantia por licencia negada', 'inicio' => 'Firma o inicio de tramite', 'probabilidad' => 'Probabilidad de negacion o demora', 'uso' => 'Compensar al propietario si el cliente se retira sin compra.', 'movimiento' => 'ingreso'],
                        ['clave' => 'descuento_predial', 'categoria' => 'Riesgo predial', 'factor' => 'Descuento o acuerdo de pago', 'inicio' => 'Mes de liquidacion oficial', 'probabilidad' => 'Probabilidad de obtener beneficio', 'uso' => 'No dejar el predial como fijo si puede existir negociacion soportada.', 'movimiento' => 'ingreso'],
                        ['clave' => 'abonos_anticipados', 'categoria' => 'Compra', 'factor' => 'Abonos anticipados al precio', 'inicio' => 'Mes pactado', 'probabilidad' => 'Obligatorio u opcional', 'uso' => 'Distinguir promesa de flujo cierto.', 'movimiento' => 'ingreso'],
                        ['clave' => 'ajuste_precio_ipc_avaluo', 'categoria' => 'Compra', 'factor' => 'Ajuste de precio por IPC o avaluo', 'inicio' => 'Mes de ejercicio', 'probabilidad' => 'Probabilidad de aplicar clausula', 'uso' => 'Evitar que el precio fijo capture toda la valorizacion para el cliente.', 'movimiento' => 'ingreso'],
                        ['clave' => 'costo_restitucion', 'categoria' => 'Salida', 'factor' => 'Costo de restitucion', 'inicio' => 'Terminacion o no compra', 'probabilidad' => 'Probabilidad de deterioro/reparacion', 'uso' => 'Medir costo si el inmueble vuelve al propietario.', 'movimiento' => 'egreso'],
                    ];
                    ?>
                    <h3 class="h6 fw-bold mt-3 mb-2">Factores genericos opcionales para futuros casos</h3>
                    <p class="text-secondary mb-2">Activa solo los factores que aplican al caso. La seleccion queda guardada en el analisis como parametrizacion, sin sustituir todavia los calculos legacy.</p>
                    <div class="vp-table-scroll mt-3" style="max-height: 360px;">
                        <table class="table table-sm table-bordered align-middle vp-table">
                            <thead>
                            <tr>
                                <th style="min-width: 120px;">Seleccion</th>
                                <th>Categoria</th>
                                <th>Factor posible</th>
                                <th style="min-width: 125px;">Suma / resta</th>
                                <th style="min-width: 160px;">Valor o %</th>
                                <th style="min-width: 150px;">Base</th>
                                <th style="min-width: 115px;">Mes inicio</th>
                                <th style="min-width: 115px;">Mes final</th>
                                <th style="min-width: 140px;">Probabilidad</th>
                                <th style="min-width: 220px;">Fuente</th>
                                <th style="min-width: 260px;">Observacion</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($factoresGenericosCliente as $factor): ?>
                                <?php
                                $fgClave = (string)$factor['clave'];
                                $fgPrefix = 'factorGenerico_' . $fgClave . '_';
                                $fgActivo = (string)$vpValor($fgPrefix . 'activo', '0');
                                $fgMovimiento = (string)$vpValor($fgPrefix . 'movimiento', $factor['movimiento']);
                                ?>
                                <tr>
                                    <td>
                                        <select class="form-select form-select-sm" data-vp-text="<?= e($fgPrefix) ?>activo" title="Define si este factor entra como supuesto particular del analisis.">
                                            <option value="0" <?= $fgActivo !== '1' ? 'selected' : '' ?>>No aplicar</option>
                                            <option value="1" <?= $fgActivo === '1' ? 'selected' : '' ?>>Aplicar</option>
                                        </select>
                                    </td>
                                    <td class="fw-bold"><?= e($factor['categoria']) ?></td>
                                    <td style="min-width: 260px;">
                                        <strong><?= e($factor['factor']) ?></strong>
                                        <small class="text-secondary d-block"><?= e($factor['uso']) ?></small>
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm" data-vp-text="<?= e($fgPrefix) ?>movimiento" title="Indica si suma o resta en el flujo cuando se lleve al motor.">
                                            <option value="egreso" <?= $fgMovimiento === 'egreso' ? 'selected' : '' ?>>Resta / egreso</option>
                                            <option value="ingreso" <?= $fgMovimiento === 'ingreso' ? 'selected' : '' ?>>Suma / ingreso</option>
                                        </select>
                                    </td>
                                    <td><input class="form-control form-control-sm text-end" type="text" inputmode="decimal" data-vp="<?= e($fgPrefix) ?>valor" data-vp-format="money" value="<?= e((string)$vpValor($fgPrefix . 'valor', 0)) ?>" title="Valor fijo o monto estimado del factor."></td>
                                    <td><input class="form-control form-control-sm" data-vp-text="<?= e($fgPrefix) ?>base" value="<?= e((string)$vpValor($fgPrefix . 'base', $factor['probabilidad'])) ?>" title="Base de calculo, condicion o criterio aplicable."></td>
                                    <td><input class="form-control form-control-sm text-end" type="text" inputmode="numeric" data-vp="<?= e($fgPrefix) ?>mes_inicio" data-vp-format="integer" value="<?= e((string)$vpValor($fgPrefix . 'mes_inicio', 0)) ?>" title="<?= e($factor['inicio']) ?>"></td>
                                    <td><input class="form-control form-control-sm text-end" type="text" inputmode="numeric" data-vp="<?= e($fgPrefix) ?>mes_final" data-vp-format="integer" value="<?= e((string)$vpValor($fgPrefix . 'mes_final', 0)) ?>" title="Mes final si el factor se distribuye en un periodo. Use 0 si es puntual."></td>
                                    <td><input class="form-control form-control-sm text-end" type="text" inputmode="decimal" data-vp="<?= e($fgPrefix) ?>probabilidad" data-vp-format="percent" value="<?= e((string)$vpValor($fgPrefix . 'probabilidad', 1)) ?>" title="<?= e($factor['probabilidad']) ?>"></td>
                                    <td><input class="form-control form-control-sm" data-vp-text="<?= e($fgPrefix) ?>fuente" value="<?= e((string)$vpValor($fgPrefix . 'fuente', '')) ?>" title="Fuente, soporte o responsable del supuesto."></td>
                                    <td><textarea class="form-control form-control-sm" rows="2" data-vp-text="<?= e($fgPrefix) ?>observacion" title="Detalle y trazabilidad del supuesto."><?= e((string)$vpValor($fgPrefix . 'observacion', '')) ?></textarea></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                    </div>
                    <div class="tab-pane fade" id="vp-propuesta-sub-cierre" role="tabpanel">
                <div class="vp-card mb-3">
                    <h3 class="h5 fw-bold mb-2">Checklist para solicitar al cliente</h3>
                    <p class="text-secondary mb-3">Preguntas para cerrar la lectura de la propuesta recibida antes de pasar a la defensa financiera del propietario.</p>
                    <div class="vp-table-scroll" style="max-height: 430px;">
                        <table class="table table-sm table-bordered align-middle vp-table">
                            <thead>
                            <tr>
                                <th>Pregunta al cliente</th>
                                <th>Por que importa</th>
                                <th>Impacto en el analisis</th>
                                <th>Respuesta / soporte pendiente</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $preguntasCliente = [
                                ['inversion', 'Cual es la inversion estimada y como se compone?', 'Explica el alivio inicial solicitado y la seriedad del plan.', 'Puede justificar meses de canon bajo, prima de opcion o garantias.'],
                                ['cronograma', 'Cual es el cronograma de licencias, obras y apertura?', 'Permite validar si las etapas de canon coinciden con la realidad operativa.', 'Afecta plazo, vacancia, fecha de opcion y riesgo de incumplimiento.'],
                                ['soportes', 'Que soportes entregan: presupuesto, planos, licencias, estudios, cotizaciones?', 'Sin soporte la inversion es una declaracion, no un supuesto verificable.', 'Reduce incertidumbre y ayuda a preparar contraoferta.'],
                                ['predial_catastro', 'Como proponen resolver el paz y salvo predial/catastral requerido para permisos?', 'Si el inmueble no esta a paz y salvo, la ejecucion puede bloquearse antes de construir.', 'Define si hay aporte, anticipo, descuento, condicion o brecha pendiente.'],
                                ['financiacion', 'Como financiaran la compra si ejercen la opcion?', 'Mide la probabilidad real de compra.', 'Afecta probabilidad de compra, garantias y condiciones suspensivas.'],
                                ['mejoras', 'Que pasa con las mejoras si no compran?', 'Define si agregan valor al inmueble o si generan costo de restitucion.', 'Afecta valor residual, true-up y obligaciones de entrega.'],
                                ['permisos', 'Que permisos o licencias condicionan la operacion?', 'Identifica riesgos que pueden frenar el contrato.', 'Afecta garantia por licencia negada y salida anticipada.'],
                                ['garantias', 'Que garantias reales ofrecen durante canon bajo y obras?', 'El propietario queda expuesto mientras recibe menos caja.', 'Afecta deposito, polizas, garantia bancaria o codeudor.'],
                                ['aseguradora', 'La aseguradora ya aprobo el estudio o solo se ofrecio deposito si no aprueba?', 'La propuesta condiciona el deposito al resultado del estudio de aseguradoras.', 'Define si hay poliza real, deposito sustituto o garantia insuficiente.'],
                                ['licencia_negada', 'Que compensacion recibe el propietario si niegan licencia despues de varios meses?', 'La propuesta habla de terminacion sin indemnizacion ni penalidad.', 'Afecta garantia de salida, vacancia y restitucion del inmueble.'],
                                ['abonos', 'Los abonos anuales al precio seran obligatorios, opcionales o solo posibles?', 'La propuesta dice que podran acordarse de comun acuerdo.', 'Afecta caja del propietario antes del anio 5 y seriedad de compra.'],
                                ['comision', 'La comision de $3.600.000 a la inmobiliaria queda por escrito y cuando se paga?', 'Es un ofrecimiento comercial distinto al flujo del propietario.', 'Evita confundir ingreso del propietario con ingreso de intermediacion.'],
                                ['precio', 'El precio de opcion es fijo, indexado o renegociable?', 'Un precio fijo puede transferir valorizacion futura al cliente.', 'Afecta brecha de precio fijo y estructura de contraoferta.'],
                            ];
                            foreach ($preguntasCliente as $pregunta): ?>
                                <tr>
                                    <td><?= e($pregunta[1]) ?></td>
                                    <td><?= e($pregunta[2]) ?></td>
                                    <td><?= e($pregunta[3]) ?></td>
                                    <td style="min-width: 260px;">
                                        <textarea class="form-control form-control-sm" rows="2" data-vp-text="respuestaCliente_<?= e($pregunta[0]) ?>" title="Respuesta o soporte pendiente del cliente"><?= e((string)$vpValor('respuestaCliente_' . $pregunta[0], '')) ?></textarea>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-card mt-3">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-2">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Comunicacion sugerida al cliente</h3>
                            <p class="text-secondary mb-0">Texto base para solicitar informacion faltante sin abrir negociacion todavia.</p>
                        </div>
                        <button class="btn btn-outline-primary btn-sm vp-no-print align-self-start" type="button" id="vp-copy-client-request"><i class="bi bi-clipboard"></i> Copiar</button>
                    </div>
                    <textarea class="form-control" rows="12" id="vp-client-request-message" readonly></textarea>
                </div>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="vp-panel-analisis-base">
                <div class="vp-muted-box mb-3">
                    <strong>Analisis de la propuesta base del cliente.</strong> Esta tabla mira la economia del proponente antes de compararla con el propietario:
                    inversion, estudios, canones pagados, flujo operativo esperado, valor de compra y flujos acumulados.
                </div>
                <div class="vp-card mb-3">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Lectura propia de la propuesta del cliente</h3>
                            <p class="text-secondary mb-0">Aqui si se analizan los datos diligenciados en el numeral 2: factores, formulas, resultados, faltantes y tablas de flujo.</p>
                        </div>
                        <span class="vp-pill warn align-self-start"><i class="bi bi-info-circle-fill"></i> Analisis base</span>
                    </div>
                    <div class="row g-3 mb-3" id="vp-client-proposal-kpis"></div>
                    <div class="row g-3 mb-3" id="vp-client-economics-kpis"></div>
                    <div class="vp-muted-box mb-3" id="vp-client-proposal-considerations"></div>
                    <h3 class="h6 fw-bold mb-2">Campos pendientes para cerrar el analisis</h3>
                    <div class="vp-table-scroll mb-3" style="max-height: 420px;">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-missing-fields-table">
                            <thead>
                            <tr>
                                <th>Campo requerido</th>
                                <th>Estado</th>
                                <th>Valor diligenciado</th>
                                <th>Para que sirve</th>
                                <th>Impacto si esta vacio</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <h3 class="h6 fw-bold mb-2">Factores, formulas y resultados</h3>
                    <div class="vp-table-scroll mb-3" style="max-height: 460px;">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-formula-table">
                            <thead>
                            <tr>
                                <th>Dato calculado</th>
                                <th>Formula</th>
                                <th>Valores usados</th>
                                <th>Resultado</th>
                                <th>Consideracion</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="vp-table-scroll" style="max-height: 420px;">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-proposal-table">
                            <thead>
                            <tr>
                                <th>Etapa</th>
                                <th>Meses</th>
                                <th>Canon base</th>
                                <th>Canon nominal etapa</th>
                                <th>Evento de compra</th>
                                <th>Total nominal acumulado</th>
                                <th>Lectura</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="row g-3 mb-3" id="vp-client-base-kpis"></div>
                <div class="vp-card mb-3">
                    <h3 class="h6 fw-bold mb-2">Tabla 1 - Valores proyectados por escenario</h3>
                    <p class="text-secondary mb-2">Traduce los datos probabilisticos del numeral 3 en cifras de trabajo. Aqui todavia no se concluye; solo se ve que implica cada supuesto.</p>
                    <div class="vp-muted-box mb-3">
                        <strong>Convencion:</strong> los meses son contados desde la firma. Mes 0 es firma; mes 1 es el primer mes contractual.
                        Los valores negativos del flujo son salidas del cliente y los positivos son ingresos, beneficios o recuperaciones.
                        Cuando un valor depende de probabilidad, la tabla muestra el valor esperado y no lo trata como certeza.
                    </div>
                    <div class="vp-table-scroll" style="max-height: 360px;">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-scenario-summary-table">
                            <thead>
                            <tr>
                                <th>Escenario</th>
                                <th>Probabilidad</th>
                                <th>Inversion + estudios</th>
                                <th>CAPEX mensual</th>
                                <th>Estudios mensual</th>
                                <th>Plazo</th>
                                <th>Inicio CAPEX</th>
                                <th>Inicio estudios</th>
                                <th>Inicio predial</th>
                                <th>Inicio ingresos</th>
                                <th>Aporte predial</th>
                                <th>Brecha predial</th>
                                <th>Flujo operativo</th>
                                <th>Flujo arranque</th>
                                <th>Tasa mensual</th>
                                <th>Beneficio compra</th>
                                <th>Prob. recuperacion</th>
                                <th>Recuperable esperado</th>
                                <th>Recuperacion no compra</th>
                                <th>Cobertura inicial</th>
                                <th>Lectura</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-card mb-3">
                    <h3 class="h6 fw-bold mb-2">Tabla 2 - Resultados y holgura de negociacion</h3>
                    <p class="text-secondary mb-2">Resume VPN/TIR del cliente y estima cuanto margen financiero podria soportar para mejorar la oferta sin destruir su propio escenario.</p>
                    <div class="vp-muted-box mb-3">
                        <strong>Formula de holgura:</strong> primero se toma el menor VPN entre comprar y no comprar. Si ese VPN es positivo, se reparte como canon adicional
                        entre el mes 25 y el mes de opcion, usando la tasa mensual del cliente. Si el menor VPN es negativo o cero, la holgura aparece en $0.
                    </div>
                    <div class="vp-table-scroll" style="max-height: 360px;">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-scenario-results-table">
                            <thead>
                            <tr>
                                <th>Escenario</th>
                                <th>VPN si compra <i class="bi bi-info-circle" title="Suma de flujos del cliente descontados a su tasa minima, asumiendo que compra en el mes de ejercicio."></i></th>
                                <th>TIR si compra <i class="bi bi-info-circle" title="Rentabilidad anual aproximada del flujo del cliente si ejerce la opcion de compra."></i></th>
                                <th>VPN si no compra <i class="bi bi-info-circle" title="Suma de flujos del cliente descontados a su tasa minima, asumiendo que continua como arrendatario y no compra."></i></th>
                                <th>TIR si no compra <i class="bi bi-info-circle" title="Rentabilidad anual aproximada del flujo del cliente si no adquiere el inmueble."></i></th>
                                <th>VPN vinculante <i class="bi bi-info-circle" title="Es el menor VPN entre el camino de compra y el camino de no compra. Se usa porque es el camino que mas limita la capacidad de mejorar la oferta."></i></th>
                                <th>Holgura canon M25-opcion <i class="bi bi-info-circle" title="Canon mensual adicional estimado que podria absorber el cliente desde el mes 25 hasta la opcion, usando el menor VPN positivo entre comprar y no comprar."></i></th>
                                <th>Holgura precio opcion <i class="bi bi-info-circle" title="Aumento teorico del precio de opcion equivalente al VPN vinculante llevado al mes de ejercicio."></i></th>
                                <th>Resultado esperado</th>
                                <th>Lectura</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-card mb-3">
                    <h3 class="h6 fw-bold mb-2">Detalle de soporte - Composicion del VPN del cliente</h3>
                    <p class="text-secondary mb-2">Desarma el resultado por fuentes de caja. Si falta tasa del cliente, el VPN queda pendiente. Si no hay valor esperado distinto, se usa el precio de opcion como valor pactado conservador.</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-vpn-components-table">
                            <thead>
                            <tr>
                                <th>Escenario</th>
                                <th>Componente</th>
                                <th>Formula</th>
                                <th>VP si compra</th>
                                <th>VP si no compra</th>
                                <th>Consideracion</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-card mb-3">
                    <h3 class="h6 fw-bold mb-2">Guia de lectura del flujo mensual</h3>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle vp-table">
                            <thead>
                            <tr>
                                <th>Columna</th>
                                <th>Formula</th>
                                <th>Lectura</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr><td>Inicial / garantias</td><td>-(deposito + prima + comision) en mes 0</td><td>Salida inicial del cliente; no toda es ingreso del propietario.</td></tr>
                            <tr><td>CAPEX / obras</td><td>-CAPEX / plazo obras, desde mes inicio CAPEX</td><td>Inversion de obra separada de estudios y licencias.</td></tr>
                            <tr><td>Estudios / licencias</td><td>-Estudios / plazo estudios, desde mes inicio estudios</td><td>Costos previos distribuidos en su propio calendario.</td></tr>
                            <tr><td>Saneamiento predial</td><td>- aporte cliente para paz y salvo predial en el mes indicado</td><td>Salida previa para habilitar permisos, licencias o compra si se pacta que el cliente la asume o anticipa.</td></tr>
                            <tr><td>Canon pagado</td><td>- canon mensual propuesto</td><td>Lo que el cliente paga al propietario.</td></tr>
                            <tr><td>Flujo operativo</td><td>Antes del mes inicio ingresos = $0; desde ese mes = flujo esperado x factor de arranque</td><td>Beneficio operativo estimado del cliente ubicado en el mes correcto.</td></tr>
                            <tr><td>Neto compra / recuperacion</td><td>Si compra: valor usado de compra - precio opcion + deposito. Si no compra: deposito + mejoras recuperables x probabilidad.</td><td>Valor terminal del camino evaluado, sin vender la recuperacion como certeza.</td></tr>
                            <tr><td>Flujo si compra</td><td>Inicial + CAPEX + estudios + predial + canon pagado + flujo operativo + neto compra</td><td>Flujo mensual del cliente si ejerce la opcion.</td></tr>
                            <tr><td>VP compra</td><td>Flujo si compra / (1 + tasa mensual cliente)^mes</td><td>Valor presente de cada mes.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-card">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Tabla 3 - Flujo tipo Excel por escenarios</h3>
                            <p class="text-secondary mb-0">Negativos son salidas del cliente; positivos son beneficios o recuperaciones estimadas. Se calcula para conservador, base y optimista.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 vp-no-print">
                            <button class="btn btn-outline-primary btn-sm" type="button" id="vp-toggle-client-base-flow"><i class="bi bi-table"></i> Ver todos los meses</button>
                        </div>
                    </div>
                    <div class="vp-table-scroll">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-client-base-flow-table">
                            <thead>
                            <tr>
                                <th>Escenario</th>
                                <th>Mes</th>
                                <th>Anio</th>
                                <th>Etapa</th>
                                <th>Inicial / garantias</th>
                                <th>CAPEX / obras</th>
                                <th>Estudios / licencias</th>
                                <th>Saneamiento predial</th>
                                <th>Canon pagado</th>
                                <th>Flujo operativo</th>
                                <th>Valor usado compra</th>
                                <th>Precio opcion</th>
                                <th>Deposito / recuperacion</th>
                                <th>Neto compra / recuperacion</th>
                                <th>Flujo si compra</th>
                                <th>Acum. compra</th>
                                <th>Flujo si no compra</th>
                                <th>Acum. no compra</th>
                                <th>Factor descuento</th>
                                <th>VP compra</th>
                                <th>VP no compra</th>
                                <th>Consideracion</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-muted-box mt-3" id="vp-client-base-considerations"></div>
            </section>

            <section class="tab-pane fade" id="vp-panel-contraoferta">
                <div class="vp-muted-box mb-3">
                    <strong>Aqui se arma la contraoferta.</strong> Puedes partir de la recomendacion del Excel o probar una version mas simple.
                    Cada cambio recalcula automaticamente compra, no compra, licencia negada y alivio para el cliente.
                </div>
                <div class="d-flex flex-wrap gap-2 mb-3 vp-no-print">
                    <button class="btn btn-outline-primary btn-sm" type="button" data-vp-preset="recomendada"><i class="bi bi-magic"></i> Usar contraoferta recomendada</button>
                    <button class="btn btn-outline-primary btn-sm" type="button" data-vp-preset="simple"><i class="bi bi-sliders"></i> Version simple sin true-up</button>
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-vp-preset="cliente"><i class="bi bi-arrow-counterclockwise"></i> Igualar propuesta del cliente</button>
                </div>
                <div class="vp-grid">
                    <?php
                    $inputsContra = [
                        ['coM1_6', 'Contraoferta canon meses 1 a 6', 2000000, 'Mantener bajo si se quiere conservar alivio inicial.'],
                        ['coM7_24', 'Contraoferta canon meses 7 a 24', 8000000, 'Sube parte del periodo de obra.'],
                        ['coA3_5', 'Contraoferta canon base anios 3 a 5', 19000000, 'Ajuste de operacion inicial.'],
                        ['coA6_15', 'Contraoferta canon base anios 6 a 15', 24500000, 'Aplica si no compra.'],
                        ['coPrecio', 'Contraoferta precio opcion', 3300000000, 'Puede mantenerse si otros elementos compensan.'],
                        ['primaHoy', 'Prima no reembolsable hoy', 0, 'Compensacion inmediata si no se sube precio.'],
                        ['trueUp', 'True-up mes 60 si no compra', 100000000, 'Pago compensatorio si no ejerce opcion.'],
                        ['garantiaLicencia', 'Garantia si licencia se niega', 80000000, 'Protege el costo de la salida temprana.'],
                        ['probCompra', 'Probabilidad de compra si licencia aprueba', 0.7, 'Solo para VPN esperado.'],
                        ['probLicencia', 'Probabilidad de aprobacion licencia', 0.8, 'Solo para VPN esperado.'],
                        ['alivioMinimo', 'Alivio minimo al cliente M1-24 VPN', 200000000, 'Restriccion comercial de negociacion.'],
                        ['perdidaMaxLicencia', 'Perdida maxima aceptada licencia', 80000000, 'Tolerancia del propietario si licencia falla.'],
                        ['vacanciaNegada', 'Vacancia si niegan licencia', 2, 'Meses antes de re-arrendar.'],
                        ['canonRearrendamiento', 'Canon re-arrendamiento si niegan licencia', 17000000, 'Canon despues de la negativa.'],
                    ];
                    foreach ($inputsContra as $input): ?>
                        <div class="vp-input">
                            <label for="vp-<?= e($input[0]) ?>"><?= e($input[1]) ?><i class="bi bi-info-circle" title="<?= e($input[3]) ?>"></i></label>
                            <input id="vp-<?= e($input[0]) ?>" class="form-control" type="text" inputmode="decimal" data-vp="<?= e($input[0]) ?>" value="<?= e((string)$vpValor((string)$input[0], $input[2])) ?>" title="<?= e($input[3]) ?>">
                            <small><?= e($input[3]) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="tab-pane fade" id="vp-panel-flujo">
                <div class="vp-muted-box mb-3">
                    <strong>Lectura tipo Excel.</strong> Esta tabla muestra mes a mes el flujo del propietario y permite explicar
                    donde se gana, donde se sacrifica caja y que efecto tiene conservar un precio de compra fijo en el tiempo.
                </div>
                <div class="row g-3 mb-3" id="vp-flow-kpis"></div>
                <div class="vp-card">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-2 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Flujo mensual proyectado</h3>
                            <p class="text-secondary mb-0">Incluye canon, costos del propietario, flujos de compra/no compra, valor descontado y acumulado.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 vp-no-print">
                            <button class="btn btn-outline-primary btn-sm" type="button" id="vp-toggle-flow"><i class="bi bi-table"></i> Ver todos los meses</button>
                        </div>
                    </div>
                    <div class="vp-table-scroll">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-flow-table">
                            <thead>
                            <tr>
                                <th>Mes</th>
                                <th>Anio</th>
                                <th>IPC usado</th>
                                <th>Canon espejo</th>
                                <th>Cliente</th>
                                <th>Contraoferta</th>
                                <th>Costos propietario</th>
                                <th>Flujo cliente compra</th>
                                <th>Flujo contra compra</th>
                                <th>Flujo contra no compra</th>
                                <th>Flujo desc. contra</th>
                                <th>Acum. contra</th>
                                <th>Valor inmueble estimado</th>
                                <th>Brecha precio fijo</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="vp-panel-resultados">
                <div class="vp-master-panel mb-3 vp-no-print" id="vp-master-panel">
                    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-3">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Motor Maestro</h3>
                            <p class="text-secondary mb-0">Vista sombra calculada en PHP. No reemplaza todavia el resultado legacy ni guarda snapshots oficiales.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-end">
                            <div class="vp-input mb-0">
                                <label for="vp-master-info-scenario">Escenario de informacion</label>
                                <select class="form-select form-select-sm vp-master-select" id="vp-master-info-scenario"></select>
                            </div>
                            <div class="vp-input mb-0">
                                <label for="vp-master-contract-scenario">Escenario contractual</label>
                                <select class="form-select form-select-sm vp-master-select" id="vp-master-contract-scenario"></select>
                            </div>
                        </div>
                    </div>
                    <div class="vp-save-status mb-2" id="vp-master-status">Cargando catalogos del motor...</div>
                    <div class="vp-master-kpis mb-3" id="vp-master-kpis"></div>
                    <div class="row g-3">
                        <div class="col-xl-4">
                            <div class="vp-card">
                                <h4 class="h6 fw-bold mb-2">Validacion legacy vs maestro</h4>
                                <div id="vp-master-compare" class="text-secondary">Pendiente de calculo.</div>
                            </div>
                        </div>
                        <div class="col-xl-4">
                            <div class="vp-card">
                                <h4 class="h6 fw-bold mb-2">Integridad</h4>
                                <div id="vp-master-integrity" class="text-secondary">Pendiente de calculo.</div>
                            </div>
                        </div>
                        <div class="col-xl-4">
                            <div class="vp-card">
                                <h4 class="h6 fw-bold mb-2">Academia contextual</h4>
                                <div id="vp-master-academy" class="text-secondary">Cargando fichas dinamicas...</div>
                            </div>
                        </div>
                    </div>
                    <div class="vp-card mt-3">
                        <h4 class="h6 fw-bold mb-2">Catalogo de factores disponible</h4>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle vp-table mb-0" id="vp-master-factors">
                                <thead>
                                <tr>
                                    <th>Activo</th>
                                    <th>Factor</th>
                                    <th>Ingreso/Egreso</th>
                                    <th>Metodo</th>
                                    <th>Valor</th>
                                    <th>Base</th>
                                    <th>Fuente</th>
                                    <th>Temporalidad</th>
                                    <th>Frecuencia</th>
                                    <th>Indexador</th>
                                    <th>Academia</th>
                                </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div id="vp-recommendation" class="vp-muted-box mb-3"></div>
                <div class="row g-3 mb-3" id="vp-kpis"></div>
                <div class="row g-3">
                    <div class="col-xl-7">
                        <div class="vp-card">
                            <h3 class="h5 fw-bold mb-3">Escenarios comparados</h3>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle vp-table" id="vp-scenarios-table">
                                    <thead>
                                    <tr>
                                        <th>Escenario</th>
                                        <th>VPN activo</th>
                                        <th>Delta vs benchmark</th>
                                        <th>Lectura</th>
                                    </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-5">
                        <div class="vp-card">
                            <h3 class="h5 fw-bold mb-3">Que proponer</h3>
                            <div id="vp-action-plan"></div>
                        </div>
                    </div>
                </div>
                <div class="vp-card mt-3">
                    <h3 class="h5 fw-bold mb-3">Frontera de negociacion</h3>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle vp-table" id="vp-frontier-table">
                            <thead>
                            <tr>
                                <th>Alternativa</th>
                                <th>M1-6</th>
                                <th>M7-24</th>
                                <th>A3-5</th>
                                <th>A6-15</th>
                                <th>Precio</th>
                                <th>True-up</th>
                                <th>Garantia</th>
                                <th>Delta esperado</th>
                                <th>Estado</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-3 vp-no-print">
                    <button class="btn btn-success" type="submit"><i class="bi bi-save"></i> Guardar borrador en base de datos</button>
                    <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir lectura</button>
                    <button class="btn btn-outline-primary" type="button" id="vp-copy-summary"><i class="bi bi-clipboard"></i> Copiar resumen para propuesta</button>
                </div>
                <p class="vp-print-note mt-2 mb-0">Esta vista es una herramienta de analisis. La decision contractual debe revisarse con los documentos, impuestos, estado juridico y autorizaciones aplicables.</p>
            </section>

            <section class="tab-pane fade" id="vp-panel-academia">
                <div class="vp-muted-box mb-3">
                    <strong>Academia rapida:</strong> el calculo no busca adivinar el futuro. Ordena los flujos de dinero mes a mes,
                    los trae a valor presente y compara cada camino contra el benchmark del propietario.
                </div>
                <div class="accordion" id="vp-academia">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-1">1. De donde sale el valor del inmueble usado</button></h2>
                        <div id="vp-acad-1" class="accordion-collapse collapse show" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>Si se digita un avaluo comercial, ese valor manda. Si no existe, el sistema compara dos soportes provisionales:</p>
                                <div class="vp-formula mb-2">Rentabilidad bruta del canon = canon mensual de referencia x 12 / valor comercial</div>
                                <div class="vp-formula mb-2">Valor implicito por renta = canon mensual de referencia x 12 / rentabilidad bruta del canon</div>
                                <div class="vp-formula mb-2">Valor de contraste catastral = avaluo catastral reportado en predial</div>
                                <div class="vp-formula">Valor inmueble usado = mayor entre valor implicito por renta y valor catastral, salvo que exista avaluo comercial manual</div>
                                <p class="mb-0 mt-2">No reemplaza un avaluo comercial; solo evita negociar sin piso tecnico mientras se completa la debida diligencia.</p>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-2">2. Que es VPN y por que no basta sumar canones</button></h2>
                        <div id="vp-acad-2" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>Un peso recibido hoy vale mas que un peso recibido dentro de cinco anios. Por eso cada flujo mensual se descuenta:</p>
                                <div class="vp-formula">Factor descuento del mes m = 1 / (1 + tasa mensual) ^ m</div>
                                <p class="mt-2 mb-0">La tasa mensual sale de la tasa anual objetivo: <span class="vp-formula d-inline-block py-1">tasa mensual = (1 + tasa anual) ^ (1/12) - 1</span></p>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-3">3. Como se lee la contraoferta</button></h2>
                        <div id="vp-acad-3" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>La contraoferta debe probar tres caminos:</p>
                                <ul>
                                    <li><strong>Si compra:</strong> el propietario recibe canon hasta mes 60 y precio de opcion.</li>
                                    <li><strong>Si no compra:</strong> el propietario conserva el inmueble, recibe canon hasta el anio 15 y puede exigir true-up.</li>
                                    <li><strong>Si niegan licencia:</strong> se mide el costo de salida temprana y la garantia contingente.</li>
                                </ul>
                                <p class="mb-0">El semaforo verde aparece cuando compra y no compra quedan al menos en cero frente al benchmark, la licencia no excede la perdida tolerada y el cliente conserva el alivio minimo pactado.</p>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-4">4. Como se optimiza la contraoferta</button></h2>
                        <div id="vp-acad-4" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>El modelo prueba combinaciones de canon, precio, prima, true-up y garantia hasta cumplir restricciones. Su objetivo es cambiar lo necesario para proteger al propietario sin volver inviable la negociacion.</p>
                                <div class="vp-formula">Minimizar indice de cambios, sujeto a: Delta compra >= 0, Delta no compra >= 0, Delta esperado >= 0, alivio cliente >= minimo y riesgo licencia dentro del limite.</div>
                                <p class="mb-0 mt-2">Por eso la salida tecnica se redondea comercialmente. Una contraoferta comprensible vale mas que un numero perfecto imposible de explicar.</p>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-deuda-predial">5. Deuda predial: prescripcion, intereses y beneficios</button></h2>
                        <div id="vp-acad-deuda-predial" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>Esta parte no promete una exoneracion automatica. Sirve para que el analista sepa que debe pedir expediente, revisar actuaciones de cobro y separar capital, intereses y vigencias.</p>
                                <div class="vp-formula mb-2">Prescripcion de accion de cobro: regla general de 5 anios, contados segun el titulo o acto que haga exigible la obligacion.</div>
                                <div class="vp-formula mb-2">Interrupcion: mandamiento de pago, facilidad de pago, concordato o liquidacion forzosa pueden reiniciar el conteo.</div>
                                <div class="vp-formula mb-2">Interes moratorio: se liquida por dia de retardo; la tasa del recibo debe quedar registrada con su periodo de vigencia.</div>
                                <div class="vp-formula mb-2">Ruta de analisis: pedir estado de cuenta detallado + expediente de cobro + actos de mandamiento/acuerdos de pago + beneficios distritales vigentes.</div>
                                <p class="mb-2">Fuentes de consulta para soportar el criterio:</p>
                                <ul class="mb-0">
                                    <li><a href="https://normograma.dian.gov.co/dian/compilacion/docs/estatuto_tributario.htm" target="_blank" rel="noopener">Estatuto Tributario, articulos 817, 818, 634 y 635</a></li>
                                    <li><a href="https://normograma.dian.gov.co/dian/compilacion/docs/oficio_dian_9475_2025.htm" target="_blank" rel="noopener">Concepto DIAN 9475 de 2025 sobre prescripcion e intereses</a></li>
                                    <li><a href="https://www.cartagena.gov.co/transparencia/213-normativa-aplicable/acuerdos-municipales-o-distritales/acuerdo-188-2025-reduccion-tasa-intereses" target="_blank" rel="noopener">Acuerdo 188 de 2025 de Cartagena como antecedente de reduccion de intereses</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-wacc-modelo">6. Uso de tasas en el modelo financiero</button></h2>
                        <div id="vp-acad-wacc-modelo" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>En el modelo no todas las tasas sirven para lo mismo. La regla practica es separar tasa de valoracion, tasa de deuda y tasa de castigo.</p>
                                <div class="vp-formula mb-2">Tasa que descuenta la propuesta = tasa minima exigida. Esta es la tasa principal del modelo para VPN, TIR comparada y decision financiera.</div>
                                <div class="vp-formula mb-2">Costo de deuda bancaria = costo de financiarse con banco. Solo entra al WACC segun el peso de deuda definido por el analista.</div>
                                <div class="vp-formula mb-2">Escudo fiscal = posible reduccion del costo de deuda si los intereses son deducibles. Si no esta confirmado, usar 0 %.</div>
                                <div class="vp-formula mb-2">Retorno exigido al patrimonio = lo minimo que espera el propietario por poner o comprometer su capital propio.</div>
                                <div class="vp-formula mb-2">Tasa de mora predial = tasa de castigo de Hacienda por no pagar a tiempo. No se usa para descontar todo el proyecto; se usa para proyectar la deuda predial si no se paga o no se negocia.</div>
                                <div class="vp-formula mb-2">WACC = % deuda x costo deuda neto + % patrimonio x retorno exigido al patrimonio.</div>
                                <div class="vp-formula">Tasa minima exigida = max(WACC + prima riesgo + prima iliquidez, piso de tasa minima).</div>
                                <p class="mb-0 mt-2">Lectura simple: si la mora predial cobra 27,66 % anual y nuestra tasa minima queda por debajo, el primer mensaje financiero es que la deuda predial es una urgencia; cada mes sin resolverla puede destruir valor antes de discutir la contraoferta.</p>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-costos-arriendo-venta">7. Costos de arriendo, venta y afectaciones</button></h2>
                        <div id="vp-acad-costos-arriendo-venta" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>La separacion evita cargarle al arriendo costos que solo existen si se vende, o dejar por fuera costos que aparecen todos los anios mientras el propietario conserva el inmueble.</p>
                                <div class="vp-formula mb-2">Arriendo: costos recurrentes = predial anual + factores sobre canon anual + otros gastos anuales.</div>
                                <div class="vp-formula mb-2">Venta: costos de cierre = avaluo + escrituracion + retencion + registro/beneficencia + comision + otros costos de cierre.</div>
                                <div class="vp-formula mb-2">Afectaciones: costo estimado = base juridica x tasa segun tramite, o cotizacion manual si ya existe soporte.</div>
                                <p class="mb-0">Lectura para el propietario: si no se vende, no se descuenta retencion ni escrituracion de venta. Si se vende, el precio pactado no es el dinero neto que recibe el propietario; primero se descuentan costos de cierre.</p>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vp-acad-cliente-preguntas">8. Preguntas para cerrar la propuesta del cliente</button></h2>
                        <div id="vp-acad-cliente-preguntas" class="accordion-collapse collapse" data-bs-parent="#vp-academia">
                            <div class="accordion-body">
                                <p>Antes de enfrentar la propuesta contra el propietario, conviene entender si la oferta del cliente esta completa, soportada y ejecutable.</p>
                                <div class="vp-formula mb-2">Inversion del cliente: no es ingreso del propietario. Solo se reconoce como beneficio si se pacta que las mejoras quedan, no se retiran y agregan valor comprobable al inmueble.</div>
                                <div class="vp-formula mb-2">Cronograma: los meses de canon bajo deben compararse contra el plazo real de licencias, obras, montaje y apertura.</div>
                                <div class="vp-formula mb-2">Fuente de pago: si la compra depende de banco, inversionista, fiducia o venta de otro activo, debe quedar como condicion con plazo y consecuencia.</div>
                                <div class="vp-formula mb-2">Garantias: deposito reembolsable, prima no reembolsable, poliza, garantia bancaria y codeudor no significan lo mismo. Deben separarse.</div>
                                <div class="vp-formula mb-2">Deposito condicionado a aseguradora: si el deposito opera solo cuando la aseguradora no aprueba, se debe confirmar cual es la garantia principal y cual es la sustituta.</div>
                                <div class="vp-formula mb-2">Licencia negada sin indemnizacion: si el contrato termina automaticamente, hay que medir vacancia, restitucion, desgaste, tiempo perdido y quien responde por danos o incumplimientos.</div>
                                <div class="vp-formula mb-2">Comision de intermediacion: si la asume el cliente a favor de la inmobiliaria, no debe contarse como ingreso del propietario ni como precio de compra.</div>
                                <div class="vp-formula mb-2">Abonos anticipados: si solo podran acordarse despues, no son flujo cierto. Para modelarlos deben quedar obligatorios, fechados, imputables y con consecuencia por incumplimiento.</div>
                                <div class="vp-formula mb-2">Mejoras: definir si quedan para el propietario, si se retiran, si se compensan o si se descuentan del precio de compra.</div>
                                <div class="vp-formula mb-2">VPN/TIR cliente: se estima con flujo operativo esperado menos canon, inversion y precio de compra. Si el cliente no entrega flujo operativo, el indicador es solo una simulacion interna.</div>
                                <div class="vp-formula mb-2">Alivio inicial del cliente: diferencia entre canon espejo y canon propuesto durante meses 1 a 24. Mide cuanto financiamiento economico esta pidiendo al propietario.</div>
                                <div class="vp-formula">Condiciones suspensivas: toda licencia, credito, aprobacion o permiso debe tener responsable, fecha limite y efecto si no se cumple.</div>
                                <p class="mb-0 mt-2">Lectura practica: mientras falten inversion, cronograma, fuente de pago, garantias, tratamiento de mejoras y solucion del predial/catastro, la propuesta puede describirse, pero no deberia presentarse como recomendacion final.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="vp-card mt-3">
                    <h3 class="h5 fw-bold mb-2">Mensaje sugerido para propietarios</h3>
                    <textarea class="form-control" rows="7" id="vp-owner-message" readonly></textarea>
                </div>
                <div class="vp-card mt-3">
                    <h3 class="h5 fw-bold mb-3">Celdas a modelar y trazabilidad</h3>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle vp-table">
                            <thead>
                            <tr>
                                <th>Campo de pantalla</th>
                                <th>Origen en Excel</th>
                                <th>Que busca</th>
                                <th>Para que sirve</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr><td>Canon mensual de referencia</td><td>01_Supuestos!B6</td><td>Canon alternativo del propietario.</td><td>Construye el benchmark actualizado con curva IPC.</td></tr>
                            <tr><td>Valor comercial manual</td><td>01_Supuestos!B29</td><td>Avaluo comercial real si existe.</td><td>Reemplaza el valor implicito; no se inventa.</td></tr>
                            <tr><td>Curva IPC anual</td><td>Supuesto ampliado InversKC</td><td>Evitar una sola inflacion plana.</td><td>Actualiza los canones con IPC anio 1, 2, 3 y largo plazo.</td></tr>
                            <tr><td>WACC tecnico</td><td>Supuesto ampliado InversKC</td><td>Calcular tasa minima exigida.</td><td>Explica el costo de deuda, patrimonio, riesgo e iliquidez.</td></tr>
                            <tr><td>Factor escudo fiscal deuda</td><td>Supuesto tributario verificable</td><td>No asumir beneficio fiscal automatico.</td><td>Permite usar 0 % si no hay soporte tributario o 100 % si el asesor lo valida.</td></tr>
                            <tr><td>Costos de arriendo</td><td>Supuesto operativo InversKC</td><td>Separar costos recurrentes de conservar el inmueble.</td><td>Proyecta predial, reparaciones, seguros y gestion sobre canon anual.</td></tr>
                            <tr><td>Costos de venta</td><td>Supuesto de cierre InversKC</td><td>Separar costos que solo aparecen si hay venta.</td><td>Descuenta avaluo, escrituracion, retencion, registro, comision y otros costos del precio recibido.</td></tr>
                            <tr><td>Costos juridicos y afectaciones</td><td>Proyecto capitulo juridico</td><td>Base de calculo x tasa segun tramite.</td><td>Permite estimar gravamenes, saneamientos y afectaciones que pueden bloquear la negociacion.</td></tr>
                            <tr><td>Rentabilidad bruta del canon</td><td>01_Supuestos!B30</td><td>Relacion canon anual / valor comercial.</td><td>Si no hay valor comercial, despeja valor implicito = canon anual / rentabilidad.</td></tr>
                            <tr><td>Serie de canon propuesta</td><td>01_Supuestos!B10:B13 traducido a tramos configurables</td><td>Transcribir los tramos ofrecidos por el cliente.</td><td>Mide si la propuesta original perjudica o no al propietario sin fijar rangos tecnicos.</td></tr>
                            <tr><td>Inversion estimada del cliente</td><td>Debida diligencia cliente</td><td>Entender el CAPEX que justifica alivios iniciales.</td><td>No es ingreso del propietario; sirve para pedir soportes y explicar etapas.</td></tr>
                            <tr><td>Plazo de obras, uso, fuente de pago y condiciones</td><td>Debida diligencia cliente</td><td>Medir si la propuesta es ejecutable.</td><td>Define riesgos de licencia, compra, garantias y salida.</td></tr>
                            <tr><td>Garantias, polizas y aseguradora</td><td>Propuesta original cliente</td><td>Separar deposito, polizas acordadas y aprobacion de aseguradora.</td><td>Permite saber si la cobertura es real o apenas pendiente de documentar.</td></tr>
                            <tr><td>Comision asumida por cliente</td><td>Propuesta original cliente</td><td>Registrar pago ofrecido a la inmobiliaria.</td><td>No entra al flujo del propietario; se separa como ingreso de intermediacion.</td></tr>
                            <tr><td>Salida si niegan licencia</td><td>Propuesta original cliente</td><td>Entender la condicion resolutoria y sus consecuencias.</td><td>Define vacancia, restitucion, garantia y posible compensacion.</td></tr>
                            <tr><td>Tratamiento de mejoras</td><td>Debida diligencia cliente</td><td>Saber si las mejoras quedan, se retiran o se compensan.</td><td>Afecta valor residual, true-up y obligaciones de entrega.</td></tr>
                            <tr><td>Precio de opcion y mes de ejercicio</td><td>01_Supuestos!B14:B15</td><td>Precio y momento de compra.</td><td>Calcula el camino si compra en el anio 5.</td></tr>
                            <tr><td>Contraoferta: canones, precio, prima, true-up y garantia</td><td>Modulo generico de contraoferta</td><td>Variables que se pueden negociar.</td><td>Busca que compra, no compra y licencia negada sean defendibles.</td></tr>
                            <tr><td>Probabilidad de compra y licencia</td><td>Modulo generico de riesgo</td><td>Supuestos de riesgo.</td><td>Calculan el delta esperado ponderado.</td></tr>
                            <tr><td>Alivio minimo al cliente</td><td>Regla comercial de negociacion</td><td>Beneficio de liquidez que se quiere conservar.</td><td>Evita una contraoferta financieramente buena pero comercialmente inviable.</td></tr>
                            <tr><td>Perdida maxima si licencia se niega</td><td>Politica de riesgo propietario</td><td>Riesgo aceptable del propietario.</td><td>Controla la garantia contingente por negativa de licencia.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="vp-card mt-3">
                    <h3 class="h5 fw-bold mb-3">Formulas visibles del modelo</h3>
                    <div class="vp-formula mb-2">Rentabilidad bruta del canon = canon mensual de referencia x 12 / valor comercial.</div>
                    <div class="vp-formula mb-2">Valor inmueble usado = valor comercial manual, si fue digitado; si no, max(canon mensual de referencia x 12 / rentabilidad bruta del canon, valor catastral).</div>
                    <div class="vp-formula mb-2">Valor catastral por m2 de terreno = valor catastral / area de terreno.</div>
                    <div class="vp-formula mb-2">Indice de construccion = area construida / area de terreno.</div>
                    <div class="vp-formula mb-2">Deuda predial total = capital predial adeudado + intereses predial adeudado.</div>
                    <div class="vp-formula mb-2">Valor negociado predial = capital adeudado x % capital a pagar + intereses adeudados x (1 - descuento intereses), salvo que exista liquidacion oficial manual.</div>
                    <div class="vp-formula mb-2">Costo deuda neto = costo deuda bancaria x (1 - impuesto x factor escudo fiscal deuda).</div>
                    <div class="vp-formula mb-2">WACC = % deuda x costo deuda neto + % patrimonio x retorno exigido al patrimonio.</div>
                    <div class="vp-formula mb-2">Tasa minima exigida = max(WACC + prima de riesgo + prima de iliquidez, piso tasa minima).</div>
                    <div class="vp-formula mb-2">Costo anual arriendo = predial anual + canon anual x (factor reparaciones + factor seguros + factor administracion) + otros gastos arriendo.</div>
                    <div class="vp-formula mb-2">Costo venta total = avaluo venta + precio venta x (escrituracion + retencion + registro/beneficencia + comision + otros porcentuales) + otros costos fijos venta.</div>
                    <div class="vp-formula mb-2">Costo juridico / afectacion = base de calculo juridico x tasa del tramite, o valor manual si ya existe cotizacion.</div>
                    <div class="vp-formula mb-2">Compromiso inicial cliente = deposito + prima/pago inicial por opcion + garantia adicional.</div>
                    <div class="vp-formula mb-2">Comision inmobiliaria asumida por cliente = ingreso de intermediacion; no se suma al flujo del propietario.</div>
                    <div class="vp-formula mb-2">Flujo mensual cliente = flujo operativo esperado - canon pagado - inversion mensual del proyecto.</div>
                    <div class="vp-formula mb-2">VPN cliente si compra = flujos mensuales cliente + valor esperado al comprar - precio opcion, descontados a tasa minima cliente.</div>
                    <div class="vp-formula mb-2">TIR cliente = tasa que hace cero el VPN de los flujos estimados del cliente.</div>
                    <div class="vp-formula mb-2">Alivio nominal cliente M1-24 = suma de max(canon espejo - canon propuesto, 0) durante los primeros 24 meses.</div>
                    <div class="vp-formula mb-2">Completitud cliente = campos criticos respondidos / campos criticos solicitados.</div>
                    <div class="vp-formula mb-2">Tasa mensual = (1 + tasa minima exigida) ^ (1/12) - 1.</div>
                    <div class="vp-formula mb-2">VPN escenario = suma de cada flujo mensual x factor de descuento mensual.</div>
                    <div class="vp-formula mb-2">TIR = tasa que hace que el valor presente de los flujos sea cero; se compara contra la tasa minima exigida.</div>
                    <div class="vp-formula mb-2">Delta vs benchmark = VPN del escenario evaluado - VPN de arrendar a canon de referencia + IPC.</div>
                    <div class="vp-formula mb-2">Delta esperado = prob. licencia x [prob. compra x delta compra + (1 - prob. compra) x delta no compra] + (1 - prob. licencia) x delta licencia negada.</div>
                    <div class="vp-formula mb-2">Brecha precio fijo = valor estimado del inmueble en el mes de compra - precio de opcion pactado.</div>
                    <div class="vp-formula">Alivio cliente M1-24 = VPN benchmark meses 1 a 24 - VPN de los canones de contraoferta meses 1 a 24.</div>
                </div>
            </section>
        </div>
    </div>
    </form>
</div>

<?php
$vpModuleAssets = [
    'assets/js/valoracion-propuestas/autosave.js',
    'assets/js/valoracion-propuestas/master-factors.js',
    'assets/js/valoracion-propuestas/master-academia.js',
    'assets/js/valoracion-propuestas/master-integrity.js',
    'assets/js/valoracion-propuestas/master-comparison.js',
    'assets/js/valoracion-propuestas/master-preview.js',
];
foreach ($vpModuleAssets as $vpModuleAsset):
    $vpModuleFile = __DIR__ . '/../../' . $vpModuleAsset;
    $vpModuleVersion = is_file($vpModuleFile) ? (string)filemtime($vpModuleFile) : (string)time();
?>
<script src="<?= e(asset_url($vpModuleAsset)) ?>?v=<?= e($vpModuleVersion) ?>"></script>
<?php endforeach; ?>

<script>
(function () {
    'use strict';

    const money = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
    const percent = new Intl.NumberFormat('es-CO', { style: 'percent', minimumFractionDigits: 1, maximumFractionDigits: 1 });
    const percentInput = new Intl.NumberFormat('es-CO', { style: 'percent', minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const integerInput = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 });
    const decimalInput = new Intl.NumberFormat('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
    const valuationBaseUrl = <?= json_encode(ruta_url('valoracion-propuestas', ['analisis_clave' => $analisisClave]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    window.vpInitialPayload = <?= json_encode($payloadGuardado, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}' ?>;
    const inputs = Array.from(document.querySelectorAll('[data-vp]'));
    const textInputs = Array.from(document.querySelectorAll('[data-vp-text]'));
    const saveForm = document.getElementById('vp-save-form');
    const saveStatus = document.getElementById('vp-save-status');
    const autosaveUrl = saveForm?.getAttribute('data-autosave-url') || '';
    const masterCatalogUrl = saveForm?.getAttribute('data-master-catalog-url') || '';
    const masterPreviewUrl = saveForm?.getAttribute('data-master-preview-url') || '';
    const academyUrl = saveForm?.getAttribute('data-academia-url') || '';
    const analysisKey = saveForm?.querySelector('[name="analisis_clave"]')?.value || 'VP';
    const initialRevision = Number(saveForm?.getAttribute('data-initial-revision') || 0);
    let autosaveController = null;
    let masterFactorsController = null;
    let masterAcademyController = null;
    let masterIntegrityController = null;
    let masterComparisonController = null;
    let masterPreviewController = null;

    function csrfValue() {
        return autosaveController?.csrfValue() || saveForm?.querySelector('[name="csrf_token"], [name="_token"]')?.value || '';
    }

    function updateSaveStatus(text, className) {
        autosaveController?.updateSaveStatus(text, className);
    }

    function markUnsavedChanges() {
        autosaveController?.markUnsavedChanges();
    }

    function markUnsavedFromEvent(event) {
        if (event?.target?.closest('[data-vp-transient]')) return;
        markUnsavedChanges();
    }

    function collectPayloadOnly() {
        syncPropertyOptionsJson();
        syncLegacyRentFieldsFromSeries();
        const payload = {};
        inputs.forEach(function (field) {
            payload[field.getAttribute('data-vp')] = parseNumericField(field);
        });
        textInputs.forEach(function (field) {
            payload[field.getAttribute('data-vp-text')] = field.value || '';
        });
        payload.inmuebles_opcionados = readPropertyOptions();
        payload.propuesta_inmueble = selectedProposalProperty();
        payload.cliente_canon_series = readClientRentSeries({ includeDrafts: true });
        payload.modelo_version = 'valoracion_propuestas_v5_cliente_escenarios_probabilisticos';
        payload.fuente_modelo = 'Modelo_generico_valoracion_propuestas_InversKC';
        payload.escenario_info_maestro_activo = document.getElementById('vp-master-info-scenario')?.value || '';
        payload.escenario_contrato_maestro_activo = document.getElementById('vp-master-contract-scenario')?.value || '';
        payload.master_factor_overrides = masterFactorOverrides();
        return payload;
    }

    function draftFormData(block, revision) {
        let payload = null;
        let resultPayload = null;
        try {
            recalculateLegalCostTable({ syncCostFields: legalDetailRows().length > 0 });
            const result = scenarioValues();
            payload = buildPayload();
            resultPayload = buildResultPayload(result);
        } catch (error) {
            payload = collectPayloadOnly();
            resultPayload = {
                autosave_partial: true,
                calculation_error: String(error && error.message ? error.message : error)
            };
        }
        const FormDataCtor = saveForm?.ownerDocument?.defaultView?.FormData || window.FormData;
        if (typeof FormDataCtor !== 'function') {
            throw new Error('FormData no esta disponible para construir el borrador.');
        }
        const formData = new FormDataCtor(saveForm);
        formData.set('csrf_token', csrfValue());
        formData.set('analisis_clave', analysisKey);
        formData.set('titulo', document.getElementById('vp-titulo')?.value || '');
        formData.set('payload_json', JSON.stringify(payload));
        formData.set('resultado_json', JSON.stringify(resultPayload));
        formData.set('revision', String(revision ?? autosaveController?.currentRevision() ?? initialRevision));
        formData.set('bloque', block || 'formulario');
        return { formData, payload, resultPayload };
    }

    function restorePendingDraft() {
        autosaveController?.restorePendingDraft();
        renderPropertyOptions(propertyOptionsFromPayload());
        refreshProposalPropertySelector();
    }

    function scheduleAutosave(block) {
        autosaveController?.scheduleAutosave(block);
    }

    const presets = {
        recomendada: { coM1_6: 2000000, coM7_24: 8000000, coA3_5: 19000000, coA6_15: 24500000, coPrecio: 3300000000, primaHoy: 0, trueUp: 100000000, garantiaLicencia: 80000000 },
        simple: { coM1_6: 2000000, coM7_24: 9000000, coA3_5: 20000000, coA6_15: 25000000, coPrecio: 3300000000, primaHoy: 0, trueUp: 0, garantiaLicencia: 80000000 },
        cliente: { coM1_6: 2000000, coM7_24: 5000000, coA3_5: 17000000, coA6_15: 20000000, coPrecio: 3300000000, primaHoy: 0, trueUp: 0, garantiaLicencia: 0 }
    };
    const clientSimulations = {
        conservador: {
            inversionEstimadaCliente: 600000000,
            costoEstudiosTramitesCliente: 80000000,
            plazoObrasClienteMeses: 24,
            mesInicioCapexCliente: 7,
            mesInicioEstudiosCliente: 1,
            plazoEstudiosClienteMeses: 6,
            mesInicioIngresoCliente: 25,
            mesAporteSaneamientoPredialCliente: 0,
            flujoOperativoMensualCliente: 42000000,
            factorFlujoOperacionInicialCliente: 0.6,
            tasaMinimaCliente: 0.24,
            valorEsperadoCompraCliente: 3600000000,
            valorRecuperableMejorasCliente: 120000000,
            probRecuperacionMejorasCliente: 0.5,
            aporteSaneamientoPredialCliente: 0,
            garantiaAdicionalCliente: 0,
            pagoInicialOpcionCliente: 0
        },
        base: {
            inversionEstimadaCliente: 1000000000,
            costoEstudiosTramitesCliente: 120000000,
            plazoObrasClienteMeses: 24,
            mesInicioCapexCliente: 7,
            mesInicioEstudiosCliente: 1,
            plazoEstudiosClienteMeses: 6,
            mesInicioIngresoCliente: 25,
            mesAporteSaneamientoPredialCliente: 0,
            flujoOperativoMensualCliente: 65000000,
            factorFlujoOperacionInicialCliente: 0.7,
            tasaMinimaCliente: 0.2,
            valorEsperadoCompraCliente: 3900000000,
            valorRecuperableMejorasCliente: 180000000,
            probRecuperacionMejorasCliente: 0.7,
            aporteSaneamientoPredialCliente: 100000000,
            garantiaAdicionalCliente: 0,
            pagoInicialOpcionCliente: 0
        },
        alta: {
            inversionEstimadaCliente: 1500000000,
            costoEstudiosTramitesCliente: 180000000,
            plazoObrasClienteMeses: 24,
            mesInicioCapexCliente: 7,
            mesInicioEstudiosCliente: 1,
            plazoEstudiosClienteMeses: 4,
            mesInicioIngresoCliente: 25,
            mesAporteSaneamientoPredialCliente: 0,
            flujoOperativoMensualCliente: 95000000,
            factorFlujoOperacionInicialCliente: 0.75,
            tasaMinimaCliente: 0.18,
            valorEsperadoCompraCliente: 4300000000,
            valorRecuperableMejorasCliente: 250000000,
            probRecuperacionMejorasCliente: 0.9,
            aporteSaneamientoPredialCliente: 205952123,
            garantiaAdicionalCliente: 50000000,
            pagoInicialOpcionCliente: 0
        }
    };
    const clientScenarioDefs = [
        { key: 'conservador', label: 'Conservador', prefix: 'escConservador', probability: 0.3, css: 'bad' },
        { key: 'base', label: 'Base', prefix: 'escBase', probability: 0.5, css: 'warn' },
        { key: 'optimista', label: 'Optimista', prefix: 'escOptimista', probability: 0.2, css: 'good' }
    ];
    const clientScenarioVariables = [
        'inversionEstimadaCliente',
        'costoEstudiosTramitesCliente',
        'plazoObrasClienteMeses',
        'mesInicioCapexCliente',
        'mesInicioEstudiosCliente',
        'plazoEstudiosClienteMeses',
        'mesInicioIngresoCliente',
        'mesAporteSaneamientoPredialCliente',
        'aporteSaneamientoPredialCliente',
        'flujoOperativoMensualCliente',
        'factorFlujoOperacionInicialCliente',
        'tasaMinimaCliente',
        'valorEsperadoCompraCliente',
        'valorRecuperableMejorasCliente',
        'probRecuperacionMejorasCliente',
        'garantiaAdicionalCliente',
        'pagoInicialOpcionCliente',
        'comisionInmobiliariaCliente'
    ];
    const clientGuideBaseFields = {
        inversionEstimadaCliente: 1200000000,
        costoEstudiosTramitesCliente: 120000000,
        plazoObrasClienteMeses: 12,
        mesInicioCapexCliente: 7,
        mesInicioEstudiosCliente: 1,
        plazoEstudiosClienteMeses: 6,
        mesInicioIngresoCliente: 25,
        mesAporteSaneamientoPredialCliente: 0,
        aporteSaneamientoPredialCliente: 100000000,
        flujoOperativoMensualCliente: 70000000,
        factorFlujoOperacionInicialCliente: 0.70,
        tasaMinimaCliente: 0.22,
        valorEsperadoCompraCliente: 3900000000,
        valorRecuperableMejorasCliente: 150000000,
        probRecuperacionMejorasCliente: 0.70,
        garantiaAdicionalCliente: 50000000,
        pagoInicialOpcionCliente: 0,
        comisionInmobiliariaCliente: 3600000
    };
    const clientGuideTextFields = {
        destinoUsoCliente: 'Apartahotel / hospedaje turistico en zona cercana al mar',
        fuentePagoCompraCliente: 'Recursos propios, financiacion bancaria o inversionistas por confirmar',
        alcanceObrasCliente: 'Supuesto guia: adecuacion para apartahotel, mejoras locativas, redes, habitaciones, mobiliario operativo, estudios, tramites y apertura. Requiere presupuesto, cronograma y soporte tecnico del cliente.',
        tratamientoSaneamientoPredialCliente: 'Supuesto guia: el cliente deberia proponer aporte, anticipo o pago imputable para resolver paz y salvo predial/catastral antes de licencias; si no cubre el total, queda brecha de negociacion.',
        observacionesCliente: 'Supuestos guia InversKC para reunion: validar inversion real, plazo de licencias, flujo operativo, fuente de compra, garantias, tratamiento de predial y mejoras. No son datos confirmados por el cliente.'
    };
    const clientGuideScenarioFields = {
        conservador: {
            inversionEstimadaCliente: 1450000000,
            costoEstudiosTramitesCliente: 180000000,
            plazoObrasClienteMeses: 18,
            mesInicioCapexCliente: 7,
            mesInicioEstudiosCliente: 1,
            plazoEstudiosClienteMeses: 6,
            mesInicioIngresoCliente: 25,
            mesAporteSaneamientoPredialCliente: 0,
            aporteSaneamientoPredialCliente: 0,
            flujoOperativoMensualCliente: 45000000,
            factorFlujoOperacionInicialCliente: 0.60,
            tasaMinimaCliente: 0.26,
            valorEsperadoCompraCliente: 3550000000,
            valorRecuperableMejorasCliente: 60000000,
            probRecuperacionMejorasCliente: 0.50,
            garantiaAdicionalCliente: 0,
            pagoInicialOpcionCliente: 0,
            comisionInmobiliariaCliente: 3600000
        },
        base: {
            inversionEstimadaCliente: 1200000000,
            costoEstudiosTramitesCliente: 120000000,
            plazoObrasClienteMeses: 12,
            mesInicioCapexCliente: 7,
            mesInicioEstudiosCliente: 1,
            plazoEstudiosClienteMeses: 6,
            mesInicioIngresoCliente: 25,
            mesAporteSaneamientoPredialCliente: 0,
            aporteSaneamientoPredialCliente: 100000000,
            flujoOperativoMensualCliente: 70000000,
            factorFlujoOperacionInicialCliente: 0.70,
            tasaMinimaCliente: 0.22,
            valorEsperadoCompraCliente: 3900000000,
            valorRecuperableMejorasCliente: 150000000,
            probRecuperacionMejorasCliente: 0.70,
            garantiaAdicionalCliente: 50000000,
            pagoInicialOpcionCliente: 0,
            comisionInmobiliariaCliente: 3600000
        },
        optimista: {
            inversionEstimadaCliente: 1000000000,
            costoEstudiosTramitesCliente: 80000000,
            plazoObrasClienteMeses: 7,
            mesInicioCapexCliente: 7,
            mesInicioEstudiosCliente: 1,
            plazoEstudiosClienteMeses: 4,
            mesInicioIngresoCliente: 19,
            mesAporteSaneamientoPredialCliente: 0,
            aporteSaneamientoPredialCliente: 205952123,
            flujoOperativoMensualCliente: 95000000,
            factorFlujoOperacionInicialCliente: 0.80,
            tasaMinimaCliente: 0.18,
            valorEsperadoCompraCliente: 4300000000,
            valorRecuperableMejorasCliente: 250000000,
            probRecuperacionMejorasCliente: 0.90,
            garantiaAdicionalCliente: 100000000,
            pagoInicialOpcionCliente: 100000000,
            comisionInmobiliariaCliente: 3600000
        }
    };
    const legalBaseLabels = {
        valor_terreno: 'Valor terreno',
        valor_inmueble_completo: 'Valor inmueble completo',
        valor_catastral_total: 'Valor catastral total',
        valor_comercial_inmueble: 'Valor comercial inmueble',
        valor_gravamen: 'Valor del gravamen',
        valor_acto_juridico: 'Valor del acto juridico',
        tarifa_fija_honorarios: 'Tarifa fija / honorarios',
        otro: 'Otro'
    };
    const legalCostCatalog = [
        { categoria: 'gravamen', tipo: 'hipoteca', label: 'Hipoteca', tasa: 0.0035, fuente: 'valor_gravamen', ayuda: 'Usa primero el valor garantizado o cuantia de la hipoteca. Si no existe, usa valor comercial como referencia preliminar.' },
        { categoria: 'gravamen', tipo: 'embargo', label: 'Embargo', tasa: 0.0025, fuente: 'valor_gravamen', ayuda: 'Usa la cuantia del embargo o proceso. Si no esta disponible, usa valor catastral o comercial como aproximacion.' },
        { categoria: 'gravamen', tipo: 'servidumbre', label: 'Servidumbre', tasa: 0.0020, fuente: 'valor_acto_juridico', ayuda: 'Usa el valor de la afectacion o negociacion de la servidumbre. Si no existe, solicita concepto o avaluo de afectacion.' },
        { categoria: 'gravamen', tipo: 'usufructo', label: 'Usufructo', tasa: 0.0030, fuente: 'valor_acto_juridico', ayuda: 'Usa el valor del derecho de usufructo o del acto juridico; si no existe, deja observacion y usa valor comercial.' },
        { categoria: 'gravamen', tipo: 'patrimonio_familia', label: 'Patrimonio de familia', tasa: 0.0015, fuente: 'valor_catastral_total', ayuda: 'Usa valor catastral como referencia inicial si el tramite lo acepta; ajusta si hay soporte comercial.' },
        { categoria: 'gravamen', tipo: 'afectacion_vivienda_familiar', label: 'Afectacion vivienda familiar', tasa: 0.0015, fuente: 'valor_catastral_total', ayuda: 'Usa valor catastral como referencia inicial; cambia la base si el tramite exige valor del acto u honorarios.' },
        { categoria: 'saneamiento', tipo: 'levantamiento_gravamen', label: 'Levantamiento de gravamen', tasa: 0.0020, fuente: 'valor_gravamen', ayuda: 'Usa el valor del gravamen a levantar. Si es gestion simple sin cuantia clara, usa tarifa fija u honorarios.' },
        { categoria: 'saneamiento', tipo: 'sucesion_y_particion', label: 'Sucesion y particion', tasa: 0.0120, fuente: 'valor_comercial_inmueble', ayuda: 'Usa masa sucesoral o valor comercial inmueble. Si solo tienes catastro, usa valor catastral como base preliminar.' },
        { categoria: 'saneamiento', tipo: 'aclaracion_linderos_area', label: 'Aclaracion de linderos / area', tasa: 0.0080, fuente: 'tarifa_fija_honorarios', ayuda: 'Normalmente depende de topografia, abogado, notaria, registro y tramite. Es mejor usar cotizacion fija cuando exista.' },
        { categoria: 'saneamiento', tipo: 'desenglobe_reenglobe', label: 'Desenglobe / reenglobe', tasa: 0.0060, fuente: 'valor_acto_juridico', ayuda: 'Usa valor del acto si existe. Si no, estima por honorarios, topografia, curaduria, notaria y registro.' },
        { categoria: 'saneamiento', tipo: 'formalizacion_titulo', label: 'Formalizacion de titulo', tasa: 0.0100, fuente: 'valor_acto_juridico', ayuda: 'Usa valor del acto juridico o del inmueble segun soporte. Si no hay cuantia, usa tarifa fija u honorarios preliminar.' }
    ];

    function inferFormat(name) {
        const percentFields = ['capRate', 'apreciacion', 'tarifaPredial', 'descuentoInteresesPredialPct', 'porcentajeCapitalPredialAPagar', 'tasaInteresMoraPredialAnual', 'tasaInteresMoraPredialDiaria', 'ipcAno1', 'ipcAno2', 'ipcAno3', 'ipc', 'deudaPct', 'costoDeuda', 'impuestoRenta', 'escudoFiscalDeuda', 'costoPatrimonio', 'tasaPolitica', 'primaRiesgo', 'primaIliquidez', 'factorMantenimientoCanon', 'factorSegurosCanon', 'factorAdministracionCanon', 'gastosEscrituracionPct', 'retencionFuenteVentaPct', 'registroBeneficenciaPct', 'comisionVentaPct', 'perdidaRecaudo', 'costoVenta', 'factorFlujoOperacionInicialCliente', 'tasaMinimaCliente', 'probCompra', 'probLicencia'];
        const integerFields = ['areaTerreno', 'areaConstruida', 'anioInicialDeudaPredial', 'anioFinalDeudaPredial', 'plazoObrasClienteMeses', 'mesInicioCapexCliente', 'mesInicioEstudiosCliente', 'plazoEstudiosClienteMeses', 'mesInicioIngresoCliente', 'mesAporteSaneamientoPredialCliente', 'mesEjercicio', 'vacanciaNegada'];
        if (percentFields.includes(name)) return 'percent';
        if (integerFields.includes(name)) return 'integer';
        if (name === 'plazoAnos') return 'decimal';
        return 'money';
    }

    function fieldFormat(field) {
        return field.getAttribute('data-vp-format') || inferFormat(field.getAttribute('data-vp') || '');
    }

    function parseLocaleNumber(raw, format) {
        if (raw === null || raw === undefined) return 0;
        let text = String(raw).trim();
        if (text === '') return 0;
        const hasPercent = text.includes('%');
        let cleaned = text.replace(/[^\d,.\-]/g, '');

        const comma = cleaned.lastIndexOf(',');
        const dot = cleaned.lastIndexOf('.');
        if (comma >= 0 && dot >= 0) {
            cleaned = comma > dot ? cleaned.replace(/\./g, '').replace(',', '.') : cleaned.replace(/,/g, '');
        } else if (comma >= 0) {
            const parts = cleaned.split(',');
            const decimal = parts.pop();
            cleaned = parts.join('') + '.' + decimal;
        } else if ((cleaned.match(/\./g) || []).length > 1) {
            cleaned = cleaned.replace(/\./g, '');
        } else if (dot >= 0 && cleaned.length - dot - 1 === 3 && Math.abs(Number(cleaned.replace('.', ''))) >= 1000) {
            cleaned = cleaned.replace('.', '');
        }

        let value = Number(cleaned);
        if (!Number.isFinite(value)) value = 0;
        if (format === 'percent' && (hasPercent || Math.abs(value) > 1)) {
            value = value / 100;
        }
        return value;
    }

    function parseNumericField(field) {
        return parseLocaleNumber(field.value, fieldFormat(field));
    }

    function val(name) {
        let field = document.querySelector('[data-vp="' + name + '"]');
        if (!field && clientScenarioVariables.includes(name)) {
            field = document.querySelector('[data-vp="' + clientScenarioFieldName('base', name) + '"]');
        }
        return field ? parseNumericField(field) : 0;
    }

    function hasValField(name) {
        return document.querySelector('[data-vp="' + name + '"]') !== null;
    }

    function textVal(name) {
        const field = document.querySelector('[data-vp-text="' + name + '"]');
        return field ? String(field.value || '').trim() : '';
    }

    function modelMonthLimit() {
        return Math.max(12, Math.round((val('plazoAnos') || 15) * 12));
    }

    function clampCalendarFieldValue(field, value) {
        const name = (field.getAttribute('data-vp') || '').toLowerCase();
        const limit = modelMonthLimit();
        if (name.includes('mesinicioingresocliente')) {
            return Math.min(limit, Math.max(1, Math.round(value)));
        }
        if (name.includes('mesiniciocapexcliente') || name.includes('mesinicioestudioscliente') || name.includes('mesaportesaneamientopredialcliente')) {
            return Math.min(limit, Math.max(0, Math.round(value)));
        }
        if (name.includes('plazoobrasclientemeses') || name.includes('plazoestudiosclientemeses')) {
            return Math.min(limit, Math.max(1, Math.round(value)));
        }
        return value;
    }

    function formatNumericField(field) {
        const format = fieldFormat(field);
        let value = parseNumericField(field);
        if (format === 'integer') {
            value = clampCalendarFieldValue(field, value);
        }
        if (format === 'money') {
            field.value = money.format(value);
        } else if (format === 'percent') {
            field.value = percentInput.format(value);
        } else if (format === 'integer') {
            field.value = integerInput.format(value);
        } else {
            field.value = decimalInput.format(value);
        }
    }

    function formatAllNumberFields() {
        inputs.forEach(formatNumericField);
    }

    function roundMoney(value) {
        return Math.round((Number(value) || 0) * 100) / 100;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char];
        });
    }

    function clamp(value, min, max) {
        return Math.min(Math.max(value, min), max);
    }

    function propertyOptionsTableBody() {
        return document.querySelector('#vp-property-options-table tbody');
    }

    function propertyOptionsJsonField() {
        return document.getElementById('vp-inmuebles-opcionados-json');
    }

    function setVpNumericField(name, value) {
        const field = document.querySelector('[data-vp="' + name + '"]');
        if (!field) return;
        field.value = value;
        formatNumericField(field);
    }

    function setVpTextField(name, value) {
        const field = document.querySelector('[data-vp-text="' + name + '"]');
        if (!field) return;
        field.value = value;
    }

    function defaultPropertyOptions() {
        return [{
            rol: 'principal',
            propuesta_estado: 'propuesta_recibida',
            propuesta_ref: analysisKey,
            referencia: textVal('inmuebleRelacionado') || textVal('direccionInmueble') || 'Inmueble principal',
            direccion: textVal('direccionInmueble'),
            matricula: textVal('matriculaInmobiliaria'),
            referencia_catastral: textVal('referenciaCatastral'),
            identificacion_predial: textVal('identificacionPredio'),
            responsable: textVal('responsablePredial'),
            tipo: '',
            uso_actual: '',
            uso_propuesto: textVal('vp_req_uso_propuesto'),
            area_terreno: val('areaTerreno'),
            area_construida: val('areaConstruida'),
            valor_catastral: val('valorCatastral'),
            valor_comercial: val('valorManual'),
            canon_referencia: val('canonReferencia'),
            fuente: 'Datos base del analisis',
            observacion: ''
        }];
    }

    function normalizePropertyOption(option) {
        return {
            rol: String(option.rol || 'alternativo'),
            propuesta_estado: String(option.propuesta_estado || 'sin_propuesta'),
            propuesta_ref: String(option.propuesta_ref || '').trim(),
            referencia: String(option.referencia || '').trim(),
            direccion: String(option.direccion || '').trim(),
            matricula: String(option.matricula || '').trim(),
            referencia_catastral: String(option.referencia_catastral || '').trim(),
            identificacion_predial: String(option.identificacion_predial || '').trim(),
            responsable: String(option.responsable || '').trim(),
            tipo: String(option.tipo || '').trim(),
            uso_actual: String(option.uso_actual || '').trim(),
            uso_propuesto: String(option.uso_propuesto || '').trim(),
            area_terreno: Math.max(0, Number(option.area_terreno) || 0),
            area_construida: Math.max(0, Number(option.area_construida) || 0),
            valor_catastral: Math.max(0, Number(option.valor_catastral) || 0),
            valor_comercial: Math.max(0, Number(option.valor_comercial) || 0),
            canon_referencia: Math.max(0, Number(option.canon_referencia) || 0),
            fuente: String(option.fuente || '').trim(),
            observacion: String(option.observacion || '').trim()
        };
    }

    function parsePropertyOptionsSource(source) {
        if (Array.isArray(source)) return source;
        if (typeof source === 'string' && source.trim() !== '') {
            try {
                const parsed = JSON.parse(source);
                return Array.isArray(parsed) ? parsed : [];
            } catch (error) {
                return [];
            }
        }
        return [];
    }

    function propertyOptionsFromPayload() {
        const hidden = propertyOptionsJsonField()?.value || '';
        const source = parsePropertyOptionsSource(hidden).length
            ? hidden
            : (window.vpInitialPayload?.inmuebles_opcionados || window.vpInitialPayload?.inmueblesOpcionadosJson || null);
        const options = parsePropertyOptionsSource(source).map(normalizePropertyOption).filter(function (option) {
            return option.referencia !== '' || option.direccion !== '' || option.matricula !== '';
        });
        return options.length ? options : defaultPropertyOptions();
    }

    function readPropertyOptions() {
        const body = propertyOptionsTableBody();
        if (!body) return propertyOptionsFromPayload();
        const rows = Array.from(body.querySelectorAll('[data-vp-property-option]'));
        return rows.map(function (row) {
            const field = function (name) { return row.querySelector('[data-property-field="' + name + '"]'); };
            return normalizePropertyOption({
                rol: field('rol')?.value || 'alternativo',
                propuesta_estado: field('propuesta_estado')?.value || 'sin_propuesta',
                propuesta_ref: field('propuesta_ref')?.value || '',
                referencia: field('referencia')?.value || '',
                direccion: field('direccion')?.value || '',
                matricula: field('matricula')?.value || '',
                referencia_catastral: field('referencia_catastral')?.value || '',
                identificacion_predial: field('identificacion_predial')?.value || '',
                responsable: field('responsable')?.value || '',
                tipo: field('tipo')?.value || '',
                uso_actual: field('uso_actual')?.value || '',
                uso_propuesto: field('uso_propuesto')?.value || '',
                area_terreno: parseLocaleNumber(field('area_terreno')?.value || 0, 'integer'),
                area_construida: parseLocaleNumber(field('area_construida')?.value || 0, 'integer'),
                valor_catastral: parseLocaleNumber(field('valor_catastral')?.value || 0, 'money'),
                valor_comercial: parseLocaleNumber(field('valor_comercial')?.value || 0, 'money'),
                canon_referencia: parseLocaleNumber(field('canon_referencia')?.value || 0, 'money'),
                fuente: field('fuente')?.value || '',
                observacion: field('observacion')?.value || ''
            });
        });
    }

    function syncPropertyOptionsJson() {
        const hidden = propertyOptionsJsonField();
        if (!hidden) return;
        hidden.value = JSON.stringify(readPropertyOptions());
    }

    function writePropertyOptionRow(option) {
        const body = propertyOptionsTableBody();
        if (!body) return;
        const normalized = normalizePropertyOption(option || {});
        body.insertAdjacentHTML('beforeend',
            '<tr data-vp-property-option>' +
                '<td><select class="form-select form-select-sm" data-property-field="rol">' +
                    '<option value="principal"' + (normalized.rol === 'principal' ? ' selected' : '') + '>Principal</option>' +
                    '<option value="alternativo"' + (normalized.rol === 'alternativo' ? ' selected' : '') + '>Alternativo</option>' +
                    '<option value="comparativo"' + (normalized.rol === 'comparativo' ? ' selected' : '') + '>Comparativo</option>' +
                    '<option value="excluido"' + (normalized.rol === 'excluido' ? ' selected' : '') + '>No evaluar</option>' +
                '</select></td>' +
                '<td><select class="form-select form-select-sm" data-property-field="propuesta_estado">' +
                    '<option value="sin_propuesta"' + (normalized.propuesta_estado === 'sin_propuesta' ? ' selected' : '') + '>Sin propuesta</option>' +
                    '<option value="propuesta_recibida"' + (normalized.propuesta_estado === 'propuesta_recibida' ? ' selected' : '') + '>Propuesta recibida</option>' +
                    '<option value="comparativo"' + (normalized.propuesta_estado === 'comparativo' ? ' selected' : '') + '>Comparativo</option>' +
                    '<option value="descartada"' + (normalized.propuesta_estado === 'descartada' ? ' selected' : '') + '>Descartada</option>' +
                '</select></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="propuesta_ref" value="' + escapeHtml(normalized.propuesta_ref) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="referencia" value="' + escapeHtml(normalized.referencia) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="direccion" value="' + escapeHtml(normalized.direccion) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="matricula" value="' + escapeHtml(normalized.matricula) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="referencia_catastral" value="' + escapeHtml(normalized.referencia_catastral) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="identificacion_predial" value="' + escapeHtml(normalized.identificacion_predial) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="responsable" value="' + escapeHtml(normalized.responsable) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="tipo" value="' + escapeHtml(normalized.tipo) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="uso_actual" value="' + escapeHtml(normalized.uso_actual) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="uso_propuesto" value="' + escapeHtml(normalized.uso_propuesto) + '"></td>' +
                '<td><input class="form-control form-control-sm text-end" inputmode="numeric" data-property-field="area_terreno" value="' + escapeHtml(integerInput.format(normalized.area_terreno)) + '"></td>' +
                '<td><input class="form-control form-control-sm text-end" inputmode="numeric" data-property-field="area_construida" value="' + escapeHtml(integerInput.format(normalized.area_construida)) + '"></td>' +
                '<td><input class="form-control form-control-sm text-end" inputmode="decimal" data-property-field="valor_catastral" value="' + escapeHtml(money.format(normalized.valor_catastral)) + '"></td>' +
                '<td><input class="form-control form-control-sm text-end" inputmode="decimal" data-property-field="valor_comercial" value="' + escapeHtml(money.format(normalized.valor_comercial)) + '"></td>' +
                '<td><input class="form-control form-control-sm text-end" inputmode="decimal" data-property-field="canon_referencia" value="' + escapeHtml(money.format(normalized.canon_referencia)) + '"></td>' +
                '<td><input class="form-control form-control-sm" data-property-field="fuente" value="' + escapeHtml(normalized.fuente) + '"></td>' +
                '<td><textarea class="form-control form-control-sm" rows="2" data-property-field="observacion">' + escapeHtml(normalized.observacion) + '</textarea></td>' +
                '<td class="text-center vp-no-print"><button class="btn btn-outline-danger btn-sm" type="button" data-vp-remove-property-option title="Eliminar inmueble"><i class="bi bi-trash"></i></button></td>' +
            '</tr>'
        );
    }

    function renderPropertyOptions(options) {
        const body = propertyOptionsTableBody();
        if (!body) return;
        body.innerHTML = '';
        (options && options.length ? options : defaultPropertyOptions()).forEach(writePropertyOptionRow);
        syncPropertyOptionsJson();
    }

    function proposalPropertySelect() {
        return document.getElementById('vp-propuesta-inmueble-ref');
    }

    function proposalPropertyStatus() {
        return document.getElementById('vp-propuesta-inmueble-status');
    }

    function proposalPropertyCanonSummary() {
        return document.getElementById('vp-propuesta-inmueble-canon-summary');
    }

    function propertyOptionKey(option, index) {
        const candidate = option.referencia || option.matricula || option.identificacion_predial || option.direccion || '';
        return candidate !== '' ? candidate : 'inmueble_' + (index + 1);
    }

    function propertyOptionLabel(option, index) {
        const key = propertyOptionKey(option, index);
        const details = [option.direccion, option.matricula].filter(Boolean).join(' - ');
        return details ? key + ' | ' + details : key;
    }

    function refreshProposalPropertySelector() {
        const select = proposalPropertySelect();
        if (!select) return;
        const options = readPropertyOptions();
        const previous = select.value || textVal('propuestaInmuebleReferencia');
        const preferred = previous || propertyOptionKey(options.find(function (option) {
            return option.propuesta_estado === 'propuesta_recibida';
        }) || options.find(function (option) {
            return option.rol === 'principal';
        }) || options[0] || {}, 0);
        select.innerHTML = '<option value="">Seleccione un inmueble</option>';
        options.forEach(function (option, index) {
            const key = propertyOptionKey(option, index);
            const htmlOption = document.createElement('option');
            htmlOption.value = key;
            htmlOption.textContent = propertyOptionLabel(option, index);
            select.appendChild(htmlOption);
        });
        if (Array.from(select.options).some(function (option) { return option.value === preferred; })) {
            select.value = preferred;
        } else {
            select.value = '';
        }
        updateProposalPropertyStatus();
    }

    function selectedProposalProperty() {
        const selectedKey = proposalPropertySelect()?.value || '';
        const options = readPropertyOptions();
        const selected = options.find(function (option, index) {
            return propertyOptionKey(option, index) === selectedKey;
        }) || null;
        return selected ? {
            referencia: propertyOptionKey(selected, options.indexOf(selected)),
            etiqueta: propertyOptionLabel(selected, options.indexOf(selected)),
            rol: selected.rol,
            direccion: selected.direccion,
            matricula: selected.matricula,
            referencia_catastral: selected.referencia_catastral,
            identificacion_predial: selected.identificacion_predial,
            valor_comercial: selected.valor_comercial,
            canon_referencia: selected.canon_referencia
        } : null;
    }

    function markProposalPropertyOnOptions() {
        const selectedKey = proposalPropertySelect()?.value || '';
        if (!selectedKey) return;
        const options = readPropertyOptions().map(function (option, index) {
            const key = propertyOptionKey(option, index);
            if (key === selectedKey) {
                option.propuesta_estado = 'propuesta_recibida';
                option.propuesta_ref = option.propuesta_ref || analysisKey;
            } else if (option.propuesta_ref === analysisKey && option.propuesta_estado === 'propuesta_recibida') {
                option.propuesta_estado = 'sin_propuesta';
                option.propuesta_ref = '';
            }
            return option;
        });
        renderPropertyOptions(options);
        refreshProposalPropertySelector();
    }

    function updateProposalPropertyStatus() {
        const status = proposalPropertyStatus();
        const canonSummary = proposalPropertyCanonSummary();
        const selected = selectedProposalProperty();
        if (!selected) {
            if (status) {
                status.textContent = 'Seleccione el inmueble antes de diligenciar valores de la propuesta.';
                status.className = 'text-danger';
            }
            if (canonSummary) {
                canonSummary.innerHTML = '<strong>Inmueble de la propuesta:</strong> seleccione el inmueble en la clasificacion antes de diligenciar canon, opcion y garantias.';
            }
            return;
        }
        if (status) {
            status.textContent = 'La propuesta se guardara vinculada a: ' + selected.etiqueta + '.';
            status.className = 'text-success';
        }
        if (canonSummary) {
            canonSummary.innerHTML = '<strong>Inmueble de la propuesta:</strong> ' + escapeHtml(selected.etiqueta) + '. Los valores de canon, opcion y garantias se guardan para este inmueble.';
        }
    }

    function syncPrimaryPropertyFromOptions() {
        const options = readPropertyOptions();
        const primary = options.find(function (option) { return option.rol === 'principal'; }) || options[0];
        if (!primary) return;
        setVpTextField('direccionInmueble', primary.direccion);
        setVpTextField('matriculaInmobiliaria', primary.matricula);
        setVpTextField('referenciaCatastral', primary.referencia_catastral);
        setVpTextField('identificacionPredio', primary.identificacion_predial);
        setVpTextField('responsablePredial', primary.responsable);
        setVpNumericField('areaTerreno', primary.area_terreno);
        setVpNumericField('areaConstruida', primary.area_construida);
        setVpNumericField('valorCatastral', primary.valor_catastral);
        if (primary.valor_comercial > 0) setVpNumericField('valorManual', primary.valor_comercial);
        if (primary.canon_referencia > 0) setVpNumericField('canonReferencia', primary.canon_referencia);
        syncPropertyOptionsJson();
        refreshLegalCostBases();
    }

    function defaultClientRentSeries() {
        const exercise = Math.min(modelMonthLimit(), Math.max(1, Math.round(val('mesEjercicio') || 60)));
        return [
            { nombre: 'Licenciamiento', desde_mes: 1, hasta_mes: 6, canon: val('clienteM1_6') || 2000000, indexador: 'ninguno', crecimiento_anual: 0, observacion: 'Tramo inicial.' },
            { nombre: 'Obra o adecuaciones', desde_mes: 7, hasta_mes: 24, canon: val('clienteM7_24') || 5000000, indexador: 'ninguno', crecimiento_anual: 0, observacion: 'Tramo de maduracion.' },
            { nombre: 'Canon estabilizado', desde_mes: 25, hasta_mes: exercise, canon: val('clienteA3_5') || 17000000, indexador: 'IPC', crecimiento_anual: val('ipc') || 0.04, observacion: 'Hasta ejercicio de opcion.' },
            { nombre: 'Continuidad sin compra', desde_mes: exercise + 1, hasta_mes: modelMonthLimit(), canon: val('clienteA6_15') || 20000000, indexador: 'IPC', crecimiento_anual: val('ipc') || 0.04, observacion: 'Aplica si no compra.' }
        ];
    }

    function clientRentSeriesTableBody() {
        return document.querySelector('#vp-client-rent-series-table tbody');
    }

    function normalizeClientRentSegment(segment) {
        const limit = modelMonthLimit();
        const from = Math.min(limit, Math.max(1, Math.round(Number(segment.desde_mes) || 1)));
        const to = Math.min(limit, Math.max(from, Math.round(Number(segment.hasta_mes) || from)));
        return {
            nombre: String(segment.nombre || 'Tramo de canon').trim() || 'Tramo de canon',
            desde_mes: from,
            hasta_mes: to,
            canon: Math.max(0, Number(segment.canon) || 0),
            indexador: String(segment.indexador || 'ninguno'),
            crecimiento_anual: Math.max(0, Number(segment.crecimiento_anual) || 0),
            observacion: String(segment.observacion || '').trim(),
            activo_calculo: true
        };
    }

    function normalizeClientRentDraftSegment(segment) {
        return {
            nombre: String(segment.nombre || 'Tramo de canon').trim() || 'Tramo de canon',
            desde_mes: null,
            hasta_mes: null,
            canon: Math.max(0, Number(segment.canon) || 0),
            indexador: String(segment.indexador || 'ninguno'),
            crecimiento_anual: Math.max(0, Number(segment.crecimiento_anual) || 0),
            observacion: String(segment.observacion || '').trim(),
            activo_calculo: false
        };
    }

    function hasClientRentSegmentData(segment) {
        return String(segment.nombre || '').trim() !== ''
            || String(segment.observacion || '').trim() !== ''
            || Number(segment.canon) > 0
            || Number(segment.desde_mes) > 0
            || Number(segment.hasta_mes) > 0;
    }

    function clientRentSegmentsFromPayload() {
        const source = window.vpInitialPayload?.cliente_canon_series || window.vpInitialPayload?.clienteCanonSerie || null;
        if (Array.isArray(source)) {
            return source.filter(hasClientRentSegmentData).map(function (segment) {
                return segment.activo_calculo === false || segment.desde_mes === null || segment.hasta_mes === null
                    ? normalizeClientRentDraftSegment(segment)
                    : normalizeClientRentSegment(segment);
            });
        }
        const raw = document.getElementById('vp-cliente-canon-serie-json')?.value || window.vpInitialPayload?.clienteCanonSerieJson || '';
        if (!raw) return [];
        try {
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed.filter(hasClientRentSegmentData).map(function (segment) {
                return segment.activo_calculo === false || segment.desde_mes === null || segment.hasta_mes === null
                    ? normalizeClientRentDraftSegment(segment)
                    : normalizeClientRentSegment(segment);
            }) : [];
        } catch (error) {
            return [];
        }
    }

    function readClientRentSeries(options) {
        const includeDrafts = options?.includeDrafts === true;
        const rows = Array.from(document.querySelectorAll('[data-vp-client-rent-segment]'));
        return rows.map(function (row) {
            const fromRaw = row.querySelector('[data-series-field="desde_mes"]')?.value || '';
            const toRaw = row.querySelector('[data-series-field="hasta_mes"]')?.value || '';
            const hasTimeline = String(fromRaw).trim() !== '' && String(toRaw).trim() !== '';
            const rawSegment = {
                nombre: row.querySelector('[data-series-field="nombre"]')?.value || '',
                desde_mes: parseLocaleNumber(fromRaw || 0, 'integer'),
                hasta_mes: parseLocaleNumber(toRaw || 0, 'integer'),
                canon: parseLocaleNumber(row.querySelector('[data-series-field="canon"]')?.value || 0, 'money'),
                indexador: row.querySelector('[data-series-field="indexador"]')?.value || 'ninguno',
                crecimiento_anual: parseLocaleNumber(row.querySelector('[data-series-field="crecimiento_anual"]')?.value || 0, 'percent'),
                observacion: row.querySelector('[data-series-field="observacion"]')?.value || ''
            };
            if (!hasTimeline) {
                return includeDrafts && hasClientRentSegmentData(rawSegment) ? normalizeClientRentDraftSegment(rawSegment) : null;
            }
            return normalizeClientRentSegment(rawSegment);
        }).filter(function (segment) {
            return segment !== null && hasClientRentSegmentData(segment) && (includeDrafts || segment.activo_calculo === true);
        });
    }

    function writeClientRentSegmentRow(segment) {
        const tbody = clientRentSeriesTableBody();
        if (!tbody) return;
        const isDraft = segment && (segment.draft === true || segment.activo_calculo === false || segment.desde_mes === null || segment.hasta_mes === null || segment.desde_mes === '' || segment.hasta_mes === '');
        const normalized = isDraft ? normalizeClientRentDraftSegment(segment) : normalizeClientRentSegment(segment);
        const fromValue = normalized.desde_mes === null ? '' : String(normalized.desde_mes);
        const toValue = normalized.hasta_mes === null ? '' : String(normalized.hasta_mes);
        const canonValue = normalized.canon > 0 ? money.format(normalized.canon) : '';
        const growthValue = normalized.crecimiento_anual > 0 ? percentInput.format(normalized.crecimiento_anual) : '';
        const row = document.createElement('tr');
        row.setAttribute('data-vp-client-rent-segment', '1');
        row.innerHTML =
            '<td><input class="form-control form-control-sm" data-series-field="nombre" value="' + escapeHtml(normalized.nombre) + '" placeholder="Nombre del tramo"></td>' +
            '<td><input class="form-control form-control-sm text-end" inputmode="numeric" data-series-field="desde_mes" value="' + escapeHtml(fromValue) + '" placeholder="Mes"></td>' +
            '<td><input class="form-control form-control-sm text-end" inputmode="numeric" data-series-field="hasta_mes" value="' + escapeHtml(toValue) + '" placeholder="Mes"></td>' +
            '<td><input class="form-control form-control-sm text-end" inputmode="decimal" data-series-field="canon" value="' + escapeHtml(canonValue) + '" placeholder="$ 0"></td>' +
            '<td><select class="form-select form-select-sm" data-series-field="indexador">' +
                '<option value="ninguno"' + (normalized.indexador === 'ninguno' ? ' selected' : '') + '>Sin indexar</option>' +
                '<option value="IPC"' + (normalized.indexador === 'IPC' ? ' selected' : '') + '>IPC</option>' +
                '<option value="manual"' + (normalized.indexador === 'manual' ? ' selected' : '') + '>Manual</option>' +
            '</select></td>' +
            '<td><input class="form-control form-control-sm text-end" inputmode="decimal" data-series-field="crecimiento_anual" value="' + escapeHtml(growthValue) + '" placeholder="0,00%"></td>' +
            '<td><input class="form-control form-control-sm" data-series-field="observacion" value="' + escapeHtml(normalized.observacion) + '"></td>' +
            '<td class="text-center vp-no-print"><button class="btn btn-outline-danger btn-sm" type="button" data-vp-remove-client-rent-segment title="Eliminar tramo"><i class="bi bi-trash"></i></button></td>';
        tbody.appendChild(row);
    }

    function renderClientRentSeries(segments) {
        const tbody = clientRentSeriesTableBody();
        if (!tbody) return;
        tbody.innerHTML = '';
        (segments && segments.length ? segments : defaultClientRentSeries()).forEach(writeClientRentSegmentRow);
        syncLegacyRentFieldsFromSeries();
    }

    function clientRentForMonthFromSeries(month, series) {
        if (month <= 0) return 0;
        const segment = (series || readClientRentSeries()).find(function (item) {
            return month >= item.desde_mes && month <= item.hasta_mes;
        });
        if (!segment) return 0;
        const growth = segment.indexador === 'ninguno' ? 0 : segment.crecimiento_anual;
        const steps = Math.max(0, Math.floor((month - segment.desde_mes) / 12));
        return segment.canon * Math.pow(1 + growth, steps);
    }

    function setLegacyRentField(name, value) {
        const field = document.querySelector('[data-vp="' + name + '"]');
        if (field) field.value = String(roundMoney(value));
    }

    function syncLegacyRentFieldsFromSeries() {
        const series = readClientRentSeries();
        const exercise = Math.min(modelMonthLimit(), Math.max(1, Math.round(val('mesEjercicio') || 60)));
        setLegacyRentField('clienteM1_6', clientRentForMonthFromSeries(1, series));
        setLegacyRentField('clienteM7_24', clientRentForMonthFromSeries(7, series));
        setLegacyRentField('clienteA3_5', clientRentForMonthFromSeries(25, series));
        setLegacyRentField('clienteA6_15', clientRentForMonthFromSeries(Math.min(modelMonthLimit(), exercise + 1), series));
        const jsonField = document.getElementById('vp-cliente-canon-serie-json');
        if (jsonField) jsonField.value = JSON.stringify(readClientRentSeries({ includeDrafts: true }));
    }

    function clientRentSeriesSummary() {
        return readClientRentSeries().map(function (segment) {
            const idx = segment.indexador === 'ninguno' ? '' : ('; ' + segment.indexador);
            return segment.nombre + ' ' + segment.desde_mes + '-' + segment.hasta_mes + ': ' + money.format(segment.canon) + idx;
        }).join(' | ');
    }

    function ucfirstJs(value) {
        const text = String(value || '');
        return text.charAt(0).toUpperCase() + text.slice(1);
    }

    function clientScenarioDef(scenarioKey) {
        return clientScenarioDefs.find(function (item) { return item.key === scenarioKey; }) || clientScenarioDefs[1];
    }

    function clientScenarioFieldName(scenarioKey, variable) {
        return clientScenarioDef(scenarioKey).prefix + ucfirstJs(variable);
    }

    function clientScenarioVal(scenarioKey, variable) {
        const fieldName = clientScenarioFieldName(scenarioKey, variable);
        return hasValField(fieldName) ? val(fieldName) : val(variable);
    }

    function clientScenarioAssumptions(scenarioKey) {
        const cfg = { key: scenarioKey, label: clientScenarioDef(scenarioKey).label, probability: clientScenarioDef(scenarioKey).probability };
        clientScenarioVariables.forEach(function (variable) {
            cfg[variable] = clientScenarioVal(scenarioKey, variable);
        });
        cfg.plazoObrasClienteMeses = Math.max(1, Math.round(Number.isFinite(cfg.plazoObrasClienteMeses) ? cfg.plazoObrasClienteMeses : 24));
        const monthLimit = modelMonthLimit();
        cfg.mesInicioCapexCliente = Math.min(monthLimit, Math.max(0, Math.round(Number.isFinite(cfg.mesInicioCapexCliente) ? cfg.mesInicioCapexCliente : 7)));
        cfg.mesInicioEstudiosCliente = Math.min(monthLimit, Math.max(0, Math.round(Number.isFinite(cfg.mesInicioEstudiosCliente) ? cfg.mesInicioEstudiosCliente : 1)));
        cfg.plazoEstudiosClienteMeses = Math.min(monthLimit, Math.max(1, Math.round(Number.isFinite(cfg.plazoEstudiosClienteMeses) ? cfg.plazoEstudiosClienteMeses : 6)));
        cfg.mesInicioIngresoCliente = Math.min(monthLimit, Math.max(1, Math.round(Number.isFinite(cfg.mesInicioIngresoCliente) ? cfg.mesInicioIngresoCliente : 25)));
        cfg.mesAporteSaneamientoPredialCliente = Math.min(monthLimit, Math.max(0, Math.round(Number.isFinite(cfg.mesAporteSaneamientoPredialCliente) ? cfg.mesAporteSaneamientoPredialCliente : 0)));
        cfg.factorFlujoOperacionInicialCliente = clamp(cfg.factorFlujoOperacionInicialCliente || 0, 0, 2);
        cfg.probRecuperacionMejorasCliente = clamp(cfg.probRecuperacionMejorasCliente || 0, 0, 1);
        cfg.tasaMinimaCliente = Math.max(0, cfg.tasaMinimaCliente || 0);
        cfg.totalInvestment = cfg.inversionEstimadaCliente + cfg.costoEstudiosTramitesCliente;
        cfg.initialCommitment = val('deposito') + cfg.pagoInicialOpcionCliente + cfg.garantiaAdicionalCliente;
        return cfg;
    }

    function fillClientScenarioFieldsFromBase() {
        const transforms = {
            conservador: { inversionEstimadaCliente: 1.15, costoEstudiosTramitesCliente: 1.2, plazoObrasClienteMeses: 1.4, mesInicioCapexCliente: 1, mesInicioEstudiosCliente: 1, plazoEstudiosClienteMeses: 1.2, mesInicioIngresoCliente: 1.15, mesAporteSaneamientoPredialCliente: 1, aporteSaneamientoPredialCliente: 0, flujoOperativoMensualCliente: 0.75, factorFlujoOperacionInicialCliente: 0.85, tasaMinimaCliente: 1.15, valorEsperadoCompraCliente: 0.95, valorRecuperableMejorasCliente: 0.5, probRecuperacionMejorasCliente: 0.75, garantiaAdicionalCliente: 0, pagoInicialOpcionCliente: 0 },
            base: { inversionEstimadaCliente: 1, costoEstudiosTramitesCliente: 1, plazoObrasClienteMeses: 1, mesInicioCapexCliente: 1, mesInicioEstudiosCliente: 1, plazoEstudiosClienteMeses: 1, mesInicioIngresoCliente: 1, mesAporteSaneamientoPredialCliente: 1, aporteSaneamientoPredialCliente: 1, flujoOperativoMensualCliente: 1, factorFlujoOperacionInicialCliente: 1, tasaMinimaCliente: 1, valorEsperadoCompraCliente: 1, valorRecuperableMejorasCliente: 1, probRecuperacionMejorasCliente: 1, garantiaAdicionalCliente: 1, pagoInicialOpcionCliente: 1 },
            optimista: { inversionEstimadaCliente: 0.9, costoEstudiosTramitesCliente: 0.85, plazoObrasClienteMeses: 0.75, mesInicioCapexCliente: 1, mesInicioEstudiosCliente: 1, plazoEstudiosClienteMeses: 0.75, mesInicioIngresoCliente: 0.85, mesAporteSaneamientoPredialCliente: 1, aporteSaneamientoPredialCliente: 1.5, flujoOperativoMensualCliente: 1.25, factorFlujoOperacionInicialCliente: 1.1, tasaMinimaCliente: 0.9, valorEsperadoCompraCliente: 1.1, valorRecuperableMejorasCliente: 1.25, probRecuperacionMejorasCliente: 1.15, garantiaAdicionalCliente: 1.5, pagoInicialOpcionCliente: 1.5 }
        };
        clientScenarioDefs.forEach(function (scenario) {
            clientScenarioVariables.forEach(function (variable) {
                const field = document.querySelector('[data-vp="' + clientScenarioFieldName(scenario.key, variable) + '"]');
                if (!field) return;
                const currentBaseScenario = hasValField(clientScenarioFieldName('base', variable)) ? val(clientScenarioFieldName('base', variable)) : 0;
                const baseValue = val(variable) > 0 ? val(variable) : currentBaseScenario;
                let value = baseValue * (transforms[scenario.key][variable] ?? 1);
                if (['plazoObrasClienteMeses', 'plazoEstudiosClienteMeses', 'mesInicioIngresoCliente'].includes(variable)) value = Math.max(1, Math.round(value));
                if (['mesInicioCapexCliente', 'mesInicioEstudiosCliente', 'mesAporteSaneamientoPredialCliente'].includes(variable)) value = Math.max(0, Math.round(value));
                field.value = String(roundMoney(value));
                formatNumericField(field);
            });
        });
    }

    function setVpFieldValue(name, value) {
        const field = document.querySelector('[data-vp="' + name + '"]');
        if (!field) return;
        field.value = String(roundMoney(value));
        formatNumericField(field);
    }

    function setVpTextFieldValue(name, value) {
        const field = document.querySelector('[data-vp-text="' + name + '"]');
        if (!field) return;
        field.value = value;
    }

    function fillClientGuideFields() {
        Object.entries(clientGuideBaseFields).forEach(function (entry) {
            setVpFieldValue(entry[0], entry[1]);
        });
        Object.entries(clientGuideTextFields).forEach(function (entry) {
            setVpTextFieldValue(entry[0], entry[1]);
        });
        clientScenarioDefs.forEach(function (scenario) {
            const values = clientGuideScenarioFields[scenario.key] || {};
            Object.entries(values).forEach(function (entry) {
                setVpFieldValue(clientScenarioFieldName(scenario.key, entry[0]), entry[1]);
            });
        });
    }

    function shouldAutoFillClientGuide() {
        const decisiveBaseFields = [
            'inversionEstimadaCliente',
            'costoEstudiosTramitesCliente',
            'plazoObrasClienteMeses',
            'mesInicioIngresoCliente',
            'aporteSaneamientoPredialCliente',
            'flujoOperativoMensualCliente',
            'tasaMinimaCliente',
            'valorEsperadoCompraCliente',
            'valorRecuperableMejorasCliente'
        ];
        const baseEmpty = decisiveBaseFields.every(function (name) {
            return val(name) <= 0;
        });
        const scenarioEmpty = clientScenarioDefs.every(function (scenario) {
            return decisiveBaseFields.every(function (name) {
                return clientScenarioVal(scenario.key, name) <= 0;
            });
        });
        return baseEmpty && scenarioEmpty;
    }

    function collect() {
        const debtShare = clamp(val('deudaPct'), 0, 1);
        const equityShare = 1 - debtShare;
        const taxShieldFactor = clamp(val('escudoFiscalDeuda'), 0, 1);
        const netDebtCost = val('costoDeuda') * (1 - clamp(val('impuestoRenta'), 0, 1) * taxShieldFactor);
        const wacc = debtShare * netDebtCost + equityShare * val('costoPatrimonio');
        const annualRate = Math.max(wacc + val('primaRiesgo') + val('primaIliquidez'), val('tasaPolitica'));
        const monthlyRate = Math.pow(1 + annualRate, 1 / 12) - 1;
        const valueByCapRate = val('canonReferencia') * 12 / Math.max(val('capRate'), 0.000001);
        const propertyValue = val('valorManual') > 0 ? val('valorManual') : Math.max(valueByCapRate, val('valorCatastral'));
        return {
            months: Math.max(12, Math.round(val('plazoAnos') * 12)),
            annualRate,
            monthlyRate,
            propertyValue,
            valueByCapRate,
            wacc,
            netDebtCost,
            taxShieldFactor,
            debtShare,
            equityShare
        };
    }

    function legalDetailRows() {
        const field = document.getElementById('vp-costos-juridicos-json');
        if (!field) return [];
        try {
            const rows = JSON.parse(field.value || '[]');
            return Array.isArray(rows) ? rows : [];
        } catch (error) {
            return [];
        }
    }

    function legalDetailMap() {
        const map = new Map();
        legalDetailRows().forEach(function (row) {
            map.set(String(row.categoria || '') + ':' + String(row.tipo || ''), row);
        });
        return map;
    }

    function baseForLegalSource(source) {
        const manualBase = val('baseCalculoJuridico');
        const model = collect();
        if (source === 'valor_catastral_total') return val('valorCatastral');
        if (source === 'valor_comercial_inmueble' || source === 'valor_inmueble_completo') return model.propertyValue;
        if (source === 'valor_terreno') return manualBase > 0 ? manualBase : val('valorCatastral');
        if (source === 'valor_gravamen' || source === 'valor_acto_juridico' || source === 'tarifa_fija_honorarios' || source === 'otro') {
            return manualBase > 0 ? manualBase : model.propertyValue;
        }
        return manualBase > 0 ? manualBase : model.propertyValue;
    }

    function setFormattedVpField(name, value) {
        const field = document.querySelector('[data-vp="' + name + '"]');
        if (!field) return;
        field.value = String(roundMoney(value));
        formatNumericField(field);
    }

    function renderLegalCostTable() {
        const table = document.getElementById('vp-legal-costs-table');
        if (!table) return;
        const tbody = table.querySelector('tbody');
        const saved = legalDetailMap();
        tbody.innerHTML = legalCostCatalog.map(function (item) {
            const key = item.categoria + ':' + item.tipo;
            const previous = saved.get(key) || {};
            const fuente = previous.fuente_base || item.fuente;
            const base = previous.base !== undefined ? Number(previous.base) || 0 : baseForLegalSource(fuente);
            const tasa = previous.tasa !== undefined ? Number(previous.tasa) || 0 : item.tasa;
            const checked = saved.has(key);
            const fuenteOptions = Object.entries(legalBaseLabels).map(function (entry) {
                return '<option value="' + entry[0] + '"' + (entry[0] === fuente ? ' selected' : '') + '>' + escapeHtml(entry[1]) + '</option>';
            }).join('');
            return '<tr data-legal-categoria="' + item.categoria + '" data-legal-tipo="' + item.tipo + '" data-legal-label="' + escapeHtml(item.label) + '" data-manual-base="' + (previous.base !== undefined ? '1' : '0') + '">' +
                '<td class="text-center"><input class="form-check-input js-legal-aplica" type="checkbox" title="Marque si este tramite aplica al analisis" ' + (checked ? 'checked' : '') + '></td>' +
                '<td><span class="badge text-bg-' + (item.categoria === 'gravamen' ? 'warning' : 'info') + '">' + (item.categoria === 'gravamen' ? 'Gravamen' : 'Saneamiento') + '</span></td>' +
                '<td class="vp-legal-type fw-semibold">' + escapeHtml(item.label) + '</td>' +
                '<td class="vp-legal-note text-secondary small">' + escapeHtml(item.ayuda) + '</td>' +
                '<td><select class="form-select form-select-sm js-legal-fuente" title="Fuente de la base para calcular el costo">' + fuenteOptions + '</select></td>' +
                '<td><input class="form-control form-control-sm text-end js-legal-base" type="text" inputmode="decimal" title="Valor base del tramite" value="' + money.format(base) + '"></td>' +
                '<td><input class="form-control form-control-sm text-end js-legal-tasa" type="text" inputmode="decimal" title="Tasa referencial del tramite" value="' + percentInput.format(tasa) + '"></td>' +
                '<td class="text-end fw-bold js-legal-estimado">$ 0</td>' +
                '</tr>';
        }).join('');
    }

    function recalculateLegalCostTable(options) {
        const table = document.getElementById('vp-legal-costs-table');
        if (!table) return { gravamen: val('costoGravamenes'), saneamiento: val('costoSaneamiento'), total: val('costoGravamenes') + val('costoSaneamiento'), rows: [] };
        const syncCostFields = !!(options && options.syncCostFields);
        const selectedRows = [];
        let totalGravamen = 0;
        let totalSaneamiento = 0;

        Array.from(table.querySelectorAll('tbody tr')).forEach(function (row) {
            const checked = row.querySelector('.js-legal-aplica')?.checked || false;
            const categoria = row.getAttribute('data-legal-categoria') || '';
            const tipo = row.getAttribute('data-legal-tipo') || '';
            const label = row.getAttribute('data-legal-label') || tipo;
            const fuente = row.querySelector('.js-legal-fuente')?.value || 'otro';
            const base = Math.max(0, parseLocaleNumber(row.querySelector('.js-legal-base')?.value || '0', 'money'));
            const tasa = Math.max(0, parseLocaleNumber(row.querySelector('.js-legal-tasa')?.value || '0', 'percent'));
            const valor = checked ? roundMoney(base * tasa) : 0;
            const estimated = row.querySelector('.js-legal-estimado');
            if (estimated) estimated.textContent = money.format(valor);
            if (!checked) return;
            const item = { categoria, tipo, label, fuente_base: fuente, base, tasa, valor };
            selectedRows.push(item);
            if (categoria === 'gravamen') totalGravamen += valor;
            if (categoria === 'saneamiento') totalSaneamiento += valor;
        });

        const detailField = document.getElementById('vp-costos-juridicos-json');
        if (detailField) detailField.value = JSON.stringify(selectedRows, null, 2);
        const total = roundMoney(totalGravamen + totalSaneamiento);
        const totalNode = document.getElementById('vp-legal-cost-total');
        const displayTotal = !syncCostFields && selectedRows.length === 0 ? val('costoGravamenes') + val('costoSaneamiento') : total;
        if (totalNode) totalNode.textContent = money.format(displayTotal);

        if (syncCostFields) {
            setFormattedVpField('costoGravamenes', totalGravamen);
            setFormattedVpField('costoSaneamiento', totalSaneamiento);
        }

        return { gravamen: totalGravamen, saneamiento: totalSaneamiento, total, rows: selectedRows };
    }

    function refreshLegalCostBases() {
        const table = document.getElementById('vp-legal-costs-table');
        if (!table) return;
        Array.from(table.querySelectorAll('tbody tr')).forEach(function (row) {
            if (row.getAttribute('data-manual-base') === '1') return;
            const source = row.querySelector('.js-legal-fuente')?.value || 'otro';
            const baseInput = row.querySelector('.js-legal-base');
            if (baseInput) baseInput.value = money.format(baseForLegalSource(source));
        });
        recalculateLegalCostTable({ syncCostFields: legalDetailRows().length > 0 });
    }

    function df(month, model) {
        return 1 / Math.pow(1 + model.monthlyRate, month);
    }

    function marketValue(month, model) {
        return model.propertyValue * Math.pow(1 + val('apreciacion'), month / 12);
    }

    function annualInflation(year) {
        if (year <= 1) return val('ipcAno1') || val('ipc');
        if (year === 2) return val('ipcAno2') || val('ipc');
        if (year === 3) return val('ipcAno3') || val('ipc');
        return val('ipc');
    }

    function inflationFactor(month, baseMonth) {
        const completedSteps = Math.max(0, Math.floor((month - baseMonth) / 12));
        const baseYear = Math.floor((baseMonth - 1) / 12) + 1;
        let factor = 1;
        for (let i = 0; i < completedSteps; i += 1) {
            factor *= 1 + annualInflation(baseYear + i);
        }
        return factor;
    }

    function monthlyOwnerCost() {
        return annualOwnerRentCost() / 12;
    }

    function annualOwnerRentCost() {
        const annualRent = val('canonReferencia') * 12;
        return val('predialAnual') +
            annualRent * val('factorMantenimientoCanon') +
            annualRent * val('factorSegurosCanon') +
            annualRent * val('factorAdministracionCanon') +
            val('otrosGastosArriendoAnuales');
    }

    function initialOwnerCost() {
        return val('capexPropietario') + predialNegotiatedAmount() + val('deudasInmueble') + val('costoGravamenes') + val('costoSaneamiento');
    }

    function saleCostAmount(price) {
        return price * saleVariableRate() + val('costoAvaluoVenta') + val('otrosCostosVenta');
    }

    function saleVariableRate() {
        return val('costoVenta') + val('gastosEscrituracionPct') + val('retencionFuenteVentaPct') + val('registroBeneficenciaPct') + val('comisionVentaPct');
    }

    function indexedStep(month, baseMonth) {
        return Math.max(0, Math.floor((month - baseMonth) / 12));
    }

    function rentBySteps(month, m1_6, m7_24, a3_5, a6_15) {
        if (month <= 0) return 0;
        if (month <= 6) return m1_6;
        if (month <= 24) return m7_24;
        if (month <= 60) return a3_5 * inflationFactor(month, 25);
        return a6_15 * inflationFactor(month, 61);
    }

    function benchmarkRent(month) {
        if (month <= 0) return 0;
        return val('canonReferencia') * (1 - val('perdidaRecaudo')) * inflationFactor(month, 1);
    }

    function licenseDeniedRent(month) {
        if (month <= 0) return 0;
        if (month <= 6) return val('coM1_6');
        if (month <= 6 + val('vacanciaNegada')) return 0;
        return val('canonRearrendamiento') * inflationFactor(month, 7 + val('vacanciaNegada'));
    }

    function npv(model, fn) {
        let total = 0;
        for (let month = 0; month <= model.months; month += 1) {
            total += fn(month) * df(month, model);
        }
        return total;
    }

    function scenarioValues() {
        const model = collect();
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), model.months);
        const saleFactor = 1 - saleVariableRate();
        const expenseMonth = monthlyOwnerCost();
        const initialCost = initialOwnerCost();
        const clientRentSeries = readClientRentSeries();
        const clientRent = (month) => clientRentForMonthFromSeries(month, clientRentSeries);
        const counterRent = (month) => rentBySteps(month, val('coM1_6'), val('coM7_24'), val('coA3_5'), val('coA6_15'));

        const benchmark = npv(model, function (month) {
            if (month === 0) return -model.propertyValue - initialCost;
            return benchmarkRent(month) - expenseMonth + (month === model.months ? marketValue(month, model) : 0);
        });

        const clientNoBuy = npv(model, function (month) {
            if (month === 0) return -model.propertyValue + val('deposito') - initialCost;
            return clientRent(month) - expenseMonth + (month === model.months ? marketValue(month, model) + val('valorResidualMejoras') - val('deposito') : 0);
        });

        const clientBuy = npv(model, function (month) {
            if (month === 0) return -model.propertyValue + val('deposito') - initialCost;
            if (month > monthExercise) return 0;
            const sale = month === monthExercise ? val('precioOpcion') - saleCostAmount(val('precioOpcion')) - val('deposito') : 0;
            return clientRent(month) - expenseMonth + sale;
        });

        const clientIndexed = npv(model, function (month) {
            if (month === 0) return -model.propertyValue + val('deposito') - initialCost;
            if (month > monthExercise) return 0;
            const indexedPrice = val('precioOpcion') * inflationFactor(monthExercise + 1, 1);
            const sale = month === monthExercise ? indexedPrice - saleCostAmount(indexedPrice) - val('deposito') : 0;
            return clientRent(month) - expenseMonth + sale;
        });

        const counterBuy = npv(model, function (month) {
            if (month === 0) return -model.propertyValue + val('deposito') + val('primaHoy') - initialCost;
            if (month > monthExercise) return 0;
            const sale = month === monthExercise ? val('coPrecio') - saleCostAmount(val('coPrecio')) - val('deposito') : 0;
            return counterRent(month) - expenseMonth + sale;
        });

        const counterNoBuy = npv(model, function (month) {
            if (month === 0) return -model.propertyValue + val('deposito') + val('primaHoy') - initialCost;
            const trueUp = month === monthExercise ? val('trueUp') : 0;
            return counterRent(month) - expenseMonth + trueUp + (month === model.months ? marketValue(month, model) + val('valorResidualMejoras') - val('deposito') : 0);
        });

        const counterDenied = npv(model, function (month) {
            if (month === 0) return -model.propertyValue + val('deposito') + val('primaHoy') - initialCost;
            const guarantee = month === 6 ? val('garantiaLicencia') - val('deposito') : 0;
            return licenseDeniedRent(month) - expenseMonth + guarantee + (month === model.months ? marketValue(month, model) : 0);
        });

        const pvFactors = {
            m1_6: rangeSum(1, 6, (m) => df(m, model)),
            m7_24: rangeSum(7, 24, (m) => df(m, model)),
            from25: rangeSum(25, model.months, (m) => df(m, model) * inflationFactor(m, 25)),
            month60: df(monthExercise, model),
            month6: df(6, model),
            benchmarkM1_24: rangeSum(1, 24, (m) => benchmarkRent(m) * df(m, model))
        };

        const deltas = {
            clientNoBuy: clientNoBuy - benchmark,
            clientBuy: clientBuy - benchmark,
            clientIndexed: clientIndexed - benchmark,
            counterBuy: counterBuy - benchmark,
            counterNoBuy: counterNoBuy - benchmark,
            counterDenied: counterDenied - benchmark
        };

        const relief = pvFactors.benchmarkM1_24 - val('coM1_6') * pvFactors.m1_6 - val('coM7_24') * pvFactors.m7_24;
        const expected = val('probLicencia') * (val('probCompra') * deltas.counterBuy + (1 - val('probCompra')) * deltas.counterNoBuy) + (1 - val('probLicencia')) * deltas.counterDenied;
        const flowRows = buildFlowRows(model, monthExercise, expenseMonth, initialCost, clientRent, counterRent);
        const counterNoBuyIrr = annualIrr(flowRows.map((row) => row.counterNoBuyFlow));
        const counterBuyIrr = annualIrr(flowRows.map((row) => row.counterBuyFlow));
        const clientBuyIrr = annualIrr(flowRows.map((row) => row.clientBuyFlow));

        return {
            model,
            benchmark,
            clientNoBuy,
            clientBuy,
            clientIndexed,
            counterBuy,
            counterNoBuy,
            counterDenied,
            deltas,
            relief,
            expected,
            flowRows,
            counterNoBuyIrr,
            counterBuyIrr,
            clientBuyIrr,
            pvFactors,
            advice: {
                minOptionPrice: val('precioOpcion') + Math.max(0, -deltas.clientBuy / Math.max(pvFactors.month60 * Math.max(saleFactor, 0.000001), 0.000001)),
                premiumToday: Math.max(0, -deltas.clientBuy),
                trueUpRequired: Math.max(0, -deltas.clientNoBuy / Math.max(pvFactors.month60, 0.000001)),
                rentSurchargeFrom25: Math.max(0, -deltas.clientNoBuy / Math.max(pvFactors.from25, 0.000001)),
                licenseGuaranteeRequired: Math.max(0, -deltas.counterDenied / Math.max(pvFactors.month6, 0.000001))
            }
        };
    }

    function rangeSum(start, end, fn) {
        let total = 0;
        for (let i = start; i <= end; i += 1) total += fn(i);
        return total;
    }

    function buildFlowRows(model, monthExercise, expenseMonth, initialCost, clientRent, counterRent) {
        const rows = [];
        let cumulativeCounter = 0;
        for (let month = 0; month <= model.months; month += 1) {
            const year = month === 0 ? 0 : Math.floor((month - 1) / 12) + 1;
            const fixedPriceGap = month === 0 ? 0 : marketValue(month, model) - val('coPrecio');
            let benchmarkFlow = 0;
            let clientBuyFlow = 0;
            let counterBuyFlow = 0;
            let counterNoBuyFlow = 0;
            let counterDeniedFlow = 0;
            let clientRentMonth = 0;
            let counterRentMonth = 0;
            let benchmarkRentMonth = 0;

            if (month === 0) {
                benchmarkFlow = -model.propertyValue - initialCost;
                clientBuyFlow = -model.propertyValue + val('deposito') - initialCost;
                counterBuyFlow = -model.propertyValue + val('deposito') + val('primaHoy') - initialCost;
                counterNoBuyFlow = counterBuyFlow;
                counterDeniedFlow = counterBuyFlow;
            } else {
                benchmarkRentMonth = benchmarkRent(month);
                clientRentMonth = clientRent(month);
                counterRentMonth = counterRent(month);
                const clientSale = month === monthExercise ? val('precioOpcion') - saleCostAmount(val('precioOpcion')) - val('deposito') : 0;
                const counterSale = month === monthExercise ? val('coPrecio') - saleCostAmount(val('coPrecio')) - val('deposito') : 0;
                const trueUp = month === monthExercise ? val('trueUp') : 0;
                const counterFinal = month === model.months ? marketValue(month, model) + val('valorResidualMejoras') - val('deposito') : 0;
                const deniedGuarantee = month === 6 ? val('garantiaLicencia') - val('deposito') : 0;
                const deniedFinal = month === model.months ? marketValue(month, model) : 0;
                benchmarkFlow = benchmarkRentMonth - expenseMonth + (month === model.months ? marketValue(month, model) : 0);
                clientBuyFlow = month > monthExercise ? 0 : clientRentMonth - expenseMonth + clientSale;
                counterBuyFlow = month > monthExercise ? 0 : counterRentMonth - expenseMonth + counterSale;
                counterNoBuyFlow = counterRentMonth - expenseMonth + trueUp + counterFinal;
                counterDeniedFlow = licenseDeniedRent(month) - expenseMonth + deniedGuarantee + deniedFinal;
            }

            cumulativeCounter += counterNoBuyFlow;
            rows.push({
                month,
                year,
                ipc: year > 0 ? annualInflation(year) : 0,
                benchmarkRent: benchmarkRentMonth,
                clientRent: clientRentMonth,
                counterRent: counterRentMonth,
                ownerCost: month === 0 ? initialCost : expenseMonth,
                benchmarkFlow,
                clientBuyFlow,
                counterBuyFlow,
                counterNoBuyFlow,
                counterDeniedFlow,
                discountedCounterNoBuy: counterNoBuyFlow * df(month, model),
                cumulativeCounter,
                marketValue: month === 0 ? model.propertyValue : marketValue(month, model),
                fixedPriceGap
            });
        }
        return rows;
    }

    function monthlyIrr(flows) {
        function npvAt(rate) {
            return flows.reduce(function (total, flow, month) {
                return total + flow / Math.pow(1 + rate, month);
            }, 0);
        }

        let low = -0.95;
        let high = 1;
        let lowValue = npvAt(low);
        let highValue = npvAt(high);
        if (!Number.isFinite(lowValue) || !Number.isFinite(highValue) || lowValue * highValue > 0) {
            return null;
        }

        for (let i = 0; i < 80; i += 1) {
            const mid = (low + high) / 2;
            const midValue = npvAt(mid);
            if (Math.abs(midValue) < 1) return mid;
            if (lowValue * midValue <= 0) {
                high = mid;
                highValue = midValue;
            } else {
                low = mid;
                lowValue = midValue;
            }
        }
        return (low + high) / 2;
    }

    function annualIrr(flows) {
        const monthly = monthlyIrr(flows);
        return monthly === null ? null : Math.pow(1 + monthly, 12) - 1;
    }

    function formatPercentOrDash(value) {
        return value === null || !Number.isFinite(value) ? 'N/A' : percent.format(value);
    }

    function formatMoneyOrDash(value) {
        return value === null || !Number.isFinite(value) ? 'N/A' : money.format(value);
    }

    function formatDecimalOrDash(value) {
        return value === null || !Number.isFinite(value) ? 'N/A' : decimalInput.format(value);
    }

    function statusPill(ok, labelOk, labelBad) {
        return '<span class="vp-pill ' + (ok ? 'good' : 'bad') + '"><i class="bi ' + (ok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill') + '"></i>' + (ok ? labelOk : labelBad) + '</span>';
    }

    function deltaClass(value, tolerance) {
        if (value >= 0) return 'good';
        if (value >= -Math.abs(tolerance || 80000000)) return 'warn';
        return 'bad';
    }

    function renderKpi(label, value, cls, detail) {
        return '<div class="col-md-6 col-xl-3"><div class="vp-kpi ' + cls + '"><div class="label">' + label + '</div><div class="value">' + value + '</div><small>' + detail + '</small></div></div>';
    }

    function sumFlowRows(rows, start, end, field) {
        if (end < start) return 0;
        return rows.reduce(function (total, row) {
            return total + (row.month >= start && row.month <= end ? Number(row[field] || 0) : 0);
        }, 0);
    }

    function npvFromFlows(flows, monthlyRate) {
        return flows.reduce(function (total, flow, month) {
            return total + flow / Math.pow(1 + monthlyRate, month);
        }, 0);
    }

    function pvFactorMonthlyRange(startMonth, endMonth, monthlyRate) {
        if (monthlyRate === null || endMonth < startMonth) return 0;
        let total = 0;
        for (let month = startMonth; month <= endMonth; month += 1) {
            total += 1 / Math.pow(1 + monthlyRate, month);
        }
        return total;
    }

    function minNonNull(values) {
        const valid = values.filter(function (value) {
            return value !== null && Number.isFinite(value);
        });
        if (valid.length === 0) return null;
        return Math.min.apply(null, valid);
    }

    function clientScenarioProjectedValues(result, item) {
        const scenario = item.scenario;
        const totalInvestment = scenario.totalInvestment;
        const monthlyCapex = scenario.inversionEstimadaCliente / Math.max(scenario.plazoObrasClienteMeses, 1);
        const monthlyStudies = scenario.costoEstudiosTramitesCliente / Math.max(scenario.plazoEstudiosClienteMeses, 1);
        const incomeStartMonth = Math.min(Math.max(1, scenario.mesInicioIngresoCliente), result.model.months);
        const capexEndMonth = scenario.mesInicioCapexCliente + scenario.plazoObrasClienteMeses - 1;
        const studiesEndMonth = scenario.mesInicioEstudiosCliente + scenario.plazoEstudiosClienteMeses - 1;
        const predialGap = clientPredialSaneamientoGap(item.def.key);
        const startupOperatingFlow = scenario.flujoOperativoMensualCliente * scenario.factorFlujoOperacionInicialCliente;
        const monthlyRate = scenario.tasaMinimaCliente > 0 ? Math.pow(1 + scenario.tasaMinimaCliente, 1 / 12) - 1 : null;
        const purchaseValue = item.economics.purchaseValue || val('precioOpcion');
        const purchaseBenefit = item.economics.hasClientPurchaseValue ? purchaseValue - val('precioOpcion') + val('deposito') : null;
        const expectedRecoverable = scenario.valorRecuperableMejorasCliente * scenario.probRecuperacionMejorasCliente;
        const noBuyRecovery = val('deposito') + expectedRecoverable;
        const coverage = val('deposito') + scenario.garantiaAdicionalCliente;
        return {
            totalInvestment,
            monthlyCapex,
            monthlyStudies,
            capexCalendar: 'Mes ' + scenario.mesInicioCapexCliente + ' a ' + capexEndMonth,
            studiesCalendar: 'Mes ' + scenario.mesInicioEstudiosCliente + ' a ' + studiesEndMonth,
            predialMonth: 'Mes ' + scenario.mesAporteSaneamientoPredialCliente,
            incomeStartMonth,
            predialGap,
            startupOperatingFlow,
            monthlyRate,
            purchaseBenefit,
            recoveryProbability: scenario.probRecuperacionMejorasCliente,
            expectedRecoverable,
            noBuyRecovery,
            coverage
        };
    }

    function clientScenarioNegotiationRoom(result, item) {
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const bindingNpv = minNonNull([item.economics.buyNpv, item.economics.noBuyNpv]);
        const usableNpv = Math.max(0, bindingNpv === null ? 0 : bindingNpv);
        const monthlyRate = item.economics.clientMonthlyRate;
        const startMonth = Math.min(25, monthExercise);
        const canonPvFactor = pvFactorMonthlyRange(startMonth, monthExercise, monthlyRate);
        const monthlyCanonRoom = canonPvFactor > 0 ? usableNpv / canonPvFactor : 0;
        const optionPriceRoom = monthlyRate === null ? 0 : usableNpv * Math.pow(1 + monthlyRate, monthExercise);
        return {
            bindingNpv,
            usableNpv,
            monthlyCanonRoom,
            optionPriceRoom
        };
    }

    function clientOperatingFlow(month, scenarioKey = 'base') {
        const scenario = clientScenarioAssumptions(scenarioKey);
        const incomeStartMonth = Math.max(1, Math.round(scenario.mesInicioIngresoCliente || 25));
        if (month < incomeStartMonth) return 0;
        if (month <= Math.max(24, Math.round(val('mesEjercicio')))) {
            return scenario.flujoOperativoMensualCliente * scenario.factorFlujoOperacionInicialCliente;
        }
        return scenario.flujoOperativoMensualCliente;
    }

    function clientInvestmentOutflow(month, scenarioKey = 'base') {
        const scenario = clientScenarioAssumptions(scenarioKey);
        const startMonth = scenario.mesInicioCapexCliente;
        const endMonth = startMonth + scenario.plazoObrasClienteMeses - 1;
        return month >= startMonth && month <= endMonth ? scenario.inversionEstimadaCliente / scenario.plazoObrasClienteMeses : 0;
    }

    function clientStudiesOutflow(month, scenarioKey = 'base') {
        const scenario = clientScenarioAssumptions(scenarioKey);
        const startMonth = scenario.mesInicioEstudiosCliente;
        const endMonth = startMonth + scenario.plazoEstudiosClienteMeses - 1;
        return month >= startMonth && month <= endMonth ? scenario.costoEstudiosTramitesCliente / scenario.plazoEstudiosClienteMeses : 0;
    }

    function clientPredialSaneamientoRequired() {
        return predialNegotiatedAmount();
    }

    function predialNegotiatedAmount() {
        if (val('valorPredialNegociadoManual') > 0) return val('valorPredialNegociadoManual');
        const capitalToPay = Math.max(0, val('capitalPredialAdeudado') * clamp(val('porcentajeCapitalPredialAPagar'), 0, 1));
        const interestToPay = Math.max(0, val('interesPredialAdeudado') * (1 - clamp(val('descuentoInteresesPredialPct'), 0, 1)));
        return capitalToPay + interestToPay;
    }

    function predialNegotiatedSaving() {
        return Math.max(0, val('predialAdeudado') - predialNegotiatedAmount());
    }

    function clientPredialSaneamientoGap(scenarioKey = 'base') {
        return Math.max(0, clientPredialSaneamientoRequired() - clientScenarioAssumptions(scenarioKey).aporteSaneamientoPredialCliente);
    }

    function clientPredialSaneamientoOutflow(month, scenarioKey = 'base') {
        const scenario = clientScenarioAssumptions(scenarioKey);
        return month === scenario.mesAporteSaneamientoPredialCliente ? scenario.aporteSaneamientoPredialCliente : 0;
    }

    function clientEconomics(result, scenarioKey = 'base') {
        const scenario = clientScenarioAssumptions(scenarioKey);
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const hasClientRate = scenario.tasaMinimaCliente > 0;
        const hasExplicitClientPurchaseValue = scenario.valorEsperadoCompraCliente > 0;
        const hasOptionPrice = val('precioOpcion') > 0;
        const hasClientPurchaseValue = hasExplicitClientPurchaseValue || hasOptionPrice;
        const clientMonthlyRate = hasClientRate ? Math.pow(1 + Math.max(scenario.tasaMinimaCliente, 0), 1 / 12) - 1 : null;
        const purchaseValue = hasExplicitClientPurchaseValue ? scenario.valorEsperadoCompraCliente : (hasOptionPrice ? val('precioOpcion') : null);
        const purchaseValueSource = hasExplicitClientPurchaseValue ? 'Valor esperado informado por el cliente.' : (hasOptionPrice ? 'Precio de opcion usado como valor pactado conservador.' : 'Pendiente: no hay precio de opcion ni valor esperado.');
        const buyFlows = [];
        const noBuyFlows = [];
        for (let month = 0; month <= result.model.months; month += 1) {
            let initial = 0;
            if (month === 0) {
                initial = -val('deposito') - scenario.pagoInicialOpcionCliente - scenario.comisionInmobiliariaCliente;
            }
            const operating = clientOperatingFlow(month, scenarioKey);
            const rent = month === 0 ? 0 : result.flowRows[month]?.clientRent || 0;
            const investment = clientInvestmentOutflow(month, scenarioKey);
            const studies = clientStudiesOutflow(month, scenarioKey);
            const predialSaneamiento = clientPredialSaneamientoOutflow(month, scenarioKey);
            const buyTerminal = month === monthExercise && hasClientPurchaseValue ? purchaseValue - val('precioOpcion') + val('deposito') : 0;
            const noBuyTerminal = month === result.model.months ? val('deposito') + (scenario.valorRecuperableMejorasCliente * scenario.probRecuperacionMejorasCliente) : 0;
            buyFlows.push(month > monthExercise ? 0 : initial + operating - rent - investment - studies - predialSaneamiento + buyTerminal);
            noBuyFlows.push(initial + operating - rent - investment - studies - predialSaneamiento + noBuyTerminal);
        }
        const rentYear6 = val('clienteA6_15') || val('clienteA3_5') || 1;
        const nominalGraceBenefit = rangeSum(1, Math.min(24, result.model.months), function (month) {
            return Math.max(0, benchmarkRent(month) - (result.flowRows[month]?.clientRent || 0));
        });
        return {
            purchaseValue,
            purchaseValueSource,
            hasClientRate,
            hasClientPurchaseValue,
            hasExplicitClientPurchaseValue,
            clientMonthlyRate,
            buyFlows,
            noBuyFlows,
            buyNpv: hasClientRate && hasClientPurchaseValue ? npvFromFlows(buyFlows, clientMonthlyRate) : null,
            noBuyNpv: hasClientRate ? npvFromFlows(noBuyFlows, clientMonthlyRate) : null,
            buyIrr: hasClientPurchaseValue ? annualIrr(buyFlows) : null,
            noBuyIrr: annualIrr(noBuyFlows),
            rentCoverage: scenario.flujoOperativoMensualCliente / Math.max(rentYear6, 1),
            nominalGraceBenefit,
            breakEvenMonthlyFlow: rentYear6,
            scenario
        };
    }

    function clientBaseStage(month, monthExercise, totalMonths, incomeStartMonth) {
        if (month === 0) return 'Firma';
        if (month <= 6) return 'Licencias';
        if (month < incomeStartMonth) return 'Obra / preoperacion';
        if (month <= monthExercise) return 'Operacion antes de opcion';
        if (month <= totalMonths) return 'Operacion sin compra';
        return '-';
    }

    function clientBaseConsideration(row, monthExercise, totalMonths) {
        if (row.predialSaneamientoOutflow < 0) return 'Aporte/anticipo para paz y salvo predial antes de licencias.';
        if (row.month === 0) return 'Salida inicial: deposito, prima y comision si aplica.';
        if ((row.capexOutflow < 0 || row.studiesOutflow < 0) && row.operatingFlow <= 0) return 'Periodo financiado por el cliente sin operacion.';
        if (row.month === monthExercise) return 'Neto compra = valor usado de compra - precio opcion + deposito recuperado.';
        if (row.month === totalMonths) return 'Cierre del plazo si no compra: recupera solo lo pactado.';
        if (row.operatingFlow > 0 && row.rentOutflow < 0) return 'Operacion debe cubrir canon e inversion ya ejecutada.';
        return 'Flujo de lectura.';
    }

    function buildClientBaseFlowRows(result, scenarioKey = 'base') {
        const economics = clientEconomics(result, scenarioKey);
        const scenario = economics.scenario;
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const incomeStartMonth = Math.min(Math.max(1, scenario.mesInicioIngresoCliente), result.model.months);
        const rows = [];
        let cumulativeBuy = 0;
        let cumulativeNoBuy = 0;

        for (let month = 0; month <= result.model.months; month += 1) {
            const initialOutflow = month === 0 ? -val('deposito') - scenario.pagoInicialOpcionCliente - scenario.comisionInmobiliariaCliente : 0;
            const capexOutflow = -clientInvestmentOutflow(month, scenarioKey);
            const studiesOutflow = -clientStudiesOutflow(month, scenarioKey);
            const investmentOutflow = initialOutflow + capexOutflow + studiesOutflow;
            const predialSaneamientoOutflow = -clientPredialSaneamientoOutflow(month, scenarioKey);
            const rentOutflow = month === 0 ? 0 : -(result.flowRows[month]?.clientRent || 0);
            const operatingFlow = clientOperatingFlow(month, scenarioKey);
            const buyExpectedValue = month === monthExercise ? economics.purchaseValue : 0;
            const buyOptionPrice = month === monthExercise && economics.hasClientPurchaseValue ? -val('precioOpcion') : 0;
            const buyDepositRecovery = month === monthExercise && economics.hasClientPurchaseValue ? val('deposito') : 0;
            const buyTerminal = economics.hasClientPurchaseValue ? buyExpectedValue + buyOptionPrice + buyDepositRecovery : 0;
            const noBuyDepositRecovery = month === result.model.months ? val('deposito') : 0;
            const noBuyImprovementRecovery = month === result.model.months ? scenario.valorRecuperableMejorasCliente * scenario.probRecuperacionMejorasCliente : 0;
            const noBuyTerminal = noBuyDepositRecovery + noBuyImprovementRecovery;
            const recoveryFlow = buyTerminal !== 0 ? buyDepositRecovery : noBuyTerminal;
            const terminalFlow = buyTerminal !== 0 ? buyTerminal : noBuyTerminal;
            const buyFlow = month > monthExercise ? 0 : initialOutflow + capexOutflow + studiesOutflow + predialSaneamientoOutflow + rentOutflow + operatingFlow + buyTerminal;
            const noBuyFlow = initialOutflow + capexOutflow + studiesOutflow + predialSaneamientoOutflow + rentOutflow + operatingFlow + noBuyTerminal;
            const discountFactor = economics.hasClientRate ? 1 / Math.pow(1 + economics.clientMonthlyRate, month) : null;
            cumulativeBuy += buyFlow;
            cumulativeNoBuy += noBuyFlow;
            const row = {
                month,
                scenarioKey,
                scenarioLabel: scenario.label,
                year: month === 0 ? 0 : Math.floor((month - 1) / 12) + 1,
                stage: clientBaseStage(month, monthExercise, result.model.months, incomeStartMonth),
                initialOutflow,
                capexOutflow,
                studiesOutflow,
                investmentOutflow,
                predialSaneamientoOutflow,
                rentOutflow,
                operatingFlow,
                buyExpectedValue,
                buyOptionPrice,
                recoveryFlow,
                terminalFlow,
                purchaseValuePending: month === monthExercise && !economics.hasClientPurchaseValue,
                buyFlow,
                cumulativeBuy,
                noBuyFlow,
                cumulativeNoBuy,
                discountFactor,
                buyPresentValue: discountFactor === null ? null : buyFlow * discountFactor,
                noBuyPresentValue: discountFactor === null ? null : noBuyFlow * discountFactor
            };
            row.consideration = clientBaseConsideration(row, monthExercise, result.model.months);
            rows.push(row);
        }
        return rows;
    }

    function sumRows(rows, field) {
        return rows.reduce(function (total, row) {
            return total + Number(row[field] || 0);
        }, 0);
    }

    function sumRowsUntil(rows, field, endMonth) {
        return rows.reduce(function (total, row) {
            return total + (row.month <= endMonth ? Number(row[field] || 0) : 0);
        }, 0);
    }

    function clientVpnComponentRows(result, scenarioKey = 'base') {
        const economics = clientEconomics(result, scenarioKey);
        const rows = buildClientBaseFlowRows(result, scenarioKey);
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const pv = function (row, value) {
            return economics.hasClientRate ? value * row.discountFactor : null;
        };
        const sumComponent = function (field, endMonth) {
            if (!economics.hasClientRate) return null;
            return rows.reduce(function (total, row) {
                if (endMonth !== null && row.month > endMonth) return total;
                return total + pv(row, Number(row[field] || 0));
            }, 0);
        };
        const terminalBuy = !economics.hasClientRate || !economics.hasClientPurchaseValue ? null : rows.reduce(function (total, row) {
            if (row.month > monthExercise) return total;
            return total + pv(row, Number(row.terminalFlow || 0));
        }, 0);
        const terminalNoBuy = !economics.hasClientRate ? null : rows.reduce(function (total, row) {
            return total + (row.month === result.model.months ? pv(row, Number(row.terminalFlow || 0)) : 0);
        }, 0);
        const buyInitial = sumComponent('initialOutflow', monthExercise);
        const buyCapex = sumComponent('capexOutflow', monthExercise);
        const buyStudies = sumComponent('studiesOutflow', monthExercise);
        const buyPredialSaneamiento = sumComponent('predialSaneamientoOutflow', monthExercise);
        const buyRent = sumComponent('rentOutflow', monthExercise);
        const buyOperating = sumComponent('operatingFlow', monthExercise);
        const noBuyInitial = sumComponent('initialOutflow', null);
        const noBuyCapex = sumComponent('capexOutflow', null);
        const noBuyStudies = sumComponent('studiesOutflow', null);
        const noBuyPredialSaneamiento = sumComponent('predialSaneamientoOutflow', null);
        const noBuyRent = sumComponent('rentOutflow', null);
        const noBuyOperating = sumComponent('operatingFlow', null);
        return [
            {
                componente: 'Inicial, deposito, prima y comision',
                formula: 'VP de salidas iniciales mes 0',
                buy: buyInitial,
                noBuy: noBuyInitial,
                consideracion: 'Salidas al firmar. La comision se separa porque no es ingreso del propietario.'
            },
            {
                componente: 'CAPEX / obras',
                formula: 'VP de CAPEX distribuido desde mes inicio CAPEX',
                buy: buyCapex,
                noBuy: noBuyCapex,
                consideracion: 'Inversion de obra separada de estudios/licencias para no ocultar el calendario.'
            },
            {
                componente: 'Estudios y licencias',
                formula: 'VP de estudios distribuidos desde mes inicio estudios',
                buy: buyStudies,
                noBuy: noBuyStudies,
                consideracion: 'Arquitectura, estudios, licencias y tramites previos.'
            },
            {
                componente: 'Saneamiento predial/catastro',
                formula: 'VP del aporte cliente para paz y salvo predial',
                buy: buyPredialSaneamiento,
                noBuy: noBuyPredialSaneamiento,
                consideracion: clientPredialSaneamientoGap(scenarioKey) > 0 ? 'Brecha pendiente frente a la deuda reportada: ' + money.format(clientPredialSaneamientoGap(scenarioKey)) + '.' : 'La propuesta cubre el valor predial/catastral reportado.'
            },
            {
                componente: 'Canones pagados',
                formula: 'VP de canon mensual pagado',
                buy: buyRent,
                noBuy: noBuyRent,
                consideracion: 'Pago al propietario segun la propuesta recibida.'
            },
            {
                componente: 'Flujo operativo esperado',
                formula: 'VP de flujo operativo antes de arriendo',
                buy: buyOperating,
                noBuy: noBuyOperating,
                consideracion: 'Si esta en $0, el cliente no ha informado capacidad economica del proyecto.'
            },
            {
                componente: 'Valor terminal',
                formula: 'Compra: valor usado compra - precio opcion + deposito. No compra: deposito + recuperable x probabilidad',
                buy: terminalBuy,
                noBuy: terminalNoBuy,
                consideracion: economics.purchaseValueSource + ' Si no compra, el recuperable se pondera por probabilidad de ocurrencia.'
            },
            {
                componente: 'VPN total',
                formula: 'Suma de los componentes anteriores',
                buy: economics.buyNpv,
                noBuy: economics.noBuyNpv,
                consideracion: 'Resultado final del flujo descontado.'
            }
        ];
    }

    function formulaAuditRows(result) {
        const metrics = clientProposalMetrics(result);
        const economics = clientEconomics(result);
        const rows = buildClientBaseFlowRows(result);
        const monthExercise = metrics.monthExercise;
        const totalInvestment = val('inversionEstimadaCliente') + val('costoEstudiosTramitesCliente');
        const clientAnnualRate = val('tasaMinimaCliente');
        const clientMonthlyRate = economics.clientMonthlyRate;
        const operatingFlow = val('flujoOperativoMensualCliente');
        const matureRent = val('clienteA6_15');
        const coverageResult = operatingFlow > 0 ? matureRent / operatingFlow : null;
        const completedCritical = metrics.completedFields;
        const buyPresentValue = sumRowsUntil(rows, 'buyPresentValue', monthExercise);
        const noBuyPresentValue = sumRows(rows, 'noBuyPresentValue');
        return [
            {
                dato: 'Canon hasta opcion',
                formula: 'Suma canon cliente meses 1 a mes de ejercicio',
                valores: 'Mes ejercicio: ' + monthExercise + '; serie: ' + clientRentSeriesSummary(),
                resultado: money.format(metrics.canonToExercise),
                consideracion: 'Valor nominal; no descuenta VPN ni costos.'
            },
            {
                dato: 'Total nominal si compra',
                formula: 'Canon hasta opcion + precio opcion',
                valores: money.format(metrics.canonToExercise) + ' + ' + money.format(val('precioOpcion')),
                resultado: money.format(metrics.totalIfBuy),
                consideracion: 'Muestra tamano bruto de la oferta, no valor economico neto.'
            },
            {
                dato: 'Valor usado de compra',
                formula: val('valorEsperadoCompraCliente') > 0 ? 'Valor esperado informado por cliente' : 'Precio opcion usado como valor pactado conservador',
                valores: val('valorEsperadoCompraCliente') > 0 ? money.format(val('valorEsperadoCompraCliente')) : money.format(val('precioOpcion')),
                resultado: formatMoneyOrDash(economics.purchaseValue),
                consideracion: economics.purchaseValueSource
            },
            {
                dato: 'Inversion total cliente',
                formula: 'Inversion estimada + estudios/tramites',
                valores: money.format(val('inversionEstimadaCliente')) + ' + ' + money.format(val('costoEstudiosTramitesCliente')),
                resultado: money.format(totalInvestment),
                consideracion: 'No es ingreso del propietario; es esfuerzo economico del cliente.'
            },
            {
                dato: 'CAPEX mensual de obra',
                formula: 'CAPEX / plazo obras',
                valores: money.format(val('inversionEstimadaCliente')) + ' / ' + Math.max(1, Math.round(val('plazoObrasClienteMeses') || 0)) + ' meses; inicia mes ' + Math.max(0, Math.round(val('mesInicioCapexCliente') || 0)),
                resultado: money.format(val('inversionEstimadaCliente') / Math.max(1, Math.round(val('plazoObrasClienteMeses') || 0))),
                consideracion: 'Se muestra separado de estudios/licencias para que el flujo no esconda componentes.'
            },
            {
                dato: 'Estudios y licencias mensuales',
                formula: 'Estudios/licencias / plazo estudios',
                valores: money.format(val('costoEstudiosTramitesCliente')) + ' / ' + Math.max(1, Math.round(val('plazoEstudiosClienteMeses') || 0)) + ' meses; inicia mes ' + Math.max(0, Math.round(val('mesInicioEstudiosCliente') || 0)),
                resultado: money.format(val('costoEstudiosTramitesCliente') / Math.max(1, Math.round(val('plazoEstudiosClienteMeses') || 0))),
                consideracion: 'Permite ver si los costos previos ocurren antes de la obra o junto con ella.'
            },
            {
                dato: 'Inicio de ingresos operativos',
                formula: 'Flujo operativo = $0 antes del mes inicio; desde ese mes entra flujo x factor',
                valores: 'Mes inicio ingresos: ' + Math.max(1, Math.round(val('mesInicioIngresoCliente') || 0)),
                resultado: val('mesInicioIngresoCliente') > 0 ? 'Mes ' + Math.round(val('mesInicioIngresoCliente')) : 'Pendiente',
                consideracion: 'Ubica en el tiempo cuando el proyecto empieza a producir caja para el cliente.'
            },
            {
                dato: 'Cobertura inicial',
                formula: 'Deposito + prima opcion + garantia adicional',
                valores: money.format(val('deposito')) + ' + ' + money.format(val('pagoInicialOpcionCliente')) + ' + ' + money.format(val('garantiaAdicionalCliente')),
                resultado: money.format(metrics.initialCommitment),
                consideracion: 'Deposito reembolsable no equivale a ingreso.'
            },
            {
                dato: 'Brecha paz y salvo predial',
                formula: 'Valor negociado paz y salvo - aporte cliente para saneamiento',
                valores: money.format(metrics.predialSaneamientoRequired) + ' - ' + money.format(metrics.predialSaneamientoContribution),
                resultado: money.format(metrics.predialSaneamientoGap),
                consideracion: metrics.predialSaneamientoGap > 0 ? 'La propuesta no resuelve totalmente el paz y salvo requerido para permisos/licencias.' : 'La propuesta deja cubierto el saneamiento predial reportado.'
            },
            {
                dato: 'Valor negociado predial/catastro',
                formula: val('valorPredialNegociadoManual') > 0 ? 'Liquidacion oficial manual' : 'Capital x % capital a pagar + intereses x (1 - descuento intereses)',
                valores: val('valorPredialNegociadoManual') > 0 ? money.format(val('valorPredialNegociadoManual')) : money.format(val('capitalPredialAdeudado')) + ' x ' + percent.format(clamp(val('porcentajeCapitalPredialAPagar'), 0, 1)) + ' + ' + money.format(val('interesPredialAdeudado')) + ' x (1 - ' + percent.format(clamp(val('descuentoInteresesPredialPct'), 0, 1)) + ')',
                resultado: money.format(metrics.predialSaneamientoRequired),
                consideracion: predialNegotiatedSaving() > 0 ? 'Ahorro estimado frente al recibo actual: ' + money.format(predialNegotiatedSaving()) + '. Validar con Hacienda.' : 'Sin beneficio aplicado; se toma la deuda reportada o liquidacion manual.'
            },
            {
                dato: 'Completitud cliente',
                formula: 'Campos criticos respondidos / campos criticos solicitados',
                valores: completedCritical + ' de ' + metrics.requiredFieldCount + ' campos criticos',
                resultado: percent.format(metrics.completeness),
                consideracion: 'Si esta incompleto, los indicadores son preliminares.'
            },
            {
                dato: 'Tasa mensual cliente',
                formula: '(1 + tasa anual cliente)^(1/12) - 1',
                valores: clientAnnualRate > 0 ? '(1 + ' + percent.format(clientAnnualRate) + ')^(1/12) - 1' : 'Tasa cliente no informada',
                resultado: formatPercentOrDash(clientMonthlyRate),
                consideracion: clientAnnualRate > 0 ? 'Tasa usada para descontar los flujos del cliente.' : 'No sale de la propuesta. Si no hay dato o simulacion aprobada, no se calcula VPN cliente.'
            },
            {
                dato: 'VPN cliente si compra',
                formula: 'Suma [flujo compra mes / (1 + tasa mensual cliente)^mes]',
                valores: economics.hasClientRate && economics.hasClientPurchaseValue ? 'VP flujos compra meses 0 a ' + monthExercise + ': ' + money.format(buyPresentValue) : 'Pendiente: requiere tasa cliente y precio/valor de compra',
                resultado: formatMoneyOrDash(economics.buyNpv),
                consideracion: economics.hasClientRate && economics.hasClientPurchaseValue ? 'Indicador estimado desde la mirada del cliente.' : 'No debe calcularse con supuestos del propietario.'
            },
            {
                dato: 'TIR cliente si compra',
                formula: 'Tasa que hace VPN compra = 0',
                valores: 'Flujos compra meses 0 a ' + monthExercise,
                resultado: formatPercentOrDash(economics.buyIrr),
                consideracion: economics.buyIrr === null ? 'N/A porque los flujos no tienen cambio suficiente entre negativos y positivos.' : 'Comparar contra tasa minima cliente.'
            },
            {
                dato: 'VPN cliente si no compra',
                formula: 'Suma [flujo no compra mes / (1 + tasa mensual cliente)^mes]',
                valores: economics.hasClientRate ? 'VP flujos no compra meses 0 a ' + result.model.months + ': ' + money.format(noBuyPresentValue) : 'Pendiente: requiere tasa cliente',
                resultado: formatMoneyOrDash(economics.noBuyNpv),
                consideracion: economics.hasClientRate ? 'Mide operar como arrendatario sin capturar el valor de compra.' : 'Sin tasa del cliente, no hay VPN cliente defendible.'
            },
            {
                dato: 'Recuperacion esperada si no compra',
                formula: 'Valor recuperable mejoras x probabilidad de ocurrencia',
                valores: money.format(val('valorRecuperableMejorasCliente')) + ' x ' + percent.format(val('probRecuperacionMejorasCliente')),
                resultado: money.format(val('valorRecuperableMejorasCliente') * clamp(val('probRecuperacionMejorasCliente'), 0, 1)),
                consideracion: 'No se trata como certeza: se pondera por la probabilidad estimada.'
            },
            {
                dato: 'Canon / flujo operativo',
                formula: 'Canon maduro / flujo operativo mensual esperado',
                valores: money.format(matureRent) + ' / ' + money.format(operatingFlow),
                resultado: coverageResult === null ? 'N/A' : percent.format(coverageResult),
                consideracion: coverageResult === null ? 'No se puede calcular si el flujo operativo esperado esta en $0.' : 'Mide cuanto pesa el arriendo sobre la caja del negocio.'
            },
            {
                dato: 'Alivio nominal M1-24',
                formula: 'Suma max(canon espejo - canon cliente, 0) meses 1 a 24',
                valores: 'Canon espejo vs canon propuesto durante 24 meses',
                resultado: money.format(economics.nominalGraceBenefit),
                consideracion: 'Es caja que el cliente deja de pagar frente al canon de referencia.'
            }
        ];
    }

    function clientRequiredFieldRows() {
        const numericRows = [
            ['inversionEstimadaCliente', 'Inversion estimada del cliente', val('inversionEstimadaCliente'), 'Permite entender el CAPEX que justifica el canon bajo inicial.', 'Sin inversion, no se puede validar si el alivio inicial tiene soporte.'],
            ['costoEstudiosTramitesCliente', 'Costo estudios y tramites cliente', val('costoEstudiosTramitesCliente'), 'Separa estudios/licencias de obra.', 'Sin este dato la inversion total del cliente queda incompleta.'],
            ['aporteSaneamientoPredialCliente', 'Aporte cliente para paz y salvo predial', val('aporteSaneamientoPredialCliente'), 'Mide si la propuesta trae una solucion economica para predial/catastro antes de permisos.', 'Sin este aporte, queda una brecha frente al paz y salvo requerido.'],
            ['plazoObrasClienteMeses', 'Plazo estimado de obras / licencias', val('plazoObrasClienteMeses'), 'Define durante cuantos meses el cliente estaria invirtiendo sin operar.', 'Sin plazo no se puede distribuir inversion ni validar periodo de gracia.'],
            ['mesInicioCapexCliente', 'Mes inicio CAPEX / obras', val('mesInicioCapexCliente'), 'Ubica desde cuando empieza la inversion de obra.', 'Sin este mes, el CAPEX puede cargarse en un periodo equivocado.'],
            ['mesInicioEstudiosCliente', 'Mes inicio estudios/licencias', val('mesInicioEstudiosCliente'), 'Ubica desde cuando empiezan estudios y tramites.', 'Sin este mes, los costos previos pueden quedar mal ubicados.'],
            ['plazoEstudiosClienteMeses', 'Plazo estudios/licencias', val('plazoEstudiosClienteMeses'), 'Distribuye estudios y tramites en el tiempo.', 'Sin este plazo, estudios y licencias quedan como una suma sin calendario.'],
            ['mesAporteSaneamientoPredialCliente', 'Mes aporte predial/catastro', val('mesAporteSaneamientoPredialCliente'), 'Ubica el aporte para paz y salvo dentro del flujo.', 'Sin este mes, no sabemos cuando se resuelve o se intenta resolver el escollo predial.'],
            ['mesInicioIngresoCliente', 'Mes inicio ingresos operativos', val('mesInicioIngresoCliente'), 'Define desde que mes el proyecto del cliente empieza a generar caja.', 'Sin este mes, el flujo operativo puede quedar mal ubicado en el tiempo.'],
            ['flujoOperativoMensualCliente', 'Flujo operativo mensual esperado', val('flujoOperativoMensualCliente'), 'Permite estimar si el negocio del cliente soporta los canones.', 'Sin flujo operativo, VPN/TIR cliente no explican capacidad real de pago.'],
            ['tasaMinimaCliente', 'Tasa minima cliente / inversionista', val('tasaMinimaCliente'), 'Tasa usada para descontar flujos del cliente.', 'Sin tasa cliente, el VPN cliente queda N/A.'],
            ['valorEsperadoCompraCliente', 'Valor esperado por cliente al comprar', val('valorEsperadoCompraCliente'), 'Valor terminal para calcular el camino si compra.', 'Si esta vacio, se usa el precio de opcion como valor pactado conservador.'],
            ['valorRecuperableMejorasCliente', 'Valor recuperable si no compra', val('valorRecuperableMejorasCliente'), 'Monto que el cliente podria recuperar si no compra.', 'Si esta vacio se asume que solo recupera lo pactado, como deposito.'],
            ['probRecuperacionMejorasCliente', 'Probabilidad recuperacion mejoras', val('probRecuperacionMejorasCliente'), 'Pondera la recuperacion para no tratarla como certeza.', 'Sin probabilidad, la recuperacion queda sobreestimada o subestimada.'],
            ['garantiaAdicionalCliente', 'Garantia adicional ofrecida', val('garantiaAdicionalCliente'), 'Cobertura adicional a deposito o polizas.', 'Si esta vacio, la cobertura economica visible es mas baja.']
        ];
        const textRows = [
            ['destinoUsoCliente', 'Destino / uso propuesto', textVal('destinoUsoCliente'), 'Permite revisar licencias, riesgos y compatibilidad urbanistica.', 'Campo destino / uso propuesto vacio.'],
            ['fuentePagoCompraCliente', 'Fuente de pago compra', textVal('fuentePagoCompraCliente'), 'Mide la probabilidad real de ejercer la opcion.', 'Campo fuente de pago compra vacio.'],
            ['alcanceObrasCliente', 'Alcance de obras e inversion', textVal('alcanceObrasCliente'), 'Describe que se construye, mejora o adecua.', 'Campo alcance de obras vacio.'],
            ['tratamientoSaneamientoPredialCliente', 'Tratamiento del predial/catastro', textVal('tratamientoSaneamientoPredialCliente'), 'Define quien paga, si es anticipo, descuento, gasto o condicion de inicio.', 'Campo tratamiento predial/catastro vacio.'],
            ['condicionesSuspensivasCliente', 'Condiciones para obligarse', textVal('condicionesSuspensivasCliente'), 'Define licencias, permisos y condiciones de salida.', 'Campo condiciones suspensivas vacio.'],
            ['tipoGarantiaCliente', 'Tipo de garantia ofrecida', textVal('tipoGarantiaCliente'), 'Distingue deposito, polizas y garantias reales.', 'Campo tipo de garantia vacio.'],
            ['polizasAseguradoraCliente', 'Polizas / aseguradora', textVal('polizasAseguradoraCliente'), 'Permite saber si hay cobertura aprobada o pendiente.', 'Campo polizas / aseguradora vacio.'],
            ['terminacionLicenciaCliente', 'Salida si niegan licencia', textVal('terminacionLicenciaCliente'), 'Define que pasa si no se puede ejecutar el proyecto.', 'Campo salida por licencia vacio.'],
            ['mejorasCliente', 'Tratamiento de mejoras', textVal('mejorasCliente'), 'Evita discusiones sobre mejoras si no compra.', 'Campo tratamiento de mejoras vacio.']
        ];
        const rows = numericRows.map(function (row) {
            const zeroIsValid = ['mesInicioCapexCliente', 'mesInicioEstudiosCliente', 'mesAporteSaneamientoPredialCliente', 'probRecuperacionMejorasCliente'].includes(row[0]);
            const formatRequiredValue = function (fieldName, value) {
                if (fieldName.toLowerCase().includes('tasa') || fieldName.toLowerCase().includes('prob')) return percent.format(value);
                if (fieldName.toLowerCase().includes('mesinicio') || fieldName.toLowerCase().includes('mesaporte')) return 'Mes ' + Math.round(value);
                if (fieldName.toLowerCase().includes('plazo')) return Math.round(value) + ' meses';
                return money.format(value);
            };
            const empty = zeroIsValid ? Number(row[2]) < 0 : Number(row[2] || 0) <= 0;
            if (row[0] === 'valorEsperadoCompraCliente' && empty && val('precioOpcion') > 0) {
                return {
                    label: row[1],
                    status: 'Usa precio opcion',
                    value: money.format(val('precioOpcion')),
                    use: row[3],
                    impact: 'No hay valorizacion adicional informada por el cliente; se analiza compra a valor pactado.',
                    ok: true
                };
            }
            if (row[0] === 'aporteSaneamientoPredialCliente') {
                const required = clientPredialSaneamientoRequired();
                const contribution = val('aporteSaneamientoPredialCliente');
                const gap = Math.max(0, required - contribution);
                return {
                    label: row[1],
                    status: required <= 0 || gap <= 0 ? 'Cubierto' : (contribution > 0 ? 'Brecha parcial' : 'Campo vacio'),
                    value: 'Aporte: ' + money.format(contribution) + ' / requerido: ' + money.format(required) + ' / brecha: ' + money.format(gap),
                    use: row[3],
                    impact: gap > 0 ? 'Sin cubrir ' + money.format(gap) + ', la propuesta no resuelve plenamente el paz y salvo predial/catastral.' : 'La propuesta cubre el valor reportado para paz y salvo.',
                    ok: required <= 0 || gap <= 0
                };
            }
            return {
                label: row[1],
                status: empty ? 'Campo vacio' : 'Diligenciado',
                value: empty ? 'Campo ' + row[1] + ' vacio' : formatRequiredValue(row[0], Number(row[2] || 0)),
                use: row[3],
                impact: row[4],
                ok: !empty
            };
        });
        textRows.forEach(function (row) {
            const empty = String(row[2] || '').trim() === '';
            rows.push({
                label: row[1],
                status: empty ? 'Campo vacio' : 'Diligenciado',
                value: empty ? row[4] : row[2],
                use: row[3],
                impact: row[4],
                ok: !empty
            });
        });
        return rows;
    }

    function clientProposalMetrics(result) {
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const canonToExercise = sumFlowRows(result.flowRows, 1, monthExercise, 'clientRent');
        const canonFullTerm = sumFlowRows(result.flowRows, 1, result.model.months, 'clientRent');
        const futureAtExercise = marketValue(monthExercise, result.model);
        const initialCommitment = val('deposito') + val('pagoInicialOpcionCliente') + val('garantiaAdicionalCliente');
        const predialSaneamientoRequired = clientPredialSaneamientoRequired();
        const predialSaneamientoContribution = val('aporteSaneamientoPredialCliente');
        const predialSaneamientoGap = clientPredialSaneamientoGap();
        const requiredFields = [
            ['inversionEstimadaCliente', val('inversionEstimadaCliente') > 0],
            ['aporteSaneamientoPredialCliente', predialSaneamientoRequired <= 0 || predialSaneamientoContribution >= predialSaneamientoRequired],
            ['plazoObrasClienteMeses', val('plazoObrasClienteMeses') > 0],
            ['mesInicioCapexCliente', val('mesInicioCapexCliente') >= 0],
            ['mesInicioEstudiosCliente', val('mesInicioEstudiosCliente') >= 0],
            ['plazoEstudiosClienteMeses', val('plazoEstudiosClienteMeses') > 0],
            ['mesAporteSaneamientoPredialCliente', val('mesAporteSaneamientoPredialCliente') >= 0],
            ['mesInicioIngresoCliente', val('mesInicioIngresoCliente') > 0],
            ['destinoUsoCliente', textVal('destinoUsoCliente') !== ''],
            ['fuentePagoCompraCliente', textVal('fuentePagoCompraCliente') !== ''],
            ['alcanceObrasCliente', textVal('alcanceObrasCliente') !== ''],
            ['tratamientoSaneamientoPredialCliente', predialSaneamientoRequired <= 0 || textVal('tratamientoSaneamientoPredialCliente') !== ''],
            ['condicionesSuspensivasCliente', textVal('condicionesSuspensivasCliente') !== ''],
            ['tipoGarantiaCliente', textVal('tipoGarantiaCliente') !== ''],
            ['polizasAseguradoraCliente', textVal('polizasAseguradoraCliente') !== ''],
            ['terminacionLicenciaCliente', textVal('terminacionLicenciaCliente') !== ''],
            ['mejorasCliente', textVal('mejorasCliente') !== '']
        ];
        const completedFields = requiredFields.filter(function (field) { return field[1]; }).length;
        return {
            monthExercise,
            canonToExercise,
            canonFullTerm,
            optionPrice: val('precioOpcion'),
            totalIfBuy: canonToExercise + val('precioOpcion'),
            totalIfNoBuy: canonFullTerm,
            futureAtExercise,
            fixedPriceGap: futureAtExercise - val('precioOpcion'),
            initialCommitment,
            predialSaneamientoRequired,
            predialSaneamientoContribution,
            predialSaneamientoGap,
            completedFields,
            requiredFieldCount: requiredFields.length,
            completeness: requiredFields.length > 0 ? completedFields / requiredFields.length : 1
        };
    }

    function renderClientProposal(result) {
        const kpis = document.getElementById('vp-client-proposal-kpis');
        const economicsKpis = document.getElementById('vp-client-economics-kpis');
        const considerations = document.getElementById('vp-client-proposal-considerations');
        const missingFieldsTable = document.querySelector('#vp-client-missing-fields-table tbody');
        const formulaTable = document.querySelector('#vp-client-formula-table tbody');
        const tableBody = document.querySelector('#vp-client-proposal-table tbody');
        if (!kpis || !tableBody) return;

        const metrics = clientProposalMetrics(result);
        const economics = clientEconomics(result);
        const m = metrics.monthExercise;
        const phaseRows = [
            {
                etapa: 'Firma / garantia',
                meses: 'Mes 0',
                canonBase: money.format(0),
                canonEtapa: money.format(0),
                evento: metrics.initialCommitment > 0 ? 'Compromiso inicial: ' + money.format(metrics.initialCommitment) : 'Sin compromiso inicial',
                acumulado: money.format(0),
                lectura: 'Separar deposito reembolsable, prima no reembolsable y garantias.'
            },
            {
                etapa: 'Comision ofrecida a inmobiliaria',
                meses: 'Firma',
                canonBase: '-',
                canonEtapa: money.format(val('comisionInmobiliariaCliente')),
                evento: 'Pago a inmobiliaria',
                acumulado: money.format(val('comisionInmobiliariaCliente')),
                lectura: 'No es ingreso del propietario; se separa del flujo de la propuesta.'
            },
            {
                etapa: 'Inversion declarada cliente',
                meses: val('plazoObrasClienteMeses') > 0 ? val('plazoObrasClienteMeses') + ' meses' : 'Pendiente',
                canonBase: '-',
                canonEtapa: money.format(val('inversionEstimadaCliente')),
                evento: textVal('destinoUsoCliente') || 'Uso pendiente',
                acumulado: money.format(val('inversionEstimadaCliente')),
                lectura: 'No es ingreso del propietario; sirve para justificar alivio inicial y pedir soportes.'
            }
        ];

        readClientRentSeries().forEach(function (segment) {
            const from = Math.min(result.model.months, Math.max(1, segment.desde_mes));
            const to = Math.min(result.model.months, Math.max(from, segment.hasta_mes));
            phaseRows.push({
                etapa: segment.nombre,
                meses: from + ' a ' + to,
                canonBase: money.format(segment.canon),
                canonEtapa: money.format(sumFlowRows(result.flowRows, from, to, 'clientRent')),
                evento: segment.indexador === 'ninguno' ? 'Sin indexador' : ('Indexador: ' + segment.indexador),
                acumulado: money.format(sumFlowRows(result.flowRows, 1, to, 'clientRent')),
                lectura: segment.observacion || 'Tramo parametrizado de la serie de canon propuesta.'
            });
        });

        phaseRows.push({
            etapa: 'Ejercicio de opcion',
            meses: 'Mes ' + m,
            canonBase: '-',
            canonEtapa: '-',
            evento: 'Precio opcion: ' + money.format(metrics.optionPrice),
            acumulado: money.format(metrics.totalIfBuy),
            lectura: 'Total nominal si compra: canones hasta el mes de ejercicio mas precio pactado.'
        });

        if (result.model.months > m) {
            phaseRows.push({
                etapa: 'Si no ejerce compra',
                meses: (m + 1) + ' a ' + result.model.months,
                canonBase: money.format(val('clienteA6_15')),
                canonEtapa: money.format(sumFlowRows(result.flowRows, m + 1, result.model.months, 'clientRent')),
                evento: 'No hay venta',
                acumulado: money.format(metrics.totalIfNoBuy),
                lectura: 'Total nominal de canones si el contrato sigue sin venta.'
            });
        }

        kpis.innerHTML = [
            renderKpi('Canon hasta opcion', money.format(metrics.canonToExercise), 'warn', 'Suma nominal de canones del cliente hasta mes ' + m + '.'),
            renderKpi('Precio de opcion', money.format(metrics.optionPrice), 'good', 'Precio ofrecido por el cliente si ejerce compra.'),
            renderKpi('Total nominal si compra', money.format(metrics.totalIfBuy), 'good', 'Canon hasta opcion + precio pactado, sin descontar costos ni VPN.'),
            renderKpi('Valor usado de compra', formatMoneyOrDash(economics.purchaseValue), economics.hasClientPurchaseValue ? 'good' : 'warn', economics.purchaseValueSource),
            renderKpi('Inversion cliente', money.format(val('inversionEstimadaCliente')), val('inversionEstimadaCliente') > 0 ? 'good' : 'warn', 'CAPEX declarado; pedir presupuesto y cronograma.'),
            renderKpi('Cobertura inicial', money.format(metrics.initialCommitment), metrics.initialCommitment > 0 ? 'warn' : 'bad', 'Deposito + prima opcion + garantia adicional.'),
            renderKpi('Brecha paz y salvo', money.format(metrics.predialSaneamientoGap), metrics.predialSaneamientoGap <= 0 ? 'good' : 'bad', metrics.predialSaneamientoGap > 0 ? 'Predial/catastro sin resolver dentro de la propuesta.' : 'Predial/catastro cubierto por el aporte propuesto.'),
            renderKpi('Completitud cliente', percent.format(metrics.completeness), metrics.completeness >= 0.8 ? 'good' : 'warn', 'Campos criticos respondidos antes de recomendar.')
        ].join('');

        if (economicsKpis) {
            const canonCoverage = val('flujoOperativoMensualCliente') > 0 ? val('clienteA6_15') / val('flujoOperativoMensualCliente') : null;
            economicsKpis.innerHTML = [
                renderKpi('VPN cliente si compra', formatMoneyOrDash(economics.buyNpv), economics.buyNpv === null ? 'warn' : deltaClass(economics.buyNpv), economics.buyNpv === null ? 'Pendiente: falta tasa cliente o precio/valor de compra.' : 'Estimado con tasa minima cliente.'),
                renderKpi('TIR cliente si compra', formatPercentOrDash(economics.buyIrr), deltaClass((economics.buyIrr || 0) - val('tasaMinimaCliente'), 0.01), 'Se compara contra la tasa minima del cliente.'),
                renderKpi('VPN cliente si no compra', formatMoneyOrDash(economics.noBuyNpv), economics.noBuyNpv === null ? 'warn' : deltaClass(economics.noBuyNpv), economics.noBuyNpv === null ? 'Pendiente: falta tasa cliente.' : 'Operacion como arrendatario sin adquirir el activo.'),
                renderKpi('TIR cliente si no compra', formatPercentOrDash(economics.noBuyIrr), deltaClass((economics.noBuyIrr || 0) - val('tasaMinimaCliente'), 0.01), 'Retorno estimado sin compra.'),
                renderKpi('Canon / flujo operativo', canonCoverage === null ? 'N/A' : percent.format(canonCoverage), canonCoverage !== null && canonCoverage <= 0.35 ? 'good' : 'warn', canonCoverage === null ? 'Falta flujo operativo esperado.' : 'Peso del canon maduro sobre flujo operativo esperado.'),
                renderKpi('Alivio nominal M1-24', money.format(economics.nominalGraceBenefit), 'warn', 'Caja que el cliente deja de pagar frente al canon espejo.')
            ].join('');
        }

        if (formulaTable) {
            formulaTable.innerHTML = formulaAuditRows(result).map(function (row) {
                return '<tr>' +
                    '<td class="fw-bold">' + row.dato + '</td>' +
                    '<td><span class="vp-formula-note">' + row.formula + '</span></td>' +
                    '<td>' + row.valores + '</td>' +
                    '<td class="text-end fw-bold">' + row.resultado + '</td>' +
                    '<td class="text-secondary">' + row.consideracion + '</td>' +
                    '</tr>';
            }).join('');
        }

        if (missingFieldsTable) {
            missingFieldsTable.innerHTML = clientRequiredFieldRows().map(function (row) {
                return '<tr>' +
                    '<td class="fw-bold">' + row.label + '</td>' +
                    '<td>' + statusPill(row.ok, row.status || 'Diligenciado', row.status || 'Campo vacio') + '</td>' +
                    '<td>' + row.value + '</td>' +
                    '<td>' + row.use + '</td>' +
                    '<td class="text-secondary">' + row.impact + '</td>' +
                    '</tr>';
            }).join('');
        }

        if (considerations) {
            const missing = [];
            if (val('inversionEstimadaCliente') <= 0) missing.push('inversion estimada');
            if (clientPredialSaneamientoGap() > 0) missing.push('solucion economica del paz y salvo predial/catastral');
            if (val('plazoObrasClienteMeses') <= 0) missing.push('plazo de obras/licencias');
            if (textVal('destinoUsoCliente') === '') missing.push('uso propuesto');
            if (textVal('fuentePagoCompraCliente') === '') missing.push('fuente de pago de compra');
            if (textVal('alcanceObrasCliente') === '') missing.push('alcance y soportes de obras');
            if (clientPredialSaneamientoRequired() > 0 && textVal('tratamientoSaneamientoPredialCliente') === '') missing.push('tratamiento contractual del predial/catastro');
            if (textVal('condicionesSuspensivasCliente') === '') missing.push('condiciones suspensivas');
            if (textVal('tipoGarantiaCliente') === '') missing.push('tipo de garantia');
            if (textVal('polizasAseguradoraCliente') === '') missing.push('polizas o aseguradora');
            if (textVal('terminacionLicenciaCliente') === '') missing.push('salida si niegan licencia');
            if (textVal('mejorasCliente') === '') missing.push('tratamiento de mejoras');
            considerations.innerHTML = '<strong>Consideraciones sobre el cliente:</strong> ' +
                (missing.length === 0
                    ? 'la propuesta tiene la informacion minima para pasar al analisis contra el propietario.'
                    : 'faltan por confirmar ' + missing.join(', ') + '. Mientras falten, la lectura es descriptiva y no recomendacion final.') +
                ' Los VPN/TIR del cliente son estimaciones internas si no hay respuesta formal del proponente.';
        }

        tableBody.innerHTML = phaseRows.map(function (row) {
            return '<tr>' +
                '<td>' + row.etapa + '</td>' +
                '<td>' + row.meses + '</td>' +
                '<td class="text-end">' + row.canonBase + '</td>' +
                '<td class="text-end">' + row.canonEtapa + '</td>' +
                '<td>' + row.evento + '</td>' +
                '<td class="text-end fw-bold">' + row.acumulado + '</td>' +
                '<td class="text-secondary">' + row.lectura + '</td>' +
                '</tr>';
        }).join('');
    }

    function renderClientBaseAnalysis(result) {
        const kpis = document.getElementById('vp-client-base-kpis');
        const scenarioSummaryBody = document.querySelector('#vp-client-scenario-summary-table tbody');
        const scenarioResultsBody = document.querySelector('#vp-client-scenario-results-table tbody');
        const componentsBody = document.querySelector('#vp-client-vpn-components-table tbody');
        const tbody = document.querySelector('#vp-client-base-flow-table tbody');
        const considerations = document.getElementById('vp-client-base-considerations');
        if (!kpis || !tbody) return;

        const scenarioSummaries = clientScenarioDefs.map(function (scenarioDef) {
            const economics = clientEconomics(result, scenarioDef.key);
            const rows = buildClientBaseFlowRows(result, scenarioDef.key);
            const lastRow = rows[rows.length - 1] || {};
            const exerciseMonth = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
            const exerciseRow = rows.find(function (row) { return row.month === exerciseMonth; }) || {};
            return {
                def: scenarioDef,
                economics,
                rows,
                scenario: economics.scenario,
                lastRow,
                exerciseRow,
                expectedNpv: (economics.buyNpv === null ? 0 : economics.buyNpv) * val('probCompra') + (economics.noBuyNpv === null ? 0 : economics.noBuyNpv) * (1 - val('probCompra'))
            };
        });
        const baseSummary = scenarioSummaries.find(function (item) { return item.def.key === 'base'; }) || scenarioSummaries[0];
        const weightedExpected = scenarioSummaries.reduce(function (total, item) {
            return total + item.expectedNpv * item.def.probability;
        }, 0);
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const visibleRows = scenarioSummaries.flatMap(function (item) {
            const filtered = showAllClientBaseRows ? item.rows : item.rows.filter(function (row) {
                return row.month === 0 || row.month <= 24 || row.month % 12 === 0 || row.month === monthExercise || row.month === result.model.months;
            });
            return filtered;
        });

        kpis.innerHTML = [
            renderKpi('Escenarios cliente', '3', 'good', 'Conservador, base y optimista alimentan el flujo mensual.'),
            renderKpi('VPN esperado ponderado', money.format(weightedExpected), deltaClass(weightedExpected), '30 % conservador, 50 % base y 20 % optimista. Editable despues si definimos probabilidades.'),
            renderKpi('Inversion base cliente', money.format(baseSummary.scenario.totalInvestment), baseSummary.scenario.totalInvestment > 0 ? 'warn' : 'bad', 'Obras + estudios en escenario base.'),
            renderKpi('Brecha predial base', money.format(clientPredialSaneamientoGap('base')), clientPredialSaneamientoGap('base') <= 0 ? 'good' : 'bad', clientPredialSaneamientoGap('base') > 0 ? 'Debe resolverse antes de permisos/licencias.' : 'Saneamiento predial cubierto en base.'),
            renderKpi('VPN base si compra', formatMoneyOrDash(baseSummary.economics.buyNpv), baseSummary.economics.buyNpv === null ? 'warn' : deltaClass(baseSummary.economics.buyNpv), baseSummary.economics.buyNpv === null ? 'Pendiente: falta tasa cliente o precio/valor de compra.' : 'Desde la mirada del cliente.'),
            renderKpi('TIR base si compra', formatPercentOrDash(baseSummary.economics.buyIrr), deltaClass((baseSummary.economics.buyIrr || 0) - baseSummary.scenario.tasaMinimaCliente, 0.01), 'Comparada contra tasa minima del escenario base.'),
            renderKpi('VPN base si no compra', formatMoneyOrDash(baseSummary.economics.noBuyNpv), baseSummary.economics.noBuyNpv === null ? 'warn' : deltaClass(baseSummary.economics.noBuyNpv), baseSummary.economics.noBuyNpv === null ? 'Pendiente: falta tasa cliente.' : 'Operacion sin adquirir el activo.'),
            renderKpi('Alivio M1-24', money.format(baseSummary.economics.nominalGraceBenefit), 'warn', 'Diferencia nominal frente al canon espejo.')
        ].join('');

        if (scenarioSummaryBody) {
            scenarioSummaryBody.innerHTML = scenarioSummaries.map(function (item) {
                const projected = clientScenarioProjectedValues(result, item);
                const gap = clientPredialSaneamientoGap(item.def.key);
                const lectura = gap > 0
                    ? 'No resuelve todo el predial; sirve para negociar aporte, prima o ajuste de canon.'
                    : 'Cubre paz y salvo en este escenario; revisar que quede contractual.';
                return '<tr>' +
                    '<td class="fw-bold">' + item.def.label + '</td>' +
                    '<td class="text-end">' + percent.format(item.def.probability) + '</td>' +
                    '<td class="text-end">' + money.format(projected.totalInvestment) + '</td>' +
                    '<td class="text-end">' + money.format(projected.monthlyCapex) + '</td>' +
                    '<td class="text-end">' + money.format(projected.monthlyStudies) + '</td>' +
                    '<td class="text-end">' + item.scenario.plazoObrasClienteMeses + ' meses</td>' +
                    '<td class="text-end">' + projected.capexCalendar + '</td>' +
                    '<td class="text-end">' + projected.studiesCalendar + '</td>' +
                    '<td class="text-end">' + projected.predialMonth + '</td>' +
                    '<td class="text-end">Mes ' + projected.incomeStartMonth + '</td>' +
                    '<td class="text-end">' + money.format(item.scenario.aporteSaneamientoPredialCliente) + '</td>' +
                    '<td class="text-end ' + flowValueClass(-projected.predialGap) + '">' + money.format(projected.predialGap) + '</td>' +
                    '<td class="text-end">' + money.format(item.scenario.flujoOperativoMensualCliente) + '</td>' +
                    '<td class="text-end">' + money.format(projected.startupOperatingFlow) + '</td>' +
                    '<td class="text-end">' + formatPercentOrDash(projected.monthlyRate) + '</td>' +
                    '<td class="text-end ' + flowValueClass(projected.purchaseBenefit || 0) + '">' + formatMoneyOrDash(projected.purchaseBenefit) + '</td>' +
                    '<td class="text-end">' + percent.format(projected.recoveryProbability) + '</td>' +
                    '<td class="text-end">' + money.format(projected.expectedRecoverable) + '</td>' +
                    '<td class="text-end">' + money.format(projected.noBuyRecovery) + '</td>' +
                    '<td class="text-end">' + money.format(projected.coverage) + '</td>' +
                    '<td class="text-secondary">' + lectura + '</td>' +
                    '</tr>';
            }).join('');
        }

        if (scenarioResultsBody) {
            scenarioResultsBody.innerHTML = scenarioSummaries.map(function (item) {
                const room = clientScenarioNegotiationRoom(result, item);
                const lectura = room.usableNpv > 0
                    ? 'Hay margen teorico para mejorar canon, precio, prima o aporte; se debe negociar sin consumir toda la rentabilidad del cliente.'
                    : 'No aparece holgura financiera: cualquier mejora exigida debe justificarse con riesgo, predial, garantias o valor del inmueble.';
                return '<tr>' +
                    '<td class="fw-bold">' + item.def.label + '</td>' +
                    '<td class="text-end ' + flowValueClass(item.economics.buyNpv || 0) + '">' + formatMoneyOrDash(item.economics.buyNpv) + '</td>' +
                    '<td class="text-end">' + formatPercentOrDash(item.economics.buyIrr) + '</td>' +
                    '<td class="text-end ' + flowValueClass(item.economics.noBuyNpv || 0) + '">' + formatMoneyOrDash(item.economics.noBuyNpv) + '</td>' +
                    '<td class="text-end">' + formatPercentOrDash(item.economics.noBuyIrr) + '</td>' +
                    '<td class="text-end ' + flowValueClass(room.bindingNpv || 0) + '">' + formatMoneyOrDash(room.bindingNpv) + '</td>' +
                    '<td class="text-end ' + flowValueClass(room.monthlyCanonRoom) + '">' + money.format(room.monthlyCanonRoom) + '</td>' +
                    '<td class="text-end ' + flowValueClass(room.optionPriceRoom) + '">' + money.format(room.optionPriceRoom) + '</td>' +
                    '<td class="text-end ' + flowValueClass(item.expectedNpv) + '">' + money.format(item.expectedNpv) + '</td>' +
                    '<td class="text-secondary">' + lectura + '</td>' +
                    '</tr>';
            }).join('');
        }

        if (componentsBody) {
            componentsBody.innerHTML = scenarioSummaries.map(function (item) {
                return clientVpnComponentRows(result, item.def.key).map(function (row, index) {
                    return '<tr>' +
                    '<td class="fw-bold">' + (index === 0 ? item.def.label : '') + '</td>' +
                    '<td class="fw-bold">' + row.componente + '</td>' +
                    '<td><span class="vp-formula-note">' + row.formula + '</span></td>' +
                    '<td class="text-end ' + flowValueClass(row.buy || 0) + '">' + formatMoneyOrDash(row.buy) + '</td>' +
                    '<td class="text-end ' + flowValueClass(row.noBuy || 0) + '">' + formatMoneyOrDash(row.noBuy) + '</td>' +
                    '<td class="text-secondary">' + row.consideracion + '</td>' +
                    '</tr>';
                }).join('');
            }).join('');
        }

        tbody.innerHTML = visibleRows.map(function (row) {
            return '<tr>' +
                '<td class="fw-bold">' + row.scenarioLabel + '</td>' +
                '<td>' + row.month + '</td>' +
                '<td>' + (row.year || '-') + '</td>' +
                '<td>' + row.stage + '</td>' +
                '<td class="text-end ' + flowValueClass(row.initialOutflow) + '">' + money.format(row.initialOutflow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.capexOutflow) + '">' + money.format(row.capexOutflow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.studiesOutflow) + '">' + money.format(row.studiesOutflow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.predialSaneamientoOutflow) + '">' + money.format(row.predialSaneamientoOutflow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.rentOutflow) + '">' + money.format(row.rentOutflow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.operatingFlow) + '">' + money.format(row.operatingFlow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.buyExpectedValue) + '">' + (row.purchaseValuePending ? 'Pendiente' : money.format(row.buyExpectedValue)) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.buyOptionPrice) + '">' + money.format(row.buyOptionPrice) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.recoveryFlow) + '">' + money.format(row.recoveryFlow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.terminalFlow) + '">' + money.format(row.terminalFlow) + '</td>' +
                '<td class="text-end fw-bold ' + flowValueClass(row.buyFlow) + '">' + money.format(row.buyFlow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.cumulativeBuy) + '">' + money.format(row.cumulativeBuy) + '</td>' +
                '<td class="text-end fw-bold ' + flowValueClass(row.noBuyFlow) + '">' + money.format(row.noBuyFlow) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.cumulativeNoBuy) + '">' + money.format(row.cumulativeNoBuy) + '</td>' +
                '<td class="text-end">' + formatDecimalOrDash(row.discountFactor) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.buyPresentValue || 0) + '">' + formatMoneyOrDash(row.buyPresentValue) + '</td>' +
                '<td class="text-end ' + flowValueClass(row.noBuyPresentValue || 0) + '">' + formatMoneyOrDash(row.noBuyPresentValue) + '</td>' +
                '<td class="text-secondary">' + row.consideration + '</td>' +
                '</tr>';
        }).join('');

        if (considerations) {
            considerations.innerHTML = '<strong>Consideracion:</strong> este numeral analiza la propuesta del cliente con tres escenarios probabilisticos. No estamos diciendo que uno sea verdad absoluta: estamos mostrando cuanto cambia el flujo si inversion, plazo, predial, operacion y valor esperado se mueven. La tabla mensual permite ver positivos y negativos como en Excel; despues, en el analisis contra propietario, estos resultados sirven para pedir mejor canon, mejor precio, prima, aporte predial o garantias.';
        }

        const toggle = document.getElementById('vp-toggle-client-base-flow');
        if (toggle) {
            toggle.innerHTML = '<i class="bi bi-table"></i> ' + (showAllClientBaseRows ? 'Ver resumen anual' : 'Ver todos los meses');
        }
    }

    function scenarioShortLabel(scenarioKey) {
        return clientScenarioDef(scenarioKey).label.substring(0, 4) + '.';
    }

    function scenarioInline(values, formatter) {
        return clientScenarioDefs.map(function (scenario) {
            const value = values[scenario.key];
            return '<span class="d-block"><strong>' + scenarioShortLabel(scenario.key) + '</strong> ' + formatter(value, scenario.key) + '</span>';
        }).join('');
    }

    function renderClientScenarioReadings() {
        document.querySelectorAll('[data-vp-scenario-reading]').forEach(function (cell) {
            const key = cell.getAttribute('data-vp-scenario-reading') || '';
            const formula = cell.getAttribute('data-vp-scenario-formula') || '';
            const values = {};
            clientScenarioDefs.forEach(function (scenario) {
                values[scenario.key] = clientScenarioVal(scenario.key, key);
            });
            const investmentMonthly = {};
            const capexCalendar = {};
            const studiesMonthly = {};
            const studiesCalendar = {};
            const totalInvestment = {};
            const predialGap = {};
            const predialMonth = {};
            const initialOperating = {};
            const incomeStart = {};
            const monthlyRate = {};
            const purchaseBenefit = {};
            const noBuyRecovery = {};
            const expectedRecovery = {};
            const coverage = {};
            const initialCommitment = {};
            clientScenarioDefs.forEach(function (scenario) {
                const s = scenario.key;
                const capex = clientScenarioVal(s, 'inversionEstimadaCliente');
                const studies = clientScenarioVal(s, 'costoEstudiosTramitesCliente');
                const months = Math.max(1, Math.round(clientScenarioVal(s, 'plazoObrasClienteMeses') || 1));
                const capexStart = Math.max(0, Math.round(clientScenarioVal(s, 'mesInicioCapexCliente') || 0));
                const studiesStart = Math.max(0, Math.round(clientScenarioVal(s, 'mesInicioEstudiosCliente') || 0));
                const studiesMonths = Math.max(1, Math.round(clientScenarioVal(s, 'plazoEstudiosClienteMeses') || 1));
                const startMonth = Math.max(1, Math.round(clientScenarioVal(s, 'mesInicioIngresoCliente') || 25));
                const predialStart = Math.max(0, Math.round(clientScenarioVal(s, 'mesAporteSaneamientoPredialCliente') || 0));
                const operating = clientScenarioVal(s, 'flujoOperativoMensualCliente');
                const factor = clientScenarioVal(s, 'factorFlujoOperacionInicialCliente');
                const annualRate = clientScenarioVal(s, 'tasaMinimaCliente');
                const expectedValue = clientScenarioVal(s, 'valorEsperadoCompraCliente') || val('precioOpcion');
                const recoverable = clientScenarioVal(s, 'valorRecuperableMejorasCliente');
                const recoveryProbability = clamp(clientScenarioVal(s, 'probRecuperacionMejorasCliente') || 0, 0, 1);
                const guarantee = clientScenarioVal(s, 'garantiaAdicionalCliente');
                const premium = clientScenarioVal(s, 'pagoInicialOpcionCliente');
                const commission = clientScenarioVal(s, 'comisionInmobiliariaCliente');
                totalInvestment[s] = capex + studies;
                investmentMonthly[s] = capex / months;
                capexCalendar[s] = { start: capexStart, end: capexStart + months - 1 };
                studiesMonthly[s] = studies / studiesMonths;
                studiesCalendar[s] = { start: studiesStart, end: studiesStart + studiesMonths - 1 };
                predialGap[s] = Math.max(0, clientPredialSaneamientoRequired() - clientScenarioVal(s, 'aporteSaneamientoPredialCliente'));
                predialMonth[s] = predialStart;
                initialOperating[s] = operating * factor;
                incomeStart[s] = startMonth;
                monthlyRate[s] = annualRate > 0 ? Math.pow(1 + annualRate, 1 / 12) - 1 : null;
                purchaseBenefit[s] = expectedValue - val('precioOpcion') + val('deposito');
                expectedRecovery[s] = recoverable * recoveryProbability;
                noBuyRecovery[s] = val('deposito') + expectedRecovery[s];
                coverage[s] = val('deposito') + guarantee;
                initialCommitment[s] = val('deposito') + premium + guarantee + commission;
            });

            let html = '';
            if (key === 'inversionEstimadaCliente' || key === 'plazoObrasClienteMeses') {
                html = '<span class="vp-formula-note">CAPEX mensual = CAPEX / plazo obras</span>' +
                    scenarioInline(investmentMonthly, function (value, scenarioKey) { return money.format(value) + ' de mes ' + capexCalendar[scenarioKey].start + ' a ' + capexCalendar[scenarioKey].end + '.'; });
            } else if (key === 'mesInicioCapexCliente') {
                html = '<span class="vp-formula-note">Calendario CAPEX = mes inicio a mes inicio + plazo - 1</span>' +
                    scenarioInline(capexCalendar, function (value) { return 'obra de mes ' + value.start + ' a ' + value.end + '.'; });
            } else if (key === 'costoEstudiosTramitesCliente' || key === 'mesInicioEstudiosCliente' || key === 'plazoEstudiosClienteMeses') {
                html = '<span class="vp-formula-note">Estudios mensuales = estudios / plazo estudios</span>' +
                    scenarioInline(studiesMonthly, function (value, scenarioKey) { return money.format(value) + ' de mes ' + studiesCalendar[scenarioKey].start + ' a ' + studiesCalendar[scenarioKey].end + '.'; });
            } else if (key === 'mesInicioIngresoCliente') {
                html = '<span class="vp-formula-note">Antes del mes de inicio el flujo operativo es $0</span>' +
                    scenarioInline(incomeStart, function (value) { return 'ingresos desde mes ' + value + '.'; });
            } else if (key === 'aporteSaneamientoPredialCliente') {
                html = '<span class="vp-formula-note">Brecha predial = deuda negociada - aporte</span>' +
                    scenarioInline(predialGap, function (value, scenarioKey) { return (value > 0 ? 'falta ' + money.format(value) : 'cubre el paz y salvo') + ' en mes ' + predialMonth[scenarioKey] + '.'; });
            } else if (key === 'mesAporteSaneamientoPredialCliente') {
                html = '<span class="vp-formula-note">El aporte predial se carga como salida en el mes indicado</span>' +
                    scenarioInline(predialMonth, function (value) { return 'aporte en mes ' + value + ' (no es valor en pesos).'; });
            } else if (key === 'flujoOperativoMensualCliente' || key === 'factorFlujoOperacionInicialCliente') {
                html = '<span class="vp-formula-note">Flujo arranque = flujo operativo x factor, desde mes inicio ingresos</span>' +
                    scenarioInline(initialOperating, function (value, scenarioKey) { return money.format(value) + ' desde mes ' + incomeStart[scenarioKey] + ' durante arranque operativo.'; });
            } else if (key === 'tasaMinimaCliente') {
                html = '<span class="vp-formula-note">Tasa mensual = (1 + tasa anual)^(1/12) - 1</span>' +
                    scenarioInline(monthlyRate, function (value) { return value === null ? 'pendiente.' : percent.format(value) + ' mensual.'; });
            } else if (key === 'valorEsperadoCompraCliente') {
                html = '<span class="vp-formula-note">Beneficio compra = valor esperado - precio opcion + deposito</span>' +
                    scenarioInline(purchaseBenefit, function (value) { return money.format(value) + ' de valor terminal para el cliente.'; });
            } else if (key === 'valorRecuperableMejorasCliente') {
                html = '<span class="vp-formula-note">Recuperacion no compra = deposito + recuperable x probabilidad</span>' +
                    scenarioInline(noBuyRecovery, function (value, scenarioKey) { return money.format(value) + ' al final; recuperable esperado ' + money.format(expectedRecovery[scenarioKey]) + '.'; });
            } else if (key === 'probRecuperacionMejorasCliente') {
                html = '<span class="vp-formula-note">Valor esperado recuperable = valor recuperable x probabilidad</span>' +
                    scenarioInline(expectedRecovery, function (value) { return money.format(value) + ' como recuperacion esperada.'; });
            } else if (key === 'garantiaAdicionalCliente') {
                html = '<span class="vp-formula-note">Cobertura = deposito + garantia adicional</span>' +
                    scenarioInline(coverage, function (value) { return money.format(value) + ' de cobertura economica.'; });
            } else if (key === 'pagoInicialOpcionCliente') {
                html = '<span class="vp-formula-note">Compromiso inicial = deposito + prima + garantia + comision</span>' +
                    scenarioInline(initialCommitment, function (value) { return money.format(value) + ' comprometido al inicio.'; });
            } else if (key === 'comisionInmobiliariaCliente') {
                html = '<span class="vp-formula-note">Comision = pago comercial separado del flujo del propietario</span>' +
                    scenarioInline(values, function (value) { return money.format(value) + '; no es ingreso del propietario.'; });
            } else {
                html = '<span class="vp-formula-note">' + escapeHtml(formula) + '</span>';
            }
            cell.innerHTML = html;
        });
    }

    function render() {
        const result = scenarioValues();
        renderClientScenarioReadings();
        const buyOk = result.deltas.counterBuy >= 0;
        const noBuyOk = result.deltas.counterNoBuy >= 0;
        const licenseOk = result.deltas.counterDenied >= -val('perdidaMaxLicencia');
        const reliefOk = result.relief >= val('alivioMinimo');
        const expectedOk = result.expected >= 0;
        const allOk = buyOk && noBuyOk && licenseOk && reliefOk && expectedOk;

        document.getElementById('vp-recommendation').innerHTML = '<strong>' + (allOk ? 'Lectura actual: contraoferta defendible.' : 'Lectura actual: todavia requiere ajuste.') + '</strong> ' +
            (allOk
                ? 'Con los datos ingresados, la contraoferta no deja al propietario peor que el benchmark y conserva un alivio inicial para el cliente.'
                : 'Revise los campos que aparecen en amarillo o rojo antes de presentarla como recomendacion.');

        document.getElementById('vp-kpis').innerHTML = [
            renderKpi('Valor inmueble usado', money.format(result.model.propertyValue), 'good', val('valorManual') > 0 ? 'Valor digitado manualmente.' : 'Mayor entre valor catastral y valor implicito por renta.'),
            renderKpi('Tasa minima exigida', percent.format(result.model.annualRate), 'good', 'WACC + riesgo, con piso de mercado.'),
            renderKpi('TIR contra compra', formatPercentOrDash(result.counterBuyIrr), deltaClass((result.counterBuyIrr || 0) - result.model.annualRate, 0.01), 'Se compara contra la tasa minima.'),
            renderKpi('TIR contra no compra', formatPercentOrDash(result.counterNoBuyIrr), deltaClass((result.counterNoBuyIrr || 0) - result.model.annualRate, 0.01), 'Rentabilidad si conserva el inmueble.'),
            renderKpi('Delta si compra', money.format(result.deltas.counterBuy), deltaClass(result.deltas.counterBuy), buyOk ? 'Cumple frente al benchmark.' : 'Debe subir precio, canon o prima.'),
            renderKpi('Delta si no compra', money.format(result.deltas.counterNoBuy), deltaClass(result.deltas.counterNoBuy), noBuyOk ? 'Cumple frente al benchmark.' : 'Debe mejorar canon posterior o true-up.'),
            renderKpi('Delta esperado', money.format(result.expected), deltaClass(result.expected), 'Pondera licencia y compra.')
        ].join('');

        const scenarios = [
            ['Benchmark: 17M + IPC', result.benchmark, 0],
            ['Cliente original sin compra', result.clientNoBuy, result.deltas.clientNoBuy],
            ['Cliente original compra anio 5', result.clientBuy, result.deltas.clientBuy],
            ['Cliente con precio indexado IPC', result.clientIndexed, result.deltas.clientIndexed],
            ['Contraoferta si compra', result.counterBuy, result.deltas.counterBuy],
            ['Contraoferta si no compra', result.counterNoBuy, result.deltas.counterNoBuy],
            ['Contraoferta si licencia se niega', result.counterDenied, result.deltas.counterDenied]
        ];
        document.querySelector('#vp-scenarios-table tbody').innerHTML = scenarios.map(function (row) {
            const ok = row[2] >= 0 || row[0].includes('licencia') && row[2] >= -val('perdidaMaxLicencia');
            return '<tr><td>' + row[0] + '</td><td>' + money.format(row[1]) + '</td><td>' + money.format(row[2]) + '</td><td>' + statusPill(ok, 'Defendible', 'Negociar') + '</td></tr>';
        }).join('');

        document.getElementById('vp-action-plan').innerHTML = [
            '<p><strong>No presentaria la propuesta original sin ajuste</strong> si los deltas de compra o no compra siguen negativos.</p>',
            '<ul class="mb-2">',
            '<li>Precio minimo estimado para empatar compra: <strong>' + money.format(result.advice.minOptionPrice) + '</strong>.</li>',
            '<li>Prima hoy equivalente si se conserva precio fijo: <strong>' + money.format(result.advice.premiumToday) + '</strong>.</li>',
            '<li>True-up estimado si no compra: <strong>' + money.format(result.advice.trueUpRequired) + '</strong>.</li>',
            '<li>Recargo mensual desde mes 25 para recuperar no compra: <strong>' + money.format(result.advice.rentSurchargeFrom25) + '</strong>.</li>',
            '</ul>',
            '<p class="mb-0">La plantilla recomendada parte de $2M, $8M, $19M, $24,5M, precio $3.300M, true-up $100M y garantia $80M; todos son supuestos editables.</p>'
        ].join('');

        renderFrontier(result);
        renderClientProposal(result);
        renderClientBaseAnalysis(result);
        renderFlow(result);
        renderOwnerMessage(result, allOk);
        renderClientRequestMessage();
    }

    let showAllFlowRows = false;
    let showAllClientBaseRows = false;

    function flowValueClass(value) {
        if (value > 0) return 'vp-flow-positive';
        if (value < 0) return 'vp-flow-negative';
        return '';
    }

    function renderFlow(result) {
        const finalRow = result.flowRows[result.flowRows.length - 1];
        const monthExercise = Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months);
        const exerciseRow = result.flowRows[monthExercise] || finalRow;
        const visibleRows = showAllFlowRows ? result.flowRows : result.flowRows.filter(function (row) {
            return row.month === 0 || row.month <= 24 || row.month % 12 === 0 || row.month === monthExercise || row.month === result.model.months;
        });

        document.getElementById('vp-flow-kpis').innerHTML = [
            renderKpi('Plazo modelado', result.model.months + ' meses', 'good', Math.round(result.model.months / 12 * 10) / 10 + ' anios de flujo.'),
            renderKpi('Valor futuro inmueble', money.format(finalRow.marketValue), 'good', 'Valor estimado al final del plazo.'),
            renderKpi('Brecha precio fijo', money.format(exerciseRow.fixedPriceGap), deltaClass(-exerciseRow.fixedPriceGap), 'Valor futuro estimado menos precio de opcion.'),
            renderKpi('VPN contra no compra', money.format(result.counterNoBuy), deltaClass(result.deltas.counterNoBuy), 'Flujo mensual traido a valor presente.')
        ].join('');

        document.querySelector('#vp-flow-table tbody').innerHTML = visibleRows.map(function (row) {
            return '<tr>' +
                '<td>' + row.month + '</td>' +
                '<td>' + (row.year || '-') + '</td>' +
                '<td>' + (row.year ? percent.format(row.ipc) : '-') + '</td>' +
                '<td>' + money.format(row.benchmarkRent) + '</td>' +
                '<td>' + money.format(row.clientRent) + '</td>' +
                '<td>' + money.format(row.counterRent) + '</td>' +
                '<td class="' + flowValueClass(-row.ownerCost) + '">' + money.format(row.ownerCost) + '</td>' +
                '<td class="' + flowValueClass(row.clientBuyFlow) + '">' + money.format(row.clientBuyFlow) + '</td>' +
                '<td class="' + flowValueClass(row.counterBuyFlow) + '">' + money.format(row.counterBuyFlow) + '</td>' +
                '<td class="' + flowValueClass(row.counterNoBuyFlow) + '">' + money.format(row.counterNoBuyFlow) + '</td>' +
                '<td class="' + flowValueClass(row.discountedCounterNoBuy) + '">' + money.format(row.discountedCounterNoBuy) + '</td>' +
                '<td class="' + flowValueClass(row.cumulativeCounter) + '">' + money.format(row.cumulativeCounter) + '</td>' +
                '<td>' + money.format(row.marketValue) + '</td>' +
                '<td class="' + flowValueClass(row.fixedPriceGap) + '">' + money.format(row.fixedPriceGap) + '</td>' +
                '</tr>';
        }).join('');

        const toggle = document.getElementById('vp-toggle-flow');
        if (toggle) {
            toggle.innerHTML = '<i class="bi bi-table"></i> ' + (showAllFlowRows ? 'Ver resumen anual' : 'Ver todos los meses');
        }
    }

    function evaluateAlternative(row) {
        const snapshot = {};
        Object.keys(row).forEach(function (key) { snapshot[key] = val(key); });
        Object.keys(row).forEach(function (key) {
            const field = document.querySelector('[data-vp="' + key + '"]');
            if (field) field.value = row[key];
        });
        const result = scenarioValues();
        Object.keys(snapshot).forEach(function (key) {
            const field = document.querySelector('[data-vp="' + key + '"]');
            if (field) field.value = snapshot[key];
        });
        return result;
    }

    function renderFrontier(current) {
        const alternatives = [
            ['Cliente original', presets.cliente],
            ['Contraoferta recomendada', presets.recomendada],
            ['Simple sin true-up', presets.simple],
            ['Pantalla actual', {
                coM1_6: val('coM1_6'), coM7_24: val('coM7_24'), coA3_5: val('coA3_5'), coA6_15: val('coA6_15'),
                coPrecio: val('coPrecio'), primaHoy: val('primaHoy'), trueUp: val('trueUp'), garantiaLicencia: val('garantiaLicencia')
            }]
        ];
        document.querySelector('#vp-frontier-table tbody').innerHTML = alternatives.map(function (item) {
            const r = item[0] === 'Pantalla actual' ? current : evaluateAlternative(item[1]);
            const ok = r.deltas.counterBuy >= 0 && r.deltas.counterNoBuy >= 0 && r.deltas.counterDenied >= -val('perdidaMaxLicencia') && r.relief >= val('alivioMinimo') && r.expected >= 0;
            const alt = item[1];
            return '<tr><td>' + item[0] + '</td><td>' + money.format(alt.coM1_6) + '</td><td>' + money.format(alt.coM7_24) + '</td><td>' +
                money.format(alt.coA3_5) + '</td><td>' + money.format(alt.coA6_15) + '</td><td>' + money.format(alt.coPrecio) + '</td><td>' +
                money.format(alt.trueUp) + '</td><td>' + money.format(alt.garantiaLicencia) + '</td><td>' + money.format(r.expected) + '</td><td>' +
                statusPill(ok, 'Viable', 'Revisar') + '</td></tr>';
        }).join('');
    }

    function renderOwnerMessage(result, allOk) {
        const message = 'Con base en el modelo de valor presente, se comparo la propuesta recibida contra el escenario de referencia de arrendar el inmueble en ' + money.format(val('canonReferencia')) + ' mensuales actualizados con curva IPC. La tasa minima exigida calculada por WACC y riesgo es ' +
            percent.format(result.model.annualRate) + '. La propuesta original presenta una diferencia aproximada de ' +
            money.format(result.deltas.clientBuy) + ' si el cliente compra en el mes ' + Math.min(Math.max(1, Math.round(val('mesEjercicio'))), result.model.months) + ' y de ' + money.format(result.deltas.clientNoBuy) + ' si no compra. Por esa razon no se recomienda aceptarla sin ajustes. La contraoferta actualmente evaluada propone canon de ' +
            money.format(val('coM1_6')) + ' en meses 1 a 6, ' + money.format(val('coM7_24')) + ' en meses 7 a 24, ' + money.format(val('coA3_5')) + ' como base de anios 3 a 5, ' + money.format(val('coA6_15')) +
            ' como base desde el anio 6 si no hay compra, precio de opcion de ' + money.format(val('coPrecio')) + ', true-up de ' + money.format(val('trueUp')) + ' si no ejerce la compra y garantia contingente de ' +
            money.format(val('garantiaLicencia')) + ' si la licencia se niega. Bajo estos supuestos, el delta esperado es ' + money.format(result.expected) + ', la TIR si compra es ' + formatPercentOrDash(result.counterBuyIrr) + ' y la TIR si no compra es ' + formatPercentOrDash(result.counterNoBuyIrr) + '. Estado: ' + (allOk ? 'defendible para presentar como contraoferta.' : 'requiere ajuste antes de presentarse.');
        document.getElementById('vp-owner-message').value = message;
    }

    function renderClientRequestMessage() {
        const target = document.getElementById('vp-client-request-message');
        if (!target) return;
        target.value = [
            'Asunto: Informacion complementaria para completar analisis de propuesta - inmueble Crespo',
            '',
            'Cordial saludo,',
            '',
            'Con el fin de completar la revision tecnica, financiera y contractual de la propuesta de arrendamiento con opcion de compra presentada, agradecemos remitir la siguiente informacion y soportes. Esta solicitud busca entender adecuadamente la estructura de la propuesta y documentar sus supuestos principales.',
            '',
            '1. Inversion estimada del proyecto',
            '- Valor total estimado de estudios, disenos, licencias, tramites, obra civil, adecuaciones, equipos y puesta en marcha.',
            '- Presupuesto discriminado por rubros y cronograma estimado de desembolsos.',
            '- Soportes disponibles: cotizaciones, planos, renders, anteproyecto, estudios o presupuestos internos.',
            '',
            '2. Paz y salvo predial/catastral',
            '- Indicar si la propuesta contempla pago, anticipo, descuento, imputacion al precio o cualquier otro tratamiento para resolver las obligaciones prediales/catastrales pendientes.',
            '- Precisar valor que asumirian, fecha de pago, condicion contractual y soporte de la fuente de recursos.',
            '- Confirmar si el inicio de licencias, permisos u obras queda condicionado a la obtencion del paz y salvo correspondiente.',
            '',
            '3. Cronograma tecnico',
            '- Tiempo estimado para Curaduria Urbana, IPCC y demas permisos aplicables.',
            '- Tiempo estimado de obra y fecha probable de inicio de operacion.',
            '- Hitos que condicionan el paso de canon reducido a canon operativo.',
            '',
            '4. Garantias y asegurabilidad',
            '- Confirmar si ya existe aprobacion o preaprobacion de aseguradora.',
            '- Indicar polizas ofrecidas, amparos, valores asegurados, vigencia y beneficiarios.',
            '- Precisar si el deposito de $15.000.000 operaria como garantia principal o como alternativa si la aseguradora no aprueba.',
            '- Informar si ofrecerian garantia bancaria, codeudor, fiducia u otra cobertura adicional.',
            '',
            '5. Fuente de pago y ejercicio de la opcion',
            '- Indicar fuente prevista para ejercer la opcion de compra: recursos propios, credito, inversionistas, fiducia u otra fuente.',
            '- Precisar si los posibles abonos anuales al precio serian obligatorios u opcionales, fechas estimadas, valor y tratamiento en caso de no ejercerse la compra.',
            '',
            '6. Condiciones y salida por licencias',
            '- Detallar autorizaciones requeridas: Curaduria, IPCC, autoridad aeronautica u otras.',
            '- Indicar plazo maximo para obtenerlas y documentos que se entregarian al propietario.',
            '- Precisar el procedimiento de restitucion del inmueble si alguna licencia o autorizacion es negada.',
            '',
            '7. Mejoras y restitucion',
            '- Precisar que mejoras quedarian incorporadas al inmueble y cuales podrian retirarse.',
            '- Indicar tratamiento de mejoras si no se ejerce la opcion de compra.',
            '- Confirmar alcance de la obligacion de restitucion, danos, mantenimiento y entrega final.',
            '',
            '8. Informacion financiera y societaria',
            '- Estados financieros recientes, RUT, certificado de existencia y representacion, composicion accionaria si aplica y documentos que requiera la aseguradora.',
            '- Flujo operativo mensual esperado del proyecto antes de canon, o informacion equivalente que soporte la capacidad de pago.',
            '',
            'Con esta informacion podremos completar el analisis de la propuesta recibida y avanzar a la revision comparativa con los propietarios.',
            '',
            'Atentamente,',
            'SU CASA INMOBILIARIA'
        ].join('\n');
    }

    function buildPayload() {
        syncPropertyOptionsJson();
        syncLegacyRentFieldsFromSeries();
        const payload = {};
        inputs.forEach(function (field) {
            payload[field.getAttribute('data-vp')] = parseNumericField(field);
        });
        textInputs.forEach(function (field) {
            payload[field.getAttribute('data-vp-text')] = field.value || '';
        });
        payload.inmuebles_opcionados = readPropertyOptions();
        payload.propuesta_inmueble = selectedProposalProperty();
        payload.cliente_canon_series = readClientRentSeries({ includeDrafts: true });
        payload.modelo_version = 'valoracion_propuestas_v5_cliente_escenarios_probabilisticos';
        payload.fuente_modelo = 'Modelo_generico_valoracion_propuestas_InversKC';
        payload.escenario_info_maestro_activo = document.getElementById('vp-master-info-scenario')?.value || '';
        payload.escenario_contrato_maestro_activo = document.getElementById('vp-master-contract-scenario')?.value || '';
        payload.master_factor_overrides = masterFactorOverrides();
        return payload;
    }

    function buildResultPayload(result) {
        const clientProposal = clientProposalMetrics(result);
        const clientEco = clientEconomics(result, 'base');
        const clientScenarioResults = clientScenarioDefs.map(function (scenarioDef) {
            const economics = clientEconomics(result, scenarioDef.key);
            return {
                escenario: scenarioDef.key,
                probabilidad: scenarioDef.probability,
                inversion_total: economics.scenario.totalInvestment,
                plazo_obras_meses: economics.scenario.plazoObrasClienteMeses,
                mes_inicio_capex: economics.scenario.mesInicioCapexCliente,
                mes_inicio_estudios: economics.scenario.mesInicioEstudiosCliente,
                plazo_estudios_meses: economics.scenario.plazoEstudiosClienteMeses,
                mes_inicio_ingresos_operativos: economics.scenario.mesInicioIngresoCliente,
                mes_aporte_predial: economics.scenario.mesAporteSaneamientoPredialCliente,
                aporte_predial_cliente: economics.scenario.aporteSaneamientoPredialCliente,
                brecha_predial: clientPredialSaneamientoGap(scenarioDef.key),
                flujo_operativo_mensual: economics.scenario.flujoOperativoMensualCliente,
                tasa_minima_cliente: economics.scenario.tasaMinimaCliente,
                valor_recuperable_mejoras: economics.scenario.valorRecuperableMejorasCliente,
                prob_recuperacion_mejoras: economics.scenario.probRecuperacionMejorasCliente,
                vpn_si_compra: economics.buyNpv,
                tir_si_compra: economics.buyIrr,
                vpn_si_no_compra: economics.noBuyNpv,
                tir_si_no_compra: economics.noBuyIrr
            };
        });
        return {
            tipo_propuesta: document.getElementById('vp-tipoPropuesta')?.value || 'arriendo_venta',
            valor_inmueble_usado: result.model.propertyValue,
            valor_implicito_cap_rate: result.model.valueByCapRate,
            valor_catastral: val('valorCatastral'),
            valor_catastral_m2_terreno: val('areaTerreno') > 0 ? val('valorCatastral') / val('areaTerreno') : 0,
            indice_construccion: val('areaTerreno') > 0 ? val('areaConstruida') / val('areaTerreno') : 0,
            anios_deuda_predial_reportados: val('anioFinalDeudaPredial') >= val('anioInicialDeudaPredial') ? val('anioFinalDeudaPredial') - val('anioInicialDeudaPredial') + 1 : 0,
            tasa_interes_mora_predial_anual: val('tasaInteresMoraPredialAnual'),
            tasa_interes_mora_predial_diaria: val('tasaInteresMoraPredialDiaria'),
            descuento_intereses_predial_pct: val('descuentoInteresesPredialPct'),
            porcentaje_capital_predial_a_pagar: val('porcentajeCapitalPredialAPagar'),
            valor_predial_negociado_manual: val('valorPredialNegociadoManual'),
            valor_predial_negociado_estimado: predialNegotiatedAmount(),
            ahorro_estimado_predial_negociado: predialNegotiatedSaving(),
            total_costos_pre: initialOwnerCost(),
            costo_gravamenes_estimado: val('costoGravamenes'),
            costo_saneamiento_estimado: val('costoSaneamiento'),
            detalle_costos_juridicos: legalDetailRows(),
            costo_anual_arriendo_propietario: annualOwnerRentCost(),
            tasa_variable_costos_venta: saleVariableRate(),
            costo_venta_cliente: saleCostAmount(val('precioOpcion')),
            costo_venta_contraoferta: saleCostAmount(val('coPrecio')),
            canon_nominal_cliente_hasta_opcion: clientProposal.canonToExercise,
            canon_nominal_cliente_plazo_total: clientProposal.canonFullTerm,
            total_nominal_cliente_si_compra: clientProposal.totalIfBuy,
            total_nominal_cliente_si_no_compra: clientProposal.totalIfNoBuy,
            brecha_precio_fijo_cliente: clientProposal.fixedPriceGap,
            predial_catastro_requerido_para_paz_y_salvo: clientProposal.predialSaneamientoRequired,
            aporte_cliente_paz_y_salvo_predial: clientProposal.predialSaneamientoContribution,
            brecha_paz_y_salvo_predial: clientProposal.predialSaneamientoGap,
            inversion_estimada_cliente: val('inversionEstimadaCliente'),
            compromiso_inicial_cliente: clientProposal.initialCommitment,
            comision_inmobiliaria_asumida_cliente: val('comisionInmobiliariaCliente'),
            completitud_informacion_cliente: clientProposal.completeness,
            vpn_cliente_si_compra: clientEco.buyNpv,
            tir_cliente_si_compra: clientEco.buyIrr,
            vpn_cliente_si_no_compra: clientEco.noBuyNpv,
            tir_cliente_si_no_compra: clientEco.noBuyIrr,
            alivio_nominal_cliente_m1_24: clientEco.nominalGraceBenefit,
            canon_sobre_flujo_operativo_cliente: val('clienteA6_15') / Math.max(clientEco.scenario.flujoOperativoMensualCliente, 1),
            escenarios_cliente: clientScenarioResults,
            wacc_tecnico: result.model.wacc,
            costo_deuda_neto_wacc: result.model.netDebtCost,
            factor_escudo_fiscal_deuda: result.model.taxShieldFactor,
            tasa_anual_objetivo: result.model.annualRate,
            tasa_mensual: result.model.monthlyRate,
            tir_contraoferta_compra: result.counterBuyIrr,
            tir_contraoferta_no_compra: result.counterNoBuyIrr,
            tir_cliente_compra: result.clientBuyIrr,
            vpn_benchmark: result.benchmark,
            delta_cliente_compra: result.deltas.clientBuy,
            delta_cliente_no_compra: result.deltas.clientNoBuy,
            delta_contraoferta_compra: result.deltas.counterBuy,
            delta_contraoferta_no_compra: result.deltas.counterNoBuy,
            delta_contraoferta_licencia_negada: result.deltas.counterDenied,
            alivio_cliente_m1_24: result.relief,
            delta_esperado: result.expected,
            precio_minimo_opcion: result.advice.minOptionPrice,
            prima_hoy_equivalente: result.advice.premiumToday,
            true_up_requerido: result.advice.trueUpRequired,
            recargo_mensual_desde_25: result.advice.rentSurchargeFrom25,
            garantia_licencia_requerida: result.advice.licenseGuaranteeRequired
        };
    }

    masterFactorsController = window.VPValoracionMasterFactors.create({ escapeHtml, parseLocaleNumber });
    masterAcademyController = window.VPValoracionMasterAcademia.create({ escapeHtml, academyUrl });
    masterIntegrityController = window.VPValoracionMasterIntegrity.create({ escapeHtml });
    masterComparisonController = window.VPValoracionMasterComparison.create({
        money,
        masterMetricValue: function (metrics, key) { return masterMetricValue(metrics, key); },
        scenarioValues
    });
    masterPreviewController = window.VPValoracionMasterPreview.create({
        analysisKey,
        buildPayload,
        buildResultPayload,
        csrfValue,
        escapeHtml,
        masterCatalogUrl,
        masterPreviewUrl,
        money,
        percent,
        renderAcademy: function (rows) { renderMasterAcademy(rows); },
        renderComparison: function (metrics) { renderMasterComparison(metrics); },
        renderFactors: function (rows) { renderMasterFactors(rows); },
        renderIntegrity: function (integrity) { renderMasterIntegrity(integrity); },
        saveForm,
        scenarioValues,
        titleValue: function () { return document.getElementById('vp-titulo')?.value || ''; }
    });
    autosaveController = window.VPValoracionAutosave.create({
        analysisKey,
        autosaveUrl,
        draftFormData,
        initialRevision,
        onSaved: function () { requestMasterPreview(); },
        saveForm,
        saveStatus,
        setTitleValue: function (value) {
            const field = document.getElementById('vp-titulo');
            if (field) field.value = value;
        },
        titleValue: function () { return document.getElementById('vp-titulo')?.value || ''; }
    });

    function masterMetricValue(metrics, key) {
        const item = metrics && metrics[key];
        if (item && typeof item === 'object' && Object.prototype.hasOwnProperty.call(item, 'value')) {
            return item.value;
        }
        return item ?? null;
    }

    function renderMasterKpis(metrics) {
        masterPreviewController?.renderKpis(metrics);
    }

    function renderMasterComparison(metrics) {
        masterComparisonController?.render(metrics);
    }

    function renderMasterIntegrity(integrity) {
        masterIntegrityController?.render(integrity);
    }

    function renderMasterFactors(rows) {
        masterFactorsController?.render(rows);
    }

    function masterFactorOverrides() {
        return masterFactorsController?.overrides() || {};
    }

    function renderMasterAcademy(rows) {
        masterAcademyController?.render(rows);
    }

    function loadMasterCatalog() {
        masterPreviewController?.loadCatalog();
    }

    function requestMasterPreview() {
        masterPreviewController?.requestPreview();
    }

    const legalBaseDriverFields = ['baseCalculoJuridico', 'valorCatastral', 'valorManual', 'canonReferencia', 'capRate'];

    if (saveForm) {
        saveForm.addEventListener('input', markUnsavedFromEvent, true);
        saveForm.addEventListener('change', markUnsavedFromEvent, true);
    }

    masterPreviewController?.bindSelectors();
    masterAcademyController?.bind();
    masterFactorsController?.bind(function () {
        markUnsavedChanges();
        requestMasterPreview();
    });

    const clientRentSeriesTable = document.getElementById('vp-client-rent-series-table');
    if (clientRentSeriesTable) {
        clientRentSeriesTable.addEventListener('input', function () {
            syncLegacyRentFieldsFromSeries();
            render();
        });
        clientRentSeriesTable.addEventListener('change', function () {
            syncLegacyRentFieldsFromSeries();
            render();
            requestMasterPreview();
        });
        clientRentSeriesTable.addEventListener('click', function (event) {
            const button = event.target.closest('[data-vp-remove-client-rent-segment]');
            if (!button) return;
            const row = button.closest('[data-vp-client-rent-segment]');
            if (row && clientRentSeriesTable.querySelectorAll('[data-vp-client-rent-segment]').length > 1) {
                row.remove();
                syncLegacyRentFieldsFromSeries();
                markUnsavedChanges();
                render();
                requestMasterPreview();
            }
        });
        clientRentSeriesTable.addEventListener('blur', function (event) {
            const target = event.target;
            if (target.matches('[data-series-field="canon"]')) {
                target.value = String(target.value || '').trim() === '' ? '' : money.format(parseLocaleNumber(target.value, 'money'));
            }
            if (target.matches('[data-series-field="crecimiento_anual"]')) {
                target.value = String(target.value || '').trim() === '' ? '' : percentInput.format(parseLocaleNumber(target.value, 'percent'));
            }
            if (target.matches('[data-series-field="desde_mes"], [data-series-field="hasta_mes"]')) {
                target.value = String(target.value || '').trim() === '' ? '' : integerInput.format(parseLocaleNumber(target.value, 'integer'));
            }
            syncLegacyRentFieldsFromSeries();
        }, true);
    }

    document.querySelector('[data-vp-add-client-rent-segment]')?.addEventListener('click', function () {
        const series = readClientRentSeries();
        const newNameField = document.getElementById('vp-client-rent-new-name');
        const nextName = String(newNameField?.value || '').trim() || 'Nuevo tramo ' + (series.length + 1);
        writeClientRentSegmentRow({
            draft: true,
            nombre: nextName,
            desde_mes: null,
            hasta_mes: null,
            canon: 0,
            indexador: 'ninguno',
            crecimiento_anual: 0,
            observacion: ''
        });
        if (newNameField) newNameField.value = '';
        const rows = clientRentSeriesTableBody()?.querySelectorAll('[data-vp-client-rent-segment]');
        const addedRow = rows ? rows[rows.length - 1] : null;
        addedRow?.querySelector('[data-series-field="nombre"]')?.focus();
        syncLegacyRentFieldsFromSeries();
        markUnsavedChanges();
        render();
        requestMasterPreview();
    });

    document.querySelector('[data-vp-reset-client-rent-segments]')?.addEventListener('click', function () {
        renderClientRentSeries(defaultClientRentSeries());
        const newNameField = document.getElementById('vp-client-rent-new-name');
        if (newNameField) newNameField.value = '';
        markUnsavedChanges();
        render();
        requestMasterPreview();
    });

    const propertyOptionsTable = document.getElementById('vp-property-options-table');
    if (propertyOptionsTable) {
        propertyOptionsTable.addEventListener('input', function () {
            syncPropertyOptionsJson();
            updateProposalPropertyStatus();
        });
        propertyOptionsTable.addEventListener('change', function (event) {
            const target = event.target;
            if (target.matches('[data-property-field="rol"]') && target.value === 'principal') {
                propertyOptionsTable.querySelectorAll('[data-property-field="rol"]').forEach(function (select) {
                    if (select !== target && select.value === 'principal') {
                        select.value = 'alternativo';
                    }
                });
            }
            syncPropertyOptionsJson();
            refreshProposalPropertySelector();
            markUnsavedChanges();
            render();
        });
        propertyOptionsTable.addEventListener('click', function (event) {
            const button = event.target.closest('[data-vp-remove-property-option]');
            if (!button) return;
            const row = button.closest('[data-vp-property-option]');
            if (row && propertyOptionsTable.querySelectorAll('[data-vp-property-option]').length > 1) {
                row.remove();
                syncPropertyOptionsJson();
                refreshProposalPropertySelector();
                markUnsavedChanges();
                render();
            }
        });
        propertyOptionsTable.addEventListener('blur', function (event) {
            const target = event.target;
            const field = target.getAttribute('data-property-field') || '';
            if (field === 'area_terreno' || field === 'area_construida') {
                target.value = integerInput.format(parseLocaleNumber(target.value, 'integer'));
            }
            if (field === 'valor_catastral' || field === 'valor_comercial' || field === 'canon_referencia') {
                target.value = money.format(parseLocaleNumber(target.value, 'money'));
            }
            syncPropertyOptionsJson();
            refreshProposalPropertySelector();
        }, true);
    }

    document.querySelector('[data-vp-add-property-option]')?.addEventListener('click', function () {
        writePropertyOptionRow({
            rol: 'alternativo',
            referencia: 'Nuevo inmueble',
            direccion: '',
            tipo: '',
            uso_propuesto: '',
            fuente: '',
            observacion: ''
        });
        syncPropertyOptionsJson();
        refreshProposalPropertySelector();
        markUnsavedChanges();
        render();
    });

    document.querySelector('[data-vp-sync-primary-property]')?.addEventListener('click', function () {
        syncPrimaryPropertyFromOptions();
        refreshProposalPropertySelector();
        markUnsavedChanges();
        render();
        requestMasterPreview();
    });

    proposalPropertySelect()?.addEventListener('change', function () {
        markProposalPropertyOnOptions();
        syncPropertyOptionsJson();
        markUnsavedChanges();
        render();
        requestMasterPreview();
    });

    inputs.forEach(function (field) {
        field.addEventListener('input', function () {
            if (legalBaseDriverFields.includes(field.getAttribute('data-vp') || '')) {
                refreshLegalCostBases();
            }
            if (field.getAttribute('data-vp') === 'mesEjercicio' || field.getAttribute('data-vp') === 'plazoAnos') {
                syncLegacyRentFieldsFromSeries();
            }
            render();
        });
        field.addEventListener('blur', function () {
            formatNumericField(field);
            if (legalBaseDriverFields.includes(field.getAttribute('data-vp') || '')) {
                refreshLegalCostBases();
            }
            if (field.getAttribute('data-vp') === 'mesEjercicio' || field.getAttribute('data-vp') === 'plazoAnos') {
                syncLegacyRentFieldsFromSeries();
            }
            render();
        });
        field.addEventListener('focus', function () {
            field.select();
        });
    });

    const legalTable = document.getElementById('vp-legal-costs-table');
    if (legalTable) {
        legalTable.addEventListener('input', function (event) {
            const target = event.target;
            const row = target.closest('tr');
            if (target.classList.contains('js-legal-base') && row) {
                row.setAttribute('data-manual-base', '1');
            }
            recalculateLegalCostTable({ syncCostFields: true });
            render();
        });
        legalTable.addEventListener('change', function (event) {
            const target = event.target;
            const row = target.closest('tr');
            if (target.classList.contains('js-legal-fuente') && row) {
                row.setAttribute('data-manual-base', '0');
                const baseInput = row.querySelector('.js-legal-base');
                if (baseInput) baseInput.value = money.format(baseForLegalSource(target.value));
            }
            recalculateLegalCostTable({ syncCostFields: true });
            render();
        });
        legalTable.addEventListener('blur', function (event) {
            const target = event.target;
            if (target.classList.contains('js-legal-base')) {
                target.value = money.format(parseLocaleNumber(target.value, 'money'));
            }
            if (target.classList.contains('js-legal-tasa')) {
                target.value = percentInput.format(parseLocaleNumber(target.value, 'percent'));
            }
        }, true);
    }

    textInputs.forEach(function (field) {
        if (field.id === 'vp-costos-juridicos-json') return;
        field.addEventListener('input', render);
        field.addEventListener('change', render);
    });

    document.querySelector('[data-vp-client-select]')?.addEventListener('change', function (event) {
        const url = new URL(valuationBaseUrl, window.location.origin);
        url.searchParams.set('cliente_id', event.target.value || '0');
        window.location.href = url.toString();
    });

    document.querySelector('[data-vp-requirement-select]')?.addEventListener('change', function (event) {
        const clientSelect = document.querySelector('[data-vp-client-select]');
        const url = new URL(valuationBaseUrl, window.location.origin);
        url.searchParams.set('cliente_id', clientSelect?.value || '0');
        url.searchParams.set('requerimiento_id', event.target.value || '0');
        window.location.href = url.toString();
    });

    function setNamedField(name, value) {
        const field = document.querySelector('[name="' + name + '"]');
        if (!field) return;
        field.value = value;
    }

    function markDraftOption(selector, label) {
        const select = document.querySelector(selector);
        if (!select) return;
        let option = select.querySelector('option[value="0"][data-vp-draft]');
        if (!option) {
            option = document.createElement('option');
            option.value = '0';
            option.setAttribute('data-vp-draft', '1');
            select.prepend(option);
        }
        option.textContent = label;
        select.value = '0';
    }

    function clearRequirementFields() {
        setNamedField('vp_requerimiento_id', '0');
        setNamedField('vp_req_titulo', '');
        setNamedField('vp_req_tipo_operacion', '');
        setNamedField('vp_req_tipo_inmueble', '');
        setNamedField('vp_req_uso_propuesto', '');
        setNamedField('vp_req_destinacion', '');
        setNamedField('vp_req_finalidad', '');
        setNamedField('vp_req_presupuesto_mensual', '');
        setNamedField('vp_req_presupuesto_ampliable', '1');
        setNamedField('vp_req_zonas_interes', '');
        setNamedField('vp_req_medio_contacto', '');
        setNamedField('vp_req_inmueble_relacionado', '');
        setNamedField('vp_req_ticket_origen', '');
        setNamedField('vp_req_estado', 'nuevo');
        setNamedField('vp_req_mensaje_original', '');
        setNamedField('vp_req_observaciones', '');
        markDraftOption('[data-vp-requirement-select]', 'Nuevo requerimiento sin guardar');
        markUnsavedChanges();
    }

    document.querySelector('[data-vp-new-client]')?.addEventListener('click', function () {
        setNamedField('vp_cliente_id', '0');
        setNamedField('vp_cliente_nombre', '');
        setNamedField('vp_cliente_razon_social', '');
        setNamedField('vp_cliente_correo', '');
        setNamedField('vp_cliente_celular', '');
        setNamedField('vp_cliente_whatsapp', '');
        setNamedField('vp_cliente_identificacion', '');
        setNamedField('vp_cliente_tipo', 'prospecto');
        setNamedField('vp_cliente_estado', 'activo');
        setNamedField('vp_cliente_observaciones', '');
        clearRequirementFields();
        markDraftOption('[data-vp-client-select]', 'Nuevo cliente sin guardar');
        markUnsavedChanges();
    });

    document.querySelector('[data-vp-new-requirement]')?.addEventListener('click', function () {
        clearRequirementFields();
        markUnsavedChanges();
    });

    document.querySelectorAll('[data-vp-preset]').forEach(function (button) {
        button.addEventListener('click', function () {
            const preset = presets[button.getAttribute('data-vp-preset')] || {};
            Object.keys(preset).forEach(function (key) {
                const field = document.querySelector('[data-vp="' + key + '"]');
                if (field) field.value = preset[key];
            });
            formatAllNumberFields();
            refreshLegalCostBases();
            render();
            markUnsavedChanges();
        });
    });

    document.querySelectorAll('[data-vp-client-sim]').forEach(function (button) {
        button.addEventListener('click', function () {
            const preset = clientSimulations[button.getAttribute('data-vp-client-sim')] || {};
            Object.keys(preset).forEach(function (key) {
                const field = document.querySelector('[data-vp="' + key + '"]');
                if (field) field.value = preset[key];
            });
            fillClientScenarioFieldsFromBase();
            formatAllNumberFields();
            render();
            markUnsavedChanges();
        });
    });

    document.querySelector('[data-vp-generate-client-scenarios]')?.addEventListener('click', function () {
        fillClientScenarioFieldsFromBase();
        render();
        markUnsavedChanges();
    });

    document.querySelector('[data-vp-load-client-guide]')?.addEventListener('click', function () {
        fillClientGuideFields();
        render();
        markUnsavedChanges();
    });

    document.getElementById('vp-toggle-flow').addEventListener('click', function () {
        showAllFlowRows = !showAllFlowRows;
        render();
    });

    document.getElementById('vp-toggle-client-base-flow')?.addEventListener('click', function () {
        showAllClientBaseRows = !showAllClientBaseRows;
        render();
    });

    document.querySelectorAll('a[href^="#vp-acad-"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            const targetId = link.getAttribute('href').slice(1);
            const academyTab = document.querySelector('[data-bs-target="#vp-panel-academia"]');
            const academyPanel = document.getElementById(targetId);
            if (academyTab && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(academyTab).show();
            }
            if (academyPanel && window.bootstrap && window.bootstrap.Collapse) {
                window.bootstrap.Collapse.getOrCreateInstance(academyPanel, { toggle: false }).show();
            }
            setTimeout(function () {
                if (academyPanel) academyPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 150);
        });
    });

    document.querySelectorAll('a[href="#vp-client-scenarios-card"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            const target = document.getElementById('vp-client-scenarios-card');
            const proposalTab = document.querySelector('[data-bs-target="#vp-panel-propuesta"]');
            const scenariosTab = document.querySelector('[data-bs-target="#vp-propuesta-sub-escenarios"]');
            if (proposalTab && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(proposalTab).show();
            }
            if (scenariosTab && window.bootstrap && window.bootstrap.Tab) {
                window.bootstrap.Tab.getOrCreateInstance(scenariosTab).show();
            }
            setTimeout(function () {
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 150);
        });
    });

    document.getElementById('vp-copy-summary').addEventListener('click', function () {
        const text = document.getElementById('vp-owner-message').value;
        navigator.clipboard.writeText(text).then(function () {
            alert('Resumen copiado.');
        }).catch(function () {
            alert('No fue posible copiar automaticamente. Puedes copiar el texto desde la pestana Academia.');
        });
    });

    document.getElementById('vp-copy-client-request')?.addEventListener('click', function () {
        const text = document.getElementById('vp-client-request-message')?.value || '';
        navigator.clipboard.writeText(text).then(function () {
            alert('Comunicacion al cliente copiada.');
        }).catch(function () {
            alert('No fue posible copiar automaticamente. Puedes copiar el texto desde la pantalla.');
        });
    });

    saveForm?.addEventListener('submit', function () {
        autosaveController?.setSubmitting(true);
        updateSaveStatus('Guardando en base de datos...', 'saving');
        recalculateLegalCostTable({ syncCostFields: legalDetailRows().length > 0 });
        const result = scenarioValues();
        document.getElementById('vp-payload-json').value = JSON.stringify(buildPayload());
        document.getElementById('vp-resultado-json').value = JSON.stringify(buildResultPayload(result));
    });

    formatAllNumberFields();
    renderPropertyOptions(propertyOptionsFromPayload());
    refreshProposalPropertySelector();
    renderClientRentSeries(clientRentSegmentsFromPayload());
    if (shouldAutoFillClientGuide()) {
        fillClientGuideFields();
        markUnsavedChanges();
    }
    renderLegalCostTable();
    recalculateLegalCostTable({ syncCostFields: legalDetailRows().length > 0 });
    restorePendingDraft();
    render();
    loadMasterCatalog();
})();
</script>
