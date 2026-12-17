-- =============================================================================
-- CoCo – DER v2.0 – Script SQL de REFERENCIA (Etapa 1)
-- =============================================================================
-- ¿Qué es este archivo?
--   Es la traducción a SQL del diccionario de datos de docs/entregables/07-der.md.
--   Sirve para dos cosas:
--     1. Validar el modelo: se ejecutó completo en MariaDB 10.11 (el motor que
--        David usa con XAMPP) y junto con él se probaron las reglas que defiende
--        la base (ver la prueba al final de docs/entregables/07-validacion-flujo-critico.md).
--     2. Ser el anexo "componentes de base de datos" del documento final.
--
-- ¿Por qué "de referencia" y no el script oficial?
--   En la Etapa 3 la base se crea con MIGRACIONES de Laravel, que son la fuente
--   de verdad (versionadas, reversibles y probadas con `php artisan test`).
--   Este script se mantiene alineado con el DER mientras dure el diseño; si
--   difiere de las migraciones, mandan las migraciones.
--
-- Cómo ejecutarlo (base vacía de prueba, NO la de la app):
--   mysql -u root -p -e "CREATE DATABASE coco_der CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--   mysql -u root -p coco_der < der-v2-referencia.sql
--
-- Convenciones: InnoDB (transacciones y claves foráneas), utf8mb4 (acentos y ñ).
-- Las FK sin ON DELETE usan el comportamiento por defecto, RESTRICT: no se
-- puede borrar un registro "padre" que tiene "hijos". CoCo usa bajas lógicas.
-- =============================================================================

SET NAMES utf8mb4;
SET default_storage_engine = InnoDB;

-- -----------------------------------------------------------------------------
-- Módulo 1: Acceso, comedores y roles
-- -----------------------------------------------------------------------------

-- Una persona registrada, independiente de los comedores en que participe.
CREATE TABLE usuarios (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre              VARCHAR(80)  NOT NULL,
    apellido            VARCHAR(80)  NOT NULL,
    email               VARCHAR(150) NOT NULL,
    celular             VARCHAR(30)  NULL,
    password            VARCHAR(255) NULL COMMENT 'Hash bcrypt. NULL si entra solo con Google',
    proveedor_login     ENUM('local','google') NOT NULL DEFAULT 'local',
    proveedor_id        VARCHAR(100) NULL,
    email_verificado_at TIMESTAMP NULL,
    remember_token      VARCHAR(100) NULL,
    intentos_fallidos   TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Fallidos seguidos (CU-10 E3)',
    bloqueado_at        TIMESTAMP NULL COMMENT 'Bloqueada al 5.º intento; se desbloquea por mail',
    activo              BOOLEAN NOT NULL DEFAULT TRUE,
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    CONSTRAINT uq_usuarios_email UNIQUE (email)
);

-- Cada comedor es privado de su propietario (que siempre es ADMIN).
CREATE TABLE comedores (
    id                     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    propietario_id         BIGINT UNSIGNED NOT NULL,
    nombre                 VARCHAR(120) NOT NULL,
    direccion              VARCHAR(150) NOT NULL,
    localidad              VARCHAR(80)  NOT NULL,
    provincia              VARCHAR(60)  NOT NULL,
    codigo_postal          VARCHAR(10)  NULL,
    alerta_vencimiento     BOOLEAN NOT NULL DEFAULT TRUE,
    dias_aviso_vencimiento TINYINT UNSIGNED NOT NULL DEFAULT 7,
    alerta_menu_sin_confirmar BOOLEAN NOT NULL DEFAULT TRUE,
    hora_avisos            TIME NOT NULL DEFAULT '07:00:00' COMMENT 'Hora de los avisos diarios (CU-17)',
    activo                 BOOLEAN NOT NULL DEFAULT TRUE,
    created_at             TIMESTAMP NULL,
    updated_at             TIMESTAMP NULL,
    CONSTRAINT fk_comedores_propietario FOREIGN KEY (propietario_id) REFERENCES usuarios (id),
    CONSTRAINT uq_comedores_propietario_nombre UNIQUE (propietario_id, nombre),
    CONSTRAINT ck_comedores_dias_aviso CHECK (dias_aviso_vencimiento BETWEEN 1 AND 30)
);

