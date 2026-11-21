-- ============================================================
-- AGREGAR CAMPOS NUEVOS DEL FLUJO DE CURRICULUM
--
-- Alternativa manual a las migraciones de Laravel:
--   database/migrations/2026_11_20_000000_add_finalizado_fecha_to_curriculum_docentes_table.php
--   database/migrations/2026_11_20_000001_make_curriculum_docentes_fields_nullable.php
--   database/migrations/2025_01_22_230939_add_column_ruta_archivo_curriculum.php
--
-- Se puede ejecutar varias veces: valida si las columnas ya existen.
-- Recomendado: hacer respaldo antes de ejecutar.
-- ============================================================

SET @db_name = DATABASE();

-- 1. Fecha en la que el docente envio su curriculum a revision.
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes ADD COLUMN finalizado_fecha TIMESTAMP NULL AFTER status',
    'SELECT ''finalizado_fecha ya existe'' AS info'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_name
    AND TABLE_NAME = 'curriculum_docentes'
    AND COLUMN_NAME = 'finalizado_fecha'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Ruta fisica del archivo (necesaria para descargar documentos).
SET @sql = (
  SELECT IF(
    COUNT(*) = 0,
    'ALTER TABLE curriculum_docentes_archivos ADD COLUMN ruta VARCHAR(200) NULL',
    'SELECT ''ruta ya existe'' AS info'
  )
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_name
    AND TABLE_NAME = 'curriculum_docentes_archivos'
    AND COLUMN_NAME = 'ruta'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Permitir guardar avances parciales.
--    La obligatoriedad se valida al enviar el curriculum a revision.
ALTER TABLE curriculum_docentes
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

-- Resultado
SELECT
  TABLE_NAME,
  COLUMN_NAME,
  COLUMN_TYPE,
  IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = @db_name
  AND (
    (TABLE_NAME = 'curriculum_docentes' AND COLUMN_NAME IN ('finalizado_fecha', 'nombre', 'fecha_nacimiento', 'domicilio_codigo_postal'))
    OR
    (TABLE_NAME = 'curriculum_docentes_archivos' AND COLUMN_NAME = 'ruta')
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;
