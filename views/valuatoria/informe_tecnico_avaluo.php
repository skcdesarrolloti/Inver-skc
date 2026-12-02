<?php
$tituloVista = trim((string)($titulo ?? html_entity_decode('Valoraci&oacute;n por M&eacute;todo de Mercado', ENT_QUOTES, 'UTF-8')));
$tabPrincipal = trim((string)($_GET['tab'] ?? 'definicion'));
if (!in_array($tabPrincipal, ['definicion', 'muestras'], true)) {
    $tabPrincipal = 'definicion';
}
$subtabMuestras = trim((string)($_GET['subtab'] ?? 'formulas'));
if (!in_array($subtabMuestras, ['formulas', 'comparables', 'resumen'], true)) {
    $subtabMuestras = 'formulas';
}

$urlBase = function_exists('ruta_url') ? ruta_url('valuatoria-informe-tecnico-avaluo') : 'index.php?ruta=valuatoria-informe-tecnico-avaluo';
$urlTab = static function (string $tab, ?string $subtab = null) use ($urlBase): string {
    $params = ['tab' => $tab];
    if ($subtab !== null) {
        $params['subtab'] = $subtab;
    }

    return $urlBase . (str_contains($urlBase, '?') ? '&' : '?') . http_build_query($params);
};

$bloquesMuestras = [
    'formulas' => [
        'numero' => '1',
        'titulo' => 'Definicion de las Formulas',
        'descripcion' => 'Organiza los criterios base, la estructura metodologica y la lectura del expediente antes del analisis puntual.',
        'href' => function_exists('ruta_url') ? ruta_url('valuatoria-avaluos-urbanos') : 'index.php?ruta=valuatoria-avaluos-urbanos',
        'accion' => 'Abrir formulas',
        'icono' => 'bi-buildings',
    ],
    'comparables' => [
        'numero' => '2',
        'titulo' => 'Analisis de los Comparables',
        'descripcion' => 'Sirve para revisar la muestra, capturar comparables y mantener continuidad con el comportamiento del mercado.',
        'href' => function_exists('ruta_url') ? ruta_url('valuatoria-avaluo-posesion') : 'index.php?ruta=valuatoria-avaluo-posesion',
        'accion' => 'Abrir analisis',
        'icono' => 'bi-house-check',
    ],
    'resumen' => [
        'numero' => '3',
        'titulo' => 'Resumen de las Muestras',
        'descripcion' => 'Consolida la lectura final de la muestra para soportar la conclusion y dejar trazabilidad del proceso.',
        'href' => function_exists('ruta_url') ? ruta_url('valuatoria-modelos-multicriterio-critic') : 'index.php?ruta=valuatoria-modelos-multicriterio-critic',
        'accion' => 'Abrir resumen',
        'icono' => 'bi-diagram-3',
    ],
];
?>

