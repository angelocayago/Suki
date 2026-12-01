<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? 'SUKI SHOP' }}</title>
    @stack('head')

    {{-- Vite / Laravel Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('components.theme-preload')

    {{-- Poppins Font --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet"
    >

    {{-- Lucide Icons --}}
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="{{ asset('css/suki-system.css') }}?v={{ @filemtime(public_path('css/suki-system.css')) }}">
</head>

<body @class(['bg-[#F8FAF8] text-[#1F2937] antialiased', 'suki-buyer-shell' => auth()->check() && auth()->user()->isBuyer()])>

    {{-- ==========================================
         BUYER NAVIGATION
    =========================================== --}}
    @include('components.buyer-navbar')


    {{-- ==========================================
         MAIN CONTENT
    =========================================== --}}
    <main class="min-h-screen" data-suki-main>
        @if(request()->routeIs('buyer.shop', 'buyer.product', 'buyer.cart', 'buyer.wishlist', 'buyer.home', 'buyer.stores.show'))
            @include('buyer.partials.action-feedback')
        @endif
        @yield('content')
    </main>


    {{-- ==========================================
         FOOTER
    =========================================== --}}
    @include('components.footer')
    @include('components.shopping-assistant')


    {{-- ==========================================
         PAGE-SPECIFIC SCRIPTS
    =========================================== --}}
    @stack('scripts')


    {{-- ==========================================
         LUCIDE ICON INITIALIZATION
    =========================================== --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>

    @include('components.logout-confirmation')
</body>

</html>
