<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Registro';
$navActive = '';
$pageDescription = 'Regístrate como agente en Inmobiliaria JV.';

$enviado = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirmar = (string) ($_POST['password_confirmar'] ?? '');

    if ($password !== $confirmar) {
        $error = 'La contraseña y la confirmación no coinciden.';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        $result = registrarUsuarioPublico($conn, $nombre, $email, $password);
        if ($result['ok']) {
            $enviado = true;
        } else {
            $error = $result['error'] ?? 'No se pudo completar el registro.';
        }
    }
}

require __DIR__ . '/includes/header.php';

renderPageHero(
    'Registro de agentes',
    'Completa el formulario y nos pondremos en contacto contigo.',
    'Únete al equipo',
    [
        ['label' => 'Inicio', 'href' => 'index.php'],
        ['label' => 'Registro'],
    ]
);
?>

<section class="section">
    <div class="container" style="max-width:520px">
        <div class="form-card">
            <?php if ($enviado): ?>
                <div class="alert alert--success" role="status">
                    Registro exitoso, pronto nos contactaremos contigo.
                </div>
                <p style="margin-top:1rem;text-align:center">
                    <a href="index.php" class="btn btn--gold">Volver al inicio</a>
                </p>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert--error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="registro.php" novalidate>
                    <div class="form-field">
                        <label for="nombre">Nombre completo *</label>
                        <input type="text" id="nombre" name="nombre" required value="<?= e($_POST['nombre'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="password">Contraseña *</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                        <small style="color:var(--text-muted)">Mínimo 8 caracteres.</small>
                    </div>
                    <div class="form-field">
                        <label for="password_confirmar">Confirmar contraseña *</label>
                        <input type="password" id="password_confirmar" name="password_confirmar" required minlength="8" autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn--gold" style="width:100%">Registrarme</button>
                </form>
                <p style="margin-top:1.25rem;font-size:0.9rem;color:var(--text-muted);text-align:center">
                    ¿Ya tienes cuenta de administrador? <a href="admin/login.php">Iniciar sesión</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
