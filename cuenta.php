<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web-session.php';

sesionWebIniciar();
sesionWebVigilar();

$usuario = usuarioWebActual();
if (!$usuario) {
    header('Location: index.php?login=1');
    exit;
}

$pageTitle = 'Mi cuenta';
$navActive = 'cuenta';
$bodyClass = 'page-inner page-no-hero';
$pageDescription = 'Tu cuenta de usuario en Inmobiliaria JV.';

$email = (string) ($usuario['email'] ?? '');
$telefono = (string) ($usuario['telefono'] ?? '');
if ($email === '' || $telefono === '') {
    try {
        asegurarColumnaTelefonoUsuarios($conn);
        $stmt = $conn->prepare('SELECT email, telefono, nombre, rol FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $usuario['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $email = $email !== '' ? $email : (string) ($row['email'] ?? '');
            $telefono = $telefono !== '' ? $telefono : (string) ($row['telefono'] ?? '');
            $usuario['nombre'] = (string) ($row['nombre'] ?? $usuario['nombre']);
            $usuario['rol'] = (string) ($row['rol'] ?? $usuario['rol']);
        }
    } catch (Throwable $e) {
    }
}

$mensaje = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = cambiarPasswordUsuario(
        $conn,
        (int) $usuario['id'],
        (string) ($_POST['password_actual'] ?? ''),
        (string) ($_POST['password_nueva'] ?? ''),
        (string) ($_POST['password_confirmar'] ?? '')
    );
    if ($result['ok']) {
        $mensaje = 'Contraseña actualizada.';
    } else {
        $error = $result['error'] ?? 'No se pudo cambiar la contraseña.';
    }
}

$rolLabel = (($usuario['rol'] ?? '') === 'usuario') ? 'Usuario' : etiquetaRolPublico($usuario['rol'] ?? 'usuario');
$favoritos = [];
$totalFavoritos = 0;
$favoritosError = null;
try {
    asegurarTablaFavoritos($conn);
    $favoritos = listarPropiedadesFavoritas($conn, (int) $usuario['id']);
    $totalFavoritos = count($favoritos);
} catch (Throwable $e) {
    $favoritosError = 'No se pudo cargar favoritos. Ejecuta database/add_favoritos.sql en MySQL.';
}

$primerNombre = trim(explode(' ', (string) $usuario['nombre'])[0] ?? '');
if ($primerNombre === '') {
    $primerNombre = 'usuario';
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container account-dash">
        <header class="account-dash__head">
            <div>
                <p class="account-dash__eyebrow">Mi espacio</p>
                <h1 class="section-title">Hola, <?= e($primerNombre) ?></h1>
                <p class="account-page__hint">Guarda inmuebles, revisa tu perfil y cambia tu contraseña cuando quieras.</p>
            </div>
            <a href="propiedades.php" class="btn btn--gold">Explorar propiedades</a>
        </header>

        <div class="account-stats">
            <div class="account-stat">
                <strong id="account-fav-count"><?= (int) $totalFavoritos ?></strong>
                <span>Favoritos guardados</span>
            </div>
            <div class="account-stat">
                <strong><?= e($rolLabel) ?></strong>
                <span>Tipo de cuenta</span>
            </div>
        </div>

        <div class="account-dash__layout">
            <section class="account-dash__favs" aria-labelledby="account-favs-title">
                <h2 id="account-favs-title">Propiedades favoritas</h2>
                <?php if ($favoritosError): ?>
                    <div class="alert alert--error"><?= e($favoritosError) ?></div>
                <?php elseif ($favoritos === []): ?>
                    <div class="empty-state empty-state--account">
                        <strong>Aún no tienes favoritos</strong>
                        <p>En el catálogo, toca el corazón de una tarjeta para guardarla aquí.</p>
                        <p style="margin-top:1rem"><a href="propiedades.php" class="btn btn--navy">Ver catálogo</a></p>
                    </div>
                <?php else: ?>
                    <div class="properties-grid properties-grid--account" id="account-favs-grid">
                        <?php foreach ($favoritos as $p) {
                            include __DIR__ . '/includes/property-card.php';
                        } ?>
                    </div>
                <?php endif; ?>
            </section>

            <aside class="account-dash__side">
                <div class="form-card">
                    <h2 class="account-side-title">Tu perfil</h2>
                    <dl class="account-dl">
                        <div>
                            <dt>Nombre</dt>
                            <dd><?= e($usuario['nombre']) ?></dd>
                        </div>
                        <div>
                            <dt>Correo electrónico</dt>
                            <dd><?= e($email !== '' ? $email : '—') ?></dd>
                        </div>
                        <div>
                            <dt>Teléfono</dt>
                            <dd><?= e($telefono !== '' ? $telefono : '—') ?></dd>
                        </div>
                        <div>
                            <dt>Rol</dt>
                            <dd><?= e($rolLabel) ?></dd>
                        </div>
                    </dl>
                </div>

                <div class="form-card">
                    <h2 class="account-side-title">Cambiar contraseña</h2>
                    <?php if ($mensaje): ?><div class="alert alert--success"><?= e($mensaje) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert--error"><?= e($error) ?></div><?php endif; ?>

                    <form method="post" novalidate>
                        <?php
                        renderCampoPassword('password_actual', 'password_actual', 'Contraseña actual', [
                            'autocomplete' => 'current-password',
                        ]);
                        renderCampoPassword('password_nueva', 'password_nueva', 'Nueva contraseña', [
                            'autocomplete' => 'new-password',
                            'minlength' => 8,
                            'hint' => 'Mínimo 8 caracteres.',
                        ]);
                        renderCampoPassword('password_confirmar', 'password_confirmar', 'Confirmar nueva contraseña', [
                            'autocomplete' => 'new-password',
                            'minlength' => 8,
                        ]);
                        ?>
                        <button type="submit" class="btn btn--navy" style="width:100%">Guardar contraseña</button>
                    </form>

                    <p class="login-foot">
                        <a href="logout.php?next=index.php">Cerrar sesión</a>
                    </p>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
