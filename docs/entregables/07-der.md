# DER y componentes de base de datos – v2.0 (borrador)

Proyecto CoCo – Etapa 1 – 15/12/2026 – Estado: **borrador para revisar con David**

Capítulo 7 del documento final (en MyCoHelp el DER va dentro de
"Arquitectura", junto con el diagrama de clases). Motor: **MySQL 8** (en la
máquina de David, MariaDB de XAMPP, compatible con todo lo que se usa acá
salvo donde se indica).

## Historia de versiones

| Versión | Fecha | Cambio |
|---|---|---|
| 1.0 | sep-2024 | Borrador de 5 tablas (Usuarios con PK email, Comedor, Menú, Producto, Notificación) |
| v1 (Claude Doc) | 15/12/2026 | 24 tablas en 6 módulos, con las decisiones de David |
| **2.0** | 15/12/2026 | 25 tablas. Ajustes que salieron de especificar los 32 CU y de recorrer el flujo crítico "en papel" ([07-validacion-flujo-critico.md](07-validacion-flujo-critico.md)) |
| 2.1 | 17/12/2026 | 26 tablas. Productos genéricos con varios códigos de barras (cambio 18) |
| 2.2 | 17/12/2026 | Reemplazos y agregados al confirmar: `consumo_detalles.reemplaza_producto_id` (cambio 19) |
| 2.3 | 17/12/2026 | `dispositivos.personal_access_token_id`: el celular queda atado a la sesión de la app (cambio 21) |

### Qué cambió de la v1 a la v2.0 y por qué

| # | Cambio | Por qué (CU / RN) |
|---|---|---|
| 1 | `menus_programados.programacion_id` pasa a **NULL** y se agrega `no_planificado` | El cocinero puede cocinar sin menú programado (CU-04 FA3): ese menú no nace de ninguna programación |
| 2 | `menus_programados`: `no_realizado_por`, `no_realizado_at`, `motivo_no_realizado` | "No se cocinó" (CU-04 FA4, CU-08 FA1) es distinto de "lo quitó el planificador" (Cancelado) y necesita quién, cuándo y por qué |
| 3 | `menus_programados.cancelacion_lote` | Para que "Deshacer" un borrado masivo restaure **exactamente** esos días y no otros (CU-02 FA5, RN-13) |
| 4 | `consumos.clave_idempotencia` (UQ) y `consumos.motivo` | Un reintento por corte de conexión no descuenta dos veces (CU-04 E3, RN-07). El motivo es opcional: una nota de quien confirma (RN-08) |
| 5 | `notificaciones.cerrada_at`, `actualizada_at` y columna generada `alerta_stock_abierta` (UQ) | Una sola alerta de stock abierta por producto, que se actualiza y se cierra sola (CU-05, RN-09). El aviso de menú sin confirmar se cierra para todos al resolverse (CU-08) |
| 6 | Tipos de aviso nuevos: `diferencia_stock`, `menu_no_realizado` | Avisar al Encargado de stock cuando se confirmó más de lo que había (CU-04 E1) y avisar que un menú no se hizo (CU-06) |
| 7 | Tabla nueva **`consultas_open_food_facts`** | Caché de las consultas por código de barras, para respetar el límite de uso de la API (CU-19, RNF-22) |
| 8 | `movimientos_stock.tipo` suma `inicial` | El stock inicial del alta de producto queda como movimiento propio, no como "ajuste" (CU-18, RN-18) |
| 9 | UQ `recetas (comedor_id, nombre)`, UQ `consumo_detalles (consumo_id, producto_id)`, UQ `comedores (propietario_id, nombre)` | Reglas de CU-01 E2, RN-02 y CU-12 E2 llevadas a la base |
| 10 | `CHECK (stock_actual >= 0)` en `productos` | El stock nunca queda negativo (RN-18, S-11): defensa en la base además del backend |
| 11 | Se quita `gastos.forma` y `monto` pasa a obligatorio; se agrega `membresias.baja_at` | Decisión de David (15/12): la mercadería donada no tiene valor monetario, no computa en gastos y solo se registra en stock (ingreso tipo `donacion`). `gastos` queda solo para dinero. `baja_at` sirve para saber cuándo se quitó a alguien y reactivarlo (CU-15 FA2) |
| 12 | `preferencias_notificacion.tipo` solo admite tipos automáticos | Lo manual no se puede apagar (RN-10) |
| 13 | Destinatarios de stock bajo: se suma el Planificador | Lo pide CU-05 (el supuesto S8 de la v1 decía solo ADMIN y STOCK) |
| 14 | `movimientos_stock.saldo_resultante`, `unidades_medida.entera`, `programaciones.dias_generados`, `postits.archivado_por`, `usuarios.remember_token` | Detalles que pidieron los CU: historial sin recalcular (CU-21), redondeo de RN-04, mensaje de CU-02 paso 7, auditoría de CU-26 FA1 y "recordarme" de la web |
| 15 | `notificaciones.mensaje` pasa de 500 a 1000 caracteres | El aviso diario de vencimientos lista varios productos (CU-07) |
| 16 | La tabla `servicios` pasa a llamarse **`turnos`** (y `servicio_id`, `turno_id`) | Decisión de David (15/12): en las pantallas, la API y los CU se dice "turno"; además "servicio" se confundía con los servicios de negocio de Laravel (`app/Servicios`) |
| 17 | `usuarios.intentos_fallidos` y `bloqueado_at`; `comedores.alerta_menu_sin_confirmar` y `hora_avisos`; las invitaciones vencen a las 24 horas | Decisiones de David (15/12): bloqueo de la cuenta a los 5 intentos con desbloqueo por mail (CU-10 E3) y centro de avisos del Administrador (CU-17) |
| 18 | Tabla nueva **`producto_codigos`**; salen `productos.codigo_barras` y `productos.marca`; se agrega `movimientos_stock.marca` | Decisión de David (17/12): el mismo arroz de dos marcas quedaba como dos productos y la receta usaba uno solo, así que al cocinar faltaba "arroz" aunque hubiera del otro. Ahora el producto es genérico (lo que se cocina, con un solo stock) y cada marca o presentación es un código de barras. Al escanear un código nuevo se pregunta "¿Qué producto es?" (CU-19). La marca de cada ingreso queda en el historial |
| 19 | `consumo_detalles.reemplaza_producto_id` (FK → productos, NULL) | Decisión de David (17/12): al confirmar, el cocinero puede indicar "Usé otro" (Carne en lugar de Pollo, solo por ese día: la receta no cambia) o agregar un producto que la receta no tenía (RN-20). En un reemplazo guarda el ingrediente reemplazado; en un agregado queda NULL y `cantidad_teorica` también. Así el plan contra real muestra qué se cambió y el stock baja del producto usado de verdad |
| 20 | `gastos`: la donación va siempre sin categoría (CHECK) | Al programar CU-27 (Etapa 6): con categoría opcional, una donación podía terminar sumada al gráfico "por categoría" de los gastos. Así las dos cosas quedan separadas también en la base |
| 21 | `dispositivos.personal_access_token_id` (FK → `personal_access_tokens`, borrado en cascada) | Al programar CU-32 (Etapa 7): sin esta columna, un celular donde la persona cerró sesión (o cambió la contraseña) seguía recibiendo sus avisos. Con la FK, al revocarse el token se borra el dispositivo, y la sesión vencida (7 días sin uso) también corta los push (SEG-33) |

