# Validación del DER: recorrido del flujo crítico "en papel"

Proyecto CoCo – Etapa 1 – 15/12/2026

El criterio de cierre de la Etapa 1 es que **el flujo crítico se pueda
recorrer sobre el DER sin que falte ningún dato**. Este documento hace ese
recorrido con un ejemplo concreto, paso por paso, indicando qué filas se
escriben en cada tabla.

Además de hacerlo "en papel", el recorrido se ejecutó sobre una base real:

- [`anexos/der-v2-referencia.sql`](anexos/der-v2-referencia.sql) crea las 25
  tablas del [DER v2.0](07-der.md) con sus claves, `CHECK` y columnas
  generadas.
- [`anexos/prueba-flujo-critico.sql`](anexos/prueba-flujo-critico.sql) carga el
  ejemplo de abajo con `INSERT`/`UPDATE` (lo que en la Etapa 5 harán los
  servicios de Laravel) y prueba que la base rechace lo que tiene que
  rechazar.

Se ejecutaron en **MariaDB 10.11** (la familia del motor que David usa con
XAMPP) el 15/12/2026: las 25 tablas se crearon sin errores y los 15 pasos
dieron el resultado esperado (detalle al final).

## Datos del ejemplo

| Qué | Datos |
|---|---|
| Comedor | "Comedor Los Pibes" (Lanús). Propietaria: Ana (ADMIN) |
| Equipo | Beto (COCINA), Carla (STOCK), Dami (MENU) |
| Turnos | Desayuno, Almuerzo, Merienda, Cena (los cuatro por defecto, RN-11) |
| Productos | Arroz: 10 kg (mínimo 5) · Pollo: 10 kg (mínimo 5) · Cebolla: 30 u (mínimo 10) |
| Receta | "Arroz con pollo", rinde 10: Arroz 1 kg, Pollo 1,5 kg, Cebolla 3 u |
| "Hoy" | Miércoles 16/12/2026 |

## Paso a paso

### 1. Dar de alta el stock (CU-18)

| Tabla | Filas |
|---|---|
| `productos` | 3 filas con `stock_actual` 10, 10 y 30 y su `stock_minimo` |
| `movimientos_stock` | 3 filas tipo `inicial` (+10, +10, +30) con `saldo_resultante` y `usuario_id` = Carla |

Dato que faltaba en la v1: el tipo `inicial` (antes había que disfrazarlo de
"ajuste").

### 2. Cargar la receta (CU-01)

| Tabla | Filas |
|---|---|
| `recetas` | "Arroz con pollo", `porciones_base` 10, `creado_por` Dami |
| `receta_ingredientes` | (Arroz, 1,000), (Pollo, 1,500), (Cebolla, 3) |

Intentar otra receta "Arroz con pollo" en el mismo comedor **falla** por la
UQ `(comedor_id, nombre)` (CU-01 E2). En la v1 esa regla no estaba en la base.

### 3. Programar lunes, miércoles y viernes del 16 al 31/12 (CU-02)

El formulario: receta Arroz con pollo, turno Almuerzo, 70 porciones, desde
16/12 hasta 31/12, días tildados lun, mié, vie.

| Tabla | Filas |
|---|---|
| `programaciones` | 1 fila: `fecha_desde` 16/12, `fecha_hasta` 31/12, `dias_semana` = 'lun,mie,vie', `porciones_estimadas` 70, `dias_generados` 7 |
| `menus_programados` | 7 filas en `programado`: 16, 18, 21, 23, 25, 28 y 30/12, todas con `programacion_id` = 1 |

Estimación de mercadería (CU-02 paso 5, RN-04: cantidad × 70 ÷ 10 × 7 días):

| Producto | Necesario | Stock | Semáforo |
|---|---|---|---|
| Arroz | 49 kg | 10 kg | rojo |
| Pollo | 73,5 kg | 10 kg | rojo |
| Cebolla | 147 u | 30 u | rojo |

Se permite guardar igual y avisar al encargado de stock (CU-02 FA4, S-5).
Intentar un segundo almuerzo vigente el 18/12 **falla** por la UQ
`(servicio_id, fecha, vigente)` (RN-11).

### 4. Menú de hoy (CU-03)

`SELECT … FROM menus_programados WHERE comedor_id = 1 AND fecha = '2026-12-16'`
con la receta, sus ingredientes y el stock. Para 70 porciones: Arroz 7 kg,
Pollo 10,5 kg, Cebolla 21 u. Todo lo que muestra la pantalla sale del modelo:
turno, receta, porciones, estado, cantidad teórica, stock y unidad (la marca
`entera` de la unidad decide el redondeo).

