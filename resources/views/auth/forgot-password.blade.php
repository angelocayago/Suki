<x-auth-shell title="Forgot password" eyebrow="ACCOUNT RECOVERY" heading="Forgot your <span>password?</span>"
              description="Enter the email address on your SUKI SHOP account. We'll email you a secure link to set a new password.">
    <form action="{{ route('password.email') }}" method="POST" class="auth-form" novalidate>
        @csrf
        <div class="field-group">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@gmail.com"
                   autocomplete="email" required autofocus>
        </div>
        <button type="submit" class="auth-submit">Send reset link</button>
    </form>
    <p class="auth-bottom">Remembered it? <a href="{{ route('login') }}">Back to log in</a></p>
</x-auth-shell>
