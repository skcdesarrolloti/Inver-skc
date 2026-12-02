<?php
$proyecto = is_array($proyecto ?? null) ? $proyecto : [];
$tipologias = is_array($proyecto['tipologias'] ?? null) ? $proyecto['tipologias'] : [];
$costos = is_array($proyecto['costos'] ?? null) ? $proyecto['costos'] : [];
$cronograma = is_array($proyecto['cronograma'] ?? null) ? $proyecto['cronograma'] : [];
$proyectoId = (int)($proyecto['id'] ?? 0);
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h2 class="h5 mb-1">Ficha base #<?= e((string)$proyectoId) ?> - <?= e((string)($proyecto['nombre'] ?? 'Sin nombre')) ?></h2>
            <p class="text-secondary mb-0">
                Tipo: <?= e((string)($proyecto['tipo_proyecto'] ?? '-')) ?> |
                Ciudad: <?= e((string)($proyecto['ciudad'] ?? '-')) ?> |
                Estado: <?= e((string)($proyecto['estado'] ?? '-')) ?>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos')) ?>">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('proyectos-edit', ['id' => $proyectoId])) ?>">
                <i class="bi bi-pencil-square"></i> Editar
            </a>
            <a class="btn btn-outline-success" href="<?= e(ruta_url('patrimonial-residual-experto', ['proyecto_id' => $proyectoId])) ?>">
                <i class="bi bi-send-check"></i> Enviar a Metodo Residual
            </a>
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('proyectos-config')) ?>">
                <i class="bi bi-gear"></i> Config
            </a>
            <form method="post" action="<?= e(ruta_url('proyectos-delete')) ?>" onsubmit="return confirm('Se eliminara este proyecto y su detalle. Deseas continuar?');">
                <?= input_csrf() ?>
                <input type="hidden" name="proyecto_id" value="<?= e((string)$proyectoId) ?>">
                <button class="btn btn-outline-danger" type="submit">
                    <i class="bi bi-trash"></i> Eliminar
                </button>
            </form>
        </div>
    </div>
</section>

