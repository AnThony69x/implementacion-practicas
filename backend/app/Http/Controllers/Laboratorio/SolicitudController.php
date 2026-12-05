<?php

declare(strict_types=1);

namespace App\Http\Controllers\Laboratorio;

use App\Aplicacion\Laboratorio\Eventos\SolicitudCreada;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Practica 3.4: productor del evento SolicitudCreada. */
class SolicitudController extends Controller
{
    /** POST /api/v1/laboratorio/solicitudes -> 201 | 422 */
    public function store(Request $request): JsonResponse
    {
        $datos = $request->validate(['asunto' => ['required', 'string', 'max:150']]);
        $cid = $request->header('X-Correlation-ID') ?: (string) Str::uuid();
        validator(
            ['correlation_id' => $cid],
            ['correlation_id' => ['max:100', 'unique:laboratorio.solicitudes,correlation_id']],
        )->validate();

        $conexion = DB::connection('laboratorio');
        $id = $conexion->transaction(function () use ($conexion, $datos, $cid): int {
            $fecha = now();
            $id = $conexion->table('solicitudes')->insertGetId(['asunto' => $datos['asunto'], 'correlation_id' => $cid, 'creado_en' => $fecha]);
            event(new SolicitudCreada($id, $fecha->toIso8601String(), $cid));
            // Esta traza sale antes que las de los consumidores: el evento queda retenido hasta el commit.
            Log::info('Solicitud insertada, evento emitido, commit pendiente', ['correlation_id' => $cid, 'solicitud_id' => $id]);

            return $id;
        });

        return response()->json([
            'success' => true,
            'message' => 'Solicitud creada.',
            'data' => ['solicitud_id' => $id, 'asunto' => $datos['asunto'], 'correlation_id' => $cid],
        ], 201)->header('X-Correlation-ID', $cid);
    }
}
