-- ============================================================
-- LIBERACIÓN 2026-11-29 · CURRÍCULUM DOCENTE
--
-- Ejecutar directamente en la base de datos a la que ya estás
-- conectado. No configura IP, usuario ni base de datos.
--
-- MySQL 5.7+ / 8.0
--
-- IMPORTANTE:
-- MySQL NO soporta "ADD COLUMN IF NOT EXISTS".
-- Si alguna columna ya existe, devolverá el error 1060
-- (Duplicate column name). Puedes ignorarlo y continuar con la
-- siguiente instrucción.
-- Si el índice ya existe, devolverá el error 1061
-- (Duplicate key name). También puedes ignorarlo.
--
-- Recomendado: respaldo de las tablas antes de ejecutar.
-- ============================================================


-- ------------------------------------------------------------
-- 1. Acceso del docente (contraseña y token temporal)
-- ------------------------------------------------------------
ALTER TABLE curriculum_docentes
  ADD COLUMN password_hash VARCHAR(255) NULL;

ALTER TABLE curriculum_docentes
  ADD COLUMN access_token_hash VARCHAR(64) NULL;

ALTER TABLE curriculum_docentes
  ADD COLUMN access_token_expira TIMESTAMP NULL;


-- ------------------------------------------------------------
-- 2. Cierre del expediente
-- ------------------------------------------------------------
ALTER TABLE curriculum_docentes
  ADD COLUMN finalizado_fecha TIMESTAMP NULL;


-- ------------------------------------------------------------
-- 3. Ruta física de archivos (foto y documentos)
-- ------------------------------------------------------------
ALTER TABLE curriculum_docentes_archivos
  ADD COLUMN ruta VARCHAR(200) NULL;


-- ------------------------------------------------------------
-- 4. Permitir guardados parciales (campos opcionales)
--    Esta instrucción se puede repetir sin problema.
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
-- 5. Índice para buscar por correo institucional
-- ------------------------------------------------------------
ALTER TABLE curriculum_docentes
  ADD INDEX idx_curriculum_correo_institucional (correo_institucional);


-- ------------------------------------------------------------
-- 6. Verificación
-- ------------------------------------------------------------
SHOW COLUMNS FROM curriculum_docentes
  WHERE Field IN (
    'finalizado_fecha',
    'password_hash',
    'access_token_hash',
    'access_token_expira',
    'numero_celular',
    'correo_institucional'
  );

SHOW COLUMNS FROM curriculum_docentes_archivos
  WHERE Field IN ('ruta');

SHOW INDEX FROM curriculum_docentes
  WHERE Key_name = 'idx_curriculum_correo_institucional';
