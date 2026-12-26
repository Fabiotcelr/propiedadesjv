<?php
/**
 * API: guardar contacto Llamar / Hablar desde ficha de propiedad
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$propiedadId = (int) ($_POST['propiedad_id'] ?? 0);
$nombre = trim($_POST['nombre'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefono = telefonoCompletoDesdePost();
$tipoAccion = normalizarTipoAccion($_POST['tipo_accion'] ?? 'contactar');

if ($propiedadId <= 0 || $nombre === '' || !telefonoPostEsValido() || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Completa nombre, correo, teléfono y código de área.']);
    exit;
}

if (!politicaAceptada()) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Debes autorizar el tratamiento de tus datos para continuar.']);
    exit;
}

$p = obtenerPropiedad($conn, $propiedadId);
if (!$p) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Propiedad no encontrada.']);
    exit;
}

$etiqueta = etiquetaTipoAccion($tipoAccion);
$ok = guardarContacto($conn, [
    'propiedad_id' => $propiedadId,
    'nombre' => $nombre,
    'email' => $email,
    'telefono' => $telefono,
    'interes' => $tipoAccion,
    'mensaje' => $etiqueta . ' — ' . $p['titulo'],
    'origen' => 'propiedad',
    'tipo_accion' => $tipoAccion,
]);

if (!$ok) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo enviar. Intenta por WhatsApp o más tarde.']);
    exit;
}

$mensaje = $tipoAccion === 'llamar'
    ? '¡Listo! Te llamaremos pronto.'
    : '¡Gracias! Te contactaremos muy pronto.';

echo json_encode([
    'ok' => true,
    'mensaje' => $mensaje,
    'tipo_accion' => $tipoAccion,
    'tel' => '+' . sitePhoneRaw(),
    'whatsapp' => whatsappSeguimiento($nombre, (string) $p['titulo']),
]);
