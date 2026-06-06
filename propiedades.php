<?php
/**
 * Listado de propiedades — filtros + paginación (MySQL: propiedades)
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/data/colombia.php';

$pageTitle = 'Propiedades';
$navActive = 'propiedades';
$pageDescription = 'Explora casas, apartamentos y locales en venta y arriendo. Filtros por ciudad, categoría y precio.';

$f = parseFiltrosPropiedades();
$items = [];
$total = 0;
$pages = 1;
$page = $f['page'];
$dbError = null;

try {
    $result = listarPropiedades($conn, $f, PROPS_PER_PAGE, $page);
    $items = $result['items'];
    $total = $result['total'];
    $pages = $result['pages'];
    $page = $result['page'];
} catch (Throwable $e) {
    $dbError = true;
}

require __DIR__ . '/includes/header.php';
?>

<?php
renderPageHero(
    'Propiedades disponibles',
    'Filtra por operación, categoría, ciudad y precio. Datos en tiempo real desde la base de datos.',
    'Catálogo',
    [
        ['label' => 'Inicio', 'href' => 'index.php'],
        ['label' => 'Propiedades'],
    ]
);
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

        <div>
            <div class="listings-toolbar">
                <p class="listings-count">
                    <?php if (!$dbError): ?>
                        <?= (int) $total ?> propiedad<?= $total !== 1 ? 'es' : '' ?>
                        <?php if ($pages > 1): ?> · Página <?= (int) $page ?> de <?= (int) $pages ?><?php endif; ?>
                    <?php endif; ?>
                </p>
            </div>

            <?php if ($dbError): ?>
                <div class="alert alert--error">Error al consultar MySQL. Verifica <code>.env</code> y la tabla <code>propiedades</code>.</div>
            <?php elseif (empty($items)): ?>
                <div class="empty-state">
                    <strong>Sin resultados</strong>
                    <p>Prueba ampliando los filtros o <a href="propiedades.php" class="text-link">ver todo el catálogo</a>.</p>
                </div>
            <?php else: ?>
                <div class="properties-grid">
                    <?php foreach ($items as $p) {
                        include __DIR__ . '/includes/property-card.php';
                    } ?>
                </div>

                <?php if ($pages > 1):
                    $qs = queryPropiedades();
                ?>
                    <nav class="pagination" aria-label="Paginación">
                        <?php if ($page > 1): ?>
                            <a href="?<?= e($qs) ?>&page=<?= $page - 1 ?>" aria-label="Anterior">←</a>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $pages; $i++):
                            if ($pages > 7 && abs($i - $page) > 2 && $i !== 1 && $i !== $pages) {
                                if ($i === 2 || $i === $pages - 1) echo '<span>…</span>';
                                continue;
                            }
                        ?>
                            <?php if ($i === $page): ?>
                                <span class="is-current" aria-current="page"><?= $i ?></span>
                            <?php else: ?>
                                <a href="?<?= e($qs) ?>&page=<?= $i ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $pages): ?>
                            <a href="?<?= e($qs) ?>&page=<?= $page + 1 ?>" aria-label="Siguiente">→</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