## Convenciones

- Tablas en **plural** y `snake_case`, en español, como espera Laravel
  (`Receta` ↔ `recetas`). Donde el plural en español no es el que Laravel
  adivina (`Rol` ↔ `roles`, `UnidadMedida` ↔ `unidades_medida`), el modelo lo
  declara con `$table` (ver [07-diagrama-de-clases.md](07-diagrama-de-clases.md)).
- PK `id` `BIGINT UNSIGNED AUTO_INCREMENT`; en catálogos chicos, `TINYINT` o
  `SMALLINT`. FK con el nombre `<tabla_en_singular>_id`.
- Las columnas `created_at` y `updated_at` (Eloquent las completa solo) están
  en casi todas las tablas y no se repiten en el diccionario. Se indica cuando
  una tabla **no** las tiene.
- Bajas lógicas con `activo` (BOOLEAN) o con una fecha (`*_at`). Ninguna tabla
  con historial se borra físicamente (decisión 12).
- Cantidades `DECIMAL(12,3)` (hasta 999.999.999,999 en la unidad del
  producto); montos `DECIMAL(12,2)` en pesos.
- Charset `utf8mb4` y collation `utf8mb4_unicode_ci` (acentos y ñ, búsqueda
  sin distinguir mayúsculas).
- **Tabla de usuarios.** Laravel trae una migración `users`. CoCo usa
  `usuarios` para respetar la convención del proyecto: en la Etapa 3 se
  reemplaza esa migración y el modelo `Usuario` declara `$table = 'usuarios'`
  (Sanctum y el login funcionan igual, solo hay que indicar el modelo en
  `config/auth.php`).

## Diagrama DER

La notación es "pata de gallo": `||` uno, `o|` cero o uno, `|{` uno o muchos,
`o{` cero o muchos. Se muestran las claves y los campos principales; el
detalle completo está en el diccionario. Los campos de auditoría que apuntan a
`usuarios` (`creado_por`, `confirmado_por`, etc.) no se dibujan como líneas
para que el diagrama se pueda leer.

El código se pega en draw.io (*Organizar → Insertar → Avanzado → Mermaid*)
para generar el `.drawio` del entregable. La imagen está en
[`docs/diagramas/der-v2.svg`](../diagramas/der-v2.svg).

