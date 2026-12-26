<?php

declare(strict_types=1);

/**
 * Autentica contra la tabla `usuarios`.
 * La contraseña debe estar guardada con password_hash() (bcrypt).
 *
 * @return array{id:int,nombre:string,email:string,rol:string,acceso_panel:int}|null
 */
function autenticar_usuario(mysqli $conn, string $email, string $password): ?array
{
    asegurarColumnaTelefonoUsuarios($conn);
    $stmt = $conn->prepare(
        'SELECT id, nombre, email, telefono, password, rol, acceso_panel FROM usuarios WHERE email = ? LIMIT 1'
    );
    if ($stmt === false) {
        $stmt = $conn->prepare(
            'SELECT id, nombre, email, password, rol, acceso_panel FROM usuarios WHERE email = ? LIMIT 1'
        );
    }

    if ($stmt === false) {
        throw new RuntimeException($conn->error);
    }

    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Con correo inexistente se verifica igual un hash, para no revelar por tiempo qué cuentas existen.
    $hash = $user['password'] ?? '$2y$10$DYfTzs.qyqEiKp/JGuvKX.w6ZNzO.lIkujnB9i3RFsuxKr1ITbMLe';
    if (!password_verify($password, (string) $hash) || !$user) {
        return null;
    }

    $user['password_huella'] = hash('sha256', (string) $user['password']);
    unset($user['password']);

    if (!isset($user['rol'])) {
        $user['rol'] = 'admin';
    }
    if (!isset($user['acceso_panel'])) {
        $user['acceso_panel'] = ($user['rol'] === 'admin') ? 1 : 0;
    }

    $user['acceso_panel'] = (int) $user['acceso_panel'];

    return $user;
}

/** ¿Puede iniciar sesión en /admin? */
function usuarioPuedeAccederPanel(array $user): bool
{
    $rol = (string) ($user['rol'] ?? 'usuario');

    if ($rol === 'admin') {
        return true;
    }

    if ($rol === 'usuario') {
        return false;
    }

    return $rol === 'agente' && (int) ($user['acceso_panel'] ?? 0) === 1;
}

/** Permite el valor `usuario` en la columna rol. */
function asegurarRolUsuarioColumna(mysqli $conn): void
{
    static $hecho = false;
    if ($hecho) {
        return;
    }
    $hecho = true;
    try {
        $res = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'rol'");
        $col = $res ? $res->fetch_assoc() : null;
        if (!$col) {
            return;
        }
        $type = strtolower((string) ($col['Type'] ?? ''));
        if (str_contains($type, 'enum') && !str_contains($type, "'usuario'")) {
            $conn->query("ALTER TABLE usuarios MODIFY rol VARCHAR(20) NOT NULL DEFAULT 'usuario'");
        }
    } catch (Throwable $e) {
    }
}

function asegurarColumnaTelefonoUsuarios(mysqli $conn): void
{
    static $hecho = false;
    if ($hecho) {
        return;
    }
    $hecho = true;
    try {
        $res = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'telefono'");
        if ($res && $res->num_rows === 0) {
            $conn->query("ALTER TABLE usuarios ADD COLUMN telefono VARCHAR(30) NULL AFTER email");
        }
    } catch (Throwable $e) {
    }
}

function normalizarTelefonoUsuario(string $telefono): string
{
    $limpio = preg_replace('/[^\d+]/', '', trim($telefono));

    return is_string($limpio) ? $limpio : '';
}

function usuarioEmailExiste(mysqli $conn, string $email): bool
{
    $stmt = $conn->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
    if ($stmt === false) {
        return false;
    }
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return (bool) $row;
}

/**
 * Registro público: siempre rol usuario, sin acceso al panel.
 *
 * @return array{ok:bool,id?:int,error?:string}
 */
function registrarUsuarioPublico(mysqli $conn, string $nombre, string $email, string $password, string $telefono = ''): array
{
    $nombre = trim($nombre);
    $email = trim($email);
    $telefono = normalizarTelefonoUsuario($telefono);

    if ($nombre === '' || strlen($nombre) < 2) {
        return ['ok' => false, 'error' => 'Indica tu nombre o nombre y apellido.'];
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Indica un correo válido.'];
    }
    $digitos = preg_replace('/\D/', '', $telefono) ?? '';
    if ($telefono === '' || strlen($digitos) < 7) {
        return ['ok' => false, 'error' => 'Indica un número telefónico válido.'];
    }
    if (($errorPassword = seguridadErrorPassword($password, $email)) !== null) {
        return ['ok' => false, 'error' => $errorPassword];
    }
    if (usuarioEmailExiste($conn, $email)) {
        return ['ok' => false, 'error' => 'Ese correo ya está registrado.'];
    }

    asegurarRolUsuarioColumna($conn);
    asegurarColumnaTelefonoUsuarios($conn);
    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $conn->prepare(
            'INSERT INTO usuarios (nombre, email, telefono, rol, acceso_panel, password) VALUES (?, ?, ?, ?, 0, ?)'
        );
        if ($stmt === false) {
            return ['ok' => false, 'error' => 'No se pudo registrar. ¿Ejecutaste las migraciones SQL?'];
        }
        $rol = 'usuario';
        $stmt->bind_param('sssss', $nombre, $email, $telefono, $rol, $hash);
        $ok = $stmt->execute();
        $id = (int) $conn->insert_id;
        $stmt->close();

        if ($ok && $id > 0) {
            return ['ok' => true, 'id' => $id, 'telefono' => $telefono];
        }

        return ['ok' => false, 'error' => 'No se pudo completar el registro.'];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Error al registrar. Verifica la tabla usuarios.'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function cambiarPasswordUsuario(mysqli $conn, int $userId, string $actual, string $nueva, string $confirmar): array
{
    if ($nueva !== $confirmar) {
        return ['ok' => false, 'error' => 'La nueva contraseña y la confirmación no coinciden.'];
    }

    $stmt = $conn->prepare('SELECT password, email FROM usuarios WHERE id = ? LIMIT 1');
    if ($stmt === false) {
        return ['ok' => false, 'error' => 'No se pudo verificar la contraseña actual.'];
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (($errorPassword = seguridadErrorPassword($nueva, (string) ($row['email'] ?? ''))) !== null) {
        return ['ok' => false, 'error' => $errorPassword];
    }
    $clave = 'password|' . $userId;
    if (seguridadLimiteSuperado($conn, $clave, LOGIN_MAX_CUENTA, LOGIN_VENTANA)) {
        return ['ok' => false, 'error' => 'Demasiados intentos. Espera 15 minutos.'];
    }
    if (!$row || !password_verify($actual, $row['password'])) {
        seguridadRegistrarIntento($conn, $clave);

        return ['ok' => false, 'error' => 'La contraseña actual no es correcta.'];
    }

    $hash = password_hash($nueva, PASSWORD_DEFAULT);
    $upd = $conn->prepare('UPDATE usuarios SET password = ? WHERE id = ?');
    if ($upd === false) {
        return ['ok' => false, 'error' => 'No se pudo actualizar la contraseña.'];
    }
    $upd->bind_param('si', $hash, $userId);
    $ok = $upd->execute();
    $upd->close();
    if ($ok) {
        // Mantiene esta sesión y cierra las abiertas en otros dispositivos.
        session_regenerate_id(true);
        $_SESSION['password_huella'] = hash('sha256', $hash);
    }

    return $ok ? ['ok' => true] : ['ok' => false, 'error' => 'No se pudo guardar la nueva contraseña.'];
}
