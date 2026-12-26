<?php
/**
 * Inicio — buscador, destacadas, venta, arriendo, valores y contacto.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web-session.php';
require_once __DIR__ . '/data/colombia.php';

$pageTitle = 'Propiedades JV Medellín | Inmobiliaria: venta y arriendo';
$navActive = '';
$bodyClass = 'page-home';
$pageDescription = 'Propiedades JV, inmobiliaria en Medellín. Compra, vende o arrienda casas, apartamentos, fincas y locales en el Valle de Aburrá y Antioquia.';

$destacadas = [];
$enVenta = [];
$enArriendo = [];
$totalVenta = 0;
$totalArriendo = 0;
$ciudades = [];
$hayArriendo = false;
$dbError = null;
$heroBanner = null;
$heroImagen = heroBannerDefaultUrl();

$fVenta = parseFiltrosHomeSeccion('v', 'venta');
$fArriendo = parseFiltrosHomeSeccion('a', 'arriendo');

$contactoOk = isset($_GET['contacto']) && $_GET['contacto'] === 'ok';
$contactoError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['home_contacto'])) {
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $telefono = telefonoCompletoDesdePost();
    $mensaje = trim((string) ($_POST['mensaje'] ?? ''));

    if ($nombre === '') {
        $contactoError = 'Indica tu nombre para agendar la cita.';
    } elseif (!telefonoPostEsValido()) {
        $contactoError = 'Indica tu teléfono y el código de área.';
    } elseif (!politicaAceptada()) {
        $contactoError = 'Debes autorizar el tratamiento de tus datos para continuar.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contactoError = 'Revisa el correo electrónico.';
    } else {
        if ($mensaje === '') {
            $mensaje = 'Solicitud de cita desde la página de inicio.';
        }
        $ok = guardarContacto($conn, [
            'propiedad_id' => null,
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => $telefono,
            'interes' => 'cita',
            'mensaje' => $mensaje,
            'origen' => 'inicio',
            'tipo_accion' => 'contactar',
        ]);
        if ($ok) {
            sesionWebIniciar();
            $_SESSION['consulta_enviada'] = ['nombre' => $nombre, 'mensaje' => $mensaje];
            header('Location: index.php?contacto=ok#contacto');
            exit;
        }
        $contactoError = 'No se pudo enviar. Intenta por WhatsApp.';
    }
}

try {
    $heroBanner = obtenerBannerHero($conn);
    $heroImagen = bannerImagenUrl($heroBanner);
    $ciudades = ciudadesDisponibles($conn);
    $destacadas = listarPropiedadesDestacadas($conn, PROPS_FEATURED);

    $resVenta = listarPropiedades($conn, $fVenta, PROPS_HOME_GRID, 1);
    $enVenta = $resVenta['items'];
    $totalVenta = $resVenta['total'];

    $hayArriendo = contarPorOperacion($conn, 'arriendo') > 0;
    if ($hayArriendo) {
        $resArriendo = listarPropiedades($conn, $fArriendo, PROPS_HOME_GRID, 1);
        $enArriendo = $resArriendo['items'];
        $totalArriendo = $resArriendo['total'];
    }
} catch (Throwable $e) {
    $dbError = true;
}

$heroOperacion = trim((string) ($_GET['operacion'] ?? 'venta'));
if (!isset(operaciones()[$heroOperacion])) {
    $heroOperacion = 'venta';
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero-home">
    <div class="hero-home__media" aria-hidden="true">
        <img
            src="<?= e(fotoLigera($heroImagen, 1600)) ?>"
            srcset="<?= e(fotoSrcset($heroImagen, [800, 1200, 1600])) ?>"
            sizes="100vw"
            alt=""
            width="1920"
            height="1080"
            fetchpriority="high"
        >
    </div>
    <div class="hero-home__shade" aria-hidden="true"></div>
    <div class="container hero-home__inner">
        <div class="hero-home__content">
            <p class="hero-home__eyebrow">Medellín · Colombia</p>
            <h1>Tu propiedad ideal <span class="hero-home__accent">en Colombia</span></h1>
            <p class="hero-home__sub">
                Propiedades JV, tu inmobiliaria en Medellín. Compra, vende o arrienda con asesoría personalizada. Casas, apartamentos y locales en las mejores zonas del país.
            </p>
            <div class="btn-group hero-home__actions">
                <a href="propiedades.php" class="btn btn--gold">Ver propiedades</a>
                <a href="#contacto" class="btn btn--outline">Agendar cita</a>
            </div>
        </div>

        <form class="hero-search" method="get" action="propiedades.php" aria-label="Buscar propiedades">
            <div class="hero-search__tabs" role="radiogroup" aria-label="Tipo de operación">
                <?php foreach (operaciones() as $k => $label): ?>
                    <label class="hero-search__tab">
                        <input type="radio" name="operacion" value="<?= e($k) ?>"<?= $heroOperacion === $k ? ' checked' : '' ?>>
                        <span><?= e($label) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="hero-search__grid">
                <?php
                renderColombiaUbicacion([
                    'prefix' => 'hero',
                    'split' => true,
                    'departamento_label' => 'Ubicación',
                    'ciudad_label' => 'Ciudad',
                    'departamento_empty' => 'Departamento',
                    'ciudad_empty' => 'Todas las ciudades',
                ]);
                ?>
                <div>
                    <label for="hero-precio">Precio máximo</label>
                    <input type="number" name="precio_max" id="hero-precio" placeholder="Ej. 500000000" min="0" step="1000000" inputmode="numeric">
                </div>
                <div class="hero-search__submit">
                    <button type="submit" class="btn btn--gold" enterkeyhint="search">Buscar</button>
                </div>
            </div>
        </form>
    </div>
</section>

<?php if ($dbError): ?>
    <section class="section">
        <div class="container">
            <div class="alert alert--error">No se pudo conectar a MySQL. Revisa tu archivo <code>.env</code>.</div>
        </div>
    </section>
<?php endif; ?>

<?php if (!$dbError && $destacadas !== []): ?>
<section class="section home-featured" id="destacadas">
    <div class="container">
        <header class="section-head section-head--row section-head--on-dark">
            <div>
                <span class="section-eyebrow">En venta</span>
                <h2 class="section-title">Propiedades destacadas</h2>
                <p class="section-desc">Inmuebles seleccionados a mano: ubicación, precio y metros claros en cada ficha.</p>
            </div>
            <a href="propiedades.php?operacion=venta" class="section-head__link">Ver todas →</a>
        </header>

        <div class="home-carousel" data-carousel>
            <button type="button" class="home-carousel__nav home-carousel__nav--prev" data-carousel-prev aria-label="Anterior">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <div class="home-carousel__track" data-carousel-track>
                <?php foreach ($destacadas as $p) {
                    $cardDestacada = true;
                    include __DIR__ . '/includes/property-card.php';
                } ?>
            </div>
            <button type="button" class="home-carousel__nav home-carousel__nav--next" data-carousel-next aria-label="Siguiente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!$dbError): ?>
    <?php
    $homeSec = [
        'id' => 'venta',
        'prefix' => 'v',
        'operacion' => 'venta',
        'items' => $enVenta,
        'total' => $totalVenta,
        'filtros' => $fVenta,
        'ciudades' => $ciudades,
        'eyebrow' => 'Catálogo',
        'title' => 'Propiedades en venta',
        'white' => $destacadas === [],
    ];
    require __DIR__ . '/includes/home-listings.php';
    ?>

    <?php if ($hayArriendo): ?>
        <?php
        $homeSec = [
            'id' => 'arriendo',
            'prefix' => 'a',
            'operacion' => 'arriendo',
            'items' => $enArriendo,
            'total' => $totalArriendo,
            'filtros' => $fArriendo,
            'ciudades' => $ciudades,
            'eyebrow' => 'Catálogo',
            'title' => 'Propiedades en arriendo',
            'white' => $destacadas !== [],
        ];
        require __DIR__ . '/includes/home-listings.php';
        ?>
    <?php endif; ?>
<?php endif; ?>

<?php
$valuesWhite = $hayArriendo ? ($destacadas === []) : ($destacadas !== []);
?>
<section class="section<?= $valuesWhite ? ' section--white' : '' ?>" id="por-que">
    <div class="container">
        <header class="section-head section-head--center">
            <span class="section-eyebrow">Propiedades JV</span>
            <h2 class="section-title">¿Por qué elegirnos?</h2>
            <p class="section-desc">Un equipo pequeño, independiente y obsesionado con el detalle. Te acompañamos sin presión y con números claros.</p>
        </header>
        <div class="values-grid values-grid--home">
            <article class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                <h3>Asesoría personalizada</h3>
                <p>Conoces quién te atiende. WhatsApp directo y recomendaciones honestas, aunque no sean las que querías oír.</p>
            </article>
            <article class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h3>7 años de experiencia</h3>
                <p>En Medellín y el Valle de Aburrá, acompañando familias e inversionistas en compra, venta y arriendo.</p>
            </article>
            <article class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                <h3>Transparencia</h3>
                <p>Precios, condiciones y zona analizados antes de recomendar. Sin humo: cada ficha existe y está disponible.</p>
            </article>
            <article class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
                <h3>Respuesta rápida</h3>
                <p>Agenda una cita o escríbenos por WhatsApp. Te respondemos en horario hábil, sin call center ni bots.</p>
            </article>
        </div>
    </div>
</section>

<section class="section home-cta-section" id="contacto">
    <div class="container">
        <div class="home-cta">
            <div class="home-cta__copy">
                <span class="section-eyebrow">Hablemos</span>
                <h2 class="section-title">¿Listo para dar el siguiente paso?</h2>
                <p>Déjanos tus datos y te contactamos. También puedes escribirnos ahora mismo por WhatsApp.</p>
                <a href="<?= e(whatsappLink(null, 'Hola, quiero agendar una cita con Propiedades JV.')) ?>"
                   class="btn btn--wa home-cta__wa"
                   target="_blank"
                   rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.883 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    WhatsApp directo
                </a>
            </div>

            <div class="home-cta__form">
                <?php if ($contactoOk): ?>
                    <div class="alert alert--success">Gracias. Recibimos tus datos y te contactaremos pronto.</div>
                    <?php renderBotonSeguimiento((string) ($_SESSION['consulta_enviada']['nombre'] ?? ''), '', (string) ($_SESSION['consulta_enviada']['mensaje'] ?? '')); ?>
                <?php else: ?>
                    <?php if ($contactoError): ?>
                        <div class="alert alert--error"><?= e($contactoError) ?></div>
                    <?php endif; ?>
                    <form method="post" action="index.php#contacto" class="home-contact-form">
                        <input type="hidden" name="home_contacto" value="1">
                        <?php renderAntispam(); ?>
                        <div class="form-field">
                            <label for="home-nombre">Nombre *</label>
                            <input type="text" id="home-nombre" name="nombre" required autocomplete="name" value="<?= e($_POST['nombre'] ?? '') ?>">
                        </div>
                        <?php renderCampoTelefono('home-telefono', 'Teléfono *'); ?>
                        <div class="form-field">
                            <label for="home-email">Email</label>
                            <input type="email" id="home-email" name="email" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="form-field">
                            <label for="home-mensaje">¿Qué buscas?</label>
                            <textarea id="home-mensaje" name="mensaje" rows="3" placeholder="Cuéntanos en pocas líneas…"><?= e($_POST['mensaje'] ?? '') ?></textarea>
                        </div>
                        <?php renderAceptaPolitica('home-politica'); ?>
                        <button type="submit" class="btn btn--gold" style="width:100%">Agendar cita</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php $datosNegocio = [
    '@context' => 'https://schema.org',
    '@type' => 'RealEstateAgent',
    'name' => SITE_NAME,
    'alternateName' => ['Propiedades JV Medellín', 'Inmobiliaria JV'],
    'url' => SITE_URL . '/',
    'logo' => SITE_URL . '/assets/img/apple-touch-icon.png',
    'image' => SITE_URL . '/assets/img/apple-touch-icon.png',
    'telephone' => '+' . sitePhoneRaw(),
    'email' => siteEmail(),
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Medellín', 'addressRegion' => 'Antioquia', 'addressCountry' => 'CO'],
    'areaServed' => 'Medellín y Valle de Aburrá',
    'openingHours' => 'Mo-Fr 08:00-17:00',
];
if ($redes = array_values(siteRedes())) {
    $datosNegocio['sameAs'] = $redes;
}
$datosSitio = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => SITE_NAME, 'alternateName' => 'Propiedades JV Medellín', 'url' => SITE_URL . '/'];
echo '<script type="application/ld+json">' . json_encode([$datosNegocio, $datosSitio], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
require __DIR__ . '/includes/footer.php'; ?>