### 5. Beto confirma (CU-04): 72 porciones y 9 kg de arroz

Cantidades teóricas para 72 porciones: Arroz 7,2 kg, Pollo 10,8 kg, Cebolla
21,6 → **22 u** (unidad entera, se redondea hacia arriba). Beto corrige el
arroz a 9 kg (+25 %, más del 20 % de RN-08), así que la app le pide un motivo.

Todo esto pasa en **una sola transacción** (RN-07):

| Tabla | Filas |
|---|---|
| `menus_programados` | Fila del 16/12 bloqueada con `FOR UPDATE`; se verifica `estado = 'programado'` y al final pasa a `confirmado` |
| `consumos` | 1 fila: `porciones_reales` 72, `motivo`, `clave_idempotencia` (UUID de la app), `confirmado_por` Beto, `confirmado_at` |
| `consumo_detalles` | Arroz (teórica 7,2 / real 9 / sin stock 0) · Pollo (10,8 / 10,8 / **0,8**) · Cebolla (22 / 22 / 0) |
| `productos` | Arroz 10 → **1** · Pollo 10 → **0** · Cebolla 30 → **8** |
| `movimientos_stock` | 3 filas `consumo`: −9, **−10** (solo lo que había), −22, cada una con su `consumo_detalle_id` |

El pollo muestra la regla de S-11: se confirmaron 10,8 kg pero había 10. El
stock queda en 0, el movimiento registra −10 (lo que realmente salió) y los
0,8 kg quedan en `cantidad_sin_stock` para que Carla lo revise.

### 6. Avisos después de confirmar (CU-05, CU-06, CU-04 E1)

Se generan después del `COMMIT`, así que si un aviso fallara el stock ya
quedó bien:

| Aviso (`notificaciones.tipo`) | Producto / menú | Destinatarios |
|---|---|---|
| `stock_bajo` Arroz (1 kg, mínimo 5) | Arroz | Ana, Carla, Dami |
| `sin_stock` Pollo | Pollo | Ana, Carla, Dami |
| `stock_bajo` Cebolla (8 u, mínimo 10) | Cebolla | Ana, Carla, Dami |
| `diferencia_stock` Pollo (0,8 kg sin stock) | Pollo + menú | Ana, Carla |
| `menu_cambiado` (Arroz +25 %, con motivo) | Menú del 16/12 | Ana, Carla, Dami |

Beto no recibe el aviso de cambio porque lo generó él. La alerta de stock bajo
dice "Se necesita para: Arroz con pollo (vie 18/12)" gracias a
`menus_programados` (CU-05 paso 4).

### 7. Las defensas de la base

| Intento | Resultado | Regla |
|---|---|---|
| Confirmar otra vez el menú del 16/12 | Rechazado por UQ `consumos.menu_programado_id` | RN-06 |
| Reintentar con la misma clave de idempotencia | Rechazado por UQ `clave_idempotencia`; el backend responde con el consumo original | RN-07 |
| Dejar el arroz en −4 kg | Rechazado por `CHECK (stock_actual >= 0)` | RN-18 |
| Abrir una segunda alerta de stock para el arroz | Rechazado por UQ `alerta_stock_abierta` | RN-09 |

### 8. Llega una donación de pollo (CU-20, CU-05 FA2)

Carla carga un ingreso tipo `donacion` de 12 kg ("Donación de la parroquia").
`productos.stock_actual` del pollo pasa a 12, se crea el movimiento y la
alerta abierta se cierra con `cerrada_at`. Como la columna generada
`alerta_stock_abierta` vuelve a NULL, una futura alerta del pollo se puede
abrir sin problema (verificado).

### 9. El 18/12 nadie confirmó (CU-08)

El sábado 19/12 a las 7:00 la tarea diaria busca `estado = 'programado' AND
fecha < hoy` y encuentra el almuerzo del 18/12. Beto responde "No se cocinó":

| Tabla | Cambio |
|---|---|
| `menus_programados` | `estado` = `no_realizado`, `no_realizado_por` Beto, `no_realizado_at`, `motivo_no_realizado` "No llegó el pollo" |
| `notificaciones` | El aviso `menu_sin_confirmar` se cierra (`cerrada_at`) y se crea `menu_no_realizado` |

El stock no se toca. En la v1 este caso no tenía dónde guardar quién avisó ni
por qué.

### 10. Dami quita la carga y después deshace (CU-02 FA5)

El sábado 19/12 Dami elige "Toda esta carga". La vista previa muestra **5
menús, del 21/12 al 30/12**: el 16 (confirmado) y el 18 (no realizado) ya
pasaron y no aparecen. Dami escribe "5" y confirma:

