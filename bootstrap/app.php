<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\ProtectFormResubmission;
use App\Http\Middleware\RecordDailyAccess;
use App\Http\Middleware\SanitizeHtmlInput;
use App\Http\Middleware\VerifyHoneypot;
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
        $middleware->web(append: [
            ProtectFormResubmission::class,
            SanitizeHtmlInput::class,
            RecordDailyAccess::class,
        ]);

        // The links in the emails carry the site name written in the request: outside local only the one in APP_URL
        // gets an answer (ADR-021).
        $middleware->trustHosts();

        // A new password signs out the sessions opened with the old one.
        $middleware->authenticateSessions();

        // Interface preferences written by resources/js/store.js and read by the layouts.
        $middleware->encryptCookies(except: ['recapp_theme', 'recapp_compact']);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'honeypot' => VerifyHoneypot::class,
        ]);

        $middleware->redirectGuestsTo(fn (): string => route('identity.login'));
        $middleware->redirectUsersTo(fn (): string => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
