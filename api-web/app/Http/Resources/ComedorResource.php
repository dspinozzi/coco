<?php

namespace App\Http\Resources;

use App\Models\Comedor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos y configuración de un comedor (esquema "Comedor"). Agrega
 * "soy_propietario" y "mis_roles" de quien pregunta, para que la app sepa
 * qué botones mostrar (aunque el servidor vuelve a controlar todo).
 *
 * @mixin Comedor
 */
class ComedorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $usuario = $request->user();

        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'localidad' => $this->localidad,
            'provincia' => $this->provincia,
            'codigo_postal' => $this->codigo_postal,
            'alerta_vencimiento' => $this->alerta_vencimiento,
            'dias_aviso_vencimiento' => $this->dias_aviso_vencimiento,
            'alerta_menu_sin_confirmar' => $this->alerta_menu_sin_confirmar,
            'hora_avisos' => $this->horaAvisosCorta(),
            'soy_propietario' => $this->esPropietario($usuario),
            'mis_roles' => $usuario->membresiaEn($this->resource)?->codigosDeRol() ?? [],
        ];
    }
}
