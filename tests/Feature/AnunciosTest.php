<?php

namespace Tests\Feature;

use App\Http\Middleware\AdministrativoMiddleware;
use App\Http\Middleware\MobileApiKeyMiddleware;
use App\Models\Alumno;
use App\Models\Anuncio;
use App\Models\AnuncioArchivo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Corre contra la base local (escolarprueba): cada prueba va en una
 * transaccion que se revierte al terminar. No usar RefreshDatabase.
 */
class AnunciosTest extends TestCase
{
  use DatabaseTransactions;

  private string $panel = '/administrativo';

  protected function setUp(): void
  {
    parent::setUp();
    Storage::fake('local');
  }

  private function anuncio(array $datos = []): Anuncio
  {
    return Anuncio::create(array_merge([
      'titulo' => 'Aviso',
      'contenido_html' => '<p>Contenido</p>',
      'vigente_desde' => now()->subDay(),
      'vigente_hasta' => now()->addDays(6),
      'activo' => true,
    ], $datos));
  }

  private function comoAlumno(): void
  {
    $alumno = Alumno::query()->firstOrFail();
    Sanctum::actingAs($alumno);
    $this->withoutMiddleware(MobileApiKeyMiddleware::class);
  }

  private function comoAdmin(): array
  {
    $usuario = ['id' => 1, 'nombre' => 'Administrativo de prueba', 'usuario' => 'admin.prueba'];
    $this->withSession([AdministrativoMiddleware::SESION => $usuario]);

    return $usuario;
  }

  // ---------- App movil ----------

  public function test_la_app_solo_recibe_anuncios_vigentes_y_visibles(): void
  {
    $vigente = $this->anuncio(['titulo' => 'Vigente']);
    $this->anuncio(['titulo' => 'Oculto', 'activo' => false]);
    $this->anuncio(['titulo' => 'Vencido', 'vigente_desde' => now()->subDays(10), 'vigente_hasta' => now()->subDays(3)]);
    $this->anuncio(['titulo' => 'Programado', 'vigente_desde' => now()->addDays(2), 'vigente_hasta' => now()->addDays(8)]);

    $this->comoAlumno();
    $respuesta = $this->getJson('/api/v1/mobile/anuncios')->assertOk();

    $titulos = collect($respuesta->json('data'))->pluck('titulo');
    $this->assertContains('Vigente', $titulos);
    $this->assertNotContains('Oculto', $titulos);
    $this->assertNotContains('Vencido', $titulos);
    $this->assertNotContains('Programado', $titulos);
    $this->assertSame($vigente->id, collect($respuesta->json('data'))->firstWhere('titulo', 'Vigente')['id']);
  }

  public function test_la_app_recibe_el_html_saneado_aunque_la_tabla_tenga_codigo(): void
  {
    // Simula HTML insertado directo en la base, sin pasar por el panel.
    $this->anuncio(['titulo' => 'Inyectado', 'contenido_html' => '<p onclick="x()">Hola</p><script>alert(1)</script>']);

    $this->comoAlumno();
    $html = collect($this->getJson('/api/v1/mobile/anuncios')->json('data'))
      ->firstWhere('titulo', 'Inyectado')['contenido_html'];

    $this->assertSame('<p>Hola</p>', $html);
  }

  public function test_la_app_exige_sesion(): void
  {
    $this->withoutMiddleware(MobileApiKeyMiddleware::class);
    $this->getJson('/api/v1/mobile/anuncios')->assertUnauthorized();
  }

