<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h3 class="h5 mb-1">Informe anual de asamblea con enfoque GRI</h3>
                    <p class="small text-secondary mb-0">Gestiona borradores, vista previa institucional y exportacion imprimible.</p>
                </div>
                <?php if (!empty($informe['id'])): ?>
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline-primary btn-sm" href="<?= e(ruta_url('vista-previa-informe', ['id' => $informe['id']])) ?>">
                            <i class="bi bi-eye"></i> Vista previa
                        </a>
                        <a class="btn btn-outline-dark btn-sm" target="_blank" href="<?= e(ruta_url('imprimir-informe', ['id' => $informe['id']])) ?>">
                            <i class="bi bi-printer"></i> Exportar PDF
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-body px-4 pb-4">
                <form method="POST" action="<?= e(ruta_url('guardar-informe-gri')) ?>" class="row g-3">
                    <?= input_csrf() ?>
                    <input type="hidden" name="id" value="<?= e((string)($informe['id'] ?? 0)) ?>">

                    <div class="col-md-8">
                        <label class="form-label">Titulo del informe</label>
                        <input type="text" class="form-control" name="titulo" value="<?= e((string)($informe['titulo'] ?? 'Informe de Gestion Anual con Enfoque GRI')) ?>" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Ano</label>
                        <input type="number" class="form-control" name="anio_informe" value="<?= e((string)($informe['anio_informe'] ?? date('Y'))) ?>" min="2000" max="2100" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Estado</label>
                        <select class="form-select" name="estado">
                            <option value="borrador" <?= (($informe['estado'] ?? 'borrador') === 'borrador') ? 'selected' : '' ?>>Borrador</option>
                            <option value="final" <?= (($informe['estado'] ?? '') === 'final') ? 'selected' : '' ?>>Final</option>
                        </select>
                    </div>

                    <?php foreach (($informe['secciones'] ?? []) as $clave => $seccion): ?>
                        <div class="col-12">
                            <label class="form-label fw-semibold"><?= e($seccion['titulo']) ?></label>
                            <textarea
                                class="form-control"
                                name="<?= e($clave) ?>"
                                rows="5"
                                placeholder="Redacta la seccion <?= e($seccion['titulo']) ?>"
                            ><?= e($seccion['contenido'] ?? '') ?></textarea>
                        </div>
                    <?php endforeach; ?>

                    <div class="col-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Guardar borrador
                        </button>
                        <?php if (!empty($informe['id'])): ?>
                            <a class="btn btn-outline-primary" href="<?= e(ruta_url('vista-previa-informe', ['id' => $informe['id']])) ?>">Ver vista previa</a>
                            <a class="btn btn-outline-dark" target="_blank" href="<?= e(ruta_url('imprimir-informe', ['id' => $informe['id']])) ?>">Imprimir / PDF</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>