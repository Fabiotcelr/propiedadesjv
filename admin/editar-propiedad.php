<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$id = (int) ($_GET['id'] ?? 0);
$p = $id > 0 ? adminObtenerPropiedad($conn, $id) : null;

if (!$p) {
    header('Location: propiedades.php');
    exit;
}

$codigoAsignado = null;
$codigoPrevio = trim((string) ($p['codigo'] ?? ''));
if ($codigoPrevio === '') {
    $codigoAsignado = adminAsegurarCodigoPropiedad($conn, $id);
    if ($codigoAsignado !== null) {
        $p = adminObtenerPropiedad($conn, $id);
    }
}

$pageTitle = 'Editar propiedad';
$navActive = 'propiedades';
$mensaje = isset($_GET['creada']) ? 'Propiedad creada correctamente.' : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_imagen'])) {
    if (adminVerifyCsrf()) {
        adminEliminarImagen($conn, (int) $_POST['eliminar_imagen'], $id);
    }
    header('Location: editar-propiedad.php?id=' . $id);
    exit;
}

$fieldErrors = [];

$d = $p;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $d = adminParsePropiedadPost();
    $imagenesPrevias = adminImagenesPropiedad($conn, $id);
    $fieldErrors = adminValidarPropiedad($d, [
        'es_nueva' => false,
        'fotos_count' => adminContarFotosSubidas($_FILES['fotos'] ?? []),
        'imagenes_existentes' => count($imagenesPrevias),
    ]);

    if ($fieldErrors === []) {
        if (adminGuardarPropiedad($conn, $d, $id) !== false) {
            if (!empty($_FILES['fotos']['name'][0])) {
                $up = adminSubirImagenes($conn, $id, $_FILES['fotos']);
                if ($up['errores']) {
                    $fieldErrors['fotos'] = implode(' ', $up['errores']);
                } else {
                    $mensaje = 'Propiedad actualizada.';
                }
            } else {
                $mensaje = 'Propiedad actualizada.';
            }
            $p = adminObtenerPropiedad($conn, $id);
            $d = $p;
        } else {
            $fieldErrors['_general'] = 'Error al actualizar.';
        }
    }
}

$imagenes = adminImagenesPropiedad($conn, $id);
$esEdicion = true;
$propiedadId = $id;
$GLOBALS['admin_form_propiedad'] = true;

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Editar propiedad #<?= $id ?></h1>
        <p><?= e($p['titulo']) ?> · <span class="codigo-ref">Ref: <?= e($p['codigo'] ?? '—') ?></span></p>
    </div>
    <a href="../propiedad.php?id=<?= $id ?>" class="btn btn--ghost" target="_blank" rel="noopener">Ver en la web</a>
</div>

<?php if ($codigoAsignado): ?>
    <div class="alert alert--ok">Se asignó código de referencia: <strong><?= e($codigoAsignado) ?></strong></div>
<?php endif; ?>
<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>

<div id="admin-validation-anchor"></div>

<?php if (!empty($fieldErrors)): ?>
    <div class="alert alert--err admin-validation-banner" role="alert">
        <strong>No se guardaron los cambios. Corrige <?= count($fieldErrors) ?> campo<?= count($fieldErrors) > 1 ? 's' : '' ?>:</strong>
        <ul>
            <?php foreach ($fieldErrors as $field => $msg): ?>
                <?php if ($field === '_general') {
                    continue;
                } ?>
                <li><?= e($msg) ?></li>
            <?php endforeach; ?>
            <?php if (!empty($fieldErrors['_general'])): ?>
                <li><?= e($fieldErrors['_general']) ?></li>
            <?php endif; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" id="admin-form-propiedad" class="admin-form-propiedad" data-barrios='<?= barriosJsonParaAdmin() ?>' novalidate>
    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
    <?php include __DIR__ . '/includes/form-propiedad.php'; ?>
    <div class="form-actions">
        <button type="submit" class="btn btn--gold">Guardar cambios</button>
        <a href="propiedades.php" class="btn btn--ghost">Volver al listado</a>
    </div>
</form>

<form method="post" id="form-eliminar-imagen" onsubmit="return confirm('¿Eliminar esta imagen?')">
    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
</form>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
