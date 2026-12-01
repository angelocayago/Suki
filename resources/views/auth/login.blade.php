<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Log In - SUKI SHOP</title>

    @vite([
        'resources/css/auth.css',
        'resources/js/app.js'
    ])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap"
        rel="stylesheet"
    >

    <script defer src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="{{ asset('css/suki-system.css') }}?v={{ @filemtime(public_path('css/suki-system.css')) }}">
</head>


<body class="public-auth-simple">

<div class="auth-page">


    <!-- =====================================================
         LEFT - SUKI BRAND / LIFESTYLE
    ====================================================== -->

    <section
        class="auth-brand"
        style="--auth-bg: url('{{ asset('images/auth/auth-lifestyle.png') }}');"
    >

        <div class="auth-brand-content">


            <div class="auth-brand-logo">

                <img
                    src="{{ asset('images/suki-logo.png') }}"
                    alt="SUKI SHOP"
                >

                <span>
                    Your Everyday Marketplace
                </span>

            </div>



            <div class="auth-message">

                <h1>
                    Good Products.
                    <br>
                    <span>Brighter Days.</span>
                </h1>


                <p>
                    SUKI SHOP brings you everyday essentials from trusted
                    sellers — for a simpler, brighter everyday.
                </p>



                <div class="auth-benefits">


                    <div class="auth-benefit">

                        <div class="auth-benefit-icon">
                            <i data-lucide="leaf"></i>
                        </div>

                        <p>
                            <strong>Quality Products</strong>
                            Everyday essentials from trusted sellers.
                        </p>

                    </div>



                    <div class="auth-benefit">

                        <div class="auth-benefit-icon">
                            <i data-lucide="truck"></i>
                        </div>

                        <p>
                            <strong>Fast & Reliable Delivery</strong>
                            Get what you need, when you need it.
                        </p>

                    </div>



                    <div class="auth-benefit">

                        <div class="auth-benefit-icon">
                            <i data-lucide="shield-check"></i>
                        </div>

                        <p>
                            <strong>A Trusted Marketplace</strong>
                            A safer, simpler way to shop everyday essentials.
                        </p>

                    </div>


                </div>

            </div>


        </div>

    </section>



    <!-- =====================================================
         RIGHT - LOGIN
    ====================================================== -->

    <section class="auth-form-side">


        <a
            href="{{ url('/') }}"
            class="back-home"
        >
            ← Back to SUKI SHOP
        </a>



        <div class="auth-form-container">


            <p class="auth-eyebrow">
                WELCOME BACK
            </p>


            <h2>
                Log in to <span>SUKI SHOP</span>
            </h2>


            <p class="auth-description">
                Access your account and continue your SUKI journey.
            </p>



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



            <form
                action="{{ route('login.submit') }}"
                method="POST"
                class="auth-form"
            >

                @csrf


                <div class="field-group">

                    <label for="login">
                        Phone Number or Gmail
                    </label>

                    <input
                        type="text"
                        id="login"
                        name="login"
                        value="{{ old('login') }}"
                        placeholder="e.g. name@gmail.com or 09XXXXXXXXX"
                        autocomplete="username"
                        required
                    >

                </div>



                <div class="field-group">


                    <div class="field-label-row">

                        <label for="password">
                            Password
                        </label>

                        <a href="{{ route('password.request') }}" class="auth-link-inline">Forgot password?</a>

                    </div>


                    <div class="password-input-wrap">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="passwordToggle"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <i data-lucide="eye"></i>
                        </button>

                    </div>

                </div>



                <div class="remember-row">

                    <label for="remember">

                        <input
                            type="checkbox"
                            id="remember"
                            name="remember"
                            value="1"
                            {{ old('remember') ? 'checked' : '' }}
                        >

                        <span>Remember me</span>

                    </label>

                </div>



                <button
                    type="submit"
                    class="auth-submit"
                >
                    Log In →
                </button>

            </form>



            <div class="auth-divider">
                <span>OR</span>
            </div>

            <a href="{{ route('auth.google.redirect', ['intent' => 'buyer']) }}" class="auth-google">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                </svg>
                Continue with Google
            </a>



            <p class="auth-bottom">

                Don't have a SUKI SHOP account?

                <a href="{{ route('register') }}">
                    Create Account
                </a>

            </p>


        </div>

    </section>


</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) {
            lucide.createIcons();
        }

        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('passwordToggle');

        if (passwordInput && passwordToggle) {
            passwordToggle.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';

                passwordInput.type = isHidden ? 'text' : 'password';

                passwordToggle.setAttribute(
                    'aria-label',
                    isHidden ? 'Hide password' : 'Show password'
                );

                passwordToggle.setAttribute(
                    'aria-pressed',
                    isHidden ? 'true' : 'false'
                );

                passwordToggle.innerHTML = isHidden
                    ? '<i data-lucide="eye-off"></i>'
                    : '<i data-lucide="eye"></i>';

                if (window.lucide) {
                    lucide.createIcons();
                }
            });
        }
    });
</script>

</body>
</html>
