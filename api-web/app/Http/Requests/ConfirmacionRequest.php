<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Confirmación de un menú (CU-04): la forma de los datos. Las reglas de
 * negocio (RN-20: no más que la receta; ingredientes de la receta) están en
 * ServicioCocina, porque necesitan la receta y el stock.
 */
class ConfirmacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso lo revisa el controlador
    }

    protected function prepareForValidation(): void
    {
        $lineas = $this->input('lineas');
        if (is_array($lineas)) {
            foreach ($lineas as &$linea) {
                if (is_array($linea) && is_string($linea['cantidad_real'] ?? null)) {
                    $linea['cantidad_real'] = str_replace(',', '.', trim($linea['cantidad_real']));
                }
            }
            $this->merge(['lineas' => $lineas]);
        }
    }

    public function rules(): array
    {
        return [
            'clave_idempotencia' => ['required', 'uuid'],
            'porciones_reales' => ['required', 'integer', 'min:1', 'max:5000'],
            'motivo' => ['nullable', 'string', 'max:255'],
            'confirmar_sin_stock' => ['sometimes', 'boolean'],
            'lineas' => ['required', 'array', 'min:1', 'max:60'],
            'lineas.*.producto_id' => ['required', 'integer', 'distinct'],
            'lineas.*.cantidad_real' => ['required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999'],
            // "Usé otro": el ingrediente de la receta que este producto reemplaza (RN-20).
            'lineas.*.reemplaza_producto_id' => ['nullable', 'integer'],
            // Opcional: guardar lo cocinado como receta nueva, con este nombre.
            'guardar_como_receta' => ['nullable', 'string', 'max:120'],
        ];
    }
}
