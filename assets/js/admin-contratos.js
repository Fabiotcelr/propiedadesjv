(function () {
    'use strict';
    const form = document.getElementById('contrato-form');
    if (!form) return;
    const campo = (nombre) => form.elements.namedItem(nombre);
    const miles = (v) => v.replace(/\D/g, '').replace(/^0+/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    form.querySelectorAll('[data-dinero]').forEach((el) => {
        el.addEventListener('input', () => { el.value = miles(el.value); });
    });

    // Si arrienda la empresa, sus datos ya están guardados: no se piden los del arrendador.
    const quien = campo('arrienda_quien');
    if (quien) {
        const ajustar = () => ['nombre', 'documento', 'direccion', 'telefono', 'correo'].forEach((c) => {
            campo('arrendador_' + c).closest('.form-field').hidden = quien.value === 'empresa';
        });
        quien.addEventListener('change', ajustar);
        ajustar();
    }

    const traer = document.getElementById('traer-inmueble');
    if (traer) {
        traer.addEventListener('change', () => {
            const d = traer.selectedOptions[0].dataset;
            if (!traer.value) return;
            campo('inmueble_tipo').value = d.tipo || '';
            campo('inmueble_municipio').value = d.municipio || '';
            const destino = campo(d.negocio === 'arriendo' ? 'canon' : 'precio');
            if (destino && d.precio) destino.value = miles(d.precio);
        });
    }

    const bajar = document.querySelector('[data-bajar]');
    if (bajar) {
        history.replaceState(null, '', location.href.replace(/&bajar=\w+/, ''));
        bajar.click();
    }
})();
