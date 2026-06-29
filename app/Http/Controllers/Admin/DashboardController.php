<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Route;
use App\Models\Vehicle;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_vehiculos'    => Vehicle::count(),
            'vehiculos_activos'  => Vehicle::where('status', 'activo')->count(),
            'total_choferes'     => Driver::count(),
            'rutas_hoy'          => Route::deHoy()->count(),
            'rutas_en_progreso'  => Route::enProgreso()->count(),
            'rutas_completadas'  => Route::whereDate('scheduled_date', today())->where('status', 'completada')->count(),
        ];

        $stats['porcentaje_avance'] = $stats['rutas_hoy'] > 0
            ? round(($stats['rutas_completadas'] / $stats['rutas_hoy']) * 100)
            : 0;

        $ultimasRutas = Route::with(['vehicle', 'driver.user'])
            ->orderByDesc('created_at')
            ->take(6)
            ->get();

        // Todas las rutas con GeoJSON para el mapa del dashboard
        $rutasConGeo = Route::whereNotNull('geojson')
            ->with(['vehicle'])
            ->get(['id', 'name', 'geojson', 'vehicle_id', 'status']);

        return view('admin.dashboard.index', compact('stats', 'ultimasRutas', 'rutasConGeo'));
    }
}
