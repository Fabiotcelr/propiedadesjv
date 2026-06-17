(function () {
    'use strict';

    var form = document.getElementById('admin-form-propiedad');
    if (!form) {
        return;
    }

    var esNueva = form.getAttribute('data-es-nueva') === '1';
    var banner = null;
    var bannerAnchor = document.getElementById('admin-validation-anchor');

    function el(id) {
        return document.getElementById(id);
    }

    function trim(s) {
        return (s || '').trim();
    }

    function precioDigitos() {
        var input = el('precio-input');
        if (!input) {
            return '';
        }
        return (input.value || '').replace(/\D/g, '');
    }

    function contarFotos() {
        var fotos = el('fotos');
        if (!fotos || !fotos.files) {
            return 0;
        }
        var n = 0;
        for (var i = 0; i < fotos.files.length; i++) {
            if (fotos.files[i].name) {
                n++;
            }
        }
        return n;
    }

    function coordsOk() {
        var lat = el('prop-lat');
        var lng = el('prop-lng');
        if (!lat || !lng) {
            return false;
        }
        var la = trim(lat.value);
        var ln = trim(lng.value);
        return la !== '' && ln !== '' && !isNaN(parseFloat(la)) && !isNaN(parseFloat(ln));
    }

    function areaTotalOk() {
        var a = el('area_total_m2');
        if (!a) {
            return false;
        }
        var v = parseFloat(a.value);
        return !isNaN(v) && v > 0;
    }

    function categoriaOk() {
        var cat = el('categoria');
        return cat && cat.value !== '';
    }

    function validar() {
        var errors = {};

        var titulo = el('titulo');
        var t = titulo ? trim(titulo.value) : '';
        if (t === '') {
            errors.titulo = 'El título es obligatorio.';
        } else if (t.length < 10) {
            errors.titulo = 'El título debe tener al menos 10 caracteres.';
        }

        var digits = precioDigitos();
        if (!digits || parseInt(digits, 10) <= 0) {
            errors.precio = 'Indica un precio mayor a 0.';
        } else if (digits.length > 15) {
            errors.precio = 'El precio no puede superar 15 dígitos.';
        }

        var tipo = el('tipo');
        if (!tipo || (tipo.value !== 'venta' && tipo.value !== 'arriendo')) {
            errors.tipo = 'Selecciona venta o arriendo.';
        }

        if (!categoriaOk()) {
            errors.categoria = 'Selecciona una categoría del listado.';
        }

        var ciudad = el('admin-ciudad');
        if (!ciudad || trim(ciudad.value) === '') {
            errors.ciudad = 'Selecciona departamento y municipio.';
        }

        if (!areaTotalOk()) {
            errors.area_total_m2 = 'El área total es obligatoria y debe ser mayor a 0.';
        }

        if (!coordsOk()) {
            var ciudadOk = ciudad && trim(ciudad.value) !== '';
            if (!ciudadOk) {
                errors.ubicacion = 'Selecciona una ciudad o marca la ubicación en el mapa.';
            }
        }

        if (esNueva && contarFotos() < 2) {
            errors.fotos = 'Debes subir al menos 2 imágenes (JPG, PNG o WebP).';
        }

        return errors;
    }

    function fieldWrap(field) {
        if (field === 'ubicacion') {
            return el('admin-mapa-wrap');
        }
        if (field === 'ciudad') {
            var ciudad = el('admin-ciudad');
            return ciudad ? ciudad.closest('.form-field') || ciudad.closest('.colombia-ubicacion__field') : null;
        }
        var node = form.querySelector('[data-validate-field="' + field + '"]');
        if (!node) {
            return null;
        }
        if (node.classList.contains('form-field')) {
            return node;
        }
        return node.closest('.form-field') || node.closest('.form-field--area') || node;
    }

    function setFieldError(field, message) {
        var wrap = fieldWrap(field);
        if (!wrap) {
            return;
        }
        wrap.classList.add('is-invalid');

        var errId = 'error-' + field;
        var errEl = document.getElementById(errId);
        if (!errEl) {
            errEl = document.createElement('p');
            errEl.className = 'field-error';
            errEl.id = errId;
            errEl.setAttribute('role', 'alert');
            wrap.appendChild(errEl);
        }
        errEl.textContent = message;
        errEl.hidden = false;
    }

    function clearFieldError(field) {
        var wrap = fieldWrap(field);
        if (wrap) {
            wrap.classList.remove('is-invalid');
        }
        var errEl = document.getElementById('error-' + field);
        if (errEl) {
            errEl.hidden = true;
        }
        if (field === 'ubicacion') {
            var mapWrap = el('admin-mapa-wrap');
            if (mapWrap) {
                mapWrap.classList.remove('admin-card--invalid');
            }
        }
    }

    function limpiarMarcas() {
        form.querySelectorAll('.is-invalid').forEach(function (n) {
            n.classList.remove('is-invalid');
        });
        var mapWrap = el('admin-mapa-wrap');
        if (mapWrap) {
            mapWrap.classList.remove('admin-card--invalid');
        }
    }

    function aplicarErrores(errors) {
        limpiarMarcas();
        Object.keys(errors).forEach(function (key) {
            setFieldError(key, errors[key]);
            if (key === 'ubicacion') {
                var mapWrap = el('admin-mapa-wrap');
                if (mapWrap) {
                    mapWrap.classList.add('admin-card--invalid');
                }
            }
        });
    }

    function mostrarBanner(errors) {
        var keys = Object.keys(errors);
        if (!keys.length) {
            return;
        }

        if (!banner) {
            banner = document.createElement('div');
            banner.className = 'alert alert--err admin-validation-banner';
            banner.setAttribute('role', 'alert');
            var insertBefore = bannerAnchor || form;
            insertBefore.parentNode.insertBefore(banner, insertBefore);
        }

        var items = keys.map(function (k) {
            return '<li>' + escapeHtml(errors[k]) + '</li>';
        }).join('');
        banner.innerHTML =
            '<strong>No se puede guardar. Corrige ' +
            keys.length +
            ' campo' +
            (keys.length > 1 ? 's' : '') +
            ':</strong><ul>' +
            items +
            '</ul>';
        banner.hidden = false;
        banner.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function ocultarBanner() {
        if (banner) {
            banner.hidden = true;
        }
    }

    function enlazarLimpieza() {
        var selectors =
            '[data-validate-field], #titulo, #precio-input, #tipo, #categoria, #area_total_m2, #admin-ciudad, #admin-departamento, #fotos';
        form.querySelectorAll(selectors).forEach(function (node) {
            var evt = node.type === 'file' || node.tagName === 'SELECT' ? 'change' : 'input';
            node.addEventListener(evt, function () {
                var field = node.getAttribute('data-validate-field') || node.id;
                if (field === 'precio-input') {
                    field = 'precio';
                }
                if (field === 'admin-ciudad') {
                    field = 'ciudad';
                }
                if (field === 'admin-departamento') {
                    return;
                }
                clearFieldError(field);
                if (banner && banner.hidden === false) {
                    var pending = validar();
                    if (Object.keys(pending).length === 0) {
                        ocultarBanner();
                    }
                }
            });
        });

        var lat = el('prop-lat');
        var lng = el('prop-lng');
        if (lat && lng) {
            var clearMap = function () {
                if (coordsOk()) {
                    clearFieldError('ubicacion');
                }
            };
            lat.addEventListener('change', clearMap);
            lng.addEventListener('change', clearMap);
        }
    }

    form.addEventListener('submit', function (e) {
        var errors = validar();
        if (Object.keys(errors).length > 0) {
            e.preventDefault();
            aplicarErrores(errors);
            mostrarBanner(errors);
            var firstErr = form.querySelector('.field-error:not([hidden])');
            if (firstErr) {
                firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        } else {
            ocultarBanner();
        }
    });

    enlazarLimpieza();

    if (form.querySelector('.field-error[role="alert"]')) {
        var topBanner = document.querySelector('.admin-validation-banner');
        if (topBanner) {
            topBanner.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    var unidadSelect = el('unidad_area');
    if (unidadSelect) {
        function syncUnidadLabels() {
            var unit = unidadSelect.value === 'hectareas' ? 'ha' : 'm²';
            form.querySelectorAll('.area-unit-label').forEach(function (node) {
                node.textContent = unit;
            });
        }
        unidadSelect.addEventListener('change', syncUnidadLabels);
        syncUnidadLabels();
    }
})();
