<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 5 (entrega 2): consumos de la cocina (CU-04, RN-06, RN-07).
 *
 *  - consumos: la confirmación de UN menú (uno solo por menú, RN-06), con
 *    las porciones reales, quién y cuándo, y la clave de idempotencia que
 *    genera la app para que un reintento no descuente dos veces (RN-07).
 *  - consumo_detalles: por ingrediente, lo que pedía la receta (teórica)
 *    contra lo que se usó (real) y la parte que no estaba en el stock.
 *
 * Además conecta movimientos_stock.consumo_detalle_id con su tabla: la
 * columna ya existía desde la Etapa 3, pero la tabla destino nace ahora.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_programado_id')->unique('uq_consumos_menu')->constrained('menus_programados');
            $table->unsignedSmallInteger('porciones_reales');
            $table->string('motivo', 255)->nullable();
            $table->uuid('clave_idempotencia')->unique('uq_consumos_clave');
            $table->foreignId('confirmado_por')->constrained('usuarios');
            // Fecha y hora REAL de la confirmación (el menú puede ser de un día anterior, CU-04 FA5).
            $table->timestamp('confirmado_at');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('consumo_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumo_id')->constrained('consumos');
            $table->foreignId('producto_id')->constrained('productos');
            $table->decimal('cantidad_teorica', 12, 3)->nullable();
            $table->decimal('cantidad_real', 12, 3);
            // Lo que se usó pero no figuraba en el stock (CU-04 E1, S-11).
            $table->decimal('cantidad_sin_stock', 12, 3)->default(0);
            $table->timestamp('created_at')->nullable();

            $table->unique(['consumo_id', 'producto_id'], 'uq_consumo_producto');
        });

        // SQLite (las pruebas) no permite agregar una clave foránea a una
        // tabla que ya existe; MariaDB/MySQL sí.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('movimientos_stock', function (Blueprint $table) {
                $table->foreign('consumo_detalle_id', 'fk_movimientos_detalle')->references('id')->on('consumo_detalles');
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('movimientos_stock', function (Blueprint $table) {
                $table->dropForeign('fk_movimientos_detalle');
            });
        }
        Schema::dropIfExists('consumo_detalles');
        Schema::dropIfExists('consumos');
    }
};
