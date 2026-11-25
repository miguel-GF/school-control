<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Credenciales de acceso del docente y ajustes para el nuevo flujo
   * identificado por correo institucional.
   */
  public function up(): void
  {
    Schema::table('curriculum_docentes', function (Blueprint $table) {
      if (!Schema::hasColumn('curriculum_docentes', 'password_hash')) {
        $table->string('password_hash', 255)->nullable()->after('correo_institucional');
      }
      if (!Schema::hasColumn('curriculum_docentes', 'access_token_hash')) {
        $table->string('access_token_hash', 64)->nullable()->after('password_hash');
      }
      if (!Schema::hasColumn('curriculum_docentes', 'access_token_expira')) {
        $table->timestamp('access_token_expira')->nullable()->after('access_token_hash');
      }
    });

    // El celular deja de ser identificador y pasa a ser dato opcional.
    Schema::table('curriculum_docentes', function (Blueprint $table) {
      $table->string('numero_celular', 20)->nullable()->change();
    });

    // Indice para buscar por correo. No es unico para no romper duplicados
    // historicos; la unicidad se valida en la aplicacion.
    Schema::table('curriculum_docentes', function (Blueprint $table) {
      $table->index('correo_institucional', 'idx_curriculum_correo_institucional');
    });
  }

  public function down(): void
  {
    Schema::table('curriculum_docentes', function (Blueprint $table) {
      $table->dropIndex('idx_curriculum_correo_institucional');
      $table->dropColumn(['password_hash', 'access_token_hash', 'access_token_expira']);
    });
  }
};
