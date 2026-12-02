<section class="row g-3">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h4 class="mb-1">Gestion de usuarios</h4>
                <p class="text-secondary small mb-0">Solo accesible para administradores. Aqui puedes crear, editar y desactivar analistas.</p>
            </div>
            <span class="badge text-bg-light border text-dark"><i class="bi bi-shield-lock"></i> Acceso restringido a administradores</span>
        </div>
    </div>

    <?php $flashExito = obtener_flash('exito'); ?>
    <?php $flashError = obtener_flash('error'); ?>
    <?php if ($flashExito): ?>
        <div class="col-12">
            <div class="alert alert-success border-success"><i class="bi bi-check-circle-fill"></i> <?= e($flashExito) ?></div>
        </div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="col-12">
            <div class="alert alert-danger border-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($flashError) ?></div>
        </div>
    <?php endif; ?>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="mb-3"><i class="bi bi-person-plus"></i> Crear nuevo analista</h6>
                <form method="POST" action="<?= e(ruta_url('crear-usuario')) ?>" class="needs-validation" novalidate>
                    <?= input_csrf() ?>
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label form-label-sm">Nombre completo</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label form-label-sm">Correo electronico</label>
                            <input type="email" name="email" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label form-label-sm">Rol</label>
                            <select name="rol" class="form-select form-select-sm">
                                <option value="analista" selected>Analista</option>
                                <option value="administrador">Administrador</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label form-label-sm">Documento</label>
                            <input type="text" name="documento" class="form-control form-control-sm" placeholder="Opcional">
                        </div>
                        <div class="col-12">
                            <label class="form-label form-label-sm">Telefono</label>
                            <input type="text" name="telefono" class="form-control form-control-sm" placeholder="Opcional">
                        </div>
                        <div class="col-12">
                            <label class="form-label form-label-sm">Contrasena (min. 6 caracteres)</label>
                            <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 mt-3"><i class="bi bi-plus-circle"></i> Crear usuario</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="mb-3"><i class="bi bi-people"></i> Usuarios registrados</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Ultimo acceso</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($usuarios)): ?>
                                <tr><td colspan="7" class="text-center text-secondary py-3">No hay usuarios registrados.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($usuarios as $u): ?>
                                <tr>
                                    <td><?= (int)$u['id'] ?></td>
                                    <td><?= e($u['nombre']) ?></td>
                                    <td><?= e($u['email']) ?></td>
                                    <td><span class="badge text-bg-light border text-dark"><?= e($u['rol']) ?></span></td>
                                    <td>
                                        <?php if ((int)$u['activo'] === 1): ?>
                                            <span class="badge text-bg-success">Activo</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-secondary">Inactivo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-secondary"><?= e($u['ultimo_acceso'] ?? '-') ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal<?= (int)$u['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <?php if ((int)$u['id'] !== (int)(usuario_actual()['id'] ?? 0)): ?>
                                            <form method="POST" action="<?= e(ruta_url('eliminar-usuario')) ?>" class="d-inline" onsubmit="return confirm('Eliminar al usuario <?= e($u['nombre']) ?>?');">
                                                <?= input_csrf() ?>
                                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <div class="modal fade" id="editUserModal<?= (int)$u['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <form method="POST" action="<?= e(ruta_url('actualizar-usuario')) ?>">
                                                <?= input_csrf() ?>
                                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Editar usuario</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-2">
                                                        <div class="col-12">
                                                            <label class="form-label form-label-sm">Nombre</label>
                                                            <input type="text" name="nombre" class="form-control form-control-sm" value="<?= e($u['nombre']) ?>" required>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label form-label-sm">Rol</label>
                                                            <select name="rol" class="form-select form-select-sm">
                                                                <option value="analista" <?= $u['rol'] === 'analista' ? 'selected' : '' ?>>Analista</option>
                                                                <option value="administrador" <?= $u['rol'] === 'administrador' ? 'selected' : '' ?>>Administrador</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-6">
                                                            <label class="form-label form-label-sm">Estado</label>
                                                            <select name="activo" class="form-select form-select-sm">
                                                                <option value="1" <?= (int)$u['activo'] === 1 ? 'selected' : '' ?>>Activo</option>
                                                                <option value="0" <?= (int)$u['activo'] !== 1 ? 'selected' : '' ?>>Inactivo</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label form-label-sm">Documento</label>
                                                            <input type="text" name="documento" class="form-control form-control-sm" value="<?= e($u['documento'] ?? '') ?>">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label form-label-sm">Telefono</label>
                                                            <input type="text" name="telefono" class="form-control form-control-sm" value="<?= e($u['telefono'] ?? '') ?>">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label form-label-sm">Nueva contrasena (dejar vacia para no cambiar)</label>
                                                            <input type="password" name="password" class="form-control form-control-sm" minlength="6">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Guardar cambios</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>