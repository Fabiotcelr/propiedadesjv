<?php
/**
 * Departamentos y municipios de Colombia (marcovega/colombia-json).
 * @see data/colombia.json
 */

declare(strict_types=1);

if (!function_exists('e')) {
    require_once __DIR__ . '/../includes/functions.php';
}

function colombiaJsonPath(): string
{
    return __DIR__ . '/colombia.json';
}

/** @return list<array{id:int,departamento:string,ciudades:list<string>}> */
function colombiaData(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $path = colombiaJsonPath();
    if (!is_readable($path)) {
        $cache = [];
        return $cache;
    }

    $decoded = json_decode((string) file_get_contents($path), true);
    $cache = is_array($decoded) ? $decoded : [];

    return $cache;
}

function colombiaDepartamentoDeCiudad(string $ciudad): string
{
    $ciudad = trim($ciudad);
    if ($ciudad === '') {
        return '';
    }

    foreach (colombiaData() as $dep) {
        foreach ($dep['ciudades'] ?? [] as $nombre) {
            if (strcasecmp((string) $nombre, $ciudad) === 0) {
                return (string) ($dep['departamento'] ?? '');
            }
        }
    }

    return '';
}

function colombiaEnqueueAssets(): void
{
    if (!empty($GLOBALS['colombia_assets'])) {
        return;
    }
    $GLOBALS['colombia_assets'] = true;
}

function colombiaEmitJsonScript(): void
{
    static $emitted = false;
    if ($emitted) {
        return;
    }
    $emitted = true;

    $json = json_encode(colombiaData(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    if ($json === false) {
        $json = '[]';
    }

    echo '<script type="application/json" id="colombia-json-data">' . $json . '</script>' . "\n";
}

/**
 * Selects de departamento + ciudad (ciudad filtrada con JS).
 *
 * Opciones:
 * - prefix: id único (hero, filtros, admin)
 * - ciudad, departamento: valores seleccionados
 * - ciudad_name: name del POST/GET (default ciudad)
 * - ciudad_required, departamento_required
 * - ciudad_empty, departamento_empty: textos opción vacía
 * - split: display:contents para grid del hero (dos celdas hermanas)
 * - wrapper_class
 */
function renderColombiaUbicacion(array $opts = []): void
{
    $prefix = preg_replace('/[^a-z0-9_-]/i', '', $opts['prefix'] ?? 'ubicacion') ?: 'ubicacion';
    $ciudad = trim((string) ($opts['ciudad'] ?? ''));
    $departamento = trim((string) ($opts['departamento'] ?? ''));
    if ($departamento === '' && $ciudad !== '') {
        $departamento = colombiaDepartamentoDeCiudad($ciudad);
    }

    $ciudadName = $opts['ciudad_name'] ?? 'ciudad';
    $ciudadRequired = !empty($opts['ciudad_required']);
    $deptRequired = !empty($opts['departamento_required']);
    $ciudadEmpty = $opts['ciudad_empty'] ?? ($ciudadRequired ? 'Seleccione municipio' : 'Todas las ciudades');
    $deptEmpty = $opts['departamento_empty'] ?? 'Todos los departamentos';
    $deptLabel = $opts['departamento_label'] ?? 'Departamento';
    $ciudadLabel = $opts['ciudad_label'] ?? 'Ciudad';
    $split = !empty($opts['split']);
    $fieldClass = trim('colombia-ubicacion__field ' . ($opts['field_class'] ?? ''));
    $wrapperClass = trim('colombia-ubicacion js-colombia-ubicacion ' . ($opts['wrapper_class'] ?? ''));
    if ($split) {
        $wrapperClass .= ' colombia-ubicacion--split';
    }

    $idDept = $prefix . '-departamento';
    $idCiudad = $prefix . '-ciudad';

    colombiaEnqueueAssets();
    colombiaEmitJsonScript();

    $style = $split ? ' style="display:contents"' : '';
    echo '<div class="' . e($wrapperClass) . '"' . $style
        . ' data-ciudad="' . e($ciudad) . '"'
        . ' data-departamento="' . e($departamento) . '">';

    echo '<div class="' . e($fieldClass) . '">';
    echo '<label for="' . e($idDept) . '">' . e($deptLabel) . '</label>';
    echo '<select id="' . e($idDept) . '" data-colombia="departamento"';
    if ($deptRequired) {
        echo ' required';
    }
    echo '>';
    echo '<option value="">' . e($deptEmpty) . '</option>';
    foreach (colombiaData() as $dep) {
        $nombre = (string) ($dep['departamento'] ?? '');
        if ($nombre === '') {
            continue;
        }
        $sel = $departamento !== '' && strcasecmp($departamento, $nombre) === 0 ? ' selected' : '';
        echo '<option value="' . e($nombre) . '"' . $sel . '>' . e($nombre) . '</option>';
    }
    echo '</select></div>';

    echo '<div class="' . e($fieldClass) . '">';
    echo '<label for="' . e($idCiudad) . '">' . e($ciudadLabel) . '</label>';
    echo '<select id="' . e($idCiudad) . '" name="' . e($ciudadName) . '" data-colombia="ciudad" data-validate-field="ciudad"';
    echo ' data-placeholder="' . e($ciudadEmpty) . '"';
    if ($ciudadRequired) {
        echo ' required';
    }
    if ($departamento === '') {
        echo ' disabled';
    }
    echo '>';
    echo '<option value="">' . e($ciudadEmpty) . '</option>';
    if ($departamento !== '' && $ciudad !== '') {
        echo '<option value="' . e($ciudad) . '" selected>' . e($ciudad) . '</option>';
    }
    echo '</select></div>';

    echo '</div>';
}

function colombiaFooterScripts(?string $assetsBase = null): void
{
    if (empty($GLOBALS['colombia_assets'])) {
        return;
    }

    if ($assetsBase === null) {
        $assetsBase = !empty($GLOBALS['colombia_assets_base'])
            ? (string) $GLOBALS['colombia_assets_base']
            : (defined('ASSETS') ? ASSETS : 'assets');
    }

    $src = rtrim($assetsBase, '/') . '/js/colombia-ubicacion.js';
    echo '<script src="' . e($src) . '" defer></script>' . "\n";
}
