<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/site-config.php';

function heroBannerDefaultUrl(): string
{
    return 'https://images.unsplash.com/photo-1600585154340-be6162a7a989?w=1920&q=85';
}

/** Banner activo principal para el hero (menor orden). */
function obtenerBannerHero(mysqli $conn): ?array
{
    $res = @$conn->query(
        'SELECT id, imagen, titulo, subtitulo, orden, activo
         FROM banners WHERE activo = 1 ORDER BY orden ASC, id ASC LIMIT 1'
    );
    if (!$res) {
        return null;
    }

    $row = $res->fetch_assoc();

    return $row ?: null;
}

function bannerImagenUrl(?array $banner): string
{
    if ($banner && !empty($banner['imagen'])) {
        $path = $banner['imagen'];
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $path;
    }

    return heroBannerDefaultUrl();
}

function operaciones(): array
{
    return ['venta' => 'Venta', 'arriendo' => 'Arriendo'];
}

/**
 * Categorías válidas (deben coincidir con propiedades.categoria ENUM en MySQL).
 * Ver database/add_categorias.sql
 */
function categorias(): array
{
    return [
        'apartaestudio' => 'Apartaestudio',
        'apartamento' => 'Apartamento',
        'casa' => 'Casa',
        'oficina' => 'Oficina',
        'bodega' => 'Bodega',
        'consultorio' => 'Consultorio',
        'local_comercial' => 'Local Comercial',
        'lote' => 'Lote',
        'casa_lote' => 'Casa Lote',
        'finca' => 'Finca',
        'edificio_oficina' => 'Edificio de oficina',
        'edificio_apartamentos' => 'Edificio de apartamentos',
    ];
}

/** Alias legacy → clave canónica guardada en BD. */
function categoriaNormalizar(string $categoria): string
{
    $categoria = trim($categoria);
    $alias = [
        'local' => 'local_comercial',
        'edificio_oficinas' => 'edificio_oficina',
    ];

    return $alias[$categoria] ?? $categoria;
}

function categoriaEsValida(string $categoria): bool
{
    $categoria = categoriaNormalizar($categoria);

    return $categoria !== '' && isset(categorias()[$categoria]);
}

function monedas(): array
{
    return [
        'COP' => 'COP (Peso colombiano)',
        'USD' => 'USD (Dólar)',
    ];
}

function monedaValida(string $moneda): string
{
    $moneda = strtoupper(trim($moneda));
    return isset(monedas()[$moneda]) ? $moneda : 'COP';
}

/** Solo dígitos del precio enviado por formulario (máx. 15). */
function precioDesdePost(string $raw): string
{
    return precioExtraerDigitos($raw);
}

/**
 * Extrae dígitos enteros sin usar float (evita 999.999.999.999.999 en valores grandes).
 */
function precioExtraerDigitos(mixed $valor): string
{
    if ($valor === null || $valor === '') {
        return '';
    }

    if (is_string($valor)) {
        $parteEntera = explode('.', $valor)[0];
        $digits = preg_replace('/\D/', '', $parteEntera);

        return substr($digits, 0, 15);
    }

    if (is_int($valor)) {
        return substr((string) $valor, 0, 15);
    }

    if (is_float($valor)) {
        if (abs($valor) > 9007199254740991) {
            return substr(preg_replace('/\D/', '', sprintf('%.0f', $valor)), 0, 15);
        }

        return substr((string) (int) round($valor), 0, 15);
    }

    return '';
}

/** Valor para comparaciones SQL/filtros (usa float solo si es seguro). */
function precioANumero(mixed $valor): float
{
    $digits = precioExtraerDigitos($valor);

    return $digits === '' ? 0.0 : (float) $digits;
}

/** Formato visual 450.000.000 para inputs admin. */
function precioFormatoMiles(mixed $valor): string
{
    $digits = precioExtraerDigitos($valor);
    if ($digits === '') {
        return '';
    }

    return precioFormatearDigitos($digits);
}

/** 450000000 → 450.000.000 */
function precioFormatearDigitos(string $digits): string
{
    $digits = ltrim($digits, '0');
    if ($digits === '') {
        return '0';
    }

    $len = strlen($digits);
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        if ($i > 0 && ($len - $i) % 3 === 0) {
            $out .= '.';
        }
        $out .= $digits[$i];
    }

    return $out;
}

