<?php

namespace App\Services\Actions;

use App\Constants;
use App\OrderConstants;
use App\Repos\Actions\DocenteRepoAction;
use App\Repos\Data\DocenteRepoData;
use App\Services\BO\DocenteBO;
use App\Services\Data\AsistenciaServiceData;
use App\Utils;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use stdClass;

class DocenteServiceAction
{
  /**
   * pasarAsistencias
   *
   * @param  mixed $datos [idProf, alumnos]
   * @return stdClass
   */
  public static function pasarAsistencias(array $datos)
  {
    try {
      DB::beginTransaction();

      $asistencias = AsistenciaServiceData::listarAsistencias([
        'licenciatura' => $datos['licenciatura'],
        'periodo' => $datos['periodo'],
        'semestre' => $datos['semestre'],
        'grupo' => $datos['grupo'],
        'materia' => $datos['materia'],
        'ordenar' => OrderConstants::NOMBRE_ASC,
        'fecha' => $datos['fecha'],
      ]);

      $res = new stdClass();
      $res->status = 200;
      $res->mensaje = "Asistencias agredadas correctamente";
      if (!empty($asistencias)) {
        $res->status = 201;
        $res->mensaje = "Ya existen asistencias para el día de {$datos['fecha']}";
        $res->asistencias = $asistencias;
        return $res;
      }

      $user = Utils::getUser();
      $datos['idProf'] = $user->claveusuario;
      $alumnos = json_decode($datos['alumnos']);
      $arrayInsert = [];
      foreach ($alumnos as $alumno) {
        $insert = DocenteBO::armarInsertAsistencia($datos, $alumno);
        array_push($arrayInsert, $insert);
      }
      DocenteRepoAction::agregar($arrayInsert);

      DB::commit();

      return $res;
    } catch (\Throwable $th) {
      DB::rollBack();
      throw $th;
    }
  }

  /**
   * actualizarAsistencias
   *
   * @param  mixed $datos [idProf, alumnos]
   */
  public static function actualizarAsistencias(array $datos)
  {
    try {
      DB::beginTransaction();

      $user = Utils::getUser();
      $datos['idProf'] = $user->claveusuario;
      $alumnos = json_decode($datos['alumnos']);
      $arrayInsert = [];
      foreach ($alumnos as $alumno) {
        if (isset($alumno->idAsistencias)) {
          $update = DocenteBO::armarUpdateAsistencia($alumno);
          DocenteRepoAction::actualizar($update, $alumno->idAsistencias);
        } else {
          $insert = DocenteBO::armarInsertAsistencia($datos, $alumno);
          array_push($arrayInsert, $insert);
        }
      }
      DocenteRepoAction::agregar($arrayInsert);

      DB::commit();
    } catch (\Throwable $th) {
      DB::rollBack();
      throw $th;
    }
  }



  /**
   * guardarCalificaciones
   *
   * @param  mixed $datos [califiaciones]
   * @return void
   */
  public static function guardarCalificaciones(array $datos)
  {
    try {
      DB::beginTransaction();

      $calificaciones = json_decode($datos['calificaciones']);
      foreach ($calificaciones as $calificacion) {
        $update = DocenteBO::armarUpdateCalificacion($datos, $calificacion);
        DocenteRepoAction::actualizarCalificacion($update, $calificacion->idcalificaciones);
      }

      DB::commit();
    } catch (\Throwable $th) {
      DB::rollBack();
      throw $th;
    }
  }

  /**
   * Documentos que debe tener el expediente para poder enviarse a revision.
   *
   * @return array
   */
  public static function documentosRequeridosCV(): array
  {
    return [
      Constants::TIPO_ARCHIVO_FOTO_DOCENTE => 'Fotografía del docente',
      Constants::TIPO_ARCHIVO_CURRICULUM => 'Currículum (CV)',
      Constants::TIPO_ARCHIVO_PLANEACION_ACADEMICA => 'Planeación académica',
      Constants::TIPO_ARCHIVO_INE => 'INE',
      Constants::TIPO_ARCHIVO_CURP => 'CURP',
      Constants::TIPO_ARCHIVO_COMPROBANTE_DOMICILIO => 'Comprobante de domicilio',
      Constants::TIPO_ARCHIVO_COMPROBANTE_SITUACION_FISCAL => 'Comprobante de situación fiscal',
      Constants::TIPO_ARCHIVO_ACTA_NACIMIENTO => 'Acta de nacimiento',
      Constants::TIPO_ARCHIVO_CEDULA_PROFESIONAL => 'Cédula profesional',
      Constants::TIPO_ARCHIVO_CUENTA_BANCARIA => 'Fotografía de cuenta bancaria',
    ];
  }

