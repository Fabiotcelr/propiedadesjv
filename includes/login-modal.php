<?php
/** Modal de login — incluir en footer si no hay sesión */
if (!function_exists('usuarioWebActual')) {
    return;
}

if (usuarioWebActual()) {
    return;
}

$loginNextField = urlRedireccionSegura($_GET['next'] ?? urlPaginaActual());
$loginError = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);
?>
<div class="modal-contact" id="modal-login" hidden aria-hidden="true"<?= ($loginError || isset($_GET['login']) || isset($_GET['expired'])) ? ' data-open-on-load="1"' : '' ?>>
    <div class="modal-contact__backdrop" data-close-login></div>
    <div class="modal-contact__dialog" role="dialog" aria-labelledby="modal-login-title" aria-modal="true">
        <header class="modal-contact__head">
            <div>
                <h2 id="modal-login-title">Ingresar</h2>
                <p class="modal-contact__hint">Entra con tu correo para ver tu cuenta.</p>
            </div>
            <button type="button" class="modal-contact__close" data-close-login aria-label="Cerrar">×</button>
        </header>

        <?php if (isset($_GET['expired'])): ?>
            <div class="alert alert--error" role="status">Tu sesión expiró. Vuelve a ingresar.</div>
        <?php endif; ?>
        <?php if ($loginError): ?>
            <div class="alert alert--error" role="alert"><?= e($loginError) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="login-modal-form" novalidate>
            <input type="hidden" name="next" value="<?= e($loginNextField) ?>">

            <div class="form-field">
                <label for="login-modal-email">Correo electrónico</label>
                <input type="email" id="login-modal-email" name="email" required autocomplete="email">
            </div>
            <div class="form-field">
                <label for="login-modal-password">Contraseña</label>
                <input type="password" id="login-modal-password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn--gold" style="width:100%">Ingresar</button>
        </form>
        <p class="login-foot">
            ¿Aún no tienes cuenta? <a href="registro.php">Regístrate</a>
        </p>
    </div>
</div>
