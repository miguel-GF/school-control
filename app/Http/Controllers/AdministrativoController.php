<?php

namespace App\Http\Controllers;

use App\Constants;
use App\Http\Middleware\AdministrativoMiddleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

/**
 * Acceso al panel administrativo (/administrativo). No se enlaza desde el
 * login de alumnos/docentes. Entran usuarios de la tabla usuarios con tipo
 * Administrativo, nivel 1 y status ACTIVO.
 */
class AdministrativoController extends Controller
{
  public const USUARIO_TIPO = 'Administrativo';
  public const USUARIO_NIVEL = 1;

  public function loginView(Request $request)
  {
    if ($request->session()->has(AdministrativoMiddleware::SESION)) {
      return redirect()->route('administrativo.dashboard');
    }

    return AdministrativoMiddleware::cabeceras(
      Inertia::render('Administrativo/AdministrativoLogin')->toResponse($request)
    );
  }

  public function login(Request $request): RedirectResponse
  {
    $datos = $request->validate([
      'correo' => ['required', 'string', 'max:150'],
      'password' => ['required', 'string', 'max:255'],
    ], [
      'correo.required' => 'Escribe tu correo.',
      'password.required' => 'Escribe tu contraseña.',
    ]);

    $correo = strtolower(trim($datos['correo']));
    // Las contrasenas de usuarios se guardan en texto plano en el sistema
    // escolar; se comparan en tiempo constante. Hay correos repetidos, por eso
    // se revisan todos los candidatos.
    $usuario = DB::table('usuarios')
      ->select('idusuarios', 'correo', 'password', 'nombre')
      ->whereRaw("LOWER(TRIM(COALESCE(correo, ''))) = ?", [$correo])
      ->whereRaw("LOWER(TRIM(COALESCE(tipo, ''))) = ?", [strtolower(self::USUARIO_TIPO)])
      ->where('nivel', self::USUARIO_NIVEL)
      ->whereRaw("UPPER(TRIM(COALESCE(status, ''))) = ?", [Constants::ACTIVO_STATUS])
      ->orderBy('idusuarios')
      ->get()
      ->first(fn ($u) => hash_equals((string) $u->password, $datos['password']));

    if (!$usuario) {
      Log::warning('Intento fallido de acceso al panel administrativo', ['ip' => $request->ip()]);

      return back()->withErrors(['correo' => 'Correo o contraseña incorrectos, o el usuario no tiene permiso.'])
        ->onlyInput('correo');
    }

    // Nueva sesion para evitar fijacion de sesion.
    $request->session()->regenerate();
    $request->session()->put(AdministrativoMiddleware::SESION, [
      'id' => (int) $usuario->idusuarios,
      'nombre' => trim((string) $usuario->nombre),
      'correo' => trim((string) $usuario->correo),
    ]);

    return redirect()->route('administrativo.dashboard');
  }

  public function logout(Request $request): RedirectResponse
  {
    $request->session()->forget(AdministrativoMiddleware::SESION);
    $request->session()->regenerateToken();

    return redirect()->route('administrativo.login');
  }

  public function dashboard(Request $request)
  {
    return Inertia::render('Administrativo/DashboardAdministrativo', [
      'usuarioPanel' => $request->session()->get(AdministrativoMiddleware::SESION),
    ]);
  }
}