-- Catálogo fijo de seis roles (lo carga un seeder).
CREATE TABLE roles (
    id          TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo      VARCHAR(20)  NOT NULL,
    nombre      VARCHAR(50)  NOT NULL,
    descripcion VARCHAR(255) NULL,
    CONSTRAINT uq_roles_codigo UNIQUE (codigo)
);

-- Código de invitación de un solo uso. Se crea antes que membresias porque
-- membresias la referencia.
CREATE TABLE invitaciones (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id     BIGINT UNSIGNED NOT NULL,
    codigo         CHAR(8) NOT NULL,
    email          VARCHAR(150) NULL,
    rol_inicial_id TINYINT UNSIGNED NOT NULL,
    creada_por     BIGINT UNSIGNED NOT NULL,
    vence_at       TIMESTAMP NOT NULL,
    usada_por      BIGINT UNSIGNED NULL,
    usada_at       TIMESTAMP NULL,
    anulada_at     TIMESTAMP NULL,
    created_at     TIMESTAMP NULL,
    updated_at     TIMESTAMP NULL,
    CONSTRAINT uq_invitaciones_codigo UNIQUE (codigo),
    CONSTRAINT fk_invitaciones_comedor   FOREIGN KEY (comedor_id)     REFERENCES comedores (id),
    CONSTRAINT fk_invitaciones_rol       FOREIGN KEY (rol_inicial_id) REFERENCES roles (id),
    CONSTRAINT fk_invitaciones_creada    FOREIGN KEY (creada_por)     REFERENCES usuarios (id),
    CONSTRAINT fk_invitaciones_usada     FOREIGN KEY (usada_por)      REFERENCES usuarios (id)
);

-- "Esta persona participa de este comedor". Muchos a muchos usuarios-comedores.
CREATE TABLE membresias (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id    BIGINT UNSIGNED NOT NULL,
    usuario_id    BIGINT UNSIGNED NOT NULL,
    estado        ENUM('activo','baja') NOT NULL DEFAULT 'activo',
    invitacion_id BIGINT UNSIGNED NULL COMMENT 'NULL para el propietario',
    baja_at       TIMESTAMP NULL,
    created_at    TIMESTAMP NULL,
    updated_at    TIMESTAMP NULL,
    CONSTRAINT uq_membresias_comedor_usuario UNIQUE (comedor_id, usuario_id),
    CONSTRAINT fk_membresias_comedor    FOREIGN KEY (comedor_id)    REFERENCES comedores (id),
    CONSTRAINT fk_membresias_usuario    FOREIGN KEY (usuario_id)    REFERENCES usuarios (id),
    CONSTRAINT fk_membresias_invitacion FOREIGN KEY (invitacion_id) REFERENCES invitaciones (id)
);

-- Roles de una persona en un comedor (uno o más). PK compuesta.
CREATE TABLE membresia_roles (
    membresia_id BIGINT UNSIGNED  NOT NULL,
    rol_id       TINYINT UNSIGNED NOT NULL,
    asignado_por BIGINT UNSIGNED  NOT NULL,
    created_at   TIMESTAMP NULL,
    updated_at   TIMESTAMP NULL,
    PRIMARY KEY (membresia_id, rol_id),
    CONSTRAINT fk_membresia_roles_membresia FOREIGN KEY (membresia_id) REFERENCES membresias (id) ON DELETE CASCADE,
    CONSTRAINT fk_membresia_roles_rol       FOREIGN KEY (rol_id)       REFERENCES roles (id),
    CONSTRAINT fk_membresia_roles_asignado  FOREIGN KEY (asignado_por) REFERENCES usuarios (id)
);

-- Celulares para push (mejora del final).
CREATE TABLE dispositivos (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id    BIGINT UNSIGNED NOT NULL,
    token_push    VARCHAR(255) NOT NULL,
    ultimo_uso_at TIMESTAMP NULL,
    created_at    TIMESTAMP NULL,
    updated_at    TIMESTAMP NULL,
    CONSTRAINT uq_dispositivos_token UNIQUE (token_push),
    CONSTRAINT fk_dispositivos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
);

