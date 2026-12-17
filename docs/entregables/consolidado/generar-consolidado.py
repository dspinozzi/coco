#!/usr/bin/env python3
"""
Genera el documento consolidado del Seminario Final ("CoCo - Seminario
Final.docx") a partir de los entregables en Markdown de docs/entregables.

¿Por qué un script y no copiar y pegar en Word?
  Los entregables se fueron actualizando etapa por etapa. Si el documento final
  se arma a mano, cada corrección hay que hacerla dos veces (en el .md y en el
  Word) y tarde o temprano se desincronizan. Con el script, el .md sigue
  siendo la única fuente y el Word se regenera en un minuto.

Qué hace, paso a paso:
  1. Lee los entregables en el orden del índice del modelo de entrega
     (capítulos 1 a 10 y anexos).
  2. Cada bloque ```mermaid (diagramas de casos de uso, DER, clases,
     arquitectura, Gantt…) se dibuja como imagen PNG con mermaid-cli, porque
     Word no entiende Mermaid.
  3. Los enlaces a otros archivos del repositorio (.md, .csv, .sql…) se
     convierten en texto, porque dentro del Word no llevan a ningún lado.
  4. Pandoc arma el .docx con portada, índice automático y estilos de Word.

Requisitos (solo para quien lo regenere):
  - Pandoc (https://pandoc.org/installing.html).
  - Node.js y mermaid-cli: lo baja solo con "npx" la primera vez.
    Si mermaid-cli no encuentra Chrome, pasar la ruta de un Chrome/Chromium
    con la variable de entorno CHROME (ver --ayuda).

Uso (desde la carpeta docs/entregables/consolidado):
  python generar-consolidado.py
  -> crea "CoCo - Seminario Final.docx" en esta misma carpeta.
"""

import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
from datetime import date
from pathlib import Path

AQUI = Path(__file__).resolve().parent          # docs/entregables/consolidado
ENTREGABLES = AQUI.parent                        # docs/entregables
DOCS = ENTREGABLES.parent                        # docs
SALIDA = AQUI / "CoCo - Seminario Final.docx"

# ---------------------------------------------------------------------------
# Índice del documento. Sigue el modelo de entrega que validó el profesor:
# cada capítulo es una lista de archivos que se pegan uno detrás del otro.
# El título del capítulo reemplaza al título "# …" de cada archivo.
# ---------------------------------------------------------------------------
CAPITULOS = [
    ("1. Propuesta", ["consolidado/01-propuesta.md"]),
    ("2. Gantt", ["02-gantt.md"]),
    ("3. Especificación de riesgos", ["03-riesgos.md"]),
    ("4. Requerimientos funcionales", ["04-requerimientos-funcionales.md"]),
    ("5. Requerimientos no funcionales", ["05-requerimientos-no-funcionales.md"]),
    ("6. Casos de uso", [
        "06-casos-de-uso.md",
        "06-especificacion-casos-de-uso.md",
    ]),
    ("7. Arquitectura y diseño", [
        "07-arquitectura.md",
        "07-interfaces.md",
        "07-seguridad.md",
        "07-der.md",
        "07-diagrama-de-clases.md",
        "07-validacion-flujo-critico.md",
    ]),
    ("8. Manual de instalación", ["08-manual-instalacion.md"]),
    ("9. Casos de prueba", [
        "09-casos-de-prueba.md",
        "09-resultado-pruebas.md",
    ]),
    ("10. Elementos y trazabilidad", ["10-trazabilidad.md"]),
    ("Anexo A. Prototipos de interfaz", ["anexo-prototipos.md"]),
    ("Anexo B. Manual de uso", ["anexo-manual-de-uso.md"]),
    ("Anexo C. Guion de los videos", ["anexo-guion-video.md"]),
    ("Anexo D. Plan por etapas", ["00-plan-por-etapas.md"]),
]

