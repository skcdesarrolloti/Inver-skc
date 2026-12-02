<?php

declare(strict_types=1);

/**
 * Configuracion base de la aplicacion (versionada, sin secretos).
 *
 * Las credenciales y cualquier valor propio de cada entorno van en
 * config/local.php, que NO se versiona. Usa config/local.example.php
 * como plantilla. Lo definido en local.php sobrescribe estos valores.
 */
$config = [
    'nombre_aplicacion' => 'InversKC - Planeacion Empresarial Inmobiliaria',
    'zona_horaria' => 'America/Bogota',
    'moneda' => 'COP',
    'db' => [
        'host' => 'localhost',
        'puerto' => '3306',
        'nombre' => '',
        'usuario' => '',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'seguridad' => [
        'csrf_token' => '_token_inverskc',
    ],
    'auth' => [
        'admin_email' => 'admin@inverskc.local',
        'admin_nombre' => 'Administrador principal',
        'admin_password' => '',
    ],
];

$rutaLocal = __DIR__ . '/local.php';
if (is_file($rutaLocal)) {
    $local = require $rutaLocal;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
