<?php
$pageTitle = 'Nosotros';
$navActive = 'nosotros';
$pageDescription = 'Conoce a Inmobiliaria JV: inmobiliaria independiente en Medellín con más de 12 años de experiencia.';
require_once __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/header.php';
?>

<?php
renderPageHero(
    'Inmobiliaria JV',
    'Independientes, locales y comprometidos con cada cliente que confía en nosotros.',
    'Nuestra historia',
    [
        ['label' => 'Inicio', 'href' => 'index.php'],
        ['label' => 'Nosotros'],
    ]
);
?>

<section class="section">
    <div class="container split">
        <div class="split__media">
            <img src="https://images.unsplash.com/photo-1600880292089-90a7e086ee0c?w=800&q=85" alt="Asesor inmobiliario Inmobiliaria JV" width="800" height="1000">
        </div>
        <div class="split__content">
            <h2 class="section-title">Nacimos en Medellín para ponerle rostro al sector inmobiliario</h2>
            <p>Inmobiliaria JV surge de una convicción simple: el mercado inmobiliario necesita menos ruido y más verdad. Llevamos más de una década acompañando familias e inversionistas en compras, ventas y arriendos en el Valle de Aburrá y otras ciudades.</p>
            <p>No somos una franquicia ni un call center. Conoces quién te atiende, tienes su WhatsApp y recibes respuestas honestas — aunque no sean las que querías escuchar.</p>
            <p>Nuestro catálogo digital se alimenta en tiempo real de nuestra base de datos: cada propiedad que ves en el sitio existe y está disponible para consulta.</p>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="container">
        <header class="section-head section-head--center">
            <span class="section-eyebrow">Valores</span>
            <h2 class="section-title">En qué creemos</h2>
        </header>
        <div class="values-grid">
            <div class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                <h3>Transparencia</h3>
                <p style="font-size:0.9rem;color:var(--text-muted);margin-top:0.5rem">Precios y condiciones claras desde el primer contacto.</p>
            </div>
            <div class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                <h3>Conocimiento local</h3>
                <p style="font-size:0.9rem;color:var(--text-muted);margin-top:0.5rem">Medellín y el área metropolitana en la sangre.</p>
            </div>
            <div class="value-card">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                <h3>Cercanía</h3>
                <p style="font-size:0.9rem;color:var(--text-muted);margin-top:0.5rem">Trato humano, sin automatizar la confianza.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <header class="section-head">
            <span class="section-eyebrow">Trayectoria</span>
            <h2 class="section-title">Hitos que nos definen</h2>
        </header>
        <div class="timeline">
            <div class="timeline-item">
                <span class="timeline-year">2013</span>
                <div>
                    <h3>Inicio en Medellín</h3>
                    <p style="color:var(--text-muted)">Primeras ventas y arriendos en El Poblado y Laureles.</p>
                </div>
            </div>
            <div class="timeline-item">
                <span class="timeline-year">2018</span>
                <div>
                    <h3>Expansión regional</h3>
                    <p style="color:var(--text-muted)">Operación en Bogotá, Cali y costa atlántica para clientes inversionistas.</p>
                </div>
            </div>
            <div class="timeline-item">
                <span class="timeline-year">2024</span>
                <div>
                    <h3>Plataforma digital</h3>
                    <p style="color:var(--text-muted)">Lanzamiento de inmobijv.com con catálogo conectado a MySQL en tiempo real.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="container" style="text-align:center">
        <a href="propiedades.php" class="btn btn--gold">Explorar propiedades</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
