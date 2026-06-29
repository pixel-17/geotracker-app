<x-app-layout>
    <x-slot:title>Monitor — {{ $route->name }}</x-slot>

    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    @endpush

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="flex justify-between items-center bg-white p-5 rounded-2xl shadow-sm border border-slate-100">
                <div>
                    <h1 class="text-xl font-black text-slate-800">📡 Monitor — {{ $route->name }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Seguimiento GPS en tiempo real</p>
                </div>
                <div class="flex items-center gap-2">
                    <span id="gps-status" class="text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600">⚫ Radar apagado</span>
                    <button id="btn-radar" class="text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-xl transition">
                        📡 Conectar
                    </button>
                    <a href="{{ route('admin.dashboard') }}" class="text-xs text-slate-500 hover:text-slate-700 px-3 py-2 rounded-xl hover:bg-slate-100 transition">← Volver</a>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

                {{-- Panel info --}}
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-100 space-y-4 h-fit">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider border-b pb-2">Detalles</h3>

                    <div class="space-y-3 text-xs">
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[10px]">Vehículo</p>
                            <p class="font-black text-slate-800 mt-0.5">{{ $route->vehicle?->plate ?? 'Sin placa' }}</p>
                            <p class="text-slate-500">{{ $route->vehicle?->brand }} {{ $route->vehicle?->model }}</p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[10px]">Operador</p>
                            <p class="font-black text-slate-800 mt-0.5">{{ $route->driver?->user?->name ?? 'No asignado' }}</p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[10px]">Horario</p>
                            <p class="font-black text-slate-800 mt-0.5">{{ $route->start_time }} hrs</p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[10px]">Estado</p>
                            <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md font-bold text-[10px] uppercase
                                {{ $route->status === 'en_progreso' ? 'bg-amber-50 text-amber-700' : '' }}
                                {{ $route->status === 'programada'  ? 'bg-slate-100 text-slate-600' : '' }}
                                {{ $route->status === 'completada'  ? 'bg-emerald-50 text-emerald-700' : '' }}
                            ">{{ $route->status }}</span>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[10px]">Velocidad</p>
                            <p class="font-black text-slate-800 mt-0.5" id="speed-display">— km/h</p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[10px]">Modo conexión</p>
                            <p class="font-medium text-slate-600 mt-0.5 text-[10px]" id="connection-mode">—</p>
                        </div>
                    </div>
                </div>

                {{-- Mapa --}}
                <div class="lg:col-span-3 bg-white p-4 rounded-2xl shadow-sm border border-slate-100">
                    <div id="map-monitor" class="w-full rounded-xl border border-slate-100 overflow-hidden" style="height: 520px;"></div>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const routeId = {{ $route->id }};

        const map = L.map('map-monitor').setView([-13.5319, -71.9675], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

        @if($route->geojson)
        try {
            const geo = {!! json_encode($route->geojson) !!};
            const routeLayer = L.geoJSON(geo, { style: () => ({ color: '#4f46e5', weight: 6, opacity: 0.7 }) }).addTo(map);
            map.fitBounds(routeLayer.getBounds());
        } catch(e) {}
        @endif

        const btnRadar    = document.getElementById('btn-radar');
        const badge       = document.getElementById('gps-status');
        const speedEl     = document.getElementById('speed-display');
        const modeEl      = document.getElementById('connection-mode');
        let truckMarker   = null;
        let isActive      = false;
        let interval      = null;
        let echoChannel   = null;
        let usingWS       = false;

        function renderTruck(lat, lng, speed) {
            speedEl.textContent = speed ? `${speed} km/h` : '—';
            if (!truckMarker) {
                truckMarker = L.circleMarker([lat, lng], {
                    radius: 11, fillColor: '#4f46e5', color: '#fff', weight: 2, fillOpacity: 0.95
                }).addTo(map).bindPopup('📍 Camión en vivo');
            } else {
                truckMarker.setLatLng([lat, lng]);
            }
            map.panTo([lat, lng]);
            badge.className = 'text-xs font-bold px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700';
            badge.textContent = '🟢 En vivo';
        }

        function poll() {
            if (!isActive) return;
            fetch(`{{ route('admin.routes.last-gps', '') }}/${routeId}`)
                .then(r => r.json())
                .then(d => {
                    if (!isActive) return;
                    if (d.success) {
                        renderTruck(parseFloat(d.latitude), parseFloat(d.longitude), d.speed);
                    } else {
                        if (!usingWS) {
                            badge.className = 'text-xs font-bold px-3 py-1.5 rounded-xl bg-amber-50 text-amber-700';
                            badge.textContent = '🔍 Sin señal';
                        }
                    }
                })
                .catch(() => { if (!usingWS) apagar(); });
        }

        function apagar() {
            isActive = false;
            usingWS  = false;
            if (echoChannel) window.Echo?.leaveChannel('gps.route.' + routeId);
            clearInterval(interval);
            if (truckMarker) { map.removeLayer(truckMarker); truckMarker = null; }
            btnRadar.textContent = '📡 Conectar';
            btnRadar.className   = 'text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-xl transition';
            badge.className      = 'text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-600';
            badge.textContent    = '⚫ Radar apagado';
            speedEl.textContent  = '— km/h';
            modeEl.textContent   = '—';
        }

        btnRadar.onclick = function() {
            if (isActive) { apagar(); return; }

            isActive = true;
            btnRadar.textContent = '🛑 Detener';
            btnRadar.className   = 'text-xs font-bold bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-xl transition';
            badge.textContent    = '🔍 Conectando...';

            if (window.Echo) {
                try {
                    echoChannel = window.Echo.channel('gps.route.' + routeId)
                        .listen('.location.updated', e => {
                            if (!isActive) return;
                            renderTruck(parseFloat(e.latitude), parseFloat(e.longitude), e.speed);
                        });
                    usingWS = true;
                    modeEl.textContent = '⚡ WebSocket (Reverb)';
                    // Polling de respaldo ligero cada 15s
                    interval = setInterval(poll, 15000);
                    poll();
                    return;
                } catch(e) {}
            }

            modeEl.textContent = '⚠️ Polling HTTP (Reverb no conectó)';
            poll();
            interval = setInterval(poll, 4000);
        };
    });
    </script>
    @endpush
</x-app-layout>
