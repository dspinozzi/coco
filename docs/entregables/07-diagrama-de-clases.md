# Diagrama de clases – v2.0 (borrador)

Proyecto CoCo – Etapa 1 – 15/12/2026 – Estado: **borrador para revisar con David**

Capítulo 7 del documento final, junto con el [DER v2.0](07-der.md).

## Qué cambió respecto de la v1.0 (sep-2024)

| v1.0 | v2.0 | Por qué |
|---|---|---|
| `Admin`, `Cocinero` y `ManejoDeStock` eran **subclases** de `Usuario` | El rol es un **atributo de la membresía** (`Membresia` ↔ `Rol`) | Con herencia, una persona sería Cocinera en todos lados. Con membresías puede ser Cocinera en un comedor y Administradora en otro, y tener varios roles a la vez. Además, cambiar de rol no obliga a "cambiar de clase" a un objeto |
| `Menus` mezclaba receta y periodicidad | `Receta`, `Programacion` y `MenuProgramado` | Recetas separadas de la programación (decisión de David) |
| Sin stock histórico | `MovimientoStock`, `Consumo`, `ConsumoDetalle` | Saldo + historial y plan contra real |
| Reglas de negocio sin dueño | Capa de **servicios** (`ServicioStock`, `ServicioConfirmacion`…) | La lógica del flujo crítico vive en un solo lugar y la usan igual la web y la API |
| 5 clases | 23 modelos + 7 servicios + 5 enumeraciones | Cubre los 32 CU |

## Cómo se organiza el código (Laravel)

Las clases se reparten en tres capas, de adentro hacia afuera:

1. **Modelos (Eloquent)**, en `app/Models/`. Uno por tabla del DER. Saben
   *qué datos* hay y cómo se relacionan (`hasMany`, `belongsTo`…), y tienen
   métodos chicos de consulta ("¿este menú se puede confirmar?"). No deciden
   reglas que tocan varias tablas.
2. **Servicios**, en `app/Servicios/`. Implementan los CU que escriben en
   varias tablas dentro de una transacción (programar, confirmar, mover stock,
   avisar). Son los "dueños" de las reglas de negocio RN-xx.
3. **Controladores y Policies**, en `app/Http/` y `app/Policies/`. Reciben el
   pedido (web o API), verifican el permiso con la matriz de roles y llaman al
   servicio. Se detallan en la Etapa 2 (arquitectura e interfaces).

¿Por qué servicios y no todo en el controlador? Porque la web (sesión) y la
API de Android (token) tienen controladores distintos, y el descuento de stock
tiene que ser **exactamente el mismo** en los dos. Si la lógica estuviera en
cada controlador, habría dos copias que con el tiempo se separan.

Las tablas pivote `membresia_roles` y `notificacion_destinatarios` no tienen
clase propia: Eloquent las maneja con `belongsToMany(...)->withPivot(...)`.

## Diagrama 1: modelo de dominio

Atributos principales y métodos de cada modelo. Los atributos completos están
en el diccionario del DER. Notación: `+` público, `-` privado, `*` método
abstracto o *scope*. Multiplicidades UML (`1`, `0..1`, `0..*`, `1..*`).