-- -----------------------------------------------------------------------------
-- Módulo 2: Stock
-- -----------------------------------------------------------------------------

CREATE TABLE unidades_medida (
    id     TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(10) NOT NULL,
    nombre VARCHAR(30) NOT NULL,
    entera BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'TRUE: se redondea hacia arriba (RN-04)',
    CONSTRAINT uq_unidades_codigo UNIQUE (codigo)
);

CREATE TABLE categorias_producto (
    id     SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    CONSTRAINT uq_categorias_producto_nombre UNIQUE (nombre)
);

-- Maestro de materiales de cada comedor, con su saldo. Genérico (sin marca):
-- las marcas son sus códigos de barras (producto_codigos, v2.1).
CREATE TABLE productos (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id        BIGINT UNSIGNED   NOT NULL,
    categoria_id      SMALLINT UNSIGNED NOT NULL,
    unidad_medida_id  TINYINT UNSIGNED  NOT NULL,
    nombre            VARCHAR(120) NOT NULL,
    stock_actual      DECIMAL(12,3) NOT NULL DEFAULT 0,
    stock_minimo      DECIMAL(12,3) NOT NULL DEFAULT 0,
    fecha_vencimiento DATE NULL,
    origen            ENUM('manual','open_food_facts','catalogo_coco') NOT NULL DEFAULT 'manual',
    activo            BOOLEAN NOT NULL DEFAULT TRUE,
    created_at        TIMESTAMP NULL,
    updated_at        TIMESTAMP NULL,
    CONSTRAINT fk_productos_comedor   FOREIGN KEY (comedor_id)       REFERENCES comedores (id),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)     REFERENCES categorias_producto (id),
    CONSTRAINT fk_productos_unidad    FOREIGN KEY (unidad_medida_id) REFERENCES unidades_medida (id),
    -- RN-18 / S-11: el stock nunca queda negativo. Defensa en la base además del backend.
    CONSTRAINT ck_productos_stock_no_negativo CHECK (stock_actual >= 0),
    CONSTRAINT ck_productos_minimo_no_negativo CHECK (stock_minimo >= 0),
    INDEX ix_productos_listado (comedor_id, activo, nombre),
    INDEX ix_productos_vencimiento (comedor_id, fecha_vencimiento)
);

-- Códigos de barras de cada producto: una fila por marca o presentación (v2.1).
CREATE TABLE producto_codigos (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id    BIGINT UNSIGNED NOT NULL,
    producto_id   BIGINT UNSIGNED NOT NULL,
    codigo_barras VARCHAR(20)  NOT NULL,
    marca         VARCHAR(80)  NULL,
    descripcion   VARCHAR(150) NULL,
    origen        ENUM('manual','open_food_facts','catalogo_coco') NOT NULL DEFAULT 'manual',
    created_at    TIMESTAMP NULL,
    updated_at    TIMESTAMP NULL,
    -- Un código es de un solo producto dentro del comedor.
    CONSTRAINT uq_producto_codigos UNIQUE (comedor_id, codigo_barras),
    CONSTRAINT fk_producto_codigos_comedor  FOREIGN KEY (comedor_id)  REFERENCES comedores (id),
    CONSTRAINT fk_producto_codigos_producto FOREIGN KEY (producto_id) REFERENCES productos (id),
    INDEX idx_producto_codigos_codigo (codigo_barras)  -- catálogo compartido entre comedores
);

-- Caché de Open Food Facts (RNF-22). Global: los datos son públicos.
CREATE TABLE consultas_open_food_facts (
    codigo_barras      VARCHAR(20) NOT NULL PRIMARY KEY,
    encontrado         BOOLEAN NOT NULL,
    nombre             VARCHAR(120) NULL,
    marca              VARCHAR(80)  NULL,
    categoria_sugerida VARCHAR(80)  NULL,
    respuesta          JSON NULL,
    consultado_at      TIMESTAMP NOT NULL
);

