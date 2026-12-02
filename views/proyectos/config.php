<?php
$configProyectos = is_array($configProyectos ?? null) ? $configProyectos : [];
$configProyectoEdit = is_array($configProyectoEdit ?? null) ? $configProyectoEdit : null;
$enEdicion = $configProyectoEdit !== null;
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1">Configuracion global del modulo Proyectos</h2>
            <p class="text-secondary mb-0">Variables almacenadas en la tabla <code>config_proyectos</code>.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos-catalogos')) ?>">
                <i class="bi bi-list-check"></i> Listas maestras
            </a>
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos')) ?>">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
    </div>
</section>

<ul class="nav nav-pills gap-2 mb-4">
    <li class="nav-item"><a class="nav-link active" href="<?= e(ruta_url('proyectos-config')) ?>">Configuracion global</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(ruta_url('proyectos-catalogos')) ?>">Listas maestras</a></li>
    <li class="nav-item"><a class="nav-link" href="<?= e(ruta_url('operaciones-estructuradas-config')) ?>">Config. operaciones</a></li>
</ul>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <h3 class="h6 mb-3"><?= $enEdicion ? 'Editar variable de configuracion' : 'Crear nueva variable de configuracion' ?></h3>

        <form method="post" action="<?= e(ruta_url('proyectos-config-guardar')) ?>" class="row g-3">
            <?= input_csrf() ?>
            <input type="hidden" name="modo" value="<?= $enEdicion ? 'update' : 'create' ?>">

            <div class="col-lg-3">
                <label class="form-label">Clave</label>
                <input class="form-control font-monospace" name="clave" required
                       value="<?= e((string)($configProyectoEdit['clave'] ?? '')) ?>"
                    <?= $enEdicion ? 'readonly' : '' ?>
                       placeholder="ej: tasa_descuento_default">
            </div>

            <div class="col-lg-3">
                <label class="form-label">Valor</label>
                <input class="form-control" name="valor" required
                       value="<?= e((string)($configProyectoEdit['valor'] ?? '')) ?>"
                       placeholder="ej: 0.12">
            </div>

            <div class="col-lg-2">
                <label class="form-label">Tipo</label>
                <?php $tipoActual = strtolower(trim((string)($configProyectoEdit['tipo'] ?? 'string'))); ?>
                <select class="form-select" name="tipo">
                    <?php foreach (['string', 'decimal', 'int', 'bool', 'json'] as $tipo): ?>
                        <option value="<?= e($tipo) ?>" <?= $tipo === $tipoActual ? 'selected' : '' ?>><?= e($tipo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-4">
                <label class="form-label">Descripcion</label>
                <input class="form-control" name="descripcion"
                       value="<?= e((string)($configProyectoEdit['descripcion'] ?? '')) ?>"
                       placeholder="Descripcion de la variable">
            </div>

            <div class="col-12 d-flex gap-2 justify-content-end">
                <?php if ($enEdicion): ?>
                    <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos-config')) ?>">Cancelar edicion</a>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-check2-circle"></i> Actualizar variable
                    </button>
                <?php else: ?>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-plus-circle"></i> Crear variable
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <?php if ($configProyectos === []): ?>
            <div class="alert alert-warning mb-0">
                No hay registros en <code>config_proyectos</code>. Puedes crear uno con el formulario superior.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Clave</th>
                        <th>Valor</th>
                        <th>Tipo</th>
                        <th>Descripcion</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($configProyectos as $fila): ?>
                        <?php $clave = (string)($fila['clave'] ?? ''); ?>
                        <tr>
                            <td><code><?= e($clave) ?></code></td>
                            <td><?= e((string)($fila['valor'] ?? '')) ?></td>
                            <td><?= e((string)($fila['tipo'] ?? '')) ?></td>
                            <td><?= e((string)($fila['descripcion'] ?? '')) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('proyectos-config', ['edit' => $clave])) ?>">
                                        Editar
                                    </a>
                                    <form method="post" action="<?= e(ruta_url('proyectos-config-eliminar')) ?>" onsubmit="return confirm('Eliminar la variable <?= e($clave) ?>?');">
                                        <?= input_csrf() ?>
                                        <input type="hidden" name="clave" value="<?= e($clave) ?>">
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

