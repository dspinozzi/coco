<?php

namespace App\Http\Requests;

use App\Enums\Modalidad;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Turnos de comida del comedor (CU-17): desayuno, almuerzo, retiro de vianda…
 * El nombre no se puede repetir dentro del mismo comedor.
 */
class TurnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $comedor = $this->route('comedor');
        $turno = $this->route('turno');

        return [
            'nombre' => [
                $this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:50',
                Rule::unique('turnos', 'nombre')->where('comedor_id', $comedor->id)->ignore($turno?->id),
            ],
            'hora' => ['nullable', 'date_format:H:i'],
            'modalidad' => ['sometimes', Rule::enum(Modalidad::class)],
            'orden' => ['sometimes', 'integer', 'between:0,255'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
