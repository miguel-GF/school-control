# API móvil: calificaciones

Endpoint para que la app del alumno consulte sus calificaciones usando el token de Sanctum.
Es otra entrada a la **misma lógica** que la pantalla web del alumno
(`AlumnoController::alumnoCalificacionesView`): ambas llaman a
`AlumnoServiceData::obteneDataCalificaciones`.

## `GET /api/v1/mobile/calificaciones`

- Autenticación: `Authorization: Bearer <token>` + `X-App-Key: <key-del-flavor>`
- La matrícula se toma del alumno autenticado; no se recibe por query ni por body.
- La key se genera con `php artisan mobile:key <flavor>` y se configura en el build de la app.
- Query opcional: `periodo` para filtrar un periodo exacto (igual que el selector web).

### Respuesta

```json
{
  "data": [
    {
      "id": 6798,
      "clave_materia": "LCPS255",
      "materia": "AUDITORIA FINANCIERA I",
      "periodo": "Otoño 2021",
      "semestre": "5",
      "grupo": "A",
      "asistencias": 0,
      "faltas": 0,
      "primer_parcial": "10",
      "segundo_parcial": "NP",
      "ordinario": "10",
      "extraordinario": null,
      "final": "10",
      "status": "Activo"
    }
  ],
  "periodos": ["Otoño 2021", "Primavera 2022"]
}
```

- `data`: `AlumnoRepoData::obtenerCalificacionesPorId` (solo `status = Activo`, ordenado por materia).
- `periodos`: `CalificacionRepoData::obtenerPeriodosCalificaciones`, la misma lista del selector web
  (incluye periodos aunque el alumno no tenga materias en ellos).
- Semestre y calificaciones se devuelven **tal cual se capturaron**, como texto, igual que los muestra
  la tabla web. Los valores vacíos llegan como `null` y la app muestra `--`.
