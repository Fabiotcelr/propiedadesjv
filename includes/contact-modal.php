<?php
/** Modal contactar — incluir antes de </body> en footer */
?>
<div class="modal-contact" id="modal-contact" hidden aria-hidden="true">
    <div class="modal-contact__backdrop" data-close-modal></div>
    <div class="modal-contact__dialog" role="dialog" aria-labelledby="modal-contact-title" aria-modal="true">
        <header class="modal-contact__head">
            <div>
                <h2 id="modal-contact-title">Contactar</h2>
                <p class="modal-contact__hint">Estos datos son necesarios para brindarte más detalles del inmueble.</p>
            </div>
            <button type="button" class="modal-contact__close" data-close-modal aria-label="Cerrar">×</button>
        </header>

        <form id="form-contact-modal" class="modal-contact__form" novalidate>
            <input type="hidden" name="propiedad_id" id="modal-propiedad-id" value="">

            <div class="modal-field">
                <label for="modal-nombre">Nombres y apellidos <span class="req">*</span></label>
                <input type="text" id="modal-nombre" name="nombre" required placeholder="Escribe tus nombres" autocomplete="name">
            </div>

            <div class="modal-field">
                <label for="modal-telefono">Número de celular <span class="req">*</span></label>
                <div class="modal-phone">
                    <select id="modal-codigo" name="codigo_pais" aria-label="Código país">
                        <option value="+57" selected>(+57) Colombia</option>
                        <option value="+1">(+1) EE.UU.</option>
                        <option value="+52">(+52) México</option>
                        <option value="+34">(+34) España</option>
                    </select>
                    <input type="tel" id="modal-telefono" name="telefono" required placeholder="Ej: 3002548524" autocomplete="tel">
                </div>
            </div>

            <div class="modal-field">
                <label for="modal-email">Correo electrónico <span class="req">*</span></label>
                <input type="email" id="modal-email" name="email" required placeholder="Ejemplo: nombre@email.com" autocomplete="email">
            </div>

            <label class="modal-check">
                <input type="checkbox" id="modal-politica" name="acepta_politica" value="1" required>
                <span>Acepto el tratamiento de mis datos según la política de privacidad de <?= e(SITE_NAME) ?>.</span>
            </label>

            <p class="modal-contact__msg" id="modal-contact-msg" hidden></p>

            <button type="submit" class="btn btn--contact" id="modal-submit" disabled>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                Contactar
            </button>
        </form>
    </div>
</div>