/**
 * Precio público: $ 450.000.000 COP
 *
 * @param array{precio?:mixed,moneda?:string}|string $valorOPropiedad
 */
function formatoPrecioMoneda(array|string|float|int $valorOPropiedad, ?string $moneda = null): string
{
    if (is_array($valorOPropiedad)) {
        $digits = precioExtraerDigitos($valorOPropiedad['precio'] ?? '');
        $moneda = monedaValida((string) ($valorOPropiedad['moneda'] ?? 'COP'));
    } else {
        $digits = precioExtraerDigitos($valorOPropiedad);
        $moneda = monedaValida($moneda ?? 'COP');
    }

    if ($digits === '') {
        $digits = '0';
    }

    return '$ ' . precioFormatearDigitos($digits) . ' ' . $moneda;
}

/** Precio en HTML seleccionable (no usar input disabled/readonly). */
function renderPrecioDisplay(array $propiedad): void
{
    echo '<span class="precio-display mono-price" lang="es-CO">';
    echo e(formatoPrecioMoneda($propiedad));
    echo '</span>';
}

/** @deprecated Use formatoPrecioMoneda() */
function formatoPrecio(float $valor): string
{
    return formatoPrecioMoneda($valor, 'COP');
}

/** Área opcional desde POST (decimales). */
function areaDesdePost(string $campo): ?float
{
    $raw = trim($_POST[$campo] ?? '');
    if ($raw === '' || !is_numeric($raw)) {
        return null;
    }
    $valor = (float) $raw;

    return $valor > 0 ? $valor : null;
}

function tieneArea(mixed $valor): bool
{
    return $valor !== null && $valor !== '' && is_numeric($valor) && (float) $valor > 0;
}

function formatoAreaM2(mixed $valor): string
{
    if (!tieneArea($valor)) {
        return '';
    }

    return rtrim(rtrim(number_format((float) $valor, 2, ',', '.'), '0'), ',');
}

/** Muestra m² o hectáreas según tamaño (siempre almacenado en m²). */
function formatoAreaPublica(?float $m2): ?string
{
    if ($m2 === null || $m2 <= 0) {
        return null;
    }
    if ($m2 >= 10000) {
        $ha = $m2 / 10000;

        return rtrim(rtrim(number_format($ha, 2, ',', '.'), '0'), ',') . ' ha';
    }

    return formatoAreaM2($m2) . ' m²';
}

/** Área total (nuevo campo o legacy area_m2). */
function areaTotalPropiedad(array $p): ?float
{
    if (tieneArea($p['area_total_m2'] ?? null)) {
        return (float) $p['area_total_m2'];
    }
    if (tieneArea($p['area_m2'] ?? null)) {
        return (float) $p['area_m2'];
    }

    return null;
}

function areaConstruidaPropiedad(array $p): ?float
{
    return tieneArea($p['area_construida_m2'] ?? null) ? (float) $p['area_construida_m2'] : null;
}

/** Solo área total para tarjetas del listado. */
function textoAreaCard(array $p): ?string
{
    $total = areaTotalPropiedad($p);
    if ($total === null) {
        return null;
    }

    return formatoAreaPublica($total) ?? '';
}

/** Ambas áreas para listado admin: "200 / 120 m²" o solo total. */
function textoAreaListadoAdmin(array $p): string
{
    $total = areaTotalPropiedad($p);
    $construida = areaConstruidaPropiedad($p);

    if ($total === null && $construida === null) {
        return '—';
    }

    if ($total !== null && $construida !== null) {
        return (formatoAreaPublica($total) ?? '') . ' / ' . (formatoAreaPublica($construida) ?? '');
    }

    if ($total !== null) {
        return formatoAreaPublica($total) ?? '—';
    }

    return (formatoAreaPublica($construida) ?? '') . ' (const.)';
}

function adminEnqueuePrecio(): void
{
    $GLOBALS['admin_precio'] = true;
}

function etiquetaOperacion(string $tipo): string
{
    return operaciones()[$tipo] ?? ucfirst($tipo);
}

function etiquetaCategoria(?string $cat): string
{
    $cat = categoriaNormalizar(trim((string) $cat));
    if ($cat === '') {
        return '';
    }

    return categorias()[$cat] ?? ucfirst(str_replace('_', ' ', $cat));
}

/**
 * Etiqueta de categoría para tarjetas y vistas públicas.
 * Usa la columna categoria; si viene vacía o inválida en BD, infiere desde el título.
 */
