<?php

namespace App\Http\Requests;

use App\Models\Anuncio;
use App\Services\Anuncios\AnuncioService;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AnuncioGuardarRequest extends FormRequest
{
  public function authorize(): bool
  {
    // El acceso al panel lo valida el middleware administrativo.
    return true;
  }

  public function rules(): array
  {
    $creando = !$this->route('anuncio');
    $maxDias = (int) config('anuncios.vigencia_dias_max');

    return [
      'titulo' => ['required', 'string', 'max:150'],
      'contenido' => ['required', 'string', 'max:200000'],
      'vigente_desde' => array_filter([
        'required', 'date_format:Y-m-d',
        $creando ? 'after_or_equal:today' : null,
      ]),
      'dias_vigencia' => ['required', 'integer', 'min:1', 'max:' . $maxDias],
      'archivos' => ['nullable', 'array', 'max:' . config('anuncios.archivos_max')],
      'archivos.*' => [
        'file',
        // extensions revisa el nombre; mimes revisa el contenido real del archivo.
        'extensions:' . implode(',', config('anuncios.archivo_extensiones')),
        'mimes:' . implode(',', config('anuncios.archivo_extensiones')),
        'max:' . config('anuncios.archivo_max_kb'),
      ],
      'archivos_eliminar' => ['nullable', 'array'],
      'archivos_eliminar.*' => ['integer'],
    ];
  }

  public function after(): array
  {
    return [
      function (Validator $validator) {
        if ($validator->errors()->has('contenido')) {
          return;
        }
        if (HtmlSanitizer::textoPlano(HtmlSanitizer::sanitize($this->input('contenido'))) === '') {
          $validator->errors()->add('contenido', 'Escribe el contenido del anuncio.');
        }

        /** @var Anuncio|null $anuncio */
        $anuncio = $this->route('anuncio');
        if ($anuncio) {
          $total = AnuncioService::totalArchivosTrasEdicion(
            $anuncio,
            count($this->file('archivos', [])),
            $this->input('archivos_eliminar', [])
          );
          if ($total > config('anuncios.archivos_max')) {
            $validator->errors()->add('archivos', 'Un anuncio puede tener como máximo ' . config('anuncios.archivos_max') . ' archivos.');
          }
        }
      },
    ];
  }

  public function attributes(): array
  {
    return [
      'titulo' => 'título',
      'contenido' => 'contenido',
      'vigente_desde' => 'fecha de inicio',
      'dias_vigencia' => 'días de vigencia',
      'archivos' => 'archivos',
      'archivos.*' => 'archivo',
    ];
  }

  public function messages(): array
  {
    return [
      'titulo.required' => 'Escribe el título del anuncio.',
      'titulo.max' => 'El título puede tener como máximo 150 caracteres.',
      'contenido.required' => 'Escribe el contenido del anuncio.',
      'contenido.max' => 'El contenido es demasiado largo.',
      'vigente_desde.required' => 'Indica la fecha de inicio.',
      'vigente_desde.date_format' => 'La fecha de inicio no es válida.',
      'dias_vigencia.required' => 'Indica los días de vigencia.',
      'dias_vigencia.integer' => 'Los días de vigencia deben ser un número entero.',
      'archivos.max' => 'Un anuncio puede tener como máximo ' . config('anuncios.archivos_max') . ' archivos.',
      'archivos.*.file' => 'No se pudo subir uno de los archivos.',
      'vigente_desde.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
      'dias_vigencia.min' => 'La vigencia debe ser de al menos 1 día.',
      'dias_vigencia.max' => 'La vigencia no puede ser mayor a ' . config('anuncios.vigencia_dias_max') . ' días.',
      'archivos.*.mimes' => 'El contenido de uno de los archivos no coincide con un tipo permitido.',
      'archivos.*.extensions' => 'Tipo de archivo no permitido. Usa: ' . implode(', ', config('anuncios.archivo_extensiones')) . '.',
      'archivos.*.max' => 'Cada archivo puede pesar como máximo ' . (int) (config('anuncios.archivo_max_kb') / 1024) . ' MB.',
    ];
  }
}
