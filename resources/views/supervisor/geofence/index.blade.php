@extends('layouts.app')

@section('title', 'Pengaturan Geofencing - NawaTara InternTrack')
@section('header', 'Pengaturan Geofencing')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<style>
    .geofence-page .text-gray-300,
    .geofence-page .text-gray-400,
    .geofence-page .text-gray-500 { color: #475569 !important; }
    .geofence-page .text-slate-500 { color: #475569 !important; }
    .geofence-page .text-amber-100,
    .geofence-page .text-amber-300,
    .geofence-page div[class*="bg-amber-500/5"] { color: #78350f !important; }
    .geofence-page div[class*="border-amber-500/20"] { background: #fef3c7; border-color: #f59e0b; }
    .geofence-page label .text-white { color: #0f172a !important; }
    .geofence-page button.text-white { color: #fff !important; }
    .geofence-page input[type="number"] { border-color: #cbd5e1; background: #fff; color: #0f172a; border-radius: 0.75rem; }
    .geofence-page input[type="number"]:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgb(191 219 254); outline: none; }
    .geofence-page label:has(input[type="checkbox"]) { border-color: #cbd5e1; background: #f8fafc; }
    #geofence-map { min-height: 420px; height: 420px; pointer-events: auto; }
    @media (min-width: 640px) { #geofence-map { min-height: 500px; height: 500px; } }
</style>

<div class="geofence-page min-h-full space-y-6 bg-slate-50 p-1 text-slate-900">
    <header class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <nav class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-500" aria-label="Breadcrumb"><a href="{{ route('supervisor.dashboard') }}" class="transition hover:text-blue-700">Dashboard</a><i class="fas fa-chevron-right text-[9px] text-slate-400" aria-hidden="true"></i><span class="text-slate-700">Pengaturan Geofencing</span></nav>
            <div class="flex items-start gap-3"><span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-700 shadow-sm sm:flex"><i class="fas fa-location-crosshairs text-lg" aria-hidden="true"></i></span><div><p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-700">Kontrol lokasi presensi</p><h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Pengaturan Geofencing</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Atur titik kantor dan radius validasi untuk presensi WFO intern.</p></div></div>
        </div>
        <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm"><span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $geofence->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}"><i class="fas {{ $geofence->is_active ? 'fa-shield-check' : 'fa-shield-halved' }}" aria-hidden="true"></i></span><div><p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status geofence</p><p class="mt-0.5 text-sm font-bold {{ $geofence->is_active ? 'text-emerald-700' : 'text-slate-700' }}">{{ $geofence->is_active ? 'Aktif untuk WFO' : 'Nonaktif' }}</p></div></div>
    </header>

    <section class="grid grid-cols-1 gap-4 md:grid-cols-3" aria-label="Ringkasan konfigurasi">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Status Geofencing</p><i class="fas fa-toggle-{{ $geofence->is_active ? 'on text-emerald-600' : 'off text-slate-400' }}"></i></div><p class="mt-3 text-xl font-bold text-slate-950">{{ $geofence->is_active ? 'Aktif' : 'Nonaktif' }}</p><p class="mt-1 text-sm text-slate-600">Hanya memengaruhi mode WFO</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Lokasi Kantor</p><i class="fas fa-building text-blue-600"></i></div><p id="geofence-name-summary" class="mt-3 truncate text-xl font-bold text-slate-950">{{ $geofence->name }}</p><p class="mt-1 text-sm text-slate-600">Nama menyesuaikan koordinat</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><div class="flex items-center justify-between"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Radius Valid</p><i class="fas fa-circle-dot text-violet-600"></i></div><p class="mt-3 text-xl font-bold text-slate-950">{{ number_format($geofence->radius_meters, 0, ',', '.') }} <span class="text-sm font-semibold text-slate-600">meter</span></p><p class="mt-1 text-sm text-slate-600">Area di sekitar titik kantor</p></div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="location-workspace-heading">
        <div class="border-b border-slate-200 px-6 py-5"><p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Konfigurasi kantor</p><h2 id="location-workspace-heading" class="mt-1 text-xl font-bold text-slate-950">Lokasi kantor dan radius presensi</h2><p class="mt-1 text-sm text-slate-600">Sesuaikan koordinat manual atau ambil lokasi perangkat, lalu simpan sebagai acuan validasi WFO.</p></div>
        <form action="{{ route('supervisor.geofence.update') }}" method="POST" class="grid gap-0 lg:grid-cols-[minmax(0,1.35fr)_minmax(360px,0.85fr)]">
            @csrf
            @method('PUT')
            <div class="order-2 min-w-0 border-slate-200 p-4 sm:p-6 lg:order-1 lg:border-r"><div id="geofence-map" class="relative z-0 h-[420px] min-h-[420px] w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-inner sm:h-[500px] sm:min-h-[500px]"></div><div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm leading-5 text-blue-950"><i class="fas fa-location-crosshairs mr-1.5 text-blue-700" aria-hidden="true"></i><span class="font-semibold">Peta aktif.</span> Koordinat <span id="geofence-map-coordinates" class="font-semibold tabular-nums"></span> · radius <span id="geofence-map-radius" class="font-semibold tabular-nums"></span> meter.</div></div>
            <div class="order-1 min-w-0 space-y-4 p-6 lg:order-2">
                <div><label for="geofence-name" class="mb-1.5 block text-sm font-semibold text-slate-800">Nama lokasi</label><input id="geofence-name" value="{{ $geofence->name }}" readonly class="w-full cursor-not-allowed rounded-xl border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-medium text-slate-700"><p class="mt-1.5 text-xs leading-5 text-slate-600">Nama otomatis berdasarkan koordinat dan diperbarui saat disimpan.</p></div>
                <div><div class="mb-1.5 flex items-center justify-between gap-3"><p class="text-sm font-semibold text-slate-800">Koordinat kantor</p><button type="button" id="use-my-location" class="inline-flex items-center gap-1.5 rounded-lg border border-blue-300 bg-blue-50 px-2.5 py-1.5 text-xs font-bold text-blue-800 transition hover:border-blue-500 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500"><i class="fas fa-location-crosshairs" aria-hidden="true"></i><span>Gunakan Lokasi Saya</span></button></div><div class="grid grid-cols-1 gap-3 sm:grid-cols-2"><div><label for="geofence-latitude" class="mb-1 block text-xs font-semibold text-slate-600">Latitude</label><input id="geofence-latitude" name="latitude" value="{{ old('latitude', number_format((float) $geofence->latitude, 6, '.', '')) }}" required min="-90" max="90" step="any" type="text" inputmode="decimal" autocomplete="off" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium tabular-nums text-slate-900 shadow-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200"></div><div><label for="geofence-longitude" class="mb-1 block text-xs font-semibold text-slate-600">Longitude</label><input id="geofence-longitude" name="longitude" value="{{ old('longitude', number_format((float) $geofence->longitude, 6, '.', '')) }}" required min="-180" max="180" step="any" type="text" inputmode="decimal" autocomplete="off" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium tabular-nums text-slate-900 shadow-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200"></div></div><p id="geofence-location-status" class="mt-2 text-xs font-medium text-slate-600" role="status" aria-live="polite">Koordinat aktif: {{ number_format((float) $geofence->latitude, 6, '.', '') }}, {{ number_format((float) $geofence->longitude, 6, '.', '') }}.</p></div>
                <div><label for="geofence-radius" class="mb-1.5 block text-sm font-medium text-gray-300">Radius geofence <span class="font-normal text-gray-500">(meter)</span></label><div class="relative"><input id="geofence-radius" name="radius_meters" value="{{ old('radius_meters', $geofence->radius_meters) }}" required min="10" max="50000" type="number" class="w-full rounded-lg border border-gray-700 bg-[#111c3a] px-3 py-2.5 pr-16 text-sm tabular-nums text-white focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"><span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-xs text-gray-500">meter</span></div><p class="mt-1.5 text-xs text-gray-500">Rentang yang disarankan: 100–500 meter.</p></div>
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border {{ $geofence->is_active ? 'border-emerald-500/30 bg-emerald-500/5' : 'border-gray-700 bg-[#111c3a]/60' }} p-4 transition hover:border-blue-400/50"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $geofence->is_active) ? 'checked' : '' }} class="mt-1 h-4 w-4 rounded border-gray-600 bg-gray-800 text-blue-600 focus:ring-blue-500"><span><span class="block text-sm font-semibold text-white">Aktifkan geofence WFO</span><span class="mt-1 block text-xs leading-5 text-gray-400">Saat aktif, intern harus berada dalam radius untuk melakukan presensi WFO. WFH tidak terpengaruh.</span></span></label>
                <div class="rounded-xl border border-amber-500/20 bg-amber-500/5 px-4 py-3 text-xs leading-5 text-amber-100"><i class="fas fa-triangle-exclamation mr-1.5 text-amber-300"></i>Perubahan koordinat, radius, dan status disimpan saat tombol pengaturan ditekan. Default awal: -6.23169, 107.06132.</div>
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-950/20 transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-400"><i class="fas fa-save"></i>Simpan pengaturan</button>
            </div>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(() => {
    const decimalText = (value) => String(value ?? '').trim().replace(/,/g, '.');
    const parseCoordinate = (value, fallback) => {
        const parsed = Number.parseFloat(decimalText(value));
        return Number.isFinite(parsed) ? parsed : fallback;
    };
    const latitudeInput = document.getElementById('geofence-latitude');
    const longitudeInput = document.getElementById('geofence-longitude');
    const radiusInput = document.getElementById('geofence-radius');
    const useMyLocationButton = document.getElementById('use-my-location');
    const locationStatus = document.getElementById('geofence-location-status');
    const mapCoordinates = document.getElementById('geofence-map-coordinates');
    const mapRadius = document.getElementById('geofence-map-radius');
    const mapContainer = document.getElementById('geofence-map');
    const initialLatitude = parseCoordinate(latitudeInput.value, -6.23169);
    const initialLongitude = parseCoordinate(longitudeInput.value, 107.06132);
    const map = L.map(mapContainer, { scrollWheelZoom: true, dragging: true, doubleClickZoom: true, touchZoom: true, boxZoom: false, keyboard: false }).setView([initialLatitude, initialLongitude], 16);
    map.dragging.enable();
    const tileOptions = { maxZoom: 19, updateWhenIdle: false, updateWhenZooming: true, keepBuffer: 2, attribution: '&copy; OpenStreetMap contributors' };
    const osmTileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', tileOptions).addTo(map);
    let fallbackTileActivated = false;
    osmTileLayer.on('tileerror', () => {
        if (fallbackTileActivated) return;
        fallbackTileActivated = true;
        map.removeLayer(osmTileLayer);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            ...tileOptions,
            attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
        }).addTo(map);
    });
    const nameInput = document.getElementById('geofence-name');
    const nameSummary = document.getElementById('geofence-name-summary');
    const marker = L.marker([initialLatitude, initialLongitude], { draggable: false }).addTo(map).bindTooltip(nameInput.value);
    const circle = L.circle([initialLatitude, initialLongitude], { radius: parseCoordinate(radiusInput.value, 150), color: '#2563eb', fillColor: '#3b82f6', fillOpacity: 0.16, weight: 2 }).addTo(map);
    const refreshMapSize = () => window.setTimeout(() => map.invalidateSize({ pan: false }), 150);
    const updateMapMeta = (latitude, longitude, radius) => {
        mapCoordinates.textContent = `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;
        mapRadius.textContent = Math.round(radius).toLocaleString('id-ID');
    };
    updateMapMeta(initialLatitude, initialLongitude, parseCoordinate(radiusInput.value, 150));
    let geocodeRequestId = 0;
    const reverseGeocode = async (latitude, longitude) => {
        const requestId = ++geocodeRequestId;
        if (Math.abs(latitude - (-6.23169)) < 0.00001 && Math.abs(longitude - 107.06132) < 0.00001) {
            const defaultName = 'Gramapuri Tamansari, Cibitung';
            nameInput.value = defaultName;
            nameSummary.textContent = defaultName;
            marker.bindTooltip(defaultName);
            locationStatus.textContent = `Lokasi terdeteksi: ${defaultName}.`;
            return;
        }
        const fallback = `Area Kantor (${latitude}, ${longitude})`;
        try {
            const controller = new AbortController();
            const timer = window.setTimeout(() => controller.abort(), 4500);
            const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(latitude)}&lon=${encodeURIComponent(longitude)}&zoom=18&addressdetails=1`, {
                headers: { 'Accept-Language': 'id' }, signal: controller.signal
            });
            window.clearTimeout(timer);
            if (!response.ok) throw new Error('Reverse geocoding gagal');
            const data = await response.json();
            const address = data.address || {};
            const parts = [data.name, address.suburb || address.village || address.town, address.city || address.municipality || address.county]
                .map((part) => String(part || '').trim()).filter((part, index, all) => part && all.indexOf(part) === index);
            const name = parts.length ? parts.join(', ') : fallback;
            if (requestId === geocodeRequestId) {
                nameInput.value = name;
                nameSummary.textContent = name;
                marker.bindTooltip(name);
                locationStatus.textContent = `Lokasi terdeteksi: ${name}.`;
            }
        } catch (error) {
            if (requestId === geocodeRequestId) locationStatus.textContent = `Nama lokasi akan menggunakan fallback saat disimpan: ${fallback}`;
        }
    };
    const updateMapLocation = (shouldGeocode = true) => {
        const nextLatitude = parseCoordinate(latitudeInput.value, Number.NaN);
        const nextLongitude = parseCoordinate(longitudeInput.value, Number.NaN);
        if (!Number.isFinite(nextLatitude) || !Number.isFinite(nextLongitude) || nextLatitude < -90 || nextLatitude > 90 || nextLongitude < -180 || nextLongitude > 180) {
            locationStatus.textContent = 'Masukkan latitude antara -90 dan 90 serta longitude antara -180 dan 180.';
            locationStatus.className = 'mt-2 text-xs font-medium text-rose-700';
            return;
        }
        const nextPoint = [nextLatitude, nextLongitude];
        marker.setLatLng(nextPoint);
        circle.setLatLng(nextPoint);
        map.setView(nextPoint, map.getZoom(), { animate: false });
        updateMapMeta(nextLatitude, nextLongitude, parseCoordinate(radiusInput.value, 150));
        locationStatus.textContent = `Koordinat aktif: ${nextLatitude.toFixed(6)}, ${nextLongitude.toFixed(6)}.`;
        locationStatus.className = 'mt-2 text-xs font-medium text-slate-600';
        refreshMapSize();
        if (shouldGeocode) reverseGeocode(nextLatitude, nextLongitude);
    };
    const normalizeCoordinateInput = (input) => {
        const normalized = decimalText(input.value);
        if (input.value !== normalized) input.value = normalized;
    };
    radiusInput.addEventListener('input', () => {
        normalizeCoordinateInput(radiusInput);
        const nextRadius = parseCoordinate(radiusInput.value, 150);
        circle.setRadius(Number.isFinite(nextRadius) ? Math.max(10, nextRadius) : 150);
        updateMapMeta(parseCoordinate(latitudeInput.value, initialLatitude), parseCoordinate(longitudeInput.value, initialLongitude), Number.isFinite(nextRadius) ? Math.max(10, nextRadius) : 150);
        refreshMapSize();
    });
    latitudeInput.addEventListener('input', () => {
        normalizeCoordinateInput(latitudeInput);
        updateMapLocation();
    });
    longitudeInput.addEventListener('input', () => {
        normalizeCoordinateInput(longitudeInput);
        updateMapLocation();
    });
    latitudeInput.form.addEventListener('submit', () => {
        normalizeCoordinateInput(latitudeInput);
        normalizeCoordinateInput(longitudeInput);
        normalizeCoordinateInput(radiusInput);
    });
    const requestPosition = (options) => new Promise((resolve, reject) => {
        let settled = false;
        let watchdog;
        const finish = (callback, value) => {
            if (settled) return;
            settled = true;
            window.clearTimeout(watchdog);
            callback(value);
        };
        watchdog = window.setTimeout(() => finish(reject, { code: 3 }), options.timeout + 250);
        try {
            navigator.geolocation.getCurrentPosition((position) => finish(resolve, position), (error) => finish(reject, error), options);
        } catch (error) {
            finish(reject, error);
        }
    });
    const locationError = (error) => {
        if (error?.code === 1) return 'Izin lokasi browser diblokir. Aktifkan izin Location untuk situs ini.';
        if (error?.code === 2) return 'Lokasi perangkat tidak tersedia. Aktifkan Location/GPS lalu coba lagi.';
        if (error?.code === 3) return 'Pengecekan lokasi melewati batas waktu. Pastikan Location/GPS aktif lalu coba lagi.';
        return 'Browser tidak dapat membaca lokasi perangkat. Periksa izin Location lalu coba lagi.';
    };
    useMyLocationButton.addEventListener('click', async () => {
        if (!navigator.geolocation) {
            locationStatus.textContent = 'Browser ini tidak mendukung akses lokasi perangkat.';
            locationStatus.className = 'mt-2 text-xs font-medium text-rose-700';
            return;
        }
        useMyLocationButton.disabled = true;
        useMyLocationButton.querySelector('span').textContent = 'Mencari lokasi...';
        locationStatus.textContent = 'Memeriksa lokasi perangkat...';
        locationStatus.className = 'mt-2 text-xs font-medium text-blue-700';
        try {
            let position;
            try {
                position = await requestPosition({ enableHighAccuracy: true, timeout: 5000, maximumAge: 10000 });
            } catch (firstError) {
                if (firstError?.code !== 2 && firstError?.code !== 3) throw firstError;
                position = await requestPosition({ enableHighAccuracy: false, timeout: 8000, maximumAge: 30000 });
            }
            latitudeInput.value = decimalText(position.coords.latitude.toFixed(6));
            longitudeInput.value = decimalText(position.coords.longitude.toFixed(6));
            updateMapLocation();
            locationStatus.textContent += ' Lokasi siap disimpan.';
        } catch (error) {
            locationStatus.textContent = locationError(error);
            locationStatus.className = 'mt-2 text-xs font-medium text-rose-700';
        } finally {
            useMyLocationButton.disabled = false;
            useMyLocationButton.querySelector('span').textContent = 'Gunakan Lokasi Saya';
        }
    });
    window.addEventListener('resize', refreshMapSize);
    window.addEventListener('load', refreshMapSize);
    if (window.ResizeObserver) new ResizeObserver(refreshMapSize).observe(mapContainer);
    map.whenReady(refreshMapSize);
    refreshMapSize();
})();
</script>
@endpush
