<x-app-layout>
    <x-slot:title>{{ isset($vehicle) ? 'Editar Vehículo' : 'Nuevo Vehículo' }}</x-slot>
    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('admin.vehicles.index') }}" class="text-slate-500 hover:text-slate-700 text-xs font-bold px-3 py-2 bg-white rounded-xl border border-slate-200 hover:bg-slate-50 transition">
                    ← Volver
                </a>
                <h1 class="text-xl font-black text-slate-800">{{ isset($vehicle) ? 'Editar Vehículo' : 'Nuevo Vehículo' }}</h1>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <form method="POST" action="{{ isset($vehicle) ? route('admin.vehicles.update', $vehicle) : route('admin.vehicles.store') }}" class="space-y-5">
                    @csrf
                    @if(isset($vehicle)) @method('PUT') @endif

                    @if($errors->any())
                        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4">
                            <ul class="space-y-1">
                                @foreach($errors->all() as $e)
                                    <li class="text-xs text-rose-700 font-medium">• {{ $e }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Placa *</label>
                            <input type="text" name="plate" value="{{ old('plate', $vehicle->plate ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition font-mono uppercase" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Estado *</label>
                            <select name="status" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                                @foreach(['activo','inactivo','mantenimiento'] as $s)
                                    <option value="{{ $s }}" {{ old('status', $vehicle->status ?? 'activo') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Marca *</label>
                            <input type="text" name="brand" value="{{ old('brand', $vehicle->brand ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Modelo *</label>
                            <input type="text" name="model" value="{{ old('model', $vehicle->model ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Año *</label>
                            <input type="number" name="year" value="{{ old('year', $vehicle->year ?? date('Y')) }}"
                                   min="2000" max="{{ date('Y') + 1 }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Capacidad (ton) *</label>
                            <input type="number" name="capacity" value="{{ old('capacity', $vehicle->capacity ?? '') }}"
                                   min="1" max="30"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Notas</label>
                        <textarea name="notes" rows="3" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition resize-none">{{ old('notes', $vehicle->notes ?? '') }}</textarea>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-6 rounded-xl text-sm transition shadow-sm">
                            {{ isset($vehicle) ? 'Actualizar' : 'Guardar Vehículo' }}
                        </button>
                        <a href="{{ route('admin.vehicles.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 px-6 rounded-xl text-sm transition">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
