<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/../includes/contratos.php';
adminRequireAuth();

$navActive = 'contratos';
$error = null;
$usuario = (int) $_SESSION['admin'];
['contratos' => $plantillas, 'campos' => $campos] = contratosDatos();

$id = (int) ($_GET['id'] ?? 0);
$tipo = is_string($_GET['tipo'] ?? null) ? $_GET['tipo'] : '';
$datos = [];
if ($id > 0) {
    $guardado = contratoObtener($conn, $id, $usuario, adminEsAdmin());
    $tipo = $guardado['tipo'] ?? '';
    $datos = $guardado['datos'] ?? [];
}
if (!isset($plantillas[$tipo])) {
    header('Location: contratos.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = contratoLimpiar($tipo, $_POST);
    if (!adminVerifyCsrf()) {
        $error = 'La sesión expiró. Revisa los datos y guarda de nuevo.';
    } else {
        try {
            $id = contratoGuardar($conn, $id, $tipo, $datos, $usuario);
            $bajar = in_array($_POST['bajar'] ?? '', ['pdf', 'word'], true) ? '&bajar=' . $_POST['bajar'] : '';
            header('Location: contrato.php?id=' . $id . '&ok=1' . $bajar);
            exit;
        } catch (Throwable $ex) {
            error_log('Contratos: ' . $ex->getMessage());
            $error = 'No se pudo guardar el contrato. Intenta de nuevo.';
        }
    }
}

$c = $plantillas[$tipo];
$pageTitle = $c['titulo'];
$doc = contratoArmar($tipo, $datos);
$bajar = $id > 0 && in_array($_GET['bajar'] ?? '', ['pdf', 'word'], true) ? $_GET['bajar'] : '';
$usaInmueble = in_array('inmueble_tipo', array_merge(...array_values($c['campos'])), true);

require __DIR__ . '/includes/layout-header.php';
?>

<div class="admin-page-head">
    <div>
        <h1><?= e($c['titulo']) ?></h1>
        <p><?= e($c['uso']) ?></p>
    </div>
    <a class="btn btn--ghost" href="contratos.php">Volver a contratos</a>
</div>

<?php if (isset($_GET['ok']) && !$error): ?>
    <div class="alert alert--ok">Contrato guardado.
        <a href="contrato-descargar.php?id=<?= $id ?>&amp;formato=pdf"<?= $bajar === 'pdf' ? ' data-bajar' : '' ?>>Descargar PDF</a> ·
        <a href="contrato-descargar.php?id=<?= $id ?>&amp;formato=word"<?= $bajar === 'word' ? ' data-bajar' : '' ?>>Descargar Word</a>
    </div>
<?php endif; ?>
<?php if ($error): ?><div class="alert alert--err"><?= e($error) ?></div><?php endif; ?>
<?php if (!empty($c['aviso'])): ?><div class="alert alert--warn"><?= e($c['aviso']) ?></div><?php endif; ?>

<form method="post" id="contrato-form" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
    <p class="admin-hint">Nada es obligatorio: lo que dejes vacío sale como una línea para llenar a mano.</p>

    <?php foreach ($c['campos'] as $grupo => $lista): ?>
        <section class="admin-card">
            <h2 class="admin-card__title"><?= e($grupo) ?></h2>
            <?php if ($grupo === 'Inmueble' && $usaInmueble): ?>
                <div class="form-field contrato-traer">
                    <label for="traer-inmueble">Traer datos de una propiedad publicada</label>
                    <select id="traer-inmueble">
                        <option value="">Elegir (opcional)</option>
                        <?php foreach (adminListarPropiedades($conn) as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" data-tipo="<?= e(mb_strtolower((string) $p['categoria'])) ?>" data-municipio="<?= e((string) $p['ciudad']) ?>" data-negocio="<?= e((string) $p['tipo']) ?>" data-precio="<?= ($p['moneda'] ?? 'COP') === 'COP' ? (int) $p['precio'] : '' ?>"><?= e(trim(($p['codigo'] ?? '') . ' ' . $p['titulo'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="contrato-campos">
                <?php foreach ($lista as $campo): [$etiqueta, $clase, $extra] = $campos[$campo]; $valor = $datos[$campo] ?? ''; ?>
                    <div class="form-field<?= $clase === 'largo' ? ' form-field--full' : '' ?>">
                        <label for="f-<?= e($campo) ?>"><?= e($etiqueta) ?></label>
                        <?php if ($clase === 'largo'): ?>
                            <textarea id="f-<?= e($campo) ?>" name="<?= e($campo) ?>" rows="4" maxlength="3000" placeholder="<?= e($extra) ?>"><?= e($valor) ?></textarea>
                        <?php elseif ($clase === 'lista'): ?>
                            <select id="f-<?= e($campo) ?>" name="<?= e($campo) ?>">
                                <?php if ($campo !== 'arrienda_quien'): ?><option value="">Dejar en blanco</option><?php endif; ?>
                                <?php foreach ($extra as $v => $texto): ?>
                                    <option value="<?= e($v) ?>"<?= $valor === $v ? ' selected' : '' ?>><?= e($texto) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input id="f-<?= e($campo) ?>" name="<?= e($campo) ?>" maxlength="250" value="<?= e($clase === 'dinero' && $valor !== '' ? strrev(implode('.', str_split(strrev($valor), 3))) : $valor) ?>"
                                type="<?= $clase === 'fecha' ? 'date' : 'text' ?>"<?= $clase === 'dinero' ? ' inputmode="numeric" data-dinero placeholder="Ej.: 1.500.000"' : ($clase === 'numero' ? ' inputmode="decimal"' : '') ?><?= is_string($extra) && $extra !== '' ? ' placeholder="' . e($extra) . '"' : '' ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <div class="form-actions contrato-acciones">
        <button type="submit" class="btn btn--gold" name="bajar" value="pdf">Guardar y descargar PDF</button>
        <button type="submit" class="btn btn--navy" name="bajar" value="word">Guardar y descargar Word</button>
        <button type="submit" class="btn btn--ghost">Solo guardar</button>
    </div>
</form>

<details class="admin-card contrato-vista"<?= $id > 0 ? ' open' : '' ?>>
    <summary>Ver el texto del contrato<?= $id > 0 ? ' guardado' : '' ?></summary>
    <article>
        <h2><?= e($doc['titulo']) ?></h2>
        <?php foreach ($doc['partes'] as [$rol, $texto]): ?><h3><?= e($rol) ?></h3><p><?= e($texto) ?></p><?php endforeach; ?>
        <?php foreach ($doc['clausulas'] as $i => [$titulo, $texto]): ?><h3><?= $i + 1 ?>. <?= e($titulo) ?></h3><p><?= nl2br(e($texto)) ?></p><?php endforeach; ?>
        <p><?= e($doc['cierre']) ?></p>
    </article>
</details>
<script src="../assets/js/admin-contratos.js" defer></script>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
