<?php
/** Modal Llamar / Hablar — solo ficha de propiedad */
$ficha = $GLOBALS['ficha_contacto'] ?? null;
if (!$ficha) {
    return;
}
?>
<div class="modal-contact" id="modal-ficha-contacto" hidden aria-hidden="true">
    <div class="modal-contact__backdrop" data-close-ficha></div>
    <div class="modal-contact__dialog" role="dialog" aria-labelledby="modal-ficha-title" aria-modal="true">
        <header class="modal-contact__head">
            <div>
                <h2 id="modal-ficha-title">Contactar</h2>
                <p class="modal-contact__hint" id="modal-ficha-hint">Deja tus datos y te contactamos por esta propiedad.</p>
            </div>
            <button type="button" class="modal-contact__close" data-close-ficha aria-label="Cerrar">×</button>
        </header>

        <div class="ficha-modal__acciones" role="group" aria-label="Tipo de contacto">
            <button type="button" class="ficha-modal__chip" data-ficha-tipo="llamar">Llamar</button>
            <button type="button" class="ficha-modal__chip is-active" data-ficha-tipo="contactar">Hablar</button>
        </div>

        <form id="form-ficha-contacto" class="modal-contact__form" novalidate>
            <?php renderAntispam(); ?>
            <input type="hidden" name="propiedad_id" id="ficha-propiedad-id" value="<?= (int) $ficha['id'] ?>">
            <input type="hidden" name="tipo_accion" id="ficha-tipo-accion" value="contactar">

            <div class="modal-field">
                <label for="ficha-nombre">Nombre o nombre y apellido <span class="req">*</span></label>
                <input type="text" id="ficha-nombre" name="nombre" required autocomplete="name" placeholder="Tu nombre">
            </div>
            <div class="modal-field">
                <label for="ficha-email">Correo electrónico <span class="req">*</span></label>
                <input type="email" id="ficha-email" name="email" required autocomplete="email" placeholder="nombre@email.com">
            </div>
            <div class="modal-field">
                <label for="ficha-telefono">Teléfono <span class="req">*</span></label>
                <div class="phone-field">
                    <?php renderSelectCodigoPais('ficha-telefono-codigo'); ?>
                    <input type="tel" id="ficha-telefono" name="telefono" required autocomplete="tel" inputmode="tel" placeholder="300 000 0000">
                </div>
            </div>

            <?php renderAceptaPolitica('ficha-politica'); ?>

            <p class="modal-contact__msg" id="ficha-contacto-msg" hidden></p>

            <button type="submit" class="btn btn--navy" id="ficha-submit" style="width:100%">Enviar</button>
        </form>
    </div>
</div>