  /**
   * Campos obligatorios para poder enviar el expediente a revision.
   *
   * @return array
   */
  public static function camposRequeridosCV(): array
  {
    return [
      'nombre' => 'Nombre completo',
      'fecha_nacimiento' => 'Fecha de nacimiento',
      'ciudad' => 'Ciudad de nacimiento',
      'estado' => 'Estado de nacimiento',
      'pais' => 'País de nacimiento',
      'estado_civil' => 'Estado civil',
      'genero' => 'Género',
      'correo_institucional' => 'Correo institucional',
      'numero_celular' => 'Número de celular',
      'domicilio_calle' => 'Calle del domicilio',
      'domicilio_no_exterior' => 'Número exterior',
      'domicilio_colonia' => 'Colonia',
      'domicilio_ciudad' => 'Ciudad del domicilio',
      'domicilio_estado' => 'Estado del domicilio',
      'domicilio_codigo_postal' => 'Código postal',
    ];
  }

  /**
   * Normaliza el estado del expediente para el frontend.
   *
   * @param  mixed $status
   * @return string nuevo|en_captura|completado
   */
  public static function estadoCapturaCV($status): string
  {
    $status = strtolower(trim((string) $status));

    if (in_array($status, ['completado', 'finalizado', 'cerrado'], true)) {
      return 'completado';
    }

    return 'en_captura';
  }

  /**
   * Indica si el expediente ya fue enviado a revision y por lo tanto esta bloqueado.
   *
   * @param  mixed $status
   * @return bool
   */
  public static function esCVFinalizado($status): bool
  {
    return self::estadoCapturaCV($status) === 'completado';
  }

  /**
   * Normaliza el correo institucional.
   *
   * @param  mixed $correo
   * @return string
   */
  public static function normalizarCorreo($correo): string
  {
    return strtolower(trim((string) $correo));
  }

  /**
   * Genera una contrasena de 12 caracteres con mayusculas, minusculas y numeros.
   * No incluye caracteres especiales.
   *
   * @param  int $length
   * @return string
   */
  public static function generarPasswordSegura(int $length = 12): string
  {
    $mayusculas = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $minusculas = 'abcdefghijkmnopqrstuvwxyz';
    $numeros = '23456789';
    $todos = $mayusculas . $minusculas . $numeros;

    $password = $mayusculas[random_int(0, strlen($mayusculas) - 1)]
      . $minusculas[random_int(0, strlen($minusculas) - 1)]
      . $numeros[random_int(0, strlen($numeros) - 1)];

    for ($i = 3; $i < $length; $i++) {
      $password .= $todos[random_int(0, strlen($todos) - 1)];
    }

    $caracteres = str_split($password);

    for ($i = count($caracteres) - 1; $i > 0; $i--) {
      $j = random_int(0, $i);
      $temporal = $caracteres[$i];
      $caracteres[$i] = $caracteres[$j];
      $caracteres[$j] = $temporal;
    }

    return implode('', $caracteres);
  }

  /**
   * Genera y guarda un token temporal de acceso para el docente.
   *
   * @param  int $curriculumDocenteId
   * @return string Token en texto plano que se entrega al frontend.
   */
  public static function generarTokenAcceso($curriculumDocenteId): string
  {
    $token = bin2hex(random_bytes(32));

    DocenteRepoAction::actualizarCurriculum([
      'access_token_hash' => hash('sha256', $token),
      'access_token_expira' => now()->addHours(8)->format('Y-m-d H:i:s'),
      'actualizacion_fecha' => now()->format('Y-m-d H:i:s'),
    ], $curriculumDocenteId);

    return $token;
  }

