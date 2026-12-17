# Anexo: Manual de uso de CoCo

> Guía para las personas que usan CoCo en un comedor: cómo hacer cada tarea en
> la **web** (computadora) y en la **app** (celular). Está pensada para leerse
> por partes: cada sección es una tarea.
>
> Las capturas de la web se sacan con los datos de demostración y se pueden
> regenerar con `docs/manual/generar-capturas.js`. Los dibujos de las
> pantallas del celular están en el [anexo de prototipos](anexo-prototipos.md).

## 1. Antes de empezar

**¿Qué es CoCo?** Una herramienta para organizar un comedor comunitario: qué
hay en la despensa, qué se cocina cada día, cuánto se gastó y qué tiene que
saber el equipo.

**¿Web o celular?**

- En la **computadora** (web) conviene hacer lo que lleva más escritura:
  cargar recetas, armar el calendario del mes, ver los gastos, invitar gente.
- En el **celular** (app) conviene lo del día a día: ver el menú de hoy,
  avisar lo cocinado, escanear la mercadería que llega, cargar un ticket.

**Roles.** Cada persona tiene uno o más roles **en cada comedor** (puede ser
cocinera en uno y encargada de stock en otro). CoCo solo muestra los botones
que corresponden a sus roles.

| Rol | Qué puede hacer |
|---|---|
| **Administrador** | Todo. Además invita gente, asigna roles y configura el comedor |
| **Planificador de menú** | Recetas, calendario de menús y confirmar lo cocinado |
| **Cocinero** | Ver el menú de hoy, confirmar lo cocinado, cambiar el menú si falta algo, editar recetas |
| **Encargado de stock** | Cargar productos, ingresos, mermas y ajustes; escanear; reporte de stock |
| **Encargado de gastos** | Cargar gastos y donaciones en dinero; ver el resumen del mes |
| **Solo lectura** | Ver todo menos los gastos, sin cambiar nada |

**Colores del stock** (en todas las pantallas):

| Color | Significa |
|---|---|
| 🟢 Verde | Hay suficiente |
| 🟡 Amarillo | Está cerca del mínimo |
| 🔴 Rojo | Por debajo del mínimo o sin stock |
| ⏰ Reloj | Vence pronto |

## 2. Entrar a CoCo

![Pantalla de ingreso](../manual/img/01-ingresar.png)

**Web:** abrir la dirección de CoCo (en la demo, `http://localhost:8000`),
escribir el email y la contraseña y tocar **Ingresar**. Si la computadora es
de uso personal, marcar *Recordarme*.

**App:** abrir CoCo, escribir email y contraseña y tocar **Ingresar**. La
primera vez hay que tocar **Cambiar servidor** y escribir la dirección que da
quien administra (por ejemplo, `http://192.168.1.40:8000`).

**Con Google:** si aparece el botón **Acceder con Google** (web) o **Ingresar
con Google** (app), se puede entrar con la cuenta de Gmail sin crear una
contraseña. Si ya tenías cuenta en CoCo con ese mismo email, entrás a la tuya.

**¿No tenés cuenta?** En la web, **Registrate**: nombre, apellido, email y una
contraseña de al menos 8 caracteres con mayúscula, número y símbolo. Te llega
un mail para activarla.

**¿Te olvidaste la contraseña?** **Me olvidé la contraseña** → escribir el
email → abrir el link que llega y elegir una nueva.

> Después de 5 intentos equivocados la cuenta se bloquea por seguridad y llega
> un mail con el botón **Desbloquear mi cuenta**.

**Elegir comedor.** Si participás en más de un comedor, CoCo muestra la lista
con tus roles en cada uno. En la app, para cambiar después: menú ☰ →
**Cambiar de comedor**.

**Unirse a un comedor.** El administrador te manda un código (o un link por
mail). En **Mis comedores** → **Unirme con un código**, escribirlo. El código
vale 24 horas y sirve una sola vez.

## 3. El tablero (inicio en la web)

![Tablero del comedor](../manual/img/02-tablero.png)

Muestra de un vistazo el menú de hoy, los avisos sin leer, los productos con
stock bajo o por vencer y los post-its del equipo. Cada tarjeta lleva a su
sección.

En la **app**, la pantalla de inicio es **Hoy** para quien cocina o planifica,
y **Stock** para el resto. Abajo hay tres botones: **Hoy**, **Semana** y
**Stock**. Arriba, la campana 🔔 (avisos) y el menú ☰ con el resto.

## 4. Stock

### 4.1 Ver qué hay

![Lista de stock](../manual/img/03-stock.png)

**Web:** menú **Stock**. Se puede buscar por nombre o marca (con escribir el
comienzo alcanza) y filtrar por categoría, *Stock bajo* o *Por vencer*.
**App:** botón **Stock** de abajo.

Tocando un producto se ve su detalle e **historial**: cada entrada y salida,
quién la hizo, por qué y el saldo después de cada movimiento.

![Detalle e historial de un producto](../manual/img/04-producto.png)

