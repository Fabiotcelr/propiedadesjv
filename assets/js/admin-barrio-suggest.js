/**
 * Sugerencias de barrio según ciudad seleccionada
 */
(function () {
    'use strict';

    var barrioInput = document.getElementById('barrio');
    var ciudadSelect = document.getElementById('admin-ciudad');
    if (!barrioInput || !ciudadSelect) {
        return;
    }

    var listId = 'barrio-suggestions-list';
    var wrap = barrioInput.closest('.form-field') || barrioInput.parentElement;
    if (!wrap) {
        return;
    }

    wrap.style.position = 'relative';

    var listEl = document.getElementById(listId);
    if (!listEl) {
        listEl = document.createElement('ul');
        listEl.id = listId;
        listEl.className = 'barrio-suggest';
        listEl.hidden = true;
        wrap.appendChild(listEl);
    }

    var barriosData = {};
    var formBarrios = document.getElementById('admin-form-propiedad');
    try {
        barriosData = JSON.parse((formBarrios && formBarrios.getAttribute('data-barrios')) || '{}');
    } catch (e) {
        barriosData = {};
    }

    function ciudadActual() {
        return (ciudadSelect.value || '').trim();
    }

    function barriosCiudad() {
        var ciudad = ciudadActual();
        if (!ciudad) {
            return [];
        }
        if (barriosData[ciudad]) {
            return barriosData[ciudad];
        }
        var key = ciudad.toLowerCase();
        var found = [];
        Object.keys(barriosData).forEach(function (k) {
            if (k.toLowerCase() === key) {
                found = barriosData[k];
            }
        });
        return found;
    }

    function renderSuggestions(filter) {
        var items = barriosCiudad();
        var q = (filter || '').trim().toLowerCase();
        var matches = items.filter(function (b) {
            return q === '' || b.toLowerCase().indexOf(q) !== -1;
        }).slice(0, 12);

        listEl.innerHTML = '';
        if (matches.length === 0) {
            listEl.hidden = true;
            return;
        }

        matches.forEach(function (barrio) {
            var li = document.createElement('li');
            li.textContent = barrio;
            li.tabIndex = 0;
            li.addEventListener('mousedown', function (e) {
                e.preventDefault();
                barrioInput.value = barrio;
                listEl.hidden = true;
            });
            listEl.appendChild(li);
        });
        listEl.hidden = false;
    }

    barrioInput.addEventListener('focus', function () {
        renderSuggestions(barrioInput.value);
    });

    barrioInput.addEventListener('input', function () {
        renderSuggestions(barrioInput.value);
    });

    barrioInput.addEventListener('blur', function () {
        setTimeout(function () {
            listEl.hidden = true;
        }, 150);
    });

    ciudadSelect.addEventListener('change', function () {
        if (!barrioInput.value) {
            listEl.hidden = true;
        }
    });

    document.addEventListener('click', function (e) {
        if (!wrap.contains(e.target)) {
            listEl.hidden = true;
        }
    });
})();
