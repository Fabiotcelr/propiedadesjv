<?php

declare(strict_types=1);

require_once __DIR__ . '/mapa.php';

const GEOGRAFIA_JSON_URL = 'https://raw.githubusercontent.com/marcovega/colombia-json/master/colombia.json';

function geografiaEnsureTables(mysqli $conn): bool
{
    $queries = [
        'CREATE TABLE IF NOT EXISTS departamentos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            UNIQUE KEY uq_departamento_nombre (nombre)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS ciudades (
            id INT AUTO_INCREMENT PRIMARY KEY,
            departamento_id INT NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            lat DECIMAL(10,8) NULL,
            lng DECIMAL(11,8) NULL,
            UNIQUE KEY uq_ciudad_dept (departamento_id, nombre),
            KEY idx_ciudades_dept (departamento_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS barrios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ciudad_id INT NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            lat DECIMAL(10,8) NULL,
            lng DECIMAL(11,8) NULL,
            UNIQUE KEY uq_barrio_ciudad (ciudad_id, nombre),
            KEY idx_barrios_ciudad (ciudad_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS logs_geografia (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            departamentos_nuevos INT DEFAULT 0,
            ciudades_nuevas INT DEFAULT 0,
            barrios_nuevos INT DEFAULT 0,
            resultado VARCHAR(200)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    ];

    foreach ($queries as $sql) {
        if (!$conn->query($sql)) {
            return false;
        }
    }

    geografiaEnsureColumn($conn, 'barrios', 'lat', 'DECIMAL(10,8) NULL');
    geografiaEnsureColumn($conn, 'barrios', 'lng', 'DECIMAL(11,8) NULL');
    geografiaEnsureColumn($conn, 'logs_geografia', 'barrios_nuevos', 'INT DEFAULT 0');

    return true;
}

function geografiaEnsureColumn(mysqli $conn, string $table, string $column, string $definition): void
{
    $table = preg_replace('/[^a-z_]/', '', $table);
    $column = preg_replace('/[^a-z_]/', '', $column);
    $res = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    if ($res && $res->num_rows === 0) {
        $conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }
}

function geografiaHasData(mysqli $conn): bool
{
    try {
        geografiaEnsureTables($conn);
        $res = $conn->query('SELECT COUNT(*) AS c FROM departamentos');
        if (!$res) {
            return false;
        }

        return (int) ($res->fetch_assoc()['c'] ?? 0) > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/** @return array{departamentos:int,ciudades:int,barrios:int} */
function geografiaConteos(mysqli $conn): array
{
    $out = ['departamentos' => 0, 'ciudades' => 0, 'barrios' => 0];
    foreach (['departamentos', 'ciudades', 'barrios'] as $tabla) {
        $res = @$conn->query("SELECT COUNT(*) AS c FROM {$tabla}");
        if ($res) {
            $out[$tabla] = (int) ($res->fetch_assoc()['c'] ?? 0);
        }
    }

    return $out;
}

/** @return array<string, float>|null */
function geografiaCoordsCiudadNombre(string $nombre): ?array
{
    $coords = mapaCoordenadasCiudad($nombre);
    if ($coords['lat'] === MAPA_COLOMBIA_LAT && $coords['lng'] === MAPA_COLOMBIA_LNG) {
        $known = mapaCiudadesCoordenadas();
        $key = mb_strtolower(trim($nombre));
        foreach ($known as $city => $pair) {
            if (mb_strtolower($city) === $key || str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower($city)) === str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $key)) {
                return ['lat' => (float) $pair[0], 'lng' => (float) $pair[1]];
            }
        }

        return null;
    }

    return ['lat' => (float) $coords['lat'], 'lng' => (float) $coords['lng']];
}

function geografiaDepartamentoId(mysqli $conn, string $nombre): ?int
{
    $stmt = $conn->prepare('SELECT id FROM departamentos WHERE nombre = ? LIMIT 1');
    $stmt->bind_param('s', $nombre);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ? (int) $row['id'] : null;
}

function geografiaInsertDepartamento(mysqli $conn, string $nombre): int
{
    $existente = geografiaDepartamentoId($conn, $nombre);
    if ($existente !== null) {
        return $existente;
    }

    $stmt = $conn->prepare('INSERT INTO departamentos (nombre) VALUES (?)');
    $stmt->bind_param('s', $nombre);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();

    return $id;
}

/** @return array{id:int,nuevo:bool} */
function geografiaInsertCiudad(mysqli $conn, int $departamentoId, string $nombre): array
{
    $stmt = $conn->prepare('SELECT id, lat, lng FROM ciudades WHERE departamento_id = ? AND nombre = ? LIMIT 1');
    $stmt->bind_param('is', $departamentoId, $nombre);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        return ['id' => (int) $row['id'], 'nuevo' => false];
    }

    $coords = geografiaCoordsCiudadNombre($nombre);
    if ($coords === null) {
        $stmt = $conn->prepare('INSERT INTO ciudades (departamento_id, nombre, lat, lng) VALUES (?, ?, NULL, NULL)');
        $stmt->bind_param('is', $departamentoId, $nombre);
    } else {
        $lat = $coords['lat'];
        $lng = $coords['lng'];
        $stmt = $conn->prepare('INSERT INTO ciudades (departamento_id, nombre, lat, lng) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isdd', $departamentoId, $nombre, $lat, $lng);
    }
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();

    return ['id' => $id, 'nuevo' => true];
}

/** @return array{id:int,nuevo:bool} */
function geografiaInsertBarrio(mysqli $conn, int $ciudadId, string $nombre, ?float $lat = null, ?float $lng = null): array
{
    $stmt = $conn->prepare('SELECT id FROM barrios WHERE ciudad_id = ? AND nombre = ? LIMIT 1');
    $stmt->bind_param('is', $ciudadId, $nombre);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        return ['id' => (int) $row['id'], 'nuevo' => false];
    }

    if ($lat === null || $lng === null) {
        $stmt = $conn->prepare('INSERT INTO barrios (ciudad_id, nombre, lat, lng) VALUES (?, ?, NULL, NULL)');
        $stmt->bind_param('is', $ciudadId, $nombre);
    } else {
        $stmt = $conn->prepare('INSERT INTO barrios (ciudad_id, nombre, lat, lng) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('isdd', $ciudadId, $nombre, $lat, $lng);
    }
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();

    return ['id' => $id, 'nuevo' => true];
}

/**
 * @param list<array{id?:int,departamento:string,ciudades:list<string>}> $data
 * @return array{ok:bool,departamentos_nuevos:int,ciudades_nuevas:int,barrios_nuevos:int,resultado:string,message:string}
 */
function geografiaImportFromData(mysqli $conn, array $data, bool $seedBarrios = true): array
{
    geografiaEnsureTables($conn);

    $deptAntes = geografiaConteos($conn)['departamentos'];
    $ciudadesAntes = geografiaConteos($conn)['ciudades'];
    $barriosAntes = geografiaConteos($conn)['barrios'];

    $ciudadesNuevas = 0;
    $barriosNuevos = 0;
    $ciudadIdPorNombre = [];

    foreach ($data as $dep) {
        $depNombre = trim((string) ($dep['departamento'] ?? ''));
        if ($depNombre === '') {
            continue;
        }

        $depId = geografiaInsertDepartamento($conn, $depNombre);
        foreach ($dep['ciudades'] ?? [] as $ciudadNombre) {
            $ciudadNombre = trim((string) $ciudadNombre);
            if ($ciudadNombre === '') {
                continue;
            }
            $ins = geografiaInsertCiudad($conn, $depId, $ciudadNombre);
            $ciudadIdPorNombre[mb_strtolower($ciudadNombre)] = $ins['id'];
            if ($ins['nuevo']) {
                $ciudadesNuevas++;
            }
        }
    }

    if ($seedBarrios && is_file(__DIR__ . '/../data/barrios.php')) {
        require_once __DIR__ . '/../data/barrios.php';
        foreach (barriosPorCiudad() as $ciudadNombre => $barrios) {
            $ciudadId = geografiaCiudadIdPorNombre($conn, $ciudadNombre);
            if ($ciudadId === null) {
                continue;
            }
            $cityCoords = geografiaCoordsCiudadNombre($ciudadNombre);
            foreach ($barrios as $barrioNombre) {
                $barrioNombre = trim((string) $barrioNombre);
                if ($barrioNombre === '') {
                    continue;
                }
                $ins = geografiaInsertBarrio(
                    $conn,
                    $ciudadId,
                    $barrioNombre,
                    $cityCoords['lat'] ?? null,
                    $cityCoords['lng'] ?? null
                );
                if ($ins['nuevo']) {
                    $barriosNuevos++;
                }
            }
        }
    }

    $deptDespues = geografiaConteos($conn)['departamentos'];
    $departamentosNuevos = max(0, $deptDespues - $deptAntes);

    $resultado = sprintf(
        '%d dept. nuevos, %d ciudades nuevas, %d barrios nuevos',
        $departamentosNuevos,
        $ciudadesNuevas,
        $barriosNuevos
    );

    $message = sprintf(
        'Importación completada: %d departamentos, %d ciudades y %d barrios en total. Nuevos: %s.',
        $deptDespues,
        geografiaConteos($conn)['ciudades'],
        geografiaConteos($conn)['barrios'],
        $resultado
    );

    return [
        'ok' => true,
        'departamentos_nuevos' => $departamentosNuevos,
        'ciudades_nuevas' => $ciudadesNuevas,
        'barrios_nuevos' => $barriosNuevos,
        'resultado' => $resultado,
        'message' => $message,
    ];
}

/** @return array{ok:bool,departamentos_nuevos:int,ciudades_nuevas:int,barrios_nuevos:int,resultado:string,message:string,error?:string} */
function geografiaImportFromFile(mysqli $conn, string $path, bool $seedBarrios = true): array
{
    if (!is_readable($path)) {
        return ['ok' => false, 'error' => 'No se pudo leer el archivo JSON.', 'departamentos_nuevos' => 0, 'ciudades_nuevas' => 0, 'barrios_nuevos' => 0, 'resultado' => '', 'message' => ''];
    }

    $decoded = json_decode((string) file_get_contents($path), true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'error' => 'JSON inválido.', 'departamentos_nuevos' => 0, 'ciudades_nuevas' => 0, 'barrios_nuevos' => 0, 'resultado' => '', 'message' => ''];
    }

    return geografiaImportFromData($conn, $decoded, $seedBarrios);
}

function geografiaRegistrarLog(mysqli $conn, array $stats): void
{
    $stmt = $conn->prepare(
        'INSERT INTO logs_geografia (departamentos_nuevos, ciudades_nuevas, barrios_nuevos, resultado)
         VALUES (?, ?, ?, ?)'
    );
    $dept = (int) ($stats['departamentos_nuevos'] ?? 0);
    $ciud = (int) ($stats['ciudades_nuevas'] ?? 0);
    $bar = (int) ($stats['barrios_nuevos'] ?? 0);
    $res = (string) ($stats['resultado'] ?? '');
    $stmt->bind_param('iiis', $dept, $ciud, $bar, $res);
    $stmt->execute();
    $stmt->close();
}

/** @return array{fecha:string,departamentos_nuevos:int,ciudades_nuevas:int,barrios_nuevos:int,resultado:string}|null */
function geografiaUltimoLog(mysqli $conn): ?array
{
    try {
        geografiaEnsureTables($conn);
        $res = $conn->query('SELECT * FROM logs_geografia ORDER BY fecha DESC, id DESC LIMIT 1');
        if (!$res) {
            return null;
        }
        $row = $res->fetch_assoc();

        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/** @return array{ok:bool,departamentos_nuevos:int,ciudades_nuevas:int,barrios_nuevos:int,resultado:string,message:string,error?:string} */
function geografiaActualizarDesdeRemoto(mysqli $conn, bool $guardarJsonLocal = true): array
{
    geografiaEnsureTables($conn);

    $context = stream_context_create([
        'http' => ['timeout' => 30, 'user_agent' => 'InmobiliariaJV-Geografia/1.0'],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);

    $json = @file_get_contents(GEOGRAFIA_JSON_URL, false, $context);
    if ($json === false) {
        return [
            'ok' => false,
            'error' => 'No se pudo descargar el JSON remoto.',
            'departamentos_nuevos' => 0,
            'ciudades_nuevas' => 0,
            'barrios_nuevos' => 0,
            'resultado' => '',
            'message' => '',
        ];
    }

    if ($guardarJsonLocal) {
        $localPath = __DIR__ . '/../data/colombia.json';
        @file_put_contents($localPath, $json);
    }

    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return [
            'ok' => false,
            'error' => 'JSON remoto inválido.',
            'departamentos_nuevos' => 0,
            'ciudades_nuevas' => 0,
            'barrios_nuevos' => 0,
            'resultado' => '',
            'message' => '',
        ];
    }

    $stats = geografiaImportFromData($conn, $decoded, true);
    if ($stats['ok']) {
        geografiaRegistrarLog($conn, $stats);
    }

    return $stats;
}

/** @return list<array{id:int,nombre:string}> */
function geografiaListarDepartamentos(mysqli $conn): array
{
    $items = [];
    $res = $conn->query('SELECT id, nombre FROM departamentos ORDER BY nombre ASC');
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $items[] = ['id' => (int) $row['id'], 'nombre' => (string) $row['nombre']];
        }
    }

    return $items;
}

/** @return list<array{id:int,nombre:string,lat:?float,lng:?float}> */
function geografiaListarCiudades(mysqli $conn, int $departamentoId): array
{
    $items = [];
    $stmt = $conn->prepare('SELECT id, nombre, lat, lng FROM ciudades WHERE departamento_id = ? ORDER BY nombre ASC');
    $stmt->bind_param('i', $departamentoId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $items[] = [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'lat' => $row['lat'] !== null ? (float) $row['lat'] : null,
            'lng' => $row['lng'] !== null ? (float) $row['lng'] : null,
        ];
    }
    $stmt->close();

    return $items;
}

/** @return list<array{id:int,nombre:string,lat:?float,lng:?float}> */
function geografiaListarBarrios(mysqli $conn, int $ciudadId): array
{
    $items = [];
    $stmt = $conn->prepare('SELECT id, nombre, lat, lng FROM barrios WHERE ciudad_id = ? ORDER BY nombre ASC');
    $stmt->bind_param('i', $ciudadId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $items[] = [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'lat' => $row['lat'] !== null ? (float) $row['lat'] : null,
            'lng' => $row['lng'] !== null ? (float) $row['lng'] : null,
        ];
    }
    $stmt->close();

    return $items;
}

function geografiaCiudadIdPorNombre(mysqli $conn, string $nombre): ?int
{
    $stmt = $conn->prepare('SELECT id FROM ciudades WHERE nombre = ? LIMIT 1');
    $stmt->bind_param('s', $nombre);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ? (int) $row['id'] : null;
}

/** @return array{departamento_id:?int,ciudad_id:?int,barrio_id:?int} */
function geografiaResolverUbicacion(mysqli $conn, string $ciudad, string $barrio = ''): array
{
    $out = ['departamento_id' => null, 'ciudad_id' => null, 'barrio_id' => null];
    $ciudad = trim($ciudad);
    if ($ciudad === '') {
        return $out;
    }

    $stmt = $conn->prepare(
        'SELECT c.id AS ciudad_id, c.departamento_id
         FROM ciudades c WHERE c.nombre = ? LIMIT 1'
    );
    $stmt->bind_param('s', $ciudad);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        return $out;
    }

    $out['ciudad_id'] = (int) $row['ciudad_id'];
    $out['departamento_id'] = (int) $row['departamento_id'];

    $barrio = trim($barrio);
    if ($barrio !== '') {
        $stmt = $conn->prepare('SELECT id FROM barrios WHERE ciudad_id = ? AND nombre = ? LIMIT 1');
        $stmt->bind_param('is', $out['ciudad_id'], $barrio);
        $stmt->execute();
        $b = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($b) {
            $out['barrio_id'] = (int) $b['id'];
        }
    }

    return $out;
}