```mermaid
classDiagram
    direction LR

    class Usuario {
        +int id
        +string nombre
        +string apellido
        +string email
        +string password
        +ProveedorLogin proveedor_login
        +int intentos_fallidos
        +DateTime bloqueado_at
        +bool activo
        +estaBloqueado() bool
        +comedoresActivos() Collection
        +rolesEn(Comedor) Collection
        +tieneRol(Comedor, CodigoRol) bool
    }
    class Comedor {
        +int id
        +string nombre
        +string direccion
        +bool alerta_vencimiento
        +int dias_aviso_vencimiento
        +bool alerta_menu_sin_confirmar
        +Time hora_avisos
        +bool activo
        +miembrosConRol(CodigoRol) Collection
    }
    class Membresia {
        +int id
        +EstadoMembresia estado
        +DateTime baja_at
        +roles() Collection~Rol~
        +darDeBaja() void
        +quiereAviso(TipoNotificacion) bool
    }
    class Rol {
        +int id
        +CodigoRol codigo
        +string nombre
    }
    class Invitacion {
        +int id
        +string codigo
        +string email
        +DateTime vence_at
        +DateTime usada_at
        +estaVigente() bool
        +generarCodigo()$ string
    }
    class Dispositivo {
        +int id
        +string token_push
    }

    class Producto {
        +int id
        +string nombre
        +decimal stock_actual
        +decimal stock_minimo
        +Date fecha_vencimiento
        +bool activo
        +estaBajoMinimo() bool
        +venceDentroDe(int dias) bool
    }
    class ProductoCodigo {
        +int id
        +string codigo_barras
        +string marca
        +string descripcion
    }
    class UnidadMedida {
        +int id
        +string codigo
        +bool entera
    }
    class CategoriaProducto {
        +int id
        +string nombre
    }
    class MovimientoStock {
        +int id
        +TipoMovimiento tipo
        +decimal cantidad
        +decimal saldo_resultante
        +string marca
        +string observacion
    }
    class ConsultaOpenFoodFacts {
        +string codigo_barras
        +bool encontrado
        +array respuesta
        +estaVencida() bool
    }

    class Receta {
        +int id
        +string nombre
        +int porciones_base
        +bool activo
        +cantidadesPara(int porciones) Collection
    }
    class RecetaIngrediente {
        +int id
        +decimal cantidad
        +cantidadPara(int porciones) decimal
    }
    class Turno {
        +int id
        +string nombre
        +Modalidad modalidad
        +int orden
    }
    class Programacion {
        +int id
        +Date fecha_desde
        +Date fecha_hasta
        +array dias_semana
        +int porciones_estimadas
        +fechasGeneradas() Collection~Date~
    }
    class MenuProgramado {
        +int id
        +Date fecha
        +int porciones_estimadas
        +EstadoMenu estado
        +bool no_planificado
        +string motivo_cambio
        +string cancelacion_lote
        +sePuedeConfirmar() bool
        +estaSinConfirmar() bool
        +fueCambiado() bool
    }
    class Consumo {
        +int id
        +int porciones_reales
        +string clave_idempotencia
        +DateTime confirmado_at
    }
    class ConsumoDetalle {
        +int id
        +decimal cantidad_teorica
        +decimal cantidad_real
        +decimal cantidad_sin_stock
        +difierePorcentaje() float
    }

    class CategoriaGasto {
        +int id
        +string nombre
        +bool activo
    }
    class Gasto {
        +int id
        +TipoGasto tipo
        +Date fecha
        +decimal monto
        +string donante
    }

    class Notificacion {
        +int id
        +TipoNotificacion tipo
        +string titulo
        +string mensaje
        +DateTime cerrada_at
        +cerrar() void
    }
    class PreferenciaNotificacion {
        +TipoNotificacion tipo
        +bool activa
    }
    class Postit {
        +int id
        +string texto
        +string color
        +Date vence_el
        +estaVigente() bool
    }

    Usuario "1" --> "0..*" Comedor : es propietario
    Usuario "1" --> "0..*" Membresia : participa
    Comedor "1" *-- "1..*" Membresia : da acceso
    Membresia "0..*" --> "1..*" Rol : tiene
    Comedor "1" *-- "0..*" Invitacion : genera
    Invitacion "0..1" --> "0..1" Membresia : da origen a
    Usuario "1" *-- "0..*" Dispositivo : registra

    Comedor "1" *-- "0..*" Producto : tiene
    Producto "0..*" --> "1" UnidadMedida : se mide en
    Producto "0..*" --> "1" CategoriaProducto : clasificado en
    Producto "1" *-- "0..*" MovimientoStock : se mueve
    Producto "1" *-- "0..*" ProductoCodigo : se reconoce por

    Comedor "1" *-- "0..*" Receta : tiene
    Receta "1" *-- "1..*" RecetaIngrediente : lleva
    RecetaIngrediente "0..*" --> "1" Producto : usa

    Comedor "1" *-- "1..*" Turno : define
    Programacion "0..*" --> "1" Receta : asigna
    Programacion "0..*" --> "1" Turno : en el turno
    Programacion "0..1" o-- "0..*" MenuProgramado : genera
    MenuProgramado "0..*" --> "1" Receta : receta vigente
    MenuProgramado "0..*" --> "1" Turno : se sirve en
    MenuProgramado "1" -- "0..1" Consumo : se confirma
    Consumo "1" *-- "1..*" ConsumoDetalle : detalla
    ConsumoDetalle "0..*" --> "1" Producto : consume
    ConsumoDetalle "1" -- "0..1" MovimientoStock : genera

    Comedor "1" *-- "1..*" CategoriaGasto : tiene
    Comedor "1" *-- "0..*" Gasto : registra
    Gasto "0..*" --> "0..1" CategoriaGasto : clasificado en

    Comedor "1" *-- "0..*" Notificacion : emite
    Notificacion "0..*" --> "1..*" Usuario : destinatarios
    Membresia "1" *-- "0..*" PreferenciaNotificacion : elige
    Comedor "1" *-- "0..*" Postit : tablero
    Postit "0..*" --> "0..1" Rol : dirigido a
```

