<?php

namespace App\Http\Requests;

use App\Constants;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DocenteCorreoCVRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  public function rules(): array
  {
    return [
      'correo' => 'required|email|max:150',
    ];
  }

  public function messages()
  {
    return [
      'correo.required' => 'El correo institucional es obligatorio.',
      'correo.email' => 'El correo institucional no tiene un formato válido.',
    ];
  }

  protected function failedValidation(Validator $validator)
  {
    throw new HttpResponseException(response([
      'mensaje' => $validator->errors()->first(),
      'status' => Constants::ERROR_DATOS_INVALIDOS,
    ]));
  }
}
