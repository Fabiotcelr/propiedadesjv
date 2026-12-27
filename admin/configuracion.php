<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Configuración del sitio';
$navActive = 'configuracion';
$mensaje = null;
$error = null;

$cfg = siteConfigValores();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    if (($_POST['action'] ?? '') === 'probar_correo') {
        $prueba = correoEnviar(siteEmail(), 'Prueba de avisos de la web', '<p>Este es un correo de prueba enviado desde el panel de ' . e(SITE_NAME) . '.</p><p>Si lo lees, los avisos de consultas están llegando.</p>');
        if ($prueba['ok'] && $prueba['via'] === 'smtp') {
            $mensaje = 'El buzón envió la prueba a ' . siteEmail() . '. Revisa la bandeja de entrada y la de no deseado.';
        } elseif (correoSmtpConfig() !== null) {
            $error = 'El buzón del dominio no pudo enviar. ' . $prueba['error'];
        } else {
            $error = 'Falta configurar el buzón del dominio. La prueba salió por el servidor' . ($prueba['ok'] ? ', pero es probable que Hotmail no la reciba.' : ' y tampoco se pudo enviar.');
        }
    } else {
        $result = adminGuardarSiteConfig($conn, $_POST);
        if ($result['ok']) {
            $mensaje = 'Configuración guardada. Los cambios ya se ven en la web pública.';
            $cfg = siteConfigValores();
        } else {
            $error = $result['error'] ?? 'No se pudo guardar.';
            $cfg = [
                'contact_email' => trim($_POST['contact_email'] ?? ''),
                'contact_whatsapp' => preg_replace('/\D+/', '', (string) ($_POST['contact_whatsapp'] ?? '')),
                'contact_phone_display' => trim($_POST['contact_phone_display'] ?? ''),
            ];
            foreach (SITE_REDES as $clave => $red) {
                $cfg[$clave] = is_string($_POST[$clave] ?? null) ? trim($_POST[$clave]) : '';
            }
        }
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Configuración del sitio</h1>
        <p>Correo, WhatsApp y redes sociales que se ven en la web pública</p>
    </div>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card" style="max-width:520px">
    <h2 class="admin-card__title">Contacto público</h2>
    <form method="post" class="form-row" style="display:flex;flex-direction:column;gap:0">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <div class="form-field">
            <label for="contact_email">Correo electrónico *</label>
            <input type="email" id="contact_email" name="contact_email" required
                   value="<?= e($cfg['contact_email']) ?>" placeholder="hola@inmobiliariajv.com">
            <p class="admin-hint">Footer, página de contacto y enlaces mailto:</p>
        </div>
        <div class="form-field">
            <label for="contact_whatsapp">WhatsApp (solo dígitos) *</label>
            <input type="text" id="contact_whatsapp" name="contact_whatsapp" required
                   inputmode="numeric" pattern="[0-9]{10,15}"
                   value="<?= e($cfg['contact_whatsapp']) ?>" placeholder="573001234567">
            <p class="admin-hint">Usado en wa.me, botón flotante y «WhatsApp directo» en propiedades.</p>
        </div>
        <div class="form-field">
            <label for="contact_phone_display">Teléfono visible (opcional)</label>
            <input type="text" id="contact_phone_display" name="contact_phone_display"
                   value="<?= e($cfg['contact_phone_display']) ?>" placeholder="+57 300 123 4567">
            <p class="admin-hint">Texto que ve el usuario. Si lo dejas vacío, se genera desde el número de WhatsApp.</p>
        </div>
        <h2 class="admin-card__title" style="margin-top:1.5rem">Redes sociales</h2>
        <p class="admin-hint">Pega el enlace de tu perfil o escribe tu @usuario. Si lo dejas vacío, esa red no aparece en la web.</p>
        <?php foreach (SITE_REDES as $clave => [$nombre, , $base]): ?>
        <div class="form-field" style="margin-top:0.9rem">
            <label for="<?= e($clave) ?>"><?= e($nombre) ?></label>
            <input type="text" id="<?= e($clave) ?>" name="<?= e($clave) ?>" maxlength="500" autocomplete="off"
                   value="<?= e($cfg[$clave] ?? '') ?>" placeholder="<?= e($base) ?>propiedadesjv">
        </div>
        <?php endforeach; ?>
        <div class="form-actions" style="margin-top:1rem">
            <button type="submit" class="btn btn--gold">Guardar configuración</button>
        </div>
    </form>
</div>

<?php $buzon = correoSmtpConfig(); ?>
<div class="admin-card" style="max-width:520px;margin-top:1.25rem">
    <h2 class="admin-card__title">Avisos de consultas por correo</h2>
    <p class="admin-hint">
        Llegan a <strong><?= e(siteEmail()) ?></strong>.
        <?= $buzon !== null
            ? 'Se envían desde ' . e($buzon['usuario']) . '.'
            : 'Falta configurar el buzón del dominio que los envía, por eso pueden no llegar.' ?>
    </p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <input type="hidden" name="action" value="probar_correo">
        <button type="submit" class="btn btn--navy">Enviar correo de prueba</button>
    </form>
</div>

<div class="admin-card" style="max-width:520px;margin-top:1.25rem">
    <h2 class="admin-card__title">Vista previa</h2>
    <ul class="admin-hint" style="margin:0;padding-left:1.1rem;line-height:1.8">
        <li>Email: <a href="mailto:<?= e(siteEmail()) ?>"><?= e(siteEmail()) ?></a></li>
        <li>Teléfono: <?= e(sitePhone()) ?></li>
        <li>WhatsApp: <a href="<?= e(whatsappLink(null)) ?>" target="_blank" rel="noopener">Abrir chat</a></li>
        <?php foreach (siteRedes() as $nombre => $url): ?>
        <li style="overflow-wrap:anywhere"><?= e($nombre) ?>: <a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?></a></li>
        <?php endforeach; ?>
    </ul>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
