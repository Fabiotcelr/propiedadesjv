(function () {
    var btn = document.getElementById('admin-menu-btn');
    var sidebar = document.getElementById('admin-sidebar');
    if (btn && sidebar) {
        btn.addEventListener('click', function () {
            sidebar.classList.toggle('is-open');
        });
    }
})();