  /**
   * Valida el token temporal del docente.
   *
   * @param  int $curriculumDocenteId
   * @param  mixed $token
   * @return bool
   */
  public static function validarTokenCV($curriculumDocenteId, $token): bool
  {
    $token = trim((string) $token);

    if ($token === '') {
      return false;
    }

    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    if (!$curriculum || empty($curriculum->access_token_hash)) {
      return false;
    }

    if (!empty($curriculum->access_token_expira) && strtotime($curriculum->access_token_expira) < time()) {
      return false;
    }

    return hash_equals($curriculum->access_token_hash, hash('sha256', $token));
  }

  /**
   * Quita del curriculum los datos sensibles antes de enviarlo al frontend.
   *
   * @param  object|null $curriculum
   * @return object|null
   */
  public static function limpiarCamposSensiblesCV($curriculum)
  {
    if (!$curriculum) {
      return null;
    }

    $seguro = clone $curriculum;
    $seguro->tiene_password = !empty($curriculum->password_hash);

    $estados = self::estadosCV($curriculum);
    $seguro->estado_global = $estados['global'];
    $seguro->estado_expediente = $estados['expediente'];

    unset($seguro->password_hash);
    unset($seguro->access_token_hash);
    unset($seguro->access_token_expira);

    return $seguro;
  }

  /**
   * Consulta un correo institucional. Si no existe, crea el expediente
   * y devuelve una contrasena generada una sola vez.
   *
   * @param  string $correo
   * @return stdClass
   */
  public static function consultarOCrearPorCorreo($correo)
  {
    $correo = self::normalizarCorreo($correo);

    if ($correo === '') {
      return (object) [
        'status' => 422,
        'mensaje' => 'El correo institucional es obligatorio.',
      ];
    }

    $curriculum = DocenteRepoData::obtenerCVPorCorreo($correo);

    if ($curriculum) {
      $curriculumSeguro = self::limpiarCamposSensiblesCV($curriculum);

      if (empty($curriculum->password_hash)) {
        return (object) [
          'status' => 200,
          'estado' => 'sin_password',
          'mensaje' => 'Tu expediente ya existe, pero aún no tiene contraseña. Contacta a soporte para que te la proporcionen.',
          'curriculum' => $curriculumSeguro,
        ];
      }

      return (object) [
        'status' => 200,
        'estado' => 'password_requerido',
        'mensaje' => 'Ingresa tu contraseña para acceder a tu expediente.',
        'curriculum' => $curriculumSeguro,
      ];
    }

    $password = self::generarPasswordSegura();

    $curriculumDocenteId = DocenteRepoAction::agregarCurriculum([
      'correo_institucional' => $correo,
      'password_hash' => Hash::make($password),
      'status' => Constants::CV_STATUS_EN_CAPTURA,
      'registro_fecha' => now()->format('Y-m-d H:i:s'),
    ]);

    $token = self::generarTokenAcceso($curriculumDocenteId);
    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    return (object) [
      'status' => 200,
      'estado' => 'creado',
      'mensaje' => 'Creamos tu expediente de currículum. Guarda tu contraseña antes de continuar.',
      'password' => $password,
      'token' => $token,
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
      'documentos' => [],
      'faltantes' => self::obtenerFaltantesCV($curriculum),
    ];
  }

