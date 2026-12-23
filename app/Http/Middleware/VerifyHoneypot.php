<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyHoneypot
{
    private const array MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Reject automated spam submissions when the hidden honeypot field is populated.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array(strtoupper($request->method()), self::MUTATING_METHODS, true) && $request->filled('website_url')) {
            abort(422, 'Richiesta rifiutata dal controllo anti-spam.');
        }

        return $next($request);
    }
}
