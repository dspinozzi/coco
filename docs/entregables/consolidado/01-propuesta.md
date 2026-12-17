# Propuesta

> Capítulo 1 del documento consolidado. Resume la propuesta oficial (PL04,
> v1.0 de 2021) con los cambios de la v2.0 que se listan en
> `01-propuesta-cambios.md`. Las partes marcadas **[Completar]** las escribe
> David con datos propios: no se inventan cifras ni investigación de mercado.

## 1.1 Introducción

Los comedores comunitarios dan de comer todos los días a muchas personas con
recursos escasos y casi siempre con trabajo voluntario. La mercadería llega de
compras sueltas y de donaciones, el menú se decide sobre la marcha y el
control de lo que hay en la alacena se lleva en un cuaderno o de memoria.
Así es difícil saber qué falta antes de que falte, aprovechar lo que está por
vencer o rendir cuentas de lo que se gastó.

**CoCo – Comedores Comunitarios** es un sistema web y una app para el celular
que ordenan ese trabajo: el stock, las recetas, el menú de cada día, la
cocina y los gastos, en un solo lugar y pensado para personas con poca
experiencia en el uso de sistemas.

## 1.2 Objetivo

Brindar a los comedores comunitarios pequeños y medianos una herramienta
gratuita y simple para:

- Llevar el stock de mercadería, cargándola con el código de barras.
- Armar recetas y programar el menú de la semana o del mes.
- Que quien cocina avise lo que cocinó y el stock se descuente solo.
- Recibir avisos de stock bajo, mercadería por vencer y menús sin confirmar.
- Comunicarse dentro del equipo (avisos y post-its).
- Registrar los gastos y las donaciones en dinero, y verlos mes a mes.

## 1.3 Equipo

**David Spinozzi**, analista funcional y desarrollador (único integrante).
Análisis, diseño, desarrollo web y mobile, pruebas y documentación.
**[Completar]** años de experiencia y formación.

## 1.4 Alcance

| Módulo | Web (administración) | App Android (operación diaria) |
|---|---|---|
| Acceso y comedores | Registro, ingreso (también con Google), varios comedores por administrador, invitación por código, roles por persona | Ingreso, elegir comedor |
| Stock | Productos, ingresos, mermas y ajustes, historial, reporte y Excel | Ver stock, escanear y cargar ingresos |
| Recetas y menú | Recetas, programación por rango y días de la semana, calendario, quitar de varios días | Ver la semana |
| Cocina | Menú de hoy, confirmar lo cocinado, cambio de receta, no realizado | Menú de hoy y confirmar lo cocinado |
| Avisos | Campana, avisos manuales, centro de avisos del administrador | Avisos y notificaciones push |
| Post-its | Tablero de notas del equipo | Pegar y ver notas |
| Gastos | Gastos y donaciones en dinero, resumen mensual, Excel | Cargar un gasto con foto del ticket |

**Roles fijos y combinables por comedor:** Administrador, Planificador,
Cocinero, Stock, Gastos y Solo lectura.

**Fuera de alcance:** geolocalización de comedores, app para iPhone (se usa la
web desde el navegador), lotes de mercadería, conversión entre unidades,
precios por producto y publicación en Google Play.

## 1.5 Tecnología

| Parte | Tecnología |
|---|---|
| Servidor (API REST y web) | PHP 8.3+, Laravel 13, Laravel Sanctum (tokens), Blade |
| Base de datos | MySQL 8 / MariaDB |
| App | Android nativo en Java (Retrofit, Google code scanner de ML Kit) |
| Servicios externos | Open Food Facts (datos de productos por código de barras), Google Identity (ingreso con Google), Firebase Cloud Messaging (push) |
| Herramientas | Git y GitHub (con integración continua), Android Studio, Pandoc, Mermaid |

El detalle está en el capítulo 7 (Arquitectura y diseño).

## 1.6 Propuesta de negocio

CoCo se ofrece **gratis** a los comedores. **[Completar]** modelo de
sostenimiento (por ejemplo, alojamiento donado por una organización,
padrinazgo de empresas o convenio con un municipio).

## 1.7 Necesidades y beneficios

| Necesidad del comedor | Cómo la resuelve CoCo |
|---|---|
| Saber qué hay y qué falta | Stock al día, que se descuenta solo al cocinar, con aviso de stock bajo |
| No tirar comida | Aviso de mercadería por vencer |
| Planificar con lo que hay | Recetas y calendario de menús, con la mercadería necesaria |
| Repartir tareas | Roles por persona; cada una ve solo lo suyo |
| Rendir cuentas | Gastos y donaciones por mes, con foto del ticket y Excel |
| Personas con poca práctica en sistemas | Pantallas simples, pocas opciones, escaneo en lugar de tipear |

## 1.8 Investigación de mercado

Alternativas relevadas en la presentación del proyecto: Too Good To Go,
Plato Lleno, Banco de Alimentos y Nilus. Atacan el desperdicio o la
distribución de alimentos, pero ninguna ordena el trabajo interno de un
comedor (stock, menú y cocina). **[Completar]** comparación y fuentes.
