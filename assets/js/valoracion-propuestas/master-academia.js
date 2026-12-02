(function (global) {
    'use strict';

    function create(options) {
        const escapeHtml = options.escapeHtml;
        const academyUrl = options.academyUrl || '';

        function render(rows) {
            const target = document.getElementById('vp-master-academy');
            if (!target) return;
            target.innerHTML = '<ul class="vp-master-list">' + (rows || []).slice(0, 5).map(function (row) {
                return '<li><a href="#" data-master-academy-code="' + escapeHtml(row.codigo || '') + '">' + escapeHtml(row.titulo || row.codigo || '') + '</a></li>';
            }).join('') + '</ul><div class="mt-2 small text-secondary" id="vp-master-academy-detail"></div>';
        }

        function bind() {
            document.getElementById('vp-master-academy')?.addEventListener('click', function (event) {
                const link = event.target.closest('[data-master-academy-code]');
                if (!link || !academyUrl) return;
                event.preventDefault();
                const detail = document.getElementById('vp-master-academy-detail');
                if (detail) detail.textContent = 'Cargando ficha...';
                const url = new URL(academyUrl, global.location.origin);
                url.searchParams.set('codigo', link.getAttribute('data-master-academy-code') || '');
                fetch(url.toString(), {
                    credentials: 'same-origin',
                    silent: true,
                    headers: { 'X-Silent-Fetch': '1' }
                })
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        if (!data.ok || !data.concept) throw new Error('Ficha no disponible');
                        if (detail) {
                            detail.innerHTML = '<strong>' + escapeHtml(data.concept.titulo || '') + '</strong><br>' +
                                escapeHtml(String(data.concept.contenido_md || '').slice(0, 420));
                        }
                    })
                    .catch(function (error) {
                        if (detail) detail.textContent = error.message;
                    });
            });
        }

        return { bind, render };
    }

    global.VPValoracionMasterAcademia = { create };
})(window);
