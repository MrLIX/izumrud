<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        $tooMany = fn () => response()->json(['message' => __('site.errors.rate_limit')], 429);

        RateLimiter::for('bookings', fn (Request $r) => [
            Limit::perMinute(5)->by('b-min:'.$r->ip())->response($tooMany),
            Limit::perHour(20)->by('b-hour:'.$r->ip())->response($tooMany),
        ]);
        RateLimiter::for('reviews', fn (Request $r) => [
            Limit::perMinute(3)->by('r-min:'.$r->ip())->response($tooMany),
            Limit::perDay(10)->by('r-day:'.$r->ip())->response($tooMany),
        ]);
        RateLimiter::for('public-read', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        RateLimiter::for('telegram', fn (Request $r) => Limit::perMinute(300)->by($r->ip()));
        RateLimiter::for('admin-login', fn (Request $r) => [
            Limit::perMinute(5)->by('l:'.mb_strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perHour(30)->by('lh:'.$r->ip()),
        ]);
    }
}
