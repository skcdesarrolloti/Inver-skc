(function () {
  'use strict';

  if (window.__PosesionAHPV2Loaded) return;
  window.__PosesionAHPV2Loaded = true;

  const esc = (value) => String(value == null ? '' : value).replace(/[&<>"']/g, (ch) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
  }[ch]));
  const num = (value) => {
    const n = Number(value);
    return Number.isFinite(n) ? n : 0;
  };
  const pct = (value, digits = 4) => `${(num(value) * 100).toLocaleString('es-CO', {minimumFractionDigits: digits, maximumFractionDigits: digits})} %`;
  const money = (value) => num(value).toLocaleString('es-CO', {style: 'currency', currency: 'COP', maximumFractionDigits: 0});
  const dec = (value, digits = 6) => num(value).toLocaleString('es-CO', {minimumFractionDigits: digits, maximumFractionDigits: digits});
  const csrf = () => String(document.querySelector('input[name="csrf_token"]')?.value || '').trim();
  const byId = (id) => document.getElementById(id);
  const clone = (value) => JSON.parse(JSON.stringify(value));

  function analyzeNeutralMatrix(matrix) {
    const values = Array.isArray(matrix) ? matrix : [];
    const n = values.length;
    if (!n || values.some((row) => !Array.isArray(row) || row.length !== n)) return null;
    const geometric = values.map((row) => Math.exp(row.reduce((sum, value) => sum + Math.log(Number(value)), 0) / n));
    const total = geometric.reduce((sum, value) => sum + value, 0);
    if (!Number.isFinite(total) || total <= 0) return null;
    return geometric.map((value) => value / total);
  }

  function geometricAggregate(vectors) {
    if (!Array.isArray(vectors) || !vectors.length) return [];
    const n = vectors[0].length;
    const raw = Array.from({length: n}, (_, index) => Math.exp(vectors.reduce((sum, vector) => sum + Math.log(Number(vector[index])), 0) / vectors.length));
    const total = raw.reduce((sum, value) => sum + value, 0);
    return raw.map((value) => value / total);
  }

  function recoverNeutralWeights(cfg) {
    try {
      const factorSaved = Object.values(JSON.parse(byId('vc_calificaciones_saved_json')?.value || '{}'));
      const subSaved = Object.values(JSON.parse(byId('vc_subf_calificaciones_saved_json')?.value || '{}'));
      const variablesMap = JSON.parse(byId('vc_variables_por_afectacion_json')?.value || '{}');
      const subfactorMap = JSON.parse(byId('vc_subfactores_por_afectacion_json')?.value || '{}');
      const consultants = Array.isArray(cfg.consultants) ? cfg.consultants : [];
      const ids = consultants.map(consultantId);
      const activeVariables = (variablesMap.posesion || [])
        .filter((row) => String(row.variable_activa || 'SI').toUpperCase() === 'SI')
        .sort((left, right) => {
          const leftOrder = Number(left.orden_importancia || 0) > 0 ? Number(left.orden_importancia) : 1000 + Number(left.orden_variable || 0);
          const rightOrder = Number(right.orden_importancia || 0) > 0 ? Number(right.orden_importancia) : 1000 + Number(right.orden_variable || 0);
          return leftOrder - rightOrder;
        });
      const factorMatrices = factorSaved.filter((row) => String(row.afectacion || '').toLowerCase() === 'posesion' && String(row.escenario || 'N').toUpperCase() === 'N' && ids.includes(String(row.perito_id || '')));
      const dimension = factorMatrices[0]?.matrix?.length || 0;
      if (!dimension || factorMatrices.length < ids.length || factorMatrices.some((row) => row.matrix?.length !== dimension)) return [];
      const variables = activeVariables.slice(0, dimension);
      const factorWeights = geometricAggregate(factorMatrices.map((row) => analyzeNeutralMatrix(row.matrix)).filter(Boolean));
      if (variables.length !== factorWeights.length) return [];
      const allSubs = Array.isArray(subfactorMap.posesion) ? subfactorMap.posesion : [];
      const rows = [];
      variables.forEach((factor, factorIndex) => {
        const factorCode = String(factor.codigo_variable || '').toUpperCase();
        const subs = allSubs.filter((row) => String(row.codigo_variable_padre || row.codigo_factor_padre || '').toUpperCase() === factorCode && String(row.subfactor_activo || 'SI').toUpperCase() === 'SI').sort((a, b) => Number(a.orden_subfactor || 0) - Number(b.orden_subfactor || 0));
        const savedLocal = subSaved.filter((row) => String(row.afectacion || '').toLowerCase() === 'posesion' && String(row.escenario || 'N').toUpperCase() === 'N' && String(row.factor_padre || '').toUpperCase() === factorCode && ids.includes(String(row.perito_id || '')) && row.matrix?.length === subs.length);
        const localWeights = subs.length === 1 ? [1] : (savedLocal.length >= ids.length ? geometricAggregate(savedLocal.map((row) => analyzeNeutralMatrix(row.matrix)).filter(Boolean)) : []);
        if (localWeights.length !== subs.length) return;
        subs.forEach((subfactor, subIndex) => rows.push({
          factor_code: factorCode, factor_name: factor.nombre_variable || '', factor_weight: factorWeights[factorIndex],
          factor_definition: factor.definicion_variable || '', factor_scope: factor.alcance_incluye || '', factor_exclusions: factor.alcance_no_incluye || '',
          factor_technical_reading: factor.lectura_tecnica || '', subfactor_code: String(subfactor.codigo_subfactor || '').toUpperCase(), subfactor_name: subfactor.nombre_subfactor || '',
          subfactor_weight: localWeights[subIndex], global_weight: factorWeights[factorIndex] * localWeights[subIndex], nature: subfactor.naturaleza_subfactor || 'Directa',
          definition: subfactor.definicion_subfactor || '', required_evidence: subfactor.evidencia_requerida || '', observation_method: subfactor.metodo_observacion || '', limitations: subfactor.limitaciones_subfactor || ''
        }));
      });
      const total = rows.reduce((sum, row) => sum + Number(row.global_weight || 0), 0);
      return rows.length && Math.abs(total - 1) <= 0.001 ? rows : [];
    } catch (error) {
      return [];
    }
  }

  function parseMoney(value) {
    const clean = String(value || '').replace(/[^0-9,.-]/g, '');
    if (!clean) return 0;
    if (clean.includes(',') && clean.includes('.')) return Number(clean.replace(/\./g, '').replace(',', '.')) || 0;
    if (clean.includes(',')) return Number(clean.replace(',', '.')) || 0;
    if ((clean.match(/\./g) || []).length > 1) return Number(clean.replace(/\./g, '')) || 0;
    if (/^\d{1,3}(?:\.\d{3})+$/.test(clean)) return Number(clean.replace(/\./g, '')) || 0;
    return Number(clean) || 0;
  }

  function moneyInput(value) {
    const amount = parseMoney(value);
    return amount > 0 ? amount.toLocaleString('es-CO', {maximumFractionDigits: 0}) : '';
  }

  async function post(url, fields) {
    const fd = new FormData();
    Object.entries(fields).forEach(([key, value]) => fd.append(key, value == null ? '' : String(value)));
    fd.append('csrf_token', csrf());
    const response = await fetch(url, {
      method: 'POST', body: fd, credentials: 'same-origin',
      headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.ok) throw new Error(data.mensaje || `Error HTTP ${response.status}`);
    return data;
  }

  function consultantId(row, index) {
    const name = String(row?.nombre_perito || '').trim();
    const doc = String(row?.numero_documento || '').trim();
    return `${name}|${doc || 'sin-doc'}` || `consultor-${index + 1}`;
  }

  function responsibleIncidenceId(row, index) {
    const name = String(row?.nombre || row?.nombre_perito || '').trim();
    const registration = String(row?.raa || row?.registro || '').trim();
    return `PERITO_RESPONSABLE|${name}|${registration || 'sin-registro'}|${index + 1}`;
  }

  function baseStyles() {
    if (byId('posesion_v2_styles')) return;
    const style = document.createElement('style');
    style.id = 'posesion_v2_styles';
    style.textContent = `
      .pahp-card{border:1px solid #dbe5f2;border-radius:12px;background:#fff;padding:18px;margin-bottom:16px}
      .pahp-title{color:#123b74;margin:0 0 8px;font-weight:750}.pahp-muted{color:#607086;font-size:.88rem}
      .pahp-status{border-radius:8px;padding:10px 12px;margin:10px 0;font-size:.9rem}.pahp-status.info{background:#eef5ff;color:#1f4c86}.pahp-status.ok{background:#eaf8ef;color:#176c37}.pahp-status.err{background:#fff0f0;color:#9b2424}.pahp-status.warn{background:#fff7e2;color:#7a5400}
      .pahp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.pahp-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
      .pahp-table{width:100%;border-collapse:collapse;font-size:.86rem}.pahp-table th,.pahp-table td{border:1px solid #d9e1ec;padding:7px;vertical-align:top}.pahp-table th{background:#f3f7fc;color:#183c6b}.pahp-table-wrap{overflow:auto}
      .pahp-rating{border:1px solid #dce4ef;border-radius:10px;padding:14px;margin:12px 0;background:#fbfdff}.pahp-rubric{font-size:.82rem;background:#f4f7fb;padding:10px;border-radius:8px;margin:8px 0}.pahp-rubric div+div{margin-top:5px}
      .pahp-academy{border:1px solid #bcd3ee;background:#f7fbff;border-radius:10px;padding:14px;margin:12px 0}.pahp-academy h5{color:#123b74;margin:0 0 8px}.pahp-academy details{margin-top:10px}.pahp-academy summary{cursor:pointer;color:#174b86;font-weight:700}.pahp-nature-guide{border-left:4px solid #3f75c5;background:#eef5ff;padding:10px 12px;margin:10px 0;border-radius:6px;font-size:.86rem}.pahp-score-select{min-width:290px}
      .pahp-scope{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:10px 0}.pahp-scope>div{border:1px solid #cfdaea;border-radius:8px;padding:11px;background:#fff}.pahp-consensus{border:2px solid #cfdbea;border-radius:10px;padding:12px 14px;margin:12px 0;background:#fff;box-shadow:0 2px 7px rgba(29,61,103,.08)}.pahp-consensus-head{display:flex;align-items:center;gap:10px}.pahp-light{display:inline-block;width:18px;height:18px;border-radius:50%;flex:0 0 18px;box-shadow:0 0 0 4px rgba(0,0,0,.06)}.pahp-consensus-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:7px}.pahp-consensus-grid span{background:rgba(255,255,255,.75);border:1px solid rgba(38,67,104,.12);border-radius:6px;padding:7px;font-size:.8rem}.pahp-consensus.green{border-color:#1f9d55;background:#eaf8ef}.pahp-consensus.green .pahp-light{background:#1f9d55}.pahp-consensus.yellow{border-color:#e6a700;background:#fff7dd}.pahp-consensus.yellow .pahp-light{background:#e6a700}.pahp-consensus.red{border-color:#cf3434;background:#fff0f0}.pahp-consensus.red .pahp-light{background:#cf3434;animation:pahpPulse 1.25s infinite}.pahp-consensus.pending{border-color:#7a8798;background:#f4f6f8}.pahp-consensus.pending .pahp-light{background:#7a8798}.pahp-consensus-action{margin-top:9px;font-weight:700}.pahp-divergence{margin-top:10px;padding-top:10px;border-top:1px solid rgba(120,32,32,.2)}.pahp-divergence textarea.is-required{border:2px solid #cf3434;background:#fff}.pahp-role{display:inline-block;margin-left:6px;padding:2px 7px;border-radius:10px;background:#e9f2ff;color:#174b86;font-size:.72rem;font-weight:700}@keyframes pahpPulse{0%,100%{box-shadow:0 0 0 4px rgba(207,52,52,.12)}50%{box-shadow:0 0 0 9px rgba(207,52,52,.03)}}
      .pahp-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.pahp-locked{background:#f5f7fa;border-left:4px solid #2f67bf;padding:12px}.pahp-remate{border:1px dashed #d19b31;background:#fff9e9;padding:12px;border-radius:8px}.pahp-live-summary{border:2px solid #2f67bf;background:#edf5ff;border-radius:10px;padding:13px;margin:12px 0}.pahp-live-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;margin-top:9px}.pahp-live-grid>div{background:#fff;border:1px solid #cbd9eb;border-radius:7px;padding:8px}.pahp-subresult{border-left:4px solid #6a7c93;background:#f4f7fa;padding:10px 12px;margin-top:10px;border-radius:6px}.pahp-subresult.ready{border-left-color:#1f9d55;background:#edf9f1}.pahp-subresult strong{color:#183c6b}.pahp-factor-tabs{display:flex;gap:7px;overflow-x:auto;padding:5px 2px 10px;margin:8px 0}.pahp-factor-tab{white-space:nowrap;border:1px solid #9db8db;background:#fff;color:#174b86;border-radius:18px;padding:7px 12px;font-weight:700}.pahp-factor-tab.active{background:#2465d8;color:#fff;border-color:#2465d8}.pahp-factor-progress{font-size:.76rem;margin-left:5px;padding:2px 6px;border-radius:9px;background:rgba(23,75,134,.1)}.pahp-factor-tab.active .pahp-factor-progress{background:rgba(255,255,255,.2)}.pahp-factor-panel[hidden]{display:none!important}.pahp-factor-nav{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:14px;padding-top:12px;border-top:1px solid #d7e1ee}
      .pahp-report-document{max-width:980px;margin:18px auto;background:#fff;color:#172235;line-height:1.55}.pahp-report-document h1{text-align:center;color:#123b74;font-size:1.8rem;margin:8px 0 4px}.pahp-report-document h2{color:#123b74;font-size:1.12rem;margin:24px 0 9px;border-bottom:1px solid #dce4ef;padding-bottom:5px}.pahp-report-document h3{font-size:1rem;margin:18px 0 7px}.pahp-report-meta{text-align:center;color:#607086;margin-bottom:22px}.pahp-report-document p{text-align:justify}.pahp-report-warning{background:#fff7e2;border:1px solid #efd48b;padding:10px;border-radius:6px;color:#765200}.pahp-provenance{border:1px solid #cdd9e8;background:#f7faff;padding:12px;border-radius:8px}.pahp-report-signatures{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:40px;margin-top:42px}.pahp-signature{border-top:1px solid #26384f;padding-top:7px}.pahp-report-annex{page-break-before:always}.pahp-draft-banner{border:3px solid #c37a00;background:#fff4d7;color:#754b00;padding:13px;text-align:center;font-weight:800;letter-spacing:.04em;border-radius:8px}.pahp-readiness{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:12px 0}.pahp-readiness>div{border:1px solid #d5deea;border-radius:8px;padding:10px;background:#f8fafd}.pahp-ready-ok{color:#176c37}.pahp-ready-pending{color:#8a5c00}
      @media(max-width:850px){.pahp-grid,.pahp-grid-3,.pahp-scope,.pahp-readiness{grid-template-columns:1fr}.pahp-consensus-grid,.pahp-live-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
      @media print{.pahp-no-print,.avp-nav,.avp-subtabs{display:none!important}.pahp-card{border:0;padding:0}.pahp-report textarea{border:0!important;resize:none}.pahp-report-document{max-width:none;margin:0}.pahp-report-document h2{break-after:avoid}.pahp-table tr{break-inside:avoid}}
    `;
    document.head.appendChild(style);
  }

  function setStatus(root, message, type = 'info') {
    const el = root?.querySelector('[data-pahp-status]');
    if (!el) return;
    el.className = `pahp-status ${type}`;
    el.textContent = message;
  }

  function init() {
    let cfg = window.PosesionAHPV2Config || {};
    if (!Object.keys(cfg).length) {
      try {
        cfg = JSON.parse(document.getElementById('posesion_v2_config_json')?.textContent || '{}');
        window.PosesionAHPV2Config = cfg;
      } catch (error) {
        cfg = {};
      }
    }
    const scaleRoot = byId('posesion_v2_escala_root');
    const ratingRoot = byId('posesion_v2_calificacion_root');
    const resultRoot = byId('posesion_v2_resultado_root');
    const reportRoot = byId('posesion_v2_informe_root');
    if (!scaleRoot && !ratingRoot && !resultRoot && !reportRoot) return;
    baseStyles();

    const state = {
      saved: cfg.savedResult && typeof cfg.savedResult === 'object' ? clone(cfg.savedResult) : {},
      weights: Array.isArray(cfg.neutralWeights) ? clone(cfg.neutralWeights) : [],
      ratings: {}, responsible: Array.isArray(cfg.responsibleExperts) ? clone(cfg.responsibleExperts) : [],
      baseDraft: {},
      activeScaleFactor: '',
      activeRatingFactor: ''
    };
    let draftSaveTimer = null;
    let draftSaveBusy = false;
    let draftSaveQueued = false;
    let lastDraftSignature = '';
    if (!state.weights.length) state.weights = recoverNeutralWeights(cfg);
    const savedPayload = state.saved?.payload || {};
    if (state.saved?.status === 'closed' && Array.isArray(savedPayload.weights)) state.weights = clone(savedPayload.weights);
    else if (!state.weights.length && Array.isArray(savedPayload.weights)) state.weights = clone(savedPayload.weights);
    if (savedPayload.ratings && typeof savedPayload.ratings === 'object') state.ratings = clone(savedPayload.ratings);
    if (Array.isArray(savedPayload.responsible_experts)) state.responsible = clone(savedPayload.responsible_experts);
    if (savedPayload.base && typeof savedPayload.base === 'object') state.baseDraft = clone(savedPayload.base);

    function collectBaseDraft() {
      const valueInput = byId('pahp_base_value');
      if (!valueInput) return state.baseDraft;
      state.baseDraft = {
        value: valueInput.value || '',
        date: byId('pahp_base_date')?.value || '',
        source: byId('pahp_base_source')?.value || '',
        report_reference: byId('pahp_base_report')?.value || '',
        linked_key: byId('pahp_base_link')?.value || ''
      };
      return state.baseDraft;
    }

    function baseRequiredMissing(base) {
      const missing = [];
      if (parseMoney(base?.value || 0) <= 0) missing.push('valor urbano');
      if (!String(base?.date || '').trim()) missing.push('fecha');
      if (!String(base?.source || '').trim()) missing.push('fuente');
      if (!String(base?.report_reference || '').trim()) missing.push('referencia del informe');
      return missing;
    }

    function requiredDataMessage(missing) {
      return `Faltan datos obligatorios del avalúo urbano: ${missing.join(', ')}.`;
    }

    function draftPayload(action = 'draft') {
      const base = collectBaseDraft() || {};
      return {
        vc_avaluo_referencia_actual: cfg.avaluoKey || '',
        accion: action,
        base_value: parseMoney(base.value || 0),
        base_date: base.date || '',
        base_source: base.source || '',
        base_report_reference: base.report_reference || '',
        base_linked_key: base.linked_key || '',
        ratings_json: JSON.stringify(state.ratings || {}),
        responsible_json: JSON.stringify(state.responsible || [])
      };
    }

    function draftStatusRoot() {
      return ratingRoot || resultRoot || reportRoot || scaleRoot;
    }

    async function saveDraftInServer(reason = 'auto') {
      if (!cfg.saveResultUrl || !cfg.avaluoKey || state.saved?.status === 'closed') return;
      collectRatings();
      collectBaseDraft();
      const signature = JSON.stringify({
        ratings: state.ratings,
        responsible: state.responsible,
        base: state.baseDraft
      });
      if (signature === lastDraftSignature) return;
      if (draftSaveBusy) {
        draftSaveQueued = true;
        return;
      }
      draftSaveBusy = true;
      const root = draftStatusRoot();
      try {
        setStatus(root, reason === 'manual' ? 'Guardando borrador...' : 'Autoguardando borrador en servidor...', 'info');
        const data = await post(cfg.saveResultUrl, draftPayload('draft'));
        state.saved = data.resultado || {};
        window.PosesionAHPV2Config.savedResult = clone(state.saved);
        state.baseDraft = clone(state.saved?.payload?.base || state.baseDraft);
        lastDraftSignature = signature;
        setStatus(root, `${data.mensaje || 'Borrador guardado.'} ${data.savedAt || ''}`.trim(), 'ok');
      } catch (error) {
        setStatus(root, `No se pudo autoguardar: ${error.message}`, 'err');
      } finally {
        draftSaveBusy = false;
        if (draftSaveQueued) {
          draftSaveQueued = false;
          saveDraftInServer('auto');
        }
      }
    }

    async function reopenResultAsDraft() {
      if (!cfg.saveResultUrl || !cfg.avaluoKey) return;
      collectRatings();
      collectBaseDraft();
      const root = draftStatusRoot();
      try {
        setStatus(root, 'Creando nuevo borrador editable desde la versión cerrada...', 'info');
        const data = await post(cfg.saveResultUrl, draftPayload('draft'));
        state.saved = data.resultado || {};
        window.PosesionAHPV2Config.savedResult = clone(state.saved);
        state.baseDraft = clone(state.saved?.payload?.base || state.baseDraft);
        lastDraftSignature = JSON.stringify({
          ratings: state.ratings,
          responsible: state.responsible,
          base: state.baseDraft
        });
        setStatus(root, 'Nuevo borrador editable creado. Ya puede ajustar las calificaciones.', 'ok');
        renderRatings();
        renderResult();
        renderReport();
      } catch (error) {
        setStatus(root, `No se pudo crear el borrador editable: ${error.message}`, 'err');
      }
    }

    function scheduleDraftAutosave() {
      if (state.saved?.status === 'closed') return;
      clearTimeout(draftSaveTimer);
      draftSaveTimer = setTimeout(() => saveDraftInServer('auto'), 900);
    }

    function renderScale() {
      if (!scaleRoot) return;
      const consultants = Array.isArray(cfg.consultants) ? cfg.consultants : [];
      const factorGroups = ratingFactorGroups();
      const activeFactor = factorGroups.some((group) => group.code === state.activeScaleFactor) ? state.activeScaleFactor : factorGroups[0]?.code;
      state.activeScaleFactor = activeFactor;
      const totalWeight = state.weights.reduce((sum, row) => sum + num(row.global_weight), 0);
      scaleRoot.innerHTML = `<div class="pahp-card">
        <h4 class="pahp-title">9.1 Base de ponderacion Neutral</h4>
        <div class="pahp-status info"><strong>Aqui no se vuelve a calificar.</strong> Esta seccion trae los pesos ya obtenidos y validados en los numerales 7 y 8. Su funcion es dejar visible la base que usara la calificacion del caso en 9.2.</div>
        <p class="pahp-muted">Los consultores que participaron en las matrices Neutral son: ${consultants.map((row) => esc(row.nombre_perito || '')).filter(Boolean).join(', ') || 'pendientes de registrar'}.</p>
        ${state.weights.length ? `<div class="pahp-factor-tabs" role="tablist" aria-label="Factores de la base Neutral">${factorGroups.map((group) => `<button type="button" class="pahp-factor-tab${group.code === activeFactor ? ' active' : ''}" data-scale-factor-tab="${esc(group.code)}" role="tab" aria-selected="${group.code === activeFactor ? 'true' : 'false'}">${esc(group.code)} · ${esc(group.name)} <span class="pahp-factor-progress">${pct(group.rows[0]?.factor_weight || 0, 2)}</span></button>`).join('')}</div>
        ${factorGroups.map((group) => {
          const factorWeight = num(group.rows[0]?.factor_weight);
          const localSum = group.rows.reduce((sum, row) => sum + num(row.subfactor_weight), 0);
          const globalSum = group.rows.reduce((sum, row) => sum + num(row.global_weight), 0);
          return `<section class="pahp-factor-panel" data-scale-factor-panel="${esc(group.code)}"${group.code === activeFactor ? '' : ' hidden'}>
            <div class="pahp-locked"><strong>${esc(group.code)} · ${esc(group.name)}</strong><br>Peso del factor Neutral: ${pct(factorWeight)}. Los subfactores de esta pestaña distribuyen internamente ese peso y su suma local debe ser 100%.</div>
            <div class="pahp-table-wrap mt-2"><table class="pahp-table"><thead><tr><th>Subfactor</th><th>Peso factor N</th><th>Peso local N</th><th>Peso global G</th></tr></thead><tbody>${group.rows.map((row) => `<tr><td>${esc(row.subfactor_code)} - ${esc(row.subfactor_name)}</td><td>${pct(row.factor_weight)}</td><td>${pct(row.subfactor_weight)}</td><td><strong>${pct(row.global_weight)}</strong></td></tr>`).join('')}</tbody><tfoot><tr><th>Control ${esc(group.code)}</th><th>${pct(factorWeight)}</th><th>${pct(localSum)}</th><th>${pct(globalSum)}</th></tr></tfoot></table></div>
          </section>`;
        }).join('')}
        <div class="pahp-locked mt-3"><strong>Control general de la base Neutral:</strong> ${state.weights.length} subfactores activos; suma de pesos globales ${pct(totalWeight)}.</div>` : '<div class="pahp-status err">No fue posible construir la base Neutral. Revise los factores activos frente a las matrices guardadas de 7 y 8.</div>'}
      </div>`;
      scaleRoot.querySelectorAll('[data-scale-factor-tab]').forEach((button) => button.addEventListener('click', () => showScaleFactor(button.dataset.scaleFactorTab)));
    }

    function showScaleFactor(code) {
      if (!scaleRoot) return;
      const selected = String(code || '');
      state.activeScaleFactor = selected;
      scaleRoot.querySelectorAll('[data-scale-factor-panel]').forEach((panel) => { panel.hidden = panel.dataset.scaleFactorPanel !== selected; });
      scaleRoot.querySelectorAll('[data-scale-factor-tab]').forEach((button) => {
        const active = button.dataset.scaleFactorTab === selected;
        button.classList.toggle('active', active);
        button.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    }

    function inputPercent(value) {
      if (value === '' || value == null || !Number.isFinite(Number(value))) return '';
      return String(Math.round(Number(value) * 1000000) / 10000).replace('.', ',');
    }

    function readPercent(value) {
      const clean = String(value == null ? '' : value).trim().replace(',', '.');
      if (clean === '') return null;
      const parsed = Number(clean);
      return Number.isFinite(parsed) ? parsed / 100 : null;
    }

    const scoreSteps = [0, 10, 20, 25, 30, 40, 50, 60, 70, 75, 80, 90, 100];

    function incidenceReading(percent) {
      if (percent === 0) return 'Sin incidencia comprobada en este caso';
      if (percent <= 20) return 'Incidencia mínima: efecto marginal';
      if (percent <= 40) return 'Incidencia baja: interviene, pero no es determinante';
      if (percent <= 60) return 'Incidencia media: participación apreciable';
      if (percent <= 80) return 'Incidencia alta: influye significativamente';
      if (percent < 100) return 'Incidencia muy alta: resulta esencial para comprender el caso';
      return 'Incidencia plena: determinante y claramente justificada';
    }

    function observedReading(percent) {
      if (percent === 0) return 'Inexistencia total comprobada de la condición favorable';
      if (percent <= 20) return 'Muy desfavorable: condición casi inexistente';
      if (percent <= 40) return 'Desfavorable: condición débilmente acreditada';
      if (percent <= 60) return 'Intermedio: acreditación parcial o pruebas contrapuestas';
      if (percent <= 80) return 'Favorable: condición suficientemente acreditada';
      if (percent < 100) return 'Muy favorable: soporte probatorio sólido';
      return 'Pleno: condición completamente probada';
    }

    function inverseObservedReading(percent) {
      if (percent === 0) return 'Sin riesgo u oposición comprobada';
      if (percent <= 20) return 'Riesgo mínimo: amenaza marginal para la posesión';
      if (percent <= 40) return 'Riesgo bajo: oposición débil o limitada';
      if (percent <= 60) return 'Riesgo medio: oposición parcial o con efectos discutibles';
      if (percent <= 80) return 'Riesgo alto: oposición relevante y soportada';
      if (percent < 100) return 'Riesgo muy alto: amenaza sólida contra la posesión';
      return 'Riesgo pleno: oposición eficaz o amenaza completamente comprobada';
    }

    function percentSelect(value, attributes, readingFn, label) {
      const current = value === '' || value == null || !Number.isFinite(Number(value)) ? null : Number(value) * 100;
      const values = scoreSteps.slice();
      if (current != null && !values.some((item) => Math.abs(item - current) < 0.000001)) values.push(current);
      values.sort((a, b) => a - b);
      return `<select class="form-select pahp-score-select" ${attributes} aria-label="${esc(label)}">
        <option value=""${current == null ? ' selected' : ''}>Sin calificar — falta emitir el juicio</option>
        ${values.map((percent) => `<option value="${esc(String(percent))}"${current != null && Math.abs(percent - current) < 0.000001 ? ' selected' : ''}>${esc(Number.isInteger(percent) ? percent : Number(percent.toFixed(4)))} % — ${esc(readingFn(percent))}${!scoreSteps.includes(percent) ? ' (valor guardado)' : ''}</option>`).join('')}
      </select>`;
    }

    function natureAcademy(nature) {
      const normalized = String(nature || 'Directa').trim().toLowerCase();
      if (normalized.includes('invers')) {
        return '<div class="pahp-nature-guide"><strong>Variable inversa.</strong> El porcentaje digitado representa riesgo, oposición o amenaza observada. El sistema lo convierte a grado favorable para la posesión con la fórmula D = 1 - riesgo. <strong>Ejemplo:</strong> si la oposición eficaz es 75 %, el D favorable usado en el valor es 25 %.</div>';
      }
      if (normalized.includes('mixt')) {
        return '<div class="pahp-nature-guide"><strong>Variable mixta.</strong> El perito debe integrar los efectos favorables y desfavorables demostrados. <strong>Ejemplo:</strong> la existencia de un proceso no es favorable ni desfavorable por sí sola; se revisan su naturaleza, etapa, pruebas, medidas y efecto concreto sobre la posesión.</div>';
      }
      return '<div class="pahp-nature-guide"><strong>Variable directa.</strong> Un porcentaje alto representa mayor fortaleza posesoria probada. <strong>Ejemplo:</strong> mayor duración, publicidad, control material o actos de señor y dueño debidamente soportados justifican un grado mayor.</div>';
    }

    function natureKind(nature) {
      const normalized = String(nature || 'Directa').trim().toLowerCase();
      if (normalized.includes('invers')) return 'Inversa';
      if (normalized.includes('mixt')) return 'Mixta';
      return 'Directa';
    }

    function favorableDegreeFromNature(nature, enteredDegree) {
      const value = Number(enteredDegree);
      if (!Number.isFinite(value)) return value;
      return natureKind(nature) === 'Inversa' ? Math.max(0, Math.min(1, 1 - value)) : value;
    }

    function observedInputLabel(nature) {
      return natureKind(nature) === 'Inversa'
        ? 'Riesgo u oposición observada — exclusivo del perito'
        : 'Grado observado probatorio — exclusivo del perito';
    }

    function observedReadingForNature(nature) {
      return natureKind(nature) === 'Inversa' ? inverseObservedReading : observedReading;
    }

    function degreeConversionFormula(nature) {
      return natureKind(nature) === 'Inversa'
        ? 'D favorable = 1 - riesgo/oposición observada'
        : 'D favorable = grado observado sustentado';
    }

    function setPercentSelectValue(select, percent) {
      if (!select) return;
      const normalized = Number(percent);
      if (!Number.isFinite(normalized)) return;
      const value = String(Math.max(0, Math.min(100, normalized)));
      if (![...select.options].some((option) => option.value === value)) {
        select.appendChild(new Option(`${Number(normalized.toFixed(4))} % — valor convertido`, value));
      }
      select.value = value;
    }

    function convertLegacyInverseRatings() {
      if (!ratingRoot) return;
      let converted = 0;
      ratingRoot.querySelectorAll('[data-rating-code]').forEach((box) => {
        const code = String(box.dataset.ratingCode || '').toUpperCase();
        const row = state.weights.find((item) => String(item.subfactor_code || '').toUpperCase() === code);
        if (natureKind(row?.nature) !== 'Inversa') return;
        const select = box.querySelector('[data-field="observed_degree"]');
        const current = readPercent(select?.value);
        if (current == null || !Number.isFinite(Number(current))) return;
        const convertedPercent = (1 - Number(current)) * 100;
        setPercentSelectValue(select, convertedPercent);
        converted += 1;
        refreshSubfactorResult(box);
      });
      collectRatings();
      refreshLiveSummary();
      refreshResultPreview();
      updateFactorProgress();
      setStatus(ratingRoot, converted
        ? `Se convirtieron ${converted} calificaciones inversas en pantalla: valor favorable anterior -> riesgo/oposición observado. Revise antes de guardar.`
        : 'No se encontraron calificaciones inversas completas para convertir.', converted ? 'ok' : 'warn');
    }

    function ratingAcademy() {
      return `<section class="pahp-academy">
        <h5>Academia para orientar la calificación</h5>
        <p>En este numeral se califican <strong>dos ámbitos diferentes</strong>. No se vuelven a ponderar los factores y subfactores de 7 y 8.</p>
        <div class="pahp-scope">
          <div><strong>Ámbito 1 — Incidencia en el caso.</strong><br>Responde: “¿Qué tanto interviene este subfactor en el reconocimiento económico de la posesión para este expediente?”. La califican individualmente los consultores y el perito responsable. Todas las opiniones tienen el mismo peso y forman el promedio de incidencia.</div>
          <div><strong>Ámbito 2 — Lectura probatoria del perito.</strong><br>En variables directas y mixtas responde qué tan favorable se encuentra probado el subfactor. En variables inversas responde qué tan probado está el riesgo u oposición y el sistema calcula el complemento favorable. No entra en el promedio de consenso; el D favorable es la intensidad que multiplica el peso global Neutral.</div>
        </div>
        <div class="pahp-locked"><strong>Origen del dato:</strong> I<sub>i</sub> = promedio aritmético de las incidencias de todos los consultores y del perito responsable, usado como control de consenso. D<sub>i</sub> = grado favorable sustentado por el perito. En variables inversas se calcula como 1 menos el riesgo u oposición observada. Aporte económico = peso global Neutral × D<sub>i</sub>.</div>
        <div class="pahp-table-wrap"><table class="pahp-table"><thead><tr><th>Dato digitado</th><th>Lectura en variables directas y mixtas</th><th>Lectura en variables inversas</th></tr></thead><tbody>
          <tr><td>0 %</td><td>Inexistencia total comprobada de la condición favorable.</td><td>Sin riesgo u oposición comprobada; D favorable = 100 %.</td></tr>
          <tr><td>1 %–20 %</td><td>Muy desfavorable o casi inexistente.</td><td>Riesgo mínimo; D favorable alto.</td></tr>
          <tr><td>21 %–40 %</td><td>Desfavorable y débilmente acreditada.</td><td>Riesgo bajo; D favorable mayoritario.</td></tr>
          <tr><td>41 %–60 %</td><td>Intermedia, parcial o con pruebas contrapuestas.</td><td>Riesgo medio; D favorable intermedio.</td></tr>
          <tr><td>61 %–80 %</td><td>Favorable y suficientemente acreditada.</td><td>Riesgo alto; D favorable bajo.</td></tr>
          <tr><td>81 %–99 %</td><td>Muy favorable, con soporte probatorio sólido.</td><td>Riesgo muy alto; D favorable residual.</td></tr>
          <tr><td>100 %</td><td>Cumplimiento pleno y completamente probado.</td><td>Riesgo pleno; D favorable = 0 %.</td></tr>
        </tbody></table></div>
        <details><summary>Ver guía de incidencia para los consultores</summary>
          <div class="pahp-table-wrap mt-2"><table class="pahp-table"><thead><tr><th>Incidencia</th><th>Lectura orientadora</th></tr></thead><tbody>
            <tr><td>0 %</td><td>Se comprobó que el subfactor no tiene incidencia en el caso.</td></tr><tr><td>1 %–20 %</td><td>Mínima; efecto marginal.</td></tr><tr><td>21 %–40 %</td><td>Baja; interviene, pero no resulta determinante.</td></tr><tr><td>41 %–60 %</td><td>Media; participación apreciable.</td></tr><tr><td>61 %–80 %</td><td>Alta; influye significativamente.</td></tr><tr><td>81 %–99 %</td><td>Muy alta; resulta esencial para comprender el caso.</td></tr><tr><td>100 %</td><td>Plena o determinante, claramente justificada.</td></tr>
          </tbody></table></div>
        </details>
        <details><summary>Ver cómo calificar variables directas, inversas y mixtas</summary>
          ${natureAcademy('Directa')}${natureAcademy('Inversa')}${natureAcademy('Mixta')}
        </details>
        <details open><summary>Ver control estadístico de consenso</summary>
          <p class="mt-2">Este control no es el CR de Saaty, porque aquí no existe una matriz pareada. Sirve para advertir el nivel de acuerdo entre quienes califican la incidencia: promedio, mediana, desviación estándar y diferencia entre el valor mayor y el menor.</p>
          <ul><li><strong>Verde:</strong> diferencia máxima hasta 15 puntos — consenso alto.</li><li><strong>Amarillo:</strong> más de 15 y hasta 30 puntos — revisar criterios.</li><li><strong>Rojo:</strong> más de 30 puntos — dispersión alta; las diferencias deben revisarse y explicarse.</li></ul>
        </details>
        <p class="pahp-muted mt-2"><strong>Importante:</strong> “Sin calificar” significa que el juicio está pendiente. El 0 % solo se usa cuando la inexistencia o falta de incidencia está expresamente comprobada. La fuente, evidencia y justificación técnica continúan siendo obligatorias.</p>
        <p class="pahp-muted"><strong>Transición metodológica:</strong> si una variable inversa fue digitada antes como favorabilidad, debe convertirse antes de cerrar: riesgo observado = 100 % - favorabilidad anterior.</p>
      </section>`;
    }

    function incidenceParticipants() {
      const consultants = (Array.isArray(cfg.consultants) ? cfg.consultants : []).map((person, index) => ({
        id: consultantId(person, index), name: person.nombre_perito || `Consultor ${index + 1}`, role: 'Consultor'
      }));
      const responsible = state.responsible.filter((person) => String(person?.nombre || person?.nombre_perito || '').trim()).map((person, index) => ({
        id: responsibleIncidenceId(person, index), name: person.nombre || person.nombre_perito, role: 'Perito responsable'
      }));
      return [...consultants, ...responsible];
    }

    function consensusStats(values) {
      const clean = values.filter((value) => value != null && Number.isFinite(Number(value))).map(Number);
      if (!clean.length) return null;
      const sorted = clean.slice().sort((a, b) => a - b);
      const mean = clean.reduce((sum, value) => sum + value, 0) / clean.length;
      const middle = Math.floor(sorted.length / 2);
      const median = sorted.length % 2 ? sorted[middle] : (sorted[middle - 1] + sorted[middle]) / 2;
      const standardDeviation = Math.sqrt(clean.reduce((sum, value) => sum + ((value - mean) ** 2), 0) / clean.length);
      const range = sorted[sorted.length - 1] - sorted[0];
      const color = range <= 0.15 ? 'green' : (range <= 0.30 ? 'yellow' : 'red');
      const reading = color === 'green' ? 'Consenso alto' : (color === 'yellow' ? 'Consenso moderado: revisar criterios' : 'Dispersión alta: revisar y explicar diferencias');
      return {mean, median, standardDeviation, range, color, reading, count: clean.length};
    }

    function consensusHtml(participants, incidences, divergenceValue = '') {
      const values = participants.map((participant) => incidences?.[participant.id]);
      const stats = consensusStats(values);
      if (!stats || stats.count < participants.length) return `<div class="pahp-consensus pending" data-consensus><div class="pahp-consensus-head"><span class="pahp-light" aria-hidden="true"></span><strong>SEMÁFORO GRIS — control pendiente</strong></div><div class="pahp-consensus-action">Faltan incidencias. El control se calculará cuando los ${participants.length} participantes —consultores y perito— hayan emitido su opinión.</div></div>`;
      const action = stats.color === 'green'
        ? 'Acción: puede continuar. Las opiniones presentan un nivel alto de convergencia.'
        : (stats.color === 'yellow'
          ? 'Acción: revise que todos hayan usado los mismos antecedentes y entendido igual el subfactor. Puede conservar las diferencias si son técnicamente razonables.'
          : 'ADVERTENCIA CRÍTICA: las opiniones son muy divergentes. Revise los antecedentes comunes y documente obligatoriamente por qué se conservan las diferencias antes de guardar o cerrar.');
      const divergence = stats.color === 'red' ? `<div class="pahp-divergence"><label class="form-label w-100"><strong>Justificación obligatoria de la divergencia</strong><textarea class="form-control is-required" rows="2" data-field="divergence_justification" placeholder="Explique las causas técnicas de la dispersión y por qué se conservan las calificaciones">${esc(divergenceValue)}</textarea></label></div>` : '';
      return `<div class="pahp-consensus ${stats.color}" data-consensus><div class="pahp-consensus-head"><span class="pahp-light" aria-hidden="true"></span><strong>SEMÁFORO ${stats.color === 'green' ? 'VERDE' : (stats.color === 'yellow' ? 'AMARILLO' : 'ROJO')} — ${esc(stats.reading)}</strong></div><div class="pahp-consensus-action">${esc(action)}</div><div class="pahp-consensus-grid mt-2"><span><strong>Participantes</strong><br>${stats.count}</span><span><strong>Promedio</strong><br>${pct(stats.mean, 2)}</span><span><strong>Mediana</strong><br>${pct(stats.median, 2)}</span><span><strong>Desv. estándar</strong><br>${pct(stats.standardDeviation, 2)}</span><span><strong>Diferencia máx.</strong><br>${pct(stats.range, 2)}</span></div><details class="mt-2"><summary><strong>¿Cómo se interpreta?</strong></summary><div class="pahp-muted mt-1">Promedio: valor usado como incidencia consolidada. Mediana: centro resistente a valores extremos. Desviación estándar: separación promedio respecto del consenso. Diferencia máxima: distancia entre la opinión mayor y la menor; determina el color del semáforo.</div></details>${divergence}</div>`;
    }

    function refreshConsensus(box) {
      if (!box) return;
      const participants = incidenceParticipants();
      const incidences = {};
      box.querySelectorAll('[data-consultant-incidence]').forEach((input) => { incidences[String(input.dataset.consultantIncidence || '')] = readPercent(input.value); });
      const existing = box.querySelector('[data-consensus]');
      const savedDivergence = box.querySelector('[data-field="divergence_justification"]')?.value || state.ratings[String(box.dataset.ratingCode || '').toUpperCase()]?.divergence_justification || '';
      if (existing) existing.outerHTML = consensusHtml(participants, incidences, savedDivergence);
    }

    function collectRatings() {
      if (!ratingRoot) return state.ratings;
      ratingRoot.querySelectorAll('[data-rating-code]').forEach((box) => {
        const code = String(box.dataset.ratingCode || '').toUpperCase();
        const consultantIncidence = {};
        box.querySelectorAll('[data-consultant-incidence]').forEach((input) => {
          consultantIncidence[String(input.dataset.consultantIncidence || '')] = readPercent(input.value);
        });
        state.ratings[code] = {
          consultant_incidence: consultantIncidence,
          observed_degree: readPercent(box.querySelector('[data-field="observed_degree"]')?.value),
          evidence: box.querySelector('[data-field="evidence"]')?.value.trim() || '',
          source: box.querySelector('[data-field="source"]')?.value.trim() || '',
          justification: box.querySelector('[data-field="justification"]')?.value.trim() || '',
          divergence_justification: box.querySelector('[data-field="divergence_justification"]')?.value.trim()
            || state.ratings[code]?.divergence_justification || ''
        };
      });
      return state.ratings;
    }

    function missingSupportFields(rating) {
      const missing = [];
      if (!String(rating?.source || '').trim()) missing.push('fuente');
      if (!String(rating?.evidence || '').trim()) missing.push('evidencia observada');
      if (!String(rating?.justification || '').trim()) missing.push('justificacion tecnica');
      return missing;
    }

    function liveRatingCalculation(box) {
      if (!box) return null;
      const code = String(box.dataset.ratingCode || '').toUpperCase();
      const row = state.weights.find((item) => String(item.subfactor_code || '').toUpperCase() === code);
      if (!row) return null;
      const participants = incidenceParticipants();
      const values = [];
      box.querySelectorAll('[data-consultant-incidence]').forEach((input) => values.push(readPercent(input.value)));
      const observedDegree = readPercent(box.querySelector('[data-field="observed_degree"]')?.value);
      const incidencesComplete = participants.length > 0 && values.length === participants.length && values.every((value) => value != null && Number.isFinite(Number(value)));
      if (!incidencesComplete || observedDegree == null || !Number.isFinite(Number(observedDegree))) {
        return {code, row, complete: false, participantCount: participants.length};
      }
      const consultedIncidence = values.reduce((sum, value) => sum + Number(value), 0) / values.length;
      const globalWeight = num(row.global_weight);
      const enteredObservedDegree = Number(observedDegree);
      const favorableDegree = favorableDegreeFromNature(row.nature, enteredObservedDegree);
      const contribution = globalWeight * favorableDegree;
      const supportMissing = missingSupportFields({
        source: box.querySelector('[data-field="source"]')?.value,
        evidence: box.querySelector('[data-field="evidence"]')?.value,
        justification: box.querySelector('[data-field="justification"]')?.value
      });
      const evidenceComplete = supportMissing.length === 0;
      const consensus = consensusStats(values);
      const divergenceComplete = consensus?.color !== 'red' || Boolean(box.querySelector('[data-field="divergence_justification"]')?.value.trim());
      return {
        code,
        row,
        complete: true,
        globalWeight,
        consultedIncidence,
        observedDegree: favorableDegree,
        enteredObservedDegree,
        favorableDegree,
        degreeConversion: {
          nature: natureKind(row.nature),
          entered_observed_degree: enteredObservedDegree,
          favorable_degree: favorableDegree,
          formula: degreeConversionFormula(row.nature)
        },
        contribution,
        evidenceComplete,
        supportMissing,
        divergenceComplete,
        consensus
      };
    }

    function refreshSubfactorResult(box) {
      const target = box?.querySelector('[data-subfactor-result]');
      if (!target) return;
      const calculation = liveRatingCalculation(box);
      if (!calculation?.complete) {
        target.className = 'pahp-subresult';
        target.innerHTML = `<strong>Resultado individual pendiente.</strong> Complete las ${calculation?.participantCount || 0} incidencias y el grado observado del perito para ver el aporte de este subfactor.`;
        return;
      }
      target.className = 'pahp-subresult ready';
      const supportNote = calculation.supportMissing?.length ? `<br><span class="pahp-muted"><strong>Para cerrar falta:</strong> ${esc(calculation.supportMissing.join(', '))}.</span>` : '';
      const conversionText = natureKind(calculation.row?.nature) === 'Inversa'
        ? `Riesgo/oposición observado ${pct(calculation.enteredObservedDegree, 2)}; D favorable usado ${pct(calculation.favorableDegree, 2)}.`
        : `D favorable usado ${pct(calculation.favorableDegree, 2)}.`;
      target.innerHTML = `<strong>Aporte inmediato de este subfactor al coeficiente:</strong><br>Peso global ${pct(calculation.globalWeight, 4)} &times; D favorable ${pct(calculation.favorableDegree, 2)} = <strong>${pct(calculation.contribution, 6)}</strong><br><span class="pahp-muted">${esc(conversionText)} Incidencia promedio del panel: ${pct(calculation.consultedIncidence, 2)}; se usa como control de consenso, no como segundo multiplicador monetario.</span>${supportNote}`;
    }

    function refreshLiveSummary() {
      const target = byId('pahp_live_summary');
      if (!target || !ratingRoot) return;
      const calculations = [...ratingRoot.querySelectorAll('[data-rating-code]')].map(liveRatingCalculation).filter(Boolean);
      const quantitative = calculations.filter((item) => item.complete);
      const documentary = quantitative.filter((item) => item.evidenceComplete && item.divergenceComplete);
      const coefficient = quantitative.reduce((sum, item) => sum + num(item.contribution), 0);
      const allQuantitative = calculations.length > 0 && quantitative.length === calculations.length;
      const baseValue = parseMoney(byId('pahp_base_value')?.value || state.baseDraft.value || state.saved?.payload?.base?.value || 0);
      const valueResult = baseValue > 0 ? baseValue * coefficient : null;
      target.innerHTML = `<div class="pahp-live-summary"><strong>Tablero inmediato del cierre pericial</strong><div class="pahp-live-grid"><div><strong>Subfactores calificados</strong><br>${quantitative.length} de ${calculations.length}</div><div><strong>Soporte completo</strong><br>${documentary.length} de ${calculations.length}</div><div><strong>Coeficiente ${allQuantitative ? 'calculado' : 'parcial'}</strong><br>${pct(coefficient, 6)}</div><div><strong>Valor urbano</strong><br>${baseValue > 0 ? money(baseValue) : 'Pendiente'}</div><div><strong>Valor ${allQuantitative && valueResult != null ? 'resultante' : 'provisional incompleto'}</strong><br>${valueResult == null ? 'Pendiente' : money(valueResult)}</div></div><div class="pahp-muted mt-2">${allQuantitative ? (documentary.length === calculations.length ? 'La calificación y sus soportes están completos. Revise el resultado final y proceda a cerrar la versión.' : 'El cálculo cuantitativo está completo, pero faltan fuentes, evidencias, justificaciones o explicaciones de semáforos rojos.') : 'El coeficiente y el valor mostrados son parciales: el cierre permanece bloqueado hasta calificar todos los subfactores.'}</div></div>`;
    }

    function ratingArticleHtml(row, participants) {
      const code = String(row.subfactor_code || '').toUpperCase();
      const rating = state.ratings[code] || {};
      const incidences = rating.consultant_incidence && typeof rating.consultant_incidence === 'object' ? rating.consultant_incidence : {};
      return `<article class="pahp-rating" data-rating-code="${esc(code)}">
        <h5>${esc(row.factor_code)} / ${esc(code)} - ${esc(row.subfactor_name)}</h5>
        <div class="pahp-muted"><strong>Naturaleza:</strong> ${esc(row.nature)} | <strong>Peso global Neutral:</strong> ${pct(row.global_weight, 4)}</div>
        <p><strong>Definición:</strong> ${esc(row.definition || 'Pendiente de documentar.')}</p>
        <p><strong>Evidencia requerida:</strong> ${esc(row.required_evidence || 'Pendiente de documentar.')}<br><strong>Método:</strong> ${esc(row.observation_method || 'Pendiente de documentar.')}<br><strong>Limitaciones:</strong> ${esc(row.limitations || 'Sin limitación registrada.')}</p>
        ${natureAcademy(row.nature)}
        <div class="pahp-table-wrap"><table class="pahp-table"><thead><tr><th>Participante y ámbito</th><th>Incidencia individual en el caso (%)</th></tr></thead><tbody>${participants.map((participant) => `<tr><td>${esc(participant.name)} <span class="pahp-role">${esc(participant.role)}</span></td><td>${percentSelect(incidences[participant.id], `data-consultant-incidence="${esc(participant.id)}"`, incidenceReading, `Incidencia individual de ${participant.role}`)}</td></tr>`).join('')}</tbody></table></div>
        ${consensusHtml(participants, incidences, rating.divergence_justification || '')}
        <div class="pahp-grid-3">
          <label class="form-label">${esc(observedInputLabel(row.nature))}${percentSelect(rating.observed_degree, 'data-field="observed_degree"', observedReadingForNature(row.nature), 'Grado observado y lectura probatoria')}</label>
          <label class="form-label">Fuente<input class="form-control" data-field="source" value="${esc(rating.source || '')}" placeholder="Documento, visita, entidad, folio..."></label>
          <label class="form-label">Evidencia observada<textarea class="form-control" rows="2" data-field="evidence" placeholder="Hecho verificable y soporte">${esc(rating.evidence || '')}</textarea></label>
        </div>
        <label class="form-label w-100">Justificación técnica<textarea class="form-control" rows="2" data-field="justification" placeholder="Explique por qué la evidencia sustenta el grado observado">${esc(rating.justification || '')}</textarea></label>
        <div class="pahp-subresult" data-subfactor-result></div>
      </article>`;
    }

    function lockRatingEditing() {
      if (!ratingRoot) return;
      ratingRoot.querySelectorAll('[data-rating-code] input, [data-rating-code] select, [data-rating-code] textarea').forEach((control) => { control.disabled = true; });
      byId('pahp_convert_inverse_legacy')?.setAttribute('disabled', 'disabled');
    }

    function ratingFactorGroups() {
      const groups = [];
      const indexed = new Map();
      state.weights.forEach((row) => {
        const code = String(row.factor_code || '').toUpperCase();
        if (!indexed.has(code)) {
          const group = {code, name: row.factor_name || code, rows: []};
          indexed.set(code, group);
          groups.push(group);
        }
        indexed.get(code).rows.push(row);
      });
      return groups;
    }

    function updateFactorProgress() {
      if (!ratingRoot) return;
      ratingRoot.querySelectorAll('[data-factor-panel]').forEach((panel) => {
        const calculations = [...panel.querySelectorAll('[data-rating-code]')].map(liveRatingCalculation).filter(Boolean);
        const complete = calculations.filter((item) => item.complete && item.evidenceComplete && item.divergenceComplete).length;
        const label = ratingRoot.querySelector(`[data-factor-progress="${CSS.escape(panel.dataset.factorPanel || '')}"]`);
        if (label) label.textContent = `${complete}/${calculations.length}`;
      });
    }

    function showRatingFactor(code, scroll = false) {
      if (!ratingRoot) return;
      const selected = String(code || '');
      state.activeRatingFactor = selected;
      ratingRoot.querySelectorAll('[data-factor-panel]').forEach((panel) => { panel.hidden = panel.dataset.factorPanel !== selected; });
      ratingRoot.querySelectorAll('[data-factor-tab]').forEach((button) => {
        const active = button.dataset.factorTab === selected;
        button.classList.toggle('active', active);
        button.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      if (scroll) ratingRoot.scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    function renderRatingsLegacy() {
      if (!ratingRoot) return;
      const participants = incidenceParticipants();
      if (!state.weights.length) {
        ratingRoot.innerHTML = '<div class="pahp-card"><h4 class="pahp-title">9.2 Calificación pericial y resultado final</h4><div class="pahp-status err">No hay ponderaciones Neutral compatibles y consistentes en los numerales 7 y 8. El sistema no borra ni completa datos: revise que todos los consultores hayan guardado matrices de la misma version.</div></div>';
        return;
      }
      ratingRoot.innerHTML = `<div class="pahp-card"><h4 class="pahp-title">9.2 Calificación pericial y resultado final</h4>
        <div class="pahp-status info"><strong>Este es el cierre cualitativo del caso.</strong> Cada consultor y el perito responsable indican qué porcentaje de incidencia atribuyen al subfactor. El sistema obtiene el promedio aritmético de todos. Separadamente, el perito registra el grado realmente observado y lo sustenta con evidencia, fuente y justificación.</div>
        <p class="pahp-muted">No hay una segunda matriz AHP, categorias adicionales ni porcentajes precargados. Un campo vacio permanece vacio y bloquea el cierre.</p>
        ${ratingAcademy()}
        <div class="pahp-locked"><strong>Perito(s) responsable(s) registrados en el numeral 6:</strong><br>${state.responsible.filter((row) => String(row?.nombre || '').trim()).map((row) => esc(row.nombre)).join('<br>') || 'Pendiente de registrar'}</div>
        <div class="pahp-status info" data-pahp-status>Fórmula por subfactor: peso global Neutral × D favorable. En inversas, D favorable es el complemento del riesgo u oposición observada. La incidencia promedio de consultores y perito queda como control de consenso.</div>
        <div class="pahp-actions pahp-no-print">${state.saved?.status === 'closed' ? '<button type="button" class="btn btn-primary" id="pahp_reopen_rating">Crear nuevo borrador editable</button>' : '<button type="button" class="btn btn-outline-warning" id="pahp_convert_inverse_legacy">Convertir inversas digitadas antes como favorabilidad</button>'}</div>
        <div id="pahp_live_summary"></div>
        ${state.weights.map((row) => {
          const code = String(row.subfactor_code || '').toUpperCase(); const rating = state.ratings[code] || {};
          const incidences = rating.consultant_incidence && typeof rating.consultant_incidence === 'object' ? rating.consultant_incidence : {};
          return `<article class="pahp-rating" data-rating-code="${esc(code)}">
            <h5>${esc(row.factor_code)} / ${esc(code)} - ${esc(row.subfactor_name)}</h5>
            <div class="pahp-muted"><strong>Naturaleza:</strong> ${esc(row.nature)} | <strong>Peso global Neutral:</strong> ${pct(row.global_weight, 4)}</div>
            <p><strong>Definicion:</strong> ${esc(row.definition || 'Pendiente de documentar.')}</p>
            <p><strong>Evidencia requerida:</strong> ${esc(row.required_evidence || 'Pendiente de documentar.')}<br><strong>Metodo:</strong> ${esc(row.observation_method || 'Pendiente de documentar.')}<br><strong>Limitaciones:</strong> ${esc(row.limitations || 'Sin limitacion registrada.')}</p>
            ${natureAcademy(row.nature)}
            <div class="pahp-table-wrap"><table class="pahp-table"><thead><tr><th>Participante y ámbito</th><th>Incidencia individual en el caso (%)</th></tr></thead><tbody>${participants.map((participant) => {
              return `<tr><td>${esc(participant.name)} <span class="pahp-role">${esc(participant.role)}</span></td><td>${percentSelect(incidences[participant.id], `data-consultant-incidence="${esc(participant.id)}"`, incidenceReading, `Incidencia individual de ${participant.role}`)}</td></tr>`;
            }).join('')}</tbody></table></div>
            ${consensusHtml(participants, incidences, rating.divergence_justification || '')}
            <div class="pahp-grid-3">
              <label class="form-label">${esc(observedInputLabel(row.nature))}${percentSelect(rating.observed_degree, 'data-field="observed_degree"', observedReadingForNature(row.nature), 'Grado observado y lectura probatoria')}</label>
              <label class="form-label">Fuente<input class="form-control" data-field="source" value="${esc(rating.source || '')}" placeholder="Documento, visita, entidad, folio..."></label>
              <label class="form-label">Evidencia observada<textarea class="form-control" rows="2" data-field="evidence" placeholder="Hecho verificable y soporte">${esc(rating.evidence || '')}</textarea></label>
            </div>
            <label class="form-label w-100">Justificacion tecnica<textarea class="form-control" rows="2" data-field="justification" placeholder="Explique por que la evidencia sustenta el grado observado">${esc(rating.justification || '')}</textarea></label>
            <div class="pahp-subresult" data-subfactor-result></div>
          </article>`;
        }).join('')}
        <div class="pahp-actions pahp-no-print"><button type="button" class="btn btn-outline-primary" id="pahp_preview">Actualizar cálculo completo</button></div></div>`;
      if (state.saved?.status === 'closed') {
        lockRatingEditing();
      }
      ratingRoot.querySelectorAll('[data-rating-code]').forEach(refreshSubfactorResult);
      refreshLiveSummary();
      ratingRoot.addEventListener('change', (event) => {
        const box = event.target.closest('[data-rating-code]');
        if (!box) return;
        if (event.target.matches('[data-consultant-incidence]')) refreshConsensus(box);
        refreshSubfactorResult(box);
        refreshLiveSummary();
        scheduleDraftAutosave();
      });
      ratingRoot.addEventListener('input', (event) => {
        if (event.target.closest('[data-rating-code]')) {
          refreshLiveSummary();
          scheduleDraftAutosave();
        }
      });
      byId('pahp_convert_inverse_legacy')?.addEventListener('click', convertLegacyInverseRatings);
      byId('pahp_reopen_rating')?.addEventListener('click', reopenResultAsDraft);
      byId('pahp_preview')?.addEventListener('click', () => { collectRatings(); renderResult(); });
    }

    function renderRatings() {
      if (!ratingRoot) return;
      const participants = incidenceParticipants();
      const factorGroups = ratingFactorGroups();
      if (!state.weights.length) {
        ratingRoot.innerHTML = '<div class="pahp-card"><h4 class="pahp-title">9.2 Calificación pericial por factor</h4><div class="pahp-status err">No hay ponderaciones Neutral compatibles y consistentes en los numerales 7 y 8. El sistema no borra ni completa datos: revise que todos los consultores hayan guardado matrices de la misma versión.</div></div>';
        return;
      }
      const activeFactor = factorGroups.some((group) => group.code === state.activeRatingFactor) ? state.activeRatingFactor : factorGroups[0]?.code;
      state.activeRatingFactor = activeFactor;
      ratingRoot.innerHTML = `<div class="pahp-card"><h4 class="pahp-title">9.2 Calificación pericial por factor</h4>
        <div class="pahp-status info"><strong>Este es el cierre cualitativo del caso.</strong> Use las subpestañas para calificar por bloques. Cada consultor y el perito indican la incidencia; separadamente, el perito registra la lectura probatoria que sustenta el D favorable.</div>
        <p class="pahp-muted">Los campos de los demás factores permanecen en la página al cambiar de subpestaña y no se borran. Un campo vacío bloquea el cierre del numeral 9.</p>
        ${ratingAcademy()}
        <div class="pahp-locked"><strong>Perito(s) responsable(s) registrados en el numeral 6:</strong><br>${state.responsible.filter((row) => String(row?.nombre || '').trim()).map((row) => esc(row.nombre)).join('<br>') || 'Pendiente de registrar'}</div>
        <div class="pahp-status info" data-pahp-status>Fórmula por subfactor: peso global Neutral × D favorable. En inversas, D favorable es el complemento del riesgo u oposición observada. La incidencia promedio queda como control de consenso.</div>
        <div class="pahp-actions pahp-no-print">${state.saved?.status === 'closed' ? '<button type="button" class="btn btn-primary" id="pahp_reopen_rating">Crear nuevo borrador editable</button>' : '<button type="button" class="btn btn-outline-warning" id="pahp_convert_inverse_legacy">Convertir inversas digitadas antes como favorabilidad</button>'}</div>
        <div id="pahp_live_summary"></div>
        <div class="pahp-factor-tabs" role="tablist" aria-label="Factores de la calificación">${factorGroups.map((group) => `<button type="button" class="pahp-factor-tab${group.code === activeFactor ? ' active' : ''}" data-factor-tab="${esc(group.code)}" role="tab" aria-selected="${group.code === activeFactor ? 'true' : 'false'}">${esc(group.code)} · ${esc(group.name)} <span class="pahp-factor-progress" data-factor-progress="${esc(group.code)}">0/${group.rows.length}</span></button>`).join('')}</div>
        ${factorGroups.map((group, index) => `<section class="pahp-factor-panel" data-factor-panel="${esc(group.code)}"${group.code === activeFactor ? '' : ' hidden'}><div class="pahp-locked"><strong>${esc(group.code)} · ${esc(group.name)}</strong><br>${group.rows.length} subfactor${group.rows.length === 1 ? '' : 'es'} por calificar en este bloque.</div>${group.rows.map((row) => ratingArticleHtml(row, participants)).join('')}<div class="pahp-factor-nav pahp-no-print"><button type="button" class="btn btn-outline-primary" data-factor-prev${index === 0 ? ' disabled' : ''}>← Factor anterior</button><span><strong>Factor ${index + 1} de ${factorGroups.length}</strong></span><button type="button" class="btn btn-primary" data-factor-next${index === factorGroups.length - 1 ? ' disabled' : ''}>Siguiente factor →</button></div></section>`).join('')}
        <div class="pahp-actions pahp-no-print"><button type="button" class="btn btn-outline-primary" id="pahp_preview">Actualizar cálculo completo</button><button type="button" class="btn btn-primary" id="pahp_go_result">Ir a 9.3 · Resultado técnico</button></div></div>`;
      if (state.saved?.status === 'closed') lockRatingEditing();
      ratingRoot.querySelectorAll('[data-rating-code]').forEach(refreshSubfactorResult);
      refreshLiveSummary();
      updateFactorProgress();
      showRatingFactor(activeFactor);
      ratingRoot.querySelectorAll('[data-factor-tab]').forEach((button) => button.addEventListener('click', () => showRatingFactor(button.dataset.factorTab)));
      ratingRoot.querySelectorAll('[data-factor-panel]').forEach((panel, index) => {
        panel.querySelector('[data-factor-prev]')?.addEventListener('click', () => showRatingFactor(factorGroups[index - 1]?.code, true));
        panel.querySelector('[data-factor-next]')?.addEventListener('click', () => showRatingFactor(factorGroups[index + 1]?.code, true));
      });
      ratingRoot.addEventListener('change', (event) => {
        const box = event.target.closest('[data-rating-code]');
        if (!box) return;
        if (event.target.matches('[data-consultant-incidence]')) refreshConsensus(box);
        refreshSubfactorResult(box); refreshLiveSummary(); updateFactorProgress();
        scheduleDraftAutosave();
      });
      ratingRoot.addEventListener('input', (event) => {
        if (event.target.closest('[data-rating-code]')) { refreshLiveSummary(); updateFactorProgress(); scheduleDraftAutosave(); }
      });
      byId('pahp_convert_inverse_legacy')?.addEventListener('click', convertLegacyInverseRatings);
      byId('pahp_reopen_rating')?.addEventListener('click', reopenResultAsDraft);
      byId('pahp_preview')?.addEventListener('click', () => { collectRatings(); renderResult(); });
      byId('pahp_go_result')?.addEventListener('click', () => document.querySelector('[data-vc-group="g9"] [data-tab="tab_comparables_ratio"]')?.click());
    }

    function preview() {
      collectRatings();
      const base = collectBaseDraft() || state.baseDraft || {};
      const baseMissing = baseRequiredMissing(base);
      if (baseMissing.length) return {error: requiredDataMessage(baseMissing)};
      if (!state.weights.length) return {error: 'Faltan ponderaciones Neutral completas de 7 y 8.'};
      const participantIds = incidenceParticipants().map((participant) => participant.id);
      if (!participantIds.length) return {error: 'Registre consultores y perito responsable en el numeral 6.'};
      let sum = 0; let k = 0; const rows = [];
      for (const row of state.weights) {
        const code = String(row.subfactor_code || '').toUpperCase(); const rating = state.ratings[code];
        const supportMissing = missingSupportFields(rating);
        if (!rating || supportMissing.length) return {error: `Falta ${supportMissing.join(', ')} de ${code}.`};
        const values = [];
        for (const consultantIdValue of participantIds) {
          const incidence = rating.consultant_incidence?.[consultantIdValue];
          if (incidence == null || !Number.isFinite(Number(incidence))) return {error: `Falta la incidencia de un consultor o del perito responsable en ${code}.`};
          if (Number(incidence) < 0 || Number(incidence) > 1) return {error: `La incidencia de ${code} debe estar entre 0 y 100 %.`};
          values.push(Number(incidence));
        }
        const observedDegree = rating.observed_degree;
        if (observedDegree == null || !Number.isFinite(Number(observedDegree))) return {error: `Falta el grado observado de ${code}.`};
        if (Number(observedDegree) < 0 || Number(observedDegree) > 1) return {error: `El grado observado de ${code} debe estar entre 0 y 100 %.`};
        const consultedIncidence = values.reduce((total, value) => total + value, 0) / values.length;
        const consensus = consensusStats(values);
        if (consensus?.color === 'red' && !String(rating.divergence_justification || '').trim()) {
          return {error: `El semáforo de ${code} está en rojo. Explique técnicamente la divergencia antes de guardar o cerrar.`};
        }
        const enteredObservedDegree = Number(observedDegree);
        const favorableDegree = favorableDegreeFromNature(row.nature, enteredObservedDegree);
        const g = num(row.global_weight); const contribution = g * favorableDegree;
        sum += g; k += contribution; rows.push({
          ...row,
          ...rating,
          nature: natureKind(row.nature),
          consulted_incidence: consultedIncidence,
          observed_degree: favorableDegree,
          entered_observed_degree: enteredObservedDegree,
          favorable_degree: favorableDegree,
          degree_conversion: {
            nature: natureKind(row.nature),
            entered_observed_degree: enteredObservedDegree,
            favorable_degree: favorableDegree,
            formula: degreeConversionFormula(row.nature)
          },
          consensus,
          contribution,
          recovered_intensity_applied: false
        });
      }
      if (Math.abs(sum - 1) > 0.001) return {error: `Los pesos globales suman ${dec(sum, 8)}, no 1.`};
      const baseValue = parseMoney(base.value || 0);
      return {method: 'subfactor_favorable_degree_by_nature_v3', coefficient: k, affectation: k, complement: 1 - k, base_value: baseValue, possession_value: baseValue * k, remaining_value: baseValue * (1 - k), global_weight_sum: sum, rows};
    }

    function resultTable(result) {
      if (!result?.rows?.length) return '';
      return `<div class="pahp-table-wrap"><table class="pahp-table"><thead><tr><th>Factor / subfactor</th><th>Naturaleza</th><th>Peso global N</th><th>Incidencia promedio panel + perito</th><th>Consenso</th><th>Dato ingresado por perito</th><th>D favorable usado</th><th>Aporte efectivo</th></tr></thead><tbody>
        ${result.rows.map((row) => `<tr><td>${esc(row.factor_code)} / ${esc(row.subfactor_code)} - ${esc(row.subfactor_name)}</td><td>${esc(row.nature || 'Directa')}</td><td>${pct(row.global_weight)}</td><td>${pct(row.consulted_incidence)}</td><td>${esc(row.consensus?.reading || 'Calculado al cerrar')}<br><span class="pahp-muted">Rango: ${row.consensus?.range == null ? '—' : pct(row.consensus.range, 2)}</span></td><td>${pct(row.entered_observed_degree ?? row.observed_degree)}</td><td>${pct(row.favorable_degree ?? row.observed_degree)}</td><td>${pct(row.contribution, 6)}</td></tr>`).join('')}
        </tbody><tfoot><tr><th>Total</th><th></th><th>${pct(result.global_weight_sum)}</th><th colspan="4">Coeficiente de afectación</th><th>${pct(result.coefficient, 6)}</th></tr></tfoot></table></div>`;
    }

    function resultDiagnostics(result) {
      const rows = Array.isArray(result?.rows) ? result.rows : [];
      if (!rows.length) return '';
      const neutralPotential = rows.reduce((sum, row) => sum + num(row.global_weight), 0);
      const weightedIncidence = neutralPotential > 0
        ? rows.reduce((sum, row) => sum + num(row.global_weight) * num(row.consulted_incidence), 0) / neutralPotential
        : 0;
      const weightedDegree = neutralPotential > 0
        ? rows.reduce((sum, row) => sum + num(row.global_weight) * num(row.favorable_degree ?? row.observed_degree), 0) / neutralPotential
        : 0;
      const coefficient = num(result.coefficient);
      const difference = Math.max(0, neutralPotential - coefficient);
      return `<div class="pahp-locked mt-3"><strong>Control de lectura del coeficiente:</strong><br>Los pesos Neutral de factores y subfactores distribuyen el ${pct(neutralPotential)} del potencial metodológico; no son el coeficiente final. El coeficiente efectivo es ${pct(coefficient, 4)} porque cada peso se multiplica por el D favorable sustentado en cada subfactor. En variables inversas, D favorable es el complemento del riesgo u oposición observada. La incidencia promedio sirve para auditar consenso del panel.</div>
        <div class="pahp-table-wrap mt-2"><table class="pahp-table"><thead><tr><th>Control</th><th>Resultado</th></tr></thead><tbody>
          <tr><td>Potencial Neutral ponderado</td><td>${pct(neutralPotential)}</td></tr>
          <tr><td>Incidencia promedio ponderada (control, no multiplicador)</td><td>${pct(weightedIncidence, 4)}</td></tr>
          <tr><td>D favorable ponderado por subfactor</td><td>${pct(weightedDegree, 4)}</td></tr>
          <tr><td>Coeficiente efectivo C = Σ(G × D)</td><td><strong>${pct(coefficient, 6)}</strong></td></tr>
          <tr><td>Diferencia frente al potencial Neutral</td><td>${pct(difference, 4)}</td></tr>
        </tbody></table></div>`;
    }

    function resultSummary(result) {
      return `<div class="pahp-grid-3">
        <div class="pahp-locked"><strong>Coeficiente de afectacion</strong><br>${pct(result.coefficient, 4)}</div>
        <div class="pahp-locked"><strong>Complemento no afectado</strong><br>${pct(result.complement ?? (1 - num(result.coefficient)), 4)}</div>
        <div class="pahp-locked"><strong>Valor resultante de la afectacion posesoria</strong><br>${money(result.possession_value)}</div>
      </div>`;
    }

    function formulaBlock() {
      return '<div class="pahp-locked mt-3"><strong>Fórmulas autoritativas y origen:</strong> G<sub>i</sub> = peso Neutral del factor × peso Neutral local del subfactor, proveniente de 7 y 8; I<sub>i</sub> = promedio aritmético de las incidencias de los consultores y del perito responsable, usado como control de consenso; D<sub>i</sub> = grado favorable sustentado por subfactor. Directas y mixtas: D = grado observado. Inversas: D = 1 - riesgo/oposición observada. C = &Sigma;(G<sub>i</sub> × D<sub>i</sub>); valor resultante = avalúo urbano digitado × C. El cálculo conserva precisión completa y solo redondea al presentar.</div>';
    }

    function isCurrentResult(result) {
      return result?.method === 'subfactor_favorable_degree_by_nature_v3' && Boolean(result?.rows?.length) && result.rows.every((row) =>
        row && typeof row.consultant_incidence === 'object'
        && Number.isFinite(Number(row.consulted_incidence))
        && Number.isFinite(Number(row.favorable_degree ?? row.observed_degree))
      );
    }

    function refreshResultPreview() {
      const previewRoot = byId('pahp_result_preview');
      if (!previewRoot || state.saved?.status === 'closed') return;
      const calculated = preview();
      if (calculated.error) {
        previewRoot.innerHTML = formulaBlock() + `<div class="pahp-status warn">${esc(calculated.error)}</div>`;
        setStatus(resultRoot, calculated.error, 'warn');
        return;
      }
      previewRoot.innerHTML = formulaBlock() + resultSummary(calculated) + resultDiagnostics(calculated) + resultTable(calculated);
      setStatus(resultRoot, 'Datos base y soporte completos en la previsualización. Cierre para versionar el resultado en el servidor.', 'info');
    }

    function renderResult() {
      if (!resultRoot) return;
      collectBaseDraft();
      const payload = state.saved?.payload || {};
      const closed = state.saved?.status === 'closed';
      const base = closed ? (payload.base || {}) : state.baseDraft;
      const authoritative = closed && isCurrentResult(payload.result) ? payload.result : null;
      const legacyClosed = closed && payload.result?.rows?.length && !authoritative;
      resultRoot.innerHTML = `<div class="pahp-card"><h4 class="pahp-title">9.3 Resultado técnico y afectación final</h4>
        <p class="pahp-muted">El valor urbano es digitado y autoritativo. La referencia vinculada es solo trazabilidad y nunca sobrescribe el monto.</p>
        <div class="pahp-grid-3">
          <label class="form-label">Valor del avaluo urbano (COP)<input id="pahp_base_value" class="form-control" inputmode="decimal" value="${esc(moneyInput(base.value || ''))}"${closed ? ' readonly' : ''}></label>
          <label class="form-label">Fecha del avaluo urbano<input id="pahp_base_date" type="date" class="form-control" value="${esc(base.date || '')}"${closed ? ' readonly' : ''}></label>
          <label class="form-label">Fuente<input id="pahp_base_source" class="form-control" value="${esc(base.source || '')}" placeholder="Perito o entidad emisora"${closed ? ' readonly' : ''}></label>
          <label class="form-label">Numero / referencia del informe<input id="pahp_base_report" class="form-control" value="${esc(base.report_reference || '')}"${closed ? ' readonly' : ''}></label>
          <label class="form-label">Vinculo opcional al avaluo urbano<input id="pahp_base_link" class="form-control" value="${esc(base.linked_key || '')}" placeholder="Solo referencia; no importa valores"${closed ? ' readonly' : ''}></label>
          <div class="pahp-locked"><strong>Caso activo</strong><br>${esc(cfg.avaluoKey || 'Sin avaluo vinculado')}</div>
        </div>
        <div id="pahp_result_preview" class="mt-3"></div>
        <div class="pahp-actions pahp-no-print">${closed
          ? `<button type="button" class="btn btn-outline-secondary" id="pahp_reopen">Crear nuevo borrador desde esta version</button>`
          : `<button type="button" class="btn btn-outline-primary" id="pahp_save_draft">Guardar borrador</button><button type="button" class="btn btn-primary" id="pahp_close">Cerrar y versionar resultado</button>`}</div>
        <div class="pahp-status ${state.saved?.validation_error || legacyClosed ? 'warn' : 'info'}" data-pahp-status>${esc(state.saved?.validation_error || (legacyClosed ? 'La version cerrada corresponde al metodo anterior. Se conserva como legado; cree un nuevo borrador para aplicar la metodologia vigente.' : (closed ? `Version ${state.saved.result_version} cerrada el ${state.saved.closed_at || ''}.` : 'La previsualizacion del navegador no sustituye el recalculo del servidor.')))}</div>
      </div>`;
      const previewRoot = byId('pahp_result_preview');
      if (authoritative) previewRoot.innerHTML = formulaBlock() + resultSummary(authoritative) + resultDiagnostics(authoritative) + resultTable(authoritative);
      else if (legacyClosed) previewRoot.innerHTML = formulaBlock() + '<div class="pahp-status warn"><strong>Resultado historico archivado como legado.</strong> Sus categorias o intensidades antiguas no se convierten en incidencias validas ni se muestran como resultado vigente.</div>';
      else refreshResultPreview();
      async function save(action) {
        collectRatings();
        collectBaseDraft();
        try {
          setStatus(resultRoot, action === 'close' ? 'Recalculando y cerrando en el servidor...' : 'Guardando borrador...', 'info');
          const data = await post(cfg.saveResultUrl, draftPayload(action));
          state.saved = data.resultado || {}; window.PosesionAHPV2Config.savedResult = clone(state.saved);
          state.baseDraft = clone(state.saved?.payload?.base || state.baseDraft);
          lastDraftSignature = JSON.stringify({
            ratings: state.ratings,
            responsible: state.responsible,
            base: state.baseDraft
          });
          setStatus(resultRoot, data.mensaje, 'ok'); renderRatings(); renderResult(); renderReport();
        } catch (error) { setStatus(resultRoot, error.message, 'err'); }
      }
      byId('pahp_save_draft')?.addEventListener('click', () => save('draft'));
      byId('pahp_close')?.addEventListener('click', () => save('close'));
      byId('pahp_reopen')?.addEventListener('click', reopenResultAsDraft);
      byId('pahp_base_value')?.addEventListener('blur', (event) => {
        event.target.value = moneyInput(event.target.value);
        collectBaseDraft();
        refreshLiveSummary();
        scheduleDraftAutosave();
      });
      ['pahp_base_value', 'pahp_base_date', 'pahp_base_source', 'pahp_base_report', 'pahp_base_link'].forEach((id) => {
        byId(id)?.addEventListener('input', () => { collectBaseDraft(); refreshLiveSummary(); refreshResultPreview(); scheduleDraftAutosave(); });
      });
      refreshLiveSummary();
    }

    function defaultNarrative(result) {
      if (!result) return {analysis: '', conclusion: ''};
      return {
        analysis: `La consolidación arroja un coeficiente de afectación posesoria de ${pct(result.coefficient, 4)}. El resultado utiliza los pesos Neutral obtenidos en los numerales 7 y 8 y el D favorable que el perito sustentó para cada subfactor. En variables directas y mixtas el D corresponde al grado observado; en variables inversas corresponde al complemento del riesgo u oposición observada. Por tanto, el porcentaje final no corresponde a una tarifa fija por factor, sino a la suma de aportes individuales G x D. Las incidencias emitidas por los consultores y el perito responsable se conservan como control de consenso del panel.`,
        conclusion: `Aplicado el coeficiente al avalúo urbano adoptado de ${money(result.base_value)}, el valor resultante de la afectación posesoria es ${money(result.possession_value)}. El coeficiente es una adaptación multicriterio propia del encargo y no una tarifa prescrita por la normativa colombiana.`
      };
    }

    function reportValue(value) {
      if (value == null) return '';
      if (typeof value === 'number') return Number.isFinite(value) ? String(value) : '';
      return String(value).trim();
    }

    function firstValue(source, keys) {
      for (const key of keys) {
        const value = reportValue(source?.[key]);
        if (value) return value;
      }
      return '';
    }

    function reportTable(headers, rows, emptyText = 'Sin registros.') {
      if (!rows.length) return `<div class="pahp-report-warning">${esc(emptyText)}</div>`;
      return `<div class="pahp-table-wrap"><table class="pahp-table"><thead><tr>${headers.map((h) => `<th>${esc(h)}</th>`).join('')}</tr></thead><tbody>${rows.map((row) => `<tr>${row.map((cell) => `<td>${cell == null || cell === '' ? '—' : String(cell)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
    }

    function factorRows(rows) {
      const factors = new Map();
      (Array.isArray(rows) ? rows : []).forEach((row) => {
        const code = reportValue(row.factor_code);
        if (!code || factors.has(code)) return;
        factors.set(code, row);
      });
      return [...factors.values()];
    }

    function reportSnapshot(payload) {
      const frozen = payload?.report_snapshot && typeof payload.report_snapshot === 'object' ? payload.report_snapshot : {};
      return {
        case_metadata: frozen.case_metadata && typeof frozen.case_metadata === 'object' ? frozen.case_metadata : (cfg.caseInfo || {}),
        case_details: frozen.case_details && typeof frozen.case_details === 'object' ? frozen.case_details : (cfg.caseDetails || {}),
        context: frozen.context && typeof frozen.context === 'object' ? frozen.context : (cfg.context || {}),
        consultants: Array.isArray(frozen.consultants) ? frozen.consultants : (Array.isArray(cfg.consultants) ? cfg.consultants : []),
        individual_evaluations: Array.isArray(frozen.individual_evaluations) ? frozen.individual_evaluations : (Array.isArray(cfg.individualEvaluations) ? cfg.individualEvaluations : []),
        checklist: frozen.checklist && typeof frozen.checklist === 'object' ? frozen.checklist : (cfg.checklist && typeof cfg.checklist === 'object' ? cfg.checklist : []),
        captured_at: reportValue(frozen.captured_at)
      };
    }

    function identificationTable(snapshot, payload) {
      const meta = snapshot.case_metadata || {};
      const detail = snapshot.case_details || {};
      const base = payload.base || {};
      const fields = [
        ['Clave del avalúo', firstValue(meta, ['clave']) || state.saved.avaluo_clave || cfg.avaluoKey],
        ['Código / expediente', firstValue(detail, ['codigo_caso']) || firstValue(meta, ['codigo'])],
        ['Consecutivo', firstValue(meta, ['consecutivo'])],
        ['Solicitante', firstValue(detail, ['solicitante_nombre']) || firstValue(meta, ['solicitante'])],
        ['Destinatario', firstValue(meta, ['destinatario'])],
        ['Finalidad', firstValue(detail, ['finalidad_dictamen']) || firstValue(meta, ['finalidad'])],
        ['Proceso', firstValue(detail, ['tipo_proceso'])],
        ['Radicado', firstValue(detail, ['radicado'])],
        ['Juzgado / despacho', firstValue(detail, ['juzgado'])],
        ['Dirección del inmueble', firstValue(detail, ['direccion_inmueble']) || firstValue(meta, ['direccion'])],
        ['Matrícula inmobiliaria', firstValue(detail, ['matricula_inmobiliaria']) || firstValue(meta, ['matricula'])],
        ['Referencia catastral', firstValue(detail, ['referencia_catastral']) || firstValue(meta, ['referencia_catastral'])],
        ['Informe urbano adoptado', reportValue(base.report_reference)],
        ['Fecha del informe urbano', reportValue(base.date)],
        ['Fuente del valor urbano', reportValue(base.source)],
      ].filter((row) => reportValue(row[1]) !== '');
      return reportTable(['Dato', 'Información'], fields.map(([label, value]) => [esc(label), esc(value)]), 'No se encontraron datos estructurados del encargo vinculado.');
    }

    function expertsTable(snapshot, responsible) {
      const rows = [];
      (snapshot.consultants || []).forEach((person) => {
        const name = firstValue(person, ['nombre_perito', 'nombre']);
        if (!name) return;
        rows.push([
          esc(name),
          esc(firstValue(person, ['profesion', 'especialidad'])),
          esc(firstValue(person, ['rol', 'tipo_evaluador']) || 'Consultado / panel AHP'),
          esc(firstValue(person, ['registro', 'numero_documento'])),
        ]);
      });
      (responsible || []).forEach((person) => {
        const name = firstValue(person, ['nombre', 'nombre_perito']);
        if (!name || rows.some((row) => row[0] === esc(name))) return;
        rows.push([
          esc(name), esc(firstValue(person, ['profesion'])), 'Perito responsable', esc(firstValue(person, ['raa', 'registro']))
        ]);
      });
      return reportTable(['Nombre', 'Profesión / especialidad', 'Intervención', 'Documento / registro'], rows, 'No se congelaron peritos intervinientes en esta versión.');
    }

    function neutralBaseReport(rows) {
      return reportTable(
        ['Factor / subfactor', 'Peso factor Neutral', 'Peso local Neutral', 'Peso global G'],
        (rows || []).map((row) => [
          `${esc(row.factor_code)} / ${esc(row.subfactor_code)} - ${esc(row.subfactor_name)}`,
          pct(row.factor_weight), pct(row.subfactor_weight), pct(row.global_weight)
        ]),
        'No hay una base Neutral congelada en esta versión.'
      );
    }

    function factorsReport(rows) {
      return reportTable(
        ['Código', 'Factor', 'Definición y alcance', 'Peso Neutral'],
        factorRows(rows).map((row) => [
          esc(row.factor_code), esc(row.factor_name),
          esc(row.factor_definition || row.factor_scope || row.factor_technical_reading || 'Factor explicativo definido y ponderado en el numeral 7.'),
          pct(row.factor_weight)
        ]),
        'No hay factores congelados en esta versión.'
      );
    }

    function subfactorsReport(rows) {
      return reportTable(
        ['Factor / subfactor', 'Naturaleza', 'Definición', 'Evidencia y método', 'Limitaciones', 'Peso global G'],
        (rows || []).map((row) => [
          `${esc(row.factor_code)} / ${esc(row.subfactor_code)}<br>${esc(row.subfactor_name)}`,
          esc(row.nature), esc(row.definition),
          `<strong>Evidencia:</strong> ${esc(row.required_evidence)}<br><strong>Método:</strong> ${esc(row.observation_method)}`,
          esc(row.limitations), pct(row.global_weight)
        ]),
        'No hay subfactores congelados en esta versión.'
      );
    }

    function ratingsReport(rows) {
      return reportTable(
        ['Subfactor', 'Naturaleza', 'Incidencia promedio', 'Control de consenso', 'Dato ingresado', 'D favorable usado', 'Evidencia observada', 'Fuente', 'Justificación', 'Aporte efectivo'],
        (rows || []).map((row) => [
          `${esc(row.subfactor_code)} - ${esc(row.subfactor_name)}`,
          esc(row.nature || 'Directa'),
          pct(row.consulted_incidence),
          `<strong>${esc(row.consensus?.reading || 'No calculado')}</strong><br>Rango: ${row.consensus?.range == null ? '—' : pct(row.consensus.range, 2)}; desviación: ${row.consensus?.standard_deviation == null && row.consensus?.standardDeviation == null ? '—' : pct(row.consensus.standard_deviation ?? row.consensus.standardDeviation, 2)}${row.divergence_justification ? `<br><strong>Explicación:</strong> ${esc(row.divergence_justification)}` : ''}`,
          pct(row.entered_observed_degree ?? row.observed_degree),
          `${pct(row.favorable_degree ?? row.observed_degree)}<br><span class="pahp-muted">${esc(row.degree_conversion?.formula || degreeConversionFormula(row.nature))}</span>`,
          esc(row.evidence), esc(row.source), esc(row.justification), pct(row.contribution, 6)
        ]),
        'No hay calificaciones periciales congeladas en esta versión.'
      );
    }

    function factorConsolidation(rows) {
      const totals = new Map();
      (rows || []).forEach((row) => {
        const code = reportValue(row.factor_code);
        if (!totals.has(code)) totals.set(code, {name: reportValue(row.factor_name), weight: num(row.factor_weight), contribution: 0});
        totals.get(code).contribution += num(row.contribution);
      });
      return reportTable(['Factor', 'Peso Neutral', 'D calculado desde subfactores', 'Aporte consolidado al coeficiente'], [...totals.entries()].map(([code, item]) => [
        `${esc(code)} - ${esc(item.name)}`, pct(item.weight), item.weight > 0 ? pct(item.contribution / item.weight, 4) : '—', pct(item.contribution, 6)
      ]));
    }

    const checklistCatalog = {
      certificado_tradicion_libertad: ['Certificado de tradicion y libertad', 'Titularidad, anotaciones, medidas y restricciones.', 'F2, F6'],
      escrituras_titulos: ['Escrituras o titulos', 'Origen y relacion con dominio o tenencia.', 'F1, F2'],
      demanda_contestacion_autos: ['Demanda, contestacion y autos', 'Estado procesal y defensa.', 'F2, F6'],
      acta_secuestro_inspeccion: ['Acta de secuestro o inspeccion', 'Identificacion del poseedor y estado material.', 'F3, F6'],
      fotografias_planos_ficha_catastral: ['Fotografias, planos y ficha catastral', 'Verificacion fisica.', 'F3, F4'],
      recibos_impuestos_servicios: ['Recibos de impuestos o servicios', 'Actos de senor y dueno.', 'F1, F3'],
      facturas_contratos_obra: ['Facturas y contratos de obra', 'Mejoras e inversiones.', 'F4'],
      cesiones_conciliaciones_ofertas: ['Cesiones, conciliaciones u ofertas', 'Transmisibilidad o mercado.', 'F5'],
      testimonios_declaraciones: ['Testimonios o declaraciones', 'Apoyo probatorio contextual.', 'F1, F3']
    };

    function checklistItems(checklist) {
      if (Array.isArray(checklist)) return checklist;
      if (!checklist || typeof checklist !== 'object') return [];
      return Object.entries(checklist).map(([key, value]) => {
        const item = value && typeof value === 'object' ? value : {};
        const catalog = checklistCatalog[key] || [];
        return {...item, key, documento: item.documento || item.label || catalog[0] || key, verifica: item.verifica || catalog[1] || '', factor: item.factor || catalog[2] || ''};
      });
    }

    function checklistFileUrl(path) {
      const raw = reportValue(path);
      if (!raw || /^javascript:/i.test(raw)) return '';
      return /^https?:\/\//i.test(raw) || raw.startsWith('//')
        ? raw
        : `${String(cfg.appBaseUrl || '').replace(/\/+$/, '')}/${raw.replace(/^\/+/, '')}`;
    }

    function checklistLink(path, label) {
      const href = checklistFileUrl(path);
      if (!href) return esc(label || path);
      return `<a href="${esc(href)}" target="_blank" rel="noopener">${esc(label || 'Abrir documento')}</a>`;
    }

    function responsibleSignatureBlocks(responsible, preliminary = false) {
      return (Array.isArray(responsible) ? responsible : []).map((person) => {
        const name = firstValue(person, ['nombre', 'nombre_perito']);
        if (!name) return '';
        const profession = firstValue(person, ['profesion']);
        const registration = firstValue(person, ['raa', 'registro']);
        const documentNumber = firstValue(person, ['numero_documento', 'documento']);
        const email = firstValue(person, ['email', 'correo']);
        const phone = firstValue(person, ['celular', 'telefono']);
        return `<div class="pahp-signature"><div style="height:42px"></div><strong>${esc(name)}</strong><br>${profession ? `${esc(profession)}<br>` : ''}${documentNumber ? `Documento: ${esc(documentNumber)}<br>` : ''}${registration ? `Registro / RAA: ${esc(registration)}<br>` : ''}${email ? `Correo: ${esc(email)}<br>` : ''}${phone ? `Teléfono: ${esc(phone)}<br>` : ''}<strong>${preliminary ? 'Espacio reservado para la firma del perito responsable' : 'Firma del perito responsable que suscribe y presenta el dictamen'}</strong></div>`;
      }).filter(Boolean).join('');
    }

    function goToDossierDocuments() {
      const contextTab = document.querySelector('.avp-tab[data-sheet="s6"]');
      const documentsTab = document.querySelector('.avp-subtab[data-subsheet="s6_3"]');
      contextTab?.click();
      documentsTab?.click();
      const documentsSheet = byId('s6_3');
      if (documentsSheet) setTimeout(() => documentsSheet.scrollIntoView({behavior: 'smooth', block: 'start'}), 50);
    }

    function checklistReport(checklist) {
      const rows = checklistItems(checklist).map((item, index) => {
        if (!item || typeof item !== 'object') return [];
        const documentName = firstValue(item, ['documento', 'nombre', 'tipo', 'label', 'nombre_archivo']) || `Documento ${index + 1}`;
        const status = firstValue(item, ['estado', 'status', 'aportado', 'resultado']);
        const path = firstValue(item, ['ruta', 'ruta_archivo', 'ruta_relativa', 'url']);
        const fileName = firstValue(item, ['nombre_original', 'nombre_archivo', 'archivo']);
        const reference = path ? checklistLink(path, fileName || 'Ver archivo') : esc(firstValue(item, ['fuente', 'referencia', 'observacion', 'nombre_archivo']));
        return [esc(documentName), esc(firstValue(item, ['verifica', 'que_permite_verificar'])), esc(firstValue(item, ['factor'])), esc(status), reference];
      }).filter((row) => row.length);
      return reportTable(['Documento / soporte', 'Que permite verificar', 'Factor', 'Estado', 'Archivo / referencia'], rows, 'No se registraron anexos documentales para este avaluo.');
    }

    function saatyJudgment(value) {
      const number = num(value);
      if (!Number.isFinite(number) || number <= 0) return '—';
      if (Math.abs(number - 1) < 0.000001) return '1';
      if (number < 1) {
        const reciprocal = Math.round(1 / number);
        return reciprocal >= 2 && reciprocal <= 9 ? `1/${reciprocal}` : dec(number, 4);
      }
      const integer = Math.round(number);
      return integer >= 1 && integer <= 9 && Math.abs(number - integer) < 0.000001 ? String(integer) : dec(number, 4);
    }

    function judgmentMatrixReport(labels, matrix, emptyText) {
      const safeLabels = Array.isArray(labels) ? labels : [];
      const safeMatrix = Array.isArray(matrix) ? matrix : [];
      if (!safeLabels.length || safeMatrix.length !== safeLabels.length) return `<div class="pahp-report-warning">${esc(emptyText)}</div>`;
      return reportTable(
        ['Criterio', ...safeLabels],
        safeLabels.map((label, rowIndex) => [esc(label), ...safeLabels.map((unused, columnIndex) => esc(saatyJudgment(safeMatrix[rowIndex]?.[columnIndex])))]),
        emptyText
      );
    }

    function consultantStatement(evaluation, index, responsibleNames, caseKey, resultRows, preliminary = false) {
      const person = evaluation?.consultant || {};
      const name = firstValue(person, ['nombre_perito', 'nombre']) || `Consultor ${index + 1}`;
      const profession = firstValue(person, ['profesion', 'especialidad']);
      const documentType = firstValue(person, ['tipo_documento']);
      const documentNumber = firstValue(person, ['numero_documento']);
      const registration = firstValue(person, ['registro', 'raa']);
      const incidenceId = consultantId(person, index);
      const incidenceRows = (Array.isArray(resultRows) ? resultRows : []).map((row) => [
        `${esc(row.subfactor_code)} - ${esc(row.subfactor_name)}`,
        row.consultant_incidence?.[incidenceId] == null ? 'Pendiente' : pct(row.consultant_incidence[incidenceId])
      ]);
      const factorRowsIndividual = Array.isArray(evaluation?.factors) ? evaluation.factors : [];
      const subfactorRowsIndividual = Array.isArray(evaluation?.subfactors) ? evaluation.subfactors : [];
      const factorMatrix = Array.isArray(evaluation?.factor_matrix) ? evaluation.factor_matrix : [];
      const subfactorMatrices = evaluation?.subfactor_matrices && typeof evaluation.subfactor_matrices === 'object' ? evaluation.subfactor_matrices : {};
      const factorCr = evaluation?.factor_metrics?.cr;
      const consistencyRows = Object.entries(evaluation?.subfactor_metrics || {}).map(([factorCode, metrics]) => {
        const dimension = num(metrics?.n);
        const threshold = dimension <= 2 ? 0 : (dimension === 3 ? 0.05 : (dimension === 4 ? 0.09 : 0.10));
        return [esc(`Subfactores ${factorCode}`), esc(String(dimension || '')), pct(metrics?.cr || 0, 2), num(metrics?.cr || 0) <= threshold ? 'Admisible' : 'Revisar'];
      });
      const missing = Array.isArray(evaluation?.missing) ? evaluation.missing : [];
      const requestedBy = responsibleNames.length
        ? responsibleNames.map(esc).join(', ')
        : 'el perito responsable identificado en el dictamen';
      return `<section id="pahp_consultant_statement_${index}" class="pahp-report-annex pahp-consultant-statement" data-consultant-name="${esc(name)}">
        <h2>Anexo B.${index + 1}. Constancia individual de consulta técnica y valoración AHP</h2>
        ${preliminary ? '<div class="pahp-locked"><strong>DOCUMENTO SOPORTE DEL DICTAMEN PERICIAL.</strong> Esta constancia documenta la consulta técnica individual, los criterios examinados y los juicios comparativos emitidos por la persona consultada.</div>' : ''}
        <div class="pahp-report-meta">Caso ${esc(caseKey)} · Escenario Neutral · Consultor ${esc(name)}</div>
        <p>Yo, <strong>${esc(name)}</strong>${documentNumber ? `, identificado(a) con ${esc(documentType || 'documento')} número ${esc(documentNumber)}` : ''}${profession ? `, de profesión ${esc(profession)}` : ''}${registration ? `, registro profesional / RAA ${esc(registration)}` : ''}, dejo constancia de que fui consultado(a) por <strong>${requestedBy}</strong> dentro del avalúo del derecho de posesión correspondiente al caso indicado.</p>
        <p>Declaro que, antes de emitir mi opinión, el perito responsable me explicó el objeto y alcance de la consulta, los antecedentes disponibles del caso, la metodología AHP y la escala fundamental de Saaty de 1 a 9, junto con sus valores recíprocos. También conocí las definiciones, alcances, evidencias y limitaciones de los factores y subfactores propuestos.</p>
        <p>De acuerdo con mi formación, experiencia y sano criterio profesional, considero que los factores y subfactores relacionados en este documento son adecuados, pertinentes y suficientes para estructurar la ponderación cualitativa del derecho de posesión del caso consultado, sin perjuicio de las verificaciones probatorias y de la responsabilidad final que corresponden al perito firmante.</p>
        <p>Manifiesto que realicé personalmente las comparaciones pareadas de manera libre, consciente, voluntaria, autónoma e independiente, sin presión, direccionamiento, coacción, promesa ni interferencia de terceros. Los valores consignados en las matrices siguientes corresponden a los juicios que efectivamente asigné utilizando la escala de Saaty; las prioridades calculadas y las razones de consistencia reproducen el resultado matemático de esos mismos valores.</p>
        <p>Reconozco que mi intervención corresponde a una consulta técnica para ponderar la importancia relativa de los criterios en el escenario Neutral. No constituye por sí sola un avalúo monetario individual ni sustituye la inspección, la valoración probatoria del caso, la integración del coeficiente ni la conclusión que debe asumir y firmar el perito responsable.</p>
        <h3>Factores sometidos a consulta</h3>
        ${reportTable(['Código', 'Factor', 'Definición y alcance'], factorRowsIndividual.map((row) => [
          esc(row.factor_code), esc(row.factor_name), `${esc(row.definition || 'Sin definición registrada.')}${row.scope ? `<br><strong>Alcance:</strong> ${esc(row.scope)}` : ''}`
        ]), 'No fue posible recuperar la definición de los factores consultados.')}
        <h3>Subfactores sometidos a consulta</h3>
        ${reportTable(['Factor', 'Código', 'Subfactor', 'Naturaleza', 'Definición y evidencia considerada'], subfactorRowsIndividual.map((row) => [
          esc(row.factor_code), esc(row.subfactor_code), esc(row.subfactor_name), esc(row.nature), `${esc(row.definition || 'Sin definición registrada.')}${row.required_evidence ? `<br><strong>Evidencia considerada:</strong> ${esc(row.required_evidence)}` : ''}`
        ]), 'No fue posible recuperar la definición de los subfactores consultados.')}
        <h3>Escala fundamental utilizada</h3>
        ${reportTable(['Valor', 'Interpretación del juicio comparativo'], [
          ['1', 'Igual importancia'], ['2', 'Valor intermedio'], ['3', 'Importancia moderada'], ['4', 'Valor intermedio'], ['5', 'Importancia fuerte'], ['6', 'Valor intermedio'], ['7', 'Importancia muy fuerte'], ['8', 'Valor intermedio'], ['9', 'Importancia extrema'], ['1/2 a 1/9', 'Juicios recíprocos cuando el criterio comparado resulta menos importante']
        ])}
        <h3>Matriz individual de comparación de factores</h3>
        ${judgmentMatrixReport(factorRowsIndividual.map((row) => row.factor_code), factorMatrix, 'No fue posible recuperar la matriz individual de factores.')}
        <h3>Valoración individual de factores</h3>
        ${reportTable(['Código', 'Factor', 'Prioridad individual'], factorRowsIndividual.map((row) => [esc(row.factor_code), esc(row.factor_name), row.priority == null ? 'Pendiente' : pct(row.priority)]), 'No se congeló la matriz individual de factores.')}
        <p><strong>Razón de consistencia de factores (CR):</strong> ${factorCr == null ? 'pendiente' : pct(factorCr, 2)}.</p>
        <h3>Valoración individual de subfactores</h3>
        ${reportTable(['Factor', 'Subfactor', 'Prioridad local', 'Prioridad global individual'], subfactorRowsIndividual.map((row) => [
          `${esc(row.factor_code)} — ${esc(row.factor_name)}`, `${esc(row.subfactor_code)} — ${esc(row.subfactor_name)}`,
          row.local_priority == null ? 'Pendiente' : pct(row.local_priority), row.individual_global_priority == null ? 'Pendiente' : pct(row.individual_global_priority)
        ]), 'No se congelaron las matrices individuales de subfactores.')}
        <h3>Matrices individuales de comparación de subfactores</h3>
        ${factorRowsIndividual.map((factor) => {
          const rowsForFactor = subfactorRowsIndividual.filter((row) => row.factor_code === factor.factor_code);
          return `<h4>${esc(factor.factor_code)} — ${esc(factor.factor_name)}</h4>${judgmentMatrixReport(rowsForFactor.map((row) => row.subfactor_code), subfactorMatrices[factor.factor_code], `No fue posible recuperar la matriz individual de ${factor.factor_code}.`)}`;
        }).join('')}
        ${incidenceRows.length ? `<h3>Calificación individual complementaria de incidencia en el caso</h3>${reportTable(['Subfactor', 'Incidencia individual'], incidenceRows, 'No se registraron incidencias individuales para esta persona consultada.')}` : ''}
        <h3>Control de consistencia de las matrices locales</h3>
        ${reportTable(['Bloque', 'Dimensión', 'CR', 'Lectura'], consistencyRows, 'No se congelaron métricas locales.')}
        ${evaluation?.complete ? '<p class="pahp-locked"><strong>Registro AHP completo:</strong> las matrices, prioridades y controles anteriores reproducen los juicios comparativos emitidos individualmente por la persona consultada para el escenario Neutral.</p>' : `<div class="pahp-report-warning"><strong>Registro incompleto.</strong> ${missing.map(esc).join(' ') || 'No fue posible reconstruir toda la evaluación individual.'}</div>`}
        <p>Declaro que leí y comprendí esta constancia; que la información, matrices y resultados aquí presentados corresponden a la opinión técnica que emití para este encargo; y que los ratifico con mi firma.</p>
        <div class="pahp-report-signatures">
          <div class="pahp-signature"><strong>${esc(name)}</strong><br>${documentNumber ? `${esc(documentType || 'Documento')} ${esc(documentNumber)}<br>` : ''}${registration ? `Registro / RAA: ${esc(registration)}<br>` : ''}Firma del consultor</div>
          <div class="pahp-signature">Ciudad y fecha: _______________________________<br><br>Huella (si se requiere): ________________________</div>
        </div>
      </section>`;
    }

    function consultantStatements(snapshot, responsibleNames, caseKey, resultRows, preliminary = false) {
      const evaluations = Array.isArray(snapshot.individual_evaluations) ? snapshot.individual_evaluations : [];
      if (!evaluations.length) {
        return `<section class="pahp-report-annex"><h2>Anexo B. Constancias individuales de consulta técnica AHP</h2><div class="pahp-report-warning">${preliminary ? 'No fue posible recuperar las evaluaciones individuales actuales de los consultores.' : 'Esta versión no contiene evaluaciones individuales congeladas. Para generarlas debe crear una nueva versión cerrada del numeral 9.'}</div></section>`;
      }
      return evaluations.map((evaluation, index) => consultantStatement(evaluation, index, responsibleNames, caseKey, resultRows, preliminary)).join('');
    }

    function reportHtmlDocument(title, body) {
      return `<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${esc(title)}</title><style>
        @page{size:A4;margin:20mm}*{box-sizing:border-box}html{background:#dfe3e8}body{font-family:Arial,sans-serif;color:#172235;font-size:10.5pt;line-height:1.45;background:#fff}h1{text-align:center;color:#123b74;font-size:20pt}h2{color:#123b74;font-size:13pt;border-bottom:1px solid #ccd7e5;padding-bottom:4px;page-break-after:avoid}h3,h4{font-size:11pt;page-break-after:avoid}.pahp-report-meta{text-align:center;color:#607086}.pahp-table-wrap{width:100%;max-width:100%;overflow:hidden}.pahp-table{border-collapse:collapse;width:100%;max-width:100%;font-size:8.5pt}.pahp-table th,.pahp-table td{border:1px solid #aebbc9;padding:5px;vertical-align:top;overflow-wrap:anywhere}.pahp-table th{background:#eaf0f8;color:#183c6b}.pahp-table tr{page-break-inside:avoid}.pahp-locked{background:#f5f7fa;border-left:4px solid #2f67bf;padding:10px}.pahp-report-warning{background:#fff7e2;border:1px solid #efd48b;padding:8px}.pahp-draft-banner{border:3px solid #c37a00;background:#fff4d7;color:#754b00;padding:12px;text-align:center;font-weight:800}.pahp-readiness{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.pahp-readiness>div{border:1px solid #d5deea;padding:8px}.pahp-report-annex{page-break-before:always}.pahp-report-signatures{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:35px;margin-top:45px}.pahp-signature{border-top:1px solid #26384f;padding-top:5px}.pahp-annex-sheet{text-align:center;page-break-before:always}.pahp-annex-sheet.first{page-break-before:auto}.pahp-annex-page{display:block;width:100%;max-width:100%;max-height:235mm;object-fit:contain;margin:0 auto}.pahp-annex-hash{font-family:Consolas,monospace;font-size:7.5pt;overflow-wrap:anywhere}.d-none,.pahp-no-print{display:none!important}p{text-align:justify}@media screen{body{width:210mm;max-width:calc(100% - 32px);min-height:297mm;margin:16px auto;padding:18mm;box-shadow:0 2px 14px rgba(20,35,55,.28)}.pahp-report-annex:first-child{page-break-before:auto}}@media screen and (max-width:900px){body{width:auto;max-width:none;min-height:0;margin:0;padding:14px;box-shadow:none}.pahp-table-wrap{overflow:auto}}@media print{html,body{background:#fff;width:auto;max-width:none;min-height:0;margin:0;padding:0;box-shadow:none}.pahp-table-wrap{overflow:visible}.pahp-report-annex:first-child{page-break-before:auto}}
      </style></head><body>${body}</body></html>`;
    }

    let pdfJsLoader = null;

    function loadPdfJs() {
      if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
      if (pdfJsLoader) return pdfJsLoader;
      pdfJsLoader = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
        script.crossOrigin = 'anonymous';
        script.onload = () => {
          if (!window.pdfjsLib) return reject(new Error('No fue posible inicializar el lector de anexos PDF.'));
          window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
          resolve(window.pdfjsLib);
        };
        script.onerror = () => reject(new Error('No fue posible cargar el lector de anexos PDF.'));
        document.head.appendChild(script);
      });
      return pdfJsLoader;
    }

    function blobAsDataUrl(blob) {
      return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(String(reader.result || ''));
        reader.onerror = () => reject(new Error('No fue posible leer una imagen anexa.'));
        reader.readAsDataURL(blob);
      });
    }

    async function sha256Hex(buffer) {
      if (!window.crypto?.subtle) return 'No disponible en este navegador';
      const hash = await window.crypto.subtle.digest('SHA-256', buffer);
      return [...new Uint8Array(hash)].map((byte) => byte.toString(16).padStart(2, '0')).join('');
    }

    async function renderPdfAnnex(buffer) {
      const pdfjs = await loadPdfJs();
      const pdf = await pdfjs.getDocument({data: new Uint8Array(buffer)}).promise;
      const pages = [];
      for (let pageNumber = 1; pageNumber <= pdf.numPages; pageNumber += 1) {
        const page = await pdf.getPage(pageNumber);
        const viewport = page.getViewport({scale: 1.65});
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        const context = canvas.getContext('2d', {alpha: false});
        await page.render({canvasContext: context, viewport}).promise;
        pages.push(canvas.toDataURL('image/jpeg', 0.94));
        page.cleanup();
      }
      if (typeof pdf.cleanup === 'function') pdf.cleanup();
      return pages;
    }

    async function materializeChecklistAnnexes(checklist, onProgress) {
      const items = checklistItems(checklist).filter((item) => firstValue(item, ['ruta', 'ruta_archivo', 'ruta_relativa', 'url']));
      const sections = [];
      const manifest = [];
      for (let index = 0; index < items.length; index += 1) {
        const item = items[index];
        const path = firstValue(item, ['ruta', 'ruta_archivo', 'ruta_relativa', 'url']);
        const url = checklistFileUrl(path);
        const documentName = firstValue(item, ['documento', 'nombre', 'tipo', 'label']) || `Documento ${index + 1}`;
        const fileName = firstValue(item, ['nombre_original', 'nombre_archivo', 'archivo']) || path.split('/').pop() || `anexo_${index + 1}`;
        const extension = String(fileName).split('.').pop().toLowerCase();
        onProgress?.(`Integrando anexo ${index + 1} de ${items.length}: ${documentName}`);
        const response = await fetch(url, {credentials: 'same-origin'});
        if (!response.ok) throw new Error(`No fue posible incorporar ${documentName} (HTTP ${response.status}).`);
        const buffer = await response.arrayBuffer();
        const hash = await sha256Hex(buffer);
        let pages = [];
        let digitalReference = '';
        if (extension === 'pdf') pages = await renderPdfAnnex(buffer);
        else if (['jpg', 'jpeg', 'png', 'webp'].includes(extension)) pages = [await blobAsDataUrl(new Blob([buffer], {type: response.headers.get('content-type') || `image/${extension}`}))];
        else if (extension === 'txt') {
          const textContent = new TextDecoder('utf-8').decode(buffer);
          digitalReference = `<div class="pahp-locked"><strong>Contenido del archivo de texto</strong><pre style="white-space:pre-wrap;font-family:Arial,sans-serif">${esc(textContent)}</pre></div>`;
        } else {
          digitalReference = `<div class="pahp-locked"><strong>Archivo digital asociado al expediente.</strong><p>El formato .${esc(extension || 'desconocido')} no puede convertirse en paginas dentro del PDF desde el navegador. Se conserva su identificacion, enlace y huella de integridad.</p><p><a href="${esc(url)}" target="_blank" rel="noopener">Abrir o descargar ${esc(fileName)}</a></p></div>`;
        }
        const pageLabel = pages.length ? String(pages.length) : (extension === 'txt' ? 'Texto incorporado' : 'Archivo digital');
        manifest.push([esc(`A.${index + 1}`), esc(documentName), esc(fileName), esc(pageLabel), `<span class="pahp-annex-hash">${esc(hash)}</span>`]);
        sections.push(`<section class="pahp-report-annex"><h2>Anexo documental A.${index + 1}. ${esc(documentName)}</h2><p><strong>Archivo original:</strong> ${esc(fileName)}<br><strong>Estado:</strong> ${esc(firstValue(item, ['estado', 'status']) || 'Incorporado')}<br><strong>Huella SHA-256:</strong> <span class="pahp-annex-hash">${esc(hash)}</span></p>${pages.map((pageData, pageIndex) => `<div class="pahp-annex-sheet${pageIndex === 0 ? ' first' : ''}"><img class="pahp-annex-page" src="${pageData}" alt="${esc(documentName)} - pagina ${pageIndex + 1}"></div>`).join('')}${digitalReference}</section>`);
      }
      if (!manifest.length) return {html: '', count: 0};
      return {html: `<section class="pahp-report-annex"><h2>Relación de documentos incorporados materialmente</h2><p>Los siguientes archivos forman parte integral del dictamen. La huella SHA-256 permite verificar que cada anexo corresponde al original cargado en el expediente.</p>${reportTable(['Anexo', 'Documento', 'Archivo original', 'Páginas', 'SHA-256'], manifest)}</section>${sections.join('')}`, count: manifest.length};
    }

    async function printReportWithAnnexes(documentBody, title, checklist) {
      const printWindow = window.open('', '_blank');
      if (!printWindow) return setStatus(reportRoot, 'El navegador bloqueó la ventana de impresión.', 'warn');
      const update = (message) => {
        setStatus(reportRoot, message, 'info');
        try { printWindow.document.body.innerHTML = `<div style="font-family:Arial;padding:32px"><h2>Preparando expediente completo</h2><p>${esc(message)}</p><p>No cierre esta ventana.</p></div>`; } catch (error) {}
      };
      try {
        printWindow.document.open();
        printWindow.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Preparando anexos</title></head><body></body></html>');
        printWindow.document.close();
        update('Verificando los documentos cargados...');
        const annexes = await materializeChecklistAnnexes(checklist, update);
        printWindow.document.open();
        printWindow.document.write(reportHtmlDocument(title, `${documentBody}${annexes.html}`));
        printWindow.document.close();
        printWindow.focus();
        setStatus(reportRoot, `Expediente preparado con ${annexes.count} anexo(s) incorporado(s).`, 'ok');
        setTimeout(() => printWindow.print(), 700);
      } catch (error) {
        const message = error instanceof Error ? error.message : 'No fue posible preparar los anexos.';
        setStatus(reportRoot, message, 'err');
        try { printWindow.document.body.innerHTML = `<div style="font-family:Arial;padding:32px;color:#8b1d1d"><h2>No se pudo preparar el expediente</h2><p>${esc(message)}</p><p>Los archivos originales no fueron modificados.</p></div>`; } catch (ignored) {}
      }
    }

    function exportConsultantStatement(statement, evaluation, index, caseKey, versionLabel, mode = 'download') {
      if (!statement) return setStatus(reportRoot, 'No fue posible localizar la constancia individual.', 'warn');
      const consultantName = firstValue(evaluation?.consultant || {}, ['nombre_perito', 'nombre']) || `consultor_${index + 1}`;
      const title = `Constancia individual de consulta y valoracion AHP - ${consultantName}`;
      const html = reportHtmlDocument(title, statement.outerHTML);
      if (mode === 'print') {
        const printWindow = window.open('', '_blank');
        if (!printWindow) return setStatus(reportRoot, 'El navegador bloqueo la ventana de impresion.', 'warn');
        printWindow.document.open();
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => printWindow.print(), 250);
        return;
      }
      const blob = new Blob(['\ufeff', html], {type: 'application/msword;charset=utf-8'});
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      const safeName = consultantName.replace(/[^a-z0-9_-]+/gi, '_');
      const safeCase = String(caseKey || 'avaluo').replace(/[^a-z0-9_-]+/gi, '_');
      link.href = url;
      link.download = `constancia_firmable_consulta_AHP_${safeName}_${safeCase}_${versionLabel}.doc`;
      document.body.appendChild(link);
      link.click();
      link.remove();
      setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function preliminaryRatingState() {
      const participantIds = incidenceParticipants().map((participant) => participant.id);
      const rows = state.weights.map((weight) => {
        const code = String(weight.subfactor_code || '').toUpperCase();
        const rating = state.ratings[code] || {};
        const incidences = rating.consultant_incidence && typeof rating.consultant_incidence === 'object' ? rating.consultant_incidence : {};
        const quantitative = participantIds.length > 0
          && participantIds.every((id) => incidences[id] != null && Number.isFinite(Number(incidences[id])))
          && rating.observed_degree != null && Number.isFinite(Number(rating.observed_degree));
        const supportMissing = missingSupportFields(rating);
        const evidence = supportMissing.length === 0;
        const values = participantIds.map((id) => incidences[id]).filter((value) => value != null && Number.isFinite(Number(value))).map(Number);
        const consensus = values.length === participantIds.length && participantIds.length ? consensusStats(values) : null;
        const divergence = consensus?.color !== 'red' || Boolean(String(rating.divergence_justification || '').trim());
        const complete = quantitative && evidence && divergence;
        return {weight, quantitative, evidence, supportMissing, divergence, complete, participantCount: values.length, expectedParticipants: participantIds.length};
      });
      return {
        rows,
        quantitative: rows.filter((row) => row.quantitative).length,
        supported: rows.filter((row) => row.quantitative && row.evidence && row.divergence).length,
        complete: rows.filter((row) => row.complete).length,
      };
    }

    function preliminaryRatingsReport(status) {
      return reportTable(
        ['Factor / subfactor', 'Incidencias panel + perito', 'Grado observado', 'Fuente, evidencia y justificacion', 'Estado'],
        status.rows.map((item) => [
          `${esc(item.weight.factor_code)} / ${esc(item.weight.subfactor_code)} - ${esc(item.weight.subfactor_name)}`,
          `${item.participantCount} de ${item.expectedParticipants}`,
          item.quantitative ? 'Registrado' : 'Pendiente',
          item.evidence && item.divergence ? 'Completo' : `Falta: ${esc([...(item.supportMissing || []), ...(item.divergence ? [] : ['justificacion de divergencia'])].join(', ') || 'soporte')}`,
          item.complete ? '<strong class="pahp-ready-ok">Listo para cierre</strong>' : '<strong class="pahp-ready-pending">Pendiente</strong>'
        ]),
        'No hay subfactores activos para preparar el informe.'
      );
    }

    function renderPreliminaryReport(message) {
      const payload = {base: state.baseDraft || {}};
      const snapshot = reportSnapshot(payload);
      const contextHtml = reportValue(snapshot.context?.content_html);
      const responsible = Array.isArray(state.responsible) ? state.responsible : [];
      const responsibleNames = responsible.map((row) => firstValue(row, ['nombre', 'nombre_perito'])).filter(Boolean);
      const caseKey = cfg.avaluoKey || '';
      const evaluations = Array.isArray(snapshot.individual_evaluations) ? snapshot.individual_evaluations : [];
      const documents = checklistItems(snapshot.checklist);
      const uploadedDocuments = documents.filter((item) => firstValue(item, ['ruta', 'ruta_archivo', 'ruta_relativa', 'url'])).length;
      const ratingStatus = preliminaryRatingState();
      const baseValue = parseMoney(state.baseDraft?.value || 0);
      const weightSum = state.weights.reduce((sum, row) => sum + num(row.global_weight), 0);
      const weightsReady = state.weights.length > 0 && Math.abs(weightSum - 1) <= 0.001;
      const ahpReady = evaluations.length > 0 && evaluations.every((evaluation) => Boolean(evaluation?.complete));
      const signatures = responsibleSignatureBlocks(responsible, true);
      reportRoot.innerHTML = `<div class="pahp-card pahp-report"><h4 class="pahp-title">10. Informes - borrador protegido</h4>
        <div class="pahp-draft-banner">BORRADOR DE ESTRUCTURA - NO ES INFORME FINAL NI CONTIENE CIFRAS PROVISIONALES</div>
        <div class="pahp-status warn">${esc(message)} Puede revisar desde ahora el contenido recuperado y los anexos. El sistema no inventa coeficiente, afectacion ni valor monetario.</div>
        <div class="pahp-readiness pahp-no-print">
          <div><strong>Antecedentes</strong><br><span class="${contextHtml ? 'pahp-ready-ok' : 'pahp-ready-pending'}">${contextHtml ? 'Cargados desde el numeral 6' : 'Pendientes'}</span></div>
          <div><strong>Intervinientes</strong><br><span class="${snapshot.consultants.length && responsible.length ? 'pahp-ready-ok' : 'pahp-ready-pending'}">${snapshot.consultants.length} consultor(es) y ${responsible.length} perito(s)</span></div>
          <div><strong>Base Neutral 7 y 8</strong><br><span class="${weightsReady ? 'pahp-ready-ok' : 'pahp-ready-pending'}">${state.weights.length} subfactores; suma ${pct(weightSum, 2)}</span></div>
          <div><strong>Matrices individuales</strong><br><span class="${ahpReady ? 'pahp-ready-ok' : 'pahp-ready-pending'}">${evaluations.filter((row) => row?.complete).length} de ${evaluations.length} completas</span></div>
          <div><strong>Calificacion 9.2</strong><br><span class="${ratingStatus.complete === state.weights.length && state.weights.length ? 'pahp-ready-ok' : 'pahp-ready-pending'}">${ratingStatus.complete} de ${state.weights.length} listas</span></div>
          <div><strong>Valor urbano y cierre</strong><br><span class="pahp-ready-pending">${baseValue > 0 ? 'Valor digitado; falta cerrar 9.3' : 'Valor pendiente; numeral 9 abierto'}</span></div>
        </div>
        <div class="pahp-provenance pahp-no-print"><strong>Proteccion del trabajo</strong><br>Esta vista es de solo lectura. No modifica el contexto, los documentos, los peritos, las matrices ni las calificaciones. El informe final solo se genera con la version cerrada por el servidor.</div>
        <article id="pahp_preliminary_document" class="pahp-report-document">
          <div class="pahp-draft-banner">BORRADOR - NO FIRMAR - PENDIENTE DE CIERRE DEL NUMERAL 9</div>
          <h1>Informe de Avaluo del Derecho de Posesion</h1>
          <div class="pahp-report-meta">Caso ${esc(caseKey)} - Estructura preliminar sin resultado economico</div>

          <h2>1. Objeto del dictamen y alcance del avaluo</h2>
          <p>El dictamen tiene por objeto estimar el valor resultante de la afectacion posesoria asociada al inmueble identificado en el encargo. El avaluo de posesion complementa, pero no sustituye, el avaluo urbano que posteriormente se adopte como base economica autoritativa.</p>

          <h2>2. Antecedentes del caso y relacion con el avaluo urbano</h2>
          ${identificationTable(snapshot, payload)}
          ${contextHtml ? `<div class="pahp-context-content">${contextHtml}</div>` : '<div class="pahp-report-warning">Pendiente: no hay antecedentes guardados para este caso.</div>'}

          <h2>3. Fundamento juridico del derecho de posesion</h2>
          <p>La posesion se analiza como una situacion factica con efectos juridicos y economicos que debe acreditarse mediante actos materiales, continuidad, publicidad, control y manejo de controversias, segun las circunstancias observadas. La Ley 1673, la Resolucion IGAC 620 y el Codigo General del Proceso se citan como marco profesional, valuatorio y procesal; no prescriben el coeficiente AHP adoptado.</p>

          <h2>4. Fundamento metodologico</h2>
          <p>Ante la ausencia habitual de comparables verificables de derechos posesorios homogeneos, se adopta una adaptacion explicita de la valoracion multicriterio de Aznar y Guijarro y del AHP de Saaty. Los pesos relativos se obtienen exclusivamente del escenario Neutral en los numerales 7 y 8. El numeral 9 incorpora la incidencia del panel como control de consenso, la lectura probatoria del perito como base del D favorable y la evidencia pericial; el servidor calcula el coeficiente definitivo solamente al cerrar la version.</p>

          <h2>5. Consultores y perito responsable</h2>
          ${expertsTable(snapshot, responsible)}

          <h2>6. Definicion de factores</h2>
          ${factorsReport(state.weights)}

          <h2>7. Base de ponderacion Neutral</h2>
          <p>Esta base procede de las matrices guardadas en los numerales 7 y 8. En el cierre quedara congelada sin crear escenarios Propietario o Poseedor.</p>
          ${neutralBaseReport(state.weights)}

          <h2>8. Definicion de subfactores</h2>
          ${subfactorsReport(state.weights)}

          <h2>9. Estado del proceso de calificacion</h2>
          <p>El siguiente control muestra solamente si cada requisito fue diligenciado. Por proteccion metodologica, este borrador no presenta coeficientes ni valores parciales.</p>
          ${preliminaryRatingsReport(ratingStatus)}

          <h2>10. Consolidacion de resultados</h2>
          <div class="pahp-report-warning"><strong>PENDIENTE.</strong> Se completara automaticamente con los aportes de los subfactores cuando la totalidad de 9.2 tenga incidencias, grado observado y soporte.</div>

          <h2>11. Coeficiente resultante</h2>
          <div class="pahp-report-warning"><strong>PENDIENTE.</strong> No se calcula ni se muestra un coeficiente provisional.</div>

          <h2>12. Determinacion del valor final</h2>
          <div class="pahp-report-warning"><strong>PENDIENTE.</strong> Falta adoptar el valor urbano y cerrar/versionar el numeral 9.3. El informe final reproducira exactamente el calculo autoritativo del servidor.</div>

          <h2>13. Conclusiones periciales</h2>
          <div class="pahp-report-warning"><strong>PENDIENTE DE RESULTADO.</strong> El analisis y la conclusion se habilitaran sobre las cifras congeladas, con autor, fecha e historial.</div>

          <h2>14. Suscripcion y responsabilidad profesional</h2>
          <p>La firma y presentacion del dictamen corresponden al perito responsable registrado para el encargo. En este borrador el espacio de suscripcion se conserva visible, pero solo podra firmarse cuando el numeral 9 se encuentre cerrado y el informe reproduzca el resultado definitivo calculado por el servidor.</p>
          ${signatures ? `<div class="pahp-report-signatures">${signatures}</div>` : '<div class="pahp-report-warning">Pendiente: no existe un perito responsable registrado para suscribir el dictamen.</div>'}

          <section><h2>Indice de anexos</h2>
            <p><strong>Anexo A:</strong> trazabilidad documental del expediente (${documents.length} registros; ${uploadedDocuments} archivo(s) cargado(s)).<br><strong>Anexo B:</strong> ${evaluations.length} constancia(s) individual(es) de consulta tecnica AHP.<br><strong>Anexo C:</strong> referencias procesales de remate, solo si la finalidad del encargo lo exige y despues de la verificacion normativa y judicial.</p>
          </section>
          <section class="pahp-report-annex"><h2>Anexo A. Trazabilidad documental</h2>${checklistReport(snapshot.checklist)}</section>
          ${consultantStatements(snapshot, responsibleNames, caseKey, [], true)}
        </article>
        ${evaluations.length ? `<div class="pahp-provenance mt-3 pahp-no-print"><strong>Documentos soporte firmables de los consultores</strong><br>Estas constancias corresponden a las matrices AHP personales ya guardadas en 7 y 8. Pueden imprimirse y firmarse ahora; no dependen del valor urbano ni de terminar 9.2.<br><span class="pahp-muted">Para obtener un PDF sin la fecha, el titulo y la direccion about:blank de Chrome, abra Mas ajustes en el cuadro de impresion y desactive Encabezados y pies de pagina.</span><div class="pahp-actions">${evaluations.map((evaluation, index) => {
          const consultantName = firstValue(evaluation?.consultant || {}, ['nombre_perito', 'nombre']) || `Consultor ${index + 1}`;
          return `<button type="button" class="btn btn-outline-primary" data-pahp-preliminary-download-consultant="${index}">Descargar constancia firmable - ${esc(consultantName)}</button><button type="button" class="btn btn-outline-secondary" data-pahp-preliminary-print-consultant="${index}">Imprimir - ${esc(consultantName)}</button>`;
        }).join('')}</div></div>` : ''}
        <div class="pahp-provenance mt-3 pahp-no-print"><strong>¿Qué hacen estos controles?</strong><br><strong>Refrescar vista preliminar:</strong> vuelve a leer lo diligenciado en el numeral 9 para actualizar esta vista; no guarda, borra ni modifica calificaciones.<br><strong>Generar PDF de prueba con anexos:</strong> prepara un borrador claramente marcado e incorpora los PDF y las imágenes que ya estén cargados en el expediente. No lo convierte en informe final.<br><strong>Agregar otro documento:</strong> lo lleva al numeral 6.4, donde se crea una fila nueva, se selecciona el archivo y se pulsa <em>Subir</em>.</div>
        <div class="pahp-actions pahp-no-print"><button type="button" class="btn btn-outline-primary" id="pahp_go_documents_preliminary">Agregar/cargar otro documento (numeral 6.4)</button><button type="button" class="btn btn-outline-primary" id="pahp_refresh_preliminary">Refrescar vista preliminar</button><button type="button" class="btn btn-outline-secondary" id="pahp_print_preliminary">Generar PDF de prueba con anexos</button></div>
        <div class="pahp-status info pahp-no-print" data-pahp-status>Vista preliminar de solo lectura. Las constancias individuales de los consultores ya pueden descargarse o imprimirse. El informe final y sus cifras permanecen bloqueados hasta cerrar el numeral 9.</div>
      </div>`;
      byId('pahp_go_documents_preliminary')?.addEventListener('click', goToDossierDocuments);
      byId('pahp_refresh_preliminary')?.addEventListener('click', () => { collectRatings(); collectBaseDraft(); renderReport(); });
      reportRoot.querySelectorAll('[data-pahp-preliminary-download-consultant]').forEach((button) => button.addEventListener('click', () => {
        const index = Number(button.dataset.pahpPreliminaryDownloadConsultant);
        exportConsultantStatement(byId(`pahp_consultant_statement_${index}`), evaluations[index] || {}, index, caseKey, 'matrices_7_8');
      }));
      reportRoot.querySelectorAll('[data-pahp-preliminary-print-consultant]').forEach((button) => button.addEventListener('click', () => {
        const index = Number(button.dataset.pahpPreliminaryPrintConsultant);
        exportConsultantStatement(byId(`pahp_consultant_statement_${index}`), evaluations[index] || {}, index, caseKey, 'matrices_7_8', 'print');
      }));
      byId('pahp_print_preliminary')?.addEventListener('click', () => {
        const documentBody = byId('pahp_preliminary_document')?.outerHTML || '';
        printReportWithAnnexes(documentBody, `BORRADOR - Informe de posesion - ${caseKey}`, snapshot.checklist);
      });
    }

    function renderReport() {
      if (!reportRoot) return;
      const closed = state.saved?.status === 'closed'; const payload = state.saved?.payload || {}; const result = payload.result;
      if (!closed || !isCurrentResult(result)) {
        const legacyMessage = closed && result?.rows?.length ? 'La version cerrada es un resultado legado del metodo anterior. Se conserva, pero no genera el informe vigente. Cree un nuevo borrador y cierre nuevamente el numeral 9.' : 'El informe se habilita cuando el numeral 9 se cierra y versiona correctamente. No se generan cifras provisionales.';
        renderPreliminaryReport(legacyMessage);
        return;
      }
      const generated = defaultNarrative(result); const narrative = state.saved.narrative || {};
      const hasFrozenReportSnapshot = payload.report_snapshot && typeof payload.report_snapshot === 'object';
      const snapshot = reportSnapshot(payload);
      const contextHtml = reportValue(snapshot.context?.content_html);
      const responsible = Array.isArray(payload.responsible_experts) ? payload.responsible_experts : [];
      const responsibleNames = responsible.map((row) => firstValue(row, ['nombre', 'nombre_perito'])).filter(Boolean);
      const caseKey = state.saved.avaluo_clave || cfg.avaluoKey || '';
      const individualEvaluations = Array.isArray(snapshot.individual_evaluations) ? snapshot.individual_evaluations : [];
      const analysisValue = narrative.analysis || generated.analysis;
      const conclusionValue = narrative.conclusion || generated.conclusion;
      const reportTitle = `Informe de Avalúo del Derecho de Posesión — ${state.saved.avaluo_clave || cfg.avaluoKey || ''}`;
      const signatures = responsibleSignatureBlocks(responsible, false);
      reportRoot.innerHTML = `<div class="pahp-card pahp-report"><h4 class="pahp-title">10. Informes — resultado cerrado v${esc(state.saved.result_version)}</h4>
        <div class="pahp-locked"><strong>Informe de una versión cerrada e inmodificable del numeral 9.</strong> Cierre: ${esc(state.saved.closed_at || '')}. Caso: ${esc(state.saved.avaluo_clave || cfg.avaluoKey || '')}. Perito responsable: ${responsibleNames.map(esc).join(', ') || 'sin registro'}.</div>
        ${hasFrozenReportSnapshot ? '' : '<div class="pahp-status warn pahp-no-print">Esta versión fue cerrada antes de incorporar la fotografía documental del informe. Reábrala como borrador y vuelva a cerrarla para congelar contexto, datos del caso, peritos y anexos.</div>'}
        <div class="pahp-provenance mt-3 pahp-no-print"><strong>Origen de la información del informe</strong><br>Identificación y antecedentes: expediente abierto y contexto del numeral 6. Consultores y perito firmante: numeral 6. Pesos Neutral: numerales 7 y 8. Incidencias, grado observado, coeficiente y cifras: versión cerrada del numeral 9. El numeral 10 solo organiza el informe y las constancias firmables.</div>
        <article id="pahp_report_document" class="pahp-report-document">
          <h1>Informe de Avalúo del Derecho de Posesión</h1>
          <div class="pahp-report-meta">Caso ${esc(state.saved.avaluo_clave || cfg.avaluoKey || '')} · Resultado técnico v${esc(state.saved.result_version)} · Cerrado ${esc(state.saved.closed_at || '')}<br>Narrativa: ${narrative.saved_at ? `guardada ${esc(narrative.saved_at)} por usuario ${esc(narrative.author_user_id)}` : 'preliminar, pendiente de guardar'}</div>

          <h2>1. Objeto del dictamen y alcance del avalúo</h2>
          <p>El presente dictamen estima el valor resultante de la afectación posesoria asociada al inmueble identificado en el encargo. El avalúo de posesión complementa, pero no sustituye, el avalúo urbano adoptado como base. El resultado corresponde a un valor único y se limita a la información, evidencias y condiciones verificadas para la fecha del informe.</p>

          <h2>2. Antecedentes del caso y relación con el avalúo urbano</h2>
          ${identificationTable(snapshot, payload)}
          <h3>Contexto técnico, jurídico y procesal registrado en el numeral 6.5</h3>
          ${contextHtml ? `<div class="pahp-context-content">${contextHtml}</div>` : '<div class="pahp-report-warning">Información pendiente: el numeral 6.5 no contiene antecedentes narrativos guardados para este avalúo. El sistema no inserta relatos de otros expedientes.</div>'}

          <h2>3. Fundamento jurídico del derecho de posesión</h2>
          <p>La posesión se analiza como una situación fáctica con efectos jurídicos y económicos que debe acreditarse mediante actos materiales, continuidad, publicidad, control y ausencia o manejo de controversias, según corresponda a las circunstancias observadas. La Ley 1673, la Resolución IGAC 620 y el Código General del Proceso se consideran como marco profesional, valuatorio y procesal aplicable al encargo. Ninguna de estas normas se presenta en este informe como fuente de un porcentaje AHP obligatorio.</p>

          <h2>4. Fundamento metodológico del avalúo de posesión</h2>
          <p>Ante la ausencia habitual de comparables verificables de derechos posesorios homogéneos, se adopta una adaptación explícita de la valoración multicriterio de Aznar y Guijarro y del proceso AHP de Saaty. El AHP se emplea para obtener los pesos relativos del escenario Neutral en los numerales 7 y 8; el numeral 9 no crea una segunda matriz ni una nueva jerarquización.</p>
          <p>Se usan exclusivamente los pesos del escenario Neutral: G<sub>i</sub> = peso Neutral del factor × peso Neutral local del subfactor; I<sub>i</sub> = promedio aritmético, con igual participación, de las incidencias emitidas por los consultores y el perito responsable, usado como control de consenso; D<sub>i</sub> = grado favorable sustentado para cada subfactor; C = Σ(G<sub>i</sub> × D<sub>i</sub>); valor resultante = avalúo urbano digitado × C. El cálculo se ejecuta nuevamente en el servidor y conserva precisión completa hasta la presentación.</p>
          <p>En subfactores de naturaleza directa, un mayor grado observado incrementa el reconocimiento económico de la posesión. En subfactores de naturaleza inversa, el perito registra el riesgo, oposición o amenaza observada y el sistema usa su complemento como D favorable: D = 1 - riesgo. En subfactores mixtos, el perito registra directamente el balance favorable que resulte de contrastar efectos positivos y negativos.</p>
          <p>Como control de coherencia, el D consolidado de cada factor se obtiene de sus propios subfactores: D<sub>factor</sub> = aporte consolidado del factor ÷ peso Neutral del factor. De esta forma los subfactores no son una simple explicación decorativa, sino la fuente matemática del grado económico aplicado al factor principal.</p>
          <p>Referencias metodológicas: <a href="https://riunet.upv.es/bitstreams/e99b73c2-4115-4037-a948-5df64cfef307/download">Aznar y Guijarro</a> y <a href="https://www.sciencedirect.com/science/article/pii/0038012186900431/pdf">medición absoluta de Saaty</a>.</p>

          <h2>5. Consultores del panel y perito responsable firmante</h2>
          ${expertsTable(snapshot, responsible)}

          <h2>6. Definición de factores</h2>
          <p>Los factores constituyen los criterios principales que explican la fortaleza posesoria. Sus pesos se obtuvieron de las matrices pareadas consistentes del escenario Neutral y quedaron congelados con esta versión.</p>
          ${factorsReport(result.rows)}

          <h2>7. Base de ponderación Neutral</h2>
          <p>Los juicios pareados de los consultores ya fueron consolidados en los numerales 7 y 8. Esta tabla reproduce los pesos de la versión cerrada; no los recalcula ni los modifica.</p>
          ${neutralBaseReport(result.rows)}

          <h2>8. Definición de subfactores</h2>
          <p>Cada subfactor cuenta con definición, naturaleza, evidencia requerida, método de observación y limitaciones. Estos elementos orientan la incidencia emitida por los consultores y el grado observado que sustenta el perito.</p>
          ${subfactorsReport(result.rows)}

          <h2>9. Proceso de calificación y jerarquización</h2>
          <p>Cada consultor y el perito responsable emitieron una incidencia porcentual por subfactor. El sistema calculó el promedio aritmético de todos con igual participación y midió el consenso mediante mediana, desviación estándar y diferencia máxima. En un ámbito distinto, el perito responsable registró la lectura probatoria, la evidencia, la fuente y la justificación técnica. Cuando el subfactor es inverso, esa lectura se conserva como riesgo observado y se transforma matemáticamente en D favorable mediante su complemento. No se admitieron valores iniciales ni sustitutos automáticos.</p>
          ${ratingsReport(result.rows)}

          <h2>10. Consolidación de resultados</h2>
          <p>El aporte efectivo de cada subfactor se obtuvo multiplicando el peso global Neutral G por el D favorable. La incidencia promedio I se conserva como control de consenso del panel. La suma de los pesos globales es ${pct(result.global_weight_sum)} y la suma de aportes determina el coeficiente de afectación.</p>
          ${factorConsolidation(result.rows)}

          <h2>11. Tabla de afectación o coeficiente resultante</h2>
          ${resultSummary(result)}${resultDiagnostics(result)}${resultTable(result)}

          <h2>12. Determinación del valor final del derecho de posesión</h2>
          <p>Valor urbano autoritativo adoptado: <strong>${money(result.base_value)}</strong>. Coeficiente de afectación: <strong>${pct(result.coefficient, 4)}</strong>. Complemento no afectado: <strong>${pct(result.complement ?? (1 - num(result.coefficient)), 4)}</strong>.</p>
          <div class="pahp-locked"><strong>Valor único estimado del derecho de posesión: ${money(result.possession_value)}</strong><br>${money(result.base_value)} × ${dec(result.coefficient, 8)} = ${money(result.possession_value)}</div>

          <h2>13. Conclusiones periciales</h2>
          <h3>Análisis técnico</h3><p id="pahp_report_analysis_view">${esc(analysisValue)}</p>
          <h3>Conclusión</h3><p id="pahp_report_conclusion_view">${esc(conclusionValue)}</p>

          <h2>14. Suscripción y responsabilidad profesional</h2>
          <p>El perito responsable suscribe este dictamen, asume la responsabilidad profesional por su análisis, conclusiones y valor final, y lo presenta ante la autoridad o destinatario del encargo. Los documentos relacionados e incorporados como anexos forman parte integral del soporte examinado para emitir la opinión pericial.</p>
          ${signatures ? `<div class="pahp-report-signatures">${signatures}</div>` : '<div class="pahp-report-warning">No existe un perito responsable registrado para suscribir y presentar el dictamen.</div>'}
          <section class="pahp-report-annex"><h2>Anexo A. Trazabilidad documental</h2>${checklistReport(snapshot.checklist)}</section>
          ${consultantStatements(snapshot, responsibleNames, caseKey, result.rows)}
          <section id="pahp_report_remate_document" class="pahp-report-annex d-none"><h2>Anexo C. Referencias procesales para finalidad de remate</h2><div id="pahp_report_remate_values"></div></section>
        </article>

        <div class="pahp-grid mt-3 pahp-no-print">
          <label class="form-label">Análisis técnico editable<textarea id="pahp_report_analysis" class="form-control" rows="6">${esc(analysisValue)}</textarea></label>
          <label class="form-label">Conclusión editable<textarea id="pahp_report_conclusion" class="form-control" rows="6">${esc(conclusionValue)}</textarea></label>
        </div>
        <div class="pahp-remate mt-3 pahp-no-print"><label><input type="checkbox" id="pahp_remate"${narrative.remate ? ' checked' : ''}> El encargo tiene finalidad de remate</label><div id="pahp_remate_annex" class="mt-2 d-none"></div></div>
        <div class="pahp-provenance mt-3 pahp-no-print"><strong>Salida documental</strong><br>El PDF completo incorpora materialmente las paginas de los PDF y las imagenes cargadas en el expediente, sin modificar los archivos originales. El Word es una version editable del informe y conserva el indice y los enlaces de trazabilidad, pero no incrusta el contenido interno de otros PDF.<br><strong>Documento agregado despues del cierre:</strong> la version cerrada permanece inmodificable. Para que un archivo nuevo haga parte del informe deberá agregarse en 6.4 y cerrarse una nueva version del numeral 9.</div>
        <div class="pahp-actions pahp-no-print"><button type="button" class="btn btn-outline-primary" id="pahp_go_documents_final">Agregar documento (requiere nueva version)</button><button type="button" class="btn btn-primary" id="pahp_save_report">Guardar narrativa</button><button type="button" class="btn btn-outline-secondary" id="pahp_download_word">Descargar informe editable (.doc)</button><button type="button" class="btn btn-outline-secondary" id="pahp_print">Imprimir / guardar PDF completo con anexos</button></div>
        ${individualEvaluations.length ? `<div class="pahp-provenance mt-3 pahp-no-print"><strong>Constancias individuales para firma</strong><br>Descargue una por cada consultor. Cada archivo contiene solamente su declaración y sus resultados AHP congelados.<div class="pahp-actions">${individualEvaluations.map((evaluation, index) => `<button type="button" class="btn btn-outline-primary" data-pahp-download-consultant="${index}">Descargar constancia — ${esc(firstValue(evaluation?.consultant || {}, ['nombre_perito', 'nombre']) || `Consultor ${index + 1}`)}</button>`).join('')}</div></div>` : ''}
        <div class="pahp-status info pahp-no-print" data-pahp-status>${narrative.saved_at ? `Narrativa guardada el ${esc(narrative.saved_at)} por el usuario ${esc(narrative.author_user_id)}. Historial conservado en el servidor.` : 'La narrativa aún no se ha guardado; las tablas y cifras ya están congeladas.'}</div>
      </div>`;
      const syncNarrativePreview = () => {
        const analysisView = byId('pahp_report_analysis_view');
        const conclusionView = byId('pahp_report_conclusion_view');
        if (analysisView) analysisView.textContent = byId('pahp_report_analysis')?.value || '';
        if (conclusionView) conclusionView.textContent = byId('pahp_report_conclusion')?.value || '';
      };
      byId('pahp_report_analysis')?.addEventListener('input', syncNarrativePreview);
      byId('pahp_report_conclusion')?.addEventListener('input', syncNarrativePreview);
      const renderRemate = (checked) => {
        const annex = byId('pahp_remate_annex');
        const documentAnnex = byId('pahp_report_remate_document');
        const documentValues = byId('pahp_report_remate_values');
        annex.classList.toggle('d-none', !checked);
        if (documentAnnex) documentAnnex.classList.toggle('d-none', !checked);
        const content = checked ? `<strong>Anexo procesal separado — sujeto a verificación normativa y judicial</strong><br>Referencia 70 %: ${money(result.possession_value * 0.70)}. Referencia 40 %: ${money(result.possession_value * 0.40)}.<br><span class="pahp-muted">Estos porcentajes no intervienen en K ni en el valor valuatorio del derecho de posesión.</span>` : '';
        annex.innerHTML = content;
        if (documentValues) documentValues.innerHTML = content;
      };
      byId('pahp_remate')?.addEventListener('change', (event) => renderRemate(event.target.checked));
      renderRemate(Boolean(narrative.remate));
      byId('pahp_go_documents_final')?.addEventListener('click', goToDossierDocuments);
      byId('pahp_save_report')?.addEventListener('click', async () => {
        try {
          setStatus(reportRoot, 'Guardando narrativa e historial...', 'info');
          const data = await post(cfg.saveReportUrl, {
            vc_avaluo_referencia_actual: cfg.avaluoKey || '', analysis: byId('pahp_report_analysis')?.value || '', conclusion: byId('pahp_report_conclusion')?.value || '', remate: byId('pahp_remate')?.checked ? '1' : '0'
          });
          state.saved = data.resultado || state.saved; window.PosesionAHPV2Config.savedResult = clone(state.saved);
          renderReport(); setStatus(reportRoot, data.mensaje, 'ok');
        } catch (error) { setStatus(reportRoot, error.message, 'err'); }
      });
      byId('pahp_download_word')?.addEventListener('click', () => {
        syncNarrativePreview();
        const documentBody = byId('pahp_report_document')?.outerHTML || '';
        const html = reportHtmlDocument(reportTitle, documentBody);
        const blob = new Blob(['\ufeff', html], {type: 'application/msword;charset=utf-8'});
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        const key = String(state.saved.avaluo_clave || cfg.avaluoKey || 'avaluo').replace(/[^a-z0-9_-]+/gi, '_');
        link.href = url; link.download = `informe_avaluo_posesion_${key}_v${state.saved.result_version}.doc`;
        document.body.appendChild(link); link.click(); link.remove(); setTimeout(() => URL.revokeObjectURL(url), 1000);
      });
      reportRoot.querySelectorAll('[data-pahp-download-consultant]').forEach((button) => button.addEventListener('click', () => {
        const index = Number(button.dataset.pahpDownloadConsultant);
        const statement = byId(`pahp_consultant_statement_${index}`);
        const evaluation = individualEvaluations[index] || {};
        exportConsultantStatement(statement, evaluation, index, caseKey, `v${state.saved.result_version}`);
      }));
      byId('pahp_print')?.addEventListener('click', () => {
        syncNarrativePreview();
        const documentBody = byId('pahp_report_document')?.outerHTML || '';
        printReportWithAnnexes(documentBody, reportTitle, snapshot.checklist);
      });
    }

    window.PosesionAHPV2Refresh = function (nextConfig) {
      const fresh = nextConfig && typeof nextConfig === 'object' ? nextConfig : {};
      const previousKey = String(cfg.avaluoKey || '');
      const nextKey = String(fresh.avaluoKey || '');
      const sameCase = previousKey !== '' && previousKey === nextKey;
      const currentRatings = sameCase ? clone(state.ratings) : {};
      const currentBase = sameCase ? clone(collectBaseDraft()) : {};
      const currentResponsible = sameCase ? clone(state.responsible) : [];

      cfg = fresh;
      window.PosesionAHPV2Config = cfg;
      state.saved = cfg.savedResult && typeof cfg.savedResult === 'object' ? clone(cfg.savedResult) : {};
      const freshPayload = state.saved?.payload || {};
      state.weights = Array.isArray(cfg.neutralWeights) ? clone(cfg.neutralWeights) : [];
      if (!state.weights.length) state.weights = recoverNeutralWeights(cfg);
      if (state.saved?.status === 'closed' && Array.isArray(freshPayload.weights)) state.weights = clone(freshPayload.weights);
      else if (!state.weights.length && Array.isArray(freshPayload.weights)) state.weights = clone(freshPayload.weights);

      state.ratings = sameCase ? currentRatings : (freshPayload.ratings && typeof freshPayload.ratings === 'object' ? clone(freshPayload.ratings) : {});
      state.responsible = sameCase && currentResponsible.length
        ? currentResponsible
        : (Array.isArray(freshPayload.responsible_experts)
          ? clone(freshPayload.responsible_experts)
          : (Array.isArray(cfg.responsibleExperts) ? clone(cfg.responsibleExperts) : []));
      state.baseDraft = sameCase && Object.keys(currentBase).length
        ? currentBase
        : (freshPayload.base && typeof freshPayload.base === 'object' ? clone(freshPayload.base) : {});

      renderScale(); renderRatings(); renderResult(); renderReport();
    };

    renderScale(); renderRatings(); renderResult(); renderReport();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once: true});
  else init();
})();
