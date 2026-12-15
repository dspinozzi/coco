<?php

namespace App\Models;

use App\Enums\CodigoRol;
use App\Enums\EstadoMembresia;
use App\Notifications\RestablecerContrasena;
use App\Notifications\VerificarEmail;
use Database\Factories\UsuarioFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

/**
 * Una persona registrada en CoCo (tabla `usuarios`, DER v2.0).
 *
 * Extiende "Authenticatable", la clase de Laravel que sabe iniciar sesión.
 * Los "traits" (use ...) le suman capacidades:
 *   - HasApiTokens: crea los tokens Bearer de la app Android (Sanctum).
 *   - Notifiable: le puede mandar mails (verificación, recuperar contraseña).
 *   - HasFactory: las pruebas automáticas pueden fabricar usuarios de mentira.
 *
 * Implementa MustVerifyEmail: no puede entrar hasta verificar su email (CU-09).
 * Como la columna se llama `email_verificado_at` (en español) y no
 * `email_verified_at`, se reescriben los dos métodos que la leen y escriben.
 */
class Usuario extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UsuarioFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Al 5.º intento fallido seguido la cuenta se bloquea (CU-10 E3, SEG-03). */
    public const MAXIMO_INTENTOS = 5;

    protected $table = 'usuarios';

    /**
     * Campos que se pueden cargar "en masa" con Usuario::create([...]).
     * Lo que no está acá (intentos_fallidos, bloqueado_at, activo) solo lo
     * cambia el código a propósito: protege contra "mass assignment" (SEG-12).
     */
    protected $fillable = ['nombre', 'apellido', 'email', 'celular', 'password'];

    /** Nunca viajan en un JSON, aunque alguien devuelva el modelo entero. */
    protected $hidden = ['password', 'remember_token'];

    /**
     * Conversión automática de tipos. 'hashed' hace que al asignar una
     * contraseña se guarde su hash bcrypt y nunca el texto (RNF-04, SEG-02).
     */
    protected function casts(): array
    {
        return [
            'email_verificado_at' => 'datetime',
            'bloqueado_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    // ------------------------------------------------------------ Relaciones

    /** Todas sus participaciones (activas y dadas de baja). */
    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class, 'usuario_id');
    }

    // ------------------------------------------------- Verificación de email

    public function hasVerifiedEmail(): bool
    {
        return $this->email_verificado_at !== null;
    }

    public function markEmailAsVerified(): bool
    {
        return $this->forceFill(['email_verificado_at' => $this->freshTimestamp()])->save();
    }

    /** Mail en español con el link firmado (vence a los 60 minutos, SEG-05). */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificarEmail);
    }

    /** Mail en español de "Olvidé mi contraseña" (CU-11). */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RestablecerContrasena($token));
    }

    // ---------------------------------------------------- Bloqueo de cuenta

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_at !== null;
    }

    /** Vuelve el contador a 0 y quita el bloqueo (link del mail o login correcto). */
    public function reiniciarIntentos(): void
    {
        $this->forceFill(['intentos_fallidos' => 0, 'bloqueado_at' => null])->save();
    }

    // ------------------------------------------------------ Comedores y roles

    /** Membresías activas en comedores activos, con su comedor y sus roles. */
    public function membresiasActivas(): Collection
    {
        return $this->membresias()
            ->where('estado', EstadoMembresia::Activo)
            ->whereHas('comedor', fn (Builder $q) => $q->where('activo', true))
            ->with(['comedor', 'roles'])
            ->get()
            ->sortBy(fn (Membresia $m) => mb_strtolower($m->comedor->nombre))
            ->values();
    }

    /** Su membresía activa en un comedor, o null si no participa. */
    public function membresiaEn(Comedor $comedor): ?Membresia
    {
        return $this->membresias()
            ->where('comedor_id', $comedor->id)
            ->where('estado', EstadoMembresia::Activo)
            ->with('roles')
            ->first();
    }

    /**
     * ¿Tiene alguno de estos roles en el comedor? Es la pregunta que hacen
     * todos los permisos (matriz de 06-casos-de-uso.md).
     *
     * @param  array<CodigoRol>  $roles
     */
    public function tieneAlgunRol(Comedor $comedor, array $roles): bool
    {
        $membresia = $this->membresiaEn($comedor);

        return $membresia !== null && $membresia->tieneAlgunRol($roles);
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombre.' '.$this->apellido);
    }
}
