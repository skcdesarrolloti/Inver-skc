<?php
$d = $datosFormulario ?? [];
$activosSeleccionados = is_array($d['activos_objetivo'] ?? null) ? $d['activos_objetivo'] : [];
$fnbTipos = is_array($d['tipos_operacion_fnb'] ?? null) ? $d['tipos_operacion_fnb'] : [];
if (empty($fnbTipos)) {
    $fnbTipos = ['mutuos_privados', 'compra_cartera', 'anticipos_flujos', 'financiacion_negocios_inmobiliarios'];
}
$participacionesNegocios = is_array($d['participaciones_negocios_json'] ?? null) ? $d['participaciones_negocios_json'] : [];
if (empty($participacionesNegocios)) {
    $participacionesNegocios = [[
        'nombre' => 'Proyecto Centro Comercial Norte',
        'tipo' => 'acciones',
        'porcentaje' => 20,
        'valor_inversion' => 350000000,
        'fecha_estimada' => date('Y-m-d'),
        'sustento' => 'Participacion estrategica por flujo estable y valorizacion.',
    ]];
}
$participacionesInmuebles = is_array($d['participaciones_inmuebles_json'] ?? null) ? $d['participaciones_inmuebles_json'] : [];
if (empty($participacionesInmuebles)) {
    $participacionesInmuebles = [[
        'descripcion_bien' => 'Participacion Torre Empresarial Centro',
        'porcentaje_participacion' => 35,
        'valor_inversion' => 1200000000,
        'fecha_estimada' => date('Y-m-d'),
        'sustento' => 'Activo prime con renta mensual y potencial de valorizacion.',
    ]];
}
$fmt = static function (mixed $valor): string {
    return number_format((float)$valor, 0, ',', '.');
};

