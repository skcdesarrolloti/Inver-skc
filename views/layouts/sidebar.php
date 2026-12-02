<?php
$rutaActualMenu = (string)($rutaActiva ?? ($_GET['ruta'] ?? 'dashboard'));
$menuCredito = (string)($_GET['menu_credito'] ?? '');
$hojaCredito = (string)($_GET['hoja_credito'] ?? '');
$seccionPatrimonial = strtolower(trim((string)($_GET['seccion_patrimonial'] ?? 'operacion')));
if ($seccionPatrimonial === 'cap5' || $seccionPatrimonial === 'cap6') {
    $seccionPatrimonial = 'cap4';
}
$seccionesPatrimonialesValidas = ['operacion', 'cap1', 'cap2', 'cap3', 'cap4', 'historial'];
if (!in_array($seccionPatrimonial, $seccionesPatrimonialesValidas, true)) {
    $seccionPatrimonial = 'operacion';
}
$seccionConfig = strtolower(trim((string)($_GET['seccion_config'] ?? '')));
if ($rutaActualMenu === 'credito-privado' && $menuCredito === '') {
    if (in_array($hojaCredito, ['cartera', 'recaudo'], true)) {
        $menuCredito = 'cartera';
    } else {
        $menuCredito = 'credito';
    }
}

$dashboardsUen = [
    [
        'texto' => 'Dashboard corporativo',
        'icono' => 'bi-speedometer2',
        'href' => ruta_url('dashboard'),
        'activo' => $rutaActualMenu === 'dashboard',
    ],
    ['texto' => 'Dashboard Capital', 'icono' => 'bi-cash-coin'],
    ['texto' => 'Dashboard Gestion Patrimonial', 'icono' => 'bi-shield-check'],
    ['texto' => 'Dashboard Proyectos', 'icono' => 'bi-kanban'],
    ['texto' => 'Dashboard Inversion colectiva', 'icono' => 'bi-people-fill'],
];

$menuCapital = [
    [
        'clave' => 'clientes',
        'texto' => 'Clientes',
        'icono' => 'bi-people',
        'href' => ruta_url('credito-privado', ['hoja_credito' => 'solicitud', 'menu_credito' => 'clientes']) . '#panel-dashboard-cliente',
        'rutas_activas' => ['credito-privado'],
    ],
    [
        'clave' => 'credito',
        'texto' => 'Credito',
        'icono' => 'bi-cash-coin',
        'href' => ruta_url('credito-privado', ['hoja_credito' => 'solicitud', 'menu_credito' => 'credito']),
        'rutas_activas' => ['credito-privado'],
    ],
    [
        'clave' => 'cartera',
        'texto' => 'Cartera y recaudo',
        'icono' => 'bi-wallet2',
        'href' => ruta_url('credito-privado', ['hoja_credito' => 'cartera', 'menu_credito' => 'cartera']),
        'rutas_activas' => ['credito-privado'],
    ],
    [
        'clave' => 'contabilidad',
        'texto' => 'Contabilidad',
        'icono' => 'bi-journal-text',
        'href' => ruta_url('modulo-contable'),
        'rutas_activas' => ['modulo-contable'],
    ],
    [
        'clave' => 'informes',
        'texto' => 'Informes',
        'icono' => 'bi-file-earmark-text',
        'href' => ruta_url('informe-gri'),
        'rutas_activas' => ['informe-gri', 'guardar-informe-gri', 'vista-previa-informe', 'imprimir-informe', 'documentos'],
    ],
    [
        'clave' => 'configuracion',
        'texto' => 'Config creditos',
        'icono' => 'bi-gear',
        'href' => ruta_url('config-creditos'),
        'rutas_activas' => ['config-creditos', 'configuracion', 'guardar-configuracion', 'control-documental-pagare'],
    ],
    [
        'clave' => 'empresa_inversiones',
        'texto' => 'Inversiones y proyectos',
        'icono' => 'bi-building-add',
        'href' => ruta_url('empresa-inversiones'),
        'rutas_activas' => ['empresa-inversiones', 'simulador', 'proyeccion', 'traslado-inmuebles'],
        'separador' => true,
    ],
    [
        'clave' => 'capital_optimo',
        'texto' => 'Capital Optimo',
        'icono' => 'bi-graph-up-arrow',
        'href' => ruta_url('capital-optimo'),
        'rutas_activas' => ['capital-optimo'],
    ],
];

