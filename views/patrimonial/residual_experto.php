<?php
$proyectos = is_array($proyectosResidual ?? null) ? $proyectosResidual : [];
$residuales = is_array($residualesPatrimonial ?? null) ? $residualesPatrimonial : [];
$detalleProyecto = is_array($proyectoResidualDetalle ?? null) ? $proyectoResidualDetalle : null;
$detalleResidual = is_array($residualPatrimonialDetalle ?? null) ? $residualPatrimonialDetalle : null;
$proyectoId = max(0, (int)numero_seguro($proyectoResidualSeleccionadoId ?? ($_GET['proyecto_id'] ?? 0)));
$residualId = max(0, (int)numero_seguro($residualPatrimonialSeleccionadoId ?? ($_GET['residual_id'] ?? 0)));

$tipologiasProyecto = is_array($detalleProyecto['tipologias'] ?? null) ? $detalleProyecto['tipologias'] : [];
$costosProyecto = is_array($detalleProyecto['costos'] ?? null) ? $detalleProyecto['costos'] : [];
$cronogramaProyecto = is_array($detalleProyecto['cronograma'] ?? null) ? $detalleProyecto['cronograma'] : [];
$escenariosResidual = is_array($detalleResidual['escenarios'] ?? null) ? $detalleResidual['escenarios'] : [];
$sensibilidadResidual = is_array($detalleResidual['sensibilidad'] ?? null) ? $detalleResidual['sensibilidad'] : [];
$flujosResidual = is_array($detalleResidual['flujos'] ?? null) ? $detalleResidual['flujos'] : [];
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h2 class="h5 mb-1">Gestion Patrimonial - Valoracion avanzada - Metodo Residual</h2>
            <p class="text-secondary mb-0">
                Componente experto para compra, negociacion, soporte pericial y estructuracion de proyectos.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'operacion'])) ?>">
                <i class="bi bi-arrow-left"></i> Volver a Patrimonial
            </a>
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('proyectos')) ?>">
                <i class="bi bi-kanban"></i> Ver Proyectos
            </a>
        </div>
    </div>
</section>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h3 class="h6 mb-3">R1-R8 | Configuracion y calculo experto</h3>
        <form method="post" action="<?= e(ruta_url('patrimonial-residual-crear')) ?>" class="row g-3">
            <?= input_csrf() ?>

            <div class="col-lg-4">
                <label class="form-label">Proyecto origen (integrado desde Proyectos)</label>
                <select class="form-select" name="proyecto_id" required>
                    <option value="">Selecciona un proyecto...</option>
                    <?php foreach ($proyectos as $p): ?>
                        <?php $id = (int)($p['id'] ?? 0); ?>
                        <option value="<?= e((string)$id) ?>" <?= $id === $proyectoId ? 'selected' : '' ?>>
                            #<?= e((string)$id) ?> - <?= e((string)($p['nombre'] ?? 'Proyecto')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2">
                <label class="form-label">Tipo calculo</label>
                <select class="form-select" name="tipo_calculo">
                    <option value="estatico">Estatico</option>
                    <option value="dinamico">Dinamico</option>
                </select>
            </div>

            <div class="col-lg-3">
                <label class="form-label">Objetivo del estudio</label>
                <select class="form-select" name="objetivo_estudio">
                    <option value="viabilidad">Viabilidad</option>
                    <option value="compra">Compra</option>
                    <option value="negociacion">Negociacion</option>
                    <option value="dictamen_privado">Dictamen privado</option>
                    <option value="soporte_inversion">Soporte inversion</option>
                </select>
            </div>

            <div class="col-lg-3">
                <label class="form-label">Escenario base</label>
                <select class="form-select" name="escenario_base">
                    <option value="conservador">Conservador</option>
                    <option value="esperado" selected>Esperado</option>
                    <option value="optimista">Optimista</option>
                </select>
            </div>

            <div class="col-lg-2">
                <label class="form-label">Tasa descuento</label>
                <input class="form-control" type="number" step="0.000001" name="tasa_descuento" value="<?= e((string)($detalleProyecto['tasa_descuento'] ?? 0.12)) ?>">
            </div>

            <div class="col-lg-2">
                <label class="form-label">Tipo utilidad</label>
                <select class="form-select" name="tipo_utilidad">
                    <option value="sobre_ventas">Sobre ventas</option>
                    <option value="sobre_costos">Sobre costos</option>
                </select>
            </div>

            <div class="col-lg-2">
                <label class="form-label">% utilidad promotor</label>
                <input class="form-control" type="number" step="0.000001" name="porcentaje_utilidad_promotor" value="0.18">
            </div>

            <div class="col-lg-2">
                <label class="form-label">Area lote</label>
                <input class="form-control" type="number" step="0.01" name="area_lote" value="<?= e((string)($detalleProyecto['area_lote'] ?? 0)) ?>">
            </div>

            <div class="col-lg-2">
                <label class="form-label">Area vendible</label>
                <input class="form-control" type="number" step="0.01" name="area_vendible" value="<?= e((string)($detalleProyecto['area_vendible'] ?? 0)) ?>">
            </div>

            <div class="col-lg-2">
                <label class="form-label">Valor comercial referencia</label>
                <input class="form-control" type="number" step="0.01" name="valor_comercial_referencia" value="<?= e((string)($detalleProyecto['valor_terreno'] ?? 0)) ?>">
            </div>

            <div class="col-lg-2">
                <label class="form-label">Moneda</label>
                <input class="form-control" type="text" maxlength="10" name="moneda" value="COP">
            </div>

            <div class="col-lg-4">
                <label class="form-label">Analista responsable</label>
                <input class="form-control" type="text" name="analista_responsable" value="<?= e((string)(usuario_actual()['nombre'] ?? '')) ?>">
            </div>

            <div class="col-lg-3">
                <label class="form-label">Fecha analisis</label>
                <input class="form-control" type="date" name="fecha_analisis" value="<?= e(date('Y-m-d')) ?>">
            </div>

            <div class="col-12">
                <label class="form-label">Observaciones periciales</label>
                <textarea class="form-control" name="observaciones_periciales" rows="2"></textarea>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-calculator"></i> Calcular Metodo Residual experto
                </button>
            </div>
        </form>
    </div>