function etiquetaCategoriaPropiedad(array $p): string
{
    $raw = trim((string) ($p['categoria'] ?? ''));
    if ($raw !== '') {
        $desdeDb = etiquetaCategoria($raw);
        if ($desdeDb !== '') {
            return $desdeDb;
        }
    }

    $titulo = mb_strtolower((string) ($p['titulo'] ?? ''), 'UTF-8');
    $mejor = '';
    $mejorLen = 0;

    foreach (categorias() as $key => $nombre) {
        $candidatas = [
            mb_strtolower($nombre, 'UTF-8'),
            mb_strtolower(str_replace('_', ' ', $key), 'UTF-8'),
        ];
        foreach ($candidatas as $palabra) {
            if ($palabra === '' || !str_contains($titulo, $palabra)) {
                continue;
            }
            $len = mb_strlen($palabra, 'UTF-8');
            if ($len > $mejorLen) {
                $mejor = $nombre;
                $mejorLen = $len;
            }
        }
    }

    if ($mejor !== '') {
        return $mejor;
    }

    return 'Inmueble';
}

function ubicacionPropiedad(array $p): string
{
    $partes = array_filter([trim($p['barrio'] ?? ''), trim($p['ciudad'] ?? '')]);
    return $partes ? implode(', ', $partes) : 'Colombia';
}

/** Recorta texto UTF-8; añade sufijo si supera el máximo. */
function textoRecortado(string $texto, int $max, string $sufijo = '...'): string
{
    $texto = trim($texto);
    if ($max < 1 || mb_strlen($texto) <= $max) {
        return $texto;
    }

    return rtrim(mb_substr($texto, 0, $max)) . $sufijo;
}

/** Título corto para tarjetas del listado (máx. 20 caracteres). */
function tituloTarjetaPropiedad(array $p, int $max = 20): string
{
    return textoRecortado((string) ($p['titulo'] ?? ''), $max);
}

/** Ubicación corta para tarjetas. */
function ubicacionTarjetaPropiedad(array $p, int $max = 28): string
{
    return textoRecortado(ubicacionPropiedad($p), $max);
}

/** Imprime descripción en detalle con «Ver más» si supera $limite caracteres. */
function renderDescripcionPropiedad(array $p, int $limite = 350): void
{
    $completa = trim((string) ($p['descripcion'] ?? ''));
    if ($completa === '') {
        $completa = 'Sin descripción adicional. Contáctanos para más información sobre este inmueble.';
    }

    if (mb_strlen($completa) <= $limite) {
        echo '<div class="detail-desc">' . nl2br(e($completa)) . '</div>';
        return;
    }

    $corta = textoRecortado($completa, $limite, '');
    ?>
    <div class="detail-desc-block" id="detail-desc-block">
        <div class="detail-desc detail-desc--clamped" id="detail-desc-text" data-limite="<?= (int) $limite ?>">
            <div class="detail-desc__resumen" id="detail-desc-resumen"><?= nl2br(e($corta)) ?>…</div>
            <div class="detail-desc__completa" id="detail-desc-completa" hidden><?= nl2br(e($completa)) ?></div>
        </div>
        <button type="button" class="detail-desc__toggle text-link" id="detail-desc-toggle" aria-expanded="false">
            Ver más
        </button>
    </div>
    <?php
}

function activoWhere(): string
{
    return '(activo = 1 OR activo IS NULL)';
}

/** @return array{filters: array, params: array, types: string} */
function parseFiltrosPropiedades(): array
{
    return [
        'q' => trim($_GET['q'] ?? ''),
        'ciudad' => trim($_GET['ciudad'] ?? ''),
        'operacion' => trim($_GET['operacion'] ?? ''),
        'categoria' => trim($_GET['categoria'] ?? ''),
        'precio_min' => $_GET['precio_min'] ?? '',
        'precio_max' => $_GET['precio_max'] ?? '',
        'habitaciones' => $_GET['habitaciones'] ?? '',
        'page' => max(1, (int) ($_GET['page'] ?? 1)),
    ];
}

