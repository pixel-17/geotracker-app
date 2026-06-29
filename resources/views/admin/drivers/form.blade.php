<x-app-layout>
    <x-slot:title>{{ isset($driver) ? 'Editar Operador' : 'Nuevo Operador' }}</x-slot>
    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('admin.drivers.index') }}" class="text-slate-500 hover:text-slate-700 text-xs font-bold px-3 py-2 bg-white rounded-xl border border-slate-200 hover:bg-slate-50 transition">← Volver</a>
                <h1 class="text-xl font-black text-slate-800">{{ isset($driver) ? 'Editar Operador' : 'Nuevo Operador' }}</h1>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <form method="POST" action="{{ isset($driver) ? route('admin.drivers.update', $driver) : route('admin.drivers.store') }}" class="space-y-5">
                    @csrf
                    @if(isset($driver)) @method('PUT') @endif

                    @if($errors->any())
                        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4">
                            <ul class="space-y-1">
                                @foreach($errors->all() as $e)
                                    <li class="text-xs text-rose-700 font-medium">• {{ $e }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <p class="text-xs text-slate-500 bg-slate-50 rounded-xl p-3 border border-slate-200">
                        💡 La contraseña inicial del operador será su <strong>número de DNI</strong>.
                    </p>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Nombre completo *</label>
                            <input type="text" name="name" value="{{ old('name', $driver->user->name ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        @if(!isset($driver))
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">DNI *</label>
                            <input type="text" name="dni" value="{{ old('dni') }}" maxlength="20"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        @endif
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Email *</label>
                            <input type="email" name="email" value="{{ old('email', $driver->user->email ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Teléfono</label>
                            <input type="text" name="phone" value="{{ old('phone', $driver->user->phone ?? '') }}" maxlength="15"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">N° Licencia *</label>
                            <input type="text" name="license_number" value="{{ old('license_number', $driver->license_number ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm font-mono focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Estado *</label>
                            <select name="status" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                                @foreach(['activo','inactivo','suspendido'] as $s)
                                    <option value="{{ $s }}" {{ old('status', $driver->status ?? 'activo') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-6 rounded-xl text-sm transition shadow-sm">
                            {{ isset($driver) ? 'Actualizar' : 'Crear Operador' }}
                        </button>
                        <a href="{{ route('admin.drivers.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 px-6 rounded-xl text-sm transition">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