/** @return array{id:int,nombre:string,lat:?float,lng:?float}|null */
function geografiaObtenerCiudad(mysqli $conn, int $ciudadId): ?array
{
    $stmt = $conn->prepare('SELECT id, nombre, lat, lng FROM ciudades WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $ciudadId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return null;
    }

    $lat = $row['lat'] !== null ? (float) $row['lat'] : null;
    $lng = $row['lng'] !== null ? (float) $row['lng'] : null;
    if ($lat === null || $lng === null) {
        $coords = geografiaCoordsCiudadNombre((string) $row['nombre']);
        if ($coords) {
            $lat = $coords['lat'];
            $lng = $coords['lng'];
        }
    }

    return [
        'id' => (int) $row['id'],
        'nombre' => (string) $row['nombre'],
        'lat' => $lat,
        'lng' => $lng,
    ];
}

/** @return array{id:int,nombre:string,lat:?float,lng:?float}|null */
function geografiaObtenerBarrio(mysqli $conn, int $barrioId): ?array
{
    $stmt = $conn->prepare('SELECT id, nombre, lat, lng FROM barrios WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $barrioId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ? [
        'id' => (int) $row['id'],
        'nombre' => (string) $row['nombre'],
        'lat' => $row['lat'] !== null ? (float) $row['lat'] : null,
        'lng' => $row['lng'] !== null ? (float) $row['lng'] : null,
    ] : null;
}

