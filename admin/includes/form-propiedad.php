<?php
/**
 * Formulario crear/editar propiedad
 * @var array $d datos del formulario
 * @var bool $esEdicion
 * @var array $imagenes lista de imágenes (solo edición)
 * @var int|null $propiedadId
 */
require_once __DIR__ . '/../../data/colombia.php';
require_once __DIR__ . '/../../includes/mapa.php';

$d = $d ?? [];
$esEdicion = $esEdicion ?? false;
$imagenes = $imagenes ?? [];
$propiedadId = $propiedadId ?? null;
$fieldErrors = $fieldErrors ?? [];
$inv = static fn (string $f): string => adminInvalidClass($fieldErrors, $f);
?>
<div class="admin-form-grid">
    <div class="admin-card">
        <h2 class="admin-card__title">Información general</h2>
        <?php if ($esEdicion && !empty($d['codigo'])): ?>
        <div class="form-field form-field--full">
            <label>Código de referencia</label>
            <input type="text" readonly value="<?= e($d['codigo']) ?>" class="mono" style="max-width:220px;background:var(--bg)">
            <p class="admin-hint">Obligatorio e inmutable. Para ocultar la propiedad en la web, desmarca «Propiedad activa».</p>
        </div>
        <?php endif; ?>
        <div class="form-row">
            <div class="form-field form-field--full<?= $inv('titulo') ?>">
                <label for="titulo">Título *</label>
                <input type="text" id="titulo" name="titulo" required minlength="10" maxlength="150"
                       data-validate-field="titulo"
                       value="<?= e($d['titulo'] ?? '') ?>">
                <?php adminRenderFieldError($fieldErrors, 'titulo'); ?>
                <p class="admin-hint">Mínimo 10 caracteres.</p>
            </div>
            <div class="form-field form-field--full">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="5"><?= e($d['descripcion'] ?? '') ?></textarea>
            </div>
            <?php
            adminEnqueuePrecio();
            $monedaActual = monedaValida((string) ($d['moneda'] ?? 'COP'));
            $precioVisual = precioFormatoMiles($d['precio'] ?? '');
            ?>
            <div class="form-field form-field--moneda">
                <label for="moneda">Moneda *</label>
                <select id="moneda" name="moneda" required data-validate-field="moneda">
                    <?php foreach (monedas() as $codigo => $etiqueta): ?>
                        <option value="<?= e($codigo) ?>"<?= $monedaActual === $codigo ? ' selected' : '' ?>><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field form-field--precio-input<?= $inv('precio') ?>">
                <label for="precio-input">Precio *</label>
                <input
                    type="text"
                    id="precio-input"
                    name="precio"
                    required
                    inputmode="numeric"
                    autocomplete="off"
                    maxlength="19"
                    placeholder="<?= $monedaActual === 'USD' ? 'Ej: 120.000' : 'Ej: 450.000.000' ?>"
                    value="<?= e($precioVisual) ?>"
                    data-validate-field="precio"
                >
                <?php adminRenderFieldError($fieldErrors, 'precio'); ?>
            </div>
            <div class="form-field<?= $inv('tipo') ?>">
                <label for="tipo">Operación *</label>
                <select id="tipo" name="tipo" required data-validate-field="tipo">
                    <?php foreach (operaciones() as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= ($d['tipo'] ?? 'venta') === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php adminRenderFieldError($fieldErrors, 'tipo'); ?>
            </div>
            <div class="form-field<?= $inv('categoria') ?>">
                <label for="categoria">Categoría *</label>
                <select id="categoria" name="categoria" required data-validate-field="categoria">
                    <?php foreach (categorias() as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= ($d['categoria'] ?? 'apartamento') === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php adminRenderFieldError($fieldErrors, 'categoria'); ?>
            </div>
            <div class="form-field form-field--whatsapp-interno">
                <label for="whatsapp">WhatsApp interno <span class="admin-label-private">(solo admin)</span></label>
                <input type="text" id="whatsapp" name="whatsapp" placeholder="573001234567"
                       autocomplete="off"
                       value="<?= e($d['whatsapp'] ?? '') ?>">
                <p class="admin-hint">No se publica en la web. Los visitantes contactan por el WhatsApp general de la inmobiliaria.</p>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Ubicación y características</h2>
        <div class="form-row">
            <?php
            if (geografiaHasData($conn)) {
                renderGeografiaAdminUbicacion($conn, $d, $fieldErrors);
            } else {
                renderColombiaUbicacion([
                    'prefix' => 'admin',
                    'ciudad' => $d['ciudad'] ?? '',
                    'ciudad_required' => true,
                    'departamento_required' => true,
                    'departamento_empty' => 'Seleccione departamento',
                    'ciudad_empty' => 'Seleccione municipio',
                    'field_class' => 'form-field' . $inv('ciudad'),
                ]);
                adminRenderFieldError($fieldErrors, 'ciudad');
                ?>
                <div class="alert alert--warn" style="margin-top:0.5rem">
                    <a href="importar-geografia.php">Importa la geografía</a> para usar departamentos, ciudades y barrios desde la base de datos.
                </div>
                <?php
            }
            ?>
            <?php if (!geografiaHasData($conn)): ?>
            <div class="form-field form-field--barrio">
                <label for="barrio">Barrio / localidad</label>
                <input type="text" id="barrio" name="barrio" value="<?= e($d['barrio'] ?? '') ?>" autocomplete="off" placeholder="Escribe barrio">
            </div>
            <?php endif; ?>
            <?php
            $unidadArea = adminNormalizarUnidadArea((string) ($d['unidad_area'] ?? 'metros'));
            $areaTotalVal = $d['area_total_m2'] ?? $d['area_m2'] ?? '';
            $areaConstruidaVal = $d['area_construida_m2'] ?? '';
            $unidadLabel = $unidadArea === 'hectareas' ? 'ha' : 'm²';
            ?>
            <div class="form-field">
                <label for="unidad_area">Unidad de área *</label>
                <select id="unidad_area" name="unidad_area" required>
                    <option value="metros"<?= $unidadArea === 'metros' ? ' selected' : '' ?>>Metros cuadrados (m²)</option>
                    <option value="hectareas"<?= $unidadArea === 'hectareas' ? ' selected' : '' ?>>Hectáreas (ha)</option>
                </select>
                <p class="admin-hint">En la web se muestra en m² o ha según el tamaño. En base de datos siempre se guarda en m².</p>
            </div>
            <div class="form-field form-field--full form-areas-group">
                <span class="form-areas-group__title">Áreas del inmueble</span>
                <div class="form-areas-group__grid">
                    <div class="form-field form-field--area<?= $inv('area_total_m2') ?>">
                        <label for="area_total_m2" id="label-area-total">Área total del terreno (<span class="area-unit-label"><?= e($unidadLabel) ?></span>) *</label>
                        <div class="input-area-wrap">
                            <input type="number" id="area_total_m2" name="area_total_m2"
                                   min="0.01" step="0.01" placeholder="Ej. 200" required
                                   data-validate-field="area_total_m2"
                                   value="<?= e($areaTotalVal !== '' && $areaTotalVal !== null ? (string) $areaTotalVal : '') ?>">
                            <span class="input-area-wrap__unit area-unit-label" aria-hidden="true"><?= e($unidadLabel) ?></span>
                        </div>
                        <?php adminRenderFieldError($fieldErrors, 'area_total_m2'); ?>
                    </div>
                    <div class="form-field form-field--area">
                        <label for="area_construida_m2" id="label-area-const">Área construida (<span class="area-unit-label"><?= e($unidadLabel) ?></span>)</label>
                        <div class="input-area-wrap">
                            <input type="number" id="area_construida_m2" name="area_construida_m2"
                                   min="0" step="0.01" placeholder="Ej. 120"
                                   value="<?= e($areaConstruidaVal !== '' && $areaConstruidaVal !== null ? (string) $areaConstruidaVal : '') ?>">
                            <span class="input-area-wrap__unit area-unit-label" aria-hidden="true"><?= e($unidadLabel) ?></span>
                        </div>
                    </div>
                </div>
                <p class="admin-hint">El área total es obligatoria. Si usas hectáreas, se convertirán a m² al guardar (1 ha = 10.000 m²).</p>
            </div>
            <div class="form-field">
                <label for="habitaciones">Habitaciones</label>
                <input type="number" id="habitaciones" name="habitaciones" min="0"
                       value="<?= e((string) ($d['habitaciones'] ?? '')) ?>">
            </div>
            <div class="form-field">
                <label for="banos">Baños</label>
                <input type="number" id="banos" name="banos" min="0"
                       value="<?= e((string) ($d['banos'] ?? '')) ?>">
            </div>
            <div class="form-field">
                <label for="parqueadero">Parqueadero(s)</label>
                <input type="number" id="parqueadero" name="parqueadero" min="0"
                       value="<?= e((string) ($d['parqueadero'] ?? '')) ?>">
            </div>
            <div class="form-field">
                <label for="estrato">Estrato</label>
                <input type="number" id="estrato" name="estrato" min="1" max="6"
                       value="<?= e((string) ($d['estrato'] ?? '')) ?>">
            </div>
        </div>
    </div>

    <?php
    $mapaInvalid = isset($fieldErrors['ubicacion']) ? ' admin-card--invalid' : '';
    renderMapaAdminPicker($d, ['card_class' => 'admin-card admin-card--map' . $mapaInvalid]);
    adminRenderFieldError($fieldErrors, 'ubicacion');
    ?>

    <div class="admin-card">
        <h2 class="admin-card__title">Publicación</h2>
        <div class="form-checks">
            <label class="form-check">
                <input type="checkbox" name="activo" value="1"<?= ($d['activo'] ?? 1) ? ' checked' : '' ?>>
                <span>Propiedad activa (visible en la web)</span>
            </label>
            <label class="form-check">
                <input type="checkbox" name="destacada" value="1"<?= ($d['destacada'] ?? 0) ? ' checked' : '' ?>>
                <span>Destacada en el carrusel del inicio (hasta <?= (int) PROPS_FEATURED ?> visibles)</span>
            </label>
        </div>
    </div>

    <div class="admin-card">
        <h2 class="admin-card__title">Fotos</h2>
        <p class="admin-hint">Se guardan en <code>uploads/propiedades/{código JV}/</code> (ej. <code>JV-26A4821</code>). Formatos: JPG, PNG, WebP. Máx. <?= (int) ADMIN_MAX_FOTOS_PROPIEDAD ?> fotos. La primera será la portada.<?= $esEdicion ? '' : ' <strong>Mínimo 2 imágenes.</strong>' ?></p>
        <div class="form-field<?= $inv('fotos') ?>" data-validate-field="fotos">
            <label for="fotos"><?= $esEdicion ? 'Agregar más fotos' : 'Subir fotos *' ?></label>
            <input type="file" id="fotos" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple<?= $esEdicion ? '' : ' data-min-files="2"' ?>>
            <?php adminRenderFieldError($fieldErrors, 'fotos'); ?>
        </div>
        <?php if ($esEdicion && $imagenes): ?>
            <div class="admin-thumbs">
                <?php foreach ($imagenes as $img): ?>
                    <div class="admin-thumb">
                        <img src="../<?= e($img['ruta']) ?>" alt="">
                        <?php if ((int) $img['es_principal'] === 1): ?>
                            <span class="admin-thumb__badge">Portada</span>
                        <?php endif; ?>
                        <a href="editar-propiedad.php?id=<?= (int) $propiedadId ?>&eliminar_imagen=<?= (int) $img['id'] ?>"
                           class="admin-thumb__del"
                           onclick="return confirm('¿Eliminar esta imagen?')">×</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
