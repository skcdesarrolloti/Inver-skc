import { execFileSync } from 'node:child_process';
import { chromium } from 'file:///C:/Users/skcge/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright/index.mjs';

const baseUrl = process.env.VP_BASE_URL || 'http://127.0.0.1:8001';

function php(code) {
  return execFileSync('php', ['-r', code], {
    cwd: process.cwd(),
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  }).trim();
}

function dbJson(code) {
  return JSON.parse(php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    $db = App\\Infrastructure\\Database::getInstance();
    ${code}
  `));
}

function selectExistingKey() {
  return php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    $db = App\\Infrastructure\\Database::getInstance();
    $stmt = $db->query("SELECT analisis_clave FROM valoracion_propuestas WHERE titulo LIKE 'Prueba navegador Fase 4A.1%' ORDER BY actualizado_at DESC LIMIT 1");
    echo (string)$stmt->fetchColumn();
  `);
}

function valuationRow(key) {
  return dbJson(`
    $stmt = $db->prepare("SELECT analisis_clave,titulo,payload_json,resultado_json,revision,borrador_checksum,ultimo_autosave_at FROM valoracion_propuestas WHERE analisis_clave=?");
    $stmt->execute(["${key}"]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  `);
}

function snapshotCount() {
  return Number(php(`
    $GLOBALS["APP_CONFIG"] = require "config/app.php";
    require "vendor/autoload.php";
    $db = App\\Infrastructure\\Database::getInstance();
    echo $db->query("SELECT COUNT(*) FROM vp_calculo_snapshots")->fetchColumn();
  `));
}

async function login(page) {
  await page.goto(`${baseUrl}/index.php?ruta=valoracion-propuestas`, { waitUntil: 'domcontentloaded' });
  if (await page.locator('input[type="password"]').count()) {
    const auth = JSON.parse(php('$cfg=require "config/app.php"; echo json_encode($cfg["auth"]);'));
    for (const password of [auth.admin_password, 'Admin123*']) {
      await page.locator('input[type="email"], input[name="email"], input[name="correo"]').first().fill(auth.admin_email);
      await page.locator('input[type="password"]').first().fill(password);
      await Promise.all([
        page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 10000 }).catch(() => {}),
        page.locator('button[type="submit"], input[type="submit"]').first().click(),
      ]);
      await page.waitForTimeout(1200);
      if (!page.url().includes('ruta=login')) return;
    }
  }
}

async function openValuation(page, key) {
  await page.goto(`${baseUrl}/index.php?ruta=valoracion-propuestas&analisis_clave=${key}&_cb=${Date.now()}`, { waitUntil: 'domcontentloaded' });
  try {
    await page.waitForSelector('#vp-save-form', { timeout: 15000 });
  } catch (error) {
    const html = (await page.content()).slice(0, 700);
    throw new Error(`No se encontro #vp-save-form. URL=${page.url()} HTML=${html}`);
  }
  await page.waitForTimeout(1800);
}

async function showDataTab(page) {
  await page.getByText('2. Datos base', { exact: true }).click();
  await page.locator('[data-vp="canonReferencia"]:visible').waitFor({ timeout: 15000 });
}

async function showResultsTab(page) {
  await page.getByText('5. Analisis vs Propietario', { exact: true }).click();
  await page.waitForFunction(() => {
    const contract = document.querySelector('#vp-master-contract-scenario');
    return contract && contract.options.length > 0 && contract.value !== '';
  }, null, { timeout: 30000 });
}

async function state(page) {
  return page.evaluate(() => ({
    status: document.querySelector('#vp-save-status')?.textContent || '',
    title: document.querySelector('#vp-titulo')?.value || '',
    canon: document.querySelector('[data-vp="canonReferencia"]')?.value || '',
    revision: document.querySelector('#vp-save-form')?.dataset.currentRevision || document.querySelector('#vp-save-form')?.dataset.initialRevision || '',
    pending: document.querySelector('#vp-save-form')?.dataset.pendingDraft || '0',
    contract: document.querySelector('#vp-master-contract-scenario')?.value || '',
    info: document.querySelector('#vp-master-info-scenario')?.value || '',
    masterStatus: document.querySelector('#vp-master-status')?.textContent || '',
    masterKpis: document.querySelector('#vp-master-kpis')?.innerText || '',
    integrity: document.querySelector('#vp-master-integrity')?.innerText || '',
    academy: document.querySelector('#vp-master-academy')?.innerText || '',
    academyDetail: document.querySelector('#vp-master-academy-detail')?.innerText || '',
    factors: document.querySelectorAll('[data-master-factor-active]').length,
    activeFactors: document.querySelectorAll('[data-master-factor-active]:checked').length,
    comparison: document.querySelector('#vp-master-compare')?.innerText || '',
  }));
}

function assertCase(report, name, condition, evidence = {}) {
  report.push({ case: name, status: condition ? 'OK' : 'FALLA', ...evidence });
}

