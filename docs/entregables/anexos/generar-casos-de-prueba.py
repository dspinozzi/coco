# -*- coding: utf-8 -*-
# Genera 09-casos-de-prueba.md (detalle) y 09-casos-de-prueba.csv (planilla de
# ejecución) desde una sola lista, para que no se desincronicen.
# Uso (desde docs/entregables/anexos): python generar-casos-de-prueba.py ../09-casos-de-prueba
import csv, sys, collections
OUT = sys.argv[1]
C = []  # (id, titulo, cu, reglas, tipo, etapa, precond, pasos[(paso, dato, esperado)])
def cp(*a): C.append(a)
A, M = "Automática (PHPUnit)", "Manual"
AM = "Automática + manual en el celular"

# ---------------- Acceso ----------------
cp("CP-ACC-01","Registro correcto","CU-09","RF-01, RN-14",M,3,"No existe usuario con ese email",[
 ("Abrir Registro y completar los datos","Nombre: Lucía · Apellido: Pérez · Email: lucia.perez@ejemplo.com · Contraseña: Comedor#2027","Se crea la cuenta y muestra \"Te enviamos un mail para verificar tu email\""),
 ("Abrir el mail recibido y tocar el link","Link de verificación","Muestra \"Email verificado\" y lleva a Mis comedores, sin comedores")])
cp("CP-ACC-02","No se ingresa sin verificar el email; link vencido","CU-09, CU-10","SEG-05",A,3,"Cuenta lucia.perez@ejemplo.com sin verificar",[
 ("Iniciar sesión con la cuenta sin verificar","lucia.perez@ejemplo.com / Comedor#2027","Rechaza el ingreso: \"Primero verificá tu email\" y ofrece reenviar el mail"),
 ("Abrir un link de verificación generado hace 61 minutos","Link vencido","\"El link venció\"; el email sigue sin verificar"),
 ("Abrir un link con la firma alterada","Último carácter de la firma cambiado","403 \"Link inválido\"")])
cp("CP-ACC-03","Contraseña débil o filtrada rechazada","CU-09","SEG-01, RN-14, RNF-03",A,3,"Ninguna",[
 ("Registrarse con contraseña corta","abc12","Error en el campo contraseña: mínimo 8 caracteres"),
 ("Registrarse sin mayúscula ni símbolo","comedor2027","Error: debe tener mayúscula y símbolo"),
 ("Registrarse con una contraseña conocida en filtraciones","Password1!","Error: \"Esta contraseña apareció en una filtración, elegí otra\""),
 ("Registrarse con contraseña válida","Comedor#2027","Se crea la cuenta")])
cp("CP-ACC-04","La contraseña se guarda solo como hash","CU-09","SEG-02, RNF-04",A,3,"Usuario creado en CP-ACC-01",[
 ("Consultar la fila del usuario en la tabla usuarios","SELECT password FROM usuarios WHERE email='lucia.perez@ejemplo.com'","El valor empieza con $2y$ (bcrypt) y no contiene Comedor#2027")])
cp("CP-ACC-05","Recuperar contraseña","CU-11","RF-03, SEG-05",M,3,"Usuario verificado ana.gomez@ejemplo.com",[
 ("Tocar \"Olvidé mi contraseña\" e ingresar el email","ana.gomez@ejemplo.com","\"Si el email existe, te mandamos un link\" (mismo mensaje si no existe)"),
 ("Abrir el link y cargar una contraseña nueva","Cocina#Marzo27","\"Contraseña cambiada\"; los tokens de la app de esa persona quedan revocados"),
 ("Ingresar con la contraseña vieja","Contraseña anterior","\"Email o contraseña incorrectos\"")])
cp("CP-ACC-06","Bloqueo de la cuenta a los 5 intentos y desbloqueo por mail","CU-10 E3","SEG-03, RNF-06",A,3,"Usuario ana.gomez@ejemplo.com (Administradora)",[
 ("Ingresar 4 veces con contraseña incorrecta","Contraseña: equivocada1","Los 4 responden \"Email o contraseña incorrectos\"; intentos_fallidos = 4"),
 ("Quinto intento incorrecto","Contraseña: equivocada1","423 \"Tu cuenta está bloqueada…\"; bloqueado_at con fecha y sale el mail \"Tu cuenta se bloqueó\""),
 ("Sexto intento, con la contraseña correcta","Cocina#Marzo27","Sigue 423: la cuenta está bloqueada"),
 ("Abrir el link del mail","Link firmado","\"Cuenta desbloqueada\"; intentos_fallidos = 0 y bloqueado_at vacío"),
 ("Ingresar","Cocina#Marzo27","Ingresa correctamente"),
 ("Un ingreso correcto reinicia el contador","3 fallidos y después la contraseña correcta","intentos_fallidos vuelve a 0")])
