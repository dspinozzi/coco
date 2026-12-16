<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Quitar menús (CU-02 FA3 y FA5). Para la vista previa alcanza con el menú
 * y el alcance; para quitar, además, la cantidad que escribió la persona.
 */
class CancelacionRequest extends FormRequest
{
    public const ALCANCES = ['solo_este', 'toda_la_carga', 'receta_y_turno_futuros'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'menu_id' => ['required', 'integer'],
            'alcance' => ['required', Rule::in(self::ALCANCES)],
            'cantidad_confirmada' => [$this->routeIs('*.vista-previa') ? 'nullable' : 'required', 'integer', 'min:1'],
        ];
    }
}
