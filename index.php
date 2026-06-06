<?php
/**
 * Inicio — Propiedades destacadas desde MySQL (tabla propiedades)
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/data/colombia.php';

$pageTitle = 'Inicio';
$navActive = '';
$bodyClass = 'page-home';

$destacadas = [];
$dbError = null;
$heroBanner = null;
$heroImagen = heroBannerDefaultUrl();

try {
    $heroBanner = obtenerBannerHero($conn);
    $heroImagen = bannerImagenUrl($heroBanner);
    $sqlDestacadas = 'SELECT id, titulo, descripcion, ciudad, barrio, tipo, categoria, precio, moneda,
            habitaciones, banos, area_m2, area_total_m2, area_construida_m2,
            parqueadero, foto_principal, whatsapp
        FROM propiedades
        WHERE (activo = 1 OR activo IS NULL) AND destacada = 1
        ORDER BY created_at DESC LIMIT ' . (int) PROPS_FEATURED;
    $resDest = @$conn->query($sqlDestacadas);
    if ($resDest) {
        while ($row = $resDest->fetch_assoc()) {
            $destacadas[] = $row;
        }
    }
    if (count($destacadas) === 0) {
        $fDestacadas = [
            'q' => '', 'ciudad' => '', 'operacion' => '', 'categoria' => '',
            'precio_min' => '', 'precio_max' => '', 'habitaciones' => '', 'page' => 1,
        ];
        $result = listarPropiedades($conn, $fDestacadas, PROPS_FEATURED, 1);
        $destacadas = $result['items'];
    }
} catch (Throwable $e) {
    $dbError = true;
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero-home">
    <div class="hero-home__media" aria-hidden="true">
        <img
            src="<?= e($heroImagen) ?>"
            alt="<?= e($heroBanner['titulo'] ?? 'Inmobiliaria JV') ?>"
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
                Compra, vende o arrienda con asesoría personalizada. Casas, apartamentos y locales en las mejores zonas del país.
            </p>
            <div class="btn-group hero-home__actions">
                <a href="propiedades.php" class="btn btn--gold">Ver propiedades</a>
                <a href="contacto.php" class="btn btn--outline">Agendar cita</a>
            </div>
        </div>
        <form class="hero-search" method="get" action="propiedades.php" aria-label="Buscar propiedades">
            <div class="hero-search__grid">
                <?php
                renderColombiaUbicacion([
                    'prefix' => 'hero',
                    'split' => true,
                    'departamento_label' => 'Departamento',
                    'ciudad_label' => 'Ciudad',
                    'departamento_empty' => 'Todos',
                    'ciudad_empty' => 'Todas las ciudades',
                ]);
                ?>
                <div>
                    <label for="hero-operacion">Tipo</label>
                    <select name="operacion" id="hero-operacion">
                        <option value="">Venta o arriendo</option>
                        <?php foreach (operaciones() as $k => $label): ?>
                            <option value="<?= e($k) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="hero-precio">Precio máximo</label>
                    <input type="number" name="precio_max" id="hero-precio" placeholder="Ej. 500000000" min="0" step="1000000">
                </div>
                <div class="hero-search__submit">
                    <button type="submit" class="btn btn--gold">Buscar</button>
                </div>
            </div>
        </form>
    </div>
</section>

<section class="section section--white" id="destacadas">
    <div class="container">
        <header class="section-head section-head--center">
            <span class="section-eyebrow">Selección JV</span>
            <h2 class="section-title">Propiedades destacadas</h2>
            <p class="section-desc">Inmuebles curados desde nuestra base de datos. Cada ficha con información real y contacto directo.</p>
        </header>

        <?php if ($dbError): ?>
            <div class="alert alert--error">No se pudo conectar a MySQL. Revisa tu archivo <code>.env</code>.</div>
        <?php elseif (empty($destacadas)): ?>
            <div class="empty-state">
                <strong>Aún no hay propiedades publicadas</strong>
                <p>Agrega registros en la tabla <code>propiedades</code> para verlas aquí.</p>
            </div>
        <?php else: ?>
            <div class="properties-grid">
                <?php foreach ($destacadas as $p) {
                    include __DIR__ . '/includes/property-card.php';
                } ?>
            </div>
            <p style="text-align:center;margin-top:2.5rem">
                <a href="propiedades.php" class="btn btn--outline-dark">Ver todas las propiedades</a>
            </p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <header class="section-head section-head--center">
            <span class="section-eyebrow">Qué hacemos</span>
            <h2 class="section-title">Servicios integrales</h2>
        </header>
        <div class="services-grid">
            <article class="service-card">
                <svg class="service-card__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
                <h3>Compra asesorada</h3>
                <p>Te acompañamos desde la búsqueda hasta la escritura, con criterio y sin presión.</p>
            </article>
            <article class="service-card">
                <svg class="service-card__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <h3>Venta estratégica</h3>
                <p>Valoración realista, fotografía y difusión para cerrar al mejor precio posible.</p>
            </article>
            <article class="service-card">
                <svg class="service-card__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/></svg>
                <h3>Arriendo seguro</h3>
                <p>Filtramos inquilinos y gestionamos contratos con claridad legal y comercial.</p>
            </article>
        </div>
        <p style="text-align:center;margin-top:2rem">
            <a href="servicios.php" class="text-link">Conocer todos los servicios →</a>
        </p>
    </div>
</section>

<section class="stats">
    <div class="container stats__grid">
        <div class="stat">
            <p class="stat__num">150<span>+</span></p>
            <p class="stat__label">Propiedades gestionadas</p>
        </div>
        <div class="stat">
            <p class="stat__num">12</p>
            <p class="stat__label">Años de experiencia</p>
        </div>
        <div class="stat">
            <p class="stat__num">98<span>%</span></p>
            <p class="stat__label">Clientes satisfechos</p>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="container split">
        <div class="split__media">
            <img src="https://images.unsplash.com/photo-1560250097-0b93528c311a?w=800&q=85" alt="Equipo Inmobiliaria JV en Medellín" width="800" height="1000">
        </div>
        <div class="split__content">
            <span class="section-eyebrow">Sobre nosotros</span>
            <h2 class="section-title">Inmobiliaria JV nació en Medellín para hacer las cosas distinto</h2>
            <p>Somos un equipo pequeño, independiente y obsesionado con el detalle. No vendemos humo: analizamos cada zona, cada precio y cada expectativa antes de recomendar un inmueble.</p>
            <p>Creemos que comprar o vender una propiedad es una de las decisiones más importantes de la vida. Por eso priorizamos la transparencia, la disponibilidad y un trato cercano.</p>
            <a href="nosotros.php" class="btn btn--navy" style="margin-top:1rem">Nuestra historia</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <header class="section-head section-head--center">
            <span class="section-eyebrow">Testimonios</span>
            <h2 class="section-title">Lo que dicen nuestros clientes</h2>
        </header>
        <div class="testimonials-grid">
            <article class="testimonial">
                <p class="testimonial__stars">★★★★★</p>
                <blockquote>«Vendimos nuestro apartamento en El Poblado en menos de dos meses. JV fue claro con los números desde el primer día.»</blockquote>
                <cite><strong>Mariana &amp; Andrés</strong> Vendedores — Medellín</cite>
            </article>
            <article class="testimonial">
                <p class="testimonial__stars">★★★★★</p>
                <blockquote>«Llegamos desde Bogotá sin conocer la ciudad. Nos guiaron barrio por barrio hasta encontrar exactamente lo que buscábamos.»</blockquote>
                <cite><strong>Carlos R.</strong> Comprador — Envigado</cite>
            </article>
            <article class="testimonial">
                <p class="testimonial__stars">★★★★★</p>
                <blockquote>«Arrendamos local comercial con contrato impecable. Respuesta rápida por WhatsApp y sin sorpresas en la letra pequeña.»</blockquote>
                <cite><strong>Inversiones LM</strong> Arrendador — Laureles</cite>
            </article>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>¿Listo para dar el siguiente paso?</h2>
                <p>Agenda una cita sin compromiso. Te escuchamos y te proponemos opciones con sentido.</p>
            </div>
            <a href="contacto.php" class="btn btn--gold">Contactar ahora</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
