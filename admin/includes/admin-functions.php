<?php

require_once dirname(__DIR__, 2) . '/includes/mapa.php';
require_once dirname(__DIR__, 2) . '/includes/geografia.php';
require_once __DIR__ . '/xlsx-plantilla.php';
require_once dirname(__DIR__, 2) . '/data/barrios.php';

define('UPLOAD_PROPIEDADES', dirname(__DIR__, 2) . '/uploads/propiedades');
define('UPLOAD_PROPIEDADES_URL', 'uploads/propiedades');
define('UPLOAD_BANNERS', dirname(__DIR__, 2) . '/uploads/banners');
define('UPLOAD_BANNERS_URL', 'uploads/banners');
define('HERO_BANNER_DEFAULT', 'https://images.unsplash.com/photo-1600585154340-be6162a7a989?w=1920&q=85');
define('ADMIN_MAX_FOTOS_PROPIEDAD', 20);

function adminObtenerUsuario(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare(
        'SELECT id, nombre, email, rol, acceso_panel, created_at FROM usuarios WHERE id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $u ?: null;
}

function adminObtenerPropiedad(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT * FROM propiedades WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/** Asigna código JV-… si la propiedad no tiene (p. ej. creada antes de la migración). */
function adminAsegurarCodigoPropiedad(mysqli $conn, int $id): ?string
{
    $p = adminObtenerPropiedad($conn, $id);
    if (!$p) {
        return null;
    }

    $codigo = trim((string) ($p['codigo'] ?? ''));
    if ($codigo !== '') {
        return $codigo;
    }

    $codigo = adminGenerarCodigoPropiedad($conn);
    $stmt = $conn->prepare(
        'UPDATE propiedades SET codigo = ? WHERE id = ? AND (codigo IS NULL OR codigo = \'\')'
    );
    $stmt->bind_param('si', $codigo, $id);
    $stmt->execute();
    $stmt->close();

    return $codigo;
}

/** @return array{ok:bool,error?:string} */
function adminGuardarSiteConfig(mysqli $conn, array $data): array
{
    $email = trim((string) ($data['contact_email'] ?? ''));
    $whatsapp = preg_replace('/\D+/', '', (string) ($data['contact_whatsapp'] ?? ''));
    $display = trim((string) ($data['contact_phone_display'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Indica un correo electrónico válido.'];
    }
    if ($whatsapp === '' || strlen($whatsapp) < 10) {
        return ['ok' => false, 'error' => 'Indica un WhatsApp válido (solo dígitos, ej. 573001234567).'];
    }

    $pares = [
        'contact_email' => $email,
        'contact_whatsapp' => $whatsapp,
        'contact_phone_display' => $display !== '' ? $display : telefonoDisplayDesdeRaw($whatsapp),
    ];
    foreach (SITE_REDES as $clave => [$nombre]) {
        $url = siteRedNormalizar($clave, is_string($data[$clave] ?? null) ? $data[$clave] : '');
        if ($url === null) {
            return ['ok' => false, 'error' => 'El enlace de ' . $nombre . ' no es válido. Pega la dirección completa de tu perfil.'];
        }
        $pares[$clave] = $url;
    }

    return adminGuardarConfigPares($conn, $pares);
}

/** @param array<string,string> $pares @return array{ok:bool,error?:string} */
function adminGuardarConfigPares(mysqli $conn, array $pares): array
{
    try {
        $conn->query(
            'CREATE TABLE IF NOT EXISTS site_config (
                clave VARCHAR(50) NOT NULL PRIMARY KEY,
                valor VARCHAR(255) DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $stmt = $conn->prepare(
            'INSERT INTO site_config (clave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
        );
        foreach ($pares as $clave => $valor) {
            $stmt->bind_param('ss', $clave, $valor);
            if (!$stmt->execute()) {
                $stmt->close();

                return ['ok' => false, 'error' => 'No se pudo guardar. Inténtalo de nuevo.'];
            }
        }
        $stmt->close();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'No se pudo guardar. Inténtalo de nuevo.'];
    }

    unset($GLOBALS['site_config_loaded']);
    siteConfigCargar($conn);

    return ['ok' => true];
}

/** @return array{activas:int, destacadas:int, contactos_sin_leer:int, contactos_total:int, consultas_pendientes:int, consultas_total:int} */
function adminMetricas(mysqli $conn): array
{
    $metricas = [
        'activas' => 0,
        'destacadas' => 0,
        'contactos_sin_leer' => 0,
        'contactos_total' => 0,
        'consultas_pendientes' => 0,
        'consultas_total' => 0,
    ];

    $r = $conn->query('SELECT COUNT(*) AS c FROM propiedades WHERE activo = 1 OR activo IS NULL');
    if ($r) {
        $metricas['activas'] = (int) $r->fetch_assoc()['c'];
    }

    $r = $conn->query(
        'SELECT COUNT(*) AS c FROM propiedades
         WHERE destacada = 1 AND (activo = 1 OR activo IS NULL)'
    );
    if ($r) {
        $metricas['destacadas'] = (int) $r->fetch_assoc()['c'];
    }

    try {
        $r = $conn->query('SELECT COUNT(*) AS c FROM contactos WHERE leido = 0');
        if ($r) {
            $metricas['contactos_sin_leer'] = (int) $r->fetch_assoc()['c'];
        }
        $r = $conn->query('SELECT COUNT(*) AS c FROM contactos');
        if ($r) {
            $metricas['contactos_total'] = (int) $r->fetch_assoc()['c'];
        }
    } catch (Throwable $e) {
        // Tabla contactos aún no creada
    }

    try {
        $r = $conn->query('SELECT COUNT(*) AS c FROM consultas_propiedad WHERE contactado = 0');
        if ($r) {
            $metricas['consultas_pendientes'] = (int) $r->fetch_assoc()['c'];
        }
        $r = $conn->query('SELECT COUNT(*) AS c FROM consultas_propiedad');
        if ($r) {
            $metricas['consultas_total'] = (int) $r->fetch_assoc()['c'];
        }
    } catch (Throwable $e) {
    }

    return $metricas;
}

function adminListarConsultasPropiedad(mysqli $conn): array
{
    try {
        $sql = 'SELECT c.*, p.titulo AS propiedad_actual
                FROM consultas_propiedad c
                LEFT JOIN propiedades p ON p.id = c.propiedad_id
                ORDER BY c.created_at DESC';
        $res = $conn->query($sql);
        if (!$res) {
            return [];
        }
        $items = [];
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
        return $items;
    } catch (Throwable $e) {
        return [];
    }
}

function adminMarcarConsultaContactada(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('UPDATE consultas_propiedad SET contactado = 1 WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function adminListarPropiedades(mysqli $conn): array
{
    $sql = 'SELECT id, codigo, titulo, ciudad, tipo, categoria, precio, moneda,
            area_m2, area_total_m2, area_construida_m2,
            activo, destacada, foto_principal, created_at
            FROM propiedades ORDER BY created_at DESC';
    $res = $conn->query($sql);
    $items = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
    }
    return $items;
}

function adminListarContactos(mysqli $conn): array
{
    if (function_exists('asegurarColumnaTipoAccion')) {
        asegurarColumnaTipoAccion($conn);
    }
    $sql = 'SELECT c.*, p.titulo AS propiedad_titulo
            FROM contactos c
            LEFT JOIN propiedades p ON p.id = c.propiedad_id
            ORDER BY c.created_at DESC';
    $res = $conn->query($sql);
    if (!$res) {
        return [];
    }
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }
    return $items;
}

/** Borra registros de contacto por id. $tabla: contactos | consultas_propiedad */
function adminEliminarLeads(mysqli $conn, string $tabla, array $ids): int
{
    if (!in_array($tabla, ['contactos', 'consultas_propiedad'], true)) {
        return 0;
    }
    $borrados = 0;
    $stmt = $conn->prepare("DELETE FROM `{$tabla}` WHERE id = ?");
    foreach ($ids as $id) {
        $id = (int) $id;
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $borrados += $stmt->affected_rows;
    }
    $stmt->close();

    return $borrados;
}

/** @return int[] ids de los registros con contenido de spam */
function adminIdsSpam(array $leads): array
{
    $spam = array_filter(
        $leads,
        static fn ($l) => antispamEsSpam((string) $l['nombre'], (string) ($l['mensaje'] ?? ''))
    );

    return array_map(static fn ($l) => (int) $l['id'], array_values($spam));
}

function adminMarcarContactoLeido(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('UPDATE contactos SET leido = 1 WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function adminToggleActivo(mysqli $conn, int $id): bool
{
    $p = adminObtenerPropiedad($conn, $id);
    if (!$p) {
        return false;
    }
    $nuevo = ((int) ($p['activo'] ?? 1)) === 1 ? 0 : 1;
    $stmt = $conn->prepare('UPDATE propiedades SET activo = ? WHERE id = ?');
    $stmt->bind_param('ii', $nuevo, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function adminEliminarPropiedad(mysqli $conn, int $id): bool
{
    $p = adminObtenerPropiedad($conn, $id);
    $dirs = [UPLOAD_PROPIEDADES . '/' . $id];
    if ($p && !empty($p['codigo'])) {
        $dirs[] = UPLOAD_PROPIEDADES . '/' . adminSanitizarCodigoCarpeta((string) $p['codigo']);
    }
    foreach (array_unique($dirs) as $dir) {
        if (is_dir($dir)) {
            adminEliminarDirectorio($dir);
        }
    }

    try {
        $stmt = $conn->prepare('DELETE FROM propiedad_imagenes WHERE propiedad_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
    }

    $stmt = $conn->prepare('DELETE FROM propiedades WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function adminEliminarDirectorio(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            adminEliminarDirectorio($path);
        } else {
            @unlink($path);
            fotoBorrarMinis($path);
        }
    }
    @rmdir($dir);
}

/** @return array<string, mixed> */
function adminParsePropiedadPost(): array
{
    $coords = mapaParseLatLngPost();
    $ciudad = trim($_POST['ciudad'] ?? '');
    if (!mapaCoordenadaValida($coords['lat']) && $ciudad !== '') {
        $cityCoords = mapaCoordenadasCiudad($ciudad);
        $coords = ['lat' => $cityCoords['lat'], 'lng' => $cityCoords['lng']];
    }

    $precioDigits = precioDesdePost((string) ($_POST['precio'] ?? ''));
    $unidadArea = adminNormalizarUnidadArea((string) ($_POST['unidad_area'] ?? 'metros'));
    $areaTotalRaw = adminParseAreaCsv((string) ($_POST['area_total_m2'] ?? ''));
    $areaConstrRaw = adminParseAreaCsv((string) ($_POST['area_construida_m2'] ?? ''));

    return [
        'titulo' => trim($_POST['titulo'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'precio' => $precioDigits === '' ? '0' : $precioDigits,
        'precio_digits' => $precioDigits,
        'moneda' => monedaValida((string) ($_POST['moneda'] ?? 'COP')),
        'tipo' => $_POST['tipo'] ?? 'venta',
        'categoria' => categoriaNormalizar((string) ($_POST['categoria'] ?? 'apartamento')),
        'ciudad' => $ciudad,
        'barrio' => trim(($_POST['barrio'] ?? '') === '__otro__' ? ($_POST['barrio_otro'] ?? '') : ($_POST['barrio'] ?? '')),
        'unidad_area' => $unidadArea,
        'area_total_m2' => adminConvertirAreaAM2($areaTotalRaw, $unidadArea),
        'area_construida_m2' => adminConvertirAreaAM2($areaConstrRaw, $unidadArea),
        'area_m2' => adminConvertirAreaAM2($areaTotalRaw, $unidadArea),
        'habitaciones' => $_POST['habitaciones'] !== '' ? (int) $_POST['habitaciones'] : null,
        'banos' => $_POST['banos'] !== '' ? (int) $_POST['banos'] : null,
        'parqueadero' => adminParseParqueaderoPost($_POST['parqueadero'] ?? ''),
        'estrato' => $_POST['estrato'] !== '' ? (int) $_POST['estrato'] : null,
        'whatsapp' => trim($_POST['whatsapp'] ?? ''),
        'lat' => $coords['lat'],
        'lng' => $coords['lng'],
        'activo' => isset($_POST['activo']) ? 1 : 0,
        'destacada' => isset($_POST['destacada']) ? 1 : 0,
    ];
}

function adminRenderFieldError(array $errors, string $field): void
{
    if (!isset($errors[$field])) {
        return;
    }
    echo '<p class="field-error" id="error-' . e($field) . '" role="alert">' . e($errors[$field]) . '</p>';
}

/** @param array{name?:array,error?:array} $files */
function adminContarFotosSubidas(array $files): int
{
    if (empty($files['name']) || !is_array($files['name'])) {
        return 0;
    }
    $n = 0;
    foreach ($files['name'] as $i => $name) {
        if (trim((string) $name) === '') {
            continue;
        }
        if ((int) ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $n++;
        }
    }

    return $n;
}

function adminCodigoPropiedadExiste(mysqli $conn, string $codigo, ?int $excludeId = null): bool
{
    if ($excludeId !== null) {
        $stmt = $conn->prepare('SELECT id FROM propiedades WHERE codigo = ? AND id <> ? LIMIT 1');
        $stmt->bind_param('si', $codigo, $excludeId);
    } else {
        $stmt = $conn->prepare('SELECT id FROM propiedades WHERE codigo = ? LIMIT 1');
        $stmt->bind_param('s', $codigo);
    }
    $stmt->execute();
    $existe = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $existe;
}

/** Genera JV-[año 2 dígitos][A-Z][4 dígitos], único en BD. */
function adminGenerarCodigoPropiedad(mysqli $conn): string
{
    $year = date('y');

    for ($intento = 0; $intento < 80; $intento++) {
        $letra = chr(random_int(65, 90));
        $nums = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $codigo = 'JV-' . $year . $letra . $nums;
        if (!adminCodigoPropiedadExiste($conn, $codigo)) {
            return $codigo;
        }
    }

    return 'JV-' . $year . chr(random_int(65, 90)) . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT)
        . substr((string) random_int(100, 999), 0, 1);
}

function adminInvalidClass(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

/**
 * Validación de propiedad. Claves = nombre de campo (titulo, precio, fotos, ubicacion…).
 *
 * @param array{es_nueva?:bool,fotos_count?:int,imagenes_existentes?:int} $opts
 * @return array<string, string>
 */
function adminValidarPropiedad(array $d, array $opts = []): array
{
    $errors = [];
    $esNueva = !empty($opts['es_nueva']);
    $fotosCount = (int) ($opts['fotos_count'] ?? 0);
    $imagenesExistentes = (int) ($opts['imagenes_existentes'] ?? 0);

    $titulo = $d['titulo'] ?? '';
    if ($titulo === '') {
        $errors['titulo'] = 'El título es obligatorio.';
    } elseif (mb_strlen($titulo) < 10) {
        $errors['titulo'] = 'El título debe tener al menos 10 caracteres.';
    }

    $precioDigits = $d['precio_digits'] ?? '';
    if ($precioDigits === '' || !ctype_digit($precioDigits) || (int) $precioDigits <= 0) {
        $errors['precio'] = 'Indica un precio mayor a 0.';
    } elseif (strlen($precioDigits) > 15) {
        $errors['precio'] = 'El precio no puede superar 15 dígitos.';
    }

    if (!isset(operaciones()[$d['tipo'] ?? ''])) {
        $errors['tipo'] = 'Selecciona venta o arriendo.';
    }

    if (!categoriaEsValida((string) ($d['categoria'] ?? ''))) {
        $errors['categoria'] = 'Selecciona una categoría del listado.';
    }

    if (($d['ciudad'] ?? '') === '') {
        $errors['ciudad'] = 'La ciudad es obligatoria.';
    }

    if (!tieneArea($d['area_total_m2'] ?? null)) {
        $errors['area_total_m2'] = 'El área total es obligatoria y debe ser mayor a 0.';
    }

    if (!mapaCoordenadaValida($d['lat'] ?? null) || !mapaCoordenadaValida($d['lng'] ?? null)) {
        if (($d['ciudad'] ?? '') === '') {
            $errors['ubicacion'] = 'Marca la ubicación en el mapa o selecciona una ciudad.';
        }
    }

    if ($esNueva) {
        if ($fotosCount < 2) {
            $errors['fotos'] = 'Debes subir al menos 2 imágenes.';
        }
    } elseif ($imagenesExistentes + $fotosCount < 2 && $fotosCount > 0) {
        $errors['fotos'] = 'La propiedad debe tener al menos 2 imágenes en total.';
    }

    return $errors;
}

function adminGuardarPropiedad(mysqli $conn, array $d, ?int $id = null): int|false
{
    $areaLegacy = $d['area_m2'];
    $areaTotal = $d['area_total_m2'];
    $areaConstruida = $d['area_construida_m2'];
    $hab = $d['habitaciones'] ?? 0;
    $banos = $d['banos'] ?? 0;
    $parq = $d['parqueadero'] ?? 0;
    $est = $d['estrato'] ?? 0;

    $lat = $d['lat'];
    $lng = $d['lng'];
    if (!mapaCoordenadaValida($lat) && trim((string) ($d['ciudad'] ?? '')) !== '') {
        $cityCoords = mapaCoordenadasCiudad((string) $d['ciudad']);
        $lat = $cityCoords['lat'];
        $lng = $cityCoords['lng'];
    }

    if ($id === null) {
        $codigo = $d['codigo'] ?? null;
        if ($codigo === null || $codigo === '') {
            $codigo = adminGenerarCodigoPropiedad($conn);
        }
        $sql = 'INSERT INTO propiedades (
            codigo, titulo, descripcion, precio, moneda, tipo, categoria, ciudad, barrio,
            area_m2, area_total_m2, area_construida_m2,
            habitaciones, banos, parqueadero, estrato, whatsapp, lat, lng, activo, destacada
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'sssssssssdddiiiisddii',
            $codigo,
            $d['titulo'],
            $d['descripcion'],
            $d['precio'],
            $d['moneda'],
            $d['tipo'],
            $d['categoria'],
            $d['ciudad'],
            $d['barrio'],
            $areaLegacy,
            $areaTotal,
            $areaConstruida,
            $hab,
            $banos,
            $parq,
            $est,
            $d['whatsapp'],
            $lat,
            $lng,
            $d['activo'],
            $d['destacada']
        );
    } else {
        $existente = adminObtenerPropiedad($conn, $id);
        $codigo = trim((string) ($existente['codigo'] ?? ''));
        if ($codigo === '') {
            $codigo = adminGenerarCodigoPropiedad($conn);
        }

        $sql = 'UPDATE propiedades SET
            codigo=?, titulo=?, descripcion=?, precio=?, moneda=?, tipo=?, categoria=?, ciudad=?, barrio=?,
            area_m2=?, area_total_m2=?, area_construida_m2=?,
            habitaciones=?, banos=?, parqueadero=?, estrato=?, whatsapp=?,
            lat=?, lng=?, activo=?, destacada=?
            WHERE id=?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'sssssssssdddiiiisddiii',
            $codigo,
            $d['titulo'],
            $d['descripcion'],
            $d['precio'],
            $d['moneda'],
            $d['tipo'],
            $d['categoria'],
            $d['ciudad'],
            $d['barrio'],
            $areaLegacy,
            $areaTotal,
            $areaConstruida,
            $hab,
            $banos,
            $parq,
            $est,
            $d['whatsapp'],
            $lat,
            $lng,
            $d['activo'],
            $d['destacada'],
            $id
        );
    }

    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }

    if ($id === null) {
        $newId = (int) $conn->insert_id;
    } else {
        $newId = $id;
    }
    $stmt->close();

    if ($id === null) {
        adminCrearCarpetaPropiedad($conn, $newId);
    }

    return $newId;
}

/**
 * @param array{name?:array,tmp_name?:array,error?:array} $files $_FILES['fotos']
 * @return array{ok:bool, errores:array<string>}
 */
function adminSubirImagenes(mysqli $conn, int $propiedadId, array $files): array
{
    $errores = [];
    if (empty($files['name']) || !is_array($files['name'])) {
        return ['ok' => true, 'errores' => []];
    }

    $dirs = adminDirectorioImagenesPropiedad($conn, $propiedadId);
    $dir = $dirs['abs'];
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'errores' => ['No se pudo crear la carpeta de imágenes.']];
    }

    $permitidos = ['image/jpeg', 'image/png', 'image/webp'];
    $ordenBase = adminMaxOrdenImagen($conn, $propiedadId);
    $tienePrincipal = adminTieneImagenPrincipal($conn, $propiedadId);
    $subidas = 0;
    $existentes = count(adminImagenesPropiedad($conn, $propiedadId));
    $maxFotos = ADMIN_MAX_FOTOS_PROPIEDAD;

    foreach ($files['name'] as $i => $nombre) {
        if (($existentes + $subidas) >= $maxFotos) {
            $errores[] = 'Máximo ' . $maxFotos . ' fotos por propiedad.';
            break;
        }
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (($files['error'][$i] ?? 0) !== UPLOAD_ERR_OK) {
            $errores[] = "Error al subir: $nombre";
            continue;
        }

        $tmp = $files['tmp_name'][$i];
        $mime = mime_content_type($tmp) ?: '';
        if (!in_array($mime, $permitidos, true) || @getimagesize($tmp) === false) {
            $errores[] = "Formato no permitido: $nombre (usa JPG, PNG o WebP)";
            continue;
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $nombreSeguro = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($nombre, PATHINFO_FILENAME));
        $nombreArchivo = ($nombreSeguro ?: 'foto') . '-' . uniqid() . '.' . $ext;
        $rutaAbs = $dir . '/' . $nombreArchivo;
        $rutaRel = $dirs['rel'] . '/' . $nombreArchivo;

        if (!move_uploaded_file($tmp, $rutaAbs)) {
            $errores[] = "No se guardó: $nombre";
            continue;
        }

        $esPrincipal = (!$tienePrincipal && $subidas === 0) ? 1 : 0;
        $orden = $ordenBase + $subidas + 1;

        try {
            $stmt = $conn->prepare(
                'INSERT INTO propiedad_imagenes (propiedad_id, ruta, es_principal, orden) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('isii', $propiedadId, $rutaRel, $esPrincipal, $orden);
            $stmt->execute();
            $stmt->close();

            if ($esPrincipal === 1) {
                $stmt = $conn->prepare('UPDATE propiedades SET foto_principal = ? WHERE id = ?');
                $stmt->bind_param('si', $rutaRel, $propiedadId);
                $stmt->execute();
                $stmt->close();
                $tienePrincipal = true;
            }
            $subidas++;
        } catch (Throwable $e) {
            @unlink($rutaAbs);
            $errores[] = 'Tabla propiedad_imagenes no existe. Ejecuta database/tablas_adicionales.sql';
            break;
        }
    }

    return ['ok' => $subidas > 0 || empty($errores), 'errores' => $errores];
}

function adminMaxOrdenImagen(mysqli $conn, int $propiedadId): int
{
    try {
        $stmt = $conn->prepare('SELECT COALESCE(MAX(orden), 0) AS m FROM propiedad_imagenes WHERE propiedad_id = ?');
        $stmt->bind_param('i', $propiedadId);
        $stmt->execute();
        $m = (int) ($stmt->get_result()->fetch_assoc()['m'] ?? 0);
        $stmt->close();
        return $m;
    } catch (Throwable $e) {
        return 0;
    }
}

function adminTieneImagenPrincipal(mysqli $conn, int $propiedadId): bool
{
    try {
        $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM propiedad_imagenes WHERE propiedad_id = ? AND es_principal = 1');
        $stmt->bind_param('i', $propiedadId);
        $stmt->execute();
        $c = (int) ($stmt->get_result()->fetch_assoc()['c'] ?? 0);
        $stmt->close();
        return $c > 0;
    } catch (Throwable $e) {
        $p = adminObtenerPropiedad($conn, $propiedadId);
        return !empty($p['foto_principal']);
    }
}

function adminImagenesPropiedad(mysqli $conn, int $propiedadId): array
{
    try {
        $stmt = $conn->prepare(
            'SELECT id, ruta, es_principal, orden FROM propiedad_imagenes WHERE propiedad_id = ? ORDER BY orden ASC'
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

function adminEliminarImagen(mysqli $conn, int $imagenId, int $propiedadId): bool
{
    $stmt = $conn->prepare('SELECT ruta, es_principal FROM propiedad_imagenes WHERE id = ? AND propiedad_id = ?');
    $stmt->bind_param('ii', $imagenId, $propiedadId);
    $stmt->execute();
    $img = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$img) {
        return false;
    }

    $path = dirname(__DIR__, 2) . '/' . $img['ruta'];
    if (is_file($path)) {
        @unlink($path);
        fotoBorrarMinis($path);
    }

    $stmt = $conn->prepare('DELETE FROM propiedad_imagenes WHERE id = ?');
    $stmt->bind_param('i', $imagenId);
    $stmt->execute();
    $stmt->close();

    if ((int) $img['es_principal'] === 1) {
        $stmt = $conn->prepare(
            'SELECT ruta FROM propiedad_imagenes WHERE propiedad_id = ? ORDER BY orden ASC LIMIT 1'
        );
        $stmt->bind_param('i', $propiedadId);
        $stmt->execute();
        $next = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($next) {
            $stmt = $conn->prepare('UPDATE propiedad_imagenes SET es_principal = 1 WHERE ruta = ? AND propiedad_id = ?');
            $stmt->bind_param('si', $next['ruta'], $propiedadId);
            $stmt->execute();
            $stmt->close();
            $stmt = $conn->prepare('UPDATE propiedades SET foto_principal = ? WHERE id = ?');
            $stmt->bind_param('si', $next['ruta'], $propiedadId);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare('UPDATE propiedades SET foto_principal = NULL WHERE id = ?');
            $stmt->bind_param('i', $propiedadId);
            $stmt->execute();
            $stmt->close();
        }
    }

    return true;
}

/** @return list<array<string, mixed>> */
function adminListarBanners(mysqli $conn): array
{
    $items = [];
    $res = @$conn->query('SELECT * FROM banners ORDER BY orden ASC, id ASC');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
    }

    return $items;
}

function adminSubirBanner(mysqli $conn, array $file, ?string $titulo, ?string $subtitulo): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Selecciona una imagen válida.'];
    }

    $permitidos = ['image/jpeg', 'image/png', 'image/webp'];
    $mime = mime_content_type($file['tmp_name']) ?: '';
    if (!in_array($mime, $permitidos, true) || @getimagesize($file['tmp_name']) === false) {
        return ['ok' => false, 'error' => 'Formato no permitido. Usa JPG, PNG o WebP.'];
    }

    if (!is_dir(UPLOAD_BANNERS) && !mkdir(UPLOAD_BANNERS, 0755, true)) {
        return ['ok' => false, 'error' => 'No se pudo crear uploads/banners/.'];
    }

    $ext = match ($mime) {
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $nombre = 'banner_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $rutaAbs = UPLOAD_BANNERS . '/' . $nombre;
    $rutaRel = UPLOAD_BANNERS_URL . '/' . $nombre;

    if (!move_uploaded_file($file['tmp_name'], $rutaAbs)) {
        return ['ok' => false, 'error' => 'No se pudo guardar la imagen.'];
    }

    $orden = 0;
    $r = $conn->query('SELECT COALESCE(MAX(orden), 0) + 1 AS n FROM banners');
    if ($r) {
        $orden = (int) ($r->fetch_assoc()['n'] ?? 1);
    }

    $titulo = $titulo ?? '';
    $subtitulo = $subtitulo ?? '';
    $stmt = $conn->prepare(
        'INSERT INTO banners (imagen, titulo, subtitulo, orden, activo) VALUES (?, ?, ?, ?, 1)'
    );
    $stmt->bind_param('sssi', $rutaRel, $titulo, $subtitulo, $orden);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok
        ? ['ok' => true, 'error' => null]
        : ['ok' => false, 'error' => 'Error al registrar en la base de datos.'];
}

function adminToggleBanner(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('UPDATE banners SET activo = IF(activo = 1, 0, 1) WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function adminEliminarBanner(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare('SELECT imagen FROM banners WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return false;
    }

    $stmt = $conn->prepare('DELETE FROM banners WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok && !empty($row['imagen'])) {
        $path = dirname(__DIR__, 2) . '/' . ltrim($row['imagen'], '/');
        if (is_file($path)) {
            @unlink($path);
            fotoBorrarMinis($path);
        }
    }

    return $ok;
}

function adminMoverBannerOrden(mysqli $conn, int $id, string $direccion): bool
{
    $banners = adminListarBanners($conn);
    $idx = null;
    foreach ($banners as $i => $b) {
        if ((int) $b['id'] === $id) {
            $idx = $i;
            break;
        }
    }
    if ($idx === null) {
        return false;
    }

    $swapIdx = $direccion === 'up' ? $idx - 1 : $idx + 1;
    if ($swapIdx < 0 || $swapIdx >= count($banners)) {
        return false;
    }

    $ordenA = (int) $banners[$idx]['orden'];
    $ordenB = (int) $banners[$swapIdx]['orden'];
    $idA = (int) $banners[$idx]['id'];
    $idB = (int) $banners[$swapIdx]['id'];

    $stmt = $conn->prepare('UPDATE banners SET orden = ? WHERE id = ?');
    $stmt->bind_param('ii', $ordenB, $idA);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare('UPDATE banners SET orden = ? WHERE id = ?');
    $stmt->bind_param('ii', $ordenA, $idB);
    $stmt->execute();
    $stmt->close();

    return true;
}

function adminGuardarContacto(mysqli $conn, array $data): bool
{
    try {
        $stmt = $conn->prepare(
            'INSERT INTO contactos (propiedad_id, nombre, email, telefono, interes, mensaje, origen)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'issssss',
            $data['propiedad_id'],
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
    } catch (Throwable $e) {
        return false;
    }
}

function adminListarUsuarios(mysqli $conn): array
{
    if (function_exists('asegurarColumnaTelefonoUsuarios')) {
        asegurarColumnaTelefonoUsuarios($conn);
    }
    $sql = 'SELECT id, nombre, email, telefono, rol, acceso_panel, created_at FROM usuarios ORDER BY created_at DESC';
    $res = $conn->query($sql);
    if (!$res) {
        return [];
    }
    $items = [];
    while ($row = $res->fetch_assoc()) {
        $items[] = $row;
    }

    return $items;
}

function adminPromoverUsuarioAdmin(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare("UPDATE usuarios SET rol = 'admin', acceso_panel = 1 WHERE id = ?");
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function adminPromoverAgentePanel(mysqli $conn, int $id): bool
{
    $stmt = $conn->prepare("UPDATE usuarios SET rol = 'agente', acceso_panel = 1 WHERE id = ?");
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function adminEliminarUsuario(mysqli $conn, int $id, int $usuarioActualId): array
{
    if ($id === $usuarioActualId) {
        return ['ok' => false, 'error' => 'No puedes eliminar tu propia cuenta.'];
    }

    $stmt = $conn->prepare('DELETE FROM usuarios WHERE id = ?');
    if ($stmt === false) {
        return ['ok' => false, 'error' => 'No se pudo eliminar el usuario.'];
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok ? ['ok' => true] : ['ok' => false, 'error' => 'No se pudo eliminar el usuario.'];
}

function adminSanitizarCodigoCarpeta(string $codigo): string
{
    $codigo = trim($codigo);

    return preg_replace('/[^a-zA-Z0-9-]/', '', $codigo) ?: 'sin-codigo';
}

/** @return array{abs:string,rel:string,subdir:string} */
function adminDirectorioImagenesPropiedad(mysqli $conn, int $propiedadId, ?array $propiedad = null): array
{
    $p = $propiedad ?? adminObtenerPropiedad($conn, $propiedadId);
    $codigo = trim((string) ($p['codigo'] ?? ''));
    $subdir = $codigo !== '' ? adminSanitizarCodigoCarpeta($codigo) : (string) $propiedadId;

    return [
        'abs' => UPLOAD_PROPIEDADES . '/' . $subdir,
        'rel' => UPLOAD_PROPIEDADES_URL . '/' . $subdir,
        'subdir' => $subdir,
    ];
}

function adminCrearCarpetaPropiedad(mysqli $conn, int $propiedadId): bool
{
    $dirs = adminDirectorioImagenesPropiedad($conn, $propiedadId);
    if (is_dir($dirs['abs'])) {
        return true;
    }

    return mkdir($dirs['abs'], 0755, true);
}

/** @return list<string> */
function adminImportColumnas(): array
{
    return XlsxPlantillaPropiedades::columnas();
}

/** @deprecated */
function adminImportCsvColumnas(): array
{
    return adminImportColumnas();
}

/** @return list<string> */
function adminImportCsvFilaEjemplo(): array
{
    return XlsxPlantillaPropiedades::filaEjemplo();
}

function adminNormalizarUnidadArea(string $unidad): string
{
    $u = strtolower(trim($unidad));

    return in_array($u, ['hectareas', 'hectarea', 'ha'], true) ? 'hectareas' : 'metros';
}

function adminConvertirAreaAM2(?float $valor, string $unidad): ?float
{
    if ($valor === null) {
        return null;
    }
    if (adminNormalizarUnidadArea($unidad) === 'hectareas') {
        return $valor * 10000;
    }

    return $valor;
}

function adminParseParqueaderoPost(mixed $valor): int
{
    if (is_numeric($valor)) {
        return max(0, (int) $valor);
    }
    $v = strtolower(trim((string) $valor));
    if (in_array($v, ['si', 'sí', 'yes', '1', 'true'], true)) {
        return 1;
    }

    return 0;
}

function adminParseParqueaderoCsv(?string $valor): int
{
    return adminParseParqueaderoPost($valor ?? '');
}

/** @return array{ok:bool,error?:string,rows?:list<array<string,string>>} */
function adminImportLeerArchivo(string $rutaTmp, string $nombreArchivo): array
{
    $ext = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
    if (in_array($ext, ['xlsx', 'xlsm'], true)) {
        return adminImportXlsxLeerArchivo($rutaTmp);
    }
    if (in_array($ext, ['csv', 'txt'], true)) {
        return adminImportCsvLeerArchivo($rutaTmp);
    }

    return ['ok' => false, 'error' => 'Formato no válido. Usa .xlsx o .csv'];
}

/**
 * @return array{id:int,codigo:string,titulo:string,ciudad:string,barrio:string,precio:string,area:float}|null
 */
function adminBuscarPropiedadSimilar(mysqli $conn, array $d, ?int $excludeId = null): ?array
{
    $ciudad = trim((string) ($d['ciudad'] ?? ''));
    $barrio = trim((string) ($d['barrio'] ?? ''));
    $tipo = (string) ($d['tipo'] ?? '');
    $categoria = (string) ($d['categoria'] ?? '');
    $area = (float) ($d['area_total_m2'] ?? $d['area_m2'] ?? 0);
    $precioDigits = precioExtraerDigitos($d['precio'] ?? $d['precio_digits'] ?? '');

    if ($ciudad === '' || $area <= 0 || $precioDigits === '' || $tipo === '' || $categoria === '') {
        return null;
    }

    $areaMin = $area * 0.9;
    $areaMax = $area * 1.1;
    $precioNum = (float) $precioDigits;
    $precioMin = $precioNum * 0.95;
    $precioMax = $precioNum * 1.05;

    $sql = 'SELECT id, codigo, titulo, ciudad, barrio, tipo, categoria, precio,
            COALESCE(area_total_m2, area_m2, 0) AS area_ref
            FROM propiedades
            WHERE LOWER(TRIM(ciudad)) = LOWER(?)
            AND LOWER(TRIM(COALESCE(barrio, ""))) = LOWER(?)
            AND tipo = ?
            AND categoria = ?
            AND COALESCE(area_total_m2, area_m2, 0) BETWEEN ? AND ?
            AND CAST(precio AS DECIMAL(20,0)) BETWEEN ? AND ?';

    if ($excludeId !== null) {
        $sql .= ' AND id <> ?';
    }
    $sql .= ' LIMIT 1';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }

    if ($excludeId !== null) {
        $stmt->bind_param(
            'ssssddddi',
            $ciudad,
            $barrio,
            $tipo,
            $categoria,
            $areaMin,
            $areaMax,
            $precioMin,
            $precioMax,
            $excludeId
        );
    } else {
        $stmt->bind_param(
            'ssssdddd',
            $ciudad,
            $barrio,
            $tipo,
            $categoria,
            $areaMin,
            $areaMax,
            $precioMin,
            $precioMax
        );
    }

    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function adminParseBoolCsv(?string $valor): int
{
    $v = strtolower(trim((string) $valor));

    return in_array($v, ['1', 'si', 'sí', 'yes', 'true', 'activo', 'activa'], true) ? 1 : 0;
}

function adminParseEnteroCsv(?string $valor): int
{
    $v = trim((string) $valor);
    if ($v === '') {
        return 0;
    }

    return max(0, (int) $v);
}

function adminParseAreaCsv(?string $valor): ?float
{
    $v = trim((string) $valor);
    if ($v === '' || !is_numeric(str_replace(',', '.', $v))) {
        return null;
    }
    $n = (float) str_replace(',', '.', $v);

    return $n > 0 ? $n : null;
}

function adminNormalizarTipoCsv(string $tipo): string
{
    $tipo = strtolower(trim($tipo));
    $map = [
        'venta' => 'venta',
        'arriendo' => 'arriendo',
        'alquiler' => 'arriendo',
        'renta' => 'arriendo',
    ];

    return $map[$tipo] ?? $tipo;
}

function adminNormalizarCategoriaCsv(string $categoria): string
{
    $categoria = trim($categoria);
    if ($categoria === '') {
        return '';
    }

    $labelMap = [
        'edificio de oficinas' => 'edificio_oficina',
        'edificio de apartamentos' => 'edificio_apartamentos',
        'local comercial' => 'local_comercial',
        'casa lote' => 'casa_lote',
        'apartaestudio' => 'apartaestudio',
    ];
    $lower = mb_strtolower($categoria);
    if (isset($labelMap[$lower])) {
        return $labelMap[$lower];
    }

    $slug = strtolower(str_replace([' ', '-'], '_', $categoria));
    $slug = categoriaNormalizar($slug);

    if (categoriaEsValida($slug)) {
        return $slug;
    }

    foreach (categorias() as $key => $label) {
        if (strcasecmp($key, $categoria) === 0 || strcasecmp($label, $categoria) === 0) {
            return $key;
        }
    }

    return $slug;
}

/** @return array{ok:bool,error?:string,delimiter?:string,rows?:list<array<string,string>>} */
function adminImportCsvLeerArchivo(string $rutaTmp): array
{
    $contenido = file_get_contents($rutaTmp);
    if ($contenido === false) {
        return ['ok' => false, 'error' => 'No se pudo leer el archivo.'];
    }

    if (str_starts_with($contenido, "\xEF\xBB\xBF")) {
        $contenido = substr($contenido, 3);
    }

    $lineas = preg_split('/\R/u', $contenido) ?: [];
    $lineas = array_values(array_filter($lineas, static fn ($l) => trim($l) !== ''));
    if ($lineas === []) {
        return ['ok' => false, 'error' => 'El archivo CSV está vacío.'];
    }

    $primera = $lineas[0];
    $delimiter = substr_count($primera, ';') >= substr_count($primera, ',') ? ';' : ',';
    $columnasEsperadas = adminImportCsvColumnas();

    $handle = fopen('php://temp', 'r+');
    if ($handle === false) {
        return ['ok' => false, 'error' => 'Error interno al procesar CSV.'];
    }
    fwrite($handle, $contenido);
    rewind($handle);

    $header = fgetcsv($handle, 0, $delimiter);
    if (!$header) {
        fclose($handle);

        return ['ok' => false, 'error' => 'No se encontró la fila de encabezados.'];
    }

    $header = array_map(static fn ($h) => strtolower(trim(str_replace('*', '', (string) $h))), $header);
    $columnasEsperadas = adminImportColumnas();
    foreach ($columnasEsperadas as $col) {
        if (!in_array($col, $header, true)) {
            fclose($handle);

            return ['ok' => false, 'error' => 'Falta la columna obligatoria: ' . $col];
        }
    }

    $rows = [];
    $numFila = 1;
    while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
        $numFila++;
        if ($data === [null] || $data === false) {
            continue;
        }
        $allEmpty = true;
        foreach ($data as $cell) {
            if (trim((string) $cell) !== '') {
                $allEmpty = false;
                break;
            }
        }
        if ($allEmpty) {
            continue;
        }

        $assoc = [];
        foreach ($header as $i => $name) {
            $assoc[$name] = trim((string) ($data[$i] ?? ''));
        }
        $assoc['_fila'] = (string) $numFila;
        $rows[] = $assoc;
    }
    fclose($handle);

    if ($rows === []) {
        return ['ok' => false, 'error' => 'No hay filas de datos (solo encabezados o fila de ejemplo).'];
    }

    return ['ok' => true, 'delimiter' => $delimiter, 'rows' => $rows];
}

/**
 * @param array<string, string> $row
 * @return array{ok:bool,data?:array<string,mixed>,errors?:list<string>}
 */
function adminImportCsvValidarFila(array $row): array
{
    $errors = [];
    $titulo = trim($row['titulo'] ?? '');
    if ($titulo === '') {
        $errors[] = 'Título obligatorio.';
    } elseif (mb_strlen($titulo) < 10) {
        $errors[] = 'Título: mínimo 10 caracteres.';
    }

    $precioDigits = precioExtraerDigitos($row['precio'] ?? '');
    if ($precioDigits === '' || (int) $precioDigits <= 0) {
        $errors[] = 'Precio inválido (debe ser mayor a 0).';
    }

    $tipo = adminNormalizarTipoCsv((string) ($row['tipo'] ?? ''));
    if (!isset(operaciones()[$tipo])) {
        $errors[] = 'Tipo debe ser venta o arriendo.';
    }

    $categoria = adminNormalizarCategoriaCsv((string) ($row['categoria'] ?? ''));
    if (!categoriaEsValida($categoria)) {
        $errors[] = 'Categoría no válida.';
    }

    $ciudad = trim($row['ciudad'] ?? '');
    if ($ciudad === '') {
        $errors[] = 'Ciudad obligatoria.';
    }

    $unidadArea = adminNormalizarUnidadArea((string) ($row['unidad_area'] ?? 'metros'));
    $areaRaw = adminParseAreaCsv($row['area_total'] ?? $row['area_total_m2'] ?? null);
    $areaTotal = adminConvertirAreaAM2($areaRaw, $unidadArea);
    if ($areaTotal === null) {
        $errors[] = 'Área total obligatoria y mayor a 0.';
    }

    $estrato = adminParseEnteroCsv($row['estrato'] ?? '');
    if ($estrato !== 0 && ($estrato < 1 || $estrato > 6)) {
        $errors[] = 'Estrato debe estar entre 1 y 6 (o vacío).';
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    $areaConstrRaw = adminParseAreaCsv($row['area_construida'] ?? $row['area_construida_m2'] ?? null);
    $areaConstruida = adminConvertirAreaAM2($areaConstrRaw, $unidadArea);
    $cityCoords = mapaCoordenadasCiudad($ciudad);

    return [
        'ok' => true,
        'data' => [
            'titulo' => $titulo,
            'descripcion' => trim($row['descripcion'] ?? ''),
            'precio' => $precioDigits,
            'precio_digits' => $precioDigits,
            'moneda' => monedaValida((string) ($row['moneda'] ?? 'COP')),
            'tipo' => $tipo,
            'categoria' => $categoria,
            'ciudad' => $ciudad,
            'barrio' => trim($row['barrio'] ?? ''),
            'area_total_m2' => $areaTotal,
            'area_construida_m2' => $areaConstruida,
            'area_m2' => $areaTotal,
            'habitaciones' => adminParseEnteroCsv($row['habitaciones'] ?? ''),
            'banos' => adminParseEnteroCsv($row['banos'] ?? ''),
            'parqueadero' => adminParseParqueaderoCsv($row['parqueadero'] ?? ''),
            'estrato' => $estrato,
            'whatsapp' => preg_replace('/\D+/', '', (string) ($row['whatsapp'] ?? '')),
            'activo' => adminParseBoolCsv($row['activo'] ?? '1'),
            'destacada' => adminParseBoolCsv($row['destacada'] ?? '0'),
            'lat' => $cityCoords['lat'],
            'lng' => $cityCoords['lng'],
        ],
    ];
}

/**
 * @param list<array<string,mixed>> $filasValidas
 * @return array{ok:bool,creadas:list<array{id:int,codigo:string,titulo:string}>,errores:list<string>}
 */
function adminImportCsvGuardarFilas(mysqli $conn, array $filasValidas): array
{
    $creadas = [];
    $errores = [];

    foreach ($filasValidas as $i => $d) {
        $d['codigo'] = adminGenerarCodigoPropiedad($conn);
        $newId = adminGuardarPropiedad($conn, $d);
        if ($newId === false) {
            $errores[] = 'Fila ' . ($i + 1) . ': no se pudo guardar en la base de datos.';
            continue;
        }
        adminCrearCarpetaPropiedad($conn, $newId);
        $prop = adminObtenerPropiedad($conn, $newId);
        $creadas[] = [
            'id' => $newId,
            'codigo' => (string) ($prop['codigo'] ?? $d['codigo']),
            'titulo' => (string) ($prop['titulo'] ?? $d['titulo']),
        ];
    }

    return ['ok' => $creadas !== [], 'creadas' => $creadas, 'errores' => $errores];
}