  public function test_los_adjuntos_se_descargan_solo_con_enlace_firmado_y_anuncio_publicado(): void
  {
    $anuncio = $this->anuncio();
    Storage::disk('local')->put('anuncios/' . $anuncio->id . '/a.pdf', '%PDF-1.4 prueba');
    $archivo = $anuncio->archivos()->create([
      'nombre_original' => 'Circular.pdf',
      'ruta' => 'anuncios/' . $anuncio->id . '/a.pdf',
      'mime' => 'application/pdf',
      'tamano_bytes' => 15,
    ]);

    $this->comoAlumno();
    $url = collect($this->getJson('/api/v1/mobile/anuncios')->json('data'))
      ->firstWhere('id', $anuncio->id)['archivos'][0]['url'];

    $this->get($url)->assertOk()->assertDownload('Circular.pdf');
    $this->get('/api/v1/mobile/anuncios/archivos/' . $archivo->id)->assertForbidden();
    // Sin firma, un id inexistente responde igual: no se pueden adivinar ids.
    $this->get('/api/v1/mobile/anuncios/archivos/999999999')->assertForbidden();

    $anuncio->update(['activo' => false]);
    $firmada = URL::temporarySignedRoute('mobile.anuncios.archivo', now()->addMinutes(5), ['archivo' => $archivo->id]);
    $this->get($firmada)->assertNotFound();
  }

  // ---------- Panel ----------

  public function test_el_panel_pide_iniciar_sesion(): void
  {
    $this->get($this->panel . '/dashboard')->assertRedirect();
    $this->get($this->panel . '/anuncios')->assertRedirect();
    $this->get($this->panel)->assertOk()
      ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
      ->assertInertia(fn ($page) => $page->component('Administrativo/AdministrativoLogin'));
  }

  public function test_la_sesion_de_alumno_no_abre_el_panel(): void
  {
    $this->withSession(['user' => (object) ['tipo' => 'alumno']]);
    $this->get($this->panel . '/anuncios')->assertRedirect();
  }

  public function test_con_sesion_muestra_el_dashboard_y_la_lista(): void
  {
    $this->comoAdmin();
    $this->get($this->panel)->assertRedirect($this->panel . '/dashboard');
    $this->get($this->panel . '/dashboard')->assertOk()
      ->assertInertia(fn ($page) => $page->component('Administrativo/DashboardAdministrativo'));
    $this->get($this->panel . '/anuncios')->assertOk()
      ->assertInertia(fn ($page) => $page->component('Anuncios/AnunciosIndex'));
  }

  public function test_solo_entran_administrativos_nivel_1_activos(): void
  {
    $base = [
      'password' => 'Secreta123', 'status' => 'ACTIVO', 'campus' => '', 'fechaacceso' => '', 'horaacceso' => '',
      'claveusuario' => 0, 'sist_registros' => '', 'sist_docentes' => '', 'sist_administrativo' => '',
    ];
    DB::table('usuarios')->insert(array_merge($base, ['correo' => 'admin.prueba', 'nombre' => 'Admin', 'tipo' => 'Administrativo', 'nivel' => 1]));
    DB::table('usuarios')->insert(array_merge($base, ['correo' => 'nivel2.prueba', 'nombre' => 'Nivel 2', 'tipo' => 'Administrativo', 'nivel' => 2]));
    DB::table('usuarios')->insert(array_merge($base, ['correo' => 'docente.prueba', 'nombre' => 'Docente', 'tipo' => 'Docente', 'nivel' => 1]));

    foreach (['nivel2.prueba', 'docente.prueba'] as $usuario) {
      $this->post($this->panel . '/login', ['usuario' => $usuario, 'password' => 'Secreta123'])
        ->assertSessionHasErrors('usuario');
    }
    $this->post($this->panel . '/login', ['usuario' => 'admin.prueba', 'password' => 'incorrecta'])
      ->assertSessionHasErrors('usuario');

    // El usuario no es un correo; se aceptan mayusculas y espacios alrededor.
    $this->post($this->panel . '/login', ['usuario' => ' Admin.Prueba ', 'password' => 'Secreta123'])
      ->assertRedirect($this->panel . '/dashboard')
      ->assertSessionHas(AdministrativoMiddleware::SESION);
  }

