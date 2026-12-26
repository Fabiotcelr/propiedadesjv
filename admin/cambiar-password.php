<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAuth();

$pageTitle = 'Cambiar contraseña';
$navActive = 'password';
$mensaje = null;
$error = null;

$userId = (int) $_SESSION['admin'];
adminSincronizarUsuarioSesion($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $result = cambiarPasswordUsuario(
        $conn,
        $userId,
        (string) ($_POST['password_actual'] ?? ''),
        (string) ($_POST['password_nueva'] ?? ''),
        (string) ($_POST['password_confirmar'] ?? '')
    );
    if ($result['ok']) {
        $mensaje = 'Contraseña actualizada correctamente.';
    } else {
        $error = $result['error'] ?? 'No se pudo actualizar.';
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Cambiar contraseña</h1>
        <p>Actualiza la contraseña de tu cuenta del panel</p>
    </div>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card" style="max-width:480px">
    <form method="post" class="form-row" style="display:flex;flex-direction:column;gap:0">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <div class="form-field">
            <label for="password_actual">Contraseña actual *</label>
            <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password">
        </div>
        <div class="form-field">
            <label for="password_nueva">Nueva contraseña *</label>
            <input type="password" id="password_nueva" name="password_nueva" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password">
            <p class="admin-hint">Mínimo 10 caracteres, con letras y números.</p>
        </div>
        <div class="form-field">
            <label for="password_confirmar">Confirmar nueva contraseña *</label>
            <input type="password" id="password_confirmar" name="password_confirmar" required minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn--gold" style="margin-top:0.5rem">Actualizar contraseña</button>
    </form>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
