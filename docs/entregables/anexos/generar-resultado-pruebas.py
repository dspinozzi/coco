# -*- coding: utf-8 -*-
# Genera el resultado de la ejecución de pruebas (capítulo 9, segunda parte)
# a partir de:
#   1. el diseño de los casos (09-casos-de-prueba.csv, lo genera
#      generar-casos-de-prueba.py);
#   2. el informe JUnit de "php artisan test" (qué pruebas pasaron);
#   3. los archivos de prueba de api-web/tests: cada prueba dice en su
#      comentario qué caso cubre ("CP-ACC-06"). Si el comentario de la
#      función no nombra ningún caso, vale el de la clase.
#
# Salidas:
#   - 09-resultado-pruebas.md: resumen y detalle por caso.
#   - 09-resultado-pruebas.csv: una fila por caso (para la planilla).
#   - 10-trazabilidad.csv: actualiza la columna Estado de cada RF.
#
# Uso (desde docs/entregables/anexos):
#   cd ../../../api-web && php artisan test --log-junit /tmp/junit.xml
#   cd ../docs/entregables/anexos
#   python generar-resultado-pruebas.py /tmp/junit.xml ../../../api-web/tests
#
# Los casos "Manual" y la parte manual de "Automática + manual" no los puede
# correr una máquina: quedan "Pendiente (manual)" hasta que se carguen en
# RESULTADOS_MANUALES (abajo) con la fecha y lo observado.
import csv, collections, datetime, os, re, sys
import xml.etree.ElementTree as ET

JUNIT, TESTS = sys.argv[1], sys.argv[2]
AQUI = os.path.dirname(os.path.abspath(__file__))
RAIZ = os.path.join(AQUI, "..")

# Resultados de las pruebas manuales: "CP-XXX-NN": ("dd/mm/aaaa", "Pasó"|"Falló", "Qué se observó").
# Se completan a mano después de probar en la computadora y el celular.
RESULTADOS_MANUALES = {
}

# ---------------------------------------------------------------- 1. Diseño
casos = collections.OrderedDict()  # id -> {titulo, cu, tipo, etapa, pasos}
with open(os.path.join(RAIZ, "09-casos-de-prueba.csv"), encoding="utf-8-sig") as f:
    for fila in csv.DictReader(f, delimiter=";"):
        c = casos.setdefault(fila["ID"], {"titulo": fila["Caso"], "cu": fila["CU"], "tipo": fila["Tipo"],
                                          "etapa": fila["Etapa"], "pasos": 0})
        c["pasos"] += 1

# ---------------------------------------------------------------- 2. JUnit
resultado = {}  # "Clase::metodo" -> "ok" | "falla"
total = fallas = 0
for tc in ET.parse(JUNIT).iter("testcase"):
    clave = tc.get("class") + "::" + tc.get("name")
    malo = tc.find("failure") is not None or tc.find("error") is not None
    resultado[clave] = "falla" if malo else "ok"
    total += 1
    fallas += malo

# ---------------------------------------------------------------- 3. Qué caso cubre cada prueba
CP = re.compile(r"CP-[A-Z]{3}-\d{2}")
cubre = collections.defaultdict(list)  # CP -> ["Clase::metodo"]
for carpeta, _, archivos in os.walk(TESTS):
    for nombre in archivos:
        if not nombre.endswith("Test.php"):
            continue
        texto = open(os.path.join(carpeta, nombre), encoding="utf-8").read()
        espacio = re.search(r"namespace\s+([\w\\]+);", texto).group(1)
        clase = espacio + "\\" + re.search(r"class\s+(\w+)", texto).group(1)
        inicio_clase = texto.index("class ")
        de_la_clase = set(CP.findall(texto[:inicio_clase]))
        # Cada "public function test_..." con el comentario que tiene justo arriba.
        for m in re.finditer(r"(/\*\*(?:(?!\*/).)*\*/\s*)?public function (test_\w+)", texto, re.S):
            propios = set(CP.findall(m.group(1) or ""))
            for cp in (propios or de_la_clase):
                cubre[cp].append(clase + "::" + m.group(2))

# ---------------------------------------------------------------- 4. Estado de cada caso
def estado(cp, c):
    pruebas = cubre.get(cp, [])
    corridas = [resultado.get(p) for p in pruebas if p in resultado]
    auto = None
    if corridas:
        auto = "Falló" if "falla" in corridas else "Pasó"
    manual = RESULTADOS_MANUALES.get(cp)
    if c["tipo"].startswith("Automática") and "manual" not in c["tipo"]:
        return auto or "Sin prueba automática", len(corridas), manual
    if c["tipo"] == "Manual" and not manual:
        # Algunos casos manuales tienen igual una prueba automática que
        # cubre la regla del servidor: se informa, pero falta la manual.
        return ("Pendiente (manual)" + (f"; servidor: {auto}" if auto else "")), len(corridas), manual
    if manual:
        return (manual[1] if auto in (None, "Pasó") else "Falló"), len(corridas), manual
    return (f"Automática: {auto or 'sin prueba'}; manual pendiente"), len(corridas), manual

