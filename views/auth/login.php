<section class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card shadow-lg border-0 auth-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h2 class="fw-bold mb-2">Ingreso seguro</h2>
                    <p class="text-secondary mb-0">Gestion y planeacion de estructura empresarial inmobiliaria</p>
                </div>

                <form method="POST" action="<?= e(ruta_url('procesar-login')) ?>" class="needs-validation" novalidate>
                    <?= input_csrf() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label">Correo electronico</label>
                        <input
                            type="email"
                            class="form-control"
                            id="email"
                            name="email"
                            placeholder="admin@inverskc.local"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Contrasena</label>
                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            placeholder="Ingresa tu contrasena"
                            required
                        >
                    </div>

                    <button class="btn btn-primary w-100 py-2" type="submit">
                        <i class="bi bi-shield-lock"></i> Ingresar al panel
                    </button>
                </form>

                <hr class="my-4">

                <div class="small text-secondary">
                    <strong>Usuario demo:</strong> admin@inverskc.local<br>
                    <strong>Contrasena:</strong> Admin123*
                </div>
            </div>
        </div>
    </div>
</section>