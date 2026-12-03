<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('anuncios', function (Blueprint $table) {
      $table->id();
      $table->string('titulo', 150);
      // HTML ya saneado en el servidor (ver App\Support\HtmlSanitizer).
      $table->longText('contenido_html');
      $table->dateTime('vigente_desde');
      $table->dateTime('vigente_hasta');
      // false = oculto manualmente aunque siga en su vigencia.
      $table->boolean('activo')->default(true);
      // Referencias a usuarios.idusuarios (sin FK: tabla heredada sin InnoDB garantizado).
      $table->unsignedInteger('creado_por_id')->nullable();
      $table->string('creado_por_nombre', 150)->nullable();
      $table->unsignedInteger('actualizado_por_id')->nullable();
      $table->timestamps();

      $table->index(['activo', 'vigente_desde', 'vigente_hasta']);
    });

    Schema::create('anuncio_archivos', function (Blueprint $table) {
      $table->id();
      $table->foreignId('anuncio_id')->constrained('anuncios')->cascadeOnDelete();
      $table->string('nombre_original', 255);
      $table->string('ruta', 255);
      $table->string('mime', 150)->nullable();
      $table->unsignedBigInteger('tamano_bytes')->default(0);
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('anuncio_archivos');
    Schema::dropIfExists('anuncios');
  }
};
