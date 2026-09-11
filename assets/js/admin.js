(function () {
    var btn = document.getElementById('admin-menu-btn');
    var sidebar = document.getElementById('admin-sidebar');
    var backdrop = document.getElementById('admin-sidebar-backdrop');

    function isMobile() {
        return window.matchMedia('(max-width: 768px)').matches;
    }

    function setOpen(open) {
        if (!sidebar) {
            return;
        }
        sidebar.classList.toggle('is-open', open);
        if (btn) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        }
        if (backdrop) {
            backdrop.hidden = !open;
        }
        document.body.classList.toggle('admin-nav-open', open);
    }

    if (btn && sidebar) {
        btn.addEventListener('click', function () {
            setOpen(!sidebar.classList.contains('is-open'));
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setOpen(false);
        });
    }

    if (sidebar) {
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (isMobile()) {
                    setOpen(false);
                }
            });
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) {
            setOpen(false);
        }
    });

    var search = document.getElementById('admin-prop-search');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            document.querySelectorAll('.admin-prop-card').forEach(function (card) {
                var hay = (card.getAttribute('data-search') || '').toLowerCase();
                card.hidden = q !== '' && hay.indexOf(q) === -1;
            });
        });
    }
})();
