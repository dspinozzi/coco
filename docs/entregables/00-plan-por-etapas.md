# CoCo – Plan de trabajo por etapas

| Versión | Fecha | Cambios |
|---|---|---|
| 1.0 | 15/12/2026 | Plan original (documento de trabajo fuera del repositorio) |
| 2.0 | 17/12/2026 | Pasa al repositorio. Se marca el estado real de cada etapa y se actualizan los supuestos con las decisiones tomadas |

El plan tiene 8 etapas (0 a 7). Primero se rehízo el diseño sobre las
decisiones del 15/12. Después se construye el software en incrementos, y cada
uno cierra con pruebas ejecutadas y entregables actualizados.

Las fechas del plan están en el Gantt ([02-gantt.md](02-gantt.md)). Este
documento explica **qué** incluye cada etapa y **por qué** el orden.

## 1. Principios del plan

1. **Diseño antes que código, pero sin cerrar todo.** Las etapas 0 a 2 dejan
   el diseño en versión 2.0. Cada etapa de código puede corregirlo y sube la
   versión (2.1, 2.2…), como en el modelo MyCoHelp.
2. **Cada incremento cierra completo.** Una etapa de código termina con la
   funcionalidad en la API y en la pantalla (web o celular), con sus casos de
   prueba ejecutados y con la trazabilidad actualizada.
3. **La trazabilidad se construye desde el día 1.** Una planilla viva con IDs
   únicos: RF → CU → pantalla → clase/tabla → endpoint → caso de prueba
   ([10-trazabilidad.md](10-trazabilidad.md)). Al final solo se pule.
4. **Primero el flujo crítico.** Lo que más valor y riesgo tiene es
   programación → confirmación del cocinero → descuento de stock → aviso. Va
   antes que lo accesorio (post-its, login social, reportes).
5. **Una sola aplicación Laravel para web y API.** Comparten modelos y reglas
   de negocio: la web usa sesión y la app Android usa tokens (Bearer). Así la
   lógica de descuento de stock existe en un solo lugar.
6. **Reparto web / celular por tipo de tarea.** La web es para administrar y
   planificar (comedores, colaboradores, recetas, programación, reportes,
   resumen de gastos). El celular es para la operación diaria (stock con
   escaneo, menú de hoy, confirmar lo cocinado, avisos, post-its, cargar un
   gasto).
7. **El documento final sigue el índice de MyCoHelp.** Cada entregable tiene
   su capítulo o anexo desde el principio.

## 2. Etapas

Estado al 17/12/2026. Los números de PR son del repositorio
`dspinozzi/coco`.

| Etapa | Contenido | Estado |
|---|---|---|
| 0 | Puesta a punto y realineación | Terminada (PR 1 a 4) |
| 1 | Análisis y modelo de datos | Terminada (PR 5) |
| 2 | Arquitectura, seguridad, interfaces y prototipos | Terminada (PR 6 y 7) |
| 3 | Backend base y web administrativa | Terminada (PR 8 y 9) |
| 4 | App Android base y escaneo | Terminada (PR 10 y 11) |
| 5 | Flujo crítico: recetas, programación, cocina y avisos | Terminada (PR 12 a 17) |
| 6 | Gastos, post-its y reportes | Terminada (gastos: PR 18; post-its: PR 19; reportes: PR 20) |
| 7 | Cierre, pruebas finales y presentación | En curso (ingreso con Google: PR 21; push: PR 22) |

### Etapa 0. Puesta a punto y realineación

Objetivo: que la documentación vieja diga lo mismo que las decisiones nuevas.

- Propuesta actualizada: Android nativo, multi-comedor, gastos y recetas
  separadas de la programación ([01-propuesta-cambios.md](01-propuesta-cambios.md)).
- RF y RNF v2.0 con IDs únicos ([04](04-requerimientos-funcionales.md), [05](05-requerimientos-no-funcionales.md)).
- Riesgos v2.0 sin duplicados ([03-riesgos.md](03-riesgos.md)) y Gantt nuevo.
- Planilla de trazabilidad con la primera columna (RF).
- Repositorio Git (monorepo `api-web/`, `android/`, `docs/`) y guía de
  instalación en Windows.

