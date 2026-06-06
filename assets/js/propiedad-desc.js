(function () {
    'use strict';

    var btn = document.getElementById('detail-desc-toggle');
    var resumen = document.getElementById('detail-desc-resumen');
    var completa = document.getElementById('detail-desc-completa');
    if (!btn || !resumen || !completa) {
        return;
    }

    btn.addEventListener('click', function () {
        var expandido = btn.getAttribute('aria-expanded') === 'true';
        if (expandido) {
            resumen.hidden = false;
            completa.hidden = true;
            btn.textContent = 'Ver más';
            btn.setAttribute('aria-expanded', 'false');
        } else {
            resumen.hidden = true;
            completa.hidden = false;
            btn.textContent = 'Ver menos';
            btn.setAttribute('aria-expanded', 'true');
        }
    });
})();