### 4.2 Cargar mercadería que llegó (escanear)

En la **app**: Stock → **Escanear** y apuntar la cámara al código de barras.

- Si el producto **ya existe**, se abre directamente para registrar el
  ingreso.
- Si el código es **nuevo**, CoCo pregunta **¿Qué producto es?** y sugiere
  productos parecidos. Por ejemplo, un arroz de otra marca es el mismo
  producto "Arroz" que ya tienen: se elige ese y el código queda asociado.
  Si es algo nuevo de verdad, **Producto nuevo**: CoCo trae el nombre y la
  marca de Open Food Facts cuando los conoce, y se completan la categoría, la
  unidad (kg, l, unidades…) y el stock mínimo.

Para registrar el ingreso: tipo **Compra** o **Donación**, cantidad y, si
tiene, fecha de vencimiento. Si hay varios ingresos con vencimientos
distintos, CoCo recuerda el más próximo.

> La mercadería donada **no** se carga en Gastos: entra solo al stock, como
> ingreso de tipo Donación.

### 4.3 Mermas y ajustes

Detalle del producto → **Registrar movimiento**:

- **Merma**: algo se echó a perder o se rompió.
- **Ajuste**: al contar, había más o menos de lo que decía CoCo.

Las dos piden una observación (por qué). El stock nunca queda negativo.
Los movimientos no se borran ni se editan: si hubo un error, se corrige con
otro ajuste, y así queda todo registrado.

### 4.4 Reporte de stock y Excel

![Reporte de stock](../manual/img/05-reporte-stock.png)

**Web:** Stock → **Reporte**. Para un rango de fechas muestra, por producto,
cuánto entró (compras y donaciones), cuánto se consumió, las mermas y ajustes
y el stock actual. **Descargar Excel** o **CSV** baja la planilla (solo
Administrador y Encargado de stock).

## 5. Recetas

![Lista de recetas](../manual/img/06-recetas.png)

**Web:** menú **Recetas** → **Nueva receta**. Se escribe el nombre, para
cuántas porciones rinde y los ingredientes con su cantidad (eligiendo
productos del stock). Al programarla para otra cantidad de porciones, CoCo
recalcula todo.

![Detalle de una receta](../manual/img/07-receta.png)

Editar una receta cambia también los menús que todavía no se cocinaron,
incluido el de hoy. Los ya cocinados no cambian.

## 6. Programar el menú

### 6.1 Programar

![Programar un menú](../manual/img/08-programar.png)

**Web:** **Menú** → **Programar**. En un solo formulario:

1. La **receta** y el **turno** (Desayuno, Almuerzo, Merienda, Cena o los que
   haya definido el comedor).
2. **Desde** y **hasta** (para un solo día, la misma fecha).
3. Los **días de la semana** (todos marcados al empezar; destildar los que no
   abre el comedor).
4. Las porciones.

CoCo muestra si alcanza la mercadería para esos días. Si algún día ese turno
ya tenía menú, pregunta si **reemplazarlo** o **saltearlo**. Se puede
programar hasta fin de año.

### 6.2 Calendario

![Calendario de menús](../manual/img/09-calendario.png)

**Web:** **Menú** muestra el mes por turno. **App:** botón **Semana**.
Tocando un día se ve el detalle.

### 6.3 Quitar un menú de varios días

Desde el detalle de un menú → **Quitar de varios días**. CoCo muestra la
lista de días que se van a quitar (solo futuros y sin cocinar) y pide escribir
la cantidad para confirmar. Si fue un error, **Deshacer** los vuelve a poner.

## 7. Cocinar

### 7.1 Menú de hoy

![Menú de hoy](../manual/img/10-hoy.png)

**Web:** menú **Hoy**. **App:** botón **Hoy**. Para cada turno se ve la
receta, las porciones y los ingredientes con su color de stock.

### 7.2 Avisar lo cocinado

Al terminar, **Cocinar este menú** (web) o **Cocinar** (app). Se revisan las
cantidades y se toca **Confirmar**: CoCo descuenta todo del stock de una vez
y el menú queda como **Cocinado · stock descontado**.

- Si se usó **menos** de algo, se baja la cantidad.
- Si se cocinó para más gente, se suben las **porciones** y CoCo recalcula.
- **Usé otro**: si faltó un ingrediente y se usó otro (carne en lugar de
  pollo), se elige el que se usó. El stock baja del que se usó de verdad y la
  receta no cambia.
- **+ Agregar un producto**: algo que la receta no tenía.
- **Guardar lo que cociné como receta nueva**: opcional, si salió una
  variante que conviene repetir.

Si alguien cambió ingredientes, el planificador recibe un aviso. Confirmar
necesita conexión a internet; si se corta, CoCo no descuenta nada a medias.

### 7.3 Si no se puede cocinar lo programado

- **Cambiar menú**: elegir otra receta para hoy (por ejemplo, porque falta
  un ingrediente). Se avisa al equipo.
