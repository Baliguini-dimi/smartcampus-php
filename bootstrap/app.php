<?php

use App\Http\Controllers\Billing\PaymentMessageController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureSubscription;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\ProtectDemo;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrentSchool;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Outside the web group: the payment provider has no session and no form token.
        then: fn () => Route::post('paiements/messages', PaymentMessageController::class)->middleware('throttle:120,1')->name('billing.messages'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'school' => SetCurrentSchool::class,
            'subscription' => EnsureSubscription::class,
            'two-factor' => EnsureTwoFactor::class,
        ]);

        // The school must be known before the models of the URL are read.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetCurrentSchool::class);

        $middleware->append(SecurityHeaders::class);
        // A new password closes the other devices, a blocked account closes everywhere.
        $middleware->authenticateSessions();
        $middleware->web(append: [EnsureActiveAccount::class, ProtectDemo::class]);
        $middleware->redirectUsersTo('/espace');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
    })->create();