$menuProyectos = [
    [
        'clave' => 'portafolio',
        'texto' => '1. Portafolio',
        'icono' => 'bi-kanban-fill',
        'href' => ruta_url('proyectos'),
        'rutas_activas' => [
            'proyectos',
            'proyectos-delete',
            'proyectos-form',
            'proyectos-store',
            'proyectos-edit',
            'proyectos-update',
            'proyectos-show',
            'proyectos-calcular',
            'proyectos-residual',
        ],
    ],
    [
        'clave' => 'operaciones',
        'texto' => '2. Operaciones',
        'icono' => 'bi-diagram-3',
        'href' => ruta_url('operaciones-estructuradas'),
        'rutas_activas' => [
            'operaciones-estructuradas',
            'operaciones-estructuradas-show',
            'operaciones-estructuradas-form',
            'operaciones-estructuradas-store',
            'operaciones-estructuradas-edit',
            'operaciones-estructuradas-update',
            'operaciones-estructuradas-duplicar',
            'operaciones-estructuradas-archivar',
            'operaciones-estructuradas-participante-form',
            'operaciones-estructuradas-participante-store',
            'operaciones-estructuradas-participante-show',
            'operaciones-estructuradas-participante-edit',
            'operaciones-estructuradas-participante-update',
            'operaciones-estructuradas-participante-inactivar',
            'operaciones-estructuradas-financiacion-guardar',
            'operaciones-estructuradas-financiacion-actualizar-proyecto',
            'operaciones-estructuradas-modelo-operador-guardar',
            'valoracion-propuestas',
            'valoracion-propuestas-guardar',
            'valoracion-propuestas-autosave',
            'valoracion-propuestas-master-catalog',
            'valoracion-propuestas-master-preview',
            'valoracion-propuestas-academia',
        ],
    ],
    [
        'clave' => 'cruds',
        'texto' => '3. Configuracion',
        'icono' => 'bi-gear',
        'href' => ruta_url('proyectos-config'),
        'rutas_activas' => [
            'proyectos-config',
            'proyectos-config-guardar',
            'proyectos-config-eliminar',
            'proyectos-catalogos',
            'proyectos-catalogos-guardar',
            'proyectos-catalogos-eliminar',
            'operaciones-estructuradas-config',
            'operaciones-estructuradas-config-guardar',
            'operaciones-estructuradas-config-eliminar',
        ],
    ],
];

$menuOperacionesEstructuradas = [
    [
        'clave' => 'operaciones',
        'texto' => '4.1 Operaciones',
        'icono' => 'bi-table',
        'href' => ruta_url('operaciones-estructuradas'),
        'rutas_activas' => [
            'operaciones-estructuradas',
            'operaciones-estructuradas-show',
            'operaciones-estructuradas-edit',
            'operaciones-estructuradas-update',
            'operaciones-estructuradas-duplicar',
            'operaciones-estructuradas-archivar',
            'operaciones-estructuradas-participante-form',
            'operaciones-estructuradas-participante-store',
            'operaciones-estructuradas-participante-show',
            'operaciones-estructuradas-participante-edit',
            'operaciones-estructuradas-participante-update',
            'operaciones-estructuradas-participante-inactivar',
            'operaciones-estructuradas-financiacion-guardar',
            'operaciones-estructuradas-financiacion-actualizar-proyecto',
            'operaciones-estructuradas-modelo-operador-guardar',
        ],
    ],
    [
        'clave' => 'nueva',
        'texto' => '4.2 Nueva operacion',
        'icono' => 'bi-plus-circle',
        'href' => ruta_url('operaciones-estructuradas-form'),
        'rutas_activas' => [
            'operaciones-estructuradas-form',
            'operaciones-estructuradas-store',
        ],
    ],
    [
        'clave' => 'config',
        'texto' => '4.3 Configuracion',
        'icono' => 'bi-gear',
        'href' => ruta_url('operaciones-estructuradas-config'),
        'rutas_activas' => [
            'operaciones-estructuradas-config',
            'operaciones-estructuradas-config-guardar',
            'operaciones-estructuradas-config-eliminar',
        ],
    ],
];

