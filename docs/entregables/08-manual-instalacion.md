# Manual de instalación y configuración – v2.0

> **Capítulo 8** del documento final. Explica cómo instalar CoCo desde cero
> en una computadora (servidor y web) y en un celular Android (app), cómo se
> configura cada parte y cómo comprobar que todo funciona.
>
> El paso a paso con capturas y la solución de problemas de cada programa en
> Windows están en las guías de `docs/guias/`; este capítulo es el resumen
> ordenado que sirve para cualquier instalación.

| Versión | Fecha | Cambios |
|---|---|---|
| 1.0 | sep-2024 | Borrador (servidor web y base de datos) |
| 2.0 | 17/12/2026 | Versión final: API y web en Laravel 13, app Android, Google y Firebase, tareas programadas |

## 1. Qué se instala

CoCo tiene tres partes. Las dos primeras viven en la misma carpeta (`api-web`).

| Parte | Qué es | Dónde corre |
|---|---|---|
| **Servidor** (API REST `/api/v1`) | Todas las reglas de negocio y los datos | Computadora (en la demo, la PC de David) |
| **Web** | Pantallas para administrar: stock, recetas, calendario, gastos, colaboradores | Navegador de cualquier computadora de la red |
| **App Android** | Pantallas para el día a día: menú de hoy, escanear, cocinar, avisos | Celular Android 8.0 o más nuevo |

Servicios externos (todos opcionales; sin ellos CoCo funciona igual):

| Servicio | Para qué | Si no está configurado |
|---|---|---|
| Open Food Facts | Sugerir nombre y marca al escanear un código nuevo | Se cargan a mano |
| Correo (SMTP) | Activar la cuenta, recuperar la contraseña, desbloquear, invitar | Los mails quedan en `storage/logs/laravel.log` |
| Google (OAuth) | Ingresar con Google | No aparece el botón |
| Firebase Cloud Messaging | Notificaciones push en el celular | Los avisos se ven solo en la campana |

## 2. Requisitos

**Computadora (servidor)**

| Programa | Versión | Notas |
|---|---|---|
| PHP | 8.4 o más nuevo (las pruebas de GitHub usan 8.5) | Extensiones: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `intl`, `zip`, `xmlreader` |
| Composer | 2.x | Gestor de librerías de PHP |
| MySQL o MariaDB | MySQL 8.0+ o MariaDB 10.6+ | En la demo: MariaDB de XAMPP |
| Git | Cualquiera reciente | Para bajar el código |
| Sistema operativo | Windows 10/11, Linux o macOS | La demo usa Windows 11 |

**Celular:** Android 8.0 (API 26) o más nuevo, con Google Play Services (para
el lector de códigos y, si se usa, Google y Firebase), conectado a la **misma
red wifi** que la computadora.

**Para compilar la app** (solo quien desarrolla): Android Studio con el SDK
de Android 17 (API 37).

## 3. Instalar el servidor y la web

Detalle para Windows: [guía de instalación](../guias/instalacion-windows.md),
secciones 3 a 5.

1. **Base de datos.** Crear la base y un usuario solo para CoCo (nunca usar
   `root`):

   ```sql
   CREATE DATABASE coco CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'coco'@'localhost' IDENTIFIED BY 'una-contraseña-larga';
   GRANT ALL PRIVILEGES ON coco.* TO 'coco'@'localhost';
   ```

2. **Código y librerías.**

   ```powershell
   git clone https://github.com/dspinozzi/coco.git
   cd coco\api-web
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

3. **Configuración.** Completar `api-web\.env` (sección 4). Como mínimo, los
   datos de la base (`DB_*`).

4. **Tablas y datos.**

   ```powershell
   php artisan migrate --seed
   ```

   Crea las tablas (26 de CoCo y 8 propias de Laravel) y carga los catálogos
   (roles, unidades, categorías) y el comedor de demostración (sección 7).
   Con `APP_ENV=production` el comedor de demostración no se carga: solo los
   catálogos.

5. **Levantar el servidor**, escuchando en toda la red para que llegue el
   celular:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Y en el Firewall de Windows, permitir el puerto 8000 en redes privadas
   ([guía](../guias/instalacion-windows.md), sección 7).

6. **Tareas programadas** (en otra ventana; dejarla abierta):

   ```powershell
   php artisan schedule:work
   ```

   Revisa cada minuto si llegó la hora de avisos de cada comedor y genera los
   avisos de productos por vencer y de menús sin confirmar (CU-07, CU-08).

7. **Cola de trabajos (opcional).** Con `QUEUE_CONNECTION=sync` (valor de la
   demo) las notificaciones push salen en el momento. Para que se reintenten
   si Firebase no responde, usar `QUEUE_CONNECTION=database` y dejar corriendo
   `php artisan queue:work`.

## 4. Configuración (`api-web\.env`)

`.env` tiene contraseñas: **nunca** se sube al repositorio (SEG-16). La
plantilla sin secretos es `.env.example`.

| Variable | Valor en la demo | Para qué |
|---|---|---|
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | En un servidor real: `production` / `false` (los errores no muestran detalles internos, SEG-17) |
| `APP_URL` | `http://localhost:8000` | Dirección base de los links de los mails |
| `APP_TIMEZONE` | `America/Argentina/Buenos_Aires` | El "menú de hoy" depende de la hora local. No cambiar |
| `DB_CONNECTION` | `mysql` (también sirve para MariaDB) | Motor de base de datos |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `127.0.0.1`, `3306`, `coco`, `coco`, la contraseña elegida | Conexión a la base |
| `MAIL_MAILER` | `log` | `log` escribe los mails en `storage/logs/laravel.log`. Para enviarlos de verdad: `smtp` y completar `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` |
| `MAIL_FROM_ADDRESS` | `no-responder@coco.local` | Remitente de los mails |
| `OFF_CONTACTO` | un email de contacto | Open Food Facts pide que cada aplicación se identifique |
| `QUEUE_CONNECTION` | `sync` | `database` para reintentar los push (ver 3.7) |
| `GOOGLE_CLIENT_ID` | vacío o el ID de cliente web | Ingresar con Google (sección 5) |