function buildPropiedadesSql(array $f, bool $countOnly = false): array
{
    $sql = $countOnly
        ? 'SELECT COUNT(*) AS total FROM propiedades WHERE ' . activoWhere()
        : 'SELECT id, codigo, titulo, descripcion, ciudad, barrio, tipo, categoria, precio, moneda,
                  habitaciones, banos, area_m2, area_total_m2, area_construida_m2,
                  parqueadero, estrato, foto_principal, whatsapp, destacada
           FROM propiedades WHERE ' . activoWhere();

    $params = [];
    $types = '';

    if ($f['q'] !== '') {
        $sql .= ' AND (titulo LIKE ? OR descripcion LIKE ? OR ciudad LIKE ? OR barrio LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($params, $like, $like, $like, $like);
        $types .= 'ssss';
    }
    if ($f['ciudad'] !== '') {
        $sql .= ' AND ciudad = ?';
        $params[] = $f['ciudad'];
        $types .= 's';
    }
    if ($f['operacion'] !== '' && isset(operaciones()[$f['operacion']])) {
        $sql .= ' AND tipo = ?';
        $params[] = $f['operacion'];
        $types .= 's';
    }
    if ($f['categoria'] !== '' && categoriaEsValida($f['categoria'])) {
        $sql .= ' AND categoria = ?';
        $params[] = categoriaNormalizar($f['categoria']);
        $types .= 's';
    }
    if ($f['precio_min'] !== '' && is_numeric($f['precio_min'])) {
        $sql .= ' AND precio >= ?';
        $params[] = (float) $f['precio_min'];
        $types .= 'd';
    }
    if ($f['precio_max'] !== '' && is_numeric($f['precio_max'])) {
        $sql .= ' AND precio <= ?';
        $params[] = (float) $f['precio_max'];
        $types .= 'd';
    }
    if ($f['habitaciones'] !== '' && is_numeric($f['habitaciones'])) {
        $sql .= ' AND habitaciones >= ?';
        $params[] = (int) $f['habitaciones'];
        $types .= 'i';
    }

    if (!$countOnly) {
        $sql .= ' ORDER BY created_at DESC';
    }

    return ['sql' => $sql, 'params' => $params, 'types' => $types];
}

function ejecutarStmt(mysqli $conn, string $sql, array $params, string $types): mysqli_result|bool
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException($conn->error);
    }
    if ($params !== []) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    if (stripos($sql, 'SELECT COUNT') !== false) {
        $res = $stmt->get_result();
        $stmt->close();
        return $res;
    }
    $res = $stmt->get_result();
    $stmt->close();
    return $res;
}

/** Filtros vacíos para listados (home, destacadas, catálogo). */
function filtrosBase(array $overrides = []): array
{
    return array_merge([
        'q' => '',
        'ciudad' => '',
        'operacion' => '',
        'categoria' => '',
        'precio_min' => '',
        'precio_max' => '',
        'habitaciones' => '',
        'page' => 1,
    ], $overrides);
}

/** Rangos de precio para filtros rápidos del inicio. */
function rangosPrecioHome(string $operacion): array
{
    if ($operacion === 'arriendo') {
        return [
            '' => 'Cualquier precio',
            '0-1500000' => 'Hasta $ 1.500.000',
            '1500000-3000000' => '$ 1,5 – 3 millones',
            '3000000-6000000' => '$ 3 – 6 millones',
            '6000000-' => 'Más de $ 6 millones',
        ];
    }

    return [
        '' => 'Cualquier precio',
        '0-200000000' => 'Hasta $ 200 millones',
        '200000000-500000000' => '$ 200 – 500 millones',
        '500000000-1000000000' => '$ 500 millones – $ 1.000',
        '1000000000-' => 'Más de $ 1.000 millones',
    ];
}

/** Aplica un rango "min-max" (extremos vacíos permitidos) a los filtros. */
function aplicarRangoPrecio(array $f, string $rango): array
{
    $rango = trim($rango);
    if ($rango === '' || !preg_match('/^(\d*)-(\d*)$/', $rango, $m)) {
        return $f;
    }
    if ($m[1] !== '') {
        $f['precio_min'] = $m[1];
    }
    if ($m[2] !== '') {
        $f['precio_max'] = $m[2];
    }

    return $f;
}

function parseFiltrosHomeSeccion(string $prefix, string $operacion): array
{
    $rango = trim((string) ($_GET[$prefix . '_precio'] ?? ''));
    $f = filtrosBase([
        'ciudad' => trim((string) ($_GET[$prefix . '_ciudad'] ?? '')),
        'operacion' => $operacion,
        'categoria' => trim((string) ($_GET[$prefix . '_tipo'] ?? '')),
    ]);

    return aplicarRangoPrecio($f, $rango);
}

