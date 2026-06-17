<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminRequireAdmin();

$pageTitle = 'Importar propiedades';
$navActive = 'importar';
$error = null;
$preview = null;
$importResult = null;
$step = 'upload';
$showDuplicateConfirm = false;
$duplicadosCount = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && adminVerifyCsrf()) {
    $action = $_POST['action'] ?? 'upload';

    if ($action === 'upload') {
        if (empty($_FILES['archivo']['tmp_name']) || !is_uploaded_file($_FILES['archivo']['tmp_name'])) {
            $error = 'Selecciona un archivo Excel o CSV.';
        } else {
            $nombre = (string) ($_FILES['archivo']['name'] ?? '');
            $parsed = adminImportLeerArchivo($_FILES['archivo']['tmp_name'], $nombre);
            if (!$parsed['ok']) {
                $error = $parsed['error'] ?? 'Error al leer el archivo.';
            } else {
                $preview = [];
                foreach ($parsed['rows'] as $row) {
                    $validacion = adminImportCsvValidarFila($row);
                    $similar = null;
                    if ($validacion['ok'] && !empty($validacion['data'])) {
                        $similar = adminBuscarPropiedadSimilar($conn, $validacion['data']);
                    }
                    $preview[] = [
                        'fila' => (int) ($row['_fila'] ?? 0),
                        'raw' => $row,
                        'ok' => $validacion['ok'],
                        'errors' => $validacion['errors'] ?? [],
                        'data' => $validacion['data'] ?? null,
                        'similar' => $similar,
                    ];
                }
                $_SESSION['import_preview'] = $preview;
                $step = 'preview';
            }
        }
    } elseif ($action === 'confirm') {
        $preview = $_SESSION['import_preview'] ?? null;
        $confirmDuplicados = !empty($_POST['confirmar_duplicados']);
        if (!$preview) {
            $error = 'La vista previa expiró. Vuelve a subir el archivo.';
        } else {
            $duplicadosCount = 0;
            foreach ($preview as $item) {
                if ($item['ok'] && !empty($item['similar'])) {
                    $duplicadosCount++;
                }
            }
            if ($duplicadosCount > 0 && !$confirmDuplicados) {
                $step = 'preview';
                $showDuplicateConfirm = true;
            } else {
                $filasValidas = [];
                foreach ($preview as $item) {
                    if ($item['ok'] && !empty($item['data'])) {
                        $filasValidas[] = $item['data'];
                    }
                }
                if ($filasValidas === []) {
                    $error = 'No hay filas válidas para importar.';
                } else {
                    $result = adminImportCsvGuardarFilas($conn, $filasValidas);
                    unset($_SESSION['import_preview']);
                    $_SESSION['import_creadas'] = $result['creadas'];
                    $importResult = $result;
                    $step = 'done';
                }
            }
        }
    } elseif ($action === 'cancel') {
        unset($_SESSION['import_preview']);
        header('Location: importar-propiedades.php');
        exit;
    }
} elseif (!empty($_SESSION['import_preview'])) {
    $preview = $_SESSION['import_preview'];
    $step = 'preview';
}

require __DIR__ . '/includes/layout-header.php';

$validas = 0;
$invalidas = 0;
$similares = 0;
if ($preview) {
    foreach ($preview as $item) {
        if ($item['ok']) {
            $validas++;
            if (!empty($item['similar'])) {
                $similares++;
            }
        } else {
            $invalidas++;
        }
    }
}
?>

<div class="admin-page-head">
    <div>
        <h1>Importar propiedades</h1>
        <p>Carga varias propiedades desde Excel y luego sube las fotos por lote</p>
    </div>
    <div class="btn-group">
        <a href="descargar-plantilla.php" class="btn btn--ghost">Descargar plantilla Excel</a>
        <a href="propiedades.php" class="btn btn--ghost">Volver al listado</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert--err"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($step === 'upload'): ?>
    <div class="admin-card admin-import-help">
        <h2 class="admin-card__title">Paso 1 — Subir Excel</h2>
        <ol class="admin-import-steps">
            <li>Descarga la <a href="descargar-plantilla.php">plantilla Excel (.xlsx)</a> con listas desplegables y validación.</li>
            <li>Completa la hoja <strong>Propiedades</strong> (una fila por inmueble). La fila 2 es un ejemplo.</li>
            <li>Usa <strong>unidad_area</strong>: <code>metros</code> o <code>hectareas</code> (1 ha = 10.000 m²).</li>
            <li>Sube el archivo .xlsx o .csv. Verás vista previa antes de guardar.</li>
        </ol>
        <p class="admin-hint">Columnas con * son obligatorias. Ver hoja oculta «Opciones» solo como referencia.</p>
    </div>

    <form method="post" enctype="multipart/form-data" class="admin-card">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <input type="hidden" name="action" value="upload">
        <div class="form-field">
            <label for="archivo">Archivo Excel o CSV *</label>
            <input type="file" id="archivo" name="archivo" accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn--gold">Analizar archivo</button>
        </div>
    </form>

