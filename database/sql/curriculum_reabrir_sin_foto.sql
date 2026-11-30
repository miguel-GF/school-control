-- ============================================================
-- REABRIR EXPEDIENTES CERRADOS QUE NO TIENEN FOTO
--
-- Caso: expedientes que se cerraron antes de que la fotografía
-- fuera obligatoria. Al faltarles la foto quedaron incompletos
-- y el docente no puede modificarlos porque están cerrados.
--
-- Este script los regresa a "Activo" y limpia finalizado_fecha
-- para que el docente pueda entrar y subir su fotografía.
--
-- NO toca expedientes:
--   - en Baja
--   - con historico = 1
--   - que ya tienen foto activa
--
-- Ejecutar directamente en la base de datos ya conectada.
--
-- Requiere que exista la columna historico
-- (se agrega con curriculum_password_y_estados.sql).
-- ============================================================


-- ------------------------------------------------------------
-- 1. Vista previa: cerrados sin foto
-- ------------------------------------------------------------
SELECT
  c.curriculum_docente_id,
  c.nombre,
  c.correo_institucional,
  c.status,
  c.finalizado_fecha,
  (
    SELECT COUNT(DISTINCT a.tipo)
    FROM curriculum_docentes_archivos a
    WHERE a.curriculum_docente_id = c.curriculum_docente_id
      AND LOWER(COALESCE(a.status, 'activo')) <> 'baja'
  ) AS documentos_activos,
  (
    SELECT COUNT(*)
    FROM curriculum_docentes_archivos f
    WHERE f.curriculum_docente_id = c.curriculum_docente_id
      AND f.tipo = 'foto'
      AND LOWER(COALESCE(f.status, 'activo')) <> 'baja'
  ) AS tiene_foto
FROM curriculum_docentes c
WHERE (
    LOWER(COALESCE(c.status, '')) IN ('completado', 'finalizado', 'cerrado')
    OR c.finalizado_fecha IS NOT NULL
  )
  AND LOWER(COALESCE(c.status, '')) <> 'baja'
  AND COALESCE(c.historico, 0) = 0
  AND NOT EXISTS (
    SELECT 1
    FROM curriculum_docentes_archivos f
    WHERE f.curriculum_docente_id = c.curriculum_docente_id
      AND f.tipo = 'foto'
      AND LOWER(COALESCE(f.status, 'activo')) <> 'baja'
  )
ORDER BY c.curriculum_docente_id;


-- ------------------------------------------------------------
-- 2. Reabrir (todos los cerrados sin foto)
-- ------------------------------------------------------------
UPDATE curriculum_docentes c
SET
  c.status = 'Activo',
  c.finalizado_fecha = NULL,
  c.actualizacion_fecha = NOW()
WHERE (
    LOWER(COALESCE(c.status, '')) IN ('completado', 'finalizado', 'cerrado')
    OR c.finalizado_fecha IS NOT NULL
  )
  AND LOWER(COALESCE(c.status, '')) <> 'baja'
  AND COALESCE(c.historico, 0) = 0
  AND NOT EXISTS (
    SELECT 1
    FROM curriculum_docentes_archivos f
    WHERE f.curriculum_docente_id = c.curriculum_docente_id
      AND f.tipo = 'foto'
      AND LOWER(COALESCE(f.status, 'activo')) <> 'baja'
  );


-- ------------------------------------------------------------
-- 2-b. OPCIÓN ESTRICTA
--
-- Si solo quieres reabrir los que ya tenían los otros 9
-- documentos completos, usa este UPDATE en lugar del anterior.
-- (Deja comentado el UPDATE de arriba y descomenta este.)
-- ------------------------------------------------------------
-- UPDATE curriculum_docentes c
-- SET
--   c.status = 'Activo',
--   c.finalizado_fecha = NULL,
--   c.actualizacion_fecha = NOW()
-- WHERE (
--     LOWER(COALESCE(c.status, '')) IN ('completado', 'finalizado', 'cerrado')
--     OR c.finalizado_fecha IS NOT NULL
--   )
--   AND LOWER(COALESCE(c.status, '')) <> 'baja'
--   AND COALESCE(c.historico, 0) = 0
--   AND NOT EXISTS (
--     SELECT 1
--     FROM curriculum_docentes_archivos f
--     WHERE f.curriculum_docente_id = c.curriculum_docente_id
--       AND f.tipo = 'foto'
--       AND LOWER(COALESCE(f.status, 'activo')) <> 'baja'
--   )
--   AND (
--     SELECT COUNT(DISTINCT a.tipo)
--     FROM curriculum_docentes_archivos a
--     WHERE a.curriculum_docente_id = c.curriculum_docente_id
--       AND LOWER(COALESCE(a.status, 'activo')) <> 'baja'
--       AND a.tipo IN (
--         'cv',
--         'planeacion_academica',
--         'ine',
--         'curp',
--         'domicilio',
--         'situacion_fiscal',
--         'acta_nacimiento',
--         'cedula_profesional',
--         'cuenta_bancaria'
--       )
--   ) = 9;


-- ------------------------------------------------------------
-- 3. Verificación
-- ------------------------------------------------------------
SELECT
  status,
  COUNT(*) AS total
FROM curriculum_docentes
GROUP BY status
ORDER BY total DESC;
