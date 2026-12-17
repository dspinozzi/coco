# Prototipos de interfaz – v2.0 (borrador)

> **Etapa 2** del plan de trabajo. Inventario de pantallas de la web y de la
> app Android, flujo de navegación y wireframes de baja fidelidad de las
> pantallas principales. Reemplaza a los bosquejos de 2024 del archivo "CoCo"
> de Figma (página "Antiguo"), que quedan como antecedente.
>
> En el documento final va como **Anexo: Prototipos**. Los wireframes están en
> [`docs/prototipos/`](../prototipos/) (HTML que se abre con el navegador) y
> sus imágenes en [`docs/prototipos/img/`](../prototipos/img/).

## Cambios respecto de la versión 1.0 (Figma 2024)

| # | Cambio | Motivo |
|---|---|---|
| 1 | Pantalla nueva **Menú de hoy** (M-03) como inicio de la app | No existía. Es la pantalla central del flujo crítico (CU-03) |
| 2 | Pantallas nuevas **Confirmar menú** (M-04) y **Cambiar receta del día** (M-05) | Descuento de stock al confirmar (CU-04) y cambio con motivo (CU-06) |
| 3 | **Crear comedor** pide datos del comedor (nombre, dirección, localidad, provincia, teléfono) y pasa a la web (W-02) | El bosquejo repetía campos de una persona. RF-04 es solo web |
| 4 | **Alta de producto** suma *stock mínimo*, *unidad única* y *tiene vencimiento* (M-08) | Alertas de stock bajo y por vencer (CU-05, CU-07). Sin lotes ni conversiones (decisiones del 15/12) |
| 5 | **Registro** sin fecha de nacimiento (M-01) | Dato personal que CoCo no usa (Ley 25.326, dato mínimo necesario; SEG-23) |
| 6 | **Selector de comedor** y unión con código (M-02, W-02) | Multicomedor (RF-05, RF-07) |
| 7 | **Programar menú** con formulario único y mercadería estimada (W-08) | Decisión de David (15/12) y RF-18 |
| 8 | **Quitar de varios días** con borrado protegido (W-10) | RN-13 |
| 9 | **Gastos** con dos totales separados (W-11, M-13) | RN-17 y decisión del 15/12: la mercadería donada va solo a stock |

## 1. Criterios de diseño

Los usuarios de CoCo son voluntarios de comedores, muchos con poca práctica
con la tecnología y que usan el celular con las manos ocupadas en la cocina.
De ahí salen estas reglas, que aplican a todas las pantallas:

| Criterio | Cómo se ve en los wireframes |
|---|---|
| **Texto grande y botones altos** | Letra de 16 px o más; botones de 48 px de alto (mínimo recomendado por Android) |
| **Un botón principal por pantalla** | Un solo botón azul con un verbo claro: "Confirmar y descontar del stock", "Guardar producto" |
| **Íconos con texto** | La barra inferior dice "Hoy", "Stock", "Escanear", "Más" debajo de cada ícono |
| **Estados con palabra, no solo color** | "Sin stock", "Bajo", "Confirmado". Lo puede leer alguien que no distingue colores |
| **Datos precargados** | Confirmar trae lo que pide la receta; el cocinero solo baja lo que usó de menos |
| **Preguntas en lenguaje común** | "¿Cuántas porciones se sirvieron?", "¿Qué pasó?" en lugar de "Tipo de movimiento" |
| **Cada plataforma para lo suyo** | El celular para la operación diaria (cocina y depósito); la web para administrar y planificar (RF con plataforma W) |
| **La app no decide** | Las opciones sin permiso no se muestran, pero el servidor igual valida cada pedido (SEG-07) |

## 2. Inventario de pantallas

La columna **Wireframe** indica si la pantalla está dibujada en esta etapa.
Las demás son listas o formularios simples que siguen el mismo patrón; se
dibujan en la etapa en la que se programan.

### 2.1 App Android