```mermaid
erDiagram
    usuarios ||--o{ comedores : "es propietario"
    usuarios ||--o{ membresias : participa
    comedores ||--o{ membresias : "da acceso"
    membresias ||--|{ membresia_roles : "tiene roles"
    roles ||--o{ membresia_roles : "se asigna"
    comedores ||--o{ invitaciones : genera
    roles ||--o{ invitaciones : "rol inicial"
    invitaciones |o--o| membresias : "da origen a"
    usuarios ||--o{ dispositivos : registra

    comedores ||--o{ productos : tiene
    categorias_producto ||--o{ productos : clasifica
    unidades_medida ||--o{ productos : "se mide en"
    productos ||--o{ movimientos_stock : "se mueve"
    productos ||--o{ producto_codigos : "se reconoce por"
    consultas_open_food_facts |o..o{ productos : "autocompleta"

    comedores ||--o{ recetas : tiene
    recetas ||--|{ receta_ingredientes : lleva
    productos ||--o{ receta_ingredientes : "es ingrediente"

    comedores ||--o{ turnos : define
    recetas ||--o{ programaciones : "se programa"
    turnos ||--o{ programaciones : "en el turno"
    programaciones |o--o{ menus_programados : genera
    turnos ||--o{ menus_programados : "se sirve en"
    recetas ||--o{ menus_programados : "receta vigente"
    recetas |o--o{ menus_programados : "receta original"
    menus_programados ||--o| consumos : "se confirma"
    consumos ||--|{ consumo_detalles : detalla
    productos ||--o{ consumo_detalles : "se consume"
    productos |o--o{ consumo_detalles : "reemplazado en"
    consumo_detalles |o--o| movimientos_stock : genera

    comedores ||--o{ categorias_gasto : "categorias propias"
    categorias_gasto |o--o{ gastos : agrupa
    comedores ||--o{ gastos : registra

    comedores ||--o{ notificaciones : emite
    notificaciones ||--|{ notificacion_destinatarios : "se envia a"
    usuarios ||--o{ notificacion_destinatarios : recibe
    membresias ||--o{ preferencias_notificacion : "elige avisos"
    productos |o--o{ notificaciones : "alerta de"
    menus_programados |o--o{ notificaciones : "aviso de"
    comedores ||--o{ postits : "tablero de"
    usuarios ||--o{ postits : escribe
    roles |o--o{ postits : "dirigido a"

    usuarios {
        bigint id PK
        varchar email UK
        varchar password "NULL si usa Google"
        enum proveedor_login "local google"
        timestamp email_verificado_at
        tinyint intentos_fallidos
        timestamp bloqueado_at
        bool activo
    }
    comedores {
        bigint id PK
        bigint propietario_id FK
        varchar nombre
        bool alerta_vencimiento
        tinyint dias_aviso_vencimiento
        bool alerta_menu_sin_confirmar
        time hora_avisos
        bool activo
    }
    roles {
        tinyint id PK
        varchar codigo UK "ADMIN MENU COCINA STOCK GASTOS LECTURA"
    }
    membresias {
        bigint id PK
        bigint comedor_id FK
        bigint usuario_id FK
        enum estado "activo baja"
        bigint invitacion_id FK "NULL para el propietario"
    }
    membresia_roles {
        bigint membresia_id PK,FK
        tinyint rol_id PK,FK
        bigint asignado_por FK
    }
    invitaciones {
        bigint id PK
        bigint comedor_id FK
        char codigo UK
        tinyint rol_inicial_id FK
        timestamp vence_at
        timestamp usada_at
        timestamp anulada_at
    }
    dispositivos {
        bigint id PK
        bigint usuario_id FK
        bigint personal_access_token_id FK
        varchar token_push UK
    }
    unidades_medida {
        tinyint id PK
        varchar codigo UK
    }
    categorias_producto {
        smallint id PK
        varchar nombre UK
    }
    productos {
        bigint id PK
        bigint comedor_id FK
        smallint categoria_id FK
        tinyint unidad_medida_id FK
        varchar nombre "generico, sin marca"
        decimal stock_actual "CHECK mayor o igual a 0"
        decimal stock_minimo
        date fecha_vencimiento
        bool activo
    }
    producto_codigos {
        bigint id PK
        bigint comedor_id FK
        bigint producto_id FK
        varchar codigo_barras "UQ con comedor_id"
        varchar marca
    }
    movimientos_stock {
        bigint id PK
        bigint producto_id FK
        enum tipo "inicial compra donacion consumo ajuste merma"
        decimal cantidad "positiva entra, negativa sale"
        varchar marca "solo ingresos"
        bigint consumo_detalle_id FK
        bigint usuario_id FK
    }
    consultas_open_food_facts {
        varchar codigo_barras PK
        bool encontrado
        json respuesta
        timestamp consultado_at
    }
    recetas {
        bigint id PK
        bigint comedor_id FK
        varchar nombre "UQ con comedor_id"
        smallint porciones_base
        bool activo
    }
    receta_ingredientes {
        bigint id PK
        bigint receta_id FK
        bigint producto_id FK
        decimal cantidad
    }
    turnos {
        bigint id PK
        bigint comedor_id FK
        varchar nombre
        enum modalidad "en_local vianda"
        tinyint orden
    }
    programaciones {
        bigint id PK
        bigint comedor_id FK
        bigint receta_id FK
        bigint turno_id FK
        date fecha_desde
        date fecha_hasta
        set dias_semana
        smallint porciones_estimadas
    }
    menus_programados {
        bigint id PK
        bigint programacion_id FK "NULL si no planificado"
        bigint turno_id FK
        date fecha
        bigint receta_id FK
        bigint receta_original_id FK
        enum estado "programado confirmado no_realizado cancelado"
        char cancelacion_lote
        tinyint vigente "generada, UQ con fecha y turno"
    }
    consumos {
        bigint id PK
        bigint menu_programado_id FK,UK
        smallint porciones_reales
        char clave_idempotencia UK
        bigint confirmado_por FK
        timestamp confirmado_at
    }
    consumo_detalles {
        bigint id PK
        bigint consumo_id FK
        bigint producto_id FK
        bigint reemplaza_producto_id FK
        decimal cantidad_teorica
        decimal cantidad_real
        decimal cantidad_sin_stock
    }
    categorias_gasto {
        smallint id PK
        bigint comedor_id FK
        varchar nombre "UQ con comedor_id"
        bool activo
    }
    gastos {
        bigint id PK
        bigint comedor_id FK
        enum tipo "gasto donacion"
        smallint categoria_gasto_id FK
        date fecha
        decimal monto
    }
    notificaciones {
        bigint id PK
        bigint comedor_id FK
        enum tipo
        bigint producto_id FK
        bigint menu_programado_id FK
        timestamp cerrada_at
        bigint alerta_stock_abierta "generada, UQ"
    }
    notificacion_destinatarios {
        bigint notificacion_id PK,FK
        bigint usuario_id PK,FK
        timestamp leida_at
    }
    preferencias_notificacion {
        bigint membresia_id PK,FK
        enum tipo PK
        bool activa
    }
    postits {
        bigint id PK
        bigint comedor_id FK
        bigint autor_id FK
        varchar texto
        tinyint rol_destino_id FK
        date vence_el
        timestamp archivado_at
    }
```

## Diccionario de datos

Columnas: **Campo**, **Tipo** MySQL, **Clave** (PK primaria, FK foránea, UQ
única) y **Descripción**. "NULL" indica que el dato es opcional; si no dice
nada, es obligatorio (`NOT NULL`).

### Módulo 1: Acceso, comedores y roles

**`usuarios`** — una persona registrada en CoCo, independiente de los
comedores en los que participe.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador interno. Reemplaza al email como PK del borrador de 2024 |
| nombre | VARCHAR(80) | | Nombre |
| apellido | VARCHAR(80) | | Apellido |
| email | VARCHAR(150) | UQ | Usuario de inicio de sesión. Puede cambiar sin romper relaciones |
| celular | VARCHAR(30) NULL | | Teléfono de contacto |
| password | VARCHAR(255) NULL | | Hash bcrypt (RN-14). NULL si entra solo con Google |
| proveedor_login | ENUM('local','google') | | Cómo se registró. Por defecto `local` |
| proveedor_id | VARCHAR(100) NULL | | Identificador que devuelve Google (CU-31) |
| email_verificado_at | TIMESTAMP NULL | | Cuándo verificó el email (CU-09). NULL = sin verificar, no puede entrar |
| remember_token | VARCHAR(100) NULL | | Lo usa Laravel para "recordarme" en la web |
| intentos_fallidos | TINYINT UNSIGNED | | Intentos de ingreso fallidos seguidos. Vuelve a 0 al entrar bien o al desbloquear. Por defecto 0 (CU-10 E3) |
| bloqueado_at | TIMESTAMP NULL | | Cuándo se bloqueó al llegar a 5 intentos. NULL = no bloqueado; se limpia con el link del mail |
| activo | BOOLEAN | | Baja lógica de la cuenta. Por defecto TRUE |

