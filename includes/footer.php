    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="index.php" class="logo logo--footer" aria-label="<?= e(SITE_NAME) ?> — Inicio">
                    <img class="logo__mark" src="<?= ASSETS ?>/img/logo.svg" alt="" width="44" height="44">
                    <span class="logo__text"><?= e(SITE_NAME) ?></span>
                </a>
                <p>Inmobiliaria independiente en <?= e(SITE_CITY) ?>. Asesoría honesta para comprar, vender o arrendar con criterio.</p>
                <?php if ($redes = siteRedes()): ?>
                <p class="footer-social">
                    <?php foreach ($redes as $red => $url): ?>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($red) ?></a>
                    <?php endforeach; ?>
                </p>
                <?php endif; ?>
            </div>
            <div>
                <h4 class="footer-title">Navegación</h4>
                <ul class="footer-links">
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="propiedades.php">Propiedades</a></li>
                    <li><a href="servicios.php">Servicios</a></li>
                    <li><a href="nosotros.php">Nosotros</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="contacto.php">Contacto</a></li>
                </ul>
            </div>
            <div>
                <h4 class="footer-title">Contacto</h4>
                <ul class="footer-links">
                    <li><a href="mailto:<?= e(siteEmail()) ?>"><?= e(siteEmail()) ?></a></li>
                    <li><a href="<?= e(whatsappLinkPublico(whatsappMensajePagina())) ?>" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp al <?= e(sitePhone()) ?>"><?= e(sitePhone()) ?></a></li>
                    <li><?= e(SITE_ADDRESS) ?></li>
                    <li><?= e(SITE_HOURS) ?><br><?= e(SITE_HOURS_CLOSED) ?></li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <p>© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Todos los derechos reservados. <a href="privacidad.php">Política de privacidad</a></p>
        </div>
    </footer>

    <a href="<?= e(whatsappLinkPublico(whatsappMensajePagina())) ?>"
       class="wa-float" target="_blank" rel="noopener noreferrer"
       aria-label="Contactar por WhatsApp">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.883 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
    </a>

    <?php require __DIR__ . '/contact-modal.php'; ?>
    <?php require __DIR__ . '/login-modal.php'; ?>
    <?php require __DIR__ . '/ficha-contact-modal.php'; ?>

    <script src="<?= ASSETS ?>/js/main.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/main.js') ?>" defer></script>
    <?php if (!empty($GLOBALS['propiedad_galeria'])): ?>
    <script src="<?= ASSETS ?>/js/propiedad-galeria.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/propiedad-galeria.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (!empty($GLOBALS['propiedad_codigo_copy'])): ?>
    <script src="<?= ASSETS ?>/js/admin-codigo-copy.js" defer></script>
    <?php endif; ?>
    <?php if (!empty($GLOBALS['propiedad_desc_expand'])): ?>
    <script src="<?= ASSETS ?>/js/propiedad-desc.js" defer></script>
    <?php endif; ?>
    <?php
    if (is_file(__DIR__ . '/../data/colombia.php')) {
        require_once __DIR__ . '/../data/colombia.php';
        colombiaFooterScripts();
    }
    if (is_file(__DIR__ . '/mapa.php')) {
        require_once __DIR__ . '/mapa.php';
        mapaPublicoFooterScripts();
    }
    ?>
</body>
</html>