Además, dos archivos opcionales en `api-web\storage\app\firebase\` (carpeta
que git ignora) activan las notificaciones push: `cuenta-de-servicio.json` y
`google-services.json` (sección 5).

Después de cambiar `.env`, volver a levantar `php artisan serve`.

## 5. Google y Firebase (opcional)

Paso a paso en [google-y-firebase.md](../guias/google-y-firebase.md).

- **Ingresar con Google:** crear en Google Cloud un cliente OAuth **Web**
  (orígenes `http://localhost` y `http://localhost:8000`) y uno **Android**
  (paquete `ar.coco.app` y la huella SHA-1 de la clave con que se firma la
  app). El ID del cliente web va en `GOOGLE_CLIENT_ID`.
- **Notificaciones push:** en la consola de Firebase, agregar la app Android
  `ar.coco.app`, bajar `google-services.json` y una clave privada de cuenta de
  servicio. Los dos archivos van en `storage\app\firebase\`.

La app no necesita configurar nada: lee los datos de Google y Firebase del
servidor (`GET /api/v1/estado`).

## 6. Instalar la app en el celular

**Opción A: con el APK** (la forma de la entrega; cómo se genera está en
[generar-apk.md](../guias/generar-apk.md)).

1. Copiar `coco.apk` al celular (cable USB, Drive o mail).
2. Abrirlo. Android pide permiso para "instalar apps de origen desconocido"
   para la app con la que se abrió (Archivos, Drive): permitirlo solo para
   esta instalación.
3. Tocar **Instalar**.

**Opción B: desde Android Studio** (para desarrollo): abrir la carpeta
`android`, conectar el celular con la depuración USB activada y tocar Run ▶
([guía](../guias/instalacion-windows.md), sección 6).

**Primera vez que se abre la app:**

1. En la pantalla de ingreso, tocar **Cambiar servidor** y escribir la
   dirección de la computadora: `http://IP-DE-LA-PC:8000` (la IP se ve con
   `ipconfig`, por ejemplo `192.168.1.40`).
2. En Android 17, aceptar el permiso de **dispositivos en la red local**: sin
   él la app no llega a la computadora (SEG-29b).
3. Ingresar con email y contraseña (o con Google, si está configurado).
4. Si el servidor tiene Firebase, la primera vez que se entra a Hoy o Stock
   la app pide permiso para mostrar notificaciones.

## 7. Datos de demostración

`php artisan migrate --seed` crea el comedor **Rayito de Sol** con su equipo.
Todas las cuentas tienen la contraseña `Coco#2027`.

| Persona | Email | Roles | Qué conviene mostrar |
|---|---|---|---|
| Ana Gómez | `ana@demo.coco` | Administradora (dueña) | Tablero, colaboradores, configuración, avisos |
| Carlos Ruiz | `carlos@demo.coco` | Stock y Planificador de menú | Stock, escaneo, recetas, calendario |
| Marta Sosa | `marta@demo.coco` | Cocinera | Menú de hoy y confirmar lo cocinado (app) |
| Lucía Pérez | `lucia@demo.coco` | Cocinera | Segunda cocinera, para probar avisos |
| Jorge Paz | `jorge@demo.coco` | Encargado de gastos | Gastos, donaciones y Excel |

Para volver a los datos iniciales en cualquier momento:
`php artisan migrate:fresh --seed` (**borra todo** lo cargado).

## 8. Comprobación final

| # | Qué se prueba | Resultado esperado |
|---|---|---|
| 1 | `php artisan test` | Todas las pruebas en verde |
| 2 | <http://localhost:8000/api/v1/estado> | `"base_de_datos": "ok"` |
| 3 | <http://localhost:8000/ingresar> con `ana@demo.coco` | Entra al tablero de Rayito de Sol |
| 4 | Desde el navegador del celular: `http://IP-DE-LA-PC:8000/api/v1/estado` | El mismo JSON del paso 2 |
| 5 | App: ingresar con `marta@demo.coco` | Abre el Menú de hoy |
| 6 | App: Stock → escanear un producto | Abre la cámara de Google y vuelve con el código |
| 7 | Con Google configurado: `"google_client_id"` en `/estado` | Aparece el botón en la web y en la app |
| 8 | Con Firebase configurado: Ana manda un aviso a Cocina | Le llega la notificación a Marta |

## 9. Para un servidor real (fuera de la demo)

La demo corre en una computadora de la casa. Para que varios comedores lo usen
por internet hacen falta, además:

- **HTTPS** con un certificado (por ejemplo, Let's Encrypt) y
  `APP_URL=https://…`. La app ya acepta https; el permiso de "http sin
  cifrar" de `network_security_config.xml` es solo para la demo.
- Un servidor web (Nginx o Apache) apuntando a `api-web/public`, en lugar de
  `php artisan serve`.
- `APP_ENV=production`, `APP_DEBUG=false` y
  `php artisan config:cache route:cache view:cache`.
- El **cron** del sistema corriendo `php artisan schedule:run` cada minuto, y
  `php artisan queue:work` vigilado por un supervisor (por ejemplo,
  Supervisor o un servicio de systemd).
- Correo real (SMTP) y copias de seguridad diarias de la base.
