# Casos de uso – Diagrama y catálogo – v2.0 (borrador)

Proyecto CoCo – Etapa 1 – 15/12/2026 – Estado: **borrador para revisar con David**

Capítulo 6 del documento final (formato MyCoHelp). La especificación detallada
de cada caso de uso está en
[06-especificacion-casos-de-uso.md](06-especificacion-casos-de-uso.md).

## Qué cambió respecto de la v1.0 (sep-2024)

| Tema | v1.0 (2024) | v2.0 (este documento) |
|---|---|---|
| Actores | Usuario, Admin, Cocinero, Manejo de Stock | Seis roles **por comedor** (Administrador, Planificador de menú, Cocinero, Encargado de stock, Encargado de gastos, Solo lectura), más la persona sin comedor, el Sistema y los sistemas externos |
| Rol | Atributo fijo de la persona | Depende del comedor elegido: la misma persona puede ser Cocinera en un comedor y Administradora en otro |
| Menú | Un único CU "Crear menú" con ingredientes y periodicidad | Separado en **Gestionar receta** (CU-01) y **Programar menú** (CU-02) |
| Cocina | "Confirmar menú" desde el calendario | **Ver menú del día** (CU-03) y **Confirmar menú** (CU-04), con cambio de receta y "no se cocinó" |
| Avisos | Un CU genérico "Notificaciones" | Avisos automáticos con CU propios (CU-05 a CU-08), bandeja (CU-23), aviso manual (CU-24) y preferencias por persona (CU-25) |
| Módulos nuevos | – | Invitaciones, turnos, movimientos de stock, gastos y donaciones, post-its, reportes |
| IDs | Sin numeración estable | `CU-xx` únicos. Los CU-01 a CU-08 conservan el número que ya tenían en la especificación del flujo crítico del 15/12 |

## Actores

Los permisos no dependen de la persona sino de **su rol en el comedor activo**
(el que eligió al entrar). Una persona puede tener varios roles en el mismo
comedor y sus permisos son la suma de los de cada rol.

| Actor | Código de rol | Tipo | Qué representa |
|---|---|---|---|
| Persona sin comedor | – | Primario | Alguien que se registra o entra a CoCo pero todavía no eligió comedor (o no tiene ninguno). Puede crear un comedor o unirse a uno |
| Miembro del comedor | – | Primario (abstracto) | Cualquier persona con una membresía activa en el comedor. Todos los roles de abajo **heredan** sus CU (ver menú, ver stock, avisos, perfil) |
| Administrador | `ADMIN` | Primario | Dueño del comedor. Puede hacer todo lo de los otros roles y además configura el comedor, invita y asigna roles |
| Planificador de menú | `MENU` | Primario | Carga recetas, programa el calendario y puede confirmar si el cocinero se olvidó |
| Cocinero | `COCINA` | Primario | Ve el menú del día, lo cocina, lo cambia o avisa que no se hizo |
| Encargado de stock | `STOCK` | Primario | Carga productos, ingresos, ajustes y mermas, escanea códigos de barras |
| Encargado de gastos | `GASTOS` | Primario | Carga gastos y donaciones y ve el resumen mensual (puede ser un contador o tesorero) |
| Solo lectura | `LECTURA` | Primario | Consulta menús, stock y avisos. No modifica nada y no ve los gastos |
| Sistema (tareas programadas) | – | Secundario | El reloj del servidor: corre tareas diarias (vencimientos, menús sin confirmar) y evalúa umbrales después de cada movimiento |
| Open Food Facts | – | Externo | Base pública de productos consultada por código de barras (solo desde el servidor) |
| Servicio de correo | – | Externo | Envía los mails de verificación, recuperación de contraseña e invitación |
| Google | – | Externo (mejora) | Proveedor OAuth 2.0 para iniciar sesión con Google |
| Firebase Cloud Messaging | – | Externo (mejora) | Entrega las notificaciones push en Android |