cp("CP-ACC-07","Token de la app: ingreso, uso y cierre de sesión","CU-10","SEG-04, SEG-31, RF-02",AM,3,"Usuario verificado con un comedor",[
 ("POST /api/v1/sesiones desde la app","email, contraseña y dispositivo \"Moto G de Ana\"","201 con token; en personal_access_tokens aparece \"Moto G de Ana\""),
 ("GET /api/v1/yo con el token","Authorization: Bearer <token>","200 con los datos de la persona y sus comedores"),
 ("Cerrar sesión en la app","DELETE /api/v1/sesiones/actual","204; el token se borra"),
 ("Repetir GET /api/v1/yo con el token anterior","Token revocado","401; la app borra la sesión y muestra el ingreso (SEG-31)")])
cp("CP-ACC-08","Vencimiento y revocación de tokens","CU-10, CU-25","SEG-04",A,3,"Usuario con dos tokens (celular y tablet)",[
 ("Simular 6 días sin uso del token del celular","last_used_at = hoy − 6 días","200: sigue valiendo"),
 ("Simular 8 días sin uso del token del celular","last_used_at = hoy − 8 días","401: la app pide ingresar de nuevo; roles y datos intactos"),
 ("Cambiar la contraseña desde Mi perfil","Contraseña actual + nueva","Se revocan todos los tokens; la tablet recibe 401 en su próximo pedido")])
cp("CP-ACC-09","Ingresar con Google","CU-31","RF-32, SEG-32",AM,7,"GOOGLE_CLIENT_ID configurado; Ana ya tiene cuenta con contraseña",[
 ("En la web, tocar \"Acceder con Google\" con una cuenta de Google nueva","Cuenta lucia.google@gmail.com","Crea la cuenta sin contraseña, con el email ya verificado, y entra a Mis comedores (vacío)"),
 ("En la app, tocar \"Ingresar con Google\" y elegir la cuenta de Ana","Cuenta de Google con el email de Ana","Entra a la cuenta que Ana ya tenía, con sus comedores; desde ahí queda vinculada"),
 ("Mandar a POST /api/v1/sesiones/google un token emitido para otra aplicación","aud distinto del client ID de CoCo","401 \"No pudimos verificar tu cuenta de Google\"; no se crea nada"),
 ("Mandar un token con la firma alterada","Último carácter cambiado","401; no se crea nada"),
 ("Ingresar con Google a una cuenta bloqueada","Cuenta con bloqueado_at","423 \"Tu cuenta está bloqueada…\"")])

# ---------------- Comedores y colaboradores ----------------
cp("CP-COM-01","Crear comedor con sus datos iniciales","CU-12","RF-04, RN-11, RN-17",A,3,"Ana sin comedores",[
 ("Crear comedor desde la web (W-02)","Nombre: Rayito de Sol · Dirección: Calle Falsa 123 · Localidad: Moreno · Provincia: Buenos Aires","Se crea el comedor y entra al Tablero"),
 ("Revisar la membresía de Ana","Tablas membresias y membresia_roles","Ana es propietaria con rol ADMIN"),
 ("Revisar turnos y categorías","Configuración y Gastos","Turnos Desayuno, Almuerzo, Merienda y Cena; las 6 categorías de gasto")])
cp("CP-COM-02","Nombre de comedor repetido del mismo dueño","CU-12","CU-12 E2",A,3,"Ana ya tiene \"Rayito de Sol\"",[
 ("Crear otro comedor con el mismo nombre","Rayito de Sol","Error: \"Ya tenés un comedor con ese nombre\""),
 ("Otra persona crea un comedor con ese nombre","Usuario carlos.ruiz@ejemplo.com · Rayito de Sol","Se crea (el nombre es único por dueño, no global)")])
cp("CP-COM-03","Elegir comedor con roles distintos","CU-13","RF-05, RF-09",M,3,"Ana: ADMIN+COCINA en Rayito de Sol, LECTURA en San Cayetano",[
 ("Ingresar en la app","ana.gomez@ejemplo.com","Mis comedores muestra los dos, con sus roles"),
 ("Elegir San Cayetano","—","Ve el Menú de hoy sin el botón Confirmar; en Más no aparece Gastos"),
 ("Cambiar a Rayito de Sol","Más → Cambiar de comedor","Aparecen Confirmar y Cambiar receta")])
cp("CP-COM-04","Invitar y unirse con código","CU-14, CU-15","RF-06, RF-07, RN-15",M,3,"Ana ADMIN de Rayito de Sol; Lucía registrada",[
 ("Invitar desde Colaboradores","Email lucia.perez@ejemplo.com · Rol: COCINA","Se genera un código de 8 caracteres sin O, 0, I ni 1, que vence a las 24 horas, y sale el mail"),
 ("Lucía toca el link del mail en el celular","Link de unión","La app abre Mis comedores con el código cargado"),
 ("Tocar Unirme","—","Lucía queda en Rayito de Sol con rol Cocina; la invitación pasa a usada")])
