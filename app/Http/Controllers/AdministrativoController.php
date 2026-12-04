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
      'usuario' => ['required', 'string', 'max:150'],
      'password' => ['required', 'string', 'max:255'],
    ], [
      'usuario.required' => 'Escribe tu usuario.',
      'password.required' => 'Escribe tu contraseña.',
    ]);

    // La columna `correo` guarda el nombre de usuario (en administrativos casi
    // nunca es un correo real). Las contrasenas se guardan en texto plano en el
    // sistema escolar; se comparan en tiempo constante. Hay usuarios repetidos,
    // por eso se revisan todos los candidatos.
    $usuarioLogin = strtolower(trim($datos['usuario']));
    $usuario = DB::table('usuarios')
      ->select('idusuarios', 'correo', 'password', 'nombre')
      ->whereRaw("LOWER(TRIM(COALESCE(correo, ''))) = ?", [$usuarioLogin])
      ->whereRaw("LOWER(TRIM(COALESCE(tipo, ''))) = ?", [strtolower(self::USUARIO_TIPO)])
      ->where('nivel', self::USUARIO_NIVEL)
      ->whereRaw("UPPER(TRIM(COALESCE(status, ''))) = ?", [Constants::ACTIVO_STATUS])
      ->orderBy('idusuarios')
      ->get()
      ->first(fn ($u) => hash_equals((string) $u->password, $datos['password']));

    if (!$usuario) {
      Log::warning('Intento fallido de acceso al panel administrativo', ['ip' => $request->ip()]);

      return back()->withErrors(['usuario' => 'Usuario o contraseña incorrectos, o el usuario no tiene permiso.'])
        ->onlyInput('usuario');
    }

    // Nueva sesion para evitar fijacion de sesion.
    $request->session()->regenerate();
    $request->session()->put(AdministrativoMiddleware::SESION, [
      'id' => (int) $usuario->idusuarios,
      'nombre' => trim((string) $usuario->nombre),
      'usuario' => trim((string) $usuario->correo),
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
