<?php

declare(strict_types=1);

namespace Tests\Integracion\Laboratorio;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Practica 4.4: readiness y correlacion. Usa SQLite para simular la dependencia disponible y caida. */
class EstabilidadTest extends TestCase
{
    private function usarBase(string $archivo): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $archivo, 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
    }

    public function test_ready_responde_200_con_la_base_disponible(): void
    {
        $this->usarBase(':memory:');

        $this->getJson('/api/ready')->assertOk()->assertExactJson(['ready' => true, 'instancia' => gethostname()]);
    }

    public function test_ready_responde_503_sin_exponer_detalles_y_health_sigue_en_200(): void
    {
        $this->usarBase('/no/existe/base.sqlite');

        $this->getJson('/api/ready')->assertStatus(503)->assertExactJson(['ready' => false, 'instancia' => gethostname()]);
        $this->getJson('/api/health')->assertOk();
    }

    public function test_conserva_el_correlation_id_valido_y_reemplaza_el_invalido(): void
    {
        $this->getJson('/api/health', ['X-Correlation-ID' => 'p44-prueba-1'])->assertHeader('X-Correlation-ID', 'p44-prueba-1');

        $generado = $this->getJson('/api/health', ['X-Correlation-ID' => 'con espacios <x>'])->headers->get('X-Correlation-ID');

        $this->assertMatchesRegularExpression('/\A[0-9a-f-]{36}\z/', (string) $generado);
    }
}
