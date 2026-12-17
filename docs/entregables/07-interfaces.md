# Detalle de interfaces entre sistemas – v1.0 (borrador)

Proyecto CoCo – Etapa 2 – 15/12/2026 – Estado: **borrador para revisar con David**

Entregable "Detalle de interfaz entre sistemas (formatos JSON, XML, XLS que
sean utilizados)". En MyCoHelp es la sección "Interfaces servidor y cliente"
del capítulo 7.

CoCo tiene cuatro interfaces:

| # | Interfaz | Entre | Formato | Detalle |
|---|---|---|---|---|
| I-1 | **API REST de CoCo** | App Android (y web) ↔ servidor Laravel | JSON sobre HTTPS | Sección 1 y contrato completo en [`anexos/openapi-v1.yaml`](anexos/openapi-v1.yaml) |
| I-2 | **Open Food Facts** | Servidor ↔ API pública de productos | JSON sobre HTTPS | Sección 2 |
| I-3 | **Exportaciones** | Servidor → planilla de la persona | CSV y XLSX | Sección 3 |
| I-4 | **Correo** | Servidor → buzón de la persona | Mail HTML + texto (SMTP) | Sección 4 |
| I-5 | Google y Firebase (mejoras) | App y servidor ↔ Google | JSON (OAuth 2.0 / FCM HTTP v1) | Sección 5 |

**XML no se usa** en ninguna interfaz: todas las APIs actuales que consume o
expone CoCo usan JSON. Se aclara porque el enunciado del entregable lo nombra.

---

## 1. API REST de CoCo (I-1)

### 1.1 Convenciones

| Tema | Regla | Por qué |
|---|---|---|
| Dirección base | `https://<servidor>/api/v1` (demo: `http://<IP-de-la-PC>:8000/api/v1`) | Versión en la URL: una app vieja instalada sigue funcionando si sale una v2 |
| Formato | JSON UTF-8. Encabezados `Accept: application/json` y `Content-Type: application/json` (salvo la foto del comprobante, que va en `multipart/form-data`) | Estándar; Retrofit y Laravel lo manejan sin configuración extra |
| Nombres | Campos en español y `snake_case` (`stock_actual`, `porciones_reales`), igual que en la base | Convención del proyecto (`CLAUDE.md`) |
| Autenticación | `Authorization: Bearer <token>` (Sanctum). Público solo: estado, registro, sesiones y recuperar contraseña | [Seguridad](07-seguridad.md), SEG-04 |
| Comedor | En la ruta: `/comedores/{comedor}/…`. El servidor verifica la membresía en cada pedido | SEG-06. Además, la URL dice claramente de qué comedor es cada dato |
| Fechas | `AAAA-MM-DD` (`2026-12-16`). Fecha y hora: ISO 8601 con zona de Buenos Aires (`2026-12-16T13:40:00-03:00`). La app las muestra como `16/12/2026 13:40` | Sin ambigüedad entre `12/03` y `03/12`; RNF-19 |
| Cantidades y montos | **Texto decimal** con punto: `"7.200"`, `"15000.00"`. La app los muestra con coma (`7,2 kg`, `$ 15.000,00`) | Un `double` de Java no representa exacto `0.1`; con texto no se pierden gramos ni centavos |
| Listas | `{ "data": [ … ], "meta": { "pagina", "por_pagina", "total", "ultima_pagina" } }`, 25 por página | Formato de los API Resources de Laravel |
| Permisos en la respuesta | Los recursos que tienen acciones traen `acciones_permitidas` (por ejemplo, `["confirmar","cambiar_receta","no_realizado"]`) | La app muestra solo esos botones sin conocer la matriz de roles (la regla vive en el servidor) |
| Idempotencia | `POST …/confirmacion` lleva `clave_idempotencia` (UUID generado por la app) | RN-07, CU-04 E3 |

### 1.2 Códigos HTTP