### Etapa 1. Análisis y modelo de datos

Objetivo: modelo completo, sin código.

- Diagrama de casos de uso v2.0 con los roles dentro de cada comedor
  ([06-casos-de-uso.md](06-casos-de-uso.md)) y su especificación
  ([06-especificacion-casos-de-uso.md](06-especificacion-casos-de-uso.md)).
- DER y diccionario de datos ([07-der.md](07-der.md)).
- Diagrama de clases alineado con el DER: el rol es un atributo de la
  membresía, no una subclase de Usuario ([07-diagrama-de-clases.md](07-diagrama-de-clases.md)).
- Cierre: el flujo crítico se recorre "en papel" sobre el DER sin que falte
  ningún dato ([07-validacion-flujo-critico.md](07-validacion-flujo-critico.md)).

### Etapa 2. Arquitectura, seguridad, interfaces y prototipos

- Arquitectura, componentes y despliegue ([07-arquitectura.md](07-arquitectura.md)).
- Seguridad: token, autorización por comedor y rol, contraseñas con hash,
  límite de intentos, auditoría de stock ([07-seguridad.md](07-seguridad.md)).
- Interfaces: contrato de la API (OpenAPI), Open Food Facts y formato de las
  exportaciones ([07-interfaces.md](07-interfaces.md)).
- Prototipos de pantallas del celular y de la web ([anexo-prototipos.md](anexo-prototipos.md)).
- Casos de prueba v2.0 con datos ficticios ([09-casos-de-prueba.md](09-casos-de-prueba.md)).

### Etapa 3. Backend base y web administrativa

- Laravel 13 + base de datos: migraciones del DER, registro e ingreso,
  tokens para la app, comedores, invitaciones, membresías y roles, con un
  middleware que controla que la persona pertenezca al comedor.
- Productos y stock con movimientos (ingreso, ajuste, merma) y mínimo.
- Web (Blade) para administrar comedores, colaboradores y stock.
- Pruebas automatizadas (PHPUnit).

### Etapa 4. App Android base y escaneo

- Android en Java: ingreso, elegir comedor, stock (lista, ficha, alta,
  movimientos).
- Escaneo de códigos de barras (Google code scanner) y autocompletado desde
  Open Food Facts, siempre a través del servidor.
- Prueba en un celular real.

### Etapa 5. Flujo crítico

- Recetas con ingredientes y rinde.
- Programación de menús en calendario (un formulario: receta, turno, rango de
  fechas y días de la semana), con quitar de varios días y deshacer.
- Menú del día y confirmación de lo cocinado, con descuento de stock en una
  sola transacción. Si se usa más de lo que hay, el stock queda en 0 y se
  registra la diferencia. "Usé otro", agregar productos y guardar como receta
  nueva.
- Productos genéricos con varios códigos de barras (una marca por código).
- Avisos: stock bajo, por vencer, menú sin confirmar, cambio de menú y
  avisos manuales, con preferencias por persona.

### Etapa 6. Gastos, post-its y reportes

Se entrega en tres partes:

1. **Gastos y donaciones en dinero** (CU-27 a CU-29): carga simple por ticket
   (fecha, categoría, monto, descripción y foto opcional), resumen mes a mes
   con gastado y donado por separado, categorías editables y exportación CSV.
   En el celular, la carga (M-13).
2. **Post-its** (CU-26): tablero del comedor en la web y en el celular (M-15).
3. **Reporte de stock** (CU-30) y exportación a Excel (XLSX) de stock y gastos.

### Etapa 7. Cierre, pruebas finales y presentación

- Mejoras que quedaron para el final: ingreso con Google (CU-31, entrega 1,
  PR 21) y notificaciones push (CU-32, entrega 2, PR 22). La configuración de Google
  y Firebase está en [docs/guias/google-y-firebase.md](../guias/google-y-firebase.md).
- Ejecución completa de los casos de prueba, con evidencia
  ([09-resultado-pruebas.md](09-resultado-pruebas.md), entrega 3).
- Trazabilidad final (columna *Estado* de
  [10-trazabilidad.csv](10-trazabilidad.csv), generada con el resultado).