Cómo leer las flechas:

- **Composición** (rombo lleno, `*--`): la parte no tiene sentido sin el todo.
  Un producto pertenece a un comedor y solo a uno; una línea de receta no
  existe sin su receta.
- **Agregación** (rombo vacío, `o--`): la programación "agrupa" menús, pero un
  menú puede existir sin programación (CU-04 FA3, cocinar sin planificar).
- **Asociación** (flecha simple): una referencia. Un menú apunta a una receta,
  pero la receta vive por su cuenta y se reutiliza en todo el calendario.

## Diagrama 2: servicios de negocio

Cada servicio implementa uno o más CU y concentra sus reglas de negocio. Los
controladores web y de la API los llaman; nunca escriben stock por su cuenta.

```mermaid
classDiagram
    direction TB

    class ServicioStock {
        +registrarMovimiento(Producto, TipoMovimiento, decimal cantidad, Usuario, string observacion) MovimientoStock
        +descontarConsumo(ConsumoDetalle, Usuario) MovimientoStock
        +ajustarAConteo(Producto, decimal contado, Usuario, string motivo) MovimientoStock
        -actualizarVencimiento(Producto, Date) void
    }
    class ServicioProgramacion {
        +calcularFechas(Date desde, Date hasta, array dias) Collection~Date~
        +detectarChoques(Turno, Collection~Date~) Collection~MenuProgramado~
        +estimarNecesidades(Receta, int porciones, int dias) Collection
        +programar(DatosProgramacion, AccionChoque) Programacion
        +quitar(Collection~MenuProgramado~, Usuario) string lote
        +deshacer(string lote, Usuario) int
    }
    class ServicioConfirmacion {
        +calcularTeoricas(Receta, int porciones) Collection
        +confirmar(MenuProgramado, DatosConfirmacion, Usuario) Consumo
        +cambiarReceta(MenuProgramado, Receta, string motivo, Usuario) void
        +marcarNoRealizado(MenuProgramado, string motivo, Usuario) void
        -hayCambio(DatosConfirmacion) bool
    }
    class ServicioAvisos {
        +evaluarStock(Producto) void
        +avisarCambioMenu(MenuProgramado, Usuario autor) void
        +avisarDiferenciaStock(Consumo) void
        +avisarVencimientos(Comedor) void
        +avisarMenusSinConfirmar(Comedor) void
        +enviarManual(Comedor, string titulo, string mensaje, array roles, Usuario) Notificacion
        -destinatarios(Comedor, TipoNotificacion, Usuario excluir) Collection~Usuario~
    }
    class ServicioComedores {
        +crear(DatosComedor, Usuario) Comedor
        +invitar(Comedor, Rol, string email, Usuario) Invitacion
        +unirse(string codigo, Usuario) Membresia
        +cambiarRoles(Membresia, array roles, Usuario) void
    }
    class ServicioOpenFoodFacts {
        +buscar(string codigoBarras) ConsultaOpenFoodFacts
        -consultarApi(string codigoBarras) array
    }
    class ServicioGastos {
        +registrar(DatosGasto, Usuario) Gasto
        +resumenMensual(Comedor, int anio, int mes) ResumenMes
    }

    ServicioConfirmacion ..> ServicioStock : usa
    ServicioConfirmacion ..> ServicioAvisos : usa
    ServicioStock ..> ServicioAvisos : usa
    ServicioProgramacion ..> ServicioConfirmacion : calcularTeoricas

    class TareaVencimientos {
        <<comando programado, hora del comedor>>
        +handle() void
    }
    class TareaMenusSinConfirmar {
        <<comando programado, hora del comedor>>
        +handle() void
    }
    TareaVencimientos ..> ServicioAvisos
    TareaMenusSinConfirmar ..> ServicioAvisos
```

