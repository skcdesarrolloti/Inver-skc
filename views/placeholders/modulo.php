<section class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-lg-5 text-center">
                <div class="placeholder-icon mb-3">
                    <i class="bi bi-tools"></i>
                </div>
                <h2 class="h4 mb-3"><?= e($tituloModulo ?? 'Modulo en preparacion') ?></h2>
                <p class="text-secondary mb-4"><?= e($descripcionModulo ?? 'Este modulo quedo preparado para la siguiente fase de desarrollo.') ?></p>

                <div class="alert alert-warning text-start small mb-4">
                    Este espacio ya esta conectado al menu y a la arquitectura base, listo para ampliar logica de negocio,
                    formularios y reportes sin rehacer la estructura del sistema.
                </div>

                <a href="<?= e(ruta_url('dashboard')) ?>" class="btn btn-primary">
                    <i class="bi bi-arrow-left"></i> Volver al dashboard
                </a>
            </div>
        </div>
    </div>
</section>