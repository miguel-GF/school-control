<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdministrativoMiddleware;
use App\Http\Requests\AnuncioGuardarRequest;
use App\Models\Anuncio;
use App\Models\AnuncioArchivo;
use App\Services\Anuncios\AnuncioService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anuncios de la app movil dentro del panel administrativo (/administrativo).
 * El acceso lo controla AdministrativoMiddleware.
 */
class AnuncioAdminController extends Controller
{
  public function index(Request $request)
  {
    $anuncios = Anuncio::query()
      ->with('archivos')
      ->withCount('archivos')
      ->orderByDesc('created_at')
      ->orderByDesc('id')
      ->paginate(15)
      ->through(fn (Anuncio $anuncio) => $this->fila($anuncio));

    return Inertia::render('Anuncios/AnunciosIndex', [
      'anuncios' => $anuncios,
      'usuarioPanel' => $this->usuario($request),
      'config' => $this->configFormulario(),
    ]);
  }

  public function create(Request $request)
  {
    return Inertia::render('Anuncios/AnuncioForm', [
      'anuncio' => null,
      'usuarioPanel' => $this->usuario($request),
      'config' => $this->configFormulario(),
    ]);
  }

  public function store(AnuncioGuardarRequest $request): RedirectResponse
  {
    $usuario = $this->usuario($request);
    AnuncioService::crear($request->validated(), $request->file('archivos', []), $usuario);

    return redirect()->route('administrativo.anuncios.index')->with('mensaje', 'Anuncio publicado.');
  }

  public function edit(Request $request, Anuncio $anuncio)
  {
    $anuncio->load('archivos');

    return Inertia::render('Anuncios/AnuncioForm', [
      'anuncio' => [
        'id' => $anuncio->id,
        'titulo' => $anuncio->titulo,
        'contenido_html' => HtmlSanitizer::sanitize($anuncio->contenido_html),
        'vigente_desde' => $anuncio->vigente_desde->toDateString(),
        'dias_vigencia' => min($anuncio->diasVigencia(), (int) config('anuncios.vigencia_dias_max')),
        'estado' => $anuncio->estado(),
        'archivos' => $this->archivos($anuncio),
      ],
      'usuarioPanel' => $this->usuario($request),
      'config' => $this->configFormulario(),
    ]);
  }

  public function update(AnuncioGuardarRequest $request, Anuncio $anuncio): RedirectResponse
  {
    $usuario = $this->usuario($request);
    AnuncioService::actualizar(
      $anuncio,
      $request->validated(),
      $request->file('archivos', []),
      array_map('intval', $request->input('archivos_eliminar', [])),
      $usuario
    );

    return redirect()->route('administrativo.anuncios.index')->with('mensaje', 'Anuncio actualizado.');
  }

  /** Se llama con axios desde la lista: responde JSON y la pagina no se recarga. */
  public function ocultar(Request $request, Anuncio $anuncio): JsonResponse
  {
    AnuncioService::ocultar($anuncio, $this->usuario($request)['id']);

    return response()->json([
      'status' => 200,
      'mensaje' => 'Anuncio apagado: los alumnos ya no lo ven en la app.',
      'anuncio' => $this->fila($anuncio->load('archivos')->loadCount('archivos')),
    ]);
  }

  /** Se llama con axios desde la lista: responde JSON y la pagina no se recarga. */
  public function mostrar(Request $request, Anuncio $anuncio): JsonResponse
  {
    $datos = $request->validate([
      'dias_vigencia' => ['nullable', 'integer', 'min:1', 'max:' . config('anuncios.vigencia_dias_max')],
    ], [
      'dias_vigencia.integer' => 'La vigencia debe ser un número de días.',
      'dias_vigencia.min' => 'La vigencia debe ser de al menos 1 día.',
      'dias_vigencia.max' => 'La vigencia no puede ser mayor a ' . config('anuncios.vigencia_dias_max') . ' días.',
    ]);

    $dias = isset($datos['dias_vigencia']) ? (int) $datos['dias_vigencia'] : null;
    AnuncioService::mostrar($anuncio, $dias, $this->usuario($request)['id']);
    $anuncio->refresh()->load('archivos')->loadCount('archivos');

    $mensaje = $anuncio->estado() === Anuncio::ESTADO_PROGRAMADO
      ? 'Anuncio reactivado: los alumnos lo verán a partir del ' . $anuncio->vigente_desde->format('d/m/Y') . '.'
      : 'Anuncio reactivado: los alumnos lo ven en la app hasta el ' . $anuncio->vigente_hasta->format('d/m/Y') . '.';

    return response()->json([
      'status' => 200,
      'mensaje' => $mensaje,
      'anuncio' => $this->fila($anuncio),
    ]);
  }

