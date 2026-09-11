(function () {
    'use strict';

    function copiar(texto, btn) {
        if (!texto) {
            return;
        }
        var ok = function () {
            var prev = btn.getAttribute('aria-label') || btn.textContent;
            btn.classList.add('codigo-copy--done');
            btn.setAttribute('aria-label', 'Copiado');
            if (btn.dataset.copyLabel) {
                btn.textContent = 'Copiado';
            }
            var toast = btn.parentElement && btn.parentElement.querySelector('.codigo-badge__toast');
            if (toast) {
                toast.hidden = false;
                toast.classList.add('is-visible');
            }
            setTimeout(function () {
                btn.classList.remove('codigo-copy--done');
                btn.setAttribute('aria-label', prev);
                if (btn.dataset.copyLabel) {
                    btn.textContent = btn.dataset.copyLabel;
                }
                if (toast) {
                    toast.hidden = true;
                    toast.classList.remove('is-visible');
                }
            }, 1800);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(texto).then(ok).catch(function () {
                fallback(texto, ok);
            });
        } else {
            fallback(texto, ok);
        }
    }

    function fallback(texto, cb) {
        var ta = document.createElement('textarea');
        ta.value = texto;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            cb();
        } catch (e) {
            /* ignore */
        }
        document.body.removeChild(ta);
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.codigo-copy');
        if (!btn) {
            return;
        }
        e.preventDefault();
        var texto = btn.getAttribute('data-copy') || btn.textContent.trim();
        copiar(texto, btn);
    });
})();
