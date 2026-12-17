<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa 6: gastos y donaciones EN DINERO (CU-27 a CU-29, RN-17).
 *
 * Una fila por ticket o pago (decisión de David, 16/12: "por ticket, como
 * está"): monto total, categoría y foto opcional. No hay precio por
 * producto ni vínculo con los ingresos de stock.
 *
 * La mercadería donada NO va acá: se carga en Stock como ingreso de tipo
 * "donacion" y no tiene valor en pesos (decisión de David, 15/12).
 *
 * El resumen del mes se calcula con una consulta (no se guardan totales):
 * por eso el índice (comedor_id, fecha).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gastos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            // gasto o donacion: nunca se suman entre sí (RN-17).
            $table->enum('tipo', ['gasto', 'donacion']);
            // Obligatoria en gastos; en donaciones va vacía (CP-GAS-02).
            $table->unsignedSmallInteger('categoria_gasto_id')->nullable();
            $table->foreign('categoria_gasto_id')->references('id')->on('categorias_gasto');
            $table->date('fecha');
            // Pesos con centavos. DECIMAL es exacto (un float no).
            $table->decimal('monto', 12, 2);
            $table->string('donante', 120)->nullable();
            $table->string('descripcion', 150)->nullable();
            // Ruta del archivo en storage/app/private (nunca la imagen en la base, SEG-13).
            $table->string('foto_comprobante', 255)->nullable();
            $table->foreignId('registrado_por')->constrained('usuarios');
            $table->timestamps();
            $table->index(['comedor_id', 'fecha']);
        });

        // Defensa en la base además de la validación (DER, ck_gastos_coherencia):
        // monto positivo; un gasto lleva categoría y no donante; una donación
        // no lleva categoría. SQLite (pruebas) no admite ALTER ... ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement("ALTER TABLE gastos ADD CONSTRAINT ck_gastos_coherencia CHECK (
                monto > 0 AND
                ((tipo = 'gasto' AND categoria_gasto_id IS NOT NULL AND donante IS NULL) OR
                 (tipo = 'donacion' AND categoria_gasto_id IS NULL)))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos');
    }
};
