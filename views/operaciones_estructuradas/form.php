<?php
$modoFormulario = strtolower(trim((string)($modoFormulario ?? 'create')));
$operacion = is_array($operacion ?? null) ? $operacion : [];
$proyectos = is_array($proyectos ?? null) ? $proyectos : [];
$catalogosOperacion = is_array($catalogosOperacion ?? null) ? $catalogosOperacion : [];
$estadosOperacion = is_array($estadosOperacion ?? null) ? $estadosOperacion : [];
$operacionId = (int)($operacion['id'] ?? 0);
$esEdicion = $modoFormulario === 'edit' && $operacionId > 0;

$opcionesCatalogo = static function (string $codigo) use ($catalogosOperacion): array {
    $bloque = $catalogosOperacion[$codigo] ?? null;
    return is_array($bloque['opciones'] ?? null) ? $bloque['opciones'] : [];
};

$tipoOperacionOpciones = $opcionesCatalogo('tipo_operacion');
$tipoOperadorOpciones = $opcionesCatalogo('tipo_operador');
$opcionesCuradas = static function (array $opciones, array $permitidas): array {
    $existentes = [];
    foreach ($opciones as $opcion) {
        $codigo = (string)($opcion['codigo'] ?? '');
        if ($codigo !== '') {
            $existentes[$codigo] = $opcion;
        }
    }

    $salida = [];
    foreach ($permitidas as $codigo => $etiqueta) {
        $opcion = $existentes[$codigo] ?? ['codigo' => $codigo];
        $opcion['codigo'] = $codigo;
        $opcion['etiqueta'] = $etiqueta;
        $salida[] = $opcion;
    }
    return $salida;
};
$tipoOperacionOpciones = $opcionesCuradas($tipoOperacionOpciones, [
    'arrendar' => 'Arrendar',
    'vender' => 'Vender',
    'comprar' => 'Comprar',
    'arrendar_opcion_compra' => 'Arrendar con opcion de compra',
    'mejorar_arrendar' => 'Mejorar / adecuar para arrendar',
    'mejorar_arrendar_opcion_compra' => 'Mejorar / adecuar + opcion de compra',
    'construir_vender' => 'Construir para vender',
    'construir_arrendar' => 'Construir para arrendar',
    'operar_activo' => 'Operar el activo',
    'alianza_operativa' => 'Alianza o negocio mixto',
    'otro' => 'Otro',
]);
$perfilesOperadorPermitidos = [
    'geriatrico' => 'Geriatrico',
    'clinica' => 'Clinica',
    'ips' => 'IPS',
    'salud_bienestar' => 'Salud / bienestar',
    'hotel' => 'Hotel',
    'apartahotel' => 'Apartahotel',
    'turistico' => 'Turistico',
    'colegio' => 'Colegio',
    'educacion' => 'Educacion / formacion',
    'coliving' => 'Coliving',
    'residencial' => 'Residencial',
    'oficinas' => 'Oficinas',
    'coworking' => 'Coworking',
    'comercio' => 'Comercio',
    'restaurante' => 'Restaurante / gastronomia',
    'servicios' => 'Servicios profesionales',
    'bodega' => 'Bodega',
    'logistico' => 'Logistico',
    'industrial_liviano' => 'Industrial liviano',
    'institucional' => 'Institucional / dotacional',
    'operador_especializado' => 'Operador especializado',
    'mixto' => 'Mixto',
    'otro' => 'Otro',
];
$tipoOperadorOpciones = $opcionesCuradas($tipoOperadorOpciones, $perfilesOperadorPermitidos);
$separarCodigos = static function (string $valor): array {
    return array_values(array_filter(array_map('trim', preg_split('/[,|]+/', $valor) ?: []), static fn(string $item): bool => $item !== ''));
};
$accion = $esEdicion ? ruta_url('operaciones-estructuradas-update') : ruta_url('operaciones-estructuradas-store');
$titulo = $esEdicion ? 'Editar operacion estructurada' : 'Nueva operacion estructurada';
$hayProyectos = $proyectos !== [];
$proyectosJson = json_encode(array_values($proyectos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$proyectosJson = is_string($proyectosJson) ? $proyectosJson : '[]';
$tiposProyectoRapido = [
    'inmueble_para_renta' => 'Inmueble existente',
    'edificio_renta' => 'Edificio o activo de renta',
    'adecuacion_para_operador' => 'Activo para mejora / adecuacion',
    'lote_urbanizacion' => 'Lote / terreno',
    'construccion_para_operador' => 'Construccion para operador especializado',
    'desarrollo_residencial' => 'Desarrollo residencial',
    'desarrollo_comercial' => 'Desarrollo comercial',
    'proyecto_institucional' => 'Institucional / dotacional',
    'proyecto_mixto' => 'Activo mixto',
    'otro' => 'Otro',
];
$usosProyectoRapido = [
    'renta' => 'Renta',
    'residencial' => 'Residencial',
    'comercial' => 'Comercial',
    'mixto' => 'Mixto',
    'oficinas' => 'Oficinas',
    'institucional' => 'Institucional',
    'hotelero_turistico' => 'Hotelero / turistico',
    'dotacional' => 'Dotacional',
    'logistico' => 'Logistico',
];
$tiposIngresoRapido = [
    'renta_inmobiliaria' => 'Renta inmobiliaria',
    'venta_unidades' => 'Venta de unidades',
    'venta_total_activo' => 'Venta total del activo',
    'renta_fija_variable' => 'Renta fija + variable',
    'mixto' => 'Mixto',
];
?>

<style>
    .operation-multiselect { position: relative; }
    .operation-multiselect-menu {
        position: absolute;
        z-index: 1050;
        left: 0;
        right: 0;
        max-height: 260px;
        overflow: auto;
    }
    .operation-multiselect-toggle { background-color: #fff; min-height: 38px; }
</style>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1"><?= e($titulo) ?></h2>
            <p class="text-secondary mb-0">Primero define que negocio se va a estudiar. El activo vinculado puede ser inmueble existente, mejora, arriendo, venta, compra u operacion mixta.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-config')) ?>"><i class="bi bi-gear"></i> Configuracion</a>
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas')) ?>"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>
</section>

<form method="post" action="<?= e($accion) ?>" class="card shadow-sm border-0" id="operacion-estructurada-form">
    <div class="card-body">
        <?= input_csrf() ?>
        <?php if ($esEdicion): ?>
            <input type="hidden" name="id" value="<?= e((string)$operacionId) ?>">
        <?php endif; ?>

        <h3 class="h6 mb-3">A. Identificacion</h3>
        <div class="row g-3 mb-4">
            <div class="col-12">
                <label class="form-label">Activo o expediente base <span class="text-danger">*</span></label>
                <?php $proyectoSeleccionado = (int)($operacion['proyecto_id'] ?? 0); ?>
                <?php if (!$hayProyectos): ?>
                    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2" id="operacion-sin-proyectos-alerta">
                        <span>No existen activos o expedientes disponibles. Cree primero una ficha base para vincularla a esta operacion.</span>
                        <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#proyectoRapidoModal">Crear ficha base</button>
                    </div>
                <?php endif; ?>
                <div class="row g-2 align-items-end">
                    <div class="col-lg-4">
                        <input class="form-control" type="search" id="operacion-proyecto-buscar" placeholder="Buscar por codigo, nombre o ciudad" <?= !$hayProyectos ? 'disabled' : '' ?>>
                    </div>
                    <div class="col-lg-4">
                        <select class="form-select" name="proyecto_id" id="operacion-proyecto-select" required data-selected="<?= e((string)$proyectoSeleccionado) ?>">
                            <option value="">Seleccionar ficha base</option>
                            <?php foreach ($proyectos as $proyecto): ?>
                                <?php
                                $idProyecto = (int)($proyecto['id'] ?? 0);
                                $etiquetaProyecto = (string)($proyecto['etiqueta_selector'] ?? ($proyecto['nombre'] ?? ('Proyecto ' . $idProyecto)));
                                $busquedaProyecto = (string)($proyecto['busqueda_selector'] ?? $etiquetaProyecto);
                                ?>
                                <option value="<?= e((string)$idProyecto) ?>" data-search="<?= e($busquedaProyecto) ?>" <?= $idProyecto === $proyectoSeleccionado ? 'selected' : '' ?>><?= e($etiquetaProyecto) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-outline-primary" type="button" id="operacion-crear-proyecto" data-bs-toggle="modal" data-bs-target="#proyectoRapidoModal">
                                <i class="bi bi-plus-circle"></i> Crear ficha base
                            </button>
                            <a class="btn btn-outline-secondary disabled" href="#" id="operacion-ver-proyecto" data-base-url="<?= e(ruta_url('proyectos-edit')) ?>" aria-disabled="true" tabindex="-1">
                                <i class="bi bi-box-arrow-up-right"></i> Ver ficha
                            </a>
                            <button class="btn btn-outline-secondary" type="button" id="operacion-actualizar-proyectos" data-url="<?= e(ruta_url('operaciones-estructuradas-proyectos-json')) ?>">
                                <i class="bi bi-arrow-clockwise"></i> Actualizar listado
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-text">La ficha base contiene la informacion del inmueble o activo. No implica construccion; para Casa Crespo funciona como soporte del inmueble, mejoras, costos e inversiones.</div>
                <div class="small text-secondary mt-1" id="operacion-proyectos-estado" aria-live="polite"></div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Codigo <span class="text-danger">*</span></label>
                <input class="form-control font-monospace" name="codigo" required maxlength="60" value="<?= e((string)($operacion['codigo'] ?? '')) ?>" placeholder="OP-001">
            </div>
            <div class="col-md-3">
                <label class="form-label">Estado <span class="text-danger">*</span></label>
                <?php $estadoSeleccionado = (string)($operacion['estado'] ?? 'borrador'); ?>
                <select class="form-select" name="estado" required>
                    <?php foreach ($estadosOperacion as $codigo => $nombre): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === $estadoSeleccionado ? 'selected' : '' ?>><?= e((string)$nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nombre de la operacion <span class="text-danger">*</span></label>
                <input class="form-control" name="nombre" required maxlength="180" value="<?= e((string)($operacion['nombre'] ?? '')) ?>">
                <div class="form-text">Este nombre es el titulo que aparece en el detalle y en el listado de operaciones.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Que vamos a hacer? <span class="text-danger">*</span></label>
                <?php $tipoOperacionSeleccionado = (string)($operacion['tipo_operacion'] ?? ''); ?>
                <select class="form-select" name="tipo_operacion" required>
                    <option value="">Seleccionar decision inicial</option>
                    <?php foreach ($tipoOperacionOpciones as $opcion): ?>
                        <?php $codigo = (string)($opcion['codigo'] ?? ''); ?>
                        <option value="<?= e($codigo) ?>" <?= $codigo === $tipoOperacionSeleccionado ? 'selected' : '' ?>><?= e((string)($opcion['etiqueta'] ?? $codigo)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Perfil del arrendatario / operador</label>
                <?php $tipoOperadorSeleccionados = $separarCodigos((string)($operacion['tipo_operador'] ?? '')); ?>
                <input type="hidden" name="tipo_operador" id="tipo-operador-hidden" value="<?= e(implode(',', $tipoOperadorSeleccionados)) ?>">
                <div class="operation-multiselect" id="tipo-operador-multiselect">
                    <button class="form-select operation-multiselect-toggle d-flex align-items-center justify-content-between text-start" type="button" id="tipo-operador-toggle" aria-expanded="false">
                        <span id="tipo-operador-resumen">Sin definir</span>
                    </button>
                    <div class="operation-multiselect-menu border rounded bg-white shadow-sm p-2 mt-1" id="tipo-operador-menu" hidden>
                        <?php foreach ($tipoOperadorOpciones as $opcion): ?>
                            <?php $codigo = (string)($opcion['codigo'] ?? ''); ?>
                            <?php if ($codigo === '') { continue; } ?>
                            <div class="form-check py-1">
                                <input class="form-check-input js-tipo-operador-opcion" type="checkbox" value="<?= e($codigo) ?>" id="tipo-operador-<?= e($codigo) ?>" <?= in_array($codigo, $tipoOperadorSeleccionados, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="tipo-operador-<?= e($codigo) ?>"><?= e((string)($opcion['etiqueta'] ?? $codigo)) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-text">Puedes marcar uno o varios perfiles si el destino aun no esta cerrado.</div>
            </div>
            <div class="col-12">
                <label class="form-label">Uso previsto</label>
                <input class="form-control" name="uso_previsto" maxlength="180" value="<?= e((string)($operacion['uso_previsto'] ?? '')) ?>" placeholder="Ej: apartahotel, clinica, IPS, coliving, comercio especializado">
            </div>
        </div>

        <h3 class="h6 mb-3">B. Descripcion</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label">Descripcion general</label>
                <textarea class="form-control" name="descripcion" rows="5"><?= e((string)($operacion['descripcion'] ?? '')) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Objetivo de la operacion</label>
                <textarea class="form-control" name="objetivo_operacion" rows="5"><?= e((string)($operacion['objetivo_operacion'] ?? '')) ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Observaciones</label>
                <textarea class="form-control" name="observaciones" rows="4"><?= e((string)($operacion['observaciones'] ?? '')) ?></textarea>
            </div>
        </div>

        <h3 class="h6 mb-3">C. Fechas y plazo</h3>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label">Fecha de inicio de negociacion</label>
                <input class="form-control" type="date" name="fecha_inicio_negociacion" value="<?= e((string)($operacion['fecha_inicio_negociacion'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Fecha estimada de entrega</label>
                <input class="form-control" type="date" name="fecha_estimada_entrega" value="<?= e((string)($operacion['fecha_estimada_entrega'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Duracion contractual en meses</label>
                <input class="form-control" type="number" min="1" name="duracion_contractual_meses" value="<?= e((string)($operacion['duracion_contractual_meses'] ?? '')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Moneda</label>
                <?php $monedaSeleccionada = (string)($operacion['moneda'] ?? 'COP'); ?>
                <select class="form-select" name="moneda">
                    <?php foreach (['COP', 'USD', 'EUR'] as $moneda): ?>
                        <option value="<?= e($moneda) ?>" <?= $moneda === $monedaSeleccionada ? 'selected' : '' ?>><?= e($moneda) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas')) ?>">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle"></i> Guardar operacion</button>
        </div>
    </div>
</form>

<div class="modal fade" id="proyectoRapidoModal" tabindex="-1" aria-labelledby="proyectoRapidoModalTitulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-sm">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="proyectoRapidoModalTitulo">Ficha base rapida</h5>
                    <p class="text-secondary mb-0 small">Crea una ficha del inmueble o activo para vincularla a esta operacion. Luego podras completar solo los capitulos que apliquen.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="post" action="<?= e(ruta_url('proyectos-rapido-store')) ?>" id="proyecto-rapido-form">
                <div class="modal-body">
                    <?= input_csrf() ?>
                    <div class="alert alert-danger d-none" id="proyecto-rapido-error"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre de la ficha base <span class="text-danger">*</span></label>
                            <input class="form-control" name="nombre" required maxlength="180">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tipo de ficha base <span class="text-danger">*</span></label>
                            <select class="form-select" name="tipo_proyecto" id="proyecto-rapido-tipo" required>
                                <?php foreach ($tiposProyectoRapido as $codigo => $etiqueta): ?>
                                    <option value="<?= e((string)$codigo) ?>"><?= e((string)$etiqueta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Uso principal <span class="text-danger">*</span></label>
                            <select class="form-select" name="uso_principal" required>
                                <?php foreach ($usosProyectoRapido as $codigo => $etiqueta): ?>
                                    <option value="<?= e((string)$codigo) ?>"><?= e((string)$etiqueta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ciudad <span class="text-danger">*</span></label>
                            <input class="form-control" name="ciudad" required maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sector o direccion</label>
                            <input class="form-control" name="sector" maxlength="160">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Area estimada</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="area_estimada" placeholder="m2">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha estimada de entrega</label>
                            <input class="form-control" type="date" name="fecha_estimada_entrega">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Responsable</label>
                            <input class="form-control" name="responsable" maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tipo de ingreso</label>
                            <select class="form-select" name="tipo_ingreso_principal" id="proyecto-rapido-tipo-ingreso">
                                <?php foreach ($tiposIngresoRapido as $codigo => $etiqueta): ?>
                                    <option value="<?= e((string)$codigo) ?>"><?= e((string)$etiqueta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Observacion inicial</label>
                            <textarea class="form-control" name="observaciones" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos-form')) ?>" id="proyecto-rapido-form-completo">
                            Abrir ficha completa
                        </a>
                        <span class="small text-secondary align-self-center" id="proyecto-rapido-estado">Estado inicial automatico: borrador.</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="proyecto-rapido-guardar">
                        <i class="bi bi-check2-circle"></i> Crear y vincular ficha
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tipoOperadorHidden = document.getElementById('tipo-operador-hidden');
    const tipoOperadorBox = document.getElementById('tipo-operador-multiselect');
    const tipoOperadorToggle = document.getElementById('tipo-operador-toggle');
    const tipoOperadorMenu = document.getElementById('tipo-operador-menu');
    const tipoOperadorResumen = document.getElementById('tipo-operador-resumen');
    const tipoOperadorOpciones = Array.from(document.querySelectorAll('.js-tipo-operador-opcion'));
    const syncTipoOperador = function () {
        const seleccionadas = tipoOperadorOpciones.filter(function (opcion) { return opcion.checked; });
        if (tipoOperadorHidden) {
            tipoOperadorHidden.value = seleccionadas
                .map(function (opcion) { return opcion.value; })
                .join(',');
        }
        if (!tipoOperadorResumen) {
            return;
        }
        const etiquetas = seleccionadas.map(function (opcion) {
            const label = document.querySelector('label[for="' + opcion.id + '"]');
            return label ? label.textContent.trim() : opcion.value;
        });
        if (etiquetas.length === 0) {
            tipoOperadorResumen.textContent = 'Sin definir';
        } else if (etiquetas.length <= 2) {
            tipoOperadorResumen.textContent = etiquetas.join(', ');
        } else {
            tipoOperadorResumen.textContent = etiquetas.slice(0, 2).join(', ') + ' +' + String(etiquetas.length - 2);
        }
    };
    const setTipoOperadorOpen = function (open) {
        if (!tipoOperadorMenu || !tipoOperadorToggle) {
            return;
        }
        tipoOperadorMenu.hidden = !open;
        tipoOperadorToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    tipoOperadorOpciones.forEach(function (opcion) {
        opcion.addEventListener('change', syncTipoOperador);
    });
    if (tipoOperadorToggle) {
        tipoOperadorToggle.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            setTipoOperadorOpen(!!tipoOperadorMenu && tipoOperadorMenu.hidden);
        });
    }
    if (tipoOperadorMenu) {
        tipoOperadorMenu.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    }
    document.addEventListener('click', function (event) {
        if (tipoOperadorBox && !tipoOperadorBox.contains(event.target)) {
            setTipoOperadorOpen(false);
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setTipoOperadorOpen(false);
        }
    });
    syncTipoOperador();

    const proyectosIniciales = <?= $proyectosJson ?>;
    const form = document.getElementById('operacion-estructurada-form');
    const buscador = document.getElementById('operacion-proyecto-buscar');
    const select = document.getElementById('operacion-proyecto-select');
    const verProyecto = document.getElementById('operacion-ver-proyecto');
    const crearProyecto = document.getElementById('operacion-crear-proyecto');
    const actualizarProyectos = document.getElementById('operacion-actualizar-proyectos');
    const estado = document.getElementById('operacion-proyectos-estado');
    const alertaSinProyectos = document.getElementById('operacion-sin-proyectos-alerta');
    const proyectoRapidoForm = document.getElementById('proyecto-rapido-form');
    const proyectoRapidoTipo = document.getElementById('proyecto-rapido-tipo');
    const proyectoRapidoTipoIngreso = document.getElementById('proyecto-rapido-tipo-ingreso');
    const proyectoRapidoError = document.getElementById('proyecto-rapido-error');
    const proyectoRapidoGuardar = document.getElementById('proyecto-rapido-guardar');
    const proyectoRapidoCompleto = document.getElementById('proyecto-rapido-form-completo');
    const proyectoRapidoEstado = document.getElementById('proyecto-rapido-estado');
    let proyectos = Array.isArray(proyectosIniciales) ? proyectosIniciales : [];

    if (!select || !verProyecto || !actualizarProyectos) {
        return;
    }

    const idsActuales = function () {
        return new Set(proyectos.map(function (proyecto) { return String(proyecto.id || ''); }).filter(Boolean));
    };
    let idsConocidos = idsActuales();

    const etiquetaProyecto = function (proyecto) {
        if (proyecto.etiqueta_selector) {
            return String(proyecto.etiqueta_selector);
        }
        const id = String(proyecto.id || '0').padStart(3, '0');
        const codigo = proyecto.codigo || ('PR-' + id);
        const nombre = proyecto.nombre || ('Proyecto ' + proyecto.id);
        const ubicacion = proyecto.ubicacion || proyecto.ciudad || proyecto.sector || '';
        return codigo + ' — ' + nombre + (ubicacion ? ' — ' + ubicacion : '');
    };

    const busquedaProyecto = function (proyecto) {
        return String(proyecto.busqueda_selector || [proyecto.codigo, proyecto.nombre, proyecto.ciudad, proyecto.sector, proyecto.ubicacion].join(' ')).toLowerCase();
    };

    const setEstado = function (mensaje, clase) {
        if (!estado) {
            return;
        }
        estado.className = 'small mt-1 ' + (clase || 'text-secondary');
        estado.textContent = mensaje || '';
    };

    const actualizarBotonVer = function () {
        const proyectoId = select.value;
        if (!proyectoId) {
            verProyecto.classList.add('disabled');
            verProyecto.setAttribute('aria-disabled', 'true');
            verProyecto.setAttribute('tabindex', '-1');
            verProyecto.setAttribute('href', '#');
            return;
        }
        const baseUrl = verProyecto.getAttribute('data-base-url') || 'index.php?ruta=proyectos-show';
        const separador = baseUrl.indexOf('?') === -1 ? '?' : '&';
        verProyecto.classList.remove('disabled');
        verProyecto.removeAttribute('aria-disabled');
        verProyecto.removeAttribute('tabindex');
        verProyecto.setAttribute('href', baseUrl + separador + 'id=' + encodeURIComponent(proyectoId));
    };

    const renderProyectos = function (valorSeleccionado) {
        const seleccionado = String(valorSeleccionado || select.value || select.getAttribute('data-selected') || '');
        if (buscador) {
            buscador.disabled = proyectos.length === 0;
        }
        if (alertaSinProyectos) {
            alertaSinProyectos.classList.toggle('d-none', proyectos.length > 0);
        }
        select.innerHTML = '';
        const opcionVacia = document.createElement('option');
        opcionVacia.value = '';
        opcionVacia.textContent = 'Seleccionar ficha base';
        select.appendChild(opcionVacia);

        proyectos.forEach(function (proyecto) {
            const id = String(proyecto.id || '');
            if (!id) {
                return;
            }
            const option = document.createElement('option');
            option.value = id;
            option.textContent = etiquetaProyecto(proyecto);
            option.setAttribute('data-search', busquedaProyecto(proyecto));
            select.appendChild(option);
        });

        if (seleccionado && proyectos.some(function (proyecto) { return String(proyecto.id || '') === seleccionado; })) {
            select.value = seleccionado;
        }
        actualizarBotonVer();
    };

    const agregarProyectoAlSelector = function (proyecto, seleccionar) {
        const id = String(proyecto && proyecto.id ? proyecto.id : '');
        if (!id) {
            return;
        }
        const index = proyectos.findIndex(function (item) { return String(item.id || '') === id; });
        if (index >= 0) {
            proyectos[index] = proyecto;
        } else {
            proyectos.push(proyecto);
        }
        idsConocidos = idsActuales();
        renderProyectos(seleccionar ? id : select.value);
        select.setCustomValidity('');
    };

    const filtrarProyectos = function () {
        const texto = (buscador ? buscador.value : '').trim().toLowerCase();
        Array.from(select.options).forEach(function (option) {
            if (!option.value) {
                option.hidden = false;
                return;
            }
            const busqueda = option.getAttribute('data-search') || option.textContent.toLowerCase();
            option.hidden = texto !== '' && busqueda.indexOf(texto) === -1;
        });
    };

    if (buscador) {
        buscador.addEventListener('input', filtrarProyectos);
    }

    select.addEventListener('change', function () {
        select.setCustomValidity(select.value ? '' : 'Debe seleccionar o crear una ficha base antes de guardar la operacion.');
        actualizarBotonVer();
    });

    select.addEventListener('invalid', function () {
        select.setCustomValidity('Debe seleccionar o crear una ficha base antes de guardar la operacion.');
    });

    if (form) {
        form.addEventListener('submit', function () {
            if (select.value) {
                select.setCustomValidity('');
            } else {
                select.setCustomValidity('Debe seleccionar o crear una ficha base antes de guardar la operacion.');
            }
        });
    }

    if (crearProyecto) {
        crearProyecto.addEventListener('click', function () {
            setEstado('Crea la ficha base sin salir de esta operacion.', 'text-secondary');
        });
    }

    const sincronizarTipoIngresoRapido = function () {
        if (!proyectoRapidoTipo || !proyectoRapidoTipoIngreso) {
            return;
        }
        const tipo = proyectoRapidoTipo.value;
        if (tipo === 'inmueble_para_renta' || tipo === 'edificio_renta' || tipo === 'construccion_para_operador') {
            proyectoRapidoTipoIngreso.value = 'renta_inmobiliaria';
            proyectoRapidoTipoIngreso.dataset.auto = 'renta';
        } else if (proyectoRapidoTipoIngreso.dataset.auto === 'renta') {
            proyectoRapidoTipoIngreso.value = 'mixto';
            proyectoRapidoTipoIngreso.dataset.auto = 'mixto';
        }
    };

    if (proyectoRapidoTipo) {
        proyectoRapidoTipo.addEventListener('change', sincronizarTipoIngresoRapido);
        sincronizarTipoIngresoRapido();
    }

    if (proyectoRapidoTipoIngreso) {
        proyectoRapidoTipoIngreso.addEventListener('change', function () {
            proyectoRapidoTipoIngreso.dataset.auto = 'manual';
        });
    }

    if (proyectoRapidoForm) {
        proyectoRapidoForm.addEventListener('submit', function (event) {
            event.preventDefault();
            if (proyectoRapidoError) {
                proyectoRapidoError.classList.add('d-none');
                proyectoRapidoError.textContent = '';
            }
            if (proyectoRapidoEstado) {
                proyectoRapidoEstado.className = 'small text-secondary align-self-center';
                proyectoRapidoEstado.textContent = 'Creando ficha base en borrador...';
            }
            if (proyectoRapidoGuardar) {
                proyectoRapidoGuardar.disabled = true;
            }

            fetch(proyectoRapidoForm.action, {
                method: 'POST',
                body: new FormData(proyectoRapidoForm),
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    return response.json().then(function (payload) {
                        if (!response.ok || !payload.ok) {
                            throw new Error(payload.mensaje || 'No fue posible crear la ficha base.');
                        }
                        return payload;
                    });
                })
                .then(function (payload) {
                    if (!payload.proyecto) {
                        throw new Error('El servidor no retorno la ficha base creada.');
                    }
                    agregarProyectoAlSelector(payload.proyecto, true);
                    filtrarProyectos();
                    actualizarBotonVer();
                    if (payload.url_editar && proyectoRapidoCompleto) {
                        proyectoRapidoCompleto.href = payload.url_editar;
                    }
                    setEstado('Ficha base creada, listado actualizado y seleccion automatica lista.', 'text-success');
                    if (proyectoRapidoEstado) {
                        proyectoRapidoEstado.className = 'small text-success align-self-center';
                        proyectoRapidoEstado.textContent = 'Ficha base creada en borrador. Puedes completar los datos luego.';
                    }
                    const modalEl = document.getElementById('proyectoRapidoModal');
                    if (window.bootstrap && modalEl) {
                        const modal = window.bootstrap.Modal.getInstance(modalEl) || new window.bootstrap.Modal(modalEl);
                        modal.hide();
                    }
                    proyectoRapidoForm.reset();
                    sincronizarTipoIngresoRapido();
                })
                .catch(function (error) {
                    if (proyectoRapidoError) {
                        proyectoRapidoError.classList.remove('d-none');
                        proyectoRapidoError.textContent = error.message || 'No fue posible crear la ficha base.';
                    }
                    if (proyectoRapidoEstado) {
                        proyectoRapidoEstado.className = 'small text-danger align-self-center';
                        proyectoRapidoEstado.textContent = 'Revisa los datos e intenta nuevamente.';
                    }
                })
                .finally(function () {
                    if (proyectoRapidoGuardar) {
                        proyectoRapidoGuardar.disabled = false;
                    }
                });
        });
    }

    actualizarProyectos.addEventListener('click', function () {
        const url = actualizarProyectos.getAttribute('data-url');
        if (!url) {
            return;
        }
        const seleccionAnterior = select.value;
        const idsAntes = new Set(idsConocidos);
        actualizarProyectos.disabled = true;
        setEstado('Actualizando listado de fichas base...', 'text-secondary');

        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('No fue posible consultar fichas base.');
                }
                return response.json();
            })
            .then(function (payload) {
                proyectos = Array.isArray(payload.proyectos) ? payload.proyectos : [];
                idsConocidos = idsActuales();

                const nuevos = proyectos
                    .map(function (proyecto) { return String(proyecto.id || ''); })
                    .filter(function (id) { return id && !idsAntes.has(id); });
                const seleccionado = nuevos.length > 0
                    ? nuevos.sort(function (a, b) { return Number(b) - Number(a); })[0]
                    : seleccionAnterior;

                renderProyectos(seleccionado);
                filtrarProyectos();

                if (nuevos.length > 0 && select.value) {
                    setEstado('Listado actualizado. Se selecciono automaticamente la ficha nueva.', 'text-success');
                } else if (proyectos.length === 0) {
                    setEstado('No existen fichas base disponibles. Cree primero una ficha del activo para vincularla a esta operacion.', 'text-warning');
                } else {
                    setEstado('Listado de fichas base actualizado.', 'text-success');
                }
            })
            .catch(function (error) {
                setEstado(error.message || 'No fue posible actualizar el listado de fichas base.', 'text-danger');
            })
            .finally(function () {
                actualizarProyectos.disabled = false;
            });
    });

    renderProyectos(select.value || select.getAttribute('data-selected'));
    select.setCustomValidity(select.value ? '' : 'Debe seleccionar o crear una ficha base antes de guardar la operacion.');
    filtrarProyectos();
});
</script>