BLOQUE_MERMAID = re.compile(r"^```mermaid\s*\n(.*?)^```\s*$", re.S | re.M)
# [texto](destino): enlaces de Markdown que no son imágenes ("!" delante).
ENLACE = re.compile(r"(?<!!)\[([^\]]+)\]\(([^)\s]+)\)")
# ![texto](ruta): imágenes.
IMAGEN = re.compile(r"!\[([^\]]*)\]\(([^)\s]+)\)")
TITULO = re.compile(r"^# .*\n", re.M)
# "Proyecto CoCo – Etapa 1 – 15/12/2026 – Estado: …": línea de control de
# versiones de cada borrador; en el documento final no aporta.
LINEA_DE_ESTADO = re.compile(r"^Proyecto CoCo – Etapa .*\n", re.M)
SEPARADOR_TABLA = re.compile(r"^\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)+\|?\s*$")


def celdas(linea):
    """Divide una fila de tabla Markdown en celdas (respeta los "\\|")."""
    linea = linea.strip()
    if linea.startswith("|"):
        linea = linea[1:]
    if linea.endswith("|") and not linea.endswith("\\|"):
        linea = linea[:-1]
    return [c.strip() for c in re.split(r"(?<!\\)\|", linea)]


def anchos_de_tablas(texto):
    """
    Ajusta el ancho de las columnas de cada tabla al largo de su contenido.

    Pandoc reparte el ancho según la cantidad de guiones de la fila
    separadora ("|---|---|"). En los .md todas tienen tres guiones, y en Word
    quedaban columnas iguales: la de "ID" tan ancha como la de la
    descripción. Acá se reescribe esa fila con guiones proporcionales al
    largo promedio de cada columna (con un mínimo, para que "ID" se lea).
    """
    lineas = texto.split("\n")
    for i in range(1, len(lineas)):
        if not (lineas[i - 1].lstrip().startswith("|") and SEPARADOR_TABLA.match(lineas[i])):
            continue
        separador = celdas(lineas[i])
        filas = [celdas(lineas[i - 1])]
        j = i + 1
        while j < len(lineas) and lineas[j].lstrip().startswith("|"):
            filas.append(celdas(lineas[j]))
            j += 1
        # Cada columna recibe primero lo mínimo para su palabra más larga
        # (una línea de Word entra en unos 85 caracteres) y el resto del ancho
        # se reparte según el largo promedio del texto de cada columna.
        minimos, promedios = [], []
        for c in range(len(separador)):
            valores = [f[c] for f in filas if c < len(f)]
            palabra = max((len(p) for v in valores for p in v.split()), default=3)
            minimos.append(min(palabra + 2, 30) / 85)
            promedios.append(sum(len(v) for v in valores) / max(len(valores), 1))
        sobrante = max(0.0, 1 - sum(minimos))
        total = sum(promedios) or 1
        anchos = [m + sobrante * p / total for m, p in zip(minimos, promedios)]
        nuevas = []
        for c, celda in enumerate(separador):
            guiones = "-" * max(3, round(100 * anchos[c] / sum(anchos)))
            izquierda = ":" if celda.startswith(":") else ""
            derecha = ":" if celda.endswith(":") else ""
            nuevas.append(izquierda + guiones + derecha)
        lineas[i] = "|" + "|".join(nuevas) + "|"
    return "\n".join(lineas)


def comando_mmdc():
    """Devuelve el comando de mermaid-cli: el instalado o, si no, vía npx."""
    if shutil.which("mmdc"):
        return ["mmdc"]
    npx = shutil.which("npx") or shutil.which("npx.cmd")
    if not npx:
        sys.exit("Falta Node.js (npx) para dibujar los diagramas Mermaid.")
    return [npx, "-y", "-p", "@mermaid-js/mermaid-cli", "mmdc"]


