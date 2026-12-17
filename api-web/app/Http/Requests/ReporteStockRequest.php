<?php

namespace App\Http\Requests;

use App\Servicios\ServicioReportes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Filtros del reporte de stock (CU-30 paso 1). Todos opcionales: sin
 * fechas, el período es del 1 del mes en curso hasta hoy.
 */
class ReporteStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso lo controla el controlador con Gate
    }

    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'categoria' => ['nullable', 'integer'],
            'filtro' => ['nullable', Rule::in(ServicioReportes::FILTROS)],
            'formato' => ['nullable', Rule::in(['json', 'csv', 'xlsx'])],
        ];
    }

    /** "Hasta" no puede ser anterior a "desde" (contando el "desde" por defecto). */
    public function after(): array
    {
        return [function ($validador) {
            if ($validador->errors()->isEmpty() && $this->hasta()->lt($this->desde())) {
                $validador->errors()->add('hasta', 'La fecha "hasta" tiene que ser igual o posterior a "desde".');
            }
        }];
    }

    public function desde(): Carbon
    {
        return $this->filled('desde') ? Carbon::parse($this->input('desde')) : today()->startOfMonth();
    }

    public function hasta(): Carbon
    {
        return $this->filled('hasta') ? Carbon::parse($this->input('hasta')) : today();
    }

    public function categoria(): ?int
    {
        return $this->filled('categoria') ? (int) $this->input('categoria') : null;
    }

    public function filtro(): ?string
    {
        return $this->input('filtro') ?: null;
    }

    public function formato(string $porDefecto): string
    {
        return $this->input('formato') ?: $porDefecto;
    }
}
