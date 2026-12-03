<?php

namespace App\Http\Controllers;

use App\Models\Anuncio;
use App\Models\AnuncioArchivo;
use App\Services\Anuncios\AnuncioService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class MobileAnuncioController extends Controller
{
  /** Anuncios vigentes y visibles para el alumno autenticado. */
  public function index(): JsonResponse
  {
    try {
      $minutos = (int) config('anuncios.enlace_archivo_minutos');
      $expira = now()->addMinutes($minutos);

      $anuncios = Anuncio::publicados()
        ->with('archivos')
        ->orderByDesc('vigente_desde')
        ->orderByDesc('id')
        ->limit(100)
        ->get()
        ->map(fn (Anuncio $anuncio) => [
          'id' => $anuncio->id,
          'titulo' => $anuncio->titulo,
          // Se vuelve a sanear al entregar: protege aunque alguien haya
          // escrito HTML directo en la tabla.
          'contenido_html' => HtmlSanitizer::sanitize($anuncio->contenido_html),
          'vigente_desde' => $anuncio->vigente_desde->toIso8601String(),
          'vigente_hasta' => $anuncio->vigente_hasta->toIso8601String(),
          'archivos' => $anuncio->archivos->map(fn (AnuncioArchivo $archivo) => [
            'id' => $archivo->id,
            'nombre' => $archivo->nombre_original,
            'mime' => $archivo->mime,
            'tamano_bytes' => (int) $archivo->tamano_bytes,
            // Enlace temporal firmado: el navegador del telefono no envia el
            // token Sanctum, asi que la firma es la que autoriza la descarga.
            'url' => URL::temporarySignedRoute('mobile.anuncios.archivo', $expira, ['archivo' => $archivo->id]),
          ])->values(),
        ])
        ->values();

      return response()->json(['data' => $anuncios]);
    } catch (\Throwable $exception) {
      Log::error('Error en anuncios móviles: ' . $exception->getMessage());

      return response()->json(['message' => 'No se pudieron obtener los anuncios.'], 500);
    }
  }

  public function descargarArchivo(int $archivo): Response
  {
    // Sin route model binding a proposito: primero valida la firma el
    // middleware y solo despues se busca el archivo, asi una URL sin firma
    // no revela que ids existen.
    $archivo = AnuncioArchivo::find($archivo);
    // Solo se descargan adjuntos de anuncios que siguen publicados.
    $publicado = $archivo && Anuncio::publicados()->whereKey($archivo->anuncio_id)->exists();
    abort_unless($publicado && AnuncioService::existeArchivo($archivo), 404);

    $response = response()->download(AnuncioService::rutaArchivo($archivo), $archivo->nombre_original);
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Cache-Control', 'private, no-store');

    return $response;
  }
}
