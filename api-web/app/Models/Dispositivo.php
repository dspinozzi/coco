<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un celular que recibe notificaciones push (CU-32). Ver la migración
 * crear_tabla_dispositivos para el porqué de personal_access_token_id.
 */
class Dispositivo extends Model
{
    protected $table = 'dispositivos';

    protected $fillable = ['usuario_id', 'personal_access_token_id', 'token_push', 'ultimo_uso_at'];

    protected function casts(): array
    {
        return ['ultimo_uso_at' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}
