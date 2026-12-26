<?php
$pageTitle = 'Servicios';
$navActive = 'servicios';
$bodyClass = 'page-inner page-no-hero';
$pageDescription = 'Compra, venta, arriendo, administración de propiedades, asesoría, avalúos e inversión inmobiliaria en Medellín y Colombia.';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/header.php';

$servicios = [
    [
        'titulo' => 'Compra',
        'desc' => 'Te ayudamos a encontrar el inmueble correcto según presupuesto, zona y estilo de vida. Visitas organizadas y negociación a tu favor.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/>',
    ],
    [
        'titulo' => 'Venta',
        'desc' => 'Estrategia de precio, preparación del inmueble y difusión multicanal para vender en el tiempo y valor que mereces.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
    ],
    [
        'titulo' => 'Arriendo',
        'desc' => 'Gestión de arrendatarios, contratos claros y seguimiento durante toda la vigencia del arriendo.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/>',
    ],
    [
        'titulo' => 'Administración',
        'desc' => 'Nos encargamos del manejo general de tu propiedad para que no tengas que estar pendiente del día a día.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5M3.75 21V5.25A2.25 2.25 0 016 3h6a2.25 2.25 0 012.25 2.25V21m0-11.25H18A2.25 2.25 0 0120.25 12v9M7.5 7.5h3m-3 4.5h3m-3 4.5h3"/>',
    ],
    [
        'titulo' => 'Asesoría',
        'desc' => 'Segunda opinión experta antes de firmar. Revisamos documentos, precios de mercado y riesgos ocultos.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/>',
    ],
    [
        'titulo' => 'Avalúos',
        'desc' => 'Estimaciones de valor basadas en comparables reales de la zona. Útiles para venta, compra o trámites.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.945.592 2.373 1.516m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>',
    ],
    [
        'titulo' => 'Inversión',
        'desc' => 'Identificamos oportunidades con rentabilidad en Medellín y ciudades clave. Enfoque en datos, no en modas.',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>',
    ],
];
?>

<section class="section">
    <div class="container">
        <div class="services-grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">
            <?php foreach ($servicios as $s): ?>
                <article class="service-card">
                    <svg class="service-card__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><?= $s['icon'] ?></svg>
                    <h3><?= e($s['titulo']) ?></h3>
                    <p><?= e($s['desc']) ?></p>
                    <a class="service-card__wa" target="_blank" rel="noopener"
                       href="<?= e(whatsappLinkPublico('Hola, quiero información sobre el servicio de ' . $s['titulo'] . '.')) ?>">Consultar por WhatsApp →</a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--white">
    <div class="container">
        <div class="cta-banner">
            <div>
                <h2>¿Cuál servicio necesitas?</h2>
                <p>Cuéntanos tu caso y armamos un plan a medida.</p>
            </div>
            <a href="contacto.php" class="btn btn--gold">Hablar con JV</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
