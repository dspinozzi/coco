<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos de un producto: alta (CU-18) y modificación (CU-18 FA1).
 *
 * Las cantidades llegan como texto con punto decimal ("7.200"). Si alguien
 * escribe con coma ("7,2", como se usa en Argentina) se convierte antes de
 * validar. Se aceptan hasta 3 decimales: gramos en un producto en kg.
 */
class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso lo revisa el controlador
    }

    protected function prepareForValidation(): void
    {
        foreach (['stock_minimo', 'stock_inicial'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => str_replace(',', '.', trim($this->input($campo)))]);
            }
        }
        if ($this->input('codigo_barras') === '') {
            $this->merge(['codigo_barras' => null]);
        }
    }

    public function rules(): array
    {
        $alta = $this->isMethod('post');
        $obligatorio = $alta ? 'required' : 'sometimes';

        return [
            'nombre' => [$obligatorio, 'string', 'max:120'],
            // Marca y código son del primer código de barras (solo en el alta):
            // el producto es genérico. Después se agregan con "asociar código".
            'marca' => $alta ? ['nullable', 'string', 'max:80'] : ['prohibited'],
            'descripcion' => $alta ? ['nullable', 'string', 'max:150'] : ['prohibited'],
            'categoria_id' => [$obligatorio, 'integer', Rule::exists('categorias_producto', 'id')],
            'unidad_medida_id' => [$obligatorio, 'integer', Rule::exists('unidades_medida', 'id')],
            // Códigos EAN-8, UPC-A, EAN-13 o ITF-14: solo números, de 8 a 14.
            'codigo_barras' => $alta ? ['nullable', 'regex:/^[0-9]{8,14}$/'] : ['prohibited'],
            'stock_minimo' => [$obligatorio, 'numeric', 'min:0', 'decimal:0,3', 'max:999999999'],
            // El stock inicial solo existe en el alta; después cambia con movimientos.
            'stock_inicial' => $alta ? ['nullable', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999'] : ['prohibited'],
            'fecha_vencimiento' => ['nullable', 'date'],
            'origen' => ['sometimes', Rule::in(['manual', 'open_food_facts', 'catalogo_coco'])],
        ];
    }
}