function geografiaEnqueueAdminAssets(): void
{
    $GLOBALS['admin_geografia'] = true;
}

/**
 * Formulario admin: departamento → ciudad → barrio (BD).
 *
 * @param array<string,mixed> $d
 */
function renderGeografiaAdminUbicacion(mysqli $conn, array $d, array $fieldErrors = []): void
{
    geografiaEnqueueAdminAssets();
    geografiaEnsureTables($conn);

    $ciudad = trim((string) ($d['ciudad'] ?? ''));
    $barrio = trim((string) ($d['barrio'] ?? ''));
    $resolved = geografiaResolverUbicacion($conn, $ciudad, $barrio);
    $departamentoId = $resolved['departamento_id'];
    $ciudadId = $resolved['ciudad_id'];
    $barrioId = $resolved['barrio_id'];

    if ($departamentoId === null && $ciudad !== '' && is_file(__DIR__ . '/../data/colombia.php')) {
        require_once __DIR__ . '/../data/colombia.php';
        $depNombre = colombiaDepartamentoDeCiudad($ciudad);
        if ($depNombre !== '') {
            $departamentoId = geografiaDepartamentoId($conn, $depNombre);
        }
    }

    $deptos = geografiaListarDepartamentos($conn);
    $inv = static fn (string $f): string => isset($fieldErrors[$f]) ? ' is-invalid' : '';
    ?>
    <div class="geografia-admin js-geografia-admin" data-ciudad-id="<?= (int) ($ciudadId ?? 0) ?>" data-barrio-id="<?= (int) ($barrioId ?? 0) ?>">
        <div class="form-field<?= $inv('departamento') ?>">
            <label for="admin-departamento">Departamento *</label>
            <select id="admin-departamento" name="departamento_id" required data-geografia="departamento">
                <option value="">Seleccione departamento</option>
                <?php foreach ($deptos as $dep): ?>
                    <option value="<?= (int) $dep['id'] ?>"<?= $departamentoId === (int) $dep['id'] ? ' selected' : '' ?>><?= e($dep['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field<?= $inv('ciudad') ?>">
            <label for="admin-ciudad">Ciudad / municipio *</label>
            <select id="admin-ciudad" name="ciudad" required data-geografia="ciudad" data-validate-field="ciudad"<?= $departamentoId ? '' : ' disabled' ?>>
                <option value="">Seleccione municipio</option>
                <?php if ($ciudadId && $ciudad !== ''): ?>
                    <option value="<?= e($ciudad) ?>" data-ciudad-id="<?= (int) $ciudadId ?>" selected><?= e($ciudad) ?></option>
                <?php endif; ?>
            </select>
            <?php adminRenderFieldError($fieldErrors, 'ciudad'); ?>
        </div>
        <div class="form-field form-field--barrio<?= $inv('barrio') ?>">
            <label for="barrio">Barrio / localidad</label>
            <select id="barrio" name="barrio" data-geografia="barrio"<?= $ciudadId ? '' : ' disabled' ?>>
                <option value="">Seleccione barrio (opcional)</option>
                <?php if ($barrio !== ''): ?>
                    <option value="<?= e($barrio) ?>" data-barrio-id="<?= (int) ($barrioId ?? 0) ?>" selected><?= e($barrio) ?></option>
                <?php endif; ?>
            </select>
            <p class="admin-hint">Lista según la ciudad. Puedes dejarlo vacío o elegir «Otro» para escribir.</p>
            <input type="text" id="barrio-otro" name="barrio_otro" class="barrio-otro-input" placeholder="Escribir barrio…" value="<?= e($barrioId ? '' : $barrio) ?>" hidden>
        </div>
    </div>
    <?php
}

function geografiaAdminFooterScripts(): void
{
    if (empty($GLOBALS['admin_geografia'])) {
        return;
    }
    echo '<script src="../assets/js/admin-geografia.js" defer></script>' . "\n";
}
