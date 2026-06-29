<x-app-layout>
    <x-slot:title>{{ isset($route) ? 'Editar Ruta' : 'Nueva Ruta' }}</x-slot>

    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @endpush

    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('admin.routes.index') }}" class="text-slate-500 text-xs font-bold px-3 py-2 bg-white rounded-xl border border-slate-200 hover:bg-slate-50 transition">← Volver</a>
                <h1 class="text-xl font-black text-slate-800">{{ isset($route) ? 'Editar Ruta' : 'Nueva Ruta' }}</h1>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                <form method="POST" action="{{ isset($route) ? route('admin.routes.update', $route) : route('admin.routes.store') }}" class="space-y-5">
                    @csrf
                    @if(isset($route)) @method('PUT') @endif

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
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Nombre de la ruta *</label>
                            <input type="text" name="name" value="{{ old('name', $route->name ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Fecha programada *</label>
                            <input type="date" name="scheduled_date" value="{{ old('scheduled_date', isset($route) ? $route->scheduled_date->format('Y-m-d') : '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Hora de salida *</label>
                            <input type="time" name="start_time" value="{{ old('start_time', $route->start_time ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Hora estimada de término</label>
                            <input type="time" name="estimated_end_time" value="{{ old('estimated_end_time', $route->estimated_end_time ?? '') }}"
                                   class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Estado *</label>
                            <select name="status" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition" required>
                                @foreach(['programada','en_progreso','completada','cancelada'] as $s)
                                    <option value="{{ $s }}" {{ old('status', $route->status ?? 'programada') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Vehículo</label>
                            <select name="vehicle_id" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition">
                                <option value="">Sin asignar</option>
                                @foreach($vehicles as $v)
                                    <option value="{{ $v->id }}" {{ old('vehicle_id', $route->vehicle_id ?? '') == $v->id ? 'selected' : '' }}>
                                        {{ $v->plate }} — {{ $v->brand }} {{ $v->model }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">Operador</label>
                            <select name="driver_id" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition">
                                <option value="">Sin asignar</option>
                                @foreach($drivers as $d)
                                    <option value="{{ $d->id }}" {{ old('driver_id', $route->driver_id ?? '') == $d->id ? 'selected' : '' }}>
                                        {{ $d->user->name }} — {{ $d->license_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">Descripción</label>
                        <textarea name="description" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-indigo-500 transition resize-none">{{ old('description', $route->description ?? '') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">GeoJSON del trazo (opcional)</label>
                        <textarea name="geojson" id="geojson-input" rows="4"
                                  class="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-mono focus:outline-none focus:border-indigo-500 transition resize-none"
                                  placeholder='{"type":"FeatureCollection","features":[...]}'>{{ old('geojson', isset($route) ? json_encode($route->geojson) : '') }}</textarea>
                        <p class="text-[10px] text-slate-400 mt-1">Pega el GeoJSON exportado desde <a href="https://geojson.io" target="_blank" class="text-indigo-500 hover:underline">geojson.io</a></p>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-6 rounded-xl text-sm transition shadow-sm">
                            {{ isset($route) ? 'Actualizar Ruta' : 'Guardar Ruta' }}
                        </button>
                        <a href="{{ route('admin.routes.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 px-6 rounded-xl text-sm transition">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
