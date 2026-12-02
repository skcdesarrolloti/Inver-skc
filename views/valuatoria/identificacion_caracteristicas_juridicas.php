<?php
$tituloVista = trim((string)($titulo ?? 'Identificacion de las Caracteristicas Juridicas'));
$rutaAnalizar = trim((string)($icjRutaAnalizar ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-analizar')));
$rutaAnalizarTexto = trim((string)($icjRutaAnalizarTexto ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-analizar-texto')));
$rutaGuardarBorrador = trim((string)($icjRutaGuardarBorrador ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-guardar-borrador')));
$rutaBuscarMatricula = trim((string)($icjRutaBuscarMatricula ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-buscar-matricula')));
$rutaEliminarMatricula = trim((string)($icjRutaEliminarMatricula ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-eliminar-matricula')));
$rutaDiagnostico = trim((string)($icjRutaDiagnostico ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-diagnostico')));
$rutaDiagnosticoLog = trim((string)($icjRutaDiagnosticoLog ?? ruta_url('valuatoria-identificacion-caracteristicas-juridicas-diagnostico-log')));
$registroActivo = is_array($icjRegistroActivo ?? null) ? $icjRegistroActivo : [];
$payloadActivo = is_array($registroActivo['payload'] ?? null) ? $registroActivo['payload'] : [];
$matriculaConsulta = trim((string)($icjMatriculaConsulta ?? ''));

$pestanasRevision = [
    [
        'id' => 'registral',
        'titulo' => 'Identificacion registral',
        'ayuda' => 'Valida la trazabilidad base del folio y los datos de apertura, expedicion y estado registral.',
        'bloques' => [
            [
                'titulo' => 'Identificacion registral',
                'campos' => [
                    'matricula_inmobiliaria' => ['label' => 'Matricula inmobiliaria'],
                    'circulo_registral' => ['label' => 'Circulo registral'],
                    'orip' => ['label' => 'ORIP'],
                    'municipio' => ['label' => 'Municipio'],
                    'departamento' => ['label' => 'Departamento'],
                    'vereda' => ['label' => 'Vereda / sector'],
                    'fecha_apertura' => ['label' => 'Fecha de apertura'],
                    'fecha_expedicion' => ['label' => 'Fecha de expedicion'],
                    'turno' => ['label' => 'Turno'],
                    'pin' => ['label' => 'PIN'],
                    'estado_folio' => ['label' => 'Estado del folio'],
                ],
            ],
        ],
    ],
    [
        'id' => 'catastro-fisico',
        'titulo' => 'Catastro y fisico',
        'ayuda' => 'Agrupa la identificacion catastral y la descripcion fisica principal del inmueble.',
        'bloques' => [
            [
                'titulo' => 'Identificacion catastral',
                'campos' => [
                    'codigo_catastral_actual' => ['label' => 'Codigo catastral actual'],
                    'codigo_catastral_anterior' => ['label' => 'Codigo catastral anterior'],
                    'nupre' => ['label' => 'NUPRE'],
                    'observacion_catastral' => ['label' => 'Observacion catastral', 'tipo' => 'textarea', 'rows' => 3, 'placeholder' => 'Indica si el codigo esta vacio, incompleto o requiere contraste con catastro.'],
                ],
            ],
            [
                'titulo' => 'Identificacion fisica',
                'campos' => [
                    'direccion' => ['label' => 'Direccion', 'tipo' => 'textarea', 'rows' => 3],
                    'tipo_predio' => ['label' => 'Tipo de predio'],
                    'area' => ['label' => 'Area'],
                    'area_privada' => ['label' => 'Area privada'],
                    'area_construida' => ['label' => 'Area construida'],
                    'coeficiente' => ['label' => 'Coeficiente'],
                    'cabida_linderos' => ['label' => 'Cabida y linderos', 'tipo' => 'textarea', 'rows' => 6, 'span' => true],
                ],
            ],
        ],
    ],
    [
        'id' => 'ph-titularidad',
        'titulo' => 'PH y titularidad',
        'ayuda' => 'Permite revisar si el inmueble pertenece a propiedad horizontal y quien figura como titular actual.',
        'bloques' => [
            [
                'titulo' => 'Propiedad horizontal',
                'campos' => [
                    'reglamento_ph' => ['label' => 'Reglamento PH'],
                    'reformas_ph' => ['label' => 'Reformas PH', 'tipo' => 'textarea', 'rows' => 4],
                    'unidad_privada' => ['label' => 'Unidad privada'],
                    'coeficiente_ph' => ['label' => 'Coeficiente PH'],
                    'matricula_matriz' => ['label' => 'Matricula matriz'],
                    'matriculas_derivadas' => ['label' => 'Matriculas derivadas', 'tipo' => 'textarea', 'rows' => 3, 'span' => true],
                ],
            ],
            [
                'titulo' => 'Titularidad actual',
                'campos' => [],
            ],
        ],
    ],
    [
        'id' => 'tradicion-cargas',
        'titulo' => 'Tradicion y cargas',
        'ayuda' => 'Concentra anotaciones historicas, gravamenes, limitaciones y medidas judiciales para una validacion detallada.',
        'bloques' => [],
    ],
    [
        'id' => 'informe-final',
        'titulo' => 'Informe Final',
        'ayuda' => 'Consolida la matriz que pasa al entregable y reune el control interno final del analista en un solo lugar.',
        'bloques' => [
            [
                'titulo' => 'Variables para el entregable',
                'campos' => [
                    'reporte_matricula' => ['label' => 'Matricula inmobiliaria'],
                    'reporte_escritura_propiedad' => ['label' => 'Escritura de propiedad', 'tipo' => 'textarea', 'rows' => 4, 'span' => true],
                    'reporte_cedula_catastral' => ['label' => 'Cedula catastral'],
                    'reporte_licencia_construccion' => ['label' => 'Licencia de construccion', 'tipo' => 'textarea', 'rows' => 3, 'span' => true],
                    'reporte_constitucion_ph' => ['label' => 'Constitucion de la PH', 'tipo' => 'textarea', 'rows' => 4, 'span' => true],
                    'reporte_coeficiente_propiedad' => ['label' => 'Coeficiente de propiedad'],
                    'reporte_titular_actual' => ['label' => 'Titular actual / modo de adquisicion', 'tipo' => 'textarea', 'rows' => 4, 'span' => true],
                    'reporte_afectaciones' => ['label' => 'Afectaciones / limitaciones / medidas', 'tipo' => 'textarea', 'rows' => 4, 'span' => true],
                    'reporte_gravamenes' => ['label' => 'Gravamenes relevantes', 'tipo' => 'textarea', 'rows' => 4, 'span' => true],
                    'reporte_conclusion_entregable' => ['label' => 'Redaccion final para entregable', 'tipo' => 'textarea', 'rows' => 6, 'span' => true],
                ],
            ],
        ],
    ],
    [
        'id' => 'impresion-profesional',
        'titulo' => 'Impresion del entregable profesional',
        'ayuda' => 'Presenta una redaccion profesional integrada para soporte del analista y base del documento final.',
        'bloques' => [],
    ],
];
?>

<style>
.icj-shell{max-width:1400px;margin:0 auto}
.icj-hero{border:1px solid #d8e2f1;border-radius:24px;padding:24px 26px;background:linear-gradient(180deg,#f7fbff,#eef5ff)}
.icj-grid{display:grid;grid-template-columns:minmax(0,980px);gap:14px;margin-top:14px}
.icj-card{background:#fff;border:1px solid #dbe4f0;border-radius:18px;padding:16px}
.icj-card h3{font-size:1rem;margin:0 0 12px;color:#163b72}
.icj-upload{border:1px dashed #8fb2ea;border-radius:16px;padding:14px;background:#f8fbff}
.icj-upload.is-loading{opacity:.7;pointer-events:none}
.icj-searchbar{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;margin-bottom:14px}
.icj-search-results{display:none;margin:-2px 0 14px;border:1px solid #dbe4f0;border-radius:14px;background:#fff;overflow:hidden}
.icj-search-results.is-visible{display:block}
.icj-search-results-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 12px;background:#f7fbff;border-bottom:1px solid #dbe4f0}
.icj-search-results-title{font-size:.82rem;font-weight:800;color:#163b72}
.icj-search-results-note{font-size:.78rem;color:#60758f}
.icj-search-empty{padding:14px 12px;font-size:.84rem;color:#60758f}
.icj-search-table{width:100%;border-collapse:separate;border-spacing:0}
.icj-search-table th,.icj-search-table td{padding:10px 12px;border-bottom:1px solid #e3eaf4;vertical-align:top;font-size:.82rem}
.icj-search-table th{background:#fbfdff;color:#32537f;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.03em}
.icj-search-table tr:last-child td{border-bottom:none}
.icj-search-table td:last-child,.icj-search-table th:last-child{text-align:right}
.icj-search-action{white-space:nowrap}
.icj-autosave-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:14px;padding:10px 12px;border:1px solid #dbe4f0;border-radius:12px;background:#fff}
.icj-autosave-pill{display:inline-flex;align-items:center;border-radius:999px;padding:5px 10px;font-size:.78rem;font-weight:800;background:#eef4ff;color:#23436f}
.icj-autosave-pill.is-saving{background:#fff3cd;color:#8a6400}
.icj-autosave-pill.is-saved{background:#e9f7ef;color:#1f7a43}
.icj-autosave-pill.is-error{background:#ffe2e2;color:#b42318}
.icj-section-title{font-size:.92rem;font-weight:800;color:#163b72;margin:14px 0 8px}
.icj-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.icj-field-span{grid-column:1 / -1}
.icj-label{display:block;font-size:.84rem;font-weight:700;margin-bottom:6px;color:#28486f}
.icj-input,.icj-textarea,.icj-select{width:100%;border:1px solid #cfd9e7;border-radius:12px;padding:9px 11px;background:#fff}
.icj-textarea{min-height:84px;resize:vertical}
.icj-inline-help{font-size:.83rem;color:#60758f;margin-top:6px}
.icj-badge{display:inline-flex;align-items:center;border-radius:999px;padding:5px 10px;font-weight:800;font-size:.75rem}
.icj-badge.bajo{background:#e9f7ef;color:#1f7a43}
.icj-badge.medio{background:#fff6dd;color:#9a6a00}
.icj-badge.alto{background:#ffe8d9;color:#aa4b00}
.icj-badge.critico{background:#ffe2e2;color:#b42318}
.icj-list{display:grid;gap:10px}
.icj-alert{border:1px solid #e2e8f0;border-radius:14px;padding:12px 14px;background:#fbfdff}
.icj-alert strong{display:block;margin-bottom:4px}
.icj-anotacion{border:1px solid #e2e8f0;border-radius:14px;padding:12px 14px;background:#fff}
.icj-anotacion-meta{font-size:.78rem;color:#64748b;margin-bottom:6px}
.icj-pair{border:1px solid #dbe4f0;border-radius:14px;padding:12px;background:#fff;display:grid;gap:10px}
.icj-pair-top{display:flex;justify-content:space-between;gap:10px;align-items:center}
.icj-pair-state{font-size:.75rem;font-weight:800;border-radius:999px;padding:4px 9px;background:#eef4ff;color:#214f95}
.icj-pair-state.vigente{background:#ffe8d9;color:#aa4b00}
.icj-pair-state.solucionada{background:#e9f7ef;color:#1f7a43}
.icj-pair-state.cancelacion_suelta{background:#fff6dd;color:#9a6a00}
.icj-pair-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.icj-pair-box{border:1px solid #e6edf6;border-radius:12px;padding:10px;background:#fbfdff}
.icj-pair-box h5{margin:0 0 6px;font-size:.84rem;color:#163b72}
.icj-cols{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.icj-checkgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.icj-checkitem{display:grid;grid-template-columns:auto 1fr;gap:8px;padding:10px 12px;border:1px solid #dbe4f0;border-radius:12px;background:#fbfdff}
.icj-checkcopy{display:grid;gap:4px}
.icj-checkmeta{font-size:.78rem;color:#60758f}
.icj-checkcount{font-size:.78rem;font-weight:800;color:#214f95}
.icj-checkcount.is-empty{color:#b42318}
.icj-checkcount.is-partial{color:#9a6a00}
.icj-checkcount.is-complete{color:#1f7a43}
.icj-muted{color:#64748b}
.icj-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0 16px}
.icj-tabs .nav-link{border:1px solid #d6e2f1;border-radius:999px;color:#23436f;background:#f7fbff;font-weight:700}
.icj-tabs .nav-link.active{background:#214f95;color:#fff;border-color:#214f95}
.icj-tabpane{border:1px solid #dbe4f0;border-radius:18px;padding:18px;background:#fcfdff}
.icj-pane-help{color:#60758f;font-size:.86rem;margin-bottom:14px}
.icj-block{border:1px solid #e4ebf4;border-radius:16px;padding:16px;background:#fff;margin-bottom:16px}
.icj-block-header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px}
.icj-block-title{font-size:.95rem;font-weight:800;color:#163b72;margin:0}
.icj-block-check{display:flex;align-items:center;gap:8px;font-size:.82rem;color:#32537f}
.icj-field-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:6px}
.icj-approve{display:inline-flex;align-items:center;gap:6px;font-size:.77rem;color:#60758f;white-space:nowrap}
.icj-review-strip{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(320px,.9fr);gap:12px;margin-top:16px;align-items:start}
.icj-mini-card{border:1px solid #dbe4f0;border-radius:14px;padding:12px;background:#fbfdff}
.icj-mini-card h4{font-size:.9rem;color:#163b72;margin:0 0 8px}
.icj-mini-card.is-full{grid-column:1 / -1}
.icj-zone{border:1px solid #dbe4f0;border-radius:18px;padding:14px;margin-top:14px}
.icj-zone.is-deliverable{background:linear-gradient(180deg,#f8fbff,#f1f7ff);border-color:#bfd3ef}
.icj-zone.is-internal{background:linear-gradient(180deg,#fffdf7,#fffaf0);border-color:#ead9a5}
.icj-zone-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.icj-zone-kicker{font-size:.76rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;color:#4f6f99}
.icj-zone.is-internal .icj-zone-kicker{color:#8a6a13}
.icj-zone-title{margin:2px 0 4px;font-size:1rem;font-weight:800;color:#163b72}
.icj-zone-copy{margin:0;font-size:.84rem;color:#60758f;max-width:860px}
.icj-zone-badge{display:inline-flex;align-items:center;border-radius:999px;padding:6px 10px;font-size:.75rem;font-weight:800}
.icj-zone.is-deliverable .icj-zone-badge{background:#e8f1ff;color:#214c86}
.icj-zone.is-internal .icj-zone-badge{background:#fff1c7;color:#8a6400}
.icj-subtabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.icj-subtab-btn{border:1px solid #d6e2f1;border-radius:999px;background:#fff;color:#23436f;font-size:.8rem;font-weight:700;padding:8px 12px;cursor:pointer}
.icj-subtab-btn.is-active{background:#214f95;color:#fff;border-color:#214f95}
.icj-subtab-pane{display:none}
.icj-subtab-pane.is-active{display:block}
.icj-report-table{width:100%;border-collapse:separate;border-spacing:0;overflow:hidden;border:1px solid #d6e2f1;border-radius:16px}
.icj-report-table th,.icj-report-table td{border-bottom:1px solid #dfe7f2;border-right:1px solid #dfe7f2;padding:12px 14px;vertical-align:top}
.icj-report-table th:last-child,.icj-report-table td:last-child{border-right:none}
.icj-report-table tr:last-child td{border-bottom:none}
.icj-report-table thead th{background:#2b5da8;color:#fff;font-size:.83rem;font-weight:800}
.icj-report-item{width:64px;text-align:center;font-weight:800;color:#163b72;background:#f7fbff}
.icj-report-var{width:180px;font-weight:700;color:#163b72;background:#fbfdff}
.icj-report-desc{min-width:260px;color:#48627f;font-size:.84rem;line-height:1.45}
.icj-report-val{min-width:420px;background:#fcfdff}
.icj-report-val .icj-input,.icj-report-val .icj-textarea{border-radius:12px;font-size:.96rem;line-height:1.55;padding:12px 14px}
.icj-report-val .icj-input{min-height:52px}
.icj-report-val .icj-textarea{min-height:132px}
.icj-report-row-compact .icj-report-val .icj-textarea{min-height:96px}
.icj-act-table{width:100%;border-collapse:separate;border-spacing:0;overflow:hidden;border:1px solid #d6e2f1;border-radius:14px;background:#fff}
.icj-act-table th,.icj-act-table td{border-bottom:1px solid #dfe7f2;border-right:1px solid #dfe7f2;padding:9px 10px;vertical-align:top;font-size:.82rem}
.icj-act-table th:last-child,.icj-act-table td:last-child{border-right:none}
.icj-act-table tr:last-child td{border-bottom:none}
.icj-act-table thead th{background:#edf4ff;color:#163b72;font-weight:800}
.icj-act-table td{color:#28486f;line-height:1.4}
.icj-audit{border:1px solid #dbe4f0;border-radius:14px;padding:12px;background:#fbfdff;margin-top:12px}
.icj-audit-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:8px}
.icj-audit-title{font-size:.9rem;font-weight:800;color:#163b72}
.icj-audit-status{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:6px 10px;font-size:.8rem;font-weight:700}
.icj-audit-status.is-pending{background:#fff1f0;color:#a9382b;border:1px solid #f0c4be}
.icj-audit-status.is-warning{background:#fff6dd;color:#9a6a00;border:1px solid #f2dd92}
.icj-audit-status.is-complete{background:#edf8ef;color:#1d6b3d;border:1px solid #b8e0c4}
.icj-audit-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;font-size:.82rem;color:#48627f}
.icj-audit-list{margin-top:8px;font-size:.82rem;color:#28486f}
.icj-prof-report{border:1px solid #d6e2f1;border-radius:18px;background:linear-gradient(180deg,#fcfdff,#f5f9ff);padding:18px}
.icj-prof-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:12px}
.icj-prof-title{margin:0;font-size:1.05rem;font-weight:800;color:#163b72}
.icj-prof-copy{margin:4px 0 0;color:#60758f;font-size:.85rem;max-width:860px}
.icj-prof-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:12px}
.icj-prof-box{margin-top:14px}
.icj-prof-box .icj-textarea{min-height:520px;line-height:1.6}
.icj-prof-preview{border:1px solid #d6e2f1;border-radius:16px;background:#fff;padding:20px;overflow:auto}
.icj-prof-preview-sheet{max-width:980px;margin:0 auto}
.icj-prof-preview-kicker{font-size:.76rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#4f6f99;margin-bottom:6px}
.icj-prof-preview-title{margin:0 0 8px;font-size:1.4rem;font-weight:800;color:#163b72}
.icj-prof-preview-copy{margin:0 0 16px;color:#60758f;font-size:.9rem;line-height:1.65}
.icj-prof-preview-note{margin-top:14px;color:#48627f;font-size:.88rem}
.icj-prof-preview .icj-report-table{margin-bottom:0}
@media (max-width: 1100px){.icj-grid,.icj-cols,.icj-fields,.icj-checkgrid{grid-template-columns:1fr}}
@media (max-width: 1100px){.icj-review-strip{grid-template-columns:1fr}}
@media (max-width: 1100px){.icj-pair-grid{grid-template-columns:1fr}}
@media (max-width: 1100px){.icj-searchbar{grid-template-columns:1fr}}
@media (max-width: 1100px){.icj-search-table{display:block;overflow-x:auto}}
</style>

<section class="icj-shell">
    <div class="icj-hero">
        <p class="text-uppercase small fw-semibold text-primary mb-2">Gestion Valuatoria</p>
        <h1 class="h3 mb-3"><?= e($tituloVista) ?></h1>
        <p class="mb-0 text-secondary">Modulo inteligente de lectura juridica registral para certificados de tradicion y libertad. Extrae datos, clasifica hallazgos, genera alertas preliminares y deja trazabilidad para revision humana sin reemplazar un estudio juridico de titulos.</p>
    </div>

    <div class="icj-grid">
        <div class="icj-card">
            <h3>Carga y lectura automatica</h3>
            <form id="icj-upload-form" class="icj-upload" action="<?= e($rutaAnalizar) ?>" method="post" enctype="multipart/form-data" onsubmit="if (window.__icjAnalizar) { window.__icjAnalizar(event); } return false;">
                <?= input_csrf() ?>
                <input type="hidden" id="icj-draft-key" value="<?= e((string)($registroActivo['draft_key'] ?? '')) ?>">
                <div class="icj-searchbar">
                    <div>
                        <label class="icj-label" for="icj-search-matricula">Buscar por matricula inmobiliaria</label>
                        <input class="icj-input" type="text" id="icj-search-matricula" value="<?= e($matriculaConsulta) ?>" placeholder="Ej: 060-123456">
                    </div>
                    <div class="d-flex align-items-end">
                        <button type="button" class="btn btn-outline-primary" id="icj-search-btn">Consultar</button>
                    </div>
                </div>
                <div class="icj-search-results" id="icj-search-results">
                    <div class="icj-search-results-head">
                        <span class="icj-search-results-title" id="icj-search-results-title">Matriculas guardadas</span>
                        <span class="icj-search-results-note" id="icj-search-results-note">Escribe una matricula o revisa los registros recientes.</span>
                    </div>
                    <div id="icj-search-results-body" class="icj-search-empty">Aun no hay resultados para mostrar.</div>
                </div>
                <label class="icj-label" for="icj-certificado">Certificado de tradicion y libertad</label>
                <input class="icj-input" type="file" id="icj-certificado" name="certificado_registral" accept=".pdf,.docx,.txt,application/pdf">
                <div class="icj-inline-help">Carga el PDF digital o escaneado. Si el archivo no trae texto legible, el sistema advertira que requiere OCR o lectura visual complementaria.</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="button" class="btn btn-primary" id="icj-analyze-btn">Analizar certificado</button>
                    <button type="button" class="btn btn-outline-secondary" id="icj-clear-btn">Limpiar lectura</button>
                </div>
                <div class="icj-autosave-bar">
                    <span class="icj-autosave-pill" id="icj-autosave-state">Autoguardado activo</span>
                    <span class="small text-secondary">Ultimo guardado: <strong id="icj-autosave-time"><?= e((string)($registroActivo['updated_at'] ?? 'Pendiente')) ?></strong></span>
                </div>
            </form>

            <div class="icj-section-title">Resultado preliminar</div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="icj-badge bajo" id="icj-semaforo-badge">Sin analizar</span>
                <span class="icj-muted small" id="icj-archivo-meta">Aun no se ha procesado ningun archivo.</span>
            </div>
            <textarea class="icj-textarea" id="icj-resultado-preliminar" rows="3" placeholder="Aqui aparecera el resultado preliminar de lectura registral."></textarea>
            <div class="icj-audit" id="icj-audit-anotaciones">
                <div class="icj-audit-top">
                    <div class="icj-audit-title">Control de anotaciones detectadas</div>
                    <span class="icj-audit-status is-pending" id="icj-audit-status">Pendiente de validar</span>
                </div>
                <div class="icj-audit-meta">
                    <div id="icj-audit-total">Total detectadas: 0</div>
                    <div id="icj-audit-clasificadas">Clasificadas en cuadros: 0</div>
                </div>
                <div class="icj-audit-list" id="icj-audit-lista">Aun no hay anotaciones consolidadas para revisar.</div>
            </div>
            <div class="icj-inline-help" id="icj-salvedad">La lectura automatica es preliminar, no reemplaza un estudio juridico de titulos y no compromete a la inmobiliaria o lonja como autoridad juridica competente.</div>
        </div>
    </div>

    <div class="icj-card mt-3">
        <h3>Revision estructurada por bloques</h3>
        <div class="icj-tabs nav nav-pills" id="icj-tabs" role="tablist">
            <?php foreach ($pestanasRevision as $index => $pestana): ?>
                <button
                    class="nav-link <?= $index === 0 ? 'active' : '' ?>"
                    id="icj-tab-<?= e($pestana['id']) ?>"
                    data-bs-toggle="pill"
                    data-bs-target="#icj-pane-<?= e($pestana['id']) ?>"
                    type="button"
                    role="tab"
                    aria-controls="icj-pane-<?= e($pestana['id']) ?>"
                    aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
                ><?= e($pestana['titulo']) ?></button>
            <?php endforeach; ?>
        </div>

        <div class="tab-content">
            <?php foreach ($pestanasRevision as $index => $pestana): ?>
                <div
                    class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>"
                    id="icj-pane-<?= e($pestana['id']) ?>"
                    role="tabpanel"
                    aria-labelledby="icj-tab-<?= e($pestana['id']) ?>"
                >
                    <div class="icj-tabpane">
                        <div class="icj-pane-help"><?= e($pestana['ayuda']) ?></div>
                        <?php if ($pestana['id'] === 'informe-final'): ?>
                            <div class="icj-zone is-deliverable">
                                <div class="icj-zone-head">
                                        <div>
                                            <div class="icj-zone-kicker">Capitulo 4</div>
                                            <h3 class="icj-zone-title">4.0 Identificacion de las caracteristicas juridicas</h3>
                                        <p class="icj-zone-copy">Esta matriz corresponde al capitulo juridico registral del entregable. Resume la condicion juridica observable del inmueble a partir del certificado analizado, sin que ello constituya estudio de titulos.</p>
                                        </div>
                                    <span class="icj-zone-badge">Uso en entregable</span>
                                </div>
                                <div class="icj-block mb-0">
                                    <div class="icj-block-header">
                                        <h4 class="icj-block-title">Matriz para impresion del entregable</h4>
                                        <label class="icj-block-check">
                                            <input type="checkbox" class="icj-block-approval" data-block="informe-final|matriz">
                                            <span>Cuadro completo</span>
                                        </label>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="icj-report-table">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Variable</th>
                                                    <th>Descripcion de la variable</th>
                                                    <th>Valores</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $filasInforme = [
                                                    ['1', 'Matricula inmobiliaria', 'Corresponde al numero de matricula inmobiliaria asignada al bien inmueble.', 'reporte_matricula', 'input'],
                                                    ['2', 'Escritura de propiedad', 'Corresponde a la identificacion del ultimo documento de transferencia de dominio del bien inmueble objeto de valuacion, registrado en el certificado de tradicion y libertad. Se debe identificar el numero y la fecha de expedicion de la escritura, tipo de acto, numero de la notaria y circulo registral al cual pertenece.', 'reporte_escritura_propiedad', 'textarea'],
                                                    ['3', 'Cedula catastral', 'Corresponde a la identificacion del numero de cedula o codigo catastral otorgado al bien inmueble.', 'reporte_cedula_catastral', 'input'],
                                                    ['4', 'Licencia de construccion', 'Corresponde a la identificacion del numero y fecha de expedicion del acto por medio del cual la autoridad competente autoriza o autorizo la construccion o reforma e identificacion del inmueble. En caso de que el solicitante de la valuacion no suministre esta informacion podra ser omitida del informe y debera dejarse constancia del hecho.', 'reporte_licencia_construccion', 'textarea'],
                                                    ['5', 'Constitucion de la PH (solo para bienes inmuebles sometidos a este regimen PH)', 'Corresponde a la identificacion de los datos de la escritura publica a la cual se somete al regimen de propiedad horizontal el edificio, conjunto o agrupacion donde se localiza el bien inmueble objeto de valuacion: numero de la escritura, fecha, numero de la notaria y circulo registral al cual pertenece.', 'reporte_constitucion_ph', 'textarea'],
                                                    ['6', 'Coeficiente de propiedad', 'Corresponde a la identificacion del coeficiente de copropiedad para cada uno de los bienes inmuebles objetos de valuacion en el regimen de PH, cuando aplique.', 'reporte_coeficiente_propiedad', 'input'],
                                                    ['7', 'Afectaciones', 'Indica las afectaciones que presente el inmueble desde el punto de vista juridico, tales como afectacion a patrimonio de familia, embargo, medida cautelar, vivienda familiar, propiedad horizontal u otras limitaciones que deban destacarse en el informe.', 'reporte_afectaciones', 'textarea'],
                                                ];
                                                foreach ($filasInforme as [$itemInforme, $variableInforme, $descInforme, $campoInforme, $tipoInforme]):
                                                ?>
                                                    <tr class="<?= $tipoInforme === 'input' ? 'icj-report-row-compact' : '' ?>">
                                                        <td class="icj-report-item"><?= e($itemInforme) ?></td>
                                                        <td class="icj-report-var"><?= e($variableInforme) ?></td>
                                                        <td class="icj-report-desc"><?= e($descInforme) ?></td>
                                                        <td class="icj-report-val">
                                                            <?php if ($tipoInforme === 'textarea'): ?>
                                                                <textarea class="icj-textarea" id="icj-<?= e($campoInforme) ?>" rows="6"></textarea>
                                                            <?php else: ?>
                                                                <input class="icj-input" type="text" id="icj-<?= e($campoInforme) ?>">
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="icj-inline-help mt-3"><strong>Nota:</strong> La anterior no constituye el estudio de titulos.</div>
                                </div>
                            </div>
                        <?php elseif ($pestana['id'] === 'ph-titularidad'): ?>
                            <?php foreach ($pestana['bloques'] as $bloque): ?>
                                <?php if (empty($bloque['campos'])) continue; ?>
                                <div class="icj-block">
                                    <div class="icj-block-header">
                                        <h4 class="icj-block-title"><?= e($bloque['titulo']) ?></h4>
                                        <label class="icj-block-check">
                                            <input type="checkbox" class="icj-block-approval" data-block="<?= e($pestana['id'] . '|' . $bloque['titulo']) ?>">
                                            <span>Bloque validado</span>
                                        </label>
                                    </div>
                                    <div class="icj-fields">
                                        <?php foreach ($bloque['campos'] as $claveCampo => $configCampo): ?>
                                            <?php
                                            $tipoCampo = (string)($configCampo['tipo'] ?? 'input');
                                            $rowsCampo = (int)($configCampo['rows'] ?? 3);
                                            $spanCampo = !empty($configCampo['span']);
                                            $placeholderCampo = (string)($configCampo['placeholder'] ?? '');
                                            ?>
                                            <div class="<?= $spanCampo ? 'icj-field-span' : '' ?>">
                                                <div class="icj-field-head">
                                                    <label class="icj-label mb-0" for="icj-<?= e($claveCampo) ?>"><?= e((string)$configCampo['label']) ?></label>
                                                    <label class="icj-approve">
                                                        <input type="checkbox" class="icj-field-approval" data-field="<?= e($claveCampo) ?>">
                                                        <span>Aprobado</span>
                                                    </label>
                                                </div>
                                                <?php if ($tipoCampo === 'textarea'): ?>
                                                    <textarea class="icj-textarea" id="icj-<?= e($claveCampo) ?>" rows="<?= e((string)$rowsCampo) ?>" placeholder="<?= e($placeholderCampo) ?>"></textarea>
                                                <?php else: ?>
                                                    <input class="icj-input" type="text" id="icj-<?= e($claveCampo) ?>" placeholder="<?= e($placeholderCampo) ?>">
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="icj-block">
                                <div class="icj-block-header">
                                    <h4 class="icj-block-title">Actos de propiedad horizontal identificados</h4>
                                    <label class="icj-block-check">
                                        <input type="checkbox" class="icj-block-approval" data-block="ph-titularidad|actos-ph">
                                        <span>Cuadro validado</span>
                                    </label>
                                </div>
                                <div class="table-responsive">
                                    <div id="icj-ph-actos-wrap">
                                        <div class="icj-alert icj-muted">Aun no se han identificado actos de PH para mostrar en cuadro.</div>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($pestana['id'] === 'tradicion-cargas'): ?>
                            <?php foreach ([
                                ['id' => 'icj-tradicion-wrap', 'titulo' => 'Cadena de tradicion', 'check' => 'tradicion-cargas|cadena-tradicion'],
                                ['id' => 'icj-gravamenes-wrap', 'titulo' => 'Gravamenes', 'check' => 'tradicion-cargas|gravamenes'],
                                ['id' => 'icj-limitaciones-wrap', 'titulo' => 'Limitaciones al dominio', 'check' => 'tradicion-cargas|limitaciones'],
                                ['id' => 'icj-medidas-wrap', 'titulo' => 'Medidas cautelares / judiciales', 'check' => 'tradicion-cargas|medidas'],
                                ['id' => 'icj-otras-wrap', 'titulo' => 'Otras anotaciones relevantes', 'check' => 'tradicion-cargas|otras'],
                            ] as $bloqueCuadro): ?>
                                <div class="icj-block">
                                    <div class="icj-block-header">
                                        <h4 class="icj-block-title"><?= e($bloqueCuadro['titulo']) ?></h4>
                                        <label class="icj-block-check">
                                            <input type="checkbox" class="icj-block-approval" data-block="<?= e($bloqueCuadro['check']) ?>">
                                            <span>Cuadro validado</span>
                                        </label>
                                    </div>
                                    <div class="table-responsive">
                                        <div id="<?= e($bloqueCuadro['id']) ?>">
                                            <div class="icj-alert icj-muted">Aun no se han identificado anotaciones para este cuadro.</div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php foreach ($pestana['bloques'] as $bloque): ?>
                                <div class="icj-block">
                                    <div class="icj-block-header">
                                        <h4 class="icj-block-title"><?= e($bloque['titulo']) ?></h4>
                                        <label class="icj-block-check">
                                            <input type="checkbox" class="icj-block-approval" data-block="<?= e($pestana['id'] . '|' . $bloque['titulo']) ?>">
                                            <span>Bloque validado</span>
                                        </label>
                                    </div>
                                    <div class="icj-fields">
                                        <?php foreach ($bloque['campos'] as $claveCampo => $configCampo): ?>
                                            <?php
                                            $tipoCampo = (string)($configCampo['tipo'] ?? 'input');
                                            $rowsCampo = (int)($configCampo['rows'] ?? 3);
                                            $spanCampo = !empty($configCampo['span']);
                                            $placeholderCampo = (string)($configCampo['placeholder'] ?? '');
                                            ?>
                                            <div class="<?= $spanCampo ? 'icj-field-span' : '' ?>">
                                                <div class="icj-field-head">
                                                    <label class="icj-label mb-0" for="icj-<?= e($claveCampo) ?>"><?= e((string)$configCampo['label']) ?></label>
                                                    <label class="icj-approve">
                                                        <input type="checkbox" class="icj-field-approval" data-field="<?= e($claveCampo) ?>">
                                                        <span>Aprobado</span>
                                                    </label>
                                                </div>
                                                <?php if ($tipoCampo === 'textarea'): ?>
                                                    <textarea class="icj-textarea" id="icj-<?= e($claveCampo) ?>" rows="<?= e((string)$rowsCampo) ?>" placeholder="<?= e($placeholderCampo) ?>"></textarea>
                                                <?php else: ?>
                                                    <input class="icj-input" type="text" id="icj-<?= e($claveCampo) ?>" placeholder="<?= e($placeholderCampo) ?>">
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if ($pestana['id'] === 'informe-final'): ?>
                            <div class="icj-zone is-internal">
                                <div class="icj-zone-head">
                                    <div>
                                        <div class="icj-zone-kicker">Soporte Interno</div>
                                        <h3 class="icj-zone-title">Validacion y criterio del analista</h3>
                                        <p class="icj-zone-copy">Este espacio sirve para revisar trazabilidad, contrastar hallazgos y ajustar la matriz final. No constituye por si mismo el texto de salida al entregable.</p>
                                    </div>
                                    <span class="icj-zone-badge">Uso interno</span>
                                </div>

                                <div class="icj-subtabs" data-subtabs="informe-final">
                                    <button type="button" class="icj-subtab-btn is-active" data-subtab-target="if-checklist">Checklist</button>
                                    <button type="button" class="icj-subtab-btn" data-subtab-target="if-trazabilidad">Trazabilidad</button>
                                    <button type="button" class="icj-subtab-btn" data-subtab-target="if-alertas">Alertas</button>
                                    <button type="button" class="icj-subtab-btn" data-subtab-target="if-criterio">Criterio analista</button>
                                </div>

                                <div class="icj-subtab-pane is-active" data-subtab-pane="if-checklist">
                                    <div class="icj-mini-card">
                                        <h4>Checklist juridico preliminar</h4>
                                        <div class="icj-audit mb-3">
                                            <div class="icj-audit-top">
                                                <div class="icj-audit-title">Control de cobertura por factores</div>
                                                <span class="icj-audit-status is-pending" id="icj-check-audit-status">Pendiente de validar</span>
                                            </div>
                                            <div class="icj-audit-meta">
                                                <div id="icj-check-audit-total">Total esperado: 0</div>
                                                <div id="icj-check-audit-clasificado">Total clasificado: 0</div>
                                            </div>
                                            <div class="icj-audit-list" id="icj-check-audit-lista">Aun no hay distribucion consolidada por factores.</div>
                                        </div>
                                        <div class="icj-checkgrid">
                                            <?php foreach ([
                                                'tradicion' => 'Cadena de tradicion',
                                                'gravamenes' => 'Gravamenes',
                                                'limitaciones_dominio' => 'Limitaciones al dominio',
                                                'medidas_cautelares' => 'Medidas cautelares / judiciales',
                                                'propiedad_horizontal' => 'Propiedad horizontal / PH',
                                                'otras' => 'Otras anotaciones relevantes',
                                            ] as $checkId => $checkLabel): ?>
                                                <label class="icj-checkitem">
                                                    <input type="checkbox" id="icj-check-<?= e($checkId) ?>">
                                                    <span class="icj-checkcopy">
                                                        <span><?= e($checkLabel) ?></span>
                                                        <span class="icj-checkcount is-empty" id="icj-check-count-<?= e($checkId) ?>">Anotaciones: ninguna</span>
                                                        <span class="icj-checkmeta" id="icj-check-meta-<?= e($checkId) ?>">Sin clasificar</span>
                                                    </span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="icj-subtab-pane" data-subtab-pane="if-trazabilidad">
                                    <div class="icj-review-strip">
                                        <div class="icj-mini-card is-full">
                                            <h4>Anotaciones y trazabilidad registral</h4>
                                            <div id="icj-anotaciones-pares" class="icj-list mb-3">
                                                <div class="icj-anotacion icj-muted">Aun no se han relacionado anotaciones en pares.</div>
                                            </div>
                                            <div id="icj-anotaciones" class="icj-list">
                                                <div class="icj-anotacion icj-muted">Aun no se han detectado anotaciones.</div>
                                            </div>
                                        </div>

                                        <div class="icj-mini-card">
                                            <h4>Texto extraido</h4>
                                            <textarea class="icj-textarea" id="icj-texto-extraido" rows="14" placeholder="Aqui se mostrara el texto extraido del certificado para verificacion."></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div class="icj-subtab-pane" data-subtab-pane="if-alertas">
                                    <div class="icj-cols">
                                        <div class="icj-mini-card">
                                            <h4>Alertas automaticas</h4>
                                            <div class="icj-inline-help mb-2">Control interno para lectura del analista. No pasa de forma directa al entregable.</div>
                                            <div id="icj-alertas" class="icj-list">
                                                <div class="icj-alert icj-muted">Todavia no hay alertas generadas.</div>
                                            </div>
                                        </div>
                                        <div class="icj-mini-card">
                                            <h4>Observaciones de rigor sugeridas</h4>
                                            <div class="icj-inline-help mb-2">Sirve para complementar criterio tecnico y validaciones posteriores.</div>
                                            <div id="icj-observaciones" class="icj-list">
                                                <div class="icj-alert icj-muted">Todavia no hay observaciones generadas.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="icj-subtab-pane" data-subtab-pane="if-criterio">
                                    <div class="icj-block mb-0">
                                        <div class="icj-block-header">
                                            <h4 class="icj-block-title">Control interno del analista</h4>
                                            <label class="icj-block-check">
                                                <input type="checkbox" class="icj-block-approval" data-block="informe-final|control-analista">
                                                <span>Bloque validado</span>
                                            </label>
                                        </div>
                                        <div class="icj-inline-help mb-3">Aqui el analista deja criterio propio, corrige la lectura automatica y define que debe quedar en cada factor. Favor diligencie el cuadro del entregable factor por factor con base en este analisis.</div>
                                        <div class="icj-cols">
                                            <div>
                                                <label class="icj-label" for="icj-semaforo-manual">Nivel de atencion pericial</label>
                                                <select class="icj-select" id="icj-semaforo-manual">
                                                    <option value="">Sin definir</option>
                                                    <option value="bajo">Ordinario</option>
                                                    <option value="medio">Con validaciones puntuales</option>
                                                    <option value="alto">Con revision documental reforzada</option>
                                                    <option value="critico">Con observaciones juridico-registrales relevantes</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="icj-label" for="icj-clasificacion-manual">Conclusion pericial preliminar</label>
                                                <select class="icj-select" id="icj-clasificacion-manual">
                                                    <option value="">Sin definir</option>
                                                    <option value="lectura registral consistente para fines periciales">Lectura registral consistente para fines periciales</option>
                                                    <option value="lectura registral con validaciones documentales puntuales">Lectura registral con validaciones documentales puntuales</option>
                                                    <option value="lectura registral con observaciones relevantes para el informe">Lectura registral con observaciones relevantes para el informe</option>
                                                    <option value="lectura registral con afectaciones o antecedentes que deben destacarse expresamente">Lectura registral con afectaciones o antecedentes que deben destacarse expresamente</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <label class="icj-label" for="icj-revision-analista">Revision humana / complementos del analista</label>
                                            <textarea class="icj-textarea" id="icj-revision-analista" rows="7" placeholder="Confirma, corrige o complementa la lectura automatica."></textarea>
                                            <textarea class="d-none" id="icj-revision_analista"></textarea>
                                        </div>
                                        <div class="mt-3">
                                            <label class="icj-label" for="icj-salvedad-final">Salvedad para informe</label>
                                            <textarea class="icj-textarea" id="icj-salvedad-final" rows="6">La presente lectura registral tiene alcance preliminar y operativo. No reemplaza un estudio juridico de titulos, no constituye concepto juridico vinculante y no compromete a la inmobiliaria o lonja como autoridad juridica competente. Cualquier decision comercial, contractual, valuatoria o judicial debe apoyarse en revision humana especializada y contraste integral con los documentos fuente.</textarea>
                                            <textarea class="d-none" id="icj-salvedad_final"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($pestana['id'] === 'impresion-profesional'): ?>
                            <div class="icj-prof-report">
                                <div class="icj-prof-head">
                                    <div>
                                        <h3 class="icj-prof-title">Impresion del entregable profesional</h3>
                                        <p class="icj-prof-copy">Redaccion integrada de apoyo para el analista, con enfoque profesional y util como base del componente juridico registral dentro del entregable.</p>
                                    </div>
                                    <span class="icj-zone-badge">Base profesional</span>
                                </div>
                                <div class="icj-prof-actions">
                                    <button type="button" class="btn btn-outline-primary" id="icj-refresh-prof-btn">Actualizar vista</button>
                                    <button type="button" class="btn btn-primary" id="icj-print-prof-btn">Imprimir / Guardar PDF</button>
                                </div>
                                <div class="icj-prof-box">
                                    <label class="icj-label" for="icj-reporte-profesional-entregable">Reporte profesional integrado</label>
                                    <textarea class="icj-textarea" id="icj-reporte-profesional-entregable" rows="18" placeholder="Aqui se consolidara automaticamente la impresion profesional del componente juridico registral."></textarea>
                                </div>
                                <div class="icj-prof-box">
                                    <label class="icj-label">Vista previa del capitulo 4</label>
                                    <div class="icj-prof-preview" id="icj-prof-preview">
                                        <div class="icj-muted">Aun no hay informacion consolidada para impresion.</div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
<script>
(() => {
    const form = document.getElementById('icj-upload-form');
    if (!form) return;
    const rutaGuardarBorrador = <?= json_encode($rutaGuardarBorrador, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaBuscarMatricula = <?= json_encode($rutaBuscarMatricula, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaEliminarMatricula = <?= json_encode($rutaEliminarMatricula, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaAnalizarTexto = <?= json_encode($rutaAnalizarTexto, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaDiagnostico = <?= json_encode($rutaDiagnostico, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const rutaDiagnosticoLog = <?= json_encode($rutaDiagnosticoLog, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const payloadInicial = <?= json_encode($payloadActivo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

    const camposIds = [
        'matricula_inmobiliaria','circulo_registral','orip','municipio','departamento','vereda','estado_folio','fecha_apertura',
        'fecha_expedicion','turno','pin','codigo_catastral_actual','codigo_catastral_anterior','nupre','direccion','tipo_predio',
        'area','area_privada','area_construida','coeficiente','reglamento_ph','matricula_matriz','matriculas_derivadas',
        'ultimo_titular_inscrito','documento_soporte_actual','valor_ultimo_acto','cabida_linderos','observacion_catastral',
        'reformas_ph','unidad_privada','coeficiente_ph','tipo_adquisicion_actual','fecha_ultimo_acto','cadena_tradicion_resumen',
        'titulares_anteriores','modo_adquisicion_hist','actos_tradicion','gravamenes_resumen','acreedor_gravamen','valor_gravamen',
        'estado_gravamen','limitaciones_resumen','medidas_resumen','procesos_judiciales','alertas_resumen','inconsistencia_detectada',
        'conclusion_preliminar','revision_analista','salvedad_final','reporte_matricula','reporte_escritura_propiedad',
        'reporte_cedula_catastral','reporte_licencia_construccion','reporte_constitucion_ph','reporte_coeficiente_propiedad',
        'reporte_titular_actual','reporte_afectaciones','reporte_gravamenes','reporte_conclusion_entregable','reporte_profesional_entregable'
    ];

    const badge = document.getElementById('icj-semaforo-badge');
    const archivoMeta = document.getElementById('icj-archivo-meta');
    const resultado = document.getElementById('icj-resultado-preliminar');
    const salvedad = document.getElementById('icj-salvedad');
    const textoExtraido = document.getElementById('icj-texto-extraido');
    const alertasWrap = document.getElementById('icj-alertas');
    const observacionesWrap = document.getElementById('icj-observaciones');
    const anotacionesParesWrap = document.getElementById('icj-anotaciones-pares');
    const anotacionesWrap = document.getElementById('icj-anotaciones');
    const phActosWrap = document.getElementById('icj-ph-actos-wrap');
    const tradicionWrap = document.getElementById('icj-tradicion-wrap');
    const gravamenesWrap = document.getElementById('icj-gravamenes-wrap');
    const limitacionesWrap = document.getElementById('icj-limitaciones-wrap');
    const medidasWrap = document.getElementById('icj-medidas-wrap');
    const otrasWrap = document.getElementById('icj-otras-wrap');
    const auditStatus = document.getElementById('icj-audit-status');
    const auditTotal = document.getElementById('icj-audit-total');
    const auditClasificadas = document.getElementById('icj-audit-clasificadas');
    const auditLista = document.getElementById('icj-audit-lista');
    const checkAuditStatus = document.getElementById('icj-check-audit-status');
    const checkAuditTotal = document.getElementById('icj-check-audit-total');
    const checkAuditClasificado = document.getElementById('icj-check-audit-clasificado');
    const checkAuditLista = document.getElementById('icj-check-audit-lista');
    const clearBtn = document.getElementById('icj-clear-btn');
    const analyzeBtn = document.getElementById('icj-analyze-btn');
    const semaforoManual = document.getElementById('icj-semaforo-manual');
    const clasificacionManual = document.getElementById('icj-clasificacion-manual');
    const revisionAnalista = document.getElementById('icj-revision-analista');
    const revisionAnalistaTab = document.getElementById('icj-revision_analista');
    const salvedadFinal = document.getElementById('icj-salvedad-final');
    const salvedadFinalTab = document.getElementById('icj-salvedad_final');
    const archivoInput = document.getElementById('icj-certificado');
    const csrfInput = form.querySelector('input[name="_token"]');
    const draftKeyInput = document.getElementById('icj-draft-key');
    const searchMatriculaInput = document.getElementById('icj-search-matricula');
    const searchBtn = document.getElementById('icj-search-btn');
    const searchResults = document.getElementById('icj-search-results');
    const searchResultsTitle = document.getElementById('icj-search-results-title');
    const searchResultsNote = document.getElementById('icj-search-results-note');
    const searchResultsBody = document.getElementById('icj-search-results-body');
    const autosaveState = document.getElementById('icj-autosave-state');
    const autosaveTime = document.getElementById('icj-autosave-time');
    const reporteProfesional = document.getElementById('icj-reporte-profesional-entregable');
    const refreshProfBtn = document.getElementById('icj-refresh-prof-btn');
    const printProfBtn = document.getElementById('icj-print-prof-btn');
    const profPreview = document.getElementById('icj-prof-preview');
    let autosaveTimer = null;
    let searchTimer = null;
    let autosaveBusy = false;
    let isHydrating = false;
    let currentPayload = (payloadInicial && typeof payloadInicial === 'object') ? payloadInicial : {};
    const filasImpresionProfesional = [
        ['1', 'Matricula inmobiliaria', 'Corresponde al numero de matricula inmobiliaria asignada al bien inmueble.', 'reporte_matricula'],
        ['2', 'Escritura de propiedad', 'Corresponde a la identificacion del ultimo documento de transferencia de dominio del bien inmueble objeto de valuacion, registrado en el certificado de tradicion y libertad. Se debe identificar el numero y la fecha de expedicion de la escritura, tipo de acto, numero de la notaria y circulo registral al cual pertenece.', 'reporte_escritura_propiedad'],
        ['3', 'Cedula catastral', 'Corresponde a la identificacion del numero de cedula o codigo catastral otorgado al bien inmueble.', 'reporte_cedula_catastral'],
        ['4', 'Licencia de construccion', 'Corresponde a la identificacion del numero y fecha de expedicion del acto por medio del cual la autoridad competente autoriza o autorizo la construccion o reforma e identificacion del inmueble. En caso de que el solicitante de la valuacion no suministre esta informacion podra ser omitida del informe y debera dejarse constancia del hecho.', 'reporte_licencia_construccion'],
        ['5', 'Constitucion de la PH (solo para bienes inmuebles sometidos a este regimen PH)', 'Corresponde a la identificacion de los datos de la escritura publica a la cual se somete al regimen de propiedad horizontal el edificio, conjunto o agrupacion donde se localiza el bien inmueble objeto de valuacion: numero de la escritura, fecha, numero de la notaria y circulo registral al cual pertenece.', 'reporte_constitucion_ph'],
        ['6', 'Coeficiente de propiedad', 'Corresponde a la identificacion del coeficiente de copropiedad para cada uno de los bienes inmuebles objetos de valuacion en el regimen de PH, cuando aplique.', 'reporte_coeficiente_propiedad'],
        ['7', 'Afectaciones', 'Indica las afectaciones que presente el inmueble desde el punto de vista juridico, tales como afectacion a patrimonio de familia, embargo, medida cautelar, vivienda familiar, propiedad horizontal u otras limitaciones que deban destacarse en el informe.', 'reporte_afectaciones'],
    ];

    function initSubtabs() {
        document.querySelectorAll('[data-subtabs]').forEach((wrap) => {
            const buttons = Array.from(wrap.querySelectorAll('[data-subtab-target]'));
            const root = wrap.parentElement;
            if (!root || !buttons.length) return;
            const panes = Array.from(root.querySelectorAll('[data-subtab-pane]'));
            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = btn.getAttribute('data-subtab-target') || '';
                    buttons.forEach((item) => item.classList.toggle('is-active', item === btn));
                    panes.forEach((pane) => {
                        pane.classList.toggle('is-active', pane.getAttribute('data-subtab-pane') === target);
                    });
                });
            });
        });
    }

    function setCampo(id, value) {
        const el = document.getElementById('icj-' + id);
        if (!el) return;
        el.value = String(value || '');
    }

    function escaparHtml(valor) {
        return String(valor || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function mostrarPanelBusqueda(show) {
        if (!searchResults) return;
        searchResults.classList.toggle('is-visible', !!show);
    }

    function renderResultadosBusqueda(resultados, matriculaBuscada) {
        if (!searchResultsBody || !searchResultsTitle || !searchResultsNote) return;
        const lista = Array.isArray(resultados) ? resultados : [];
        const filtro = String(matriculaBuscada || '').trim();
        searchResultsTitle.textContent = filtro ? `Resultados para ${filtro}` : 'Matriculas guardadas';
        searchResultsNote.textContent = filtro
            ? `${lista.length} registro(s) encontrado(s).`
            : 'Registros recientes guardados en el repositorio juridico.';

        if (!lista.length) {
            searchResultsBody.innerHTML = `<div class="icj-search-empty">${filtro ? 'No se encontraron matriculas guardadas con ese criterio.' : 'Aun no hay matriculas guardadas para mostrar.'}</div>`;
            mostrarPanelBusqueda(true);
            return;
        }

        searchResultsBody.innerHTML = `
            <div class="table-responsive">
                <table class="icj-search-table">
                    <thead>
                        <tr>
                            <th>Matricula</th>
                            <th>Municipio</th>
                            <th>Circulo</th>
                            <th>Estado</th>
                            <th>Actualizado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        ${lista.map((item, index) => `
                            <tr>
                                <td>${escaparHtml(item.matricula_inmobiliaria || '')}</td>
                                <td>${escaparHtml(item.municipio || '')}</td>
                                <td>${escaparHtml(item.circulo_registral || '')}</td>
                                <td>${escaparHtml(item.estado_folio || '')}</td>
                                <td>${escaparHtml(item.updated_at || '')}</td>
                                <td class="icj-search-action">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-icj-load-result="${index}">Cargar</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger ms-1" data-icj-delete-result="${index}" title="Eliminar este registro del repositorio">Eliminar</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            </div>
        `;
        searchResultsBody.dataset.resultados = JSON.stringify(lista);
        mostrarPanelBusqueda(true);
    }

    function cargarResultadoBusqueda(item, matriculaFallback) {
        const registro = item && typeof item === 'object' ? item : null;
        if (!registro || !registro.payload) {
            alert('El registro seleccionado no tiene informacion recuperable.');
            return;
        }
        if (draftKeyInput) {
            draftKeyInput.value = registro.draft_key || '';
        }
        if (archivoInput) {
            archivoInput.value = '';
        }
        aplicarPayload(registro.payload);
        if (autosaveTime) autosaveTime.textContent = registro.updated_at || 'Recuperado';
        if (archivoMeta) archivoMeta.textContent = `Registro recuperado por matricula ${registro.matricula_inmobiliaria || matriculaFallback || ''}.`;
        if (searchMatriculaInput && registro.matricula_inmobiliaria) {
            searchMatriculaInput.value = registro.matricula_inmobiliaria;
        }
        setAutosaveState('Registro cargado', 'saved');
    }

    function formatearTextoHtml(valor) {
        return escaparHtml(valor).replace(/\n/g, '<br>');
    }

    function obtenerValorReporte(campo) {
        const el = document.getElementById('icj-' + campo);
        return el ? String(el.value || '').trim() : '';
    }

    function setBadge(level, text) {
        if (!badge) return;
        badge.className = 'icj-badge ' + (level || 'bajo');
        badge.textContent = text || 'Sin analizar';
    }

    function setAutosaveState(text, mode) {
        if (!autosaveState) return;
        autosaveState.textContent = text || 'Autoguardado activo';
        autosaveState.className = 'icj-autosave-pill' + (mode ? ' is-' + mode : '');
    }

    function setAnalyzeState(loading, text) {
        if (!analyzeBtn) return;
        analyzeBtn.disabled = !!loading;
        analyzeBtn.textContent = text || (loading ? 'Analizando...' : 'Analizar certificado');
    }

    function resetAll(options = {}) {
        const preserveFile = options && options.preserveFile === true;
        const preserveSearch = options && options.preserveSearch === true;
        camposIds.forEach(id => setCampo(id, ''));
        document.querySelectorAll('.icj-field-approval, .icj-block-approval').forEach(chk => {
            chk.checked = false;
        });
        ['tradicion','gravamenes','limitaciones_dominio','medidas_cautelares','propiedad_horizontal','otras'].forEach(id => {
            const chk = document.getElementById('icj-check-' + id);
            if (chk) chk.checked = false;
            const count = document.getElementById('icj-check-count-' + id);
            if (count) {
                count.textContent = 'Anotaciones: ninguna';
                count.className = 'icj-checkcount is-empty';
            }
            const meta = document.getElementById('icj-check-meta-' + id);
            if (meta) meta.textContent = 'Sin clasificar';
        });
        if (resultado) resultado.value = '';
        if (textoExtraido) textoExtraido.value = '';
        if (archivoMeta) archivoMeta.textContent = 'Aun no se ha procesado ningun archivo.';
        if (salvedad) salvedad.textContent = 'La lectura automatica tiene alcance pericial y registral preliminar. Sirve como apoyo tecnico para el analista, sin reemplazar un estudio juridico de titulos ni un pronunciamiento de autoridad competente.';
        if (alertasWrap) alertasWrap.innerHTML = '<div class="icj-alert icj-muted">Todavia no hay alertas generadas.</div>';
        if (observacionesWrap) observacionesWrap.innerHTML = '<div class="icj-alert icj-muted">Todavia no hay observaciones generadas.</div>';
        if (anotacionesParesWrap) anotacionesParesWrap.innerHTML = '<div class="icj-anotacion icj-muted">Aun no se han relacionado anotaciones en pares.</div>';
        if (anotacionesWrap) anotacionesWrap.innerHTML = '<div class="icj-anotacion icj-muted">Aun no se han detectado anotaciones.</div>';
        [tradicionWrap, gravamenesWrap, limitacionesWrap, medidasWrap, otrasWrap].forEach((wrap) => {
            if (wrap) wrap.innerHTML = '<div class="icj-alert icj-muted">Aun no se han identificado anotaciones para este cuadro.</div>';
        });
        if (auditStatus) {
            auditStatus.textContent = 'Pendiente de validar';
            auditStatus.className = 'icj-audit-status is-pending';
        }
        if (auditTotal) auditTotal.textContent = 'Total detectadas: 0';
        if (auditClasificadas) auditClasificadas.textContent = 'Clasificadas en cuadros: 0';
        if (auditLista) auditLista.textContent = 'Aun no hay anotaciones consolidadas para revisar.';
        if (checkAuditStatus) {
            checkAuditStatus.textContent = 'Pendiente de validar';
            checkAuditStatus.className = 'icj-audit-status is-pending';
        }
        if (checkAuditTotal) checkAuditTotal.textContent = 'Total esperado: 0';
        if (checkAuditClasificado) checkAuditClasificado.textContent = 'Total clasificado: 0';
        if (checkAuditLista) checkAuditLista.textContent = 'Aun no hay distribucion consolidada por factores.';
        if (semaforoManual) semaforoManual.value = '';
        if (clasificacionManual) clasificacionManual.value = '';
        if (revisionAnalista) revisionAnalista.value = '';
        if (revisionAnalistaTab) revisionAnalistaTab.value = '';
        if (salvedadFinal) salvedadFinal.value = 'La presente lectura registral tiene alcance pericial, preliminar y operativo. Sirve como soporte tecnico del analista para el informe valuatorio y no sustituye un estudio juridico de titulos ni un pronunciamiento de autoridad competente. Cualquier decision comercial, contractual, valuatoria o judicial debe apoyarse en la revision humana especializada y en el contraste integral de los documentos fuente.';
        if (salvedadFinalTab) salvedadFinalTab.value = salvedadFinal ? salvedadFinal.value : '';
        if (draftKeyInput) draftKeyInput.value = '';
        if (!preserveSearch && searchMatriculaInput) searchMatriculaInput.value = '';
        if (!preserveFile && archivoInput) archivoInput.value = '';
        if (reporteProfesional) reporteProfesional.value = '';
        currentPayload = {};
        setBadge('bajo', 'Sin analizar');
        setAutosaveState('Autoguardado activo', '');
        setAnalyzeState(false, 'Analizar certificado');
        actualizarVistaImpresionProfesional();
    }

    function textoLista(items) {
        if (!Array.isArray(items) || !items.length) return '';
        return items.map(item => {
            if (typeof item === 'string') return item;
            if (item && typeof item === 'object') {
                return item.texto || item.descripcion || item.titulo || JSON.stringify(item);
            }
            return String(item || '');
        }).filter(Boolean).join('\n');
    }

    function primerTextoLista(items) {
        if (!Array.isArray(items) || !items.length) return '';
        for (const item of items) {
            if (typeof item === 'string' && item.trim()) return item.trim();
            if (item && typeof item === 'object') {
                const candidato = item.texto || item.descripcion || item.titulo || item.nombre || item.label || '';
                if (String(candidato).trim()) return String(candidato).trim();
            }
        }
        return '';
    }

    function limpiarFragmentoTitularidad(valor) {
        return String(valor || '')
            .replace(/\s+/g, ' ')
            .replace(/^anotaci[oó]n\s*no?\.?\s*\d+\s*/i, '')
            .replace(/^especificaci[oó]n\s*:\s*/i, '')
            .trim();
    }

    function resumirModoAdquisicion(texto) {
        const fuente = String(texto || '').toLowerCase();
        if (!fuente) return '';
        if (fuente.includes('compraventa')) return 'Compraventa';
        if (fuente.includes('adjudicacion')) return 'Adjudicacion';
        if (fuente.includes('sucesion')) return 'Sucesion';
        if (fuente.includes('donacion')) return 'Donacion';
        if (fuente.includes('permuta')) return 'Permuta';
        if (fuente.includes('dacion')) return 'Dacion en pago';
        if (fuente.includes('remate')) return 'Remate';
        if (fuente.includes('transferencia')) return 'Transferencia de dominio';
        return '';
    }

    function resumirDocumentoSoporte(texto, fallbackDocumento = '') {
        const base = String(texto || '');
        const doc = String(fallbackDocumento || '').trim();
        const matchEscritura = base.match(/escritura\s*(?:publica\s*)?(?:no\.?|n[oº])?\s*([A-Za-z0-9\-/.]+)/i);
        if (matchEscritura && matchEscritura[1]) return `Escritura ${matchEscritura[1]}`;
        const matchSentencia = base.match(/sentencia\s*(?:no\.?|n[oº])?\s*([A-Za-z0-9\-/.]+)/i);
        if (matchSentencia && matchSentencia[1]) return `Sentencia ${matchSentencia[1]}`;
        const matchResol = base.match(/resoluci[oó]n\s*(?:no\.?|n[oº])?\s*([A-Za-z0-9\-/.]+)/i);
        if (matchResol && matchResol[1]) return `Resolucion ${matchResol[1]}`;
        if (doc && !/^de$/i.test(doc)) return doc;
        return '';
    }

    function normalizarValorActo(valor) {
        const limpio = limpiarValorRegistral(valor);
        if (!limpio) return '';
        const candidatos = limpio.match(/[0-9][0-9\.,]*/g) || [];
        if (!candidatos.length) return '';
        const mejor = candidatos.sort((a, b) => b.replace(/[^\d]/g, '').length - a.replace(/[^\d]/g, '').length)[0] || '';
        const depurado = mejor.replace(/\s+/g, '');
        return depurado.replace(/[^\d.,]/g, '');
    }

    function seleccionarMejorMonto(candidatos) {
        const validos = (Array.isArray(candidatos) ? candidatos : [])
            .map(item => normalizarValorActo(item))
            .filter(Boolean);
        if (!validos.length) return '';
        return validos.sort((a, b) => {
            const digitosA = a.replace(/[^\d]/g, '').length;
            const digitosB = b.replace(/[^\d]/g, '').length;
            if (digitosB !== digitosA) return digitosB - digitosA;
            const decimalesA = /[.,]\d{2}$/.test(a) ? 1 : 0;
            const decimalesB = /[.,]\d{2}$/.test(b) ? 1 : 0;
            return decimalesB - decimalesA;
        })[0] || '';
    }

    function extraerValorActoTexto(texto, fallback = '') {
        const base = normalizarTextoRegistral(texto);
        const fallbackNormalizado = normalizarValorActo(fallback);
        if (!base) return fallbackNormalizado;

        if (/valor\s+acto\s*:\s*\$?\s*0(?=[.,]0+|\s|especificaci|personas|intervienen|anotaci|de\s*:|$)/i.test(base)) {
            return '0';
        }

        const regexes = [
            /valor\s+acto\s*:\s*\$?\s*([0-9][0-9\.,\s]{3,60}?)(?=\s+especificaci(?:o|ó|Ã³)n|\s+personas\s+que\s+intervienen|\s+se\s+cancela\s+anotaci(?:o|ó|Ã³)n|\s+anotaci(?:o|ó|Ã³)n\s*:|\s+de\s*:|$)/ig,
            /valor\s+acto\s*:\s*\$?\s*([0-9][0-9\.,]{1,40}?)(?=\s|especificaci|personas|intervienen|anotaci|de\s*:|$)/ig,
        ];

        const candidatos = [];
        for (const regex of regexes) {
            regex.lastIndex = 0;
            let match;
            while ((match = regex.exec(base)) !== null) {
                if (match[1]) {
                    const v = normalizarValorActo(match[1]);
                    if (v) candidatos.push(v);
                }
            }
        }

        const mejor = seleccionarMejorMonto(candidatos);
        if (mejor) return mejor;

        return fallbackNormalizado;
    }

    function normalizarTextoOcrAnotaciones(texto) {
        return String(texto || '')
            .replace(/ANOTACION\s*Nro/gi, 'ANOTACION: Nro')
            .replace(/ANOTACION\s*No/gi, 'ANOTACION: Nro')
            .replace(/ANOTACIONNro/gi, 'ANOTACION: Nro')
            .replace(/VALORACTO/gi, 'VALOR ACTO')
            .replace(/PERSONASQUEINTERVIENEN/gi, 'PERSONAS QUE INTERVIENEN')
            .replace(/RADICACION/gi, 'RADICACION')
            .replace(/DOC:/gi, 'Doc:')
            .replace(/Doc\s*\.\s*:/gi, 'Doc:')
            .replace(/Doc\s+(OFICIO|RESOLUCION|AUTO|SENTENCIA|ESCRITURA|ACTA|CONTRATO|CARTA|CESION|DOCUMENTO|OTRO)\b/gi, 'Doc: $1')
            .replace(/Doc\.(?=[A-Z]{4,})/g, 'Doc: ');
    }

    function puntajeDetalleAnotacion(item) {
        return [
            String(item?.valor || '').replace(/[^\d]/g, '').length * 5,
            String(item?.documento || '').length * 2,
            String(item?.especificacion || '').length * 2,
            String(item?.personaDe || '').length + String(item?.personaA || '').length,
            String(item?.texto || '').length,
        ].reduce((acc, val) => acc + Number(val || 0), 0);
    }

    function combinarDetallesAnotacion(base, extra) {
        if (!base) return extra;
        if (!extra) return base;
        const mejor = puntajeDetalleAnotacion(extra) >= puntajeDetalleAnotacion(base) ? extra : base;
        const otro = mejor === extra ? base : extra;
        return {
            orden: mejor.orden || otro.orden || '',
            fecha: mejor.fecha || otro.fecha || '',
            documento: mejor.documento || otro.documento || '',
            especificacion: mejor.especificacion || otro.especificacion || '',
            personas: mejor.personas || otro.personas || '',
            personaDe: mejor.personaDe || otro.personaDe || '',
            personaA: mejor.personaA || otro.personaA || '',
            valor: extraerValorActoTexto(`${mejor.texto || ''} ${otro.texto || ''}`, mejor.valor || otro.valor || ''),
            texto: String(mejor.texto || '').length >= String(otro.texto || '').length ? mejor.texto : otro.texto,
            categoria: mejor.categoria || otro.categoria || '',
            estado_juridico: mejor.estado_juridico || otro.estado_juridico || '',
            afecta_inmueble: mejor.afecta_inmueble || otro.afecta_inmueble || '',
        };
    }

    function normalizarCategoriaRegistral(valor) {
        const base = String(valor || '').toLowerCase().trim();
        if (!base) return '';
        if (base === 'tradicion') return 'tradicion';
        if (base === 'gravamen') return 'gravamen';
        if (base === 'limitacion_dominio') return 'limitacion_dominio';
        if (base === 'medida_cautelar') return 'medida_cautelar';
        if (base === 'propiedad_horizontal') return 'propiedad_horizontal';
        return '';
    }

    function obtenerOrdenDesdeTexto(valor) {
        return String(((String(valor || '').match(/anotaci(?:o|ó|Ã³)n\s*(?::)?\s*(?:nro|no)?\.?\s*0*([0-9]+)/i) || [])[1] || '')).trim();
    }

    function extraerTotalAnotacionesDeclarado(texto) {
        const base = normalizarTextoRegistral(texto);
        if (!base) return 0;
        const match = base.match(/nro\s+total\s+de\s+anotaciones\s*:\s*\*?\s*([0-9]{1,4})\s*\*?/i)
            || base.match(/total\s+de\s+anotaciones\s*:\s*\*?\s*([0-9]{1,4})\s*\*?/i);
        return match && match[1] ? Number(match[1]) : 0;
    }

    function construirMapaCategoriasRelacionadas(payload) {
        const mapa = new Map();
        const relaciones = Array.isArray(payload?.anotaciones_relacionadas) ? payload.anotaciones_relacionadas : [];
        relaciones.forEach((item) => {
            const categoria = normalizarCategoriaRegistral(item?.categoria || '');
            if (!categoria) return;
            const origen = item?.afectacion_origen || null;
            const cancelacion = item?.anotacion_cancelacion || null;
            [origen, cancelacion].forEach((detalle) => {
                if (!detalle) return;
                const orden = normalizarOrdenAnotacionCanonica(detalle.orden || obtenerOrdenDesdeTexto(detalle.texto || ''));
                if (!orden) return;
                mapa.set(orden, categoria);
            });
        });
        return mapa;
    }

    function inferirCategoriaRegistral(detalle, mapaRelacionadas = new Map()) {
        const porRelacion = mapaRelacionadas.get(String(detalle?.orden || '').trim()) || '';
        if (porRelacion) return porRelacion;
        const explicita = normalizarCategoriaRegistral(detalle?.categoria || '');
        if (explicita) return explicita;
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        const esModoAdquisicionTraslaticio = /m\s*0?\s*1\s*[0-9]{2,3}|modo\s+de\s+adquisi/i.test(base);
        if (esModoAdquisicionTraslaticio || /(compraventa|adjudicaci[oó]n|sucesi[oó]n|donaci[oó]n|permuta|daci[oó]n|remate|transferencia|aporte|fiducia|englobe|segregaci[oó]n|loteo|cesi[oó]n|posici[oó]n contractual|resoluci[oó]n\s+administrativa|modo\s+de\s+adquisici[oó]n)/i.test(base)) {
            return 'tradicion';
        }
        if (/(reglamento propiedad horizontal|propiedad horizontal|copropiedad|ley 675|coeficientes)/i.test(base)) {
            return 'propiedad_horizontal';
        }
        if (/(embargo|demanda|medida cautelar|prohibici[oó]n|restituci[oó]n de tierras|proceso judicial|secuestre)/i.test(base)) {
            return 'medida_cautelar';
        }
        if (/(hipoteca|gravamen|prenda|cancelaci[oó]n hipoteca|ampliaci[oó]n hipoteca|hipoteca abierta)/i.test(base)) {
            return 'gravamen';
        }
        if (/(usufructo|patrimonio de familia|afectaci[oó]n a vivienda familiar|servidumbre|limitaci[oó]n al dominio)/i.test(base)) {
            return 'limitacion_dominio';
        }
        return 'otras';
    }

    function describirActoRegistral(detalle, categoria = '') {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        if (categoria === 'gravamen') {
            if (/cancelaci[oó]n/i.test(base) && /hipoteca/i.test(base)) return 'Cancelacion de hipoteca';
            if (/ampliaci[oó]n/i.test(base) && /hipoteca/i.test(base)) return 'Ampliacion de hipoteca';
            if (/hipoteca abierta/i.test(base)) return 'Hipoteca abierta';
            if (/hipoteca/i.test(base)) return 'Constitucion de hipoteca';
            return 'Gravamen registrado';
        }
        if (categoria === 'limitacion_dominio') {
            if (/reglamento propiedad horizontal/i.test(base)) return 'Reglamento de propiedad horizontal';
            if (/afectaci[oó]n a vivienda familiar/i.test(base)) return 'Afectacion a vivienda familiar';
            if (/patrimonio de familia/i.test(base)) return 'Patrimonio de familia';
            if (/usufructo/i.test(base)) return 'Usufructo';
            if (/servidumbre/i.test(base)) return 'Servidumbre';
            return 'Limitacion al dominio';
        }
        if (categoria === 'medida_cautelar') {
            if (/cancelaci[oó]n/i.test(base) && /embargo/i.test(base)) return 'Desembargo o levantamiento';
            if (/embargo/i.test(base)) return 'Embargo';
            if (/demanda/i.test(base)) return 'Demanda registrada';
            if (/restituci[oó]n de tierras/i.test(base)) return 'Anotacion de restitucion de tierras';
            return 'Medida cautelar o judicial';
        }
        if (categoria === 'tradicion') {
            const modo = resumirModoAdquisicion(base);
            if (modo) return modo;
            if (/englobe/i.test(base)) return 'Englobe';
            if (/segregaci[oó]n/i.test(base)) return 'Segregacion';
            if (/fiducia/i.test(base)) return 'Transferencia fiduciaria';
            return 'Acto de tradicion';
        }
        if (categoria === 'propiedad_horizontal') {
            return describirActoPh(detalle);
        }
        return 'Otra anotacion registral';
    }

    function obtenerAnotacionesRegistralesCompletas(payload) {
        const mapaRelacionadas = construirMapaCategoriasRelacionadas(payload);
        const desdePayload = (Array.isArray(payload?.anotaciones) ? payload.anotaciones : [])
            .map(parsearAnotacionEstructurada)
            .filter(Boolean);
        const desdeTexto = extraerAnotacionesDesdeTextoCompleto(payload?.texto_extraido || '');
        const mapa = new Map();

        [...desdePayload, ...desdeTexto].forEach((item) => {
            const clave = item.orden ? `orden|${item.orden}` : `texto|${item.documento || ''}|${item.especificacion || ''}`;
            const actual = mapa.get(clave);
            mapa.set(clave, combinarDetallesAnotacion(actual, item));
        });

        return Array.from(mapa.values())
            .map((item) => Object.assign({}, item, { categoria_final: inferirCategoriaRegistral(item, mapaRelacionadas) }))
            .sort((a, b) => Number(a.orden || 0) - Number(b.orden || 0));
    }

    function extraerValorActoTexto(texto, fallback = '') {
        const base = normalizarTextoRegistral(texto);
        const fallbackNormalizado = normalizarValorActo(fallback);
        if (!base) return fallbackNormalizado;

        if (/valor\s+acto\s*:\s*\$?\s*0(?=[.,]0+|\s|especificaci|personas|intervienen|anotaci|de\s*:|$)/i.test(base)) {
            return '0';
        }

        const regexes = [
            /valor\s+acto\s*:\s*\$?\s*([0-9][0-9\.,\s]{1,60}?)(?=\s+especificaci(?:o|Ã³|ÃƒÂ³)n|\s+personas\s+que\s+intervienen|\s+se\s+cancela\s+anotaci(?:o|Ã³|ÃƒÂ³)n|\s+anotaci(?:o|Ã³|ÃƒÂ³)n\s*:|\s+de\s*:|$)/ig,
            /valor\s+acto\s*:\s*\$?\s*([0-9][0-9\.,]{1,40}?)(?=\s|especificaci|personas|intervienen|anotaci|de\s*:|$)/ig,
        ];

        const candidatos = [];
        for (const regex of regexes) {
            regex.lastIndex = 0;
            let match;
            while ((match = regex.exec(base)) !== null) {
                if (match[1]) {
                    const v = normalizarValorActo(match[1]);
                    if (v) candidatos.push(v);
                }
            }
        }

        const mejor = seleccionarMejorMonto(candidatos);
        if (mejor) return mejor;

        return fallbackNormalizado;
    }

    function parsearAnotacionEstructurada(item) {
        const textoBase = normalizarTextoOcrAnotaciones(item?.texto || '');
        const texto = normalizarTextoRegistral(textoBase)
            .replace(/OFICINA DE REGISTRO DE INSTRUMENTOS PUBLICOS DE CARTAGENA\s+CERTIFICADO DE TRADICION\s+MATRICULA INMOBILIARIA/gi, ' ')
            .replace(/La validez de este documento podr[aá] verificarse en la p[aá]gina certificados\.supernotariado\.gov\.co/gi, ' ')
            .replace(/Certificado generado con el Pin No:\s*[0-9\-]+/gi, ' ')
            .replace(/Nro Matr[ií]cula:\s*[0-9\-]+/gi, ' ')
            .replace(/Pagina\s+\d+\s+TURNO:\s*[0-9\-]+/gi, ' ')
            .replace(/Impreso el\s+[^"]+/gi, ' ')
            .replace(/"ESTE CERTIFICADO REFLEJA LA SITUACION JURIDICA DEL INMUEBLE\s+HASTA LA FECHA Y HORA DE SU EXPEDICION"/gi, ' ')
            .replace(/No tiene validez sin la firma del registrador en la ultima p[aá]gina/gi, ' ')
            .replace(/SUPERINTENDENCIA DE NOTARIADO Y REGISTRO LA GUARDA DE LA FE PUBLICA/gi, ' ')
            .trim();
        if (!texto) return null;

        const orden = String(item?.orden || '').trim() || ((texto.match(/anotaci(?:o|Ã³)n\s*:?\s*(?:nro|no)?\.?\s*0*([0-9]+)/i) || [])[1] || '');
        const fecha = String(item?.fecha || '').trim() || ((texto.match(/fecha\s*:\s*([0-9\-\/]+)/i) || [])[1] || '');
        const documento = limpiarValorRegistral(((texto.match(/doc\s*\.?\s*:\s*(.+?)(?=\s+valor\s+acto|\s+especificaci(?:o|Ã³)n|\s+personas\s+que\s+intervienen|$)/i) || texto.match(/\b(OFICIO|RESOLUCION|AUTO|SENTENCIA|ESCRITURA|ACTA|CONTRATO|CARTA|CESION|DOCUMENTO)\s+[A-Z0-9][^]+?(?=\s+VALOR\s+ACTO|\s+ESPECIFICACION|\s+PERSONAS\s+QUE\s+INTERVIENEN|$)/i) || [])[1] || item?.documento || ''))
            .replace(/\s+valor\s+acto.*$/i, '')
            .trim();
        const especificacion = limpiarValorRegistral(((texto.match(/especificaci(?:o|Ã³)n\s*:\s*(.+?)(?=\s+personas\s+que\s+intervienen|\s+de\s*:|\s+anotaci(?:o|Ã³)n\s*:|$)/i) || [])[1] || ''));
        const valor = String(item?.valor || '').trim() !== ''
            ? String(item.valor).trim()
            : extraerValorActoTexto(texto, item?.valor || '');

        let personas = '';
        let personaDe = '';
        let personaA = '';
        const matchPersonas = texto.match(/personas\s+que\s+intervienen\s+en\s+el\s+acto.*?(?=anotaci(?:o|Ã³)n\s*:|$)/i);
        if (matchPersonas && matchPersonas[0]) {
            personas = limpiarValorRegistral(matchPersonas[0]
                .replace(/^personas\s+que\s+intervienen\s+en\s+el\s+acto[^:]*:?/i, '')
                .replace(/\s+[XI]-Titular.*$/i, '')
                .replace(/\bx\b$/i, '')
            );
        }
        if (!personas) {
            personas = limpiarValorRegistral(((texto.match(/\bde\s*:\s*(.+?)(?=\s+[XI]\b|\s+anotaci(?:o|Ã³)n\s*:|$)/i) || [])[1] || ''));
        }
        personaDe = limpiarValorRegistral(((texto.match(/\bde\s*:\s*(.+?)(?=\s+a\s*:|\s+anotaci(?:o|Ã³)n\s*:|$)/i) || [])[1] || ''));
        personaA = limpiarValorRegistral(((texto.match(/\ba\s*:\s*(.+?)(?=\s+[XI]\b|\s+anotaci(?:o|Ã³)n\s*:|$)/i) || [])[1] || ''));
        if (!personaDe && personas) {
            const partes = personas.split(/\s+a\s*:\s*/i);
            if (partes[0]) personaDe = limpiarValorRegistral(partes[0].replace(/^de\s*:\s*/i, ''));
            if (partes[1]) personaA = limpiarValorRegistral(partes[1]);
        }

        return {
            orden,
            fecha,
            documento,
            especificacion,
            personas,
            personaDe,
            personaA,
            valor,
            texto,
            categoria: String(item?.categoria || ''),
            estado_juridico: String(item?.estado_juridico || ''),
            _source: String(item?._source || ''),
        };
    }

    function extraerAnotacionesDesdeRelaciones(payload) {
        const relaciones = Array.isArray(payload?.anotaciones_relacionadas) ? payload.anotaciones_relacionadas : [];
        const salida = [];
        relaciones.forEach((item) => {
            [item?.afectacion_origen, item?.anotacion_cancelacion].forEach((detalle) => {
                if (!detalle) return;
                const estructurada = parsearAnotacionEstructurada(Object.assign({}, detalle, { _source: 'relacion' }));
                if (estructurada) salida.push(estructurada);
            });
        });
        return salida;
    }

    function obtenerAnotacionesRegistralesCompletas(payload) {
        const mapaRelacionadas = construirMapaCategoriasRelacionadas(payload);
        const desdePayload = (Array.isArray(payload?.anotaciones) ? payload.anotaciones : [])
            .map(item => parsearAnotacionEstructurada(Object.assign({}, item, { _source: 'payload' })))
            .filter(Boolean);
        const desdeTexto = extraerAnotacionesDesdeTextoCompleto(payload?.texto_extraido || '')
            .map(item => Object.assign({}, item, { _source: 'texto' }));
        const desdeRelaciones = extraerAnotacionesDesdeRelaciones(payload);
        const mapa = new Map();

        [...desdeTexto, ...desdeRelaciones, ...desdePayload].forEach((item) => {
            const clave = item.orden ? `orden|${item.orden}` : `texto|${item.documento || ''}|${item.especificacion || ''}`;
            const actual = mapa.get(clave);
            mapa.set(clave, actual ? {
                ...actual,
                ...item,
                documento: String(item.documento || '').trim() || String(actual.documento || '').trim(),
                especificacion: String(item.especificacion || '').trim() || String(actual.especificacion || '').trim(),
                personaDe: String(item.personaDe || '').trim() || String(actual.personaDe || '').trim(),
                personaA: String(item.personaA || '').trim() || String(actual.personaA || '').trim(),
                valor: String(item.valor || '').trim() !== '' ? String(item.valor).trim() : String(actual.valor || '').trim(),
                texto: String(actual._source || '') === 'payload' ? actual.texto : (String(item.texto || '').trim() || String(actual.texto || '').trim()),
                _source: String(item._source || '') || String(actual._source || ''),
            } : item);
        });

        return Array.from(mapa.values())
            .map((item) => Object.assign({}, item, { categoria_final: inferirCategoriaRegistral(item, mapaRelacionadas) }))
            .sort((a, b) => Number(a.orden || 0) - Number(b.orden || 0));
    }

    function parsearAnotacionEstructurada(item) {
        const textoBase = normalizarTextoOcrAnotaciones(item?.texto || '');
        const texto = normalizarTextoRegistral(textoBase);
        if (!texto) return null;

        const orden = String(item?.orden || '').trim() || ((texto.match(/anotaci(?:o|Ã³)n\s*:?\s*(?:nro|no)?\.?\s*0*([0-9]+)/i) || [])[1] || '');
        const fecha = String(item?.fecha || '').trim() || ((texto.match(/fecha\s*:\s*([0-9\-\/]+)/i) || [])[1] || '');
        const documento = limpiarValorRegistral(((texto.match(/doc\s*\.?\s*:\s*(.+?)(?=\s+valor\s+acto|\s+especificaci(?:o|Ã³)n|\s+personas\s+que\s+intervienen|$)/i) || texto.match(/\b(OFICIO|RESOLUCION|AUTO|SENTENCIA|ESCRITURA|ACTA|CONTRATO|CARTA|CESION|DOCUMENTO)\s+[A-Z0-9][^]+?(?=\s+VALOR\s+ACTO|\s+ESPECIFICACION|\s+PERSONAS\s+QUE\s+INTERVIENEN|$)/i) || [])[1] || item?.documento || ''))
            .replace(/\s+valor\s+acto.*$/i, '')
            .trim();
        const especificacion = limpiarValorRegistral(((texto.match(/especificaci(?:o|Ã³)n\s*:\s*(.+?)(?=\s+personas\s+que\s+intervienen|\s+de\s*:|$)/i) || [])[1] || ''));
        const valor = extraerValorActoTexto(texto, item?.valor || '');

        let personas = '';
        let personaDe = '';
        let personaA = '';
        const matchPersonas = texto.match(/personas\s+que\s+intervienen\s+en\s+el\s+acto.*?(?=anotaci(?:o|Ã³)n\s*:|$)/i);
        if (matchPersonas && matchPersonas[0]) {
            personas = limpiarValorRegistral(matchPersonas[0]
                .replace(/^personas\s+que\s+intervienen\s+en\s+el\s+acto[^:]*:?/i, '')
                .replace(/\s+[XI]-Titular.*$/i, '')
                .replace(/\bx\b$/i, '')
            );
        }
        if (!personas) {
            personas = limpiarValorRegistral(((texto.match(/\bde\s*:\s*(.+?)(?=\s+[XI]\b|$)/i) || [])[1] || ''));
        }
        personaDe = limpiarValorRegistral(((texto.match(/\bde\s*:\s*(.+?)(?=\s+a\s*:|$)/i) || [])[1] || ''));
        personaA = limpiarValorRegistral(((texto.match(/\ba\s*:\s*(.+?)(?=\s+[XI]\b|$)/i) || [])[1] || ''));
        if (!personaDe && personas) {
            const partes = personas.split(/\s+a\s*:\s*/i);
            if (partes[0]) personaDe = limpiarValorRegistral(partes[0].replace(/^de\s*:\s*/i, ''));
            if (partes[1]) personaA = limpiarValorRegistral(partes[1]);
        }

        return {
            orden,
            fecha,
            documento,
            especificacion,
            personas,
            personaDe,
            personaA,
            valor,
            texto,
            categoria: String(item?.categoria || ''),
            estado_juridico: String(item?.estado_juridico || ''),
        };
    }

    function extraerAnotacionesDesdeTextoCompleto(textoExtraidoRaw) {
        const texto = normalizarTextoOcrAnotaciones(textoExtraidoRaw || '');
        if (!texto.trim()) return [];
        const regexInicio = /anotaci(?:o|Ã³)n\s*:?\s*(?:nro|no)?\.?\s*0*[0-9]+/ig;
        const indices = [];
        let match;
        while ((match = regexInicio.exec(texto)) !== null) {
            indices.push(match.index);
        }
        if (!indices.length) return [];

        const partes = indices.map((inicio, idx) => {
            const fin = idx + 1 < indices.length ? indices[idx + 1] : texto.length;
            return texto.slice(inicio, fin).trim();
        }).filter(Boolean);

        return partes
            .map(item => parsearAnotacionEstructurada({ texto: item }))
            .filter(Boolean);
    }

    function extraerAnotacionesDesdeRelaciones(payload) {
        const relaciones = Array.isArray(payload?.anotaciones_relacionadas) ? payload.anotaciones_relacionadas : [];
        const salida = [];
        relaciones.forEach((item) => {
            [item?.afectacion_origen, item?.anotacion_cancelacion].forEach((detalle) => {
                if (!detalle) return;
                const estructurada = parsearAnotacionEstructurada(detalle);
                if (estructurada) salida.push(estructurada);
            });
        });
        return salida;
    }

    function obtenerAnotacionesRegistralesCompletas(payload) {
        const mapaRelacionadas = construirMapaCategoriasRelacionadas(payload);
        const desdePayload = (Array.isArray(payload?.anotaciones) ? payload.anotaciones : [])
            .map(parsearAnotacionEstructurada)
            .filter(Boolean);
        const desdeTexto = extraerAnotacionesDesdeTextoCompleto(payload?.texto_extraido || '');
        const desdeRelaciones = extraerAnotacionesDesdeRelaciones(payload);
        const mapa = new Map();

        [...desdePayload, ...desdeTexto, ...desdeRelaciones].forEach((item) => {
            const clave = item.orden ? `orden|${item.orden}` : `texto|${item.documento || ''}|${item.especificacion || ''}`;
            const actual = mapa.get(clave);
            mapa.set(clave, combinarDetallesAnotacion(actual, item));
        });

        return Array.from(mapa.values())
            .map((item) => Object.assign({}, item, { categoria_final: inferirCategoriaRegistral(item, mapaRelacionadas) }))
            .sort((a, b) => Number(a.orden || 0) - Number(b.orden || 0));
    }

    function obtenerAnotacionTitularidad(payload) {
        const anotaciones = Array.isArray(payload?.anotaciones) ? payload.anotaciones : [];
        return anotaciones.find(item => {
            const categoria = String(item?.categoria || '').toLowerCase();
            const texto = String(item?.texto || '').toLowerCase();
            const estado = String(item?.estado_juridico || '').toLowerCase();
            if (estado === 'solucionada') return false;
            if (categoria !== 'tradicion') return false;
            if (/(hipoteca|embargo|medida cautelar|gravamen|cancelacion|cancela|levantamiento)/i.test(texto)) return false;
            return /(compraventa|adjudicacion|sucesion|donacion|permuta|dacion|remate|transferencia)/i.test(texto);
        }) || null;
    }

    function parsearAnotacionEstructurada(item) {
        const texto = normalizarTextoRegistral(item?.texto || '');
        if (!texto) return null;

        const orden = String(item?.orden || '').trim() || ((texto.match(/anotaci(?:o|ó)n\s*:\s*nro\s*0*([0-9]+)/i) || [])[1] || '');
        const fecha = String(item?.fecha || '').trim() || ((texto.match(/fecha\s*:\s*([0-9\-\/]+)/i) || [])[1] || '');
        const documento = limpiarValorRegistral(((texto.match(/doc\s*\.?\s*:\s*(.+?)(?=\s+valor\s+acto|\s+especificaci(?:o|ó)n|\s+personas\s+que\s+intervienen|$)/i) || texto.match(/\b(OFICIO|RESOLUCION|AUTO|SENTENCIA|ESCRITURA|ACTA|CONTRATO|CARTA|CESION|DOCUMENTO)\s+[A-Z0-9][^]+?(?=\s+VALOR\s+ACTO|\s+ESPECIFICACION|\s+PERSONAS\s+QUE\s+INTERVIENEN|$)/i) || [])[1] || item?.documento || ''));
        const especificacion = limpiarValorRegistral(((texto.match(/especificaci(?:o|ó)n\s*:\s*(.+?)(?=\s+personas\s+que\s+intervienen|\s+de\s*:|$)/i) || [])[1] || ''));
        const valor = extraerValorActoTexto(texto, item?.valor || '');

        let personas = '';
        let personaDe = '';
        let personaA = '';
        const matchPersonas = texto.match(/personas\s+que\s+intervienen\s+en\s+el\s+acto.*?(?=anotaci(?:o|ó)n\s*:|$)/i);
        if (matchPersonas && matchPersonas[0]) {
            personas = limpiarValorRegistral(matchPersonas[0]
                .replace(/^personas\s+que\s+intervienen\s+en\s+el\s+acto[^:]*:?/i, '')
                .replace(/\s+[XI]-Titular.*$/i, '')
                .replace(/\bx\b$/i, '')
            );
        }
        if (!personas) {
            personas = limpiarValorRegistral(((texto.match(/\bde\s*:\s*(.+?)(?=\s+[XI]\b|$)/i) || [])[1] || ''));
        }
        personaDe = limpiarValorRegistral(((texto.match(/\bde\s*:\s*(.+?)(?=\s+a\s*:|$)/i) || [])[1] || ''));
        personaA = limpiarValorRegistral(((texto.match(/\ba\s*:\s*(.+?)(?=\s+[XI]\b|$)/i) || [])[1] || ''));
        if (!personaDe && personas) {
            const partes = personas.split(/\s+a\s*:\s*/i);
            if (partes[0]) personaDe = limpiarValorRegistral(partes[0].replace(/^de\s*:\s*/i, ''));
            if (partes[1]) personaA = limpiarValorRegistral(partes[1]);
        }

        return {
            orden,
            fecha,
            documento,
            especificacion,
            personas,
            personaDe,
            personaA,
            valor,
            texto,
            categoria: String(item?.categoria || ''),
            estado_juridico: String(item?.estado_juridico || ''),
        };
    }

    function extraerAnotacionesDesdeTextoCompleto(textoExtraidoRaw) {
        const texto = String(textoExtraidoRaw || '');
        if (!texto.trim()) return [];
        const partes = texto.split(/(?=ANOTACION:\s*Nro\s*\d+)/i).map(item => item.trim()).filter(Boolean);
        return partes
            .filter(item => /^ANOTACION:\s*Nro\s*\d+/i.test(item))
            .map(item => parsearAnotacionEstructurada({ texto: item }))
            .filter(Boolean);
    }

    function esAnotacionPh(detalle) {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        return /(propiedad horizontal|reglamento propiedad horizontal|coeficientes? de copropiedad|copropiedad|matricula matriz|unidad privada)/i.test(base);
    }

    function esActoDependienteDePh(detalle, payload) {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        const hayPh = String(payload?.campos?.reglamento_ph || '').toLowerCase() === 'si';
        if (!hayPh) return false;
        if (esAnotacionPh(detalle)) return true;
        return /(compraventa|adjudicaci[oÃ³]n|sucesi[oÃ³]n|donaci[oÃ³]n|permuta|daci[oÃ³]n|remate|transferencia)/i.test(base);
    }

    function esAnotacionTitularidadValida(detalle) {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        if (!base) return false;
        if (/(cancelaci[oó]n|cancela|levantamiento|hipoteca|gravamen|embargo|medida cautelar|reglamento propiedad horizontal|propiedad horizontal|copropiedad)/i.test(base)) {
            return false;
        }
        return /(compraventa|adjudicaci[oó]n|sucesi[oó]n|donaci[oó]n|permuta|daci[oó]n|remate|transferencia)/i.test(base);
    }

    function resumirAnotacionAcademica(detalle) {
        if (!detalle) return '';
        const partes = [];
        if (detalle.orden) partes.push(`Anot. ${detalle.orden}`);
        if (detalle.documento) partes.push(`Doc: ${detalle.documento}`);
        if (detalle.especificacion) partes.push(`Esp.: ${detalle.especificacion}`);
        if (detalle.personas) partes.push(`Personas: ${detalle.personas}`);
        if (detalle.valor) partes.push(`Valor: ${detalle.valor}`);
        return partes.join(' | ');
    }

    // Regla reforzada: el cuadro de PH solo debe incluir actos expresos del regimen
    // (constitucion, reglamento, reformas o coeficientes), evitando mezclar negocios
    // traslaticios o cancelaciones que solo ocurren dentro de un inmueble sometido a PH.
    function esAnotacionPh(detalle) {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        return /(reglamento\s+propiedad\s+horizontal|regimen\s+de\s+propiedad\s+horizontal|r[eé]gimen\s+de\s+propiedad\s+horizontal|constituci[oó]n\s+de\s+propiedad\s+horizontal|propiedad\s+horizontal|coeficientes?\s+de\s+copropiedad|copropiedad)/i.test(base);
    }

    function esActoDependienteDePh(detalle, payload) {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        const hayPh = String(payload?.campos?.reglamento_ph || '').toLowerCase() === 'si';
        if (!hayPh || !base) return false;

        const tieneAnclaPh = esAnotacionPh(detalle);
        if (!tieneAnclaPh) return false;

        const esNegocioTraslaticio = /(modo\s+de\s+adquisici[oó]n|modo\s+de\s+adquisici[oÃ³]n|compraventa|adjudicaci[oÃƒÂ³]n|adjudicaci[oÃ³]n|sucesi[oÃƒÂ³]n|sucesi[oÃ³]n|donaci[oÃƒÂ³]n|donaci[oÃ³]n|permuta|daci[oÃƒÂ³]n|daci[oÃ³]n|dacion\s+en\s+pago|remate|transferencia)/i.test(base);
        const esCargaOCancelacion = /(hipoteca|gravamen|embargo|medida\s+cautelar|cancelaci[oÃ³]n|cancelaci[oó]n|cancela|desembargo|levantamiento)/i.test(base);
        const esActoPropioDelRegimen = /(reforma|modificaci[oÃ³]n|modificaci[oó]n|aclaratoria|coeficientes?\s+de\s+copropiedad|reglamento\s+propiedad\s+horizontal|constituci[oÃ³]n\s+de\s+propiedad\s+horizontal|constituci[oó]n\s+de\s+propiedad\s+horizontal|ley\s+675)/i.test(base);

        if ((esNegocioTraslaticio || esCargaOCancelacion) && !esActoPropioDelRegimen) {
            return false;
        }

        return true;
    }

    function describirActoPh(detalle) {
        const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
        if (!base) return '';
        if (/(reglamento propiedad horizontal|constitucion de propiedad horizontal|limitacion al dominio: 360)/i.test(base)) {
            return 'Acto constitutivo de propiedad horizontal';
        }
        if (/(coeficientes? de copropiedad|aclaratoria.*coeficientes?|aclaratoria de la escritura)/i.test(base)) {
            return 'Acto aclaratorio o modificatorio de coeficientes';
        }
        if (/(reforma|modificacion|modifica|modificado|adicion|aclara)/i.test(base)) {
            return 'Acto reformatorio o aclaratorio del regimen PH';
        }
        if (/(unidad privada|matricula matriz|copropiedad)/i.test(base)) {
            return 'Acto relacionado con configuracion interna del regimen PH';
        }
        return 'Otro acto vinculado a propiedad horizontal';
    }

    function renderActosPh(items) {
        if (!phActosWrap) return;
        if (!items || !items.length) {
            phActosWrap.innerHTML = '<div class="icj-alert icj-muted">Aun no se han identificado actos de PH para mostrar en cuadro.</div>';
            return;
        }
        phActosWrap.innerHTML = `
            <table class="icj-act-table">
                <thead>
                    <tr>
                        <th># Anot.</th>
                        <th>Documento soporte</th>
                        <th>Descripcion del acto</th>
                        <th>Especificacion</th>
                        <th>DE</th>
                        <th>A</th>
                        <th>Valor del acto</th>
                    </tr>
                </thead>
                <tbody>
                    ${items.map(item => `
                        <tr>
                            <td>${item.orden || ''}</td>
                            <td>${item.documento || ''}</td>
                            <td>${describirActoPh(item)}</td>
                            <td>${item.especificacion || ''}</td>
                            <td>${item.personaDe || ''}</td>
                            <td>${item.personaA || ''}</td>
                            <td>${item.valor || ''}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    function renderCuadroRegistral(wrap, items, categoria) {
        if (!wrap) return;
        if (!items || !items.length) {
            wrap.innerHTML = '<div class="icj-alert icj-muted">Aun no se han identificado anotaciones para este cuadro.</div>';
            return;
        }
        wrap.innerHTML = `
            <table class="icj-act-table">
                <thead>
                    <tr>
                        <th># Anot.</th>
                        <th>Documento soporte</th>
                        <th>Descripcion del acto</th>
                        <th>Especificacion</th>
                        <th>DE</th>
                        <th>A</th>
                        <th>Valor del acto</th>
                    </tr>
                </thead>
                <tbody>
                    ${items.map(item => `
                        <tr>
                            <td>${item.orden || ''}</td>
                            <td>${item.documento || ''}</td>
                            <td>${describirActoRegistral(item, categoria)}</td>
                            <td>${item.especificacion || ''}</td>
                            <td>${item.personaDe || ''}</td>
                            <td>${item.personaA || ''}</td>
                            <td>${item.valor || ''}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    function renderControlAnotaciones(items, payload = {}) {
        if (!auditStatus || !auditTotal || !auditClasificadas || !auditLista) return;
        const ordenes = items
            .map(item => Number(item?.orden || 0))
            .filter(num => Number.isFinite(num) && num > 0)
            .sort((a, b) => a - b);
        const unicos = Array.from(new Set(ordenes));
        const totalDeclarado = extraerTotalAnotacionesDeclarado(payload?.texto_extraido || '');
        const maximo = totalDeclarado > 0 ? totalDeclarado : (unicos.length ? unicos[unicos.length - 1] : 0);
        const faltantes = [];
        for (let i = 1; i <= maximo; i++) {
            if (!unicos.includes(i)) faltantes.push(i);
        }
        const clasificados = items.filter(item => String(item?.categoria_final || '').trim() !== '').length;
        const coberturaTotal = totalDeclarado > 0 ? unicos.length === totalDeclarado : unicos.length > 0;
        const completo = coberturaTotal && faltantes.length === 0 && clasificados === items.length;

        auditStatus.textContent = completo ? 'Cobertura completa de anotaciones' : 'Cobertura pendiente de validar';
        auditStatus.className = `icj-audit-status ${completo ? 'is-complete' : 'is-pending'}`;
        auditTotal.textContent = totalDeclarado > 0
            ? `Total detectadas: ${items.length} de ${totalDeclarado} declaradas`
            : `Total detectadas: ${items.length}`;
        auditClasificadas.textContent = `Clasificadas en cuadros: ${clasificados}`;

        const detalleOrdenes = unicos.length ? unicos.join(', ') : 'ninguna';
        const detalleFaltantes = faltantes.length ? faltantes.join(', ') : 'ninguna';
        auditLista.innerHTML = `
            <strong>Anotaciones detectadas:</strong> ${detalleOrdenes}<br>
            ${totalDeclarado > 0 ? `<strong>Total declarado en CTYL:</strong> ${totalDeclarado}<br>` : ''}
            <strong>Anotaciones faltantes por secuencia:</strong> ${detalleFaltantes}
        `;
    }

    function obtenerAnotacionesPh(payload) {
        const anotaciones = Array.isArray(payload?.anotaciones) ? payload.anotaciones : [];
        let detalle = anotaciones
            .map(parsearAnotacionEstructurada)
            .filter(Boolean)
            .filter(esAnotacionPh);
        if (!detalle.length) {
            detalle = extraerAnotacionesDesdeTextoCompleto(payload?.texto_extraido || '').filter(esAnotacionPh);
        }
        return detalle;
    }

    function obtenerActosCuadroPh(payload) {
        return obtenerAnotacionesRegistralesCompletas(payload).filter(item => esActoDependienteDePh(item, payload));
    }

    function obtenerAnotacionTitularidadDetallada(payload) {
        const anotaciones = Array.isArray(payload?.anotaciones) ? payload.anotaciones : [];
        let candidatas = anotaciones
            .map(parsearAnotacionEstructurada)
            .filter(Boolean)
            .filter(esAnotacionTitularidadValida);
        if (!candidatas.length) {
            candidatas = extraerAnotacionesDesdeTextoCompleto(payload?.texto_extraido || '').filter(esAnotacionTitularidadValida);
        }
        return candidatas.length ? candidatas[candidatas.length - 1] : null;
    }

    function extraerResumenAlertas(alertas) {
        if (!Array.isArray(alertas) || !alertas.length) return '';
        return alertas.map(item => `${item.titulo || 'Alerta'}: ${item.observacion || ''}`).join('\n');
    }

    function normalizarTextoRegistral(texto) {
        return String(texto || '').replace(/\s+/g, ' ').trim();
    }

    function limpiarValorRegistral(valor) {
        return String(valor || '').replace(/\s+/g, ' ').trim();
    }

    function extraerEntreEtiquetas(texto, inicio, finales = []) {
        const normal = normalizarTextoRegistral(texto);
        const idx = normal.toLowerCase().indexOf(String(inicio || '').toLowerCase());
        if (idx < 0) return '';
        const segmento = normal.slice(idx);
        const dosPuntos = segmento.indexOf(':');
        if (dosPuntos < 0) return '';
        let valor = segmento.slice(dosPuntos + 1).trim();
        let corte = valor.length;
        finales.forEach(fin => {
            const pos = valor.toLowerCase().indexOf(String(fin || '').toLowerCase());
            if (pos >= 0 && pos < corte) corte = pos;
        });
        return limpiarValorRegistral(valor.slice(0, corte));
    }

    function mejorarCamposRegistrales(campos, textoExtraidoRaw) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return salida;

        const circulo = extraerEntreEtiquetas(texto, 'circulo registral', ['depto', 'departamento', 'municipio', 'vereda', 'fecha apertura']);
        const departamento = extraerEntreEtiquetas(texto, 'depto', ['municipio', 'vereda', 'fecha apertura']) || extraerEntreEtiquetas(texto, 'departamento', ['municipio', 'vereda', 'fecha apertura']);
        const municipio = extraerEntreEtiquetas(texto, 'municipio', ['vereda', 'fecha apertura', 'radicacion']);
        const vereda = extraerEntreEtiquetas(texto, 'vereda', ['fecha apertura', 'radicacion', 'anotacion']);
        const fechaApertura = extraerEntreEtiquetas(texto, 'fecha apertura', ['radicacion', 'con: escritura', 'escritura', 'codigo catastral']);

        const pinMatch = texto.match(/certificado\s+generado\s+con\s+el\s+pin\s*(?:no|nro|numero)?\.?\s*:?\s*([A-Za-z0-9-]{4,40})/i)
            || texto.match(/\bpin\s*(?:no|nro|numero)?\.?\s*:?\s*([A-Za-z0-9-]{4,40})/i);
        const fechaExpMatch = texto.match(/impreso\s+el\s+(.{12,120}?)(?=\s+(?:este certificado|no tiene validez|circulo registral))/i)
            || texto.match(/fecha\s+de\s+expedici[oó]n\s*:?\s*(.{8,80}?)(?=\s+(?:turno|pin|estado del folio|codigo catastral))/i);

        if (circulo) salida.circulo_registral = circulo;
        if (departamento) salida.departamento = departamento.replace(/\b(municipio|vereda)\b.*$/i, '').trim();
        if (municipio) salida.municipio = municipio.replace(/\bvereda\b.*$/i, '').trim();
        if (vereda) salida.vereda = vereda.replace(/\b(fecha apertura|radicacion|anotacion)\b.*$/i, '').trim();
        if (fechaApertura) salida.fecha_apertura = fechaApertura;
        if (fechaExpMatch && fechaExpMatch[1]) salida.fecha_expedicion = limpiarValorRegistral(fechaExpMatch[1]);
        if (pinMatch && pinMatch[1]) salida.pin = limpiarValorRegistral(pinMatch[1]);

        const circuloMatch = String(salida.circulo_registral || '').match(/^([0-9]{2,4}\s*-\s*[A-ZÁÉÍÓÚÑ ]{3,80})\b/u);
        if (circuloMatch && circuloMatch[1]) {
            salida.circulo_registral = limpiarValorRegistral(circuloMatch[1]);
        }
        if (!salida.orip || salida.orip === campos?.circulo_registral || salida.orip === salida.circulo_registral) {
            const oripMatch = String(salida.circulo_registral || '').match(/^[0-9]{2,4}\s*-\s*(.+)$/u);
            if (oripMatch && oripMatch[1]) {
                salida.orip = limpiarValorRegistral(oripMatch[1]);
            }
        }

        return salida;
    }

    function limpiarCodigoCatastral(valor) {
        return limpiarValorRegistral(String(valor || '')
            .replace(/cod(?:igo)?\s*catastral\s*ant(?:erior)?/gi, '')
            .replace(/cod(?:igo)?\s*catastral(?:\s*actual)?/gi, '')
            .replace(/\bc0d\b/gi, '')
            .replace(/\bcod\b/gi, '')
            .replace(/nupre/gi, '')
            .replace(/estado\s+del\s+folio/gi, '')
            .replace(/[^0-9A-Za-z\-]/g, ' '))
            .replace(/\s+/g, ' ')
            .trim();
    }

    function extraerCodigoCatastralPrincipal(valor) {
        const limpio = limpiarCodigoCatastral(valor);
        if (!limpio) return '';
        const candidatos = limpio.match(/[0-9][0-9A-Za-z-]{7,}/g) || [];
        if (!candidatos.length) return '';
        let mejor = candidatos.sort((a, b) => b.length - a.length)[0] || '';
        mejor = mejor.replace(/(?:COD|C0D)+$/i, '');
        return mejor.replace(/[^0-9A-Za-z-]/g, '');
    }

    function limpiarDireccionRegistral(valor) {
        return limpiarValorRegistral(String(valor || '')
            .replace(/^\s*urbano\s*/i, '')
            .replace(/^\s*\d+\)\s*/i, '')
            .replace(/\b(tipo|determinacion|determinación|destinacion|destinación)\s+del\s+inmueble\b.*$/i, '')
            .replace(/\b(tipo|determinacion|determinación|destinacion|destinación)\s+economica\b.*$/i, '')
            .replace(/\bmatricula\s+abierta\b.*$/i, '')
            .replace(/\bcabida\s+y\s+linderos\b.*$/i, '')
            .trim());
    }

    function extraerCabidaPrincipal(texto) {
        const normal = normalizarTextoRegistral(texto);
        const match = normal.match(/descripci[oó]n\s*:?\s*cabida\s+y\s+linderos\s*(.+?)(?=\s+complementaci(?:o|ó)n\s*:|\s+direccion\s+del\s+inmueble\s*:|\s+direcci(?:o|ó)n\s+del\s+inmueble\s*:|\s+anotaci(?:o|ó)n(?:es)?\s*:|\s+salvedades\s*:|$)/i);
        if (!match || !match[1]) return '';
        return limpiarValorRegistral(match[1]);
    }

    function extraerPrimerNumeroArea(texto) {
        const match = String(texto || '').match(/([0-9]+(?:[.,][0-9]+)?)\s*(?:m2|mt2|mts2|metros?\s*cuadrados?)/i);
        return match && match[1] ? limpiarValorRegistral(match[1]) : '';
    }

    function normalizarCamposCatastroMostrados(campos, textoExtraidoRaw) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return salida;

        if (salida.codigo_catastral_actual) {
            salida.codigo_catastral_actual = extraerCodigoCatastralPrincipal(salida.codigo_catastral_actual);
        }
        if (salida.codigo_catastral_anterior) {
            salida.codigo_catastral_anterior = extraerCodigoCatastralPrincipal(salida.codigo_catastral_anterior);
        }
        if (salida.nupre) {
            const nupreLimpio = extraerCodigoCatastralPrincipal(salida.nupre);
            salida.nupre = /^estado$/i.test(nupreLimpio) ? '' : nupreLimpio;
        }

        let direccion = limpiarDireccionRegistral(String(salida.direccion || ''));
        if (!direccion || /destinacion economica|determinacion del inmueble|tipo predio/i.test(direccion)) {
            const direccionDesdeTexto = extraerEntreEtiquetas(texto, 'direccion del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades'])
                || extraerEntreEtiquetas(texto, 'dirección del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades'])
                || extraerEntreEtiquetas(texto, 'direcciÃ³n del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades']);
            direccion = limpiarDireccionRegistral(direccionDesdeTexto);
        }
        if (direccion) salida.direccion = direccion;

        let cabida = String(salida.cabida_linderos || '');
        const cabidaPrincipal = extraerCabidaPrincipal(texto);
        if (cabidaPrincipal) cabida = cabidaPrincipal;
        cabida = limpiarValorRegistral(cabida)
            .replace(/^descripci[oÃ³]n\s*:?\s*/i, '')
            .replace(/^cabida\s+y\s+linderos\s*/i, '')
            .replace(/\bcomplementaci(?:o|ó|Ã³)n\b.*$/i, '')
            .trim();
        if (cabida) salida.cabida_linderos = cabida;

        if (!salida.area) {
            const area = extraerPrimerNumeroArea(cabida || texto);
            if (area) salida.area = String(area).replace(/\s+/g, '');
        }

        const tipoPredioClaro = texto.match(/\btipo\s+predio\s*:?\s*(urbano|rural)\b/i);
        if (tipoPredioClaro && tipoPredioClaro[1]) {
            salida.tipo_predio = tipoPredioClaro[1].toUpperCase();
        } else if (!salida.tipo_predio || /matricula abierta|integraci/i.test(String(salida.tipo_predio || ''))) {
            salida.tipo_predio = 'URBANO';
        }

        return salida;
    }

    function limpiarDireccionRegistral(valor) {
        return limpiarValorRegistral(String(valor || '')
            .replace(/^\s*urbano\s*/i, '')
            .replace(/^\s*\d+\)\s*/i, '')
            .replace(/\bestado\s+del\s+folio\b.*$/i, '')
            .replace(/\bactivo\b.*$/i, '')
            .replace(/\binactivo\b.*$/i, '')
            .replace(/\bcodigo\s+catastral\b.*$/i, '')
            .replace(/\bcod\s+catastral\b.*$/i, '')
            .replace(/\bnupre\b.*$/i, '')
            .replace(/\b(tipo|determinacion|determinaci[oó]n|destinacion|destinaci[oó]n)\s+del\s+inmueble\b.*$/i, '')
            .replace(/\b(tipo|determinacion|determinaci[oó]n|destinacion|destinaci[oó]n)\s+economica\b.*$/i, '')
            .replace(/\bmatricula\s+abierta\b.*$/i, '')
            .replace(/\bcabida\s+y\s+linderos\b.*$/i, '')
            .replace(/\s{2,}/g, ' ')
            .trim());
    }

    function normalizarCamposCatastroMostrados(campos, textoExtraidoRaw) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return salida;

        if (salida.codigo_catastral_actual) {
            salida.codigo_catastral_actual = extraerCodigoCatastralPrincipal(salida.codigo_catastral_actual);
        }
        if (salida.codigo_catastral_anterior) {
            salida.codigo_catastral_anterior = extraerCodigoCatastralPrincipal(salida.codigo_catastral_anterior);
        }
        if (salida.nupre) {
            const nupreLimpio = extraerCodigoCatastralPrincipal(salida.nupre);
            salida.nupre = /^estado$/i.test(nupreLimpio) ? '' : nupreLimpio;
        }

        let direccion = limpiarDireccionRegistral(String(salida.direccion || ''));
        if (!direccion || /destinacion economica|determinacion del inmueble|tipo predio|estado del folio|codigo catastral/i.test(direccion)) {
            const direccionDesdeTexto = extraerEntreEtiquetas(texto, 'direccion del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades', 'codigo catastral', 'cod catastral', 'nupre', 'estado del folio'])
                || extraerEntreEtiquetas(texto, 'dirección del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades', 'codigo catastral', 'cod catastral', 'nupre', 'estado del folio'])
                || extraerEntreEtiquetas(texto, 'direcciÃ³n del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades', 'codigo catastral', 'cod catastral', 'nupre', 'estado del folio'])
                || extraerEntreEtiquetas(texto, 'direcciÃƒÂ³n del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'determinacion del inmueble', 'determinación del inmueble', 'destinacion economica', 'destinación economica', 'anotacion', 'salvedades', 'codigo catastral', 'cod catastral', 'nupre', 'estado del folio']);
            direccion = limpiarDireccionRegistral(direccionDesdeTexto);
        }
        if (!direccion) {
            const direccionAlterna = texto.match(/(?:tipo\s+predio\s*:\s*(?:urbano|rural)\s*)?(?:\d+\)\s*)?(.+?)(?=\s+(?:determinacion|determinaci[oó]n|destinacion|destinaci[oó]n)\s+del\s+inmueble|\s+codigo\s+catastral|\s+cod\s+catastral|\s+nupre|\s+estado\s+del\s+folio|\s+descripcion\s*:|\s+cabida\s+y\s+linderos|$)/i);
            if (direccionAlterna && direccionAlterna[1]) {
                direccion = limpiarDireccionRegistral(direccionAlterna[1]);
            }
        }
        if (direccion) salida.direccion = direccion;

        let cabida = String(salida.cabida_linderos || '');
        const cabidaPrincipal = extraerCabidaPrincipal(texto);
        if (cabidaPrincipal) cabida = cabidaPrincipal;
        cabida = limpiarValorRegistral(cabida)
            .replace(/^descripci[oÃƒÂ³]n\s*:?\s*/i, '')
            .replace(/^descripci[oó]n\s*:?\s*/i, '')
            .replace(/^cabida\s+y\s+linderos\s*/i, '')
            .replace(/\bcomplementaci(?:o|ó|Ã³|ÃƒÂ³)n\b.*$/i, '')
            .trim();
        if (cabida) salida.cabida_linderos = cabida;

        if (!salida.area) {
            const area = extraerPrimerNumeroArea(cabida || texto);
            if (area) salida.area = String(area).replace(/\s+/g, '');
        }

        const tipoPredioClaro = texto.match(/\btipo\s+predio\s*:?\s*(urbano|rural)\b/i);
        if (tipoPredioClaro && tipoPredioClaro[1]) {
            salida.tipo_predio = tipoPredioClaro[1].toUpperCase();
        } else if (!salida.tipo_predio || /matricula abierta|integraci/i.test(String(salida.tipo_predio || ''))) {
            salida.tipo_predio = 'URBANO';
        }

        return salida;
    }

    function normalizarCamposPhTitularidad(campos, payload) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(payload && payload.texto_extraido ? payload.texto_extraido : '');
        const matriculaActual = String(salida.matricula_inmobiliaria || '').trim();
        const anotacionTitularidad = obtenerAnotacionTitularidadDetallada(payload);
        const anotacionesPh = obtenerAnotacionesPh(payload);
        const actosCuadroPh = obtenerActosCuadroPh(payload);

        if (/^(0|0\.0+|0,0+|%)$/.test(String(salida.coeficiente_ph || '').trim())) {
            salida.coeficiente_ph = '';
        }
        if (/^(0|0\.0+|0,0+|%)$/.test(String(salida.coeficiente || '').trim())) {
            salida.coeficiente = '';
        }

        if (/la validez de este documento/i.test(String(salida.reformas_ph || ''))) {
            salida.reformas_ph = '';
        }

        const modoActual = resumirModoAdquisicion(anotacionTitularidad?.especificacion || anotacionTitularidad?.texto || '');
        salida.tipo_adquisicion_actual = modoActual ? limpiarFragmentoTitularidad(modoActual) : '';

        const documentoResumido = resumirDocumentoSoporte(anotacionTitularidad?.texto || '', anotacionTitularidad?.documento || '');
        salida.documento_soporte_actual = documentoResumido
            ? `Anot. ${anotacionTitularidad?.orden || '-'} | ${limpiarFragmentoTitularidad(documentoResumido)}`
            : '';

        const mats = new Set();
        const textoMatriculas = [salida.matriculas_derivadas || '', texto].join(' ');
        const matches = textoMatriculas.match(/\b\d{3}-\d{5,8}\b/g) || [];
        matches.forEach(item => {
            const val = String(item || '').trim();
            if (!val || val === matriculaActual) return;
            mats.add(val);
        });
        salida.matriculas_derivadas = Array.from(mats).join('; ');

        if (salida.reglamento_ph === 'Si' && !salida.unidad_privada && salida.direccion) {
            salida.unidad_privada = salida.direccion;
        }

        if (actosCuadroPh.length) {
            salida.reformas_ph = actosCuadroPh.map(item => {
                const descripcion = describirActoPh(item);
                const partes = [];
                if (item.orden) partes.push(`Anot. ${item.orden}`);
                if (descripcion) partes.push(descripcion);
                if (item.documento) partes.push(`Doc: ${item.documento}`);
                return partes.join(' | ');
            }).filter(Boolean).join('\n');
        } else if (salida.reglamento_ph === 'Si' && !salida.reformas_ph) {
            salida.reformas_ph = '';
        }

        if (anotacionTitularidad?.personas) {
            salida.ultimo_titular_inscrito = anotacionTitularidad.personas;
        } else if (/^(y a los linderos y|linderos|del inmueble)$/i.test(String(salida.ultimo_titular_inscrito || '').trim())) {
            salida.ultimo_titular_inscrito = '';
        }

        salida.fecha_ultimo_acto = String(anotacionTitularidad?.fecha || '').trim() || '';
        salida.valor_ultimo_acto = extraerValorActoTexto(anotacionTitularidad?.texto || '', anotacionTitularidad?.valor || '');

        return salida;
    }

    function normalizarOrdenAnotacionCanonica(valor) {
        const limpio = String(valor || '').trim();
        const match = limpio.match(/(\d{1,4})/);
        if (!match || !match[1]) return '';
        return String(Number(match[1]));
    }

    function limpiarRuidoAnotacionCanonico(texto) {
        return normalizarTextoRegistral(String(texto || '')
            .replace(/OFICINA DE REGISTRO DE INSTRUMENTOS PUBLICOS DE CARTAGENA\s+CERTIFICADO DE TRADICION\s+MATRICULA INMOBILIARIA/gi, ' ')
            .replace(/LA VALIDEZ DE ESTE DOCUMENTO PODR[AÁ] VERIFICARSE EN LA P[AÁ]GINA CERTIFICADOS\.SUPERNOTARIADO\.GOV\.CO/gi, ' ')
            .replace(/CERTIFICADO GENERADO CON EL PIN NO:\s*[0-9\-]+/gi, ' ')
            .replace(/NRO MATR[IÍ]CULA:\s*[0-9\-]+/gi, ' ')
            .replace(/PAGINA\s+\d+\s+TURNO:\s*[0-9\-]+/gi, ' ')
            .replace(/IMPRESO EL\s+[^"]+?(?="ESTE CERTIFICADO|NO TIENE VALIDEZ|CIRCULO REGISTRAL)/gi, ' ')
            .replace(/"ESTE CERTIFICADO REFLEJA LA SITUACION JURIDICA DEL INMUEBLE HASTA LA FECHA Y HORA DE SU EXPEDICION"/gi, ' ')
            .replace(/NO TIENE VALIDEZ SIN LA FIRMA DEL REGISTRADOR EN LA ULTIMA PAGINA/gi, ' ')
            .replace(/SUPERINTENDENCIA DE NOTARIADO Y REGISTRO(?:\s+LA GUARDA DE LA FE PUBLICA)?/gi, ' ')
            .replace(/OFICINA DE REGISTRO DE INSTRUMENTOS PUBLICOS DE CARTAGENA ORIP/gi, ' ')
            .replace(/FIN DE ESTE DOCUMENTO/gi, ' ')
            .replace(/USUARIO:\s*[A-Z0-9]+/gi, ' ')
            .replace(/\s{2,}/g, ' '));
    }

    function limpiarPersonaActoCanonica(valor) {
        return limpiarValorRegistral(String(valor || '')
            .replace(/\bNIT[#:\s-]*[0-9A-Z.-]+/gi, '')
            .replace(/\bANOTACION\s*:.*$/i, '')
            .replace(/\bOFICINA DE REGISTRO.*$/i, '')
            .replace(/\bSUPERINTENDENCIA DE NOTARIADO.*$/i, '')
            .replace(/\bCERTIFICADO DE TRADICION.*$/i, '')
            .replace(/\bPAGINA\s+\d+.*$/i, '')
            .replace(/\bTURNO\s*:\s*[0-9\-]+.*$/i, '')
            .replace(/\bIMPRESO EL\b.*$/i, '')
            .replace(/\bLA VALIDEZ DE ESTE DOCUMENTO\b.*$/i, '')
            .replace(/\s+[Xx]\s*$/g, '')
            .trim());
    }

    function extraerPersonaPorEtiquetaCanonica(texto, etiqueta) {
        const regex = new RegExp(`\\b${etiqueta}\\s*:\\s*(.+?)(?=\\s+(?:A|DE)\\s*:|\\s+ANOTACI(?:O|Ó|Ã“?)N\\s*:|\\s+OFICINA DE REGISTRO|\\s+SUPERINTENDENCIA DE NOTARIADO|\\s+CERTIFICADO DE TRADICION|\\s+PAGINA\\s+\\d+|$)`, 'i');
        const match = String(texto || '').match(regex);
        return match && match[1] ? limpiarPersonaActoCanonica(match[1]) : '';
    }

    function parsearAnotacionEstructurada(item) {
        const texto = limpiarRuidoAnotacionCanonico(normalizarTextoOcrAnotaciones(item?.texto || ''));
        if (!texto) return null;

        const orden = normalizarOrdenAnotacionCanonica(item?.orden || ((texto.match(/anotaci(?:o|ó|Ã³)n\s*:?\s*(?:nro|no)?\.?\s*0*([0-9]+)/i) || [])[1] || ''));
        const fecha = limpiarValorRegistral(String(item?.fecha || '')) || limpiarValorRegistral(((texto.match(/fecha\s*:\s*([0-9\-\/]+)/i) || [])[1] || ''));
        const documento = limpiarValorRegistral(((texto.match(/doc\s*\.?\s*:\s*(.+?)(?=\s+valor\s+acto|\s+especificaci(?:o|ó|Ã³)n|\s+personas\s+que\s+intervienen|\s+se\s+cancela\s+anotaci(?:o|ó|Ã³)n|$)/i) || texto.match(/\b(OFICIO|RESOLUCION|AUTO|SENTENCIA|ESCRITURA|ACTA|CONTRATO|CARTA|CESION|DOCUMENTO)\s+[A-Z0-9][^]+?(?=\s+VALOR\s+ACTO|\s+ESPECIFICACION|\s+PERSONAS\s+QUE\s+INTERVIENEN|$)/i) || [])[1] || item?.documento || ''))
            .replace(/\s+valor\s+acto.*$/i, '')
            .trim();
        const especificacion = limpiarValorRegistral(((texto.match(/especificaci(?:o|ó|Ã³)n\s*:\s*(.+?)(?=\s+personas\s+que\s+intervienen|\s+de\s*:|\s+a\s*:|\s+anotaci(?:o|ó|Ã³)n\s*:|$)/i) || [])[1] || ''));
        const valor = String(item?.valor || '').trim() !== ''
            ? String(item.valor).trim()
            : extraerValorActoTexto(texto, item?.valor || '');
        const personaDe = extraerPersonaPorEtiquetaCanonica(texto, 'DE');
        const personaA = extraerPersonaPorEtiquetaCanonica(texto, 'A');
        const personas = [personaDe ? `DE: ${personaDe}` : '', personaA ? `A: ${personaA}` : ''].filter(Boolean).join(' | ');

        return {
            orden,
            fecha,
            documento,
            especificacion,
            personas,
            personaDe,
            personaA,
            valor,
            texto,
            categoria: String(item?.categoria || ''),
            estado_juridico: String(item?.estado_juridico || ''),
            _source: String(item?._source || ''),
        };
    }

    function extraerAnotacionesDesdeTextoCompleto(textoExtraidoRaw) {
        const texto = normalizarTextoOcrAnotaciones(textoExtraidoRaw || '');
        if (!String(texto).trim()) return [];
        const bloques = String(texto)
            .split(/(?=ANOTACION:\s*Nro\s*0*\d+)/i)
            .map(item => item.trim())
            .filter(item => /^ANOTACION:\s*Nro\s*0*\d+/i.test(item));
        return bloques
            .map(item => parsearAnotacionEstructurada({ texto: item, _source: 'texto' }))
            .filter(Boolean);
    }

    function extraerAnotacionesDesdeRelaciones(payload) {
        const relaciones = Array.isArray(payload?.anotaciones_relacionadas) ? payload.anotaciones_relacionadas : [];
        const salida = [];
        relaciones.forEach((item) => {
            [item?.afectacion_origen, item?.anotacion_cancelacion].forEach((detalle) => {
                if (!detalle) return;
                const estructurada = parsearAnotacionEstructurada(Object.assign({}, detalle, { _source: 'relacion' }));
                if (estructurada) salida.push(estructurada);
            });
        });
        return salida;
    }

    function obtenerAnotacionesRegistralesCompletas(payload) {
        const mapaRelacionadas = construirMapaCategoriasRelacionadas(payload);
        const desdePayload = (Array.isArray(payload?.anotaciones) ? payload.anotaciones : [])
            .map((item) => parsearAnotacionEstructurada(Object.assign({}, item, { _source: 'payload' })))
            .filter(Boolean);
        const desdeTexto = extraerAnotacionesDesdeTextoCompleto(payload?.texto_extraido || '');
        const desdeRelaciones = extraerAnotacionesDesdeRelaciones(payload);
        const mapa = new Map();

        [...desdePayload, ...desdeTexto, ...desdeRelaciones].forEach((item) => {
            const ordenCanonico = normalizarOrdenAnotacionCanonica(item?.orden || '');
            const clave = ordenCanonico ? `orden|${ordenCanonico}` : `texto|${item.documento || ''}|${item.especificacion || ''}`;
            const actual = mapa.get(clave);
            const fusion = combinarDetallesAnotacion(actual, Object.assign({}, item, { orden: ordenCanonico || item.orden || '' }));
            mapa.set(clave, fusion);
        });

        return Array.from(mapa.values())
            .map((item) => Object.assign({}, item, {
                orden: normalizarOrdenAnotacionCanonica(item?.orden || ''),
                categoria_final: inferirCategoriaRegistral(item, mapaRelacionadas),
            }))
            .sort((a, b) => Number(a.orden || 0) - Number(b.orden || 0));
    }

    function renderControlAnotaciones(items, payload = {}) {
        if (!auditStatus || !auditTotal || !auditClasificadas || !auditLista) return;
        const ordenes = items
            .map(item => Number(normalizarOrdenAnotacionCanonica(item?.orden || 0)))
            .filter(num => Number.isFinite(num) && num > 0)
            .sort((a, b) => a - b);
        const unicos = Array.from(new Set(ordenes));
        const totalDeclarado = extraerTotalAnotacionesDeclarado(payload?.texto_extraido || '');
        const maximo = totalDeclarado > 0 ? totalDeclarado : (unicos.length ? unicos[unicos.length - 1] : 0);
        const faltantes = [];
        for (let i = 1; i <= maximo; i++) {
            if (!unicos.includes(i)) faltantes.push(i);
        }
        const clasificados = Array.from(new Set(
            items
                .filter(item => String(item?.categoria_final || '').trim() !== '')
                .map(item => Number(normalizarOrdenAnotacionCanonica(item?.orden || 0)))
                .filter(num => Number.isFinite(num) && num > 0)
        )).length;
        const coberturaTotal = totalDeclarado > 0 ? unicos.length === totalDeclarado : unicos.length > 0;
        const completo = coberturaTotal && faltantes.length === 0 && clasificados === unicos.length;

        auditStatus.textContent = completo ? 'Cobertura completa de anotaciones' : 'Cobertura pendiente de validar';
        auditStatus.className = `icj-audit-status ${completo ? 'is-complete' : 'is-pending'}`;
        auditTotal.textContent = totalDeclarado > 0
            ? `Total detectadas: ${unicos.length} de ${totalDeclarado} declaradas`
            : `Total detectadas: ${unicos.length}`;
        auditClasificadas.textContent = `Clasificadas en cuadros: ${clasificados}`;
        auditLista.innerHTML = `
            <strong>Anotaciones detectadas:</strong> ${unicos.length ? unicos.join(', ') : 'ninguna'}<br>
            ${totalDeclarado > 0 ? `<strong>Total declarado en CTYL:</strong> ${totalDeclarado}<br>` : ''}
            <strong>Anotaciones faltantes por secuencia:</strong> ${faltantes.length ? faltantes.join(', ') : 'ninguna'}
        `;
    }

    function mejorarCamposRegistrales(campos, textoExtraidoRaw) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return salida;

        const circulo = extraerEntreEtiquetas(texto, 'circulo registral', ['depto', 'departamento', 'municipio', 'vereda', 'fecha apertura']);
        const departamento = extraerEntreEtiquetas(texto, 'depto', ['municipio', 'vereda', 'fecha apertura']) || extraerEntreEtiquetas(texto, 'departamento', ['municipio', 'vereda', 'fecha apertura']);
        const municipio = extraerEntreEtiquetas(texto, 'municipio', ['vereda', 'fecha apertura', 'radicacion']);
        const vereda = extraerEntreEtiquetas(texto, 'vereda', ['fecha apertura', 'radicacion', 'anotacion']);
        const fechaApertura = ((texto.match(/fecha\s+apertura\s*:\s*([0-9\-\/]+)/i) || [])[1] || '').trim();
        const turno = ((texto.match(/pagina\s+\d+\s+turno\s*:\s*([0-9\-]+)/i) || texto.match(/\bturno\s*:\s*([0-9\-]+)/i) || [])[1] || '').trim();
        const estadoFolio = ((texto.match(/estado\s+del\s+folio\s*:\s*([A-ZÁÉÍÓÚÑ ]{3,40})/i) || [])[1] || '').trim();
        const pinMatch = texto.match(/certificado\s+generado\s+con\s+el\s+pin\s*(?:no|nro|numero)?\.?\s*:?\s*([A-Za-z0-9-]{4,40})/i)
            || texto.match(/\bpin\s*(?:no|nro|numero)?\.?\s*:?\s*([A-Za-z0-9-]{4,40})/i);
        const fechaExpMatch = texto.match(/impreso\s+el\s+(.{12,120}?)(?=\s+"?este certificado|\s+no tiene validez|\s+circulo registral)/i)
            || texto.match(/fecha\s+de\s+expedici[oó]n\s*:?\s*(.{8,80}?)(?=\s+(?:turno|pin|estado del folio|codigo catastral))/i);

        if (circulo) salida.circulo_registral = circulo;
        if (departamento) salida.departamento = departamento.replace(/\b(municipio|vereda)\b.*$/i, '').trim();
        if (municipio) salida.municipio = municipio.replace(/\bvereda\b.*$/i, '').trim();
        if (vereda) salida.vereda = vereda.replace(/\b(fecha apertura|radicacion|anotacion)\b.*$/i, '').trim();
        if (fechaApertura) salida.fecha_apertura = fechaApertura;
        if (turno) salida.turno = turno;
        if (estadoFolio) salida.estado_folio = limpiarValorRegistral(estadoFolio);
        if (fechaExpMatch && fechaExpMatch[1]) salida.fecha_expedicion = limpiarValorRegistral(fechaExpMatch[1]);
        if (pinMatch && pinMatch[1]) salida.pin = limpiarValorRegistral(pinMatch[1]);

        const circuloMatch = String(salida.circulo_registral || '').match(/^([0-9]{2,4}\s*-\s*[A-ZÁÉÍÓÚÑ ]{3,80})\b/u);
        if (circuloMatch && circuloMatch[1]) salida.circulo_registral = limpiarValorRegistral(circuloMatch[1]);
        if (!salida.orip || salida.orip === campos?.circulo_registral || salida.orip === salida.circulo_registral) {
            const oripMatch = String(salida.circulo_registral || '').match(/^[0-9]{2,4}\s*-\s*(.+)$/u);
            if (oripMatch && oripMatch[1]) salida.orip = limpiarValorRegistral(oripMatch[1]);
        }

        return salida;
    }

    function mejorarCamposCatastroFisico(campos, textoExtraidoRaw) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return salida;

        const codigoActual = extraerEntreEtiquetas(texto, 'codigo catastral', ['cod catastral ant', 'codigo catastral ant', 'codigo catastral anterior', 'nupre', 'estado del folio', 'descripcion']);
        const codigoAnterior = extraerEntreEtiquetas(texto, 'cod catastral ant', ['nupre', 'estado del folio', 'descripcion'])
            || extraerEntreEtiquetas(texto, 'codigo catastral anterior', ['nupre', 'estado del folio', 'descripcion']);
        const nupre = extraerEntreEtiquetas(texto, 'nupre', ['estado del folio', 'descripcion', 'direccion del inmueble', 'dirección del inmueble']);

        const tipoPredioMatch = texto.match(/tipo\s+predio\s*:?\s*([A-ZÁÉÍÓÚÑ]+)/i);
        const tipoPredio = tipoPredioMatch && tipoPredioMatch[1] ? limpiarValorRegistral(tipoPredioMatch[1]) : '';

        let direccion = extraerEntreEtiquetas(texto, 'direccion del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'anotacion', 'salvedades'])
            || extraerEntreEtiquetas(texto, 'dirección del inmueble', ['matricula abierta', 'descripcion', 'cabida y linderos', 'complementacion', 'anotacion', 'salvedades']);
        direccion = direccion
            .replace(/tipo\s+predio\s*:?\s*[A-ZÁÉÍÓÚÑ]+/i, '')
            .replace(/^\d+\)\s*/, '')
            .replace(/\bmatricula\s+abierta\b.*$/i, '')
            .trim();

        let cabida = salida.cabida_linderos || '';
        const cabidaDesdeDescripcion = extraerEntreEtiquetas(texto, 'descripcion', ['direccion del inmueble', 'dirección del inmueble', 'anotacion', 'salvedades']);
        if (!cabida || cabida.length < 40 || /^(pcion|cripcion|delinmueble)/i.test(cabida)) {
            cabida = cabidaDesdeDescripcion || cabida;
        }
        cabida = limpiarValorRegistral(cabida)
            .replace(/^descripci[oó]n\s*:?\s*/i, '')
            .replace(/^cabida\s+y\s+linderos\s*/i, 'Cabida y linderos: ');

        const area = salida.area || extraerPrimerNumeroArea(cabida) || extraerPrimerNumeroArea(texto);
        const areaPrivadaMatch = texto.match(/area\s+privada[^0-9]{0,20}([0-9]+(?:[.,][0-9]+)?)/i);
        const areaConstruidaMatch = texto.match(/area\s+construida[^0-9]{0,20}([0-9]+(?:[.,][0-9]+)?)/i);
        const coeficienteMatch = texto.match(/coeficiente[^0-9]{0,20}([0-9]+(?:[.,][0-9]+)?\s*%?)/i);
        const coeficiente = coeficienteMatch && coeficienteMatch[1] ? limpiarValorRegistral(coeficienteMatch[1]) : '';

        if (codigoActual) salida.codigo_catastral_actual = limpiarCodigoCatastral(codigoActual).split(/\s+/)[0] || '';
        if (codigoAnterior) salida.codigo_catastral_anterior = limpiarCodigoCatastral(codigoAnterior).split(/\s+/)[0] || '';
        if (nupre && !/^estado\b/i.test(nupre)) salida.nupre = limpiarCodigoCatastral(nupre).split(/\s+/)[0] || '';
        else if (!salida.nupre || /^estado\b/i.test(String(salida.nupre || ''))) salida.nupre = '';
        if (direccion && !/^delinmueble$/i.test(direccion)) salida.direccion = direccion;
        if (tipoPredio && !/matricula abierta/i.test(tipoPredio)) salida.tipo_predio = tipoPredio;
        if (cabida) salida.cabida_linderos = cabida;
        if (area) salida.area = String(area).replace(/\s+/g, '');
        if (areaPrivadaMatch && areaPrivadaMatch[1]) salida.area_privada = limpiarValorRegistral(areaPrivadaMatch[1]);
        if (areaConstruidaMatch && areaConstruidaMatch[1]) salida.area_construida = limpiarValorRegistral(areaConstruidaMatch[1]);
        if (coeficiente && coeficiente !== '%') salida.coeficiente = coeficiente;
        else if (String(salida.coeficiente || '').trim() === '%') salida.coeficiente = '';

        if (!salida.nupre) {
            salida.observacion_catastral = 'No se identifica NUPRE claro en el certificado. Validar contra catastro o fuente oficial.';
        }

        return salida;
    }

    function construirRedaccionEntregable(payload) {
        const campos = payload && payload.campos ? payload.campos : {};
        const partes = [];
        if (campos.matricula_inmobiliaria) partes.push(`Matricula inmobiliaria ${campos.matricula_inmobiliaria}.`);
        if (campos.estado_folio) partes.push(`Estado del folio: ${campos.estado_folio}.`);
        if (campos.codigo_catastral_actual) partes.push(`Cedula catastral: ${campos.codigo_catastral_actual}.`);
        if (campos.ultimo_titular_inscrito) partes.push(`Titular identificado: ${campos.ultimo_titular_inscrito}.`);
        if (campos.reglamento_ph || campos.matricula_matriz) partes.push('El inmueble presenta elementos asociados a propiedad horizontal que deben validarse con su reglamento y antecedentes.');
        if (Array.isArray(payload?.clasificacion?.gravamenes) && payload.clasificacion.gravamenes.length) partes.push('Se identifican gravamenes que requieren confirmacion de estado y cancelacion.');
        if (Array.isArray(payload?.clasificacion?.medidas_cautelares) && payload.clasificacion.medidas_cautelares.length) partes.push('Se observan medidas cautelares o judiciales que exigen revision especializada.');
        if (Array.isArray(payload?.clasificacion?.limitaciones_dominio) && payload.clasificacion.limitaciones_dominio.length) partes.push('Se registran limitaciones al dominio que deben quedar descritas en el informe.');
        if (payload?.semaforo?.resultado_preliminar) partes.push(payload.semaforo.resultado_preliminar);
        return partes.join(' ');
    }

    function renderAlertas(alertas) {
        if (!alertasWrap) return;
        if (!alertas || !alertas.length) {
            alertasWrap.innerHTML = '<div class="icj-alert icj-muted">No se detectaron alertas automaticas aparentes.</div>';
            return;
        }
        alertasWrap.innerHTML = alertas.map(item => `
            <div class="icj-alert">
                <strong>${item.titulo || 'Alerta'}</strong>
                <div class="small text-uppercase fw-bold mb-1">${item.nivel || ''}</div>
                <div>${item.observacion || ''}</div>
            </div>
        `).join('');
    }

    function renderObservaciones(items) {
        if (!observacionesWrap) return;
        if (!items || !items.length) {
            observacionesWrap.innerHTML = '<div class="icj-alert icj-muted">No se generaron observaciones.</div>';
            return;
        }
        observacionesWrap.innerHTML = items.map(item => `<div class="icj-alert">${item}</div>`).join('');
    }

    function renderAnotaciones(items) {
        if (!anotacionesWrap) return;
        if (!items || !items.length) {
            anotacionesWrap.innerHTML = '<div class="icj-anotacion icj-muted">Aun no se han detectado anotaciones.</div>';
            return;
        }
        anotacionesWrap.innerHTML = items.map(item => `
            <div class="icj-anotacion">
                <div class="icj-anotacion-meta">Anotacion ${item.orden || '-'}${item.fecha ? ' | Fecha: ' + item.fecha : ''}${item.documento ? ' | Documento: ' + item.documento : ''}${item.valor ? ' | Valor: ' + item.valor : ''}${item.categoria ? ' | Categoria: ' + item.categoria : ''}${item.estado_juridico ? ' | Estado: ' + item.estado_juridico : ''}${item.afecta_inmueble ? ' | Afecta inmueble: ' + item.afecta_inmueble : ''}</div>
                <div>${item.texto || ''}</div>
                ${item.impacto_resumen ? `<div class="small text-secondary mt-2">${item.impacto_resumen}</div>` : ''}
            </div>
        `).join('');
    }

    function renderAnotacionesPares(items) {
        if (!anotacionesParesWrap) return;
        if (!items || !items.length) {
            anotacionesParesWrap.innerHTML = '<div class="icj-anotacion icj-muted">Aun no se han relacionado anotaciones en pares.</div>';
            return;
        }
        anotacionesParesWrap.innerHTML = items.map(item => {
            const origen = item.afectacion_origen || null;
            const cancelacion = item.anotacion_cancelacion || null;
            const estado = String(item.estado_relacion || '').trim() || 'informativa';
            return `
                <div class="icj-pair">
                    <div class="icj-pair-top">
                        <strong>${item.categoria || 'Relacion registral'}</strong>
                        <span class="icj-pair-state ${estado}">${estado}</span>
                    </div>
                    <div class="small text-secondary">${item.lectura_pareada || ''}</div>
                    <div class="icj-pair-grid">
                        <div class="icj-pair-box">
                            <h5>Afectacion origen</h5>
                            ${origen ? `
                                <div class="icj-anotacion-meta">Anotacion ${origen.orden || '-'}${origen.fecha ? ' | Fecha: ' + origen.fecha : ''}</div>
                                <div>${origen.texto || ''}</div>
                                ${origen.impacto_resumen ? `<div class="small text-secondary mt-2">${origen.impacto_resumen}</div>` : ''}
                            ` : '<div class="icj-muted">No identificada automaticamente.</div>'}
                        </div>
                        <div class="icj-pair-box">
                            <h5>Anotacion que cancela / levanta</h5>
                            ${cancelacion ? `
                                <div class="icj-anotacion-meta">Anotacion ${cancelacion.orden || '-'}${cancelacion.fecha ? ' | Fecha: ' + cancelacion.fecha : ''}</div>
                                <div>${cancelacion.texto || ''}</div>
                                ${cancelacion.impacto_resumen ? `<div class="small text-secondary mt-2">${cancelacion.impacto_resumen}</div>` : ''}
                            ` : '<div class="icj-muted">No se identifica cancelacion o levantamiento relacionado.</div>'}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function actualizarChecklistDistribucion(anotacionesClasificadas, payload = {}) {
        const grupos = {
            tradicion: anotacionesClasificadas.filter(item => item.categoria_final === 'tradicion'),
            gravamenes: anotacionesClasificadas.filter(item => item.categoria_final === 'gravamen'),
            limitaciones_dominio: anotacionesClasificadas.filter(item => item.categoria_final === 'limitacion_dominio'),
            medidas_cautelares: anotacionesClasificadas.filter(item => item.categoria_final === 'medida_cautelar'),
            propiedad_horizontal: anotacionesClasificadas.filter(item => item.categoria_final === 'propiedad_horizontal'),
            otras: anotacionesClasificadas.filter(item => item.categoria_final === 'otras'),
        };

        const resumenLineas = [];
        const ordenesClasificadasUnicas = new Set();
        Object.entries(grupos).forEach(([id, items]) => {
            const ordenes = Array.from(new Set(items
                .map(item => normalizarOrdenAnotacionCanonica(item?.orden || ''))
                .filter(Boolean)))
                .sort((a, b) => Number(a) - Number(b));
            ordenes.forEach(orden => ordenesClasificadasUnicas.add(orden));
            const chk = document.getElementById('icj-check-' + id);
            if (chk) chk.checked = ordenes.length > 0;
            const count = document.getElementById('icj-check-count-' + id);
            if (count) {
                count.textContent = ordenes.length ? `Anotaciones: ${ordenes.join(', ')}` : 'Anotaciones: ninguna';
                count.className = `icj-checkcount ${ordenes.length ? 'is-complete' : 'is-empty'}`;
            }
            const meta = document.getElementById('icj-check-meta-' + id);
            if (meta) meta.textContent = `Total en factor: ${ordenes.length}`;
            resumenLineas.push(`${id.replace(/_/g, ' ')}: ${ordenes.length ? ordenes.join(', ') : 'ninguna'}`);
        });

        const totalClasificado = ordenesClasificadasUnicas.size;
        const totalDetectado = Number(payload?.estadisticas?.anotaciones_detectadas || 0);
        const totalDeclarado = extraerTotalAnotacionesDeclarado(payload?.texto_extraido || '');
        const totalEsperado = totalDeclarado > 0 ? totalDeclarado : (totalDetectado > 0 ? totalDetectado : totalClasificado);

        if (checkAuditTotal) checkAuditTotal.textContent = `Total esperado: ${totalEsperado || 0}`;
        if (checkAuditClasificado) checkAuditClasificado.textContent = `Total clasificado: ${totalClasificado}`;
        if (checkAuditLista) checkAuditLista.innerHTML = resumenLineas.map(item => `<div>${item}</div>`).join('');

        if (checkAuditStatus) {
            if (!totalEsperado) {
                checkAuditStatus.textContent = 'Pendiente de validar';
                checkAuditStatus.className = 'icj-audit-status is-pending';
            } else if (totalClasificado === totalEsperado) {
                checkAuditStatus.textContent = 'Cobertura completa';
                checkAuditStatus.className = 'icj-audit-status is-complete';
            } else if (totalClasificado > 0) {
                checkAuditStatus.textContent = 'Cobertura parcial';
                checkAuditStatus.className = 'icj-audit-status is-warning';
            } else {
                checkAuditStatus.textContent = 'Sin clasificar';
                checkAuditStatus.className = 'icj-audit-status is-pending';
            }
        }
    }

    function construirReporteProfesional(payload, campos = {}, anotacionesClasificadas = []) {
        const totalDeclarado = extraerTotalAnotacionesDeclarado(payload?.texto_extraido || '');
        const grupos = {
            'Propiedad horizontal / PH': anotacionesClasificadas.filter(item => item.categoria_final === 'propiedad_horizontal'),
            'Cadena de tradicion': anotacionesClasificadas.filter(item => item.categoria_final === 'tradicion'),
            'Gravamenes': anotacionesClasificadas.filter(item => item.categoria_final === 'gravamen'),
            'Limitaciones al dominio': anotacionesClasificadas.filter(item => item.categoria_final === 'limitacion_dominio'),
            'Medidas cautelares / judiciales': anotacionesClasificadas.filter(item => item.categoria_final === 'medida_cautelar'),
            'Otras anotaciones relevantes': anotacionesClasificadas.filter(item => item.categoria_final === 'otras'),
        };

        const dist = Object.entries(grupos).map(([titulo, items]) => {
            const ordenes = Array.from(new Set(items.map(item => String(item?.orden || '').trim()).filter(Boolean))).sort((a, b) => Number(a) - Number(b));
            return `${titulo}: ${ordenes.length ? `anotaciones ${ordenes.join(', ')}` : 'sin anotaciones clasificadas'}.`;
        }).join('\n');

        const partes = [
            'IMPRESION DEL ENTREGABLE PROFESIONAL',
            '',
            `Matricula inmobiliaria: ${campos.matricula_inmobiliaria || 'Sin identificar'}.`,
            `Circulo registral / ORIP: ${[campos.circulo_registral || '', campos.orip || ''].filter(Boolean).join(' / ') || 'Sin identificar'}.`,
            `Titular actual identificado: ${campos.ultimo_titular_inscrito || 'Pendiente de definir por el analista'}.`,
            '',
            `El certificado analizado reporta ${totalDeclarado || 0} anotaciones en total. La distribucion tecnica preliminar por factores es la siguiente:`,
            dist,
            '',
            `Constitucion o regimen PH: ${campos.reporte_constitucion_ph || 'No aplica o pendiente de ajuste por el analista.'}`,
            `Titular actual y modo de adquisicion: ${campos.reporte_titular_actual || 'Pendiente de ajuste por el analista.'}`,
            `Afectaciones y medidas: ${campos.reporte_afectaciones || 'No se registran afectaciones concluyentes en esta lectura preliminar.'}`,
            `Gravamenes: ${campos.reporte_gravamenes || 'No se registran gravamenes concluyentes en esta lectura preliminar.'}`,
            '',
            `Conclusion pericial preliminar: ${clasificacionManual && clasificacionManual.value ? clasificacionManual.value : 'Pendiente de definicion por el analista'}.`,
            `Criterio del analista: ${revisionAnalista && revisionAnalista.value ? revisionAnalista.value : 'Pendiente de complementacion.'}`,
            '',
            'Nota de alcance: esta lectura tiene fines periciales y de soporte tecnico registral. No constituye estudio juridico de titulos ni pronunciamiento de autoridad competente.',
        ];
        return partes.join('\n');
    }

    function construirHtmlImpresionProfesional() {
        const filasHtml = filasImpresionProfesional.map(([item, variable, descripcion, campo]) => `
            <tr${campo === 'reporte_matricula' || campo === 'reporte_cedula_catastral' || campo === 'reporte_coeficiente_propiedad' ? ' class="icj-report-row-compact"' : ''}>
                <td class="icj-report-item">${escaparHtml(item)}</td>
                <td class="icj-report-var">${escaparHtml(variable)}</td>
                <td class="icj-report-desc">${escaparHtml(descripcion)}</td>
                <td class="icj-report-val">${formatearTextoHtml(obtenerValorReporte(campo) || 'Pendiente por diligenciar por el analista.')}</td>
            </tr>
        `).join('');

        return `
            <div class="icj-prof-preview-sheet">
                <div class="icj-prof-preview-kicker">Capitulo 4</div>
                <h2 class="icj-prof-preview-title">4.0 Identificacion de las caracteristicas juridicas</h2>
                <p class="icj-prof-preview-copy">La presente matriz resume la condicion juridico-registral observable del inmueble con base en el certificado de tradicion y libertad analizado. Su contenido tiene alcance pericial y registral, y no constituye estudio de titulos.</p>
                <table class="icj-report-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Variable</th>
                            <th>Descripcion de la variable</th>
                            <th>Valores</th>
                        </tr>
                    </thead>
                    <tbody>${filasHtml}</tbody>
                </table>
                <div class="icj-prof-preview-note"><strong>Nota:</strong> La anterior no constituye el estudio de titulos.</div>
            </div>
        `;
    }

    function actualizarVistaImpresionProfesional() {
        if (!profPreview) return;
        profPreview.innerHTML = construirHtmlImpresionProfesional();
    }

    function imprimirReporteProfesional() {
        const contenido = construirHtmlImpresionProfesional();
        const ventana = window.open('', '_blank', 'width=1180,height=900');
        if (!ventana) {
            alert('No fue posible abrir la vista de impresion. Revisa si el navegador bloqueo la ventana emergente.');
            return;
        }
        ventana.document.open();
        ventana.document.write(`<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Capitulo 4 - Identificacion de las caracteristicas juridicas</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;background:#ffffff;color:#1c2f4a;margin:28px}
        .icj-prof-preview-sheet{max-width:1040px;margin:0 auto}
        .icj-prof-preview-kicker{font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#4f6f99;margin-bottom:6px}
        .icj-prof-preview-title{margin:0 0 10px;font-size:26px;font-weight:700;color:#163b72}
        .icj-prof-preview-copy{margin:0 0 18px;color:#526784;font-size:14px;line-height:1.6}
        .icj-report-table{width:100%;border-collapse:collapse}
        .icj-report-table th,.icj-report-table td{border:1px solid #8ea8cc;padding:10px 12px;vertical-align:top}
        .icj-report-table thead th{background:#2b5da8;color:#fff;font-size:13px}
        .icj-report-item{width:56px;text-align:center;font-weight:700}
        .icj-report-var{width:210px;font-weight:700}
        .icj-report-desc{width:38%;font-size:13px;line-height:1.55}
        .icj-report-val{font-size:13px;line-height:1.65;white-space:pre-line}
        .icj-prof-preview-note{margin-top:14px;font-size:13px;color:#3f5676}
        @media print{body{margin:18px}}
    </style>
</head>
<body>${contenido}</body>
</html>`);
        ventana.document.close();
        ventana.focus();
        window.setTimeout(() => {
            ventana.print();
        }, 250);
    }

    function extraerMatriculaDesdeTexto(textoExtraidoRaw) {
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return '';
        const match = texto.match(/nro\s+matr[ií]cula\s*:\s*([0-9]{3}-[0-9]{4,8})/i)
            || texto.match(/matr[ií]cula\s+inmobiliaria\s+.*?([0-9]{3}-[0-9]{4,8})/i)
            || texto.match(/\b([0-9]{3}-[0-9]{4,8})\b/);
        return match && match[1] ? limpiarValorRegistral(match[1]) : '';
    }

    function resumirEscrituraPropiedadParaInforme(payload, campos = {}) {
        const detalle = obtenerAnotacionTitularidadDetallada(payload);
        if (detalle) {
            const partes = [];
            if (detalle.orden) partes.push(`Anotacion ${detalle.orden}`);
            if (detalle.documento) partes.push(detalle.documento);
            if (detalle.fecha) partes.push(`Fecha: ${detalle.fecha}`);
            const acto = resumirModoAdquisicion(detalle.especificacion || detalle.texto || '') || limpiarFragmentoTitularidad(detalle.especificacion || '');
            if (acto) partes.push(`Acto: ${acto}`);
            return partes.join(' | ');
        }
        const apertura = campos.fecha_apertura ? `Apertura: ${campos.fecha_apertura}` : '';
        return [campos.matricula_inmobiliaria ? `Matricula ${campos.matricula_inmobiliaria}` : '', apertura].filter(Boolean).join(' | ');
    }

    function resumirConstitucionPhParaInforme(payload, campos = {}) {
        if (String(campos.reglamento_ph || '').toLowerCase() !== 'si') {
            return 'No se identifican elementos concluyentes de propiedad horizontal en la lectura automatica.';
        }
        const actosPh = obtenerAnotacionesPh(payload);
        const constitutiva = actosPh.find((item) => /reglamento propiedad horizontal|constitucion de propiedad horizontal|limitacion al dominio:\s*360/i.test(`${item?.especificacion || ''} ${item?.texto || ''}`));
        const resumen = [];
        resumen.push('Si, el inmueble presenta regimen de propiedad horizontal.');
        if (constitutiva?.documento) resumen.push(`Soporte: ${constitutiva.documento}.`);
        if (constitutiva?.fecha) resumen.push(`Fecha: ${constitutiva.fecha}.`);
        if (campos.matricula_matriz) resumen.push(`Matricula matriz: ${campos.matricula_matriz}.`);
        return resumen.join(' ');
    }

    function resumirLicenciaConstruccionParaInforme() {
        return 'No se identifica licencia de construccion dentro del certificado de tradicion y libertad. Su verificacion debe realizarse con expediente urbanistico o soporte documental aportado.';
    }

    function resumirTitularActualParaInforme(payload, campos = {}) {
        const detalle = obtenerAnotacionTitularidadDetallada(payload);
        const partes = [];
        if (campos.ultimo_titular_inscrito) partes.push(`Titular inscrito: ${campos.ultimo_titular_inscrito}.`);
        const modo = resumirModoAdquisicion(detalle?.especificacion || detalle?.texto || '') || campos.tipo_adquisicion_actual || '';
        if (modo) partes.push(`Modo de adquisicion: ${modo}.`);
        if (detalle?.documento) partes.push(`Soporte: ${detalle.documento}.`);
        if (detalle?.fecha) partes.push(`Fecha del acto: ${detalle.fecha}.`);
        if (detalle?.valor) partes.push(`Valor del acto: ${detalle.valor}.`);
        return partes.join(' ');
    }

    function resumirRelacionesPorCategoria(payload, categorias) {
        const relaciones = Array.isArray(payload?.anotaciones_relacionadas) ? payload.anotaciones_relacionadas : [];
        const filtradas = relaciones.filter((item) => categorias.includes(String(item?.categoria || '')));
        if (!filtradas.length) return '';
        return filtradas.map((item) => {
            const categoria = String(item?.categoria || '').replace(/_/g, ' ');
            const lectura = String(item?.lectura_pareada || '').trim();
            if (lectura) return `${categoria}: ${lectura}`;
            return `${categoria}: ${item?.estado_relacion || 'registrada'}`;
        }).join('\n');
    }

    function resumirGravamenesParaInforme(payload) {
        const resumen = resumirRelacionesPorCategoria(payload, ['gravamen']);
        return resumen || 'No se identifican gravamenes vigentes concluyentes en la lectura automatica.';
    }

    function resumirAfectacionesParaInforme(payload) {
        const resumen = resumirRelacionesPorCategoria(payload, ['limitacion_dominio', 'medida_cautelar']);
        return resumen || 'No se identifican afectaciones o medidas vigentes concluyentes en la lectura automatica.';
    }

    function mejorarCamposRegistrales(campos, textoExtraidoRaw) {
        const salida = Object.assign({}, campos || {});
        const texto = normalizarTextoRegistral(textoExtraidoRaw);
        if (!texto) return salida;

        const matricula = extraerMatriculaDesdeTexto(texto);
        if (matricula) salida.matricula_inmobiliaria = matricula;

        const turno = ((texto.match(/pagina\s+\d+\s+turno\s*:\s*([0-9\-]+)/i) || texto.match(/\bturno\s*:\s*([0-9\-]+)/i) || [])[1] || '').trim();
        const estadoFolio = ((texto.match(/estado\s+del\s+folio\s*:\s*([A-ZÁÉÍÓÚÑ ]{3,40})/i) || [])[1] || '').trim();
        if (turno) salida.turno = turno;
        if (estadoFolio) salida.estado_folio = limpiarValorRegistral(estadoFolio);

        const original = Object.assign({}, salida);
        const refinado = (() => {
            const base = Object.assign({}, original);
            const circulo = extraerEntreEtiquetas(texto, 'circulo registral', ['depto', 'departamento', 'municipio', 'vereda', 'fecha apertura']);
            const departamento = extraerEntreEtiquetas(texto, 'depto', ['municipio', 'vereda', 'fecha apertura']) || extraerEntreEtiquetas(texto, 'departamento', ['municipio', 'vereda', 'fecha apertura']);
            const municipio = extraerEntreEtiquetas(texto, 'municipio', ['vereda', 'fecha apertura', 'radicacion']);
            const vereda = extraerEntreEtiquetas(texto, 'vereda', ['fecha apertura', 'radicacion', 'anotacion']);
            const fechaApertura = ((texto.match(/fecha\s+apertura\s*:\s*([0-9\-\/]+)/i) || [])[1] || '').trim();
            const pinMatch = texto.match(/certificado\s+generado\s+con\s+el\s+pin\s*(?:no|nro|numero)?\.?\s*:?\s*([A-Za-z0-9-]{4,40})/i)
                || texto.match(/\bpin\s*(?:no|nro|numero)?\.?\s*:?\s*([A-Za-z0-9-]{4,40})/i);
            const fechaExpMatch = texto.match(/impreso\s+el\s+(.{12,120}?)(?=\s+"?este certificado|\s+no tiene validez|\s+circulo registral)/i)
                || texto.match(/fecha\s+de\s+expedici[oó]n\s*:?\s*(.{8,80}?)(?=\s+(?:turno|pin|estado del folio|codigo catastral))/i);

            if (circulo) base.circulo_registral = circulo;
            if (departamento) base.departamento = departamento.replace(/\b(municipio|vereda)\b.*$/i, '').trim();
            if (municipio) base.municipio = municipio.replace(/\bvereda\b.*$/i, '').trim();
            if (vereda) base.vereda = vereda.replace(/\b(fecha apertura|radicacion|anotacion)\b.*$/i, '').trim();
            if (fechaApertura) base.fecha_apertura = fechaApertura;
            if (fechaExpMatch && fechaExpMatch[1]) base.fecha_expedicion = limpiarValorRegistral(fechaExpMatch[1]);
            if (pinMatch && pinMatch[1]) base.pin = limpiarValorRegistral(pinMatch[1]);

            const circuloMatch = String(base.circulo_registral || '').match(/^([0-9]{2,4}\s*-\s*[A-ZÁÉÍÓÚÑ ]{3,80})\b/u);
            if (circuloMatch && circuloMatch[1]) base.circulo_registral = limpiarValorRegistral(circuloMatch[1]);
            if (!base.orip || base.orip === campos?.circulo_registral || base.orip === base.circulo_registral) {
                const oripMatch = String(base.circulo_registral || '').match(/^[0-9]{2,4}\s*-\s*(.+)$/u);
                if (oripMatch && oripMatch[1]) base.orip = limpiarValorRegistral(oripMatch[1]);
            }
            return base;
        })();

        return refinado;
    }

    function aplicarPayload(payload) {
        isHydrating = true;
        let campos = mejorarCamposRegistrales(payload.campos || {}, payload.texto_extraido || '');
        campos = mejorarCamposCatastroFisico(campos, payload.texto_extraido || '');
        campos = normalizarCamposCatastroMostrados(campos, payload.texto_extraido || '');
        campos = normalizarCamposPhTitularidad(campos, payload);
        payload.campos = Object.assign({}, payload.campos || {}, campos);
        camposIds.forEach(id => setCampo(id, campos[id] || ''));
        const clasificacion = payload.clasificacion || {};
        const alertas = payload.alertas || [];
        const actosPh = obtenerActosCuadroPh(payload);
        inferirCategoriaRegistral = function (detalle, mapaRelacionadas = new Map()) {
            const porRelacion = mapaRelacionadas.get(String(detalle?.orden || '').trim()) || '';
            if (porRelacion) return porRelacion;
            const explicita = normalizarCategoriaRegistral(detalle?.categoria || '');
            if (explicita === 'propiedad_horizontal') return 'propiedad_horizontal';
            if (explicita) return explicita;
            const esPhDirecto = esActoDependienteDePh(detalle, { campos: { reglamento_ph: 'si' } });
            if (esPhDirecto) {
                return 'propiedad_horizontal';
            }
            const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
            if (/(embargo|demanda|medida cautelar|prohibici[oÃ³]n|restituci[oÃ³]n de tierras|proceso judicial|secuestre)/i.test(base)) {
                return 'medida_cautelar';
            }
            if (/(hipoteca|gravamen|prenda|cancelaci[oÃ³]n hipoteca|ampliaci[oÃ³]n hipoteca|hipoteca abierta)/i.test(base)) {
                return 'gravamen';
            }
            if (/(usufructo|patrimonio de familia|afectaci[oÃ³]n a vivienda familiar|servidumbre|limitaci[oÃ³]n al dominio|reglamento propiedad horizontal|propiedad horizontal|copropiedad)/i.test(base)) {
                return 'limitacion_dominio';
            }
            if (/(aclaratoria|aclara|otros aclaratoria)/i.test(base)) {
                return 'otras';
            }
            if (/(compraventa|adjudicaci[oÃ³]n|sucesi[oÃ³]n|donaci[oÃ³]n|permuta|daci[oÃ³]n|remate|transferencia|aporte|fiducia|englobe|segregaci[oÃ³]n|loteo)/i.test(base)) {
                return 'tradicion';
            }
            return 'otras';
        };

        inferirCategoriaRegistral = function (detalle, mapaRelacionadas = new Map()) {
            const porRelacion = mapaRelacionadas.get(String(detalle?.orden || '').trim()) || '';
            if (porRelacion) return porRelacion;

            const esPhDirecto = esActoDependienteDePh(detalle, { campos: { reglamento_ph: 'si' } });
            if (esPhDirecto) {
                return 'propiedad_horizontal';
            }

            const explicita = normalizarCategoriaRegistral(detalle?.categoria || '');
            if (explicita === 'propiedad_horizontal') return 'propiedad_horizontal';
            if (explicita) return explicita;

            const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
            if (/(embargo|demanda|medida cautelar|prohibici[oÃƒÂ³]n|restituci[oÃƒÂ³]n de tierras|proceso judicial|secuestre)/i.test(base)) {
                return 'medida_cautelar';
            }
            if (/(hipoteca|gravamen|prenda|cancelaci[oÃƒÂ³]n hipoteca|ampliaci[oÃƒÂ³]n hipoteca|hipoteca abierta)/i.test(base)) {
                return 'gravamen';
            }
            if (/(usufructo|patrimonio de familia|afectaci[oÃƒÂ³]n a vivienda familiar|servidumbre|limitaci[oÃƒÂ³]n al dominio)/i.test(base)) {
                return 'limitacion_dominio';
            }
            if (/(aclaratoria|aclara|otros aclaratoria|correccion|correcci[oÃƒÂ³]n|salvedad)/i.test(base)) {
                return 'otras';
            }
            if (/(compraventa|adjudicaci[oÃƒÂ³]n|sucesi[oÃƒÂ³]n|donaci[oÃƒÂ³]n|permuta|daci[oÃƒÂ³]n|remate|transferencia|aporte|fiducia|englobe|segregaci[oÃƒÂ³]n|loteo)/i.test(base)) {
                return 'tradicion';
            }
            return 'otras';
        };

        inferirCategoriaRegistral = function (detalle, mapaRelacionadas = new Map()) {
            const ordenCanonico = normalizarOrdenAnotacionCanonica(detalle?.orden || '');
            const porRelacion = mapaRelacionadas.get(ordenCanonico) || '';
            if (porRelacion) return porRelacion;

            const base = `${detalle?.especificacion || ''} ${detalle?.texto || ''}`.toLowerCase();
            const esPhDirecto = esActoDependienteDePh(detalle, { campos: { reglamento_ph: 'si' } });
            if (esPhDirecto || /(reglamento\s+propiedad\s+horizontal|regimen\s+de\s+propiedad\s+horizontal|r[eé]gimen\s+de\s+propiedad\s+horizontal|coeficientes?\s+de\s+copropiedad|copropiedad|ley\s+675|propiedad\s+horizontal)/i.test(base)) {
                return 'propiedad_horizontal';
            }

            const explicita = normalizarCategoriaRegistral(detalle?.categoria || '');
            if (explicita === 'propiedad_horizontal') return 'propiedad_horizontal';
            if (explicita) return explicita;

            if (/(embargo|demanda|medida cautelar|prohibici[oó]n|restituci[oó]n de tierras|proceso judicial|secuestre|desembargo)/i.test(base)) {
                return 'medida_cautelar';
            }
            if (/(hipoteca|gravamen|prenda|cancelaci[oó]n hipoteca|ampliaci[oó]n hipoteca|hipoteca abierta)/i.test(base)) {
                return 'gravamen';
            }
            if (/(usufructo|patrimonio de familia|afectaci[oó]n a vivienda familiar|servidumbre|limitaci[oó]n al dominio)/i.test(base)) {
                return 'limitacion_dominio';
            }
            if (/(aclaratoria|aclara|otros aclaratoria|correccion|correcci[oó]n|salvedad)/i.test(base)) {
                return 'otras';
            }
            if (/(compraventa|adjudicaci[oó]n|sucesi[oó]n|donaci[oó]n|permuta|daci[oó]n|dacion\s+en\s+pago|remate|transferencia|aporte|fiducia|englobe|segregaci[oó]n|loteo)/i.test(base)) {
                return 'tradicion';
            }
            return 'otras';
        };

        const anotacionesClasificadas = obtenerAnotacionesRegistralesCompletas(payload);
        renderAlertas(payload.alertas || []);
        renderObservaciones(payload.observaciones || []);
        renderAnotacionesPares(payload.anotaciones_relacionadas || []);
        renderAnotaciones(payload.anotaciones || []);
        renderActosPh(actosPh);
        renderCuadroRegistral(tradicionWrap, anotacionesClasificadas.filter(item => item.categoria_final === 'tradicion'), 'tradicion');
        renderCuadroRegistral(gravamenesWrap, anotacionesClasificadas.filter(item => item.categoria_final === 'gravamen'), 'gravamen');
        renderCuadroRegistral(limitacionesWrap, anotacionesClasificadas.filter(item => item.categoria_final === 'limitacion_dominio'), 'limitacion_dominio');
        renderCuadroRegistral(medidasWrap, anotacionesClasificadas.filter(item => item.categoria_final === 'medida_cautelar'), 'medida_cautelar');
        renderCuadroRegistral(otrasWrap, anotacionesClasificadas.filter(item => !['tradicion', 'gravamen', 'limitacion_dominio', 'medida_cautelar', 'propiedad_horizontal'].includes(item.categoria_final)), 'otras');
        renderControlAnotaciones(anotacionesClasificadas, payload);
        actualizarChecklistDistribucion(anotacionesClasificadas, payload);

        setCampo('observacion_catastral', alertas.some(a => a.codigo === 'codigo_catastral_incompleto') ? 'No se identifica codigo catastral completo o requiere validacion con catastro.' : '');
        setCampo('reformas_ph', campos.reformas_ph || '');
        setCampo('unidad_privada', campos.unidad_privada || campos.direccion || '');
        setCampo('coeficiente_ph', campos.coeficiente_ph || campos.coeficiente || '');
        setCampo('ultimo_titular_inscrito', campos.ultimo_titular_inscrito || '');
        setCampo('tipo_adquisicion_actual', campos.tipo_adquisicion_actual || '');
        setCampo('documento_soporte_actual', campos.documento_soporte_actual || '');
        setCampo('fecha_ultimo_acto', campos.fecha_ultimo_acto || '');
        setCampo('valor_ultimo_acto', campos.valor_ultimo_acto || '');
        setCampo('cadena_tradicion_resumen', textoLista(payload.anotaciones));
        setCampo('titulares_anteriores', textoLista(clasificacion.titulares_anteriores || []));
        setCampo('modo_adquisicion_hist', textoLista(clasificacion.modo_adquisicion));
        setCampo('actos_tradicion', textoLista(payload.anotaciones));
        setCampo('gravamenes_resumen', textoLista((payload.anotaciones_relacionadas || []).filter(item => item.categoria === 'gravamen').map(item => `${item.estado_relacion}: ${(item.afectacion_origen && item.afectacion_origen.texto) ? item.afectacion_origen.texto : ''}`)));
        setCampo('acreedor_gravamen', textoLista(clasificacion.acreedores || []));
        setCampo('valor_gravamen', textoLista(clasificacion.valores_gravamen || []));
        setCampo('estado_gravamen', textoLista(clasificacion.estado_gravamenes || []));
        setCampo('limitaciones_resumen', textoLista((payload.anotaciones_relacionadas || []).filter(item => item.categoria === 'limitacion_dominio').map(item => `${item.estado_relacion}: ${(item.afectacion_origen && item.afectacion_origen.texto) ? item.afectacion_origen.texto : ''}`)));
        setCampo('medidas_resumen', textoLista((payload.anotaciones_relacionadas || []).filter(item => item.categoria === 'medida_cautelar').map(item => `${item.estado_relacion}: ${(item.afectacion_origen && item.afectacion_origen.texto) ? item.afectacion_origen.texto : ''}`)));
        setCampo('procesos_judiciales', textoLista(clasificacion.procesos_judiciales || clasificacion.medidas_cautelares || []));
        setCampo('alertas_resumen', extraerResumenAlertas(alertas));
        setCampo('inconsistencia_detectada', alertas.length ? alertas.map(item => item.titulo || '').filter(Boolean).join(', ') : '');
        setCampo('conclusion_preliminar', payload.semaforo && payload.semaforo.resultado_preliminar ? payload.semaforo.resultado_preliminar : '');
        setCampo('reporte_matricula', campos.matricula_inmobiliaria || extraerMatriculaDesdeTexto(payload.texto_extraido || ''));
        setCampo('reporte_escritura_propiedad', resumirEscrituraPropiedadParaInforme(payload, campos));
        setCampo('reporte_cedula_catastral', campos.codigo_catastral_actual || campos.codigo_catastral_anterior || '');
        setCampo('reporte_licencia_construccion', resumirLicenciaConstruccionParaInforme());
        setCampo('reporte_constitucion_ph', resumirConstitucionPhParaInforme(payload, campos));
        setCampo('reporte_coeficiente_propiedad', campos.coeficiente || campos.coeficiente_ph || '');
        setCampo('reporte_titular_actual', resumirTitularActualParaInforme(payload, campos));
        setCampo('reporte_afectaciones', resumirAfectacionesParaInforme(payload));
        setCampo('reporte_gravamenes', resumirGravamenesParaInforme(payload));
        setCampo('reporte_conclusion_entregable', construirRedaccionEntregable(payload));
        setCampo('reporte_profesional_entregable', construirReporteProfesional(payload, campos, anotacionesClasificadas));
        if (textoExtraido) textoExtraido.value = payload.texto_extraido || '';
        if (resultado) resultado.value = (payload.semaforo && payload.semaforo.resultado_preliminar ? payload.semaforo.resultado_preliminar : '');
        if (salvedad) salvedad.textContent = payload.salvedad || salvedad.textContent;
        if (payload.semaforo) {
            setBadge(payload.semaforo.nivel, (payload.semaforo.nivel || '').toUpperCase());
            if (semaforoManual) semaforoManual.value = payload.semaforo.nivel || '';
            if (clasificacionManual) {
                const raw = String(payload.semaforo.resultado_preliminar || '').replace('Resultado preliminar de lectura registral: ', '').replace(/\.$/, '');
                clasificacionManual.value = raw;
            }
        }
        if (reporteProfesional && !reporteProfesional.value.trim()) {
            reporteProfesional.value = construirReporteProfesional(payload, campos, anotacionesClasificadas);
        }
        if (archivoMeta && payload.archivo) {
            const totalDeclarado = extraerTotalAnotacionesDeclarado(payload.texto_extraido || '');
            archivoMeta.textContent = totalDeclarado > 0
                ? `${payload.archivo.nombre || 'Archivo'} | ${payload.estadisticas?.anotaciones_detectadas || 0} de ${totalDeclarado} anotaciones | ${payload.estadisticas?.alertas_detectadas || 0} alertas`
                : `${payload.archivo.nombre || 'Archivo'} | ${payload.estadisticas?.anotaciones_detectadas || 0} anotaciones | ${payload.estadisticas?.alertas_detectadas || 0} alertas`;
        }
        if (revisionAnalista && Array.isArray(payload.observaciones)) {
            revisionAnalista.value = payload.observaciones.join('\n\n');
        }
        if (revisionAnalistaTab && Array.isArray(payload.observaciones)) {
            revisionAnalistaTab.value = payload.observaciones.join('\n\n');
        }
        if (salvedadFinalTab && salvedadFinal) {
            salvedadFinalTab.value = salvedadFinal.value;
        }
        if (draftKeyInput && payload?.meta_guardado?.draft_key) {
            draftKeyInput.value = payload.meta_guardado.draft_key;
        }
        currentPayload = payload;
        isHydrating = false;
        actualizarVistaImpresionProfesional();
    }

    function necesitaOcr(payload) {
        const campos = payload && payload.campos ? payload.campos : {};
        const texto = String(payload && payload.texto_extraido ? payload.texto_extraido : '');
        const anotaciones = Number(payload && payload.estadisticas ? payload.estadisticas.anotaciones_detectadas || 0 : 0);
        const totalDeclarado = extraerTotalAnotacionesDeclarado(texto);
        const cabida = String(campos.cabida_linderos || '');
        const titular = String(campos.ultimo_titular_inscrito || '');
        if (totalDeclarado > 0 && anotaciones < totalDeclarado) return true;
        return anotaciones === 0 || cabida.length < 80 || titular.length < 10 || texto.length < 3500;
    }

    async function ejecutarOcrPdf(file) {
        if (!window.pdfjsLib || !window.Tesseract) {
            throw new Error('No fue posible cargar las librerias OCR en el navegador.');
        }
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        const buffer = await file.arrayBuffer();
        const pdf = await pdfjsLib.getDocument({ data: buffer }).promise;
        const totalPaginas = Math.max(pdf.numPages || 1, 1);
        const bloques = [];

        for (let paginaActual = 1; paginaActual <= totalPaginas; paginaActual++) {
            if (archivoMeta) archivoMeta.textContent = `Ejecutando OCR pagina ${paginaActual} de ${totalPaginas}...`;
            const page = await pdf.getPage(paginaActual);
            const viewport = page.getViewport({ scale: 1.5 });
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', { willReadFrequently: true });
            canvas.width = Math.ceil(viewport.width);
            canvas.height = Math.ceil(viewport.height);
            await page.render({ canvasContext: context, viewport }).promise;
            const resultadoOcr = await Tesseract.recognize(canvas, 'spa', {
                logger: (info) => {
                    if (!archivoMeta || info.status !== 'recognizing text') return;
                    const progreso = info.progress ? Math.round(info.progress * 100) : 0;
                    archivoMeta.textContent = `Ejecutando OCR pagina ${paginaActual} de ${totalPaginas}: ${progreso}%`;
                }
            });
            bloques.push((resultadoOcr && resultadoOcr.data && resultadoOcr.data.text) ? resultadoOcr.data.text : '');
        }

        return bloques.join('\n\n').trim();
    }

    async function analizarTextoOcr(texto, archivo) {
        const formData = new FormData();
        formData.append('_token', csrfInput ? csrfInput.value : '');
        formData.append('texto_ocr', texto);
        formData.append('nombre_archivo', archivo && archivo.name ? archivo.name : 'certificado_ocr.pdf');
        const response = await fetch(rutaAnalizarTexto, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            cache: 'no-store'
        });
        const raw = await response.text();
        const payload = raw ? JSON.parse(raw) : null;
        if (!response.ok || !payload || payload.ok !== true) {
            throw new Error(payload && payload.mensaje ? payload.mensaje : 'No fue posible analizar el texto OCR.');
        }
        return payload;
    }

    async function obtenerDiagnosticoServidor() {
        if (!rutaDiagnostico) return null;
        try {
            const response = await fetch(rutaDiagnostico, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store'
            });
            const raw = await response.text();
            if (!raw) return null;
            const payload = JSON.parse(raw);
            return payload && typeof payload === 'object' ? payload : null;
        } catch (error) {
            return null;
        }
    }

    async function obtenerLogDiagnosticoServidor() {
        if (!rutaDiagnosticoLog) return null;
        try {
            const response = await fetch(rutaDiagnosticoLog, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store'
            });
            const raw = await response.text();
            if (!raw) return null;
            const payload = JSON.parse(raw);
            return payload && typeof payload === 'object' ? payload : null;
        } catch (error) {
            return null;
        }
    }

    async function construirDetalleDiagnostico(response) {
        const diagnostico = await obtenerDiagnosticoServidor();
        const log = await obtenerLogDiagnosticoServidor();
        const contentType = response.headers.get('content-type') || 'sin content-type';
        const urlFinal = response.url || form.action;
        const redireccion = response.redirected ? 'si' : 'no';
        const base = diagnostico
            ? ` Estado HTTP: ${response.status}. URL final: ${urlFinal}. Redirigido: ${redireccion}. Content-Type: ${contentType}. PHP: ${diagnostico.php_version || 'n/d'}. upload_max_filesize: ${diagnostico.upload_max_filesize || 'n/d'}. post_max_size: ${diagnostico.post_max_size || 'n/d'}. tmp writable: ${diagnostico.upload_tmp_dir_writable ? 'si' : 'no'}.`
            : ` Estado HTTP: ${response.status}. URL final: ${urlFinal}. Redirigido: ${redireccion}. Content-Type: ${contentType}.`;
        if (!log || !Array.isArray(log.lineas) || log.lineas.length === 0) {
            return base;
        }
        const ultimas = log.lineas.slice(-4).join(' || ');
        return `${base} Log ICJ: ${ultimas}`;
    }

    async function analizar(event) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        const archivo = archivoInput && archivoInput.files ? archivoInput.files[0] : null;
        if (!archivo) {
            alert('Debes seleccionar un certificado antes de analizar.');
            return;
        }
        const formData = new FormData(form);
        form.classList.add('is-loading');
        setAnalyzeState(true, 'Analizando...');
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store'
            });
            const raw = await response.text();
            let payload = null;
            try {
                payload = raw ? JSON.parse(raw) : null;
            } catch (parseError) {
                const detalle = await construirDetalleDiagnostico(response);
                throw new Error(raw ? ('Respuesta no valida del servidor: ' + raw.slice(0, 400)) : ('El servidor devolvio una respuesta vacia.' + detalle));
            }

            const payloadValido = payload && typeof payload === 'object' && !Array.isArray(payload);
            if (!payloadValido) {
                const detalle = await construirDetalleDiagnostico(response);
                throw new Error(raw ? ('Respuesta inesperada del servidor: ' + raw.slice(0, 400)) : ('El servidor devolvio una respuesta vacia.' + detalle));
            }

            const operacionExitosa = response.ok && payload.ok === true;
            if (!operacionExitosa) {
                throw new Error(payload.mensaje || 'No fue posible analizar el certificado.');
            }

            let payloadFinal = payload;
            const esPdf = /\.pdf$/i.test(archivo.name || '') || String(archivo.type || '').toLowerCase().includes('pdf');
            aplicarPayload(payload);
            if (archivoMeta) archivoMeta.textContent = 'Lectura base completada. Validando si requiere OCR complementario...';
            setAnalyzeState(true, 'Complementando lectura...');
            if (esPdf && necesitaOcr(payload)) {
                if (archivoMeta) archivoMeta.textContent = 'Lectura base incompleta. Ejecutando OCR complementario en primeras paginas...';
                setAnalyzeState(true, 'Ejecutando OCR...');
                const textoOcr = await ejecutarOcrPdf(archivo);
                if (textoOcr && textoOcr.length > 200) {
                    payloadFinal = await analizarTextoOcr(textoOcr, archivo);
                    payloadFinal.texto_extraido = textoOcr;
                    if (archivoMeta) archivoMeta.textContent = 'Analisis completado con OCR complementario.';
                }
            }

            aplicarPayload(payloadFinal);
            await guardarBorradorServidor();
        } catch (error) {
            alert(error.message || 'Ocurrio un error al procesar el certificado.');
        } finally {
            form.classList.remove('is-loading');
            setAnalyzeState(false, 'Analizar certificado');
        }
    }

    function construirPayloadBorrador() {
        const campos = {};
        camposIds.forEach(id => {
            const el = document.getElementById('icj-' + id);
            campos[id] = el ? String(el.value || '') : '';
        });
        const base = (currentPayload && typeof currentPayload === 'object') ? JSON.parse(JSON.stringify(currentPayload)) : {};
        base.campos = Object.assign({}, base.campos || {}, campos);
        base.observaciones = revisionAnalista ? String(revisionAnalista.value || '').split('\n').filter(Boolean) : (base.observaciones || []);
        base.semaforo = Object.assign({}, base.semaforo || {}, {
            nivel: semaforoManual ? String(semaforoManual.value || '') : '',
            resultado_preliminar: resultado ? String(resultado.value || '') : '',
        });
        base.archivo = Object.assign({}, base.archivo || {}, {
            nombre: archivoInput?.files?.[0]?.name || base?.archivo?.nombre || '',
        });
        base.texto_extraido = textoExtraido ? String(textoExtraido.value || '') : (base.texto_extraido || '');
        return base;
    }

    async function guardarBorradorServidor() {
        if (autosaveBusy) return;
        autosaveBusy = true;
        setAutosaveState('Guardando...', 'saving');
        try {
            const payload = construirPayloadBorrador();
            const formData = new FormData();
            formData.append('_token', csrfInput ? csrfInput.value : '');
            formData.append('draft_key', draftKeyInput ? String(draftKeyInput.value || '') : '');
            formData.append('matricula_inmobiliaria', document.getElementById('icj-matricula_inmobiliaria')?.value || '');
            formData.append('payload_json', JSON.stringify(payload));
            const response = await fetch(rutaGuardarBorrador, {
                method: 'POST',
                body: formData,
                silent: true,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-Silent-Fetch': '1' },
                cache: 'no-store'
            });
            const raw = await response.text();
            const data = raw ? JSON.parse(raw) : null;
            if (!response.ok || !data || data.ok !== true) {
                throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible guardar el borrador juridico.');
            }
            if (draftKeyInput && data.draft_key) {
                draftKeyInput.value = data.draft_key;
            }
            if (autosaveTime) {
                autosaveTime.textContent = data.savedAt || new Date().toLocaleString();
            }
            setAutosaveState('Guardado', 'saved');
        } catch (error) {
            setAutosaveState('Error de guardado', 'error');
        } finally {
            autosaveBusy = false;
        }
    }

    function programarAutosave() {
        if (isHydrating) return;
        setAutosaveState('Pendiente por guardar', '');
        if (autosaveTimer) window.clearTimeout(autosaveTimer);
        autosaveTimer = window.setTimeout(() => {
            guardarBorradorServidor();
        }, 900);
    }

    async function eliminarResultadoBusqueda(item, button) {
        const registro = item && typeof item === 'object' ? item : null;
        if (!registro) return;
        const matricula = String(registro.matricula_inmobiliaria || '').trim();
        if (!matricula) {
            alert('El registro seleccionado no tiene matricula identificable.');
            return;
        }
        const confirmado = window.confirm(`¿Eliminar del repositorio todos los registros de la matricula ${matricula}?\n\nEsta accion no se puede deshacer y permitira subir nuevamente el archivo.`);
        if (!confirmado) return;
        const formData = new FormData();
        formData.append('matricula_inmobiliaria', matricula);
        formData.append('_token', csrfInput ? csrfInput.value : '');
        if (button) {
            button.disabled = true;
            button.textContent = 'Eliminando...';
        }
        try {
            const response = await fetch(rutaEliminarMatricula, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store'
            });
            const raw = await response.text();
            const data = raw ? JSON.parse(raw) : null;
            if (!response.ok || !data || data.ok !== true) {
                throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible eliminar el registro.');
            }
            if (searchResultsBody && searchResultsBody.dataset) {
                const actuales = JSON.parse(searchResultsBody.dataset.resultados || '[]');
                const filtrados = (Array.isArray(actuales) ? actuales : []).filter((row) => String(row?.matricula_inmobiliaria || '').trim() !== matricula);
                searchResultsBody.dataset.resultados = JSON.stringify(filtrados);
                renderResultadosBusqueda(filtrados, searchMatriculaInput ? searchMatriculaInput.value : '');
            }
            setAutosaveState(data.mensaje || 'Registro eliminado', 'saved');
            if (draftKeyInput && String(draftKeyInput.value || '').trim() === String(registro.draft_key || '').trim()) {
                draftKeyInput.value = '';
            }
            alert(data.mensaje || 'Registro eliminado correctamente.');
        } catch (error) {
            if (button) {
                button.disabled = false;
                button.textContent = 'Eliminar';
            }
            alert(error.message || 'Ocurrio un error al eliminar el registro.');
            setAutosaveState('Error al eliminar', 'error');
        }
    }

    async function buscarPorMatricula() {
        const matricula = searchMatriculaInput ? String(searchMatriculaInput.value || '').trim() : '';
        setAutosaveState('Consultando matricula...', 'saving');
        try {
            const url = matricula
                ? `${rutaBuscarMatricula}&matricula=${encodeURIComponent(matricula)}`
                : rutaBuscarMatricula;
            const response = await fetch(url, {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                cache: 'no-store'
            });
            const raw = await response.text();
            const data = raw ? JSON.parse(raw) : null;
            if (!response.ok || !data || data.ok !== true) {
                throw new Error(data && data.mensaje ? data.mensaje : 'No fue posible consultar la matricula.');
            }
            const resultados = Array.isArray(data.resultados) ? data.resultados : [];
            renderResultadosBusqueda(resultados, matricula);
            const primer = resultados.length ? resultados[0] : null;
            if (!primer || !primer.payload) {
                setAutosaveState('Sin resultados', '');
                return;
            }
            if (resultados.length === 1 && matricula) {
                cargarResultadoBusqueda(primer, matricula);
            } else {
                setAutosaveState(resultados.length ? 'Selecciona un registro' : 'Sin resultados', resultados.length ? 'saved' : '');
            }
        } catch (error) {
            alert(error.message || 'Ocurrio un error al consultar la matricula.');
            setAutosaveState('Error de consulta', 'error');
        }
    }

    function sincronizarTexto(origen, destino) {
        if (!origen || !destino) return;
        origen.addEventListener('input', () => {
            destino.value = origen.value;
        });
    }

    document.querySelectorAll('.icj-block').forEach(block => {
        const blockCheck = block.querySelector('.icj-block-approval');
        const fieldChecks = Array.from(block.querySelectorAll('.icj-field-approval'));
        if (!blockCheck || !fieldChecks.length) return;

        blockCheck.addEventListener('change', () => {
            fieldChecks.forEach(chk => {
                chk.checked = blockCheck.checked;
            });
        });

        fieldChecks.forEach(chk => {
            chk.addEventListener('change', () => {
                blockCheck.checked = fieldChecks.every(item => item.checked);
            });
        });
    });

    sincronizarTexto(revisionAnalista, revisionAnalistaTab);
    sincronizarTexto(revisionAnalistaTab, revisionAnalista);
    sincronizarTexto(salvedadFinal, salvedadFinalTab);
    sincronizarTexto(salvedadFinalTab, salvedadFinal);
    initSubtabs();

    document.querySelectorAll('input.icj-input, textarea.icj-textarea, select.icj-select, .icj-field-approval, .icj-block-approval').forEach(el => {
        const evt = el.tagName === 'SELECT' || el.type === 'checkbox' ? 'change' : 'input';
        el.addEventListener(evt, programarAutosave);
    });

    window.__icjAnalizar = analizar;
    form.addEventListener('submit', analizar);
    if (analyzeBtn) analyzeBtn.addEventListener('click', analizar);
    if (clearBtn) clearBtn.addEventListener('click', () => resetAll());
    if (searchBtn) searchBtn.addEventListener('click', buscarPorMatricula);
    if (searchResultsBody) {
        searchResultsBody.addEventListener('click', (event) => {
            const loadTarget = event.target instanceof Element ? event.target.closest('[data-icj-load-result]') : null;
            if (loadTarget) {
                const index = Number(loadTarget.getAttribute('data-icj-load-result'));
                const resultados = JSON.parse(searchResultsBody.dataset.resultados || '[]');
                if (Array.isArray(resultados) && resultados[index]) {
                    cargarResultadoBusqueda(resultados[index], searchMatriculaInput ? searchMatriculaInput.value : '');
                }
                return;
            }
            const deleteTarget = event.target instanceof Element ? event.target.closest('[data-icj-delete-result]') : null;
            if (deleteTarget) {
                const index = Number(deleteTarget.getAttribute('data-icj-delete-result'));
                const resultados = JSON.parse(searchResultsBody.dataset.resultados || '[]');
                if (Array.isArray(resultados) && resultados[index]) {
                    eliminarResultadoBusqueda(resultados[index], deleteTarget);
                }
            }
        });
    }
    if (archivoInput) {
        archivoInput.addEventListener('change', () => {
            if (!archivoInput.files || !archivoInput.files.length) return;
            resetAll({ preserveFile: true });
            if (archivoMeta) {
                archivoMeta.textContent = `Archivo seleccionado: ${archivoInput.files[0].name}. Listo para nuevo analisis.`;
            }
            setAutosaveState('Nuevo archivo cargado', '');
        });
    }
    if (searchMatriculaInput) searchMatriculaInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            buscarPorMatricula();
        }
    });
    if (searchMatriculaInput) {
        searchMatriculaInput.addEventListener('focus', () => {
            if (!String(searchMatriculaInput.value || '').trim()) {
                buscarPorMatricula();
            }
        });
        searchMatriculaInput.addEventListener('input', () => {
            if (searchTimer) window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => {
                buscarPorMatricula();
            }, 280);
        });
    }
    if (refreshProfBtn) refreshProfBtn.addEventListener('click', actualizarVistaImpresionProfesional);
    if (printProfBtn) printProfBtn.addEventListener('click', imprimirReporteProfesional);
    document.querySelectorAll('[id^="icj-reporte_"]').forEach((el) => {
        el.addEventListener('input', actualizarVistaImpresionProfesional);
    });

    if (payloadInicial && typeof payloadInicial === 'object' && Object.keys(payloadInicial).length) {
        aplicarPayload(payloadInicial);
        setAutosaveState('Registro cargado', 'saved');
    } else {
        actualizarVistaImpresionProfesional();
    }
})();
</script>