- Manual de instalación y configuración final
  ([08-manual-instalacion.md](08-manual-instalacion.md)) y manual de uso
  ([anexo-manual-de-uso.md](anexo-manual-de-uso.md)), entrega 4. Falta que
  David lo pruebe en una máquina limpia.
- APK instalable ([guía para generarlo](../guias/generar-apk.md)) y demo en
  la computadora y el celular de David.
- Guion ([anexo-guion-video.md](anexo-guion-video.md)) y grabación del video
  comercial y de la demo.
- Documento consolidado con el índice de MyCoHelp: se arma con
  `consolidado/generar-consolidado.py` (Pandoc), con el capítulo 1 en
  [consolidado/01-propuesta.md](consolidado/01-propuesta.md). Quedan partes
  marcadas **[Completar]** para David.

## 3. Mapa de entregables

Cada entregable tiene una etapa donde nace y otras donde se actualiza. El
capítulo indica dónde va en el documento consolidado.

| Entregable | Nace | Se actualiza | Capítulo |
|---|---|---|---|
| Propuesta, Gantt, riesgos | 0 | Cada etapa (Gantt real contra plan) | 1, 2 y 3 |
| Requerimientos funcionales | 0 | 1 a 6 | 4 |
| Requerimientos no funcionales | 0 | 2 | 5 |
| Diagrama y especificación de casos de uso | 1 | 3 a 6 | 6 |
| Diagrama de clases | 1 | 3 a 6 | 7 |
| DER y componentes de base de datos | 1 | 3 a 6 (migraciones) | 7 |
| Arquitectura, componentes y despliegue | 2 | 7 | 7 |
| Especificaciones de seguridad | 2 | 3 | 7 |
| Interfaces entre sistemas (JSON, CSV, XLSX) | 2 | 3 a 6 | 7 |
| Prototipos de interfaz | 2 | 4 a 6 | Anexo |
| Diseño de casos de prueba | 2 | 3 a 6 | 9 |
| Resultado de la ejecución de pruebas | 3 | 4 a 7 | 9 |
| Elementos y trazabilidad | 0 | Todas | 10 |
| Manual de instalación y configuración | 0 | 7 | 8 |
| Manual de uso | 7 | — | Anexo |
| Aplicación y código web | 3 | 5 y 6 | Repositorio |
| Aplicación y código del celular | 4 | 5 y 6 | Repositorio y APK |
| Video comercial y demo | 7 | — | Entrega aparte |

## 4. Supuestos y decisiones (estado final)

Los supuestos del plan original, con lo que se decidió en cada caso.

| # | Supuesto | Estado |
|---|---|---|
| S1 | David programa solo | Confirmado: 21 horas por semana. Objetivo marzo de 2027, plan B julio, tope diciembre de 2027 |
| S2 | Laravel 13 con PHP 8.3 o superior y MySQL 8 | Laravel 13; en la computadora de David la base es MariaDB (compatible) |
| S3 | La app usa tokens de Laravel Sanctum, no un servidor OAuth propio | Confirmado. El login con Google queda para la Etapa 7 |
| S4 | App Android en Java | Confirmado. Retrofit para la API y Google code scanner para el código de barras (sin permiso de cámara) |
| S5 | Web con vistas Blade, sin framework JavaScript | Confirmado |
| S6 | La app necesita conexión | Confirmado. Confirmar lo cocinado exige conexión |
| S7 | Roles fijos por comedor, combinables | Confirmado: Administrador, Planificador de menú, Cocinero, Encargado de stock, Encargado de gastos y Solo lectura |
| S8 | Stock por producto con registro de movimientos | Confirmado: sin lotes, vencimiento opcional (se guarda el más próximo), una unidad por producto. Desde el 17/12 el producto es genérico y cada marca es un código de barras |
| S9 | Gastos no vinculados a las entradas de stock | Confirmado: gastos por ticket (monto total, sin precio por producto). La mercadería donada no tiene valor en pesos: va solo a Stock como ingreso de tipo Donación |
| S10 | Documento consolidado con anexos, como MyCoHelp | Confirmado. Formato validado por el profesor |

Las decisiones de diseño de detalle (RN y supuestos S-1 a S-22 de los casos de
uso) están en [06-especificacion-casos-de-uso.md](06-especificacion-casos-de-uso.md).
