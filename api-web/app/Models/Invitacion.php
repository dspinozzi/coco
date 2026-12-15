<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invitación a un comedor con un código de un solo uso (tabla
 * `invitaciones`, RN-15, SEG-08).
 */
class Invitacion extends Model
{
    /**
     * Alfabeto de 32 símbolos: A-Z y 2-9 sin O, I, 0 ni 1 (se confunden al
     * dictar o leer el código). 32^8 ≈ 1,1 × 10^12 combinaciones.
     */
    public const ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Decisión de David (15/12): la invitación vence a las 24 horas. */
    public const HORAS_DE_VIGENCIA = 24;

    protected $table = 'invitaciones';

    protected $fillable = ['comedor_id', 'codigo', 'email', 'rol_inicial_id', 'creada_por', 'vence_at'];

    protected function casts(): array
    {
        return [
            'vence_at' => 'datetime',
            'usada_at' => 'datetime',
            'anulada_at' => 'datetime',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function rolInicial(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_inicial_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creada_por');
    }

    /**
     * Genera un código al azar con random_int, que usa el generador
     * criptográfico del sistema (rand() o mt_rand() son predecibles).
     */
    public static function generarCodigo(): string
    {
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
        }

        return $codigo;
    }

    /**
     * Normaliza lo que escribe una persona: "k7p2-qx9m " → "K7P2QX9M".
     * Así no importa si lo tipea con guion, espacios o minúsculas.
     */
    public static function normalizarCodigo(string $texto): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $texto));
    }

    /** Sin usar, sin anular y sin vencer. */
    public function estaVigente(): bool
    {
        return $this->usada_at === null
            && $this->anulada_at === null
            && $this->vence_at->isFuture();
    }

    /** "Scope" para listar solo las pendientes: Invitacion::vigentes()->get(). */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('usada_at')->whereNull('anulada_at')->where('vence_at', '>', now());
    }

    /** Código como se muestra a una persona: K7P2-QX9M. */
    public function codigoLegible(): string
    {
        return substr($this->codigo, 0, 4).'-'.substr($this->codigo, 4);
    }

    /** Link que va en el mail: abre la web con el código cargado. */
    public function link(): string
    {
        return route('unirse', ['codigo' => $this->codigo]);
    }
}
