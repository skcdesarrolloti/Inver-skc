import { execFileSync } from 'node:child_process';
import { chromium } from 'file:///C:/Users/skcge/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright/index.mjs';

const baseUrl = process.env.VP_BASE_URL || 'http://127.0.0.1:8001';

function step(message) {
  console.error(`[4A1] ${message}`);
}

function php(code) {
  return execFileSync('php', ['-r', code], {
    cwd: process.cwd(),
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  }).trim();
}

function createDraftKey(label = 'Prueba navegador Fase 4A.1') {
  return php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    require_once "models/ValoracionPropuesta.php";
    $key = "VP_4A1_" . date("His") . "_" . bin2hex(random_bytes(2));
    (new ValoracionPropuesta())->guardar(1, $key, "${label}", [
      "canonReferencia" => 17000000,
      "plazoAnos" => 15,
      "capRate" => 0.08,
      "precioOpcion" => 3300000000,
      "mesEjercicio" => 60
    ], ["seed" => true], "browser_seed_4a1");
    echo $key;
  `);
}

function draftFromDb(key) {
  const raw = php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    require_once "models/ValoracionPropuesta.php";
    $row = (new ValoracionPropuesta())->obtener(1, "${key}");
    echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  `);
  return JSON.parse(raw);
}

function snapshotCount() {
  return Number(php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    $db = App\\Infrastructure\\Database::getInstance();
    $exists = $db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='vp_calculo_snapshots'")->fetchColumn();
    echo $exists ? $db->query("SELECT COUNT(*) FROM vp_calculo_snapshots")->fetchColumn() : 0;
  `));
}

function explicitSnapshotProof() {
  return JSON.parse(php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    $db = App\\Infrastructure\\Database::getInstance();
    $catalog = new App\\ValoracionPropuestas\\Repository\\CatalogRepository($db);
    $analyses = new App\\ValoracionPropuestas\\Repository\\AnalysisRepository($db);
    (new App\\ValoracionPropuestas\\Seed\\LeaseOptionMasterV1Seeder($db))->run();
    $analysisId = (new App\\ValoracionPropuestas\\Seed\\CasaCrespoAnalysisSeeder($analyses, $catalog))->run("S02");
    $before = (int)$db->query("SELECT COUNT(*) FROM vp_calculo_snapshots")->fetchColumn();
    $service = new App\\ValoracionPropuestas\\Application\\FinancialAnalysisCalculationService(
      $analyses,
      new App\\ValoracionPropuestas\\Application\\FinancialAnalysisAssembler($analyses),
      new App\\ValoracionPropuestas\\Application\\IntegrityService(),
      new App\\ValoracionPropuestas\\Service\\CashFlowMasterEngine()
    );
    $key = "browser_4a1_" . bin2hex(random_bytes(3));
    $service->calculateAndSave($analysisId, App\\ValoracionPropuestas\\Seed\\CasaCrespoRegressionData::INFORMATION_SCENARIO, "S02", $key);
    $after = (int)$db->query("SELECT COUNT(*) FROM vp_calculo_snapshots")->fetchColumn();
    $analyses->deleteSnapshotsByPrefix($analysisId, "browser_4a1_");
    echo json_encode(["before" => $before, "after" => $after, "created" => $after - $before]);
  `));
}

async function login(page) {
  await page.goto(`${baseUrl}/index.php?ruta=valoracion-propuestas`, { waitUntil: 'domcontentloaded' });
  if (await page.locator('input[type="password"]').count()) {
    const auth = JSON.parse(php('$cfg=require "config/app.php"; echo json_encode($cfg["auth"]);'));
    await page.locator('input[type="email"], input[name="email"], input[name="correo"]').first().fill(auth.admin_email);
    await page.locator('input[type="password"]').first().fill(auth.admin_password);
    await Promise.all([
      page.waitForLoadState('load').catch(() => {}),
      page.locator('button[type="submit"], input[type="submit"]').first().click(),
    ]);
  }
}

async function openValuation(page, key) {
  await page.bringToFront();
  await page.goto(`${baseUrl}/index.php?ruta=valoracion-propuestas&analisis_clave=${key}&_cb=${Date.now()}`, { waitUntil: 'domcontentloaded' });
  await page.waitForSelector('#vp-save-form', { timeout: 15000 });
  await page.waitForTimeout(1500);
}

