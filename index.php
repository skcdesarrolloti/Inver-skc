<?php
declare(strict_types=1);

/**
 * Front controller: toda peticion entra por aqui como index.php?ruta=<clave>.
 * Las rutas disponibles estan en config/routes.php.
 */

$GLOBALS['APP_CONFIG'] = require __DIR__ . '/config/app.php';

// Composer carga src/ (namespace App\) y los alias Database/BaseController/BaseModel.
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/helpers/functions.php';

date_default_timezone_set((string)app_cfg('zona_horaria', 'America/Bogota'));

// Controladores y modelos sin namespace.
spl_autoload_register(static function (string $clase): void {
    foreach (['controllers', 'models'] as $carpeta) {
        $archivo = __DIR__ . '/' . $carpeta . '/' . $clase . '.php';
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

$ruta = (string)($_GET['ruta'] ?? (esta_autenticado() ? 'dashboard' : 'login'));
$rutasPublicas = ['login', 'procesar-login', 'webhook-firma-digital'];

if (!esta_autenticado() && !in_array($ruta, $rutasPublicas, true)) {
    redirigir_ruta('login');
}

if (esta_autenticado() && $ruta === 'login') {
    redirigir_ruta('dashboard');
}

set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline): bool {
    // Respeta el operador @. En PHP 8 error_reporting() no siempre retorna 0
    // durante una llamada suprimida, por lo que debe comprobarse el bit del error.
    if ((error_reporting() & $errno) === 0) {
        return false;
    }
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

try {
    $rutas = require __DIR__ . '/config/routes.php';

    if (!isset($rutas[$ruta])) {
        http_response_code(404);
        echo '<h1>404 - Ruta no encontrada</h1>';
        echo '<p>La ruta solicitada no existe en la version MVP.</p>';
        return;
    }

    [$controlador, $metodo] = $rutas[$ruta];
    $argumentos = $rutas[$ruta][2] ?? [];

    (new $controlador())->{$metodo}(...$argumentos);
} catch (Throwable $error) {
    http_response_code(500);
    echo '<h1>Error interno</h1>';
    echo '<p>Detalle: ' . e($error->getMessage()) . '</p>';
}
