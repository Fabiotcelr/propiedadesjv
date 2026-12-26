<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAuth();

$pageTitle = 'Contactos';
$navActive = 'contactos';
$mensaje = null;
$error = null;
$GLOBALS['admin_leads'] = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action !== '' && !adminEsAdmin()) {
        $error = 'Solo un administrador puede eliminar registros.';
    } elseif ($action === 'eliminar') {
        $mensaje = adminEliminarLeads($conn, 'contactos', [$id]) . ' registro eliminado.';
    } elseif ($action === 'eliminar_spam') {
        $mensaje = adminEliminarLeads($conn, 'contactos', adminIdsSpam(adminListarContactos($conn))) . ' registro(s) de spam eliminados.';
    } elseif ($id > 0 && adminMarcarContactoLeido($conn, $id)) {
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

$idsSpam = adminIdsSpam($contactos);
$conteoTodos = count($contactos);
$conteoLlamar = 0;
$conteoHablar = 0;
foreach ($contactos as $c) {
    if (normalizarTipoAccion($c['tipo_accion'] ?? 'contactar') === 'llamar') {
        $conteoLlamar++;
    } else {
        $conteoHablar++;
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Contactos</h1>
        <p>Mensajes del sitio, separados por Llamar y Hablar</p>
    </div>
</div>

<?php if ($idsSpam !== [] && adminEsAdmin()): ?>
    <form method="post" class="alert alert--warn" onsubmit="return confirm('¿Eliminar definitivamente los registros marcados como Spam?')">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <input type="hidden" name="action" value="eliminar_spam">
        <strong><?= count($idsSpam) ?></strong> registro(s) parecen spam.
        <button type="submit" class="btn btn--danger btn--sm">Eliminar spam</button>
    </form>
<?php endif; ?>
<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="crm-chips" data-crm-chips>
    <button type="button" class="crm-chip is-active" data-tipo="">Todos <span><?= (int) $conteoTodos ?></span></button>
    <button type="button" class="crm-chip crm-chip--llamar" data-tipo="llamar">Llamar <span><?= (int) $conteoLlamar ?></span></button>
    <button type="button" class="crm-chip crm-chip--hablar" data-tipo="contactar">Hablar <span><?= (int) $conteoHablar ?></span></button>
</div>

<div class="admin-card admin-card--table">
    <?php if (empty($contactos) && !$error): ?>
        <p style="color:var(--muted);text-align:center;padding:2rem">No hay mensajes aún.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table admin-table--filterable admin-table--leads" id="tabla-contactos">
                <thead>
                    <tr>
                        <th data-filter-placeholder="Nombre o tel…">Contacto</th>
                        <th data-filter="select-dynamic">Alerta</th>
                        <th class="hide-mobile" data-filter="date">Fecha</th>
                        <th class="hide-mobile" data-filter="select-dynamic">Origen</th>
                        <th class="hide-mobile" data-filter="select-dynamic">Estado</th>
                        <th data-filter="none" class="col-menu"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($contactos as $c):
                    $leido = (int) ($c['leido'] ?? 0) === 1;
                    $tipoAccion = normalizarTipoAccion($c['tipo_accion'] ?? 'contactar');
                    $tipoLabel = etiquetaTipoAccion($tipoAccion);
                    $tipoClass = $tipoAccion === 'llamar' ? 'status--call' : 'status--talk';
                    $origen = $c['origen'] === 'propiedad' ? 'Ficha propiedad' : 'Contacto';
                    if (!empty($c['propiedad_titulo'])) {
                        $origen .= ' · ' . $c['propiedad_titulo'];
                    }
                    $fechaTxt = date('d/m/Y H:i', strtotime($c['created_at']));
                ?>
                    <tr class="<?= $leido ? 'is-read' : 'is-new' ?>" data-tipo-accion="<?= e($tipoAccion) ?>">
                        <td data-filter-value="<?= e($c['nombre'] . ' ' . ($c['telefono'] ?? '')) ?>">
                            <strong><?= e($c['nombre']) ?></strong>
                            <?php if (in_array((int) $c['id'], $idsSpam, true)): ?><span class="status status--off">Spam</span><?php endif; ?>
                            <?php if (!empty($c['telefono'])): ?>
                                <small><?= e($c['telefono']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td data-filter-value="<?= e($tipoLabel) ?>">
                            <span class="status <?= $tipoClass ?>"><?= e($tipoLabel) ?></span>
                        </td>
                        <td class="hide-mobile mono" data-filter-value="<?= e(date('Y-m-d', strtotime($c['created_at']))) ?>">
                            <?= e($fechaTxt) ?>
                        </td>
                        <td class="hide-mobile" data-filter-value="<?= e($c['origen'] === 'propiedad' ? 'Ficha propiedad' : 'Contacto') ?>">
                            <?= e($c['origen'] === 'propiedad' ? 'Ficha propiedad' : 'Contacto') ?>
                        </td>
                        <td class="hide-mobile">
                            <span class="status <?= $leido ? 'status--read' : 'status--new' ?>">
                                <?= $leido ? 'Leído' : 'Nuevo' ?>
                            </span>
                        </td>
                        <td class="col-menu">
                            <button
                                type="button"
                                class="lead-more"
                                data-lead-open
                                data-lead-id="<?= (int) $c['id'] ?>"
                                data-lead-nombre="<?= e($c['nombre']) ?>"
                                data-lead-tipo="<?= e($tipoLabel) ?>"
                                data-lead-tipo-class="<?= e($tipoClass) ?>"
                                data-lead-tel="<?= e($c['telefono'] ?? '') ?>"
                                data-lead-email="<?= e($c['email'] ?? '') ?>"
                                data-lead-fecha="<?= e($fechaTxt) ?>"
                                data-lead-origen="<?= e($origen) ?>"
                                data-lead-mensaje="<?= e($c['mensaje'] ?? '') ?>"
                                data-lead-accion="<?= $tipoAccion === 'llamar' ? 'llamar' : 'whatsapp' ?>"
                                data-lead-done="<?= $leido ? '1' : '0' ?>"
                                data-lead-submit="Marcar leído"
                                aria-label="Ver más de <?= e($c['nombre']) ?>"
                            >
                                <span></span><span></span><span></span>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
$leadDrawerSubmit = 'Marcar leído';
require __DIR__ . '/includes/lead-drawer.php';
?>

<script>
(function () {
    var chips = document.querySelector('[data-crm-chips]');
    if (!chips) return;
    chips.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-tipo]');
        if (!btn) return;
        chips.querySelectorAll('[data-tipo]').forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        var tipo = btn.getAttribute('data-tipo');
        document.querySelectorAll('#tabla-contactos tbody tr[data-tipo-accion]').forEach(function (row) {
            var match = tipo === '' || row.getAttribute('data-tipo-accion') === tipo;
            row.hidden = !match;
        });
    });
})();
</script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