cp("CP-COM-05","Código de invitación inválido, usado, vencido o forzado","CU-15","SEG-08, RN-15",A,3,"Invitación K7PM-Q3XA ya usada; otra vencida",[
 ("Unirse con un código inexistente","ZZZZ-ZZZZ","\"El código no es válido\""),
 ("Unirse con el código ya usado","K7PM-Q3XA","\"El código ya fue usado\""),
 ("Unirse con un código generado hace 25 horas","Código vencido","\"El código venció. Pedile uno nuevo al administrador\""),
 ("Probar 6 códigos distintos en menos de un minuto","6 códigos al azar","El sexto responde 429")])
cp("CP-COM-06","Asignar y quitar roles; protección del propietario","CU-16","RF-08, RN-16",A,3,"Ana propietaria; Carlos con STOCK",[
 ("Agregar PLANIFICADOR a Carlos","Casilla Planif.","Carlos queda con STOCK y PLANIFICADOR"),
 ("Quitarle todos los roles a Carlos","Destildar todo","Error: \"Toda persona necesita al menos un rol\" (RN-16)"),
 ("Quitar ADMIN a Ana o darla de baja","Ana es propietaria","Error: el propietario siempre conserva ADMIN"),
 ("Dar de baja a Carlos","Quitar del comedor","Carlos deja de ver el comedor (404 en sus pedidos); queda baja_at")])
cp("CP-COM-07","Configurar turnos y aviso de vencimiento","CU-17","RF-10, RN-10, RN-11",M,3,"Ana ADMIN",[
 ("Agregar un turno","Nombre: Vianda noche · Hora 20:00 · Modalidad: vianda","Aparece en Programar y en el Menú de hoy"),
 ("Apagar el aviso de vencimiento para el comedor","Centro de avisos del Administrador","Al día siguiente no se genera el aviso de por vencer"),
 ("Cambiar la hora de los avisos diarios","Hora: 09:30","El aviso de menú sin confirmar sale a las 9:30 y no a las 7:00"),
 ("Apagar el aviso de menú sin confirmar","Centro de avisos","Con un menú de ayer sin confirmar, no se genera el aviso")])

# ---------------- Stock ----------------
cp("CP-STK-01","Alta manual de producto","CU-18","RF-11",M,3,"Carlos STOCK",[
 ("Alta de producto","Nombre: Arroz largo fino · Unidad: kg · Stock mínimo: 10 · Sin vencimiento","Se crea con stock 0"),
 ("Intentar cambiar la unidad","Editar → unidad","El campo no se puede modificar"),
 ("Alta con stock mínimo negativo","Stock mínimo: −2","Error en el campo (EC-3)")])
cp("CP-STK-02","Escanear un producto que ya existe","CU-19","RF-12",M,4,"Puré de tomate con código 7790070012345",[
 ("Escanear el código con la cámara","7790070012345","Muestra \"Ya está en tu stock: Puré de tomate\" con el saldo"),
 ("Registrar ingreso","Compra · 12 u","Stock pasa de 18 a 30 u")])
cp("CP-STK-03","Escanear un producto nuevo (Open Food Facts)","CU-19","RF-12, I-2",AM,4,"Código no cargado en el comedor; servidor con salida a Internet",[
 ("Escanear el código","7790580123456","El servidor consulta Open Food Facts y la app abre el alta con nombre y marca sugeridos"),
 ("Escanear el mismo código en otro comedor","7790580123456","Se usa la copia guardada (cache_productos_externos): no hay nueva consulta"),
 ("Guardar el producto","Unidad: u · Stock mínimo: 10","Se crea el producto con su código")])
cp("CP-STK-04","Open Food Facts no responde o no conoce el código","CU-19","I-2, RNF de disponibilidad",A,4,"Servicio externo simulado (Http::fake)",[
 ("Simular que Open Food Facts tarda más de 5 segundos","Http::fake con demora","La API responde \"no encontrado\" y la app ofrece carga manual"),
 ("Simular producto inexistente","status 0","Se guarda encontrado = false y el alta queda vacía")])
cp("CP-STK-05","Ingreso con vencimiento: se guarda el más próximo","CU-20","RN-19, S-19",A,3,"Leche entera sin stock y sin vencimiento",[
 ("Ingreso","Compra · 20 l · vence 10/04/2027","Stock 20 l; vencimiento 10/04/2027"),
 ("Ingreso con fecha anterior","Donación · 10 l · vence 02/04/2027","Stock 30 l; vencimiento 02/04/2027"),
 ("Ingreso con fecha posterior","Compra · 5 l · vence 30/04/2027","Stock 35 l; vencimiento sigue 02/04/2027"),
 ("Merma de todo el stock","Merma · 35 l · \"Se cortó la cadena de frío\"","Stock 0 l; vencimiento vacío")])