  /**
   * Valida correo y contrasena para abrir un expediente existente.
   *
   * @param  string $correo
   * @param  string $password
   * @return stdClass
   */
  public static function accederPorCorreo($correo, $password)
  {
    $correo = self::normalizarCorreo($correo);
    $curriculum = DocenteRepoData::obtenerCVPorCorreo($correo);

    if (!$curriculum) {
      return (object) [
        'status' => 404,
        'mensaje' => 'No se encontró un expediente con ese correo institucional.',
      ];
    }

    if (empty($curriculum->password_hash)) {
      return (object) [
        'status' => 409,
        'estado' => 'sin_password',
        'mensaje' => 'Tu expediente aún no tiene contraseña. Contacta a soporte para que te la proporcionen.',
      ];
    }

    if (!Hash::check((string) $password, $curriculum->password_hash)) {
      return (object) [
        'status' => 401,
        'mensaje' => 'Correo o contraseña incorrectos.',
      ];
    }

    $token = self::generarTokenAcceso($curriculum->curriculum_docente_id);
    $curriculum = DocenteRepoData::obtenerCVPorId($curriculum->curriculum_docente_id);

    return (object) [
      'status' => 200,
      'estado' => 'ok',
      'mensaje' => 'Acceso correcto.',
      'token' => $token,
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
      'documentos' => DocenteRepoData::obtenerDocumentosActivosCV($curriculum->curriculum_docente_id),
      'faltantes' => self::obtenerFaltantesCV($curriculum),
    ];
  }

  /**
   * Genera o restablece la contrasena de un expediente (accion del admin).
   *
   * @param  int $curriculumDocenteId
   * @return stdClass
   */
  public static function generarPasswordCV($curriculumDocenteId)
  {
    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    if (!$curriculum) {
      return (object) [
        'status' => 404,
        'mensaje' => 'No se encontró el expediente.',
      ];
    }

    $password = self::generarPasswordSegura();

    DocenteRepoAction::actualizarCurriculum([
      'password_hash' => Hash::make($password),
      'access_token_hash' => null,
      'access_token_expira' => null,
      'actualizacion_fecha' => now()->format('Y-m-d H:i:s'),
    ], $curriculumDocenteId);

    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    return (object) [
      'status' => 200,
      'mensaje' => 'Contraseña generada correctamente.',
      'password' => $password,
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
    ];
  }

  /**
   * Reabre un expediente cerrado por el admin.
   *
   * @param  int $curriculumDocenteId
   * @return stdClass
   */
  public static function reabrirCV($curriculumDocenteId)
  {
    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    if (!$curriculum) {
      return (object) [
        'status' => 404,
        'mensaje' => 'No se encontró el expediente.',
      ];
    }

    DocenteRepoAction::actualizarCurriculum([
      'status' => Constants::CV_STATUS_EN_CAPTURA,
      'finalizado_fecha' => null,
      'actualizacion_fecha' => now()->format('Y-m-d H:i:s'),
    ], $curriculumDocenteId);

    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    return (object) [
      'status' => 200,
      'mensaje' => 'Currículum reabierto correctamente.',
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
    ];
  }

  /**
   * Consulta un expediente por numero de celular.
   *
   * @param  string $celular
   * @return array
   */
  public static function consultarCVPorCelular(string $celular): array
  {
    $curriculum = DocenteRepoData::obtenerCVPorCelular($celular);

    if (!$curriculum) {
      return [
        'estado_captura' => 'nuevo',
        'curriculum' => null,
        'documentos' => [],
      ];
    }

    return [
      'estado_captura' => self::estadoCapturaCV($curriculum->status ?? null),
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
      'documentos' => DocenteRepoData::obtenerDocumentosActivosCV($curriculum->curriculum_docente_id),
    ];
  }

  /**
   * Obtiene el detalle completo de un expediente (datos + documentos).
   *
   * @param  int $curriculumDocenteId
   * @return object|null
   */
  public static function obtenerDetalleCV($curriculumDocenteId)
  {
    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    if (!$curriculum) {
      return null;
    }

    $documentos = DocenteRepoData::obtenerDocumentosActivosCV($curriculumDocenteId);
    $tiposDocumentos = array_map(function ($documento) {
      return $documento->tipo;
    }, $documentos);

    $curriculum->documentos = $documentos;
    $curriculum->estado_captura = self::estadoCapturaCV($curriculum->status ?? null);

    $estados = self::estadosCV($curriculum);
    $curriculum->estado_global = $estados['global'];
    $curriculum->estado_expediente = $estados['expediente'];
    $curriculum->porcentaje_avance = self::calcularPorcentajeAvanceCV($curriculum, $tiposDocumentos);
    $curriculum->faltantes = self::obtenerFaltantesCV($curriculum);

    return self::limpiarCamposSensiblesCV($curriculum);
  }

