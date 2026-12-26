<?php
/**
 * Header global — definir antes de incluir:
 * $pageTitle, $navActive ('inicio'|'propiedades'|'servicios'|'nosotros'|'contacto')
 * $pageDescription (opcional)
 */
require_once __DIR__ . '/web-session.php';
sesionWebIniciar();
sesionWebVigilar();

$pageTitle = $pageTitle ?? SITE_NAME;
$pageDescription = $pageDescription ?? 'Inmobiliaria independiente en Medellín. Compra, venta y arriendo con asesoría personalizada.';
$navActive = $navActive ?? '';
$bodyClass = $bodyClass ?? 'page-inner';
$pageDescription = trim((string) preg_replace('/\s+/u', ' ', $pageDescription));
$pageImage = $pageImage ?? 'assets/img/apple-touch-icon.png';
if (!preg_match('~^https?://~', $pageImage)) {
    $pageImage = SITE_URL . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($pageImage, '/'))));
}
$pageCanonical = SITE_URL . '/' . ($pageCanonical ?? basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
if ($bodyClass === 'page-home') {
    $pageCanonical = SITE_URL . '/';
}
$isHome = ($bodyClass === 'page-home');
$usuarioWeb = usuarioWebActual();
$loginNext = urlencode(urlPaginaActual());
$loginHref = 'login.php?next=' . $loginNext;
if (function_exists('cargarFavoritosGlobales')) {
    cargarFavoritosGlobales($conn ?? null, $usuarioWeb);
}
?>
<!DOCTYPE html>
<html lang="es-CO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="google-site-verification" content="RVLbAamk1wJTzk5faJmBoClf9SoY9AVPrlQ3YH7ZXwE">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e(str_starts_with($pageTitle, SITE_NAME) ? $pageTitle : $pageTitle . ' — ' . SITE_NAME) ?></title>
<?php if (http_response_code() === 404): ?>
    <meta name="robots" content="noindex">
<?php else: ?>
    <link rel="canonical" href="<?= e($pageCanonical) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
    <meta property="og:locale" content="es_CO">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:url" content="<?= e($pageCanonical) ?>">
    <meta property="og:image" content="<?= e($pageImage) ?>">
<?php endif; ?>
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" href="/assets/img/logo.svg?v=2" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS ?>/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-logged-in="<?= $usuarioWeb ? '1' : '0' ?>">
    <header class="site-header<?= $isHome ? ' site-header--home' : ' site-header--solid' ?>" id="site-header">
        <div class="container header-inner">
            <a href="index.php" class="logo" aria-label="<?= e(SITE_NAME) ?> — Inicio">
                <img class="logo__mark" src="<?= ASSETS ?>/img/logo.svg" alt="" width="44" height="44">
                <span class="logo__text"><?= e(SITE_NAME) ?></span>
            </a>
            <nav class="site-nav" id="site-nav" aria-label="Principal">
                <a href="propiedades.php" class="<?= $navActive === 'propiedades' ? 'is-active' : '' ?>">Propiedades</a>
                <a href="servicios.php" class="<?= $navActive === 'servicios' ? 'is-active' : '' ?>">Servicios</a>
                <a href="nosotros.php" class="<?= $navActive === 'nosotros' ? 'is-active' : '' ?>">Nosotros</a>
                <a href="blog.php" class="<?= $navActive === 'blog' ? 'is-active' : '' ?>">Blog</a>
                <a href="contacto.php" class="<?= $navActive === 'contacto' ? 'is-active' : '' ?>">Contacto</a>
                <?php if ($usuarioWeb): ?>
                    <?php if (usuarioWebPuedePanel()): ?>
                        <a href="admin/dashboard.php">Panel</a>
                    <?php else: ?>
                        <a href="cuenta.php" class="<?= $navActive === 'cuenta' ? 'is-active' : '' ?>">Mi cuenta</a>
                    <?php endif; ?>
                    <a href="logout.php?next=<?= $loginNext ?>">Salir</a>
                <?php endif; ?>
                <a href="contacto.php" class="btn btn--gold nav-cta-mobile">Contactar</a>
            </nav>
            <div class="header-actions">
                <?php if ($usuarioWeb): ?>
                    <?php if (usuarioWebPuedePanel()): ?>
                        <a href="admin/dashboard.php" class="header-login-btn" aria-label="Ir al panel" title="Panel">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/></svg>
                        </a>
                    <?php else: ?>
                        <a href="cuenta.php" class="header-login-btn" aria-label="Mi cuenta" title="Mi cuenta">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/></svg>
                        </a>
                    <?php endif; ?>
                    <a href="logout.php?next=<?= $loginNext ?>" class="btn btn--outline header-login header-login--text">Salir</a>
                <?php else: ?>
                    <a href="<?= e($loginHref) ?>" class="header-login-btn" data-open-login aria-label="Iniciar sesión" title="Iniciar sesión">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z"/></svg>
                    </a>
                <?php endif; ?>
                <a href="contacto.php" class="btn btn--gold header-cta">Contactar</a>
                <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="site-nav">
                    <span></span><span></span><span></span>
                    <span class="sr-only">Menú</span>
                </button>
            </div>
        </div>
    </header>
    <main id="main-content">