cp("CP-STK-06","La donación de mercadería no aparece en Gastos","CU-20, CU-29","RF-28, S-21",A,3,"Usuario con STOCK y GASTOS",[
 ("Registrar donación de mercadería","Fideos tirabuzón · 15 kg · \"Donación de la parroquia\"","Movimiento tipo donacion de +15 kg"),
 ("Abrir Gastos del mes","Mes actual","Totales Gastado y Donado sin cambios; ningún registro nuevo")])
cp("CP-STK-07","Merma y ajuste: observación obligatoria y sin stock negativo","CU-20","RN-18, CU-20 E1",A,3,"Lentejas con 3 kg",[
 ("Merma sin observación","Merma · 1 kg · observación vacía","Error: la observación es obligatoria"),
 ("Merma mayor al stock","Merma · 5 kg · \"Se mojaron\"","Error: \"Solo hay 3 kg. El stock no puede quedar negativo\""),
 ("Ajuste por conteo","Cantidad contada: 2,5 kg · \"Conteo mensual\"","Movimiento ajuste de −0,5 kg; stock 2,5 kg")])
cp("CP-STK-08","Historial con saldo y movimientos inalterables","CU-21","RN-18",A,3,"Producto con 4 movimientos",[
 ("Abrir el historial","Leche entera","Lista con fecha, tipo, cantidad, saldo resultante y usuario, del más nuevo al más viejo"),
 ("Intentar editar o borrar un movimiento por la API","PUT o DELETE sobre /comedores/{c}/productos/{p}/movimientos","405: la API no ofrece modificar movimientos; se corrige con un ajuste")])
cp("CP-STK-09","Alerta de stock bajo: una sola abierta","CU-05","RN-09, RF-14",A,5,"Leche: mínimo 20 l, stock 25 l",[
 ("Egreso que la deja en 15 l","Confirmación de merienda que usa 10 l","Se crea una alerta stock_bajo para ADMIN, STOCK y PLANIFICADOR"),
 ("Otro egreso que la deja en 10 l","Merma · 5 l","Se actualiza la misma alerta; no se crea otra"),
 ("Ingreso que la deja en 30 l","Compra · 20 l","La alerta se cierra sola")])

# ---------------- Recetas y menús ----------------
cp("CP-MEN-01","Crear receta","CU-01","RF-16, RN-02",M,5,"Productos Lentejas, Cebolla, Zanahoria y Puré de tomate",[
 ("Crear receta (W-07)","Guiso de lentejas · Rinde 80 · Lentejas 5 kg, Cebolla 3 kg, Zanahoria 2 kg, Puré de tomate 4 u","Se guarda y aparece en la lista")])
cp("CP-MEN-02","Receta inválida","CU-01","RN-02",A,5,"Existe \"Guiso de lentejas\"",[
 ("Crear con nombre repetido","Guiso de lentejas","Error: ya existe una receta con ese nombre"),
 ("Crear sin ingredientes","Polenta · Rinde 50 · sin ingredientes","Error: al menos un ingrediente"),
 ("Crear con rinde 0","Rinde: 0","Error en el campo rinde"),
 ("Repetir un ingrediente","Cebolla dos veces","Error: cada producto aparece una sola vez")])
cp("CP-MEN-03","Programar por rango y días de semana","CU-02","RF-17, RN-12",A,5,"Hoy 16/03/2027; sin menús programados desde el 22/03",[
 ("Programar","Guiso de lentejas · Almuerzo · 22/03 al 30/04 · Lun y Mié · 80 porciones","Se crean 12 menús en estado programado y una fila en programaciones con dias_generados = 12"),
 ("Programar un solo día","Arroz con pollo · Merienda · desde = hasta = 23/03","Se crea 1 menú")])
cp("CP-MEN-04","Día ya ocupado: reemplazar o saltear","CU-02","RF-17",A,5,"Almuerzo del 24/03 ya programado con Arroz con pollo",[
 ("Programar Lun y Mié del 22/03 al 31/03 eligiendo Saltear","Guiso de lentejas","Se crean 3 menús; el 24/03 sigue con Arroz con pollo"),
 ("Repetir eligiendo Reemplazar","Guiso de lentejas","El 24/03 pasa a Guiso de lentejas; el anterior queda cancelado")])
cp("CP-MEN-05","Fechas fuera de rango","CU-02","RN-12",A,5,"Hoy 16/03/2027",[
 ("Desde en el pasado","15/03/2027","Error: \"Solo se programa desde hoy\""),
 ("Hasta en el año siguiente","02/01/2028","Error: \"Solo hasta el 31/12 del año en curso\""),
 ("Desde mayor que hasta","10/04 al 01/04","Error: desde ≤ hasta")])
