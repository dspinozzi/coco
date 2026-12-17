# Guía: configurar Google y Firebase para CoCo

> **Etapa 7.** Pasos para activar "Ingresar con Google" (CU-31, secciones
> 1 a 7) y las notificaciones push con Firebase (CU-32, sección 8) en tu
> computadora y en tu celular. Son independientes: podés activar una sola.
>
> Tiempo estimado: 20 minutos para Google y 10 para Firebase. Necesitás una cuenta de Google (la de Gmail
> sirve) y el proyecto CoCo funcionando según
> [instalacion-windows.md](instalacion-windows.md).

## 0. Qué vamos a crear y por qué

Google solo entrega el "ID token" a aplicaciones que registraste. Por eso
hay que crear, en Google Cloud, un proyecto con **dos clientes OAuth**:

| Cliente | Para qué | Qué dato se usa en CoCo |
|---|---|---|
| **Web** | El botón de la web y el servidor. Es el "destinatario" (`aud`) de todos los tokens | Su **ID de cliente** va en `GOOGLE_CLIENT_ID` del `.env` |
| **Android** | Que Google reconozca la app instalada en tu celular (paquete + huella SHA-1) | Nada: no se copia en ningún lado, Google lo usa solo |

El ID de cliente **no es secreto** (Google lo muestra en cada pantalla de
ingreso), pero igual va en el `.env` y no en el código, para que cada
instalación use el suyo. CoCo **no usa** el "secreto de cliente": no hace
falta copiarlo.

## 1. Crear el proyecto en Google Cloud

1. Entrá a <https://console.cloud.google.com/> con tu cuenta de Google.
2. Arriba, en el selector de proyectos, tocá **Proyecto nuevo**. Nombre:
   `CoCo`. Tocá **Crear** y esperá a que quede elegido.

## 2. Pantalla de consentimiento (Google Auth Platform)

Es lo que ve la persona cuando elige su cuenta ("CoCo quiere acceder a…").

1. Menú ☰ → **Google Auth Platform** (o buscalo arriba). Si pide
   "Comenzar", tocá ese botón.
2. **Información de la app:** nombre `CoCo`, email de asistencia = el tuyo.
3. **Público (Audience):** elegí **Externo**.
4. **Información de contacto:** tu email. Aceptá la política y tocá
   **Crear**.
5. En **Público**, la app queda en modo **Prueba**. Agregá en **Usuarios de
   prueba** las cuentas de Gmail que van a probar (la tuya y las de quien use
   la demo). Mientras esté en prueba, solo esas cuentas pueden entrar. Para
   la demo de la tesis alcanza; no hace falta publicarla.
6. En **Acceso a datos** no agregues nada: CoCo usa solo los permisos básicos
   (`openid`, `email`, `profile`), que no necesitan revisión de Google.

## 3. Cliente Web

1. Google Auth Platform → **Clientes** → **Crear cliente**.
2. Tipo de aplicación: **Aplicación web**. Nombre: `CoCo web`.
3. En **Orígenes autorizados de JavaScript** agregá los dos:
   - `http://localhost`
   - `http://localhost:8000`
4. **URI de redireccionamiento autorizados:** dejalo vacío (el botón de CoCo
   no usa redirección).
5. Tocá **Crear** y copiá el **ID de cliente** (termina en
   `.apps.googleusercontent.com`).

> **Importante:** el botón de Google en la web solo funciona si abrís CoCo
> como `http://localhost:8000`, no como `http://127.0.0.1:8000` ni con la IP
> de la PC: Google exige que el origen esté en la lista o que sea `https`.
> La app del celular no tiene esta limitación.

## 4. Cliente Android

Google identifica tu app por el nombre del paquete y por la huella del
certificado con que Android Studio la firma.

1. En Android Studio abrí la pestaña **Terminal** (abajo) y escribí:

   ```powershell
   cd android
   .\gradlew signingReport
   ```

2. Buscá el bloque `Variant: debug` y copiá la línea **SHA1** (son 20 pares
   de letras y números separados por `:`).
3. En Google Auth Platform → **Clientes** → **Crear cliente**:
   - Tipo: **Android**. Nombre: `CoCo Android (debug)`.
   - Nombre del paquete: `ar.coco.app`
   - Huella digital del certificado SHA-1: la que copiaste.
4. Tocá **Crear**. No hay que copiar nada de este cliente.

> Si más adelante generás el APK firmado para la entrega (con otra clave), hay
> que crear otro cliente Android con la SHA-1 de esa clave.

## 5. Cargar el ID en CoCo

1. Abrí `api-web\.env` y agregá (o completá) la línea, con el ID del **cliente
   web** (paso 3):

   ```dotenv
   GOOGLE_CLIENT_ID=123456789012-abc123def456.apps.googleusercontent.com
   ```

2. Cortá `php artisan serve` (Ctrl+C) y volvé a levantarlo para que lea el
   `.env`.
3. Comprobá en el navegador <http://localhost:8000/api/v1/estado>: tiene que
   aparecer `"google_client_id": "…apps.googleusercontent.com"`.

## 6. Probar

**Web.** Abrí <http://localhost:8000/ingresar>. Debajo del botón Ingresar
aparece "o" y el botón **Acceder con Google**. Elegí una cuenta de prueba:

- si ya tenías cuenta en CoCo con ese email, entrás a la tuya;
- si no, se crea una cuenta nueva y entrás a "Mis comedores" vacío.

**App.** Ctrl+T (Update Project), **Sync Now** si Android Studio lo pide
(se agregan librerías nuevas) y Run ▶. En la pantalla de ingreso aparece
**Ingresar con Google** (si el celular llega al servidor). Al tocarlo, Android
muestra las cuentas de Google del celular.

