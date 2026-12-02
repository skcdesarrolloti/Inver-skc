<?php
$proyectos = is_array($proyectos ?? null) ? $proyectos : [];
$num = static fn(array $row, string $key): float => is_numeric($row[$key] ?? null) ? (float)$row[$key] : 0.0;
$sumar = static fn(string $key): float => array_sum(array_map(static fn(array $row): float => is_numeric($row[$key] ?? null) ? (float)$row[$key] : 0.0, $proyectos));
$totalFichas = count($proyectos);
$totalIngresos = $sumar('ingresos_totales');
$totalCostos = $sumar('costo_total_proyecto');
$totalUtilidad = $sumar('utilidad_proyecto');
$totalVpn = $sumar('vpn');
$margenPortafolio = $totalIngresos > 0 ? $totalUtilidad / $totalIngresos : 0.0;
$maxEscala = max(1.0, $totalIngresos, $totalCostos, $totalUtilidad);
$areaLote = $sumar('area_lote');
$areaConstruible = $sumar('area_construible');
$areaVendible = $sumar('area_vendible');
$areaRentable = $sumar('area_rentable');
$costosMix = [
    'Terreno' => $sumar('valor_terreno'),
    'Construccion existente' => $sumar('valor_construccion_existente'),
    'Directos / mejoras' => $sumar('costo_directo_total'),
    'Indirectos' => $sumar('costo_indirecto_total'),
    'Financieros' => $sumar('costo_financiero_total'),
    'Otros' => $sumar('otros_costos_total'),
];
$totalMix = max(1.0, array_sum($costosMix));
$tipoFichaLabels = [
    'inmueble_para_renta' => 'Inmueble existente',
    'edificio_renta' => 'Edificio o activo de renta',
    'adecuacion_para_operador' => 'Activo para mejora / adecuacion',
    'lote_urbanizacion' => 'Lote / terreno',
    'construccion_para_operador' => 'Construccion para operador',
    'desarrollo_residencial' => 'Desarrollo residencial',
    'desarrollo_comercial' => 'Desarrollo comercial',
    'proyecto_institucional' => 'Institucional / dotacional',
    'proyecto_mixto' => 'Activo mixto',
    'otro' => 'Otro',
];
$fmtNumero = static fn(float $valor): string => number_format($valor, 0, ',', '.');
$fmtPorcentaje = static fn(float $valor): string => number_format($valor * 100, 2, ',', '.') . '%';
$barWidth = static fn(float $valor, float $max): string => number_format(max(3.0, min(100.0, ($valor / max(1.0, $max)) * 100)), 2, '.', '') . '%';
?>

