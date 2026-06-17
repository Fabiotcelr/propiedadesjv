<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
adminRequireAdmin();

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

if (!adminVerifyCsrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sesión inválida. Recarga la página.']);
    exit;
}

$propiedadId = (int) ($_POST['propiedad_id'] ?? 0);
if ($propiedadId <= 0 || !adminObtenerPropiedad($conn, $propiedadId)) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Propiedad no encontrada.']);
    exit;
}

$existentes = count(adminImagenesPropiedad($conn, $propiedadId));
if ($existentes >= ADMIN_MAX_FOTOS_PROPIEDAD) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Ya tiene el máximo de ' . ADMIN_MAX_FOTOS_PROPIEDAD . ' fotos.']);
    exit;
}

if (empty($_FILES['fotos'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'No se recibieron archivos.']);
    exit;
}

$result = adminSubirImagenes($conn, $propiedadId, $_FILES['fotos']);
$total = count(adminImagenesPropiedad($conn, $propiedadId));
$imgs = adminImagenesPropiedad($conn, $propiedadId);
$thumbs = array_map(static fn ($img) => '../' . $img['ruta'], $imgs);

echo json_encode([
    'ok' => $result['ok'] && empty($result['errores']),
    'subidas' => max(0, $total - $existentes),
    'total' => $total,
    'max' => ADMIN_MAX_FOTOS_PROPIEDAD,
    'thumbs' => $thumbs,
    'errores' => $result['errores'],
    'error' => $result['errores'][0] ?? null,
]);