-- -----------------------------------------------------------------------------
-- Módulo 3: Recetas
-- -----------------------------------------------------------------------------

CREATE TABLE recetas (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id     BIGINT UNSIGNED NOT NULL,
    nombre         VARCHAR(120) NOT NULL,
    descripcion    TEXT NULL,
    porciones_base SMALLINT UNSIGNED NOT NULL,
    creado_por     BIGINT UNSIGNED NOT NULL,
    activo         BOOLEAN NOT NULL DEFAULT TRUE,
    created_at     TIMESTAMP NULL,
    updated_at     TIMESTAMP NULL,
    CONSTRAINT uq_recetas_nombre UNIQUE (comedor_id, nombre),
    CONSTRAINT fk_recetas_comedor FOREIGN KEY (comedor_id) REFERENCES comedores (id),
    CONSTRAINT fk_recetas_creado  FOREIGN KEY (creado_por) REFERENCES usuarios (id),
    CONSTRAINT ck_recetas_rinde CHECK (porciones_base > 0)
);

-- Lista de materiales (BOM) de la receta.
CREATE TABLE receta_ingredientes (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receta_id   BIGINT UNSIGNED NOT NULL,
    producto_id BIGINT UNSIGNED NOT NULL,
    cantidad    DECIMAL(12,3) NOT NULL,
    created_at  TIMESTAMP NULL,
    updated_at  TIMESTAMP NULL,
    CONSTRAINT uq_receta_producto UNIQUE (receta_id, producto_id),
    CONSTRAINT fk_ingredientes_receta   FOREIGN KEY (receta_id)   REFERENCES recetas (id) ON DELETE CASCADE,
    CONSTRAINT fk_ingredientes_producto FOREIGN KEY (producto_id) REFERENCES productos (id),
    CONSTRAINT ck_ingredientes_cantidad CHECK (cantidad > 0)
);

-- -----------------------------------------------------------------------------
-- Módulo 4: Programación de menús y consumo
-- -----------------------------------------------------------------------------

-- Turnos de comida de cada comedor.
CREATE TABLE turnos (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id BIGINT UNSIGNED NOT NULL,
    nombre     VARCHAR(50) NOT NULL,
    hora       TIME NULL,
    modalidad  ENUM('en_local','vianda') NOT NULL DEFAULT 'en_local',
    orden      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    activo     BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT uq_turnos_nombre UNIQUE (comedor_id, nombre),
    CONSTRAINT fk_turnos_comedor FOREIGN KEY (comedor_id) REFERENCES comedores (id)
);

-- Cada uso del formulario "Programar menú" (la "regla").
CREATE TABLE programaciones (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id          BIGINT UNSIGNED NOT NULL,
    receta_id           BIGINT UNSIGNED NOT NULL,
    turno_id         BIGINT UNSIGNED NOT NULL,
    fecha_desde         DATE NOT NULL,
    fecha_hasta         DATE NOT NULL,
    -- En la migración de Laravel es VARCHAR(27) con el mismo texto (portabilidad a SQLite).
    dias_semana         SET('lun','mar','mie','jue','vie','sab','dom') NOT NULL,
    porciones_estimadas SMALLINT UNSIGNED NOT NULL,
    dias_generados      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    creado_por          BIGINT UNSIGNED NOT NULL,
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    CONSTRAINT fk_programaciones_comedor  FOREIGN KEY (comedor_id)  REFERENCES comedores (id),
    CONSTRAINT fk_programaciones_receta   FOREIGN KEY (receta_id)   REFERENCES recetas (id),
    CONSTRAINT fk_programaciones_turno FOREIGN KEY (turno_id) REFERENCES turnos (id),
    CONSTRAINT fk_programaciones_creado   FOREIGN KEY (creado_por)  REFERENCES usuarios (id),
    -- RN-12: desde <= hasta y dentro del mismo año. "No anterior a hoy" lo valida
    -- el backend: un CHECK no puede usar la fecha actual.
    CONSTRAINT ck_programaciones_rango CHECK (fecha_desde <= fecha_hasta AND YEAR(fecha_desde) = YEAR(fecha_hasta)),
    CONSTRAINT ck_programaciones_porciones CHECK (porciones_estimadas > 0)
);