**`comedores`** — cada comedor es privado de su administrador propietario.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| propietario_id | BIGINT UNSIGNED | FK → usuarios | Quien lo creó y es su dueño (siempre ADMIN, RN-16) |
| nombre | VARCHAR(120) | UQ (propietario_id, nombre) | Nombre del comedor |
| direccion | VARCHAR(150) | | Calle y número |
| localidad | VARCHAR(80) | | Localidad |
| provincia | VARCHAR(60) | | Provincia |
| codigo_postal | VARCHAR(10) NULL | | Código postal |
| alerta_vencimiento | BOOLEAN | | Aviso de productos por vencer para todo el comedor. Por defecto TRUE (CU-17) |
| dias_aviso_vencimiento | TINYINT UNSIGNED | | Días de anticipación, 1 a 30. Por defecto 7 |
| alerta_menu_sin_confirmar | BOOLEAN | | Aviso de menú sin confirmar para todo el comedor (CU-08). Por defecto TRUE |
| hora_avisos | TIME | | Hora de los avisos diarios (CU-07 y CU-08). Por defecto 07:00 (CU-17) |
| activo | BOOLEAN | | Baja lógica (CU-17 FA2) |

**`roles`** — catálogo fijo de seis filas, cargado por un *seeder*.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | TINYINT UNSIGNED | PK | Identificador |
| codigo | VARCHAR(20) | UQ | `ADMIN`, `MENU`, `COCINA`, `STOCK`, `GASTOS`, `LECTURA`. El backend decide los permisos por este código |
| nombre | VARCHAR(50) | | Texto visible: Administrador, Planificador de menú, Cocinero, Encargado de stock, Encargado de gastos, Solo lectura |
| descripcion | VARCHAR(255) NULL | | Qué puede hacer (se muestra en CU-16) |

Sin `created_at`/`updated_at`: es un catálogo que no cambia.

**`membresias`** — relación muchos a muchos entre usuarios y comedores: "esta
persona participa de este comedor".

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor |
| usuario_id | BIGINT UNSIGNED | FK → usuarios | Persona |
| estado | ENUM('activo','baja') | | `activo` desde que usa la invitación; `baja` cuando el admin la quita |
| invitacion_id | BIGINT UNSIGNED NULL | FK → invitaciones | Invitación con la que entró (la última, si se reactivó). NULL para el propietario |
| baja_at | TIMESTAMP NULL | | Cuándo se la dio de baja |
| | | UQ (comedor_id, usuario_id) | Una persona no está dos veces en el mismo comedor; si vuelve, se reactiva la misma fila |

**`membresia_roles`** — los roles de esa persona en ese comedor (uno o más).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| membresia_id | BIGINT UNSIGNED | PK, FK → membresias | Membresía |
| rol_id | TINYINT UNSIGNED | PK, FK → roles | Rol |
| asignado_por | BIGINT UNSIGNED | FK → usuarios | Quién lo asignó (auditoría) |

**`invitaciones`** — código para sumar a alguien a un comedor (CU-14, CU-15).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor al que invita |
| codigo | CHAR(8) | UQ | Sin letras confusas (RN-15). Se muestra como `K7P2-QX9M` |
| email | VARCHAR(150) NULL | | A quién se envió por mail. NULL si se compartió a mano |
| rol_inicial_id | TINYINT UNSIGNED | FK → roles | Rol que recibe al unirse |
| creada_por | BIGINT UNSIGNED | FK → usuarios | Administrador que la generó |
| vence_at | TIMESTAMP | | Vencimiento (24 horas, RN-15) |
| usada_por | BIGINT UNSIGNED NULL | FK → usuarios | Quién la usó |
| usada_at | TIMESTAMP NULL | | Cuándo. Usada = no sirve más |
| anulada_at | TIMESTAMP NULL | | El admin la anuló |

**`dispositivos`** — celulares para notificaciones push (CU-32, Etapa 7).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| usuario_id | BIGINT UNSIGNED | FK → usuarios | Dueño del celular |
| personal_access_token_id | BIGINT UNSIGNED | FK → personal_access_tokens | Sesión de la app que lo registró. Al cerrar sesión o revocar el token se borra la fila (cascada, cambio 21) |
| token_push | VARCHAR(255) | UQ | Token de Firebase Cloud Messaging. Si otra persona lo registra (mismo celular), pasa a ser de ella |
| ultimo_uso_at | TIMESTAMP NULL | | Para limpiar tokens viejos |

### Módulo 2: Stock

**`unidades_medida`** — catálogo global: kg, g, l, ml, u (unidad), paq
(paquete). Sin conversiones (S-3).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | TINYINT UNSIGNED | PK | Identificador |
| codigo | VARCHAR(10) | UQ | `kg`, `g`, `l`, `ml`, `u`, `paq` |
| nombre | VARCHAR(30) | | Kilogramo, Gramo, Litro, Mililitro, Unidad, Paquete |
| entera | BOOLEAN | | TRUE para `u` y `paq`: las cantidades teóricas se redondean hacia arriba al entero (RN-04) |

**`categorias_producto`** — catálogo global del tipo de producto (Almacén,
Lácteos, Carnes, Verduras y frutas, Panificados, Bebidas, Limpieza, Otros).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | SMALLINT UNSIGNED | PK | Identificador |
| nombre | VARCHAR(50) | UQ | Nombre |

**`productos`** — el maestro de materiales de cada comedor, con su saldo.
Desde la v2.1 es **genérico**: "Arroz largo fino", sin marca. Las marcas y
presentaciones son sus códigos de barras (`producto_codigos`), así todas suman
un solo stock y las recetas siempre encuentran el producto.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Cada comedor tiene sus productos (S3 de la v1) |
| categoria_id | SMALLINT UNSIGNED | FK → categorias_producto | Tipo de producto |
| unidad_medida_id | TINYINT UNSIGNED | FK → unidades_medida | Única unidad del producto; stock, recetas y consumos se expresan en ella |
| nombre | VARCHAR(120) | | Nombre genérico, sin la marca ("Arroz largo fino") |
| stock_actual | DECIMAL(12,3) | CHECK ≥ 0 | Saldo. Solo lo cambia el backend junto con un movimiento (RN-18) |
| stock_minimo | DECIMAL(12,3) | | Umbral de la alerta de stock bajo. 0 = solo avisar sin stock |
| fecha_vencimiento | DATE NULL | | Vencimiento más próximo conocido (RN-19, S-19) |
| origen | ENUM('manual','open_food_facts','catalogo_coco') | | De dónde salieron los datos del alta. `catalogo_coco`: los sugirió otro comedor que ya tenía el mismo código (catálogo compartido) |
| activo | BOOLEAN | | Baja lógica. También queda inactivo el producto que se unió a otro (duplicados) |

