<?php
/** Modal de login — incluir en footer si no hay sesión */
if (!function_exists('usuarioWebActual')) {
    return;
}

if (usuarioWebActual()) {
    return;
}

$loginNextField = urlRedireccionSegura(urlPaginaActual());
?>
<div class="modal-contact" id="modal-login" hidden aria-hidden="true">
    <div class="modal-contact__backdrop" data-close-login></div>
    <div class="modal-contact__dialog" role="dialog" aria-labelledby="modal-login-title" aria-modal="true">
        <header class="modal-contact__head">
            <div>
                <h2 id="modal-login-title">Iniciar sesión</h2>
                <p class="modal-contact__hint">Entra como usuario para seguir en el sitio, o como administrador para ir al panel.</p>
            </div>
            <button type="button" class="modal-contact__close" data-close-login aria-label="Cerrar">×</button>
        </header>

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
            <div class="login-actions">
                <button type="submit" name="destino" value="usuario" class="btn btn--gold">Entrar como usuario</button>
                <button type="submit" name="destino" value="admin" class="btn btn--navy">Entrar como administrador</button>
            </div>
        </form>
        <p class="login-foot">
            ¿Aún no tienes cuenta? <a href="registro.php">Regístrate</a>
        </p>
    </div>
</div>
