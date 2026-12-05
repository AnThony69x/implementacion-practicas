<?php

declare(strict_types=1);

namespace App\Aplicacion\Laboratorio\Eventos;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Consumidor 1: deja constancia de la solicitud en la tabla de auditoria. */
final class RegistrarAuditoria
{
    public function handle(SolicitudCreada $evento): void
    {
        // El error no se propaga: la solicitud ya esta guardada y el otro consumidor debe ejecutarse.
        try {
            $contexto = $evento->contexto();
            DB::connection('laboratorio')->table('auditoria_solicitudes')->insert([
                'solicitud_id' => $evento->solicitudId,
                'correlation_id' => $evento->correlationId,
                'accion' => 'SOLICITUD_CREADA',
                'registrado_en' => now(),
            ]);
            Log::info('AUDITORIA registrada', $contexto);
        } catch (Throwable $e) {
            Log::error('AUDITORIA fallo', ['correlation_id' => $evento->correlationId, 'solicitud_id' => $evento->solicitudId, 'error' => $e->getMessage()]);
        }
    }
}