### Qué CU implementa cada servicio

| Servicio | CU | Reglas de negocio que garantiza |
|---|---|---|
| ServicioComedores | CU-12, CU-14, CU-15, CU-16 | RN-15, RN-16, RN-17 (categorías iniciales), RN-11 (turnos iniciales) |
| ServicioStock | CU-18, CU-20, CU-04 (descuento) | RN-18, RN-19 |
| ServicioOpenFoodFacts | CU-19 | RNF-22 (caché, límite de uso) |
| ServicioProgramacion | CU-02 | RN-04, RN-05, RN-11, RN-12, RN-13 |
| ServicioConfirmacion | CU-04 | RN-04, RN-06, RN-07, RN-08 |
| ServicioAvisos | CU-05 a CU-08, CU-24 | RN-09, RN-10 |
| ServicioGastos | CU-27, CU-29 | RN-17 |
| TareaVencimientos / TareaMenusSinConfirmar | CU-07, CU-08 | Se programan en `routes/console.php` con la zona horaria de Buenos Aires |

### Secuencia del núcleo: confirmar un menú (CU-04)

El diagrama de secuencia muestra cómo colaboran las clases en el flujo
crítico. Es la base de las pruebas de la Etapa 5.

```mermaid
sequenceDiagram
    autonumber
    actor C as Cocinero (app)
    participant API as ConfirmacionController
    participant P as MenuProgramadoPolicy
    participant SC as ServicioConfirmacion
    participant SS as ServicioStock
    participant SA as ServicioAvisos
    participant DB as MySQL

    C->>API: POST /api/v1/.../confirmacion (ruta tentativa, Etapa 2)<br/>porciones, cantidades, clave_idempotencia
    API->>P: ¿puede confirmar? (COCINA, MENU o ADMIN, hasta 7 días)
    P-->>API: sí
    API->>SC: confirmar(menu, datos, usuario)
    SC->>DB: ¿existe consumo con esa clave?
    DB-->>SC: no
    SC->>DB: BEGIN
    SC->>DB: SELECT menú FOR UPDATE (¿sigue en programado?)
    SC->>DB: INSERT consumo y consumo_detalles
    loop por cada línea con cantidad real > 0
        SC->>SS: descontarConsumo(detalle)
        SS->>DB: SELECT producto FOR UPDATE
        SS->>DB: UPDATE stock_actual = max(0, stock − real)
        SS->>DB: INSERT movimiento (consumo, −descontado)
    end
    SC->>DB: UPDATE menú estado = confirmado
    SC->>DB: COMMIT
    SC->>SA: evaluarStock(productos), avisarCambioMenu si RN-08,<br/>avisarDiferenciaStock si hubo faltante
    SC-->>API: Consumo
    API-->>C: 201 Created (consumo con detalle)
```

