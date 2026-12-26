<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Consultas por propiedad';
$navActive = 'consultas';
$mensaje = null;
$error = null;
$GLOBALS['admin_leads'] = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action !== '' && !adminEsAdmin()) {
        $error = 'Solo un administrador puede eliminar registros.';
    } elseif ($action === 'eliminar') {
        $mensaje = adminEliminarLeads($conn, 'consultas_propiedad', [$id]) . ' registro eliminado.';
    } elseif ($action === 'eliminar_spam') {
        $mensaje = adminEliminarLeads($conn, 'consultas_propiedad', adminIdsSpam(adminListarConsultasPropiedad($conn))) . ' registro(s) de spam eliminados.';
    } elseif ($id > 0 && adminMarcarConsultaContactada($conn, $id)) {
        $mensaje = 'Marcado como contactado.';
    } else {
        $error = 'No se pudo actualizar.';
    }
}

$consultas = adminListarConsultasPropiedad($conn);
$idsSpam = adminIdsSpam($consultas);
if (empty($consultas) && !$error) {
    try {
        $conn->query('SELECT 1 FROM consultas_propiedad LIMIT 1');
    } catch (Throwable $e) {
        $error = 'Ejecuta database/consultas_propiedad.sql en MySQL.';
    }
}

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Consultas desde tarjetas</h1>
        <p>Registros del botón «Contactar» en el catálogo</p>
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

<div class="admin-card admin-card--table">
    <div class="admin-table-wrap">
        <table class="admin-table admin-table--filterable admin-table--leads">
            <thead>
                <tr>
                    <th data-filter-placeholder="Cliente o tel…">Contacto</th>
                    <th data-filter="select-dynamic">Alerta</th>
                    <th class="hide-mobile" data-filter-placeholder="Propiedad…">Propiedad</th>
                    <th class="hide-mobile" data-filter="date">Fecha</th>
                    <th class="hide-mobile" data-filter-placeholder="Email…">Email</th>
                    <th data-filter="none" class="col-menu"></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultas)): ?>
                    <tr><td colspan="6" style="text-align:center;color:var(--muted)">Sin consultas aún.</td></tr>
                <?php endif; ?>
                <?php foreach ($consultas as $c):
                    $contactado = (int) ($c['contactado'] ?? 0) === 1;
                    $alerta = $contactado ? 'Contactado' : 'Pendiente';
                    $alertaClass = $contactado ? 'status--on' : 'status--new';
                    $fechaTxt = date('d/m/Y H:i', strtotime($c['created_at']));
                    $origen = 'Tarjeta · ' . ($c['propiedad_titulo'] ?? '');
                ?>
                    <tr class="<?= $contactado ? 'is-read' : 'is-new' ?>">
                        <td data-filter-value="<?= e($c['nombre'] . ' ' . ($c['telefono'] ?? '')) ?>">
                            <strong><?= e($c['nombre']) ?></strong>
                            <?php if (in_array((int) $c['id'], $idsSpam, true)): ?><span class="status status--off">Spam</span><?php endif; ?>
                            <?php if (!empty($c['telefono'])): ?>
                                <small><?= e($c['telefono']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td data-filter-value="<?= e($alerta) ?>">
                            <span class="status <?= $alertaClass ?>"><?= e($alerta) ?></span>
                        </td>
                        <td class="hide-mobile" data-filter-value="<?= e($c['propiedad_titulo'] ?? '') ?>">
                            <?= e($c['propiedad_titulo'] ?? '—') ?>
                        </td>
                        <td class="hide-mobile mono" data-filter-value="<?= e(date('Y-m-d', strtotime($c['created_at']))) ?>">
                            <?= e($fechaTxt) ?>
                        </td>
                        <td class="hide-mobile">
                            <a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a>
                        </td>
                        <td class="col-menu">
                            <button
                                type="button"
                                class="lead-more"
                                data-lead-open
                                data-lead-id="<?= (int) $c['id'] ?>"
                                data-lead-nombre="<?= e($c['nombre']) ?>"
                                data-lead-tipo="<?= e($alerta) ?>"
                                data-lead-tipo-class="<?= e($alertaClass) ?>"
                                data-lead-tel="<?= e($c['telefono'] ?? '') ?>"
                                data-lead-email="<?= e($c['email'] ?? '') ?>"
                                data-lead-fecha="<?= e($fechaTxt) ?>"
                                data-lead-origen="<?= e($origen) ?>"
                                data-lead-mensaje="Consulta desde la tarjeta de la propiedad."
                                data-lead-accion="whatsapp"
                                data-lead-done="<?= $contactado ? '1' : '0' ?>"
                                data-lead-submit="Ya contacté"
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
</div>

<?php
$leadDrawerSubmit = 'Ya contacté';
require __DIR__ . '/includes/lead-drawer.php';
require __DIR__ . '/includes/layout-footer.php';
?>
