<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Subir fotos por lote';
$navActive = 'importar';

$creadas = $_SESSION['import_creadas'] ?? [];
if ($creadas === []) {
    $res = $conn->query(
        'SELECT id, codigo, titulo FROM propiedades
         WHERE (foto_principal IS NULL OR foto_principal = \'\')
         ORDER BY created_at DESC LIMIT 50'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $imgs = adminImagenesPropiedad($conn, (int) $row['id']);
            if (count($imgs) === 0) {
                $creadas[] = [
                    'id' => (int) $row['id'],
                    'codigo' => (string) ($row['codigo'] ?? ''),
                    'titulo' => (string) ($row['titulo'] ?? ''),
                ];
            }
        }
    }
}

$propiedades = [];
foreach ($creadas as $item) {
    $id = (int) ($item['id'] ?? 0);
    if ($id <= 0) {
        continue;
    }
    $prop = adminObtenerPropiedad($conn, $id);
    if (!$prop) {
        continue;
    }
    $dirs = adminDirectorioImagenesPropiedad($conn, $id, $prop);
    $imgs = adminImagenesPropiedad($conn, $id);
    $propiedades[] = [
        'id' => $id,
        'codigo' => (string) ($prop['codigo'] ?? $item['codigo'] ?? ''),
        'titulo' => (string) ($prop['titulo'] ?? $item['titulo'] ?? ''),
        'carpeta' => $dirs['subdir'],
        'fotos' => count($imgs),
        'max' => ADMIN_MAX_FOTOS_PROPIEDAD,
    ];
}

$GLOBALS['admin_import_fotos'] = true;

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Subir fotos por lote</h1>
        <p>Arrastra imágenes a cada propiedad (máx. <?= (int) ADMIN_MAX_FOTOS_PROPIEDAD ?> fotos). Carpeta exclusiva por código JV.</p>
    </div>
    <div class="btn-group">
        <a href="importar-propiedades.php" class="btn btn--ghost">Importar CSV</a>
        <a href="propiedades.php" class="btn btn--ghost">Listado</a>
    </div>
</div>

<?php if ($propiedades === []): ?>
    <div class="admin-card empty-state">
        <p>No hay propiedades pendientes de fotos.</p>
        <p><a href="importar-propiedades.php" class="btn btn--gold">Importar propiedades</a></p>
    </div>
<?php else: ?>
    <div class="admin-import-fotos-list">
        <?php foreach ($propiedades as $p): ?>
            <article class="admin-card admin-import-foto-card" data-propiedad-id="<?= (int) $p['id'] ?>">
                <div class="admin-import-foto-card__head">
                    <div>
                        <span class="mono-label"><?= e($p['codigo']) ?></span>
                        <h2 class="admin-import-foto-card__title"><?= e($p['titulo']) ?></h2>
                        <p class="admin-hint">
                            <code>uploads/propiedades/<?= e($p['carpeta']) ?>/</code>
                            · <span class="admin-import-foto-count"><?= (int) $p['fotos'] ?></span>/<?= (int) $p['max'] ?> fotos
                        </p>
                    </div>
                    <a href="editar-propiedad.php?id=<?= (int) $p['id'] ?>" class="btn btn--ghost btn--sm">Editar ficha</a>
                </div>

                <div
                    class="admin-dropzone"
                    data-propiedad-id="<?= (int) $p['id'] ?>"
                    data-max="<?= (int) $p['max'] ?>"
                    data-count="<?= (int) $p['fotos'] ?>"
                    tabindex="0"
                    role="button"
                    aria-label="Subir fotos para <?= e($p['titulo']) ?>"
                >
                    <input type="file" class="admin-dropzone__input" accept="image/jpeg,image/png,image/webp" multiple hidden>
                    <div class="admin-dropzone__inner">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                        <p><strong>Arrastra fotos aquí</strong> o haz clic para seleccionar</p>
                        <p class="admin-hint">JPG, PNG o WebP</p>
                    </div>
                    <div class="admin-dropzone__progress" hidden>
                        <div class="admin-dropzone__bar"></div>
                    </div>
                </div>

                <div class="admin-dropzone__thumbs" data-propiedad-id="<?= (int) $p['id'] ?>">
                    <?php
                    $imgs = adminImagenesPropiedad($conn, (int) $p['id']);
                    foreach ($imgs as $img):
                    ?>
                        <img src="../<?= e($img['ruta']) ?>" alt="" class="admin-dropzone__thumb">
                    <?php endforeach; ?>
                </div>

                <p class="admin-dropzone__msg admin-hint" aria-live="polite"></p>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<input type="hidden" id="admin-import-csrf" value="<?= e(adminCsrfToken()) ?>">

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
