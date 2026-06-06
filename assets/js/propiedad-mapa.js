/**
 * Vista pública — zona aproximada (sin marcador exacto)
 */
(function () {
    'use strict';

    var el = document.getElementById('property-map');
    if (!el || typeof L === 'undefined') {
        return;
    }

    var lat = parseFloat(el.getAttribute('data-lat'));
    var lng = parseFloat(el.getAttribute('data-lng'));
    var radius = parseInt(el.getAttribute('data-radius'), 10) || 300;

    if (isNaN(lat) || isNaN(lng)) {
        return;
    }

    var map = L.map(el, {
        scrollWheelZoom: false,
        dragging: true,
        zoomControl: true,
        doubleClickZoom: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 18,
    }).addTo(map);

    L.circle([lat, lng], {
        radius: radius,
        color: '#C9A84C',
        weight: 2,
        opacity: 0.85,
        fillColor: '#1B2B4B',
        fillOpacity: 0.22,
    }).addTo(map);

    map.setView([lat, lng], 15);
    map.fitBounds(L.circle([lat, lng], { radius: radius }).getBounds(), { padding: [24, 24] });

    setTimeout(function () {
        map.invalidateSize();
    }, 200);
})();
