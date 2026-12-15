<?php

namespace Tests\Feature\Comedores;

use App\Enums\CodigoRol;
use App\Models\Comedor;
use App\Models\Usuario;
use Tests\TestCase;

/**
 * Crear, listar y configurar comedores (CU-12, CU-13, CU-17).
 * Casos de prueba: CP-COM-01, CP-COM-02 y la parte automática de CP-COM-03 y CP-COM-07.
 */
class ComedoresTest extends TestCase
{
    private array $datos = [
        'nombre' => 'Rayito de Sol',
        'direccion' => 'Calle 14 N° 1520',
        'localidad' => 'Florencio Varela',
        'provincia' => 'Buenos Aires',
    ];

    /** CP-COM-01: nace con dueño ADMIN, 4 turnos, 6 categorías y avisos encendidos. */
    public function test_crear_comedor_con_sus_datos_iniciales(): void
    {
        $ana = Usuario::factory()->create();

        $this->actingAs($ana, 'sanctum')->postJson('/api/v1/comedores', $this->datos)
            ->assertCreated()
            ->assertJsonPath('nombre', 'Rayito de Sol')
            ->assertJsonPath('soy_propietario', true)
            ->assertJsonPath('mis_roles', ['ADMIN'])
            ->assertJsonPath('alerta_vencimiento', true)
            ->assertJsonPath('dias_aviso_vencimiento', 7)
            ->assertJsonPath('hora_avisos', '07:00');

        $comedor = Comedor::firstOrFail();
        $this->assertSame($ana->id, $comedor->propietario_id);
        $this->assertSame(['Desayuno', 'Almuerzo', 'Merienda', 'Cena'], $comedor->turnos->pluck('nombre')->all());
        $this->assertSame(6, $comedor->categoriasGasto()->count());
    }

    /** CP-COM-02: el mismo dueño no puede repetir el nombre; otra persona sí. */
    public function test_nombre_repetido_del_mismo_dueno(): void
    {
        $ana = Usuario::factory()->create();
        $this->actingAs($ana, 'sanctum')->postJson('/api/v1/comedores', $this->datos)->assertCreated();

        $this->postJson('/api/v1/comedores', $this->datos)
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'nombre_repetido');

        $otra = Usuario::factory()->create();
        $this->actingAs($otra, 'sanctum')->postJson('/api/v1/comedores', $this->datos)->assertCreated();
    }

    public function test_faltan_datos_obligatorios(): void
    {
        $this->actingAs(Usuario::factory()->create(), 'sanctum')
            ->postJson('/api/v1/comedores', ['nombre' => 'Sin dirección'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['direccion', 'localidad', 'provincia'], 'errores')
            ->assertJsonPath('errores.direccion.0', 'Completá la dirección.');
    }

    /** CP-COM-03: cada comedor muestra los roles de la persona en ese comedor. */
    public function test_mis_comedores_con_roles_distintos(): void
    {
        $marta = Usuario::factory()->create();
        $propio = $this->crearComedor($marta, ['nombre' => 'B Propio']);
        $ajeno = $this->crearComedor(null, ['nombre' => 'A Ajeno']);
        $this->sumarAlComedor($ajeno, [CodigoRol::Cocina, CodigoRol::Stock], $marta);
        $this->crearComedor(null, ['nombre' => 'Otro que no es mío']);

        $this->actingAs($marta, 'sanctum')->getJson('/api/v1/comedores')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $ajeno->id)
            ->assertJsonPath('data.0.mis_roles', ['COCINA', 'STOCK'])
            ->assertJsonPath('data.1.id', $propio->id)
            ->assertJsonPath('data.1.mis_roles', ['ADMIN']);
    }

    /** CP-COM-07: configurar el centro de avisos y los turnos. */
    public function test_configurar_avisos_y_turnos(): void
    {
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario, 'sanctum');

        $this->patchJson("/api/v1/comedores/{$comedor->id}", [
            'alerta_vencimiento' => false,
            'dias_aviso_vencimiento' => 3,
            'alerta_menu_sin_confirmar' => false,
            'hora_avisos' => '06:30',
        ])->assertOk()
            ->assertJsonPath('alerta_vencimiento', false)
            ->assertJsonPath('dias_aviso_vencimiento', 3)
            ->assertJsonPath('hora_avisos', '06:30');

        $this->patchJson("/api/v1/comedores/{$comedor->id}", ['dias_aviso_vencimiento' => 45])
            ->assertStatus(422)->assertJsonValidationErrors('dias_aviso_vencimiento', 'errores');

        $this->postJson("/api/v1/comedores/{$comedor->id}/turnos", ['nombre' => 'Retiro de vianda', 'hora' => '19:00', 'modalidad' => 'vianda'])
            ->assertCreated()
            ->assertJsonPath('modalidad', 'vianda')
            ->assertJsonPath('activo', true);

        // Nombre repetido en el mismo comedor.
        $this->postJson("/api/v1/comedores/{$comedor->id}/turnos", ['nombre' => 'Cena'])
            ->assertStatus(422)->assertJsonValidationErrors('nombre', 'errores');

        $cena = $comedor->turnos()->where('nombre', 'Cena')->first();
        $this->patchJson("/api/v1/comedores/{$comedor->id}/turnos/{$cena->id}", ['activo' => false])
            ->assertOk()->assertJsonPath('activo', false);

        $this->getJson("/api/v1/comedores/{$comedor->id}/turnos")->assertOk()->assertJsonCount(5, 'data');
    }

    public function test_pantallas_web_del_comedor(): void
    {
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario);

        $this->get('/comedores')->assertOk()->assertSee($comedor->nombre);
        $this->get("/comedores/{$comedor->id}")->assertOk()->assertSee('Colaboradores');
        $this->get("/comedores/{$comedor->id}/configuracion")->assertOk()->assertSee('Centro de avisos');
        $this->get("/comedores/{$comedor->id}/colaboradores")->assertOk()->assertSee('Invitar a alguien');
    }

    public function test_crear_comedor_y_apagar_avisos_desde_la_web(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->post('/comedores', $this->datos)->assertRedirect();
        $comedor = Comedor::firstOrFail();

        // Las casillas sin tildar no se envían: quedan apagadas.
        $this->patch("/comedores/{$comedor->id}/configuracion", [
            'centro_de_avisos' => '1',
            'dias_aviso_vencimiento' => '5',
            'hora_avisos' => '08:15',
        ])->assertSessionHas('estado');

        $comedor->refresh();
        $this->assertFalse($comedor->alerta_vencimiento);
        $this->assertFalse($comedor->alerta_menu_sin_confirmar);
        $this->assertSame('08:15', $comedor->horaAvisosCorta());
    }
}
