<?php

declare(strict_types=1);

namespace Tests\Integracion\Laboratorio;

use App\Aplicacion\Laboratorio\Eventos\SolicitudCreada;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/** Practica 3.4: evento SolicitudCreada y sus dos consumidores. */
class SolicitudEventoTest extends TestCase
{
    private const URL = '/api/v1/laboratorio/solicitudes';

    /** @var list<array{string, array<string, mixed>}> */
    private array $trazas = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.laboratorio.database' => ':memory:']);
        $this->artisan('migrate', ['--database' => 'laboratorio', '--path' => 'database/migrations/laboratorio'])->assertSuccessful();
        Log::listen(function ($traza): void {
            $this->trazas[] = [$traza->message, $traza->context];
        });
    }

    /** @return list<string> */
    private function mensajesDe(string $cid): array
    {
        return array_column(array_filter($this->trazas, fn (array $t): bool => ($t[1]['correlation_id'] ?? null) === $cid), 0);
    }

    public function test_dos_solicitudes_provocan_ambas_reacciones_despues_del_commit(): void
    {
        foreach (['sol-001', 'sol-002'] as $cid) {
            $this->postJson(self::URL, ['asunto' => "Asunto $cid"], ['X-Correlation-ID' => $cid])
                ->assertCreated()
                ->assertHeader('X-Correlation-ID', $cid)
                ->assertJsonPath('data.correlation_id', $cid);

            $this->assertSame(
                ['Solicitud insertada, evento emitido, commit pendiente', 'AUDITORIA registrada', 'NOTIFICACION simulada al responsable'],
                $this->mensajesDe($cid),
            );
        }

        foreach ($this->trazas as [$mensaje, $contexto]) {
            if (isset($contexto['persistida'])) {
                $this->assertTrue($contexto['persistida'], $mensaje);
                $this->assertFalse($contexto['transaccion_abierta'], $mensaje);
            }
        }
        $this->assertSame(['sol-001', 'sol-002'], DB::connection('laboratorio')->table('auditoria_solicitudes')->pluck('correlation_id')->all());
    }

    public function test_rollback_descarta_el_evento(): void
    {
        try {
            DB::connection('laboratorio')->transaction(function (): void {
                event(new SolicitudCreada(1, now()->toIso8601String(), 'sol-rollback'));
                throw new RuntimeException('fallo antes del commit');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([], $this->mensajesDe('sol-rollback'));
        $this->assertSame(0, DB::connection('laboratorio')->table('auditoria_solicitudes')->count());
    }

    public function test_sin_asunto_responde_422_sin_guardar_ni_emitir(): void
    {
        Event::fake([SolicitudCreada::class]);

        $this->postJson(self::URL, [])->assertStatus(422)->assertJsonValidationErrors('asunto');

        Event::assertNotDispatched(SolicitudCreada::class);
        $this->assertSame(0, DB::connection('laboratorio')->table('solicitudes')->count());
    }

    public function test_correlation_id_repetido_responde_422(): void
    {
        $this->postJson(self::URL, ['asunto' => 'A'], ['X-Correlation-ID' => 'sol-dup'])->assertCreated();
        $this->postJson(self::URL, ['asunto' => 'B'], ['X-Correlation-ID' => 'sol-dup'])->assertStatus(422);

        $this->assertSame(1, DB::connection('laboratorio')->table('solicitudes')->count());
    }

    public function test_si_la_auditoria_falla_la_notificacion_se_ejecuta_igual(): void
    {
        Schema::connection('laboratorio')->drop('auditoria_solicitudes');

        $this->postJson('/api/solicitudes', ['asunto' => 'Falla'], ['X-Correlation-ID' => 'sol-falla'])->assertCreated();

        $this->assertContains('AUDITORIA fallo', $this->mensajesDe('sol-falla'));
        $this->assertContains('NOTIFICACION simulada al responsable', $this->mensajesDe('sol-falla'));
        $this->assertSame(1, DB::connection('laboratorio')->table('solicitudes')->count());
    }
}
