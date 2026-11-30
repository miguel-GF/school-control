-- Reabre todos los expedientes cerrados que no tienen foto activa.
-- Los regresa a Activo para que el docente pueda subir su fotografía.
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
  );
