<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        RateLimiter::for('register', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by(Str::lower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(30)->by($r->ip()),
        ]);

        // Password reset links point at the React app (built later)
        ResetPassword::createUrlUsing(fn ($user, string $token) => config('app.frontend_url')
            .'/reset-password?token='.$token.'&email='.urlencode($user->getEmailForPasswordReset()));

        RateLimiter::for('password-reset', fn (Request $r) => [
            Limit::perMinute(3)->by(Str::lower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perHour(10)->by($r->ip()),
        ]);
        RateLimiter::for('verification-email', fn (Request $r) => Limit::perMinute(3)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('change-password', fn (Request $r) => Limit::perMinute(5)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('document-upload', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('room-create', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('join-room', fn (Request $r) => [
            Limit::perMinute(10)->by('min|'.($r->user()?->id ?: $r->ip())),
            Limit::perHour(50)->by('hour|'.($r->user()?->id ?: $r->ip())),
        ]);

        RateLimiter::for('post-create', fn (Request $r) => [
            Limit::perMinute(5)->by('min|'.($r->user()?->id ?: $r->ip())),
            Limit::perHour(30)->by('hour|'.($r->user()?->id ?: $r->ip())),
        ]);
        RateLimiter::for('paper-email', fn (Request $r) => [
            Limit::perMinute(2)->by('min|'.($r->user()?->id ?: $r->ip())),
            Limit::perHour(10)->by('hour|'.($r->user()?->id ?: $r->ip())),
        ]);

        RateLimiter::for('comment-create', fn (Request $r) => [
            Limit::perMinute(10)->by('min|'.($r->user()?->id ?: $r->ip())),
            Limit::perHour(100)->by('hour|'.($r->user()?->id ?: $r->ip())),
        ]);
        
        RateLimiter::for('like', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('contact-request', fn (Request $r) => [
            Limit::perHour(5)->by('hour|'.($r->user()?->id ?: $r->ip())),
            Limit::perDay(15)->by('day|'.($r->user()?->id ?: $r->ip())),
        ]);

        RateLimiter::for('video-challenge', fn (Request $r) => Limit::perHour(10)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('video-upload', fn (Request $r) => Limit::perHour(5)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('report', fn (Request $r) => Limit::perHour(10)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('public-content', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        RateLimiter::for('review', fn (Request $r) => Limit::perHour(5)->by($r->user()?->id ?: $r->ip()));

        RateLimiter::for('chat-send', fn (Request $r) => Limit::perMinute(30)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('chat-read', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('resource-upload', fn (Request $r) => Limit::perHour(20)->by($r->user()?->id ?: $r->ip()));
        
    }
}
