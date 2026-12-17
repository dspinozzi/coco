# Casos de prueba – v2.0 (diseño)

> **Etapa 2** del plan de trabajo. Diseño de los casos de prueba de la
> versión 2.0, a partir de los casos de uso, las reglas de negocio (RN) y las
> medidas de seguridad (SEG). Se **ejecutan** en la etapa en la que se programa
> cada módulo (columna *Etapa*), y ahí se completan *Pasó* y *Resultado
> obtenido*. El resultado de la ejecución está en
> [09-resultado-pruebas.md](09-resultado-pruebas.md).
>
> Planilla de ejecución (una fila por paso, para abrir en Excel):
> [09-casos-de-prueba.csv](09-casos-de-prueba.csv). Todos los datos son
> ficticios.
>
> Este archivo y la planilla se generan con
> [anexos/generar-casos-de-prueba.py](anexos/generar-casos-de-prueba.py)
> (`python generar-casos-de-prueba.py ../09-casos-de-prueba`): para agregar o
> corregir un caso se edita el script, así los dos quedan iguales. Al ejecutar
> una etapa se guarda una copia de la planilla con los resultados (por ejemplo
> `ejecuciones/etapa-3.csv`), que es la evidencia del capítulo 9.

## Cambios respecto de la versión 1.0

| # | Cambio | Motivo |
|---|---|---|
| 1 | IDs por módulo (`CP-ACC-01`, `CP-COC-02`…) en lugar de numeración corrida | Se pueden agregar casos sin renumerar y la trazabilidad dice a qué módulo pertenece cada uno |
| 2 | Columnas *CU*, *Reglas*, *Tipo* y *Etapa* | Trazabilidad con casos de uso, RN y SEG; saber cuáles se automatizan y cuándo se ejecutan |
| 3 | Casos nuevos de multicomedor, flujo crítico, gastos y seguridad | Alcance de la v2.0 (decisiones del 15/12/2026) |
| 4 | Se mantienen las columnas de MyCoHelp: Nº, Paso, Dato, Resultado esperado, Pasó, Resultado obtenido | Formato validado por el profesor |

## 1. Estrategia

| Nivel | Qué se prueba | Herramienta | Cuándo |
|---|---|---|---|
| **Automáticas de la API** | Reglas de negocio, permisos (404/403), validaciones, idempotencia, transacciones | PHPUnit con `RefreshDatabase` y fábricas (`php artisan test`); `Http::fake` para Open Food Facts; `Mail::fake` y `Notification::fake` para avisos | En cada commit (convención del repositorio) y en GitHub Actions |
| **Manuales en la web y el celular** | Recorridos de pantalla, cámara, mails, archivos exportados | Navegador y el celular de David, con la base de demostración (`php artisan db:seed`) | Al cerrar cada etapa |
| **Aceptación** | El flujo crítico de punta a punta con alguien de un comedor | Guion de CP-COC-01 a CP-COC-07 | Etapa 7 |

**Tipo** de cada caso: *Automática (PHPUnit)*, *Manual*, o *Automática +
manual en el celular* (la regla se prueba con PHPUnit y la pantalla a mano).

**Datos de prueba** (ficticios, los carga el *seeder* de demostración):
comedor "Rayito de Sol" (Moreno) y "Comedor San Cayetano"; Ana Gómez
(propietaria, ADMIN y COCINA), Carlos Ruiz (STOCK y PLANIFICADOR), Marta Sosa
y Lucía Pérez (COCINA), Jorge Paz (GASTOS, o LECTURA según el caso);
productos Lentejas, Cebolla, Zanahoria, Puré de tomate, Leche entera, Arroz y
Fideos; receta "Guiso de lentejas" que rinde 80 porciones. Las fechas suponen
que "hoy" es el martes 16/03/2027 (en PHPUnit se fija con `travelTo`).

## 2. Catálogo

