<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>EcoRastreo — Panel Operador</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .leaflet-container { z-index: 1 !important; }
        .pulse-live { animation: pulse-gps 1.8s infinite; }
        @keyframes pulse-gps {
            0%, 100% { box-shadow: 0 0 0 0 rgba(16,185,129,0.5); }
            50%       { box-shadow: 0 0 0 10px rgba(16,185,129,0); }
        }
    </style>
</head>
<body style="background-color:#0b1329;" class="text-white min-h-screen">

    <div class="flex flex-col min-h-screen max-w-md mx-auto px-4 py-5 space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between bg-slate-900/80 backdrop-blur p-4 rounded-2xl border border-slate-800 shadow-xl">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-gradient-to-tr from-indigo-600 to-violet-500 rounded-xl flex items-center justify-center font-black text-lg shadow-lg">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div>
                    <span class="text-[9px] uppercase font-black tracking-widest text-indigo-400 bg-indigo-500/10 px-1.5 py-0.5 rounded">Operador</span>
                    <p class="text-sm font-black text-white mt-0.5">{{ explode(' ', auth()->user()->name)[0] }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="bg-rose-950/40 text-rose-400 hover:bg-rose-950/60 text-xs font-bold px-3 py-2 rounded-xl border border-rose-900/30 transition">
                    Salir
                </button>
            </form>
        </div>

        @if($rutas->count() > 0)
            @php $ruta = $rutas->first(); @endphp

            {{-- Ficha de ruta --}}
            <div class="bg-slate-900 rounded-2xl p-5 border border-slate-800 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3 mb-4">
                    <div>
                        <h2 class="font-black text-sm text-white">{{ $ruta->name }}</h2>
                        <p class="text-[10px] text-slate-400 mt-0.5">{{ $ruta->scheduled_date->format('d/m/Y') }}</p>
                    </div>
                    <span class="text-[9px] font-black uppercase px-2 py-1 rounded-lg
                        {{ $ruta->status === 'en_progreso' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' }}">
                        {{ $ruta->status }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="bg-slate-950/60 rounded-xl p-3">
                        <p class="text-slate-400 text-[10px] font-bold uppercase">Vehículo</p>
                        <p class="font-black text-indigo-400 mt-1">🚛 {{ $ruta->vehicle?->plate ?? 'Sin asignar' }}</p>
                    </div>
                    <div class="bg-slate-950/60 rounded-xl p-3">
                        <p class="text-slate-400 text-[10px] font-bold uppercase">Salida</p>
                        <p class="font-black text-amber-400 mt-1">⏱ {{ $ruta->start_time }}</p>
                    </div>
                </div>

                @if($ruta->status === 'programada')
                    <form method="POST" action="{{ route('operator.iniciar', $ruta) }}" class="mt-4">
                        @csrf
                        <button class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black py-3 rounded-xl text-sm transition shadow-md">
                            ▶️ Iniciar Ruta
                        </button>
                    </form>
                @endif
            </div>

            {{-- Mapa mini --}}
            <div class="bg-slate-900 rounded-2xl p-4 border border-slate-800 shadow-xl">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="text-xs font-black text-slate-200 uppercase">🗺️ Trazo de Ruta</h3>
                    <a href="{{ route('operator.mapa', $ruta) }}" class="text-[10px] font-black text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 px-2.5 py-1 rounded-lg hover:bg-indigo-500/20 transition">
                        Pantalla completa ↗
                    </a>
                </div>
                <div id="map-mini" class="w-full rounded-xl overflow-hidden border border-slate-800" style="height: 220px;"></div>
            </div>

            {{-- Panel transmisión GPS --}}
            <div class="bg-slate-900 rounded-2xl p-5 border border-slate-800 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-800/60 pb-3 mb-4">
                    <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest">Transmisión GPS</h3>
                    <div class="flex items-center gap-2">
                        <span id="speed-badge" class="text-[10px] font-black text-slate-400 bg-slate-800 px-2 py-0.5 rounded-lg hidden">
                            — km/h
                        </span>
                        <span id="gps-dot" class="w-3 h-3 rounded-full bg-rose-500 shadow-md transition-all"></span>
                    </div>
                </div>

                <div class="mb-4">
                    <p class="font-black text-base text-white" id="gps-title">Señal GPS: Apagada</p>
                    <p class="text-xs text-slate-400 mt-0.5" id="gps-sub">No estás transmitiendo tu ubicación.</p>
                </div>

                <button id="btn-gps" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-black py-4 rounded-xl text-sm transition shadow-lg flex items-center justify-center gap-2">
                    📡 Iniciar Transmisión GPS
                </button>
            </div>

        @else
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-10 text-center shadow-xl">
                <div class="text-5xl mb-4">🎉</div>
                <h3 class="font-black text-white text-xl">Sin asignaciones hoy</h3>
                <p class="text-xs text-slate-400 mt-2 max-w-xs mx-auto">El administrador no ha programado rutas para ti en esta fecha.</p>
            </div>
        @endif

    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        let mapMini   = null;
        let myMarker  = null;
        let isTracking = false;
        let gpsInterval = null;
        const routeId = "{{ $rutas->count() > 0 ? $rutas->first()->id : '' }}";

        // ---- MAPA MINI ----
        @if($rutas->count() > 0)
        mapMini = L.map('map-mini', { zoomControl: false, attributionControl: false })
            .setView([-13.5319, -71.9675], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(mapMini);
        setTimeout(() => mapMini.invalidateSize(), 400);

        @if($rutas->first()->geojson)
        try {
            const geo = {!! json_encode($rutas->first()->geojson) !!};
            const layer = L.geoJSON(geo, { style: () => ({ color: '#4f46e5', weight: 5, opacity: 0.85 }) }).addTo(mapMini);
            mapMini.fitBounds(layer.getBounds(), { padding: [10, 10] });
        } catch(e) {}
        @endif
        @endif

        // ---- GPS ----
        const btnGps   = document.getElementById('btn-gps');
        const dot      = document.getElementById('gps-dot');
        const title    = document.getElementById('gps-title');
        const sub      = document.getElementById('gps-sub');
        const speedBdg = document.getElementById('speed-badge');

        if (!btnGps || !routeId) return;

        btnGps.onclick = function() {
            if (!isTracking) {
                if (!navigator.geolocation) return alert('GPS no disponible en este dispositivo.');
                navigator.geolocation.getCurrentPosition(
                    () => { isTracking = true; encender(); },
                    ()  => alert('Debes permitir el acceso al GPS.'),
                    { enableHighAccuracy: true }
                );
            } else {
                isTracking = false;
                apagar();
            }
        };

        function encender() {
            btnGps.className   = 'w-full bg-rose-600 hover:bg-rose-700 text-white font-black py-4 rounded-xl text-sm transition shadow-lg flex items-center justify-center gap-2';
            btnGps.innerHTML   = '🛑 Detener Transmisión';
            title.textContent  = 'Señal GPS: Transmitiendo';
            sub.textContent    = 'El panel admin recibe tu posición en tiempo real.';
            dot.className      = 'w-3 h-3 rounded-full bg-emerald-500 shadow-md pulse-live transition-all';
            speedBdg.classList.remove('hidden');
            enviar();
            gpsInterval = setInterval(enviar, {{ config('gps.intervalo_envio_segundos', 4) * 1000 }});
        }

        function apagar() {
            if (gpsInterval) { clearInterval(gpsInterval); gpsInterval = null; }
            btnGps.className   = 'w-full bg-indigo-600 hover:bg-indigo-700 text-white font-black py-4 rounded-xl text-sm transition shadow-lg flex items-center justify-center gap-2';
            btnGps.innerHTML   = '📡 Iniciar Transmisión GPS';
            title.textContent  = 'Señal GPS: Apagada';
            sub.textContent    = 'No estás transmitiendo tu ubicación.';
            dot.className      = 'w-3 h-3 rounded-full bg-rose-500 shadow-md transition-all';
            speedBdg.classList.add('hidden');
            if (myMarker && mapMini) { mapMini.removeLayer(myMarker); myMarker = null; }
        }

        function enviar() {
            if (!isTracking) return;
            navigator.geolocation.getCurrentPosition(
                pos => procesarPos(pos.coords.latitude, pos.coords.longitude, pos.coords.speed),
                ()  => {
                    // Simulación para desarrollo local sin GPS físico
                    const lat = -13.522 + (Math.random() - 0.5) * 0.003;
                    const lng = -71.967 + (Math.random() - 0.5) * 0.003;
                    procesarPos(lat, lng, Math.random() * 30);
                },
                { enableHighAccuracy: true, timeout: 3500 }
            );
        }

        function procesarPos(lat, lng, speed) {
            if (!isTracking) return;
            const spd = speed ? Math.round(speed * 3.6) : 0;
            speedBdg.textContent = `${spd} km/h`;

            // Actualizar mapa local
            if (mapMini) {
                if (!myMarker) {
                    myMarker = L.circleMarker([lat, lng], {
                        radius: 8, fillColor: '#3b82f6', color: '#fff', weight: 2, fillOpacity: 0.9
                    }).addTo(mapMini);
                } else { myMarker.setLatLng([lat, lng]); }
                mapMini.panTo([lat, lng]);
            }

            // Enviar al servidor → broadcast Reverb
            fetch('{{ route("operator.gps.guardar") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    route_id:  parseInt(routeId),
                    latitude:  lat,
                    longitude: lng,
                    speed:     spd,
                })
            })
            .then(r => r.json())
            .then(d => { if (!d.success) console.warn('GPS error:', d.message); })
            .catch(e => console.error('Red GPS:', e));
        }
    });
    </script>
</body>
</html>