<section class="container-fluid px-0 itav-shell">
    <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
        <div>
            <p class="text-uppercase small fw-semibold mb-2 text-primary">Gestion Valuatoria</p>
            <h1 class="h3 mb-2"><?= e($tituloVista) ?></h1>
            <p class="text-secondary mb-0">Este modulo ordena el flujo del informe tecnico y conserva intactos los desarrollos internos que ya existen.</p>
        </div>
        <div class="itav-badge">Continuidad del proceso valuatorio</div>
    </div>

    <div class="itav-panel mb-4">
        <div class="itav-tabs" role="tablist" aria-label="Etapas principales del informe">
            <a class="itav-tab <?= $tabPrincipal === 'definicion' ? 'is-active' : '' ?>" href="<?= e($urlTab('definicion')) ?>">
                <span class="itav-tab-number">1</span>
                <span>Base documental y sujeto</span>
            </a>
            <a class="itav-tab <?= $tabPrincipal === 'muestras' ? 'is-active' : '' ?>" href="<?= e($urlTab('muestras', $subtabMuestras)) ?>">
                <span class="itav-tab-number">2</span>
                <span>Analisis de las Muestras</span>
            </a>
        </div>

        <?php if ($tabPrincipal === 'definicion'): ?>
            <div class="itav-stage">
                <article class="itav-card">
                    <div class="itav-card-icon"><i class="bi bi-diagram-2"></i></div>
                    <h2 class="h5 mb-2">1. Base documental y sujeto de referencia</h2>
                    <p class="text-secondary mb-3">Aqui se mantiene la estructura que ya construiste: expediente valuatorio, identificacion del sujeto y base de comparables con sus subpestanas propias.</p>
                    <div class="itav-mini-list">
                        <span>Expediente valuatorio</span>
                        <span>Base del sujeto</span>
                        <span>Base de comparables</span>
                    </div>
                    <a class="btn btn-primary mt-3" href="<?= e(function_exists('ruta_url') ? ruta_url('valuatoria-definicion-sujeto-comparables') : 'index.php?ruta=valuatoria-definicion-sujeto-comparables') ?>">Abrir modulo</a>
                </article>
            </div>
        <?php else: ?>
            <div class="itav-stage">
                <div class="itav-subtabs" role="tablist" aria-label="Subetapas del analisis de las muestras">
                    <?php foreach ($bloquesMuestras as $clave => $bloque): ?>
                        <a class="itav-subtab <?= $subtabMuestras === $clave ? 'is-active' : '' ?>" href="<?= e($urlTab('muestras', $clave)) ?>">
                            <?= e($bloque['numero']) ?>. <?= e($bloque['titulo']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php $bloqueActivo = $bloquesMuestras[$subtabMuestras]; ?>
                <article class="itav-card">
                    <div class="itav-card-icon"><i class="bi <?= e($bloqueActivo['icono']) ?>"></i></div>
                    <h2 class="h5 mb-2"><?= e($bloqueActivo['numero'] . '. ' . $bloqueActivo['titulo']) ?></h2>
                    <p class="text-secondary mb-3"><?= e($bloqueActivo['descripcion']) ?></p>
                    <a class="btn btn-primary" href="<?= e($bloqueActivo['href']) ?>"><?= e($bloqueActivo['accion']) ?></a>
                </article>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.itav-shell{
    --itav-blue:#173f82;
    --itav-blue-soft:#eaf2ff;
    --itav-line:#cbd9f4;
}
.itav-badge{
    display:inline-flex;
    align-items:center;
    border:1px solid var(--itav-line);
    background:linear-gradient(135deg,#ffffff 0%,#eff5ff 100%);
    color:var(--itav-blue);
    border-radius:999px;
    padding:10px 16px;
    font-weight:600;
}
.itav-panel{
    border:1px solid var(--itav-line);
    border-radius:24px;
    background:linear-gradient(180deg,#ffffff 0%,#f7faff 100%);
    padding:24px;
    box-shadow:0 24px 60px rgba(23,63,130,0.08);
}
.itav-tabs,
.itav-subtabs{
    display:flex;
    flex-wrap:wrap;
    gap:12px;
}
.itav-tab,
.itav-subtab{
    text-decoration:none;
    transition:all .2s ease;
}
.itav-tab{
    display:flex;
    align-items:center;
    gap:12px;
    padding:14px 18px;
    border-radius:18px;
    border:1px solid var(--itav-line);
    background:#fff;
    color:#33527f;
    font-weight:600;
}
.itav-tab:hover,
.itav-subtab:hover{
    transform:translateY(-1px);
    color:var(--itav-blue);
}
.itav-tab.is-active{
    background:linear-gradient(135deg,#204f9e 0%,#173f82 100%);
    color:#fff;
    border-color:#173f82;
}
.itav-tab-number{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:30px;
    height:30px;
    border-radius:50%;
    background:rgba(255,255,255,0.22);
    font-size:.95rem;
}
.itav-stage{
    margin-top:24px;
}
.itav-card{
    border:1px solid var(--itav-line);
    border-radius:22px;
    background:#fff;
    padding:24px;
}
.itav-card-icon{
    width:52px;
    height:52px;
    border-radius:16px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    background:var(--itav-blue-soft);
    color:var(--itav-blue);
    font-size:1.35rem;
    margin-bottom:14px;
}
.itav-mini-list{
    display:flex;
    flex-wrap:wrap;
    gap:10px;
}
.itav-mini-list span{
    display:inline-flex;
    align-items:center;
    border-radius:999px;
    background:#f3f7ff;
    border:1px solid var(--itav-line);
    color:#315180;
    padding:8px 12px;
    font-size:.92rem;
}
.itav-subtabs{
    margin-bottom:18px;
}
.itav-subtab{
    padding:10px 14px;
    border-radius:14px;
    background:#f5f8ff;
    border:1px solid var(--itav-line);
    color:#33527f;
    font-weight:600;
}
.itav-subtab.is-active{
    background:#dfeaff;
    color:#173f82;
    border-color:#aac2ef;
}
@media (max-width: 767.98px){
    .itav-panel{
        padding:18px;
        border-radius:18px;
    }
    .itav-tab{
        width:100%;
    }
}
</style>
