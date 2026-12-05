<?php

declare(strict_types=1);

namespace App\Aplicacion\Laboratorio\Eventos;

use Illuminate\Support\Facades\Log;
use Throwable;

/** Consumidor 2: notificacion simulada al responsable (solo traza, no envia nada). */
final class NotificarResponsable
{
    public function handle(SolicitudCreada $evento): void
    {
        try {
            Log::info('NOTIFICACION simulada al responsable', $evento->contexto());
        } catch (Throwable $e) {
            Log::error('NOTIFICACION fallo', ['correlation_id' => $evento->correlationId, 'solicitud_id' => $evento->solicitudId, 'error' => $e->getMessage()]);
        }
    }
}
