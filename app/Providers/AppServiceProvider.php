<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\User;
use App\Services\Billing\JekoGateway;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\PaystackGateway;
use App\Services\Billing\SimulatedGateway;
use App\Support\CurrentSchool;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentSchool::class);
        // The demo never collects money, whatever its settings say.
        $this->app->bind(PaymentGateway::class, fn ($app) => $app->make(match (config('app.demo') ? 'simulation' : config('billing.provider')) {
            'jeko' => JekoGateway::class,
            'paystack' => PaystackGateway::class,
            'simulation' => SimulatedGateway::class,
        }));
    }

    public function boot(): void
    {
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : explode(',', $proxies));
        }

        // A forgotten relation fails in development instead of slowing down a phone later.
        Model::preventLazyLoading(! $this->app->isProduction());
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }

        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('two-factor|'.$request->user()?->id),
            Limit::perDay(40)->by('two-factor-day|'.$request->user()?->id),
        ]);

        // A whole neighbourhood can share one address on mobile networks.
        RateLimiter::for('applications', fn (Request $request) => Limit::perHour(20)->by($request->ip()));
        // By address too: a stranger must not fill somebody's mailbox.
        RateLimiter::for('signups', fn (Request $request) => [
            Limit::perHour(10)->by('signup|'.$request->ip()),
            Limit::perHour(3)->by('signup-email|'.sha1(is_string($email = $request->input('email')) ? Str::lower($email) : '')),
        ]);
        RateLimiter::for('verification', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
