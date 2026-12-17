# Especificación de casos de uso – v2.0 (borrador)

Proyecto CoCo – Etapa 1 – 15/12/2026 – Estado: **borrador para revisar con David**

Capítulo 6 del documento final. El diagrama, los actores, el catálogo y la
matriz de permisos están en [06-casos-de-uso.md](06-casos-de-uso.md).

## Cómo leer este documento

Cada caso de uso sigue el formato de MyCoHelp:

- **Descripción**, **actores**, **disparador** y **precondiciones**.
- **Flujo principal (FP)**: el camino feliz, numerado.
- **Flujos alternativos (FA)**: variantes válidas que se desprenden de un paso.
- **Excepciones (E)**: errores y qué hace el sistema.
- **Poscondiciones**: qué queda distinto en el sistema al terminar.
- **RF / RN / Tablas**: trazabilidad hacia requerimientos, reglas de negocio y
  tablas del [DER v2.0](07-der.md).

Los supuestos se marcan **[S-n]** y se listan al final. Las reglas de negocio
**RN-nn** están en su propia sección y valen para todos los CU.

Convenciones que se repiten en todos los CU y no se vuelven a escribir:

- **Sesión y comedor activo.** Salvo los CU de acceso (CU-09 a CU-13, CU-15 y
  CU-31), la precondición incluye "sesión iniciada y comedor activo elegido".
- **Permiso.** Si el rol no alcanza, el servidor responde *403* y la pantalla
  muestra "No tenés permiso para esto en este comedor" (excepción común **EC-1**).
- **Sin conexión.** Si la app no llega al servidor, muestra "Sin conexión.
  Revisá tu internet e intentá de nuevo" y conserva lo cargado (**EC-2**, RNF-20).
- **Datos inválidos.** El campo con error se marca en rojo con un mensaje en
  español y no se guarda nada (**EC-3**, RNF-11).

## Correcciones respecto de la v1.0 (sep-2024) y de la v0.1 del flujo crítico

- **Poscondiciones copiadas.** En la v1.0, "Visualizar usuario" y "Asignar
  roles" decían "Se crea un nuevo comedor". Se reescribieron todas.
- **Estados del menú alineados con el DER.** La v0.1 usaba solo *Programado →
  Confirmado o Cancelado*. Ahora son cuatro (RN-05): **Programado**,
  **Confirmado**, **No realizado** (el cocinero avisa que no se cocinó) y
  **Cancelado** (el planificador lo quitó del calendario; se puede deshacer).
  Separarlos permite distinguir "no se cocinó" de "fue un error de carga".
- **"Quitar un día" ya no borra.** La v0.1 decía "se elimina". Ahora es un
  borrado lógico (estado Cancelado) para poder deshacerlo (RN-13).
- **Roles con los códigos del DER**: ADMIN, MENU, COCINA, STOCK, GASTOS y
  LECTURA. El "Colaborador" de la v0.1 pasa a llamarse **Solo lectura**.
- **Datos que el flujo pedía y el DER v1 no tenía**: menú "no planificado",
  clave de idempotencia de la confirmación, cierre de alertas y lote de
  cancelación para deshacer. Se agregaron en el DER v2.0 (ver su sección
  "Cambios").

---

## Módulo Acceso y comedores

### CU-09 Registrarse

**Descripción:** una persona crea su cuenta en CoCo con email y contraseña. La
cuenta es independiente de los comedores: después crea uno o se une a uno.

- **Actores:** Persona sin comedor. Secundario: Servicio de correo.
- **Disparador:** en la pantalla de inicio presiona "Crear cuenta".
- **Precondiciones:** ninguna.

**Flujo principal**

1. El sistema muestra: nombre, apellido, email, celular (opcional), contraseña
   y repetir contraseña.
2. La persona completa los datos y presiona "Crear cuenta".
3. El sistema valida (RN-14) y crea el usuario sin verificar.
4. El sistema envía un mail con un link de verificación (vence en 60 minutos).
5. El sistema muestra "¡Gracias por registrarte! Te mandamos un mail a
   *email* para activar la cuenta".
6. La persona abre el link y el sistema marca el email como verificado y
   muestra "Cuenta activada. Ya podés iniciar sesión".

**Flujos alternativos**

- **FA1 Reenviar mail.** En el paso 5 presiona "No me llegó el mail" y el
  sistema reenvía el link (como máximo uno por minuto).
- **FA2 Cancelar.** En el paso 2 presiona "Cancelar"; el sistema pide
  confirmación y vuelve al inicio sin guardar.
- **FA3 Viene de una invitación.** Si la persona llegó por el link de una
  invitación (CU-15), al activar la cuenta el sistema sigue con CU-15 paso 3.

**Excepciones**

- **E1 Email ya registrado:** "Ya existe una cuenta con ese email. ¿Querés
  iniciar sesión o recuperar la contraseña?".
- **E2 Contraseña débil o no coincide:** se marca el campo (RN-14).
- **E3 Link vencido o ya usado:** "El link venció. Te mandamos uno nuevo".

**Poscondiciones:** existe un usuario activo con email verificado, sin
membresías.

**RF:** RF-01 · **RN:** RN-14 · **Tablas:** `usuarios`

### CU-10 Iniciar y cerrar sesión

**Descripción:** la persona entra con email y contraseña. En la web se crea una
sesión; en la app, un token Bearer (Sanctum) que se guarda en el celular.

- **Actores:** Persona sin comedor (luego, Miembro del comedor).
- **Disparador:** abre la web o la app sin sesión iniciada.
- **Precondiciones:** cuenta con email verificado.

**Flujo principal**

1. El sistema muestra email, contraseña, "Ingresar", "Olvidé mi contraseña" y
   "Crear cuenta".
2. La persona completa y presiona "Ingresar".
3. El sistema valida las credenciales y crea la sesión (web) o el token (app).
4. Si la persona tiene un solo comedor, el sistema lo deja activo y muestra su
   inicio (CU-13 FA1); si tiene varios o ninguno, sigue con CU-13.

**Flujos alternativos**

- **FA1 Cerrar sesión.** Desde el menú presiona "Cerrar sesión". El sistema
  borra la sesión o revoca el token del celular (RNF-05) y vuelve al paso 1.
- **FA2 Iniciar con Google.** En el paso 1 presiona "Ingresar con Google" y
  sigue en CU-31 (mejora del final).

**Excepciones**

- **E1 Credenciales incorrectas:** "Email o contraseña incorrectos" (no dice
  cuál de los dos falló, para no revelar qué emails existen).
- **E2 Email sin verificar:** "Todavía no activaste la cuenta" y botón para
  reenviar el mail (CU-09 FA1).
- **E3 Cuenta bloqueada:** al quinto intento fallido seguido, la cuenta se
  bloquea (también la del Administrador) y el sistema envía un mail con el
  link "Desbloquear mi cuenta" (firmado, vence en 60 minutos). Mientras tanto
  responde "Tu cuenta está bloqueada por seguridad. Te mandamos un mail para
  desbloquearla" (RNF-06, respuesta 423). Al desbloquear, o al cambiar la
  contraseña con CU-11, el contador vuelve a 0; un ingreso correcto también lo
  reinicia (decisión de David, 15/12).
- **E4 Cuenta dada de baja:** "Esta cuenta está desactivada".

**Poscondiciones:** sesión o token válidos. Con FA1, el token queda revocado.

**RF:** RF-02 · **RNF:** RNF-05, RNF-06 · **Tablas:** `usuarios`,
`personal_access_tokens` (de Sanctum)

### CU-11 Recuperar contraseña

**Descripción:** la persona que olvidó su contraseña recibe un link por mail
para elegir una nueva.

- **Actores:** Persona sin comedor. Secundario: Servicio de correo.
- **Disparador:** presiona "Olvidé mi contraseña" en CU-10.
- **Precondiciones:** ninguna.

**Flujo principal**

1. El sistema pide el email.
2. La persona lo escribe y presiona "Enviar".
3. El sistema muestra siempre "Si el email está registrado, te mandamos un
   link" (no revela si existe) y, si existe, envía un link que vence en 60
   minutos.
4. La persona abre el link, escribe la contraseña nueva dos veces y presiona
   "Guardar".
5. El sistema valida (RN-14), guarda el hash, revoca todos los tokens de esa
   persona y muestra "Contraseña actualizada".

**Excepciones**

- **E1 Link vencido o usado:** "El link venció. Pedí uno nuevo".
- **E2 Contraseña débil:** como CU-09 E2.

**Poscondiciones:** la contraseña anterior deja de servir y los celulares con
sesión abierta deben volver a ingresar.

**RF:** RF-03 · **RN:** RN-14 · **Tablas:** `usuarios`,
`password_reset_tokens` (de Laravel)

### CU-12 Crear comedor

**Descripción:** una persona crea un comedor y queda como su Administradora.
Puede crear varios.

- **Actores:** Persona sin comedor (cualquier usuario).
- **Disparador:** en "Mis comedores" presiona "Crear comedor".
- **Precondiciones:** sesión iniciada.

**Flujo principal**

1. El sistema muestra: nombre del comedor, dirección, localidad, provincia
   (lista) y código postal (opcional).
2. La persona completa y presiona "Crear".
3. El sistema, en una transacción:
   1. Crea el comedor con la persona como propietaria.
   2. Crea su membresía activa con el rol ADMIN.
   3. Carga los turnos por defecto: Desayuno, Almuerzo, Merienda y Cena (RN-11).
   4. Carga las seis categorías de gasto por defecto (RN-17).
   5. Deja la configuración de avisos por defecto: por vencer activado con 7
      días de anticipación, menú sin confirmar activado y avisos diarios a
      las 7:00 (CU-17).
4. El sistema muestra "Se creó el comedor *nombre*" y lo deja como comedor
   activo.

**Flujos alternativos**

- **FA1 Cancelar.** Pide confirmación y vuelve sin guardar.

**Excepciones**

- **E1 Datos incompletos:** EC-3.
- **E2 Nombre repetido entre los comedores de la misma persona:** "Ya tenés
  un comedor con ese nombre".

**Poscondiciones:** existe el comedor con su administrador, turnos y
categorías iniciales.

