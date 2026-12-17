<?php

namespace App\Http\Requests;

use App\Enums\TipoMovimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un movimiento a mano (CU-20): ingreso (compra o donación),
 * ajuste por conteo o merma.
 *
 * - Ingreso y merma: "cantidad", siempre positiva (el signo lo pone el sistema).
 * - Ajuste: "cantidad_contada", lo que la persona contó en el depósito.
 * - Ajuste y merma: la observación es obligatoria (por qué cambió el stock).
 */
class MovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['cantidad', 'cantidad_contada'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => str_replace(',', '.', trim($this->input($campo)))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(array_map(fn (TipoMovimiento $t) => $t->value, TipoMovimiento::manuales()))],
            'cantidad' => ['exclude_if:tipo,ajuste', 'required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999'],
            'cantidad_contada' => ['exclude_unless:tipo,ajuste', 'required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999'],
            'fecha_vencimiento' => ['exclude_unless:tipo,compra,donacion', 'nullable', 'date'],
            // Marca opcional del ingreso: el stock es uno solo, pero queda en el historial.
            'marca' => ['exclude_unless:tipo,compra,donacion', 'nullable', 'string', 'max:80'],
            'observacion' => ['required_if:tipo,ajuste,merma', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'observacion.required_if' => 'Contá el motivo (por ejemplo: "vencido" o "conteo mensual").',
        ];
    }

    public function tipo(): TipoMovimiento
    {
        return TipoMovimiento::from($this->validated('tipo'));
    }
}
