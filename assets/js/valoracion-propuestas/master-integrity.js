(function (global) {
    'use strict';

    function create(options) {
        const escapeHtml = options.escapeHtml;

        function render(integrity) {
            const target = document.getElementById('vp-master-integrity');
            if (!target) return;
            const findings = Array.isArray(integrity?.findings) ? integrity.findings : [];
            if (findings.length === 0) {
                target.innerHTML = '<span class="vp-pill good">Sin hallazgos bloqueantes</span>';
                return;
            }
            target.innerHTML = '<div class="mb-2"><span class="vp-pill ' + (Number(integrity.blocking_errors || 0) > 0 ? 'bad' : 'warn') + '">' +
                escapeHtml(integrity.status || 'ADVERTENCIAS') + '</span></div><ul class="vp-master-list">' +
                findings.slice(0, 5).map(function (finding) {
                    return '<li>' + escapeHtml(finding.message || finding.rule_code || 'Hallazgo') + '</li>';
                }).join('') + '</ul>';
        }

        return { render };
    }

    global.VPValoracionMasterIntegrity = { create };
})(window);