-- Qué receta se cocina, qué día y en qué turno.
CREATE TABLE menus_programados (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id          BIGINT UNSIGNED NOT NULL,
    programacion_id     BIGINT UNSIGNED NULL COMMENT 'NULL si se cocinó sin programar (CU-04 FA3)',
    no_planificado      BOOLEAN NOT NULL DEFAULT FALSE,
    turno_id         BIGINT UNSIGNED NOT NULL,
    fecha               DATE NOT NULL,
    receta_id           BIGINT UNSIGNED NOT NULL,
    receta_original_id  BIGINT UNSIGNED NULL,
    motivo_cambio       VARCHAR(255) NULL,
    cambiado_por        BIGINT UNSIGNED NULL,
    porciones_estimadas SMALLINT UNSIGNED NOT NULL,
    estado              ENUM('programado','confirmado','no_realizado','cancelado') NOT NULL DEFAULT 'programado',
    no_realizado_por    BIGINT UNSIGNED NULL,
    no_realizado_at     TIMESTAMP NULL,
    motivo_no_realizado VARCHAR(255) NULL,
    cancelado_por       BIGINT UNSIGNED NULL,
    cancelado_at        TIMESTAMP NULL,
    cancelacion_lote    CHAR(36) NULL COMMENT 'UUID del borrado masivo, para Deshacer',
    -- Columna generada: 1 si el menú está vigente, NULL si está cancelado.
    -- Con ella, la UNIQUE de abajo permite un solo menú vigente por turno y día,
    -- pero deja que haya varios cancelados (varios NULL no chocan).
    vigente             TINYINT GENERATED ALWAYS AS (IF(estado = 'cancelado', NULL, 1)) VIRTUAL,
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL,
    CONSTRAINT uq_menu_turno_dia UNIQUE (turno_id, fecha, vigente),
    CONSTRAINT fk_menus_comedor      FOREIGN KEY (comedor_id)         REFERENCES comedores (id),
    CONSTRAINT fk_menus_programacion FOREIGN KEY (programacion_id)    REFERENCES programaciones (id),
    CONSTRAINT fk_menus_turno     FOREIGN KEY (turno_id)        REFERENCES turnos (id),
    CONSTRAINT fk_menus_receta       FOREIGN KEY (receta_id)          REFERENCES recetas (id),
    CONSTRAINT fk_menus_receta_orig  FOREIGN KEY (receta_original_id) REFERENCES recetas (id),
    CONSTRAINT fk_menus_cambiado     FOREIGN KEY (cambiado_por)       REFERENCES usuarios (id),
    CONSTRAINT fk_menus_no_realizado FOREIGN KEY (no_realizado_por)   REFERENCES usuarios (id),
    CONSTRAINT fk_menus_cancelado    FOREIGN KEY (cancelado_por)      REFERENCES usuarios (id),
    CONSTRAINT ck_menus_porciones CHECK (porciones_estimadas > 0),
    INDEX ix_menus_hoy (comedor_id, fecha),
    INDEX ix_menus_sin_confirmar (estado, fecha),
    INDEX ix_menus_lote (cancelacion_lote)
);

-- La confirmación: lo que realmente se cocinó. Uno por menú.
CREATE TABLE consumos (
    id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    menu_programado_id BIGINT UNSIGNED NOT NULL,
    porciones_reales   SMALLINT UNSIGNED NOT NULL,
    motivo             VARCHAR(255) NULL,
    clave_idempotencia CHAR(36) NOT NULL COMMENT 'UUID generado por la app (RN-07)',
    confirmado_por     BIGINT UNSIGNED NOT NULL,
    confirmado_at      TIMESTAMP NOT NULL,
    created_at         TIMESTAMP NULL,
    CONSTRAINT uq_consumos_menu  UNIQUE (menu_programado_id),
    CONSTRAINT uq_consumos_clave UNIQUE (clave_idempotencia),
    CONSTRAINT fk_consumos_menu       FOREIGN KEY (menu_programado_id) REFERENCES menus_programados (id),
    CONSTRAINT fk_consumos_confirmado FOREIGN KEY (confirmado_por)     REFERENCES usuarios (id),
    CONSTRAINT ck_consumos_porciones CHECK (porciones_reales > 0)
);

