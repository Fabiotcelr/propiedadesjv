<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Nueva propiedad';
$navActive = 'nueva';
$fieldErrors = [];
$uploadErrors = [];
$creadaOk = null;
$duplicateWarning = null;
$d = [
    'tipo' => 'venta',
    'categoria' => 'apartamento',
    'moneda' => 'COP',
    'unidad_area' => 'metros',
    'activo' => 1,
    'destacada' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $d = adminParsePropiedadPost();
    $fotosCount = adminContarFotosSubidas($_FILES['fotos'] ?? []);
    $confirmDuplicate = !empty($_POST['confirmar_duplicado']);
    $fieldErrors = adminValidarPropiedad($d, [
        'es_nueva' => true,
        'fotos_count' => $fotosCount,
    ]);

    if ($fieldErrors === [] && !$confirmDuplicate) {
        $similar = adminBuscarPropiedadSimilar($conn, $d);
        if ($similar) {
            $duplicateWarning = $similar;
        }
    }

    if ($fieldErrors === [] && !$duplicateWarning) {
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

    <?php if ($duplicateWarning): ?>
        <div class="alert alert--warn admin-duplicate-banner" role="alert">
            <p><strong>Ya existe una propiedad similar:</strong>
                <?= e($duplicateWarning['titulo'] ?? '') ?>
                <span class="mono">(<?= e($duplicateWarning['codigo'] ?? '') ?>)</span>
            </p>
            <p class="admin-hint">Misma ciudad, barrio, tipo, categoría, área similar (±10%) y precio similar (±5%).</p>
            <div class="admin-duplicate-banner__actions">
                <a href="editar-propiedad.php?id=<?= (int) $duplicateWarning['id'] ?>" class="btn btn--ghost" target="_blank" rel="noopener">Ver propiedad existente</a>
            </div>
        </div>
    <?php endif; ?>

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
        data-barrios='<?= barriosJsonParaAdmin() ?>'
        novalidate
    >
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <?php if ($duplicateWarning): ?>
            <input type="hidden" name="confirmar_duplicado" value="1">
        <?php endif; ?>
        <?php include __DIR__ . '/includes/form-propiedad.php'; ?>
        <div class="form-actions">
            <?php if ($duplicateWarning): ?>
                <button type="submit" class="btn btn--gold">Crear de todas formas</button>
            <?php else: ?>
                <button type="submit" class="btn btn--gold">Crear propiedad</button>
            <?php endif; ?>
            <a href="propiedades.php" class="btn btn--ghost">Cancelar</a>
        </div>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
