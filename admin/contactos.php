<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAuth();

$pageTitle = 'Contactos';
$navActive = 'contactos';
$mensaje = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && adminMarcarContactoLeido($conn, $id)) {
        $mensaje = 'Mensaje marcado como leído.';
    } else {
        $error = 'No se pudo actualizar. ¿Existe la tabla contactos?';
    }
}

$contactos = [];
try {
    $contactos = adminListarContactos($conn);
} catch (Throwable $e) {
    $error = 'Ejecuta database/tablas_adicionales.sql para crear la tabla contactos.';
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Contactos</h1>
        <p>Mensajes recibidos desde el sitio web</p>
    </div>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card">
    <?php if (empty($contactos) && !$error): ?>
        <p style="color:var(--muted);text-align:center;padding:2rem">No hay mensajes aún.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--filterable admin-table--grouped">
                <thead>
                    <tr>
                        <th data-filter="date">Fecha</th>
                        <th data-filter-placeholder="Nombre…">Nombre</th>
                        <th data-filter-placeholder="Email o tel…">Email / Tel</th>
                        <th data-filter="select-dynamic">Origen</th>
                        <th data-filter="select-dynamic">Estado</th>
                        <th data-filter="none">Acción</th>
                    </tr>
                </thead>
                <?php foreach ($contactos as $c):
                    $leido = (int) ($c['leido'] ?? 0) === 1;
                    $grupo = 'contacto-' . (int) $c['id'];
                    $entryClass = $leido ? 'contact-entry--read' : 'contact-entry--new';
                ?>
                    <tbody class="contact-entry <?= $entryClass ?>" data-filter-group="<?= e($grupo) ?>">
                        <tr class="admin-table__row--data" data-filter-group="<?= e($grupo) ?>">
                            <td class="mono" style="font-size:0.8rem" data-filter-value="<?= e(date('Y-m-d', strtotime($c['created_at']))) ?>">
                                <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?>
                            </td>
                            <td>
                                <strong><?= e($c['nombre']) ?></strong>
                                <?php if (!empty($c['interes'])): ?>
                                    <br><small style="color:var(--muted)"><?= e(ucfirst($c['interes'])) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a>
                                <?php if (!empty($c['telefono'])): ?>
                                    <br><small><?= e($c['telefono']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td data-filter-value="<?= e($c['origen'] === 'propiedad' ? 'Ficha propiedad' : 'Contacto') ?>">
                                <?= e($c['origen'] === 'propiedad' ? 'Ficha propiedad' : 'Contacto') ?>
                                <?php if (!empty($c['propiedad_titulo'])): ?>
                                    <br><small><a href="editar-propiedad.php?id=<?= (int) $c['propiedad_id'] ?>"><?= e($c['propiedad_titulo']) ?></a></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status <?= $leido ? 'status--read' : 'status--new' ?>">
                                    <?= $leido ? 'Leído' : 'Nuevo' ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!$leido): ?>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <button type="submit" class="btn btn--gold btn--sm">Marcar leído</button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr class="admin-table__row--detail" data-filter-group="<?= e($grupo) ?>">
                            <td colspan="6">
                                <div class="contact-msg">
                                    <div class="contact-msg__head">
                                        <span class="contact-msg__icon" aria-hidden="true">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/></svg>
                                        </span>
                                        <span class="contact-msg__label">Mensaje de <strong><?= e($c['nombre']) ?></strong></span>
                                        <span class="contact-msg__meta"><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></span>
                                    </div>
                                    <p class="contact-msg__body"><?= e($c['mensaje']) ?></p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
