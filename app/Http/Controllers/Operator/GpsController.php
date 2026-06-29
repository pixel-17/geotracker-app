<?php

namespace App\Http\Controllers\Operator;

use App\Events\GpsUpdated;
use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\GpsLocation;
use App\Models\Route;
use Illuminate\Http\Request;

class GpsController extends Controller
{
    /**
     * Dashboard del operador — sus rutas asignadas activas.
     */
    public function dashboard()
    {
        $driver = Driver::where('user_id', auth()->id())->first();

        if (!$driver) {
            return redirect('/')->with('error', 'No tienes perfil de conductor asignado.');
        }

        $rutas = Route::with(['vehicle'])
            ->where('driver_id', $driver->id)
            ->whereIn('status', ['programada', 'en_progreso'])
            ->orderBy('scheduled_date')
            ->get();

        return view('operator.dashboard', compact('driver', 'rutas'));
    }

    /**
     * Vista del mapa de la ruta asignada al operador.
     */
    public function mapa(Route $route)
    {
        $route->load(['vehicle']);
        return view('operator.mapa', compact('route'));
    }

    /**
     * Inicia una ruta — registra started_at.
     */
    public function iniciarRuta(Route $route)
    {
        $route->update([
            'status'     => 'en_progreso',
            'started_at' => now(),
        ]);

        return back()->with('success', 'Ruta iniciada. GPS activado.');
    }

    /**
     * Guarda coordenadas GPS y hace broadcast via Reverb.
     * Este endpoint es el corazón del sistema.
     */
    public function guardarGps(Request $request)
    {
        $validated = $request->validate([
            'route_id'  => 'required|integer|exists:routes,id',
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed'     => 'nullable|numeric|min:0|max:200',
            'accuracy'  => 'nullable|integer|min:0',
            'heading'   => 'nullable|integer|min:0|max:360',
        ]);

        $route = Route::select('id', 'vehicle_id')->findOrFail($validated['route_id']);

        if (!$route->vehicle_id) {
            return response()->json([
                'success' => false,
                'message' => 'La ruta no tiene vehículo asignado.',
            ], 422);
        }

        // Guardar en BD
        $location = GpsLocation::create([
            'route_id'    => $route->id,
            'vehicle_id'  => $route->vehicle_id,
            'latitude'    => $validated['latitude'],
            'longitude'   => $validated['longitude'],
            'speed'       => $validated['speed'] ?? 0,
            'accuracy'    => $validated['accuracy'] ?? 0,
            'heading'     => $validated['heading'] ?? null,
            'recorded_at' => now(),
        ]);

        // Broadcast a Reverb — vecinos y admin reciben en tiempo real
        broadcast(new GpsUpdated(
            routeId:    $location->route_id,
            latitude:   $location->latitude,
            longitude:  $location->longitude,
            speed:      (float) $location->speed,
            plate:      $route->vehicle?->plate,
            recordedAt: $location->recorded_at->toISOString(),
        ));

        return response()->json(['success' => true]);
    }
}
