<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Usuarios';
$navActive = 'usuarios';
$mensaje = null;
$error = null;
$usuarioActualId = (int) $_SESSION['admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'promover' && $id > 0) {
        adminPromoverUsuarioAdmin($conn, $id)
            ? $mensaje = 'Usuario promovido a administrador.'
            : $error = 'No se pudo cambiar el rol.';
    } elseif ($action === 'agente_panel' && $id > 0) {
        adminPromoverAgentePanel($conn, $id)
            ? $mensaje = 'Usuario con acceso de agente al panel.'
            : $error = 'No se pudo actualizar el acceso.';
    } elseif ($action === 'eliminar' && $id > 0) {
        $result = adminEliminarUsuario($conn, $id, $usuarioActualId);
        $result['ok']
            ? $mensaje = 'Usuario eliminado.'
            : $error = $result['error'] ?? 'No se pudo eliminar.';
    }
}

$usuarios = adminListarUsuarios($conn);

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Usuarios</h1>
        <p>Cuentas registradas en el sistema</p>
    </div>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Rol</th>
                    <th>Panel</th>
                    <th>Fecha registro</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($usuarios)): ?>
                    <tr><td colspan="7" style="text-align:center;color:var(--muted)">No hay usuarios.</td></tr>
                <?php endif; ?>
                <?php foreach ($usuarios as $u):
                    $esYo = (int) $u['id'] === $usuarioActualId;
                    $rol = (string) ($u['rol'] ?? 'usuario');
                    $panel = (int) ($u['acceso_panel'] ?? 0) === 1;
                    $rolLabel = $rol === 'admin' ? 'Admin' : ($rol === 'agente' ? 'Agente' : 'Usuario');
                ?>
                    <tr>
                        <td>
                            <strong><?= e($u['nombre']) ?></strong>
                            <?php if ($esYo): ?><span class="status status--on" style="margin-left:0.35rem">Tú</span><?php endif; ?>
                        </td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['telefono'] ?? '') !== '' ? e((string) $u['telefono']) : '—' ?></td>
                        <td>
                            <span class="status <?= $rol === 'admin' ? 'status--on' : ($rol === 'usuario' ? 'status--read' : 'status--new') ?>">
                                <?= e($rolLabel) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($panel): ?>
                                <span class="status status--on">Sí</span>
                            <?php else: ?>
                                <span class="status status--off">No</span>
                            <?php endif; ?>
                        </td>
                        <td class="mono" style="font-size:0.78rem">
                            <?= !empty($u['created_at']) ? e(date('d/m/Y H:i', strtotime($u['created_at']))) : '—' ?>
                        </td>
                        <td>
                            <div class="btn-group">
                                <?php if ($rol !== 'admin'): ?>
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="action" value="promover">
                                        <button type="submit" class="btn btn--gold btn--sm">Hacer admin</button>
                                    </form>
                                    <?php if (!$panel): ?>
                                        <form method="post" style="display:inline">
                                            <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="action" value="agente_panel">
                                            <button type="submit" class="btn btn--ghost btn--sm">Acceso agente</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (!$esYo): ?>
                                    <form method="post" style="display:inline" onsubmit="return confirm('¿Eliminar este usuario?');">
                                        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="action" value="eliminar">
                                        <button type="submit" class="btn btn--ghost btn--sm">Eliminar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
