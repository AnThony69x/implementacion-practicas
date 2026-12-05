<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Practica 4.4: identifica cada solicitud con X-Correlation-ID y registra ruta y resultado (sin cuerpo ni cabeceras). */
class RegistrarCorrelacion
{
    public function handle(Request $request, Closure $next): Response
    {
        $recibido = (string) $request->header('X-Correlation-ID', '');
        // Valor externo: solo se acepta un formato corto y sin saltos de linea.
        $cid = preg_match('/\A[A-Za-z0-9._-]{1,100}\z/', $recibido) === 1 ? $recibido : (string) Str::uuid();
        $request->headers->set('X-Correlation-ID', $cid);
        $inicio = hrtime(true);

        $respuesta = $next($request);
        $respuesta->headers->set('X-Correlation-ID', $cid);
        Log::info('Solicitud atendida', [
            'correlation_id' => $cid,
            'metodo' => $request->method(),
            'ruta' => $request->path(),
            'estado' => $respuesta->getStatusCode(),
            'duracion_ms' => round((hrtime(true) - $inicio) / 1e6, 1),
            'instancia' => gethostname(),
        ]);

        return $respuesta;
    }
}
