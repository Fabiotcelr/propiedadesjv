/**
 * Admin — departamento → ciudad → barrio (BD + API)
 */
(function () {
    'use strict';

    var wrap = document.querySelector('.js-geografia-admin');
    if (!wrap) {
        return;
    }

    var selDept = document.getElementById('admin-departamento');
    var selCity = document.getElementById('admin-ciudad');
    var selBarrio = document.getElementById('barrio');
    var barrioOtro = document.getElementById('barrio-otro');
    var apiBase = 'api/geografia.php';

    function fetchJson(url) {
        return fetch(url, { credentials: 'same-origin' }).then(function (r) {
            return r.json();
        });
    }

    function dispatchMap(detail) {
        document.dispatchEvent(new CustomEvent('geografia:ubicacion', { detail: detail }));
    }

    function fillSelect(select, items, placeholder, selectedValue, idAttr) {
        select.innerHTML = '';
        var empty = document.createElement('option');
        empty.value = '';
        empty.textContent = placeholder;
        select.appendChild(empty);

        items.forEach(function (item) {
            var opt = document.createElement('option');
            if (item.nombre === '__otro__') {
                opt.value = '__otro__';
                opt.textContent = '— Escribir otro —';
            } else {
                opt.value = item.nombre;
                opt.textContent = item.nombre;
                if (idAttr && item.id) {
                    opt.setAttribute('data-' + idAttr + '-id', String(item.id));
                }
            }
            if (selectedValue && item.nombre === selectedValue) {
                opt.selected = true;
            }
            select.appendChild(opt);
        });
    }

    function loadCiudades(deptId, selectedCity, selectedCityId) {
        if (!deptId) {
            selCity.innerHTML = '<option value="">Seleccione municipio</option>';
            selCity.disabled = true;
            return Promise.resolve();
        }

        return fetchJson(apiBase + '?action=ciudades&departamento_id=' + encodeURIComponent(deptId))
            .then(function (data) {
                if (!data.ok) {
                    return;
                }
                fillSelect(selCity, data.items, 'Seleccione municipio', selectedCity, 'ciudad');
                selCity.disabled = false;

                if (selectedCity && !Array.prototype.some.call(selCity.options, function (o) {
                    return o.value === selectedCity;
                })) {
                    var opt = document.createElement('option');
                    opt.value = selectedCity;
                    opt.textContent = selectedCity;
                    if (selectedCityId) {
                        opt.setAttribute('data-ciudad-id', String(selectedCityId));
                    }
                    opt.selected = true;
                    selCity.appendChild(opt);
                }
            });
    }

    function loadBarrios(ciudadId, selectedBarrio) {
        if (!ciudadId) {
            selBarrio.innerHTML = '<option value="">Seleccione barrio (opcional)</option>';
            selBarrio.disabled = true;
            return Promise.resolve();
        }

        return fetchJson(apiBase + '?action=barrios&ciudad_id=' + encodeURIComponent(ciudadId))
            .then(function (data) {
                if (!data.ok) {
                    return;
                }
                fillSelect(selBarrio, data.items, 'Seleccione barrio (opcional)', selectedBarrio, 'barrio');
                var otro = document.createElement('option');
                otro.value = '__otro__';
                otro.textContent = '— Escribir otro —';
                if (selectedBarrio === '__otro__') {
                    otro.selected = true;
                }
                selBarrio.appendChild(otro);
                selBarrio.disabled = false;

                if (selectedBarrio && selectedBarrio !== '__otro__' && !Array.prototype.some.call(selBarrio.options, function (o) {
                    return o.value === selectedBarrio;
                })) {
                    var opt = document.createElement('option');
                    opt.value = selectedBarrio;
                    opt.textContent = selectedBarrio;
                    opt.selected = true;
                    selBarrio.appendChild(opt);
                }
            });
    }

    function ciudadIdFromSelect() {
        var opt = selCity.options[selCity.selectedIndex];
        if (!opt) {
            return 0;
        }
        return parseInt(opt.getAttribute('data-ciudad-id') || '0', 10);
    }

    function barrioIdFromSelect() {
        var opt = selBarrio.options[selBarrio.selectedIndex];
        if (!opt) {
            return 0;
        }
        return parseInt(opt.getAttribute('data-barrio-id') || '0', 10);
    }

    function notifyCiudad() {
        var id = ciudadIdFromSelect();
        if (!id) {
            return;
        }
        fetchJson(apiBase + '?action=ciudad&id=' + id).then(function (data) {
            if (data.ok && data.ciudad) {
                dispatchMap({
                    lat: data.ciudad.lat,
                    lng: data.ciudad.lng,
                    zoom: 13,
                    source: 'ciudad',
                });
            }
        });
    }

    function notifyBarrio() {
        if (selBarrio.value === '__otro__') {
            if (barrioOtro) {
                barrioOtro.hidden = false;
                barrioOtro.focus();
            }
            return;
        }
        if (barrioOtro) {
            barrioOtro.hidden = true;
            barrioOtro.value = '';
        }

        var id = barrioIdFromSelect();
        if (!id) {
            notifyCiudad();
            return;
        }
        fetchJson(apiBase + '?action=barrio&id=' + id).then(function (data) {
            if (data.ok && data.barrio && data.barrio.lat && data.barrio.lng) {
                dispatchMap({
                    lat: data.barrio.lat,
                    lng: data.barrio.lng,
                    zoom: 16,
                    source: 'barrio',
                });
            } else {
                notifyCiudad();
            }
        });
    }

    selDept.addEventListener('change', function () {
        var deptId = selDept.value;
        loadCiudades(deptId, '', 0).then(function () {
            selBarrio.innerHTML = '<option value="">Seleccione barrio (opcional)</option>';
            selBarrio.disabled = true;
        });
    });

    selCity.addEventListener('change', function () {
        var ciudadId = ciudadIdFromSelect();
        loadBarrios(ciudadId, '').then(notifyCiudad);
        selCity.dispatchEvent(new Event('change', { bubbles: true }));
    });

    selBarrio.addEventListener('change', notifyBarrio);

    var initialCityId = parseInt(wrap.getAttribute('data-ciudad-id') || '0', 10);
    var initialBarrioId = parseInt(wrap.getAttribute('data-barrio-id') || '0', 10);
    var initialCity = selCity.value;
    var initialBarrio = selBarrio.value;

    if (selDept.value) {
        loadCiudades(selDept.value, initialCity, initialCityId).then(function () {
            var cId = ciudadIdFromSelect() || initialCityId;
            if (cId) {
                loadBarrios(cId, initialBarrio).then(function () {
                    if (initialBarrioId) {
                        notifyBarrio();
                    } else if (cId) {
                        notifyCiudad();
                    }
                });
            }
        });
    }
})();
