<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Banners del inicio';
$navActive = 'banners';
$mensaje = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'subir' && !empty($_FILES['imagen']['name'])) {
        $titulo = trim($_POST['titulo'] ?? '');
        $subtitulo = trim($_POST['subtitulo'] ?? '');
        $up = adminSubirBanner($conn, $_FILES['imagen'], $titulo, $subtitulo);
        if ($up['ok']) {
            $mensaje = 'Banner subido correctamente.';
        } else {
            $error = $up['error'];
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        adminToggleBanner($conn, $id)
            ? $mensaje = 'Estado del banner actualizado.'
            : $error = 'No se pudo cambiar el estado.';
    } elseif ($action === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);
        adminEliminarBanner($conn, $id)
            ? $mensaje = 'Banner eliminado.'
            : $error = 'No se pudo eliminar.';
    } elseif ($action === 'orden') {
        $id = (int) ($_POST['id'] ?? 0);
        $dir = $_POST['direccion'] ?? '';
        if (in_array($dir, ['up', 'down'], true)) {
            adminMoverBannerOrden($conn, $id, $dir)
                ? $mensaje = 'Orden actualizado.'
                : $error = 'No se pudo cambiar el orden.';
        }
    }
}

$banners = adminListarBanners($conn);
$tablaExiste = true;
try {
    $conn->query('SELECT 1 FROM banners LIMIT 1');
} catch (Throwable $e) {
    $tablaExiste = false;
    $error = 'Ejecuta database/ejecutar_banners.php para crear la tabla banners.';
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Banners del inicio</h1>
        <p>Imagen del hero en la página principal (activo con menor orden)</p>
    </div>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-form-grid">
    <div class="admin-card">
        <h2 class="admin-card__title">Subir banner</h2>
        <form method="post" enctype="multipart/form-data" class="form-row">
            <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
            <input type="hidden" name="action" value="subir">
            <div class="form-field form-field--full">
                <label for="imagen">Imagen *</label>
                <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp" required>
                <p class="admin-hint">Recomendado: 1920×1080 px o similar. JPG, PNG o WebP.</p>
            </div>
            <div class="form-field">
                <label for="titulo">Título (opcional)</label>
                <input type="text" id="titulo" name="titulo" maxlength="200" placeholder="Referencia interna">
            </div>
            <div class="form-field">
                <label for="subtitulo">Subtítulo (opcional)</label>
                <input type="text" id="subtitulo" name="subtitulo" maxlength="300">
            </div>
            <div class="form-field form-field--full">
                <button type="submit" class="btn btn--gold">Subir banner</button>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Banners registrados</h2>
        <?php if (!$tablaExiste): ?>
            <p class="admin-hint">Crea la tabla para gestionar banners.</p>
        <?php elseif (empty($banners)): ?>
            <p style="color:var(--muted);padding:1rem 0">No hay banners. Se usará la imagen por defecto en el inicio.</p>
        <?php else: ?>
            <div class="banner-admin-list">
                <?php foreach ($banners as $i => $b):
                    $activo = (int) ($b['activo'] ?? 0) === 1;
                    $imgSrc = '../' . ltrim($b['imagen'], '/');
                ?>
                    <article class="banner-admin-item<?= $activo ? '' : ' is-off' ?>">
                        <div class="banner-admin-item__thumb">
                            <img src="<?= e($imgSrc) ?>" alt="">
                        </div>
                        <div class="banner-admin-item__body">
                            <strong>#<?= (int) $b['id'] ?> · Orden <?= (int) $b['orden'] ?></strong>
                            <?php if (!empty($b['titulo'])): ?>
                                <p><?= e($b['titulo']) ?></p>
                            <?php endif; ?>
                            <span class="status <?= $activo ? 'status--on' : 'status--off' ?>">
                                <?= $activo ? 'Activo' : 'Inactivo' ?>
                            </span>
                            <?php if ($activo && $i === 0): ?>
                                <span class="status status--new">En el hero</span>
                            <?php endif; ?>
                        </div>
                        <div class="banner-admin-item__actions">
                            <form method="post" class="banner-admin-order">
                                <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                <input type="hidden" name="action" value="orden">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" name="direccion" value="up" class="btn btn--ghost btn--sm" title="Subir"<?= $i === 0 ? ' disabled' : '' ?>>↑</button>
                                <button type="submit" name="direccion" value="down" class="btn btn--ghost btn--sm" title="Bajar"<?= $i === count($banners) - 1 ? ' disabled' : '' ?>>↓</button>
                            </form>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" class="btn btn--ghost btn--sm"><?= $activo ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                            <form method="post" onsubmit="return confirm('¿Eliminar este banner?')">
                                <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                <input type="hidden" name="action" value="eliminar">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" class="btn btn--danger btn--sm">Eliminar</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
