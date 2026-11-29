{{--
    Site location picker (OpenStreetMap + Leaflet), adapted from the sample location picker.
    - search for a place (Nominatim, Malaysia only)
    - "Guna Lokasi Semasa" (browser GPS)
    - click on the map or drag the pin
    - "Buang Pin"
    The pin fills the latitude / longitude inputs. A pin is required to submit (checked on the server).
    Usage: @include('partials.location-picker', ['application' => $application])
--}}
@php
    $lat = old('latitude', $application->latitude ?? '');
    $lng = old('longitude', $application->longitude ?? '');
    $bounds = config('speed.location');
@endphp

@include('partials.leaflet')

<div id="locPicker" data-center="{{ json_encode($bounds['center']) }}"
     data-lat-range="{{ json_encode($bounds['lat']) }}" data-lng-range="{{ json_encode($bounds['lng']) }}">
    <label class="form-label mb-1">Lokasi Tapak di Peta <span class="text-danger">*</span></label>
    <p class="small text-muted mb-2">
        Cari tempat, klik pada peta, atau guna lokasi semasa anda. Seret pin untuk laraskan kedudukan. Lokasi mesti dalam negeri Selangor.
    </p>

    {{-- Toolbar --}}
    <div class="d-flex flex-wrap gap-2 mb-2">
        <div class="position-relative flex-grow-1" style="min-width: 220px">
            <input type="text" id="locSearch" class="form-control" placeholder="Cari tempat, cth: Pejabat MPKS Kuala Selangor" autocomplete="off"
                   aria-label="Cari tempat">
            <div id="locResults" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1000; top: calc(100% + 4px); max-height: 240px; overflow-y: auto;"></div>
        </div>
        <button type="button" id="locSearchBtn" class="btn btn-navy"><i class="bi bi-search"></i> Cari</button>
        <button type="button" id="locGpsBtn" class="btn btn-outline-navy"><i class="bi bi-crosshair"></i> Guna Lokasi Semasa</button>
        <button type="button" id="locClearBtn" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Buang Pin</button>
    </div>

    {{-- Map --}}
    <div id="locMap" class="ss-map @error('latitude') border-danger @enderror" style="height: 320px"></div>

    {{-- Coordinates (filled automatically, can also be typed) --}}
    <div class="row g-3 mt-0">
        <div class="col-sm-6">
            <label for="latitude" class="form-label small text-muted mb-1">Latitud</label>
            <input type="number" step="any" name="latitude" id="latitude" value="{{ $lat }}" placeholder="cth: 3.3405"
                   class="form-control @error('latitude') is-invalid @enderror">
            @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-sm-6">
            <label for="longitude" class="form-label small text-muted mb-1">Longitud</label>
            <input type="number" step="any" name="longitude" id="longitude" value="{{ $lng }}" placeholder="cth: 101.2504"
                   class="form-control @error('longitude') is-invalid @enderror">
            @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
    <p id="locStatus" class="small text-muted mt-2 mb-0" role="status" aria-live="polite"></p>
</div>

