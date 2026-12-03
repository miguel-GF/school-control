<?php

namespace App\Services\Anuncios;

use App\Models\Anuncio;
use App\Models\AnuncioArchivo;
use App\Support\HtmlSanitizer;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Reglas de negocio de los anuncios: vigencia, publicacion y adjuntos.
 */
class AnuncioService
{
  private const DISCO = 'local';

  /**
   * Calcula la vigencia: desde la fecha indicada (hoy = desde ahora) y
   * durante $dias dias de calendario, terminando al final del ultimo dia.
   *
   * @return array{0: CarbonImmutable, 1: CarbonImmutable}
   */
  public static function vigencia(string $fechaDesde, int $dias): array
  {
    $ahora = CarbonImmutable::now();
    $dia = CarbonImmutable::parse($fechaDesde)->startOfDay();
    $desde = $dia->isSameDay($ahora) ? $ahora : $dia;
    $hasta = $dia->addDays($dias - 1)->endOfDay();

    return [$desde, $hasta];
  }

  /**
   * @param  array{titulo: string, contenido: string, vigente_desde: string, dias_vigencia: int}  $datos
   * @param  UploadedFile[]  $archivos
   * @param  array{id: int, nombre: string}  $usuario
   */
  public static function crear(array $datos, array $archivos, array $usuario): Anuncio
  {
    [$desde, $hasta] = self::vigencia($datos['vigente_desde'], (int) $datos['dias_vigencia']);

    return self::conArchivos(function (array &$guardados) use ($datos, $archivos, $usuario, $desde, $hasta) {
      $anuncio = Anuncio::create([
        'titulo' => trim($datos['titulo']),
        'contenido_html' => HtmlSanitizer::sanitize($datos['contenido']),
        'vigente_desde' => $desde,
        'vigente_hasta' => $hasta,
        'activo' => true,
        'creado_por_id' => $usuario['id'],
        'creado_por_nombre' => $usuario['nombre'],
        'actualizado_por_id' => $usuario['id'],
      ]);
      self::guardarArchivos($anuncio, $archivos, $guardados);

      return $anuncio;
    });
  }

  /**
   * @param  int[]  $idsArchivosEliminar
   */
  public static function actualizar(Anuncio $anuncio, array $datos, array $archivos, array $idsArchivosEliminar, array $usuario): Anuncio
  {
    $fechaOriginal = $anuncio->vigente_desde->toDateString();
    [$desde, $hasta] = self::vigencia($datos['vigente_desde'], (int) $datos['dias_vigencia']);
    // Si no cambio la fecha de inicio se conserva la hora original de publicacion.
    if ($datos['vigente_desde'] === $fechaOriginal) {
      $desde = CarbonImmutable::instance($anuncio->vigente_desde);
    }

    $rutasEliminar = [];
    $anuncio = self::conArchivos(function (array &$guardados) use ($anuncio, $datos, $archivos, $idsArchivosEliminar, $usuario, $desde, $hasta, &$rutasEliminar) {
      $anuncio->update([
        'titulo' => trim($datos['titulo']),
        'contenido_html' => HtmlSanitizer::sanitize($datos['contenido']),
        'vigente_desde' => $desde,
        'vigente_hasta' => $hasta,
        'actualizado_por_id' => $usuario['id'],
      ]);

      $eliminar = $anuncio->archivos()->whereIn('id', $idsArchivosEliminar)->get();
      $rutasEliminar = $eliminar->pluck('ruta')->all();
      AnuncioArchivo::whereIn('id', $eliminar->pluck('id'))->delete();

      self::guardarArchivos($anuncio, $archivos, $guardados);

      return $anuncio;
    });

    // Los archivos fisicos se borran solo cuando la transaccion ya se confirmo.
    Storage::disk(self::DISCO)->delete($rutasEliminar);

    return $anuncio;
  }

  public static function ocultar(Anuncio $anuncio, int $usuarioId): void
  {
    $anuncio->update(['activo' => false, 'actualizado_por_id' => $usuarioId]);
  }

  /**
   * Vuelve a mostrar un anuncio. Si ya vencio (o se indican dias) se le da
   * una nueva vigencia que empieza hoy.
   */
  public static function mostrar(Anuncio $anuncio, ?int $dias, int $usuarioId): void
  {
    $cambios = ['activo' => true, 'actualizado_por_id' => $usuarioId];

    if ($dias !== null || $anuncio->vigente_hasta->isPast()) {
      [$desde, $hasta] = self::vigencia(now()->toDateString(), $dias ?? (int) config('anuncios.vigencia_dias_default'));
      $cambios['vigente_desde'] = $desde;
      $cambios['vigente_hasta'] = $hasta;
    }

    $anuncio->update($cambios);
  }

  /** Total de adjuntos que tendra el anuncio despues de una edicion. */
  public static function totalArchivosTrasEdicion(Anuncio $anuncio, int $nuevos, array $idsEliminar): int
  {
    $actuales = $anuncio->archivos()->count();
    $eliminados = $anuncio->archivos()->whereIn('id', $idsEliminar)->count();

    return $actuales - $eliminados + $nuevos;
  }

  /**
   * Ejecuta $fn en una transaccion. Si falla, borra los archivos que alcanzo
   * a escribir para no dejar basura en disco.
   */
  private static function conArchivos(callable $fn): Anuncio
  {
    $guardados = [];
    try {
      return DB::transaction(function () use ($fn, &$guardados) {
        return $fn($guardados);
      });
    } catch (\Throwable $e) {
      Storage::disk(self::DISCO)->delete($guardados);
      throw $e;
    }
  }

  /**
   * @param  UploadedFile[]  $archivos
   * @param  string[]  $guardados  rutas escritas (para limpieza si algo falla)
   */
  private static function guardarArchivos(Anuncio $anuncio, array $archivos, array &$guardados): void
  {
    foreach ($archivos as $archivo) {
      $extension = strtolower($archivo->getClientOriginalExtension());
      // Nombre aleatorio en disco: nunca se usa el nombre que mando el cliente.
      $ruta = $archivo->storeAs('anuncios/' . $anuncio->id, Str::uuid() . '.' . $extension, self::DISCO);
      if ($ruta === false) {
        throw new \RuntimeException('No se pudo guardar el archivo adjunto.');
      }
      $guardados[] = $ruta;

      $anuncio->archivos()->create([
        'nombre_original' => self::nombreSeguro($archivo->getClientOriginalName(), $extension),
        'ruta' => $ruta,
        'mime' => $archivo->getMimeType(),
        'tamano_bytes' => $archivo->getSize() ?: 0,
      ]);
    }
  }

  private static function nombreSeguro(string $nombre, string $extension): string
  {
    $base = pathinfo($nombre, PATHINFO_FILENAME);
    $base = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '', $base) ?? '';
    $base = Str::limit(trim($base), 180, '');

    return ($base === '' ? 'archivo' : $base) . '.' . $extension;
  }

  public static function rutaArchivo(AnuncioArchivo $archivo): string
  {
    return Storage::disk(self::DISCO)->path($archivo->ruta);
  }

  public static function existeArchivo(AnuncioArchivo $archivo): bool
  {
    return Storage::disk(self::DISCO)->exists($archivo->ruta);
  }
}
