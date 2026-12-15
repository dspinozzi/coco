<?php

/*
|--------------------------------------------------------------------------
| Migración: usuarios, recuperación de contraseña y sesiones web
|--------------------------------------------------------------------------
| Reemplaza a la migración "users" que trae Laravel (DER v2.0, tabla
| `usuarios`). Una migración es un archivo PHP que crea o modifica tablas:
| Laravel guarda cuáles ya corrió en la tabla `migrations`, así cada
| computadora llega a la misma estructura con `php artisan migrate`.
|
| IMPORTANTE para quien ya había corrido la Etapa 0: como cambia la primera
| migración, hay que recrear la base con `php artisan migrate:fresh --seed`
| (borra todo; en esta etapa no hay datos reales).
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Una persona registrada, independiente de los comedores en que participe.
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('apellido', 80);
            $table->string('email', 150)->unique();
            $table->string('celular', 30)->nullable();
            // Hash bcrypt (RN-14). NULL solo si entra con Google (mejora del final).
            $table->string('password')->nullable();
            $table->enum('proveedor_login', ['local', 'google'])->default('local');
            $table->string('proveedor_id', 100)->nullable();
            // NULL = todavía no verificó el email y no puede entrar (CU-09).
            $table->timestamp('email_verificado_at')->nullable();
            $table->rememberToken();
            // Bloqueo de la cuenta a los 5 intentos fallidos (CU-10 E3, SEG-03).
            $table->unsignedTinyInteger('intentos_fallidos')->default(0);
            $table->timestamp('bloqueado_at')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Tabla que usa Laravel para los links de "Olvidé mi contraseña" (CU-11).
        // Se deja con su nombre original porque la usa el "password broker".
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // Sesiones de la web (SESSION_DRIVER=database). La columna se llama
        // user_id porque así la escribe Laravel internamente; apunta a usuarios.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('usuarios');
    }
};