| ID | Caso | CU | Reglas / medidas | Tipo | Etapa |
|---|---|---|---|---|---|
| CP-ACC-01 | Registro correcto | CU-09 | RF-01, RN-14 | Manual | 3 |
| CP-ACC-02 | No se ingresa sin verificar el email; link vencido | CU-09, CU-10 | SEG-05 | Automática (PHPUnit) | 3 |
| CP-ACC-03 | Contraseña débil o filtrada rechazada | CU-09 | SEG-01, RN-14, RNF-03 | Automática (PHPUnit) | 3 |
| CP-ACC-04 | La contraseña se guarda solo como hash | CU-09 | SEG-02, RNF-04 | Automática (PHPUnit) | 3 |
| CP-ACC-05 | Recuperar contraseña | CU-11 | RF-03, SEG-05 | Manual | 3 |
| CP-ACC-06 | Bloqueo de la cuenta a los 5 intentos y desbloqueo por mail | CU-10 E3 | SEG-03, RNF-06 | Automática (PHPUnit) | 3 |
| CP-ACC-07 | Token de la app: ingreso, uso y cierre de sesión | CU-10 | SEG-04, SEG-31, RF-02 | Automática + manual en el celular | 3 |
| CP-ACC-08 | Vencimiento y revocación de tokens | CU-10, CU-25 | SEG-04 | Automática (PHPUnit) | 3 |
| CP-ACC-09 | Ingresar con Google | CU-31 | RF-32, SEG-32 | Automática + manual en el celular | 7 |
| CP-COM-01 | Crear comedor con sus datos iniciales | CU-12 | RF-04, RN-11, RN-17 | Automática (PHPUnit) | 3 |
| CP-COM-02 | Nombre de comedor repetido del mismo dueño | CU-12 | CU-12 E2 | Automática (PHPUnit) | 3 |
| CP-COM-03 | Elegir comedor con roles distintos | CU-13 | RF-05, RF-09 | Manual | 3 |
| CP-COM-04 | Invitar y unirse con código | CU-14, CU-15 | RF-06, RF-07, RN-15 | Manual | 3 |
| CP-COM-05 | Código de invitación inválido, usado, vencido o forzado | CU-15 | SEG-08, RN-15 | Automática (PHPUnit) | 3 |
| CP-COM-06 | Asignar y quitar roles; protección del propietario | CU-16 | RF-08, RN-16 | Automática (PHPUnit) | 3 |
| CP-COM-07 | Configurar turnos y aviso de vencimiento | CU-17 | RF-10, RN-10, RN-11 | Manual | 3 |
| CP-STK-01 | Alta manual de producto | CU-18 | RF-11 | Manual | 3 |
| CP-STK-02 | Escanear un producto que ya existe | CU-19 | RF-12 | Manual | 4 |
| CP-STK-03 | Escanear un producto nuevo (Open Food Facts) | CU-19 | RF-12, I-2 | Automática + manual en el celular | 4 |
| CP-STK-04 | Open Food Facts no responde o no conoce el código | CU-19 | I-2, RNF de disponibilidad | Automática (PHPUnit) | 4 |
| CP-STK-05 | Ingreso con vencimiento: se guarda el más próximo | CU-20 | RN-19, S-19 | Automática (PHPUnit) | 3 |
| CP-STK-06 | La donación de mercadería no aparece en Gastos | CU-20, CU-29 | RF-28, S-21 | Automática (PHPUnit) | 3 |
| CP-STK-07 | Merma y ajuste: observación obligatoria y sin stock negativo | CU-20 | RN-18, CU-20 E1 | Automática (PHPUnit) | 3 |
| CP-STK-08 | Historial con saldo y movimientos inalterables | CU-21 | RN-18 | Automática (PHPUnit) | 3 |
| CP-STK-09 | Alerta de stock bajo: una sola abierta | CU-05 | RN-09, RF-14 | Automática (PHPUnit) | 5 |
| CP-MEN-01 | Crear receta | CU-01 | RF-16, RN-02 | Manual | 5 |
| CP-MEN-02 | Receta inválida | CU-01 | RN-02 | Automática (PHPUnit) | 5 |
| CP-MEN-03 | Programar por rango y días de semana | CU-02 | RF-17, RN-12 | Automática (PHPUnit) | 5 |
| CP-MEN-04 | Día ya ocupado: reemplazar o saltear | CU-02 | RF-17 | Automática (PHPUnit) | 5 |
| CP-MEN-05 | Fechas fuera de rango | CU-02 | RN-12 | Automática (PHPUnit) | 5 |
| CP-MEN-06 | Mercadería estimada contra stock | CU-02 | RF-18, RN-04 | Automática (PHPUnit) | 5 |
| CP-MEN-07 | Quitar un menú de varios días (borrado protegido) | CU-02 FA5 | RF-20, RN-13 | Manual | 5 |
| CP-MEN-08 | Calendario por turno | CU-22 | RF-19 | Manual | 5 |
| CP-COC-01 | Menú de hoy según la hora de Buenos Aires | CU-03 | RF-21, RNF zona horaria | Automática (PHPUnit) | 5 |
| CP-COC-02 | Confirmar menú y descontar stock | CU-04 | RF-23, RN-04, RN-07, RN-18 | Automática (PHPUnit) | 5 |
| CP-COC-03 | Consumo mayor que el stock | CU-04 | S-11, RN-18 | Automática (PHPUnit) | 5 |
| CP-COC-09 | Cantidades reales, "Usé otro" y agregados | CU-04 | RN-20, RN-08 | Automática + manual en el celular | 5 |
| CP-COC-04 | Confirmación repetida (idempotencia) | CU-04 | RN-06, RN-07, SEG-19 | Automática (PHPUnit) | 5 |
| CP-COC-05 | Confirmar es todo o nada | CU-04 | RN-07 | Automática (PHPUnit) | 5 |
| CP-COC-06 | Cambiar la receta del día | CU-04 FA2, CU-06 | RF-22, RN-08 | Automática + manual en el celular | 5 |
| CP-COC-07 | Menú sin confirmar | CU-08, CU-04 FA4/FA5 | RF-24, S-17 | Automática (PHPUnit) | 5 |
| CP-COC-08 | Aviso de productos por vencer y preferencia personal | CU-07, CU-25 | RF-15, RN-10, S-15 | Automática (PHPUnit) | 5 |
| CP-NOT-01 | Aviso manual | CU-24, CU-23 | RF-25, RN-10 | Manual | 6 |
| CP-NOT-02 | Tablero de post-its | CU-26 | RF-26 | Manual | 6 |
| CP-NOT-03 | Mi perfil | CU-25 | RF-34, SEG-26 | Manual | 6 |
| CP-NOT-04 | Notificación push | CU-32 | RF-33, SEG-33 | Automática + manual en el celular | 7 |
| CP-GAS-01 | Cargar gasto | CU-27 | RF-27, RN-17 | Manual | 6 |
| CP-GAS-02 | Donación en dinero separada | CU-27 | RF-28, RN-17 | Automática (PHPUnit) | 6 |
| CP-GAS-03 | Resumen mensual | CU-29 | RF-30 | Manual | 6 |
| CP-GAS-04 | Foto del comprobante: tipo, tamaño y acceso | CU-27 | SEG-13 | Automática (PHPUnit) | 6 |
| CP-GAS-05 | Solo lectura no ve gastos | CU-29 | RF-09 | Automática (PHPUnit) | 6 |
| CP-GAS-06 | Categorías editables | CU-28 | RF-29 | Manual | 6 |
| CP-REP-01 | Reporte de stock en CSV | CU-30 | RF-31, I-3 | Automática (PHPUnit) | 6 |
| CP-REP-02 | Gastos del mes en Excel | CU-29 FA1 | RF-30, I-3 | Automática (PHPUnit) | 6 |
| CP-SEG-01 | Aislamiento entre comedores | Todos | SEG-06, RN-01, RNF-02 | Automática (PHPUnit) | 3 |
| CP-SEG-02 | Permisos por rol | Todos | SEG-07, RF-09 | Automática (PHPUnit) | 3 |
| CP-SEG-03 | Inyección SQL | CU-21, CU-18 | SEG-09 | Automática (PHPUnit) | 3 |
| CP-SEG-04 | XSS (código inyectado) | CU-26, CU-18 | SEG-10 | Automática + manual en el celular | 3 |
| CP-SEG-05 | CSRF en la web | Todos (web) | SEG-11 | Automática (PHPUnit) | 3 |
| CP-SEG-06 | Errores sin detalles internos | Todos | SEG-17, SEG-21, A10 | Automática (PHPUnit) | 3 |

**Total:** 60 casos (44 con prueba automática) y 163 pasos.

## 3. Detalle

### 3.1 Acceso (CP-ACC)

#### CP-ACC-01 Registro correcto

