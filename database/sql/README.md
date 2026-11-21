# Scripts de fusion de curriculums

Estos scripts se ejecutan en MySQL sobre la base de `school-control`.

## Orden recomendado en produccion

1. **Respaldo completo de la base de datos** y, si es posible, de
   `storage/app/curriculums_archivos`.
2. Ejecutar `curriculum_agregar_campos.sql` o `php artisan migrate`.
   `curriculum_agregar_campos.sql` agrega las columnas solo si no existen y
   no usa `information_schema`; se puede ejecutar varias veces.
3. Ejecutar `curriculum_fusion_preview.sql` y revisar los resultados.
   No modifica datos permanentes.
4. Ejecutar `curriculum_fusion_duplicados.sql`.
5. Ejecutar `curriculum_cerrar_todos.sql` (opcional). Cierra solo los CV que
   tengan los 9 documentos obligatorios; los incompletos quedan abiertos en
   `Activo` para que el docente pueda seguir capturando.

## Que revisar en el preview

`curriculum_fusion_preview.sql` devuelve:

1. Grupos de celulares duplicados.
2. Detalle de cada CV: cual se conserva y cuales se fusionan.
3. Documentos que se moverian al CV principal.
4. Documentos que se marcarian como `Baja` por ya existir en el principal.
5. Cobertura final de documentos por grupo: `documentos_union` y
   `documentos_faltantes` para los 9 documentos obligatorios.

Los grupos con `documentos_faltantes > 0` seguiran incompletos despues de la
fusion. Si se ejecuta `curriculum_cerrar_todos.sql`, quedaran cerrados aunque
les falten documentos. Revisar esos casos antes de cerrar todo.

## Criterio de fusion

Para cada celular normalizado (sin espacios, guiones, `+`, parentesis ni puntos)
se conserva como principal el curriculum que:

1. Tiene mas documentos activos.
2. Tiene mas campos completos.
3. Tiene la fecha de actualizacion/registro mas reciente.
4. Tiene el `curriculum_docente_id` mas alto.

Los documentos que le faltan al principal se mueven desde los duplicados.
Los documentos sobrantes se marcan como `Baja`.
Los curriculums duplicados se marcan como `Baja` y se agrega
`[Fusionado en CV #<id>]` en `comentarios`.

`curriculum_cerrar_todos.sql` revisa los documentos activos de cada expediente.
Solo marca como `Completado` y con `finalizado_fecha` a los que tienen los 9
documentos obligatorios. Los que tienen menos de 9 se quedan en `Activo` para
que el docente pueda continuar su captura.

## Scripts solo para local

- `curriculum_demo_seed.sql`: crea expedientes duplicados de prueba.
- `curriculum_demo_active.sql`: crea un expediente activo para probar la
  continuacion de captura.
- `curriculum_demo_cleanup.sql`: elimina los registros demo 9000-9099.

No ejecutar los scripts demo en produccion.