> Corrección del prototipo de Figma: el formulario de 2024 reutilizaba los
> campos de usuario (nombre, apellido, celular). Se cambia en la Etapa 2.

**RF:** RF-04 · **RN:** RN-11, RN-17 · **Tablas:** `comedores`, `membresias`,
`membresia_roles`, `turnos`, `categorias_gasto`

### CU-13 Elegir comedor

**Descripción:** la persona elige con qué comedor trabajar. Todo lo que hace
después (stock, menús, avisos) es de ese comedor. Reemplaza a "Visualizar
comedor".

- **Actores:** Persona sin comedor (cualquier usuario con sesión).
- **Disparador:** después de iniciar sesión, o desde "Cambiar de comedor".
- **Precondiciones:** sesión iniciada.

**Flujo principal**

1. El sistema lista los comedores donde la persona tiene una membresía activa,
   con sus roles en cada uno y la cantidad de avisos sin leer.
2. La persona toca un comedor.
3. El sistema lo deja como comedor activo y muestra su inicio con los accesos
   que permiten sus roles ("¿Por dónde querés comenzar?": Stock, Menú, Avisos,
   Post-its, Gastos, Usuarios). Para quien tiene el rol Cocinero, el inicio es
   "Menú de hoy" (CU-03) [S-7].

**Flujos alternativos**

- **FA1 Un solo comedor.** Se salta los pasos 1 y 2.
- **FA2 Sin comedores.** El sistema muestra "Todavía no estás en ningún
  comedor" con los botones "Crear comedor" (CU-12) y "Unirme con un código"
  (CU-15).

**Excepciones**

- **E1 Le quitaron el acceso** mientras tenía el comedor abierto: el servidor
  responde 403 y la app vuelve al paso 1 con "Ya no tenés acceso a ese
  comedor".

**Poscondiciones:** el comedor activo queda guardado en la sesión (web) o en
el celular (app), y se envía en cada pedido a la API.

**RF:** RF-05 · **Tablas:** `membresias`, `membresia_roles`, `comedores`

### CU-14 Invitar colaborador

**Descripción:** el Administrador genera un código para que otra persona se
sume a su comedor con un rol inicial. El código se puede dictar, mandar por
WhatsApp o enviar por mail junto con un link.

- **Actores:** Administrador. Secundario: Servicio de correo.
- **Disparador:** en "Usuarios" presiona "Invitar".
- **Precondiciones:** rol ADMIN en el comedor activo.

**Flujo principal**

1. El sistema pide el rol inicial (lista de los seis roles) y, opcionalmente,
   el email de la persona.
2. El Administrador completa y presiona "Generar invitación".
3. El sistema crea una invitación con un código de 8 caracteres sin letras
   confusas (por ejemplo, `K7P2-QX9M`), de un solo uso y que vence a las **24 horas**
   (RN-15).
4. Si se cargó un email, el sistema envía un mail con el código y el link
   `https://<dominio>/unirse/<código>`.
5. El sistema muestra el código grande, con los botones "Copiar" y
   "Compartir".

**Flujos alternativos**

- **FA1 Anular una invitación.** En la lista de invitaciones pendientes
  presiona "Anular". El código deja de servir.
- **FA2 Reenviar.** Sobre una invitación pendiente con email presiona
  "Reenviar mail".

**Excepciones**

- **E1 El email ya es miembro activo del comedor:** "Esa persona ya está en
  el comedor".
- **E2 Falla el envío del mail:** la invitación queda creada y se muestra
  "No pudimos mandar el mail. Compartí el código a mano".

**Poscondiciones:** existe una invitación pendiente con vencimiento.

**RF:** RF-06 · **RN:** RN-15 · **Tablas:** `invitaciones`

### CU-15 Unirse a un comedor

**Descripción:** una persona usa un código o un link de invitación para
sumarse a un comedor.

- **Actores:** Persona sin comedor (cualquier usuario).
- **Disparador:** presiona "Unirme con un código" o abre el link del mail.
- **Precondiciones:** tener una invitación vigente. Si no tiene cuenta, el
  link la lleva primero a CU-09.

**Flujo principal**

1. El sistema pide el código (o lo toma del link).
2. La persona presiona "Unirme".
3. El sistema valida el código (RN-15) y muestra "Te invitaron a *comedor*
   como *rol*. ¿Aceptás?".
4. La persona presiona "Aceptar".
5. El sistema, en una transacción, crea la membresía activa con el rol
   inicial y marca la invitación como usada.
6. El sistema muestra el inicio del comedor (CU-13 paso 3).

**Flujos alternativos**

- **FA1 Rechazar.** En el paso 4 presiona "No, gracias". La invitación sigue
  pendiente hasta que venza.
- **FA2 Membresía dada de baja antes.** Si la persona ya había estado en ese
  comedor, se reactiva su membresía con el rol de la invitación.

**Excepciones**

- **E1 Código inexistente, vencido, usado o anulado:** "El código no es válido
  o ya venció. Pedile uno nuevo al administrador". Después de 5 códigos
  erróneos en un minuto, se bloquea un minuto (evita adivinar códigos).
- **E2 Ya es miembro activo:** "Ya estás en este comedor" y lo lleva a CU-13.

**Poscondiciones:** la persona tiene una membresía activa con un rol; la
invitación queda usada.

**RF:** RF-07 · **RN:** RN-15 · **Tablas:** `invitaciones`, `membresias`,
`membresia_roles`

### CU-16 Gestionar colaboradores y roles

**Descripción:** el Administrador ve quién participa del comedor, cambia sus
roles o les quita el acceso.

- **Actores:** Administrador.
- **Disparador:** entra a "Usuarios".
- **Precondiciones:** rol ADMIN en el comedor activo.

**Flujo principal**

1. El sistema lista a los miembros activos con nombre, email, celular y roles,
   y aparte las invitaciones pendientes.
2. El Administrador toca a una persona.
3. El sistema muestra sus datos (solo lectura) y los seis roles como casillas
   tildables, con una frase que explica cada uno.
4. El Administrador tilda o destilda roles y presiona "Guardar".
5. El sistema valida (RN-16), guarda quién hizo el cambio y muestra "Roles
   actualizados".

**Flujos alternativos**

- **FA1 Quitar del comedor.** En el paso 3 presiona "Quitar del comedor". El
  sistema pide confirmación ("*Nombre* ya no va a poder entrar a *comedor*"),
  pasa la membresía a baja y revoca sus permisos al instante. Su historial
  (movimientos, consumos, gastos) se conserva.
- **FA2 Invitar.** Desde el paso 1 presiona "Invitar" y sigue en CU-14.

**Excepciones**

- **E1 Dejar a la persona sin roles:** "Tiene que tener al menos un rol. Si no
  querés que participe, usá Quitar del comedor".
- **E2 Quitarle el rol ADMIN al propietario o quitarlo del comedor:** "El
  dueño del comedor siempre es Administrador" (RN-16).

**Poscondiciones:** la persona tiene los roles nuevos (o la membresía en baja)
y los permisos cambian en el próximo pedido que haga.

> Corrección: en la v1.0 la poscondición decía "Se crea un nuevo comedor".

**RF:** RF-08, RF-09 · **RN:** RN-16 · **RNF:** RNF-01 · **Tablas:**
`membresias`, `membresia_roles`

### CU-17 Configurar comedor (turnos y avisos)

**Descripción:** el Administrador edita los datos del comedor, define los
turnos de comida y apaga o ajusta el aviso de vencimiento.

- **Actores:** Administrador.
- **Disparador:** entra a "Configuración del comedor".
- **Precondiciones:** rol ADMIN.

**Flujo principal**

1. El sistema muestra tres solapas: Datos, Turnos y Avisos.
2. **Datos:** el Administrador corrige nombre o dirección y presiona "Guardar".
3. **Turnos:** el sistema lista los turnos con nombre, hora aproximada,
   modalidad (en el local o retiro de vianda) y orden. El Administrador agrega
   uno ("Vianda de la noche", 20:00, vianda), cambia el orden o desactiva uno.
4. **Avisos (centro de avisos del Administrador):** el Administrador prende o
   apaga, para todo el comedor, "Avisar productos por vencer" (y elige con
   cuántos días de anticipación, 1 a 30) y "Avisar menús sin confirmar", y
   elige la **hora de los avisos diarios** (por defecto 7:00). Cada persona
   puede, además, apagar los suyos en CU-25 (RN-10). Decisión de David
   (15/12).
5. El sistema guarda y muestra "Cambios guardados".

**Flujos alternativos**

- **FA1 Desactivar un turno con menús futuros.** El sistema avisa "Hay *N*
  menús programados en este turno. Se van a mantener; no vas a poder programar
  nuevos" y pide confirmación.
- **FA2 Dar de baja el comedor.** Solo el propietario. Pide escribir el
  nombre del comedor; el comedor queda inactivo (baja lógica) y deja de
  aparecer en CU-13 para todos.

**Excepciones**

- **E1 Nombre de turno repetido:** "Ya hay un turno con ese nombre".
- **E2 Quedarse sin turnos activos:** "El comedor necesita al menos un turno".

**Poscondiciones:** los turnos activos son los que se ofrecen en CU-02; los
avisos diarios (CU-07 y CU-08) salen a la hora y con la configuración
elegidas.

**RF:** RF-10, RF-15 · **RN:** RN-11 · **Tablas:** `comedores`, `turnos`

---

## Módulo Stock

### CU-18 Gestionar producto

**Descripción:** alta, modificación y baja de los productos del comedor (el
"maestro de materiales"). Cada producto tiene una sola unidad de medida.

- **Actores:** Encargado de stock, Administrador. Planificador: solo alta sin
  stock inicial (desde CU-01 FA4).
- **Disparador:** en "Stock" presiona "Nuevo producto" o toca un producto y
  luego "Editar".
- **Precondiciones:** rol con permiso.

**Flujo principal (alta)**