@push('scripts')
<script>
(function () {
    const wrap = document.getElementById('locPicker');
    if (!wrap) return;
    const status = document.getElementById('locStatus');
    if (typeof L === 'undefined') {
        status.textContent = 'Peta tidak dapat dimuatkan (semak sambungan internet). Anda masih boleh menaip latitud dan longitud.';
        document.getElementById('locMap').style.display = 'none';
        return;
    }

    const latIn = document.getElementById('latitude');
    const lngIn = document.getElementById('longitude');
    const search = document.getElementById('locSearch');
    const results = document.getElementById('locResults');
    const address = document.getElementById('site_address');
    const center = JSON.parse(wrap.dataset.center);
    const latRange = JSON.parse(wrap.dataset.latRange);
    const lngRange = JSON.parse(wrap.dataset.lngRange);

    const hasPin = latIn.value !== '' && lngIn.value !== '';
    const map = L.map('locMap').setView(hasPin ? [+latIn.value, +lngIn.value] : center, hasPin ? 16 : 11);
    ssTiles(map);
    setTimeout(function () { map.invalidateSize(); }, 200);

    let marker = null;

    function setStatus(msg, isError) {
        status.textContent = msg;
        status.className = 'small mt-2 mb-0 ' + (isError ? 'text-danger' : 'text-muted');
    }

    function inSelangor(lat, lng) {
        return lat >= latRange[0] && lat <= latRange[1] && lng >= lngRange[0] && lng <= lngRange[1];
    }

    function setPin(lat, lng, zoom) {
        lat = +(+lat).toFixed(7);
        lng = +(+lng).toFixed(7);
        latIn.value = lat;
        lngIn.value = lng;
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true, icon: ssPinIcon() }).addTo(map);
            marker.on('dragend', function (e) { const p = e.target.getLatLng(); setPin(p.lat, p.lng); });
        }
        if (zoom) map.setView([lat, lng], zoom);
        if (inSelangor(lat, lng)) {
            setStatus('✓ Pin ditetapkan. Seret pin untuk laraskan kedudukan.');
        } else {
            setStatus('Lokasi ini di luar negeri Selangor. Sila pilih lokasi tapak dalam Selangor.', true);
        }
    }

    function clearPin() {
        if (marker) { map.removeLayer(marker); marker = null; }
        latIn.value = '';
        lngIn.value = '';
        setStatus('Tiada pin. Lokasi tapak wajib dipin sebelum permohonan dihantar.');
    }

    if (hasPin) setPin(latIn.value, lngIn.value);
    else setStatus('Tiada pin lagi. Lokasi tapak wajib dipin sebelum permohonan dihantar.');

    map.on('click', function (e) { setPin(e.latlng.lat, e.latlng.lng); });

    // Coordinates typed by hand
    [latIn, lngIn].forEach(function (el) {
        el.addEventListener('change', function () {
            const la = parseFloat(latIn.value), ln = parseFloat(lngIn.value);
            if (isNaN(la) || isNaN(ln)) return;
            setPin(la, ln, 16);
        });
    });

    // Current location (GPS)
    document.getElementById('locGpsBtn').addEventListener('click', function () {
        if (!navigator.geolocation) { setStatus('Pelayar ini tidak menyokong GPS.', true); return; }
        setStatus('Mendapatkan lokasi semasa…');
        navigator.geolocation.getCurrentPosition(
            function (pos) { setPin(pos.coords.latitude, pos.coords.longitude, 17); },
            function (err) {
                setStatus(err.code === 1
                    ? 'Akses lokasi ditolak. Benarkan lokasi dalam tetapan pelayar, atau klik pada peta.'
                    : 'Gagal mendapatkan lokasi. Cuba lagi atau klik pada peta.', true);
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    document.getElementById('locClearBtn').addEventListener('click', clearPin);

    // Place search (Nominatim / OpenStreetMap), Malaysia only
    let reqId = 0;
    function hideResults() { results.classList.add('d-none'); }
    function doSearch() {
        const q = search.value.trim();
        if (q.length < 3) { setStatus('Taip sekurang-kurangnya 3 aksara untuk cari.', true); return; }
        const id = ++reqId;
        setStatus('Mencari…');
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=6&countrycodes=my&q=' + encodeURIComponent(q), {
            headers: { 'Accept-Language': 'ms,en' }
        })
            .then(function (r) { return r.json(); })
            .then(function (list) {
                if (id !== reqId) return;
                results.innerHTML = '';
                if (!list.length) {
                    hideResults();
                    setStatus('Tiada hasil. Cuba nama lain atau klik terus pada peta.', true);
                    return;
                }
                list.forEach(function (item) {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'list-group-item list-group-item-action small';
                    b.textContent = item.display_name;
                    b.addEventListener('click', function () {
                        setPin(item.lat, item.lon, 17);
                        hideResults();
                        if (address && !address.value.trim()) address.value = item.display_name;
                    });
                    results.appendChild(b);
                });
                results.classList.remove('d-none');
                setStatus('Pilih satu tempat dari senarai.');
            })
            .catch(function () { if (id === reqId) setStatus('Carian gagal. Semak sambungan internet.', true); });
    }

    document.getElementById('locSearchBtn').addEventListener('click', doSearch);
    // Enter in the search box searches instead of submitting the form
    search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); doSearch(); } });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#locSearch, #locResults, #locSearchBtn')) hideResults();
    });
})();
</script>
@endpush
