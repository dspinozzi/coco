# Diagramas (SVG)

Imágenes generadas a partir de los bloques Mermaid de los entregables, para
pegarlas en el documento final de Word (Word inserta SVG sin perder calidad).

| Archivo | Viene de |
|---|---|
| `cu-actores.svg` | [06-casos-de-uso.md](../entregables/06-casos-de-uso.md), diagrama general |
| `cu-acceso-comedores.svg` | 06-casos-de-uso.md, Acceso y comedores |
| `cu-stock.svg` | 06-casos-de-uso.md, Stock |
| `cu-flujo-critico.svg` | 06-casos-de-uso.md, flujo crítico |
| `cu-comunicacion-gastos.svg` | 06-casos-de-uso.md, Comunicación y gastos |
| `estados-menu.svg` | [06-especificacion-casos-de-uso.md](../entregables/06-especificacion-casos-de-uso.md), estados del menú |
| `der-v2.svg` | [07-der.md](../entregables/07-der.md) |
| `clases-dominio.svg` | [07-diagrama-de-clases.md](../entregables/07-diagrama-de-clases.md), modelo de dominio |
| `clases-servicios.svg` | 07-diagrama-de-clases.md, servicios |
| `secuencia-confirmar-menu.svg` | 07-diagrama-de-clases.md, secuencia de CU-04 |
| `clases-enumeraciones.svg` | 07-diagrama-de-clases.md, enumeraciones |

## Cómo regenerarlos

La fuente es siempre el bloque Mermaid del `.md`; el SVG es una copia. Dos
formas de regenerar uno:

1. **Sin instalar nada:** copiar el bloque en <https://mermaid.live> y
   descargar el SVG.
2. **Con Node.js** (ya instalado para la Etapa 0):

   ```bat
   npx -p @mermaid-js/mermaid-cli mmdc -i diagrama.mmd -o diagrama.svg -b white
   ```

   donde `diagrama.mmd` es un archivo de texto con el bloque copiado (sin las
   líneas de las tres comillas).

Para editarlos a mano en draw.io: *Organizar → Insertar → Avanzado → Mermaid*,
pegar el bloque y guardar el `.drawio`.