**CU:** CU-09 · **Reglas:** RF-01, RN-14 · **Tipo:** Manual · **Etapa:** 3  
**Precondiciones:** No existe usuario con ese email

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Abrir Registro y completar los datos | Nombre: Lucía · Apellido: Pérez · Email: lucia.perez@ejemplo.com · Contraseña: Comedor#2027 | Se crea la cuenta y muestra "Te enviamos un mail para verificar tu email" | | |
| 2 | Abrir el mail recibido y tocar el link | Link de verificación | Muestra "Email verificado" y lleva a Mis comedores, sin comedores | | |

#### CP-ACC-02 No se ingresa sin verificar el email; link vencido

**CU:** CU-09, CU-10 · **Reglas:** SEG-05 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Cuenta lucia.perez@ejemplo.com sin verificar

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Iniciar sesión con la cuenta sin verificar | lucia.perez@ejemplo.com / Comedor#2027 | Rechaza el ingreso: "Primero verificá tu email" y ofrece reenviar el mail | | |
| 2 | Abrir un link de verificación generado hace 61 minutos | Link vencido | "El link venció"; el email sigue sin verificar | | |
| 3 | Abrir un link con la firma alterada | Último carácter de la firma cambiado | 403 "Link inválido" | | |

#### CP-ACC-03 Contraseña débil o filtrada rechazada

**CU:** CU-09 · **Reglas:** SEG-01, RN-14, RNF-03 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Ninguna

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Registrarse con contraseña corta | abc12 | Error en el campo contraseña: mínimo 8 caracteres | | |
| 2 | Registrarse sin mayúscula ni símbolo | comedor2027 | Error: debe tener mayúscula y símbolo | | |
| 3 | Registrarse con una contraseña conocida en filtraciones | Password1! | Error: "Esta contraseña apareció en una filtración, elegí otra" | | |
| 4 | Registrarse con contraseña válida | Comedor#2027 | Se crea la cuenta | | |

#### CP-ACC-04 La contraseña se guarda solo como hash

**CU:** CU-09 · **Reglas:** SEG-02, RNF-04 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Usuario creado en CP-ACC-01

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Consultar la fila del usuario en la tabla usuarios | SELECT password FROM usuarios WHERE email='lucia.perez@ejemplo.com' | El valor empieza con $2y$ (bcrypt) y no contiene Comedor#2027 | | |

#### CP-ACC-05 Recuperar contraseña

**CU:** CU-11 · **Reglas:** RF-03, SEG-05 · **Tipo:** Manual · **Etapa:** 3  
**Precondiciones:** Usuario verificado ana.gomez@ejemplo.com

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Tocar "Olvidé mi contraseña" e ingresar el email | ana.gomez@ejemplo.com | "Si el email existe, te mandamos un link" (mismo mensaje si no existe) | | |
| 2 | Abrir el link y cargar una contraseña nueva | Cocina#Marzo27 | "Contraseña cambiada"; los tokens de la app de esa persona quedan revocados | | |
| 3 | Ingresar con la contraseña vieja | Contraseña anterior | "Email o contraseña incorrectos" | | |

#### CP-ACC-06 Bloqueo de la cuenta a los 5 intentos y desbloqueo por mail

**CU:** CU-10 E3 · **Reglas:** SEG-03, RNF-06 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Usuario ana.gomez@ejemplo.com (Administradora)

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Ingresar 4 veces con contraseña incorrecta | Contraseña: equivocada1 | Los 4 responden "Email o contraseña incorrectos"; intentos_fallidos = 4 | | |
| 2 | Quinto intento incorrecto | Contraseña: equivocada1 | 423 "Tu cuenta está bloqueada…"; bloqueado_at con fecha y sale el mail "Tu cuenta se bloqueó" | | |
| 3 | Sexto intento, con la contraseña correcta | Cocina#Marzo27 | Sigue 423: la cuenta está bloqueada | | |
| 4 | Abrir el link del mail | Link firmado | "Cuenta desbloqueada"; intentos_fallidos = 0 y bloqueado_at vacío | | |
| 5 | Ingresar | Cocina#Marzo27 | Ingresa correctamente | | |
| 6 | Un ingreso correcto reinicia el contador | 3 fallidos y después la contraseña correcta | intentos_fallidos vuelve a 0 | | |

#### CP-ACC-07 Token de la app: ingreso, uso y cierre de sesión

**CU:** CU-10 · **Reglas:** SEG-04, SEG-31, RF-02 · **Tipo:** Automática + manual en el celular · **Etapa:** 3  
**Precondiciones:** Usuario verificado con un comedor

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | POST /api/v1/sesiones desde la app | email, contraseña y dispositivo "Moto G de Ana" | 201 con token; en personal_access_tokens aparece "Moto G de Ana" | | |
| 2 | GET /api/v1/yo con el token | Authorization: Bearer &lt;token&gt; | 200 con los datos de la persona y sus comedores | | |
| 3 | Cerrar sesión en la app | DELETE /api/v1/sesiones/actual | 204; el token se borra | | |
| 4 | Repetir GET /api/v1/yo con el token anterior | Token revocado | 401; la app borra la sesión y muestra el ingreso (SEG-31) | | |

#### CP-ACC-08 Vencimiento y revocación de tokens

**CU:** CU-10, CU-25 · **Reglas:** SEG-04 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Usuario con dos tokens (celular y tablet)

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Simular 6 días sin uso del token del celular | last_used_at = hoy − 6 días | 200: sigue valiendo | | |
| 2 | Simular 8 días sin uso del token del celular | last_used_at = hoy − 8 días | 401: la app pide ingresar de nuevo; roles y datos intactos | | |
| 3 | Cambiar la contraseña desde Mi perfil | Contraseña actual + nueva | Se revocan todos los tokens; la tablet recibe 401 en su próximo pedido | | |

#### CP-ACC-09 Ingresar con Google

**CU:** CU-31 · **Reglas:** RF-32, SEG-32 · **Tipo:** Automática + manual en el celular · **Etapa:** 7  
**Precondiciones:** GOOGLE_CLIENT_ID configurado; Ana ya tiene cuenta con contraseña

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | En la web, tocar "Acceder con Google" con una cuenta de Google nueva | Cuenta lucia.google@gmail.com | Crea la cuenta sin contraseña, con el email ya verificado, y entra a Mis comedores (vacío) | | |
| 2 | En la app, tocar "Ingresar con Google" y elegir la cuenta de Ana | Cuenta de Google con el email de Ana | Entra a la cuenta que Ana ya tenía, con sus comedores; desde ahí queda vinculada | | |
| 3 | Mandar a POST /api/v1/sesiones/google un token emitido para otra aplicación | aud distinto del client ID de CoCo | 401 "No pudimos verificar tu cuenta de Google"; no se crea nada | | |
| 4 | Mandar un token con la firma alterada | Último carácter cambiado | 401; no se crea nada | | |
| 5 | Ingresar con Google a una cuenta bloqueada | Cuenta con bloqueado_at | 423 "Tu cuenta está bloqueada…" | | |

