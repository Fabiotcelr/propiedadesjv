/**
 * Admin — selección de ubicación exacta (Leaflet)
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

    var centerLat = parseFloat(el.getAttribute('data-center-lat')) || 6.244203;
    var centerLng = parseFloat(el.getAttribute('data-center-lng')) || -75.581212;
    var initialLat = parseFloat(el.getAttribute('data-lat'));
    var initialLng = parseFloat(el.getAttribute('data-lng'));
    var hasInitial = !isNaN(initialLat) && !isNaN(initialLng);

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
            map.setView([lat, lng], Math.max(map.getZoom(), 15));
        }
        updateCoords(lat, lng);
    }

    map.on('click', function (e) {
        setMarker(e.latlng.lat, e.latlng.lng, false);
    });

    if (hasInitial) {
        setMarker(initialLat, initialLng, false);
        map.setView([initialLat, initialLng], 15);
    } else {
        map.setView([centerLat, centerLng], 12);
    }

    setTimeout(function () {
        map.invalidateSize();
    }, 200);
})();
