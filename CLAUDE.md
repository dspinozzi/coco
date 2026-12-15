# Convenciones del proyecto CoCo

Instrucciones para cualquier persona o asistente que trabaje en este repositorio.

- **Idioma:** código, comentarios, nombres de tablas y documentación en español
  (salvo palabras reservadas y convenciones de Laravel/Android como `id`,
  `created_at`, `Controller`).
- **Comentarios didácticos:** es un trabajo académico. Cada archivo y cada
  función explican *qué* hacen y *por qué* se tomó esa decisión.
- **Estructura:** monorepo con `api-web/` (Laravel 13 + Sanctum + MySQL 8),
  `android/` (Java) y `docs/` (entregables).
- **API:** siempre bajo `/api/v1`, respuestas JSON, autenticación Bearer
  (Sanctum). Las reglas de negocio viven solo en Laravel; la app Android no
  calcula stock.
- **Fuentes de verdad del diseño:** DER v1, especificación de CU y plan por
  etapas (enlaces en `docs/README.md`).
- **Pruebas:** `php artisan test` debe pasar antes de cada commit.
- **Zona horaria:** America/Argentina/Buenos_Aires (el "menú de hoy" depende de ella).