## Catálogo de casos de uso

**Prioridad** usa MoSCoW como los RF (M = imprescindible, S = importante, C = si
queda tiempo). **Etapa** es la etapa del plan donde se construye.

### Acceso y comedores

| ID | Caso de uso | Actores | RF | Prioridad | Etapa |
|---|---|---|---|---|---|
| CU-09 | Registrarse | Persona sin comedor, Servicio de correo | RF-01 | M | 3 |
| CU-10 | Iniciar y cerrar sesión | Persona sin comedor | RF-02 | M | 3 |
| CU-11 | Recuperar contraseña | Persona sin comedor, Servicio de correo | RF-03 | S | 3 |
| CU-12 | Crear comedor | Persona sin comedor | RF-04 | M | 3 |
| CU-13 | Elegir comedor | Persona sin comedor | RF-05 | M | 3 |
| CU-14 | Invitar colaborador | Administrador, Servicio de correo | RF-06 | M | 3 |
| CU-15 | Unirse a un comedor | Persona sin comedor | RF-07 | M | 3 |
| CU-16 | Gestionar colaboradores y roles | Administrador | RF-08, RF-09 | M | 3 |
| CU-17 | Configurar comedor (turnos y avisos) | Administrador | RF-10, RF-15 | M | 3 |

### Stock

| ID | Caso de uso | Actores | RF | Prioridad | Etapa |
|---|---|---|---|---|---|
| CU-18 | Gestionar producto | Encargado de stock, Administrador, Planificador (solo alta sin stock) | RF-11 | M | 3 |
| CU-19 | Escanear producto | Encargado de stock, Administrador, Open Food Facts | RF-12 | M | 4 |
| CU-20 | Registrar movimiento de stock | Encargado de stock, Administrador | RF-13, RF-28 | M | 3 |
| CU-21 | Consultar stock e historial | Miembro del comedor | RF-13, RF-14 | M | 3 |

### Recetas, programación y cocina (flujo crítico)

| ID | Caso de uso | Actores | RF | Prioridad | Etapa |
|---|---|---|---|---|---|
| CU-01 | Gestionar receta | Planificador, Administrador, Cocinero [S-1] | RF-16 | M | 5 |
| CU-02 | Programar menú (incluye quitar de varios días) | Planificador, Administrador | RF-17, RF-18, RF-20 | M | 5 |
| CU-22 | Ver calendario de menús | Miembro del comedor | RF-19 | M | 5 |
| CU-03 | Ver menú del día | Miembro del comedor | RF-21 | M | 5 |
| CU-04 | Confirmar menú | Cocinero, Planificador, Administrador | RF-22, RF-23 | M | 5 |
| CU-05 | Generar alerta de stock bajo | Sistema | RF-14 | M | 5 |
| CU-06 | Notificar cambio de menú | Sistema | RF-22 | M | 5 |
| CU-07 | Avisar productos por vencer | Sistema | RF-15 | S | 5 |
| CU-08 | Avisar menú sin confirmar | Sistema | RF-24 | S | 5 |

### Comunicación

| ID | Caso de uso | Actores | RF | Prioridad | Etapa |
|---|---|---|---|---|---|
| CU-23 | Ver avisos | Miembro del comedor | RF-25 | M | 6 |
| CU-24 | Enviar aviso manual | Miembro del comedor (salvo Solo lectura) | RF-25 | M | 6 |
| CU-25 | Gestionar mi perfil y mis avisos | Miembro del comedor | RF-15, RF-34 | S | 6 |
| CU-26 | Usar el tablero de post-its | Miembro del comedor (publicar: salvo Solo lectura) | RF-26 | S | 6 |

### Gastos y reportes

