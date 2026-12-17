# Especificaciones de seguridad – v1.0 (borrador)

Proyecto CoCo – Etapa 2 – 15/12/2026 – Estado: **borrador para revisar con David**

Entregable "Especificaciones de seguridad". En MyCoHelp la seguridad aparece
repartida entre los RNF (capítulo 5) y la arquitectura (capítulo 7). Acá se
reúne en un solo lugar y cada medida tiene un ID **SEG-xx** que se puede
rastrear hasta el RNF que cumple y el caso de prueba que la verifica.

## 1. Qué se protege y de quién

### Activos

| Activo | Por qué importa |
|---|---|
| Datos personales de colaboradores (nombre, email, celular) | Están protegidos por la **Ley 25.326** de Protección de Datos Personales (Argentina) |
| Contraseñas y tokens de acceso | Con ellos alguien se hace pasar por otra persona |
| Stock y consumos | Son el registro de la mercadería donada o comprada; un error o una manipulación afecta la comida de la gente |
| Gastos y donaciones | Información económica del comedor, visible solo para Administrador y Gastos |
| Separación entre comedores | Un comedor no debe ver nada de otro (son privados, decisión de David) |

### Amenazas consideradas (modelo simple)

| # | Amenaza | Ejemplo en CoCo | Medidas |
|---|---|---|---|
| T1 | Alguien adivina o roba una contraseña | Prueba contraseñas comunes contra el login | SEG-01, SEG-02, SEG-03, SEG-05 |
| T2 | Un miembro hace algo que su rol no permite | Un cocinero llama a la API para cambiar roles | SEG-07 |
| T3 | Un usuario accede a otro comedor cambiando el número en la URL | `/comedores/8/gastos` siendo miembro solo del 7 | SEG-06 |
| T4 | Se roba el token de la app | Celular perdido o robado | SEG-04, SEG-27, SEG-31 |
| T5 | Inyección de código (SQL, HTML/JS) | Un nombre de producto con `<script>` | SEG-09, SEG-10, SEG-12 |
| T6 | Un sitio externo hace actuar al usuario sin que lo sepa (CSRF) | Un link que envía un formulario de la web de CoCo | SEG-11 |
| T7 | Se adivinan códigos de invitación | Probar códigos al azar para entrar a un comedor | SEG-08 |
| T8 | Se filtran claves del servidor | `.env` subido a GitHub | SEG-16, SEG-17 |
| T9 | Se pierde o corrompe información de stock | Doble confirmación, borrado accidental | SEG-19, SEG-20, SEG-22 |
| T10 | Se escucha el tráfico | Wi-Fi pública | SEG-14, SEG-15 |

## 2. Medidas

### Autenticación

| ID | Medida | Cómo se implementa | RNF | Prueba |
|---|---|---|---|---|
| SEG-01 | **Contraseñas robustas**: 8 caracteres o más con mayúscula, minúscula, número y símbolo. Además se rechazan contraseñas que aparecen en filtraciones conocidas | Regla `Password::min(8)->mixedCase()->numbers()->symbols()->uncompromised()` de Laravel (la verificación de filtraciones usa la técnica *k-anonymity* de Have I Been Pwned: solo se envían los 5 primeros caracteres del hash, nunca la contraseña) | RNF-03 | CP-ACC-03 |
| SEG-02 | **Hash bcrypt** de las contraseñas, nunca texto plano ni cifrado reversible | Cast `hashed` en el modelo `Usuario` (Laravel usa bcrypt por defecto) | RNF-04 | CP-ACC-04 |
| SEG-03 | **Bloqueo de la cuenta**: al quinto intento de ingreso fallido seguido, la cuenta se bloquea (incluida la del Administrador) y se envía un mail con un link firmado para desbloquearla (decisión de David, 15/12). Además, un límite de 10 intentos por minuto por IP frena a quien prueba muchas cuentas. Riesgo aceptado: alguien podría bloquear la cuenta de otro a propósito; se mitiga porque el desbloqueo por mail es inmediato | Columnas `usuarios.intentos_fallidos` y `bloqueado_at`, respuesta 423, URL firmada de 60 minutos y `RateLimiter` por IP en el login web y en `POST /api/v1/sesiones` | RNF-06 | CP-ACC-06 |
| SEG-04 | **Tokens de la app** de Sanctum: uno por celular, con nombre del dispositivo, vencen a los **7 días sin uso** (decisión de David, 15/12: si no se abre la app en una semana, pide email y contraseña de nuevo; no se pierden roles ni datos) y se revocan al cerrar sesión o al cambiar la contraseña | `createToken('Android de Ana')`, `expiration` en `config/sanctum.php`, `tokens()->delete()` al cambiar la contraseña | RNF-05 | CP-ACC-07, CP-ACC-08 |
| SEG-05 | **Email verificado** antes del primer ingreso; links de verificación y recuperación firmados y con vencimiento de 60 minutos | `MustVerifyEmail` y URLs firmadas de Laravel | RF-01, RF-03 | CP-ACC-02 |

