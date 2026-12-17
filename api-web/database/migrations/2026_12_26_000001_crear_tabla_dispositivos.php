<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 7: celulares que reciben notificaciones push (CU-32).
 *
 * Cada fila es "este celular, con esta sesión de la app, quiere recibir los
 * avisos de esta persona". token_push es el identificador que Firebase le da
 * a la app instalada en ese celular.
 *
 * Diferencia con el DER v1: se agrega personal_access_token_id. El celular
 * queda atado a la sesión de la app que lo registró, y la clave foránea con
 * "cascadeOnDelete" hace que al cerrar sesión, cambiar la contraseña o
 * revocar el token se borre también el dispositivo. Así un celular donde ya
 * no hay nadie con la sesión abierta deja de recibir avisos, sin que haga
 * falta acordarse de borrarlo a mano (SEG-33).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('personal_access_token_id')->constrained('personal_access_tokens')->cascadeOnDelete();
            // Los tokens de Firebase rondan los 160 caracteres; 255 da margen.
            $table->string('token_push', 255)->unique();
            $table->timestamp('ultimo_uso_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispositivos');
    }
};
