<x-app-layout>
    <x-slot:title>Flota de Vehículos</x-slot>
    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex justify-between items-center bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
                <div>
                    <h1 class="text-xl font-black text-slate-800">🚛 Flota de Vehículos</h1>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $vehicles->total() }} vehículos registrados</p>
                </div>
                <a href="{{ route('admin.vehicles.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm">
                    ➕ Nuevo Vehículo
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left">Placa</th>
                            <th class="px-5 py-3 text-left">Marca / Modelo</th>
                            <th class="px-5 py-3 text-left">Año</th>
                            <th class="px-5 py-3 text-left">Capacidad</th>
                            <th class="px-5 py-3 text-left">Estado</th>
                            <th class="px-5 py-3 text-left">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($vehicles as $v)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3 font-mono font-black text-indigo-600">{{ $v->plate }}</td>
                            <td class="px-5 py-3 font-bold text-slate-800">{{ $v->brand }} {{ $v->model }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $v->year }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $v->capacity }} ton</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-md font-bold text-[10px] uppercase
                                    {{ $v->status === 'activo'       ? 'bg-emerald-50 text-emerald-700' : '' }}
                                    {{ $v->status === 'inactivo'     ? 'bg-slate-100 text-slate-600' : '' }}
                                    {{ $v->status === 'mantenimiento'? 'bg-amber-50 text-amber-700' : '' }}
                                ">{{ $v->status }}</span>
                            </td>
                            <td class="px-5 py-3 flex gap-2">
                                <a href="{{ route('admin.vehicles.edit', $v) }}" class="text-indigo-600 hover:underline font-bold">Editar</a>
                                <form method="POST" action="{{ route('admin.vehicles.destroy', $v) }}" onsubmit="return confirm('¿Eliminar este vehículo?')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-500 hover:underline font-bold">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Sin vehículos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $vehicles->links() }}</div>
        </div>
    </div>
</x-app-layout>