| ID | Pantalla | CU | Roles que la usan | Wireframe |
|---|---|---|---|---|
| M-01 | Ingreso, registro y recuperar contraseña | CU-09, CU-10, CU-11 | Todos | Sí |
| M-02 | Mis comedores y unirme con código | CU-13, CU-15 | Todos | Sí |
| M-03 | Menú de hoy (inicio) | CU-03 | Todos | Sí |
| M-04 | Confirmar menú | CU-04 | Cocina, Planificación, Admin. | Sí |
| M-05 | Cambiar receta del día | CU-04 FA2, CU-06 | Cocina, Planificación, Admin. | Sí |
| M-06 | Stock (lista con estado) | CU-21 | Todos | Sí |
| M-07 | Escanear producto | CU-19 | Stock, Admin. | Sí |
| M-08 | Alta y edición de producto | CU-18, CU-19 | Stock, Admin. (Planificación: alta sin stock) | Sí |
| M-09 | Detalle de producto e historial | CU-21 | Todos | Sí |
| M-10 | Registrar movimiento de stock | CU-20 | Stock, Admin. | Sí |
| M-11 | Más (menú según roles) | — | Todos | Sí |
| M-12 | Calendario de menús (semana) | CU-22 | Todos | Sí |
| M-13 | Cargar gasto o donación en dinero | CU-27 | Gastos, Admin. | Sí |
| M-14 | Avisos (bandeja y enviar aviso) | CU-23, CU-24 | Todos (enviar: salvo Solo lectura) | No |
| M-15 | Post-its | CU-26 | Todos (publicar: salvo Solo lectura) | No |
| M-16 | Mi perfil y mis avisos | CU-25 | Todos | No |

### 2.2 Web

| ID | Pantalla | CU | Roles que la usan | Wireframe |
|---|---|---|---|---|
| W-01 | Ingreso, registro, verificación de email y recuperar contraseña | CU-09, CU-10, CU-11 | Todos | No (formularios estándar de Laravel) |
| W-02 | Mis comedores, crear comedor y unirme con código | CU-12, CU-13, CU-15 | Todos | Sí |
| W-03 | Tablero del comedor (inicio) | CU-03, CU-05, CU-07, CU-08, CU-23 | Todos | Sí |
| W-04 | Configuración del comedor: turnos y centro de avisos (qué avisos y a qué hora) | CU-17 | Admin. | No |
| W-05 | Colaboradores, roles e invitaciones | CU-14, CU-16 | Admin. | Sí |
| W-06 | Productos y stock (lista, alta, movimientos, historial) | CU-18, CU-20, CU-21 | Todos (cargar: Stock, Admin.) | No (igual que M-06 a M-10, en tabla) |
| W-07 | Recetas (lista y edición) | CU-01 | Planificación, Admin., Cocina | Sí |
| W-08 | Programar menú | CU-02 | Planificación, Admin. | Sí |
| W-09 | Calendario de menús y detalle del día | CU-22, CU-04 | Todos | Sí |
| W-10 | Quitar un menú de varios días | CU-02 FA5 | Planificación, Admin. | Sí |
| W-11 | Gastos del mes y carga | CU-27, CU-29 | Gastos, Admin. | Sí |
| W-12 | Categorías de gasto | CU-28 | Admin. | No |
| W-13 | Reporte de stock y exportación | CU-30 | Todos (exportar: Stock, Admin.) | No |
| W-14 | Avisos y post-its | CU-23, CU-24, CU-26 | Todos | No |
| W-15 | Mi perfil y mis avisos | CU-25 | Todos | No |

## 3. Flujo de navegación

### 3.1 App Android

Después de ingresar y elegir comedor, la app abre siempre en **Menú de hoy**.
La barra inferior lleva a las cuatro tareas frecuentes; el resto está en
"Más".

