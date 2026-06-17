<?php
require_once __DIR__ . '/../includes/bootstrap.php';
adminRequireAuth();

header('Content-Type: application/json; charset=UTF-8');

geografiaEnsureTables($conn);

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'departamentos':
            echo json_encode(['ok' => true, 'items' => geografiaListarDepartamentos($conn)], JSON_UNESCAPED_UNICODE);
            break;

        case 'ciudades':
            $depId = (int) ($_GET['departamento_id'] ?? 0);
            if ($depId <= 0) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'departamento_id requerido']);
                break;
            }
            echo json_encode(['ok' => true, 'items' => geografiaListarCiudades($conn, $depId)], JSON_UNESCAPED_UNICODE);
            break;

        case 'barrios':
            $ciudadId = (int) ($_GET['ciudad_id'] ?? 0);
            if ($ciudadId <= 0) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'ciudad_id requerido']);
                break;
            }
            $items = geografiaListarBarrios($conn, $ciudadId);
            echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
            break;

        case 'ciudad':
            $ciudadId = (int) ($_GET['id'] ?? 0);
            $ciudad = $ciudadId > 0 ? geografiaObtenerCiudad($conn, $ciudadId) : null;
            if (!$ciudad) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Ciudad no encontrada']);
                break;
            }
            echo json_encode(['ok' => true, 'ciudad' => $ciudad], JSON_UNESCAPED_UNICODE);
            break;

        case 'barrio':
            $barrioId = (int) ($_GET['id'] ?? 0);
            $barrio = $barrioId > 0 ? geografiaObtenerBarrio($conn, $barrioId) : null;
            if (!$barrio) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'error' => 'Barrio no encontrado']);
                break;
            }
            echo json_encode(['ok' => true, 'barrio' => $barrio], JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Acción no válida']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error interno']);
}
