-- =============================================================================
-- CoCo – Recorrido del flujo crítico sobre el DER v2.0 (Etapa 1)
-- =============================================================================
-- Ejecuta "en papel", pero sobre una base real, el flujo
--   receta -> programación -> menú de hoy -> confirmación -> descuento de stock
--   -> alertas -> menú sin confirmar -> borrado masivo y deshacer
-- con los datos del ejemplo de docs/entregables/07-validacion-flujo-critico.md.
--
-- Hace a mano, con INSERT y UPDATE, lo que en la Etapa 5 harán los servicios de
-- Laravel. Sirve para comprobar que al modelo no le falta ningún dato y que la
-- base rechaza lo que tiene que rechazar.
--
-- Cómo ejecutarlo (sobre la base creada con der-v2-referencia.sql):
--   mysql -u root -p --force coco_der < prueba-flujo-critico.sql
-- --force hace que el cliente siga después de un error: los pasos marcados
-- "DEBE FALLAR" muestran el error esperado y el script continúa.
--
-- "Hoy" se simula como miércoles 16/12/2026.
-- =============================================================================

SET NAMES utf8mb4;
-- Fija el reloj de la sesión: NOW() devuelve el 16/12/2026 a las 13:40.
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-16 13:40:00');

-- --- Preparación: personas, comedor, membresías y roles (CU-09, CU-12, CU-15) --
INSERT INTO usuarios (id, nombre, apellido, email, password, email_verificado_at) VALUES
 (1, 'Ana',   'Admin',       'ana@ejemplo.test',   '$2y$12$hashDePrueba', NOW()),
 (2, 'Beto',  'Cocinero',    'beto@ejemplo.test',  '$2y$12$hashDePrueba', NOW()),
 (3, 'Carla', 'Stock',       'carla@ejemplo.test', '$2y$12$hashDePrueba', NOW()),
 (4, 'Dami',  'Planificador','dami@ejemplo.test',  '$2y$12$hashDePrueba', NOW());

INSERT INTO comedores (id, propietario_id, nombre, direccion, localidad, provincia)
VALUES (1, 1, 'Comedor Los Pibes', 'Calle Falsa 123', 'Lanús', 'Buenos Aires');

INSERT INTO membresias (id, comedor_id, usuario_id) VALUES (1,1,1),(2,1,2),(3,1,3),(4,1,4);
INSERT INTO membresia_roles (membresia_id, rol_id, asignado_por) VALUES
 (1,1,1),   -- Ana: ADMIN
 (2,3,1),   -- Beto: COCINA
 (3,4,1),   -- Carla: STOCK
 (4,2,1);   -- Dami: MENU

INSERT INTO servicios (id, comedor_id, nombre, hora, orden) VALUES
 (1,1,'Desayuno','08:30',1),(2,1,'Almuerzo','12:30',2),(3,1,'Merienda','16:30',3),(4,1,'Cena','20:00',4);

-- --- Stock inicial (CU-18): saldo + movimiento "inicial" en la misma operación --
INSERT INTO productos (id, comedor_id, categoria_id, unidad_medida_id, nombre, stock_actual, stock_minimo) VALUES
 (1, 1, 1, 1, 'Arroz',   10, 5),   -- kg
 (2, 1, 3, 1, 'Pollo',   10, 5),   -- kg
 (3, 1, 4, 5, 'Cebolla', 30, 10);  -- unidades
INSERT INTO movimientos_stock (comedor_id, producto_id, tipo, cantidad, saldo_resultante, usuario_id, created_at) VALUES
 (1,1,'inicial',10,10,3,NOW()),(1,2,'inicial',10,10,3,NOW()),(1,3,'inicial',30,30,3,NOW());

-- --- CU-01: receta "Arroz con pollo" para 10 porciones -------------------------
INSERT INTO recetas (id, comedor_id, nombre, porciones_base, creado_por) VALUES (1,1,'Arroz con pollo',10,4);
INSERT INTO receta_ingredientes (receta_id, producto_id, cantidad) VALUES (1,1,1.000),(1,2,1.500),(1,3,3);

SELECT '1. CU-01 E2: receta con nombre repetido (DEBE FALLAR)' AS paso;
INSERT INTO recetas (comedor_id, nombre, porciones_base, creado_por) VALUES (1,'Arroz con pollo',20,4);

