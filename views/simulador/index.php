<?php
$escenariosOrden = [
    'Reparto de dividendos',
    'Reinversion en inmobiliaria',
    'Capitalizacion de subordinada',
    'Escenario mixto',
];

$chartLabels = [];
$chartValues = [];

if (!empty($resultado['escenarios'])) {
    foreach ($escenariosOrden as $nombreEscenario) {
        if (!isset($resultado['escenarios'][$nombreEscenario]['10'])) {
            continue;
        }
        $chartLabels[] = $nombreEscenario;
        $chartValues[] = (float)$resultado['escenarios'][$nombreEscenario]['10']['valor_total'];
    }
}

$chartLabelsJson = htmlspecialchars(json_encode($chartLabels), ENT_QUOTES, 'UTF-8');
$chartValuesJson = htmlspecialchars(json_encode($chartValues), ENT_QUOTES, 'UTF-8');
?>
<section class="row g-4">
    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Variables del simulador</h3>
                <p class="small text-secondary mb-0">Compara dividendos, reinversion y capitalizacion en subordinada.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <form method="POST" action="<?= e(ruta_url('simulador')) ?>" class="row g-3">
                    <?= input_csrf() ?>

                    <div class="col-12">
                        <label class="form-label">Utilidad antes de impuestos (COP)</label>
                        <input type="number" class="form-control" name="utilidad_antes_impuestos" step="1000" min="0" value="<?= e((string)$entradas['utilidad_antes_impuestos']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tasa impuesto de renta (%)</label>
                        <input type="number" class="form-control" name="tasa_impuesto_renta" step="0.01" min="0" max="100" value="<?= e((string)$entradas['tasa_impuesto_renta']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tasa impuesto a dividendos (%)</label>
                        <input type="number" class="form-control" name="tasa_impuesto_dividendos" step="0.01" min="0" max="100" value="<?= e((string)$entradas['tasa_impuesto_dividendos']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">% Dividendos</label>
                        <input type="number" class="form-control" name="porcentaje_dividendos" step="0.01" min="0" max="100" value="<?= e((string)$entradas['porcentaje_dividendos']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">% Reinversion</label>
                        <input type="number" class="form-control" name="porcentaje_reinversion" step="0.01" min="0" max="100" value="<?= e((string)$entradas['porcentaje_reinversion']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">% Subordinada</label>
                        <input type="number" class="form-control" name="porcentaje_subordinada" step="0.01" min="0" max="100" value="<?= e((string)$entradas['porcentaje_subordinada']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Rentabilidad esperada subordinada (%)</label>
                        <input type="number" class="form-control" name="rentabilidad_subordinada" step="0.01" min="0" max="100" value="<?= e((string)$entradas['rentabilidad_subordinada']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Crecimiento utilidades (%)</label>
                        <input type="number" class="form-control" name="crecimiento_utilidades" step="0.01" min="0" max="100" value="<?= e((string)$entradas['crecimiento_utilidades']) ?>" required>
                    </div>

                    <div class="col-12 d-grid">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-calculator"></i> Ejecutar simulacion
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Resultados comparativos</h3>
                <p class="small text-secondary mb-0">Acumulado en horizonte de 1, 5 y 10 anos</p>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if ($resultado): ?>
                    <div class="mb-3 p-3 rounded border bg-light-subtle">
                        <p class="mb-1"><strong>Utilidad neta inicial:</strong> <?= e(formato_moneda($resultado['utilidad_neta_inicial'] ?? 0)) ?></p>
                        <p class="mb-1"><strong>Recomendacion automatica:</strong> <?= e($resultado['recomendacion']['titulo'] ?? '-') ?></p>
                        <p class="mb-0 small text-secondary"><?= e($resultado['recomendacion']['detalle'] ?? '') ?></p>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Escenario</th>
                                    <th>Valor 1 ano</th>
                                    <th>Valor 5 anos</th>
                                    <th>Valor 10 anos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($escenariosOrden as $escenarioNombre): ?>
                                    <?php if (!isset($resultado['escenarios'][$escenarioNombre])) { continue; } ?>
                                    <tr>
                                        <td><?= e($escenarioNombre) ?></td>
                                        <td><?= e(formato_moneda($resultado['escenarios'][$escenarioNombre]['1']['valor_total'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($resultado['escenarios'][$escenarioNombre]['5']['valor_total'] ?? 0)) ?></td>
                                        <td><?= e(formato_moneda($resultado['escenarios'][$escenarioNombre]['10']['valor_total'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <canvas
                        id="graficaSimulador"
                        data-labels='<?= $chartLabelsJson ?>'
                        data-values='<?= $chartValuesJson ?>'
                        height="120"
                    ></canvas>
                <?php else: ?>
                    <div class="placeholder-empty">
                        <i class="bi bi-bar-chart"></i>
                        <p class="mb-0">Ejecuta una simulacion para ver resultados, comparativos y recomendacion automatica.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($resultado): ?>
<section class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-0">Detalle del escenario mixto</h3>
    </div>
    <div class="card-body px-4 pb-4">
        <?php $mixto = $resultado['escenarios']['Escenario mixto'] ?? []; ?>
        <div class="row g-3">
            <?php foreach ([1, 5, 10] as $h): ?>
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded border h-100 bg-white">
                        <h4 class="h6 mb-3"><?= e((string)$h) ?> ano(s)</h4>
                        <p class="mb-2 small">Caja neta socios: <strong><?= e(formato_moneda($mixto[(string)$h]['caja_neta_socios'] ?? 0)) ?></strong></p>
                        <p class="mb-2 small">Capital retenido: <strong><?= e(formato_moneda($mixto[(string)$h]['capital_retenido'] ?? 0)) ?></strong></p>
                        <p class="mb-2 small">Capital subordinada: <strong><?= e(formato_moneda($mixto[(string)$h]['capital_subordinada'] ?? 0)) ?></strong></p>
                        <p class="mb-0 small">Valor total: <strong><?= e(formato_moneda($mixto[(string)$h]['valor_total'] ?? 0)) ?></strong></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>