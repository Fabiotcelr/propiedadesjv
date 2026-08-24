<?php
/**
 * Sección de listado en inicio (venta / arriendo).
 *
 * @var array{
 *   id:string, prefix:string, operacion:string, items:array, total:int,
 *   filtros:array, ciudades:array, eyebrow:string, title:string, white?:bool
 * } $homeSec
 */
$secId = $homeSec['id'];
$prefix = $homeSec['prefix'];
$operacion = $homeSec['operacion'];
$items = $homeSec['items'];
$total = (int) $homeSec['total'];
$filtros = $homeSec['filtros'];
$ciudades = $homeSec['ciudades'];
$white = !empty($homeSec['white']);
$selCiudad = valorFiltroHome($prefix, 'ciudad');
$selTipo = valorFiltroHome($prefix, 'tipo');
$selPrecio = valorFiltroHome($prefix, 'precio');
$hayFiltros = $selCiudad !== '' || $selTipo !== '' || $selPrecio !== '';
$verTodas = urlCatalogo($filtros);
$otherPrefix = $prefix === 'v' ? 'a' : 'v';
$limpiar = [];
foreach (['ciudad', 'tipo', 'precio'] as $campo) {
    $val = valorFiltroHome($otherPrefix, $campo);
    if ($val !== '') {
        $limpiar[$otherPrefix . '_' . $campo] = $val;
    }
}
$limpiarUrl = 'index.php' . ($limpiar !== [] ? '?' . http_build_query($limpiar) : '') . '#' . $secId;
?>
<section class="section<?= $white ? ' section--white' : '' ?>" id="<?= e($secId) ?>">
    <div class="container">
        <header class="section-head section-head--row">
            <div>
                <span class="section-eyebrow"><?= e($homeSec['eyebrow']) ?></span>
                <h2 class="section-title"><?= e($homeSec['title']) ?></h2>
            </div>
            <a href="<?= e($verTodas) ?>" class="section-head__link">Ver todas →</a>
        </header>

        <form class="home-filters" method="get" action="index.php#<?= e($secId) ?>" aria-label="Filtros rápidos">
            <?php foreach (['ciudad', 'tipo', 'precio'] as $campo):
                $val = valorFiltroHome($otherPrefix, $campo);
                if ($val === '') {
                    continue;
                }
                ?>
                <input type="hidden" name="<?= e($otherPrefix . '_' . $campo) ?>" value="<?= e($val) ?>">
            <?php endforeach; ?>
            <div>
                <label for="<?= e($prefix) ?>-ciudad">Ciudad</label>
                <select name="<?= e($prefix) ?>_ciudad" id="<?= e($prefix) ?>-ciudad">
                    <option value="">Todas</option>
                    <?php foreach ($ciudades as $c): ?>
                        <option value="<?= e($c) ?>"<?= $selCiudad === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="<?= e($prefix) ?>-tipo">Tipo de inmueble</label>
                <select name="<?= e($prefix) ?>_tipo" id="<?= e($prefix) ?>-tipo">
                    <option value="">Todos</option>
                    <?php foreach (categorias() as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= $selTipo === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="<?= e($prefix) ?>-precio">Rango de precio</label>
                <select name="<?= e($prefix) ?>_precio" id="<?= e($prefix) ?>-precio">
                    <?php foreach (rangosPrecioHome($operacion) as $val => $label): ?>
                        <option value="<?= e((string) $val) ?>"<?= $selPrecio === (string) $val ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="home-filters__actions">
                <button type="submit" class="btn btn--navy">Filtrar</button>
                <?php if ($hayFiltros): ?>
                    <a href="<?= e($limpiarUrl) ?>" class="btn btn--outline-dark">Limpiar</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($items)): ?>
            <div class="empty-state">
                <strong><?= $hayFiltros ? 'Sin resultados con esos filtros' : 'Aún no hay propiedades en esta sección' ?></strong>
                <p><?= $hayFiltros ? 'Prueba otra ciudad, tipo o rango de precio.' : 'Cuando se publiquen, aparecerán aquí.' ?></p>
            </div>
        <?php else: ?>
            <div class="properties-grid properties-grid--home">
                <?php foreach ($items as $p) {
                    include __DIR__ . '/property-card.php';
                } ?>
            </div>
            <?php if ($total > count($items)): ?>
                <p class="home-listings__more">
                    <a href="<?= e($verTodas) ?>" class="btn btn--outline-dark">Ver las <?= (int) $total ?> propiedades</a>
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
