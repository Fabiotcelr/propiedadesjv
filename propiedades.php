<?php
/**
 * Listado de propiedades — filtros + paginación (MySQL: propiedades)
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/data/colombia.php';

$pageTitle = 'Propiedades en venta y arriendo en Medellín y Antioquia';
$navActive = 'propiedades';
$bodyClass = 'page-inner page-no-hero';
$pageDescription = 'Explora casas, apartamentos y locales en venta y arriendo. Filtros por ciudad, categoría y precio.';

$f = parseFiltrosPropiedades();
$items = [];
$total = 0;
$pages = 1;
$page = $f['page'];
$dbError = null;

try {
    $result = listarPropiedades($conn, $f, propiedadesPorPagina(), $page);
    $items = $result['items'];
    $total = $result['total'];
    $pages = $result['pages'];
    $page = $result['page'];
} catch (Throwable $e) {
    $dbError = true;
}

if ($page > 1) {
    $pageCanonical = 'propiedades.php?page=' . (int) $page;
}
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container listings-layout">
        <aside class="filters-sidebar">
            <h2>Filtrar</h2>
            <form method="get" action="propiedades.php">
                <div class="filter-field">
                    <label for="q">Buscar</label>
                    <input type="search" name="q" id="q" value="<?= e($f['q']) ?>" placeholder="Título, barrio…">
                </div>
                <div class="filter-field">
                    <label for="operacion">Operación</label>
                    <select name="operacion" id="operacion">
                        <option value="">Todas</option>
                        <?php foreach (operaciones() as $k => $label): ?>
                            <option value="<?= e($k) ?>"<?= $f['operacion'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="categoria">Categoría</label>
                    <select name="categoria" id="categoria">
                        <option value="">Todas</option>
                        <?php foreach (categorias() as $k => $label): ?>
                            <option value="<?= e($k) ?>"<?= $f['categoria'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php
                renderColombiaUbicacion([
                    'prefix' => 'filtros',
                    'ciudad' => $f['ciudad'],
                    'departamento_empty' => 'Todos',
                    'ciudad_empty' => 'Todas las ciudades',
                    'wrapper_class' => 'colombia-ubicacion--filters',
                    'field_class' => 'filter-field',
                ]);
                ?>
                <div class="filter-field">
                    <label for="precio_min">Precio mínimo</label>
                    <input type="number" name="precio_min" id="precio_min" value="<?= e((string) $f['precio_min']) ?>" min="0" step="1000000" placeholder="0">
                </div>
                <div class="filter-field">
                    <label for="precio_max">Precio máximo</label>
                    <input type="number" name="precio_max" id="precio_max" value="<?= e((string) $f['precio_max']) ?>" min="0" step="1000000">
                </div>
                <div class="filter-field">
                    <label for="habitaciones">Mín. habitaciones</label>
                    <select name="habitaciones" id="habitaciones">
                        <option value="">Cualquiera</option>
                        <?php for ($h = 1; $h <= 5; $h++): ?>
                            <option value="<?= $h ?>"<?= (string) $f['habitaciones'] === (string) $h ? ' selected' : '' ?>><?= $h ?>+</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn--gold">Aplicar filtros</button>
                    <a href="propiedades.php" class="btn btn--outline-dark">Limpiar</a>
                </div>
            </form>
        </aside>

        <div id="listado">
            <div class="listings-toolbar">
                <p class="listings-count">
                    <?php if (!$dbError): ?>
                        <?= (int) $total ?> propiedad<?= $total !== 1 ? 'es' : '' ?>
                        <?php if ($pages > 1): ?> · Página <?= (int) $page ?> de <?= (int) $pages ?><?php endif; ?>
                    <?php endif; ?>
                </p>
                <?php if (!$dbError && $pages > 1): ?>
                    <div class="listings-toolbar__pager">
                        <?php
                        $qsTop = queryPropiedades();
                        $baseTop = 'propiedades.php?' . ($qsTop !== '' ? $qsTop . '&' : '');
                        if ($page > 1): ?>
                            <a class="listings-pager-btn" href="<?= e($baseTop . 'page=' . ($page - 1) . '#listado') ?>">Anterior</a>
                        <?php endif; ?>
                        <?php if ($page < $pages): ?>
                            <a class="listings-pager-btn listings-pager-btn--next" href="<?= e($baseTop . 'page=' . ($page + 1) . '#listado') ?>">Siguiente</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($dbError): ?>
                <div class="alert alert--error">Error al consultar MySQL. Verifica <code>.env</code> y la tabla <code>propiedades</code>.</div>
            <?php elseif (empty($items)): ?>
                <div class="empty-state">
                    <strong>Sin resultados</strong>
                    <p>Prueba ampliando los filtros o <a href="propiedades.php" class="text-link">ver todo el catálogo</a>.</p>
                </div>
            <?php else: ?>
                <div class="listings-cards" data-carousel>
                    <div class="properties-grid" data-carousel-track>
                        <?php foreach ($items as $p) {
                            include __DIR__ . '/includes/property-card.php';
                        } ?>
                    </div>
                    <?php if (count($items) > 1): ?>
                        <button type="button" class="listings-cards__nav listings-cards__nav--prev" data-carousel-prev aria-label="Tarjeta anterior">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            <span>Anterior</span>
                        </button>
                        <button type="button" class="listings-cards__nav listings-cards__nav--next" data-carousel-next aria-label="Tarjeta siguiente">
                            <span>Siguiente</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    <?php endif; ?>
                </div>

                <?php renderPaginacionListado((int) $page, (int) $pages); ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
