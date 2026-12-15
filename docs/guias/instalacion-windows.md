# Guía de instalación del entorno de desarrollo (Windows 11)

Versión 1.0 – Etapa 0 – diciembre de 2026

Esta guía deja tu PC lista para programar CoCo: la API y la web en Laravel,
la base de datos MySQL y la app Android. Al final hay una lista para comprobar
que todo funciona. Esta guía es también la base del entregable **"Manual de
instalación y configuración"** (capítulo 8 del documento final).

> Tiempo estimado: 2 a 3 horas, casi todo esperando descargas.
> Espacio en disco: unos 20 GB libres (Android Studio y sus emuladores ocupan la mayor parte).

## 0. Qué vamos a instalar y para qué

| # | Herramienta | Para qué sirve en CoCo |
|---|---|---|
| 1 | **Git** | Guardar versiones del código y subirlas a GitHub. |
| 2 | **Visual Studio Code** (opcional) | Editor para el código PHP y la documentación. |
| 3 | **PHP 8.5 + Composer** | PHP ejecuta Laravel; Composer descarga las librerías de PHP. |
| 4 | **MySQL 8.4 LTS** | La base de datos de CoCo. |
| 5 | **El proyecto CoCo** | Clonar el repositorio y levantar la API y la web. |
| 6 | **Android Studio** | Programar y probar la app Android (incluye Java y el SDK de Android). |
| 7 | **Red celular ↔ PC** | Que la app del celular hable con la API que corre en tu PC. |

Vamos a usar **PowerShell** (botón Inicio → escribir "PowerShell"). Cuando un
paso dice "como administrador", hacé clic derecho → **Ejecutar como administrador**.

Después de instalar cada herramienta, **cerrá y volvé a abrir PowerShell**:
las terminales abiertas no ven los programas recién instalados.

---

## 1. Git

**Qué es:** un sistema de control de versiones. Cada "commit" es una foto del
proyecto que podés recuperar. GitHub es el sitio donde se guarda una copia en
la nube.

1. Instalar con `winget` (el instalador de programas que trae Windows 11):

   ```powershell
   winget install --id Git.Git -e
   ```

   Si preferís, descargá el instalador de <https://git-scm.com/download/win> y
   aceptá las opciones por defecto.

2. Cerrar y abrir PowerShell, y comprobar:

   ```powershell
   git --version
   ```

3. Decirle a Git quién sos (aparece en cada commit). Usá el mismo mail de tu
   cuenta de GitHub:

   ```powershell
   git config --global user.name "David Spinozzi"
   git config --global user.email "tu-mail@ejemplo.com"
   git config --global init.defaultBranch main
   ```

## 2. Visual Studio Code (opcional, recomendado)

```powershell
winget install --id Microsoft.VisualStudioCode -e
```

Extensiones útiles (ícono de cuadraditos en la barra izquierda):

- **Laravel** (oficial): autocompletado de rutas, vistas y modelos.
- **PHP Intelephense**: ayuda con PHP.
- **Spanish Language Pack** si querés el editor en español.

## 3. PHP y Composer

**Qué son:** PHP es el lenguaje en el que está escrito Laravel. Composer es su
gestor de dependencias: lee `composer.json` y descarga las librerías a la
carpeta `vendor/`.

La forma recomendada por la documentación oficial de Laravel es el instalador
**php.new**, que instala PHP y Composer en un solo paso.

1. Abrir **PowerShell como administrador** y pegar (es una sola línea):

   ```powershell
   Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
   ```

   *Qué hace:* habilita la ejecución del script solo en esta ventana, fuerza
   una conexión segura (TLS 1.2) y descarga y ejecuta el instalador.

2. Cerrar PowerShell, abrir uno nuevo (normal) y comprobar:

   ```powershell
   php -v          # debe decir PHP 8.5.x (sirve cualquier 8.3 o superior)
   composer -V     # debe decir Composer version 2.x
   ```