cp("CP-MEN-06","Mercadería estimada contra stock","CU-02","RF-18, RN-04",A,5,"Lentejas 0 kg, Cebolla 40 kg, Zanahoria 10 kg, Puré 18 u",[
 ("Ver la estimación del CP-MEN-03 antes de confirmar","12 días × 80 porciones","Lentejas 60 kg (faltan 60), Cebolla 36 kg (alcanza), Zanahoria 24 kg (faltan 14), Puré 48 u (faltan 30)")])
cp("CP-MEN-07","Quitar un menú de varios días (borrado protegido)","CU-02 FA5","RF-20, RN-13",M,5,"Los 12 días del CP-MEN-03; hoy es 23/03 y el 22/03 quedó confirmado",[
 ("Quitar de varios días (W-10)","Guiso de lentejas · Almuerzo · 22/03 al 30/04","La vista previa lista 11 días (24/03 al 28/04); el 22/03 no aparece"),
 ("Escribir una cantidad equivocada","10","El botón Quitar sigue deshabilitado"),
 ("Escribir la cantidad correcta y quitar","11","11 menús pasan a cancelado con el mismo cancelacion_lote, usuario y hora"),
 ("Tocar Deshacer","—","Los 11 vuelven a programado")])
cp("CP-MEN-08","Calendario por turno","CU-22","RF-19",M,5,"Marzo con menús confirmados, programados y uno no realizado",[
 ("Abrir el calendario web y filtrar Almuerzo","Marzo 2027","Cada día muestra su receta con estado en palabras (Confirmado, Programado, No se realizó)"),
 ("Abrir el calendario en la app","Semana del 15/03","Vista semanal de solo consulta")])

# ---------------- Cocina (flujo crítico) ----------------
cp("CP-COC-01","Menú de hoy según la hora de Buenos Aires","CU-03","RF-21, RNF zona horaria",A,5,"Menú del 16/03 Almuerzo; servidor en UTC",[
 ("Pedir el menú del día a las 22:30 del 15/03 (01:30 UTC del 16/03)","GET /comedores/{c}/menu-del-dia","Devuelve los menús del 15/03, no los del 16/03"),
 ("Pedir el menú del día a las 9:00 del 16/03","Misma ruta","Devuelve Almuerzo, Merienda y Vianda noche del 16/03")])
cp("CP-COC-02","Confirmar menú y descontar stock","CU-04","RF-23, RN-04, RN-07, RN-18",A,5,"Guiso de lentejas (rinde 80); stock Lentejas 10 kg, Cebolla 40 kg, Zanahoria 10 kg, Puré 18 u",[
 ("Confirmar con las cantidades de la receta","Porciones servidas: 78","Teóricas: Lentejas 4,875, Cebolla 2,925, Zanahoria 1,95, Puré 4 (3,9 redondeado hacia arriba)"),
 ("Revisar stock y movimientos","—","Lentejas 5,125, Cebolla 37,075, Zanahoria 8,05, Puré 14; 4 movimientos tipo consumo ligados al consumo"),
 ("Revisar el estado del menú","—","Confirmado, con usuario y hora")])
cp("CP-COC-03","Consumo mayor que el stock","CU-04","S-11, RN-18",A,5,"Lentejas 3 kg; receta pide 4,875 kg",[
 ("Confirmar con lo que pide la receta","Lentejas usadas: 4,875","Stock de Lentejas queda en 0; consumo_detalles.cantidad_sin_stock = 1,875")])
cp("CP-COC-09","Cantidades reales, \"Usé otro\" y agregados","CU-04","RN-20, RN-08",AM,5,"Guiso de lentejas (rinde 80), 78 porciones: Lentejas teórica 4,875 kg",[
 ("Bajar la cantidad de Lentejas y confirmar","Se usó: 4 kg","Se acepta sin pedir motivo y no se envía aviso de cambio de menú (RN-08)"),
 ("Subir la cantidad de Lentejas","Se usó: 5,5 kg","Error: \"Para usar más, aumentá las porciones\" (la app no deja escribir más que la teórica)"),
 ("Subir las porciones","Porciones: 90","Todas las teóricas se recalculan: Lentejas 5,625 kg"),
 ("Agregar un producto que la receta no tiene (RN-20 del 17/12)","Agregar: Arroz 2 kg","Se acepta como agregado (sin cantidad teórica), baja el stock de Arroz y el planificador recibe el aviso de cambio de ingredientes"),
 ("Reemplazar un ingrediente solo por hoy","Lentejas → \"Usé otro\": Porotos 4 kg","Baja el stock de Porotos y no el de Lentejas; la receta no cambia")])
