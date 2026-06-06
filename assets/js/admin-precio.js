/**
 * Admin — precio con separador de miles (sin romper selección/copia)
 */
(function () {
    'use strict';

    var input = document.getElementById('precio-input');
    var monedaSelect = document.getElementById('moneda');
    if (!input) {
        return;
    }

    var MAX_DIGITS = 15;
    var placeholders = {
        COP: 'Ej: 450.000.000',
        USD: 'Ej: 120.000',
    };

    function soloDigitos(str) {
        return (str || '').replace(/\D/g, '');
    }

    function formatearMiles(digits) {
        if (!digits) {
            return '';
        }
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function tieneSeleccion() {
        return input.selectionStart !== input.selectionEnd;
    }

    function actualizarPlaceholder() {
        if (!monedaSelect) {
            return;
        }
        var moneda = monedaSelect.value || 'COP';
        input.placeholder = placeholders[moneda] || placeholders.COP;
    }

    function aplicarValor(digits, moverAlFinal) {
        if (digits.length > MAX_DIGITS) {
            digits = digits.slice(0, MAX_DIGITS);
        }
        var formatted = formatearMiles(digits);
        input.value = formatted;
        if (moverAlFinal) {
            try {
                input.setSelectionRange(formatted.length, formatted.length);
            } catch (e) { /* IE */ }
        }
    }

    input.addEventListener('input', function () {
        if (tieneSeleccion()) {
            return;
        }
        var digits = soloDigitos(input.value);
        aplicarValor(digits, true);
    });

    input.addEventListener('blur', function () {
        var digits = soloDigitos(input.value);
        aplicarValor(digits, false);
    });

    input.addEventListener('paste', function (e) {
        e.preventDefault();
        var text = (e.clipboardData || window.clipboardData).getData('text');
        aplicarValor(soloDigitos(text), true);
    });

    if (monedaSelect) {
        monedaSelect.addEventListener('change', actualizarPlaceholder);
        actualizarPlaceholder();
    }

    var form = input.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            input.value = soloDigitos(input.value);
        });
    }
})();
