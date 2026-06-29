<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mapa — {{ $route->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        html, body { margin: 0; padding: 0; height: 100%; background: #0b1329; }
        #map-full { position: fixed; inset: 0; z-index: 1; }
        .overlay-card { position: fixed; z-index: 1000; bottom: 20px; left: 50%; transform: translateX(-50%); width: calc(100% - 32px); max-width: 400px; }
    </style>
</head>
<body>
    <div id="map-full"></div>

    <div class="overlay-card">
        <div class="bg-slate-900/95 backdrop-blur-md rounded-2xl border border-slate-700 p-4 shadow-2xl">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-[9px] font-black text-indigo-400 uppercase tracking-widest">{{ $route->vehicle?->plate ?? 'Sin placa' }}</p>
                    <h2 class="text-sm font-black text-white mt-0.5">{{ $route->name }}</h2>
                </div>
                <a href="{{ route('operator.dashboard') }}" class="bg-slate-800 text-slate-400 text-[10px] font-bold px-2.5 py-1.5 rounded-lg border border-slate-700 hover:bg-slate-700 transition">
                    ← Volver
                </a>
            </div>
            <div class="flex items-center gap-2">
                <span id="map-status" class="flex-1 text-center text-[10px] font-black py-2 px-3 rounded-xl bg-slate-800 text-slate-400">
                    Sin señal activa
                </span>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const map = L.map('map-full', { zoomControl: true, attributionControl: false })
                     .setView([-13.5319, -71.9675], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

        @if($route->geojson)
        try {
            const geo = {!! json_encode($route->geojson) !!};
            const lyr = L.geoJSON(geo, { style: () => ({ color: '#4f46e5', weight: 6, opacity: 0.7 }) }).addTo(map);
            map.fitBounds(lyr.getBounds());
        } catch(e) {}
        @endif

        const status = document.getElementById('map-status');
        const routeId = {{ $route->id }};
        let marker = null;

        function poll() {
            fetch(`/admin/routes/${routeId}/last-gps`)
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        const lat = parseFloat(d.latitude);
                        const lng = parseFloat(d.longitude);
                        if (!marker) {
                            marker = L.circleMarker([lat, lng], {
                                radius: 10, fillColor: '#3b82f6', color: '#fff', weight: 2, fillOpacity: 0.95
                            }).addTo(map);
                        } else { marker.setLatLng([lat, lng]); }
                        map.panTo([lat, lng]);
                        status.className = 'flex-1 text-center text-[10px] font-black py-2 px-3 rounded-xl bg-emerald-900/50 text-emerald-400';
                        status.textContent = `🟢 GPS Activo — ${d.speed ?? 0} km/h`;
                    } else {
                        status.className = 'flex-1 text-center text-[10px] font-black py-2 px-3 rounded-xl bg-amber-900/30 text-amber-400';
                        status.textContent = '🔍 Esperando señal GPS...';
                    }
                })
                .catch(() => {
                    status.textContent = '⚠️ Sin conexión';
                });
        }

        poll();
        setInterval(poll, 4000);
    });
    </script>
</body>
</html>
