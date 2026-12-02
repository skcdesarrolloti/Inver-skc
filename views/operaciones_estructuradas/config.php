<?php
$catalogosOperacionLista = is_array($catalogosOperacionLista ?? null) ? $catalogosOperacionLista : [];
$catalogoCodigoActual = trim((string)($catalogoCodigoActual ?? 'tipo_operacion'));
$opcionesCatalogo = is_array($opcionesCatalogo ?? null) ? $opcionesCatalogo : [];
$opcionCatalogoEdit = is_array($opcionCatalogoEdit ?? null) ? $opcionCatalogoEdit : null;
$estadosOperacion = is_array($estadosOperacion ?? null) ? $estadosOperacion : [];
$modoEdicion = $opcionCatalogoEdit !== null;
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1">4.3 Configuracion</h2>
            <p class="text-secondary mb-0">Administra listas basicas de tipos de operacion y tipos de operador.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-form')) ?>"><i class="bi bi-plus-circle"></i> Nueva operacion</a>
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas')) ?>"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>
</section>

<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item"><a class="nav-link" href="<?= e(ruta_url('proyectos-config')) ?>">Configuracion global</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(ruta_url('proyectos-catalogos')) ?>">Listas maestras</a></li>
    <li class="nav-item"><a class="nav-link active" href="<?= e(ruta_url('operaciones-estructuradas-config')) ?>">Config. operaciones</a></li>
</ul>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="get" action="index.php" class="row g-3">
            <input type="hidden" name="ruta" value="operaciones-estructuradas-config">
            <div class="col-md-6 col-lg-4">
                <label class="form-label">Catalogo</label>
                <select class="form-select" name="catalogo" onchange="this.form.submit()">
                    <?php foreach ($catalogosOperacionLista as $catalogo): ?>
                        <?php $codigo = (string)($catalogo['codigo'] ?? ''); ?>
                        <option value="<?= e($codigo) ?>" <?= $codigo === $catalogoCodigoActual ? 'selected' : '' ?>><?= e((string)($catalogo['nombre'] ?? $codigo)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</section>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h3 class="h6 mb-3"><?= $modoEdicion ? 'Editar opcion' : 'Nueva opcion' ?></h3>
        <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-config-guardar')) ?>" class="row g-3">
            <?= input_csrf() ?>
            <input type="hidden" name="catalogo_codigo" value="<?= e($catalogoCodigoActual) ?>">
            <?php if ($modoEdicion): ?>
                <input type="hidden" name="id" value="<?= e((string)((int)($opcionCatalogoEdit['id'] ?? 0))) ?>">
            <?php endif; ?>

            <div class="col-md-3">
                <label class="form-label">Codigo</label>
                <input class="form-control font-monospace" name="codigo" value="<?= e((string)($opcionCatalogoEdit['codigo'] ?? '')) ?>" placeholder="ej: clinica">
            </div>
            <div class="col-md-4">
                <label class="form-label">Etiqueta <span class="text-danger">*</span></label>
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
                <input class="form-control" name="descripcion" value="<?= e((string)($opcionCatalogoEdit['descripcion'] ?? '')) ?>">
            </div>
            <div class="col-12 d-flex justify-content-end gap-2">
                <?php if ($modoEdicion): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas-config', ['catalogo' => $catalogoCodigoActual])) ?>">Cancelar</a>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> <?= $modoEdicion ? 'Actualizar opcion' : 'Guardar opcion' ?></button>
            </div>
        </form>
    </div>
</section>

<section class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h3 class="h6 mb-3">Opciones del catalogo</h3>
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
                                    <td><?= e((string)($fila['orden'] ?? '')) ?></td>
                                    <td><?= (int)($fila['activo'] ?? 0) === 1 ? 'Si' : 'No' ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-2">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-config', ['catalogo' => $catalogoCodigoActual, 'edit' => $id])) ?>">Editar</a>
                                            <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-config-eliminar')) ?>" onsubmit="return confirm('Se archivara esta opcion del catalogo. Deseas continuar?');">
                                                <?= input_csrf() ?>
                                                <input type="hidden" name="catalogo_codigo" value="<?= e($catalogoCodigoActual) ?>">
                                                <input type="hidden" name="id" value="<?= e((string)$id) ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Archivar</button>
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
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body">
                <h3 class="h6 mb-3">Estados disponibles</h3>
                <p class="text-secondary">Los estados base de la operacion se mantienen controlados para conservar trazabilidad del ciclo contractual.</p>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($estadosOperacion as $codigo => $nombre): ?>
                        <span class="badge bg-light text-dark border"><code><?= e((string)$codigo) ?></code> <?= e((string)$nombre) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
