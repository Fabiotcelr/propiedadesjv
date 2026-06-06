<?php
/**
 * Contacto — formulario (conectar a tabla contactos / mail())
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contacto';
$navActive = 'contacto';
$pageDescription = 'Escríbenos o agenda una cita. hola@inmobijv.com · WhatsApp disponible.';

$enviado = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $interes = trim($_POST['interes'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($nombre === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Indica tu nombre y un correo válido.';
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
        ]);
        $enviado = $ok;
        if (!$ok) {
            $error = 'No se pudo enviar el mensaje. Intenta por WhatsApp o más tarde.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<?php
renderPageHero(
    'Contacto',
    'Respuesta en menos de 24 horas hábiles. También puedes escribirnos por WhatsApp.',
    'Hablemos',
    [
        ['label' => 'Inicio', 'href' => 'index.php'],
        ['label' => 'Contacto'],
    ]
);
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
                <a href="<?= e(whatsappLink(null)) ?>" target="_blank" rel="noopener"><?= e(sitePhone()) ?></a>
            </div>
            <div class="contact-info__item">
                <h3>Ubicación</h3>
                <p><?= e(SITE_ADDRESS) ?></p>
            </div>
            <div class="contact-info__item">
                <h3>Horario</h3>
                <p>Lun – Vie · 9:00 – 18:00<br>Sáb · Con cita previa</p>
            </div>
            <a href="<?= e(whatsappLink(null, 'Hola, quiero agendar una cita con Inmobiliaria JV.')) ?>" class="btn btn--wa" target="_blank" rel="noopener" style="width:auto;margin-top:1rem">Abrir WhatsApp</a>
        </div>

        <div class="form-card">
            <h2 style="font-size:1.35rem;margin-bottom:1.25rem">Envíanos un mensaje</h2>

            <?php if ($enviado): ?>
                <div class="alert alert--success">
                    Gracias, <?= e($nombre) ?>. Recibimos tu mensaje y te responderemos pronto.
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert--error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="contacto.php" novalidate>
                    <div class="form-field">
                        <label for="nombre">Nombre completo *</label>
                        <input type="text" id="nombre" name="nombre" required value="<?= e($_POST['nombre'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="telefono">Teléfono</label>
                        <input type="tel" id="telefono" name="telefono" value="<?= e($_POST['telefono'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="interes">Interés</label>
                        <select id="interes" name="interes">
                            <option value="">Seleccionar…</option>
                            <option value="compra"<?= ($_POST['interes'] ?? '') === 'compra' ? ' selected' : '' ?>>Comprar</option>
                            <option value="venta"<?= ($_POST['interes'] ?? '') === 'venta' ? ' selected' : '' ?>>Vender</option>
                            <option value="arriendo"<?= ($_POST['interes'] ?? '') === 'arriendo' ? ' selected' : '' ?>>Arrendar</option>
                            <option value="inversion"<?= ($_POST['interes'] ?? '') === 'inversion' ? ' selected' : '' ?>>Inversión</option>
                            <option value="otro"<?= ($_POST['interes'] ?? '') === 'otro' ? ' selected' : '' ?>>Otro</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="mensaje">Mensaje *</label>
                        <textarea id="mensaje" name="mensaje" required placeholder="Cuéntanos qué buscas…"><?= e($_POST['mensaje'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn--gold" style="width:100%">Enviar mensaje</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
