# Requerimientos no funcionales – v2.0 (borrador)

Proyecto CoCo – Etapa 0 – 15/12/2026 – Estado: **borrador para revisar con David**

## Qué cambió respecto de la v1.0

- IDs `RNF-xx` y columna **Tipo** completa (en la v1.0 solo la tenían RNF8 y RNF9).
- Los RNF vagos ("interfaces amigables") se reescriben con un criterio que se
  pueda **probar**: cada RNF tiene una columna *Cómo se verifica*, que después
  alimenta los casos de prueba.
- Se agregan RNF de seguridad, en la línea de MyCoHelp (tokens, límite de
  intentos, HTTPS, configuración por entorno, auditoría), y de integridad del stock.
- RNF9 decía "almacenar la clave cifrada". Técnicamente se guarda un **hash**
  (bcrypt), que no se puede descifrar: es más seguro que cifrar.

| ID | Tipo | Requerimiento | Cómo se verifica | Plataforma | Origen v1 |
|---|---|---|---|---|---|
| RNF-01 | Seguridad | Solo el administrador de un comedor puede cambiar los roles y accesos de ese comedor. | Prueba: un usuario sin rol Administrador recibe 403 al intentar cambiar roles. | W+M | RNF1 |
| RNF-02 | Seguridad | Ningún usuario puede ver ni modificar datos de un comedor del que no es miembro. | Prueba automática por cada endpoint con un usuario de otro comedor (respuesta 403 o 404). | W+M | Nuevo |
| RNF-03 | Seguridad | Contraseñas de 8 caracteres o más, con mayúsculas, minúsculas, números y caracteres especiales. | Prueba de registro con contraseñas inválidas. | W+M | RNF8 |
| RNF-04 | Seguridad | Las contraseñas se guardan con hash bcrypt; nunca en texto plano. | Revisión de la tabla `usuarios` y prueba automática. | W+M | RNF9 |
| RNF-05 | Seguridad | La app se autentica con tokens Bearer (Laravel Sanctum) que se revocan al cerrar sesión. | Prueba: después del logout el token responde 401. | M | Nuevo |
| RNF-06 | Seguridad | Después de 5 intentos de login fallidos en un minuto, se bloquea el intento por un tiempo. | Prueba automática de límite de intentos (respuesta 429). | W+M | Nuevo |
| RNF-07 | Seguridad | El servidor publicado usa HTTPS. | Revisión del certificado en el servidor de demo. | W+M | Nuevo |
| RNF-08 | Seguridad | Contraseñas y claves se configuran por entorno (archivo `.env`) y nunca se suben al repositorio. | Revisión del repositorio y de `.gitignore`. | W | Nuevo |
| RNF-09 | Integridad | El descuento de stock al confirmar un menú se hace en una sola transacción y no se puede aplicar dos veces sobre el mismo menú. | Prueba: confirmar dos veces el mismo menú descuenta una sola vez. | W+M | Nuevo |
| RNF-10 | Auditoría | Cada movimiento de stock y cada confirmación guardan quién y cuándo los hizo. Los borrados de programación son lógicos. | Revisión de las tablas `movimientos_stock` y `consumos`. | W+M | Nuevo |
| RNF-11 | Usabilidad | Mensajes de error claros, en español y orientados a la persona usuaria (sin códigos técnicos). | Revisión de pantallas en los casos de prueba de error. | W+M | RNF2 |
| RNF-12 | Usabilidad | La web es *responsive*: se usa sin desplazamiento horizontal en pantallas de 360 px de ancho o más. | Prueba en el navegador con vista de celular, tablet y PC. | W | RNF3 |
| RNF-13 | Usabilidad | Pantallas simples para usuarios con poca formación: textos cortos, botones grandes y las tareas diarias (ver menú de hoy, confirmar, cargar stock) en 3 toques o menos desde el inicio. | Recorrido de las tareas diarias contando toques. | M | RNF4 |
| RNF-14 | Usabilidad | Una persona nueva aprende las tareas de su rol en menos de 4 horas. | Prueba con una persona usuaria real o simulada durante la demo. | W+M | RNF7 |
| RNF-15 | Rendimiento | Cada operación responde en menos de 5 segundos con conexión normal. | Medición de tiempos durante las pruebas. | W+M | RNF5 |
| RNF-16 | Rendimiento | El sistema opera correctamente con 50 usuarios simultáneos. | Prueba de carga simple sobre la API. | W+M | RNF6 |
| RNF-17 | Portabilidad | La app funciona en Android 8.0 (API 26) o superior. | Prueba en emulador API 26 y en el celular de David. | M | Nuevo |
| RNF-18 | Portabilidad | La web funciona en las versiones actuales de Chrome, Edge y Firefox. | Prueba manual en los tres navegadores. | W | Nuevo |
| RNF-19 | Localización | Idioma español (Argentina), zona horaria America/Argentina/Buenos_Aires, fechas dd/mm/aaaa y montos en pesos (ARS). | Revisión de pantallas y prueba del "menú de hoy" cerca de medianoche. | W+M | Nuevo |
| RNF-20 | Disponibilidad | La app requiere internet. Sin conexión, muestra un mensaje claro y no pierde lo que la persona estaba cargando. | Prueba con el modo avión activado. | M | Nuevo |
| RNF-21 | Interoperabilidad | La API es REST, responde JSON y está versionada (`/api/v1`). | Revisión del contrato OpenAPI. | W+M | Propuesta |
| RNF-22 | Interoperabilidad | Las consultas a Open Food Facts se hacen solo desde el servidor, respetando su límite de uso, con un User-Agent identificado y guardando los resultados (caché). Se cita la licencia ODbL. | Revisión del código y prueba con un código ya consultado. | W | Nuevo |
| RNF-23 | Mantenibilidad | El código está comentado en español y cada etapa deja pruebas automáticas que pasan. | `php artisan test` sin fallas antes de cada entrega. | W+M | Nuevo |

## Pendiente de validar con David

- RNF-06: ¿5 intentos por minuto le parece razonable? (MyCoHelp bloqueaba tras 3).
- RNF-13: el criterio de "3 toques" es una propuesta para hacer medible el RNF4.
- RNF-16: con la demo local en la PC de David, la prueba de carga se hace con
  una herramienta simple; no hay servidor de producción.