  public function test_crear_anuncio_sanea_html_guarda_adjuntos_y_usa_7_dias(): void
  {
    $usuario = $this->comoAdmin();

    $this->post($this->panel . '/anuncios', [
      'titulo' => 'Inscripciones',
      'contenido' => '<p><b>Abiertas</b></p><img src=x onerror=alert(1)><script>alert(1)</script>',
      'vigente_desde' => now()->toDateString(),
      'dias_vigencia' => 7,
      'archivos' => [UploadedFile::fake()->create('Convocatoria.pdf', 100, 'application/pdf')],
    ])->assertRedirect($this->panel . '/anuncios')->assertSessionHasNoErrors();

    $anuncio = Anuncio::where('titulo', 'Inscripciones')->latest('id')->firstOrFail();
    $this->assertSame('<p><b>Abiertas</b></p>', $anuncio->contenido_html);
    $this->assertSame(7, $anuncio->diasVigencia());
    $this->assertTrue($anuncio->vigente_hasta->isSameDay(now()->addDays(6)));
    $this->assertSame($usuario['id'], $anuncio->creado_por_id);
    $this->assertSame(Anuncio::ESTADO_VIGENTE, $anuncio->estado());

    $archivo = $anuncio->archivos()->firstOrFail();
    $this->assertSame('Convocatoria.pdf', $archivo->nombre_original);
    $this->assertStringNotContainsString('Convocatoria', $archivo->ruta);
    Storage::disk('local')->assertExists($archivo->ruta);
  }

  public function test_la_vigencia_va_de_1_a_30_dias(): void
  {
    $this->comoAdmin();
    $datos = ['titulo' => 'X', 'contenido' => '<p>x</p>', 'vigente_desde' => now()->toDateString()];

    $this->post($this->panel . '/anuncios', $datos + ['dias_vigencia' => 31])->assertSessionHasErrors('dias_vigencia');
    $this->post($this->panel . '/anuncios', $datos + ['dias_vigencia' => 0])->assertSessionHasErrors('dias_vigencia');
    $this->post($this->panel . '/anuncios', $datos + ['dias_vigencia' => 30])->assertSessionHasNoErrors();
  }

  public function test_rechaza_contenido_vacio_y_archivos_no_permitidos(): void
  {
    $this->comoAdmin();

    $this->post($this->panel . '/anuncios', [
      'titulo' => 'X',
      'contenido' => '<script>alert(1)</script>',
      'vigente_desde' => now()->toDateString(),
      'dias_vigencia' => 7,
      'archivos' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
    ])->assertSessionHasErrors(['contenido', 'archivos.0']);
  }

  public function test_ocultar_y_volver_a_mostrar_responden_json_sin_recargar(): void
  {
    $this->comoAdmin();
    $anuncio = $this->anuncio(['vigente_desde' => now()->subDays(10), 'vigente_hasta' => now()->subDay()]);

    $this->postJson($this->panel . "/anuncios/{$anuncio->id}/ocultar")
      ->assertOk()
      ->assertJsonPath('status', 200)
      ->assertJsonPath('anuncio.estado', Anuncio::ESTADO_OCULTO)
      ->assertJsonPath('anuncio.visible', false);
    $this->assertSame(Anuncio::ESTADO_OCULTO, $anuncio->fresh()->estado());

    $this->postJson($this->panel . "/anuncios/{$anuncio->id}/mostrar", ['dias_vigencia' => 31])
      ->assertStatus(422)
      ->assertJsonValidationErrors('dias_vigencia');

    $respuesta = $this->postJson($this->panel . "/anuncios/{$anuncio->id}/mostrar", ['dias_vigencia' => 3])
      ->assertOk()
      ->assertJsonPath('anuncio.estado', Anuncio::ESTADO_VIGENTE)
      ->assertJsonPath('anuncio.dias_vigencia', 3);
    $this->assertStringContainsString('reactivado', $respuesta->json('mensaje'));
    $anuncio->refresh();
    $this->assertSame(Anuncio::ESTADO_VIGENTE, $anuncio->estado());
    $this->assertSame(3, $anuncio->diasVigencia());
  }

