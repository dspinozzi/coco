<?php

/*
|--------------------------------------------------------------------------
| Migración: caché de consultas a Open Food Facts (Etapa 4, CU-19)
|--------------------------------------------------------------------------
| Open Food Facts limita las lecturas por minuto y CoCo hace todas las
| consultas desde el servidor. Para no repetir pedidos, cada respuesta se
| guarda acá 30 días, también cuando el producto NO existe (encontrado =
| false). La tabla es compartida por todos los comedores: un código de
| barras es el mismo producto en cualquier comedor (RNF-22).
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas_open_food_facts', function (Blueprint $table) {
            $table->string('codigo_barras', 20)->primary();
            $table->boolean('encontrado');
            $table->string('nombre', 120)->nullable();
            $table->string('marca', 80)->nullable();
            $table->string('categoria_sugerida', 80)->nullable();
            // Lo que respondió Open Food Facts (solo los campos pedidos), por si hace falta revisarlo.
            $table->json('respuesta')->nullable();
            $table->timestamp('consultado_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultas_open_food_facts');
    }
};
