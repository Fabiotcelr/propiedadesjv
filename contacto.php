<?php
/**
 * Contacto — formulario (conectar a tabla contactos / mail())
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contacto';
$navActive = 'contacto';
$bodyClass = 'page-inner page-no-hero';
$pageDescription = 'Escríbenos o agenda una cita. javape1610@hotmail.com · WhatsApp disponible.';

$enviado = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = telefonoCompletoDesdePost();
    $interes = trim($_POST['interes'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($nombre === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Indica tu nombre y un correo válido.';
    } elseif (!telefonoPostEsValido()) {
        $error = 'Indica tu teléfono y el código de área.';
    } elseif (!politicaAceptada()) {
        $error = 'Debes autorizar el tratamiento de tus datos para continuar.';
    } elseif ($mensaje === '') {
        $error = 'Cuéntanos en qué podemos ayudarte.';
    } else {
        $propiedadId = null;
        $ok = guardarContacto($conn, [
            'propiedad_id' => $propiedadId,
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => $telefono,
            'interes' => $interes !== '' ? $interes : null,
            'mensaje' => $mensaje,
            'origen' => 'contacto',
            'tipo_accion' => 'contactar',
        ]);
        $enviado = $ok;
        if (!$ok) {
            $error = 'No se pudo enviar el mensaje. Intenta por WhatsApp o más tarde.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container contact-split">
        <div class="contact-info">
            <div class="contact-info__item">
                <h3>Email</h3>
                <a href="mailto:<?= e(siteEmail()) ?>"><?= e(siteEmail()) ?></a>
            </div>
            <div class="contact-info__item">
                <h3>Teléfono / WhatsApp</h3>
                <a href="<?= e(whatsappLinkPublico(whatsappMensajePagina())) ?>" target="_blank" rel="noopener"><?= e(sitePhone()) ?></a>
            </div>
            <div class="contact-info__item">
                <h3>Ubicación</h3>
                <p><?= e(SITE_ADDRESS) ?></p>
            </div>
            <div class="contact-info__item">
                <h3>Horario</h3>
                <p><?= e(SITE_HOURS) ?><br><?= e(SITE_HOURS_CLOSED) ?></p>
            </div>
            <a href="<?= e(whatsappLink(null, 'Hola, quiero agendar una cita con Propiedades JV.')) ?>" class="btn btn--wa" target="_blank" rel="noopener" style="width:auto;margin-top:1rem">Abrir WhatsApp</a>
        </div>

        <div class="form-card">
            <h2 style="font-size:1.35rem;margin-bottom:1.25rem">Envíanos un mensaje</h2>

            <?php if ($enviado): ?>
                <div class="alert alert--success">
                    Gracias, <?= e($nombre) ?>. Recibimos tu mensaje y te responderemos pronto.
                </div>
                <?php renderBotonSeguimiento($nombre, '', $mensaje); ?>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert--error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="contacto.php" novalidate>
                    <?php renderAntispam(); ?>
                    <div class="form-field">
                        <label for="nombre">Nombre o nombre y apellido *</label>
                        <input type="text" id="nombre" name="nombre" required value="<?= e($_POST['nombre'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="email">Correo electrónico *</label>
                        <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <?php renderCampoTelefono('telefono', 'Teléfono *'); ?>
                    <div class="form-field">
                        <label for="interes">Interés</label>
                        <select id="interes" name="interes">
                            <option value="">Seleccionar…</option>
                            <option value="compra"<?= ($_POST['interes'] ?? '') === 'compra' ? ' selected' : '' ?>>Comprar</option>
                            <option value="venta"<?= ($_POST['interes'] ?? '') === 'venta' ? ' selected' : '' ?>>Vender</option>
                            <option value="arriendo"<?= ($_POST['interes'] ?? '') === 'arriendo' ? ' selected' : '' ?>>Arrendar</option>
                            <option value="admin"<?= ($_POST['interes'] ?? '') === 'admin' ? ' selected' : '' ?>>Administración de mi propiedad</option>
                            <option value="inversion"<?= ($_POST['interes'] ?? '') === 'inversion' ? ' selected' : '' ?>>Inversión</option>
                            <option value="otro"<?= ($_POST['interes'] ?? '') === 'otro' ? ' selected' : '' ?>>Otro</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="mensaje">Mensaje *</label>
                        <textarea id="mensaje" name="mensaje" required placeholder="Cuéntanos qué buscas…"><?= e($_POST['mensaje'] ?? '') ?></textarea>
                    </div>
                    <?php renderAceptaPolitica('contacto-politica'); ?>
                    <button type="submit" class="btn btn--gold" style="width:100%">Enviar mensaje</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