-- Cada ingrediente usado: plan (teórica) contra real.
CREATE TABLE consumo_detalles (
    id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consumo_id         BIGINT UNSIGNED NOT NULL,
    producto_id        BIGINT UNSIGNED NOT NULL,
    -- "Usé otro" (RN-20, v2.2): ingrediente de la receta que este producto reemplazó.
    reemplaza_producto_id BIGINT UNSIGNED NULL,
    cantidad_teorica   DECIMAL(12,3) NULL,   -- NULL en reemplazos y agregados
    cantidad_real      DECIMAL(12,3) NOT NULL,
    cantidad_sin_stock DECIMAL(12,3) NOT NULL DEFAULT 0,
    created_at         TIMESTAMP NULL,
    CONSTRAINT uq_consumo_producto UNIQUE (consumo_id, producto_id),
    CONSTRAINT fk_detalles_consumo  FOREIGN KEY (consumo_id)  REFERENCES consumos (id),
    CONSTRAINT fk_detalles_producto FOREIGN KEY (producto_id) REFERENCES productos (id),
    CONSTRAINT fk_detalles_reemplaza FOREIGN KEY (reemplaza_producto_id) REFERENCES productos (id),
    CONSTRAINT ck_detalles_cantidades CHECK (cantidad_real >= 0 AND cantidad_sin_stock >= 0 AND cantidad_sin_stock <= cantidad_real)
);

-- Historial de stock. Va después de consumo_detalles porque la referencia.
CREATE TABLE movimientos_stock (
    id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id         BIGINT UNSIGNED NOT NULL,
    producto_id        BIGINT UNSIGNED NOT NULL,
    tipo               ENUM('inicial','compra','donacion','consumo','ajuste','merma') NOT NULL,
    cantidad           DECIMAL(12,3) NOT NULL COMMENT 'Positiva entra, negativa sale',
    saldo_resultante   DECIMAL(12,3) NOT NULL,
    fecha_vencimiento  DATE NULL,
    marca              VARCHAR(80) NULL,  -- solo ingresos; informativa (v2.1)
    consumo_detalle_id BIGINT UNSIGNED NULL,
    usuario_id         BIGINT UNSIGNED NOT NULL,
    observacion        VARCHAR(255) NULL,
    created_at         TIMESTAMP NULL COMMENT 'Sin updated_at: un movimiento no se edita',
    CONSTRAINT uq_movimientos_detalle UNIQUE (consumo_detalle_id),
    CONSTRAINT fk_movimientos_comedor  FOREIGN KEY (comedor_id)         REFERENCES comedores (id),
    CONSTRAINT fk_movimientos_producto FOREIGN KEY (producto_id)        REFERENCES productos (id),
    CONSTRAINT fk_movimientos_detalle  FOREIGN KEY (consumo_detalle_id) REFERENCES consumo_detalles (id),
    CONSTRAINT fk_movimientos_usuario  FOREIGN KEY (usuario_id)         REFERENCES usuarios (id),
    CONSTRAINT ck_movimientos_cantidad CHECK (cantidad <> 0 AND saldo_resultante >= 0),
    -- Los ingresos entran en positivo y las salidas en negativo; el ajuste puede ir para los dos lados.
    CONSTRAINT ck_movimientos_signo CHECK (
        (tipo IN ('inicial','compra','donacion') AND cantidad > 0) OR
        (tipo IN ('consumo','merma') AND cantidad < 0) OR
        (tipo = 'ajuste')
    ),
    INDEX ix_movimientos_historial (producto_id, created_at),
    INDEX ix_movimientos_reporte (comedor_id, created_at)
);

-- -----------------------------------------------------------------------------
-- Módulo 5: Gastos
-- -----------------------------------------------------------------------------

