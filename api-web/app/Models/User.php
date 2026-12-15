<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
/**
 * Usuario de CoCo (una persona que colabora en uno o más comedores).
 *
 * Por ahora es el modelo que trae Laravel. En la Etapa 3 se adapta al DER v1
 * (nombre, apellido, celular, membresías por comedor, etc.).
 */
class User extends Authenticatable
{
    /**
     * HasFactory: permite crear usuarios falsos en las pruebas.
     * Notifiable: permite mandarle mails (por ejemplo, la invitación).
     * HasApiTokens (Sanctum): permite emitirle tokens para la app Android.
     *   La web usa sesión (cookie); la app manda "Authorization: Bearer <token>".
     *
     * @use HasFactory<UserFactory>
     */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