function valorFiltroHome(string $prefix, string $campo): string
{
    return trim((string) ($_GET[$prefix . '_' . $campo] ?? ''));
}

function urlCatalogo(array $f): string
{
    $q = array_filter([
        'operacion' => $f['operacion'] ?? '',
        'ciudad' => $f['ciudad'] ?? '',
        'categoria' => $f['categoria'] ?? '',
        'precio_min' => $f['precio_min'] ?? '',
        'precio_max' => $f['precio_max'] ?? '',
    ], static fn ($v) => $v !== '' && $v !== null);

    return 'propiedades.php' . ($q !== [] ? '?' . http_build_query($q) : '');
}

/** Solo inmuebles marcados como destacada=1 en el panel (sin fallback). */
function listarPropiedadesDestacadas(mysqli $conn, int $limit = 6): array
{
    $limit = max(1, min(12, $limit));
    $sql = 'SELECT id, codigo, titulo, descripcion, ciudad, barrio, tipo, categoria, precio, moneda,
            habitaciones, banos, area_m2, area_total_m2, area_construida_m2,
            parqueadero, foto_principal, whatsapp, destacada
        FROM propiedades
        WHERE ' . activoWhere() . ' AND destacada = 1
        ORDER BY created_at DESC LIMIT ' . $limit;
    $res = @$conn->query($sql);
    $items = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
    }

    return $items;
}

function contarPorOperacion(mysqli $conn, string $operacion): int
{
    if (!isset(operaciones()[$operacion])) {
        return 0;
    }
    $stmt = $conn->prepare('SELECT COUNT(*) AS total FROM propiedades WHERE ' . activoWhere() . ' AND tipo = ?');
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('s', $operacion);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (int) ($row['total'] ?? 0);
}

/** @return array{items: array, total: int, pages: int} */
function listarPropiedades(mysqli $conn, array $f, int $perPage, int $page): array
{
    $built = buildPropiedadesSql($f, true);
    $countRes = ejecutarStmt($conn, $built['sql'], $built['params'], $built['types']);
    $row = $countRes->fetch_assoc();
    $total = (int) ($row['total'] ?? 0);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $offset = ($page - 1) * $perPage;

    $built = buildPropiedadesSql($f, false);
    $sql = $built['sql'] . ' LIMIT ? OFFSET ?';
    $params = array_merge($built['params'], [$perPage, $offset]);
    $types = $built['types'] . 'ii';

    $res = ejecutarStmt($conn, $sql, $params, $types);
    $items = [];
    while ($r = $res->fetch_assoc()) {
        $items[] = $r;
    }

    return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

function obtenerPropiedad(mysqli $conn, int $id): ?array
{
    $sql = 'SELECT * FROM propiedades WHERE id = ? AND ' . activoWhere() . ' LIMIT 1';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function ciudadesDisponibles(mysqli $conn): array
{
    $ciudades = [];
    $res = $conn->query(
        'SELECT DISTINCT ciudad FROM propiedades WHERE ' . activoWhere() . ' ORDER BY ciudad ASC'
    );
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $ciudades[] = $r['ciudad'];
        }
    }
    return $ciudades;
}

function imagenPropiedad(?string $foto): string
{
    if ($foto === null || $foto === '') {
        return DEFAULT_PROPERTY_IMG;
    }
    if (str_starts_with($foto, 'http')) {
        return $foto;
    }
    return $foto;
}

function whatsappLink(?string $numero, string $mensaje = ''): string
{
    $wa = preg_replace('/\D+/', '', (string) $numero);
    if ($wa === '') {
        $wa = sitePhoneRaw();
    }
    $q = $mensaje !== '' ? '?text=' . rawurlencode($mensaje) : '';
    return 'https://wa.me/' . $wa . $q;
}

/** Enlace WhatsApp del sitio (nunca usa el número privado guardado en admin por propiedad). */
function whatsappLinkPublico(string $mensaje = ''): string
{
    return whatsappLink(null, $mensaje);
}

function queryPropiedades(array $extra = []): string
{
    $params = array_merge($_GET, $extra);
    unset($params['page']);
    return http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null));
}

