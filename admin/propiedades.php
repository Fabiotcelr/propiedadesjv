<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAuth();

$pageTitle = 'Propiedades';
$navActive = 'propiedades';
$mensaje = null;
$error = null;
$soloLectura = adminEsAgente();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    if ($soloLectura) {
        $error = 'No tienes permiso para modificar propiedades.';
    } else {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'toggle' && $id > 0) {
        adminToggleActivo($conn, $id)
            ? $mensaje = 'Estado de la propiedad actualizado.'
            : $error = 'No se pudo cambiar el estado.';
    } elseif ($action === 'delete' && $id > 0) {
        $error = 'Las propiedades no se eliminan. Usa «Desactivar» para ocultarlas de la web.';
    }
    }
}

$propiedades = adminListarPropiedades($conn);

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Propiedades</h1>
        <p><?= count($propiedades) ?> inmueble(s) en total<?= $soloLectura ? ' · Solo lectura' : ' · No se eliminan, solo se desactivan' ?></p>
    </div>
    <?php if (!$soloLectura): ?>
        <div class="btn-group">
            <a href="importar-propiedades.php" class="btn btn--ghost">Importar CSV</a>
            <a href="nueva-propiedad.php" class="btn btn--gold">+ Nueva propiedad</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card">
    <div class="admin-prop-search">
        <label class="sr-only" for="admin-prop-search">Buscar propiedades</label>
        <input type="search" id="admin-prop-search" placeholder="Buscar por título, código o ciudad…">
    </div>

    <div class="admin-prop-cards">
        <?php if (empty($propiedades)): ?>
            <p class="admin-hint" style="text-align:center;padding:1rem 0">No hay propiedades.</p>
        <?php endif; ?>
        <?php foreach ($propiedades as $p):
            $activa = ((int) ($p['activo'] ?? 1)) === 1;
            $thumb = $p['foto_principal'] ? '../' . $p['foto_principal'] : '';
            $busqueda = trim(($p['titulo'] ?? '') . ' ' . ($p['codigo'] ?? '') . ' ' . ($p['ciudad'] ?? '') . ' ' . ($p['tipo'] ?? ''));
        ?>
            <article class="admin-prop-card" data-search="<?= e($busqueda) ?>">
                <?php if ($thumb): ?>
                    <img src="<?= e($thumb) ?>" alt="" class="admin-prop-card__thumb">
                <?php else: ?>
                    <span class="admin-prop-card__thumb admin-prop-card__thumb--empty"></span>
                <?php endif; ?>
                <div class="admin-prop-card__body">
                    <div class="admin-prop-card__top">
                        <strong><?= e($p['titulo']) ?></strong>
                        <?php if ((int) ($p['destacada'] ?? 0) === 1): ?>
                            <span class="status status--new">★</span>
                        <?php endif; ?>
                    </div>
                    <p class="admin-prop-card__meta">
                        <?= !empty($p['codigo']) ? e($p['codigo']) . ' · ' : '' ?>
                        <?= e($p['ciudad']) ?> · <?= e(etiquetaOperacion($p['tipo'])) ?>
                    </p>
                    <p class="admin-prop-card__price"><?php renderPrecioDisplay($p); ?></p>
                    <div class="admin-prop-card__foot">
                        <span class="status <?= $activa ? 'status--on' : 'status--off' ?>">
                            <?= $activa ? 'Activa' : 'Inactiva' ?>
                        </span>
                        <?php if (!$soloLectura): ?>
                            <div class="btn-group">
                                <a href="editar-propiedad.php?id=<?= (int) $p['id'] ?>" class="btn btn--ghost btn--sm">Editar</a>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <button type="submit" class="btn btn--ghost btn--sm"><?= $activa ? 'Desactivar' : 'Activar' ?></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="admin-table-wrap admin-table-wrap--desktop">
        <table class="admin-table admin-table--filterable">
            <thead>
                <tr>
                    <th data-filter="none">Foto</th>
                    <th data-filter="date">Fecha</th>
                    <th data-filter-placeholder="Código…">Ref.</th>
                    <th data-filter-placeholder="Título…">Título</th>
                    <th data-filter="select-dynamic">Ciudad</th>
                    <th data-filter="select-dynamic">Tipo</th>
                    <th data-filter-placeholder="Precio…">Precio</th>
                    <th data-filter-placeholder="m²…">Área (total / const.)</th>
                    <th data-filter="select-dynamic">Estado</th>
                    <th data-filter="none">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($propiedades)): ?>
                    <tr><td colspan="10" style="text-align:center;color:var(--muted)">No hay propiedades. <a href="nueva-propiedad.php">Crear la primera</a></td></tr>
                <?php endif; ?>
                <?php foreach ($propiedades as $p):
                    $activa = ((int) ($p['activo'] ?? 1)) === 1;
                    $thumb = $p['foto_principal'] ? '../' . $p['foto_principal'] : '';
                ?>
                    <tr>
                        <td>
                            <?php if ($thumb): ?>
                                <img src="<?= e($thumb) ?>" alt="" class="thumb-sm">
                            <?php else: ?>
                                <span class="thumb-sm" style="display:block;background:#eee"></span>
                            <?php endif; ?>
                        </td>
                        <td class="mono" style="font-size:0.78rem;white-space:nowrap"<?php if (!empty($p['created_at'])): ?> data-filter-value="<?= e(date('Y-m-d', strtotime($p['created_at']))) ?>"<?php endif; ?>>
                            <?php if (!empty($p['created_at'])): ?>
                                <?= e(date('d/m/Y', strtotime($p['created_at']))) ?>
                                <br><small style="color:var(--muted)"><?= e(date('H:i', strtotime($p['created_at']))) ?></small>
                            <?php else: ?>
                                <span style="color:var(--muted)">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($p['codigo'])): ?>
                                <button type="button" class="codigo-copy mono" data-copy="<?= e($p['codigo']) ?>" title="Clic para copiar"><?= e($p['codigo']) ?></button>
                            <?php else: ?>
                                <span class="mono" style="color:var(--muted)">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e($p['titulo']) ?></strong>
                            <?php if ((int) ($p['destacada'] ?? 0) === 1): ?>
                                <span class="status status--new" style="margin-left:0.35rem">★</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($p['ciudad']) ?></td>
                        <td><?= e(etiquetaOperacion($p['tipo'])) ?> · <?= e(etiquetaCategoria($p['categoria'])) ?></td>
                        <td class="mono"><?php renderPrecioDisplay($p); ?></td>
                        <td class="mono area-list-cell"><?= e(textoAreaListadoAdmin($p)) ?></td>
                        <td>
                            <span class="status <?= $activa ? 'status--on' : 'status--off' ?>">
                                <?= $activa ? 'Activa' : 'Inactiva' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($soloLectura): ?>
                                <span style="color:var(--muted);font-size:0.85rem">—</span>
                            <?php else: ?>
                                <div class="btn-group">
                                    <a href="editar-propiedad.php?id=<?= (int) $p['id'] ?>" class="btn btn--ghost btn--sm">Editar</a>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <button type="submit" class="btn btn--ghost btn--sm"><?= $activa ? 'Desactivar' : 'Activar' ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