cp("CP-COC-04","Confirmación repetida (idempotencia)","CU-04","RN-06, RN-07, SEG-19",A,5,"Menú programado",[
 ("Enviar la confirmación","clave_idempotencia 3f1c2a9e-7b4d-4e8a-9c1f-5d6e7a8b9c0d","201; stock descontado"),
 ("Reenviar exactamente el mismo pedido","Misma clave","200 con el mismo resultado; el stock no cambia"),
 ("Confirmar de nuevo con otra clave","Clave nueva","409 \"El menú ya está confirmado\"")])
cp("CP-COC-05","Confirmar es todo o nada","CU-04","RN-07",A,5,"Menú con 4 ingredientes",[
 ("Forzar un error al grabar el tercer movimiento","Excepción simulada en la prueba","Respuesta de error; el menú sigue Programado y ningún stock cambió (rollback)")])
cp("CP-COC-06","Cambiar la receta del día","CU-04 FA2, CU-06","RF-22, RN-08",AM,5,"Almuerzo 16/03 Guiso de lentejas; Marta COCINA",[
 ("Cambiar sin motivo","Arroz con pollo","Error: el motivo es obligatorio"),
 ("Cambiar con motivo","Arroz con pollo · \"No alcanzan las lentejas\"","El menú pasa a Arroz con pollo; receta_original_id = Guiso de lentejas"),
 ("Revisar los avisos del Planificador y del Administrador","Bandeja de Carlos y Ana","Aviso \"Marta cambió el almuerzo de hoy: Arroz con pollo. Motivo: No alcanzan las lentejas\"")])
cp("CP-COC-07","Menú sin confirmar","CU-08, CU-04 FA4/FA5","RF-24, S-17",A,5,"Vianda noche del 15/03 en Programado",[
 ("Correr la tarea de las 7:00 del 16/03","php artisan schedule:test","Aviso \"no se confirmó. ¿Se cocinó?\" para Cocina, Planificación y Admin."),
 ("Marcar No se cocinó","Motivo: \"Corte de gas\"","Estado no_realizado; no se descuenta stock; el aviso se cierra para todos"),
 ("Otro menú sin confirmar al octavo día","Planificador intenta confirmar","Solo el Administrador puede resolverlo")])
cp("CP-COC-08","Aviso de productos por vencer y preferencia personal","CU-07, CU-25","RF-15, RN-10, S-15",A,5,"Puré de tomate vence el 20/03; aviso a 7 días",[
 ("Correr la tarea de las 7:00 del 13/03","—","Un aviso diario que lista Puré de tomate para quienes reciben avisos"),
 ("Marta desactiva \"Por vencer\" en Mi perfil y se repite al día siguiente","preferencias_notificacion","Marta no lo recibe; los demás sí")])

# ---------------- Comunicación ----------------
cp("CP-NOT-01","Aviso manual","CU-24, CU-23","RF-25, RN-10",M,6,"Carlos STOCK; Lucía COCINA; Jorge LECTURA",[
 ("Carlos envía un aviso a Cocina","\"Llegó la donación de la Red de Alimentos\"","Lucía lo ve en su bandeja; no se puede desactivar"),
 ("Carlos envía un aviso solo a Marta","\"Mañana abrís vos\"","Solo Marta lo recibe"),
 ("Jorge intenta enviar un aviso","Rol Solo lectura","No ve el botón; por la API recibe 403")])
cp("CP-NOT-02","Tablero de post-its","CU-26","RF-26",M,6,"Miembros del comedor",[
 ("Publicar un post-it","\"El jueves viene el camión\"","Aparece en el tablero con autor y fecha"),
 ("El autor lo archiva","—","Desaparece del tablero; queda archivado_por")])
cp("CP-NOT-03","Mi perfil","CU-25","RF-34, SEG-26",M,6,"Lucía",[
 ("Cambiar nombre y celular","Celular 11 5555-0102","Se guarda; solo el Administrador ve el celular"),
 ("Pedir la baja de la cuenta","Confirmar con contraseña","La cuenta se desactiva y los datos personales se anonimizan")])
cp("CP-NOT-04","Notificación push","CU-32","RF-33, SEG-33",AM,7,"Firebase configurado; Lucía (COCINA) con la app instalada",[
 ("Lucía inicia sesión en la app y permite las notificaciones","Celular de Lucía","Aparece una fila en dispositivos atada a su sesión"),
 ("Ana manda un aviso manual a Cocina con la app de Lucía cerrada","\"Llegó la donación\"","A Lucía le llega la notificación con el título, el texto y \"Rayito de Sol\"; al tocarla se abre la campana"),
 ("Lucía cierra sesión y Ana manda otro aviso","—","No llega push; el aviso está en la bandeja de Lucía"),
 ("Firebase responde que el token ya no existe","App desinstalada (simulado)","Se borra el dispositivo"),
 ("Firebase no responde","Error 503 (simulado)","El aviso queda en la bandeja; la operación que lo originó termina bien")])

