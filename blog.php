<?php
/** Blog: listado y artículo (blog.php?a=identificador). Contenido en data/blog.php */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$articulos = require __DIR__ . '/data/blog.php';
$slug = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
$art = $slug !== '' ? ($articulos[$slug] ?? null) : null;

$fechaBlog = static function (string $f): string {
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    [$a, $m, $d] = array_map('intval', explode('-', $f));

    return $d . ' de ' . $meses[$m - 1] . ' de ' . $a;
};

$navActive = 'blog';
$bodyClass = 'page-inner page-no-hero';
if ($slug !== '' && !$art) {
    http_response_code(404);
    $pageTitle = 'Artículo no encontrado';
} elseif ($art) {
    $pageTitle = $art['titulo'];
    $pageDescription = $art['resumen'];
    $pageCanonical = 'blog.php?a=' . $slug;
} else {
    $pageTitle = 'Blog: vivienda, arriendo y crédito en Medellín';
    $pageDescription = 'Guías claras sobre subsidios, precios, arriendo y crédito de vivienda en Medellín y Colombia para 2027.';
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
<?php if ($slug !== '' && !$art): ?>
    <div class="container empty-state">
        <h1 class="section-title">Artículo no encontrado</h1>
        <p style="margin-top:1rem"><a href="blog.php" class="btn btn--gold">Ver el blog</a></p>
    </div>
<?php elseif ($art): ?>
    <article class="container legal">
        <p><a href="blog.php">← Blog</a></p>
        <h1 class="section-title"><?= e($art['titulo']) ?></h1>
        <p class="legal__fecha">Publicado el <time datetime="<?= e($art['fecha']) ?>"><?= e($fechaBlog($art['fecha'])) ?></time> · <?= e(SITE_NAME) ?></p>
        <?= $art['html'] ?>

        <h2>Fuentes</h2>
        <ul>
            <?php foreach ($art['fuentes'] as $nombre => $url): ?>
                <li><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($nombre) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <p class="legal__fecha">Información general a la fecha de publicación; no es asesoría legal ni financiera. Confirma las cifras y requisitos con la entidad correspondiente.</p>
        <p><a class="btn btn--wa" style="width:auto" target="_blank" rel="noopener"
              href="<?= e(whatsappLinkPublico('Hola, leí en su web «' . $art['titulo'] . '» y quiero asesoría.')) ?>">Preguntar por WhatsApp</a></p>

        <h2>Sigue leyendo</h2>
        <ul>
            <?php foreach (array_slice(array_diff_key($articulos, [$slug => 1]), 0, 3, true) as $s => $a): ?>
                <li><a href="blog.php?a=<?= e($s) ?>"><?= e($a['titulo']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </article>
    <script type="application/ld+json"><?= json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $art['titulo'],
        'description' => $art['resumen'],
        'datePublished' => $art['fecha'],
        'inLanguage' => 'es-CO',
        'mainEntityOfPage' => SITE_URL . '/blog.php?a=' . $slug,
        'author' => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => SITE_URL],
        'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php else: ?>
    <div class="container">
        <h1 class="section-title">Blog de vivienda</h1>
        <p style="color:var(--text-muted);margin:0.75rem 0 2rem">Lo que cambia para comprar, vender y arrendar en 2027.</p>
        <div class="blog-grid">
            <?php foreach ($articulos as $s => $a): ?>
                <article class="service-card">
                    <p class="legal__fecha"><?= e($fechaBlog($a['fecha'])) ?></p>
                    <h2 class="blog-card__title"><a href="blog.php?a=<?= e($s) ?>"><?= e($a['titulo']) ?></a></h2>
                    <p><?= e($a['resumen']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
