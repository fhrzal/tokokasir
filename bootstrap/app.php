<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureKasirSchedule;
use App\Http\Middleware\EnsureOpenShift;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(append: [EnsureActiveAccount::class]);
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureActiveAccount::class);

        $middleware->alias([
            'role' => EnsureRole::class,
            'shift.open' => EnsureOpenShift::class,
            'jadwal' => EnsureKasirSchedule::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->user()->homeRoute());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
