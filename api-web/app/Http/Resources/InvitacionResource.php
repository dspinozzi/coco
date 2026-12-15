<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Invitación pendiente (esquema "Invitacion"). @mixin \App\Models\Invitacion */
class InvitacionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'link' => $this->link(),
            'rol' => $this->rolInicial->codigo->value,
            'email' => $this->email,
            'vence_at' => $this->vence_at->toIso8601String(),
        ];
    }
}
