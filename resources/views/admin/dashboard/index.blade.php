<x-app-layout>
    <x-slot:title>Dashboard Admin</x-slot>

    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @endpush

    <div class="py-8 min-h-screen bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- Header --}}
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl font-black text-slate-800">Panel de Control Municipal</h1>
                    <p class="text-sm text-slate-500 mt-0.5">{{ now()->isoFormat('dddd, D [de] MMMM YYYY') }}</p>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('admin.routes.global-monitor') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm flex items-center gap-1.5">
                        📡 Monitor Global
                    </a>
                    <a href="{{ route('admin.routes.create') }}" class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm border border-slate-200 flex items-center gap-1.5">
                        ➕ Nueva Ruta
                    </a>
                </div>
            </div>

            {{-- Stats --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Flota Total</p>
                            <h3 class="text-3xl font-black text-slate-800 mt-1">{{ $stats['total_vehiculos'] }}</h3>
                            <p class="text-xs text-emerald-600 font-bold mt-1">{{ $stats['vehiculos_activos'] }} activos</p>
                        </div>
                        <span class="text-2xl">🚛</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Operadores</p>
                            <h3 class="text-3xl font-black text-slate-800 mt-1">{{ $stats['total_choferes'] }}</h3>
                            <p class="text-xs text-slate-400 font-medium mt-1">Registrados</p>
                        </div>
                        <span class="text-2xl">👷</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-100">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rutas Hoy</p>
                            <h3 class="text-3xl font-black text-slate-800 mt-1">{{ $stats['rutas_hoy'] }}</h3>
                            <p class="text-xs text-amber-600 font-bold mt-1">{{ $stats['rutas_en_progreso'] }} en curso</p>
                        </div>
                        <span class="text-2xl">📍</span>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-slate-900 to-slate-800 rounded-2xl p-5 shadow-sm text-white">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Avance</p>
                            <h3 class="text-3xl font-black mt-1">{{ $stats['porcentaje_avance'] }}%</h3>
                            <p class="text-xs text-slate-400 font-medium mt-1">{{ $stats['rutas_completadas'] }}/{{ $stats['rutas_hoy'] }} completadas</p>
                        </div>
                        <span class="text-2xl">📊</span>
                    </div>
                    <div class="mt-3 w-full bg-white/10 h-2 rounded-full overflow-hidden">
                        <div class="bg-gradient-to-r from-indigo-400 to-emerald-400 h-full rounded-full transition-all duration-700"
                             style="width: {{ $stats['porcentaje_avance'] }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Mapa + Lista --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Mapa --}}
                <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <h3 class="text-sm font-black text-slate-700">Mapa de Rutas</h3>
                            <p class="text-xs text-slate-400">Trazados GeoJSON del distrito</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="radar-badge" class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500">⚫ Radar apagado</span>
                            <button id="btn-radar" class="text-xs font-bold bg-slate-900 hover:bg-slate-700 text-white px-3 py-1.5 rounded-lg transition">
                                📡 Activar
                            </button>
                        </div>
                    </div>
                    <div id="map-dashboard" class="w-full rounded-xl border border-slate-100 overflow-hidden" style="height: 420px;"></div>
                </div>

                {{-- Últimas rutas --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col">
                    <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                        <h3 class="text-sm font-black text-slate-700">Últimas Asignaciones</h3>
                        <a href="{{ route('admin.routes.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">Ver todas →</a>
                    </div>

                    <div class="space-y-3 flex-1 overflow-y-auto">
                        @php $colores = ['#4f46e5','#10b981','#f59e0b','#ef4444','#ec4899','#06b6d4']; @endphp
                        @forelse($ultimasRutas as $ruta)
                            <a href="{{ route('admin.routes.monitor', $ruta) }}" class="flex items-center gap-3 p-3 bg-slate-50 rounded-xl hover:bg-slate-100 transition group">
                                <span class="w-2 h-10 rounded-full flex-shrink-0" style="background-color: {{ $colores[$ruta->id % 6] }}"></span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-black text-slate-700 truncate">{{ $ruta->name }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">🚛 {{ $ruta->vehicle?->plate ?? 'Sin unidad' }}</p>
                                </div>
                                <span class="text-[9px] font-black px-2 py-0.5 rounded-md uppercase flex-shrink-0
                                    {{ $ruta->status === 'en_progreso' ? 'bg-amber-50 text-amber-700' : '' }}
                                    {{ $ruta->status === 'completada'  ? 'bg-emerald-50 text-emerald-700' : '' }}
                                    {{ $ruta->status === 'programada'  ? 'bg-slate-200 text-slate-600' : '' }}
                                    {{ $ruta->status === 'cancelada'   ? 'bg-rose-50 text-rose-700' : '' }}
                                ">{{ $ruta->status }}</span>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-8">No hay rutas registradas.</p>
                        @endforelse
                    </div>

                    <div class="grid grid-cols-2 gap-2 mt-4 pt-4 border-t border-slate-100">
                        <a href="{{ route('admin.routes.create') }}" class="text-center bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold py-2 px-3 rounded-xl text-xs transition">
                            ➕ Nueva Ruta
                        </a>
                        <a href="{{ route('admin.vehicles.index') }}" class="text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 px-3 rounded-xl text-xs transition">
                            🚛 Ver Flota
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const colores = ['#4f46e5','#10b981','#f59e0b','#ef4444','#ec4899','#06b6d4','#8b5cf6','#f97316'];
        const map = L.map('map-dashboard').setView([-13.5319, -71.9675], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
        setTimeout(() => map.invalidateSize(), 300);

        const bounds = L.latLngBounds();
        let rutasPintadas = 0;

        // Pintar GeoJSON de todas las rutas
        @foreach($rutasConGeo as $r)
            try {
                const geo_{{ $r->id }} = {!! json_encode($r->geojson) !!};
                if (geo_{{ $r->id }}) {
                    const layer = L.geoJSON(geo_{{ $r->id }}, {
                        style: () => ({ color: colores[{{ $r->id % 8 }}], weight: 4, opacity: 0.6 })
                    }).addTo(map);
                    layer.bindPopup('<b>{{ addslashes($r->name) }}</b><br>{{ $r->vehicle?->plate ?? "Sin unidad" }}');
                    bounds.extend(layer.getBounds());
                    rutasPintadas++;
                }
            } catch(e) {}
        @endforeach

        if (rutasPintadas > 0) map.fitBounds(bounds, { padding: [20, 20] });

        // Radar de flota
        const btnRadar    = document.getElementById('btn-radar');
        const badge       = document.getElementById('radar-badge');
        const markers     = L.layerGroup().addTo(map);
        const truckMap    = {};
        let isActive      = false;
        let interval      = null;
        let fleetChannel  = null;

        function renderTruck(t) {
            if (truckMap[t.route_id]) {
                truckMap[t.route_id].setLatLng([t.latitude, t.longitude]);
            } else {
                const m = L.circleMarker([t.latitude, t.longitude], {
                    radius: 9, fillColor: t.color, color: '#fff', weight: 2, fillOpacity: 0.95
                }).bindPopup(`<b>${t.routeName}</b><br>Placa: ${t.plate}<br>Operador: ${t.driver}<br><b>${t.speed} km/h</b>`);
                markers.addLayer(m);
                truckMap[t.route_id] = m;
            }
        }

        function poll() {
            if (!isActive) return;
            fetch('{{ route("admin.routes.all-gps") }}')
                .then(r => r.json())
                .then(d => {
                    if (!isActive || !d.success) return;
                    d.trucks.forEach(renderTruck);
                    badge.className = 'text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700';
                    badge.textContent = `🟢 ${d.trucks.length} en vivo`;
                    if (d.trucks.length === 0) {
                        badge.className = 'text-[10px] font-bold px-2.5 py-1 rounded-full bg-amber-50 text-amber-700';
                        badge.textContent = '🔍 Sin señal';
                    }
                });
        }

        btnRadar.onclick = function() {
            if (!isActive) {
                isActive = true;
                btnRadar.textContent = '🛑 Apagar';
                btnRadar.className = 'text-xs font-bold bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg transition';
                badge.textContent = '🔍 Escaneando...';

                if (window.Echo) {
                    fleetChannel = window.Echo.channel('gps.fleet')
                        .listen('.location.updated', e => {
                            if (!isActive) return;
                            renderTruck({ route_id: e.route_id, routeName: 'Ruta #'+e.route_id, plate: e.plate||'S/P', driver: 'Operador', latitude: parseFloat(e.latitude), longitude: parseFloat(e.longitude), speed: e.speed||0, color: colores[e.route_id % 8] });
                            badge.className = 'text-[10px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700';
                            badge.textContent = '🟢 En vivo (WebSocket)';
                        });
                }
                poll();
                interval = setInterval(poll, 5000);
            } else {
                isActive = false;
                if (fleetChannel) window.Echo?.leaveChannel('gps.fleet');
                clearInterval(interval);
                markers.clearLayers();
                Object.keys(truckMap).forEach(k => delete truckMap[k]);
                btnRadar.textContent = '📡 Activar';
                btnRadar.className = 'text-xs font-bold bg-slate-900 hover:bg-slate-700 text-white px-3 py-1.5 rounded-lg transition';
                badge.className = 'text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500';
                badge.textContent = '⚫ Radar apagado';
            }
        };
    });
    </script>
    @endpush
</x-app-layout>
