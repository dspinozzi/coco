# CoCo – App Android

Esta carpeta contiene el proyecto de Android Studio de la app CoCo (Java).
Se creó el 15/12/2026 con el asistente de Android Studio (PR #3), con estos
datos: paquete `ar.coco.app`, Java, mínimo Android 8.0 (API 26),
`compileSdk`/`targetSdk` 37 y Gradle 9.6.

## Abrir el proyecto en otra PC

1. Clonar el repositorio (ver la [guía de instalación](../docs/guias/instalacion-windows.md)).
2. En Android Studio: **File → Open…** y elegir **esta carpeta `android`**
   (no la raíz del repositorio).
3. Esperar el "Gradle sync". Android Studio crea `local.properties` con la
   ruta del SDK de esa PC; ese archivo no se sube a Git.
4. ▶ **Run** en un emulador o en el celular.

## Cómo se creó (referencia para el manual de instalación)

> Esta sección queda como registro de cómo se generó el proyecto. No hace
> falta repetirla.

En Android Studio: **File → New → New Project…** (o "New Project" en la
pantalla de bienvenida).

1. Plantilla: **Phone and Tablet → Empty Views Activity**.
   - *Por qué:* es la plantilla que usa vistas XML clásicas y permite elegir
     Java. Las plantillas "Compose" obligan a usar Kotlin.
2. Completar el formulario:

   | Campo | Valor | Por qué |
   |---|---|---|
   | Name | `CoCo` | Nombre que se ve debajo del ícono. |
   | Package name | `ar.coco.app` | Identificador único de la app en Android. No se puede cambiar después de publicarla. |
   | Save location | `C:\proyectos\coco\android` | **Esta misma carpeta** dentro del repositorio clonado. |
   | Language | **Java** | Es el lenguaje de la propuesta del proyecto. |
   | Minimum SDK | **API 26 ("Oreo"; Android 8.0)** | Cubre casi todos los celulares en uso y es compatible con el lector de códigos de ML Kit, que se usa para escanear. |
   | Build configuration language | El que venga por defecto (Kotlin DSL) | Es solo el formato de los archivos de Gradle; el código de la app sigue siendo Java. |

3. **Finish** y esperar a que termine "Gradle sync" (barra de abajo). La
   primera vez tarda varios minutos porque descarga Gradle y librerías.
4. Probar: elegir un emulador o tu celular y apretar ▶ **Run**. Tiene que
   aparecer una pantalla con "Hello World!".

## Qué no se sube a Git

Los `.gitignore` de `android/` y `android/app/` excluyen `build/`, `.gradle/`,
`local.properties` y la configuración personal de `.idea/`. Son archivos que
se regeneran solos o que dependen de cada PC.

`gradlew` (el script de Gradle para Linux/Mac y para GitHub Actions) está
marcado como ejecutable en Git, así se puede compilar la app fuera de Windows.

## Qué hace la app (Etapas 4 y 5)

| Pantalla | Clase | Qué hace |
|---|---|---|
| M-01 Ingreso | `ui/IngresoActivity` | Email y contraseña → token (`POST /sesiones`). Botón para cambiar la dirección del servidor. Si ya hay sesión, pasa de largo. |
| M-02 Mis comedores | `ui/ComedoresActivity` | Lista de comedores de la persona. Con uno solo, se elige automáticamente. |
| M-03 Menú de hoy | `ui/HoyActivity` | Una tarjeta por turno con ingredientes y semáforo. Botones **Cocinar**, **Cambiar menú** y **No se cocina**; abajo, cocinar algo sin programar. Primera pantalla de COCINA y MENU. |
| M-04 Confirmar | `ui/ConfirmarActivity` | Porciones reales (con **Recalcular**), cantidad real por ingrediente, resumen y envío idempotente (misma clave al reintentar). Si no alcanza el stock, ofrece "Confirmar igual". |
| M-05 Semana | `ui/SemanaActivity` | Calendario de lunes a domingo, solo para consultar. |
| M-06 Stock | `ui/StockActivity` | Lista con semáforo, búsqueda, filtros "Stock bajo" y "Por vencer", botones **Escanear** y **Nuevo producto**. |
| M-07 Ficha | `ui/ProductoActivity` | Stock, mínimo, vencimiento e historial. Botones Ingreso, Merma y Ajuste (roles STOCK y ADMIN). |
| M-08 Movimiento | `ui/MovimientoActivity` | Ingreso (compra o donación, con vencimiento opcional), merma o ajuste por conteo. |
| M-09 Alta | `ui/AltaProductoActivity` | Alta a mano o después de escanear, con los datos sugeridos por Open Food Facts. |
| M-14 Avisos | `ui/AvisosActivity` | Bandeja con los no leídos primero (punto azul y fondo celeste). Al tocar un aviso se marca leído y abre la ficha del producto o el día del menú en Hoy. Botón **Enviar un aviso** (a todo el equipo; menos solo lectura). En ⋮: **Marcar todos como leídos** y **Mis avisos** (M-16, casillas por tipo de aviso). Se entra con la campana de arriba, que muestra cuántos hay sin leer. |

El resto de las pantallas (post-its, gastos) llega en la Etapa 6. La estructura del código está explicada en
[07-arquitectura.md](../docs/entregables/07-arquitectura.md#app-android).

**Escaneo:** se usa el *Google code scanner* de ML Kit. La pantalla de la
cámara la pone Google Play Services, por eso la app **no pide permiso de
cámara**. La primera vez que se escanea, el celular puede tardar unos segundos
en descargar el lector (necesita internet esa vez; después funciona sin él).

## Probar la app en tu celular

1. **Actualizar el repo y la base** (en la carpeta `api-web`, PowerShell):

   ```powershell
   git checkout main
   git pull
   php artisan migrate:fresh --seed
   ```

   `--seed` vuelve a crear los datos de demo (comedor "Rayito de Sol" con 8
   productos; usuarios `ana@demo.coco`, `carlos@demo.coco`, etc., contraseña
   `Coco#2027`).

2. **Levantar la API para toda la red wifi** (ver la sección 7 de la
   [guía de instalación](../docs/guias/instalacion-windows.md)):

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Comprobar desde el navegador del celular: `http://IP-DE-TU-PC:8000/api/v1/estado`.

3. **Android Studio:** *File → Open…* → carpeta `android`. Si aparece la
   barra amarilla "Gradle files have changed", tocar **Sync Now** (descarga
   Retrofit y el lector de códigos).

4. Conectar el celular por USB y apretar ▶ **Run**.

5. En la app, tocar **Cambiar servidor** y escribir `http://IP-DE-TU-PC:8000`
   (por ejemplo `http://192.168.0.15:8000`). Queda guardado.
   En el **emulador** no hace falta: ya viene `http://10.0.2.2:8000`.

6. Ingresar con `ana@demo.coco` / `Coco#2027` (rol ADMIN: ve todos los botones).

### Qué probar

- [ ] Ingresar, ver la lista de stock con colores y buscar "arroz".
- [ ] Filtros "Stock bajo" y "Por vencer".
- [ ] Tocar un producto → ficha con historial.
- [ ] Ingreso de 2 unidades como donación con vencimiento → el stock sube y aparece en el historial.
- [ ] Merma sin motivo → tiene que pedir el motivo.
- [ ] Ajuste: escribir lo contado → el historial muestra la diferencia.
- [ ] Escanear un producto real de la alacena que **no** esté cargado → se abre el alta con nombre y marca de Open Food Facts.
- [ ] Guardarlo, y escanearlo de nuevo → ahora abre su ficha.
- [ ] Ingresar con `marta@demo.coco` (rol COCINA) → ve el stock pero no aparecen los botones para cargar.
- [ ] Campana de arriba: muestra el número de avisos sin leer. Tocarla → bandeja.
- [ ] Tocar un aviso de stock bajo → abre la ficha del producto; al volver, ya no tiene el punto azul.
- [ ] **Enviar un aviso** con título y mensaje → en la web, con otro usuario, aparece en la campana.
- [ ] ⋮ → **Mis avisos** → apagar "Por vencer" y guardar.
- [ ] Menú ⋮ → **Salir** → vuelve al ingreso.

### Si algo falla

| Síntoma | Causa probable |
|---|---|
| "No se pudo conectar con CoCo…" | La dirección del servidor está mal, `php artisan serve` no tiene `--host=0.0.0.0`, o el firewall bloquea el puerto 8000. Probar primero la URL `/api/v1/estado` en el navegador del celular. |
| "No se pudo conectar…" en la app, pero el navegador del celular sí llega a la PC | En Android 17 la app necesita el permiso **Dispositivos cercanos / red local**. Al abrir la app aparece el cartel: tocar **Permitir**. Si se rechazó, *Ajustes → Aplicaciones → CoCo → Permisos*. Revisar también que no haya una VPN activa en el celular. |
| Error de compilación en Android Studio | Copiar el mensaje de la pestaña **Build** y pasármelo. La app se escribió sin poder compilarla en el entorno de Claude, así que puede haber algún detalle a corregir. |
| La app se cierra sola | Pestaña **Logcat** de Android Studio, filtrar por `ar.coco.app`, y pasarme las líneas rojas. |
| El escáner dice que no está disponible | Actualizar "Servicios de Google Play" desde Play Store y esperar un minuto con wifi. |
| Al escanear un producto conocido no sugiere datos | Open Food Facts se consulta como máximo 10 veces por minuto y espera 5 segundos; si no contesta, el alta se abre vacía. Cargar los datos a mano o probar de nuevo en un minuto. |

### Navegación

Las pantallas Hoy, Semana y Stock comparten una barra de navegación abajo
(`ui/Navegacion`, `res/layout/navegacion.xml`). El ícono de la app es la tapa de
olla del logo de CoCo (`res/drawable/ic_launcher_*.xml`), y los íconos de la barra
son de Lucide (licencia ISC), los mismos que usa la web.