1. El sistema muestra: nombre **genérico, sin marca** ("Arroz largo fino"),
   categoría (Almacén, Lácteos, Carnes, Verduras, Limpieza…), unidad de medida
   (kg, g, l, ml, unidad, paquete), stock mínimo, stock inicial, fecha de
   vencimiento (opcional) y código de barras con su marca (opcionales, con
   botón de cámara en la app). Mientras se escribe el nombre, muestra los
   productos que ya empiezan así, para no cargar dos veces el mismo (RN-21).
2. La persona completa y presiona "Guardar".
3. El sistema valida, crea el producto y, si el stock inicial es mayor que 0,
   registra un movimiento de tipo *inicial* (RN-18).
4. El sistema muestra "Se creó *producto*".

**Flujos alternativos**

- **FA1 Modificar.** Puede cambiar todo menos la unidad de medida y el stock
  actual. El stock solo cambia con movimientos (CU-20). La unidad solo se puede
  cambiar si el producto todavía no tiene movimientos ni está en recetas.
- **FA2 Dar de baja.** Presiona "Dar de baja". Si el producto está en recetas
  activas, el sistema las lista y pide confirmación. El producto queda
  inactivo (baja lógica) y deja de ofrecerse.
- **FA3 Escanear.** En el paso 1 toca la cámara y sigue en CU-19.
- **FA4 Agregar o quitar un código.** En la ficha, "Marcas y códigos de
  barras" lista los códigos del producto. Se puede agregar uno (código y
  marca) o quitar uno asociado por error; el stock no cambia.
- **FA5 Unir productos duplicados (solo Administrador).** En la ficha de un
  producto cargado dos veces, elige "Unir con otro producto" y el que queda.
  Solo si tienen la misma unidad. En una transacción: el stock pasa con dos
  ajustes (uno deja en 0 el duplicado y otro suma en el que queda), queda el
  vencimiento más próximo, pasan los códigos y, en las recetas, el duplicado
  se reemplaza por el que queda (si la receta tenía los dos, se suman las
  cantidades). El duplicado queda dado de baja con su historial. No se
  deshace.

**Excepciones**

- **E1 Código de barras ya cargado en el comedor:** "Ese código ya es de
  *producto*. ¿Querés registrar un ingreso?" (lleva a CU-20).
- **E2 Stock mínimo o inicial negativo:** EC-3.

**Poscondiciones:** el producto existe con su stock y su umbral; si hubo stock
inicial, existe su primer movimiento.

**RF:** RF-11 · **RN:** RN-18, RN-19, RN-21 · **Tablas:** `productos`,
`producto_codigos`, `unidades_medida`, `categorias_producto`,
`movimientos_stock`, `receta_ingredientes` (FA5)

### CU-19 Escanear producto

**Descripción:** desde la app, la persona lee el código de barras con la
cámara. CoCo busca primero en el comedor y, si no existe, consulta Open Food
Facts **a través del servidor** para autocompletar el alta.

- **Actores:** Encargado de stock, Administrador. Secundario: Open Food Facts.
- **Disparador:** toca el ícono de cámara en "Stock" o en el alta de producto.
- **Precondiciones:** app con permiso de cámara.

**Flujo principal**

1. La app abre la cámara con el texto "Colocá el código de barras frente a la
   cámara".
2. La app (ML Kit) lee el código y lo envía al servidor.
3. El servidor busca el código entre los códigos de los productos del
   comedor. No lo encuentra.
4. El servidor busca el código en el catálogo compartido (otros comedores) y,
   si no está, en su caché de consultas. Si no está o tiene más de 30 días,
   consulta Open Food Facts y guarda la respuesta (RNF-22).
5. El sistema pregunta **"¿Qué producto es?"**: muestra lo que dice el envase
   y los productos del comedor con nombre parecido (RN-21).
