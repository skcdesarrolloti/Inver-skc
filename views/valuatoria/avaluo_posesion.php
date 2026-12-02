<?php

declare(strict_types=1);

$tituloVista = 'Avaluo de Posesion';
$catalogos = is_array($catalogos ?? null) ? $catalogos : [];
$factores = is_array($factores ?? null) ? $factores : [];
$subfactores = is_array($subfactores ?? null) ? $subfactores : [];
$borrador = is_array($borradorAvaluoPosesion ?? null) ? $borradorAvaluoPosesion : [];
$origenUrbanoPosesion = is_array($origenUrbanoPosesion ?? null) ? $origenUrbanoPosesion : ['lista' => [], 'activo' => []];
$avaluoActivoClave = trim((string)($vcAvaluoActivo ?? ''));
$avaluoActivoInfo = is_array($vcAvaluoActivoInfo ?? null) ? $vcAvaluoActivoInfo : null;
if ($avaluoActivoInfo === null && $avaluoActivoClave !== '' && is_array($origenUrbanoPosesion['lista'] ?? null)) {
  foreach ($origenUrbanoPosesion['lista'] as $item) {
    if (trim((string)($item['clave'] ?? '')) === $avaluoActivoClave) {
      $avaluoActivoInfo = $item;
      break;
    }
  }
}

if (is_string($borrador['schema_json'] ?? null) && trim((string)$borrador['schema_json']) !== '') {
  $schema = json_decode((string)$borrador['schema_json'], true);
  if (is_array($schema)) {
    if (is_array($schema['factores'] ?? null)) $factores = $schema['factores'];
    if (is_array($schema['subfactores'] ?? null)) $subfactores = $schema['subfactores'];
  }
}

$escenarios = ['neutral' => 'Juicio directo del perito sobre el caso'];
$subfactoresPorFactor = [];
foreach ($subfactores as $codigo => $sf) {
  $factor = (string)($sf['factor'] ?? '');
  if ($factor === '') continue;
  $subfactoresPorFactor[$factor] = $subfactoresPorFactor[$factor] ?? [];
  $subfactoresPorFactor[$factor][$codigo] = $sf;
}
$formAction = function_exists('ruta_url') ? ruta_url('valuatoria-avaluo-posesion-guardar-borrador') : '#';
$schemaActualJson = json_encode(['factores' => $factores, 'subfactores' => $subfactores], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
$introVariablesDefault = 'Las variables explicativas son los factores que permiten comprender por que una tuacion posesoria puede tener mayor o menor reconocimiento economico. En este modulo se identifican, definen y delimitan dichas variables. La ponderacion de cada variable no se realiza en esta etapa, sino posteriormente mediante matrices de comparacion pareada bajo el Metodo Analitico Jerarquico - AHP.';
$criteriosVariablesDefault = [
  ['criterio' => 'Pertinencia', 'pregunta' => 'La variable realmente afecta el valor economico de la posesion?'],
  ['criterio' => 'Observabilidad', 'pregunta' => 'Puede verificarse mediante documentos, visita, entrevista o evidencia?'],
  ['criterio' => 'Independencia', 'pregunta' => 'No repite otra variable ya incluida?'],
  ['criterio' => 'Medicion', 'pregunta' => 'Puede calificarse de forma ordenada?'],
  ['criterio' => 'Impacto', 'pregunta' => 'Fortalece o debilita la posesion?'],
  ['criterio' => 'Soporte tecnico/juridico', 'pregunta' => 'Puede justificarse en el informe pericial?'],
];
$introSubfactoresDefault = 'Los subfactores explicativos permiten descomponer cada factor principal en elementos mas especificos, observables y calificables. Su finalidad es precisar que aspectos concretos seran evaluados dentro de cada factor. En esta etapa no se asignan pesos; la importancia relativa de los subfactores sera determinada posteriormente mediante el Metodo Analitico Jerarquico - AHP.';
$criteriosSubfactoresDefault = [
  ['criterio' => 'Relacion con el factor', 'pregunta' => 'El subfactor pertenece realmente al factor principal?'],
  ['criterio' => 'Claridad', 'pregunta' => 'El subfactor se entiende facilmente?'],
  ['criterio' => 'Observabilidad', 'pregunta' => 'Puede verificarse con evidencia?'],
  ['criterio' => 'No duplicidad', 'pregunta' => 'No repite otro subfactor?'],
  ['criterio' => 'Medicion', 'pregunta' => 'Puede calificarse de manera ordenada?'],
  ['criterio' => 'Utilidad pericial', 'pregunta' => 'Ayuda a explicar mejor la afectacion por posesion?'],
];

$decodeJsonArray = static function ($raw): array {
  if (!is_string($raw)) return [];
  $raw = trim($raw);
  if ($raw === '') return [];
  $parsed = json_decode($raw, true);
  return is_array($parsed) ? $parsed : [];
};

$jsonEncodeSafe = static function ($data): string {
  $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  if (is_string($json)) {
    $json = str_replace(['</script', '<script'], ['<\/script', '<script'], $json);
  }
  return $json;
};

$variablesModeloSeed = $decodeJsonArray($borrador['variables_modelo_json'] ?? null);
if ($variablesModeloSeed === []) $variablesModeloSeed = is_array($variablesBaseDefault ?? null) ? $variablesBaseDefault : [];
$subfactoresModeloSeed = $decodeJsonArray($borrador['subfactores_modelo_json'] ?? null);
if ($subfactoresModeloSeed === []) $subfactoresModeloSeed = is_array($subfactoresBaseDefault ?? null) ? $subfactoresBaseDefault : [];

usort($variablesModeloSeed, static function ($a, $b): int {
  $oa = (int)($a['orden_importancia'] ?? 999);
  $ob = (int)($b['orden_importancia'] ?? 999);
  if ($oa === $ob) {
    $ca = (string)($a['codigo_variable'] ?? '');
    $cb = (string)($b['codigo_variable'] ?? '');
    return strcmp($ca, $cb);
  }
  return $oa <=> $ob;
});
$evaluadoresModeloSeed = $decodeJsonArray($borrador['evaluadores_json'] ?? null);

$factorNamesByCodePhp = [];
$factorDefsPhp = [];
foreach ($factores as $fc => $fd) {
  $factorNamesByCodePhp[(string)$fc] = (string)($fd['nombre'] ?? $fc);
  $factorDefsPhp[(string)$fc] = [
    'nombre' => (string)($fd['nombre'] ?? $fc),
    'definicion' => (string)($fd['definicion'] ?? ''),
    'alcance_incluye' => (string)($fd['alcance_incluye'] ?? ''),
    'alcance_no_incluye' => (string)($fd['alcance_no_incluye'] ?? ''),
    'lectura_tecnica' => (string)($fd['lectura_tecnica'] ?? ''),
    'evidencia_requerida' => (string)($fd['evidencia_requerida'] ?? ''),
    'metodo_observacion' => (string)($fd['metodo_observacion'] ?? ''),
    'limitaciones' => (string)($fd['limitaciones'] ?? ''),
    'naturaleza' => (string)($fd['naturaleza'] ?? 'Directa'),
    'prioridad' => (string)($fd['prioridad'] ?? 'Medio'),
  ];
}
if ($factorNamesByCodePhp === []) {
  foreach ($variablesModeloSeed as $v) {
    $fc = (string)($v['codigo_variable'] ?? '');
    if ($fc === '') continue;
    $factorNamesByCodePhp[$fc] = (string)($v['nombre_variable'] ?? $fc);
    $factorDefsPhp[$fc] = [
      'nombre' => (string)($v['nombre_variable'] ?? $fc),
      'definicion' => (string)($v['definicion_variable'] ?? ''),
      'alcance_incluye' => (string)($v['alcance_incluye'] ?? ''),
      'alcance_no_incluye' => (string)($v['alcance_no_incluye'] ?? ''),
      'lectura_tecnica' => (string)($v['lectura_tecnica'] ?? ''),
      'evidencia_requerida' => (string)($v['evidencia_requerida'] ?? ''),
      'metodo_observacion' => (string)($v['metodo_observacion'] ?? ''),
      'limitaciones' => (string)($v['limitaciones_variable'] ?? ''),
      'naturaleza' => (string)($v['naturaleza_variable'] ?? 'Directa'),
      'prioridad' => (string)($v['prioridad'] ?? 'Medio'),
    ];
  }
}

$variablesActivasSeed = array_values(array_filter($variablesModeloSeed, static function ($v): bool {
  return strtoupper((string)($v['variable_activa'] ?? 'SI')) === 'SI';
}));
$factoresActivosSeedMap = [];
foreach ($variablesActivasSeed as $v) {
  $fc = strtoupper(trim((string)($v['codigo_variable'] ?? '')));
  if ($fc !== '') $factoresActivosSeedMap[$fc] = true;
}
$subfactoresActivosSeed = array_values(array_filter($subfactoresModeloSeed, static function ($s): bool {
  return strtoupper((string)($s['subfactor_activo'] ?? 'SI')) === 'SI';
}));
$subfactoresVisiblesSeed = array_values(array_filter($subfactoresActivosSeed, static function ($s) use ($factoresActivosSeedMap): bool {
  $fc = strtoupper(trim((string)($s['codigo_factor_padre'] ?? $s['codigo_variable_padre'] ?? '')));
  return $fc !== '' && isset($factoresActivosSeedMap[$fc]);
}));
$subfactoresActivosPorFactor = [];
foreach ($subfactoresActivosSeed as $s) {
  $fc = strtoupper((string)($s['codigo_factor_padre'] ?? ''));
  if ($fc === '') continue;
  $subfactoresActivosPorFactor[$fc] = ($subfactoresActivosPorFactor[$fc] ?? 0) + 1;
}

$checklistDocumentalSeed = $decodeJsonArray($borradorAvaluoPosesion['vc_checklist_documental_json'] ?? null);
$peritosResponsablesSeed = $decodeJsonArray($borradorAvaluoPosesion['peritos_responsables_json'] ?? null);
if (!is_array($peritosResponsablesSeed)) $peritosResponsablesSeed = [];
if (!count($peritosResponsablesSeed)) {
  $adminNombre = trim((string)($usuarioActual['nombre'] ?? ''));
  $adminRaa = trim((string)($usuarioActual['raa'] ?? ''));
  $peritosResponsablesSeed[] = [
    'nombre' => $adminNombre,
    'profesion' => '',
    'celular' => '',
    'raa' => $adminRaa,
    'email' => '',
  ];
}
?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  .avp-card {
    background: #fff;
    border: 1px solid #dbe4f0;
    border-radius: 16px;
    padding: 18px;
    margin-bottom: 14px
  }

  .avp-title {
    font-size: 2rem;
    font-weight: 800;
    color: #0b1220;
    margin: 0 0 5px
  }

  .avp-sub {
    margin: 0;
    color: #243447;
    font-weight: 500
  }

  .avp-module-title {
    margin: 10px 0 0;
    color: #0f172a;
    font-size: 1.85rem;
    font-weight: 800
  }

  .avp-card,
  .avp-card * {
    font-family: "Segoe UI", Tahoma, Arial, sans-serif
  }

  .avp-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    padding: 8px;
    background: linear-gradient(180deg, #f3f7ff, #ffffff);
    border: 1px solid #dbe4f0;
    border-radius: 12px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .04)
  }

  .avp-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: 1px solid #c9d4e5;
    background: #ffffff;
    color: #1f3a68;
    border-radius: 999px;
    padding: 5px 12px 5px 5px;
    font-weight: 600;
    font-size: .85rem;
    cursor: pointer;
    transition: all .2s ease;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    letter-spacing: .01em;
    white-space: nowrap;
    line-height: 1.1
  }

  .avp-tab .avp-tab-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 0 6px;
    border-radius: 50%;
    background: #e8efff;
    color: #1d4ed8;
    font-weight: 800;
    font-size: .78rem;
    transition: all .2s ease
  }

  .avp-tab:hover {
    border-color: #94b3e4;
    background: #f1f6ff;
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(29, 78, 216, .10)
  }

  .avp-tab:hover .avp-tab-num {
    background: #d6e4ff;
    color: #163b72
  }

  .avp-tab.active {
    background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
    color: #fff;
    border-color: #1d4ed8;
    box-shadow: 0 6px 16px rgba(29, 78, 216, .30);
    transform: translateY(-1px)
  }

  .avp-tab.active .avp-tab-num {
    background: rgba(255, 255, 255, .22);
    color: #fff
  }

  .avp-subtabs {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    margin-bottom: 10px;
    padding: 6px;
    background: #f8fbff;
    border: 1px solid #e3eaf5;
    border-radius: 10px
  }

  .avp-subtab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: 1px solid #c9d4e5;
    background: #ffffff;
    color: #1f3a68;
    border-radius: 999px;
    padding: 5px 11px;
    font-weight: 600;
    font-size: .82rem;
    cursor: pointer;
    transition: all .18s ease;
    white-space: nowrap;
    line-height: 1.1
  }

  .avp-subtab:hover {
    border-color: #94b3e4;
    background: #eef4ff
  }

  .avp-subtab.active {
    background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
    color: #fff;
    border-color: #2563eb;
    box-shadow: 0 4px 10px rgba(37, 99, 235, .25)
  }

  @media (max-width:768px) {
    .avp-tab {
      font-size: .8rem;
      padding: 4px 10px 4px 4px;
      gap: 5px
    }

    .avp-tab .avp-tab-num {
      min-width: 20px;
      height: 20px;
      font-size: .72rem;
      padding: 0 5px
    }

    .avp-tabs {
      padding: 6px;
      gap: 5px
    }
  }

  .avp-subsheet {
    display: none
  }

  .avp-subsheet.active {
    display: block;
    animation: avpFadeIn .25s ease
  }

  .avp-sheet {
    display: none
  }

  .avp-sheet.active {
    display: block
  }

  @keyframes avpFadeIn {
    from {
      opacity: 0;
      transform: translateY(6px)
    }

    to {
      opacity: 1;
      transform: translateY(0)
    }
  }

  .avp-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px
  }

  .avp-field label {
    display: block;
    font-weight: 800;
    color: #1f2f46;
    margin-bottom: 5px
  }

  .avp-field input,
  .avp-field select,
  .avp-field textarea {
    width: 100%;
    border: 1px solid #b5c3d8;
    border-radius: 10px;
    padding: 11px 12px;
    color: #111827;
    font-weight: 600
  }

  .avp-note {
    display: flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #fff8e8 0%, #fffaf0 100%);
    border: 1px solid #f5dc9d;
    border-left: 4px solid #f59e0b;
    border-radius: 10px;
    padding: 12px 16px;
    color: #7a4b00;
    margin: 12px 0;
    box-shadow: 0 2px 4px rgba(245, 158, 11, .06);
    font-weight: 500
  }

  .avp-note .avp-note-icon {
    flex: 0 0 32px;
    height: 32px;
    border-radius: 50%;
    background: #fffbeb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #b45309;
    font-size: 1.05rem
  }

  .avp-note .avp-note-text {
    flex: 1;
    line-height: 1.45
  }

  .avp-help {
    background: #f8fbff;
    border: 1px solid #cfe0f7;
    border-radius: 10px;
    padding: 10px;
    color: #1f2f46
  }

  .avp-accordion details {
    background: #f8fbff;
    border: 1px solid #cfe0f7;
    border-radius: 10px;
    padding: 8px 10px;
    color: #1f2f46;
    margin-bottom: 8px
  }

  .avp-accordion summary {
    cursor: pointer;
    font-weight: 800
  }

  .avp-accordion .acc-body {
    margin-top: 6px
  }

  .avp-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 18px 0 12px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e3eaf5
  }

  .avp-section-title h4 {
    margin: 0 !important;
    font-size: 1.15rem !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    letter-spacing: .01em
  }

  .avp-section-title .avp-section-num {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 10px;
    border-radius: 8px;
    background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
    color: #fff;
    font-weight: 800;
    font-size: .85rem;
    box-shadow: 0 2px 6px rgba(29, 78, 216, .20)
  }

  .avp-table-wrap {
    overflow: auto;
    border: 1px solid #dbe4f0;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .05)
  }

  .avp-table {
    width: 100%;
    min-width: 1100px;
    border-collapse: separate;
    border-spacing: 0
  }

  .avp-table th,
  .avp-table td {
    border-bottom: 1px solid #edf2f9;
    padding: 12px 14px;
    vertical-align: top;
    text-align: left;
    line-height: 1.5
  }

  .avp-table th {
    background: linear-gradient(180deg, #f4f8ff, #eaf1fc);
    font-weight: 800;
    color: #0f172a;
    font-size: .88rem;
    text-transform: uppercase;
    letter-spacing: .04em;
    border-bottom: 2px solid #c9d4e5;
    position: sticky;
    top: 0;
    z-index: 1
  }

  .avp-table tbody tr {
    transition: background .15s ease
  }

  .avp-table tbody tr:nth-child(even) td {
    background: #fafcff
  }

  .avp-table tbody tr:hover td {
    background: #eef4ff
  }

  .avp-table tbody tr:last-child td {
    border-bottom: 0
  }

  .avp-table td strong {
    color: #1d4ed8
  }

  .avp-row-focus td {
    background: #fff7cc !important
  }

  .avp-actions-bar {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    align-items: center;
    margin-top: 16px;
    padding: 12px 16px;
    background: linear-gradient(180deg, #fbfdff, #f4f8ff);
    border: 1px solid #dbe4f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, .04)
  }

  .avp-actions-bar .btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    border-radius: 8px;
    padding: .4rem 1rem;
    transition: all .18s ease;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .06)
  }

  .avp-actions-bar .btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(15, 23, 42, .10)
  }

  .avp-actions-bar .btn-success {
    background: linear-gradient(135deg, #15803d 0%, #16a34a 100%);
    border-color: #15803d
  }

  .avp-actions-bar .btn-primary {
    background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
    border-color: #1d4ed8
  }

  .avp-actions-bar .avp-step-info {
    margin-right: auto;
    font-size: .85rem;
    color: #475569;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 6px
  }

  .avp-actions-bar .avp-step-info i {
    color: #1d4ed8
  }

  .avp-table-wrap textarea {
    border: 1px solid #dbe4f0;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: .95rem;
    font-weight: 500;
    color: #1f2937;
    background: #fff;
    line-height: 1.45;
    transition: border-color .15s ease, box-shadow .15s ease;
    min-height: 68px
  }

  .avp-table-wrap textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 .15rem rgba(37, 99, 235, .15);
    outline: 0
  }

  .avp-card.avp-step-card {
    padding: 16px;
    border-radius: 16px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, .04)
  }

  .swal2-popup {
    border-radius: 14px !important;
    font-family: "Segoe UI", Tahoma, Arial, sans-serif !important
  }

  .swal2-popup .swal2-title {
    font-size: 1.25rem !important;
    font-weight: 800 !important;
    color: #0f172a !important
  }

  .swal2-popup .swal2-html-container {
    font-size: .95rem !important;
    color: #334155 !important
  }

  .swal2-popup .swal2-actions {
    gap: 10px !important
  }

  .swal2-popup .swal2-confirm,
  .swal2-popup .swal2-cancel {
    border-radius: 8px !important;
    font-weight: 600 !important;
    padding: .45rem 1.1rem !important;
    box-shadow: 0 1px 3px rgba(15, 23, 42, .08) !important
  }

  .swal2-toast {
    border-radius: 10px !important;
    font-family: "Segoe UI", Tahoma, Arial, sans-serif !important
  }

  .h9-focus-select {
    outline: 2px solid #dc2626;
    background: #fff1f2
  }

  .avp-table tr.eval-row {
    cursor: pointer
  }

  .avp-table tr.eval-row.is-selected td {
    background: #e8f0ff
  }

  .avp-chip {
    display: inline-flex;
    padding: 4px 9px;
    border-radius: 999px;
    font-weight: 800
  }

  .avp-chip-a {
    background: #fee2e2;
    color: #991b1b
  }

  .avp-chip-b {
    background: #fef3c7;
    color: #92400e
  }

  .avp-chip-c {
    background: #dcfce7;
    color: #166534
  }

  .avp-chip.avp-ok {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac
  }

  .avp-chip.avp-warn {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fcd34d
  }

  .avp-chip.avp-bad {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5
  }

  .h9-kpi-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 6px;
    margin-top: 8px;
    align-items: start
  }

  .h9-kpi {
    border: 1px solid #dbe4f0;
    border-radius: 8px;
    padding: 6px 8px;
    background: #fff;
    min-height: unset
  }

  .h9-kpi .k {
    font-size: .78rem;
    color: #64748b;
    font-weight: 700
  }

  .h9-kpi .v {
    font-size: .95rem;
    font-weight: 800;
    color: #0f172a
  }

  .h9-sugerencias {
    margin-top: 8px;
    border: 1px solid #dbe4f0;
    border-radius: 10px;
    overflow: hidden
  }

  .h9-sugerencias table {
    width: 100%;
    border-collapse: collapse
  }

  .h9-sugerencias th,
  .h9-sugerencias td {
    border: 1px solid #e4ebf5;
    padding: 7px 8px;
    vertical-align: top
  }

  .h9-sugerencias th {
    background: #f8fafc
  }

  .h9-perito-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    background: #f8fbff;
    border: 1px solid #cfe0f7;
    border-radius: 10px;
    padding: 10px
  }

  .h9-perito-banner .k {
    font-size: .78rem;
    color: #64748b;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .02em
  }

  .h9-perito-banner .v {
    font-size: 1rem;
    color: #0f172a;
    font-weight: 800
  }

  .h9-pairs-group {
    border: 1px solid #dbe4f0;
    border-radius: 10px;
    margin-bottom: 8px;
    overflow: hidden
  }

  .h9-pairs-group summary {
    cursor: pointer;
    background: #f8fafc;
    padding: 8px 10px;
    font-weight: 800;
    color: #1f2f46
  }

  .h9-pairs-group .body {
    padding: 8px
  }

  .h9-perito-toprow {
    background: #fff8e8;
    border: 1px solid #f5dc9d;
    border-radius: 12px;
    padding: 8px 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap
  }

  .h9-perito-toprow .label {
    font-size: .82rem;
    color: #7a4b00;
    font-weight: 800;
    white-space: nowrap
  }

  .h9-perito-toprow .h9-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap
  }

  .h9-perito-toprow .avp-subtab {
    background: #fff;
    border-color: #f5dc9d
  }

  .h9-perito-toprow .avp-subtab.active {
    background: #15803d;
    border-color: #15803d;
    color: #fff
  }

  .h9-lite-hide {
    display: none !important
  }

  .h9-dual-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px
  }

  .avp-guide {
    margin-top: 10px;
    border: 1px solid #dbe4f0;
    border-radius: 10px;
    overflow: hidden
  }

  .avp-guide table {
    width: 100%;
    border-collapse: collapse
  }

  .avp-guide th,
  .avp-guide td {
    border: 1px solid #e4ebf5;
    padding: 8px
  }

  .avp-kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 10px
  }

  .avp-kpi {
    background: #f8fbff;
    border: 1px solid #dbe4f0;
    border-radius: 10px;
    padding: 8px
  }

  .avp-kpi .k {
    display: block;
    font-size: .78rem;
    color: #475569;
    font-weight: 700
  }

  .avp-kpi .v {
    display: block;
    font-size: 1rem;
    color: #0f172a;
    font-weight: 800
  }

  .avp-ok {
    color: #166534;
    font-weight: 700
  }

  .avp-warn {
    color: #b45309;
    font-weight: 700
  }

  .avp-bad {
    color: #991b1b;
    font-weight: 700
  }

  .avp-final-report {
    background: #fff;
    border: 1px solid #dbe4f0;
    border-radius: 14px;
    padding: 18px;
    color: #1f2937;
    line-height: 1.55
  }

  .avp-final-report h1 {
    font-size: 1.7rem;
    margin: 0 0 6px;
    color: #0f172a
  }

  .avp-final-report h2 {
    font-size: 1.15rem;
    margin: 20px 0 8px;
    color: #1d4ed8;
    border-bottom: 1px solid #dbe4f0;
    padding-bottom: 6px
  }

  .avp-final-report h3 {
    font-size: 1rem;
    margin: 14px 0 6px;
    color: #0f172a
  }

  .avp-final-report p {
    margin: 0 0 9px
  }

  .avp-final-report table {
    width: 100%;
    border-collapse: collapse;
    margin: 8px 0 14px;
    font-size: .88rem
  }

  .avp-final-report th,
  .avp-final-report td {
    border: 1px solid #dbe4f0;
    padding: 7px 8px;
    vertical-align: top
  }

  .avp-final-report th {
    background: #f4f8ff;
    color: #0f172a
  }

  .avp-final-report .muted {
    color: #64748b
  }

  .avp-final-report .pending {
    color: #b45309;
    font-weight: 700
  }

  .avp-final-report .report-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin: 12px 0
  }

  .avp-final-report .report-kpi {
    border: 1px solid #dbe4f0;
    background: #f8fbff;
    border-radius: 10px;
    padding: 10px
  }

  .avp-final-report .report-kpi span {
    display: block;
    font-size: .76rem;
    color: #64748b;
    font-weight: 700;
    text-transform: uppercase
  }

  .avp-final-report .report-kpi strong {
    display: block;
    font-size: 1.05rem;
    color: #0f172a
  }

  .avp-mini {
    font-size: .84rem;
    color: #475569
  }

  .avp-schema-status {
    margin-top: 8px;
    font-size: .9rem
  }

  .avp-locked {
    opacity: .6;
    pointer-events: none
  }

  .ahp-readonly {
    background: #f8fafc
  }

  .ahp-editable-cell {
    display: block;
    min-height: 110px;
    white-space: pre-wrap;
    line-height: 1.35;
    padding: 8px;
    border: 1px solid #dbe4f0;
    border-radius: 8px;
    background: #fff
  }

  #s0 textarea {
    width: 100%;
    min-height: 96px;
    line-height: 1.4;
    resize: vertical;
    border: 1px solid #b5c3d8;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 1rem;
    font-weight: 600;
    color: #111827;
    box-sizing: border-box
  }

  #s0 .avp-table td textarea {
    display: block;
    width: 100% !important;
    min-width: 100%;
    max-width: 100%;
    box-sizing: border-box
  }

  #s6 textarea {
    width: 100%;
    min-height: 68px;
    line-height: 1.35;
    resize: vertical;
    border: 1px solid #b5c3d8;
    border-radius: 8px;
    padding: 9px 10px;
    font-size: 0.98rem;
    font-weight: 600;
    color: #111827;
    box-sizing: border-box
  }

  #s6 .avp-table td textarea {
    display: block;
    width: 100% !important;
    min-width: 100%;
    max-width: 100%;
    box-sizing: border-box
  }

  #s7 textarea {
    width: 100%;
    min-height: 84px;
    line-height: 1.4;
    resize: vertical;
    border: 1px solid #b5c3d8;
    border-radius: 8px;
    padding: 10px 11px;
    font-size: 0.98rem;
    font-weight: 600;
    color: #111827;
    box-sizing: border-box
  }

  #s7_4 textarea {
    min-height: 96px
  }

  #s7 .avp-table td textarea {
    display: block;
    width: 100% !important;
    min-width: 100%;
    max-width: 100%;
    box-sizing: border-box
  }

  #s8 textarea {
    width: 100%;
    min-height: 92px;
    line-height: 1.45;
    resize: vertical;
    border: 1px solid #b5c3d8;
    border-radius: 8px;
    padding: 10px 11px;
    font-size: 0.99rem;
    font-weight: 600;
    color: #111827;
    box-sizing: border-box
  }

  #s8 .avp-table td textarea {
    display: block;
    width: 100% !important;
    min-width: 100%;
    max-width: 100%;
    box-sizing: border-box
  }

  #s8_1 textarea,
  #s8_8 textarea {
    min-height: 148px
  }

  #s7,
  #s8,
  #s9,
  #s2 {
    display: none
  }

  #s1 {
    display: none
  }

  #s1.avp-sheet.active {
    display: block
  }

  #s6,
  #s6.avp-sheet {
    display: none
  }

  #s6.avp-sheet.active {
    display: block
  }

  #s0>h3 {
    display: none
  }

  #s0>.avp-subtabs {
    display: none
  }

  @media (max-width:1100px) {

    .avp-grid,
    .avp-kpi-grid {
      grid-template-columns: 1fr
    }
  }

  @media (max-width:1500px) {
    #h9_resumen_matrices {
      grid-template-columns: 1fr !important
    }

    .h9-dual-grid {
      grid-template-columns: 1fr !important
    }
  }
</style>

<div class="avp-card">
  <h1 class="avp-title"><?= e($tituloVista) ?></h1>
  <p class="avp-sub">Modelo tecnico multicriterio AHP para ponderar variables cualitativas, obtener un coeficiente de afectacion posesoria y aplicarlo al valor urbano adoptado.</p>
  <h2 class="avp-module-title">Proceso Analitico Jerarquico (AHP)</h2>
</div>
<div class="avp-card">
  <div class="avp-tabs">
    <button type="button" class="avp-tab" data-sheet="s0" data-subsheet="s0_1"><span class="avp-tab-num">1</span>Esquema Jerarquico</button>
    <button type="button" class="avp-tab" data-sheet="s0" data-subsheet="s0_2"><span class="avp-tab-num">2</span>Fundamentos</button>
    <button type="button" class="avp-tab" data-sheet="s0" data-subsheet="s0_formula"><span class="avp-tab-num">3</span>Formulas del Modelo</button>
    <button type="button" class="avp-tab" data-sheet="s0" data-subsheet="s0_3"><span class="avp-tab-num">4</span>Paso a Paso - Definiciones</button>
    <button type="button" class="avp-tab" data-sheet="s0" data-subsheet="s0_4"><span class="avp-tab-num">5</span>Ponderacion de las Variables Explicativas</button>
    <button type="button" class="avp-tab" data-sheet="s6" data-vc-tab="" onclick="if(window.avpShowS6){window.avpShowS6();}"><span class="avp-tab-num">6</span>Contexto Valuatorio</button>
    <button type="button" class="avp-tab" data-sheet="svc" data-vc-tab="tab_factores"><span class="avp-tab-num">7</span>Factores</button>
    <button type="button" class="avp-tab" data-sheet="svc" data-vc-tab="tab_subfactores"><span class="avp-tab-num">8</span>Sub Factores</button>
    <button type="button" class="avp-tab" data-sheet="svc" data-vc-tab="tab_cal_final"><span class="avp-tab-num">9</span>Calificaciones</button>
    <button type="button" class="avp-tab" data-sheet="s10"><span class="avp-tab-num">10</span>Informes</button>
  </div>
  <section id="s0" class="avp-sheet active">
    <div class="avp-subtabs">
      <button type="button" class="avp-subtab active" data-subsheet="s0_1">1- Esquema Jerarquico</button>
      <button type="button" class="avp-subtab" data-subsheet="s0_2">2- Fundamentos</button>
      <button type="button" class="avp-subtab" data-subsheet="s0_formula">3- Formulas del Modelo</button>
      <button type="button" class="avp-subtab" data-subsheet="s0_3">4- Paso a Paso - Definiciones</button>
      <button type="button" class="avp-subtab" data-subsheet="s0_4">5- Ponderacion de las Variables Explicativas</button>
    </div>
    <div class="avp-note"><span class="avp-note-icon"><i class="bi bi-lightbulb-fill"></i></span><span class="avp-note-text"><strong>Marco teorico:</strong> adaptacion explicita de la valoracion multicriterio de <a href="https://riunet.upv.es/bitstreams/e99b73c2-4115-4037-a948-5df64cfef307/download" target="_blank" rel="noopener noreferrer">Aznar y Guijarro</a> mediante la <a href="https://www.sciencedirect.com/science/article/pii/0038012186900431/pdf" target="_blank" rel="noopener noreferrer">medicion absoluta de Saaty</a>. El coeficiente adoptado pertenece a esta metodologia del encargo; no se presenta como una formula prescrita por la normativa colombiana.</span></div>

    <div id="s0_1" class="avp-subsheet active">
      <div class="avp-card avp-step-card">
        <div class="avp-section-title"><span class="avp-section-num">1</span>
          <h4>Esquema Jerarquico</h4>
        </div>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1050px">
            <thead>
              <tr>
                <th style="width:220px">Bloque</th>
                <th>Definiciones</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>PASO 1</strong> - a</td>
                <td>Planteamiento del problema.</td>
              </tr>
              <tr>
                <td><strong>PASO 1</strong> - b</td>
                <td>Verificacion de comparables posesorios. Si no existen datos suficientes, se documenta la escasez de mercado y se aplica medicion absoluta AHP.</td>
              </tr>
              <tr>
                <td><strong>PASO 1</strong> - c</td>
                <td>Definicion de las variables explicativas.</td>
              </tr>

              <tr>
                <td><strong>PASO 2</strong> - a</td>
                <td>Todas las variables son explicativas del tema investigado, pero no todas tienen la misma importancia.</td>
              </tr>
              <tr>
                <td><strong>PASO 2</strong> - b</td>
                <td>Para determinar el peso de cada variable explicativa se construye la matriz de comparacion pareada.</td>
              </tr>
              <tr>
                <td><strong>PASO 2</strong> - c</td>
                <td>Se verifica la consistencia de la matriz.</td>
              </tr>
              <tr>
                <td><strong>PASO 2</strong> - d</td>
                <td>El vector propio indica el peso de cada variable.</td>
              </tr>

              <tr>
                <td><strong>PASO 3</strong> - a</td>
                <td>Para cada subfactor, los consultores emiten un porcentaje de incidencia directa y el sistema calcula su promedio aritmetico.</td>
              </tr>
              <tr>
                <td><strong>PASO 3</strong> - b</td>
                <td>El perito responsable registra el grado realmente observado y lo sustenta con evidencia, fuente y justificacion.</td>
              </tr>

              <tr>
                <td><strong>PASO 4</strong> - a</td>
                <td>Se obtiene una matriz columna que indica la ponderacion (peso) de las variables explicativas.</td>
              </tr>
              <tr>
                <td><strong>PASO 4</strong> - b</td>
                <td>Se obtiene el peso global Neutral de cada subfactor y se conserva como base inmodificable del numeral 9.</td>
              </tr>

              <tr>
                <td><strong>PASO 5</strong> - a</td>
                <td>Suma ponderada: combina el peso global Neutral, la incidencia promedio consultada y el grado observado sustentado.</td>
              </tr>

              <tr>
                <td><strong>PASO 6</strong> - a</td>
                <td>Cuando existen comparables posesorios suficientes puede calcularse el ratio clasico de valoracion. En su ausencia, el modelo principal usa medicion absoluta AHP.</td>
              </tr>
              <tr>
                <td><strong>PASO 6</strong> - formula</td>
                <td><strong>C = SUMA(peso global Neutral x incidencia promedio consultada x grado observado)</strong>.</td>
              </tr>

              <tr>
                <td><strong>PASO 7</strong> - a</td>
                <td>Valor resultante = valor urbano digitado y sustentado x coeficiente de afectacion C.</td>
              </tr>
              <tr>
                <td><strong>PASO 8</strong> - a</td>
                <td>Resultado final: coeficiente de afectacion, complemento no afectado y valor resultante, con trazabilidad de evidencia y version.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="avp-actions-bar">
          <span class="avp-step-info"><i class="bi bi-flag-fill"></i> Paso 1 de 5</span>
          <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Guardar</button>
          <button type="button" class="btn btn-primary js-next-subsheet" data-next="s0_2" data-step-name="2. Fundamentos"><i class="bi bi-arrow-right-circle"></i> Guardar y continuar</button>
        </div>
      </div>
    </div>

    <div id="s0_2" class="avp-subsheet">
      <div class="avp-card avp-step-card">
        <div class="avp-section-title"><span class="avp-section-num">2</span>
          <h4>Fundamentos</h4>
        </div>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1100px">
            <thead>
              <tr>
                <th style="width:180px">Valor</th>
                <th style="width:320px">Definicion</th>
                <th>Comentarios</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>1</strong></td>
                <td>Igual importancia</td>
                <td>El criterio A es igual de importante que el criterio B.</td>
              </tr>
              <tr>
                <td><strong>3</strong></td>
                <td>Importancia moderada</td>
                <td>La experiencia y el juicio favorecen ligeramente al criterio A sobre el B.</td>
              </tr>
              <tr>
                <td><strong>5</strong></td>
                <td>Importancia grande</td>
                <td>La experiencia y el juicio favorecen fuertemente al criterio A sobre el B.</td>
              </tr>
              <tr>
                <td><strong>7</strong></td>
                <td>Importancia muy grande</td>
                <td>El criterio A es mucho mas importante que el criterio B.</td>
              </tr>
              <tr>
                <td><strong>9</strong></td>
                <td>Importancia extrema</td>
                <td>La mayor importancia del criterio A sobre el B esta fuera de toda duda.</td>
              </tr>
              <tr>
                <td><strong>2,4,6,8</strong></td>
                <td>Valores intermedios</td>
                <td>Valores intermedios entre los anteriores, cuando es necesario matizar.</td>
              </tr>
              <tr>
                <td><strong>Reciprocos de lo anterior</strong></td>
                <td>Reciprocos de lo anterior</td>
                <td>Si el criterio A es de importancia grande frente al criterio B las notaciones seran las siguientes.</td>
              </tr>
              <tr>
                <td><strong>Reciprocidad</strong></td>
                <td>Reciprocidad</td>
                <td>La reciprocidad significa que toda comparacion debe tener su comparacion inversa. Si al comparar dos criterios dices que: el criterio A es 5 veces mas importante que el criterio B, entonces obligatoriamente debe cumplirse que: el criterio B vale 1/5 frente al criterio A. Y en la diagonal principal siempre debe ir 1, porque cada criterio comparado consigo mismo tiene igual importancia.</td>
              </tr>
              <tr>
                <td><strong>Homogeneidad</strong></td>
                <td>Homogeneidad</td>
                <td>Significa que los elementos comparados deben pertenecer al mismo nivel jerarquico y ser razonablemente comparables entre si. Es decir, no se debe comparar cualquier cosa con cualquier cosa. En AHP, los criterios deben estar dentro de una misma categoria logica.</td>
              </tr>
              <tr>
                <td><strong>Consistencia</strong></td>
                <td>Consistencia</td>
                <td>La consistencia mide si los juicios del analista son logicos entre si. No basta con llenar la matriz. La matriz debe tener coherencia interna. Ejemplo sencillo: si dices que A es mas importante que B con valor de 3, B es mas importante que C con valor de 2, entonces, de forma logica, A deberia ser aproximadamente mas importante que C en 3x2=6. Si despues dices que A frente a C vale 1/2, hay una contradiccion. Eso indica inconsistencia. En terminos tecnicos, una matriz perfectamente consistente cumple la transitividad completa. Pero en la practica Saaty acepta cierto margen de inconsistencia, porque los juicios humanos no son perfectos. Se mide mediante el Ratio de Consistencia en funcion del rango de la matriz de acuerdo a la siguiente tabla.</td>
              </tr>
              <tr>
                <td><strong>Rango de la matriz: 3</strong></td>
                <td>Ratio de Consistencia para otros analisis</td>
                <td><strong>&lt; 5%</strong></td>
              </tr>
              <tr>
                <td><strong>Rango de la matriz: 4</strong></td>
                <td>Ratio de Consistencia para otros analisis</td>
                <td><strong>&lt; 9%</strong></td>
              </tr>
              <tr>
                <td><strong>Rango de la matriz: 5 o mayor</strong></td>
                <td>Ratio de Consistencia para otros analisis</td>
                <td><strong>&lt; 10%</strong></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="avp-card avp-step-card" style="margin-top:14px">
        <div class="avp-section-title"><span class="avp-section-num"><i class="bi bi-gear-fill"></i></span>
          <h4>Componentes tecnicos del AHP</h4>
        </div>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1250px">
            <thead>
              <tr>
                <th style="width:260px">Componente</th>
                <th style="width:520px">Definicion sencilla (editable)</th>
                <th>Funcion dentro del modelo (editable)</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>Variable explicativa</strong></td>
                <td><textarea name="ahp_comp_def_1">Es cada factor o subfactor que ayuda a explicar la fortaleza, debilidad, riesgo o valor economico de la posesion.</textarea></td>
                <td><textarea name="ahp_comp_fun_1">Sirve como criterio de analisis para construir el coeficiente posesorio.</textarea></td>
              </tr>
              <tr>
                <td><strong>Matriz de comparacion pareada</strong></td>
                <td><textarea name="ahp_comp_def_2">Es una tabla donde cada variable se compara frente a las demas para determinar cual tiene mayor importancia relativa.</textarea></td>
                <td><textarea name="ahp_comp_fun_2">Permite ordenar tecnicamente las variables y asignarles peso dentro del modelo.</textarea></td>
              </tr>
              <tr>
                <td><strong>Escala fundamental de Saaty</strong></td>
                <td><textarea name="ahp_comp_def_3">Es una escala numerica, normalmente de 1 a 9, que permite expresar que tan importante es una variable frente a otra.</textarea></td>
                <td><textarea name="ahp_comp_fun_3">Sirve para calificar la intensidad de importancia entre dos variables.</textarea></td>
              </tr>
              <tr>
                <td><strong>Reciprocidad</strong></td>
                <td><textarea name="ahp_comp_def_4">Significa que si una variable A es mas importante que una variable B, la comparacion inversa debe reflejar el valor contrario.</textarea></td>
                <td><textarea name="ahp_comp_fun_4">Garantiza que la matriz sea matematica y logicamente coherente.</textarea></td>
              </tr>
              <tr>
                <td><strong>Homogeneidad</strong></td>
                <td><textarea name="ahp_comp_def_5">Significa que las variables comparadas deben pertenecer al mismo nivel de analisis y tener una naturaleza comparable.</textarea></td>
                <td><textarea name="ahp_comp_fun_5">Evita comparar elementos que no deberian estar en la misma matriz.</textarea></td>
              </tr>
              <tr>
                <td><strong>Normalizacion de la matriz</strong></td>
                <td><textarea name="ahp_comp_def_6">Es el procedimiento mediante el cual los valores de la matriz se convierten en proporciones comparables.</textarea></td>
                <td><textarea name="ahp_comp_fun_6">Permite calcular los pesos relativos de cada variable.</textarea></td>
              </tr>
              <tr>
                <td><strong>Vector propio o vector de prioridades</strong></td>
                <td><textarea name="ahp_comp_def_7">Es el resultado que muestra el peso relativo de cada variable dentro del modelo. En terminos practicos, indica cuanto pesa cada variable en porcentaje.</textarea></td>
                <td><textarea name="ahp_comp_fun_7">Define la ponderacion final de cada variable para calcular el coeficiente posesorio.</textarea></td>
              </tr>
              <tr>
                <td><strong>Lambda maximo - lambda_max</strong></td>
                <td><textarea name="ahp_comp_def_8">Es un valor matematico que permite evaluar que tan coherente es la matriz de comparacion.</textarea></td>
                <td><textarea name="ahp_comp_fun_8">Se utiliza para calcular el indice de consistencia.</textarea></td>
              </tr>
              <tr>
                <td><strong>Indice de consistencia - CI o IC</strong></td>
                <td><textarea name="ahp_comp_def_9">Es una medida que indica el nivel de inconsistencia de los juicios realizados en la matriz.</textarea></td>
                <td><textarea name="ahp_comp_fun_9">Permite saber si las comparaciones tienen contradicciones internas.</textarea></td>
              </tr>
              <tr>
                <td><strong>Indice aleatorio - RI o IA</strong></td>
                <td><textarea name="ahp_comp_def_10">Es un valor de referencia definido por Saaty segun el numero de variables comparadas.</textarea></td>
                <td><textarea name="ahp_comp_fun_10">Sirve como parametro para calcular la razon de consistencia.</textarea></td>
              </tr>
              <tr>
                <td><strong>Razon de consistencia - CR o RC</strong></td>
                <td><textarea name="ahp_comp_def_11">Es el indicador que permite determinar si la matriz es aceptablemente consistente.</textarea></td>
                <td><textarea name="ahp_comp_fun_11">Si el resultado es menor o igual al 10%, la matriz se considera aceptable.</textarea></td>
              </tr>
              <tr>
                <td><strong>Peso relativo</strong></td>
                <td><textarea name="ahp_comp_def_12">Es el porcentaje de importancia asignado a cada variable despues de aplicar el AHP.</textarea></td>
                <td><textarea name="ahp_comp_fun_12">Se usa para ponderar las calificaciones de cada factor o subfactor.</textarea></td>
              </tr>
              <tr>
                <td><strong>Coeficiente posesorio</strong></td>
                <td><textarea name="ahp_comp_def_13">Es el resultado ponderado que refleja la fortaleza o debilidad economica, juridica, material y comercial de la posesion.</textarea></td>
                <td><textarea name="ahp_comp_fun_13">Se aplica sobre el valor comercial base para estimar el valor economico atribuible a la posesion.</textarea></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="avp-actions-bar">
        <span class="avp-step-info"><i class="bi bi-flag-fill"></i> Paso 2 de 5</span>
        <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Guardar</button>
        <button type="button" class="btn btn-primary js-next-subsheet" data-next="s0_formula" data-step-name="3. Formulas del Modelo"><i class="bi bi-arrow-right-circle"></i> Guardar y continuar</button>
      </div>
    </div>

    <div id="s0_formula" class="avp-subsheet">
      <div class="avp-card avp-step-card">
        <div class="avp-section-title"><span class="avp-section-num">3</span>
          <h4>Formulas del Modelo</h4>
        </div>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1450px">
            <thead>
              <tr>
                <th style="width:280px">Componente</th>
                <th style="width:230px">Formula</th>
                <th style="width:320px">Para que sirve</th>
                <th style="width:320px">Que persigue</th>
                <th>Como se lee</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>Matriz de comparacion pareada</strong></td>
                <td><textarea name="ahp_formula_1">a_ij</textarea></td>
                <td><textarea name="ahp_serve_1">Comparar un factor frente a otro usando la escala de Saaty.</textarea></td>
                <td><textarea name="ahp_goal_1">Capturar el juicio del analista sobre cual factor tiene mayor importancia relativa.</textarea></td>
                <td><textarea name="ahp_read_1">No se interpreta sola; es la base del calculo del AHP.</textarea></td>
              </tr>
              <tr>
                <td><strong>Reciprocidad</strong></td>
                <td><textarea name="ahp_formula_2">a_ji = 1 / a_ij</textarea></td>
                <td><textarea name="ahp_serve_2">Completar automaticamente la comparacion inversa.</textarea></td>
                <td><textarea name="ahp_goal_2">Mantener coherencia matematica en la matriz.</textarea></td>
                <td><textarea name="ahp_read_2">Si F1/F2 = 2, entonces F2/F1 = 1/2.</textarea></td>
              </tr>
              <tr>
                <td><strong>Matriz normalizada</strong></td>
                <td><textarea name="ahp_formula_3">n_ij = a_ij / SUM(a_ij columna j)</textarea></td>
                <td><textarea name="ahp_serve_3">Convertir la matriz original en proporciones comparables.</textarea></td>
                <td><textarea name="ahp_goal_3">Preparar la matriz para calcular el vector propio o peso relativo.</textarea></td>
                <td><textarea name="ahp_read_3">Sus valores muestran la participacion relativa de cada celda dentro de su columna.</textarea></td>
              </tr>
              <tr>
                <td><strong>Vector propio (o vector de prioridades)</strong></td>
                <td><textarea name="ahp_formula_4">w_i = SUM(n_ij) / n</textarea></td>
                <td><textarea name="ahp_serve_4">Obtener el peso relativo de cada factor.</textarea></td>
                <td><textarea name="ahp_goal_4">Saber cuanto pesa cada factor dentro del modelo.</textarea></td>
                <td><textarea name="ahp_read_4">No tiene umbral. Se interpreta como peso o porcentaje relativo. La suma de todos los pesos debe dar 1,00 o 100%.</textarea></td>
              </tr>
              <tr>
                <td><strong>Vector suma ponderada (AW)</strong></td>
                <td><textarea name="ahp_formula_5">AW_i = SUM(a_ij * w_j)</textarea></td>
                <td><textarea name="ahp_serve_5">Relacionar la matriz original con el vector propio.</textarea></td>
                <td><textarea name="ahp_goal_5">Servir de base para calcular la consistencia de la matriz.</textarea></td>
                <td><textarea name="ahp_read_5">No se interpreta solo; es un paso intermedio para hallar lambda_i.</textarea></td>
              </tr>
              <tr>
                <td><strong>Lambda individual</strong></td>
                <td><textarea name="ahp_formula_6">lambda_i = AW_i / w_i</textarea></td>
                <td><textarea name="ahp_serve_6">Medir la coherencia de cada fila respecto al peso calculado.</textarea></td>
                <td><textarea name="ahp_goal_6">Detectar si una fila se comporta de forma muy distinta a las demas.</textarea></td>
                <td><textarea name="ahp_read_6">Sus valores deben ser relativamente cercanos entre si.</textarea></td>
              </tr>
              <tr>
                <td><strong>Lambda maximo (lambda_max)</strong></td>
                <td><textarea name="ahp_formula_7">lambda_max = SUM(lambda_i) / n</textarea></td>
                <td><textarea name="ahp_serve_7">Medir la coherencia general de la matriz.</textarea></td>
                <td><textarea name="ahp_goal_7">Ver que tan cerca esta la matriz de una consistencia ideal.</textarea></td>
                <td><textarea name="ahp_read_7">Debe estar cerca de n. Si n=4, lambda_max debe estar cerca de 4; si n=6, cerca de 6.</textarea></td>
              </tr>
              <tr>
                <td><strong>Indice de Consistencia (CI o IC)</strong></td>
                <td><textarea name="ahp_formula_8">CI = (lambda_max - n) / (n - 1)</textarea></td>
                <td><textarea name="ahp_serve_8">Medir el nivel de inconsistencia de la matriz.</textarea></td>
                <td><textarea name="ahp_goal_8">Detectar contradicciones en los juicios del analista.</textarea></td>
                <td><textarea name="ahp_read_8">Mientras mas cerca de 0, mejor. Si aumenta, la inconsistencia tambien aumenta.</textarea></td>
              </tr>
              <tr>
                <td><strong>Indice Aleatorio (RI o IA)</strong></td>
                <td><textarea name="ahp_formula_9">Valor tabulado segun n</textarea></td>
                <td><textarea name="ahp_serve_9">Servir de referencia para calcular la razon de consistencia.</textarea></td>
                <td><textarea name="ahp_goal_9">Comparar la inconsistencia observada con una inconsistencia aleatoria.</textarea></td>
                <td><textarea name="ahp_read_9">No se interpreta solo; es una constante de apoyo segun el tamano de la matriz.</textarea></td>
              </tr>
              <tr>
                <td><strong>Razon de Consistencia (CR o RC)</strong></td>
                <td><textarea name="ahp_formula_10">CR = CI / RI</textarea></td>
                <td><textarea name="ahp_serve_10">Verificar si la matriz es aceptable.</textarea></td>
                <td><textarea name="ahp_goal_10">Determinar si los juicios comparativos son suficientemente consistentes.</textarea></td>
                <td><textarea name="ahp_read_10">Si tiene umbral. Si CR <= 0,10, la matriz es consistente. Si CR > 0,10, debe revisarse.</textarea></td>
              </tr>
              <tr>
                <td><strong>Lectura final de consistencia</strong></td>
                <td><textarea name="ahp_formula_11">Comparacion del CR con el umbral</textarea></td>
                <td><textarea name="ahp_serve_11">Emitir una conclusion tecnica sobre la validez de la matriz.</textarea></td>
                <td><textarea name="ahp_goal_11">Aceptar o rechazar la matriz para seguir con el calculo.</textarea></td>
                <td><textarea name="ahp_read_11">CR <= 0,10: matriz consistente. CR > 0,10: revisar comparaciones.</textarea></td>
              </tr>
            </tbody>
          </table>
        </div>

        <h4 style="margin:18px 0 10px;display:flex;align-items:center;gap:8px;font-size:1rem;color:#0f172a"><i class="bi bi-eye-fill" style="color:#1d4ed8"></i> Observaciones claves</h4>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1250px">
            <tbody>
              <tr>
                <td style="width:280px"><strong>1. Sobre el vector propio</strong></td>
                <td><textarea name="ahp_obs_1">El vector propio representa el peso relativo de cada factor dentro del modelo. No se compara contra un umbral; su lectura se hace en terminos de importancia relativa. La suma de todos sus valores debe ser igual a 1,00 o 100%.</textarea></td>
              </tr>
              <tr>
                <td><strong>2. Sobre la razon de consistencia (CR)</strong></td>
                <td><textarea name="ahp_obs_2">La razon de consistencia (CR) indica si los juicios usados en la matriz son coherentes. Si CR <= 0,10, la matriz se considera consistente y puede utilizarse para calcular los pesos. Si CR > 0,10, deben revisarse las comparaciones realizadas.</textarea></td>
              </tr>
              <tr>
                <td><strong>3. Regla pedagogica para el analista</strong></td>
                <td><textarea name="ahp_obs_3">El peso no se asigna directamente; el peso se calcula. Lo que el analista si hace es comparar factores entre si.</textarea></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="avp-actions-bar">
          <span class="avp-step-info"><i class="bi bi-flag-fill"></i> Paso 3 de 5</span>
          <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Guardar</button>
          <button type="button" class="btn btn-primary js-next-subsheet" data-next="s0_3" data-step-name="4. Paso a Paso - Definiciones"><i class="bi bi-arrow-right-circle"></i> Guardar y continuar</button>
        </div>
      </div>
    </div>

    <div id="s0_3" class="avp-subsheet">
      <div class="avp-card avp-step-card">
        <div class="avp-section-title"><span class="avp-section-num">4</span>
          <h4>Paso a Paso - Definiciones</h4>
        </div>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1100px">
            <thead>
              <tr>
                <th style="width:280px">Item</th>
                <th>Definicion (editable)</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>a. El Metodo Analitico Jerarquico - AHP</strong></td>
                <td><textarea name="ahp_paso1_a" rows="4">propuesto por Thomas L. Saaty, es una metodologia de decision multicriterio que permite organizar un problema complejo en niveles jerarquicos, comparar criterios y subcriterios por pares, asignarles ponderaciones relativas y verificar la consistencia logica de los juicios utilizados.</textarea></td>
              </tr>
              <tr>
                <td><strong>b. Planteamiento del Problema</strong></td>
                <td><textarea name="ahp_paso1_b" rows="5">Estimar el valor economico atribuible a la posesion de un inmueble, considerando que la posesion no equivale automaticamente al dominio pleno, sino que depende de su fortaleza juridica, material, probatoria, economica y comercial. El analisis parte de un valor comercial base y aplica variables explicativas que permiten determinar un coeficiente de reconocimiento o afectacion posesorio.</textarea></td>
              </tr>
              <tr>
                <td><strong>c. Determinacion del valor comercial base mediante comparables</strong></td>
                <td><textarea name="ahp_paso1_c" rows="5">El avaluo urbano se determina por separado mediante el metodo valuatorio escogido por el analista y se digita como referencia economica del derecho de dominio. Dado que normalmente no existen operaciones suficientes y verificables de derechos posesorios comparables, el modelo declara esa limitacion y adopta medicion absoluta AHP para calificar el caso. Los comparables posesorios que eventualmente existan se usan como contraste, no como dato automatico.</textarea></td>
              </tr>
              <tr>
                <td><strong>d. Definicion de las variables explicativas</strong></td>
                <td><textarea name="ahp_paso1_d" rows="5">Identificar los factores y subfactores que explican la fortaleza o debilidad de la posesion. Los numerales 7 y 8 determinan su importancia relativa mediante AHP. En el numeral 9 cada consultor emite la incidencia porcentual de cada subfactor; el sistema calcula su promedio y el perito responsable registra el grado observado con evidencia, fuente y justificacion.</textarea></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="avp-actions-bar">
          <span class="avp-step-info"><i class="bi bi-flag-fill"></i> Paso 4 de 5</span>
          <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Guardar</button>
          <button type="button" class="btn btn-primary js-next-subsheet" data-next="s0_4" data-step-name="5. Ponderacion de las Variables Explicativas"><i class="bi bi-arrow-right-circle"></i> Guardar y continuar</button>
        </div>
      </div>
    </div>

    <div id="s0_4" class="avp-subsheet">
      <div class="avp-card avp-step-card">
        <div class="avp-section-title"><span class="avp-section-num">5</span>
          <h4>Ponderacion de las Variables Explicativas</h4>
        </div>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1200px">
            <thead>
              <tr>
                <th style="width:300px">Componente</th>
                <th>Contenido (editable)</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>PASO 2 - PONDERACION DE LAS VARIABLES EXPLICATIVAS</strong></td>
                <td><textarea name="ahp_paso2_intro_1">Todas las variables seleccionadas inciden en la estimacion del valor posesorio; sin embargo, no todas tienen la misma importancia tecnica, juridica, material, economica o comercial dentro del modelo.</textarea></td>
              </tr>
              <tr>
                <td><strong>Explicacion general del proceso</strong></td>
                <td><textarea name="ahp_paso2_intro_2">Para determinar el peso relativo de cada variable explicativa se construye una matriz de comparacion pareada, en la cual cada variable se compara frente a las demas utilizando la escala fundamental de Saaty.</textarea></td>
              </tr>
              <tr>
                <td><strong>Explicacion general del proceso</strong></td>
                <td><textarea name="ahp_paso2_intro_3">A partir de la matriz de comparacion pareada se calcula el vector de prioridades o vector propio, el cual permite establecer el peso porcentual de cada variable dentro del coeficiente posesorio.</textarea></td>
              </tr>
              <tr>
                <td><strong>Explicacion general del proceso</strong></td>
                <td><textarea name="ahp_paso2_intro_4">Se verifica la consistencia logica de la matriz mediante el indice de consistencia y la razon de consistencia, con el fin de validar que los juicios realizados sean tecnicamente aceptables.</textarea></td>
              </tr>
              <tr>
                <td><strong>Explicacion general del proceso</strong></td>
                <td><textarea name="ahp_paso2_intro_5">Cuando la razon de consistencia supere el limite aceptable, se deberan revisar y ajustar las comparaciones pareadas hasta obtener una matriz coherente y defendible.</textarea></td>
              </tr>
              <tr>
                <td><strong>Introduccion a los componentes tecnicos</strong></td>
                <td><textarea name="ahp_paso2_intro_6">Antes de aplicar la matriz de comparacion pareada, se definen los principales componentes tecnicos del Metodo Analitico Jerarquico - AHP, con el fin de que el analista comprenda el significado de cada calculo utilizado en la ponderacion de las variables explicativas.</textarea></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="avp-actions-bar">
          <span class="avp-step-info"><i class="bi bi-flag-fill"></i> Paso 5 de 5</span>
          <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Guardar</button>
          <button type="button" class="btn btn-primary js-next-subsheet" data-next="s0_5" data-step-name="6. Critico Jerarquico - AHP"><i class="bi bi-arrow-right-circle"></i> Guardar y continuar</button>
        </div>
      </div>
    </div>

    <div id="s0_5" class="avp-subsheet">
      <div class="avp-card avp-step-card">
        <div class="avp-section-title"><span class="avp-section-num"><i class="bi bi-shield-check"></i></span>
          <h4>Critico Jerarquico - AHP</h4>
        </div>
        <div class="avp-grid">
          <div class="avp-field"><label>n = 2</label><input type="text" value="No aplica CR. Comparacion directa." readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>Umbral</label><input id="cr_thr_2" type="text" value="N/A" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>Estado</label><input type="text" value="Automatico" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>n = 3</label><input type="text" value="CR recomendado <= 5%" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>Umbral editable</label><input id="cr_thr_3" type="number" step="0.0001" value="0.05"></div>
          <div class="avp-field"><label>Lectura</label><input type="text" value="Exigencia alta" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>n = 4</label><input type="text" value="CR recomendado <= 9%" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>Umbral editable</label><input id="cr_thr_4" type="number" step="0.0001" value="0.09"></div>
          <div class="avp-field"><label>Lectura</label><input type="text" value="Exigencia media-alta" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>n >= 5</label><input type="text" value="CR recomendado <= 10%" readonly class="ahp-readonly"></div>
          <div class="avp-field"><label>Umbral editable</label><input id="cr_thr_5" type="number" step="0.0001" value="0.10"></div>
          <div class="avp-field"><label>Lectura</label><input type="text" value="Exigencia estandar Saaty" readonly class="ahp-readonly"></div>
        </div>
        <div class="avp-note" style="margin-top:8px"><span class="avp-note-icon"><i class="bi bi-info-circle-fill"></i></span><span class="avp-note-text">Estos umbrales se aplican en tiempo real al semaforo de consistencia de factores y subfactores.</span></div>
        <div style="display:flex;gap:8px;justify-content:flex-end"><button type="submit" class="btn btn-success btn-sm">Guardar borrador</button><button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s8_7">Guardar y continuar</button></div>
      </div>
    </div>

    <div id="s8_7" class="avp-subsheet">
      <div class="avp-card">
        <h4>8.7 Controles para evitar errores</h4>
        <div class="avp-table-wrap">
          <table class="avp-table" style="min-width:1100px">
            <thead>
              <tr>
                <th style="width:280px">Control</th>
                <th>Regla</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>Factores activos</td>
                <td>Solo pasan al AHP los factores seleccionados como activos.</td>
              </tr>
              <tr>
                <td>Subfactores activos</td>
                <td>Solo pasan al AHP los subfactores activos del factor correspondiente.</td>
              </tr>
              <tr>
                <td>Numero minimo</td>
                <td>n=1 peso 100%; n=2 sin CR; n>=3 calcular CR.</td>
              </tr>
              <tr>
                <td>Reciprocidad automatica</td>
                <td>El evaluador diligencia media matriz y el sistema completa reciprocos.</td>
              </tr>
              <tr>
                <td>Diagonal automatica</td>
                <td>Toda diagonal = 1.</td>
              </tr>
              <tr>
                <td>CR obligatorio</td>
                <td>No permitir avanzar si supera umbral definido.</td>
              </tr>
              <tr>
                <td>Vector propio</td>
                <td>Debe sumar 1 o 100%.</td>
              </tr>
              <tr>
                <td>Registro de cambios</td>
                <td>Guardar quien diligencio, fecha y version.</td>
              </tr>
              <tr>
                <td>Observacion obligatoria</td>
                <td>Si juicio extremo 7 o 9, pedir justificacion.</td>
              </tr>
              <tr>
                <td>Matriz por perspectiva</td>
                <td>No mezclar perito principal y perito de apoyo sin identificar.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div style="display:flex;gap:8px;justify-content:flex-end"><button type="submit" class="btn btn-success btn-sm">Guardar borrador</button><button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s8_8">Guardar y continuar</button></div>
      </div>
    </div>

    <div id="s8_8" class="avp-subsheet">
      <div class="avp-card">
        <h4>8.8 Advertencia metodologica clave</h4>
        <textarea>El CR valida la coherencia interna de la matriz, pero no garantiza que el juicio sea correcto. Por eso el modelo exige identificar al evaluador, su perspectiva, su competencia y la justificacion de los juicios relevantes.</textarea>
        <div style="display:flex;gap:8px;justify-content:flex-end"><button type="submit" class="btn btn-success btn-sm">Guardar borrador</button></div>
      </div>
    </div>
  </section>

  <section id="s7_0" class="avp-sheet">
    <div class="avp-card" style="padding:14px 18px">
      <div style="display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin-bottom:10px">
        <button type="button" class="btn btn-outline-primary btn-sm" data-go-sheet="svc" data-vc-tab="tab_factores">Volver al numeral 7 - Factores</button>
      </div>
      <h2 style="margin:0 0 4px">7.0 GUIA JURIDICO-VALUATORIA</h2>
      <p class="avp-sub" style="margin:0 0 6px">para el analisis de la posesion en avaluos inmobiliarios</p>
      <p class="small text-secondary" style="margin:0 0 14px"><em>Marco normativo esencial para sustentar metodologias de valoracion de la posesion y afectacion economica del dominio.</em></p>
      <div class="avp-note" style="margin-bottom:14px"><strong>Uso del documento:</strong> guia de consulta rapida para valuadores, abogados y peritos. No reemplaza el concepto juridico del abogado ni el dictamen pericial; organiza las normas y documentos que deben revisarse para sustentar una valoracion de posesion o afectacion posesoria.<br><br><strong>Autor proponente:</strong> Nassif Abuita Nassar, Ingeniero Industrial | INVERSKC | Gestion valuatoria y patrimonial.<br><span class="small text-secondary">Version de trabajo para revision colegiada. Las referencias normativas deben verificarse en su vigencia al momento de uso del dictamen.</span></div>

      <div class="accordion" id="mjvAccordion">

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH1">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC1" aria-expanded="false" aria-controls="mjvC1">
              <strong>1. Proposito y alcance de la guia</strong>
            </button>
          </h2>
          <div id="mjvC1" class="accordion-collapse collapse" aria-labelledby="mjvH1" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <p>Esta guia consolida, en formato didactico, los aspectos juridicos y valuatorios que deben revisarse cuando un inmueble se encuentra afectado por una situacion posesoria. Su finalidad es servir de puente entre el analisis juridico del caso, el dictamen pericial y la metodologia multicriterio propuesta para estimar la afectacion economica por posesion.</p>
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Lo que si hace</th>
                      <th>Lo que no hace</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Ordena normas, conceptos, documentos y riesgos que inciden en la valoracion.</td>
                      <td>No declara dominio ni prescripcion adquisitiva.</td>
                    </tr>
                    <tr>
                      <td>Relaciona la posesion con factores verificables para el avaluo.</td>
                      <td>No sustituye la decision judicial ni el concepto del abogado.</td>
                    </tr>
                    <tr>
                      <td>Sirve como matriz de apoyo para el ensayo AHP y el modulo PHP.</td>
                      <td>No impone una tarifa legal ni una formula unica.</td>
                    </tr>
                    <tr>
                      <td>Facilita la revision por peritos, lonjas y cuerpos colegiados.</td>
                      <td>No elimina la necesidad de soportes documentales y criterio profesional.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="alert alert-warning border-warning small mb-0">
                <strong>Idea central:</strong> la posesion no debe valorarse como dominio pleno, pero tampoco debe ignorarse cuando produce efectos economicos verificables sobre la disponibilidad, recuperacion, comercializacion o riesgo juridico del inmueble.
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH2">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC2" aria-expanded="false" aria-controls="mjvC2">
              <strong>2. Mapa normativo esencial</strong>
            </button>
          </h2>
          <div id="mjvC2" class="accordion-collapse collapse" aria-labelledby="mjvH2" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <p>El analisis juridico-valuatorio de la posesion se apoya en tres bloques: normas civiles, normas procesales y normas de la actividad valuatoria. Cada bloque cumple una funcion distinta dentro del dictamen.</p>
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Bloque</th>
                      <th>Normas / articulos clave</th>
                      <th>Funcion en el analisis pericial</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Civil</strong></td>
                      <td>Codigo Civil colombiano: posesion, tenencia, suma de posesiones, reivindicacion, mejoras, acciones posesorias y prescripcion.</td>
                      <td>Define que se entiende por dominio, posesion, tenencia y recuperacion del bien. Permite diferenciar ocupacion simple de posesion juridicamente relevante.</td>
                    </tr>
                    <tr>
                      <td><strong>Procesal</strong></td>
                      <td>Codigo General del Proceso: prueba pericial, sana critica, imparcialidad, pertenencia, embargo y secuestro de posesion.</td>
                      <td>Indica como se prueba, contradice, valora y discute la posesion dentro del proceso judicial.</td>
                    </tr>
                    <tr>
                      <td><strong>Valuatorio</strong></td>
                      <td>Ley 1673 de 2013, Decreto 556 de 2014, Resolucion IGAC 620 de 2008 y normas tecnicas aplicables.</td>
                      <td>Regula la actividad del avaluador, su idoneidad, metodos valuatorios y deber de soporte tecnico.</td>
                    </tr>
                    <tr>
                      <td><strong>Jurisprudencial</strong></td>
                      <td>Relatoria de la Corte Suprema de Justicia: posesion, prescripcion adquisitiva, accion posesoria y reivindicacion.</td>
                      <td>Aporta criterios interpretativos para distinguir posesion, tenencia, actos posesorios y efectos de la prescripcion.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <p class="small text-secondary mb-0">Soportes: Codigo General del Proceso, Ley 1564 de 2012, arts. 226, 232, 235, 375 y 593; Ley 1673 de 2013; Decreto 556 de 2014; Resolucion IGAC 620 de 2008; Corte Suprema de Justicia, Sala Civil.</p>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH3">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC3" aria-expanded="false" aria-controls="mjvC3">
              <strong>3. Mapa mental del analisis de la posesion</strong>
            </button>
          </h2>
          <div id="mjvC3" class="accordion-collapse collapse" aria-labelledby="mjvH3" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Lente de analisis</th>
                      <th>Pregunta que debe responder</th>
                      <th>Impacto en el avaluo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Juridico</strong></td>
                      <td>La ocupacion reune elementos propios de posesion y no de mera tenencia?</td>
                      <td>Fortalece o debilita el porcentaje de afectacion posesoria.</td>
                    </tr>
                    <tr>
                      <td><strong>Procesal</strong></td>
                      <td>Existe proceso de pertenencia, reivindicacion, restitucion, secuestro o medida judicial?</td>
                      <td>Aumenta o reduce el riesgo de consolidacion o recuperacion.</td>
                    </tr>
                    <tr>
                      <td><strong>Fisico</strong></td>
                      <td>Quien controla materialmente el inmueble, lo usa, lo explota o excluye terceros?</td>
                      <td>Permite medir la intensidad real de la ocupacion.</td>
                    </tr>
                    <tr>
                      <td><strong>Economico</strong></td>
                      <td>Existen mejoras, inversiones, negociaciones, cesiones o reconocimiento economico?</td>
                      <td>Permite estimar si la posesion tiene efecto patrimonial verificable.</td>
                    </tr>
                    <tr>
                      <td><strong>Valuatorio</strong></td>
                      <td>Cual es el valor base del inmueble y cual es la afectacion atribuible a la posesion?</td>
                      <td>Convierte la situacion juridica y fisica en resultado economico.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH4">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC4" aria-expanded="false" aria-controls="mjvC4">
              <strong>4. Conceptos juridicos basicos para el avaluador</strong>
            </button>
          </h2>
          <div id="mjvC4" class="accordion-collapse collapse" aria-labelledby="mjvH4" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Concepto</th>
                      <th>Definicion ejecutiva</th>
                      <th>Uso practico en el avaluo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Dominio</strong></td>
                      <td>Derecho real que permite usar, gozar y disponer de la cosa, dentro de los limites legales.</td>
                      <td>Sirve para identificar el valor pleno dominio y el derecho economico titular del propietario inscrito.</td>
                    </tr>
                    <tr>
                      <td><strong>Propietario inscrito</strong></td>
                      <td>Persona que aparece como titular del derecho real en el folio de matricula inmobiliaria.</td>
                      <td>Punto de partida para establecer titularidad registral y comparacion con la posesion alegada.</td>
                    </tr>
                    <tr>
                      <td><strong>Posesion</strong></td>
                      <td>Tenencia material con animo de senor y dueno.</td>
                      <td>Base para analizar la fuerza de la afectacion posesoria.</td>
                    </tr>
                    <tr>
                      <td><strong>Tenencia</strong></td>
                      <td>Relacion material con el bien reconociendo dominio ajeno.</td>
                      <td>Evita confundir arrendatario, comodatario, cuidador o administrador con poseedor.</td>
                    </tr>
                    <tr>
                      <td><strong>Prescripcion adquisitiva</strong></td>
                      <td>Modo de adquirir dominio por posesion durante el tiempo y requisitos legales.</td>
                      <td>Incorporar riesgo de consolidacion del derecho por prescripcion.</td>
                    </tr>
                    <tr>
                      <td><strong>Pertenencia</strong></td>
                      <td>Proceso judicial para solicitar declaracion de adquisicion por prescripcion.</td>
                      <td>Determina riesgo procesal, inscripcion de demanda, pruebas y oportunidad de prescripcion.</td>
                    </tr>
                    <tr>
                      <td><strong>Reivindicacion</strong></td>
                      <td>Accion del propietario para recuperar la cosa de quien la posee.</td>
                      <td>Mide la defensa del dominio y recuperabilidad del bien.</td>
                    </tr>
                    <tr>
                      <td><strong>Mejoras</strong></td>
                      <td>Intervenciones que conservan, hacen util o incrementan el valor del inmueble.</td>
                      <td>Pueden generar incidencia economica y probatoria si estan soportadas.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH5">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC5" aria-expanded="false" aria-controls="mjvC5">
              <strong>5. Posesion, dominio y tenencia: diferencia critica</strong>
            </button>
          </h2>
          <div id="mjvC5" class="accordion-collapse collapse" aria-labelledby="mjvH5" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Figura</th>
                      <th>Elemento central</th>
                      <th>Riesgo de confusion</th>
                      <th>Documento clave</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Dominio</strong></td>
                      <td>Titulo y registro.</td>
                      <td>Creer que el registro elimina automaticamente todo efecto economico de la posesion.</td>
                      <td>Certificado de tradicion y libertad, escritura, titulos, litis.</td>
                    </tr>
                    <tr>
                      <td><strong>Posesion</strong></td>
                      <td>Corpus + animo de senor y dueno.</td>
                      <td>Confundir toda ocupacion con posesion util.</td>
                      <td>Pruebas de actos de dueno, tiempo, continuidad, publicidad.</td>
                    </tr>
                    <tr>
                      <td><strong>Tenencia</strong></td>
                      <td>Ocupacion reconociendo dominio ajeno.</td>
                      <td>Valorar como posesion una relacion derivada de contrato o tolerancia.</td>
                      <td>Contrato de arrendamiento, comodato, autorizacion, actas.</td>
                    </tr>
                    <tr>
                      <td><strong>Ocupacion precaria</strong></td>
                      <td>Uso material sin soporte suficiente.</td>
                      <td>Atribuir afectacion alta sin prueba de actos posesorios.</td>
                      <td>Inspeccion, testimonios, antecedentes.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="alert alert-info border-info small mb-0">
                <strong>Regla practica:</strong> el perito no debe preguntar solamente quien ocupa el inmueble, sino con que titulo, desde cuando, con que actos, con que oposicion y con que soporte probatorio.
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH6">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC6" aria-expanded="false" aria-controls="mjvC6">
              <strong>6. La posesion dentro del proceso judicial</strong>
            </button>
          </h2>
          <div id="mjvC6" class="accordion-collapse collapse" aria-labelledby="mjvH6" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <p>La posesion adquiere mayor relevancia valuatoria cuando pasa de ser un hecho material a estar conectada con actuaciones judiciales o medidas cautelares. El expediente permite medir el riesgo de consolidacion o recuperacion.</p>
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Escenario procesal</th>
                      <th>Que debe revisar el perito</th>
                      <th>Impacto probable en la valoracion</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Proceso de pertenencia</strong></td>
                      <td>Demanda, certificado registral, inscripcion, valla, emplazamiento, inspeccion, pruebas y sentencia.</td>
                      <td>Puede aumentar la afectacion si la posesion esta probada y el proceso avanza.</td>
                    </tr>
                    <tr>
                      <td><strong>Reivindicacion</strong></td>
                      <td>Demanda del propietario, contestacion, pruebas de dominio, identificacion del poseedor y estado procesal.</td>
                      <td>Puede reducir la afectacion si la recuperacion del propietario es viable.</td>
                    </tr>
                    <tr>
                      <td><strong>Restitucion o tenencia</strong></td>
                      <td>Contrato, incumplimiento, reconocimiento de dominio ajeno, mejoras alegadas.</td>
                      <td>Puede debilitar la tesis posesoria si existe soporte contractual.</td>
                    </tr>
                    <tr>
                      <td><strong>Embargo / secuestro de posesion</strong></td>
                      <td>Auto, acta de secuestro, oposicion, secuestro, estado del bien, mejoras reclamadas.</td>
                      <td>Confirma que la posesion puede ser tratada como situacion patrimonial con efectos procesales.</td>
                    </tr>
                    <tr>
                      <td><strong>Medidas cautelares</strong></td>
                      <td>Inscripcion de demanda, embargo, secuestro, entrega, comisiones.</td>
                      <td>Afectan disponibilidad, control y recuperabilidad del inmueble.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <p class="small text-secondary mb-0">El CGP regula la declaracion de pertenencia en el art. 375 y preve el embargo de la posesion sobre bienes muebles o inmuebles mediante secuestro en el art. 593.</p>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH7">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC7" aria-expanded="false" aria-controls="mjvC7">
              <strong>7. Dictamen pericial: limites y exigencias bajo el CGP</strong>
            </button>
          </h2>
          <div id="mjvC7" class="accordion-collapse collapse" aria-labelledby="mjvH7" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Regla procesal</th>
                      <th>Exigencia para el perito</th>
                      <th>Aplicacion en avaluo de posesion</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Procedencia de la prueba pericial</strong></td>
                      <td>Debe verificar hechos que requieren conocimiento cientifico, tecnico o artistico.</td>
                      <td>La valoracion de la afectacion economica de la posesion es tecnica; no declara derechos.</td>
                    </tr>
                    <tr>
                      <td><strong>No puntos de derecho</strong></td>
                      <td>El perito no debe resolver si hay prescripcion o titulacion.</td>
                      <td>Debe estimar impacto economico de hechos oponibles al poseedor o al propietario.</td>
                    </tr>
                    <tr>
                      <td><strong>Claridad y exhaustividad</strong></td>
                      <td>Debe explicar metodos, soportes, investigaciones y fundamentos.</td>
                      <td>Justifica matrices, factores, subfactores y evidencias.</td>
                    </tr>
                    <tr>
                      <td><strong>Sana critica</strong></td>
                      <td>El juez valora solidez, claridad, fundamentos, idoneidad y comportamiento del perito.</td>
                      <td>El modelo debe ser trazable y revisable.</td>
                    </tr>
                    <tr>
                      <td><strong>Imparcialidad</strong></td>
                      <td>Debe considerar lo favorable y desfavorable para todas las partes.</td>
                      <td>El juicio directo del perito refleja esa imparcialidad sobre el caso.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <p class="small text-secondary mb-0">CGP, arts. 226, 232 y 235: procedencia, contenido, apreciacion e imparcialidad del dictamen pericial.</p>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH8">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC8" aria-expanded="false" aria-controls="mjvC8">
              <strong>8. Normas valuatorias y papel del avaluador</strong>
            </button>
          </h2>
          <div id="mjvC8" class="accordion-collapse collapse" aria-labelledby="mjvH8" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <p>La valoracion de la posesion no esta aislada de la normativa valuatoria. El punto de partida debe ser un avaluo base del inmueble en pleno dominio, posteriormente se analiza la afectacion economica derivada de la posesion.</p>
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Norma</th>
                      <th>Punto esencial</th>
                      <th>Uso en esta guia</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Ley 1673 de 2013</strong></td>
                      <td>Regula la actividad del avaluador, define valuacion, avaluador y RAA; establece deberes e idoneidad.</td>
                      <td>Sustenta que el dictamen puede usar metodos, tecnicos, criterios y herramientas pertinentes.</td>
                    </tr>
                    <tr>
                      <td><strong>Decreto 556 de 2014</strong></td>
                      <td>Reglamenta la Ley 1673; desarrolla categorias RAA, inscripcion, certificaciones y alcances.</td>
                      <td>Orienta la idoneidad del perito segun inmuebles urbanos, rurales u otras categorias.</td>
                    </tr>
                    <tr>
                      <td><strong>Resolucion IGAC 620 de 2008</strong></td>
                      <td>Desarrolla metodos como comparacion, capitalizacion de rentas, costo de reposicion y residual.</td>
                      <td>Sirve para determinar el valor comercial base del inmueble antes de la afectacion.</td>
                    </tr>
                    <tr>
                      <td><strong>Normas tecnicas aplicables</strong></td>
                      <td>Sirven de referencia para estructura, soporte y calidad del informe valuatorio.</td>
                      <td>Complementan la trazabilidad, identificacion del bien, metodologia y soporte documental.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH9">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC9" aria-expanded="false" aria-controls="mjvC9">
              <strong>9. Metodos valuatorios base antes de la afectacion</strong>
            </button>
          </h2>
          <div id="mjvC9" class="accordion-collapse collapse" aria-labelledby="mjvH9" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Metodo</th>
                      <th>Que estima</th>
                      <th>Uso frente a posesion</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Comparacion o mercado</strong></td>
                      <td>Valor comercial desde ofertas o transacciones de bienes similares y comparables.</td>
                      <td>Util para estimar valor pleno dominio si hay mercado suficiente.</td>
                    </tr>
                    <tr>
                      <td><strong>Capitalizacion de rentas</strong></td>
                      <td>Valor desde rentas o ingresos probables del inmueble o comparables.</td>
                      <td>Util si el inmueble genera o podria generar renta.</td>
                    </tr>
                    <tr>
                      <td><strong>Costo de reposicion</strong></td>
                      <td>Valor de construccion a costo actual menos depreciacion, mas terreno.</td>
                      <td>Util para valorar mejoras, construcciones o reposicion fisica.</td>
                    </tr>
                    <tr>
                      <td><strong>Residual</strong></td>
                      <td>Valor del suelo desde el potencial de desarrollo, menos costos y utilidad.</td>
                      <td>Util en lotes o proyectos con potencial urbanistico.</td>
                    </tr>
                    <tr>
                      <td><strong>Analisis de afectacion posesoria</strong></td>
                      <td>No reemplaza el avaluo base; estima el descuento o impacto derivado de la posesion.</td>
                      <td>Se aplica despues de obtener el valor pleno dominio.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <p class="small text-secondary mb-0">Resolucion IGAC 620 de 2008, arts. 1 a 4 y capitulo de aplicacion de metodos.</p>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH10">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC10" aria-expanded="false" aria-controls="mjvC10">
              <strong>10. Relacion entre norma juridica y factores de analisis</strong>
            </button>
          </h2>
          <div id="mjvC10" class="accordion-collapse collapse" aria-labelledby="mjvH10" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <p>La utilidad de los factores AHP radica en que no son variables inventadas: traducen hechos juridicos y procesales relevantes en criterios de calificacion tecnica.</p>
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Factor AHP</th>
                      <th>Base juridico-valuatoria</th>
                      <th>Soportes minimos</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><strong>Fortaleza juridica de la posesion</strong></td>
                      <td>Posesion, animo de senor y dueno, continuidad, publicidad y prueba de actos posesorios.</td>
                      <td>Recibos, fotos, certificaciones, declaraciones, inspecciones, pagos, actos de dueno.</td>
                    </tr>
                    <tr>
                      <td><strong>Estado procesal del conflicto</strong></td>
                      <td>Pertenencia, reivindicacion, restitucion, medidas cautelares y secuestro.</td>
                      <td>Demanda, autos, contestacion, inspeccion, valla, sentencia, estado procesal.</td>
                    </tr>
                    <tr>
                      <td><strong>Oposicion del titular del dominio</strong></td>
                      <td>Defensa del dominio, accion reivindicatoria, requerimientos y medidas de recuperacion.</td>
                      <td>Requerimientos, demandas, querellas, comunicaciones, actas, secuestro.</td>
                    </tr>
                    <tr>
                      <td><strong>Control material y aprovechamiento</strong></td>
                      <td>Corpus posesorio, uso, explotacion y control frente a terceros.</td>
                      <td>Inspeccion, fotografias, cerramientos, explotacion, administracion.</td>
                    </tr>
                    <tr>
                      <td><strong>Mejoras e inversiones</strong></td>
                      <td>Prestaciones mutuas, mejoras necesarias, utiles, voluptuarias y reconocimiento economico.</td>
                      <td>Facturas, contratos, planos, presupuestos, fotografias.</td>
                    </tr>
                    <tr>
                      <td><strong>Comercializacion o transmisibilidad economica</strong></td>
                      <td>Reconocimiento patrimonial, cesiones, acuerdos, conciliaciones o mercado del derecho posesorio.</td>
                      <td>Cesiones, ofertas, acuerdos, conciliaciones, avalúos previos, entrevistas.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH11">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC11" aria-expanded="false" aria-controls="mjvC11">
              <strong>11. Checklist documental para robustecer el analisis</strong>
            </button>
          </h2>
          <div id="mjvC11" class="accordion-collapse collapse" aria-labelledby="mjvH11" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Documento</th>
                      <th>Que permite verificar</th>
                      <th>Factor que fortalece</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Certificado de tradicion y libertad</td>
                      <td>Titularidad, gravamenes, embargos y situacion registral.</td>
                      <td>Dominio / estado procesal</td>
                    </tr>
                    <tr>
                      <td>Escritura o titulo de adquisicion</td>
                      <td>Origen del derecho del propietario inscrito.</td>
                      <td>Oposicion / dominio</td>
                    </tr>
                    <tr>
                      <td>Demanda y contestacion</td>
                      <td>Pretensiones, hechos, defensa y puntos controvertidos.</td>
                      <td>Estado procesal</td>
                    </tr>
                    <tr>
                      <td>Autos, inspecciones y sentencias</td>
                      <td>Avance del proceso, pruebas judiciales sobre el bien.</td>
                      <td>Estado procesal</td>
                    </tr>
                    <tr>
                      <td>Actas de secuestro, entrega u oposicion</td>
                      <td>Control material y medidas cautelares.</td>
                      <td>Control / proceso</td>
                    </tr>
                    <tr>
                      <td>Fotografias, videos e inspeccion pericial</td>
                      <td>Ocupacion, cerramientos, mejoras, uso, estado fisico y evidencia de campo.</td>
                      <td>Control / mejoras</td>
                    </tr>
                    <tr>
                      <td>Recibos de servicios, impuestos o administracion</td>
                      <td>Actos de tenencia o actos de senor y dueno, segun contexto.</td>
                      <td>Fortaleza posesoria</td>
                    </tr>
                    <tr>
                      <td>Contratos, comodatos o autorizaciones</td>
                      <td>Posible mera tenencia o reconocimiento de dominio ajeno.</td>
                      <td>Diferenciacion posesion-tenencia</td>
                    </tr>
                    <tr>
                      <td>Facturas y contratos de obra</td>
                      <td>Existencia, autoria, costo y fecha de mejoras.</td>
                      <td>Mejoras</td>
                    </tr>
                    <tr>
                      <td>Cesiones, promesas, conciliaciones u ofertas</td>
                      <td>Reconocimiento economico del derecho posesorio.</td>
                      <td>Comercializacion</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH12">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC12" aria-expanded="false" aria-controls="mjvC12">
              <strong>12. Lectura operativa para el perito</strong>
            </button>
          </h2>
          <div id="mjvC12" class="accordion-collapse collapse" aria-labelledby="mjvH12" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Pregunta del perito</th>
                      <th>Respuesta que debe documentarse</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Cual es el valor base?</td>
                      <td>Avaluo pleno dominio mediante metodo valuatorio aplicable.</td>
                    </tr>
                    <tr>
                      <td>La ocupacion es posesion o tenencia?</td>
                      <td>Analisis de actos, tiempo, reconocimiento de dominio y evidencia.</td>
                    </tr>
                    <tr>
                      <td>Que tan fuerte es la posesion?</td>
                      <td>Duracion, continuidad, publicidad, actos de dueno y soporte probatorio.</td>
                    </tr>
                    <tr>
                      <td>Que tan fuerte es la oposicion del propietario?</td>
                      <td>Oposicion, demandas, medidas y actos de recuperacion.</td>
                    </tr>
                    <tr>
                      <td>Hay riesgo procesal?</td>
                      <td>Estado del proceso, pruebas, medidas cautelares y probabilidad de consolidacion o recuperacion.</td>
                    </tr>
                    <tr>
                      <td>Hay mejoras o valor economico autonomo?</td>
                      <td>Soportes de obra, costo, utilidad, permanencia, cesiones o acuerdos.</td>
                    </tr>
                    <tr>
                      <td>Que se concluye?</td>
                      <td>Porcentaje de afectacion posesoria, valor ajustado, valor no reconocido y soporte documental.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH13">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC13" aria-expanded="false" aria-controls="mjvC13">
              <strong>13. Errores que deben evitarse</strong>
            </button>
          </h2>
          <div id="mjvC13" class="accordion-collapse collapse" aria-labelledby="mjvH13" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Error frecuente</th>
                      <th>Riesgo</th>
                      <th>Como prevenirlo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Valorar toda ocupacion como posesion</td>
                      <td>Sobrestima la afectacion.</td>
                      <td>Verificar animo de senor y dueno y descartar tenencia.</td>
                    </tr>
                    <tr>
                      <td>Confundir posesion con dominio</td>
                      <td>Invade competencia judicial.</td>
                      <td>Hablar de afectacion economica, no de declaracion de propiedad.</td>
                    </tr>
                    <tr>
                      <td>Ignorar la oposicion del propietario</td>
                      <td>Valora posesiones conflictivas como consolidadas.</td>
                      <td>Incorporar demandas, requerimientos y medidas de recuperacion.</td>
                    </tr>
                    <tr>
                      <td>Duplicar subfactores</td>
                      <td>Aumenta artificialmente el peso de una misma variable.</td>
                      <td>Fusionar variables semejantes y exigir evidencia distinta.</td>
                    </tr>
                    <tr>
                      <td>Usar comparables no verificables</td>
                      <td>Debilita el dictamen.</td>
                      <td>Clasificar fuente, soporte, fecha y similitud.</td>
                    </tr>
                    <tr>
                      <td>No revelar limitaciones</td>
                      <td>Reduce credibilidad.</td>
                      <td>Explicar falta de mercado, pruebas incompletas y supuestos.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH14">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC14" aria-expanded="false" aria-controls="mjvC14">
              <strong>14. Conclusion operativa</strong>
            </button>
          </h2>
          <div id="mjvC14" class="accordion-collapse collapse" aria-labelledby="mjvH14" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="alert alert-info border-info mb-3">
                <strong>Conclusion principal:</strong> la posesion debe analizarse como una situacion fáctica con efectos juridicos y economicos. Para valorarla, el perito debe partir del valor pleno dominio y luego medir la afectacion mediante factores verificables, evidencia documental, consistencia metodologica e imparcialidad.
              </div>
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Resultado esperado</th>
                      <th>Condicion para que sea defendible</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Valor base del inmueble</td>
                      <td>Metodo valuatorio aplicable y soportado.</td>
                    </tr>
                    <tr>
                      <td>Porcentaje de afectacion posesoria</td>
                      <td>Factores, subfactores, evidencia y criterio tecnico documentado.</td>
                    </tr>
                    <tr>
                      <td>Valor economico de la afectacion</td>
                      <td>Aplicacion clara del porcentaje al valor base.</td>
                    </tr>
                    <tr>
                      <td>Valor ajustado del derecho del propietario</td>
                      <td>Diferencia entre valor base y afectacion, sin declarar derechos.</td>
                    </tr>
                    <tr>
                      <td>Informe robusto</td>
                      <td>Fuentes normativas, soportes, metodo, limitaciones y trazabilidad.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <div class="accordion-item">
          <h2 class="accordion-header" id="mjvH15">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mjvC15" aria-expanded="false" aria-controls="mjvC15">
              <strong>15. Fuentes normativas y de consulta</strong>
            </button>
          </h2>
          <div id="mjvC15" class="accordion-collapse collapse" aria-labelledby="mjvH15" data-bs-parent="#mjvAccordion">
            <div class="accordion-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm avp-table">
                  <thead class="table-primary">
                    <tr>
                      <th>Fuente</th>
                      <th>Uso en la guia</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>Codigo Civil colombiano</td>
                      <td>Arts. 669, 762, 775, 778, 946, 950, 952, 961 a 971, 972 y siguientes, 2512 y 2518. Verificar texto oficial vigente.</td>
                    </tr>
                    <tr>
                      <td>Codigo General del Proceso, Ley 1564 de 2012</td>
                      <td>Arts. 226, 232, 235, 375 y 593. Fuente de consulta: Gestor Normativo de Funcion Publica.</td>
                    </tr>
                    <tr>
                      <td>Ley 1673 de 2013</td>
                      <td>Reglamenta la actividad del avaluador, define valuacion, avaluador y RAA; establece deberes e idoneidad. Fuente: Gestor Normativo de Funcion Publica.</td>
                    </tr>
                    <tr>
                      <td>Decreto 556 de 2014</td>
                      <td>Reglamenta la Ley 1673; desarrolla categorias RAA, inscripcion, certificaciones y alcances. Fuente: Gestor Normativo de Funcion Publica.</td>
                    </tr>
                    <tr>
                      <td>Resolucion IGAC 620 de 2008</td>
                      <td>Procedimientos para avaluos y metodos de comparacion, renta, costo y residual. Fuente: IGAC.</td>
                    </tr>
                    <tr>
                      <td>Corte Suprema de Justicia, Sala de Casacion Civil y Agraria</td>
                      <td>Relatoria Corte Suprema. De la posesion, prescripcion adquisitiva y accion posesoria. Fuente: Corte Suprema de Justicia.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="alert alert-warning border-warning small mb-0">
                <em>Advertencia final:</em> este documento es una guia de trabajo. Para uso judicial debe integrarse con el expediente concreto, el concepto juridico del abogado, el dictamen del perito valuador y la verificacion actualizada de vigencia normativa.
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <section id="s7_5" class="avp-sheet">
    <div class="avp-card" style="padding:14px 18px">
      <div style="display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;margin-bottom:10px">
        <button type="button" class="btn btn-outline-primary btn-sm" data-go-sheet="s6">Ir al numeral 6 - Contexto Valuatorio</button>
      </div>
      <h2 style="margin:0 0 4px">7.5 Checklist Documental</h2>
      <div class="alert alert-info" role="alert">
        <strong>Ubicacion actual:</strong> el checklist documental se gestiona ahora en el numeral <strong>6.3 Check List Documental</strong> dentro de Contexto Valuatorio.
        <ul class="mb-0 mt-2">
          <li>Use el boton superior para ir a la nueva ubicacion.</li>
          <li>Los datos y archivos cargados previamente se conservan sin cambios.</li>
          <li>Esta seccion queda solo como marcador historico para no romper enlaces antiguos.</li>
        </ul>
      </div>
    </div>
  </section>

  <section id="svc" class="avp-sheet">
    <?php include __DIR__ . '/valoracion_cualitativa.php'; ?>
    <script>
      (function() {
        function textOf(el) {
          return String(el && (el.textContent || el.innerText) || '').replace(/\s+/g, ' ').trim();
        }

        function removeOldAfectacionArtifacts() {
          document.querySelectorAll('.alert').forEach(function(el) {
            var txt = textOf(el);
            if (txt.indexOf('Las ponderaciones AHP de P, Po y N') !== -1 || txt.indexOf('coeficiente de afectacion adoptado por escenario') !== -1) {
              el.remove();
            }
          });
          document.querySelectorAll('table').forEach(function(table) {
            var headers = [].slice.call(table.querySelectorAll('thead th'));
            if (!headers.length) return;
            var idx = headers.findIndex(function(th) {
              return /Coef\.\s*provisional|coeficiente\s+provisional/i.test(textOf(th));
            });
            if (idx < 0) return;
            table.querySelectorAll('tr').forEach(function(row) {
              var cells = [].slice.call(row.children);
              if (cells[idx]) cells[idx].remove();
            });
          });
        }
        removeOldAfectacionArtifacts();
        var target = document.getElementById('svc') || document.body;
        if (window.MutationObserver && target) {
          new MutationObserver(removeOldAfectacionArtifacts).observe(target, {
            childList: true,
            subtree: true
          });
        }
      })();
    </script>
  </section>

  <section id="s10" class="avp-sheet">
    <h3>10) Informes</h3>
    <div id="posesion_v2_informe_root"></div>
    <div class="d-none" aria-hidden="true" data-posesion-legacy="informe">
    <div class="avp-note">
      Este numeral consolida el entregable del avaluo de posesion. No crea datos nuevos: toma la informacion diligenciada en el expediente, los peritos consultados, las calificaciones AHP y la trazabilidad disponible para construir un cuerpo defendible del informe.
    </div>
    <div class="avp-card">
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;margin-bottom:12px">
        <div>
          <h4 style="margin:0 0 6px">Cuerpo del informe final</h4>
          <p class="avp-mini" style="margin:0">Revise el contenido antes de imprimir. Los campos no diligenciados se muestran como pendientes para evitar conclusiones sin soporte.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="btn btn-outline-secondary btn-sm" id="avp_btn_select_peritos_final">Seleccionar peritos del avalúo</button>
          <button type="button" class="btn btn-outline-primary btn-sm" id="avp_btn_refresh_final">Actualizar informe</button>
          <button type="button" class="btn btn-primary btn-sm" id="avp_btn_print_final">Imprimir / Guardar PDF</button>
        </div>
      </div>
      <div id="avp_informe_final_status" class="avp-help" style="margin-bottom:12px">Informe pendiente por generar.</div>
      <div id="avp_peritos_final_panel" class="avp-help" style="display:none;margin-bottom:12px"></div>
      <div id="avp_informe_final_preview" class="avp-final-report">
        <div class="avp-note">Use el boton <strong>Actualizar informe</strong> para construir la vista final con los datos actuales.</div>
      </div>
    </div>
    </div>
  </section>

  <section id="s6" class="avp-sheet active">
    <h3>6) Contexto Valuatorio</h3>
    <div class="avp-note">Este numeral abre y organiza el expediente completo del avaluo de posesion: encargo activo, consultores, firmantes, documentos y antecedentes. Los <strong>consultores</strong> ponderan factores y subfactores y, en el numeral 9, emiten la incidencia porcentual de cada subfactor; el <strong>perito responsable</strong> firma el dictamen y registra el grado observado con evidencia y justificacion. El numeral 10 organiza los informes y genera las constancias individuales para firma.</div>
    <div class="avp-card">
      <div class="avp-subtabs">
        <button type="button" class="avp-subtab active" data-subsheet="s6_0">6.1 Apertura del avaluo</button>
        <button type="button" class="avp-subtab" data-subsheet="s6_1">6.2 Consultores</button>
        <button type="button" class="avp-subtab" data-subsheet="s6_2">6.3 Perito firmante</button>
        <button type="button" class="avp-subtab" data-subsheet="s6_3">6.4 Check List Documental</button>
        <button type="button" class="avp-subtab" data-subsheet="s6_4">6.5 Antecedentes y motivo</button>
      </div>

      <div id="s6_0" class="avp-subsheet active">
        <div class="alert alert-info" role="alert" style="margin-bottom:10px">
          <strong>Empiece siempre aqui.</strong> Cree o seleccione el encargo de posesion y pulse <strong>Cargar seleccionado</strong>. Esa clave identifica de forma independiente los consultores, el perito firmante, los documentos, los antecedentes, las matrices y el informe. El valor urbano autoritativo no se importa ni se sobrescribe aqui: se digita y adopta expresamente en el numeral 9.3.
        </div>
        <div id="avp_encargo_posesion_host"><div class="text-secondary small">Cargando el gestor del encargo...</div></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s6_1">Continuar a 6.2 Consultores</button>
        </div>
      </div>

      <div id="s6_1" class="avp-subsheet">
        <div class="alert alert-info" role="alert" style="margin-bottom:10px">
          <strong>Consultores</strong> son los profesionales que emiten las calificaciones AHP (juicios pareados) sobre los factores y subfactores del avaluo. Maximo <strong>5 consultores</strong> por avaluo. Los consultores creados aqui son los unicos que apareceran disponibles al calificar en los numerales 7, 8 y 9.
        </div>
        <div class="row g-2" style="margin-bottom:10px">
          <div class="col-md-4">
            <label class="form-label small fw-bold">Nombre completo *</label>
            <input type="text" class="form-control form-control-sm" id="avp_cons_nombre" placeholder="Ej: Laura Lucia Ardila Rojas">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Profesion</label>
            <input type="text" class="form-control form-control-sm" id="avp_cons_profesion" placeholder="Ej: Abogado">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">Tipo doc.</label>
            <select class="form-select form-select-sm" id="avp_cons_tipo_doc">
              <option value="CC">CC</option>
              <option value="CE">CE</option>
              <option value="NIT">NIT</option>
              <option value="Otro">Otro</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Numero documento</label>
            <input type="text" class="form-control form-control-sm" id="avp_cons_num_doc" placeholder="Ej: 1143347904">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Registro / RAAD</label>
            <input type="text" class="form-control form-control-sm" id="avp_cons_registro" placeholder="Opcional">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Email</label>
            <input type="email" class="form-control form-control-sm" id="avp_cons_email" placeholder="Opcional">
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold">Celular</label>
            <input type="text" class="form-control form-control-sm" id="avp_cons_celular" placeholder="Opcional">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Perfil</label>
            <select class="form-select form-select-sm" id="avp_cons_perfil">
              <option value="Consultado">Consultado</option>
              <option value="Experto">Experto</option>
              <option value="Asesor">Asesor</option>
            </select>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
          <button type="button" class="btn btn-success btn-sm" id="avp_cons_agregar">+ Agregar consultor</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="avp_cons_refrescar">Refrescar listado</button>
        </div>
        <div id="avp_cons_estado" class="small mb-2"></div>
        <div class="table-responsive">
          <table class="table table-bordered table-sm avp-table" id="avp_cons_tabla">
            <thead class="table-primary">
              <tr>
                <th style="width:40px">#</th>
                <th>Nombre</th>
                <th>Profesion</th>
                <th>Documento</th>
                <th>Perfil</th>
                <th style="width:120px">Acciones</th>
              </tr>
            </thead>
            <tbody id="avp_cons_tabla_body">
              <tr>
                <td colspan="6" class="text-center text-secondary">Cargando consultores...</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="small text-secondary mt-2">Los consultores listados estan guardados en la base de datos y solo se muestran los activos para este avaluo.</div>
      </div>

      <div id="s6_2" class="avp-subsheet">
        <div class="alert alert-info" role="alert" style="margin-bottom:10px">
          <strong>Perito Responsable</strong> es la persona que firma y respalda el dictamen. Los consultores determinan las ponderaciones AHP y emiten las incidencias; el perito responsable registra el grado observado de cada subfactor en el numeral 9 y documenta evidencia, fuente y justificacion. Maximo <strong>3 peritos</strong> por avaluo. Cada firmante puede cargar su <strong>RAAD</strong> (Registro de Avaluador).
        </div>
        <div id="avp_perito_responsable_lista"></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <button type="button" class="btn btn-outline-primary btn-sm" id="avp_perito_responsable_agregar">+ Agregar otro firmante</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="avp_perito_responsable_usar_evaluador">Usar perito principal de Peritos Consultados</button>
          <button type="button" class="btn btn-success btn-sm" id="avp_perito_responsable_guardar">Guardar firmantes</button>
          <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s6_3">Continuar a 6.4 Check List Documental</button>
        </div>
        <div id="avp_perito_responsable_estado" class="small mt-2"></div>
      </div>

      <div id="s6_3" class="avp-subsheet">
        <p class="avp-sub" style="margin:0 0 14px">Carga de los soportes documentales del caso. <strong>Esta lista pertenece exclusivamente al avalúo activo</strong>: cada fila corresponde a un documento clave del expediente y puede ser subida, marcada como "No aplica" o "Pendiente". Formatos permitidos: PDF, Word, Excel, PowerPoint, TXT e imagenes (JPG, PNG, WEBP). Tamano maximo por archivo: 10 MB.</p>
        <div class="small text-secondary mb-3"><strong>Uso:</strong> este modulo sirve para dejar trazabilidad documental del caso. <strong>Todas las filas deben quedar diligenciadas</strong>: si no se va a subir archivo, marque <strong>No aplica</strong> o <strong>Pendiente por aportar</strong>. Si el soporte no aparece en la lista, use <strong>"Agregar otro documento al expediente"</strong>; se creara una nueva fila para seleccionarlo y subirlo.</div>

        <div id="vc6_3_avaluo_box" class="alert alert-light border mb-3" style="display:none">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <div><i class="bi bi-folder"></i> <strong>Documentos:</strong> <span id="vc6_3_avaluo_label">--</span></div>
            <div class="ms-auto small text-secondary">Los archivos se guardan por usuario en <code>assets/uploads/valuatoria/checklist/user_&lt;id&gt;/&lt;documento&gt;/</code></div>
          </div>
        </div>

        <div class="d-flex gap-2 mb-3 align-items-center">
          <button type="button" class="btn btn-success btn-sm" id="vc6_3_btn_agregar">
            <i class="bi bi-plus-circle"></i> Agregar otro documento al expediente
          </button>
          <span class="small text-secondary">La nueva fila y su archivo se guardan para este usuario y este avaluo. Los PDF y las imagenes cargadas se incorporan automaticamente al PDF completo del informe.</span>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-sm avp-table" id="vc6_3_checklist_tabla">
            <thead class="table-primary">
              <tr>
                <th style="width:30px">#</th>
                <th>Documento</th>
                <th>Que permite verificar</th>
                <th>Factor que fortalece</th>
                <th style="width:170px">Estado analista</th>
                <th style="width:360px">Carga de archivo / soporte</th>
              </tr>
            </thead>
            <tbody id="vc6_3_checklist_body">
              <tr>
                <td colspan="6" class="text-center text-secondary">Cargando checklist documental...</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div id="vc6_3_estado" class="small text-secondary mt-2">Pendiente por inicializar checklist documental.</div>

        <div class="mt-3 small text-secondary">
          <i class="bi bi-info-circle"></i> Los documentos aqui cargados alimentan la trazabilidad del dictamen y sustentan las conclusiones tecnicas.
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s6_4">Continuar a 6.5 Antecedentes y motivo</button>
        </div>
      </div>

      <div id="s6_4" class="avp-subsheet">
        <div class="alert alert-info" role="alert" style="margin-bottom:10px">
          <strong>Este es el lugar para redactar los antecedentes, el problema y la razon por la cual se solicita el avaluo de posesion.</strong>
          Registre solamente la informacion particular del expediente: origen de la solicitud, hechos y cronologia, partes, proceso o autoridad, derecho que se valora, razon por la que el avaluo urbano no es suficiente y documentos que soportan el relato. La metodologia AHP y las formulas las genera automaticamente el numeral 10.
        </div>
        <div class="alert alert-warning py-2" role="alert" style="margin-bottom:10px">
          <strong>Importante para futuros avaluos:</strong> el contenido se guarda de manera independiente por usuario y por avaluo. El sistema no reutiliza antecedentes de otro expediente.
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;align-items:center">
          <button type="button" class="btn btn-success btn-sm" id="avp_contexto_guardar">
            <i class="bi bi-save"></i> Guardar contexto
          </button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="avp_contexto_cargar">
            <i class="bi bi-arrow-clockwise"></i> Recargar
          </button>
          <button type="button" class="btn btn-outline-primary btn-sm" id="avp_contexto_insertar_guia">
            <i class="bi bi-card-text"></i> Insertar estructura para nuevo avaluo
          </button>
          <span id="avp_contexto_estado" class="small text-secondary ms-2"></span>
        </div>
        <textarea id="avp_contexto_editor"></textarea>
        <div class="mt-2 small text-secondary">
          <i class="bi bi-info-circle"></i> Este texto alimenta directamente la seccion 2, “Antecedentes del caso y relacion con el avaluo urbano”, del numeral 10. Debe guardarlo antes de cerrar la version del numeral 9.
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="svc" data-vc-tab="tab_factores">Continuar al numeral 7 - Factores</button>
        </div>
      </div>

    </div>
  </section>

  <script>
    (function () {
      function ubicarGestorEncargoEnNumeral6() {
        var host = document.getElementById('avp_encargo_posesion_host');
        var gestor = document.getElementById('vc7_avaluo_ref_box');
        if (!host || !gestor || gestor.parentElement === host) return;
        host.innerHTML = '';
        host.appendChild(gestor);
        gestor.classList.remove('mb-3');
        var label = gestor.querySelector('label[for="vc7_avaluo_referencia"]');
        if (label) label.innerHTML = '<i class="bi bi-folder2-open"></i> Encargo / avaluo de posesion activo';
      }
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ubicarGestorEncargoEnNumeral6, {once:true});
      else ubicarGestorEncargoEnNumeral6();
    })();
  </script>

  <section id="s7" class="avp-sheet">
    <h3>7) Variables y subfactores</h3>
    <div class="avp-note">Modulo 7 habilitado. Configura y valida subfactores antes de enviar a matrices AHP.</div>
    <div class="avp-card">
      <div class="avp-subtabs">
        <button type="button" class="avp-subtab active" data-subsheet="s7_1">7.1 Base de subfactores</button>
        <button type="button" class="avp-subtab" data-subsheet="s7_6">7.6 Validacion final</button>
      </div>
      <div id="s7_1" class="avp-subsheet active">
        <div class="avp-note" style="margin-bottom:8px">
          Proceso del modulo 7:
          1) 7.1 Crear/editar subfactores por cada factor.
          2) 7.6 Validar cobertura y consistencia.
          3) Enviar al modulo 8 para matrices y validacion.
        </div>
        <div class="avp-note" style="margin-bottom:8px">
          <strong>Importante:</strong> al desactivar un factor, sus subfactores no entran a la matriz AHP. Si eliges 4 de 6 factores, el sistema debe guardar esos 4 y cargar solo sus subfactores activos para calificacion. La naturaleza del subfactor ayuda a explicar la intensidad, pero el peso se calcula con AHP.
        </div>
        <div class="avp-grid" style="grid-template-columns:320px 1fr">
          <div class="avp-field">
            <label>Factor padre</label>
            <select id="codigo_factor_padre_selector">
              <?php foreach ($variablesActivasSeed as $vAct): ?>
                <?php $fc = strtoupper(trim((string)($vAct['codigo_variable'] ?? '')));
                if ($fc === '') continue; ?>
                <option value="<?= e($fc) ?>"><?= e($fc) ?> - <?= e((string)($vAct['nombre_variable'] ?? $fc)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="avp-help">Selecciona el factor y edita sus subfactores activos.</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin:8px 0">
          <button type="button" class="btn btn-outline-primary btn-sm" id="btn_subf_agregar">Agregar subfactor</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_subf_duplicar">Duplicar subfactor</button>
          <button type="button" class="btn btn-outline-warning btn-sm" id="btn_subf_desactivar">Desactivar subfactor</button>
          <button type="button" class="btn btn-outline-info btn-sm" id="btn_subf_restaurar_base">Restaurar base</button>
          <button type="button" class="btn btn-success btn-sm" id="btn_subf_guardar_validar">Guardar y validar</button>
          <button type="button" class="btn btn-primary btn-sm" id="btn_subf_enviar_ahp">Enviar subfactores a AHP</button>
        </div>
        <div id="subfactores_validacion_msg" class="avp-help" style="margin-bottom:8px"></div>
        <input type="hidden" id="subfactores_modelo_json" value="<?= $jsonEncodeSafe($subfactoresModeloSeed) ?>">
        <div id="subfactores_ficha_container">
          <div class="avp-table-wrap">
            <table class="avp-table" style="min-width:1300px">
              <thead>
                <tr>
                  <th>Factor</th>
                  <th>Codigo</th>
                  <th>Subfactor</th>
                  <th title="Directa: aumenta incidencia; Inversa: reduce o contrapesa incidencia; Mixta: depende del contexto probatorio.">Naturaleza</th>
                  <th>Activo</th>
                  <th>Definicion</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($subfactoresVisiblesSeed as $s): ?>
                  <tr>
                    <td><?= e((string)($s['codigo_factor_padre'] ?? '')) ?></td>
                    <td><?= e((string)($s['codigo_subfactor'] ?? '')) ?></td>
                    <td><?= e((string)($s['nombre_subfactor'] ?? '')) ?></td>
                    <td><?= e((string)($s['naturaleza_subfactor'] ?? 'Directa')) ?></td>
                    <td><?= e((string)($s['subfactor_activo'] ?? 'SI')) ?></td>
                    <td><?= e((string)($s['definicion_subfactor'] ?? '')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div class="avp-field" style="margin-top:8px">
          <label>Salida JSON de subfactores activos</label>
          <textarea id="subfactores_salida_json" rows="6" class="ahp-readonly" readonly></textarea>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
          <button type="button" class="btn btn-outline-primary btn-sm js-next-subsheet" data-next="s7_6">Continuar a 7.6 Validacion final</button>
        </div>
      </div>
      <div id="s7_6" class="avp-subsheet">
        <div id="subfactores_resumen_validacion" class="avp-help" style="margin-bottom:8px">Resumen: <?= e((string)count($subfactoresActivosSeed)) ?> subfactores activos.</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="btn btn-outline-primary btn-sm" id="btn_subf_validar_s7_6">Validar subfactores</button>
          <button type="button" class="btn btn-outline-success btn-sm" id="btn_subf_enviar_ahp_s7_6">Enviar subfactores a AHP</button>
          <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s8_6">Ir al modulo 8</button>
        </div>
      </div>
    </div>
  </section>

  <section id="s8" class="avp-sheet">
    <h3>8) Matrices y validacion</h3>
    <div class="avp-note">Modulo 8 habilitado. Revisa panorama de matrices, consistencia y alertas de validacion.</div>
    <div class="avp-card">
      <div class="avp-subtabs">
        <button type="button" class="avp-subtab active" data-subsheet="s8_6">8.6 Matrices por nivel</button>
        <button type="button" class="avp-subtab" data-subsheet="s8m_7">8.7 Controles</button>
        <button type="button" class="avp-subtab" data-subsheet="s8m_8">8.8 Advertencia</button>
      </div>
      <div id="s8_6" class="avp-subsheet active">
        <div class="avp-note" style="margin-bottom:8px">
          Proceso del modulo 8:
          1) 8.6 Revisar panorama y semaforos.
          2) 8.7 Validar cobertura de evaluadores.
          3) 8.8 Confirmar advertencias antes de integrar origen.
        </div>
        <div id="s8_matrices_panorama" class="avp-help">Panorama general de matrices.</div>
        <div class="avp-table-wrap" style="margin-top:8px">
          <table class="avp-table">
            <thead>
              <tr>
                <th>Nivel</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody id="s8_matrices_nivel_body">
              <tr>
                <td>Factores activos</td>
                <td><?= e((string)count($variablesActivasSeed)) ?></td>
              </tr>
              <?php foreach ($variablesActivasSeed as $v): ?>
                <?php $fc = strtoupper((string)($v['codigo_variable'] ?? '')); ?>
                <tr>
                  <td>Subfactores activos <?= e($fc) ?></td>
                  <td><?= e((string)($subfactoresActivosPorFactor[$fc] ?? 0)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="avp-table-wrap" style="margin-top:8px">
          <table class="avp-table">
            <thead>
              <tr>
                <th>Perspectiva</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody id="s8_matrices_perspectiva_body">
              <?php
              $nEvalAct = 0;
              $nProp = 0;
              $nPo = 0;
              $nNeu = 0;
              foreach ($evaluadoresModeloSeed as $ev) {
                $activo = strtoupper((string)($ev['evaluador_activo'] ?? 'SI')) === 'SI';
                if (!$activo) continue;
                $nEvalAct++;
                $p = strtoupper((string)($ev['califica_propietario'] ?? 'NO')) === 'SI';
                $po = strtoupper((string)($ev['califica_poseedor'] ?? 'NO')) === 'SI';
                if ($p) $nProp++;
                if ($po) $nPo++;
                if ($p && $po) $nNeu++;
              }
              ?>
              <tr>
                <td>Propietario</td>
                <td>Evaluadores activos: <?= e((string)$nProp) ?></td>
              </tr>
              <tr>
                <td>Poseedor</td>
                <td>Evaluadores activos: <?= e((string)$nPo) ?></td>
              </tr>
              <tr>
                <td>Juicio directo</td>
                <td>Evaluadores con juicio directo completo: <?= e((string)$nNeu) ?></td>
              </tr>
              <tr>
                <td>Total</td>
                <td>Evaluadores activos: <?= e((string)$nEvalAct) ?></td>
              </tr>
            </tbody>
          </table>
        </div>
        <div id="s8_matriz_validacion" class="avp-help" style="margin-top:8px">Validacion inicial cargada. Puedes ajustar variables, subfactores y evaluadores para recalcular.</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
          <button type="button" class="btn btn-outline-primary btn-sm js-next-subsheet" data-next="s8m_7">Continuar a 8.7 Controles</button>
        </div>
      </div>
      <div id="s8m_7" class="avp-subsheet">
        <div class="avp-note">Panel de evaluadores para controlar cobertura metodologica (P/Po/N) y consistencia de asignacion.</div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
          <button type="button" class="btn btn-outline-primary btn-sm" id="btn_eval_add">Agregar evaluador</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_eval_dup">Duplicar ultimo</button>
          <button type="button" class="btn btn-outline-warning btn-sm" id="btn_eval_off">Desactivar por nombre</button>
          <button type="button" class="btn btn-success btn-sm" id="btn_eval_validate">Validar evaluadores</button>
        </div>
        <div id="evaluadores_msg" class="avp-help" style="margin-bottom:8px">Evaluadores cargados: <?= e((string)count($evaluadoresModeloSeed)) ?>.</div>
        <div id="evaluadores_container">
          <?php if ($evaluadoresModeloSeed === []): ?>
            <div class="avp-note">Aun no hay evaluadores guardados en este avaluo.</div>
          <?php else: ?>
            <div class="avp-table-wrap">
              <table class="avp-table" style="min-width:1100px">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Profesion</th>
                    <th>Rol</th>
                    <th>P</th>
                    <th>Po</th>
                    <th>N</th>
                    <th>Activo</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($evaluadoresModeloSeed as $ix => $ev): ?>
                    <?php
                    $p = strtoupper((string)($ev['califica_propietario'] ?? 'NO')) === 'SI' ? 'SI' : 'NO';
                    $po = strtoupper((string)($ev['califica_poseedor'] ?? 'NO')) === 'SI' ? 'SI' : 'NO';
                    $nn = ($p === 'SI' && $po === 'SI') ? 'SI' : 'NO';
                    $act = strtoupper((string)($ev['evaluador_activo'] ?? 'SI')) === 'SI' ? 'SI' : 'NO';
                    ?>
                    <tr>
                      <td><?= e((string)($ix + 1)) ?></td>
                      <td><?= e((string)($ev['nombre_evaluador'] ?? '')) ?></td>
                      <td><?= e((string)($ev['profesion_evaluador'] ?? '')) ?></td>
                      <td><?= e((string)($ev['rol_evaluador'] ?? '')) ?></td>
                      <td><?= e($p) ?></td>
                      <td><?= e($po) ?></td>
                      <td><?= e($nn) ?></td>
                      <td><?= e($act) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
          <button type="button" class="btn btn-outline-primary btn-sm js-next-subsheet" data-next="s8m_8">Continuar a 8.8 Advertencia</button>
        </div>
      </div>
      <div id="s8m_8" class="avp-subsheet">
        <p class="avp-mini">Advertencias metodologicas y criterios de uso tecnico.</p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
          <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s9">Ir al modulo 9</button>
        </div>
      </div>
    </div>
  </section>

  <section id="s9" class="avp-sheet">
    <h3>9) Integracion de origen y salida</h3>
    <div class="avp-note">Modulo 9 habilitado. Integra datos de origen, trazabilidad y previsualizacion final.</div>
    <div class="avp-card">
      <div class="avp-note" style="margin-bottom:8px">
        Proceso del modulo 9:
        1) Seleccionar y cargar origen urbano.
        2) Verificar previsualizacion de trazabilidad.
        3) Continuar al modulo 10 para consolidacion final.
      </div>
      <div class="avp-grid" style="grid-template-columns:1fr auto">
        <div class="avp-field">
          <label>Origen urbano</label>
          <select id="origen_urbano_clave_select">
            <option value="">Seleccione origen...</option>
            <?php foreach (($origenUrbanoPosesion['lista'] ?? []) as $row): ?>
              <?php
              $clave = trim((string)($row['clave'] ?? ''));
              if ($clave === '') continue;
              $labelOrigen = trim((string)($row['label'] ?? ''));
              if ($labelOrigen === '') {
                $nombreOrigen = trim((string)($row['nombre_avaluo'] ?? ''));
                $consecOrigen = trim((string)($row['consecutivo'] ?? ''));
                $solOrigen = trim((string)($row['solicitante'] ?? ''));
                $partesOrigen = $nombreOrigen !== '' ? [$nombreOrigen, $consecOrigen] : array_filter([$consecOrigen, $solOrigen], static fn($v): bool => trim((string)$v) !== '');
                $labelOrigen = implode(' | ', array_filter($partesOrigen, static fn($v): bool => trim((string)$v) !== ''));
              }
              ?>
              <option value="<?= e($clave) ?>"><?= e($labelOrigen !== '' ? $labelOrigen : $clave) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:flex;align-items:end">
          <button type="button" class="btn btn-outline-primary btn-sm" id="btn_cargar_origen_urbano">Cargar origen urbano</button>
        </div>
      </div>
      <div id="s9_origen_preview" class="avp-help">Sin previsualizacion disponible.</div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
        <button type="button" class="btn btn-primary btn-sm js-next-subsheet" data-next="s2">Ir al modulo 10</button>
      </div>
    </div>
  </section>

  <section id="s1" class="avp-sheet">
    <h3>1) Datos base y alcance</h3>
    <div class="avp-note">Cada perito emite un juicio directo sobre el caso. Los coeficientes finales ponderan el valor comercial base.</div>
    <div class="avp-grid">
      <div class="avp-field"><label>Valor comercial del inmueble</label><input id="valor_comercial_base" name="valor_comercial_base" type="number" step="0.01"></div>
      <div class="avp-field"><label>Fecha valor comercial</label><input id="fecha_valor_comercial" name="fecha_valor_comercial" type="date"></div>
      <div class="avp-field"><label>Escenario/rango</label><select id="escenario_rango" name="escenario_rango">
          <option value="A">A</option>
          <option value="B">B</option>
          <option value="C">C</option>
        </select></div>
      <div class="avp-field"><label>Coeficiente minimo</label><input id="coeficiente_minimo" name="coeficiente_minimo" type="number" step="0.0001" value="0.10"></div>
      <div class="avp-field"><label>Coeficiente maximo</label><input id="coeficiente_maximo" name="coeficiente_maximo" type="number" step="0.0001" value="0.35"></div>
    </div>
    <div class="avp-guide">
      <table>
        <thead>
          <tr>
            <th>Escenario</th>
            <th>Rango</th>
            <th>Interpretacion</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td><span class="avp-chip avp-chip-a">A - Riesgo alto</span></td>
            <td>0.10 - 0.35</td>
            <td>Realizacion debil del derecho de posesion.</td>
          </tr>
          <tr>
            <td><span class="avp-chip avp-chip-b">B - Riesgo medio</span></td>
            <td>0.35 - 0.60</td>
            <td>Realizacion intermedia.</td>
          </tr>
          <tr>
            <td><span class="avp-chip avp-chip-c">C - Riesgo bajo</span></td>
            <td>0.60 - 0.85</td>
            <td>Realizacion fuerte.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="avp-guide">
      <table>
        <thead>
          <tr>
            <th>Fundamento</th>
            <th>Descripcion tecnica</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Escala de Saaty (AHP)</td>
            <td>Compara pares de criterios: 1 (igual), 3 (moderada), 5 (fuerte), 7 (muy fuerte), 9 (extrema), y reciprocos 1/3, 1/5, 1/7, 1/9.</td>
          </tr>
          <tr>
            <td>Objetivo</td>
            <td>Transformar juicios cualitativos en pesos cuantitativos verificables para dictamen tecnico.</td>
          </tr>
          <tr>
            <td>Consistencia estadistica</td>
            <td>Se valida con lambda maximo, CI y CR para asegurar coherencia tecnica de los juicios pareados.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <section id="s2" class="avp-sheet">
    <div class="avp-subtabs" id="s2_steps">
      <button type="button" class="avp-subtab active" data-s2-step="10_1">10.1 Peritos consultados</button>
      <button type="button" class="avp-subtab" data-s2-step="10_2">10.2 Calificacion factores</button>
      <button type="button" class="avp-subtab" data-s2-step="10_3">10.3 Consolidacion de factores</button>
      <button type="button" class="avp-subtab" data-s2-step="10_4">10.4 Subfactores secuenciales</button>
      <button type="button" class="avp-subtab" data-s2-step="10_5">10.5 Resultados finales</button>
    </div>
    <details open data-s2-step="10_1">
      <summary>10.1 Peritos consultados</summary>
      <div class="acc-body avp-card">
        <div class="avp-grid">
          <div class="avp-field"><label>Perito</label><select id="h9_perito_sel">
              <?php foreach ($evaluadoresModeloSeed as $ev): ?>
                <?php if (trim((string)($ev['nombre_evaluador'] ?? '')) === '') continue; ?>
                <option value="<?= e((string)$ev['nombre_evaluador']) ?>"><?= e((string)$ev['nombre_evaluador']) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="avp-field"><label>Escenario</label><select id="h9_esc_sel">
              <option value="directo">Juicio directo del perito sobre el caso</option>
            </select></div>
          <div class="avp-field"><label>Fecha calificacion</label><input id="h9_fecha_calificacion" type="datetime-local"></div>
        </div>
        <div class="avp-grid" style="margin-top:8px">
          <div class="avp-field"><label>Nombre entrevistador</label><input id="h9_int_nombre" type="text"></div>
          <div class="avp-field"><label>CC</label><input id="h9_int_cc" type="text"></div>
          <div class="avp-field"><label>Celular</label><input id="h9_int_cel" type="text"></div>
        </div>
        <div class="avp-field" style="margin-top:8px"><label>Email</label><input id="h9_int_email" type="email"></div>
        <div class="avp-card" style="margin-top:10px;padding:12px">
          <h5 style="margin:0 0 8px">Gestion de peritos (10.1)</h5>
          <div class="avp-grid">
            <div class="avp-field"><label>Nombre perito</label><input id="ev_nombre" type="text"></div>
            <div class="avp-field"><label>Profesion</label><input id="ev_profesion" type="text"></div>
            <div class="avp-field"><label>Rol</label><select id="ev_rol">
                <option value="Consultado">Consultado</option>
                <option value="Principal">Principal</option>
                <option value="Apoyo">Apoyo</option>
              </select></div>
          </div>
          <div class="avp-grid" style="margin-top:8px">
            <div class="avp-field"><label>Email</label><input id="ev_email" type="email"></div>
            <div class="avp-field"><label>Celular</label><input id="ev_celular" type="text"></div>
            <div class="avp-field"><label>Ciudad</label><input id="ev_ciudad" type="text"></div>
          </div>
          <div class="avp-grid" style="margin-top:8px">
            <div class="avp-field"><label>Tipo documento</label><input id="ev_doc_tipo" type="text"></div>
            <div class="avp-field"><label>Numero documento</label><input id="ev_doc_numero" type="text"></div>
            <div class="avp-field"><label>Estado</label><select id="ev_activo">
                <option value="SI">SI</option>
                <option value="NO">NO</option>
              </select></div>
          </div>
          <div class="avp-grid" style="margin-top:8px">
            <div class="avp-field"><label>Tipo evaluador</label><input id="ev_tipo" type="text" value="Perito valuador"></div>
            <div class="avp-field"><label>Peso</label><input id="ev_peso" type="number" step="0.01" value="1"></div>
            <div class="avp-field"><label>Buscar perito guardado</label><select id="ev_buscar">
                <option value="">Seleccione perito guardado...</option>
              </select></div>
          </div>
          <div class="avp-grid" style="margin-top:8px">
            <div class="avp-field"><label>Registro</label><input id="ev_registro" type="text"></div>
            <div class="avp-field"><label>Entidad</label><input id="ev_entidad" type="text"></div>
            <div class="avp-field"><label>Experiencia (anios)</label><input id="ev_experiencia" type="text"></div>
          </div>
          <div class="avp-grid" style="margin-top:8px">
            <div class="avp-field"><label>Especialidad</label><input id="ev_especialidad" type="text"></div>
            <div class="avp-field" style="grid-column:span 2"><label>Observaciones</label><input id="ev_obs" type="text"></div>
          </div>
          <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:8px">
            <label><input id="ev_p" type="checkbox" checked> Califica P</label>
            <label><input id="ev_po" type="checkbox" checked> Califica Po</label>
            <label><input id="ev_n" type="checkbox" checked disabled> Juicio directo del perito sobre el caso</label>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
            <button type="button" class="btn btn-primary btn-sm" id="btn_add_eval">Guardar perito</button>
            <button type="button" class="btn btn-success btn-sm" id="btn_add_eval_next">Guardar perito y pasar a 10.2</button>
            <button type="button" class="btn btn-outline-primary btn-sm" id="btn_cargar_eval">Cargar perito guardado</button>
            <button type="button" class="btn btn-outline-info btn-sm" id="btn_update_eval">Modificar perito seleccionado</button>
            <button type="button" class="btn btn-outline-danger btn-sm" id="btn_del_eval_sel">Eliminar perito seleccionado</button>
            <button type="button" class="btn btn-outline-danger btn-sm" id="btn_del_eval">Eliminar perito cargado</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_last_eval">Cargar ultimo diligenciado</button>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <button type="button" class="btn btn-success btn-sm" id="h9_btn_add_int">Guardar entrevistador</button>
          <button type="button" class="btn btn-outline-primary btn-sm" id="h9_btn_add_int_next">Guardar entrevistador y pasar a 10.2</button>
          <button type="button" class="btn btn-outline-info btn-sm" id="h9_btn_update_int">Modificar entrevistador seleccionado</button>
          <button type="button" class="btn btn-outline-danger btn-sm" id="h9_btn_del_int">Eliminar entrevistador seleccionado</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="h9_btn_last_int">Cargar ultimo entrevistador</button>
          <button type="button" class="btn btn-outline-danger btn-sm" id="h9_btn_reset_int">Limpiar entrevistador</button>
        </div>
        <div style="margin-top:8px">
          <select id="h9_int_sel_101" class="form-select form-select-sm">
            <option value="">Seleccione entrevistador...</option>
          </select>
          <select id="h9_entrevistador_sel" class="form-select form-select-sm" style="margin-top:8px">
            <option value="">Seleccione entrevistador...</option>
          </select>
        </div>
        <div class="avp-table-wrap" style="margin-top:8px">
          <table class="avp-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Perito</th>
                <th>Profesion</th>
                <th>Rol</th>
                <th>P</th>
                <th>Po</th>
                <th>N</th>
                <th>Activo</th>
              </tr>
            </thead>
            <tbody id="eval_tbody">
              <?php foreach ($evaluadoresModeloSeed as $ix => $ev): ?>
                <?php
                $p = strtoupper((string)($ev['califica_propietario'] ?? 'NO')) === 'SI' ? 'SI' : 'NO';
                $po = strtoupper((string)($ev['califica_poseedor'] ?? 'NO')) === 'SI' ? 'SI' : 'NO';
                $nn = ($p === 'SI' && $po === 'SI') ? 'SI' : 'NO';
                $act = strtoupper((string)($ev['evaluador_activo'] ?? 'SI')) === 'SI' ? 'SI' : 'NO';
                ?>
                <tr>
                  <td><?= e((string)($ix + 1)) ?></td>
                  <td><?= e((string)($ev['nombre_evaluador'] ?? '')) ?></td>
                  <td><?= e((string)($ev['profesion_evaluador'] ?? '')) ?></td>
                  <td><?= e((string)($ev['rol_evaluador'] ?? '')) ?></td>
                  <td><?= e($p) ?></td>
                  <td><?= e($po) ?></td>
                  <td><?= e($nn) ?></td>
                  <td><?= e($act) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </details>
    <details data-s2-step="10_2">
      <summary>10.2 Calificacion factores</summary>
      <div class="acc-body avp-card">
        <div id="h9_subf_peritos_tabs" class="h9-perito-toprow"></div>
        <div class="avp-help" id="h9_alerta_consistencia">Diligencia las matrices P y Po por perito para actualizar consistencia en tiempo real.</div>
        <div id="h9_factor_focus" class="avp-card" style="padding:10px;margin-top:8px"></div>
        <div id="h9_pregunta_ahp" class="avp-note">Pregunta guiada AHP</div>
        <div id="h9_pairs_editor"></div>
        <div id="h9_perito_seleccion" class="avp-card" style="margin-top:10px;padding:10px">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div>
              <strong>Seleccion del perito</strong>
              <div class="small text-secondary">El perito decide cuantos y cuales factores y subfactores evaluara. Por defecto se incluyen los 4 minimos. Si ya calificaste algo, esa seleccion ya quedo fijada.</div>
            </div>
            <div class="d-flex gap-2">
              <button type="button" class="btn btn-outline-secondary btn-sm" id="h9_btn_sel_todos_factores">Marcar todos</button>
              <button type="button" class="btn btn-outline-secondary btn-sm" id="h9_btn_sel_limpiar">Solo minimos (4)</button>
              <button type="button" class="btn btn-success btn-sm" id="h9_btn_aplicar_activos">Aplicar seleccion</button>
            </div>
          </div>
          <div id="h9_perito_seleccion_lista"></div>
          <div id="h9_perito_seleccion_msg" class="small mt-2"></div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <button type="button" class="btn btn-success btn-sm" id="h9_btn_save_next_perito">Guardar y siguiente perito</button>
          <button type="button" class="btn btn-primary btn-sm" id="h9_btn_finish_peritos">Finalizar carga de peritos</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="h9_btn_restore_p">Limpiar juicio directo</button>
          <button type="button" class="btn btn-outline-secondary btn-sm" id="h9_btn_restore_po" style="display:none">Limpiar Po</button>
          <button type="button" class="btn btn-outline-danger btn-sm" id="h9_btn_reset_102">Reiniciar 10.2 desde cero</button>
        </div>
        <table class="avp-table" style="margin-top:8px">
          <tbody id="h9_calif_tbody"></tbody>
        </table>
        <div id="h9_subf_cuadre_msg" class="avp-help" style="margin-top:8px"></div>
      </div>
    </details>
    <details data-s2-step="10_3">
      <summary>10.3 Consolidacion de factores</summary>
      <div class="acc-body avp-card">
        <div id="s2_step_10_3">Resultado consolidado en construccion.</div>
      </div>
    </details>
    <details data-s2-step="10_4">
      <summary>10.4 Subfactores secuenciales</summary>
      <div class="acc-body avp-card">
        <div id="h9_resumen_matrices"></div>
      </div>
    </details>
    <details data-s2-step="10_5">
      <summary>10.5 Resultados finales</summary>
      <div class="acc-body avp-card">
        <div id="s2_step_10_5">Resultado final en construccion.</div>
      </div>
    </details>
    <input type="hidden" id="h9_entrevistas_json" value="{}">
    <input type="hidden" id="h9_calificaciones_json" value="{}">
    <input type="hidden" id="h9_consolidado_json" value="{}">
    <input type="hidden" id="h9_lista_bloqueada" value="">
    <input type="hidden" id="evaluadores_json" value="<?= $jsonEncodeSafe($evaluadoresModeloSeed) ?>">
    <input type="hidden" id="vc_checklist_documental_json" name="vc_checklist_documental_json" value="<?= $jsonEncodeSafe($checklistDocumentalSeed) ?>">
  </section>

  <script>
    window.avpShowS6 = function() {
      try {
        document.querySelectorAll('.avp-sheet').forEach(s => s.classList.remove('active'));
        const s6 = document.getElementById('s6');
        if (s6) {
          s6.classList.add('active');
          const sub = s6.querySelector('.avp-subsheet');
          if (sub) sub.classList.add('active');
        }
        document.querySelectorAll('.avp-tab').forEach(t => t.classList.remove('active'));
        const tab6 = document.querySelector('.avp-tab[data-sheet="s6"]');
        if (tab6) tab6.classList.add('active');
      } catch (err) {
        console.warn('avpShowS6 error:', err);
      }
    };

    function renderH9MatricesResumen() {
      const box = document.getElementById('h9_resumen_matrices');
      if (!box) return;
      refreshFactorOrder();
      const activosVars = (parseJsonSafe('variables_modelo_json', []) || []).filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI');
      const activosSub = (parseJsonSafe('subfactores_modelo_json', []) || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI');
      const evs = getEvaluadoresFromHidden().filter(r => String(r?.nombre_evaluador || '').trim() !== '' && String(r?.evaluador_activo || 'SI').toUpperCase() === 'SI');
      const completos = h9PeritosCompletosAmbos();
      const porFactor = {};
      activosSub.forEach(s => {
        const fc = String(s?.codigo_factor_padre || '').trim().toUpperCase();
        if (!fc) return;
        porFactor[fc] = (porFactor[fc] || 0) + 1;
      });
      const rows = factorOrder.map(fc => `<tr><td>${fc}</td><td>${String(factorMeta?.[fc]?.nombre||fc)}</td><td>${porFactor[fc]||0}</td></tr>`).join('');
      box.innerHTML = `
      <div class="avp-help" style="margin-bottom:8px">
        Peritos activos: <strong>${evs.length}</strong> | Peritos con juicio directo completo: <strong>${completos.length}</strong> |
        Factores activos: <strong>${activosVars.length}</strong> | Subfactores activos: <strong>${activosSub.length}</strong>
      </div>
      <div class="avp-table-wrap">
        <table class="avp-table" style="min-width:860px">
          <thead><tr><th>Factor</th><th>Nombre</th><th>Subfactores activos</th></tr></thead>
          <tbody>${rows || '<tr><td colspan="3">Sin factores activos.</td></tr>'}</tbody>
        </table>
      </div>
    `;
    }

    function h9RenderMatrizDefinitiva103() {
      const box = document.getElementById('s2_step_10_3');
      if (!box) return;
      refreshFactorOrder();
      const gm = (arr) => {
        const vals = (arr || []).map(Number).filter(v => Number.isFinite(v) && v > 0);
        if (!vals.length) return 1;
        const sumLog = vals.reduce((a, b) => a + Math.log(b), 0);
        return Math.exp(sumLog / vals.length);
      };
      const buildEsc = (esc) => {
        const peritos = getEvaluadoresFromHidden()
          .filter(r => String(r?.nombre_evaluador || '').trim() !== '')
          .filter(r => String(r?.evaluador_activo || 'SI').toUpperCase() === 'SI')
          .map(r => String(r?.nombre_evaluador || '').trim())
          .filter(nm => h9CanEvaluate(nm, 'directo') && h9IsPeritoComplete(nm, 'directo'));
        const m = factorOrder.length;
        if (!m || !peritos.length) return null;
        const all = h9LoadEntrevistas();
        const A = Array.from({
          length: m
        }, (_, i) => Array.from({
          length: m
        }, (_, j) => i === j ? 1 : 0));
        for (let i = 0; i < m; i++) {
          for (let j = i + 1; j < m; j++) {
            const vals = peritos.map(nm => {
              const k = h9Key(nm, 'directo');
              const v = Number(all?.[k]?.pairs?.[`${i}_${j}`] || 0);
              return (v > 0) ? v : 1;
            });
            const v = gm(vals);
            A[i][j] = v;
            A[j][i] = 1 / v;
          }
        }
        const st = ahpFromMatrixExact(A);
        return {
          peritos,
          A,
          st
        };
      };
      const renderMatrix = (title, pack) => {
        if (!pack) return `<div class="avp-note">${title}: sin peritos completos para consolidar.</div>`;
        const m = factorOrder.length;
        let html = `<div class="avp-card" style="padding:10px"><h5 style="margin:0 0 6px">${title}</h5>`;
        html += `<div class="avp-mini" style="margin-bottom:6px">Peritos incluidos (${pack.peritos.length}): ${pack.peritos.join(', ')}</div>`;
        html += '<div class="avp-table-wrap"><table class="avp-table" style="min-width:980px"><thead><tr><th></th>';
        factorOrder.forEach(fc => {
          html += `<th>${fc}</th>`;
        });
        html += '</tr></thead><tbody>';
        for (let i = 0; i < m; i++) {
          html += `<tr><th>${factorOrder[i]}</th>`;
          for (let j = 0; j < m; j++) html += `<td>${Number(pack.A[i][j]||0).toFixed(6)}</td>`;
          html += '</tr>';
        }
        html += '</tbody></table></div>';
        const thr = getCRThresholdBySize(pack.st.m || m);
        const ok = (pack.st.m <= 2) || (pack.st.cr <= thr);
        const chips = ok ? '<span class="avp-chip avp-chip-c">OK</span>' : '<span class="avp-chip avp-chip-a">Revisar</span>';
        html += `<div class="avp-mini" style="margin-top:6px">${chips} lambda=${fmt6(pack.st.lambda)} | CI=${fmt6(pack.st.ci)} | RI=${fmt6(pack.st.ri)} | CR=${fmt6(pack.st.cr)} | Umbral=${thr.toFixed(4)}</div>`;
        html += `<div class="avp-mini" style="margin-top:4px">Vector propio: ${(pack.st.w||[]).map((w,i)=>`${factorOrder[i]} ${(w*100).toFixed(2)}%`).join(' | ')}</div>`;
        html += '</div>';
        return html;
      };
      const d = buildEsc('directo');
      box.innerHTML = renderMatrix('Consolidado del juicio directo de los peritos', d);
    }

    function h9RenderResultadoFinal105() {
      const box = document.getElementById('s2_step_10_5');
      if (!box) return;
      refreshFactorOrder();
      const completos = h9PeritosCompletosAmbos();
      const vars = (parseJsonSafe('variables_modelo_json', []) || []).filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI');
      const subf = (parseJsonSafe('subfactores_modelo_json', []) || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI');
      const listo = completos.length >= 3 && vars.length >= 1 && subf.length >= 1;
      const estado = listo ? '<span class="avp-chip avp-chip-c">Listo para entregable</span>' : '<span class="avp-chip avp-chip-a">Pendiente de completar</span>';
      box.innerHTML = `
      <div class="avp-card" style="padding:12px">
        <h5 style="margin:0 0 8px">10.5 Resultado final de validacion</h5>
        <div style="margin-bottom:8px">${estado}</div>
        <ul style="margin:0;padding-left:18px">
          <li>Peritos con juicio directo completo: <strong>${completos.length}</strong> (minimo requerido: 3).</li>
          <li>Factores activos: <strong>${vars.length}</strong>.</li>
          <li>Subfactores activos: <strong>${subf.length}</strong>.</li>
          <li>Peritos completos detectados: <strong>${completos.join(', ') || 'Ninguno'}</strong>.</li>
        </ul>
      </div>
    `;
    }

    function h9RenderPanelRobusto102() {}

    function h9RenderGuiaFactores() {}

    function h9RenderPeritoSubhojas() {}

    function h9RenderHistorial() {}

    function h9ApplyLiteInterviewMode() {}
    const form = document.getElementById('form_avaluo_posesion') || document.querySelector('form');
    const autosaveStatus = document.getElementById('autosave_status') || document.getElementById('avp_autosave_status');
    let autosaveBusy = false;
    let autosaveTimer = null;
    const n = (v) => {
      const x = Number(String(v ?? '').replace(',', '.'));
      return Number.isFinite(x) ? x : 0;
    };
    const riMap = {
      1: 0,
      2: 0,
      3: 0.58,
      4: 0.9,
      5: 1.12,
      6: 1.24,
      7: 1.32,
      8: 1.41,
      9: 1.45,
      10: 1.49,
      11: 1.51,
      12: 1.48,
      13: 1.56,
      14: 1.57,
      15: 1.59
    };
    const saatyOpts = [
      ['1/9', 1 / 9],
      ['1/8', 1 / 8],
      ['1/7', 1 / 7],
      ['1/6', 1 / 6],
      ['1/5', 1 / 5],
      ['1/4', 1 / 4],
      ['1/3', 1 / 3],
      ['1/2', 1 / 2],
      ['1', 1],
      ['2', 2],
      ['3', 3],
      ['4', 4],
      ['5', 5],
      ['6', 6],
      ['7', 7],
      ['8', 8],
      ['9', 9]
    ];
    const ranges = {
      A: {
        min: 0.40,
        max: 0.55,
        label: 'Rango A: afectacion baja (40%-55%)'
      },
      B: {
        min: 0.30,
        max: 0.45,
        label: 'Rango B: afectacion media (30%-45%)'
      },
      C: {
        min: 0.20,
        max: 0.35,
        label: 'Rango C: afectacion alta (20%-35%)'
      }
    };
    const factorNamesByCode = <?= json_encode($factorNamesByCodePhp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const factorDefs = <?= json_encode($factorDefsPhp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const variablesBaseSeed = <?= json_encode($variablesModeloSeed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const subfactoresBaseSeed = <?= json_encode($subfactoresModeloSeed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const avpAvaluoActivoClave = <?= json_encode($avaluoActivoClave, JSON_UNESCAPED_UNICODE) ?>;
    const avpAvaluoActivoInfo = <?= json_encode($avaluoActivoInfo ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const avpChecklistSeed = <?= json_encode($checklistDocumentalSeed ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const avpPeritosResponsablesSeed = <?= json_encode($peritosResponsablesSeed ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const avpVcGuardarVarsUrl = <?= json_encode(ruta_url('valuatoria-valoracion-cualitativa-guardar-variables'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const avpVcGuardarSubfUrl = <?= json_encode(ruta_url('valuatoria-valoracion-cualitativa-guardar-subfactores'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const evaluadoresBaseSeed = <?= json_encode($evaluadoresModeloSeed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const origenUrbanoLista = <?= json_encode(array_values((array)($origenUrbanoPosesion['lista'] ?? [])), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const urbanoOrigenMap = {};
    (Array.isArray(origenUrbanoLista) ? origenUrbanoLista : []).forEach(r => {
      const clave = String(r?.clave || '').trim();
      if (!clave) return;
      urbanoOrigenMap[clave] = r;
    });
    window.urbanoOrigenMap = urbanoOrigenMap;

    function readVariablesModeloActual() {
      try {
        const raw = document.getElementById('variables_modelo_json')?.value || '';
        const parsed = raw ? JSON.parse(raw) : null;
        if (Array.isArray(parsed) && parsed.length) return parsed;
      } catch (e) {}
      return Array.isArray(variablesBaseSeed) ? variablesBaseSeed : [];
    }

    function computeFactorOrder() {
      const rows = readVariablesModeloActual()
        .map((r, idx) => ({
          code: String(r?.codigo_variable || '').trim().toUpperCase(),
          ord: Number(r?.orden_variable || idx + 1),
          active: String(r?.variable_activa || 'SI').toUpperCase() !== 'NO'
        }))
        .filter(r => r.code !== '');
      const active = rows.filter(r => r.active).sort((a, b) => a.ord - b.ord).map(r => r.code);
      const all = rows.sort((a, b) => a.ord - b.ord).map(r => r.code);
      const mapKeys = Object.keys(factorNamesByCode || {}).map(k => String(k || '').trim().toUpperCase()).filter(Boolean);
      const candidates = active.length ? active : (all.length ? all : mapKeys);
      const finalList = candidates.length ? candidates : ['F1', 'F2', 'F3', 'F4', 'F5', 'F6'];
      const unique = [...new Set(finalList)];
      if (active.length) {
        return unique.filter(c => active.includes(c));
      }
      return unique.slice(0, Math.max(4, unique.length));
    }
    let factorOrder = computeFactorOrder();

    function refreshFactorOrder() {
      factorOrder = computeFactorOrder();
      return factorOrder;
    }
    const factorMeta = (() => {
      const m = {};
      (Array.isArray(variablesBaseSeed) ? variablesBaseSeed : []).forEach(r => {
        const c = String(r?.codigo_variable || '').trim().toUpperCase();
        if (!c) return;
        m[c] = {
          nombre: String(r?.nombre_variable || factorNamesByCode?.[c] || c),
          descripcion: String(r?.definicion_variable || '')
        };
      });
      Object.keys(factorNamesByCode || {}).forEach(c => {
        const cc = String(c || '').trim().toUpperCase();
        if (!cc) return;
        if (!m[cc]) m[cc] = {
          nombre: String(factorNamesByCode[c] || cc),
          descripcion: ''
        };
      });
      return m;
    })();
    const factorWeightsAHP = {};
    factorOrder.forEach(c => {
      factorWeightsAHP[c] = 1 / Math.max(1, factorOrder.length);
    });
    const subfactorWeightsAHP = {};
    const LS_EVAL_CATALOG = 'avp_eval_catalog_v1';
    const LS_EVAL_DRAFT = 'avp_eval_draft_v1';
    const LS_INT_LIST = 'avp_int_list_v1';
    const LS_INT_DRAFT = 'avp_int_draft_v1';

    function parseJsonSafe(id, fallback) {
      const el = document.getElementById(id);
      if (!el) return fallback;
      try {
        const raw = String(el.value || '').trim();
        if (raw === '') return fallback;
        const parsed = JSON.parse(raw);
        return parsed ?? fallback;
      } catch (e) {
        return fallback;
      }
    }

    function setJsonSafe(id, val) {
      const el = document.getElementById(id);
      if (!el) return;
      try {
        el.value = JSON.stringify(val ?? null);
      } catch (e) {
        el.value = '[]';
      }
      el.dispatchEvent(new Event('input', {
        bubbles: true
      }));
      el.dispatchEvent(new Event('change', {
        bubbles: true
      }));
    }

    function normalizeCelular(v) {
      const t = String(v || '').trim();
      if (!t) return '';
      const hasPlus = t.startsWith('+');
      const digits = t.replace(/\D+/g, '');
      return hasPlus ? ('+' + digits) : digits;
    }

    function normalizeCiudad(v) {
      return String(v || '')
        .toLowerCase()
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/\b\w/g, (x) => x.toUpperCase());
    }

    function uiLoading(t, m) {
      const box = document.getElementById('h9_alerta_consistencia');
      if (!box) return;
      box.className = 'avp-help avp-warn';
      box.textContent = `${String(t||'Procesando')} ${m?'- '+String(m):''}`;
    }

    function uiCloseLoading() {
      updateH9LecturaAuto();
    }

    function uiAlert(t, m, type) {
      const box = document.getElementById('h9_alerta_consistencia');
      if (box) {
        const cls = (type === 'success') ? 'avp-ok' : ((type === 'warning' || type === 'error') ? 'avp-warn' : 'avp-help');
        box.className = 'avp-help ' + cls;
        box.textContent = `${String(t||'Aviso')}: ${String(m||'')}`;
      }
    }

    function setEvalButtonsBusy(busy) {
      const ids = [
        'btn_add_eval', 'btn_add_eval_next', 'btn_update_eval', 'btn_del_eval_sel', 'btn_del_eval', 'btn_last_eval', 'btn_cargar_eval',
        'h9_btn_add_int', 'h9_btn_add_int_next', 'h9_btn_update_int', 'h9_btn_del_int', 'h9_btn_last_int'
      ];
      ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.disabled = !!busy;
      });
    }

    function sanitizeEvaluadorRow(ev) {
      const p = String(ev?.califica_propietario || 'NO').toUpperCase() === 'SI' ? 'SI' : 'NO';
      const po = String(ev?.califica_poseedor || 'NO').toUpperCase() === 'SI' ? 'SI' : 'NO';
      return {
        nombre_evaluador: String(ev?.nombre_evaluador || '').trim(),
        tipo_evaluador: String(ev?.tipo_evaluador || 'Perito valuador'),
        profesion_evaluador: String(ev?.profesion_evaluador || ''),
        tipo_documento: String(ev?.tipo_documento || ''),
        numero_documento: String(ev?.numero_documento || ''),
        correo_electronico: String(ev?.correo_electronico || ''),
        celular_evaluador: normalizeCelular(String(ev?.celular_evaluador || '')),
        ciudad_residencia: normalizeCiudad(String(ev?.ciudad_residencia || '')),
        anios_experiencia: String(ev?.anios_experiencia || ''),
        especialidad_principal: String(ev?.especialidad_principal || ''),
        registro_acreditacion: String(ev?.registro_acreditacion || ''),
        entidad_evaluador: String(ev?.entidad_evaluador || ''),
        rol_evaluador: String(ev?.rol_evaluador || 'Consultado'),
        califica_propietario: p,
        califica_poseedor: po,
        califica_neutral: (p === 'SI' && po === 'SI') ? 'SI' : 'NO',
        factores_asignados: String(ev?.factores_asignados || ''),
        subfactores_asignados: String(ev?.subfactores_asignados || ''),
        peso_evaluador: String(ev?.peso_evaluador || '1'),
        observaciones_evaluador: String(ev?.observaciones_evaluador || ''),
        evaluador_activo: String(ev?.evaluador_activo || 'SI').toUpperCase() === 'NO' ? 'NO' : 'SI',
        _ts: Number(ev?._ts || Date.now())
      };
    }

    function mergeEvaluadoresByName(rows) {
      const map = new Map();
      (Array.isArray(rows) ? rows : []).forEach(r => {
        const clean = sanitizeEvaluadorRow(r);
        const key = normalizeKey(clean.nombre_evaluador || '');
        if (!key) return;
        map.set(key, clean);
      });
      return [...map.values()];
    }

    function getEvaluadoresFromHidden() {
      const raw = parseJsonSafe('evaluadores_json', []);
      const base = (Array.isArray(raw) && raw.length) ? raw : evaluadoresBaseSeed;
      return mergeEvaluadoresByName(base);
    }

    function setEvaluadoresToHidden(rows) {
      const clean = mergeEvaluadoresByName(rows);
      setJsonSafe('evaluadores_json', clean);
      if (typeof window.updateS85Panorama === 'function') window.updateS85Panorama();
      return clean;
    }

    function getEvaluadoresCatalog() {
      let cat = [];
      try {
        const raw = String(localStorage.getItem(LS_EVAL_CATALOG) || '');
        if (raw) cat = JSON.parse(raw);
      } catch (e) {}
      return mergeEvaluadoresByName([...(Array.isArray(cat) ? cat : []), ...getEvaluadoresFromHidden()]);
    }

    function setEvaluadoresCatalog(rows) {
      const clean = mergeEvaluadoresByName(rows);
      try {
        localStorage.setItem(LS_EVAL_CATALOG, JSON.stringify(clean));
      } catch (e) {}
      return clean;
    }

    function addEvaluadorToCatalog(ev) {
      const cat = getEvaluadoresCatalog();
      cat.push(sanitizeEvaluadorRow(ev));
      setEvaluadoresCatalog(cat);
    }

    function removeEvaluadorFromCatalogByName(nombre) {
      const key = normalizeKey(nombre || '');
      const out = getEvaluadoresCatalog().filter(r => normalizeKey(r?.nombre_evaluador || '') !== key);
      setEvaluadoresCatalog(out);
    }

    function getEvaluadoresLookupList() {
      return mergeEvaluadoresByName([...getEvaluadoresCatalog(), ...getEvaluadoresFromHidden()]);
    }

    function selectLookupByName(nombre) {
      const sel = document.getElementById('ev_buscar');
      if (!sel) return;
      const key = normalizeKey(nombre || '');
      if (!key) {
        sel.value = '';
        return;
      }
      const opt = [...sel.options].find(o => String(o.value || '') === key);
      if (opt) {
        sel.value = key;
        return;
      }
      const extra = document.createElement('option');
      extra.value = key;
      extra.textContent = String(nombre || '');
      sel.appendChild(extra);
      sel.value = key;
    }

    function fillEvaluadoresLookup() {
      const sel = document.getElementById('ev_buscar');
      if (!sel) return;
      const prev = String(sel.value || '');
      const list = getEvaluadoresLookupList();
      sel.innerHTML = '<option value="">Seleccione perito guardado...</option>';
      list.forEach(r => {
        const name = String(r?.nombre_evaluador || '').trim();
        if (!name) return;
        const opt = document.createElement('option');
        opt.value = normalizeKey(name);
        const prof = String(r?.profesion_evaluador || '').trim();
        opt.textContent = prof ? `${name} - ${prof}` : name;
        sel.appendChild(opt);
      });
      if (prev && [...sel.options].some(o => o.value === prev)) sel.value = prev;
    }

    function setEvaluadorFormFromPayload(ev) {
      const r = sanitizeEvaluadorRow(ev || {});
      const set = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.value = String(v ?? '');
      };
      set('ev_nombre', r.nombre_evaluador);
      set('ev_tipo', r.tipo_evaluador);
      set('ev_profesion', r.profesion_evaluador);
      set('ev_doc_tipo', r.tipo_documento);
      set('ev_doc_numero', r.numero_documento);
      set('ev_email', r.correo_electronico);
      set('ev_celular', r.celular_evaluador);
      set('ev_ciudad', r.ciudad_residencia);
      set('ev_experiencia', r.anios_experiencia);
      set('ev_especialidad', r.especialidad_principal);
      set('ev_rol', r.rol_evaluador);
      set('ev_registro', r.registro_acreditacion);
      set('ev_entidad', r.entidad_evaluador);
      set('ev_peso', r.peso_evaluador || '1');
      set('ev_activo', r.evaluador_activo);
      set('ev_obs', r.observaciones_evaluador);
      const ep = document.getElementById('ev_p');
      if (ep) ep.checked = r.califica_propietario === 'SI';
      const epo = document.getElementById('ev_po');
      if (epo) epo.checked = r.califica_poseedor === 'SI';
      const en = document.getElementById('ev_n');
      if (en) en.checked = (r.califica_propietario === 'SI' && r.califica_poseedor === 'SI');
      selectLookupByName(r.nombre_evaluador);
    }

    function getEscenarioCount(rows) {
      const yn = (v) => String(v || '').toUpperCase() === 'SI';
      const list = Array.isArray(rows) ? rows : [];
      return {
        p: list.filter(r => yn(r?.califica_propietario)).length,
        po: list.filter(r => yn(r?.califica_poseedor)).length,
        n: list.filter(r => yn(r?.califica_propietario) && yn(r?.califica_poseedor)).length
      };
    }

    function purgeIncompleteEvaluadores() {
      const rows = getEvaluadoresFromHidden().filter(r => String(r?.nombre_evaluador || '').trim() !== '');
      setEvaluadoresToHidden(rows);
    }

    function saveEvaluadorDraft(row) {
      try {
        localStorage.setItem(LS_EVAL_DRAFT, JSON.stringify(sanitizeEvaluadorRow(row || {})));
      } catch (e) {}
    }

    function loadEvaluadorDraft() {
      try {
        const raw = String(localStorage.getItem(LS_EVAL_DRAFT) || '');
        if (!raw) return null;
        return sanitizeEvaluadorRow(JSON.parse(raw));
      } catch (e) {
        return null;
      }
    }

    function loadEvaluadorFromCatalog() {
      const sel = document.getElementById('ev_buscar');
      if (!sel) return;
      const key = String(sel.value || '').trim();
      if (!key) return;
      const row = getEvaluadoresLookupList().find(r => normalizeKey(r?.nombre_evaluador || '') === key);
      if (!row) return;
      setEvaluadorFormFromPayload(row);
      saveEvaluadorDraft(row);
      uiAlert('Perito cargado', `Cargado: ${String(row.nombre_evaluador||'')}`, 'success');
    }

    function getEntrevistadores() {
      try {
        const raw = String(localStorage.getItem(LS_INT_LIST) || '');
        const arr = raw ? JSON.parse(raw) : [];
        return Array.isArray(arr) ? arr : [];
      } catch (e) {
        return [];
      }
    }

    function setEntrevistadores(rows) {
      const clean = (Array.isArray(rows) ? rows : []).map(r => ({
        nombre: String(r?.nombre || '').trim(),
        cc: String(r?.cc || '').trim(),
        celular: normalizeCelular(String(r?.celular || '')),
        email: String(r?.email || '').trim(),
        _ts: Number(r?._ts || Date.now())
      })).filter(r => r.nombre !== '');
      try {
        localStorage.setItem(LS_INT_LIST, JSON.stringify(clean));
      } catch (e) {}
    }

    function saveEntrevistadorDraft(row) {
      try {
        localStorage.setItem(LS_INT_DRAFT, JSON.stringify(row || {}));
      } catch (e) {}
    }

    function loadEntrevistadorDraft() {
      try {
        const raw = String(localStorage.getItem(LS_INT_DRAFT) || '');
        if (!raw) return null;
        return JSON.parse(raw);
      } catch (e) {
        return null;
      }
    }

    function getCurrentEntrevistadorPayload() {
      return {
        nombre: String(document.getElementById('h9_int_nombre')?.value || '').trim(),
        cc: String(document.getElementById('h9_int_cc')?.value || '').trim(),
        celular: normalizeCelular(String(document.getElementById('h9_int_cel')?.value || '').trim()),
        email: String(document.getElementById('h9_int_email')?.value || '').trim(),
        _ts: Date.now()
      };
    }

    function setEntrevistadorFormFromPayload(row) {
      const set = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.value = String(v ?? '');
      };
      set('h9_int_nombre', String(row?.nombre || ''));
      set('h9_int_cc', String(row?.cc || ''));
      set('h9_int_cel', normalizeCelular(String(row?.celular || '')));
      set('h9_int_email', String(row?.email || ''));
    }

    function fillEntrevistadorSelectors() {
      const arr = getEntrevistadores();
      const fill = (id) => {
        const sel = document.getElementById(id);
        if (!sel) return;
        const prev = String(sel.value || '');
        sel.innerHTML = '<option value="">Seleccione entrevistador...</option>';
        arr.forEach((r, idx) => {
          const opt = document.createElement('option');
          opt.value = String(idx);
          opt.textContent = r.cc ? `${r.nombre} | CC ${r.cc}` : r.nombre;
          sel.appendChild(opt);
        });
        if (prev && [...sel.options].some(o => o.value === prev)) sel.value = prev;
      };
      fill('h9_int_sel_101');
      fill('h9_entrevistador_sel');
    }

    function hydrateEntrevistadorEn102() {
      const sel = document.getElementById('h9_entrevistador_sel');
      const idx = Number(sel?.value || -1);
      const arr = getEntrevistadores();
      if (!Number.isInteger(idx) || idx < 0 || !arr[idx]) return;
      setEntrevistadorFormFromPayload(arr[idx]);
    }

    function h9Key(perito, escenario) {
      return `${normalizeKey(perito||'')}|directo`;
    }

    function h9LoadEntrevistas() {
      const o = parseJsonSafe('h9_entrevistas_json', {});
      return (o && typeof o === 'object' && !Array.isArray(o)) ? o : {};
    }

    function h9SaveEntrevistas(o) {
      setJsonSafe('h9_entrevistas_json', o || {});
    }

    function h9LoadCalif() {
      const o = parseJsonSafe('h9_calificaciones_json', {});
      return (o && typeof o === 'object' && !Array.isArray(o)) ? o : {};
    }

    function h9SaveCalif(o) {
      setJsonSafe('h9_calificaciones_json', o || {});
    }

    function h9LoadConsolidado() {
      const o = parseJsonSafe('h9_consolidado_json', {});
      return (o && typeof o === 'object' && !Array.isArray(o)) ? o : {};
    }

    function h9SaveConsolidado(o) {
      setJsonSafe('h9_consolidado_json', o || {});
    }

    function h9IsVirtualPerito(v) {
      return /^__PERITO_SLOT_[1-6]__$/.test(String(v || '').trim());
    }

    function h9VirtualPeritoLabel(v) {
      const m = String(v || '').trim().match(/^__PERITO_SLOT_([1-6])__$/);
      return m ? `Perito ${m[1]}` : String(v || '');
    }

    function h9IsPeritoComplete(perito, escenario) {
      refreshFactorOrder();
      const name = String(perito || '').trim();
      if (!name) return false;
      const all = h9LoadEntrevistas();
      const map = ((all[h9Key(name, escenario)] || {}).pairs || {});
      const totalPairs = (factorOrder.length * (factorOrder.length - 1)) / 2;
      if (totalPairs <= 0) return false;
      let done = 0;
      for (let i = 0; i < factorOrder.length; i++) {
        for (let j = i + 1; j < factorOrder.length; j++) {
          if (Number(map[`${i}_${j}`] || 0) > 0) done++;
        }
      }
      return done === totalPairs;
    }

    function h9PeritosCompletosAmbos() {
      const rows = getEvaluadoresFromHidden();
      return rows.map(r => String(r.nombre_evaluador || '').trim()).filter(Boolean).filter(nm => h9IsPeritoComplete(nm, 'directo'));
    }

    function h9CanEvaluate(perito, escenario) {
      const name = String(perito || '').trim();
      if (!name) return false;
      const row = getEvaluadoresFromHidden().find(r => normalizeKey(r?.nombre_evaluador || '') === normalizeKey(name));
      if (!row) return false;
      const directo = String(row.califica_directo || row.califica_propietario || row.califica_poseedor || 'SI').toUpperCase();
      return directo === 'SI';
    }

    function h9IsReadyToInterview() {
      const rows = getEvaluadoresFromHidden().filter(r => String(r?.evaluador_activo || '').toUpperCase() === 'SI');
      const hasDir = rows.some(r => {
        const v = String(r?.califica_directo || r?.califica_propietario || r?.califica_poseedor || 'SI').toUpperCase();
        return v === 'SI';
      });
      const vars = parseJsonSafe('variables_modelo_json', []);
      const subf = parseJsonSafe('subfactores_modelo_json', []);
      const nVars = (Array.isArray(vars) ? vars : []).filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI').length;
      const nSub = (Array.isArray(subf) ? subf : []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI').length;
      return hasDir && nVars >= 1 && nSub >= 1;
    }

    function money(v) {
      const x = Number(v || 0);
      const nrm = Number.isFinite(x) ? x : 0;
      return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        maximumFractionDigits: 0
      }).format(nrm);
    }

    function refreshH9ActivosPanorama() {
      if (typeof window.updateS85Panorama === 'function') window.updateS85Panorama();
    }
    let avpPersistTimer = null;
    const escapeHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[c] || c);

    const avpPeritoResponsableEstado = {
      rows: Array.isArray(avpPeritosResponsablesSeed) ? JSON.parse(JSON.stringify(avpPeritosResponsablesSeed)) : []
    };
    const renderPeritosResponsables = () => {
      const host = document.getElementById('avp_perito_responsable_lista');
      const estado = document.getElementById('avp_perito_responsable_estado');
      if (!host) return;
      if (!avpPeritoResponsableEstado.rows.length) {
        host.innerHTML = '<div class="avp-note">No hay firmantes registrados. Use "Agregar otro firmante" o "Usar perito principal de Peritos Consultados".</div>';
      } else {
        host.innerHTML = avpPeritoResponsableEstado.rows.map((row, idx) => {
          const nombre = String(row.nombre || '').trim();
          const profesion = String(row.profesion || '').trim();
          const celular = String(row.celular || '').trim();
          const raa = String(row.raa || '').trim();
          const email = String(row.email || '').trim();
          const raad = String(row.raad_nombre || '').trim();
          const raadUrl = String(row.raad_url || row.raad_ruta || '').trim();
          const raadLink = raadUrl ? `<a href="${escapeHtml(raadUrl)}" target="_blank" rel="noopener">Ver RAAD</a>` : '<span class="text-secondary">Sin RAAD cargado</span>';
          const numero = idx + 1;
          return `
          <div class="avp-card mb-2" data-perito-index="${idx}" style="padding:12px">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
              <strong>Firmante ${numero}</strong>
              <button type="button" class="btn btn-sm btn-outline-danger" data-perito-remove="${idx}">Quitar firmante</button>
            </div>
            <div class="avp-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
              <div><label class="form-label">Nombre completo</label><input class="form-control" type="text" data-perito-field="nombre" value="${escapeHtml(nombre)}" placeholder="Nombre y apellido"></div>
              <div><label class="form-label">Profesion</label><input class="form-control" type="text" data-perito-field="profesion" value="${escapeHtml(profesion)}" placeholder="Ej. Ingeniero Industrial"></div>
              <div><label class="form-label">Celular</label><input class="form-control" type="tel" data-perito-field="celular" value="${escapeHtml(celular)}" placeholder="+57 300 000 0000"></div>
              <div><label class="form-label">RAA / Registro</label><input class="form-control" type="text" data-perito-field="raa" value="${escapeHtml(raa)}" placeholder="RAA-001"></div>
              <div><label class="form-label">Correo</label><input class="form-control" type="email" data-perito-field="email" value="${escapeHtml(email)}" placeholder="perito@dominio.com"></div>
              <div>
                <label class="form-label">RAAD (Registro Avaluador)</label>
                <input class="form-control" type="file" accept="application/pdf,image/*" data-perito-file="${idx}">
                <div class="small mt-1">Archivo cargado: ${raadLink}</div>
              </div>
            </div>
            <div class="small mt-2" data-perito-msg="${idx}">${raad ? 'RAAD cargado correctamente.' : 'Sin RAAD cargado. Adjunte el documento para validar el certificado.'}</div>
          </div>`;
        }).join('');
      }
      if (estado) {
        const total = avpPeritoResponsableEstado.rows.length;
        const cargados = avpPeritoResponsableEstado.rows.filter((r) => String(r.raad_nombre || '').trim() !== '').length;
        estado.textContent = `Firmantes registrados: ${total}. RAADs cargados: ${cargados}/${total}.`;
        estado.className = 'small mt-2 ' + (total > 0 && cargados === total ? 'text-success' : 'text-warning');
      }
      host.querySelectorAll('[data-perito-remove]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const i = Number(btn.getAttribute('data-perito-remove') || 0);
          if (Number.isFinite(i)) {
            avpPeritoResponsableEstado.rows.splice(i, 1);
            renderPeritosResponsables();
          }
        });
      });
      host.querySelectorAll('[data-perito-field]').forEach((input) => {
        input.addEventListener('input', () => {
          const idx = Number(input.closest('[data-perito-index]')?.getAttribute('data-perito-index') || 0);
          const field = input.getAttribute('data-perito-field');
          if (!Number.isFinite(idx) || !field || !avpPeritoResponsableEstado.rows[idx]) return;
          avpPeritoResponsableEstado.rows[idx][field] = input.value;
        });
      });
      host.querySelectorAll('[data-perito-file]').forEach((input) => {
        if (input.dataset.bound === '1') return;
        input.dataset.bound = '1';
        input.addEventListener('change', () => {
          const idx = Number(input.getAttribute('data-perito-file') || 0);
          const file = input.files && input.files[0];
          if (!file) {
            return;
          }
          const msgEl = host.querySelector(`[data-perito-msg="${idx}"]`);
          const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '').trim();
          const url = (formProyecto && formProyecto.getAttribute('data-planos-leer-url')) || 'index.php?ruta=valuatoria-avaluo-posesion-subir-raad-perito';
          const data = new FormData();
          data.append('csrf_token', csrf);
          data.append('perito_index', String(idx));
          data.append('vc_avaluo_referencia_actual', String(document.getElementById('vc7_avaluo_referencia')?.value || document.getElementById('vc_avaluo_referencia_actual')?.value || '').trim());
          data.append('archivo', file);
          if (msgEl) {
            msgEl.textContent = 'Subiendo RAAD...';
            msgEl.className = 'small mt-2 text-secondary';
          }
          fetch(url, {
              method: 'POST',
              body: data,
              credentials: 'same-origin',
              headers: {
                'Accept': 'application/json'
              }
            })
            .then((res) => res.text().then((txt) => {
              try {
                return {
                  status: res.status,
                  payload: JSON.parse(txt)
                };
              } catch (e) {
                throw new Error('Respuesta no JSON (HTTP ' + res.status + '): ' + ((txt || '').slice(0, 180)));
              }
            }))
            .then(({
              status,
              payload
            }) => {
              if (!payload || !payload.ok) {
                throw new Error(payload?.mensaje || 'Error HTTP ' + status);
              }
              if (payload.meta) {
                avpPeritoResponsableEstado.rows[idx] = {
                  ...avpPeritoResponsableEstado.rows[idx],
                  ...payload.meta
                };
              }
              renderPeritosResponsables();
            })
            .catch((err) => {
              if (msgEl) {
                msgEl.textContent = err.message || 'No se pudo subir el RAAD.';
                msgEl.className = 'small mt-2 text-danger';
              }
            });
        });
      });
    };
    const guardarPeritosResponsables = () => {
      const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '').trim();
      const url = (typeof formAction === 'string' ? formAction : 'index.php?ruta=valuatoria-avaluo-posesion-guardar-borrador');
      const body = new URLSearchParams();
      body.append('csrf_token', csrf);
      body.append('peritos_responsables_json', JSON.stringify(avpPeritoResponsableEstado.rows));
      body.append('vc_avaluo_referencia_actual', String(document.getElementById('vc7_avaluo_referencia')?.value || document.getElementById('vc_avaluo_referencia_actual')?.value || '').trim());
      body.append('paso_activo', 'academia');
      fetch(url, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'Accept': 'application/json'
          },
          body: body.toString()
        })
        .then((res) => res.text().then((txt) => {
          try {
            return JSON.parse(txt);
          } catch (e) {
            throw new Error('HTTP ' + res.status + ' ' + ((txt || '').slice(0, 140)));
          }
        }))
        .then((payload) => {
          const msg = document.getElementById('avp_perito_responsable_estado');
          if (payload && payload.ok) {
            if (msg) {
              msg.textContent = 'Firmantes guardados correctamente.';
              msg.className = 'small mt-2 text-success';
            }
          } else {
            if (msg) {
              msg.textContent = (payload && payload.mensaje) || 'No se pudieron guardar los firmantes.';
              msg.className = 'small mt-2 text-danger';
            }
          }
        })
        .catch((err) => {
          const msg = document.getElementById('avp_perito_responsable_estado');
          if (msg) {
            msg.textContent = err.message || 'No se pudieron guardar los firmantes.';
            msg.className = 'small mt-2 text-danger';
          }
        });
    };
    const usarEvaluadorPrincipal = () => {
      const sel = document.getElementById('ev_nombre');
      const nombre = String(sel?.value || '').trim();
      if (!nombre) {
        alert('No hay perito principal seleccionado en el modulo de Peritos Consultados.');
        return;
      }
      if (!avpPeritoResponsableEstado.rows.length) {
        avpPeritoResponsableEstado.rows.push({});
      }
      avpPeritoResponsableEstado.rows[0].nombre = nombre;
      renderPeritosResponsables();
    };
    const initPeritosResponsables = () => {
      document.getElementById('avp_perito_responsable_agregar')?.addEventListener('click', () => {
        avpPeritoResponsableEstado.rows.push({
          nombre: '',
          profesion: '',
          celular: '',
          raa: '',
          email: ''
        });
        renderPeritosResponsables();
      });
      document.getElementById('avp_perito_responsable_usar_evaluador')?.addEventListener('click', usarEvaluadorPrincipal);
      document.getElementById('avp_perito_responsable_guardar')?.addEventListener('click', guardarPeritosResponsables);
      renderPeritosResponsables();
    };
    window.avpPeritoResponsableEstado = avpPeritoResponsableEstado;

    function avpPersistVariablesYSubfactores(opts) {
      const send = () => {
        avpPersistTimer = null;
        const vars = document.getElementById('variables_modelo_json')?.value || '[]';
        const subs = document.getElementById('subfactores_modelo_json')?.value || '[]';
        const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '').trim();
        const url = (typeof formAction === 'string' ? formAction : 'index.php?ruta=valuatoria-avaluo-posesion-guardar-borrador');
        const body = new URLSearchParams();
        body.append('csrf_token', csrf);
        body.append('variables_modelo_json', vars);
        body.append('subfactores_modelo_json', subs);
        body.append('paso_activo', 'academia');
        fetch(url, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: body.toString()
        }).then((res) => {
          if (opts && opts.okMsg) {
            try {
              console.info('Borrador AVP persistido:', res.status);
            } catch (e) {}
          }
        }).catch((err) => {
          console.error('No se pudo persistir el borrador AVP:', err);
        });
        const postTecnico = (url, campo, json) => {
          const b = new URLSearchParams();
          b.append('csrf_token', csrf);
          b.append('_token', csrf);
          b.append('vc_avaluo_referencia_actual', String(avpAvaluoActivoClave || ''));
          b.append(campo, JSON.stringify({
            posesion: JSON.parse(json || '[]')
          }));
          return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: b.toString()
          }).catch((err) => console.error('No se pudo sincronizar tabla tecnica ' + url, err));
        };
        try {
          postTecnico(avpVcGuardarVarsUrl, 'vc_variables_por_afectacion_json', vars)
            .then(() => postTecnico(avpVcGuardarSubfUrl, 'vc_subfactores_por_afectacion_json', subs));
        } catch (e) {
          console.error('No se pudo preparar sincronizacion tecnica VC:', e);
        }
      };
      if (avpPersistTimer) clearTimeout(avpPersistTimer);
      avpPersistTimer = setTimeout(send, 350);
    }

    function renderActivosSelector() {
      refreshFactorOrder();
      const host = document.getElementById('h9_perito_seleccion_lista');
      const msg = document.getElementById('h9_perito_seleccion_msg');
      if (!host) return;
      const vars = parseJsonSafe('variables_modelo_json', []);
      const subs = parseJsonSafe('subfactores_modelo_json', []);
      if (!Array.isArray(vars) || !Array.isArray(subs)) {
        host.innerHTML = '<div class="small text-warning">No se pudo leer la lista activa.</div>';
        return;
      }
      const activos = new Set(vars.filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI').map(r => String(r?.codigo_variable || '').trim().toUpperCase()));
      const factorMap = {};
      Object.entries(factorNamesByCode || {}).forEach(([k, v]) => {
        factorMap[String(k).trim().toUpperCase()] = String(v || k);
      });
      const orden = vars.slice().sort((a, b) => Number(a?.orden_variable || 0) - Number(b?.orden_variable || 0)).map(r => String(r?.codigo_variable || '').trim().toUpperCase()).filter(Boolean);
      const html = orden.map((fc, idx) => {
        const nombre = factorMap[fc] || fc;
        const isOn = activos.has(fc);
        const subsFactor = subs.filter(s => String(s?.codigo_factor_padre || '').trim().toUpperCase() === fc);
        const subsActivos = subsFactor.filter(s => String(s?.subfactor_activo || 'SI').toUpperCase() === 'SI').length;
        const subsHtml = subsFactor.map((s) => {
          const sc = String(s?.codigo_subfactor || '').trim().toUpperCase();
          const isSub = String(s?.subfactor_activo || 'SI').toUpperCase() === 'SI';
          return `<label class="d-flex align-items-center gap-2 mb-1" style="margin-left:24px">
          <input type="checkbox" class="h9_keep_subf" data-subf="${sc}" data-factor="${fc}"${isSub?' checked':''}${isOn?'':' disabled'}>
          <span>${escapeHtml(String(s?.codigo_subfactor||''))} - ${escapeHtml(String(s?.nombre_subfactor||''))}</span>
        </label>`;
        }).join('');
        return `
        <div class="border rounded p-2 mb-2" style="background:#f8fbff">
          <label class="d-flex align-items-center gap-2">
            <input type="checkbox" class="h9_keep_factor" data-factor="${fc}"${isOn?' checked':''}>
            <strong>${idx+1}. ${escapeHtml(fc)} - ${escapeHtml(nombre)}</strong>
            <span class="small text-secondary">(${subsActivos} subfactores activos)</span>
          </label>
          ${subsHtml}
        </div>`;
      }).join('');
      host.innerHTML = html || '<div class="small text-warning">Sin factores definidos en el modelo.</div>';
      if (msg) {
        const totalActivos = activos.size;
        const totalVars = vars.length;
        const totalSubsActivos = subs.filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI').length;
        msg.textContent = `Factores activos: ${totalActivos}/${totalVars}. Subfactores activos: ${totalSubsActivos}. Minimo recomendado: 4.`;
        msg.className = 'small mt-2 ' + (totalActivos >= 4 ? 'text-success' : 'text-warning');
      }
      host.querySelectorAll('.h9_keep_factor').forEach((chk) => {
        chk.addEventListener('change', () => {
          const factor = String(chk.getAttribute('data-factor') || '').toUpperCase();
          const subsFactor = [...host.querySelectorAll(`.h9_keep_subf[data-factor="${factor}"]`)];
          const algunoMarcado = subsFactor.some((sub) => sub.checked);
          subsFactor.forEach((sub) => {
            sub.disabled = !chk.checked;
            if (!chk.checked) sub.checked = false;
            if (chk.checked && !algunoMarcado) sub.checked = true;
          });
        });
      });
    }

    function applyLockToActivosEditors() {}

    function h9RenderPeritosTracker() {}

    function h9BindHistorialActions() {}

    function wireS2Wizard() {}

    function goToStep102() {
      document.querySelector('.avp-tab[data-sheet="s2"]')?.click();
      document.querySelector('#s2_steps [data-s2-step="10_2"]')?.click();
    }

    function syncS9BaseFromUrbano() {
      const sel = document.getElementById('origen_urbano_clave_select');
      if (!sel) return;
      const row = urbanoOrigenMap[String(sel.value || '').trim()];
      if (!row) return;
      const setIfExists = (id, val) => {
        const el = document.getElementById(id);
        if (!el) return;
        if (val === null || val === undefined) return;
        el.value = String(val);
      };
      if (String(document.getElementById('valor_comercial_base')?.value || '').trim() === '') {
        setIfExists('valor_comercial_base', row.valor_comercial ?? row.valor ?? '');
      }
      if (String(document.getElementById('fecha_valor_comercial')?.value || '').trim() === '') {
        setIfExists('fecha_valor_comercial', row.fecha_valor_comercial ?? row.fecha_valor ?? row.fecha ?? '');
      }
      if (String(document.getElementById('escenario_rango')?.value || '').trim() === '') {
        setIfExists('escenario_rango', row.escenario_rango ?? row.escenario ?? '');
      }
      if (String(document.getElementById('coeficiente_minimo')?.value || '').trim() === '') {
        setIfExists('coeficiente_minimo', row.coeficiente_minimo ?? row.coef_min ?? '');
      }
      if (String(document.getElementById('coeficiente_maximo')?.value || '').trim() === '') {
        setIfExists('coeficiente_maximo', row.coeficiente_maximo ?? row.coef_max ?? '');
      }
    }

    function syncPreguntasTextoPlano() {
      const out = [];
      for (let i = 1; i <= 13; i++) {
        const el = document.getElementById(`preg_${i}`);
        const txt = String(el?.value || '').trim();
        if (!txt) continue;
        out.push(`${i}. ${txt}`);
      }
      const target = document.getElementById('preguntas_texto_plano') || document.querySelector('[name=\"preguntas_texto_plano\"]');
      if (target) target.value = out.join('\n');
      return out.join('\n');
    }

    function syncDocumentosTextoPlano() {
      const out = [];
      const estados = [...document.querySelectorAll('.doc-estado')];
      estados.forEach((el, idx) => {
        const key = String(el?.getAttribute('data-doc') || el?.id || `doc_${idx+1}`);
        const est = String(el?.value || '').trim();
        const obsId = `doc_obs_${idx+1}`;
        const obs = String(document.getElementById(obsId)?.value || '').trim();
        if (!est && !obs) return;
        out.push(`${key}: ${est}${obs?` | ${obs}`:''}`);
      });
      const target = document.getElementById('documentos_texto_plano') || document.querySelector('[name=\"documentos_texto_plano\"]');
      if (target) target.value = out.join('\n');
      return out.join('\n');
    }

    function generarResumenPreguntas() {
      const resumen = syncPreguntasTextoPlano();
      const target = document.getElementById('resumen_preguntas') || document.querySelector('[name=\"resumen_preguntas\"]');
      if (target && String(target.value || '').trim() === '') {
        target.value = resumen;
      }
    }
    window.recargarDesdeAvaluoUrbano = function() {
      syncS9BaseFromUrbano();
      document.getElementById('origen_urbano_clave_select')?.dispatchEvent(new Event('change'));
    };

    function syncNeutralAutoFactorCalifs() {
      // Mantener por compatibilidad: en el esquema actual existe un solo escenario "directo".
      return;
    }

    function updateH9LecturaAuto() {
      const alertaBox = document.getElementById('h9_alerta_consistencia');
      if (!alertaBox) return;
      alertaBox.className = 'avp-help avp-warn';
      alertaBox.textContent = 'Diligencia el juicio directo de cada perito para actualizar consistencia en tiempo real.';
    }

    function syncEscenariosByPerito() {
      const per = document.getElementById('h9_perito_sel')?.value || '';
      const escSel = document.getElementById('h9_esc_sel');
      if (!escSel) return;
      escSel.value = 'directo';
    }

    function renderEvaluadoresH9() {
      purgeIncompleteEvaluadores();
      const tbody = document.getElementById('eval_tbody');
      if (!tbody) return;
      tbody.innerHTML = '';
      const rowsRaw = getEvaluadoresFromHidden();
      let rows = rowsRaw.filter(ev => String(ev.nombre_evaluador || '').trim() !== '');
      if (!rows.length) {
        const cat = getEvaluadoresCatalog();
        if (Array.isArray(cat) && cat.length) {
          rows = cat
            .map(ev => ({
              nombre_evaluador: String(ev.nombre_evaluador || '').trim(),
              tipo_evaluador: String(ev.tipo_evaluador || 'Perito valuador'),
              profesion_evaluador: String(ev.profesion_evaluador || ''),
              rol_evaluador: String(ev.rol_evaluador || 'Consultado'),
              califica_propietario: String(ev.califica_propietario || 'SI'),
              califica_poseedor: String(ev.califica_poseedor || 'SI'),
              califica_neutral: String(ev.califica_neutral || 'SI'),
              peso_evaluador: String(ev.peso_evaluador || '1'),
              evaluador_activo: String(ev.evaluador_activo || 'SI')
            }))
            .filter(ev => ev.nombre_evaluador !== '');
          if (rows.length) {
            setEvaluadoresToHidden(rows);
          }
        }
      }
      const nombreSeleccionado = normalizeKey(getEvalNameFromLookup() || (document.getElementById('ev_nombre')?.value || '').trim());
      rows.forEach((ev, idx) => {
        const p = String(ev.califica_propietario || '').toUpperCase() === 'SI' ? 'SI' : 'NO';
        const po = String(ev.califica_poseedor || '').toUpperCase() === 'SI' ? 'SI' : 'NO';
        const nn = String(ev.califica_neutral || '').toUpperCase() === 'SI' ? 'SI' : 'NO';
        const nombreEv = String(ev.nombre_evaluador || '').trim();
        const keyEv = normalizeKey(nombreEv);
        const tr = document.createElement('tr');
        tr.className = 'eval-row' + (nombreSeleccionado && keyEv === nombreSeleccionado ? ' is-selected' : '');
        tr.setAttribute('data-eval-name', nombreEv);
        tr.innerHTML = `<td>${idx+1}</td><td>${ev.nombre_evaluador||''}</td><td>${ev.profesion_evaluador||''}</td><td>${ev.rol_evaluador||''}</td><td>${p}</td><td>${po}</td><td>${nn}</td><td>${String(ev.evaluador_activo||'NO').toUpperCase()}</td>`;
        tr.addEventListener('click', () => {
          setEvaluadorFormFromPayload(ev);
          saveEvaluadorDraft(ev);
          fillEvaluadoresLookup();
          selectLookupByName(nombreEv);
          document.querySelectorAll('#eval_tbody tr.eval-row').forEach(x => x.classList.remove('is-selected'));
          tr.classList.add('is-selected');
        });
        tbody.appendChild(tr);
      });
      const conteo = getEscenarioCount(rows);
      const sel = document.getElementById('h9_perito_sel');
      const peritosConfirmados = (typeof avpPeritosConfirmadosParaSubfactores === 'function') ? avpPeritosConfirmadosParaSubfactores() : {
        rows: rows,
        scopeActive: false
      };
      const rowsParaSubfactor = peritosConfirmados.rows.length ? peritosConfirmados.rows : rows;
      if (sel) {
        const prev = sel.value;
        sel.innerHTML = '';
        rowsParaSubfactor.forEach((ev, idx) => {
          const nombre = String(ev.nombre_evaluador || '').trim();
          if (!nombre) return;
          const opt = document.createElement('option');
          opt.value = nombre;
          opt.textContent = nombre;
          sel.appendChild(opt);
        });
        if (!rowsParaSubfactor.length) {
          getEvaluadoresCatalog().forEach(ev => {
            const nombre = String(ev.nombre_evaluador || '').trim();
            if (!nombre) return;
            const opt = document.createElement('option');
            opt.value = nombre;
            opt.textContent = nombre;
            sel.appendChild(opt);
          });
        }
        if (prev && [...sel.options].some(o => o.value === prev)) sel.value = prev;
        if (prev && ![...sel.options].some(o => o.value === prev) && h9IsVirtualPerito(prev)) {
          const ov = document.createElement('option');
          ov.value = prev;
          ov.textContent = h9VirtualPeritoLabel(prev);
          sel.appendChild(ov);
          sel.value = prev;
        }
        if (!sel.value && sel.options.length > 0) sel.value = sel.options[0].value;
      }
      syncEscenariosByPerito();
      applyLockToActivosEditors();
      updateH9LecturaAuto();
      fillEvaluadoresLookup();
      h9RenderPeritosTracker();
      h9RenderSubfactorPeritoTabs();
    }
    window.renderEvaluadoresH9 = renderEvaluadoresH9;

    function forceHydratePeritosH9() {
      const sel = document.getElementById('h9_perito_sel');
      if (!sel) return;
      if (sel.options.length > 0) return;
      const names = new Set();
      const rows = getEvaluadoresFromHidden();
      rows.forEach(r => {
        const n = String(r?.nombre_evaluador || '').trim();
        if (n) names.add(n);
      });
      if (names.size === 0) {
        getEvaluadoresCatalog().forEach(r => {
          const n = String(r?.nombre_evaluador || '').trim();
          if (n) names.add(n);
        });
      }
      if (names.size === 0) {
        const evBuscar = document.getElementById('ev_buscar');
        if (evBuscar) {
          [...evBuscar.options].forEach(o => {
            const txt = String(o.textContent || '').trim();
            if (!txt || txt.toLowerCase().includes('seleccione')) return;
            const n = txt.split(' - ')[0].trim();
            if (n) names.add(n);
          });
        }
      }
      if (names.size > 0) {
        sel.innerHTML = '';
        [...names].forEach(n => {
          const opt = document.createElement('option');
          opt.value = n;
          opt.textContent = n;
          sel.appendChild(opt);
        });
        sel.value = sel.options[0]?.value || '';
      }
      if (sel.options.length === 0) {
        const nForm = String(document.getElementById('ev_nombre')?.value || '').trim();
        if (nForm) {
          const opt = document.createElement('option');
          opt.value = nForm;
          opt.textContent = nForm;
          sel.appendChild(opt);
          sel.value = nForm;
        }
      }
    }
    window.forceHydratePeritosH9 = forceHydratePeritosH9;

    function forceHydrateEntrevistadorH9() {
      fillEntrevistadorSelectors();
      const sel = document.getElementById('h9_entrevistador_sel');
      if (sel && sel.options.length <= 1) {
        const nombre = String(document.getElementById('h9_int_nombre')?.value || '').trim();
        const cc = String(document.getElementById('h9_int_cc')?.value || '').trim();
        const celular = normalizeCelular(String(document.getElementById('h9_int_cel')?.value || '').trim());
        const email = String(document.getElementById('h9_int_email')?.value || '').trim();
        if (nombre) {
          const arr = getEntrevistadores();
          const key = normalizeKey(nombre);
          const idx = arr.findIndex(x => normalizeKey(x?.nombre || '') === key);
          const row = {
            nombre,
            cc,
            celular,
            email
          };
          if (idx >= 0) arr[idx] = row;
          else arr.push(row);
          setEntrevistadores(arr);
          fillEntrevistadorSelectors();
        }
      }
      hydrateEntrevistadorEn102();
    }
    window.forceHydrateEntrevistadorH9 = forceHydrateEntrevistadorH9;

    function wireH9Lock() {
      const lockInput = document.getElementById('h9_lista_bloqueada');
      if (lockInput) lockInput.value = 'NO';
      applyLockToActivosEditors();
      refreshH9ActivosPanorama();
      renderActivosSelector();
      document.getElementById('h9_btn_aplicar_activos')?.addEventListener('click', () => {
        const vars = parseJsonSafe('variables_modelo_json', []);
        const sfs = parseJsonSafe('subfactores_modelo_json', []);
        if (!Array.isArray(vars) || !Array.isArray(sfs)) {
          alert('No se pudo leer la lista activa.');
          return;
        }
        const keepFactors = new Set([...document.querySelectorAll('.h9_keep_factor:checked')].map(x => String(x.getAttribute('data-factor') || '').toUpperCase()));
        const keepSubs = new Set([...document.querySelectorAll('.h9_keep_subf:checked')].map(x => String(x.getAttribute('data-subf') || '').toUpperCase()));
        vars.forEach(v => {
          const fc = String(v.codigo_variable || '').trim().toUpperCase();
          v.variable_activa = keepFactors.has(fc) ? 'SI' : 'NO';
        });
        sfs.forEach(s => {
          const fc = String(s.codigo_factor_padre || '').trim().toUpperCase();
          const sc = String(s.codigo_subfactor || '').trim().toUpperCase();
          if (!keepFactors.has(fc)) {
            s.subfactor_activo = 'NO';
            return;
          }
          s.subfactor_activo = keepSubs.has(sc) ? 'SI' : 'NO';
        });
        setJsonSafe('variables_modelo_json', vars);
        setJsonSafe('subfactores_modelo_json', sfs);
        refreshFactorOrder();
        refreshH9ActivosPanorama();
        renderActivosSelector();
        wireH9GuidedAHP();
        buildH9CalifTable();
        avpPersistVariablesYSubfactores();
        alert('Lista activa actualizada.');
      });
      document.getElementById('h9_btn_sel_todos_factores')?.addEventListener('click', () => {
        document.querySelectorAll('.h9_keep_factor').forEach((chk) => {
          chk.checked = true;
          chk.dispatchEvent(new Event('change'));
        });
        document.querySelectorAll('.h9_keep_subf').forEach((chk) => {
          chk.disabled = false;
          chk.checked = true;
        });
      });
      document.getElementById('h9_btn_sel_limpiar')?.addEventListener('click', () => {
        const checks = [...document.querySelectorAll('.h9_keep_factor')];
        checks.forEach((chk) => {
          chk.checked = false;
          chk.dispatchEvent(new Event('change'));
        });
        const activar = checks.slice(0, 4);
        activar.forEach((chk) => {
          chk.checked = true;
          chk.dispatchEvent(new Event('change'));
        });
        const activos = new Set(activar.map((chk) => String(chk.getAttribute('data-factor') || '').toUpperCase()));
        document.querySelectorAll('.h9_keep_subf').forEach((chk) => {
          const fc = String(chk.getAttribute('data-factor') || '').toUpperCase();
          chk.disabled = !activos.has(fc);
          chk.checked = activos.has(fc);
        });
      });
    }

    function getActiveSubRows() {
      const subs = parseJsonSafe('subfactores_modelo_json', []);
      const vars = parseJsonSafe('variables_modelo_json', []);
      const factoresActivos = new Set((Array.isArray(vars) ? vars : []).filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI').map(r => String(r?.codigo_variable || '').trim().toUpperCase()));
      return (Array.isArray(subs) ? subs : [])
        .filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI')
        .filter(r => factoresActivos.has(String(r?.codigo_factor_padre || '').trim().toUpperCase()))
        .map((r, idx) => ({
          name: String(r?.codigo_subfactor || ('S' + (idx + 1))) + ' - ' + String(r?.nombre_subfactor || ''),
          factor: String(r?.codigo_factor_padre || ''),
          tipo: String(r?.naturaleza_subfactor || 'Directa'),
          codigo: String(r?.codigo_subfactor || ''),
          descripcion: String(r?.definicion_subfactor || ''),
          children: [r],
          dataset: {
            factor: String(r?.codigo_factor_padre || ''),
            tipo: String(r?.naturaleza_subfactor || 'Directa')
          }
        }));
    }

    function buildH9CalifTable() {
      const tb = document.getElementById('h9_calif_tbody');
      if (!tb) return;
      tb.innerHTML = '';
      getActiveSubRows().forEach((r, ix) => {
        const name = String(r.name || '').trim();
        const nat = (r.dataset.tipo || 'Directa').trim();
        const tr = document.createElement('tr');
        const subCode = String(r.codigo || '').trim() || ((name.match(/^([A-Z0-9_\.]+)/) || [])[1] || `S${ix+1}`);
        tr.dataset.subfCode = subCode;
        tr.innerHTML = `
        <td>${ix+1}</td>
        <td>${name}</td>
        <td>${nat}</td>
        <td>
          <select class="h9-cump">
            <option value="">Seleccione</option>
            <option value="100">Cumple</option>
            <option value="50">Cumple parcialmente</option>
            <option value="0">No cumple</option>
          </select>
        </td>
        <td><input class="h9-score" type="number" readonly></td>
        <td><input class="h9-ajuste" type="number" readonly></td>
        <td><input class="h9-evid" type="text" placeholder="Evidencia minima"></td>
        <td><input class="h9-obs" type="text" placeholder="Observacion"></td>`;
        tb.appendChild(tr);
        const sel = tr.querySelector('.h9-cump');
        const evd = tr.querySelector('.h9-evid');
        const obs = tr.querySelector('.h9-obs');
        const scoreEl = tr.querySelector('.h9-score');
        const ajusteEl = tr.querySelector('.h9-ajuste');
        const persist = () => {
          const perito = document.getElementById('h9_perito_sel')?.value || '';
          const esc = document.getElementById('h9_esc_sel')?.value || 'directo';
          if (!perito) return;
          const all = h9LoadCalif();
          const k = h9Key(perito, esc);
          all[k] = all[k] || {};
          all[k][subCode] = {
            cumplimiento: sel.value || '',
            score: scoreEl.value || '',
            ajuste: ajusteEl.value || '',
            evidencia: evd.value || '',
            observacion: obs.value || ''
          };
          h9SaveCalif(all);
          h9ValidateSubfactorCuadre();
        };
        sel.addEventListener('change', () => {
          const s = Number(sel.value || 0);
          scoreEl.value = sel.value ? String(s) : '';
          let aj = s;
          if (nat.toLowerCase() === 'inversa') aj = 100 - s;
          ajusteEl.value = sel.value ? String(aj) : '';
          persist();
        });
        evd.addEventListener('input', persist);
        obs.addEventListener('input', persist);
      });
      h9ValidateSubfactorCuadre();
    }

    function h9ValidateSubfactorCuadre() {
      const box = document.getElementById('h9_subf_cuadre_msg');
      if (!box) return true;
      const rows = [...document.querySelectorAll('#h9_calif_tbody tr')];
      if (!rows.length) {
        box.className = 'avp-help avp-warn';
        box.textContent = 'Cuadre subfactores: sin filas activas.';
        return false;
      }
      let faltanCalif = 0,
        faltanEvid = 0;
      rows.forEach(tr => {
        const sel = tr.querySelector('.h9-cump');
        const evd = tr.querySelector('.h9-evid');
        const hasCalif = String(sel?.value || '').trim() !== '';
        const hasEvid = String(evd?.value || '').trim() !== '';
        if (!hasCalif) faltanCalif++;
        if (hasCalif && !hasEvid) faltanEvid++;
      });
      if (faltanCalif === 0 && faltanEvid === 0) {
        box.className = 'avp-help avp-ok';
        box.textContent = 'Cuadre subfactores: OK. Todas las filas tienen calificacion y evidencia minima.';
        return true;
      }
      box.className = 'avp-help avp-warn';
      box.textContent = `Cuadre subfactores: faltan ${faltanCalif} calificacion(es) y ${faltanEvid} evidencia(s) minima(s).`;
      return false;
    }

    function hydrateH9CalifForCurrent() {
      const perito = document.getElementById('h9_perito_sel')?.value || '';
      const esc = document.getElementById('h9_esc_sel')?.value || 'directo';
      const all = h9LoadCalif();
      const cur = (all[h9Key(perito, esc)] || {});
      document.querySelectorAll('#h9_calif_tbody tr').forEach(tr => {
        const code = tr.dataset.subfCode || '';
        const d = cur[code] || {};
        const sel = tr.querySelector('.h9-cump');
        const score = tr.querySelector('.h9-score');
        const ajuste = tr.querySelector('.h9-ajuste');
        const evd = tr.querySelector('.h9-evid');
        const obs = tr.querySelector('.h9-obs');
        if (sel) sel.value = d.cumplimiento || '';
        if (score) score.value = d.score || '';
        if (ajuste) ajuste.value = d.ajuste || '';
        if (evd) evd.value = d.evidencia || '';
        if (obs) obs.value = d.observacion || '';
      });
      h9ValidateSubfactorCuadre();
    }

    function h9RenderSubfactorPeritoTabs() {
      const host = document.getElementById('h9_subf_peritos_tabs');
      const sel = document.getElementById('h9_perito_sel');
      if (!host || !sel) return;
      let rows = getEvaluadoresFromHidden().filter(ev => {
        const n = String(ev?.nombre_evaluador || '').trim();
        const a = String(ev?.evaluador_activo || 'NO').toUpperCase() === 'SI';
        return n && a;
      });
      if (typeof avpPeritosConfirmadosParaSubfactores === 'function') {
        const conf = avpPeritosConfirmadosParaSubfactores();
        if (conf.rows.length) {
          const set = new Set(conf.rows.map(r => avpPeritoKey(r?.nombre_evaluador || '')));
          rows = rows.filter(r => set.has(avpPeritoKey(r?.nombre_evaluador || '')));
        }
      }
      const names = rows.map(r => String(r.nombre_evaluador || '').trim());
      host.innerHTML = '';
      if (!names.length) {
        host.innerHTML = '<span class="avp-warn">No hay peritos activos para 10.4.</span>';
        return;
      }
      const active = String(sel.value || names[0]).trim();
      names.forEach((name, ix) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-sm ' + (name === active ? 'btn-primary' : 'btn-outline-primary');
        btn.textContent = `Perito ${ix+1}`;
        btn.title = name;
        btn.addEventListener('click', () => {
          sel.value = name;
          sel.dispatchEvent(new Event('change'));
          h9RenderSubfactorPeritoTabs();
        });
        host.appendChild(btn);
      });
      const meta = document.createElement('span');
      meta.className = 'avp-mini';
      meta.style.marginLeft = '8px';
      meta.textContent = `Seleccionado: ${active}`;
      host.appendChild(meta);
    }

    function wireH9GuidedAHP() {
      refreshFactorOrder();
      const qa = document.getElementById('h9_pregunta_ahp');
      if (!qa) return;
      const pairsHost = document.getElementById('h9_pairs_editor');
      const focusHost = document.getElementById('h9_factor_focus');
      const pairs = [];
      for (let i = 0; i < factorOrder.length; i++) {
        for (let j = i + 1; j < factorOrder.length; j++) pairs.push([i, j]);
      }
      let factorIdx = 0;
      let jumpPair = window.h9JumpPair || null;
      try {
        const s = Number(localStorage.getItem('h9_factor_idx') || 0);
        if (Number.isFinite(s) && s >= 0 && s < Math.max(1, factorOrder.length - 1)) factorIdx = s;
      } catch (e) {}
      const alertaBox = document.getElementById('h9_alerta_consistencia');
      if (alertaBox && typeof avpPeritosInconsistentes === 'function') {
        const inconsistentes = avpPeritosInconsistentes();
        if (inconsistentes.length) {
          const nombres = inconsistentes.map(r => String(r?.nombre_evaluador || '').trim()).filter(Boolean).join(', ');
          alertaBox.innerHTML = '<strong>Inconsistencia:</strong> hay peritos activos que no fueron confirmados en Peritos Consultados: ' + nombres + '. Ve al paso 6 y confirma la selección para que aparezcan aqui.';
          alertaBox.classList.add('avp-warn');
        } else {
          alertaBox.classList.remove('avp-warn');
        }
      }
      const peritoSelTop = document.getElementById('h9_perito_sel');
      const updatePeritoVisible = () => {
        const peritoVisible = document.getElementById('h9_perito_nombre_visible');
        if (!peritoVisible || !peritoSelTop) return;
        const txt = (peritoSelTop.selectedOptions?.[0]?.textContent || 'Sin seleccionar').trim();
        peritoVisible.textContent = txt || 'Sin seleccionar';
      };
      const reorder102Top = () => {
        const stepCard = document.querySelector('details[data-s2-step="10_2"] .acc-body .avp-card');
        if (!stepCard || !peritoSelTop) return;
        const peritoGrid = peritoSelTop.closest('.avp-grid');
        const guiaCard = stepCard.querySelector('.avp-card');
        if (peritoGrid && guiaCard) {
          stepCard.insertBefore(peritoGrid, guiaCard);
        }
        const banner = document.getElementById('h9_perito_banner_102');
        if (!banner && peritoGrid) {
          const wrap = document.createElement('div');
          wrap.id = 'h9_perito_banner_102';
          wrap.className = 'h9-perito-banner';
          wrap.style.marginTop = '8px';
          wrap.innerHTML = '<div><div class="k">Perito en calificacion</div><div class="v" id="h9_perito_nombre_visible">Sin seleccionar</div></div><div class="avp-mini">Todas las preguntas y juicios de esta seccion corresponden al perito indicado.</div>';
          peritoGrid.insertAdjacentElement('afterend', wrap);
        }
      };
      const nowLocal = () => {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
      };
      const fechaEl = document.getElementById('h9_fecha_calificacion');
      if (fechaEl && !fechaEl.value) {
        fechaEl.value = nowLocal();
      }
      reorder102Top();
      peritoSelTop?.addEventListener('change', updatePeritoVisible);
      updatePeritoVisible();

      function matrixFromPairs(perito, esc) {
        const m = factorOrder.length;
        const A = Array.from({
          length: m
        }, (_, i) => Array.from({
          length: m
        }, (_, j) => i === j ? 1 : 0));
        const all = h9LoadEntrevistas();
        const map = ((all[h9Key(perito, esc)] || {}).pairs || {});
        for (let i = 0; i < m; i++) {
          for (let j = i + 1; j < m; j++) {
            const key = `${i}_${j}`;
            const v = Number(map[key] || 1);
            A[i][j] = v > 0 ? v : 1;
            A[j][i] = 1 / A[i][j];
          }
        }
        return A;
      }

      function getPairsMap(perito, esc) {
        const all = h9LoadEntrevistas();
        return ((all[h9Key(perito, 'directo')] || {}).pairs || {});
      }

      function getFocusFactor() {
        return factorOrder[Math.min(factorIdx, Math.max(0, factorOrder.length - 2))] || factorOrder[0] || '';
      }

      function isFocusFactorCompleteBoth() {
        const perito = document.getElementById('h9_perito_sel')?.value || '';
        if (!perito) return false;
        const focus = getFocusFactor();
        if (!focus) return false;
        const mapD = getPairsMap(perito, 'directo');
        const req = pairs.filter(([i, _j]) => factorOrder[i] === focus);
        if (!req.length) return false;
        for (const [i, j] of req) {
          const k = `${i}_${j}`;
          const vd = Number(mapD[k] || 0);
          if (!(vd > 0)) return false;
        }
        return true;
      }

      function validateImmediate(perito, esc, i, j, val) {
        if (!alertaBox) return;
        if (!(Number(val) > 0)) {
          alertaBox.textContent = 'Pendiente: selecciona una intensidad para este par (no dejar en blanco).';
          alertaBox.className = 'avp-schema-status avp-warn';
          return;
        }
        const escReal = String(esc || 'directo').toLowerCase() === 'directo' ? 'directo' : 'directo';
        const A = matrixFromPairs(perito, escReal);
        const st = ahpFromMatrixExact(A);
        const thr = getCRThresholdBySize(st.m);
        let warn = '';
        if (Number.isFinite(val) && val !== 1) {
          const wi = Number(st.w[i] || 0),
            wj = Number(st.w[j] || 0);
          if (val > 1 && wi < wj) warn = 'La respuesta no es valida: la intensidad elegida contradice el vector propio.';
          if (val < 1 && wi > wj) warn = 'La respuesta no es valida: la intensidad elegida contradice el vector propio.';
        }
        if (!warn && st.m >= 3 && st.cr > thr) {
          warn = `La respuesta no es valida: CR=${st.cr.toFixed(4)} supera el umbral (${thr.toFixed(4)}).`;
        }
        if (warn) {
          alertaBox.textContent = warn;
          alertaBox.className = 'avp-schema-status avp-bad';
        } else {
          alertaBox.textContent = `Valido: CR=${st.cr.toFixed(4)} dentro de umbral y coherente con vector propio.`;
          alertaBox.className = 'avp-schema-status avp-ok';
        }
      }
      const labelSaaty = (v) => {
        const map = {
          '0.1111111111111111': '1/9 : Extrema (gana el segundo)',
          '0.125': '1/8 : Muy fuerte (gana el segundo)',
          '0.14285714285714285': '1/7 : Muy fuerte (gana el segundo)',
          '0.16666666666666666': '1/6 : Fuerte (gana el segundo)',
          '0.2': '1/5 : Fuerte (gana el segundo)',
          '0.25': '1/4 : Moderada (gana el segundo)',
          '0.3333333333333333': '1/3 : Moderada (gana el segundo)',
          '0.5': '1/2 : Ligera (gana el segundo)',
          '1': '1 : Igual',
          '2': '2 : Ligera (gana el primero)',
          '3': '3 : Moderada (gana el primero)',
          '4': '4 : Moderada (gana el primero)',
          '5': '5 : Fuerte (gana el primero)',
          '6': '6 : Fuerte (gana el primero)',
          '7': '7 : Muy fuerte (gana el primero)',
          '8': '8 : Muy fuerte (gana el primero)',
          '9': '9 : Extrema (gana el primero)'
        };
        const k = String(Number(v));
        return map[k] || `${k}`;
      };
      const pairGuideText = (i, j) => {
        const a = factorOrder[i] || `F${i+1}`;
        const b = factorOrder[j] || `F${j+1}`;
        const ma = factorMeta[a] || {};
        const mb = factorMeta[b] || {};
        const na = String(ma.nombre || a);
        const nb = String(mb.nombre || b);
        const da = String(ma.descripcion || '');
        const db = String(mb.descripcion || '');
        const q = `En este caso concreto, que pesa mas en el valor de la posesion: "${na}" o "${nb}"?`;
        const regla = `Regla: elige el factor que mas moveria el valor final hoy. Si pesan casi igual usa 1; si uno domina claramente usa 3, 5, 7 o 9.`;
        return {
          q,
          regla,
          contexto: `${a}: ${da} | ${b}: ${db}`
        };
      };

      function persistPairEsc(i, j, val, esc) {
        const perito = document.getElementById('h9_perito_sel')?.value || '';
        if (!perito) return;
        const all = h9LoadEntrevistas();
        const k = h9Key(perito, 'directo');
        all[k] = all[k] || {
          pairs: {}
        };
        all[k].pairs = all[k].pairs || {};
        all[k].pairs[`${i}_${j}`] = Number(val || 0);
        h9SaveEntrevistas(all);
      }

      function renderPairsEditor() {
        if (!pairsHost) return;
        const perito = document.getElementById('h9_perito_sel')?.value || '';
        const peritoTxt = (document.getElementById('h9_perito_sel')?.selectedOptions?.[0]?.textContent || 'Sin seleccionar').trim();
        const all = h9LoadEntrevistas();
        const mapD = ((all[h9Key(perito, 'directo')] || {}).pairs || {});
        let html = '<div class="avp-mini" style="margin-bottom:6px"><strong>Calificacion por pares (ordenada por factor)</strong>. Perito actual: <strong>' + peritoTxt + '</strong>.</div>';
        html += '<details class="h9-pairs-group" style="margin-bottom:8px">' +
          '<summary>Ayuda didactica para calificar pares (abrir/cerrar)</summary>' +
          '<div class="body">' +
          '<div class="avp-mini" style="margin-top:2px">Pregunta base: <em>"En este caso, cual factor pesa mas en el valor de la posesion y con que intensidad?"</em></div>' +
          '<div class="avp-mini" style="margin-top:4px"><strong>Escala:</strong> 1=igual, 3=moderada, 5=fuerte, 7=muy fuerte, 9=extrema. Si gana el segundo factor, usa 1/3, 1/5, 1/7, 1/9.</div>' +
          '<div class="avp-mini" style="margin-top:6px"><strong>Ejemplo 1 (F1 vs F2):</strong> Si hay demanda activa y oposicion fuerte del titular, suele pesar mas F2.</div>' +
          '<div class="avp-mini" style="margin-top:3px"><strong>Ejemplo 2 (F1 vs F3):</strong> Si la ocupacion y administracion real explican mejor el caso, puede pesar mas F3.</div>' +
          '<div class="avp-mini" style="margin-top:3px"><strong>Ejemplo 3 (F2 vs F6):</strong> Si el proceso judicial esta avanzado o con medidas cautelares, suele pesar mas F6.</div>' +
          '<div class="avp-mini" style="margin-top:6px"><strong>Regla de oro:</strong> no compares por parecido entre factores, comparalos por impacto real en el valor final del avaluo.</div>' +
          '</div>' +
          '</details>';
        for (let i = 0; i < factorOrder.length - 1; i++) {
          const f = factorOrder[i];
          const rows = pairs.filter(([a, _b]) => a === i);
          const openAttr = (i === factorIdx) ? ' open' : '';
          html += `<details class="h9-pairs-group"${openAttr}><summary>${f} - Comparaciones del factor</summary><div class="body">`;
          html += '<div class="avp-table-wrap"><table class="avp-table" style="min-width:980px"><thead><tr><th>Par</th><th>Juicio directo del perito</th></tr></thead><tbody>';
          rows.forEach(([a, j]) => {
            const key = `${a}_${j}`;
            const curD = Number(mapD[key] || 0);
            const focusCls = (jumpPair && jumpPair.i === a && jumpPair.j === j) ? ' class="avp-row-focus"' : '';
            const focusD = (jumpPair && jumpPair.i === a && jumpPair.j === j && jumpPair.esc === 'directo') ? ' h9-focus-select' : '';
            const g = pairGuideText(a, j);
            html += `<tr${focusCls}><td><strong>${factorOrder[a]} vs ${factorOrder[j]}</strong><div class="avp-mini" style="margin-top:4px">${g.q}</div><div class="avp-mini" style="margin-top:2px">${g.regla}</div></td><td><select class="h9-pair-direct${focusD}" data-esc="directo" data-i="${a}" data-j="${j}">`;
            html += `<option value="0" ${curD>0?'':'selected'}>Seleccione...</option>`;
            saatyOpts.forEach(op => {
              const vv = Number(op[1]);
              const sel = (Math.abs(vv - curD) < 1e-9) ? 'selected' : '';
              html += `<option value="${vv}" ${sel}>${labelSaaty(vv)}</option>`;
            });
            html += '</select></td></tr>';
          });
          html += '</tbody></table></div></div></details>';
        }
        pairsHost.innerHTML = html;
        pairsHost.querySelectorAll('.h9-pair-direct').forEach(sel => {
          sel.addEventListener('change', () => {
            const i = Number(sel.getAttribute('data-i') || 0);
            const j = Number(sel.getAttribute('data-j') || 0);
            const v = Number(sel.value || 0);
            const esc = String(sel.getAttribute('data-esc') || 'propietario');
            persistPairEsc(i, j, v, esc);
            jumpPair = null;
            window.h9JumpPair = null;
            validateImmediate(document.getElementById('h9_perito_sel')?.value || '', esc, i, j, v);
            renderPairsEditor();
            renderFactorFocus();
            updateH9LecturaAuto();
            const qaBox = document.getElementById('h9_pregunta_ahp');
            if (qaBox) {
              qaBox.innerHTML = 'Cambio aplicado. La matriz, CR y semaforos ya se recalcularon en tiempo real.';
            }
          });
        });
        if (jumpPair) {
          const row = pairsHost.querySelector('.avp-row-focus');
          if (row) row.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
          });
          const qaBox = document.getElementById('h9_pregunta_ahp');
          if (qaBox) {
            qaBox.innerHTML = 'Corrige el par resaltado en <strong>juicio directo</strong>. El resultado se actualiza en tiempo real.';
          }
        }
      }

      function renderFactorFocus() {
        if (!focusHost) return;
        const idx = Math.min(factorIdx, Math.max(0, factorOrder.length - 2));
        const code = factorOrder[idx] || '';
        const meta = factorMeta[code] || {};
        const nombre = String(meta.nombre || code);
        const desc = String(meta.descripcion || 'Sin descripcion');
        const total = Math.max(1, factorOrder.length - 1);
        const stepOk = isFocusFactorCompleteBoth();
        const canNext = (idx < total - 1) && stepOk;
        focusHost.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
          <div><strong>Paso por factor:</strong> ${idx+1}/${total}</div>
          <div style="display:flex;gap:8px">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="h9_factor_prev" ${idx<=0?'disabled':''}>Factor anterior</button>
            <button type="button" class="btn ${canNext?'btn-success':'btn-secondary'} btn-sm" id="h9_factor_next" ${(!canNext)?'disabled':''}>Guardar y pasar al siguiente</button>
          </div>
        </div>
        <div class="avp-help" style="margin-top:8px">
          <strong>${code} - ${nombre}</strong><br>
          ${desc}
        </div>
        <div class="avp-mini" style="margin-top:6px">Cada perito emite su juicio directo sobre el caso concreto. No se piden opticas paralelas.</div>
        <div class="avp-mini" style="margin-top:6px;color:${stepOk?'#166534':'#9a3412'}">${stepOk?'Cumple el juicio directo del perito. Puedes avanzar.':'Aun no cumple el juicio directo del perito. Completa la valoracion para avanzar.'}</div>
      `;
        document.getElementById('h9_factor_prev')?.addEventListener('click', () => {
          factorIdx = Math.max(0, factorIdx - 1);
          jumpPair = null;
          try {
            localStorage.setItem('h9_factor_idx', String(factorIdx));
          } catch (e) {}
          renderFactorFocus();
          renderPairsEditor();
          paint();
        });
        document.getElementById('h9_factor_next')?.addEventListener('click', () => {
          if (!isFocusFactorCompleteBoth()) return;
          uiLoading('Guardando...', 'Se guardan los juicios del factor y se avanza.');
          autosaveNow().finally(() => {
            uiCloseLoading();
            factorIdx = Math.min(total - 1, factorIdx + 1);
            jumpPair = null;
            try {
              localStorage.setItem('h9_factor_idx', String(factorIdx));
            } catch (e) {}
            renderFactorFocus();
            renderPairsEditor();
            paint();
          });
        });
      }

      function paint() {
        if (!pairs.length) {
          qa.textContent = 'No hay factores activos para entrevista.';
          return;
        }
        const perito = document.getElementById('h9_perito_sel')?.value || '';
        if (!h9IsReadyToInterview()) {
          qa.innerHTML = 'Aviso: falta cobertura minima del juicio directo o lista activa completa, pero la guia de comparacion por pares sigue visible para diligenciar.';
        }
        if (!perito) {
          qa.innerHTML = 'Primero agrega y selecciona un perito en 9.1.';
          return;
        }
        if (!h9CanEvaluate(perito, 'directo')) {
          qa.innerHTML = 'El consultado seleccionado no esta habilitado para emitir juicio directo.';
          return;
        }
        qa.innerHTML = 'Diligencia la matriz completa de pares del juicio directo del perito sobre el caso.';
      }
      const syncFromStore = () => {
        if (Number.isFinite(Number(window.h9FactorIdx))) {
          factorIdx = Math.max(0, Math.min(Number(window.h9FactorIdx), Math.max(0, factorOrder.length - 2)));
        }
        jumpPair = window.h9JumpPair || jumpPair;
        hydrateH9CalifForCurrent();
        paint();
        renderFactorFocus();
        renderPairsEditor();
        updateH9LecturaAuto();
      };
      window.h9RefreshPairEditor = function() {
        if (Number.isFinite(Number(window.h9FactorIdx))) {
          factorIdx = Math.max(0, Math.min(Number(window.h9FactorIdx), Math.max(0, factorOrder.length - 2)));
        }
        jumpPair = window.h9JumpPair || jumpPair;
        renderFactorFocus();
        renderPairsEditor();
        paint();
      };
      document.getElementById('h9_perito_sel')?.addEventListener('change', () => {
        const p = String(document.getElementById('h9_perito_sel')?.value || '').trim();
        if (p) {
          localStorage.setItem('h9_subhoja_perito', p);
          const m = p.match(/^__PERITO_SLOT_([1-6])__$/);
          if (m) {
            localStorage.setItem('h9_subhoja_slot', String(Number(m[1] || 1)));
          }
          const rows = getEvaluadoresFromHidden().filter(ev => String(ev.nombre_evaluador || '').trim() !== '' && String(ev.evaluador_activo || '').toUpperCase() === 'SI');
          const peritos = [...new Set(rows.map(r => String(r.nombre_evaluador || '').trim()).filter(Boolean))].slice(0, 6);
          const ix = peritos.findIndex(x => x === p);
          if (ix >= 0) localStorage.setItem('h9_subhoja_slot', String(ix + 1));
        }
        syncEscenariosByPerito();
        syncFromStore();
      });
      document.getElementById('h9_btn_save_next_perito')?.addEventListener('click', () => {
        const perSel = document.getElementById('h9_perito_sel');
        const actual = String(perSel?.value || '').trim();
        if (!actual) {
          uiAlert('Sin perito', 'Selecciona un perito para continuar.', 'warning');
          return;
        }
        const completoDirecto = h9IsPeritoComplete(actual, 'directo');
        if (!completoDirecto) {
          uiAlert('Consultado incompleto', 'Completa todos los pares del juicio directo para este consultado antes de continuar.', 'warning');
          return;
        }
        uiLoading('Guardando...', 'Se registran los juicios del perito y se busca el siguiente.');
        autosaveNow().finally(() => {
          uiCloseLoading();
          const rows = getEvaluadoresFromHidden().filter(ev => String(ev.nombre_evaluador || '').trim() !== '' && String(ev.evaluador_activo || '').toUpperCase() === 'SI');
          const next = rows.map(r => String(r.nombre_evaluador || '').trim()).find(n => n && !h9IsPeritoComplete(n, 'directo'));
          if (next && perSel) {
            perSel.value = next;
            localStorage.setItem('h9_subhoja_perito', next);
            const rows = getEvaluadoresFromHidden().filter(ev => String(ev.nombre_evaluador || '').trim() !== '' && String(ev.evaluador_activo || '').toUpperCase() === 'SI');
            const peritos = [...new Set(rows.map(r => String(r.nombre_evaluador || '').trim()).filter(Boolean))].slice(0, 6);
            const ix = peritos.findIndex(x => x === next);
            if (ix >= 0) localStorage.setItem('h9_subhoja_slot', String(ix + 1));
            factorIdx = 0;
            try {
              localStorage.setItem('h9_factor_idx', String(factorIdx));
            } catch (e) {}
            syncFromStore();
            uiAlert('Siguiente perito', `Continua con: ${next}.`, 'success');
          } else {
            uiAlert('Sin pendientes', 'No hay mas peritos pendientes. Puedes finalizar carga de peritos.', 'info');
          }
        });
      });
      document.getElementById('h9_btn_finish_peritos')?.addEventListener('click', () => {
        const n = h9PeritosCompletosAmbos().length;
        if (n < 3) {
          uiAlert('Minimo no cumplido', `Debes completar minimo 3 peritos. Actualmente: ${n}.`, 'warning');
          return;
        }
        if (n > 6) {
          uiAlert('Maximo excedido', `Hay ${n} peritos completos. El maximo permitido es 6.`, 'warning');
          return;
        }
        const btn = document.querySelector('#s2_steps [data-s2-step="10_3"]');
        if (btn) btn.click();
      });
      const limpiarEscenario = (escenario) => {
        const perSel = document.getElementById('h9_perito_sel');
        const perito = String(perSel?.value || '').trim();
        if (!perito) {
          uiAlert('Sin perito', 'Selecciona primero el perito a restaurar.', 'warning');
          return;
        }
        const m = factorOrder.length;
        const all = h9LoadEntrevistas();
        const k = h9Key(perito, escenario);
        all[k] = all[k] || {
          pairs: {}
        };
        all[k].pairs = all[k].pairs || {};
        for (let i = 0; i < m; i++) {
          for (let j = i + 1; j < m; j++) {
            all[k].pairs[`${i}_${j}`] = 1;
          }
        }
        h9SaveEntrevistas(all);
        window.h9JumpPair = null;
        jumpPair = null;
        updateH9LecturaAuto();
        if (typeof window.h9RefreshPairEditor === 'function') window.h9RefreshPairEditor();
        uiAlert(
          'Juicio directo limpio',
          `Se limpio la matriz de juicio directo para ${perito} (todos los pares en 1: Igual).`,
          'success'
        );
      };
      document.getElementById('h9_btn_restore_p')?.addEventListener('click', () => limpiarEscenario('directo'));
      document.getElementById('h9_btn_restore_po')?.addEventListener('click', () => limpiarEscenario('directo'));
      document.getElementById('h9_btn_reset_102')?.addEventListener('click', () => {
        const ok = confirm('Esta accion limpiara todas las calificaciones de 10.2 y dejara las subhojas en estado virgen. Deseas continuar?');
        if (!ok) return;
        setJsonSafe('h9_entrevistas_json', {});
        setJsonSafe('h9_calificaciones_json', {});
        setJsonSafe('h9_consolidado_json', {});
        window.h9JumpPair = null;
        jumpPair = null;
        factorIdx = 0;
        try {
          localStorage.setItem('h9_factor_idx', '0');
        } catch (e) {}
        updateH9LecturaAuto();
        if (typeof window.h9RefreshPairEditor === 'function') window.h9RefreshPairEditor();
        uiAlert('10.2 reiniciado', 'Se dejaron las calificaciones en estado virgen para todos los peritos.', 'success');
      });
      paint();
      renderFactorFocus();
      renderPairsEditor();
      syncFromStore();
    }

    function autoResizeTextarea(el) {
      if (!el) return;
      el.style.height = 'auto';
      const h = Math.max(el.scrollHeight, 96);
      el.style.height = h + 'px';
    }

    function riForN(nn) {
      return Number(riMap[nn] ?? 1.49);
    }

    function reciprocal(v) {
      const x = n(v);
      return x > 0 ? (1 / x) : 0;
    }

    function fmt6(v) {
      return Number(v || 0).toFixed(6);
    }

    function ahpFromMatrixExact(mat) {
      const m = mat.length;
      if (!m) return {
        w: [],
        lambda: 0,
        ci: 0,
        ri: 0,
        cr: 0,
        m: 0
      };
      const geometricRows = mat.map((row) => {
        const logSum = row.reduce((sum, value) => sum + Math.log(Math.max(Number(value) || 0, 1e-12)), 0);
        return Math.exp(logSum / m);
      });
      const geometricTotal = geometricRows.reduce((sum, value) => sum + value, 0) || 1;
      const weights = geometricRows.map((value) => value / geometricTotal);
      const colSums = Array(m).fill(0);
      for (let j = 0; j < m; j++)
        for (let i = 0; i < m; i++) colSums[j] += mat[i][j];
      const normMatrix = mat.map((row) => row.map((aij, j) => colSums[j] ? (aij / colSums[j]) : 0));
      const rowSums = normMatrix.map((row) => row.reduce((sum, value) => sum + value, 0));
      const aw = Array(m).fill(0);
      for (let i = 0; i < m; i++) {
        for (let j = 0; j < m; j++) aw[i] += mat[i][j] * weights[j];
      }
      const lambdaVec = aw.map((v, i) => weights[i] ? (v / weights[i]) : 0);
      const lambda = lambdaVec.reduce((a, b) => a + b, 0) / m;
      const ci = (m > 2) ? Math.max(0, (lambda - m) / (m - 1)) : 0;
      const RICustom = {
        1: 0,
        2: 0,
        3: 0.58,
        4: 0.90,
        5: 1.12,
        6: 1.24,
        7: 1.32,
        8: 1.41,
        9: 1.45,
        10: 1.49
      };
      const ri = RICustom[m] ?? (Number(riMap[m] ?? 1.49));
      const cr = ri === 0 ? 0 : (ci / ri);
      return {
        w: weights,
        colSums,
        normMatrix,
        rowSums,
        Aw: aw,
        lambdas: lambdaVec,
        lambda,
        ci,
        ri,
        cr,
        m
      };
    }

    function getFactorMatrix() {
      const ff = [...factorOrder];
      const m = ff.length;
      const A = Array.from({
        length: m
      }, () => Array(m).fill(1));
      for (let i = 0; i < m; i++) {
        for (let j = i + 1; j < m; j++) {
          const sel = document.querySelector(`.ahp-pair[data-i=\"${i}\"][data-j=\"${j}\"]`);
          const v = n(sel?.value || 1);
          A[i][j] = v || 1;
          A[j][i] = reciprocal(v || 1);
        }
      }
      return A;
    }

    function getSubfactorMatrixByFactor(f) {
      const rows = [...document.querySelectorAll(`.sub-row[data-factor="${f}"]`)];
      const m = rows.length;
      const A = Array.from({
        length: m
      }, () => Array(m).fill(1));
      for (let i = 0; i < m; i++) {
        for (let j = i + 1; j < m; j++) {
          const sel = document.querySelector(`.sf-ahp-pair[data-factor="${f}"][data-i="${i}"][data-j="${j}"]`);
          const v = n(sel?.value || 1);
          A[i][j] = v || 1;
          A[j][i] = reciprocal(v || 1);
        }
      }
      return A;
    }

    function buildFactorMatrixUi() {
      const host = document.getElementById('ahp_factor_matrix_table');
      if (!host) return;
      const ff = [...factorOrder];
      const m = ff.length;
      if (!m) {
        host.innerHTML = '';
        return;
      }
      let html = '<div class=\"avp-table-wrap\"><table class=\"avp-table\" style=\"min-width:900px\"><thead><tr><th></th>';
      ff.forEach(f => html += `<th>${f}</th>`);
      html += '</tr></thead><tbody>';
      for (let i = 0; i < m; i++) {
        html += `<tr><th>${ff[i]}</th>`;
        for (let j = 0; j < m; j++) {
          if (i === j) {
            html += '<td><input value=\"1\" readonly></td>';
          } else if (i < j) {
            const cellId = `ahp_f_${i}_${j}`;
            html += '<td><select class=\"ahp-pair\" data-i=\"' + i + '\" data-j=\"' + j + '\">';
            saatyOpts.forEach(op => {
              html += `<option value=\"${op[1]}\">${op[0]}</option>`;
            });
            html += '</select></td>';
          } else {
            html += `<td><input id=\"ahp_f_${j}_${i}_r\" readonly></td>`;
          }
        }
        html += '</tr>';
      }
      html += '</tbody></table></div>';
      host.innerHTML = html;
      host.querySelectorAll('.ahp-pair').forEach(sel => {
        sel.value = '1';
        sel.addEventListener('change', () => {
          syncReciprocalFrom(sel);
          calc();
        });
        syncReciprocalFrom(sel);
      });
    }

    function syncReciprocalFrom(sel) {
      const i = sel.dataset.i,
        j = sel.dataset.j;
      const r = document.getElementById(`ahp_f_${i}_${j}_r`);
      if (r) r.value = fmt6(reciprocal(sel.value));
    }

    function calcAHPFactorStats() {
      return ahpFromMatrixExact(getFactorMatrix());
    }

    function getCRThresholdBySize(m) {
      const t3 = n(document.getElementById('cr_thr_3')?.value || 0.05) || 0.05;
      const t4 = n(document.getElementById('cr_thr_4')?.value || 0.09) || 0.09;
      const t5 = n(document.getElementById('cr_thr_5')?.value || 0.10) || 0.10;
      if (m <= 2) return 0;
      if (m === 3) return t3;
      if (m === 4) return t4;
      return t5;
    }

    function paintAHPFactorStats() {
      const st = calcAHPFactorStats();
      const set = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
      };
      set('ahp_lambda', fmt6(st.lambda));
      set('ahp_n', String(st.m || 0));
      set('ahp_ci', fmt6(st.ci));
      set('ahp_ri', fmt6(st.ri));
      set('ahp_cr', fmt6(st.cr));
      const lec = document.getElementById('ahp_lectura');
      const thr = getCRThresholdBySize(st.m);
      if (lec) {
        if (st.m === 1) {
          lec.textContent = 'No aplica AHP (n=1)';
          lec.className = 'v avp-ok';
        } else if (st.m === 2) {
          lec.textContent = 'No aplica CR (n=2)';
          lec.className = 'v avp-ok';
        } else if (st.cr <= thr) {
          lec.textContent = `Consistente (CR <= ${thr.toFixed(4)})`;
          lec.className = 'v avp-ok';
        } else if (st.cr <= thr * 1.5) {
          lec.textContent = `Revisar (CR > ${thr.toFixed(4)})`;
          lec.className = 'v avp-warn';
        } else {
          lec.textContent = `Alerta (CR > ${thr.toFixed(4)})`;
          lec.className = 'v avp-bad';
        }
      }
      const vl = document.getElementById('ahp_vector_list');
      if (vl) {
        vl.innerHTML = (st.w || []).map((w, i) => `${factorOrder[i]} = ${(w*100).toFixed(2)}%`).join(' | ');
      }
      factorOrder.forEach((f, i) => {
        factorWeightsAHP[f] = Number(st.w[i] || 0);
      });
    }

    function buildSubfactorMatricesUi() {
      document.querySelectorAll('.sf-ahp-matrix').forEach(host => {
        const f = host.dataset.factor || '';
        const rows = [...document.querySelectorAll(`.sub-row[data-factor="${f}"]`)];
        const m = rows.length;
        if (!m) {
          host.innerHTML = '';
          return;
        }
        let html = '<div class=\"avp-table-wrap\"><table class=\"avp-table\" style=\"min-width:900px\"><thead><tr><th></th>';
        rows.forEach((r, idx) => {
          const nm = r.children[0]?.textContent?.trim() || (`S${idx+1}`);
          html += `<th>${nm}</th>`;
        });
        html += '</tr></thead><tbody>';
        for (let i = 0; i < m; i++) {
          const nm = rows[i].children[0]?.textContent?.trim() || (`S${i+1}`);
          html += `<tr><th>${nm}</th>`;
          for (let j = 0; j < m; j++) {
            if (i === j) {
              html += '<td><input value=\"1\" readonly></td>';
            } else if (i < j) {
              html += `<td><select class=\"sf-ahp-pair\" data-factor=\"${f}\" data-i=\"${i}\" data-j=\"${j}\">`;
              saatyOpts.forEach(op => {
                html += `<option value=\"${op[1]}\">${op[0]}</option>`;
              });
              html += '</select></td>';
            } else {
              html += `<td><input id=\"sf_ahp_${f}_${j}_${i}_r\" readonly></td>`;
            }
          }
          html += '</tr>';
        }
        html += '</tbody></table></div>';
        host.innerHTML = html;
        host.querySelectorAll('.sf-ahp-pair').forEach(sel => {
          sel.value = '1';
          sel.addEventListener('change', () => {
            syncSfReciprocal(sel);
            calc();
          });
          syncSfReciprocal(sel);
        });
        const guideHost = document.querySelector(`.sf-ahp-guide[data-factor="${f}"]`);
        if (guideHost) {
          if (m < 2) {
            guideHost.innerHTML = '<div class="avp-mini">Guia de comparacion de subfactores: se requieren al menos 2 subfactores activos.</div>';
          } else {
            let gHtml = '<details class="h9-pairs-group"><summary>Guia para comparar subfactores (mismo metodo de factores)</summary><div class="body">';
            gHtml += '<div class="avp-mini" style="margin-bottom:6px">Pregunta base: en este caso concreto, cual subfactor pesa mas y con que intensidad (escala Saaty)?</div>';
            gHtml += '<div class="avp-mini" style="margin-bottom:6px">Escala recomendada: 1 igual, 3 moderada, 5 fuerte, 7 muy fuerte, 9 extrema. Si gana el segundo, usar reciproco (1/3, 1/5, 1/7, 1/9).</div>';
            gHtml += '<div class="avp-table-wrap"><table class="avp-table" style="min-width:920px"><thead><tr><th>No.</th><th>Par de subfactores</th><th>Pregunta guia</th><th>Regla tecnica</th></tr></thead><tbody>';
            let idx = 1;
            for (let i = 0; i < m; i++) {
              for (let j = i + 1; j < m; j++) {
                const a = (rows[i].children[0]?.textContent || `S${i+1}`).trim();
                const b = (rows[j].children[0]?.textContent || `S${j+1}`).trim();
                const regla = 'Compara por impacto real en el valor final, no por redaccion o similitud conceptual.';
                gHtml += `<tr><td>${idx}</td><td><strong>${a}</strong> vs <strong>${b}</strong></td><td>En este caso, cual pesa mas entre "${a}" y "${b}"?</td><td>${regla}</td></tr>`;
                idx++;
              }
            }
            gHtml += '</tbody></table></div></div></details>';
            guideHost.innerHTML = gHtml;
          }
        }
      });
    }

    function syncSfReciprocal(sel) {
      const f = sel.dataset.factor,
        i = sel.dataset.i,
        j = sel.dataset.j;
      const r = document.getElementById(`sf_ahp_${f}_${i}_${j}_r`);
      if (r) r.value = fmt6(reciprocal(sel.value));
    }

    function paintSubfactorStats() {
      factorOrder.forEach(f => {
        const rows = [...document.querySelectorAll(`.sub-row[data-factor="${f}"]`)];
        const st = ahpFromMatrixExact(getSubfactorMatrixByFactor(f));
        rows.forEach((r, idx) => {
          const sid = (r.querySelector('.peso-subfactor')?.id || '').replace('peso_ahp_', '');
          if (sid) {
            subfactorWeightsAHP[sid] = Number(st.w[idx] || 0);
          }
        });
        const set = (cls, val) => {
          const el = document.querySelector(`.${cls}[data-factor="${f}"]`);
          if (el) el.textContent = val;
        };
        set('sf-lambda', fmt6(st.lambda));
        set('sf-n', String(st.m || 0));
        set('sf-ci', fmt6(st.ci));
        set('sf-ri', fmt6(st.ri));
        set('sf-cr', fmt6(st.cr));
        const lec = document.querySelector(`.sf-lectura[data-factor="${f}"]`);
        const thr = getCRThresholdBySize(st.m);
        if (lec) {
          if (st.m === 1) {
            lec.textContent = 'No aplica AHP (n=1)';
            lec.className = 'v sf-lectura avp-ok';
          } else if (st.m === 2) {
            lec.textContent = 'No aplica CR (n=2)';
            lec.className = 'v sf-lectura avp-ok';
          } else if (st.cr <= thr) {
            lec.textContent = `Consistente (CR <= ${thr.toFixed(4)})`;
            lec.className = 'v sf-lectura avp-ok';
          } else if (st.cr <= thr * 1.5) {
            lec.textContent = `Revisar (CR > ${thr.toFixed(4)})`;
            lec.className = 'v sf-lectura avp-warn';
          } else {
            lec.textContent = `Alerta (CR > ${thr.toFixed(4)})`;
            lec.className = 'v sf-lectura avp-bad';
          }
        }
      });
    }

    function setAutosaveMsg(msg, cls) {
      if (!autosaveStatus) return;
      autosaveStatus.textContent = 'Autoguardado: ' + msg;
      autosaveStatus.className = 'avp-mini ' + (cls || '');
    }
    async function autosaveNow() {
      if (!form || autosaveBusy) return;
      autosaveBusy = true;
      setAutosaveMsg('guardando...', 'avp-warn');
      try {
        const fd = new FormData(form);
        fd.set('paso_activo', String(document.getElementById('paso_activo')?.value || 'posesion'));
        await fetch(form.action, {
          method: 'POST',
          body: fd,
          credentials: 'same-origin',
          silent: true,
          headers: {
            'X-Requested-With': 'fetch',
            'X-Silent-Fetch': '1'
          }
        });
        const now = new Date();
        setAutosaveMsg(`ok ${now.toLocaleTimeString('es-CO')}`, 'avp-ok');
      } catch (e) {
        setAutosaveMsg('error, no se pudo guardar', 'avp-bad');
      } finally {
        autosaveBusy = false;
      }
    }

    function autosaveDebounced() {
      if (autosaveTimer) clearTimeout(autosaveTimer);
      autosaveTimer = setTimeout(() => {
        autosaveNow();
      }, 250);
    }

    const vcChecklistUploadUrl = <?= json_encode(ruta_url('valuatoria-avaluo-posesion-subir-checklist-documental'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const vcChecklistDeleteUrl = <?= json_encode(ruta_url('valuatoria-avaluo-posesion-eliminar-checklist-documental'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const vcChecklistAppBase = <?= json_encode(app_base_url(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const vcChecklistSeed = <?= json_encode($checklistDocumentalSeed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function vcChecklistEsc(v) {
      return String(v ?? '').replace(/[&<>"]/g, s => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;'
      } [s]));
    }

    function vcChecklistLocalUrl(ruta) {
      const path = String(ruta || '').trim();
      if (!path) return '';
      if (/^https?:\/\//i.test(path) || path.startsWith('//')) return path;
      const base = String(vcChecklistAppBase || '').replace(/\/+$/, '');
      return (base ? base + '/' : '') + path.replace(/^\/+/, '');
    }

    function vcChecklistFileHref(meta) {
      const ruta = String((meta && meta.ruta) || '').trim();
      if (ruta) return vcChecklistLocalUrl(ruta);
      return String((meta && meta.url) || '#').trim() || '#';
    }

    function vcChecklistSlug(s) {
      return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').substring(0, 60);
    }
    const VC_CHECKLIST_BASE = [{
        key: 'certificado_tradicion_libertad',
        label: 'Certificado de tradicion y libertad',
        verifica: 'Titularidad, anotaciones, medidas y restricciones.',
        factor: 'F2, F6',
        obligatorio: true,
        custom: false
      },
      {
        key: 'escrituras_titulos',
        label: 'Escrituras o titulos',
        verifica: 'Origen y relacion con dominio o tenencia.',
        factor: 'F1, F2',
        obligatorio: true,
        custom: false
      },
      {
        key: 'demanda_contestacion_autos',
        label: 'Demanda, contestacion, autos',
        verifica: 'Estado procesal y defensa.',
        factor: 'F2, F6',
        obligatorio: true,
        custom: false
      },
      {
        key: 'acta_secuestro_inspeccion',
        label: 'Acta de secuestro o inspeccion',
        verifica: 'Identificacion de poseedor y estado material.',
        factor: 'F3, F6',
        obligatorio: true,
        custom: false
      },
      {
        key: 'fotografias_planos_ficha_catastral',
        label: 'Fotografias, planos, ficha catastral',
        verifica: 'Verificacion fisica.',
        factor: 'F3, F4',
        obligatorio: false,
        custom: false
      },
      {
        key: 'recibos_impuestos_servicios',
        label: 'Recibos de impuestos o servicios',
        verifica: 'Actos de señor y dueño.',
        factor: 'F1, F3',
        obligatorio: false,
        custom: false
      },
      {
        key: 'facturas_contratos_obra',
        label: 'Facturas y contratos de obra',
        verifica: 'Mejoras e inversiones.',
        factor: 'F4',
        obligatorio: false,
        custom: false
      },
      {
        key: 'cesiones_conciliaciones_ofertas',
        label: 'Cesiones, conciliaciones u ofertas',
        verifica: 'Transmisibilidad o mercado.',
        factor: 'F5',
        obligatorio: false,
        custom: false
      },
      {
        key: 'testimonios_declaraciones',
        label: 'Testimonios o declaraciones',
        verifica: 'Apoyo probatorio contextual.',
        factor: 'F1, F3',
        obligatorio: false,
        custom: false
      }
    ];

    function vcChecklistLoadCustoms() {
      const customs = [];
      if (vcChecklistSeed && typeof vcChecklistSeed === 'object' && !Array.isArray(vcChecklistSeed)) {
        Object.keys(vcChecklistSeed).forEach(function(k) {
          const m = vcChecklistSeed[k];
          if (m && m.custom && m.label && !VC_CHECKLIST_BASE.some(function(d) {
              return d.key === k;
            })) {
            customs.push({
              key: k,
              label: m.label,
              verifica: m.verifica || 'Documento personalizado.',
              factor: m.factor || 'N/A',
              obligatorio: false,
              custom: true
            });
          }
        });
      }
      return customs;
    }
    let VC_CHECKLIST_DOCUMENTOS = VC_CHECKLIST_BASE.concat(vcChecklistLoadCustoms());
    let vcChecklistState = (vcChecklistSeed && typeof vcChecklistSeed === 'object' && !Array.isArray(vcChecklistSeed)) ? vcChecklistSeed : {};
    const VC_CHECKLIST_ESTADOS = [{
        value: '',
        label: 'Seleccione...'
      },
      {
        value: 'cargado',
        label: 'Cargado'
      },
      {
        value: 'no_aplica',
        label: 'No aplica'
      },
      {
        value: 'pendiente_aportar',
        label: 'Pendiente por aportar'
      }
    ];

    function vcChecklistGetAvaluoActivo() {
      return 'independiente';
    }

    function vcChecklistPersistHidden() {
      const hid = document.getElementById('vc_checklist_documental_json');
      if (hid) hid.value = JSON.stringify(vcChecklistState || {});
    }

    function vcChecklistSetEstado(docKey, estado) {
      vcChecklistState[docKey] = Object.assign({}, vcChecklistState[docKey] || {}, {
        estado: String(estado || '')
      });
      vcChecklistPersistHidden();
      autosaveDebounced();
    }

    function vcChecklistSetObs(docKey, observacion) {
      vcChecklistState[docKey] = Object.assign({}, vcChecklistState[docKey] || {}, {
        observacion: String(observacion || '')
      });
      vcChecklistPersistHidden();
      autosaveDebounced();
    }

    function vcChecklistTouched(meta) {
      return !!(meta && (String(meta.estado || '').trim() !== '' || String(meta.ruta || '').trim() !== '' || String(meta.observacion || '').trim() !== ''));
    }

    function vcChecklistRender() {
      const body = document.getElementById('vc6_3_checklist_body');
      const sinAvaluo = document.getElementById('vc6_3_sin_avaluo');
      const box = document.getElementById('vc6_3_avaluo_box');
      const label = document.getElementById('vc6_3_avaluo_label');
      const estado = document.getElementById('vc6_3_estado');
      if (!body) return;
      if (sinAvaluo) sinAvaluo.style.display = 'none';
      if (box) box.style.display = 'none';
      if (label) label.textContent = 'Documentos independientes del avalúo';
      let cargados = 0;
      let diligenciados = 0;
      body.innerHTML = VC_CHECKLIST_DOCUMENTOS.map(function(doc, idx) {
        const meta = vcChecklistState[doc.key] || null;
        if (vcChecklistTouched(meta)) diligenciados += 1;
        if (meta && meta.ruta) cargados += 1;
        const estadoValue = String((meta && meta.estado) || (meta && meta.ruta ? 'cargado' : '')).trim();
        const estadoBadge = estadoValue === 'cargado' ?
          '<span class="badge text-bg-success">Cargado</span>' :
          (estadoValue === 'no_aplica' ?
            '<span class="badge text-bg-secondary">No aplica</span>' :
            (estadoValue === 'pendiente_aportar' ?
              '<span class="badge text-bg-warning">Pendiente por aportar</span>' :
              '<span class="badge text-bg-danger">Sin diligenciar</span>'));
        const estadoSelect = '<select class="form-select form-select-sm" data-vc-checklist-estado="' + vcChecklistEsc(doc.key) + '">' + VC_CHECKLIST_ESTADOS.map(function(opt) {
          const sel = opt.value === estadoValue ? ' selected' : '';
          return '<option value="' + vcChecklistEsc(opt.value) + '"' + sel + '>' + vcChecklistEsc(opt.label) + '</option>';
        }).join('') + '</select>';
        const archivoHref = meta && meta.ruta ? vcChecklistFileHref(meta) : '#';
        const archivoInfo = meta && meta.ruta ?
          '<div class="small text-success mb-1"><strong>' + vcChecklistEsc(meta.nombre_original || 'archivo') + '</strong><br><a href="' + vcChecklistEsc(archivoHref) + '" target="_blank" rel="noopener">Ver archivo</a><br><span class="text-secondary">' + vcChecklistEsc(meta.uploaded_at || '') + '</span></div>' :
          '<div class="small text-secondary mb-1">Sin archivo cargado</div>';
        const obs = String((meta && meta.observacion) || '').trim();
        const botonEliminar = meta && meta.ruta ?
          '<button type="button" class="btn btn-outline-danger btn-sm" data-vc-checklist-delete="' + vcChecklistEsc(doc.key) + '" title="Eliminar archivo y limpiar estado"><i class="bi bi-trash"></i> Eliminar</button>' :
          '';
        const obligatorioBadge = doc.obligatorio ?
          ' <span class="badge text-bg-danger ms-1" title="Documento obligatorio para pasar al numeral 8">Obligatorio</span>' :
          ' <span class="badge text-bg-light text-secondary ms-1" title="Documento opcional">Opcional</span>';
        const botonEliminarDoc = doc.custom ?
          '<button type="button" class="btn btn-outline-danger btn-sm" data-vc-checklist-delete-custom="' + vcChecklistEsc(doc.key) + '" title="Eliminar este documento personalizado"><i class="bi bi-x-circle"></i> Eliminar doc</button>' :
          '';
        return '<tr>' +
          '<td>' + (idx + 1) + '</td>' +
          '<td><strong>' + vcChecklistEsc(doc.label) + '</strong>' + obligatorioBadge + '</td>' +
          '<td>' + vcChecklistEsc(doc.verifica) + '</td>' +
          '<td>' + vcChecklistEsc(doc.factor) + '</td>' +
          '<td><div style="display:flex;flex-direction:column;gap:6px">' + estadoBadge + estadoSelect + '</div></td>' +
          '<td><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">' +
          '<input type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.webp" data-vc-checklist-file="' + vcChecklistEsc(doc.key) + '" style="max-width:220px">' +
          '<button type="button" class="btn btn-outline-primary btn-sm" data-vc-checklist-upload="' + vcChecklistEsc(doc.key) + '">Subir</button>' +
          botonEliminar +
          botonEliminarDoc +
          '<input type="text" class="form-control form-control-sm" data-vc-checklist-obs="' + vcChecklistEsc(doc.key) + '" value="' + vcChecklistEsc(obs) + '" placeholder="Observacion / soporte complementario" style="min-width:220px;max-width:280px">' +
          archivoInfo +
          '</div></td>' +
          '</tr>';
      }).join('');
      if (estado) {
        const faltan = VC_CHECKLIST_DOCUMENTOS.length - diligenciados;
        estado.textContent = 'Checklist documental: ' + diligenciados + ' de ' + VC_CHECKLIST_DOCUMENTOS.length + ' filas diligenciadas | ' + cargados + ' con archivo cargado' + (faltan > 0 ? ' | faltan ' + faltan + ' por tocar' : ' | todas las filas fueron diligenciadas');
        estado.className = 'small mt-2 ' + (faltan > 0 ? 'text-warning' : 'text-success');
      }
      vcChecklistPersistHidden();
    }
    async function vcChecklistUpload(docKey) {
      const doc = VC_CHECKLIST_DOCUMENTOS.find(function(x) {
        return x.key === docKey;
      });
      if (!doc) {
        alert('Documento no reconocido.');
        return;
      }
      const input = document.querySelector('[data-vc-checklist-file="' + docKey + '"]');
      const file = input?.files?.[0] || null;
      if (!file) {
        alert('Selecciona un archivo antes de subir.');
        return;
      }
      const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('documento_key', doc.key);
      fd.append('documento_label', doc.label);
      fd.append('archivo', file);
      const estado = document.getElementById('vc6_3_estado');
      if (estado) estado.textContent = 'Subiendo ' + doc.label + '...';
      try {
        const resp = await fetch(vcChecklistUploadUrl, {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        });
        const data = await resp.json().catch(function() {
          return {};
        });
        if (!resp.ok || !data?.ok || !data?.meta) {
          throw new Error(String(data?.mensaje || 'No se pudo subir el documento.'));
        }
        vcChecklistState[doc.key] = Object.assign({}, vcChecklistState[doc.key] || {}, data.meta, {
          estado: 'cargado'
        });
        vcChecklistPersistHidden();
        vcChecklistRender();
        autosaveDebounced();
      } catch (err) {
        if (estado) estado.textContent = 'Error al subir checklist documental.';
        alert(String(err?.message || 'No se pudo subir el documento.'));
      }
    }
    document.addEventListener('click', function(ev) {
      const t = ev.target;
      if (!(t instanceof HTMLElement)) return;
      const btnDel = t.closest('[data-vc-checklist-delete]');
      if (btnDel) {
        ev.preventDefault();
        const docKey = String(btnDel.getAttribute('data-vc-checklist-delete') || '');
        if (!docKey) return;
        if (!confirm('Eliminar el archivo y limpiar el estado de este documento? El borrador tambien se actualizara.')) return;
        const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('documento_key', docKey);
        fetch(vcChecklistDeleteUrl, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        }).then(async function(res) {
          const data = await res.json().catch(function() {
            return {};
          });
          if (!res.ok || !data?.ok) {
            throw new Error(String(data?.mensaje || 'No se pudo eliminar el documento.'));
          }
          delete vcChecklistState[docKey];
          vcChecklistPersistHidden();
          vcChecklistRender();
          autosaveDebounced();
          const estado = document.getElementById('vc6_3_estado');
          if (estado) {
            estado.textContent = data?.mensaje || 'Documento eliminado correctamente.';
          }
        }).catch(function(err) {
          alert(String(err?.message || 'No se pudo eliminar el documento.'));
        });
        return;
      }
      const btn = t.closest('[data-vc-checklist-upload]');
      if (!btn) return;
      ev.preventDefault();
      vcChecklistUpload(String(btn.getAttribute('data-vc-checklist-upload') || ''));
    });
    document.addEventListener('change', function(ev) {
      const t = ev.target;
      if (!(t instanceof HTMLElement)) return;
      const sel = t.closest('[data-vc-checklist-estado]');
      if (!sel) return;
      vcChecklistSetEstado(String(sel.getAttribute('data-vc-checklist-estado') || ''), String(sel.value || ''));
      vcChecklistRender();
    });
    document.addEventListener('input', function(ev) {
      const t = ev.target;
      if (!(t instanceof HTMLElement)) return;
      const obs = t.closest('[data-vc-checklist-obs]');
      if (!obs) return;
      vcChecklistSetObs(String(obs.getAttribute('data-vc-checklist-obs') || ''), String(obs.value || ''));
    });

    const vc7BtnAgregar = document.getElementById('vc6_3_btn_agregar');
    if (vc7BtnAgregar) {
      vc7BtnAgregar.addEventListener('click', function() {
        const label = window.prompt('Nombre con el que aparecera el nuevo documento en el expediente y en el informe:');
        if (!label || !label.trim()) return;
        const labelTrim = label.trim();
        const slug = 'custom_' + vcChecklistSlug(labelTrim);
        const existsBase = VC_CHECKLIST_BASE.some(function(d) {
          return d.key === slug;
        });
        const existsCustom = VC_CHECKLIST_DOCUMENTOS.some(function(d) {
          return d.key === slug;
        });
        if (existsBase || existsCustom) {
          window.alert('Ya existe un documento con un nombre similar. Use un nombre diferente.');
          return;
        }
        const verifica = window.prompt('Que permite verificar? (opcional):', 'Documento personalizado.');
        const factor = window.prompt('Factor que fortalece? (opcional, ej: F1, F2):', '');
        const verificaFinal = (verifica && verifica.trim()) ? verifica.trim() : 'Documento personalizado.';
        const factorFinal = (factor && factor.trim()) ? factor.trim() : 'N/A';
        const nuevo = {
          key: slug,
          label: labelTrim,
          verifica: verificaFinal,
          factor: factorFinal,
          obligatorio: false,
          custom: true
        };
        VC_CHECKLIST_DOCUMENTOS = VC_CHECKLIST_DOCUMENTOS.concat([nuevo]);
        vcChecklistState[slug] = Object.assign({}, vcChecklistState[slug] || {}, {
          label: labelTrim,
          verifica: verificaFinal,
          factor: factorFinal,
          custom: true,
          estado: ''
        });
        vcChecklistPersistHidden();
        vcChecklistRender();
        autosaveDebounced();
        const estado = document.getElementById('vc6_3_estado');
        if (estado) estado.textContent = 'Nueva fila creada. Seleccione el archivo y pulse Subir para guardarlo en el expediente.';
      });
    }

    document.addEventListener('click', function(ev) {
      const t = ev.target;
      if (!(t instanceof HTMLElement)) return;
      const btnDelCustom = t.closest('[data-vc-checklist-delete-custom]');
      if (btnDelCustom) {
        ev.preventDefault();
        const docKey = String(btnDelCustom.getAttribute('data-vc-checklist-delete-custom') || '');
        if (!docKey) return;
        const doc = VC_CHECKLIST_DOCUMENTOS.find(function(x) {
          return x.key === docKey;
        });
        if (!doc || !doc.custom) {
          return;
        }
        if (!confirm('Eliminar el documento personalizado "' + doc.label + '"? Esto tambien borra su archivo y estado.')) return;
        const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('documento_key', docKey);
        fetch(vcChecklistDeleteUrl, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        }).then(async function(res) {
          const data = await res.json().catch(function() {
            return {};
          });
          if (!res.ok || !data?.ok) {
            throw new Error(String(data?.mensaje || 'No se pudo eliminar el archivo del servidor.'));
          }
          VC_CHECKLIST_DOCUMENTOS = VC_CHECKLIST_DOCUMENTOS.filter(function(x) {
            return x.key !== docKey;
          });
          delete vcChecklistState[docKey];
          vcChecklistPersistHidden();
          vcChecklistRender();
          autosaveDebounced();
          const estado = document.getElementById('vc6_3_estado');
          if (estado) {
            estado.textContent = 'Documento "' + doc.label + '" eliminado correctamente.';
          }
        }).catch(function(err) {
          alert(String(err?.message || 'No se pudo eliminar el documento.'));
        });
      }
    });
    window.vcChecklistRender = vcChecklistRender;
    vcChecklistRender();

    function avpReportEsc(value) {
      return String(value ?? '').replace(/[&<>'"]/g, function(ch) {
        return {
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          "'": '&#039;',
          '"': '&quot;'
        } [ch] || ch;
      });
    }

    function avpReportText(value, fallback) {
      const txt = String(value ?? '').trim();
      return txt !== '' ? txt : (fallback || 'Pendiente de diligenciar');
    }

    function avpReportRead(id) {
      const el = document.getElementById(id);
      return el ? String(el.value || '').trim() : '';
    }

    function avpReportYn(v) {
      return String(v || '').toUpperCase() === 'SI' ? 'SI' : 'NO';
    }

    function avpPeritoKey(nombre) {
      return String(nombre || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
    }

    function avpPeritosScopeKey() {
      const ref = String(document.getElementById('vc_avaluo_referencia_actual')?.value || document.getElementById('cfinal_expediente_fuente')?.value || '').trim();
      return 'avp_peritos_informe_' + (ref || 'sin_referencia');
    }

    function avpReadVcPeritos() {
      try {
        const raw = String(document.getElementById('vc_peritos_json')?.value || '').trim();
        const rows = raw ? JSON.parse(raw) : [];
        if (!Array.isArray(rows)) return [];
        return rows.map((r) => ({
          nombre_evaluador: String(r?.nombre_perito || r?.nombre_evaluador || '').trim(),
          profesion_evaluador: String(r?.profesion || r?.profesion_evaluador || ''),
          rol_evaluador: String(r?.rol || r?.rol_evaluador || 'Consultado'),
          registro_acreditacion: String(r?.registro || r?.registro_acreditacion || ''),
          especialidad_principal: String(r?.especialidad || r?.especialidad_principal || ''),
          califica_propietario: 'SI',
          califica_poseedor: 'SI',
          evaluador_activo: String(r?.estado || r?.evaluador_activo || 'SI').toUpperCase() === 'NO' ? 'NO' : 'SI'
        })).filter(r => r.nombre_evaluador !== '');
      } catch (e) {
        return [];
      }
    }

    function avpReportAllPeritos() {
      const vcRows = avpReadVcPeritos();
      const baseRows = (typeof getEvaluadoresFromHidden === 'function' ? getEvaluadoresFromHidden() : []);
      const combined = [...vcRows, ...(Array.isArray(baseRows) ? baseRows : [])];
      const map = new Map();
      combined.forEach((r) => {
        const name = String(r?.nombre_evaluador || '').trim();
        const key = avpPeritoKey(name);
        if (!key) return;
        if (!map.has(key)) map.set(key, r);
      });
      return [...map.values()].filter(r => avpReportYn(r?.evaluador_activo || 'SI') === 'SI');
    }

    function avpReportAllPeritosIncluidos() {
      const all = avpReportAllPeritos();
      const selected = avpSelectedPeritoKeys();
      if (!selected) return all;
      const set = new Set(selected);
      return all.filter(r => set.has(avpPeritoKey(r?.nombre_evaluador || '')));
    }

    function avpPeritosConfirmadosParaSubfactores() {
      const all = avpReportAllPeritos();
      const selected = avpSelectedPeritoKeys();
      if (!selected) {
        return {
          rows: all,
          scopeActive: false
        };
      }
      const set = new Set(selected);
      const rows = all.filter(r => set.has(avpPeritoKey(r?.nombre_evaluador || '')));
      return {
        rows,
        scopeActive: true
      };
    }

    function avpPeritosInconsistentes() {
      const all = avpReportAllPeritos();
      const selected = avpSelectedPeritoKeys();
      if (!selected) return [];
      const set = new Set(selected);
      return all.filter(r => !set.has(avpPeritoKey(r?.nombre_evaluador || '')));
    }

    function avpSelectedPeritoKeys() {
      try {
        const raw = String(localStorage.getItem(avpPeritosScopeKey()) || '').trim();
        if (!raw) return null;
        const arr = JSON.parse(raw);
        return Array.isArray(arr) ? arr.map(avpPeritoKey).filter(Boolean) : null;
      } catch (e) {
        return null;
      }
    }

    function avpIncludedReportPeritos() {
      return avpReportAllPeritosIncluidos();
    }

    function avpRenderPeritosFinalPanel() {
      const panel = document.getElementById('avp_peritos_final_panel');
      if (!panel) return;
      const rows = avpReportAllPeritos();
      const selected = avpSelectedPeritoKeys();
      const selectedSet = new Set(selected || rows.map(r => avpPeritoKey(r?.nombre_evaluador || '')));
      if (!rows.length) {
        panel.style.display = '';
        panel.innerHTML = 'No hay peritos disponibles para seleccionar.';
        return;
      }
      panel.style.display = '';
      panel.innerHTML = '<div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px"><strong>Peritos incluidos en este avalúo para informe/PDF</strong><div style="display:flex;gap:6px;flex-wrap:wrap"><button type="button" class="btn btn-outline-primary btn-sm" id="avp_peritos_sel_todos">Incluir todos</button><button type="button" class="btn btn-outline-secondary btn-sm" id="avp_peritos_sel_ninguno">Limpiar selección</button><button type="button" class="btn btn-success btn-sm" id="avp_peritos_sel_guardar">Guardar selección</button></div></div>' +
        '<div class="avp-mini" style="margin-bottom:8px">Esto no elimina peritos ni modifica calificaciones. Solo define quién aparece en el numeral 10 y en el PDF.</div>' +
        rows.map((r, idx) => {
          const name = String(r?.nombre_evaluador || '').trim();
          const key = avpPeritoKey(name);
          const checked = selectedSet.has(key) ? ' checked' : '';
          const meta = [r?.profesion_evaluador, r?.rol_evaluador, r?.registro_acreditacion].map(x => String(x || '').trim()).filter(Boolean).join(' | ');
          return '<label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0"><input type="checkbox" data-avp-perito-informe="' + avpReportEsc(key) + '"' + checked + '> <span><strong>' + avpReportEsc(name) + '</strong>' + (meta ? '<br><span class="avp-mini">' + avpReportEsc(meta) + '</span>' : '') + '</span></label>';
        }).join('');
      document.getElementById('avp_peritos_sel_todos')?.addEventListener('click', () => {
        panel.querySelectorAll('[data-avp-perito-informe]').forEach(chk => {
          chk.checked = true;
        });
      });
      document.getElementById('avp_peritos_sel_ninguno')?.addEventListener('click', () => {
        panel.querySelectorAll('[data-avp-perito-informe]').forEach(chk => {
          chk.checked = false;
        });
      });
      document.getElementById('avp_peritos_sel_guardar')?.addEventListener('click', () => {
        const keys = [...panel.querySelectorAll('[data-avp-perito-informe]')].filter(chk => chk.checked).map(chk => String(chk.getAttribute('data-avp-perito-informe') || '')).filter(Boolean);
        localStorage.setItem(avpPeritosScopeKey(), JSON.stringify(keys));
        avpRenderInformeFinal();
        const status = document.getElementById('avp_informe_final_status');
        if (status) status.textContent = 'Selección de peritos guardada para este avalúo. El informe/PDF usará solo los peritos incluidos.';
      });
    }

    function avpReportTable(headers, rows, emptyText) {
      if (!Array.isArray(rows) || rows.length === 0) {
        return '<div class="avp-note">' + avpReportEsc(emptyText || 'Sin informacion disponible.') + '</div>';
      }
      return '<table><thead><tr>' + headers.map(h => '<th>' + avpReportEsc(h) + '</th>').join('') + '</tr></thead><tbody>' +
        rows.map(row => '<tr>' + row.map(cell => '<td>' + cell + '</td>').join('') + '</tr>').join('') + '</tbody></table>';
    }

    function avpReportPairRows(perito, escenario) {
      const all = typeof h9LoadEntrevistas === 'function' ? h9LoadEntrevistas() : {};
      const key = typeof h9Key === 'function' ? h9Key(perito, 'directo') : '';
      const pairs = (all && all[key] && all[key].pairs) ? all[key].pairs : {};
      const rows = [];
      for (let i = 0; i < factorOrder.length; i++) {
        for (let j = i + 1; j < factorOrder.length; j++) {
          const k = i + '_' + j;
          const value = Number(pairs[k] || 0);
          if (value > 0) {
            const a = factorOrder[i] || ('F' + (i + 1));
            const b = factorOrder[j] || ('F' + (j + 1));
            rows.push([
              avpReportEsc(a + ' vs ' + b),
              avpReportEsc((factorMeta[a]?.nombre || a) + ' / ' + (factorMeta[b]?.nombre || b)),
              avpReportEsc(String(value))
            ]);
          }
        }
      }
      return rows;
    }

    function avpReportPeritoResumen(perito) {
      const totalPairs = (factorOrder.length * (factorOrder.length - 1)) / 2;
      const escs = ['directo'];
      return escs.map(esc => {
        const rows = avpReportPairRows(perito, esc);
        return {
          escenario: 'Juicio directo del perito sobre el caso',
          diligenciados: rows.length,
          total: totalPairs,
          completo: totalPairs > 0 && rows.length === totalPairs,
          rows: rows
        };
      });
    }

    function avpReportIdentificacionAvaluo() {
      const clave = String((typeof avpAvaluoActivoClave !== 'undefined' ? avpAvaluoActivoClave : '') || '').trim();
      const info = (typeof avpAvaluoActivoInfo === 'object' && avpAvaluoActivoInfo) ? avpAvaluoActivoInfo : {};
      const consecutivo = String(info?.consecutivo || info?.numero || '').trim();
      const afectacion = String(info?.afectacion || '').trim();
      const direccion = String(info?.direccion || info?.direccion_inmueble || '').trim();
      const matricula = String(info?.matricula || info?.matricula_inmobiliaria || '').trim();
      const solicitante = String(info?.solicitante || info?.nombre_solicitante || '').trim();
      const fecha = String(info?.fecha || info?.fecha_avaluo || '').trim();
      const tipoAvaluo = String(info?.tipo_avaluo || info?.tipo || 'Avalúo de Posesión').trim();
      const partes = [];
      if (clave) partes.push('Clave: ' + clave);
      if (consecutivo) partes.push('Consecutivo: ' + consecutivo);
      if (afectacion) partes.push('Afectación: ' + afectacion);
      if (tipoAvaluo) partes.push('Tipo: ' + tipoAvaluo);
      if (direccion) partes.push('Dirección: ' + direccion);
      if (matricula) partes.push('Matrícula: ' + matricula);
      if (solicitante) partes.push('Solicitante: ' + solicitante);
      if (fecha) partes.push('Fecha: ' + fecha);
      return partes.length ? partes.join(' | ') : 'Sin avalúo base seleccionado. Ve a Valuatoria Cualitativa, modulo 7.1, y elige el avalúo base.';
    }

    function avpRenderAnexos() {
      let rows = [];
      try {
        const hidden = document.getElementById('vc_checklist_documental_json');
        const fromDom = hidden ? JSON.parse(String(hidden.value || '[]') || '[]') : [];
        rows = Array.isArray(fromDom) ? fromDom : [];
        if (!rows.length && typeof avpChecklistSeed !== 'undefined' && Array.isArray(avpChecklistSeed)) {
          rows = avpChecklistSeed;
        }
      } catch (e) {
        rows = Array.isArray(avpChecklistSeed) ? avpChecklistSeed : [];
      }
      if (!Array.isArray(rows) || rows.length === 0) {
        return '<div class="avp-note">No se subieron anexos en el numeral 6.3. Agrega soportes documentales y vuelve a generar este informe.</div>';
      }
      const cargados = rows.filter((r) => {
        const archivo = String(r?.archivo || '').trim();
        const ruta = String(r?.ruta_archivo || '').trim();
        return archivo !== '' || ruta !== '';
      });
      const pendientes = rows.filter((r) => {
        const archivo = String(r?.archivo || '').trim();
        const ruta = String(r?.ruta_archivo || '').trim();
        const estado = String(r?.estado || '').trim().toUpperCase();
        return archivo === '' && ruta === '' && estado !== 'NO APLICA' && estado !== 'PENDIENTE';
      });
      const count = (text, lista) => `<strong>${text}:</strong> ${lista.length} <span class="muted">documento(s)</span>`;
      let html = '';
      html += '<div class="muted" style="margin-bottom:8px">' + count('Cargados', cargados) + ' | ' + count('Pendientes', pendientes) + ' | ' + count('Totales', rows) + '.</div>';
      if (cargados.length) {
        html += '<h3>Anexos cargados</h3>';
        html += '<table style="width:100%;border-collapse:collapse;margin:8px 0 14px;font-size:12px"><thead><tr style="background:#f4f8ff"><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">#</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Documento</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Que permite verificar</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Factor</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Archivo</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Estado</th></tr></thead><tbody>';
        cargados.forEach((r, i) => {
          const nombre = String(r?.nombre || r?.documento || 'Documento sin nombre');
          const permite = String(r?.permite || r?.que_permite_verificar || '');
          const factor = String(r?.factor || '');
          const archivo = String(r?.archivo || '');
          const ruta = String(r?.ruta_archivo || '');
          const estado = String(r?.estado || 'Cargado').toUpperCase();
          const link = ruta ? `<a href="${avpReportEsc(ruta)}" target="_blank" rel="noopener">${avpReportEsc(archivo || 'Ver PDF')}</a>` : avpReportEsc(archivo);
          html += `<tr><td style="border:1px solid #dbe4f0;padding:6px">${i+1}</td><td style="border:1px solid #dbe4f0;padding:6px"><strong>${avpReportEsc(nombre)}</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${avpReportEsc(permite)}</td><td style="border:1px solid #dbe4f0;padding:6px">${avpReportEsc(factor)}</td><td style="border:1px solid #dbe4f0;padding:6px">${link}</td><td style="border:1px solid #dbe4f0;padding:6px">${avpReportEsc(estado)}</td></tr>`;
        });
        html += '</tbody></table>';
      }
      if (pendientes.length) {
        html += '<h3>Documentos pendientes</h3>';
        html += '<table style="width:100%;border-collapse:collapse;margin:8px 0 14px;font-size:12px"><thead><tr style="background:#fff4e3"><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">#</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Documento</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Que permite verificar</th><th style="border:1px solid #dbe4f0;padding:6px;text-align:left">Estado</th></tr></thead><tbody>';
        pendientes.forEach((r, i) => {
          const nombre = String(r?.nombre || r?.documento || 'Documento');
          const permite = String(r?.permite || r?.que_permite_verificar || '');
          const estado = String(r?.estado || 'Pendiente por subir').toUpperCase();
          html += `<tr><td style="border:1px solid #dbe4f0;padding:6px">${i+1}</td><td style="border:1px solid #dbe4f0;padding:6px"><strong>${avpReportEsc(nombre)}</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${avpReportEsc(permite)}</td><td style="border:1px solid #dbe4f0;padding:6px"><strong>${avpReportEsc(estado)}</strong></td></tr>`;
        });
        html += '</tbody></table>';
      }
      html += '<div class="muted" style="margin-top:6px">Los archivos cargados se conservan en <code>assets/uploads/valuatoria/checklist/</code>. Cada enlace abre el documento original.</div>';
      return html;
    }

    function avpRenderPeritosResponsablesInforme() {
      const rows = avpPdfPeritoResponsableListado();
      if (!rows.length) {
        return '<div class="avp-note">No se han registrado peritos responsables en el numeral 6.1. Agrega al menos un firmante para que el dictamen tenga sustento de firma.</div>';
      }
      const cuerpo = rows.map((r, idx) => {
        const num = idx + 1;
        const nombre = avpReportEsc(String(r.nombre || '')).trim();
        const profesion = avpReportEsc(String(r.profesion || 'No registrada'));
        const celular = avpReportEsc(String(r.celular || 'No registrado'));
        const raa = avpReportEsc(String(r.raa || 'No registrado'));
        const email = avpReportEsc(String(r.email || 'No registrado'));
        const raadUrl = String(r.raad_url || r.raad_ruta || '').trim();
        const raadNombre = avpReportEsc(String(r.raad_nombre || '')).trim();
        const raadLink = raadUrl ? `<a href="${avpReportEsc(raadUrl)}" target="_blank" rel="noopener">${raadNombre||'Ver RAAD'}</a>` : '<span class="avp-pending">Sin RAAD cargado</span>';
        const tipoFirmante = idx === 0 ? '<span class="badge text-bg-primary">Firmante principal</span>' : '<span class="badge text-bg-secondary">Firmante adicional</span>';
        return `
        <div class="border rounded-3 p-3 mb-2">
          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <strong>Firmante ${num}: ${nombre}</strong>
            ${tipoFirmante}
          </div>
          <table style="width:100%;border-collapse:collapse;font-size:12px">
            <tr><td style="border:1px solid #dbe4f0;padding:6px;width:30%"><strong>Profesion</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${profesion}</td></tr>
            <tr><td style="border:1px solid #dbe4f0;padding:6px"><strong>Celular</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${celular}</td></tr>
            <tr><td style="border:1px solid #dbe4f0;padding:6px"><strong>RAA / Registro</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${raa}</td></tr>
            <tr><td style="border:1px solid #dbe4f0;padding:6px"><strong>Correo</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${email}</td></tr>
            <tr><td style="border:1px solid #dbe4f0;padding:6px"><strong>RAAD (Registro de Avaluador)</strong></td><td style="border:1px solid #dbe4f0;padding:6px">${raadLink}</td></tr>
          </table>
        </div>`;
      }).join('');
      const resumen = `Firmantes registrados: ${rows.length}. RAADs cargados: ${rows.filter((r)=>String(r.raad_nombre||'').trim()!=='').length}/${rows.length}.`;
      return '<div class="muted" style="margin-bottom:8px">' + resumen + '</div>' + cuerpo;
    }

    function avpBuildInformeFinalHtml() {
      const activos = avpIncludedReportPeritos().filter(r => String(r?.nombre_evaluador || '').trim() !== '');
      const incluidosKeys = new Set(activos.map(r => avpPeritoKey(r?.nombre_evaluador || '')));
      const completos = (typeof h9PeritosCompletosAmbos === 'function' ? h9PeritosCompletosAmbos() : [])
        .filter(nombre => incluidosKeys.has(avpPeritoKey(nombre)));
      const vars = (typeof parseJsonSafe === 'function' ? parseJsonSafe('variables_modelo_json', []) : []) || [];
      const subfs = (typeof parseJsonSafe === 'function' ? parseJsonSafe('subfactores_modelo_json', []) : []) || [];
      const varsActivas = (Array.isArray(vars) ? vars : []).filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI');
      const subfsActivos = (Array.isArray(subfs) ? subfs : []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI');
      const valorBase = avpReportRead('valor_comercial_base');
      const fechaBase = avpReportRead('fecha_valor_comercial');
      const escenario = avpReportRead('escenario_rango');
      const coefMin = avpReportRead('coeficiente_minimo');
      const coefMax = avpReportRead('coeficiente_maximo');
      const resultCoef = document.getElementById('k_coef')?.textContent || '';
      const resultValor = document.getElementById('k_valor')?.textContent || '';
      const resultPuntaje = document.getElementById('k_puntaje')?.textContent || '';
      const origenSel = avpReportRead('origen_urbano_clave_select');
      const origen = origenSel && window.urbanoOrigenMap ? window.urbanoOrigenMap[origenSel] : null;

      const kpis = [
        ['Avalúo base', valorBase !== '' ? money(Number(valorBase)) : 'Pendiente'],
        ['Peritos activos', String(activos.length)],
        ['Peritos completos', String(completos.length)],
        ['Resultado calculado', resultValor || 'Pendiente']
      ].map(k => '<div class="report-kpi"><span>' + avpReportEsc(k[0]) + '</span><strong>' + avpReportEsc(k[1]) + '</strong></div>').join('');

      const peritosRows = activos.map((r, ix) => [
        avpReportEsc(String(ix + 1)),
        avpReportEsc(avpReportText(r?.nombre_evaluador)),
        avpReportEsc(avpReportText(r?.profesion_evaluador, 'No reportada')),
        avpReportEsc(avpReportText(r?.rol_evaluador, 'Consultado')),
        avpReportEsc(avpReportText(r?.registro_acreditacion, 'No reportado')),
        avpReportEsc(avpReportText(r?.especialidad_principal, 'No reportada')),
        'SI'
      ]);
      const factoresRows = factorOrder.map(fc => [
        avpReportEsc(fc),
        avpReportEsc(factorMeta[fc]?.nombre || fc),
        avpReportEsc(factorMeta[fc]?.descripcion || 'Pendiente de descripcion'),
        avpReportEsc(((Number(factorWeightsAHP[fc] || 0)) * 100).toFixed(2) + '%')
      ]);
      const subfactorRows = subfsActivos.slice(0, 80).map(s => [
        avpReportEsc(String(s?.codigo_factor_padre || '')),
        avpReportEsc(String(s?.codigo_subfactor || '')),
        avpReportEsc(String(s?.nombre_subfactor || '')),
        avpReportEsc(String(s?.naturaleza_subfactor || 'Directa'))
      ]);
      const califBlocks = activos.map(r => {
        const nombre = String(r?.nombre_evaluador || '').trim();
        const resumen = avpReportPeritoResumen(nombre);
        return '<h3>Calificaciones emitidas por ' + avpReportEsc(nombre || 'Perito sin nombre') + '</h3>' +
          resumen.map(item => {
            const estado = item.completo ? '<span class="avp-ok">Completo</span>' : '<span class="pending">Pendiente</span>';
            return '<p><strong>Escenario ' + avpReportEsc(item.escenario) + ':</strong> ' + estado + ' (' + item.diligenciados + ' de ' + item.total + ' comparaciones).</p>' +
              avpReportTable(['Par evaluado', 'Factores comparados', 'Valor Saaty'], item.rows, 'Sin calificaciones registradas para este escenario.');
          }).join('');
      }).join('');

      const origenHtml = origen ? avpReportTable(['Campo', 'Valor'], [
        ['Clave', avpReportEsc(origenSel)],
        ['Codigo', avpReportEsc(origen.codigo || '')],
        ['Solicitante', avpReportEsc(origen.solicitante || '')],
        ['Tipo', avpReportEsc(origen.tipo_avaluo || origen.tipo || '')],
        ['Finalidad', avpReportEsc(origen.finalidad || '')]
      ], '') : '<div class="avp-note">No se ha cargado un origen urbano para trazabilidad del avalúo base.</div>';

      return `
      <h1>Informe Final - Avalúo de Posesión</h1>
      <p class="muted">Documento de trabajo para revisión técnica y generación del entregable PDF.</p>
      <p class="muted"><strong>Avalúo base:</strong> ${avpReportEsc(avpReportIdentificacionAvaluo())}</p>
      <div class="report-kpis">${kpis}</div>
      <h2>10.0 Nota metodológica para el despacho</h2>
      <div class="avp-note">
        <p><strong>¿Qué es este informe?</strong> Es la primera aplicación documentada del Proceso Analítico Jerárquico (AHP, Saaty) para estimar el valor realizable del derecho de posesión sobre un inmueble perseguido en proceso ejecutivo. El método traduce las condiciones fácticas, jurídicas y económicas de la ocupación a una comparación pareada entre factores, integra el juicio directo de cada perito mediante agregación ponderada y produce un coeficiente técnico que pondera el valor comercial base.</p>
        <p><strong>¿Por qué este metodo?</strong> "El servicio a la humanidad es la mejor obra de una vida." Aplicar un modelo cuantitativo, trazable y replicable a un avalúo de posesion permite que el dictamen no dependa del criterio libre de un solo perito, sino de la matriz de juicios independientes emitidos por cada consultado.</p>
        <p><strong>Libertad del perito.</strong> Cada perito decide cuantos y cuales factores y subfactores evaluara. La regla de minimo 4 existe para blindar el modelo, no para imponer cobertura. Si el perito considera 3, 4 o los 6 factores, esa decision queda registrada y se preserva al recargar el avalúo. No se mezclan subfactores de un factor que el perito no quiso evaluar.</p>
        <p><strong>¿Qué prueba?</strong> La consistencia matemática de cada matriz de comparaciones, la trazabilidad de las decisiones (quién calificó, qué par comparó, qué valor asignó) y la coherencia del coeficiente final frente al juicio registrado por cada perito.</p>
        <p><strong>¿Por qué es defendible?</strong> El dictamen no se sostiene en una opinión libre, sino en comparaciones explícitas sujetas a razón de consistencia (CR) y replicables por el perito que se designe para su verificación. La independencia de los juicios individuales es la base del método.</p>
        <p><strong>Autor del método aplicado:</strong> Nassif Abuita Nassar, Ingeniero Industrial, RAA-001. La metodología AHP para posesión fue diseñada por él y se publica por primera vez en este informe.</p>
      </div>
<h2>10.1 Identificación del avalúo base</h2>
      ${avpReportTable(['Campo','Valor'], [
        ['Identificador del avalúo', avpReportEsc(String((typeof avpAvaluoActivoClave!=='undefined' ? avpAvaluoActivoClave : '') || 'Sin avalúo base seleccionado'))],
        ['Tipo de avalúo', avpReportEsc(String((typeof avpAvaluoActivoInfo!=='undefined' ? (avpAvaluoActivoInfo?.tipo_avaluo || 'Avalúo de Posesión') : 'Avalúo de Posesión')))],
        ['Afectación', avpReportEsc(String((typeof avpAvaluoActivoInfo!=='undefined' ? (avpAvaluoActivoInfo?.afectacion || '') : '')))],
        ['Valor comercial base', avpReportEsc(valorBase !== '' ? money(Number(valorBase)) : 'Pendiente de diligenciar')],
        ['Fecha valor comercial', avpReportEsc(avpReportText(fechaBase))],
        ['Escenario/rango', avpReportEsc(avpReportText(escenario))],
        ['Coeficiente mínimo', avpReportEsc(avpReportText(coefMin))],
        ['Coeficiente máximo', avpReportEsc(avpReportText(coefMax))],
        ['Puntaje calculado', avpReportEsc(avpReportText(resultPuntaje))],
        ['Coeficiente calculado', avpReportEsc(avpReportText(resultCoef))],
        ['Valor resultante', avpReportEsc(avpReportText(resultValor))]
      ], '')}
      <h2>10.2 Origen y trazabilidad del avalúo base</h2>
      ${origenHtml}
<h2>10.3 Alcance del avalúo de posesión</h2>
      <p>El presente informe consolida el análisis del derecho de posesión a partir del avalúo base disponible y del juicio directo que cada perito emite sobre el caso. El resultado no se presenta como un porcentaje arbitrario, sino como una consecuencia de variables, subfactores, matrices AHP y calificaciones trazables.</p>
<h2>10.4 Peritos o consultores intervinientes</h2>
      ${avpReportTable(['#','Nombre','Profesión','Rol','Registro','Especialidad','Califica'], peritosRows, 'No hay peritos activos registrados.')}
      <h2>10.5 Factores, pesos y subfactores del modelo</h2>
      ${avpReportTable(['Código','Factor','Definición','Peso actual'], factoresRows, 'No hay factores activos.')}
      <h3>Subfactores activos</h3>
      ${avpReportTable(['Factor','Código','Subfactor','Naturaleza'], subfactorRows, 'No hay subfactores activos.')}
      <h2>10.6 Calificaciones emitidas por perito</h2>
      ${califBlocks || '<div class="avp-note">No existen calificaciones registradas por perito.</div>'}
<h2>10.7 Resultado técnico y defensa metodológica</h2>
      <p>El porcentaje o coeficiente final debe interpretarse como resultado del modelo AHP aplicado al caso, con soporte en el juicio directo de los peritos consultados, sus comparaciones pareadas, la consistencia de las matrices y la ponderación de factores y subfactores. Ante una objeción, la trazabilidad anterior permite identificar quién calificó, qué comparó, qué valor asignó y cómo ese juicio se integró al resultado.</p>
<h2>10.8 Observaciones para cierre del entregable</h2>
      <p class="pending">Revise que el número mínimo de peritos esté completo, que existan calificaciones de juicio directo, que el avalúo base esté cargado y que el resultado calculado aparezca antes de emitir el PDF final.</p>
      <h2>10.9 Anexos del expediente</h2>
      ${avpRenderAnexos()}
      <h2>10.10 Perito(s) Responsable(s)</h2>
      ${avpRenderPeritosResponsablesInforme()}
    `;
    }

    function avpRenderInformeFinal() {
      const box = document.getElementById('avp_informe_final_preview');
      const status = document.getElementById('avp_informe_final_status');
      if (!box) return;
      box.innerHTML = avpBuildInformeFinalHtml();
      if (status) {
        const now = new Date();
        const incluidos = avpIncludedReportPeritos().filter(r => String(r?.nombre_evaluador || '').trim() !== '').length;
        status.textContent = 'Informe actualizado con la informacion disponible al ' + now.toLocaleString('es-CO') + '. Peritos incluidos: ' + incluidos + '.';
      }
    }

    function avpPdfPeritoResponsableListado() {
      if (typeof avpPeritoResponsableEstado !== 'undefined' && avpPeritoResponsableEstado.rows && avpPeritoResponsableEstado.rows.length) {
        return avpPeritoResponsableEstado.rows;
      }
      return Array.isArray(avpPeritosResponsablesSeed) ? avpPeritosResponsablesSeed : [];
    }

    function avpPdfPeritoResponsableNombre() {
      const rows = avpPdfPeritoResponsableListado();
      const principal = rows[0] || {};
      return avpReportEsc(String(principal.nombre || 'Pendiente por registrar')).trim() || 'Pendiente por registrar';
    }

    function avpPdfPeritoResponsableRaa() {
      const rows = avpPdfPeritoResponsableListado();
      const principal = rows[0] || {};
      return avpReportEsc(String(principal.raa || 'Sin RAA registrado'));
    }

    function avpPdfPeritoResponsableProfesion() {
      const rows = avpPdfPeritoResponsableListado();
      const principal = rows[0] || {};
      return avpReportEsc(String(principal.profesion || 'Sin profesion registrada'));
    }

    function avpPrintInformeFinal() {
      avpRenderInformeFinal();
      const report = document.getElementById('avp_informe_final_preview');
      if (!report) return;
      const w = window.open('', '_blank');
      if (!w) {
        alert('El navegador bloqueo la ventana de impresion. Permite ventanas emergentes para generar el PDF.');
        return;
      }
      w.document.open();
      const claveTitulo = String((typeof avpAvaluoActivoClave !== 'undefined' ? avpAvaluoActivoClave : '') || '').trim();
      const tituloPdf = claveTitulo ? ('Informe Final - Avalúo de Posesión (' + claveTitulo + ')') : 'Informe Final - Avalúo de Posesión';
      const styles = '<style>' +
        '@page{size:Letter;margin:18mm 16mm;}' +
        '*{box-sizing:border-box;}' +
        'body{font-family:Segoe UI,Arial,sans-serif;color:#111827;margin:0;line-height:1.55;font-size:12px;}' +
        '.cover{height:90vh;display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;border:1px solid #cbd5e1;border-radius:16px;padding:60px 40px;margin-bottom:30px;background:linear-gradient(135deg,#ffffff 0%,#eef5ff 100%);}' +
        '.cover .eyebrow{font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:#1d4ed8;font-weight:800;margin-bottom:18px;}' +
        '.cover h1{font-size:34px;line-height:1.18;margin:0 0 16px;color:#0f2557;}' +
        '.cover h2{font-size:18px;color:#1f2937;margin:0 0 28px;}' +
        '.cover .ident{font-size:13px;color:#1e293b;border:1px solid #cbd5e1;border-radius:10px;padding:14px 18px;margin:14px 0;background:#fff;}' +
        '.cover .ident strong{display:inline-block;min-width:140px;color:#0f2557;}' +
        '.cover .footer{margin-top:auto;font-size:11px;color:#475569;letter-spacing:.04em;text-transform:uppercase;}' +
        'h1{font-size:22px;margin:0 0 6px;color:#0f2557;}' +
        'h2{font-size:16px;color:#1d4ed8;border-bottom:1px solid #dbe4f0;padding-bottom:5px;margin:22px 0 8px;}' +
        'h3{font-size:13px;margin:16px 0 6px;color:#1e293b;}' +
        'p{margin:0 0 8px;}' +
        'table{width:100%;border-collapse:collapse;margin:8px 0 14px;font-size:11px;}' +
        'th,td{border:1px solid #dbe4f0;padding:6px;vertical-align:top;}' +
        'th{background:#f4f8ff;text-align:left;}' +
        '.report-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:12px 0;}' +
        '.report-kpi{border:1px solid #dbe4f0;border-radius:8px;padding:8px;background:#f8fbff;}' +
        '.report-kpi span{display:block;font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;}' +
        '.report-kpi strong{font-size:13px;color:#0f2557;}' +
        '.muted{color:#64748b;}' +
        '.pending{color:#92400e;font-weight:700;}' +
        '.avp-note{border:1px solid #f5dc9d;background:#fff8e8;border-radius:8px;padding:10px 12px;margin:10px 0;font-size:12px;}' +
        '.avp-ok{color:#166534;font-weight:700;}' +
        'a{color:#1d4ed8;text-decoration:none;font-weight:600;}' +
        'code{background:#f1f5f9;padding:1px 6px;border-radius:6px;font-size:11px;}' +
        '.footer-pdf{margin-top:24px;padding-top:12px;border-top:1px solid #dbe4f0;font-size:10px;color:#64748b;text-align:center;}' +
        '@media print{h1, h2, h3{page-break-after:avoid;} table, .avp-note, .report-kpi{page-break-inside:avoid;} .cover{page-break-after:always;}}' +
        '</style>';
      const coverHtml = '<section class="cover">' +
        '<div class="eyebrow" id="avp_pdf_eyebrow">Perito Responsable · Valuatoria</div>' +
        '<h1>' + tituloPdf + '</h1>' +
        '<h2>Proceso Analítico Jerárquico (AHP) — Juicio directo del perito sobre el caso</h2>' +
        '<div class="ident">' + avpReportIdentificacionAvaluo() + '</div>' +
        '<div class="ident" style="margin-top:18px"><strong>Perito Responsable:</strong> ' + avpPdfPeritoResponsableNombre() + '<br><strong>RAA:</strong> ' + avpPdfPeritoResponsableRaa() + '<br><strong>Profesion:</strong> ' + avpPdfPeritoResponsableProfesion() + '</div>' +
        '<div class="footer" id="avp_pdf_footer_system">Peritaje valuatorio independiente · Documento firmado por el perito responsable registrado</div>' +
        '</section>';
      const footerHtml = '<div class="footer-pdf">Documento generado el ' + new Date().toLocaleString('es-CO') + ' · Metodología AHP - Nassif Abuita Nassar, RAA-001</div>';
      w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>' + tituloPdf + '</title>' + styles + '</head><body>' + coverHtml + report.innerHTML + footerHtml + '<script>window.onload=function(){window.print();};<\/script></body></html>');
      w.document.close();
      if (claveTitulo) {
        try {
          w.document.title = tituloPdf;
        } catch (err) {}
      }
    }
    document.getElementById('avp_btn_refresh_final')?.addEventListener('click', avpRenderInformeFinal);
    document.getElementById('avp_btn_print_final')?.addEventListener('click', avpPrintInformeFinal);
    document.getElementById('avp_btn_select_peritos_final')?.addEventListener('click', function() {
      const panel = document.getElementById('avp_peritos_final_panel');
      if (panel && panel.style.display !== 'none') {
        panel.style.display = 'none';
        return;
      }
      avpRenderPeritosFinalPanel();
    });

    const tabs = [...document.querySelectorAll('.avp-tab')];
    const sheets = [...document.querySelectorAll('.avp-sheet')];
    const subtabs = [...document.querySelectorAll('.avp-subtab[data-subsheet]')];
    const subsheets = [...document.querySelectorAll('.avp-subsheet')];
    const activateSubsheetInSheet = (sheetId, targetSub) => {
      const sheetEl = document.getElementById(String(sheetId || ''));
      if (!sheetEl) return '';
      const localSubtabs = [...sheetEl.querySelectorAll('.avp-subtab[data-subsheet]')];
      const localSubs = [...sheetEl.querySelectorAll('.avp-subsheet')];
      if (!localSubtabs.length || !localSubs.length) return '';
      let chosen = String(targetSub || '').trim();
      if (chosen) {
        const sub = document.getElementById(chosen);
        if (!sub || !sheetEl.contains(sub)) chosen = '';
      }
      if (!chosen) {
        const cur = localSubtabs.find(x => x.classList.contains('active'));
        const curId = String(cur?.getAttribute('data-subsheet') || '').trim();
        const sub = document.getElementById(curId);
        if (curId && sub && sheetEl.contains(sub)) chosen = curId;
      }
      if (!chosen) {
        chosen = String(localSubtabs[0]?.getAttribute('data-subsheet') || '').trim();
      }
      localSubtabs.forEach(x => x.classList.remove('active'));
      localSubs.forEach(x => x.classList.remove('active'));
      if (!chosen) return '';
      const sb = localSubtabs.find(x => String(x.getAttribute('data-subsheet') || '').trim() === chosen);
      const ss = document.getElementById(chosen);
      if (sb) sb.classList.add('active');
      if (ss && sheetEl.contains(ss)) ss.classList.add('active');
      return chosen;
    };
    tabs.forEach(b => b.addEventListener('click', () => {
      const sheetId = String(b.dataset.sheet || '');
      const targetSub = String(b.dataset.subsheet || '').trim();
      tabs.forEach(x => x.classList.remove('active'));
      sheets.forEach(x => x.classList.remove('active'));
      b.classList.add('active');
      document.getElementById(sheetId)?.classList.add('active');
      const chosenSub = activateSubsheetInSheet(sheetId, targetSub);
      const uiSheet = document.getElementById('ui_sheet');
      const uiSub = document.getElementById('ui_subsheet');
      if (uiSheet) uiSheet.value = sheetId;
      if (uiSub) uiSub.value = chosenSub;
      if (sheetId === 's10' && typeof avpRenderInformeFinal === 'function') avpRenderInformeFinal();
      try {
        localStorage.setItem('avp_ui_sheet', sheetId);
      } catch (e) {}
      try {
        localStorage.setItem('avp_ui_subsheet', chosenSub);
      } catch (e) {}
      autosaveDebounced();
    }));
    subtabs.forEach(b => b.addEventListener('click', () => {
      const targetSub = String(b.dataset.subsheet || '').trim();
      const sheetEl = b.closest('.avp-sheet');
      const uiSheet = document.getElementById('ui_sheet');
      const uiSub = document.getElementById('ui_subsheet');
      if (sheetEl) {
        const localSubtabs = [...sheetEl.querySelectorAll('.avp-subtab[data-subsheet]')];
        const localSubs = [...sheetEl.querySelectorAll('.avp-subsheet')];
        localSubtabs.forEach(x => x.classList.remove('active'));
        localSubs.forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        const sub = document.getElementById(targetSub);
        if (sub && sheetEl.contains(sub)) sub.classList.add('active');
        if (uiSheet) uiSheet.value = String(sheetEl.id || '');
        try {
          localStorage.setItem('avp_ui_sheet', String(sheetEl.id || ''));
        } catch (e) {}
      } else {
        subtabs.forEach(x => x.classList.remove('active'));
        subsheets.forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        document.getElementById(targetSub)?.classList.add('active');
      }
      if (uiSub) uiSub.value = targetSub;
      try {
        localStorage.setItem('avp_ui_subsheet', targetSub);
      } catch (e) {}
      autosaveDebounced();
    }));
    document.querySelectorAll('.js-next-subsheet').forEach(btn => {
      btn.addEventListener('click', () => {
        const nxt = btn.dataset.next || '';
        const stepName = btn.dataset.stepName || ('Paso ' + nxt);
        const advance = () => {
          if (nxt.startsWith('s0_') || nxt.startsWith('s6_') || nxt.startsWith('s7_') || nxt.startsWith('s8_')) {
            const t = document.querySelector(`.avp-subtab[data-subsheet="${nxt}"]`);
            if (t) t.click();
          } else {
            const t = document.querySelector(`.avp-tab[data-sheet="${nxt}"]`);
            if (t) t.click();
          }
          autosaveDebounced();
          if (window.Swal) {
            const Toast = Swal.mixin({
              toast: true,
              position: 'top-end',
              showConfirmButton: false,
              timer: 1800,
              timerProgressBar: true
            });
            Toast.fire({
              icon: 'success',
              title: 'Avanzando a ' + stepName
            });
          }
        };
        if (window.Swal) {
          Swal.fire({
            icon: 'question',
            title: 'Guardar y continuar?',
            html: 'Se guardaran los cambios actuales y avanzaremos a <strong>' + stepName + '</strong>.',
            showCancelButton: true,
            confirmButtonText: '<i class="bi bi-check2-circle"></i> Si, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#1d4ed8',
            cancelButtonColor: '#6c757d',
            reverseButtons: true,
            allowOutsideClick: false
          }).then((r) => {
            if (r.isConfirmed) {
              if (typeof autosaveNow === 'function') {
                try {
                  autosaveNow();
                } catch (e) {}
              }
              advance();
            }
          });
        } else {
          if (!confirm('Guardar y continuar a ' + stepName + '?')) return;
          if (typeof autosaveNow === 'function') {
            try {
              autosaveNow();
            } catch (e) {}
          }
          advance();
        }
      });
    });

    function makeAcademiaEditable() {
      ['s0_1', 's0_2'].forEach(id => {
        const sec = document.getElementById(id);
        if (!sec) return;
        sec.querySelectorAll('tbody tr').forEach(tr => {
          const tds = tr.querySelectorAll('td');
          for (let i = 1; i < tds.length; i++) {
            const td = tds[i];
            if (td.querySelector('textarea,input,select')) continue;
            const txt = (td.innerText || '').trim();
            const key = 'ahp_' + id + '_r' + ([].indexOf.call(tr.parentNode.children, tr) + 1) + '_c' + (i + 1);
            td.innerHTML = `<textarea class="ahp-editable-cell" name="${key}">${txt}</textarea>`;
          }
        });
      });
    }

    function lockSequence() {
      factorOrder.forEach((f, i) => {
        const row = document.querySelector(`.factor-row[data-factor="${f}"]`);
        if (!row) return;
        const wp = Number(factorWeightsAHP[f] || 0);
        const p = wp * 100;
        const pesoEl = document.getElementById(`peso_${f.toLowerCase()}`);
        if (pesoEl) pesoEl.textContent = `${p.toFixed(1)}%`;
        const v1 = n(row.querySelector('.factor-calif[data-escenario="directo"]')?.value);
        const sugEl = document.getElementById(`sug_${f.toLowerCase()}`);
        let m = 0,
          sug = 0;
        if (sugEl) {
          if (!v1) {
            sugEl.textContent = 'Pendiente';
            sugEl.className = 'avp-warn';
          } else {
            m = v1;
            sug = ((m - 1) / 4) * 100;
            sugEl.textContent = `${sug.toFixed(2)}%`;
            sugEl.className = 'avp-ok';
          }
        }
        const calcEl = document.getElementById(`calc_${f.toLowerCase()}`);
        if (calcEl) {
          calcEl.textContent = `Traza AHP ${f}: peso por vector propio=${p.toFixed(2)}%. Calificacion directa=${m?m.toFixed(2):'pendiente'} => % sugerido=${m?sug.toFixed(2)+'%':'pendiente'}.`;
        }
        const consEl = document.getElementById(`cons_${f.toLowerCase()}`);
        if (consEl) {
          if (!v1) {
            consEl.textContent = 'Pendiente';
            consEl.className = 'avp-warn';
          } else {
            consEl.textContent = 'Pre-check OK';
            consEl.className = 'avp-ok';
          }
        }
        const done = row.querySelector('.factor-calif[data-escenario="directo"]')?.value !== '';
        const st = document.getElementById(`estado_${f.toLowerCase()}`);
        if (st) {
          st.textContent = done ? 'Completo' : 'Pendiente';
          st.className = done ? 'avp-ok' : 'avp-warn';
        }
        if (i + 1 < factorOrder.length) {
          const next = document.querySelector(`.factor-row[data-factor="${factorOrder[i+1]}"]`);
          if (next) next.classList.toggle('avp-locked', !done);
        }
        document.querySelectorAll(`.sub-row[data-factor="${f}"]`).forEach(r => r.classList.toggle('avp-locked', !done));
        const tab = document.querySelector(`.avp-tab[data-sheet="sf_${f.toLowerCase()}"]`);
        if (tab) tab.classList.toggle('avp-locked', !done);
      });
    }

    function calc() {
      if (window.PosesionAHPV2Config) return;
      lockSequence();
      paintAHPFactorStats();
      paintSubfactorStats();
      const byId = (id) => document.getElementById(id);
      const setText = (id, val) => {
        const el = byId(id);
        if (el) el.textContent = val;
      };
      const esc = byId('escenario_rango')?.value || 'A';
      const rg = ranges[esc] || ranges.A;
      const vcom = n(byId('valor_comercial_base')?.value);
      let total = 0;
      let pctAfectacion = 0;
      // Nota: el "coeficiente provisional" (cmin/cmax) se elimino del flujo del numeral 9.
      // Ahora la unica fuente del % final de afectacion es la INTENSIDAD PERICIAL
      // registrada por el perito en el numeral 9.3 (campo .intensidad por subfactor).
      // Cuando el perito no ha digitado intensidad, se usa un default moderado (0.50)
      // para mantener visible el calculo sin reemplazar el criterio del experto.
      const defaultIntensidad = 0.50;
      document.querySelectorAll('.sub-row').forEach(tr => {
        if (tr.classList.contains('avp-locked')) return;
        const f = tr.dataset.factor;
        const tipo = (tr.dataset.tipo || 'Directa').toLowerCase();
        const pf = Number(factorWeightsAHP[f] || 0);
        const sid = (tr.querySelector('.peso-subfactor')?.id || '').replace('peso_ahp_', '');
        const ps = Number(subfactorWeightsAHP[sid] || 0);
        const pg = pf * ps;
        const nat = n(tr.querySelector('.calif-natural').value);
        const hom = nat ? (tipo === 'inversa' ? (6 - nat) : nat) : 0;
        const intensidad = Math.max(0, Math.min(1, n(tr.querySelector('.intensidad')?.value) || defaultIntensidad));
        const contrib = pg * intensidad;
        tr.querySelector('.peso-factor').value = pf ? pf.toFixed(6) : '';
        tr.querySelector('.peso-subfactor').value = ps ? ps.toFixed(6) : '';
        tr.querySelector('.peso-global').value = pg ? pg.toFixed(6) : '';
        tr.querySelector('.calif-hom').value = hom ? hom.toFixed(0) : '';
        tr.querySelector('.aporte').value = contrib ? contrib.toFixed(6) : '';
        pctAfectacion += contrib;
      });
      const pctFinal = Math.max(0, Math.min(1, pctAfectacion));
      const val = vcom * pctFinal;
      setText('k_puntaje', pctFinal.toFixed(4));
      setText('k_coef', pctFinal.toFixed(6));
      setText('k_pct', (pctFinal * 100).toFixed(2) + '%');
      setText('k_valor', money(val));
      setText('k_lectura', rg.label);
    }

    function wireSchemaEditor() {
      const editor = document.getElementById('schema_editor'),
        hidden = document.getElementById('schema_json'),
        list = document.getElementById('factor_manager_list');
      const btnVal = document.getElementById('btn_schema_validar'),
        btnReset = document.getElementById('btn_schema_reset'),
        btnAdd = document.getElementById('btn_factor_agregar'),
        btnAddH2 = document.getElementById('btn_add_factor_h2'),
        btnDelH2 = document.getElementById('btn_del_factor_h2');
      const status = document.getElementById('schema_status');
      if (!editor || !hidden || !list) return;
      const initial = hidden.value;
      const norm = s => ((s || '').toUpperCase().trim().match(/^F\d+$/) ? (s || '').toUpperCase().trim() : '');
      const upd = (m, c) => {
        if (status) {
          status.textContent = m;
          status.className = 'avp-schema-status ' + (c || 'avp-warn')
        }
      };
      const parse = () => {
        try {
          return JSON.parse(editor.value || '{}')
        } catch (e) {
          return {
            factores: {},
            subfactores: {}
          }
        }
      };
      let working = (parse().subfactores && typeof parse().subfactores === 'object') ? parse().subfactores : {};
      const build = () => {
        const parsed = {
          factores: {},
          subfactores: {}
        };
        [...list.querySelectorAll('.factor-item')].forEach(row => {
          const code = norm(row.querySelector('[data-k="codigo"]').value);
          if (!code) return;
          const nombre = (row.querySelector('[data-k="nombre"]').value || '').trim() || code;
          const descripcion = (row.querySelector('[data-k="descripcion"]').value || '').trim();
          const tipo = ((row.querySelector('[data-k="tipo"]').value || 'Directa') === 'Inversa') ? 'Inversa' : 'Directa';
          const pp = Number(row.querySelector('[data-k="pp"]').value || 0),
            pn = Number(row.querySelector('[data-k="pn"]').value || 0),
            ppo = Number(row.querySelector('[data-k="ppo"]').value || 0);
          parsed.factores[code] = {
            id: `factor_${code.toLowerCase()}_${nombre.toLowerCase().replace(/[^a-z0-9]+/g,'_')}`,
            codigo: code,
            nombre,
            tipo,
            descripcion,
            peso_propietario: pp,
            peso_neutral: pn,
            peso_poseedor: ppo,
            hoja_ahp: `AHP_${code}`
          };
        });
        Object.entries(working || {}).forEach(([k, sf]) => {
          const f = (sf && sf.factor) ? String(sf.factor) : '';
          if (f && parsed.factores[f]) parsed.subfactores[k] = sf;
        });
        return parsed;
      };
      const sync = () => {
        const p = build();
        editor.value = JSON.stringify(p, null, 2);
        hidden.value = editor.value;
      };
      const addRow = (fc, fd) => {
        const code = fc || '';
        const name = (fd?.nombre || '');
        const desc = (fd?.descripcion || '');
        const tipo = (fd?.tipo || 'Directa');
        const pp = (fd?.peso_propietario ?? 0),
          pn = (fd?.peso_neutral ?? 0),
          ppo = (fd?.peso_poseedor ?? 0);
        const card = document.createElement('div');
        card.className = 'factor-item avp-card';
        card.style.padding = '12px';
        card.innerHTML = `<div class="avp-grid" style="grid-template-columns:1.2fr 1fr 1fr 1fr 1fr 1fr"><div class="avp-field"><label>Codigo</label><input data-k="codigo" value="${code}"></div><div class="avp-field"><label>Nombre</label><input data-k="nombre" value="${name}"></div><div class="avp-field"><label>Tipo</label><select data-k="tipo"><option ${tipo==='Directa'?'selected':''}>Directa</option><option ${tipo==='Inversa'?'selected':''}>Inversa</option></select></div><div class="avp-field"><label>Peso P</label><input data-k="pp" type="number" step="0.0001" value="${pp}"></div><div class="avp-field"><label>Peso N</label><input data-k="pn" type="number" step="0.0001" value="${pn}"></div><div class="avp-field"><label>Peso Po</label><input data-k="ppo" type="number" step="0.0001" value="${ppo}"></div></div><div class="avp-grid" style="grid-template-columns:2fr auto;margin-top:8px"><div class="avp-field"><label>Definicion/alcance</label><textarea data-k="descripcion" rows="3">${desc}</textarea></div><div style="display:flex;align-items:end"><button type="button" class="btn btn-outline-danger btn-sm btn-remove-factor">- Eliminar</button></div></div>`;
        list.appendChild(card);
        card.querySelectorAll('input,select,textarea').forEach(el => el.addEventListener('input', sync));
        card.querySelector('.btn-remove-factor').addEventListener('click', () => {
          card.remove();
          sync();
          upd('Factor eliminado.', 'avp-warn');
        });
      };
      const render = () => {
        const p = parse();
        list.innerHTML = '';
        working = (p.subfactores && typeof p.subfactores === 'object') ? p.subfactores : {};
        Object.entries(p.factores || {}).forEach(([fc, fd]) => addRow(fc, fd));
        if (Object.keys(p.factores || {}).length === 0) addRow('F1', {
          nombre: '',
          descripcion: '',
          tipo: 'Directa',
          peso_propietario: 0,
          peso_neutral: 0,
          peso_poseedor: 0
        });
        sync();
      };
      render();
      if (btnVal) {
        btnVal.addEventListener('click', () => {
          const p = build();
          editor.value = JSON.stringify(p, null, 2);
          hidden.value = editor.value;
          let sp = 0,
            sn = 0,
            spo = 0;
          Object.values(p.factores || {}).forEach(f => {
            sp += Number(f.peso_propietario || 0);
            sn += Number(f.peso_neutral || 0);
            spo += Number(f.peso_poseedor || 0);
          });
          const ok = Math.abs(sp - 1) <= 0.0001 && Math.abs(sn - 1) <= 0.0001 && Math.abs(spo - 1) <= 0.0001;
          if (ok) upd(`OK: pesos suman 100% (P=${(sp*100).toFixed(2)}%, N=${(sn*100).toFixed(2)}%, Po=${(spo*100).toFixed(2)}%).`, 'avp-ok');
          else upd(`Revisar: suma de pesos != 100% (P=${(sp*100).toFixed(2)}%, N=${(sn*100).toFixed(2)}%, Po=${(spo*100).toFixed(2)}%).`, 'avp-bad');
        });
      }
      if (btnAdd) {
        btnAdd.addEventListener('click', () => {
          const next = (list.querySelectorAll('.factor-item').length || 0) + 1;
          addRow(`F${next}`, {
            nombre: '',
            descripcion: '',
            tipo: 'Directa',
            peso_propietario: 0,
            peso_neutral: 0,
            peso_poseedor: 0
          });
          sync();
          upd('Factor agregado. Completa y valida sumatoria.', 'avp-ok');
        });
      }
      if (btnAddH2 && btnAdd) {
        btnAddH2.addEventListener('click', () => {
          btnAdd.click();
          document.querySelector('.avp-tab[data-sheet="s1"]')?.click();
        });
      }
      if (btnDelH2) {
        btnDelH2.addEventListener('click', () => {
          const code = ((prompt('Codigo del factor a eliminar (ej: F2):', '') || '').toUpperCase().trim());
          if (!/^F\d+$/.test(code)) {
            alert('Codigo invalido.');
            return;
          }
          const rows = [...list.querySelectorAll('.factor-item')];
          const t = rows.find(r => ((r.querySelector('[data-k="codigo"]')?.value || '').toUpperCase().trim() === code));
          if (!t) {
            alert('No existe ese factor.');
            return;
          }
          if (!confirm(`Se eliminara ${code}. Continuar?`)) return;
          t.remove();
          sync();
          upd(`Factor ${code} eliminado. Guarda borrador y recarga.`, 'avp-warn');
          document.querySelector('.avp-tab[data-sheet="s1"]')?.click();
        });
      }
      if (btnReset) {
        btnReset.addEventListener('click', () => {
          editor.value = initial;
          render();
          upd('Estructura restaurada.', 'avp-warn');
        });
      }
    }

    window.updateS85Panorama = function() {
      const body = document.getElementById('s8_matrices_nivel_body');
      const box = document.getElementById('s8_matrices_panorama');
      const bodyPersp = document.getElementById('s8_matrices_perspectiva_body');
      const valBox = document.getElementById('s8_matriz_validacion');
      if (!body) return;
      let vars = [];
      let subf = [];
      let evals = [];
      try {
        const v = (document.getElementById('variables_modelo_json')?.value || '').trim();
        if (v) vars = JSON.parse(v);
      } catch (e) {}
      try {
        const s = (document.getElementById('subfactores_modelo_json')?.value || '').trim();
        if (s) subf = JSON.parse(s);
      } catch (e) {}
      try {
        const e = (document.getElementById('evaluadores_json')?.value || '').trim();
        if (e) evals = JSON.parse(e);
      } catch (e) {}
      const activos = (vars || []).filter(r => String(r.variable_activa || '').toUpperCase() === 'SI');
      const codigos = activos.map(r => String(r.codigo_variable || '').trim().toUpperCase()).filter(Boolean);
      const subfAct = (subf || []).filter(r => String(r.subfactor_activo || '').toUpperCase() === 'SI');
      const rows = [];
      const factoresTxt = codigos.length ? codigos.join(', ') : 'Ninguno activo';
      rows.push(`<tr><td>Factores principales</td><td>Factores activos (${codigos.length}): ${factoresTxt}</td></tr>`);
      codigos.forEach(fc => {
        const delFactor = subfAct.filter(s => String(s.codigo_factor_padre || '').toUpperCase() === fc);
        const lista = delFactor.map(s => String(s.codigo_subfactor || '').trim()).filter(Boolean);
        rows.push(`<tr><td>Subfactores ${fc}</td><td>Total: ${lista.length}${lista.length ? ` | ${lista.join(', ')}` : ' | Sin subfactores activos'}</td></tr>`);
      });
      if (!codigos.length) {
        rows.push('<tr><td>Subfactores</td><td>Activa variables en 6.4 para construir matrices por factor.</td></tr>');
      }
      rows.push(`<tr><td><strong>Total general</strong></td><td><strong>Factores activos: ${codigos.length} | Subfactores activos: ${subfAct.length}</strong></td></tr>`);
      body.innerHTML = rows.join('');

      if (bodyPersp) {
        const activeEvals = (evals || []).filter(r =>
          String(r.evaluador_activo || '').toUpperCase() === 'SI' &&
          String(r.nombre_evaluador || '').trim() !== ''
        );
        const yn = (v) => String(v || '').toUpperCase() === 'SI';
        const nProp = activeEvals.filter(r => yn(r.califica_propietario)).length;
        const nPos = activeEvals.filter(r => yn(r.califica_poseedor)).length;
        const nNeu = activeEvals.filter(r => yn(r.califica_propietario) && yn(r.califica_poseedor)).length;
        bodyPersp.innerHTML = [
          `<tr><td>Propietario</td><td>Calificacion activa | Evaluadores activos: ${nProp}</td></tr>`,
          `<tr><td>Poseedor</td><td>Calificacion activa | Evaluadores activos: ${nPos}</td></tr>`,
          `<tr><td>Neutral</td><td>Automatico (promedio P/Po) | Evaluadores con P y Po: ${nNeu}</td></tr>`,
          `<tr><td><strong>Total</strong></td><td><strong>Evaluadores activos: ${activeEvals.length} | Cobertura total: ${nProp+nPos}</strong></td></tr>`
        ].join('');

        const parseFactores = (txt) => String(txt || '')
          .split(',')
          .map(x => x.trim().toUpperCase())
          .filter(Boolean);
        const expected = codigos.slice().sort();
        const sameList = (arr) => arr.length === expected.length && arr.every((v, i) => v === expected[i]);
        const faltas = [];

        activeEvals.forEach((ev, ix) => {
          const nom = String(ev.nombre_evaluador || `Evaluador ${ix+1}`).trim();
          const p = String(ev.califica_propietario || '').toUpperCase() === 'SI';
          const po = String(ev.califica_poseedor || '').toUpperCase() === 'SI';
          if (!(p || po)) faltas.push(`${nom}: no cubre ningun escenario (P/Po).`);
          const asign = parseFactores(ev.factores_asignados).sort();
          if (expected.length && !sameList(asign)) faltas.push(`${nom}: factores_asignados no coincide con factores activos (${expected.join(', ')}).`);
        });

        const escenariosOk = (nProp >= 1) && (nPos >= 1);
        const strictOk = activeEvals.length >= 1 && escenariosOk && !faltas.length;
        if (valBox) {
          if (strictOk) {
            valBox.innerHTML = `<span class="avp-chip avp-chip-c" style="margin-right:8px">VERDE</span> OK matricial: corrida completa. Todas las matrices AHP quedan cuadradas (n x n), con el mismo panel de evaluadores en P/Po/N y mismos factores activos.`;
            valBox.className = 'avp-schema-status avp-ok';
          } else {
            const baseMsg = activeEvals.length === 0 ?
              'Sin evaluadores validos: no se puede validar corrida.' :
              (activeEvals.length < 3 ?
                `Cobertura insuficiente: solo ${activeEvals.length} evaluadores validos (minimo 1).` :
                (!escenariosOk ?
                  `Corrida incompleta por escenario: Propietario=${nProp}, Poseedor=${nPos}. Regla: cada escenario debe tener al menos 1 perito activo.` :
                  `Corrida incompleta: ${faltas.join(' | ')}`));
            valBox.innerHTML = `<span class="avp-chip avp-chip-a" style="margin-right:8px">ROJO</span> ${baseMsg} Regla: la consolidacion AHP por escenario usa media geometrica sobre juicios a_ij.`;
            valBox.className = 'avp-schema-status avp-bad';
          }
        }
      }

      if (box) {
        box.textContent = codigos.length ?
          `Panorama actual: ${codigos.length} factores activos y ${subfAct.length} subfactores activos listos para matrices AHP del modulo 9.` :
          'Panorama actual: no hay factores activos. Activa en 6.4 (variables) y consulta el checklist en 6.3 para definir que se calificara.';
      }
    };

    function normalizeSeedRows(seed) {
      if (Array.isArray(seed)) return seed.slice();
      if (seed && typeof seed === 'object') return Object.values(seed);
      return [];
    }

    function wireVariablesModule() {
      const box = document.getElementById('variables_ficha_container');
      const jsonHidden = document.getElementById('variables_modelo_json');
      const msg = document.getElementById('variables_validacion_msg');
      const msg2 = document.getElementById('variables_resumen_validacion');
      const btnAdd = document.getElementById('btn_var_agregar');
      const btnDup = document.getElementById('btn_var_duplicar');
      const btnOff = document.getElementById('btn_var_desactivar');
      const btnRestore = document.getElementById('btn_var_restaurar_base');
      const btnVal = document.getElementById('btn_var_guardar_validar');
      const btnVal2 = document.getElementById('btn_var_validar_s6_5');
      const btnSend = document.getElementById('btn_var_enviar_ahp');
      const btnSend2 = document.getElementById('btn_var_enviar_ahp_s6_5');
      if (!box || !jsonHidden) return;

      const naturalezaOpts = ['Directa', 'Inversa', 'Mixta'];
      const baseVars = normalizeSeedRows(variablesBaseSeed);
      let rows = baseVars.map((v, i) => ({
        codigo_variable: v.codigo_variable || `F${i+1}`,
        nombre_variable: v.nombre_variable || '',
        definicion_variable: v.definicion_variable || '',
        alcance_incluye: v.alcance_incluye || '',
        alcance_no_incluye: v.alcance_no_incluye || '',
        naturaleza_variable: v.naturaleza_variable || 'Directa',
        evidencia_requerida: v.evidencia_requerida || '',
        metodo_observacion: v.metodo_observacion || '',
        lectura_tecnica: v.lectura_tecnica || '',
        limitaciones_variable: v.limitaciones_variable || '',
        variable_activa: (String(v.variable_activa || 'SI').toUpperCase() === 'NO' ? 'NO' : 'SI'),
        orden_variable: v.orden_variable || i + 1
      }));
      try {
        const cur = (jsonHidden.value || '').trim();
        if (cur) {
          const p = JSON.parse(cur);
          if (Array.isArray(p) && p.length) rows = p;
        }
      } catch (e) {}

      const field = (k, v, idx, type = 'text') => {
        if (type === 'select') {
          return `<select data-k="${k}" data-idx="${idx}">${naturalezaOpts.map(op=>`<option ${op===v?'selected':''}>${op}</option>`).join('')}</select>`;
        }
        if (type === 'yn') {
          return `<select data-k="${k}" data-idx="${idx}"><option value="SI" ${String(v).toUpperCase()==='SI'?'selected':''}>SI</option><option value="NO" ${String(v).toUpperCase()==='NO'?'selected':''}>NO</option></select>`;
        }
        if (type === 'prio') {
          return `<select data-k="${k}" data-idx="${idx}"><option value="Alto" ${String(v).toUpperCase()==='ALTO'?'selected':''}>Alto</option><option value="Medio" ${String(v).toUpperCase()==='MEDIO'?'selected':''}>Medio</option><option value="Bajo" ${String(v).toUpperCase()==='BAJO'?'selected':''}>Bajo</option></select>`;
        }
        if (type === 'factor') {
          return `<select data-k="${k}" data-idx="${idx}">${factorOpts.map(op=>`<option value="${op.value}" ${op.value===v?'selected':''}>${op.label}</option>`).join('')}</select>`;
        }
        if (type === 'num') {
          return `<input type="number" data-k="${k}" data-idx="${idx}" value="${String(v??'').replace(/"/g,'&quot;')}">`;
        }
        if (type === 'ta') {
          return `<textarea data-k="${k}" data-idx="${idx}">${String(v??'')}</textarea>`;
        }
        return `<input type="text" data-k="${k}" data-idx="${idx}" value="${String(v??'').replace(/"/g,'&quot;')}">`;
      };

      const render = () => {
        box.innerHTML = '';
        rows.forEach((r, idx) => {
          const wrap = document.createElement('div');
          wrap.className = 'avp-card';
          wrap.style.padding = '12px';
          wrap.innerHTML = `
          <h5 style="margin:0 0 8px">Variable ${idx+1}</h5>
          <div class="avp-grid" style="grid-template-columns:140px 1fr 180px 140px">
            <div class="avp-field"><label>codigo_variable</label>${field('codigo_variable',r.codigo_variable,idx)}</div>
            <div class="avp-field"><label>nombre_variable</label>${field('nombre_variable',r.nombre_variable,idx)}</div>
            <div class="avp-field"><label>naturaleza_variable</label>${field('naturaleza_variable',r.naturaleza_variable,idx,'select')}</div>
            <div class="avp-field"><label>orden_variable</label>${field('orden_variable',r.orden_variable,idx,'num')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>definicion_variable</label>${field('definicion_variable',r.definicion_variable,idx,'ta')}</div>
            <div class="avp-field"><label>lectura_tecnica</label>${field('lectura_tecnica',r.lectura_tecnica,idx,'ta')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>alcance_incluye</label>${field('alcance_incluye',r.alcance_incluye,idx,'ta')}</div>
            <div class="avp-field"><label>alcance_no_incluye</label>${field('alcance_no_incluye',r.alcance_no_incluye,idx,'ta')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>evidencia_requerida</label>${field('evidencia_requerida',r.evidencia_requerida,idx,'ta')}</div>
            <div class="avp-field"><label>metodo_observacion</label>${field('metodo_observacion',r.metodo_observacion,idx,'ta')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 220px">
            <div class="avp-field"><label>limitaciones_variable</label>${field('limitaciones_variable',r.limitaciones_variable,idx,'ta')}</div>
            <div class="avp-field"><label>variable_activa</label>${field('variable_activa',r.variable_activa,idx,'yn')}</div>
          </div>
        `;
          box.appendChild(wrap);
        });
        sync();
        box.querySelectorAll('[data-k]').forEach(el => {
          el.addEventListener('input', onEdit);
          el.addEventListener('change', onEdit);
          if (el.tagName === 'TEXTAREA') {
            autoResizeTextarea(el);
            el.addEventListener('input', () => autoResizeTextarea(el));
          }
        });
      };
      const onEdit = (e) => {
        const k = e.target.dataset.k,
          idx = Number(e.target.dataset.idx || 0);
        if (!rows[idx]) return;
        rows[idx][k] = e.target.value;
        sync();
      };
      const sync = () => {
        jsonHidden.value = JSON.stringify(rows);
        jsonHidden.dispatchEvent(new Event('input', {
          bubbles: true
        }));
        jsonHidden.dispatchEvent(new Event('change', {
          bubbles: true
        }));
        document.dispatchEvent(new CustomEvent('evaluadores:updated'));
        if (window.updateS85Panorama) window.updateS85Panorama();
      };
      const validate = () => {
        const errs = [];
        rows.forEach((r, i) => {
          const tag = `Variable ${i+1}`;
          if (!String(r.codigo_variable || '').trim()) errs.push(`${tag}: codigo obligatorio.`);
          if (!String(r.nombre_variable || '').trim()) errs.push(`${tag}: nombre obligatorio.`);
          if (!String(r.definicion_variable || '').trim()) errs.push(`${tag}: definicion obligatoria.`);
          if (!['Directa', 'Inversa', 'Mixta'].includes(String(r.naturaleza_variable || ''))) errs.push(`${tag}: naturaleza obligatoria.`);
        });
        const active = rows.filter(r => String(r.variable_activa || '').toUpperCase() === 'SI').length;
        if (active < 4) errs.push('Deben existir al menos 4 factores activos (minimo metodologico para AHP de posesion).');
        if (msg) {
          msg.textContent = errs.length ? `Validacion: ${errs.join(' | ')}` : 'Validacion correcta. Ya puedes enviar variables al AHP.';
          msg.className = 'avp-schema-status ' + (errs.length ? 'avp-bad' : 'avp-ok');
        }
        if (msg2) {
          msg2.textContent = errs.length ? 'Pendiente: revisar campos obligatorios.' : `OK: ${active} variables activas listas para AHP.`;
          msg2.className = 'avp-schema-status ' + (errs.length ? 'avp-warn' : 'avp-ok');
        }
        return !errs.length;
      };
      const paintVarBaseSelectors = () => {
        document.querySelectorAll('.var-include-select').forEach(sel => {
          const code = String(sel.dataset.varCode || '').trim().toUpperCase();
          const row = rows.find(r => String(r.codigo_variable || '').trim().toUpperCase() === code);
          if (row) sel.value = (String(row.variable_activa || '').toUpperCase() === 'NO' ? 'NO' : 'SI');
          const chip = document.querySelector(`.var-estado-chip[data-var-estado="${code}"]`);
          const isOn = sel.value === 'SI';
          if (chip) {
            chip.textContent = isOn ? 'Activo' : 'Excluido';
            chip.className = 'var-estado-chip avp-chip ' + (isOn ? 'avp-chip-c' : 'avp-chip-a');
          }
        });
      };
      document.querySelectorAll('.var-include-select').forEach(sel => {
        sel.addEventListener('change', () => {
          const code = String(sel.dataset.varCode || '').trim().toUpperCase();
          const row = rows.find(r => String(r.codigo_variable || '').trim().toUpperCase() === code);
          if (row) {
            row.variable_activa = sel.value === 'NO' ? 'NO' : 'SI';
            sync();
            paintVarBaseSelectors();
            validate();
            if (window.updateS85Panorama) window.updateS85Panorama();
          }
        });
      });

      // Sincronizar la tabla HTML estatica (.avp-factor-check) con el array rows
      document.querySelectorAll('input.avp-factor-check').forEach(chk => {
        chk.addEventListener('change', () => {
          const code = String(chk.getAttribute('data-avp-codigo') || '').trim().toUpperCase();
          const row = rows.find(r => String(r.codigo_variable || '').trim().toUpperCase() === code);
          if (row) {
            row.variable_activa = chk.checked ? 'SI' : 'NO';
            sync();
            paintVarBaseSelectors();
            validate();
            if (window.updateS85Panorama) window.updateS85Panorama();
            avpPersistVariablesYSubfactores();
          }
        });
      });

      if (btnAdd) {
        btnAdd.addEventListener('click', () => {
          rows.push({
            codigo_variable: '',
            nombre_variable: '',
            definicion_variable: '',
            alcance_incluye: '',
            alcance_no_incluye: '',
            naturaleza_variable: 'Directa',
            evidencia_requerida: '',
            metodo_observacion: '',
            lectura_tecnica: '',
            limitaciones_variable: '',
            variable_activa: 'SI',
            orden_variable: rows.length + 1
          });
          render();
          if (msg) {
            msg.textContent = 'Variable agregada. Completa los campos y guarda.';
            msg.className = 'avp-schema-status avp-ok';
          }
        });
      }
      if (btnDup) {
        btnDup.addEventListener('click', () => {
          const code = (prompt('Codigo de variable a duplicar (ej: F2). Deja vacio para duplicar la ultima:', '') || '').trim().toUpperCase();
          const f = code ?
            rows.find(r => String(r.codigo_variable || '').trim().toUpperCase() === code) :
            (rows.length ? rows[rows.length - 1] : null);
          if (!f) {
            alert('No existe variable para duplicar.');
            return;
          }
          rows.push({
            ...f,
            codigo_variable: '',
            nombre_variable: `${f.nombre_variable||'Variable'} (copia)`,
            orden_variable: rows.length + 1
          });
          render();
          if (msg) {
            msg.textContent = 'Variable duplicada. Ajusta codigo y nombre antes de validar.';
            msg.className = 'avp-schema-status avp-ok';
          }
        });
      }
      if (btnOff) {
        btnOff.addEventListener('click', () => {
          const code = (prompt('Codigo de variable a desactivar (ej: F2). Deja vacio para desactivar la ultima activa:', '') || '').trim().toUpperCase();
          const f = code ?
            rows.find(r => String(r.codigo_variable || '').trim().toUpperCase() === code) : [...rows].reverse().find(r => String(r.variable_activa || 'SI').toUpperCase() === 'SI');
          if (!f) {
            alert('No existe variable para desactivar.');
            return;
          }
          f.variable_activa = 'NO';
          render();
          if (msg) {
            msg.textContent = 'Variable desactivada.';
            msg.className = 'avp-schema-status avp-warn';
          }
        });
      }
      if (btnRestore) {
        btnRestore.addEventListener('click', () => {
          rows = baseVars.map((v, i) => ({
            ...v,
            orden_variable: (v.orden_variable || i + 1)
          }));
          render();
          if (msg) {
            msg.textContent = 'Variables base F1-F6 restauradas.';
            msg.className = 'avp-schema-status avp-ok';
          }
        });
      }
      if (btnVal) {
        btnVal.addEventListener('click', () => {
          validate();
          sync();
          avpPersistVariablesYSubfactores();
        });
      }
      if (btnVal2) {
        btnVal2.addEventListener('click', () => {
          validate();
          sync();
          avpPersistVariablesYSubfactores();
        });
      }
      const sendAHP = () => {
        if (!validate()) return;
        const active = rows.filter(r => String(r.variable_activa || '').toUpperCase() === 'SI');
        sync();
        avpPersistVariablesYSubfactores();
        alert(`Se enviaran ${active.length} variables activas al AHP.`);
        document.querySelector('.avp-tab[data-sheet="s7"]')?.click();
      };
      if (btnSend) {
        btnSend.addEventListener('click', sendAHP);
      }
      if (btnSend2) {
        btnSend2.addEventListener('click', sendAHP);
      }
      render();
      paintVarBaseSelectors();
      if (window.updateS85Panorama) window.updateS85Panorama();
    }

    function wireSubfactoresModule() {
      const box = document.getElementById('subfactores_ficha_container');
      const jsonHidden = document.getElementById('subfactores_modelo_json');
      const outJson = document.getElementById('subfactores_salida_json');
      const msg = document.getElementById('subfactores_validacion_msg');
      const msg2 = document.getElementById('subfactores_resumen_validacion');
      const selector = document.getElementById('codigo_factor_padre_selector');
      const btnAdd = document.getElementById('btn_subf_agregar');
      const btnDup = document.getElementById('btn_subf_duplicar');
      const btnOff = document.getElementById('btn_subf_desactivar');
      const btnRestore = document.getElementById('btn_subf_restaurar_base');
      const btnVal = document.getElementById('btn_subf_guardar_validar');
      const btnVal2 = document.getElementById('btn_subf_validar_s7_6');
      const btnSend = document.getElementById('btn_subf_enviar_ahp');
      const btnSend2 = document.getElementById('btn_subf_enviar_ahp_s7_6');
      if (!box || !jsonHidden || !selector) return;

      const naturalezaOpts = ['Directa', 'Inversa', 'Mixta'];
      const factorMap = {};
      Object.entries(factorNamesByCode || {}).forEach(([k, v]) => factorMap[String(k).trim().toUpperCase()] = String(v || k));
      const getFactorName = (code) => factorMap[String(code || '').trim().toUpperCase()] || String(code || '');
      const getFactorDefs = (code) => {
        const c = String(code || '').trim().toUpperCase();
        return (factorDefs && factorDefs[c]) ? factorDefs[c] : {
          nombre: getFactorName(code),
          definicion: '',
          alcance_incluye: '',
          alcance_no_incluye: '',
          lectura_tecnica: '',
          evidencia_requerida: '',
          metodo_observacion: '',
          limitaciones: '',
          naturaleza: 'Directa',
          prioridad: 'Medio'
        };
      };
      const baseSubf = normalizeSeedRows(subfactoresBaseSeed);
      let rows = baseSubf.map((s, i) => {
        const fc = s.codigo_factor_padre || '';
        const fd = getFactorDefs(fc);
        return {
          codigo_factor_padre: fc,
          nombre_factor_padre: s.nombre_factor_padre || fd.nombre || getFactorName(fc),
          codigo_subfactor: s.codigo_subfactor || '',
          nombre_subfactor: s.nombre_subfactor || '',
          definicion_subfactor: s.definicion_subfactor || fd.definicion || '',
          alcance_incluye: s.alcance_incluye || fd.alcance_incluye || '',
          alcance_no_incluye: s.alcance_no_incluye || fd.alcance_no_incluye || '',
          naturaleza_subfactor: s.naturaleza_subfactor || fd.naturaleza || 'Directa',
          evidencia_requerida: s.evidencia_requerida || fd.evidencia_requerida || '',
          metodo_observacion: s.metodo_observacion || fd.metodo_observacion || '',
          lectura_tecnica: s.lectura_tecnica || fd.lectura_tecnica || '',
          limitaciones_subfactor: s.limitaciones_subfactor || fd.limitaciones || '',
          prioridad: s.prioridad || fd.prioridad || 'Medio',
          subfactor_activo: (String(s.subfactor_activo || 'SI').toUpperCase() === 'NO' ? 'NO' : 'SI'),
          orden_subfactor: s.orden_subfactor || i + 1
        };
      });
      try {
        const cur = (jsonHidden.value || '').trim();
        if (cur) {
          const p = JSON.parse(cur);
          if (Array.isArray(p) && p.length) rows = p;
        }
      } catch (e) {}

      const field = (k, v, idx, type = 'text') => {
        if (type === 'select') {
          return `<select data-k="${k}" data-idx="${idx}">${naturalezaOpts.map(op=>`<option ${op===v?'selected':''}>${op}</option>`).join('')}</select>`;
        }
        if (type === 'yn') {
          return `<select data-k="${k}" data-idx="${idx}"><option value="SI" ${String(v).toUpperCase()==='SI'?'selected':''}>SI</option><option value="NO" ${String(v).toUpperCase()==='NO'?'selected':''}>NO</option></select>`;
        }
        if (type === 'num') {
          return `<input type="number" data-k="${k}" data-idx="${idx}" value="${String(v??'').replace(/"/g,'&quot;')}">`;
        }
        if (type === 'factor') {
          const opts = Object.entries(factorMap).map(([fc, fn]) => `<option value="${fc}" ${String(v||'').toUpperCase()===fc?'selected':''}>${fc} - ${fn}</option>`).join('');
          return `<select data-k="${k}" data-idx="${idx}">${opts}</select>`;
        }
        if (type === 'ta') {
          return `<textarea data-k="${k}" data-idx="${idx}">${String(v??'')}</textarea>`;
        }
        return `<input type="text" data-k="${k}" data-idx="${idx}" value="${String(v??'').replace(/"/g,'&quot;')}">`;
      };

      const sync = () => {
        jsonHidden.value = JSON.stringify(rows);
        const salida = rows
          .filter(r => String(r.subfactor_activo || '').toUpperCase() === 'SI')
          .sort((a, b) => Number(a.orden_subfactor || 0) - Number(b.orden_subfactor || 0))
          .map(r => ({
            codigo_factor_padre: r.codigo_factor_padre,
            codigo_subfactor: r.codigo_subfactor,
            nombre_subfactor: r.nombre_subfactor,
            naturaleza_subfactor: r.naturaleza_subfactor,
            subfactor_activo: true,
            orden_subfactor: Number(r.orden_subfactor || 0)
          }));
        if (outJson) outJson.value = JSON.stringify(salida, null, 2);
        if (window.updateS85Panorama) window.updateS85Panorama();
      };

      const render = () => {
        const selected = String(selector.value || '').toUpperCase();
        box.innerHTML = '';
        const rowsVisible = rows.filter(r => String(r.codigo_factor_padre || '').toUpperCase() === selected);
        if (!rowsVisible.length) {
          const em = document.createElement('div');
          em.className = 'avp-note';
          em.textContent = 'No hay subfactores para el factor seleccionado. Usa "Agregar subfactor".';
          box.appendChild(em);
        }
        rowsVisible.forEach((r) => {
          const idx = rows.indexOf(r);
          const wrap = document.createElement('div');
          wrap.className = 'avp-card';
          wrap.style.padding = '12px';
          wrap.innerHTML = `
          <h5 style="margin:0 0 8px">Subfactor ${r.codigo_subfactor || ('#'+(idx+1))}</h5>
          <div class="avp-grid" style="grid-template-columns:160px 1fr 200px 160px">
            <div class="avp-field"><label>codigo_subfactor</label>${field('codigo_subfactor',r.codigo_subfactor,idx)}</div>
            <div class="avp-field"><label>nombre_subfactor</label>${field('nombre_subfactor',r.nombre_subfactor,idx)}</div>
            <div class="avp-field"><label>naturaleza_subfactor</label>${field('naturaleza_subfactor',r.naturaleza_subfactor,idx,'select')}</div>
            <div class="avp-field"><label>prioridad</label>${field('prioridad',r.prioridad||'Medio',idx,'prio')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:220px 1fr 140px">
            <div class="avp-field"><label>codigo_factor_padre</label>${field('codigo_factor_padre',r.codigo_factor_padre,idx,'factor')}</div>
            <div class="avp-field"><label>nombre_factor_padre</label><input data-k="nombre_factor_padre" data-idx="${idx}" value="${String(r.nombre_factor_padre||'').replace(/"/g,'&quot;')}" readonly class="ahp-readonly"></div>
            <div class="avp-field"><label>orden_subfactor</label>${field('orden_subfactor',r.orden_subfactor,idx,'num')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 160px">
            <div class="avp-field"><label>factor padre</label>${field('codigo_factor_padre',r.codigo_factor_padre,idx,'factor')}</div>
            <div class="avp-field"><label>subfactor_activo</label>${field('subfactor_activo',r.subfactor_activo,idx,'yn')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>definicion_subfactor</label>${field('definicion_subfactor',r.definicion_subfactor,idx,'ta')}</div>
            <div class="avp-field"><label>lectura_tecnica</label>${field('lectura_tecnica',r.lectura_tecnica,idx,'ta')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>alcance_incluye</label>${field('alcance_incluye',r.alcance_incluye,idx,'ta')}</div>
            <div class="avp-field"><label>alcance_no_incluye</label>${field('alcance_no_incluye',r.alcance_no_incluye,idx,'ta')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>evidencia_requerida</label>${field('evidencia_requerida',r.evidencia_requerida,idx,'ta')}</div>
            <div class="avp-field"><label>metodo_observacion</label>${field('metodo_observacion',r.metodo_observacion,idx,'ta')}</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 220px">
            <div class="avp-field"><label>limitaciones_subfactor</label>${field('limitaciones_subfactor',r.limitaciones_subfactor,idx,'ta')}</div>
            <div class="avp-field"><label>naturaleza_subfactor</label>${field('naturaleza_subfactor',r.naturaleza_subfactor,idx,'select')}</div>
          </div>
        `;
          box.appendChild(wrap);
        });
        box.querySelectorAll('[data-k]').forEach(el => {
          el.addEventListener('input', onEdit);
          el.addEventListener('change', onEdit);
          if (el.tagName === 'TEXTAREA') {
            autoResizeTextarea(el);
            el.addEventListener('input', () => autoResizeTextarea(el));
          }
        });
        sync();
      };

      const onEdit = (e) => {
        const k = e.target.dataset.k,
          idx = Number(e.target.dataset.idx || 0);
        if (!rows[idx]) return;
        rows[idx][k] = e.target.value;
        if (k === 'codigo_factor_padre') {
          rows[idx].nombre_factor_padre = getFactorName(rows[idx].codigo_factor_padre);
        }
        sync();
        if (k === 'codigo_factor_padre') render();
      };

      const validate = () => {
        const errs = [];
        rows.forEach((r, i) => {
          const tag = `Subfactor ${i+1}`;
          if (!String(r.codigo_factor_padre || '').trim()) errs.push(`${tag}: factor padre obligatorio.`);
          if (!String(r.codigo_subfactor || '').trim()) errs.push(`${tag}: codigo obligatorio.`);
          if (!String(r.nombre_subfactor || '').trim()) errs.push(`${tag}: nombre obligatorio.`);
          if (!String(r.definicion_subfactor || '').trim()) errs.push(`${tag}: definicion obligatoria.`);
          if (!['Directa', 'Inversa', 'Mixta'].includes(String(r.naturaleza_subfactor || ''))) errs.push(`${tag}: naturaleza obligatoria.`);
        });

        const activeByFactor = {};
        rows.forEach(r => {
          const fc = String(r.codigo_factor_padre || '').toUpperCase();
          if (!fc) return;
          if (String(r.subfactor_activo || '').toUpperCase() !== 'SI') return;
          activeByFactor[fc] = (activeByFactor[fc] || 0) + 1;
        });
        Object.keys(factorMap).forEach(fc => {
          if ((activeByFactor[fc] || 0) > 0 && activeByFactor[fc] < 2) {
            errs.push(`Factor ${fc}: minimo 2 subfactores activos.`);
          }
        });

        if (msg) {
          msg.textContent = errs.length ? `Validacion: ${errs.join(' | ')}` : 'Validacion correcta. Ya puedes enviar subfactores al AHP.';
          msg.className = 'avp-schema-status ' + (errs.length ? 'avp-bad' : 'avp-ok');
        }
        if (msg2) {
          msg2.textContent = errs.length ? 'Pendiente: revisar campos obligatorios.' : `OK: ${rows.filter(r=>String(r.subfactor_activo||'').toUpperCase()==='SI').length} subfactores activos listos para AHP.`;
          msg2.className = 'avp-schema-status ' + (errs.length ? 'avp-warn' : 'avp-ok');
        }
        return !errs.length;
      };
      const paintSubfBaseSelectors = () => {
        document.querySelectorAll('.subf-include-select').forEach(sel => {
          const code = String(sel.dataset.subfCode || '').trim().toUpperCase();
          const row = rows.find(r => String(r.codigo_subfactor || '').trim().toUpperCase() === code);
          if (row) sel.value = (String(row.subfactor_activo || '').toUpperCase() === 'NO' ? 'NO' : 'SI');
          const chip = document.querySelector(`.subf-estado-chip[data-subf-estado="${code}"]`);
          const isOn = sel.value === 'SI';
          if (chip) {
            chip.textContent = isOn ? 'Activo' : 'Excluido';
            chip.className = 'subf-estado-chip avp-chip ' + (isOn ? 'avp-chip-c' : 'avp-chip-a');
          }
        });
      };
      document.querySelectorAll('.subf-include-select').forEach(sel => {
        sel.addEventListener('change', () => {
          const code = String(sel.dataset.subfCode || '').trim().toUpperCase();
          const row = rows.find(r => String(r.codigo_subfactor || '').trim().toUpperCase() === code);
          if (row) {
            row.subfactor_activo = sel.value === 'NO' ? 'NO' : 'SI';
            sync();
            paintSubfBaseSelectors();
            validate();
            if (window.updateS85Panorama) window.updateS85Panorama();
            avpPersistVariablesYSubfactores();
          }
        });
      });

      const selectedFactor = () => String(selector.value || '').toUpperCase();
      if (selector) {
        selector.addEventListener('change', render);
      }

      if (btnAdd) {
        btnAdd.addEventListener('click', () => {
          const fc = selectedFactor();
          const n = rows.filter(r => String(r.codigo_factor_padre || '').toUpperCase() === fc).length + 1;
          const fd = getFactorDefs(fc);
          rows.push({
            codigo_factor_padre: fc,
            nombre_factor_padre: getFactorName(fc),
            codigo_subfactor: `${fc}.${n}`,
            nombre_subfactor: '',
            definicion_subfactor: fd.definicion || '',
            alcance_incluye: fd.alcance_incluye || '',
            alcance_no_incluye: fd.alcance_no_incluye || '',
            naturaleza_subfactor: fd.naturaleza || 'Directa',
            evidencia_requerida: fd.evidencia_requerida || '',
            metodo_observacion: fd.metodo_observacion || '',
            lectura_tecnica: fd.lectura_tecnica || '',
            limitaciones_subfactor: fd.limitaciones || '',
            prioridad: fd.prioridad || 'Medio',
            subfactor_activo: 'SI',
            orden_subfactor: n
          });
          render();
        });
      }
      if (btnDup) {
        btnDup.addEventListener('click', () => {
          const code = (prompt('Codigo de subfactor a duplicar (ej: F1_S1):', '') || '').trim().toUpperCase();
          const f = rows.find(r => String(r.codigo_subfactor || '').trim().toUpperCase() === code);
          if (!f) {
            alert('No existe ese codigo de subfactor.');
            return;
          }
          const fc = String(f.codigo_factor_padre || '').toUpperCase();
          const n = rows.filter(r => String(r.codigo_factor_padre || '').toUpperCase() === fc).length + 1;
          rows.push({
            ...f,
            codigo_subfactor: '',
            nombre_subfactor: `${f.nombre_subfactor} (copia)`,
            orden_subfactor: n,
            subfactor_activo: 'SI'
          });
          render();
        });
      }
      if (btnOff) {
        btnOff.addEventListener('click', () => {
          const code = (prompt('Codigo de subfactor a desactivar (ej: F1_S1):', '') || '').trim().toUpperCase();
          const f = rows.find(r => String(r.codigo_subfactor || '').trim().toUpperCase() === code);
          if (!f) {
            alert('No existe ese codigo de subfactor.');
            return;
          }
          f.subfactor_activo = 'NO';
          render();
          sync();
          avpPersistVariablesYSubfactores();
        });
      }
      if (btnRestore) {
        btnRestore.addEventListener('click', () => {
          rows = baseSubf.map((s, i) => ({
            ...s,
            orden_subfactor: (s.orden_subfactor || i + 1)
          }));
          render();
          if (msg) {
            msg.textContent = 'Subfactores base restaurados.';
            msg.className = 'avp-schema-status avp-ok';
          }
        });
      }

      if (btnVal) {
        btnVal.addEventListener('click', () => {
          validate();
          sync();
          avpPersistVariablesYSubfactores();
        });
      }
      if (btnVal2) {
        btnVal2.addEventListener('click', () => {
          validate();
          sync();
          avpPersistVariablesYSubfactores();
        });
      }
      const sendAHP = () => {
        if (!validate()) return;
        const active = rows.filter(r => String(r.subfactor_activo || '').toUpperCase() === 'SI');
        if (outJson) outJson.value = JSON.stringify(active.map(r => ({
          codigo_factor_padre: r.codigo_factor_padre,
          codigo_subfactor: r.codigo_subfactor,
          nombre_subfactor: r.nombre_subfactor,
          naturaleza_subfactor: r.naturaleza_subfactor,
          subfactor_activo: true,
          orden_subfactor: Number(r.orden_subfactor || 0)
        })), null, 2);
        sync();
        avpPersistVariablesYSubfactores();
        alert(`Se enviaran ${active.length} subfactores activos al AHP.`);
        document.querySelector('.avp-tab[data-sheet="s8"][data-subsheet="s8_6"]')?.click();
      };
      if (btnSend) {
        btnSend.addEventListener('click', sendAHP);
      }
      if (btnSend2) {
        btnSend2.addEventListener('click', sendAHP);
      }

      render();
      paintSubfBaseSelectors();
      if (window.updateS85Panorama) window.updateS85Panorama();
    }

    function wireEvaluadoresModule() {
      const box = document.getElementById('evaluadores_container');
      const jsonHidden = document.getElementById('evaluadores_json');
      const msg = document.getElementById('evaluadores_msg');
      const btnAdd = document.getElementById('btn_eval_add');
      const btnDup = document.getElementById('btn_eval_dup');
      const btnOff = document.getElementById('btn_eval_off');
      const btnVal = document.getElementById('btn_eval_validate');
      if (!box || !jsonHidden) return;

      const tipos = ['Perito valuador', 'Profesional tecnico', 'Profesional juridico', 'Analista inmobiliario', 'Propietario', 'Poseedor', 'Revisor tecnico'];
      const factorCodes = Object.keys(factorNamesByCode || {});
      let rows = [];
      try {
        const cur = (jsonHidden.value || '').trim();
        if (cur) {
          const p = JSON.parse(cur);
          if (Array.isArray(p) && p.length) rows = p;
        }
      } catch (e) {}

      const hydrateRowsFromHidden = () => {
        try {
          const cur = (jsonHidden.value || '').trim();
          if (!cur) {
            rows = [];
            return;
          }
          const p = JSON.parse(cur);
          rows = (Array.isArray(p) ? p : []);
        } catch (e) {
          rows = [];
        }
      };
      const render = () => {
        box.innerHTML = '';
        const yn = (v) => String(v || '').toUpperCase() === 'SI' ? 'SI' : 'NO';
        rows.forEach((r, idx) => {
          r.califica_propietario = yn(r.califica_propietario ?? ((String(r.perspectiva_analisis || '').toLowerCase() === 'propietario') ? 'SI' : 'NO'));
          r.califica_poseedor = yn(r.califica_poseedor ?? ((String(r.perspectiva_analisis || '').toLowerCase() === 'poseedor') ? 'SI' : 'NO'));
          r.califica_directo = (r.califica_propietario === 'SI' || r.califica_poseedor === 'SI' || r.califica_directo === 'SI') ? 'SI' : 'NO';
          const wrap = document.createElement('div');
          wrap.className = 'avp-card';
          wrap.style.padding = '12px';
          wrap.innerHTML = `
          <h5 style="margin:0 0 8px">Evaluador ${idx+1}</h5>
          <div class="avp-grid" style="grid-template-columns:1fr 220px 220px 220px">
            <div class="avp-field"><label>nombre_evaluador</label><input data-k="nombre_evaluador" data-idx="${idx}" value="${(r.nombre_evaluador||'').replace(/"/g,'&quot;')}"></div>
            <div class="avp-field"><label>tipo_evaluador</label><select data-k="tipo_evaluador" data-idx="${idx}">${tipos.map(t=>`<option ${t===r.tipo_evaluador?'selected':''}>${t}</option>`).join('')}</select></div>
            <div class="avp-field"><label>califica_propietario</label><select data-k="califica_propietario" data-idx="${idx}"><option value="SI" ${yn(r.califica_propietario)==='SI'?'selected':''}>SI</option><option value="NO" ${yn(r.califica_propietario)==='NO'?'selected':''}>NO</option></select></div>
            <div class="avp-field"><label>califica_poseedor</label><select data-k="califica_poseedor" data-idx="${idx}"><option value="SI" ${yn(r.califica_poseedor)==='SI'?'selected':''}>SI</option><option value="NO" ${yn(r.califica_poseedor)==='NO'?'selected':''}>NO</option></select></div>
          </div>
          <div class="avp-grid" style="grid-template-columns:220px 220px 1fr">
            <div class="avp-field"><label>califica_neutral</label><input value="${yn(r.califica_neutral)}" readonly class="ahp-readonly"></div>
            <div class="avp-field"><label>evaluador_activo</label><select data-k="evaluador_activo" data-idx="${idx}"><option value="SI" ${String(r.evaluador_activo).toUpperCase()==='SI'?'selected':''}>SI</option><option value="NO" ${String(r.evaluador_activo).toUpperCase()==='NO'?'selected':''}>NO</option></select></div>
            <div class="avp-help">Cobertura del evaluador: marca SI en Propietario y/o Poseedor. Neutral se calcula automatico cuando ambos estan en SI.</div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr 1fr 1fr">
            <div class="avp-field"><label>profesion_evaluador</label><input data-k="profesion_evaluador" data-idx="${idx}" value="${(r.profesion_evaluador||'').replace(/"/g,'&quot;')}"></div>
            <div class="avp-field"><label>registro_acreditacion</label><input data-k="registro_acreditacion" data-idx="${idx}" value="${(r.registro_acreditacion||'').replace(/"/g,'&quot;')}"></div>
            <div class="avp-field"><label>entidad_evaluador</label><input data-k="entidad_evaluador" data-idx="${idx}" value="${(r.entidad_evaluador||'').replace(/"/g,'&quot;')}"></div>
            <div class="avp-field"><label>peso_evaluador_consenso</label><input type="number" step="0.0001" data-k="peso_evaluador" data-idx="${idx}" value="${(r.peso_evaluador||'1')}"></div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>rol_evaluador</label><input data-k="rol_evaluador" data-idx="${idx}" value="${(r.rol_evaluador||'').replace(/"/g,'&quot;')}"></div>
            <div class="avp-field"><label>factores_asignados</label><input data-k="factores_asignados" data-idx="${idx}" value="${(r.factores_asignados||'').replace(/"/g,'&quot;')}"></div>
          </div>
          <div class="avp-grid" style="grid-template-columns:1fr 1fr">
            <div class="avp-field"><label>subfactores_asignados</label><input data-k="subfactores_asignados" data-idx="${idx}" value="${(r.subfactores_asignados||'').replace(/"/g,'&quot;')}"></div>
            <div class="avp-field"><label>observaciones_evaluador</label><textarea data-k="observaciones_evaluador" data-idx="${idx}">${r.observaciones_evaluador||''}</textarea></div>
          </div>
        `;
          box.appendChild(wrap);
        });
        box.querySelectorAll('[data-k]').forEach(el => {
          el.addEventListener('input', onEdit);
          el.addEventListener('change', onEdit);
        });
        sync();
        validate();
      };
      const onEdit = (e) => {
        const k = e.target.dataset.k,
          idx = Number(e.target.dataset.idx || 0);
        if (!rows[idx]) return;
        rows[idx][k] = e.target.value;
        sync();
        validate();
      };
      const sync = () => {
        jsonHidden.value = JSON.stringify(rows);
        if (window.updateS85Panorama) window.updateS85Panorama();
      };
      const validate = () => {
        const active = rows.filter(r => String(r.evaluador_activo || '').toUpperCase() === 'SI');
        const errs = [];
        if (active.length < 3) errs.push('Minimo 3 evaluadores activos.');
        if (active.length > 6) errs.push('Maximo 6 evaluadores activos.');
        const activosVars = (() => {
            try {
              return JSON.parse(document.getElementById('variables_modelo_json')?.value || '[]');
            } catch (e) {
              return [];
            }
          })()
          .filter(v => String(v.variable_activa || '').toUpperCase() === 'SI')
          .map(v => String(v.codigo_variable || '').trim().toUpperCase())
          .filter(Boolean)
          .sort();
        const parseFactores = (txt) => String(txt || '').split(',').map(x => x.trim().toUpperCase()).filter(Boolean).sort();
        const sameList = (arr) => arr.length === activosVars.length && arr.every((v, i) => v === activosVars[i]);
        let nProp = 0,
          nPos = 0,
          nNeu = 0;
        active.forEach((r, i) => {
          if (!String(r.nombre_evaluador || '').trim()) errs.push(`Evaluador activo ${i+1}: nombre obligatorio.`);
          const c1 = String(r.califica_propietario || '').toUpperCase() === 'SI';
          const c2 = String(r.califica_poseedor || '').toUpperCase() === 'SI';
          const c3 = (c1 && c2);
          if (!(c1 || c2)) errs.push(`Evaluador activo ${i+1}: debe cubrir al menos 1 escenario (P/Po).`);
          if (c1) nProp++;
          if (c2) nPos++;
          if (c3) nNeu++;
          if (activosVars.length) {
            const asign = parseFactores(r.factores_asignados);
            if (!sameList(asign)) errs.push(`Evaluador activo ${i+1}: factores_asignados debe coincidir con activos (${activosVars.join(', ')}).`);
          }
        });
        if (nProp < 1) errs.push(`Escenario Propietario: ${nProp} peritos activos.`);
        if (nPos < 1) errs.push(`Escenario Poseedor: ${nPos} peritos activos.`);
        if (msg) {
          msg.textContent = errs.length ? ('Validacion: ' + errs.join(' | ')) : `OK: ${active.length} evaluadores activos validos.`;
          msg.className = 'avp-schema-status ' + (errs.length ? 'avp-bad' : 'avp-ok');
        }
        if (window.updateS85Panorama) window.updateS85Panorama();
        return !errs.length;
      };
      if (btnAdd) {
        btnAdd.addEventListener('click', () => {
          rows.push({
            nombre_evaluador: '',
            tipo_evaluador: 'Perito valuador',
            profesion_evaluador: '',
            registro_acreditacion: '',
            entidad_evaluador: '',
            rol_evaluador: '',
            califica_propietario: 'SI',
            califica_poseedor: 'SI',
            califica_neutral: 'SI',
            califica_directo: 'SI',
            factores_asignados: factorCodes.join(','),
            subfactores_asignados: 'Todos los activos',
            peso_evaluador: '1',
            observaciones_evaluador: '',
            evaluador_activo: 'NO'
          });
          render();
        });
      }
      if (btnDup) {
        btnDup.addEventListener('click', () => {
          const i = Math.max(0, rows.length - 1);
          rows.push({
            ...rows[i],
            nombre_evaluador: (rows[i].nombre_evaluador || '') + ' (copia)'
          });
          render();
        });
      }
      if (btnOff) {
        btnOff.addEventListener('click', () => {
          const nom = (prompt('Nombre del evaluador a desactivar:', '') || '').trim().toLowerCase();
          const r = rows.find(x => String(x.nombre_evaluador || '').trim().toLowerCase() === nom);
          if (!r) {
            alert('No encontrado.');
            return;
          }
          r.evaluador_activo = 'NO';
          render();
        });
      }
      if (btnVal) {
        btnVal.addEventListener('click', validate);
      }
      document.getElementById('btn_reset_eval')?.addEventListener('click', () => {
        rows = [];
        jsonHidden.value = '[]';
        document.getElementById('ev_nombre') && (document.getElementById('ev_nombre').value = '');
        document.getElementById('ev_tipo') && (document.getElementById('ev_tipo').value = 'Perito valuador');
        document.getElementById('ev_profesion') && (document.getElementById('ev_profesion').value = '');
        document.getElementById('ev_doc_tipo') && (document.getElementById('ev_doc_tipo').value = '');
        document.getElementById('ev_doc_numero') && (document.getElementById('ev_doc_numero').value = '');
        document.getElementById('ev_email') && (document.getElementById('ev_email').value = '');
        document.getElementById('ev_celular') && (document.getElementById('ev_celular').value = '');
        document.getElementById('ev_ciudad') && (document.getElementById('ev_ciudad').value = '');
        document.getElementById('ev_experiencia') && (document.getElementById('ev_experiencia').value = '');
        document.getElementById('ev_especialidad') && (document.getElementById('ev_especialidad').value = '');
        document.getElementById('ev_rol') && (document.getElementById('ev_rol').value = 'Consultado');
        document.getElementById('ev_registro') && (document.getElementById('ev_registro').value = '');
        document.getElementById('ev_entidad') && (document.getElementById('ev_entidad').value = '');
        document.getElementById('ev_peso') && (document.getElementById('ev_peso').value = '1');
        document.getElementById('ev_activo') && (document.getElementById('ev_activo').value = 'SI');
        document.getElementById('ev_obs') && (document.getElementById('ev_obs').value = '');
        document.getElementById('ev_p') && (document.getElementById('ev_p').checked = true);
        document.getElementById('ev_po') && (document.getElementById('ev_po').checked = true);
        render();
      });

      function saveEntrevistadorFromForm(opts) {
        const goNext = !!(opts && opts.goNext);
        const forceNew = !!(opts && opts.forceNew);
        const row = getCurrentEntrevistadorPayload();
        const nombre = String(row.nombre || '').trim();
        if (!nombre) {
          uiAlert('Falta informacion', 'Ingresa nombre del entrevistador.', 'warning');
          return;
        }
        const arr = getEntrevistadores();
        const key = normalizeKey(nombre);
        const idx = arr.findIndex(x => normalizeKey(x?.nombre || '') === key);
        if (idx >= 0 && !forceNew) arr[idx] = row;
        else arr.push(row);
        setEntrevistadores(arr);
        saveEntrevistadorDraft(row);
        fillEntrevistadorSelectors();
        const sel101 = document.getElementById('h9_int_sel_101');
        const sel102 = document.getElementById('h9_entrevistador_sel');
        const savedIdx = arr.findIndex(x => normalizeKey(x?.nombre || '') === key);
        if (savedIdx >= 0) {
          if (sel101) sel101.value = String(savedIdx);
          if (sel102) sel102.value = String(savedIdx);
        }
        hydrateEntrevistadorEn102();
        uiLoading('Guardando entrevistador...', 'Persistiendo informacion.');
        setEvalButtonsBusy(true);
        autosaveNow().finally(() => {
          setEvalButtonsBusy(false);
          uiCloseLoading();
          uiAlert('Entrevistador guardado', 'Se guardo correctamente.', 'success');
          if (goNext) goToStep102();
        });
      }
      document.getElementById('h9_btn_add_int')?.addEventListener('click', () => saveEntrevistadorFromForm({
        goNext: false
      }));
      document.getElementById('h9_btn_add_int_next')?.addEventListener('click', () => saveEntrevistadorFromForm({
        goNext: true
      }));
      document.getElementById('h9_btn_last_int')?.addEventListener('click', () => {
        const d = loadEntrevistadorDraft();
        if (d && String(d.nombre || '').trim()) {
          setEntrevistadorFormFromPayload(d);
          fillEntrevistadorSelectors();
          uiAlert('Ultimo entrevistador', `Cargado: ${String(d.nombre||'')}`, 'success');
          return;
        }
        const arr = getEntrevistadores();
        if (!arr.length) {
          uiAlert('Sin datos', 'No hay entrevistador guardado aun.', 'info');
          return;
        }
        const last = arr.slice().sort((a, b) => (Number(b?._ts || 0) - Number(a?._ts || 0)))[0] || arr[arr.length - 1];
        setEntrevistadorFormFromPayload(last || {});
        saveEntrevistadorDraft(last || {});
        fillEntrevistadorSelectors();
        uiAlert('Ultimo entrevistador', `Cargado: ${String(last?.nombre||'')}`, 'success');
      });
      document.getElementById('h9_btn_reset_int')?.addEventListener('click', () => {
        const set = (id, v) => {
          const el = document.getElementById(id);
          if (el) el.value = v;
        };
        set('h9_int_nombre', '');
        set('h9_int_cc', '');
        set('h9_int_cel', '');
        set('h9_int_email', '');
      });
      document.getElementById('h9_btn_update_int')?.addEventListener('click', () => {
        const sel = document.getElementById('h9_int_sel_101');
        const idx = Number(sel?.value || -1);
        const arr = getEntrevistadores();
        if (idx < 0 || !arr[idx]) {
          uiAlert('Sin seleccion', 'Selecciona un entrevistador para modificar.', 'warning');
          return;
        }
        const row = getCurrentEntrevistadorPayload();
        const nombre = String(row.nombre || '').trim();
        if (!nombre) {
          uiAlert('Falta informacion', 'Ingresa nombre del entrevistador.', 'warning');
          return;
        }
        arr[idx] = row;
        setEntrevistadores(arr);
        saveEntrevistadorDraft(row);
        fillEntrevistadorSelectors();
        if (sel) sel.value = String(idx);
        const sel102 = document.getElementById('h9_entrevistador_sel');
        if (sel102) sel102.value = String(idx);
        hydrateEntrevistadorEn102();
        uiLoading('Modificando entrevistador...', 'Aplicando cambios.');
        setEvalButtonsBusy(true);
        autosaveNow().finally(() => {
          setEvalButtonsBusy(false);
          uiCloseLoading();
          uiAlert('Entrevistador modificado', 'Se actualizo correctamente.', 'success');
        });
      });
      document.getElementById('h9_btn_del_int')?.addEventListener('click', () => {
        const sel = document.getElementById('h9_int_sel_101');
        const idx = Number(sel?.value || -1);
        const arr = getEntrevistadores();
        if (idx < 0 || !arr[idx]) {
          uiAlert('Sin seleccion', 'Selecciona un entrevistador para eliminar.', 'warning');
          return;
        }
        arr.splice(idx, 1);
        setEntrevistadores(arr);
        fillEntrevistadorSelectors();
        const set = (id, v) => {
          const el = document.getElementById(id);
          if (el) el.value = v;
        };
        set('h9_int_nombre', '');
        set('h9_int_cc', '');
        set('h9_int_cel', '');
        set('h9_int_email', '');
        const sel102 = document.getElementById('h9_entrevistador_sel');
        if (sel102) sel102.value = '';
        hydrateEntrevistadorEn102();
        uiLoading('Eliminando entrevistador...', 'Actualizando el avaluo.');
        setEvalButtonsBusy(true);
        autosaveNow().finally(() => {
          setEvalButtonsBusy(false);
          uiCloseLoading();
          uiAlert('Entrevistador eliminado', 'Se elimino correctamente.', 'success');
        });
      });
      document.getElementById('h9_int_sel_101')?.addEventListener('change', () => {
        const arr = getEntrevistadores();
        const sel = document.getElementById('h9_int_sel_101');
        const r = arr[Number(sel?.value || -1)] || {};
        const set = (id, v) => {
          const el = document.getElementById(id);
          if (el) el.value = String(v || '');
        };
        set('h9_int_nombre', r.nombre || '');
        set('h9_int_cc', r.cc || '');
        set('h9_int_cel', r.celular || '');
        set('h9_int_email', r.email || '');
      });
      document.getElementById('h9_entrevistador_sel')?.addEventListener('change', hydrateEntrevistadorEn102);
      document.addEventListener('evaluadores:updated', () => {
        hydrateRowsFromHidden();
        render();
      });
      render();
      if (window.updateS85Panorama) window.updateS85Panorama();
    }

    document.querySelectorAll('.js-next-subsheet').forEach(btn => {
      btn.addEventListener('click', (ev) => {
        const next = String(btn.dataset.next || '');
        if (next === 's8_6') {
          const valBox = document.getElementById('s8_matriz_validacion');
          const bad = valBox && valBox.className.includes('avp-bad');
          if (bad) {
            ev.preventDefault();
            alert('No puedes continuar: la corrida matricial aun no es valida (semaforo rojo). Completa evaluadores activos y sus juicios directos.');
            return;
          }
        }
      }, true);
    });

    document.querySelectorAll('input,select,textarea').forEach(el => {
      el.addEventListener('input', calc);
      el.addEventListener('change', calc);
    });
    document.getElementById('ev_n') && (document.getElementById('ev_n').checked = true);
    document.querySelectorAll('.factor-row').forEach((r, i) => {
      if (i > 0) r.classList.add('avp-locked');
    });
    buildFactorMatrixUi();
    buildSubfactorMatricesUi();
    makeAcademiaEditable();
    wireSchemaEditor();
    wireVariablesModule();
    wireSubfactoresModule();
    wireEvaluadoresModule();
    wireS2Wizard();
    syncNeutralAutoFactorCalifs();
    document.querySelectorAll('#s2 .factor-calif[data-escenario="propietario"], #s2 .factor-calif[data-escenario="poseedor"]').forEach(el => {
      el.addEventListener('change', () => {
        syncNeutralAutoFactorCalifs();
        calc();
      });
    });
    document.getElementById('btn_cargar_origen_urbano')?.addEventListener('click', window.recargarDesdeAvaluoUrbano);
    document.getElementById('origen_urbano_clave_select')?.addEventListener('change', () => {
      const row = urbanoOrigenMap[String(document.getElementById('origen_urbano_clave_select')?.value || '')];
      const box = document.getElementById('s9_origen_preview');
      if (box) {
        if (!row) {
          box.textContent = '';
          return;
        }
        box.textContent = `Origen: ${row.clave||''} | ${row.codigo||''} | ${row.solicitante||''}`;
      }
    });
    for (let i = 1; i <= 13; i++) {
      const el = document.getElementById(`preg_${i}`);
      el?.addEventListener('input', () => {
        syncPreguntasTextoPlano();
        autosaveDebounced();
      });
    }
    document.getElementById('btn_resumen_preguntas')?.addEventListener('click', () => {
      generarResumenPreguntas();
      syncPreguntasTextoPlano();
      autosaveDebounced();
    });
    document.querySelectorAll('.doc-estado').forEach(el => {
      el.addEventListener('change', () => {
        syncDocumentosTextoPlano();
        autosaveDebounced();
      });
    });
    document.querySelectorAll('[id^=\"doc_obs_\"]').forEach(el => {
      el.addEventListener('input', () => {
        syncDocumentosTextoPlano();
        autosaveDebounced();
      });
    });
    syncS9BaseFromUrbano();
    document.getElementById('origen_urbano_clave_select')?.dispatchEvent(new Event('change'));
    syncPreguntasTextoPlano();
    syncDocumentosTextoPlano();

    function savePeritoFromForm(opts) {
      const goNext = !!(opts && opts.goNext);
      const nombre = (document.getElementById('ev_nombre')?.value || '').trim();
      const tipo = (document.getElementById('ev_tipo')?.value || 'Perito valuador').trim();
      const profesion = (document.getElementById('ev_profesion')?.value || '').trim();
      const rol = (document.getElementById('ev_rol')?.value || 'Consultado').trim();
      const registro = (document.getElementById('ev_registro')?.value || '').trim();
      const entidad = (document.getElementById('ev_entidad')?.value || '').trim();
      const docTipo = (document.getElementById('ev_doc_tipo')?.value || '').trim();
      const docNumero = (document.getElementById('ev_doc_numero')?.value || '').trim();
      const email = (document.getElementById('ev_email')?.value || '').trim();
      const celular = normalizeCelular((document.getElementById('ev_celular')?.value || '').trim());
      const ciudad = normalizeCiudad((document.getElementById('ev_ciudad')?.value || '').trim());
      const exp = (document.getElementById('ev_experiencia')?.value || '').trim();
      const especialidad = (document.getElementById('ev_especialidad')?.value || '').trim();
      const peso = (document.getElementById('ev_peso')?.value || '1').trim();
      const activo = (document.getElementById('ev_activo')?.value || 'SI').trim().toUpperCase() === 'NO' ? 'NO' : 'SI';
      const obs = (document.getElementById('ev_obs')?.value || '').trim();
      const p = !!document.getElementById('ev_p')?.checked;
      const po = !!document.getElementById('ev_po')?.checked;
      const nn = (p && po);
      if (!nombre) {
        uiAlert('Falta informacion', 'Ingresa el nombre del perito.', 'warning');
        return;
      }
      if (!(p || po)) {
        uiAlert('Falta informacion', 'Marca al menos un escenario (P/Po).', 'warning');
        return;
      }
      const rows = getEvaluadoresFromHidden();
      const idx = findEvalIndexByName(rows, nombre);
      const newEv = {
        nombre_evaluador: nombre,
        tipo_evaluador: tipo,
        profesion_evaluador: profesion,
        tipo_documento: docTipo,
        numero_documento: docNumero,
        correo_electronico: email,
        celular_evaluador: celular,
        ciudad_residencia: ciudad,
        anios_experiencia: exp,
        especialidad_principal: especialidad,
        registro_acreditacion: registro,
        entidad_evaluador: entidad,
        rol_evaluador: rol,
        califica_propietario: p ? 'SI' : 'NO',
        califica_poseedor: po ? 'SI' : 'NO',
        califica_neutral: nn ? 'SI' : 'NO',
        factores_asignados: Object.keys(factorNamesByCode || {}).join(','),
        subfactores_asignados: 'Todos los activos',
        peso_evaluador: peso || '1',
        observaciones_evaluador: obs,
        evaluador_activo: activo
      };
      if (idx >= 0) rows[idx] = newEv;
      else rows.push(newEv);
      addEvaluadorToCatalog(newEv);
      saveEvaluadorDraft(newEv);
      setEvaluadoresToHidden(rows);
      selectLookupByName(newEv.nombre_evaluador);
      uiLoading('Guardando perito...', 'Persistiendo cambios del evaluador.');
      setEvalButtonsBusy(true);
      autosaveNow().finally(() => {
        setEvalButtonsBusy(false);
        uiCloseLoading();
        uiAlert(
          idx >= 0 ? 'Perito actualizado' : 'Perito guardado',
          newEv.nombre_evaluador + ' se guardo correctamente en el avaluo.',
          'success'
        );
        if (goNext) goToStep102();
      });
    }
    document.getElementById('btn_add_eval')?.addEventListener('click', () => savePeritoFromForm({
      goNext: false
    }));
    document.getElementById('btn_add_eval_next')?.addEventListener('click', () => savePeritoFromForm({
      goNext: true
    }));
    document.getElementById('btn_cargar_eval')?.addEventListener('click', () => {
      if (!(document.getElementById('ev_buscar')?.value || '')) {
        uiAlert('Sin seleccion', 'Selecciona un perito guardado.', 'warning');
        return;
      }
      loadEvaluadorFromCatalog();
      const payload = getCurrentEvalPayload();
      if (payload.nombre_evaluador) {
        const rows = getEvaluadoresFromHidden();
        const idx = findEvalIndexByName(rows, payload.nombre_evaluador);
        if (idx < 0) {
          rows.push(payload);
          setEvaluadoresToHidden(rows);
          renderEvaluadoresH9();
        }
      }
    });
    document.getElementById('ev_celular')?.addEventListener('blur', () => {
      const el = document.getElementById('ev_celular');
      if (el) el.value = normalizeCelular(el.value || '');
    });
    document.getElementById('ev_ciudad')?.addEventListener('blur', () => {
      const el = document.getElementById('ev_ciudad');
      if (el) el.value = normalizeCiudad(el.value || '');
    });

    function getEvalNameFromLookup() {
      const sel = document.getElementById('ev_buscar');
      if (!sel) return '';
      const key = String(sel.value || '').trim();
      const ev = getEvaluadoresLookupList().find(x => normalizeKey(x?.nombre_evaluador || '') === key);
      if (ev && String(ev.nombre_evaluador || '').trim()) return String(ev.nombre_evaluador || '').trim();
      return ((sel?.selectedOptions?.[0]?.textContent || '').split(' - ')[0] || '').trim();
    }

    function normalizeKey(v) {
      return String(v || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
    }

    function findEvalIndexByName(rows, nombre) {
      const key = normalizeKey(nombre);
      if (!key) return -1;
      let idx = rows.findIndex(r => normalizeKey(r.nombre_evaluador || '') === key);
      if (idx >= 0) return idx;
      idx = rows.findIndex(r => {
        const n = normalizeKey(r.nombre_evaluador || '');
        return n.includes(key) || key.includes(n);
      });
      return idx;
    }

    function clearEvaluadorForm() {
      const set = (id, v) => {
        const el = document.getElementById(id);
        if (el) el.value = v;
      };
      set('ev_nombre', '');
      set('ev_tipo', 'Perito valuador');
      set('ev_profesion', '');
      set('ev_doc_tipo', '');
      set('ev_doc_numero', '');
      set('ev_email', '');
      set('ev_celular', '');
      set('ev_ciudad', '');
      set('ev_experiencia', '');
      set('ev_especialidad', '');
      set('ev_rol', 'Consultado');
      set('ev_registro', '');
      set('ev_entidad', '');
      set('ev_peso', '1');
      set('ev_activo', 'SI');
      set('ev_obs', '');
      const ep = document.getElementById('ev_p');
      if (ep) ep.checked = true;
      const epo = document.getElementById('ev_po');
      if (epo) epo.checked = true;
      const en = document.getElementById('ev_n');
      if (en) en.checked = true;
      const sb = document.getElementById('ev_buscar');
      if (sb) sb.value = '';
    }

    function getCurrentEvalPayload() {
      const nombre = (document.getElementById('ev_nombre')?.value || '').trim();
      const tipo = (document.getElementById('ev_tipo')?.value || 'Perito valuador').trim();
      const profesion = (document.getElementById('ev_profesion')?.value || '').trim();
      const rol = (document.getElementById('ev_rol')?.value || 'Consultado').trim();
      const registro = (document.getElementById('ev_registro')?.value || '').trim();
      const entidad = (document.getElementById('ev_entidad')?.value || '').trim();
      const docTipo = (document.getElementById('ev_doc_tipo')?.value || '').trim();
      const docNumero = (document.getElementById('ev_doc_numero')?.value || '').trim();
      const email = (document.getElementById('ev_email')?.value || '').trim();
      const celular = normalizeCelular((document.getElementById('ev_celular')?.value || '').trim());
      const ciudad = normalizeCiudad((document.getElementById('ev_ciudad')?.value || '').trim());
      const exp = (document.getElementById('ev_experiencia')?.value || '').trim();
      const especialidad = (document.getElementById('ev_especialidad')?.value || '').trim();
      const peso = (document.getElementById('ev_peso')?.value || '1').trim();
      const activo = (document.getElementById('ev_activo')?.value || 'SI').trim().toUpperCase() === 'NO' ? 'NO' : 'SI';
      const obs = (document.getElementById('ev_obs')?.value || '').trim();
      const p = !!document.getElementById('ev_p')?.checked;
      const po = !!document.getElementById('ev_po')?.checked;
      const nn = (p && po);
      return {
        nombre_evaluador: nombre,
        tipo_evaluador: tipo,
        profesion_evaluador: profesion,
        tipo_documento: docTipo,
        numero_documento: docNumero,
        correo_electronico: email,
        celular_evaluador: celular,
        ciudad_residencia: ciudad,
        anios_experiencia: exp,
        especialidad_principal: especialidad,
        registro_acreditacion: registro,
        entidad_evaluador: entidad,
        rol_evaluador: rol,
        califica_propietario: p ? 'SI' : 'NO',
        califica_poseedor: po ? 'SI' : 'NO',
        califica_neutral: nn ? 'SI' : 'NO',
        factores_asignados: Object.keys(factorNamesByCode || {}).join(','),
        subfactores_asignados: 'Todos los activos',
        peso_evaluador: peso || '1',
        observaciones_evaluador: obs,
        evaluador_activo: activo
      };
    }
    document.getElementById('btn_update_eval')?.addEventListener('click', () => {
      const nombreLookup = getEvalNameFromLookup();
      if (!nombreLookup) {
        uiAlert('Sin seleccion', 'Selecciona un perito guardado y cargalo primero.', 'warning');
        return;
      }
      const payload = getCurrentEvalPayload();
      if (!payload.nombre_evaluador) {
        uiAlert('Falta informacion', 'Ingresa el nombre del perito.', 'warning');
        return;
      }
      if (!(payload.califica_propietario === 'SI' || payload.califica_poseedor === 'SI')) {
        uiAlert('Falta informacion', 'Marca al menos un escenario (P/Po).', 'warning');
        return;
      }
      const rows = getEvaluadoresFromHidden();
      const idx = findEvalIndexByName(rows, nombreLookup);
      if (idx < 0) {
        uiAlert('No encontrado', 'Ese perito no esta agregado en este avaluo.', 'warning');
        return;
      }
      rows[idx] = payload;
      addEvaluadorToCatalog(payload);
      saveEvaluadorDraft(payload);
      setEvaluadoresToHidden(rows);
      renderEvaluadoresH9();
      fillEvaluadoresLookup();
      selectLookupByName(payload.nombre_evaluador);
      uiLoading('Actualizando perito...', 'Aplicando cambios.');
      setEvalButtonsBusy(true);
      autosaveNow().finally(() => {
        setEvalButtonsBusy(false);
        uiCloseLoading();
        uiAlert('Perito modificado', 'Se actualizo correctamente.', 'success');
      });
    });
    document.getElementById('btn_last_eval')?.addEventListener('click', () => {
      const draft = loadEvaluadorDraft();
      if (draft && String(draft.nombre_evaluador || '').trim()) {
        setEvaluadorFormFromPayload(draft);
        fillEvaluadoresLookup();
        selectLookupByName(draft.nombre_evaluador);
        uiAlert('Ultimo diligenciado', `Cargado: ${draft.nombre_evaluador}`, 'success');
        return;
      }
      const cat = getEvaluadoresCatalog();
      if (!Array.isArray(cat) || !cat.length) {
        uiAlert('Sin datos', 'No hay ultimo diligenciado guardado aun.', 'info');
        return;
      }
      const last = cat.slice().sort((a, b) => (Number(b?._ts || 0) - Number(a?._ts || 0)))[0] || cat[cat.length - 1];
      setEvaluadorFormFromPayload(last || {});
      saveEvaluadorDraft(last || {});
      fillEvaluadoresLookup();
      selectLookupByName(last?.nombre_evaluador || '');
      uiAlert('Ultimo diligenciado', `Cargado: ${String(last?.nombre_evaluador||'')}`, 'success');
    });
    document.getElementById('btn_del_eval_sel')?.addEventListener('click', () => {
      const nombre = getEvalNameFromLookup();
      if (!nombre) {
        uiAlert('Sin seleccion', 'Selecciona un perito guardado para eliminar del avaluo actual.', 'warning');
        return;
      }
      const rows = getEvaluadoresFromHidden();
      const idx = findEvalIndexByName(rows, nombre);
      if (idx < 0) {
        uiAlert('No encontrado', 'Ese perito no esta agregado en este avaluo.', 'warning');
        return;
      }
      rows.splice(idx, 1);
      removeEvaluadorFromCatalogByName(nombre);
      setEvaluadoresToHidden(rows);
      clearEvaluadorForm();
      renderEvaluadoresH9();
      fillEvaluadoresLookup();
      uiLoading('Eliminando perito...', 'Actualizando el avaluo.');
      setEvalButtonsBusy(true);
      autosaveNow().finally(() => {
        setEvalButtonsBusy(false);
        uiCloseLoading();
        uiAlert('Perito eliminado', 'Se elimino del avaluo actual.', 'success');
      });
    });
    document.getElementById('btn_del_eval')?.addEventListener('click', () => {
      const nombre = getEvalNameFromLookup() || (document.getElementById('ev_nombre')?.value || '').trim();
      if (!nombre) {
        uiAlert('Sin seleccion', 'Selecciona o carga un perito para eliminar.', 'warning');
        return;
      }
      const rows = getEvaluadoresFromHidden();
      const idx = findEvalIndexByName(rows, nombre);
      if (idx < 0) {
        uiAlert('No encontrado', 'No se encontro ese perito en este avaluo.', 'warning');
        return;
      }
      rows.splice(idx, 1);
      removeEvaluadorFromCatalogByName(nombre);
      setEvaluadoresToHidden(rows);
      clearEvaluadorForm();
      renderEvaluadoresH9();
      fillEvaluadoresLookup();
      uiLoading('Eliminando perito...', 'Actualizando el avaluo.');
      setEvalButtonsBusy(true);
      autosaveNow().finally(() => {
        setEvalButtonsBusy(false);
        uiCloseLoading();
        uiAlert('Perito eliminado', 'Se elimino correctamente.', 'success');
      });
    });
    const evalDraftFields = ['ev_nombre', 'ev_tipo', 'ev_profesion', 'ev_rol', 'ev_registro', 'ev_entidad', 'ev_doc_tipo', 'ev_doc_numero', 'ev_email', 'ev_celular', 'ev_ciudad', 'ev_experiencia', 'ev_especialidad', 'ev_peso', 'ev_activo', 'ev_obs', 'ev_p', 'ev_po'];
    evalDraftFields.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      const evName = (el.tagName === 'SELECT' || el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') ? 'change' : 'input';
      el.addEventListener(evName, () => {
        saveEvaluadorDraft(getCurrentEvalPayload());
      });
      if (evName !== 'input') {
        el.addEventListener('input', () => {
          saveEvaluadorDraft(getCurrentEvalPayload());
        });
      }
    });
    const bootDraft = loadEvaluadorDraft();
    if (bootDraft && String(bootDraft.nombre_evaluador || '').trim()) {
      setEvaluadorFormFromPayload(bootDraft);
    }
    const intDraftFields = ['h9_int_nombre', 'h9_int_cc', 'h9_int_cel', 'h9_int_email'];
    intDraftFields.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      el.addEventListener('input', () => {
        saveEntrevistadorDraft(getCurrentEntrevistadorPayload());
      });
      el.addEventListener('change', () => {
        saveEntrevistadorDraft(getCurrentEntrevistadorPayload());
      });
    });
    const intBoot = loadEntrevistadorDraft();
    if (intBoot && String(intBoot.nombre || '').trim()) {
      setEntrevistadorFormFromPayload(intBoot);
    }
    refreshH9ActivosPanorama();
    fillEntrevistadorSelectors();
    hydrateEntrevistadorEn102();
    h9BindHistorialActions();
    h9RenderHistorial();
    fillEvaluadoresLookup();
    renderEvaluadoresH9();
    buildH9CalifTable();
    hydrateH9CalifForCurrent();
    h9RenderSubfactorPeritoTabs();
    wireH9Lock();
    wireH9GuidedAHP();
    initPeritosResponsables();
    document.getElementById('evaluadores_json')?.addEventListener('change', renderEvaluadoresH9);
    document.getElementById('h9_perito_sel')?.addEventListener('change', () => {
      hydrateH9CalifForCurrent();
      h9RenderSubfactorPeritoTabs();
    });
    document.getElementById('h9_esc_sel')?.addEventListener('change', hydrateH9CalifForCurrent);
    document.querySelectorAll('#s7 textarea').forEach(t => {
      autoResizeTextarea(t);
      t.addEventListener('input', () => autoResizeTextarea(t));
    });
    const restoreTopUi = () => {
      const fromInputSheet = String(document.getElementById('ui_sheet')?.value || '').trim();
      const fromInputSub = String(document.getElementById('ui_subsheet')?.value || '').trim();
      let lsSheet = '';
      let lsSub = '';
      try {
        lsSheet = String(localStorage.getItem('avp_ui_sheet') || '').trim();
      } catch (e) {}
      try {
        lsSub = String(localStorage.getItem('avp_ui_subsheet') || '').trim();
      } catch (e) {}
      const targetSheet = fromInputSheet || lsSheet;
      const targetSub = fromInputSub || lsSub;
      let restored = false;
      if (targetSheet) {
        const tabEl = document.querySelector(`.avp-tab[data-sheet="${targetSheet}"]`);
        if (tabEl) {
          tabEl.click();
          restored = true;
        }
      }
      if (targetSub) {
        const subEl = document.querySelector(`.avp-subtab[data-subsheet="${targetSub}"]`);
        if (subEl) {
          subEl.click();
          restored = true;
        }
      }
      if (restored && window.Swal) {
        setTimeout(() => {
          const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 1600,
            timerProgressBar: true
          });
          Toast.fire({
            icon: 'info',
            title: 'Sesion restaurada en la ultima pestaña'
          });
        }, 250);
      }
    };
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', restoreTopUi);
    } else {
      restoreTopUi();
    }
    calc();
  </script>

  <script>
    // Rescate especifico para tabs internas del modulo 10 (10.1..10.5)
    (function() {
      function openS2(step) {
        if (!step) return;
        document.querySelectorAll('#s2_steps [data-s2-step]').forEach(b => {
          b.classList.toggle('active', String(b.getAttribute('data-s2-step') || '') === step);
        });
        const blocks = [
          ...document.querySelectorAll('#s2 details[data-s2-step]'),
          ...document.querySelectorAll('#s2 [data-s2-step-block]')
        ];
        blocks.forEach(el => {
          const on = String(el.getAttribute('data-s2-step') || '') === step;
          if (el.tagName === 'DETAILS') {
            el.open = on;
            el.style.display = on ? 'block' : 'none';
          } else {
            el.style.display = on ? '' : 'none';
          }
        });
        const b103 = document.getElementById('s2_step_10_3');
        const b105 = document.getElementById('s2_step_10_5');
        if (b103) b103.style.display = step === '10_3' ? '' : 'none';
        if (b105) b105.style.display = step === '10_5' ? '' : 'none';
        if (step === '10_2') {
          if (typeof window.forceHydratePeritosH9 === 'function') window.forceHydratePeritosH9();
          if (typeof window.forceHydrateEntrevistadorH9 === 'function') window.forceHydrateEntrevistadorH9();
          try {
            if (typeof window.renderEvaluadoresH9 === 'function') window.renderEvaluadoresH9();
          } catch (e) {}
        } else if (step === '10_3') {
          h9RenderMatrizDefinitiva103();
        } else if (step === '10_4') {
          renderH9MatricesResumen();
        } else if (step === '10_5') {
          h9RenderResultadoFinal105();
        }
      }

      function wire() {
        const host = document.getElementById('s2_steps');
        if (!host) return;
        host.querySelectorAll('[data-s2-step]').forEach(btn => {
          btn.addEventListener('click', function(ev) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
            openS2(String(this.getAttribute('data-s2-step') || '10_1'));
          }, true);
        });
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', wire);
      } else {
        wire();
      }
    })();
  </script>

  <script>
    // Fallback de navegacion: asegura que los modulos 1..10 siempre abran.
    (function() {
      function bindTabs() {
        const tabs = [...document.querySelectorAll('.avp-tab')];
        const sheets = [...document.querySelectorAll('.avp-sheet')];
        const subtabs = [...document.querySelectorAll('.avp-subtab[data-subsheet]')];
        const goSheetBtns = [...document.querySelectorAll('[data-go-sheet]')];
        const subsheets = [...document.querySelectorAll('.avp-subsheet')];
        if (!tabs.length || !sheets.length) return;
        const activateSubsheetInSheet = (sheetId, targetSub) => {
          const sheetEl = document.getElementById(String(sheetId || ''));
          if (!sheetEl) return '';
          const localSubtabs = [...sheetEl.querySelectorAll('.avp-subtab[data-subsheet]')];
          const localSubs = [...sheetEl.querySelectorAll('.avp-subsheet')];
          if (!localSubtabs.length || !localSubs.length) return '';
          let chosen = String(targetSub || '').trim();
          if (chosen) {
            const sub = document.getElementById(chosen);
            if (!sub || !sheetEl.contains(sub)) chosen = '';
          }
          if (!chosen) {
            const cur = localSubtabs.find(x => x.classList.contains('active'));
            const curId = String(cur?.getAttribute('data-subsheet') || '').trim();
            const sub = document.getElementById(curId);
            if (curId && sub && sheetEl.contains(sub)) chosen = curId;
          }
          if (!chosen) {
            chosen = String(localSubtabs[0]?.getAttribute('data-subsheet') || '').trim();
          }
          localSubtabs.forEach(x => x.classList.remove('active'));
          localSubs.forEach(x => x.classList.remove('active'));
          if (!chosen) return '';
          const sb = localSubtabs.find(x => String(x.getAttribute('data-subsheet') || '').trim() === chosen);
          const ss = document.getElementById(chosen);
          if (sb) sb.classList.add('active');
          if (ss && sheetEl.contains(ss)) ss.classList.add('active');
          return chosen;
        };
        tabs.forEach(btn => {
          btn.addEventListener('click', function(ev) {
            ev.preventDefault();
            const target = this.getAttribute('data-sheet') || '';
            const targetSub = this.getAttribute('data-subsheet') || '';
            const targetS2Step = this.getAttribute('data-s2-step') || '';
            const targetVcTab = this.getAttribute('data-vc-tab') || '';
            tabs.forEach(x => x.classList.remove('active'));
            sheets.forEach(x => x.classList.remove('active'));
            this.classList.add('active');
            const sh = document.getElementById(target);
            if (sh) sh.classList.add('active');
            activateSubsheetInSheet(target, targetSub);
            if (targetVcTab && typeof window.vcOpenMain === 'function') {
              window.vcOpenMain(String(targetVcTab));
              if (typeof window.vcSyncEmbedGroups === 'function') {
                window.vcSyncEmbedGroups(String(targetVcTab));
              }
            }
            if (target === 's2') {
              const stepBtn = document.querySelector(`#s2_steps [data-s2-step="${targetS2Step||'10_1'}"]`);
              if (stepBtn) stepBtn.click();
            }
            if (target === 's10' && typeof avpRenderInformeFinal === 'function') avpRenderInformeFinal();
          });
        });
        subtabs.forEach(btn => {
          btn.addEventListener('click', function(ev) {
            ev.preventDefault();
            const target = this.getAttribute('data-subsheet') || '';
            const sheetEl = this.closest('.avp-sheet');
            if (sheetEl) {
              const localSubtabs = [...sheetEl.querySelectorAll('.avp-subtab[data-subsheet]')];
              const localSubs = [...sheetEl.querySelectorAll('.avp-subsheet')];
              localSubtabs.forEach(x => x.classList.remove('active'));
              localSubs.forEach(x => x.classList.remove('active'));
              this.classList.add('active');
              const sh = document.getElementById(target);
              if (sh && sheetEl.contains(sh)) sh.classList.add('active');
            } else {
              subtabs.forEach(x => x.classList.remove('active'));
              subsheets.forEach(x => x.classList.remove('active'));
              this.classList.add('active');
              const sh = document.getElementById(target);
              if (sh) sh.classList.add('active');
            }
          });
        });
        goSheetBtns.forEach(btn => {
          btn.addEventListener('click', function(ev) {
            ev.preventDefault();
            const target = this.getAttribute('data-go-sheet') || '';
            const targetVcTab = this.getAttribute('data-vc-tab') || '';
            if (!target) return;
            tabs.forEach(x => x.classList.remove('active'));
            sheets.forEach(x => x.classList.remove('active'));
            const tab = document.querySelector(`.avp-tab[data-sheet="${target}"]`);
            const sh = document.getElementById(target);
            if (tab) tab.classList.add('active');
            if (sh) sh.classList.add('active');
            activateSubsheetInSheet(target, '');
            if (targetVcTab && typeof window.vcOpenMain === 'function') {
              window.vcOpenMain(String(targetVcTab));
              if (typeof window.vcSyncEmbedGroups === 'function') {
                window.vcSyncEmbedGroups(String(targetVcTab));
              }
            }
          });
        });
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindTabs);
      } else {
        bindTabs();
      }
    })();
  </script>

  <script>
    // Fallback puntual para 6.4: si el editor principal no cargó, activa botones y edición mínima.
    (function() {
      const box = document.getElementById('variables_ficha_container');
      const hidden = document.getElementById('variables_modelo_json');
      const btnAdd = document.getElementById('btn_var_agregar');
      const btnDup = document.getElementById('btn_var_duplicar');
      const btnOff = document.getElementById('btn_var_desactivar');
      const btnRestore = document.getElementById('btn_var_restaurar_base');
      if (!box || !hidden || !btnAdd || box.querySelector('[data-k]')) return;

      const seedRaw = String(hidden.value || '').trim();
      let rows = [];
      try {
        const p = JSON.parse(seedRaw || '[]');
        rows = Array.isArray(p) ? p : (p && typeof p === 'object' ? Object.values(p) : []);
      } catch (e) {
        rows = [];
      }

      const sync = () => {
        hidden.value = JSON.stringify(rows);
      };
      const render = () => {
        const tr = rows.map((r, ix) => `<tr>
      <td><input data-i="${ix}" data-k="codigo_variable" value="${String(r.codigo_variable||'').replace(/"/g,'&quot;')}"></td>
      <td><input data-i="${ix}" data-k="nombre_variable" value="${String(r.nombre_variable||'').replace(/"/g,'&quot;')}"></td>
      <td><select data-i="${ix}" data-k="naturaleza_variable"><option ${String(r.naturaleza_variable||'Directa')==='Directa'?'selected':''}>Directa</option><option ${String(r.naturaleza_variable||'')==='Inversa'?'selected':''}>Inversa</option><option ${String(r.naturaleza_variable||'')==='Mixta'?'selected':''}>Mixta</option></select></td>
      <td><select data-i="${ix}" data-k="variable_activa"><option ${String(r.variable_activa||'SI').toUpperCase()==='SI'?'selected':''}>SI</option><option ${String(r.variable_activa||'SI').toUpperCase()==='NO'?'selected':''}>NO</option></select></td>
      <td><input data-i="${ix}" data-k="definicion_variable" value="${String(r.definicion_variable||'').replace(/"/g,'&quot;')}"></td>
    </tr>`).join('');
        box.innerHTML = `<div class="avp-table-wrap"><table class="avp-table" style="min-width:1200px"><thead><tr><th>Codigo</th><th>Nombre</th><th>Naturaleza</th><th>Activa</th><th>Definicion</th></tr></thead><tbody>${tr}</tbody></table></div>`;
        box.querySelectorAll('[data-k]').forEach(el => {
          el.addEventListener('input', () => {
            const i = Number(el.getAttribute('data-i') || 0);
            const k = String(el.getAttribute('data-k') || '');
            if (!rows[i] || !k) return;
            rows[i][k] = el.value;
            sync();
          });
          el.addEventListener('change', () => {
            const i = Number(el.getAttribute('data-i') || 0);
            const k = String(el.getAttribute('data-k') || '');
            if (!rows[i] || !k) return;
            rows[i][k] = el.value;
            sync();
          });
        });
        sync();
      };

      btnAdd.addEventListener('click', () => {
        rows.push({
          codigo_variable: '',
          nombre_variable: '',
          naturaleza_variable: 'Directa',
          variable_activa: 'SI',
          definicion_variable: '',
          orden_variable: rows.length + 1
        });
        render();
      });
      btnDup.addEventListener('click', () => {
        const src = rows.length ? rows[rows.length - 1] : null;
        if (!src) {
          alert('No hay variable para duplicar.');
          return;
        }
        rows.push({
          ...src,
          codigo_variable: '',
          nombre_variable: `${src.nombre_variable||'Variable'} (copia)`,
          orden_variable: rows.length + 1
        });
        render();
      });
      btnOff.addEventListener('click', () => {
        const src = [...rows].reverse().find(r => String(r.variable_activa || 'SI').toUpperCase() === 'SI');
        if (!src) {
          alert('No hay variable activa para desactivar.');
          return;
        }
        src.variable_activa = 'NO';
        render();
      });
      btnRestore.addEventListener('click', () => {
        try {
          const p = JSON.parse(seedRaw || '[]');
          rows = Array.isArray(p) ? p : (p && typeof p === 'object' ? Object.values(p) : []);
        } catch (e) {
          rows = [];
        }
        render();
      });

      render();
    })();
  </script>

  <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.5/tinymce.min.js" referrerpolicy="origin"></script>
  <script>
    (function() {
      const avpContextoEstado = document.getElementById('avp_contexto_estado');
      const avpContextoGuardar = document.getElementById('avp_contexto_guardar');
      const avpContextoCargar = document.getElementById('avp_contexto_cargar');
      const avpContextoInsertarGuia = document.getElementById('avp_contexto_insertar_guia');
      if (!avpContextoEstado || !avpContextoGuardar) return;

      const getCsrf = () => String(document.querySelector('input[name="csrf_token"]')?.value || '').trim();
      const getAvaluoClave = () => {
        const inp = document.getElementById('vc7_avaluo_referencia');
        if (inp && inp.value) return String(inp.value).trim();
        const hidden = document.getElementById('vc_avaluo_referencia_actual');
        if (hidden && hidden.value) return String(hidden.value).trim();
        const sel = document.querySelector('select[name="avaluo_clave"], select[id*="avaluo"]');
        if (sel && sel.value) return String(sel.value).trim();
        return '';
      };

      const initTiny = () => {
        if (typeof tinymce === 'undefined') {
          avpContextoEstado.textContent = 'TinyMCE no se cargo. Usando textarea simple.';
          avpContextoEstado.className = 'small text-warning ms-2';
          return;
        }
        try {
          tinymce.init({
            selector: '#avp_contexto_editor',
            height: 480,
            menubar: 'file edit view insert format tools table',
            plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime table help wordcount',
            toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright | bullist numlist outdent indent | table | link image | code | fullscreen | help',
            branding: false,
            promotion: false,
            paste_as_text: true,
            content_style: 'body{font-family:"Segoe UI",Tahoma,Arial,sans-serif;font-size:14px;line-height:1.5;color:#1f2937} h1,h2,h3{color:#0b1220} table{border-collapse:collapse} table td,table th{border:1px solid #cbd5e1;padding:6px 10px}',
            setup: function(editor) {
              editor.on('change', function() {
                editor.save();
              });
            },
            init_instance_callback: function() {
              cargarContexto();
            },
            error_callback: function(err) {
              console.warn('TinyMCE warning (continua con textarea):', err);
            }
          });
        } catch (err) {
          console.warn('TinyMCE init fallo:', err);
          avpContextoEstado.textContent = 'Editor enriquecido no disponible. Use el textarea simple.';
          avpContextoEstado.className = 'small text-warning ms-2';
        }
      };

      const cargarContexto = async () => {
        const clave = getAvaluoClave();
        if (!clave) {
          avpContextoEstado.textContent = 'Selecciona primero un avaluo activo.';
          avpContextoEstado.className = 'small text-warning ms-2';
          return;
        }
        avpContextoEstado.textContent = 'Cargando contexto...';
        avpContextoEstado.className = 'small text-secondary ms-2';
        try {
          const resp = await fetch('index.php?ruta=valuatoria-avaluo-posesion-cargar-contexto&avaluo_clave=' + encodeURIComponent(clave), {
            credentials: 'same-origin'
          });
          const txt = await resp.text();
          let data;
          try {
            data = JSON.parse(txt);
          } catch (e) {
            throw new Error('Respuesta no JSON: ' + txt.slice(0, 200));
          }
          if (!data.ok) throw new Error(data.mensaje || 'Error desconocido');
          if (typeof tinymce !== 'undefined' && tinymce.get('avp_contexto_editor')) {
            tinymce.get('avp_contexto_editor').setContent(data.contenido_html || '');
          } else {
            const ta = document.getElementById('avp_contexto_editor');
            if (ta) ta.value = data.contenido_html || '';
          }
          avpContextoEstado.textContent = data.actualizado_at ? ('Contexto cargado. Ultima actualizacion: ' + data.actualizado_at) : 'Contexto vacio (sin contenido previo).';
          avpContextoEstado.className = 'small text-success ms-2';
        } catch (err) {
          avpContextoEstado.textContent = 'Error: ' + err.message;
          avpContextoEstado.className = 'small text-danger ms-2';
        }
      };

      const guardarContexto = async () => {
        const clave = getAvaluoClave();
        if (!clave) {
          avpContextoEstado.textContent = 'Selecciona primero un avaluo activo.';
          avpContextoEstado.className = 'small text-warning ms-2';
          return;
        }
        const csrf = getCsrf();
        if (!csrf) {
          avpContextoEstado.textContent = 'Token CSRF no encontrado.';
          avpContextoEstado.className = 'small text-danger ms-2';
          return;
        }
        let html = '';
        if (typeof tinymce !== 'undefined' && tinymce.get('avp_contexto_editor')) {
          html = tinymce.get('avp_contexto_editor').getContent();
        } else {
          const ta = document.getElementById('avp_contexto_editor');
          if (ta) html = ta.value;
        }
        avpContextoEstado.textContent = 'Guardando contexto...';
        avpContextoEstado.className = 'small text-secondary ms-2';
        try {
          const fd = new FormData();
          fd.append('csrf_token', csrf);
          fd.append('avaluo_clave', clave);
          fd.append('contenido_html', html);
          const resp = await fetch('index.php?ruta=valuatoria-avaluo-posesion-guardar-contexto', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: {
              'Accept': 'application/json'
            }
          });
          const txt = await resp.text();
          let data;
          try {
            data = JSON.parse(txt);
          } catch (e) {
            throw new Error('Respuesta no JSON: ' + txt.slice(0, 200));
          }
          if (!data.ok) throw new Error(data.mensaje || 'Error al guardar');
          avpContextoEstado.textContent = 'Contexto guardado. Tamano: ' + (data.tamano || 0) + ' caracteres.';
          avpContextoEstado.className = 'small text-success ms-2';
        } catch (err) {
          avpContextoEstado.textContent = 'Error: ' + err.message;
          avpContextoEstado.className = 'small text-danger ms-2';
        }
      };

      const insertarGuiaAntecedentes = () => {
        const guia = `
          <h2>Antecedentes y origen de la solicitud</h2>
          <p><strong>Quien solicita el avaluo y por que:</strong> </p>
          <p><strong>Acto, providencia, contrato o circunstancia que origina la solicitud:</strong> </p>
          <h2>Problema que debe resolver el avaluo de posesion</h2>
          <p><strong>Situacion posesoria objeto de estudio:</strong> </p>
          <p><strong>Razon por la cual el avaluo urbano o del dominio no es suficiente:</strong> </p>
          <h2>Partes, inmueble y proceso</h2>
          <p><strong>Solicitante, contraparte y calidad en que intervienen:</strong> </p>
          <p><strong>Juzgado o autoridad, tipo de proceso y radicado:</strong> </p>
          <p><strong>Identificacion del inmueble:</strong> direccion, matricula inmobiliaria y referencia catastral.</p>
          <h2>Cronologia de hechos relevantes</h2>
          <ol><li></li><li></li><li></li></ol>
          <h2>Documentos y evidencias que soportan los antecedentes</h2>
          <ul><li></li><li></li><li></li></ul>
          <h2>Alcance solicitado</h2>
          <p><strong>Derecho o situacion que debe valorarse y finalidad del dictamen:</strong> </p>`;
        const editor = typeof tinymce !== 'undefined' ? tinymce.get('avp_contexto_editor') : null;
        const textarea = document.getElementById('avp_contexto_editor');
        const actual = editor ? editor.getContent().trim() : String(textarea?.value || '').trim();
        const nuevo = actual ? `${actual}<hr>${guia}` : guia;
        if (editor) {
          editor.setContent(nuevo);
          editor.save();
        } else if (textarea) {
          textarea.value = nuevo;
        }
        avpContextoEstado.textContent = 'Estructura insertada. Complete cada apartado y pulse Guardar contexto.';
        avpContextoEstado.className = 'small text-warning ms-2';
      };

      if (typeof tinymce !== 'undefined') {
        initTiny();
        setTimeout(cargarContexto, 800);
      } else {
        window.addEventListener('load', initTiny);
        setTimeout(cargarContexto, 800);
      }

      avpContextoGuardar.addEventListener('click', guardarContexto);
      if (avpContextoCargar) avpContextoCargar.addEventListener('click', cargarContexto);
      if (avpContextoInsertarGuia) avpContextoInsertarGuia.addEventListener('click', insertarGuiaAntecedentes);

      const avpAvaluoRef = document.getElementById('vc7_avaluo_referencia');
      if (avpAvaluoRef) {
        avpAvaluoRef.addEventListener('change', () => setTimeout(cargarContexto, 200));
      }
    })();
  </script>

  <script>
    (function() {
      const avpConsEstado = document.getElementById('avp_cons_estado');
      const avpConsTablaBody = document.getElementById('avp_cons_tabla_body');
      const avpConsAgregar = document.getElementById('avp_cons_agregar');
      const avpConsRefrescar = document.getElementById('avp_cons_refrescar');
      if (!avpConsEstado || !avpConsTablaBody) return;

      const getCsrf = () => String(document.querySelector('input[name="csrf_token"]')?.value || '').trim();
      const getAvaluoClave = () => {
        const inp = document.getElementById('vc7_avaluo_referencia');
        if (inp && inp.value) return String(inp.value).trim();
        const hidden = document.getElementById('vc_avaluo_referencia_actual');
        if (hidden && hidden.value) return String(hidden.value).trim();
        return '';
      };
      const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      } [c] || c));

      const renderConsultores = (rows) => {
        if (!Array.isArray(rows) || rows.length === 0) {
          avpConsTablaBody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary">No hay consultores registrados para este avaluo. Use el formulario para agregar.</td></tr>';
          return;
        }
        avpConsTablaBody.innerHTML = rows.map((r, idx) => {
          const id = r.id || '';
          const nombre = esc(r.nombre || '');
          const profesion = esc(r.profesion || '');
          const doc = esc(((r.tipo_documento || '') + ' ' + (r.numero_documento || '')).trim());
          const perfil = esc(r.perfil || '');
          return `<tr data-cons-id="${esc(id)}">
        <td>${idx + 1}</td>
        <td><strong>${nombre}</strong></td>
        <td>${profesion}</td>
        <td>${doc}</td>
        <td>${perfil}</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" data-cons-eliminar="${esc(id)}">Eliminar</button></td>
      </tr>`;
        }).join('');
        avpConsTablaBody.querySelectorAll('[data-cons-eliminar]').forEach(btn => {
          btn.addEventListener('click', () => eliminarConsultor(btn.getAttribute('data-cons-eliminar')));
        });
      };

      const listarConsultores = async () => {
        const clave = getAvaluoClave();
        if (!clave) {
          avpConsTablaBody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary">Selecciona primero un avaluo activo para ver consultores.</td></tr>';
          return;
        }
        try {
          const resp = await fetch('index.php?ruta=valuatoria-avaluo-posesion-listar-consultores&avaluo_clave=' + encodeURIComponent(clave), {
            credentials: 'same-origin'
          });
          const txt = await resp.text();
          let data;
          try {
            data = JSON.parse(txt);
          } catch (e) {
            throw new Error('Respuesta no JSON: ' + txt.slice(0, 200));
          }
          if (!data.ok) throw new Error(data.mensaje || 'Error al listar');
          renderConsultores(data.consultores || []);
          avpConsEstado.textContent = (data.consultores || []).length + ' consultor(es) registrado(s). Limite: ' + (data.limite || 5) + '.';
          avpConsEstado.className = 'small text-secondary mb-2';
        } catch (err) {
          avpConsEstado.textContent = 'Error al listar: ' + err.message;
          avpConsEstado.className = 'small text-danger mb-2';
        }
      };

      const agregarConsultor = async () => {
        const clave = getAvaluoClave();
        if (!clave) {
          avpConsEstado.textContent = 'Selecciona primero un avaluo activo.';
          avpConsEstado.className = 'small text-warning mb-2';
          return;
        }
        const csrf = getCsrf();
        if (!csrf) {
          avpConsEstado.textContent = 'Token CSRF no encontrado.';
          avpConsEstado.className = 'small text-danger mb-2';
          return;
        }
        const nombre = String(document.getElementById('avp_cons_nombre')?.value || '').trim();
        if (!nombre) {
          avpConsEstado.textContent = 'El nombre es obligatorio.';
          avpConsEstado.className = 'small text-warning mb-2';
          return;
        }
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('avaluo_clave', clave);
        fd.append('nombre', nombre);
        fd.append('profesion', String(document.getElementById('avp_cons_profesion')?.value || '').trim());
        fd.append('tipo_documento', String(document.getElementById('avp_cons_tipo_doc')?.value || '').trim());
        fd.append('numero_documento', String(document.getElementById('avp_cons_num_doc')?.value || '').trim());
        fd.append('registro', String(document.getElementById('avp_cons_registro')?.value || '').trim());
        fd.append('email', String(document.getElementById('avp_cons_email')?.value || '').trim());
        fd.append('celular', String(document.getElementById('avp_cons_celular')?.value || '').trim());
        fd.append('perfil', String(document.getElementById('avp_cons_perfil')?.value || 'Consultado').trim());
        avpConsEstado.textContent = 'Guardando consultor...';
        avpConsEstado.className = 'small text-secondary mb-2';
        try {
          const resp = await fetch('index.php?ruta=valuatoria-avaluo-posesion-guardar-consultor', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: {
              'Accept': 'application/json'
            }
          });
          const txt = await resp.text();
          let data;
          try {
            data = JSON.parse(txt);
          } catch (e) {
            throw new Error('Respuesta no JSON: ' + txt.slice(0, 200));
          }
          if (!data.ok) throw new Error(data.mensaje || 'Error al guardar');
          avpConsEstado.textContent = 'Consultor guardado correctamente (id ' + data.id + ').';
          avpConsEstado.className = 'small text-success mb-2';
          ['avp_cons_nombre', 'avp_cons_profesion', 'avp_cons_num_doc', 'avp_cons_registro', 'avp_cons_email', 'avp_cons_celular'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
          });
          listarConsultores();
        } catch (err) {
          avpConsEstado.textContent = 'Error: ' + err.message;
          avpConsEstado.className = 'small text-danger mb-2';
        }
      };

      const eliminarConsultor = async (id) => {
        const clave = getAvaluoClave();
        if (!clave || !id) return;
        if (!confirm('Esta seguro de eliminar este consultor?')) return;
        const csrf = getCsrf();
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('avaluo_clave', clave);
        fd.append('id', id);
        try {
          const resp = await fetch('index.php?ruta=valuatoria-avaluo-posesion-eliminar-consultor', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
            headers: {
              'Accept': 'application/json'
            }
          });
          const txt = await resp.text();
          let data;
          try {
            data = JSON.parse(txt);
          } catch (e) {
            throw new Error('Respuesta no JSON: ' + txt.slice(0, 200));
          }
          if (!data.ok) throw new Error(data.mensaje || 'Error al eliminar');
          avpConsEstado.textContent = 'Consultor eliminado.';
          avpConsEstado.className = 'small text-success mb-2';
          listarConsultores();
        } catch (err) {
          avpConsEstado.textContent = 'Error: ' + err.message;
          avpConsEstado.className = 'small text-danger mb-2';
        }
      };

      if (avpConsAgregar) avpConsAgregar.addEventListener('click', agregarConsultor);
      if (avpConsRefrescar) avpConsRefrescar.addEventListener('click', listarConsultores);

      const avpAvaluoRef = document.getElementById('vc7_avaluo_referencia');
      if (avpAvaluoRef) {
        avpAvaluoRef.addEventListener('change', () => setTimeout(listarConsultores, 200));
      }
      setTimeout(listarConsultores, 500);
    })();
  </script>
