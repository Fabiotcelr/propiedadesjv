/**
 * Departamento → municipio (data/colombia.json)
 */
(function () {
    'use strict';

    var dataEl = document.getElementById('colombia-json-data');
    if (!dataEl) {
        return;
    }

    var data;
    try {
        data = JSON.parse(dataEl.textContent);
    } catch (e) {
        return;
    }

    if (!Array.isArray(data)) {
        return;
    }

    function norm(s) {
        return (s || '').toLowerCase().trim();
    }

    function findDeptForCity(city) {
        var target = norm(city);
        if (!target) {
            return '';
        }
        for (var i = 0; i < data.length; i++) {
            var ciudades = data[i].ciudades || [];
            for (var j = 0; j < ciudades.length; j++) {
                if (norm(ciudades[j]) === target) {
                    return data[i].departamento || '';
                }
            }
        }
        return '';
    }

    function findDeptEntry(name) {
        var target = norm(name);
        for (var i = 0; i < data.length; i++) {
            if (norm(data[i].departamento) === target) {
                return data[i];
            }
        }
        return null;
    }

    function cityInDept(city, entry) {
        if (!entry || !city) {
            return false;
        }
        var target = norm(city);
        var list = entry.ciudades || [];
        for (var i = 0; i < list.length; i++) {
            if (norm(list[i]) === target) {
                return true;
            }
        }
        return false;
    }

    function fillCiudades(selectCiudad, deptName, selectedCity) {
        var placeholder = selectCiudad.getAttribute('data-placeholder') || 'Seleccione…';
        selectCiudad.innerHTML = '';
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        selectCiudad.appendChild(empty);

        if (!deptName) {
            selectCiudad.disabled = true;
            return;
        }

        var entry = findDeptEntry(deptName);
        if (!entry) {
            selectCiudad.disabled = true;
            return;
        }

        selectCiudad.disabled = false;
        var list = entry.ciudades || [];
        var hasSelected = false;

        for (var i = 0; i < list.length; i++) {
            var opt = document.createElement('option');
            opt.value = list[i];
            opt.textContent = list[i];
            if (selectedCity && norm(list[i]) === norm(selectedCity)) {
                opt.selected = true;
                hasSelected = true;
            }
            selectCiudad.appendChild(opt);
        }

        if (selectedCity && !hasSelected && !cityInDept(selectedCity, entry)) {
            var custom = document.createElement('option');
            custom.value = selectedCity;
            custom.textContent = selectedCity;
            custom.selected = true;
            selectCiudad.appendChild(custom);
        }
    }

    function initWrap(wrap) {
        var selDept = wrap.querySelector('[data-colombia="departamento"]');
        var selCity = wrap.querySelector('[data-colombia="ciudad"]');
        if (!selDept || !selCity) {
            return;
        }

        var initialCity = wrap.getAttribute('data-ciudad') || '';
        var initialDept = wrap.getAttribute('data-departamento') || '';
        if (!initialDept && initialCity) {
            initialDept = findDeptForCity(initialCity);
            if (initialDept) {
                selDept.value = initialDept;
            }
        }

        fillCiudades(selCity, initialDept || selDept.value, initialCity);

        selDept.addEventListener('change', function () {
            fillCiudades(selCity, selDept.value, '');
            selCity.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    function boot() {
        document.querySelectorAll('.js-colombia-ubicacion').forEach(initWrap);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
