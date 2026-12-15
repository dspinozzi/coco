# Arquitectura, componentes y despliegue – v2.0 (borrador)

Proyecto CoCo – Etapa 2 – 15/12/2026 – Estado: **borrador para revisar con David**

Capítulo 7 del documento final ("Arquitectura"), junto con el
[DER](07-der.md), el [diagrama de clases](07-diagrama-de-clases.md), las
[interfaces](07-interfaces.md) y la [seguridad](07-seguridad.md).

## Qué cambió respecto de la v1.0 (sep-2024)

| v1.0 | v2.0 | Por qué |
|---|---|---|
| Cliente "AppMobile y Web" → ServidorWEB (Controlador, Servicios, Modelo, Negocio) → MySQL | Mismo esquema de tres niveles, pero con **una sola aplicación Laravel** que sirve la web (Blade, sesión) y la API REST (JSON, token) | Las reglas de negocio (descuento de stock, permisos) existen en un solo lugar |
| Cliente Android con PHP y JQuery Mobile | App **Android nativa en Java** que solo habla con la API | Decisión de David (15/12): cámara y escaneo nativos, sin lógica de negocio en el celular |
| Sin sistemas externos | Open Food Facts (vía servidor), correo SMTP, y como mejoras Google (OAuth) y Firebase Cloud Messaging | Lo piden RF-06, RF-12, RF-32 y RF-33 |
| Sin despliegue definido | Despliegue de **demo local** (PC de David + su celular en la misma red) y despliegue de **producción** de referencia | Decisión de David: la demo corre en su PC y su teléfono |

## Diagrama de arquitectura

Arquitectura **cliente-servidor en tres niveles**: presentación (navegador y
app), aplicación (Laravel) y datos (MySQL). La app Android es un cliente
"delgado": muestra datos y envía acciones, pero **no calcula stock ni decide
permisos** (convención del proyecto en `CLAUDE.md`).

```mermaid
flowchart LR
    subgraph Clientes["Nivel de presentación"]
        nav["🖥️ Navegador web<br/>(PC o celular)<br/>Administración y planificación"]
        app["📱 App Android (Java)<br/>Operación diaria:<br/>stock, escaneo, menú de hoy"]
    end

    subgraph Servidor["Nivel de aplicación: Laravel 13 (PHP 8.3+)"]
        web["Rutas web<br/>Blade + sesión + CSRF"]
        api["API REST /api/v1<br/>JSON + token Bearer (Sanctum)"]
        neg["Servicios de negocio<br/>(stock, programación,<br/>confirmación, avisos)"]
        mod["Modelos Eloquent"]
        cola["Cola de trabajos<br/>(mails, avisos, push)"]
        tareas["Tareas programadas<br/>vencimientos y menús sin confirmar<br/>(a la hora de cada comedor)"]
    end

    subgraph Datos["Nivel de datos"]
        db[("MySQL 8 / MariaDB<br/>25 tablas + las de Laravel")]
        arch[("Disco del servidor<br/>storage/app/private<br/>fotos de comprobantes")]
    end

    subgraph Externos["Sistemas externos"]
        off["Open Food Facts<br/>API pública"]
        smtp["Servidor de correo<br/>SMTP"]
        google["Google OAuth 2.0<br/>(mejora)"]
        fcm["Firebase Cloud Messaging<br/>(mejora)"]
    end

    nav -- "HTTPS, HTML" --> web
    app -- "HTTPS, JSON" --> api
    web --> neg
    api --> neg
    neg --> mod --> db
    neg --> arch
    neg --> cola
    tareas --> neg
    neg -- "HTTPS, JSON<br/>(solo el servidor)" --> off
    cola -- "SMTP" --> smtp
    api -. "verifica el token<br/>de Google" .-> google
    cola -. "HTTPS" .-> fcm
    fcm -. "push" .-> app
```

### Decisiones de arquitectura