  /**
   * Separa el estado global del expediente y el estado de apertura/cierre.
   *
   * - global: Activo | Baja (status del registro)
   * - expediente: Abierto | Cerrado (si ya se finalizo)
   *
   * @param  object|null $curriculum
   * @return array
   */
  public static function estadosCV($curriculum): array
  {
    $status = strtolower(trim((string) ($curriculum->status ?? '')));
    $finalizado = self::esCVFinalizado($status) || !empty($curriculum->finalizado_fecha);

    return [
      'global' => $status === strtolower(Constants::CV_STATUS_BAJA) ? 'Baja' : 'Activo',
      'expediente' => $finalizado ? 'Cerrado' : 'Abierto',
    ];
  }

  /**
   * Calcula el porcentaje de avance con la misma regla que usa el docente
   * en el formulario: campos obligatorios + documentos obligatorios.
   *
   * @param  object|null $curriculum
   * @param  array $tiposDocumentos Tipos de documentos activos del expediente.
   * @return int
   */
  public static function calcularPorcentajeAvanceCV($curriculum, array $tiposDocumentos): int
  {
    if (!$curriculum) {
      return 0;
    }

    $campos = self::camposRequeridosCV();
    $documentos = self::documentosRequeridosCV();
    $total = count($campos) + count($documentos);

    if ($total === 0) {
      return 0;
    }

    $completos = 0;

    foreach ($campos as $campo => $label) {
      $valor = $curriculum->{$campo} ?? null;
      $vacio = is_string($valor) ? trim($valor) === '' : empty($valor);

      if (!$vacio) {
        $completos++;
      }
    }

    $tiposPresentes = array_unique($tiposDocumentos);
    $completos += count(array_intersect(array_keys($documentos), $tiposPresentes));

    return (int) round(($completos / $total) * 100);
  }

  /**
   * Calcula los datos y documentos obligatorios que faltan en un expediente.
   *
   * @param  object|null $curriculum
   * @return array
   */
  public static function obtenerFaltantesCV($curriculum): array
  {
    if (!$curriculum) {
      return ['Expediente'];
    }

    $faltantes = [];

    foreach (self::camposRequeridosCV() as $campo => $label) {
      $valor = $curriculum->{$campo} ?? null;

      if (is_string($valor)) {
        $vacio = trim($valor) === '';
      } else {
        $vacio = empty($valor);
      }

      if ($vacio) {
        $faltantes[] = $label;
      }
    }

    $documentos = DocenteRepoData::obtenerDocumentosActivosCV($curriculum->curriculum_docente_id);
    $tiposDocumentos = array_map(function ($documento) {
      return $documento->tipo;
    }, $documentos);

    foreach (self::documentosRequeridosCV() as $tipo => $label) {
      if (!in_array($tipo, $tiposDocumentos, true)) {
        $faltantes[] = $label;
      }
    }

    return array_values(array_unique($faltantes));
  }