| ID | Caso de uso | Actores | RF | Prioridad | Etapa |
|---|---|---|---|---|---|
| CU-27 | Registrar gasto o donación | Encargado de gastos, Administrador | RF-27, RF-28 | M | 6 |
| CU-28 | Gestionar categorías de gasto | Administrador | RF-29 | S | 6 |
| CU-29 | Ver gastos del mes | Encargado de gastos, Administrador | RF-30 | M | 6 |
| CU-30 | Emitir reporte de stock | Miembro del comedor (exportar: Stock y Admin) | RF-31 | S | 6 |

### Mejoras al final del plan

| ID | Caso de uso | Actores | RF | Prioridad | Etapa |
|---|---|---|---|---|---|
| CU-31 | Iniciar sesión con Google | Persona sin comedor, Google | RF-32 | C | 6-7 |
| CU-32 | Recibir notificación push | Sistema, Firebase Cloud Messaging | RF-33 | C | 6-7 |

### Correspondencia con los CU de 2024

| CU v1.0 (2024) | CU v2.0 |
|---|---|
| Registrarse | CU-09 |
| Iniciar sesión | CU-10 |
| Crear comedor | CU-12 |
| Unirse a comedor | CU-15 (ahora con código de invitación) y CU-14 |
| Visualizar comedor | CU-13 (el "home" del comedor) |
| Visualizar stock / Modificar stock | CU-21 / CU-20 |
| Crear producto | CU-18 y CU-19 |
| Crear menú / Modificar menú | CU-01 (receta) y CU-02 (programación) |
| Visualizar menú | CU-22 y CU-03 |
| Confirmar menú | CU-04 |
| Visualizar usuario / Modificar usuario | CU-16 (el admin) y CU-25 (la propia persona) |
| Asignar roles | CU-16 |
| Notificaciones | CU-05 a CU-08, CU-23 y CU-24 |

## Diagramas

Los diagramas están en Mermaid: GitHub los dibuja solo al abrir este archivo, y
el mismo código se pega en draw.io (*Organizar → Insertar → Avanzado →
Mermaid*) para generar el `.drawio` del entregable. Las imágenes SVG están en
[`docs/diagramas/`](../diagramas/).

Mermaid no tiene un tipo "diagrama de casos de uso" propio, así que se usa la
notación UML con un diagrama de flujo: los actores son rectángulos con 👤, los
casos de uso son óvalos y el rectángulo grande es el límite del sistema.
Por legibilidad hay un diagrama general y uno por módulo, como hacen los
proyectos de referencia cuando el sistema tiene más de 15 casos de uso.

### Diagrama general: actores y generalización

El Administrador **hereda** de todos los roles (puede hacer todo), y todos los
roles heredan de "Miembro del comedor". En UML la generalización se dibuja con
una flecha de punta hueca; en Mermaid se aproxima con una flecha rotulada
"es un".

```mermaid
flowchart BT
    sin["👤 Persona sin comedor"]
    miembro["👤 Miembro del comedor"]
    admin["👤 Administrador"]
    menu["👤 Planificador de menú"]
    cocina["👤 Cocinero"]
    stock["👤 Encargado de stock"]
    gastos["👤 Encargado de gastos"]
    lectura["👤 Solo lectura"]

    miembro -- "es un" --> sin
    lectura -- "es un" --> miembro
    menu -- "es un" --> miembro
    cocina -- "es un" --> miembro
    stock -- "es un" --> miembro
    gastos -- "es un" --> miembro
    admin -- "es un" --> menu
    admin -- "es un" --> cocina
    admin -- "es un" --> stock
    admin -- "es un" --> gastos
```

### Acceso y comedores

