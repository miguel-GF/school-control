-- Reabre solo los expedientes cerrados que ya tienen los otros 9 documentos.
-- Es decir: solo les falta la foto.
-- Requiere que exista la columna historico.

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
  )
  AND (
    SELECT COUNT(DISTINCT a.tipo)
    FROM curriculum_docentes_archivos a
    WHERE a.curriculum_docente_id = c.curriculum_docente_id
      AND LOWER(COALESCE(a.status, 'activo')) <> 'baja'
      AND a.tipo IN (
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
  ) = 9;
