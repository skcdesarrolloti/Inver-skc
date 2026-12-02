<?php
$operacion = is_array($operacion ?? null) ? $operacion : [];
$proyecto = is_array($proyecto ?? null) ? $proyecto : [];
$participantes = is_array($participantes ?? null) ? $participantes : [];
$tabActiva = (string)($tabActiva ?? 'resumen');
$estadosOperacion = is_array($estadosOperacion ?? null) ? $estadosOperacion : [];
$tiposPersona = is_array($tiposPersona ?? null) ? $tiposPersona : [];
$estadosParticipante = is_array($estadosParticipante ?? null) ? $estadosParticipante : [];
$etiquetasTipoOperacion = is_array($etiquetasTipoOperacion ?? null) ? $etiquetasTipoOperacion : [];
$etiquetasTipoOperador = is_array($etiquetasTipoOperador ?? null) ? $etiquetasTipoOperador : [];
$etiquetasRolesParticipante = is_array($etiquetasRolesParticipante ?? null) ? $etiquetasRolesParticipante : [];
$financiacion = is_array($financiacion ?? null) ? $financiacion : [];
$financiacionHistorial = is_array($financiacionHistorial ?? null) ? $financiacionHistorial : [];
$financiacionProyecto = is_array($financiacionProyecto ?? null) ? $financiacionProyecto : [];
$estadosValidacionFinanciacion = is_array($estadosValidacionFinanciacion ?? null) ? $estadosValidacionFinanciacion : [];
$modeloOperador = is_array($modeloOperador ?? null) ? $modeloOperador : [];
$modeloOperadorEscenarios = is_array($modeloOperadorEscenarios ?? null) ? $modeloOperadorEscenarios : [];
$modeloOperadorHistorial = is_array($modeloOperadorHistorial ?? null) ? $modeloOperadorHistorial : [];
$unidadesCapacidadOperador = is_array($unidadesCapacidadOperador ?? null) ? $unidadesCapacidadOperador : [];
$alcancesTarifaOperador = is_array($alcancesTarifaOperador ?? null) ? $alcancesTarifaOperador : [];
$nivelesConfianzaOperador = is_array($nivelesConfianzaOperador ?? null) ? $nivelesConfianzaOperador : [];
$estadosValidacionOperador = is_array($estadosValidacionOperador ?? null) ? $estadosValidacionOperador : [];
$totalFuentesConfirmadas = (float)($totalFuentesConfirmadas ?? 0);
$tienePropietarioPrincipal = (bool)($tienePropietarioPrincipal ?? false);
$tieneOperadorPrincipal = (bool)($tieneOperadorPrincipal ?? false);
$id = (int)($operacion['id'] ?? 0);
$proyectoId = (int)($operacion['proyecto_id'] ?? 0);
$tipoOperacion = (string)($operacion['tipo_operacion'] ?? '');
$tipoOperador = (string)($operacion['tipo_operador'] ?? '');
$estado = (string)($operacion['estado'] ?? '');
$urlProyecto = ruta_url('proyectos-edit', ['id' => $proyectoId, 'operacion_id' => $id]);
$urlAgregarParticipante = ruta_url('operaciones-estructuradas-participante-form', ['operacion_id' => $id]);
$fmtSiNo = static fn(mixed $valor): string => (int)$valor === 1 ? 'Si' : 'No';
$fmtMoneda = static fn(mixed $valor): string => '$ ' . number_format((float)$valor, 0, ',', '.');
$etiquetasTipoOperador = $etiquetasTipoOperador + [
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
$etiquetasMultiples = static function (?string $valor, array $mapa): string {
    $codigos = array_values(array_filter(array_map('trim', preg_split('/[,|]+/', (string)$valor) ?: []), static fn(string $item): bool => $item !== ''));
    if ($codigos === []) {
        return '-';
    }
    return implode(', ', array_map(static fn(string $codigo): string => $mapa[$codigo] ?? $codigo, $codigos));
};
$capitulosProyecto = [
    'cap1' => '1. Datos generales',
    'cap2' => '2. Urbanistico',
    'cap3' => '3. Terreno',
    'cap4' => '4. Programa',
    'cap5' => '5. Costos directos',
    'cap6' => '6. Costos indirectos',
    'cap7' => '7. Costos financieros',
    'cap8' => '8. Otros costos',
    'cap9' => '9. Ingresos',
    'cap10' => '10. Cronograma',
    'cap11' => '11. Velocidad',
    'cap12' => '12. Variables',
    'cap13' => '13. Resultados',
    'cap14' => '14. Riesgos',
];
$tabsOperacion = [
    'resumen' => '1. Resumen',
    'participantes' => '2. Actores',
    'proyecto' => '3. Activo base',
    'propuesta' => '4. Propuesta',
    'financiacion' => '5. Costos y afectaciones',
    'wacc' => '6. WACC y tasas',
    'modelo-operador' => '7. Flujos',
    'negociacion' => '8. Negociacion',
    'decision' => '9. Decision',
    'administracion' => '10. Administracion',
];
?>

<section class="card shadow-sm border-0 mb-4">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h2 class="h5 mb-1"><?= e((string)($operacion['nombre'] ?? 'Operacion estructurada')) ?></h2>
            <p class="text-secondary mb-0">Codigo <code><?= e((string)($operacion['codigo'] ?? '')) ?></code></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-edit', ['id' => $id])) ?>">
                <i class="bi bi-pencil-square"></i> Editar operacion
            </a>
            <a class="btn btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas')) ?>"><i class="bi bi-arrow-left"></i> Volver al listado</a>
        </div>
    </div>
</section>

<div class="bg-white border-bottom mb-4 py-2 position-sticky top-0" style="z-index: 1020;">
<ul class="nav nav-tabs flex-nowrap overflow-auto">
    <?php foreach ($tabsOperacion as $tabCodigo => $tabEtiqueta): ?>
        <li class="nav-item">
            <a class="nav-link <?= $tabActiva === $tabCodigo ? 'active' : '' ?>" href="<?= e(ruta_url('operaciones-estructuradas-show', ['id' => $id, 'tab' => $tabCodigo])) ?>"><?= e($tabEtiqueta) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
</div>

<?php if (!$tienePropietarioPrincipal || (!$tieneOperadorPrincipal && $estado !== 'borrador')): ?>
    <div class="alert alert-warning">
        <?php if (!$tienePropietarioPrincipal): ?>
            <div>Esta operacion aun no tiene propietario principal activo.</div>
        <?php endif; ?>
        <?php if (!$tieneOperadorPrincipal && $estado !== 'borrador'): ?>
            <div>Antes de pasar o mantenerse en negociacion debe existir un operador principal activo.</div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.bootstrap) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (element) {
            new window.bootstrap.Tooltip(element);
        });
    }
});
</script>

