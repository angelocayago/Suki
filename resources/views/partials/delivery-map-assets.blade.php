{{-- Leaflet 1.9.4 (stable, pinned) + SUKI map module. No API key required. --}}
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<link rel="stylesheet" href="{{ asset('css/suki-delivery-map.css') }}?v={{ @filemtime(public_path('css/suki-delivery-map.css')) }}">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="{{ asset('js/suki-delivery-map.js') }}?v={{ @filemtime(public_path('js/suki-delivery-map.js')) }}"></script>
