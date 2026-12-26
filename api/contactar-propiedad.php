<?php
/**
 * API: guardar consulta desde modal de tarjeta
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
$codigo = normalizarCodigoPais($_POST['codigo_pais'] ?? '+57');
$telefono = preg_replace('/[^\d\s-]/', '', trim($_POST['telefono'] ?? ''));
$email = trim($_POST['email'] ?? '');
$acepta = isset($_POST['acepta_politica']);

if ($propiedadId <= 0 || $nombre === '' || !telefonoPostEsValido() || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Completa todos los campos correctamente.']);
    exit;
}

if (!$acepta) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Debes aceptar la política de datos.']);
    exit;
}

$p = null;
try {
    $stmt = $conn->prepare('SELECT id, titulo, tipo, categoria, ciudad, barrio FROM propiedades WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $propiedadId);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error de base de datos.']);
    exit;
}

if (!$p) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Propiedad no encontrada.']);
    exit;
}

$tituloModal = tituloContactoModal($p);
$telCompleto = $codigo . ' ' . $telefono;

$ok = guardarConsultaPropiedad($conn, [
    'propiedad_id' => $propiedadId,
    'propiedad_titulo' => $tituloModal,
    'nombre' => $nombre,
    'codigo_pais' => $codigo,
    'telefono' => $telCompleto,
    'email' => $email,
]);

if (!$ok) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No se pudo enviar. Intenta por WhatsApp o más tarde.']);
    exit;
}

echo json_encode(['ok' => true, 'mensaje' => '¡Gracias! Te contactaremos muy pronto.', 'whatsapp' => whatsappSeguimiento($nombre, $tituloModal)]);
