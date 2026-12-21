<?php

use App\Http\Controllers\HealthController;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: function () {
            // /health didaftarkan di luar grup "web" supaya tidak membuat sesi
            // setiap kali dipanggil healthcheck Docker / Smoke Test Jenkins.
            Route::get('/health', HealthController::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Azure App Service memutus HTTPS di load balancer lalu meneruskan request ke container
        // lewat HTTP dengan header X-Forwarded-Proto. Tanpa ini, asset() dan route() menghasilkan
        // URL http:// sehingga CSS/JS diblokir browser (mixed content) dan form POST ke http://.
        // Alamat load balancer Azure tidak tetap, jadi semua proxy dipercaya ('*').
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
