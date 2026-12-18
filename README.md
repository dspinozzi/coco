# CoCo – Comedores Comunitarios

Sistema para gestionar comedores comunitarios pequeños y medianos: stock de
mercadería (con escaneo de código de barras), recetas, programación de menús,
confirmación del cocinero con descuento de stock, alertas, post-its entre
colaboradores y gastos simples mes a mes.

Trabajo Final (Seminario de Sistemas) de la carrera Análisis de Sistemas,
Escuela Da Vinci. Autor: David Spinozzi.

## Cómo está organizado este repositorio

Es un **monorepo**: un solo repositorio con todas las partes del proyecto.
Así el código web, el código mobile y la documentación avanzan juntos y cada
entrega del Seminario corresponde a un único estado del repositorio.

| Carpeta | Qué contiene | Tecnología |
|---|---|---|
| [`api-web/`](api-web/) | API REST (para la app) y aplicación web (administración). Un solo proyecto, para que las reglas de negocio, como el descuento de stock, existan en un único lugar. | PHP 8.4+, Laravel 13, Sanctum, MySQL 8 |
| [`android/`](android/) | App Android para la operación diaria: stock con escaneo, menú de hoy, confirmar, avisos y post-its. | Java, Android Studio |
| [`docs/`](docs/) | Entregables académicos (fuentes en Markdown y planillas), guías y diagramas. | Markdown, CSV, draw.io |

```
Celular (app Android) ──HTTP/JSON + token──┐
                                           ├──► Laravel (api-web) ──► MySQL
Navegador (web Blade) ──HTTP + sesión──────┘          │
                                                      └──► Open Food Facts (códigos de barras)
```

## Primeros pasos

1. Instalar las herramientas: [guía de instalación en Windows 11](docs/guias/instalacion-windows.md).
2. Levantar la API y la web: [api-web/README.md](api-web/README.md).
3. Crear y abrir la app Android: [android/README.md](android/README.md).
4. Forma de trabajo con Git: [docs/guias/flujo-de-trabajo-git.md](docs/guias/flujo-de-trabajo-git.md).

## Estado

Etapa 0 del plan de trabajo (puesta a punto y realineación). Ver
[docs/README.md](docs/README.md) para el mapa de entregables.