# ---------------- Gastos ----------------
cp("CP-GAS-01","Cargar gasto","CU-27","RF-27, RN-17",M,6,"Jorge GASTOS",[
 ("Cargar gasto en la app (M-13)","$ 18.500 · Alimentos · 16/03/2027 · Verdulería Don José","Se guarda y suma al total Gastado de marzo"),
 ("Cargar monto 0","$ 0","Error: el monto debe ser mayor a 0"),
 ("Corregir un gasto del 20/02 (hoy 16/03)","Monto nuevo","Se guarda: está dentro del mes"),
 ("Corregir un gasto del 10/02","Monto nuevo","Error: solo se corrigen registros de hasta un mes atrás (S-20)")])
cp("CP-GAS-02","Donación en dinero separada","CU-27","RF-28, RN-17",A,6,"Gastos de marzo $ 412.300",[
 ("Cargar donación","$ 100.000 · Donante: Asociación Vecinal","Total Donado sube $ 100.000; Gastado sigue $ 412.300"),
 ("Cargar donación con categoría","Categoría Alimentos","Error: la donación lleva donante y no categoría")])
cp("CP-GAS-03","Resumen mensual","CU-29","RF-30",M,6,"Gastos de febrero y marzo",[
 ("Abrir Gastos del mes","Marzo 2027","Dos totales separados, total por categoría con barra y lista del mes"),
 ("Cambiar a febrero con la flecha","—","Muestra los datos de febrero")])
cp("CP-GAS-04","Foto del comprobante: tipo, tamaño y acceso","CU-27","SEG-13",A,6,"Jorge GASTOS; Lucía COCINA",[
 ("Subir un PDF como comprobante","ticket.pdf","Error: solo JPG, PNG o WebP"),
 ("Subir una imagen de 7 MB","ticket.jpg","Error: máximo 5 MB"),
 ("Subir ticket.jpg de 1 MB","—","Se guarda en storage/app/private con nombre aleatorio"),
 ("Lucía pide la imagen por su URL","GET del comprobante","403"),
 ("Abrir la ruta pública /storage/...","URL adivinada","404: el archivo no es público")])
cp("CP-GAS-05","Solo lectura no ve gastos","CU-29","RF-09",A,6,"Jorge con solo LECTURA",[
 ("Pedir el resumen por la API","GET /comedores/{c}/gastos/resumen","403")])
cp("CP-GAS-06","Categorías editables","CU-28","RF-29",M,6,"Ana ADMIN",[
 ("Renombrar una categoría","Transporte → Fletes y transporte","Los gastos anteriores muestran el nombre nuevo"),
 ("Desactivar una categoría con gastos","Utensilios y equipamiento","Deja de ofrecerse al cargar; los gastos viejos no cambian")])

# ---------------- Reportes ----------------
cp("CP-REP-01","Reporte de stock en CSV","CU-30","RF-31, I-3",A,6,"Carlos STOCK; 5 productos",[
 ("Exportar CSV","Reporte de stock","Archivo con BOM UTF-8, separador ;, decimales con coma y fin de línea CRLF; se abre bien en Excel en español"),
 ("Lucía (COCINA) intenta exportar","—","403; puede ver el reporte en pantalla")])
cp("CP-REP-02","Gastos del mes en Excel","CU-29 FA1","RF-30, I-3",A,6,"Gastos de marzo",[
 ("Exportar XLSX","Marzo 2027","Una hoja con encabezados en negrita y montos como número")])

# ---------------- Seguridad transversal ----------------
cp("CP-SEG-01","Aislamiento entre comedores","Todos","SEG-06, RN-01, RNF-02",A,3,"Ana en Rayito de Sol; comedor San Cayetano sin Ana",[
 ("Por cada endpoint con {comedor}, pedirlo con un usuario de otro comedor","Token de Ana · comedor San Cayetano","404 en todos (no 403)"),
 ("Pedir un producto de otro comedor usando el propio comedor en la ruta","/comedores/rayito/productos/{id de San Cayetano}","404")])
cp("CP-SEG-02","Permisos por rol","Todos","SEG-07, RF-09",A,3,"Un usuario por rol",[
 ("Por cada acción de la matriz de permisos, probar con un rol sin permiso","Ej.: Lucía COCINA → POST /comedores/{c}/productos/{p}/movimientos","403"),
 ("Probar con el rol con permiso","Carlos STOCK → misma ruta","201")])