```mermaid
flowchart LR
    sin["👤 Persona sin comedor"]
    admin["👤 Administrador"]
    correo["🖥️ Servicio de correo"]
    google["🖥️ Google (mejora)"]

    subgraph CoCo["CoCo – Acceso y comedores"]
        cu09(["CU-09 Registrarse"])
        cu10(["CU-10 Iniciar y cerrar sesión"])
        cu11(["CU-11 Recuperar contraseña"])
        cu31(["CU-31 Iniciar sesión con Google"])
        cu12(["CU-12 Crear comedor"])
        cu13(["CU-13 Elegir comedor"])
        cu15(["CU-15 Unirse a un comedor"])
        cu14(["CU-14 Invitar colaborador"])
        cu16(["CU-16 Gestionar colaboradores y roles"])
        cu17(["CU-17 Configurar comedor"])
    end

    sin --- cu09
    sin --- cu10
    sin --- cu11
    sin --- cu31
    sin --- cu12
    sin --- cu13
    sin --- cu15
    admin --- cu14
    admin --- cu16
    admin --- cu17
    cu31 -.-|"«extend»"| cu10
    cu09 --- correo
    cu11 --- correo
    cu14 --- correo
    cu31 --- google
```

### Stock

```mermaid
flowchart LR
    miembro["👤 Miembro del comedor"]
    stock["👤 Encargado de stock"]
    menu["👤 Planificador de menú"]
    sistema["⏱️ Sistema"]
    off["🖥️ Open Food Facts"]

    subgraph CoCo["CoCo – Stock"]
        cu21(["CU-21 Consultar stock e historial"])
        cu30(["CU-30 Emitir reporte de stock"])
        cu18(["CU-18 Gestionar producto"])
        cu19(["CU-19 Escanear producto"])
        cu20(["CU-20 Registrar movimiento de stock"])
        cu05(["CU-05 Generar alerta de stock bajo"])
    end

    miembro --- cu21
    miembro --- cu30
    stock --- cu18
    stock --- cu19
    stock --- cu20
    menu ---|"solo alta sin stock"| cu18
    cu19 -.-|"«extend»"| cu18
    cu19 --- off
    cu20 -.-|"«include»"| cu05
    sistema --- cu05
```

### Recetas, programación y cocina (flujo crítico)

```mermaid
flowchart LR
    miembro["👤 Miembro del comedor"]
    menu["👤 Planificador de menú"]
    cocina["👤 Cocinero"]
    sistema["⏱️ Sistema"]

    subgraph CoCo["CoCo – Flujo crítico"]
        cu01(["CU-01 Gestionar receta"])
        cu02(["CU-02 Programar menú"])
        cu22(["CU-22 Ver calendario de menús"])
        cu03(["CU-03 Ver menú del día"])
        cu04(["CU-04 Confirmar menú"])
        cu05(["CU-05 Generar alerta de stock bajo"])
        cu06(["CU-06 Notificar cambio de menú"])
        cu07(["CU-07 Avisar productos por vencer"])
        cu08(["CU-08 Avisar menú sin confirmar"])
    end

    miembro --- cu22
    miembro --- cu03
    menu --- cu01
    menu --- cu02
    menu --- cu04
    cocina --- cu01
    cocina --- cu04
    cu03 -.-|"«extend»"| cu04
    cu04 -.-|"«include»"| cu05
    cu04 -.-|"«extend»"| cu06
    cu08 -.-|"«extend»"| cu04
    sistema --- cu07
    sistema --- cu08
```

Cómo leer los estereotipos:

- **«include»**: el CU base *siempre* ejecuta el incluido. Confirmar un menú
  siempre evalúa las alertas de stock (CU-04 → CU-05).
- **«extend»**: el CU extendido agrega comportamiento *solo en ciertos casos*.
  El aviso de cambio de menú (CU-06) solo se dispara si cambió la receta, no se cocinó o se cocinó sin programación (RN-08),
  y desde el aviso de menú sin confirmar (CU-08) se puede confirmar tarde.

### Comunicación, gastos y reportes