$menuValuatoria = [
    [
        'clave' => 'informe_tecnico_avaluo',
        'texto' => html_entity_decode('Valoraci&oacute;n por M&eacute;todo de Mercado', ENT_QUOTES, 'UTF-8'),
        'icono' => 'bi-journal-text',
        'href' => ruta_url('valuatoria-definicion-sujeto-comparables'),
        'rutas_activas' => [
            'valuatoria-informe-tecnico-avaluo',
            'valuatoria-definicion-sujeto-comparables',
        ],
    ],
    [
        'clave' => 'caracterizacion_sector_entorno',
        'texto' => 'Caracterizacion del Sector y Entorno',
        'icono' => 'bi-geo-alt',
        'href' => ruta_url('valuatoria-caracterizacion-sector-entorno'),
        'rutas_activas' => [
            'valuatoria-caracterizacion-sector-entorno',
        ],
    ],
    [
        'clave' => 'identificacion_caracteristicas_juridicas',
        'texto' => 'Identificacion de las Caracteristicas Juridicas',
        'icono' => 'bi-file-earmark-text',
        'href' => ruta_url('valuatoria-identificacion-caracteristicas-juridicas'),
        'rutas_activas' => [
            'valuatoria-identificacion-caracteristicas-juridicas',
        ],
    ],
    [
        'clave' => 'caracteristicas_agrupacion_ph',
        'texto' => 'Caracteristicas de la Agrupacion o Conjunto P.H.',
        'icono' => 'bi-building-gear',
        'href' => ruta_url('valuatoria-caracteristicas-agrupacion-ph'),
        'rutas_activas' => [
            'valuatoria-caracteristicas-agrupacion-ph',
        ],
    ],
    [
        'clave' => 'avaluos_urbanos',
        'texto' => 'Avaluos Urbanos',
        'icono' => 'bi-buildings',
        'href' => ruta_url('valuatoria-avaluos-urbanos'),
        'rutas_activas' => [
            'valuatoria-avaluos-urbanos',
            'valuatoria-avaluos-urbanos-guardar-borrador',
        ],
    ],
    [
        'clave' => 'avaluo_posesion',
        'texto' => 'Avalúo de Posesión',
        'icono' => 'bi-house-check',
        'href' => ruta_url('valuatoria-avaluo-posesion'),
        'rutas_activas' => [
            'valuatoria-avaluo-posesion',
            'valuatoria-avaluo-posesion-guardar-borrador',
            'valuatoria-avaluo-posesion-v1',
            'valuatoria-avaluo-posesion-v1-guardar-borrador',
        ],
    ],
    [
        'clave' => 'modelos_multicriterio_critic',
        'texto' => 'Modelos Multicriterio. CRITIC',
        'icono' => 'bi-diagram-3',
        'href' => ruta_url('valuatoria-modelos-multicriterio-critic'),
        'rutas_activas' => ['valuatoria-modelos-multicriterio-critic'],
    ],
    [
        'clave' => 'residual_experto',
        'texto' => 'Metodo Residual',
        'icono' => 'bi-building-check',
        'href' => ruta_url('patrimonial-residual-experto'),
        'rutas_activas' => [
            'patrimonial-residual-experto',
            'patrimonial-residual-crear',
        ],
    ],
];

