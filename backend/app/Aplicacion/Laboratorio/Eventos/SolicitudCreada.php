<?php

declare(strict_types=1);

namespace App\Aplicacion\Laboratorio\Eventos;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Support\Facades\DB;

/** Practica 3.4: evento de dominio. Laravel lo retiene hasta el commit y lo descarta si hay rollback. */
final readonly class SolicitudCreada implements ShouldDispatchAfterCommit
{
    public function __construct(public int $solicitudId, public string $fecha, public string $correlationId) {}

    /**
     * Contexto comun de las trazas de ambos consumidores; muestra si la solicitud ya estaba confirmada al reaccionar.
     *
     * @return array{correlation_id: string, solicitud_id: int, fecha: string, persistida: bool, transaccion_abierta: bool}
     */
    public function contexto(): array
    {
        $conexion = DB::connection('laboratorio');

        return [
            'correlation_id' => $this->correlationId,
            'solicitud_id' => $this->solicitudId,
            'fecha' => $this->fecha,
            'persistida' => $conexion->table('solicitudes')->where('id', $this->solicitudId)->exists(),
            'transaccion_abierta' => $conexion->transactionLevel() > 0,
        ];
    }
}
