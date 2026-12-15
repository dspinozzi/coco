-- ===========================================================================
-- CoCo: crea la base de datos y el usuario de desarrollo en MySQL 8.
--
-- Se ejecuta UNA sola vez, como "root", desde MySQL Workbench o la consola:
--   mysql -u root -p < database/sql/crear-base-local.sql
--
-- ¿Por qué un usuario "coco" y no usar root?
--   Principio de mínimo privilegio: la aplicación solo necesita permisos sobre
--   SU base de datos. Si la contraseña del .env se filtra, no compromete todo
--   el servidor MySQL. Además queda bien documentado en el entregable de
--   seguridad.
--
-- ¡Cambiá 'cambiar-esta-clave' por una contraseña tuya y usá la misma en
-- DB_PASSWORD del archivo .env! No subas tu contraseña real al repositorio.
-- ===========================================================================

-- utf8mb4 guarda cualquier carácter (acentos, ñ, emojis de los post-its).
-- utf8mb4_unicode_ci ordena y compara sin distinguir mayúsculas.
CREATE DATABASE IF NOT EXISTS coco
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Usuario que solo puede conectarse desde la misma PC (localhost).
CREATE USER IF NOT EXISTS 'coco'@'localhost' IDENTIFIED BY 'cambiar-esta-clave';

-- Todos los permisos, pero SOLO sobre la base "coco".
GRANT ALL PRIVILEGES ON coco.* TO 'coco'@'localhost';

FLUSH PRIVILEGES;
