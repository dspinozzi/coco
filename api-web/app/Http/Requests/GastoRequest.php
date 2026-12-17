<?php

namespace App\Http\Requests;

use App\Enums\TipoGasto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cargar o corregir un gasto o una donación en dinero (CU-27). Lo usan la
 * API y la web. Acá se controla la forma (tipos y largos); las reglas de
 * negocio (categoría del comedor, fecha no futura, mes cerrado, monto > 0)
 * están en ServicioGastos.
 *
 * El monto llega como texto: la API manda "18500.50" y la web acepta
 * "18.500,50" (lo interpreta App\Soporte\Dinero).
 */
class GastoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $alta = $this->isMethod('post');

        return [
            'tipo' => [$alta ? 'required' : 'prohibited', Rule::enum(TipoGasto::class)],
            'categoria_id' => ['nullable', 'integer'],
            'fecha' => [$alta ? 'required' : 'sometimes', 'date_format:Y-m-d'],
            'monto' => [$alta ? 'required' : 'sometimes', 'string', 'max:20'],
            'donante' => ['nullable', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:150'],
            // SEG-13: solo imágenes JPG, PNG o WebP de hasta 5 MB.
            'foto_comprobante' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto_comprobante.image' => 'La foto tiene que ser una imagen JPG, PNG o WebP.',
            'foto_comprobante.mimes' => 'La foto tiene que ser una imagen JPG, PNG o WebP.',
            'foto_comprobante.max' => 'La foto puede pesar hasta 5 MB.',
        ];
    }

    /** Los datos sin la foto (la foto va aparte, como archivo). */
    public function datos(): array
    {
        return collect($this->validated())->except('foto_comprobante')->all();
    }
}
