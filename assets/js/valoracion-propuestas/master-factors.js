(function (global) {
    'use strict';

    function create(options) {
        const escapeHtml = options.escapeHtml;
        const parseLocaleNumber = options.parseLocaleNumber;

        function render(rows) {
            const tbody = document.querySelector('#vp-master-factors tbody');
            if (!tbody) return;
            const saved = (global.vpInitialPayload && global.vpInitialPayload.master_factor_overrides) || {};
            tbody.innerHTML = (rows || []).map(function (row) {
                const factor = saved[row.codigo] || {};
                const checked = factor.active ? ' checked' : '';
                const value = factor.value ?? '';
                const source = factor.source ?? '';
                const startMonth = factor.start_month ?? '';
                const frequency = factor.frequency_months ?? (row.frecuencia_meses_default || '');
                return '<tr>' +
                    '<td><input class="form-check-input" type="checkbox" data-master-factor-active="' + escapeHtml(row.codigo || '') + '"' + checked + '></td>' +
                    '<td>' + escapeHtml((row.codigo || '') + ' - ' + (row.nombre || '')) + '</td>' +
                    '<td>' + (Number(row.signo_default || 1) < 0 ? 'Egreso' : 'Ingreso') + '</td>' +
                    '<td>' + escapeHtml(row.metodo_calculo_codigo || 'parametrizable') + '</td>' +
                    '<td><input class="form-control form-control-sm text-end" inputmode="decimal" data-master-factor-value="' + escapeHtml(row.codigo || '') + '" value="' + escapeHtml(value) + '"></td>' +
                    '<td>' + escapeHtml(row.base_calculo_codigo || 'sin base') + '</td>' +
                    '<td><input class="form-control form-control-sm" data-master-factor-source="' + escapeHtml(row.codigo || '') + '" value="' + escapeHtml(source) + '"></td>' +
                    '<td>' + escapeHtml(row.modo_tiempo_default || 'parametrizable') + '</td>' +
                    '<td><input class="form-control form-control-sm text-end" inputmode="numeric" data-master-factor-frequency="' + escapeHtml(row.codigo || '') + '" value="' + escapeHtml(frequency) + '"></td>' +
                    '<td>' + escapeHtml(row.indexador_codigo || 'N/A') + '</td>' +
                    '<td>' + escapeHtml(row.academia_titulo || row.academia_codigo || 'Pendiente') + '</td>' +
                    '<input type="hidden" data-master-factor-start="' + escapeHtml(row.codigo || '') + '" value="' + escapeHtml(startMonth || row.mes_inicio_default || '') + '">' +
                    '</tr>';
            }).join('');
        }

        function overrides() {
            const values = {};
            document.querySelectorAll('[data-master-factor-active]').forEach(function (checkbox) {
                const code = checkbox.getAttribute('data-master-factor-active') || '';
                if (!code) return;
                const value = document.querySelector('[data-master-factor-value="' + code + '"]')?.value || '';
                const source = document.querySelector('[data-master-factor-source="' + code + '"]')?.value || '';
                const frequency = document.querySelector('[data-master-factor-frequency="' + code + '"]')?.value || '';
                const startMonth = document.querySelector('[data-master-factor-start="' + code + '"]')?.value || '1';
                values[code] = {
                    active: checkbox.checked,
                    value: parseLocaleNumber(value, 'money'),
                    source: source,
                    start_month: parseLocaleNumber(startMonth, 'integer') || 1,
                    frequency_months: parseLocaleNumber(frequency, 'integer') || 1
                };
            });
            return values;
        }

        function bind(onChange) {
            const table = document.getElementById('vp-master-factors');
            if (!table) return;
            table.addEventListener('input', onChange);
            table.addEventListener('change', onChange);
        }

        return { bind, overrides, render };
    }

    global.VPValoracionMasterFactors = { create };
})(window);
