<?php

namespace Database\Seeders;

use App\Enums\CodigoRol;
use App\Enums\TipoMovimiento;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioComedores;
use App\Servicios\ServicioGastos;
use App\Servicios\ServicioPostits;
use App\Servicios\ServicioProgramacion;
use App\Servicios\ServicioRecetas;
use App\Servicios\ServicioStock;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración: un comedor con su equipo, para mostrar CoCo sin
 * tener que cargar todo a mano. Los nombres son inventados.
 *
 * Todos los usuarios tienen la contraseña UsuarioFactory::CONTRASENA
 * ("Coco#2027") y el email ya verificado. Ejemplo para entrar:
 *     ana@demo.coco  /  Coco#2027
 *
 * Usa ServicioComedores igual que la aplicación real, así el comedor demo
 * nace con sus turnos y categorías como cualquier otro.
 */
class DemoSeeder extends Seeder
{
    public function run(ServicioComedores $comedores): void
    {
        $ana = $this->usuario('Ana', 'Gómez', 'ana@demo.coco');

        $comedor = $comedores->crear($ana, [
            'nombre' => 'Rayito de Sol',
            'direccion' => 'Calle 14 N° 1520',
            'localidad' => 'Florencio Varela',
            'provincia' => 'Buenos Aires',
            'codigo_postal' => '1888',
        ]);

        // Ana es la dueña (ADMIN) y además cocina.
        $comedores->cambiarRoles($comedor->membresias()->first(), [CodigoRol::Admin, CodigoRol::Cocina], $ana);

        $equipo = [
            ['Carlos', 'Ruiz', 'carlos@demo.coco', [CodigoRol::Stock, CodigoRol::Menu]],
            ['Marta', 'Sosa', 'marta@demo.coco', [CodigoRol::Cocina]],
            ['Lucía', 'Pérez', 'lucia@demo.coco', [CodigoRol::Cocina]],
            ['Jorge', 'Paz', 'jorge@demo.coco', [CodigoRol::Gastos]],
        ];

        // Cada colaborador entra como en la vida real: el admin lo invita y
        // la persona acepta el código. Después se ajustan sus roles.
        foreach ($equipo as [$nombre, $apellido, $email, $roles]) {
            $persona = $this->usuario($nombre, $apellido, $email);
            $invitacion = $comedores->invitar($comedor, $ana, $roles[0], null);
            $membresia = $comedores->aceptar($invitacion->codigo, $persona);
            $comedores->cambiarRoles($membresia, $roles, $ana);
        }

        $carlos = Usuario::where('email', 'carlos@demo.coco')->first();
        $this->cargarStock($comedor, $carlos);
        $this->cargarMenus($comedor, $carlos);
        $this->cargarGastos($comedor, Usuario::where('email', 'jorge@demo.coco')->first());
        $this->cargarPostits($comedor, $ana, $carlos);
    }

    /** Tres post-its de ejemplo en el tablero (CU-26): para todos y uno solo para Cocina. */
    private function cargarPostits(Comedor $comedor, Usuario $ana, Usuario $carlos): void
    {
        $postits = app(ServicioPostits::class);
        $postits->pegar($comedor, $ana, ['texto' => 'El jueves viene el camión de la donación. Hace falta gente para descargar.', 'color' => 'amarillo']);
        $postits->pegar($comedor, $carlos, ['texto' => 'Usen primero el arroz del paquete abierto.', 'color' => 'verde', 'rol_destino' => 'COCINA']);
        $postits->pegar($comedor, $ana, ['texto' => 'Reunión del equipo el sábado a las 10.', 'color' => 'celeste',
            'vence_el' => today()->addDays(5)->toDateString()]);
    }

    /**
     * Algunos gastos y una donación del mes en curso, cargados por Jorge
     * (GASTOS), para que el resumen mensual (CU-29) no arranque vacío. Las
     * fechas van del día 1 a hoy: nunca futuras (lo controla el servicio).
     */
    private function cargarGastos(Comedor $comedor, Usuario $jorge): void
    {
        $gastos = app(ServicioGastos::class);
        $categoria = fn (string $nombre) => $comedor->categoriasGasto()->where('nombre', $nombre)->value('id');
        $dia = fn (int $hace) => today()->subDays(min($hace, today()->day - 1))->toDateString();

        $cargas = [
            ['tipo' => 'gasto', 'categoria_id' => $categoria('Alimentos'), 'fecha' => $dia(12), 'monto' => '48250.00', 'descripcion' => 'Compra en el mayorista'],
            ['tipo' => 'gasto', 'categoria_id' => $categoria('Gas y servicios'), 'fecha' => $dia(9), 'monto' => '18500.00', 'descripcion' => 'Garrafa 10 kg'],
            ['tipo' => 'gasto', 'categoria_id' => $categoria('Limpieza e higiene'), 'fecha' => $dia(5), 'monto' => '9320.50', 'descripcion' => 'Lavandina y detergente'],
            ['tipo' => 'gasto', 'categoria_id' => $categoria('Alimentos'), 'fecha' => $dia(2), 'monto' => '15600.00', 'descripcion' => 'Verdulería'],
            ['tipo' => 'donacion', 'fecha' => $dia(7), 'monto' => '30000.00', 'donante' => 'Parroquia San José'],
        ];
        foreach ($cargas as $datos) {
            $gastos->registrar($comedor, $jorge, $datos, null);
        }
    }

