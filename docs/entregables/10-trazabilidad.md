# Elementos y trazabilidad – planilla viva

La planilla es [`10-trazabilidad.csv`](10-trazabilidad.csv) (separada por `;`
para que Excel en español la abra directo con doble clic).

Cada fila es un requerimiento funcional y se completa hacia la derecha a medida
que avanza el proyecto:

RF → Caso de uso → Pantalla → Clase/Tabla → Endpoint de la API → Caso de prueba → Estado

- **Etapa 0:** columnas de RF completas (esta versión).
- **Etapa 1:** casos de uso y clases/tablas.
- **Etapa 2:** pantallas y casos de prueba diseñados.
- **Etapas 3 a 6:** endpoints y resultado de las pruebas.
- **Etapa 7:** se pule y se pasa al formato del documento final (capítulo 10,
  como MyCoHelp: RF↔CU, Interfaz↔CU, Prueba↔RF, Clase↔Entidad, RNF↔diseño).

**Estado al cierre de la Etapa 1 (15/12/2026):** cada RF tiene su caso de uso
(CU-01 a CU-32, ver [06-casos-de-uso.md](06-casos-de-uso.md)) y su clase y
tabla (ver [07-diagrama-de-clases.md](07-diagrama-de-clases.md) y
[07-der.md](07-der.md)). En la columna *Clase / Tabla* se escribe
`Clase / tabla`; las pivotes no tienen clase. Se agregó RF-34.

**Estado al cierre de la Etapa 2:** cada RF tiene sus pantallas (IDs `W-xx`
y `M-xx` del [anexo de prototipos](anexo-prototipos.md)), su endpoint en la
API (detalle en [07-interfaces.md](07-interfaces.md) y en el
[contrato OpenAPI](anexos/openapi-v1.yaml)) y sus casos de prueba
([09-casos-de-prueba.md](09-casos-de-prueba.md)). En *Endpoint API*, `{c}` es
el comedor; una ruta sin verbo agrupa el listado y el alta/edición. RF-32 y
RF-33 (Google y push) quedan para el final del plan. En la Etapa 7 ya tienen su
endpoint y su caso de prueba: RF-32 (CP-ACC-09) y RF-33 (CP-NOT-04).

**Estado en la Etapa 7:** la columna *Estado* la completa
`anexos/generar-resultado-pruebas.py` con el resultado de las pruebas
([09-resultado-pruebas.md](09-resultado-pruebas.md)):

- **Implementado y probado**: todos sus casos de prueba pasaron.
- **Implementado, falta prueba manual**: las pruebas automáticas pasaron y
  queda una parte que se prueba a mano en la computadora o el celular.
- **Implementado, con fallas**: algún caso falló (hoy ninguno).

La correspondencia completa Clase ↔ Tabla (capítulo 10 de MyCoHelp) está en
el diagrama de clases, y la de CU ↔ RF, en el catálogo de casos de uso.
