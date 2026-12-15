<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Fábrica de usuarios para las pruebas automáticas.
 *
 * Una "factory" arma un objeto con datos inventados pero válidos. Las pruebas
 * la usan así:  Usuario::factory()->create(['nombre' => 'Ana']);
 * y solo indican lo que les importa; el resto lo completa esta clase.
 *
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    /**
     * Contraseña de todos los usuarios de prueba. Se calcula una sola vez
     * porque generar el hash es lento a propósito (así cuesta adivinarlo).
     * Cumple la política de SEG-02: mayúscula, minúscula, número y símbolo.
     */
    public const CONTRASENA = 'Coco#2027';

    protected static ?string $hash = null;

    public function definition(): array
    {
        return [
            'nombre' => fake()->firstName(),
            'apellido' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'celular' => null,
            'password' => static::$hash ??= Hash::make(self::CONTRASENA),
            // Los usuarios de prueba nacen con el email ya verificado; el
            // estado sinVerificar() sirve para probar el caso contrario.
            'email_verificado_at' => now(),
            'remember_token' => null,
        ];
    }

    /** Usuario que todavía no tocó el link del mail de verificación. */
    public function sinVerificar(): static
    {
        return $this->state(fn () => ['email_verificado_at' => null]);
    }

    /** Usuario con la cuenta bloqueada por intentos fallidos (SEG-03). */
    public function bloqueado(): static
    {
        return $this->afterCreating(fn (Usuario $u) => $u->forceFill([
            'intentos_fallidos' => Usuario::MAXIMO_INTENTOS,
            'bloqueado_at' => now(),
        ])->save());
    }
}