| Código | Cuándo | Qué hace la app |
|---|---|---|
| 200 OK / 201 Created / 204 No Content | Éxito | Sigue |
| 401 Unauthorized | Sin token, token vencido o revocado, o login incorrecto | Borra la sesión y va al login (SEG-31) |
| 403 Forbidden | El rol no permite la acción | Muestra el `mensaje` |
| 404 Not Found | No existe **o no es de un comedor del usuario** | Muestra "No encontrado" y vuelve atrás |
| 409 Conflict | El estado cambió mientras tanto (menú ya confirmado, choque de programación, ya es miembro) | Muestra el `mensaje` y recarga la pantalla |
| 422 Unprocessable Content | Datos inválidos | Marca cada campo de `errores` en rojo |
| 423 Locked | Cuenta bloqueada por 5 intentos fallidos (CU-10 E3) | Muestra "Tu cuenta está bloqueada. Te mandamos un mail para desbloquearla" |
| 429 Too Many Requests | Límite de intentos (por IP en el login, códigos, recuperación) | Muestra el mensaje con el tiempo de espera (`Retry-After`) |
| 500 / 503 | Error del servidor | "Algo salió mal. Probá de nuevo en un rato"; en la confirmación conserva lo cargado (CU-04 E3) |

### 1.3 Errores

Todas las respuestas de error tienen la misma forma, con un `codigo` estable
para que la app decida qué hacer y un `mensaje` para mostrar tal cual:

```json
{
  "mensaje": "Este menú ya fue confirmado por Beto a las 13:40.",
  "codigo": "menu_ya_confirmado"
}
```

Los errores de validación agregan `errores`, con un mensaje por campo:

```json
{
  "mensaje": "Revisá los datos marcados.",
  "codigo": "datos_invalidos",
  "errores": {
    "porciones_reales": ["Las porciones tienen que ser mayores que 0."],
    "lineas.1.cantidad_real": ["La cantidad no puede ser negativa."]
  }
}
```

Nunca se devuelven trazas, nombres de tablas ni consultas SQL (SEG-17, OWASP
A10).

Códigos generales, iguales en toda la API (cada módulo agrega los suyos,
por ejemplo `menu_ya_confirmado`):

| HTTP | `codigo` | Cuándo |
|---|---|---|
| 401 | `no_autenticado` | Falta el token, venció (7 días sin uso) o fue revocado |
| 401 | `credenciales_incorrectas` | Email o contraseña incorrectos (mismo mensaje en los dos casos) |
| 403 | `email_sin_verificar`, `cuenta_desactivada` | No puede ingresar todavía |
| 403 | `sin_permiso` | Es miembro del comedor pero su rol no alcanza |
| 404 | `no_encontrado` | No existe o es de otro comedor (SEG-06) |
| 422 | `datos_invalidos` | Validación; trae `errores` por campo |
| 423 | `cuenta_bloqueada` | 5 intentos fallidos; se mandó el mail de desbloqueo |
| 429 | `demasiados_intentos` | Superó el límite de pedidos por minuto |
| 4xx | `pedido_invalido` | Otro pedido mal formado (por ejemplo, método HTTP equivocado) |
| 500 | `error_interno` | Error inesperado del servidor |

### 1.4 Endpoints

