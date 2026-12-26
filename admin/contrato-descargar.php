<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../includes/contratos.php';
adminRequireAuth();

$formato = ($_GET['formato'] ?? '') === 'word' ? 'docx' : 'pdf';
$id = (int) ($_GET['id'] ?? 0);
$tipo = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
$datos = [];
$archivo = $tipo . '-en-blanco';

if ($id > 0) {
    $contrato = contratoObtener($conn, $id, (int) $_SESSION['admin'], adminEsAdmin());
    $tipo = $contrato['tipo'] ?? '';
    $datos = $contrato['datos'] ?? [];
    $archivo = $tipo . '-' . $id;
}
if (!isset(contratosDatos()['contratos'][$tipo])) {
    header('Location: contratos.php');
    exit;
}

$doc = contratoArmar($tipo, $datos);
$bytes = $formato === 'docx' ? contratoDocx($doc) : contratoPdf($doc);

header('Content-Type: ' . ($formato === 'docx' ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' : 'application/pdf'));
header('Content-Disposition: attachment; filename="' . $archivo . '.' . $formato . '"');
header('Content-Length: ' . strlen($bytes));
header('Cache-Control: private, no-store');
echo $bytes;
