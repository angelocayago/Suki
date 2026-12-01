<?php

namespace App\Providers;

use App\Contracts\SmsSender;
use App\Services\Sms\HttpSmsSender;
use App\Services\Sms\NullSmsSender;
use App\Models\Conversation;
use App\Policies\ConversationPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, fn () => config('services.sms.driver') === 'http'
            ? new HttpSmsSender()
            : new NullSmsSender());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Database\Events\ConnectionEstablished::class,static function($event){
            if($event->connection->getDriverName()==='sqlite')\App\Services\AcademicWalletPaymentContract::registerSqliteGuards($event->connection->getPdo());
        });
        Gate::policy(Conversation::class, ConversationPolicy::class);

        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(fn ($user, string $token) => (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject('Reset your SUKI SHOP password')
            ->greeting('Hi '.($user->first_name ?: 'there').',')
            ->line('We received a request to reset the password for your SUKI SHOP account.')
            ->action('Reset password', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
            ->line('This link expires in '.config('auth.passwords.users.expire').' minutes and can be used once.')
            ->line('If you did not request this, you can ignore this email. Your password will not change.'));

        // Rate limiters are registered lazily: resolving the RateLimiter builds the cache
        // store, which (with CACHE_STORE=database) opens a DB connection. Doing that in
        // boot() made every artisan command - including `package:discover` during the
        // Docker build on Render - require a reachable database.
        $limiters = static function (\Illuminate\Cache\RateLimiter $limiter): void {
            // Brute-force protection for the browser sign-in forms: per account+IP and per IP.
            $limiter->for('web-login', fn (Request $request) => [
                Limit::perMinute(5)->by(mb_strtolower((string) ($request->input('login') ?? $request->input('email'))).'|'.$request->ip()),
                Limit::perMinute(30)->by('ip:'.$request->ip()),
            ]);
            // Password-reset emails: avoid mailbox flooding and enumeration probing.
            $limiter->for('password-reset', fn (Request $request) => [
                Limit::perMinute(3)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perHour(20)->by('ip:'.$request->ip()),
            ]);
        };
        if ($this->app->resolved(\Illuminate\Cache\RateLimiter::class)) {
            $limiters($this->app->make(\Illuminate\Cache\RateLimiter::class));
        } else {
            $this->app->afterResolving(\Illuminate\Cache\RateLimiter::class, $limiters);
        }
        \Illuminate\Support\Facades\Storage::extend('chat_private_s3',fn($app,$config)=>
            \App\Filesystem\PrivateChatS3Filesystem::make($app['filesystem'],$config));
    }
}
