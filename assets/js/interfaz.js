/**
 * interfaz.js
 * Pequeños comportamientos de la interfaz, activados con atributos data-*
 * para no escribir JavaScript dentro del HTML:
 *
 *   data-mostrar-clave="#idDelCampo"   botón que muestra/oculta una contraseña
 *   data-confirmar="¿Seguro?"          en un <form>: pide confirmación antes de enviar
 *   #formMasivo                        listado de productos: selección múltiple + movimiento masivo
 *   data-aplicar-a-todos="columna"     en editar_multiple.php: copia un valor a toda la columna
 *   data-stock-nuevo / data-accion-stock  en editar_stock.php: vista previa del cambio y ajuste rápido
 */
(function () {
    'use strict';

    // --- Mostrar / ocultar contraseña -------------------------------------
    document.querySelectorAll('[data-mostrar-clave]').forEach(function (boton) {
        var campo = document.querySelector(boton.getAttribute('data-mostrar-clave'));
        if (!campo) { return; }

        boton.addEventListener('click', function () {
            var estabaOculta = campo.type === 'password';
            campo.type = estabaOculta ? 'text' : 'password';
            boton.textContent = estabaOculta ? 'Ocultar' : 'Mostrar';
            boton.setAttribute('aria-pressed', estabaOculta ? 'true' : 'false');
        });
    });

    // --- Confirmación antes de enviar un formulario -------------------------
    document.querySelectorAll('form[data-confirmar]').forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!window.confirm(formulario.getAttribute('data-confirmar'))) {
                evento.preventDefault();
            }
        });
    });
    // --- Selección múltiple de productos (listado) --------------------------
    // Las casillas están en la tabla y pertenecen al formulario #formMasivo
    // mediante el atributo form="formMasivo".
    var formMasivo = document.getElementById('formMasivo');

    if (formMasivo) {
        var marcarTodos = document.getElementById('marcarTodos');
        var contador = document.getElementById('contadorSel');
        var botonMasivo = document.getElementById('botonMasivo');
        var quitar = document.getElementById('quitarSeleccion');

        var casillas = function () {
            return Array.prototype.slice.call(document.querySelectorAll('.fila-check:not(:disabled)'));
        };
        var marcadas = function () {
            return casillas().filter(function (c) { return c.checked; });
        };

        var actualizarSeleccion = function () {
            var total = casillas().length;
            var n = marcadas().length;

            contador.textContent = n;
            formMasivo.classList.toggle('d-none', n === 0);
            botonMasivo.disabled = (n === 0);

            if (marcarTodos) {
                marcarTodos.checked = (total > 0 && n === total);
                marcarTodos.indeterminate = (n > 0 && n < total);
            }
            casillas().forEach(function (c) {
                var fila = c.closest('tr');
                if (fila) { fila.classList.toggle('fila-seleccionada', c.checked); }
            });
        };

        casillas().forEach(function (c) { c.addEventListener('change', actualizarSeleccion); });

        if (marcarTodos) {
            marcarTodos.addEventListener('change', function () {
                casillas().forEach(function (c) { c.checked = marcarTodos.checked; });
                actualizarSeleccion();
            });
        }

        // Botones que abren una pantalla de edición con los productos marcados
        // (data-ir-a="editar_stock.php" o "editar_multiple.php")
        document.querySelectorAll('[data-ir-a]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var seleccion = marcadas();
                if (seleccion.length === 0) { return; }
                var consulta = seleccion.map(function (c) {
                    return 'ids[]=' + encodeURIComponent(c.value);
                }).join('&');
                window.location.href = boton.getAttribute('data-ir-a') + '?' + consulta;
            });
        });

        if (quitar) {
            quitar.addEventListener('click', function () {
                casillas().forEach(function (c) { c.checked = false; });
                actualizarSeleccion();
            });
        }

        // Confirmación explícita: un movimiento masivo afecta a varios productos a la vez
        formMasivo.addEventListener('submit', function (evento) {
            var n = marcadas().length;
            var tipo = document.getElementById('tipo_masivo').value;
            var cantidad = document.getElementById('cantidad_masiva').value;

            if (n === 0) { evento.preventDefault(); return; }
            if (!formMasivo.checkValidity()) { return; } // validaciones.js muestra los errores

            var texto = '¿Registrar una ' + tipo + ' de ' + cantidad + ' unidad(es) en cada uno de los ' +
                        n + ' producto(s) seleccionado(s)?';
            if (!window.confirm(texto)) { evento.preventDefault(); }
        });

        // El navegador puede restaurar casillas marcadas al volver con "atrás"
        window.addEventListener('pageshow', actualizarSeleccion);
        actualizarSeleccion();
    }
    // --- Edición múltiple: copiar un valor a toda una columna ---------------
    document.querySelectorAll('[data-aplicar-a-todos]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var columna = boton.getAttribute('data-aplicar-a-todos');
            var origen = document.querySelector('[data-origen-columna="' + columna + '"]');
            if (!origen || origen.value === '') { return; }

            document.querySelectorAll('[data-columna="' + columna + '"]').forEach(function (campo) {
                campo.value = origen.value;
            });
        });
    });
    // --- Editar stock: vista previa del cambio y ajuste rápido ---------------
    var camposStock = document.querySelectorAll('[data-stock-nuevo]');

    if (camposStock.length > 0) {
        var actualizarFila = function (campo) {
            var id = campo.getAttribute('data-id');
            var actual = parseInt(campo.getAttribute('data-actual'), 10);
            var minimo = parseInt(campo.getAttribute('data-minimo'), 10);
            var etiqueta = document.getElementById('cambio_' + id);
            var alerta = document.getElementById('alerta_' + id);
            var texto = campo.value.trim();
            var nuevo = parseInt(texto, 10);
            var valido = /^\d+$/.test(texto) && !isNaN(nuevo);

            etiqueta.className = 'badge';
            if (!valido) {
                etiqueta.classList.add('text-bg-secondary');
                etiqueta.textContent = 'Valor no válido';
                alerta.classList.add('d-none');
                return;
            }

            var diferencia = nuevo - actual;
            if (diferencia > 0) {
                etiqueta.classList.add('text-bg-success');
                etiqueta.textContent = 'Entrada de ' + diferencia;
            } else if (diferencia < 0) {
                etiqueta.classList.add('text-bg-warning');
                etiqueta.textContent = 'Salida de ' + Math.abs(diferencia);
            } else {
                etiqueta.classList.add('text-bg-secondary');
                etiqueta.textContent = 'Sin cambio';
            }
            alerta.classList.toggle('d-none', !(nuevo < minimo));
        };

        camposStock.forEach(function (campo) {
            campo.addEventListener('input', function () { actualizarFila(campo); });
            actualizarFila(campo);
        });

        document.querySelectorAll('[data-accion-stock]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var accion = boton.getAttribute('data-accion-stock');
                var entrada = document.getElementById('valor_rapido');
                var cantidad = entrada ? parseInt(entrada.value, 10) : NaN;

                if (accion !== 'restaurar' && (isNaN(cantidad) || cantidad < 0)) {
                    if (entrada) { entrada.focus(); }
                    return;
                }

                camposStock.forEach(function (campo) {
                    var actual = parseInt(campo.getAttribute('data-actual'), 10);
                    var valor = actual;
                    if (accion === 'fijar') { valor = cantidad; }
                    if (accion === 'sumar') { valor = actual + cantidad; }
                    if (accion === 'restar') { valor = Math.max(0, actual - cantidad); }
                    campo.value = valor;
                    actualizarFila(campo);
                });
            });
        });
    }
})();