def dibujar_mermaid(codigo, destino, temporal, mmdc):
    """Dibuja un bloque Mermaid como PNG (Word no muestra Mermaid)."""
    fuente = temporal / (destino.stem + ".mmd")
    fuente.write_text(codigo, encoding="utf-8")
    cmd = mmdc + ["-i", str(fuente), "-o", str(destino), "-b", "white", "-s", "2"]
    chrome = os.environ.get("CHROME")
    if chrome:
        # Puppeteer (el navegador que usa mermaid-cli) con un Chrome propio.
        config = temporal / "puppeteer.json"
        config.write_text(json.dumps({"executablePath": chrome, "args": ["--no-sandbox"]}))
        cmd += ["-p", str(config)]
    subprocess.run(cmd, check=True, capture_output=True)


def enlace_a_texto(m, origen):
    """Deja el enlace si va a la web; si va a un archivo del repo, solo el texto."""
    texto, destino = m.group(1), m.group(2)
    if destino.startswith(("http://", "https://", "mailto:", "#")):
        return m.group(0)
    return texto


def imagen_absoluta(m, origen):
    """Las rutas de las imágenes son relativas a cada .md: las hacemos absolutas."""
    texto, ruta = m.group(1), m.group(2)
    if ruta.startswith(("http://", "https://")):
        return m.group(0)
    return f"![{texto}]({(origen.parent / ruta).resolve().as_posix()})"


def preparar(archivo, imagenes, temporal, mmdc, contador):
    """Lee un entregable y lo deja listo para Pandoc."""
    texto = archivo.read_text(encoding="utf-8")
    texto = TITULO.sub("", texto, count=1)   # el título lo pone el capítulo
    texto = LINEA_DE_ESTADO.sub("", texto)

    def reemplazar(m):
        contador[0] += 1
        png = imagenes / f"diagrama-{contador[0]:02d}.png"
        print(f"  dibujando diagrama {contador[0]} ({archivo.name})")
        dibujar_mermaid(m.group(1), png, temporal, mmdc)
        return f"![]({png.as_posix()})\n"

    texto = BLOQUE_MERMAID.sub(reemplazar, texto)
    texto = IMAGEN.sub(lambda m: imagen_absoluta(m, archivo), texto)
    texto = ENLACE.sub(lambda m: enlace_a_texto(m, archivo), texto)
    return anchos_de_tablas(texto)


def main():
    if not shutil.which("pandoc"):
        sys.exit("Falta Pandoc: https://pandoc.org/installing.html")
    mmdc = comando_mmdc()

    with tempfile.TemporaryDirectory() as tmp:
        temporal = Path(tmp)
        imagenes = temporal / "img"
        imagenes.mkdir()
        contador = [0]

        # Portada (metadatos que Pandoc usa para el título del Word).
        partes = [
            "---",
            'title: "CoCo – Comedores Comunitarios"',
            'subtitle: "Seminario Final – Análisis de Sistemas"',
            'author: "David Spinozzi"',
            f'date: "Escuela Da Vinci – {date.today().year}"',
            "lang: es-AR",
            'toc-title: "Índice"',
            "---",
            "",
        ]
        for titulo, archivos in CAPITULOS:
            print(titulo)
            partes.append(f"# {titulo}\n")
            for nombre in archivos:
                partes.append(preparar(ENTREGABLES / nombre, imagenes, temporal, mmdc, contador))
                partes.append("")

        completo = temporal / "consolidado.md"
        completo.write_text("\n".join(partes), encoding="utf-8")

        cmd = [
            "pandoc", str(completo), "-o", str(SALIDA),
            "--from", "markdown+pipe_tables+grid_tables-implicit_figures",
            "--toc", "--toc-depth=2",
            # Con --columns bajo, Pandoc usa siempre los anchos relativos de
            # la fila separadora (ver anchos_de_tablas).
            "--columns=20",
            "--resource-path", str(DOCS),
        ]
        estilos = AQUI / "estilos.docx"
        if estilos.exists():
            # Plantilla con los estilos de Word (letra, colores, márgenes).
            cmd += ["--reference-doc", str(estilos)]
        subprocess.run(cmd, check=True)

    print(f"Listo: {SALIDA} ({contador[0]} diagramas)")


if __name__ == "__main__":
    main()
