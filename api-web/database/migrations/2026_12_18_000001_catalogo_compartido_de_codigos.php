<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogo de códigos compartido entre comedores (pedido de David, 16/12).
 *
 * Open Food Facts tiene pocos productos argentinos. Por eso, al escanear un
 * código que el comedor no tiene, primero se mira si OTRO comedor ya cargó
 * ese código y se sugieren su nombre, marca, categoría y unidad. Así, con el
 * uso, CoCo arma su propia base de productos argentinos.
 *
 * Cambios:
 *  - índice por codigo_barras solo (el único existente empieza por
 *    comedor_id y no sirve para buscar en todos los comedores);
 *  - nuevo valor de productos.origen: 'catalogo_coco'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->index('codigo_barras', 'idx_productos_codigo_barras');
            $table->enum('origen', ['manual', 'open_food_facts', 'catalogo_coco'])->default('manual')->change();
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropIndex('idx_productos_codigo_barras');
            $table->enum('origen', ['manual', 'open_food_facts'])->default('manual')->change();
        });
    }
};
