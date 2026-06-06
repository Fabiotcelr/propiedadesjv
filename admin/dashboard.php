<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAuth();

$pageTitle = 'Dashboard';
$navActive = 'dashboard';

$usuario = adminSincronizarUsuarioSesion($conn);
if (!$usuario) {
    adminCerrarSesion();
    header('Location: login.php');
    exit;
}

$esAdmin = adminEsAdmin();
$metricas = $esAdmin ? adminMetricas($conn) : [
    'activas' => 0,
    'destacadas' => 0,
    'consultas_pendientes' => 0,
    'consultas_total' => 0,
    'contactos_sin_leer' => 0,
    'contactos_total' => 0,
];

if (!$esAdmin) {
    try {
        $res = $conn->query('SELECT COUNT(*) AS t FROM propiedades WHERE activo = 1 OR activo IS NULL');
        if ($res) {
            $metricas['activas'] = (int) ($res->fetch_assoc()['t'] ?? 0);
        }
        $res = $conn->query('SELECT COUNT(*) AS t FROM contactos WHERE leido = 0');
        if ($res) {
            $metricas['contactos_sin_leer'] = (int) ($res->fetch_assoc()['t'] ?? 0);
        }
        $res = $conn->query('SELECT COUNT(*) AS t FROM contactos');
        if ($res) {
            $metricas['contactos_total'] = (int) ($res->fetch_assoc()['t'] ?? 0);
        }
    } catch (Throwable $e) {
        // tablas opcionales
    }
}

$sinPermiso = isset($_GET['sin_permiso']);

require __DIR__ . '/includes/layout-header.php';
?>

<?php if ($sinPermiso): ?>
    <div class="alert alert--err">No tienes permiso para acceder a esa sección.</div>
<?php endif; ?>

<div class="admin-page-head">
    <div>
        <h1>Dashboard</h1>
        <p>
            <?= e($usuario['nombre']) ?> · <?= e(adminEtiquetaRol()) ?> · <?= e($usuario['email']) ?>
        </p>
    </div>
    <div class="btn-group">
        <a href="cambiar-password.php" class="btn btn--ghost">Cambiar contraseña</a>
        <?php if ($esAdmin): ?>
            <a href="nueva-propiedad.php" class="btn btn--gold">+ Nueva propiedad</a>
        <?php endif; ?>
    </div>
</div>

<div class="metrics-grid">
    <div class="metric-card">
        <span class="metric-card__label">Propiedades activas</span>
        <p class="metric-card__value"><?= (int) $metricas['activas'] ?></p>
    </div>
    <?php if ($esAdmin): ?>
    <div class="metric-card metric-card--gold">
        <span class="metric-card__label">Destacadas</span>
        <p class="metric-card__value"><?= (int) $metricas['destacadas'] ?></p>
    </div>
    <div class="metric-card metric-card--alert">
        <span class="metric-card__label">Consultas sin contactar</span>
        <p class="metric-card__value"><?= (int) $metricas['consultas_pendientes'] ?></p>
    </div>
    <div class="metric-card">
        <span class="metric-card__label">Total consultas tarjetas</span>
        <p class="metric-card__value"><?= (int) $metricas['consultas_total'] ?></p>
    </div>
    <?php endif; ?>
</div>

<div class="metrics-grid" style="margin-top:0">
    <div class="metric-card metric-card--alert">
        <span class="metric-card__label">Mensajes contacto (sin leer)</span>
        <p class="metric-card__value"><?= (int) $metricas['contactos_sin_leer'] ?></p>
    </div>
    <div class="metric-card">
        <span class="metric-card__label">Total mensajes contacto</span>
        <p class="metric-card__value"><?= (int) $metricas['contactos_total'] ?></p>
    </div>
</div>

<?php if ($esAdmin): ?>
<div class="admin-card">
    <h2 class="admin-card__title">Contacto en la web</h2>
    <p class="admin-hint" style="margin-bottom:0.75rem">
        Correo: <strong><?= e(siteEmail()) ?></strong><br>
        WhatsApp: <strong><?= e(sitePhone()) ?></strong>
    </p>
    <a href="configuracion.php" class="btn btn--gold">Editar correo y WhatsApp</a>
</div>
<?php endif; ?>

<div class="admin-card">
    <h2 class="admin-card__title">Accesos rápidos</h2>
    <div class="btn-group">
        <a href="propiedades.php" class="btn btn--navy">Gestionar propiedades</a>
        <a href="contactos.php" class="btn btn--gold">Contactos web</a>
        <?php if ($esAdmin): ?>
            <a href="configuracion.php" class="btn btn--ghost">Configuración sitio</a>
            <a href="consultas-propiedad.php" class="btn btn--ghost">Consultas tarjetas</a>
            <a href="usuarios.php" class="btn btn--ghost">Usuarios</a>
        <?php endif; ?>
        <a href="../index.php" class="btn btn--ghost" target="_blank" rel="noopener">Sitio público</a>
    </div>
</div>

<?php
if ($esAdmin) {
    $ultimasConsultas = array_slice(adminListarConsultasPropiedad($conn), 0, 5);
    if ($ultimasConsultas):
?>
<div class="admin-card">
    <h2 class="admin-card__title">Últimas consultas (tarjetas)</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Propiedad</th>
                    <th>Cliente</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ultimasConsultas as $c): ?>
                    <tr>
                        <td class="mono" style="font-size:0.78rem"><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
                        <td><?= e($c['propiedad_titulo']) ?></td>
                        <td><?= e($c['nombre']) ?></td>
                        <td>
                            <span class="status <?= (int) $c['contactado'] ? 'status--on' : 'status--new' ?>">
                                <?= (int) $c['contactado'] ? 'Contactado' : 'Pendiente' ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p style="margin-top:1rem"><a href="consultas-propiedad.php" class="text-link">Ver todas →</a></p>
</div>
<?php
    endif;
}
?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
