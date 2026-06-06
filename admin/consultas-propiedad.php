<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Consultas por propiedad';
$navActive = 'consultas';
$mensaje = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0 && adminMarcarConsultaContactada($conn, $id)) {
        $mensaje = 'Marcado como contactado.';
    } else {
        $error = 'No se pudo actualizar.';
    }
}

$consultas = adminListarConsultasPropiedad($conn);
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

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table admin-table--filterable">
            <thead>
                <tr>
                    <th data-filter="date">Fecha</th>
                    <th data-filter-placeholder="Propiedad…">Propiedad</th>
                    <th data-filter-placeholder="Cliente…">Cliente</th>
                    <th data-filter-placeholder="Tel…">Teléfono</th>
                    <th data-filter-placeholder="Email…">Email</th>
                    <th data-filter="select-dynamic">Estado</th>
                    <th data-filter="none">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultas)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--muted)">Sin consultas aún.</td></tr>
                <?php endif; ?>
                <?php foreach ($consultas as $c):
                    $contactado = (int) ($c['contactado'] ?? 0) === 1;
                ?>
                    <tr>
                        <td class="mono" style="font-size:0.78rem" data-filter-value="<?= e(date('Y-m-d', strtotime($c['created_at']))) ?>">
                            <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?>
                        </td>
                        <td>
                            <strong style="font-size:0.85rem"><?= e($c['propiedad_titulo']) ?></strong>
                            <?php if (!empty($c['propiedad_id'])): ?>
                                <br><a href="editar-propiedad.php?id=<?= (int) $c['propiedad_id'] ?>" class="text-link" style="font-size:0.75rem">Ver ficha</a>
                            <?php endif; ?>
                        </td>
                        <td><?= e($c['nombre']) ?></td>
                        <td class="mono" style="font-size:0.8rem"><?= e($c['telefono']) ?></td>
                        <td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></td>
                        <td>
                            <span class="status <?= $contactado ? 'status--on' : 'status--new' ?>">
                                <?= $contactado ? 'Contactado' : 'Pendiente' ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!$contactado): ?>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <button type="submit" class="btn btn--gold btn--sm">Ya contacté</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