$menuPatrimonial = [
    [
        'clave' => 'cap1',
        'texto' => '1. Vision y proposito',
        'icono' => 'bi-book',
        'href' => ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'cap1']) . '#patrimonial-academia',
        'seccion' => 'cap1',
        'rutas_activas' => [
            'gestion-patrimonial',
        ],
    ],
    [
        'clave' => 'cap2',
        'texto' => '2. Modelo de datos',
        'icono' => 'bi-diagram-3',
        'href' => ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'cap2']) . '#patrimonial-academia',
        'seccion' => 'cap2',
        'rutas_activas' => [
            'gestion-patrimonial',
        ],
    ],
    [
        'clave' => 'cap3',
        'texto' => '3. Logica financiera',
        'icono' => 'bi-calculator',
        'href' => ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'cap3']) . '#patrimonial-academia',
        'seccion' => 'cap3',
        'rutas_activas' => [
            'gestion-patrimonial',
        ],
    ],
    [
        'clave' => 'cap4',
        'texto' => '4. Motor de decision',
        'icono' => 'bi-sliders2',
        'href' => ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'cap4']) . '#patrimonial-academia',
        'seccion' => 'cap4',
        'rutas_activas' => [
            'gestion-patrimonial',
        ],
    ],
    [
        'clave' => 'operacion',
        'texto' => '5. Evaluacion de activos',
        'icono' => 'bi-graph-up-arrow',
        'href' => ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'operacion']) . '#patrimonial-operacion',
        'seccion' => 'operacion',
        'rutas_activas' => [
            'gestion-patrimonial',
            'patrimonial-guardar',
            'patrimonial-calcular',
            'patrimonial-guardar-configuracion',
            'patrimonial-guardar-borrador',
            'patrimonial-calcular-borrador',
            'patrimonial-listar',
            'patrimonial-detalle',
            'patrimonial-resultados',
        ],
    ],
    [
        'clave' => 'historial',
        'texto' => '6. Historial',
        'icono' => 'bi-clock-history',
        'href' => ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'historial']) . '#patrimonial-historial',
        'seccion' => 'historial',
        'rutas_activas' => [
            'gestion-patrimonial',
        ],
    ],
    [
        'clave' => 'cfg-patrimonial',
        'texto' => 'Config patrimonial',
        'icono' => 'bi-gear',
        'href' => ruta_url('config-patrimonial', ['seccion_config' => 'cfg-patrimonial']) . '#cfg-patrimonial',
        'rutas_activas' => [
            'config-patrimonial',
            'configuracion',
        ],
    ],
];

$esActivaCapital = static function (array $item) use ($rutaActualMenu, $menuCredito, $hojaCredito): string {
    $clave = (string)$item['clave'];

    if ($clave === 'clientes') {
        return ($rutaActualMenu === 'credito-privado' && $menuCredito === 'clientes') ? 'active' : '';
    }

    if ($clave === 'credito') {
        if ($rutaActualMenu !== 'credito-privado') {
            return '';
        }

        if ($menuCredito !== '' && $menuCredito !== 'credito') {
            return '';
        }

        return in_array($hojaCredito, ['cartera', 'recaudo'], true) ? '' : 'active';
    }

    if ($clave === 'cartera') {
        if ($rutaActualMenu !== 'credito-privado') {
            return '';
        }

        if ($menuCredito === 'cartera') {
            return 'active';
        }

        return in_array($hojaCredito, ['cartera', 'recaudo'], true) ? 'active' : '';
    }

    return in_array($rutaActualMenu, $item['rutas_activas'], true) ? 'active' : '';
};

$esActivaProyectos = static function (array $item) use ($rutaActualMenu): string {
    $rutasActivas = (array)($item['rutas_activas'] ?? []);
    if (!in_array($rutaActualMenu, $rutasActivas, true)) {
        return '';
    }

    return 'active';
};

$esActivaOperacionesEstructuradas = static function (array $item) use ($rutaActualMenu): string {
    return in_array($rutaActualMenu, (array)($item['rutas_activas'] ?? []), true) ? 'active' : '';
};