-- --- CU-02: lun, mié y vie del 16/12 al 31/12, almuerzo, 70 porciones ----------
INSERT INTO programaciones (id, comedor_id, receta_id, servicio_id, fecha_desde, fecha_hasta, dias_semana, porciones_estimadas, dias_generados, creado_por)
VALUES (1,1,1,2,'2026-12-16','2026-12-31','lun,mie,vie',70,7,4);
INSERT INTO menus_programados (comedor_id, programacion_id, servicio_id, fecha, receta_id, porciones_estimadas) VALUES
 (1,1,2,'2026-12-16',1,70),(1,1,2,'2026-12-18',1,70),(1,1,2,'2026-12-21',1,70),(1,1,2,'2026-12-23',1,70),
 (1,1,2,'2026-12-25',1,70),(1,1,2,'2026-12-28',1,70),(1,1,2,'2026-12-30',1,70);

SELECT '2. CU-02 paso 5: mercadería necesaria para los 7 días vs stock (RN-04)' AS paso;
SELECT p.nombre,
       ROUND(ri.cantidad * pr.porciones_estimadas / r.porciones_base * pr.dias_generados, 3) AS necesario,
       p.stock_actual,
       CASE WHEN p.stock_actual < ri.cantidad * pr.porciones_estimadas / r.porciones_base * pr.dias_generados THEN 'rojo'
            WHEN p.stock_actual - ri.cantidad * pr.porciones_estimadas / r.porciones_base * pr.dias_generados <= p.stock_minimo THEN 'amarillo'
            ELSE 'verde' END AS semaforo
FROM programaciones pr
JOIN recetas r ON r.id = pr.receta_id
JOIN receta_ingredientes ri ON ri.receta_id = r.id
JOIN productos p ON p.id = ri.producto_id
WHERE pr.id = 1;

SELECT '3. RN-11: segundo almuerzo vigente el 18/12 (DEBE FALLAR)' AS paso;
INSERT INTO menus_programados (comedor_id, servicio_id, fecha, receta_id, porciones_estimadas) VALUES (1,2,'2026-12-18',1,50);

-- --- CU-03: menú de hoy (16/12) con cantidades escaladas a 70 porciones --------
SELECT '4. CU-03: menú de hoy' AS paso;
SELECT s.nombre AS turno, r.nombre AS receta, m.porciones_estimadas, m.estado, p.nombre AS ingrediente,
       IF(u.entera, CEIL(ri.cantidad * m.porciones_estimadas / r.porciones_base),
                    ROUND(ri.cantidad * m.porciones_estimadas / r.porciones_base, 3)) AS teorica,
       p.stock_actual
FROM menus_programados m
JOIN servicios s ON s.id = m.servicio_id
JOIN recetas r ON r.id = m.receta_id
JOIN receta_ingredientes ri ON ri.receta_id = r.id
JOIN productos p ON p.id = ri.producto_id
JOIN unidades_medida u ON u.id = p.unidad_medida_id
WHERE m.comedor_id = 1 AND m.fecha = '2026-12-16' AND m.estado <> 'cancelado';

-- --- CU-04: Beto confirma 72 porciones; usó 9 kg de arroz (+25 %) --------------
-- Todo en UNA transacción (RN-07). El backend bloquea las filas con FOR UPDATE.
START TRANSACTION;
SELECT estado FROM menus_programados WHERE id = 1 FOR UPDATE;           -- debe ser 'programado'
INSERT INTO consumos (id, menu_programado_id, porciones_reales, motivo, clave_idempotencia, confirmado_por, confirmado_at, created_at)
VALUES (1, 1, 72, 'Se pasó el arroz, quedó más seco', '8f14e45f-ceea-4e7a-9d2b-000000000001', 2, '2026-12-16 13:40:00', NOW());
INSERT INTO consumo_detalles (id, consumo_id, producto_id, cantidad_teorica, cantidad_real, cantidad_sin_stock, created_at) VALUES
 (1, 1, 1, 7.200,  9.000, 0,     NOW()),   -- arroz: hay 10, alcanza
 (2, 1, 2, 10.800, 10.800, 0.800, NOW()),  -- pollo: hay 10, faltan 0,8 (S-11)
 (3, 1, 3, 22,     22,     0,     NOW());  -- cebolla: 21,6 redondeado hacia arriba (unidad)
