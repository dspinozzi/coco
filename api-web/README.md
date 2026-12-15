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
php artisan migrate              # crea las tablas en MySQL
php artisan test                 # corre las pruebas automáticas
php artisan serve                # levanta el servidor en http://localhost:8000
```

Comprobaciones:

- <http://localhost:8000> muestra la página de inicio de CoCo.
- <http://localhost:8000/api/v1/estado> devuelve un JSON con `"base_de_datos": "ok"`.

## Dónde está cada cosa

| Ruta | Para qué |
|---|---|
| `routes/api.php` | Rutas de la API (todas con prefijo `/api/v1`). |
| `routes/web.php` | Rutas de la web. |
| `app/Http/Controllers/Api/V1/` | Controladores de la API. |
| `app/Models/` | Modelos Eloquent (una clase por tabla del DER). |
| `database/migrations/` | Definición de las tablas (el DER hecho código). |
| `database/sql/crear-base-local.sql` | Script para crear la base y el usuario de MySQL en tu PC. |
| `resources/views/` | Vistas Blade (HTML) de la web. |
| `tests/` | Pruebas automáticas (PHPUnit). Usan SQLite en memoria. |