### 3.2 Comedores y colaboradores (CP-COM)

#### CP-COM-01 Crear comedor con sus datos iniciales

**CU:** CU-12 · **Reglas:** RF-04, RN-11, RN-17 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Ana sin comedores

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Crear comedor desde la web (W-02) | Nombre: Rayito de Sol · Dirección: Calle Falsa 123 · Localidad: Moreno · Provincia: Buenos Aires | Se crea el comedor y entra al Tablero | | |
| 2 | Revisar la membresía de Ana | Tablas membresias y membresia_roles | Ana es propietaria con rol ADMIN | | |
| 3 | Revisar turnos y categorías | Configuración y Gastos | Turnos Desayuno, Almuerzo, Merienda y Cena; las 6 categorías de gasto | | |

#### CP-COM-02 Nombre de comedor repetido del mismo dueño

**CU:** CU-12 · **Reglas:** CU-12 E2 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Ana ya tiene "Rayito de Sol"

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Crear otro comedor con el mismo nombre | Rayito de Sol | Error: "Ya tenés un comedor con ese nombre" | | |
| 2 | Otra persona crea un comedor con ese nombre | Usuario carlos.ruiz@ejemplo.com · Rayito de Sol | Se crea (el nombre es único por dueño, no global) | | |

#### CP-COM-03 Elegir comedor con roles distintos

**CU:** CU-13 · **Reglas:** RF-05, RF-09 · **Tipo:** Manual · **Etapa:** 3  
**Precondiciones:** Ana: ADMIN+COCINA en Rayito de Sol, LECTURA en San Cayetano

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Ingresar en la app | ana.gomez@ejemplo.com | Mis comedores muestra los dos, con sus roles | | |
| 2 | Elegir San Cayetano | — | Ve el Menú de hoy sin el botón Confirmar; en Más no aparece Gastos | | |
| 3 | Cambiar a Rayito de Sol | Más → Cambiar de comedor | Aparecen Confirmar y Cambiar receta | | |

#### CP-COM-04 Invitar y unirse con código

**CU:** CU-14, CU-15 · **Reglas:** RF-06, RF-07, RN-15 · **Tipo:** Manual · **Etapa:** 3  
**Precondiciones:** Ana ADMIN de Rayito de Sol; Lucía registrada

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Invitar desde Colaboradores | Email lucia.perez@ejemplo.com · Rol: COCINA | Se genera un código de 8 caracteres sin O, 0, I ni 1, que vence a las 24 horas, y sale el mail | | |
| 2 | Lucía toca el link del mail en el celular | Link de unión | La app abre Mis comedores con el código cargado | | |
| 3 | Tocar Unirme | — | Lucía queda en Rayito de Sol con rol Cocina; la invitación pasa a usada | | |

#### CP-COM-05 Código de invitación inválido, usado, vencido o forzado

**CU:** CU-15 · **Reglas:** SEG-08, RN-15 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Invitación K7PM-Q3XA ya usada; otra vencida

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Unirse con un código inexistente | ZZZZ-ZZZZ | "El código no es válido" | | |
| 2 | Unirse con el código ya usado | K7PM-Q3XA | "El código ya fue usado" | | |
| 3 | Unirse con un código generado hace 25 horas | Código vencido | "El código venció. Pedile uno nuevo al administrador" | | |
| 4 | Probar 6 códigos distintos en menos de un minuto | 6 códigos al azar | El sexto responde 429 | | |

#### CP-COM-06 Asignar y quitar roles; protección del propietario

**CU:** CU-16 · **Reglas:** RF-08, RN-16 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Ana propietaria; Carlos con STOCK

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Agregar PLANIFICADOR a Carlos | Casilla Planif. | Carlos queda con STOCK y PLANIFICADOR | | |
| 2 | Quitarle todos los roles a Carlos | Destildar todo | Error: "Toda persona necesita al menos un rol" (RN-16) | | |
| 3 | Quitar ADMIN a Ana o darla de baja | Ana es propietaria | Error: el propietario siempre conserva ADMIN | | |
| 4 | Dar de baja a Carlos | Quitar del comedor | Carlos deja de ver el comedor (404 en sus pedidos); queda baja_at | | |

#### CP-COM-07 Configurar turnos y aviso de vencimiento

**CU:** CU-17 · **Reglas:** RF-10, RN-10, RN-11 · **Tipo:** Manual · **Etapa:** 3  
**Precondiciones:** Ana ADMIN

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Agregar un turno | Nombre: Vianda noche · Hora 20:00 · Modalidad: vianda | Aparece en Programar y en el Menú de hoy | | |
| 2 | Apagar el aviso de vencimiento para el comedor | Centro de avisos del Administrador | Al día siguiente no se genera el aviso de por vencer | | |
| 3 | Cambiar la hora de los avisos diarios | Hora: 09:30 | El aviso de menú sin confirmar sale a las 9:30 y no a las 7:00 | | |
| 4 | Apagar el aviso de menú sin confirmar | Centro de avisos | Con un menú de ayer sin confirmar, no se genera el aviso | | |

### 3.3 Stock y escaneo (CP-STK)

#### CP-STK-01 Alta manual de producto

**CU:** CU-18 · **Reglas:** RF-11 · **Tipo:** Manual · **Etapa:** 3  
**Precondiciones:** Carlos STOCK

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Alta de producto | Nombre: Arroz largo fino · Unidad: kg · Stock mínimo: 10 · Sin vencimiento | Se crea con stock 0 | | |
| 2 | Intentar cambiar la unidad | Editar → unidad | El campo no se puede modificar | | |
| 3 | Alta con stock mínimo negativo | Stock mínimo: −2 | Error en el campo (EC-3) | | |

#### CP-STK-02 Escanear un producto que ya existe

**CU:** CU-19 · **Reglas:** RF-12 · **Tipo:** Manual · **Etapa:** 4  
**Precondiciones:** Puré de tomate con código 7790070012345

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Escanear el código con la cámara | 7790070012345 | Muestra "Ya está en tu stock: Puré de tomate" con el saldo | | |
| 2 | Registrar ingreso | Compra · 12 u | Stock pasa de 18 a 30 u | | |

