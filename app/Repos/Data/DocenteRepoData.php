<?php

namespace App\Repos\Data;

use App\Constants;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DocenteRepoData
{
  /**
   * obtenerCalificacionesPorId
   *
   * @param  mixed $datos [idProf, periodo?]
   * @return array
   */
  public static function obtenerCargasAcademicasPorIdDocente(array $datos)
  {
    $query = DB::table('CargaAcademica as ca')
      ->select(
        'ca.idcargaacademica',
        'ca.idprof',
        'ca.clavemat',
        'ca.licenciatura',
        'ca.materia',
        'ca.semestre',
        'ca.periodo',
        'ca.grupo',
        'ca.lun',
        'ca.mar',
        'ca.mie',
        'ca.jue',
        'ca.vie',
        'ca.sab'
      )
      ->where('ca.idprof', $datos['idProf'])
      ->whereRaw("LOWER(ca.status) = ?", [strtolower(Constants::ACTIVO_STATUS)])
      ->orderBy('ca.licenciatura')
      ->orderBy('ca.materia');

    if (!empty($datos['periodo'])) {
      $query->where('ca.periodo', $datos['periodo']);
    }

    return $query->get()->toArray();
  }

  /**
   * obtenerCalificacionesPorId
   *
   * @param  mixed $datos [idProf, claveMateria]
   * @return array
   */
  public static function obtenerAlumnosPorCargaAcademica(array $datos)
  {
    $query = DB::table('CargaAcademica as ca')
      ->select(
        'ca.idprof',
        'ca.clavemat',
        'ca.licenciatura',
        'ca.semestre',
        'ca.grupo',
        'ca.materia',
        'ca.periodo',
        'c.numestudiante',
        'c.alumno as alumno_nombre'
      )
      ->join('Calificaciones as c', 'c.cvemat', 'ca.clavemat')
      ->where('ca.idprof', $datos['idProf'])
      ->where('ca.claveMat', $datos['claveMateria'])
      ->orderBy('c.alumno')
      ;

    return $query->get()->toArray();
  }

  /**
   * obtenerCalificacionesPorId
   *
   * @param  mixed $datos [periodo, licenciatura, semestre, grupo, idProf, claveMateria]
   * @return array
   */
  public static function obtenerAlumnosParaCalificacionPorMateria(array $datos)
  {
    $query = DB::table('Calificaciones as c')
      ->select(
        'c.idcalificaciones',
        'c.periodo',
        'c.licenciatura',
        'c.semestre',
        'c.grupo',
        'c.cvedoc',
        'c.docente as docente_nombre',
        'c.cvmat',
        'c.materia',
        'c.numestudiante',
        'c.alumno as alumno_nombre',
        'c.primerparcial',
        'c.segundoparcial',
        'c.ordinario',
        'c.extraordinario',
        'c.final',
        'c.status'
      )
      ->where('a.periodo', $datos['periodo'])
      ->where('a.licenciatura', $datos['licenciatura'])
      ->where('a.semestre', $datos['semestre'])
      ->where('a.grupo', $datos['grupo'])
      ->where('c.cvedoc', $datos['idProf'])
      ->where('c.cvmat', $datos['claveMateria'])
      ->orderBy('c.alumno')
      ;

    return $query->get()->toArray();
  }

  /**
   * Busca el expediente de curriculum mas reciente asociado a un celular.
   * El telefono se compara sin espacios, guiones, parentesis ni signo +.
   *
   * @param  string $celular
   * @return object|null
   */
  public static function obtenerCVPorCelular(string $celular)
  {
    $celularNormalizado = preg_replace('/\D+/', '', $celular);

    if ($celularNormalizado === '') {
      return null;
    }

    return DB::table('curriculum_docentes')
      ->select('*')
      ->whereRaw(
        "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(numero_celular, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') = ?",
        [$celularNormalizado]
      )
      ->whereRaw("LOWER(COALESCE(status, 'activo')) <> ?", [strtolower(Constants::CV_STATUS_BAJA)])
      ->orderByRaw("CASE WHEN LOWER(COALESCE(status, 'activo')) = 'completado' THEN 0 ELSE 1 END")
      ->orderByDesc('curriculum_docente_id')
      ->first();
  }

  /**
   * Obtiene un expediente de curriculum por id.
   *
   * @param  int $curriculumDocenteId
   * @return object|null
   */
  public static function obtenerCVPorId($curriculumDocenteId)
  {
    return DB::table('curriculum_docentes')
      ->select('*')
      ->where('curriculum_docente_id', $curriculumDocenteId)
      ->first();
  }

  /**
   * Usuarios docentes activos (tabla usuarios) con ese correo.
   * Devuelve todos porque hay correos repetidos en usuarios.
   *
   * @param  string $correo
   * @return \Illuminate\Support\Collection
   */
  public static function obtenerUsuariosDocentesPorCorreo(string $correo)
  {
    $correoNormalizado = strtolower(trim($correo));

    if ($correoNormalizado === '') {
      return collect();
    }

    return DB::table('usuarios')
      ->select('idusuarios', 'correo', 'password', 'nombre')
      ->whereRaw("LOWER(TRIM(COALESCE(correo, ''))) = ?", [$correoNormalizado])
      ->whereRaw("LOWER(TRIM(COALESCE(tipo, ''))) = ?", [strtolower(Constants::TIPO_USUARIO_DOCENTE)])
      ->whereRaw("UPPER(TRIM(COALESCE(status, ''))) = ?", [Constants::ACTIVO_STATUS])
      ->orderBy('idusuarios')
      ->get();
  }

  /**
   * Busca el expediente mas reciente asociado a un correo institucional.
   * Si hay duplicados historicos, prioriza el cerrado y luego el mas reciente.
   *
   * @param  string $correo
   * @return object|null
   */
  public static function obtenerCVPorCorreo(string $correo)
  {
    $correoNormalizado = strtolower(trim($correo));

    if ($correoNormalizado === '') {
      return null;
    }

    return DB::table('curriculum_docentes')
      ->select('*')
      ->whereRaw("LOWER(TRIM(COALESCE(correo_institucional, ''))) = ?", [$correoNormalizado])
      ->whereRaw("LOWER(COALESCE(status, 'activo')) <> ?", [strtolower(Constants::CV_STATUS_BAJA)])
      ->orderByRaw("CASE WHEN LOWER(COALESCE(status, 'activo')) = 'completado' THEN 0 ELSE 1 END")
      ->orderByDesc('curriculum_docente_id')
      ->first();
  }

  /**
   * Lista los documentos activos (sin el contenido binario) de un curriculum.
   *
   * @param  int $curriculumDocenteId
   * @return array
   */
  public static function obtenerDocumentosActivosCV($curriculumDocenteId)
  {
    return DB::table('curriculum_docentes_archivos')
      ->select(
        'curriculum_docente_archivo_id',
        'curriculum_docente_id',
        'tipo',
        'nombre',
        'descripcion',
        'extension',
        'tamanio_humano',
        'registro_fecha'
      )
      ->where('curriculum_docente_id', $curriculumDocenteId)
      ->whereRaw("LOWER(COALESCE(status, 'activo')) <> ?", [strtolower(Constants::CV_STATUS_BAJA)])
      ->orderBy('tipo')
      ->orderByDesc('curriculum_docente_archivo_id')
      ->get()
      ->toArray();
  }
}
