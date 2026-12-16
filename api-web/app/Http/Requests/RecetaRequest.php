<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Datos de una receta (CU-01): forma de los datos. Las reglas que miran la
 * base (nombre repetido, productos del comedor) están en ServicioRecetas.
 *
 * Las cantidades llegan como texto; si alguien escribe "2,5" se convierte a
 * "2.5" antes de validar, igual que en ProductoRequest.
 */
class RecetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso lo revisa el controlador
    }

    protected function prepareForValidation(): void
    {
        $ingredientes = $this->input('ingredientes');
        if (is_array($ingredientes)) {
            // La web puede mandar filas totalmente vacías: se descartan. Si se
            // escribió algo pero no se eligió un producto de la lista, la fila
            // queda y la validación pide elegirlo.
            $ingredientes = array_values(array_filter($ingredientes, fn ($i) => is_array($i)
                && (($i['producto_id'] ?? '') !== '' || trim($i['etiqueta'] ?? '') !== '' || trim($i['cantidad'] ?? '') !== '')));
            foreach ($ingredientes as &$i) {
                if (is_string($i['cantidad'] ?? null)) {
                    $i['cantidad'] = str_replace(',', '.', trim($i['cantidad']));
                }
            }
            $this->merge(['ingredientes' => $ingredientes]);
        }
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'porciones_base' => ['required', 'integer', 'min:1', 'max:5000'],
            'ingredientes' => ['required', 'array', 'min:1', 'max:60'],
            'ingredientes.*.producto_id' => ['required', 'integer'],
            'ingredientes.*.cantidad' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'ingredientes.*.producto_id.required' => 'Elegí el producto de la lista.',
            'ingredientes.*.cantidad.required' => 'Escribí la cantidad.',
            'ingredientes.*.cantidad.gt' => 'La cantidad tiene que ser mayor que cero.',
        ];
    }
}