Si la clave de idempotencia ya existe (paso 6), el servicio devuelve el
consumo anterior y la API responde `200 OK` sin tocar nada (RN-07). Si el menú
ya no está en `programado` (paso 9), se hace `ROLLBACK` y la API responde
`409 Conflict` con quién lo confirmó (CU-04 E2).

## Enumeraciones

Se implementan como *enums* de PHP 8.1+ (`app/Enums/`) y Eloquent las convierte
solo al leer y guardar (`$casts`). Así el código no tiene textos sueltos como
`'confirmado'` que se pueden escribir mal.

```mermaid
classDiagram
    class CodigoRol {
        <<enumeration>>
        ADMIN
        MENU
        COCINA
        STOCK
        GASTOS
        LECTURA
    }
    class EstadoMenu {
        <<enumeration>>
        PROGRAMADO
        CONFIRMADO
        NO_REALIZADO
        CANCELADO
    }
    class TipoMovimiento {
        <<enumeration>>
        INICIAL
        COMPRA
        DONACION
        CONSUMO
        AJUSTE
        MERMA
    }
    class TipoNotificacion {
        <<enumeration>>
        STOCK_BAJO
        SIN_STOCK
        DIFERENCIA_STOCK
        POR_VENCER
        MENU_CAMBIADO
        MENU_NO_REALIZADO
        MENU_SIN_CONFIRMAR
        MANUAL
    }
    class TipoGasto {
        <<enumeration>>
        GASTO
        DONACION
    }
```

(`EstadoMembresia`, `Modalidad` y `ProveedorLogin` son enumeraciones de dos
valores y siguen el mismo patrón.)

## Correspondencia clase ↔ tabla

Para el capítulo 10 (trazabilidad Clase ↔ Entidad).

| Clase (modelo) | Tabla | Nota |
|---|---|---|
| Usuario | usuarios | Declara `$table = 'usuarios'`; reemplaza al `User` de Laravel |
| Comedor | comedores | |
| Membresia | membresias | |
| Rol | roles | `$table` explícito (Laravel adivinaría "rols") |
| *(pivote)* | membresia_roles | `Membresia::roles()` con `withPivot('asignado_por')` |
| Invitacion | invitaciones | |
| Dispositivo | dispositivos | |
| UnidadMedida | unidades_medida | `$table` explícito |
| CategoriaProducto | categorias_producto | `$table` explícito |
| Producto | productos | |
| MovimientoStock | movimientos_stock | Sin `updated_at` (`const UPDATED_AT = null`) |
| ConsultaOpenFoodFacts | consultas_open_food_facts | PK `codigo_barras` (`$primaryKey`, `$incrementing = false`) |
| Receta | recetas | |
| RecetaIngrediente | receta_ingredientes | |
| Turno | turnos | Antes `Servicio`/`servicios` (renombrada el 15/12) |
| Programacion | programaciones | |
| MenuProgramado | menus_programados | `$table` explícito |
| Consumo | consumos | |
| ConsumoDetalle | consumo_detalles | |
| CategoriaGasto | categorias_gasto | `$table` explícito |
| Gasto | gastos | |
| Notificacion | notificaciones | |
| *(pivote)* | notificacion_destinatarios | `Notificacion::destinatarios()` con `withPivot('leida_at')` |
| PreferenciaNotificacion | preferencias_notificacion | PK compuesta |
| Postit | postits | |

> En español los plurales irregulares para Laravel son casi todos: por eso
> se declara `$table` en **todos** los modelos, aunque algunos coincidan. Es
> una línea por modelo y evita sorpresas.
