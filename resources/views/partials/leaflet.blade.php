{{-- Leaflet map library (OpenStreetMap), loaded once per page --}}
@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
              integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
        <style>
            .ss-pin { width: 26px; height: 26px; border-radius: 50% 50% 50% 0; background: var(--ss-orange);
                      transform: rotate(-45deg); border: 3px solid #fff; box-shadow: 0 2px 6px rgba(0,0,0,.35); }
            .ss-map { width: 100%; border-radius: var(--ss-radius, 12px); border: 1px solid var(--ss-border); z-index: 0; background: #e8eef5; }
        </style>
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            window.ssPinIcon = function () {
                return L.divIcon({ className: '', html: '<div class="ss-pin"></div>', iconSize: [26, 26], iconAnchor: [13, 26] });
            };
            window.ssTiles = function (map) {
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
            };
        </script>
    @endpush
@endonce
