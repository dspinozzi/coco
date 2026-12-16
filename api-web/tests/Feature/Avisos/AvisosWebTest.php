<?php

namespace Tests\Feature\Avisos;

use App\Enums\CodigoRol;
use App\Enums\TipoAviso;
use App\Models\Notificacion;
use App\Servicios\ServicioAvisos;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** W-14 Avisos y W-15 Mis avisos en la web (CU-23, CU-24, CU-25). */
class AvisosWebTest extends TestCase
{
    public function test_bandeja_campana_y_abrir_un_aviso(): void
    {
        $comedor = $this->crearComedor();
        $ana = $comedor->propietario;
        $carlos = $this->sumarAlComedor($comedor, [CodigoRol::Menu]);
        app(ServicioAvisos::class)->enviarManual($comedor, $carlos, 'Mañana no hay gas', 'Cocinamos en la parroquia.');

        $this->actingAs($ana)->get(route('comedores.tablero', $comedor))
            ->assertOk()->assertSee('Avisos: 1 sin leer');
        $this->get(route('comedores.avisos.index', $comedor))
            ->assertOk()->assertSee('Mañana no hay gas')->assertSee('Cocinamos en la parroquia.')
            ->assertSee($carlos->nombreCompleto());

        $aviso = Notificacion::sole();
        $this->get(route('comedores.avisos.abrir', [$comedor, $aviso->id]))
            ->assertRedirect(route('comedores.avisos.index', $comedor));
        $this->assertNotNull(DB::table('notificacion_destinatarios')->where('usuario_id', $ana->id)->value('leida_at'));
        $this->get(route('comedores.tablero', $comedor))->assertDontSee('sin leer');
    }

    public function test_enviar_aviso_manual_a_un_rol(): void
    {
        $comedor = $this->crearComedor();
        $marta = $this->sumarAlComedor($comedor, [CodigoRol::Cocina]);
        $this->sumarAlComedor($comedor, [CodigoRol::Stock]);

        $this->actingAs($comedor->propietario)
            ->post(route('comedores.avisos.store', $comedor), ['titulo' => 'Reunión', 'mensaje' => 'El viernes a las 18.', 'roles' => ['COCINA']])
            ->assertRedirect(route('comedores.avisos.index', $comedor))
            ->assertSessionHas('estado', 'Aviso enviado a 1 persona.');
        $this->assertSame([$marta->id], DB::table('notificacion_destinatarios')->pluck('usuario_id')->all());
    }

    public function test_mis_avisos_guarda_solo_las_diferencias(): void
    {
        $comedor = $this->crearComedor();
        $marta = $this->sumarAlComedor($comedor, [CodigoRol::Cocina]);

        $this->actingAs($marta)->get(route('comedores.avisos.preferencias', $comedor))
            ->assertOk()->assertSee('Productos por vencer')->assertDontSee('Stock bajo');

        // Deja tildados todos menos "por vencer".
        $tipos = collect(app(ServicioAvisos::class)->preferencias($marta->membresiaEn($comedor)))
            ->pluck('tipo')->reject(fn ($t) => $t === TipoAviso::PorVencer->value)->values()->all();
        $this->put(route('comedores.avisos.preferencias.update', $comedor), ['activos' => $tipos])
            ->assertSessionHas('estado', 'Cambios guardados.');
        $this->assertSame([['tipo' => 'por_vencer', 'activa' => 0]],
            DB::table('preferencias_notificacion')->get(['tipo', 'activa'])->map(fn ($f) => ['tipo' => $f->tipo, 'activa' => (int) $f->activa])->all());
    }
}
