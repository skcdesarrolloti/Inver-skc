(function (global) {
    'use strict';

    function create(options) {
        const money = options.money;
        const masterMetricValue = options.masterMetricValue;
        const scenarioValues = options.scenarioValues;

        function selectedLegacyComparison(result) {
            const option = document.getElementById('vp-master-contract-scenario')?.selectedOptions?.[0];
            const structure = String(option?.dataset.structure || '').toLowerCase();
            const outcome = String(option?.dataset.outcome || '').toLowerCase();
            if (structure.includes('benchmark')) return [result.benchmark, 0];
            if (structure.includes('precio') && structure.includes('indexado') && outcome.includes('compra')) return [result.clientIndexed, result.deltas.clientIndexed];
            if (structure.includes('contraoferta') && outcome.includes('compra')) return [result.counterBuy, result.deltas.counterBuy];
            if (structure.includes('contraoferta') && outcome.includes('no compra')) return [result.counterNoBuy, result.deltas.counterNoBuy];
            if (structure.includes('contraoferta') && outcome.includes('licencia')) return [result.counterDenied, result.deltas.counterDenied];
            if (structure.includes('propuesta') && outcome.includes('compra')) return [result.clientBuy, result.deltas.clientBuy];
            if (structure.includes('propuesta') && outcome.includes('no compra')) return [result.clientNoBuy, result.deltas.clientNoBuy];
            return [null, null];
        }

        function render(metrics) {
            const target = document.getElementById('vp-master-compare');
            if (!target) return;
            const legacy = selectedLegacyComparison(scenarioValues());
            const masterVpn = Number(masterMetricValue(metrics, 'vpn'));
            const masterDelta = Number(masterMetricValue(metrics, 'delta_vpn'));
            const legacyVpn = legacy[0];
            const legacyDelta = legacy[1];
            const vpnDiff = legacyVpn === null ? null : masterVpn - legacyVpn;
            const deltaDiff = legacyDelta === null ? null : masterDelta - legacyDelta;
            target.innerHTML = [
                '<div><strong>VPN legacy:</strong> ' + (legacyVpn === null ? 'N/A' : money.format(legacyVpn)) + '</div>',
                '<div><strong>VPN maestro:</strong> ' + money.format(masterVpn) + '</div>',
                '<div><strong>Diferencia VPN:</strong> ' + (vpnDiff === null ? 'N/A' : money.format(vpnDiff)) + '</div>',
                '<hr class="my-2">',
                '<div><strong>Delta legacy:</strong> ' + (legacyDelta === null ? 'N/A' : money.format(legacyDelta)) + '</div>',
                '<div><strong>Delta maestro:</strong> ' + money.format(masterDelta) + '</div>',
                '<div><strong>Diferencia delta:</strong> ' + (deltaDiff === null ? 'N/A' : money.format(deltaDiff)) + '</div>'
            ].join('');
        }

        return { render, selectedLegacyComparison };
    }

    global.VPValoracionMasterComparison = { create };
})(window);
