<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AdministrativoMiddleware;
use App\Http\Requests\AnuncioGuardarRequest;
use App\Models\Anuncio;
use App\Models\AnuncioArchivo;
use App\Services\Anuncios\AnuncioService;
use App\Support\HtmlSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
      ->withCount('archivos')
      ->orderByDesc('created_at')
      ->orderByDesc('id')
      ->paginate(15)
      ->through(fn (Anuncio $anuncio) => [
        'id' => $anuncio->id,
        'titulo' => $anuncio->titulo,
        'resumen' => mb_strimwidth(HtmlSanitizer::textoPlano($anuncio->contenido_html), 0, 160, '…'),
        'estado' => $anuncio->estado(),
        'visible' => $anuncio->activo,
        'vigente_desde' => $anuncio->vigente_desde->toIso8601String(),
        'vigente_hasta' => $anuncio->vigente_hasta->toIso8601String(),
        'dias_vigencia' => $anuncio->diasVigencia(),
        'archivos_count' => $anuncio->archivos_count,
        'creado_por_nombre' => $anuncio->creado_por_nombre,
        'creado' => $anuncio->created_at?->toIso8601String(),
      ]);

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
        'archivos' => $anuncio->archivos->map(fn (AnuncioArchivo $archivo) => [
          'id' => $archivo->id,
          'nombre' => $archivo->nombre_original,
          'tamano_bytes' => (int) $archivo->tamano_bytes,
          'url' => route('administrativo.anuncios.archivo', $archivo),
        ])->values(),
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

  public function ocultar(Request $request, Anuncio $anuncio): RedirectResponse
  {
    AnuncioService::ocultar($anuncio, $this->usuario($request)['id']);

    return back()->with('mensaje', 'El anuncio ya no se muestra en la app.');
  }

  public function mostrar(Request $request, Anuncio $anuncio): RedirectResponse
  {
    $datos = $request->validate([
      'dias_vigencia' => ['nullable', 'integer', 'min:1', 'max:' . config('anuncios.vigencia_dias_max')],
    ], [
      'dias_vigencia.min' => 'La vigencia debe ser de al menos 1 día.',
      'dias_vigencia.max' => 'La vigencia no puede ser mayor a ' . config('anuncios.vigencia_dias_max') . ' días.',
    ]);

    $dias = isset($datos['dias_vigencia']) ? (int) $datos['dias_vigencia'] : null;
    AnuncioService::mostrar($anuncio, $dias, $this->usuario($request)['id']);

    return back()->with('mensaje', 'El anuncio se muestra de nuevo en la app.');
  }

  public function descargarArchivo(AnuncioArchivo $archivo): Response
  {
    abort_unless(AnuncioService::existeArchivo($archivo), 404);

    return AdministrativoMiddleware::cabeceras(
      response()->download(AnuncioService::rutaArchivo($archivo), $archivo->nombre_original)
    );
  }

  /** @return array{id: int, nombre: string, correo: string} */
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
