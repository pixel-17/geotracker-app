<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DriverController extends Controller
{
    public function index()
    {
        $drivers = Driver::with('user')->paginate(15);
        return view('admin.drivers.index', compact('drivers'));
    }

    public function create()
    {
        return view('admin.drivers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'dni'            => 'required|string|max:20|unique:users,dni',
            'email'          => 'required|email|max:255|unique:users,email',
            'phone'          => 'nullable|string|max:15',
            'license_number' => 'required|string|max:50|unique:drivers,license_number',
            'status'         => 'required|in:activo,inactivo,suspendido',
        ]);

        DB::transaction(function () use ($request) {
            $user = User::create([
                'name'     => $request->name,
                'dni'      => $request->dni,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'password' => Hash::make($request->dni), // Contraseña inicial = DNI
            ]);

            $user->assignRole('operador'); // Spatie — limpio y sin ambigüedad

            Driver::create([
                'user_id'        => $user->id,
                'license_number' => $request->license_number,
                'status'         => $request->status,
            ]);
        });

        return redirect()->route('admin.drivers.index')
            ->with('success', 'Operador creado. Contraseña inicial: su DNI.');
    }

    public function edit(Driver $driver)
    {
        $driver->load('user');
        return view('admin.drivers.edit', compact('driver'));
    }

    public function update(Request $request, Driver $driver)
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|max:255|unique:users,email,' . $driver->user_id,
            'phone'          => 'nullable|string|max:15',
            'license_number' => 'required|string|max:50|unique:drivers,license_number,' . $driver->id,
            'status'         => 'required|in:activo,inactivo,suspendido',
        ]);

        DB::transaction(function () use ($request, $driver) {
            $driver->user->update([
                'name'  => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            $driver->update([
                'license_number' => $request->license_number,
                'status'         => $request->status,
            ]);
        });

        return redirect()->route('admin.drivers.index')
            ->with('success', 'Operador actualizado.');
    }

    public function destroy(Driver $driver)
    {
        DB::transaction(function () use ($driver) {
            $driver->delete();
            $driver->user->delete();
        });

        return redirect()->route('admin.drivers.index')
            ->with('success', 'Operador eliminado.');
    }
}
