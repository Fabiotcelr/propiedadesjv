<?php
/** Mapa del sitio para buscadores — se sirve como /sitemap.xml (ver .htaccess). */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$urls = ['', 'propiedades.php', 'servicios.php', 'nosotros.php', 'contacto.php', 'blog.php', 'privacidad.php'];
foreach (array_keys(require __DIR__ . '/data/blog.php') as $slug) {
    $urls[] = 'blog.php?a=' . $slug;
}
try {
    $res = $conn->query('SELECT id FROM propiedades WHERE ' . activoWhere() . ' ORDER BY id DESC LIMIT 5000');
    while ($row = $res->fetch_assoc()) {
        $urls[] = 'propiedad.php?id=' . (int) $row['id'];
    }
} catch (Throwable $e) {
    error_log('Sitemap: ' . $e->getMessage());
}

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $url) {
    echo '  <url><loc>' . e(SITE_URL . '/' . $url) . '</loc></url>' . "\n";
}
echo "</urlset>\n";
