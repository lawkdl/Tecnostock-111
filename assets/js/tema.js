/**
 * tema.js
 * Modo claro / oscuro.
 *
 *  - Usa el atributo data-bs-theme de Bootstrap 5.3 en la etiqueta <html>.
 *  - Recuerda la elección del usuario en localStorage.
 *  - Si el usuario nunca eligió, sigue la preferencia del sistema operativo.
 *
 * Se carga en el <head> (antes de que se pinte la página) para que no haya
 * un destello blanco al abrir una página estando en modo oscuro.
 */
(function () {
    'use strict';

    var CLAVE = 'tecnostock_tema';
    var raiz = document.documentElement;
    var consultaSistema = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function leerGuardado() {
        try {
            var valor = localStorage.getItem(CLAVE);
            return (valor === 'dark' || valor === 'light') ? valor : null;
        } catch (error) {
            return null; // navegador con el almacenamiento bloqueado: se usa el tema del sistema
        }
    }

    function guardar(tema) {
        try { localStorage.setItem(CLAVE, tema); } catch (error) { /* sin almacenamiento: no pasa nada */ }
    }

    function temaDelSistema() {
        return (consultaSistema && consultaSistema.matches) ? 'dark' : 'light';
    }

    function actualizarBotones(tema) {
        var oscuro = tema === 'dark';
        document.querySelectorAll('[data-alternar-tema]').forEach(function (boton) {
            boton.setAttribute('aria-pressed', oscuro ? 'true' : 'false');
            var icono = boton.querySelector('[data-tema-icono]');
            var texto = boton.querySelector('[data-tema-texto]');
            if (icono) { icono.textContent = oscuro ? '☀️' : '🌙'; }
            if (texto) { texto.textContent = oscuro ? 'Modo claro' : 'Modo oscuro'; }
        });
    }

    function aplicar(tema) {
        raiz.setAttribute('data-bs-theme', tema);
        actualizarBotones(tema);
    }

    // 1) Aplicar de inmediato, antes de que exista el resto de la página
    raiz.setAttribute('data-bs-theme', leerGuardado() || temaDelSistema());

    // 2) Cuando el HTML ya está listo, conectar los botones
    document.addEventListener('DOMContentLoaded', function () {
        actualizarBotones(raiz.getAttribute('data-bs-theme'));

        document.querySelectorAll('[data-alternar-tema]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var nuevo = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                guardar(nuevo);
                aplicar(nuevo);
            });
        });
    });

    // 3) Mientras el usuario no haya elegido, seguir los cambios del sistema
    if (consultaSistema && consultaSistema.addEventListener) {
        consultaSistema.addEventListener('change', function (evento) {
            if (!leerGuardado()) { aplicar(evento.matches ? 'dark' : 'light'); }
        });
    }
})();
