<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\WatchAccount;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => EnsureUserIsAdmin::class]);
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->is_admin ? '/admin' : '/dashboard');
        // Links in emails use the host of the request, so only our own hosts are accepted.
        $middleware->trustHosts();
        // A changed password logs out every other device.
        $middleware->authenticateSessions();
        $middleware->web(append: [WatchAccount::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
