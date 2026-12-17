# Anexo: Guion de los videos de CoCo

El Seminario pide dos videos: uno **comercial** (corto, para presentar la idea)
y uno de **demostración** (muestra el sistema funcionando). Este anexo tiene el
guion de los dos, pensado para grabarlo una sola persona con la computadora y
el celular de la demo.

## 0. Preparación

**Equipo:**

- La PC con el servidor levantado (`php artisan serve --host=0.0.0.0`) y los
  datos de demostración recién cargados (`php artisan migrate:fresh --seed`).
- El celular con el APK instalado y conectado a la misma red Wi-Fi.
- Un paquete de comida con código de barras (por ejemplo, un paquete de arroz
  o de fideos) para mostrar el escaneo.

**Grabación:**

- **Pantalla de la PC:** la Xbox Game Bar de Windows (`Win + G`, botón de
  grabar) o OBS Studio, que es gratis y permite grabar pantalla y micrófono.
- **Pantalla del celular:** la grabación de pantalla de Android (en los
  accesos rápidos, deslizando desde arriba). En algunos celulares hay que
  agregar el botón con el lápiz de "editar accesos".
- **Toma del celular en la mano** (para el escaneo): otro teléfono o una
  cámara sobre un trípode.
- **Edición:** Clipchamp (viene con Windows 11) alcanza para cortar, unir los
  videos de la PC y del celular y poner el texto en pantalla.

**Antes de grabar:**

- Apagar la VPN y las notificaciones de otras apps (modo No molestar, dejando
  pasar a CoCo).
- Navegador en pantalla completa (`F11`) y zoom al 125 % para que se lea bien.
- Ensayar el recorrido una vez sin grabar.

## 1. Video comercial (alrededor de 90 segundos)

Tono: cálido y directo. Música suave de fondo (de una biblioteca libre, por
ejemplo la de YouTube Studio o la de Clipchamp).

| Tiempo | Imagen | Locución / texto |
|---|---|---|
| 0:00 – 0:10 | Logo de CoCo sobre fondo azul | *"Todos los días, miles de comedores comunitarios dan de comer a quienes más lo necesitan."* |
| 0:10 – 0:25 | Tomas de una cocina, una alacena con paquetes, un cuaderno con anotaciones | *"Pero la mercadería llega de donaciones y compras sueltas, el menú se arma sobre la marcha y nadie sabe bien qué queda en la alacena… hasta que falta."* |
| 0:25 – 0:35 | Pantalla del tablero web de Rayito de Sol | *"CoCo es una herramienta gratuita para organizar un comedor comunitario: el stock, el menú, la cocina y los gastos, en un solo lugar."* |
| 0:35 – 0:45 | Celular escaneando un paquete | *"Cargar la mercadería es tan simple como escanear el código de barras con el celular."* |
| 0:45 – 0:55 | Calendario del menú | *"El menú se programa para la semana o el mes, a partir de las recetas del comedor."* |
| 0:55 – 1:05 | Cocinera en la app tocando "Cocinar" | *"Cuando se cocina, se avisa con un toque, y el stock se descuenta solo."* |
| 1:05 – 1:15 | Notificación de "stock bajo" llegando al celular | *"CoCo avisa cuando algo se está por terminar o vencer, para comprar a tiempo y no tirar comida."* |
| 1:15 – 1:25 | Pantalla de gastos con el resumen del mes | *"Y lleva las cuentas del mes, separando lo que se compró de lo que se donó."* |
| 1:25 – 1:30 | Logo y frase final | **CoCo – Comedores Comunitarios.** *"Menos tiempo en planillas, más tiempo para cocinar."* |

> Las tomas de cocina real son opcionales: si no hay, se reemplazan por fotos
> de un banco de imágenes libres (por ejemplo, Unsplash o Pexels) o por el
> propio comedor de la demo en pantalla.

## 2. Video de demostración (7 a 9 minutos)

Recorre el **flujo crítico** (stock → receta → menú → cocina → stock) con los
usuarios de demostración, cada uno con su rol. Se muestran en pantalla el
nombre y el rol de quien está usando el sistema en cada parte.

### 2.1 Presentación (0:00 – 0:40)

- **Imagen:** logo y título "CoCo – Demostración".
- **Locución:** *"CoCo tiene dos partes: una página web, pensada para
  administrar desde una computadora, y una app para el celular, pensada para
  el trabajo de todos los días en la cocina y en el depósito. Las dos usan el
  mismo servidor, así que lo que se carga en una aparece enseguida en la
  otra. Vamos a recorrer un día en el comedor Rayito de Sol."*

### 2.2 La administradora arma el equipo (0:40 – 1:50)

**Usuario:** Ana (`ana@demo.coco`), administradora. **Dónde:** web.