<style>
    .portfolio-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .85rem; }
    .portfolio-kpi { border: 1px solid #dbe6f3; border-radius: 8px; background: #fff; padding: .9rem; min-height: 98px; }
    .portfolio-kpi .label { color: #64748b; font-size: .78rem; font-weight: 800; text-transform: uppercase; }
    .portfolio-kpi .value { color: #0f2f5d; font-size: 1.12rem; font-weight: 900; margin-top: .2rem; }
    .portfolio-chart-row { display: grid; grid-template-columns: minmax(140px, 210px) 1fr minmax(120px, auto); gap: .65rem; align-items: center; padding: .55rem 0; border-bottom: 1px solid #eef2f7; }
    .portfolio-chart-row:last-child { border-bottom: 0; }
    .portfolio-bar-track { height: 12px; background: #edf2f7; border-radius: 999px; overflow: hidden; }
    .portfolio-bar { height: 100%; border-radius: 999px; }
    .portfolio-bar.income { background: #146cda; }
    .portfolio-bar.cost { background: #f59f00; }
    .portfolio-bar.profit { background: #198754; }
    .portfolio-bar.vpn { background: #6f42c1; }
    .portfolio-mix { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: .75rem; }
    .portfolio-mix-item { border: 1px solid #e2e8f0; border-radius: 8px; padding: .75rem; background: #f8fbff; }
    .portfolio-table th { white-space: nowrap; }
    .portfolio-table td { vertical-align: middle; }
    #portafolioDashboard[hidden] { display: none !important; }
</style>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1">Portafolio de Activos</h2>
            <p class="text-secondary mb-0">Listado de fichas analizadas con acceso a su lectura financiera.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-outline-primary" type="button" id="portafolio-dashboard-toggle" aria-expanded="false" aria-controls="portafolioDashboard">
                <i class="bi bi-bar-chart-line"></i> <span data-toggle-label>Ver tablero</span>
            </button>
            <a class="btn btn-primary" href="<?= e(ruta_url('operaciones-estructuradas')) ?>">
                <i class="bi bi-diagram-3"></i> Operaciones
            </a>
        </div>
    </div>
</section>

<div class="mb-4" id="portafolioDashboard" hidden>
<div class="border rounded bg-white p-3 shadow-sm">
<section class="portfolio-kpi-grid mb-4">
    <div class="portfolio-kpi">
        <div class="label">Fichas analizadas</div>
        <div class="value"><?= e($fmtNumero((float)$totalFichas)) ?></div>
        <div class="small text-secondary">Activos en portafolio</div>
    </div>
    <div class="portfolio-kpi">
        <div class="label">Ingresos</div>
        <div class="value"><?= e(formato_moneda($totalIngresos)) ?></div>
        <div class="small text-secondary">Ventas, renta u otros ingresos</div>
    </div>
    <div class="portfolio-kpi">
        <div class="label">Egresos / inversion</div>
        <div class="value"><?= e(formato_moneda($totalCostos)) ?></div>
        <div class="small text-secondary">Terreno, construccion, mejoras y otros</div>
    </div>
    <div class="portfolio-kpi">
        <div class="label">Utilidad</div>
        <div class="value"><?= e(formato_moneda($totalUtilidad)) ?></div>
        <div class="small text-secondary">Margen <?= e($fmtPorcentaje($margenPortafolio)) ?></div>
    </div>
    <div class="portfolio-kpi">
        <div class="label">VPN / VNA</div>
        <div class="value"><?= e(formato_moneda($totalVpn)) ?></div>
        <div class="small text-secondary">Valor presente neto acumulado</div>
    </div>
</section>

<script>
(function () {
    const panel = document.getElementById('portafolioDashboard');
    const toggle = document.getElementById('portafolio-dashboard-toggle');
    if (!panel || !toggle) {
        return;
    }

    const label = toggle.querySelector('[data-toggle-label]');
    const render = function (open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (label) {
            label.textContent = open ? 'Ocultar tablero' : 'Ver tablero';
        }
    };

    render(false);
    toggle.addEventListener('click', function () {
        render(panel.hidden);
    });
})();
</script>

<div class="row g-4 mb-4">
    <div class="col-xl-7">
        <section class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h3 class="h6 mb-3">Lectura financiera del portafolio</h3>
                <?php if ($proyectos === []): ?>
                    <div class="alert alert-info mb-0">Aun no hay fichas analizadas para graficar.</div>
                <?php else: ?>
                    <?php foreach ([
                        ['Ingresos', $totalIngresos, 'income'],
                        ['Egresos / inversion', $totalCostos, 'cost'],
                        ['Utilidad', $totalUtilidad, 'profit'],
                        ['VPN / VNA', $totalVpn, 'vpn'],
                    ] as $barra): ?>
                        <div class="portfolio-chart-row">
                            <div class="fw-semibold"><?= e((string)$barra[0]) ?></div>
                            <div class="portfolio-bar-track">
                                <div class="portfolio-bar <?= e((string)$barra[2]) ?>" style="width: <?= e($barWidth((float)$barra[1], $maxEscala)) ?>"></div>
                            </div>
                            <div class="text-end small fw-semibold"><?= e(formato_moneda((float)$barra[1])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h3 class="h6 mb-3">Medidas relevantes</h3>
                <div class="row g-2">
                    <div class="col-6"><div class="border rounded p-2 h-100"><div class="small text-secondary">Area lote</div><div class="fw-bold"><?= e($fmtNumero($areaLote)) ?> m2</div></div></div>
                    <div class="col-6"><div class="border rounded p-2 h-100"><div class="small text-secondary">Area construible</div><div class="fw-bold"><?= e($fmtNumero($areaConstruible)) ?> m2</div></div></div>
                    <div class="col-6"><div class="border rounded p-2 h-100"><div class="small text-secondary">Area vendible</div><div class="fw-bold"><?= e($fmtNumero($areaVendible)) ?> m2</div></div></div>
                    <div class="col-6"><div class="border rounded p-2 h-100"><div class="small text-secondary">Area rentable</div><div class="fw-bold"><?= e($fmtNumero($areaRentable)) ?> m2</div></div></div>
                </div>
            </div>
        </section>
    </div>
</div>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h3 class="h6 mb-3">Composicion de costos e inversiones</h3>
        <div class="portfolio-mix">
            <?php foreach ($costosMix as $label => $valor): ?>
                <?php $participacion = $valor / $totalMix; ?>
                <div class="portfolio-mix-item">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <span class="fw-semibold"><?= e($label) ?></span>
                        <span class="small text-secondary"><?= e($fmtPorcentaje($participacion)) ?></span>
                    </div>
                    <div class="portfolio-bar-track mb-2">
                        <div class="portfolio-bar cost" style="width: <?= e($barWidth($valor, $totalMix)) ?>"></div>
                    </div>
                    <div class="small fw-semibold"><?= e(formato_moneda($valor)) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
</div>
</div>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <?php if ($proyectos === []): ?>
            <div class="alert alert-info mb-0">
                Aun no hay fichas analizadas. Ingresa a <strong>Operaciones</strong> para iniciar el primer expediente.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle portfolio-table">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Tipo de ficha</th>
                        <th>Ciudad</th>
                        <th>Estado</th>
                        <th class="text-end">Area rentable</th>
                        <th class="text-end">Ingresos</th>
                        <th class="text-end">Costo total</th>
                        <th class="text-end">Utilidad</th>
                        <th class="text-end">Rentabilidad</th>
                        <th class="text-end">VPN / VNA</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($proyectos as $item): ?>
                        <?php
                        $tipoCodigo = (string)($item['tipo_proyecto'] ?? '');
                        $ingresos = $num($item, 'ingresos_totales');
                        $utilidad = $num($item, 'utilidad_proyecto');
                        $margen = $ingresos > 0 ? $utilidad / $ingresos : $num($item, 'margen_proyecto');
                        ?>
                        <tr>
                            <td><?= e((string)($item['id'] ?? '')) ?></td>
                            <td><?= e((string)($item['nombre'] ?? '')) ?></td>
                            <td><?= e((string)($tipoFichaLabels[$tipoCodigo] ?? $tipoCodigo)) ?></td>
                            <td><?= e((string)($item['ciudad'] ?? '')) ?></td>
                            <td><?= e((string)($item['estado'] ?? '')) ?></td>
                            <td class="text-end"><?= e($fmtNumero($num($item, 'area_rentable'))) ?> m2</td>
                            <td class="text-end"><?= e(formato_moneda($item['ingresos_totales'] ?? 0)) ?></td>
                            <td class="text-end"><?= e(formato_moneda($item['costo_total_proyecto'] ?? 0)) ?></td>
                            <td class="text-end"><?= e(formato_moneda($item['utilidad_proyecto'] ?? 0)) ?></td>
                            <td class="text-end"><?= e($fmtPorcentaje($margen)) ?></td>
                            <td class="text-end"><?= e(formato_moneda($item['vpn'] ?? 0)) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('proyectos-show', ['id' => (int)($item['id'] ?? 0)])) ?>">
                                        Ver
                                    </a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(ruta_url('proyectos-edit', ['id' => (int)($item['id'] ?? 0)])) ?>">
                                        Editar
                                    </a>
                                    <form method="post" action="<?= e(ruta_url('proyectos-delete')) ?>" onsubmit="return confirm('Se eliminara la ficha base seleccionada. Deseas continuar?');">
                                        <?= input_csrf() ?>
                                        <input type="hidden" name="proyecto_id" value="<?= e((string)((int)($item['id'] ?? 0))) ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