async function state(page, label) {
  return page.evaluate((label) => ({
    label,
    status: document.querySelector('#vp-save-status')?.textContent || '',
    key: document.querySelector('[name="analisis_clave"]')?.value || '',
    requests: Number(document.querySelector('#vp-save-form')?.dataset.autosaveRequests || 0),
    pending: document.querySelector('#vp-save-form')?.dataset.pendingDraft || '0',
    revision: document.querySelector('#vp-save-form')?.dataset.currentRevision || document.querySelector('#vp-save-form')?.dataset.initialRevision || '',
    canon: document.querySelector('[data-vp="canonReferencia"]')?.value || '',
    contract: document.querySelector('#vp-master-contract-scenario')?.value || '',
    masterStatus: document.querySelector('#vp-master-status')?.textContent || '',
    masterKpis: document.querySelector('#vp-master-kpis')?.innerText || '',
    masterCompare: document.querySelector('#vp-master-compare')?.innerText || '',
    factorActiveCount: document.querySelectorAll('[data-master-factor-active]:checked').length,
  }), label);
}

async function showDataTab(page) {
  await page.locator('[data-bs-target="#vp-panel-datos"]').click();
  await page.locator('[data-bs-target="#vp-datos-base-sub-6"]').click();
  await page.locator('[data-vp="canonReferencia"]').scrollIntoViewIfNeeded();
}

async function showResultsTab(page) {
  await page.locator('[data-bs-target="#vp-panel-resultados"]').click();
  await page.waitForTimeout(700);
}

async function waitMasterCatalog(page) {
  await page.waitForFunction(() => {
    const contract = document.querySelector('#vp-master-contract-scenario');
    const academyLinks = document.querySelectorAll('[data-master-academy-code]');
    return contract && contract.options.length > 0 && contract.value !== '' && academyLinks.length > 0;
  }, null, { timeout: 30000 });
}

async function setCanon(page, value) {
  await page.bringToFront();
  await showDataTab(page);
  await page.locator('[data-vp="canonReferencia"]:visible').fill(String(value));
}

async function rapidCanonChanges(page, values) {
  await page.bringToFront();
  await showDataTab(page);
  await page.evaluate((values) => {
    const field = document.querySelector('[data-vp="canonReferencia"]');
    for (const value of values) {
      field.value = String(value);
      field.dispatchEvent(new Event('input', { bubbles: true }));
    }
  }, values);
}

function ok(caseName, condition, evidence = {}) {
  return { case: caseName, status: condition ? 'OK' : 'FALLA', ...evidence };
}

const browser = await chromium.launch({
  headless: true,
  executablePath: process.env.PLAYWRIGHT_CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
});
const context = await browser.newContext();
const page = await context.newPage();
page.setDefaultTimeout(15000);
page.setDefaultNavigationTimeout(20000);
const requests = [];
page.on('request', (request) => {
  if (request.url().includes('valoracion-propuestas-autosave')) {
    requests.push({ url: request.url(), at: Date.now() });
  }
});

const key = createDraftKey();
step(`analisis principal ${key}`);
await login(page);
await openValuation(page, key);

const report = [];
const snapshotBefore = snapshotCount();

step('autosave normal con debounce');
const beforeDebounce = requests.length;
await rapidCanonChanges(page, [25111111, 25222222, 25333333]);
await page.waitForTimeout(4300);
const normal = await state(page, 'normal');
const dbNormal = draftFromDb(key);
report.push(ok('autosave_normal_debounce', /Guardado/.test(normal.status) && normal.pending === '0' && requests.length - beforeDebounce <= 2, {
  requests: requests.length - beforeDebounce,
  ui: normal,
  mysql: {
    revision: Number(dbNormal.revision),
    checksum: dbNormal.borrador_checksum,
    ultimo_autosave_at: dbNormal.ultimo_autosave_at,
    canonReferencia: JSON.parse(dbNormal.payload_json).canonReferencia,
  },
}));

step('recarga y recuperacion desde MySQL');
await page.reload({ waitUntil: 'domcontentloaded' });
await page.waitForTimeout(1500);
const reload = await state(page, 'reload');
report.push(ok('recarga_recupera_mysql', reload.canon === '25333333' || reload.canon.includes('25.333.333'), { ui: reload }));

