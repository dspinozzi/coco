# Propuesta – cambios para la v2.0

La propuesta oficial es el Google Doc "PL04 – Propuesta de Proyecto CoCo"
(v1.0, 2021) compartido por la docente. No se edita desde acá: esta lista dice
qué cambiar en ese documento (o en una copia v2.0).

## Cambios

| Sección | Dice hoy | Debe decir (v2.0) | Motivo |
|---|---|---|---|
| Tecnología – Mobile | Android/Java y JQuery Mobile | App Android nativa en Java (sin JQuery Mobile). | Decisión del 15/12: acceso a la cámara y al escaneo nativo (ML Kit). |
| Tecnología – Backend | PHP + "Larevel" | PHP 8.3+ con Laravel 13 (API REST + web en un mismo proyecto). | Corrección del nombre y versión actual. |
| Tecnología – Autenticación | API REST por token (OAuth 2.0) | Tokens con Laravel Sanctum. OAuth 2.0 se usa en el login con Google (Google es el servidor OAuth), como mejora final. | Evita montar un servidor OAuth propio sin beneficio. |
| Tecnología – APIs externas | Login social y API de código de barras "tentativos" | Open Food Facts para el código de barras (confirmado). Login con Google como mejora final. | Alcance confirmado. |
| Alcance | Un comedor, menús con ingredientes | Multi-comedor (un administrador con varios comedores; colaboradores con roles distintos por comedor); recetas separadas de la programación; turnos por comedor; gastos y donaciones simples mes a mes; tablero de post-its. | Decisiones del 15/12. |
| Alcance – Roles | Administrador, cocinero, manejo de stock, manejo de menú | Seis roles fijos y combinables: Administrador, Planificador, Cocinero, Stock, Gastos y Solo lectura. | Decisión del 15/12. |
| Descripción del equipo | Incompleta (lo pidió la docente) | Completar con la plantilla de abajo. | Comentario de la docente en la v1.0. |
| Geolocalización (sugerencia docente) | – | Fuera de alcance: la app es para colaboradores, no para quienes asisten al comedor. | Respuesta ya dada por David. |

## Plantilla: Descripción del equipo

> **David Spinozzi** – Analista funcional y desarrollador (único integrante).
> Analista funcional con experiencia en procesos de stock, movimientos de
> mercadería y logística: [años de experiencia, completar].
> Conocimientos técnicos: SQL (avanzado), PHP (intermedio), Java (básico, de
> la facultad), Visual Studio y depuración de código. En este proyecto
> incorpora Laravel, Android nativo (Android Studio) y MySQL/MariaDB.
> Rol en el proyecto: análisis, diseño, desarrollo web y mobile, pruebas y
> documentación.
