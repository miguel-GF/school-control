-- ============================================================
-- LIBERACIÓN 2026-11-29 · CURRÍCULUM DOCENTE
--
-- SQL crudo para agregar las columnas del flujo de acceso por
-- correo + contraseña, cierre del expediente y avances parciales.
--
-- NO usa migraciones de Laravel y NO crea procedimientos.
-- Es idempotente: se puede ejecutar varias veces sin romper nada.
--
-- Motor: MySQL 5.7+ / 8.0
-- Recomendado: hacer respaldo de las tablas antes de ejecutar.
--
-- Tablas involucradas:
--   curriculum_docentes
--   curriculum_docentes_archivos
-- ============================================================


-- ------------------------------------------------------------
-- 1. Compatibilidad: columnas base que usa la aplicación.
-- ------------------------------------------------------------
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN correo_institucional VARCHAR(150) NULL',
    'SELECT ''correo_institucional ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'correo_institucional'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN comentarios TEXT NULL',
    'SELECT ''comentarios ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'comentarios'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes_archivos ADD COLUMN descripcion TEXT NULL',
    'SELECT ''descripcion ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes_archivos'
    AND COLUMN_NAME = 'descripcion'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;


-- ------------------------------------------------------------
-- 2. Cierre del expediente.
-- ------------------------------------------------------------
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN finalizado_fecha TIMESTAMP NULL AFTER status',
    'SELECT ''finalizado_fecha ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'finalizado_fecha'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;


-- ------------------------------------------------------------
-- 3. Acceso del docente (contraseña y token temporal).
--    La contraseña se guarda hasheada con bcrypt (Hash::make).
-- ------------------------------------------------------------
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN password_hash VARCHAR(255) NULL AFTER correo_institucional',
    'SELECT ''password_hash ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'password_hash'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN access_token_hash VARCHAR(64) NULL AFTER password_hash',
    'SELECT ''access_token_hash ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'access_token_hash'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN access_token_expira TIMESTAMP NULL AFTER access_token_hash',
    'SELECT ''access_token_expira ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'access_token_expira'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;


-- ------------------------------------------------------------
-- 4. Ruta física de los archivos (fotos y documentos).
-- ------------------------------------------------------------
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes_archivos ADD COLUMN ruta VARCHAR(200) NULL',
    'SELECT ''ruta ya existe'' AS mensaje'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes_archivos'
    AND COLUMN_NAME = 'ruta'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;


-- ------------------------------------------------------------
-- 5. Permitir guardados parciales (campos opcionales).
--    Se puede ejecutar varias veces.
-- ------------------------------------------------------------
ALTER TABLE curriculum_docentes
  MODIFY COLUMN numero_celular VARCHAR(20) NULL,
  MODIFY COLUMN nombre VARCHAR(220) NULL,
  MODIFY COLUMN fecha_nacimiento DATE NULL,
  MODIFY COLUMN ciudad VARCHAR(30) NULL,
  MODIFY COLUMN estado VARCHAR(30) NULL,
  MODIFY COLUMN pais VARCHAR(30) NULL,
  MODIFY COLUMN estado_civil VARCHAR(15) NULL,
  MODIFY COLUMN genero VARCHAR(20) NULL,
  MODIFY COLUMN correo_electronico VARCHAR(150) NULL,
  MODIFY COLUMN domicilio_calle TEXT NULL,
  MODIFY COLUMN domicilio_no_exterior VARCHAR(10) NULL,
  MODIFY COLUMN domicilio_colonia VARCHAR(40) NULL,
  MODIFY COLUMN domicilio_ciudad VARCHAR(40) NULL,
  MODIFY COLUMN domicilio_estado VARCHAR(40) NULL,
  MODIFY COLUMN domicilio_codigo_postal VARCHAR(5) NULL;


-- ------------------------------------------------------------
-- 6. Índice para buscar por correo institucional.
--    Se crea solo si no existe algún índice sobre esa columna.
-- ------------------------------------------------------------
SET @existe_indice = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'correo_institucional'
);

SET @sql = IF(
  @existe_indice = 0,
  'ALTER TABLE curriculum_docentes ADD INDEX idx_curriculum_correo_institucional (correo_institucional)',
  'SELECT ''El indice de correo institucional ya existe'' AS mensaje'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;


-- ============================================================
-- 7. Verificación
-- ============================================================
SELECT
  COLUMN_NAME,
  COLUMN_TYPE,
  IS_NULLABLE,
  COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'curriculum_docentes'
  AND COLUMN_NAME IN (
    'finalizado_fecha',
    'password_hash',
    'access_token_hash',
    'access_token_expira',
    'numero_celular',
    'correo_institucional'
  )
ORDER BY ORDINAL_POSITION;

SELECT
  COLUMN_NAME,
  COLUMN_TYPE,
  IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'curriculum_docentes_archivos'
  AND COLUMN_NAME IN ('ruta', 'descripcion')
ORDER BY ORDINAL_POSITION;

SELECT
  INDEX_NAME,
  COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'curriculum_docentes'
  AND COLUMN_NAME = 'correo_institucional';
