# Requerimientos funcionales – v2.1 (borrador)

Proyecto CoCo – Etapa 1 – 15/12/2026 – Estado: **borrador para revisar con David**

## Cambios de la v2.1 (Etapa 1)

Salieron de especificar los casos de uso
([06-especificacion-casos-de-uso.md](06-especificacion-casos-de-uso.md)):

- **RF-28 reescrito.** La donación de mercadería se registra en Stock como
  ingreso de tipo Donación; en Gastos queda solo su valor estimado, opcional y
  sin vínculo automático (supuesto S-21, a validar). Antes decía que la
  donación cargada en Gastos "genera" la entrada de stock, lo que contradecía
  la decisión de no vincular gastos y stock.
- **RF-34 nuevo.** Perfil propio y preferencias de avisos por persona
  (CU-25). Estaba implícito en RF-15 solo para el aviso de vencimiento.
- Cada RF ya tiene su caso de uso en la
  [planilla de trazabilidad](10-trazabilidad.csv).

## Qué cambió respecto de la v1.0 (sep-2024)

- **IDs únicos.** La v1.0 tenía `RFW4` y `RFW5` repetidos. Ahora cada
  requerimiento es `RF-xx` y no se reutiliza nunca un número (si uno se da de
  baja, queda marcado "Eliminado"). La columna *Origen v1* permite rastrear de
  dónde viene cada uno.
- **Columna Tipo completa.** Cada RF indica su módulo.
- **RF nuevos** por las decisiones del 15/12: multi-comedor, turnos, recetas
  separadas de la programación, menú de hoy, cambio de menú, menú sin confirmar,
  vencimientos, post-its, gastos, donaciones, borrado masivo protegido.
- **Preguntas abiertas de la v1.0 respondidas** (ver el final).
- La columna *Prioridad* usa MoSCoW: **M** = imprescindible (*must*),
  **S** = importante (*should*), **C** = deseable (*could*, si queda tiempo).

Plataforma: **W** = web, **M** = mobile (app Android), **W+M** = ambas.

## Acceso y comedores

| ID | Requerimiento | Tipo | Plataforma | Prioridad | Origen v1 |
|---|---|---|---|---|---|
| RF-01 | El sistema permitirá registrarse con nombre, apellido, email y contraseña, y verificará el email antes del primer ingreso. | Acceso | W+M | M | RFW1 |
| RF-02 | El sistema permitirá iniciar y cerrar sesión con email y contraseña. La web usa sesión; la app usa un token. | Acceso | W+M | M | RFW1 |
| RF-03 | El sistema permitirá recuperar la contraseña mediante un link enviado por email. | Acceso | W+M | S | Nuevo |
| RF-04 | El sistema permitirá crear un comedor (nombre, dirección, localidad, provincia). Quien lo crea queda como su administrador. | Comedores | W | M | RFW2 |
| RF-05 | Un usuario podrá pertenecer a varios comedores y elegir con cuál trabajar. Un administrador podrá tener varios comedores. | Comedores | W+M | M | Nuevo |
| RF-06 | El administrador podrá invitar colaboradores con un código de un solo uso y con vencimiento, que también podrá enviarse por email junto con un link para unirse. | Comedores | W | M | RFW3, RFW4 (2º) |
| RF-07 | Un usuario registrado podrá unirse a un comedor ingresando el código o abriendo el link de invitación. | Comedores | W+M | M | RFW3 |
| RF-08 | El administrador podrá asignar y quitar roles a cada colaborador dentro de su comedor, y quitar colaboradores. Roles fijos y combinables: Administrador, Planificador, Cocinero, Stock, Gastos y Solo lectura. | Usuarios y roles | W | M | RFW4 (1º) |
| RF-09 | El sistema mostrará y permitirá a cada usuario solo lo que habilitan sus roles en ese comedor (matriz de permisos). Todos los roles pueden ver menús, stock y avisos; los gastos solo los ven Administrador y Gastos. | Usuarios y roles | W+M | M | RFW5 (1º) |
| RF-10 | El administrador podrá definir los turnos de comida de su comedor (por ejemplo desayuno, almuerzo, merienda, cena o retiro de vianda). | Comedores | W | M | Nuevo |

## Stock

| ID | Requerimiento | Tipo | Plataforma | Prioridad | Origen v1 |
|---|---|---|---|---|---|
| RF-11 | El sistema permitirá dar de alta, modificar y dar de baja productos: nombre, categoría, unidad de medida (una sola por producto, elegida en el alta), stock mínimo, código de barras y vencimiento opcional. | Stock | W+M | M | RFW5 (2º) |
| RF-12 | La app permitirá cargar un producto leyendo su código de barras con la cámara. El sistema consultará Open Food Facts (desde el servidor) para autocompletar nombre y categoría. | Stock | M | M | RFW7 |
| RF-13 | El sistema registrará cada movimiento de stock (entrada por compra, entrada por donación, ajuste, salida por consumo) con fecha, usuario y cantidad, y mostrará su historial. | Stock | W+M | M | Nuevo |
| RF-14 | El sistema avisará cuando un producto quede por debajo de su stock mínimo o sin stock. | Avisos | W+M | M | RFW10 |
| RF-15 | El sistema avisará de los productos próximos a vencer. El administrador puede desactivar el aviso para el comedor y cada persona puede desactivarlo para sí (activado por defecto). | Avisos | W+M | S | Nuevo |

## Recetas, programación y cocina (flujo crítico)

