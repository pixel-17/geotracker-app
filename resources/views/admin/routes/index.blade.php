<x-app-layout>
    <x-slot:title>Rutas</x-slot>
    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex justify-between items-center bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
                <div>
                    <h1 class="text-xl font-black text-slate-800">📍 Rutas de Recolección</h1>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $routes->total() }} rutas registradas</p>
                </div>
                <a href="{{ route('admin.routes.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm">
                    ➕ Nueva Ruta
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left">Nombre</th>
                            <th class="px-5 py-3 text-left">Fecha</th>
                            <th class="px-5 py-3 text-left">Vehículo</th>
                            <th class="px-5 py-3 text-left">Operador</th>
                            <th class="px-5 py-3 text-left">Estado</th>
                            <th class="px-5 py-3 text-left">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($routes as $r)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3 font-bold text-slate-800">{{ $r->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $r->scheduled_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-3 font-mono font-bold text-indigo-600">{{ $r->vehicle?->plate ?? '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $r->driver?->user?->name ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-md font-bold text-[10px] uppercase
                                    {{ $r->status === 'en_progreso' ? 'bg-amber-50 text-amber-700' : '' }}
                                    {{ $r->status === 'completada'  ? 'bg-emerald-50 text-emerald-700' : '' }}
                                    {{ $r->status === 'programada'  ? 'bg-slate-100 text-slate-600' : '' }}
                                    {{ $r->status === 'cancelada'   ? 'bg-rose-50 text-rose-700' : '' }}
                                ">{{ $r->status }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex gap-2">
                                    <a href="{{ route('admin.routes.monitor', $r) }}" class="text-emerald-600 hover:underline font-bold">📡</a>
                                    <a href="{{ route('admin.routes.edit', $r) }}" class="text-indigo-600 hover:underline font-bold">Editar</a>
                                    <form method="POST" action="{{ route('admin.routes.destroy', $r) }}" onsubmit="return confirm('¿Eliminar esta ruta?')">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-500 hover:underline font-bold">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Sin rutas registradas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $routes->links() }}</div>
        </div>
    </div>
</x-app-layout>