- **No se cocina hoy**: indicar el motivo. El menú queda como *No realizado*.
- **Cocinar sin programar**: si se cocinó algo que no estaba en el
  calendario, elegir receta, turno y porciones.

Después de cambiar el menú o marcar que no se cocinó, CoCo ofrece **dejar una
nota al equipo** en el tablero de post-its.

> Si un menú del día anterior quedó sin confirmar, CoCo avisa. Se puede
> confirmar hasta 7 días después; pasado ese plazo, solo el administrador.

## 8. Avisos

![Avisos](../manual/img/11-avisos.png)

La campana 🔔 muestra cuántos avisos hay sin leer. CoCo avisa solo:

- **Stock bajo** de un producto que se usa en los próximos menús.
- **Productos por vencer**.
- **Menú sin confirmar** del día anterior.
- **Cambios de menú** o de ingredientes.

Además, cualquiera del equipo (salvo Solo lectura) puede **enviar un aviso**
a todo el comedor, a un rol (por ejemplo, Cocina) o a personas puntuales.

**Notificaciones en el celular:** si el comedor lo tiene activado, los avisos
también llegan como notificación aunque la app esté cerrada. Al tocarla se
abre la bandeja.

**Mis avisos:** en **Mi perfil** (web) o en la campana → ⋮ → **Mis avisos**
(app), cada persona puede dejar de recibir los avisos de *por vencer* o de
*menú sin confirmar*. Los avisos manuales siempre llegan.

## 9. Post-its

![Tablero de post-its](../manual/img/12-postits.png)

Notas cortas que quedan a la vista del equipo ("El jueves viene el camión de
la donación"). Se puede elegir un color, para quién es (todos o un rol) y
hasta qué día se muestra. Quien la escribió, o el administrador, la saca del
tablero cuando ya no hace falta.

**Web:** menú **Post-its**. **App:** menú ☰ → **Post-its**.

## 10. Gastos y donaciones en dinero

Solo para el Administrador y el Encargado de gastos.

### 10.1 Cargar un ticket

![Cargar un gasto](../manual/img/14-cargar-gasto.png)

**App:** menú ☰ → **Cargar gasto o donación**. **Web:** **Gastos** →
**Cargar**.

- **Gasto**: fecha, categoría (Alimentos, Gas y servicios, Limpieza e
  higiene, Utensilios y equipamiento, Transporte, Otros), monto total del
  ticket y una descripción corta. En la app se puede **sacar una foto** del
  ticket.
- **Donación en dinero**: fecha, monto y quién donó.

Un gasto se puede corregir hasta un mes después.

### 10.2 Ver el mes

![Gastos del mes](../manual/img/13-gastos.png)

**Web:** **Gastos** muestra el total gastado y el donado del mes (por
separado), cuánto se fue en cada categoría y la lista de tickets. Con las
flechas se cambia de mes. **Descargar Excel** o **CSV** baja el detalle.

Las categorías se pueden renombrar o agregar en **Gastos** → **Categorías**
(administrador).

## 11. Administrar el comedor

Solo para el Administrador.

### 11.1 Colaboradores y roles

![Colaboradores](../manual/img/15-colaboradores.png)

**Web:** **Colaboradores**.

- **Invitar**: elegir el rol inicial y, si se quiere, el email. CoCo genera un
  código (y manda el mail con el link). Vale 24 horas.
- **Roles**: marcar o desmarcar las casillas de cada persona y tocar
  **Aplicar**. Una persona puede tener varios roles.
- **Quitar del comedor**: la persona deja de ver el comedor; lo que cargó
  queda registrado con su nombre.

El dueño del comedor no puede perder el rol de administrador.

### 11.2 Configuración

![Configuración del comedor](../manual/img/16-configuracion.png)

**Web:** **Configuración**.

- **Turnos**: los momentos en que el comedor da de comer (por ejemplo,
  Almuerzo o "Retiro de vianda").
- **Centro de avisos**: activar o desactivar para todo el comedor los avisos
  de *por vencer* y *menú sin confirmar*, cuántos días antes avisar del
  vencimiento y **a qué hora** se mandan los avisos del día.

## 12. Preguntas frecuentes

| Pregunta | Respuesta |
|---|---|
| La app dice "No se pudo conectar con CoCo" | Revisar el wifi y que la computadora del servidor esté prendida. En la demo, que el celular y la PC estén en la misma red y la VPN apagada |
| Me pide ingresar de nuevo | Por seguridad, la sesión del celular se cierra después de 7 días sin usar la app |
| No veo un botón que otra persona sí ve | Depende de los roles en ese comedor. Pedirle al administrador que los revise |
| Cargué mal una cantidad de stock | Hacer un **Ajuste** con la observación "corrección": el historial queda completo |
| Confirmé un menú por error | Un menú cocinado no se puede reabrir. El administrador puede corregir el stock con ajustes |
| No me llegan las notificaciones al celular | Revisar el permiso de notificaciones de CoCo en los ajustes de Android y que el ahorro de batería no la cierre. Los avisos igual están en la campana |