| Tabla | Cambio |
|---|---|
| `menus_programados` | 5 filas a `cancelado`, con `cancelado_por` Dami, `cancelado_at` y el mismo `cancelacion_lote` (UUID) |

Mientras tanto, alguien programa "Guiso de lentejas" el 21/12 al almuerzo:
como el arroz con pollo del 21 está cancelado (`vigente` NULL), la UQ lo
permite. Cuando Dami presiona "Deshacer", el sistema restaura los menús del
lote **salvo el 21/12**, que ya está ocupado, y se lo informa.

Calendario final del almuerzo:

| Fecha | Receta | Estado |
|---|---|---|
| 16/12 | Arroz con pollo | confirmado |
| 18/12 | Arroz con pollo | no_realizado |
| 21/12 | Arroz con pollo | cancelado (quedó en el lote) |
| 21/12 | Guiso de lentejas | programado |
| 23, 25, 28 y 30/12 | Arroz con pollo | programado (restaurados) |

### 11. Control final: el saldo coincide con los movimientos

| Producto | `stock_actual` | Suma de movimientos | Control |
|---|---|---|---|
| Arroz | 1 | 10 − 9 = 1 | OK |
| Pollo | 12 | 10 − 10 + 12 = 12 | OK |
| Cebolla | 8 | 30 − 22 = 8 | OK |

## Qué faltaba en el DER v1 y se agregó en la v2.0

El recorrido encontró estos huecos, todos corregidos (detalle en la tabla
"Qué cambió" del [DER](07-der.md)):

1. Dónde guardar un menú cocinado **sin programación** (CU-04 FA3).
2. Quién y por qué marcó un menú como **no realizado** (CU-04 FA4, CU-08).
3. Cómo **deshacer exactamente** un borrado masivo sin restaurar días de otro
   borrado (CU-02 FA5).
4. Cómo evitar que un **reintento** por corte de conexión descuente dos veces
   (CU-04 E3).
5. Cómo garantizar **una sola alerta abierta** por producto y cerrarla sola
   (CU-05).
6. Un tipo de aviso para la **diferencia de stock** que recibe el Encargado de
   stock (CU-04 E1).
7. El movimiento de **stock inicial** del alta de producto.

## Evidencia de la ejecución

Resumen de la salida de `prueba-flujo-critico.sql` en MariaDB 10.11.14
(15/12/2026). Los pasos marcados "debe fallar" muestran el error que se
esperaba; ningún otro paso dio error.

| Paso | Esperado | Obtenido |
|---|---|---|
| 1. Receta repetida | Error | `ERROR 1062 Duplicate entry '1-Arroz con pollo' for key 'uq_recetas_nombre'` |
| 2. Estimación de mercadería | 49 / 73,5 / 147, todo rojo | Igual |
| 3. Segundo almuerzo el 18/12 | Error | `ERROR 1062 … for key 'uq_menu_turno_dia'` |
| 4. Menú de hoy | 7 / 10,5 / 21 | Igual |
| 5. Confirmación | Stock 1 / 0 / 8; sin stock 0,8; movimientos −9 / −10 / −22 | Igual |
| 6. Confirmar dos veces | Error | `ERROR 1062 … for key 'uq_consumos_menu'` |
| 7. Reintento misma clave | Error | `ERROR 1062 … for key 'uq_consumos_clave'` |
| 8. Stock negativo | Error | `ERROR 4025 CONSTRAINT 'ck_productos_stock_no_negativo' failed` |
| 9. Segunda alerta abierta | Error | `ERROR 1062 … for key 'uq_alerta_stock_abierta'` |
| 10. Alerta nueva tras cerrar | Se crea | Se creó (id 7) |
| 11. Menús sin confirmar al 19/12 | El del 18/12 | Igual |
| 12. Vista previa del borrado | 5 menús, 21/12 a 30/12 | Igual |
| 13. Días que no se restauran | 21/12 | Igual |
| 14. Calendario final | Ver tabla del paso 10 | Igual |
| 15. Saldo vs movimientos | OK en los tres | OK en los tres |

Para repetirlo en Windows (con la base de XAMPP o MySQL), desde la carpeta
`docs/entregables/anexos`:

```bat
mysql -u root -p -e "CREATE DATABASE coco_der CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p coco_der < der-v2-referencia.sql
mysql -u root -p --force -t coco_der < prueba-flujo-critico.sql
```

Al terminar, la base de prueba se puede borrar con `DROP DATABASE coco_der;`.
No es la base de la aplicación (`coco`).