```mermaid
flowchart LR
    M01["M-01 Ingreso"] --> M02["M-02 Mis comedores"]
    M02 -->|elige comedor| M03
    subgraph barra["Barra inferior"]
        M03["M-03 Menú de hoy"]
        M06["M-06 Stock"]
        M07["M-07 Escanear"]
        M11["M-11 Más"]
    end
    M03 -->|Confirmar| M04["M-04 Confirmar menú"]
    M03 -->|Cambiar receta| M05["M-05 Cambiar receta"]
    M05 --> M03
    M04 -->|confirmado| M03
    M06 -->|toca producto| M09["M-09 Detalle e historial"]
    M06 -->|Ingreso o egreso| M10["M-10 Movimiento"]
    M09 --> M10
    M09 -->|Editar| M08["M-08 Producto"]
    M07 -->|código conocido| M10
    M07 -->|código nuevo| M08
    M08 -->|primer ingreso| M10
    M11 --> M12["M-12 Calendario"]
    M11 --> M14["M-14 Avisos"]
    M11 --> M15["M-15 Post-its"]
    M11 --> M13["M-13 Cargar gasto"]
    M11 --> M16["M-16 Mi perfil"]
    M11 -->|Cambiar de comedor| M02
```

### 3.2 Web

La web tiene un menú lateral fijo agrupado por área (Cocina, Depósito,
Comunicación, Dinero, Comedor) y un selector de comedor arriba. Cada opción
del menú aparece solo si el rol la permite.

```mermaid
flowchart LR
    W01["W-01 Ingreso"] --> W02["W-02 Mis comedores"]
    W02 -->|entra o crea| W03["W-03 Tablero"]
    W03 --> Cocina
    W03 --> Deposito
    W03 --> Comunicacion
    W03 --> Dinero
    W03 --> Comedor
    subgraph Cocina
        W09["W-09 Calendario"] -->|Quitar de varios días| W10["W-10 Quitar menús"]
        W08["W-08 Programar"]
        W07["W-07 Recetas"]
    end
    subgraph Deposito["Depósito"]
        W06["W-06 Productos y stock"]
        W13["W-13 Reporte de stock"]
    end
    subgraph Comunicacion["Comunicación"]
        W14["W-14 Avisos y post-its"]
    end
    subgraph Dinero
        W11["W-11 Gastos del mes"] --> W12["W-12 Categorías"]
    end
    subgraph Comedor
        W05["W-05 Colaboradores"]
        W04["W-04 Configuración"]
    end
    W03 -.->|menú de usuario| W15["W-15 Mi perfil"]
```

## 4. Wireframes

Baja fidelidad a propósito: se valida *qué* muestra cada pantalla y *en qué
orden* se hacen las cosas, no colores ni tipografías finales. Todos los
datos son ficticios (comedor "Rayito de Sol", personas y productos
inventados).

### 4.1 App Android (flujo crítico: menú → cocina → stock)

| | | |
|---|---|---|
| ![M-03](../prototipos/img/M-03.png) | ![M-04](../prototipos/img/M-04.png) | ![M-05](../prototipos/img/M-05.png) |
| **M-03 Menú de hoy.** Una tarjeta por turno, con su estado. El aviso de arriba anticipa la falta de stock antes de cocinar | **M-04 Confirmar.** Precarga la receta escalada a las porciones servidas (RN-04); el cocinero solo puede bajar cantidades: para usar más, sube las porciones (RN-20). "Usé otro" y "Agregar un producto" cubren lo que no estaba en la receta Avisa si el stock queda en 0 | **M-05 Cambiar receta.** Sugiere recetas con stock; el motivo es obligatorio y se avisa al Planificador (CU-06) |

### 4.2 App Android (stock y escaneo)

