<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 5 (entrega 1): recetas y programación de menús (CU-01, CU-02).
 * Tablas del DER v2.0 (docs/entregables/07-der.md):
 *  - recetas y receta_ingredientes: el "molde" de cada comida;
 *  - programaciones: la "regla" que cargó el planificador (rango + días);
 *  - menus_programados: un menú por fecha y turno, con su estado.
 *
 * Diferencia con el SQL de referencia: dias_semana se guarda como texto
 * ("lun,mie,vie") en vez de SET, porque SET existe solo en MySQL/MariaDB y
 * las pruebas corren en SQLite. El valor y el uso son los mismos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->unsignedSmallInteger('porciones_base');
            $table->foreignId('creado_por')->constrained('usuarios');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['comedor_id', 'nombre'], 'uq_recetas_nombre'); // RN-02
        });

        Schema::create('receta_ingredientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receta_id')->constrained('recetas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos');
            // Cantidad para el rinde base, en la unidad del producto (S-3).
            $table->decimal('cantidad', 12, 3);
            $table->timestamps();

            $table->unique(['receta_id', 'producto_id'], 'uq_receta_producto'); // un producto una sola vez
        });

        Schema::create('programaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->foreignId('receta_id')->constrained('recetas');
            $table->foreignId('turno_id')->constrained('turnos');
            $table->date('fecha_desde');
            $table->date('fecha_hasta');
            $table->string('dias_semana', 27); // "lun,mar,mie,jue,vie,sab,dom"
            $table->unsignedSmallInteger('porciones_estimadas');
            $table->unsignedSmallInteger('dias_generados')->default(0);
            $table->foreignId('creado_por')->constrained('usuarios');
            $table->timestamps();
        });

        Schema::create('menus_programados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            // NULL si se cocinó sin programar (CU-04 FA3, entrega 2).
            $table->foreignId('programacion_id')->nullable()->constrained('programaciones');
            $table->boolean('no_planificado')->default(false);
            $table->foreignId('turno_id')->constrained('turnos');
            $table->date('fecha');
            $table->foreignId('receta_id')->constrained('recetas');
            // Cambio de receta en cocina (CU-04 FA2, entrega 2).
            $table->foreignId('receta_original_id')->nullable()->constrained('recetas');
            $table->string('motivo_cambio', 255)->nullable();
            $table->foreignId('cambiado_por')->nullable()->constrained('usuarios');
            $table->unsignedSmallInteger('porciones_estimadas');
            $table->enum('estado', ['programado', 'confirmado', 'no_realizado', 'cancelado'])->default('programado');
            $table->foreignId('no_realizado_por')->nullable()->constrained('usuarios');
            $table->timestamp('no_realizado_at')->nullable();
            $table->string('motivo_no_realizado', 255)->nullable();
            // Borrado lógico (CU-02 FA3 y FA5, RN-13).
            $table->foreignId('cancelado_por')->nullable()->constrained('usuarios');
            $table->timestamp('cancelado_at')->nullable();
            $table->uuid('cancelacion_lote')->nullable();
            // Columna calculada: 1 si el menú está vigente, NULL si está
            // cancelado. Con ella, la clave única de abajo permite UN solo
            // menú vigente por turno y día (RN-11), pero deja varios
            // cancelados (varios NULL no chocan en un índice único).
            $table->tinyInteger('vigente')->nullable()
                ->virtualAs("CASE WHEN estado = 'cancelado' THEN NULL ELSE 1 END");
            $table->timestamps();

            $table->unique(['turno_id', 'fecha', 'vigente'], 'uq_menu_turno_dia');
            $table->index(['comedor_id', 'fecha'], 'ix_menus_hoy');
            $table->index(['estado', 'fecha'], 'ix_menus_sin_confirmar');
            $table->index('cancelacion_lote', 'ix_menus_lote');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus_programados');
        Schema::dropIfExists('programaciones');
        Schema::dropIfExists('receta_ingredientes');
        Schema::dropIfExists('recetas');
    }
};
