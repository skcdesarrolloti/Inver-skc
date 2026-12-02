<?php
$labelsGrafica = [];
$valoresGrafica = [];

if (!empty($resultado['detalle'])) {
    foreach ($resultado['detalle'] as $fila) {
        $labelsGrafica[] = 'Ano ' . (int)$fila['anio'];
        $valoresGrafica[] = (float)$fila['valor_patrimonial'];
    }
}

$labelsGraficaJson = htmlspecialchars(json_encode($labelsGrafica), ENT_QUOTES, 'UTF-8');
$valoresGraficaJson = htmlspecialchars(json_encode($valoresGrafica), ENT_QUOTES, 'UTF-8');
?>
<section class="row g-4">
    <div class="col-12 col-xl-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Variables de proyeccion</h3>
                <p class="small text-secondary mb-0">Modelo de crecimiento patrimonial a 1, 5 y 10 anos.</p>
            </div>
            <div class="card-body px-4 pb-4">
                <form method="POST" action="<?= e(ruta_url('proyeccion')) ?>" class="row g-3">
                    <?= input_csrf() ?>

                    <div class="col-12">
                        <label class="form-label">Capital inicial (COP)</label>
                        <input type="number" class="form-control" name="capital_inicial" min="0" step="1000" value="<?= e((string)$entradas['capital_inicial']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Tipo de aporte</label>
                        <select class="form-select" name="tipo_aporte">
                            <option value="mensual" <?= $entradas['tipo_aporte'] === 'mensual' ? 'selected' : '' ?>>Mensual</option>
                            <option value="anual" <?= $entradas['tipo_aporte'] === 'anual' ? 'selected' : '' ?>>Anual</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Aporte periodico (COP)</label>
                        <input type="number" class="form-control" name="aporte_periodico" min="0" step="1000" value="<?= e((string)$entradas['aporte_periodico']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Rentabilidad anual portafolio (%)</label>
                        <input type="number" class="form-control" name="rentabilidad_anual" min="0" max="100" step="0.01" value="<?= e((string)$entradas['rentabilidad_anual']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Crecimiento utilidades (%)</label>
                        <input type="number" class="form-control" name="crecimiento_utilidades" min="0" max="100" step="0.01" value="<?= e((string)$entradas['crecimiento_utilidades']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">% utilidades capitalizadas</label>
                        <input type="number" class="form-control" name="porcentaje_utilidades_capitalizadas" min="0" max="100" step="0.01" value="<?= e((string)$entradas['porcentaje_utilidades_capitalizadas']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Numero de inmuebles proyectados</label>
                        <input type="number" class="form-control" name="numero_inmuebles_proyectados" min="0" step="1" value="<?= e((string)$entradas['numero_inmuebles_proyectados']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Renta esperada mensual por inmueble (COP)</label>
                        <input type="number" class="form-control" name="renta_esperada" min="0" step="1000" value="<?= e((string)$entradas['renta_esperada']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Valorizacion esperada anual (%)</label>
                        <input type="number" class="form-control" name="valorizacion_esperada" min="0" max="100" step="0.01" value="<?= e((string)$entradas['valorizacion_esperada']) ?>" required>
                    </div>

                    <div class="col-12 d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-graph-up-arrow"></i> Calcular proyeccion
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Resultado de crecimiento patrimonial</h3>
                <p class="small text-secondary mb-0">Escenario de consolidacion para estructura familiar</p>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if ($resultado): ?>
                    <?php $resumen = $resultado['resumen'] ?? []; ?>
                    <div class="row g-3 mb-4">
                        <?php foreach ([1, 5, 10] as $h): ?>
                            <div class="col-12 col-md-4">
                                <div class="p-3 rounded border h-100 bg-light-subtle">
                                    <h4 class="h6 mb-2">Horizonte <?= e((string)$h) ?> ano(s)</h4>
                                    <p class="small mb-1">Capital: <strong><?= e(formato_moneda($resumen[$h]['capital'] ?? 0)) ?></strong></p>
                                    <p class="small mb-1">Patrimonio: <strong><?= e(formato_moneda($resumen[$h]['patrimonio'] ?? 0)) ?></strong></p>
                                    <p class="small mb-0">Flujo estimado: <strong><?= e(formato_moneda($resumen[$h]['flujo'] ?? 0)) ?></strong></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <canvas
                        id="graficaProyeccion"
                        data-labels='<?= $labelsGraficaJson ?>'
                        data-values='<?= $valoresGraficaJson ?>'
                        height="120"
                    ></canvas>
                <?php else: ?>
                    <div class="placeholder-empty">
                        <i class="bi bi-graph-up"></i>
                        <p class="mb-0">Calcula una proyeccion para visualizar crecimiento anual, flujo y patrimonio.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($resultado['detalle'])): ?>
<section class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-0">Detalle anual de proyeccion (10 anos)</h3>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Ano</th>
                        <th>Aporte anual</th>
                        <th>Rendimiento</th>
                        <th>Utilidad capitalizada</th>
                        <th>Capital acumulado</th>
                        <th>Inmuebles</th>
                        <th>Valor patrimonial</th>
                        <th>Flujo estimado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($resultado['detalle'] as $fila): ?>
                        <tr>
                            <td><?= e((string)$fila['anio']) ?></td>
                            <td><?= e(formato_moneda($fila['aporte_anual'])) ?></td>
                            <td><?= e(formato_moneda($fila['rendimiento'])) ?></td>
                            <td><?= e(formato_moneda($fila['utilidad_capitalizada'])) ?></td>
                            <td><?= e(formato_moneda($fila['capital_acumulado'])) ?></td>
                            <td><?= e(number_format((float)$fila['inmuebles_estimados'], 2, ',', '.')) ?></td>
                            <td><?= e(formato_moneda($fila['valor_patrimonial'])) ?></td>
                            <td><?= e(formato_moneda($fila['flujo_estimado'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>