  /**
   * Muestra el adjunto en linea (visor del panel). Solo PDF e imagenes, cuyo
   * contenido real se valido al subirlos; lo demas se descarga.
   */
  public function verArchivo(AnuncioArchivo $archivo): Response
  {
    abort_unless(AnuncioService::existeArchivo($archivo), 404);
    if (!self::tieneVistaPrevia($archivo)) {
      return $this->descargarArchivo($archivo);
    }

    $response = response()->file(AnuncioService::rutaArchivo($archivo), [
      'Content-Type' => strtolower($archivo->mime),
    ]);
    // Symfony arma el encabezado con el nombre escapado (y uno ASCII de respaldo).
    $respaldo = preg_replace('/[^A-Za-z0-9._-]/', '_', Str::ascii($archivo->nombre_original)) ?: 'archivo';
    $response->setContentDisposition('inline', $archivo->nombre_original, $respaldo);
    // El visor del panel lo incrusta en un iframe de la misma pagina.
    $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

    return AdministrativoMiddleware::cabeceras($response);
  }

  public function descargarArchivo(AnuncioArchivo $archivo): Response
  {
    abort_unless(AnuncioService::existeArchivo($archivo), 404);

    return AdministrativoMiddleware::cabeceras(
      response()->download(AnuncioService::rutaArchivo($archivo), $archivo->nombre_original)
    );
  }

  /** Datos de un anuncio para la lista del panel. */
  private function fila(Anuncio $anuncio): array
  {
    return [
      'id' => $anuncio->id,
      'titulo' => $anuncio->titulo,
      'resumen' => mb_strimwidth(HtmlSanitizer::textoPlano($anuncio->contenido_html), 0, 160, '…'),
      'estado' => $anuncio->estado(),
      'visible' => $anuncio->activo,
      'vigente_desde' => $anuncio->vigente_desde->toIso8601String(),
      'vigente_hasta' => $anuncio->vigente_hasta->toIso8601String(),
      'dias_vigencia' => $anuncio->diasVigencia(),
      'archivos_count' => (int) $anuncio->archivos_count,
      'creado_por_nombre' => $anuncio->creado_por_nombre,
      'creado' => $anuncio->created_at?->toIso8601String(),
      'archivos' => $anuncio->relationLoaded('archivos') ? $this->archivos($anuncio) : [],
    ];
  }

  /** Adjuntos con enlaces para verlos en el panel y descargarlos. */
  private function archivos(Anuncio $anuncio): array
  {
    return $anuncio->archivos->map(fn (AnuncioArchivo $archivo) => [
      'id' => $archivo->id,
      'nombre' => $archivo->nombre_original,
      'mime' => $archivo->mime,
      'tamano_bytes' => (int) $archivo->tamano_bytes,
      'vista_previa' => self::tieneVistaPrevia($archivo),
      'url_ver' => route('administrativo.anuncios.archivo.ver', $archivo),
      'url' => route('administrativo.anuncios.archivo', $archivo),
    ])->values()->all();
  }

  private static function tieneVistaPrevia(AnuncioArchivo $archivo): bool
  {
    return in_array(strtolower((string) $archivo->mime), config('anuncios.mimes_vista_previa'), true);
  }

  /** @return array{id: int, nombre: string, usuario: string} */
  private function usuario(Request $request): array
  {
    return $request->session()->get(AdministrativoMiddleware::SESION);
  }

  private function configFormulario(): array
  {
    return [
      'dias_default' => (int) config('anuncios.vigencia_dias_default'),
      'dias_max' => (int) config('anuncios.vigencia_dias_max'),
      'archivos_max' => (int) config('anuncios.archivos_max'),
      'archivo_max_kb' => (int) config('anuncios.archivo_max_kb'),
      'extensiones' => config('anuncios.archivo_extensiones'),
    ];
  }
}
