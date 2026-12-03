<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Anuncio extends Model
{
  public const ESTADO_VIGENTE = 'vigente';
  public const ESTADO_PROGRAMADO = 'programado';
  public const ESTADO_VENCIDO = 'vencido';
  public const ESTADO_OCULTO = 'oculto';

  protected $table = 'anuncios';

  protected $fillable = [
    'titulo',
    'contenido_html',
    'vigente_desde',
    'vigente_hasta',
    'activo',
    'creado_por_id',
    'creado_por_nombre',
    'actualizado_por_id',
  ];

  protected function casts(): array
  {
    return [
      'vigente_desde' => 'datetime',
      'vigente_hasta' => 'datetime',
      'activo' => 'boolean',
    ];
  }

  public function archivos(): HasMany
  {
    return $this->hasMany(AnuncioArchivo::class)->orderBy('id');
  }

  /** Anuncios que los alumnos ven ahora mismo. */
  public function scopePublicados(Builder $query): Builder
  {
    $ahora = now();

    return $query->where('activo', true)
      ->where('vigente_desde', '<=', $ahora)
      ->where('vigente_hasta', '>=', $ahora);
  }

  public function estado(): string
  {
    $ahora = now();

    return match (true) {
      !$this->activo => self::ESTADO_OCULTO,
      $this->vigente_hasta->lt($ahora) => self::ESTADO_VENCIDO,
      $this->vigente_desde->gt($ahora) => self::ESTADO_PROGRAMADO,
      default => self::ESTADO_VIGENTE,
    };
  }

  /** Dias de calendario que cubre la vigencia (inclusive). */
  public function diasVigencia(): int
  {
    return (int) $this->vigente_desde->copy()->startOfDay()
      ->diffInDays($this->vigente_hasta->copy()->startOfDay()) + 1;
  }
}
