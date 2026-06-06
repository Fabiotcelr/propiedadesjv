<?php

require_once dirname(__DIR__, 2) . '/includes/mapa.php';

define('UPLOAD_PROPIEDADES', dirname(__DIR__, 2) . '/uploads/propiedades');
define('UPLOAD_PROPIEDADES_URL', 'uploads/propiedades');
define('UPLOAD_BANNERS', dirname(__DIR__, 2) . '/uploads/banners');
define('UPLOAD_BANNERS_URL', 'uploads/banners');
define('HERO_BANNER_DEFAULT', 'https://images.unsplash.com/photo-1600585154340-be6162a7a989?w=1920&q=85');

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

    try {
        $stmt = $conn->prepare(
            'INSERT INTO site_config (clave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
        );
        foreach ($pares as $clave => $valor) {
            $stmt->bind_param('ss', $clave, $valor);
            if (!$stmt->execute()) {
                $stmt->close();

                return ['ok' => false, 'error' => 'No se pudo guardar. Ejecuta database/ejecutar_site_config.php'];
            }
        }
        $stmt->close();
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Tabla site_config no existe. Ejecuta database/ejecutar_site_config.php'];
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
    $dir = UPLOAD_PROPIEDADES . '/' . $id;
    if (is_dir($dir)) {
        adminEliminarDirectorio($dir);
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
        is_dir($path) ? adminEliminarDirectorio($path) : @unlink($path);
    }
    @rmdir($dir);
}

/** @return array<string, mixed> */
function adminParsePropiedadPost(): array
{
    $coords = mapaParseLatLngPost();

    $precioDigits = precioDesdePost((string) ($_POST['precio'] ?? ''));

    return [
        'titulo' => trim($_POST['titulo'] ?? ''),
        'descripcion' => trim($_POST['descripcion'] ?? ''),
        'precio' => $precioDigits === '' ? '0' : $precioDigits,
        'precio_digits' => $precioDigits,
        'moneda' => monedaValida((string) ($_POST['moneda'] ?? 'COP')),
        'tipo' => $_POST['tipo'] ?? 'venta',
        'categoria' => categoriaNormalizar((string) ($_POST['categoria'] ?? 'apartamento')),
        'ciudad' => trim($_POST['ciudad'] ?? ''),
        'barrio' => trim($_POST['barrio'] ?? ''),
        'area_total_m2' => areaDesdePost('area_total_m2'),
        'area_construida_m2' => areaDesdePost('area_construida_m2'),
        'area_m2' => areaDesdePost('area_total_m2'),
        'habitaciones' => $_POST['habitaciones'] !== '' ? (int) $_POST['habitaciones'] : null,
        'banos' => $_POST['banos'] !== '' ? (int) $_POST['banos'] : null,
        'parqueadero' => $_POST['parqueadero'] !== '' ? (int) $_POST['parqueadero'] : null,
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
        $errors['area_total_m2'] = 'El área total (m²) es obligatoria y debe ser mayor a 0.';
    }

    if (!mapaCoordenadaValida($d['lat'] ?? null) || !mapaCoordenadaValida($d['lng'] ?? null)) {
        $errors['ubicacion'] = 'Marca la ubicación en el mapa (latitud y longitud).';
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

    $dir = UPLOAD_PROPIEDADES . '/' . $propiedadId;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return ['ok' => false, 'errores' => ['No se pudo crear la carpeta de imágenes.']];
    }

    $permitidos = ['image/jpeg', 'image/png', 'image/webp'];
    $ordenBase = adminMaxOrdenImagen($conn, $propiedadId);
    $tienePrincipal = adminTieneImagenPrincipal($conn, $propiedadId);
    $subidas = 0;

    foreach ($files['name'] as $i => $nombre) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (($files['error'][$i] ?? 0) !== UPLOAD_ERR_OK) {
            $errores[] = "Error al subir: $nombre";
            continue;
        }

        $tmp = $files['tmp_name'][$i];
        $mime = mime_content_type($tmp) ?: '';
        if (!in_array($mime, $permitidos, true)) {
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
        $rutaRel = UPLOAD_PROPIEDADES_URL . '/' . $propiedadId . '/' . $nombreArchivo;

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
    $mime = mime_content_type($file['tmp_name']) ?: ($file['type'] ?? '');
    if (!in_array($mime, $permitidos, true)) {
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
    $sql = 'SELECT id, nombre, email, rol, acceso_panel, created_at FROM usuarios ORDER BY created_at DESC';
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
