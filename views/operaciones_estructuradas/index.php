<?php
$operaciones = is_array($operaciones ?? null) ? $operaciones : [];
$proyectos = is_array($proyectos ?? null) ? $proyectos : [];
$catalogosOperacion = is_array($catalogosOperacion ?? null) ? $catalogosOperacion : [];
$estadosOperacion = is_array($estadosOperacion ?? null) ? $estadosOperacion : [];
$filtrosOperacion = is_array($filtrosOperacion ?? null) ? $filtrosOperacion : [];
$etiquetasTipoOperacion = is_array($etiquetasTipoOperacion ?? null) ? $etiquetasTipoOperacion : [];
$etiquetasTipoOperador = is_array($etiquetasTipoOperador ?? null) ? $etiquetasTipoOperador : [];

$opcionesCatalogo = static function (string $codigo) use ($catalogosOperacion): array {
    $bloque = $catalogosOperacion[$codigo] ?? null;
    return is_array($bloque['opciones'] ?? null) ? $bloque['opciones'] : [];
};
$tipoOperacionOpciones = $opcionesCatalogo('tipo_operacion');
$tipoOperadorOpciones = $opcionesCatalogo('tipo_operador');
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
$extenderOpciones = static function (array $opciones, array $permitidas): array {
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
$tipoOperadorOpciones = $extenderOpciones($tipoOperadorOpciones, $perfilesOperadorPermitidos);
$etiquetasTipoOperador = $etiquetasTipoOperador + $perfilesOperadorPermitidos;
$etiquetasTipoOperacion['aporte_recuperable_arrendamiento'] = 'Arrendar con recuperacion de inversion';
$etiquetasTipoOperacion['adecuacion_compensada'] = 'Adecuar con compensacion / meses de gracia';
$etiquetasTipoOperacion['canon_fijo_variable'] = 'Arrendar con canon fijo + variable';
$etiquetasTipoOperacion['mixto'] = 'Por definir / combinado';

$etiqueta = static function (?string $codigo, array $mapa): string {
    $codigo = (string)$codigo;
    return $mapa[$codigo] ?? ($codigo !== '' ? $codigo : '-');
};
$etiquetasMultiples = static function (?string $valor, array $mapa): string {
    $codigos = array_values(array_filter(array_map('trim', preg_split('/[,|]+/', (string)$valor) ?: []), static fn(string $item): bool => $item !== ''));
    if ($codigos === []) {
        return '-';
    }
    return implode(', ', array_map(static fn(string $codigo): string => $mapa[$codigo] ?? $codigo, $codigos));
};
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1">Centro de Operaciones</h2>
            <p class="text-secondary mb-0">Ruta unica para decidir si el activo se arrienda, vende, compra, mejora, opera o se arrienda con opcion de compra.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('proyectos')) ?>">
                <i class="bi bi-kanban"></i> Portafolio
            </a>
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas-config')) ?>">
                <i class="bi bi-gear"></i> Configuracion
            </a>
            <a class="btn btn-primary" href="<?= e(ruta_url('operaciones-estructuradas-form')) ?>">
                <i class="bi bi-plus-circle"></i> Nueva operacion
            </a>
        </div>
    </div>
