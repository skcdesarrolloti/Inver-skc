<section class="informe-preview-wrapper">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
                <div>
                    <p class="text-uppercase small text-secondary mb-1">Informe institucional</p>
                    <h2 class="h3 mb-0"><?= e($informe['titulo'] ?? 'Informe de Gestion') ?></h2>
                    <p class="text-secondary mb-0">Ano del informe: <?= e((string)($informe['anio_informe'] ?? date('Y'))) ?></p>
                </div>

                <div class="d-flex align-items-start gap-2">
                    <a class="btn btn-outline-primary btn-sm" href="<?= e(ruta_url('informe-gri', ['id' => $informe['id'] ?? 0])) ?>">
                        <i class="bi bi-pencil-square"></i> Editar
                    </a>
                    <a class="btn btn-dark btn-sm" target="_blank" href="<?= e(ruta_url('imprimir-informe', ['id' => $informe['id'] ?? 0])) ?>">
                        <i class="bi bi-printer"></i> Exportar PDF
                    </a>
                </div>
            </div>

            <?php foreach (($informe['secciones'] ?? []) as $seccion): ?>
                <article class="mb-4 pb-3 border-bottom">
                    <h3 class="h5 mb-3 text-primary"><?= e($seccion['titulo']) ?></h3>
                    <div class="text-body-secondary informe-texto">
                        <?= nl2br(e($seccion['contenido'] ?? '')) ?>
                    </div>
                </article>
            <?php endforeach; ?>

            <footer class="pt-2 small text-secondary">
                Documento orientado a gestion anual, gobierno corporativo y sostenibilidad bajo enfoque GRI.
            </footer>
        </div>
    </div>
</section>