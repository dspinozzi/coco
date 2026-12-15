<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Prueba de humo de la web: la página de inicio carga y dice "CoCo".
 */
class InicioWebTest extends TestCase
{
    public function test_la_pagina_de_inicio_carga(): void
    {
        $this->get('/')->assertOk()->assertSee('CoCo');
    }
}