1. Ingresar en `http://localhost:8000/ingresar`. Mostrar el tablero.
2. Abrir **Colaboradores**: mostrar a las personas y sus roles. *"Cada
   persona puede tener uno o varios roles. El sistema solo le muestra lo que
   su rol le permite hacer."*
3. Mostrar el código de invitación. *"Para sumar a alguien, se le pasa este
   código; sirve una sola vez y vence en 24 horas."*
4. Abrir **Configuración**: los turnos (desayuno, almuerzo, merienda,
   cena) y los avisos. *"Cada comedor define sus turnos y qué avisos quiere recibir."*

### 2.3 Llega mercadería (1:50 – 3:10)

**Usuario:** Carlos (`carlos@demo.coco`), stock y menú. **Dónde:** celular.

1. Ingresar en la app y abrir **Stock**.
2. Tocar escanear y apuntar al paquete (toma con la cámara externa).
3. Si el código es nuevo: mostrar **"¿Qué producto es?"**, elegir el producto
   genérico (por ejemplo, "Arroz"). *"No importa la marca: el comedor cocina
   con arroz, así que todas las marcas suman al mismo producto."*
4. Cargar la cantidad y el vencimiento, marcar si es compra o donación y
   guardar.
5. Volver a la web (Carlos) y mostrar el stock actualizado y el historial de
   movimientos.

### 2.4 Receta y menú de la semana (3:10 – 4:30)

**Usuario:** Carlos. **Dónde:** web.

1. Abrir **Recetas** y mostrar una receta: ingredientes por porción.
2. Abrir **Programar**: elegir la receta, el turno, el rango de fechas y los
   días de la semana. *"Con un solo formulario se programa el almuerzo de
   todo el mes."*
3. Mostrar el **calendario** con los menús programados.
4. (Opcional) Mostrar **Quitar de varios días** y el botón Deshacer, para
   mostrar el cuidado con los borrados masivos.

### 2.5 En la cocina (4:30 – 6:00)

**Usuario:** Marta (`marta@demo.coco`), cocinera. **Dónde:** celular.

1. Ingresar: la app abre directamente en **Hoy**. *"La cocinera ve lo que hay
   que cocinar hoy y si alcanza la mercadería."*
2. Tocar **Cocinar** en el menú del almuerzo. Mostrar las cantidades calculadas para las porciones.
3. Bajar una cantidad (se usó menos) y usar **Usé otro** para cambiar un
   ingrediente por otro producto. *"Si faltó algo y se usó otra cosa, se
   anota acá, sin cambiar la receta."*
4. Confirmar. Mostrar el estado **"Cocinado · stock descontado"**.
5. Abrir **Stock** en la app y mostrar que bajó.

### 2.6 Avisos y post-its (6:00 – 7:00)

1. **Ana (web):** mostrar la campana con el aviso de **stock bajo** o **por
   vencer**. Para no esperar a la hora de avisos del comedor, antes de grabar
   se corre `php artisan coco:avisos-diarios --todos`.
2. **Ana (web):** mandar un aviso manual a Cocina. **Marta (celular):** llega
   la notificación push.
3. **Marta (celular):** pegar un post-it, por ejemplo *"Se rompió la tapa de
   la olla grande"*. **Ana (web):** el post-it aparece en el tablero.

### 2.7 Gastos y reportes (7:00 – 8:10)

**Usuario:** Jorge (`jorge@demo.coco`), encargado de gastos.

1. **Celular:** cargar un gasto con la foto del ticket.
2. **Web:** abrir **Gastos** y mostrar el resumen del mes por categoría, con
   las donaciones en dinero aparte.
3. Descargar el **Excel** de gastos y abrirlo.
4. **Ana (web):** abrir el **reporte de stock** y descargarlo en Excel.

### 2.8 Cierre (8:10 – 8:40)

- **Imagen:** tablero de Ana y el celular de Marta, lado a lado.
- **Locución:** *"Con CoCo, cada persona del comedor hace su parte desde
  donde está, y el stock se mantiene al día sin planillas. El código, los
  manuales y la documentación están en el repositorio del proyecto."*
- **Texto final:** nombre del alumno, carrera, Escuela Da Vinci, año.

## 3. Lista de control antes de grabar

| # | Qué revisar | Listo |
|---|---|---|
| 1 | Datos de demostración recién cargados | ☐ |
| 2 | El celular llega al servidor (abre `/api/v1/estado` en el navegador) | ☐ |
| 3 | Push configurado (si se muestra el aviso en el celular) | ☐ |
| 4 | Paquete con código de barras a mano | ☐ |
| 5 | VPN apagada y "No molestar" activado | ☐ |
| 6 | Navegador sin pestañas ni marcadores personales a la vista | ☐ |
| 7 | Micrófono probado (grabar 10 segundos y escuchar) | ☐ |
