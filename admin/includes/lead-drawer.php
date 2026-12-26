<?php
/** Panel lateral para ver un registro de contacto o consulta */
$leadDrawerSubmit = $leadDrawerSubmit ?? 'Marcar leído';
?>
<div class="lead-drawer" id="lead-drawer" hidden aria-hidden="true">
    <div class="lead-drawer__backdrop" data-lead-close></div>
    <div class="lead-drawer__panel" role="dialog" aria-labelledby="lead-drawer-title" aria-modal="true">
        <header class="lead-drawer__head">
            <div>
                <p class="lead-drawer__kicker" id="lead-drawer-tipo"></p>
                <h2 id="lead-drawer-title">Detalle</h2>
            </div>
            <button type="button" class="lead-drawer__close" data-lead-close aria-label="Cerrar">×</button>
        </header>
        <div class="lead-drawer__body">
            <dl class="lead-drawer__dl">
                <div>
                    <dt>Teléfono</dt>
                    <dd id="lead-drawer-tel">—</dd>
                </div>
                <div>
                    <dt>Correo</dt>
                    <dd id="lead-drawer-email">—</dd>
                </div>
                <div>
                    <dt>Fecha</dt>
                    <dd id="lead-drawer-fecha">—</dd>
                </div>
                <div>
                    <dt>Origen</dt>
                    <dd id="lead-drawer-origen">—</dd>
                </div>
            </dl>
            <div class="lead-drawer__msg">
                <h3>Mensaje</h3>
                <p id="lead-drawer-mensaje">—</p>
            </div>
        </div>
        <footer class="lead-drawer__foot">
            <a id="lead-drawer-action" class="btn btn--lead-action" href="#" hidden>Contactar</a>
            <form method="post" id="lead-drawer-form">
                <input type="hidden" name="csrf" value="<?= e(adminCsrfToken()) ?>">
                <input type="hidden" name="id" id="lead-drawer-id" value="">
                <button type="submit" class="btn btn--gold" id="lead-drawer-submit"><?= e($leadDrawerSubmit) ?></button>
                <?php if (adminEsAdmin()): ?>
                    <button type="submit" class="btn btn--danger" name="action" value="eliminar"
                            onclick="return confirm('¿Eliminar este registro definitivamente?')">Eliminar</button>
                <?php endif; ?>
            </form>
        </footer>
    </div>
</div>