CREATE TABLE categorias_gasto (
    id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id BIGINT UNSIGNED NOT NULL,
    nombre     VARCHAR(50) NOT NULL,
    activo     BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT uq_categorias_gasto_nombre UNIQUE (comedor_id, nombre),
    CONSTRAINT fk_categorias_gasto_comedor FOREIGN KEY (comedor_id) REFERENCES comedores (id)
);

CREATE TABLE gastos (
    id                 BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id         BIGINT UNSIGNED NOT NULL,
    tipo               ENUM('gasto','donacion') NOT NULL,
    categoria_gasto_id SMALLINT UNSIGNED NULL,
    fecha              DATE NOT NULL,
    monto              DECIMAL(12,2) NOT NULL COMMENT 'Solo dinero: la mercadería donada va a stock',
    donante            VARCHAR(120) NULL,
    descripcion        VARCHAR(150) NULL,
    foto_comprobante   VARCHAR(255) NULL,
    registrado_por     BIGINT UNSIGNED NOT NULL,
    created_at         TIMESTAMP NULL,
    updated_at         TIMESTAMP NULL,
    CONSTRAINT fk_gastos_comedor   FOREIGN KEY (comedor_id)         REFERENCES comedores (id),
    CONSTRAINT fk_gastos_categoria FOREIGN KEY (categoria_gasto_id) REFERENCES categorias_gasto (id),
    CONSTRAINT fk_gastos_registrado FOREIGN KEY (registrado_por)    REFERENCES usuarios (id),
    -- Siempre dinero (monto > 0). Un gasto lleva categoría y no lleva donante;
    -- una donación no lleva categoría.
    -- La mercadería donada NO va acá: es un ingreso de stock tipo 'donacion'.
    CONSTRAINT ck_gastos_coherencia CHECK (
        monto > 0 AND
        ((tipo = 'gasto' AND categoria_gasto_id IS NOT NULL AND donante IS NULL) OR
         (tipo = 'donacion' AND categoria_gasto_id IS NULL))
    ),
    INDEX ix_gastos_mes (comedor_id, fecha)
);

-- -----------------------------------------------------------------------------
-- Módulo 6: Avisos y post-its
-- -----------------------------------------------------------------------------

CREATE TABLE notificaciones (
    id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id           BIGINT UNSIGNED NOT NULL,
    tipo                 ENUM('stock_bajo','sin_stock','diferencia_stock','por_vencer',
                              'menu_cambiado','menu_no_realizado','menu_sin_confirmar','manual') NOT NULL,
    titulo               VARCHAR(120)  NOT NULL,
    mensaje              VARCHAR(1000) NOT NULL,
    producto_id          BIGINT UNSIGNED NULL,
    menu_programado_id   BIGINT UNSIGNED NULL,
    creada_por           BIGINT UNSIGNED NULL COMMENT 'NULL = la generó el sistema',
    actualizada_at       TIMESTAMP NULL,
    cerrada_at           TIMESTAMP NULL,
    -- Columna generada: el id del producto mientras la alerta de stock esté
    -- abierta; NULL en cualquier otro caso. La UNIQUE garantiza RN-09.
    alerta_stock_abierta BIGINT UNSIGNED GENERATED ALWAYS AS (
        IF(tipo IN ('stock_bajo','sin_stock') AND cerrada_at IS NULL, producto_id, NULL)
    ) VIRTUAL,
    created_at           TIMESTAMP NULL,
    updated_at           TIMESTAMP NULL,
    CONSTRAINT uq_alerta_stock_abierta UNIQUE (alerta_stock_abierta),
    CONSTRAINT fk_notificaciones_comedor  FOREIGN KEY (comedor_id)         REFERENCES comedores (id),
    CONSTRAINT fk_notificaciones_producto FOREIGN KEY (producto_id)        REFERENCES productos (id),
    CONSTRAINT fk_notificaciones_menu     FOREIGN KEY (menu_programado_id) REFERENCES menus_programados (id),
    CONSTRAINT fk_notificaciones_creada   FOREIGN KEY (creada_por)         REFERENCES usuarios (id)
);

