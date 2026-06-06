<?php
/**
 * Leaflet + OpenStreetMap (sin API key)
 */

declare(strict_types=1);

const MAPA_MEDELLIN_LAT = 6.244203;
const MAPA_MEDELLIN_LNG = -75.581212;
const MAPA_ZONA_PUBLICA_METROS = 300;

function mapaLeafletCdnCss(): string
{
    return 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
}

function mapaLeafletCdnJs(): string
{
    return 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
}

function mapaCoordenadaValida(mixed $valor): bool
{
    if ($valor === null || $valor === '') {
        return false;
    }
    return is_numeric($valor);
}

/** @return array{lat: float, lng: float}|null */
function mapaCoordenadasDesdeRegistro(array $row): ?array
{
    if (!mapaCoordenadaValida($row['lat'] ?? null) || !mapaCoordenadaValida($row['lng'] ?? null)) {
        return null;
    }

    $lat = (float) $row['lat'];
    $lng = (float) $row['lng'];

    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return null;
    }

    return ['lat' => $lat, 'lng' => $lng];
}

function mapaParseLatLngPost(): array
{
    $latRaw = trim((string) ($_POST['lat'] ?? ''));
    $lngRaw = trim((string) ($_POST['lng'] ?? ''));

    if ($latRaw === '' && $lngRaw === '') {
        return ['lat' => null, 'lng' => null];
    }

    if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
        return ['lat' => null, 'lng' => null];
    }

    $lat = round((float) $latRaw, 8);
    $lng = round((float) $lngRaw, 8);

    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return ['lat' => null, 'lng' => null];
    }

    return ['lat' => $lat, 'lng' => $lng];
}

function mapaEnqueueAdmin(): void
{
    $GLOBALS['mapa_admin'] = true;
}

function mapaEnqueuePublico(): void
{
    $GLOBALS['mapa_publico'] = true;
}

function renderMapaAdminPicker(array $d = [], array $opts = []): void
{
    mapaEnqueueAdmin();

    $coords = mapaCoordenadasDesdeRegistro($d);
    $latStr = $coords ? (string) $coords['lat'] : '';
    $lngStr = $coords ? (string) $coords['lng'] : '';
    $cardClass = $opts['card_class'] ?? 'admin-card admin-card--map';
    ?>
    <div class="<?= e($cardClass) ?>" data-validate-field="ubicacion" id="admin-mapa-wrap">
        <h2 class="admin-card__title">Ubicación en mapa</h2>
        <p class="admin-hint">Haz clic en el mapa para marcar la ubicación exacta del inmueble. Los visitantes solo verán una zona aproximada de 300&nbsp;m.</p>
        <div
            id="admin-mapa-picker"
            class="mapa-admin"
            data-lat="<?= e($latStr) ?>"
            data-lng="<?= e($lngStr) ?>"
            data-center-lat="<?= e((string) MAPA_MEDELLIN_LAT) ?>"
            data-center-lng="<?= e((string) MAPA_MEDELLIN_LNG) ?>"
            role="application"
            aria-label="Seleccionar ubicación en el mapa"
        ></div>
        <input type="hidden" name="lat" id="prop-lat" value="<?= e($latStr) ?>">
        <input type="hidden" name="lng" id="prop-lng" value="<?= e($lngStr) ?>">
        <p class="mapa-admin__coords" id="mapa-coords-display" aria-live="polite">
            <?php if ($coords): ?>
                Coordenadas: <strong><?= e(number_format($coords['lat'], 6, '.', '')) ?></strong>,
                <strong><?= e(number_format($coords['lng'], 6, '.', '')) ?></strong>
            <?php else: ?>
                <span class="mapa-admin__coords--empty">Sin ubicación seleccionada. Haz clic en el mapa.</span>
            <?php endif; ?>
        </p>
    </div>
    <?php
}

function renderMapaPublicoAproximado(array $p): void
{
    $coords = mapaCoordenadasDesdeRegistro($p);
    if ($coords === null) {
        return;
    }

    mapaEnqueuePublico();
    ?>
    <div class="property-map-block">
        <h2 class="property-map-block__title">Ubicación</h2>
        <p class="property-map-block__note">Ubicación aproximada del inmueble</p>
        <div
            id="property-map"
            class="property-map"
            data-lat="<?= e((string) $coords['lat']) ?>"
            data-lng="<?= e((string) $coords['lng']) ?>"
            data-radius="<?= (int) MAPA_ZONA_PUBLICA_METROS ?>"
            role="img"
            aria-label="Mapa con zona aproximada del inmueble"
        ></div>
        <p class="property-map-block__hint">
            <?= e($p['ciudad'] ?? '') ?><?= !empty($p['barrio']) ? ' · ' . e($p['barrio']) : '' ?>
            — el marcador exacto no se muestra por privacidad.
        </p>
    </div>
    <?php
}

function mapaAdminFooterScripts(): void
{
    if (empty($GLOBALS['mapa_admin'])) {
        return;
    }
    ?>
    <link rel="stylesheet" href="<?= e(mapaLeafletCdnCss()) ?>" crossorigin="">
    <script src="<?= e(mapaLeafletCdnJs()) ?>" crossorigin=""></script>
    <script src="../assets/js/admin-mapa.js" defer></script>
    <?php
}

function mapaPublicoFooterScripts(): void
{
    if (empty($GLOBALS['mapa_publico'])) {
        return;
    }
    ?>
    <link rel="stylesheet" href="<?= e(mapaLeafletCdnCss()) ?>" crossorigin="">
    <script src="<?= e(mapaLeafletCdnJs()) ?>" crossorigin=""></script>
    <script src="<?= ASSETS ?>/js/propiedad-mapa.js" defer></script>
    <?php
}
