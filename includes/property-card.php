<?php
/** Partial: tarjeta de propiedad — requiere $p (fila de propiedades) */
require_once __DIR__ . '/icons-specs.php';

$img = imagenPropiedad($p['foto_principal'] ?? null);
$opClass = ($p['tipo'] ?? '') === 'arriendo' ? 'badge--rent' : 'badge--sale';
$detalleUrl = 'propiedad.php?id=' . (int) $p['id'];
$modalTitulo = tituloContactoModal($p);
$areaCard = textoAreaCard($p);
$tituloCompleto = (string) ($p['titulo'] ?? '');
$tituloCard = tituloTarjetaPropiedad($p);
$ubicacionCompleta = ubicacionPropiedad($p);
$ubicacionCard = ubicacionTarjetaPropiedad($p);
$esDestacada = !empty($cardDestacada) || (int) ($p['destacada'] ?? 0) === 1;
$cardDestacada = false;
?>
<article class="property-card">
    <a href="<?= e($detalleUrl) ?>" class="property-card__media">
        <img src="<?= e($img) ?>" alt="<?= e($p['titulo']) ?>" loading="lazy" decoding="async" width="640" height="480">
        <span class="badge <?= $opClass ?>"><?= e(etiquetaOperacion($p['tipo'])) ?></span>
        <?php if ($esDestacada): ?>
            <span class="badge badge--featured">Destacado</span>
        <?php endif; ?>
    </a>
    <div class="property-card__body">
        <span class="property-card__cat mono-label"><?= e(etiquetaCategoriaPropiedad($p)) ?></span>
        <h3 class="property-card__title">
            <a href="<?= e($detalleUrl) ?>" title="<?= e($tituloCompleto) ?>"><?= e($tituloCard) ?></a>
        </h3>
        <p class="property-card__loc" title="<?= e($ubicacionCompleta) ?>"><?= e($ubicacionCard) ?></p>
        <p class="property-card__price"><?php renderPrecioDisplay($p); ?></p>

        <ul class="property-card__specs">
            <?php if ($areaCard): ?>
                <li><?= iconoSpec('area') ?><span><?= e($areaCard) ?></span></li>
            <?php endif; ?>
            <?php if (!empty($p['habitaciones'])): ?>
                <li><?= iconoSpec('hab') ?><span><?= (int) $p['habitaciones'] ?> hab.</span></li>
            <?php endif; ?>
            <?php if (!empty($p['banos'])): ?>
                <li><?= iconoSpec('bano') ?><span><?= (int) $p['banos'] ?> bañ.</span></li>
            <?php endif; ?>
            <?php if (!empty($p['parqueadero'])): ?>
                <li><?= iconoSpec('parq') ?><span><?= (int) $p['parqueadero'] ?> par.</span></li>
            <?php endif; ?>
        </ul>

        <button type="button"
                class="btn btn--card-contact js-open-contact"
                data-propiedad-id="<?= (int) $p['id'] ?>"
                data-propiedad-titulo="<?= e($modalTitulo) ?>">
            Contactar
        </button>
    </div>
</article>
