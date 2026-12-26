<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../includes/contratos.php';
adminRequireAuth();

$pageTitle = 'Contratos';
$navActive = 'contratos';
$mensaje = isset($_GET['eliminado']) ? 'Contrato eliminado.' : (isset($_GET['empresa']) ? 'Datos de la empresa guardados. Ya salen en todos los contratos.' : null);
$error = null;
$usuario = (int) $_SESSION['admin'];
$camposEmpresa = [
    'nombre' => ['Nombre comercial', ''],
    'representante' => ['Representante', ''],
    'cedula' => ['Cédula del representante', 'Mientras esté vacía sale una línea para llenar'],
    'nit' => ['NIT', 'Déjalo vacío hasta tenerlo'],
    'direccion' => ['Dirección', ''],
    'matricula' => ['Matrícula de arrendador', 'Si ya la tienes'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['action'] ?? '';
    if (!adminVerifyCsrf()) {
        $error = 'La sesión expiró. Intenta de nuevo.';
    } elseif ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);
        if (contratoObtener($conn, $id, $usuario, adminEsAdmin()) !== null) {
            contratoEliminar($conn, $id);
            header('Location: contratos.php?eliminado=1');
            exit;
        }
        $error = 'No se encontró ese contrato.';
    } elseif ($accion === 'empresa' && adminEsAdmin()) {
        $pares = [];
        foreach (array_keys($camposEmpresa) as $clave) {
            $valor = is_string($_POST[$clave] ?? null) ? $_POST[$clave] : '';
            $pares['contrato_' . $clave] = mb_substr(trim((string) preg_replace('/\p{C}+/u', ' ', mb_scrub($valor, 'UTF-8'))), 0, 200);
        }
        $res = adminGuardarConfigPares($conn, $pares);
        if ($res['ok']) {
            header('Location: contratos.php?empresa=1');
            exit;
        }
        $error = $res['error'] ?? 'No se pudo guardar.';
    }
}

$guardados = [];
try {
    $guardados = contratosListar($conn, $usuario, adminEsAdmin());
} catch (Throwable $ex) {
    error_log('Contratos: ' . $ex->getMessage());
    $error = 'No se pudieron leer los contratos guardados.';
}
$empresa = contratoEmpresa();
$plantillas = contratosDatos()['contratos'];

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1>Contratos</h1>
        <p>Elige uno, llena los datos y descárgalo en PDF o en Word</p>
    </div>
</div>

<?php if ($mensaje): ?><div class="alert alert--ok"><?= e($mensaje) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>

<div class="alert alert--warn">Son modelos de apoyo. Pide a un abogado que los revise antes de usarlos por primera vez.</div>

<div class="contratos-grid">
    <?php foreach ($plantillas as $tipo => $c): ?>
        <section class="admin-card contrato-tarjeta">
            <span class="contrato-tarjeta__servicio"><?= e($c['servicio']) ?></span>
            <h2><?= e($c['titulo']) ?></h2>
            <p class="admin-hint"><?= e($c['uso']) ?></p>
            <a class="btn btn--gold" href="contrato.php?tipo=<?= e($tipo) ?>">Llenar contrato</a>
            <p class="contrato-tarjeta__blanco">En blanco:
                <a href="contrato-descargar.php?tipo=<?= e($tipo) ?>&amp;formato=pdf">PDF</a> ·
                <a href="contrato-descargar.php?tipo=<?= e($tipo) ?>&amp;formato=word">Word</a>
            </p>
        </section>
    <?php endforeach; ?>
</div>

<section class="admin-card">
    <h2 class="admin-card__title">Contratos guardados</h2>
    <?php if ($guardados === []): ?>
        <p class="admin-hint">Aún no hay contratos guardados.</p>
    <?php endif; ?>
    <?php foreach ($guardados as $g): ?>
        <div class="contrato-fila">
            <div>
                <strong><?= e($g['nombre']) ?></strong>
                <span><?= e($plantillas[$g['tipo']]['titulo'] ?? $g['tipo']) ?> · <?= e(date('d/m/Y', strtotime((string) $g['updated_at']))) ?><?= $g['autor'] ? ' · ' . e($g['autor']) : '' ?></span>
            </div>
            <div class="btn-group">
                <a class="btn btn--sm btn--navy" href="contrato.php?id=<?= (int) $g['id'] ?>">Abrir</a>
                <a class="btn btn--sm btn--ghost" href="contrato-descargar.php?id=<?= (int) $g['id'] ?>&amp;formato=pdf">PDF</a>
                <a class="btn btn--sm btn--ghost" href="contrato-descargar.php?id=<?= (int) $g['id'] ?>&amp;formato=word">Word</a>
                <form method="post" onsubmit="return confirm('¿Eliminar este contrato guardado?')">
                    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                    <input type="hidden" name="action" value="eliminar">
                    <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                    <button type="submit" class="btn btn--sm btn--danger">Eliminar</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<?php if (adminEsAdmin()): ?>
<form method="post" class="admin-card">
    <h2 class="admin-card__title">Datos de la empresa en los contratos</h2>
    <p class="admin-hint">Se cambian aquí una sola vez. El teléfono y el correo salen de <a href="configuracion.php">Configuración</a>.</p>
    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
    <input type="hidden" name="action" value="empresa">
    <div class="contrato-campos">
        <?php foreach ($camposEmpresa as $clave => [$etiqueta, $ayuda]): ?>
            <div class="form-field">
                <label for="emp-<?= e($clave) ?>"><?= e($etiqueta) ?></label>
                <input id="emp-<?= e($clave) ?>" name="<?= e($clave) ?>" maxlength="200" value="<?= e($empresa[$clave]) ?>" placeholder="<?= e($ayuda) ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <div class="form-actions"><button type="submit" class="btn btn--gold">Guardar datos</button></div>
</form>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