</section>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="get" action="index.php" class="row g-3 align-items-end">
            <input type="hidden" name="ruta" value="operaciones-estructuradas">
            <div class="col-md-4 col-lg-3">
                <label class="form-label">Activo base</label>
                <select class="form-select" name="proyecto_id">
                    <option value="0">Todos</option>
                    <?php foreach ($proyectos as $proyecto): ?>
                        <?php $idProyecto = (int)($proyecto['id'] ?? 0); ?>
                        <option value="<?= e((string)$idProyecto) ?>" <?= $idProyecto === (int)($filtrosOperacion['proyecto_id'] ?? 0) ? 'selected' : '' ?>>
                            <?= e((string)($proyecto['nombre'] ?? ('Proyecto ' . $idProyecto))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label class="form-label">Que vamos a hacer</label>
                <select class="form-select" name="tipo_operacion">
                    <option value="">Todos</option>
                    <?php foreach ($tipoOperacionOpciones as $opcion): ?>
                        <?php $codigo = (string)($opcion['codigo'] ?? ''); ?>
                        <option value="<?= e($codigo) ?>" <?= $codigo === (string)($filtrosOperacion['tipo_operacion'] ?? '') ? 'selected' : '' ?>><?= e((string)($opcion['etiqueta'] ?? $codigo)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label class="form-label">Arrendatario / operador</label>
                <select class="form-select" name="tipo_operador">
                    <option value="">Todos</option>
                    <?php foreach ($tipoOperadorOpciones as $opcion): ?>
                        <?php $codigo = (string)($opcion['codigo'] ?? ''); ?>
                        <option value="<?= e($codigo) ?>" <?= $codigo === (string)($filtrosOperacion['tipo_operador'] ?? '') ? 'selected' : '' ?>><?= e((string)($opcion['etiqueta'] ?? $codigo)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-2">
                <label class="form-label">Estado</label>
                <select class="form-select" name="estado">
                    <option value="">Todos</option>
                    <?php foreach ($estadosOperacion as $codigo => $nombre): ?>
                        <option value="<?= e((string)$codigo) ?>" <?= (string)$codigo === (string)($filtrosOperacion['estado'] ?? '') ? 'selected' : '' ?>><?= e((string)$nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 col-lg-1">
                <label class="form-label">Desde</label>
                <input class="form-control" type="date" name="fecha_desde" value="<?= e((string)($filtrosOperacion['fecha_desde'] ?? '')) ?>">
            </div>
            <div class="col-md-4 col-lg-1">
                <label class="form-label">Hasta</label>
                <input class="form-control" type="date" name="fecha_hasta" value="<?= e((string)($filtrosOperacion['fecha_hasta'] ?? '')) ?>">
            </div>
            <div class="col-md-4 col-lg-1 d-grid">
                <button class="btn btn-outline-primary" type="submit">Filtrar</button>
            </div>
        </form>
    </div>
</section>

<section class="card shadow-sm border-0">
    <div class="card-body">
        <?php if ($operaciones === []): ?>
            <div class="alert alert-info mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>No hay operaciones registradas. La seccion Participantes aparece dentro del detalle de una operacion; crea primero una operacion para vincular propietario, operador y demas roles.</span>
                <a class="btn btn-primary" href="<?= e(ruta_url('operaciones-estructuradas-form')) ?>"><i class="bi bi-plus-circle"></i> Crear operacion</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Codigo</th>
                        <th>Nombre de la operacion</th>
                        <th>Activo base</th>
                        <th>Que vamos a hacer</th>
                        <th>Arrendatario / operador</th>
                        <th>Estado</th>
                        <th>Fecha de negociacion</th>
                        <th>Duracion contractual</th>
                        <th>Ultima actualizacion</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($operaciones as $item): ?>
                        <?php $id = (int)($item['id'] ?? 0); ?>
                        <tr>
                            <td>
                                <a class="text-decoration-none" href="<?= e(ruta_url('operaciones-estructuradas-show', ['id' => $id])) ?>">
                                    <code><?= e((string)($item['codigo'] ?? '')) ?></code>
                                </a>
                            </td>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="<?= e(ruta_url('operaciones-estructuradas-show', ['id' => $id])) ?>">
                                    <?= e((string)($item['nombre'] ?? '')) ?>
                                </a>
                                <div class="small text-secondary">Abrir ruta: resumen, activo base, actores, propuesta, WACC, negociacion y decision</div>
                            </td>
                            <td><?= e((string)($item['proyecto_nombre'] ?? '')) ?></td>
                            <td><?= e($etiqueta($item['tipo_operacion'] ?? '', $etiquetasTipoOperacion)) ?></td>
                            <td><?= e($etiquetasMultiples($item['tipo_operador'] ?? '', $etiquetasTipoOperador)) ?></td>
                            <td><?= e((string)($estadosOperacion[$item['estado'] ?? ''] ?? ($item['estado'] ?? '-'))) ?></td>
                            <td><?= e(fecha_legible($item['fecha_inicio_negociacion'] ?? null)) ?></td>
                            <td><?= ((int)($item['duracion_contractual_meses'] ?? 0) > 0) ? e((string)((int)$item['duracion_contractual_meses']) . ' meses') : '-' ?></td>
                            <td><?= e(fecha_legible($item['updated_at'] ?? null)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
