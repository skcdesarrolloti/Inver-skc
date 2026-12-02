<?php
$d = $datosConfiguracion ?? [];
$checkedChecklist = ((string)($d['cotizacion_incluir_checklist_doc'] ?? '1') === '1');
$modoConfig = strtolower(trim((string)($modoConfiguracion ?? 'general')));
if (!in_array($modoConfig, ['general', 'creditos', 'patrimonial'], true)) {
    $modoConfig = 'general';
}
$rutaFormularioConfig = (string)($rutaFormularioConfiguracion ?? 'configuracion');
$mostrarCreditos = in_array($modoConfig, ['general', 'creditos'], true);
$mostrarPatrimonial = in_array($modoConfig, ['general', 'patrimonial'], true);
$mostrarFirma = $mostrarCreditos;
$tituloConfig = match ($modoConfig) {
    'creditos' => 'Config creditos (Capital)',
    'patrimonial' => 'Config patrimonial',
    default => 'Configuracion modular del sistema',
};
$descripcionConfig = match ($modoConfig) {
    'creditos' => 'URL dedicada para parametros de credito, plantillas, catalogos y firma digital.',
    'patrimonial' => 'URL dedicada para variables del modelo patrimonial (sin mezclar con creditos).',
    default => 'Cada bloque pertenece a un modulo independiente para evitar mezcla operativa.',
};

$labelConAyuda = static function (string $for, string $label, string $ayuda = ''): string {
    $html = '<label class="form-label d-flex align-items-center gap-2" for="' . e($for) . '">';
    $html .= '<span>' . e($label) . '</span>';
    if ($ayuda !== '') {
        $html .= '<button type="button" class="btn btn-sm btn-link p-0 text-secondary config-help-btn" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="' . e($ayuda) . '">';
        $html .= '<i class="bi bi-question-circle"></i>';
        $html .= '</button>';
    }
    $html .= '</label>';
    return $html;
};
?>