UPDATE productos SET stock_actual = stock_actual - 9.000  WHERE id = 1;   -- 10 - 9 = 1
UPDATE productos SET stock_actual = 0                     WHERE id = 2;   -- min(10, 10,8) = 10 -> 0
UPDATE productos SET stock_actual = stock_actual - 22     WHERE id = 3;   -- 30 - 22 = 8
INSERT INTO movimientos_stock (comedor_id, producto_id, tipo, cantidad, saldo_resultante, consumo_detalle_id, usuario_id, created_at) VALUES
 (1, 1, 'consumo', -9.000,  1, 1, 2, '2026-12-16 13:40:00'),
 (1, 2, 'consumo', -10.000, 0, 2, 2, '2026-12-16 13:40:00'),  -- solo lo realmente descontado
 (1, 3, 'consumo', -22,     8, 3, 2, '2026-12-16 13:40:00');
UPDATE menus_programados SET estado = 'confirmado' WHERE id = 1;
COMMIT;

-- --- Después del COMMIT: avisos (CU-05, CU-06 y CU-04 E1) ----------------------
INSERT INTO notificaciones (id, comedor_id, tipo, titulo, mensaje, producto_id, menu_programado_id, created_at) VALUES
 (1,1,'stock_bajo','Stock bajo: Arroz','Quedan 1 kg de Arroz (mínimo 5 kg). Se necesita para: Arroz con pollo (vie 18/12)',1,NULL,NOW()),
 (2,1,'sin_stock','Sin stock: Pollo','No queda Pollo. Se necesita para: Arroz con pollo (vie 18/12)',2,NULL,NOW()),
 (3,1,'stock_bajo','Stock bajo: Cebolla','Quedan 8 u de Cebolla (mínimo 10 u)',3,NULL,NOW()),
 (4,1,'diferencia_stock','Diferencia de stock: Pollo','Se confirmaron 10,8 kg de Pollo pero había 10 kg. Revisá si entró mercadería sin cargar',2,1,NOW()),
 (5,1,'menu_cambiado','Cambio en el almuerzo del 16/12','Arroz +25 % (9 kg en lugar de 7,2). Motivo: Se pasó el arroz, quedó más seco',NULL,1,NOW());
-- Destinatarios según la matriz de 06-casos-de-uso.md (sin quien lo generó: Beto)
INSERT INTO notificacion_destinatarios (notificacion_id, usuario_id) VALUES
 (1,1),(1,3),(1,4), (2,1),(2,3),(2,4), (3,1),(3,3),(3,4), (4,1),(4,3), (5,1),(5,3),(5,4);

SELECT '5. Resultado de la confirmación: stock y movimientos' AS paso;
SELECT p.nombre, p.stock_actual, p.stock_minimo, d.cantidad_teorica, d.cantidad_real, d.cantidad_sin_stock, ms.cantidad AS movimiento
FROM consumo_detalles d JOIN productos p ON p.id = d.producto_id JOIN movimientos_stock ms ON ms.consumo_detalle_id = d.id
WHERE d.consumo_id = 1;

SELECT '6. RN-06: confirmar otra vez el mismo menú (DEBE FALLAR)' AS paso;
INSERT INTO consumos (menu_programado_id, porciones_reales, clave_idempotencia, confirmado_por, confirmado_at)
VALUES (1, 72, '8f14e45f-ceea-4e7a-9d2b-000000000002', 4, NOW());

SELECT '7. RN-07: reintento con la misma clave (DEBE FALLAR; el backend devuelve el consumo 1)' AS paso;
INSERT INTO consumos (menu_programado_id, porciones_reales, clave_idempotencia, confirmado_por, confirmado_at)
VALUES (2, 72, '8f14e45f-ceea-4e7a-9d2b-000000000001', 2, NOW());

SELECT '8. RN-18: dejar el stock negativo (DEBE FALLAR)' AS paso;
UPDATE productos SET stock_actual = stock_actual - 5 WHERE id = 1;

SELECT '9. RN-09: segunda alerta abierta para el Arroz (DEBE FALLAR)' AS paso;
INSERT INTO notificaciones (comedor_id, tipo, titulo, mensaje, producto_id) VALUES (1,'sin_stock','x','x',1);

