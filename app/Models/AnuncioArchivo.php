<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnuncioArchivo extends Model
{
  protected $table = 'anuncio_archivos';

  protected $fillable = [
    'anuncio_id',
    'nombre_original',
    'ruta',
    'mime',
    'tamano_bytes',
  ];

  protected $hidden = ['ruta'];

  public function anuncio(): BelongsTo
  {
    return $this->belongsTo(Anuncio::class);
  }
}