```mermaid
flowchart LR
    miembro["👤 Miembro del comedor"]
    gastos["👤 Encargado de gastos"]
    admin["👤 Administrador"]
    sistema["⏱️ Sistema"]
    fcm["🖥️ Firebase Cloud Messaging (mejora)"]

    subgraph CoCo["CoCo – Comunicación y gastos"]
        cu23(["CU-23 Ver avisos"])
        cu24(["CU-24 Enviar aviso manual"])
        cu25(["CU-25 Gestionar mi perfil y mis avisos"])
        cu26(["CU-26 Usar el tablero de post-its"])
        cu32(["CU-32 Recibir notificación push"])
        cu27(["CU-27 Registrar gasto o donación"])
        cu29(["CU-29 Ver gastos del mes"])
        cu28(["CU-28 Gestionar categorías de gasto"])
    end

    miembro --- cu23
    miembro --- cu24
    miembro --- cu25
    miembro --- cu26
    sistema --- cu32
    cu32 --- fcm
    gastos --- cu27
    gastos --- cu29
    admin --- cu28
```

## Matriz de permisos por rol

Es la base de las *Policies* de Laravel (Etapa 3) y de las pruebas de
seguridad (RNF-01, RNF-02). "Sí" significa que el backend lo permite; la app y
la web solo esconden los botones, pero **quien decide es siempre el servidor**.

| Acción | ADMIN | MENU | COCINA | STOCK | GASTOS | LECTURA |
|---|---|---|---|---|---|---|
| Configurar comedor, turnos y avisos del comedor (CU-17) | Sí | No | No | No | No | No |
| Invitar, asignar roles, dar de baja colaboradores (CU-14, CU-16) | Sí | No | No | No | No | No |
| Ver stock, historial y reporte (CU-21, CU-30) | Sí | Sí | Sí | Sí | Sí | Sí |
| Exportar reporte de stock (CU-30) | Sí | No | No | Sí | No | No |
| Alta, edición y baja de productos (CU-18, CU-19) | Sí | Solo alta, sin stock inicial | No | Sí | No | No |
| Registrar ingresos, ajustes y mermas (CU-20) | Sí | No | No | Sí | No | No |
| Crear o modificar receta (CU-01) | Sí | Sí | Sí [S-1] | No | No | No |
| Programar y quitar menús (CU-02) | Sí | Sí | No | No | No | No |
| Ver calendario y menú del día (CU-22, CU-03) | Sí | Sí | Sí | Sí | Sí | Sí |
| Confirmar, cambiar o marcar "no se cocinó" (CU-04) | Sí | Sí | Sí | No | No | No |
| Confirmar un menú de más de 7 días atrás (CU-04 FA5) | Sí | No | No | No | No | No |
| Registrar gastos y donaciones, ver resumen (CU-27, CU-29) | Sí | No | No | No | Sí | No |
| Editar categorías de gasto (CU-28) | Sí | No | No | No | No | No |
| Ver avisos, perfil y preferencias (CU-23, CU-25) | Sí | Sí | Sí | Sí | Sí | Sí |
| Enviar aviso manual, publicar post-it (CU-24, CU-26) | Sí | Sí | Sí | Sí | Sí | No |
| Archivar un post-it ajeno (CU-26) | Sí | No | No | No | No | No |

Destinatarios de los avisos automáticos (cada persona puede apagar los suyos,
RN-10):

| Aviso | ADMIN | MENU | COCINA | STOCK | GASTOS | LECTURA |
|---|---|---|---|---|---|---|
| Stock bajo / sin stock (CU-05) | Sí | Sí | No | Sí | No | No |
| Diferencia de stock al confirmar (CU-04 E1) | Sí | No | No | Sí | No | No |
| Cambio de menú (CU-06) | Sí | Sí | Sí | Sí | No | No |
| Productos por vencer (CU-07) | Sí | Sí | Sí | Sí | No | No |
| Menú sin confirmar (CU-08) | Sí | Sí | Sí | No | No | No |

Quien genera un aviso (por ejemplo, el cocinero que cambió el menú) no lo
recibe.