CREATE TABLE notificacion_destinatarios (
    notificacion_id BIGINT UNSIGNED NOT NULL,
    usuario_id      BIGINT UNSIGNED NOT NULL,
    leida_at        TIMESTAMP NULL,
    PRIMARY KEY (notificacion_id, usuario_id),
    CONSTRAINT fk_destinatarios_notificacion FOREIGN KEY (notificacion_id) REFERENCES notificaciones (id) ON DELETE CASCADE,
    CONSTRAINT fk_destinatarios_usuario      FOREIGN KEY (usuario_id)      REFERENCES usuarios (id),
    INDEX ix_destinatarios_no_leidas (usuario_id, leida_at)
);

-- Solo excepciones a "todo activado" (sin fila = activado).
CREATE TABLE preferencias_notificacion (
    membresia_id BIGINT UNSIGNED NOT NULL,
    tipo         ENUM('stock_bajo','sin_stock','diferencia_stock','por_vencer',
                      'menu_cambiado','menu_no_realizado','menu_sin_confirmar') NOT NULL,
    activa       BOOLEAN NOT NULL,
    created_at   TIMESTAMP NULL,
    updated_at   TIMESTAMP NULL,
    PRIMARY KEY (membresia_id, tipo),
    CONSTRAINT fk_preferencias_membresia FOREIGN KEY (membresia_id) REFERENCES membresias (id) ON DELETE CASCADE
);

CREATE TABLE postits (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comedor_id     BIGINT UNSIGNED  NOT NULL,
    autor_id       BIGINT UNSIGNED  NOT NULL,
    texto          VARCHAR(300) NOT NULL,
    color          ENUM('amarillo','verde','rosa','celeste') NOT NULL DEFAULT 'amarillo',
    rol_destino_id TINYINT UNSIGNED NULL COMMENT 'NULL = para todos',
    vence_el       DATE NULL,
    archivado_por  BIGINT UNSIGNED NULL,
    archivado_at   TIMESTAMP NULL,
    created_at     TIMESTAMP NULL,
    updated_at     TIMESTAMP NULL,
    CONSTRAINT fk_postits_comedor   FOREIGN KEY (comedor_id)     REFERENCES comedores (id),
    CONSTRAINT fk_postits_autor     FOREIGN KEY (autor_id)       REFERENCES usuarios (id),
    CONSTRAINT fk_postits_rol       FOREIGN KEY (rol_destino_id) REFERENCES roles (id),
    CONSTRAINT fk_postits_archivado FOREIGN KEY (archivado_por)  REFERENCES usuarios (id),
    INDEX ix_postits_tablero (comedor_id, archivado_at, vence_el)
);

-- -----------------------------------------------------------------------------
-- Catálogos fijos (en la app los cargan los seeders)
-- -----------------------------------------------------------------------------

INSERT INTO roles (id, codigo, nombre, descripcion) VALUES
 (1, 'ADMIN',   'Administrador',        'Todo, más configurar el comedor, invitar y asignar roles'),
 (2, 'MENU',    'Planificador de menú', 'Recetas, programación y confirmación de menús'),
 (3, 'COCINA',  'Cocinero',             'Menú del día: cocinar, cambiar o avisar que no se hizo'),
 (4, 'STOCK',   'Encargado de stock',   'Productos, ingresos, ajustes, mermas y escaneo'),
 (5, 'GASTOS',  'Encargado de gastos',  'Gastos, donaciones y resumen mensual'),
 (6, 'LECTURA', 'Solo lectura',         'Consulta menús, stock y avisos, sin modificar');

INSERT INTO unidades_medida (codigo, nombre, entera) VALUES
 ('kg', 'Kilogramo', FALSE), ('g', 'Gramo', FALSE), ('l', 'Litro', FALSE),
 ('ml', 'Mililitro', FALSE), ('u', 'Unidad', TRUE), ('paq', 'Paquete', TRUE);

INSERT INTO categorias_producto (nombre) VALUES
 ('Almacén'), ('Lácteos'), ('Carnes'), ('Verduras y frutas'),
 ('Panificados'), ('Bebidas'), ('Limpieza'), ('Otros');