**`producto_codigos`** — los códigos de barras de cada producto (nueva en
v2.1). Cada uno es una marca o presentación: "Gallo 1 kg", "Molinos Ala 500 g".

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Repetido del producto para poder defender la clave única en la base |
| producto_id | BIGINT UNSIGNED | FK → productos | Producto genérico al que corresponde |
| codigo_barras | VARCHAR(20) | UQ (comedor_id, codigo_barras) | EAN leído con la cámara. Un código es de un solo producto en cada comedor. Índice por `codigo_barras` solo, para el catálogo compartido entre comedores |
| marca | VARCHAR(80) NULL | | Marca de esa presentación |
| descripcion | VARCHAR(150) NULL | | Nombre del envase según Open Food Facts o el catálogo ("Arroz Gallo Oro 1 kg") |
| origen | ENUM('manual','open_food_facts','catalogo_coco') | | De dónde salieron los datos del código |

**`movimientos_stock`** — cada entrada o salida. El historial que explica el
saldo: nunca se edita ni se borra, cada corrección es otro movimiento.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Redundante con el producto, pero agiliza los reportes y el filtro por comedor |
| producto_id | BIGINT UNSIGNED | FK → productos | Producto |
| tipo | ENUM('inicial','compra','donacion','consumo','ajuste','merma') | | `inicial` del alta; `compra` y `donacion` son ingresos; `consumo` sale de CU-04; `ajuste` corrige el inventario (+ o −); `merma` es lo vencido o roto |
| cantidad | DECIMAL(12,3) | | Positiva si entra, negativa si sale, en la unidad del producto. Nunca 0 |
| saldo_resultante | DECIMAL(12,3) | | Stock después del movimiento. Permite auditar y mostrar el historial sin recalcular |
| fecha_vencimiento | DATE NULL | | Vencimiento informado en un ingreso |
| marca | VARCHAR(80) NULL | | Marca de lo que entró (solo `inicial`, `compra` y `donacion`). Es informativa: el stock es uno solo |
| consumo_detalle_id | BIGINT UNSIGNED NULL | FK → consumo_detalles, UQ | Línea de consumo que lo originó (solo en `consumo`). Por esta FK se llega a la **receta** que bajó el stock: `consumo_detalles` → `consumos` → `menus_programados.receta_id` (la realmente cocinada; `receta_original_id`, la programada), con fecha, turno y porciones. No se repite `receta_id` acá para no duplicar el dato (pedido de David, 15/12) |
| usuario_id | BIGINT UNSIGNED | FK → usuarios | Quién lo registró |
| observacion | VARCHAR(255) NULL | | "Donación de la parroquia". Obligatoria en `ajuste` y `merma` (la valida el backend) |
| created_at | TIMESTAMP | | Fecha y hora. **No tiene `updated_at`**: un movimiento no se edita |

**`consultas_open_food_facts`** — caché de las consultas a Open Food Facts
(nueva en v2.0). Es global: los datos son públicos y sirven a todos los
comedores.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| codigo_barras | VARCHAR(20) | PK | Código consultado |
| encontrado | BOOLEAN | | FALSE si Open Food Facts no lo conoce (también se guarda, para no repetir la consulta) |
| nombre | VARCHAR(120) NULL | | `product_name` devuelto |
| marca | VARCHAR(80) NULL | | `brands` devuelto |
| categoria_sugerida | VARCHAR(80) NULL | | Primera categoría devuelta, para sugerir la del comedor |
| respuesta | JSON NULL | | Respuesta resumida (solo los campos que se usan; formato en la Etapa 2) |
| consultado_at | TIMESTAMP | | Si tiene más de 30 días se vuelve a consultar (CU-19 paso 4) |

Sin `created_at`/`updated_at`: alcanza con `consultado_at`.

### Módulo 3: Recetas

**`recetas`** — qué se cocina y con qué, sin fechas.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor dueño |
| nombre | VARCHAR(120) | UQ (comedor_id, nombre) | "Arroz con pollo" |
| descripcion | TEXT NULL | | Preparación u observaciones |
| porciones_base | SMALLINT UNSIGNED | | Rinde: para cuántas porciones están las cantidades (> 0) |
| creado_por | BIGINT UNSIGNED | FK → usuarios | Autor |
| activo | BOOLEAN | | Baja lógica (CU-01 FA2) |

**`receta_ingredientes`** — la lista de materiales (BOM) de la receta.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| receta_id | BIGINT UNSIGNED | FK → recetas (ON DELETE CASCADE) | Receta |
| producto_id | BIGINT UNSIGNED | FK → productos | Ingrediente: producto del mismo comedor (lo valida el backend) |
| cantidad | DECIMAL(12,3) | | Cantidad para `porciones_base`, en la unidad del producto (> 0) |
| | | UQ (receta_id, producto_id) | Un producto aparece una sola vez por receta |

### Módulo 4: Programación de menús y consumo

**`turnos`** — los turnos de comida de cada comedor (Desayuno, Almuerzo,
Merienda, Cena, Vianda noche…).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor |
| nombre | VARCHAR(50) | UQ (comedor_id, nombre) | "Almuerzo", "Vianda de la noche" |
| hora | TIME NULL | | Hora aproximada, para ordenar el día |
| modalidad | ENUM('en_local','vianda') | | Se come en el comedor o se retira |
| orden | TINYINT UNSIGNED | | Orden de presentación |
| activo | BOOLEAN | | Baja lógica (CU-17 FA1) |

**`programaciones`** — una fila cada vez que se usa el formulario "Programar
menú" (la "regla"). Agrupa los días que nacieron juntos.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor |
| receta_id | BIGINT UNSIGNED | FK → recetas | Receta asignada |
| turno_id | BIGINT UNSIGNED | FK → turnos | Turno |
| fecha_desde | DATE | | Primer día. No anterior a hoy (RN-12) |
| fecha_hasta | DATE | | Último día; igual a `fecha_desde` para un solo día. Mismo año |
| dias_semana | SET('lun','mar','mie','jue','vie','sab','dom') | | Días tildados. `SET` guarda varios valores de una lista en una columna. **En la implementación** (Etapa 5) se guarda como `VARCHAR(27)` con el mismo texto ("lun,mie,vie"), porque `SET` existe solo en MySQL/MariaDB y las pruebas automáticas corren en SQLite |
| porciones_estimadas | SMALLINT UNSIGNED | | Comensales previstos por día |
| dias_generados | SMALLINT UNSIGNED | | Cuántos menús creó (para mostrar "Se programaron N días") |
| creado_por | BIGINT UNSIGNED | FK → usuarios | Planificador |