<?php elseif ($step === 'preview' && $preview): ?>
    <div class="admin-card">
        <h2 class="admin-card__title">Paso 2 — Vista previa</h2>
        <p class="admin-hint">
            <strong><?= (int) $validas ?></strong> fila(s) válida(s) ·
            <strong><?= (int) $invalidas ?></strong> con error(es)
            <?php if ($similares > 0): ?> · <strong><?= (int) $similares ?></strong> posible(s) duplicado(s)<?php endif; ?>.
        </p>
    </div>

    <?php if ($showDuplicateConfirm): ?>
        <div class="alert alert--warn admin-duplicate-banner">
            <p><strong><?= (int) $duplicadosCount ?> propiedad(es) similares a registros existentes.</strong></p>
            <p class="admin-hint">Revisa las filas marcadas como «Similar». Puedes cancelar o importar de todas formas.</p>
        </div>
    <?php endif; ?>

    <div class="admin-card admin-table-wrap">
        <table class="admin-table admin-import-preview">
            <thead>
                <tr>
                    <th>Fila</th>
                    <th>Estado</th>
                    <th>Título</th>
                    <th>Precio</th>
                    <th>Área</th>
                    <th>Ciudad</th>
                    <th>Detalle</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($preview as $item): ?>
                    <?php
                    $rowClass = $item['ok'] ? 'is-ok' : 'is-error';
                    if ($item['ok'] && !empty($item['similar'])) {
                        $rowClass = 'is-warn';
                    }
                    ?>
                    <tr class="<?= e($rowClass) ?>">
                        <td class="mono"><?= (int) $item['fila'] ?></td>
                        <td>
                            <?php if (!$item['ok']): ?>
                                <span class="badge badge--err">Error</span>
                            <?php elseif (!empty($item['similar'])): ?>
                                <span class="badge badge--warn">Similar</span>
                            <?php else: ?>
                                <span class="badge badge--ok">OK</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($item['raw']['titulo'] ?? '') ?></td>
                        <td class="mono">
                            <?php if ($item['ok'] && !empty($item['data'])): ?>
                                <?= e(formatoPrecioMoneda($item['data'])) ?>
                            <?php else: ?>
                                <?= e($item['raw']['precio'] ?? '') ?>
                            <?php endif; ?>
                        </td>
                        <td class="mono">
                            <?php if ($item['ok'] && !empty($item['data']['area_total_m2'])): ?>
                                <?= e(formatoAreaPublica((float) $item['data']['area_total_m2']) ?? '') ?>
                            <?php else: ?>
                                <?= e($item['raw']['area_total'] ?? $item['raw']['area_total_m2'] ?? '') ?>
                                <?= e($item['raw']['unidad_area'] ?? '') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= e($item['raw']['ciudad'] ?? '') ?></td>
                        <td>
                            <?php if (!$item['ok']): ?>
                                <ul class="admin-import-errors">
                                    <?php foreach ($item['errors'] as $err): ?>
                                        <li><?= e($err) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php elseif (!empty($item['similar'])): ?>
                                <span class="admin-import-similar">
                                    Similar a: <strong><?= e($item['similar']['titulo'] ?? '') ?></strong>
                                    <span class="mono">(<?= e($item['similar']['codigo'] ?? '') ?>)</span>
                                    · <a href="editar-propiedad.php?id=<?= (int) ($item['similar']['id'] ?? 0) ?>" target="_blank" rel="noopener">Ver</a>
                                </span>
                            <?php else: ?>
                                <span class="admin-hint">Código JV- automático · mapa en centro de ciudad</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <form method="post" class="form-actions">
        <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
        <?php if ($validas > 0): ?>
            <input type="hidden" name="action" value="confirm">
            <?php if ($showDuplicateConfirm): ?>
                <input type="hidden" name="confirmar_duplicados" value="1">
                <button type="submit" class="btn btn--gold">Importar de todas formas (<?= (int) $validas ?>)</button>
            <?php else: ?>
                <button type="submit" class="btn btn--gold">Confirmar e importar <?= (int) $validas ?> propiedad(es)</button>
            <?php endif; ?>
        <?php endif; ?>
        <button type="submit" name="action" value="cancel" class="btn btn--ghost">Cancelar</button>
    </form>

<?php elseif ($step === 'done' && $importResult): ?>
    <div class="alert alert--ok">
        <strong>Importación completada.</strong>
        Se crearon <?= count($importResult['creadas']) ?> propiedad(es).
    </div>

    <?php if (!empty($importResult['errores'])): ?>
        <div class="alert alert--err">
            <ul>
                <?php foreach ($importResult['errores'] as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($importResult['creadas'])): ?>
        <div class="admin-card">
            <h2 class="admin-card__title">Propiedades creadas</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Título</th>
                            <th>Carpeta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($importResult['creadas'] as $p): ?>
                            <tr>
                                <td class="mono"><?= e($p['codigo']) ?></td>
                                <td><?= e($p['titulo']) ?></td>
                                <td class="mono" style="font-size:0.8rem">uploads/propiedades/<?= e(adminSanitizarCodigoCarpeta($p['codigo'])) ?>/</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="form-actions" style="margin-top:1.25rem">
                <a href="subir-fotos-lote.php" class="btn btn--gold">Subir fotos por lote</a>
                <a href="importar-propiedades.php" class="btn btn--ghost">Importar otro archivo</a>
                <a href="propiedades.php" class="btn btn--ghost">Ir al listado</a>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout-footer.php'; ?>
