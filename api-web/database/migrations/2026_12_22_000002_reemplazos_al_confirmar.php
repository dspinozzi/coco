<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reemplazar o agregar ingredientes al confirmar (decisión de David, 17/12).
 *
 * Caso: la receta dice "Pollo con arroz", no hay pollo pero hay carne. Al
 * confirmar, el cocinero indica "Usé otro": Carne en lugar de Pollo. El stock
 * baja de la carne, la receta no cambia y queda registrado el reemplazo.
 * También puede agregar productos que la receta no tiene.
 *
 * consumo_detalles.reemplaza_producto_id: en una línea de reemplazo, el
 * ingrediente de la receta que se reemplazó. En una línea agregada queda
 * NULL y cantidad_teorica también es NULL (la receta no lo pedía).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumo_detalles', function (Blueprint $table) {
            $table->foreignId('reemplaza_producto_id')->nullable()->after('producto_id')->constrained('productos');
        });
    }

    public function down(): void
    {
        Schema::table('consumo_detalles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reemplaza_producto_id');
        });
    }
};