  /**
   * Guarda los cambios de un curriculum.
   * El expediente ya existe porque se crea al validar el correo institucional.
   * Si el admin cerro el expediente, el docente solo puede consultarlo.
   *
   * @param  array $datos
   * @param  int|null $curriculumDocenteId
   * @return stdClass
   */
  public static function guardarCV(array $datos, $curriculumDocenteId = null)
  {
    $datos['celular'] = preg_replace('/\D+/', '', (string) ($datos['celular'] ?? ''));
    $datos['correoInstitucional'] = self::normalizarCorreo($datos['correoInstitucional'] ?? '');

    $curriculumActual = null;

    if ($curriculumDocenteId) {
      $curriculumActual = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

      if (!$curriculumActual) {
        return (object) [
          'status' => 404,
          'mensaje' => 'No se encontró el expediente que intentas actualizar.',
        ];
      }

      if (self::esCVFinalizado($curriculumActual->status ?? null) || !empty($curriculumActual->finalizado_fecha)) {
        return (object) [
          'status' => 423,
          'mensaje' => 'Tu expediente está cerrado. Puedes consultar tu información, pero no realizar cambios. Contacta a soporte para que lo reabran.',
          'curriculum' => self::limpiarCamposSensiblesCV($curriculumActual),
          'documentos' => DocenteRepoData::obtenerDocumentosActivosCV($curriculumDocenteId),
        ];
      }

      $correoActual = self::normalizarCorreo($curriculumActual->correo_institucional ?? '');

      if (
        $datos['correoInstitucional'] !== '' &&
        $datos['correoInstitucional'] !== $correoActual
      ) {
        $otroExpediente = DocenteRepoData::obtenerCVPorCorreo($datos['correoInstitucional']);

        if (
          $otroExpediente &&
          (int) $otroExpediente->curriculum_docente_id !== (int) $curriculumDocenteId
        ) {
          return (object) [
            'status' => 409,
            'mensaje' => 'El correo institucional ya está registrado en otro expediente.',
          ];
        }
      }
    }

    try {
      $curriculumDocenteId = DB::transaction(function () use ($datos, $curriculumDocenteId, $curriculumActual) {
        $nombrePersona = Utils::limpiarCaracteresEspeciales(
          !empty($datos['nombre']) ? $datos['nombre'] : ($curriculumActual->nombre ?? 'SIN NOMBRE')
        );

        if ($curriculumDocenteId) {
          $update = DocenteBO::armarUpdateCV($datos);
          DocenteRepoAction::actualizarCurriculum($update, $curriculumDocenteId);
        } else {
          $insert = DocenteBO::armarInsertCV($datos);
          $insert['status'] = Constants::CV_STATUS_EN_CAPTURA;
          $curriculumDocenteId = DocenteRepoAction::agregarCurriculum($insert);
        }

        $ruta = DocenteBO::armarRutaArchivo($curriculumDocenteId, $nombrePersona);
        self::guardarArchivosCV($datos, $curriculumDocenteId, $nombrePersona, $ruta);

        return $curriculumDocenteId;
      }, 3);
    } catch (\Throwable $th) {
      Log::error('Error al guardar curriculum: ' . $th->getMessage());
      return (object) [
        'status' => 300,
        'mensaje' => 'Error al guardar los cambios del currículum.',
      ];
    }

    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    return (object) [
      'status' => 200,
      'mensaje' => 'Cambios guardados correctamente.',
      'curriculum_docente_id' => $curriculumDocenteId,
      'estado_captura' => self::estadoCapturaCV($curriculum->status ?? null),
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
      'documentos' => DocenteRepoData::obtenerDocumentosActivosCV($curriculumDocenteId),
      'faltantes' => self::obtenerFaltantesCV($curriculum),
    ];
  }
  /**
   * Envia el curriculum a revision y lo bloquea para el docente.
   *
   * @param  int $curriculumDocenteId
   * @return stdClass
   */
  public static function finalizarCV($curriculumDocenteId)
  {
    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    if (!$curriculum) {
      return (object) [
        'status' => 404,
        'mensaje' => 'No se encontró el expediente.',
      ];
    }

    if (self::esCVFinalizado($curriculum->status ?? null)) {
      return (object) [
        'status' => 409,
        'mensaje' => 'Este curriculum ya fue enviado a revisión.',
        'estado_captura' => 'completado',
        'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
        'documentos' => DocenteRepoData::obtenerDocumentosActivosCV($curriculumDocenteId),
        'faltantes' => [],
      ];
    }

    $faltantes = self::obtenerFaltantesCV($curriculum);

    if (!empty($faltantes)) {
      return (object) [
        'status' => 422,
        'mensaje' => 'Aún falta información obligatoria para enviar tu curriculum.',
        'faltantes' => $faltantes,
      ];
    }

    try {
      $fecha = now()->format('Y-m-d H:i:s');
      DocenteRepoAction::actualizarCurriculum([
        'status' => Constants::CV_STATUS_COMPLETADO,
        'finalizado_fecha' => $fecha,
        'actualizacion_fecha' => $fecha,
      ], $curriculumDocenteId);
    } catch (\Throwable $th) {
      Log::error('Error al finalizar curriculum: ' . $th->getMessage());
      return (object) [
        'status' => 300,
        'mensaje' => 'Error al enviar el curriculum a revisión.',
      ];
    }

    $curriculum = DocenteRepoData::obtenerCVPorId($curriculumDocenteId);

    return (object) [
      'status' => 200,
      'mensaje' => 'Curriculum enviado a revisión correctamente.',
      'estado_captura' => 'completado',
      'curriculum' => self::limpiarCamposSensiblesCV($curriculum),
      'documentos' => DocenteRepoData::obtenerDocumentosActivosCV($curriculumDocenteId),
      'faltantes' => [],
    ];
  }