**`menus_programados`** — qué receta se cocina, qué día y en qué turno. Es la
fila que ve el cocinero en "Menú de hoy".

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor (redundante con el turno, acelera "menú de hoy") |
| programacion_id | BIGINT UNSIGNED NULL | FK → programaciones | Programación que lo generó. NULL si se cocinó sin programar (CU-04 FA3) |
| no_planificado | BOOLEAN | | TRUE si lo creó el cocinero en el día (CU-04 FA3). Por defecto FALSE |
| turno_id | BIGINT UNSIGNED | FK → turnos | Turno |
| fecha | DATE | | Día |
| receta_id | BIGINT UNSIGNED | FK → recetas | Receta vigente. Si el cocinero cambia el menú, es la nueva |
| receta_original_id | BIGINT UNSIGNED NULL | FK → recetas | Receta planificada antes del cambio. NULL si no hubo cambio |
| motivo_cambio | VARCHAR(255) NULL | | "Faltó pollo" (CU-04 FA2) |
| cambiado_por | BIGINT UNSIGNED NULL | FK → usuarios | Quién la cambió |
| porciones_estimadas | SMALLINT UNSIGNED | | Comensales previstos |
| estado | ENUM('programado','confirmado','no_realizado','cancelado') | | Ciclo de vida (RN-05). Por defecto `programado` |
| no_realizado_por | BIGINT UNSIGNED NULL | FK → usuarios | Quién avisó que no se cocinó |
| no_realizado_at | TIMESTAMP NULL | | Cuándo |
| motivo_no_realizado | VARCHAR(255) NULL | | Por qué (obligatorio en ese estado) |
| cancelado_por | BIGINT UNSIGNED NULL | FK → usuarios | Quién lo quitó (planificación) |
| cancelado_at | TIMESTAMP NULL | | Cuándo. Permite el historial de borrados (S-18) |
| cancelacion_lote | CHAR(36) NULL | | UUID compartido por todos los menús quitados en una misma operación. "Deshacer" restaura por este valor |
| vigente | TINYINT GENERATED ALWAYS AS (IF(estado = 'cancelado', NULL, 1)) | | Columna calculada por MySQL, solo para la clave única de abajo |
| | | UQ (turno_id, fecha, vigente) | Un solo menú vigente por turno y día (RN-11). Los cancelados tienen `vigente` NULL y MySQL permite varios NULL en un índice único, así que no bloquean volver a programar ese día |

**`consumos`** — la confirmación: lo que realmente se cocinó. Uno por menú.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| menu_programado_id | BIGINT UNSIGNED | FK → menus_programados, UQ | Menú confirmado (1 a 0..1). La UQ es la segunda defensa contra la doble confirmación (RN-06) |
| porciones_reales | SMALLINT UNSIGNED | | Porciones servidas o viandas entregadas |
| motivo | VARCHAR(255) NULL | | Nota opcional de quien confirma. Los motivos obligatorios (cambio de receta, no realizado) se guardan en `menus_programados` |
| clave_idempotencia | CHAR(36) | UQ | UUID generado por la app antes de enviar. Un reintento con la misma clave devuelve este consumo (RN-07) |
| confirmado_por | BIGINT UNSIGNED | FK → usuarios | Cocinero o planificador |
| confirmado_at | TIMESTAMP | | Momento real de la confirmación (puede ser posterior a la fecha del menú, CU-04 FA5) |

**`consumo_detalles`** — cada ingrediente usado: plan contra real.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| consumo_id | BIGINT UNSIGNED | FK → consumos | Confirmación |
| producto_id | BIGINT UNSIGNED | FK → productos | Producto usado: un ingrediente de la receta, un reemplazo o un agregado (RN-20) |
| reemplaza_producto_id | BIGINT UNSIGNED NULL | FK → productos | "Usé otro": el ingrediente de la receta que este producto reemplazó ese día. NULL en los ingredientes de la receta y en los agregados (v2.2) |
| cantidad_teorica | DECIMAL(12,3) NULL | | Receta escalada a las porciones reales (RN-04). NULL en reemplazos y agregados (la receta no los pedía) |
| cantidad_real | DECIMAL(12,3) | | Lo que el cocinero confirma que usó (≥ 0; 0 = quitado) |
| cantidad_sin_stock | DECIMAL(12,3) | | Parte de la real que no estaba registrada en stock. Normalmente 0 (S-11) |
| | | UQ (consumo_id, producto_id) | Un producto una sola vez por confirmación |

Sin `updated_at`: una confirmación no se edita (RN-06).

### Módulo 5: Gastos

**`categorias_gasto`** — lista corta y editable de cada comedor. Al crearlo se
cargan seis (RN-17).

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | SMALLINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor |
| nombre | VARCHAR(50) | UQ (comedor_id, nombre) | Nombre visible |
| activo | BOOLEAN | | Baja lógica |

> Se usa `SMALLINT` (hasta 65.535 filas) porque son 6 por comedor: alcanza
> para más de 10.000 comedores. Si el sistema creciera mucho, se pasa a
> `BIGINT` con una migración.

**`gastos`** — una fila por gasto o donación **en dinero**. El resumen mensual se calcula
con una consulta y no se guarda.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor |
| tipo | ENUM('gasto','donacion') | | Nunca se suman juntos (RN-17) |
| categoria_gasto_id | SMALLINT UNSIGNED NULL | FK → categorias_gasto | Obligatoria en gastos; siempre NULL en donaciones (una donación no es un gasto de ningún rubro) |
| fecha | DATE | | Define el mes. No futura y, al cargar, no de un mes ya cerrado (se corrige hasta un mes atrás) |
| monto | DECIMAL(12,2) | | Pesos, mayor que 0. Las donaciones de mercadería no van en esta tabla: se cargan como ingreso de stock tipo `donacion`, sin valor |
| donante | VARCHAR(120) NULL | | Solo donaciones |
| descripcion | VARCHAR(150) NULL | | "Garrafa 10 kg" |
| foto_comprobante | VARCHAR(255) NULL | | Ruta del archivo en `storage/` (no la imagen en la base) |
| registrado_por | BIGINT UNSIGNED | FK → usuarios | ADMIN o GASTOS |

