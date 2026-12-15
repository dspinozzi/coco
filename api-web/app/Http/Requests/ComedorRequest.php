<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos de un comedor: alta (CU-12) y configuración (CU-17).
 *
 * En el alta (POST) los datos básicos son obligatorios; al modificar
 * (PATCH/PUT) se puede mandar solo lo que cambia ("sometimes").
 */
class ComedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso (solo ADMIN al modificar) lo revisa el controlador
    }

    public function rules(): array
    {
        $obligatorio = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'nombre' => [$obligatorio, 'string', 'max:120'],
            'direccion' => [$obligatorio, 'string', 'max:150'],
            'localidad' => [$obligatorio, 'string', 'max:80'],
            'provincia' => [$obligatorio, 'string', 'max:60'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'alerta_vencimiento' => ['sometimes', 'boolean'],
            'dias_aviso_vencimiento' => ['sometimes', 'integer', 'between:1,30'],
            'alerta_menu_sin_confirmar' => ['sometimes', 'boolean'],
            'hora_avisos' => ['sometimes', 'date_format:H:i'],
        ];
    }
}
