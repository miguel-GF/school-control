-- ============================================================
-- CERRAR CURRICULUMS CON LOS 10 DOCUMENTOS OBLIGATORIOS
--
-- Ahora NO cierra a todos:
--   - CV con los 10 documentos activos -> status "Completado"
--   - CV con menos de 10 documentos    -> se queda "Activo" (abierto)
--   - CV en "Baja"                    -> no se toca
--
-- Los 10 tipos obligatorios son:
--   foto, cv, planeacion_academica, ine, curp, domicilio,
--   situacion_fiscal, acta_nacimiento, cedula_profesional,
--   cuenta_bancaria
-- ============================================================

SET SESSION SQL_SAFE_UPDATES = 0;

-- 1. Vista previa: CV que SI se van a cerrar.
SELECT
  c.curriculum_docente_id,
  c.nombre,
  c.numero_celular,
  (
    SELECT COUNT(DISTINCT a.tipo)
    FROM curriculum_docentes_archivos a
    WHERE a.curriculum_docente_id = c.curriculum_docente_id
      AND LOWER(COALESCE(a.status, 'activo')) <> 'baja'
      AND a.tipo IN (
        'foto',
        'cv',
        'planeacion_academica',
        'ine',
        'curp',
        'domicilio',
        'situacion_fiscal',
        'acta_nacimiento',
        'cedula_profesional',
        'cuenta_bancaria'
      )
  ) AS documentos_activos
FROM curriculum_docentes c
WHERE LOWER(COALESCE(c.status, 'activo')) NOT IN ('baja', 'completado')
HAVING documentos_activos = 10
ORDER BY c.curriculum_docente_id;

-- 2. Cerrar solo los que tienen los 10 documentos.
UPDATE curriculum_docentes c
SET
  c.status = 'Completado',
  c.finalizado_fecha = COALESCE(c.finalizado_fecha, NOW()),
  c.actualizacion_fecha = NOW()
WHERE LOWER(COALESCE(c.status, 'activo')) NOT IN ('baja', 'completado')
  AND (
    SELECT COUNT(DISTINCT a.tipo)
    FROM curriculum_docentes_archivos a
    WHERE a.curriculum_docente_id = c.curriculum_docente_id
      AND LOWER(COALESCE(a.status, 'activo')) <> 'baja'
      AND a.tipo IN (
        'foto',
        'cv',
        'planeacion_academica',
        'ine',
        'curp',
        'domicilio',
        'situacion_fiscal',
        'acta_nacimiento',
        'cedula_profesional',
        'cuenta_bancaria'
      )
  ) = 10;

-- 3. Asegurar fecha de finalizacion en los que ya estaban Completado.
UPDATE curriculum_docentes
SET
  finalizado_fecha = COALESCE(finalizado_fecha, NOW()),
  actualizacion_fecha = NOW()
WHERE LOWER(COALESCE(status, 'activo')) = 'completado'
  AND finalizado_fecha IS NULL;

-- 4. Vista previa: CV que quedan abiertos por no tener los 10 documentos.
SELECT
  c.curriculum_docente_id,
  c.nombre,
  c.numero_celular,
  c.status,
  (
    SELECT COUNT(DISTINCT a.tipo)
    FROM curriculum_docentes_archivos a
    WHERE a.curriculum_docente_id = c.curriculum_docente_id
      AND LOWER(COALESCE(a.status, 'activo')) <> 'baja'
      AND a.tipo IN (
        'foto',
        'cv',
        'planeacion_academica',
        'ine',
        'curp',
        'domicilio',
        'situacion_fiscal',
        'acta_nacimiento',
        'cedula_profesional',
        'cuenta_bancaria'
      )
  ) AS documentos_activos
FROM curriculum_docentes c
WHERE LOWER(COALESCE(c.status, 'activo')) NOT IN ('baja', 'completado')
HAVING documentos_activos < 10
ORDER BY documentos_activos DESC, c.curriculum_docente_id;

-- 5. Resultado general.
SELECT
  status,
  COUNT(*) AS total,
  SUM(CASE WHEN finalizado_fecha IS NOT NULL THEN 1 ELSE 0 END) AS con_fecha_finalizacion
FROM curriculum_docentes
GROUP BY status
ORDER BY total DESC;