    /**
     * Recetas y dos semanas de menús, cargados por Carlos (MENU) con los
     * mismos servicios de la aplicación. Como solo se puede programar hasta
     * el 31/12 del año en curso (RN-12), si faltan menos de dos semanas para
     * fin de año se programa hasta esa fecha.
     */
    private function cargarMenus(Comedor $comedor, Usuario $carlos): void
    {
        $recetas = app(ServicioRecetas::class);
        $producto = fn (string $nombre) => $comedor->productos()->where('nombre', $nombre)->value('id');

        $guiso = $recetas->crear($comedor, $carlos, [
            'nombre' => 'Guiso de lentejas', 'porciones_base' => 40,
            'descripcion' => 'Remojar las lentejas la noche anterior.',
            'ingredientes' => [
                ['producto_id' => $producto('Lentejas'), 'cantidad' => '2.5'],
                ['producto_id' => $producto('Puré de tomate'), 'cantidad' => '2'],
                ['producto_id' => $producto('Aceite de girasol'), 'cantidad' => '0.2'],
            ],
        ]);
        $arroz = $recetas->crear($comedor, $carlos, [
            'nombre' => 'Arroz con pollo', 'porciones_base' => 50,
            'ingredientes' => [
                ['producto_id' => $producto('Arroz largo fino'), 'cantidad' => '4'],
                ['producto_id' => $producto('Pollo (cuartos)'), 'cantidad' => '6'],
                ['producto_id' => $producto('Aceite de girasol'), 'cantidad' => '0.25'],
            ],
        ]);
        $recetas->crear($comedor, $carlos, [
            'nombre' => 'Fideos con tuco', 'porciones_base' => 50,
            'ingredientes' => [
                ['producto_id' => $producto('Fideos tirabuzón'), 'cantidad' => '5'],
                ['producto_id' => $producto('Puré de tomate'), 'cantidad' => '4'],
            ],
        ]);

        $programacion = app(ServicioProgramacion::class);
        $almuerzo = $comedor->turnos()->where('nombre', 'Almuerzo')->value('id');
        $desde = today();
        $hasta = today()->addDays(13)->min(today()->endOfYear()->startOfDay());

        foreach ([[$guiso, ['lun', 'mie', 'vie']], [$arroz, ['mar', 'jue']]] as [$receta, $dias]) {
            // Si en esos días no cae ninguno de los tildados, no se programa nada.
            if ($programacion->fechas($desde, $hasta, $dias) === []) {
                continue;
            }
            $programacion->programar($comedor, $carlos, [
                'receta_id' => $receta->id, 'turno_id' => $almuerzo, 'porciones_estimadas' => 60,
                'fecha_desde' => $desde->toDateString(), 'fecha_hasta' => $hasta->toDateString(),
                'dias_semana' => $dias,
            ]);
        }
    }

    /**
     * Productos de ejemplo, cargados por Carlos (STOCK) con el mismo servicio
     * que usa la aplicación: así cada saldo tiene su historial. Hay de todo
     * para ver el semáforo: normal, bajo el mínimo, sin stock y por vencer.
     */
    private function cargarStock(Comedor $comedor, Usuario $carlos): void
    {
        $stock = app(ServicioStock::class);
        $categoria = fn (string $nombre) => CategoriaProducto::where('nombre', $nombre)->value('id');
        $unidad = fn (string $codigo) => UnidadMedida::where('codigo', $codigo)->value('id');

        $productos = [
            // nombre, marca, categoría, unidad, mínimo, inicial, vencimiento, código
            ['Arroz largo fino', 'Gallo', 'Almacén', 'kg', '10', '25', null, '7790070318992'],
            ['Fideos tirabuzón', null, 'Almacén', 'kg', '10', '8', null, null],
            ['Lentejas', null, 'Almacén', 'kg', '2', '3', null, null],
            ['Leche entera', 'La Serenísima', 'Lácteos', 'l', '20', '24', now()->addDays(5)->toDateString(), null],
            ['Aceite de girasol', 'Natura', 'Almacén', 'l', '3', '0', null, null],
            ['Puré de tomate', 'Arcor', 'Almacén', 'u', '12', '18', now()->addMonths(8)->toDateString(), '7790070012345'],
            ['Pollo (cuartos)', null, 'Carnes', 'kg', '5', '12', now()->addDays(2)->toDateString(), null],
            ['Lavandina', 'Ayudín', 'Limpieza', 'l', '2', '5', null, null],
        ];

        foreach ($productos as [$nombre, $marca, $cat, $uni, $minimo, $inicial, $vence, $codigo]) {
            $stock->crearProducto($comedor, $carlos, [
                'nombre' => $nombre,
                'marca' => $marca,
                'categoria_id' => $categoria($cat),
                'unidad_medida_id' => $unidad($uni),
                'stock_minimo' => $minimo,
                'stock_inicial' => $inicial,
                'fecha_vencimiento' => $vence,
                'codigo_barras' => $codigo,
            ]);
        }

        // Algunos movimientos más, para que el historial tenga de todo.
        $arroz = $comedor->productos()->where('nombre', 'Arroz largo fino')->first();
        // Otra marca del mismo arroz: un código más, el stock sigue siendo uno solo.
        $stock->asociarCodigo($arroz, '7790580120083', 'Molinos Ala', null);
        $stock->registrarMovimiento($arroz, $carlos, TipoMovimiento::Donacion, ['cantidad' => '10', 'marca' => 'Molinos Ala', 'observacion' => 'Donación de la parroquia']);
        $stock->registrarMovimiento($arroz, $carlos, TipoMovimiento::Merma, ['cantidad' => '1.5', 'observacion' => 'Bolsa rota']);
        $stock->registrarMovimiento($arroz, $carlos, TipoMovimiento::Ajuste, ['cantidad_contada' => '33', 'observacion' => 'Conteo mensual']);
    }

    private function usuario(string $nombre, string $apellido, string $email): Usuario
    {
        return Usuario::factory()->create([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
        ]);
    }
}
