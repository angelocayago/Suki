@props(['title', 'eyebrow', 'heading', 'description'])
{{-- Shared shell for small auth pages (forgot / reset password). Uses the existing auth.css design. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - SUKI SHOP</title>
    @vite(['resources/css/auth.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/suki-system.css') }}?v={{ @filemtime(public_path('css/suki-system.css')) }}">
</head>
<body class="public-auth-simple">
<div class="auth-page">
    <section class="auth-brand" style="--auth-bg: url('{{ asset('images/auth/auth-lifestyle.png') }}');">
        <div class="auth-brand-content">
            <div class="auth-brand-logo">
                <img src="{{ asset('images/suki-logo.png') }}" alt="SUKI SHOP">
                <span>Your Everyday Marketplace</span>
            </div>
            <div class="auth-message">
                <h1>Good Products.<br><span>Brighter Days.</span></h1>
                <p>Account recovery is quick and secure. Reset links expire after one hour and work only once.</p>
            </div>
        </div>
    </section>

    <section class="auth-form-side">
        <a href="{{ route('login') }}" class="back-home">← Back to log in</a>
        <div class="auth-form-container">
            <p class="auth-eyebrow">{{ $eyebrow }}</p>
            <h2>{!! $heading !!}</h2>
            <p class="auth-description">{{ $description }}</p>

            @if (session('success'))
                <div class="auth-success" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="auth-error" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{ $slot }}
        </div>
    </section>
</div>
</body>
</html>
