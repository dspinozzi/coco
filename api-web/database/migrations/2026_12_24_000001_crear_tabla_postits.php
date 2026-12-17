<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 6: tablero de post-its del comedor (CU-26).
 *
 * Notas cortas que quedan "pegadas" a la vista del equipo ("El jueves viene
 * el camión de la donación") hasta que alguien las saca o vence su fecha.
 * No es un chat: no hay respuestas. Sacar del tablero NO borra la fila:
 * se guarda quién y cuándo (archivado_por, archivado_at) para poder
 * auditarlo (CU-26 FA1).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('postits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->foreignId('autor_id')->constrained('usuarios');
            $table->string('texto', 300);
            // Cuatro colores pastel para distinguir de un vistazo.
            $table->enum('color', ['amarillo', 'verde', 'rosa', 'celeste'])->default('amarillo');
            // NULL = para todo el comedor; con valor, solo para ese rol.
            $table->unsignedTinyInteger('rol_destino_id')->nullable();
            $table->foreign('rol_destino_id')->references('id')->on('roles');
            // Último día en que se muestra (opcional).
            $table->date('vence_el')->nullable();
            $table->foreignId('archivado_por')->nullable()->constrained('usuarios');
            $table->timestamp('archivado_at')->nullable();
            $table->timestamps();
            // El tablero pide "los no archivados y no vencidos" de un comedor.
            $table->index(['comedor_id', 'archivado_at', 'vence_el']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postits');
    }
};
