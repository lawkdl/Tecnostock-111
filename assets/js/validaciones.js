/**
 * validaciones.js
 * Validación del lado del cliente, reutilizable en cualquier formulario
 * del proyecto: basta con agregarle class="needs-validation" y novalidate.
 *
 * IMPORTANTE: esto es solo comodidad para el usuario (feedback inmediato).
 * La validación que de verdad protege los datos siempre se repite en PHP
 * (ver guardar.php, actualizar.php, procesar_login.php).
 */
(function () {
    'use strict';

    const formularios = document.querySelectorAll('form.needs-validation');

    Array.prototype.forEach.call(formularios, function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!formulario.checkValidity()) {
                evento.preventDefault();
                evento.stopPropagation();

                // Lleva el cursor al primer campo con error
                const primerError = formulario.querySelector(':invalid');
                if (primerError) { primerError.focus(); }
            } else {
                // Evita el doble clic: un movimiento enviado dos veces
                // descontaría el stock dos veces.
                const botones = formulario.querySelectorAll('button[type="submit"]');
                setTimeout(function () {
                    // Si otro script canceló el envío (por ejemplo, el usuario dijo "No" a una
                    // confirmación), el botón debe seguir disponible.
                    if (evento.defaultPrevented) { return; }
                    botones.forEach(function (boton) {
                        boton.dataset.textoOriginal = boton.textContent;
                        boton.disabled = true;
                        boton.textContent = 'Procesando…';
                    });
                }, 0);
            }
            formulario.classList.add('was-validated');
        }, false);
    });

    // Si el usuario vuelve con la flecha "atrás", los botones deben quedar activos otra vez
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[data-texto-original]').forEach(function (boton) {
            boton.disabled = false;
            boton.textContent = boton.dataset.textoOriginal;
        });
    });
})();