3. Comprobar que estén las extensiones que usa CoCo:

   ```powershell
   php -m
   ```

   En la lista tienen que aparecer: `pdo_mysql`, `pdo_sqlite`, `mbstring`,
   `openssl`, `fileinfo`, `curl` e `intl`.

   - `pdo_mysql`: conectar con MySQL.
   - `pdo_sqlite`: las pruebas automáticas usan una base SQLite en memoria.
   - `intl`: formatos de fecha y número en español.

   **Si falta alguna:** `php --ini` muestra la ruta del archivo `php.ini`.
   Abrilo con el Bloc de notas, buscá la línea `;extension=pdo_mysql` (por
   ejemplo) y borrá el `;` del principio. Guardá y volvé a correr `php -m`.

> **Alternativa:** [Laravel Herd](https://herd.laravel.com/windows) instala PHP
> y Composer con interfaz gráfica. Es gratis, pero la gestión de MySQL está en
> la versión paga, así que igual hay que hacer el paso 4.

## 4. MySQL 8.4 LTS

**Qué es:** el motor de base de datos relacional que definimos para CoCo. La
versión 8.4 es la LTS (soporte de largo plazo), la más estable para un
trabajo que se entrega en 2027.

1. Ir a <https://dev.mysql.com/downloads/mysql/>, elegir la versión **8.4 LTS**,
   sistema **Microsoft Windows**, y descargar el **MSI Installer** (x86, 64-bit).
   Cuando pide iniciar sesión, abajo dice **"No thanks, just start my download"**.

2. Ejecutar el MSI con la instalación **Typical**. Al terminar se abre
   **MySQL Configurator**. Las opciones importantes:

   | Pantalla | Qué elegir | Por qué |
   |---|---|---|
   | Type and Networking | *Development Computer*, puerto **3306** | Usa poca memoria; 3306 es el puerto que espera Laravel. |
   | Authentication | La opción recomendada (contraseñas seguras) | Laravel la soporta. |
   | Accounts and Roles | Contraseña de **root** | Anotala en un lugar seguro. Es la "llave maestra" del servidor. |
   | Windows Service | Marcar *Configure MySQL Server as a Windows Service* y *Start at System Startup* | Así MySQL arranca solo al prender la PC. |

3. (Recomendado) Instalar **MySQL Workbench** para ver las tablas con interfaz
   gráfica: <https://dev.mysql.com/downloads/workbench/>.

4. Crear la base de datos y el usuario de CoCo. El script está en el
   repositorio: `api-web/database/sql/crear-base-local.sql` (lo vas a tener
   después del paso 5.1).
   - Abrilo y cambiá `cambiar-esta-clave` por una contraseña tuya.
   - Ejecutalo en Workbench (conectado como root: *File → Open SQL Script*,
     después el rayo ⚡) **o** desde PowerShell:

     ```powershell
     & "C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe" -u root -p -e "source C:/proyectos/coco/api-web/database/sql/crear-base-local.sql"
     ```

   *Por qué un usuario `coco` y no `root`:* la aplicación solo debe poder tocar
   su propia base (mínimo privilegio). Esto también va al entregable de seguridad.

## 5. El proyecto CoCo (API y web)

### 5.1 Clonar el repositorio

"Clonar" es bajar una copia del repositorio de GitHub con toda su historia.

```powershell
mkdir C:\proyectos
cd C:\proyectos
git clone https://github.com/dspinozzi/coco.git
cd coco
```

> Usamos `C:\proyectos` y no "Documentos" o el Escritorio porque esas carpetas
> suelen estar sincronizadas con OneDrive, que bloquea archivos mientras
> Composer y Gradle trabajan. También conviene evitar rutas con espacios.

La primera vez que hagas `git push`, Windows abre una ventana para iniciar
sesión en GitHub. Iniciá sesión y Git recuerda la credencial.

### 5.2 Instalar dependencias y configurar

```powershell
cd C:\proyectos\coco\api-web
composer install
copy .env.example .env
php artisan key:generate
```

- `composer install` lee `composer.lock` y baja **exactamente** las mismas
  versiones de librerías que se usaron al crear el proyecto.
- `.env` tiene la configuración de *tu* PC (contraseñas incluidas). Por eso
  está en `.gitignore` y nunca se sube a GitHub. `.env.example` es la plantilla
  sin secretos.
- `key:generate` crea la clave `APP_KEY`, que Laravel usa para cifrar las
  sesiones y las cookies.

Abrí `.env` con VS Code (`code .env`) y completá la contraseña que pusiste en
el script SQL:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=coco
DB_USERNAME=coco
DB_PASSWORD=la-contraseña-que-elegiste
```

### 5.3 Crear las tablas, probar y levantar el servidor

```powershell
php artisan migrate      # crea las tablas en MySQL a partir de database/migrations
php artisan test         # corre las pruebas automáticas: tienen que pasar todas
php artisan serve        # levanta el servidor de desarrollo
```

Con el servidor corriendo (no cierres esa ventana), abrí el navegador en:

- <http://localhost:8000>: página de inicio de CoCo.
- <http://localhost:8000/api/v1/estado>: tiene que mostrar algo así:

  ```json
  {
    "aplicacion": "CoCo",
    "version_api": "v1",
    "base_de_datos": "ok",
    "zona_horaria": "America/Argentina/Buenos_Aires",
    "fecha_hora": "2026-12-15T10:30:00-03:00"
  }
  ```

  Si dice `"base_de_datos": "error"`, revisá `DB_PASSWORD` en `.env` y que el
  servicio MySQL esté iniciado (ver "Problemas frecuentes").

Para detener el servidor: `Ctrl + C` en la ventana de PowerShell.

## 6. Android Studio

**Qué es:** el entorno oficial para programar apps Android. Ya trae Java (JDK),
el SDK de Android y el emulador, así que no hace falta instalar Java aparte.

Requisitos (orientativos; verificalos en la
[página oficial](https://developer.android.com/studio/install)): Windows 10/11
de 64 bits, 16 GB de RAM recomendados (con 8 GB funciona, pero el emulador va
lento) y procesador con virtualización.

1. Descargar desde <https://developer.android.com/studio> e instalar con las
   opciones por defecto (incluye *Android Virtual Device*).
2. Al abrirlo por primera vez aparece el **Setup Wizard**: elegir **Standard**
   y aceptar las licencias. Descarga el SDK (varios GB).
3. **Virtualización para el emulador.** Si al crear un emulador aparece un aviso
   de aceleración:
   - Inicio → "Activar o desactivar las características de Windows" → marcar
     **Plataforma del hipervisor de Windows** → reiniciar.
   - Si sigue fallando, hay que activar la virtualización (Intel VT-x o
     AMD-V/SVM) en el BIOS/UEFI de la PC.
4. Crear un emulador: **Device Manager** (ícono de celular a la derecha) →
   **+** → un Pixel con una imagen de sistema reciente.
5. Crear el proyecto de la app siguiendo [android/README.md](../../android/README.md)
   y ejecutarlo con ▶. Si ves "Hello World!", Android Studio está listo.

### 6.1 Usar tu celular real

Para la demo y para escanear códigos de barras hace falta un celular de verdad
(la cámara del emulador no sirve para eso).

1. En el celular: *Ajustes → Acerca del teléfono* → tocar 7 veces
   **Número de compilación**. Aparece "Ahora sos desarrollador".
2. *Ajustes → Sistema → Opciones de desarrollador* → activar **Depuración por USB**.
3. Conectar el celular por USB y aceptar el cartel "¿Permitir depuración USB?".
4. El celular aparece en la lista de dispositivos de Android Studio. ▶ instala
   la app en él.

## 7. Que el celular hable con la API de tu PC

Se usa en la Etapa 4, pero conviene dejarlo probado.

| Desde | Dirección de la API |
|---|---|
| El navegador de la PC | `http://localhost:8000` |
| El emulador de Android | `http://10.0.2.2:8000` (dirección especial que apunta a la PC) |
| Un celular real en la misma wifi | `http://IP-DE-TU-PC:8000` |

Para el celular real:

1. Averiguar la IP de la PC: `ipconfig` → "Dirección IPv4" del adaptador wifi
   (algo como `192.168.0.15`).
2. Levantar Laravel escuchando en toda la red, no solo en la PC:

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

3. Permitir el puerto en el Firewall de Windows (**PowerShell como administrador**,
   una sola vez):

   ```powershell
   New-NetFirewallRule -DisplayName "CoCo Laravel 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private
   ```

   *Por qué `-Profile Private`:* solo abre el puerto en redes marcadas como
   privadas (tu casa), no en un wifi público. Si tu wifi figura como "pública",
   cambiala a privada en *Configuración → Red e Internet → Wi-Fi → Propiedades*.

4. En el navegador del celular, abrir `http://IP-DE-TU-PC:8000/api/v1/estado`.
   Si ves el JSON, la app también va a poder conectarse.

## 8. Problemas frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| `php` o `composer` "no se reconoce como comando" | La terminal se abrió antes de instalar | Cerrar y abrir PowerShell. Si sigue, reiniciar la PC. |
| `could not find driver` al migrar | Falta `pdo_mysql` | Ver paso 3.3 (habilitar la extensión en `php.ini`). |
| `SQLSTATE[HY000] [1045] Access denied` | Contraseña de `.env` distinta a la del script SQL | Corregir `DB_PASSWORD` y correr `php artisan config:clear`. |
| `SQLSTATE[HY000] [2002]` (no se puede conectar) | El servicio MySQL está detenido | Inicio → "Servicios" → **MySQL84** → Iniciar. |
| `No application encryption key has been specified` | Falta `APP_KEY` | `php artisan key:generate`. |
| Las pruebas fallan con `could not find driver (sqlite)` | Falta `pdo_sqlite` | Habilitar `extension=pdo_sqlite` en `php.ini`. |
| Gradle sync falla o tarda muchísimo | Antivirus u OneDrive escaneando la carpeta | Usar `C:\proyectos` y excluirla del análisis en tiempo real del antivirus. |
| El emulador no arranca | Virtualización apagada | Ver paso 6.3. |
| El celular no abre `http://IP:8000` | Firewall, red pública o servidor en `127.0.0.1` | Ver sección 7 (usar `--host=0.0.0.0` y la regla de firewall). |

## 9. Lista de comprobación final

- [ ] `git --version` responde.
- [ ] `php -v` muestra 8.3 o superior y `php -m` incluye `pdo_mysql` y `pdo_sqlite`.
- [ ] `composer -V` responde.
- [ ] El servicio MySQL está iniciado y existe la base `coco` con el usuario `coco`.
- [ ] `php artisan migrate` corre sin errores.
- [ ] `php artisan test` pasa todas las pruebas.
- [ ] <http://localhost:8000/api/v1/estado> devuelve `"base_de_datos": "ok"`.
- [ ] Android Studio abre el proyecto de `android/` y ▶ muestra "Hello World!" en el emulador.
- [ ] La app corre en tu celular por USB.
- [ ] Desde el navegador del celular se ve `http://IP-DE-TU-PC:8000/api/v1/estado`.

Si algún paso falla, anotá el mensaje de error exacto (o sacale una captura)
y lo resolvemos.

## Fuentes

- Instalación de Laravel 13 (php.new): <https://laravel.com/docs/13.x/installation>
- Paquetes de MySQL 8.4 para Windows: <https://dev.mysql.com/doc/refman/8.4/en/windows-choosing-package.html>
- Instalación de Android Studio: <https://developer.android.com/studio/install>
