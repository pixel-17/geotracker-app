<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\GpsLocation;
use App\Models\Route;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RouteController extends Controller
{
    public function index()
    {
        $routes = Route::with(['vehicle', 'driver.user'])
            ->orderByDesc('scheduled_date')
            ->paginate(15);

        return view('admin.routes.index', compact('routes'));
    }

    public function create()
    {
        $vehicles = Vehicle::activos()->get();
        $drivers  = Driver::activos()->with('user')->get();
        return view('admin.routes.create', compact('vehicles', 'drivers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        Route::create($validated);
        return redirect()->route('admin.routes.index')
            ->with('success', 'Ruta creada exitosamente.');
    }

    public function show(Route $route)
    {
        $route->load(['vehicle', 'driver.user']);

        // Estadísticas básicas de la ruta
        $totalPuntos = $route->gpsLocations()->count();
        $distanciaKm = $this->calcularDistanciaRuta($route->id);

        return view('admin.routes.show', compact('route', 'totalPuntos', 'distanciaKm'));
    }

    public function edit(Route $route)
    {
        $vehicles = Vehicle::activos()->get();
        $drivers  = Driver::activos()->with('user')->get();
        return view('admin.routes.edit', compact('route', 'vehicles', 'drivers'));
    }

    public function update(Request $request, Route $route)
    {
        $validated = $request->validate($this->rules($route->id));
        $route->update($validated);
        return redirect()->route('admin.routes.index')
            ->with('success', 'Ruta actualizada.');
    }

    public function destroy(Route $route)
    {
        $route->delete();
        return redirect()->route('admin.routes.index')
            ->with('success', 'Ruta eliminada.');
    }

    public function monitor(Route $route)
    {
        $route->load(['vehicle', 'driver.user']);
        return view('admin.routes.monitor', compact('route'));
    }

    public function monitorGlobal()
    {
        $routes = Route::with(['vehicle', 'driver.user'])
            ->deHoy()
            ->get();
        return view('admin.routes.global-monitor', compact('routes'));
    }

    /**
     * Última posición GPS de una ruta (fallback polling).
     */
    public function lastGps(Route $route)
    {
        $last = GpsLocation::where('route_id', $route->id)
            ->orderByDesc('recorded_at')
            ->first(['latitude', 'longitude', 'speed', 'recorded_at']);

        if (!$last || !$last->esReciente(15)) {
            return response()->json(['success' => false, 'message' => 'Sin señal activa.']);
        }

        return response()->json([
            'success'   => true,
            'latitude'  => $last->latitude,
            'longitude' => $last->longitude,
            'speed'     => $last->speed,
        ]);
    }

    /**
     * Todas las últimas posiciones activas — para el monitor global.
     * Sin N+1: eager load fuera del loop.
     */
    public function allLastGps()
    {
        $colores = ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#06b6d4', '#8b5cf6', '#f97316'];

        $ultimas = DB::table('gps_locations as g')
            ->select('g.route_id', 'g.latitude', 'g.longitude', 'g.speed', 'g.recorded_at')
            ->whereRaw('g.id = (SELECT MAX(g2.id) FROM gps_locations g2 WHERE g2.route_id = g.route_id)')
            ->where('g.recorded_at', '>=', now()->subSeconds(15))
            ->get();

        if ($ultimas->isEmpty()) {
            return response()->json(['success' => true, 'trucks' => []]);
        }

        $routes = Route::with(['vehicle', 'driver.user'])
            ->whereIn('id', $ultimas->pluck('route_id'))
            ->get()
            ->keyBy('id');

        $trucks = $ultimas->map(function ($loc) use ($routes, $colores) {
            $route = $routes->get($loc->route_id);
            if (!$route) return null;

            return [
                'route_id'  => $loc->route_id,
                'routeName' => $route->name,
                'plate'     => $route->vehicle?->plate ?? 'S/P',
                'driver'    => $route->driver?->user?->name ?? 'Asignado',
                'latitude'  => (float) $loc->latitude,
                'longitude' => (float) $loc->longitude,
                'speed'     => (float) $loc->speed,
                'color'     => $colores[$route->id % count($colores)],
            ];
        })->filter()->values();

        return response()->json(['success' => true, 'trucks' => $trucks]);
    }

    // ---- PRIVADO ----

    private function rules(?int $ignoreId = null): array
    {
        return [
            'name'               => 'required|string|max:120',
            'description'        => 'nullable|string',
            'geojson'            => 'nullable|json',
            'scheduled_date'     => 'required|date',
            'start_time'         => 'required|date_format:H:i',
            'estimated_end_time' => 'nullable|date_format:H:i|after:start_time',
            'status'             => 'required|in:programada,en_progreso,completada,cancelada',
            'vehicle_id'         => 'nullable|exists:vehicles,id',
            'driver_id'          => 'nullable|exists:drivers,id',
        ];
    }

    private function calcularDistanciaRuta(int $routeId): float
    {
        $puntos = GpsLocation::where('route_id', $routeId)
            ->orderBy('recorded_at')
            ->get(['latitude', 'longitude']);

        $distancia = 0.0;
        for ($i = 1; $i < $puntos->count(); $i++) {
            $distancia += $puntos[$i]->distanciaKm(
                $puntos[$i - 1]->latitude,
                $puntos[$i - 1]->longitude
            );
        }

        return round($distancia, 2);
    }
}
