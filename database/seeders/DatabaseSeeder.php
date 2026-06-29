<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- ROLES (Spatie) ----
        $rolAdmin    = Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $rolOperador = Role::firstOrCreate(['name' => 'operador',      'guard_name' => 'web']);

        // ---- ADMINISTRADOR ----
        $admin = User::firstOrCreate(
            ['email' => 'admin@santiago.gob.pe'],
            [
                'name'              => 'Administrador Municipal',
                'dni'               => '00000001',
                'phone'             => '984000001',
                'email_verified_at' => now(),
                'password'          => Hash::make('admin1234'),
            ]
        );
        $admin->assignRole($rolAdmin);

        // ---- VEHÍCULOS DE PRUEBA ----
        $vehiculos = [
            ['plate' => 'ABC-001', 'brand' => 'Mercedes-Benz', 'model' => 'Atego 1725', 'year' => 2019, 'capacity' => 8,  'status' => 'activo'],
            ['plate' => 'DEF-002', 'brand' => 'Volvo',          'model' => 'FE 280',    'year' => 2020, 'capacity' => 10, 'status' => 'activo'],
            ['plate' => 'GHI-003', 'brand' => 'Scania',         'model' => 'P320',      'year' => 2018, 'capacity' => 12, 'status' => 'activo'],
        ];

        foreach ($vehiculos as $v) {
            Vehicle::firstOrCreate(['plate' => $v['plate']], $v);
        }

        // ---- OPERADORES DE PRUEBA ----
        $operadores = [
            ['name' => 'Juan Quispe Mamani',    'dni' => '12345678', 'email' => 'juan@santiago.gob.pe',  'phone' => '984100001', 'license' => 'B-IIc-001'],
            ['name' => 'Pedro Huanca Ccori',    'dni' => '87654321', 'email' => 'pedro@santiago.gob.pe', 'phone' => '984100002', 'license' => 'B-IIc-002'],
            ['name' => 'Carlos Ttito Condori',  'dni' => '11223344', 'email' => 'carlos@santiago.gob.pe','phone' => '984100003', 'license' => 'B-IIc-003'],
        ];

        foreach ($operadores as $op) {
            $user = User::firstOrCreate(
                ['email' => $op['email']],
                [
                    'name'              => $op['name'],
                    'dni'               => $op['dni'],
                    'phone'             => $op['phone'],
                    'email_verified_at' => now(),
                    'password'          => Hash::make($op['dni']), // Contraseña inicial = DNI
                ]
            );
            $user->assignRole($rolOperador);

            Driver::firstOrCreate(
                ['user_id' => $user->id],
                ['license_number' => $op['license'], 'status' => 'activo']
            );
        }

        $this->command->info('✓ Seeder completado.');
        $this->command->info('  Admin: admin@santiago.gob.pe / admin1234');
        $this->command->info('  Operadores: email / DNI como contraseña');
    }
}