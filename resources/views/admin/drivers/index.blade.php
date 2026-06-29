<x-app-layout>
    <x-slot:title>Operadores / Choferes</x-slot>
    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex justify-between items-center bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
                <div>
                    <h1 class="text-xl font-black text-slate-800">👷 Operadores / Choferes</h1>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $drivers->total() }} operadores registrados</p>
                </div>
                <a href="{{ route('admin.drivers.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm">
                    ➕ Nuevo Operador
                </a>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <table class="w-full text-xs">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-5 py-3 text-left">Nombre</th>
                            <th class="px-5 py-3 text-left">DNI</th>
                            <th class="px-5 py-3 text-left">Licencia</th>
                            <th class="px-5 py-3 text-left">Email</th>
                            <th class="px-5 py-3 text-left">Estado</th>
                            <th class="px-5 py-3 text-left">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($drivers as $d)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3 font-bold text-slate-800">{{ $d->user->name }}</td>
                            <td class="px-5 py-3 font-mono text-slate-600">{{ $d->user->dni }}</td>
                            <td class="px-5 py-3 font-mono font-bold text-indigo-600">{{ $d->license_number }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $d->user->email }}</td>
                            <td class="px-5 py-3">
                                <span class="px-2 py-0.5 rounded-md font-bold text-[10px] uppercase
                                    {{ $d->status === 'activo'     ? 'bg-emerald-50 text-emerald-700' : '' }}
                                    {{ $d->status === 'inactivo'   ? 'bg-slate-100 text-slate-600' : '' }}
                                    {{ $d->status === 'suspendido' ? 'bg-rose-50 text-rose-700' : '' }}
                                ">{{ $d->status }}</span>
                            </td>
                            <td class="px-5 py-3 flex gap-2">
                                <a href="{{ route('admin.drivers.edit', $d) }}" class="text-indigo-600 hover:underline font-bold">Editar</a>
                                <form method="POST" action="{{ route('admin.drivers.destroy', $d) }}" onsubmit="return confirm('¿Eliminar este operador? También eliminará su cuenta de acceso.')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-500 hover:underline font-bold">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Sin operadores registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $drivers->links() }}</div>
        </div>
    </div>
</x-app-layout>
