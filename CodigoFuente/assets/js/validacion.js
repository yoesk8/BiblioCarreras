/**
 * Validación de formularios en el lado del cliente.
 *
 * Se aplica a todo formulario con el atributo data-validar.
 * Lee las reglas de los propios atributos HTML5 de cada campo
 * (required, maxlength, minlength, min, max, type="email", pattern)
 * y muestra mensajes en español junto al campo, con aria-invalid
 * para que los lectores de pantalla anuncien el error.
 *
 * La validación del servidor (PHP) se mantiene siempre: esta solo
 * evita envíos con errores y da respuesta inmediata al usuario.
 */
'use strict';

(function () {
    /** Devuelve el texto de la etiqueta asociada a un campo (sin "(obligatorio)"). */
    function nombreCampo(campo) {
        const etiqueta = document.querySelector('label[for="' + campo.id + '"]');
        if (!etiqueta) {
            return 'Este campo';
        }
        const copia = etiqueta.cloneNode(true);
        copia.querySelectorAll('.obligatorio').forEach(function (s) { s.remove(); });
        return copia.textContent.trim();
    }

    /** Aplica las reglas a un campo y devuelve el mensaje de error o '' si es válido. */
    function validarCampo(campo) {
        const valor = campo.value.trim();
        const nombre = nombreCampo(campo);

        if (campo.required && valor === '') {
            return campo.tagName === 'SELECT'
                ? 'Seleccione una opción en «' + nombre + '».'
                : 'El campo «' + nombre + '» es obligatorio.';
        }
        if (valor === '') {
            return '';
        }

        const max = campo.getAttribute('maxlength');
        if (max !== null && valor.length > Number(max)) {
            return '«' + nombre + '» admite como máximo ' + max + ' caracteres.';
        }

        const min = campo.getAttribute('minlength');
        if (min !== null && valor.length < Number(min)) {
            return '«' + nombre + '» debe tener al menos ' + min + ' caracteres.';
        }

        if (campo.type === 'email') {
            const formatoCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!formatoCorreo.test(valor)) {
                return 'Ingrese un correo electrónico válido, por ejemplo nombre@dominio.com.';
            }
        }

        if (campo.type === 'number') {
            const numero = Number(valor);
            if (!Number.isInteger(numero)) {
                return '«' + nombre + '» debe ser un número entero.';
            }
            const minimo = campo.getAttribute('min');
            const maximo = campo.getAttribute('max');
            if (minimo !== null && numero < Number(minimo)) {
                return '«' + nombre + '» debe ser mayor o igual a ' + minimo + '.';
            }
            if (maximo !== null && numero > Number(maximo)) {
                return '«' + nombre + '» debe ser menor o igual a ' + maximo + '.';
            }
        }

        const patron = campo.getAttribute('pattern');
        if (patron !== null && !new RegExp('^(?:' + patron + ')$').test(valor)) {
            return campo.dataset.mensajePatron || 'El formato de «' + nombre + '» no es válido.';
        }

        return '';
    }

    /** Muestra u oculta el mensaje de error de un campo manipulando el DOM. */
    function mostrarError(campo, mensaje) {
        const contenedorError = document.getElementById(campo.id + '-error');
        if (contenedorError) {
            contenedorError.textContent = mensaje;
        }
        if (mensaje) {
            campo.setAttribute('aria-invalid', 'true');
        } else {
            campo.removeAttribute('aria-invalid');
        }
    }

    function camposDe(formulario) {
        return Array.from(formulario.querySelectorAll('input, select, textarea'))
            .filter(function (c) { return c.type !== 'hidden' && c.type !== 'submit' && c.id; });
    }

    function iniciar(formulario) {
        const campos = camposDe(formulario);

        // Validación al salir de cada campo (evento blur) y al corregir (evento input/change)
        campos.forEach(function (campo) {
            campo.addEventListener('blur', function () {
                mostrarError(campo, validarCampo(campo));
            });
            const evento = campo.tagName === 'SELECT' ? 'change' : 'input';
            campo.addEventListener(evento, function () {
                if (campo.getAttribute('aria-invalid') === 'true') {
                    mostrarError(campo, validarCampo(campo));
                }
            });
        });

        // Validación completa al enviar (evento submit)
        formulario.addEventListener('submit', function (evento) {
            let primerInvalido = null;
            let cantidadErrores = 0;

            campos.forEach(function (campo) {
                const mensaje = validarCampo(campo);
                mostrarError(campo, mensaje);
                if (mensaje) {
                    cantidadErrores++;
                    if (!primerInvalido) {
                        primerInvalido = campo;
                    }
                }
            });

            if (cantidadErrores > 0) {
                evento.preventDefault();
                anunciar(formulario, cantidadErrores);
                primerInvalido.focus();
            }
        });
    }

    /** Anuncia el número de errores en una región aria-live del formulario. */
    function anunciar(formulario, cantidad) {
        let region = formulario.querySelector('.anuncio-errores');
        if (!region) {
            region = document.createElement('p');
            region.className = 'visualmente-oculto anuncio-errores';
            region.setAttribute('role', 'alert');
            formulario.prepend(region);
        }
        region.textContent = cantidad === 1
            ? 'El formulario tiene 1 error. Revise el campo marcado.'
            : 'El formulario tiene ' + cantidad + ' errores. Revise los campos marcados.';
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-validar]').forEach(iniciar);
    });
})();