| # | Decisión | Alternativa descartada | Motivo |
|---|---|---|---|
| A1 | **Una sola aplicación Laravel** para web y API (monolito modular) | Backend API separado + frontend SPA | Una persona programa sola, 21 h/semana. Un solo proyecto, un solo despliegue, una sola copia de las reglas de negocio |
| A2 | **Web con Blade** (HTML generado en el servidor) y CSS propio con la identidad visual (#2f57a2, #23325f, Baloo 2) | React o Vue | Sin una segunda tecnología que aprender; la web es para tareas administrativas, no necesita ser una SPA |
| A3 | **API REST versionada** `/api/v1`, JSON, token Bearer de Sanctum | OAuth 2.0 propio (Passport), GraphQL | Sanctum es el estándar liviano de Laravel para apps propias. OAuth 2.0 se cumple con el login de Google, donde Google es el servidor de autorización |
| A4 | **Capa de servicios** entre controladores y modelos | Lógica en controladores o en modelos | La web y la API comparten el mismo código de negocio ([diagrama de clases](07-diagrama-de-clases.md)) |
| A5 | **Open Food Facts solo desde el servidor**, con caché en la base | Llamarlo desde la app | Se respeta el límite de uso de la API (15 consultas por minuto por IP), se identifica la aplicación con un User-Agent propio y la app no depende de un tercero |
| A6 | **Cola de trabajos** en la base de datos (driver `database`) para mails y push | Enviar en el momento | Si el mail tarda o falla, la confirmación del menú no espera ni se rompe (CU-05 E1). El driver `database` no necesita instalar Redis |
| A7 | **Tareas programadas** con el *scheduler* de Laravel | Cron por cada tarea | Las dos tareas diarias (CU-07, CU-08) quedan en el código (`routes/console.php`), versionadas, con la zona horaria de Buenos Aires |
| A8 | App **sin modo offline**: necesita conexión y muestra la última copia en caché solo para mirar | Sincronización offline | Evita conflictos de stock entre celulares (S-8, RNF-20). Es la decisión de menor riesgo para el plazo |

## Diagrama de componentes

### Servidor (api-web)

Cada caja es un componente con una responsabilidad. Las flechas indican "usa".
Entre paréntesis, la carpeta de Laravel donde vive.

```mermaid
flowchart TB
    subgraph Entrada["Entrada HTTP"]
        rweb["Rutas web<br/>(routes/web.php)"]
        rapi["Rutas API v1<br/>(routes/api.php)"]
        mw["Middleware<br/>auth, auth:sanctum, throttle,<br/>comedor.activo"]
        ctlw["Controladores web<br/>(app/Http/Controllers/Web)"]
        ctla["Controladores API<br/>(app/Http/Controllers/Api/V1)"]
        req["Validaciones<br/>Form Requests<br/>(app/Http/Requests)"]
        res["Recursos JSON<br/>API Resources<br/>(app/Http/Resources)"]
        pol["Policies y Gates<br/>matriz de permisos<br/>(app/Policies)"]
        vis["Vistas Blade<br/>(resources/views)"]
    end

    subgraph Negocio["Negocio"]
        srv["Servicios<br/>(app/Servicios)"]
        enum["Enumeraciones<br/>(app/Enums)"]
        jobs["Trabajos en cola<br/>(app/Jobs)"]
        notif["Mails<br/>(app/Mail)"]
        cmd["Tareas programadas<br/>(app/Console, routes/console.php)"]
    end

    subgraph Datos["Datos"]
        mdl["Modelos Eloquent<br/>(app/Models)"]
        mig["Migraciones y seeders<br/>(database/)"]
        offc["Cliente Open Food Facts<br/>(app/Servicios/ServicioOpenFoodFacts)"]
    end

    rweb --> mw --> ctlw
    rapi --> mw --> ctla
    ctlw --> req
    ctla --> req
    ctlw --> pol
    ctla --> pol
    ctlw --> vis
    ctla --> res
    ctlw --> srv
    ctla --> srv
    srv --> mdl
    srv --> enum
    srv --> jobs --> notif
    srv --> offc
    cmd --> srv
    mdl --> mig
```

| Componente | Responsabilidad | Ejemplo |
|---|---|---|
| Middleware `comedor.activo` | Lee el comedor de la ruta, verifica que el usuario tenga una membresía activa ahí y lo deja disponible para el resto del pedido (RN-01) | `/api/v1/comedores/7/productos` con un usuario que no es de ese comedor → 404 |
| Form Requests | Validan los datos de entrada y devuelven los errores en español (RNF-11) | Porciones ≤ 0 → 422 con `errors.porciones_reales` |
| Policies | Deciden si el rol permite la acción (matriz de [06-casos-de-uso.md](06-casos-de-uso.md)) | Un cocinero que intenta programar → 403 |
| API Resources | Arman el JSON de respuesta, siempre con el mismo formato ([interfaces](07-interfaces.md)) | `MenuDelDiaResource` |
| Servicios | Reglas de negocio con transacciones ([diagrama de clases](07-diagrama-de-clases.md)) | `ServicioConfirmacion::confirmar()` |
| Jobs | Trabajos que pueden esperar: mails de invitación y verificación, push | `EnviarInvitacion` |
| Tareas programadas | CU-07 y CU-08: corren cada 15 minutos y atienden a los comedores cuya hora de avisos (por defecto 07:00, CU-17) ya llegó y que todavía no recibieron los de hoy | `coco:avisar-vencimientos` |

### App Android

Patrón **en capas simple**: cada pantalla (Activity) dibuja y llama a la API
a través de un único cliente; las reglas de negocio quedan en Laravel, así
que la app solo muestra datos y manda pedidos.

*Por qué no MVVM completo (ViewModel + repositorios):* es lo que recomienda
Google para apps grandes, pero agrega dos capas por pantalla. Para el
alcance de CoCo (pantallas de formulario y listas, sin cálculos locales) y
para un desarrollador que aprende Android en este proyecto, se eligió la
versión más directa. La clase `Respuesta` concentra lo que se repetiría en
cada pantalla (errores, sesión vencida, sin conexión). Si una pantalla
crece (por ejemplo, el menú de hoy en la Etapa 5), se le puede agregar un
ViewModel sin cambiar el resto.

```mermaid
flowchart TB
    subgraph UI["ui (pantallas)"]
        act["Activities<br/>ingreso, comedores, stock,<br/>ficha, movimiento, alta"]
        ayudas["Barra, Semaforo,<br/>SelectorFecha"]
    end
    subgraph Api["api (datos)"]
        api2["ClienteApi<br/>Retrofit + OkHttp<br/>interceptor Bearer"]
        resp["Respuesta<br/>errores, 401, sin conexión"]
        dto["modelos<br/>JSON ↔ Java con Gson"]
    end
    subgraph Util["util"]
        sesion["Preferencias<br/>token cifrado con<br/>Android Keystore"]
        formato["Formato<br/>cantidades y fechas"]
    end
    subgraph Disp["Google Play Services"]
        cam["Google code scanner (ML Kit)<br/>sin permiso de cámara,<br/>funciona sin internet"]
        fcm2["Firebase Messaging<br/>(mejora)"]
    end

    act --> api2 --> dto
    act --> resp
    act --> ayudas
    api2 --> sesion
    act --> formato
    act --> cam
    fcm2 -.-> act
```

Paquetes Java (`ar.coco.app`):

| Paquete | Contenido |
|---|---|
| `ui` | Pantallas: `IngresoActivity` (M-01), `ComedoresActivity` (M-02), `StockActivity` (M-06 y escaneo, CU-19), `ProductoActivity` (M-07), `MovimientoActivity` (M-08), `AltaProductoActivity` (M-09); y ayudas compartidas (`Barra`, `Semaforo`, `SelectorFecha`, `ProductoAdapter`). Las de cocina, avisos, post-its y gastos se suman en las Etapas 5 y 6 |
| `api` | Interfaz Retrofit `ApiCoco`, `ClienteApi` (interceptor Bearer) y `Respuesta` (manejo común de errores) |
| `api.modelos` | Clases que reflejan el JSON de la API |
| `util` | `Preferencias` (servidor, token cifrado, comedor activo), `CifradoToken` (Keystore) y `Formato` (dd/mm/aaaa, coma decimal) |

Librerías (versiones fijadas en `android/gradle/libs.versions.toml`):
Retrofit 2.11 + converter Gson, OkHttp logging-interceptor 4.12 (solo en la
versión de desarrollo), Google code scanner de ML Kit
(`play-services-code-scanner` 16.1) y Material Components.

*Por qué el Google code scanner y no CameraX + ML Kit:* la pantalla de la
cámara la provee Google Play Services, así que la app no pide el permiso de
cámara, no hay que programar la vista previa y el lector se actualiza solo.
La contra es que necesita Google Play Services (lo tienen todos los
celulares Android con Play Store) y una descarga del módulo la primera vez.

## Diagrama de despliegue

### Demo (decisión de David: su PC y su celular)

```mermaid
flowchart LR
    subgraph PC["💻 PC de David – Windows 11"]
        direction TB
        serve["php artisan serve<br/>--host=0.0.0.0 --port=8000"]
        worker["php artisan queue:work<br/>(mails)"]
        sched["php artisan schedule:work<br/>(avisos diarios de cada comedor)"]
        maria[("MariaDB (XAMPP)<br/>base coco")]
        browser["Navegador<br/>http://localhost:8000"]
        serve --> maria
        worker --> maria
        sched --> maria
        browser --> serve
    end
    subgraph Cel["📱 Celular Android de David"]
        apk["App CoCo (APK debug)<br/>servidor: http://IP-de-la-PC:8000"]
    end
    wifi{{"Router Wi-Fi de la casa"}}
    internet(("Internet"))
    apk -- "HTTP por la red local" --> wifi --> serve
    serve -- "HTTPS" --> internet
    internet --- off2["Open Food Facts"]
    internet --- smtp2["SMTP (Gmail con<br/>contraseña de aplicación)"]
```

Detalles que hay que resolver para la demo (quedan en el manual de
instalación de la Etapa 3):

- **IP fija de la PC en la red local**, o al menos anotarla antes de la demo:
  la app la necesita como dirección del servidor. Se carga en una pantalla
  oculta de "Configuración del servidor" de la app (solo en la versión debug).
- **Android bloquea HTTP sin cifrar** desde Android 9. En la versión debug se
  habilita solo para la red local con un `network_security_config.xml`; la
  versión release exige HTTPS. Es un riesgo aceptado y acotado a la demo
  ([seguridad](07-seguridad.md), SEG-12).
- **Firewall de Windows**: permitir el puerto 8000 en redes privadas.
- **Mail**: en desarrollo `MAIL_MAILER=log` (los mails quedan en
  `storage/logs`); para la demo, SMTP de Gmail con una contraseña de
  aplicación, configurada en `.env` (nunca en Git, RNF-08).
- Si las tres ventanas de comandos molestan, se pueden lanzar juntas con un
  `.bat`.

### Producción de referencia (fuera del alcance de la demo)

Para la sección del documento final que describe cómo se publicaría CoCo de
verdad, y para RNF-07 (HTTPS):

```mermaid
flowchart LR
    usr["📱💻 Usuarios"] -- "HTTPS 443" --> nginx
    subgraph VPS["Servidor Linux (VPS, 1 vCPU, 2 GB)"]
        nginx["Nginx<br/>certificado Let's Encrypt"] --> fpm["PHP-FPM 8.3+<br/>Laravel CoCo"]
        fpm --> mysql[("MySQL 8.4 LTS")]
        sup["Supervisor<br/>queue:work"] --> mysql
        cron["cron cada minuto<br/>schedule:run"] --> fpm
    end
    fpm -- HTTPS --> ext["Open Food Facts · SMTP · Google · FCM"]
    bk[("Copia de seguridad diaria<br/>mysqldump fuera del servidor")]
    mysql -. diaria .-> bk
```

Dimensionamiento: RNF-16 pide 50 usuarios simultáneos. Un comedor tiene entre
3 y 15 colaboradores y la carga es baja (unas decenas de pedidos por persona y
por día), así que un VPS chico alcanza con mucho margen. Se verificará con la
prueba de carga simple de RNF-16 en la Etapa 7.

## Estructura del repositorio (ampliada para las etapas 3 a 6)

```text
coco/
├── api-web/                       Laravel: web + API
│   ├── app/
│   │   ├── Console/               tareas programadas
│   │   ├── Enums/                 CodigoRol, EstadoMenu, TipoMovimiento…
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1 controladores de la API
│   │   │   ├── Controllers/Web    controladores de la web
│   │   │   ├── Middleware/        ComedorActivo
│   │   │   ├── Requests/          validaciones
│   │   │   └── Resources/         formato JSON
│   │   ├── Jobs/  Mail/
│   │   ├── Models/                23 modelos
│   │   ├── Policies/              matriz de permisos
│   │   └── Servicios/             reglas de negocio
│   ├── database/                  migraciones, seeders, factories
│   ├── resources/views/           Blade
│   ├── routes/                    web.php, api.php, console.php
│   └── tests/                     Feature (API y web) y Unit (servicios)
├── android/                       app Java (paquete ar.coco.app)
└── docs/                          entregables, guías, diagramas, prototipos
```