#### CP-STK-03 Escanear un producto nuevo (Open Food Facts)

**CU:** CU-19 · **Reglas:** RF-12, I-2 · **Tipo:** Automática + manual en el celular · **Etapa:** 4  
**Precondiciones:** Código no cargado en el comedor; servidor con salida a Internet

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Escanear el código | 7790580123456 | El servidor consulta Open Food Facts y la app abre el alta con nombre y marca sugeridos | | |
| 2 | Escanear el mismo código en otro comedor | 7790580123456 | Se usa la copia guardada (cache_productos_externos): no hay nueva consulta | | |
| 3 | Guardar el producto | Unidad: u · Stock mínimo: 10 | Se crea el producto con su código | | |

#### CP-STK-04 Open Food Facts no responde o no conoce el código

**CU:** CU-19 · **Reglas:** I-2, RNF de disponibilidad · **Tipo:** Automática (PHPUnit) · **Etapa:** 4  
**Precondiciones:** Servicio externo simulado (Http::fake)

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Simular que Open Food Facts tarda más de 5 segundos | Http::fake con demora | La API responde "no encontrado" y la app ofrece carga manual | | |
| 2 | Simular producto inexistente | status 0 | Se guarda encontrado = false y el alta queda vacía | | |

#### CP-STK-05 Ingreso con vencimiento: se guarda el más próximo

**CU:** CU-20 · **Reglas:** RN-19, S-19 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Leche entera sin stock y sin vencimiento

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Ingreso | Compra · 20 l · vence 10/04/2027 | Stock 20 l; vencimiento 10/04/2027 | | |
| 2 | Ingreso con fecha anterior | Donación · 10 l · vence 02/04/2027 | Stock 30 l; vencimiento 02/04/2027 | | |
| 3 | Ingreso con fecha posterior | Compra · 5 l · vence 30/04/2027 | Stock 35 l; vencimiento sigue 02/04/2027 | | |
| 4 | Merma de todo el stock | Merma · 35 l · "Se cortó la cadena de frío" | Stock 0 l; vencimiento vacío | | |

#### CP-STK-06 La donación de mercadería no aparece en Gastos

**CU:** CU-20, CU-29 · **Reglas:** RF-28, S-21 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Usuario con STOCK y GASTOS

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Registrar donación de mercadería | Fideos tirabuzón · 15 kg · "Donación de la parroquia" | Movimiento tipo donacion de +15 kg | | |
| 2 | Abrir Gastos del mes | Mes actual | Totales Gastado y Donado sin cambios; ningún registro nuevo | | |

#### CP-STK-07 Merma y ajuste: observación obligatoria y sin stock negativo

**CU:** CU-20 · **Reglas:** RN-18, CU-20 E1 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Lentejas con 3 kg

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Merma sin observación | Merma · 1 kg · observación vacía | Error: la observación es obligatoria | | |
| 2 | Merma mayor al stock | Merma · 5 kg · "Se mojaron" | Error: "Solo hay 3 kg. El stock no puede quedar negativo" | | |
| 3 | Ajuste por conteo | Cantidad contada: 2,5 kg · "Conteo mensual" | Movimiento ajuste de −0,5 kg; stock 2,5 kg | | |

#### CP-STK-08 Historial con saldo y movimientos inalterables

**CU:** CU-21 · **Reglas:** RN-18 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Producto con 4 movimientos

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Abrir el historial | Leche entera | Lista con fecha, tipo, cantidad, saldo resultante y usuario, del más nuevo al más viejo | | |
| 2 | Intentar editar o borrar un movimiento por la API | PUT o DELETE sobre /comedores/{c}/productos/{p}/movimientos | 405: la API no ofrece modificar movimientos; se corrige con un ajuste | | |

#### CP-STK-09 Alerta de stock bajo: una sola abierta

**CU:** CU-05 · **Reglas:** RN-09, RF-14 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Leche: mínimo 20 l, stock 25 l

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Egreso que la deja en 15 l | Confirmación de merienda que usa 10 l | Se crea una alerta stock_bajo para ADMIN, STOCK y PLANIFICADOR | | |
| 2 | Otro egreso que la deja en 10 l | Merma · 5 l | Se actualiza la misma alerta; no se crea otra | | |
| 3 | Ingreso que la deja en 30 l | Compra · 20 l | La alerta se cierra sola | | |

### 3.4 Recetas y programación (CP-MEN)

#### CP-MEN-01 Crear receta

**CU:** CU-01 · **Reglas:** RF-16, RN-02 · **Tipo:** Manual · **Etapa:** 5  
**Precondiciones:** Productos Lentejas, Cebolla, Zanahoria y Puré de tomate

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Crear receta (W-07) | Guiso de lentejas · Rinde 80 · Lentejas 5 kg, Cebolla 3 kg, Zanahoria 2 kg, Puré de tomate 4 u | Se guarda y aparece en la lista | | |

#### CP-MEN-02 Receta inválida

**CU:** CU-01 · **Reglas:** RN-02 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Existe "Guiso de lentejas"

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Crear con nombre repetido | Guiso de lentejas | Error: ya existe una receta con ese nombre | | |
| 2 | Crear sin ingredientes | Polenta · Rinde 50 · sin ingredientes | Error: al menos un ingrediente | | |
| 3 | Crear con rinde 0 | Rinde: 0 | Error en el campo rinde | | |
| 4 | Repetir un ingrediente | Cebolla dos veces | Error: cada producto aparece una sola vez | | |

#### CP-MEN-03 Programar por rango y días de semana

**CU:** CU-02 · **Reglas:** RF-17, RN-12 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Hoy 16/03/2027; sin menús programados desde el 22/03

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Programar | Guiso de lentejas · Almuerzo · 22/03 al 30/04 · Lun y Mié · 80 porciones | Se crean 12 menús en estado programado y una fila en programaciones con dias_generados = 12 | | |
| 2 | Programar un solo día | Arroz con pollo · Merienda · desde = hasta = 23/03 | Se crea 1 menú | | |

#### CP-MEN-04 Día ya ocupado: reemplazar o saltear

