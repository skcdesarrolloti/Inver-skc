<?php
declare(strict_types=1);

$b = is_array($borradorAvaluoPosesionV1 ?? null) ? $borradorAvaluoPosesionV1 : [];
$cfg = is_array($configAvaluoPosesionV1 ?? null) ? $configAvaluoPosesionV1 : [];
$resultados = is_array($resultadosAvaluoUrbano ?? null) ? $resultadosAvaluoUrbano : [];
$origen = is_array($origenSeleccionadoAvaluoUrbano ?? null) ? $origenSeleccionadoAvaluoUrbano : null;
$filtro = (string)($busquedaAvaluoUrbano ?? '');
$selected = (string)($expedienteSeleccionadoAvaluoUrbano ?? '');
$v = static fn(string $k, string $d = ''): string => trim((string)($b[$k] ?? $d));
?>

<section class="container-fluid py-3">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h1 class="h4 mb-1">Avaluo de Posesion</h1>
            <p class="text-secondary mb-0">
                Version en construccion: conexion con Avaluos Urbanos + hoja de academia descriptiva para criterio del analista.
            </p>
            <div class="alert alert-warning py-2 px-3 mt-2 mb-0">
                <strong>Marca de version activa:</strong>
                archivo <code><?= e(basename(__FILE__)) ?></code>
            </div>
            <?php
            $mapCount = count((array)($cfg['map_excel_to_system'] ?? []));
            $catCount = count((array)($cfg['catalogos'] ?? []));
            $facCount = count((array)($cfg['factores'] ?? []));
            $subCount = count((array)($cfg['subfactores'] ?? []));
            ?>
            <div class="small text-secondary mt-2">
                Config cargada: mapa <?= e((string)$mapCount) ?>, catálogos <?= e((string)$catCount) ?>, factores <?= e((string)$facCount) ?>, subfactores <?= e((string)$subCount) ?>.
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white">
            <h2 class="h6 mb-0">1. Conectar valor comercial desde Avaluos Urbanos</h2>
        </div>
        <div class="card-body">
            <form method="get" class="row g-2 align-items-end">
                <input type="hidden" name="ruta" value="valuatoria-avaluo-posesion">
                <div class="col-md-8">
                    <label class="form-label">Buscar por NIT, nombre o consecutivo</label>
                    <input type="text" class="form-control" name="buscar" value="<?= e($filtro) ?>" placeholder="Ej: 900123456 o SKC o 00045-2026">
                </div>
                <div class="col-md-4 d-grid">
                    <button type="submit" class="btn btn-outline-primary">Buscar en Urbanos</button>
                </div>
            </form>

            <div class="table-responsive mt-3">
                <table class="table table-sm align-middle">
                    <thead>
                    <tr>
                        <th>Seleccionar</th>
                        <th>Expediente</th>
                        <th>Empresa</th>
                        <th>NIT</th>
                        <th>Consecutivo</th>
                        <th>Valor comercial</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($resultados === []): ?>
                        <tr><td colspan="6" class="text-secondary">Sin resultados. Usa el buscador para traer un avalúo urbano.</td></tr>
                    <?php else: ?>
                        <?php foreach ($resultados as $row): ?>
                            <?php
                            $clave = trim((string)($row['clave'] ?? ''));
                            $query = ['ruta' => 'valuatoria-avaluo-posesion', 'buscar' => $filtro, 'expediente' => $clave];
                            ?>
                            <tr>
                                <td><a class="btn btn-sm btn-outline-success" href="<?= e(ruta_url('valuatoria-avaluo-posesion', $query)) ?>">Usar</a></td>
                                <td><?= e($clave) ?></td>
                                <td><?= e((string)($row['empresa'] ?? '')) ?></td>
                                <td><?= e((string)($row['nit'] ?? '')) ?></td>
                                <td><?= e((string)($row['consecutivo'] ?? '')) ?></td>
                                <td><?= e((string)($row['valor_comercial'] ?? '0')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h2 class="h6 mb-0">2. Datos base y academia descriptiva</h2>
        </div>
        <div class="card-body">
            <form method="post" action="<?= e(ruta_url('valuatoria-avaluo-posesion-guardar-borrador')) ?>" class="row g-3">
                <?= input_csrf() ?>
                <input type="hidden" name="buscar" value="<?= e($filtro) ?>">

                <div class="col-md-4">
                    <label class="form-label">Origen del valor comercial</label>
                    <select class="form-select" name="origen_tipo">
                        <option value="urbano" <?= $v('origen_tipo', 'urbano') === 'urbano' ? 'selected' : '' ?>>Avaluos Urbanos</option>
                        <option value="manual" <?= $v('origen_tipo') === 'manual' ? 'selected' : '' ?>>Manual (sin urbano)</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Expediente urbano clave</label>
                    <input class="form-control" name="origen_avaluo_urbano_clave" value="<?= e($selected !== '' ? $selected : $v('origen_avaluo_urbano_clave')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Codigo urbano</label>
                    <input class="form-control" name="origen_avaluo_urbano_codigo" value="<?= e($v('origen_avaluo_urbano_codigo', (string)($origen['codigo'] ?? ''))) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Empresa</label>
                    <input class="form-control" name="empresa_nombre" value="<?= e($v('empresa_nombre', (string)($origen['empresa'] ?? ''))) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">NIT</label>
                    <input class="form-control" name="empresa_nit" value="<?= e($v('empresa_nit', (string)($origen['nit'] ?? ''))) ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Valor comercial de referencia</label>
                    <input type="number" min="0" step="0.01" class="form-control" name="valor_comercial_referencia" value="<?= e($v('valor_comercial_referencia', (string)($origen['valor_comercial'] ?? '0'))) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha del valor comercial</label>
                    <input type="date" class="form-control" name="fecha_valor_comercial" value="<?= e($v('fecha_valor_comercial', (string)($origen['fecha_valor_comercial'] ?? ''))) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fuente</label>
                    <input class="form-control" name="fuente_valor_comercial" value="<?= e($v('fuente_valor_comercial')) ?>" placeholder="Ej: Avaluos Urbanos (EXP-2026-001)">
                </div>

                <div class="col-12"><hr></div>

                <div class="col-md-6">
                    <label class="form-label">Academia: concepto de posesion</label>
                    <textarea class="form-control" rows="3" name="academia_concepto_posesion"><?= e($v('academia_concepto_posesion')) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Academia: concepto de dominio</label>
                    <textarea class="form-control" rows="3" name="academia_concepto_dominio"><?= e($v('academia_concepto_dominio')) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Academia: criterio para calificar</label>
                    <textarea class="form-control" rows="3" name="academia_criterio_calificacion"><?= e($v('academia_criterio_calificacion')) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Academia: evidencia minima</label>
                    <textarea class="form-control" rows="3" name="academia_evidencia_minima"><?= e($v('academia_evidencia_minima')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Observaciones del analista</label>
                    <textarea class="form-control" rows="4" name="analista_observaciones"><?= e($v('analista_observaciones')) ?></textarea>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar borrador</button>
                    <a class="btn btn-outline-secondary" href="<?= e(ruta_url('valuatoria-avaluo-posesion')) ?>">Limpiar filtro</a>
                </div>
            </form>
        </div>
    </div>
</section>
