<?php

declare(strict_types=1);

namespace Tests\Integracion\Laboratorio;

use Tests\TestCase;

/** Practica 4.1: endpoint de salud usado para comprobar cada contenedor. */
class HealthTest extends TestCase
{
    public function test_health_responde_ok_e_identifica_la_instancia(): void
    {
        $this->getJson('/api/health')->assertOk()->assertExactJson(['status' => 'ok', 'instancia' => gethostname()]);
    }
}
