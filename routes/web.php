<?php

use App\Http\Controllers\AdministrativoController;
use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\AnuncioAdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocenteController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;

// login
Route::get('/login', [ViewController::class, 'loginView'])->middleware('login')->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

// ->middleware('auth')
Route::prefix('docente')->middleware('docente')->group(function () {
  Route::get('dashboard', [ViewController::class, 'docenteDashboardView'])->name('docente.dashboard');
  Route::get('cargasAcademicas', [DocenteController::class, 'docenteCargasAcademicasView'])->name('docente.cargas.academicas');
  Route::get('asistenciasCargasAcademicas', [DocenteController::class, 'docenteAsistenciasCargasAcademicasView'])->name('docente.asistencias.cargas.academicas');
  Route::get('reporteAsistencias', [DocenteController::class, 'reporteAsistenciasView'])->name('docente.reporte.asistencias');
  Route::get('pasarAsistencias/{idCargaAcademica}/{fecha}', [DocenteController::class, 'docentePasarAsistenciasCargasAcademicasView'])->name('docente.pasar.asistencias');
  Route::post('pasarAsistencias', [DocenteController::class, 'pasarAsistencias']);
  Route::post('actualizarAsistencias', [DocenteController::class, 'actualizarAsistencias']);
  Route::get('capturarCalificaciones/{idCargaAcademica}', [DocenteController::class, 'docenteCapturarCalificacionesView'])->name('docente.capturar.calificaciones');
  Route::post('guardarCalificaciones', [DocenteController::class, 'guardarCalificaciones']);
});

Route::prefix('alumno')->middleware('alumno')->group(function () {
  Route::get('dashboard', [ViewController::class, 'alumnoDashboardView'])->name('alumno.dashboard');
  Route::get('calificaciones', [AlumnoController::class, 'alumnoCalificacionesView'])->name('alumno.calificaciones');
});

// Panel administrativo: login propio en /administrativo (no se enlaza desde el
// login de alumnos/docentes). Por ahora solo administra los anuncios de la app.
Route::prefix('administrativo')->name('administrativo.')->group(function () {
  Route::get('/', [AdministrativoController::class, 'loginView'])->name('login');
  Route::post('login', [AdministrativoController::class, 'login'])->middleware('throttle:5,1')->name('login.post');

  Route::middleware('administrativo')->group(function () {
    Route::post('logout', [AdministrativoController::class, 'logout'])->name('logout');
    Route::get('dashboard', [AdministrativoController::class, 'dashboard'])->name('dashboard');

    Route::prefix('anuncios')->name('anuncios.')->group(function () {
      Route::get('/', [AnuncioAdminController::class, 'index'])->name('index');
      Route::get('nuevo', [AnuncioAdminController::class, 'create'])->name('create');
      Route::post('/', [AnuncioAdminController::class, 'store'])->middleware('throttle:30,1')->name('store');
      Route::get('{anuncio}/editar', [AnuncioAdminController::class, 'edit'])->whereNumber('anuncio')->name('edit');
      // POST (no PUT) porque el formulario envia archivos como multipart.
      Route::post('{anuncio}', [AnuncioAdminController::class, 'update'])->whereNumber('anuncio')->middleware('throttle:30,1')->name('update');
      Route::post('{anuncio}/ocultar', [AnuncioAdminController::class, 'ocultar'])->whereNumber('anuncio')->name('ocultar');
      Route::post('{anuncio}/mostrar', [AnuncioAdminController::class, 'mostrar'])->whereNumber('anuncio')->name('mostrar');
      Route::get('archivos/{archivo}', [AnuncioAdminController::class, 'descargarArchivo'])->whereNumber('archivo')->name('archivo');
      Route::get('archivos/{archivo}/ver', [AnuncioAdminController::class, 'verArchivo'])->whereNumber('archivo')->name('archivo.ver');
    });
  });
});

// Ruta de fallback para redireccionar a la página de inicio de sesión
Route::get('/docentes/restore/curriculum/archivos/{token}', [DocenteController::class, 'recuperarCurriculumsBlobs']);
Route::get('/{any}', [ViewController::class, 'loginView'])->where('any', '.*')->middleware('login');