<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm config-shell" id="configuracion-form-shell">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h2 class="h5 mb-1"><?= e($tituloConfig) ?></h2>
                <p class="small text-secondary mb-0"><?= e($descripcionConfig) ?></p>
            </div>
            <div class="card-body px-4 pb-4">
                <form method="POST" action="<?= e(ruta_url($rutaFormularioConfig)) ?>" class="row g-3 js-form-dinamica" data-ui-dinamica="1" data-loading-message="Guardando configuracion del sistema..." data-confirm-text="Se ejecutara la accion seleccionada de configuracion. Deseas continuar?" data-confirm-title="Guardar configuracion">
                    <?= input_csrf() ?>
                    <input type="hidden" name="modo_configuracion" value="<?= e($modoConfig) ?>">

                    <div class="col-12">
                        <div class="config-quick-nav d-flex flex-wrap gap-2">
                            <?php if ($mostrarCreditos): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary js-config-nav-btn" data-target="cfg-empresa">1. Empresa</button>
                                <button type="button" class="btn btn-sm btn-outline-primary js-config-nav-btn" data-target="cfg-cotizacion">2. Config creditos (cotizacion)</button>
                                <button type="button" class="btn btn-sm btn-outline-primary js-config-nav-btn" data-target="cfg-plantillas">3. Plantillas creditos</button>
                                <button type="button" class="btn btn-sm btn-outline-primary js-config-nav-btn" data-target="cfg-catalogos">4. Catalogos creditos</button>
                            <?php endif; ?>
                            <?php if ($mostrarPatrimonial): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary js-config-nav-btn" data-target="cfg-patrimonial">5. Config patrimonial</button>
                            <?php endif; ?>
                            <?php if ($mostrarFirma): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary js-config-nav-btn" data-target="cfg-firma">6. Firma digital</button>
                            <?php endif; ?>
                        </div>
                        <p class="small text-secondary mb-0 mt-2">Tip: usa los botones para navegar por bloque y evita editar todo junto en una sola pantalla.</p>
                    </div>

                    <?php if ($mostrarCreditos): ?>
                    <div class="col-12">
                        <div class="card border config-section-card" id="cfg-empresa">
                            <div class="card-header bg-white border-0 pb-0">
                                <h3 class="h6 mb-1">1. Datos comerciales de la empresa</h3>
                                <p class="small text-secondary mb-0">Estos datos van en encabezado de cotizacion y documentos contractuales.</p>
                            </div>
                            <div class="card-body pt-3">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <?= $labelConAyuda('empresa_nombre', 'Nombre comercial', 'Nombre que vera el cliente en cotizacion y PDF.') ?>
                                        <input type="text" class="form-control" id="empresa_nombre" name="empresa_nombre" value="<?= e((string)($d['empresa_nombre'] ?? '')) ?>" required>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <?= $labelConAyuda('empresa_nit', 'NIT', 'Identificacion tributaria para encabezados.') ?>
                                        <input type="text" class="form-control" id="empresa_nit" name="empresa_nit" value="<?= e((string)($d['empresa_nit'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <?= $labelConAyuda('ciudad', 'Ciudad', 'Ciudad de emision de la cotizacion y certificados.') ?>
                                        <input type="text" class="form-control" id="ciudad" name="ciudad" value="<?= e((string)($d['ciudad'] ?? 'Bogota D.C.')) ?>">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <?= $labelConAyuda('representante_legal', 'Representante legal', 'Se usa cuando aplique firma o referencia institucional.') ?>
                                        <input type="text" class="form-control" id="representante_legal" name="representante_legal" value="<?= e((string)($d['representante_legal'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <?= $labelConAyuda('empresa_direccion', 'Direccion comercial', 'Direccion visible para contacto y formalizacion.') ?>
                                        <input type="text" class="form-control" id="empresa_direccion" name="empresa_direccion" value="<?= e((string)($d['empresa_direccion'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <?= $labelConAyuda('empresa_telefono', 'Telefono comercial', 'Telefono para contacto del cliente.') ?>
                                        <input type="text" class="form-control" id="empresa_telefono" name="empresa_telefono" value="<?= e((string)($d['empresa_telefono'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <?= $labelConAyuda('empresa_correo', 'Correo comercial', 'Correo para atencion y envio de cotizaciones.') ?>
                                        <input type="email" class="form-control" id="empresa_correo" name="empresa_correo" value="<?= e((string)($d['empresa_correo'] ?? '')) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($mostrarCreditos): ?>
                    <div class="col-12">
                        <div class="card border config-section-card" id="cfg-cotizacion">
                            <div class="card-header bg-white border-0 pb-0">
                                <h3 class="h6 mb-1">2. Config creditos - plantilla de cotizacion</h3>
                                <p class="small text-secondary mb-0">Controla contenido comercial que se entrega al cliente final.</p>
                            </div>
                            <div class="card-body pt-3">
                                <div class="row g-3">
                                    <div class="col-12 col-md-8">
                                        <?= $labelConAyuda('cotizacion_titulo', 'Titulo de cotizacion', 'Encabezado principal del documento PDF.') ?>
                                        <input type="text" class="form-control" id="cotizacion_titulo" name="cotizacion_titulo" value="<?= e((string)($d['cotizacion_titulo'] ?? '')) ?>" required>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <?= $labelConAyuda('cotizacion_validez_dias', 'Validez (dias)', 'Periodo de vigencia de la propuesta comercial.') ?>
                                        <input type="number" class="form-control" id="cotizacion_validez_dias" name="cotizacion_validez_dias" min="1" max="365" value="<?= e((string)($d['cotizacion_validez_dias'] ?? '15')) ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <?= $labelConAyuda('cotizacion_subtitulo', 'Subtitulo', 'Linea comercial corta debajo del titulo.') ?>
                                        <input type="text" class="form-control" id="cotizacion_subtitulo" name="cotizacion_subtitulo" value="<?= e((string)($d['cotizacion_subtitulo'] ?? '')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <?= $labelConAyuda('cotizacion_requisitos', 'Requisitos (uno por linea)', 'Cada linea se muestra como item en la cotizacion.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_requisitos" id="cotizacion_requisitos" name="cotizacion_requisitos" rows="6"><?= e((string)($d['cotizacion_requisitos'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_requisitos">0 lineas | 0 caracteres</small>
                                    </div>
                                    <div class="col-12">
                                        <?= $labelConAyuda('cotizacion_terminos', 'Terminos y condiciones', 'Texto legal/comercial general de la oferta.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_terminos" id="cotizacion_terminos" name="cotizacion_terminos" rows="5"><?= e((string)($d['cotizacion_terminos'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_terminos">0 lineas | 0 caracteres</small>
                                    </div>
                                    <div class="col-12">
                                        <?= $labelConAyuda('cotizacion_notas', 'Notas operativas', 'Aclaraciones internas/comerciales que quieres dejar visibles.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_notas" id="cotizacion_notas" name="cotizacion_notas" rows="4"><?= e((string)($d['cotizacion_notas'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_notas">0 lineas | 0 caracteres</small>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="cotizacion_incluir_checklist_doc" name="cotizacion_incluir_checklist_doc" value="1" <?= $checkedChecklist ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="cotizacion_incluir_checklist_doc">
                                                Anexar estado de control documental en la cotizacion (si existe expediente)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($mostrarCreditos): ?>
                    <div class="col-12">
                        <div class="card border config-section-card" id="cfg-plantillas">
                            <div class="card-header bg-white border-0 pb-0">
                                <h3 class="h6 mb-1">3. Plantillas creditos - clausulas legales</h3>
                                <p class="small text-secondary mb-0">Puedes usar textos extensos redactados por tu abogado. El sistema guarda todo sin recortar.</p>
                            </div>
                            <div class="card-body pt-3">
                                <div class="alert alert-light border small mb-3">
                                    <strong>Variables disponibles:</strong>
                                    <code>{{empresa_nombre}}</code>, <code>{{cliente}}</code>, <code>{{identificacion}}</code>, <code>{{credito_id}}</code>, <code>{{monto}}</code>, <code>{{plazo_meses}}</code>, <code>{{tasa_ea}}</code>, <code>{{fecha_emision}}</code>, <code>{{ciudad}}</code>.
                                </div>
                                <div class="alert alert-info border small mb-3">
                                    <strong>Importante:</strong> en esta seccion editas el <strong>texto base</strong> de los documentos diligenciables.
                                    El cargue de archivos firmados (PDF/JPG) se hace en <strong>Control documental &gt; Cargue y revision</strong>.
                                    La integracion de firma digital se parametriza en <strong>6. Firma digital</strong> y permite escoger proveedor por documento en Control documental.
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 col-xl-6">
                                        <?= $labelConAyuda('doc_pagare_clausulas', 'Clausulas pagare', 'Texto legal principal del pagare. Una linea por clausula o parrafo.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pagare" id="doc_pagare_clausulas" name="doc_pagare_clausulas" rows="12"><?= e((string)($d['doc_pagare_clausulas'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_pagare">0 lineas | 0 caracteres</small>
                                    </div>

                                    <div class="col-12 col-xl-6">
                                        <?= $labelConAyuda('doc_carta_instrucciones_clausulas', 'Clausulas carta de instrucciones', 'Reglas de diligenciamiento del pagare en blanco.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_carta" id="doc_carta_instrucciones_clausulas" name="doc_carta_instrucciones_clausulas" rows="12"><?= e((string)($d['doc_carta_instrucciones_clausulas'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_carta">0 lineas | 0 caracteres</small>
                                    </div>

                                    <div class="col-12 col-xl-6">
                                        <?= $labelConAyuda('doc_contrato_mutuo_clausulas', 'Clausulas contrato de mutuo', 'Texto contractual de obligaciones y condiciones del mutuo.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_mutuo" id="doc_contrato_mutuo_clausulas" name="doc_contrato_mutuo_clausulas" rows="10"><?= e((string)($d['doc_contrato_mutuo_clausulas'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_mutuo">0 lineas | 0 caracteres</small>
                                    </div>

                                    <div class="col-12 col-xl-6">
                                        <?= $labelConAyuda('doc_certificado_desembolso_clausulas', 'Clausulas certificado de desembolso', 'Texto de soporte de emision y desembolso.') ?>
                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_desembolso" id="doc_certificado_desembolso_clausulas" name="doc_certificado_desembolso_clausulas" rows="10"><?= e((string)($d['doc_certificado_desembolso_clausulas'] ?? '')) ?></textarea>
                                        <small class="text-secondary" id="contador_desembolso">0 lineas | 0 caracteres</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($mostrarCreditos): ?>
                    <div class="col-12">
                        <div class="card border config-section-card" id="cfg-catalogos">
                            <div class="card-header bg-white border-0 pb-0">
                                <h3 class="h6 mb-1">4. Catalogos creditos (Capital)</h3>
                                <p class="small text-secondary mb-0">Estos catalogos alimentan listas desplegables del flujo de credito privado.</p>
                            </div>
                            <div class="card-body pt-3">
                                <div class="config-format-box small mb-3">
                                    <p class="mb-2 fw-semibold">Guia rapida de formato</p>
                                    <div class="row g-2">
                                        <div class="col-12 col-md-6"><code>codigo|etiqueta</code> para catalogos simples.</div>
                                        <div class="col-12 col-md-6"><code>codigo|etiqueta|origen|riesgo|destino</code> para lineas FNB.</div>
                                        <div class="col-12 col-md-6"><code>codigo|etiqueta|periodos_anio|dias_intervalo</code> para periodicidades.</div>
                                        <div class="col-12 col-md-6"><code>codigo|etiqueta|perfil|ventaja|alerta</code> para sistemas de amortizacion.</div>
                                        <div class="col-12"><code>codigo|etiqueta|modo_monto|permite_adicional|permite_abono|permite_gracia|requiere_codeudor|descripcion|requiere_cupo</code> para modalidades de refinanciacion.</div>
                                        <div class="col-12"><code>codigo|titulo|definicion</code> para academia de refinanciacion.</div>
                                        <div class="col-12"><code>codigo|etiqueta|permite_descuento|permite_giro_cliente|requiere_codeudor|requiere_cupo|descripcion</code> para modalidades de compra de cartera.</div>
                                        <div class="col-12"><code>codigo|titulo|definicion</code> para academia de compra de cartera.</div>
                                    </div>
                                </div>

                                <div class="accordion" id="accordion-config-catalogos">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="cfg-cat-a-head">
                                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cfg-cat-a" aria-expanded="true" aria-controls="cfg-cat-a">
                                                Catalogos base
                                            </button>
                                        </h2>
                                        <div id="cfg-cat-a" class="accordion-collapse collapse show" aria-labelledby="cfg-cat-a-head" data-bs-parent="#accordion-config-catalogos">
                                            <div class="accordion-body">
                                                <div class="row g-3">
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_catalogo_tipos', 'Tipos de credito', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_tipos" id="credito_catalogo_tipos" name="credito_catalogo_tipos" rows="5"><?= e((string)($d['credito_catalogo_tipos'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_tipos">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_catalogo_riesgos', 'Riesgos operativos', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_riesgos" id="credito_catalogo_riesgos" name="credito_catalogo_riesgos" rows="5"><?= e((string)($d['credito_catalogo_riesgos'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_riesgos">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('credito_catalogo_lineas_fnb', 'Lineas de operacion FNB', 'Formato: codigo|etiqueta|origen|riesgo|destino') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_lineas" id="credito_catalogo_lineas_fnb" name="credito_catalogo_lineas_fnb" rows="9"><?= e((string)($d['credito_catalogo_lineas_fnb'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_lineas">0 lineas | 0 caracteres</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="cfg-cat-b-head">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfg-cat-b" aria-expanded="false" aria-controls="cfg-cat-b">
                                                Estados y flujo operativo
                                            </button>
                                        </h2>
                                        <div id="cfg-cat-b" class="accordion-collapse collapse" aria-labelledby="cfg-cat-b-head" data-bs-parent="#accordion-config-catalogos">
                                            <div class="accordion-body">
                                                <div class="row g-3">
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_catalogo_estados_iniciales', 'Estados iniciales de solicitud', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_est_ini" id="credito_catalogo_estados_iniciales" name="credito_catalogo_estados_iniciales" rows="6"><?= e((string)($d['credito_catalogo_estados_iniciales'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_est_ini">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_catalogo_estados_operacion', 'Estados de operacion', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_est_op" id="credito_catalogo_estados_operacion" name="credito_catalogo_estados_operacion" rows="6"><?= e((string)($d['credito_catalogo_estados_operacion'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_est_op">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('credito_catalogo_modalidades_refinanciacion', 'Modalidades de refinanciacion', 'Formato: codigo|etiqueta|modo_monto|permite_adicional|permite_abono|permite_gracia|requiere_codeudor|descripcion|requiere_cupo') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_refi" id="credito_catalogo_modalidades_refinanciacion" name="credito_catalogo_modalidades_refinanciacion" rows="9"><?= e((string)($d['credito_catalogo_modalidades_refinanciacion'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_refi">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('credito_academia_refinanciacion', 'Academia de refinanciacion (glosario)', 'Formato: codigo|titulo|definicion. Se muestra en acordeon dentro de solicitud para guiar analista y cliente.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_academia_refi" id="credito_academia_refinanciacion" name="credito_academia_refinanciacion" rows="7"><?= e((string)($d['credito_academia_refinanciacion'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_academia_refi">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('credito_catalogo_modalidades_compra_cartera', 'Modalidades de compra de cartera', 'Formato: codigo|etiqueta|permite_descuento|permite_giro_cliente|requiere_codeudor|requiere_cupo|descripcion') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_compra_modalidades" id="credito_catalogo_modalidades_compra_cartera" name="credito_catalogo_modalidades_compra_cartera" rows="8"><?= e((string)($d['credito_catalogo_modalidades_compra_cartera'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_compra_modalidades">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('credito_academia_compra_cartera', 'Academia de compra de cartera', 'Formato: codigo|titulo|definicion. Se muestra en acordeon dentro del flujo de compra de cartera.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_compra_academia" id="credito_academia_compra_cartera" name="credito_academia_compra_cartera" rows="7"><?= e((string)($d['credito_academia_compra_cartera'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_compra_academia">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('credito_base_estrategica_items', 'Mensajes base estrategica FNB', 'Una linea por item para mostrar en la hoja Base FNB.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_base" id="credito_base_estrategica_items" name="credito_base_estrategica_items" rows="5"><?= e((string)($d['credito_base_estrategica_items'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_base">0 lineas | 0 caracteres</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="cfg-cat-c-head">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfg-cat-c" aria-expanded="false" aria-controls="cfg-cat-c">
                                                Parametros financieros
                                            </button>
                                        </h2>
                                        <div id="cfg-cat-c" class="accordion-collapse collapse" aria-labelledby="cfg-cat-c-head" data-bs-parent="#accordion-config-catalogos">
                                            <div class="accordion-body">
                                                <div class="row g-3">
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_catalogo_periodicidades', 'Periodicidades', 'Formato: codigo|etiqueta|periodos_anio|dias_intervalo') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_periodicidad" id="credito_catalogo_periodicidades" name="credito_catalogo_periodicidades" rows="7"><?= e((string)($d['credito_catalogo_periodicidades'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_periodicidad">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_catalogo_sistemas_amortizacion', 'Sistemas de amortizacion', 'Formato: codigo|etiqueta|perfil|ventaja|alerta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_sistemas" id="credito_catalogo_sistemas_amortizacion" name="credito_catalogo_sistemas_amortizacion" rows="7"><?= e((string)($d['credito_catalogo_sistemas_amortizacion'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_sistemas">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_catalogo_tipos_pago', 'Tipos de pago', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_pago" id="credito_catalogo_tipos_pago" name="credito_catalogo_tipos_pago" rows="5"><?= e((string)($d['credito_catalogo_tipos_pago'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_pago">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_catalogo_tipos_abono_anticipado', 'Tipos de abono anticipado', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_abono" id="credito_catalogo_tipos_abono_anticipado" name="credito_catalogo_tipos_abono_anticipado" rows="5"><?= e((string)($d['credito_catalogo_tipos_abono_anticipado'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_abono">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_catalogo_recalculo_automatico', 'Opciones recalculo automatico', 'Formato: codigo|etiqueta') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_cat_recalculo" id="credito_catalogo_recalculo_automatico" name="credito_catalogo_recalculo_automatico" rows="5"><?= e((string)($d['credito_catalogo_recalculo_automatico'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_cat_recalculo">0 lineas | 0 caracteres</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="cfg-cat-d-head">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfg-cat-d" aria-expanded="false" aria-controls="cfg-cat-d">
                                                Defaults operativos y cupos
                                            </button>
                                        </h2>
                                        <div id="cfg-cat-d" class="accordion-collapse collapse" aria-labelledby="cfg-cat-d-head" data-bs-parent="#accordion-config-catalogos">
                                            <div class="accordion-body">
                                                <div class="row g-3">
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_default_monto_solicitado', 'Monto solicitado por defecto', 'Valor inicial de solicitud para evitar formularios vacios.') ?>
                                                        <input type="number" min="100000" step="1000" class="form-control" id="credito_default_monto_solicitado" name="credito_default_monto_solicitado" value="<?= e((string)($d['credito_default_monto_solicitado'] ?? '10000000')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_default_plazo_meses', 'Plazo por defecto (meses)', 'Se usa al abrir solicitud y en simulaciones de referencia.') ?>
                                                        <input type="number" min="1" max="360" class="form-control" id="credito_default_plazo_meses" name="credito_default_plazo_meses" value="<?= e((string)($d['credito_default_plazo_meses'] ?? '12')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_default_periodo_gracia_max', 'Maximo gracia (meses)', 'Controla el limite superior visible para periodo de gracia en refinanciacion.') ?>
                                                        <input type="number" min="0" max="120" class="form-control" id="credito_default_periodo_gracia_max" name="credito_default_periodo_gracia_max" value="<?= e((string)($d['credito_default_periodo_gracia_max'] ?? '24')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_default_compra_descuento_pct', 'Descuento compra por defecto (%)', 'Porcentaje inicial sugerido para simular valor negociado en compra de cartera/factoring.') ?>
                                                        <input type="number" min="0" max="80" step="0.01" class="form-control" id="credito_default_compra_descuento_pct" name="credito_default_compra_descuento_pct" value="<?= e((string)($d['credito_default_compra_descuento_pct'] ?? '5')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_default_destino_credito', 'Destino por defecto', 'Texto base si la linea de operacion no define un destino especifico.') ?>
                                                        <input type="text" class="form-control" id="credito_default_destino_credito" name="credito_default_destino_credito" value="<?= e((string)($d['credito_default_destino_credito'] ?? 'Capital de trabajo y ajustes de liquidez')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('credito_default_garantia', 'Garantia por defecto', 'Texto base de garantia en la solicitud de credito.') ?>
                                                        <input type="text" class="form-control" id="credito_default_garantia" name="credito_default_garantia" value="<?= e((string)($d['credito_default_garantia'] ?? 'Garantia personal y pagare')) ?>">
                                                    </div>
                                                    <div class="col-12 border-top pt-3">
                                                        <h4 class="h6 mb-2">Politica de cupos para propietarios</h4>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <div class="form-check form-switch mt-2">
                                                            <input class="form-check-input" type="checkbox" id="credito_cupo_propietario_habilitado" name="credito_cupo_propietario_habilitado" value="1" <?= ((string)($d['credito_cupo_propietario_habilitado'] ?? '1') === '1') ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="credito_cupo_propietario_habilitado">Habilitar flujo de cupos propietarios</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_cupo_propietario_porcentaje_canon', '% canon sugerido', 'Porcentaje de referencia para calcular cupo inicial sobre canon o flujo mensual del propietario.') ?>
                                                        <input type="number" min="0" max="100" step="0.01" class="form-control" id="credito_cupo_propietario_porcentaje_canon" name="credito_cupo_propietario_porcentaje_canon" value="<?= e((string)($d['credito_cupo_propietario_porcentaje_canon'] ?? '35')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_cupo_propietario_tope', 'Tope global por propietario', 'Limite sugerido para asignacion de cupo por cliente propietario.') ?>
                                                        <input type="number" min="0" step="1000" class="form-control" id="credito_cupo_propietario_tope" name="credito_cupo_propietario_tope" value="<?= e((string)($d['credito_cupo_propietario_tope'] ?? '50000000')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('credito_cupo_propietario_vigencia_meses', 'Vigencia cupo (meses)', 'Meses de vigencia sugerida del cupo antes de revalidar condiciones.') ?>
                                                        <input type="number" min="1" max="60" class="form-control" id="credito_cupo_propietario_vigencia_meses" name="credito_cupo_propietario_vigencia_meses" value="<?= e((string)($d['credito_cupo_propietario_vigencia_meses'] ?? '12')) ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($mostrarPatrimonial): ?>
                    <div class="col-12">
                        <div class="card border config-section-card" id="cfg-patrimonial">
                            <div class="card-header bg-white border-0 pb-0">
                                <h3 class="h6 mb-1">5. Config patrimonial</h3>
                                <p class="small text-secondary mb-0">Modulo independiente de creditos: aqui solo parametrizas tasas, reglas y catalogos patrimoniales.</p>
                            </div>
                            <div class="card-body pt-3">
                                <div class="alert alert-light border small mb-3">
                                    La academia del analista se consulta directamente dentro del flujo de <strong>Gestion Patrimonial</strong>.
                                    En esta pantalla solo se administran variables operativas del modelo.
                                </div>

                                <div class="accordion" id="accordion-config-patrimonial">
                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="cfg-pat-a-head">
                                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cfg-pat-a" aria-expanded="true" aria-controls="cfg-pat-a">
                                                Parametros financieros y motor de decision
                                            </button>
                                        </h2>
                                        <div id="cfg-pat-a" class="accordion-collapse collapse show" aria-labelledby="cfg-pat-a-head" data-bs-parent="#accordion-config-patrimonial">
                                            <div class="accordion-body">
                                                <div class="row g-3">
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_tasa_descuento_base', 'Tasa descuento base (%)', 'Se usa por defecto para calcular VPN.') ?>
                                                        <input type="number" min="0.01" step="0.0001" class="form-control" id="patrimonial_tasa_descuento_base" name="patrimonial_tasa_descuento_base" value="<?= e((string)($d['patrimonial_tasa_descuento_base'] ?? '12')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_tasa_objetivo', 'Tasa objetivo (%)', 'Umbral de comparacion para TIR.') ?>
                                                        <input type="number" min="0.01" step="0.0001" class="form-control" id="patrimonial_tasa_objetivo" name="patrimonial_tasa_objetivo" value="<?= e((string)($d['patrimonial_tasa_objetivo'] ?? '18')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_inflacion', 'Inflacion (%)', 'Parametro de referencia macro para analisis.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_inflacion" name="patrimonial_inflacion" value="<?= e((string)($d['patrimonial_inflacion'] ?? '5')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_regla_flujo_bajo_pct', 'Regla flujo bajo', 'Proporcion del capital donde un flujo se considera bajo para recomendacion.') ?>
                                                        <input type="number" min="0" step="0.000001" class="form-control" id="patrimonial_regla_flujo_bajo_pct" name="patrimonial_regla_flujo_bajo_pct" value="<?= e((string)($d['patrimonial_regla_flujo_bajo_pct'] ?? '0.03')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_crecimiento_ingresos', 'Crecimiento ingresos (%)', 'Valor por defecto para proyectar ingresos.') ?>
                                                        <input type="number" step="0.0001" class="form-control" id="patrimonial_crecimiento_ingresos" name="patrimonial_crecimiento_ingresos" value="<?= e((string)($d['patrimonial_crecimiento_ingresos'] ?? '3')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_crecimiento_egresos', 'Crecimiento egresos (%)', 'Valor por defecto para proyectar egresos.') ?>
                                                        <input type="number" step="0.0001" class="form-control" id="patrimonial_crecimiento_egresos" name="patrimonial_crecimiento_egresos" value="<?= e((string)($d['patrimonial_crecimiento_egresos'] ?? '4')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_tendencia_ingresos_pp_anual', 'Tendencia ingresos (+/- pp)', 'Pendiente anual para proyectar ingresos futuros sobre IPC + puntos. Puede ser positiva o negativa.') ?>
                                                        <input type="number" step="0.0001" class="form-control" id="patrimonial_tendencia_ingresos_pp_anual" name="patrimonial_tendencia_ingresos_pp_anual" value="<?= e((string)($d['patrimonial_tendencia_ingresos_pp_anual'] ?? '0')) ?>">
                                                    </div>
                                                    <div class="col-12"><hr class="my-1"></div>
                                                    <div class="col-12">
                                                        <h4 class="h6 mb-1">Sincronizacion mensual IPC (fuente externa)</h4>
                                                        <p class="small text-secondary mb-0">Actualiza automaticamente la serie usada en Gestion Patrimonial una vez por mes calendario.</p>
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <div class="form-check form-switch mt-2">
                                                            <input class="form-check-input" type="checkbox" id="patrimonial_ipc_sync_habilitado" name="patrimonial_ipc_sync_habilitado" value="1" <?= ((string)($d['patrimonial_ipc_sync_habilitado'] ?? '1') === '1') ? 'checked' : '' ?>>
                                                            <label class="form-check-label" for="patrimonial_ipc_sync_habilitado">Habilitar sync mensual IPC</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_ipc_sync_url', 'URL fuente IPC', 'Fuente remota desde donde se extrae la serie labels/values para convertirla en historico anual.') ?>
                                                        <input type="url" class="form-control" id="patrimonial_ipc_sync_url" name="patrimonial_ipc_sync_url" value="<?= e((string)($d['patrimonial_ipc_sync_url'] ?? '')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_ipc_sync_timeout', 'Timeout sync (segundos)', 'Tiempo maximo de espera para consulta externa de IPC.') ?>
                                                        <input type="number" min="5" max="120" step="1" class="form-control" id="patrimonial_ipc_sync_timeout" name="patrimonial_ipc_sync_timeout" value="<?= e((string)($d['patrimonial_ipc_sync_timeout'] ?? '20')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_ipc_sync_ultima_ok_at', 'Ultima sync OK', 'Ultima fecha/hora en la que la sincronizacion IPC fue exitosa.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_ipc_sync_ultima_ok_at" value="<?= e((string)($d['patrimonial_ipc_sync_ultima_ok_at'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_ipc_sync_ultima_periodo', 'Ultimo periodo detectado', 'Periodo mas reciente reportado por la fuente externa de IPC.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_ipc_sync_ultima_periodo" value="<?= e((string)($d['patrimonial_ipc_sync_ultima_periodo'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_ipc_sync_ultima_error', 'Ultimo error de sync', 'Si hubo fallo de lectura, aqui queda trazabilidad para soporte.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_ipc_sync_ultima_error" value="<?= e((string)($d['patrimonial_ipc_sync_ultima_error'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12"><hr class="my-1"></div>
                                                    <div class="col-12">
                                                        <h4 class="h6 mb-1">Sincronizacion web de inmuebles (Arriendo/Venta)</h4>
                                                        <p class="small text-secondary mb-0">Define endpoint y timeout de la conexion directa a la web inmobiliaria para poblar el maestro patrimonial.</p>
                                                    </div>
                                                    <div class="col-12 col-lg-8">
                                                        <?= $labelConAyuda('patrimonial_sync_inmuebles_url', 'URL API inmuebles web', 'Endpoint de donde se consultan inmuebles. El sync filtra internamente categoria Arriendo/Venta.') ?>
                                                        <input type="url" class="form-control" id="patrimonial_sync_inmuebles_url" name="patrimonial_sync_inmuebles_url" value="<?= e((string)($d['patrimonial_sync_inmuebles_url'] ?? '')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_sync_inmuebles_timeout', 'Timeout sync inmuebles (segundos)', 'Tiempo maximo de espera para descargar la base de inmuebles desde la web.') ?>
                                                        <input type="number" min="10" max="120" step="1" class="form-control" id="patrimonial_sync_inmuebles_timeout" name="patrimonial_sync_inmuebles_timeout" value="<?= e((string)($d['patrimonial_sync_inmuebles_timeout'] ?? '45')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_sync_inmuebles_ultima_ok_at', 'Ultima sync web OK', 'Fecha/hora de la ultima sincronizacion de inmuebles completada con exito.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_sync_inmuebles_ultima_ok_at" value="<?= e((string)($d['patrimonial_sync_inmuebles_ultima_ok_at'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12 col-lg-8">
                                                        <?= $labelConAyuda('patrimonial_sync_inmuebles_ultima_total', 'Ultimo resultado sync web', 'Resumen de creados/actualizados/errores de la ultima sincronizacion de inmuebles.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_sync_inmuebles_ultima_total" value="<?= e((string)($d['patrimonial_sync_inmuebles_ultima_total'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_sync_inmuebles_ultima_error', 'Ultimo error sync web', 'Mensaje de ultimo error durante sincronizacion web de inmuebles, si aplica.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_sync_inmuebles_ultima_error" value="<?= e((string)($d['patrimonial_sync_inmuebles_ultima_error'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12"><hr class="my-1"></div>
                                                    <div class="col-12">
                                                        <h4 class="h6 mb-1">Sincronizacion web de clientes (inversionistas)</h4>
                                                        <p class="small text-secondary mb-0">Define endpoint y timeout para poblar clientes inversionistas desde la web inmobiliaria.</p>
                                                    </div>
                                                    <div class="col-12 col-lg-8">
                                                        <?= $labelConAyuda('patrimonial_sync_clientes_url', 'URL API clientes web', 'Endpoint de clientes para gestion patrimonial. Si no existe endpoint dedicado, puede usarse el de inmuebles para extraer propietarios/arrendatarios.') ?>
                                                        <input type="url" class="form-control" id="patrimonial_sync_clientes_url" name="patrimonial_sync_clientes_url" value="<?= e((string)($d['patrimonial_sync_clientes_url'] ?? '')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_sync_clientes_timeout', 'Timeout sync clientes (segundos)', 'Tiempo maximo de espera para sincronizacion de clientes desde la web.') ?>
                                                        <input type="number" min="10" max="120" step="1" class="form-control" id="patrimonial_sync_clientes_timeout" name="patrimonial_sync_clientes_timeout" value="<?= e((string)($d['patrimonial_sync_clientes_timeout'] ?? '45')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_sync_clientes_ultima_ok_at', 'Ultima sync clientes OK', 'Fecha/hora de la ultima sincronizacion de clientes web completada con exito.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_sync_clientes_ultima_ok_at" value="<?= e((string)($d['patrimonial_sync_clientes_ultima_ok_at'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12 col-lg-8">
                                                        <?= $labelConAyuda('patrimonial_sync_clientes_ultima_total', 'Ultimo resultado sync clientes', 'Resumen de creados/actualizados/errores de la ultima sincronizacion de clientes web.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_sync_clientes_ultima_total" value="<?= e((string)($d['patrimonial_sync_clientes_ultima_total'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_sync_clientes_ultima_error', 'Ultimo error sync clientes', 'Mensaje de ultimo error durante sincronizacion web de clientes, si aplica.') ?>
                                                        <input type="text" class="form-control" id="patrimonial_sync_clientes_ultima_error" value="<?= e((string)($d['patrimonial_sync_clientes_ultima_error'] ?? '')) ?>" readonly>
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_escenario_egresos_base_pct', 'Escenario egresos Base (%)', 'Escenario base para crecimiento anual de egresos en el Cap. 3.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_escenario_egresos_base_pct" name="patrimonial_escenario_egresos_base_pct" value="<?= e((string)($d['patrimonial_escenario_egresos_base_pct'] ?? '4')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_escenario_egresos_conservador_pct', 'Escenario egresos Conservador (%)', 'Escenario conservador para crecimiento anual de egresos en el Cap. 3.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_escenario_egresos_conservador_pct" name="patrimonial_escenario_egresos_conservador_pct" value="<?= e((string)($d['patrimonial_escenario_egresos_conservador_pct'] ?? '6')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_escenario_egresos_estres_pct', 'Escenario egresos Estres (%)', 'Escenario de estres para crecimiento anual de egresos en el Cap. 3.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_escenario_egresos_estres_pct" name="patrimonial_escenario_egresos_estres_pct" value="<?= e((string)($d['patrimonial_escenario_egresos_estres_pct'] ?? '8')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_regla_capex_alto_pct_ingreso', 'Regla CAPEX alto', 'Porcentaje de ingreso anual para clasificar CAPEX alto.') ?>
                                                        <input type="number" min="0" step="0.000001" class="form-control" id="patrimonial_regla_capex_alto_pct_ingreso" name="patrimonial_regla_capex_alto_pct_ingreso" value="<?= e((string)($d['patrimonial_regla_capex_alto_pct_ingreso'] ?? '0.25')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_regla_ocupacion_riesgo_alto_pct', 'Ocupacion riesgo alto (%)', 'Si la ocupacion cae por debajo de este umbral, aumenta riesgo.') ?>
                                                        <input type="number" min="0" max="100" step="0.01" class="form-control" id="patrimonial_regla_ocupacion_riesgo_alto_pct" name="patrimonial_regla_ocupacion_riesgo_alto_pct" value="<?= e((string)($d['patrimonial_regla_ocupacion_riesgo_alto_pct'] ?? '60')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-3">
                                                        <?= $labelConAyuda('patrimonial_regla_tir_riesgo_alto_pct', 'TIR riesgo alto (%)', 'TIR minima esperada para no catalogar riesgo alto.') ?>
                                                        <input type="number" step="0.0001" class="form-control" id="patrimonial_regla_tir_riesgo_alto_pct" name="patrimonial_regla_tir_riesgo_alto_pct" value="<?= e((string)($d['patrimonial_regla_tir_riesgo_alto_pct'] ?? '0')) ?>">
                                                    </div>
                                                    <div class="col-12"><hr class="my-1"></div>
                                                    <div class="col-12">
                                                        <h4 class="h6 mb-1">Sugerencias de gastos (capitulo 3)</h4>
                                                        <p class="small text-secondary mb-0">Estos porcentajes alimentan la matriz de gastos sugeridos para analista. Son editables por operacion.</p>
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_gasto_admin_pct', 'Administracion sugerida (%)', 'Porcentaje anual sugerido sobre ingreso bruto anual.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_gasto_admin_pct" name="patrimonial_gasto_admin_pct" value="<?= e((string)($d['patrimonial_gasto_admin_pct'] ?? '8')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_gasto_predial_tasa_pct', 'Predial sugerido (%)', 'Tasa anual sugerida sobre valor catastral cuando no se conoce factura.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_gasto_predial_tasa_pct" name="patrimonial_gasto_predial_tasa_pct" value="<?= e((string)($d['patrimonial_gasto_predial_tasa_pct'] ?? '1')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_gasto_seguros_tasa_pct', 'Seguros sugerido (%)', 'Tasa anual sugerida sobre valor comercial cuando no se conoce factura.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_gasto_seguros_tasa_pct" name="patrimonial_gasto_seguros_tasa_pct" value="<?= e((string)($d['patrimonial_gasto_seguros_tasa_pct'] ?? '0.35')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_gasto_mantenimiento_pct', 'Mantenimiento sugerido (%)', 'Porcentaje anual sugerido sobre valor comercial.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_gasto_mantenimiento_pct" name="patrimonial_gasto_mantenimiento_pct" value="<?= e((string)($d['patrimonial_gasto_mantenimiento_pct'] ?? '1.2')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_gasto_capex_pct', 'CAPEX sugerido (%)', 'Reserva anual sugerida de CAPEX sobre valor comercial.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_gasto_capex_pct" name="patrimonial_gasto_capex_pct" value="<?= e((string)($d['patrimonial_gasto_capex_pct'] ?? '0.8')) ?>">
                                                    </div>
                                                    <div class="col-12 col-lg-4">
                                                        <?= $labelConAyuda('patrimonial_gasto_otros_pct', 'Otros gastos sugeridos (%)', 'Porcentaje anual sugerido sobre ingreso bruto anual para imprevistos y gastos menores.') ?>
                                                        <input type="number" min="0" step="0.0001" class="form-control" id="patrimonial_gasto_otros_pct" name="patrimonial_gasto_otros_pct" value="<?= e((string)($d['patrimonial_gasto_otros_pct'] ?? '1.5')) ?>">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="accordion-item">
                                        <h2 class="accordion-header" id="cfg-pat-b-head">
                                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfg-pat-b" aria-expanded="false" aria-controls="cfg-pat-b">
                                                Catalogos desplegables del formulario
                                            </button>
                                        </h2>
                                        <div id="cfg-pat-b" class="accordion-collapse collapse" aria-labelledby="cfg-pat-b-head" data-bs-parent="#accordion-config-patrimonial">
                                            <div class="accordion-body">
                                                <div class="alert alert-light border small mb-3">
                                                    Formato para catalogos de capitulo 1:
                                                    <code>codigo|etiqueta|ayuda_tooltip</code> (una opcion por linea).
                                                    Para gastos operativos usa:
                                                    <code>codigo|etiqueta|base_default|pct_sugerido|ayuda_tooltip</code>.
                                                    Para plantillas de gasto usa:
                                                    <code>codigo|etiqueta|tipos_activo_csv|descripcion</code>.
                                                    Para detalle de plantilla usa:
                                                    <code>plantilla_codigo|gasto_codigo|aplica|base_default|pct_sugerido</code>.
                                                </div>
                                                <div class="row g-3">
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_objetivos_inversion', 'Catalogo objetivo inversion', 'Formato: codigo|etiqueta|ayuda_tooltip. Cada opcion se muestra en Vision y proposito.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_objetivos" id="patrimonial_catalogo_objetivos_inversion" name="patrimonial_catalogo_objetivos_inversion" rows="6"><?= e((string)($d['patrimonial_catalogo_objetivos_inversion'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_objetivos">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_perfiles_riesgo', 'Catalogo perfil riesgo objetivo', 'Formato: codigo|etiqueta|ayuda_tooltip. Define el perfil usado en el capitulo 1.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_riesgos_cap1" id="patrimonial_catalogo_perfiles_riesgo" name="patrimonial_catalogo_perfiles_riesgo" rows="6"><?= e((string)($d['patrimonial_catalogo_perfiles_riesgo'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_riesgos_cap1">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_catalogo_prioridades_decision', 'Catalogo prioridad decision', 'Formato: codigo|etiqueta|ayuda_tooltip. Determina el foco de la recomendacion ejecutiva.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_prioridades" id="patrimonial_catalogo_prioridades_decision" name="patrimonial_catalogo_prioridades_decision" rows="5"><?= e((string)($d['patrimonial_catalogo_prioridades_decision'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_prioridades">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_tipos_activo', 'Catalogo tipo activo', 'Una opcion por linea.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_tipos" id="patrimonial_catalogo_tipos_activo" name="patrimonial_catalogo_tipos_activo" rows="6"><?= e((string)($d['patrimonial_catalogo_tipos_activo'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_tipos">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_categorias', 'Catalogo categorias', 'Una opcion por linea.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_categorias" id="patrimonial_catalogo_categorias" name="patrimonial_catalogo_categorias" rows="6"><?= e((string)($d['patrimonial_catalogo_categorias'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_categorias">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_usos', 'Catalogo usos', 'Una opcion por linea.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_usos" id="patrimonial_catalogo_usos" name="patrimonial_catalogo_usos" rows="6"><?= e((string)($d['patrimonial_catalogo_usos'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_usos">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_ciudades', 'Catalogo ciudades', 'Una opcion por linea.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_ciudades" id="patrimonial_catalogo_ciudades" name="patrimonial_catalogo_ciudades" rows="6"><?= e((string)($d['patrimonial_catalogo_ciudades'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_ciudades">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_frecuencias', 'Catalogo frecuencias', 'Una opcion por linea. Ejemplo: mensual, trimestral, semestral, anual.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_frecuencias" id="patrimonial_catalogo_frecuencias" name="patrimonial_catalogo_frecuencias" rows="5"><?= e((string)($d['patrimonial_catalogo_frecuencias'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_frecuencias">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_fuentes_valor_comercial', 'Catalogo fuente valor comercial', 'Formato: codigo|etiqueta|ayuda_tooltip. Se usa en capitulo 2 para seleccionar origen del valor comercial.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_fuentes_valor" id="patrimonial_catalogo_fuentes_valor_comercial" name="patrimonial_catalogo_fuentes_valor_comercial" rows="6"><?= e((string)($d['patrimonial_catalogo_fuentes_valor_comercial'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_fuentes_valor">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12 col-lg-6">
                                                        <?= $labelConAyuda('patrimonial_catalogo_estados_ocupacionales', 'Catalogo estado ocupacional', 'Formato: codigo|etiqueta|ayuda_tooltip|vacancia_pct(opcional). Se usa en capitulo 2 y puede precargar % de vacancia.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_estados_ocupacion" id="patrimonial_catalogo_estados_ocupacionales" name="patrimonial_catalogo_estados_ocupacionales" rows="6"><?= e((string)($d['patrimonial_catalogo_estados_ocupacionales'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_estados_ocupacion">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_catalogo_pertenencia_ph', 'Catalogo pertenencia a PH', 'Formato: codigo|etiqueta|ayuda_tooltip. Controla si se solicita area privada en capitulo 2.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_ph" id="patrimonial_catalogo_pertenencia_ph" name="patrimonial_catalogo_pertenencia_ph" rows="4"><?= e((string)($d['patrimonial_catalogo_pertenencia_ph'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_ph">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_catalogo_gastos_operativos', 'Catalogo gastos operativos detallados', 'Formato: codigo|etiqueta|base_default|pct_sugerido|ayuda_tooltip. Base: ingreso_bruto, canon_anual, valor_comercial, valor_catastral, area_m2 o manual.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_gastos_detalle" id="patrimonial_catalogo_gastos_operativos" name="patrimonial_catalogo_gastos_operativos" rows="8"><?= e((string)($d['patrimonial_catalogo_gastos_operativos'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_gastos_detalle">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_catalogo_plantillas_gasto', 'Plantillas de gasto por tipo', 'Formato: codigo|etiqueta|tipos_activo_csv|descripcion. Tipos separados por coma. Usa * para aplicar a todos los tipos.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_plantillas_gasto" id="patrimonial_catalogo_plantillas_gasto" name="patrimonial_catalogo_plantillas_gasto" rows="6"><?= e((string)($d['patrimonial_catalogo_plantillas_gasto'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_plantillas_gasto">0 lineas | 0 caracteres</small>
                                                    </div>
                                                    <div class="col-12">
                                                        <?= $labelConAyuda('patrimonial_catalogo_plantillas_gasto_detalle', 'Detalle de plantillas de gasto', 'Formato: plantilla_codigo|gasto_codigo|aplica|base_default|pct_sugerido. aplica: si/no. Base: ingreso_bruto, canon_anual, valor_comercial, valor_catastral, area_m2 o manual.') ?>
                                                        <textarea class="form-control js-config-counter" data-counter-target="#contador_pat_plantillas_detalle" id="patrimonial_catalogo_plantillas_gasto_detalle" name="patrimonial_catalogo_plantillas_gasto_detalle" rows="10"><?= e((string)($d['patrimonial_catalogo_plantillas_gasto_detalle'] ?? '')) ?></textarea>
                                                        <small class="text-secondary" id="contador_pat_plantillas_detalle">0 lineas | 0 caracteres</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($mostrarFirma): ?>
                    <div class="col-12">
                        <div class="card border config-section-card" id="cfg-firma">
                            <div class="card-header bg-white border-0 pb-0">
                                <h3 class="h6 mb-1">6. Firma digital (Signio / Signatures)</h3>
                                <p class="small text-secondary mb-0">Define proveedor por defecto, credenciales y endpoints. El analista podra escoger proveedor por documento.</p>
                            </div>
                            <div class="card-body pt-3">
                                <div class="alert alert-light border small mb-3">Prueba de conexion: usa parametros <strong>guardados</strong>. Si editas campos de firma digital, primero pulsa <strong>Guardar configuracion</strong> y luego <strong>Probar conexion</strong>.</div>

                                <div class="row g-3">
                                    <div class="col-12 col-lg-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="firma_digital_habilitada" name="firma_digital_habilitada" value="1" <?= ((string)($d['firma_digital_habilitada'] ?? '0') === '1') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="firma_digital_habilitada">Habilitar firma digital en el flujo documental</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-4">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="firma_digital_auto_aprobar" name="firma_digital_auto_aprobar" value="1" <?= ((string)($d['firma_digital_auto_aprobar'] ?? '1') === '1') ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="firma_digital_auto_aprobar">Autoaprobar documento cuando proveedor confirme firma</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-4">
                                        <?= $labelConAyuda('firma_digital_proveedor_default', 'Proveedor por defecto', 'El analista puede cambiarlo por documento al enviar a firma.') ?>
                                        <select class="form-select" id="firma_digital_proveedor_default" name="firma_digital_proveedor_default">
                                            <option value="signio" <?= ((string)($d['firma_digital_proveedor_default'] ?? 'signio') === 'signio') ? 'selected' : '' ?>>Signio</option>
                                            <option value="signatures" <?= ((string)($d['firma_digital_proveedor_default'] ?? 'signio') === 'signatures') ? 'selected' : '' ?>>Signatures</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <?= $labelConAyuda('firma_digital_url_publica', 'URL publica base', 'Ejemplo: https://app.tuempresa.com/inverskc. Se usa para construir callback si no defines uno manual.') ?>
                                        <input type="text" class="form-control" id="firma_digital_url_publica" name="firma_digital_url_publica" value="<?= e((string)($d['firma_digital_url_publica'] ?? '')) ?>" placeholder="https://app.tuempresa.com/inverskc">
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <?= $labelConAyuda('firma_digital_webhook_url', 'Webhook global (opcional)', 'Si lo dejas vacio se usa la ruta interna /index.php?ruta=webhook-firma-digital&proveedor=...') ?>
                                        <input type="text" class="form-control" id="firma_digital_webhook_url" name="firma_digital_webhook_url" value="<?= e((string)($d['firma_digital_webhook_url'] ?? '')) ?>" placeholder="https://app.tuempresa.com/hooks/firma-digital">
                                    </div>
                                </div>

                                <div class="row g-3 mt-1">
                                    <div class="col-12 col-xl-6">
                                        <div class="border rounded p-3 h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h4 class="h6 mb-0">Proveedor: Signio</h4>
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" id="firma_digital_signio_habilitado" name="firma_digital_signio_habilitado" value="1" <?= ((string)($d['firma_digital_signio_habilitado'] ?? '0') === '1') ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="firma_digital_signio_habilitado">Habilitado</label>
                                                </div>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12">
                                                    <input type="text" class="form-control" name="firma_digital_signio_base_url" value="<?= e((string)($d['firma_digital_signio_base_url'] ?? '')) ?>" placeholder="Base URL API Signio">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <input type="text" class="form-control" name="firma_digital_signio_endpoint_envio" value="<?= e((string)($d['firma_digital_signio_endpoint_envio'] ?? '/api/v1/sign-requests')) ?>" placeholder="Endpoint envio">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <input type="text" class="form-control" name="firma_digital_signio_endpoint_estado" value="<?= e((string)($d['firma_digital_signio_endpoint_estado'] ?? '/api/v1/sign-requests/{external_id}')) ?>" placeholder="Endpoint estado">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <select class="form-select" name="firma_digital_signio_auth_tipo">
                                                        <?php $authSignio = (string)($d['firma_digital_signio_auth_tipo'] ?? 'bearer'); ?>
                                                        <option value="none" <?= ($authSignio === 'none') ? 'selected' : '' ?>>Sin auth</option>
                                                        <option value="bearer" <?= ($authSignio === 'bearer') ? 'selected' : '' ?>>Bearer</option>
                                                        <option value="x_api_key" <?= ($authSignio === 'x_api_key') ? 'selected' : '' ?>>X-API-Key</option>
                                                        <option value="custom_header" <?= ($authSignio === 'custom_header') ? 'selected' : '' ?>>Header custom</option>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <input type="text" class="form-control" name="firma_digital_signio_auth_header" value="<?= e((string)($d['firma_digital_signio_auth_header'] ?? 'X-API-Key')) ?>" placeholder="Header auth custom">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <input type="number" min="10" max="120" class="form-control" name="firma_digital_signio_timeout" value="<?= e((string)($d['firma_digital_signio_timeout'] ?? '30')) ?>" placeholder="Timeout seg">
                                                </div>
                                                <div class="col-12">
                                                    <input type="password" class="form-control" name="firma_digital_signio_auth_token" value="<?= e((string)($d['firma_digital_signio_auth_token'] ?? '')) ?>" placeholder="Token / API key Signio">
                                                </div>
                                                <div class="col-12">
                                                    <input type="text" class="form-control" name="firma_digital_signio_webhook_secret" value="<?= e((string)($d['firma_digital_signio_webhook_secret'] ?? '')) ?>" placeholder="Webhook secret Signio">
                                                </div>
                                                <div class="col-12 d-grid d-md-flex justify-content-md-end">
                                                    <button type="submit" name="accion_configuracion" value="probar_conexion_signio" class="btn btn-sm btn-outline-primary">Probar conexion Signio</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-xl-6">
                                        <div class="border rounded p-3 h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h4 class="h6 mb-0">Proveedor: Signatures</h4>
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" id="firma_digital_signatures_habilitado" name="firma_digital_signatures_habilitado" value="1" <?= ((string)($d['firma_digital_signatures_habilitado'] ?? '0') === '1') ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="firma_digital_signatures_habilitado">Habilitado</label>
                                                </div>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-12">
                                                    <input type="text" class="form-control" name="firma_digital_signatures_base_url" value="<?= e((string)($d['firma_digital_signatures_base_url'] ?? '')) ?>" placeholder="Base URL API Signatures">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <input type="text" class="form-control" name="firma_digital_signatures_endpoint_envio" value="<?= e((string)($d['firma_digital_signatures_endpoint_envio'] ?? '/api/v1/sign-requests')) ?>" placeholder="Endpoint envio">
                                                </div>
                                                <div class="col-12 col-md-6">
                                                    <input type="text" class="form-control" name="firma_digital_signatures_endpoint_estado" value="<?= e((string)($d['firma_digital_signatures_endpoint_estado'] ?? '/api/v1/sign-requests/{external_id}')) ?>" placeholder="Endpoint estado">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <?php $authSignatures = (string)($d['firma_digital_signatures_auth_tipo'] ?? 'bearer'); ?>
                                                    <select class="form-select" name="firma_digital_signatures_auth_tipo">
                                                        <option value="none" <?= ($authSignatures === 'none') ? 'selected' : '' ?>>Sin auth</option>
                                                        <option value="bearer" <?= ($authSignatures === 'bearer') ? 'selected' : '' ?>>Bearer</option>
                                                        <option value="x_api_key" <?= ($authSignatures === 'x_api_key') ? 'selected' : '' ?>>X-API-Key</option>
                                                        <option value="custom_header" <?= ($authSignatures === 'custom_header') ? 'selected' : '' ?>>Header custom</option>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <input type="text" class="form-control" name="firma_digital_signatures_auth_header" value="<?= e((string)($d['firma_digital_signatures_auth_header'] ?? 'X-API-Key')) ?>" placeholder="Header auth custom">
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <input type="number" min="10" max="120" class="form-control" name="firma_digital_signatures_timeout" value="<?= e((string)($d['firma_digital_signatures_timeout'] ?? '30')) ?>" placeholder="Timeout seg">
                                                </div>
                                                <div class="col-12">
                                                    <input type="password" class="form-control" name="firma_digital_signatures_auth_token" value="<?= e((string)($d['firma_digital_signatures_auth_token'] ?? '')) ?>" placeholder="Token / API key Signatures">
                                                </div>
                                                <div class="col-12">
                                                    <input type="text" class="form-control" name="firma_digital_signatures_webhook_secret" value="<?= e((string)($d['firma_digital_signatures_webhook_secret'] ?? '')) ?>" placeholder="Webhook secret Signatures">
                                                </div>
                                                <div class="col-12 d-grid d-md-flex justify-content-md-end">
                                                    <button type="submit" name="accion_configuracion" value="probar_conexion_signatures" class="btn btn-sm btn-outline-primary">Probar conexion Signatures</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="col-12">
                        <div class="config-footer-actions d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($mostrarCreditos): ?>
                                    <span class="badge text-bg-light border config-summary-chip">Empresa</span>
                                    <span class="badge text-bg-light border config-summary-chip">Config creditos</span>
                                    <span class="badge text-bg-light border config-summary-chip">Plantillas creditos</span>
                                    <span class="badge text-bg-light border config-summary-chip">Catalogos creditos</span>
                                <?php endif; ?>
                                <?php if ($mostrarPatrimonial): ?>
                                    <span class="badge text-bg-light border config-summary-chip">Config patrimonial</span>
                                <?php endif; ?>
                                <?php if ($mostrarFirma): ?>
                                    <span class="badge text-bg-light border config-summary-chip">Firma digital</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" name="accion_configuracion" value="guardar" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Guardar configuracion</button>
                                <?php if ($modoConfig === 'patrimonial'): ?>
                                    <a class="btn btn-outline-secondary" href="<?= e(ruta_url('gestion-patrimonial', ['seccion_patrimonial' => 'cap1'])) ?>">Volver a gestion patrimonial</a>
                                <?php else: ?>
                                    <a class="btn btn-outline-secondary" href="<?= e(ruta_url('credito-privado', ['menu_credito' => 'credito', 'hoja_credito' => 'simulacion'])) ?>">Volver a credito</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>





