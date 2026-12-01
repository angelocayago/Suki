<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\IdentityNormalizer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * "Forgot password" for every web account type.
 *
 * - The response never reveals whether an email is registered.
 * - Tokens are Laravel's hashed, single-use, 60-minute broker tokens.
 * - Resetting a password does not bypass contact verification, approval or
 *   suspension: the normal login checks still apply afterwards.
 */
class PasswordResetController extends Controller
{
    public const GENERIC_SENT = 'If an account uses that email address, we sent a password reset link. Check your inbox and spam folder.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $email = IdentityNormalizer::email($data['email']);

        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->first();
        if ($user && ! $user->is_suspended) {
            try {
                $status = Password::broker()->sendResetLink(['email' => $user->email]);
                if ($status !== Password::RESET_LINK_SENT && $status !== Password::RESET_THROTTLED) {
                    Log::warning('Password reset link was not sent.', ['user_id' => $user->id, 'status' => $status]);
                }
            } catch (\Throwable $exception) {
                // Mail transport failure. Logged for the operator, never shown to the visitor.
                Log::error('Password reset email delivery failed.', ['user_id' => $user->id, 'exception' => $exception::class]);
            }
        }

        return back()->with('success', self::GENERIC_SENT);
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(IdentityNormalizer::email($data['email']))])->first();

        $status = Password::broker()->reset(
            ['email' => $user?->email ?? $data['email'], 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
            function (User $account, string $password): void {
                $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($account));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has expired. Please request a new one.']);
        }

        return redirect()->route($user?->hasRole('rider') ? 'rider.login' : 'login')
            ->with('success', 'Your password has been reset. You can now log in with your new password.');
    }
}
