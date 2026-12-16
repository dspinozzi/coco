<?php

namespace App\Http\Requests;

use App\Servicios\ServicioProgramacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * El formulario único de programación (CU-02, RN-12): receta, turno,
 * porciones, rango de fechas y días de la semana tildados. Lo usan tanto la
 * simulación (vista previa) como el guardado.
 */
class ProgramacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso lo revisa el controlador
    }

    protected function prepareForValidation(): void
    {
        // Un solo día: si "hasta" viene vacío, es igual a "desde".
        if (! $this->filled('fecha_hasta') && $this->filled('fecha_desde')) {
            $this->merge(['fecha_hasta' => $this->input('fecha_desde')]);
        }
    }

    public function rules(): array
    {
        return [
            'receta_id' => ['required', 'integer'],
            'turno_id' => ['required', 'integer'],
            'porciones_estimadas' => ['required', 'integer', 'min:1', 'max:5000'],
            'fecha_desde' => ['required', 'date_format:Y-m-d'],
            'fecha_hasta' => ['required', 'date_format:Y-m-d'],
            'dias_semana' => ['required', 'array', 'min:1'],
            'dias_semana.*' => ['distinct', Rule::in(ServicioProgramacion::DIAS)],
            'si_hay_choque' => ['nullable', Rule::in(['reemplazar', 'saltear'])],
        ];
    }

    public function messages(): array
    {
        return ['dias_semana.required' => 'Tildá al menos un día de la semana.'];
    }
}
