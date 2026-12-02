(function (global) {
    'use strict';

    function create(options) {
        const escapeHtml = options.escapeHtml;
        const money = options.money;
        const percent = options.percent;
        const masterCatalogUrl = options.masterCatalogUrl || '';
        const masterPreviewUrl = options.masterPreviewUrl || '';
        const saveForm = options.saveForm;
        const analysisKey = options.analysisKey || 'VP';
        let masterPreviewTimer = null;
        let masterCatalogLoaded = false;

        function status(text) {
            const target = document.getElementById('vp-master-status');
            if (target) target.textContent = text;
        }

        function masterMetricValue(metrics, key) {
            const item = metrics && metrics[key];
            if (item && typeof item === 'object' && Object.prototype.hasOwnProperty.call(item, 'value')) {
                return item.value;
            }
            return item ?? null;
        }

        function formatMasterMetric(key, value) {
            if (value === 'N/A') return 'N/A';
            if (value === 'NO_RECUPERA') return 'No recupera';
            if (value === null || value === undefined || value === '' || Number.isNaN(Number(value))) return 'N/A';
            if (['tir_anual', 'mirr_anual', 'indice_rentabilidad', 'dscr_minimo'].includes(key)) {
                if (key === 'indice_rentabilidad' || key === 'dscr_minimo') {
                    return Number(value).toLocaleString('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
                }
                return percent.format(Number(value));
            }
            if (key === 'payback_simple' || key === 'payback_descontado') {
                return Number(value) > 0 ? Number(value).toLocaleString('es-CO') + ' meses' : 'No recupera';
            }
            return money.format(Number(value));
        }

        function renderKpis(metrics) {
            const target = document.getElementById('vp-master-kpis');
            if (!target) return;
            const keys = [
                ['vpn', 'VPN'],
                ['vpn_benchmark', 'VPN benchmark'],
                ['delta_vpn', 'Delta VPN'],
                ['tir_anual', 'TIR'],
                ['mirr_anual', 'MIRR'],
                ['payback_simple', 'Payback'],
                ['payback_descontado', 'Payback desc.'],
                ['indice_rentabilidad', 'PI'],
                ['dscr_minimo', 'DSCR']
            ];
            target.innerHTML = keys.map(function ([key, label]) {
                return '<div class="vp-master-kpi"><div class="label">' + label + '</div><div class="value">' + formatMasterMetric(key, masterMetricValue(metrics, key)) + '</div></div>';
            }).join('');
        }

        function populateSelect(select, rows) {
            if (!select) return;
            const payloadKey = select.id === 'vp-master-info-scenario' ? 'escenario_info_maestro_activo' : 'escenario_contrato_maestro_activo';
            const saved = payloadKey && global.vpInitialPayload ? String(global.vpInitialPayload[payloadKey] || '') : '';
            const current = select.value || saved;
            select.innerHTML = (rows || []).map(function (row) {
                return '<option value="' + escapeHtml(row.code || '') + '" data-structure="' + escapeHtml(row.structure || '') + '" data-outcome="' + escapeHtml(row.outcome || '') + '">' + escapeHtml((row.code || '') + ' - ' + (row.name || row.structure || '')) + '</option>';
            }).join('');
            if (current && Array.from(select.options).some(function (option) { return option.value === current; })) {
                select.value = current;
            }
        }

        function requestPreview() {
            if (!masterPreviewUrl || !masterCatalogLoaded) return;
            global.clearTimeout(masterPreviewTimer);
            masterPreviewTimer = global.setTimeout(function () {
                const result = options.scenarioValues();
                const infoCode = document.getElementById('vp-master-info-scenario')?.value || '';
                const contractCode = document.getElementById('vp-master-contract-scenario')?.value || '';
                const formData = new global.FormData();
                formData.set('csrf_token', options.csrfValue());
                formData.set('analisis_clave', analysisKey);
                formData.set('titulo', options.titleValue());
                formData.set('escenario_info_codigo', infoCode);
                formData.set('escenario_contrato_codigo', contractCode);
                formData.set('payload_json', JSON.stringify(options.buildPayload()));
                formData.set('resultado_json', JSON.stringify(options.buildResultPayload(result)));
                status('Calculando preview en PHP...');
                fetch(masterPreviewUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    silent: true,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Silent-Fetch': '1' }
                }).then(function (response) {
                    return response.json();
                }).then(function (data) {
                    if (!data.ok) throw new Error(data.message || data.detail || 'Preview no disponible');
                    renderKpis(data.metrics || {});
                    options.renderComparison(data.metrics || {});
                    options.renderIntegrity(data.integrity || {});
                    status('Preview PHP actualizado. Snapshot oficial: no.');
                }).catch(function (error) {
                    status('Error de preview: ' + error.message);
                });
            }, 700);
        }

        function loadCatalog() {
            if (!masterCatalogUrl || masterCatalogLoaded) return;
            const result = options.scenarioValues();
            const formData = new global.FormData();
            formData.set('csrf_token', options.csrfValue());
            formData.set('analisis_clave', analysisKey);
            formData.set('titulo', options.titleValue());
            formData.set('payload_json', JSON.stringify(options.buildPayload()));
            formData.set('resultado_json', JSON.stringify(options.buildResultPayload(result)));
            fetch(masterCatalogUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                silent: true,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-Silent-Fetch': '1' }
            }).then(function (response) {
                return response.json();
            }).then(function (data) {
                if (!data.ok) throw new Error(data.message || 'Catalogo no disponible');
                masterCatalogLoaded = true;
                populateSelect(document.getElementById('vp-master-info-scenario'), data.information_scenarios);
                populateSelect(document.getElementById('vp-master-contract-scenario'), data.contract_scenarios);
                options.renderFactors(data.factors || []);
                options.renderAcademy(data.academy || []);
                status('Catalogos cargados desde PHP.');
                requestPreview();
            }).catch(function (error) {
                status('No fue posible cargar el Motor Maestro: ' + error.message);
            });
        }

        function bindSelectors() {
            document.getElementById('vp-master-info-scenario')?.addEventListener('change', requestPreview);
            document.getElementById('vp-master-contract-scenario')?.addEventListener('change', requestPreview);
        }

        return {
            bindSelectors,
            loadCatalog,
            masterMetricValue,
            requestPreview,
            renderKpis
        };
    }

    global.VPValoracionMasterPreview = { create };
})(window);
