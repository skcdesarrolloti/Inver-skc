<?php
$nombreApp = (string)app_cfg('nombre_aplicacion', 'InversKC');
$tituloDocumento = isset($tituloPagina) ? $tituloPagina . ' | ' . $nombreApp : $nombreApp;
$usuario = usuario_actual();
$rutaActiva = $rutaActiva ?? '';
$flashExito = obtener_flash('exito');
$flashError = obtener_flash('error');
$archivoCssApp = __DIR__ . '/../../assets/css/styles.css';
$versionCssApp = file_exists($archivoCssApp) ? (string)filemtime($archivoCssApp) : '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloDocumento) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/styles.css')) ?>?v=<?= e($versionCssApp) ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
</head>
<body data-ruta-activa="<?= e((string)$rutaActiva) ?>" data-flash-exito="<?= e((string)($flashExito ?? '')) ?>" data-flash-error="<?= e((string)($flashError ?? '')) ?>">
<?php if (esta_autenticado()): ?>
<div class="layout-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="layout-main">
        <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom px-4 py-3">
            <div class="container-fluid p-0">
                <div>
                    <h1 class="h5 mb-0 fw-bold text-primary"><?= e($tituloPagina ?? 'Panel principal') ?></h1>
                    <small class="text-secondary">Planeacion empresarial inmobiliaria en Colombia</small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge badge-soft text-uppercase"><?= e($usuario['rol'] ?? 'usuario') ?></span>
                    <div class="text-end">
                        <div class="fw-semibold"><?= e($usuario['nombre'] ?? 'Usuario') ?></div>
                        <small class="text-secondary"><?= e($usuario['email'] ?? '') ?></small>
                    </div>
                    <a class="btn btn-outline-primary btn-sm" href="<?= e(ruta_url('logout')) ?>">
                        <i class="bi bi-box-arrow-right"></i> Salir
                    </a>
                </div>
            </div>
        </nav>

        <div id="app-toast-container" class="toast-container position-fixed top-0 end-0 p-3 app-toast-container"></div>
        <div id="app-loading-overlay" class="app-loading-overlay" aria-live="polite" aria-hidden="true">
            <div class="app-loading-overlay__content">
                <div class="spinner-border text-primary" role="status" aria-hidden="true"></div>
                <p class="mb-0 fw-semibold" id="app-loading-overlay-message">Procesando solicitud...</p>
            </div>
        </div>

        <div class="modal fade" id="app-confirm-modal" tabindex="-1" aria-labelledby="app-confirm-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content app-confirm-modal-content border-0 shadow-sm">
                    <div class="modal-header border-0 pb-2">
                        <h5 class="modal-title" id="app-confirm-title">Confirmar accion</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body pt-1">
                        <p class="mb-0 text-secondary" id="app-confirm-text">Confirma para continuar con esta accion.</p>
                    </div>
                    <div class="modal-footer border-0 pt-2">
                        <button type="button" class="btn btn-outline-secondary" id="app-confirm-cancel" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="app-confirm-accept">Continuar</button>
                    </div>
                </div>
            </div>
        </div>

        <main class="container-fluid py-4 px-4">
            <?php if ($flashExito): ?>
                <div class="alert alert-success alert-dismissible fade show js-flash-alert" data-flash-type="success" role="alert">
                    <?= e($flashExito) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="alert alert-danger alert-dismissible fade show js-flash-alert" data-flash-type="danger" role="alert">
                    <?= e($flashError) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
<?php else: ?>
<main class="auth-main">
    <div class="container py-5">
        <?php if ($flashExito): ?>
            <div class="alert alert-success"><?= e($flashExito) ?></div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="alert alert-danger"><?= e($flashError) ?></div>
        <?php endif; ?>
<?php endif; ?>