## 7. Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| No aparece el botón de Google, ni en la web ni en la app | `GOOGLE_CLIENT_ID` vacío o el servidor no se reinició | Paso 5 |
| En la web: "The given origin is not allowed for the given client ID" | Entraste con `127.0.0.1` o con la IP | Usá `http://localhost:8000`, o agregá ese origen en el paso 3 |
| En la web, el botón aparece pero no hace nada | Bloqueador de anuncios o de cookies de terceros | Probá en una ventana sin extensiones |
| "No pudimos verificar tu cuenta de Google" | El `GOOGLE_CLIENT_ID` no es el del cliente **web**, o la hora de la PC está muy mal | Revisá el paso 5; sincronizá la hora de Windows |
| En la app: "No se pudo ingresar con Google" y en Logcat aparece `[16] Account reauth failed` o `developer console is not set up correctly` | Falta el cliente Android o la SHA-1 no coincide | Repetí el paso 4 con la SHA-1 de `signingReport` |
| "Acceso bloqueado: CoCo no completó el proceso de verificación" | La cuenta no está en Usuarios de prueba | Paso 2.5 |

## 8. Notificaciones push (Firebase)

Firebase es el servicio de Google que entrega las notificaciones al celular
aunque la app esté cerrada. CoCo necesita **dos archivos** de Firebase, que
van en la carpeta `api-web\storage\app\firebase\` de tu PC. Esa carpeta
está ignorada por git: los archivos **nunca** se suben al repositorio.

### 8.1 Crear el proyecto de Firebase

1. Entrá a <https://console.firebase.google.com/> con la misma cuenta de
   Google.
2. **Crear un proyecto** → en el nombre, elegí el proyecto `CoCo` que ya
   creaste en Google Cloud (así queda todo junto). Si no aparece, creá uno
   nuevo con ese nombre.
3. Google Analytics: **no hace falta**, desactivalo. Tocá **Crear proyecto**.

### 8.2 Agregar la app Android y bajar `google-services.json`

1. En la página del proyecto, tocá el ícono de **Android**.
2. Nombre del paquete: `ar.coco.app`. Sobrenombre: `CoCo`. La SHA-1 es
   opcional (es la misma del paso 4, podés pegarla).
3. Tocá **Registrar app** y después **Descargar google-services.json**.
4. Los pasos siguientes del asistente ("agregar el SDK", plugin de Gradle)
   **saltealos**: CoCo ya trae la librería y no usa el plugin. Tocá
   **Siguiente** hasta terminar.
5. Copiá el archivo descargado a `api-web\storage\app\firebase\google-services.json`
   (creá la carpeta `firebase` si no existe).

### 8.3 Bajar la cuenta de servicio

Es la "llave" con la que el servidor le pide a Firebase que mande un mensaje.
**Es secreta**: no la mandes por mail ni la subas a ningún lado.

1. En Firebase, ⚙️ (arriba a la izquierda) → **Configuración del proyecto** →
   pestaña **Cuentas de servicio**.
2. Tocá **Generar nueva clave privada** → **Generar clave**. Se baja un JSON.
3. Guardalo como `api-web\storage\app\firebase\cuenta-de-servicio.json`.
4. En la pestaña **Cloud Messaging** comprobá que diga **API de Firebase Cloud
   Messaging (V1): Habilitada**. Si dice deshabilitada, usá el menú ⋮ para
   habilitarla.

### 8.4 Probar

1. Comprobá <http://localhost:8000/api/v1/estado>: tiene que aparecer
   `"firebase": { "project_id": "…", … }`. Si dice `null`, revisá los nombres
   de los dos archivos.
2. En el celular, abrí la app e ingresá. La primera vez que entres a Hoy o
   Stock, Android pregunta si CoCo puede mostrar notificaciones: **Permitir**.
3. Cerrá la app. Desde la web, con otra persona del comedor, mandá un aviso
   (campana → Enviar aviso). Te tiene que llegar la notificación; al tocarla
   se abre la bandeja.

> **Reintentos (opcional).** En la demo los push salen en el momento
> (`QUEUE_CONNECTION=sync`). Si Firebase no responde, el aviso queda igual en
> la campana pero el push se pierde. Para que se reintente, poné
> `QUEUE_CONNECTION=database` en el `.env` y dejá corriendo, en otra
> terminal, `php artisan queue:work`.

| Síntoma | Causa probable | Solución |
|---|---|---|
| `"firebase": null` en `/estado` | Falta un archivo o tiene otro nombre | Paso 8.2.5 y 8.3.3 |
| No llega nada y en `storage/logs/laravel.log` dice `invalid_grant` | La hora de la PC está mal o la clave se revocó | Sincronizá la hora de Windows; generá otra clave (8.3) |
| No llega nada y el log dice `SENDER_ID_MISMATCH` | El `google-services.json` es de otro proyecto que la cuenta de servicio | Bajá los dos del mismo proyecto |
| Llega solo con la app abierta | El ahorro de batería del celular cierra la app | Ajustes → Apps → CoCo → Batería → Sin restricciones |
| No aparece el cartel de permiso | Ya se preguntó una vez | Ajustes → Apps → CoCo → Notificaciones → activar |

## Fuentes

- Google Identity: obtener el ID de cliente para la web:
  <https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid>
- Android: Iniciar sesión con Google mediante Credential Manager:
  <https://developer.android.com/identity/sign-in/credential-manager-siwg-implementation>
- Verificar el ID token en el servidor:
  <https://developers.google.com/identity/gsi/web/guides/verify-google-id-token>
- Firebase Cloud Messaging, API HTTP v1:
  <https://firebase.google.com/docs/cloud-messaging/send/v1-api>
- Notas de versión de Firebase para Android (BoM 35.3.0):
  <https://firebase.google.com/support/release-notes/android>
