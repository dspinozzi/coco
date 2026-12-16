<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 5 (entrega 3): avisos (CU-05 a CU-08, CU-23 a CU-25).
 *
 *  - notificaciones: el aviso se escribe UNA vez (título, mensaje, a qué
 *    producto o menú se refiere).
 *  - notificacion_destinatarios: a quién le llega y si ya lo leyó. Así un
 *    aviso para 6 personas es 1 fila + 6 filas chicas, no 6 copias del texto.
 *  - preferencias_notificacion: solo las EXCEPCIONES a "todo activado"
 *    (RN-10): sin fila = la persona recibe ese aviso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->string('tipo', 30); // ver App\Enums\TipoAviso
            $table->string('titulo', 120);
            $table->string('mensaje', 1000);
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('menu_programado_id')->nullable()->constrained('menus_programados');
            $table->foreignId('creada_por')->nullable()->constrained('usuarios'); // NULL = el sistema
            $table->timestamp('created_at')->nullable();
            $table->timestamp('actualizada_at')->nullable();
            $table->timestamp('cerrada_at')->nullable();

            // RN-09: una sola alerta de stock ABIERTA por producto. La columna
            // calculada vale el id del producto mientras la alerta esté
            // abierta y NULL cuando se cierra; la clave única hace el resto
            // (igual que `vigente` en menus_programados).
            $table->unsignedBigInteger('alerta_stock_abierta')->nullable()
                ->virtualAs("CASE WHEN tipo IN ('stock_bajo','sin_stock') AND cerrada_at IS NULL THEN producto_id ELSE NULL END");
            $table->unique('alerta_stock_abierta', 'uq_alerta_stock_abierta');

            $table->index(['comedor_id', 'tipo', 'created_at']);
        });

        Schema::create('notificacion_destinatarios', function (Blueprint $table) {
            $table->foreignId('notificacion_id')->constrained('notificaciones')->cascadeOnDelete();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->timestamp('leida_at')->nullable(); // NULL = sin leer (contador de la campana)
            $table->primary(['notificacion_id', 'usuario_id']);
            $table->index(['usuario_id', 'leida_at']);
        });

        Schema::create('preferencias_notificacion', function (Blueprint $table) {
            $table->foreignId('membresia_id')->constrained('membresias')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->boolean('activa');
            $table->primary(['membresia_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preferencias_notificacion');
        Schema::dropIfExists('notificacion_destinatarios');
        Schema::dropIfExists('notificaciones');
    }
};
