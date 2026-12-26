<?php
/**
 * Leaflet + OpenStreetMap (sin API key)
 */

declare(strict_types=1);

const MAPA_MEDELLIN_LAT = 6.244203;
const MAPA_MEDELLIN_LNG = -75.581212;
const MAPA_COLOMBIA_LAT = 4.5709;
const MAPA_COLOMBIA_LNG = -74.2973;
const MAPA_ZONA_PUBLICA_METROS = 300;

/** @return array<string, array{0:float,1:float}> */
function mapaCiudadesCoordenadas(): array
{
    return [
        'medellín' => [6.2442, -75.5812],
        'medellin' => [6.2442, -75.5812],
        'bogotá' => [4.7110, -74.0721],
        'bogota' => [4.7110, -74.0721],
        'cali' => [3.4516, -76.5320],
        'barranquilla' => [10.9639, -74.7964],
        'cartagena' => [10.3910, -75.4794],
        'bucaramanga' => [7.1193, -73.1227],
        'pereira' => [4.8143, -75.6946],
        'manizales' => [5.0703, -75.5138],
        'santa marta' => [11.2408, -74.1990],
        'rionegro' => [6.1547, -75.3742],
        'envigado' => [6.1752, -75.5909],
        'sabaneta' => [6.1514, -75.6167],
        'bello' => [6.3367, -75.5572],
        'itagüí' => [6.1845, -75.5994],
        'itagui' => [6.1845, -75.5994],
    ];
}

/** @return array{lat:float,lng:float} */
function mapaCoordenadasCiudad(string $ciudad): array
{
    $key = mb_strtolower(trim($ciudad));
    $key = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $key);
    $ciudades = mapaCiudadesCoordenadas();

    foreach ($ciudades as $nombre => $coords) {
        $norm = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $nombre);
        if ($norm === $key || $nombre === mb_strtolower(trim($ciudad))) {
            return ['lat' => $coords[0], 'lng' => $coords[1]];
        }
    }

    return ['lat' => MAPA_COLOMBIA_LAT, 'lng' => MAPA_COLOMBIA_LNG];
}

function mapaCiudadesJsonAdmin(): string
{
    $out = [];
    foreach (mapaCiudadesCoordenadas() as $nombre => $coords) {
        $label = ucwords($nombre);
        if ($nombre === 'medellin') {
            $label = 'Medellín';
        } elseif ($nombre === 'bogota') {
            $label = 'Bogotá';
        } elseif ($nombre === 'itagui') {
            continue;
        }
        $out[$label] = ['lat' => $coords[0], 'lng' => $coords[1]];
    }

    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
}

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
        <p class="admin-hint">Al elegir ciudad el mapa se centra automáticamente. Haz clic para marcar la ubicación exacta; si no marcas, se guarda el centro de la ciudad. Los visitantes solo verán una zona aproximada de 300&nbsp;m.</p>
        <div
            id="admin-mapa-picker"
            class="mapa-admin"
            data-lat="<?= e($latStr) ?>"
            data-lng="<?= e($lngStr) ?>"
            data-center-lat="<?= e((string) MAPA_MEDELLIN_LAT) ?>"
            data-center-lng="<?= e((string) MAPA_MEDELLIN_LNG) ?>"
            data-ciudades='<?= mapaCiudadesJsonAdmin() ?>'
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
    <link rel="stylesheet" href="<?= e(mapaLeafletCdnCss()) ?>" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="<?= e(mapaLeafletCdnJs()) ?>" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="../assets/js/admin-mapa.js" defer></script>
    <?php
}

function mapaPublicoFooterScripts(): void
{
    if (empty($GLOBALS['mapa_publico'])) {
        return;
    }
    ?>
    <link rel="stylesheet" href="<?= e(mapaLeafletCdnCss()) ?>" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="<?= e(mapaLeafletCdnJs()) ?>" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="<?= ASSETS ?>/js/propiedad-mapa.js" defer></script>
    <?php
}
