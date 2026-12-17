/*
 * Búsqueda de productos mientras se escribe (web de CoCo).
 *
 * 1) Lista de Stock (W-06): el formulario con "data-busqueda-en-vivo" se
 *    envía solo al escribir o al cambiar un filtro. En lugar de recargar la
 *    página, se pide la misma dirección en segundo plano (fetch) y se
 *    reemplaza solo la tarjeta de resultados. Así no se pierde lo escrito.
 *
 * 2) Alta de producto: el campo con "data-sugerencias" muestra debajo los
 *    productos que ya existen y empiezan igual, para no cargarlos dos veces.
 *
 * La búsqueda en sí (por comienzo de nombre o marca) la hace el servidor
 * (ServicioStock::buscarPorComienzo). Acá no hay reglas de negocio.
 */
(function () {
    'use strict';

    /** Espera a que la persona deje de escribir antes de pedir (milisegundos). */
    var ESPERA = 300;

    /** Devuelve una versión de "funcion" que se ejecuta recién tras ESPERA ms sin llamadas. */
    function conEspera(funcion) {
        var reloj = null;
        return function () {
            clearTimeout(reloj);
            reloj = setTimeout(funcion, ESPERA);
        };
    }

    // ------------------------------------------------------------ 1) Lista de Stock

    document.querySelectorAll('form[data-busqueda-en-vivo]').forEach(function (formulario) {
        var resultados = document.getElementById(formulario.dataset.resultados);
        var ultimoPedido = 0;

        function actualizar() {
            var parametros = new URLSearchParams(new FormData(formulario));
            var direccion = formulario.action + '?' + parametros.toString();
            var numero = ++ultimoPedido; // para descartar respuestas viejas que lleguen tarde

            fetch(direccion, { headers: { 'Accept': 'text/html' } })
                .then(function (respuesta) { return respuesta.text(); })
                .then(function (html) {
                    if (numero !== ultimoPedido) return;
                    var pagina = new DOMParser().parseFromString(html, 'text/html');
                    var nuevos = pagina.getElementById(resultados.id);
                    if (nuevos) resultados.innerHTML = nuevos.innerHTML;
                    // La dirección del navegador refleja la búsqueda (sirve para recargar o compartir).
                    history.replaceState(null, '', direccion);
                });
        }

        var actualizarConEspera = conEspera(actualizar);
        formulario.querySelectorAll('input[type=text]').forEach(function (campo) {
            campo.addEventListener('input', actualizarConEspera);
        });
        formulario.querySelectorAll('select').forEach(function (lista) {
            lista.addEventListener('change', actualizar);
        });
    });

    // ------------------------------------------------------------ 2) Sugerencias en el alta

    document.querySelectorAll('input[data-sugerencias]').forEach(function (campo) {
        var destino = document.getElementById(campo.dataset.destino);
        var ultimoPedido = 0;

        function mostrar(productos) {
            destino.innerHTML = '';
            if (productos.length === 0) return;

            var titulo = document.createElement('p');
            titulo.textContent = 'Ya cargados en el comedor (tocá uno para ver su ficha y cargar un ingreso):';
            destino.appendChild(titulo);

            var lista = document.createElement('ul');
            productos.forEach(function (producto) {
                // Se arma con textContent (no innerHTML) para que un nombre con
                // símbolos raros no pueda insertar código en la página.
                var enlace = document.createElement('a');
                enlace.href = producto.url;
                // Las marcas van aparte: es el mismo producto aunque cambie la marca.
                enlace.textContent = producto.nombre + (producto.marcas ? ' (' + producto.marcas + ')' : '');
                var item = document.createElement('li');
                item.appendChild(enlace);
                item.appendChild(document.createTextNode(' · ' + producto.stock));
                lista.appendChild(item);
            });
            destino.appendChild(lista);
        }

        campo.addEventListener('input', conEspera(function () {
            var texto = campo.value.trim();
            var numero = ++ultimoPedido;
            if (texto === '') {
                mostrar([]);
                return;
            }
            fetch(campo.dataset.sugerencias + '?buscar=' + encodeURIComponent(texto), {
                headers: { 'Accept': 'application/json' }
            })
                .then(function (respuesta) { return respuesta.ok ? respuesta.json() : []; })
                .then(function (productos) {
                    if (numero === ultimoPedido) mostrar(productos);
                });
        }));
    });
})();