</section>

<?php if ($detalleProyecto !== null): ?>
    <section class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h3 class="h6 mb-3">Precarga desde Proyectos (R2-R4-R7)</h3>
            <div class="row g-3">
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Proyecto</small><div class="fw-semibold"><?= e((string)($detalleProyecto['nombre'] ?? '')) ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Ingresos</small><div class="fw-semibold"><?= e(formato_moneda($detalleProyecto['ingresos_totales'] ?? 0)) ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Costo total</small><div class="fw-semibold"><?= e(formato_moneda($detalleProyecto['costo_total_proyecto'] ?? 0)) ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Area lote</small><div class="fw-semibold"><?= e(number_format((float)($detalleProyecto['area_lote'] ?? 0), 2, ',', '.')) ?> m2</div></div></div>
                <div class="col-md-4"><div class="border rounded p-3"><small class="text-secondary">Tipologias importadas</small><div class="fw-semibold"><?= e((string)count($tipologiasProyecto)) ?></div></div></div>
                <div class="col-md-4"><div class="border rounded p-3"><small class="text-secondary">Rubros de costo importados</small><div class="fw-semibold"><?= e((string)count($costosProyecto)) ?></div></div></div>
                <div class="col-md-4"><div class="border rounded p-3"><small class="text-secondary">Flujos cronograma importados</small><div class="fw-semibold"><?= e((string)count($cronogramaProyecto)) ?></div></div></div>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h3 class="h6 mb-3">Historial de valoraciones residuales</h3>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Proyecto</th>
                    <th>Tipo</th>
                    <th>Residual</th>
                    <th>Residual/m2</th>
                    <th>Dif. mercado</th>
                    <th>Indicador</th>
                    <th class="text-end">Accion</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($residuales === []): ?>
                    <tr><td colspan="8" class="text-center text-secondary py-4">Aun no hay valoraciones residuales expertas registradas.</td></tr>
                <?php else: ?>
                    <?php foreach ($residuales as $r): ?>
                        <?php $id = (int)($r['id'] ?? 0); ?>
                        <tr>
                            <td>#<?= e((string)$id) ?></td>
                            <td><?= e((string)($r['proyecto_nombre'] ?? ('Proyecto #' . (int)($r['proyecto_id'] ?? 0)))) ?></td>
                            <td><?= e((string)($r['tipo_calculo'] ?? '')) ?></td>
                            <td><?= e(formato_moneda($r['valor_residual_total'] ?? 0)) ?></td>
                            <td><?= e(formato_moneda($r['valor_residual_m2'] ?? 0)) ?></td>
                            <td><?= e(formato_moneda($r['diferencia_residual_vs_mercado'] ?? 0)) ?></td>
                            <td><span class="badge text-bg-light"><?= e((string)($r['indicador_viabilidad'] ?? '')) ?></span></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('patrimonial-residual-experto', ['residual_id' => $id, 'proyecto_id' => (int)($r['proyecto_id'] ?? 0)])) ?>">
                                    Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php if ($detalleResidual !== null): ?>
    <section class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h3 class="h6 mb-3">Resultado residual #<?= e((string)$residualId) ?> (R8-R9-R10)</h3>
            <div class="row g-3 mb-3">
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Residual total</small><div class="fw-semibold"><?= e(formato_moneda($detalleResidual['valor_residual_total'] ?? 0)) ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Residual por m2</small><div class="fw-semibold"><?= e(formato_moneda($detalleResidual['valor_residual_m2'] ?? 0)) ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Diferencia vs mercado</small><div class="fw-semibold"><?= e(formato_moneda($detalleResidual['diferencia_residual_vs_mercado'] ?? 0)) ?></div></div></div>
                <div class="col-md-3"><div class="border rounded p-3"><small class="text-secondary">Indicador</small><div class="fw-semibold"><?= e((string)($detalleResidual['indicador_viabilidad'] ?? '-')) ?></div></div></div>
            </div>

            <div class="alert alert-light border small">
                <strong>Variable critica:</strong> <?= e((string)($detalleResidual['variable_critica'] ?? 'sin_datos')) ?> |
                <strong>Elasticidad:</strong> <?= e(number_format((float)($detalleResidual['elasticidad_residual'] ?? 0), 4, ',', '.')) ?>
            </div>
            <div class="alert alert-info border small mb-0">
                <strong>Conclusion tecnica:</strong> <?= e((string)($detalleResidual['conclusion_tecnica'] ?? 'Sin conclusion registrada.')) ?>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-lg-6">
            <section class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h3 class="h6 mb-3">Escenarios (R6)</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Escenario</th><th class="text-end">Residual</th><th>Indicador</th></tr></thead>
                            <tbody>
                            <?php if ($escenariosResidual === []): ?>
                                <tr><td colspan="3" class="text-center text-secondary">Sin escenarios registrados.</td></tr>
                            <?php else: ?>
                                <?php foreach ($escenariosResidual as $e): ?>
                                    <tr>
                                        <td><?= e((string)($e['nombre_escenario'] ?? '')) ?></td>
                                        <td class="text-end"><?= e(formato_moneda($e['valor_residual_resultado'] ?? 0)) ?></td>
                                        <td><?= e((string)($e['indicador_viabilidad'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-6">
            <section class="card shadow-sm border-0 mb-4">
                <div class="card-body">
                    <h3 class="h6 mb-3">Sensibilidad (R9)</h3>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Variable</th><th class="text-end">Bajo</th><th class="text-end">Alto</th><th class="text-end">Impacto</th></tr></thead>
                            <tbody>
                            <?php if ($sensibilidadResidual === []): ?>
                                <tr><td colspan="4" class="text-center text-secondary">Sin sensibilidad registrada.</td></tr>
                            <?php else: ?>
                                <?php foreach ($sensibilidadResidual as $s): ?>
                                    <tr>
                                        <td><?= e((string)($s['variable'] ?? '')) ?></td>
                                        <td class="text-end"><?= e(formato_moneda($s['valor_bajo'] ?? 0)) ?></td>
                                        <td class="text-end"><?= e(formato_moneda($s['valor_alto'] ?? 0)) ?></td>
                                        <td class="text-end"><?= e(formato_moneda($s['impacto_residual'] ?? 0)) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <section class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <h3 class="h6 mb-3">Flujos dinamicos guardados (R7)</h3>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Periodo</th><th class="text-end">Ingreso</th><th class="text-end">Egreso</th><th class="text-end">Flujo neto</th><th class="text-end">Flujo descuento</th></tr></thead>
                    <tbody>
                    <?php if ($flujosResidual === []): ?>
                        <tr><td colspan="5" class="text-center text-secondary">Sin flujos registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($flujosResidual as $f): ?>
                            <tr>
                                <td><?= e((string)($f['periodo'] ?? '')) ?></td>
                                <td class="text-end"><?= e(formato_moneda($f['ingreso'] ?? 0)) ?></td>
                                <td class="text-end"><?= e(formato_moneda($f['egreso'] ?? 0)) ?></td>
                                <td class="text-end"><?= e(formato_moneda($f['flujo_neto'] ?? 0)) ?></td>
                                <td class="text-end"><?= e(formato_moneda($f['flujo_descuento'] ?? 0)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php endif; ?>
