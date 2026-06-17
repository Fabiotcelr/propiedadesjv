<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Importar geografía';
$navActive = 'dashboard';
$mensaje = null;
$error = null;
$stats = null;

geografiaEnsureTables($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $action = $_POST['action'] ?? 'local';

    if ($action === 'local') {
        $path = dirname(__DIR__) . '/data/colombia.json';
        $stats = geografiaImportFromFile($conn, $path, true);
        if ($stats['ok']) {
            geografiaRegistrarLog($conn, $stats);
            $mensaje = $stats['message'];
        } else {
            $error = $stats['error'] ?? 'Error al importar.';
        }
    } elseif ($action === 'remoto') {
        $stats = geografiaActualizarDesdeRemoto($conn, true);
        if ($stats['ok']) {
            $mensaje = $stats['message'];
        } else {
            $error = $stats['error'] ?? 'Error al actualizar desde GitHub.';
        }
    }
}

$conteos = geografiaConteos($conn);
$ultimoLog = geografiaUltimoLog($conn);

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Importar geografía Colombia</h1>
        <p>Departamentos, ciudades y barrios de referencia</p>
    </div>
    <a href="dashboard.php" class="btn btn--ghost">Volver al dashboard</a>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="metrics-grid">
    <div class="metric-card">
        <span class="metric-card__label">Departamentos</span>
        <p class="metric-card__value"><?= (int) $conteos['departamentos'] ?></p>
    </div>
    <div class="metric-card">
        <span class="metric-card__label">Ciudades</span>
        <p class="metric-card__value"><?= (int) $conteos['ciudades'] ?></p>
    </div>
    <div class="metric-card">
        <span class="metric-card__label">Barrios</span>
        <p class="metric-card__value"><?= (int) $conteos['barrios'] ?></p>
    </div>
</div>

<div class="admin-card">
    <h2 class="admin-card__title">Importar desde archivo local</h2>
    <p class="admin-hint">Usa <code>data/colombia.json</code> (marcovega/colombia-json). No duplica registros existentes. También carga barrios de referencia (Medellín, Bogotá, etc.).</p>
    <form method="post" class="form-actions">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <input type="hidden" name="action" value="local">
        <button type="submit" class="btn btn--gold">Importar desde colombia.json</button>
    </form>
</div>

<div class="admin-card">
    <h2 class="admin-card__title">Actualizar desde GitHub</h2>
    <p class="admin-hint">Descarga la versión más reciente y solo inserta registros nuevos. Guarda copia en <code>data/colombia.json</code>.</p>
    <form method="post" class="form-actions">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <input type="hidden" name="action" value="remoto">
        <button type="submit" class="btn btn--navy">Descargar e importar cambios</button>
    </form>
</div>

<?php if ($ultimoLog): ?>
<div class="admin-card">
    <h2 class="admin-card__title">Última actualización registrada</h2>
    <p class="admin-hint">
        <strong><?= e(date('d/m/Y H:i', strtotime($ultimoLog['fecha']))) ?></strong><br>
        <?= e($ultimoLog['resultado'] ?? '') ?>
    </p>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
