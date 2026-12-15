# Documentación de CoCo

Fuentes de los entregables del Seminario Final. El documento consolidado se
arma al final (Etapa 7) en Word, con el índice de MyCoHelp, y se entrega por
Drive. Acá viven las versiones de trabajo, con su historia en Git.

## Entregables (numerados como los capítulos del documento final)

| Cap. | Entregable | Archivo | Versión | Etapa |
|---|---|---|---|---|
| 1 | Propuesta | Google Doc en Drive; cambios en [entregables/01-propuesta-cambios.md](entregables/01-propuesta-cambios.md) | 1.0 → 2.0 | 0 |
| 2 | Gantt | [entregables/02-gantt.md](entregables/02-gantt.md) | 2.0 borrador | 0 |
| 3 | Riesgos | [entregables/03-riesgos.md](entregables/03-riesgos.md) | 2.0 borrador | 0 |
| 4 | Requerimientos funcionales | [entregables/04-requerimientos-funcionales.md](entregables/04-requerimientos-funcionales.md) | 2.1 borrador | 0 → 1 |
| 5 | Requerimientos no funcionales | [entregables/05-requerimientos-no-funcionales.md](entregables/05-requerimientos-no-funcionales.md) | 2.0 borrador | 0 |
| 6 | Casos de uso: diagrama, catálogo y permisos | [entregables/06-casos-de-uso.md](entregables/06-casos-de-uso.md) | 2.0 borrador | 1 |
| 6 | Especificación de casos de uso (CU-01 a CU-32) | [entregables/06-especificacion-casos-de-uso.md](entregables/06-especificacion-casos-de-uso.md) | 2.0 borrador | 1 |
| 7 | DER y componentes de base de datos | [entregables/07-der.md](entregables/07-der.md) (+ [script de referencia](entregables/anexos/der-v2-referencia.sql)) | 2.0 borrador | 1 |
| 7 | Validación del DER con el flujo crítico | [entregables/07-validacion-flujo-critico.md](entregables/07-validacion-flujo-critico.md) (+ [prueba SQL](entregables/anexos/prueba-flujo-critico.sql)) | 1.0 | 1 |
| 7 | Diagrama de clases | [entregables/07-diagrama-de-clases.md](entregables/07-diagrama-de-clases.md) | 2.0 borrador | 1 |
| 7 | Arquitectura (componentes y despliegue) | [entregables/07-arquitectura.md](entregables/07-arquitectura.md) | 2.0 borrador | 2 |
| 7 | Detalle de interfaces entre sistemas | [entregables/07-interfaces.md](entregables/07-interfaces.md) (+ [contrato OpenAPI](entregables/anexos/openapi-v1.yaml)) | 1.0 borrador | 2 |
| 7 | Seguridad | [entregables/07-seguridad.md](entregables/07-seguridad.md) | 2.0 borrador | 2 |
| 8 | Manual de instalación | [guias/instalacion-windows.md](guias/instalacion-windows.md) (base) | 1.0 | 0 → 3 → 7 |
| 9 | Casos de prueba y resultados | [entregables/09-casos-de-prueba.md](entregables/09-casos-de-prueba.md) (+ [planilla](entregables/09-casos-de-prueba.csv)) | 2.0 diseño (sin ejecutar) | 2 a 7 |
| 10 | Elementos y trazabilidad | [entregables/10-trazabilidad.csv](entregables/10-trazabilidad.csv) | 0.3 (RF → CU → pantalla → clase/tabla → endpoint → prueba) | 0 a 7 |
| Anexo | Prototipos (inventario, navegación y wireframes) | [entregables/anexo-prototipos.md](entregables/anexo-prototipos.md) (+ [wireframes](prototipos/)); los de 2024 siguen en Figma, página "Antiguo" | 2.0 borrador | 2 |

## Documentos de diseño previos (Claude Docs, 15/12/2026)

Desde la Etapa 1, la versión vigente de los casos de uso y del DER es la del
repositorio (arriba). Los Claude Docs quedan como antecedente: el DER v1 y la
especificación v0.1 del flujo crítico.

- Plan de trabajo por etapas: <https://claude.ai/artifact/4ZqSxgiJcPN2j5rXDQx4NT>
- Modelo de datos (DER v1): <https://claude.ai/artifact/Jyt496ZLWZotHXEmX9wFSf>
- Casos de uso del flujo crítico: <https://claude.ai/artifact/CzW316h3GX6wLzEQeYtD8m>
- Revisión del stack: <https://claude.ai/artifact/RDKtyAqDcw8zTH5wxgHLd8>

## Diagramas

Los diagramas se escriben en Mermaid dentro de cada entregable (GitHub los
dibuja solos y draw.io los importa). Las imágenes SVG para el documento final
están en [`diagramas/`](diagramas/). Si se cambia un diagrama, hay que volver
a generar su SVG (ver [diagramas/README.md](diagramas/README.md)).

## Guías

- [Instalación del entorno en Windows 11](guias/instalacion-windows.md)
- [Flujo de trabajo con Git y GitHub](guias/flujo-de-trabajo-git.md)

## Convención de versiones

Como en MyCoHelp, cada entregable lleva versión. La v1.0 es la de 2024; la
v2.0 incorpora las decisiones del 15/12/2026. Cada etapa de código que corrija
el diseño sube la versión menor (2.1, 2.2…) y lo anota en el propio archivo.