$impactos = $salidaAutomatica['impactos'] ?? [];
$motorFnb = $salidaAutomatica['motor_fnb'] ?? null;
$simuladorMixto = $salidaAutomatica['simulador_mixto'] ?? null;
$alertaSimulador = trim((string)($simuladorMixto['alerta'] ?? ''));
$nombreMatrizVisual = trim((string)($subordinada['accionista_unico'] ?? $d['accionista_unico'] ?? 'Inmobiliaria KC SAS'));
$nombreSubordinadaVisual = trim((string)($subordinada['nombre'] ?? $d['nombre'] ?? 'Inversiones Inmobiliarias SAS'));
$estadoSubordinada = trim((string)($subordinada['estado'] ?? 'en proceso'));
$empresasSubordinadas = array_values(array_filter($empresas ?? [], static function (array $empresa): bool {
    return (string)($empresa['tipo'] ?? 'subordinada') === 'subordinada';
}));
$hojaInicial = (string)($_GET['hoja'] ?? 'hoja-1');
if (!in_array($hojaInicial, ['hoja-1', 'hoja-2', 'hoja-3', 'hoja-4'], true)) {
    $hojaInicial = 'hoja-1';
}
?>
<section class="row g-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h5 mb-1">Proyecto de empresa de inversiones inmobiliarias</h3>
                <p class="text-secondary small mb-0">Formulario estrategico patrimonial y de movilidad de capital privado.</p>
                <div class="mt-2">
                    <span class="badge text-bg-warning text-dark" id="estado-subordinada-badge">Estado: <?= e(ucfirst($estadoSubordinada)) ?></span>
                    <span class="small text-secondary ms-2" id="empresa-autosave-status"></span>
                </div>
            </div>

            <div class="card-body px-4 pb-4">
                <div class="alert alert-info border mb-4">
                    <div class="fw-semibold mb-1">Carga masiva desde Excel (CSV)</div>
                    <p class="small mb-3">Descarga la plantilla, diligencia una fila con tus datos reales y sube el archivo en formato CSV UTF-8. El sistema guarda y actualiza la subordinada actual.</p>
                                        <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center">
                        <a class="btn btn-outline-primary btn-sm" href="<?= e(ruta_url('descargar-plantilla-empresa')) ?>">
                            <i class="bi bi-file-earmark-arrow-down"></i> Descargar plantilla CSV
                        </a>
                        <form method="POST" action="<?= e(ruta_url('importar-empresa-excel')) ?>" enctype="multipart/form-data" class="d-flex flex-column flex-md-row gap-2 w-100">
                            <?= input_csrf() ?>
                            <input type="file" name="archivo_excel" class="form-control form-control-sm" accept=".csv,text/csv" required>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-upload"></i> Subir y guardar
                            </button>
                        </form>
                    </div>
                </div>

                <form id="form-empresa-estrategica" method="POST" action="<?= e(ruta_url('guardar-empresa')) ?>" class="row g-4">
                                        <?= input_csrf() ?>
                    <input type="hidden" name="hoja_actual_empresa" id="hoja_actual_empresa" value="<?= e($hojaInicial) ?>">

                    <div class="col-12">
                        <div class="empresa-hojas-nav" id="empresa-hojas-nav">
                            <button type="button" class="btn btn-outline-primary btn-sm js-hoja-empresa-btn active" data-hoja="hoja-1" data-bs-toggle="tooltip" title="Identidad de la empresa, objetivo, estrategia base y marco societario inicial.">1. Base estrategica</button>
                            <button type="button" class="btn btn-outline-primary btn-sm js-hoja-empresa-btn" data-hoja="hoja-2" data-bs-toggle="tooltip" title="Configuracion del motor FNB, nivel de riesgo y distribucion de capital.">2. Estrategia FNB</button>
                            <button type="button" class="btn btn-outline-primary btn-sm js-hoja-empresa-btn" data-hoja="hoja-3" data-bs-toggle="tooltip" title="Plan patrimonial, simulacion mixta y participaciones en negocios e inmuebles.">3. Patrimonio y participaciones</button>
                            <button type="button" class="btn btn-outline-primary btn-sm js-hoja-empresa-btn" data-hoja="hoja-4" data-bs-toggle="tooltip" title="Datos societarios finales y guardado para propuesta de asamblea.">4. Societario y cierre</button>
                        </div>
                        <p class="small text-secondary mt-2 mb-2">Navega por hojas para una captura ordenada y academica. El sistema conserva todos los datos en un solo formulario.</p>
                        <div class="empresa-barra-acciones">
                            <button type="submit" class="btn btn-primary btn-sm" name="accion_formulario" value="guardar">
                                <i class="bi bi-save"></i> Guardar borrador
                            </button>
                            <button type="submit" class="btn btn-success btn-sm" name="accion_formulario" value="generar_asamblea">
                                <i class="bi bi-file-earmark-check"></i> Guardar y generar proyecto asamblea
                            </button>
                        </div>
                        <p class="small text-secondary mt-2 mb-0">Puedes guardar desde cualquier hoja. Los campos en solo lectura se calculan automaticamente.</p>
                    </div>

                    <div class="empresa-hoja-wrapper js-hoja-empresa" data-hoja="hoja-1">

                    <div class="col-12">
                        <div class="empresa-guia-hoja">
                            <h4 class="empresa-guia-titulo">Hoja 1. Base estrategica</h4>
                            <div class="row g-2 small mb-0">
                                <div class="col-md-4"><strong>Objetivo:</strong> definir el proposito empresarial, alcance patrimonial y politica de capitalizacion para presentacion en asamblea.</div>
                                <div class="col-md-4"><strong>Parametriza socios:</strong> tipo societario, politica de aportes y lineamientos de crecimiento de largo plazo.</div>
                                <div class="col-md-4"><strong>Ejecuta analista:</strong> diligencia sustento tecnico de estrategia y mantiene trazabilidad de decisiones.</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nombre de la empresa subordinada</label>
                        <input type="text" class="form-control" name="nombre" id="nombre_empresa" value="<?= e($d['nombre'] ?? 'Inversiones Inmobiliarias SAS') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Empresa controlante (matriz / accionista unico)</label>
                        <input type="text" class="form-control" name="accionista_unico" id="accionista_unico" value="<?= e($d['accionista_unico'] ?? 'Inmobiliaria KC SAS') ?>" required>
                    </div>
                    <div class="col-12">
                        <div class="form-text">Este dato alimenta la estructura del grupo empresarial y el resumen para asamblea.</div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded border bg-light-subtle">
                            <h4 class="h6 mb-3">A. Tipo de empresa (muy importante)</h4>
                            <div class="d-flex flex-wrap gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo_sociedad" id="tipo_patrimonial" value="patrimonial" <?= (($d['tipo_sociedad'] ?? 'patrimonial') === 'patrimonial') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="tipo_patrimonial">Patrimonial</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo_sociedad" id="tipo_operativa" value="operativa" <?= (($d['tipo_sociedad'] ?? '') === 'operativa') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="tipo_operativa">Operativa</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tipo_sociedad" id="tipo_mixta" value="mixta" <?= (($d['tipo_sociedad'] ?? '') === 'mixta') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="tipo_mixta">Mixta</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">B. Objetivo de la empresa</label>
                        <textarea class="form-control" name="objetivo_empresa" rows="3" required><?= e($d['objetivo_empresa'] ?? '') ?></textarea>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded border">
                            <h4 class="h6 mb-3">C. Estrategia de inversion</h4>
                            <div class="row g-2">
                                <div class="col-md-6 col-lg-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="estrategia_activos_renta" id="estrategia_renta" value="1" <?= ((int)($d['estrategia_activos_renta'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="estrategia_renta">Activos de renta</label>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="estrategia_activos_valorizacion" id="estrategia_valorizacion" value="1" <?= ((int)($d['estrategia_activos_valorizacion'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="estrategia_valorizacion">Activos de valorizacion</label>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="estrategia_oportunidades" id="estrategia_oportunidades" value="1" <?= ((int)($d['estrategia_oportunidades'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="estrategia_oportunidades">Oportunidades (remodelacion, compra con descuento)</label>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="estrategia_proyectos_desarrollo" id="estrategia_proyectos_desarrollo" value="1" <?= ((int)($d['estrategia_proyectos_desarrollo'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="estrategia_proyectos_desarrollo">Proyectos de desarrollo</label>
                                    </div>
                                </div>
                                <div class="col-md-6 col-lg-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="estrategia_participacion_empresas" id="estrategia_participacion_empresas" value="1" <?= ((int)($d['estrategia_participacion_empresas'] ?? 1) === 1) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="estrategia_participacion_empresas">Participacion en acciones de empresas y otros negocios</label>
                                    </div>
                                    <p class="small text-muted mt-2 mb-0" id="mix_formula_aporte"></p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label">Sustento estrategico del analista</label>
                                <textarea class="form-control" name="estrategia_analista" rows="3" placeholder="Describe la tesis de inversion, criterios de seleccion y sustento por tipo de participacion."><?= e($d['estrategia_analista'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">D1. % utilidades netas de la matriz a capitalizar en la subordinada</label>
                        <input type="number" class="form-control" name="porcentaje_capitalizacion_matriz" min="0" max="100" step="0.01" value="<?= e((string)($d['porcentaje_capitalizacion_matriz'] ?? $d['porcentaje_minimo_capitalizacion'] ?? 100)) ?>" required>
                        <div class="form-text">Corresponde al porcentaje de utilidades netas de la inmobiliaria duena que se trasladan para construir patrimonio.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">D2. % utilidades netas generadas por la subordinada a capitalizar</label>
                        <input type="number" class="form-control" name="porcentaje_capitalizacion_subordinada" min="0" max="100" step="0.01" value="<?= e((string)($d['porcentaje_capitalizacion_subordinada'] ?? 100)) ?>" required>
                        <div class="form-text">Recomendado para estrategia patrimonial: 100% reinversion de utilidades netas.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">E. Frecuencia de capitalizacion</label>
                        <div class="d-flex gap-4 mt-2 flex-wrap">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="frecuencia_capitalizacion" id="freq_mensual" value="mensual" <?= (($d['frecuencia_capitalizacion'] ?? 'mensual') === 'mensual') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="freq_mensual">Mensual</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="frecuencia_capitalizacion" id="freq_trimestral" value="trimestral" <?= (($d['frecuencia_capitalizacion'] ?? '') === 'trimestral') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="freq_trimestral">Trimestral</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="frecuencia_capitalizacion" id="freq_anual" value="anual" <?= (($d['frecuencia_capitalizacion'] ?? '') === 'anual') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="freq_anual">Anual</label>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">F. Tipo de aporte</label>
                        <div class="d-flex gap-4 mt-2 flex-wrap">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="metodo_aporte" id="aporte_directo" value="capital_directo" <?= (($d['metodo_aporte'] ?? '') === 'capital_directo') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="aporte_directo">Capital directo</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="metodo_aporte" id="aporte_futuras" value="futuras_capitalizaciones" <?= (($d['metodo_aporte'] ?? 'futuras_capitalizaciones') === 'futuras_capitalizaciones') ? 'checked' : '' ?>>
                                <label class="form-check-label" for="aporte_futuras">Aportes para futuras capitalizaciones</label>
                            </div>
                        </div>
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label">Origen de recursos del aporte</label>
                                <select class="form-select" name="origen_recursos_aporte" id="origen_recursos_aporte">
                                    <option value="matriz" <?= (($d['origen_recursos_aporte'] ?? 'matriz') === 'matriz') ? 'selected' : '' ?>>Aportes desde empresa matriz</option>
                                    <option value="subordinada" <?= (($d['origen_recursos_aporte'] ?? '') === 'subordinada') ? 'selected' : '' ?>>Recursos generados por la subordinada</option>
                                    <option value="mixto" <?= (($d['origen_recursos_aporte'] ?? '') === 'mixto') ? 'selected' : '' ?>>Mixto (matriz + subordinada)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-light border small mb-0 h-100 d-flex align-items-center">
                                    <div>
                                        <strong>Alcance sugerido:</strong> cuando los recursos vienen de otra empresa del grupo, normalmente se registra como <em>aportes para futuras capitalizaciones</em> y luego se formaliza el aumento de capital.
                                    </div>
                                    <p class="small text-muted mt-2 mb-0" id="mix_formula_aporte"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Objeto social</label>
                        <textarea class="form-control" name="objeto_social" rows="10" required><?= e($d['objeto_social'] ?? '') ?></textarea>
                    </div>
                                        </div>

                    <div class="empresa-hoja-wrapper js-hoja-empresa" data-hoja="hoja-2">
                    <div class="col-12">
                        <h4 class="empresa-guia-titulo mb-1">Hoja 2. Estrategia FNB</h4>
                        <p class="small text-secondary mb-2">Configura el marco FNB que usara el analista para originar y controlar operaciones privadas.</p>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded border bg-light-subtle">
                            <h4 class="h6 mb-3">Movilidad de capital y estrategia FNB</h4>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">A. Activar estrategia FNB</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="activar_fnb" id="activar_fnb_si" value="si" <?= ((int)($d['activar_fnb'] ?? 0) === 1) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="activar_fnb_si">Si</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="activar_fnb" id="activar_fnb_no" value="no" <?= ((int)($d['activar_fnb'] ?? 0) !== 1) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="activar_fnb_no">No</label>
                                        </div>
                                    </div>
                                </div>

                                <div id="bloque-fnb-detalle" class="col-12 row g-3 m-0">
                                    <div class="col-md-4">
                                        <label class="form-label">
                                            B. Nivel de estrategia FNB
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Define madurez operativa FNB: Basico = operaciones puntuales; Estructurado = portafolio con politica, seguimiento y metas." tabindex="0"></i>
                                        </label>
                                        <select class="form-select" name="nivel_fnb" id="nivel_fnb">
                                            <option value="basico" <?= (($d['nivel_fnb'] ?? 'basico') === 'basico') ? 'selected' : '' ?>>Basico (operaciones puntuales)</option>
                                            <option value="estructurado" <?= (($d['nivel_fnb'] ?? '') === 'estructurado') ? 'selected' : '' ?>>Estructurado (portafolio de inversion)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">
                                            D. Tasa promedio esperada (%)
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Tasa nominal promedio esperada por operacion FNB antes de incobrabilidad y costos de gestion." tabindex="0"></i>
                                        </label>
                                        <input type="number" class="form-control" name="tasa_fnb" id="tasa_fnb" min="0" max="100" step="0.01" value="<?= e((string)($d['tasa_fnb'] ?? 13)) ?>">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">
                                            E. Plazo promedio (meses)
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Tiempo promedio de recuperacion de capital por operacion FNB, medido en meses." tabindex="0"></i>
                                        </label>
                                        <input type="number" class="form-control" name="plazo_fnb" id="plazo_fnb" min="0" max="240" step="1" value="<?= e((string)($d['plazo_fnb'] ?? 0)) ?>">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">
                                            F. Nivel de riesgo
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Clasifique por probabilidad de incumplimiento, calidad de garantias y liquidez del deudor." tabindex="0"></i>
                                        </label>
                                        <select class="form-select" name="riesgo_fnb" id="riesgo_fnb">
                                            <option value="bajo" <?= (($d['riesgo_fnb'] ?? '') === 'bajo') ? 'selected' : '' ?>>Bajo</option>
                                            <option value="medio" <?= (($d['riesgo_fnb'] ?? 'medio') === 'medio') ? 'selected' : '' ?>>Medio</option>
                                            <option value="alto" <?= (($d['riesgo_fnb'] ?? '') === 'alto') ? 'selected' : '' ?>>Alto</option>
                                        </select>
                                        <div class="form-text">
                                            Guia rapida: <strong>Bajo</strong> (garantias solidas y mora historica baja), <strong>Medio</strong> (garantias parciales o flujo variable), <strong>Alto</strong> (sin garantias suficientes o alta incertidumbre de pago).
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">
                                            G. % del capital destinado a FNB
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Porcentaje del capital total del vehiculo que se asignara al componente FNB." tabindex="0"></i>
                                        </label>
                                        <input type="number" class="form-control" name="porcentaje_fnb" id="porcentaje_fnb" min="0" max="100" step="0.01" value="<?= e((string)($d['porcentaje_fnb'] ?? 30)) ?>">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">
                                            H. Rotacion esperada (veces/ano)
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Numero de ciclos al ano en que el capital FNB se recupera y se vuelve a colocar." tabindex="0"></i>
                                        </label>
                                        <input type="number" class="form-control" name="rotacion_fnb" id="rotacion_fnb" min="0" max="24" step="0.01" value="<?= e((string)($d['rotacion_fnb'] ?? 1)) ?>">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">
                                            C. Tipo de operaciones FNB
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Seleccione las operaciones privadas que realmente ejecutara la sociedad con recursos propios o vinculados." tabindex="0"></i>
                                        </label>
                                        <div class="row g-2">
                                            <?php
                                            $tipos = [
                                                'mutuos_privados' => 'Mutuos privados',
                                                'compra_cartera' => 'Compra de cartera',
                                                'anticipos_flujos' => 'Anticipos sobre flujos',
                                                'financiacion_negocios_inmobiliarios' => 'Financiacion de negocios inmobiliarios',
                                                'inversion_instrumentos_permitidos' => 'Inversion en instrumentos financieros permitidos',
                                                'otros' => 'Otros',
                                            ];
                                            foreach ($tipos as $clave => $label):
                                            ?>
                                                <div class="col-md-6">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="tipos_operacion_fnb[]" id="fnb_<?= e($clave) ?>" value="<?= e($clave) ?>" <?= in_array($clave, $fnbTipos, true) ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="fnb_<?= e($clave) ?>"><?= e($label) ?></label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">
                                            I. Observaciones o politica interna FNB
                                            <i class="bi bi-question-circle-fill text-primary ms-1" data-bs-toggle="tooltip" data-bs-placement="top" title="Defina criterios internos: limites, garantias minimas, sectores objetivo, cupos, aprobaciones y controles." tabindex="0"></i>
                                        </label>
                                        <textarea class="form-control" name="politica_fnb" id="politica_fnb" rows="2"><?= e($d['politica_fnb'] ?? '') ?></textarea>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="alert alert-warning small mb-0">
                                        Nota: Las operaciones FNB se realizaran exclusivamente con recursos propios o vinculados, bajo esquemas privados, sin captacion de recursos del publico ni ofrecimiento masivo de servicios financieros. Campos de resultado (rentabilidad ponderada y proyecciones) se calculan de forma automatica.
                                    </div>
                                    <p class="small text-muted mt-2 mb-0" id="mix_formula_aporte"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded border">
                            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-2">
                                <h4 class="h6 mb-0">Distribucion estrategica del capital</h4>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn-aplicar-distribucion-sugerida">Aplicar sugerencia 70/30</button>
                            </div>
                            <p class="small text-secondary mb-3">Sugerencia inicial: 70% inmobiliario y 30% FNB. Rentabilidad esperada: 10% inmobiliaria y 13% FNB.</p>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">% destinado a activos inmobiliarios</label>
                                    <input type="number" class="form-control" name="porcentaje_inmobiliario" id="porcentaje_inmobiliario" min="0" max="100" step="0.01" value="<?= e((string)($d['porcentaje_inmobiliario'] ?? 70)) ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">% destinado a FNB</label>
                                    <input type="number" class="form-control" name="porcentaje_fnb_distribucion" id="porcentaje_fnb_distribucion" min="0" max="100" step="0.01" value="<?= e((string)($d['porcentaje_fnb'] ?? 30)) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Rentabilidad esperada inmobiliaria (%)</label>
                                    <input type="number" class="form-control" name="rentabilidad_inmobiliaria" id="rentabilidad_inmobiliaria" min="0" max="100" step="0.01" value="<?= e((string)($d['rentabilidad_inmobiliaria'] ?? 10)) ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Rentabilidad esperada FNB (%)</label>
                                    <input type="number" class="form-control" name="rentabilidad_fnb" id="rentabilidad_fnb" min="0" max="100" step="0.01" value="<?= e((string)($d['tasa_fnb'] ?? 13)) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Rentabilidad ponderada del portafolio (%)</label>
                                    <input type="number" class="form-control" name="rentabilidad_ponderada" id="rentabilidad_ponderada" value="<?= e((string)($d['rentabilidad_ponderada'] ?? 0)) ?>" readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                                        </div>

                    <div class="empresa-hoja-wrapper js-hoja-empresa" data-hoja="hoja-3">
                    <div class="col-12">
                        <h4 class="empresa-guia-titulo mb-1">Hoja 3. Patrimonio y participaciones</h4>
                        <p class="small text-secondary mb-2">Proyecta capital con crecimiento anual del aporte y registra oportunidades de inversion.</p>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded border bg-light-subtle">
                            <h4 class="h6 mb-3">Plan de construccion de patrimonio</h4>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Aporte mensual estimado (COP)</label>
                                    <input type="text" class="form-control js-moneda" name="aporte_mensual_estimado" id="aporte_mensual_estimado" value="<?= e($fmt($d['aporte_mensual_estimado'] ?? 20000000)) ?>" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Aporte anual base (ano 1)</label>
                                    <input type="text" class="form-control js-moneda" name="aporte_anual_estimado" id="aporte_anual_estimado" value="<?= e($fmt($d['aporte_anual_estimado'] ?? 240000000)) ?>" readonly>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Rentabilidad esperada global (%)</label>
                                    <input type="number" class="form-control" name="rentabilidad_esperada" id="rentabilidad_esperada" min="0" max="100" step="0.01" value="<?= e((string)($d['rentabilidad_esperada'] ?? 0)) ?>" readonly>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Crecimiento anual del aporte (%)</label>
                                    <input type="number" class="form-control" name="tasa_crecimiento_aporte" id="tasa_crecimiento_aporte" min="0" max="100" step="0.01" value="<?= e((string)($d['tasa_crecimiento_aporte'] ?? 8)) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Horizonte (anos)</label>
                                    <input type="number" class="form-control" name="horizonte_anios" id="horizonte_anios" min="1" max="50" step="1" value="<?= e((string)($d['horizonte_anios'] ?? 10)) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label d-block">Incluir capital inicial de constitucion</label>
                                    <div class="d-flex gap-3 mt-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="incluir_capital_inicial" id="incluir_capital_inicial_si" value="si" <?= ((int)($d['incluir_capital_inicial'] ?? 0) === 1) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="incluir_capital_inicial_si">Si</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="incluir_capital_inicial" id="incluir_capital_inicial_no" value="no" <?= ((int)($d['incluir_capital_inicial'] ?? 0) !== 1) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="incluir_capital_inicial_no">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gastos de constitucion inicial (COP)</label>
                                    <input type="text" class="form-control js-moneda" name="gastos_constitucion_inicial" id="gastos_constitucion_inicial" value="<?= e($fmt($d['gastos_constitucion_inicial'] ?? 0)) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Crecimiento anual de gastos (%)</label>
                                    <input type="number" class="form-control" name="tasa_crecimiento_gastos" id="tasa_crecimiento_gastos" min="0" max="100" step="0.01" value="<?= e((string)($d['tasa_crecimiento_gastos'] ?? 5)) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gastos operativos base (ano 1) (COP)</label>
                                    <input type="text" class="form-control js-moneda" name="gastos_operativos_anio1" id="gastos_operativos_anio1" value="<?= e($fmt($d['gastos_operativos_anio1'] ?? ($d['costos_anuales_funcionamiento'] ?? 65000000))) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Capital inicial neto usado (proyeccion)</label>
                                    <input type="text" class="form-control js-moneda" id="capital_inicial_neto_proyeccion" value="0" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gastos acumulados del horizonte (estimado)</label>
                                    <input type="text" class="form-control js-moneda" id="gastos_acumulados_proyectados" value="0" readonly>
                                </div>

                                <div class="col-md-3 js-fnb-field">
                                    <label class="form-label">Capital destinado a FNB (ano 1)</label>
                                    <input type="text" class="form-control js-moneda" name="capital_fnb_anual" id="capital_fnb_anual" value="<?= e($fmt($d['capital_fnb_anual'] ?? 0)) ?>" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Capital destinado a inversion inmobiliaria (ano 1)</label>
                                    <input type="text" class="form-control js-moneda" name="capital_inmobiliario_anual" id="capital_inmobiliario_anual" value="<?= e($fmt($d['capital_inmobiliario_anual'] ?? 0)) ?>" readonly>
                                </div>
                                <div class="col-md-3 js-fnb-field">
                                    <label class="form-label">Rendimiento esperado componente FNB (ano 1)</label>
                                    <input type="text" class="form-control js-moneda" id="rendimiento_fnb_anual" value="0" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Rendimiento esperado componente inmobiliario (ano 1)</label>
                                    <input type="text" class="form-control js-moneda" id="rendimiento_inm_anual" value="0" readonly>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Capital acumulado proyectado total</label>
                                    <input type="text" class="form-control js-moneda" name="capital_proyectado" id="capital_proyectado" value="<?= e($fmt($d['capital_proyectado'] ?? 0)) ?>" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Capital acumulado proyectado inmobiliario</label>
                                    <input type="text" class="form-control js-moneda" name="capital_proyectado_inmobiliario" id="capital_proyectado_inmobiliario" value="<?= e($fmt($d['capital_proyectado_inmobiliario'] ?? 0)) ?>" readonly>
                                </div>
                                <div class="col-md-4 js-fnb-field">
                                    <label class="form-label">Capital acumulado proyectado FNB</label>
                                    <input type="text" class="form-control js-moneda" name="capital_proyectado_fnb" id="capital_proyectado_fnb" value="<?= e($fmt($d['capital_proyectado_fnb'] ?? 0)) ?>" readonly>
                                </div>

                                <div class="col-md-6 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-primary w-100" id="btn-simular-crecimiento">
                                        <i class="bi bi-graph-up-arrow"></i> Simular crecimiento a 10 anos
                                    </button>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-success w-100" id="btn-simular-mixto">
                                        <i class="bi bi-bar-chart"></i> Simular estrategia mixta
                                    </button>
                                </div>
                            </div>

                            <div id="resultado-simulador-mixto" class="mt-3 <?= $simuladorMixto ? '' : 'd-none' ?>">
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered align-middle mb-2">
                                        <thead>
                                            <tr>
                                                <th>Escenario</th>
                                                <th>Aporte anual (ano 1)</th>
                                                <th>Crec. aporte</th>
                                                <th>Rentabilidad anual</th>
                                                <th>Rotacion FNB</th>
                                                <th>Capital 1 ano</th>
                                                <th>Capital 5 anos</th>
                                                <th>Capital 10 anos</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Solo inmobiliario</td>
                                                <td id="mix_aporte_inm"><?= e(formato_moneda($simuladorMixto['Solo inmobiliario']['aporte_anual'] ?? 0)) ?></td>
                                                <td id="mix_crec_inm"><?= e(number_format((float)($simuladorMixto['Solo inmobiliario']['crecimiento_aporte'] ?? 0), 2, ',', '.')) ?>%</td>
                                                <td id="mix_rent_inm"><?= e((string)($simuladorMixto['Solo inmobiliario']['rentabilidad_anual'] ?? 0)) ?>%</td>
                                                <td id="mix_rot_inm"><?= e(number_format((float)($simuladorMixto['Solo inmobiliario']['rotacion_fnb'] ?? 0), 2, ',', '.')) ?></td>
                                                <td id="mix_cap1_inm"><?= e(formato_moneda($simuladorMixto['Solo inmobiliario']['capital_1'] ?? 0)) ?></td>
                                                <td id="mix_cap5_inm"><?= e(formato_moneda($simuladorMixto['Solo inmobiliario']['capital_5'] ?? 0)) ?></td>
                                                <td id="mix_cap10_inm"><?= e(formato_moneda($simuladorMixto['Solo inmobiliario']['capital_10'] ?? 0)) ?></td>
                                            </tr>
                                            <tr>
                                                <td>Solo FNB</td>
                                                <td id="mix_aporte_fnb"><?= e(formato_moneda($simuladorMixto['Solo FNB']['aporte_anual'] ?? 0)) ?></td>
                                                <td id="mix_crec_fnb"><?= e(number_format((float)($simuladorMixto['Solo FNB']['crecimiento_aporte'] ?? 0), 2, ',', '.')) ?>%</td>
                                                <td id="mix_rent_fnb"><?= e((string)($simuladorMixto['Solo FNB']['rentabilidad_anual'] ?? 0)) ?>%</td>
                                                <td id="mix_rot_fnb"><?= e(number_format((float)($simuladorMixto['Solo FNB']['rotacion_fnb'] ?? 0), 2, ',', '.')) ?></td>
                                                <td id="mix_cap1_fnb"><?= e(formato_moneda($simuladorMixto['Solo FNB']['capital_1'] ?? 0)) ?></td>
                                                <td id="mix_cap5_fnb"><?= e(formato_moneda($simuladorMixto['Solo FNB']['capital_5'] ?? 0)) ?></td>
                                                <td id="mix_cap10_fnb"><?= e(formato_moneda($simuladorMixto['Solo FNB']['capital_10'] ?? 0)) ?></td>
                                            </tr>
                                            <tr>
                                                <td>Mixto</td>
                                                <td id="mix_aporte_mix"><?= e(formato_moneda($simuladorMixto['Mixto']['aporte_anual'] ?? 0)) ?></td>
                                                <td id="mix_crec_mix"><?= e(number_format((float)($simuladorMixto['Mixto']['crecimiento_aporte'] ?? 0), 2, ',', '.')) ?>%</td>
                                                <td id="mix_rent_mix"><?= e((string)($simuladorMixto['Mixto']['rentabilidad_anual'] ?? 0)) ?>%</td>
                                                <td id="mix_rot_mix"><?= e(number_format((float)($simuladorMixto['Mixto']['rotacion_fnb'] ?? 0), 2, ',', '.')) ?></td>
                                                <td id="mix_cap1_mix"><?= e(formato_moneda($simuladorMixto['Mixto']['capital_1'] ?? 0)) ?></td>
                                                <td id="mix_cap5_mix"><?= e(formato_moneda($simuladorMixto['Mixto']['capital_5'] ?? 0)) ?></td>
                                                <td id="mix_cap10_mix"><?= e(formato_moneda($simuladorMixto['Mixto']['capital_10'] ?? 0)) ?></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="alert alert-warning small <?= $alertaSimulador !== '' ? '' : 'd-none' ?> mb-2" id="mix_alerta">
                                    <?= e($alertaSimulador) ?>
                                </div>
                                <div class="alert alert-info small mb-0" id="mix_recomendacion">
                                    Recomendacion automatica: <strong><?= e($simuladorMixto['recomendacion']['escenario'] ?? '-') ?></strong>
                                </div>
                                <div class="mt-3">
                                    <h5 class="h6 mb-2">Serie anual de calculo (capital y rendimiento por escenario)</h5>
                                    <p class="small text-secondary mb-2">Esta serie muestra aporte, incremento del aporte, gastos, rendimiento y capital final de cada ano para auditar el resultado. El aporte anual crece de forma compuesta sobre el valor del ano anterior.</p>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped table-bordered align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Ano</th>
                                                    <th>Aporte del ano</th>
                                                    <th>Incremento aporte vs ano anterior</th>
                                                    <th>Gastos del ano</th>
                                                    <th>Rendimiento ano solo inmobiliario</th>
                                                    <th>Rendimiento ano solo FNB</th>
                                                    <th>Rendimiento ano mixto</th>
                                                    <th>Capital final solo inmobiliario</th>
                                                    <th>Capital final solo FNB</th>
                                                    <th>Capital final mixto</th>
                                                </tr>
                                            </thead>
                                            <tbody id="serie_mixto_body"></tbody>
                                        </table>
                                    </div>
                                    <p class="small text-muted mt-2 mb-0" id="mix_formula_aporte"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded border">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h4 class="h6 mb-0">Participacion en empresas y otros negocios</h4>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn-add-participacion-negocio">
                                    <i class="bi bi-plus-circle"></i> Agregar participacion
                                </button>
                            </div>
                            <div class="table-responsive participaciones-table-wrap">
                                <table class="table table-sm align-middle tabla-participaciones tabla-participaciones-negocio" id="tabla-participaciones-negocio">
                                    <thead>
                                        <tr>
                                            <th>Empresa / negocio</th>
                                            <th>Tipo</th>
                                            <th>% participacion</th>
                                            <th>Valor inversion (COP)</th>
                                            <th>Fecha estimada</th>
                                            <th>Sustento</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="participaciones-negocio-body">
                                        <?php foreach ($participacionesNegocios as $fila): ?>
                                            <tr>
                                                <td><input type="text" class="form-control" name="participacion_negocio_nombre[]" value="<?= e((string)($fila['nombre'] ?? '')) ?>" placeholder="Ej: Proyecto Centro Comercial Norte"></td>
                                                <td>
                                                    <select class="form-select" name="participacion_negocio_tipo[]">
                                                        <?php $tipoNeg = (string)($fila['tipo'] ?? 'acciones'); ?>
                                                        <option value="acciones" <?= ($tipoNeg === 'acciones') ? 'selected' : '' ?>>Acciones</option>
                                                        <option value="participacion" <?= ($tipoNeg === 'participacion') ? 'selected' : '' ?>>Participacion societaria</option>
                                                        <option value="vehiculo" <?= ($tipoNeg === 'vehiculo') ? 'selected' : '' ?>>Vehiculo de inversion</option>
                                                        <option value="otro" <?= ($tipoNeg === 'otro') ? 'selected' : '' ?>>Otro</option>
                                                    </select>
                                                </td>
                                                <td><input type="number" class="form-control" name="participacion_negocio_porcentaje[]" min="0" max="100" step="0.01" value="<?= e((string)($fila['porcentaje'] ?? 0)) ?>"></td>
                                                <td><input type="text" class="form-control js-moneda" name="participacion_negocio_valor[]" value="<?= e($fmt($fila['valor_inversion'] ?? 0)) ?>"></td>
                                                <td><input type="date" class="form-control" name="participacion_negocio_fecha[]" value="<?= e((string)($fila['fecha_estimada'] ?? '')) ?>"></td>
                                                <td><textarea class="form-control" name="participacion_negocio_sustento[]" rows="2" placeholder="Tesis, riesgo y retorno esperado"><?= e((string)($fila['sustento'] ?? '')) ?></textarea></td>
                                                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger js-remove-row"><i class="bi bi-trash"></i></button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded border">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h4 class="h6 mb-0">Participacion de bienes inmuebles</h4>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn-add-participacion-inmueble">
                                    <i class="bi bi-plus-circle"></i> Agregar participacion inmueble
                                </button>
                            </div>
                            <div class="table-responsive participaciones-table-wrap">
                                <table class="table table-sm align-middle tabla-participaciones tabla-participaciones-inmueble" id="tabla-participaciones-inmueble">
                                    <thead>
                                        <tr>
                                            <th>Bien inmueble / proyecto</th>
                                            <th>% participacion</th>
                                            <th>Valor inversion (COP)</th>
                                            <th>Fecha estimada</th>
                                            <th>Sustento</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="participaciones-inmueble-body">
                                        <?php foreach ($participacionesInmuebles as $fila): ?>
                                            <tr>
                                                <td><input type="text" class="form-control" name="participacion_inmueble_descripcion[]" value="<?= e((string)($fila['descripcion_bien'] ?? '')) ?>" placeholder="Ej: Participacion Torre Empresarial Centro"></td>
                                                <td><input type="number" class="form-control" name="participacion_inmueble_porcentaje[]" min="0" max="100" step="0.01" value="<?= e((string)($fila['porcentaje_participacion'] ?? 0)) ?>"></td>
                                                <td><input type="text" class="form-control js-moneda" name="participacion_inmueble_valor[]" value="<?= e($fmt($fila['valor_inversion'] ?? 0)) ?>"></td>
                                                <td><input type="date" class="form-control" name="participacion_inmueble_fecha[]" value="<?= e((string)($fila['fecha_estimada'] ?? '')) ?>"></td>
                                                <td><textarea class="form-control" name="participacion_inmueble_sustento[]" rows="2" placeholder="Sustento de inversion y flujo esperado"><?= e((string)($fila['sustento'] ?? '')) ?></textarea></td>
                                                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger js-remove-row"><i class="bi bi-trash"></i></button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Estrategia tributaria</label>
                        <textarea class="form-control" name="estrategia_tributaria" rows="3" required><?= e($d['estrategia_tributaria'] ?? '') ?></textarea>
                    </div>

                    <div class="col-12">
                        <div class="p-3 rounded border">
                            <h4 class="h6 mb-3">Traslado de inmuebles</h4>
                            <div class="d-flex gap-4 mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="proyecta_traslado_inmuebles" id="traslado_si" value="si" <?= ((int)($d['proyecta_traslado_inmuebles'] ?? 0) === 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="traslado_si">Si</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="proyecta_traslado_inmuebles" id="traslado_no" value="no" <?= ((int)($d['proyecta_traslado_inmuebles'] ?? 0) !== 1) ? 'checked' : '' ?>><label class="form-check-label" for="traslado_no">No</label>
                                </div>
                            </div>

                            <div id="bloque-traslado-detalle" class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Metodo</label>
                                    <input type="text" class="form-control" name="metodo_traslado" value="<?= e($d['metodo_traslado'] ?? 'aporte en especie') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Fundamento</label>
                                    <input type="text" class="form-control" name="fundamento_traslado" value="<?= e($d['fundamento_traslado'] ?? 'Articulo 319 ET') ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Listado de inmuebles</label>
                                    <textarea class="form-control" name="inmuebles_traslado" rows="2" placeholder="Ejemplo: Edificio Norte, Bodega Occidente"><?= e($d['inmuebles_traslado'] ?? '') ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Concepto orientativo Articulo 319 ET</label>
                                    <textarea class="form-control" name="concepto_art_319" rows="3"><?= e($d['concepto_art_319'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contabilizacion en empresa aportante</label>
                                    <textarea class="form-control" name="contabilizacion_aportante" rows="3"><?= e($d['contabilizacion_aportante'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contabilizacion en empresa receptora</label>
                                    <textarea class="form-control" name="contabilizacion_receptora" rows="3"><?= e($d['contabilizacion_receptora'] ?? '') ?></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Costo del traslado a nivel empresa (COP)</label>
                                    <input type="text" class="form-control js-moneda" name="costo_traslado_empresa" id="costo_traslado_empresa" value="<?= e($fmt($d['costo_traslado_empresa'] ?? 0)) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gastos notariales estimados (COP)</label>
                                    <input type="text" class="form-control js-moneda" name="gastos_notariales" id="gastos_notariales" value="<?= e($fmt($d['gastos_notariales'] ?? 0)) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gastos de registro estimados (COP)</label>
                                    <input type="text" class="form-control js-moneda" name="gastos_registro" id="gastos_registro" value="<?= e($fmt($d['gastos_registro'] ?? 0)) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Documentos soporte para trazabilidad y posible visita DIAN</label>
                                    <textarea class="form-control" name="documentos_soporte_dian" rows="3"><?= e($d['documentos_soporte_dian'] ?? '') ?></textarea>
                                </div>
                                <div class="col-12">
                                    <div class="alert alert-warning small mb-0">
                                        Nota: Este bloque es orientativo y no reemplaza asesoria legal o tributaria especializada. Las operaciones deben documentarse con soporte societario, contable y tributario.
                                    </div>
                                    <p class="small text-muted mt-2 mb-0" id="mix_formula_aporte"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                                        </div>

                    <div class="empresa-hoja-wrapper js-hoja-empresa" data-hoja="hoja-4">
                    <div class="col-12">
                        <h4 class="empresa-guia-titulo mb-1">Hoja 4. Societario y cierre</h4>
                        <p class="small text-secondary mb-2">Cierra la estructura de capital y guarda la version final para asamblea.</p>
                    </div>
                    <div class="col-12">
                        <h4 class="h6 mb-3">Datos societarios sugeridos</h4>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Capital autorizado (COP)</label>
                                <input type="text" class="form-control js-moneda" name="capital_autorizado" id="capital_autorizado" value="<?= e($fmt($d['capital_autorizado'] ?? 100000000)) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Capital suscrito (COP)</label>
                                <input type="text" class="form-control js-moneda" name="capital_suscrito" id="capital_suscrito" value="<?= e($fmt($d['capital_suscrito'] ?? 10000000)) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Capital pagado (COP)</label>
                                <input type="text" class="form-control js-moneda" name="capital_pagado" id="capital_pagado" value="<?= e($fmt($d['capital_pagado'] ?? 10000000)) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Numero de acciones</label>
                                <input type="text" class="form-control js-moneda" name="numero_acciones" id="numero_acciones" value="<?= e($fmt($d['numero_acciones'] ?? 10000)) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Valor nominal por accion (COP)</label>
                                <input type="text" class="form-control js-moneda" name="valor_nominal" id="valor_nominal" value="<?= e($fmt($d['valor_nominal'] ?? 1000)) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Porcentaje de propiedad (%)</label>
                                <input type="number" class="form-control" name="porcentaje_propiedad" value="<?= e((string)($d['porcentaje_propiedad'] ?? 100)) ?>" min="0" max="100" step="0.01" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Empresa controlante (definida en Hoja 1)</label>
                                <input type="text" class="form-control" id="accionista_unico_resumen" value="<?= e($d['accionista_unico'] ?? 'Inmobiliaria KC SAS') ?>" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fecha de creacion</label>
                                <input type="date" class="form-control" name="fecha_creacion" value="<?= e((string)($d['fecha_creacion'] ?? date('Y-m-d'))) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Costos anuales de funcionamiento (COP)</label>
                                <input type="text" class="form-control js-moneda" name="costos_anuales_funcionamiento" value="<?= e($fmt($d['costos_anuales_funcionamiento'] ?? 65000000)) ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary" name="accion_formulario" value="guardar">
                            <i class="bi bi-save"></i> Guardar estructura societaria
                        </button>
                        <button type="submit" class="btn btn-success" name="accion_formulario" value="generar_asamblea">
                            <i class="bi bi-file-earmark-check"></i> Generar proyecto para asamblea
                        </button>
                        <a href="<?= e(ruta_url('dashboard')) ?>" class="btn btn-outline-secondary">Volver al dashboard</a>
                    </div>
                    </div>
                </form>

                <div class="mt-4 pt-3 border-top">
                    <h3 class="h6 mb-1">Subordinadas registradas</h3>
                    <p class="small text-secondary mb-2">Se listan solo empresas tipo subordinada del proyecto (no incluye la matriz demo).</p>
                    <div class="table-responsive">
                        <table class="table align-middle table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Empresa</th>
                                    <th>Tipo societario</th>
                                    <th>Estado</th>
                                    <th>Capital pagado</th>
                                    <th>FNB</th>
                                    <th>% FNB</th>
                                    <th>Rentabilidad ponderada</th>
                                    <th>Capital proyectado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($empresasSubordinadas)): ?>
                                    <?php foreach ($empresasSubordinadas as $empresa): ?>
                                        <tr>
                                            <td><?= e($empresa['nombre']) ?></td>
                                            <td><span class="badge text-bg-light text-dark"><?= e(ucfirst((string)($empresa['tipo_sociedad'] ?? $empresa['tipo'] ?? 'subordinada'))) ?></span></td>
                                            <td><span class="badge text-bg-warning text-dark"><?= e(ucfirst((string)($empresa['estado'] ?? 'en proceso'))) ?></span></td>
                                            <td><?= e(formato_moneda($empresa['capital_pagado'])) ?></td>
                                            <td><?= ((int)($empresa['activar_fnb'] ?? 0) === 1) ? '<span class="badge text-bg-success">Si</span>' : '<span class="badge text-bg-secondary">No</span>' ?></td>
                                            <td><?= e(number_format((float)($empresa['porcentaje_fnb'] ?? 0), 2, ',', '.')) ?>%</td>
                                            <td><?= e(number_format((float)($empresa['rentabilidad_ponderada'] ?? 0), 2, ',', '.')) ?>%</td>
                                            <td><?= e(formato_moneda($empresa['capital_proyectado'] ?? 0)) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-secondary">No hay empresas registradas aun.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 mt-2 js-solo-hoja-1">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Resumen societario automatico</h3>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if ($resumenSocietario): ?>
                    <p class="mb-0"><?= e($resumenSocietario) ?></p>
                <?php else: ?>
                    <p class="text-secondary mb-0">Aun no existe una subordinada registrada en el sistema.</p>
                <?php endif; ?>
            </div>
        </div>

        <div id="proyecto-asamblea" class="card border-0 shadow-sm mb-4 <?= $mostrarProyectoAsamblea ? 'card-highlight' : '' ?>">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Salida automatica estrategica</h3>
                <p class="small text-secondary mb-0">Resumen ejecutivo, estructura e impacto</p>
            </div>
            <div class="card-body px-4 pb-4">
                <?php if ($salidaAutomatica): ?>
                    <h4 class="h6 text-primary">Resumen ejecutivo</h4>
                    <p class="small mb-3"><?= e($salidaAutomatica['resumen_ejecutivo'] ?? '') ?></p>

                    <h4 class="h6 text-primary">Estructura del grupo</h4>
                    <div class="org-node mb-2">
                        <strong id="org_matriz_auto"><?= e($nombreMatrizVisual) ?></strong>
                        <small>Matriz operativa</small>
                    </div>
                    <div class="org-link"></div>
                    <div class="org-node org-node-secondary mb-3">
                        <strong id="org_sub_auto"><?= e($nombreSubordinadaVisual) ?></strong>
                        <small>Subordinada patrimonial y de inversion privada</small>
                    </div>

                    <h4 class="h6 text-primary">Impacto estrategico</h4>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($impactos as $impacto): ?>
                            <li class="list-group-item px-0 py-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span><?= e($impacto) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-secondary mb-0">Guarda la estructura o genera proyecto para asamblea para visualizar la salida automatica.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Motor FNB</h3>
            </div>
            <div class="card-body px-4 pb-4 small">
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>Estrategia activada</span>
                    <strong><?= e((string)($motorFnb['activar_fnb'] ?? 'No')) ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>Nivel</span>
                    <strong><?= e((string)($motorFnb['nivel_fnb'] ?? 'Basico')) ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>Tasa esperada</span>
                    <strong><?= e((string)($motorFnb['tasa_fnb'] ?? 0)) ?>%</strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>Riesgo</span>
                    <strong><?= e((string)($motorFnb['riesgo_fnb'] ?? 'Medio')) ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>Rotacion</span>
                    <strong><?= e((string)($motorFnb['rotacion_fnb'] ?? 0)) ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <span>% capital FNB</span>
                    <strong><?= e((string)($motorFnb['porcentaje_fnb'] ?? 0)) ?>%</strong>
                </div>
                <div class="d-flex justify-content-between py-2">
                    <span>Rentabilidad ponderada</span>
                    <strong><?= e((string)($motorFnb['rentabilidad_ponderada'] ?? 0)) ?>%</strong>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 pt-4 px-4">
                <h3 class="h6 mb-1">Estructura visual del grupo empresarial</h3>
            </div>
            <div class="card-body px-4 pb-4">
                <div class="org-node">
                    <strong id="org_matriz_visual"><?= e($nombreMatrizVisual) ?></strong>
                    <small>Matriz operativa</small>
                </div>
                <div class="org-link"></div>
                <div class="org-node org-node-secondary">
                    <strong id="org_sub_visual"><?= e($nombreSubordinadaVisual) ?></strong>
                    <small>Subordinada patrimonial y FNB privado</small>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('form-empresa-estrategica');
    const hojaUno = document.querySelector('.js-hoja-empresa[data-hoja="hoja-1"]');
    const status = document.getElementById('empresa-autosave-status');
    const estadoBadge = document.getElementById('estado-subordinada-badge');

    if (!form || !hojaUno || !status || !estadoBadge || !window.fetch || !window.FormData) {
        return;
    }

    let temporizador = null;
    let guardando = false;
    let pendiente = false;

    const actualizarEstado = function (texto, clase) {
        estadoBadge.className = 'badge ' + clase;
        estadoBadge.textContent = texto;
    };

    const enviarAutosave = function () {
        if (guardando) {
            pendiente = true;
            return;
        }

        guardando = true;
        pendiente = false;
        status.textContent = 'Guardando Hoja 1...';

        const data = new FormData(form);
        data.set('autosave_empresa', '1');
        data.set('accion_formulario', 'guardar');
        data.set('hoja_actual_empresa', 'hoja-1');

        fetch(form.action, {
            method: 'POST',
            body: data,
            silent: true,
            headers: {
                'Accept': 'application/json',
                'X-Silent-Fetch': '1'
            },
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return { ok: false, mensaje: 'No fue posible interpretar la respuesta del guardado.' };
                });
            })
            .then(function (payload) {
                if (!payload || payload.ok !== true) {
                    status.textContent = (payload && payload.mensaje) ? payload.mensaje : 'No se pudo guardar automaticamente.';
                    return;
                }

                actualizarEstado('Estado: En proceso', 'text-bg-warning text-dark');
                status.textContent = 'Hoja 1 guardada automaticamente.';
            })
            .catch(function () {
                status.textContent = 'Fallo el guardado automatico. El formulario sigue disponible.';
            })
            .finally(function () {
                guardando = false;
                if (pendiente) {
                    enviarAutosave();
                }
            });
    };

    const programarAutosave = function (event) {
        if (!hojaUno.contains(event.target)) {
            return;
        }

        if (temporizador !== null) {
            window.clearTimeout(temporizador);
        }

        temporizador = window.setTimeout(enviarAutosave, 800);
    };

    hojaUno.addEventListener('input', programarAutosave);
    hojaUno.addEventListener('change', programarAutosave);
});
</script>