-- --- CU-20 + CU-05 FA2: Carla carga la donación de pollo -> se cierra la alerta --
UPDATE productos SET stock_actual = 12 WHERE id = 2;
INSERT INTO movimientos_stock (comedor_id, producto_id, tipo, cantidad, saldo_resultante, usuario_id, observacion, created_at)
VALUES (1, 2, 'donacion', 12, 12, 3, 'Donación de la parroquia', NOW());
UPDATE notificaciones SET cerrada_at = NOW() WHERE alerta_stock_abierta = 2;

SELECT '10. Con la alerta cerrada, una nueva alerta de Pollo SÍ se puede abrir' AS paso;
INSERT INTO notificaciones (comedor_id, tipo, titulo, mensaje, producto_id) VALUES (1,'stock_bajo','prueba','prueba',2);
SELECT id, tipo, producto_id, cerrada_at, alerta_stock_abierta FROM notificaciones WHERE producto_id = 2;

-- --- CU-08: el jueves 17 a las 7:00 no hay pendientes; el sábado 19 sí (18/12) --
SET TIMESTAMP = UNIX_TIMESTAMP('2026-12-19 07:00:00');
SELECT '11. CU-08: menús sin confirmar al 19/12' AS paso;
SELECT id, fecha, estado FROM menus_programados
WHERE comedor_id = 1 AND estado = 'programado' AND fecha < CURDATE();

-- CU-04 FA4 desde el aviso: "No se cocinó" el 18/12
UPDATE menus_programados
SET estado = 'no_realizado', no_realizado_por = 2, no_realizado_at = NOW(), motivo_no_realizado = 'No llegó el pollo'
WHERE id = 2 AND estado = 'programado';

-- --- CU-02 FA5: Dami quita "toda esta carga" (solo futuros en programado) -------
-- (sábado 19/12: los días 16 y 18 ya pasaron y no se tocan)
SELECT '12. CU-02 FA5: vista previa del borrado masivo' AS paso;
SELECT COUNT(*) AS a_quitar, MIN(fecha) AS desde, MAX(fecha) AS hasta
FROM menus_programados WHERE programacion_id = 1 AND estado = 'programado' AND fecha > CURDATE();

UPDATE menus_programados
SET estado = 'cancelado', cancelado_por = 4, cancelado_at = NOW(), cancelacion_lote = 'c4ca4238-a0b9-4382-8dcc-509a6f75849b'
WHERE programacion_id = 1 AND estado = 'programado' AND fecha > CURDATE();

-- Mientras tanto se programa otra cosa el 21/12 en el almuerzo: el cancelado no bloquea
INSERT INTO recetas (id, comedor_id, nombre, porciones_base, creado_por) VALUES (2,1,'Guiso de lentejas',10,4);
INSERT INTO menus_programados (comedor_id, servicio_id, fecha, receta_id, porciones_estimadas) VALUES (1,2,'2026-12-21',2,70);

-- Deshacer: vuelve a 'programado' el lote, SALVO los días que ya se volvieron a ocupar
SELECT '13. Deshacer: días del lote que no se pueden restaurar (se informan)' AS paso;
SELECT m.fecha FROM menus_programados m
WHERE m.cancelacion_lote = 'c4ca4238-a0b9-4382-8dcc-509a6f75849b'
  AND EXISTS (SELECT 1 FROM menus_programados o WHERE o.servicio_id = m.servicio_id AND o.fecha = m.fecha AND o.vigente = 1);

UPDATE menus_programados m
SET estado = 'programado', cancelado_por = NULL, cancelado_at = NULL, cancelacion_lote = NULL
WHERE m.cancelacion_lote = 'c4ca4238-a0b9-4382-8dcc-509a6f75849b'
  AND m.fecha <> '2026-12-21';   -- el backend arma esta lista con la consulta anterior

SELECT '14. Estado final del calendario de diciembre (almuerzo)' AS paso;
SELECT m.fecha, r.nombre AS receta, m.estado, m.cancelacion_lote IS NOT NULL AS quedo_cancelado
FROM menus_programados m JOIN recetas r ON r.id = m.receta_id
WHERE m.servicio_id = 2 ORDER BY m.fecha, m.id;

SET TIMESTAMP = DEFAULT;

SELECT '15. Saldo = suma de movimientos (RN-18)' AS paso;
SELECT p.nombre, p.stock_actual, SUM(ms.cantidad) AS suma_movimientos,
       IF(p.stock_actual = SUM(ms.cantidad), 'OK', 'DIFERENCIA') AS control
FROM productos p JOIN movimientos_stock ms ON ms.producto_id = p.id GROUP BY p.id;
