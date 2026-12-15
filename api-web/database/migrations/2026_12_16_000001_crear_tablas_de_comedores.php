<?php

/*
|--------------------------------------------------------------------------
| Migración: módulo 1 del DER v2.0 (comedores, roles, membresías, invitaciones)
| más los datos de configuración que nacen con cada comedor (turnos y
| categorías de gasto).
|--------------------------------------------------------------------------
| El orden importa: una tabla con clave foránea (FK) se crea después de la
| tabla a la que apunta. Por eso: roles → comedores → invitaciones →
| membresias → membresia_roles → turnos → categorias_gasto.
|
| Las FK sin "onDelete" quedan en RESTRICT: no se puede borrar un "padre"
| que tiene "hijos". CoCo nunca borra comedores ni personas: usa bajas
| lógicas (columna `activo` o `estado`).
*/

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo fijo de los seis roles (lo carga RolesSeeder). El backend
        // decide los permisos por `codigo`, nunca por el id.
        Schema::create('roles', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 50);
            $table->string('descripcion', 255)->nullable();
        });

        // Cada comedor es privado de su propietario, que siempre es ADMIN (RN-16).
        Schema::create('comedores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('propietario_id')->constrained('usuarios');
            $table->string('nombre', 120);
            $table->string('direccion', 150);
            $table->string('localidad', 80);
            $table->string('provincia', 60);
            $table->string('codigo_postal', 10)->nullable();
            // Centro de avisos del Administrador (CU-17).
            $table->boolean('alerta_vencimiento')->default(true);
            $table->unsignedTinyInteger('dias_aviso_vencimiento')->default(7);
            $table->boolean('alerta_menu_sin_confirmar')->default(true);
            $table->time('hora_avisos')->default('07:00:00');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            // Una misma persona no puede tener dos comedores con el mismo nombre (CU-12 E2).
            $table->unique(['propietario_id', 'nombre']);
        });

        // Código de invitación de un solo uso (RN-15). Va antes que membresias
        // porque una membresía guarda con qué invitación entró la persona.
        Schema::create('invitaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->char('codigo', 8)->unique();
            $table->string('email', 150)->nullable();
            $table->unsignedTinyInteger('rol_inicial_id');
            $table->foreign('rol_inicial_id')->references('id')->on('roles');
            $table->foreignId('creada_por')->constrained('usuarios');
            $table->timestamp('vence_at');
            $table->foreignId('usada_por')->nullable()->constrained('usuarios');
            $table->timestamp('usada_at')->nullable();
            $table->timestamp('anulada_at')->nullable();
            $table->timestamps();
        });

        // "Esta persona participa de este comedor" (muchos a muchos).
        Schema::create('membresias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->foreignId('usuario_id')->constrained('usuarios');
            $table->enum('estado', ['activo', 'baja'])->default('activo');
            // NULL para el propietario, que no entra con invitación.
            $table->foreignId('invitacion_id')->nullable()->constrained('invitaciones');
            $table->timestamp('baja_at')->nullable();
            $table->timestamps();
            // Una sola membresía por persona y comedor; si vuelve, se reactiva (CU-15 FA2).
            $table->unique(['comedor_id', 'usuario_id']);
        });

        // Roles de una persona en un comedor: uno o más, combinables (RF-08).
        Schema::create('membresia_roles', function (Blueprint $table) {
            $table->foreignId('membresia_id')->constrained('membresias')->cascadeOnDelete();
            $table->unsignedTinyInteger('rol_id');
            $table->foreign('rol_id')->references('id')->on('roles');
            $table->foreignId('asignado_por')->constrained('usuarios');
            $table->timestamps();
            $table->primary(['membresia_id', 'rol_id']);
        });

        // Turnos de comida de cada comedor (RN-11).
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->string('nombre', 50);
            $table->time('hora')->nullable();
            $table->enum('modalidad', ['en_local', 'vianda'])->default('en_local');
            $table->unsignedTinyInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['comedor_id', 'nombre']);
        });

        // Categorías de gasto editables por comedor (RN-17). Se crean junto
        // con el comedor; la carga de gastos llega en la Etapa 6.
        Schema::create('categorias_gasto', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->foreignId('comedor_id')->constrained('comedores');
            $table->string('nombre', 50);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['comedor_id', 'nombre']);
        });

        // Restricción CHECK que defiende la regla también en la base. Solo en
        // MySQL/MariaDB: las pruebas usan SQLite en memoria, que no permite
        // agregar CHECK a una tabla ya creada; ahí la defiende la validación.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE comedores ADD CONSTRAINT ck_comedores_dias_aviso CHECK (dias_aviso_vencimiento BETWEEN 1 AND 30)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias_gasto');
        Schema::dropIfExists('turnos');
        Schema::dropIfExists('membresia_roles');
        Schema::dropIfExists('membresias');
        Schema::dropIfExists('invitaciones');
        Schema::dropIfExists('comedores');
        Schema::dropIfExists('roles');
    }
};