cp("CP-SEG-03","Inyección SQL","CU-21, CU-18","SEG-09",A,3,"Comedor con productos",[
 ("Buscar producto con texto malicioso","' OR 1=1 --","Lista vacía o resultados normales; ningún error SQL ni datos de otro comedor"),
 ("Crear producto con nombre malicioso","Arroz'); DROP TABLE productos; --","Se guarda como texto literal; la tabla sigue intacta")])
cp("CP-SEG-04","XSS (código inyectado)","CU-26, CU-18","SEG-10",AM,3,"Miembro del comedor",[
 ("Publicar un post-it con script","<script>alert('x')</script>","En la web se ve el texto tal cual, sin ejecutarse; en la app también"),
 ("Nombre de producto con HTML","<b>Fideos</b>","Se muestra con los signos < y >, sin negrita")])
cp("CP-SEG-05","CSRF en la web","Todos (web)","SEG-11",A,3,"Sesión web iniciada",[
 ("Enviar un formulario POST sin token CSRF","Formulario de otro sitio","419 (página vencida); no se graba nada"),
 ("Llamar a la API con cookie y sin Bearer","POST /api/v1/...","401")])
cp("CP-SEG-06","Errores sin detalles internos","Todos","SEG-17, SEG-21, A10",A,3,"APP_DEBUG=false",[
 ("Provocar un error 500","Excepción simulada","JSON {mensaje, codigo} sin traza, sin rutas de archivos ni SQL"),
 ("Revisar el log","storage/logs/laravel.log","La traza completa queda en el log, sin contraseñas ni tokens")])

# ---------------- salida ----------------
prefijos = collections.OrderedDict([("CP-ACC","Acceso"),("CP-COM","Comedores y colaboradores"),("CP-STK","Stock y escaneo"),
  ("CP-MEN","Recetas y programación"),("CP-COC","Cocina: flujo crítico"),("CP-NOT","Avisos, post-its y perfil"),
  ("CP-GAS","Gastos y donaciones"),("CP-REP","Reportes y exportación"),("CP-SEG","Seguridad transversal")])

# CSV: planilla de ejecución (una fila por paso), formato MyCoHelp.
with open(OUT + ".csv", "w", encoding="utf-8-sig", newline="") as f:
    w = csv.writer(f, delimiter=";", lineterminator="\r\n")
    w.writerow(["ID", "Caso", "CU", "Tipo", "Etapa", "Nº", "Paso", "Dato", "Resultado esperado", "Pasó", "Resultado obtenido"])
    for (i, t, cu, rg, tp, et, pre, pasos) in C:
        for n, (p, d, e) in enumerate(pasos, 1):
            w.writerow([i, t, cu, tp, et, n, p, d, e, "", ""])

esc = lambda s: s.replace("|", "\\|").replace("<", "&lt;").replace(">", "&gt;")
md = []
md.append("""# Casos de prueba – v2.0 (diseño)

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
|---|---|---|---|---|---|""")
for (i, t, cu, rg, tp, et, pre, pasos) in C:
    md.append(f"| {i} | {esc(t)} | {cu} | {rg} | {tp} | {et} |")
cnt = collections.Counter(c[0][:6] for c in C)
auto = sum(1 for c in C if c[4] != M)
md.append(f"\n**Total:** {len(C)} casos ({auto} con prueba automática) y {sum(len(c[7]) for c in C)} pasos.\n")
md.append("## 3. Detalle\n")
for pre_id, nombre in prefijos.items():
    md.append(f"### 3.{list(prefijos).index(pre_id)+1} {nombre} ({pre_id})\n")
    for (i, t, cu, rg, tp, et, pre, pasos) in C:
        if not i.startswith(pre_id): continue
        md.append(f"#### {i} {esc(t)}\n")
        md.append(f"**CU:** {cu} · **Reglas:** {rg} · **Tipo:** {tp} · **Etapa:** {et}  ")
        md.append(f"**Precondiciones:** {esc(pre)}\n")
        md.append("| Nº | Paso | Dato | Resultado esperado | Pasó | Resultado obtenido |\n|---|---|---|---|---|---|")
        for n, (p, d, e) in enumerate(pasos, 1):
            md.append(f"| {n} | {esc(p)} | {esc(d)} | {esc(e)} | | |")
        md.append("")
md.append("""## 4. Cobertura

Todos los casos de uso CU-01 a CU-30 tienen al menos un caso de prueba (la
columna *Caso de prueba* de [10-trazabilidad.csv](10-trazabilidad.csv) los
lista por requerimiento). Las mejoras de la Etapa 7 suman CP-ACC-09 (CU-31,
ingresar con Google) y CP-NOT-04 (CU-32, notificaciones push).
""")
open(OUT + ".md", "w", encoding="utf-8").write("\n".join(md))
print(len(C), "casos", sum(len(c[7]) for c in C), "pasos", dict(cnt))
