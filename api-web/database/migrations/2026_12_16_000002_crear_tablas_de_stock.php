<?php

/*
|--------------------------------------------------------------------------
| Migración: módulo 2 del DER v2.0 (stock)
|--------------------------------------------------------------------------
| - unidades_medida y categorias_producto: catálogos fijos, iguales para
|   todos los comedores (los carga CatalogosStockSeeder).
| - productos: los productos de cada comedor con su saldo (stock_actual).
| - movimientos_stock: la historia de cada producto. Cada cambio de saldo
|   queda registrado con quién, cuándo y el saldo que dejó (RN-18).
|
| Cantidades: DECIMAL(12,3), es decir hasta 999.999.999,999 con 3 decimales
| (gramos en un producto en kg). Nunca se usan números "float" porque
| redondean mal (0,1 + 0,2 no da exactamente 0,3).
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades_medida', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('codigo', 10)->unique();
            $table->string('nombre', 30);
            // TRUE: se cuenta en enteros (unidad, paquete). Al escalar una
            // receta se redondea hacia arriba (RN-04).
            $table->boolean('entera')->default(false);
        });

        Schema::create('categorias_producto', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->string('nombre', 50)->unique();
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->unsignedSmallInteger('categoria_id');
            $table->foreign('categoria_id')->references('id')->on('categorias_producto');
            $table->unsignedTinyInteger('unidad_medida_id');
            $table->foreign('unidad_medida_id')->references('id')->on('unidades_medida');
            $table->string('codigo_barras', 20)->nullable();
            $table->string('nombre', 120);
            $table->string('marca', 80)->nullable();
            $table->decimal('stock_actual', 12, 3)->default(0);
            $table->decimal('stock_minimo', 12, 3)->default(0);
            // RN-19: la fecha de vencimiento más próxima conocida (sin lotes).
            $table->date('fecha_vencimiento')->nullable();
            $table->enum('origen', ['manual', 'open_food_facts'])->default('manual');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            // Un mismo código no se repite en un comedor. Varios productos
            // sin código (NULL) no chocan: un índice único admite varios NULL.
            $table->unique(['comedor_id', 'codigo_barras']);
            $table->index(['comedor_id', 'activo', 'nombre']);
            $table->index(['comedor_id', 'fecha_vencimiento']);
        });

        Schema::create('movimientos_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->foreignId('producto_id')->constrained('productos');
            $table->enum('tipo', ['inicial', 'compra', 'donacion', 'consumo', 'ajuste', 'merma']);
            // Positiva entra, negativa sale.
            $table->decimal('cantidad', 12, 3);
            $table->decimal('saldo_resultante', 12, 3);
            $table->date('fecha_vencimiento')->nullable();
            // Si el movimiento es un consumo, apunta a la línea del consumo
            // (así el historial muestra la receta). La FK hacia
            // consumo_detalles se agrega en la Etapa 5, cuando exista la tabla.
            $table->unsignedBigInteger('consumo_detalle_id')->nullable()->unique();
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->string('observacion', 255)->nullable();
            // Sin updated_at: un movimiento nunca se modifica (RN-18).
            $table->timestamp('created_at')->nullable();

            $table->index(['producto_id', 'created_at']);
            $table->index(['comedor_id', 'created_at']);
        });

        // Las reglas también se defienden en la base, con CHECK (solo en
        // MySQL/MariaDB; en las pruebas con SQLite las defiende el backend).
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE productos ADD CONSTRAINT ck_productos_stock_no_negativo CHECK (stock_actual >= 0)');
            DB::statement('ALTER TABLE productos ADD CONSTRAINT ck_productos_minimo_no_negativo CHECK (stock_minimo >= 0)');
            DB::statement('ALTER TABLE movimientos_stock ADD CONSTRAINT ck_movimientos_cantidad CHECK (cantidad <> 0 AND saldo_resultante >= 0)');
            DB::statement("ALTER TABLE movimientos_stock ADD CONSTRAINT ck_movimientos_signo CHECK (
                (tipo IN ('inicial','compra','donacion') AND cantidad > 0) OR
                (tipo IN ('consumo','merma') AND cantidad < 0) OR
                (tipo = 'ajuste'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_stock');
        Schema::dropIfExists('productos');
        Schema::dropIfExists('categorias_producto');
        Schema::dropIfExists('unidades_medida');
    }
};
