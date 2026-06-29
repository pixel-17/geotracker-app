<?php
// ============================================================
// ADMIN — VehicleController
// ============================================================

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::withTrashed()->paginate(15);
        return view('admin.vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('admin.vehicles.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'plate'    => 'required|string|max:20|unique:vehicles,plate',
            'brand'    => 'required|string|max:80',
            'model'    => 'required|string|max:80',
            'year'     => 'required|integer|min:2000|max:' . date('Y'),
            'capacity' => 'required|integer|min:1|max:30',
            'status'   => 'required|in:activo,inactivo,mantenimiento',
            'notes'    => 'nullable|string|max:500',
        ]);

        Vehicle::create($validated);

        return redirect()->route('admin.vehicles.index')
            ->with('success', 'Vehículo registrado exitosamente.');
    }

    public function edit(Vehicle $vehicle)
    {
        return view('admin.vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'plate'    => 'required|string|max:20|unique:vehicles,plate,' . $vehicle->id,
            'brand'    => 'required|string|max:80',
            'model'    => 'required|string|max:80',
            'year'     => 'required|integer|min:2000|max:' . date('Y'),
            'capacity' => 'required|integer|min:1|max:30',
            'status'   => 'required|in:activo,inactivo,mantenimiento',
            'notes'    => 'nullable|string|max:500',
        ]);

        $vehicle->update($validated);

        return redirect()->route('admin.vehicles.index')
            ->with('success', 'Vehículo actualizado.');
    }

    public function destroy(Vehicle $vehicle)
    {
        $vehicle->delete();
        return redirect()->route('admin.vehicles.index')
            ->with('success', 'Vehículo eliminado.');
    }
}
