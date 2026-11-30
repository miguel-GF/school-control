-- ============================================================
-- LIBERACIÓN 2026-11-29 · CURRÍCULUM DOCENTE
--
-- Versión segura para ejecutar aunque ya existan columnas.
-- MySQL no tiene "ADD COLUMN IF NOT EXISTS"; este procedimiento
-- ignora los errores:
--   1060 = columna duplicada
--   1061 = índice duplicado
--
-- Ejecutar directamente en la base de datos ya conectada.
-- MySQL 5.7+ / 8.0
-- ============================================================

DROP PROCEDURE IF EXISTS cv_agregar_columnas;

DELIMITER $$
CREATE PROCEDURE cv_agregar_columnas()
BEGIN
  DECLARE CONTINUE HANDLER FOR 1060 BEGIN END;
  DECLARE CONTINUE HANDLER FOR 1061 BEGIN END;

  -- Compatibilidad
  ALTER TABLE curriculum_docentes ADD COLUMN correo_institucional VARCHAR(150) NULL;
  ALTER TABLE curriculum_docentes ADD COLUMN comentarios TEXT NULL;
  ALTER TABLE curriculum_docentes_archivos ADD COLUMN descripcion TEXT NULL;

  -- Acceso del docente
  ALTER TABLE curriculum_docentes ADD COLUMN password_hash VARCHAR(255) NULL;
  ALTER TABLE curriculum_docentes ADD COLUMN access_token_hash VARCHAR(64) NULL;
  ALTER TABLE curriculum_docentes ADD COLUMN access_token_expira TIMESTAMP NULL;

  -- Cierre del expediente
  ALTER TABLE curriculum_docentes ADD COLUMN finalizado_fecha TIMESTAMP NULL;

  -- Histórico: 1 = oculto del listado activo
  ALTER TABLE curriculum_docentes ADD COLUMN historico TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = registro historico; no se muestra en el listado activo';

  -- Ruta de archivos (foto y documentos)
  ALTER TABLE curriculum_docentes_archivos ADD COLUMN ruta VARCHAR(200) NULL;

  -- Índice de búsqueda por correo
  ALTER TABLE curriculum_docentes ADD INDEX idx_curriculum_correo_institucional (correo_institucional);
END$$
DELIMITER ;

CALL cv_agregar_columnas();
DROP PROCEDURE IF EXISTS cv_agregar_columnas;


-- ------------------------------------------------------------
-- Marcar como históricos los expedientes que ya están de baja.
-- Los que tengan historico = 0 sí se muestran en el listado.
-- ------------------------------------------------------------
UPDATE curriculum_docentes
SET historico = 1
WHERE LOWER(COALESCE(status, '')) = 'baja'
  AND COALESCE(historico, 0) = 0;


-- ------------------------------------------------------------
-- Campos opcionales para guardados parciales.
-- Esta instrucción se puede repetir sin problema.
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
-- Verificación
-- ------------------------------------------------------------
SHOW COLUMNS FROM curriculum_docentes
  WHERE Field IN (
    'finalizado_fecha',
    'password_hash',
    'access_token_hash',
    'access_token_expira',
    'numero_celular',
    'correo_institucional',
    'historico'
  );

SHOW COLUMNS FROM curriculum_docentes_archivos
  WHERE Field IN ('ruta', 'descripcion');

SHOW INDEX FROM curriculum_docentes
  WHERE Key_name = 'idx_curriculum_correo_institucional';
