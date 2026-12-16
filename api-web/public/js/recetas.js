/*
 * Formulario de recetas (W-07): agregar y quitar ingredientes y buscar el
 * producto mientras se escribe.
 *
 * El buscador usa la misma dirección que las sugerencias del alta de
 * productos (StockController::sugerencias), que devuelve los productos del
 * comedor que empiezan con lo escrito, por nombre o por marca. Al elegir
 * uno se guarda su id en un campo oculto y se muestra su unidad.
 *
 * Las reglas (producto del comedor, sin repetir, cantidad > 0) las vuelve
 * a controlar el servidor: esto solo ayuda a completar.
 */
(function () {
    'use strict';

    var contenedor = document.getElementById('ingredientes');
    if (!contenedor) return;
    var molde = document.getElementById('molde-ingrediente');
    var direccion = contenedor.dataset.sugerencias;
    var siguiente = contenedor.querySelectorAll('.ingrediente').length;

    function conEspera(funcion, ms) {
        var reloj = null;
        return function () {
            var argumentos = arguments;
            clearTimeout(reloj);
            reloj = setTimeout(function () { funcion.apply(null, argumentos); }, ms);
        };
    }

    /** Prepara una fila: buscador, lista de opciones y botón de quitar. */
    function preparar(fila) {
        var campo = fila.querySelector('.buscar-producto');
        var oculto = fila.querySelector('.producto-id');
        var unidadOculta = fila.querySelector('.unidad-oculta');
        var unidad = fila.querySelector('.unidad');
        var opciones = fila.querySelector('.opciones');
        var ultimoPedido = 0;

        function elegir(producto) {
            campo.value = producto.nombre + (producto.marca ? ' – ' + producto.marca : '');
            elegido = campo.value;
            ultimoPedido++; // descarta una búsqueda que todavía estaba en camino
            oculto.value = producto.id;
            unidadOculta.value = producto.unidad;
            unidad.textContent = producto.unidad;
            opciones.hidden = true;
            var cantidad = fila.querySelector('input[name$="[cantidad]"]');
            if (cantidad) cantidad.focus();
        }

        function mostrar(productos) {
            opciones.innerHTML = '';
            productos.forEach(function (producto) {
                var item = document.createElement('li');
                // textContent, nunca innerHTML: un nombre raro no puede meter código.
                item.textContent = producto.nombre + (producto.marca ? ' – ' + producto.marca : '') + ' (' + producto.stock + ')';
                item.tabIndex = 0;
                item.addEventListener('mousedown', function (e) { e.preventDefault(); elegir(producto); });
                item.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); elegir(producto); } });
                opciones.appendChild(item);
            });
            if (productos.length === 0) {
                var vacio = document.createElement('li');
                vacio.className = 'ayuda';
                vacio.textContent = 'No hay productos que empiecen así.';
                opciones.appendChild(vacio);
            }
            opciones.hidden = false;
        }

        var elegido = campo.value; // texto del producto elegido (para saber si cambió)

        campo.addEventListener('input', function () {
            // Si cambia el texto, el producto elegido antes ya no vale.
            if (campo.value !== elegido) {
                oculto.value = '';
                unidadOculta.value = '';
                unidad.textContent = '';
            }
        });
        // Enter en el buscador elige la primera opción en vez de enviar el formulario.
        campo.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            var primera = opciones.querySelector('li[tabindex]');
            if (!opciones.hidden && primera) primera.dispatchEvent(new MouseEvent('mousedown'));
        });
        campo.addEventListener('input', conEspera(function () {
            var texto = campo.value.trim();
            var numero = ++ultimoPedido;
            if (texto === '') { opciones.hidden = true; return; }
            fetch(direccion + '?buscar=' + encodeURIComponent(texto), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(function (productos) { if (numero === ultimoPedido) mostrar(productos); });
        }, 300));
        campo.addEventListener('blur', function () { setTimeout(function () { opciones.hidden = true; }, 150); });

        fila.querySelector('.quitar-ingrediente').addEventListener('click', function () {
            if (contenedor.querySelectorAll('.ingrediente').length > 1) {
                fila.remove();
            } else {
                // Siempre queda al menos una fila (vacía) para escribir.
                campo.value = ''; elegido = ''; oculto.value = ''; unidadOculta.value = ''; unidad.textContent = '';
                fila.querySelector('input[name$="[cantidad]"]').value = '';
            }
        });
    }

    contenedor.querySelectorAll('.ingrediente').forEach(preparar);

    document.getElementById('agregar-ingrediente').addEventListener('click', function () {
        var html = molde.innerHTML.replace(/__N__/g, String(siguiente++));
        var temporal = document.createElement('div');
        temporal.innerHTML = html.trim();
        var fila = temporal.firstElementChild;
        contenedor.appendChild(fila);
        preparar(fila);
        fila.querySelector('.buscar-producto').focus();
    });
})();