| | | |
|---|---|---|
| ![M-06](../prototipos/img/M-06.png) | ![M-07](../prototipos/img/M-07.png) | ![M-08](../prototipos/img/M-08.png) |
| **M-06 Stock.** Filtros rápidos por "Bajo o sin stock" y "Por vencer" | **M-07 Escanear.** Si el código ya existe, va directo al ingreso; si es nuevo, al alta con datos de Open Food Facts | **M-08 Producto.** Stock mínimo y vencimiento nuevos; la unidad no se cambia después |
| ![M-09](../prototipos/img/M-09.png) | ![M-10](../prototipos/img/M-10.png) | ![M-02](../prototipos/img/M-02.png) |
| **M-09 Detalle.** Historial con el saldo después de cada movimiento | **M-10 Movimiento.** Compra, donación, merma o ajuste. La donación no tiene valor en pesos | **M-02 Mis comedores.** Elegir comedor o unirse con el código |

### 4.3 App Android (resto)

| | | |
|---|---|---|
| ![M-01](../prototipos/img/M-01.png) | ![M-11](../prototipos/img/M-11.png) | ![M-12](../prototipos/img/M-12.png) |
| **M-01 Ingreso** | **M-11 Más.** Opciones según los roles de la persona en ese comedor | **M-12 Calendario.** Solo consulta en el celular |
| ![M-13](../prototipos/img/M-13.png) | | |
| **M-13 Cargar gasto.** Categorías como botones grandes; foto del ticket opcional | | |

### 4.4 Web

**W-02 Mis comedores y crear comedor**

![W-02](../prototipos/img/W-02.png)

**W-03 Tablero del comedor:** lo de hoy a la izquierda y lo que requiere
atención (alertas abiertas) a la derecha.

![W-03](../prototipos/img/W-03.png)

**W-05 Colaboradores:** roles combinables con casillas; invitaciones
pendientes con su código y vencimiento.

![W-05](../prototipos/img/W-05.png)

**W-07 Recetas:** ingredientes elegidos de los productos del comedor, con
cantidades para el rinde base.

![W-07](../prototipos/img/W-07.png)

**W-08 Programar menú:** el formulario único decidido el 15/12 y, a la
derecha, la mercadería estimada contra el stock de hoy (RF-18). Si algún
día ya tiene menú en ese turno, pregunta si reemplazar o saltear.

![W-08](../prototipos/img/W-08.png)

**W-09 Calendario:** mes completo filtrado por turno.

![W-09](../prototipos/img/W-09.png)

**W-10 Quitar de varios días:** las cinco protecciones de RN-13 a la vista.

![W-10](../prototipos/img/W-10.png)

**W-11 Gastos del mes:** dos totales que nunca se suman, barra por
categoría y lista del mes.

![W-11](../prototipos/img/W-11.png)

## 5. Cómo modificar los wireframes

- **App:** editar [`prototipos/mobile.html`](../prototipos/mobile.html).
- **Web:** editar [`prototipos/generar-web.py`](../prototipos/generar-web.py)
  y correr `python generar-web.py web.html` (arma todas las pantallas con el
  mismo menú lateral).
- **Imágenes:** `node generar-imagenes.js` dentro de `docs/prototipos`
  (necesita Playwright: `npm install playwright` y
  `npx playwright install chromium`). Genera un PNG por pantalla en `img/`.
- **Figma:** si el profesor pide los prototipos en Figma, se pueden pasar las
  pantallas al archivo "CoCo" en una página nueva ("v2.0"), sin tocar la
  página "Antiguo".

## 6. Validado con David (15/12/2026)

1. "Confirmar" se entiende como: el cocinero revisa las cantidades que usó,
   presiona Confirmar y se descuentan del stock. Solo puede modificar antes de
   confirmar.
2. Las cantidades de la receta solo se bajan; para usar más, se aumentan las
   porciones (RN-20). Desde el 17/12 también se puede usar otro producto en
   lugar de un ingrediente ("Usé otro"), agregar productos y guardar lo
   cocinado como receta nueva.

Queda para probar con alguien de un comedor real antes de la Etapa 5: si
alcanza con la vista semanal del calendario en el celular.