**CU:** CU-02 · **Reglas:** RF-17 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Almuerzo del 24/03 ya programado con Arroz con pollo

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Programar Lun y Mié del 22/03 al 31/03 eligiendo Saltear | Guiso de lentejas | Se crean 3 menús; el 24/03 sigue con Arroz con pollo | | |
| 2 | Repetir eligiendo Reemplazar | Guiso de lentejas | El 24/03 pasa a Guiso de lentejas; el anterior queda cancelado | | |

#### CP-MEN-05 Fechas fuera de rango

**CU:** CU-02 · **Reglas:** RN-12 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Hoy 16/03/2027

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Desde en el pasado | 15/03/2027 | Error: "Solo se programa desde hoy" | | |
| 2 | Hasta en el año siguiente | 02/01/2028 | Error: "Solo hasta el 31/12 del año en curso" | | |
| 3 | Desde mayor que hasta | 10/04 al 01/04 | Error: desde ≤ hasta | | |

#### CP-MEN-06 Mercadería estimada contra stock

**CU:** CU-02 · **Reglas:** RF-18, RN-04 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Lentejas 0 kg, Cebolla 40 kg, Zanahoria 10 kg, Puré 18 u

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Ver la estimación del CP-MEN-03 antes de confirmar | 12 días × 80 porciones | Lentejas 60 kg (faltan 60), Cebolla 36 kg (alcanza), Zanahoria 24 kg (faltan 14), Puré 48 u (faltan 30) | | |

#### CP-MEN-07 Quitar un menú de varios días (borrado protegido)

**CU:** CU-02 FA5 · **Reglas:** RF-20, RN-13 · **Tipo:** Manual · **Etapa:** 5  
**Precondiciones:** Los 12 días del CP-MEN-03; hoy es 23/03 y el 22/03 quedó confirmado

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Quitar de varios días (W-10) | Guiso de lentejas · Almuerzo · 22/03 al 30/04 | La vista previa lista 11 días (24/03 al 28/04); el 22/03 no aparece | | |
| 2 | Escribir una cantidad equivocada | 10 | El botón Quitar sigue deshabilitado | | |
| 3 | Escribir la cantidad correcta y quitar | 11 | 11 menús pasan a cancelado con el mismo cancelacion_lote, usuario y hora | | |
| 4 | Tocar Deshacer | — | Los 11 vuelven a programado | | |

#### CP-MEN-08 Calendario por turno

**CU:** CU-22 · **Reglas:** RF-19 · **Tipo:** Manual · **Etapa:** 5  
**Precondiciones:** Marzo con menús confirmados, programados y uno no realizado

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Abrir el calendario web y filtrar Almuerzo | Marzo 2027 | Cada día muestra su receta con estado en palabras (Confirmado, Programado, No se realizó) | | |
| 2 | Abrir el calendario en la app | Semana del 15/03 | Vista semanal de solo consulta | | |

### 3.5 Cocina: flujo crítico (CP-COC)

#### CP-COC-01 Menú de hoy según la hora de Buenos Aires

**CU:** CU-03 · **Reglas:** RF-21, RNF zona horaria · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Menú del 16/03 Almuerzo; servidor en UTC

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Pedir el menú del día a las 22:30 del 15/03 (01:30 UTC del 16/03) | GET /comedores/{c}/menu-del-dia | Devuelve los menús del 15/03, no los del 16/03 | | |
| 2 | Pedir el menú del día a las 9:00 del 16/03 | Misma ruta | Devuelve Almuerzo, Merienda y Vianda noche del 16/03 | | |

#### CP-COC-02 Confirmar menú y descontar stock

**CU:** CU-04 · **Reglas:** RF-23, RN-04, RN-07, RN-18 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Guiso de lentejas (rinde 80); stock Lentejas 10 kg, Cebolla 40 kg, Zanahoria 10 kg, Puré 18 u

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Confirmar con las cantidades de la receta | Porciones servidas: 78 | Teóricas: Lentejas 4,875, Cebolla 2,925, Zanahoria 1,95, Puré 4 (3,9 redondeado hacia arriba) | | |
| 2 | Revisar stock y movimientos | — | Lentejas 5,125, Cebolla 37,075, Zanahoria 8,05, Puré 14; 4 movimientos tipo consumo ligados al consumo | | |
| 3 | Revisar el estado del menú | — | Confirmado, con usuario y hora | | |

#### CP-COC-03 Consumo mayor que el stock

**CU:** CU-04 · **Reglas:** S-11, RN-18 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Lentejas 3 kg; receta pide 4,875 kg

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Confirmar con lo que pide la receta | Lentejas usadas: 4,875 | Stock de Lentejas queda en 0; consumo_detalles.cantidad_sin_stock = 1,875 | | |

#### CP-COC-09 Cantidades reales, "Usé otro" y agregados

**CU:** CU-04 · **Reglas:** RN-20, RN-08 · **Tipo:** Automática + manual en el celular · **Etapa:** 5  
**Precondiciones:** Guiso de lentejas (rinde 80), 78 porciones: Lentejas teórica 4,875 kg

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Bajar la cantidad de Lentejas y confirmar | Se usó: 4 kg | Se acepta sin pedir motivo y no se envía aviso de cambio de menú (RN-08) | | |
| 2 | Subir la cantidad de Lentejas | Se usó: 5,5 kg | Error: "Para usar más, aumentá las porciones" (la app no deja escribir más que la teórica) | | |
| 3 | Subir las porciones | Porciones: 90 | Todas las teóricas se recalculan: Lentejas 5,625 kg | | |
| 4 | Agregar un producto que la receta no tiene (RN-20 del 17/12) | Agregar: Arroz 2 kg | Se acepta como agregado (sin cantidad teórica), baja el stock de Arroz y el planificador recibe el aviso de cambio de ingredientes | | |
| 5 | Reemplazar un ingrediente solo por hoy | Lentejas → "Usé otro": Porotos 4 kg | Baja el stock de Porotos y no el de Lentejas; la receta no cambia | | |

#### CP-COC-04 Confirmación repetida (idempotencia)

**CU:** CU-04 · **Reglas:** RN-06, RN-07, SEG-19 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Menú programado

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Enviar la confirmación | clave_idempotencia 3f1c2a9e-7b4d-4e8a-9c1f-5d6e7a8b9c0d | 201; stock descontado | | |
| 2 | Reenviar exactamente el mismo pedido | Misma clave | 200 con el mismo resultado; el stock no cambia | | |
| 3 | Confirmar de nuevo con otra clave | Clave nueva | 409 "El menú ya está confirmado" | | |

#### CP-COC-05 Confirmar es todo o nada

