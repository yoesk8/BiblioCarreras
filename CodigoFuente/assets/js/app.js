/**
 * Interactividad general de BiblioCarreras.
 *
 * 1. Botón de menú en móvil (evento click, aria-expanded).
 * 2. Confirmación antes de eliminar registros (evento submit).
 * 3. Filtro instantáneo de filas en las tablas del panel (evento input).
 * 4. Contador de caracteres en los campos de texto largo.
 * 5. Lista de asignaturas que depende de la carrera elegida (evento change).
 */
'use strict';

document.addEventListener('DOMContentLoaded', function () {
    iniciarMenu();
    iniciarConfirmaciones();
    iniciarFiltroTablas();
    iniciarContadores();
    iniciarSelectDependiente();
});

/* 1. Menú desplegable en pantallas pequeñas */
function iniciarMenu() {
    const boton = document.querySelector('.menu-boton');
    const menu = document.getElementById('menu-principal');
    if (!boton || !menu) {
        return;
    }

    boton.addEventListener('click', function () {
        const abierto = boton.getAttribute('aria-expanded') === 'true';
        boton.setAttribute('aria-expanded', String(!abierto));
        menu.classList.toggle('menu--abierto', !abierto);
    });

    // La tecla Escape cierra el menú y devuelve el foco al botón
    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape' && boton.getAttribute('aria-expanded') === 'true') {
            boton.setAttribute('aria-expanded', 'false');
            menu.classList.remove('menu--abierto');
            boton.focus();
        }
    });
}

/* 2. Confirmación de eliminación: formularios con data-confirmar="mensaje" */
function iniciarConfirmaciones() {
    document.querySelectorAll('form[data-confirmar]').forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!window.confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });
}

/* 3. Filtro instantáneo: <input data-filtrar-tabla="id-de-tabla"> */
function iniciarFiltroTablas() {
    document.querySelectorAll('[data-filtrar-tabla]').forEach(function (entrada) {
        const tabla = document.getElementById(entrada.dataset.filtrarTabla);
        const estado = document.getElementById(entrada.id + '-estado');
        if (!tabla) {
            return;
        }
        const filas = Array.from(tabla.tBodies[0].rows);

        entrada.addEventListener('input', function () {
            const texto = normalizar(entrada.value);
            let visibles = 0;

            filas.forEach(function (fila) {
                const coincide = normalizar(fila.textContent).includes(texto);
                fila.hidden = !coincide;
                if (coincide) {
                    visibles++;
                }
            });

            if (estado) {
                estado.textContent = visibles === 1
                    ? 'Se muestra 1 registro.'
                    : 'Se muestran ' + visibles + ' registros.';
            }
        });
    });
}

/** Pasa a minúsculas y quita tildes para comparar sin importar acentos. */
function normalizar(texto) {
    return texto.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
}

/* 4. Contador de caracteres: <textarea data-contador maxlength="500"> */
function iniciarContadores() {
    document.querySelectorAll('[data-contador]').forEach(function (campo) {
        const maximo = Number(campo.getAttribute('maxlength'));
        const salida = document.createElement('p');
        salida.className = 'contador';
        salida.id = campo.id + '-contador';
        campo.after(salida);

        // Se suma a aria-describedby para que el lector de pantalla lo lea
        const descritoPor = campo.getAttribute('aria-describedby');
        campo.setAttribute('aria-describedby', (descritoPor ? descritoPor + ' ' : '') + salida.id);

        function actualizar() {
            const restantes = maximo - campo.value.length;
            salida.textContent = restantes + ' de ' + maximo + ' caracteres disponibles';
        }
        campo.addEventListener('input', actualizar);
        actualizar();
    });
}

/*
 * 5. Select dependiente:
 *    <select data-controla="id-select-asignatura"> (carreras)
 *    Las <option> del select de asignaturas llevan data-carrera="id".
 *    Al cambiar la carrera solo se muestran sus asignaturas.
 */
function iniciarSelectDependiente() {
    document.querySelectorAll('select[data-controla]').forEach(function (selectCarrera) {
        const selectAsignatura = document.getElementById(selectCarrera.dataset.controla);
        if (!selectAsignatura) {
            return;
        }
        // Copia de todas las opciones originales para poder reconstruir la lista
        const opciones = Array.from(selectAsignatura.querySelectorAll('option[data-carrera]'))
            .map(function (op) { return op.cloneNode(true); });

        function filtrar() {
            const carrera = selectCarrera.value;
            const seleccionada = selectAsignatura.value;

            selectAsignatura.querySelectorAll('option[data-carrera]').forEach(function (op) { op.remove(); });
            opciones
                .filter(function (op) { return carrera === '' || op.dataset.carrera === carrera; })
                .forEach(function (op) {
                    const copia = op.cloneNode(true);
                    copia.selected = copia.value === seleccionada;
                    selectAsignatura.appendChild(copia);
                });

            if (selectAsignatura.value !== seleccionada) {
                selectAsignatura.value = '';
            }
        }

        selectCarrera.addEventListener('change', filtrar);
        filtrar();
    });
}
