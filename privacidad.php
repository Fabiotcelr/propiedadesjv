<?php
$pageTitle = 'Política de privacidad';
$navActive = '';
$bodyClass = 'page-inner page-no-hero';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
$pageDescription = 'Cómo ' . SITE_NAME . ' recoge, usa y protege tus datos personales, y cómo puedes consultarlos, corregirlos o pedir que se eliminen.';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container legal">
        <h1 class="section-title">Política de privacidad y tratamiento de datos personales</h1>
        <p class="legal__fecha">Vigente desde el 26 de diciembre de 2026</p>

        <h2>1. Responsable</h2>
        <ul>
            <li><strong>Responsable:</strong> <?= e(SITE_RESPONSABLE) ?>, quien opera con el nombre comercial <?= e(SITE_NAME) ?></li>
            <li><strong>Ubicación:</strong> <?= e(SITE_ADDRESS) ?></li>
            <li><strong>Correo:</strong> <a href="mailto:<?= e(siteEmail()) ?>"><?= e(siteEmail()) ?></a></li>
            <li><strong>Teléfono:</strong> <?= e(sitePhone()) ?></li>
        </ul>
        <p>Esta política se rige por la Ley 1581 de 2012 de Colombia y sus normas reglamentarias.</p>

        <h2>2. Qué datos recogemos</h2>
        <ul>
            <li><strong>Al enviar un formulario:</strong> nombre, teléfono, correo electrónico, el mensaje que escribas y la propiedad o servicio que te interesa.</li>
            <li><strong>Al crear una cuenta:</strong> nombre, correo, teléfono, contraseña (guardada cifrada, no podemos leerla) y tus propiedades favoritas.</li>
            <li><strong>Datos técnicos:</strong> una cookie de sesión necesaria para que el sitio funcione y un registro temporal, derivado de tu dirección IP, para evitar abusos y spam.</li>
        </ul>
        <p>No pedimos datos sensibles. Por favor, no los incluyas en tus mensajes. El sitio no está dirigido a menores de edad.</p>

        <h2>3. Para qué los usamos</h2>
        <ul>
            <li>Responder tus consultas y contactarte por teléfono, WhatsApp o correo.</li>
            <li>Prestar los servicios que nos solicites: compra, venta, arriendo, administración, asesoría, avalúos e inversión.</li>
            <li>Gestionar tu cuenta y tus favoritos.</li>
            <li>Proteger el sitio y cumplir obligaciones legales.</li>
        </ul>

        <h2>4. Con quién se comparten</h2>
        <p>No vendemos tus datos. Para funcionar, el sitio se apoya en proveedores como el servicio de alojamiento web y de correo. Si eliges escribirnos por WhatsApp, la conversación también se rige por las políticas de ese servicio. Las tipografías, los mapas y algunas imágenes se cargan desde servicios externos, que pueden recibir tu dirección IP. Algunos de estos proveedores pueden tener servidores fuera de Colombia.</p>

        <h2>5. Tus derechos</h2>
        <p>Como titular de los datos puedes:</p>
        <ul>
            <li>Conocer, actualizar y corregir tus datos.</li>
            <li>Pedir prueba de la autorización que nos diste.</li>
            <li>Saber qué uso les hemos dado.</li>
            <li>Revocar la autorización o pedir que los eliminemos, salvo que exista un deber legal o contractual de conservarlos.</li>
            <li>Acceder gratis a ellos.</li>
            <li>Presentar quejas ante la Superintendencia de Industria y Comercio, después de haber hecho el trámite con nosotros.</li>
        </ul>

        <h2>6. Cómo ejercerlos</h2>
        <p>Escribe a <a href="mailto:<?= e(siteEmail()) ?>"><?= e(siteEmail()) ?></a> con tu nombre, un dato de contacto y lo que solicitas. La persona encargada de atenderte es <?= e(SITE_RESPONSABLE) ?>.</p>
        <ul>
            <li><strong>Consultas:</strong> respondemos en un máximo de 10 días hábiles, prorrogables por 5 más si te informamos el motivo.</li>
            <li><strong>Reclamos</strong> (corregir, eliminar o revocar): respondemos en un máximo de 15 días hábiles, prorrogables por 8 más si te informamos el motivo.</li>
        </ul>

        <h2>7. Cuánto tiempo los conservamos</h2>
        <p>Guardamos tus datos mientras sean necesarios para las finalidades descritas, mientras tengas una cuenta o mientras la ley lo exija. Después se eliminan.</p>

        <h2>8. Cambios</h2>
        <p>Si esta política cambia, publicaremos la nueva versión en esta página con su fecha de vigencia.</p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
