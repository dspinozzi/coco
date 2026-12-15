// Genera un PNG por pantalla (img/M-xx.png, img/W-xx.png) a partir de los
// wireframes HTML, para pegarlos en el documento final de Word.
// Uso (desde esta carpeta, con Node.js y Playwright instalados):
//   node generar-imagenes.js
// Por qué un script: si se corrige una pantalla, las imágenes se regeneran
// iguales y en un paso, sin capturas de pantalla a mano.
const { chromium } = require('playwright');
const path = require('path');

(async () => {
  const navegador = await chromium.launch();
  // deviceScaleFactor 2: imágenes nítidas al imprimir.
  const pagina = await navegador.newPage({ viewport: { width: 1200, height: 900 }, deviceScaleFactor: 2 });
  for (const archivo of ['mobile.html', 'web.html']) {
    await pagina.goto('file://' + path.join(__dirname, archivo));
    // Cada pantalla es un <section class="pantalla" id="...">.
    for (const pantalla of await pagina.$$('section.pantalla')) {
      const id = await pantalla.getAttribute('id');
      await pantalla.screenshot({ path: path.join(__dirname, 'img', id + '.png') });
      console.log('img/' + id + '.png');
    }
  }
  await navegador.close();
})();