$esActivaPatrimonial = static function (array $item) use ($rutaActualMenu, $seccionPatrimonial, $seccionConfig): string {
    if ((string)($item['clave'] ?? '') === 'cfg-patrimonial') {
        if ($rutaActualMenu === 'config-patrimonial') {
            return 'active';
        }
        return ($rutaActualMenu === 'configuracion' && $seccionConfig === 'cfg-patrimonial') ? 'active' : '';
    }

    if ($rutaActualMenu !== 'gestion-patrimonial') {
        return in_array($rutaActualMenu, (array)($item['rutas_activas'] ?? []), true) ? 'active' : '';
    }

    $seccionItem = (string)($item['seccion'] ?? '');
    if ($seccionItem === '') {
        return 'active';
    }

    if ($seccionItem === 'operacion' && $seccionPatrimonial === 'operacion') {
        return 'active';
    }

    return $seccionPatrimonial === $seccionItem ? 'active' : '';
};

$esActivaValuatoria = static function (array $item) use ($rutaActualMenu): string {
    $rutasActivas = (array)($item['rutas_activas'] ?? []);
    if ($rutasActivas === []) {
        return '';
    }
    return in_array($rutaActualMenu, $rutasActivas, true) ? 'active' : '';
};

$capitalActiva = false;
foreach ($menuCapital as $itemCapital) {
    if ($esActivaCapital($itemCapital) !== '') {
        $capitalActiva = true;
        break;
    }
}

$proyectosActiva = false;
foreach ($menuProyectos as $itemProyectos) {
    if ($esActivaProyectos($itemProyectos) !== '') {
        $proyectosActiva = true;
        break;
    }
}

$operacionesEstructuradasActiva = false;
foreach ($menuOperacionesEstructuradas as $itemOperaciones) {
    if ($esActivaOperacionesEstructuradas($itemOperaciones) !== '') {
        $operacionesEstructuradasActiva = true;
        break;
    }
}

$patrimonialActiva = false;
foreach ($menuPatrimonial as $itemPatrimonial) {
    if ($esActivaPatrimonial($itemPatrimonial) !== '') {
        $patrimonialActiva = true;
        break;
    }
}

$valuatoriaActiva = false;
foreach ($menuValuatoria as $itemValuatoria) {
    if ($esActivaValuatoria($itemValuatoria) !== '') {
        $valuatoriaActiva = true;
        break;
    }
}