### Módulo 6: Avisos y tablero de post-its

**`notificaciones`** — avisos automáticos o manuales. Se escriben una vez y se
reparten en `notificacion_destinatarios`.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Comedor |
| tipo | ENUM('stock_bajo','sin_stock','diferencia_stock','por_vencer','menu_cambiado','menu_no_realizado','menu_sin_confirmar','manual') | | Qué lo originó |
| titulo | VARCHAR(120) | | Asunto |
| mensaje | VARCHAR(1000) | | Texto (el de vencimientos puede listar varios productos) |
| producto_id | BIGINT UNSIGNED NULL | FK → productos | Producto de una alerta de stock |
| menu_programado_id | BIGINT UNSIGNED NULL | FK → menus_programados | Menú de un aviso de cambio o sin confirmar |
| creada_por | BIGINT UNSIGNED NULL | FK → usuarios | NULL = la generó el sistema |
| actualizada_at | TIMESTAMP NULL | | Última vez que el sistema la actualizó en lugar de crear otra (CU-05 FA1) |
| cerrada_at | TIMESTAMP NULL | | Se resolvió: stock repuesto (CU-05 FA2) o menú confirmado (CU-08 paso 5). Las cerradas se siguen viendo en la bandeja, sin botones |
| alerta_stock_abierta | BIGINT UNSIGNED GENERATED ALWAYS AS (IF(tipo IN ('stock_bajo','sin_stock') AND cerrada_at IS NULL, producto_id, NULL)) | UQ | Columna calculada: vale el id del producto solo mientras la alerta de stock esté abierta. La UQ garantiza una sola alerta abierta por producto (RN-09) |

**`notificacion_destinatarios`** — a quién le llega y si la leyó.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| notificacion_id | BIGINT UNSIGNED | PK, FK → notificaciones (ON DELETE CASCADE) | Aviso |
| usuario_id | BIGINT UNSIGNED | PK, FK → usuarios | Destinatario |
| leida_at | TIMESTAMP NULL | | NULL = no leída (contador de la campana). Al actualizar una alerta (CU-05 FA1) vuelve a NULL |

Sin `created_at`/`updated_at`.

**`preferencias_notificacion`** — excepciones a "todo activado". Solo se
guarda una fila cuando alguien apaga (o vuelve a prender) un aviso.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| membresia_id | BIGINT UNSIGNED | PK, FK → membresias (ON DELETE CASCADE) | Persona en ese comedor |
| tipo | ENUM('stock_bajo','sin_stock','diferencia_stock','por_vencer','menu_cambiado','menu_no_realizado','menu_sin_confirmar') | PK | Tipo de aviso automático (no incluye `manual`) |
| activa | BOOLEAN | | FALSE = no quiere recibirlo |

**`postits`** — notas del tablero del comedor. No es un chat: no hay
respuestas.

| Campo | Tipo | Clave | Descripción |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK | Identificador |
| comedor_id | BIGINT UNSIGNED | FK → comedores | Tablero |
| autor_id | BIGINT UNSIGNED | FK → usuarios | Quién lo escribió |
| texto | VARCHAR(300) | | "El jueves viene el camión de la donación" |
| color | ENUM('amarillo','verde','rosa','celeste') | | Para distinguir de un vistazo |
| rol_destino_id | TINYINT UNSIGNED NULL | FK → roles | NULL = para todos; con valor, solo para ese rol |
| vence_el | DATE NULL | | Después de esa fecha deja de mostrarse |
| archivado_por | BIGINT UNSIGNED NULL | FK → usuarios | Quién lo sacó del tablero |
| archivado_at | TIMESTAMP NULL | | Cuándo |

### Tablas propias de Laravel

No se dibujan en el DER porque son del framework, pero existen en la base y se
documentan en el manual de instalación: `personal_access_tokens` (tokens de
Sanctum para la app), `password_reset_tokens`, `sessions` (sesión web),
`cache`, `cache_locks`, `jobs`, `job_batches` y `failed_jobs` (cola de mails y
avisos), y `migrations`.

## Componentes de base de datos

Además de tablas y claves, el entregable pide definir los "componentes": cómo
se crea la base, qué índices tiene, qué garantiza la base y qué el backend.

### Creación y versionado

- El esquema **no** se escribe a mano en SQL: se define con **migraciones de
  Laravel** (Etapa 3 en adelante), versionadas en Git. Cada migración es un
  paso reproducible (`php artisan migrate`) y reversible (`migrate:rollback`).
- Los catálogos fijos (`roles`, `unidades_medida`, `categorias_producto`) se
  cargan con **seeders**. Los datos de demostración (un comedor de ejemplo con
  productos, recetas y una semana programada) van en un seeder aparte, solo
  para la demo y las pruebas.
- La base y el usuario de MySQL se crean con
  [`api-web/database/sql/crear-base-local.sql`](../../api-web/database/sql/crear-base-local.sql)
  (Etapa 0).

### Índices además de PK, FK y UQ

MySQL (InnoDB) crea un índice por cada FK. Se agregan estos, pensados en las
consultas más frecuentes:

| Tabla | Índice | Para qué consulta |
|---|---|---|
| menus_programados | (comedor_id, fecha) | "Menú de hoy" y el calendario del mes (CU-03, CU-22) |
| menus_programados | (estado, fecha) | Tarea diaria de menús sin confirmar (CU-08) |
| menus_programados | (cancelacion_lote) | Deshacer un borrado masivo (CU-02 FA5) |
| movimientos_stock | (producto_id, created_at) | Historial de un producto (CU-21) |
| movimientos_stock | (comedor_id, created_at) | Reporte de stock por período (CU-30) |
| productos | (comedor_id, activo, nombre) | Listado y búsqueda del stock (CU-21) |
| productos | (comedor_id, fecha_vencimiento) | Tarea diaria de vencimientos (CU-07) |
| gastos | (comedor_id, fecha) | Resumen del mes (CU-29) |
| notificacion_destinatarios | (usuario_id, leida_at) | Contador de no leídos (CU-23) |
| postits | (comedor_id, archivado_at, vence_el) | Tablero vigente (CU-26) |

### Qué garantiza la base y qué el backend