function galeriaPlaceholder(string $categoria): array
{
    $apartamento = [
        'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=600&q=80',
        'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=600&q=80',
        'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?w=600&q=80',
        'https://images.unsplash.com/photo-1484154218962-a197022b5858?w=600&q=80',
    ];
    $casa = [
        'https://images.unsplash.com/photo-1600585154340-be6162a7a989?w=600&q=80',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?w=600&q=80',
        'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?w=600&q=80',
        'https://images.unsplash.com/photo-1600047509808-ba8f99d2cd7a?w=600&q=80',
    ];
    $comercial = [
        'https://images.unsplash.com/photo-1497366216548-37526070297c?w=600&q=80',
        'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=600&q=80',
        'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=600&q=80',
        'https://images.unsplash.com/photo-1556761175-b413da4baf72?w=600&q=80',
    ];
    $default = [
        'https://images.unsplash.com/photo-1560518883-ce09059eeffa?w=600&q=80',
        'https://images.unsplash.com/photo-1600585154526-990dced4db0d?w=600&q=80',
        'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?w=600&q=80',
        'https://images.unsplash.com/photo-1600607687644-c7171b42498f?w=600&q=80',
    ];

    $map = [
        'apartaestudio' => $apartamento,
        'apartamento' => $apartamento,
        'edificio_apartamentos' => $apartamento,
        'casa' => $casa,
        'casa_lote' => $casa,
        'finca' => $casa,
        'oficina' => $comercial,
        'consultorio' => $comercial,
        'edificio_oficina' => $comercial,
        'edificio_oficinas' => $comercial,
        'bodega' => $comercial,
        'local_comercial' => $comercial,
        'local' => $comercial,
        'lote' => $default,
        'default' => $default,
    ];

    $categoria = categoriaNormalizar($categoria);

    return $map[$categoria] ?? $map['default'];
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function codigosPaisTelefono(): array
{
    return [
        '+57' => '(+57) Colombia',
        '+1' => '(+1) EE.UU. / Canadá',
        '+52' => '(+52) México',
        '+34' => '(+34) España',
        '+51' => '(+51) Perú',
        '+593' => '(+593) Ecuador',
        '+58' => '(+58) Venezuela',
        '+54' => '(+54) Argentina',
        '+56' => '(+56) Chile',
        '+507' => '(+507) Panamá',
    ];
}

function normalizarCodigoPais(?string $codigo): string
{
    $codigo = trim((string) $codigo);

    return isset(codigosPaisTelefono()[$codigo]) ? $codigo : '+57';
}

function telefonoCompletoDesdePost(?array $post = null): string
{
    $post = $post ?? $_POST;
    $codigo = normalizarCodigoPais($post['codigo_pais'] ?? '+57');
    $num = preg_replace('/\D/', '', (string) ($post['telefono'] ?? '')) ?? '';

    return $num !== '' ? $codigo . ' ' . $num : '';
}

function telefonoPostEsValido(?array $post = null): bool
{
    $post = $post ?? $_POST;
    $num = preg_replace('/\D/', '', (string) ($post['telefono'] ?? '')) ?? '';

    return strlen($num) >= 7;
}

function renderSelectCodigoPais(string $id, string $selected = '+57'): void
{
    echo '<select id="' . e($id) . '" name="codigo_pais" required aria-label="Código de área">';
    foreach (codigosPaisTelefono() as $code => $label) {
        $sel = $selected === $code ? ' selected' : '';
        echo '<option value="' . e($code) . '"' . $sel . '>' . e($label) . '</option>';
    }
    echo '</select>';
}

function renderCampoTelefono(string $id, string $label = 'Teléfono *'): void
{
    $selected = normalizarCodigoPais($_POST['codigo_pais'] ?? '+57');
    $valor = (string) ($_POST['telefono'] ?? '');
    ?>
    <div class="form-field">
        <label for="<?= e($id) ?>"><?= e($label) ?></label>
        <div class="phone-field">
            <?php renderSelectCodigoPais($id . '-codigo', $selected); ?>
            <input type="tel" id="<?= e($id) ?>" name="telefono" required autocomplete="tel" inputmode="tel" placeholder="300 000 0000" value="<?= e($valor) ?>">
        </div>
    </div>
    <?php
}

/** Título del modal: "Apartamento en Venta, LAS PALMAS, Medellín" */
function tituloContactoModal(array $p): string
{
    $cat = etiquetaCategoria($p['categoria'] ?? '');
    $op = etiquetaOperacion($p['tipo'] ?? '');
    $zona = trim($p['barrio'] ?? '') !== '' ? mb_strtoupper($p['barrio'], 'UTF-8') : ($p['ciudad'] ?? '');
    $ciudad = $p['ciudad'] ?? '';
    return $cat . ' en ' . $op . ', ' . $zona . ($ciudad && $zona !== $ciudad ? ', ' . $ciudad : '');
}

function guardarConsultaPropiedad(mysqli $conn, array $data): bool
{
    try {
        $stmt = $conn->prepare(
            'INSERT INTO consultas_propiedad
            (propiedad_id, propiedad_titulo, nombre, codigo_pais, telefono, email, acepta_politica)
            VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->bind_param(
            'isssss',
            $data['propiedad_id'],
            $data['propiedad_titulo'],
            $data['nombre'],
            $data['codigo_pais'],
            $data['telefono'],
            $data['email']
        );
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    } catch (Throwable $e) {
        return false;
    }
}

function tiposAccionContacto(): array
{
    return [
        'llamar' => 'Llamar',
        'contactar' => 'Hablar',
    ];
}

function normalizarTipoAccion(?string $tipo): string
{
    $tipo = strtolower(trim((string) $tipo));
    return $tipo === 'llamar' ? 'llamar' : 'contactar';
}

function etiquetaTipoAccion(?string $tipo): string
{
    $tipos = tiposAccionContacto();
    $key = normalizarTipoAccion($tipo);
    return $tipos[$key] ?? 'Hablar';
}

/** Añade tipo_accion a contactos si aún no existe. */
function asegurarColumnaTipoAccion(mysqli $conn): void
{
    static $hecho = false;
    if ($hecho) {
        return;
    }
    $hecho = true;
    try {
        $res = $conn->query("SHOW COLUMNS FROM contactos LIKE 'tipo_accion'");
        if ($res && $res->num_rows === 0) {
            $conn->query("ALTER TABLE contactos ADD COLUMN tipo_accion VARCHAR(20) NOT NULL DEFAULT 'contactar' AFTER origen");
        }
    } catch (Throwable $e) {
        // Sin permiso ALTER: hay que ejecutar el SQL a mano
    }
}

/** Guarda mensaje en tabla contactos (contacto.php / propiedad.php) */
function guardarContacto(mysqli $conn, array $data): bool
{
    asegurarColumnaTipoAccion($conn);
    $propiedadId = $data['propiedad_id'] ?? null;
    $tipoAccion = normalizarTipoAccion($data['tipo_accion'] ?? 'contactar');

    try {
        $stmt = $conn->prepare(
            'INSERT INTO contactos (propiedad_id, nombre, email, telefono, interes, mensaje, origen, tipo_accion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'isssssss',
            $propiedadId,
            $data['nombre'],
            $data['email'],
            $data['telefono'],
            $data['interes'],
            $data['mensaje'],
            $data['origen'],
            $tipoAccion
        );
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    } catch (Throwable $e) {
        try {
            $stmt = $conn->prepare(
                'INSERT INTO contactos (propiedad_id, nombre, email, telefono, interes, mensaje, origen)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'issssss',
                $propiedadId,
                $data['nombre'],
                $data['email'],
                $data['telefono'],
                $data['interes'],
                $data['mensaje'],
                $data['origen']
            );
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (Throwable $e2) {
            return false;
        }
    }
}

/**
 * Hero estándar para páginas internas (servicios, nosotros, propiedades, contacto, ficha).
 *
 * @param array<int, array{label: string, href?: string}> $breadcrumb
 */
function renderPageHero(string $title, string $subtitle = '', string $eyebrow = '', array $breadcrumb = [], bool $wide = false): void
{
    $heroTitle = $title;
    $heroSubtitle = $subtitle;
    $heroEyebrow = $eyebrow;
    $heroBreadcrumb = $breadcrumb;
    $heroWide = $wide;
    require __DIR__ . '/page-hero.php';
}

function imagenesPropiedad(mysqli $conn, int $propiedadId): array
{
    try {
        $stmt = $conn->prepare(
            'SELECT ruta, es_principal FROM propiedad_imagenes WHERE propiedad_id = ? ORDER BY orden ASC'
        );
        $stmt->bind_param('i', $propiedadId);
        $stmt->execute();
        $res = $stmt->get_result();
        $items = [];
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
        return $items;
    } catch (Throwable $e) {
        return [];
    }
}
