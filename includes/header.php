<?php
/**
 * Header global — definir antes de incluir:
 * $pageTitle, $navActive ('inicio'|'propiedades'|'servicios'|'nosotros'|'contacto')
 * $pageDescription (opcional)
 */
require_once __DIR__ . '/web-session.php';
sesionWebIniciar();

$pageTitle = $pageTitle ?? SITE_NAME;
$pageDescription = $pageDescription ?? 'Inmobiliaria independiente en Medellín. Compra, venta y arriendo con asesoría personalizada.';
$navActive = $navActive ?? '';
$bodyClass = $bodyClass ?? 'page-inner';
$isHome = ($bodyClass === 'page-home');
$usuarioWeb = usuarioWebActual();
$loginNext = urlencode(urlPaginaActual());
$loginHref = 'login.php?next=' . $loginNext;
?>
<!DOCTYPE html>
<html lang="es-CO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?> — <?= e(SITE_NAME) ?></title>
    <link rel="icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS ?>/css/style.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
    <header class="site-header<?= $isHome ? ' site-header--home' : ' site-header--solid' ?>" id="site-header">
        <div class="container header-inner">
            <a href="index.php" class="logo" aria-label="<?= e(SITE_NAME) ?> — Inicio">
                <span class="logo__mark">JV</span>
                <span class="logo__text">Inmobiliaria</span>
            </a>
            <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="site-nav">
                <span></span><span></span><span></span>
                <span class="sr-only">Menú</span>
            </button>
            <nav class="site-nav" id="site-nav" aria-label="Principal">
                <a href="propiedades.php" class="<?= $navActive === 'propiedades' ? 'is-active' : '' ?>">Propiedades</a>
                <a href="servicios.php" class="<?= $navActive === 'servicios' ? 'is-active' : '' ?>">Servicios</a>
                <a href="nosotros.php" class="<?= $navActive === 'nosotros' ? 'is-active' : '' ?>">Nosotros</a>
                <a href="contacto.php" class="<?= $navActive === 'contacto' ? 'is-active' : '' ?>">Contacto</a>
                <?php if ($usuarioWeb): ?>
                    <?php if (usuarioWebPuedePanel()): ?>
                        <a href="admin/dashboard.php">Panel</a>
                    <?php endif; ?>
                    <a href="logout.php?next=<?= $loginNext ?>">Salir</a>
                <?php else: ?>
                    <a href="<?= e($loginHref) ?>" class="<?= $navActive === 'login' ? 'is-active' : '' ?>">Iniciar sesión</a>
                <?php endif; ?>
                <a href="contacto.php" class="btn btn--gold nav-cta-mobile">Contactar</a>
            </nav>
            <div class="header-actions">
                <?php if ($usuarioWeb): ?>
                    <?php if (usuarioWebPuedePanel()): ?>
                        <a href="admin/dashboard.php" class="btn btn--outline header-login">Panel</a>
                    <?php endif; ?>
                    <a href="logout.php?next=<?= $loginNext ?>" class="btn btn--outline header-login">Salir</a>
                <?php else: ?>
                    <a href="<?= e($loginHref) ?>" class="btn btn--outline header-login">Iniciar sesión</a>
                <?php endif; ?>
                <a href="contacto.php" class="btn btn--gold header-cta">Contactar</a>
            </div>
        </div>
    </header>
    <main id="main-content">
