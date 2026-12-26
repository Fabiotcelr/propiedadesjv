        </div>
    </div>
    <script src="../assets/js/admin.js" defer></script>
    <script src="../assets/js/admin-table-filters.js" defer></script>
    <?php if (!empty($GLOBALS['admin_leads'])): ?>
    <script src="../assets/js/admin-leads.js?v=2" defer></script>
    <?php endif; ?>
    <?php if (!empty($GLOBALS['admin_form_propiedad'])): ?>
    <script src="../assets/js/admin-propiedad-validacion.js" defer></script>
    <script src="../assets/js/admin-codigo-copy.js" defer></script>
    <?php if (!empty($GLOBALS['admin_geografia'])): ?>
    <script src="../assets/js/admin-geografia.js" defer></script>
    <?php else: ?>
    <script src="../assets/js/admin-barrio-suggest.js" defer></script>
    <?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($GLOBALS['admin_import_fotos'])): ?>
    <script src="../assets/js/admin-import-fotos.js" defer></script>
    <?php endif; ?>
    <?php if (!empty($GLOBALS['admin_precio'])): ?>
    <script src="../assets/js/admin-precio.js" defer></script>
    <?php endif; ?>
    <?php
    if (!empty($GLOBALS['colombia_assets']) && is_file(__DIR__ . '/../../data/colombia.php')) {
        require_once __DIR__ . '/../../data/colombia.php';
        colombiaFooterScripts('../assets');
    }
    if (is_file(__DIR__ . '/../../includes/mapa.php')) {
        require_once __DIR__ . '/../../includes/mapa.php';
        mapaAdminFooterScripts();
    }
    ?>
</body>
</html>
