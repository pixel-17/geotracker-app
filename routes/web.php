<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DriverController;
use App\Http\Controllers\Admin\RouteController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Operator\GpsController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// =============================================
// 🌍 PÚBLICAS — Sin autenticación
// =============================================

Route::get('/', fn() => view('welcome'))->name('home');

Route::get('/monitoreo', [PublicController::class, 'index'])->name('vecino.index');

// APIs para el mapa del vecino
Route::prefix('api/publico')->name('publico.')->group(function () {
    Route::post('/buscar',          [PublicController::class, 'buscarPorTexto'])->name('buscar');
    Route::post('/buscar-cercano',  [PublicController::class, 'buscarCercano'])->name('buscar-cercano');
    Route::get('/ruta/{routeId}/posicion', [PublicController::class, 'ultimaPosicion'])->name('posicion');
});

// =============================================
// 🔒 AUTENTICADAS
// =============================================

Route::middleware(['auth'])->group(function () {

    // Redirección inteligente por rol
    Route::get('/dashboard', function () {
        if (auth()->user()->hasRole('operador')) {
            return redirect()->route('operator.dashboard');
        }
        return redirect()->route('admin.dashboard');
    })->name('dashboard');

    // =============================================
    // 🛡️ ADMINISTRADOR — Spatie middleware
    // =============================================
    Route::middleware(['role:administrador'])->prefix('admin')->name('admin.')->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('vehicles', VehicleController::class);
        Route::resource('drivers',  DriverController::class);
        Route::resource('routes',   RouteController::class)->except(['show']);
        Route::get('/routes/{route}', [RouteController::class, 'show'])->name('routes.show');

        // Monitoreo GPS
        Route::get('/routes/{route}/monitor',   [RouteController::class, 'monitor'])->name('routes.monitor');
        Route::get('/routes/{route}/last-gps',  [RouteController::class, 'lastGps'])->name('routes.last-gps');
        Route::get('/monitor-global',            [RouteController::class, 'monitorGlobal'])->name('routes.global-monitor');
        Route::get('/api/all-last-gps',          [RouteController::class, 'allLastGps'])->name('routes.all-gps');
    });

    // =============================================
    // 🚚 OPERADOR — Spatie middleware
    // =============================================
    Route::middleware(['role:operador'])->prefix('operador')->name('operator.')->group(function () {
        Route::get('/dashboard',              [GpsController::class, 'dashboard'])->name('dashboard');
        Route::get('/ruta/{route}/mapa',      [GpsController::class, 'mapa'])->name('mapa');
        Route::post('/ruta/{route}/iniciar',  [GpsController::class, 'iniciarRuta'])->name('iniciar');
        Route::post('/gps/guardar',           [GpsController::class, 'guardarGps'])->name('gps.guardar');
    });

});

// Auth routes generadas por Breeze
require __DIR__ . '/auth.php';