6. La persona indica que es un producto nuevo. El sistema muestra el alta
   (CU-18) con nombre, marca y categoría sugerida ya completos y la leyenda
   "Datos de Open Food Facts". La persona deja el nombre genérico ("Arroz
   largo fino") y completa unidad, stock mínimo y stock inicial, y sigue en
   CU-18 paso 2. El código queda como primer código del producto, con su
   marca.

**Flujos alternativos**

- **FA1 El producto ya existe en el comedor.** En el paso 3 lo encuentra: el
  sistema muestra el producto con su stock y ofrece "Registrar ingreso"
  (CU-20) con el producto elegido y la marca de ese código ya escrita. Es el
  camino más común en el día a día.
- **FA2 Open Food Facts no lo conoce.** El paso 5 muestra solo el código
  ("No encontramos productos parecidos") con "Buscar otro producto…". Si es
  nuevo, el alta se abre con solo el código cargado: "No encontramos este
  producto. Completá los datos".
- **FA3 Escribir el código a mano.** Si la cámara no lee, la persona toca
  "Escribir código".
- **FA4 Es otra marca de un producto que ya existe.** En el paso 5 la persona
  toca el producto (por ejemplo, "Arroz largo fino"), o lo busca con "Buscar
  otro producto…" si se llama distinto. El sistema asocia el código a ese
  producto, con la marca y el nombre del envase, y abre "Registrar ingreso"
  (CU-20) con la marca ya escrita. Desde ahí, ese código abre ese producto
  (FA1). No se crea un producto nuevo y el stock sigue siendo uno solo.

**Excepciones**

- **E1 Open Food Facts no responde o limita las consultas:** se sigue como
  FA2; nunca bloquea el alta.
- **E2 Permiso de cámara denegado:** "Para escanear, permití el uso de la
  cámara" con acceso a la configuración, y se ofrece FA3.

**Poscondiciones:** igual que CU-18 o CU-20. La consulta queda en caché.

**RF:** RF-12 · **RNF:** RNF-22 · **RN:** RN-21 · **Tablas:** `productos`,
`producto_codigos`, `consultas_open_food_facts`

### CU-20 Registrar movimiento de stock

**Descripción:** registrar una entrada o salida de mercadería que no viene de
la cocina: compra, donación, ajuste de inventario o merma (vencido o roto).

- **Actores:** Encargado de stock, Administrador.
- **Disparador:** en un producto presiona "Ingreso", "Ajuste" o "Merma".
- **Precondiciones:** rol con permiso; producto activo.

**Flujo principal (ingreso)**

1. El sistema muestra: tipo (Compra o Donación), cantidad en la unidad del
   producto, fecha de vencimiento (opcional), marca (opcional; si se llegó
   escaneando, viene escrita la del código, RN-21) y observación (opcional, por
   ejemplo "donación de la parroquia").
2. La persona completa y presiona "Guardar".
3. El sistema, en una transacción, crea el movimiento con cantidad positiva y
   suma la cantidad al stock (RN-18). Si informó vencimiento, actualiza el
   vencimiento del producto (RN-19).
4. El sistema ejecuta CU-05 (puede cerrar una alerta abierta si el stock
   superó el mínimo).
5. El sistema muestra "Stock de *producto*: *nuevo saldo* *unidad*".

**Flujos alternativos**

- **FA1 Ajuste de inventario.** La persona escribe la **cantidad contada**
  (no la diferencia). El sistema calcula la diferencia con el stock registrado
  y crea un movimiento *ajuste* positivo o negativo. La observación es
  obligatoria.
- **FA2 Merma.** La persona escribe la cantidad perdida y el motivo (vencido,
  roto, otro). Se crea un movimiento negativo *merma*.
- **FA3 Ver el historial.** Desde el producto presiona "Movimientos" (CU-21).

**Excepciones**

- **E1 Salida mayor que el stock** (merma o ajuste): "Solo hay *N unidad*. El
  stock no puede quedar negativo" (RN-18).
- **E2 Cantidad cero o negativa en un ingreso:** EC-3.

**Poscondiciones:** existe el movimiento con usuario y hora; el saldo del
producto cambió exactamente en esa cantidad; las alertas de stock quedaron
evaluadas.

> **Donación de mercadería.** Se registra solo acá, como ingreso de tipo
> Donación, producto por producto (el donante va en la observación). No tiene
> valor monetario y no computa en los gastos ni en las donaciones en dinero
> (decisión de David, 15/12; S-21).

**RF:** RF-13, RF-28 · **RN:** RN-18, RN-19 · **Tablas:** `movimientos_stock`,
`productos`

### CU-21 Consultar stock e historial

**Descripción:** ver el stock del comedor y la historia de cada producto.

- **Actores:** Miembro del comedor (todos los roles).
- **Disparador:** entra a "Stock".
- **Precondiciones:** comedor activo.

**Flujo principal**

1. El sistema lista los productos activos en tarjetas: nombre, saldo con su
   unidad, un indicador (verde normal, amarillo bajo el mínimo, rojo sin
   stock) y un reloj si vence dentro de los días de aviso.
2. La persona puede buscar o filtrar por categoría, "stock bajo" o
   "por vencer". La búsqueda se actualiza mientras escribe: con cada letra
   aparecen los productos cuyo nombre o marca empiezan así (también cuenta el
   comienzo de otra palabra: "tom" trae "Puré de tomate"). En el alta de
   producto (CU-18), la misma búsqueda muestra los productos ya cargados que
   empiezan igual, para no darlos de alta dos veces.
3. Toca un producto y el sistema muestra su detalle y los últimos movimientos
   (fecha, tipo, cantidad, quién, observación), con el menú que lo originó si
   fue un consumo.

**Poscondiciones:** ninguna; es una consulta.

**RF:** RF-13, RF-14 · **Tablas:** `productos`, `movimientos_stock`

---

## Módulo Recetas, programación y cocina (flujo crítico)

La receta y la programación no tocan el stock. Recién cuando se confirma el
menú (CU-04) se descuenta todo junto. Si no se cocina, el menú queda *No
realizado* sin movimientos.

```mermaid
stateDiagram-v2
    [*] --> Programado : CU-02 programar
    Programado --> Confirmado : CU-04 confirmar (descuenta stock)
    Programado --> NoRealizado : CU-04 FA4 o CU-08 FA1 "no se cocinó"
    Programado --> Cancelado : CU-02 FA3 o FA5 quitar (planificador)
    Cancelado --> Programado : Deshacer (CU-02 FA5)
    Confirmado --> [*]
    NoRealizado --> [*]
    NoRealizado : No realizado
```

### CU-01 Gestionar receta

**Descripción:** alta, modificación y desactivación de una receta: qué se
cocina, para cuántas porciones rinde y qué ingredientes lleva. La receta no
tiene fecha; es el "molde" que después se programa.

- **Actores:** Planificador de menú, Administrador, Cocinero [S-1].
- **Disparador:** entra a Menú → Recetas.
- **Precondiciones:** rol con permiso; hay productos cargados en el comedor
  (los ingredientes salen de ahí).

**Flujo principal (crear)**

1. La persona presiona "Nueva receta".
2. El sistema muestra: nombre, rinde (porciones base), preparación u
   observaciones (opcional), la lista de ingredientes vacía y los botones
   "Agregar ingrediente", "Guardar" y "Cancelar".
3. La persona completa nombre y rinde.
4. Presiona "Agregar ingrediente", busca un producto del comedor y escribe la
   cantidad para el rinde base. La unidad se completa sola con la del producto
   [S-3].
5. Repite el paso 4 por cada ingrediente. Puede quitar una línea con la "X".
6. Presiona "Guardar".
7. El sistema valida (RN-02) y muestra "La receta *nombre* fue guardada".

**Flujos alternativos**

- **FA1 Modificar.** Desde el listado elige una receta y presiona "Editar";
  sigue en el paso 3. Los cambios afectan a los menús todavía no confirmados,
  **incluido el de hoy** si aún no se confirmó; los confirmados guardaron su
  propia copia (RN-03). El Cocinero también puede hacerlo, pero desde Recetas:
  la pantalla de confirmación (CU-04) no modifica la receta, solo las
  cantidades usadas ese día (decisión de David, 15/12).
- **FA2 Desactivar.** Presiona "Desactivar". Si la receta tiene menús futuros
  programados, el sistema dice cuántos y pregunta si continuar (esos menús se
  mantienen; el planificador decide si los quita con CU-02 FA5). La receta deja
  de ofrecerse, pero no se borra.
- **FA3 Cancelar.** Pide confirmación y vuelve sin guardar.
- **FA4 Ingrediente que no existe.** En el paso 4 presiona "Crear producto" y
  se ejecuta CU-18 con stock inicial 0. Vuelve al paso 4 con el producto
  elegido.

**Excepciones**

- **E1 Datos inválidos:** nombre vacío, rinde ≤ 0, receta sin ingredientes o
  cantidad ≤ 0 (EC-3).
- **E2 Nombre repetido en el comedor:** "Ya existe una receta con ese nombre".

**Poscondiciones:** la receta queda activa y disponible para programar (CU-02)
o para elegir como cambio en cocina (CU-04 FA2).

**RF:** RF-16 · **RN:** RN-02, RN-03 · **Tablas:** `recetas`,
`receta_ingredientes`

### CU-02 Programar menú

**Descripción:** asignar una receta a uno o varios días con un turno y una
cantidad de porciones previstas, con un único formulario. El sistema estima la
mercadería necesaria y la compara con el stock.

- **Actores:** Planificador de menú, Administrador.
- **Disparador:** en Menú → Calendario presiona "Programar" o toca un día.
- **Precondiciones:** rol con permiso; existe al menos una receta activa y un
  turno activo.

**Flujo principal**

1. El sistema muestra el calendario del mes con lo programado por día y turno.
2. La persona toca un día (o presiona "Programar").
3. El sistema muestra el formulario: receta, turno, porciones previstas, fecha
   desde, fecha hasta (igual a desde si es un solo día) y los días de la semana
   de lunes a domingo, todos tildados. Ejemplos: un día (desde = hasta); todo
   febrero (1/2 al 28/2, todos tildados); todos los lunes de marzo (1/3 al
   31/3, solo lunes) [S-6].
4. La persona completa el formulario. El sistema muestra cuántos días se van a
   programar ("Se van a programar 7 almuerzos").
5. El sistema calcula por ingrediente la cantidad necesaria (RN-04) sumada
   para todas las fechas y la muestra junto al stock actual con un semáforo:
   verde alcanza, amarillo alcanza pero queda bajo el mínimo, rojo no alcanza.
6. La persona presiona "Guardar".
7. El sistema, en una transacción, guarda la programación (la "regla" con sus
   parámetros) y crea un menú en estado Programado por cada fecha del rango que
   cae en un día tildado (RN-12). Muestra "Se programaron *N* días".

**Flujos alternativos**

- **FA1 Choque con menús existentes.** En el paso 6 hay fechas que ya tienen
  menú en ese turno. El sistema las lista ("Ya hay menú en 2 de esas fechas:
  lunes 21/12 Guiso, miércoles 23/12 Fideos") y ofrece "Reemplazarlos",
  "Saltear esas fechas" y "Cancelar". Solo se reemplazan menús en estado
  Programado: el reemplazado pasa a Cancelado. Los Confirmados y No realizados
  nunca se tocan y siempre se saltean (RN-05, RN-11).
- **FA2 Modificar un día.** La persona toca un menú del calendario y cambia
  receta o porciones. Solo si está en Programado.
- **FA3 Quitar un día.** Toca un menú futuro en Programado y presiona
  "Quitar". Confirma y el menú pasa a Cancelado (borrado lógico).
- **FA4 Faltante (semáforo rojo).** Se permite guardar igual y se ofrece
  "Avisar al encargado de stock", que crea un aviso manual con la lista de
  faltantes [S-5].
- **FA5 Quitar un menú de varios días (borrado masivo).** Para corregir un
  error de carga, con las protecciones de RN-13:
  1. Toca un menú y presiona "Quitar de varios días".
  2. El sistema ofrece el alcance: "Solo este día", "Toda esta carga" (los días
     que nacieron juntos en el paso 7) o "Todos los días futuros con esta
     receta y turno".
  3. El sistema lista las fechas y el total: "Se van a quitar 22 menús de
     Arroz con pollo (Almuerzo), del 01/02 al 28/02". Las fechas pasadas y los
     menús que no están en Programado no aparecen y no se tocan.
  4. La persona escribe el número (22) para habilitar "Quitar" y lo presiona.
  5. El sistema pasa esos menús a Cancelado con quién, cuándo y un mismo
     identificador de lote, y muestra "Se quitaron 22 menús" con "Deshacer"
     [S-18].
  6. Si presiona "Deshacer", el sistema vuelve a Programado exactamente los
     menús de ese lote, salvo los días que mientras tanto se volvieron a
     programar (se informa cuáles).

**Excepciones**

- **E1 Datos inválidos:** porciones ≤ 0, desde posterior a hasta, fecha
  pasada, fecha posterior al 31/12 del año en curso, o ningún día tildado
  (RN-12).
- **E2 Ninguna fecha generada:** el rango no contiene ningún día tildado ("Del
  1/3 al 3/3 no hay ningún lunes").
- **E3 Receta o turno desactivado por otra persona mientras se programaba:**
  el sistema avisa y vuelve al paso 3.

**Poscondiciones:** existen menús en Programado visibles en el calendario
(CU-22) y en "Menú de hoy" (CU-03) el día correspondiente. El stock no cambia.

**RF:** RF-17, RF-18, RF-20 · **RN:** RN-04, RN-05, RN-11, RN-12, RN-13 ·
**Tablas:** `programaciones`, `menus_programados`, `recetas`, `turnos`

### CU-22 Ver calendario de menús

**Descripción:** ver qué se cocina cada día y turno del mes.

- **Actores:** Miembro del comedor.
- **Disparador:** entra a Menú → Calendario.
- **Precondiciones:** comedor activo.

**Flujo principal**

1. El sistema muestra el mes actual. Cada día lista sus turnos con la receta y
   un color por estado: Programado (azul), Confirmado (verde), No realizado
   (gris), Sin confirmar (naranja: fecha pasada todavía en Programado) y
   Cambiado (ícono ↺ si la receta cocinada no fue la planificada).
2. La persona cambia de mes con flechas (solo hasta diciembre del año en
   curso) o filtra por turno.
3. Toca un menú y el sistema muestra su detalle; si es de hoy, lleva a CU-03.

**Flujos alternativos**

- **FA1 Con permiso de planificación** aparecen los botones de CU-02.

**Poscondiciones:** ninguna; es una consulta.

**RF:** RF-19 · **Tablas:** `menus_programados`, `consumos`

### CU-03 Ver menú del día

**Descripción:** pantalla de entrada del cocinero. Muestra lo que hay que
cocinar hoy con las cantidades escaladas y la disponibilidad de cada
ingrediente. Es la puerta a CU-04.

- **Actores:** Miembro del comedor (las acciones, solo Cocinero, Planificador
  y Administrador).
- **Disparador:** toca "Menú de hoy" en el inicio del comedor. Para el rol
  Cocinero es la primera pantalla [S-7].
- **Precondiciones:** comedor activo. "Hoy" es la fecha en la zona horaria
  America/Argentina/Buenos_Aires (RNF-19).

**Flujo principal**

1. El sistema busca los menús de hoy del comedor en estado distinto de
   Cancelado.
2. Muestra, por turno: receta, porciones previstas, estado y la lista de
   ingredientes con cantidad escalada (RN-04), stock actual e indicador verde
   / amarillo / rojo, y el reloj de "por vencer" (CU-07 FA4).
3. Si la persona puede cocinar y el estado es Programado, muestra "Cocinar
   este menú", "Cambiar menú" y "No se cocina hoy", que inician CU-04 en su
   flujo correspondiente.

**Flujos alternativos**

- **FA1 No hay nada programado hoy.** "No hay menú programado para hoy" y,
  con permiso de cocina, "Elegir receta" (CU-04 FA3).
- **FA2 Ya confirmado.** Muestra el consumo registrado (quién, hora, porciones
  reales y cantidades descontadas), sin botones de acción (RN-06).
- **FA3 Otro día.** Flechas a ayer o mañana. Puede confirmar un día pasado que
  quedó en Programado (CU-04 FA5).

**Excepciones**

- **E1 Sin conexión.** Muestra la última versión descargada con la leyenda
  "Sin conexión, datos de HH:MM" y deshabilita las acciones [S-8].

**Poscondiciones:** ninguna; es una consulta.

**RF:** RF-21 · **RN:** RN-04 · **Tablas:** `menus_programados`,
`receta_ingredientes`, `productos`

### CU-04 Confirmar menú (núcleo del flujo)

**Descripción:** se registra lo que realmente se cocinó: se usa el menú
programado o se cambia, se ajustan porciones y cantidades reales, y se
confirma. Al confirmar, el sistema descuenta el stock en una sola operación y
dispara las alertas.

- **Actores:** Cocinero, Planificador de menú, Administrador. Secundario:
  Sistema.
- **Disparador:** en CU-03 presiona "Cocinar este menú".
- **Precondiciones:** rol con permiso; menú en estado Programado; conexión a
  internet [S-8].

**Flujo principal (usar el menú programado)**

1. El sistema muestra la receta con: porciones a cocinar (precargadas con las
   previstas) y, por ingrediente, la cantidad teórica escalada, un campo
   "cantidad real" (precargado con la teórica, solo se puede bajar) y el stock
   actual. Botones: "X" por línea, "Confirmar" y "Volver".
2. El cocinero escribe las porciones reales.
3. El sistema recalcula la cantidad teórica (RN-04) y actualiza la real solo
   en las líneas que el cocinero no tocó.
4. El cocinero corrige, si hace falta, la cantidad real de algún ingrediente,
   **solo hacia abajo** (usó 6 kg de arroz en lugar de 7,2). Si quiere usar
   más, aumenta las porciones del paso 2 y el sistema recalcula todo (RN-20).
   Si usó otro producto o agregó algo, sigue FA7.
5. Presiona "Confirmar".
6. El sistema muestra un resumen: "Se van a descontar: Arroz 9 kg, Pollo 10,8
   kg…" y las líneas que van a quedar bajo el mínimo. Botones "Aceptar" y
   "Cancelar". Usar menos de lo que pide la receta no pide motivo ni genera
   aviso (RN-08).
7. El cocinero presiona "Aceptar". La app envía la confirmación con un
   identificador único generado en el celular (RN-07).
8. El sistema, en **una única transacción** (RN-07):
   1. Bloquea el menú y verifica que siga en Programado.
   2. Crea el consumo (porciones reales, quién, cuándo, identificador) y una
      línea por ingrediente con cantidad teórica y real (más una línea por
      reemplazo o agregado de FA7, sin teórica).
   3. Por cada línea con cantidad real > 0, descuenta del stock lo que haya y
      crea el movimiento de tipo *consumo*. Si la real supera el stock, el
      stock queda en 0 y el excedente se guarda como cantidad sin stock (E1).
   4. Pasa el menú a Confirmado (en pantalla: "Cocinado · stock descontado").
   5. Si se marcó "Guardar como receta nueva" (FA7), crea esa receta.
9. Después de grabar, el sistema ejecuta CU-05 para cada producto descontado;
   si el menú se cocinó sin programación (FA3), CU-06; y si hubo reemplazos o
   agregados (FA7), el aviso "Cambio de ingredientes" a Planificación.
10. Muestra "Menú cocinado. Se descontó el stock." y vuelve a CU-03 FA2.

**Flujos alternativos**

- **FA1 Quitar un ingrediente.** En el paso 4 quita una línea con la "X" (la
  real queda en 0). Quitar un ingrediente no pide motivo (RN-08). Si se
  cocinó un plato distinto, se usa FA2; si se usó otro producto o se agregó
  algo, FA7.
- **FA2 Cambiar la receta del día.** Desde CU-03 presiona "Cambiar menú" (el
  caso típico: falta un ingrediente). El sistema muestra las recetas activas
  con un indicador de si alcanza el stock para las porciones previstas. El
  cocinero elige una y escribe el motivo (obligatorio: "faltó un
  ingrediente", "llegó una donación", "otro" + texto). El sistema guarda la
  receta original y la nueva, quién cambió y por qué, **envía el aviso de
  cambio en ese momento** (CU-06) y sigue en el paso 1 con la receta nueva.
- **FA3 Cocinar sin menú programado.** Desde CU-03 FA1 el cocinero elige una
  receta y un turno libre. El sistema crea un menú para hoy marcado "no
  planificado" (sin programación de origen) y sigue en el paso 1. Al confirmar
  se ejecuta CU-06.
- **FA4 No se cocina hoy.** Desde CU-03 presiona "No se cocina hoy" y escribe
  el motivo (obligatorio). El sistema pide confirmación, pasa el menú a *No
  realizado*, no toca el stock y ejecuta CU-06.
- **FA5 Confirmar un día pasado.** Desde CU-03 FA3 o desde el aviso de CU-08,
  Cocinero o Planificador pueden confirmar menús de hasta 7 días atrás; los
  más viejos, solo el Administrador [S-9]. El consumo guarda la fecha del menú
  y, aparte, la fecha y hora reales de la confirmación. Los movimientos de
  stock llevan la hora real.
- **FA6 Volver.** Antes del paso 7 presiona "Volver". No se guarda nada
  [S-10].
- **FA7 Usé otro o agregué un producto** (decisión de David, 17/12). En el
  paso 4:
  - **"Usé otro"** en un ingrediente (no hay pollo, se usó carne): elige el
    producto del stock y escribe cuánto usó. El ingrediente reemplazado pasa a
    0, salvo que se haya usado una parte (reemplazo parcial). La receta **no
    cambia**: el reemplazo vale solo para ese día.
  - **"Agregar un producto"** que la receta no tenía: elige el producto y la
    cantidad.
  - En el resumen (paso 6), la casilla opcional **"Guardar como receta
    nueva"**, con un nombre propuesto ("Arroz con pollo" → "Arroz con
    carne"): la receta nueva lleva lo que se usó de verdad, para las
    porciones cocinadas. Si el nombre ya existe, no se confirma nada y se pide
    otro (todo o nada).
  - El stock baja del producto usado; el movimiento dice "(en lugar de
    Pollo)" o "(agregado)". Después de grabar se avisa a Planificación:
    "Marta cocinó el Almuerzo del martes 16/03 (Arroz con pollo) con Carne en
    lugar de Pollo y agregó Cebolla" (RN-20).

**Excepciones**

- **E1 Stock insuficiente.** En el paso 6, para algún producto la cantidad
  real supera el stock registrado. El sistema lo marca en rojo y ofrece:
  (a) corregir la cantidad, o (b) "Confirmar igual": el stock queda en 0, la
  diferencia se guarda como *cantidad sin stock* y se avisa al Encargado de
  stock para que regularice (por ejemplo, cargar una donación que nadie
  registró) [S-11].
- **E2 Otra persona ya confirmó.** En el paso 8.1 el menú ya no está en
  Programado. No se descuenta nada: "Este menú ya fue confirmado por *Nombre*
  a las HH:MM" (RN-06).
- **E3 Se cortó la conexión antes de la respuesta.** La app conserva lo
  cargado y ofrece "Reintentar" con el **mismo** identificador. Si el servidor
  ya lo había grabado, responde con el consumo existente sin descontar de
  nuevo (RN-07).
- **E4 Permiso revocado** mientras tenía la pantalla abierta: EC-1.
- **E5 Datos inválidos:** porciones ≤ 0, cantidades negativas o una cantidad
  real mayor que la teórica: "Para usar más, aumentá las porciones" (EC-3,
  RN-20). En FA7: un producto de otro comedor o dado de baja, un reemplazo de
  algo que no está en la receta, o un reemplazo o agregado sin cantidad.

**Poscondiciones (FP):** menú en Confirmado; consumo con líneas teórica y
real; stock actualizado con un movimiento por producto; alertas evaluadas. Con
FA2, FA3 o FA4, además existe un aviso de cambio de menú. Con FA4 el menú queda en No realizado y el stock sin cambios.

**RF:** RF-22, RF-23 · **RN:** RN-04, RN-06, RN-07, RN-08, RN-20 · **RNF:** RNF-09,
RNF-10 · **Tablas:** `menus_programados`, `consumos`, `consumo_detalles`,
`movimientos_stock`, `productos`

### CU-05 Generar alerta de stock bajo

**Descripción:** después de cada salida o ajuste de stock, el sistema revisa
si el producto quedó en o por debajo de su mínimo, o sin stock, y avisa.

- **Actores:** Sistema. Destinatarios: Encargado de stock, Planificador de
  menú y Administrador.
- **Disparador:** CU-04 paso 9, CU-20 paso 4 (o cualquier cambio de stock).
- **Precondiciones:** se registró un movimiento para un producto del comedor.

**Flujo principal**

1. El sistema lee el stock actualizado y el mínimo del producto.
2. Si stock ≤ mínimo y stock > 0, crea una alerta *Stock bajo*: "Quedan 1 kg
   de Arroz (mínimo 5 kg)".
3. Si stock = 0, crea una alerta *Sin stock*: "No queda Pollo".
4. Agrega las próximas programaciones (7 días) que usan ese producto: "Se
   necesita para: Arroz con pollo (miércoles 23/12)".
5. Entrega la alerta en la bandeja de avisos de cada destinatario que no la
   haya desactivado (RN-10).

**Flujos alternativos**

- **FA1 Ya hay una alerta abierta para ese producto:** no se crea otra; se
  actualizan su texto y su tipo (por ejemplo, de Stock bajo a Sin stock) y
  vuelve a quedar como no leída (RN-09).
- **FA2 El stock vuelve sobre el mínimo** (por un ingreso): el sistema cierra
  la alerta abierta.
- **FA3 Producto con mínimo 0:** solo se avisa cuando llega a 0.

**Excepciones**

- **E1 Falla el envío push (cuando exista, CU-32):** la alerta queda en la
  bandeja y el push se reintenta. Nunca bloquea la confirmación del menú.

**Poscondiciones:** como máximo una alerta de stock abierta por producto.

**RF:** RF-14 · **RN:** RN-09, RN-10 · **Tablas:** `notificaciones`,
`notificacion_destinatarios`, `preferencias_notificacion`

### CU-06 Notificar cambio de menú

**Descripción:** cuando lo cocinado no coincide con lo programado, el sistema
avisa al equipo qué cambió y por qué.

- **Actores:** Sistema. Destinatarios: Planificador, Encargado de stock,
  Cocinero y Administrador, salvo quien generó el cambio.
- **Disparador:** CU-04 FA2 (al cambiar la receta), FA3 (cocinar sin
  programación) o FA4 (no se cocina) (RN-08).
- **Precondiciones:** la operación de CU-04 se guardó.

**Flujo principal**

1. El sistema arma el aviso: fecha y turno, menú programado, menú real (o "no
   se cocinó"), porciones previstas y reales, motivo y quién lo hizo.
2. Lo entrega en la bandeja de cada destinatario (RN-10).

**Flujos alternativos**

- **FA1 Nota para el equipo.** Después de confirmar, la app ofrece "¿Querés
  dejar una nota al equipo?" y abre CU-26 con el texto precargado [S-12].

**Excepciones:** **E1** como CU-05 E1.

**Poscondiciones:** el aviso queda en la bandeja de los destinatarios y el
calendario marca ese día como Cambiado.

**RF:** RF-22 · **RN:** RN-08, RN-10 · **Tablas:** `notificaciones`,
`notificacion_destinatarios`

### CU-07 Avisar productos por vencer

**Descripción:** si un producto tiene fecha de vencimiento cargada, el sistema
avisa unos días antes para que se use primero. No hay control por lote.

- **Actores:** Sistema (tarea diaria). Destinatarios: Encargado de stock,
  Cocinero, Planificador y Administrador.
- **Disparador:** todos los días a la hora de avisos del comedor (por defecto
  7:00, hora de Buenos Aires; CU-17) [S-15].
- **Precondiciones:** el comedor tiene el aviso activado.

**Flujo principal**

1. Por cada comedor con el aviso activo, el sistema busca los productos con
   stock > 0 cuya fecha de vencimiento cae dentro de los próximos *N* días
   (N configurable, 7 por defecto).
2. Crea un único aviso diario por comedor: "Por vencer: Leche 6 l (vence el
   18/12), Yogur 10 u (vence el 20/12)".
3. Si alguno ya venció, lo lista aparte ("Vencidos: …") para que el Encargado
   de stock registre la merma (CU-20 FA2).
4. Lo entrega a cada destinatario que no lo haya desactivado (RN-10).

**Flujos alternativos**

- **FA1 Apagar para el comedor:** CU-17 paso 4.
- **FA2 Apagar solo para mí:** CU-25.
- **FA3 Nada por vencer:** no se envía nada ese día.
- **FA4 Ayuda al planificar:** en CU-02 y CU-03 los ingredientes por vencer
  llevan un reloj.

**Poscondiciones:** como máximo un aviso de vencimiento por comedor y día.

**RF:** RF-15 · **RN:** RN-10, RN-19 · **Tablas:** `productos`, `comedores`,
`notificaciones`

### CU-08 Avisar menú sin confirmar

**Descripción:** si un menú de un día pasado sigue sin confirmar, el sistema
pregunta si se cocinó, para que el stock no quede desactualizado por un
olvido.

- **Actores:** Sistema (tarea diaria). Destinatarios: Cocinero, Planificador y
  Administrador.
- **Disparador:** todos los días a la hora de avisos del comedor (por defecto
  7:00), revisando los días anteriores [S-17]. No corre si el Administrador
  apagó este aviso (CU-17).
- **Precondiciones:** existe al menos un menú de fecha pasada en Programado.

**Flujo principal**

1. El sistema busca, por comedor, los menús de fechas pasadas en Programado.
2. Crea o actualiza un aviso por menú: "El menú Arroz con pollo (almuerzo,
   lunes 21/12) no se confirmó. ¿Se cocinó?" con "Sí, confirmar" y "No se
   cocinó".
3. Lo entrega a cada destinatario que no lo haya desactivado (RN-10).
4. Una persona con permiso presiona "Sí, confirmar" y se ejecuta CU-04 FA5.
5. Al confirmarse o marcarse No realizado, el sistema cierra el aviso para
   todos.

**Flujos alternativos**

- **FA1 No se cocinó.** Presiona "No se cocinó" y se ejecuta CU-04 FA4.
- **FA2 Sigue sin respuesta.** El aviso se repite cada día hasta el día 7
  [S-9]. Desde el día 8 solo el Administrador puede resolverlo y el aviso le
  queda solo a él.

**Poscondiciones:** cada menú pasado termina Confirmado o No realizado;
mientras tanto el calendario lo marca "Sin confirmar".

**RF:** RF-24 · **RN:** RN-05, RN-10 · **Tablas:** `menus_programados`,
`notificaciones`

---

## Módulo Comunicación

### CU-23 Ver avisos

**Descripción:** la bandeja de avisos del comedor activo: automáticos (stock,
vencimiento, cambio de menú, menú sin confirmar) y manuales.

- **Actores:** Miembro del comedor.
- **Disparador:** toca la campana (que muestra la cantidad sin leer).
- **Precondiciones:** comedor activo.

**Flujo principal**

1. El sistema lista los avisos de la persona en ese comedor, primero los no
   leídos, con ícono por tipo, título, fecha y hora.
2. La persona toca un aviso; el sistema muestra el detalle y lo marca como
   leído.
3. Si el aviso se refiere a un producto o a un menú, ofrece ir a él (CU-21,
   CU-03 o CU-04 FA5).

**Flujos alternativos**

- **FA1 Marcar todos como leídos.**
- **FA2 Avisos de otros comedores.** El selector de comedor (CU-13) muestra
  cuántos avisos sin leer hay en cada uno.

**Poscondiciones:** los avisos abiertos quedan como leídos para esa persona
(no para las demás).

**RF:** RF-25 · **Tablas:** `notificaciones`, `notificacion_destinatarios`

### CU-24 Enviar aviso manual

**Descripción:** una persona avisa algo puntual a todo el comedor, a un rol o a una persona
("Mañana no hay gas, cocinamos en la parroquia"). No es un chat: no hay
respuestas.

- **Actores:** Miembro del comedor, salvo Solo lectura.
- **Disparador:** en Avisos presiona "Nuevo aviso".
- **Precondiciones:** rol con permiso.

**Flujo principal**

1. El sistema pide asunto, mensaje y destinatarios: todo el comedor, uno o
   más roles, o una o más personas puntuales (decisión de David, 15/12).
2. La persona completa y presiona "Enviar".
3. El sistema crea el aviso de tipo manual y lo reparte a cada miembro activo
   que cumpla el filtro, salvo a quien lo envía.
4. Muestra "Aviso enviado a *N* personas".

**Excepciones**

- **E1 Asunto o mensaje vacío o demasiado largo:** EC-3.

**Poscondiciones:** cada destinatario tiene el aviso sin leer.

**RF:** RF-25 · **Tablas:** `notificaciones`, `notificacion_destinatarios`

### CU-25 Gestionar mi perfil y mis avisos

**Descripción:** cada persona edita sus datos y elige, comedor por comedor,
qué avisos automáticos quiere recibir. Reemplaza a "Modificar usuario" de la
v1.0 en lo que hace la propia persona.

- **Actores:** Miembro del comedor.
- **Disparador:** entra a "Mi perfil".
- **Precondiciones:** sesión iniciada.

**Flujo principal**

1. El sistema muestra nombre, apellido, celular y email, y debajo, para el
   comedor activo, un interruptor por cada aviso automático que le corresponde
   por sus roles (todos encendidos por defecto).
2. La persona corrige sus datos o apaga un aviso y presiona "Guardar".
3. El sistema guarda solo las diferencias respecto del valor por defecto
   (RN-10) y muestra "Cambios guardados".

**Flujos alternativos**

- **FA1 Cambiar la contraseña.** Pide la actual y la nueva dos veces (RN-14);
  revoca los tokens de los otros celulares.
- **FA2 Cambiar el email.** Se envía un link de verificación al email nuevo;
  hasta que se confirme, sigue valiendo el anterior.
- **FA3 Aviso de vencimiento apagado por el administrador.** El interruptor
  aparece deshabilitado con la leyenda "Desactivado para todo el comedor".

**Excepciones**

- **E1 Email ya usado por otra cuenta:** "Ese email ya está registrado".

**Poscondiciones:** los datos y preferencias quedan actualizados; los avisos
apagados dejan de llegarle desde el próximo evento.

**RF:** RF-15, RF-34 · **RN:** RN-10, RN-14 · **Tablas:** `usuarios`,
`preferencias_notificacion`

### CU-26 Usar el tablero de post-its

**Descripción:** un tablero por comedor con notas cortas que quedan pegadas a
la vista de todos ("El jueves viene el camión de la donación") hasta que se
archivan o vencen.

- **Actores:** Miembro del comedor (publicar: todos salvo Solo lectura).
- **Disparador:** entra a "Post-its".
- **Precondiciones:** comedor activo.

**Flujo principal**

1. El sistema muestra los post-its vigentes del comedor (no archivados y no
   vencidos) que son para todos o para alguno de los roles de la persona,
   ordenados del más nuevo al más viejo, con su color y autor. Quien lo
   escribió lo sigue viendo aunque no tenga ese rol, y el Administrador ve
   todos (es quien ordena el tablero).
2. La persona presiona "Nuevo post-it".
3. El sistema pide texto (hasta 300 caracteres), color, para quién (todos o
   un rol) y "mostrar hasta" (opcional).
4. La persona completa y presiona "Pegar".
5. El sistema lo guarda y lo muestra arriba del tablero.

**Flujos alternativos**

- **FA1 Archivar.** El autor o el Administrador presiona "Sacar del tablero".
  El post-it se archiva (no se borra).
- **FA2 Llega desde CU-06.** Después de cambiar la receta o marcar "No se
  cocina" (y, en la web, al confirmar un menú cambiado), el sistema pregunta
  "¿Querés dejar una nota al equipo?" y abre el formulario con el texto
  precargado ("Almuerzo del 16/03: no se cocinó Guiso. Motivo: Corte de
  gas"), que la persona puede cambiar antes de pegar.

**Excepciones**

- **E1 Texto vacío o "mostrar hasta" en el pasado:** EC-3.

**Poscondiciones:** el post-it queda visible para su público hasta que se
archive o venza.

**RF:** RF-26 · **Tablas:** `postits`

---

## Módulo Gastos y reportes

### CU-27 Registrar gasto o donación

**Descripción:** carga simple de un gasto o de una donación **en dinero**, pensada
para gente con poca experiencia con planillas.

- **Actores:** Encargado de gastos, Administrador.
- **Disparador:** en Gastos presiona "Cargar gasto" o "Cargar donación".
- **Precondiciones:** rol ADMIN o GASTOS.

**Flujo principal (gasto)**

1. El sistema muestra: fecha (hoy por defecto), categoría (lista corta del
   comedor), monto en pesos, descripción (opcional) y foto del ticket
   (opcional, con la cámara en la app).
2. La persona completa y presiona "Guardar".
3. El sistema guarda el gasto con quién lo cargó y muestra "Gasto guardado.
   Este mes llevan gastados $ *total*".

**Flujos alternativos**

- **FA1 Donación en dinero.** Pide fecha, monto, donante (opcional) y
  descripción; no lleva categoría ni foto (las categorías son de los
  gastos). Se guarda como donación, separada de los gastos, y muestra
  "Donación guardada".
- **FA2 Donación en mercadería.** No se carga acá: el sistema muestra "La
  mercadería donada se carga en Stock, como ingreso de tipo Donación" y ofrece
  ir a CU-20. No tiene valor monetario y no computa en el resumen (S-21).
- **FA3 Corregir o borrar.** Quien lo cargó o el Administrador puede editar o
  borrar un registro con fecha de hasta **un mes atrás** (por ejemplo, el
  16/03 se pueden tocar los registros desde el 16/02). Los más viejos quedan
  cerrados [S-20].

**Excepciones**

- **E1 Monto vacío o ≤ 0 en un gasto:** EC-3.
- **E2 Fecha futura:** "La fecha no puede ser posterior a hoy".
- **E3 Fecha de un mes cerrado:** tampoco se cargan registros con fecha de
  más de un mes atrás (la misma regla que FA3): "La fecha es de un mes ya
  cerrado. Se cargan registros desde el *dd/mm/aaaa*".
- **E4 Gasto sin categoría:** "Elegí una categoría". Solo se ofrecen las
  activas.
- **E5 Foto inválida:** solo JPG, PNG o WebP de hasta 5 MB (SEG-13). La app
  achica la foto antes de subirla.
**Poscondiciones:** el registro suma al resumen del mes de su fecha, en
gastos o en donaciones según su tipo.

**RF:** RF-27, RF-28 · **RN:** RN-17 · **Tablas:** `gastos`,
`categorias_gasto`

### CU-28 Gestionar categorías de gasto

**Descripción:** el Administrador renombra, agrega o desactiva las categorías
de gasto de su comedor.

- **Actores:** Administrador.
- **Disparador:** en Gastos → Categorías.
- **Precondiciones:** rol ADMIN.

**Flujo principal**

1. El sistema lista las categorías del comedor (al crearlo vienen seis:
   Alimentos; Gas y servicios; Limpieza e higiene; Utensilios y equipamiento;
   Transporte; Otros).
2. El Administrador agrega una, cambia un nombre o desactiva una.
3. El sistema guarda y muestra "Categorías actualizadas".

**Excepciones**

- **E1 Nombre repetido:** "Ya existe esa categoría".
- **E2 Desactivar la última categoría activa:** no se permite.

**Poscondiciones:** las categorías activas son las que se ofrecen en CU-27.
Una categoría desactivada sigue apareciendo en los meses donde tuvo gastos.

**RF:** RF-29 · **RN:** RN-17 · **Tablas:** `categorias_gasto`

### CU-29 Ver gastos del mes

**Descripción:** resumen mes a mes de lo gastado por categoría y, aparte, de
lo donado.

- **Actores:** Encargado de gastos, Administrador.
- **Disparador:** entra a Gastos.
- **Precondiciones:** rol ADMIN o GASTOS (Solo lectura no lo ve).

**Flujo principal**

1. El sistema muestra el mes en curso con dos totales grandes: **Gastado** y
   **Donado** (nunca sumados entre sí).
2. Debajo, el total gastado por categoría con una barra simple, y la lista de
   registros del mes.
3. La persona cambia de mes con flechas.

**Flujos alternativos**

- **FA1 Exportar.** Descarga el mes en Excel (XLSX) o CSV (formato en
  `07-interfaces.md`, 3.2).
- **FA2 Corregir desde la lista.** Cada registro que todavía se puede tocar
  muestra "Corregir" y "Borrar" (CU-27 FA3).

**Poscondiciones:** ninguna; es una consulta calculada en el momento (no se
guardan totales).

**RF:** RF-30 · **Tablas:** `gastos`, `categorias_gasto`

### CU-30 Emitir reporte de stock

**Descripción:** listado del stock con filtros y exportación.

- **Actores:** Miembro del comedor; exportar: Encargado de stock y
  Administrador.
- **Disparador:** en Stock presiona "Reporte".
- **Precondiciones:** comedor activo.

**Flujo principal**

1. El sistema muestra los filtros: categoría, solo stock bajo, solo por
   vencer, y un rango de fechas para los movimientos.
2. La persona elige filtros y presiona "Ver".
3. El sistema muestra por producto: stock actual, mínimo, vencimiento,
   ingresos y consumos del período, y diferencias sin stock registradas.

**Flujos alternativos**

- **FA1 Exportar.** "Descargar Excel" (XLSX) o "CSV", con los mismos filtros
  que se están viendo (formato en `07-interfaces.md`, 3.1). Solo Encargado
  de stock y Administrador; los demás ven el reporte pero no los botones.

**Notas:** sin fechas, el período es del 1 del mes en curso hasta hoy. Stock,
mínimo, estado y vencimiento son los de hoy; el resto es del período.

**Poscondiciones:** ninguna.

**RF:** RF-31 · **Tablas:** `productos`, `movimientos_stock`,
`consumo_detalles`

---

## Mejoras al final del plan

### CU-31 Iniciar sesión con Google

**Descripción:** la persona entra con su cuenta de Google. Google actúa como
servidor de identidad (OpenID Connect sobre OAuth 2.0); CoCo no ve la
contraseña de Google.

- **Actores:** Persona sin comedor. Secundario: Google.
- **Disparador:** presiona "Ingresar con Google" (CU-10 FA2) o, en la web,
  "Registrarse con Google" en el registro.
- **Precondiciones:** el servidor tiene `GOOGLE_CLIENT_ID`; si no, el botón no
  aparece.

**Flujo principal**

1. La app abre el selector de cuentas de Google del celular (Credential
   Manager); la web muestra el botón oficial de Google.
2. La persona elige su cuenta y acepta.
3. El servidor verifica el token de Google (SEG-32) y elige la cuenta de
   CoCo: la que ya tiene ese identificador de Google; si no, la que tiene ese
   email (y la vincula); si no hay ninguna, crea una sin contraseña y con el
   email verificado.
4. Sigue en CU-10 paso 4.

**Flujos alternativos**

- **FA1 Ya tenía cuenta con contraseña.** En el paso 3 se usa su cuenta, con
  sus comedores y roles. Puede seguir entrando de las dos formas.
- **FA2 Cuenta creada con Google quiere una contraseña.** Usa "Me olvidé la
  contraseña" (CU-11) y elige una.

**Excepciones:** **E1** la persona cierra el selector de Google: vuelve a
CU-10 sin cambios ni mensajes. **E2** el token no es válido (vencido, de otra
aplicación, firma alterada): "No pudimos verificar tu cuenta de Google".
**E3** la cuenta está bloqueada (CU-10 E3) o dada de baja (CU-10 E4): mismo
mensaje que en el ingreso con contraseña.

**Poscondiciones:** sesión o token válidos, igual que CU-10.

**RF:** RF-32 · **SEG:** SEG-32 · **Prueba:** CP-ACC-09 · **Tablas:** `usuarios` (`proveedor_login`, `proveedor_id`)

### CU-32 Recibir notificación push

**Descripción:** cada aviso que se entrega en la bandeja (CU-05 a CU-08,
CU-24) también se envía como notificación push al celular, aunque la app esté
cerrada. La bandeja sigue siendo la fuente de verdad: el push es solo un
"timbre".

- **Actores:** Sistema. Secundario: Firebase Cloud Messaging.
- **Disparador:** se reparte un aviso a sus destinatarios.
- **Precondiciones:** el servidor tiene los archivos de Firebase; la persona
  inició sesión en la app y (Android 13 o más) permitió las notificaciones.

**Flujo principal**

1. Al abrir la app o iniciar sesión, la app le pide a Firebase el token de
   ese celular y lo registra en el servidor, atado a esa sesión.
2. Cuando se reparte un aviso, el sistema encola un envío por cada celular de
   cada destinatario con la sesión de la app vigente. Las preferencias (CU-25)
   ya se aplicaron al elegir los destinatarios.
3. FCM entrega el mensaje y la app muestra la notificación con el título, el
   texto y el nombre del comedor.
4. Al tocarla, la app abre la bandeja de avisos del comedor (CU-23). Si el
   aviso es de otro comedor, abre "Mis comedores" para elegirlo.

**Flujos alternativos**

- **FA1 Cierra sesión o cambia la contraseña.** El celular deja de recibir
  push de esa cuenta (se borra junto con el token). Lo mismo si la sesión
  vence por 7 días sin uso.
- **FA2 Otra persona entra en el mismo celular.** El celular pasa a recibir
  solo los avisos de quien entró último.
- **FA3 No dio permiso de notificaciones.** No se muestra nada; el aviso
  sigue en la campana.

**Excepciones:** **E1** Firebase responde que el token ya no existe (app
desinstalada): se borra el dispositivo. **E2** FCM no responde: con la cola
activada se reintenta a los 30 segundos y a los 2 minutos; el aviso sigue en
la bandeja y la operación que lo originó no se ve afectada.

**RF:** RF-33 · **SEG:** SEG-16, SEG-33 · **Prueba:** CP-NOT-04 · **Tablas:** `dispositivos`

---

## Reglas de negocio

| ID | Regla | Usada en |
|---|---|---|
| RN-01 | Todo dato operativo pertenece a un comedor. Un usuario solo ve y modifica datos de comedores donde tiene una membresía activa; el servidor lo valida en cada pedido, no solo la app. | Todos |
| RN-02 | Una receta tiene nombre único en el comedor, rinde > 0 y al menos un ingrediente; cada ingrediente es un producto del mismo comedor, aparece una sola vez y tiene cantidad > 0 en la unidad del producto. | CU-01 |
| RN-03 | Modificar una receta no cambia consumos ya confirmados: el consumo guarda su propia copia de las cantidades. | CU-01, CU-04 |
| RN-04 | Cantidad teórica = cantidad en la receta × porciones a cocinar ÷ rinde. Se redondea a 3 decimales; los productos medidos en "unidad" o "paquete" se redondean hacia arriba al entero. | CU-02, CU-03, CU-04 |
| RN-05 | Estados del menú: Programado → Confirmado, No realizado o Cancelado. Solo se edita, reemplaza o quita en Programado. Confirmado y No realizado son finales. Cancelado se puede deshacer (vuelve a Programado) si el turno de ese día sigue libre. | CU-02, CU-04, CU-08 |
| RN-06 | Un menú se confirma una sola vez. Corregir un consumo ya confirmado se hace con un ajuste de stock (CU-20 FA1), no reabriendo el menú [S-14]. | CU-03, CU-04 |
| RN-07 | Confirmar es todo o nada: consumo, movimientos, stock y estado se graban juntos o no se graba nada. Cada confirmación lleva un identificador único generado por el cliente; un reintento con el mismo identificador devuelve el resultado original sin descontar otra vez. | CU-04 |
| RN-08 | Hay "cambio de menú" solo si cambia la receta, si no se cocina o si se cocina sin programación; en esos casos el motivo es obligatorio y se avisa (CU-06). Usar menos cantidad o quitar un ingrediente **no** es cambio: no pide motivo ni genera aviso [S-13]. | CU-04, CU-06 |
| RN-09 | Como máximo una alerta de stock abierta por producto; se actualiza en lugar de duplicarse y se cierra sola cuando el stock supera el mínimo. | CU-05 |
| RN-10 | Cada persona elige, por comedor y por tipo, qué avisos automáticos recibe. Todos vienen activados (sin fila = activado). El Administrador puede apagar el aviso de vencimiento para todo el comedor, y eso manda sobre la preferencia personal. Hasta que exista el push (CU-32), los avisos se ven en la bandeja. | CU-05 a CU-08, CU-25 |
| RN-11 | Los turnos los define cada comedor (nombre, hora, modalidad en el local o vianda, orden). Cada comedor arranca con Desayuno, Almuerzo, Merienda y Cena. Hay como máximo un menú vigente (no cancelado) por turno y fecha. | CU-02, CU-12, CU-17 |
| RN-12 | Se programa con un rango de fechas (desde ≤ hasta) y días de la semana tildados; se genera un menú por cada fecha del rango que cae en un día tildado. Fechas entre hoy y el 31/12 del año en curso. No hay copia de semanas. | CU-02 |
| RN-13 | Quitar menús de varios días exige: ver la lista de fechas antes, escribir la cantidad para confirmar, tocar solo menús futuros en Programado, borrado lógico con usuario, hora y lote, y opción de deshacer. Solo Planificador y Administrador. | CU-02 FA5 |
| RN-14 | Contraseña de 8 caracteres o más, con mayúscula, minúscula, número y carácter especial; se guarda solo su hash bcrypt (RNF-03, RNF-04). | CU-09, CU-11, CU-25 |
| RN-15 | Una invitación tiene un código de 8 caracteres sin letras confusas (sin O, 0, I, 1), sirve para una sola persona, vence a las 24 horas y se puede anular. | CU-14, CU-15 |
| RN-16 | Toda membresía activa tiene al menos un rol. El propietario del comedor siempre conserva el rol ADMIN y no puede ser dado de baja. | CU-16 |
| RN-17 | Los montos están en pesos con 2 decimales. Gastos y donaciones nunca se suman entre sí. Cada comedor arranca con seis categorías editables. | CU-12, CU-27, CU-28 |
| RN-18 | El stock de un producto solo cambia junto con un movimiento, en la misma transacción, y nunca queda negativo. Los movimientos no se editan ni se borran: un error se corrige con otro movimiento (ajuste). | CU-04, CU-18, CU-20 |
| RN-19 | El vencimiento es opcional y no se controla por lote. El producto guarda la fecha más próxima conocida; un ingreso con una fecha anterior la reemplaza, y cuando el stock llega a 0 la fecha se borra [S-19]. | CU-07, CU-18, CU-20 |
| RN-20 | En la confirmación, la cantidad real de cada **ingrediente de la receta** puede ser **igual o menor** que la teórica, nunca mayor. Para usar más se aumentan las porciones y la teórica se recalcula (RN-04). Además (17/12) se puede usar **otro producto en lugar de un ingrediente** ("Usé otro", solo ese día, la receta no cambia) o **agregar productos** que la receta no tenía, siempre productos activos del comedor y con cantidad > 0; esos cambios generan el aviso "Cambio de ingredientes" a Planificación y, si se pide, lo cocinado queda como receta nueva. Solo se modifica antes de confirmar; después, RN-06. Decisiones de David (15/12 y 17/12). | CU-04 |
| RN-21 | El producto es **genérico** (lo que se cocina: "Arroz largo fino") y tiene un solo stock. Cada marca o presentación es un **código de barras** del producto; un código es de un solo producto en el comedor. Un código nuevo se asocia a un producto existente o crea uno nuevo ("¿Qué producto es?"). La marca de cada ingreso queda en el historial. Decisión de David (17/12). | CU-18, CU-19, CU-20 |

## Supuestos

Cada supuesto ya está aplicado en el texto. Si alguno no va, se corrige el CU
que lo cita. Los marcados **A validar** no bloquean el arranque de la Etapa 2;
se recomienda confirmarlos antes de la Etapa 5, que es cuando se programan.

| ID | Supuesto | Estado | Dónde |
|---|---|---|---|
| S-1 | El Cocinero también puede crear y editar recetas, desde Recetas (no desde la confirmación). Editar una receta cambia los menús no confirmados que la usan, incluido el de hoy. | Confirmado 15/12 | CU-01, matriz |
| S-2 | Una persona puede tener varios roles en el mismo comedor. | Confirmado 15/12 | Actores |
| S-3 | Cada producto tiene una sola unidad, que elige quien lo da de alta. La receta usa esa misma unidad y no hay conversión. | Confirmado 15/12 | CU-01, RN-04 |
| S-4 | Un comedor sirve más de una comida por día y define sus turnos (incluso retiro de vianda). | Confirmado 15/12 | CU-02, RN-11 |
| S-5 | Programar no reserva stock; solo informa faltantes. Si falta stock, se mantiene la programación y el cocinero cambia la receta del día (CU-04 FA2). | Confirmado 15/12 | CU-02 FA4 |
| S-6 | Un solo formulario: rango de fechas + días de la semana tildables + turno. Solo hasta fin del año en curso. | Confirmado 15/12 | CU-02, RN-12 |
| S-7 | Para quien es Cocinero, "Menú de hoy" es la primera pantalla del comedor. Además puede ver recetas, programaciones y stock. | Confirmado 15/12 | CU-03, CU-13 |
| S-8 | Confirmar requiere conexión. Sin conexión se puede mirar pero no confirmar. | Confirmado 15/12 | CU-03, CU-04 |
| S-9 | Cocinero y Planificador pueden confirmar menús de hasta 7 días atrás; después, solo el Administrador. | Confirmado 15/12 | CU-04 FA5, CU-08 |
| S-10 | No se guardan borradores de una confirmación a medio cargar: lo que no se confirma se pierde. | Confirmado 15/12 | CU-04 FA6 |
| S-11 | El stock nunca queda negativo: queda en 0 y el faltante se registra. | Confirmado 15/12 | CU-04 E1 |
| S-12 | El tablero de post-its es un módulo aparte; el flujo de cocina solo ofrece crear uno. Los avisos manuales van a todos, a roles o a personas puntuales (CU-24). | Confirmado 15/12 | CU-06 FA1 |
| S-13 | Cantidades reales solo hacia abajo (RN-20). Bajar una cantidad o quitar un ingrediente no pide motivo ni genera aviso; el aviso de cambio queda para cambio de receta, no se cocinó o cocinado sin programación. | Confirmado 15/12 (reemplaza el criterio del 20 %) | RN-08, RN-20 |
| S-14 | Un menú confirmado no se reabre; los errores se corrigen con un ajuste de stock. | Confirmado 15/12 | RN-06 |
| S-15 | El aviso de vencimiento sale 7 días antes por defecto, a la hora de avisos del comedor (7:00 por defecto). El Administrador lo configura en su centro de avisos (CU-17). | Confirmado 15/12 | CU-07 |
| S-16 | El descuento de stock no sigue un orden por vencimiento (no hay lotes). | Confirmado 15/12 | CU-07 |
| S-17 | El aviso de menú sin confirmar sale a la mañana siguiente, a la hora de avisos del comedor, y se repite a diario hasta el día 7. El Administrador puede apagarlo (CU-17). | Confirmado 15/12 | CU-08 |
| S-18 | "Deshacer" un borrado masivo está en el mensaje de éxito y, después, en un historial de borrados del comedor durante 7 días. | Confirmado 15/12 | CU-02 FA5 |
| S-19 | Con varios ingresos de un mismo producto, se guarda la fecha de vencimiento **más próxima** (la más conservadora). Era la pregunta abierta de la v0.1. | Confirmado 15/12 | RN-19 |
| S-20 | Un gasto se puede corregir o borrar hasta un mes después de su fecha. | Confirmado 15/12 (cambia: antes "solo el mes en curso") | CU-27 FA3 |
| S-21 | La mercadería donada no tiene valor: se registra solo en Stock como ingreso de tipo Donación y no computa en gastos. Gastos y donaciones de Gastos son solo dinero. | Confirmado 15/12 | CU-20, CU-27 |
| S-22 | Las invitaciones vencen a las 24 horas. | Confirmado 15/12 (cambia: antes 7 días) | RN-15 |