hoy = datetime.date.today().strftime("%d/%m/%Y")
filas = []
for cp, c in casos.items():
    e, n, manual = estado(cp, c)
    filas.append((cp, c, e, n, manual))

# ---------------------------------------------------------------- 5. Salidas
with open(os.path.join(RAIZ, "09-resultado-pruebas.csv"), "w", encoding="utf-8-sig", newline="") as f:
    w = csv.writer(f, delimiter=";", lineterminator="\r\n")
    w.writerow(["ID", "Caso", "CU", "Tipo", "Etapa", "Pruebas automáticas", "Resultado", "Fecha", "Observaciones"])
    for cp, c, e, n, manual in filas:
        w.writerow([cp, c["titulo"], c["cu"], c["tipo"], c["etapa"], n, e,
                    manual[0] if manual else (hoy if n else ""), manual[2] if manual else ""])

cuenta = collections.Counter()
for _, _, e, _, _ in filas:
    cuenta["Pasó" if e == "Pasó" else "Falló" if "Falló" in e else "Pendiente"] += 1

md = [f"""# Resultado de la ejecución de pruebas

> **Etapa 7.** Ejecución de los casos de prueba diseñados en
> [09-casos-de-prueba.md](09-casos-de-prueba.md). Este archivo lo genera
> `anexos/generar-resultado-pruebas.py` a partir del informe de
> `php artisan test` y de los comentarios de cada prueba, así que no se
> edita a mano. Última ejecución: **{hoy}**.

## 1. Resumen

| | Cantidad |
|---|---|
| Pruebas automáticas (PHPUnit) ejecutadas | {total} |
| Pruebas automáticas que fallaron | {fallas} |
| Casos de prueba diseñados | {len(filas)} |
| Casos que pasaron por completo | {cuenta['Pasó']} |
| Casos con alguna falla | {cuenta['Falló']} |
| Casos con una parte manual pendiente | {cuenta['Pendiente']} |

**Cómo se ejecutan.** Las automáticas corren con `php artisan test` en cada
cambio y en GitHub Actions (CI) en cada pull request, sobre SQLite en
memoria; las migraciones y los datos de demostración se probaron además en
MariaDB 10.11. Las manuales se hacen en la computadora de la demo y en el
celular, siguiendo los pasos del diseño, y se cargan en
`RESULTADOS_MANUALES` del generador.

## 2. Detalle por caso

| Caso | Título | Tipo | Pruebas automáticas | Resultado |
|---|---|---|---|---|"""]
for cp, c, e, n, manual in filas:
    md.append(f"| {cp} | {c['titulo']} | {c['tipo']} | {n} | {e} |")

pendientes = [(cp, c) for cp, c, e, _, _ in filas if "pendiente" in e.lower()]
md.append(f"""
## 3. Pruebas manuales pendientes

Estos {len(pendientes)} casos tienen pasos que hay que hacer a mano (pantallas,
celular, mails o servicios de Google). Los pasos y los datos están en
[09-casos-de-prueba.md](09-casos-de-prueba.md); el resultado se anota en la
planilla [09-casos-de-prueba.csv](09-casos-de-prueba.csv) (columnas *Pasó* y
*Resultado obtenido*) y en `RESULTADOS_MANUALES`.
""")
for cp, c in pendientes:
    md.append(f"- [ ] **{cp}** {c['titulo']} ({c['cu']})")

md.append("""
## 4. Qué prueba automática cubre cada caso

Lista generada desde los comentarios de `api-web/tests`.
""")
for cp in casos:
    pruebas = cubre.get(cp, [])
    if pruebas:
        nombres = ", ".join(f"`{p.split(chr(92))[-1]}`" for p in sorted(set(pruebas)))
        md.append(f"- **{cp}**: {nombres}")
open(os.path.join(RAIZ, "09-resultado-pruebas.md"), "w", encoding="utf-8").write("\n".join(md) + "\n")

# ---------------------------------------------------------------- 6. Trazabilidad
estado_de = {cp: e for cp, _, e, _, _ in filas}
ruta = os.path.join(RAIZ, "10-trazabilidad.csv")
with open(ruta, encoding="utf-8-sig") as f:
    lector = list(csv.reader(f, delimiter=";"))
encabezado, filas_rf = lector[0], lector[1:]
i_cp, i_estado = encabezado.index("Caso de prueba"), encabezado.index("Estado")
for fila in filas_rf:
    cps = CP.findall(fila[i_cp])
    estados = [estado_de.get(cp, "") for cp in cps]
    if not cps:
        fila[i_estado] = "Sin caso de prueba"
    elif any("Falló" in e for e in estados):
        fila[i_estado] = "Implementado, con fallas"
    elif all(e == "Pasó" for e in estados):
        fila[i_estado] = "Implementado y probado"
    else:
        fila[i_estado] = "Implementado, falta prueba manual"
with open(ruta, "w", encoding="utf-8-sig", newline="") as f:
    w = csv.writer(f, delimiter=";", lineterminator="\n")
    w.writerow(encabezado)
    w.writerows(filas_rf)

print(f"{total} pruebas ({fallas} fallas); casos: {dict(cuenta)}")
