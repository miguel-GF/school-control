<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege el panel administrativo (/administrativo): exige su propia sesion,
 * independiente de la de alumnos/docentes, y evita que se indexe.
 */
class AdministrativoMiddleware
{
  public const SESION = 'administrativo';

  public function handle(Request $request, Closure $next): Response
  {
    if (!$request->session()->has(self::SESION)) {
      return Inertia::location(route('administrativo.login'));
    }

    return self::cabeceras($next($request));
  }

  public static function cabeceras(Response $response): Response
  {
    $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
    // DENY salvo que la respuesta ya pida otra cosa (el visor de PDF usa SAMEORIGIN).
    if (!$response->headers->has('X-Frame-Options')) {
      $response->headers->set('X-Frame-Options', 'DENY');
    }
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Referrer-Policy', 'no-referrer');
    $response->headers->set('Cache-Control', 'no-store, private');

    return $response;
  }
}
