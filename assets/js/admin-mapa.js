/**
 * Admin — mapa con auto-centrado por ciudad
 */
(function () {
    'use strict';

    var el = document.getElementById('admin-mapa-picker');
    if (!el || typeof L === 'undefined') {
        return;
    }

    var inputLat = document.getElementById('prop-lat');
    var inputLng = document.getElementById('prop-lng');
    var coordsDisplay = document.getElementById('mapa-coords-display');
    var ciudadSelect = document.getElementById('admin-ciudad');

    var centerLat = parseFloat(el.getAttribute('data-center-lat')) || 6.244203;
    var centerLng = parseFloat(el.getAttribute('data-center-lng')) || -75.581212;
    var initialLat = parseFloat(el.getAttribute('data-lat'));
    var initialLng = parseFloat(el.getAttribute('data-lng'));
    var hasInitial = !isNaN(initialLat) && !isNaN(initialLng);
    var userPlacedMarker = hasInitial;

    var ciudades = {};
    try {
        ciudades = JSON.parse(el.getAttribute('data-ciudades') || '{}');
    } catch (e) {
        ciudades = {};
    }

    var colombia = { lat: 4.5709, lng: -74.2973 };

    var map = L.map(el, {
        scrollWheelZoom: true,
        zoomControl: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
    }).addTo(map);

    var marker = null;

    var goldIcon = L.divIcon({
        className: 'mapa-marker-pin',
        html: '<span class="mapa-marker-pin__dot" aria-hidden="true"></span>',
        iconSize: [28, 28],
        iconAnchor: [14, 28],
    });

    function normalizeCity(name) {
        return (name || '').trim().toLowerCase();
    }

    function coordsForCity(name) {
        var key = normalizeCity(name);
        if (!key) {
            return colombia;
        }
        if (ciudades[name]) {
            return ciudades[name];
        }
        var found = null;
        Object.keys(ciudades).some(function (k) {
            if (normalizeCity(k) === key) {
                found = ciudades[k];
                return true;
            }
            return false;
        });
        return found || colombia;
    }

    function updateCoords(lat, lng) {
        if (inputLat) {
            inputLat.value = lat.toFixed(8);
        }
        if (inputLng) {
            inputLng.value = lng.toFixed(8);
        }
        if (inputLat) {
            inputLat.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (coordsDisplay) {
            coordsDisplay.innerHTML =
                'Coordenadas: <strong>' + lat.toFixed(6) + '</strong>, <strong>' + lng.toFixed(6) + '</strong>';
        }
    }

    function setMarker(lat, lng, pan) {
        userPlacedMarker = true;
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { icon: goldIcon, draggable: true }).addTo(map);
            marker.on('dragend', function () {
                var pos = marker.getLatLng();
                updateCoords(pos.lat, pos.lng);
            });
        }
        if (pan) {
            map.setView([lat, lng], Math.max(map.getZoom(), 14));
        }
        updateCoords(lat, lng);
    }

    function centerOnCity(cityName, moveMarker) {
        var c = coordsForCity(cityName);
        map.setView([c.lat, c.lng], cityName ? 13 : 6);
        if (moveMarker || !userPlacedMarker) {
            setMarker(c.lat, c.lng, false);
        }
    }

    function applyGeografiaDetail(detail) {
        if (!detail || detail.lat == null || detail.lng == null) {
            return;
        }
        var zoom = detail.zoom || 13;
        map.setView([detail.lat, detail.lng], zoom);
        setMarker(detail.lat, detail.lng, false);
        if (detail.source === 'barrio') {
            userPlacedMarker = true;
        }
    }

    document.addEventListener('geografia:ubicacion', function (e) {
        applyGeografiaDetail(e.detail || {});
    });

    map.on('click', function (e) {
        setMarker(e.latlng.lat, e.latlng.lng, false);
    });

    if (hasInitial) {
        setMarker(initialLat, initialLng, false);
        map.setView([initialLat, initialLng], 15);
    } else if (ciudadSelect && ciudadSelect.value) {
        centerOnCity(ciudadSelect.value, true);
    } else {
        map.setView([centerLat, centerLng], 12);
    }

    if (ciudadSelect && !document.querySelector('.js-geografia-admin')) {
        ciudadSelect.addEventListener('change', function () {
            centerOnCity(ciudadSelect.value, !userPlacedMarker);
        });
    } else if (ciudadSelect) {
        ciudadSelect.addEventListener('change', function () {
            if (!userPlacedMarker && ciudadSelect.value) {
                centerOnCity(ciudadSelect.value, true);
            }
        });
    }

    setTimeout(function () {
        map.invalidateSize();
    }, 200);
})();
