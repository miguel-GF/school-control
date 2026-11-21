-- ============================================================
-- CAMPOS NUEVOS DEL FLUJO DE CURRICULUM
--
-- SI YA EJECUTASTE `php artisan migrate`, NO NECESITAS ESTE ARCHIVO.
-- Puedes verificarlo con:
--
--   SHOW COLUMNS FROM curriculum_docentes LIKE 'finalizado_fecha';
--   SHOW COLUMNS FROM curriculum_docentes_archivos LIKE 'ruta';
--
-- Si ambos devuelven una fila, los campos ya existen.
-- ============================================================

-- ------------------------------------------------------------
-- SECCION 1: AGREGAR COLUMNAS
-- Ejecutar SOLO si las columnas NO existen.
-- Si ya existen, comenta o elimina estas dos lineas.
-- ------------------------------------------------------------
ALTER TABLE curriculum_docentes
  ADD COLUMN finalizado_fecha TIMESTAMP NULL AFTER status;

ALTER TABLE curriculum_docentes_archivos
  ADD COLUMN ruta VARCHAR(200) NULL;

-- ------------------------------------------------------------
-- SECCION 2: PERMITIR AVANCES PARCIALES
-- Esta seccion se puede ejecutar varias veces sin problema.
-- ------------------------------------------------------------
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
