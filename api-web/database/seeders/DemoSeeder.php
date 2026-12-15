<?php

namespace Database\Seeders;

use App\Enums\CodigoRol;
use App\Enums\TipoMovimiento;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioComedores;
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

        $this->cargarStock($comedor, Usuario::where('email', 'carlos@demo.coco')->first());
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
            ['Arroz largo fino', 'Gallo', 'Almacén', 'kg', '10', '25', null, null],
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
        $stock->registrarMovimiento($arroz, $carlos, TipoMovimiento::Donacion, ['cantidad' => '10', 'observacion' => 'Donación de la parroquia']);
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
