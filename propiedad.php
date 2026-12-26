<?php
/**
 * Detalle de propiedad — MySQL: propiedades WHERE id = ?
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mapa.php';

$id = (int) ($_GET['id'] ?? 0);
$p = null;

if ($id > 0) {
    try {
        $p = obtenerPropiedad($conn, $id);
    } catch (Throwable $e) {
        $p = null;
    }
}

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Propiedad no encontrada';
    $navActive = 'propiedades';
    $bodyClass = 'page-inner page-no-hero';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container empty-state">';
    echo '<h1 class="section-title">Propiedad no encontrada</h1>';
    echo '<p>El inmueble que buscas no existe o ya no está disponible.</p>';
    echo '<p style="margin-top:1rem"><a href="propiedades.php" class="btn btn--gold">Ver catálogo</a></p>';
    echo '</div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $p['titulo'];
$navActive = 'propiedades';
$bodyClass = 'page-inner page-no-hero page-propiedad';
$pageDescription = mb_substr(strip_tags($p['descripcion'] ?? ''), 0, 160);
$pageCanonical = 'propiedad.php?id=' . $id;
$pageImage = imagenPropiedad($p['foto_principal'] ?? null);

$galeriaFotos = [];
$imagenesDb = imagenesPropiedad($conn, $id);
if ($imagenesDb !== []) {
    foreach ($imagenesDb as $img) {
        if ((int) ($img['es_principal'] ?? 0) === 1) {
            $galeriaFotos[] = imagenPropiedad($img['ruta']);
        }
    }
    foreach ($imagenesDb as $img) {
        $url = imagenPropiedad($img['ruta']);
        if (!in_array($url, $galeriaFotos, true)) {
            $galeriaFotos[] = $url;
        }
    }
} else {
    $principal = imagenPropiedad($p['foto_principal'] ?? null);
    $galeriaFotos[] = $principal;
    foreach (galeriaPlaceholder($p['categoria'] ?? 'apartamento') as $ph) {
        if (!in_array($ph, $galeriaFotos, true)) {
            $galeriaFotos[] = $ph;
        }
    }
}
$galeriaTotal = count($galeriaFotos);
$GLOBALS['propiedad_galeria'] = true;
$GLOBALS['propiedad_codigo_copy'] = !empty($p['codigo']);
$waMsg = whatsappMensajePropiedad($p);
$GLOBALS['whatsapp_mensaje'] = $waMsg; // también para el botón flotante y el número del footer
$waUrl = whatsappLinkPublico($waMsg);

// POST mini-formulario contacto en sidebar — conectar a email/CRM
$formEnviado = false;
$formError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contacto_propiedad'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = telefonoCompletoDesdePost();
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($nombre === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Completa nombre y un correo válido.';
    } elseif (!telefonoPostEsValido()) {
        $formError = 'Indica tu teléfono y el código de área.';
    } elseif (!politicaAceptada()) {
        $formError = 'Debes autorizar el tratamiento de tus datos para continuar.';
    } else {
        $formEnviado = guardarContacto($conn, [
            'propiedad_id' => $id,
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => $telefono,
            'interes' => null,
            'mensaje' => $mensaje !== '' ? $mensaje : 'Consulta sobre: ' . $p['titulo'],
            'origen' => 'propiedad',
            'tipo_accion' => 'contactar',
        ]);
        if (!$formEnviado) {
            $formError = 'No se pudo enviar. Usa el botón de WhatsApp.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<article class="property-detail section">
    <div class="container">
        <div class="detail-layout">
            <div class="detail-main">
                <div class="detail-main__gallery">
                    <div class="prop-gallery" id="prop-gallery" tabindex="0" aria-label="Galería de fotos">
                        <div class="prop-gallery__stage">
                            <div class="prop-gallery__viewport" id="prop-gallery-viewport">
                                <div class="prop-gallery__track" id="prop-gallery-track">
                                    <?php foreach ($galeriaFotos as $i => $src): ?>
                                        <div class="prop-gallery__slide">
                                            <img
                                                src="<?= e(fotoLigera($src, 1200)) ?>"
                                                srcset="<?= e(fotoSrcset($src, [480, 800, 1200])) ?>"
                                                sizes="(max-width: 900px) 65vw, 760px"
                                                <?= $i === 0 ? 'fetchpriority="high"' : 'decoding="async"' ?>

                                                alt="<?= e($p['titulo']) ?> — foto <?= $i + 1 ?>"
                                                loading="<?= $i === 0 ? 'eager' : 'lazy' ?>"
                                                draggable="false"
                                            >
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php if ($galeriaTotal > 1): ?>
                                <button type="button" class="prop-gallery__nav prop-gallery__nav--prev" id="prop-gallery-prev" aria-label="Foto anterior">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button type="button" class="prop-gallery__nav prop-gallery__nav--next" id="prop-gallery-next" aria-label="Foto siguiente">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            <?php endif; ?>
                            <span class="prop-gallery__counter" id="prop-gallery-counter">1 / <?= (int) $galeriaTotal ?></span>
                            <button type="button" class="prop-gallery__zoom" id="prop-gallery-open" aria-label="Ver en pantalla completa">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16zM8 11h6M11 8v6"/></svg>
                                <span class="sr-only">Ampliar imagen</span>
                            </button>
                        </div>
                        <?php if ($galeriaTotal > 1): ?>
                            <div class="prop-gallery__thumbs" id="prop-gallery-thumbs">
                                <?php foreach ($galeriaFotos as $i => $src): ?>
                                    <button type="button" class="prop-gallery__thumb<?= $i === 0 ? ' is-active' : '' ?>" data-index="<?= (int) $i ?>" aria-label="Ver foto <?= $i + 1 ?>">
                                        <img src="<?= e(fotoLigera($src, 240)) ?>" alt="" width="72" height="54" loading="lazy" draggable="false">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="detail-main__content">
                <div class="property-meta" style="display:flex;gap:0.5rem;margin-bottom:1rem">
                    <span class="badge badge--<?= $p['tipo'] === 'arriendo' ? 'rent' : 'sale' ?>" style="position:static"><?= e(etiquetaOperacion($p['tipo'])) ?></span>
                    <span class="badge" style="position:static;background:var(--bg);color:var(--navy)"><?= e(etiquetaCategoria($p['categoria'])) ?></span>
                </div>
                <div class="detail-title-row">
                    <h1 class="section-title" style="font-size:clamp(1.75rem,4vw,2.5rem);margin-bottom:0"><?= e($p['titulo']) ?></h1>
                    <?php renderBotonFavorito((int) $p['id'], 'detail-fav'); ?>
                </div>
                <p class="property-card__loc detail-ubicacion"><?= e(ubicacionPropiedad($p)) ?></p>
                <div class="detail-inline-meta">
                    <p class="detail-inline-meta__price"><?php renderPrecioDisplay($p); ?></p>
                    <?php if (!empty($p['codigo'])): ?>
                    <div class="codigo-badge-wrap">
                        <button type="button" class="codigo-badge codigo-copy" data-copy="<?= e($p['codigo']) ?>" aria-label="Copiar código <?= e($p['codigo']) ?>">
                            <span class="codigo-badge__code"><?= e($p['codigo']) ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        </button>
                        <span class="codigo-badge__toast" hidden>¡Código copiado!</span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="detail-specs">
                    <?php if (areaTotalPropiedad($p) !== null): ?>
                    <div class="spec-item">
                        <span class="spec-item__emoji" aria-hidden="true">📐</span>
                        <div><strong><?= e(formatoAreaPublica(areaTotalPropiedad($p)) ?? '') ?></strong><span>Área total</span></div>
                    </div>
                    <?php endif; ?>
                    <?php if (areaConstruidaPropiedad($p) !== null): ?>
                    <div class="spec-item">
                        <span class="spec-item__emoji" aria-hidden="true">🏗️</span>
                        <div><strong><?= e(formatoAreaPublica(areaConstruidaPropiedad($p)) ?? '') ?></strong><span>Área construida</span></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($p['habitaciones'])): ?>
                    <div class="spec-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
                        <div><strong><?= (int) $p['habitaciones'] ?></strong><span>Habitaciones</span></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($p['banos'])): ?>
                    <div class="spec-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div><strong><?= (int) $p['banos'] ?></strong><span>Baños</span></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($p['parqueadero'])): ?>
                    <div class="spec-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
                        <div><strong><?= (int) $p['parqueadero'] ?></strong><span>Parqueadero(s)</span></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($p['estrato'])): ?>
                    <div class="spec-item">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                        <div><strong>Estrato <?= (int) $p['estrato'] ?></strong><span>Estrato</span></div>
                    </div>
                    <?php endif; ?>
                </div>

                <h2 class="detail-desc-heading">Descripción</h2>
                <?php
                $GLOBALS['propiedad_desc_expand'] = true;
                renderDescripcionPropiedad($p);
                ?>

                <?php renderMapaPublicoAproximado($p); ?>
                </div>
            </div>

            <aside class="detail-sidebar">
                <div class="detail-sidebar__top">
                    <span class="mono-label"><?= e(etiquetaOperacion($p['tipo'])) ?> · <?= e(etiquetaCategoria($p['categoria'])) ?></span>
                    <p class="detail-sidebar__price"><?php renderPrecioDisplay($p); ?></p>
                    <?php if (!empty($p['codigo'])): ?>
                    <div class="codigo-badge-wrap">
                        <button type="button" class="codigo-badge codigo-copy" data-copy="<?= e($p['codigo']) ?>" aria-label="Copiar código <?= e($p['codigo']) ?>">
                            <span class="codigo-badge__code"><?= e($p['codigo']) ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                        </button>
                        <span class="codigo-badge__toast" hidden>¡Código copiado!</span>
                    </div>
                    <?php endif; ?>
                    <a href="<?= e($waUrl) ?>" class="btn btn--wa" target="_blank" rel="noopener">WhatsApp directo</a>
                </div>

                <div class="detail-sidebar__form">
                <h3>Solicitar información</h3>

                <?php if ($formEnviado): ?>
                    <div class="alert alert--success">Mensaje recibido. Te contactaremos pronto.</div>
                    <?php renderBotonSeguimiento($nombre, (string) $p['titulo'], $mensaje); ?>
                <?php else: ?>
                    <?php if ($formError): ?>
                        <div class="alert alert--error"><?= e($formError) ?></div>
                    <?php endif; ?>
                    <form method="post" class="form-card" style="padding:0;border:none">
                        <input type="hidden" name="contacto_propiedad" value="1">
                        <?php renderAntispam(); ?>
                        <input type="hidden" name="propiedad_id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="tipo_accion" value="contactar">
                        <div class="form-field">
                            <label for="nombre">Nombre o nombre y apellido</label>
                            <input type="text" name="nombre" id="nombre" required autocomplete="name" value="<?= e($_POST['nombre'] ?? '') ?>">
                        </div>
                        <div class="form-field">
                            <label for="email">Correo electrónico</label>
                            <input type="email" name="email" id="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                        <?php renderCampoTelefono('telefono', 'Teléfono *'); ?>
                        <div class="form-field">
                            <label for="mensaje">Mensaje</label>
                            <textarea name="mensaje" id="mensaje" placeholder="Me interesa esta propiedad…"><?= e($_POST['mensaje'] ?? '') ?></textarea>
                        </div>
                        <?php renderAceptaPolitica('propiedad-politica'); ?>
                        <button type="submit" class="btn btn--navy" style="width:100%">Enviar consulta</button>
                    </form>
                <?php endif; ?>
                </div>
            </aside>
        </div>

        <div class="prop-lightbox" id="prop-lightbox" hidden aria-modal="true" role="dialog" aria-label="Vista ampliada">
            <button type="button" class="prop-lightbox__close" id="prop-lightbox-close" aria-label="Cerrar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <div class="prop-lightbox__stage">
                <div class="prop-lightbox__viewport" id="prop-lightbox-viewport">
                    <div class="prop-lightbox__track" id="prop-lightbox-track">
                        <?php foreach ($galeriaFotos as $i => $src): ?>
                            <div class="prop-lightbox__slide">
                                <img data-src="<?= e(fotoLigera($src, 1600)) ?>" alt="<?= e($p['titulo']) ?> — foto <?= $i + 1 ?>" draggable="false">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if ($galeriaTotal > 1): ?>
                    <button type="button" class="prop-gallery__nav prop-gallery__nav--prev" id="prop-lightbox-prev" aria-label="Foto anterior">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" class="prop-gallery__nav prop-gallery__nav--next" id="prop-lightbox-next" aria-label="Foto siguiente">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                <?php endif; ?>
                <span class="prop-gallery__counter prop-lightbox__counter" id="prop-lightbox-counter">1 / <?= (int) $galeriaTotal ?></span>
            </div>
        </div>
    </div>
</article>

<div class="ficha-float" aria-label="Contactar por esta propiedad">
    <button type="button" class="ficha-float__btn" data-open-ficha-contacto="contactar" aria-label="Llamar o hablar por esta propiedad">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
        <span>Contactar</span>
    </button>
</div>

<?php
$GLOBALS['ficha_contacto'] = [
    'id' => (int) $p['id'],
    'titulo' => $p['titulo'],
    'tel' => sitePhoneRaw(),
];
require __DIR__ . '/includes/footer.php';
?>
