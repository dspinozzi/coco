<?php

namespace App\Autorizacion;

use App\Enums\CodigoRol;

/**
 * Matriz de permisos por rol (docs/entregables/06-casos-de-uso.md), escrita
 * como código. Cada caso es una ACCIÓN; roles() dice qué roles la permiten.
 *
 * ¿Cómo se usa?
 *   AppServiceProvider registra un "Gate" de Laravel por cada acción. Después,
 *   en un controlador: Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);
 *   en una vista Blade: @can('configurar_comedor', $comedor) ... @endcan.
 *   Si la persona no tiene ninguno de los roles, Laravel responde 403 (SEG-07).
 *
 * ¿Por qué todo en un solo archivo?
 *   Porque la matriz del documento y el código tienen que coincidir. Si
 *   mañana el Cocinero puede exportar stock, se cambia UNA línea acá y las
 *   pruebas de permisos lo verifican.
 */
enum Permiso: string
{
    case ConfigurarComedor = 'configurar_comedor';           // CU-17
    case GestionarColaboradores = 'gestionar_colaboradores'; // CU-14, CU-16
    case VerStock = 'ver_stock';                             // CU-21, CU-30
    case ExportarStock = 'exportar_stock';                   // CU-30
    case AltaProducto = 'alta_producto';                     // CU-18 (MENU: solo alta, sin stock inicial)
    case GestionarProductos = 'gestionar_productos';         // CU-18, CU-19
    case UnirProductos = 'unir_productos';                   // CU-18 FA3 (duplicados)
    case RegistrarMovimientos = 'registrar_movimientos';     // CU-20
    case GestionarRecetas = 'gestionar_recetas';             // CU-01 (COCINA también, S-1)
    case ProgramarMenus = 'programar_menus';                 // CU-02
    case VerMenus = 'ver_menus';                             // CU-03, CU-22
    case ConfirmarMenus = 'confirmar_menus';                 // CU-04
    case ConfirmarMenusViejos = 'confirmar_menus_viejos';    // CU-04 FA5 (más de 7 días)
    case GestionarGastos = 'gestionar_gastos';               // CU-27, CU-29
    case EditarCategoriasGasto = 'editar_categorias_gasto';  // CU-28
    case CorregirGastosAjenos = 'corregir_gastos_ajenos';    // CU-27 FA3 (los de otra persona)
    case VerAvisos = 'ver_avisos';                           // CU-23, CU-25
    case EnviarAvisos = 'enviar_avisos';                     // CU-24, CU-26
    case PegarPostits = 'pegar_postits';                     // CU-26 (todos menos Solo lectura)
    case ArchivarPostitAjeno = 'archivar_postit_ajeno';      // CU-26 FA1 (el de otra persona)

    /** @return array<CodigoRol> Roles que permiten la acción. */
    public function roles(): array
    {
        $todos = CodigoRol::cases();

        return match ($this) {
            self::ConfigurarComedor,
            self::GestionarColaboradores,
            self::ConfirmarMenusViejos,
            self::UnirProductos,
            self::EditarCategoriasGasto,
            self::CorregirGastosAjenos,
            self::ArchivarPostitAjeno => [CodigoRol::Admin],

            self::VerStock, self::VerMenus, self::VerAvisos => $todos,

            self::ExportarStock,
            self::GestionarProductos,
            self::RegistrarMovimientos => [CodigoRol::Admin, CodigoRol::Stock],

            self::AltaProducto => [CodigoRol::Admin, CodigoRol::Stock, CodigoRol::Menu],
            self::GestionarRecetas => [CodigoRol::Admin, CodigoRol::Menu, CodigoRol::Cocina],
            self::ProgramarMenus => [CodigoRol::Admin, CodigoRol::Menu],
            self::ConfirmarMenus => [CodigoRol::Admin, CodigoRol::Menu, CodigoRol::Cocina],
            self::GestionarGastos => [CodigoRol::Admin, CodigoRol::Gastos],
            self::EnviarAvisos, self::PegarPostits => array_values(array_filter($todos, fn ($r) => $r !== CodigoRol::Lectura)),
        };
    }
}