Las rutas, agrupadas por módulo. **Rol** indica quién puede usarlas (además de
ADMIN, que puede todo); "miembro" = cualquier rol del comedor. El detalle de
cada campo está en el [contrato OpenAPI](anexos/openapi-v1.yaml) (se puede
abrir en <https://editor.swagger.io>).

Prefijo omitido en la tabla: `/api/v1`. `{c}` = `/comedores/{comedor}`.

| Método y ruta | CU | Rol |
|---|---|---|
| **Acceso** | | |
| `GET /estado` | – | público |
| `POST /registro` | CU-09 | público |
| `POST /sesiones` | CU-10 | público |
| `DELETE /sesiones/actual` | CU-10 FA1 | usuario |
| `POST /contrasena/olvido` | CU-11 | público |
| `GET`, `PATCH /yo` · `PUT /yo/contrasena` | CU-25 | usuario |
| `GET /catalogos` | – | usuario |
| `POST /dispositivos` | CU-32 | usuario |
| **Comedores** | | |
| `GET`, `POST /comedores` | CU-13, CU-12 | usuario |
| `GET`, `PATCH {c}` | CU-17 | miembro / ADMIN |
| `GET`, `POST {c}/turnos` · `PATCH {c}/turnos/{turno}` | CU-17 | miembro / ADMIN |
| `GET`, `POST {c}/invitaciones` · `DELETE {c}/invitaciones/{id}` | CU-14 | ADMIN |
| `GET /invitaciones/{codigo}` · `POST /invitaciones/{codigo}/aceptacion` | CU-15 | usuario |
| `GET {c}/miembros` · `PUT`, `DELETE {c}/miembros/{membresia}` | CU-16 | ADMIN |
| **Stock** | | |
| `GET`, `POST {c}/productos` | CU-21, CU-18 | miembro / STOCK |
| `GET`, `PATCH`, `DELETE {c}/productos/{producto}` | CU-18 | miembro / STOCK |
| `GET {c}/escaneos/{codigo_barras}` | CU-19 | STOCK |
| `GET`, `POST {c}/productos/{producto}/movimientos` | CU-21, CU-20 | miembro / STOCK |
| **Recetas** | | |
| `GET`, `POST {c}/recetas` · `GET`, `PUT`, `DELETE {c}/recetas/{receta}` | CU-01 | miembro / MENU, COCINA |
| **Programación** | | |
| `POST {c}/programaciones/simulacion` · `POST {c}/programaciones` | CU-02 | MENU |
| `GET {c}/menus?desde&hasta` | CU-22 | miembro |
| `PATCH {c}/menus/{menu}` | CU-02 FA2 | MENU |
| `POST {c}/cancelaciones-menus/vista-previa` · `POST {c}/cancelaciones-menus` · `DELETE {c}/cancelaciones-menus/{lote}` | CU-02 FA3, FA5 | MENU |
| **Cocina** | | |
| `GET {c}/menu-del-dia?fecha` | CU-03 | miembro |
| `GET {c}/menus/{menu}` | CU-03 FA2 | miembro |
| `POST {c}/menus/{menu}/confirmacion` | CU-04 | COCINA, MENU |
| `POST {c}/menus/{menu}/cambio-receta` | CU-04 FA2 | COCINA, MENU |
| `POST {c}/menus/{menu}/no-realizado` | CU-04 FA4, CU-08 | COCINA, MENU |
| `POST {c}/menus` (no planificado) | CU-04 FA3 | COCINA, MENU |
| **Avisos y post-its** | | |
| `GET`, `POST {c}/avisos` | CU-23, CU-24 | miembro / no LECTURA |
| `PUT {c}/avisos/{aviso}/lectura` · `PUT {c}/avisos/lectura` | CU-23 | miembro |
| `GET`, `PUT {c}/preferencias-avisos` | CU-25 | miembro |
| `GET`, `POST {c}/postits` · `DELETE {c}/postits/{postit}` | CU-26 | miembro / no LECTURA / autor |
| **Gastos y reportes** | | |
| `GET`, `POST {c}/gastos` · `PATCH`, `DELETE {c}/gastos/{gasto}` | CU-27, CU-29 | GASTOS (corregir o borrar: quien lo cargó o ADMIN) |
| `GET {c}/gastos/{gasto}/comprobante` | CU-27 | GASTOS |
| `GET {c}/gastos/resumen?anio&mes` | CU-29 | GASTOS |
| `GET`, `POST {c}/categorias-gasto` · `PATCH {c}/categorias-gasto/{categoria}` | CU-28 | GASTOS / ADMIN |
| `GET {c}/reportes/stock?formato=json\|csv\|xlsx` | CU-30 | miembro (exportar: STOCK) |
| `GET {c}/reportes/gastos?anio&mes&formato` | CU-29 FA1 | GASTOS |

### 1.5 Ejemplos de los mensajes principales

**Iniciar sesión** – `POST /api/v1/sesiones`

```json
{ "email": "beto@ejemplo.test", "password": "Cocina#2026", "dispositivo": "Motorola de Beto" }
```

Respuesta `201`:

```json
{
  "token": "12|Qm9sYS1kZS1lamVtcGxvLW5vLWVzLXVuLXRva2VuLXJlYWw",
  "vence_si_no_se_usa_en_dias": 30,
  "usuario": { "id": 2, "nombre": "Beto", "apellido": "Cocinero", "email": "beto@ejemplo.test", "celular": null },
  "comedores": [
    { "id": 1, "nombre": "Comedor Los Pibes", "mis_roles": ["COCINA"], "avisos_sin_leer": 2 }
  ]
}
```

**Menú del día** – `GET /api/v1/comedores/1/menu-del-dia`

```json
{
  "fecha": "2026-12-16",
  "data": [
    {
      "id": 1,
      "fecha": "2026-12-16",
      "turno": "Almuerzo",
      "receta_id": 1,
      "receta": "Arroz con pollo",
      "porciones_estimadas": 70,
      "estado": "programado",
      "sin_confirmar": false,
      "cambiado": false,
      "no_planificado": false,
      "receta_original": null,
      "motivo_cambio": null,
      "ingredientes": [
        { "producto_id": 1, "producto": "Arroz",   "unidad": "kg", "cantidad_teorica": "7.000",  "stock_actual": "10.000", "semaforo": "amarillo", "por_vencer": false },
        { "producto_id": 2, "producto": "Pollo",   "unidad": "kg", "cantidad_teorica": "10.500", "stock_actual": "10.000", "semaforo": "rojo",     "por_vencer": false },
        { "producto_id": 3, "producto": "Cebolla", "unidad": "u",  "cantidad_teorica": "21",     "stock_actual": "30",     "semaforo": "verde",    "por_vencer": true }
      ],
      "acciones_permitidas": ["confirmar", "cambiar_receta", "no_realizado"],
      "consumo": null
    }
  ]
}
```

**Confirmar menú** – `POST /api/v1/comedores/1/menus/1/confirmacion`

```json
{
  "clave_idempotencia": "8f14e45f-ceea-4e7a-9d2b-000000000001",
  "porciones_reales": 72,
  "motivo": "Se pasó el arroz, quedó más seco",
  "confirmar_sin_stock": true,
  "lineas": [
    { "producto_id": 1, "cantidad_real": "9.000" },
    { "producto_id": 2, "cantidad_real": "10.800" },
    { "producto_id": 3, "cantidad_real": "22" }
  ]
}
```

Respuesta `201` (es el mismo caso del
[recorrido del flujo crítico](07-validacion-flujo-critico.md)):

```json
{
  "id": 1,
  "menu_id": 1,
  "porciones_reales": 72,
  "confirmado_por": "Beto Cocinero",
  "confirmado_at": "2026-12-16T13:40:00-03:00",
  "hubo_cambio": true,
  "lineas": [
    { "producto": "Arroz",   "unidad": "kg", "cantidad_teorica": "7.200",  "cantidad_real": "9.000",  "cantidad_descontada": "9.000",  "cantidad_sin_stock": "0.000", "stock_resultante": "1.000" },
    { "producto": "Pollo",   "unidad": "kg", "cantidad_teorica": "10.800", "cantidad_real": "10.800", "cantidad_descontada": "10.000", "cantidad_sin_stock": "0.800", "stock_resultante": "0.000" },
    { "producto": "Cebolla", "unidad": "u",  "cantidad_teorica": "22",     "cantidad_real": "22",     "cantidad_descontada": "22",     "cantidad_sin_stock": "0",     "stock_resultante": "8" }
  ],
  "avisos_generados": ["stock_bajo", "sin_stock", "stock_bajo", "diferencia_stock", "menu_cambiado"]
}
```

Si `confirmar_sin_stock` es `false` y alguna línea supera el stock, la
respuesta es `422` con `codigo: "stock_insuficiente"` y la lista de productos,
para que la app muestre la pantalla de CU-04 E1. Si el menú ya se confirmó,
`409` con `codigo: "menu_ya_confirmado"`. Si se repite la misma clave,
`200` con este mismo cuerpo.

**Escanear** – `GET /api/v1/comedores/1/escaneos/7790070318091` (producto que
el comedor no tiene; datos de ejemplo):

```json
{
  "codigo_barras": "7790070318091",
  "encontrado_en": "open_food_facts",
  "producto": null,
  "sugerencia": {
    "nombre": "Arroz largo fino",
    "marca": "Marca de ejemplo",
    "categoria_id_sugerida": 1,
    "unidad_medida_id_sugerida": null,
    "cantidad_envase": "1 kg",
    "fuente": "Open Food Facts (ODbL)",
    "origen": "open_food_facts"
  }
}
```

**Catálogo compartido de CoCo.** Antes de consultar Open Food Facts, el
servidor mira si **otro comedor** ya cargó ese código (Open Food Facts tiene
pocos productos argentinos; así, con el uso, CoCo arma su propia base). Si lo
encuentra, responde `encontrado_en: "catalogo_coco"` con el nombre, la marca,
la categoría y además la unidad (`unidad_medida_id_sugerida`), con
`fuente: "Catálogo de CoCo (otros comedores)"` y `origen: "catalogo_coco"`.
Si varios comedores lo cargaron distinto, se sugiere la versión más repetida
(y, si empatan, la más reciente). Solo se comparten esos datos del producto:
nunca el stock, los movimientos ni qué comedor lo cargó. El producto creado
queda con `productos.origen = 'catalogo_coco'`.

Orden de búsqueda al escanear: productos del comedor → catálogo de CoCo →
Open Food Facts (con su caché) → nada (`ninguno`).

---

## 2. Open Food Facts (I-2)

Base de datos colaborativa y abierta de productos alimenticios. CoCo la usa
**solo para leer** y **solo desde el servidor** (decisión A5 de la
[arquitectura](07-arquitectura.md)).

### 2.1 Pedido

```http
GET https://world.openfoodfacts.org/api/v2/product/7790070318091?fields=code,product_name,product_name_es,brands,categories_tags,quantity
User-Agent: CoCo/1.0 (correo-de-contacto-del-proyecto)
```

- **`fields`** pide solo los campos que se usan: la respuesta completa de un
  producto puede pesar decenas de KB.
- **User-Agent**: Open Food Facts pide que cada aplicación se identifique con
  el formato `NombreApp/Versión (email de contacto)`. El email se configura en
  `.env` (`OFF_CONTACTO`), no va en el código.
- **Sin autenticación**: las lecturas no la necesitan.
- **Límite**: 15 pedidos por minuto por dirección IP para lecturas de
  producto (documentación oficial de Open Food Facts, consultada el
  15/12/2026). Como todas las consultas salen del servidor, el límite es
  compartido por todos los comedores. Por eso:
  - se busca primero en los productos del comedor, después en el catálogo
    compartido de CoCo (productos de otros comedores) y en la caché
    (`consultas_open_food_facts`), que vale 30 días;
  - el servidor aplica su propio límite de 10 consultas por minuto hacia Open
    Food Facts, para no llegar nunca al de ellos; si se supera, se responde
    `encontrado_en: "ninguno"` y la persona carga los datos a mano (CU-19 E1).
- **Tiempo de espera**: 5 segundos. Si no responde, se sigue como "no
  encontrado" (nunca bloquea el alta).

### 2.2 Respuesta (campos que se usan)

```json
{
  "code": "7790070318091",
  "status": 1,
  "status_verbose": "product found",
  "product": {
    "product_name": "Arroz largo fino",
    "product_name_es": "Arroz largo fino",
    "brands": "Marca de ejemplo",
    "categories_tags": ["en:plant-based-foods", "en:cereals-and-their-products", "en:rices"],
    "quantity": "1 kg"
  }
}
```

Si el producto no existe, `status` es `0` y `status_verbose` es `"product not
found"` (se guarda en caché con `encontrado = false`).

### 2.3 Correspondencia con CoCo

| Open Food Facts | CoCo | Regla |
|---|---|---|
| `code` | `productos.codigo_barras` | Tal cual |
| `product_name_es` o, si falta, `product_name` | `productos.nombre` (sugerido) | Se recorta a 120 caracteres |
| `brands` | `productos.marca` (sugerida) | Primera marca si hay varias separadas por coma |
| `categories_tags` | `productos.categoria_id` (sugerida) | Tabla de equivalencias: `en:dairies` → Lácteos; `en:meats` → Carnes; `en:fruits-and-vegetables-based-foods` → Verduras y frutas; `en:cereals-and-their-products`, `en:pastas`, `en:rices`, `en:legumes` → Almacén; `en:breads` → Panificados; `en:beverages` → Bebidas; cualquier otra → Otros |
| `quantity` | No se guarda; se muestra como ayuda para elegir la unidad | Una sola unidad por producto, sin conversión (S-3) |

La persona siempre puede corregir lo sugerido antes de guardar, y el producto
queda con `origen = 'open_food_facts'`.

### 2.4 Licencia

Los datos de Open Food Facts se publican con la licencia **ODbL** (Open
Database License). CoCo cumple la atribución mostrando "Datos de Open Food
Facts" en el alta y en "Acerca de" de la app (RNF-22).

---

## 3. Exportaciones CSV y XLSX (I-3)

Dos exportaciones: reporte de stock (CU-30) y gastos del mes (CU-29 FA1).
Cada una sale en dos formatos:

- **CSV para Excel en español**: separador `;`, decimales con coma, UTF-8
  **con BOM** (así Excel muestra bien los acentos al hacer doble clic), fin
  de línea `CRLF`. Es el mismo criterio de la planilla de trazabilidad.
- **XLSX** (Excel): una hoja, encabezados en negrita, columnas numéricas con
  formato de número, fila de totales. Se genera con la librería
  `openspout/openspout` 5.x (liviana, sin dependencias nativas; confirmada
  en la Etapa 6). Necesita las extensiones `zip` y `xmlreader` de PHP. En
  el código, las dos salidas las arma la clase `App\Soporte\Planilla`.

Nombre del archivo: `coco-<tipo>-<comedor>-<fecha>.csv` (o `.xlsx`), por
ejemplo `coco-stock-comedor-los-pibes-2026-12-16.csv`. En el reporte de
stock la fecha es la de "hasta"; en gastos, el mes (`coco-gastos-…-2027-03`).
Las cantidades de productos en unidades enteras (u, paq) van sin decimales;
las de kg y litros, con 3.

### 3.1 Reporte de stock

| Columna | Ejemplo | Origen |
|---|---|---|
| Producto | Arroz | `productos.nombre` |
| Categoría | Almacén | `categorias_producto.nombre` |
| Unidad | kg | `unidades_medida.codigo` |
| Stock actual | 1,000 | `productos.stock_actual` |
| Stock mínimo | 5,000 | `productos.stock_minimo` |
| Estado | Bajo | normal / bajo / sin stock |
| Vencimiento | 20/12/2026 | `productos.fecha_vencimiento` |
| Ingresos por compra | 0,000 | suma de `movimientos_stock` tipo compra en el período |
| Ingresos por donación | 0,000 | ídem, tipo donación |
| Consumos | 9,000 | ídem, tipo consumo (en positivo) |
| Ajustes y mermas | 0,000 | ídem, tipos ajuste y merma |
| Diferencias sin stock | 0,000 | suma de `consumo_detalles.cantidad_sin_stock` |

Ejemplo de CSV (período 16/12/2026 a 16/12/2026):

```text
Producto;Categoría;Unidad;Stock actual;Stock mínimo;Estado;Vencimiento;Ingresos por compra;Ingresos por donación;Consumos;Ajustes y mermas;Diferencias sin stock
Arroz;Almacén;kg;1,000;5,000;Bajo;;0,000;0,000;9,000;0,000;0,000
Cebolla;Verduras y frutas;u;8;10;Bajo;;0;0;22;0;0
Pollo;Carnes;kg;0,000;5,000;Sin stock;;0,000;0,000;10,000;0,000;0,800
```

### 3.2 Gastos del mes

Dos bloques en el mismo archivo, uno debajo del otro (también en XLSX, en una sola hoja): gastos y donaciones en
dinero, nunca sumados entre sí (RN-17).

| Columna | Ejemplo |
|---|---|
| Fecha | 05/12/2026 |
| Tipo | Gasto / Donación |
| Categoría | Gas y servicios (vacío en donaciones) |
| Descripción | Garrafa 10 kg |
| Donante | Parroquia San José (solo donaciones) |
| Monto | 15000,00 (sin punto de miles, así Excel lo toma como número) |
| Cargado por | Ana Admin |
| Comprobante | Sí / No |

Al final: "Total gastado" y "Total donado", y el total por categoría.
El CSV va con separador `;`, coma decimal, BOM UTF-8 y fin de línea CRLF,
para que Excel en español lo abra con doble clic. En el CSV los dos bloques
van uno debajo del otro (primero gastos, después donaciones).

---

## 4. Correo (I-4)

| Mail | Cuándo | Contenido | Vence |
|---|---|---|---|
| Verificá tu cuenta | CU-09 | Saludo, botón "Activar cuenta" (URL firmada) | 60 minutos |
| Recuperá tu contraseña | CU-11 | Botón "Elegir contraseña nueva" (URL firmada) | 60 minutos |
| Te invitaron a un comedor | CU-14 | Comedor, quién invita, rol, el **código** grande (`K7P2-QX9M`) y el botón "Unirme" (`https://<servidor>/unirse/K7P2QX9M`) | 24 horas |
| Tu cuenta se bloqueó | CU-10 E3 | Aviso de los 5 intentos fallidos y botón "Desbloquear mi cuenta" (URL firmada). Si no fue la persona, le sugiere cambiar la contraseña | 60 minutos |

- Se envían por la **cola** (no demoran la pantalla) con SMTP; en desarrollo,
  `MAIL_MAILER=log`.
- Formato **HTML y texto plano** (algunos celulares viejos no muestran HTML),
  en español, con la identidad visual de CoCo.
- El link de invitación funciona en la web. En el celular, si la app está
  instalada, se abre la app en la pantalla de unirse (Android App Links, se
  define en la Etapa 4); si no, la web.

---

## 5. Google y Firebase (I-5, mejoras del final)

### 5.1 Ingresar con Google (CU-31, Etapa 7)

Google funciona como servidor de identidad (OpenID Connect, sobre OAuth 2.0).
CoCo no usa los permisos de Google para nada más: solo pide nombre, email e
identificador de la cuenta (alcances `openid`, `email` y `profile`).

**Configuración.** Una sola variable en el `.env` del servidor:
`GOOGLE_CLIENT_ID`, el *ID de cliente web* creado en Google Cloud (pasos en
[docs/guias/google-y-firebase.md](../guias/google-y-firebase.md)). Si está
vacía, ni la web ni la app muestran el botón. La app no la tiene escrita: la
lee de `GET /api/v1/estado` (campo `google_client_id`), así se cambia en un
solo lugar.

**Web.** El script oficial de Google Identity Services
(`accounts.google.com/gsi/client`) dibuja el botón "Acceder con Google". Al
elegir la cuenta, Google le entrega al navegador un *ID token* y
`public/js/google.js` lo manda en un formulario con `@csrf` a
`POST /ingresar/google` (campo `credential`). Respuesta: igual que el ingreso
con contraseña (redirige a Mis comedores) o vuelve a W-01 con el error.

**App.** *Credential Manager* de Android (`GetSignInWithGoogleOption`, con el
client ID web como *server client ID*) abre el selector de cuentas del celular
y devuelve el ID token. La app lo manda a:

```http
POST /api/v1/sesiones/google
Content-Type: application/json

{ "id_token": "eyJhbGciOiJSUzI1NiIsImtpZCI6...", "dispositivo": "Motorola moto g54" }
```

La respuesta es **la misma que `POST /sesiones`** (201 con `token`, `usuario`
y `comedores`), así el resto de la app no cambia.

**Verificación en el servidor** (`ServicioGoogle`, SEG-32):

| Control | Qué se compara | Si falla |
|---|---|---|
| Firma | Con las claves públicas de `https://www.googleapis.com/oauth2/v3/certs` (formato JWK, en caché una hora) | 401 `google_invalido` |
| Vencimiento | `exp` (con 60 segundos de tolerancia de reloj) | 401 `google_invalido` |
| Emisor | `iss` = `accounts.google.com` o `https://accounts.google.com` | 401 `google_invalido` |
| Destinatario | `aud` = `GOOGLE_CLIENT_ID` | 401 `google_invalido` |
| Email | `email_verified` = verdadero | 401 `google_invalido` |
| Configuración | `GOOGLE_CLIENT_ID` cargado | 503 `google_no_configurado` |

**Qué cuenta de CoCo se usa** (`ServicioAcceso::ingresarConGoogle`):

1. La que tenga `proveedor_id` igual al `sub` del token (identificador fijo
   de la cuenta de Google).
2. Si no hay, la que tenga ese email: se vincula guardando el `sub`, y si no
   había activado el mail queda activado. Sigue pudiendo entrar con su
   contraseña.
3. Si no hay ninguna, se crea con `proveedor_login = google`, sin contraseña
   y con el email verificado.

Una cuenta bloqueada (423) o dada de baja (403) no entra tampoco con Google.

### 5.2 Notificaciones push (CU-32, Etapa 7)

Se usa la **API HTTP v1 de Firebase Cloud Messaging** (la API "legacy" con
clave de servidor ya no existe).

**Configuración.** Dos archivos de la consola de Firebase, en
`api-web/storage/app/firebase/` (carpeta que git ignora). Pasos en
[docs/guias/google-y-firebase.md](../guias/google-y-firebase.md).

| Archivo | Qué es | Quién lo usa |
|---|---|---|
| `cuenta-de-servicio.json` | Clave privada de una cuenta de servicio de Google. **Secreta** | El servidor, para mandar mensajes |
| `google-services.json` | Datos públicos de la app Android en Firebase (proyecto, app, clave de API) | El servidor se los pasa a la app en `GET /estado` |

Si falta alguno, `GET /estado` devuelve `"firebase": null`, la app no se
anota y el servidor no manda nada. La app **no** trae `google-services.json`
adentro ni usa el plugin de Gradle de Google: se conecta a Firebase con los
datos que le da el servidor (`FirebaseApp.initializeApp`). Así el proyecto
compila sin Firebase y cada instalación usa su propio proyecto.

**Registro del celular.** Al abrir la app o iniciar sesión:

```http
POST /api/v1/dispositivos
Authorization: Bearer <token de la app>

{ "token_push": "fMEP0vJqS0K...:APA91bH..." }
```

Responde 204. La fila queda atada al token de Sanctum de esa sesión (SEG-33).
Si Firebase cambia el token, la app lo vuelve a mandar.

**Envío.** Al repartir un aviso, `ServicioAvisos` encola un trabajo
`EnviarPush` por cada celular (después de que se grabó la transacción). Cada
trabajo:

1. Obtiene un *access token* de Google: firma un JWT con la clave de la
   cuenta de servicio (alcance `firebase.messaging`) y lo cambia en
   `https://oauth2.googleapis.com/token`. Se guarda en caché 55 minutos.
2. Manda el mensaje:

```http
POST https://fcm.googleapis.com/v1/projects/{project_id}/messages:send
Authorization: Bearer <access token>

{
  "message": {
    "token": "fMEP0vJqS0K...",
    "data": {
      "aviso_id": "57", "comedor_id": "1", "comedor": "Rayito de Sol",
      "titulo": "Stock bajo: Arroz", "mensaje": "Quedan 2 kg (mínimo 5 kg). Se usa el lunes 21/12."
    },
    "android": { "priority": "high" }
  }
}
```

Es un mensaje de **solo datos** (sin bloque `notification`): así la app arma
la notificación ella misma, con su canal "Avisos del comedor" y el toque que
abre la bandeja, esté abierta o cerrada.

| Respuesta de FCM | Qué hace CoCo |
|---|---|
| 200 | Actualiza `dispositivos.ultimo_uso_at` |
| 404 `UNREGISTERED` o 400 `INVALID_ARGUMENT` | Borra el dispositivo (CU-32 E1) |
| Otro error o sin respuesta | Con `QUEUE_CONNECTION=database` reintenta a los 30 s y a los 2 min; con `sync` (demo) lo deja en el log. El aviso sigue en la bandeja (CU-32 E2) |