**CU:** CU-04 · **Reglas:** RN-07 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Menú con 4 ingredientes

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Forzar un error al grabar el tercer movimiento | Excepción simulada en la prueba | Respuesta de error; el menú sigue Programado y ningún stock cambió (rollback) | | |

#### CP-COC-06 Cambiar la receta del día

**CU:** CU-04 FA2, CU-06 · **Reglas:** RF-22, RN-08 · **Tipo:** Automática + manual en el celular · **Etapa:** 5  
**Precondiciones:** Almuerzo 16/03 Guiso de lentejas; Marta COCINA

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Cambiar sin motivo | Arroz con pollo | Error: el motivo es obligatorio | | |
| 2 | Cambiar con motivo | Arroz con pollo · "No alcanzan las lentejas" | El menú pasa a Arroz con pollo; receta_original_id = Guiso de lentejas | | |
| 3 | Revisar los avisos del Planificador y del Administrador | Bandeja de Carlos y Ana | Aviso "Marta cambió el almuerzo de hoy: Arroz con pollo. Motivo: No alcanzan las lentejas" | | |

#### CP-COC-07 Menú sin confirmar

**CU:** CU-08, CU-04 FA4/FA5 · **Reglas:** RF-24, S-17 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Vianda noche del 15/03 en Programado

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Correr la tarea de las 7:00 del 16/03 | php artisan schedule:test | Aviso "no se confirmó. ¿Se cocinó?" para Cocina, Planificación y Admin. | | |
| 2 | Marcar No se cocinó | Motivo: "Corte de gas" | Estado no_realizado; no se descuenta stock; el aviso se cierra para todos | | |
| 3 | Otro menú sin confirmar al octavo día | Planificador intenta confirmar | Solo el Administrador puede resolverlo | | |

#### CP-COC-08 Aviso de productos por vencer y preferencia personal

**CU:** CU-07, CU-25 · **Reglas:** RF-15, RN-10, S-15 · **Tipo:** Automática (PHPUnit) · **Etapa:** 5  
**Precondiciones:** Puré de tomate vence el 20/03; aviso a 7 días

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Correr la tarea de las 7:00 del 13/03 | — | Un aviso diario que lista Puré de tomate para quienes reciben avisos | | |
| 2 | Marta desactiva "Por vencer" en Mi perfil y se repite al día siguiente | preferencias_notificacion | Marta no lo recibe; los demás sí | | |

### 3.6 Avisos, post-its y perfil (CP-NOT)

#### CP-NOT-01 Aviso manual

**CU:** CU-24, CU-23 · **Reglas:** RF-25, RN-10 · **Tipo:** Manual · **Etapa:** 6  
**Precondiciones:** Carlos STOCK; Lucía COCINA; Jorge LECTURA

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Carlos envía un aviso a Cocina | "Llegó la donación de la Red de Alimentos" | Lucía lo ve en su bandeja; no se puede desactivar | | |
| 2 | Carlos envía un aviso solo a Marta | "Mañana abrís vos" | Solo Marta lo recibe | | |
| 3 | Jorge intenta enviar un aviso | Rol Solo lectura | No ve el botón; por la API recibe 403 | | |

#### CP-NOT-02 Tablero de post-its

**CU:** CU-26 · **Reglas:** RF-26 · **Tipo:** Manual · **Etapa:** 6  
**Precondiciones:** Miembros del comedor

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Publicar un post-it | "El jueves viene el camión" | Aparece en el tablero con autor y fecha | | |
| 2 | El autor lo archiva | — | Desaparece del tablero; queda archivado_por | | |

#### CP-NOT-03 Mi perfil

**CU:** CU-25 · **Reglas:** RF-34, SEG-26 · **Tipo:** Manual · **Etapa:** 6  
**Precondiciones:** Lucía

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Cambiar nombre y celular | Celular 11 5555-0102 | Se guarda; solo el Administrador ve el celular | | |
| 2 | Pedir la baja de la cuenta | Confirmar con contraseña | La cuenta se desactiva y los datos personales se anonimizan | | |

#### CP-NOT-04 Notificación push

**CU:** CU-32 · **Reglas:** RF-33, SEG-33 · **Tipo:** Automática + manual en el celular · **Etapa:** 7  
**Precondiciones:** Firebase configurado; Lucía (COCINA) con la app instalada

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Lucía inicia sesión en la app y permite las notificaciones | Celular de Lucía | Aparece una fila en dispositivos atada a su sesión | | |
| 2 | Ana manda un aviso manual a Cocina con la app de Lucía cerrada | "Llegó la donación" | A Lucía le llega la notificación con el título, el texto y "Rayito de Sol"; al tocarla se abre la campana | | |
| 3 | Lucía cierra sesión y Ana manda otro aviso | — | No llega push; el aviso está en la bandeja de Lucía | | |
| 4 | Firebase responde que el token ya no existe | App desinstalada (simulado) | Se borra el dispositivo | | |
| 5 | Firebase no responde | Error 503 (simulado) | El aviso queda en la bandeja; la operación que lo originó termina bien | | |

### 3.7 Gastos y donaciones (CP-GAS)

#### CP-GAS-01 Cargar gasto

**CU:** CU-27 · **Reglas:** RF-27, RN-17 · **Tipo:** Manual · **Etapa:** 6  
**Precondiciones:** Jorge GASTOS

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Cargar gasto en la app (M-13) | $ 18.500 · Alimentos · 16/03/2027 · Verdulería Don José | Se guarda y suma al total Gastado de marzo | | |
| 2 | Cargar monto 0 | $ 0 | Error: el monto debe ser mayor a 0 | | |
| 3 | Corregir un gasto del 20/02 (hoy 16/03) | Monto nuevo | Se guarda: está dentro del mes | | |
| 4 | Corregir un gasto del 10/02 | Monto nuevo | Error: solo se corrigen registros de hasta un mes atrás (S-20) | | |

#### CP-GAS-02 Donación en dinero separada

**CU:** CU-27 · **Reglas:** RF-28, RN-17 · **Tipo:** Automática (PHPUnit) · **Etapa:** 6  
**Precondiciones:** Gastos de marzo $ 412.300

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Cargar donación | $ 100.000 · Donante: Asociación Vecinal | Total Donado sube $ 100.000; Gastado sigue $ 412.300 | | |
| 2 | Cargar donación con categoría | Categoría Alimentos | Error: la donación lleva donante y no categoría | | |

