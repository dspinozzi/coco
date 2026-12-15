# CoCo – API REST y aplicación web (Laravel)

Proyecto Laravel 13 que cumple dos funciones:

- **API REST** (`/api/v1/...`, respuestas JSON) para la app Android. Se
  autentica con tokens de **Laravel Sanctum** (`Authorization: Bearer <token>`).
- **Aplicación web** (vistas Blade) para administrar comedores, usuarios,
  recetas, programación, gastos y reportes. Se autentica con sesión (cookie).

## Requisitos

PHP 8.3 o superior, Composer 2 y MySQL 8. La instalación paso a paso está en
[../docs/guias/instalacion-windows.md](../docs/guias/instalacion-windows.md).

## Levantar el proyecto por primera vez

Desde una terminal (PowerShell) dentro de esta carpeta `api-web`:

```powershell
composer install                 # descarga las librerías (carpeta vendor/)
copy .env.example .env           # crea tu configuración local (no se sube a Git)
php artisan key:generate         # genera la clave de cifrado APP_KEY del .env
# Editar .env y poner tu contraseña en DB_PASSWORD
php artisan migrate --seed       # crea las tablas y carga roles y datos de demo
php artisan test                 # corre las pruebas automáticas
php artisan serve                # levanta el servidor en http://localhost:8000
```

Comprobaciones:

- <http://localhost:8000> muestra la página de inicio de CoCo.
- <http://localhost:8000/api/v1/estado> devuelve un JSON con `"base_de_datos": "ok"`.

### Usuarios de demostración

`php artisan migrate --seed` carga el comedor de ejemplo **Rayito de Sol** con
estas personas (todas con la contraseña `Coco#2027`):

| Email | Roles |
|---|---|
| ana@demo.coco | Administrador (dueña) y Cocinero |
| carlos@demo.coco | Encargado de stock y Planificador de menú |
| marta@demo.coco, lucia@demo.coco | Cocinero |
| jorge@demo.coco | Encargado de gastos |

También carga 8 productos con su historial (arroz, fideos bajo el mínimo,
aceite sin stock, leche y pollo por vencer…), para ver la pantalla de stock.

### Los mails en la PC de desarrollo

Con `MAIL_MAILER=log` CoCo no manda mails de verdad: los escribe en
`storage/logs/laravel.log`. Ahí aparecen los links de verificación, de
recuperar la contraseña, de desbloqueo y de invitación (buscar "http").

### Al actualizar a la Etapa 3

La Etapa 3 reemplazó la tabla `users` de Laravel por `usuarios`. La primera
vez hay que borrar y recrear las tablas (se pierden los datos de prueba):

```powershell
php artisan migrate:fresh --seed
```

## Dónde está cada cosa

| Ruta | Para qué |
|---|---|
| `routes/api.php` | Rutas de la API (todas con prefijo `/api/v1`). |
| `routes/web.php` | Rutas de la web. |
| `app/Http/Controllers/Api/V1/` | Controladores de la API. |
| `app/Http/Controllers/Web/` | Controladores de la web. |
| `app/Http/Requests/` | Validaciones de cada formulario (web y API). |
| `app/Http/Resources/` | Forma del JSON de cada respuesta (según `openapi-v1.yaml`). |
| `app/Servicios/` | Reglas de negocio, compartidas por la web y la API. |
| `app/Soporte/Cantidad.php` | Cuentas exactas con cantidades de stock (en milésimas, sin float). |
| `app/Autorizacion/Permiso.php` | Matriz de permisos: qué roles pueden hacer cada acción. |
| `app/Http/Middleware/ComedorActivo.php` | Exige ser miembro activo del comedor (si no, 404). |
| `app/Notifications/` | Mails: verificar email, recuperar contraseña, cuenta bloqueada, invitación. |
| `database/seeders/` | Roles fijos y datos de demostración. |
| `lang/es/` | Mensajes de validación en español. |
| `public/css/coco.css` | Estilos de la web (CSS a mano, sin compilar). |
| `app/Models/` | Modelos Eloquent (una clase por tabla del DER). |
| `database/migrations/` | Definición de las tablas (el DER hecho código). |
| `database/sql/crear-base-local.sql` | Script para crear la base y el usuario de MySQL en tu PC. |
| `resources/views/` | Vistas Blade (HTML) de la web. |
| `tests/` | Pruebas automáticas (PHPUnit). Usan SQLite en memoria. |
