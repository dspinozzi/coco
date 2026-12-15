<?php

namespace App\Enums;

/**
 * Los seis roles fijos de CoCo (decisión del 15/12/2026, RF-08).
 *
 * ¿Por qué un "enum" de PHP y no textos sueltos?
 *   Si en algún lugar se escribe 'COCINERO' en vez de 'COCINA', con texto
 *   suelto el error aparece recién cuando alguien no puede entrar. Con el
 *   enum, PHP falla apenas se escribe mal (CodigoRol::Cocinero no existe).
 *
 * El valor ("ADMIN", "COCINA"…) es el que se guarda en roles.codigo y el que
 * viaja en la API (esquema CodigoRol del contrato OpenAPI).
 */
enum CodigoRol: string
{
    case Admin = 'ADMIN';
    case Menu = 'MENU';
    case Cocina = 'COCINA';
    case Stock = 'STOCK';
    case Gastos = 'GASTOS';
    case Lectura = 'LECTURA';

    /** Nombre para mostrar en pantalla. */
    public function nombre(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Menu => 'Planificador de menú',
            self::Cocina => 'Cocinero',
            self::Stock => 'Encargado de stock',
            self::Gastos => 'Encargado de gastos',
            self::Lectura => 'Solo lectura',
        };
    }

    /** Qué puede hacer, en palabras simples (se muestra al asignar roles). */
    public function descripcion(): string
    {
        return match ($this) {
            self::Admin => 'Configura el comedor, invita colaboradores y puede hacer todo.',
            self::Menu => 'Crea recetas y programa los menús.',
            self::Cocina => 'Ve el menú de hoy, cocina, confirma y edita recetas.',
            self::Stock => 'Carga productos, ingresos, mermas y ajustes de stock.',
            self::Gastos => 'Carga gastos y donaciones en dinero y ve el resumen.',
            self::Lectura => 'Consulta sin modificar (no ve gastos).',
        };
    }
}
