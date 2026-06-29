<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>EcoRastreo — ¿Dónde está el camión?</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { background-color: #0b1329; }
        .leaflet-container { z-index: 1 !important; }
        .home-dot { width:16px; height:16px; background:#10b981; border:3px solid #fff; border-radius:50%; box-shadow:0 0 0 0 rgba(16,185,129,.7); animation:ph 1.5s infinite; }
        @keyframes ph { 0%{box-shadow:0 0 0 0 rgba(16,185,129,.7)} 70%{box-shadow:0 0 0 12px rgba(16,185,129,0)} 100%{box-shadow:0 0 0 0 rgba(16,185,129,0)} }
        .truck-wrap { display:flex; flex-direction:column; align-items:center; }
        .truck-label { background:#0f172a; color:#34d399; font-size:9px; font-weight:900; padding:2px 6px; border-radius:4px; border:1px solid #1e293b; margin-bottom:3px; white-space:nowrap; }
        .truck-icon { font-size:24px; filter:drop-shadow(0 2px 4px rgba(0,0,0,.5)); }
        .status-live   { background:#022c22; color:#34d399; border:1px solid #064e3b; }
        .status-search { background:#1c1917; color:#fbbf24; border:1px solid #78350f; }
        .status-off    { background:#1e293b; color:#94a3b8; border:1px solid #334155; }
    </style>
</head>
<body class="text-white min-h-screen">

    <div class="max-w-md mx-auto px-4 py-5 space-y-4">

        {{-- Header --}}
        <div class="bg-slate-900/90 backdrop-blur p-4 rounded-2xl border border-slate-800 shadow-xl flex items-center gap-3">
            <div class="w-10 h-10 bg-indigo-500/10 text-indigo-400 rounded-xl flex items-center justify-center text-xl border border-indigo-500/20">🛰️</div>
            <div class="flex-1">
                <h1 class="text-sm font-black text-white">EcoRastreo Ciudadano</h1>
                <p class="text-[10px] text-slate-400">
                    @if($rutasHoy > 0)
                        {{ $rutasHoy }} ruta(s) activa(s) hoy en tu distrito
                    @else
                        Sin rutas programadas por ahora
                    @endif
                </p>
            </div>
        </div>

        {{-- Buscadores --}}
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 shadow-xl space-y-4">

            {{-- Por placa/barrio --}}
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-indigo-400 mb-1.5">
                    Buscar por Placa o Barrio
                </label>
                <div class="flex gap-2">
                    <input id="inp-buscar" type="text" placeholder="Ej: ABC-001 o Centro Histórico"
                           class="flex-1 bg-slate-950 border border-slate-800 rounded-xl px-3 py-2.5 text-xs font-bold text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition">
                    <button id="btn-buscar" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black px-4 py-2.5 rounded-xl transition flex-shrink-0">
                        Buscar
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex-1 border-t border-slate-800"></div>
                <span class="text-[9px] text-slate-500 font-bold uppercase">o</span>
                <div class="flex-1 border-t border-slate-800"></div>
            </div>

            {{-- Por GPS --}}
            <div id="panel-gps" class="space-y-2">
                <label class="block text-[10px] font-black uppercase tracking-wider text-emerald-400 text-center">
                    Detectar mi Ubicación
                </label>
                <button id="btn-gps" class="w-full bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white py-2.5 rounded-xl font-black text-xs uppercase tracking-wider transition shadow-md">
                    📍 Ubicar mi casa con GPS
                </button>
            </div>

            <div id="panel-casa" class="hidden justify-between items-center bg-slate-950 p-3 rounded-xl border border-slate-800">
                <div>
                    <p class="text-[9px] text-emerald-400 font-black uppercase tracking-wider">🏠 Ubicación guardada</p>
                    <p class="text-xs font-bold text-white mt-0.5">Buscando sector cercano...</p>
                </div>
                <button id="btn-cambiar" class="bg-slate-800 text-slate-400 hover:text-white px-2.5 py-1.5 rounded-lg text-[9px] font-black border border-slate-700 transition">
                    Cambiar
                </button>
            </div>

            <button id="btn-guardar-pin" class="hidden w-full bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 rounded-xl font-bold text-xs transition">
                💾 Guardar esta ubicación
            </button>
        </div>

        {{-- Mapa --}}
        <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
            <div class="relative" style="height: 400px;">
                <div id="map" style="position:absolute; inset:0; height:100%; width:100%;"></div>

                {{-- Status pill --}}
                <div id="status-pill" class="absolute top-3 right-3 z-10 hidden items-center gap-1.5 px-2.5 py-1 rounded-full text-[9px] font-black tracking-widest uppercase backdrop-blur-sm status-off">
                    <span id="status-dot" class="w-2 h-2 rounded-full bg-slate-500"></span>
                    <span id="status-txt">—</span>
                </div>

                {{-- Placeholder --}}
                <div id="placeholder" class="absolute inset-0 bg-slate-950/95 z-20 flex flex-col items-center justify-center text-center p-6 space-y-3">
                    <span class="text-4xl animate-pulse">📡</span>
                    <div>
                        <h4 class="font-black text-xs text-white uppercase tracking-wide">Buscador listo</h4>
                        <p class="text-[11px] text-slate-400 mt-1 max-w-[200px] mx-auto">Ingresa una placa o activa tu GPS para localizar el camión.</p>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // ---- ESTADO ----
        let map, homeMarker, truckMarker, routeLayer;
        let echoChannel, fallbackTimer;
        let activeRouteId = null;
        let activePlaca   = 'En servicio';
        let latTmp, lngTmp;

        // ---- MAPA ----
        map = L.map('map', { zoomControl: true, attributionControl: false })
               .setView([-13.5319, -71.9675], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);

        // ---- ELEMENTOS DOM ----
        const inpBuscar    = document.getElementById('inp-buscar');
        const btnBuscar    = document.getElementById('btn-buscar');
        const btnGps       = document.getElementById('btn-gps');
        const btnGuardar   = document.getElementById('btn-guardar-pin');
        const btnCambiar   = document.getElementById('btn-cambiar');
        const panelGps     = document.getElementById('panel-gps');
        const panelCasa    = document.getElementById('panel-casa');
        const placeholder  = document.getElementById('placeholder');
        const statusPill   = document.getElementById('status-pill');
        const statusDot    = document.getElementById('status-dot');
        const statusTxt    = document.getElementById('status-txt');

        // ---- INICIAR CON MEMORIA LOCAL ----
        const casaLat = localStorage.getItem('eco_lat');
        const casaLng = localStorage.getItem('eco_lng');
        if (casaLat && casaLng) mostrarCasaGuardada(casaLat, casaLng);

        // ---- BÚSQUEDA POR TEXTO ----
        btnBuscar.onclick = function () {
            const q = inpBuscar.value.trim();
            if (!q) return;
            btnBuscar.textContent = '⏳';
            post('/api/publico/buscar', { query: q })
                .then(d => {
                    btnBuscar.textContent = 'Buscar';
                    if (!d.success) return alert(d.message);
                    activarMonitor(d);
                })
                .catch(() => { btnBuscar.textContent = 'Buscar'; alert('Error de conexión.'); });
        };

        inpBuscar.onkeydown = e => e.key === 'Enter' && btnBuscar.click();

        // ---- GPS DEL VECINO ----
        btnGps.onclick = function () {
            if (!navigator.geolocation) return alert('GPS no disponible.');
            btnGps.textContent = '🛰️ Buscando...';
            navigator.geolocation.getCurrentPosition(pos => {
                latTmp = pos.coords.latitude;
                lngTmp = pos.coords.longitude;
                mostrarPin(latTmp, lngTmp);
                btnGps.classList.add('hidden');
                btnGuardar.classList.remove('hidden');
            }, () => {
                btnGps.textContent = '📍 Ubicar mi casa con GPS';
                alert('No se pudo obtener tu ubicación. Usa el buscador por texto.');
            });
        };

        btnGuardar.onclick = function () {
            localStorage.setItem('eco_lat', latTmp);
            localStorage.setItem('eco_lng', lngTmp);
            btnGuardar.classList.add('hidden');
            btnGps.classList.remove('hidden');
            btnGps.textContent = '📍 Ubicar mi casa con GPS';
            mostrarCasaGuardada(latTmp, lngTmp);
        };

        btnCambiar.onclick = function () {
            localStorage.removeItem('eco_lat');
            localStorage.removeItem('eco_lng');
            location.reload();
        };

        // ---- FUNCIONES ----
        function mostrarPin(lat, lng) {
            placeholder.classList.add('hidden');
            map.invalidateSize();
            map.setView([lat, lng], 16);
            const icon = L.divIcon({ className: 'home-dot', iconSize: [16, 16] });
            if (homeMarker) map.removeLayer(homeMarker);
            homeMarker = L.marker([lat, lng], { icon, draggable: true }).addTo(map)
                .bindPopup('<span class="text-slate-900 text-xs font-bold">Arrastra hasta tu casa</span>').openPopup();
            homeMarker.on('dragend', e => { const p = e.target.getLatLng(); latTmp = p.lat; lngTmp = p.lng; });
        }

        function mostrarCasaGuardada(lat, lng) {
            panelGps.classList.add('hidden');
            panelCasa.classList.remove('hidden');
            panelCasa.classList.add('flex');
            placeholder.classList.add('hidden');
            statusPill.classList.add('flex');
            statusPill.classList.remove('hidden');
            map.invalidateSize();

            const icon = L.divIcon({ className: 'home-dot', iconSize: [16, 16] });
            if (homeMarker) map.removeLayer(homeMarker);
            homeMarker = L.marker([lat, lng], { icon }).addTo(map);

            // Buscar camión cercano automáticamente
            post('/api/publico/buscar-cercano', { latitude: lat, longitude: lng })
                .then(d => { if (d.success) activarMonitor(d); else setStatus('off', 'Sin camiones cerca'); })
                .catch(() => setStatus('off', 'Error de red'));
        }

        function activarMonitor(data) {
            activeRouteId = data.route_id;
            activePlaca   = data.placa ?? 'En servicio';

            placeholder.classList.add('hidden');
            statusPill.classList.add('flex');
            statusPill.classList.remove('hidden');
            map.invalidateSize();

            // Trazo GeoJSON
            if (routeLayer) map.removeLayer(routeLayer);
            if (data.geojson) {
                try {
                    const geo = typeof data.geojson === 'string' ? JSON.parse(data.geojson) : data.geojson;
                    routeLayer = L.geoJSON(geo, { style: () => ({ color: '#10b981', weight: 4, opacity: 0.45 }) }).addTo(map);
                } catch(e) {}
            }

            if (data.latitude && data.longitude) {
                pintarCamion(parseFloat(data.latitude), parseFloat(data.longitude));
            }

            // Desconectar canal anterior
            desconectar();

            // Reverb WebSocket
            if (window.Echo) {
                try {
                    echoChannel = window.Echo.channel('gps.route.' + activeRouteId)
                        .listen('.location.updated', e => {
                            pintarCamion(parseFloat(e.latitude), parseFloat(e.longitude));
                            setStatus('live', 'En vivo');
                        });
                    setStatus('live', 'Conectado');
                    // Fallback ligero cada 20s
                    fallbackTimer = setInterval(() => pollPosicion(), 20000);
                    return;
                } catch(e) {}
            }

            // Fallback polling
            setStatus('search', 'Siguiendo...');
            fallbackTimer = setInterval(() => pollPosicion(), 4000);
        }

        function desconectar() {
            if (echoChannel && activeRouteId) {
                window.Echo?.leaveChannel('gps.route.' + activeRouteId);
                echoChannel = null;
            }
            if (fallbackTimer) { clearInterval(fallbackTimer); fallbackTimer = null; }
        }

        function pollPosicion() {
            fetch(`/api/publico/ruta/${activeRouteId}/posicion`)
                .then(r => r.json())
                .then(d => {
                    if (d?.latitude && d?.longitude) {
                        pintarCamion(parseFloat(d.latitude), parseFloat(d.longitude));
                        setStatus('live', 'En vivo');
                    } else {
                        setStatus('off', 'Sin señal');
                    }
                })
                .catch(() => setStatus('off', 'Sin red'));
        }

        function pintarCamion(lat, lng) {
            const html = `<div class="truck-wrap"><span class="truck-label">🆔 ${activePlaca}</span><span class="truck-icon">🚛</span></div>`;
            const icon = L.divIcon({ html, iconSize: [70, 46], className: '' });

            if (!truckMarker) {
                truckMarker = L.marker([lat, lng], { icon }).addTo(map);
            } else {
                truckMarker.setLatLng([lat, lng]);
                truckMarker.setIcon(icon);
            }

            if (homeMarker) {
                const group = L.featureGroup([homeMarker, truckMarker]);
                map.fitBounds(group.getBounds(), { padding: [50, 50] });
            } else {
                map.setView([lat, lng], 15);
            }
        }

        function setStatus(type, text) {
            statusPill.className = `absolute top-3 right-3 z-10 flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[9px] font-black tracking-widest uppercase backdrop-blur-sm status-${type}`;
            const dotClass = { live: 'bg-emerald-400 animate-ping', search: 'bg-amber-400', off: 'bg-slate-500' };
            statusDot.className = `w-2 h-2 rounded-full ${dotClass[type] || dotClass.off}`;
            statusTxt.textContent = text;
        }

        function post(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(body)
            }).then(r => r.json());
        }
    });
    </script>
</body>
</html>
