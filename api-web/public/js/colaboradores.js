/*
 * W-05 Colaboradores: activa el botón "Aplicar" de una persona solo cuando
 * cambió alguna de sus casillas de rol.
 *
 * Por qué: con un botón siempre activo no se nota qué filas tienen cambios sin
 * guardar. Así, el botón gris dice "no hay nada para aplicar" y el azul, "hay
 * cambios". Si la persona vuelve a dejar las casillas como estaban, el botón
 * se vuelve a apagar (se compara contra el estado inicial, no solo "se tocó").
 *
 * Cada fila tiene su formulario (id "roles-N") y las casillas apuntan a él con
 * el atributo form="roles-N", porque están en otras celdas de la tabla.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[id^="roles-"]').forEach((formulario) => {
        const boton = formulario.querySelector('[data-aplicar]');
        const casillas = Array.from(
            document.querySelectorAll(`input[type=checkbox][form="${formulario.id}"]`)
        );
        if (!boton || casillas.length === 0) return;

        // Estado al cargar la página: un true/false por casilla.
        const inicial = casillas.map((casilla) => casilla.checked);

        const revisar = () => {
            const huboCambios = casillas.some((casilla, i) => casilla.checked !== inicial[i]);
            boton.disabled = !huboCambios;
        };

        casillas.forEach((casilla) => casilla.addEventListener('change', revisar));
        revisar(); // por si el navegador recordó casillas tildadas al volver atrás
    });
});