  public function test_solo_acepta_pdf_e_imagenes(): void
  {
    $this->comoAdmin();
    $datos = ['titulo' => 'X', 'contenido' => '<p>x</p>', 'vigente_desde' => now()->toDateString(), 'dias_vigencia' => 7];

    $this->post($this->panel . '/anuncios', $datos + [
      'archivos' => [UploadedFile::fake()->create('Lista.docx', 10, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')],
    ])->assertSessionHasErrors('archivos.0');

    $this->post($this->panel . '/anuncios', $datos + [
      'archivos' => [
        UploadedFile::fake()->create('Circular.pdf', 10, 'application/pdf'),
        UploadedFile::fake()->image('Foto.png'),
      ],
    ])->assertSessionHasNoErrors();
  }

  public function test_el_panel_muestra_los_adjuntos_en_linea(): void
  {
    $this->comoAdmin();
    $anuncio = $this->anuncio();
    Storage::disk('local')->put('anuncios/' . $anuncio->id . '/c.pdf', '%PDF-1.4 prueba');
    Storage::disk('local')->put('anuncios/' . $anuncio->id . '/v.docx', 'viejo');
    $pdf = $anuncio->archivos()->create([
      'nombre_original' => 'Circular "nueva".pdf', 'ruta' => 'anuncios/' . $anuncio->id . '/c.pdf', 'mime' => 'application/pdf', 'tamano_bytes' => 15,
    ]);
    // Adjunto de antes del cambio (Word): sin vista previa, se descarga.
    $docx = $anuncio->archivos()->create([
      'nombre_original' => 'Viejo.docx', 'ruta' => 'anuncios/' . $anuncio->id . '/v.docx',
      'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tamano_bytes' => 5,
    ]);

    $lista = $this->get($this->panel . '/anuncios')->assertOk();
    $fila = collect($lista->viewData('page')['props']['anuncios']['data'])->firstWhere('id', $anuncio->id);
    $this->assertCount(2, $fila['archivos']);
    $this->assertTrue(collect($fila['archivos'])->firstWhere('id', $pdf->id)['vista_previa']);
    $this->assertFalse(collect($fila['archivos'])->firstWhere('id', $docx->id)['vista_previa']);

    $ver = $this->get($this->panel . "/anuncios/archivos/{$pdf->id}/ver")->assertOk()
      ->assertHeader('Content-Type', 'application/pdf')
      ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
      ->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->assertStringStartsWith('inline;', $ver->headers->get('Content-Disposition'));

    $this->get($this->panel . "/anuncios/archivos/{$docx->id}/ver")->assertOk()->assertDownload('Viejo.docx');
  }

  public function test_editar_quita_adjuntos_marcados(): void
  {
    $this->comoAdmin();
    $anuncio = $this->anuncio();
    Storage::disk('local')->put('anuncios/' . $anuncio->id . '/b.pdf', 'x');
    $archivo = $anuncio->archivos()->create([
      'nombre_original' => 'b.pdf', 'ruta' => 'anuncios/' . $anuncio->id . '/b.pdf', 'mime' => 'application/pdf', 'tamano_bytes' => 1,
    ]);

    $this->post($this->panel . "/anuncios/{$anuncio->id}", [
      'titulo' => 'Editado',
      'contenido' => '<p>Nuevo</p>',
      'vigente_desde' => $anuncio->vigente_desde->toDateString(),
      'dias_vigencia' => 10,
      'archivos_eliminar' => [$archivo->id],
    ])->assertRedirect($this->panel . '/anuncios')->assertSessionHasNoErrors();

    $this->assertSame('Editado', $anuncio->fresh()->titulo);
    $this->assertSame(10, $anuncio->fresh()->diasVigencia());
    $this->assertNull(AnuncioArchivo::find($archivo->id));
    Storage::disk('local')->assertMissing('anuncios/' . $anuncio->id . '/b.pdf');
  }
}
