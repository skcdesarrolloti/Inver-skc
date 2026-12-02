<?php
$vcAfectaciones = is_array($vcAfectaciones ?? null) ? $vcAfectaciones : [];
$vcEquivalencias = is_array($vcEquivalencias ?? null) ? $vcEquivalencias : [];
$vcVariablesPorAfectacion = is_array($vcVariablesPorAfectacion ?? null) ? $vcVariablesPorAfectacion : [];
$vcSubfactoresPorAfectacion = is_array($vcSubfactoresPorAfectacion ?? null) ? $vcSubfactoresPorAfectacion : [];
$vcPeritos = is_array($vcPeritos ?? null) ? $vcPeritos : [];
$guardarVariablesUrl = ruta_url('valuatoria-valoracion-cualitativa-guardar-variables');
$guardarSubfactoresUrl = ruta_url('valuatoria-valoracion-cualitativa-guardar-subfactores');
$guardarPeritosUrl = ruta_url('valuatoria-valoracion-cualitativa-guardar-peritos');
$guardarCalificacionUrl = ruta_url('valuatoria-valoracion-cualitativa-guardar-calificacion');
$limpiarCalificacionesUrl = ruta_url('valuatoria-valoracion-cualitativa-limpiar-calificaciones');
$guardarCalificacionSubfactoresUrl = ruta_url('valuatoria-valoracion-cualitativa-guardar-calificacion-subfactores');
$limpiarCalificacionesSubfactoresUrl = ruta_url('valuatoria-valoracion-cualitativa-limpiar-calificaciones-subfactores');
$guardarEntregableUrl = ruta_url('valuatoria-valoracion-cualitativa-guardar-entregable');
$vcAvaluosUrbanos = is_array($vcAvaluosUrbanos ?? null) ? $vcAvaluosUrbanos : [];
$vcEntregable = is_array($vcEntregable ?? null) ? $vcEntregable : [];
$vcAvaluoActivo = trim((string)($vcAvaluoActivo ?? ''));
$vcAvaluoActivoInfo = null;
foreach ($vcAvaluosUrbanos as $it) {
  if (!is_array($it)) continue;
  if (trim((string)($it['clave'] ?? '')) === $vcAvaluoActivo) {
    $vcAvaluoActivoInfo = $it;
    break;
  }
}
$vcEmbedInAvp = !empty($vcEmbedInAvp);
$vcCalifSaved = is_array($vcCalifSaved ?? null) ? $vcCalifSaved : [];
$vcSubfCalifSaved = is_array($vcSubfCalifSaved ?? null) ? $vcSubfCalifSaved : [];

$vcRenderBannerAvaluoActivo = static function (string $clave, ?array $info, string $autoState = 'saved', string $autoText = 'Auto-guardado activo') use (&$vcRenderBannerAvaluoActivo): string {
  $iconAuto = 'cloud-check';
  $clsAuto = 'text-success';
  if ($autoState === 'saving') {
    $iconAuto = 'cloud-arrow-up';
    $clsAuto = 'text-warning';
  } elseif ($autoState === 'dirty') {
    $iconAuto = 'pencil-square';
    $clsAuto = 'text-warning';
  } elseif ($autoState === 'error') {
    $iconAuto = 'cloud-slash';
    $clsAuto = 'text-danger';
  } elseif ($autoState === 'idle') {
    $iconAuto = 'cloud';
    $clsAuto = 'text-secondary';
  }
  $nom    = trim((string)($info['nombre_avaluo'] ?? ''));
  $consec = trim((string)($info['consecutivo'] ?? ''));
  $sol    = trim((string)($info['solicitante'] ?? ''));
  $dest   = trim((string)($info['destinatario'] ?? ''));
  $juz    = trim((string)($info['juzgado'] ?? ''));
  $proc   = trim((string)($info['proceso'] ?? ''));
  $rad    = trim((string)($info['radicacion'] ?? ''));
  $tipAv  = trim((string)($info['tipo_avaluo'] ?? ''));
  $tipDer = trim((string)($info['tipo_derecho'] ?? ''));
  $fin    = trim((string)($info['finalidad'] ?? ''));
  $html = '<div class="vc-avaluo-banner border rounded-3 p-2 mb-3 d-flex flex-wrap align-items-center gap-2" data-vc-avaluo-banner data-vc-clave="' . htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') . '">';
  $html .= '<span class="badge text-bg-primary"><i class="bi bi-folder2-open"></i> Avaluo activo</span>';
  $html .= '<span class="vc-avt-key" data-vc-banner-key>';
  if ($clave !== '') {
    $html .= '<code class="small">' . htmlspecialchars($clave, ENT_QUOTES, 'UTF-8') . '</code>';
  } else {
    $html .= '<span class="small text-warning"><i class="bi bi-exclamation-triangle-fill"></i> Modo prueba (sin avaluo vinculado)</span>';
  }
  $html .= '</span>';
  $html .= '<span class="vc-avt-info d-flex flex-wrap align-items-center gap-2" data-vc-banner-info>';
  if ($clave !== '' && is_array($info)) {
    if ($nom !== '')    $html .= '<span class="small"><strong>' . htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') . '</strong></span>';
    if ($consec !== '') $html .= ($nom !== '' ? '<span class="small text-secondary">|</span>' : '') . '<span class="small"><strong>' . htmlspecialchars($consec, ENT_QUOTES, 'UTF-8') . '</strong></span>';
    if ($sol !== '')    $html .= (($nom !== '' || $consec !== '') ? '<span class="small text-secondary">|</span>' : '') . '<span class="small">' . htmlspecialchars($sol, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($tipAv !== '')  $html .= '<span class="badge text-bg-light border ms-1">' . htmlspecialchars($tipAv, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($tipDer !== '' && strcasecmp($tipDer, 'Posesion') !== 0) $html .= '<span class="badge text-bg-light border">' . htmlspecialchars($tipDer, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($dest !== '')   $html .= '<span class="small text-secondary">|</span><span class="small"><i class="bi bi-person"></i> ' . htmlspecialchars($dest, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($juz !== '')    $html .= '<span class="small text-secondary">|</span><span class="small"><i class="bi bi-bank2"></i> ' . htmlspecialchars($juz, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($proc !== '')   $html .= '<span class="small text-secondary">|</span><span class="small"><i class="bi bi-folder-symlink"></i> ' . htmlspecialchars($proc, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($rad !== '')    $html .= '<span class="small text-secondary">|</span><span class="small"><i class="bi bi-hash"></i> ' . htmlspecialchars($rad, ENT_QUOTES, 'UTF-8') . '</span>';
    if ($fin !== '')    $html .= '<span class="small text-secondary">|</span><span class="small"><i class="bi bi-bullseye"></i> ' . htmlspecialchars($fin, ENT_QUOTES, 'UTF-8') . '</span>';
  }
  $html .= '</span>';
  $html .= '<span class="ms-auto small d-flex align-items-center gap-1" data-vc-banner-autosave data-vc-banner-autosave-state="' . htmlspecialchars($autoState, ENT_QUOTES, 'UTF-8') . '">';
  $html .= '<i class="bi bi-' . $iconAuto . ' ' . $clsAuto . '"></i> ' . htmlspecialchars($autoText, ENT_QUOTES, 'UTF-8');
  $html .= '</span>';
  $html .= '</div>';
  return $html;
};

$vcBannerAvaluo = $vcRenderBannerAvaluoActivo($vcAvaluoActivo, $vcAvaluoActivoInfo, 'saved', 'Auto-guardado activo');

if (!function_exists('jsonEncodeSafe')) {
  function jsonEncodeSafe($data): string
  {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (is_string($json)) {
      $json = str_replace(['</script', '<script'], ['<\/script', '<script'], $json);
    }
    return $json;
  }
}

$modulosAfectacion = [
  ['titulo' => 'Avaluo de Posesion', 'descripcion' => 'Implementacion inicial del modelo AHP para derecho de posesion, con soporte metodologico y trazabilidad.', 'href' => ruta_url('valuatoria-avaluo-posesion'), 'estado' => 'Disponible'],
  ['titulo' => 'Riesgo juridico y litigiosidad', 'descripcion' => 'Frente legal consolidado: conflictos, demandas, medidas cautelares y oposicion formal.', 'href' => '', 'estado' => 'Proximo'],
  ['titulo' => 'Limitaciones urbanisticas y normativas', 'descripcion' => 'Frente urbanistico consolidado: restricciones, cargas y compatibilidad normativa del uso.', 'href' => '', 'estado' => 'Proximo'],
];

$rutaAfectacionesAHP = [
  ['nombre' => 'Posesion', 'estado' => 'Disponible'],
  ['nombre' => 'Servidumbres', 'estado' => 'Plan'],
  ['nombre' => 'Usufructo y uso-habitacion', 'estado' => 'Plan'],
  ['nombre' => 'Arrendamientos y ocupaciones contractuales', 'estado' => 'Plan'],
  ['nombre' => 'Limitaciones urbanisticas y normativas', 'estado' => 'Plan'],
  ['nombre' => 'Afectacion ambiental', 'estado' => 'Plan'],
  ['nombre' => 'Riesgo fisico y amenaza natural', 'estado' => 'Plan'],
  ['nombre' => 'Riesgo juridico y litigiosidad', 'estado' => 'Plan'],
  ['nombre' => 'Deterioro fisico / obsolescencia', 'estado' => 'Plan'],
  ['nombre' => 'Funcionalidad y acceso', 'estado' => 'Plan'],
  ['nombre' => 'Comercializacion y liquidez', 'estado' => 'Plan'],
  ['nombre' => 'Afectacion social / convivencia', 'estado' => 'Plan'],
];
?>

<?php if (!$vcEmbedInAvp): ?>
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 p-lg-5">
      <h2 class="h3 mb-2">Modelo transversal de valoracion cualitativa (AHP)</h2>
      <p class="text-secondary mb-4">Este modulo separa la metodologia AHP del caso especifico de posesion para reutilizarla en distintas afectaciones.</p>
      <div class="row g-3">
        <div class="col-12 col-lg-4">
          <div class="border rounded-3 p-3 h-100 bg-light">
            <div class="small text-uppercase text-secondary fw-semibold mb-2">Regla 1</div>
            <div class="fw-semibold">Uso transversal</div>
            <p class="mb-0 text-secondary small">AHP aplica a posesion y a otras afectaciones con la misma base metodologica.</p>
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="border rounded-3 p-3 h-100 bg-light">
            <div class="small text-uppercase text-secondary fw-semibold mb-2">Regla 2</div>
            <div class="fw-semibold">Tamano de matrices</div>
            <p class="mb-0 text-secondary small">Cada bloque permite matrices desde 2x2 hasta 6x6 segun complejidad tecnica.</p>
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="border rounded-3 p-3 h-100 bg-light">
            <div class="small text-uppercase text-secondary fw-semibold mb-2">Regla 3</div>
            <div class="fw-semibold">Definicion por afectacion</div>
            <p class="mb-0 text-secondary small">Cada afectacion debe documentar variables, alcance, criterios y evidencia minima.</p>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php if (!$vcEmbedInAvp): ?>
  <section class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 p-lg-5">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h3 class="h5 mb-0">Bloque de trabajo futuro</h3>
        <span class="badge text-bg-primary">Implementacion + Ruta</span>
      </div>

      <div class="row g-3 mb-3">
        <?php foreach ($modulosAfectacion as $item): ?>
          <div class="col-12 col-lg-4">
            <div class="border rounded-3 p-3 h-100 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <h4 class="h6 mb-0"><?= e((string)$item['titulo']) ?></h4>
                <span class="badge <?= $item['estado'] === 'Disponible' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e((string)$item['estado']) ?></span>
              </div>
              <p class="text-secondary small flex-grow-1 mb-3"><?= e((string)$item['descripcion']) ?></p>
              <?php if ($item['href'] !== ''): ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= e((string)$item['href']) ?>">Abrir modulo</a>
              <?php else: ?>
                <button type="button" class="btn btn-outline-secondary btn-sm" disabled>En construccion</button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2 mt-4">
        <h4 class="h6 mb-0">Ruta de trabajo: afectaciones AHP</h4>
        <span class="badge text-bg-primary"><?= e((string)count($rutaAfectacionesAHP)) ?> frentes iniciales</span>
      </div>
      <p class="text-secondary small mb-3">En AHP no existe un numero maximo fijo de afectaciones; la ruta se define por el negocio.</p>
      <div class="row g-2">
        <?php foreach ($rutaAfectacionesAHP as $idx => $af): ?>
          <div class="col-12 col-lg-4">
            <div class="border rounded-3 px-3 py-2 d-flex justify-content-between align-items-center">
              <span class="small"><strong><?= e((string)($idx + 1)) ?>.</strong> <?= e((string)$af['nombre']) ?></span>
              <span class="badge <?= $af['estado'] === 'Disponible' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e((string)$af['estado']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if ($vcEquivalencias !== []): ?>
        <div class="alert alert-light border mt-3 mb-0 small">
          <strong>Equivalencias controladas (sin duplicar):</strong>
          <?php foreach ($vcEquivalencias as $alias => $canon): ?>
            <span class="badge text-bg-secondary me-1 mb-1"><?= e((string)$alias) ?> -> <?= e((string)$canon) ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<section class="card border-0 shadow-sm<?= $vcEmbedInAvp ? ' vc-embed-avp' : '' ?>">
  <div class="card-body p-4 p-lg-5">
    <?php if ($vcEmbedInAvp): ?>
      <style>
        .vc-embed-avp #vcAccordion>.accordion-item>.accordion-header {
          display: none !important
        }

        .vc-embed-avp #vcAccordion>.accordion-item>.accordion-collapse {
          display: block !important
        }

        .vc-embed-avp #vcAccordion>.accordion-item {
          border: 0;
          background: transparent
        }

        .vc-embed-avp #vcAccordion>.accordion-item>.accordion-collapse>.accordion-body {
          padding-left: 0;
          padding-right: 0
        }

        .vc-embed-avp .vc-main-group {
          display: none !important;
          visibility: hidden !important;
          height: 0 !important;
          overflow: hidden !important;
          margin: 0 !important;
          padding: 0 !important;
          border: 0 !important
        }

        .vc-embed-avp .vc-main-group.is-active {
          display: flex !important;
          visibility: visible !important;
          height: auto !important;
          overflow: visible !important;
          flex-wrap: wrap;
          gap: 8px;
          margin-bottom: 12px
        }

        .vc-embed-avp .vc-embed-nav {
          display: none !important
        }

        .vc-embed-avp .vc-embed-nav.is-active {
          display: flex !important
        }
      </style>
    <?php endif; ?>
    <style>
      .vc-factor-list {
        margin-top: 6px
      }

      .vc-factor-item {
        border: 1px solid #dbe4f0;
        border-radius: 12px;
        overflow: hidden;
        transition: box-shadow .15s ease
      }

      .vc-factor-item:hover {
        box-shadow: 0 6px 18px rgba(18, 52, 102, .08)
      }

      .vc-factor-header {
        background: linear-gradient(180deg, #f9fbff, #f3f8ff);
        border-bottom: 1px solid #dbe4f0;
        padding: 12px 14px;
        cursor: pointer;
        user-select: none
      }

      .vc-factor-header:hover {
        background: linear-gradient(180deg, #f3f8ff, #e9f1ff)
      }

      .vc-factor-orden,
      .vc-factor-codigo {
        font-size: .85rem;
        padding: .4em .7em
      }

      .vc-factor-nombre {
        font-size: 1rem;
        color: #163b72;
        line-height: 1.3;
        min-width: 160px
      }

      .vc-factor-pond {
        font-weight: 700;
        font-size: .85rem;
        padding: .4em .7em
      }

      .vc-factor-active {
        padding-left: 8px;
        min-width: 90px
      }

      .vc-factor-active .form-check-input {
        min-width: 38px
      }

      .vc-factor-chevron {
        font-size: 1.1rem;
        transition: transform .2s ease
      }

      .vc-chevron-up {
        transform: rotate(180deg)
      }

      .vc-factor-item .card-body {
        background: #fbfdff;
        padding: 18px 16px
      }

      .vc-factor-item .form-label {
        letter-spacing: .03em;
        margin-bottom: 4px
      }

      .vc-factor-item textarea.form-control {
        min-height: 90px;
        line-height: 1.45
      }

      .vc-factor-item .form-control:focus {
        border-color: #1d4ed8;
        box-shadow: 0 0 0 .15rem rgba(29, 78, 216, .15)
      }

      .vc-factor-summary {
        padding: 10px 14px;
        background: #f4f8ff;
        border-radius: 10px;
        border: 1px solid #dbe4f0
      }

      .vc-factor-summary strong {
        color: #163b72;
        font-size: 1rem
      }

      @media (max-width: 768px) {
        .vc-factor-header {
          padding: 10px
        }

        .vc-factor-nombre {
          font-size: .9rem
        }
      }

      .vc-criteria-guide details>summary {
        list-style: none
      }

      .vc-criteria-guide details>summary::-webkit-details-marker {
        display: none
      }

      .vc-criteria-guide details[open]>summary .bi-chevron-down {
        transform: rotate(180deg)
      }

      .vc-criteria-guide summary .bi-chevron-down {
        transition: transform .2s ease
      }

      .vc-criteria-table th {
        font-size: .9rem;
        vertical-align: middle
      }

      .vc-criteria-table td {
        font-size: .88rem;
        line-height: 1.45;
        vertical-align: top;
        padding: 10px 12px
      }

      .vc-criteria-table tr:nth-child(odd) td {
        background: #fafcff
      }

      .vc-compact-context {
        background: #fbfdff;
        border: 1px solid #dbe4f0 !important
      }

      .vc-compact-context h6 {
        letter-spacing: .06em;
        margin-bottom: 8px !important
      }

      .vc-compact-context .form-label {
        font-weight: 600;
        color: #34495e
      }

      .cf-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 14px
      }

      .cf-toolbar {
        background: #f8fbff;
        border: 1px solid #dbe4f0;
        border-radius: 8px;
        padding: 10px
      }

      .cf-status-strip {
        display: grid;
        grid-template-columns: 1.2fr 1fr;
        gap: 12px;
        align-items: stretch
      }

      .cf-status-card {
        border: 1px solid #dbe4f0;
        border-radius: 8px;
        background: #fff;
        padding: 10px 12px;
        min-height: 72px
      }

      .cf-status-card .label {
        font-size: .72rem;
        text-transform: uppercase;
        color: #6c757d;
        font-weight: 700;
        letter-spacing: .03em
      }

      .cf-status-card .value {
        font-size: .92rem;
        color: #202a35;
        line-height: 1.35
      }

      .cf-progress-card {
        border: 1px solid #dbe4f0;
        border-radius: 8px;
        background: #fff;
        padding: 10px 12px
      }

      .cf-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 10px;
        align-items: start
      }

      .cf-main-panel,
      .cf-side-panel {
        border: 1px solid #dbe4f0;
        border-radius: 8px;
        background: #fff;
        padding: 10px
      }

      .cf-side-panel {
        position: sticky;
        top: 10px
      }

      .cf-section-title {
        font-size: .92rem;
        font-weight: 700;
        color: #263442;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 6px
      }

      .cf-actions {
        border-top: 1px solid #e7edf5;
        margin-top: 10px;
        padding-top: 8px
      }

      .cf-actions .btn {
        min-height: 31px;
        padding: .28rem .55rem
      }

      .cf-main-panel .cf-actions .btn {
        min-width: 0
      }

      #cf_matrix_wrap table {
        margin-bottom: 0;
        font-size: .88rem
      }

      #cf_matrix_wrap th {
        white-space: normal;
        vertical-align: bottom;
        padding: .42rem .45rem
      }

      #cf_matrix_wrap td {
        vertical-align: middle;
        padding: .38rem .45rem
      }

      #cf_matrix_wrap .form-select {
        min-width: 140px;
        padding-top: .25rem;
        padding-bottom: .25rem;
        font-size: .88rem
      }

      #csf_matrix_wrap table {
        margin-bottom: 0;
        font-size: .88rem
      }

      #csf_matrix_wrap th {
        white-space: normal;
        vertical-align: bottom;
        padding: .42rem .45rem
      }

      #csf_matrix_wrap td {
        vertical-align: middle;
        padding: .38rem .45rem
      }

      #csf_matrix_wrap .form-select {
        min-width: 140px;
        padding-top: .25rem;
        padding-bottom: .25rem;
        font-size: .88rem
      }

      #cf_save_estado_inline,
      #csf_save_estado_inline {
        font-weight: 600
      }

      #cf_factor_help_wrap {
        margin-bottom: 10px !important
      }

      #cf_factor_help_wrap .border.rounded-3 {
        border-radius: 8px !important;
        padding: 8px !important
      }

      #cf_factor_help_wrap .border.rounded-3 {
        border-radius: 8px !important
      }

      #cf_consistencia_msg {
        border-radius: 8px
      }

      .cf-quality-modal .modal-dialog {
        max-width: 980px
      }

      .cf-quality-modal .modal-body {
        background: #f8fbff
      }

      .cf-quality-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 12px
      }

      .cf-quality-card {
        background: #fff;
        border: 1px solid #dbe4f0;
        border-radius: 8px;
        padding: 12px
      }

      @media (max-width: 1199px) {
        .cf-status-strip {
          grid-template-columns: 1fr
        }

        .cf-quality-grid {
          grid-template-columns: 1fr
        }
      }

      #cf_consistencia_msg {
        border-left: 4px solid #6c757d;
        transition: all .2s ease
      }

      #cf_consistencia_msg.is-ok {
        background: #d1e7dd;
        border-color: #198754;
        color: #0f5132
      }

      #cf_consistencia_msg.is-warn {
        background: #fff3cd;
        border-color: #ffc107;
        color: #664d03
      }

      #cf_consistencia_msg.is-bad {
        background: #f8d7da;
        border-color: #dc3545;
        color: #842029
      }

      #cf_consistencia_msg strong {
        font-weight: 700
      }

      #cf_faltantes_chip {
        font-weight: 600
      }

      .cf-factor-chevron,
      .csf-subfactor-chevron {
        transition: transform .2s ease
      }

      .cf-factor-chevron:not(.bi-chevron-up) {
        transform: rotate(0deg)
      }

      .cf-factor-chevron.bi-chevron-up {
        transform: rotate(180deg)
      }

      button[data-bs-toggle="collapse"] .cf-factor-chevron,
      button[data-bs-toggle="collapse"] .csf-subfactor-chevron {
        transition: transform .2s ease
      }

      .vc-avaluo-banner {
        background: linear-gradient(180deg, #f0f7ff, #e8f0fe);
        border: 1px solid #b6cdf0 !important;
        font-size: .85rem
      }

      .vc-avaluo-banner code {
        background: #fff;
        padding: 2px 6px;
        border-radius: 6px;
        color: #0b5ed7;
        border: 1px solid #cfddf3
      }

      .vc-avaluo-banner .vc-avt-key {
        font-weight: 600
      }

      .vc-avaluo-banner .vc-avt-info {
        border-left: 1px solid #c6d6ec;
        padding-left: 10px;
        margin-left: 2px
      }

      .vc-avaluo-banner .badge {
        font-weight: 600
      }

      .vc-avaluo-banner[data-vc-clave=""] {
        background: linear-gradient(180deg, #fff7e6, #fff3d4);
        border-color: #f0c674 !important
      }

      .vc-avaluo-banner[data-vc-clave=""] .badge {
        background: #b45309 !important
      }

      [data-vc-banner-autosave] {
        white-space: nowrap
      }

      @media (max-width:768px) {
        .vc-avaluo-banner {
          font-size: .78rem
        }

        .vc-avaluo-banner .vc-avt-info {
          border-left: 0;
          padding-left: 0;
          margin-left: 0;
          width: 100%
        }
      }
    </style>
    <div class="d-flex flex-wrap gap-2 mb-3 vc-main-group<?= $vcEmbedInAvp ? ' is-active' : '' ?>" id="vc_main_tabs" <?= $vcEmbedInAvp ? ' data-vc-group="g6"' : '' ?>>
      <?php if ($vcEmbedInAvp): ?>
        <button type="button" class="btn btn-primary btn-sm vc-main-tab" data-tab="tab_peritos">6.2 CREACION DE PERITOS</button>
      <?php else: ?>
        <button type="button" class="btn btn-primary btn-sm vc-main-tab" data-tab="tab_factores">CREACION DE FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_subfactores">CREACION DE SUB FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_peritos">CREACION DE PERITOS</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_cal_factores">CALIFICACION DE FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_cal_subfactores">CALIFICACION DE SUB FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_resumen_factores">RESUMEN FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_consolidado_factores">CONSOLIDADO DE FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_resumen_subfactores">RESUMEN SUBFACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_consolidado_subfactores">CONSOLIDADOS SUBFACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_cal_final">BASE NEUTRAL Y CALIFICACION</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_afectacion">INCIDENCIA Y GRADO OBSERVADO</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_comparables_ratio">RESULTADO TECNICO</button>
      <?php endif; ?>
    </div>
    <?php if ($vcEmbedInAvp): ?>
      <div class="d-flex flex-wrap gap-2 mb-3 vc-main-group" data-vc-group="g7">
        <button type="button" class="btn btn-outline-primary btn-sm" data-go-sheet="s7_0">7.0 GUIA JURIDICO-VALUATORIA</button>
        <button type="button" class="btn btn-primary btn-sm vc-main-tab" data-tab="tab_factores">7.1 CREACION DE FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_cal_factores">7.2 CALIFICACION DE FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_resumen_factores">7.3 RESUMEN FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_consolidado_factores">7.4 CONSOLIDADO DE FACTORES</button>
      </div>
      <div class="d-flex flex-wrap gap-2 mb-3 vc-main-group" data-vc-group="g8">
        <button type="button" class="btn btn-primary btn-sm vc-main-tab" data-tab="tab_subfactores">8.1 CREACION DE SUB FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_cal_subfactores">8.2 CALIFICACION DE SUB FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_resumen_subfactores">8.3 RESUMEN SUB FACTORES</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_consolidado_subfactores">8.4 CONSOLIDADO DE SUB FACTORES</button>
      </div>
      <div class="d-flex flex-wrap gap-2 mb-3 vc-main-group" data-vc-group="g9">
        <button type="button" class="btn btn-primary btn-sm vc-main-tab" data-tab="tab_cal_final">9.1 BASE DE PONDERACION NEUTRAL</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_afectacion">9.2 CALIFICACION PERICIAL</button>
        <button type="button" class="btn btn-outline-primary btn-sm vc-main-tab" data-tab="tab_comparables_ratio">9.3 RESULTADO TECNICO Y AFECTACION FINAL</button>
      </div>
      <div id="vc_embed_nav" class="vc-embed-nav justify-content-between align-items-center flex-wrap gap-2 mb-3"></div>
    <?php endif; ?>
    <div id="vc_tab_alerta" class="small mb-2 d-none"></div>

    <div class="accordion" id="vcAccordion">
      <div class="accordion-item vc-pane" data-pane="tab_factores">
        <h2 class="accordion-header" id="vcHeadVars">
          <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#vcCreacionVariables" aria-expanded="true" aria-controls="vcCreacionVariables">
            Creacion de Variables
          </button>
        </h2>
        <div id="vcCreacionVariables" class="accordion-collapse collapse show" aria-labelledby="vcHeadVars" data-bs-parent="#vcAccordion">
          <div class="accordion-body">
            <?= $vcBannerAvaluo ?>
            <p class="text-secondary small mb-3">El encargo se crea y carga previamente en el numeral 6. Aqui se configuran los factores del expediente activo. Regla actual: minimo 4 factores activos y maximo 6 por afectacion. La ponderacion AHP de cada factor se calcula en el numeral 7.2 a partir de las comparaciones pareadas de los consultores.</p>

            <div class="alert alert-light border mb-3" id="vc7_avaluo_ref_box">
              <div class="row g-2 align-items-end mb-2">
                <div class="col-12 col-lg-8">
                  <label class="form-label form-label-sm fw-bold mb-1" for="vc7_avaluo_referencia">
                    <i class="bi bi-folder2-open"></i> Encargo / avaluo de posesion activo
                  </label>
                  <select class="form-select form-select-sm" id="vc7_avaluo_referencia" data-selected="<?= e((string)($vcAvaluoActivo ?? '')) ?>">
                    <option value="">— Seleccione o cree un encargo —</option>
                    <?php foreach (($vcAvaluosUrbanos ?? []) as $item): ?>
                      <?php
                      $claveItem = trim((string)($item['clave'] ?? ''));
                      $labelItem = trim((string)($item['label'] ?? $claveItem));
                      $nombreItem = trim((string)($item['nombre_avaluo'] ?? ''));
                      $consecItem = trim((string)($item['consecutivo'] ?? ''));
                      $solItem = trim((string)($item['solicitante'] ?? ''));
                      if ($claveItem === '') {
                        continue;
                      }
                      $partes = [];
                      if ($nombreItem !== '') $partes[] = $nombreItem;
                      if ($nombreItem === '' && $solItem !== '') $partes[] = $solItem;
                      $displayLabel = $partes ? implode(' | ', $partes) : $labelItem;
                      ?>
                      <option value="<?= e($claveItem) ?>" <?= $claveItem === ($vcAvaluoActivo ?? '') ? ' selected' : '' ?>><?= e($displayLabel) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <input type="hidden" id="cfinal_valor_inmueble" value="">
                <div class="col-12 col-lg-2">
                  <button type="button" class="btn btn-outline-primary btn-sm w-100" id="vc7_avaluo_crear_toggle" title="Mostrar formulario para crear un avaluo nuevo sin salir del modulo">
                    <i class="bi bi-plus-circle"></i> Crear avaluo
                  </button>
                </div>
                <div class="col-12 col-lg-2">
                  <button type="button" class="btn btn-outline-secondary btn-sm w-100" id="vc7_avaluo_refrescar" title="Recargar la lista de avaluos disponibles">
                    <i class="bi bi-arrow-clockwise"></i> Refrescar
                  </button>
                </div>
              </div>
              <div id="vc7_avaluo_crear_box" style="display:none" class="border rounded-3 p-3 mb-2 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <strong class="small text-uppercase text-secondary" id="vc_avaluo_form_titulo"><i class="bi bi-plus-circle"></i> Crear avaluo rapido</strong>
                  <button type="button" class="btn btn-link btn-sm p-0" id="vc7_avaluo_crear_close">Cerrar</button>
                </div>
                <div class="row g-2">
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Nombre del avaluo *</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_nombre" placeholder="Ej: Lote Manga">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Consecutivo</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_consecutivo" placeholder="Automatico si lo dejas vacio">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Solicitante *</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_solicitante" placeholder="Razon social">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Destinatario</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_destinatario" placeholder="Juzgado / parte">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Tipo de avaluo</label>
                    <select class="form-select form-select-sm" id="vc_avaluo_tipo">
                      <option value="">— Seleccionar —</option>
                      <option value="Comercial urbano">Comercial urbano</option>
                      <option value="Comercial rural">Comercial rural</option>
                      <option value="Posesion">Posesion</option>
                      <option value="PH">Propiedad Horizontal</option>
                      <option value="Otro">Otro</option>
                    </select>
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Tipo de derecho</label>
                    <select class="form-select form-select-sm" id="vc_avaluo_tipo_derecho">
                      <option value="Posesion">Posesion</option>
                      <option value="Dominio">Dominio</option>
                      <option value="Usufructo">Usufructo</option>
                      <option value="Nuda propiedad">Nuda propiedad</option>
                      <option value="Otro">Otro</option>
                    </select>
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Finalidad</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_finalidad" placeholder="Proceso judicial, garantia, etc.">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Juzgado</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_juzgado" placeholder="Ej: Juzgado 1 Civil del Circuito de Cartagena">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Proceso</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_proceso" placeholder="Tipo de proceso (ej: Ejecutivo, Pertenencia)">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Radicacion</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_radicacion" placeholder="Nro. de radicacion / referencia">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Demandante</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_demandante" placeholder="Nombre del demandante">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label form-label-sm">Demandado</label>
                    <input type="text" class="form-control form-control-sm" id="vc_avaluo_demandado" placeholder="Nombre del demandado">
                  </div>
                </div>
                <div class="d-flex gap-2 mt-2">
                  <button type="button" class="btn btn-success btn-sm" id="vc_avaluo_btn_crear">
                    <i class="bi bi-save"></i> Crear avaluo
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm" id="vc_avaluo_btn_limpiar_form">Limpiar</button>
                  <span id="vc_avaluo_crear_estado" class="small text-secondary ms-auto"></span>
                </div>
              </div>
              <div id="vc7_avaluo_buscar_box" style="display:none" class="border rounded-3 p-3 mb-2 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <strong class="small text-uppercase text-secondary"><i class="bi bi-search"></i> Buscar avaluo</strong>
                  <button type="button" class="btn btn-link btn-sm p-0" id="vc7_avaluo_buscar_close">Cerrar</button>
                </div>
                <div class="d-flex gap-2 mb-2">
                  <input type="text" class="form-control form-control-sm" id="vc_avaluo_buscar_input" placeholder="Nombre, consecutivo, solicitante, destinatario...">
                  <button type="button" class="btn btn-primary btn-sm" id="vc_avaluo_btn_buscar">
                    <i class="bi bi-search"></i> Buscar
                  </button>
                </div>
                <div id="vc_avaluo_buscar_resultados" class="small"></div>
              </div>
              <div class="d-flex gap-2 flex-wrap align-items-center mt-2">
                <button type="button" class="btn btn-primary btn-sm" id="vc7_avaluo_cargar_sel" title="Cargar variables, subfactores y calificaciones del avaluo seleccionado">
                  <i class="bi bi-arrow-right-circle"></i> Cargar seleccionado
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="vc7_avaluo_editar_sel" title="Editar datos basicos del avaluo seleccionado">
                  <i class="bi bi-pencil-square"></i> Editar seleccionado
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="vc7_avaluo_eliminar_sel" title="Eliminar el avaluo seleccionado y sus datos asociados">
                  <i class="bi bi-trash"></i> Eliminar seleccionado
                </button>
                <button type="button" class="btn btn-outline-info btn-sm" id="vc7_avaluo_buscar_toggle">
                  <i class="bi bi-search"></i> Buscar avaluo
                </button>
                <a href="<?= function_exists('ruta_url') ? e(ruta_url('valuatoria-definicion-sujeto-comparables')) : 'index.php?ruta=valuatoria-definicion-sujeto-comparables' ?>" target="_blank" rel="noopener" class="btn btn-link btn-sm">
                  Gestor completo de avaluos <i class="bi bi-box-arrow-up-right"></i>
                </a>
              </div>
              <div id="vc7_avaluo_referencia_msg" class="small mt-2"></div>
            </div>

            <form method="post" action="<?= e($guardarVariablesUrl) ?>" id="vcVariablesForm">
              <?= input_csrf() ?>
              <input type="hidden" name="vc_variables_por_afectacion_json" id="vc_variables_por_afectacion_json">
              <input type="hidden" name="vc_avaluo_referencia_actual" id="vc_avaluo_referencia_actual" value="<?= e((string)($vcAvaluoActivo ?? '')) ?>">
              <div class="row g-2 mb-3">
                <div class="col-12 col-lg-4">
                  <label class="form-label form-label-sm">Afectacion</label>
                  <select class="form-select form-select-sm" id="vc_afectacion_sel">
                    <?php foreach ($vcAfectaciones as $af): ?>
                      <option value="<?= e((string)($af['clave'] ?? '')) ?>"><?= e((string)($af['nombre'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12 col-lg-8 d-flex align-items-end">
                  <div id="vc_estado_regla" class="small text-secondary"></div>
                </div>
              </div>
              <div class="d-flex gap-2 flex-wrap mb-3 align-items-center">
                <button type="button" class="btn btn-outline-primary btn-sm" id="vc_add_var">Agregar variable</button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="vc_del_var">Desactivar ultima</button>
                <button type="button" class="btn btn-outline-info btn-sm" id="vc_reset_base">Restablecer base F1-F6</button>
                <button type="submit" class="btn btn-success btn-sm">Guardar variables</button>
                <span id="vc_save_status" class="small ms-auto"><i class="bi bi-check-circle-fill text-success"></i> Se han guardado los cambios</span>
              </div>
              <div class="alert alert-light border small py-2 mb-3">Edicion segura: puedes ajustar nombre, definicion, alcance y evidencia sin romper el proceso. Para depurar, usa <strong>Desactivar</strong> en lugar de borrar. Si desactivas un factor o subfactor que ya participo en matrices guardadas, el sistema conserva el historial pero deberas recalibrar las matrices activas. Los cambios se guardan automaticamente a los pocos segundos; el boton "Guardar variables" sigue disponible para forzar el guardado manual.</div>
              <div class="vc-criteria-guide mb-3">
                <details class="card border-info">
                  <summary class="card-header bg-info bg-opacity-10 text-info fw-bold d-flex align-items-center gap-2" style="cursor:pointer;list-style:none;">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>Criterios para escoger el modelo: 4 factores (minimo) vs. 6 factores (catalogo completo)</span>
                    <i class="bi bi-chevron-down ms-auto"></i>
                  </summary>
                  <div class="card-body">
                    <p class="small text-secondary mb-3">Antes de activar o desactivar factores, consulta esta guia. La regla del sistema es: <strong>minimo 4 factores activos</strong> por afectacion. Si el caso cumple mas criterios de la columna izquierda, conserva solo 4. Si cumple mas criterios de la columna derecha, mantén los 6.</p>
                    <div class="table-responsive">
                      <table class="table table-sm table-bordered vc-criteria-table mb-0">
                        <thead>
                          <tr class="table-primary">
                            <th style="width:50%;">Criterios para escoger el modelo de <strong>cuatro</strong> factores</th>
                            <th style="width:50%;">Criterios para mantener los <strong>seis</strong> factores del catalogo</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr>
                            <td>No existan datos de mercado suficientes sobre cesiones o ventas de derechos posesorios.</td>
                            <td>Existan mejoras de alto valor que deban valorarse separadamente.</td>
                          </tr>
                          <tr>
                            <td>Las mejoras puedan analizarse dentro del control material y explotacion economica.</td>
                            <td>Existan cesiones, ofertas, conciliaciones, transacciones o antecedentes economicos del derecho posesorio.</td>
                          </tr>
                          <tr>
                            <td>El caso requiera una metodologia clara, sintetica y facil de explicar en audiencia.</td>
                            <td>La posesion tenga un componente patrimonial autonomo que amerite analisis independiente.</td>
                          </tr>
                          <tr>
                            <td>La informacion disponible provenga principalmente de documentos, inspeccion, testimonios, proceso judicial y analisis juridico.</td>
                            <td>El proceso judicial incluya discusiones especificas sobre mejoras, compensaciones, reconocimiento economico o remate.</td>
                          </tr>
                          <tr>
                            <td>Se busque evitar duplicidades entre factores que pueden estar altamente relacionados.</td>
                            <td>El evaluador cuente con suficiente informacion para alimentar cada factor sin incurrir en suposiciones debiles.</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                    <p class="small text-secondary mt-2 mb-0"><i class="bi bi-lightbulb"></i> <strong>Tip:</i> Si tienes dudas, mantén los 6 factores del catalogo. La ponderacion sugerida ya pondera menos los menos relevantes (10%-12%), por lo que incluir todos no penaliza el modelo y enriquece la lectura tecnica del informe.</p>
                  </div>
                </details>
              </div>

              <div id="vc_var_list" class="vc-factor-list"></div>
              <div class="vc-factor-summary mt-3 small text-secondary">
                La ponderacion AHP de cada factor se calcula automaticamente en el numeral 7.2 a partir de las comparaciones pareadas de los peritos. Minimo 4 factores activos para enviar a AHP.
              </div>
              <div id="vc_sin_variables" class="small text-secondary mt-2" style="display:none;">
                Esta afectacion aun no tiene variables definidas. Usa "Agregar variable" para iniciar.
              </div>
            </form>
          </div>
        </div>
      </div>
      <div class="accordion-item vc-pane" data-pane="tab_subfactores">
        <h2 class="accordion-header" id="vcHeadSubf">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vcCreacionSubfactores" aria-expanded="false" aria-controls="vcCreacionSubfactores">
            Creacion de Subfactores
          </button>
        </h2>
        <div id="vcCreacionSubfactores" class="accordion-collapse collapse" aria-labelledby="vcHeadSubf" data-bs-parent="#vcAccordion">
          <div class="accordion-body">
            <?= $vcBannerAvaluo ?>
            <p class="text-secondary small mb-3">Misma logica parametrica que el modulo 7.1 (Creacion de Factores). Cada factor padre tiene sus propios subfactores. Regla actual por variable padre: minimo 2 y maximo 6 subfactores activos. Use las pestañas para navegar entre factores padre.</p>

            <form method="post" action="<?= e($guardarSubfactoresUrl) ?>" id="vcSubfactoresForm">
              <?= input_csrf() ?>
              <input type="hidden" name="vc_subfactores_por_afectacion_json" id="vc_subfactores_por_afectacion_json">
              <input type="hidden" name="vc_avaluo_referencia_actual" id="vc_sf_avaluo_referencia_actual" value="<?= e((string)($vcAvaluoActivo ?? '')) ?>">
              <div class="row g-2 mb-3">
                <div class="col-12 col-lg-4">
                  <label class="form-label form-label-sm">Afectacion</label>
                  <select class="form-select form-select-sm" id="vc_sf_afectacion_sel">
                    <?php foreach ($vcAfectaciones as $af): ?>
                      <option value="<?= e((string)($af['clave'] ?? '')) ?>"><?= e((string)($af['nombre'] ?? '')) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12 col-lg-4">
                  <label class="form-label form-label-sm">Factor padre</label>
                  <select class="form-select form-select-sm" id="vc_sf_padre_sel"></select>
                </div>
                <div class="col-12 col-lg-4 d-flex align-items-end">
                  <div id="vc_sf_estado_regla" class="small text-secondary"></div>
                </div>
              </div>
              <div id="vc_sf_tabs_nav" class="mb-3 d-flex flex-wrap gap-2"></div>
              <div class="d-flex gap-2 flex-wrap mb-3 align-items-center">
                <button type="button" class="btn btn-outline-primary btn-sm" id="vc_add_sf">Agregar subfactor</button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="vc_del_sf">Desactivar ultimo</button>
                <button type="button" class="btn btn-outline-info btn-sm" id="vc_reset_sf_base">Restablecer base F1-F6</button>
                <button type="submit" class="btn btn-success btn-sm">Guardar subfactores</button>
                <span id="vc_sf_save_status" class="small ms-auto"><i class="bi bi-check-circle-fill text-success"></i> Se han guardado los cambios</span>
              </div>
              <div class="alert alert-light border small py-2 mb-3">Edicion segura: puedes ajustar nombre, definicion, alcance y evidencia sin romper el proceso. Para depurar, usa <strong>Desactivar</strong> en lugar de borrar. Si desactivas un subfactor que ya participo en matrices guardadas, el sistema conserva el historial pero deberas recalibrar las matrices activas. Los cambios se guardan automaticamente a los pocos segundos; el boton "Guardar subfactores" sigue disponible para forzar el guardado manual.</div>
              <div id="vc_sf_list" class="vc-factor-list"></div>
              <div class="vc-factor-summary mt-3 small text-secondary">
                La ponderacion AHP de cada subfactor se calcula automaticamente en el numeral 8.2 a partir de las comparaciones pareadas de los peritos. Minimo 2 subfactores activos por variable padre para enviar a AHP.
              </div>
              <div id="vc_sin_subfactores" class="small text-secondary mt-2" style="display:none;">
                Este factor padre aun no tiene subfactores definidos. Usa "Agregar subfactor" para iniciar.
              </div>
            </form>
          </div>
        </div>
      </div>
      <div class="accordion-item vc-pane" data-pane="tab_peritos">
        <h2 class="accordion-header" id="vcHeadPeritos">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#vcCreacionPeritos" aria-expanded="false" aria-controls="vcCreacionPeritos">
            Creacion de Peritos
          </button>
        </h2>
        <div id="vcCreacionPeritos" class="accordion-collapse collapse" aria-labelledby="vcHeadPeritos" data-bs-parent="#vcAccordion">
          <div class="accordion-body">
            <?= $vcBannerAvaluo ?>
            <p class="text-secondary small mb-3">Regla: minimo 3 y maximo 6 peritos. Nota: la calificacion P/Po/N se diligencia en los modulos de calificacion, no en la ficha del perito.</p>
            <form method="post" action="<?= e($guardarPeritosUrl) ?>" id="vcPeritosForm">
              <?= input_csrf() ?>
              <input type="hidden" name="vc_peritos_json" id="vc_peritos_json" value="<?= jsonEncodeSafe(array_values($vcPeritos)) ?>">
              <div id="vp_tabs_nav" class="mb-3" style="display:none"></div>
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                  <div class="fw-semibold">Peritos registrados</div>
                  <div id="vp_estado_regla" class="small text-secondary"></div>
                </div>
                <button type="button" class="btn btn-primary btn-sm" id="vp_new_open">
                  <i class="bi bi-plus-circle"></i> Agregar perito
                </button>
              </div>
              <div id="vp_estado_accion" class="small mb-2"></div>
              <div class="modal fade" id="vp_modal_form" tabindex="-1" aria-labelledby="vp_modal_form_titulo" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                  <div class="modal-content">
                    <div class="modal-header">
                      <h5 class="modal-title" id="vp_modal_form_titulo">Perito</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                      <div class="row g-3">
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Nombre perito</label><input id="vp_nombre" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Profesion</label><input id="vp_profesion" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-4">
                          <label class="form-label form-label-sm">Rol</label>
                          <input id="vp_rol" class="form-control form-control-sm" list="vp_roles_list" placeholder="Seleccione o escriba rol" value="Consultado">
                          <datalist id="vp_roles_list">
                            <option value="Consultado"></option>
                            <option value="Principal"></option>
                            <option value="Apoyo"></option>
                            <option value="Responsable"></option>
                            <option value="Revisor"></option>
                            <option value="Coordinador"></option>
                          </datalist>
                        </div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Email</label><input id="vp_email" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Celular</label><input id="vp_celular" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Ciudad</label><input id="vp_ciudad" class="form-control form-control-sm" list="vp_ciudades_list" placeholder="Seleccione o escriba ciudad"></div>
                        <datalist id="vp_ciudades_list">
                          <option value="Bogota D.C. - Cundinamarca - Colombia"></option>
                          <option value="Medellin - Antioquia - Colombia"></option>
                          <option value="Cali - Valle del Cauca - Colombia"></option>
                          <option value="Barranquilla - Atlantico - Colombia"></option>
                          <option value="Cartagena de Indias - Bolivar - Colombia"></option>
                          <option value="Bucaramanga - Santander - Colombia"></option>
                          <option value="Pereira - Risaralda - Colombia"></option>
                          <option value="Manizales - Caldas - Colombia"></option>
                          <option value="Santa Marta - Magdalena - Colombia"></option>
                          <option value="Cucuta - Norte de Santander - Colombia"></option>
                        </datalist>
                        <div class="col-12 col-lg-3"><label class="form-label form-label-sm">Tipo documento</label><select id="vp_doc_tipo" class="form-select form-select-sm">
                            <option value="">Seleccione...</option>
                            <option value="CC">CC</option>
                            <option value="CE">CE</option>
                            <option value="NIT">NIT</option>
                            <option value="PASAPORTE">Pasaporte</option>
                            <option value="TI">TI</option>
                            <option value="OTRO">Otro</option>
                          </select></div>
                        <div class="col-12 col-lg-3"><label class="form-label form-label-sm">Numero documento</label><input id="vp_doc_num" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-3"><label class="form-label form-label-sm">Tipo evaluador</label><input id="vp_tipo_eval" class="form-control form-control-sm" value="Perito valuador"></div>
                        <div class="col-12 col-lg-3"><label class="form-label form-label-sm">Peso</label><input id="vp_peso" class="form-control form-control-sm" value="1"></div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Registro</label><input id="vp_registro" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Entidad</label><input id="vp_entidad" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-4"><label class="form-label form-label-sm">Experiencia (anios)</label><input id="vp_exp" class="form-control form-control-sm"></div>
                        <div class="col-12 col-lg-6"><label class="form-label form-label-sm">Especialidad</label><input id="vp_esp" class="form-control form-control-sm"></div>
                        <input type="hidden" id="vp_estado" value="SI">
                        <input type="hidden" id="vp_cal_p" value="SI">
                        <input type="hidden" id="vp_cal_po" value="SI">
                        <div class="col-12">
                          <div class="alert alert-light border small mb-0">
                            La calificacion se realiza en <strong>Neutral (N)</strong>. Todos los peritos registrados quedan disponibles para la calificacion de factores y subfactores.
                          </div>
                        </div>
                        <div class="col-12"><label class="form-label form-label-sm">Observaciones</label><textarea id="vp_obs" class="form-control form-control-sm" rows="3"></textarea></div>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                      <button type="button" class="btn btn-primary btn-sm" id="vp_add"><i class="bi bi-plus-circle"></i> Guardar nuevo</button>
                      <button type="button" class="btn btn-success btn-sm" id="vp_update"><i class="bi bi-check2-circle"></i> Guardar cambios</button>
                    </div>
                  </div>
                </div>
              </div>
              <div class="table-responsive">
                <table class="table table-sm align-middle" id="vp_table">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Perito</th>
                      <th>Profesion</th>
                      <th>Rol</th>
                      <th>Documento</th>
                      <th>Ciudad</th>
                      <th class="text-end">Acciones</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_cal_factores" style="display:none;">
      <div class="card-body">
        <?= $vcBannerAvaluo ?>
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-2">
          <div>
            <h5 class="mb-1">Calificacion de Factores</h5>
            <p class="text-secondary small mb-0">Compara los factores por pares, guarda la matriz del perito y revisa consistencia AHP.</p>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-info btn-sm" id="cf_btn_ayuda" data-bs-toggle="modal" data-bs-target="#cf_modal_ayuda" title="Ver escala AHP y guia de consistencia">
              <i class="bi bi-question-circle"></i> Ayuda
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="cf_btn_entrevistador" data-bs-toggle="modal" data-bs-target="#cf_modal_entrevistador" title="Datos del entrevistado">
              <i class="bi bi-person-vcard"></i> Entrevistado
            </button>
          </div>
        </div>

        <div class="cf-workspace">
          <div class="cf-toolbar">
            <div class="row g-2 align-items-end">
              <div class="col-12 col-lg-3">
                <label class="form-label form-label-sm mb-1">Perito</label>
                <select class="form-select form-select-sm" id="cf_perito"></select>
              </div>
              <div class="col-12 col-lg-3">
                <label class="form-label form-label-sm mb-1">Escenario</label>
                <select class="form-select form-select-sm" id="cf_escenario">
                  <option value="N" selected>Neutral (N) — unico escenario</option>
                </select>
                <div id="cf_escenario_locked_label" class="form-control form-control-sm bg-light mt-1" style="display:none">
                  <i class="bi bi-lock-fill"></i> <strong>Fijo: <span id="cf_escenario_locked_value"></span></strong>
                </div>
                <div id="cf_escenario_lock_msg" class="small text-secondary mt-1" style="display:none"></div>
                <style>
                  #cf_escenario.is-locked {
                    display: none !important
                  }

                  #cf_escenario_locked_label.is-locked {
                    display: flex !important;
                    align-items: center;
                    background-color: #e9ecef !important;
                    border: 1px solid #ced4da !important
                  }
                </style>
              </div>
              <div class="col-12 col-lg-3">
                <label class="form-label form-label-sm mb-1">Afectacion</label>
                <select class="form-select form-select-sm" id="cf_afectacion"></select>
              </div>
              <div class="col-6 col-lg-2">
                <label class="form-label form-label-sm mb-1">Fecha</label>
                <input type="date" class="form-control form-control-sm" id="cf_fecha">
              </div>
              <div class="col-6 col-lg-1 d-grid">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="cf_btn_unlock_edit" title="Permitir editar esta combinacion">
                  <i class="bi bi-pencil-square"></i>
                </button>
              </div>
            </div>
          </div>

          <div class="cf-status-strip">
            <div class="cf-status-card">
              <div class="label">Estado actual</div>
              <div id="cf_estado" class="value text-secondary">Selecciona perito, escenario y afectacion.</div>
              <div id="cf_ruta_estado" class="small mt-1"></div>
            </div>
            <div class="cf-progress-card" id="cf_progress_wrap">
              <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <div id="cf_progress_text" class="small text-secondary">Guardadas 0/0 combinaciones</div>
                <span class="badge bg-light text-dark border" id="cf_faltantes_chip" style="display:none;">0 pendientes</span>
              </div>
              <div class="progress" style="height:10px;">
                <div id="cf_progress_bar" class="progress-bar bg-success" role="progressbar" style="width:0%" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
              </div>
            </div>
          </div>

          <div class="d-flex gap-2 flex-wrap" id="cf_subtabs">
            <button type="button" class="btn btn-primary btn-sm" id="cf_view_matrix"><i class="bi bi-grid-3x3-gap"></i> Matriz</button>
            <button type="button" class="btn btn-outline-primary btn-sm" id="cf_view_resumen"><i class="bi bi-table"></i> Resumen por perito</button>
          </div>

          <div id="cf_panel_matrix">
            <div class="cf-main-grid">
              <div class="cf-main-panel">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                  <div class="cf-section-title mb-0"><i class="bi bi-diagram-3"></i> Comparaciones pareadas</div>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div id="cf_save_estado_inline" class="small text-secondary"></div>
                    <div id="cf_lock_msg" class="small text-secondary"></div>
                  </div>
                </div>
                <div id="cf_quick_context" class="d-none">
                  <select class="form-select form-select-sm" id="cf_quick_perito"></select>
                </div>
                <div id="cf_factor_help_wrap" class="mb-3"></div>
                <div id="cf_matrix_wrap" class="table-responsive"></div>
                <div class="cf-actions d-flex gap-2 flex-wrap align-items-center">
                  <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#cf_modal_control_calidad">
                    <i class="bi bi-activity"></i> Ver control de calidad
                  </button>
                  <button type="button" class="btn btn-success btn-sm" id="cf_btn_save_next" disabled>
                    <i class="bi bi-arrow-right-circle"></i> Guardar y continuar
                  </button>
                  <button type="button" class="btn btn-outline-success btn-sm" id="cf_btn_save_current">
                    <i class="bi bi-save"></i> Guardar actual
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm" id="cf_btn_clear_interviewer" title="Limpia los datos del entrevistador para iniciar una nueva entrevista con la misma combinacion perito/escenario.">
                    <i class="bi bi-eraser"></i> Finalizar entrevista
                  </button>
                  <button type="button" class="btn btn-outline-danger btn-sm" id="cf_btn_reset_current">
                    <i class="bi bi-x-circle"></i> Limpiar matriz actual
                  </button>
                  <button type="button" class="btn btn-outline-warning btn-sm" id="cf_btn_clear_all">
                    <i class="bi bi-trash"></i> Limpiar todo
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div id="cf_panel_resumen" style="display:none;">
            <div class="cf-main-panel">
              <div class="cf-section-title"><i class="bi bi-table"></i> Resumen por perito</div>
              <div id="cf_resumen_peritos" class="table-responsive"></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade cf-quality-modal" id="cf_modal_control_calidad" tabindex="-1" aria-labelledby="cf_modal_control_calidad_titulo" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="cf_modal_control_calidad_titulo"><i class="bi bi-activity text-primary"></i> Control de calidad de la matriz</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <div id="cf_consistencia_msg" class="alert alert-secondary py-2 px-3 mb-3 small" role="status">
              <i class="bi bi-info-circle"></i> Aun no se ha calculado la consistencia.
            </div>
            <div id="cf_save_estado" class="small mb-3 text-secondary"></div>
            <div class="cf-quality-grid">
              <div class="cf-quality-card">
                <div class="cf-section-title"><i class="bi bi-bar-chart"></i> Pesos AHP</div>
                <div id="cf_weights_wrap"></div>
              </div>
              <div class="cf-quality-card">
                <div class="cf-section-title"><i class="bi bi-check2-circle"></i> Indicadores</div>
                <div id="cf_metrics_wrap"></div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="cf_modal_ayuda" tabindex="-1" aria-labelledby="cf_modal_ayuda_titulo" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="cf_modal_ayuda_titulo"><i class="bi bi-question-circle text-info"></i> Guia de apoyo - Escala AHP (Saaty) y consistencia</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <p class="small">Use esta guia como referencia para conversar con el entrevistado. Expliquele la escala con calma y, si no hay consistencia, pidale que revise las comparaciones extremas antes de continuar.</p>
            <h6 class="mt-3 mb-2">Escala de comparacion pareada (Saaty)</h6>
            <div class="table-responsive">
              <table class="table table-sm table-bordered align-middle">
                <thead class="table-light">
                  <tr>
                    <th style="width:80px;">Valor</th>
                    <th style="width:240px;">Definicion</th>
                    <th>Para explicarselo al entrevistado</th>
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
                    <td>A es moderadamente mas importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>5</strong></td>
                    <td>Importancia grande</td>
                    <td>A es bastante mas importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>7</strong></td>
                    <td>Importancia muy grande</td>
                    <td>A es mucho mas importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>9</strong></td>
                    <td>Importancia extrema</td>
                    <td>La importancia de A sobre B es absoluta.</td>
                  </tr>
                  <tr>
                    <td><strong>2,4,6,8</strong></td>
                    <td>Valores intermedios</td>
                    <td>Para matizar entre los valores anteriores.</td>
                  </tr>
                  <tr>
                    <td><strong>1/2</strong></td>
                    <td>Levemente menos</td>
                    <td>A es ligeramente menos importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>1/3</strong></td>
                    <td>Moderadamente menos</td>
                    <td>A es moderadamente menos importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>1/5</strong></td>
                    <td>Fuertemente menos</td>
                    <td>A es fuertemente menos importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>1/7</strong></td>
                    <td>Muy fuertemente menos</td>
                    <td>A es mucho menos importante que B.</td>
                  </tr>
                  <tr>
                    <td><strong>1/9</strong></td>
                    <td>Extremadamente menos</td>
                    <td>A es absolutamente menos importante que B.</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div class="alert alert-info small mb-0 mt-3">
              <strong>Como actuar si el entrevistado duda:</strong>
              <ol class="mb-1 ps-3">
                <li>Empiece con la escala de 1 a 9 y pidale que ubique su juicio dentro de ella.</li>
                <li>Si le cuesta elegir, use los valores intermedios (2, 4, 6, 8) para matizar.</li>
                <li>Si la razon de consistencia (CR) sale mayor a 0.10, revisen primero las comparaciones con valores 7, 8 o 9: suelen ser las que generan inconsistencia.</li>
                <li>Si aun hay inconsistencia, expliquele al entrevistado que sus juicios fueron contradictorios y pidale que repita las comparaciones problematicas con palabras.</li>
              </ol>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>
    </div>

    <div class="modal fade" id="cf_modal_entrevistador" tabindex="-1" aria-labelledby="cf_modal_entrevistador_titulo" aria-hidden="true">
      <div class="modal-dialog modal-md">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="cf_modal_entrevistador_titulo"><i class="bi bi-person-vcard"></i> Datos del entrevistado</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <div class="row g-2">
              <div class="col-12">
                <label class="form-label form-label-sm">Nombre entrevistador</label>
                <input class="form-control form-control-sm" id="cf_int_nombre">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label form-label-sm">CC</label>
                <input class="form-control form-control-sm" id="cf_int_cc">
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label form-label-sm">Celular</label>
                <input class="form-control form-control-sm" id="cf_int_celular">
              </div>
              <div class="col-12">
                <label class="form-label form-label-sm">Email</label>
                <input class="form-control form-control-sm" id="cf_int_email">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_cal_subfactores" style="display:none;">
      <div class="card-body">
        <?= $vcBannerAvaluo ?>
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-2">
          <div>
            <h5 class="mb-1">Calificacion de Sub Factores</h5>
            <p class="text-secondary small mb-0">Compara los subfactores por pares, guarda la matriz del perito y revisa consistencia AHP.</p>
          </div>
        </div>
        <div class="vc-compact-context rounded-3 p-2 mb-3">
          <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
              <label class="form-label form-label-sm mb-1">Perito</label>
              <select class="form-select form-select-sm" id="csf_perito"></select>
            </div>
            <div class="col-12 col-lg-3">
              <label class="form-label form-label-sm mb-1">Escenario</label>
              <select class="form-select form-select-sm" id="csf_escenario">
                <option value="N" selected>Neutral (N) — unico escenario</option>
              </select>
            </div>
            <div class="col-12 col-lg-3">
              <label class="form-label form-label-sm mb-1">Afectacion</label>
              <select class="form-select form-select-sm" id="csf_afectacion"></select>
            </div>
            <div class="col-12 col-lg-3">
              <label class="form-label form-label-sm mb-1">Factor padre</label>
              <select class="form-select form-select-sm" id="csf_padre"></select>
            </div>
          </div>
        </div>
        <div class="cf-status-strip mb-3">
          <div class="cf-status-card">
            <div class="label">Estado actual</div>
            <div id="csf_estado" class="value text-secondary"></div>
            <div id="csf_ruta_estado" class="small mt-1"></div>
          </div>
          <div class="cf-progress-card" id="csf_progress_wrap">
            <div id="csf_progress_text" class="small text-success fw-semibold mb-2">Guardadas 0/0 combinaciones</div>
            <div class="progress" style="height:10px;">
              <div id="csf_progress_bar" class="progress-bar bg-success" role="progressbar" style="width:0%" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
            </div>
          </div>
        </div>
        <div id="csf_save_estado" class="small mb-2 text-secondary" style="display:none;"></div>
        <div class="d-flex gap-2 flex-wrap mb-3" id="csf_subtabs">
          <button type="button" class="btn btn-primary btn-sm" id="csf_view_matrix"><i class="bi bi-grid-3x3-gap"></i> Matriz</button>
          <button type="button" class="btn btn-outline-primary btn-sm" id="csf_view_resumen"><i class="bi bi-table"></i> Resumen por perito</button>
        </div>
        <div id="csf_panel_matrix">
          <div id="csf_quick_context" class="d-none">
            <select id="csf_quick_perito"></select>
            <select id="csf_quick_escenario">
              <option value="N" selected>Neutral (N)</option>
            </select>
            <input type="text" id="csf_quick_factor" readonly>
            <div id="csf_quick_msg"></div>
          </div>
          <div class="cf-main-grid">
            <div class="cf-main-panel">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <div class="cf-section-title mb-0"><i class="bi bi-diagram-3"></i> Comparaciones pareadas</div>
                <div class="text-end">
                  <div id="csf_save_estado_inline" class="small text-secondary"></div>
                  <div id="csf_matrix_status" class="small text-secondary"></div>
                </div>
              </div>
              <div id="csf_factor_help_wrap" class="mb-2"></div>
              <div id="csf_estado_inline" class="alert alert-secondary py-2 px-3 mb-2 small" role="status">
                <strong>Estado actual</strong> | Selecciona perito, afectacion y factor padre.
              </div>
              <div id="csf_matrix_wrap" class="table-responsive"></div>
              <div class="cf-actions d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-outline-primary btn-sm" id="csf_btn_quality"><i class="bi bi-activity"></i> Ver control de calidad</button>
                <button type="button" class="btn btn-success btn-sm" id="csf_btn_save_next" disabled><i class="bi bi-arrow-right-circle"></i> Guardar y continuar</button>
                <button type="button" class="btn btn-outline-success btn-sm" id="csf_btn_save"><i class="bi bi-save"></i> Guardar actual</button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="csf_btn_reset_current"><i class="bi bi-x-circle"></i> Limpiar matriz actual</button>
              </div>
            </div>
          </div>
          <div class="d-none" aria-hidden="true">
            <div id="csf_weights_wrap"></div>
            <div id="csf_metrics_wrap"></div>
          </div>
        </div>
        <div id="csf_panel_resumen" style="display:none;">
          <div class="border rounded-3 p-2 mb-3">
            <h6 class="mb-2">Resumen por Perito (Sub Factores)</h6>
            <div id="csf_resumen_peritos" class="table-responsive"></div>
          </div>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_resumen_factores" style="display:none;">
      <div class="card-body">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Resumen Factores</h5>
        <p class="text-secondary small">Lectura principal de los factores en el unico escenario Neutral.</p>
        <div id="rc_estado" class="small mb-2 text-secondary"></div>
        <div id="rc_teoria_wrap" class="mb-3"></div>
        <div id="rc_table_wrap" class="table-responsive"></div>
        <div id="rc_factor_trace_wrap" class="mt-3"></div>
        <div class="alert alert-info border-info small mt-3 mb-0">
          <div class="fw-semibold mb-2"><i class="bi bi-info-circle-fill"></i> Lectura metodologica del Resumen de Factores</div>
          <p class="mb-1"><strong>De donde salen los datos:</strong> cada consultor diligencia en 7.2 una matriz Neutral NxN de comparaciones pareadas entre los factores activos. De cada matriz se obtiene el vector de prioridades individual. Los vectores del panel se consolidan mediante media geometrica por factor y luego se normalizan para que la suma sea 100%.</p>
          <p class="mb-1"><strong>Que es el peso AHP (w):</strong> es la prioridad relativa de cada factor dentro del escenario. Suma 100% (1.0). Indica cuanto pesa ese factor en la decision final del perito.</p>
          <p class="mb-1"><strong>Que es lambda max (&lambda;max):</strong> es el valor propio principal de la matriz de comparaciones. En una matriz perfectamente consistente, &lambda;max = n (dimension). Si &lambda;max > n, hay inconsistencia (normal en juicios humanos reales).</p>
          <p class="mb-1"><strong>Que es CI:</strong> Indice de Consistencia = (&lambda;max - n) / (n - 1). Mientras mas cercano a 0, mas consistentes son los juicios del perito.</p>
          <p class="mb-1"><strong>Que es RI:</strong> Indice Aleatorio de Saaty, valor de referencia tabulado segun el tamano de la matriz. Sirve como base para calcular CR.</p>
          <p class="mb-1"><strong>Que es CR (Razon de Consistencia):</strong> CR = CI / RI. Es el indicador principal de calidad. Si CR &le; 0.10 (10%), la matriz es aceptable. Si CR &gt; 0.10, debe revisar las comparaciones extremas (valores 7, 8, 9 o sus reciprocos).</p>
          <p class="mb-0"><strong>Escenario Neutral (N):</strong> es el unico escenario permitido. Siempre procede de matrices Neutral diligenciadas directamente por los consultores; nunca se deriva de escenarios alternos ni de promedios sustitutos.</p>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_consolidado_factores" style="display:none;">
      <div class="card-body">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Consolidado de Factores</h5>
        <p class="text-secondary small">Cuadro consolidado Neutral y explicacion de su origen matematico y documental.</p>
        <div id="rcf_estado" class="small mb-2 text-secondary"></div>
        <div id="rcf_table_wrap" class="table-responsive"></div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_resumen_subfactores" style="display:none;">
      <div class="card-body">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Resumen Subfactores</h5>
        <p class="text-secondary small">Lectura Neutral de subfactores por factor, con trazabilidad de las matrices de cada consultor.</p>
        <div id="rsf_estado" class="small mb-2 text-secondary"></div>
        <div id="rsf_teoria_wrap" class="mb-3"></div>
        <div id="rsf_accordion_wrap" class="mb-3"></div>
        <div id="rsf_table_wrap" class="table-responsive"></div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_consolidado_subfactores" style="display:none;">
      <div class="card-body">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Consolidados Subfactores</h5>
        <p class="text-secondary small">Cuadro consolidado de subfactores y lectura puntual para apoyar la decision antes de integrar el valor final.</p>
        <div id="rsc_estado" class="small mb-2 text-secondary"></div>
        <div id="rsc_table_wrap" class="table-responsive"></div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_cal_final" style="display:none;">
      <div class="card-body">
        <div id="posesion_v2_escala_root"></div>
        <div class="d-none" aria-hidden="true" data-posesion-legacy="escala">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Calificacion Final</h5>
        <p class="text-secondary small">Promedio ponderado final derivado del resumen Neutral.</p>
        <div class="alert alert-light border mb-3 small">
          La seleccion del escenario adoptado y del avalúo urbano de referencia para el informe final se realiza en <strong>Intensidad Afectacion</strong>, donde tambien se genera el texto editable y la exportacion.
        </div>
        <div id="cfinal_estado" class="small mb-2 text-secondary"></div>
        <div class="accordion" id="cfinal_main_accordion">
          <div class="accordion-item">
            <h2 class="accordion-header" id="cfinal_resultado_head">
              <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cfinal_resultado_body" aria-expanded="true" aria-controls="cfinal_resultado_body">
                <span class="fw-semibold me-2"><i class="bi bi-clipboard-check"></i> Resultado final</span>
                <span class="badge text-bg-primary">Componente Neutral (N)</span>
              </button>
            </h2>
            <div id="cfinal_resultado_body" class="accordion-collapse collapse show" aria-labelledby="cfinal_resultado_head" data-bs-parent="#cfinal_main_accordion">
              <div class="accordion-body">
                <div id="cfinal_table_wrap" class="table-responsive"></div>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cfinal_metodologia_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfinal_metodologia_body" aria-expanded="false" aria-controls="cfinal_metodologia_body">
                <span class="fw-semibold me-2"><i class="bi bi-mortarboard"></i> Nota metodologica y robustez</span>
              </button>
            </h2>
            <div id="cfinal_metodologia_body" class="accordion-collapse collapse" aria-labelledby="cfinal_metodologia_head" data-bs-parent="#cfinal_main_accordion">
              <div class="accordion-body">
                <div id="cfinal_metodologia_wrap"></div>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cfinal_integracion_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfinal_integracion_body" aria-expanded="false" aria-controls="cfinal_integracion_body">
                <span class="fw-semibold me-2"><i class="bi bi-diagram-3"></i> Integracion Factor + Subfactores</span>
              </button>
            </h2>
            <div id="cfinal_integracion_body" class="accordion-collapse collapse" aria-labelledby="cfinal_integracion_head" data-bs-parent="#cfinal_main_accordion">
              <div class="accordion-body">
                <div id="cfinal_integracion_wrap"></div>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cfinal_lectura_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfinal_lectura_body" aria-expanded="false" aria-controls="cfinal_lectura_body">
                <span class="fw-semibold me-2"><i class="bi bi-bookmark-check"></i> Lectura integral de la calificacion final</span>
              </button>
            </h2>
            <div id="cfinal_lectura_body" class="accordion-collapse collapse" aria-labelledby="cfinal_lectura_head" data-bs-parent="#cfinal_main_accordion">
              <div class="accordion-body">
                <div id="cfinal_lectura_wrap"></div>
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h2 class="accordion-header" id="cfinal_orientacion_head">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cfinal_orientacion_body" aria-expanded="false" aria-controls="cfinal_orientacion_body">
                <span class="fw-semibold me-2"><i class="bi bi-compass"></i> Orientacion tecnica al analista</span>
              </button>
            </h2>
            <div id="cfinal_orientacion_body" class="accordion-collapse collapse" aria-labelledby="cfinal_orientacion_head" data-bs-parent="#cfinal_main_accordion">
              <div class="accordion-body">
                <div id="cfinal_orientacion_wrap"></div>
              </div>
            </div>
          </div>
        </div>
        <div class="alert alert-light border mt-3 mb-0 small">
          La emision del informe editable, su guardado y su exportacion a Word se realizan desde <strong>Intensidad Afectacion</strong>, porque en esa etapa ya se consolida el porcentaje final y el valor monetario de la posesion.
        </div>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_afectacion" style="display:none;">
      <div class="card-body">
        <div id="posesion_v2_calificacion_root"></div>
        <div class="d-none" aria-hidden="true" data-posesion-legacy="calificacion">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Afectacion</h5>
        <p class="text-secondary small">Operacion del valor de la afectacion sobre el avalúo urbano de referencia, usando el porcentaje final AHP + intensidad.</p>
        <div class="alert alert-light border mb-3 small">
          La seleccion del avalúo urbano de referencia, el escenario adoptado y la emision del informe final se concentran en <strong>Intensidad Afectacion</strong>. Esta pestaña conserva solo la lectura operativa intermedia del valor de afectacion.
        </div>
        <div class="border rounded-3 p-3 mb-3 bg-light">
          <h6 class="mb-2">Valor comercial del inmueble</h6>
          <div class="small text-secondary mb-3">Selecciona el avalúo urbano de referencia o digita manualmente el valor comercial del inmueble. Este valor alimenta todas las operaciones monetarias de 9.2 y 9.3.</div>
          <div class="row g-2">
            <div class="col-12 col-lg-8">
              <label class="form-label form-label-sm">Avalúo urbano de referencia</label>
              <select class="form-select form-select-sm" id="afec_avaluo_sel">
                <option value="">Seleccione avalúo...</option>
                <?php foreach ($vcAvaluosUrbanos as $item): ?>
                  <?php
                  $clave = trim((string)($item['clave'] ?? ''));
                  $lbl = trim((string)($item['label'] ?? $clave));
                  if ($clave === '') {
                    continue;
                  }
                  ?>
                  <option value="<?= e($clave) ?>"><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-lg-4">
              <label class="form-label form-label-sm">Vr. del inmueble (manual)</label>
              <input type="text" class="form-control form-control-sm" id="afec_valor_base" placeholder="Digite manualmente el valor del inmueble">
            </div>
          </div>
        </div>
        <div id="afec_estado" class="small mb-2 text-secondary"></div>
        <div id="afec_tabs_wrap" class="mb-3"></div>
        <div id="afec_table_wrap"></div>
        </div>
      </div>
    </div>
    <div class="card border-0 shadow-sm mt-3 vc-pane" data-pane="tab_comparables_ratio" style="display:none;">
      <div class="card-body">
        <div id="posesion_v2_resultado_root"></div>
        <div class="d-none" aria-hidden="true" data-posesion-legacy="resultado">
        <?= $vcBannerAvaluo ?>
        <h5 class="mb-2">Segunda Capa: Intensidad de Afectación</h5>
        <p class="text-secondary small">Esta capa convierte la estructura AHP en porcentaje económico de afectación. No usa comparables: usa los aportes globales de subfactores y un rango técnico de intensidad entre 0.00 y 1.00.</p>
        <div class="alert alert-info small" role="alert">
          <strong>Lectura académica:</strong> el AHP calcula el peso relativo de cada factor/subfactor. La intensidad no recalcula el AHP; solo responde qué tan fuerte se materializa ese subfactor en el caso concreto. Puede usarse cualquier valor entre <code>0.00</code> y <code>1.00</code>: 0 no incide, 0.50 incide moderadamente, 0.75 incide severamente y 1.00 incide de forma crítica.
        </div>
        <div class="table-responsive mb-3">
          <table class="table table-sm table-bordered align-middle mb-0">
            <thead>
              <tr>
                <th style="width:120px">Valor</th>
                <th>Nivel</th>
                <th>Interpretación pericial</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><code>0.00</code></td>
                <td>Sin afectación</td>
                <td>El subfactor existe como criterio, pero no se materializa económicamente en el caso.</td>
              </tr>
              <tr>
                <td><code>0.25</code></td>
                <td>Leve</td>
                <td>Hay incidencia menor o débilmente probada.</td>
              </tr>
              <tr>
                <td><code>0.50</code></td>
                <td>Moderada</td>
                <td>La incidencia es verificable y relevante, pero no dominante.</td>
              </tr>
              <tr>
                <td><code>0.75</code></td>
                <td>Severa</td>
                <td>El subfactor afecta de manera fuerte el valor del derecho analizado.</td>
              </tr>
              <tr>
                <td><code>1.00</code></td>
                <td>Crítica</td>
                <td>La incidencia es plena o determinante dentro de la conclusión pericial.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="border rounded-3 p-3 mb-3 bg-light">
          <h6 class="mb-2">Decision final del perito</h6>
          <div class="small text-secondary mb-3">Aqui defines el avalúo urbano que servira como base monetaria y revisas la liquidacion final bajo el escenario adoptado por el perito.</div>
          <div class="row g-2">
            <div class="col-12 col-lg-4">
              <label class="form-label form-label-sm">Escenario adoptado para la liquidacion final</label>
              <select class="form-select form-select-sm" id="cfinal_escenario_entregable">
                <option value="N" selected>Neutral (N) — unico escenario</option>
              </select>
            </div>
            <div class="col-12 col-lg-8">
              <label class="form-label form-label-sm">Avalúo urbano de referencia</label>
              <select class="form-select form-select-sm" id="cfinal_expediente_fuente">
                <option value="">Seleccione avalúo...</option>
                <?php foreach ($vcAvaluosUrbanos as $item): ?>
                  <?php
                  $clave = trim((string)($item['clave'] ?? ''));
                  $lbl = trim((string)($item['label'] ?? $clave));
                  if ($clave === '') {
                    continue;
                  }
                  ?>
                  <option value="<?= e($clave) ?>"><?= e($lbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 col-lg-2">
              <label class="form-label form-label-sm">Vr. del inmueble (automatico desde 9.2)</label>
              <input type="text" class="form-control form-control-sm" id="cfinal_valor_inmueble_legacy" readonly style="background-color:#f1f5f9;cursor:not-allowed" placeholder="Valor disponible unicamente en la memoria tecnica vigente">
            </div>
          </div>
        </div>
        <div id="comp_estado" class="small mb-2 text-secondary"></div>
        <div id="comp_tabs_wrap" class="mb-3"></div>
        <div id="comp_table_wrap"></div>
        <div class="mt-4">
          <h6 class="mb-2">Informe editable para el juzgado</h6>
          <p class="text-secondary small mb-2">El texto siguiente toma como referencia el escenario adoptado por el perito para la conclusion monetaria final.</p>
          <div id="comp_doc_estado" class="small mb-2 text-secondary"></div>
          <textarea id="cfinal_texto_entregable" class="form-control form-control-sm" rows="16" style="min-height:360px;"></textarea>
          <div class="d-flex gap-2 flex-wrap mt-2">
            <button type="button" class="btn btn-success btn-sm" id="cfinal_btn_guardar">Guardar entregable editado</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="cfinal_btn_recargar_base">Recargar texto base</button>
            <button type="button" class="btn btn-outline-primary btn-sm" id="cfinal_btn_export_word">Exportar borrador a Word</button>
          </div>
        </div>
        </div>
      </div>
    </div>
  </div>
</section>

<input type="hidden" id="vc_calificaciones_saved_json" value="<?= e(jsonEncodeSafe($vcCalifSaved ?? [])) ?>">
<input type="hidden" id="vc_subf_calificaciones_saved_json" value="<?= e(jsonEncodeSafe($vcSubfCalifSaved ?? [])) ?>">

<script>
  (function() {
    let toastContainer = null;
    const ensureToastContainer = () => {
      if (toastContainer) return toastContainer;
      toastContainer = document.createElement('div');
      toastContainer.id = 'vc-toast-container';
      toastContainer.style.cssText = 'position:fixed;top:20px;right:20px;z-index:99999;display:flex;flex-direction:column;gap:10px;max-width:400px;';
      document.body.appendChild(toastContainer);
      return toastContainer;
    };
    const mostrarNotificacion = (titulo, mensaje, tipo = 'info') => {
      const cont = ensureToastContainer();
      const colores = {
        success: {
          bg: '#198754',
          icon: 'check-circle-fill'
        },
        error: {
          bg: '#dc3545',
          icon: 'x-circle-fill'
        },
        warning: {
          bg: '#ffc107',
          icon: 'exclamation-triangle-fill'
        },
        info: {
          bg: '#0dcaf0',
          icon: 'info-circle-fill'
        }
      };
      const cfg = colores[tipo] || colores.info;
      const toast = document.createElement('div');
      toast.style.cssText = 'background:' + cfg.bg + ';color:#fff;padding:14px 18px;border-radius:8px;box-shadow:0 4px 12px rgba(0,0,0,.15);display:flex;align-items:flex-start;gap:10px;animation:slideIn .3s ease-out;min-width:280px;';
      toast.innerHTML = '<div style="flex:0 0 24px;font-size:18px"><i class="bi bi-' + cfg.icon + '"></i></div><div style="flex:1"><div style="font-weight:700;margin-bottom:2px">' + esc(titulo) + '</div><div style="font-size:.9rem;opacity:.95">' + esc(mensaje) + '</div></div><button type="button" style="background:transparent;border:none;color:#fff;font-size:18px;cursor:pointer;line-height:1;padding:0 4px" onclick="this.parentElement.remove()">×</button>';
      cont.appendChild(toast);
      setTimeout(() => {
        toast.style.transition = 'opacity .3s, transform .3s';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        setTimeout(() => toast.remove(), 300);
      }, 4500);
    };
    let vcSuppressVarsAutoSave = false;

    function replaceObjectContents(target, source) {
      if (!target || typeof target !== 'object') return;
      Object.keys(target).forEach((k) => {
        delete target[k];
      });
      if (!source || typeof source !== 'object') return;
      Object.keys(source).forEach((k) => {
        target[k] = Array.isArray(source[k]) ? source[k] : [];
      });
    }

    function clearVcLocalStores() {
      try {
        ['vc_cf_matrices_v1', 'vc_cf_saved_results_v1', 'vc_cf_touched_pairs_v1',
          'vc_csf_matrices_v1', 'vc_csf_saved_results_v1', 'vc_csf_touched_pairs_v1',
          'vc_cf_locked_escenario_v1', 'vc_cf_phases_completed_v1'
        ].forEach((k) => {
          try {
            localStorage.removeItem(k);
          } catch (e) {}
        });
      } catch (e) {}
    }

    const recargarDatosServidor = async () => {
      try {
        const resp = await fetch(window.location.pathname + '?ruta=valuatoria-avaluo-posesion&_ts=' + Date.now(), {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'text/html'
          },
          credentials: 'same-origin',
          cache: 'no-store'
        });
        const html = await resp.text();
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        let posesionV2FreshConfig = null;
        const newPosesionV2Config = doc.getElementById('posesion_v2_config_json');
        if (newPosesionV2Config) {
          try {
            posesionV2FreshConfig = JSON.parse(newPosesionV2Config.textContent || '{}') || {};
            window.PosesionAHPV2Config = posesionV2FreshConfig;
          } catch (e) {
            posesionV2FreshConfig = null;
          }
        }
        const newAvaluosList = doc.getElementById('vc7_avaluo_referencia');
        if (newAvaluosList && avaluoRefSel) {
          avaluoRefSel.innerHTML = newAvaluosList.innerHTML;
          const sel = String(newAvaluosList.getAttribute('data-selected') || newAvaluosList.value || '');
          avaluoRefSel.value = sel;
          avaluoRefSel.setAttribute('data-selected', sel);
          avaluoActivoCargado = sel;
        }
        const newVarHidden = doc.getElementById('vc_variables_por_afectacion_json');
        if (newVarHidden && hidden) {
          hidden.value = newVarHidden.value;
          try {
            const parsed = JSON.parse(newVarHidden.value);
            replaceObjectContents(byAfect, parsed);
            currentKey = String(sel?.value || currentKey || (afectaciones[0]?.clave || ''));
            if (!byAfect[currentKey]) byAfect[currentKey] = [];
            rows = Array.isArray(byAfect[currentKey]) ? byAfect[currentKey] : [];
            hidden.dispatchEvent(new Event('change', {
              bubbles: true
            }));
          } catch (e) {}
        }
        const newSubHidden = doc.getElementById('vc_subfactores_por_afectacion_json');
        if (newSubHidden && sfHidden) {
          sfHidden.value = newSubHidden.value;
          try {
            const parsedSub = JSON.parse(newSubHidden.value);
            replaceObjectContents(subByAfect, parsedSub);
            sfCurrentAfect = currentKey;
            sfRenderPadres();
            sfRenderTabs();
            sfRender();
            sfHidden.dispatchEvent(new Event('change', {
              bubbles: true
            }));
          } catch (e) {}
        }
        const newCalifHidden = doc.getElementById('vc_calificaciones_saved_json');
        const califHidden = document.getElementById('vc_calificaciones_saved_json');
        if (newCalifHidden && califHidden) {
          califHidden.value = newCalifHidden.value;
          try {
            const parsedCalif = JSON.parse(newCalifHidden.value || '{}') || {};
            if (typeof window.vcReplaceFactorCalificaciones === 'function') {
              window.vcReplaceFactorCalificaciones(parsedCalif);
            }
          } catch (e) {}
        }
        const newSubfCalifHidden = doc.getElementById('vc_subf_calificaciones_saved_json');
        const subfCalifHidden = document.getElementById('vc_subf_calificaciones_saved_json');
        if (newSubfCalifHidden && subfCalifHidden) {
          subfCalifHidden.value = newSubfCalifHidden.value;
          try {
            const parsedSubfCalif = JSON.parse(newSubfCalifHidden.value || '{}') || {};
            if (typeof window.vcReplaceSubfactorCalificaciones === 'function') {
              window.vcReplaceSubfactorCalificaciones(parsedSubfCalif);
            }
          } catch (e) {}
        }
        const newRefMsg = doc.getElementById('vc7_avaluo_referencia_msg');
        if (newRefMsg && avaluoRefMsg) {
          avaluoRefMsg.innerHTML = newRefMsg.innerHTML;
          avaluoRefMsg.className = newRefMsg.className;
        }
        if (typeof sel !== 'undefined' && sel && sel.value !== currentKey) {
          sel.value = currentKey;
          sel.dispatchEvent(new Event('change', {
            bubbles: true
          }));
        } else {
          render();
        }
        if (typeof window.vcRenderAll === 'function') {
          window.vcRenderAll();
        }
        if (typeof actualizarBotonesSeleccion === 'function') {
          actualizarBotonesSeleccion();
        }
        if (typeof syncAvaluoHiddenRefs === 'function') {
          syncAvaluoHiddenRefs();
        }
        if (typeof window.vcMarkCurrentVarsAsSynced === 'function') {
          window.vcMarkCurrentVarsAsSynced();
        }
        if (typeof window.vcBannerUpdate === 'function') {
          window.vcBannerUpdate();
        }
        if (posesionV2FreshConfig && typeof window.PosesionAHPV2Refresh === 'function') {
          window.PosesionAHPV2Refresh(posesionV2FreshConfig);
        }
      } catch (e) {
        window.location.reload();
      }
    };

    const afectaciones = <?= jsonEncodeSafe(array_values($vcAfectaciones)) ?>;
    const seedMap = <?= jsonEncodeSafe($vcVariablesPorAfectacion) ?>;
    const seedSubMap = <?= jsonEncodeSafe($vcSubfactoresPorAfectacion) ?>;
    const tbody = document.getElementById('vc_var_list');
    const hidden = document.getElementById('vc_variables_por_afectacion_json');
    const btnAdd = document.getElementById('vc_add_var');
    const btnDel = document.getElementById('vc_del_var');
    const form = document.getElementById('vcVariablesForm');
    const hiddenAvaluoRef = document.getElementById('vc_avaluo_referencia_actual');
    const sel = document.getElementById('vc_afectacion_sel');
    const estadoRegla = document.getElementById('vc_estado_regla');
    const sinVariables = document.getElementById('vc_sin_variables');
    const avaluoRefSel = document.getElementById('vc7_avaluo_referencia');
    const avaluoRefMsg = document.getElementById('vc7_avaluo_referencia_msg');
    const avaluoRefBtnRefresh = document.getElementById('vc7_avaluo_refrescar');
    const csrfTokenInput = form?.querySelector('input[name="csrf_token"]') || document.querySelector('input[name="csrf_token"]');
    const csrfToken = csrfTokenInput ? csrfTokenInput.value : '';
    const avaluoRefSetUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-set-avaluo-referencia';
    })();

    const setAvaluoRefMsg = (state, text) => {
      if (!avaluoRefMsg) return;
      const cls = state === 'ok' ? 'text-success' : (state === 'warn' ? 'text-warning' : (state === 'err' ? 'text-danger' : 'text-secondary'));
      const icon = state === 'ok' ? 'bi-check-circle-fill' : (state === 'warn' ? 'bi-exclamation-triangle-fill' : (state === 'err' ? 'bi-x-circle-fill' : 'bi-info-circle'));
      avaluoRefMsg.className = 'small mt-2 ' + cls;
      avaluoRefMsg.innerHTML = '<i class="bi ' + icon + '"></i> ' + text;
    };
    let avaluoActivoCargado = String(avaluoRefSel?.getAttribute('data-selected') || avaluoRefSel?.value || '').trim();
    const syncAvaluoHiddenRefs = () => {
      const clave = String(avaluoActivoCargado || '').trim();
      if (hiddenAvaluoRef) hiddenAvaluoRef.value = clave;
      const sfHiddenAvaluo = document.getElementById('vc_sf_avaluo_referencia_actual');
      if (sfHiddenAvaluo) sfHiddenAvaluo.value = clave;
    };
    syncAvaluoHiddenRefs();

    if (avaluoRefSel) {
      const init = String(avaluoRefSel.value || '').trim();
      if (init === '') {
        setAvaluoRefMsg('warn', '<strong>Sin encargo activo:</strong> vaya al numeral 6.1, cree o seleccione el avaluo y pulse Cargar seleccionado. No se guardaran matrices sin una clave de expediente.');
      } else {
        const opt = avaluoRefSel.options[avaluoRefSel.selectedIndex];
        const label = opt ? opt.textContent.trim() : init;
        setAvaluoRefMsg('ok', '<strong>Avaluo vinculado:</strong> ' + label + '. Los cambios de este modulo (7.1 a 7.4) quedaran amarrados a este expediente.');
      }
      if (typeof window.vcChecklistRender === 'function') {
        setTimeout(() => {
          window.vcChecklistRender();
        }, 0);
      }

      window.vcCargarAvaluoSeleccionado = async () => {
        const clave = String(avaluoRefSel.value || '').trim();
        if (typeof window.vcFlushVarAutoSave === 'function') {
          await window.vcFlushVarAutoSave();
        }
        avaluoRefSel.disabled = true;
        setAvaluoRefMsg('', clave === '' ? 'Desvinculando encargo...' : 'Cargando avaluo seleccionado...');
        try {
          const fd = new FormData();
          fd.append('avaluo_referencia', clave);
          fd.append('csrf_token', csrfToken);
          const resp = await fetch(avaluoRefSetUrl, {
            method: 'POST',
            body: fd,
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json'
            },
            credentials: 'same-origin'
          });
          const data = await resp.json().catch(() => ({}));
          if (resp.ok && data.ok) {
            avaluoActivoCargado = String(data.clave || clave);
            if (avaluoRefSel && data.clave) {
              setSelectValueSafe(avaluoRefSel, String(data.clave));
            }
            syncAvaluoHiddenRefs();
            if (typeof window.vcBannerUpdate === 'function') {
              window.vcBannerUpdate();
            }
            if (clave === '') {
              setAvaluoRefMsg('warn', '<strong>Sin encargo activo:</strong> seleccione uno en el numeral 6.1 antes de continuar.');
            } else {
              setAvaluoRefMsg('ok', '<strong>Avaluo cargado:</strong> ' + (data.label || clave) + '. Variables y subfactores actualizados.');
            }
            const cfinal = document.getElementById('cfinal_expediente_fuente');
            if (cfinal) cfinal.value = clave;
            avaluoRefSel.disabled = false;
            await recargarDatosServidor();
            mostrarNotificacion(
              clave === '' ? 'Modo prueba activado' : 'Avaluo cargado',
              clave === '' ? 'Los cambios no quedaran asociados a ningun expediente.' : 'Avaluo ' + (data.label || clave) + ' cargado correctamente.',
              clave === '' ? 'warning' : 'success'
            );
          } else {
            setAvaluoRefMsg('err', (data && data.mensaje) ? data.mensaje : 'No fue posible cargar el avaluo.');
            avaluoRefSel.value = avaluoActivoCargado;
            avaluoRefSel.disabled = false;
            mostrarNotificacion('Error', 'No fue posible cargar el avaluo.', 'error');
          }
        } catch (e) {
          setAvaluoRefMsg('err', 'Error de red al cargar el avaluo.');
          avaluoRefSel.value = avaluoActivoCargado;
          avaluoRefSel.disabled = false;
          mostrarNotificacion('Error de red', 'No se pudo conectar con el servidor.', 'error');
        }
      };

      avaluoRefSel.addEventListener('change', () => {
        const clave = String(avaluoRefSel.value || '').trim();
        if (clave === avaluoActivoCargado) {
          return;
        }
        if (clave === '') {
          setAvaluoRefMsg('warn', '<strong>Modo prueba seleccionado:</strong> presiona "Cargar seleccionado" para desvincular el avaluo activo.');
        } else {
          const opt = avaluoRefSel.options[avaluoRefSel.selectedIndex];
          const label = opt ? opt.textContent.trim() : clave;
          setAvaluoRefMsg('warn', '<strong>Avaluo seleccionado sin cargar:</strong> ' + label + '. Presiona "Cargar seleccionado" para traer sus variables y subfactores.');
        }
      });
    }

    if (avaluoRefBtnRefresh) {
      avaluoRefBtnRefresh.addEventListener('click', async () => {
        avaluoRefBtnRefresh.disabled = true;
        mostrarNotificacion('Refrescando', 'Actualizando lista de avaluos...', 'info');
        await recargarDatosServidor();
        avaluoRefBtnRefresh.disabled = false;
        mostrarNotificacion('Lista actualizada', 'La lista de avaluos se ha refrescado.', 'success');
      });
    }

    const avaluoCrearToggle = document.getElementById('vc7_avaluo_crear_toggle');
    const avaluoCrearBox = document.getElementById('vc7_avaluo_crear_box');
    const avaluoCrearClose = document.getElementById('vc7_avaluo_crear_close');
    const avaluoBuscarToggle = document.getElementById('vc7_avaluo_buscar_toggle');
    const avaluoBuscarBox = document.getElementById('vc7_avaluo_buscar_box');
    const avaluoBuscarClose = document.getElementById('vc7_avaluo_buscar_close');
    const avaluoLimpiarLocales = document.getElementById('vc7_avaluo_limpiar_locales');
    const avaluoDesvincular = document.getElementById('vc7_avaluo_desvincular');
    const avaluoCrearEstado = document.getElementById('vc_avaluo_crear_estado');

    const avaluoNombre = document.getElementById('vc_avaluo_nombre');
    const avaluoConsecutivo = document.getElementById('vc_avaluo_consecutivo');
    const avaluoSolicitante = document.getElementById('vc_avaluo_solicitante');
    const avaluoDestinatario = document.getElementById('vc_avaluo_destinatario');
    const avaluoTipo = document.getElementById('vc_avaluo_tipo');
    const avaluoTipoDerecho = document.getElementById('vc_avaluo_tipo_derecho');
    const avaluoFinalidad = document.getElementById('vc_avaluo_finalidad');
    const avaluoJuzgado = document.getElementById('vc_avaluo_juzgado');
    const avaluoProceso = document.getElementById('vc_avaluo_proceso');
    const avaluoRadicacion = document.getElementById('vc_avaluo_radicacion');
    const avaluoDemandante = document.getElementById('vc_avaluo_demandante');
    const avaluoDemandado = document.getElementById('vc_avaluo_demandado');
    const avaluoBtnCrear = document.getElementById('vc_avaluo_btn_crear');
    const avaluoBtnLimpiarForm = document.getElementById('vc_avaluo_btn_limpiar_form');
    const avaluoFormTitulo = document.getElementById('vc_avaluo_form_titulo');
    let avaluoEditandoClave = '';

    const avaluoBuscarInput = document.getElementById('vc_avaluo_buscar_input');
    const avaluoBtnBuscar = document.getElementById('vc_avaluo_btn_buscar');
    const avaluoBuscarResultados = document.getElementById('vc_avaluo_buscar_resultados');
    const avaluoCargarSel = document.getElementById('vc7_avaluo_cargar_sel');
    const avaluoEditarSel = document.getElementById('vc7_avaluo_editar_sel');
    const avaluoEliminarSel = document.getElementById('vc7_avaluo_eliminar_sel');
    const avaluosDisponiblesSeed = <?= jsonEncodeSafe(array_values($vcAvaluosUrbanos ?? [])) ?>;

    const crearAvaluoUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-crear-avaluo-rapido';
    })();
    const buscarAvaluoUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-buscar-avaluo';
    })();
    const actualizarAvaluoUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-actualizar-avaluo';
    })();
    const eliminarAvaluoUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-eliminar-avaluo';
    })();

    const toggleBox = (box, btn, show) => {
      if (!box) return;
      if (show === true) box.style.display = '';
      else if (show === false) box.style.display = 'none';
      else box.style.display = (box.style.display === 'none' ? '' : 'none');
    };

    const setSelectValueSafe = (selectEl, value) => {
      if (!selectEl) return;
      const val = String(value || '').trim();
      if (val !== '' && !Array.from(selectEl.options || []).some(o => String(o.value) === val)) {
        const opt = document.createElement('option');
        opt.value = val;
        opt.textContent = val;
        selectEl.appendChild(opt);
      }
      selectEl.value = val;
    };

    const getAvaluoSeleccionadoClave = () => String(avaluoRefSel?.value || '').trim();
    const getAvaluoSeedByClave = (clave) => {
      const key = String(clave || '').trim();
      if (!key) return null;
      return (Array.isArray(avaluosDisponiblesSeed) ? avaluosDisponiblesSeed : []).find(r => String(r?.clave || '') === key) || null;
    };
    const actualizarBotonesSeleccion = () => {
      const has = getAvaluoSeleccionadoClave() !== '';
      [avaluoCargarSel, avaluoEditarSel, avaluoEliminarSel, avaluoDesvincular].forEach((btn) => {
        if (btn) btn.disabled = !has;
      });
    };
    const cargarAvaluoSeleccionado = () => {
      const clave = getAvaluoSeleccionadoClave();
      if (!clave || !avaluoRefSel) {
        setAvaluoRefMsg('warn', 'Selecciona un avaluo antes de cargar.');
        return;
      }
      if (typeof window.vcCargarAvaluoSeleccionado === 'function') {
        window.vcCargarAvaluoSeleccionado();
      }
    };
    const editarAvaluoSeleccionado = () => {
      const clave = getAvaluoSeleccionadoClave();
      if (!clave) {
        setAvaluoRefMsg('warn', 'Selecciona un avaluo antes de editar.');
        return;
      }
      const r = getAvaluoSeedByClave(clave) || {};
      avaluoEditandoClave = clave;
      if (avaluoFormTitulo) avaluoFormTitulo.innerHTML = '<i class="bi bi-pencil-square"></i> Editar avaluo ' + esc(clave);
      if (avaluoBtnCrear) avaluoBtnCrear.innerHTML = '<i class="bi bi-save"></i> Guardar cambios';
      if (avaluoNombre) avaluoNombre.value = String(r.nombre_avaluo || '');
      if (avaluoConsecutivo) avaluoConsecutivo.value = String(r.consecutivo || '');
      if (avaluoSolicitante) avaluoSolicitante.value = String(r.solicitante || '');
      if (avaluoDestinatario) avaluoDestinatario.value = String(r.destinatario || '');
      setSelectValueSafe(avaluoTipo, String(r.tipo_avaluo || ''));
      setSelectValueSafe(avaluoTipoDerecho, String(r.tipo_derecho || 'Posesion') || 'Posesion');
      if (avaluoFinalidad) avaluoFinalidad.value = String(r.finalidad || '');
      if (avaluoJuzgado) avaluoJuzgado.value = String(r.juzgado || '');
      if (avaluoProceso) avaluoProceso.value = String(r.proceso || '');
      if (avaluoRadicacion) avaluoRadicacion.value = String(r.radicacion || '');
      if (avaluoDemandante) avaluoDemandante.value = String(r.demandante || '');
      if (avaluoDemandado) avaluoDemandado.value = String(r.demandado || '');
      if (avaluoCrearBox) avaluoCrearBox.style.display = '';
      if (avaluoBuscarBox) avaluoBuscarBox.style.display = 'none';
      setCrearEstado('Editando ' + clave + '. Guarda para actualizar y cargar.', 'warn');
      (avaluoNombre || avaluoConsecutivo)?.focus();
    };
    const eliminarAvaluoSeleccionado = async () => {
      const clave = getAvaluoSeleccionadoClave();
      if (!clave) {
        setAvaluoRefMsg('warn', 'Selecciona un avaluo antes de eliminar.');
        return;
      }
      const r = getAvaluoSeedByClave(clave) || {};
      const label = String(r.nombre_avaluo || r.consecutivo || r.solicitante || clave);
      const ok = await window.vcConfirmModern({
        title: 'Eliminar avaluo',
        message: 'Eliminar el avaluo "' + label + '"? Tambien se eliminaran variables, subfactores, calificaciones y entregable asociados a este avaluo. Esta accion no se puede deshacer.',
        confirmText: 'Eliminar avaluo',
        variant: 'danger'
      });
      if (!ok) return;
      try {
        const fd = new FormData();
        fd.append('clave', clave);
        fd.append('csrf_token', csrfToken);
        const resp = await fetch(eliminarAvaluoUrl, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        });
        const data = await resp.json().catch(() => ({}));
        if (!resp.ok || !data.ok) {
          mostrarNotificacion('Error', data.mensaje || 'No se pudo eliminar el avaluo.', 'error');
          return;
        }
        if (avaluoRefSel) avaluoRefSel.value = '';
        clearVcLocalStores();
        mostrarNotificacion('Avaluo eliminado', data.mensaje || 'El avaluo fue eliminado.', 'success');
        await recargarDatosServidor();
      } catch (e) {
        mostrarNotificacion('Error de red', 'No se pudo conectar con el servidor.', 'error');
      }
    };

    if (avaluoCrearToggle && avaluoCrearBox) {
      avaluoCrearToggle.addEventListener('click', () => {
        toggleBox(avaluoCrearBox);
        if (avaluoBuscarBox && avaluoBuscarBox.style.display !== 'none') {
          toggleBox(avaluoBuscarBox, null, false);
        }
        if (avaluoNombre) avaluoNombre.focus();
        else if (avaluoConsecutivo) avaluoConsecutivo.focus();
      });
    }
    if (avaluoCrearClose && avaluoCrearBox) {
      avaluoCrearClose.addEventListener('click', () => toggleBox(avaluoCrearBox, null, false));
    }
    if (avaluoBuscarToggle && avaluoBuscarBox) {
      avaluoBuscarToggle.addEventListener('click', () => {
        toggleBox(avaluoBuscarBox);
        if (avaluoCrearBox && avaluoCrearBox.style.display !== 'none') {
          toggleBox(avaluoCrearBox, null, false);
        }
        if (avaluoBuscarInput) avaluoBuscarInput.focus();
        if (avaluoBuscarInput && !avaluoBuscarInput.value) {
          ejecutarBuscarAvaluo('');
        }
      });
    }
    if (avaluoBuscarClose && avaluoBuscarBox) {
      avaluoBuscarClose.addEventListener('click', () => toggleBox(avaluoBuscarBox, null, false));
    }

    avaluoCargarSel?.addEventListener('click', cargarAvaluoSeleccionado);
    avaluoEditarSel?.addEventListener('click', editarAvaluoSeleccionado);
    avaluoEliminarSel?.addEventListener('click', eliminarAvaluoSeleccionado);
    avaluoRefSel?.addEventListener('change', actualizarBotonesSeleccion);
    actualizarBotonesSeleccion();

    if (avaluoBtnLimpiarForm) {
      avaluoBtnLimpiarForm.addEventListener('click', () => {
        avaluoEditandoClave = '';
        if (avaluoFormTitulo) avaluoFormTitulo.innerHTML = '<i class="bi bi-plus-circle"></i> Crear avaluo rapido';
        if (avaluoBtnCrear) avaluoBtnCrear.innerHTML = '<i class="bi bi-save"></i> Crear avaluo';
        if (avaluoNombre) avaluoNombre.value = '';
        if (avaluoConsecutivo) avaluoConsecutivo.value = '';
        if (avaluoSolicitante) avaluoSolicitante.value = '';
        if (avaluoDestinatario) avaluoDestinatario.value = '';
        if (avaluoTipo) avaluoTipo.value = '';
        if (avaluoTipoDerecho) avaluoTipoDerecho.value = 'Posesion';
        if (avaluoFinalidad) avaluoFinalidad.value = '';
        if (avaluoJuzgado) avaluoJuzgado.value = '';
        if (avaluoProceso) avaluoProceso.value = '';
        if (avaluoRadicacion) avaluoRadicacion.value = '';
        if (avaluoDemandante) avaluoDemandante.value = '';
        if (avaluoDemandado) avaluoDemandado.value = '';
        if (avaluoCrearEstado) avaluoCrearEstado.textContent = '';
      });
    }

    const setCrearEstado = (txt, kind) => {
      if (!avaluoCrearEstado) return;
      avaluoCrearEstado.textContent = txt || '';
      avaluoCrearEstado.className = 'small ms-auto ' + (
        kind === 'ok' ? 'text-success' :
        kind === 'err' ? 'text-danger' :
        kind === 'warn' ? 'text-warning' : 'text-secondary'
      );
    };

    if (avaluoBtnCrear) {
      avaluoBtnCrear.addEventListener('click', async () => {
        const nombre = String(avaluoNombre?.value || '').trim();
        const consecutivo = String(avaluoConsecutivo?.value || '').trim();
        const solicitante = String(avaluoSolicitante?.value || '').trim();
        if (!nombre && !consecutivo && !solicitante) {
          setCrearEstado('Nombre, consecutivo o solicitante son obligatorios.', 'err');
          return;
        }
        avaluoBtnCrear.disabled = true;
        const editando = String(avaluoEditandoClave || '').trim();
        setCrearEstado(editando ? 'Actualizando avaluo...' : 'Creando avaluo...', 'warn');
        try {
          if (!editando && typeof window.vcCancelVarAutoSave === 'function') {
            window.vcCancelVarAutoSave();
          }
          const fd = new FormData();
          if (editando) fd.append('clave', editando);
          fd.append('nombre_avaluo', nombre);
          fd.append('consecutivo', consecutivo);
          fd.append('solicitante', solicitante);
          fd.append('destinatario', String(avaluoDestinatario?.value || '').trim());
          fd.append('tipo_avaluo', String(avaluoTipo?.value || '').trim());
          fd.append('tipo_derecho', String(avaluoTipoDerecho?.value || 'Posesion').trim());
          fd.append('finalidad', String(avaluoFinalidad?.value || '').trim());
          fd.append('juzgado', String(avaluoJuzgado?.value || '').trim());
          fd.append('proceso', String(avaluoProceso?.value || '').trim());
          fd.append('radicacion', String(avaluoRadicacion?.value || '').trim());
          fd.append('demandante', String(avaluoDemandante?.value || '').trim());
          fd.append('demandado', String(avaluoDemandado?.value || '').trim());
          fd.append('csrf_token', csrfToken);
          const resp = await fetch(editando ? actualizarAvaluoUrl : crearAvaluoUrl, {
            method: 'POST',
            body: fd,
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json'
            },
            credentials: 'same-origin'
          });
          const data = await resp.json().catch(() => ({}));
          if (resp.ok && data.ok && data.clave) {
            const itemActualizado = {
              clave: String(data.clave || ''),
              nombre_avaluo: String(data.nombre_avaluo || nombre || ''),
              consecutivo: String(data.consecutivo || consecutivo || ''),
              solicitante: solicitante,
              destinatario: String(avaluoDestinatario?.value || '').trim(),
              tipo_avaluo: String(avaluoTipo?.value || '').trim(),
              tipo_derecho: String(avaluoTipoDerecho?.value || 'Posesion').trim(),
              finalidad: String(avaluoFinalidad?.value || '').trim()
            };
            if (Array.isArray(avaluosDisponiblesSeed)) {
              const idxSeed = avaluosDisponiblesSeed.findIndex(r => String(r?.clave || '') === itemActualizado.clave);
              if (idxSeed >= 0) avaluosDisponiblesSeed[idxSeed] = {
                ...avaluosDisponiblesSeed[idxSeed],
                ...itemActualizado
              };
              else avaluosDisponiblesSeed.unshift(itemActualizado);
            }
            setCrearEstado('Avaluo ' + data.clave + (editando ? ' actualizado.' : ' creado. Limpiando datos locales...'), 'ok');
            if (!editando) clearVcLocalStores();
            const fd2 = new FormData();
            fd2.append('avaluo_referencia', data.clave);
            fd2.append('csrf_token', csrfToken);
            await fetch(avaluoRefSetUrl, {
              method: 'POST',
              body: fd2,
              headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
              },
              credentials: 'same-origin'
            }).catch(() => {});
            if (avaluoRefSel) {
              let opt = Array.from(avaluoRefSel.options || []).find(o => String(o.value) === String(data.clave));
              if (!opt) {
                opt = document.createElement('option');
                opt.value = data.clave;
                opt.textContent = data.label || data.clave;
                opt.selected = true;
                avaluoRefSel.appendChild(opt);
              }
              if (opt) opt.textContent = data.label || data.clave;
              avaluoRefSel.value = data.clave;
            }
            if (typeof window.vcChecklistRender === 'function') {
              setTimeout(() => {
                window.vcChecklistRender();
              }, 0);
            }
            await recargarDatosServidor();
            setCrearEstado('Avaluo ' + data.clave + (editando ? ' actualizado y cargado.' : ' creado y vinculado. Listo para trabajar.'), 'ok');
            avaluoBtnCrear.disabled = false;
            if (avaluoBtnLimpiarForm) avaluoBtnLimpiarForm.click();
            if (avaluoCrearBox) avaluoCrearBox.style.display = 'none';
          } else {
            setCrearEstado((data && data.mensaje) ? data.mensaje : (editando ? 'No se pudo actualizar el avaluo.' : 'No se pudo crear el avaluo.'), 'err');
            avaluoBtnCrear.disabled = false;
          }
        } catch (e) {
          setCrearEstado(editando ? 'Error de red al actualizar el avaluo.' : 'Error de red al crear el avaluo.', 'err');
          avaluoBtnCrear.disabled = false;
        }
      });
    }

    const ejecutarBuscarAvaluo = async (termino) => {
      if (!avaluoBuscarResultados) return;
      avaluoBuscarResultados.innerHTML = '<div class="text-secondary">Buscando...</div>';
      try {
        const fd = new FormData();
        fd.append('termino', termino || '');
        fd.append('csrf_token', csrfToken);
        const resp = await fetch(buscarAvaluoUrl, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        });
        const data = await resp.json().catch(() => ({}));
        if (!resp.ok || !data.ok) {
          avaluoBuscarResultados.innerHTML = '<div class="text-danger">' + ((data && data.mensaje) ? data.mensaje : 'Error de busqueda.') + '</div>';
          return;
        }
        const resultados = Array.isArray(data.resultados) ? data.resultados : [];
        if (!resultados.length) {
          avaluoBuscarResultados.innerHTML = '<div class="text-secondary">Sin resultados para "' + (termino || '') + '".</div>';
          return;
        }
        const html = [
          '<div class="small text-secondary mb-1">Mostrando ' + resultados.length + ' de ' + (data.total || 0) + ' avaluos.</div>',
          '<div class="list-group">',
          resultados.map((r) => {
            const clave = String(r.clave || '');
            const codigo = String(r.codigo || '');
            const nombre = String(r.nombre_avaluo || '');
            const consecutivo = String(r.consecutivo || '');
            const sol = String(r.solicitante || '');
            const dest = String(r.destinatario || '');
            const tipo = String(r.tipo_avaluo || '');
            return '<div class="list-group-item" data-avaluo-row="' + esc(clave) + '">' +
              '<div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">' +
              '<div><strong>' + esc(nombre || clave) + '</strong> ' + (codigo ? '<span class="text-secondary small">(' + esc(codigo) + ')</span>' : '') + '<br>' +
              '<span class="small">' + esc(consecutivo) + (sol ? ' | ' + esc(sol) : '') + (dest ? ' -> ' + esc(dest) : '') + '</span>' +
              (tipo ? '<br><span class="badge text-bg-secondary mt-1">' + esc(tipo) + '</span>' : '') +
              '</div>' +
              '<div class="btn-group btn-group-sm" role="group">' +
              '<button type="button" class="btn btn-outline-primary" data-avaluo-action="load" data-avaluo-clave="' + esc(clave) + '"><i class="bi bi-arrow-right-circle"></i> Cargar</button>' +
              '<button type="button" class="btn btn-outline-secondary" data-avaluo-action="edit" data-avaluo-clave="' + esc(clave) + '"><i class="bi bi-pencil-square"></i> Editar</button>' +
              '<button type="button" class="btn btn-outline-danger" data-avaluo-action="delete" data-avaluo-clave="' + esc(clave) + '"><i class="bi bi-trash"></i> Eliminar</button>' +
              '</div>' +
              '</div>' +
              '</div>';
          }).join(''),
          '</div>'
        ].join('');
        avaluoBuscarResultados.innerHTML = html;
        const byClave = {};
        resultados.forEach((r) => {
          byClave[String(r.clave || '')] = r;
        });
        const cargarClave = (clave) => {
          if (!clave || !avaluoRefSel) return;
          avaluoRefSel.value = clave;
          if (typeof window.vcCargarAvaluoSeleccionado === 'function') {
            window.vcCargarAvaluoSeleccionado();
          }
        };
        const editarClave = (clave) => {
          const r = byClave[clave];
          if (!r) return;
          avaluoEditandoClave = clave;
          if (avaluoFormTitulo) avaluoFormTitulo.innerHTML = '<i class="bi bi-pencil-square"></i> Editar avaluo ' + esc(clave);
          if (avaluoBtnCrear) avaluoBtnCrear.innerHTML = '<i class="bi bi-save"></i> Guardar cambios';
          if (avaluoNombre) avaluoNombre.value = String(r.nombre_avaluo || '');
          if (avaluoConsecutivo) avaluoConsecutivo.value = String(r.consecutivo || '');
          if (avaluoSolicitante) avaluoSolicitante.value = String(r.solicitante || '');
          if (avaluoDestinatario) avaluoDestinatario.value = String(r.destinatario || '');
          setSelectValueSafe(avaluoTipo, String(r.tipo_avaluo || ''));
          setSelectValueSafe(avaluoTipoDerecho, String(r.tipo_derecho || 'Posesion') || 'Posesion');
          if (avaluoFinalidad) avaluoFinalidad.value = String(r.finalidad || '');
          if (avaluoJuzgado) avaluoJuzgado.value = String(r.juzgado || '');
          if (avaluoProceso) avaluoProceso.value = String(r.proceso || '');
          if (avaluoRadicacion) avaluoRadicacion.value = String(r.radicacion || '');
          if (avaluoDemandante) avaluoDemandante.value = String(r.demandante || '');
          if (avaluoDemandado) avaluoDemandado.value = String(r.demandado || '');
          if (avaluoCrearBox) avaluoCrearBox.style.display = '';
          if (avaluoBuscarBox) avaluoBuscarBox.style.display = 'none';
          setCrearEstado('Editando ' + clave + '. Guarda para actualizar y cargar.', 'warn');
          (avaluoNombre || avaluoConsecutivo)?.focus();
        };
        const eliminarClave = async (clave) => {
          const r = byClave[clave] || {};
          const label = String(r.nombre_avaluo || r.consecutivo || r.solicitante || clave);
          const ok = await window.vcConfirmModern({
            title: 'Eliminar avaluo',
            message: 'Eliminar el avaluo "' + label + '"? Tambien se eliminaran variables, subfactores, calificaciones y entregable asociados a este avaluo. Esta accion no se puede deshacer.',
            confirmText: 'Eliminar avaluo',
            variant: 'danger'
          });
          if (!ok) return;
          try {
            const fd = new FormData();
            fd.append('clave', clave);
            fd.append('csrf_token', csrfToken);
            const resp = await fetch(eliminarAvaluoUrl, {
              method: 'POST',
              body: fd,
              headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
              },
              credentials: 'same-origin'
            });
            const data = await resp.json().catch(() => ({}));
            if (!resp.ok || !data.ok) {
              mostrarNotificacion('Error', data.mensaje || 'No se pudo eliminar el avaluo.', 'error');
              return;
            }
            if (avaluoRefSel && String(avaluoRefSel.value || '') === clave) {
              avaluoRefSel.value = '';
            }
            clearVcLocalStores();
            mostrarNotificacion('Avaluo eliminado', data.mensaje || 'El avaluo fue eliminado.', 'success');
            await recargarDatosServidor();
            ejecutarBuscarAvaluo(String(avaluoBuscarInput?.value || '').trim());
          } catch (e) {
            mostrarNotificacion('Error de red', 'No se pudo conectar con el servidor.', 'error');
          }
        };
        avaluoBuscarResultados.querySelectorAll('[data-avaluo-action]').forEach((btn) => {
          btn.addEventListener('click', async () => {
            const clave = String(btn.getAttribute('data-avaluo-clave') || '').trim();
            const action = String(btn.getAttribute('data-avaluo-action') || '');
            if (!clave) return;
            if (action === 'load') cargarClave(clave);
            if (action === 'edit') editarClave(clave);
            if (action === 'delete') await eliminarClave(clave);
          });
        });
      } catch (e) {
        avaluoBuscarResultados.innerHTML = '<div class="text-danger">Error de red al buscar.</div>';
      }
    };

    if (avaluoBtnBuscar) {
      avaluoBtnBuscar.addEventListener('click', () => {
        const termino = String(avaluoBuscarInput?.value || '').trim();
        ejecutarBuscarAvaluo(termino);
      });
    }
    if (avaluoBuscarInput) {
      avaluoBuscarInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          avaluoBtnBuscar?.click();
        }
      });
    }

    if (avaluoLimpiarLocales) {
      avaluoLimpiarLocales.addEventListener('click', async () => {
        const ok = await window.vcConfirmModern({
          title: 'Limpiar datos locales',
          message: 'Esto limpiara las matrices y resultados guardados localmente en este navegador para empezar desde cero. Los datos guardados en el servidor NO se eliminaran.',
          confirmText: 'Limpiar locales',
          variant: 'warning'
        });
        if (!ok) return;
        try {
          ['vc_cf_matrices_v1', 'vc_cf_saved_results_v1', 'vc_cf_touched_pairs_v1',
            'vc_csf_matrices_v1', 'vc_csf_saved_results_v1', 'vc_csf_touched_pairs_v1'
          ].forEach((k) => {
            try {
              localStorage.removeItem(k);
            } catch (e) {}
          });
        } catch (e) {}
        mostrarNotificacion('Datos locales limpiados', 'Las matrices y resultados locales fueron eliminados.', 'success');
      });
    }

    if (avaluoDesvincular) {
      avaluoDesvincular.addEventListener('click', async () => {
        const ok = await window.vcConfirmModern({
          title: 'Desvincular avaluo',
          message: 'Esto desvinculara el avaluo activo y volvera a modo prueba. Las matrices locales se limpiaran.',
          confirmText: 'Desvincular',
          variant: 'warning'
        });
        if (!ok) return;
        avaluoRefSel.value = '';
        if (typeof window.vcCargarAvaluoSeleccionado === 'function') {
          window.vcCargarAvaluoSeleccionado();
        }
      });
    }

    const btnResetCompleto = document.getElementById('vc7_btn_reset_completo');
    const btnInicializarDemo = document.getElementById('vc7_btn_inicializar_demo');
    const resetEstado = document.getElementById('vc7_reset_estado');

    const setResetEstado = (txt, kind) => {
      if (!resetEstado) return;
      resetEstado.textContent = txt || '';
      resetEstado.className = 'small ms-auto ' + (
        kind === 'ok' ? 'text-success' :
        kind === 'err' ? 'text-danger' :
        kind === 'warn' ? 'text-warning' : 'text-secondary'
      );
    };

    const resetCompletoUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-reset-completo';
    })();
    const inicializarDemoUrl = (function() {
      const base = window.location.pathname;
      return base + '?ruta=valuatoria-avaluo-posesion-inicializar-demo';
    })();

    if (btnResetCompleto) {
      btnResetCompleto.addEventListener('click', async () => {
        const ok = await window.vcConfirmModern({
          title: 'Reset completo',
          message: 'PASO 1: Esto BORRARA de la base de datos TODOS los registros del modulo de Avaluo de Posesion: peritos, calificaciones, entregable, borrador y sesion. El avaluo de referencia activo NO se elimina.',
          confirmText: 'Borrar registros',
          variant: 'danger'
        });
        if (!ok) return;
        btnResetCompleto.disabled = true;
        btnInicializarDemo && (btnInicializarDemo.disabled = true);
        setResetEstado('Limpiando base de datos...', 'warn');
        try {
          const fd = new FormData();
          fd.append('csrf_token', csrfToken);
          const resp = await fetch(resetCompletoUrl, {
            method: 'POST',
            body: fd,
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json'
            },
            credentials: 'same-origin'
          });
          const data = await resp.json().catch(() => ({}));
          if (resp.ok && data.ok) {
            setResetEstado('Base de datos limpia. Recargando pagina...', 'ok');
            try {
              ['vc_cf_matrices_v1', 'vc_cf_saved_results_v1', 'vc_cf_touched_pairs_v1',
                'vc_csf_matrices_v1', 'vc_csf_saved_results_v1', 'vc_csf_touched_pairs_v1',
                'vc_cf_locked_escenario_v1', 'vc_cf_phases_completed_v1'
              ].forEach((k) => {
                try {
                  localStorage.removeItem(k);
                } catch (e) {}
              });
            } catch (e) {}
            setResetEstado('Base de datos limpiada correctamente.', 'ok');
            mostrarNotificacion('Base de datos limpiada', 'Todos los datos del modulo fueron eliminados del servidor.', 'success');
            await recargarDatosServidor();
          } else {
            setResetEstado((data && data.mensaje) ? data.mensaje : 'No se pudo limpiar la base de datos.', 'err');
            mostrarNotificacion('Error', 'No se pudo limpiar la base de datos.', 'error');
          }
        } catch (e) {
          setResetEstado('Error de red al limpiar la base de datos.', 'err');
          mostrarNotificacion('Error de red', 'No se pudo conectar con el servidor.', 'error');
        } finally {
          btnResetCompleto.disabled = false;
          btnInicializarDemo && (btnInicializarDemo.disabled = false);
        }
      });
    }

    if (btnInicializarDemo) {
      btnInicializarDemo.addEventListener('click', async () => {
        btnInicializarDemo.disabled = true;
        btnResetCompleto && (btnResetCompleto.disabled = true);
        setResetEstado('Inicializando peritos y variables demo...', 'warn');
        try {
          const fd = new FormData();
          fd.append('csrf_token', csrfToken);
          const resp = await fetch(inicializarDemoUrl, {
            method: 'POST',
            body: fd,
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json'
            },
            credentials: 'same-origin'
          });
          const data = await resp.json().catch(() => ({}));
          if (resp.ok && data.ok) {
            setResetEstado('Listo: ' + (data.mensaje || 'datos demo cargados.') + ' Actualizando vista...', 'ok');
            try {
              ['vc_cf_matrices_v1', 'vc_cf_saved_results_v1', 'vc_cf_touched_pairs_v1',
                'vc_csf_matrices_v1', 'vc_csf_saved_results_v1', 'vc_csf_touched_pairs_v1',
                'vc_cf_locked_escenario_v1'
              ].forEach((k) => {
                try {
                  localStorage.removeItem(k);
                } catch (e) {}
              });
            } catch (e) {}
            mostrarNotificacion('Datos demo cargados', 'Los 3 peritos demo y las variables base F1-F6 fueron cargados.', 'success');
            await recargarDatosServidor();
          } else {
            setResetEstado((data && data.mensaje) ? data.mensaje : 'No se pudieron cargar los datos demo.', 'err');
          }
        } catch (e) {
          setResetEstado('Error de red al cargar los datos demo.', 'err');
        } finally {
          btnInicializarDemo.disabled = false;
          btnResetCompleto && (btnResetCompleto.disabled = false);
        }
      });
    }

    const sfCards = document.getElementById('vc_sf_list');
    const sfTabsNav = document.getElementById('vc_sf_tabs_nav');
    const sfHidden = document.getElementById('vc_subfactores_por_afectacion_json');
    const sfForm = document.getElementById('vcSubfactoresForm');
    const sfAfectSel = document.getElementById('vc_sf_afectacion_sel');
    const sfPadreSel = document.getElementById('vc_sf_padre_sel');
    const sfEstado = document.getElementById('vc_sf_estado_regla');
    const sfSin = document.getElementById('vc_sin_subfactores');
    const sfAdd = document.getElementById('vc_add_sf');
    const sfDel = document.getElementById('vc_del_sf');
    const sfSaveStatus = document.getElementById('vc_sf_save_status');

    const byAfect = (seedMap && typeof seedMap === 'object') ? seedMap : {};
    const subByAfect = (seedSubMap && typeof seedSubMap === 'object') ? seedSubMap : {};
    let currentKey = String(sel?.value || (afectaciones[0]?.clave || ''));
    if (!byAfect[currentKey]) byAfect[currentKey] = [];
    let rows = Array.isArray(byAfect[currentKey]) ? byAfect[currentKey] : [];
    let sfCurrentAfect = currentKey;
    let sfCurrentPadre = '';
    let sfRows = [];
    let sfActiveIdx = 0;

    function esc(v) {
      return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function sync() {
      byAfect[currentKey] = rows;
      hidden.value = JSON.stringify(byAfect);
      const active = rows.filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI').length;
      const ok = active >= 4;
      if (!rows.length) {
        estadoRegla.textContent = `Afectacion actual: ${currentKey} | sin variables configuradas`;
        estadoRegla.className = 'small text-secondary';
      } else {
        estadoRegla.textContent = `Afectacion actual: ${currentKey} | activas: ${active} | minimo 4 activos`;
        estadoRegla.className = ok ? 'small text-success' : 'small text-danger';
      }
    }

    const sfParentCode = (row) => String(row?.codigo_factor_padre || row?.codigo_variable_padre || '').trim();

    const setSfSaveStatus = (state, text) => {
      if (!sfSaveStatus) return;
      const cls = state === 'saved' ? 'text-success' : (state === 'saving' ? 'text-warning' : 'text-danger');
      const icon = state === 'saved' ? 'bi-check-circle-fill' : (state === 'saving' ? 'bi-arrow-clockwise' : 'bi-exclamation-triangle-fill');
      sfSaveStatus.className = 'small ms-auto ' + cls;
      sfSaveStatus.innerHTML = `<i class="bi ${icon}"></i> ${text}`;
    };

    function sfBuildPadres(afectKey) {
      const vars = Array.isArray(byAfect[afectKey]) ? byAfect[afectKey] : [];
      return vars
        .filter(v => String(v?.codigo_variable || '').trim() !== '' && String(v?.variable_activa || 'SI').toUpperCase() === 'SI')
        .map(v => ({
          codigo: String(v.codigo_variable),
          nombre: String(v.nombre_variable || v.codigo_variable)
        }));
    }

    function sfGetRowsFor(afectKey, padre) {
      const all = Array.isArray(subByAfect[afectKey]) ? subByAfect[afectKey] : [];
      if (!padre) return all;
      return all.filter(r => sfParentCode(r) === padre);
    }

    function localJson(key) {
      try {
        return JSON.parse(localStorage.getItem(key) || '{}') || {};
      } catch (e) {
        return {};
      }
    }

    function factorHasDependencies(afectKey, codigo) {
      const code = String(codigo || '').trim();
      if (!code) return false;
      const subRows = Array.isArray(subByAfect[afectKey]) ? subByAfect[afectKey] : [];
      if (subRows.some(r => String(r?.codigo_variable_padre || '').trim() === code && String(r?.origen_subfactor || 'usuario') !== 'catalogo')) return true;
      const csfStore = localJson('vc_csf_matrices_v1');
      const csfSaved = localJson('vc_csf_saved_results_v1');
      return Object.keys(csfStore).some(k => String(k).startsWith(`${afectKey}__`) && String(k).split('__')[3] === code) ||
        Object.keys(csfSaved).some(k => String(k).startsWith(`${afectKey}__`) && String(k).split('__')[3] === code);
    }

    function factorCanPurge(afectKey, row) {
      const code = String(row?.codigo_variable || '').trim();
      if (!code) return true;
      return !factorHasDependencies(afectKey, code);
    }

    function subfactorHasDependencies(afectKey, padre) {
      const code = String(padre || '').trim();
      if (!code) return false;
      const subRows = Array.isArray(subByAfect[afectKey]) ? subByAfect[afectKey] : [];
      if (subRows.some(r => String(r?.codigo_subfactor || '').trim() === code && String(r?.origen_subfactor || 'usuario') !== 'catalogo')) return true;
      const csfStore = localJson('vc_csf_matrices_v1');
      const csfSaved = localJson('vc_csf_saved_results_v1');
      return Object.keys(csfStore).some(k => String(k).startsWith(`${afectKey}__`) && String(k).split('__')[3] === code) ||
        Object.keys(csfSaved).some(k => String(k).startsWith(`${afectKey}__`) && String(k).split('__')[3] === code);
    }

    function warnRecalibration(msg) {
      if (window.vcSetTabAlert) window.vcSetTabAlert(msg, 'err');
    }

    function sfSetRowsFor(afectKey, padre, newRows) {
      const all = Array.isArray(subByAfect[afectKey]) ? subByAfect[afectKey] : [];
      const others = all.filter(r => sfParentCode(r) !== padre);
      const updated = (Array.isArray(newRows) ? newRows : []).map(r => ({
        ...r,
        codigo_factor_padre: String(r?.codigo_factor_padre || r?.codigo_variable_padre || padre || ''),
        codigo_variable_padre: String(r?.codigo_variable_padre || r?.codigo_factor_padre || padre || '')
      }));
      subByAfect[afectKey] = others.concat(updated);
    }

    function sfSync() {
      sfSetRowsFor(sfCurrentAfect, sfCurrentPadre, sfRows);
      Object.keys(subByAfect).forEach((afKey) => {
        subByAfect[afKey] = (Array.isArray(subByAfect[afKey]) ? subByAfect[afKey] : []).map(r => {
          const padre = sfParentCode(r);
          return {
            ...r,
            codigo_factor_padre: padre,
            codigo_variable_padre: padre
          };
        });
      });
      sfHidden.value = JSON.stringify(subByAfect);
      sfHidden.dispatchEvent(new Event('change', {
        bubbles: true
      }));
      const active = sfRows.filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI').length;
      if (!sfCurrentPadre) {
        sfEstado.textContent = 'Selecciona un factor padre para trabajar subfactores.';
        sfEstado.className = 'small text-secondary';
        return;
      }
      if (!sfRows.length) {
        sfEstado.textContent = `Factor ${sfCurrentPadre} | sin subfactores definidos`;
        sfEstado.className = 'small text-secondary';
        return;
      }
      const ok = active >= 2 && active <= 6;
      sfEstado.textContent = `Factor ${sfCurrentPadre} | subfactores activos: ${active} | regla: 2 a 6`;
      sfEstado.className = ok ? 'small text-success' : 'small text-warning';
    }

    function sfRenderPadres() {
      const vars = Array.isArray(byAfect[sfCurrentAfect]) ? byAfect[sfCurrentAfect] : [];
      const padres = vars
        .filter(v => String(v?.codigo_variable || '').trim() !== '' && String(v?.variable_activa || 'SI').toUpperCase() === 'SI')
        .map(v => ({
          codigo: String(v.codigo_variable),
          nombre: String(v.nombre_variable || v.codigo_variable)
        }));
      if (!sfPadreSel) return;
      const prev = sfCurrentPadre;
      sfPadreSel.innerHTML = padres.map(p => `<option value="${esc(p.codigo)}">${esc(p.codigo)} - ${esc(p.nombre)}</option>`).join('');
      if (prev && padres.some(p => p.codigo === prev)) {
        sfPadreSel.value = prev;
      } else if (padres.length) {
        sfPadreSel.value = padres[0].codigo;
      }
      sfCurrentPadre = String(sfPadreSel.value || '');
      sfRows = sfGetRowsFor(sfCurrentAfect, sfCurrentPadre);
    }

    function sfRenderTabs() {
      if (!sfTabsNav) return;
      const vars = Array.isArray(byAfect[sfCurrentAfect]) ? byAfect[sfCurrentAfect] : [];
      const padres = vars
        .filter(v => String(v?.codigo_variable || '').trim() !== '' && String(v?.variable_activa || 'SI').toUpperCase() === 'SI');
      if (!padres.length) {
        sfTabsNav.innerHTML = '';
        return;
      }
      sfTabsNav.innerHTML = padres.map(p => {
        const cod = String(p.codigo_variable);
        const nom = String(p.nombre_variable || p.codigo_variable);
        const isActive = cod === sfCurrentPadre;
        const cls = isActive ? 'btn-primary' : 'btn-outline-primary';
        const count = sfGetRowsFor(sfCurrentAfect, cod).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI').length;
        const badge = `<span class="badge ${isActive ? 'bg-light text-primary' : 'bg-secondary'} ms-1">${count}</span>`;
        return `<button type="button" class="btn btn-sm ${cls} vc-sf-tab" data-padre="${esc(cod)}">
                <span class="badge bg-dark me-1">${esc(cod)}</span>${esc(nom)}${badge}
            </button>`;
      }).join('');
      sfTabsNav.querySelectorAll('.vc-sf-tab').forEach(btn => {
        btn.addEventListener('click', () => {
          const padre = String(btn.getAttribute('data-padre') || '');
          if (!padre || padre === sfCurrentPadre) return;
          sfSetRowsFor(sfCurrentAfect, sfCurrentPadre, sfRows);
          sfCurrentPadre = padre;
          sfRows = sfGetRowsFor(sfCurrentAfect, sfCurrentPadre);
          if (sfPadreSel) sfPadreSel.value = padre;
          sfRenderTabs();
          sfRender();
        });
      });
    }

    function sfRender() {
      if (sfActiveIdx >= sfRows.length) sfActiveIdx = Math.max(0, sfRows.length - 1);
      const prioBadge = (p) => {
        const v = String(p || '').toUpperCase();
        const cls = v === 'ALTO' ? 'bg-danger' : (v === 'BAJO' ? 'bg-secondary' : 'bg-warning text-dark');
        return '<span class="badge ' + cls + '">' + esc(p || 'Medio') + '</span>';
      };
      const natBadge = (n) => {
        const v = String(n || 'Directa');
        const cls = v === 'Inversa' ? 'bg-danger' : (v === 'Mixta' ? 'bg-info' : 'bg-primary');
        return '<span class="badge ' + cls + '">' + esc(v) + '</span>';
      };

      sfCards.innerHTML = sfRows.map((r, i) => {
        const isActive = String(r.subfactor_activo || 'SI').toUpperCase() === 'SI';
        const collapseId = 'vc_sf_' + i + '_' + Date.now();
        const orden = esc(r.orden_subfactor || '-');
        const cod = esc(r.codigo_subfactor);
        const nom = esc(r.nombre_subfactor);
        const prio = prioBadge(r.prioridad);
        const nat = natBadge(r.naturaleza_subfactor);
        const canEditCode = !subfactorHasDependencies(sfCurrentAfect, r.codigo_subfactor);
        const blockedReason = subfactorHasDependencies(sfCurrentAfect, r.codigo_subfactor) ?
          '<span class="text-danger small d-block mt-1"><i class="bi bi-lock-fill"></i> Codigo bloqueado: ya tiene matrices vinculadas.</span>' :
          '<span class="text-secondary small d-block mt-1"><i class="bi bi-pencil"></i> Borrador editable.</span>';
        return `
                <div class="vc-factor-item card mb-2 shadow-sm" data-i="${i}">
                    <div class="vc-factor-header card-header d-flex align-items-center gap-2 flex-wrap" role="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="false">
                        <span class="vc-factor-orden badge bg-dark">${orden}</span>
                        <span class="vc-factor-codigo badge bg-primary">${cod}</span>
                        <span class="vc-factor-nombre fw-bold flex-grow-1">${nom}</span>
                        ${nat}
                        ${prio}
                        <div class="form-check form-switch m-0 vc-factor-active" onclick="event.stopPropagation();">
                            <input class="form-check-input vc-row-active" type="checkbox" role="switch" data-i="${i}" data-k="subfactor_activo" id="vc_sf_act_${i}_${cod}"${isActive ? ' checked' : ''}>
                            <label class="form-check-label small ms-1" for="vc_sf_act_${i}_${cod}">${isActive ? 'Activo' : 'Excluido'}</label>
                        </div>
                        <i class="bi bi-chevron-down vc-factor-chevron text-secondary"></i>
                    </div>
                    <div class="collapse" id="${collapseId}">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12 col-lg-3">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Codigo</label>
                                    <input class="form-control form-control-sm" data-i="${i}" data-k="codigo_subfactor" value="${cod}" ${canEditCode ? '' : 'readonly'}>
                                </div>
                                <div class="col-12 col-lg-3">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Factor padre</label>
                                    <input class="form-control form-control-sm" data-i="${i}" data-k="codigo_factor_padre" value="${esc(r.codigo_factor_padre || sfCurrentPadre || '')}" readonly>
                                </div>
                                <div class="col-12 col-lg-3">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Naturaleza</label>
                                    <select class="form-select form-select-sm" data-i="${i}" data-k="naturaleza_subfactor">
                                        <option ${String(r.naturaleza_subfactor) === 'Directa' ? 'selected' : ''}>Directa</option>
                                        <option ${String(r.naturaleza_subfactor) === 'Inversa' ? 'selected' : ''}>Inversa</option>
                                        <option ${String(r.naturaleza_subfactor) === 'Mixta' ? 'selected' : ''}>Mixta</option>
                                    </select>
                                </div>
                                <div class="col-12 col-lg-3">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Prioridad</label>
                                    <input class="form-control form-control-sm" data-i="${i}" data-k="prioridad" value="${esc(r.prioridad || '')}" placeholder="Alto/Medio/Bajo">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Nombre del subfactor</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="nombre_subfactor" rows="2">${nom}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Definicion</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="definicion_subfactor" rows="5">${esc(r.definicion_subfactor)}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Lectura tecnica</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="lectura_tecnica" rows="3">${esc(r.lectura_tecnica)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Alcance (que incluye)</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="alcance_incluye" rows="5">${esc(r.alcance_incluye)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Fuera del alcance (que NO incluye)</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="alcance_no_incluye" rows="5">${esc(r.alcance_no_incluye)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Evidencia minima requerida</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="evidencia_requerida" rows="5">${esc(r.evidencia_requerida)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Metodo de observacion</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="metodo_observacion" rows="4">${esc(r.metodo_observacion)}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Limitaciones del subfactor</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="limitaciones_subfactor" rows="4">${esc(r.limitaciones_subfactor)}</textarea>
                                </div>
                                <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                    ${blockedReason}
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-${isActive ? 'warning' : 'success'} btn-sm vc-row-toggle" data-i="${i}">${isActive ? 'Desactivar' : 'Reactivar'}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
      }).join('');
      sfSin.style.display = sfRows.length ? 'none' : 'block';

      sfCards.querySelectorAll('[data-k]').forEach((el) => {
        const apply = () => {
          const i = Number(el.getAttribute('data-i') || 0);
          const k = String(el.getAttribute('data-k') || '');
          if (!sfRows[i] || !k) return;
          if (el.type === 'checkbox') {
            sfRows[i][k] = el.checked ? 'SI' : 'NO';
            const label = el.closest('.vc-factor-active')?.querySelector('label');
            if (label) label.textContent = el.checked ? 'Activo' : 'Excluido';
          } else {
            sfRows[i][k] = el.value;
          }
          if (k === 'codigo_factor_padre' || k === 'codigo_variable_padre') {
            sfRows[i].codigo_factor_padre = el.value;
            sfRows[i].codigo_variable_padre = el.value;
          }
          if (k === 'subfactor_activo') {
            sfRenderTabs();
          }
          sfSync();
          setSfSaveStatus('saving', 'Hay cambios sin guardar');
        };
        el.addEventListener('input', apply);
        el.addEventListener('change', apply);
      });
      sfCards.querySelectorAll('.vc-row-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
          const i = Number(btn.getAttribute('data-i') || -1);
          if (i < 0 || i >= sfRows.length) return;
          const current = String(sfRows[i]?.subfactor_activo || 'SI').toUpperCase();
          sfRows[i].subfactor_activo = current === 'SI' ? 'NO' : 'SI';
          sfRenderTabs();
          sfRender();
          setSfSaveStatus('saving', 'Hay cambios sin guardar');
        });
      });
      sfSync();
    }

    function render() {
      // Reordenar por orden_importancia antes de renderizar (catalogo sugerido)
      rows = rows.slice().sort((a, b) => {
        const oa = parseInt(a && a.orden_importancia, 10);
        const ob = parseInt(b && b.orden_importancia, 10);
        const va = isNaN(oa) ? 999 : oa;
        const vb = isNaN(ob) ? 999 : ob;
        if (va !== vb) return va - vb;
        return String((a && a.codigo_variable) || '').localeCompare(String((b && b.codigo_variable) || ''));
      });

      const act = (r) => String(r.variable_activa || 'SI').toUpperCase() === 'SI';
      const prioBadge = (p) => {
        const v = String(p || '').toLowerCase();
        if (v === 'alto') return '<span class="badge bg-success">Alto</span>';
        if (v === 'medio') return '<span class="badge bg-warning text-dark">Medio</span>';
        if (v === 'bajo') return '<span class="badge bg-secondary">Bajo</span>';
        return '<span class="badge bg-light text-dark border">-</span>';
      };
      const natBadge = (n) => {
        const v = String(n || 'Directa');
        const cls = v === 'Inversa' ? 'bg-danger' : (v === 'Mixta' ? 'bg-info' : 'bg-primary');
        return '<span class="badge ' + cls + '">' + esc(v) + '</span>';
      };

      tbody.innerHTML = rows.map((r, i) => {
        const isActive = act(r);
        const collapseId = 'vc_fac_' + i + '_' + Date.now();
        const orden = esc(r.orden_importancia || '-');
        const cod = esc(r.codigo_variable);
        const nom = esc(r.nombre_variable);
        const prio = prioBadge(r.prioridad);
        const nat = natBadge(r.naturaleza_variable);
        const canEditCode = !factorHasDependencies(currentKey, r.codigo_variable);
        const canPurge = factorCanPurge(currentKey, r);
        const blockedReason = factorHasDependencies(currentKey, r.codigo_variable) ?
          '<span class="text-danger small d-block mt-1"><i class="bi bi-lock-fill"></i> Codigo bloqueado: ya tiene subfactores o matrices vinculadas.</span>' :
          '<span class="text-secondary small d-block mt-1"><i class="bi bi-pencil"></i> Borrador editable.</span>';
        return `
                <div class="vc-factor-item card mb-2 shadow-sm" data-i="${i}">
                    <div class="vc-factor-header card-header d-flex align-items-center gap-2 flex-wrap" role="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="false">
                        <span class="vc-factor-orden badge bg-dark">${orden}</span>
                        <span class="vc-factor-codigo badge bg-primary">${cod}</span>
                        <span class="vc-factor-nombre fw-bold flex-grow-1">${nom}</span>
                        ${nat}
                        ${prio}
                        <div class="form-check form-switch m-0 vc-factor-active" onclick="event.stopPropagation();">
                            <input class="form-check-input vc-row-active" type="checkbox" role="switch" data-i="${i}" data-k="variable_activa" id="vc_act_${i}_${cod}"${isActive ? ' checked' : ''}>
                            <label class="form-check-label small ms-1" for="vc_act_${i}_${cod}">${isActive ? 'Activo' : 'Excluido'}</label>
                        </div>
                        <i class="bi bi-chevron-down vc-factor-chevron text-secondary"></i>
                    </div>
                    <div class="collapse" id="${collapseId}">
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12 col-lg-4">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Codigo</label>
                                    <input class="form-control form-control-sm" data-i="${i}" data-k="codigo_variable" value="${cod}" ${canEditCode ? '' : 'readonly'}>
                                </div>
                                <div class="col-12 col-lg-4">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Naturaleza</label>
                                    <select class="form-select form-select-sm" data-i="${i}" data-k="naturaleza_variable">
                                        <option ${String(r.naturaleza_variable) === 'Directa' ? 'selected' : ''}>Directa</option>
                                        <option ${String(r.naturaleza_variable) === 'Inversa' ? 'selected' : ''}>Inversa</option>
                                        <option ${String(r.naturaleza_variable) === 'Mixta' ? 'selected' : ''}>Mixta</option>
                                    </select>
                                </div>
                                <div class="col-12 col-lg-4">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Prioridad</label>
                                    <input class="form-control form-control-sm" data-i="${i}" data-k="prioridad" value="${esc(r.prioridad || '')}" placeholder="Alto/Medio/Bajo">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Nombre del factor</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="nombre_variable" rows="2">${nom}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Definicion</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="definicion_variable" rows="5">${esc(r.definicion_variable)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Alcance (que incluye)</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="alcance_variable" rows="5">${esc(r.alcance_variable)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Fuera del alcance (que NO incluye)</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="alcance_no_incluye" rows="5">${esc(r.alcance_no_incluye)}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Lectura tecnica</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="lectura_tecnica" rows="3">${esc(r.lectura_tecnica)}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Evidencia minima requerida</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="evidencia_requerida" rows="5">${esc(r.evidencia_requerida)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Metodo de observacion</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="metodo_observacion" rows="4">${esc(r.metodo_observacion)}</textarea>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label fw-bold small text-uppercase text-secondary">Limitaciones de la variable</label>
                                    <textarea class="form-control form-control-sm" data-i="${i}" data-k="limitaciones_variable" rows="4">${esc(r.limitaciones_variable)}</textarea>
                                </div>
                                <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                    ${blockedReason}
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-${isActive ? 'warning' : 'success'} btn-sm vc-row-toggle" data-i="${i}">${isActive ? 'Desactivar' : 'Reactivar'}</button>
                                        <button type="button" class="btn btn-outline-danger btn-sm vc-row-purge" data-i="${i}" ${canPurge ? '' : 'disabled'}>Eliminar fisico</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
      }).join('');
      sinVariables.style.display = rows.length ? 'none' : 'block';

      // Rotar el chevron cuando se expande/colapsa
      tbody.querySelectorAll('.vc-factor-header').forEach((hdr) => {
        const target = hdr.getAttribute('data-bs-target');
        if (!target) return;
        const collapseEl = document.querySelector(target);
        if (!collapseEl) return;
        collapseEl.addEventListener('show.bs.collapse', () => {
          hdr.querySelector('.vc-factor-chevron')?.classList.add('vc-chevron-up');
          hdr.setAttribute('aria-expanded', 'true');
        });
        collapseEl.addEventListener('hide.bs.collapse', () => {
          hdr.querySelector('.vc-factor-chevron')?.classList.remove('vc-chevron-up');
          hdr.setAttribute('aria-expanded', 'false');
        });
      });

      tbody.querySelectorAll('[data-k]').forEach((el) => {
        const apply = () => {
          const i = Number(el.getAttribute('data-i') || 0);
          const k = String(el.getAttribute('data-k') || '');
          if (!rows[i] || !k) return;
          if (el.type === 'checkbox') {
            rows[i][k] = el.checked ? 'SI' : 'NO';
          } else {
            rows[i][k] = el.value;
          }
          sync();
          if (['variable_activa', 'codigo_variable', 'nombre_variable'].includes(k) && typeof window.vcRefreshSubfactoresEditor === 'function') {
            window.vcRefreshSubfactoresEditor();
          }
        };
        el.addEventListener('input', apply);
        el.addEventListener('change', apply);
      });
      // Switch de Activo/Excluido en el header del acordeon: actualiza label sin re-renderizar
      tbody.querySelectorAll('.vc-row-active').forEach((sw) => {
        sw.addEventListener('change', () => {
          const i = Number(sw.getAttribute('data-i') || -1);
          if (i < 0 || i >= rows.length) return;
          const wasActive = String(rows[i].variable_activa || 'SI').toUpperCase() === 'SI';
          const nowActive = sw.checked;
          rows[i].variable_activa = nowActive ? 'SI' : 'NO';
          if (wasActive !== nowActive && factorHasDependencies(currentKey, rows[i]?.codigo_variable)) {
            warnRecalibration(`Se ${wasActive ? 'desactivo' : 'reactivo'} el factor ${String(rows[i]?.codigo_variable || '')}. El historial se conserva, pero debes recalibrar matrices, subfactores y resultados activos.`);
          }
          const label = sw.closest('.vc-factor-active')?.querySelector('label');
          if (label) label.textContent = nowActive ? 'Activo' : 'Excluido';
          sync();
          if (typeof window.vcRefreshSubfactoresEditor === 'function') {
            window.vcRefreshSubfactoresEditor();
          }
          // Actualizar visualmente el boton de toggle dentro del body
          const toggleBtn = tbody.querySelector('.vc-factor-item[data-i="' + i + '"] .vc-row-toggle');
          if (toggleBtn) {
            toggleBtn.classList.remove('btn-outline-warning', 'btn-outline-success');
            toggleBtn.classList.add(nowActive ? 'btn-outline-warning' : 'btn-outline-success');
            toggleBtn.textContent = nowActive ? 'Desactivar' : 'Reactivar';
          }
          scheduleAutoSave();
        });
      });
      tbody.querySelectorAll('.vc-row-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
          const i = Number(btn.getAttribute('data-i') || -1);
          if (i < 0 || i >= rows.length) return;
          const current = String(rows[i]?.variable_activa || 'SI').toUpperCase();
          rows[i].variable_activa = current === 'SI' ? 'NO' : 'SI';
          if (factorHasDependencies(currentKey, rows[i]?.codigo_variable)) {
            warnRecalibration(`Se ${current === 'SI' ? 'desactivo' : 'reactivo'} el factor ${String(rows[i]?.codigo_variable || '')}. El historial se conserva, pero debes recalibrar matrices, subfactores y resultados activos.`);
          }
          render();
          if (typeof window.vcRefreshSubfactoresEditor === 'function') {
            window.vcRefreshSubfactoresEditor();
          }
          scheduleAutoSave();
        });
      });
      tbody.querySelectorAll('.vc-row-purge').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const i = Number(btn.getAttribute('data-i') || -1);
          if (i < 0 || i >= rows.length) return;
          rows.splice(i, 1);
          render();
          scheduleAutoSave();
        });
      });

      sync();
    }

    btnAdd?.addEventListener('click', () => {
      rows.push({
        codigo_variable: 'F' + String(rows.length + 1),
        nombre_variable: '',
        naturaleza_variable: 'Directa',
        variable_activa: 'NO',
        definicion_variable: '',
        alcance_variable: '',
        alcance_no_incluye: '',
        lectura_tecnica: '',
        evidencia_requerida: '',
        metodo_observacion: '',
        limitaciones_variable: ''
      });
      render();
      scheduleAutoSave();
    });

    btnDel?.addEventListener('click', () => {
      if (!rows.length) return;
      const i = rows.length - 1;
      const current = String(rows[i]?.variable_activa || 'SI').toUpperCase();
      rows[i].variable_activa = current === 'SI' ? 'NO' : current;
      if (factorHasDependencies(currentKey, rows[i]?.codigo_variable)) {
        warnRecalibration(`Se desactivo el ultimo factor (${String(rows[i]?.codigo_variable || '')}). El historial se conserva, pero debes recalibrar matrices y revisar resultados.`);
      }
      render();
      scheduleAutoSave();
    });

    sel?.addEventListener('change', () => {
      byAfect[currentKey] = rows;
      currentKey = String(sel.value || '');
      if (!byAfect[currentKey]) byAfect[currentKey] = [];
      rows = Array.isArray(byAfect[currentKey]) ? byAfect[currentKey] : [];
      render();
    });

    form?.addEventListener('submit', sync);
    render();

    const autoSaveVars = {
      timer: null,
      inFlight: false,
      lastSavedJson: null,
      url: form?.getAttribute('action') || '',
    };
    const markCurrentVarsAsSynced = () => {
      autoSaveVars.lastSavedJson = hidden?.value || '';
      if (autoSaveVars.timer) {
        clearTimeout(autoSaveVars.timer);
        autoSaveVars.timer = null;
      }
    };
    window.vcMarkCurrentVarsAsSynced = markCurrentVarsAsSynced;
    window.vcCancelVarAutoSave = () => {
      vcSuppressVarsAutoSave = true;
      markCurrentVarsAsSynced();
      setTimeout(() => {
        vcSuppressVarsAutoSave = false;
      }, 1200);
    };

    const btnResetBase = document.getElementById('vc_reset_base');

    const saveStatus = document.getElementById('vc_save_status');
    const setSaveStatus = (state, text) => {
      if (!saveStatus) return;
      const cls = state === 'saved' ? 'text-success' : (state === 'saving' ? 'text-warning' : (state === 'error' ? 'text-danger' : 'text-danger'));
      const icon = state === 'saved' ? 'bi-check-circle-fill' : (state === 'saving' ? 'bi-arrow-clockwise' : (state === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-pencil-fill'));
      saveStatus.className = 'small ' + cls;
      saveStatus.innerHTML = `<i class="bi ${icon}"></i> ${text}`;
      if (typeof window.vcBannerSetAutosave === 'function') {
        const map = {
          saved: ['saved', 'Auto-guardado activo'],
          saving: ['saving', 'Guardando cambios...'],
          dirty: ['dirty', 'Hay cambios sin guardar'],
          error: ['error', 'Error al guardar']
        };
        const m = map[state] || ['dirty', text || ''];
        window.vcBannerSetAutosave(m[0], m[1]);
      }
    };

    window.vcBannerSetAutosave = (state, text) => {
      const iconMap = {
        saved: 'cloud-check',
        saving: 'cloud-arrow-up',
        dirty: 'pencil-square',
        error: 'cloud-slash',
        idle: 'cloud'
      };
      const clsMap = {
        saved: 'text-success',
        saving: 'text-warning',
        dirty: 'text-warning',
        error: 'text-danger',
        idle: 'text-secondary'
      };
      const icon = iconMap[state] || 'cloud';
      const cls = clsMap[state] || 'text-secondary';
      const safe = String(text == null ? '' : text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      document.querySelectorAll('[data-vc-banner-autosave]').forEach((el) => {
        el.setAttribute('data-vc-banner-autosave-state', String(state || 'idle'));
        el.innerHTML = '<i class="bi bi-' + icon + ' ' + cls + '"></i> ' + safe;
      });
    };

    const vcBannerEsc = (v) => String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    window.vcBannerUpdate = (infoOverride) => {
      const sel = document.getElementById('vc7_avaluo_referencia');
      const clave = String(infoOverride && infoOverride.clave ? infoOverride.clave : (sel ? sel.value : (window.__vcAvaluoActivo || ''))).trim();
      const seed = (window.avaluosDisponiblesSeed || (typeof avaluosDisponiblesSeed !== 'undefined' ? avaluosDisponiblesSeed : [])) || [];
      const info = (infoOverride && typeof infoOverride === 'object' && infoOverride.clave) ?
        infoOverride :
        (seed.find ? seed.find(r => String(r?.clave || '') === clave) : null);
      document.querySelectorAll('[data-vc-avaluo-banner]').forEach((banner) => {
        banner.setAttribute('data-vc-clave', clave);
        const keyEl = banner.querySelector('[data-vc-banner-key]');
        if (keyEl) {
          if (clave === '') {
            keyEl.innerHTML = '<span class="small text-warning"><i class="bi bi-exclamation-triangle-fill"></i> Modo prueba (sin avaluo vinculado)</span>';
          } else {
            keyEl.innerHTML = '<code class="small">' + vcBannerEsc(clave) + '</code>';
          }
        }
        const infoEl = banner.querySelector('[data-vc-banner-info]');
        if (!infoEl) return;
        if (clave === '' || !info) {
          infoEl.innerHTML = '';
          return;
        }
        const nom = String(info.nombre_avaluo || '').trim();
        const consec = String(info.consecutivo || '').trim();
        const sol = String(info.solicitante || '').trim();
        const dest = String(info.destinatario || '').trim();
        const juz = String(info.juzgado || '').trim();
        const proc = String(info.proceso || '').trim();
        const rad = String(info.radicacion || '').trim();
        const tipAv = String(info.tipo_avaluo || '').trim();
        const tipDer = String(info.tipo_derecho || '').trim();
        const fin = String(info.finalidad || '').trim();
        const out = [];
        if (nom) out.push('<span class="small"><strong>' + vcBannerEsc(nom) + '</strong></span>');
        if (consec) out.push((nom ? '<span class="small text-secondary">|</span>' : '') + '<span class="small"><strong>' + vcBannerEsc(consec) + '</strong></span>');
        if (sol) out.push((nom || consec ? '<span class="small text-secondary">|</span>' : '') + '<span class="small">' + vcBannerEsc(sol) + '</span>');
        if (tipAv) out.push('<span class="badge text-bg-light border ms-1">' + vcBannerEsc(tipAv) + '</span>');
        if (tipDer && tipDer.toLowerCase() !== 'posesion') out.push('<span class="badge text-bg-light border">' + vcBannerEsc(tipDer) + '</span>');
        if (dest) out.push('<span class="small text-secondary">|</span><span class="small"><i class="bi bi-person"></i> ' + vcBannerEsc(dest) + '</span>');
        if (juz) out.push('<span class="small text-secondary">|</span><span class="small"><i class="bi bi-bank2"></i> ' + vcBannerEsc(juz) + '</span>');
        if (proc) out.push('<span class="small text-secondary">|</span><span class="small"><i class="bi bi-folder-symlink"></i> ' + vcBannerEsc(proc) + '</span>');
        if (rad) out.push('<span class="small text-secondary">|</span><span class="small"><i class="bi bi-hash"></i> ' + vcBannerEsc(rad) + '</span>');
        if (fin) out.push('<span class="small text-secondary">|</span><span class="small"><i class="bi bi-bullseye"></i> ' + vcBannerEsc(fin) + '</span>');
        infoEl.innerHTML = out.join(' ');
      });
    };

    const refreshBtnAddLimit = () => {
      if (btnAdd) {
        btnAdd.disabled = false;
        btnAdd.title = 'Agregar nueva variable (nace como excluida)';
      }
    };

    const seedBase = <?= jsonEncodeSafe($vcVariablesPorAfectacion['posesion'] ?? []) ?>;

    const resetBaseFromCatalog = () => {
      if (!Array.isArray(seedBase) || seedBase.length === 0) {
        warnRecalibration('No se encontro el catalogo base para restablecer.');
        return;
      }
      const codes = new Set(seedBase.map(r => String(r?.codigo_variable || '').toUpperCase()));
      Object.keys(byAfect).forEach(k => {
        byAfect[k] = (byAfect[k] || []).filter(r => codes.has(String(r?.codigo_variable || '').toUpperCase()));
      });
      currentKey = 'posesion';
      if (!byAfect[currentKey]) byAfect[currentKey] = [];
      rows = Array.isArray(byAfect[currentKey]) ? byAfect[currentKey] : [];
      if (rows.length === 0) {
        byAfect[currentKey] = seedBase.map(r => ({
          ...r
        }));
        rows = byAfect[currentKey];
      }
      render();
      scheduleAutoSave();
    };

    const stripExtrasForCurrent = () => {
      if (!Array.isArray(seedBase) || seedBase.length === 0) return;
      const codes = new Set(seedBase.map(r => String(r?.codigo_variable || '').toUpperCase()));
      const before = rows.length;
      rows = rows.filter(r => codes.has(String(r?.codigo_variable || '').toUpperCase()));
      if (rows.length !== before) {
        byAfect[currentKey] = rows;
        render();
      }
    };

    const sendAutoSave = async () => {
      if (vcSuppressVarsAutoSave) return;
      if (autoSaveVars.inFlight) return;
      const currentJson = hidden.value || '';
      if (currentJson === autoSaveVars.lastSavedJson) return;
      syncAvaluoHiddenRefs();
      const fd = new FormData(form);
      autoSaveVars.inFlight = true;
      setSaveStatus('saving', 'Guardando cambios...');
      try {
        const resp = await fetch(autoSaveVars.url, {
          method: 'POST',
          body: fd,
          silent: true,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-Silent-Fetch': '1'
          },
          credentials: 'same-origin'
        });
        const data = await resp.json().catch(() => ({}));
        if (resp.ok && data.ok) {
          autoSaveVars.lastSavedJson = currentJson;
          if (Array.isArray(data.advertencias) && data.advertencias.length) {
            setSaveStatus('warn', 'Guardado con advertencia: ' + data.advertencias[0]);
          } else {
            setSaveStatus('saved', 'Se han guardado los cambios');
          }
        } else {
          const msg = (data.errores && data.errores[0]) || data.mensaje || 'No fue posible guardar.';
          setSaveStatus('error', msg);
        }
      } catch (err) {
        setSaveStatus('error', 'Error de red al guardar.');
      } finally {
        autoSaveVars.inFlight = false;
      }
    };
    window.vcFlushVarAutoSave = async () => {
      if (autoSaveVars.timer) {
        clearTimeout(autoSaveVars.timer);
        autoSaveVars.timer = null;
      }
      await sendAutoSave();
    };

    const scheduleAutoSave = () => {
      if (vcSuppressVarsAutoSave) return;
      if (autoSaveVars.timer) clearTimeout(autoSaveVars.timer);
      setSaveStatus('dirty', 'Hay cambios sin guardar');
      autoSaveVars.timer = setTimeout(sendAutoSave, 450);
    };

    if (form) {
      tbody?.addEventListener('input', scheduleAutoSave);
      tbody?.addEventListener('change', scheduleAutoSave);
    }

    if (tbody && typeof MutationObserver !== 'undefined') {
      const mo = new MutationObserver(() => {
        refreshBtnAddLimit();
      });
      mo.observe(tbody, {
        childList: true,
        subtree: true,
        attributes: true
      });
    }

    refreshBtnAddLimit();
    setSaveStatus('saved', 'Se han guardado los cambios');

    if (typeof window.vcBannerUpdate === 'function') {
      try {
        const seedInit = (typeof avaluosDisponiblesSeed !== 'undefined' && Array.isArray(avaluosDisponiblesSeed)) ? avaluosDisponiblesSeed : [];
        const selInit = document.getElementById('vc7_avaluo_referencia');
        const claveInit = String(selInit ? (selInit.getAttribute('data-selected') || selInit.value || '') : '').trim();
        const infoInit = claveInit ? (seedInit.find(r => String(r?.clave || '') === claveInit) || null) : null;
        window.vcBannerUpdate(infoInit || {
          clave: claveInit
        });
      } catch (e) {
        /* noop */
      }
    }

    btnResetBase?.addEventListener('click', async () => {
      const ok = await window.vcConfirmModern({
        title: 'Restablecer factores',
        message: 'Restablecer los 6 factores del catalogo? Esto descartara cualquier fila agregada manualmente (F7+).',
        confirmText: 'Restablecer',
        variant: 'warning'
      });
      if (!ok) return;
      resetBaseFromCatalog();
    });

    form?.addEventListener('submit', (ev) => {
      ev.preventDefault();
      stripExtrasForCurrent();
      sync();
      const guardarUrl = form.getAttribute('action') || '';
      syncAvaluoHiddenRefs();
      const fd = new FormData(form);
      const saveBtn = form.querySelector('button[type="submit"]');
      if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando...';
      }
      const statusSpan = document.getElementById('vc_save_status');
      if (statusSpan) {
        statusSpan.innerHTML = '<i class="bi bi-hourglass-split"></i> Guardando...';
        statusSpan.className = 'small text-warning';
      }
      fetch(guardarUrl, {
        method: 'POST',
        body: fd,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        },
        credentials: 'same-origin'
      }).then(async (resp) => {
        const data = await resp.json().catch(() => ({}));
        if (resp.ok && data.ok) {
          if (statusSpan) {
            statusSpan.innerHTML = '<i class="bi bi-check-circle-fill text-success"></i> Se han guardado los cambios';
            statusSpan.className = 'small text-success';
          }
          mostrarNotificacion('Variables guardadas', 'Los cambios se guardaron correctamente.', 'success');
        } else {
          if (statusSpan) {
            statusSpan.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Error al guardar';
            statusSpan.className = 'small text-danger';
          }
          mostrarNotificacion('Error', (data && data.mensaje) ? data.mensaje : 'No se pudieron guardar las variables.', 'error');
        }
      }).catch(() => {
        if (statusSpan) {
          statusSpan.innerHTML = '<i class="bi bi-x-circle-fill text-danger"></i> Error de conexion';
          statusSpan.className = 'small text-danger';
        }
        mostrarNotificacion('Error de conexion', 'No se pudo conectar con el servidor.', 'error');
      }).finally(() => {
        if (saveBtn) {
          saveBtn.disabled = false;
          saveBtn.innerHTML = 'Guardar variables';
        }
      });
    });

    window.vcRefreshSubfactoresEditor = () => {
      sfSetRowsFor(sfCurrentAfect, sfCurrentPadre, sfRows);
      const factorAfect = String(sel?.value || currentKey || (afectaciones[0]?.clave || ''));
      if (sfAfectSel) {
        sfAfectSel.value = factorAfect;
      }
      sfCurrentAfect = String(sfAfectSel?.value || factorAfect);
      sfRenderPadres();
      sfRenderTabs();
      sfRender();
    };

    if (sfAfectSel) {
      sfAfectSel.innerHTML = afectaciones.map(a => `<option value="${esc(a.clave)}">${esc(a.nombre)}</option>`).join('');
      sfAfectSel.value = currentKey;
      sfCurrentAfect = String(sfAfectSel.value || currentKey);
      window.vcRefreshSubfactoresEditor();
    }
    sfAfectSel?.addEventListener('change', () => {
      sfSetRowsFor(sfCurrentAfect, sfCurrentPadre, sfRows);
      sfCurrentAfect = String(sfAfectSel.value || '');
      sfRenderPadres();
      sfRenderTabs();
      sfRender();
    });
    sfPadreSel?.addEventListener('change', () => {
      sfSetRowsFor(sfCurrentAfect, sfCurrentPadre, sfRows);
      sfCurrentPadre = String(sfPadreSel.value || '');
      sfRows = sfGetRowsFor(sfCurrentAfect, sfCurrentPadre);
      sfRenderTabs();
      sfRender();
    });
    sfAdd?.addEventListener('click', () => {
      if (!sfCurrentPadre) {
        setSfSaveStatus('error', 'Selecciona primero un factor padre en el selector superior.');
        mostrarNotificacion('Factor padre requerido', 'Selecciona primero un factor padre en el selector superior.', 'warning');
        return;
      }
      const usedCodes = new Set(sfRows.map(r => String(r?.codigo_subfactor || '').trim()).filter(Boolean));
      let nextIndex = sfRows.length + 1;
      let nextCode = `${sfCurrentPadre}_S${nextIndex}`;
      while (usedCodes.has(nextCode)) {
        nextIndex += 1;
        nextCode = `${sfCurrentPadre}_S${nextIndex}`;
      }
      sfRows.push({
        codigo_factor_padre: sfCurrentPadre,
        codigo_variable_padre: sfCurrentPadre,
        codigo_subfactor: nextCode,
        nombre_subfactor: '',
        naturaleza_subfactor: 'Directa',
        prioridad: 'Medio',
        subfactor_activo: 'SI',
        definicion_subfactor: '',
        alcance_incluye: '',
        alcance_no_incluye: '',
        lectura_tecnica: '',
        evidencia_requerida: '',
        metodo_observacion: '',
        limitaciones_subfactor: '',
        orden_subfactor: nextIndex
      });
      sfActiveIdx = sfRows.length - 1;
      sfRenderTabs();
      sfRender();
      setSfSaveStatus('saving', 'Hay cambios sin guardar');
    });
    sfDel?.addEventListener('click', () => {
      if (!sfRows.length) return;
      const i = sfRows.length - 1;
      sfRows[i].subfactor_activo = 'NO';
      sfRenderTabs();
      sfRender();
      setSfSaveStatus('saving', 'Hay cambios sin guardar');
    });
    const sfResetBaseBtn = document.getElementById('vc_reset_sf_base');
    sfResetBaseBtn?.addEventListener('click', async () => {
      const msg = sfCurrentPadre ?
        `Restablecer los subfactores base del catalogo oficial para el factor ${sfCurrentPadre}? Esto sustituira los subfactores actuales de este factor.` :
        'Restablecer todos los subfactores base F1-F6 del catalogo oficial? Esto descartara cualquier subfactor agregado manualmente.';
      const ok = await window.vcConfirmModern({
        title: 'Restablecer subfactores',
        message: msg,
        confirmText: 'Restablecer',
        variant: 'warning'
      });
      if (!ok) return;
      const base = normalizeSeedRows(subfactoresBaseSeed);
      if (sfCurrentPadre) {
        const filtered = base.filter(r => String(r?.codigo_factor_padre || '') === sfCurrentPadre);
        sfSetRowsFor(sfCurrentAfect, sfCurrentPadre, filtered);
        sfRows = sfGetRowsFor(sfCurrentAfect, sfCurrentPadre);
      } else {
        subByAfect[sfCurrentAfect] = JSON.parse(JSON.stringify(base));
        sfRows = subByAfect[sfCurrentAfect];
      }
      sfRenderTabs();
      sfRender();
      sfSync();
      setSfSaveStatus('saving', 'Hay cambios sin guardar');
    });
    sfForm?.addEventListener('submit', (ev) => {
      ev.preventDefault();
      syncAvaluoHiddenRefs();
      sfSync();
      const guardarUrl = sfForm.getAttribute('action') || '';
      const saveBtn = sfForm.querySelector('button[type="submit"]');
      if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Guardando...';
      }
      setSfSaveStatus('saving', 'Guardando subfactores...');
      fetch(guardarUrl, {
        method: 'POST',
        body: new FormData(sfForm),
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json'
        },
        credentials: 'same-origin'
      }).then(async (resp) => {
        const data = await resp.json().catch(() => ({}));
        if (resp.ok && data.ok) {
          setSfSaveStatus('saved', 'Se han guardado los cambios');
          mostrarNotificacion('Subfactores guardados', 'Los cambios se guardaron correctamente.', 'success');
        } else {
          const msg = (data.errores && data.errores[0]) || data.mensaje || 'No se pudieron guardar los subfactores.';
          setSfSaveStatus('error', msg);
          mostrarNotificacion('Error', msg, 'error');
        }
      }).catch(() => {
        setSfSaveStatus('error', 'Error de conexion al guardar.');
        mostrarNotificacion('Error de conexion', 'No se pudo conectar con el servidor.', 'error');
      }).finally(() => {
        if (saveBtn) {
          saveBtn.disabled = false;
          saveBtn.innerHTML = 'Guardar subfactores';
        }
      });
    });
  })();
</script>
<?php
$posesionV2Asset = __DIR__ . '/../../assets/js/avaluo-posesion-v2.js';
$posesionV2Config = [
  'avaluoKey' => (string)($vcAvaluoActivo ?? ''),
  'savedResult' => is_array($vcResultadoPosesion ?? null) ? $vcResultadoPosesion : [],
  'neutralWeights' => is_array($vcPesosNeutralesPosesion ?? null) ? $vcPesosNeutralesPosesion : [],
  'individualEvaluations' => is_array($vcEvaluacionesIndividualesPosesion ?? null) ? $vcEvaluacionesIndividualesPosesion : [],
  'consultants' => is_array($vcPeritos ?? null) ? $vcPeritos : [],
  'responsibleExperts' => is_array($peritosResponsablesSeed ?? null) ? $peritosResponsablesSeed : [],
  'caseInfo' => is_array($avaluoActivoInfo ?? null) ? $avaluoActivoInfo : (is_array($vcAvaluoActivoInfo ?? null) ? $vcAvaluoActivoInfo : []),
  'caseDetails' => is_array($borrador ?? null) ? $borrador : [],
  'context' => is_array($vcContextoPosesion ?? null) ? $vcContextoPosesion : [],
  'checklist' => is_array($checklistDocumentalSeed ?? null) ? $checklistDocumentalSeed : [],
  'appBaseUrl' => app_base_url(),
  'saveResultUrl' => ruta_url('valuatoria-avaluo-posesion-guardar-resultado'),
  'saveReportUrl' => ruta_url('valuatoria-avaluo-posesion-guardar-informe'),
];
$posesionV2ConfigJson = json_encode($posesionV2Config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
$posesionV2ConfigJson = is_string($posesionV2ConfigJson) ? $posesionV2ConfigJson : '{}';
$posesionV2Inline = is_file($posesionV2Asset) ? (string)file_get_contents($posesionV2Asset) : '';
?>
<script type="application/json" id="posesion_v2_config_json"><?= $posesionV2ConfigJson ?></script>
<script>window.PosesionAHPV2Config = JSON.parse(document.getElementById('posesion_v2_config_json').textContent || '{}');</script>
<script src="<?= e(asset_url('assets/js/avaluo-posesion-v2.js')) ?>?v=<?= e((string)(is_file($posesionV2Asset) ? filemtime($posesionV2Asset) : time())) ?>"></script>
<?php if ($posesionV2Inline !== ''): ?>
  <script data-posesion-v2-inline-fallback><?= $posesionV2Inline ?></script>
<?php else: ?>
  <div class="alert alert-danger" role="alert">No se encontro el motor del numeral 9. Debe publicarse <code>assets/js/avaluo-posesion-v2.js</code>.</div>
<?php endif; ?>
<script>
  (function() {
    const vcMainTabKey = 'vc_main_tab_v1';
    const isEmbed = <?= $vcEmbedInAvp ? 'true' : 'false' ?>;
    const tabAlerta = document.getElementById('vc_tab_alerta');
    const embedGroups = [...document.querySelectorAll('.vc-main-group[data-vc-group]')];
    const embedNav = document.getElementById('vc_embed_nav');
    const groupMap = {
      tab_peritos: 'g6',
      tab_factores: 'g7',
      tab_cal_factores: 'g7',
      tab_resumen_factores: 'g7',
      tab_consolidado_factores: 'g7',
      tab_subfactores: 'g8',
      tab_cal_subfactores: 'g8',
      tab_resumen_subfactores: 'g8',
      tab_consolidado_subfactores: 'g8',
      tab_cal_final: 'g9',
      tab_afectacion: 'g9',
      tab_comparables_ratio: 'g9'
    };
    const navConfig = {
      g6: {
        title: '6. Peritos Consultados',
        prev: null,
        next: {
          sheet: 'svc',
          tab: 'tab_factores',
          label: 'Pasar al numeral 7 - Factores'
        }
      },
      g7: {
        title: '7. Factores',
        prev: {
          sheet: 'svc',
          tab: 'tab_peritos',
          label: 'Volver al numeral 6 - Peritos'
        },
        next: {
          sheet: 'svc',
          tab: 'tab_subfactores',
          label: 'Pasar al numeral 8 - Sub Factores'
        }
      },
      g8: {
        title: '8. Sub Factores',
        prev: {
          sheet: 'svc',
          tab: 'tab_factores',
          label: 'Volver al numeral 7 - Factores'
        },
        next: {
          sheet: 'svc',
          tab: 'tab_cal_final',
          label: 'Pasar al numeral 9 - Calificaciones'
        }
      },
      g9: {
        title: '9. Calificaciones',
        prev: {
          sheet: 'svc',
          tab: 'tab_subfactores',
          label: 'Volver al numeral 8 - Sub Factores'
        },
        next: null
      }
    };
    const setTabAlert = (msg = '', type = '') => {
      if (!tabAlerta) return;
      const txt = String(msg || '').trim();
      if (!txt) {
        tabAlerta.textContent = '';
        tabAlerta.className = 'small mb-2 d-none';
        return;
      }
      tabAlerta.textContent = txt;
      const cls = type === 'err' ? 'text-danger' : (type === 'ok' ? 'text-success' : 'text-secondary');
      tabAlerta.className = 'small mb-2 ' + cls;
    };
    window.vcSetTabAlert = setTabAlert;
    const mainTabs = [...document.querySelectorAll('.vc-main-tab')];
    const panes = [...document.querySelectorAll('.vc-pane')];
    const renderEmbedNav = (groupKey) => {
      if (!isEmbed || !embedNav) return;
      const cfg = navConfig[groupKey] || navConfig.g6;
      const mkBtn = (item, cls) => item ? `<button type="button" class="btn ${cls} btn-sm vc-embed-jump" data-sheet="${item.sheet}" data-vc-tab="${item.tab}">${item.label}</button>` : '<span></span>';
      embedNav.innerHTML = `<div class="small text-secondary fw-semibold">${cfg.title}</div><div class="d-flex flex-wrap gap-2">${mkBtn(cfg.prev,'btn-outline-secondary')}${mkBtn(cfg.next,'btn-primary')}</div>`;
      embedNav.classList.add('is-active');
      embedNav.querySelectorAll('.vc-embed-jump').forEach(btn => {
        btn.addEventListener('click', () => {
          const sheet = String(btn.getAttribute('data-sheet') || '').trim();
          const tab = String(btn.getAttribute('data-vc-tab') || '').trim();
          const avpBtn = document.querySelector(`.avp-tab[data-sheet="${sheet}"][data-vc-tab="${tab}"]`);
          if (avpBtn) {
            avpBtn.click();
            return;
          }
          if (tab) {
            openMain(tab);
          }
        });
      });
    };
    const syncEmbedGroups = (key) => {
      if (!isEmbed) return;
      const groupKey = groupMap[String(key || '').trim()] || 'g6';
      embedGroups.forEach(group => {
        const isCurrent = String(group.getAttribute('data-vc-group') || '') === groupKey;
        group.classList.toggle('is-active', isCurrent);
        // Doble seguridad: si no es el grupo activo, ocultar con inline style
        // (anula cualquier CSS de display que pudiera estar cacheado)
        if (isCurrent) {
          group.style.removeProperty('display');
        } else {
          group.style.display = 'none';
        }
      });
      renderEmbedNav(groupKey);
    };
    const openMain = (key) => {
      panes.forEach(p => {
        p.style.display = (String(p.getAttribute('data-pane') || '') === key) ? '' : 'none';
      });
      mainTabs.forEach(b => {
        const on = String(b.getAttribute('data-tab') || '') === key;
        b.classList.toggle('btn-primary', on);
        b.classList.toggle('btn-outline-primary', !on);
      });
      try {
        localStorage.setItem(vcMainTabKey, key);
      } catch (e) {}
      syncEmbedGroups(key);
      if (key === 'tab_factores') {
        document.querySelector('#vcCreacionVariables')?.classList.add('show');
      }
      if (key === 'tab_subfactores') {
        document.querySelector('#vcCreacionSubfactores')?.classList.add('show');
        if (typeof window.vcRefreshSubfactoresEditor === 'function') {
          try {
            window.vcRefreshSubfactoresEditor();
          } catch (e) {
            console.warn('refresh subfactores fallo:', e);
          }
        }
      }
      if (key === 'tab_peritos') {
        document.querySelector('#vcCreacionPeritos')?.classList.add('show');
      }
      // Al entrar a 7.2, 7.3 o 7.4 se debe re-renderizar la matriz y los
      // consolidados para que reflejen el estado actual de los factores
      // activos seleccionados en 7.1 (pueden haber cambiado desde la
      // ultima renderizacion).
      if (key === 'tab_cal_factores' || key === 'tab_resumen_factores' || key === 'tab_consolidado_factores' || key === 'tab_cal_subfactores' || key === 'tab_resumen_subfactores' || key === 'tab_consolidado_subfactores') {
        if (typeof window.vcRenderAll === 'function') {
          try {
            window.vcRenderAll();
          } catch (e) {
            console.warn('renderAll tras cambio de tab fallo:', e);
          }
        }
        if (key === 'tab_cal_subfactores' && typeof window.vcSyncSubfactorContextFromFactors === 'function') {
          try {
            window.vcSyncSubfactorContextFromFactors();
          } catch (e) {
            console.warn('sync contexto subfactores fallo:', e);
          }
        }
      }
    };
    window.vcOpenMain = openMain;
    window.vcSyncEmbedGroups = syncEmbedGroups;
    mainTabs.forEach(b => b.addEventListener('click', () => {
      const target = String(b.getAttribute('data-tab') || 'tab_factores');
      if (target === 'tab_cal_subfactores') {
        const canOpenFn = (typeof window.vcCanOpenSubfactores === 'function') ? window.vcCanOpenSubfactores : null;
        if (canOpenFn && !canOpenFn()) {
          const reason = String(window.vcSubfactoresBlockReason || 'Debes cumplir la consistencia (CR) antes de continuar.');
          setTabAlert(reason, 'err');
          return;
        }
      }
      setTabAlert('', '');
      openMain(target);
    }));
    let initialTab = <?= $vcEmbedInAvp ? "'tab_peritos'" : "'tab_factores'" ?>;
    try {
      const stored = String(localStorage.getItem(vcMainTabKey) || '').trim();
      if (stored) {
        initialTab = stored;
      }
    } catch (e) {}
    openMain(initialTab);

    const seed = <?= json_encode(array_values($vcPeritos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const peritosDraftKey = 'vc_peritos_draft_v1';
    const hidden = document.getElementById('vc_peritos_json');
    const table = document.querySelector('#vp_table tbody');
    const form = document.getElementById('vcPeritosForm');
    const tabsNav = document.getElementById('vp_tabs_nav');
    const estadoRegla = document.getElementById('vp_estado_regla');
    const estadoAccion = document.getElementById('vp_estado_accion');
    const btnAdd = document.getElementById('vp_add');
    const btnUpd = document.getElementById('vp_update');
    const btnDel = document.getElementById('vp_remove');
    const btnSave = document.getElementById('vp_save');
    const btnNewOpen = document.getElementById('vp_new_open');
    const modalEl = document.getElementById('vp_modal_form');
    const modalTitle = document.getElementById('vp_modal_form_titulo');
    const getModal = () => modalEl && window.bootstrap ? window.bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    const f = {
      nombre: document.getElementById('vp_nombre'),
      profesion: document.getElementById('vp_profesion'),
      rol: document.getElementById('vp_rol'),
      email: document.getElementById('vp_email'),
      celular: document.getElementById('vp_celular'),
      ciudad: document.getElementById('vp_ciudad'),
      docTipo: document.getElementById('vp_doc_tipo'),
      docNum: document.getElementById('vp_doc_num'),
      tipoEval: document.getElementById('vp_tipo_eval'),
      peso: document.getElementById('vp_peso'),
      registro: document.getElementById('vp_registro'),
      entidad: document.getElementById('vp_entidad'),
      exp: document.getElementById('vp_exp'),
      esp: document.getElementById('vp_esp'),
      estado: document.getElementById('vp_estado'),
      calPChk: document.getElementById('vp_cal_p'),
      calPoChk: document.getElementById('vp_cal_po'),
      obs: document.getElementById('vp_obs')
    };
    let rows = Array.isArray(seed) ? seed : [];
    try {
      if ((!Array.isArray(rows) || !rows.length)) {
        const draft = JSON.parse(localStorage.getItem(peritosDraftKey) || '[]');
        if (Array.isArray(draft) && draft.length) {
          rows = draft;
        }
      }
    } catch (e) {}
    let selected = -1;
    let vpMode = 'new';
    const num = (v) => {
      const x = Number(String(v ?? '0').replace(',', '.'));
      return Number.isFinite(x) ? x : 0
    };
    const recalcNeutral = () => {};
    const setActionMsg = (msg, type = 'info') => {
      if (!estadoAccion) return;
      estadoAccion.textContent = msg;
      estadoAccion.className = 'small mb-2 ' + (type === 'ok' ? 'text-success' : (type === 'err' ? 'text-danger' : 'text-secondary'));
    };
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, s => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;'
    } [s]));
    const sync = () => {
      hidden.value = JSON.stringify(rows);
      try {
        localStorage.setItem(peritosDraftKey, hidden.value);
      } catch (e) {}
      hidden.dispatchEvent(new Event('change'));
    };
    const persistServer = async (msgOk = 'Peritos guardados en servidor.') => {
      sync();
      const csrf = String(form?.querySelector('input[name="csrf_token"]')?.value || document.querySelector('input[name="csrf_token"]')?.value || '');
      const fd = new FormData();
      fd.append('vc_peritos_json', hidden.value);
      fd.append('csrf_token', csrf);
      if (btnSave) btnSave.disabled = true;
      setActionMsg('Guardando peritos en servidor...', 'info');
      try {
        const resp = await fetch(form.action, {
          method: 'POST',
          body: fd,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          },
          credentials: 'same-origin'
        });
        const data = await resp.json().catch(() => ({}));
        if (!resp.ok || !data?.ok) {
          const errores = Array.isArray(data?.errores) ? data.errores.join(' | ') : (data?.mensaje || 'No se pudo guardar.');
          throw new Error(errores);
        }
        if (Array.isArray(data?.peritos)) {
          rows = data.peritos;
          if (selected >= rows.length) selected = rows.length - 1;
          if (selected >= 0 && rows[selected]) load(rows[selected]);
          sync();
        }
        setActionMsg(msgOk, 'ok');
        try {
          localStorage.removeItem(peritosDraftKey);
        } catch (e) {}
        return true;
      } catch (err) {
        setActionMsg('No se pudo guardar en servidor: ' + String(err?.message || 'Error'), 'err');
        return false;
      } finally {
        if (btnSave) btnSave.disabled = !(rows.length >= 1 && rows.length <= 6);
        refreshButtons();
      }
    };
    const collect = (base = {}) => ({
      nombre_perito: f.nombre.value.trim(),
      profesion: f.profesion.value.trim(),
      rol: f.rol.value.trim(),
      email: f.email.value.trim(),
      celular: f.celular.value.trim(),
      ciudad: f.ciudad.value.trim(),
      tipo_documento: f.docTipo.value.trim(),
      numero_documento: f.docNum.value.trim(),
      tipo_evaluador: f.tipoEval.value.trim(),
      peso: num(f.peso.value),
      registro: f.registro.value.trim(),
      entidad: f.entidad.value.trim(),
      experiencia_anios: f.exp.value.trim(),
      especialidad: f.esp.value.trim(),
      observaciones: f.obs.value.trim(),
      estado: 'SI',
      califica_p: 'SI',
      califica_po: 'SI',
      califica_n: 'SI',
      calificacion_propietario: num(base.calificacion_propietario ?? 0),
      calificacion_poseedor: num(base.calificacion_poseedor ?? 0),
      calificacion_neutral: num(base.calificacion_neutral ?? 0)
    });
    const load = (r) => {
      f.nombre.value = r.nombre_perito || '';
      f.profesion.value = r.profesion || '';
      f.rol.value = r.rol || 'Consultado';
      f.email.value = r.email || '';
      f.celular.value = r.celular || '';
      f.ciudad.value = r.ciudad || '';
      f.docTipo.value = r.tipo_documento || '';
      f.docNum.value = r.numero_documento || '';
      f.tipoEval.value = r.tipo_evaluador || 'Perito valuador';
      f.peso.value = r.peso ?? 1;
      f.registro.value = r.registro || '';
      f.entidad.value = r.entidad || '';
      f.exp.value = r.experiencia_anios || '';
      f.esp.value = r.especialidad || '';
      f.obs.value = r.observaciones || '';
      if (f.estado) f.estado.value = 'SI';
      if (f.calPChk) f.calPChk.value = 'SI';
      if (f.calPoChk) f.calPoChk.value = 'SI';
    };
    const clear = () => {
      selected = -1;
      load({});
    };
    const setFormReadonly = (readonly) => {
      Object.values(f).forEach((el) => {
        if (!el) return;
        if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT') {
          el.disabled = !!readonly;
        }
      });
    };
    const openPeritoModal = (mode, idx = -1) => {
      vpMode = mode;
      selected = Number.isInteger(idx) ? idx : -1;
      if (selected >= 0 && rows[selected]) load(rows[selected]);
      else clear();
      setFormReadonly(mode === 'view');
      if (modalTitle) {
        modalTitle.textContent = mode === 'new' ? 'Agregar perito' : (mode === 'edit' ? 'Editar perito' : 'Ver perito');
      }
      if (btnAdd) btnAdd.style.display = mode === 'new' ? '' : 'none';
      if (btnUpd) btnUpd.style.display = mode === 'edit' ? '' : 'none';
      render();
      getModal()?.show();
    };
    const refreshButtons = () => {
      const hasSel = selected >= 0 && selected < rows.length;
      if (btnUpd) btnUpd.disabled = !hasSel;
      if (btnDel) btnDel.disabled = !hasSel;
    };
    const render = () => {
      const total = rows.length;
      const ok = total >= 1 && total <= 6;
      estadoRegla.textContent = `Peritos registrados: ${total} | guardado: 1 a 6 | calificacion: minimo 3`;
      estadoRegla.className = ok ? 'small mb-2 text-success' : 'small mb-2 text-danger';
      if (btnSave) {
        btnSave.disabled = !ok;
        btnSave.title = ok ? 'Listo para guardar en servidor' : 'Debes tener entre 1 y 6 peritos para guardar en servidor';
      }
      tabsNav.innerHTML = rows.length ? `<div class="d-flex gap-2 flex-wrap">` + rows.map((r, i) => `<button type="button" class="btn btn-sm ${i===selected?'btn-primary':'btn-outline-primary'} vp-tab" data-i="${i}">${esc(r.nombre_perito||('Perito '+(i+1)))}</button>`).join('') + `</div>` : '';
      table.innerHTML = rows.map((r, i) => `<tr class="${i===selected?'table-primary':''}" data-i="${i}">
        <td>${i+1}</td><td>${esc(r.nombre_perito)}</td><td>${esc(r.profesion)}</td><td>${esc(r.rol)}</td>
        <td>${esc((r.tipo_documento||'') + (r.numero_documento?(' ' + r.numero_documento):''))}</td>
        <td>${esc(r.ciudad||'')}</td>
        <td class="text-end">
          <button type="button" class="btn btn-outline-secondary btn-sm vp-view" data-i="${i}"><i class="bi bi-eye"></i> Ver</button>
          <button type="button" class="btn btn-outline-primary btn-sm vp-edit" data-i="${i}"><i class="bi bi-pencil-square"></i> Editar</button>
          <button type="button" class="btn btn-outline-danger btn-sm vp-delete" data-i="${i}"><i class="bi bi-trash"></i> Eliminar</button>
        </td></tr>`).join('');
      table.querySelectorAll('tr[data-i]').forEach(tr => tr.addEventListener('click', () => {
        selected = Number(tr.getAttribute('data-i') || -1);
        if (selected >= 0) load(rows[selected]);
        render();
      }));
      tabsNav.querySelectorAll('.vp-tab').forEach(btn => btn.addEventListener('click', () => {
        selected = Number(btn.getAttribute('data-i') || -1);
        if (selected >= 0) load(rows[selected]);
        render();
      }));
      table.querySelectorAll('.vp-view').forEach(btn => btn.addEventListener('click', (ev) => {
        ev.stopPropagation();
        openPeritoModal('view', Number(btn.getAttribute('data-i') || -1));
      }));
      table.querySelectorAll('.vp-edit').forEach(btn => btn.addEventListener('click', (ev) => {
        ev.stopPropagation();
        openPeritoModal('edit', Number(btn.getAttribute('data-i') || -1));
      }));
      table.querySelectorAll('.vp-delete').forEach(btn => btn.addEventListener('click', async (ev) => {
        ev.stopPropagation();
        const idx = Number(btn.getAttribute('data-i') || -1);
        if (idx < 0 || idx >= rows.length) return;
        const nombre = String(rows[idx]?.nombre_perito || ('Perito ' + (idx + 1)));
        const okDelete = await window.vcConfirmModern({
          title: 'Eliminar perito',
          message: 'Eliminar el perito "' + nombre + '"?',
          confirmText: 'Eliminar',
          variant: 'danger'
        });
        if (!okDelete) return;
        rows.splice(idx, 1);
        selected = Math.min(idx, rows.length - 1);
        if (selected >= 0) load(rows[selected]);
        else clear();
        render();
        try {
          localStorage.setItem(vcMainTabKey, 'tab_peritos');
        } catch (e) {}
        await persistServer('Perito eliminado y cambios guardados.');
        render();
      }));
      refreshButtons();
      sync();
    };
    btnNewOpen?.addEventListener('click', () => openPeritoModal('new'));
    btnAdd?.addEventListener('click', async () => {
      if (rows.length >= 6) {
        setActionMsg('No puedes agregar mas de 6 peritos.', 'err');
        return;
      }
      const r = collect();
      if (!r.nombre_perito) {
        setActionMsg('Para agregar, diligencia al menos el nombre del perito.', 'err');
        return;
      }
      const dupIdx = rows.findIndex((x) => String(x?.nombre_perito || '').trim().toLowerCase() === r.nombre_perito.toLowerCase() &&
        String(x?.numero_documento || '').trim() === String(r.numero_documento || '').trim());
      if (dupIdx >= 0) {
        selected = dupIdx;
        load(rows[dupIdx]);
        render();
        setActionMsg('Ese perito ya existe en el listado (mismo nombre y documento).', 'err');
        return;
      }
      rows.push(r);
      selected = rows.length - 1;
      render();
      try {
        localStorage.setItem(vcMainTabKey, 'tab_peritos');
      } catch (e) {}
      const okSaved = await persistServer('Perito agregado y guardado.');
      if (okSaved) getModal()?.hide();
      render();
    });
    btnUpd?.addEventListener('click', async () => {
      if (selected < 0 || selected >= rows.length) {
        setActionMsg('Selecciona una pestaÃ±a de perito para actualizar.', 'err');
        return;
      }
      const r = collect(rows[selected] || {});
      if (!r.nombre_perito) {
        setActionMsg('El nombre del perito es obligatorio para actualizar.', 'err');
        return;
      }
      rows[selected] = r;
      render();
      try {
        localStorage.setItem(vcMainTabKey, 'tab_peritos');
      } catch (e) {}
      const okSaved = await persistServer('Perito actualizado y guardado.');
      if (okSaved) getModal()?.hide();
      render();
    });
    btnDel?.addEventListener('click', async () => {
      if (selected < 0 || selected >= rows.length) {
        setActionMsg('Selecciona una pestaÃ±a de perito para eliminar.', 'err');
        return;
      }
      const nombre = String(rows[selected]?.nombre_perito || ('Perito ' + (selected + 1)));
      const okDelete = await window.vcConfirmModern({
        title: 'Eliminar perito',
        message: 'Eliminar el perito "' + nombre + '"?',
        confirmText: 'Eliminar',
        variant: 'danger'
      });
      if (!okDelete) return;
      rows.splice(selected, 1);
      selected = Math.min(selected, rows.length - 1);
      if (selected >= 0) load(rows[selected]);
      else clear();
      render();
      setActionMsg('Perito eliminado y guardando en servidor...', 'ok');
      sync();
      try {
        localStorage.setItem(vcMainTabKey, 'tab_peritos');
      } catch (e) {}
      await persistServer('Perito eliminado y cambios guardados.');
      render();
    });
    form?.addEventListener('submit', (e) => {
      e.preventDefault();
      if (rows.length < 1 || rows.length > 6) {
        setActionMsg('No se guardo: debes tener entre 1 y 6 peritos en el listado.', 'err');
        return;
      }
      try {
        localStorage.setItem(vcMainTabKey, 'tab_peritos');
      } catch (e) {}
      persistServer('Peritos guardados correctamente.');
    });
    clear();
    refreshButtons();
    render();
  })();
</script>
<script>
  (function() {
      const guardarCalificacionUrl = <?= json_encode($guardarCalificacionUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const limpiarCalificacionesUrl = <?= json_encode($limpiarCalificacionesUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const guardarCalificacionSubfactoresUrl = <?= json_encode($guardarCalificacionSubfactoresUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const limpiarCalificacionesSubfactoresUrl = <?= json_encode($limpiarCalificacionesSubfactoresUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const guardarEntregableUrl = <?= json_encode($guardarEntregableUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      const savedSeed = <?= jsonEncodeSafe($vcCalifSaved ?? []) ?>;
      const subfSavedSeed = <?= jsonEncodeSafe($vcSubfCalifSaved ?? []) ?>;
      const subfSavedKey = 'vc_csf_saved_results_v1';
      const loadSavedFromServer = () => (subfSavedSeed && typeof subfSavedSeed === 'object') ? subfSavedSeed : {};
      const csfSavedLocal = loadSavedFromServer();
      const entregableSeed = <?= jsonEncodeSafe($vcEntregable ?? []) ?>;
      const avaluosUrbanosSeed = <?= jsonEncodeSafe($vcAvaluosUrbanos ?? []) ?>;
      const RI = {
        1: 0,
        2: 0,
        3: 0.58,
        4: 0.90,
        5: 1.12,
        6: 1.24
      };
      const SAATY_OPTIONS = [{
          v: 9,
          t: '9 - Extremadamente mas importante'
        },
        {
          v: 8,
          t: '8 - Muy, muy fuerte (intermedio)'
        },
        {
          v: 7,
          t: '7 - Muy fuertemente mas importante'
        },
        {
          v: 6,
          t: '6 - Fuerte+ (intermedio)'
        },
        {
          v: 5,
          t: '5 - Fuertemente mas importante'
        },
        {
          v: 4,
          t: '4 - Moderada+ (intermedio)'
        },
        {
          v: 3,
          t: '3 - Moderadamente mas importante'
        },
        {
          v: 2,
          t: '2 - Ligera preferencia (intermedio)'
        },
        {
          v: 1,
          t: '1 - Igual importancia'
        },
        {
          v: 1 / 2,
          t: '1/2 - Levemente menos importante'
        },
        {
          v: 1 / 3,
          t: '1/3 - Moderadamente menos importante'
        },
        {
          v: 1 / 4,
          t: '1/4 - Moderada-fuerte (inversa)'
        },
        {
          v: 1 / 5,
          t: '1/5 - Fuertemente menos importante'
        },
        {
          v: 1 / 6,
          t: '1/6 - Fuerte+ (inversa)'
        },
        {
          v: 1 / 7,
          t: '1/7 - Muy fuertemente menos importante'
        },
        {
          v: 1 / 8,
          t: '1/8 - Muy, muy fuerte (inversa)'
        },
        {
          v: 1 / 9,
          t: '1/9 - Extremadamente menos importante'
        }
      ];
      const cfAfect = document.getElementById('cf_afectacion');
      const cfEsc = document.getElementById('cf_escenario');
      const cfEscenarioLockMsg = document.getElementById('cf_escenario_lock_msg');
      const cfPerito = document.getElementById('cf_perito');

      const cfLockedEscenarioKey = 'vc_cf_locked_escenario_v1';
      const cfPhaseCompletedKey = 'vc_cf_phases_completed_v1';
      let cfLockedEscenario = '';
      let cfPhasesCompleted = [];
      try {
        cfLockedEscenario = String(localStorage.getItem(cfLockedEscenarioKey) || '').trim().toUpperCase();
        if (cfLockedEscenario !== 'N') cfLockedEscenario = '';
        const pcRaw = String(localStorage.getItem(cfPhaseCompletedKey) || '[]');
        const pcParsed = JSON.parse(pcRaw);
        cfPhasesCompleted = Array.isArray(pcParsed) ? pcParsed.filter(p => p === 'N') : [];
      } catch (e) {
        cfPhasesCompleted = [];
      }

      const cfEscenarioTxt = () => 'Neutral';
      const cfEscenarioFromFlag = () => 'N';

      const cfEscenarioLockedLabel = document.getElementById('cf_escenario_locked_label');
      const cfEscenarioLockedValue = document.getElementById('cf_escenario_locked_value');
      const applyEscenarioLock = () => {
        if (!cfEsc) return;
        if (cfLockedEscenario) {
          cfEsc.disabled = false;
          cfEsc.value = cfLockedEscenario;
          cfEsc.disabled = true;
          cfEsc.classList.add('avp-locked');
          cfEsc.classList.add('is-locked');
          if (cfEscenarioLockedLabel) {
            cfEscenarioLockedLabel.style.display = '';
            cfEscenarioLockedLabel.classList.add('is-locked');
            if (cfEscenarioLockedValue) {
              cfEscenarioLockedValue.textContent = cfEscenarioTxt(cfLockedEscenario);
            }
          }
          if (cfEscenarioLockMsg) {
            cfEscenarioLockMsg.style.display = '';
            cfEscenarioLockMsg.innerHTML = `<i class="bi bi-lock-fill"></i> <strong>Escenario fijo: ${esc(cfEscenarioTxt(cfLockedEscenario))}.</strong> Todos los peritos calificaran bajo el mismo criterio.`;
          }
        } else {
          cfEsc.disabled = false;
          cfEsc.classList.remove('avp-locked');
          cfEsc.classList.remove('is-locked');
          if (cfEscenarioLockedLabel) {
            cfEscenarioLockedLabel.style.display = 'none';
            cfEscenarioLockedLabel.classList.remove('is-locked');
            if (cfEscenarioLockedValue) {
              cfEscenarioLockedValue.textContent = '';
            }
          }
          if (cfEscenarioLockMsg) {
            cfEscenarioLockMsg.style.display = 'none';
            cfEscenarioLockMsg.innerHTML = '';
          }
        }
      };

      const savePhaseCompleted = (esc) => {
        if (!cfPhasesCompleted.includes(esc)) cfPhasesCompleted.push(esc);
        try {
          localStorage.setItem(cfPhaseCompletedKey, JSON.stringify(cfPhasesCompleted));
        } catch (e) {}
      };

      const isPhaseCompleted = (esc) => cfPhasesCompleted.includes(esc);

      const markPhaseCompleted = (esc) => {
        if (!cfPhasesCompleted.includes(esc)) cfPhasesCompleted.push(esc);
        try {
          localStorage.setItem(cfPhaseCompletedKey, JSON.stringify(cfPhasesCompleted));
        } catch (e) {}
      };

      const getNextAllowedPhase = () => {
        if (!cfPhasesCompleted.includes('N')) return 'N';
        return null;
      };

      const allPeritosCompletedEscenario = (escenario) => {
        const af = String(cfAfect?.value || '');
        const n = activeVars(af).length;
        if (n < 2) return false;
        const peritos = filterPeritosByEscenario(getPeritos(), escenario);
        if (!peritos.length) return false;
        for (let i = 0; i < peritos.length; i += 1) {
          const p = peritos[i];
          const pid = peritoId(p, i);
          const key = `${af}__${escenario}__${pid}`;
          const A = Array.isArray(store[key]) ? store[key] : buildIdentity(n);
          const ratio = matrixFilledRatio(A, key);
          const rr = compute(A);
          const ok = ratio >= 0.999 && !!rr && (rr.cr <= getThreshold(n) + 1e-12);
          const hasSaved = !!savedResults[key];
          if (!ok || !hasSaved) return false;
        }
        return true;
      };

      const lockEscenario = () => {
        const esc = 'N';
        cfLockedEscenario = esc;
        try {
          localStorage.setItem(cfLockedEscenarioKey, cfLockedEscenario);
        } catch (e) {}
        applyEscenarioLock();
      };

      const unlockEscenario = () => {
        cfLockedEscenario = '';
        try {
          localStorage.removeItem(cfLockedEscenarioKey);
        } catch (e) {}
        applyEscenarioLock();
      };

      const checkAndAdvancePhase = () => {
        if (!cfLockedEscenario) return;
        const esc = cfLockedEscenario;
        if (allPeritosCompletedEscenario(esc)) {
          markPhaseCompleted(esc);
          if (esc === 'P' && cfPhasesCompleted.includes('PO')) {
            markPhaseCompleted('N');
          }
          unlockEscenario();
          if (cfPhasesCompleted.includes('N')) {
            if (cfEsc) {
              cfEsc.disabled = false;
              cfEsc.classList.remove('avp-locked');
              cfEsc.classList.remove('is-locked');
            }
            if (cfEscenarioLockedLabel) {
              cfEscenarioLockedLabel.style.display = 'none';
              cfEscenarioLockedLabel.classList.remove('is-locked');
              if (cfEscenarioLockedValue) cfEscenarioLockedValue.textContent = '';
            }
            if (cfEscenarioLockMsg) {
              cfEscenarioLockMsg.style.display = '';
              cfEscenarioLockMsg.innerHTML = `<i class="bi bi-check-circle-fill text-success"></i> <strong>Calificacion completa.</strong> Todas las matrices requeridas quedaron guardadas.`;
              setTimeout(() => {
                if (cfEscenarioLockMsg) {
                  cfEscenarioLockMsg.style.display = 'none';
                  cfEscenarioLockMsg.innerHTML = '';
                }
              }, 10000);
            }
          } else {
            const next = getNextAllowedPhase();
            if (next && next !== esc && cfEsc) {
              cfEsc.value = next;
              cfEsc.disabled = false;
              cfEsc.classList.remove('avp-locked');
              cfEsc.classList.remove('is-locked');
              if (cfEscenarioLockedLabel) {
                cfEscenarioLockedLabel.style.display = 'none';
                cfEscenarioLockedLabel.classList.remove('is-locked');
                if (cfEscenarioLockedValue) cfEscenarioLockedValue.textContent = '';
              }
              if (cfEscenarioLockMsg) {
                cfEscenarioLockMsg.style.display = '';
                cfEscenarioLockMsg.innerHTML = `<i class="bi bi-check-circle-fill text-success"></i> <strong>Fase ${cfEscenarioTxt(esc)} completada por todos los peritos.</strong>`;
                setTimeout(() => {
                  if (cfEscenarioLockMsg) {
                    cfEscenarioLockMsg.style.display = 'none';
                    cfEscenarioLockMsg.innerHTML = '';
                  }
                }, 8000);
              }
            }
          }
          cfForceEdit = false;
          clearInterviewerData();
          renderResumenPeritos();
          renderAll();
        }
      };

      const initPhase = () => {
        if (cfEsc) cfEsc.value = 'N';
        cfLockedEscenario = '';
      };
      initPhase();
      applyEscenarioLock();
      const cfFecha = document.getElementById('cf_fecha');
      const cfIntNombre = document.getElementById('cf_int_nombre');
      const cfIntCc = document.getElementById('cf_int_cc');
      const cfIntCel = document.getElementById('cf_int_celular');
      const cfIntEmail = document.getElementById('cf_int_email');
      const cfEstado = document.getElementById('cf_estado');
      const cfRutaEstado = document.getElementById('cf_ruta_estado');
      const cfProgressText = document.getElementById('cf_progress_text');
      const cfProgressBar = document.getElementById('cf_progress_bar');
      const cfFaltantesChip = document.getElementById('cf_faltantes_chip');
      const cfConsistenciaMsg = document.getElementById('cf_consistencia_msg');
      const cfSaveEstado = document.getElementById('cf_save_estado');
      const cfSaveEstadoInline = document.getElementById('cf_save_estado_inline');
      const cfResumenPeritos = document.getElementById('cf_resumen_peritos');
      const cfViewMatrix = document.getElementById('cf_view_matrix');
      const cfViewResumen = document.getElementById('cf_view_resumen');
      const cfPanelMatrix = document.getElementById('cf_panel_matrix');
      const cfPanelResumen = document.getElementById('cf_panel_resumen');
      const cfBtnResetCurrent = document.getElementById('cf_btn_reset_current');
      const cfBtnSaveCurrent = document.getElementById('cf_btn_save_current');
      const cfBtnSaveNext = document.getElementById('cf_btn_save_next');
      const cfBtnClearAll = document.getElementById('cf_btn_clear_all');
      const cfFactorHelpWrap = document.getElementById('cf_factor_help_wrap');
      const cfMatrixWrap = document.getElementById('cf_matrix_wrap');
      const cfWeightsWrap = document.getElementById('cf_weights_wrap');
      const cfMetricsWrap = document.getElementById('cf_metrics_wrap');
      const cfQuickPerito = document.getElementById('cf_quick_perito');
      const cfBtnUnlockEdit = document.getElementById('cf_btn_unlock_edit');
      const cfLockMsg = document.getElementById('cf_lock_msg');
      let cfBtnClearInterviewer = null;
      const syncCfSaveInline = () => {
        if (!cfSaveEstado || !cfSaveEstadoInline) return;
        cfSaveEstadoInline.className = (cfSaveEstado.className || 'small text-secondary').replace(/\bmb-[0-9]\b/g, '').trim();
        cfSaveEstadoInline.innerHTML = cfSaveEstado.innerHTML || cfSaveEstado.textContent || '';
      };
      if (cfSaveEstado && cfSaveEstadoInline && typeof MutationObserver !== 'undefined') {
        new MutationObserver(syncCfSaveInline).observe(cfSaveEstado, {
          childList: true,
          characterData: true,
          subtree: true,
          attributes: true,
          attributeFilter: ['class']
        });
        syncCfSaveInline();
      }
      const rcEstado = document.getElementById('rc_estado');
      const rcTeoriaWrap = document.getElementById('rc_teoria_wrap');
      const rcTableWrap = document.getElementById('rc_table_wrap');
      const rcFactorTraceWrap = document.getElementById('rc_factor_trace_wrap');
      const rcfEstado = document.getElementById('rcf_estado');
      const rcfTableWrap = document.getElementById('rcf_table_wrap');
      const rsfEstado = document.getElementById('rsf_estado');
      const rsfTeoriaWrap = document.getElementById('rsf_teoria_wrap');
      const rsfAccordionWrap = document.getElementById('rsf_accordion_wrap');
      const rsfTableWrap = document.getElementById('rsf_table_wrap');
      const rscEstado = document.getElementById('rsc_estado');
      const rscTableWrap = document.getElementById('rsc_table_wrap');
      const csfFactorHelpWrap = document.getElementById('csf_factor_help_wrap');
      const cfinalEstado = document.getElementById('cfinal_estado');
      const cfinalTableWrap = document.getElementById('cfinal_table_wrap');
      const cfinalMetodologiaWrap = document.getElementById('cfinal_metodologia_wrap');
      const cfinalIntegracionWrap = document.getElementById('cfinal_integracion_wrap');
      const cfinalLecturaWrap = document.getElementById('cfinal_lectura_wrap');
      const cfinalOrientacionWrap = document.getElementById('cfinal_orientacion_wrap');
      const cfinalEscenarioEntregable = document.getElementById('cfinal_escenario_entregable');
      const cfinalTextoEntregable = document.getElementById('cfinal_texto_entregable');
      const cfinalValorInmueble = document.getElementById('cfinal_valor_inmueble');
      const compDocEstado = document.getElementById('comp_doc_estado');
      const cfinalExpedienteFuente = document.getElementById('cfinal_expediente_fuente');
      const cfinalBtnGuardar = document.getElementById('cfinal_btn_guardar');
      const cfinalBtnRecargarBase = document.getElementById('cfinal_btn_recargar_base');
      const cfinalBtnExportWord = document.getElementById('cfinal_btn_export_word');
      const afecAvaluoSel = document.getElementById('afec_avaluo_sel');
      const afecValorBase = document.getElementById('afec_valor_base');
      const afecEscenarioSugerido = document.getElementById('afec_escenario_sugerido');
      const afecEstado = document.getElementById('afec_estado');
      const afecTabsWrap = document.getElementById('afec_tabs_wrap');
      const afecTableWrap = document.getElementById('afec_table_wrap');
      const compModoDato = document.getElementById('comp_modo_dato');
      const compValorBaseRef = document.getElementById('comp_valor_base_ref');
      const compEstado = document.getElementById('comp_estado');
      const compTabsWrap = document.getElementById('comp_tabs_wrap');
      const compTableWrap = document.getElementById('comp_table_wrap');
      const compAddRow = document.getElementById('comp_add_row');
      const compDelRow = document.getElementById('comp_del_row');
      if (!cfAfect || !cfPerito) return;

      const storageKey = 'vc_cf_matrices_v1';
      const storageSavedKey = 'vc_cf_saved_results_v1';
      let store = {};
      try {
        store = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
      } catch (e) {
        store = {};
      }
      const saveStore = () => {
        try {
          localStorage.setItem(storageKey, JSON.stringify(store));
        } catch (e) {}
      };
      let savedResults = {};
      try {
        savedResults = JSON.parse(localStorage.getItem(storageSavedKey) || '{}') || {};
      } catch (e) {
        savedResults = {};
      }
      if (savedSeed && typeof savedSeed === 'object') {
        savedResults = Object.assign({}, savedSeed);
        store = {};
        Object.keys(savedSeed).forEach((k) => {
          const row = savedSeed[k];
          if (row && Array.isArray(row.matrix) && row.matrix.length) {
            store[k] = row.matrix;
          }
        });
        saveStore();
      }
      const saveSavedResults = () => {
        try {
          localStorage.setItem(storageSavedKey, JSON.stringify(savedResults));
        } catch (e) {}
      };
      const normalizeSubfMap = (map) => {
        const out = {};
        Object.keys(map || {}).forEach((af) => {
          out[af] = (Array.isArray(map[af]) ? map[af] : []).map((r) => {
            const padre = String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim();
            return {
              ...r,
              codigo_variable_padre: padre,
              codigo_factor_padre: padre
            };
          });
        });
        return out;
      };
      const getSubfMap = () => {
        try {
          return normalizeSubfMap(JSON.parse(document.getElementById('vc_subfactores_por_afectacion_json')?.value || '{}') || {});
        } catch (e) {
          return {};
        }
      };
      const subfStorageKey = 'vc_csf_matrices_v1';
      const getSubfStore = () => {
        try {
          return JSON.parse(localStorage.getItem(subfStorageKey) || '{}') || {};
        } catch (e) {
          return {};
        }
      };
      const getSubfSaved = () => {
        const server = (typeof csfSavedLocal === 'object' && csfSavedLocal) ? csfSavedLocal : {};
        try {
          const raw = JSON.parse(localStorage.getItem(subfSavedKey) || '{}') || {};
          const serverKeys = Object.keys(server);
          if (serverKeys.length) {
            const rawKeys = Object.keys(raw);
            const hasServerKeys = serverKeys.every((k) => !!raw[k]);
            return hasServerKeys && rawKeys.length >= serverKeys.length ? raw : server;
          }
          return Object.keys(raw).length ? raw : server;
        } catch (e) {
          return server;
        }
      };
      const touchedPairsKey = 'vc_cf_touched_pairs_v1';
      let touchedPairsStore = {};
      try {
        touchedPairsStore = JSON.parse(localStorage.getItem(touchedPairsKey) || '{}') || {};
      } catch (e) {
        touchedPairsStore = {};
      }
      const saveTouchedPairs = () => {
        try {
          localStorage.setItem(touchedPairsKey, JSON.stringify(touchedPairsStore));
        } catch (e) {}
      };
      const touchedPairId = (i, j) => `${Math.min(i,j)}_${Math.max(i,j)}`;
      const markPairTouched = (comboKey, i, j) => {
        const key = String(comboKey || '').trim();
        if (!key) return;
        if (!Array.isArray(touchedPairsStore[key])) touchedPairsStore[key] = [];
        const pid = touchedPairId(i, j);
        if (!touchedPairsStore[key].includes(pid)) {
          touchedPairsStore[key].push(pid);
          saveTouchedPairs();
        }
      };
      const subfTouchedPairsKey = 'vc_csf_touched_pairs_v1';
      let subfTouchedPairsStore = {};
      try {
        subfTouchedPairsStore = JSON.parse(localStorage.getItem(subfTouchedPairsKey) || '{}') || {};
      } catch (e) {
        subfTouchedPairsStore = {};
      }
      const saveSubfTouchedPairs = () => {
        try {
          localStorage.setItem(subfTouchedPairsKey, JSON.stringify(subfTouchedPairsStore));
        } catch (e) {}
      };
      const markSubfPairTouched = (comboKey, i, j) => {
        const key = String(comboKey || '').trim();
        if (!key) return;
        if (!Array.isArray(subfTouchedPairsStore[key])) subfTouchedPairsStore[key] = [];
        const pid = touchedPairId(i, j);
        if (!subfTouchedPairsStore[key].includes(pid)) {
          subfTouchedPairsStore[key].push(pid);
          saveSubfTouchedPairs();
        }
      };
      const isSubfactorQualified = (af, pad, sfIdx) => {
        const peritos = getPeritos();
        const csfSaved = getSubfSaved();
        for (let i = 0; i < peritos.length; i++) {
          const p = peritos[i];
          const pid = peritoId(p, i);
          const k = `${af}__N__${pid}__${pad}`;
          if (csfSaved[k]) return true;
          const touched = Array.isArray(subfTouchedPairsStore[k]) ? subfTouchedPairsStore[k] : [];
          for (const pidStr of touched) {
            const parts = String(pidStr || '').split('_');
            const a = Number(parts[0] || 0);
            const b = Number(parts[1] || 0);
            if (a === sfIdx || b === sfIdx) return true;
          }
        }
        return false;
      };
      const vcConfirmModern = window.vcConfirmModern || ((opts = {}) => new Promise((resolve) => {
        const title = String(opts.title || 'Confirmar accion');
        const message = String(opts.message || 'Deseas continuar?');
        const confirmText = String(opts.confirmText || 'Aceptar');
        const cancelText = String(opts.cancelText || 'Cancelar');
        const variant = String(opts.variant || 'primary');
        const icon = variant === 'danger' ? 'bi-exclamation-triangle-fill' : (variant === 'warning' ? 'bi-exclamation-circle-fill' : 'bi-question-circle-fill');
        let modal = document.getElementById('vc_modal_confirm_modern');
        if (!modal) {
          modal = document.createElement('div');
          modal.id = 'vc_modal_confirm_modern';
          modal.className = 'modal fade';
          modal.tabIndex = -1;
          modal.innerHTML = `<div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
          <div class="modal-header border-0 pb-0">
            <div class="d-flex align-items-center gap-2">
              <span class="vc-confirm-icon rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px"></span>
              <h5 class="modal-title mb-0"></h5>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body pt-3">
            <div class="text-secondary" data-vc-confirm-message></div>
          </div>
          <div class="modal-footer border-0 pt-0">
            <button type="button" class="btn btn-light border" data-vc-confirm-cancel></button>
            <button type="button" class="btn" data-vc-confirm-ok></button>
          </div>
        </div>
      </div>`;
          document.body.appendChild(modal);
        }
        const titleEl = modal.querySelector('.modal-title');
        const iconEl = modal.querySelector('.vc-confirm-icon');
        const msgEl = modal.querySelector('[data-vc-confirm-message]');
        const okBtn = modal.querySelector('[data-vc-confirm-ok]');
        const cancelBtn = modal.querySelector('[data-vc-confirm-cancel]');
        if (titleEl) titleEl.textContent = title;
        if (iconEl) {
          iconEl.className = `vc-confirm-icon rounded-circle d-inline-flex align-items-center justify-content-center bg-${variant}-subtle text-${variant}`;
          iconEl.innerHTML = `<i class="bi ${icon}"></i>`;
        }
        if (msgEl) msgEl.innerHTML = esc(message).replace(/\n/g, '<br>');
        if (okBtn) {
          okBtn.className = `btn btn-${variant}`;
          okBtn.textContent = confirmText;
        }
        if (cancelBtn) cancelBtn.textContent = cancelText;
        const bs = window.bootstrap?.Modal ? window.bootstrap.Modal.getOrCreateInstance(modal, {
          backdrop: 'static'
        }) : null;
        const showPlain = () => {
          modal.style.display = 'block';
          modal.classList.add('show');
          modal.removeAttribute('aria-hidden');
          modal.setAttribute('aria-modal', 'true');
          document.body.classList.add('modal-open');
        };
        const hidePlain = () => {
          modal.classList.remove('show');
          modal.style.display = 'none';
          modal.removeAttribute('aria-modal');
          modal.setAttribute('aria-hidden', 'true');
          document.body.classList.remove('modal-open');
        };
        const cleanup = () => {
          okBtn?.removeEventListener('click', onOk);
          cancelBtn?.removeEventListener('click', onCancel);
          modal.removeEventListener('hidden.bs.modal', onHidden);
        };
        let settled = false;
        const finish = (value) => {
          if (settled) return;
          settled = true;
          cleanup();
          if (bs) bs.hide();
          else hidePlain();
          resolve(value);
        };
        const onOk = () => finish(true);
        const onCancel = () => finish(false);
        const onHidden = () => finish(false);
        okBtn?.addEventListener('click', onOk);
        cancelBtn?.addEventListener('click', onCancel);
        modal.addEventListener('hidden.bs.modal', onHidden);
        if (bs) bs.show();
        else showPlain();
      }));
      window.vcConfirmModern = vcConfirmModern;
      let cfinalDirty = false;
      let cfinalBaseText = '';
      let afecScenarioActive = 'P';
      const afecCoeffDraft = {
        P: 0,
        PO: 0,
        N: 0
      };
      const afecCoeffTouched = {
        P: false,
        PO: false,
        N: false
      };
      const legacyNumeral9Enabled = !window.PosesionAHPV2Config;
      const intensidadStorageKey = 'vc_intensidad_afect_v1';
      let intensidadState = {
        P: {},
        PO: {},
        N: {}
      };
      try {
        const rawIntensidad = legacyNumeral9Enabled ? (JSON.parse(localStorage.getItem(intensidadStorageKey) || '{}') || {}) : {};
        if (rawIntensidad && typeof rawIntensidad === 'object') {
          intensidadState = Object.assign({}, intensidadState, rawIntensidad);
        }
      } catch (e) {}
      const normalizeIntensidadState = () => {
        if (!intensidadState || typeof intensidadState !== 'object') intensidadState = {};
        intensidadState.P = Object.assign({}, intensidadState.P || {});
        intensidadState.PO = Object.assign({}, intensidadState.PO || {});
        intensidadState.N = Object.assign({}, intensidadState.N || {});
      };
      normalizeIntensidadState();
      const saveIntensidadState = () => {
        if (!legacyNumeral9Enabled) return;
        normalizeIntensidadState();
        try {
          localStorage.setItem(intensidadStorageKey, JSON.stringify(intensidadState));
        } catch (e) {}
      };
      const getDefaultIntensityByNaturaleza = (naturalezaRaw) => {
        if (!legacyNumeral9Enabled) return 0;
        const txt = String(naturalezaRaw || '').trim().toLowerCase();
        if (txt.startsWith('dir')) return 0.75;
        if (txt.startsWith('inv')) return 0.25;
        if (txt.startsWith('mix')) return 0.5;
        return 0.5;
      };
      const getNaturalezaMeta = (naturalezaRaw) => {
        const txt = String(naturalezaRaw || '').trim().toLowerCase();
        if (txt.startsWith('inv')) return {
          label: 'Inversa',
          score: 0.25,
          lectura: 'A mayor presencia del criterio, menor afectación económica esperada o mayor recuperabilidad. Exige justificar por qué opera como contrapeso.'
        };
        if (txt.startsWith('mix')) return {
          label: 'Mixta',
          score: 0.50,
          lectura: 'El efecto no es lineal: depende de la prueba, del estado del proceso y de su interacción con otros factores.'
        };
        return {
          label: 'Directa',
          score: 0.75,
          lectura: 'A mayor presencia o gravedad del criterio, mayor afectación económica esperada sobre el derecho analizado.'
        };
      };
      const naturalezaGuideHtml = () => `<div class="alert alert-light border small mb-3">
    <div class="fw-bold mb-2">Naturaleza metodológica del factor o subfactor</div>
    <div class="mb-2">Esta clasificación no proviene necesariamente del Excel base; es una capa pedagógica agregada al sistema para explicar la dirección económica del criterio. No sustituye la comparación AHP ni decide sola el resultado.</div>
    <div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Naturaleza</th><th>Lectura</th><th>Intensidad sugerida inicial</th></tr></thead><tbody>
      <tr><td><strong>Directa</strong></td><td>Mayor presencia del criterio suele aumentar la afectación.</td><td>0.75</td></tr>
      <tr><td><strong>Mixta</strong></td><td>El efecto depende de contexto y evidencia; requiere mayor justificación.</td><td>0.50</td></tr>
      <tr><td><strong>Inversa</strong></td><td>Mayor presencia puede reducir la afectación o compensar el riesgo.</td><td>0.25</td></tr>
    </tbody></table></div>
  </div>`;
      const buildFactorGuideHtml = (vars) => {
        const rows = Array.isArray(vars) ? vars : [];
        if (!rows.length) return '';
        // Ficha completa por factor con acordeon: la primera abierta, las demas cerradas.
        // Esto le da al perito/entrevistado la literatura del factor (definicion, alcance, evidencia)
        // para que entienda que esta calificando, sin recargar la pagina.
        const ordenados = rows.slice().sort((a, b) => {
          const oa = parseInt(a?.orden_importancia, 10),
            ob = parseInt(b?.orden_importancia, 10);
          const va = isNaN(oa) ? 999 : oa,
            vb = isNaN(ob) ? 999 : ob;
          return va - vb;
        });
        const items = ordenados.map((v, idx) => {
          const codigo = String(v?.codigo_variable || ('F' + (idx + 1)));
          const nombre = String(v?.nombre_variable || ('Factor ' + (idx + 1)));
          const naturaleza = String(v?.naturaleza_variable || 'Directa');
          const def = String(v?.definicion_variable || '').trim();
          const alcance = String(v?.alcance_variable || '').trim();
          const evidencia = String(v?.evidencia_requerida || '').trim();
          const orden = parseInt(v?.orden_importancia, 10);
          const pond = parseInt(v?.ponderacion_sugerida, 10);
          const natCls = naturaleza === 'Inversa' ? 'text-bg-warning' : (naturaleza === 'Mixta' ? 'text-bg-info' : 'text-bg-primary');
          const collapseId = 'cf_factor_collapse_' + (idx) + '_' + Date.now();
          const isFirst = idx === 0;
          return `<div class="border rounded-3 mb-2 bg-white">
        <button class="btn btn-sm w-100 d-flex align-items-center gap-2 flex-wrap rounded-3 p-2" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="${isFirst?'true':'false'}" style="text-align:left;background:${isFirst?'#e9f1ff':'transparent'};border:0">
          <span class="badge bg-dark">${esc(String(isNaN(orden)?(idx+1):orden))}</span>
          <span class="badge bg-primary">${esc(codigo)}</span>
          <span class="fw-bold flex-grow-1" style="color:#163b72">${esc(nombre)}</span>
          <span class="badge ${natCls}">${esc(naturaleza)}</span>
          <span class="badge bg-light text-dark border">${isNaN(pond)?'-':pond+'%'}</span>
          <i class="bi bi-chevron-${isFirst?'up':'down'} text-secondary cf-factor-chevron"></i>
        </button>
        <div class="collapse ${isFirst?'show':''}" id="${collapseId}">
          <div class="p-3 pt-2" style="background:#fbfdff;border-top:1px solid #e4ebf5;border-radius:0 0 .5rem .5rem">
            ${def?`<div class="mb-2"><span class="small text-uppercase text-secondary fw-bold">Definicion:</span><div class="small" style="line-height:1.5">${esc(def)}</div></div>`:''}
            ${alcance?`<div class="mb-2"><span class="small text-uppercase text-secondary fw-bold">Alcance:</span><div class="small" style="line-height:1.5">${esc(alcance)}</div></div>`:''}
            ${evidencia?`<div class="mb-0"><span class="small text-uppercase text-secondary fw-bold">Evidencia minima:</span><div class="small" style="line-height:1.5">${esc(evidencia)}</div></div>`:''}
          </div>
        </div>
      </div>`;
        }).join('');
        return `<div class="border rounded-3 bg-white p-2">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#cf_factor_help_details" aria-expanded="false" aria-controls="cf_factor_help_details">
          <i class="bi bi-book"></i> Fichas de factores (${ordenados.length})
        </button>
        <a href="#" class="small text-decoration-none" data-vc-link="tab_factores" title="Ir a la edicion de las fichas de los factores (numeral 7.1)">
          <i class="bi bi-pencil"></i> Editar fichas en el numeral 7.1
        </a>
      </div>
      <div class="collapse" id="cf_factor_help_details">
        <div class="small text-secondary mb-2">Consulta definicion, alcance y evidencia cuando necesites sustentar una comparacion.</div>
        <div class="mb-1">${items}</div>
      </div>
    </div>`;
      };
      window.buildSubfactorGuideHtml = (factor, subs) => {
        const row = factor && typeof factor === 'object' ? factor : null;
        const items = Array.isArray(subs) ? subs : [];
        if (!row || !items.length) return '';
        const itemsHtml = items.map((sf, idx) => {
          const codigo = String(sf?.codigo_subfactor || ('S' + (idx + 1)));
          const nombre = String(sf?.nombre_subfactor || ('Subfactor ' + (idx + 1)));
          const naturaleza = String(sf?.naturaleza_subfactor || 'Directa');
          const def = String(sf?.definicion_subfactor || '').trim();
          const alcance = String(sf?.alcance_subfactor || '').trim();
          const evidencia = String(sf?.evidencia_requerida || '').trim();
          const natCls = naturaleza === 'Inversa' ? 'text-bg-warning' : (naturaleza === 'Mixta' ? 'text-bg-info' : 'text-bg-primary');
          return `<details class="border rounded-3 mb-2 bg-white">
        <summary class="d-flex align-items-center gap-2 flex-wrap rounded-3 p-2" style="cursor:pointer;list-style:none">
          <span class="badge bg-primary">${esc(codigo)}</span>
          <span class="fw-bold flex-grow-1" style="color:#163b72">${esc(nombre)}</span>
          <span class="badge ${natCls}">${esc(naturaleza)}</span>
          <i class="bi bi-chevron-down text-secondary csf-subfactor-chevron"></i>
        </summary>
        <div class="p-3 pt-2" style="background:#fbfdff;border-top:1px solid #e4ebf5;border-radius:0 0 .5rem .5rem">
          ${def?`<div class="mb-2"><span class="small text-uppercase text-secondary fw-bold">Definicion:</span><div class="small" style="line-height:1.5">${esc(def)}</div></div>`:''}
          ${alcance?`<div class="mb-2"><span class="small text-uppercase text-secondary fw-bold">Alcance:</span><div class="small" style="line-height:1.5">${esc(alcance)}</div></div>`:''}
          ${evidencia?`<div class="mb-0"><span class="small text-uppercase text-secondary fw-bold">Evidencia minima:</span><div class="small" style="line-height:1.5">${esc(evidencia)}</div></div>`:''}
        </div>
      </details>`;
        }).join('');
        const titulo = `Ficha del factor ${String(row?.codigo_variable||'')} - ${String(row?.nombre_variable||'')} (${items.length} subfactores)`;
        return `<div class="border rounded-3 p-2 bg-white">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-csf-open-factor-guide data-title="${esc(titulo)}">
          <i class="bi bi-book"></i> Ver ficha del factor ${esc(String(row?.codigo_variable||''))} (${items.length})
        </button>
        <a href="#" class="small text-decoration-none" data-vc-link="tab_subfactores" title="Ir a la edicion de las fichas de los subfactores (numeral 8.1)">
          <i class="bi bi-pencil"></i> Editar fichas en el numeral 8.1
        </a>
      </div>
      <div class="d-none" data-csf-factor-guide-content>
        <div class="small text-secondary mb-2">Consulta definicion, alcance y evidencia cuando necesites sustentar una comparacion.</div>
        <div class="mb-1">${itemsHtml}</div>
      </div>
    </div>`;
      };
      document.addEventListener('click', (ev) => {
        const btn = ev.target?.closest?.('[data-csf-open-factor-guide]');
        if (!btn) return;
        ev.preventDefault();
        const box = btn.closest('.border');
        const content = box?.querySelector?.('[data-csf-factor-guide-content]');
        let modal = document.getElementById('csf_modal_ficha_factor');
        if (!modal) {
          modal = document.createElement('div');
          modal.id = 'csf_modal_ficha_factor';
          modal.className = 'modal fade';
          modal.tabIndex = -1;
          modal.innerHTML = `<div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-book"></i> Ficha del factor</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body" id="csf_modal_ficha_factor_body"></div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>`;
          document.body.appendChild(modal);
        }
        const title = modal.querySelector('.modal-title');
        const body = modal.querySelector('#csf_modal_ficha_factor_body');
        if (title) title.innerHTML = `<i class="bi bi-book"></i> ${esc(btn.getAttribute('data-title')||'Ficha del factor')}`;
        if (body) body.innerHTML = content?.innerHTML || '<div class="text-secondary small">No hay ficha disponible.</div>';
        if (window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show();
        else modal.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      });
      const shortHelpText = (parts, maxLen = 280) => {
        const txt = (Array.isArray(parts) ? parts : [])
          .map((item) => String(item || '').trim())
          .filter(Boolean)
          .join(' | ')
          .replace(/\s+/g, ' ')
          .trim();
        if (!txt) return '';
        return txt.length > maxLen ? `${txt.slice(0,maxLen-3).trim()}...` : txt;
      };
      const factorTooltip = (v) => {
        if (!v || typeof v !== 'object') return '';
        return shortHelpText([
          `Definicion: ${String(v.definicion_variable||'').trim()}`,
          `Alcance: ${String(v.alcance_variable||'').trim()}`,
          `Evidencia: ${String(v.evidencia_requerida||'').trim()}`
        ]);
      };
      const subfactorTooltip = (sf) => {
        if (!sf || typeof sf !== 'object') return '';
        return shortHelpText([
          `Definicion: ${String(sf.definicion_subfactor||'').trim()}`,
          `Alcance: ${String(sf.alcance_subfactor||'').trim()}`,
          `Evidencia: ${String(sf.evidencia_requerida||'').trim()}`
        ]);
      };

      function applySummaryHeaderTooltips(root) {
        if (!root) return;
        const exact = {
          'agregado arit.': 'Promedio simple de los pesos AHP asignados por los peritos: suma de pesos individuales dividida entre el numero de peritos.',
          'normalizado arit.': 'Agregado aritmetico dividido entre la suma de todos los agregados aritmeticos. Ajusta la columna para que el total sea 100%.',
          'agregado mediana': 'Valor central de los pesos AHP de los peritos, ordenados de menor a mayor. Reduce el efecto de juicios atipicos o extremos.',
          'normalizado mediana': 'Agregado mediana dividido entre la suma de todos los agregados mediana. Ajusta la lectura robusta para que el total sea 100%.',
          'diferencia %': 'Variacion porcentual entre normalizado mediana y normalizado geometrico: ((mediana normalizada - geometrico normalizado) / geometrico normalizado) x 100.',
          'valor agregado': 'Media geometrica de los pesos AHP aportados por los peritos para la fila. Es el agregado recomendado en AHP porque conserva proporcionalidad y reduce distorsiones por extremos.',
          'valor normalizado': 'Valor agregado dividido entre la suma de todos los valores agregados del escenario. Ajusta la columna para que el total sea 100%.',
          'peso': 'Peso relativo asignado al perito dentro de la consolidacion ponderada.',
          'λmax': 'Valor propio principal de la matriz AHP. En una matriz perfectamente consistente debe estar cercano al numero de elementos evaluados.',
          'λ p': 'Lambda max del escenario Propietario. Resume la coherencia de la matriz origen P.',
          'λ po': 'Lambda max del escenario Poseedor. Resume la coherencia de la matriz origen Po.',
          'ci': 'Indice de Consistencia: (lambda max - n) / (n - 1). Mientras mas cercano a 0, mas coherentes son los juicios.',
          'ci p': 'Indice de Consistencia del escenario Propietario.',
          'ci po': 'Indice de Consistencia del escenario Poseedor.',
          'ri': 'Indice Aleatorio de Saaty segun el tamano de la matriz. Sirve como referencia estadistica para calcular CR.',
          'cr': 'Razon de Consistencia: CI dividido entre RI. Es el indicador principal para aceptar o revisar la coherencia de la matriz.',
          'cr p': 'Razon de Consistencia del escenario Propietario.',
          'cr po': 'Razon de Consistencia del escenario Poseedor.',
          'cr n': 'Razon de Consistencia del escenario Neutral.',
          'umbral': 'Limite maximo aceptado para CR segun el tamano de la matriz y la regla metodologica aplicada.',
          'umbral prom.': 'Umbral promedio aplicado al bloque consolidado.',
          'origen': 'Indica si la lectura proviene de matrices calificadas directamente por peritos o de una salida derivada/consolidada.',
          'lectura': 'Interpretacion tecnica del indicador o del escenario segun su consistencia y origen metodologico.',
          'estado': 'Estado de completitud o consistencia de la matriz.'
        };
        root.querySelectorAll('th').forEach((th) => {
          if (th.hasAttribute('data-bs-toggle') && th.getAttribute('title')) return;
          const raw = String(th.textContent || '').replace(/\s+/g, ' ').trim();
          const key = raw.toLowerCase();
          let title = exact[key] || '';
          if (!title && key.startsWith('aporte global')) {
            title = 'Peso del factor multiplicado por el valor normalizado del subfactor. Representa la contribucion del subfactor al resultado global del escenario.';
          }
          if (!title && key.startsWith('normalizado')) {
            title = 'Valor ajustado contra la suma de su misma columna para que el total del bloque sea 100%.';
          }
          if (!title && key.startsWith('agregado')) {
            title = 'Valor consolidado de los pesos AHP individuales antes de normalizar la columna.';
          }
          if (!title && key.startsWith('peso factor')) {
            title = 'Peso global del factor en el escenario correspondiente. Se usa para integrar los aportes de sus subfactores.';
          }
          if (!title && key.startsWith('cr prom.')) {
            title = 'Promedio ponderado de la razon de consistencia de las matrices asociadas al bloque indicado.';
          }
          if (!title) return;
          th.setAttribute('data-bs-toggle', 'tooltip');
          th.setAttribute('data-bs-placement', 'top');
          th.setAttribute('title', title);
        });
      }
      const wireBootstrapTooltips = (root) => {
        if (!root) return;
        applySummaryHeaderTooltips(root);
        if (typeof bootstrap === 'undefined' || !bootstrap?.Tooltip) return;
        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
          try {
            bootstrap.Tooltip.getOrCreateInstance(el);
          } catch (e) {}
        });
      };
      const thTooltip = (label, title) => `<th data-bs-toggle="tooltip" data-bs-placement="top" title="${esc(title)}">${label}</th>`;
      const thValorAgregado = () => thTooltip('Valor agregado', 'Media geometrica de los pesos AHP aportados por los peritos para la fila. Es el agregado recomendado en AHP porque conserva proporcionalidad y reduce distorsiones por extremos.');
      const thValorNormalizado = () => thTooltip('Valor normalizado', 'Valor agregado dividido entre la suma de todos los valores agregados del escenario. Ajusta la columna para que el total sea 100%.');
      const thAporteGlobal = (label = 'Aporte global') => thTooltip(label, 'Peso del factor multiplicado por el valor normalizado del subfactor. Representa la contribucion del subfactor al resultado global del escenario.');
      const thAgregadoArit = () => thTooltip('Agregado arit.', 'Promedio simple de los pesos AHP asignados por los peritos: suma de pesos individuales dividida entre el numero de peritos.');
      const thNormalizadoArit = () => thTooltip('Normalizado arit.', 'Agregado aritmetico dividido entre la suma de todos los agregados aritmeticos. Ajusta la columna para que el total sea 100%.');
      const thAgregadoMediana = () => thTooltip('Agregado mediana', 'Valor central de los pesos AHP de los peritos, ordenados de menor a mayor. Reduce el efecto de juicios atipicos o extremos.');
      const thNormalizadoMediana = () => thTooltip('Normalizado mediana', 'Agregado mediana dividido entre la suma de todos los agregados mediana. Ajusta la lectura robusta para que el total sea 100%.');
      const thDiferenciaPct = () => thTooltip('Diferencia %', 'Variacion porcentual entre normalizado mediana y normalizado geometrico: ((mediana normalizada - geometrico normalizado) / geometrico normalizado) x 100.');
      const thLambda = (label = '&lambda;max') => thTooltip(label, 'Valor propio principal de la matriz AHP. En una matriz perfectamente consistente debe estar cercano al numero de elementos evaluados.');
      const thCI = (label = 'CI') => thTooltip(label, 'Indice de Consistencia: (lambda max - n) / (n - 1). Mientras mas cercano a 0, mas coherentes son los juicios.');
      const thRI = (label = 'RI') => thTooltip(label, 'Indice Aleatorio de Saaty segun el tamano de la matriz. Sirve como referencia estadistica para calcular CR.');
      const thCR = (label = 'CR') => thTooltip(label, 'Razon de Consistencia: CI dividido entre RI. Es el indicador principal para aceptar o revisar la coherencia de la matriz.');
      const thUmbral = (label = 'Umbral') => thTooltip(label, 'Limite maximo aceptado para CR segun el tamano de la matriz y la regla metodologica aplicada.');
      const thOrigen = () => thTooltip('Origen', 'Indica si la lectura proviene de matrices calificadas directamente por peritos o de una salida derivada/consolidada.');
      const thLectura = (label = 'Lectura') => thTooltip(label, 'Interpretacion tecnica del indicador o del escenario segun su consistencia y origen metodologico.');
      const thPeso = () => thTooltip('Peso', 'Peso relativo asignado al perito dentro de la consolidacion ponderada.');
      const comparablesStorageKey = 'vc_comparables_ratio_v1';
      let compScenarioActive = 'P';
      let compSectionActive = 'resumen';
      const setEntregableStatus = (cls, msg) => {
        if (cfinalEstado) {
          cfinalEstado.className = `small mb-2 ${cls}`;
          cfinalEstado.textContent = msg;
        }
        if (compDocEstado) {
          compDocEstado.className = `small mb-2 ${cls}`;
          compDocEstado.textContent = msg;
        }
      };
      const safeDownloadName = (txt) => {
        return String(txt || '')
          .normalize('NFD')
          .replace(/[\u0300-\u036f]/g, '')
          .replace(/[\\\/:*?"<>|]+/g, '-')
          .replace(/\s+/g, '_')
          .replace(/_+/g, '_')
          .replace(/^_+|_+$/g, '')
          .slice(0, 120) || 'documento';
      };
      const textReportToHtml = (texto) => {
        const lines = String(texto || '').split(/\r?\n/);
        const blocks = [];
        lines.forEach((lineRaw) => {
          const line = String(lineRaw || '').trim();
          if (!line) {
            blocks.push('<p>&nbsp;</p>');
            return;
          }
          if (/^\d+\.\s+/.test(line)) {
            blocks.push(`<h2>${esc(line)}</h2>`);
            return;
          }
          blocks.push(`<p>${esc(line)}</p>`);
        });
        return blocks.join('');
      };
      const getValorInmuebleFinal = () => {
        const manual = parseFlexibleNumber(cfinalValorInmueble?.value || 0);
        if (manual > 0) return manual;
        return parseFlexibleNumber(afecValorBase?.value || 0);
      };
      const compactCellText = (value, maxLen = 140) => {
        const plain = String(value || '').replace(/\s+/g, ' ').trim();
        if (!plain) return 'N/A';
        return plain.length > maxLen ? `${plain.slice(0,maxLen-3).trim()}...` : plain;
      };
      const getPeritosActivosConsolidados = () => getPeritosFiltrados()
        .map((p, idx) => ({
          p,
          idx
        }))
        .filter(({
          p,
          idx
        }) => String(p?.estado || 'SI').toUpperCase() !== 'NO' && peritoTieneValoracionConsolidada(p, idx));
      const buildFactorDefinitionsText = () => {
        return activeVars(String(cfAfect?.value || '')).map((v) => {
          const codigo = String(v?.codigo_variable || '').trim();
          const nombre = String(v?.nombre_variable || '').trim();
          const definicion = String(v?.definicion_variable || '').trim();
          const alcance = String(v?.alcance_variable || '').trim();
          const evidencia = String(v?.evidencia_requerida || '').trim();
          return [
            `${codigo}. ${nombre}`,
            `Definición: ${definicion || 'No registrada.'}`,
            `Alcance: ${alcance || 'No registrado.'}`,
            `Evidencia mínima sugerida: ${evidencia || 'No registrada.'}`
          ].join('\n');
        }).join('\n\n');
      };
      const buildSubfactorDefinitionsText = () => {
        const af = String(cfAfect?.value || '');
        const subs = (getSubfMap()[af] || []).filter((r) => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI');
        return activeVars(af).map((v) => {
          const factorCode = String(v?.codigo_variable || '').trim();
          const factorName = String(v?.nombre_variable || '').trim();
          const lines = [`Subfactores asociados a ${factorCode} ${factorName}:`];
          subs
            .filter((sf) => String(sf?.codigo_variable_padre || '').trim() === factorCode)
            .forEach((sf) => {
              const codigo = String(sf?.codigo_subfactor || '').trim();
              const nombre = String(sf?.nombre_subfactor || '').trim();
              const definicion = String(sf?.definicion_subfactor || '').trim();
              const alcance = String(sf?.alcance_subfactor || '').trim();
              const evidencia = String(sf?.evidencia_requerida || '').trim();
              lines.push(`${codigo}. ${nombre}`);
              lines.push(`Definición: ${definicion || 'No registrada.'}`);
              lines.push(`Alcance: ${alcance || 'No registrado.'}`);
              lines.push(`Evidencia mínima sugerida: ${evidencia || 'No registrada.'}`);
            });
          return lines.join('\n');
        }).join('\n\n');
      };
      const buildFormulaDefinitionsTableHtml = () => {
        const rows = [
          ['Comparación pareada', 'a_ij', 'Comparar un factor o subfactor frente a otro usando la escala de Saaty.', 'Capturar el juicio relativo del consultado sobre qué componente tiene mayor importancia.', 'No se interpreta de manera aislada; es la base del cálculo AHP.'],
          ['Lambda máximo', 'lambda_max', 'Verificar qué tan cercana está la matriz a una consistencia ideal.', 'Controlar la coherencia global de la matriz.', 'Mientras más cercano esté a n, mejor comportamiento presenta la matriz.'],
          ['Índice de Consistencia', 'CI = (lambda_max - n) / (n - 1)', 'Medir la desviación de consistencia de la matriz.', 'Detectar contradicciones internas en los juicios comparativos.', 'Mientras más cercano a 0, mejor consistencia interna.'],
          ['Índice Aleatorio', 'RI', 'Servir como referencia teórica para el tamaño de la matriz.', 'Contrastar la inconsistencia observada con una base estadística.', 'No se optimiza; se usa como apoyo para calcular CR.'],
          ['Razón de Consistencia', 'CR = CI / RI', 'Verificar si la matriz es aceptablemente consistente.', 'Validar que el juicio experto tenga soporte metodológico suficiente.', 'Como regla general, CR inferior a 0.10 se considera admisible.'],
          ['Porcentaje final de afectación', '% afectación = SUMA(aporte global del subfactor x intensidad del subfactor)', 'Traducir la estructura cualitativa a una afectación económica agregada.', 'Expresar el efecto económico final del análisis.', 'Su resultado se lee como el porcentaje final aplicable sobre la base urbana.'],
          ['Valor del derecho de posesión', 'Valor final = avalúo urbano de referencia x % afectación final', 'Obtener la traducción monetaria del resultado integrado.', 'Cuantificar económicamente el derecho de posesión.', 'Se interpreta como el valor final propuesto en el dictamen.']
        ];
        return `<h2>Cuadro de Fórmulas y Expresiones del Modelo</h2>
      <table>
        <thead><tr><th>Componente</th><th>Fórmula</th><th>Para qué sirve</th><th>Qué persigue</th><th>Cómo se lee</th></tr></thead>
        <tbody>${rows.map((row)=>`<tr>${row.map((cell)=>`<td>${esc(cell)}</td>`).join('')}</tr>`).join('')}</tbody>
      </table>`;
      };
      const getIntensityMeta = (value) => {
        const n = Number(value || 0);
        if (n >= 1) return {
          label: 'Crítica',
          color: '#b91c1c',
          bg: '#fee2e2'
        };
        if (n >= 0.75) return {
          label: 'Severa',
          color: '#b45309',
          bg: '#fef3c7'
        };
        if (n >= 0.5) return {
          label: 'Moderada',
          color: '#1d4ed8',
          bg: '#dbeafe'
        };
        if (n >= 0.25) return {
          label: 'Leve',
          color: '#166534',
          bg: '#dcfce7'
        };
        return {
          label: 'Sin afectación',
          color: '#374151',
          bg: '#f3f4f6'
        };
      };
      const renderSemaforoBadge = (value) => {
        const meta = getIntensityMeta(value);
        return `<span style="display:inline-block;padding:2px 8px;border:1px solid ${meta.color};background:${meta.bg};color:${meta.color};border-radius:999px;font-weight:700;">${meta.label}</span>`;
      };
      const buildPeritoCalificacionText = () => {
        const af = String(cfAfect?.value || '');
        const vars = activeVars(af);
        const n = vars.length;
        const rows = getPeritosActivosConsolidados();
        if (!rows.length) return 'No se registran calificaciones consolidadas por consultado.';
        return rows.map(({
          p,
          idx
        }, rowIdx) => {
          const pid = peritoId(p, idx);
          const nombre = String(p?.nombre_perito || (`Consultado ${rowIdx+1}`)).trim();
          const profesion = String(p?.profesion || '').trim();
          const rol = String(p?.rol || '').trim();
          const factorTxt = vars.map((v, varIdx) => {
            const val = Number(getFactorValueByPerito(af, pid, 'N', varIdx, n) || 0);
            return `${String(v?.codigo_variable||('F'+(varIdx+1)))} ${(val*100).toFixed(2)}%`;
          }).join('; ');
          return `Consultado ${rowIdx+1}: ${nombre}${profesion?` (${profesion}`:''}${rol?`${profesion?', ':''}${rol}`:''}${(profesion||rol)?')':''}. Síntesis integrada individual de factores: ${factorTxt || 'Sin consolidado'}.`;
        }).join('\n');
      };
      const getPeritoNeutralFactorValues = (pid) => {
        const af = String(cfAfect?.value || '');
        const vars = activeVars(af);
        const n = vars.length;
        return vars.map((v, varIdx) => ({
          codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))).trim(),
          nombre: String(v?.nombre_variable || '').trim(),
          valor: Number(getFactorValueByPerito(af, pid, 'N', varIdx, n) || 0)
        }));
      };
      const buildReportTablesHtml = () => {
        const factorRows = getResumenCalificacionesDetalle();
        const subRows = getResumenSubfactores();
        const peritos = getPeritosActivosConsolidados();
        const valorBase = getValorInmuebleFinal();
        const selectedScenario = 'N';
        const selectedLabel = scenarioLabelLong(selectedScenario);
        const selectedKey = scenarioValueKey(selectedScenario);
        normalizeIntensidadState();
        const intensidadRows = subRows.map((row) => {
          const rowKey = `${row.factor_codigo}__${row.subfactor_codigo}`;
          const intensidad = clamp01(Number(intensidadState[selectedScenario]?.[rowKey] ?? getDefaultIntensityByNaturaleza('Directa')));
          const aporte = Number(row[`aporte_${selectedKey}`] || 0);
          return Object.assign({}, row, {
            intensidad,
            contrib: aporte * intensidad
          });
        });
        const totalPct = intensidadRows.reduce((acc, row) => acc + Number(row.contrib || 0), 0);
        const totalValor = valorBase > 0 ? valorBase * totalPct : 0;
        const factorHeaders = activeVars(String(cfAfect?.value || '')).map((v) => String(v?.codigo_variable || '').trim());
        const peritosTable = `<h2>Cuadro de Peritos Intervinientes</h2>
      <table>
        <thead><tr><th>#</th><th>Perito</th><th>Perfil</th><th>Documento</th></tr></thead>
        <tbody>${peritos.map(({p,idx},rowIdx)=>{
          const doc=[String(p?.tipo_documento||'').trim(),String(p?.numero_documento||'').trim()].filter(Boolean).join(' ');
          const perfil=[String(p?.profesion||'').trim(),String(p?.rol||'').trim()].filter(Boolean).join(' | ') || 'No reportado';
          return ` < tr >
          <
          td > ${
            rowIdx + 1
          } </td> <
        td > ${
          esc(String(p?.nombre_perito || ''))
        } </td> <
        td > ${
          esc(perfil)
        } </td> <
        td > ${
          esc(doc || 'No reportado')
        } </td> </
        tr > `;
      }).join('')
  } </tbody> <
  /table>`;
        const peritosCalifTable = `<h2>Cuadro Resumen de Calificación por Consultado</h2>
      <table>
        <thead><tr><th>#</th><th>Consultado</th><th>Profesion / rol</th>${factorHeaders.map((h)=>`<th>${esc(h)}</th>`).join('')}</tr></thead>
        <tbody>${peritos.map(({p,idx},rowIdx)=>{
          const pid=peritoId(p,idx);
          const perfil=[String(p?.profesion||'').trim(),String(p?.rol||'').trim()].filter(Boolean).join(' | ') || 'No reportado';
          const vals=getPeritoNeutralFactorValues(pid);
          return ` < tr >
          <
          td > ${
            rowIdx + 1
          } </td> <
        td > ${
          esc(String(p?.nombre_perito || ''))
        } </td> <
        td > ${
          esc(perfil)
        } </td>
        ${
          vals.map((it) => `<td>${(Number(it.valor||0)*100).toFixed(2)}%</td>`).join('')
        } <
        /tr>`;
      }).join('')
  } </tbody> </
  table > `;
  const factoresDefTable = ` < h2 > Cuadro Descriptivo de Factores </h2> <
  table >
    <
    thead > < tr > < th > Codigo </th><th>Factor</th > < th > Definicion sintetica </th><th>Valoracion integrada</th > </tr></thead >
    <
    tbody > ${
      activeVars(String(cfAfect?.value || '')).map((v, idx) => {
        const row = factorRows[idx] || {};
        return ` < tr >
    <
    td > ${
      esc(String(v?.codigo_variable || ''))
    } </td> <
    td > ${
      esc(String(v?.nombre_variable || ''))
    } </td> <
    td > ${
      esc(compactCellText(String(v?.definicion_variable || ''), 110))
    } </td> <
    td > ${
      (Number(row.n || 0) * 100).toFixed(2)
    } % </td> <
    /tr>`;
      }).join('')
    } </tbody> </
  table > `;
  const subfactoresDefTable = ` < h2 > Cuadro Descriptivo de Subfactores </h2> <
  table >
    <
    thead > < tr > < th > Factor </th><th>Codigo</th > < th > Subfactor </th><th>Definicion sintetica</th > < th > Valoracion integrada </th></tr > </thead> <
  tbody > ${
    ((getSubfMap()[String(cfAfect?.value || '')] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI')).map((sf) => {
      const row = subRows.find((x) => String(x.subfactor_codigo || '') === String(sf?.codigo_subfactor || '') && String(x.factor_codigo || '') === String(sf?.codigo_variable_padre || '')) || {};
      return ` < tr >
    <
    td > ${
      esc(String(sf?.codigo_variable_padre || ''))
    } </td> <
    td > ${
      esc(String(sf?.codigo_subfactor || ''))
    } </td> <
    td > ${
      esc(String(sf?.nombre_subfactor || ''))
    } </td> <
    td > ${
      esc(compactCellText(String(sf?.definicion_subfactor || ''), 110))
    } </td> <
    td > ${
      (Number(row.n || 0) * 100).toFixed(2)
    } % </td> <
    /tr>`;
    }).join('')
  } </tbody> </
  table > `;
  const consolidadoFactoresTable = ` < h2 > Cuadro Resumen de Incidencia de Factores </h2> <
  table >
    <
    thead > < tr > < th > Factor </th><th>Definicion sintetica</th > < th > Valoracion integrada </th><th>Lectura tecnica</th > </tr></thead >
    <
    tbody > ${
      activeVars(String(cfAfect?.value || '')).map((v, idx) => {
        const row = factorRows[idx] || {};
        const valor = Number(row.n || 0);
        const lectura = valor >= 0.40 ? 'Incidencia alta' : (valor >= 0.20 ? 'Incidencia media' : 'Incidencia complementaria');
        return ` < tr >
    <
    td > ${
      esc(String(v?.codigo_variable || ''))
    } - ${
      esc(String(v?.nombre_variable || ''))
    } </td> <
    td > ${
      esc(compactCellText(String(v?.alcance_variable || v?.definicion_variable || ''), 140))
    } </td> <
    td > ${
      (valor * 100).toFixed(2)
    } % </td> <
    td > ${
      lectura
    } </td> <
    /tr>`;
      }).join('')
    } </tbody> </
  table > `;
  const subfactoresDominantes = intensidadRows
    .slice()
    .sort((a, b) => Number(b.contrib || 0) - Number(a.contrib || 0))
    .slice(0, 8);
  const consolidadoSubfactoresTable = ` < h2 > Cuadro Resumen de Incidencia de Subfactores </h2> <
  table >
    <
    thead > < tr > < th > Factor </th><th>Subfactor</th > < th > Aporte global </th><th>Intensidad</th > < th > Contribucion </th><th>Semáforo</th > < th > Lectura tecnica </th></tr > </thead> <
  tbody > ${
    subfactoresDominantes.map((row) => {
      const lectura = Number(row.contrib || 0) >= 0.10 ? 'Dominante' : (Number(row.contrib || 0) >= 0.05 ? 'Relevante' : 'Complementario');
      return `<tr>
            <td>${esc(String(row.factor_codigo||''))}</td>
            <td>${esc(String(row.subfactor_codigo||''))} - ${esc(String(row.subfactor_nombre||''))}</td>
            <td>${formatPct(Number(row.aporte||0))}</td>
            <td>${Number(row.intensidad||0).toFixed(2)}</td>
            <td>${formatPct(Number(row.contrib||0))}</td>
            <td>${renderSemaforoBadge(Number(row.intensidad||0))}</td>
            <td>${lectura}</td>
          </tr>`;
    }).join('')
  } </tbody> </
  table > `;
  const intensidadTable = ` < h2 > Cuadro de Intensidad e Incidencia por Subfactor </h2> <
  table >
    <
    thead > < tr > < th > Factor </th><th>Subfactor</th > < th > Aporte global </th><th>Intensidad</th > < th > Contribucion </th><th>Semáforo</th > < th > Lectura </th></tr > </thead> <
  tbody > ${
    intensidadRows.map((row) => {
      const meta = getIntensityMeta(Number(row.intensidad || 0));
      return `<tr>
            <td>${esc(String(row.factor_codigo||''))}</td>
            <td>${esc(String(row.subfactor_codigo||''))} - ${esc(String(row.subfactor_nombre||''))}</td>
            <td>${formatPct(Number(row.aporte||0))}</td>
            <td>${Number(row.intensidad||0).toFixed(2)}</td>
            <td>${formatPct(Number(row.contrib||0))}</td>
            <td>${renderSemaforoBadge(Number(row.intensidad||0))}</td>
            <td>${meta.label}</td>
          </tr>`;
    }).join('')
  } </tbody> </
  table > `;
  const afectacionTable = ` < h2 > Cuadro de Resultados Finales </h2> <
  table >
    <
    thead > < tr > < th > Valor comercial base </th><th>% afectacion final</th > < th > Valor del derecho de posesion </th><th>Semáforo global</th > </tr></thead >
    <
    tbody > < tr >
    <
    td > ${
      valorBase > 0 ? esc(formatMoney(valorBase)) : '-'
    } </td> <
  td > ${
    formatPct(totalPct)
  } </td> <
  td > ${
    valorBase > 0 ? esc(formatMoney(totalValor)) : '-'
  } </td> <
  td > ${
    renderSemaforoBadge(totalPct >= 0.75 ? 1 : (totalPct >= 0.5 ? 0.75 : (totalPct >= 0.25 ? 0.5 : (totalPct > 0 ? 0.25 : 0))))
  } </td> </
  tr > </tbody > </
  table > `;
  const formulaTable = buildFormulaDefinitionsTableHtml();
  return peritosTable + factoresDefTable + formulaTable + subfactoresDefTable + consolidadoFactoresTable + consolidadoSubfactoresTable + intensidadTable + afectacionTable + peritosCalifTable;
  };
  const buildComparableRow = (idx) => ({
    nombre: `
  Comparable ${
    idx + 1
  }
  `,
    fuente: '',
    tipo_fuente: '',
    fecha_dato: '',
    ubicacion: '',
    tipo_inmueble: '',
    valor_base_comparable: '',
    valor_posesion_conocido: '',
    porcentaje_posesion_conocido: '',
    peso_p: '',
    peso_po: '',
    peso_n: '',
    similitud: '',
    confiabilidad: '',
    actualidad: '',
    soporte: '',
    observaciones: ''
  });
  let comparablesState = {
    mode: 'pct',
    rows: [buildComparableRow(0), buildComparableRow(1), buildComparableRow(2)],
    sujeto: {
      P: '',
      PO: '',
      N: ''
    }
  };
  try {
    const rawComparables = legacyNumeral9Enabled ? (JSON.parse(localStorage.getItem(comparablesStorageKey) || '{}') || {}) : {};
    if (rawComparables && typeof rawComparables === 'object') {
      comparablesState = Object.assign({}, comparablesState, rawComparables);
    }
  } catch (e) {}
  const normalizeComparablesState = () => {
    if (!comparablesState || typeof comparablesState !== 'object') comparablesState = {};
    comparablesState.mode = String(comparablesState.mode || 'pct').trim() === 'valor' ? 'valor' : 'pct';
    if (!Array.isArray(comparablesState.rows) || !comparablesState.rows.length) {
      comparablesState.rows = [buildComparableRow(0), buildComparableRow(1), buildComparableRow(2)];
    }
    comparablesState.rows = comparablesState.rows.map((row, idx) => Object.assign(buildComparableRow(idx), row || {}));
    comparablesState.sujeto = Object.assign({
      P: '',
      PO: '',
      N: ''
    }, comparablesState.sujeto || {});
  };
  normalizeComparablesState();
  const saveComparablesState = () => {
    if (!legacyNumeral9Enabled) return;
    normalizeComparablesState();
    try {
      localStorage.setItem(comparablesStorageKey, JSON.stringify(comparablesState));
    } catch (e) {}
  };
  const getAvaluoSeleccionado = () => {
    const k = String(cfinalExpedienteFuente?.value || '').trim();
    if (!k) return null;
    const list = Array.isArray(avaluosUrbanosSeed) ? avaluosUrbanosSeed : [];
    for (let i = 0; i < list.length; i += 1) {
      const it = list[i] || {};
      if (String(it.clave || '').trim() === k) return it;
    }
    return null;
  };
  const getAvaluoByClave = (clave) => {
    const k = String(clave || '').trim();
    if (!k) return null;
    const list = Array.isArray(avaluosUrbanosSeed) ? avaluosUrbanosSeed : [];
    for (let i = 0; i < list.length; i += 1) {
      const it = list[i] || {};
      if (String(it.clave || '').trim() === k) return it;
    }
    return null;
  };
  const parseFlexibleNumber = (raw) => {
    const txt = String(raw ?? '').trim();
    if (!txt) return 0;
    const clean = txt.replace(/\s+/g, '');
    const lastComma = clean.lastIndexOf(',');
    const lastDot = clean.lastIndexOf('.');
    if (lastComma >= 0 && lastDot >= 0) {
      if (lastComma > lastDot) {
        const normalized = clean.replace(/\./g, '').replace(',', '.');
        const n = Number(normalized);
        return Number.isFinite(n) ? n : 0;
      }
      const normalized = clean.replace(/,/g, '');
      const n = Number(normalized);
      return Number.isFinite(n) ? n : 0;
    }
    if (lastComma >= 0) {
      const normalized = clean.replace(/\./g, '').replace(',', '.');
      const n = Number(normalized);
      return Number.isFinite(n) ? n : 0;
    }
    const normalized = clean.replace(/,/g, '');
    const n = Number(normalized);
    return Number.isFinite(n) ? n : 0;
  };
  const formatMoney = (n) => {
    const v = Number(n || 0);
    return '$ ' + v.toLocaleString('es-CO', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  };
  const formatPct = (n) => `
  ${
    (Number(n || 0) * 100).toFixed(4)
  } % `;
  const clamp01 = (n) => {
    const v = Number(n);
    if (!Number.isFinite(v)) return 0;
    if (v < 0) return 0;
    if (v > 1) return 1;
    return v;
  };
  const avg = (arr) => {
    const vals = (Array.isArray(arr) ? arr : []).filter((v) => Number.isFinite(v));
    return vals.length ? vals.reduce((a, b) => a + b, 0) / vals.length : 0;
  };
  const stdev = (arr) => {
    const vals = (Array.isArray(arr) ? arr : []).filter((v) => Number.isFinite(v));
    if (vals.length < 2) return 0;
    const mu = avg(vals);
    const variance = vals.reduce((acc, v) => acc + Math.pow(v - mu, 2), 0) / (vals.length - 1);
    return Math.sqrt(Math.max(variance, 0));
  };
  const pearson = (xs, ys) => {
    const pairs = [];
    const xList = Array.isArray(xs) ? xs : [];
    const yList = Array.isArray(ys) ? ys : [];
    for (let i = 0; i < Math.min(xList.length, yList.length); i += 1) {
      const x = Number(xList[i]);
      const y = Number(yList[i]);
      if (Number.isFinite(x) && Number.isFinite(y)) pairs.push([x, y]);
    }
    if (pairs.length < 2) return null;
    const xVals = pairs.map((pair) => pair[0]);
    const yVals = pairs.map((pair) => pair[1]);
    const mx = avg(xVals);
    const my = avg(yVals);
    let num = 0,
      denX = 0,
      denY = 0;
    for (let i = 0; i < pairs.length; i += 1) {
      const dx = pairs[i][0] - mx;
      const dy = pairs[i][1] - my;
      num += dx * dy;
      denX += dx * dx;
      denY += dy * dy;
    }
    const den = Math.sqrt(denX * denY);
    if (den <= 0) return null;
    return num / den;
  };
  const getResultadosEscenarios = () => {
    const rows = getResumenCalificaciones();
    if (!rows.length) return null;
    const sum = (k) => rows.reduce((a, r) => a + Number(r[k] || 0), 0);
    const p = sum('p');
    const po = sum('po');
    const n = sum('n');
    return {
      P: p,
      PO: po,
      N: n,
      final: (p + po + n) / 3
    };
  };
  const getComparableWeightKey = (scenarioKey) => scenarioKey === 'PO' ? 'peso_po' : (scenarioKey === 'N' ? 'peso_n' : 'peso_p');
  const getComparablesScenarioStats = (scenarioKey, valorBase) => {
    normalizeComparablesState();
    const weightKey = getComparableWeightKey(scenarioKey);
    const mode = String(comparablesState.mode || 'pct');
    const parsedRows = comparablesState.rows.map((row, idx) => {
      const pctRaw = parseFlexibleNumber(row.porcentaje_posesion_conocido);
      const valorPosesion = parseFlexibleNumber(row.valor_posesion_conocido);
      const valorBaseComparable = parseFlexibleNumber(row.valor_base_comparable);
      let yPct = pctRaw > 0 ? pctRaw : null;
      let alerta = '';
      if (!(yPct > 0) && mode === 'valor' && valorPosesion > 0) {
        if (valorBaseComparable > 0) {
          yPct = (valorPosesion / valorBaseComparable) * 100;
        } else {
          alerta = 'Comparable incompleto: reporta valor de posesión, pero no trae valor base pleno dominio comparable.';
        }
      }
      if (!(yPct > 0) && mode === 'pct' && valorPosesion > 0 && valorBaseComparable > 0) {
        yPct = (valorPosesion / valorBaseComparable) * 100;
      }
      const peso = parseFlexibleNumber(row[weightKey]);
      const ratio = (yPct > 0 && peso > 0) ? (yPct / peso) : null;
      const wiRaw = [parseFlexibleNumber(row.similitud), parseFlexibleNumber(row.confiabilidad), parseFlexibleNumber(row.actualidad), parseFlexibleNumber(row.soporte)].filter((v) => v > 0);
      const wi = wiRaw.length ? avg(wiRaw) : 1;
      return {
        idx,
        nombre: String(row.nombre || `
  Comparable ${
    idx + 1
  }
  `),
        fuente: String(row.fuente || ''),
        tipoFuente: String(row.tipo_fuente || ''),
        pctRaw,
        valorPosesion,
        valorBaseComparable,
        yPct,
        peso,
        ratio,
        wi,
        alerta
      };
    });
    const validRows = parsedRows.filter((row) => row.yPct > 0 && row.peso > 0 && Number.isFinite(row.ratio));
    const ratios = validRows.map((row) => Number(row.ratio));
    const pesos = validRows.map((row) => Number(row.peso));
    const datos = validRows.map((row) => Number(row.yPct));
    const corr = validRows.length >= 3 ? pearson(pesos, datos) : null;
    const rm = avg(ratios);
    const rmPond = (validRows.length ? (validRows.reduce((acc, row) => acc + (Number(row.ratio || 0) * Number(row.wi || 1)), 0) / validRows.reduce((acc, row) => acc + Number(row.wi || 1), 0)) : 0);
    const ratioSd = stdev(ratios);
    const cvRatio = (rm && ratioSd) ? (ratioSd / Math.abs(rm)) : null;
    const pesoSujeto = parseFlexibleNumber((comparablesState.sujeto || {})[scenarioKey]);
    const ratioUsado = rmPond > 0 ? rmPond : rm;
    let estimadoPct = (ratioUsado > 0 && pesoSujeto > 0) ? (ratioUsado * pesoSujeto) : 0;
    if (estimadoPct > 100) estimadoPct = 100;
    if (estimadoPct < 0) estimadoPct = 0;
    const estimadoValor = valorBase > 0 ?
      (valorBase * (estimadoPct / 100)) :
      0;
    const valorAjustadoPropietario = valorBase > 0 ? (valorBase - estimadoValor) : 0;
    const comparablesConAtipicos = parsedRows.map((row) => {
      if (!(row.ratio > 0) || !(ratioSd > 0) || !(rm > 0)) return Object.assign({}, row, {
        zRatio: null,
        atipico: false
      });
      const z = (Number(row.ratio) - rm) / ratioSd;
      return Object.assign({}, row, {
        zRatio: z,
        atipico: Math.abs(z) > 2
      });
    });
    let lectura = '';
    if (validRows.length === 0) {
      lectura = 'Sin comparables válidos. Usar AHP como estimación principal.';
    } else if (validRows.length === 1) {
      lectura = 'Referencia individual no concluyente. No calcular correlación robusta.';
    } else if (validRows.length === 2) {
      lectura = 'Ratio preliminar. Muestra insuficiente para correlación robusta.';
    } else {
      lectura = 'Validación básica con comparables. ';
      if (Number.isFinite(corr)) {
        if (corr >= 0.8) lectura += 'Correlación alta. ';
        else if (corr >= 0.6) lectura += 'Correlación razonable. ';
        else if (corr >= 0.4) lectura += 'Correlación débil. ';
        else if (corr >= 0) lectura += 'Correlación baja. ';
        else lectura += 'Correlación negativa: revisar factores inversos o comparables. ';
      }
      if (Number.isFinite(cvRatio)) {
        if (cvRatio <= 0.25) lectura += 'Ratios homogéneos.';
        else if (cvRatio <= 0.4) lectura += 'Dispersión moderada.';
        else if (cvRatio <= 0.6) lectura += 'Alta dispersión.';
        else lectura += 'Dispersión crítica.';
      }
    }
    return {
      mode,
      weightKey,
      parsedRows: comparablesConAtipicos,
      validRows,
      corr,
      rm,
      rmPond,
      ratioSd,
      cvRatio,
      pesoSujeto,
      estimado: estimadoPct,
      estimadoValor,
      estimadoPct,
      valorAjustadoPropietario,
      lectura
    };
  };
  const getEntregableActual = () => entregableSeed?.[String(cfAfect?.value || '')] || null;
  const peritoPeso = (p) => {
    const n = Number(p?.peso ?? 1);
    return Number.isFinite(n) && n > 0 ? n : 1;
  };
  const weightedAvg = (pairs) => {
    const clean = (Array.isArray(pairs) ? pairs : []).filter(x => Number.isFinite(Number(x?.value)) && Number.isFinite(Number(x?.weight)) && Number(x.weight) > 0);
    if (!clean.length) return 0;
    const sumW = clean.reduce((a, b) => a + Number(b.weight || 0), 0);
    if (sumW <= 0) return 0;
    return clean.reduce((a, b) => a + (Number(b.value || 0) * Number(b.weight || 0)), 0) / sumW;
  };
  const geometricMean = (values) => {
    const clean = (Array.isArray(values) ? values : []).map(v => Number(v)).filter(v => Number.isFinite(v) && v > 0);
    if (!clean.length) return 0;
    const logSum = clean.reduce((acc, v) => acc + Math.log(v), 0);
    return Math.exp(logSum / clean.length);
  };
  const arithmeticMean = (values) => {
    const clean = (Array.isArray(values) ? values : []).map(v => Number(v)).filter(v => Number.isFinite(v));
    if (!clean.length) return 0;
    return clean.reduce((acc, v) => acc + v, 0) / clean.length;
  };
  const medianValue = (values) => {
    const clean = (Array.isArray(values) ? values : []).map(v => Number(v)).filter(v => Number.isFinite(v)).sort((a, b) => a - b);
    if (!clean.length) return 0;
    const mid = Math.floor(clean.length / 2);
    return clean.length % 2 ? clean[mid] : ((clean[mid - 1] + clean[mid]) / 2);
  };
  const scenarioLabelLong = () => 'Neutral (N)';
  const scenarioValueKey = () => 'n';
  const peritoTieneValoracionConsolidada = (p, idx) => {
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    const pid = peritoId(p, idx);
    if (!pid || !vars.length) return false;
    return ['N'].some((scenarioKey) => {
      const n = vars.length;
      return vars.some((v, varIdx) => {
        const val = Number(getFactorValueByPerito(af, pid, scenarioKey, varIdx, n) || 0);
        return Number.isFinite(val) && val > 0;
      });
    });
  };
  const getPeritoScenarioBreakdown = (pid, scenarioKey) => {
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    const n = vars.length;
    if (!pid || !vars.length) return '';
    return vars.map((v, varIdx) => {
      const val = Number(getFactorValueByPerito(af, pid, scenarioKey, varIdx, n) || 0);
      return `
  ${
    String(v?.codigo_variable || ('F' + (varIdx + 1)))
  }
  ${
    (val * 100).toFixed(2)
  } % `;
    }).join(' | ');
  };
  const buildPeritosInformeBlock = (neutralFactorRows) => {
    const rows = getPeritosActivosConsolidados();
    if (!rows.length) return 'No se registran peritos activos con calificación consolidada en el módulo. La relación detallada de intervinientes se incorporará en cuadro anexo cuando exista consolidación válida.';
    const nombres = rows.map(({
      p,
      idx
    }) => {
      const nombre = String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim();
      const profesion = String(p?.profesion || 'N/A').trim() || 'N/A';
      const rol = String(p?.rol || 'N/A').trim() || 'N/A';
      return `
  ${
    nombre
  }(${
    profesion
  }, ${
    rol
  })`;
    }).join('; ');
    return `
  Intervinieron ${
    rows.length
  }
  consultados con registro activo y calificación consolidada.La individualización de los intervinientes se presenta en el cuadro anexo de peritos.Consultados considerados: ${
    nombres
  }.
  `;
  };
  const buildIntensityReportText = () => {
    // Generador heredado deshabilitado: contenia intensidades automaticas y texto de un
    // expediente particular. El informe autoritativo se construye exclusivamente en el
    // numeral 10 desde la version cerrada del numeral 9 y el contexto persistido en 6.4.
    return '';
    const factorRows = getResumenCalificacionesDetalle();
    const subRows = getResumenSubfactores();
    if (!factorRows.length || !subRows.length) return cfinalBaseText || '';
    normalizeIntensidadState();
    const valorBase = getValorInmuebleFinal();
    const selectedScenario = 'N';
    const selectedMeta = {
      key: selectedScenario,
      txt: scenarioLabelLong(selectedScenario)
    };
    const statsByScenario = {};
    const varsNaturalezaMap = {};
    activeVars(String(cfAfect?.value || '')).forEach((v) => {
      varsNaturalezaMap[String(v?.codigo_variable || '').trim()] = String(v?.naturaleza_variable || 'Directa');
    });
    ['N'].forEach((scenario) => {
      const key = scenarioValueKey(scenario);
      const rows = subRows.map((row) => {
        const rowKey = `
  ${
    row.factor_codigo
  }
  __${
    row.subfactor_codigo
  }
  `;
        let intensidadStored = intensidadState[scenario]?.[rowKey];
        if (intensidadStored === undefined || intensidadStored === null || intensidadStored === '') {
          intensidadStored = getDefaultIntensityByNaturaleza(varsNaturalezaMap[String(row.factor_codigo || '').trim()] || 'Directa');
        }
        const intensidad = clamp01(Number(intensidadStored ?? 0));
        const aporte = Number(row[`
  aporte_${
    key
  }
  `] || 0);
        const contrib = aporte * intensidad;
        return Object.assign({}, row, {
          rowKey,
          intensidad,
          aporteEsc: aporte,
          contribEsc: contrib
        });
      });
      const totalPct = rows.reduce((acc, row) => acc + Number(row.contribEsc || 0), 0);
      const valorAfectacion = valorBase > 0 ? valorBase * totalPct : 0;
      statsByScenario[scenario] = {
        rows,
        totalPct,
        valorAfectacion
      };
    });
    const selectedStats = statsByScenario[selectedScenario] || {
      totalPct: 0,
      valorAfectacion: 0
    };
    const neutralStats = statsByScenario.N || {
      totalPct: 0,
      valorAfectacion: 0,
      rows: []
    };
    const av = getAvaluoSeleccionado();
    const avClave = String(av?.clave || '').trim();
    const avCons = String(av?.consecutivo || '').trim();
    const avSol = String(av?.solicitante || '').trim();
    const avDest = String(av?.destinatario || '').trim();
    const avDer = String(av?.tipo_derecho || '').trim();
    const avFin = String(av?.finalidad || '').trim();
    const avBase = String(av?.base_valor || '').trim();
    const met = getMetodologiaStats();
    const factorDefinitionsText = buildFactorDefinitionsText();
    const subfactorDefinitionsText = buildSubfactorDefinitionsText();
    const neutralTopFactors = factorRows.slice().sort((a, b) => Number(b.n || 0) - Number(a.n || 0)).map((r) => `
  ${
    r.codigo
  }
  ${
    (Number(r.n || 0) * 100).toFixed(2)
  } % `).join('; ');
    const neutralTopSubf = neutralStats.rows.slice().sort((a, b) => Number(b.contribEsc || 0) - Number(a.contribEsc || 0)).slice(0, 8).map((r) => `
  ${
    r.factor_codigo
  }
  /${r.subfactor_codigo} aporte ${formatPct(r.aporteEsc)} x intensidad ${r.intensidad.toFixed(2)} = ${formatPct(r.contribEsc)}`).join('; ');
  const peritosBlock = buildPeritosInformeBlock(factorRows);
  const adopcionTxt = `Para la conclusión monetaria final del dictamen, la afectación consolidada resultante es ${formatPct(selectedStats.totalPct || 0)} y el valor del derecho de posesión asciende a ${valorBase>0?formatMoney(selectedStats.valorAfectacion || 0):'Sin base monetaria cargada'}.`;
  return `1. Objeto del dictamen y alcance del avalúo
El presente dictamen tiene por objeto estimar el valor del derecho de posesión que recae sobre el inmueble objeto de estudio, entendido como un derecho de contenido económico distinto del dominio, cuya cuantificación se realiza a partir del avalúo urbano de referencia y de la afectación que sobre dicho valor genera la situación posesoria analizada. El alcance de este trabajo comprende la valoración técnica, jurídica y metodológica de la posesión, con fines de presentación pericial ante despacho judicial.

2. Antecedentes del caso y relación con el avalúo urbano
Identificacion del expediente: ${avClave || 'N/A'}${avCons ? ' | consecutivo: '+avCons : ''}.
Solicitante: ${avSol || 'N/A'}.
Destinatario: ${avDest || 'N/A'}.
Tipo de derecho: ${avDer || 'N/A'}.
Finalidad declarada: ${avFin || 'N/A'}.
Base de valor: ${avBase || 'N/A'}.
El presente análisis se apoya en un avalúo urbano de referencia, el cual constituye la base económica sobre la cual se determina el porcentaje de afectación atribuible al derecho de posesión. En consecuencia, el avalúo de posesión no sustituye el avalúo urbano, sino que lo complementa mediante una lectura pericial específica sobre la condición posesoria.
De acuerdo con la información suministrada para el caso concreto, dentro del proceso ejecutivo a continuación de verbal radicado 13-001-31-03-001-2022-00048-00, promovido por SOLUCIONES COMERCIALES Y CONSTRUCTIVAS SAS SK&C SAS contra SIXTA TULIA HIGUERA DE CONEO, los titulares del dominio celebraron con los ocupantes un acuerdo orientado a que estos realizaran un pago y, una vez cumplida esa prestación, se procediera al traslado de la propiedad. Sin embargo, llegada la fecha pactada, se presentó incumplimiento por parte de los ocupantes, situación que, según se informa, fue dejada en constancia ante notaría, lo que dio paso a la activación de actuaciones judiciales encaminadas a perseguir la situación posesoria recaída sobre el inmueble.
Obra igualmente referencia a la diligencia de secuestro practicada el 21 de mayo de 2024 sobre el bien inmueble identificado con folio de matrícula inmobiliaria 060-260018, ubicado en el barrio Bruselas, Diagonal 23 No. 44-72 de Cartagena. En dicha actuación se dejó constancia de que el inmueble corresponde a un lote de terreno, con portón de acceso, cerramiento delantero en concreto, completamente enmontado, deshabitado y sin ninguna clase de construcción en su interior, aspecto de especial relevancia para este dictamen, pues delimita que la valoración no recae sobre edificaciones, unidades construidas o mejoras autónomas de gran magnitud, sino sobre la posesión material ejercida respecto de un terreno sin desarrollar.
Conforme al acta referida, durante la diligencia se constató la coincidencia entre la ubicación física, los linderos y las referencias documentales del inmueble, no se presentó oposición legal a la práctica de la medida y, en consecuencia, se decretó y materializó el secuestro del bien, haciéndose entrega formal a la secuestre designada. Posteriormente, mediante auto de 9 de abril de 2026, el Juzgado Primero Civil del Circuito de Cartagena agregó al expediente el despacho comisorio diligenciado, negó la solicitud de fijación de fecha para remate y requirió a la parte actora para allegar el avalúo de la posesión perseguida, precisando que en el expediente solo reposaba un avalúo comercial del inmueble como si lo perseguido fuera el dominio, cuando en realidad el objeto de las medidas cautelares correspondía al derecho de posesión material.
Ese contexto es determinante para el presente dictamen, porque fija con claridad el objeto de valoración: no se trata del avalúo del derecho de dominio del inmueble, sino del avalúo del derecho o situación posesoria que ha sido objeto de embargo y secuestro y que, según la providencia judicial, deberá contar con valoración propia por ser patrimonialmente distinta del dominio. Por ello, la base urbana del lote opera como referente económico inicial, mientras que el componente cualitativo-pericial se orienta a estimar el valor atribuible a la posesión perseguida dentro del proceso.

3. Fundamento jurídico del derecho de posesión
El fundamento jurídico del presente análisis parte de reconocer que la posesión, aunque no se confunde con el dominio, sí constituye una situación de hecho con consecuencias jurídicas y contenido económico propio. En el plano procesal, el soporte principal se encuentra en el artículo 593 del Código General del Proceso, norma que regula la forma de practicar embargos y que, en su numeral 3, prevé expresamente que el embargo de la posesión sobre bienes muebles o inmuebles se consuma mediante el secuestro. Esta previsión es especialmente relevante para el presente dictamen, porque muestra que el ordenamiento procesal colombiano no trata la posesión como un dato irrelevante o meramente material, sino como una situación jurídicamente aprehensible, susceptible de medida cautelar y, por tanto, susceptible de apreciación económica en sede judicial.
La misma disposición refuerza esa conclusión al distinguir la posesión de otras categorías patrimoniales, y al lado de ella el Código General del Proceso contempla reglas complementarias para la efectividad de cautelas sobre mejoras, cosechas y situaciones posesorias vinculadas a inmuebles. En esa medida, la ley procesal reconoce que, aun cuando el poseedor no ostente título de dominio inscrito, su relación material con el bien puede generar efectos patrimoniales concretos, oponibles y judicialmente relevantes. Para fines periciales, esa habilitación normativa sirve de apoyo para sostener que la posesión puede ser identificada, descrita, jerarquizada y finalmente traducida a una expresión económica razonada.
Desde la perspectiva constitucional y jurisprudencial, la Sentencia C-750 de 2015 de la Corte Constitucional ofrece un soporte interpretativo importante, pues destaca que la posesión no pierde protección jurídica por el solo hecho de diferenciarse de la propiedad. En esa decisión, la Corte explicó que el carácter fáctico de la posesión deriva justamente de su manifestación en la realidad material y precisó, en lo pertinente, que la posesión puede ser protegida por su vínculo con el derecho de propiedad reconocido en el artículo 58 de la Constitución. Si bien esa sentencia se produjo en un contexto distinto al estrictamente cautelar, su doctrina resulta útil para este dictamen porque reafirma que el hecho posesorio no es jurídicamente neutro, sino una circunstancia que el ordenamiento debe salvaguardar cuando produce consecuencias patrimoniales verificables.
En consecuencia, el sustento jurídico del avalúo del derecho de posesión descansa en una doble base: de una parte, la habilitación procesal expresa que permite cautelar la posesión y tratarla como objeto de actuación judicial; y de otra, la comprensión constitucional según la cual el hecho posesorio merece protección por su conexión con el sistema de propiedad y con los efectos jurídicos que de él se desprenden. Bajo esa premisa, este dictamen no equipara posesión y dominio, pero sí reconoce que la posesión consolidada, probada y jurídicamente analizable puede ser objeto de valoración técnica para establecer su incidencia económica sobre el inmueble examinado.
Aplicado al asunto objeto de estudio, lo anterior permite sostener que, si existió un acuerdo para transferir el dominio condicionado al pago de una suma por parte de quienes ocupaban el lote, y ese pago no se produjo en la oportunidad pactada, la situación material de los ocupantes no se transforma por sí misma en propiedad, pero sí deja subsistente una realidad posesoria susceptible de ser objeto de medidas judiciales y de apreciación pericial. La constancia notarial del incumplimiento, sumada a las actuaciones de secuestro y a la tramitación judicial posterior, sirven entonces para contextualizar por qué la litis no se proyecta sobre la venta perfeccionada del bien, sino sobre la valoración de la posesión como situación de hecho con efectos patrimoniales dentro del proceso.
Bajo esa lectura, el entregable debe dejar claro que la eventual realización judicial recae sobre la posesión o sobre los efectos económicos asociados a ella, y no sobre una transferencia voluntaria ya consumada del derecho de dominio. Esa precisión no solo surge de la reconstrucción fáctica del caso, sino que fue expresamente reiterada por el despacho judicial al indicar, en auto de 9 de abril de 2026, que el avalúo obrante sobre el inmueble no resultaba suficiente porque estaba referido al bien como si lo perseguido fuese el dominio, cuando en realidad el objeto de embargo, secuestro y futura subasta pública corresponde al derecho de posesión material, tratándose de derechos disímiles que desde el punto de vista patrimonial deben tener valores diferentes.
La precisión anterior es todavía más importante en este caso por tratarse, según el acta de secuestro, de un lote sin construcciones, deshabitado y cubierto de vegetación, de modo que la valoración no incorpora edificaciones ni desarrollos físicos relevantes, sino exclusivamente la incidencia económica derivada de la ocupación, el control material y el marco jurídico-procesal que rodea esa posesión. Así, el presente dictamen se integra de manera directa con la orden judicial de allegar el avalúo de la posesión perseguida, a fin de contar con un soporte técnico idóneo antes de cualquier señalamiento de remate.

4. Fundamento metodológico del avalúo de posesión
La metodología adoptada toma como punto de partida el avalúo urbano del inmueble, entendido como base económica de referencia, y sobre ese valor incorpora una lectura específica del hecho posesorio. Esa lectura no se construye de manera intuitiva ni discrecional, sino a partir de una estructura previa de factores y subfactores diseñada para captar los componentes jurídicos, probatorios, materiales y de riesgo que inciden en el valor del derecho de posesión.
En términos operativos, el modelo se desarrolla en dos niveles sucesivos. En un primer nivel, los consultados intervinientes califican comparativamente los factores principales y, dentro de cada factor, los subfactores que lo integran. Estas calificaciones no consisten en asignar una nota libre, sino en realizar juicios pareados de importancia relativa, con base en la escala fundamental de Saaty. De esta manera, cada consultado expresa qué componente considera más determinante frente a otro dentro de la estructura del caso, y en qué grado.
En un segundo nivel, esas valoraciones individuales se integran mediante el Proceso Analítico Jerárquico (AHP), lo que permite obtener pesos relativos técnicamente consistentes para cada factor y subfactor. Posteriormente, sobre esos pesos se aplica una capa adicional de intensidad pericial, orientada a traducir la jerarquización cualitativa a una afectación económica concreta. Así, el modelo distingue entre dos preguntas metodológicas distintas pero complementarias: primero, qué tan importante es cada componente dentro de la estructura posesoria; y segundo, qué tan afectado o fortalecido se encuentra ese componente en el caso analizado.
La utilidad de este diseño es que conserva trazabilidad completa sobre el origen de la calificación, pues identifica qué evaluó cada consultado, cómo se consolidó esa información y cuál fue el control de consistencia del ejercicio. En ese sentido, el modelo no reemplaza el juicio experto, sino que lo organiza, lo hace comparable, controla su coherencia y permite llevarlo de manera razonada a una conclusión económica verificable. El objetivo metodológico final es producir un resultado explicable, reproducible y apto para sustentar técnicamente el avalúo del derecho de posesión ante autoridad judicial.

5. Peritos intervinientes
${peritosBlock}

6. Definición de factores
Los factores adoptados para valorar el derecho de posesión corresponden a dimensiones autónomas y complementarias del fenómeno posesorio. Su formulación busca separar la madurez del hecho posesorio, la calidad del soporte probatorio, el control material del inmueble y la exposición a contingencias jurídicas, de manera que cada bloque conserve un alcance propio y técnicamente explicable.
${factorDefinitionsText}

7. Explicación del modelo AHP aplicado
La metodología AHP se empleó para ordenar y jerarquizar factores y subfactores mediante comparaciones pareadas emitidas por los consultados intervinientes. El análisis se documenta como una integración razonada de juicios expertos sobre la importancia relativa de cada componente. El bloque de factores y el bloque derivado de subfactores fue sometido a control de consistencia interna mediante lambda máximo, índice de consistencia (CI), índice aleatorio (RI) y razón de consistencia (CR). En el consolidado actual, los factores registran CR promedio de ${met.factor_cr_prom.toFixed(4)} y los subfactores CR promedio de ${met.subf_cr_prom.toFixed(4)}. Las principales expresiones y fórmulas aplicadas se desarrollan en cuadro anexo, con indicación de su finalidad técnica y forma de lectura.

8. Definición de subfactores
Los subfactores desagregan cada factor en aspectos concretos, observables y verificables dentro del expediente y la inspección pericial. Su función es precisar qué hechos, pruebas, conductas o riesgos específicos fueron considerados dentro de cada bloque temático del modelo.
${subfactorDefinitionsText}

9. Proceso de calificación y jerarquización
La calificación se realizó mediante juicios comparativos entre factores y, posteriormente, entre subfactores asociados a cada factor, aplicando la escala fundamental de Saaty. Cada consultado emitió su valoración individual y esa información fue consolidada bajo una lectura integrada, conservando la trazabilidad de la intervención experta. La síntesis individual de la calificación por consultado se presenta al final del entregable, en cuadro anexo de calificación por consultado, donde se identifica la participación relativa asignada a cada factor por cada interviniente.

10. Consolidación de resultados
La afectación consolidada es de ${formatPct(neutralStats.totalPct || 0)} sobre la base analizada.
El equivalente económico consolidado corresponde a ${valorBase>0?formatMoney(neutralStats.valorAfectacion || 0):'Sin base monetaria cargada'}.
La distribución integrada por factores y la incidencia de los subfactores se presentan en cuadros anexos de consolidación, intensidad e incidencia, donde se discrimina para cada componente su aporte global, la intensidad aplicada, la contribución final y la lectura técnica correspondiente.

11. Tabla de afectación o coeficiente resultante
La afectación económica final se determina mediante la expresión: porcentaje final de afectación = SUMA(aporte global del subfactor x intensidad del subfactor). Esta segunda capa permite traducir la estructura AHP a un porcentaje económico final de afectación, susceptible de ser aplicado sobre la base urbana de referencia para obtener el valor del derecho de posesión. Como apoyo a la lectura pericial, el entregable incorpora un cuadro de intensidad por subfactor y un semáforo técnico que clasifica la incidencia en rangos de afectación sin afectación, leve, moderada, severa y crítica.

12. Determinación del valor final del derecho de posesión
${adopcionTxt}
La expresión de cierre utilizada es: valor del derecho de posesión = avalúo urbano de referencia x porcentaje final de afectación.

13. Conclusiones periciales
El resultado expuesto corresponde a una lectura metodológicamente trazable del conflicto posesorio, construida con juicios expertos, control de consistencia AHP y una segunda capa de intensidad pericial orientada a traducir la estructura cualitativa en un porcentaje económico de afectación. La valoración así obtenida permite sustentar técnicamente un resultado final verificable, acompañado de trazabilidad metodológica, soporte jurídico y lectura pericial integrada sobre el derecho de posesión objeto del dictamen.`;
  };
  let cfForceEdit = false;
  const setCfView = (view) => {
    const v = view === 'resumen' ? 'resumen' : 'matrix';
    if (cfPanelMatrix) cfPanelMatrix.style.display = (v === 'matrix') ? '' : 'none';
    if (cfPanelResumen) cfPanelResumen.style.display = (v === 'resumen') ? '' : 'none';
    if (cfViewMatrix) {
      cfViewMatrix.classList.toggle('btn-primary', v === 'matrix');
      cfViewMatrix.classList.toggle('btn-outline-primary', v !== 'matrix');
    }
    if (cfViewResumen) {
      cfViewResumen.classList.toggle('btn-primary', v === 'resumen');
      cfViewResumen.classList.toggle('btn-outline-primary', v !== 'resumen');
    }
  };

  const esc = (v) => String(v ?? '').replace(/[&<>"]/g, s => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;'
  } [s]));
  const num = (v) => {
    const x = Number(String(v ?? '0').replace(',', '.'));
    return Number.isFinite(x) && x > 0 ? x : 1;
  };
  const getVarsMap = () => {
    try {
      return JSON.parse(document.getElementById('vc_variables_por_afectacion_json')?.value || '{}') || {};
    } catch (e) {
      return {};
    }
  };
  const getAllVars = (af) => Array.isArray(getVarsMap()[af]) ? getVarsMap()[af] : [];
  const factorOrderValue = (row, fallback) => {
    const oi = parseInt(row?.orden_importancia, 10);
    if (Number.isFinite(oi) && oi > 0) return oi;
    const ov = parseInt(row?.orden_variable, 10);
    if (Number.isFinite(ov) && ov > 0) return ov + 1000;
    return fallback + 2000;
  };
  const sortFactorRows = (rows) => rows.slice().map((row, idx) => ({
    row,
    idx
  })).sort((a, b) => {
    const da = factorOrderValue(a.row, a.idx) - factorOrderValue(b.row, b.idx);
    return da !== 0 ? da : a.idx - b.idx;
  });
  const savedFactorMatrixSize = (af) => {
    const target = String(af || '').trim();
    const source = (savedResults && typeof savedResults === 'object') ? savedResults : {};
    let found = 0;
    Object.keys(source).forEach((k) => {
      if (found) return;
      const row = source[k];
      const rowAf = String(row?.afectacion || String(k).split('__')[0] || '').trim();
      const matrix = Array.isArray(row?.matrix) ? row.matrix : null;
      if (rowAf === target && matrix && matrix.length >= 4 && matrix.length <= 6) {
        found = matrix.length;
      }
    });
    return found;
  };
  const orderedActiveFactorEntries = (af) => {
    const rows = getAllVars(af);
    let entries = rows.map((row, idx) => ({
        row,
        idx
      }))
      .filter((entry) => String(entry.row?.variable_activa || 'SI').toUpperCase() === 'SI');
    if (String(af || '').trim() === 'posesion') {
      entries = sortFactorRows(entries.map((entry) => entry.row)).map((sorted) => {
        const idx = rows.indexOf(sorted.row);
        return {
          row: sorted.row,
          idx: idx >= 0 ? idx : sorted.idx
        };
      });
      const savedSize = savedFactorMatrixSize(af);
      if (savedSize >= 4 && savedSize < entries.length) {
        entries = entries.slice(0, savedSize);
      }
    }
    return entries;
  };
  const getPeritos = () => {
    try {
      return JSON.parse(document.getElementById('vc_peritos_json')?.value || '[]') || [];
    } catch (e) {
      return [];
    }
  };
  const filterPeritosByEscenario = (rows, escenario) => {
    return (Array.isArray(rows) ? rows : []).filter((p, idx) => String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '');
  };
  const avpIsActive = () => String(window.location.search || '').includes('ruta=valuatoria-avaluo-posesion') || String(document.body?.getAttribute('data-avp') || '') === '1';
  const avpPeritoKey = (nombre) => String(nombre || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
  const avpPeritosScopeKeyCalc = () => {
    const ref = String(document.getElementById('vc_avaluo_referencia_actual')?.value || document.getElementById('cfinal_expediente_fuente')?.value || '').trim();
    return 'avp_peritos_informe_' + (ref || 'sin_referencia');
  };
  const avpSelectedPeritoKeysCalc = () => {
    try {
      const raw = String(localStorage.getItem(avpPeritosScopeKeyCalc()) || '').trim();
      if (!raw) return null;
      const arr = JSON.parse(raw);
      return Array.isArray(arr) ? arr.map(avpPeritoKey).filter(Boolean) : null;
    } catch (e) {
      return null;
    }
  };
  const getPeritosFiltrados = () => {
    const all = getPeritos();
    if (!avpIsActive()) return all;
    const selected = avpSelectedPeritoKeysCalc();
    if (!selected) return all;
    const set = new Set(selected);
    return all.filter((p) => set.has(avpPeritoKey(p?.nombre_perito || '')));
  };
  const activeVars = (af) => orderedActiveFactorEntries(af).map((entry) => entry.row);
  var buildIdentity = (n) => Array.from({
    length: n
  }, (_, i) => Array.from({
    length: n
  }, (_, j) => i === j ? 1 : 1));
  var cloneMatrix = (A) => Array.isArray(A) ? A.map((row) => Array.isArray(row) ? row.slice() : []) : [];
  var projectMatrixByIndexes = (A, indexes) => {
    if (!Array.isArray(A) || !Array.isArray(indexes) || !indexes.length) return null;
    const maxIdx = Math.max(...indexes);
    if (A.length <= maxIdx) return null;
    const projected = indexes.map((i) => indexes.map((j) => {
      if (i === j) return 1;
      const v = Number(A?.[i]?.[j]);
      return Number.isFinite(v) && v > 0 ? v : 1;
    }));
    return projected;
  };
  var getActiveVarIndexes = (af) => orderedActiveFactorEntries(af).map((entry) => entry.idx);
  var getProjectedFactorMatrix = (af, A) => {
    const active = activeVars(af);
    const n = active.length;
    if (!Array.isArray(A)) return {
      matrix: buildIdentity(n),
      recalculated: false
    };
    if (A.length === n && A.every((row) => Array.isArray(row) && row.length === n)) {
      return {
        matrix: cloneMatrix(A),
        recalculated: false
      };
    }
    const indexes = getActiveVarIndexes(af);
    const projected = projectMatrixByIndexes(A, indexes);
    if (projected && projected.length === n) {
      return {
        matrix: projected,
        recalculated: true
      };
    }
    return {
      matrix: buildIdentity(n),
      recalculated: false
    };
  };
  var getAllSubfRows = (af, pad) => ((getSubfMap()[af] || [])
    .filter(r => String(r?.codigo_variable_padre || '').trim() === String(pad || '').trim())
    .sort((a, b) => Number(a?.orden_subfactor || 0) - Number(b?.orden_subfactor || 0)));
  var getActiveSubfIndexes = (af, pad) => {
    const all = getAllSubfRows(af, pad);
    const idxs = [];
    all.forEach((row, idx) => {
      if (String(row?.subfactor_activo || 'SI').toUpperCase() === 'SI') idxs.push(idx);
    });
    return idxs;
  };
  var getProjectedSubfactorMatrix = (af, pad, A) => {
    const subs = ((getSubfMap()[af] || [])
      .filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || '').trim() === String(pad || '').trim())
      .sort((a, b) => Number(a?.orden_subfactor || 0) - Number(b?.orden_subfactor || 0)));
    const n = subs.length;
    if (!Array.isArray(A)) return {
      matrix: buildIdentity(n),
      recalculated: false
    };
    if (A.length === n && A.every((row) => Array.isArray(row) && row.length === n)) {
      return {
        matrix: cloneMatrix(A),
        recalculated: false
      };
    }
    const indexes = getActiveSubfIndexes(af, pad);
    const projected = projectMatrixByIndexes(A, indexes);
    if (projected && projected.length === n) {
      return {
        matrix: projected,
        recalculated: true
      };
    }
    return {
      matrix: buildIdentity(n),
      recalculated: false
    };
  };
  const getThreshold = (n) => n <= 2 ? 0 : (n === 3 ? 0.05 : (n === 4 ? 0.09 : 0.10));
  const peritoId = (p, idx) => {
    const nombre = String(p?.nombre_perito || '').trim();
    const doc = String(p?.numero_documento || '').trim();
    return `${nombre}|${doc || 'sin-doc'}`;
  };
  const currentPeritos = () => filterPeritosByEscenario(getPeritos(), 'N');
  const currentPerito = () => {
    const rows = currentPeritos();
    const id = String(cfPerito.value || '');
    if (!id) return null;
    for (let i = 0; i < rows.length; i += 1) {
      if (peritoId(rows[i], i) === id) return rows[i];
    }
    return null;
  };
  const currentPeritoStableId = () => {
    return String(cfPerito.value || '');
  };
  const keyFor = () => `${cfAfect.value}__${cfEsc?.value||'N'}__${currentPeritoStableId()}`;
  const saveKeyFor = () => `${cfAfect.value}__${cfEsc?.value||'N'}__${currentPeritoStableId()}`;
  const syncQuickContext = () => {
    if (cfQuickPerito) {
      cfQuickPerito.innerHTML = cfPerito.innerHTML;
      cfQuickPerito.value = String(cfPerito.value || '');
    }
  };
  const getFactorContext = () => ({
    afectacion: String(cfAfect?.value || ''),
    escenario: String(cfEsc?.value || 'N').toUpperCase(),
    peritoId: String(cfPerito?.value || '')
  });
  const publishFactorContext = () => {
    const detail = getFactorContext();
    window.VC = window.VC || {};
    window.VC.factorContext = detail;
    document.dispatchEvent(new CustomEvent('vc:factor-context-changed', {
      detail
    }));
  };
  const matrixFilledRatio = (A, comboKey = '') => {
    const n = Array.isArray(A) ? A.length : 0;
    if (n < 2) return 0;
    const total = (n * (n - 1)) / 2;
    if (total <= 0) return 0;
    const k = String(comboKey || '').trim();
    if (k && savedResults[k]) return 1;
    if (k) {
      const touched = Array.isArray(touchedPairsStore[k]) ? touchedPairsStore[k].length : 0;
      if (touched > 0) return Math.min(1, touched / total);
    }
    let nonIdentity = 0;
    for (let i = 0; i < n; i += 1) {
      for (let j = i + 1; j < n; j += 1) {
        const v = Number(A?.[i]?.[j] ?? 1);
        if (Number.isFinite(v) && Math.abs(v - 1) > 1e-8) nonIdentity += 1;
      }
    }
    return Math.min(1, nonIdentity / total);
  };
  const hasMeaningfulFactorScenarioData = (af, p, idx, escenario) => {
    const pid = peritoId(p, idx);
    const key = `${af}__${escenario}__${pid}`;
    if (savedResults[key]) return true;
    const vars = activeVars(af);
    const n = vars.length;
    const proj = getProjectedFactorMatrix(af, Array.isArray(store[key]) ? store[key] : null);
    const A = proj.matrix;
    if (A && A.length === n && n >= 2) {
      if (matrixFilledRatio(A, key) > 0) return true;
      const r = compute(A);
      if (r && Array.isArray(r.w)) {
        return r.w.some((v) => Math.abs(Number(v || 0) - (1 / Math.max(n, 1))) > 1e-8);
      }
    }
    return false;
  };
  const hasMeaningfulSubfactorScenarioData = (af, p, idx, escenario, pad) => {
    const pid = peritoId(p, idx);
    const key = `${af}__${escenario}__${pid}__${pad}`;
    const csfStore = getSubfStore();
    const csfSaved = getSubfSaved();
    if (csfSaved[key]) return true;
    const subs = ((getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || '').trim() === String(pad || '').trim()));
    const n = subs.length;
    const A = getProjectedSubfactorMatrix(af, pad, Array.isArray(csfStore[key]) ? csfStore[key] : null).matrix;
    if (A && A.length === n && n >= 2) {
      let nonIdentity = 0;
      for (let i = 0; i < n; i += 1) {
        for (let j = i + 1; j < n; j += 1) {
          const v = Number(A?.[i]?.[j] ?? 1);
          if (Number.isFinite(v) && Math.abs(v - 1) > 1e-8) nonIdentity += 1;
        }
      }
      if (nonIdentity > 0) return true;
    }
    return false;
  };
  const calcPuntajeGlobal = (A) => {
    const r = compute(A);
    if (!r || !Array.isArray(r.w)) return 0;
    return r.w.reduce((s, v) => s + Number(v || 0), 0);
  };
  const renderResumenPeritos = () => {
    if (!cfResumenPeritos) return;
    const af = String(cfAfect?.value || '');
    const rows = getPeritosFiltrados().filter((p, idx) => {
      const hasData = hasMeaningfulFactorScenarioData(af, p, idx, 'P') || hasMeaningfulFactorScenarioData(af, p, idx, 'PO') || hasMeaningfulFactorScenarioData(af, p, idx, 'N');
      return hasData || String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '';
    });
    if (!rows.length && avpIsActive()) {
      const selected = avpSelectedPeritoKeysCalc();
      if (selected === null) {
        cfResumenPeritos.innerHTML = '<div class="alert alert-warning small mb-0">No has confirmado peritos en el paso 6 (Peritos Consultados). Ve a la sección 10.1, agrega/activa los peritos reales del avalúo y guarda la selección. Hasta entonces no se mostraran calificaciones.</div>';
        return;
      }
      cfResumenPeritos.innerHTML = '<div class="small text-secondary">Sin peritos confirmados para resumir.</div>';
      return;
    }
    if (!rows.length) {
      cfResumenPeritos.innerHTML = '<div class="small text-secondary">Sin peritos para resumir.</div>';
      return;
    }
    const tr = rows.map((p, idx) => {
      const pid = peritoId(p, idx);
      const kp = `${af}__P__${pid}`;
      const kpo = `${af}__PO__${pid}`;
      const kn = `${af}__N__${pid}`;
      const AP = Array.isArray(store[kp]) ? store[kp] : null;
      const APO = Array.isArray(store[kpo]) ? store[kpo] : null;
      const AN = Array.isArray(store[kn]) ? store[kn] : null;
      const rp = AP ? compute(AP) : null;
      const rpo = APO ? compute(APO) : null;
      const rn = AN ? compute(AN) : null;
      const hasP = !!savedResults[kp];
      const hasPO = !!savedResults[kpo];
      const hasN = !!savedResults[kn] || (AN ? matrixFilledRatio(AN, kn) >= 0.001 : false);
      const pOk = AP ? matrixFilledRatio(AP, kp) >= 0.999 : false;
      const poOk = APO ? matrixFilledRatio(APO, kpo) >= 0.999 : false;
      const nOk = AN ? matrixFilledRatio(AN, kn) >= 0.999 : false;
      const pScore = AP ? calcPuntajeGlobal(AP) : 0;
      const poScore = APO ? calcPuntajeGlobal(APO) : 0;
      const nScore = AN ? calcPuntajeGlobal(AN) : 0;
      // Neutral derivado (P,Po): promedio aritmetico de las calificaciones directas P y Po
      const neutralDerivado = (hasP && hasPO) ? ((pScore + poScore) / 2) : 0;
      // Neutral que el perito lleno directo: N
      const neutralDirecto = hasN ? nScore : 0;
      // Para mostrar en la columna "Neutral": usar directo si existe, si no derivado
      const neutral = hasN ? neutralDirecto : neutralDerivado;
      const estado = (hasN && nOk) ? 'Completo' : 'Pendiente';
      const badge = estado === 'Completo' ? 'text-bg-success' : 'text-bg-warning';
      return `<tr>
        <td>${esc(String(p?.nombre_perito||('Perito '+(idx+1))))}</td>
        <td>
          ${hasN?neutralDirecto.toFixed(6):'-'}
        </td>
        <td>${(hasN&&rn)?rn.cr.toFixed(4):'-'}</td>
        <td><span class="badge ${badge}">${estado}</span></td>
      </tr>`;
    }).join('');
    cfResumenPeritos.innerHTML = `<table class="table table-sm table-bordered mb-0">
      <thead><tr><th>Perito</th><th>Neutral (N)</th><th>CR N</th><th>Estado</th></tr></thead>
      <tbody>${tr}</tbody>
    </table>
    <div class="small text-secondary mt-1"><i class="bi bi-info-circle"></i> Este resumen muestra la calificacion <strong>Neutral (N)</strong> registrada por cada perito.</div>`;
    wireBootstrapTooltips(cfResumenPeritos);
  };
  const getFactorScenarioMedianNormalized = (scenarioKey) => {
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    const n = vars.length;
    const peritos = getScenarioPeritos(scenarioKey, {
      requireData: true
    });
    const rows = vars.map((v, varIdx) => ({
      codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
      nombre: String(v?.nombre_variable || ('Factor ' + (varIdx + 1))),
      values: peritos.map((p, idxP) => Number(getFactorValueByPerito(af, peritoId(p, idxP), scenarioKey, varIdx, n) || 0))
    })).map((row) => Object.assign({}, row, {
      agregado_geom: geometricMean(row.values),
      agregado_mediana: medianValue(row.values)
    }));
    const sumGeom = rows.reduce((acc, row) => acc + Number(row.agregado_geom || 0), 0);
    const sumMed = rows.reduce((acc, row) => acc + Number(row.agregado_mediana || 0), 0);
    return rows.map((row) => Object.assign({}, row, {
      normalizado_geom: sumGeom > 0 ? Number(row.agregado_geom || 0) / sumGeom : 0,
      normalizado_mediana: sumMed > 0 ? Number(row.agregado_mediana || 0) / sumMed : 0
    }));
  };
  const getResumenCalificaciones = () => {
    const vars = activeVars(String(cfAfect?.value || ''));
    const sheetN = getFactorScenarioSheet('N');
    return vars.map((v, i) => ({
      factor: String(v?.nombre_variable || ('Factor ' + (i + 1))),
      p: 0,
      po: 0,
      n: Number(sheetN?.rows?.[i]?.normalizado || 0)
    }));
  };
  const getResumenCalificacionesDetalle = () => {
    const rows = getResumenCalificaciones();
    const vars = activeVars(String(cfAfect?.value || ''));
    return rows.map((row, i) => ({
      codigo: String(vars[i]?.codigo_variable || ('F' + (i + 1))),
      factor: String(row.factor || ('Factor ' + (i + 1))),
      naturaleza: String(vars[i]?.naturaleza_variable || 'Directa'),
      lectura_tecnica: String(vars[i]?.lectura_tecnica || vars[i]?.definicion_variable || ''),
      p: Number(row.p || 0),
      po: Number(row.po || 0),
      n: Number(row.n || 0)
    }));
  };
  const buildConsistentMatrixFromWeights = (weights) => {
    const clean = (Array.isArray(weights) ? weights : []).map(v => Number(v)).filter(v => Number.isFinite(v) && v > 0);
    const n = clean.length;
    if (!n) return [];
    return Array.from({
      length: n
    }, (_, i) => Array.from({
      length: n
    }, (_, j) => {
      const wi = Number(clean[i] || 0);
      const wj = Number(clean[j] || 0);
      if (wi <= 0 || wj <= 0) return i === j ? 1 : 1;
      return wi / wj;
    }));
  };
  const getNeutralDerivedMetrics = () => {
    const medN = getFactorScenarioMedianNormalized('N');
    const weights = medN.map((r) => Number(r.normalizado_geom || 0)).filter((v) => Number.isFinite(v) && v > 0);
    const A = buildConsistentMatrixFromWeights(weights);
    const r = (A && A.length) ? compute(A) : null;
    return {
      matrix: A,
      metrics: r
    };
  };
  const getFactorDecisionSummary = () => {
    const rows = getResumenCalificacionesDetalle();
    const sheetP = getFactorScenarioSheet('P');
    const sheetPO = getFactorScenarioSheet('PO');
    const sheetN = getFactorScenarioSheet('N');
    const crP = weightedAvg((sheetP?.peritos || []).map((info) => ({
      value: Number(info.metrics?.cr || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const crPO = weightedAvg((sheetPO?.peritos || []).map((info) => ({
      value: Number(info.metrics?.cr || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const lmP = weightedAvg((sheetP?.peritos || []).map((info) => ({
      value: Number(info.metrics?.lambdaMax || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const ciP = weightedAvg((sheetP?.peritos || []).map((info) => ({
      value: Number(info.metrics?.ci || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const riP = weightedAvg((sheetP?.peritos || []).map((info) => ({
      value: Number(info.metrics?.ri || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const lmPO = weightedAvg((sheetPO?.peritos || []).map((info) => ({
      value: Number(info.metrics?.lambdaMax || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const ciPO = weightedAvg((sheetPO?.peritos || []).map((info) => ({
      value: Number(info.metrics?.ci || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const riPO = weightedAvg((sheetPO?.peritos || []).map((info) => ({
      value: Number(info.metrics?.ri || 0),
      weight: Number(info.metrics ? info.peso : 0)
    })));
    const hasPMetrics = (sheetP?.peritos || []).some((info) => info.metrics);
    const hasPOMetrics = (sheetPO?.peritos || []).some((info) => info.metrics);
    const crN = weightedAvg((sheetN?.peritos || []).map((info) => ({
      value: Number(info.rN?.cr || info.metrics?.cr || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const lmN = weightedAvg((sheetN?.peritos || []).map((info) => ({
      value: Number(info.rN?.lambdaMax || info.metrics?.lambdaMax || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const ciN = weightedAvg((sheetN?.peritos || []).map((info) => ({
      value: Number(info.rN?.ci || info.metrics?.ci || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const riN = weightedAvg((sheetN?.peritos || []).map((info) => ({
      value: Number(info.rN?.ri || info.metrics?.ri || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const hasNeutralMetrics = (sheetN?.peritos || []).some((info) => info.rN || info.metrics);
    const thr = getThreshold(activeVars(String(cfAfect?.value || '')).length);
    const escenarios = [{
        key: 'n',
        codigo: 'N',
        label: 'Neutral (N)',
        lambda: lmN,
        ci: ciN,
        ri: riN,
        cr: crN,
        consistente: hasNeutralMetrics && ((sheetN?.n || 0) <= 2 || crN <= thr),
        origen: 'Matrices Neutral (N) diligenciadas directamente por cada consultor; prioridades consolidadas con media geometrica y normalizacion a 100 %'
      }
    ];
    const elegibles = escenarios.filter((e) => e.cr !== null && e.consistente).sort((a, b) => Number(a.cr || 0) - Number(b.cr || 0));
    const mejor = elegibles[0] || null;
    return {
      rows,
      escenarios,
      thr,
      mejor
    };
  };
  const renderConsolidadoFactores = () => {
    if (!rcfEstado || !rcfTableWrap) return;
    const summary = getFactorDecisionSummary();
    const rows = summary.rows;
    if (!rows.length) {
      rcfEstado.textContent = 'Sin informacion para consolidar factores.';
      rcfTableWrap.innerHTML = '';
      return;
    }
    rcfEstado.textContent = 'Consolidado final del escenario Neutral.';
    const criterioHtml = `<div class="accordion mb-3" id="rcfCriterioAccordion"><div class="accordion-item"><h2 class="accordion-header" id="rcfCriterioHead"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#rcfCriterioBody" aria-expanded="false" aria-controls="rcfCriterioBody">De donde salen estos datos</button></h2><div id="rcfCriterioBody" class="accordion-collapse collapse" aria-labelledby="rcfCriterioHead" data-bs-parent="#rcfCriterioAccordion"><div class="accordion-body small"><p><strong>1. Matriz individual:</strong> cada consultor compara por pares los factores activos en 7.2 usando la escala de Saaty. De esa matriz Neutral se calcula su vector de prioridades.</p><p><strong>2. Consolidacion del panel:</strong> para cada factor se calcula la media geometrica de las prioridades individuales y luego se normaliza el conjunto para que sume 100 %.</p><p><strong>3. Indicadores:</strong> &lambda;max se obtiene de <code>promedio(Aw / w)</code>; <code>CI = (&lambda;max - n)/(n - 1)</code>; RI es el indice aleatorio de Saaty correspondiente a la dimension n; y <code>CR = CI / RI</code>. El CR se calcula sobre cada matriz guardada y aqui se presenta la lectura consolidada ponderada.</p><p class="mb-0"><strong>4. Regla:</strong> solamente se admiten matrices Neutral directas y consistentes. No se generan valores desde escenarios alternos ni promedios sustitutos.</p></div></div></div></div>`;
    const lecturaRows = summary.escenarios.map((e) => {
      const badge = e.consistente ? '<span class="badge text-bg-success">Consistente</span>' : '<span class="badge text-bg-danger">Revisar</span>';
      const lectura = badge;
      return `<tr><td>${e.label}</td><td>${Number(e.lambda||0).toFixed(6)}</td><td>${Number(e.ci||0).toFixed(6)}</td><td>${Number(e.ri||0).toFixed(6)}</td><td>${Number(e.cr||0).toFixed(6)}</td><td>${summary.thr.toFixed(4)}</td><td>${esc(e.origen||'')}</td><td>${lectura}</td></tr>`;
    }).join('');
    const conclusion = summary.mejor ?
      `<strong>Neutral (N) es consistente.</strong> Sus pesos proceden exclusivamente de las matrices Neutral guardadas por los consultores y consolidadas mediante media geometrica.` :
      'El escenario Neutral aun no tiene todas las matrices directas y consistentes requeridas.';
    const decisionHtml = `<div class="border rounded-3 p-3 mb-3"><h6 class="mb-2">Lectura estadistica pertinente</h6><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Escenario</th>${thLambda()}${thCI()}${thRI()}${thCR()}${thUmbral()}${thOrigen()}${thLectura()}</tr></thead><tbody>${lecturaRows}</tbody></table></div><div class="small mt-2">${conclusion}</div></div>`;
    const consolidadoHtml = `<div class="border rounded-3 p-3"><h6 class="mb-2">Consolidado final de factores — Neutral (N)</h6><div class="small text-secondary mb-2">Cada porcentaje es la media geometrica normalizada de las prioridades Neutral emitidas individualmente por los consultores.</div><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Factor</th><th>Peso Neutral consolidado</th><th>Origen</th></tr></thead><tbody>${rows.map(r=>`<tr><td>${esc(r.factor)}</td><td><strong>${(r.n*100).toFixed(4)}%</strong></td><td>Matrices Neutral del panel → media geometrica → normalizacion</td></tr>`).join('')}</tbody><tfoot><tr class="table-light"><th>Total</th><th>100.0000%</th><th>Control de suma</th></tr></tfoot></table></div></div>`;
    const scenarioTabs = summary.escenarios.map((e) => ({
        key: e.key,
        label: e.label
      }))
      .map((e, idx) => `<button type="button" class="btn btn-sm ${idx===0?'btn-primary':'btn-outline-primary'} rcf-scenario-tab" data-target="${e.key}">${e.label}</button>`).join('');
    const buildNarrative = (escKey, label) => {
      const sorted = rows.slice().sort((a, b) => Number(b[escKey] || 0) - Number(a[escKey] || 0));
      const total = sorted.length || 1;
      const escObj = summary.escenarios.find((x) => x.key === escKey);
      const foco = sorted[0] || null;
      const cierreEsc = escKey === 'p' ?
        'Bajo esta lectura, el escenario del propietario resalta los factores que maximizan la posicion juridica y economica asociada al dominio y a la seguridad de recuperacion del bien.' :
        (escKey === 'po' ?
          'Bajo esta lectura, el escenario del poseedor enfatiza los factores que favorecen la permanencia material, el aprovechamiento del inmueble y la legitimidad fáctica del ejercicio posesorio.' :
          'Bajo esta lectura, el escenario neutral sintetiza tecnicamente las valoraciones disponibles para ofrecer una posicion intermedia, equilibrada y metodologicamente trazable, util como linea de juicio pericial imparcial.');
      const apertura = escKey === 'p' ?
        `En el escenario <strong>${label}</strong>, la estructura ponderada de factores permite apreciar la incidencia relativa de cada componente desde la orbita del titular o propietario, con especial atencion a la seguridad juridica, la recuperabilidad del bien y la estabilidad del derecho discutido.` :
        (escKey === 'po' ?
          `En el escenario <strong>${label}</strong>, la estructura ponderada de factores refleja la posicion del poseedor y permite valorar, con criterio tecnico, la fuerza material, funcional y economica del ejercicio posesorio sobre el inmueble objeto de analisis.` :
          `En el escenario <strong>${label}</strong>, la ponderacion consolidada expresa una lectura pericial de equilibrio, construida a partir del vector neutral y util para sustentar una posicion analitica imparcial frente al conflicto entre propietario y poseedor.`);
      const consistenciaTxt = escKey === 'n' ?
        `Desde el punto de vista metodologico, este escenario registra <strong>&lambda;max=${Number(escObj?.lambda||0).toFixed(6)}</strong>, <strong>CI=${Number(escObj?.ci||0).toFixed(6)}</strong>, <strong>RI=${Number(escObj?.ri||0).toFixed(6)}</strong> y <strong>CR=${Number(escObj?.cr||0).toFixed(6)}</strong>. En Neutral (N), estos indicadores provienen de las matrices neutral calculadas por los peritos; por tanto, su lectura describe la consistencia real de las comparaciones guardadas en la pestaña de resumen. Esto aporta blindaje estadistico a la posicion intermedia, porque demuestra que la solucion neutral no es arbitraria, sino soportada en una estructura AHP verificable.` :
        `Desde el punto de vista metodologico, este escenario registra <strong>&lambda;max=${Number(escObj?.lambda||0).toFixed(6)}</strong>, <strong>CI=${Number(escObj?.ci||0).toFixed(6)}</strong>, <strong>RI=${Number(escObj?.ri||0).toFixed(6)}</strong> y <strong>CR=${Number(escObj?.cr||0).toFixed(6)}</strong>, frente a un umbral de aceptacion de <strong>${summary.thr.toFixed(4)}</strong>. Esta relacion de consistencia permite afirmar que los juicios comparativos que sostienen la ponderacion poseen coherencia tecnica suficiente y ofrecen un soporte estadistico aceptable para la interpretacion del resultado.`;
      const confiabilidadTxt = escKey === 'n' ?
        'En consecuencia, la confiabilidad del escenario neutral debe leerse como una confiabilidad de sintesis: no reemplaza las matrices empiricas de propietario y poseedor, pero si ofrece una salida tecnicamente defendible, equilibrada, trazable y estadisticamente blindada para sustentar una postura pericial imparcial cuando se requiera una lectura de convergencia entre ambos extremos del conflicto. Bajo esta metodologia, el escenario neutral adquiere suficiencia tecnica propia para ser expuesto, explicado y controvertido dentro del proceso, con apoyo en una estructura AHP verificable.' :
        'En consecuencia, la confiabilidad del resultado obtenido no descansa unicamente en el porcentaje final, sino en la convergencia entre ponderacion relativa, consistencia interna, trazabilidad matematica del metodo AHP y estabilidad del vector resultante, lo que fortalece su utilidad como soporte de juicio pericial en esta etapa del analisis y le aporta aptitud demostrativa frente a terceros.';
      const items = sorted.map((r, idx) => {
        const peso = Number(r[escKey] || 0);
        const lecturaBase = String(r.lectura_tecnica || r.factor || '').trim();
        const naturaleza = String(r.naturaleza || 'Directa').trim();
        const jerarquia = idx === 0 ?
          'Se ubica como el factor de mayor incidencia dentro de este escenario.' :
          (idx === total - 1 ? 'Se ubica como el factor de menor incidencia relativa dentro de este escenario.' : 'Se mantiene en un nivel de incidencia intermedio dentro de la estructura ponderada.');
        const lecturaEsc = escKey === 'p' ?
          `Desde la optica del propietario, este componente alcanza una participacion de <strong>${(peso*100).toFixed(4)}%</strong>. ${jerarquia}` :
          (escKey === 'po' ?
            `Desde la optica del poseedor, este componente alcanza una participacion de <strong>${(peso*100).toFixed(4)}%</strong>. ${jerarquia}` :
            `Desde la optica neutral, este componente alcanza una participacion de <strong>${(peso*100).toFixed(4)}%</strong>. ${jerarquia}`);
        return `<div class="mb-3"><strong>${esc(r.codigo)}</strong> - ${esc(r.factor)}. ${lecturaEsc} Naturaleza metodologica: <strong>${esc(naturaleza)}</strong>. Lectura tecnica: ${esc(lecturaBase)}</div>`;
      }).join('');
      const notaEsc = escKey === 'n' ?
        'Para Neutral (N), los indicadores tecnicos provienen de las matrices neutral calculadas por los peritos; por ello su CR expresa la consistencia real de las comparaciones guardadas.' :
        'Los indicadores tecnicos corresponden al escenario observado y consolidado con base en las calificaciones de los peritos habilitados.';
      const cierreFinal = foco ?
        `En sintesis, para el escenario <strong>${label}</strong> el factor con mayor gravitación es <strong>${esc(foco.codigo)} - ${esc(foco.factor)}</strong>, con una participacion de <strong>${(Number(foco[escKey]||0)*100).toFixed(4)}%</strong>. ${cierreEsc} Desde una perspectiva pericial, la combinacion entre jerarquia de factores, consistencia aceptable y trazabilidad estadistica permite sostener que esta lectura cuenta con suficiencia metodologica para apoyar el analisis tecnico del caso y contribuir al convencimiento racional del despacho sobre la estructura interna del juicio emitido, sin sustituir la valoracion judicial de fondo.` :
        '';
      return `<div class="border rounded-3 p-3 ${escKey===summary.escenarios[0].key?'':'d-none'} rcf-scenario-pane" data-scenario="${escKey}"><h6 class="mb-2">Concepto pericial sugerido - ${label}</h6><div class="small text-secondary mb-2">${notaEsc}</div><div class="small mb-3">${apertura}</div><div class="small mb-3">${consistenciaTxt}</div><div class="small mb-3">${confiabilidadTxt}</div><div class="small">${items}</div><div class="small border-top pt-2 mt-2">${cierreFinal}</div></div>`;
    };
    const winnerLambda = summary.escenarios.slice().sort((a, b) => {
      const da = Math.abs(Number(a.lambda || 0) - activeVars(String(cfAfect?.value || '')).length);
      const db = Math.abs(Number(b.lambda || 0) - activeVars(String(cfAfect?.value || '')).length);
      return da - db;
    })[0] || null;
    const winnerCi = summary.escenarios.slice().sort((a, b) => Number(a.ci || 0) - Number(b.ci || 0))[0] || null;
    const winnerCr = summary.escenarios.slice().sort((a, b) => Number(a.cr || 0) - Number(b.cr || 0))[0] || null;
    const dot = (cls) => `<span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:${cls};margin-right:6px;vertical-align:middle"></span>`;
    const winnersHtml = `<div class="border rounded-3 p-3 mb-3 bg-light"><h6 class="mb-2">Ganadores visuales por indicador</h6><div class="small mb-1">${dot('#16a34a')}<strong>&lambda;max:</strong> gana <strong>${winnerLambda?esc(winnerLambda.label):'Sin definir'}</strong>, por quedar mas cercano a <code>n</code>.</div><div class="small mb-1">${dot('#2563eb')}<strong>CI:</strong> gana <strong>${winnerCi?esc(winnerCi.label):'Sin definir'}</strong>, por registrar la menor desviacion de consistencia.</div><div class="small mb-1">${dot('#dc2626')}<strong>CR:</strong> gana <strong>${winnerCr?esc(winnerCr.label):'Sin definir'}</strong>, por presentar la menor razon de consistencia.</div><div class="small mb-0">${dot('#7c3aed')}<strong>Lectura integrada:</strong> el blindaje estadistico visual favorece a <strong>${summary.mejor?esc(summary.mejor.label):'Sin definir'}</strong>, sin perjuicio de que la sustentacion final dependa tambien de la hipotesis tecnica y del soporte probatorio del caso.</div></div>`;
    const escenarioActivo = 'N';
    const explicacionEscenario = `<div class="alert alert-primary border-primary mb-3"><div class="fw-bold mb-2"><i class="bi bi-info-circle-fill"></i> Validacion estadistica del unico escenario Neutral (N)</div><div class="small mb-2"><strong>De donde salen los datos:</strong> cada consultor registra directamente sus comparaciones pareadas de los factores en la matriz Neutral. El sistema calcula el vector de prioridades individual y consolida los vectores mediante media geometrica, normalizandolos para que los pesos sumen 100 %.</div><div class="small mb-2"><strong>Indicadores:</strong> &lambda;max mide la coherencia de la matriz; CI es su indice de consistencia; RI es el indice aleatorio de Saaty para el tamano de la matriz; y CR = CI / RI. El bloque es aceptable cuando CR se mantiene dentro del umbral configurado.</div><div class="small mb-0"><strong>Regla:</strong> el resultado Neutral es autoritativo. No se calcula, promedia ni compara con escenarios alternos.</div></div>`;
    const validacionPane = `<div class="border rounded-3 p-3 d-none rcf-scenario-pane" data-scenario="estadistica"><h6 class="mb-2">Validacion estadistica</h6>${explicacionEscenario}<div class="small mb-3">Esta pestaña no pretende afirmar que se “elija el mejor escenario” en abstracto. Su finalidad es exponer el <strong>fundamento técnico y estadístico</strong> que permite justificar, de manera razonada, por qué el perito decide sustentar un escenario determinado, aun cuando otro pueda mostrar una ponderacion distinta.</div>${winnersHtml}<div class="table-responsive"><table class="table table-sm table-bordered mb-3"><thead><tr><th>Indicador</th><th>Formula</th><th>Como se lee</th><th>Criterio de blindaje</th></tr></thead><tbody><tr><td><strong>&lambda;max</strong></td><td><code>prom(Aw / w)</code></td><td>Mientras mas cercano este a <code>n</code>, mayor coherencia interna presenta la matriz.</td><td>Mejor cuando <strong>&lambda;max tiende a n</strong>.</td></tr><tr><td><strong>CI</strong></td><td><code>( &lambda;max - n ) / ( n - 1 )</code></td><td>Mide la desviacion de consistencia. Entre mas cercano a <code>0</code>, mejor.</td><td>Mejor cuando <strong>CI tiende a 0</strong>.</td></tr><tr><td><strong>RI</strong></td><td><code>Indice aleatorio de Saaty</code></td><td>Es una referencia estadistica segun el tamano de la matriz. No se optimiza; se usa como base del CR.</td><td>Sirve como <strong>referencia fija</strong>.</td></tr><tr><td><strong>CR</strong></td><td><code>CI / RI</code></td><td>Es el indicador principal de consistencia. Si baja, mejora el blindaje estadistico del escenario.</td><td>Mejor cuando <strong>CR se acerca a 0</strong> y permanece dentro del umbral.</td></tr><tr><td><strong>Regla de sustento</strong></td><td><code>Escenario tecnicamente defendible</code></td><td>Debe privilegiarse el escenario cuya estructura comparativa resulte consistente, explicable y metodologicamente trazable.</td><td>Mayor blindaje cuando hay <strong>consistencia + trazabilidad + coherencia argumentativa</strong>.</td></tr></tbody></table></div><div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Escenario</th><th>&lambda;max</th><th>CI</th><th>RI</th><th>CR</th><th>Umbral</th><th>Origen</th><th>Lectura</th></tr></thead><tbody>${lecturaRows}</tbody></table></div><div class="small mb-2">${summary.mejor ? `Desde la optica estrictamente estadistica, el escenario con mayor blindaje en factores es <strong>${esc(summary.mejor.label)}</strong>, porque registra el menor CR tecnicamente admisible dentro de los escenarios comparados.` : 'Aun no existe un escenario con consistencia suficiente para sustentar una preferencia tecnica robusta.'}</div><div class="small mb-2">No obstante, la decision pericial final no se reduce mecanicamente al menor CR. El escenario que se sustente ante el juzgado debe ser aquel que, ademas de mostrar consistencia estadistica, ofrezca la <strong>mejor correspondencia con la hipotesis tecnica del caso, la calidad del soporte probatorio y la coherencia global del dictamen</strong>.</div><div class="small mb-0"><div class="mb-2"><strong>Escenario que usted eligio sustentar: ${esc(escenarioActivo==='N'?'Neutral (N)':(escenarioActivo==='P'?'Propietario (P)':'Poseedor (Po)'))}.</strong> Los indicadores arriba corresponden a la validacion de este escenario. La validacion cruzada es solo una referencia metodologica para sustentar su decision, no para reemplazarla.</div><div>En ese sentido, el escenario <strong>Neutral (N)</strong> puede justificarse tecnicamente cuando el perito requiera una lectura imparcial, equilibrada y metodologicamente trazable; mientras que <strong>P</strong> o <strong>Po</strong> pueden preferirse si la evidencia del caso respalda con mayor fuerza una de esas perspectivas y su consistencia se mantiene en niveles admisibles.</div></div></div>`;
    const narrativePanes = summary.escenarios.map((e, idx) => `<div class="${idx===0?'':'d-none'} rcf-scenario-pane" data-scenario="${e.key}">${buildNarrative(e.key,e.label)}</div>`).join('');
    const narrativeHtml = `<div class="border rounded-3 p-3 mt-3"><h6 class="mb-3">Redaccion pericial por factor</h6><div class="small text-secondary mb-3">Esta seccion entrega una redaccion tecnica lista para adaptar al informe pericial por escenario.</div><div class="d-flex gap-2 flex-wrap mb-3">${scenarioTabs}</div>${narrativePanes}</div>`;
    rcfTableWrap.innerHTML = criterioHtml + decisionHtml + consolidadoHtml + narrativeHtml;
    wireBootstrapTooltips(rcfTableWrap);
    document.querySelectorAll('.rcf-scenario-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = String(btn.getAttribute('data-target') || '').trim();
        document.querySelectorAll('.rcf-scenario-tab').forEach((b) => {
          const on = String(b.getAttribute('data-target') || '').trim() === target;
          b.classList.toggle('btn-primary', on);
          b.classList.toggle('btn-outline-primary', !on);
        });
        document.querySelectorAll('.rcf-scenario-pane').forEach((pane) => {
          const on = String(pane.getAttribute('data-scenario') || '').trim() === target;
          pane.classList.toggle('d-none', !on);
        });
      });
    });
  };
  const getResumenSubfactores = () => {
    const af = String(cfAfect?.value || '');
    const subfMap = getSubfMap();
    const factorRows = getResumenCalificacionesDetalle();
    const factorMap = {};
    factorRows.forEach((r) => {
      factorMap[r.codigo] = r;
    });
    const out = [];
    factorRows.forEach((factorRow) => {
      const pad = factorRow.codigo;
      const subs = ((subfMap[af] || [])
        .filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || '').trim() === pad)
        .sort((a, b) => Number(a?.orden_subfactor || 0) - Number(b?.orden_subfactor || 0)));
      if (!subs.length) return;
      const sheetN = getSubfactorScenarioSheet('N', pad);
      const qualifiedIdx = new Set();
      subs.forEach((sf, sfIdx) => {
        if (isSubfactorQualified(af, pad, sfIdx)) qualifiedIdx.add(sfIdx);
      });
      const qualifiedExists = qualifiedIdx.size > 0;
      subs.forEach((sf, sfIdx) => {
        if (qualifiedExists && !qualifiedIdx.has(sfIdx)) return;
        const n = Number(sheetN?.rows?.[sfIdx]?.normalizado || 0);
        out.push({
          factor_codigo: pad,
          factor_nombre: factorRow.factor,
          factor_n: Number(factorRow.n || 0),
          subfactor_codigo: String(sf?.codigo_subfactor || ('SF' + (sfIdx + 1))),
          subfactor_nombre: String(sf?.nombre_subfactor || ('Subfactor ' + (sfIdx + 1))),
          n,
          aporte_n: factorRow.n * n,
          cr_n: Number(sheetN?.cr || 0)
        });
      });
    });
    return out;
  };
  const getSubfactorDecisionSummary = () => {
    const af = String(cfAfect?.value || '');
    const factorRows = getResumenCalificacionesDetalle();
    const scenarioMap = {
      N: {
        label: 'Neutral (N)',
        key: 'n',
        codigo: 'N',
        origen: 'Matrices Neutral (N) directas por consultor, consolidadas mediante media geometrica'
      }
    };
    const thresholdCache = {};
    const factorStats = factorRows.map((factorRow) => {
      const factorCodigo = String(factorRow.codigo || '').trim();
      const scenarioStats = {};
      Object.keys(scenarioMap).forEach((scenarioKey) => {
        const sheet = getSubfactorScenarioSheet(scenarioKey, factorCodigo);
        const subCount = Number(sheet?.subCount || 0);
        const thr = (thresholdCache[subCount] ??= getThreshold(subCount));
        const peritos = Array.isArray(sheet?.peritos) ? sheet.peritos : [];
        scenarioStats[scenarioKey] = {
          lambda: weightedAvg(peritos.map((info) => ({
            value: Number((info.rN || info.metrics)?.lambdaMax || 0),
            weight: Number((info.rN || info.metrics) ? info.peso : 0)
          }))),
          ci: weightedAvg(peritos.map((info) => ({
            value: Number((info.rN || info.metrics)?.ci || 0),
            weight: Number((info.rN || info.metrics) ? info.peso : 0)
          }))),
          ri: weightedAvg(peritos.map((info) => ({
            value: Number((info.rN || info.metrics)?.ri || 0),
            weight: Number((info.rN || info.metrics) ? info.peso : 0)
          }))),
          cr: weightedAvg(peritos.map((info) => ({
            value: Number((info.rN || info.metrics)?.cr || 0),
            weight: Number((info.rN || info.metrics) ? info.peso : 0)
          }))),
          thr,
          metrics: peritos.some((info) => info.rN || info.metrics)
        };
      });
      return {
        factorCodigo,
        factorNombre: String(factorRow.factor || factorCodigo),
        weights: {
          P: Number(factorRow.p || 0),
          PO: Number(factorRow.po || 0),
          N: Number(factorRow.n || 0)
        },
        scenarios: scenarioStats
      };
    });
    const escenarios = Object.keys(scenarioMap).map((scenarioKey) => {
      const data = scenarioMap[scenarioKey];
      const items = factorStats.filter((factor) => Number(factor.weights?.[scenarioKey] || 0) > 0);
      const lambda = weightedAvg(items.map((factor) => ({
        value: Number(factor.scenarios?.[scenarioKey]?.lambda || 0),
        weight: Number(factor.weights?.[scenarioKey] || 0)
      })));
      const ci = weightedAvg(items.map((factor) => ({
        value: Number(factor.scenarios?.[scenarioKey]?.ci || 0),
        weight: Number(factor.weights?.[scenarioKey] || 0)
      })));
      const ri = weightedAvg(items.map((factor) => ({
        value: Number(factor.scenarios?.[scenarioKey]?.ri || 0),
        weight: Number(factor.weights?.[scenarioKey] || 0)
      })));
      const cr = weightedAvg(items.map((factor) => ({
        value: Number(factor.scenarios?.[scenarioKey]?.cr || 0),
        weight: Number(factor.weights?.[scenarioKey] || 0)
      })));
      const thr = weightedAvg(items.map((factor) => ({
        value: Number(factor.scenarios?.[scenarioKey]?.thr || 0),
        weight: Number(factor.weights?.[scenarioKey] || 0)
      })));
      const consistente = items.length ? cr <= thr + 1e-12 : false;
      return {
        key: data.key,
        codigo: data.codigo,
        label: data.label,
        lambda,
        ci,
        ri,
        cr,
        thr,
        consistente,
        origen: data.origen
      };
    });
    const elegibles = escenarios.filter((e) => Number.isFinite(e.cr) && e.consistente).sort((a, b) => Number(a.cr || 0) - Number(b.cr || 0));
    const mejor = elegibles[0] || null;
    return {
      factorStats,
      escenarios,
      mejor
    };
  };
  const renderConsolidadoSubfactores = () => {
    if (!rscEstado || !rscTableWrap) return;
    const subRows = getResumenSubfactores();
    if (!subRows.length) {
      rscEstado.textContent = 'Sin informacion suficiente para consolidar subfactores.';
      rscTableWrap.innerHTML = '';
      return;
    }
    const stats = getSubfactorDecisionSummary();
    rscEstado.textContent = 'Consolidado de subfactores listo para lectura en Neutral (N).';
    const winnerLambda = stats.escenarios.slice().sort((a, b) => Math.abs(Number(a.lambda || 0) - 1) - Math.abs(Number(b.lambda || 0) - 1))[0] || null;
    const winnerCi = stats.escenarios.slice().sort((a, b) => Number(a.ci || 0) - Number(b.ci || 0))[0] || null;
    const winnerCr = stats.escenarios.slice().sort((a, b) => Number(a.cr || 0) - Number(b.cr || 0))[0] || null;
    const dot = (cls) => `<span style="display:inline-block;width:10px;height:10px;border-radius:999px;background:${cls};margin-right:6px;vertical-align:middle"></span>`;
    const lecturaRows = stats.escenarios.map((e) => `<tr><td>${e.label}</td><td>${Number(e.lambda||0).toFixed(6)}</td><td>${Number(e.ci||0).toFixed(6)}</td><td>${Number(e.ri||0).toFixed(6)}</td><td>${Number(e.cr||0).toFixed(6)}</td><td>${Number(e.thr||0).toFixed(4)}</td><td>${esc(e.origen||'')}</td><td>${e.codigo==='N'?'<span class="badge text-bg-primary">Neutral calculado</span>':(e.consistente?'<span class="badge text-bg-success">Consistente</span>':'<span class="badge text-bg-danger">Revisar</span>')}</td></tr>`).join('');
    const criterioHtml = `<div class="alert alert-warning border small mb-3"><div class="fw-semibold mb-1">Criterio estadistico breve para subfactores</div><div>En subfactores, la consistencia se resume ponderando las matrices <strong>Neutral (N)</strong> de cada factor padre con el peso que dicho factor tiene dentro del escenario neutral. El criterio principal es que el <strong>CR</strong> de cada matriz local permanezca dentro del umbral correspondiente.</div></div>`;
    const winnersHtml = `<div class="border rounded-3 p-3 mb-3 bg-light"><h6 class="mb-2">Ganadores visuales por indicador</h6><div class="small mb-1">${dot('#16a34a')}<strong>&lambda;max:</strong> gana <strong>${winnerLambda?esc(winnerLambda.label):'Sin definir'}</strong>, por quedar mas cercano a la estructura consistente de los bloques locales.</div><div class="small mb-1">${dot('#2563eb')}<strong>CI:</strong> gana <strong>${winnerCi?esc(winnerCi.label):'Sin definir'}</strong>, por registrar la menor desviacion promedio de consistencia en subfactores.</div><div class="small mb-1">${dot('#dc2626')}<strong>CR:</strong> gana <strong>${winnerCr?esc(winnerCr.label):'Sin definir'}</strong>, por presentar la menor razon de consistencia agregada.</div><div class="small mb-0">${dot('#7c3aed')}<strong>Lectura integrada:</strong> el blindaje estadistico visual favorece a <strong>${stats.mejor?esc(stats.mejor.label):'Sin definir'}</strong>, sin perjuicio de la hipotesis tecnica y probatoria que luego sustente el perito.</div></div>`;
    const traceRows = stats.factorStats.map((factor) => {
      const s = factor.scenarios?.N || {};
      const peso = Number(factor.weights?.N || 0);
      return `<tr><td><strong>${esc(factor.factorCodigo)}</strong> - ${esc(factor.factorNombre)}</td><td>${(peso*100).toFixed(4)}%</td><td>${Number(s.lambda||0).toFixed(6)}</td><td>${Number(s.ci||0).toFixed(6)}</td><td>${Number(s.ri||0).toFixed(6)}</td><td>${Number(s.cr||0).toFixed(6)}</td><td>${Number(s.thr||0).toFixed(4)}</td><td>${s.metrics?'<span class="badge text-bg-success">Con matriz</span>':'<span class="badge text-bg-secondary">Sin matriz</span>'}</td></tr>`;
    }).join('');
    const traceHtml = `<details class="border rounded-3 bg-light mb-3">
      <summary class="p-2 fw-semibold" style="cursor:pointer"><i class="bi bi-calculator"></i> De donde sale este consolidado</summary>
      <div class="px-3 pb-3">
        <div class="small text-secondary mb-2">Primero se calcula la consistencia local de subfactores dentro de cada factor padre y por perito en <strong>Neutral (N)</strong>. Luego, para consolidar todo el bloque, esos indicadores locales se promedian usando como ponderador el <strong>peso Neutral del factor</strong>.</div>
        <div class="small mb-2"><code>CR consolidado = SUMA(CR local del factor x peso factor N) / SUMA(pesos factor N usados)</code>. La misma regla aplica para <code>&lambda;max</code>, <code>CI</code>, <code>RI</code> y <code>umbral prom.</code>.</div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead><tr><th>Factor padre</th><th>Peso factor N</th><th>&lambda;max local</th><th>CI local</th><th>RI local</th><th>CR local</th><th>Umbral local</th><th>Origen</th></tr></thead>
            <tbody>${traceRows}</tbody>
          </table>
        </div>
      </div>
    </details>`;
    const validacionHtml = `<div class="border rounded-3 p-3 mb-3"><h6 class="mb-2">Validacion estadistica de subfactores</h6><div class="small mb-3">Esta lectura resume la consistencia del bloque de subfactores sin reemplazar el analisis detallado por factor padre. Su finalidad es mostrar si, en conjunto, las matrices Neutral (N) de subfactores sostienen de manera trazable el dictamen.</div>${traceHtml}${winnersHtml}<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Indicador</th><th>Formula</th><th>Como se lee</th><th>Criterio de blindaje</th></tr></thead><tbody><tr><td><strong>&lambda;max</strong></td><td><code>promedio ponderado de &lambda;max locales</code></td><td>Muestra la coherencia promedio de las matrices de subfactores Neutral.</td><td>Mejor cuando se mantiene cercano a la estructura consistente esperada en cada bloque local.</td></tr><tr><td><strong>CI</strong></td><td><code>promedio ponderado de CI locales</code></td><td>Mide la desviacion promedio de consistencia entre los factores padre.</td><td>Mejor cuando <strong>CI tiende a 0</strong>.</td></tr><tr><td><strong>RI</strong></td><td><code>promedio ponderado de RI locales</code></td><td>Sirve como referencia estadistica segun el tamano de las matrices locales.</td><td>Opera como <strong>base de comparacion</strong> del CR.</td></tr><tr><td><strong>CR</strong></td><td><code>promedio ponderado de CR locales</code></td><td>Es el indicador principal para blindar el bloque de subfactores.</td><td>Mejor cuando <strong>CR se acerca a 0</strong> y se mantiene dentro de umbrales admisibles.</td></tr></tbody></table></div><div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Escenario</th><th>&lambda;max</th><th>CI</th><th>RI</th><th>CR</th><th>Umbral prom.</th><th>Origen</th><th>Lectura</th></tr></thead><tbody>${lecturaRows}</tbody></table></div><div class="small mb-0">${stats.mejor?`Desde la optica estadistica, el bloque <strong>${esc(stats.mejor.label)}</strong> presenta consistencia aceptable con las matrices locales de subfactores.`:'Aun no existe consistencia suficiente para blindar tecnicamente el bloque de subfactores.'}</div></div>`;
    const resumenHtml = `<div class="border rounded-3 p-3"><h6 class="mb-2">Consolidado final de subfactores</h6><div class="small text-secondary mb-2">Cada aporte global se calcula como <code>peso del factor x valor normalizado del subfactor</code> en Neutral (N).</div><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Factor</th><th>Subfactor</th><th>Peso factor N</th><th>Neutral (N)</th><th>Aporte global N</th></tr></thead><tbody>${subRows.map(r=>`<tr><td><strong>${esc(r.factor_codigo)}</strong> - ${esc(r.factor_nombre)}</td><td><strong>${esc(r.subfactor_codigo)}</strong> - ${esc(r.subfactor_nombre)}</td><td>${(r.factor_n*100).toFixed(4)}%</td><td>${(r.n*100).toFixed(4)}%</td><td>${(r.aporte_n*100).toFixed(4)}%</td></tr>`).join('')}</tbody></table></div></div>`;
    rscTableWrap.innerHTML = criterioHtml + validacionHtml + resumenHtml;
    wireBootstrapTooltips(rscTableWrap);
  };
  const escMeta = () => ({
    key: 'n',
    txt: 'Neutral (N)'
  });
  const getFactorValueByPerito = (af, pid, esc, varIdx, n) => {
    if (String(esc || '').toUpperCase() !== 'N') return null;
    const k = `${af}__N__${pid}`;
    if (!savedResults[k]) return null;
    const A = getProjectedFactorMatrix(af, Array.isArray(store[k]) ? store[k] : null).matrix;
    const r = (A && A.length === n) ? compute(A) : null;
    return (r && Array.isArray(r.w)) ? Number(r.w[varIdx] || 0) : null;
  };
  const getSubfactorValueByPerito = (af, pid, esc, pad, sfIdx, subCount) => {
    const csfStore = getSubfStore();
    const csfSaved = getSubfSaved();
    const k = `${af}__${esc}__${pid}__${pad}`;
    if (!csfSaved[k]) return null;
    const A = getProjectedSubfactorMatrix(af, pad, Array.isArray(csfStore[k]) ? csfStore[k] : null).matrix;
    const r = (A && A.length === subCount) ? compute(A) : null;
    return (r && Array.isArray(r.w)) ? Number(r.w[sfIdx] || 0) : null;
  };
  const getScenarioPeritos = (scenarioKey, opts = {}) => {
    if (String(scenarioKey || '').toUpperCase() !== 'N') return [];
    const af = String(cfAfect?.value || '');
    const requireData = opts?.requireData === true;
    const pad = String(opts?.pad || '').trim();
    const rows = getPeritos();
    return rows.filter((p, idx) => {
      const pid = peritoId(p, idx);
      const hasAnyData = hasMeaningfulFactorScenarioData(af, p, idx, 'N');
      const activo = String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '';
      if (!activo && !hasAnyData) return false;
      if (!requireData) return true;
      if (pad) {
        return hasMeaningfulSubfactorScenarioData(af, p, idx, 'N', pad);
      }
      return hasMeaningfulFactorScenarioData(af, p, idx, 'N');
    });
  };
  const getFactorScenarioSheet = (scenarioKey) => {
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    const n = vars.length;
    if (scenarioKey === 'N') {
      const peritosN = getScenarioPeritos('N', {
        requireData: true
      });
      if (peritosN.length >= 1) {
        const peritos = peritosN.map((p, idx) => {
          const pid = peritoId(p, idx);
          const peso = peritoPeso(p);
          const kn = `${af}__N__${pid}`;
          const AN = Array.isArray(store[kn]) ? store[kn] : null;
          const rN = (AN && AN.length === n && savedResults[kn]) ? compute(AN) : null;
          return {
            p,
            idx,
            pid,
            peso,
            rN,
            hasData: !!(AN && AN.length === n)
          };
        });
        const rowsRaw = vars.map((v, varIdx) => {
          const cells = peritos.map((info) => {
            const value = getFactorValueByPerito(af, info.pid, 'N', varIdx, n);
            return {
              value,
              peso: info.peso
            };
          });
          return {
            codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
            nombre: String(v?.nombre_variable || ('Factor ' + (varIdx + 1))),
            cells,
            bruto: geometricMean(cells.map((cell) => cell.value))
          };
        });
        const sumBruto = rowsRaw.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
        const rows = rowsRaw.map((row) => Object.assign({}, row, {
          normalizado: sumBruto > 0 ? Number(row.bruto || 0) / sumBruto : 0
        }));
        return {
          af,
          n,
          vars,
          peritos,
          rows,
          sumBruto
        };
      }
      const rows = vars.map((v, varIdx) => ({
        codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
        nombre: String(v?.nombre_variable || ('Factor ' + (varIdx + 1))),
        cells: [],
        bruto: 0,
        normalizado: 0
      }));
      return {
        af,
        n,
        vars,
        peritos: [],
        rows,
        sumBruto: 0,
        neutral_mode: true,
        validation_error: 'Faltan matrices Neutral directas. El sistema no genera valores sustitutos.'
      };
    }
    const peritos = getScenarioPeritos(scenarioKey, {
      requireData: false
    }).map((p, idx) => {
      const pid = peritoId(p, idx);
      const peso = peritoPeso(p);
      const kP = `${af}__P__${pid}`;
      const kPO = `${af}__PO__${pid}`;
      const AP = Array.isArray(store[kP]) ? store[kP] : null;
      const APO = Array.isArray(store[kPO]) ? store[kPO] : null;
      const rP = (AP && AP.length === n && savedResults[kP]) ? compute(AP) : null;
      const rPO = (APO && APO.length === n && savedResults[kPO]) ? compute(APO) : null;
      const metrics = scenarioKey === 'P' ? rP : (scenarioKey === 'PO' ? rPO : null);
      const hasData = hasMeaningfulFactorScenarioData(af, p, idx, scenarioKey);
      return {
        p,
        idx,
        pid,
        peso,
        rP,
        rPO,
        metrics,
        hasData
      };
    });
    const rowsRaw = vars.map((v, varIdx) => {
      const cells = peritos.map((info) => {
        const value = getFactorValueByPerito(af, info.pid, scenarioKey, varIdx, n);
        return {
          value,
          peso: info.peso
        };
      });
      return {
        codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
        nombre: String(v?.nombre_variable || ('Factor ' + (varIdx + 1))),
        cells,
        bruto: geometricMean(cells.map((cell) => cell.value))
      };
    });
    const sumBruto = rowsRaw.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
    const rows = rowsRaw.map((row) => Object.assign({}, row, {
      normalizado: sumBruto > 0 ? Number(row.bruto || 0) / sumBruto : 0
    }));
    return {
      af,
      n,
      vars,
      peritos,
      rows,
      sumBruto
    };
  };
  const getSubfactorScenarioSheet = (scenarioKey, factorCodigo) => {
    const af = String(cfAfect?.value || '');
    const subs = ((getSubfMap()[af] || [])
      .filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || '').trim() === String(factorCodigo || '').trim())
      .sort((a, b) => Number(a?.orden_subfactor || 0) - Number(b?.orden_subfactor || 0)));
    const subCount = subs.length;
    if (scenarioKey === 'N') {
      const peritosN = getScenarioPeritos('N', {
        requireData: true,
        pad: factorCodigo
      });
      if (peritosN.length >= 1) {
        const peritos = peritosN.map((p, idx) => {
          const pid = peritoId(p, idx);
          const peso = peritoPeso(p);
          const kn = `${af}__N__${pid}__${factorCodigo}`;
          const AN = Array.isArray(getSubfStore()[kn]) ? getSubfStore()[kn] : null;
          const rN = (AN && AN.length === subCount && getSubfSaved()[kn]) ? compute(AN) : null;
          return {
            p,
            idx,
            pid,
            peso,
            rN,
            hasData: !!(AN && AN.length === subCount)
          };
        });
        const rowsRaw = subs.map((sf, sfIdx) => {
          const cells = peritos.map((info) => {
            const value = getSubfactorValueByPerito(af, info.pid, 'N', factorCodigo, sfIdx, subCount);
            return {
              value,
              peso: info.peso
            };
          });
          return {
            codigo: String(sf?.codigo_subfactor || ('SF' + (sfIdx + 1))),
            nombre: String(sf?.nombre_subfactor || ('Subfactor ' + (sfIdx + 1))),
            cells,
            bruto: geometricMean(cells.map((cell) => cell.value))
          };
        });
        const sumBruto = rowsRaw.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
        const rows = rowsRaw.map((row) => Object.assign({}, row, {
          normalizado: sumBruto > 0 ? Number(row.bruto || 0) / sumBruto : 0
        }));
        return {
          af,
          factorCodigo: String(factorCodigo || ''),
          subs,
          subCount,
          peritos,
          rows,
          sumBruto
        };
      }
      return {
        af,
        factorCodigo: String(factorCodigo || ''),
        subs,
        subCount,
        peritos: [],
        rows: subs.map((sf, sfIdx) => ({
          codigo: String(sf?.codigo_subfactor || ('SF' + (sfIdx + 1))),
          nombre: String(sf?.nombre_subfactor || ('Subfactor ' + (sfIdx + 1))),
          cells: [],
          bruto: 0,
          normalizado: 0
        })),
        sumBruto: 0,
        neutral_mode: true
      };
    }
    const peritos = getScenarioPeritos(scenarioKey, {
      requireData: true,
      pad: factorCodigo
    }).map((p, idx) => {
      const pid = peritoId(p, idx);
      const peso = peritoPeso(p);
      const kP = `${af}__P__${pid}__${factorCodigo}`;
      const kPO = `${af}__PO__${pid}__${factorCodigo}`;
      const AP = Array.isArray(getSubfStore()[kP]) ? getSubfStore()[kP] : null;
      const APO = Array.isArray(getSubfStore()[kPO]) ? getSubfStore()[kPO] : null;
      const rP = (AP && AP.length === subCount && getSubfSaved()[kP]) ? compute(AP) : null;
      const rPO = (APO && APO.length === subCount && getSubfSaved()[kPO]) ? compute(APO) : null;
      const metrics = scenarioKey === 'P' ? rP : (scenarioKey === 'PO' ? rPO : null);
      return {
        p,
        idx,
        pid,
        peso,
        rP,
        rPO,
        metrics
      };
    });
    const rowsRaw = subs.map((sf, sfIdx) => {
      const cells = peritos.map((info) => {
        const value = getSubfactorValueByPerito(af, info.pid, scenarioKey, factorCodigo, sfIdx, subCount);
        return {
          value,
          peso: info.peso
        };
      });
      return {
        codigo: String(sf?.codigo_subfactor || ('SF' + (sfIdx + 1))),
        nombre: String(sf?.nombre_subfactor || ('Subfactor ' + (sfIdx + 1))),
        cells,
        bruto: geometricMean(cells.map((cell) => cell.value))
      };
    });
    const sumBruto = rowsRaw.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
    const rows = rowsRaw.map((row) => Object.assign({}, row, {
      normalizado: sumBruto > 0 ? Number(row.bruto || 0) / sumBruto : 0
    }));
    return {
      af,
      factorCodigo: String(factorCodigo || ''),
      subs,
      subCount,
      peritos,
      rows,
      sumBruto
    };
  };
  const buildAhpAcademicTraceHtml = (scenarioKey = 'N') => {
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    const n = vars.length;
    if (!n) return '';
    const peritos = getScenarioPeritos(scenarioKey, {
      requireData: true
    });
    if (!peritos.length) return '';
    const fmt = (v, dec = 5) => Number(v || 0).toFixed(dec).replace('.', ',');
    const fmtPct = (v) => `${(Number(v||0)*100).toFixed(4).replace('.',',')}%`;
    const labels = vars.map((v, idx) => String(v?.codigo_variable || ('F' + (idx + 1))));
    const peritoItems = peritos.map((p, idxP) => {
      const pid = peritoId(p, idxP);
      const key = `${af}__${scenarioKey}__${pid}`;
      const A = getProjectedFactorMatrix(af, Array.isArray(store[key]) ? store[key] : null).matrix;
      if (!A || A.length !== n || !savedResults[key]) return '';
      const r = compute(A);
      if (!r) return '';
      const peritoNombre = String(p?.nombre_perito || ('Perito ' + (idxP + 1)));
      const isFirst = idxP === 0 || peritoNombre.toLowerCase().includes('laura');
      const collapseId = `ahp_acad_${scenarioKey}_${idxP}`.replace(/[^a-zA-Z0-9_]/g, '');
      const headCells = labels.map((label) => `<th class="text-center">${esc(label)}</th>`).join('');
      const matrixRows = A.map((row, i) => `<tr><th>${esc(labels[i])}</th>${row.map((v)=>`<td class="text-end">${fmt(v,5)}</td>`).join('')}</tr>`).join('');
      const colSumRow = `<tr class="table-light fw-bold"><th>Suma columnas</th>${r.colSums.map((v)=>`<td class="text-end">${fmt(v,5)}</td>`).join('')}</tr>`;
      const normRows = (r.normMatrix || []).map((row, i) => `<tr><th>${esc(labels[i])}</th>${row.map((v)=>`<td class="text-end">${fmt(v,8)}</td>`).join('')}<td class="text-end">${fmt(r.rowSums?.[i],6)}</td><td class="text-end fw-semibold">${fmt(r.w?.[i],8)}</td><td class="text-end fw-semibold">${fmtPct(r.w?.[i])}</td></tr>`).join('');
      const sumW = (r.w || []).reduce((acc, v) => acc + Number(v || 0), 0);
      const consistencyRows = labels.map((label, i) => `<tr><td>${esc(label)}</td><td class="text-end">${fmt(r.Aw?.[i],6)}</td><td class="text-end">${fmt(r.w?.[i],8)}</td><td class="text-end">${fmt(r.lambdas?.[i],6)}</td></tr>`).join('');
      const factorVectorRows = labels.map((label, i) => `<tr><td>${esc(label)} - ${esc(String(vars[i]?.nombre_variable||''))}</td><td class="text-end fw-semibold">${fmt(r.w?.[i],8)}</td><td class="text-end fw-semibold">${fmtPct(r.w?.[i])}</td></tr>`).join('');
      return `<div class="accordion-item">
        <h2 class="accordion-header" id="${collapseId}_head">
          <button class="accordion-button ${isFirst?'':'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="${isFirst?'true':'false'}" aria-controls="${collapseId}">
            <span class="fw-semibold me-2">${esc(peritoNombre)}</span>
            <span class="badge text-bg-primary me-1">Vector propio por promedio de filas</span>
            <span class="badge ${r.cr<=getThreshold(n)?'text-bg-success':'text-bg-danger'}">CR ${fmtPct(r.cr)}</span>
          </button>
        </h2>
        <div id="${collapseId}" class="accordion-collapse collapse ${isFirst?'show':''}" aria-labelledby="${collapseId}_head">
          <div class="accordion-body">
            <div class="alert alert-info small mb-3"><strong>Lectura academica:</strong> este bloque replica la hoja de Excel. El peso de cada factor sale de normalizar cada columna de la matriz, sumar cada fila normalizada y dividir entre <code>n</code>. Ese promedio de fila es el <strong>vector propio aproximado</strong> usado como peso AHP.</div>
            <div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Matriz comparaciones</th>${headCells}</tr></thead><tbody>${matrixRows}${colSumRow}</tbody></table></div>
            <div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Matriz normalizada</th>${headCells}<th>Suma filas</th><th>Media suma filas</th><th>Peso %</th></tr></thead><tbody>${normRows}<tr class="table-light fw-bold"><td>Sumas</td>${labels.map(()=>'<td class="text-end">1,00000000</td>').join('')}<td></td><td class="text-end">${fmt(sumW,8)}</td><td class="text-end">${fmtPct(sumW)}</td></tr></tbody></table></div>
            <div class="row g-3">
              <div class="col-12 col-lg-6"><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Factor</th><th>Vector propio</th><th>Peso %</th></tr></thead><tbody>${factorVectorRows}</tbody></table></div></div>
              <div class="col-12 col-lg-6"><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Factor</th><th>Fila total A*w</th><th>Vector w</th><th>&lambda; fila</th></tr></thead><tbody>${consistencyRows}<tr class="table-light"><td colspan="3"><strong>&lambda;max promedio</strong></td><td class="text-end fw-bold">${fmt(r.lambdaMax,6)}</td></tr><tr><td colspan="3"><strong>CI = (&lambda;max - n) / (n - 1)</strong></td><td class="text-end">${fmt(r.ci,8)}</td></tr><tr><td colspan="3"><strong>RI Saaty para n=${n}</strong></td><td class="text-end">${fmt(r.ri,2)}</td></tr><tr class="${r.cr<=getThreshold(n)?'table-success':'table-danger'}"><td colspan="3"><strong>CR = CI / RI</strong></td><td class="text-end fw-bold">${fmt(r.cr,8)} (${fmtPct(r.cr)})</td></tr></tbody></table></div></div>
            </div>
          </div>
        </div>
      </div>`;
    }).filter(Boolean).join('');
    if (!peritoItems) return '';
    return `<div class="border rounded-3 p-3 mb-3">
      <h6 class="mb-1">Modelo academico AHP por perito</h6>
      <div class="small text-secondary mb-2">Secuencia completa tipo Excel para auditar como nace el peso del factor antes del consolidado grupal del 7.3.</div>
      <div class="accordion" id="ahpAcademicTraceFactors">${peritoItems}</div>
    </div>`;
  };
  const renderFactorTrace = () => {
    if (!rcFactorTraceWrap) return;
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    if (!vars.length) {
      rcFactorTraceWrap.innerHTML = '';
      return;
    }
    const escenarios = ['N'];
    const panes = escenarios.map((scenarioKey, idxEsc) => {
      const meta = escMeta(scenarioKey);
      const sheet = getFactorScenarioSheet(scenarioKey);
      const rowsScenario = getScenarioPeritos(scenarioKey, {
        requireData: false
      });
      if (!rowsScenario.length) return '';
      const rawRows = vars.map((v, varIdx) => ({
        codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
        nombre: String(v?.nombre_variable || ('Factor ' + (varIdx + 1))),
        values: rowsScenario.map((p, idxP) => Number(getFactorValueByPerito(af, peritoId(p, idxP), scenarioKey, varIdx, sheet.n) || 0))
      }));
      const rowsWithComparative = rawRows.map((row) => Object.assign({}, row, {
        agg_arit: arithmeticMean(row.values),
        agg_geom: geometricMean(row.values),
        agg_med: medianValue(row.values)
      }));
      const sumArit = rowsWithComparative.reduce((acc, row) => acc + Number(row.agg_arit || 0), 0);
      const sumGeom = rowsWithComparative.reduce((acc, row) => acc + Number(row.agg_geom || 0), 0);
      const sumMed = rowsWithComparative.reduce((acc, row) => acc + Number(row.agg_med || 0), 0);
      const accordionId = `rf_main_accordion_${scenarioKey.toLowerCase()}`;
      const factorsHtml = rowsWithComparative.map((row, idx) => {
        const normGeom = sumGeom > 0 ? Number(row.agg_geom || 0) / sumGeom : 0;
        const normArit = sumArit > 0 ? Number(row.agg_arit || 0) / sumArit : 0;
        const normMed = sumMed > 0 ? Number(row.agg_med || 0) / sumMed : 0;
        const diff = normGeom !== 0 ? ((normMed - normGeom) / normGeom) * 100 : 0;
        const absDiff = Math.abs(diff);
        const estado = absDiff >= 20 ? 'Discrepancia' : (absDiff >= 10 ? 'Revisar' : 'OK');
        const estadoBadge = estado === 'OK' ?
          '<span class="badge text-bg-success">OK</span>' :
          (estado === 'Revisar' ? '<span class="badge text-bg-warning">Revisar</span>' : '<span class="badge text-bg-danger">Discrepancia</span>');
        const peritosIncluidos = row.values.map((v, idxP) => {
          const p = rowsScenario[idxP];
          return `<span class="badge text-bg-light border text-dark">${esc(String(p?.nombre_perito||'Perito'))} ${(v*100).toFixed(2)}%</span>`;
        }).join(' ');
        const valoresDec = row.values.map((v) => Number(v || 0).toFixed(6)).join(' x ');
        const formulaHtml = `<details class="border rounded-3 bg-light mt-3">
          <summary class="p-2 fw-semibold" style="cursor:pointer"><i class="bi bi-calculator"></i> Formula usada para ${esc(row.codigo)}</summary>
          <div class="px-3 pb-3 small text-secondary">
            <div class="mb-1"><strong>1. Valor por perito:</strong> sale del vector propio aproximado de 7.2: se normaliza cada columna de la matriz, se suma cada fila normalizada y se divide entre <code>n</code>.</div>
            <div class="mb-1"><strong>2. Media geometrica grupal:</strong> <code>GM = (v1 x v2 x ... x vn)^(1/n)</code>. Para este factor, en escala decimal: <code>(${esc(valoresDec)})^(1/${Math.max(row.values.length,1)}) = ${Number(row.agg_geom||0).toFixed(6)}</code>, equivalente a <code>${(Number(row.agg_geom||0)*100).toFixed(4)}%</code>.</div>
            <div class="mb-1"><strong>3. Peso recomendado:</strong> <code>Peso = GM del factor / SUMA(GM de todos los factores)</code>. Resultado: <code>${(normGeom*100).toFixed(4)}%</code>.</div>
            <div class="mb-1"><strong>4. Contraste robusto:</strong> se calcula tambien con mediana: <code>Mediana normalizada = mediana del factor / SUMA(medianas)</code>.</div>
            <div class="mb-0"><strong>5. Diferencia %:</strong> <code>((Mediana normalizada - Geometrica normalizada) / Geometrica normalizada) x 100</code>. Si es menor al 10% se marca OK.</div>
          </div>
        </details>`;
        const detalleTable = `<div class="table-responsive mt-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Peso AHP individual del factor dentro de la matriz Neutral (N) del perito, calculado en 7.2.">Valor</th><th>Normalizado arit.</th><th>Normalizado geom.</th><th>Normalizado mediana</th><th>Diferencia %</th></tr></thead><tbody>${row.values.map((v,idxP)=>{
          const p=rowsScenario[idxP];
          return `<tr><td>${esc(String(p?.nombre_perito||'Perito'))}</td><td>${(v*100).toFixed(4)}%</td><td>${(normArit*100).toFixed(4)}%</td><td><strong>${(normGeom*100).toFixed(4)}%</strong></td><td>${(normMed*100).toFixed(4)}%</td><td>${diff.toFixed(4)}%</td></tr>`;
        }).join('')}</tbody></table></div>`;
        const inner = `<div class="row g-2">
          <div class="col-12 col-md-4"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Es el resultado oficial del factor en 7.3: media geometrica del factor dividida entre la suma de medias geometricas de todos los factores."><div class="small text-secondary">Peso del factor</div><div class="fw-bold">${(normGeom*100).toFixed(4)}%</div><div class="small text-secondary mt-1">Lectura geometrica normalizada</div></div></div>
          <div class="col-12 col-md-4"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="La media geometrica es recomendada para consolidar AHP grupal porque respeta las proporciones entre juicios de varios peritos."><div class="small text-secondary">Metodo recomendado</div><div class="fw-bold">Media geometrica normalizada</div><div class="small text-secondary mt-1">Salida AHP recomendada</div></div></div>
          <div class="col-12 col-md-4"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Son los peritos con matriz Neutral (N) guardada que aportan pesos AHP al calculo de este factor."><div class="small text-secondary">Peritos incluidos</div><div class="d-flex flex-wrap gap-1 mt-1">${peritosIncluidos || '<span class="text-secondary">Sin peritos</span>'}</div></div></div>
        </div>${formulaHtml}${detalleTable}`;
        const collapseId = `rf_${scenarioKey.toLowerCase()}_${row.codigo}`;
        const show = idx === 0 ? 'show' : '';
        return `<div class="accordion-item">
        <h2 class="accordion-header" id="${collapseId}_head">
          <button class="accordion-button ${show?'':'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="${show?'true':'false'}" aria-controls="${collapseId}">
            <span class="fw-semibold me-2">${esc(row.codigo)} - ${esc(row.nombre)}</span>
            ${estadoBadge}
            <span class="badge text-bg-primary ms-1">Peso ${(normGeom*100).toFixed(2)}%</span>
          </button>
        </h2>
        <div id="${collapseId}" class="accordion-collapse collapse ${show}" aria-labelledby="${collapseId}_head" data-bs-parent="#${accordionId}">
          <div class="accordion-body">${inner}</div>
        </div>
      </div>`;
      }).join('');
      if (!factorsHtml) return '';
      return `<div class="border rounded-3 p-3 ${idxEsc===0?'':'d-none'} rf-scenario-pane" data-scenario="${scenarioKey}"><h6 class="mb-2">Trazabilidad de Factores - ${meta.txt}</h6><div class="accordion" id="${accordionId}">${factorsHtml}</div></div>`;
    }).filter(Boolean);
    if (!panes.length) {
      rcFactorTraceWrap.innerHTML = '';
      return;
    }
    const nav = `<div class="d-flex gap-2 flex-wrap mb-3">` + panes.map((pane) => {
      const key = String(pane.match(/data-scenario="([^"]+)"/)?.[1] || '');
      return `<button type="button" class="btn btn-sm btn-primary rf-scenario-tab" data-target="${key}">${escMeta(key).txt}</button>`;
    }).join('') + `</div>`;
    const sheet0 = getFactorScenarioSheet('N');
    const rowsScenario0 = getScenarioPeritos('N', {
      requireData: false
    });
    const topFactors0 = vars.map((v, varIdx) => ({
      codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
      agg_geom: geometricMean(rowsScenario0.map((p, idxP) => Number(getFactorValueByPerito(af, peritoId(p, idxP), 'N', varIdx, sheet0.n) || 0)))
    })).sort((a, b) => Number(b.agg_geom || 0) - Number(a.agg_geom || 0));
    const sumTopGeom = topFactors0.reduce((acc, r) => acc + Number(r.agg_geom || 0), 0);
    const topBadges = topFactors0.map((r) => {
      const norm = sumTopGeom > 0 ? Number(r.agg_geom || 0) / sumTopGeom : 0;
      return `<span class="badge text-bg-light border text-dark">${esc(String(r.codigo))} ${(norm*100).toFixed(2)}%</span>`;
    }).join(' ');
    const fmtDec = (v) => Number(v || 0).toFixed(5).replace('.', ',');
    const excelRows0 = vars.map((v, varIdx) => {
      const values = rowsScenario0.map((p, idxP) => Number(getFactorValueByPerito(af, peritoId(p, idxP), 'N', varIdx, sheet0.n) || 0));
      return {
        codigo: String(v?.codigo_variable || ('F' + (varIdx + 1))),
        nombre: String(v?.nombre_variable || ('Factor ' + (varIdx + 1))),
        values,
        agregado: geometricMean(values)
      };
    });
    const sumExcelAgregado = excelRows0.reduce((acc, row) => acc + Number(row.agregado || 0), 0);
    const excelRowsNorm = excelRows0.map((row) => Object.assign({}, row, {
      normalizado: sumExcelAgregado > 0 ? Number(row.agregado || 0) / sumExcelAgregado : 0
    }));
    const peritoSums = rowsScenario0.map((p, idxP) => excelRowsNorm.reduce((acc, row) => acc + Number(row.values?.[idxP] || 0), 0));
    const peritoHeaders = rowsScenario0.map((p, idxP) => `<th class="text-center">${esc(String(p?.nombre_perito||('Perito '+(idxP+1))))}</th>`).join('');
    const excelBody = excelRowsNorm.map((row) => `<tr>
      <td><strong>${esc(row.codigo)}</strong> - ${esc(row.nombre)}</td>
      ${row.values.map((v)=>`<td class="text-end">${fmtDec(v)}</td>`).join('')}
      <td class="text-end">${fmtDec(row.agregado)}</td>
      <td class="text-end fw-semibold">${fmtDec(row.normalizado)}</td>
    </tr>`).join('');
    const excelTableHtml = `<div class="border rounded-3 overflow-hidden mb-3">
      <div class="px-3 py-2 fw-bold text-center" style="background:#92d050;color:#000;">PASO 3 - PONDERACION DE LOS FACTORES</div>
      <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0 align-middle">
          <thead class="table-light"><tr><th>Variables explicativas</th>${peritoHeaders}<th class="text-center">Valor agregado</th><th class="text-center">Valor normalizado</th></tr></thead>
          <tbody>${excelBody}<tr class="table-light fw-bold"><td>Sumas</td>${peritoSums.map((v)=>`<td class="text-end">${fmtDec(v)}</td>`).join('')}<td class="text-end">${fmtDec(sumExcelAgregado)}</td><td class="text-end">${fmtDec(excelRowsNorm.reduce((acc,row)=>acc+Number(row.normalizado||0),0))}</td></tr></tbody>
        </table>
      </div>
      <div class="small text-secondary p-2">
        <strong>Valor agregado:</strong> <code>MEDIA.GEOM(valores de los peritos en la fila)</code>. <strong>Valor normalizado:</strong> <code>Valor agregado / SUMA(valor agregado)</code>. Esta es la misma lectura que tu tabla de Excel, aplicada a los factores AHP del numeral 7.2.
      </div>
    </div>`;
    const academicTraceHtml = buildAhpAcademicTraceHtml('N');
    const rawR = vars.map((v, varIdx) => ({
      values: rowsScenario0.map((p, idxP) => Number(getFactorValueByPerito(af, peritoId(p, idxP), 'N', varIdx, sheet0.n) || 0))
    })).map((row) => ({
      agg_geom: geometricMean(row.values),
      agg_med: medianValue(row.values)
    }));
    const sumGeomR = rawR.reduce((acc, row) => acc + Number(row.agg_geom || 0), 0);
    const sumMedR = rawR.reduce((acc, row) => acc + Number(row.agg_med || 0), 0);
    const diffsR = rawR.map((row) => {
      const normGeom = sumGeomR > 0 ? Number(row.agg_geom || 0) / sumGeomR : 0;
      const normMed = sumMedR > 0 ? Number(row.agg_med || 0) / sumMedR : 0;
      return normGeom !== 0 ? Math.abs((normMed - normGeom) / normGeom * 100) : 0;
    });
    const warnR = diffsR.filter((d) => d >= 10 && d < 20).length;
    const badR = diffsR.filter((d) => d >= 20).length;
    const lecturaBadgeR = badR > 0 ?
      '<span class="badge text-bg-danger">Discrepancia</span>' :
      (warnR > 0 ? '<span class="badge text-bg-warning">Revisar</span>' : '<span class="badge text-bg-success">Consistente</span>');
    rcFactorTraceWrap.innerHTML = `<div class="border rounded-3 p-3">
      <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
        <div>
          <h6 class="mb-1">Lectura por factor</h6>
          <div class="small text-secondary">Vista compacta con peso AHP recomendado. Abre cada factor para revisar el detalle.</div>
        </div>
        <div class="text-end">
          <div class="small text-secondary" data-bs-toggle="tooltip" data-bs-placement="top" title="Cantidad de factores activos que entran al resumen 7.3. No es cantidad de peritos.">Factores leidos</div>
          <div class="fw-semibold">${vars.length}</div>
        </div>
      </div>
      ${excelTableHtml}
      ${academicTraceHtml}
      <div class="row g-2 mb-3">
        <div class="col-12 col-md-3"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Numero de factores que tienen lectura AHP en el resumen actual."><div class="small text-secondary">Factores con datos</div><div class="fw-bold">${vars.length}</div></div></div>
        <div class="col-12 col-md-3"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="El modulo trabaja exclusivamente con la matriz Neutral (N)."><div class="small text-secondary">Escenario autoritativo</div><div class="fw-bold">Neutral (N)</div></div></div>
        <div class="col-12 col-md-3"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Compara media geometrica normalizada contra mediana normalizada. OK si la diferencia es menor al 10%, Revisar entre 10% y 20%, Discrepancia si supera 20%."><div class="small text-secondary">Lectura robusta</div><div class="fw-bold">${lecturaBadgeR}</div></div></div>
        <div class="col-12 col-md-3"><div class="border rounded-3 p-2 bg-light h-100" data-bs-toggle="tooltip" data-bs-placement="top" title="Muestra todos los factores calificados, ordenados de mayor a menor aporte. Antes solo mostraba los tres mayores."><div class="small text-secondary">Aportes por factor</div><div class="d-flex flex-wrap gap-1 mt-1">${topBadges || '<span class="text-secondary">Sin datos</span>'}</div></div></div>
      </div>
      ${nav}${panes.join('')}
    </div>`;
    wireBootstrapTooltips(rcFactorTraceWrap);
  };
  const buildSubfactorTraceHtml = () => {
    const af = String(cfAfect?.value || '');
    const subRows = getResumenSubfactores();
    if (!subRows.length) {
      return '';
    }
    const grouped = {};
    subRows.forEach((r) => {
      const key = `${r.factor_codigo}__${r.factor_nombre}`;
      if (!grouped[key]) grouped[key] = [];
      grouped[key].push(r);
    });
    const escenarios = ['N'];
    return escenarios.map((scenarioKey) => {
      const meta = escMeta(scenarioKey);
      const factorResumen = getResumenCalificacionesDetalle();
      const factorMap = {};
      factorResumen.forEach((r) => {
        factorMap[r.codigo] = r;
      });
      const formula = scenarioKey === 'N' ?
        'Neutral (N) local = prioridad obtenida de la matriz Neutral directa de cada consultor. Despues se toma la media geometrica por fila y se normaliza. Aporte global N = peso factor N x peso local N.' :
        `Valor agregado local = MEDIA.GEOM(calificaciones de los peritos en la fila). Valor normalizado local = valor agregado local / SUMA(valores agregados locales del factor).`;
      const cards = Object.entries(grouped).map(([key, items]) => {
        const factorCodigo = items[0]?.factor_codigo || '';
        const factorNombre = items[0]?.factor_nombre || '';
        const factorPeso = Number((factorMap[factorCodigo] || {})[meta.key] || 0);
        const sheet = getSubfactorScenarioSheet(scenarioKey, factorCodigo);
        const peritos = sheet.peritos;
        if (!peritos.length) return '';
        const headPeritos = peritos.map((info) => `<th>${esc(String(info.p?.nombre_perito||'Perito'))}<div class="small text-secondary">Peso ${Number(info.peso||0).toFixed(2)}</div></th>`).join('');
        const body = sheet.rows.map((row, idx) => `<tr><td><strong>${esc(row.codigo)}</strong> - ${esc(row.nombre)}</td>${row.cells.map((cell)=>`<td>${cell.value===null?'-':((Number(cell.value||0)*100).toFixed(4)+'%')}</td>`).join('')}<td>${(Number(row.bruto||0)*100).toFixed(4)}%</td><td>${(Number(row.normalizado||0)*100).toFixed(4)}%</td><td><strong>${(factorPeso*Number(row.normalizado||0)*100).toFixed(4)}%</strong></td></tr>`).join('');
        const totalBruto = sheet.rows.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
        const totalNormalizado = sheet.rows.reduce((acc, row) => acc + Number(row.normalizado || 0), 0);
        const weightedLambda = weightedAvg(peritos.map((info) => ({
          value: Number((info.rN || info.metrics)?.lambdaMax || 0),
          weight: Number((info.rN || info.metrics) ? info.peso : 0)
        })));
        const weightedCi = weightedAvg(peritos.map((info) => ({
          value: Number((info.rN || info.metrics)?.ci || 0),
          weight: Number((info.rN || info.metrics) ? info.peso : 0)
        })));
        const weightedRi = weightedAvg(peritos.map((info) => ({
          value: Number((info.rN || info.metrics)?.ri || 0),
          weight: Number((info.rN || info.metrics) ? info.peso : 0)
        })));
        const weightedCr = weightedAvg(peritos.map((info) => ({
          value: Number((info.rN || info.metrics)?.cr || 0),
          weight: Number((info.rN || info.metrics) ? info.peso : 0)
        })));
        const metricRows = scenarioKey === 'N' ?
          peritos.map((info) => `<tr><td>${esc(String(info.p?.nombre_perito||'Perito'))}</td><td>${Number(info.peso||0).toFixed(2)}</td><td><span class="badge text-bg-primary">Neutral (N)</span></td></tr>`).join('') :
          peritos.map((info) => {
            const m = info.rN || info.metrics;
            const ok = !!m && (m.cr <= getThreshold(sheet.subCount) + 1e-12);
            return `<tr><td>${esc(String(info.p?.nombre_perito||'Perito'))}</td><td>${Number(info.peso||0).toFixed(2)}</td><td>${m?m.lambdaMax.toFixed(6):'-'}</td><td>${m?m.ci.toFixed(6):'-'}</td><td>${m?m.ri.toFixed(6):'-'}</td><td>${m?m.cr.toFixed(6):'-'}</td><td><span class="badge ${ok?'text-bg-success':'text-bg-danger'}">${ok?'Cumple':'No cumple'}</span></td></tr>`;
          }).join('');
        const metricsTable = scenarioKey === 'N' ?
          `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito</th><th>Peso</th><th>Lectura</th></tr></thead><tbody>${metricRows}</tbody></table>` :
          `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito</th><th>Peso</th><th>&lambda;max</th><th>CI</th><th>RI</th><th>CR</th><th>Estado</th></tr></thead><tbody>${metricRows}</tbody><tfoot><tr class="table-light"><th>Promedio ponderado</th><th>${peritos.reduce((acc,info)=>acc+Number(info.peso||0),0).toFixed(2)}</th><th>${weightedLambda.toFixed(6)}</th><th>${weightedCi.toFixed(6)}</th><th>${weightedRi.toFixed(6)}</th><th>${weightedCr.toFixed(6)}</th><th>${weightedCr <= getThreshold(sheet.subCount) + 1e-12 ? '<span class="badge text-bg-success">Cumple</span>' : '<span class="badge text-bg-danger">No cumple</span>'}</th></tr></tfoot></table>`;
        return `<div class="border rounded-2 p-2 mb-3"><div class="small fw-semibold mb-2">${esc(factorCodigo)} - ${esc(factorNombre)} | Plantilla tipo hoja de calculo por perito / factor | Peso factor ${meta.txt}: ${(factorPeso*100).toFixed(4)}%</div><div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Subfactor</th>${headPeritos}<th>Valor agregado</th><th>Valor normalizado</th><th>Aporte global ${meta.txt}</th></tr></thead><tbody>${body}</tbody><tfoot><tr class="table-light"><th>Sumas ${esc(factorCodigo)}</th>${peritos.map(()=>'<th>100.0000%</th>').join('')}<th>${(totalBruto*100).toFixed(4)}%</th><th>${(totalNormalizado*100).toFixed(4)}%</th><th>${(factorPeso*totalNormalizado*100).toFixed(4)}%</th></tr></tfoot></table></div><div class="border rounded-2 p-2 bg-light">${metricsTable}</div></div>`;
      }).join('');
      return `<div class="border rounded-3 p-3 mb-3"><h6 class="mb-2">Trazabilidad de Subfactores - ${meta.txt}</h6><div class="small text-secondary mb-2">Plantilla tipo hoja de calculo por perito / factor. ${formula}</div>${cards}</div>`;
    }).join('');
  };
  const buildSubfactorTraceHtmlByFactor = (factorCodigo, factorNombre = '') => {
    const escenarios = ['N'];
    const factorResumen = getResumenCalificacionesDetalle();
    const factorMap = {};
    factorResumen.forEach((r) => {
      factorMap[r.codigo] = r;
    });
    return escenarios.map((scenarioKey) => {
      const meta = escMeta(scenarioKey);
      const factorPeso = Number((factorMap[factorCodigo] || {})[meta.key] || 0);
      const sheet = getSubfactorScenarioSheet(scenarioKey, factorCodigo);
      const peritos = sheet.peritos;
      const neutralMode = sheet.neutral_mode === true;
      if (!neutralMode && !peritos.length) return '';
      const headPeritos = neutralMode ?
        '<th>Neutral consolidado</th>' :
        peritos.map((info) => `<th>${esc(String(info.p?.nombre_perito||'Perito'))}<div class="small text-secondary">Peso ${Number(info.peso||0).toFixed(2)}</div></th>`).join('');
      const body = sheet.rows.map((row) => `<tr><td><strong>${esc(row.codigo)}</strong> - ${esc(row.nombre)}</td>${row.cells.map((cell)=>`<td>${cell.value===null?'-':((Number(cell.value||0)*100).toFixed(4)+'%')}</td>`).join('')}<td>${(Number(row.bruto||0)*100).toFixed(4)}%</td><td>${(Number(row.normalizado||0)*100).toFixed(4)}%</td><td><strong>${(factorPeso*Number(row.normalizado||0)*100).toFixed(4)}%</strong></td></tr>`).join('');
      const totalBruto = sheet.rows.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
      const totalNormalizado = sheet.rows.reduce((acc, row) => acc + Number(row.normalizado || 0), 0);
      const metricRows = scenarioKey === 'N' ?
        `<tr><td>Neutral (N)</td><td>-</td><td><span class="badge text-bg-primary">Lectura neutral</span></td></tr>` :
        peritos.map((info) => {
          const m = info.rN || info.metrics;
          const ok = !!m && (m.cr <= getThreshold(sheet.subCount) + 1e-12);
          return `<tr><td>${esc(String(info.p?.nombre_perito||'Perito'))}</td><td>${Number(info.peso||0).toFixed(2)}</td><td>${m?m.lambdaMax.toFixed(6):'-'}</td><td>${m?m.ci.toFixed(6):'-'}</td><td>${m?m.ri.toFixed(6):'-'}</td><td>${m?m.cr.toFixed(6):'-'}</td><td><span class="badge ${ok?'text-bg-success':'text-bg-danger'}">${ok?'Cumple':'No cumple'}</span></td></tr>`;
        }).join('');
      const weightedLambda = weightedAvg(peritos.map((info) => ({
        value: Number((info.rN || info.metrics)?.lambdaMax || 0),
        weight: Number((info.rN || info.metrics) ? info.peso : 0)
      })));
      const weightedCi = weightedAvg(peritos.map((info) => ({
        value: Number((info.rN || info.metrics)?.ci || 0),
        weight: Number((info.rN || info.metrics) ? info.peso : 0)
      })));
      const weightedRi = weightedAvg(peritos.map((info) => ({
        value: Number((info.rN || info.metrics)?.ri || 0),
        weight: Number((info.rN || info.metrics) ? info.peso : 0)
      })));
      const weightedCr = weightedAvg(peritos.map((info) => ({
        value: Number((info.rN || info.metrics)?.cr || 0),
        weight: Number((info.rN || info.metrics) ? info.peso : 0)
      })));
      const metricsTable = scenarioKey === 'N' ?
        `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito/Base</th><th>Peso</th><th>Lectura</th></tr></thead><tbody>${metricRows}</tbody></table>` :
        `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito</th><th>Peso</th><th>&lambda;max</th><th>CI</th><th>RI</th><th>CR</th><th>Estado</th></tr></thead><tbody>${metricRows}</tbody><tfoot><tr class="table-light"><th>Promedio ponderado</th><th>${peritos.reduce((acc,info)=>acc+Number(info.peso||0),0).toFixed(2)}</th><th>${weightedLambda.toFixed(6)}</th><th>${weightedCi.toFixed(6)}</th><th>${weightedRi.toFixed(6)}</th><th>${weightedCr.toFixed(6)}</th><th>${weightedCr <= getThreshold(sheet.subCount) + 1e-12 ? '<span class="badge text-bg-success">Cumple</span>' : '<span class="badge text-bg-danger">No cumple</span>'}</th></tr></tfoot></table>`;
      const formula = scenarioKey === 'N' ?
        'Neutral (N) local se construye con los juicios neutral de los peritos. Luego se normaliza y se integra como: aporte global N = peso factor N x peso local N.' :
        `Valor agregado local = MEDIA.GEOM(calificaciones de los peritos en la fila). Valor normalizado local = valor agregado local / SUMA(valores agregados locales del factor).`;
      const footerCols = neutralMode ? '<th class="text-center text-secondary">-</th><th class="text-center text-secondary">-</th>' : peritos.map(() => '<th>100.0000%</th>').join('');
      const totalCols = (neutralMode ? 2 : peritos.length) + 4;
      return `<div class="border rounded-3 p-3 mb-3"><h6 class="mb-2">Escenario ${meta.txt}</h6><div class="small text-secondary mb-2">${esc(factorCodigo)} - ${esc(factorNombre || factorCodigo)} | Peso factor ${meta.txt}: ${(factorPeso*100).toFixed(4)}% | ${formula}</div><div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr class="table-light"><th colspan="${totalCols}">Peso del factor ${meta.txt}: <strong>${(factorPeso*100).toFixed(4)}%</strong> | Formula de validacion: <code>${(factorPeso*100).toFixed(4)}% x valor normalizado del subfactor = aporte global</code></th></tr><tr><th>Subfactor</th>${headPeritos}<th>Valor agregado</th><th>Valor normalizado</th><th>Aporte global ${meta.txt}</th></tr></thead><tbody>${body}</tbody><tfoot><tr class="table-light"><th>Sumas ${esc(factorCodigo)}</th>${footerCols}<th>${(totalBruto*100).toFixed(4)}%</th><th>${(totalNormalizado*100).toFixed(4)}%</th><th>${(factorPeso*totalNormalizado*100).toFixed(4)}%</th></tr></tfoot></table></div><div class="border rounded-2 p-2 bg-light">${metricsTable}</div></div>`;
    }).join('');
  };
  const buildSubfactorScenarioCard = (scenarioKey, factorCodigo, factorNombre = '') => {
    const meta = escMeta(scenarioKey);
    const factorResumen = getResumenCalificacionesDetalle();
    const factorMap = {};
    factorResumen.forEach((r) => {
      factorMap[r.codigo] = r;
    });
    const factorPeso = Number((factorMap[factorCodigo] || {})[meta.key] || 0);
    const sheet = getSubfactorScenarioSheet(scenarioKey, factorCodigo);
    const peritos = sheet.peritos;
    const neutralMode = sheet.neutral_mode === true;
    if (!neutralMode && !peritos.length) return '';
    if (scenarioKey === 'N') {
      const rowsN = getScenarioPeritos('N', {
        requireData: true,
        pad: factorCodigo
      });
      if (!rowsN.length) return '';
      const headCols = rowsN.map((p, idxP) => `<th>${esc(String(p?.nombre_perito||('Perito '+(idxP+1))))}<div class="small text-secondary">Neutral del perito</div></th>`).join('');
      const rawRows = sheet.rows.map((row, sfIdx) => ({
        codigo: String(row.codigo || ('SF' + (sfIdx + 1))),
        nombre: String(row.nombre || ('Subfactor ' + (sfIdx + 1))),
        values: rowsN.map((p, idxP) => Number(getSubfactorValueByPerito(String(cfAfect?.value || ''), peritoId(p, idxP), 'N', factorCodigo, sfIdx, sheet.subCount) || 0))
      })).map((row) => Object.assign({}, row, {
        agg_arit: arithmeticMean(row.values),
        agg_geom: geometricMean(row.values),
        agg_med: medianValue(row.values)
      }));
      const sumArit = rawRows.reduce((acc, row) => acc + Number(row.agg_arit || 0), 0);
      const sumGeom = rawRows.reduce((acc, row) => acc + Number(row.agg_geom || 0), 0);
      const sumMed = rawRows.reduce((acc, row) => acc + Number(row.agg_med || 0), 0);
      const enrichedRows = rawRows.map((row) => {
        const normArit = sumArit > 0 ? Number(row.agg_arit || 0) / sumArit : 0;
        const normGeom = sumGeom > 0 ? Number(row.agg_geom || 0) / sumGeom : 0;
        const normMed = sumMed > 0 ? Number(row.agg_med || 0) / sumMed : 0;
        const aporteArit = factorPeso * normArit;
        const aporteGeom = factorPeso * normGeom;
        const aporteMed = factorPeso * normMed;
        const diff = normGeom !== 0 ? ((normMed - normGeom) / normGeom) * 100 : 0;
        return Object.assign({}, row, {
          normArit,
          normGeom,
          normMed,
          aporteArit,
          aporteGeom,
          aporteMed,
          diff
        });
      });
      const bodyNeutral = enrichedRows.map((row) => `<tr><td><strong>${esc(row.codigo)}</strong> - ${esc(row.nombre)}</td>${row.values.map((v)=>`<td>${(Number(v||0)*100).toFixed(4)}%</td>`).join('')}<td>${(Number(row.agg_arit||0)*100).toFixed(4)}%</td><td>${(row.normArit*100).toFixed(4)}%</td><td>${(Number(row.agg_geom||0)*100).toFixed(4)}%</td><td><strong>${(row.normGeom*100).toFixed(4)}%</strong></td><td><strong>${(row.aporteGeom*100).toFixed(4)}%</strong></td><td>${(Number(row.agg_med||0)*100).toFixed(4)}%</td><td>${(row.normMed*100).toFixed(4)}%</td><td>${(row.aporteMed*100).toFixed(4)}%</td><td>${row.diff.toFixed(4)}%</td></tr>`).join('');
      const compactRows = enrichedRows
        .slice()
        .sort((a, b) => Number(b.aporteGeom || 0) - Number(a.aporteGeom || 0))
        .map((row, idx) => `<tr>
          <td class="text-secondary">${idx+1}</td>
          <td><div class="fw-semibold">${esc(row.codigo)} - ${esc(row.nombre)}</div><div class="small text-secondary">Geom. normalizado ${(row.normGeom*100).toFixed(4)}%</div></td>
          <td class="text-end"><strong>${(row.aporteGeom*100).toFixed(4)}%</strong></td>
          <td class="text-end">${(row.normMed*100).toFixed(4)}%</td>
          <td class="text-end ${Math.abs(row.diff)>10?'text-warning fw-semibold':'text-success'}">${row.diff.toFixed(2)}%</td>
        </tr>`).join('');
      const peritoChips = rowsN.map((p, idxP) => `<span class="badge text-bg-light border text-dark">${esc(String(p?.nombre_perito||('Perito '+(idxP+1))))}</span>`).join(' ');
      const totalColsN = rowsN.length + 11;
      return `<div class="rsf-factor-summary">
        <div class="row g-2 mb-3">
          <div class="col-12 col-md-4">
            <div class="border rounded-3 p-2 bg-light h-100">
              <div class="small text-secondary">Peso del factor</div>
              <div class="fw-bold">${(factorPeso*100).toFixed(4)}%</div>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="border rounded-3 p-2 bg-light h-100">
              <div class="small text-secondary">Metodo recomendado</div>
              <div class="fw-bold">Media geometrica normalizada</div>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="border rounded-3 p-2 bg-light h-100">
              <div class="small text-secondary">Peritos incluidos</div>
              <div class="d-flex flex-wrap gap-1 mt-1">${peritoChips}</div>
            </div>
          </div>
        </div>
        <div class="table-responsive mb-3">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr><th style="width:44px">#</th><th>Subfactor</th><th class="text-end">Aporte global</th><th class="text-end">Mediana norm.</th><th class="text-end">Dif.</th></tr>
            </thead>
            <tbody>${compactRows}</tbody>
            <tfoot><tr class="table-light"><th colspan="2">Total ${esc(factorCodigo)}</th><th class="text-end">${(factorPeso*100).toFixed(4)}%</th><th class="text-end">100.0000%</th><th class="text-secondary text-end">Control</th></tr></tfoot>
          </table>
        </div>
        <details class="border rounded-3 bg-light">
          <summary class="p-2 fw-semibold" style="cursor:pointer">Ver detalle tecnico completo</summary>
          <div class="p-2 pt-0">
            <div class="small text-secondary mb-2">Formula recomendada: <code>${(factorPeso*100).toFixed(4)}% x normalizado geom. = aporte global</code>. La tabla completa conserva aritmetica, geometrica, mediana y valores por perito.</div>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0">
                <thead><tr class="table-light"><th colspan="${totalColsN}">Peso del factor ${meta.txt}: <strong>${(factorPeso*100).toFixed(4)}%</strong></th></tr><tr><th>Subfactor</th>${headCols}<th data-bs-toggle="tooltip" data-bs-placement="top" title="Promedio simple de los pesos AHP asignados por los peritos: suma de pesos individuales dividida entre el numero de peritos.">Agregado arit.</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Agregado aritmetico dividido entre la suma de todos los agregados aritmeticos. Ajusta la columna para que el total sea 100%.">Normalizado arit.</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Media geometrica de los pesos AHP: raiz enesima del producto de los pesos de los peritos. Referencia recomendada para AHP grupal.">Agregado geom.</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Agregado geometrico dividido entre la suma de todos los agregados geometricos. Esta es la salida recomendada como resultado oficial AHP.">Normalizado geom.</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Peso del factor por el normalizado geometrico del subfactor. Representa el aporte global recomendado.">Aporte global geom.</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Valor central de los pesos AHP de los peritos, ordenados de menor a mayor. Reduce el efecto de juicios atipicos o extremos.">Agregado mediana</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Agregado mediana dividido entre la suma de todos los agregados mediana. Ajusta la lectura robusta para que el total sea 100%.">Normalizado mediana</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Peso del factor por el normalizado mediana del subfactor. Sirve como contraste robusto.">Aporte global mediana</th><th data-bs-toggle="tooltip" data-bs-placement="top" title="Variacion porcentual entre normalizado mediana y normalizado geometrico: ((mediana normalizada - geometrico normalizado) / geometrico normalizado) x 100.">Diferencia %</th></tr></thead>
                <tbody>${bodyNeutral}</tbody>
                <tfoot><tr class="table-light"><th>Sumas ${esc(factorCodigo)}</th>${rowsN.map(()=>'<th>100.0000%</th>').join('')}<th>${(sumArit*100).toFixed(4)}%</th><th>100.0000%</th><th>${(sumGeom*100).toFixed(4)}%</th><th>100.0000%</th><th>${(factorPeso*100).toFixed(4)}%</th><th>${(sumMed*100).toFixed(4)}%</th><th>100.0000%</th><th>${(factorPeso*100).toFixed(4)}%</th><th class="text-secondary">Comparativo</th></tr></tfoot>
              </table>
            </div>
          </div>
        </details>
      </div>`;
    }
    const headPeritos = neutralMode ?
      '<th>Neutral (N)</th>' :
      peritos.map((info) => `<th>${esc(String(info.p?.nombre_perito||'Perito'))}<div class="small text-secondary">Peso ${Number(info.peso||0).toFixed(2)}</div></th>`).join('');
    const body = sheet.rows.map((row) => `<tr><td><strong>${esc(row.codigo)}</strong> - ${esc(row.nombre)}</td>${row.cells.map((cell)=>`<td>${cell.value===null?'-':((Number(cell.value||0)*100).toFixed(4)+'%')}</td>`).join('')}<td>${(Number(row.bruto||0)*100).toFixed(4)}%</td><td>${(Number(row.normalizado||0)*100).toFixed(4)}%</td><td><strong>${(factorPeso*Number(row.normalizado||0)*100).toFixed(4)}%</strong></td></tr>`).join('');
    const totalBruto = sheet.rows.reduce((acc, row) => acc + Number(row.bruto || 0), 0);
    const totalNormalizado = sheet.rows.reduce((acc, row) => acc + Number(row.normalizado || 0), 0);
    const metricRows = scenarioKey === 'N' ?
      `<tr><td>Neutral (N)</td><td>-</td><td><span class="badge text-bg-primary">Lectura neutral</span></td></tr>` :
      peritos.map((info) => {
        const m = info.rN || info.metrics;
        const ok = !!m && (m.cr <= getThreshold(sheet.subCount) + 1e-12);
        return `<tr><td>${esc(String(info.p?.nombre_perito||'Perito'))}</td><td>${Number(info.peso||0).toFixed(2)}</td><td>${m?m.lambdaMax.toFixed(6):'-'}</td><td>${m?m.ci.toFixed(6):'-'}</td><td>${m?m.ri.toFixed(6):'-'}</td><td>${m?m.cr.toFixed(6):'-'}</td><td><span class="badge ${ok?'text-bg-success':'text-bg-danger'}">${ok?'Cumple':'No cumple'}</span></td></tr>`;
      }).join('');
    const weightedLambda = weightedAvg(peritos.map((info) => ({
      value: Number((info.rN || info.metrics)?.lambdaMax || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const weightedCi = weightedAvg(peritos.map((info) => ({
      value: Number((info.rN || info.metrics)?.ci || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const weightedRi = weightedAvg(peritos.map((info) => ({
      value: Number((info.rN || info.metrics)?.ri || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const weightedCr = weightedAvg(peritos.map((info) => ({
      value: Number((info.rN || info.metrics)?.cr || 0),
      weight: Number((info.rN || info.metrics) ? info.peso : 0)
    })));
    const metricsTable = scenarioKey === 'N' ?
      `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Base</th><th>Peso</th><th>Lectura</th></tr></thead><tbody>${metricRows}</tbody></table>` :
      `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito</th><th>Peso</th><th>&lambda;max</th><th>CI</th><th>RI</th><th>CR</th><th>Estado</th></tr></thead><tbody>${metricRows}</tbody><tfoot><tr class="table-light"><th>Promedio ponderado</th><th>${peritos.reduce((acc,info)=>acc+Number(info.peso||0),0).toFixed(2)}</th><th>${weightedLambda.toFixed(6)}</th><th>${weightedCi.toFixed(6)}</th><th>${weightedRi.toFixed(6)}</th><th>${weightedCr.toFixed(6)}</th><th>${weightedCr <= getThreshold(sheet.subCount) + 1e-12 ? '<span class="badge text-bg-success">Cumple</span>' : '<span class="badge text-bg-danger">No cumple</span>'}</th></tr></tfoot></table>`;
    const formula = scenarioKey === 'N' ?
      'Neutral (N) local se construye con los juicios neutral de los peritos. Luego se normaliza y se integra como: aporte global N = peso factor N x peso local N.' :
      `Valor agregado local = MEDIA.GEOM(calificaciones de los peritos en la fila). Valor normalizado local = valor agregado local / SUMA(valores agregados locales del factor).`;
    const footerCols = neutralMode ? '<th class="text-center text-secondary">-</th>' : peritos.map(() => '<th>100.0000%</th>').join('');
    const totalCols = (neutralMode ? 1 : peritos.length) + 4;
    return `<div class="small text-secondary mb-2">${esc(factorCodigo)} - ${esc(factorNombre || factorCodigo)} | Peso factor ${meta.txt}: ${(factorPeso*100).toFixed(4)}% | ${formula}</div><div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr class="table-light"><th colspan="${totalCols}">Peso del factor ${meta.txt}: <strong>${(factorPeso*100).toFixed(4)}%</strong> | Formula de validacion: <code>${(factorPeso*100).toFixed(4)}% x valor normalizado del subfactor = aporte global</code></th></tr><tr><th>Subfactor</th>${headPeritos}<th>Valor agregado</th><th>Valor normalizado</th><th>Aporte global ${meta.txt}</th></tr></thead><tbody>${body}</tbody><tfoot><tr class="table-light"><th>Sumas ${esc(factorCodigo)}</th>${footerCols}<th>${(totalBruto*100).toFixed(4)}%</th><th>${(totalNormalizado*100).toFixed(4)}%</th><th>${(factorPeso*totalNormalizado*100).toFixed(4)}%</th></tr></tfoot></table></div><div class="border rounded-2 p-2 bg-light">${metricsTable}</div>`;
  };
  const renderSubfactorTrace = () => {
    if (!rsfAccordionWrap) return;
    const af = String(cfAfect?.value || '');
    const subRows = getResumenSubfactores();
    if (!subRows.length) {
      rsfAccordionWrap.innerHTML = '';
      return;
    }
    const grouped = {};
    subRows.forEach((row) => {
      const key = String(row.factor_codigo || '').trim();
      if (!key) return;
      if (!Array.isArray(grouped[key])) grouped[key] = [];
      grouped[key].push(row);
    });
    const factorResumen = getResumenCalificacionesDetalle();
    const factorMap = {};
    factorResumen.forEach((r) => {
      factorMap[String(r.codigo || '').trim()] = r;
    });
    const selected = 'N';
    const selectedMeta = escMeta(selected);
    const topSubf = subRows
      .slice()
      .sort((a, b) => Number(b['aporte_' + selectedMeta.key] || 0) - Number(a['aporte_' + selectedMeta.key] || 0))
      .slice(0, 3)
      .map((r) => `<span class="badge text-bg-light border text-dark">${esc(String(r.factor_codigo||''))}/${esc(String(r.subfactor_codigo||''))} ${(Number(r['aporte_'+selectedMeta.key]||0)*100).toFixed(2)}%</span>`)
      .join(' ');
    const escenarios = ['N'];
    const panes = escenarios.map((scenarioKey, idxEsc) => {
      const meta = escMeta(scenarioKey);
      const accordionId = `rsf_main_accordion_${scenarioKey.toLowerCase()}`;
      const factorsHtml = Object.keys(grouped).sort().map((factorCodigo, idx) => {
        const factorNombre = String(grouped[factorCodigo]?.[0]?.factor_nombre || factorCodigo);
        const factorPeso = Number((factorMap[factorCodigo] || {})[meta.key] || 0);
        const subCount = Array.isArray(grouped[factorCodigo]) ? grouped[factorCodigo].length : 0;
        const inner = buildSubfactorScenarioCard(scenarioKey, factorCodigo, factorNombre);
        if (!inner) return '';
        const collapseId = `rsf_${scenarioKey.toLowerCase()}_${factorCodigo}`;
        const show = idx === 0 ? 'show' : '';
        return `<div class="accordion-item">
        <h2 class="accordion-header" id="${collapseId}_head">
          <button class="accordion-button ${show?'':'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#${collapseId}" aria-expanded="${show?'true':'false'}" aria-controls="${collapseId}">
            <span class="fw-semibold me-2">${esc(factorCodigo)} - ${esc(factorNombre)}</span>
            <span class="badge text-bg-primary me-1">${subCount} subfactores</span>
            <span class="badge text-bg-light border text-dark">Peso ${(factorPeso*100).toFixed(2)}%</span>
          </button>
        </h2>
        <div id="${collapseId}" class="accordion-collapse collapse ${show}" aria-labelledby="${collapseId}_head" data-bs-parent="#${accordionId}">
          <div class="accordion-body">${inner}</div>
        </div>
      </div>`;
      }).join('');
      if (!factorsHtml) return '';
      return `<div class="border rounded-3 p-3 ${idxEsc===0?'':'d-none'} rsf-scenario-pane" data-scenario="${scenarioKey}"><h6 class="mb-2">Trazabilidad de Subfactores - ${meta.txt}</h6><div class="accordion" id="${accordionId}">${factorsHtml}</div></div>`;
    }).filter(Boolean);
    const nav = `<div class="d-flex gap-2 flex-wrap mb-3">` + panes.map((pane, idx) => `<button type="button" class="btn btn-sm ${idx===0?'btn-primary':'btn-outline-primary'} rsf-scenario-tab" data-target="${String(pane.match(/data-scenario="([^"]+)"/)?.[1]||'')}">${escMeta(String(pane.match(/data-scenario="([^"]+)"/)?.[1]||'P')).txt}</button>`).join('') + `</div>`;
    rsfAccordionWrap.innerHTML = `<div class="border rounded-3 p-3">
      <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
        <div>
          <h6 class="mb-1">Lectura por factor</h6>
          <div class="small text-secondary">Vista compacta con aporte global recomendado. Abre cada factor para revisar el detalle.</div>
        </div>
        <div class="text-end">
          <div class="small text-secondary">Subfactores leidos</div>
          <div class="fw-semibold">${subRows.length}</div>
        </div>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-12 col-md-4"><div class="border rounded-3 p-2 bg-light h-100"><div class="small text-secondary">Factores con subfactores</div><div class="fw-bold">${Object.keys(grouped).length}</div></div></div>
        <div class="col-12 col-md-4"><div class="border rounded-3 p-2 bg-light h-100"><div class="small text-secondary">Escenario activo</div><div class="fw-bold">${selectedMeta.txt}</div></div></div>
        <div class="col-12 col-md-4"><div class="border rounded-3 p-2 bg-light h-100"><div class="small text-secondary">Mayores aportes</div><div class="d-flex flex-wrap gap-1 mt-1">${topSubf || '<span class="text-secondary">Sin datos</span>'}</div></div></div>
      </div>
      ${nav}${panes.join('')}
    </div>`;
    document.querySelectorAll('.rsf-scenario-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = String(btn.getAttribute('data-target') || '').trim();
        document.querySelectorAll('.rsf-scenario-tab').forEach((b) => {
          const on = String(b.getAttribute('data-target') || '').trim() === target;
          b.classList.toggle('btn-primary', on);
          b.classList.toggle('btn-outline-primary', !on);
        });
        document.querySelectorAll('.rsf-scenario-pane').forEach((pane) => {
          const on = String(pane.getAttribute('data-scenario') || '').trim() === target;
          pane.classList.toggle('d-none', !on);
        });
      });
    });
  };
  const renderIntegracionFinal = () => {
    if (!legacyNumeral9Enabled) return;
    if (!cfinalIntegracionWrap) return;
    const factorRows = getResumenCalificacionesDetalle();
    const subRows = getResumenSubfactores();
    if (!factorRows.length) {
      cfinalIntegracionWrap.innerHTML = '';
      return;
    }
    const af = String(cfAfect?.value || '');
    const peritos = getPeritos();
    const hasAnySavedMatrix = peritos.some((p, idxP) => {
      const pid = peritoId(p, idxP);
      const kp = `${af}__P__${pid}`;
      const kpo = `${af}__PO__${pid}`;
      const kn = `${af}__N__${pid}`;
      return !!savedResults[kp] || !!savedResults[kpo] || !!savedResults[kn];
    });
    const hasAnySubfactor = Array.isArray(peritos) && peritos.length > 0 && subRows.length > 0;
    const emptyAlert = (!hasAnySavedMatrix && !hasAnySubfactor) ?
      `<div class="alert alert-warning border-warning mb-3"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Avaluo sin matrices ni subfactores guardados</div><div class="small">Este avaluo (${esc(String(document.getElementById('vc_avaluo_referencia_actual')?.value || af))}) aun no tiene calificaciones AHP de factores ni subfactores almacenadas. Los porcentajes que se muestran a continuacion son los valores por defecto (distribucion uniforme 1/n). Para obtener valores reales, califica las matrices en <strong>7.2 - Calificacion de Factores</strong> y crea/califica subfactores en <strong>8.1 / 8.2</strong>.</div></div>` :
      (!hasAnySavedMatrix ?
        `<div class="alert alert-warning border-warning mb-3"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Avaluo sin matrices de factores guardadas</div><div class="small">Este avaluo (${esc(String(document.getElementById('vc_avaluo_referencia_actual')?.value || af))}) no tiene calificaciones AHP de factores almacenadas. Los porcentajes mostrados son los valores por defecto. Califica en <strong>7.2</strong> para obtener valores reales.</div></div>` :
        '');
    const grouped = {};
    const selected = 'N';
    const meta = escMeta(selected);
    subRows.forEach((row) => {
      const key = String(row.factor_codigo || '').trim();
      if (!key) return;
      if (!Array.isArray(grouped[key])) grouped[key] = [];
      grouped[key].push(row);
    });
    const cards = factorRows.map((factorRow) => {
      const factorCodigo = String(factorRow.codigo || '').trim();
      const factorNombre = String(factorRow.factor || '').trim();
      const items = Array.isArray(grouped[factorCodigo]) ? grouped[factorCodigo] : [];
      const subTable = items.length ?
        `<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Subfactor</th><th>${meta.txt} local</th><th>Aporte ${meta.txt}</th></tr></thead><tbody>${items.map((item)=>`<tr><td><strong>${esc(String(item.subfactor_codigo||''))}</strong> - ${esc(String(item.subfactor_nombre||''))}</td><td>${(Number(item[meta.key]||0)*100).toFixed(2)}%</td><td>${(Number(item['aporte_'+meta.key]||0)*100).toFixed(2)}%</td></tr>`).join('')}</tbody><tfoot><tr class="table-light"><th>Total integrado ${esc(factorCodigo)}</th><th>${(items.reduce((acc,item)=>acc+Number(item[meta.key]||0),0)*100).toFixed(2)}%</th><th>${(items.reduce((acc,item)=>acc+Number(item['aporte_'+meta.key]||0),0)*100).toFixed(2)}%</th></tr></tfoot></table></div>` :
        '<div class="small text-secondary">Este factor no tiene subfactores activos para integrar.</div>';
      return `<div class="border rounded-3 p-3 mb-3"><h6 class="mb-2">${esc(factorCodigo)} - ${esc(factorNombre)}</h6><div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Escenario</th><th>Peso del factor</th></tr></thead><tbody><tr><td>${meta.txt}</td><td>${(Number(factorRow[meta.key]||0)*100).toFixed(2)}%</td></tr></tbody></table></div>${subTable}</div>`;
    }).join('');
    cfinalIntegracionWrap.innerHTML = `<h6 class="mb-2">Integracion Factor + Subfactores</h6>${emptyAlert}<div class="small text-secondary mb-3">Cada bloque muestra el peso consolidado del factor y como se integran sus subfactores en ${meta.txt} hasta llegar al aporte global.</div>${cards}`;
  };
  const renderLecturaFinal = () => {
    if (!legacyNumeral9Enabled) return;
    if (!cfinalLecturaWrap) return;
    const selected = 'N';
    const meta = escMeta(selected);
    const factors = getResumenCalificacionesDetalle();
    const subRows = getResumenSubfactores();
    if (!factors.length) {
      cfinalLecturaWrap.innerHTML = '';
      return;
    }
    const topFactors = factors.slice().sort((a, b) => Number(b[meta.key] || 0) - Number(a[meta.key] || 0)).slice(0, 3);
    const topSubf = subRows.slice().sort((a, b) => Number((b['aporte_' + meta.key] || 0)) - Number((a['aporte_' + meta.key] || 0))).slice(0, 5);
    const met = getMetodologiaStats();
    const lecturaFactores = topFactors.length ? topFactors.map((r) => `${r.codigo} ${(Number(r[meta.key]||0)*100).toFixed(2)}%`).join(', ') : 'sin factores destacados';
    const lecturaSubf = topSubf.length ? topSubf.map((r) => `${r.factor_codigo}/${r.subfactor_codigo} ${(Number(r['aporte_'+meta.key]||0)*100).toFixed(2)}%`).join(', ') : 'sin subfactores destacados';
    cfinalLecturaWrap.innerHTML = `<h6 class="mb-2">Lectura integral de la calificacion final</h6><div class="small mb-2">Escenario leido para el entregable: <strong>${meta.txt}</strong>.</div><div class="small mb-2">La consolidacion final se presenta en <strong>${meta.txt}</strong> usando <strong>media geometrica normalizada</strong> como salida recomendada para AHP. La aritmetica y la mediana se usan como contraste de estabilidad entre peritos dentro del mismo escenario.</div><div class="small mb-2">Factores con mayor incidencia en ${meta.txt}: <strong>${esc(lecturaFactores)}</strong>.</div><div class="small mb-2">Subfactores con mayor incidencia global en ${meta.txt}: <strong>${esc(lecturaSubf)}</strong>.</div><div class="small mb-0">Lectura metodologica final: el bloque de factores registra CR promedio ${met.factor_cr_prom.toFixed(4)} y el bloque de subfactores CR promedio ${met.subf_cr_prom.toFixed(4)}. Esto permite leer el resultado no solo como un porcentaje final, sino como una estructura trazable de juicios expertos, consistencia AHP y soporte estadistico del escenario revisado.</div>`;
  };
  const syncAfectacionFromAvaluo = () => {
    if (!afecAvaluoSel || !afecValorBase) return;
    const av = getAvaluoByClave(afecAvaluoSel.value);
    const current = parseFlexibleNumber(afecValorBase.value);
    if ((!current || current <= 0) && av && Number(av.valor_comercial || 0) > 0) {
      afecValorBase.value = Number(av.valor_comercial || 0).toLocaleString('es-CO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }
  };
  const renderAfectacion = () => {
    if (!legacyNumeral9Enabled) return;
    if (!afecEstado || !afecTabsWrap || !afecTableWrap) return;
    const st = getEstadoCierreCalificacion();
    const stSubf = getEstadoCierreSubfactores();
    if (!st.completosTodos || !stSubf.completosTodos) {
      const bloques = [];
      if (!st.completosTodos) bloques.push(`factores ${st.completos}/${Math.max(st.total,1)}`);
      if (!stSubf.completosTodos) bloques.push(`subfactores ${stSubf.completos}/${Math.max(stSubf.total,1)}`);
      afecEstado.textContent = `Afectacion bloqueada: falta cerrar ${bloques.join(' | ')}.`;
      afecTabsWrap.innerHTML = '';
      afecTableWrap.innerHTML = '<div class="small text-secondary">Debes cerrar completamente factores y subfactores antes de operar el valor de la afectacion.</div>';
      return;
    }
    const results = getResultadosEscenarios();
    const factorRows = getResumenCalificacionesDetalle();
    if (!results) {
      afecEstado.textContent = 'Sin resultados consolidados para operar la afectacion.';
      afecTabsWrap.innerHTML = '';
      afecTableWrap.innerHTML = '';
      return;
    }
    if (afecAvaluoSel && cfinalExpedienteFuente) {
      afecAvaluoSel.value = String(cfinalExpedienteFuente.value || '');
    }
    const avSync = getAvaluoByClave(cfinalExpedienteFuente?.value || '');
    if (afecValorBase && parseFlexibleNumber(afecValorBase.value || 0) <= 0) {
      const valorSync = parseFlexibleNumber(avSync?.valor_comercial || avSync?.valor_base || avSync?.valor || 0);
      if (valorSync > 0) afecValorBase.value = String(valorSync);
    }
    if (afecEscenarioSugerido) {
      afecEscenarioSugerido.value = 'Neutral (N)';
    }
    const valorBase = getValorInmuebleFinal();
    const av = getAvaluoByClave(cfinalExpedienteFuente?.value || afecAvaluoSel?.value || '');
    afecEstado.textContent = valorBase > 0 ?
      `Operacion habilitada con valor comercial base de ${formatMoney(valorBase)}.` :
      'Selecciona un avalúo urbano o escribe manualmente el valor comercial base para operar la afectacion.';
    const escenarios = [{
        key: 'N',
        label: 'Neutral (N)',
        pct: Number(results.N || 0)
      }
    ];
    if (!escenarios.some((s) => s.key === afecScenarioActive)) afecScenarioActive = 'N';
    afecTabsWrap.innerHTML = `<div class="d-flex gap-2 flex-wrap">${escenarios.map((s)=>`<button type="button" class="btn btn-sm ${afecScenarioActive===s.key?'btn-primary':'btn-outline-primary'} afec-scenario-tab" data-scenario="${s.key}">${s.label}</button>`).join('')}</div>`;
    const panes = escenarios.map((s) => {
      const coeff = clamp01(Number(afecCoeffDraft[s.key] || 0));
      const coeffDefinido = !!afecCoeffTouched[s.key];
      const valorAfectacion = valorBase * coeff;
      const valorNoReconocido = valorBase - valorAfectacion;
      const shareSobreBase = valorBase > 0 ? valorAfectacion / valorBase : 0;
      const shareNoReconocido = valorBase > 0 ? valorNoReconocido / valorBase : 0;
      const factorKey = s.key === 'PO' ? 'po' : (s.key === 'N' ? 'n' : 'p');
      const factorResumen = factorRows.map((r) => `${r.codigo} ${(Number(r[factorKey]||0)*100).toFixed(4)}%`).join(' | ');
      const factorTable = `<div class="table-responsive mb-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Factor</th><th>Participacion en ${s.label}</th></tr></thead><tbody>${factorRows.map((r)=>`<tr><td><strong>${esc(String(r.codigo||''))}</strong> - ${esc(String(r.factor||''))}</td><td>${(Number(r[factorKey]||0)*100).toFixed(4)}%</td></tr>`).join('')}</tbody><tfoot><tr class="table-light"><th>Sumas</th><th>100.0000%</th></tr></tfoot></table></div>`;
      const lectura = s.key === 'P' ?
        'Este escenario aplica la afectacion desde la optica del propietario.' :
        (s.key === 'PO' ?
          'Este escenario aplica la afectacion desde la optica del poseedor.' :
          'Este escenario aplica la afectacion desde una sintesis neutral del conflicto.');
      return `<div class="border rounded-3 p-3 ${afecScenarioActive===s.key?'':'d-none'} afec-scenario-pane" data-scenario="${s.key}">
        <h6 class="mb-2">Calculo de la afectacion - ${s.label}</h6>
        <div class="small text-secondary mb-3">${lectura}</div>
        <div class="alert alert-light border small mb-3">
          <div class="mb-1"><strong>Explicacion:</strong> la estructura AHP muestra la importancia relativa de cada factor dentro de este escenario.</div>
          <div class="mb-1"><strong>Coeficiente adoptado:</strong> es un dato editable del analista. El sistema no lo deriva ni lo rellena con una formula provisional.</div>
          <div class="mb-0"><strong>Operacion monetaria:</strong> cuando el analista digita el coeficiente, el sistema calcula el valor reconocido y el valor no reconocido sobre el avalúo urbano seleccionado.</div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-12 col-lg-4">
            <label class="form-label form-label-sm">Estructura AHP del escenario</label>
            <input type="text" class="form-control form-control-sm" value="${esc(factorResumen)}" readonly>
          </div>
          <div class="col-12 col-lg-4">
            <label class="form-label form-label-sm">Coeficiente de afectacion adoptado (%)</label>
<input type="number" min="0" max="100" step="0.0001" class="form-control form-control-sm afec-coeff-input" data-scenario="${s.key}" value="${coeffDefinido?(coeff*100).toFixed(4):''}" readonly style="background-color:#f1f5f9">
            <div class="small text-danger mt-1 fw-bold">DEPRECADO: el coeficiente provisional fue eliminado. Use la pestaña <strong>9.3 INTENSIDAD AFECTACION</strong> para digitar la intensidad por subfactor.</div>
          </div>
          <div class="col-12 col-lg-4">
            <label class="form-label form-label-sm">Lectura de control</label>
            <input type="text" class="form-control form-control-sm" value="AHP solo distribuye importancia; no fija por si solo el porcentaje monetario." readonly>
            <div class="small text-secondary mt-1">El porcentaje monetario debe sustentarse con intensidad pericial, evidencia y criterio del analista.</div>
          </div>
        </div>
        ${factorTable}
        <div class="table-responsive mb-3">
          <table class="table table-sm table-bordered mb-0">
            <thead>
              <tr><th>Concepto</th><th>Formula</th><th>Resultado</th></tr>
            </thead>
            <tbody>
              <tr><td>Valor comercial base</td><td><code>Base urbana de referencia</code></td><td>${valorBase>0?formatMoney(valorBase):'-'}</td></tr>
              <tr><td>Estructura AHP del escenario</td><td><code>Distribucion interna por factores</code></td><td>${esc(factorResumen)}</td></tr>
              <tr><td>Coeficiente de afectacion adoptado</td><td><code>Parametro monetario editable</code></td><td>${coeffDefinido?formatPct(coeff):'<span class="text-secondary">Pendiente de definir</span>'}</td></tr>
              <tr><td>Valor de la posesion / afectacion</td><td><code>${valorBase>0?formatMoney(valorBase):'Base'} x ${coeffDefinido?formatPct(coeff):'coeficiente pendiente'}</code></td><td><strong>${valorBase>0&&coeffDefinido?formatMoney(valorAfectacion):'-'}</strong></td></tr>
              <tr><td>Valor complementario no reconocido</td><td><code>Base - valor de la posesion</code></td><td>${valorBase>0&&coeffDefinido?formatMoney(valorNoReconocido):'-'}</td></tr>
              <tr><td>% reconocido de la posesion sobre la base</td><td><code>valor de la posesion / base</code></td><td>${valorBase>0&&coeffDefinido?formatPct(shareSobreBase):'-'}</td></tr>
              <tr><td>% complementario no reconocido</td><td><code>valor no reconocido / base</code></td><td>${valorBase>0&&coeffDefinido?formatPct(shareNoReconocido):'-'}</td></tr>
            </tbody>
          </table>
        </div>
        <div class="border rounded-3 p-3 bg-light">
          <div class="small mb-1"><strong>Lectura operativa:</strong> el valor de la posesion surge de multiplicar el avalúo urbano de referencia por el <strong>coeficiente de afectacion adoptado</strong> del escenario <strong>${s.label}</strong>.</div>
          <div class="small mb-1"><strong>Formula general:</strong> <code>Valor de la posesion = valor comercial base x coeficiente de afectacion adoptado</code>.</div>
          <div class="small mb-0"><strong>Lectura de cierre:</strong> ${coeffDefinido?`en este escenario, el porcentaje reconocido de la posesion es <strong>${formatPct(shareSobreBase)}</strong> y el saldo complementario no reconocido equivale a <strong>${formatPct(shareNoReconocido)}</strong> de la base.`:'digite el coeficiente adoptado para generar la lectura monetaria de cierre.'}</div>
        </div>
      </div>`;
    }).join('');
    const comparativoHtml = `<div class="border rounded-3 p-3 bg-light mb-3"><h6 class="mb-2">Comparativo rapido por escenarios</h6><div class="small text-secondary mb-2">El AHP muestra la estructura de importancia. El coeficiente monetario adoptado no se calcula automaticamente: debe digitarlo el analista.</div><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Escenario</th><th>Estructura AHP</th><th>Coeficiente adoptado por analista</th><th>Valor de la posesion</th><th>% posesion</th><th>Valor no reconocido</th><th>% no reconocido</th></tr></thead><tbody>${escenarios.map((s)=>{ const coeff=clamp01(Number(afecCoeffDraft[s.key]||0)); const valorAfectacion=valorBase*coeff; const valorNoReconocido=valorBase-valorAfectacion; const shareSobreBase=valorBase>0 ? valorAfectacion/valorBase : 0; const shareNoReconocido=valorBase>0 ? valorNoReconocido/valorBase : 0; const factorKey=s.key==='PO'?'po':(s.key==='N'?'n':'p'); const factorResumen=factorRows.map((r)=>`${r.codigo} ${(Number(r[factorKey]||0)*100).toFixed(2)}%`).join(' | '); return `<tr><td>${s.label}</td><td>${esc(factorResumen)}</td><td>${afecCoeffTouched[s.key]?formatPct(coeff):'<span class="text-secondary">Pendiente de definir</span>'}</td><td>${valorBase>0&&afecCoeffTouched[s.key]?formatMoney(valorAfectacion):'-'}</td><td>${valorBase>0&&afecCoeffTouched[s.key]?formatPct(shareSobreBase):'-'}</td><td>${valorBase>0&&afecCoeffTouched[s.key]?formatMoney(valorNoReconocido):'-'}</td><td>${valorBase>0&&afecCoeffTouched[s.key]?formatPct(shareNoReconocido):'-'}</td></tr>`; }).join('')}</tbody></table></div>${av?`<div class="small text-secondary mt-2">Fuente urbana seleccionada: <strong>${esc(String(av.clave||''))}</strong>${String(av.fecha_valor_comercial||'').trim()?` | fecha: ${esc(String(av.fecha_valor_comercial||''))}`:''}.</div>`:''}</div>`;
    afecTableWrap.innerHTML = comparativoHtml + panes;
    document.querySelectorAll('.afec-scenario-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        afecScenarioActive = 'N';
        renderAfectacion();
      });
    });
    document.querySelectorAll('.afec-coeff-input').forEach((inp) => {
      inp.addEventListener('input', () => {
        const scenario = 'N';
        const raw = Number(inp.value || 0);
        afecCoeffDraft[scenario] = clamp01(raw / 100);
        afecCoeffTouched[scenario] = true;
        renderAfectacion();
      });
    });
  };
  const renderComparablesRatio = () => {
    if (!legacyNumeral9Enabled) return;
    if (!compEstado || !compTabsWrap || !compTableWrap) return;
    normalizeIntensidadState();
    const valorBase = getValorInmuebleFinal();
    const escenarioSeleccionado = 'N';
    compScenarioActive = escenarioSeleccionado;
    if (!['metodo', 'captura', 'resultado'].includes(compSectionActive)) compSectionActive = 'metodo';
    const escenarios = [{
        key: 'N',
        label: 'Neutral (N)'
      }
    ];
    const secciones = [{
        key: 'metodo',
        label: 'Paso a paso'
      },
      {
        key: 'captura',
        label: 'Calificación'
      },
      {
        key: 'resultado',
        label: 'Resultado'
      }
    ];
    compEstado.textContent = `Esta segunda capa toma los aportes globales de subfactores y les asigna una intensidad pericial por escenario. Resultado activo: ${scenarioLabelLong(escenarioSeleccionado)}.`;
    compTabsWrap.innerHTML = `<div class="d-flex gap-2 flex-wrap">${secciones.map((sec)=>`<button type="button" class="btn btn-sm ${compSectionActive===sec.key?'btn-dark':'btn-outline-dark'} comp-section-tab" data-section="${sec.key}">${sec.label}</button>`).join('')}</div>`;
    const resumenTop = `<div class="alert alert-light border small mb-3"><strong>Regla interna adoptada:</strong> <code>% afectacion = SUMA(aporte global del subfactor x intensidad del subfactor)</code>. <strong>Rango:</strong> cualquier valor entre 0.00 y 1.00. <strong>Lectura:</strong> AHP define el peso; esta segunda capa define qué tan afectado está cada componente en el caso concreto.</div>` + naturalezaGuideHtml();
    const statsByScenario = {};
    const varsNaturalezaMap = {};
    activeVars(String(cfAfect?.value || '')).forEach((v) => {
      varsNaturalezaMap[String(v?.codigo_variable || '').trim()] = String(v?.naturaleza_variable || 'Directa');
    });
    let intensidadMutated = false;
    escenarios.forEach((s) => {
      const key = s.key === 'PO' ? 'po' : (s.key === 'N' ? 'n' : 'p');
      const rows = getResumenSubfactores().map((row) => {
        const rowKey = `${row.factor_codigo}__${row.subfactor_codigo}`;
        let intensidadStored = intensidadState[s.key]?.[rowKey];
        if (intensidadStored === undefined || intensidadStored === null || intensidadStored === '') {
          intensidadStored = getDefaultIntensityByNaturaleza(varsNaturalezaMap[String(row.factor_codigo || '').trim()] || 'Directa');
          intensidadState[s.key][rowKey] = intensidadStored;
          intensidadMutated = true;
        }
        const intensidad = clamp01(Number(intensidadStored ?? 0));
        const aporte = Number(row[`aporte_${key}`] || 0);
        const contrib = aporte * intensidad;
        return Object.assign({}, row, {
          rowKey,
          intensidad,
          aporteEsc: aporte,
          contribEsc: contrib
        });
      });
      const totalPct = rows.reduce((acc, row) => acc + Number(row.contribEsc || 0), 0);
      const valorAfectacion = valorBase > 0 ? valorBase * totalPct : 0;
      const valorAjustado = valorBase > 0 ? valorBase - valorAfectacion : 0;
      statsByScenario[s.key] = {
        rows,
        totalPct,
        valorAfectacion,
        valorAjustado
      };
    });
    if (intensidadMutated) saveIntensidadState();
    const comparativo = `<div class="border rounded-3 p-3 bg-light mb-3"><h6 class="mb-2">Resumen por escenario</h6><div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Escenario</th><th>% afectacion</th><th>Valor afectacion / valor de la posesion</th></tr></thead><tbody>${escenarios.map((s)=>{ const st=statsByScenario[s.key]; return `<tr class="${s.key===escenarioSeleccionado?'table-primary':''}"><td>${s.label}</td><td>${formatPct(st.totalPct)}</td><td>${valorBase>0?formatMoney(st.valorAfectacion):'-'}</td></tr>`; }).join('')}</tbody></table></div></div>`;
    const panes = escenarios.map((s) => {
      const st = statsByScenario[s.key];
      const grouped = {};
      st.rows.forEach((row) => {
        const key = row.factor_codigo;
        if (!Array.isArray(grouped[key])) grouped[key] = [];
        grouped[key].push(row);
      });
      const factorTotals = Object.keys(grouped).map((factorCodigo) => {
        const items = grouped[factorCodigo] || [];
        const aporte = items.reduce((acc, row) => acc + Number(row.aporteEsc || 0), 0);
        const afectacion = items.reduce((acc, row) => acc + Number(row.contribEsc || 0), 0);
        const intensidadMedia = aporte > 0 ? (afectacion / aporte) : 0;
        const intensidadDominante = items.slice().sort((a, b) => Number(b.contribEsc || 0) - Number(a.contribEsc || 0))[0] || null;
        const nivelTxt = intensidadMedia >= 0.875 ? 'Crítica' : (intensidadMedia >= 0.625 ? 'Severa' : (intensidadMedia >= 0.375 ? 'Moderada' : (intensidadMedia >= 0.125 ? 'Leve' : 'Sin afectación')));
        return {
          factorCodigo,
          factorNombre: items[0]?.factor_nombre || '',
          aporte,
          afectacion,
          intensidadMedia,
          intensidadDominante,
          nivelTxt
        };
      });
      const metodoSection = `<div class="${compSectionActive==='metodo'?'':'d-none'} comp-section-pane" data-section="metodo">
        <div class="border rounded-3 p-3 bg-light mb-3">
          <div class="small mb-2"><strong>Paso 1:</strong> tomar el <strong>aporte global</strong> de cada subfactor en el escenario ${s.label}.</div>
          <div class="small mb-2"><strong>Paso 2:</strong> asignar a cada subfactor una intensidad entre <code>0.00</code> y <code>1.00</code>. Los cortes 0.25, 0.50, 0.75 y 1.00 son guias, pero el analista puede usar valores intermedios si la evidencia lo justifica.</div>
          <div class="small mb-2"><strong>Paso 3:</strong> calcular la contribución económica del subfactor con <code>aporte global x intensidad</code>.</div>
          <div class="small mb-2"><strong>Paso 4:</strong> sumar todas las contribuciones. Ese resultado es el <strong>% final de afectación</strong>.</div>
          <div class="small mb-0"><strong>Paso 5:</strong> llevarlo a dinero con <code>valor afectación = avalúo urbano x % afectación</code>. Ese será el valor único utilizable para la presentación pericial.</div>
          <div class="table-responsive mt-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Rango</th><th>Lectura</th><th>Ejemplo de uso</th></tr></thead><tbody>
            <tr><td>0.00 a 0.24</td><td>Sin afectación o incidencia marginal</td><td>El hecho existe pero no altera de forma verificable el valor.</td></tr>
            <tr><td>0.25 a 0.49</td><td>Leve</td><td>La evidencia existe, pero su fuerza económica es baja.</td></tr>
            <tr><td>0.50 a 0.74</td><td>Moderada</td><td>La evidencia es clara y tiene incidencia relevante.</td></tr>
            <tr><td>0.75 a 0.99</td><td>Severa</td><td>El subfactor domina parcialmente la lectura económica.</td></tr>
            <tr><td>1.00</td><td>Crítica</td><td>El subfactor se materializa de forma plena o determinante.</td></tr>
          </tbody></table></div>
        </div>
      </div>`;
      const capturaSection = `<div class="${compSectionActive==='captura'?'':'d-none'} comp-section-pane" data-section="captura">
        <div class="small text-secondary mb-2">Selecciona la intensidad de cada subfactor. La contribución económica sale de <code>aporte global x intensidad</code>.</div>
        ${Object.keys(grouped).map((factorCodigo)=>{
          const items=grouped[factorCodigo]||[];
          const factorNombre=items[0]?.factor_nombre||'';
          const totalAporte=items.reduce((acc,row)=>acc+Number(row.aporteEsc||0),0);
          const totalContrib=items.reduce((acc,row)=>acc+Number(row.contribEsc||0),0);
          return `<details class="border rounded-3 p-3 mb-3" ${factorCodigo===Object.keys(grouped)[0]?'open':''}>
            <summary><strong>${esc(factorCodigo)}</strong> - ${esc(factorNombre)} | aporte global ${formatPct(totalAporte)} | afectación acumulada ${formatPct(totalContrib)}</summary>
            <div class="table-responsive mt-3">
              <table class="table table-sm table-bordered mb-0">
                <thead><tr><th>Subfactor</th><th>Aporte global</th><th>Intensidad</th><th>Contribución</th></tr></thead>
                <tbody>${items.map((row)=>{
                  const label=row.intensidad===1?'Crítica':(row.intensidad===0.75?'Severa':(row.intensidad===0.5?'Moderada':(row.intensidad===0.25?'Leve':'Sin afectación')));
                  return `<tr>
                    <td><strong>${esc(row.subfactor_codigo)}</strong> - ${esc(row.subfactor_nombre)}</td>
                    <td>${formatPct(row.aporteEsc)}</td>
                    <td>
                      <input type="number" class="form-control form-control-sm int-input" data-scenario="${s.key}" data-rowkey="${esc(row.rowKey)}" min="0" max="1" step="0.01" value="${Number(row.intensidad||0).toFixed(2)}" title="Digite un valor entre 0.00 y 1.00. 0.25=leve, 0.50=moderada, 0.75=severa, 1.00=critica." data-bs-toggle="tooltip" data-bs-placement="top">
                      <div class="small text-secondary mt-1">0 a 1: mayor valor = mayor materializacion economica.</div>
                    </td>
                    <td>${formatPct(row.contribEsc)} <span class="small text-secondary">(${label})</span></td>
                  </tr>`;
                }).join('')}</tbody>
              </table>
            </div>
          </details>`;
        }).join('')}
      </div>`;
      const resultadoSection = `<div class="${compSectionActive==='resultado'?'':'d-none'} comp-section-pane" data-section="resultado">
        <div class="table-responsive mb-3">
          <table class="table table-sm table-bordered mb-0">
            <thead><tr><th>Factor</th><th>Aporte global del factor</th><th>% afectación del factor</th><th>Intensidad media</th><th>Nivel dominante</th><th>Subfactor dominante</th></tr></thead>
            <tbody>
              ${factorTotals.map((item)=>`<tr><td><strong>${esc(item.factorCodigo)}</strong> - ${esc(item.factorNombre)}</td><td>${formatPct(item.aporte)}</td><td>${formatPct(item.afectacion)}</td><td>${item.intensidadMedia.toFixed(4)}</td><td>${esc(item.nivelTxt)}</td><td>${item.intensidadDominante?`${esc(item.intensidadDominante.subfactor_codigo)} - ${esc(item.intensidadDominante.subfactor_nombre)}`:'-'}</td></tr>`).join('')}
            </tbody>
            <tfoot>
              <tr class="table-light"><th>Integración total de los 4 factores</th><th>${formatPct(factorTotals.reduce((acc,item)=>acc+Number(item.aporte||0),0))}</th><th>${formatPct(st.totalPct)}</th><th colspan="3">Lectura integrada del escenario ${s.label}</th></tr>
            </tfoot>
          </table>
        </div>
        <div class="border rounded-3 p-3 bg-light">
          <div class="small mb-1"><strong>% final de afectación:</strong> ${formatPct(st.totalPct)}.</div>
          <div class="small mb-1"><strong>Valor económico de la afectación:</strong> ${valorBase>0?formatMoney(st.valorAfectacion):'Sin base urbana'}.</div>
          <div class="small mb-1"><strong>Integración de factores:</strong> cada factor aporta la suma de las contribuciones de sus subfactores; luego los cuatro factores se suman para obtener el % final de afectación.</div>
          <div class="small mb-1"><strong>Lectura pericial sintética:</strong> ${factorTotals.map((item)=>`${item.factorCodigo} se ubica en nivel ${item.nivelTxt.toLowerCase()} con afectación ${formatPct(item.afectacion)}${item.intensidadDominante?`, jalonado principalmente por ${item.intensidadDominante.subfactor_codigo}`:''}`).join('; ')}.</div>
          <div class="small mb-2"><strong>Fórmula general:</strong> <code>% afectación = SUMA(aporte global subfactor x intensidad)</code>.</div>
          <div class="small mb-2"><strong>Fórmula monetaria:</strong> <code>valor afectación = avalúo urbano x % afectación</code>.</div>
          <div class="border rounded-3 p-3 bg-white">
            <div class="small mb-1"><strong>Conclusión técnica sugerida:</strong></div>
            <div class="small mb-0">Para el escenario <strong>${s.label}</strong>, la intensidad consolidada de afectación equivale a <strong>${formatPct(st.totalPct)}</strong> del valor base analizado. En términos económicos, ello representa un valor estimado de la afectación o de la posesión de <strong>${valorBase>0?formatMoney(st.valorAfectacion):'Sin base urbana'}</strong>, cifra que corresponde al valor único propuesto para efectos de presentación pericial.</div>
          </div>
        </div>
      </div>`;
      return `<div class="border rounded-3 p-3 ${compScenarioActive===s.key?'':'d-none'} comp-scenario-pane" data-scenario="${s.key}">
        ${metodoSection}
        ${capturaSection}
        ${resultadoSection}
      </div>`;
    }).join('');
    compTableWrap.innerHTML = resumenTop + comparativo + panes;
    const reportBase = buildIntensityReportText();
    if (reportBase) {
      cfinalBaseText = reportBase;
      if (cfinalTextoEntregable && (!cfinalDirty || !String(cfinalTextoEntregable.value || '').trim())) {
        cfinalTextoEntregable.value = reportBase;
      }
    }
    document.querySelectorAll('.comp-section-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        compSectionActive = String(btn.getAttribute('data-section') || 'resumen').trim();
        renderComparablesRatio();
      });
    });
    document.querySelectorAll('.int-input').forEach((inp) => {
      inp.addEventListener('change', () => {
        const scenario = 'N';
        const rowKey = String(inp.getAttribute('data-rowkey') || '').trim();
        normalizeIntensidadState();
        intensidadState[scenario][rowKey] = clamp01(Number(inp.value || 0));
        saveIntensidadState();
        renderComparablesRatio();
      });
    });
  };
  const renderOrientacionFinal = () => {
    if (!legacyNumeral9Enabled) return;
    if (!cfinalOrientacionWrap) return;
    const factorRows = getResumenCalificacionesDetalle();
    const subRows = getResumenSubfactores();
    if (!factorRows.length) {
      cfinalOrientacionWrap.innerHTML = '';
      return;
    }
    const escenarios = [{
      k: 'N',
      txt: 'Neutral (N)'
    }];
    const thresholdFactors = getThreshold(activeVars(String(cfAfect?.value || '')).length);
    const factorSheets = {
      N: getFactorScenarioSheet('N')
    };
    const factorCrMap = {
      N: weightedAvg((factorSheets.N?.peritos || []).map((info) => ({
        value: Number((info.rN || info.metrics)?.cr || 0),
        weight: Number((info.rN || info.metrics) ? info.peso : 0)
      })))
    };
    const subfactorPads = [...new Set(subRows.map((r) => String(r.factor_codigo || '').trim()).filter(Boolean))];
    const subfactorCrScenario = (esc) => {
      const values = subfactorPads.map((pad) => {
        const sheet = getSubfactorScenarioSheet(esc, pad);
        return weightedAvg((sheet?.peritos || []).map((info) => ({
          value: Number((info.rN || info.metrics)?.cr || 0),
          weight: Number((info.rN || info.metrics) ? info.peso : 0)
        })));
      }).filter((v) => Number.isFinite(v) && v > 0);
      return values.length ? values.reduce((a, b) => a + b, 0) / values.length : 0;
    };
    const rows = escenarios.map((escenario) => {
      const key = escenario.k === 'PO' ? 'po' : (escenario.k === 'N' ? 'n' : 'p');
      const resultado = factorRows.reduce((acc, row) => acc + Number(row[key] || 0), 0);
      const factorCr = Number(factorCrMap[escenario.k] || 0);
      const subfCr = Number(subfactorCrScenario(escenario.k) || 0);
      const cumpleFactor = escenario.k === 'N' ? true : factorCr <= thresholdFactors + 1e-12;
      const score = (resultado * 0.55) + ((1 / (1 + Math.max(factorCr, 0) + Math.max(subfCr, 0))) * 0.45);
      return {
        ...escenario,
        resultado,
        factorCr,
        subfCr,
        cumpleFactor,
        score
      };
    });
    const mejorConsistencia = rows.slice().sort((a, b) => (a.factorCr + a.subfCr) - (b.factorCr + b.subfCr))[0] || null;
    const mayorRepresentatividad = rows.slice().sort((a, b) => b.score - a.score)[0] || null;
    const recomendado = (rows.filter(r => r.cumpleFactor).sort((a, b) => b.score - a.score)[0]) || mayorRepresentatividad || mejorConsistencia;
    const recomendacionTxt = recomendado ?
      `El escenario que mejor combina resultado consolidado y consistencia estadistica es ${recomendado.txt}, con resultado ${(recomendado.resultado*100).toFixed(2)}%, CR factores ${recomendado.factorCr.toFixed(4)} y CR subfactores ${recomendado.subfCr.toFixed(4)}.` :
      'Aun no hay base suficiente para orientar una recomendacion.';
    cfinalOrientacionWrap.innerHTML = `<h6 class="mb-2">Orientacion Tecnica al Analista</h6>
      <p class="small mb-2">Esta lectura no reemplaza el criterio pericial ni la estrategia juridica, pero si ayuda a identificar que escenario ofrece mejor soporte estadistico y metodologico para la decision final del analista.</p>
      <div class="table-responsive mb-3">
        <table class="table table-sm table-bordered mb-0">
          <thead>
            <tr>
              <th>Escenario</th>
              <th>Resultado</th>
              <th>CR factores</th>
              <th>CR subfactores</th>
              <th>Lectura</th>
            </tr>
          </thead>
          <tbody>
            ${rows.map((row)=>`<tr>
              <td>${esc(row.txt)}</td>
              <td>${(row.resultado*100).toFixed(2)}%</td>
              <td>${row.factorCr.toFixed(4)}</td>
              <td>${row.subfCr.toFixed(4)}</td>
              <td>${row.cumpleFactor ? '<span class="badge text-bg-success">Consistencia aceptable</span>' : '<span class="badge text-bg-warning">Revisar consistencia</span>'}</td>
            </tr>`).join('')}
          </tbody>
        </table>
      </div>
      <div class="small mb-2"><strong>Escenario con mejor consistencia:</strong> ${mejorConsistencia ? `${esc(mejorConsistencia.txt)} (CR combinado ${(mejorConsistencia.factorCr + mejorConsistencia.subfCr).toFixed(4)})` : 'Sin definir'}.</div>
      <div class="small mb-2"><strong>Escenario con mayor representatividad tecnica:</strong> ${mayorRepresentatividad ? `${esc(mayorRepresentatividad.txt)} (indice ${(mayorRepresentatividad.score).toFixed(4)})` : 'Sin definir'}.</div>
      <div class="small mb-0"><strong>Orientacion sugerida:</strong> ${esc(recomendacionTxt)}</div>`;
  };
  const getEstadoCierreSubfactores = () => {
    const af = String(cfAfect?.value || '');
    const subfMap = getSubfMap();
    const rows = getPeritos().filter((p, idx) => {
      return String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '';
    });
    const activeFactorCodes = activeVars(af).map(v => String(v?.codigo_variable || '').trim()).filter(Boolean);
    const pads = activeFactorCodes.filter((pad) => {
      const count = (subfMap[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim() === pad).length;
      return count >= 2;
    });
    const csfSaved = getSubfSaved();
    let total = 0,
      completos = 0;
    const pendientes = [];
    rows.forEach((p, idx) => {
      const pid = peritoId(p, idx);
      pads.forEach((pad) => {
        total += 1;
        const k = `${af}__N__${pid}__${pad}`;
        if (csfSaved[k]) completos += 1;
        else pendientes.push(`${String(p?.nombre_perito||('Perito '+(idx+1)))} - Neutral - ${pad}`);
      });
    });
    return {
      total,
      completos,
      completosTodos: (total === 0 || completos === total),
      pendientes
    };
  };
  const getMetodologiaStats = () => {
    const af = String(cfAfect?.value || '');
    const factorVars = activeVars(af);
    const factorN = factorVars.length;
    const rows = getPeritos().filter((p, idx) => {
      return String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '';
    });
    const factorCrs = [];
    rows.forEach((p, idx) => {
      const pid = peritoId(p, idx);
      ['N'].forEach((esc) => {
        const k = `${af}__${esc}__${pid}`;
        const A = Array.isArray(store[k]) ? store[k] : null;
        const r = (A && A.length === factorN && savedResults[k]) ? compute(A) : null;
        if (r) factorCrs.push(Number(r.cr || 0));
      });
    });
    const csfStore = getSubfStore();
    const csfSaved = getSubfSaved();
    const subfCrs = [];
    Object.keys(csfSaved).forEach((k) => {
      if (!k.startsWith(af + '__')) return;
      const A = Array.isArray(csfStore[k]) ? csfStore[k] : null;
      const r = (A && A.length >= 2) ? compute(A) : null;
      if (r) subfCrs.push(Number(r.cr || 0));
    });
    const avg = (arr) => arr.length ? arr.reduce((a, b) => a + b, 0) / arr.length : 0;
    const max = (arr) => arr.length ? Math.max(...arr) : 0;
    const factorEstado = getEstadoCierreCalificacion();
    const subfEstado = getEstadoCierreSubfactores();
    return {
      factor_total: factorEstado.total,
      factor_completos: factorEstado.completos,
      subf_total: subfEstado.total,
      subf_completos: subfEstado.completos,
      factor_cr_prom: avg(factorCrs),
      factor_cr_max: max(factorCrs),
      subf_cr_prom: avg(subfCrs),
      subf_cr_max: max(subfCrs)
    };
  };
  const getEstadoCierreCalificacion = () => {
    const af = String(cfAfect?.value || '');
    const rows = getPeritos().filter((p, idx) => {
      return String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '';
    });
    const vars = activeVars(af);
    const n = vars.length;
    const escenarios = [{
      k: 'N',
      txt: 'Neutral',
      flag: 'califica_n'
    }];
    let total = 0,
      completos = 0;
    const pendientes = [];
    rows.forEach((p, idx) => {
      const pid = peritoId(p, idx);
      escenarios.forEach((e) => {
        if (String(p?.[e.flag] || 'SI') !== 'SI') return;
        total += 1;
        const key = `${af}__${e.k}__${pid}`;
        const A = Array.isArray(store[key]) ? store[key] : buildIdentity(n);
        const hasSaved = !!savedResults[key];
        const ratio = matrixFilledRatio(A, key);
        const r = compute(A);
        const okCR = !!r && (r.cr <= getThreshold(n) + 1e-12);
        const ok = hasSaved && ratio >= 0.999 && okCR;
        if (ok) {
          completos += 1;
        } else {
          pendientes.push(`${String(p?.nombre_perito||('Perito '+(idx+1)))} - ${e.txt}`);
        }
      });
    });
    return {
      n,
      total,
      completos,
      completosTodos: (total > 0 && completos === total),
      pendientes
    };
  };
  const renderResumenCalificaciones = () => {
    if (!rcEstado || !rcTableWrap) return;
    const rows = getResumenCalificaciones();
    if (!rows.length) {
      rcEstado.textContent = 'Sin informacion para consolidar Neutral.';
      rcTableWrap.innerHTML = '';
      if (rcFactorTraceWrap) rcFactorTraceWrap.innerHTML = '';
      if (rsfEstado) rsfEstado.textContent = 'Sin informacion suficiente de subfactores para consolidar.';
      if (rsfAccordionWrap) rsfAccordionWrap.innerHTML = '';
      if (rsfTableWrap) rsfTableWrap.innerHTML = '';
      return;
    }
    const st = getEstadoCierreCalificacion();
    rcEstado.textContent = st.completosTodos ?
      `Resumen principal de factores por perito y por escenario. Guardadas ${st.completos}/${Math.max(st.total,1)} combinaciones.` :
      `Avance evaluadores: ${st.completos}/${Math.max(st.total,1)} combinaciones guardadas. Aun no cierra para calificacion final.`;
    if (rcTeoriaWrap) {
      rcTeoriaWrap.innerHTML = `<details class="border rounded-3 bg-light" open>
        <summary class="p-2 fw-semibold" style="cursor:pointer"><i class="bi bi-info-circle"></i> Como leer este resumen 7.3</summary>
        <div class="px-3 pb-3 small text-secondary">
          <div class="mb-1"><strong>Que muestra 7.3:</strong> consolida los pesos AHP que salieron en 7.2 para cada perito. Es equivalente a tu tabla de Excel: factores en filas, peritos en columnas, valor agregado y valor normalizado.</div>
          <div class="mb-1"><strong>Valor por perito:</strong> es el peso del factor dentro del vector AHP de ese perito en el escenario Neutral (N).</div>
          <div class="mb-1"><strong>Valor agregado por fila:</strong> <code>MEDIA.GEOM(valores de los peritos en la fila)</code>. Ejemplo: <code>(Perito 1 x Perito 2 x Perito 3)^(1/3)</code>.</div>
          <div class="mb-1"><strong>Valor normalizado:</strong> <code>Valor agregado del factor / SUMA(valores agregados de todos los factores)</code>. La suma de esta columna debe ser 1,00000 o 100%.</div>
          <div class="mb-1"><strong>Lectura robusta:</strong> compara la media geometrica normalizada contra la mediana normalizada. Si la diferencia es menor al 10%, se muestra como consistente.</div>
          <div class="mb-0"><strong>Control visual:</strong> si ves todavia el texto <code>Mayores aportes</code>, el servidor esta mostrando una version anterior; la version corregida dice <code>Aportes por factor</code> y muestra una tabla verde de ponderacion.</div>
        </div>
      </details>`;
    }
    if (rcTableWrap) rcTableWrap.innerHTML = '';
    renderFactorTrace();
    document.querySelectorAll('.rf-scenario-tab').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = String(btn.getAttribute('data-target') || '').trim();
        document.querySelectorAll('.rf-scenario-tab').forEach((b) => {
          const on = String(b.getAttribute('data-target') || '').trim() === target;
          b.classList.toggle('btn-primary', on);
          b.classList.toggle('btn-outline-primary', !on);
        });
        document.querySelectorAll('.rf-scenario-pane').forEach((pane) => {
          const on = String(pane.getAttribute('data-scenario') || '').trim() === target;
          pane.classList.toggle('d-none', !on);
        });
      });
    });
    renderConsolidadoFactores();
    if (rsfEstado && rsfTableWrap) {
      const subRows = getResumenSubfactores();
      const stSubf = getEstadoCierreSubfactores();
      rsfEstado.textContent = stSubf.total > 0 ?
        `Resumen principal de subfactores por perito y por factor. Guardadas ${stSubf.completos}/${Math.max(stSubf.total,1)} combinaciones.` :
        'No hay subfactores activos para consolidar.';
      if (rsfTeoriaWrap) {
        rsfTeoriaWrap.innerHTML = `<details class="border rounded-3 bg-light">
          <summary class="p-2 fw-semibold" style="cursor:pointer"><i class="bi bi-info-circle"></i> Como leer este resumen</summary>
          <div class="px-3 pb-3 small text-secondary">
            <div class="mb-1"><strong>Vista principal:</strong> muestra el aporte global recomendado por subfactor usando media geometrica normalizada.</div>
            <div class="mb-1"><strong>Valor agregado local:</strong> <code>MEDIA.GEOM(calificaciones de los peritos de la fila)</code>.</div>
            <div class="mb-1"><strong>Valor normalizado local:</strong> <code>Valor agregado local / SUMA(valores agregados locales del factor)</code>.</div>
            <div class="mb-1"><strong>Aporte global:</strong> <code>peso del factor x valor normalizado del subfactor</code>.</div>
            <div class="mb-0"><strong>Detalle tecnico:</strong> conserva valores por perito, aritmetica, geometrica, mediana y diferencia porcentual.</div>
          </div>
        </details>`;
      }
      if (!subRows.length) {
        rsfTableWrap.innerHTML = '<div class="small text-secondary">Sin informacion suficiente de subfactores para consolidar.</div>';
        if (rsfAccordionWrap) rsfAccordionWrap.innerHTML = '';
      } else {
        renderSubfactorTrace();
        if (rsfAccordionWrap) wireBootstrapTooltips(rsfAccordionWrap);
        rsfTableWrap.innerHTML = '';
      }
      renderConsolidadoSubfactores();
    }
  };
  const renderCalificacionFinal = () => {
    if (!legacyNumeral9Enabled) return;
    if (!cfinalEstado || !cfinalTableWrap) return;
    const st = getEstadoCierreCalificacion();
    const stSubf = getEstadoCierreSubfactores();
    if (!st.completosTodos || !stSubf.completosTodos) {
      const bloques = [];
      if (!st.completosTodos) bloques.push(`factores ${st.completos}/${Math.max(st.total,1)}`);
      if (!stSubf.completosTodos) bloques.push(`subfactores ${stSubf.completos}/${Math.max(stSubf.total,1)}`);
      cfinalEstado.textContent = `Calificacion final bloqueada: falta cerrar ${bloques.join(' | ')}.`;
      cfinalTableWrap.innerHTML = `<div class="small text-secondary">Pendientes factores: ${esc(st.pendientes.join(' | ') || 'Sin pendientes.')}<br>Pendientes subfactores: ${esc(stSubf.pendientes.join(' | ') || 'Sin pendientes.')}</div>`;
      if (cfinalMetodologiaWrap) {
        cfinalMetodologiaWrap.innerHTML = '';
      }
      if (cfinalIntegracionWrap) {
        cfinalIntegracionWrap.innerHTML = '';
      }
      if (cfinalLecturaWrap) {
        cfinalLecturaWrap.innerHTML = '';
      }
      if (cfinalOrientacionWrap) {
        cfinalOrientacionWrap.innerHTML = '';
      }
      return;
    }
    const rows = getResumenCalificaciones();
    if (!rows.length) {
      cfinalEstado.textContent = 'Sin datos para calcular promedio ponderado final.';
      cfinalTableWrap.innerHTML = '';
      return;
    }
    const selected = 'N';
    const selectedKey = scenarioValueKey(selected);
    const escTxt = scenarioLabelLong(selected);
    const sum = (k) => rows.reduce((a, r) => a + Number(r[k] || 0), 0);
    const selectedSum = sum(selectedKey);
    const subRows = getResumenSubfactores();
    const factorRowsDetalle = getResumenCalificacionesDetalle();
    const varsNaturalezaMap = {};
    factorRowsDetalle.forEach((row) => {
      varsNaturalezaMap[String(row.codigo || '').trim()] = String(row.naturaleza || 'Directa');
    });
    const intensidadRows = subRows.map((row) => {
      const rowKey = `${row.factor_codigo}__${row.subfactor_codigo}`;
      const intensidad = clamp01(Number(intensidadState[selected]?.[rowKey] ?? getDefaultIntensityByNaturaleza(varsNaturalezaMap[String(row.factor_codigo || '').trim()] || 'Directa')));
      const aporte = Number(row[`aporte_${selectedKey}`] || 0);
      return Object.assign({}, row, {
        rowKey,
        intensidad,
        aporteEsc: aporte,
        contrib: aporte * intensidad
      });
    });
    const finalPct = intensidadRows.reduce((acc, row) => acc + Number(row.contrib || 0), 0);
    const valorBaseFinal = getValorInmuebleFinal();
    const valorFinal = valorBaseFinal > 0 ? valorBaseFinal * finalPct : 0;
    cfinalEstado.textContent = `Resultado final AHP + intensidad construido en ${escTxt}.`;
    const finalRowsHtml = intensidadRows.map((row) => `<tr><td><strong>${esc(String(row.factor_codigo||''))}/${esc(String(row.subfactor_codigo||''))}</strong> - ${esc(String(row.subfactor_nombre||''))}</td><td class="text-end">${(Number(row.aporteEsc||0)*100).toFixed(4)}%</td><td class="text-end">${Number(row.intensidad||0).toFixed(2)}</td><td class="text-end fw-semibold">${(Number(row.contrib||0)*100).toFixed(4)}%</td></tr>`).join('');
    cfinalTableWrap.innerHTML = `<div class="alert alert-info small mb-3"><strong>Formula final adoptada:</strong> <code>% final = SUMA(aporte global del subfactor x intensidad pericial)</code>. El AHP define el peso; la intensidad define cuanto se materializa ese componente en el caso concreto.</div><table class="table table-sm table-bordered"><thead><tr><th>Componente</th><th class="text-end">Resultado</th><th>Estado</th></tr></thead><tbody><tr><td>Pesos de factores ${escTxt}</td><td class="text-end">${(selectedSum*100).toFixed(4)}%</td><td><span class="badge text-bg-secondary">Distribucion AHP, no resultado economico</span></td></tr><tr><td><strong>Porcentaje final AHP + intensidad</strong></td><td class="text-end"><strong>${(finalPct*100).toFixed(4)}%</strong></td><td><span class="badge text-bg-success">Resultado final</span></td></tr><tr><td>Valor base urbano</td><td class="text-end">${valorBaseFinal>0?formatMoney(valorBaseFinal):'-'}</td><td>Referencia</td></tr><tr><td><strong>Valor estimado de la posesion</strong></td><td class="text-end"><strong>${valorBaseFinal>0?formatMoney(valorFinal):'-'}</strong></td><td>Base x porcentaje final</td></tr></tbody></table><div class="table-responsive mt-3"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Subfactor</th><th class="text-end">Aporte global ${escTxt}</th><th class="text-end">Intensidad</th><th class="text-end">Contribucion final</th></tr></thead><tbody>${finalRowsHtml || '<tr><td colspan="4" class="text-secondary">Sin subfactores para calcular contribucion final.</td></tr>'}</tbody><tfoot><tr class="table-light"><th colspan="3" class="text-end">% final</th><th class="text-end">${(finalPct*100).toFixed(4)}%</th></tr></tfoot></table></div>`;
    const escVal = selectedSum;
    const av = getAvaluoSeleccionado();
    const avClave = String(av?.clave || '').trim();
    const avCons = String(av?.consecutivo || '').trim();
    const avSol = String(av?.solicitante || '').trim();
    const avDest = String(av?.destinatario || '').trim();
    const avDer = String(av?.tipo_derecho || '').trim();
    const avFin = String(av?.finalidad || '').trim();
    const avBase = String(av?.base_valor || '').trim();
    const met = getMetodologiaStats();
    const topSelected = intensidadRows.slice().sort((a, b) => Number(b.contrib || 0) - Number(a.contrib || 0)).slice(0, 5);
    if (cfinalMetodologiaWrap) {
      cfinalMetodologiaWrap.innerHTML = `<h6 class="mb-2">Nota metodologica y robustez</h6>
        <p class="small mb-2">La consolidacion se construyo con la metodologia AHP de Saaty, usando comparaciones pareadas, vector de prioridades por media geometrica y control de consistencia mediante &lambda;max, CI, RI y CR.</p>
        <p class="small mb-2">Cierre de factores: ${met.factor_completos}/${Math.max(met.factor_total,1)} evaluaciones completas | CR promedio=${met.factor_cr_prom.toFixed(4)} | CR maximo=${met.factor_cr_max.toFixed(4)}.</p>
        <p class="small mb-2">Cierre de subfactores: ${met.subf_completos}/${Math.max(met.subf_total,1)} combinaciones completas | CR promedio=${met.subf_cr_prom.toFixed(4)} | CR maximo=${met.subf_cr_max.toFixed(4)}.</p>
        <p class="small mb-0">Lectura tecnica: los juicios consolidados presentan trazabilidad metodologica y control estadistico de consistencia interna, lo que soporta la robustez del resultado para fines de analisis y sustentacion pericial.</p>`;
    }
    const topTxt = topSelected.length ?
      '\n\nSubfactores con mayor contribucion final en el escenario ' + escTxt + ': ' + topSelected.map((r) => `${r.factor_codigo}/${r.subfactor_codigo} aporte ${(Number(r.aporteEsc||0)*100).toFixed(2)}% x intensidad ${Number(r.intensidad||0).toFixed(2)} = ${(Number(r.contrib||0)*100).toFixed(2)}%`).join('; ') + '.' :
      '';
    cfinalBaseText = `Identificacion del expediente: ${avClave || 'N/A'}${avCons ? ' | consecutivo: '+avCons : ''}.\nSolicitante: ${avSol || 'N/A'}.\nDestinatario: ${avDest || 'N/A'}.\nTipo de derecho: ${avDer || 'N/A'}.\nFinalidad declarada: ${avFin || 'N/A'}.\nBase de valor: ${avBase || 'N/A'}.\n\nCon base en la aplicacion de la metodologia AHP, se consolido la estructura ${escTxt} de factores y subfactores. Los pesos AHP son distribuciones internas y no equivalen por si solos al porcentaje economico final.\n\nEl resultado economico final se obtiene con la formula: porcentaje final = SUMA(aporte global del subfactor x intensidad pericial del subfactor). Para este caso, el porcentaje final consolidado es ${(finalPct*100).toFixed(2)}%${valorBaseFinal>0 ? ', equivalente a '+formatMoney(valorFinal)+' sobre la base urbana seleccionada' : ''}.\n\nEl proceso incorporo un bloque principal de factores y un bloque derivado de subfactores, ambos evaluados por los peritos habilitados con verificacion de consistencia interna mediante los indicadores lambda maximo, indice de consistencia (CI), indice aleatorio (RI) y razon de consistencia (CR). En el consolidado actual, los factores registran CR promedio de ${met.factor_cr_prom.toFixed(4)} y los subfactores CR promedio de ${met.subf_cr_prom.toFixed(4)}, manteniendo trazabilidad tecnica sobre la robustez del juicio experto.${topTxt}\n\nLa seleccion del escenario de entrega corresponde a una decision tecnica final del perito, manteniendo trazabilidad, soporte metodologico y consistencia estadistica en los componentes evaluados.`;
    if (cfinalTextoEntregable && (!cfinalDirty || !String(cfinalTextoEntregable.value || '').trim())) {
      cfinalTextoEntregable.value = cfinalBaseText;
    }
    renderIntegracionFinal();
    renderLecturaFinal();
    renderOrientacionFinal();
    if (afecAvaluoSel && cfinalExpedienteFuente) {
      afecAvaluoSel.value = String(cfinalExpedienteFuente.value || '');
      syncAfectacionFromAvaluo();
    }
    renderAfectacion();
  };
  const hydrateEntregableDesdeSeed = () => {
    const ent = getEntregableActual();
    if (!ent || typeof ent !== 'object') {
      if (cfinalExpedienteFuente) cfinalExpedienteFuente.value = '';
      return;
    }
    if (cfinalEscenarioEntregable) {
      const entEsc = 'N';
      cfinalEscenarioEntregable.value = 'N';
    }
    if (cfinalExpedienteFuente) {
      const exp = String(ent.expediente_avaluo || '');
      if (exp) cfinalExpedienteFuente.value = exp;
    }
    if (afecAvaluoSel && cfinalExpedienteFuente) {
      afecAvaluoSel.value = String(cfinalExpedienteFuente.value || '');
      syncAfectacionFromAvaluo();
    }
    if (cfinalTextoEntregable && String(ent.texto_entregable || '').trim()) {
      cfinalTextoEntregable.value = String(ent.texto_entregable || '');
      cfinalDirty = true;
    }
  };
  const updateRutaEstado = (vars) => {
    if (!cfRutaEstado) return;
    const rows = getPeritos();
    const n = Array.isArray(vars) ? vars.length : 0;
    if (!rows.length || n < 2) {
      cfRutaEstado.className = 'small mb-2 text-secondary';
      cfRutaEstado.textContent = 'Ruta de calificacion: agrega peritos y al menos 2 factores activos para iniciar.';
      return;
    }
    const escActual = cfLockedEscenario || String(cfEsc?.value || 'N');
    const escTxt = escActual === 'P' ? 'Propietario' : (escActual === 'PO' ? 'Poseedor' : 'Neutral');
    const escFlag = escActual === 'P' ? 'califica_p' : (escActual === 'PO' ? 'califica_po' : 'califica_n');
    const escenarios = [{
      k: escActual,
      txt: escTxt,
      flag: escFlag
    }];
    const chips = [];
    let done = 0,
      total = 0;
    rows.forEach((p, idx) => {
      escenarios.forEach((e) => {
        if (String(p?.[e.flag] || 'SI') !== 'SI') return;
        total += 1;
        const pid = peritoId(p, idx);
        const key = `${cfAfect.value}__${e.k}__${pid}`;
        const A = Array.isArray(store[key]) ? store[key] : buildIdentity(n);
        const hasSaved = !!savedResults[key];
        const ratio = matrixFilledRatio(A, key);
        const ok = hasSaved && ratio >= 0.999;
        if (ok) done += 1;
        const cls = ok ? 'text-bg-success' : 'text-bg-warning';
        chips.push(`<span class="badge ${cls}">${esc(String(p?.nombre_perito||('Perito '+(idx+1))))} - ${e.txt}: ${ok?'Completo':'Pendiente '+Math.round(ratio*100)+'%'}${hasSaved?'':' (sin guardar)'}</span>`);
      });
    });
    const actual = `${done}/${Math.max(total,1)} combinaciones consistentes${done===total?'':' (faltan '+(total-done)+')'}`;
    const explicacion = `1 matriz de factores por perito (escenario ${escTxt})`;
    const allDone = done === total && total > 0;
    cfRutaEstado.className = 'small mb-2 ' + (allDone ? 'text-success' : 'text-secondary');
    cfRutaEstado.innerHTML = `<div><strong>Ruta de calificacion</strong> | ${esc(String(cfAfect?.value||''))} | ${actual} | <span class="text-secondary">${explicacion}</span></div>`;
    if (cfProgressText) {
      cfProgressText.textContent = `Guardadas ${done}/${Math.max(total,1)} combinaciones`;
      cfProgressText.className = 'small mb-1 ' + (done === total ? 'text-success' : 'text-secondary');
    }
    if (cfProgressBar) {
      const pct = total > 0 ? Math.round((done / total) * 100) : 0;
      cfProgressBar.style.width = `${pct}%`;
      cfProgressBar.setAttribute('aria-valuenow', String(pct));
      cfProgressBar.className = 'progress-bar ' + (pct === 100 ? 'bg-success' : (pct >= 50 ? 'bg-info' : 'bg-warning'));
    }
    if (cfFaltantesChip) {
      const faltan = total - done;
      if (faltan <= 0) {
        cfFaltantesChip.style.display = 'none';
      } else {
        cfFaltantesChip.style.display = 'inline-block';
        cfFaltantesChip.textContent = faltan + (faltan === 1 ? ' pendiente' : ' pendientes');
        cfFaltantesChip.className = 'badge ' + (faltan > total / 2 ? 'text-bg-danger' : 'text-bg-warning');
      }
    }
    renderResumenPeritos();
    renderResumenCalificaciones();
    renderCalificacionFinal();
  };
  const fmtKey = (v) => {
    const n = Number(v);
    if (!Number.isFinite(n) || n <= 0) return '1';
    const fr = [2, 3, 4, 5, 6, 7, 8, 9].find(d => Math.abs(n - (1 / d)) < 1e-8);
    if (fr) return `1/${fr}`;
    if (Math.abs(n - Math.round(n)) < 1e-8) return String(Math.round(n));
    return n.toFixed(4);
  };
  const keyToVal = (k) => {
    if (String(k).includes('/')) {
      const p = String(k).split('/');
      const d = Number(p[1] || 1);
      return d > 0 ? 1 / d : 1;
    }
    const n = Number(k);
    return Number.isFinite(n) && n > 0 ? n : 1;
  };
  const ctxKey = 'vc_cf_context_v1';
  let ctxStore = {};
  try {
    ctxStore = JSON.parse(localStorage.getItem(ctxKey) || '{}') || {};
  } catch (e) {
    ctxStore = {};
  }
  const saveCtx = () => {
    ctxStore = {
      fecha: cfFecha?.value || '',
      nombre: cfIntNombre?.value || '',
      cc: cfIntCc?.value || '',
      celular: cfIntCel?.value || '',
      email: cfIntEmail?.value || ''
    };
    try {
      localStorage.setItem(ctxKey, JSON.stringify(ctxStore));
    } catch (e) {}
  };
  const loadCtx = () => {
    if (cfFecha) cfFecha.value = String(ctxStore.fecha || '');
    if (cfIntNombre) cfIntNombre.value = String(ctxStore.nombre || '');
    if (cfIntCc) cfIntCc.value = String(ctxStore.cc || '');
    if (cfIntCel) cfIntCel.value = String(ctxStore.celular || '');
    if (cfIntEmail) cfIntEmail.value = String(ctxStore.email || '');
  };

  const compute = (A) => {
    const n = A.length;
    if (!n) return null;
    const geometricRows = A.map((row) => {
      const logSum = row.reduce((sum, value) => sum + Math.log(Math.max(Number(value) || 0, 1e-12)), 0);
      return Math.exp(logSum / n);
    });
    const geometricTotal = geometricRows.reduce((sum, value) => sum + value, 0) || 1;
    const weights = geometricRows.map((value) => value / geometricTotal);
    const colSums = Array(n).fill(0);
    for (let j = 0; j < n; j++)
      for (let i = 0; i < n; i++) colSums[j] += A[i][j];
    const normMatrix = A.map((row) => row.map((aij, j) => colSums[j] ? (aij / colSums[j]) : 0));
    const rowSums = normMatrix.map((row) => row.reduce((s, v) => s + v, 0));
    const Aw = A.map(row => row.reduce((s, aij, j) => s + aij * weights[j], 0));
    const lambdas = Aw.map((v, i) => weights[i] !== 0 ? v / weights[i] : 0);
    const lambdaMax = lambdas.reduce((p, c) => p + c, 0) / n;
    const ci = n <= 2 ? 0 : Math.max(0, (lambdaMax - n) / (n - 1));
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
    const ri = RICustom[n] ?? 0;
    const cr = ri === 0 ? 0 : ci / ri;
    return {
      n,
      w: weights,
      wIter: weights,
      colSums,
      normMatrix,
      rowSums,
      Aw,
      lambdas,
      lambdaMax,
      ci,
      ri,
      cr,
      sumW: weights.reduce((p, c) => p + c, 0)
    };
  };
  window.vcSubfactoresBlockReason = 'Debes completar y cumplir la calificacion de factores antes de continuar.';
  window.vcCanOpenSubfactores = () => {
    const af = String(cfAfect?.value || '');
    const vars = activeVars(af);
    const n = vars.length;
    if (n < 2) {
      window.vcSubfactoresBlockReason = 'Se requieren al menos 2 factores activos para evaluar consistencia.';
      return false;
    }
    const per = currentPerito();
    const escenario = String(cfEsc?.value || 'N');
    const escenarioTxt = escenario === 'PO' ? 'Poseedor' : (escenario === 'N' ? 'Neutral' : 'Propietario');
    if (!per) {
      window.vcSubfactoresBlockReason = 'Selecciona un perito valido para el escenario actual.';
      return false;
    }
    const pid = String(currentPeritoStableId() || '');
    if (!pid) {
      window.vcSubfactoresBlockReason = 'No se pudo identificar el perito seleccionado.';
      return false;
    }
    const key = `${af}__${escenario}__${pid}`;
    if (!savedResults[key]) {
      window.vcSubfactoresBlockReason = `Debes guardar la calificacion actual (${String(per?.nombre_perito||'Perito')} - ${escenarioTxt}) antes de continuar.`;
      if (typeof window.vcSetTabAlert === 'function') window.vcSetTabAlert(window.vcSubfactoresBlockReason, 'err');
      return false;
    }
    const A = getProjectedFactorMatrix(af, Array.isArray(store[key]) ? store[key] : null).matrix;
    const ratio = matrixFilledRatio(A, key);
    if (ratio < 0.999) {
      window.vcSubfactoresBlockReason = `Falta completar matriz de ${String(per?.nombre_perito||'Perito')} en ${escenarioTxt}.`;
      if (typeof window.vcSetTabAlert === 'function') window.vcSetTabAlert(window.vcSubfactoresBlockReason, 'err');
      return false;
    }
    const r = compute(A);
    const th = getThreshold(n);
    if (!r || r.cr > (th + 1e-12)) {
      window.vcSubfactoresBlockReason = `No cumple CR para ${String(per?.nombre_perito||'Perito')} en ${escenarioTxt}.`;
      if (typeof window.vcSetTabAlert === 'function') window.vcSetTabAlert(window.vcSubfactoresBlockReason, 'err');
      return false;
    }
    if (typeof window.vcSetTabAlert === 'function') window.vcSetTabAlert('Condicion CUMPLE alcanzada: puedes continuar a Calificacion de Sub Factores.', 'ok');
    return true;
  };

  // FASE A - FIX bug "Orientacion tecnica vacia":
  // Cuando el localStorage esta vacio pero savedResults (servidor) tiene matrices,
  // sincroniza el cache local con los datos del servidor para que las funciones de lectura
  // (getFactorScenarioSheet, getSubfactorScenarioSheet, getResumenCalificaciones) tengan datos.
  const syncStoreFromSavedResults = () => {
    if (!savedResults || typeof savedResults !== 'object') return;
    if (Object.keys(savedResults).length === 0) return;
    if (store && Object.keys(store).length > 0) return;
    Object.keys(savedResults).forEach((k) => {
      const row = savedResults[k];
      if (row && Array.isArray(row.matrix) && row.matrix.length) {
        store[k] = row.matrix;
      }
    });
    if (cfSaved && typeof cfSaved === 'object') {
      if (!csfStore || Object.keys(csfStore).length === 0) {
        if (csfStore) {
          Object.keys(cfSaved).forEach((k) => {
            const row = cfSaved[k];
            if (row && Array.isArray(row.matrix) && row.matrix.length) {
              csfStore[k] = row.matrix;
            }
          });
        }
      }
    }
  };
  const renderAll = () => {
    if (cfEsc) cfEsc.value = 'N';
    cfLockedEscenario = '';
    syncStoreFromSavedResults();
    const afects = Object.keys(getVarsMap());
    cfAfect.innerHTML = afects.map(a => `<option value="${esc(a)}">${esc(a)}</option>`).join('');
    if (!cfAfect.value && afects.length) cfAfect.value = afects[0];

    const peritos = currentPeritos();
    const prev = String(cfPerito.value || '');
    cfPerito.innerHTML = peritos.map((p, i) => `<option value="${esc(peritoId(p,i))}">${esc(String(p?.nombre_perito||('Perito '+(i+1))))}</option>`).join('');
    const exists = peritos.some((p, i) => peritoId(p, i) === prev);
    if (exists) {
      cfPerito.value = prev;
    } else if (peritos.length) {
      cfPerito.value = peritoId(peritos[0], 0);
    } else {
      cfPerito.value = '';
    }
    syncQuickContext();
    publishFactorContext();
    updateRutaEstado(activeVars(cfAfect.value));
    renderResumenPeritos();
    renderResumenCalificaciones();
    renderCalificacionFinal();
    renderAfectacion();
    renderComparablesRatio();
    renderMatrix();
    publishFactorContext();
  };

  const renderMatrix = () => {
    const vars = activeVars(cfAfect.value);
    const n = vars.length;
    const per = currentPerito();
    if (!per) {
      if (cfLockMsg) {
        cfLockMsg.className = 'small text-secondary';
        cfLockMsg.textContent = '';
      }
      cfEstado.textContent = 'No hay peritos habilitados para el escenario seleccionado.';
      if (cfFactorHelpWrap) cfFactorHelpWrap.innerHTML = '';
      cfMatrixWrap.innerHTML = '';
      cfWeightsWrap.innerHTML = '';
      cfMetricsWrap.innerHTML = '';
      return;
    }
    if (n < 4) {
      const activos = getAllVars(cfAfect.value).filter(r => String(r?.variable_activa || 'SI').toUpperCase() === 'SI').length;
      cfEstado.className = 'small mb-2 text-danger';
      cfEstado.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> <strong>No se puede calificar:</strong> tienes ${activos} factor(es) activo(s) en el numeral 7.1. Se requiere un minimo de <strong>4 factores activos</strong> y un maximo de <strong>6</strong>. <a href="#" data-vc-go-tab="tab_factores" class="alert-link">Ir al 7.1 para activarlos</a>.`;
      if (cfFactorHelpWrap) cfFactorHelpWrap.innerHTML = '';
      if (cfRutaEstado) {
        cfRutaEstado.className = 'small mb-2 text-secondary';
        cfRutaEstado.innerHTML = '<strong>Ruta de calificacion</strong> | ' + esc(String(cfAfect?.value || '')) + ' | <em>bloqueada: 7.1 sin minimo de 4 factores activos</em>';
      }
      if (cfProgressText) {
        cfProgressText.textContent = 'Guardadas 0/0 combinaciones';
        cfProgressText.className = 'small mb-1 text-secondary';
      }
      if (cfProgressBar) {
        cfProgressBar.style.width = '0%';
        cfProgressBar.setAttribute('aria-valuenow', '0');
        cfProgressBar.className = 'progress-bar bg-secondary';
      }
      if (cfFaltantesChip) {
        cfFaltantesChip.style.display = 'none';
      }
      if (cfConsistenciaMsg) {
        cfConsistenciaMsg.className = 'small text-secondary';
        cfConsistenciaMsg.textContent = '';
      }
      if (cfLockMsg) {
        cfLockMsg.className = 'small text-secondary';
        cfLockMsg.textContent = '';
      }
      if (cfBtnSaveCurrent) cfBtnSaveCurrent.disabled = true;
      if (cfBtnSaveNext) cfBtnSaveNext.disabled = true;
      if (cfBtnResetCurrent) cfBtnResetCurrent.disabled = true;
      cfMatrixWrap.innerHTML = '';
      cfWeightsWrap.innerHTML = '';
      cfMetricsWrap.innerHTML = '';
      return;
    }
    const k = keyFor();
    const projMeta = getProjectedFactorMatrix(String(cfAfect.value || ''), Array.isArray(store[k]) ? store[k] : null);
    let A = projMeta.matrix;
    if (A.length !== n) A = buildIdentity(n);
    for (let i = 0; i < n; i++) {
      if (!Array.isArray(A[i]) || A[i].length !== n) A = buildIdentity(n);
    }
    if (cfFactorHelpWrap) cfFactorHelpWrap.innerHTML = buildFactorGuideHtml(vars);

    const head = `<tr><th style="min-width:220px">Factor</th>${vars.map((v)=>`<th title="${esc(String(v.nombre_variable||''))}">${esc(String(v.codigo_variable||('F'+(vars.indexOf(v)+1))))}</th>`).join('')}</tr>`;
    const body = vars.map((v, i) => {
      const cells = vars.map((_, j) => {
        if (i === j) return `<td class="text-center">1</td>`;
        if (i < j) {
          const selected = fmtKey(A[i][j]);
          const opts = SAATY_OPTIONS.map(o => `<option value="${fmtKey(o.v)}" ${fmtKey(o.v)===selected?'selected':''}>${esc(o.t)}</option>`).join('');
          return `<td><select class="form-select form-select-sm cf-cell" data-i="${i}" data-j="${j}">${opts}</select></td>`;
        }
        return `<td class="text-center">${Number(A[i][j]).toFixed(4)}</td>`;
      }).join('');
      const tip = factorTooltip(v);
      return `<tr><td><span ${tip?`data-bs-toggle="tooltip" data-bs-placement="top" title="${esc(tip)}"`:''}><strong>${esc(String(v.codigo_variable||('F'+(i+1))))}</strong> - ${esc(String(v.nombre_variable||''))}</span></td>${cells}</tr>`;
    }).join('');
    cfMatrixWrap.innerHTML = `<table class="table table-sm table-bordered align-middle"><thead>${head}</thead><tbody>${body}</tbody></table>`;
    wireBootstrapTooltips(cfMatrixWrap);

    const savedCombo = !!savedResults[saveKeyFor()];
    if (cfLockMsg) {
      cfLockMsg.className = 'small text-secondary';
      cfLockMsg.textContent = savedCombo ?
        'Combinacion guardada en servidor. Puedes seguir ajustando valores; se guarda automaticamente.' :
        'Combinacion nueva sin guardar. Cualquier ajuste se enviara automaticamente al servidor.';
    }

    cfMatrixWrap.querySelectorAll('.cf-cell').forEach(inp => {
      inp.disabled = false;
      inp.addEventListener('input', () => {
        const i = Number(inp.getAttribute('data-i') || 0),
          j = Number(inp.getAttribute('data-j') || 0);
        const val = keyToVal(inp.value);
        A[i][j] = val;
        A[j][i] = 1 / val;
        markPairTouched(k, i, j);
        store[k] = A;
        saveStore();
        cfForceEdit = true;
        scheduleAutoSaveCalificacion();
        updateRutaEstado(vars);
        renderResumenPeritos();
        renderMatrix();
      });
    });

    const r = compute(A);
    if (!r) return;
    const th = getThreshold(r.n);
    const cumpleCR = r.cr <= th + 1e-12;
    if (cfBtnSaveNext) cfBtnSaveNext.disabled = !cumpleCR;
    const cfEscVal = String(cfEsc?.value || 'N');
    const escenarioTxt = cfEscVal === 'P' ? 'Propietario' : (cfEscVal === 'PO' ? 'Poseedor' : 'Neutral');
    cfEstado.textContent = `Perito: ${per.nombre_perito||''} | Escenario: ${escenarioTxt} | Matriz ${r.n}x${r.n}${projMeta.recalculated?' | recalculado':''} | CR=${r.cr.toFixed(4)} (${(r.cr*100).toFixed(2)}%) | ${cumpleCR?'Cumple (umbral dinamico OK)':'No cumple (revisar comparaciones)'}`;
    cfEstado.className = cumpleCR ? 'small text-success' : 'small text-danger';
    if (cfConsistenciaMsg) {
      cfConsistenciaMsg.classList.remove('is-ok', 'is-warn', 'is-bad', 'alert-secondary', 'alert-success', 'alert-warning', 'alert-danger');
      if (r.n < 2) {
        cfConsistenciaMsg.classList.add('alert-secondary');
        cfConsistenciaMsg.innerHTML = '<i class="bi bi-info-circle"></i> La consistencia AHP se calcula a partir de 2 factores activos. Agrega mas factores para evaluar razon de consistencia (CR).';
      } else if (cumpleCR) {
        cfConsistenciaMsg.classList.add('alert-success', 'is-ok');
        cfConsistenciaMsg.innerHTML = '<i class="bi bi-check-circle-fill"></i> <strong>Consistencia OK</strong> &middot; CR=' + r.cr.toFixed(4) + ' (' + (r.cr * 100).toFixed(2) + '%) &le; umbral=' + th.toFixed(4) + ' (' + (th * 100).toFixed(1) + '%). Los juicios del entrevistado son internamente consistentes. Puedes guardar.';
      } else {
        cfConsistenciaMsg.classList.add('alert-warning', 'is-warn');
        const pct = r.cr > 0 ? Math.min(100, Math.round((th / Math.max(r.cr, 0.0001)) * 100)) : 0;
        cfConsistenciaMsg.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> <strong>Inconsistencia detectada</strong> &middot; CR=' + r.cr.toFixed(4) + ' (' + (r.cr * 100).toFixed(2) + '%) &gt; umbral=' + th.toFixed(4) + ' (' + (th * 100).toFixed(1) + '%). <strong>El analista debe pedirle al entrevistado que revise las comparaciones extremas (valores 7, 8, 9 o sus reciprocos)</strong>; suelen ser las que rompen la consistencia. Aun puedes guardar, pero anota la salvedad. <a href="#" data-bs-toggle="modal" data-bs-target="#cf_modal_ayuda">Ver guia de apoyo</a>.';
      }
    }
    if (cfSaveEstado) {
      const snap = savedResults[saveKeyFor()];
      if (snap && typeof snap === 'object') {
        cfSaveEstado.className = 'small mb-2 text-warning';
        cfSaveEstado.textContent = `Esta combinacion YA esta guardada (${String(snap.savedAt||'')}). Si cambias valores, debes guardar de nuevo para sobrescribir.`;
      } else {
        cfSaveEstado.className = 'small mb-2 text-secondary';
        cfSaveEstado.textContent = 'Sin guardar en esta combinacion perito/escenario.';
      }
    }

    const weightsRows = vars.map((v, i) => {
      const wi = r.w[i] || 0;
      const ok = wi >= 0 && wi <= 1;
      return `<tr><td>${esc(String(v.nombre_variable||('Factor '+(i+1))))}</td><td>w${i+1}</td><td>${(wi*100).toFixed(2)}%</td><td>${ok?'<span class="badge text-bg-secondary">Si</span>':'<span class="badge text-bg-warning">No</span>'}</td></tr>`;
    }).join('');
    const sumOk = Math.abs(r.sumW - 1) <= 0.01;
    cfWeightsWrap.innerHTML = `<table class="table table-sm table-bordered"><thead><tr><th>Variable</th><th>Simbolo</th><th>Peso AHP</th><th>Rango valido</th></tr></thead><tbody>${weightsRows}<tr><td><strong>Suma de pesos</strong></td><td>&Sigma;w</td><td><strong>${(r.sumW*100).toFixed(2)}%</strong></td><td>${sumOk?'<span class="badge text-bg-success">Suma = 100%</span>':'<span class="badge text-bg-danger">Fuera de rango</span>'}</td></tr></tbody></table>
    <div class="small text-secondary mt-1"><i class="bi bi-info-circle"></i> Esta tabla muestra el peso AHP calculado por el metodo del vector propio. La suma debe ser 100%. Esto NO depende del CR (consistencia).</div>`;

    const lectura = r.n <= 2 ? 'Ideal (n<=2)' : (cumpleCR ? 'Consistente' : 'Inconsistente');
    const crPct = (r.cr * 100).toFixed(2) + '%';
    const umbralPct = (th * 100).toFixed(2) + '%';
    const deltaLambda = r.lambdaMax - r.n;
    const lambdaLectura = deltaLambda > 1e-9 ?
      `Por encima de n en ${deltaLambda.toFixed(6)}: existe inconsistencia (normal en matrices reales).` :
      (Math.abs(deltaLambda) <= 1e-9 ?
        'Igual a n: consistencia perfecta teorica.' :
        `Por debajo de n en ${Math.abs(deltaLambda).toFixed(6)}: caso atipico por redondeo/calculo, revisar datos.`);
    const metricRows = [
      ['Lambda maximo', '&lambda;max', r.lambdaMax.toFixed(6), 'Calculado', 'Valor propio principal de la matriz. En AHP consistente, λmax = n.', '' + lambdaLectura],
      ['Dimension', 'n', String(r.n), 'Calculado', 'Numero de factores comparados.', 'Define tamano de matriz y tambien el umbral dinamico de CR.'],
      ['Indice de Consistencia', 'CI', r.ci.toFixed(6), 'Calculado', 'Desviacion de consistencia interna.', 'CI cercano a 0 indica juicios mas coherentes; aumenta cuando hay contradicciones.'],
      ['Indice Aleatorio', 'RI', r.ri.toFixed(6), 'Tabla Saaty', 'Referencia estadistica de Saaty segun n.', 'Sirve como base para CR; no es aprobacion/rechazo por si solo.'],
      ['Razon de Consistencia', 'CR', r.cr.toFixed(6), cumpleCR ? 'Cumple' : 'No cumple', 'Relacion CI/RI: indicador principal de calidad del juicio.', 'CR actual ' + crPct + ' frente a umbral dinamico ' + umbralPct + ' (depende de n=' + r.n + '). ' + (cumpleCR ? 'Cumple: matriz aceptable.' : 'No cumple: revisar comparaciones extremas y contradicciones.')],
      ['Lectura', 'Estado', lectura, cumpleCR ? 'Cumple' : 'No cumple', 'Conclusion tecnica del bloque AHP.', '' + (cumpleCR ? 'La matriz es util para ponderar con confianza.' : 'La matriz requiere ajuste antes de usarla para decidir.')]
    ];
    const toneByName = (name, status) => {
      if (name === 'Razon de Consistencia' || name === 'Lectura') {
        return status === 'Cumple' ? 'success' : 'danger';
      }
      if (name === 'Indice de Consistencia') {
        return r.ci <= 0.10 ? 'success' : (r.ci <= 0.20 ? 'warning' : 'danger');
      }
      if (name === 'Lambda maximo') {
        const d = Math.abs(deltaLambda);
        return d <= 0.05 ? 'success' : (d <= 0.20 ? 'warning' : 'danger');
      }
      if (name === 'Dimension' || name === 'Indice Aleatorio') {
        return 'secondary';
      }
      return 'secondary';
    };
    const toneClass = (tone) => (
      tone === 'success' ? 'border-success bg-success-subtle text-success-emphasis' :
      tone === 'warning' ? 'border-warning bg-warning-subtle text-warning-emphasis' :
      tone === 'danger' ? 'border-danger bg-danger-subtle text-danger-emphasis' :
      'border-secondary bg-light text-secondary'
    );
    const metricBadgeClass = (name, status) => {
      if (status === 'Cumple') return 'text-bg-success';
      if (status === 'No cumple') return 'text-bg-danger';
      if (status === 'Tabla Saaty') return 'text-bg-info';
      if (status === 'Calculado') return 'text-bg-secondary';
      return 'text-bg-secondary';
    };
    const metricBadgeIcon = (name, status) => {
      if (status === 'Cumple') return 'bi-check-circle-fill';
      if (status === 'No cumple') return 'bi-x-circle-fill';
      if (status === 'Tabla Saaty') return 'bi-table';
      return 'bi-calculator';
    };
    cfMetricsWrap.innerHTML = `<div class="row g-2">${metricRows.map(m=>`
      <div class="col-12 col-xl-6">
        <div class="border rounded-3 p-2 h-100 ${toneClass(toneByName(m[0],m[3]))}">
          <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
            <div><strong>${m[0]}</strong> <span class="text-secondary">(${m[1]})</span></div>
            <span class="badge ${metricBadgeClass(m[0],m[3])}"><i class="bi ${metricBadgeIcon(m[0],m[3])}"></i> ${m[3]}</span>
          </div>
          <div class="small mb-1"><strong>Calificacion:</strong> ${m[2]}</div>
          <div class="small mb-1"><strong>Que significa:</strong> ${m[4]}</div>
          <div class="small"><strong>Como interpretar / que obtengo:</strong> ${m[5]}</div>
        </div>
      </div>
    `).join('')}</div>
    <div class="alert alert-light border mt-2 mb-0 py-2 px-3 small">
      <div class="fw-semibold mb-1"><i class="bi bi-key"></i> Leyenda de colores y estados</div>
      <div class="d-flex flex-wrap gap-3">
        <span><span class="badge text-bg-success"><i class="bi bi-check-circle-fill"></i> Cumple</span> = el indicador cumple con el umbral dinamico del metodo.</span>
        <span><span class="badge text-bg-danger"><i class="bi bi-x-circle-fill"></i> No cumple</span> = el indicador supera el umbral. La matriz requiere revision.</span>
        <span><span class="badge text-bg-info"><i class="bi bi-table"></i> Tabla Saaty</span> = valor de referencia tomado de la tabla estadistica RI(n) de Saaty.</span>
        <span><span class="badge text-bg-secondary"><i class="bi bi-calculator"></i> Calculado</span> = valor calculado por el metodo, no se aprueba/rechaza por si solo.</span>
      </div>
      <div class="mt-2"><strong>Como funciona el juego:</strong> usted llena una matriz N x N comparando pares de factores con la escala de Saaty (1 a 9). El metodo calcula el vector propio, que produce los pesos AHP de cada factor (la columna "Peso AHP" arriba). Ademas calcula el CR para verificar que sus juicios son internamente consistentes: si CR &le; umbral (alrededor de 10%), la matriz es confiable; si lo supera, debe revisar las comparaciones que generaron contradicciones.</div>
    </div>`;
    updateRutaEstado(vars);
  };

  cfBtnResetCurrent?.addEventListener('click', async () => {
    const vars = activeVars(cfAfect.value);
    const n = vars.length;
    if (n < 2) {
      return;
    }
    const per = currentPerito();
    if (!per) return;
    const ok = await vcConfirmModern({
      title: 'Limpiar matriz actual',
      message: 'Se limpiara la matriz del perito/escenario actual y quedara en 1 (igual importancia).',
      confirmText: 'Limpiar matriz',
      variant: 'danger'
    });
    if (!ok) return;
    const k = keyFor();
    store[k] = buildIdentity(n);
    delete touchedPairsStore[k];
    saveTouchedPairs();
    saveStore();
    renderResumenPeritos();
    renderMatrix();
  });

  const cfAutoSave = {
    timer: null,
    inFlight: false,
    pendingJson: null,
  };
  const setCfSaveStatus = (state, text) => {
    if (!cfSaveEstado) return;
    const cls = state === 'saved' ? 'text-success' : (state === 'saving' ? 'text-warning' : (state === 'error' ? 'text-danger' : 'text-warning'));
    const icon = state === 'saved' ? 'bi-check-circle-fill' : (state === 'saving' ? 'bi-arrow-clockwise' : (state === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-pencil-fill'));
    cfSaveEstado.className = 'small mb-2 ' + cls;
    cfSaveEstado.innerHTML = `<i class="bi ${icon}"></i> ${text}`;
  };
  const sendCfAutoSave = async () => {
    if (cfAutoSave.inFlight) return;
    const vars = activeVars(cfAfect.value);
    const n = vars.length;
    const per = currentPerito();
    if (!per || n < 2) return;
    const k = keyFor();
    const A = Array.isArray(store[k]) ? store[k] : buildIdentity(n);
    const allPairs = [];
    for (let i = 0; i < n; i += 1) {
      for (let j = i + 1; j < n; j += 1) {
        allPairs.push(touchedPairId(i, j));
      }
    }
    touchedPairsStore[k] = allPairs;
    saveTouchedPairs();
    const r = compute(A);
    const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
    const payload = new URLSearchParams({
      vc_avaluo_referencia_actual: String(document.getElementById('vc_avaluo_referencia_actual')?.value || ''),
      afectacion: String(cfAfect.value || ''),
      escenario: String(cfEsc?.value || 'N'),
      perito_id: String(currentPeritoStableId() || ''),
      perito_nombre: String(per?.nombre_perito || ''),
      matrix_json: JSON.stringify(A),
      metrics_json: JSON.stringify(r || {}),
      csrf_token: csrf
    });
    cfAutoSave.inFlight = true;
    setCfSaveStatus('saving', 'Guardando cambios en servidor...');
    try {
      const resp = await fetch(guardarCalificacionUrl, {
        method: 'POST',
        silent: true,
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Silent-Fetch': '1'
        },
        body: payload.toString()
      });
      const data = await resp.json().catch(() => ({}));
      if (resp.ok && data?.ok) {
        savedResults[saveKeyFor()] = {
          savedAt: String(data?.savedAt || new Date().toLocaleString('es-CO')),
          afectacion: String(cfAfect.value || ''),
          escenario: String(cfEsc?.value || 'N'),
          perito_id: String(currentPeritoStableId() || ''),
          perito: String(per?.nombre_perito || ''),
          matrix: A,
          metrics: r || null
        };
        saveSavedResults();
        setCfSaveStatus('saved', `Guardado en servidor: ${String(data?.savedAt || '')}` + (r ? ` | CR=${Number(r.cr||0).toFixed(4)}` : ''));
        cfForceEdit = false;
        if (!cfLockedEscenario) {
          lockEscenario();
        }
        checkAndAdvancePhase();
        renderResumenPeritos();
      } else {
        setCfSaveStatus('error', 'Fallo al guardar: ' + (data?.mensaje || 'sin respuesta'));
      }
    } catch (err) {
      setCfSaveStatus('error', 'Error de red al guardar.');
    } finally {
      cfAutoSave.inFlight = false;
    }
  };
  const scheduleAutoSaveCalificacion = () => {
    if (cfAutoSave.timer) clearTimeout(cfAutoSave.timer);
    setCfSaveStatus('dirty', 'Hay cambios sin guardar. Se enviaran automaticamente al servidor.');
    cfAutoSave.timer = setTimeout(sendCfAutoSave, 1200);
  };

  const guardarCalificacionActual = async (askOverwrite = true) => {
    const vars = activeVars(cfAfect.value);
    const n = vars.length;
    const per = currentPerito();
    if (!per || n < 2) {
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-danger';
        cfSaveEstado.textContent = 'No se pudo guardar: selecciona perito valido y al menos 2 factores activos.';
      }
      return false;
    }
    const k = keyFor();
    if (askOverwrite && savedResults[saveKeyFor()]) {
      const okOverwrite = await vcConfirmModern({
        title: 'Sobrescribir calificacion',
        message: 'Esta combinacion ya estaba guardada. Si continuas, se reemplazara con la version actual.',
        confirmText: 'Sobrescribir',
        variant: 'warning'
      });
      if (!okOverwrite) {
        return false;
      }
    }
    const A = Array.isArray(store[k]) ? store[k] : buildIdentity(n);
    const allPairs = [];
    for (let i = 0; i < n; i += 1) {
      for (let j = i + 1; j < n; j += 1) {
        allPairs.push(touchedPairId(i, j));
      }
    }
    touchedPairsStore[k] = allPairs;
    saveTouchedPairs();
    const r = compute(A);
    const now = new Date();
    const savedAt = now.toLocaleString('es-CO');
    savedResults[saveKeyFor()] = {
      savedAt,
      afectacion: String(cfAfect.value || ''),
      escenario: String(cfEsc?.value || 'N'),
      perito_id: String(currentPeritoStableId() || ''),
      perito: String(per?.nombre_perito || ''),
      matrix: A,
      metrics: r || null
    };
    saveSavedResults();
    const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
    const payload = new URLSearchParams({
      vc_avaluo_referencia_actual: String(document.getElementById('vc_avaluo_referencia_actual')?.value || ''),
      afectacion: String(cfAfect.value || ''),
      escenario: String(cfEsc?.value || 'N'),
      perito_id: String(currentPeritoStableId() || ''),
      perito_nombre: String(per?.nombre_perito || ''),
      matrix_json: JSON.stringify(A),
      metrics_json: JSON.stringify(r || {}),
      csrf_token: csrf
    });
    try {
      const res = await fetch(guardarCalificacionUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
        },
        body: payload.toString()
      });
      let data = {};
      try {
        data = await res.json();
      } catch (e) {}
      if (!res.ok || !data?.ok) {
        throw new Error(String(data?.mensaje || 'No se pudo guardar en servidor.'));
      }
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-success';
        cfSaveEstado.textContent = `Resultado guardado: ${String(data?.savedAt||savedAt)}` + (r ? ` | CR=${Number(r.cr||0).toFixed(4)}` : '');
      }
      if (!cfLockedEscenario) {
        lockEscenario();
      }
      checkAndAdvancePhase();
      cfForceEdit = false;
      renderResumenPeritos();
      renderMatrix();
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-success';
        cfSaveEstado.textContent = `Guardado correctamente: ${String(per?.nombre_perito||'Consultor')} | Escenario Neutral` + (r ? ` | CR=${Number(r.cr||0).toFixed(4)}` : '') + '.';
      }
      return true;
    } catch (err) {
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-warning';
        cfSaveEstado.textContent = 'Guardado local OK, pero fallo guardado en servidor: ' + String(err?.message || 'Error');
      }
      return false;
    }
  };

  cfBtnSaveCurrent?.addEventListener('click', () => {
    guardarCalificacionActual(true);
  });

  cfBtnSaveNext?.addEventListener('click', async () => {
    if (cfBtnSaveNext.disabled) return;
    const savedOk = await guardarCalificacionActual(false);
    if (!savedOk) return;
    const af = String(cfAfect?.value || '');
    const escActual = cfLockedEscenario || String(cfEsc?.value || 'N');
    const peritos = filterPeritosByEscenario(getPeritos(), escActual);
    if (peritos.length <= 1) {
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-success';
        cfSaveEstado.textContent = `Guardado correctamente. Todas las calificaciones de factores para el escenario ${cfEscenarioTxt(escActual)} estan completas.`;
      }
      return;
    }
    const currentPid = String(cfPerito.value || '');
    const currentIdx = peritos.findIndex((p, i) => peritoId(p, i) === currentPid);
    const nextIdx = currentIdx >= 0 ? currentIdx + 1 : 0;
    const next = nextIdx < peritos.length ? {
        perIdx: nextIdx,
        nombre: String(peritos[nextIdx]?.nombre_perito || ('Perito ' + (nextIdx + 1))),
        escKey: escActual
      } :
      null;
    if (!next) {
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-success';
        cfSaveEstado.textContent = `Guardado correctamente. Ya llegaste al ultimo perito del escenario ${cfEscenarioTxt(escActual)}.`;
      }
      return;
    }
    if (String(cfEsc?.value || 'N') !== escActual) {
      cfEsc.value = escActual;
    }
    renderAll();
    if (peritos[next.perIdx]) {
      cfPerito.value = peritoId(peritos[next.perIdx], next.perIdx);
    }
    cfForceEdit = false;
    clearInterviewerData();
    syncQuickContext();
    renderMatrix();
    if (cfSaveEstado) {
      cfSaveEstado.className = 'small mb-2 text-secondary';
      cfSaveEstado.innerHTML = `<i class="bi bi-check-circle-fill text-success"></i> Guardado correctamente. Ahora estas calificando con <strong>${esc(next.nombre)}</strong> en escenario <strong>${esc(cfEscenarioTxt(next.escKey))}</strong>.`;
    }
  });

  cfBtnClearAll?.addEventListener('click', async () => {
    const ok = await vcConfirmModern({
      title: 'Limpiar todas las calificaciones',
      message: 'Se limpiaran TODAS las calificaciones, matrices y resultados de valoracion cualitativa. Los peritos NO se eliminaran.',
      confirmText: 'Limpiar todo',
      variant: 'danger'
    });
    if (!ok) return;
    store = {};
    saveStore();
    savedResults = {};
    saveSavedResults();
    touchedPairsStore = {};
    saveTouchedPairs();
    unlockEscenario();
    cfPhasesCompleted = [];
    try {
      localStorage.removeItem(cfPhaseCompletedKey);
    } catch (e) {}
    cfForceEdit = false;
    initPhase();
    applyEscenarioLock();
    renderResumenPeritos();
    renderAll();
    if (cfSaveEstado) {
      cfSaveEstado.className = 'small mb-2 text-secondary';
      cfSaveEstado.textContent = 'Limpieza local completada. Validando limpieza en servidor...';
    }
    const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
    const payload = new URLSearchParams({
      vc_avaluo_referencia_actual: String(document.getElementById('vc_avaluo_referencia_actual')?.value || ''),
      csrf_token: csrf
    });
    fetch(limpiarCalificacionesUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
      },
      body: payload.toString()
    }).then(async (res) => {
      let data = {};
      try {
        data = await res.json();
      } catch (e) {}
      if (!res.ok || !data?.ok) {
        throw new Error(String(data?.mensaje || 'No se pudo limpiar en servidor.'));
      }
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-success';
        cfSaveEstado.textContent = 'Calificaciones limpiadas en local y servidor. Peritos conservados.';
      }
    }).catch((err) => {
      if (cfSaveEstado) {
        cfSaveEstado.className = 'small mb-2 text-warning';
        cfSaveEstado.textContent = 'Limpieza local OK, pero fallo limpieza en servidor: ' + String(err?.message || 'Error') + '. Si recargas y reaparece, avísame y lo corregimos en backend.';
      }
    });
  });

  cfAfect.addEventListener('change', () => {
    cfForceEdit = false;
    cfinalDirty = false;
    hydrateEntregableDesdeSeed();
    renderAll();
    publishFactorContext();
  });
  cfEsc?.addEventListener('change', () => {
    cfLockedEscenario = '';
    cfForceEdit = false;
    clearInterviewerData();
    try {
      syncQuickContext();
    } catch (_) {}
    renderAll();
    publishFactorContext();
  });
  cfPerito.addEventListener('change', () => {
    cfForceEdit = false;
    clearInterviewerData();
    syncQuickContext();
    renderResumenPeritos();
    renderMatrix();
    publishFactorContext();
  });

  // Link a la ficha del factor/subfactor: abre el tab correspondiente sin recargar pagina
  document.querySelectorAll('[data-vc-link]').forEach((a) => {
    a.addEventListener('click', (e) => {
      e.preventDefault();
      const target = String(a.getAttribute('data-vc-link') || '');
      if (!target) return;
      const tabBtn = document.querySelector('.vc-main-tab[data-tab="' + target + '"]');
      if (tabBtn) tabBtn.click();
      // Cierra el modal de ayuda si esta abierto
      const m = document.getElementById('cf_modal_ayuda');
      if (m && window.bootstrap) {
        const inst = window.bootstrap.Modal.getInstance(m);
        if (inst) inst.hide();
      }
    });
  });

  // Limpia los datos del entrevistador (porque pertenecen al entrevistado anterior)
  function clearInterviewerData() {
    if (cfIntNombre) cfIntNombre.value = '';
    if (cfIntCc) cfIntCc.value = '';
    if (cfIntCel) cfIntCel.value = '';
    if (cfIntEmail) cfIntEmail.value = '';
    if (cfFecha) cfFecha.value = '';
    if (cfSaveEstado) {
      cfSaveEstado.className = 'small mb-2 text-secondary';
      cfSaveEstado.textContent = 'Sin guardar en esta combinacion perito/escenario.';
    }
  }
  if (cfBtnClearInterviewer = document.getElementById('cf_btn_clear_interviewer')) {
    cfBtnClearInterviewer.addEventListener('click', () => {
      clearInterviewerData();
      if (cfEstado) {
        cfEstado.className = 'small text-secondary';
        cfEstado.textContent = 'Datos del entrevistador limpiados. Listo para una nueva entrevista.';
      }
    });
  }
  cfQuickPerito?.addEventListener('change', () => {
    cfPerito.value = String(cfQuickPerito.value || '');
    cfForceEdit = false;
    renderMatrix();
    publishFactorContext();
  });
  cfBtnUnlockEdit?.addEventListener('click', () => {
    cfForceEdit = true;
    renderMatrix();
  });
  cfinalEscenarioEntregable?.addEventListener('change', () => {
    renderCalificacionFinal();
    renderComparablesRatio();
  });
  cfinalTextoEntregable?.addEventListener('input', () => {
    cfinalDirty = true;
  });
  cfinalExpedienteFuente?.addEventListener('change', () => {
    if (afecAvaluoSel) {
      afecAvaluoSel.value = String(cfinalExpedienteFuente?.value || '');
      syncAfectacionFromAvaluo();
    }
    if (cfinalDirty) {
      renderCalificacionFinal();
      renderComparablesRatio();
      return;
    }
    renderCalificacionFinal();
    renderComparablesRatio();
  });
  cfinalValorInmueble?.addEventListener('input', () => {
    renderAfectacion();
    renderComparablesRatio();
  });
  afecAvaluoSel?.addEventListener('change', () => {
    if (cfinalExpedienteFuente) {
      cfinalExpedienteFuente.value = String(afecAvaluoSel.value || '');
    }
    syncAfectacionFromAvaluo();
    renderAfectacion();
    renderComparablesRatio();
  });
  // Compatibilidad historica. En el flujo V2 el valor urbano se persiste solo en servidor.
  const VR_INMUEBLE_LS_KEY = 'vc_avaluo_vr_inmueble_v1';
  const saveVrInmuebleToLocal = () => {
    if (!legacyNumeral9Enabled) return;
    if (!afecValorBase) return;
    try {
      const raw = String(afecValorBase.value || '').trim();
      if (raw === '') {
        localStorage.removeItem(VR_INMUEBLE_LS_KEY);
      } else {
        localStorage.setItem(VR_INMUEBLE_LS_KEY, raw);
      }
    } catch (e) {
      /* ignore */
    }
  };
  const loadVrInmuebleFromLocal = () => {
    if (!legacyNumeral9Enabled) return;
    if (!afecValorBase) return;
    try {
      const saved = localStorage.getItem(VR_INMUEBLE_LS_KEY);
      if (saved !== null && saved !== '' && !afecValorBase.value) {
        afecValorBase.value = saved;
      }
    } catch (e) {
      /* ignore */
    }
  };
  const syncCfinalValorInmuebleFrom9_2 = () => {
    if (!afecValorBase || !cfinalValorInmueble) return;
    const v = parseFlexibleNumber(afecValorBase.value || 0);
    if (v > 0) {
      cfinalValorInmueble.value = v.toLocaleString('es-CO', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    } else {
      cfinalValorInmueble.value = '';
      cfinalValorInmueble.placeholder = 'Vaya a 9.2 AFECTACION y digite el Vr. del inmueble (manual)';
    }
  };
  afecValorBase?.addEventListener('input', () => {
    syncCfinalValorInmuebleFrom9_2();
    renderAfectacion();
    renderComparablesRatio();
  });
  afecValorBase?.addEventListener('change', syncCfinalValorInmuebleFrom9_2);
  compModoDato?.addEventListener('change', () => {
    comparablesState.mode = String(compModoDato.value || 'pct').trim() === 'valor' ? 'valor' : 'pct';
    saveComparablesState();
    renderComparablesRatio();
  });
  compAddRow?.addEventListener('click', () => {
    normalizeComparablesState();
    comparablesState.rows.push(buildComparableRow(comparablesState.rows.length));
    saveComparablesState();
    renderComparablesRatio();
  });
  compDelRow?.addEventListener('click', () => {
    normalizeComparablesState();
    if (comparablesState.rows.length <= 1) return;
    comparablesState.rows.pop();
    saveComparablesState();
    renderComparablesRatio();
  });
  cfinalBtnRecargarBase?.addEventListener('click', () => {
    if (cfinalTextoEntregable) {
      cfinalBaseText = buildIntensityReportText() || String(cfinalBaseText || '');
      cfinalTextoEntregable.value = String(cfinalBaseText || '');
      cfinalDirty = false;
      setEntregableStatus('text-secondary', 'Texto base recargado desde Intensidad Afectacion.');
    }
  });
  cfinalBtnGuardar?.addEventListener('click', () => {
    const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
    const texto = String(cfinalTextoEntregable?.value || '').trim();
    if (!texto) {
      setEntregableStatus('text-danger', 'Debes diligenciar el texto del entregable antes de guardar.');
      return;
    }
    const payload = new URLSearchParams({
      afectacion: String(cfAfect?.value || ''),
      escenario_entrega: 'N',
      expediente_avaluo: String(cfinalExpedienteFuente?.value || ''),
      texto_entregable: texto,
      csrf_token: csrf
    });
    fetch(guardarEntregableUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
      },
      body: payload.toString()
    }).then(async (res) => {
      let data = {};
      try {
        data = await res.json();
      } catch (e) {}
      if (!res.ok || !data?.ok) {
        throw new Error(String(data?.mensaje || 'No se pudo guardar entregable.'));
      }
      const af = String(cfAfect?.value || '');
      entregableSeed[af] = {
        afectacion: af,
        escenario_entrega: 'N',
        expediente_avaluo: String(cfinalExpedienteFuente?.value || ''),
        texto_entregable: texto,
        savedAt: String(data?.savedAt || '')
      };
      setEntregableStatus('text-success', 'Entregable guardado: ' + String(data?.savedAt || ''));
      cfinalDirty = true;
    }).catch((err) => {
      setEntregableStatus('text-danger', String(err?.message || 'No se pudo guardar entregable.'));
    });
  });
  cfinalBtnExportWord?.addEventListener('click', () => {
    const texto = String(cfinalTextoEntregable?.value || '').trim();
    if (!texto) {
      setEntregableStatus('text-danger', 'No hay texto para exportar.');
      return;
    }
    const afect = String(cfAfect?.value || 'valoracion').trim() || 'valoracion';
    const escenarioDoc = 'N';
    const exp = String(cfinalExpedienteFuente?.value || 'sin-expediente').trim() || 'sin-expediente';
    const nombre = `${safeDownloadName(`entregable_${afect}_${escenarioDoc}_${exp}`)}.doc`;
    const cuerpoNarrativo = textReportToHtml(texto);
    const cuerpoTablas = buildReportTablesHtml();
    const html = `<!DOCTYPE html>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
  <meta charset="utf-8">
  <title>Entregable</title>
  <!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->
 <style>
    @page{size:A4 landscape;margin:1.2cm;}
    body{font-family:Calibri,Arial,sans-serif;font-size:10pt;line-height:1.35;color:#111;}
    p{margin:0 0 10pt 0;}
    h1{font-size:16pt;margin:0 0 14pt 0;}
    h2{font-size:12pt;margin:14pt 0 8pt 0;}
    table{width:100%;border-collapse:collapse;margin:0 0 12pt 0;table-layout:auto;}
    th,td{border:1px solid #666;padding:4px 5px;vertical-align:top;word-wrap:break-word;font-size:8.5pt;}
    th{background:#e9eef5;font-weight:700;text-align:left;}
  </style>
</head>
<body>
  <h1>Informe de Avalúo del Derecho de Posesión</h1>
  ${cuerpoNarrativo}
  ${cuerpoTablas}
</body></html>`;
    const blob = new Blob(['\ufeff', html], {
      type: 'application/msword;charset=utf-8'
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = nombre;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.setTimeout(() => URL.revokeObjectURL(url), 2000);
    setEntregableStatus('text-success', 'Borrador exportado a Word.');
  });
  [cfFecha, cfIntNombre, cfIntCc, cfIntCel, cfIntEmail].forEach(el => el?.addEventListener('input', saveCtx));
  [cfFecha, cfIntNombre, cfIntCc, cfIntCel, cfIntEmail].forEach(el => el?.addEventListener('change', saveCtx));
  document.getElementById('vc_peritos_json')?.addEventListener('change', renderAll);
  document.getElementById('vc_variables_por_afectacion_json')?.addEventListener('change', renderAll);
  cfViewMatrix?.addEventListener('click', () => setCfView('matrix'));
  cfViewResumen?.addEventListener('click', () => setCfView('resumen'));
  loadCtx();
  setCfView('matrix');
  hydrateEntregableDesdeSeed();
  renderAll();
  // Exponer renderAll en window para que openMain (IIFE de navegacion)
  // pueda invocarlo cuando el usuario salta a 7.2, 7.3 o 7.4 desde otra
  // pestana y el estado de los factores activos haya cambiado.
  window.vcRenderAll = renderAll;
  window.vcReplaceFactorCalificaciones = (newSavedSeed = {}) => {
    if (!newSavedSeed || typeof newSavedSeed !== 'object' || Object.keys(newSavedSeed).length === 0) {
      return;
    }
    store = {};
    savedResults = {};
    touchedPairsStore = {};
    clearInterviewerData();
    if (newSavedSeed && typeof newSavedSeed === 'object') {
      savedResults = Object.assign({}, newSavedSeed);
      Object.keys(newSavedSeed).forEach((k) => {
        const row = newSavedSeed[k];
        if (row && Array.isArray(row.matrix) && row.matrix.length) {
          store[k] = row.matrix;
        }
      });
    }
    saveStore();
    saveSavedResults();
    saveTouchedPairs();
    unlockEscenario();
    cfPhasesCompleted = [];
    try {
      localStorage.removeItem(cfPhaseCompletedKey);
    } catch (e) {}
    applyEscenarioLock();
    renderResumenPeritos();
    renderAll();
  };
  window.VC = window.VC || {};
  window.VC.activeVars = activeVars;
  window.VC.getAllVars = getAllVars;
  window.VC.getVarsMap = getVarsMap;
  window.VC.filterPeritosByEscenario = filterPeritosByEscenario;
  window.VC.getFactorContext = getFactorContext;
  window.VC.buildIdentity = buildIdentity;
  window.VC.cloneMatrix = cloneMatrix;
  window.VC.projectMatrixByIndexes = projectMatrixByIndexes;
  window.VC.getActiveVarIndexes = getActiveVarIndexes;
  window.VC.getThreshold = getThreshold;
  })();
</script>
<script>
  (function() {
    const RI = {
      1: 0,
      2: 0,
      3: 0.58,
      4: 0.90,
      5: 1.12,
      6: 1.24
    };
    const SAATY_OPTIONS = [{
        v: 9,
        t: '9 - Extremadamente mas importante'
      }, {
        v: 8,
        t: '8 - Muy, muy fuerte (intermedio)'
      }, {
        v: 7,
        t: '7 - Muy fuertemente mas importante'
      },
      {
        v: 6,
        t: '6 - Fuerte+ (intermedio)'
      }, {
        v: 5,
        t: '5 - Fuertemente mas importante'
      }, {
        v: 4,
        t: '4 - Moderada+ (intermedio)'
      },
      {
        v: 3,
        t: '3 - Moderadamente mas importante'
      }, {
        v: 2,
        t: '2 - Ligera preferencia (intermedio)'
      }, {
        v: 1,
        t: '1 - Igual importancia'
      },
      {
        v: 1 / 2,
        t: '1/2 - Levemente menos importante'
      }, {
        v: 1 / 3,
        t: '1/3 - Moderadamente menos importante'
      }, {
        v: 1 / 4,
        t: '1/4 - Moderada-fuerte (inversa)'
      },
      {
        v: 1 / 5,
        t: '1/5 - Fuertemente menos importante'
      }, {
        v: 1 / 6,
        t: '1/6 - Fuerte+ (inversa)'
      }, {
        v: 1 / 7,
        t: '1/7 - Muy fuertemente menos importante'
      },
      {
        v: 1 / 8,
        t: '1/8 - Muy, muy fuerte (inversa)'
      }, {
        v: 1 / 9,
        t: '1/9 - Extremadamente menos importante'
      }
    ];
    const esc = (v) => String(v ?? '').replace(/[&<>"]/g, s => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;'
    } [s]));
    const csfAfect = document.getElementById('csf_afectacion');
    const csfEsc = document.getElementById('csf_escenario');
    const csfPer = document.getElementById('csf_perito');
    const csfPadre = document.getElementById('csf_padre');
    const csfQuickPer = document.getElementById('csf_quick_perito');
    const csfQuickEsc = document.getElementById('csf_quick_escenario');
    const csfQuickFactor = document.getElementById('csf_quick_factor');
    const csfQuickMsg = document.getElementById('csf_quick_msg');
    const csfEstado = document.getElementById('csf_estado');
    const csfEstadoInline = document.getElementById('csf_estado_inline');
    const csfFactorHelpWrap = document.getElementById('csf_factor_help_wrap');
    const csfRutaEstado = document.getElementById('csf_ruta_estado');
    const csfProgressText = document.getElementById('csf_progress_text');
    const csfProgressBar = document.getElementById('csf_progress_bar');
    const csfMatrix = document.getElementById('csf_matrix_wrap');
    const csfMatrixStatus = document.getElementById('csf_matrix_status');
    const csfWeights = document.getElementById('csf_weights_wrap');
    const csfMetrics = document.getElementById('csf_metrics_wrap');
    const csfResumenPeritos = document.getElementById('csf_resumen_peritos');
    const csfPanelMatrix = document.getElementById('csf_panel_matrix');
    const csfPanelResumen = document.getElementById('csf_panel_resumen');
    const csfViewMatrix = document.getElementById('csf_view_matrix');
    const csfViewResumen = document.getElementById('csf_view_resumen');
    const csfSaveEstado = document.getElementById('csf_save_estado');
    const csfSaveEstadoInline = document.getElementById('csf_save_estado_inline');
    const btnReset = document.getElementById('csf_btn_reset_current');
    const btnSave = document.getElementById('csf_btn_save');
    const btnSaveNext = document.getElementById('csf_btn_save_next');
    const btnQuality = document.getElementById('csf_btn_quality');
    if (!csfAfect || !csfPer || !csfPadre) return;
    const syncCsfEstadoInline = () => {
      if (!csfEstado || !csfEstadoInline) return;
      const text = (csfEstado.textContent || '').trim();
      const sourceClass = String(csfEstado.className || '');
      const tone = sourceClass.includes('text-success') ? 'success' : (sourceClass.includes('text-danger') ? 'danger' : 'secondary');
      csfEstadoInline.className = `alert alert-${tone} py-2 px-3 mb-2 small`;
      csfEstadoInline.innerHTML = `<strong>Estado actual</strong> | ${esc(text || 'Selecciona perito, afectacion y factor padre.')}`;
    };
    if (csfEstado && csfEstadoInline && typeof MutationObserver !== 'undefined') {
      new MutationObserver(syncCsfEstadoInline).observe(csfEstado, {
        childList: true,
        characterData: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class']
      });
    }
    const syncCsfSaveInline = () => {
      if (!csfSaveEstado || !csfSaveEstadoInline) return;
      csfSaveEstadoInline.className = csfSaveEstado.className.replace('mb-2', 'mb-0');
      csfSaveEstadoInline.textContent = csfSaveEstado.textContent || '';
    };
    if (csfSaveEstado && csfSaveEstadoInline && typeof MutationObserver !== 'undefined') {
      new MutationObserver(syncCsfSaveInline).observe(csfSaveEstado, {
        childList: true,
        characterData: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class']
      });
    }
    const guardarSubfCalificacionUrl = <?= json_encode($guardarCalificacionSubfactoresUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const limpiarSubfCalificacionesUrl = <?= json_encode($limpiarCalificacionesSubfactoresUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const subfSavedSeedLocal = <?= jsonEncodeSafe($vcSubfCalifSaved ?? []) ?>;
    const storageKey = 'vc_csf_matrices_v1';
    let store = {};
    try {
      store = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
    } catch (e) {
      store = {};
    }
    const saveStore = () => {
      try {
        localStorage.setItem(storageKey, JSON.stringify(store));
      } catch (e) {}
    };
    const savedKey = 'vc_csf_saved_results_v1';
    let saved = {};
    try {
      saved = JSON.parse(localStorage.getItem(savedKey) || '{}') || {};
    } catch (e) {
      saved = {};
    }
    const saveSaved = () => {
      try {
        localStorage.setItem(savedKey, JSON.stringify(saved));
      } catch (e) {}
    };
    if (subfSavedSeedLocal && typeof subfSavedSeedLocal === 'object') {
      store = {};
      saved = Object.assign({}, subfSavedSeedLocal);
      Object.keys(subfSavedSeedLocal).forEach((k) => {
        const row = subfSavedSeedLocal[k];
        if (row && Array.isArray(row.matrix) && row.matrix.length) {
          store[k] = row.matrix;
        }
      });
      saveStore();
      saveSaved();
    }
    const getVarsMap = () => {
      try {
        return JSON.parse(document.getElementById('vc_variables_por_afectacion_json')?.value || '{}') || {};
      } catch (e) {
        return {};
      }
    };
    const normalizeSubfMap = (map) => {
      const out = {};
      Object.keys(map || {}).forEach((af) => {
        out[af] = (Array.isArray(map[af]) ? map[af] : []).map((r) => {
          const padre = String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim();
          return {
            ...r,
            codigo_variable_padre: padre,
            codigo_factor_padre: padre
          };
        });
      });
      return out;
    };
    const getSubfMap = () => {
      try {
        return normalizeSubfMap(JSON.parse(document.getElementById('vc_subfactores_por_afectacion_json')?.value || '{}') || {});
      } catch (e) {
        return {};
      }
    };
    const getPeritos = () => {
      try {
        return JSON.parse(document.getElementById('vc_peritos_json')?.value || '[]') || [];
      } catch (e) {
        return [];
      }
    };
    const filterPeritos = (rows, escn) => (Array.isArray(rows) ? rows : []).filter((p, idx) => String(p?.nombre_perito || ('Perito ' + (idx + 1))).trim() !== '');
    const peritoId = (p, i) => {
      const nombre = String(p?.nombre_perito || '').trim();
      const doc = String(p?.numero_documento || '').trim();
      return `${nombre}|${doc || 'sin-doc'}`;
    };
    const keyFor = () => `${csfAfect.value}__${csfEsc.value}__${csfPer.value}__${csfPadre.value}`;
    const escenarioLabel = (escn) => escn === 'PO' ? 'Poseedor' : (escn === 'N' ? 'Neutral' : 'Propietario');
    const escenarioHabilitado = (p, escn) => String(p?.nombre_perito || '').trim() !== '' || !!p;
    const setCsfView = (view) => {
      const v = view === 'resumen' ? 'resumen' : 'matrix';
      if (csfPanelMatrix) csfPanelMatrix.style.display = v === 'matrix' ? '' : 'none';
      if (csfPanelResumen) csfPanelResumen.style.display = v === 'resumen' ? '' : 'none';
      if (csfViewMatrix) {
        csfViewMatrix.classList.toggle('btn-primary', v === 'matrix');
        csfViewMatrix.classList.toggle('btn-outline-primary', v !== 'matrix');
      }
      if (csfViewResumen) {
        csfViewResumen.classList.toggle('btn-primary', v === 'resumen');
        csfViewResumen.classList.toggle('btn-outline-primary', v !== 'resumen');
      }
    };
    const syncQuick = () => {
      if (csfQuickEsc) csfQuickEsc.value = String(csfEsc.value || 'N');
      if (csfQuickPer) {
        csfQuickPer.innerHTML = csfPer.innerHTML;
        csfQuickPer.value = String(csfPer.value || '');
      }
      if (csfQuickFactor) {
        csfQuickFactor.value = String(csfPadre?.value || '').trim();
      }
      if (csfQuickMsg) {
        const escTxt = escenarioLabel(String(csfEsc.value || 'N'));
        const pTxt = csfPer.options[csfPer.selectedIndex]?.text || '';
        const padreTxt = String(csfPadre?.value || '').trim();
        csfQuickMsg.textContent = pTxt ? `Editando: ${pTxt} | ${escTxt}${padreTxt ? ' | ' + padreTxt : ''}` : '';
      }
    };
    const buildIdentity = (n) => Array.from({
      length: n
    }, (_, i) => Array.from({
      length: n
    }, (_, j) => i === j ? 1 : 1));
    const cloneMatrix = (A) => Array.isArray(A) ? A.map((row) => Array.isArray(row) ? row.map((v) => Number(v) || 1) : []) : [];
    const projectMatrixByIndexes = (A, indexes) => {
      if (!Array.isArray(A) || !Array.isArray(indexes) || !indexes.length) return null;
      const projected = indexes.map((oldI) => indexes.map((oldJ) => {
        const value = Number(A?.[oldI]?.[oldJ]);
        return Number.isFinite(value) && value > 0 ? value : 1;
      }));
      return projected.every((row) => Array.isArray(row) && row.length === indexes.length) ? projected : null;
    };
    const getAllSubfRows = (af, pad) => ((getSubfMap()[af] || [])
      .filter(r => String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim() === String(pad || '').trim())
      .sort((a, b) => Number(a?.orden_subfactor || 0) - Number(b?.orden_subfactor || 0)));
    const getActiveSubfIndexes = (af, pad) => {
      const all = getAllSubfRows(af, pad);
      const idxs = [];
      all.forEach((row, idx) => {
        if (String(row?.subfactor_activo || 'SI').toUpperCase() === 'SI') idxs.push(idx);
      });
      return idxs;
    };
    const getProjectedSubfactorMatrixLocal = (af, pad, A) => {
      const n = getSubfActivos().length;
      if (!Array.isArray(A)) return {
        matrix: buildIdentity(n),
        recalculated: false
      };
      if (A.length === n && A.every((row) => Array.isArray(row) && row.length === n)) {
        return {
          matrix: cloneMatrix(A),
          recalculated: false
        };
      }
      const projected = projectMatrixByIndexes(A, getActiveSubfIndexes(af, pad));
      if (projected && projected.length === n) {
        return {
          matrix: projected,
          recalculated: true
        };
      }
      return {
        matrix: buildIdentity(n),
        recalculated: false
      };
    };
    const subfactorTooltipLocal = (sf) => {
      const parts = [];
      const def = String(sf?.definicion_subfactor || '').trim();
      const alcance = String(sf?.alcance_incluye || sf?.alcance_subfactor || '').trim();
      const evidencia = String(sf?.evidencia_requerida || '').trim();
      if (def) parts.push(`Definicion: ${def}`);
      if (alcance) parts.push(`Alcance: ${alcance}`);
      if (evidencia) parts.push(`Evidencia: ${evidencia}`);
      return parts.join(' | ');
    };
    const getThreshold = (n) => n <= 2 ? 0 : (n === 3 ? 0.05 : (n === 4 ? 0.09 : 0.10));
    const fmtKey = (v) => {
      const n = Number(v);
      if (!Number.isFinite(n) || n <= 0) return '1';
      const d = [2, 3, 4, 5, 6, 7, 8, 9].find(x => Math.abs(n - (1 / x)) < 1e-8);
      if (d) return `1/${d}`;
      if (Math.abs(n - Math.round(n)) < 1e-8) return String(Math.round(n));
      return n.toFixed(4);
    };
    const keyToVal = (k) => {
      if (String(k).includes('/')) {
        const p = String(k).split('/');
        const d = Number(p[1] || 1);
        return d > 0 ? 1 / d : 1;
      }
      const n = Number(k);
      return Number.isFinite(n) && n > 0 ? n : 1;
    };
    const compute = (A) => {
      const n = A.length;
      if (!n) return null;
      const geometricRows = A.map((row) => {
        const logSum = row.reduce((sum, value) => sum + Math.log(Math.max(Number(value) || 0, 1e-12)), 0);
        return Math.exp(logSum / n);
      });
      const geometricTotal = geometricRows.reduce((sum, value) => sum + value, 0) || 1;
      const weights = geometricRows.map((value) => value / geometricTotal);
      const colSums = Array(n).fill(0);
      for (let j = 0; j < n; j++)
        for (let i = 0; i < n; i++) colSums[j] += A[i][j];
      const normMatrix = A.map((row) => row.map((aij, j) => colSums[j] ? (aij / colSums[j]) : 0));
      const rowSums = normMatrix.map((row) => row.reduce((s, v) => s + v, 0));
      const Aw = A.map(r => r.reduce((x, aij, j) => x + aij * weights[j], 0));
      const ls = Aw.map((v, i) => weights[i] !== 0 ? v / weights[i] : 0);
      const lm = ls.reduce((p, c) => p + c, 0) / n;
      const ci = n <= 2 ? 0 : Math.max(0, (lm - n) / (n - 1));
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
      const ri = RICustom[n] ?? 0;
      const cr = ri === 0 ? 0 : ci / ri;
      return {
        n,
        w: weights,
        wIter: weights,
        colSums,
        normMatrix,
        rowSums,
        Aw,
        lambdas: ls,
        lambdaMax: lm,
        ci,
        ri,
        cr,
        sumW: weights.reduce((p, c) => p + c, 0)
      };
    };
    const loadPeritos = (preferredId = '') => {
      const ps = filterPeritos(getPeritos(), String(csfEsc?.value || 'N'));
      const prev = String(preferredId || csfPer.value || '');
      csfPer.innerHTML = ps.map((p, i) => `<option value="${esc(peritoId(p,i))}">${esc(String(p?.nombre_perito||('Perito '+(i+1))))}</option>`).join('');
      if (prev && ps.some((p, i) => peritoId(p, i) === prev)) csfPer.value = prev;
      else if (ps.length) csfPer.value = peritoId(ps[0], 0);
      else csfPer.value = '';
      syncQuick();
    };
    const padreSort = (a, b) => {
      const aa = String(a || '').trim().toUpperCase();
      const bb = String(b || '').trim().toUpperCase();
      const na = Number((aa.match(/^F(\d+)$/) || [])[1] || 9999);
      const nb = Number((bb.match(/^F(\d+)$/) || [])[1] || 9999);
      if (Number.isFinite(na) && Number.isFinite(nb) && na !== nb) return na - nb;
      return aa.localeCompare(bb, 'es');
    };
    const loadPadres = () => {
      const af = String(csfAfect.value || '');
      const prev = String(csfPadre.value || '');
      const rows = (getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI');
      const ordenFactores = (window.VC && typeof window.VC.activeVars === 'function') ?
        window.VC.activeVars(af).map(v => String(v?.codigo_variable || '').trim()).filter(Boolean) : [];
      const cuentaPorPadre = {};
      rows.forEach((r) => {
        const p = String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim();
        if (!p) return;
        cuentaPorPadre[p] = (cuentaPorPadre[p] || 0) + 1;
      });
      const encontrados = [...new Set(rows.map(r => String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim()).filter(Boolean))];
      const padresBase = ordenFactores.length ?
        ordenFactores.filter(c => encontrados.includes(c)) :
        encontrados.sort(padreSort);
      const padres = padresBase.filter((p) => Number(cuentaPorPadre[p] || 0) >= 2);
      const primerConMatriz = padres.find((p) => Number(cuentaPorPadre[p] || 0) >= 2) || '';
      csfPadre.innerHTML = padres.map(p => `<option value="${esc(p)}">${esc(p)}</option>`).join('');
      if (prev && padres.includes(prev) && Number(cuentaPorPadre[prev] || 0) >= 2) csfPadre.value = prev;
      else if (primerConMatriz) csfPadre.value = primerConMatriz;
      else if (padres.length) csfPadre.value = padres[0];
      else csfPadre.value = '';
    };
    const getSubfActivos = () => {
      const af = String(csfAfect.value || '');
      const p = String(csfPadre.value || '');
      return (getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || r?.codigo_factor_padre || '') === p);
    };
    const getPadresActivos = (af) => {
      const rows = [...new Set(((getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI').map(r => String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim()).filter(Boolean)))];
      const ordenFactores = (window.VC && typeof window.VC.activeVars === 'function') ?
        window.VC.activeVars(af).map(v => String(v?.codigo_variable || '').trim()).filter(Boolean) : [];
      if (ordenFactores.length) {
        return ordenFactores.filter(c => {
          if (!rows.includes(c)) return false;
          const count = (getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim() === c).length;
          return count >= 2;
        });
      }
      return rows.filter(c => {
        const count = (getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim() === c).length;
        return count >= 2;
      }).sort(padreSort);
    };
    const buildCombos = () => {
      const af = String(csfAfect.value || '');
      const padres = getPadresActivos(af);
      const combos = [];
      const rows = getPeritos();
      rows.forEach((p, ix) => {
        const pid = peritoId(p, ix);
        const escenarios = [];
        ['N'].forEach((escn) => {
          if (escenarioHabilitado(p, escn)) escenarios.push(escn);
        });
        escenarios.forEach((escn) => {
          padres.forEach((pad) => combos.push({
            escn,
            pid,
            pad,
            nombre: String(p?.nombre_perito || ('Perito ' + (ix + 1)))
          }));
        });
      });
      return combos;
    };
    const updateCsfRuta = () => {
      const af = String(csfAfect.value || '');
      const combos = buildCombos();
      let done = 0;
      const grouped = new Map();
      combos.forEach(c => {
        const k = `${af}__${c.escn}__${c.pid}__${c.pad}`;
        const ok = !!saved[k];
        if (ok) done += 1;
        if (!grouped.has(c.pid)) {
          grouped.set(c.pid, {
            nombre: c.nombre,
            escenarios: {
              P: [],
              PO: [],
              N: []
            }
          });
        }
        grouped.get(c.pid).escenarios[c.escn].push({
          pad: c.pad,
          ok
        });
      });
      const groupsHtml = [...grouped.values()].map(g => {
        const renderEsc = (escn, label) => {
          const rows = g.escenarios[escn] || [];
          if (!rows.length) return '';
          const chips = rows.map(item => `<span class="badge ${item.ok?'text-bg-success':'text-bg-warning'}">${esc(item.pad)}: ${item.ok?'Completo':'Pendiente'}</span>`).join(' ');
          return `<div class="small"><strong>${label}:</strong> ${chips}</div>`;
        };
        return `<div class="border rounded-2 px-2 py-2 mb-2">
        <div class="small fw-semibold mb-1">${esc(g.nombre)}</div>
        ${renderEsc('P','Propietario')}
        ${renderEsc('PO','Poseedor')}
        ${renderEsc('N','Neutral')}
      </div>`;
      }).join('');
      if (csfRutaEstado) {
        csfRutaEstado.className = 'small mb-2 ' + (done === combos.length && combos.length > 0 ? 'text-success' : 'text-secondary');
        csfRutaEstado.innerHTML = `<div class="mb-2"><strong>Ruta subfactores</strong> | Avance: ${done}/${Math.max(combos.length,1)} combinaciones.</div>${groupsHtml || '<div class="small text-secondary">No hay peritos o subfactores activos para mostrar ruta.</div>'}`;
      }
      if (csfProgressText) {
        csfProgressText.textContent = `Guardadas ${done}/${Math.max(combos.length,1)} combinaciones`;
        csfProgressText.className = 'small mb-1 ' + (done === combos.length && combos.length > 0 ? 'text-success' : 'text-secondary');
      }
      if (csfProgressBar) {
        const pct = combos.length > 0 ? Math.round((done / combos.length) * 100) : 0;
        csfProgressBar.style.width = `${pct}%`;
        csfProgressBar.setAttribute('aria-valuenow', String(pct));
        csfProgressBar.className = 'progress-bar ' + (pct === 100 ? 'bg-success' : (pct >= 50 ? 'bg-info' : 'bg-warning'));
      }
    };
    const renderCsfResumen = () => {
      if (!csfResumenPeritos) return;
      const af = String(csfAfect.value || '');
      const rows = getPeritos();
      const escenarios = ['N'];
      const data = rows.map((p, ix) => {
        let total = 0,
          done = 0;
        const pid = peritoId(p, ix);
        escenarios.forEach((escn) => {
          const habilitado = escenarioHabilitado(p, escn);
          if (!habilitado) return;
          getPadresActivos(af).forEach((pad) => {
            total += 1;
            const k = `${af}__${escn}__${pid}__${pad}`;
            if (saved[k]) done += 1;
          });
        });
        const pct = total > 0 ? Math.round((done / total) * 100) : 0;
        return `<tr><td>${esc(String(p?.nombre_perito||('Perito '+(ix+1))))}</td><td>${done}/${Math.max(total,1)}</td><td>${pct}%</td><td><span class="badge ${pct===100?'text-bg-success':'text-bg-warning'}">${pct===100?'Completo':'Pendiente'}</span></td></tr>`;
      }).join('');
      csfResumenPeritos.innerHTML = `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Perito</th><th>Guardadas</th><th>Avance</th><th>Estado</th></tr></thead><tbody>${data}</tbody></table>`;
    };
    const render = () => {
      const vars = getSubfActivos();
      const n = vars.length;
      const clearCsfOutputs = (msg = '') => {
        if (csfWeights) csfWeights.innerHTML = msg ? `<div class="small text-secondary">${msg}</div>` : '<div class="small text-secondary">Sin pesos calculados.</div>';
        if (csfMetrics) csfMetrics.innerHTML = msg ? `<div class="small text-secondary">${msg}</div>` : '<div class="small text-secondary">Sin indicadores calculados.</div>';
      };
      if (!csfPer.value) {
        csfEstado.className = 'small mb-2 text-danger';
        csfEstado.textContent = 'No hay peritos habilitados para el escenario seleccionado.';
        if (csfMatrixStatus) csfMatrixStatus.textContent = 'Sin perito seleccionado';
        if (csfFactorHelpWrap) csfFactorHelpWrap.innerHTML = '';
        csfMatrix.innerHTML = '<div class="alert alert-warning border mb-0"><i class="bi bi-exclamation-triangle-fill"></i> Selecciona un perito habilitado para construir la matriz AHP de subfactores.</div>';
        clearCsfOutputs('Selecciona un perito para calcular los pesos.');
        updateCsfRuta();
        renderCsfResumen();
        syncQuick();
        return;
      }
      if (n < 2) {
        const totalPadre = (getSubfMap()[String(csfAfect.value || '')] || []).filter(r => String(r?.codigo_variable_padre || r?.codigo_factor_padre || '').trim() === String(csfPadre.value || '').trim()).length;
        csfEstado.className = 'small mb-2 text-danger';
        csfEstado.textContent = `Se requieren al menos 2 subfactores activos para la variable padre seleccionada. Actual: ${n} activo(s) de ${totalPadre}.`;
        if (csfMatrixStatus) csfMatrixStatus.textContent = 'Matriz no disponible';
        if (csfFactorHelpWrap) csfFactorHelpWrap.innerHTML = '';
        csfMatrix.innerHTML = `<div class="alert alert-warning border mb-0"><i class="bi bi-exclamation-triangle-fill"></i> No se puede construir la matriz AHP para <strong>${esc(String(csfPadre.value||''))}</strong>. Activa o crea minimo 2 subfactores en 8.1 para este factor padre.</div>`;
        clearCsfOutputs('Activa o crea minimo 2 subfactores para calcular pesos e indicadores.');
        updateCsfRuta();
        renderCsfResumen();
        return;
      }
      const padres = (window.VC && typeof window.VC.activeVars === 'function') ? window.VC.activeVars(String(csfAfect.value || '')) : [];
      const factorPadre = padres.find((v) => String(v?.codigo_variable || '').trim() === String(csfPadre.value || '').trim()) || null;
      if (csfFactorHelpWrap) csfFactorHelpWrap.innerHTML = (typeof window.buildSubfactorGuideHtml === 'function') ? window.buildSubfactorGuideHtml(factorPadre, vars) : '';
      const k = keyFor();
      const projMeta = getProjectedSubfactorMatrixLocal(String(csfAfect.value || ''), String(csfPadre.value || ''), Array.isArray(store[k]) ? store[k] : null);
      let A = projMeta.matrix;
      if (A.length !== n) A = buildIdentity(n);
      for (let i = 0; i < n; i++) {
        if (!Array.isArray(A[i]) || A[i].length !== n) A = buildIdentity(n);
      }
      const head = `<tr><th style="min-width:240px">Subfactor</th>${vars.map((v,i)=>`<th title="${esc(String(v.nombre_subfactor||''))}">${esc(String(v.codigo_subfactor||('S'+(i+1))))}</th>`).join('')}</tr>`;
      const body = vars.map((v, i) => {
        const tip = subfactorTooltipLocal(v);
        const cells = vars.map((_, j) => {
          if (i === j) return '<td class="text-center fw-bold">1</td>';
          if (i < j) {
            const selected = fmtKey(A[i][j]);
            const opts = SAATY_OPTIONS.map(o => `<option value="${fmtKey(o.v)}" ${fmtKey(o.v)===selected?'selected':''}>${esc(o.t)}</option>`).join('');
            return `<td><select class="form-select form-select-sm csf-cell" data-i="${i}" data-j="${j}">${opts}</select></td>`;
          }
          return `<td class="text-center fw-semibold">${Number(A[i][j]).toFixed(4)}</td>`;
        }).join('');
        return `<tr><td><span ${tip?`data-bs-toggle="tooltip" data-bs-placement="top" title="${esc(tip)}"`:''}><strong>${esc(String(v.codigo_subfactor||('S'+(i+1))))}</strong> - ${esc(String(v.nombre_subfactor||''))}</span></td>${cells}</tr>`;
      }).join('');
      csfMatrix.innerHTML = `<table class="table table-sm table-bordered align-middle"><thead>${head}</thead><tbody>${body}</tbody></table>`;
      if (typeof wireBootstrapTooltips === 'function') wireBootstrapTooltips(csfMatrix);
      csfMatrix.querySelectorAll('.csf-cell').forEach(el => el.addEventListener('input', () => {
        const i = Number(el.getAttribute('data-i') || 0),
          j = Number(el.getAttribute('data-j') || 0);
        const val = keyToVal(el.value);
        A[i][j] = val;
        A[j][i] = 1 / val;
        store[k] = A;
        saveStore();
        if (typeof markSubfPairTouched === 'function') markSubfPairTouched(keyFor(), i, j);
        render();
      }));
      const r = compute(A);
      if (!r) return;
      const th = getThreshold(r.n);
      const ok = r.cr <= th + 1e-12;
      if (btnSaveNext) btnSaveNext.disabled = !ok;
      const alreadySaved = !!saved[keyFor()];
      csfEstado.textContent = `Variable padre: ${csfPadre.value} | Matriz ${r.n}x${r.n}${projMeta.recalculated?' | recalculado':''} | CR=${r.cr.toFixed(4)} | ${ok?'Cumple':'No cumple'}`;
      csfEstado.className = ok ? 'small mb-2 text-success' : 'small mb-2 text-danger';
      if (csfMatrixStatus) csfMatrixStatus.textContent = alreadySaved ? 'Combinacion guardada. Puedes ajustar y guardar de nuevo.' : 'Edita la matriz y guarda la combinacion.';
      csfWeights.innerHTML = `<table class="table table-sm table-bordered mb-0"><thead><tr><th>Subfactor</th><th>Codigo</th><th>Peso AHP</th><th>Estado</th></tr></thead><tbody>${vars.map((v,i)=>`<tr><td>${esc(String(v.nombre_subfactor||('Subfactor '+(i+1))))}</td><td><span class="badge text-bg-primary">${esc(String(v.codigo_subfactor||('S'+(i+1))))}</span></td><td><strong>${((r.w[i]||0)*100).toFixed(4)}%</strong></td><td><span class="badge text-bg-success">Calculado</span></td></tr>`).join('')}<tr class="table-light"><td><strong>Suma pesos</strong></td><td>&Sigma;w</td><td><strong>${(r.sumW*100).toFixed(4)}%</strong></td><td>${Math.abs(r.sumW-1)<=0.01?'<span class="badge text-bg-success">Cumple</span>':'<span class="badge text-bg-danger">No cumple</span>'}</td></tr></tbody></table>`;
      csfMetrics.innerHTML = `<table class="table table-sm table-bordered"><thead><tr><th>Indicador</th><th>Valor</th><th>Estado</th></tr></thead><tbody><tr><td>&lambda;max</td><td>${r.lambdaMax.toFixed(6)}</td><td><span class="badge text-bg-secondary">Informativo</span></td></tr><tr><td>CI</td><td>${r.ci.toFixed(6)}</td><td><span class="badge ${r.ci>=0?'text-bg-success':'text-bg-danger'}">${r.ci>=0?'Cumple':'No cumple'}</span></td></tr><tr><td>RI</td><td>${r.ri.toFixed(6)}</td><td><span class="badge text-bg-secondary">Referencia</span></td></tr><tr class="${ok?'table-success':'table-danger'}"><td><strong>CR</strong></td><td><strong>${r.cr.toFixed(6)}</strong></td><td><span class="badge ${ok?'text-bg-success':'text-bg-danger'}">${ok?'Cumple':'No cumple'}</span></td></tr></tbody></table>`;
      if (csfSaveEstado) {
        if (alreadySaved) {
          csfSaveEstado.className = 'small mb-2 text-warning';
          csfSaveEstado.textContent = 'El perito ya ha calificado este subfactor. Si cambias valores, guarda de nuevo para sobrescribir.';
        } else {
          csfSaveEstado.className = 'small mb-2 text-secondary';
          csfSaveEstado.textContent = 'Combinacion aun no guardada.';
        }
      }
      updateCsfRuta();
      renderCsfResumen();
    };
    btnQuality?.addEventListener('click', () => {
      const weightsHtml = csfWeights?.innerHTML || '<div class="small text-secondary">Sin resultados calculados.</div>';
      const metricsHtml = csfMetrics?.innerHTML || '<div class="small text-secondary">Sin indicadores calculados.</div>';
      let modal = document.getElementById('csf_modal_calidad');
      if (!modal) {
        modal = document.createElement('div');
        modal.id = 'csf_modal_calidad';
        modal.className = 'modal fade cf-quality-modal';
        modal.tabIndex = -1;
        modal.innerHTML = `<div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-activity"></i> Control de calidad de subfactores</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <div class="cf-quality-grid">
              <div class="cf-quality-card"><div class="cf-section-title">Resultado por subfactor</div><div id="csf_quality_weights"></div></div>
              <div class="cf-quality-card"><div class="cf-section-title">Indicadores de consistencia</div><div id="csf_quality_metrics"></div></div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
          </div>
        </div>
      </div>`;
        document.body.appendChild(modal);
      }
      const qw = modal.querySelector('#csf_quality_weights');
      const qm = modal.querySelector('#csf_quality_metrics');
      if (qw) qw.innerHTML = weightsHtml;
      if (qm) qm.innerHTML = metricsHtml;
      if (window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show();
      else modal.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    });
    btnReset?.addEventListener('click', async () => {
      const af = String(csfAfect.value || '');
      const escn = String(csfEsc.value || 'N');
      const pid = String(csfPer.value || '');
      if (!pid) return;
      const pads = getPadresActivos(af);
      if (!pads.length) return;
      const escTxt = escenarioLabel(escn);
      const peritoTxt = csfPer.options[csfPer.selectedIndex]?.text || pid;
      const ok = await vcConfirmModern({
        title: 'Limpiar subfactores',
        message: `Se limpiaran todas las matrices de subfactores de ${peritoTxt} en ${escTxt}.`,
        confirmText: 'Limpiar matrices',
        variant: 'danger'
      });
      if (!ok) return;
      pads.forEach((pad) => {
        const k = `${af}__${escn}__${pid}__${pad}`;
        const vars = (getSubfMap()[af] || []).filter(r => String(r?.subfactor_activo || 'SI').toUpperCase() === 'SI' && String(r?.codigo_variable_padre || r?.codigo_factor_padre || '') === pad);
        const n = vars.length;
        if (n >= 2) {
          store[k] = buildIdentity(n);
        } else {
          delete store[k];
        }
        delete saved[k];
      });
      saveStore();
      saveSaved();
      csfSaveEstado.className = 'small mb-2 text-secondary';
      csfSaveEstado.textContent = `Se limpiaron las calificaciones de subfactores de ${peritoTxt} en ${escTxt}.`;
      syncQuick();
      updateCsfRuta();
      renderCsfResumen();
      render();
    });
    const persistCurrentResult = async (askOverwrite) => {
      const n = getSubfActivos().length;
      const k = keyFor();
      const A = Array.isArray(store[k]) ? store[k] : buildIdentity(n);
      const r = compute(A);
      if (saved[k] && askOverwrite) {
        const go = await vcConfirmModern({
          title: 'Sobrescribir subfactor',
          message: 'Este subfactor ya estaba guardado para este perito/escenario. Si continuas, se reemplazara con la version actual.',
          confirmText: 'Sobrescribir',
          variant: 'warning'
        });
        if (!go) return false;
      }
      const peritoTxt = csfPer.options[csfPer.selectedIndex]?.text || String(csfPer.value || '');
      const csrf = String(document.querySelector('input[name="csrf_token"]')?.value || '');
      csfSaveEstado.className = 'small mt-2 text-warning';
      csfSaveEstado.textContent = 'Guardando matriz de subfactores en servidor...';
      const payload = new URLSearchParams({
        vc_avaluo_referencia_actual: String(document.getElementById('vc_sf_avaluo_referencia_actual')?.value || document.getElementById('vc_avaluo_referencia_actual')?.value || ''),
        afectacion: String(csfAfect.value || ''),
        escenario: String(csfEsc.value || 'N'),
        perito_id: String(csfPer.value || ''),
        perito_nombre: String(peritoTxt || ''),
        factor_padre: String(csfPadre.value || ''),
        matrix_json: JSON.stringify(A),
        metrics_json: JSON.stringify(r || {}),
        csrf_token: csrf
      });
      let savedAt = new Date().toLocaleString('es-CO');
      try {
        const resp = await fetch(guardarSubfCalificacionUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'Accept': 'application/json'
          },
          body: payload.toString(),
          credentials: 'same-origin'
        });
        const data = await resp.json().catch(() => ({}));
        if (!resp.ok || !data?.ok) {
          throw new Error(String(data?.mensaje || 'No fue posible guardar la matriz de subfactores.'));
        }
        savedAt = String(data?.savedAt || savedAt);
      } catch (err) {
        csfSaveEstado.className = 'small mt-2 text-danger';
        csfSaveEstado.textContent = String(err?.message || 'Error guardando matriz de subfactores.');
        return false;
      }
      saved[k] = {
        savedAt,
        metrics: r || null,
        matrix: A,
        afectacion: String(csfAfect.value || ''),
        escenario: String(csfEsc.value || 'N'),
        perito_id: String(csfPer.value || ''),
        perito_nombre: String(peritoTxt || ''),
        factor_padre: String(csfPadre.value || '')
      };
      saveSaved();
      const factorTxt = String(csfPadre.value || '');
      updateCsfRuta();
      renderCsfResumen();
      render();
      csfSaveEstado.className = 'small mt-2 text-success';
      csfSaveEstado.innerHTML = `<i class="bi bi-check-circle-fill"></i> Guardado correctamente: ${esc(peritoTxt)} | Factor <strong>${esc(factorTxt)}</strong>` + (r ? ` | CR=${r.cr.toFixed(4)}` : '') + '.';
      return true;
    };
    btnSave?.addEventListener('click', async () => {
      await persistCurrentResult(true);
    });
    btnSaveNext?.addEventListener('click', async () => {
      if (btnSaveNext.disabled) return;
      const savedOk = await persistCurrentResult(true);
      if (!savedOk) return;
      const af = String(csfAfect.value || '');
      const combos = buildCombos();
      if (!combos.length) {
        return;
      }
      const curEsc = String(csfEsc?.value || 'N');
      const curPid = String(csfPer?.value || '');
      const curPad = String(csfPadre?.value || '');
      const curKey = `${curEsc}__${curPid}__${curPad}`;
      let start = combos.findIndex(c => `${c.escn}__${c.pid}__${c.pad}` === curKey);
      if (start < 0) start = 0;
      let next = null;
      for (let step = 1; step <= combos.length; step += 1) {
        const cand = combos[(start + step) % combos.length];
        const k = `${af}__${cand.escn}__${cand.pid}__${cand.pad}`;
        if (!saved[k]) {
          next = cand;
          break;
        }
      }
      if (!next) {
        csfSaveEstado.className = 'small mt-2 text-success';
        csfSaveEstado.innerHTML = '<i class="bi bi-check-circle-fill"></i> Subfactores: todas las combinaciones quedaron guardadas. Puedes continuar con el resumen.';
        syncQuick();
        return;
      }
      csfEsc.value = next.escn;
      loadPeritos();
      csfPer.value = next.pid;
      loadPadres();
      csfPadre.value = next.pad;
      syncQuick();
      render();
      csfSaveEstado.className = 'small mt-2 text-secondary';
      csfSaveEstado.innerHTML = `<i class="bi bi-check-circle-fill text-success"></i> Guardado correctamente. Ahora estas calificando con <strong>${esc(csfPer.options[csfPer.selectedIndex]?.text||next.pid)}</strong>, factor <strong>${esc(next.pad)}</strong>, escenario <strong>${esc(escenarioLabel(next.escn))}</strong>.`;
    });
    csfAfect.addEventListener('change', () => {
      loadPadres();
      render();
    });
    csfEsc.addEventListener('change', () => {
      loadPeritos();
      render();
    });
    csfPer.addEventListener('change', () => {
      syncQuick();
      render();
    });
    csfPadre.addEventListener('change', render);
    csfQuickEsc?.addEventListener('change', () => {
      csfEsc.value = 'N';
      loadPeritos();
      render();
    });
    csfQuickPer?.addEventListener('change', () => {
      csfPer.value = String(csfQuickPer.value || '');
      syncQuick();
      render();
    });
    document.getElementById('vc_subfactores_por_afectacion_json')?.addEventListener('change', () => {
      loadPadres();
      syncQuick();
      render();
    });
    document.getElementById('vc_variables_por_afectacion_json')?.addEventListener('change', () => {
      loadPadres();
      syncQuick();
      render();
    });
    csfViewMatrix?.addEventListener('click', () => setCsfView('matrix'));
    csfViewResumen?.addEventListener('click', () => setCsfView('resumen'));
    const afects = Object.keys(getVarsMap());
    csfAfect.innerHTML = afects.map(a => `<option value="${esc(a)}">${esc(a)}</option>`).join('');
    if (!csfAfect.value && afects.length) csfAfect.value = afects[0];
    const applyFactorContext = (ctx = {}) => {
      const afect = String(ctx?.afectacion || '');
      const escenario = String(ctx?.escenario || 'N').toUpperCase();
      const perito = String(ctx?.peritoId || '');
      if (afect && [...csfAfect.options].some(o => String(o.value) === afect)) {
        csfAfect.value = afect;
      }
      csfEsc.value = 'N';
      loadPeritos(perito);
      loadPadres();
      syncQuick();
      render();
    };
    window.vcSyncSubfactorContextFromFactors = () => {
      const ctx = (window.VC && typeof window.VC.getFactorContext === 'function') ?
        window.VC.getFactorContext() :
        (window.VC?.factorContext || {});
      applyFactorContext(ctx);
    };
    document.addEventListener('vc:factor-context-changed', (ev) => {
      applyFactorContext(ev.detail || {});
    });
    window.vcReplaceSubfactorCalificaciones = (newSavedSeed = {}) => {
      if (!newSavedSeed || typeof newSavedSeed !== 'object' || Object.keys(newSavedSeed).length === 0) {
        return;
      }
      store = {};
      saved = {};
      if (newSavedSeed && typeof newSavedSeed === 'object') {
        saved = Object.assign({}, newSavedSeed);
        Object.keys(newSavedSeed).forEach((k) => {
          const row = newSavedSeed[k];
          if (row && Array.isArray(row.matrix) && row.matrix.length) {
            store[k] = row.matrix;
          }
        });
      }
      saveStore();
      saveSaved();
      loadPadres();
      syncQuick();
      updateCsfRuta();
      renderCsfResumen();
      render();
    };
    loadPeritos();
    loadPadres();
    syncQuick();
    setCsfView('matrix');
    window.vcSyncSubfactorContextFromFactors();
  })();
</script>