const key = process.env.VP_SMOKE_KEY || selectExistingKey();
if (!key) throw new Error('No hay valoracion de prueba existente para smoke');

const beforeDb = valuationRow(key);
const beforePayload = JSON.parse(beforeDb.payload_json || '{}');
const beforeSnapshots = snapshotCount();
const nextCanon = Number(beforePayload.canonReferencia || 25000000) + 12345;

const browser = await chromium.launch({
  headless: true,
  executablePath: process.env.PLAYWRIGHT_CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
});
const context = await browser.newContext();
const page = await context.newPage();
page.setDefaultTimeout(15000);
const report = [];

await login(page);
await openValuation(page, key);
await showDataTab(page);
const initial = await state(page);
assertCase(report, 'abrir_valoracion_existente', initial.title === beforeDb.titulo, { key, initialTitle: initial.title });
assertCase(report, 'informacion_anterior_permanece', String(initial.canon).includes(String(beforePayload.canonReferencia).replace(/\B(?=(\d{3})+(?!\d))/g, '.')) || Number(String(initial.canon).replace(/[^\d-]/g, '')) === Number(beforePayload.canonReferencia), {
  beforeCanon: beforePayload.canonReferencia,
  uiCanon: initial.canon,
});

await page.locator('[data-vp="canonReferencia"]:visible').fill(String(nextCanon));
await page.waitForFunction(() => /Guardado/.test(document.querySelector('#vp-save-status')?.textContent || ''), null, { timeout: 20000 });
const afterSave = await state(page);
assertCase(report, 'autosave_guardando_guardado', /Guardado/.test(afterSave.status) && afterSave.pending === '0', { afterSave });

await page.reload({ waitUntil: 'domcontentloaded' });
await showDataTab(page);
const afterReload = await state(page);
assertCase(report, 'recarga_persistencia', Number(String(afterReload.canon).replace(/[^\d-]/g, '')) === nextCanon, { afterReload, nextCanon });

await page.close();
const reopened = await context.newPage();
await openValuation(reopened, key);
await showDataTab(reopened);
const afterReopen = await state(reopened);
assertCase(report, 'cerrar_reabrir_persistencia', Number(String(afterReopen.canon).replace(/[^\d-]/g, '')) === nextCanon, { afterReopen, nextCanon });

await showResultsTab(reopened);
await reopened.waitForFunction(() => /Preview PHP actualizado/.test(document.querySelector('#vp-master-status')?.textContent || ''), null, { timeout: 30000 }).catch(() => {});
const shadow = await state(reopened);
assertCase(report, 'motor_maestro_sombra', /Preview PHP actualizado|Calculando preview/.test(shadow.masterStatus) && shadow.masterKpis.includes('VPN'), { shadow });
assertCase(report, 'selectores', shadow.info !== '' && shadow.contract !== '', { info: shadow.info, contract: shadow.contract });
assertCase(report, 'preview_php', shadow.masterKpis.includes('VPN') && shadow.masterKpis.includes('Delta VPN'), { masterKpis: shadow.masterKpis });
assertCase(report, 'integridad', shadow.integrity.length > 0, { integrity: shadow.integrity });
assertCase(report, 'comparacion_legacy_vs_maestro', /VPN legacy/i.test(shadow.comparison) && /VPN maestro/i.test(shadow.comparison), { comparison: shadow.comparison });
assertCase(report, 'factores', shadow.factors > 0, { factors: shadow.factors, activeFactors: shadow.activeFactors });

await reopened.locator('[data-master-academy-code]').first().click();
await reopened.waitForFunction(() => {
  const text = document.querySelector('#vp-master-academy-detail')?.innerText || '';
  return text.length > 20 && !/Cargando/.test(text);
}, null, { timeout: 15000 });
const academyState = await state(reopened);
assertCase(report, 'academia', academyState.academyDetail.length > 20, { academyDetail: academyState.academyDetail.slice(0, 180) });

const afterSnapshots = snapshotCount();
const finalDb = valuationRow(key);
assertCase(report, 'autosave_no_genera_snapshots', beforeSnapshots === afterSnapshots, { beforeSnapshots, afterSnapshots });
assertCase(report, 'mysql_revision_checksum_autosave', Number(finalDb.revision) > Number(beforeDb.revision) && String(finalDb.borrador_checksum || '').length === 64 && finalDb.ultimo_autosave_at !== null, {
  before: { revision: Number(beforeDb.revision), checksum: beforeDb.borrador_checksum, ultimo_autosave_at: beforeDb.ultimo_autosave_at },
  after: { revision: Number(finalDb.revision), checksum: finalDb.borrador_checksum, ultimo_autosave_at: finalDb.ultimo_autosave_at },
});

await browser.close();

console.log(JSON.stringify({
  key,
  beforeSnapshots,
  afterSnapshots,
  report,
}, null, 2));

if (report.some((item) => item.status !== 'OK')) {
  process.exit(1);
}
