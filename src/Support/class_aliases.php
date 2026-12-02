<?php
declare(strict_types=1);

/**
 * Class aliases para compatibilidad 100% con el código legacy.
 *
 * El código antiguo usa:
 *   - $GLOBALS['APP_CONFIG']['db']        (sigue funcionando, ya estaba en index.php)
 *   - new Database()                      →  App\Infrastructure\Database
 *   - new ValuatoriaController()          →  App\Controller\ValuatoriaController
 *   - class BaseController (sin namespace) →  App\Controller\BaseController
 *   - class BaseModel      (sin namespace) →  App\Model\BaseModel
 *
 * Composer autoload (PSR-4) registra las clases con su namespace.
 * Aquí declaramos `class_alias` para que el código viejo pueda usar
 * los nombres sin namespace.
 *
 * IMPORTANTE: este archivo NO debe ser cargado dos veces.
 */

if (!class_exists('Database', false)) {
    class_alias(\App\Infrastructure\Database::class, 'Database');
}

if (!class_exists('BaseController', false)) {
    class_alias(\App\Controller\BaseController::class, 'BaseController');
}

if (!class_exists('BaseModel', false)) {
    class_alias(\App\Model\BaseModel::class, 'BaseModel');
}