| Regla | Base de datos | Backend (Laravel) |
|---|---|---|
| Stock nunca negativo (RN-18) | `CHECK (stock_actual >= 0)` | Calcula `min(real, stock)` y guarda la diferencia |
| Un menú vigente por turno y día (RN-11) | UQ (turno_id, fecha, vigente) | Detecta choques antes de guardar (CU-02 FA1) |
| Confirmar una sola vez (RN-06, RN-07) | UQ `consumos.menu_programado_id` y `clave_idempotencia` | Bloquea la fila del menú (`SELECT … FOR UPDATE`) y verifica el estado |
| Una alerta de stock abierta por producto (RN-09) | UQ `alerta_stock_abierta` | Actualiza la existente en lugar de insertar |
| Saldo = suma de movimientos (RN-18) | – | Toda escritura de stock pasa por un único servicio, en transacción |
| Aislamiento entre comedores (RN-01) | FK `comedor_id` en cada tabla operativa | *Global scope* + *middleware* + *Policies* (Etapa 3) |
| Ingrediente y producto del mismo comedor | – | Validación al guardar la receta y el consumo |
| Integridad referencial | FK con `RESTRICT` por defecto (no se borra un padre con hijos); `CASCADE` solo en tablas "hijas puras" (`receta_ingredientes`, `notificacion_destinatarios`, `preferencias_notificacion`) | Bajas lógicas en lugar de `DELETE` |

> **Compatibilidad con MariaDB (máquina de David).** Las columnas generadas,
> `CHECK`, `SET`, `ENUM` y `JSON` funcionan en MariaDB 10.4 o superior. En
> MariaDB `JSON` es un alias de `LONGTEXT` con validación; para CoCo no hay
> diferencia. Las pruebas automáticas usan SQLite en memoria, que no tiene
> `ENUM` ni `SET`: Laravel los traduce a texto con un `CHECK`, así que las
> pruebas siguen validando los valores permitidos.

### Transacciones

Las operaciones que tocan varias tablas se hacen dentro de
`DB::transaction()`: si algo falla, no queda nada a medias.

| Operación | Tablas que escribe juntas |
|---|---|
| Crear comedor (CU-12) | comedores, membresias, membresia_roles, turnos, categorias_gasto |
| Unirse con invitación (CU-15) | membresias, membresia_roles, invitaciones |
| Registrar movimiento (CU-20) | movimientos_stock, productos |
| Programar menú (CU-02) | programaciones, menus_programados (y los reemplazados) |
| Confirmar menú (CU-04) | consumos, consumo_detalles, movimientos_stock, productos, menus_programados |
| Quitar o deshacer varios días (CU-02 FA5) | menus_programados |

Los avisos (CU-05 a CU-08) se generan **después** de confirmar la
transacción principal: si falla un aviso, el stock ya quedó bien descontado.

## Decisiones de diseño

Se mantienen las decisiones 1 a 12 del DER v1 (Claude Doc del 15/12), que se
resumen acá para que el documento sea autocontenido:

1. **PK numérica en lugar del email.** El email puede cambiar sin tocar las
   tablas que referencian al usuario; los índices numéricos son más chicos.
2. **Multi-comedor con membresías y roles por membresía.** El rol depende del
   comedor (Ana es Cocinera en A y Administradora en B), por eso no está en
   `usuarios`. Se permiten varios roles por comedor. El propietario recibe una
   membresía ADMIN para que los permisos se consulten siempre igual.
3. **Aislamiento entre comedores.** Toda tabla operativa lleva `comedor_id`;
   el backend filtra siempre por el comedor activo.
4. **Roles fijos, permisos en el código.** No hay tabla de permisos: la matriz
   de [06-casos-de-uso.md](06-casos-de-uso.md) se implementa con *Gates* y
   *Policies*. Si algún día hicieran falta roles configurables, se agregan
   `permisos` y `rol_permisos` sin tocar lo demás.
5. **Saldo más historial.** `stock_actual` responde rápido; `movimientos_stock`
   explica el número.
6. **Recetas separadas de la programación.** Como una lista de materiales: la
   receta no sabe de fechas.
7. **La recurrencia se expande en filas.** Un menú por fecha y turno, así "¿qué
   hay hoy?" es un `WHERE fecha = hoy` y cada día se cambia por separado. La
   regla queda en `programaciones` para borrar en bloque.
8. **Plan contra real.** `consumo_detalles` guarda teórico (lo que
   pedía la receta) y real (lo que se usó).
9. **Una unidad por producto**, sin conversiones.
10. **Gastos separados del stock.** No se obliga a cargar precios en cada
    ingreso. La donación de mercadería no tiene valor: se carga solo en
    stock como ingreso tipo `donacion` y no computa en los gastos (decisión
    de David, 15/12).
11. **Notificaciones con destinatarios.** Se escribe una vez y cada persona
    marca su lectura. Los post-its son otra tabla porque viven distinto.
12. **Bajas lógicas** para todo lo que tiene historial.

Decisiones nuevas de la v2.0:

13. **Columnas generadas para reglas "una abierta por…".** `vigente` y
    `alerta_stock_abierta` convierten una regla condicional ("un menú por
    turno salvo los cancelados", "una alerta abierta por producto") en un
    índice único común, aprovechando que MySQL permite varios NULL en un
    índice único. Así la base defiende la regla aunque haya dos pedidos al
    mismo tiempo.
14. **Idempotencia con una clave del cliente.** La app genera un UUID antes de
    confirmar. Es el mismo patrón que usan las APIs de pago: el servidor
    reconoce el reintento y no repite el efecto.
15. **Caché de Open Food Facts en la base**, en lugar de la caché de Laravel,
    para que sobreviva a un `cache:clear` y quede como evidencia de qué se
    consultó.

## Supuestos del modelo

Los supuestos S1 a S13 de la v1 siguen vigentes, salvo S8 (destinatarios de
stock bajo), que ahora define la matriz de [06-casos-de-uso.md](06-casos-de-uso.md).
Los supuestos de comportamiento (S-1 a S-22) están en la
[especificación de CU](06-especificacion-casos-de-uso.md#supuestos); ninguno
de los que siguen abiertos cambia tablas si se responde distinto.

- **S-19** y **S-21** quedaron confirmados por David el 15/12: se guarda la
  fecha de vencimiento más próxima, y la mercadería donada va solo a stock,
  sin valor monetario.
