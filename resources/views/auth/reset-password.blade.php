<x-auth-shell title="Set a new password" eyebrow="ACCOUNT RECOVERY" heading="Set a new <span>password</span>"
              description="Choose a password with at least 8 characters, including letters and numbers.">
    <form action="{{ route('password.update') }}" method="POST" class="auth-form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field-group">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
        </div>
        <div class="field-group">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
            <p class="auth-hint">At least 8 characters, with letters and numbers.</p>
        </div>
        <div class="field-group">
            <label for="password_confirmation">Confirm new password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        </div>
        <button type="submit" class="auth-submit">Update password</button>
    </form>
</x-auth-shell>
