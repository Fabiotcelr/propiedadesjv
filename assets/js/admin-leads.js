(function () {
    'use strict';

    var drawer = document.getElementById('lead-drawer');
    if (!drawer) {
        return;
    }

    var titleEl = document.getElementById('lead-drawer-title');
    var tipoEl = document.getElementById('lead-drawer-tipo');
    var telEl = document.getElementById('lead-drawer-tel');
    var emailEl = document.getElementById('lead-drawer-email');
    var fechaEl = document.getElementById('lead-drawer-fecha');
    var origenEl = document.getElementById('lead-drawer-origen');
    var msgEl = document.getElementById('lead-drawer-mensaje');
    var idEl = document.getElementById('lead-drawer-id');
    var submitBtn = document.getElementById('lead-drawer-submit');
    var formEl = document.getElementById('lead-drawer-form');
    var actionBtn = document.getElementById('lead-drawer-action');

    function setText(el, value) {
        if (!el) return;
        el.textContent = value && value.trim() !== '' ? value : '—';
    }

    function digitsTel(raw) {
        var digits = String(raw || '').replace(/\D/g, '');
        if (digits.length === 10 && digits.charAt(0) === '3') {
            digits = '57' + digits;
        }
        return digits;
    }

    function setupAction(btn) {
        if (!actionBtn) return;
        var tel = btn.getAttribute('data-lead-tel') || '';
        var digits = digitsTel(tel);
        var accion = btn.getAttribute('data-lead-accion') || 'whatsapp';
        var nombre = btn.getAttribute('data-lead-nombre') || '';

        if (!digits) {
            actionBtn.hidden = true;
            actionBtn.removeAttribute('href');
            return;
        }

        actionBtn.hidden = false;
        if (accion === 'llamar') {
            actionBtn.href = 'tel:+' + digits;
            actionBtn.target = '_self';
            actionBtn.rel = '';
            actionBtn.className = 'btn btn--lead-action btn--lead-call';
            actionBtn.textContent = 'Llamar ahora';
        } else {
            var msg = 'Hola ' + nombre + ', te escribimos de Inmobiliaria JV.';
            actionBtn.href = 'https://wa.me/' + digits + '?text=' + encodeURIComponent(msg);
            actionBtn.target = '_blank';
            actionBtn.rel = 'noopener';
            actionBtn.className = 'btn btn--lead-action btn--lead-wa';
            actionBtn.textContent = 'Abrir WhatsApp';
        }
    }

    function openDrawer(btn) {
        setText(titleEl, btn.getAttribute('data-lead-nombre'));
        setText(tipoEl, btn.getAttribute('data-lead-tipo'));
        if (tipoEl) {
            tipoEl.className = 'lead-drawer__kicker ' + (btn.getAttribute('data-lead-tipo-class') || '');
        }
        setText(telEl, btn.getAttribute('data-lead-tel'));
        var email = btn.getAttribute('data-lead-email') || '';
        if (emailEl) {
            emailEl.textContent = email || '—';
        }
        setText(fechaEl, btn.getAttribute('data-lead-fecha'));
        setText(origenEl, btn.getAttribute('data-lead-origen'));
        setText(msgEl, btn.getAttribute('data-lead-mensaje'));
        if (idEl) {
            idEl.value = btn.getAttribute('data-lead-id') || '';
        }
        var done = btn.getAttribute('data-lead-done') === '1';
        if (formEl) {
            formEl.hidden = done;
        }
        if (submitBtn && btn.getAttribute('data-lead-submit')) {
            submitBtn.textContent = btn.getAttribute('data-lead-submit');
        }
        setupAction(btn);
        drawer.hidden = false;
        drawer.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
        drawer.hidden = true;
        drawer.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-lead-open]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openDrawer(btn);
        });
    });

    drawer.querySelectorAll('[data-lead-close]').forEach(function (el) {
        el.addEventListener('click', closeDrawer);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !drawer.hidden) {
            closeDrawer();
        }
    });
})();
