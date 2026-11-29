<?php

use App\Http\Middleware\AdminSessionFallback;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureKycVerified;
use App\Http\Middleware\MarketDataCacheOnly;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SwitchAdminSessionCookie;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Must run before StartSession so /admin/* requests use their own
        // session cookie — see the class docblock for why.
        $middleware->web(prepend: [
            SwitchAdminSessionCookie::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        // Page renders never wait on Binance/Indodax/CoinGecko: market data is
        // read from the scheduler-warmed cache only (polls and POSTs excluded).
        $middleware->web(append: [
            MarketDataCacheOnly::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'account.active' => EnsureAccountIsActive::class,
            'kyc.verified' => EnsureKycVerified::class,
            'chat.attachment.auth' => AdminSessionFallback::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
