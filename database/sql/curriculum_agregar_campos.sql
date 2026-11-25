-- ============================================================
-- CAMPOS NUEVOS DEL FLUJO DE CURRICULUM
--
-- Agrega las columnas SOLO si no existen.
-- No usa information_schema.
--
-- MySQL no tiene ADD COLUMN IF NOT EXISTS nativo, por eso se usa
-- un procedimiento que ignora el error 1060 (columna duplicada).
--
-- Recomendado: hacer respaldo antes de ejecutar.
-- ============================================================

DELIMITER $$

DROP PROCEDURE IF EXISTS curriculum_add_column_if_missing$$
CREATE PROCEDURE curriculum_add_column_if_missing(IN p_sql TEXT)
BEGIN
  -- 1060 = Duplicate column name. Si la columna ya existe, no hace nada.
  DECLARE CONTINUE HANDLER FOR 1060 BEGIN END;

  SET @curriculum_sql = p_sql;
  PREPARE curriculum_stmt FROM @curriculum_sql;
  EXECUTE curriculum_stmt;
  DEALLOCATE PREPARE curriculum_stmt;
END$$

DELIMITER ;

-- 1. Fecha en la que el docente envio su curriculum a revision.
CALL curriculum_add_column_if_missing(
  'ALTER TABLE curriculum_docentes ADD COLUMN finalizado_fecha TIMESTAMP NULL AFTER status'
);

-- 2. Ruta fisica del archivo (necesaria para descargar documentos).
CALL curriculum_add_column_if_missing(
  'ALTER TABLE curriculum_docentes_archivos ADD COLUMN ruta VARCHAR(200) NULL'
);

-- 3. Credenciales de acceso por correo institucional.
CALL curriculum_add_column_if_missing(
  'ALTER TABLE curriculum_docentes ADD COLUMN password_hash VARCHAR(255) NULL AFTER correo_institucional'
);

CALL curriculum_add_column_if_missing(
  'ALTER TABLE curriculum_docentes ADD COLUMN access_token_hash VARCHAR(64) NULL AFTER password_hash'
);

CALL curriculum_add_column_if_missing(
  'ALTER TABLE curriculum_docentes ADD COLUMN access_token_expira TIMESTAMP NULL AFTER access_token_hash'
);

DROP PROCEDURE IF EXISTS curriculum_add_column_if_missing;

-- 4. Permitir guardar avances parciales.
--    Esta seccion se puede ejecutar varias veces sin problema.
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
