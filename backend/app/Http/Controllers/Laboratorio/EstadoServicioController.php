<?php

declare(strict_types=1);

namespace App\Http\Controllers\Laboratorio;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use Throwable;

/** Practica 4.4: vida del proceso (health) frente a disponibilidad de sus dependencias (ready). */
class EstadoServicioController extends Controller
{
    /** GET /api/health: 200 si el proceso responde; no consulta dependencias. */
    public function health(): JsonResponse
    {
        return response()->json(['status' => 'ok', 'instancia' => gethostname()]);
    }

    /** GET /api/ready: 200 si PostgreSQL responde; 503 si no, sin exponer detalles internos. */
    public function ready(Request $request): JsonResponse
    {
        try {
            // Conexion propia con limite de 2 s: pdo_pgsql impone 30 s por defecto e ignora PGCONNECT_TIMEOUT.
            $base = config('database.connections.'.config('database.default'));
            config(['database.connections.ready' => ['options' => [PDO::ATTR_TIMEOUT => 2] + ($base['options'] ?? [])] + $base]);
            DB::purge('ready');
            DB::connection('ready')->select('SELECT 1');
        } catch (Throwable $e) {
            // Solo la clase del error: el mensaje del driver incluye host y usuario.
            Log::error('Base de datos no disponible', ['correlation_id' => $request->header('X-Correlation-ID'), 'error' => $e::class]);

            return response()->json(['ready' => false, 'instancia' => gethostname()], 503);
        }

        return response()->json(['ready' => true, 'instancia' => gethostname()]);
    }
}
