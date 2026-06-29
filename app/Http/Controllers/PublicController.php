<?php

namespace App\Http\Controllers;

use App\Models\GpsLocation;
use App\Models\Route;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PublicController extends Controller
{
    /**
     * Vista pública del mapa para vecinos.
     */
    public function index()
    {
        $rutasHoy = Route::deHoy()->activas()->whereHas('vehicle')->count();
        return view('vecino.index', compact('rutasHoy'));
    }

    /**
     * Busca camión por placa o nombre de ruta.
     */
    public function buscarPorTexto(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:2|max:100',
        ]);

        $q = trim($request->input('query'));

        $ruta = DB::table('routes')
            ->leftJoin('vehicles', 'routes.vehicle_id', '=', 'vehicles.id')
            ->where(function ($query) use ($q) {
                $query->where('vehicles.plate', 'LIKE', "%{$q}%")
                      ->orWhere('routes.name', 'LIKE', "%{$q}%");
            })
            ->whereIn('routes.status', ['programada', 'en_progreso'])
            ->select('routes.id as route_id', 'routes.geojson', 'vehicles.plate as placa')
            ->first();

        if (!$ruta) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ninguna ruta activa con ese término.',
            ]);
        }

        $ventana = config('gps.ventana_busqueda_minutos', 15);

        $posicion = GpsLocation::where('route_id', $ruta->route_id)
            ->where('recorded_at', '>=', now()->subMinutes($ventana))
            ->orderByDesc('recorded_at')
            ->first(['latitude', 'longitude']);

        if (!$posicion) {
            return response()->json([
                'success' => false,
                'message' => "El camión existe pero no ha transmitido en los últimos {$ventana} minutos.",
            ]);
        }

        return response()->json([
            'success'   => true,
            'route_id'  => $ruta->route_id,
            'latitude'  => $posicion->latitude,
            'longitude' => $posicion->longitude,
            'placa'     => $ruta->placa ?? 'En Servicio',
            'geojson'   => $this->sanitizarGeojson($ruta->geojson),
        ]);
    }

    /**
     * Busca el camión más cercano a las coordenadas del vecino (radio 200m).
     */
    public function buscarCercano(Request $request): JsonResponse
    {
        $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $lat = (float) $request->latitude;
        $lng = (float) $request->longitude;
        $radioKm = config('gps.radio_proximidad_km', 0.2);

        $camion = DB::table('gps_locations')
            ->select(
                'route_id', 'latitude', 'longitude',
                DB::raw("(6371 * acos(
                    cos(radians({$lat})) * cos(radians(latitude))
                    * cos(radians(longitude) - radians({$lng}))
                    + sin(radians({$lat})) * sin(radians(latitude))
                )) AS distancia_km")
            )
            ->where('recorded_at', '>=', now()->subMinutes(20))
            ->whereIn('id', function ($q) {
                $q->select(DB::raw('MAX(id)'))->from('gps_locations')->groupBy('route_id');
            })
            ->havingRaw("distancia_km < {$radioKm}")
            ->orderBy('distancia_km')
            ->first();

        if (!$camion) {
            return response()->json([
                'success' => false,
                'message' => 'No hay unidades operando cerca de tu ubicación (radio 200m).',
            ]);
        }

        $ruta = DB::table('routes')
            ->leftJoin('vehicles', 'routes.vehicle_id', '=', 'vehicles.id')
            ->where('routes.id', $camion->route_id)
            ->select('routes.name as ruta_nombre', 'routes.geojson', 'vehicles.plate as placa')
            ->first();

        return response()->json([
            'success'     => true,
            'route_id'    => $camion->route_id,
            'latitude'    => (float) $camion->latitude,
            'longitude'   => (float) $camion->longitude,
            'ruta_nombre' => $ruta?->ruta_nombre ?? 'Ruta activa',
            'placa'       => $ruta?->placa ?? 'En Servicio',
            'geojson'     => $this->sanitizarGeojson($ruta?->geojson ?? null),
        ]);
    }

    /**
     * Última posición de una ruta (fallback polling para vecinos).
     */
    public function ultimaPosicion(int $routeId): JsonResponse
    {
        $pos = GpsLocation::where('route_id', $routeId)
            ->where('recorded_at', '>=', now()->subMinutes(15))
            ->orderByDesc('recorded_at')
            ->first(['latitude', 'longitude', 'recorded_at']);

        if (!$pos) {
            return response()->json(null);
        }

        return response()->json([
            'latitude'  => $pos->latitude,
            'longitude' => $pos->longitude,
        ]);
    }

    // ---- PRIVADO ----

    private function sanitizarGeojson(mixed $geojson): ?string
    {
        if (empty($geojson)) return null;

        if (is_array($geojson)) return json_encode($geojson);

        if (is_string($geojson)) {
            json_decode($geojson);
            if (json_last_error() === JSON_ERROR_NONE) return $geojson;
        }

        Log::warning('GeoJSON inválido ignorado', ['valor' => substr((string) $geojson, 0, 80)]);
        return null;
    }
}
