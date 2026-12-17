<?php

namespace App\Http\Requests;

use App\Enums\CodigoRol;
use App\Enums\ColorPostit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos de un post-it nuevo (CU-26 paso 3). La forma se valida acá; la
 * regla de "mostrar hasta" no pasada la controla ServicioPostits.
 * El texto se muestra siempre escapado (CP-SEG: un <script> se ve como texto).
 */
class PostitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso lo controla el controlador con Gate
    }

    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'max:300'],
            'color' => ['nullable', Rule::enum(ColorPostit::class)],
            'rol_destino' => ['nullable', Rule::enum(CodigoRol::class)],
            'vence_el' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'texto.required' => 'Escribí el texto del post-it.',
            'texto.max' => 'El post-it admite hasta 300 caracteres.',
            'vence_el.date_format' => 'La fecha de "mostrar hasta" no es válida.',
        ];
    }
}