  /**
   * Guarda o reemplaza los archivos del curriculum.
   * Si se envia un archivo nuevo del mismo tipo, el anterior se marca como Baja.
   *
   * @param  array $datos
   * @param  int $curriculumDocenteId
   * @param  string $nombrePersona
   * @param  string $ruta
   * @return void
   */
  private static function guardarArchivosCV(array $datos, int $curriculumDocenteId, string $nombrePersona, string $ruta): void
  {
    $mapa = [
      'archivoFoto' => [Constants::TIPO_ARCHIVO_FOTO_DOCENTE, null],
      'archivoCurriculum' => [Constants::TIPO_ARCHIVO_CURRICULUM, 'descripcionCurriculum'],
      'archivoPlaneacionAcademica' => [Constants::TIPO_ARCHIVO_PLANEACION_ACADEMICA, 'descripcionPlaneacionAcademica'],
      'archivoIne' => [Constants::TIPO_ARCHIVO_INE, 'descripcionIne'],
      'archivoCurp' => [Constants::TIPO_ARCHIVO_CURP, 'descripcionCurp'],
      'archivoDomicilio' => [Constants::TIPO_ARCHIVO_COMPROBANTE_DOMICILIO, 'descripcionDomicilio'],
      'archivoSituacionFiscal' => [Constants::TIPO_ARCHIVO_COMPROBANTE_SITUACION_FISCAL, 'descripcionSituacionFiscal'],
      'archivoActaNacimiento' => [Constants::TIPO_ARCHIVO_ACTA_NACIMIENTO, 'descripcionActaNacimiento'],
      'archivoCedula' => [Constants::TIPO_ARCHIVO_CEDULA_PROFESIONAL, 'descripcionCedula'],
      'archivoCuentaBancaria' => [Constants::TIPO_ARCHIVO_CUENTA_BANCARIA, null],
    ];

    foreach ($mapa as $campoArchivo => $configuracion) {
      [$tipo, $campoDescripcion] = $configuracion;
      $archivo = $datos[$campoArchivo] ?? null;

      if (empty($archivo)) {
        if ($campoDescripcion !== null && array_key_exists($campoDescripcion, $datos)) {
          DocenteRepoAction::actualizarDescripcionDocumentoPorTipo(
            $curriculumDocenteId,
            $tipo,
            $datos[$campoDescripcion]
          );
        }
        continue;
      }

      if (!$archivo instanceof \Illuminate\Http\UploadedFile) {
        continue;
      }

      $descripcion = $campoDescripcion !== null ? ($datos[$campoDescripcion] ?? null) : null;
      $insert = DocenteBO::armarInsertArchivoCV(
        $tipo,
        $archivo,
        $descripcion,
        $nombrePersona,
        $curriculumDocenteId,
        $ruta
      );

      DocenteRepoAction::actualizarStatusDocumentosPorTipo(
        $curriculumDocenteId,
        $tipo,
        Constants::CV_STATUS_BAJA
      );
      DocenteRepoAction::agregarCurriculumArchivo([$insert]);

      $rutaCompleta = rtrim($ruta, '/') . '/' . basename($insert['nombre']);

      try {
        Storage::put($rutaCompleta, file_get_contents($archivo->getRealPath()));
      } catch (Exception $e) {
        Log::error('Error al guardar el archivo: ' . $e->getMessage());
      }
    }
  }
}
