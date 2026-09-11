<?php
/**
 * API: agregar o quitar una propiedad de favoritos.
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/web-session.php';

sesionWebIniciar();
sesionWebVigilar();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

$usuario = usuarioWebActual();
if (!$usuario) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Ingresa para guardar favoritos.', 'login' => true]);
    exit;
}

asegurarTablaFavoritos($conn);

$propiedadId = (int) ($_POST['propiedad_id'] ?? 0);
$result = toggleFavorito($conn, (int) $usuario['id'], $propiedadId);

if (empty($result['ok'])) {
    http_response_code(400);
    echo json_encode($result);
    exit;
}

echo json_encode($result);
