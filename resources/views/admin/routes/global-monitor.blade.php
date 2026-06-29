<x-app-layout>
    <x-slot:title>Monitor Global — Flota</x-slot>

    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @endpush

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-5 rounded-2xl shadow-sm border border-slate-100 gap-4">
                <div>
                    <h1 class="text-xl font-black text-slate-800">🗺️ Monitor Global — Flota Municipal</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        <span class="font-bold text-indigo-600">{{ $routes->count() }}</span> rutas programadas para hoy
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span id="badge-global" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600">⚫ Radar apagado</span>
                    <button id="btn-radar" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm">
                        📡 Escanear flota
                    </button>
                    <a href="{{ route('admin.dashboard') }}" class="text-xs text-slate-500 hover:text-slate-700 px-3 py-2 rounded-xl hover:bg-slate-100 transition">← Panel</a>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                <div id="map-global" class="w-full rounded-xl border border-slate-100 overflow-hidden" style="height: 600px;"></div>
            </div>

            {{-- Tabla de rutas activas --}}
            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="text-sm font-black text-slate-700">Rutas del Día</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3 text-left">Ruta</th>
                                <th class="px-5 py-3 text-left">Vehículo</th>
                                <th class="px-5 py-3 text-left">Operador</th>
                                <th class="px-5 py-3 text-left">Horario</th>
                                <th class="px-5 py-3 text-left">Estado</th>
                                <th class="px-5 py-3 text-left">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($routes as $r)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-5 py-3 font-bold text-slate-800">{{ $r->name }}</td>
                                <td class="px-5 py-3 font-mono text-indigo-600 font-bold">{{ $r->vehicle?->plate ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $r->driver?->user?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $r->start_time }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-md font-bold text-[10px] uppercase
                                        {{ $r->status === 'en_progreso' ? 'bg-amber-50 text-amber-700' : '' }}
                                        {{ $r->status === 'completada'  ? 'bg-emerald-50 text-emerald-700' : '' }}
                                        {{ $r->status === 'programada'  ? 'bg-slate-100 text-slate-600' : '' }}
                                        {{ $r->status === 'cancelada'   ? 'bg-rose-50 text-rose-700' : '' }}
                                    ">{{ $r->status }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.routes.monitor', $r) }}" class="text-indigo-600 hover:underline font-bold">Monitor →</a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-slate-400">Sin rutas para hoy.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const colores = ['#4f46e5','#10b981','#f59e0b','#ef4444','#ec4899','#06b6d4','#8b5cf6','#f97316'];

        const map = L.map('map-global').setView([-13.5319, -71.9675], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

        const bounds = L.latLngBounds();
        let contadorGeo = 0;

        @foreach($routes as $r)
        @if($r->geojson)
        try {
            const geo_{{ $r->id }} = {!! json_encode($r->geojson) !!};
            if (geo_{{ $r->id }}) {
                const lyr = L.geoJSON(geo_{{ $r->id }}, {
                    style: () => ({ color: colores[{{ $r->id % 8 }}], weight: 4, opacity: 0.5, dashArray: '{{ $r->status === "programada" ? "6,4" : "none" }}' })
                }).addTo(map).bindPopup('<b>{{ addslashes($r->name) }}</b><br>{{ $r->vehicle?->plate ?? "Sin unidad" }}<br><span style="color:{{ $r->status === "en_progreso" ? "#f59e0b" : "#64748b" }}">{{ $r->status }}</span>');
                bounds.extend(lyr.getBounds());
                contadorGeo++;
            }
        } catch(e) {}
        @endif
        @endforeach

        if (contadorGeo > 0) map.fitBounds(bounds, { padding: [20, 20] });

        const btnRadar    = document.getElementById('btn-radar');
        const badge       = document.getElementById('badge-global');
        const markers     = L.layerGroup().addTo(map);
        const truckMap    = {};
        let isActive      = false;
        let interval      = null;
        let fleetChannel  = null;

        function render(t) {
            if (truckMap[t.route_id]) {
                truckMap[t.route_id].setLatLng([t.latitude, t.longitude]);
                truckMap[t.route_id].setPopupContent(
                    `<b style="color:${t.color}">${t.routeName}</b><br>Placa: ${t.plate}<br>Operador: ${t.driver}<br><b>${t.speed ?? 0} km/h</b>`
                );
            } else {
                const m = L.circleMarker([t.latitude, t.longitude], {
                    radius: 10, fillColor: t.color, color: '#fff', weight: 2, fillOpacity: 0.95
                }).bindPopup(`<b style="color:${t.color}">${t.routeName}</b><br>Placa: ${t.plate}<br>Operador: ${t.driver}<br><b>${t.speed ?? 0} km/h</b>`);
                markers.addLayer(m);
                truckMap[t.route_id] = m;
            }
        }

        function setBadge(type, text) {
            const cls = {
                live:   'text-xs font-bold px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700',
                search: 'text-xs font-bold px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700 animate-pulse',
                off:    'text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600',
            };
            badge.className   = cls[type] || cls.off;
            badge.textContent = text;
        }

        function poll() {
            if (!isActive) return;
            fetch('{{ route("admin.routes.all-gps") }}')
                .then(r => r.json())
                .then(d => {
                    if (!isActive || !d.success) return;
                    d.trucks.forEach(render);
                    setBadge(d.trucks.length > 0 ? 'live' : 'search',
                             d.trucks.length > 0 ? `🟢 ${d.trucks.length} camión(es) activo(s)` : '🔍 Sin señal activa');
                });
        }

        btnRadar.onclick = function() {
            if (!isActive) {
                isActive = true;
                btnRadar.textContent = '🛑 Detener';
                btnRadar.className   = 'bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm';
                setBadge('search', '🔍 Escaneando...');

                if (window.Echo) {
                    try {
                        fleetChannel = window.Echo.channel('gps.fleet')
                            .listen('.location.updated', e => {
                                if (!isActive) return;
                                render({ route_id: e.route_id, routeName: 'Ruta #'+e.route_id, plate: e.plate||'S/P', driver: 'Operador', latitude: parseFloat(e.latitude), longitude: parseFloat(e.longitude), speed: e.speed||0, color: colores[e.route_id % 8] });
                                setBadge('live', `🟢 En vivo (WebSocket)`);
                            });
                    } catch(e) {}
                }

                poll();
                interval = setInterval(poll, 5000);
            } else {
                isActive = false;
                if (fleetChannel) window.Echo?.leaveChannel('gps.fleet');
                clearInterval(interval);
                markers.clearLayers();
                Object.keys(truckMap).forEach(k => delete truckMap[k]);
                btnRadar.textContent = '📡 Escanear flota';
                btnRadar.className   = 'bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm';
                setBadge('off', '⚫ Radar apagado');
            }
        };
    });
    </script>
    @endpush
</x-app-layout>
