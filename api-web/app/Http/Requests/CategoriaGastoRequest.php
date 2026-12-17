<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Agregar, renombrar o desactivar una categoría de gasto (CU-28). */
class CategoriaGastoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:50'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