<div class="row g-4">
    <div class="col-lg-7">
        <section class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h3 class="h6 mb-3">Resumen financiero</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">Ingresos totales</small>
                            <strong><?= e(formato_moneda($proyecto['ingresos_totales'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">Costo total</small>
                            <strong><?= e(formato_moneda($proyecto['costo_total_proyecto'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">Utilidad</small>
                            <strong><?= e(formato_moneda($proyecto['utilidad_proyecto'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">Margen</small>
                            <strong><?= e(number_format(((float)($proyecto['margen_proyecto'] ?? 0)) * 100, 2, ',', '.')) ?>%</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">VPN</small>
                            <strong><?= e(formato_moneda($proyecto['vpn'] ?? 0)) ?></strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">TIR</small>
                            <strong><?= e(number_format(((float)($proyecto['tir'] ?? 0)) * 100, 4, ',', '.')) ?>%</strong>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <small class="text-secondary d-block">Payback</small>
                            <strong><?= ($proyecto['payback_meses'] ?? null) === null ? 'N/D' : e((string)$proyecto['payback_meses']) . ' meses' ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h3 class="h6 mb-0">Tipologias (<?= count($tipologias) ?>)</h3>
            </div>
            <div class="card-body p-0">
                <?php if ($tipologias === []): ?>
                    <p class="text-secondary p-3 mb-0">Sin tipologias registradas.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                            <tr>
                                <th>Tipo</th>
                                <th class="text-end">Cantidad</th>
                                <th class="text-end">Area total</th>
                                <th class="text-end">Ingreso total</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($tipologias as $item): ?>
                                <tr>
                                    <td><?= e((string)($item['tipo_unidad'] ?? '')) ?></td>
                                    <td class="text-end"><?= e((string)($item['cantidad'] ?? 0)) ?></td>
                                    <td class="text-end"><?= e(number_format((float)($item['area_total'] ?? 0), 2, ',', '.')) ?></td>
                                    <td class="text-end"><?= e(formato_moneda($item['ingreso_total'] ?? 0)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white">
                <h3 class="h6 mb-0">Costos (<?= count($costos) ?>)</h3>
            </div>
            <div class="card-body p-0">
                <?php if ($costos === []): ?>
                    <p class="text-secondary p-3 mb-0">Sin costos registrados.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                            <tr>
                                <th>Categoria</th>
                                <th>Nombre</th>
                                <th class="text-end">Valor</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($costos as $item): ?>
                                <tr>
                                    <td><?= e((string)($item['categoria'] ?? '')) ?></td>
                                    <td><?= e((string)($item['nombre'] ?? '')) ?></td>
                                    <td class="text-end"><?= e(formato_moneda($item['valor'] ?? 0)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <h3 class="h6 mb-0">Cronograma (<?= count($cronograma) ?>)</h3>
            </div>
            <div class="card-body p-0">
                <?php if ($cronograma === []): ?>
                    <p class="text-secondary p-3 mb-0">Sin cronograma registrado.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                            <tr>
                                <th>Periodo</th>
                                <th class="text-end">Ingreso</th>
                                <th class="text-end">Egreso</th>
                                <th class="text-end">Flujo neto</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($cronograma as $item): ?>
                                <tr>
                                    <td><?= e((string)($item['periodo'] ?? '')) ?></td>
                                    <td class="text-end"><?= e(formato_moneda($item['ingreso'] ?? 0)) ?></td>
                                    <td class="text-end"><?= e(formato_moneda($item['egreso'] ?? 0)) ?></td>
                                    <td class="text-end"><?= e(formato_moneda($item['flujo_neto'] ?? 0)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <h3 class="h6">Recalcular indicadores</h3>
                <form method="post" action="<?= e(ruta_url('proyectos-calcular')) ?>">
                    <?= input_csrf() ?>
                    <input type="hidden" name="proyecto_id" value="<?= e((string)$proyectoId) ?>">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="bi bi-calculator"></i> Recalcular VPN, TIR y Payback
                    </button>
                </form>
            </div>
        </section>

        <section class="card shadow-sm border-0">
            <div class="card-body">
                <h3 class="h6 mb-3">Crear valor residual</h3>
                <form method="post" action="<?= e(ruta_url('proyectos-residual')) ?>">
                    <?= input_csrf() ?>
                    <input type="hidden" name="proyecto_id" value="<?= e((string)$proyectoId) ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Tipo calculo</label>
                            <select class="form-select" name="tipo_calculo">
                                <option value="estatico">Estatico</option>
                                <option value="dinamico">Dinamico</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tipo utilidad</label>
                            <select class="form-select" name="tipo_utilidad">
                                <option value="sobre_ventas">Sobre ventas</option>
                                <option value="sobre_costos">Sobre costos</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Area lote</label>
                            <input class="form-control" type="number" step="0.01" name="area_lote" value="<?= e((string)($proyecto['area_lote'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Area vendible</label>
                            <input class="form-control" type="number" step="0.01" name="area_vendible" value="<?= e((string)($proyecto['area_vendible'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total ingresos</label>
                            <input class="form-control" type="number" step="0.01" name="total_ingresos" value="<?= e((string)($proyecto['ingresos_totales'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Costo directo</label>
                            <input class="form-control" type="number" step="0.01" name="costo_directo_total" value="<?= e((string)($proyecto['costo_directo_total'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Costo indirecto</label>
                            <input class="form-control" type="number" step="0.01" name="costo_indirecto_total" value="<?= e((string)($proyecto['costo_indirecto_total'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Costo financiero</label>
                            <input class="form-control" type="number" step="0.01" name="costo_financiero_total" value="<?= e((string)($proyecto['costo_financiero_total'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Otros costos</label>
                            <input class="form-control" type="number" step="0.01" name="otros_costos_total" value="<?= e((string)($proyecto['otros_costos_total'] ?? 0)) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">% utilidad promotor</label>
                            <input class="form-control" type="number" step="0.000001" name="porcentaje_utilidad" value="0.18">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tasa descuento</label>
                            <input class="form-control" type="number" step="0.000001" name="tasa_descuento" value="<?= e((string)($proyecto['tasa_descuento'] ?? 0.12)) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Valor comercial referencia</label>
                            <input class="form-control" type="number" step="0.01" name="valor_comercial_referencia" value="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observaciones</label>
                            <textarea class="form-control" name="observaciones" rows="2"></textarea>
                        </div>
                    </div>

                    <button class="btn btn-success w-100 mt-3" type="submit">
                        <i class="bi bi-graph-up-arrow"></i> Guardar residual
                    </button>
                </form>
            </div>
        </section>
    </div>
</div>
