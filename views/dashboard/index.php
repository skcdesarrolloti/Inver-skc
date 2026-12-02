<?php
$labelsJson = htmlspecialchars(json_encode($labelsGrafica ?? []), ENT_QUOTES, 'UTF-8');
$valoresJson = htmlspecialchars(json_encode($valoresGrafica ?? []), ENT_QUOTES, 'UTF-8');
$avance = (int)($estadoGrupo['avance'] ?? 0);
$hitos = $estadoGrupo['hitos'] ?? [];
?>
<section class="mb-4">
    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-primary-subtle text-primary"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <p>Utilidad antes de impuestos</p>
                    <h3><?= e(formato_moneda($utilidadAntesImpuestos)) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-success-subtle text-success"><i class="bi bi-graph-up"></i></div>
                <div>
                    <p>Utilidad neta</p>
                    <h3><?= e(formato_moneda($utilidadNeta)) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-info-subtle text-info"><i class="bi bi-wallet2"></i></div>
                <div>
                    <p>Dividendos proyectados</p>
                    <h3><?= e(formato_moneda($dividendosProyectados)) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-repeat"></i></div>
                <div>
                    <p>Reinversion proyectada</p>
                    <h3><?= e(formato_moneda($reinversionProyectada)) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-indigo-subtle text-indigo"><i class="bi bi-building"></i></div>
                <div>
                    <p>Capital en subordinada</p>
                    <h3><?= e(formato_moneda($capitalSubordinada)) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-secondary-subtle text-secondary"><i class="bi bi-house-check"></i></div>
                <div>
                    <p>Cantidad de inmuebles</p>
                    <h3><?= e((string)$totalInmuebles) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-danger-subtle text-danger"><i class="bi bi-buildings"></i></div>
                <div>
                    <p>Valor patrimonial estimado</p>
                    <h3><?= e(formato_moneda($valorPatrimonialInmuebles)) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-icon bg-dark-subtle text-dark"><i class="bi bi-diagram-3"></i></div>
                <div>
                    <p>Estado del grupo</p>
                    <h3><?= e($estadoGrupo['nivel'] ?? 'Inicial') ?></h3>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="row g-4">
    <div class="col-12 col-xl-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h4 class="h6 mb-1">Evolucion patrimonial proyectada</h4>
                <p class="small text-secondary mb-0">Visualizacion de patrimonio estimado para 10 anos</p>
            </div>
            <div class="card-body px-4 pb-4">
                <canvas
                    id="graficaDashboardPatrimonio"
                    data-labels='<?= $labelsJson ?>'
                    data-values='<?= $valoresJson ?>'
                    height="130"
                ></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h4 class="h6 mb-1">Madurez del proyecto corporativo</h4>
                <p class="small text-secondary mb-0">Ruta hacia una futura holding familiar</p>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="progress mb-3" style="height: 12px;">
                    <div class="progress-bar" role="progressbar" style="width: <?= e((string)$avance) ?>%;" aria-valuenow="<?= e((string)$avance) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <p class="mb-3"><strong><?= e((string)$avance) ?>%</strong> de avance estrategico</p>

                <ul class="list-group list-group-flush">
                    <?php if (!empty($hitos)): ?>
                        <?php foreach ($hitos as $hito): ?>
                            <li class="list-group-item px-0 py-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span><?= e($hito) ?></span>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li class="list-group-item px-0 py-2 text-secondary">Aun no hay hitos registrados.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="row g-4 mt-1">
    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h4 class="h6">Patrimonio proyectado</h4>
                <p class="small text-secondary">Escenarios clave para toma de decisiones</p>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>1 ano</span>
                    <strong><?= e(formato_moneda($patrimonio[1] ?? 0)) ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>5 anos</span>
                    <strong><?= e(formato_moneda($patrimonio[5] ?? 0)) ?></strong>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span>10 anos</span>
                    <strong><?= e(formato_moneda($patrimonio[10] ?? 0)) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h4 class="h6">Empresa de inversiones</h4>
                <?php if ($subordinada): ?>
                    <p class="small text-secondary mb-2"><?= e($subordinada['nombre']) ?></p>
                    <p class="mb-2">Estado: <strong><?= e(ucfirst((string)($subordinada['estado'] ?? 'en proceso'))) ?></strong></p>
                    <p class="mb-2">Capital pagado: <strong><?= e(formato_moneda($subordinada['capital_pagado'])) ?></strong></p>
                    <p class="mb-2">Accionista unico: <strong><?= e($subordinada['accionista_unico']) ?></strong></p>
                    <span class="badge text-bg-success">Estructura registrada</span>
                <?php else: ?>
                    <p class="text-secondary">Aun no registras la empresa subordinada.</p>
                    <a href="<?= e(ruta_url('empresa-inversiones')) ?>" class="btn btn-outline-primary btn-sm">Crear estructura</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h4 class="h6">Estado de modulos MVP</h4>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span>Simulador financiero</span>
                        <span class="badge <?= $simulacionDisponible ? 'text-bg-success' : 'text-bg-warning' ?>">
                            <?= $simulacionDisponible ? 'Con datos' : 'Pendiente' ?>
                        </span>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span>Proyeccion patrimonial</span>
                        <span class="badge <?= $proyeccionDisponible ? 'text-bg-success' : 'text-bg-warning' ?>">
                            <?= $proyeccionDisponible ? 'Con datos' : 'Pendiente' ?>
                        </span>
                    </li>
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span>Informe GRI</span>
                        <span class="badge text-bg-info">Disponible</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</section>
