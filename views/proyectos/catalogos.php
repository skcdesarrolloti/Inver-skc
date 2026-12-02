<?php
$catalogosProyecto = is_array($catalogosProyecto ?? null) ? $catalogosProyecto : [];
$catalogoCodigoActual = trim((string)($catalogoCodigoActual ?? 'tipo_proyecto'));
$opcionesCatalogo = is_array($opcionesCatalogo ?? null) ? $opcionesCatalogo : [];
$opcionCatalogoEdit = is_array($opcionCatalogoEdit ?? null) ? $opcionCatalogoEdit : null;
$modoEdicion = $opcionCatalogoEdit !== null;
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1">Listas maestras de fichas base</h2>
            <p class="text-secondary mb-0">CRUD de opciones para tipo de ficha base, estado, escenario, suelos, licencias, topografia, tipologias, costos y mas.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('proyectos-form')) ?>">
                <i class="bi bi-file-earmark-text"></i> Ir a formulario
            </a>
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos')) ?>">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>
</section>

<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item"><a class="nav-link" href="<?= e(ruta_url('proyectos-config')) ?>">Configuracion global</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?= e(ruta_url('proyectos-catalogos')) ?>">Listas maestras</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(ruta_url('operaciones-estructuradas-config')) ?>">Config. operaciones</a></li>
</ul>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="get" action="index.php" class="row g-3">
            <input type="hidden" name="ruta" value="proyectos-catalogos">
            <div class="col-md-6 col-lg-4">
                <label class="form-label">Catalogo</label>
                <select class="form-select" name="catalogo" onchange="this.form.submit()">
                    <?php foreach ($catalogosProyecto as $catalogo): ?>
                        <?php $codigo = (string)($catalogo['codigo'] ?? ''); ?>
                        <option value="<?= e($codigo) ?>" <?= $codigo === $catalogoCodigoActual ? 'selected' : '' ?>>
                            <?= e((string)($catalogo['nombre'] ?? $codigo)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</section>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h3 class="h6 mb-3"><?= $modoEdicion ? 'Editar opcion' : 'Nueva opcion' ?></h3>
        <form method="post" action="<?= e(ruta_url('proyectos-catalogos-guardar')) ?>" class="row g-3">
            <?= input_csrf() ?>
            <input type="hidden" name="catalogo_codigo" value="<?= e($catalogoCodigoActual) ?>">
            <?php if ($modoEdicion): ?>
                <input type="hidden" name="id" value="<?= e((string)((int)($opcionCatalogoEdit['id'] ?? 0))) ?>">
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label">Codigo</label>
                <input class="form-control font-monospace" name="codigo" value="<?= e((string)($opcionCatalogoEdit['codigo'] ?? '')) ?>" placeholder="ej: desarrollo_residencial">
            </div>
            <div class="col-md-4">
                <label class="form-label">Etiqueta</label>
                <input class="form-control" name="etiqueta" required value="<?= e((string)($opcionCatalogoEdit['etiqueta'] ?? '')) ?>" placeholder="Texto visible">
            </div>
            <div class="col-md-3">
                <label class="form-label">Orden</label>
                <input class="form-control" type="number" name="orden" value="<?= e((string)($opcionCatalogoEdit['orden'] ?? 100)) ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <?php $activo = (int)($opcionCatalogoEdit['activo'] ?? 1) === 1; ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="activo_opcion" name="activo" value="1" <?= $activo ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo_opcion">Activo</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label">Descripcion</label>
                <input class="form-control" name="descripcion" value="<?= e((string)($opcionCatalogoEdit['descripcion'] ?? '')) ?>" placeholder="Descripcion opcional">
            </div>
            <div class="col-12 d-flex justify-content-end gap-2">
                <?php if ($modoEdicion): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos-catalogos', ['catalogo' => $catalogoCodigoActual])) ?>">Cancelar</a>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-check2-circle"></i> <?= $modoEdicion ? 'Actualizar opcion' : 'Guardar opcion' ?>
                </button>
            </div>
        </form>
    </div>
</section>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <?php if ($opcionesCatalogo === []): ?>
            <div class="alert alert-warning mb-0">No hay opciones cargadas en este catalogo.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Codigo</th>
                        <th>Etiqueta</th>
                        <th>Descripcion</th>
                        <th>Orden</th>
                        <th>Activo</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($opcionesCatalogo as $fila): ?>
                        <?php $id = (int)($fila['id'] ?? 0); ?>
                        <tr>
                            <td><?= e((string)$id) ?></td>
                            <td><code><?= e((string)($fila['codigo'] ?? '')) ?></code></td>
                            <td><?= e((string)($fila['etiqueta'] ?? '')) ?></td>
                            <td><?= e((string)($fila['descripcion'] ?? '')) ?></td>
                            <td><?= e((string)($fila['orden'] ?? '')) ?></td>
                            <td><?= (int)($fila['activo'] ?? 0) === 1 ? 'Si' : 'No' ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('proyectos-catalogos', ['catalogo' => $catalogoCodigoActual, 'edit' => $id])) ?>">
                                        Editar
                                    </a>
                                    <form method="post" action="<?= e(ruta_url('proyectos-catalogos-eliminar')) ?>" onsubmit="return confirm('Eliminar esta opcion?');">
                                        <?= input_csrf() ?>
                                        <input type="hidden" name="catalogo_codigo" value="<?= e($catalogoCodigoActual) ?>">
                                        <input type="hidden" name="id" value="<?= e((string)$id) ?>">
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