$dashboardsActivos = $rutaActualMenu === 'dashboard';
$esAdminSidebar = strtolower((string)(usuario_actual()['rol'] ?? '')) === 'administrador';
$gestionUsuariosActiva = in_array($rutaActualMenu, ['gestion-usuarios', 'crear-usuario', 'actualizar-usuario', 'eliminar-usuario'], true);
?>
<aside class="sidebar-panel">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-bank2"></i></div>
        <div>
            <h2 class="h6 mb-0">INVERSKC</h2>
            <small>Estructuramos capital. Generamos valor</small>
        </div>
    </div>

    <div class="sidebar-accordion">
        <details class="sidebar-accordion-item" <?= $dashboardsActivos || (!$capitalActiva && !$patrimonialActiva && !$proyectosActiva && !$operacionesEstructuradasActiva && !$valuatoriaActiva) ? 'open' : '' ?>>
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-speedometer2"></i>
                    <span class="sidebar-summary-text">Dashboard Corporativo</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <?php foreach ($dashboardsUen as $dashItem): ?>
                        <li>
                            <?php if (!empty($dashItem['href'])): ?>
                                <a class="<?= !empty($dashItem['activo']) ? 'active' : '' ?>" href="<?= e((string)$dashItem['href']) ?>">
                                    <i class="bi <?= e((string)$dashItem['icono']) ?>"></i>
                                    <span><?= e((string)$dashItem['texto']) ?></span>
                                </a>
                            <?php else: ?>
                                <span class="sidebar-item-static">
                                    <i class="bi <?= e((string)$dashItem['icono']) ?>"></i>
                                    <span><?= e((string)$dashItem['texto']) ?></span>
                                    <span class="sidebar-pill">Proximo</span>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </details>

        <details class="sidebar-accordion-item" <?= $capitalActiva ? 'open' : '' ?>>
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-cash-coin"></i>
                    <span class="sidebar-summary-text">Capital</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <?php foreach ($menuCapital as $item): ?>
                        <?php $claseItemCapital = !empty($item['separador']) ? 'sidebar-nav-separator' : ''; ?>
                        <li class="<?= e($claseItemCapital) ?>">
                            <a class="<?= $esActivaCapital($item) ?>" href="<?= e((string)$item['href']) ?>">
                                <i class="bi <?= e((string)$item['icono']) ?>"></i>
                                <span><?= e((string)$item['texto']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </details>

        <details class="sidebar-accordion-item" <?= $patrimonialActiva ? 'open' : '' ?>>
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-shield-check"></i>
                    <span class="sidebar-summary-text">Gestion Patrimonial</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <?php foreach ($menuPatrimonial as $item): ?>
                        <li>
                            <a class="<?= $esActivaPatrimonial($item) ?>" href="<?= e((string)$item['href']) ?>">
                                <i class="bi <?= e((string)$item['icono']) ?>"></i>
                                <span><?= e((string)$item['texto']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </details>

        <details class="sidebar-accordion-item" <?= $proyectosActiva ? 'open' : '' ?>>
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-kanban"></i>
                    <span class="sidebar-summary-text">Proyectos</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <?php foreach ($menuProyectos as $item): ?>
                        <?php $claseItemProyecto = !empty($item['separador']) ? 'sidebar-nav-separator' : ''; ?>
                        <?php $hrefItemProyecto = trim((string)($item['href'] ?? '')); ?>
                        <li class="<?= e($claseItemProyecto) ?>">
                            <?php if ($hrefItemProyecto === ''): ?>
                                <span class="sidebar-item-static">
                                    <i class="bi <?= e((string)$item['icono']) ?>"></i>
                                    <span><?= e((string)$item['texto']) ?></span>
                                </span>
                            <?php else: ?>
                                <a class="<?= $esActivaProyectos($item) ?>" href="<?= e($hrefItemProyecto) ?>">
                                    <i class="bi <?= e((string)$item['icono']) ?>"></i>
                                    <span><?= e((string)$item['texto']) ?></span>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </details>

        <details class="sidebar-accordion-item" <?= $valuatoriaActiva ? 'open' : '' ?>>
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-building-check"></i>
                    <span class="sidebar-summary-text">Gestion Valuatoria</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <?php foreach ($menuValuatoria as $item): ?>
                        <li>
                            <a class="<?= $esActivaValuatoria($item) ?>" href="<?= e((string)$item['href']) ?>">
                                <i class="bi <?= e((string)$item['icono']) ?>"></i>
                                <span><?= e((string)$item['texto']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </details>

<details class="sidebar-accordion-item">
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-people-fill"></i>
                    <span class="sidebar-summary-text">Inversion colectiva</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <li>
                        <span class="sidebar-item-static">
                            <i class="bi bi-cash-stack"></i>
                            <span>Modulo en construccion</span>
                            <span class="sidebar-pill">Proximo</span>
                        </span>
                    </li>
                </ul>
            </div>
        </details>

        <?php if ($esAdminSidebar): ?>
        <details class="sidebar-accordion-item" <?= $gestionUsuariosActiva ? 'open' : '' ?>>
            <summary class="sidebar-accordion-summary">
                <span class="sidebar-summary-left">
                    <i class="bi bi-gear-fill"></i>
                    <span class="sidebar-summary-text">Configuracion del sistema</span>
                </span>
                <i class="bi bi-chevron-down sidebar-summary-arrow"></i>
            </summary>
            <div class="sidebar-accordion-body">
                <ul class="sidebar-nav">
                    <li>
                        <a class="<?= $gestionUsuariosActiva ? 'active' : '' ?>" href="<?= e(ruta_url('gestion-usuarios')) ?>">
                            <i class="bi bi-people"></i>
                            <span>Gestion de usuarios</span>
                        </a>
                    </li>
                </ul>
            </div>
        </details>
        <?php endif; ?>
    </div>
</aside>


