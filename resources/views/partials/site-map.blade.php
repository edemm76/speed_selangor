{{--
    Read-only map of the site location.
    @include('partials.site-map', ['application' => $application, 'height' => 220])
--}}
@php $h = $height ?? 220; @endphp
@if ($application->latitude && $application->longitude)
    @include('partials.leaflet')
    <div id="site-map-{{ $application->application_id }}" class="ss-map ss-site-map" style="height: {{ $h }}px"
         data-lat="{{ $application->latitude }}" data-lng="{{ $application->longitude }}"
         role="img" aria-label="Peta lokasi tapak projek"></div>
    <div class="d-flex justify-content-between small mt-1">
        <span class="text-muted">{{ $application->latitude }}, {{ $application->longitude }}</span>
        <a href="https://www.google.com/maps?q={{ $application->latitude }},{{ $application->longitude }}" target="_blank" rel="noopener">
            <i class="bi bi-box-arrow-up-right"></i> Buka di Google Maps
        </a>
    </div>
    @once
        @push('scripts')
            <script>
                document.querySelectorAll('.ss-site-map').forEach(function (el) {
                    if (typeof L === 'undefined') { el.innerHTML = '<div class="p-3 small text-muted">Peta tidak dapat dimuatkan.</div>'; return; }
                    const p = [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)];
                    const map = L.map(el, { scrollWheelZoom: false }).setView(p, 16);
                    ssTiles(map);
                    L.marker(p, { icon: ssPinIcon() }).addTo(map);
                    setTimeout(function () { map.invalidateSize(); }, 200);
                });
            </script>
        @endpush
    @endonce
@else
    <div class="text-muted small"><i class="bi bi-geo-alt"></i> Lokasi tidak dipin.</div>
@endif