step('cerrar despues de guardar');
await setCanon(page, 25444444);
await page.waitForTimeout(4300);
await page.close();
const pageAfterClose = await context.newPage();
await openValuation(pageAfterClose, key);
const closeAfterSave = await state(pageAfterClose, 'close_after_save');
report.push(ok('cerrar_despues_de_guardar', closeAfterSave.canon === '25444444' || closeAfterSave.canon.includes('25.444.444'), { ui: closeAfterSave }));

step('cerrar antes del autosave y recuperar borrador local');
await setCanon(pageAfterClose, 25555555);
await pageAfterClose.waitForTimeout(150);
const localBeforeClose = await pageAfterClose.evaluate(() => {
  const key = 'vp-autosave:' + (document.querySelector('[name="analisis_clave"]')?.value || 'VP');
  return window.localStorage.getItem(key);
});
await pageAfterClose.close();
const pageRecover = await context.newPage();
await openValuation(pageRecover, key);
await pageRecover.waitForTimeout(4500);
const recovered = await state(pageRecover, 'recover_before_server');
const localAfterRecover = await pageRecover.evaluate(() => {
  const key = 'vp-autosave:' + (document.querySelector('[name="analisis_clave"]')?.value || 'VP');
  return window.localStorage.getItem(key);
});
report.push(ok('cerrar_antes_autosave_recupera_local_y_sincroniza', localBeforeClose !== null && localAfterRecover === null && /Guardado/.test(recovered.status), {
  localBeforeClose: localBeforeClose !== null,
  localAfterRecover,
  ui: recovered,
}));

step('fallo 500 simulado y reintento');
await pageRecover.evaluate(() => { document.querySelector('#vp-save-form').dataset.autosaveTestFail = 'server'; });
await setCanon(pageRecover, 25666666);
await pageRecover.waitForTimeout(2500);
const serverFail = await state(pageRecover, 'server_fail');
await pageRecover.evaluate(() => { delete document.querySelector('#vp-save-form').dataset.autosaveTestFail; window.dispatchEvent(new Event('online')); });
await pageRecover.waitForTimeout(13000);
const serverRetry = await state(pageRecover, 'server_retry');
report.push(ok('servidor_500_no_miente_y_reintenta', !/Guardado/.test(serverFail.status) && serverFail.pending === '1' && /Guardado/.test(serverRetry.status) && serverRetry.pending === '0', { serverFail, serverRetry }));

step('offline y resincronizacion');
await context.setOffline(true);
await setCanon(pageRecover, 25777777);
await pageRecover.waitForTimeout(2500);
const offline = await state(pageRecover, 'offline');
await context.setOffline(false);
await pageRecover.evaluate(() => window.dispatchEvent(new Event('online')));
await pageRecover.waitForTimeout(5000);
const online = await state(pageRecover, 'online');
report.push(ok('perdida_conexion_offline_resync', !/Guardado/.test(offline.status) && offline.pending === '1' && /Guardado/.test(online.status) && online.pending === '0', { offline, online }));

step('selectores maestro desde backend y persistencia');
await showResultsTab(pageRecover);
const optionCount = await pageRecover.locator('#vp-master-contract-scenario option').count();
if (optionCount > 1) {
  await pageRecover.locator('#vp-master-contract-scenario').selectOption({ index: 1 });
}
await pageRecover.waitForTimeout(4300);
const selectorSaved = await state(pageRecover, 'selector_saved');
await pageRecover.reload({ waitUntil: 'domcontentloaded' });
await showResultsTab(pageRecover);
await waitMasterCatalog(pageRecover);
const selectorReload = await state(pageRecover, 'selector_reload');
report.push(ok('selectores_backend_y_persistencia', optionCount > 0 && selectorSaved.contract === selectorReload.contract && selectorReload.contract !== '', {
  options: optionCount,
  selectorSaved,
  selectorReload,
}));
report.push(ok('comparacion_legacy_vs_maestro_visible', /VPN legacy/i.test(selectorSaved.masterCompare) && /VPN maestro/i.test(selectorSaved.masterCompare) && /Delta legacy/i.test(selectorSaved.masterCompare), {
  masterCompare: selectorSaved.masterCompare,
}));