#### CP-GAS-03 Resumen mensual

**CU:** CU-29 · **Reglas:** RF-30 · **Tipo:** Manual · **Etapa:** 6  
**Precondiciones:** Gastos de febrero y marzo

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Abrir Gastos del mes | Marzo 2027 | Dos totales separados, total por categoría con barra y lista del mes | | |
| 2 | Cambiar a febrero con la flecha | — | Muestra los datos de febrero | | |

#### CP-GAS-04 Foto del comprobante: tipo, tamaño y acceso

**CU:** CU-27 · **Reglas:** SEG-13 · **Tipo:** Automática (PHPUnit) · **Etapa:** 6  
**Precondiciones:** Jorge GASTOS; Lucía COCINA

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Subir un PDF como comprobante | ticket.pdf | Error: solo JPG, PNG o WebP | | |
| 2 | Subir una imagen de 7 MB | ticket.jpg | Error: máximo 5 MB | | |
| 3 | Subir ticket.jpg de 1 MB | — | Se guarda en storage/app/private con nombre aleatorio | | |
| 4 | Lucía pide la imagen por su URL | GET del comprobante | 403 | | |
| 5 | Abrir la ruta pública /storage/... | URL adivinada | 404: el archivo no es público | | |

#### CP-GAS-05 Solo lectura no ve gastos

**CU:** CU-29 · **Reglas:** RF-09 · **Tipo:** Automática (PHPUnit) · **Etapa:** 6  
**Precondiciones:** Jorge con solo LECTURA

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Pedir el resumen por la API | GET /comedores/{c}/gastos/resumen | 403 | | |

#### CP-GAS-06 Categorías editables

**CU:** CU-28 · **Reglas:** RF-29 · **Tipo:** Manual · **Etapa:** 6  
**Precondiciones:** Ana ADMIN

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Renombrar una categoría | Transporte → Fletes y transporte | Los gastos anteriores muestran el nombre nuevo | | |
| 2 | Desactivar una categoría con gastos | Utensilios y equipamiento | Deja de ofrecerse al cargar; los gastos viejos no cambian | | |

### 3.8 Reportes y exportación (CP-REP)

#### CP-REP-01 Reporte de stock en CSV

**CU:** CU-30 · **Reglas:** RF-31, I-3 · **Tipo:** Automática (PHPUnit) · **Etapa:** 6  
**Precondiciones:** Carlos STOCK; 5 productos

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Exportar CSV | Reporte de stock | Archivo con BOM UTF-8, separador ;, decimales con coma y fin de línea CRLF; se abre bien en Excel en español | | |
| 2 | Lucía (COCINA) intenta exportar | — | 403; puede ver el reporte en pantalla | | |

#### CP-REP-02 Gastos del mes en Excel

**CU:** CU-29 FA1 · **Reglas:** RF-30, I-3 · **Tipo:** Automática (PHPUnit) · **Etapa:** 6  
**Precondiciones:** Gastos de marzo

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Exportar XLSX | Marzo 2027 | Una hoja con encabezados en negrita y montos como número | | |

### 3.9 Seguridad transversal (CP-SEG)

#### CP-SEG-01 Aislamiento entre comedores

**CU:** Todos · **Reglas:** SEG-06, RN-01, RNF-02 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Ana en Rayito de Sol; comedor San Cayetano sin Ana

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Por cada endpoint con {comedor}, pedirlo con un usuario de otro comedor | Token de Ana · comedor San Cayetano | 404 en todos (no 403) | | |
| 2 | Pedir un producto de otro comedor usando el propio comedor en la ruta | /comedores/rayito/productos/{id de San Cayetano} | 404 | | |

#### CP-SEG-02 Permisos por rol

**CU:** Todos · **Reglas:** SEG-07, RF-09 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Un usuario por rol

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Por cada acción de la matriz de permisos, probar con un rol sin permiso | Ej.: Lucía COCINA → POST /comedores/{c}/productos/{p}/movimientos | 403 | | |
| 2 | Probar con el rol con permiso | Carlos STOCK → misma ruta | 201 | | |

#### CP-SEG-03 Inyección SQL

**CU:** CU-21, CU-18 · **Reglas:** SEG-09 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Comedor con productos

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Buscar producto con texto malicioso | ' OR 1=1 -- | Lista vacía o resultados normales; ningún error SQL ni datos de otro comedor | | |
| 2 | Crear producto con nombre malicioso | Arroz'); DROP TABLE productos; -- | Se guarda como texto literal; la tabla sigue intacta | | |

#### CP-SEG-04 XSS (código inyectado)

**CU:** CU-26, CU-18 · **Reglas:** SEG-10 · **Tipo:** Automática + manual en el celular · **Etapa:** 3  
**Precondiciones:** Miembro del comedor

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Publicar un post-it con script | &lt;script&gt;alert('x')&lt;/script&gt; | En la web se ve el texto tal cual, sin ejecutarse; en la app también | | |
| 2 | Nombre de producto con HTML | &lt;b&gt;Fideos&lt;/b&gt; | Se muestra con los signos &lt; y &gt;, sin negrita | | |

#### CP-SEG-05 CSRF en la web

**CU:** Todos (web) · **Reglas:** SEG-11 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** Sesión web iniciada

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Enviar un formulario POST sin token CSRF | Formulario de otro sitio | 419 (página vencida); no se graba nada | | |
| 2 | Llamar a la API con cookie y sin Bearer | POST /api/v1/... | 401 | | |

#### CP-SEG-06 Errores sin detalles internos

**CU:** Todos · **Reglas:** SEG-17, SEG-21, A10 · **Tipo:** Automática (PHPUnit) · **Etapa:** 3  
**Precondiciones:** APP_DEBUG=false

| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |
|---|---|---|---|---|---|
| 1 | Provocar un error 500 | Excepción simulada | JSON {mensaje, codigo} sin traza, sin rutas de archivos ni SQL | | |
| 2 | Revisar el log | storage/logs/laravel.log | La traza completa queda en el log, sin contraseñas ni tokens | | |

## 4. Cobertura

Todos los casos de uso CU-01 a CU-30 tienen al menos un caso de prueba (la
columna *Caso de prueba* de [10-trazabilidad.csv](10-trazabilidad.csv) los
lista por requerimiento). Las mejoras de la Etapa 7 suman CP-ACC-09 (CU-31,
ingresar con Google) y CP-NOT-04 (CU-32, notificaciones push).
