<?php

declare(strict_types=1);

/**
 * Plantilla de configuracion por entorno.
 *
 * Copia este archivo como config/local.php y completa los valores.
 * config/local.php esta en .gitignore: nunca se sube al repositorio
 * ni lo toca el despliegue automatico.
 */
return [
    'db' => [
        'host' => 'localhost',
        'puerto' => '3306',
        'nombre' => 'NOMBRE_BASE_DE_DATOS',
        'usuario' => 'USUARIO_BASE_DE_DATOS',
        'password' => 'CLAVE_BASE_DE_DATOS',
    ],
    'auth' => [
        // Usuario administrador que se crea solo si la tabla de usuarios esta vacia.
        'admin_email' => 'admin@inverskc.local',
        'admin_nombre' => 'Administrador principal',
        'admin_password' => 'CLAVE_INICIAL_DEL_ADMIN',
    ],
];
