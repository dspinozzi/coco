/*
 * Saca las capturas de la web para el manual de uso (anexo-manual-de-uso.md).
 *
 * Requisitos: el servidor levantado con los datos de demostración
 *   php artisan migrate:fresh --seed && php artisan coco:avisos-diarios --todos
 *   php artisan serve
 * y Playwright instalado (npm install playwright).
 *
 * Uso: node generar-capturas.js [http://127.0.0.1:8000]
 * Las imágenes quedan en docs/manual/img/.
 */
const { chromium } = require('playwright');
const path = require('path');

const BASE = process.argv[2] || 'http://127.0.0.1:8000';
const CARPETA = path.join(__dirname, 'img');

// [archivo, dirección, quién entra]. El comedor de demostración es el 1.
const CAPTURAS = [
    ['01-ingresar.png', '/ingresar', null],
    ['02-tablero.png', '/comedores/1', 'ana'],
    ['03-stock.png', '/comedores/1/stock', 'carlos'],
    ['04-producto.png', '/comedores/1/stock/1', 'carlos'],
    ['05-reporte-stock.png', '/comedores/1/stock/reporte', 'carlos'],
    ['06-recetas.png', '/comedores/1/recetas', 'carlos'],
    ['07-receta.png', '/comedores/1/recetas/1', 'carlos'],
    ['08-programar.png', '/comedores/1/menus/programar', 'carlos'],
    ['09-calendario.png', '/comedores/1/menus', 'carlos'],
    ['10-hoy.png', '/comedores/1/hoy', 'marta'],
    ['11-avisos.png', '/comedores/1/avisos', 'ana'],
    ['12-postits.png', '/comedores/1/postits', 'ana'],
    ['13-gastos.png', '/comedores/1/gastos', 'jorge'],
    ['14-cargar-gasto.png', '/comedores/1/gastos/nuevo', 'jorge'],
    ['15-colaboradores.png', '/comedores/1/colaboradores', 'ana'],
    ['16-configuracion.png', '/comedores/1/configuracion', 'ana'],
];

(async () => {
    const navegador = await chromium.launch();
    const sesiones = {};

    // Una pestaña por persona, con su sesión iniciada.
    async function pestana(quien) {
        if (sesiones[quien]) return sesiones[quien];
        const contexto = await navegador.newContext({ viewport: { width: 1180, height: 760 }, deviceScaleFactor: 2 });
        const pagina = await contexto.newPage();
        if (quien) {
            await pagina.goto(BASE + '/ingresar');
            await pagina.fill('#email', `${quien}@demo.coco`);
            await pagina.fill('#password', 'Coco#2027');
            await pagina.click('button[type=submit]');
            await pagina.waitForLoadState('networkidle');
        }
        sesiones[quien] = pagina;
        return pagina;
    }

    for (const [archivo, direccion, quien] of CAPTURAS) {
        const pagina = await pestana(quien);
        await pagina.goto(BASE + direccion);
        await pagina.waitForLoadState('networkidle');
        await pagina.screenshot({ path: path.join(CARPETA, archivo), fullPage: true });
        console.log('✓', archivo);
    }
    await navegador.close();
})();
