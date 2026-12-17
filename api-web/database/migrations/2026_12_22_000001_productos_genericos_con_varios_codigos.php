<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Productos genéricos con varios códigos de barras (decisión de David, 17/12).
 *
 * Problema: el mismo arroz de dos marcas quedaba como dos productos, y la
 * receta usaba uno solo. Al cocinar, el sistema decía "no hay arroz" aunque
 * hubiera del otro.
 *
 * Solución: el PRODUCTO es lo que se cocina ("Arroz largo fino", en kg, con
 * un solo stock) y la MARCA pasa al código de barras: un producto puede tener
 * varios códigos (Gallo 1 kg, Molinos 500 g…). Tabla nueva producto_codigos.
 *
 * Cambios:
 *  - producto_codigos: código, marca y descripción de cada presentación;
 *  - se copian los códigos que ya había y se borran productos.codigo_barras
 *    y productos.marca;
 *  - movimientos_stock.marca: marca opcional de cada ingreso (para saber qué
 *    se compró o donó, sin separar el stock).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producto_codigos', function (Blueprint $table) {
            $table->id();
            // comedor_id repetido (también está en productos) para que la
            // clave única "un código por comedor" se pueda defender en la base.
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->foreignId('producto_id')->constrained('productos');
            $table->string('codigo_barras', 20);
            $table->string('marca', 80)->nullable();
            // Nombre que trae el envase o Open Food Facts ("Arroz Gallo Oro 1 kg").
            $table->string('descripcion', 150)->nullable();
            $table->enum('origen', ['manual', 'open_food_facts', 'catalogo_coco'])->default('manual');
            $table->timestamps();

            $table->unique(['comedor_id', 'codigo_barras']);
            // Para el catálogo compartido: buscar un código en todos los comedores.
            $table->index('codigo_barras');
        });

        // Los códigos que ya existían pasan a la tabla nueva, con la marca del producto.
        DB::table('productos')->whereNotNull('codigo_barras')->orderBy('id')
            ->each(function ($p) {
                DB::table('producto_codigos')->insert([
                    'comedor_id' => $p->comedor_id,
                    'producto_id' => $p->id,
                    'codigo_barras' => $p->codigo_barras,
                    'marca' => $p->marca,
                    'origen' => $p->origen,
                    'created_at' => $p->created_at,
                    'updated_at' => $p->updated_at,
                ]);
            });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropUnique(['comedor_id', 'codigo_barras']);
            $table->dropIndex('idx_productos_codigo_barras');
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['codigo_barras', 'marca']);
        });

        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->string('marca', 80)->nullable()->after('fecha_vencimiento');
        });
    }

    public function down(): void
    {
        Schema::table('movimientos_stock', function (Blueprint $table) {
            $table->dropColumn('marca');
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->string('codigo_barras', 20)->nullable()->after('unidad_medida_id');
            $table->string('marca', 80)->nullable()->after('nombre');
        });
        // Vuelve el primer código de cada producto (los demás se pierden).
        DB::table('producto_codigos')->orderBy('id')->each(function ($c) {
            DB::table('productos')->where('id', $c->producto_id)->whereNull('codigo_barras')
                ->update(['codigo_barras' => $c->codigo_barras, 'marca' => $c->marca]);
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->unique(['comedor_id', 'codigo_barras']);
            $table->index('codigo_barras', 'idx_productos_codigo_barras');
        });
        Schema::dropIfExists('producto_codigos');
    }
};
