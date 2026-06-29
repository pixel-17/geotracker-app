<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'EcoRastreo' }} — Municipalidad Santiago</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

    {{-- Navegación --}}
    <nav class="bg-white border-b border-slate-200 shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-14">
                <div class="flex items-center gap-3">
                    <span class="text-xl">🛰️</span>
                    <span class="font-black text-slate-800 text-sm tracking-tight">EcoRastreo</span>
                    <span class="hidden sm:inline text-[10px] text-slate-400 font-medium uppercase tracking-wider">Municipalidad Santiago</span>
                </div>

                <div class="flex items-center gap-2">
                    @auth
                        @role('administrador')
                        <a href="{{ route('admin.dashboard') }}" class="text-xs font-bold text-slate-600 hover:text-indigo-600 px-3 py-1.5 rounded-lg hover:bg-indigo-50 transition">Panel</a>
                        <a href="{{ route('admin.routes.index') }}" class="text-xs font-bold text-slate-600 hover:text-indigo-600 px-3 py-1.5 rounded-lg hover:bg-indigo-50 transition">Rutas</a>
                        <a href="{{ route('admin.vehicles.index') }}" class="text-xs font-bold text-slate-600 hover:text-indigo-600 px-3 py-1.5 rounded-lg hover:bg-indigo-50 transition">Flota</a>
                        <a href="{{ route('admin.drivers.index') }}" class="text-xs font-bold text-slate-600 hover:text-indigo-600 px-3 py-1.5 rounded-lg hover:bg-indigo-50 transition">Operadores</a>
                        <a href="{{ route('admin.routes.global-monitor') }}" class="text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1.5 rounded-lg transition">📡 Monitor</a>
                        @endrole

                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button class="text-xs text-slate-500 hover:text-rose-600 px-2 py-1.5 rounded-lg hover:bg-rose-50 transition font-medium">Salir</button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- Flash messages --}}
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
             class="fixed top-16 right-4 z-50 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold px-4 py-3 rounded-xl shadow-lg flex items-center gap-2">
            ✓ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
             class="fixed top-16 right-4 z-50 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold px-4 py-3 rounded-xl shadow-lg">
            ⚠ {{ session('error') }}
        </div>
    @endif

    {{-- Contenido --}}
    <main>
        {{ $slot }}
    </main>

    @stack('scripts')
</body>
</html>