step('academia contextual desde MySQL');
await showResultsTab(pageRecover);
await waitMasterCatalog(pageRecover);
const academyTitles = {};
for (const expected of ['VPN', 'MIRR', 'Predial', 'Precio de opcion']) {
  const text = await pageRecover.locator('#vp-master-academy').innerText();
  academyTitles[expected] = text.toLowerCase().includes(expected.toLowerCase().replace('ó', 'o'));
}
await pageRecover.locator('[data-master-academy-code]').first().click();
await pageRecover.waitForTimeout(1000);
const academyDetail = await pageRecover.locator('#vp-master-academy-detail').innerText();
report.push(ok('academia_mysql_contextual', Object.values(academyTitles).every(Boolean) && academyDetail.length > 10, { academyTitles, academyDetail: academyDetail.slice(0, 160) }));

step('factores activos y persistencia');
const beforeFactor = await state(pageRecover, 'before_factor');
const factorCheckbox = pageRecover.locator('[data-master-factor-active]').first();
await factorCheckbox.check();
const factorCode = await factorCheckbox.getAttribute('data-master-factor-active');
await pageRecover.locator(`[data-master-factor-value="${factorCode}"]`).fill('123456');
await pageRecover.locator(`[data-master-factor-source="${factorCode}"]`).fill('Fuente prueba 4A1');
await pageRecover.locator(`[data-master-factor-frequency="${factorCode}"]`).fill('1');
await pageRecover.waitForTimeout(6500);
const afterFactor = await state(pageRecover, 'after_factor');
await pageRecover.reload({ waitUntil: 'domcontentloaded' });
await showResultsTab(pageRecover);
await waitMasterCatalog(pageRecover);
const factorReload = await state(pageRecover, 'factor_reload');
report.push(ok('factor_activo_persiste_y_preview', afterFactor.factorActiveCount > beforeFactor.factorActiveCount && factorReload.factorActiveCount > 0, {
  factorCode,
  beforeFactor,
  afterFactor,
  factorReload,
}));

step('conflicto entre dos pestanas');
const conflictKey = createDraftKey('Prueba conflicto Fase 4A.1');
const tabA = await context.newPage();
const tabB = await context.newPage();
tabA.setDefaultTimeout(15000);
tabB.setDefaultTimeout(15000);
await openValuation(tabA, conflictKey);
await openValuation(tabB, conflictKey);
await setCanon(tabA, 26111111);
await tabA.waitForTimeout(4300);
await setCanon(tabB, 26222222);
await tabB.waitForTimeout(4300);
const stateA = await state(tabA, 'tab_a');
const stateB = await state(tabB, 'tab_b');
report.push(ok('dos_pestanas_conflicto_no_sobrescribe', /Guardado/.test(stateA.status) && /Conflicto|Pendiente/.test(stateB.status) && stateB.pending === '1', { stateA, stateB, mysql: JSON.parse(draftFromDb(conflictKey).payload_json).canonReferencia }));

step('snapshots: autosave vs calculo explicito');
const snapshotAfterAutosaves = snapshotCount();
const explicit = explicitSnapshotProof();
report.push(ok('autosave_no_crea_snapshots_y_calculo_explicito_si', snapshotAfterAutosaves === snapshotBefore && explicit.created === 1, {
  snapshotBefore,
  snapshotAfterAutosaves,
  explicit,
}));

step('bitacora de autosave');
const dbFinal = draftFromDb(key);
const logsCount = Number(php(`
  $GLOBALS["APP_CONFIG"] = require "config/app.php";
  require "vendor/autoload.php";
  $db = App\\Infrastructure\\Database::getInstance();
  echo $db->query("SELECT COUNT(*) FROM valoracion_propuestas_autosave_log WHERE analisis_clave='${key}'")->fetchColumn();
`));
report.push(ok('bitacora_autosave', logsCount > 0 && Number(dbFinal.revision) >= logsCount, {
  revision: Number(dbFinal.revision),
  logsCount,
  checksum: dbFinal.borrador_checksum,
}));

await browser.close();
step('finalizado');
console.log(JSON.stringify({ key, report }, null, 2));
