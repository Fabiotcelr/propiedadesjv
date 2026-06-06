<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Nueva propiedad';
$navActive = 'nueva';
$fieldErrors = [];
$uploadErrors = [];
$creadaOk = null;
$d = [
    'tipo' => 'venta',
    'categoria' => 'apartamento',
    'moneda' => 'COP',
    'activo' => 1,
    'destacada' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $d = adminParsePropiedadPost();
    $fotosCount = adminContarFotosSubidas($_FILES['fotos'] ?? []);
    $fieldErrors = adminValidarPropiedad($d, [
        'es_nueva' => true,
        'fotos_count' => $fotosCount,
    ]);

    if ($fieldErrors === []) {
        $d['codigo'] = adminGenerarCodigoPropiedad($conn);
        $newId = adminGuardarPropiedad($conn, $d);

        if ($newId === false) {
            $fieldErrors['_general'] = 'Error al guardar en la base de datos. Si acabas de actualizar el sistema, ejecuta database/ejecutar_codigo.php.';
        } else {
            $up = adminSubirImagenes($conn, $newId, $_FILES['fotos'] ?? []);
            $uploadErrors = $up['errores'];

            if ($uploadErrors !== []) {
                $fieldErrors['fotos'] = 'Propiedad guardada, pero hubo problemas con las imágenes: ' . implode(' ', $uploadErrors);
            } else {
                $prop = adminObtenerPropiedad($conn, $newId);
                $creadaOk = [
                    'id' => $newId,
                    'codigo' => $prop['codigo'] ?? $d['codigo'],
                ];
            }
        }
    }
}

$GLOBALS['admin_form_propiedad'] = true;
$esEdicion = false;

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Nueva propiedad</h1>
        <p>Completa los datos y sube las fotos del inmueble</p>
    </div>
</div>

<?php if ($creadaOk): ?>
    <div class="alert alert--ok admin-success-panel" role="status">
        <p class="admin-success-panel__title">Propiedad creada — Ref: <strong><?= e($creadaOk['codigo']) ?></strong></p>
        <p class="admin-hint">Código de referencia único. Compártelo con clientes o en portales.</p>
        <div class="admin-success-panel__actions">
            <a href="../propiedad.php?id=<?= (int) $creadaOk['id'] ?>" class="btn btn--gold" target="_blank" rel="noopener">Ver propiedad publicada</a>
            <a href="nueva-propiedad.php" class="btn btn--ghost">Crear otra propiedad</a>
            <a href="propiedades.php" class="btn btn--ghost">Ir al listado</a>
        </div>
    </div>
<?php else: ?>

    <div id="admin-validation-anchor"></div>

    <?php if (!empty($fieldErrors)): ?>
        <div class="alert alert--err admin-validation-banner" role="alert">
            <strong>No se guardó la propiedad. Corrige <?= count($fieldErrors) ?> campo<?= count($fieldErrors) > 1 ? 's' : '' ?>:</strong>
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

    <?php foreach ($uploadErrors as $ue): ?>
        <div class="alert alert--err"><?= e($ue) ?></div>
    <?php endforeach; ?>

    <form
        method="post"
        enctype="multipart/form-data"
        id="admin-form-propiedad"
        class="admin-form-propiedad"
        data-es-nueva="1"
        novalidate
    >
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <?php include __DIR__ . '/includes/form-propiedad.php'; ?>
        <div class="form-actions">
            <button type="submit" class="btn btn--gold">Crear propiedad</button>
            <a href="propiedades.php" class="btn btn--ghost">Cancelar</a>
        </div>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