| ID | Requerimiento | Tipo | Plataforma | Prioridad | Origen v1 |
|---|---|---|---|---|---|
| RF-16 | El sistema permitirá crear, modificar y dar de baja recetas con sus ingredientes (producto y cantidad) y su rinde en porciones. | Recetas | W | M | RFW6 |
| RF-17 | El sistema permitirá programar una receta con un único formulario: turno, fecha desde, fecha hasta y días de la semana tildados (todos por defecto), solo hasta fin del año en curso. Habrá un solo menú por comedor, fecha y turno; si hay choques, se mostrarán para reemplazar u omitir. | Programación | W | M | RFW9 |
| RF-18 | Al programar, el sistema estimará la mercadería necesaria y la comparará con el stock. Si falta algún producto lo informará, pero permitirá guardar igual. | Programación | W | M | RFW8 |
| RF-19 | El sistema mostrará un calendario con los menús programados por día y turno. | Programación | W+M | M | RFW9 |
| RF-20 | El planificador podrá borrar en bloque los días generados por una programación, con protección: vista previa de los días afectados, solo días futuros sin confirmar, confirmación escrita, borrado lógico y opción de deshacer. | Programación | W | S | Nuevo |
| RF-21 | La app mostrará al cocinero el menú de hoy por turno, con las cantidades escaladas a las porciones previstas. | Cocina | M | M | Nuevo |
| RF-22 | El cocinero podrá cambiar la receta del día indicando un motivo (por ejemplo, falta de un producto). El sistema avisará del cambio al comedor. | Cocina | M | M | Nuevo |
| RF-23 | El cocinero o el planificador podrán confirmar el menú indicando las porciones reales y ajustando las cantidades usadas. Al confirmar, el sistema descontará el stock en una sola operación. Si se consume más de lo que hay, el stock queda en 0 y la diferencia se registra como faltante. | Cocina | W+M | M | Nuevo |
| RF-24 | Si un menú pasado no se confirmó, el sistema avisará al día siguiente para confirmarlo tarde o marcarlo como no realizado. | Avisos | W+M | S | Nuevo |

## Comunicación

| ID | Requerimiento | Tipo | Plataforma | Prioridad | Origen v1 |
|---|---|---|---|---|---|
| RF-25 | El sistema tendrá una bandeja de avisos por usuario con los avisos automáticos (stock bajo, por vencer, cambio de menú, menú sin confirmar) y los avisos manuales que envíe un colaborador. | Avisos | W+M | M | RFW10 |
| RF-26 | El sistema tendrá un tablero de post-its por comedor, donde los colaboradores dejan recordatorios visibles para todo el equipo (no es un chat). | Comunicación | W+M | S | Nuevo |
| RF-34 | Cada persona podrá editar sus datos (nombre, celular, email, contraseña) y elegir, en cada comedor, qué avisos automáticos recibe. Todos vienen activados. | Avisos | W+M | S | Nuevo |

## Gastos y reportes

| ID | Requerimiento | Tipo | Plataforma | Prioridad | Origen v1 |
|---|---|---|---|---|---|
| RF-27 | Los roles Administrador y Gastos podrán cargar gastos: fecha, categoría, monto y detalle. | Gastos | W+M | M | RFW11 |
| RF-28 | El sistema permitirá registrar donaciones en dinero o en mercadería, separadas de los gastos. La mercadería donada se carga en Stock como ingreso de tipo "donación"; en Gastos se puede registrar, de forma opcional, su valor estimado. | Gastos | W+M | S | Nuevo |
| RF-29 | Cada comedor tendrá categorías de gasto cargadas por defecto (Alimentos; Gas y servicios; Limpieza e higiene; Utensilios y equipamiento; Transporte; Otros), que el administrador podrá editar. | Gastos | W | S | Nuevo |
| RF-30 | El sistema mostrará un resumen mes a mes de gastos por categoría y de donaciones, visible solo para Administrador y Gastos. | Reportes | W | M | RFW11 |
| RF-31 | El sistema emitirá un reporte de stock con filtros (categoría, stock bajo, por vencer) y permitirá exportarlo, junto con el de gastos, a XLS/CSV. | Reportes | W | S | RFW11 |

## Mejoras al final del plan

| ID | Requerimiento | Tipo | Plataforma | Prioridad | Origen v1 |
|---|---|---|---|---|---|
| RF-32 | El sistema permitirá iniciar sesión con una cuenta de Google. | Acceso | W+M | C | Propuesta (login social) |
| RF-33 | La app recibirá los avisos como notificaciones push aunque esté cerrada. | Avisos | M | C | RFW10 |

## Preguntas abiertas de la v1.0 y sus respuestas (15/12/2026)

**Menú**

1. *¿Cómo se conforman los menús?* Se separan en receta (ingredientes y rinde) y programación (qué receta, qué turno, qué días). RF-16 y RF-17.
2. *¿Validar stock al cargar el menú?* Se informa lo que falta, pero se permite guardar. RF-18.
3. *¿Informar o impedir?* Informar. RF-18.
4. *¿Quién elige los días?* El rol Planificador. RF-17.
5. *¿El cocinero elige de una lista?* El cocinero ve el menú programado y puede cambiar la receta del día. RF-21 y RF-22.
6. *¿El cocinero puede cambiar el menú de un día?* Sí, con motivo y aviso. RF-22.

**Permisos y roles**

1. *¿Cuántos roles?* Seis, fijos y combinables. RF-08.
2. *¿Se pueden crear roles?* No.
3. a 5. *¿Cómo se invita?* Código de un solo uso, enviable por email con link; no requiere una segunda aprobación porque el código lo genera el administrador. RF-06 y RF-07.

**Stock**

1. *¿Cómo informar el stock?* Listado con indicador de stock bajo, reporte con filtros y exportación. RF-14 y RF-31.
2. *¿A quién llegan los avisos?* A los miembros del comedor según su rol; el de vencimiento se puede desactivar. RF-14, RF-15 y RF-25.
3. *¿Cómo cargar stock aparte del escáner?* Carga manual en web o app. RF-11 y RF-13.