<?php if ($tabActiva === 'propuesta'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h3 class="h6 mb-1">Propuesta</h3>
                    <p class="text-secondary mb-0">Aqui se debe registrar la oferta del arrendatario o comprador: canon, opcion de compra, plazo, gracia, indexacion y condiciones especiales.</p>
                </div>
                <a class="btn btn-outline-primary" href="<?= e(ruta_url('valoracion-propuestas', ['operacion_id' => $id])) ?>">
                    <i class="bi bi-clipboard2-data"></i> Trabajar valoracion
                </a>
            </div>
            <div class="alert alert-info mb-0">La valoracion se abre desde esta operacion y conserva el vinculo en el borrador. La migracion formal de datos se hara despues de identificar el registro exacto.</div>
        </div>
    </section>
<?php elseif ($tabActiva === 'financiacion'): ?>
    <div class="alert alert-info">Esta etapa queda como base para la matriz de costos y afectaciones. Conserva la financiacion existente mientras incorporamos predial, intereses, levantamiento de afectaciones, adecuaciones y responsables por actor.</div>
    <?php require __DIR__ . '/financiacion_tab.php'; ?>
<?php elseif ($tabActiva === 'wacc'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <h3 class="h6 mb-2">WACC y tasas</h3>
            <p class="text-secondary mb-3">Aqui definiremos tasas separadas para propietario y arrendatario/comprador. Cada actor puede tener deuda, patrimonio, impuestos, riesgo, iliquidez y estructura de capital distinta.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h4 class="h6">Propietario</h4>
                        <p class="text-secondary small mb-0">Tasa para traer a valor presente el flujo del dueno: canon, meses de gracia, costos asumidos, venta futura, valorizacion y riesgos del inmueble.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h4 class="h6">Arrendatario / comprador</h4>
                        <p class="text-secondary small mb-0">Tasa para traer a valor presente su inversion: adecuaciones, canon, ahorro por gracia, opcion de compra, operacion del negocio y costo de oportunidad.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php elseif ($tabActiva === 'modelo-operador'): ?>
    <div class="alert alert-info">Esta etapa queda reservada para flujos por perspectiva. Conserva el modelo del operador existente mientras separamos propietario, arrendatario y escenario conjunto.</div>
    <?php require __DIR__ . '/modelo_operador_tab.php'; ?>
<?php elseif ($tabActiva === 'negociacion'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <h3 class="h6 mb-2">Negociacion</h3>
            <p class="text-secondary mb-0">Aqui se compararan propuesta recibida, contrapropuesta y puntos de intercambio: meses de gracia, adecuaciones, opcion de compra, garantias, incremento del canon y reparto de costos.</p>
        </div>
    </section>
<?php elseif ($tabActiva === 'decision'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <h3 class="h6 mb-2">Decision</h3>
            <p class="text-secondary mb-0">Aqui quedara la lectura ejecutiva: conviene aceptar, ajustar o rechazar, con VPN por actor, riesgos principales y condiciones minimas para cierre.</p>
        </div>
    </section>
<?php elseif ($tabActiva === 'administracion'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <div class="mb-4">
                <h3 class="h6 mb-1">Administracion de la operacion</h3>
                <p class="text-secondary mb-0">Acciones operativas separadas del flujo de analisis para no interrumpir la secuencia.</p>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h4 class="h6">Editar datos base</h4>
                        <p class="text-secondary small">Modifica nombre, tipo, operador, estado, fechas y datos generales de la operacion.</p>
                        <a class="btn btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-edit', ['id' => $id])) ?>"><i class="bi bi-pencil"></i> Editar operacion</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h4 class="h6">Duplicar operacion</h4>
                        <p class="text-secondary small">Crea una copia para analizar una variante sin alterar esta operacion.</p>
                        <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-duplicar')) ?>">
                            <?= input_csrf() ?>
                            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
                            <button class="btn btn-outline-success" type="submit">Duplicar</button>
                        </form>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <h4 class="h6">Archivar</h4>
                        <p class="text-secondary small">Retira la operacion del flujo activo sin borrar sus datos registrados.</p>
                        <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-archivar')) ?>" onsubmit="return confirm('Se archivara esta operacion. Deseas continuar?');">
                            <?= input_csrf() ?>
                            <input type="hidden" name="id" value="<?= e((string)$id) ?>">
                            <button class="btn btn-outline-danger" type="submit">Archivar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php elseif ($tabActiva === 'proyecto'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h3 class="h6 mb-1">Activo base: <?= e((string)($operacion['proyecto_nombre'] ?? ($proyecto['nombre'] ?? 'Ficha base'))) ?></h3>
                    <p class="text-secondary mb-0">La ficha conserva la informacion del inmueble o activo. En operaciones como Casa Crespo se completan solo los capitulos que aplican: inmueble, mejoras, costos, ingresos, variables y riesgos.</p>
                </div>
                <?php if ($proyectoId > 0): ?>
                    <a class="btn btn-primary" href="<?= e($urlProyecto) ?>"><i class="bi bi-folder2-open"></i> Abrir ficha base</a>
                <?php endif; ?>
            </div>
            <?php if ($proyectoId <= 0): ?>
                <div class="alert alert-warning mb-0">Esta operacion no tiene activo o ficha base vinculada.</div>
            <?php else: ?>
                <div class="row g-2">
                    <?php foreach ($capitulosProyecto as $capituloId => $capituloNombre): ?>
                        <div class="col-sm-6 col-lg-3">
                            <a class="btn btn-outline-primary w-100 text-start" href="<?= e(ruta_url('proyectos-edit', ['id' => $proyectoId, 'capitulo_proyecto' => $capituloId, 'operacion_id' => $id]) . '#' . $capituloId) ?>">
                                <?= e($capituloNombre) ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php elseif ($tabActiva === 'participantes'): ?>
    <section class="card shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h3 class="h6 mb-1">Actores</h3>
                    <p class="text-secondary mb-0">Propietario, arrendatario, comprador, operador y otros terceros vinculados a la operacion.</p>
                </div>
                <a class="btn btn-primary" href="<?= e($urlAgregarParticipante) ?>"><i class="bi bi-person-plus"></i> Agregar participante</a>
            </div>
            <?php if ($participantes === []): ?>
                <div class="alert alert-info mb-0">Aun no hay participantes vinculados a esta operacion.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Nombre o razon social</th>
                            <th>Tipo de persona</th>
                            <th>Documento</th>
                            <th>Rol</th>
                            <th>Principal</th>
                            <th>Participacion conjunta</th>
                            <th class="text-end">Porcentaje</th>
                            <th>Correo</th>
                            <th>Telefono</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($participantes as $participante): ?>
                            <?php $participanteId = (int)($participante['id'] ?? 0); ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold mb-2"><?= e((string)($participante['nombre_razon_social'] ?? '')) ?></div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-participante-show', ['id' => $participanteId])) ?>">Ver</a>
                                        <a class="btn btn-sm btn-primary" href="<?= e(ruta_url('operaciones-estructuradas-participante-edit', ['id' => $participanteId])) ?>">Editar</a>
                                        <?php if ((string)($participante['estado'] ?? '') === 'activo'): ?>
                                            <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-participante-inactivar')) ?>" onsubmit="return confirm('Se inactivara este participante. Deseas continuar?');">
                                                <?= input_csrf() ?>
                                                <input type="hidden" name="id" value="<?= e((string)$participanteId) ?>">
                                                <input type="hidden" name="operacion_id" value="<?= e((string)$id) ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Inactivar</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><?= e((string)($tiposPersona[$participante['tipo_persona'] ?? ''] ?? ($participante['tipo_persona'] ?? ''))) ?></td>
                                <td><?= e(trim((string)($participante['tipo_documento'] ?? '') . ' ' . (string)($participante['numero_documento'] ?? ''))) ?></td>
                                <td><?= e((string)($etiquetasRolesParticipante[$participante['rol'] ?? ''] ?? ($participante['rol'] ?? ''))) ?></td>
                                <td><?= e($fmtSiNo($participante['es_principal'] ?? 0)) ?></td>
                                <td><?= e($fmtSiNo($participante['participacion_conjunta'] ?? 0)) ?></td>
                                <td class="text-end"><?= e(number_format((float)($participante['porcentaje_participacion'] ?? 0), 2, ',', '.')) ?>%</td>
                                <td><?= e((string)($participante['correo'] ?? '')) ?></td>
                                <td><?= e((string)($participante['telefono'] ?? '')) ?></td>
                                <td><?= e((string)($estadosParticipante[$participante['estado'] ?? ''] ?? ($participante['estado'] ?? ''))) ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                                        <a class="btn btn-sm btn-outline-primary" href="<?= e(ruta_url('operaciones-estructuradas-participante-show', ['id' => $participanteId])) ?>">Ver</a>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= e(ruta_url('operaciones-estructuradas-participante-edit', ['id' => $participanteId])) ?>">Editar</a>
                                        <?php if ((string)($participante['estado'] ?? '') === 'activo'): ?>
                                            <form method="post" action="<?= e(ruta_url('operaciones-estructuradas-participante-inactivar')) ?>" onsubmit="return confirm('Se inactivara este participante. Deseas continuar?');">
                                                <?= input_csrf() ?>
                                                <input type="hidden" name="id" value="<?= e((string)$participanteId) ?>">
                                                <input type="hidden" name="operacion_id" value="<?= e((string)$id) ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Inactivar</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <section class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h3 class="h6 mb-3">Resumen</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Codigo</dt>
                        <dd class="col-sm-7"><code><?= e((string)($operacion['codigo'] ?? '')) ?></code></dd>
                        <dt class="col-sm-5">Nombre</dt>
                        <dd class="col-sm-7"><?= e((string)($operacion['nombre'] ?? '')) ?></dd>
                        <dt class="col-sm-5">Activo base</dt>
                        <dd class="col-sm-7"><?= e((string)($operacion['proyecto_nombre'] ?? '')) ?></dd>
                        <dt class="col-sm-5">Que vamos a hacer</dt>
                        <dd class="col-sm-7"><?= e((string)($etiquetasTipoOperacion[$tipoOperacion] ?? $tipoOperacion)) ?></dd>
                        <dt class="col-sm-5">Arrendatario / operador</dt>
                        <dd class="col-sm-7"><?= e($etiquetasMultiples($tipoOperador, $etiquetasTipoOperador)) ?></dd>
                        <dt class="col-sm-5">Uso previsto</dt>
                        <dd class="col-sm-7"><?= e((string)($operacion['uso_previsto'] ?? '-')) ?></dd>
                        <dt class="col-sm-5">Estado</dt>
                        <dd class="col-sm-7"><?= e((string)($estadosOperacion[$estado] ?? $estado)) ?></dd>
                        <dt class="col-sm-5">Moneda</dt>
                        <dd class="col-sm-7"><?= e((string)($operacion['moneda'] ?? 'COP')) ?></dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h3 class="h6 mb-3">Fechas y plazo</h3>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Inicio negociacion</dt>
                        <dd class="col-sm-7"><?= e(fecha_legible($operacion['fecha_inicio_negociacion'] ?? null)) ?></dd>
                        <dt class="col-sm-5">Entrega estimada</dt>
                        <dd class="col-sm-7"><?= e(fecha_legible($operacion['fecha_estimada_entrega'] ?? null)) ?></dd>
                        <dt class="col-sm-5">Duracion contractual</dt>
                        <dd class="col-sm-7"><?= ((int)($operacion['duracion_contractual_meses'] ?? 0) > 0) ? e((string)((int)$operacion['duracion_contractual_meses']) . ' meses') : '-' ?></dd>
                        <dt class="col-sm-5">Actualizada</dt>
                        <dd class="col-sm-7"><?= e(fecha_legible($operacion['updated_at'] ?? null)) ?></dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h3 class="h6 mb-3">Descripcion general</h3>
                    <p class="text-secondary mb-3"><?= nl2br(e((string)($operacion['descripcion'] ?? ''))) ?: 'Sin descripcion.' ?></p>
                    <h3 class="h6 mb-3">Objetivo</h3>
                    <p class="text-secondary mb-3"><?= nl2br(e((string)($operacion['objetivo_operacion'] ?? ''))) ?: 'Sin objetivo registrado.' ?></p>
                    <h3 class="h6 mb-3">Observaciones</h3>
                    <p class="text-secondary mb-0"><?= nl2br(e((string)($operacion['observaciones'] ?? ''))) ?: 'Sin observaciones.' ?></p>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>
