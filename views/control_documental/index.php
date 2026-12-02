<?php
$expSel = $expedienteSeleccionado ?? null;
$reportesData = $reportes ?? [];
$resumenRep = $reportesData['resumen'] ?? [];
$hojaActiva = (string)($hojaActiva ?? 'resumen');
$codeudoresPorCliente = is_array($codeudoresPorCliente ?? null) ? $codeudoresPorCliente : [];
$codeudoresPorClienteJson = json_encode($codeudoresPorCliente, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (!is_string($codeudoresPorClienteJson)) {
    $codeudoresPorClienteJson = '{}';
}

$firmaDigitalCfg = is_array($firmaDigitalCfg ?? null) ? $firmaDigitalCfg : [];
$firmaDigitalHabilitada = (bool)($firmaDigitalCfg['habilitada'] ?? false);
$proveedoresFirmaHabilitados = is_array($firmaDigitalCfg['proveedores_habilitados'] ?? null) ? $firmaDigitalCfg['proveedores_habilitados'] : [];
$proveedorFirmaDefault = (string)($firmaDigitalCfg['proveedor_default'] ?? 'signio');
$solicitudesFirmaPorDocumento = is_array($solicitudesFirmaPorDocumento ?? null) ? $solicitudesFirmaPorDocumento : [];
$tiposDocumentoFirmables = ['pagare', 'carta_instrucciones', 'contrato_base', 'otro'];
$tiposDocumento = is_array($tiposDocumento ?? null) ? $tiposDocumento : [];
$definicionesTiposDocumento = [
    'pagare' => 'Titulo valor que contiene promesa incondicional de pago de una suma determinada. Sirve como soporte ejecutivo de cobro conforme a la relacion obligacional.',
    'carta_instrucciones' => 'Documento que define reglas claras para diligenciar el pagare, especialmente cuando se firma en blanco. Delimita condiciones, montos y eventos de exigibilidad.',
    'cedula_firmante' => 'Soporte de identificacion del firmante para validar identidad, capacidad y trazabilidad del acto de suscripcion.',
    'certificado_existencia' => 'Prueba de existencia y representacion legal de persona juridica, con vigencia suficiente para acreditar facultades.',
    'autorizacion_firma' => 'Soporte interno o poder que acredita que quien firma esta facultado para obligar a la entidad (acta, poder o delegacion).',
    'contrato_base' => 'Negocio juridico principal que origina la obligacion (mutuo, contrato comercial u otro). Da causa y contexto al pagare.',
    'soporte_negocio' => 'Anexos que respaldan el origen economico de la obligacion (facturas, liquidaciones, certificaciones o acuerdos).',
    'evidencia_firma' => 'Prueba de suscripcion del documento: constancia de firma digital, biometria, IP, sello de tiempo o acta de firma.',
    'otro' => 'Documento complementario no tipificado, util para soporte operativo, juridico o de auditoria.',
];

$badgeEstadoFirma = static function (string $estado): string {
    return match ($estado) {
        'firmado' => 'success',
        'enviado', 'en_proceso' => 'warning text-dark',
        'rechazado', 'cancelado', 'error' => 'danger',
        default => 'secondary',
    };
};

$contadorSemaforo = ['rojo' => 0, 'amarillo' => 0, 'verde' => 0];
foreach (($expedientes ?? []) as $expTmp) {
    $sem = (string)($expTmp['semaforo'] ?? 'rojo');
    if (isset($contadorSemaforo[$sem])) {
        $contadorSemaforo[$sem]++;
    }
}

$badgeSemaforo = static function (string $semaforo): string {
    return match ($semaforo) {
        'verde' => 'success',
        'amarillo' => 'warning text-dark',
        default => 'danger',
    };
};

$badgeEstadoDocumento = static function (string $estado): string {
    return match ($estado) {
        'aprobado' => 'success',
        'en_revision' => 'info text-dark',
        'cargado' => 'warning text-dark',
        'rechazado', 'vencido' => 'danger',
        'reemplazado' => 'secondary',
        default => 'light text-dark',
    };
};

$paramsExp = $expSel ? ['expediente_id' => (int)$expSel['id']] : [];
$urlHoja = static function (string $hoja, array $extra = []) use ($paramsExp): string {
    return ruta_url('control-documental-pagare', array_merge(['hoja' => $hoja], $paramsExp, $extra));
};

$requiereExpediente = ['expediente', 'checklist', 'cargue', 'historial'];
$totalExpedientes = count($expedientes ?? []);
$creditoPrefillId = (int)($filtros['credito_id'] ?? 0);

$docsExpedienteActivos = [];
if ($expSel) {
    $docsExpedienteActivos = array_values(array_filter(
        ($documentosExpediente ?? []),
        static fn(array $doc): bool => (int)($doc['es_activo'] ?? 1) === 1
    ));
}
$totalDocsActivos = count($docsExpedienteActivos);
$faltantesExpediente = count((array)($expSel['integridad']['faltantes'] ?? []));
$pendientesExpediente = count((array)($expSel['integridad']['pendientes_revision'] ?? []));
$estadoActualExpediente = (string)($expSel['estado_expediente'] ?? '');
$estadoCierreBadge = match ($estadoActualExpediente) {
    'completo', 'custodiado', 'listo_para_cobro', 'cerrado' => 'success',
    'observado', 'cancelado' => 'danger',
    default => 'secondary',
};

$ctaFlujo = [
    'url' => $urlHoja('crear', $creditoPrefillId > 0 ? ['credito_id' => $creditoPrefillId] : []),
    'label' => 'Comenzar en Crear expediente',
    'hint' => 'Selecciona credito, completa datos del obligado y guarda.',
];
if ($expSel) {
    if ($totalDocsActivos <= 0) {
        $ctaFlujo = [
            'url' => $urlHoja('cargue'),
            'label' => 'Continuar con Cargue y revision',
            'hint' => 'Carga pagare, carta de instrucciones y documento base.',
        ];
    } elseif ($faltantesExpediente > 0 || $pendientesExpediente > 0) {
        $ctaFlujo = [
            'url' => $urlHoja('checklist'),
            'label' => 'Revisar checklist del expediente',
            'hint' => 'Valida faltantes y documentos pendientes de aprobacion.',
        ];
    } else {
        $ctaFlujo = [
            'url' => $urlHoja('expediente'),
            'label' => 'Cerrar estado del expediente',
            'hint' => 'Actualiza estado juridico/documental para cierre operativo.',
        ];
    }
}

$urlConfigPlantillas = ruta_url('config-creditos') . '#cfg-plantillas';
$urlCreditoOperacion = '';
if ($expSel && (int)($expSel['credito_id'] ?? 0) > 0) {
    $urlCreditoOperacion = ruta_url('credito-privado', [
        'hoja_credito' => 'operacion',
        'credito_id' => (int)$expSel['credito_id'],
    ]);
}

$tipoDocumentoSugerido = trim((string)($_GET['tipo_documento_sugerido'] ?? ''));
if (!isset($tiposDocumento[$tipoDocumentoSugerido])) {
    $tipoDocumentoSugerido = '';
    $prioridadSiguiente = ['pagare', 'carta_instrucciones', 'cedula_firmante', 'documento_base_asociado', 'certificado_existencia', 'autorizacion_firma'];
    foreach ($prioridadSiguiente as $tipoPendiente) {
        foreach (($checklist ?? []) as $itemChecklist) {
            if ((string)($itemChecklist['tipo_documento'] ?? '') !== $tipoPendiente) {
                continue;
            }
            if (empty($itemChecklist['es_obligatorio']) || !empty($itemChecklist['cumple'])) {
                continue;
            }
            if ($tipoPendiente === 'documento_base_asociado') {
                $tipoDocumentoSugerido = isset($tiposDocumento['contrato_base']) ? 'contrato_base' : 'soporte_negocio';
            } else {
                $tipoDocumentoSugerido = isset($tiposDocumento[$tipoPendiente]) ? $tipoPendiente : '';
            }
            break 2;
        }
    }

    if ($tipoDocumentoSugerido === '') {
        foreach (['evidencia_firma', 'contrato_base', 'soporte_negocio', 'otro'] as $tipoExtra) {
            if (!isset($tiposDocumento[$tipoExtra])) {
                continue;
            }
            $fila = null;
            foreach (($checklist ?? []) as $itemChecklist) {
                if ((string)($itemChecklist['tipo_documento'] ?? '') === $tipoExtra) {
                    $fila = $itemChecklist;
                    break;
                }
            }
            if ($fila !== null && empty($fila['cumple'])) {
                $tipoDocumentoSugerido = $tipoExtra;
                break;
            }
        }
    }

    if ($tipoDocumentoSugerido === '' && !empty($tiposDocumento)) {
        $tipoDocumentoSugerido = (string)array_key_first($tiposDocumento);
    }
}

$definicionSugeridaTipo = (string)($definicionesTiposDocumento[$tipoDocumentoSugerido] ?? 'Selecciona un tipo documental para ver su definicion academica.');
$mostrarAutoContinuar = ((string)($_GET['continuar_cargue'] ?? '') === '1');?>

<section class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="metric-card h-100">
            <p class="metric-title">Total expedientes</p>
            <h3 class="metric-value"><?= e((string)($resumenRep['total_expedientes'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-card h-100">
            <p class="metric-title">Semaforo rojo</p>
            <h3 class="metric-value text-danger"><?= e((string)$contadorSemaforo['rojo']) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-card h-100">
            <p class="metric-title">Pendientes revision</p>
            <h3 class="metric-value text-warning"><?= e((string)($resumenRep['total_pendientes_revision'] ?? 0)) ?></h3>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="metric-card h-100">
            <p class="metric-title">Listos para cobro</p>
            <h3 class="metric-value text-success"><?= e((string)($resumenRep['total_listos_cobro'] ?? 0)) ?></h3>
        </div>
    </div>
</section>

<section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-column flex-lg-row gap-3 justify-content-between align-items-lg-center mb-3">
            <div>
                <h2 class="h5 mb-1">Control documental por hojas</h2>
                <p class="text-secondary small mb-0">Cada hoja tiene una tarea puntual para evitar congestionar la pantalla.</p>
            </div>
            <form method="GET" action="index.php" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="ruta" value="control-documental-pagare">
                <input type="hidden" name="hoja" value="<?= e($hojaActiva) ?>">
                <label class="small text-secondary mb-0" for="expediente_selector">Expediente:</label>
                <select class="form-select form-select-sm" id="expediente_selector" name="expediente_id" onchange="this.form.submit()" style="min-width: 280px;">
                    <option value="">Selecciona expediente</option>
                    <?php foreach (($expedientes ?? []) as $exp): ?>
                        <option value="<?= e((string)$exp['id']) ?>" <?= ($expSel && (int)$expSel['id'] === (int)$exp['id']) ? 'selected' : '' ?>>
                            #<?= e((string)$exp['id']) ?> - <?= e((string)$exp['nombre_obligado']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <ul class="nav nav-pills flex-wrap gap-2">
            <?php
            $hojasMenu = [
                'resumen' => '1. Resumen y filtros',
                'crear' => '2. Crear expediente',
                'expediente' => '3. Datos del expediente',
                'checklist' => '4. Checklist',
                'cargue' => '5. Cargue y revision',
                'historial' => '6. Historial',
                'reportes' => '7. Reportes',
            ];
            ?>
            <?php foreach ($hojasMenu as $clave => $etiqueta): ?>
                <?php $disabled = in_array($clave, $requiereExpediente, true) && !$expSel; ?>
                <li class="nav-item">
                    <?php if ($disabled): ?>
                        <span class="nav-link disabled"><?= e($etiqueta) ?></span>
                    <?php else: ?>
                        <a class="nav-link <?= $hojaActiva === $clave ? 'active' : '' ?>" href="<?= e($urlHoja($clave)) ?>"><?= e($etiqueta) ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="control-doc-flow mt-3">
            <div class="d-flex flex-column flex-lg-row gap-2 justify-content-between align-items-lg-center">
                <div>
                    <p class="small text-primary fw-semibold mb-1">Control de flujo documental</p>
                    <p class="small text-secondary mb-0">Empieza en crear expediente y avanza por checklist hasta dejar el estado listo para cobro.</p>
                </div>
                <a class="btn btn-sm btn-primary" href="<?= e((string)$ctaFlujo['url']) ?>">
                    <i class="bi bi-play-circle"></i> <?= e((string)$ctaFlujo['label']) ?>
                </a>
            </div>
            <p class="small text-secondary mb-0 mt-2"><?= e((string)$ctaFlujo['hint']) ?></p>

            <div class="row g-2 mt-1">
                <div class="col-12 col-md-6 col-xl-2">
                    <div class="control-doc-step h-100">
                        <p class="small text-secondary mb-1">1. Crear expediente</p>
                        <span class="badge text-bg-<?= e($totalExpedientes > 0 ? 'success' : 'secondary') ?>"><?= e($totalExpedientes > 0 ? 'Listo' : 'Pendiente') ?></span>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <div class="control-doc-step h-100">
                        <p class="small text-secondary mb-1">2. Datos del expediente</p>
                        <span class="badge text-bg-<?= e($expSel ? 'success' : 'secondary') ?>"><?= e($expSel ? 'Listo' : 'Sin expediente') ?></span>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-2">
                    <div class="control-doc-step h-100">
                        <p class="small text-secondary mb-1">3. Cargue documental</p>
                        <span class="badge text-bg-<?= e($totalDocsActivos > 0 ? 'success' : 'warning') ?>"><?= e($totalDocsActivos > 0 ? 'Con soporte' : 'Por cargar') ?></span>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="control-doc-step h-100">
                        <p class="small text-secondary mb-1">4. Checklist y revision</p>
                        <?php
                        $badgeChecklist = 'secondary';
                        $textoChecklist = 'Sin expediente';
                        if ($expSel) {
                            if ($faltantesExpediente === 0 && $pendientesExpediente === 0) {
                                $badgeChecklist = 'success';
                                $textoChecklist = 'Validado';
                            } else {
                                $badgeChecklist = 'warning text-dark';
                                $textoChecklist = 'Por validar';
                            }
                        }
                        ?>
                        <span class="badge text-bg-<?= e($badgeChecklist) ?>"><?= e($textoChecklist) ?></span>
                    </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="control-doc-step h-100">
                        <p class="small text-secondary mb-1">5. Estado y cierre</p>
                        <span class="badge text-bg-<?= e($expSel ? $estadoCierreBadge : 'secondary') ?>">
                            <?= e($expSel ? str_replace('_', ' ', ucfirst($estadoActualExpediente ?: 'borrador')) : 'Sin estado') ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($expSel && !empty($expSel['integridad']['alertas'])): ?>
    <div class="alert alert-warning small">
        <strong>Alertas del expediente #<?= e((string)$expSel['id']) ?>:</strong>
        <ul class="mb-0 mt-1">
            <?php foreach (($expSel['integridad']['alertas'] ?? []) as $al): ?>
                <li><?= e((string)$al) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($hojaActiva === 'resumen'): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">Resumen de expedientes</h3>
        <p class="small text-secondary mb-0">Consulta y filtra antes de entrar al detalle.</p>
    </div>
    <div class="card-body px-4 pb-4">
        <form method="GET" action="index.php" class="row g-2 mb-3">
            <input type="hidden" name="ruta" value="control-documental-pagare">
            <input type="hidden" name="hoja" value="resumen">

            <div class="col-6 col-md-3">
                <select class="form-select" name="filtro_rapido">
                    <option value="">Filtro rapido</option>
                    <?php foreach (['pendientes', 'incompletos', 'observados', 'completos', 'listos_para_cobro', 'cancelados'] as $f): ?>
                        <option value="<?= e($f) ?>" <?= (($filtros['filtro_rapido'] ?? '') === $f) ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($f))) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select" name="semaforo">
                    <option value="">Semaforo</option>
                    <?php foreach (['rojo', 'amarillo', 'verde'] as $s): ?>
                        <option value="<?= e($s) ?>" <?= (($filtros['semaforo'] ?? '') === $s) ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select" name="estado">
                    <option value="">Estado expediente</option>
                    <?php foreach (($estadosExpediente ?? []) as $k => $v): ?>
                        <option value="<?= e($k) ?>" <?= (($filtros['estado'] ?? '') === $k) ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select class="form-select" name="estado_juridico">
                    <option value="">Estado juridico</option>
                    <?php foreach (($estadosJuridicos ?? []) as $k => $v): ?>
                        <option value="<?= e($k) ?>" <?= (($filtros['estado_juridico'] ?? '') === $k) ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 d-grid d-md-flex justify-content-md-end gap-2">
                <button class="btn btn-outline-primary" type="submit">Aplicar filtros</button>
                <a class="btn btn-outline-secondary" href="<?= e(ruta_url('control-documental-pagare', ['hoja' => 'resumen'])) ?>">Limpiar</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Obligado</th>
                        <th>Estado</th>
                        <th>Juridico</th>
                        <th>Semaforo</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($expedientes)): ?>
                        <?php foreach ($expedientes as $exp): ?>
                            <tr>
                                <td>#<?= e((string)$exp['id']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e((string)$exp['nombre_obligado']) ?></div>
                                    <small class="text-secondary">Credito #<?= e((string)$exp['credito_id']) ?></small>
                                </td>
                                <td><span class="badge text-bg-light text-dark"><?= e(str_replace('_', ' ', ucfirst((string)$exp['estado_expediente']))) ?></span></td>
                                <td><span class="badge text-bg-light text-dark"><?= e(str_replace('_', ' ', ucfirst((string)$exp['estado_juridico']))) ?></span></td>
                                <td><span class="badge text-bg-<?= e($badgeSemaforo((string)($exp['semaforo'] ?? 'rojo'))) ?>"><?= e(ucfirst((string)($exp['semaforo'] ?? 'rojo'))) ?></span></td>
                                <td class="text-end">
                                    <a class="btn btn-outline-primary btn-sm" href="<?= e(ruta_url('control-documental-pagare', ['hoja' => 'expediente', 'expediente_id' => (int)$exp['id']])) ?>">Abrir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-secondary">No hay expedientes con esos filtros.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>
<?php if ($hojaActiva === 'crear'): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">Crear expediente de pagare</h3>
        <p class="small text-secondary mb-0">Registro juridico-documental con trazabilidad y custodia.</p>
    </div>
    <div class="card-body px-4 pb-4">
        <form method="POST" action="<?= e(ruta_url('control-documental-pagare', ['hoja' => 'crear'])) ?>" class="row g-2 js-form-dinamica" id="form-crear-expediente" data-codeudores-cliente="<?= e($codeudoresPorClienteJson) ?>" data-ui-dinamica="1" data-loading-message="Creando expediente documental..." data-confirm-text="Se creara un nuevo expediente documental para este credito. Deseas continuar?" data-confirm-title="Crear expediente">
            <?= input_csrf() ?>
            <input type="hidden" name="accion_documental" value="crear_expediente">

            <div class="col-12">
                <div class="control-doc-start p-3 rounded border bg-light-subtle d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
                    <div>
                        <strong>Empieza aqui:</strong> selecciona el credito y completa obligado + firmante para crear el expediente.
                    </div>
                    <span class="badge text-bg-warning" id="badge-flujo-crear-expediente">Pendiente de datos minimos</span>
                </div>
                <p class="small text-secondary mb-0 mt-2" id="texto-flujo-crear-expediente">Aun faltan datos minimos para enviar el formulario.</p>
            </div>

            <div class="col-md-6">
                <label class="form-label">Credito asociado</label>
                <select class="form-select" name="credito_id" id="credito_id_crear" required>
                    <option value="">Selecciona</option>
                    <?php foreach (($creditos ?? []) as $cr): ?>
                        <option value="<?= e((string)$cr['id']) ?>" <?= ((int)$creditoPrefillId === (int)$cr['id']) ? 'selected' : '' ?>
                            data-cliente="<?= e((string)$cr['cliente_nombre']) ?>"
                            data-cliente-id="<?= e((string)($cr['cliente_id'] ?? 0)) ?>"
                            data-identificacion="<?= e((string)$cr['identificacion']) ?>"
                            data-contrato="<?= e((string)($cr['contrato_id'] ?? '')) ?>"
                        >
                            #<?= e((string)$cr['id']) ?> - <?= e((string)$cr['cliente_nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Tipo operacion</label>
                <input type="text" class="form-control" name="tipo_operacion" value="credito_privado" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Negocio ID</label>
                <input type="text" class="form-control" name="negocio_id" placeholder="NEG-001">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contrato ID</label>
                <input type="text" class="form-control" name="contrato_id" id="contrato_id_crear" placeholder="CONT-001">
            </div>

            <div class="col-md-6">
                <label class="form-label">Tipo obligado</label>
                <select class="form-select" name="tipo_obligado" id="tipo_obligado_crear">
                    <option value="natural">Natural</option>
                    <option value="juridica">Juridica</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Beneficiario</label>
                <input type="text" class="form-control" name="nombre_beneficiario" value="Inversiones Inmobiliarias SAS" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Nombre obligado</label>
                <input type="text" class="form-control" name="nombre_obligado" id="nombre_obligado_crear" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Identificacion obligado</label>
                <input type="text" class="form-control" name="identificacion_obligado" id="identificacion_obligado_crear" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Firmante pagare</label>
                <input type="text" class="form-control" name="firmante_nombre" id="firmante_nombre_crear" required>
                <small class="text-secondary">Si no hay firmante distinto, usa el mismo obligado principal.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label">ID firmante</label>
                <input type="text" class="form-control" name="firmante_identificacion" id="firmante_identificacion_crear" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Obligado contrato</label>
                <input type="text" class="form-control" name="obligado_contrato_nombre" id="obligado_contrato_nombre_crear">
            </div>
            <div class="col-md-6">
                <label class="form-label">ID obligado contrato</label>
                <input type="text" class="form-control" name="obligado_contrato_identificacion" id="obligado_contrato_identificacion_crear">
            </div>

            <div class="col-12">
                <label class="form-label">Codeudor (opcional)</label>
                <select class="form-select" id="codeudor_selector_crear">
                    <option value="">Sin codeudor</option>
                </select>
                <small class="text-secondary">El listado depende del cliente titular seleccionado en el credito.</small>
            </div>
            <div class="col-md-6">
                <label class="form-label">Nombre codeudor (opcional)</label>
                <input type="text" class="form-control" name="codeudor_nombre" id="codeudor_nombre_crear" placeholder="Selecciona un codeudor" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label">ID codeudor (opcional)</label>
                <input type="text" class="form-control" name="codeudor_identificacion" id="codeudor_identificacion_crear" placeholder="Identificacion codeudor/avalista" readonly>
            </div>

            <div class="col-md-6">
                <label class="form-label">Fecha suscripcion</label>
                <input type="date" class="form-control" name="fecha_suscripcion">
            </div>
            <div class="col-md-6">
                <label class="form-label">Fecha vencimiento</label>
                <input type="date" class="form-control" name="fecha_vencimiento">
            </div>

            <div class="col-md-6">
                <label class="form-label">Monto base</label>
                <input type="text" class="form-control js-moneda" name="monto_base" value="0">
            </div>
            <div class="col-md-6">
                <label class="form-label">Monto maximo autorizado</label>
                <input type="text" class="form-control js-moneda" name="monto_maximo_autorizado" value="0">
            </div>

            <div class="col-md-6">
                <label class="form-label">Estado expediente</label>
                <select class="form-select" name="estado_expediente">
                    <?php foreach (($estadosExpediente ?? []) as $clave => $label): ?>
                        <option value="<?= e($clave) ?>" <?= $clave === 'borrador' ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Estado juridico</label>
                <select class="form-select" name="estado_juridico">
                    <?php foreach (($estadosJuridicos ?? []) as $clave => $label): ?>
                        <option value="<?= e($clave) ?>" <?= $clave === 'pendiente' ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Responsable custodia</label>
                <input type="text" class="form-control" name="responsable_custodia">
            </div>
            <div class="col-md-6">
                <label class="form-label">Ubicacion original</label>
                <input type="text" class="form-control" name="ubicacion_original" placeholder="Archivador / caja / carpeta">
            </div>

            <div class="col-12 form-check mt-2 ms-1">
                <input class="form-check-input" type="checkbox" name="archivo_original_registrado" id="archivo_original_registrado_crear" value="1">
                <label class="form-check-label" for="archivo_original_registrado_crear">Original fisico registrado</label><div class="small text-secondary">Marca esta casilla cuando el documento original esta bajo custodia y con ubicacion fisica definida.</div>
            </div>

            <div class="col-12">
                <label class="form-label">Observaciones</label>
                <textarea class="form-control" name="observaciones" rows="2"></textarea>
            </div>

            <div class="col-12 d-grid d-md-flex justify-content-md-end gap-2 mt-3">
                <a class="btn btn-outline-secondary" href="<?= e($urlHoja('resumen')) ?>">Volver</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-folder-plus"></i> Crear expediente
                </button>
            </div>
        </form>
    </div>
</section>
<?php endif; ?>

<?php if (in_array($hojaActiva, ['expediente', 'checklist', 'cargue', 'historial'], true) && !$expSel): ?>
    <div class="alert alert-info d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <span>Selecciona un expediente en el selector superior para continuar.</span>
        <a class="btn btn-sm btn-primary" href="<?= e($urlHoja('crear', $creditoPrefillId > 0 ? ['credito_id' => $creditoPrefillId] : [])) ?>">
            <i class="bi bi-play-circle"></i> Ir a Crear expediente
        </a>
    </div>
<?php endif; ?>
<?php if ($hojaActiva === 'expediente' && $expSel): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4 d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div>
            <h3 class="h6 mb-1">Datos del expediente #<?= e((string)$expSel['id']) ?></h3>
            <p class="small text-secondary mb-0">Credito #<?= e((string)$expSel['credito_id']) ?> - <?= e((string)$expSel['nombre_obligado']) ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge text-bg-light text-dark">Estado: <?= e(str_replace('_', ' ', ucfirst((string)$expSel['estado_expediente']))) ?></span>
            <span class="badge text-bg-light text-dark">Juridico: <?= e(str_replace('_', ' ', ucfirst((string)$expSel['estado_juridico']))) ?></span>
            <span class="badge text-bg-<?= e($badgeSemaforo((string)($expSel['integridad']['semaforo'] ?? 'rojo'))) ?>">
                Semaforo <?= e(ucfirst((string)($expSel['integridad']['semaforo'] ?? 'rojo'))) ?>
            </span>
        </div>
    </div>
    <div class="card-body px-4 pb-4">
        <form method="POST" action="<?= e($urlHoja('expediente')) ?>" class="row g-2 mb-3 js-form-dinamica" data-ui-dinamica="1" data-loading-message="Guardando datos del expediente...">
            <?= input_csrf() ?>
            <input type="hidden" name="accion_documental" value="actualizar_expediente">
            <input type="hidden" name="expediente_id" value="<?= e((string)$expSel['id']) ?>">
            <input type="hidden" name="tipo_operacion" value="<?= e((string)$expSel['tipo_operacion']) ?>">
            <input type="hidden" name="negocio_id" value="<?= e((string)($expSel['negocio_id'] ?? '')) ?>">
            <input type="hidden" name="contrato_id" value="<?= e((string)($expSel['contrato_id'] ?? '')) ?>">

            <div class="col-md-6"><label class="form-label">Nombre obligado</label><input class="form-control" name="nombre_obligado" value="<?= e((string)$expSel['nombre_obligado']) ?>"></div>
            <div class="col-md-6"><label class="form-label">ID obligado</label><input class="form-control" name="identificacion_obligado" value="<?= e((string)$expSel['identificacion_obligado']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Firmante</label><input class="form-control" name="firmante_nombre" value="<?= e((string)$expSel['firmante_nombre']) ?>"></div>
            <div class="col-md-6"><label class="form-label">ID firmante</label><input class="form-control" name="firmante_identificacion" value="<?= e((string)$expSel['firmante_identificacion']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Codeudor (opcional)</label><input class="form-control" name="codeudor_nombre" value="<?= e((string)($expSel['codeudor_nombre'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">ID codeudor (opcional)</label><input class="form-control" name="codeudor_identificacion" value="<?= e((string)($expSel['codeudor_identificacion'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Responsable custodia</label><input class="form-control" name="responsable_custodia" value="<?= e((string)($expSel['responsable_custodia'] ?? '')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Ubicacion original</label><input class="form-control" name="ubicacion_original" value="<?= e((string)($expSel['ubicacion_original'] ?? '')) ?>"></div>

            <div class="col-12 form-check ms-1 mt-2">
                <input class="form-check-input" type="checkbox" name="archivo_original_registrado" id="archivo_original_registrado_editar" value="1" <?= ((int)($expSel['archivo_original_registrado'] ?? 0) === 1) ? 'checked' : '' ?>>
                <label class="form-check-label" for="archivo_original_registrado_editar">Original fisico registrado</label><div class="small text-secondary">Indica que el original esta custodiado fisicamente y no solo en digital.</div>
            </div>

            <div class="col-12"><label class="form-label">Observaciones</label><textarea class="form-control" name="observaciones" rows="2"><?= e((string)($expSel['observaciones'] ?? '')) ?></textarea></div>
            <div class="col-12 d-grid d-md-flex justify-content-md-end">
                <button class="btn btn-outline-primary" type="submit">Guardar expediente</button>
            </div>
        </form>

        <hr>

        <form method="POST" action="<?= e($urlHoja('expediente')) ?>" class="row g-2 js-form-dinamica" data-ui-dinamica="1" data-loading-message="Actualizando estado del expediente..." data-confirm-text="Vas a cambiar el estado del expediente. Deseas continuar?" data-confirm-title="Actualizar estado expediente">
            <?= input_csrf() ?>
            <input type="hidden" name="accion_documental" value="cambiar_estado_expediente">
            <input type="hidden" name="expediente_id" value="<?= e((string)$expSel['id']) ?>">
            <div class="col-md-8">
                <label class="form-label">Cambiar estado expediente</label>
                <select class="form-select" name="estado_expediente_nuevo">
                    <?php foreach (($estadosExpediente ?? []) as $k => $v): ?>
                        <option value="<?= e($k) ?>" <?= ((string)$expSel['estado_expediente'] === $k) ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-grid">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-outline-dark" type="submit">Actualizar estado</button>
            </div>
        </form>
    </div>
</section>
<?php endif; ?>

<?php if ($hojaActiva === 'checklist' && $expSel): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">Checklist documental</h3>
        <p class="small text-secondary mb-0">Expediente #<?= e((string)$expSel['id']) ?> - control de integridad por documento.</p>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Documento</th>
                        <th>Obligatorio</th>
                        <th>Estado</th>
                        <th>Fecha cargue</th>
                        <th>Cargado por</th>
                        <th>Revisor</th>
                        <th>Aprobador</th>
                        <th>Vigencia hasta</th>
                        <th>Observacion</th>
                        <th>Version</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($checklist ?? []) as $item): ?>
                        <tr>
                            <td><?= e((string)$item['etiqueta']) ?></td>
                            <td><?= !empty($item['es_obligatorio']) ? '<span class="badge text-bg-danger">Si</span>' : '<span class="badge text-bg-light text-dark">No</span>' ?></td>
                            <td><span class="badge text-bg-<?= e($badgeEstadoDocumento((string)($item['estado_documento'] ?? 'pendiente'))) ?>"><?= e(ucfirst((string)($item['estado_documento'] ?? 'pendiente'))) ?></span></td>
                            <td><?= e(fecha_legible((string)($item['fecha_cargue'] ?? ''))) ?></td>
                            <td><?= e((string)($item['nombre_usuario_cargue'] ?? '-')) ?></td>
                            <td><?= e((string)($item['nombre_usuario_revision'] ?? '-')) ?></td>
                            <td><?= e((string)($item['nombre_usuario_aprobacion'] ?? '-')) ?></td>
                            <td><?= e(fecha_legible((string)($item['vigencia_hasta'] ?? ''))) ?></td>
                            <td><?= e((string)($item['observacion_revision'] ?? '-')) ?></td>
                            <td><?= e((string)($item['version'] ?? '-')) ?></td>
                            <td>
                                <?php if (!empty($item['documento_id'])): ?>
                                    <a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= e(ruta_url('descargar-documento-expediente', ['documento_id' => (int)$item['documento_id'], 'inline' => 1])) ?>">Ver</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>
<?php if ($hojaActiva === 'cargue' && $expSel): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">Cargue y revision documental</h3>
        <p class="small text-secondary mb-0">Gestion de versiones y estado de cada soporte del expediente #<?= e((string)$expSel['id']) ?>.</p>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="alert alert-info border small mb-3">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-2">
                <div>
                    <strong>Guia rapida:</strong>
                    1) Los textos diligenciables (pagare, carta, mutuo, certificado) se editan en <strong>Configuracion &gt; Plantillas legales</strong>.
                    2) Los documentos prellenados se generan en <strong>Credito &gt; Operacion y documentos &gt; Motor documental</strong>.
                    3) En esta hoja se cargan los archivos ya firmados y su evidencia.
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e($urlConfigPlantillas) ?>">Plantillas</a>
                    <?php if ($urlCreditoOperacion !== ''): ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?= e($urlCreditoOperacion) ?>">Motor documental</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!$firmaDigitalHabilitada): ?>
            <div class="alert alert-warning border small mb-3">
                Firma digital deshabilitada. Activa y configura proveedores en <a class="fw-semibold" href="<?= e(ruta_url('config-creditos')) ?>#cfg-firma">Config creditos > Firma digital</a>.
            </div>
        <?php elseif (empty($proveedoresFirmaHabilitados)): ?>
            <div class="alert alert-warning border small mb-3">
                Firma digital activa, pero sin proveedores habilitados. Marca al menos uno (Signio o Signatures) en Configuracion.
            </div>
        <?php else: ?>
            <div class="alert alert-success border small mb-3">
                Firma digital operativa. El analista puede elegir proveedor por documento y sincronizar estado.
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e($urlHoja('cargue')) ?>" enctype="multipart/form-data" class="row g-2 mb-4 js-form-dinamica" data-ui-dinamica="1" data-loading-message="Cargando documento al expediente..." data-confirm-text="Se registrara una nueva version documental en el expediente. Deseas continuar?" data-confirm-title="Cargar documento">
            <?= input_csrf() ?>
            <input type="hidden" name="accion_documental" value="cargar_documento">
            <input type="hidden" name="expediente_id" value="<?= e((string)$expSel['id']) ?>">

            <div class="col-md-6">
                <label class="form-label">Tipo documento</label>
                <select class="form-select" id="tipo_documento_cargue" name="tipo_documento" data-auto-continuar="<?= $mostrarAutoContinuar ? '1' : '0' ?>" required>
                    <?php foreach (($tiposDocumento ?? []) as $k => $v): ?>
                        <?php $defTipo = (string)($definicionesTiposDocumento[$k] ?? 'Documento del expediente documental.'); ?>
                        <option value="<?= e($k) ?>" data-definicion="<?= e($defTipo) ?>" <?= ($tipoDocumentoSugerido === (string)$k) ? 'selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Siguiente sugerido para continuar: <strong id="tipo_documento_sugerido_label"><?= e((string)($tiposDocumento[$tipoDocumentoSugerido] ?? '-')) ?></strong></div>
            </div>

            <div class="col-12">
                <div class="border rounded p-2 bg-light-subtle">
                    <p class="small text-primary fw-semibold mb-1">Explicacion academica del documento seleccionado</p>
                    <p class="small mb-0" id="tipo_documento_definicion_texto"><?= e($definicionSugeridaTipo) ?></p>
                </div>
            </div>

            <div class="col-12">
                <details class="border rounded p-2">
                    <summary class="small fw-semibold">Ver glosario academico de tipos documentales</summary>
                    <div class="small text-secondary mt-2">
                        <?php foreach (($tiposDocumento ?? []) as $k => $v): ?>
                            <p class="mb-1"><strong><?= e($v) ?>:</strong> <?= e((string)($definicionesTiposDocumento[$k] ?? 'Documento del expediente documental.')) ?></p>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
            <div class="col-md-6">
                <label class="form-label">Archivo</label>
                <input type="file" class="form-control" name="archivo_documental" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Vigencia desde</label>
                <input type="date" class="form-control" name="vigencia_desde">
            </div>
            <div class="col-md-6">
                <label class="form-label">Vigencia hasta</label>
                <input type="date" class="form-control" name="vigencia_hasta">
            </div>
            <div class="col-12">
                <label class="form-label">Observacion de cargue</label>
                <input type="text" class="form-control" name="observacion_cargue" placeholder="Notas de version o soporte">
            </div>
            <div class="col-12 d-grid d-md-flex justify-content-md-end">
                <button class="btn btn-primary" type="submit">Cargar documento</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Archivo</th>
                        <th>Estado</th>
                        <th>Version</th>
                        <th>Revision</th>
                        <th>Firma digital</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($documentosExpediente ?? []) as $doc): ?>
                        <tr>
                            <td><?= e((string)($tiposDocumento[$doc['tipo_documento']] ?? $doc['tipo_documento'])) ?></td>
                            <td><a target="_blank" href="<?= e(ruta_url('descargar-documento-expediente', ['documento_id' => (int)$doc['id'], 'inline' => 1])) ?>"><?= e((string)$doc['nombre_archivo']) ?></a></td>
                            <td><span class="badge text-bg-<?= e($badgeEstadoDocumento((string)$doc['estado_documento'])) ?>"><?= e((string)$doc['estado_documento']) ?></span></td>
                            <td><?= e((string)$doc['version']) ?></td>
                            <td>
                                <form method="POST" action="<?= e($urlHoja('cargue')) ?>" class="d-flex gap-1 flex-wrap js-form-dinamica" data-ui-dinamica="1" data-loading-message="Guardando revision documental...">
                                    <?= input_csrf() ?>
                                    <input type="hidden" name="accion_documental" value="revisar_documento">
                                    <input type="hidden" name="documento_id" value="<?= e((string)$doc['id']) ?>">
                                    <select class="form-select form-select-sm" name="estado_documento_revision">
                                        <?php foreach (($estadosDocumento ?? []) as $edk => $edv): ?>
                                            <?php if (in_array($edk, ['en_revision', 'aprobado', 'rechazado', 'vencido'], true)): ?>
                                                <option value="<?= e($edk) ?>" <?= ((string)$doc['estado_documento'] === $edk) ? 'selected' : '' ?>><?= e($edv) ?></option>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </select>
                                    <input class="form-control form-control-sm" name="observacion_revision" placeholder="Obs">
                                    <button class="btn btn-sm btn-outline-dark" type="submit">OK</button>
                                </form>
                            </td>
                            <td>
                                <?php
                                $docIdFirma = (int)($doc['id'] ?? 0);
                                $solFirma = $solicitudesFirmaPorDocumento[$docIdFirma] ?? null;
                                $tipoDoc = (string)($doc['tipo_documento'] ?? '');
                                $permiteFirmaDigital = in_array($tipoDoc, $tiposDocumentoFirmables, true);
                                ?>
                                <?php if (!$permiteFirmaDigital): ?>
                                    <span class="text-secondary small">No aplica</span>
                                <?php elseif (!$firmaDigitalHabilitada || empty($proveedoresFirmaHabilitados)): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(ruta_url('config-creditos')) ?>#cfg-firma">Configurar</a>
                                <?php else: ?>
                                    <?php $estadoFirma = (string)($solFirma['estado_solicitud'] ?? 'pendiente'); ?>
                                    <div class="d-flex flex-column gap-1" style="min-width: 220px;">
                                        <span class="badge text-bg-<?= e($badgeEstadoFirma($estadoFirma)) ?> align-self-start"><?= e(str_replace('_', ' ', ucfirst($estadoFirma))) ?></span>

                                        <?php if (!empty($solFirma['sign_url'])): ?>
                                            <a class="btn btn-sm btn-outline-success" target="_blank" href="<?= e((string)$solFirma['sign_url']) ?>">Abrir enlace</a>
                                        <?php endif; ?>

                                        <form method="POST" action="<?= e($urlHoja('cargue')) ?>" class="d-flex gap-1 flex-wrap js-form-dinamica" data-ui-dinamica="1" data-loading-message="Enviando a firma digital..." data-confirm-text="Se enviara este documento al proveedor de firma digital. Deseas continuar?" data-confirm-title="Enviar a firma digital">
                                            <?= input_csrf() ?>
                                            <input type="hidden" name="accion_documental" value="enviar_firma_digital">
                                            <input type="hidden" name="expediente_id" value="<?= e((string)$expSel['id']) ?>">
                                            <input type="hidden" name="documento_id" value="<?= e((string)$doc['id']) ?>">
                                            <select class="form-select form-select-sm" name="proveedor_firma" required>
                                                <?php foreach ($proveedoresFirmaHabilitados as $pk => $pv): ?>
                                                    <option value="<?= e((string)$pk) ?>" <?= ($proveedorFirmaDefault === (string)$pk) ? 'selected' : '' ?>><?= e((string)($pv['label'] ?? $pk)) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-outline-primary" type="submit">Enviar</button>
                                        </form>

                                        <?php if (!empty($solFirma) && !empty($solFirma['external_id'])): ?>
                                            <form method="POST" action="<?= e($urlHoja('cargue')) ?>" class="d-flex gap-1 flex-wrap js-form-dinamica" data-ui-dinamica="1" data-loading-message="Consultando estado de firma digital...">
                                                <?= input_csrf() ?>
                                                <input type="hidden" name="accion_documental" value="sincronizar_firma_digital">
                                                <input type="hidden" name="solicitud_firma_id" value="<?= e((string)$solFirma['id']) ?>">
                                                <button class="btn btn-sm btn-outline-dark" type="submit">Actualizar estado</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($hojaActiva === 'historial' && $expSel): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">Historial de auditoria</h3>
        <p class="small text-secondary mb-0">Linea de tiempo del expediente #<?= e((string)$expSel['id']) ?>.</p>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Evento</th>
                        <th>Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($historialExpediente)): ?>
                        <?php foreach ($historialExpediente as $ev): ?>
                            <tr>
                                <td><?= e(fecha_legible((string)substr((string)$ev['created_at'], 0, 10))) ?></td>
                                <td><?= e((string)($ev['usuario_nombre'] ?? 'Sistema')) ?></td>
                                <td><?= e(str_replace('_', ' ', ucfirst((string)$ev['tipo_evento']))) ?></td>
                                <td><?= e((string)$ev['detalle']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center text-secondary">Sin eventos de auditoria.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($hojaActiva === 'reportes'): ?>
<section class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-0 pt-4 px-4">
        <h3 class="h6 mb-1">Reportes documentales</h3>
        <p class="small text-secondary mb-0">Incompletos, sin carta, pendientes de revision, listos para cobro y vigencias.</p>
    </div>
    <div class="card-body px-4 pb-4">
        <div class="row g-2 mb-3">
            <div class="col-md-4"><div class="p-2 rounded border bg-light-subtle small">Incompletos: <strong><?= e((string)count($reportesData['incompletos'] ?? [])) ?></strong></div></div>
            <div class="col-md-4"><div class="p-2 rounded border bg-light-subtle small">Sin carta instrucciones: <strong><?= e((string)count($reportesData['sin_carta'] ?? [])) ?></strong></div></div>
            <div class="col-md-4"><div class="p-2 rounded border bg-light-subtle small">Vencidos/proximos: <strong><?= e((string)count($reportesData['vencidos_proximos'] ?? [])) ?></strong></div></div>
        </div>

        <h4 class="h6">Documentos pendientes por revisar</h4>
        <div class="table-responsive mb-3">
            <table class="table table-sm align-middle">
                <thead><tr><th>Expediente</th><th>Cliente</th><th>Tipo</th><th>Fecha</th><th>Estado</th></tr></thead>
                <tbody>
                    <?php foreach (array_slice(($reportesData['pendientes_revision'] ?? []), 0, 12) as $rp): ?>
                        <tr>
                            <td>#<?= e((string)$rp['expediente_pagare_id']) ?></td>
                            <td><?= e((string)($rp['cliente_nombre'] ?? '-')) ?></td>
                            <td><?= e((string)($tiposDocumento[$rp['tipo_documento']] ?? $rp['tipo_documento'])) ?></td>
                            <td><?= e(fecha_legible((string)$rp['fecha_cargue'])) ?></td>
                            <td><span class="badge text-bg-<?= e($badgeEstadoDocumento((string)$rp['estado_documento'])) ?>"><?= e((string)$rp['estado_documento']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h4 class="h6">Trazabilidad por usuario</h4>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>Usuario</th><th>Email</th><th>Eventos</th><th>Ultimo</th></tr></thead>
                <tbody>
                    <?php foreach (($reportesData['trazabilidad_usuario'] ?? []) as $tr): ?>
                        <tr>
                            <td><?= e((string)($tr['nombre'] ?? 'Sistema')) ?></td>
                            <td><?= e((string)($tr['email'] ?? '-')) ?></td>
                            <td><?= e((string)$tr['total_eventos']) ?></td>
                            <td><?= e(fecha_legible((string)substr((string)$tr['ultimo_evento'], 0, 10))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>