Las respuestas de login y recuperación **no revelan si un email existe**
("Email o contraseña incorrectos"; "Si el email está registrado, te mandamos
un link"), para que no se pueda armar una lista de usuarios.

### Autorización

| ID | Medida | Cómo se implementa | RNF | Prueba |
|---|---|---|---|---|
| SEG-06 | **Aislamiento por comedor**: toda ruta lleva el comedor (`/comedores/{comedor}/…`) y un middleware verifica la membresía activa. Si no es miembro, responde **404** (no 403), para no confirmar que ese comedor existe. Además, cada consulta filtra por `comedor_id` | Middleware `ComedorActivo` + *route model binding* con scope por comedor | RNF-02 | CP-SEG-01 (una prueba automática por endpoint) |
| SEG-07 | **Permisos por rol** según la matriz de [06-casos-de-uso.md](06-casos-de-uso.md); el servidor decide siempre, la app solo esconde botones. Sin permiso → **403** | Policies de Laravel (`MenuProgramadoPolicy::confirmar`, etc.) | RNF-01 | CP-SEG-02 |
| SEG-08 | **Códigos de invitación** de 8 caracteres de un alfabeto de 32 símbolos (A-Z y 2-9 sin O, I, 0 ni 1: 32⁸ ≈ 1,1 × 10¹² combinaciones), un solo uso, vencen a las 24 horas; máximo 5 intentos fallidos por minuto | `random_int` (generador criptográfico) + `RateLimiter` | RN-15 | CP-COM-05 |

> ¿Por qué el aislamiento se prueba "por endpoint"? Porque es el error de
> seguridad más común en aplicaciones como esta (OWASP lo pone primero:
> *A01 Broken Access Control*). Basta con olvidar el filtro en una sola
> consulta para que un comedor vea los datos de otro.

### Datos de entrada y salida

| ID | Medida | Cómo se implementa | Prueba |
|---|---|---|---|
| SEG-09 | **Inyección SQL**: nunca se arma SQL concatenando texto del usuario | Eloquent y el *query builder* usan consultas parametrizadas. Prohibido `DB::raw()` con datos del usuario (se revisa en cada PR) | CP-SEG-03 |
| SEG-10 | **XSS** (código JavaScript inyectado): todo lo que se muestra se escapa | Blade escapa con `{{ }}`; no se usa `{!! !!}` con datos del usuario. La app Android muestra texto en `TextView` (no interpreta HTML) | CP-SEG-04 |
| SEG-11 | **CSRF** en la web | Token CSRF de Laravel en todos los formularios (`@csrf`); la API no usa cookies, usa token Bearer, así que no es vulnerable a CSRF | CP-SEG-05 |
| SEG-12 | **Validación de todo dato de entrada** en el servidor (tipos, rangos, largo, pertenencia al comedor) y protección contra *mass assignment* | Form Requests + `$fillable` en cada modelo | CP-varios (E de cada CU) |
| SEG-13 | **Archivos subidos** (fotos de comprobantes): solo JPG, PNG o WebP de hasta 5 MB, guardados fuera de la carpeta pública con nombre aleatorio, y servidos solo a ADMIN y GASTOS del comedor | Regla `image|mimes:jpg,png,webp|max:5120`, disco `local` (`storage/app/private`) | CP-GAS-04 |

### Comunicaciones y configuración

| ID | Medida | Detalle | RNF |
|---|---|---|---|
| SEG-14 | **HTTPS** en producción, con certificado de Let's Encrypt y redirección de HTTP a HTTPS. La app release solo acepta HTTPS | `network_security_config.xml` en Android | RNF-07 |
| SEG-15 | **Excepción de la demo**: en la demo local (PC + celular en la misma red Wi-Fi) se usa HTTP. Se habilita solo en la versión *debug* de la app y solo para direcciones de red privada. Riesgo aceptado: la red es la de la casa de David y los datos son de prueba | Ver [arquitectura](07-arquitectura.md#demo-decisión-de-david-su-pc-y-su-celular) | RNF-07 |
| SEG-16 | **Secretos fuera del repositorio**: `APP_KEY`, contraseña de la base, SMTP y claves de Google/Firebase solo en `.env`, que está en `.gitignore`. El repositorio tiene `.env.example` sin valores reales | Revisión en cada PR; GitHub *secret scanning* activado | RNF-08 |
| SEG-17 | **Modo depuración apagado** fuera de la PC de desarrollo: `APP_DEBUG=false`. Con `true`, Laravel muestra el código y la configuración en los errores | `.env` de la demo y de producción | RNF-08 |
| SEG-18 | **Dependencias al día**: `composer audit` y las alertas de Dependabot de GitHub antes de cada entrega | CI | – |

> Pendiente de la Etapa 0: la contraseña del usuario `coco` de MySQL quedó
> en el historial público del repositorio. Hay que cambiarla en la base
> local (no hace falta reescribir el historial: esa contraseña deja de
> servir).

### Integridad y auditoría

| ID | Medida | Detalle | RNF |
|---|---|---|---|
| SEG-19 | **Stock íntegro**: transacción única, bloqueo de filas, clave de idempotencia y restricciones en la base | Ver [DER, "Qué garantiza la base y qué el backend"](07-der.md#qué-garantiza-la-base-y-qué-el-backend) | RNF-09 |
| SEG-20 | **Auditoría**: cada movimiento de stock, confirmación, cambio de menú, borrado de programación, cambio de roles y gasto guarda quién y cuándo. Los movimientos no se editan ni se borran | Columnas `*_por` y `*_at` del DER | RNF-10 |
| SEG-21 | **Bitácora técnica** (logs): inicios de sesión fallidos, 403, 429 y errores 500, sin registrar contraseñas ni tokens | Canal `daily` de Laravel, 14 días | – |
| SEG-22 | **Copias de seguridad** diarias de la base (producción) y antes de cada demo (exportación desde phpMyAdmin o `mysqldump`) | Manual de instalación | – |

### Datos personales (Ley 25.326)

| ID | Medida |
|---|---|
| SEG-23 | **Mínimo necesario**: CoCo solo pide nombre, apellido, email y, opcionalmente, celular. No pide DNI, fecha de nacimiento (el prototipo de 2024 la pedía y se quita) ni datos de las personas que comen en el comedor |
| SEG-24 | **Finalidad informada**: el registro muestra para qué se usan los datos y un link a la política de privacidad |
| SEG-25 | **Visibilidad acotada**: el celular de un colaborador solo lo ve el Administrador de su comedor |
| SEG-26 | **Baja**: una persona puede pedir la baja de su cuenta. Se desactiva y se reemplazan nombre, email y celular por un texto anónimo; los registros históricos (movimientos, consumos) quedan con "Usuario dado de baja" |

## 3. Seguridad de la app Android

| ID | Medida |
|---|---|
| SEG-27 | El token se guarda **cifrado con una clave del Android Keystore** (la clave nunca sale del chip de seguridad del teléfono). No se guarda la contraseña |
| SEG-28 | Las preferencias de la app (`coco.xml`, con el token) se excluyen de las copias de seguridad de Google y del pasaje a otro celular (`backup_rules.xml` y `data_extraction_rules.xml`) |
| SEG-29 | La app **no pide permiso de cámara**: el escaneo usa el lector de códigos de Google Play Services (Google code scanner), que abre su propia pantalla y solo devuelve el número leído. Si el lector no está disponible, el producto se carga a mano |
| SEG-29b | Desde Android 17 la app declara y pide `ACCESS_LOCAL_NETWORK` para hablar con el servidor de la demo en la red local; con un servidor en internet no se necesita |
| SEG-30 | La app no guarda reglas de negocio ni permisos: si alguien la modifica, el servidor igual rechaza lo que su rol no permite |
| SEG-31 | Ante un **401** (token vencido o revocado) la app borra la sesión y vuelve al login |

## 3b. Ingreso con Google y notificaciones push (Etapa 7, CU-31 y CU-32)

| ID | Medida |
|---|---|
| SEG-32 | **El servidor verifica el ID token de Google**; la app y la web solo lo pasan. Se controla la firma con las claves públicas de Google (en caché una hora), el vencimiento, el emisor (`accounts.google.com`), que `aud` sea el client ID de CoCo (un token emitido para otra aplicación no sirve) y que Google marque el email como verificado. Si algo falla: 401 "No pudimos verificar tu cuenta de Google", sin crear nada. El bloqueo por intentos (SEG-03) y la baja (SEG-26) también impiden entrar con Google. CoCo nunca ve la contraseña de Google. Prueba: CP-ACC-09 |
| SEG-33 | **Push solo a sesiones vivas.** Cada celular queda atado al token de la app que lo registró: al cerrar sesión, cambiar la contraseña o vencer la sesión (SEG-04) deja de recibir avisos. Si otra persona entra en el mismo celular, el celular pasa a ser de ella. El mensaje lleva solo título, texto y comedor del aviso. La cuenta de servicio de Firebase (clave privada) está en `storage/app/firebase/`, que git ignora (SEG-16); el `google-services.json` no es secreto y la app lo recibe de `GET /estado`. Prueba: CP-NOT-04 |

## 4. Correspondencia con OWASP Top 10 (2025)

| Categoría OWASP | Medidas de CoCo |
|---|---|
| A01 Broken Access Control | SEG-06, SEG-07, SEG-08, SEG-25 |
| A02 Security Misconfiguration | SEG-16, SEG-17, SEG-14 |
| A03 Software Supply Chain Failures | SEG-18 (`composer.lock`, Dependabot) |
| A04 Cryptographic Failures | SEG-02, SEG-14, SEG-27 |
| A05 Injection | SEG-09, SEG-10, SEG-12 |
| A06 Insecure Design | Modelo de amenazas (sección 1), reglas RN en el servidor, SEG-19 |
| A07 Authentication Failures | SEG-01, SEG-03, SEG-04, SEG-05, SEG-32 |
| A08 Software or Data Integrity Failures | SEG-19, SEG-20 |
| A09 Security Logging and Alerting Failures | SEG-21 |
| A10 Mishandling of Exceptional Conditions | Errores con formato único y sin detalles internos ([interfaces](07-interfaces.md#errores)); los avisos fallidos no rompen la confirmación (CU-05 E1) |

## 5. Cómo se verifica

Cada SEG tiene casos de prueba en [09-casos-de-prueba.md](09-casos-de-prueba.md)
(prefijo **CP-SEG** y los de acceso **CP-ACC**). Los de autorización se
automatizan con PHPUnit en la Etapa 3: por cada endpoint se prueba un usuario
de otro comedor (espera 404) y un rol sin permiso (espera 403).
