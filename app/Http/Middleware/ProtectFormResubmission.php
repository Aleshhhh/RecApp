<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevents browser back-button form resubmission and duplicate mutations:
 * 1. Consumes single-use per-form nonces (`_form_nonce`) and aborts with HTTP 419 on replay.
 * 2. Rotates the CSRF token and regenerates the session ID after every successful form mutation.
 * 3. Injects fresh unique `_form_nonce` fields into every HTML form containing `@csrf`.
 * 4. Sends strict `no-store` headers on HTML responses to disable browser bfcache.
 */
final class ProtectFormResubmission
{
    public const string NONCE_FIELD = '_form_nonce';

    private const string SESSION_KEY = '_recapp_form_nonces';

    private const int MAX_ACTIVE_NONCES = 40;

    private const int NONCE_TTL_SECONDS = 7200;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isMutation = in_array($request->getMethod(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);

        if ($isMutation && $request->hasSession()) {
            if ($request->has('_token')) {
                $submittedToken = $request->input('_token');
                $sessionToken = $request->session()->token();

                if (! is_string($submittedToken) || $sessionToken === '' || ! hash_equals($sessionToken, $submittedToken)) {
                    abort(419, 'Token CSRF scaduto o non valido. Non è consentito tornare indietro e reinviare il modulo.');
                }
            }

            if ($request->has(self::NONCE_FIELD)) {
                $submittedNonce = $request->input(self::NONCE_FIELD);

                if (! is_string($submittedNonce) || ! $this->consumeNonce($request, $submittedNonce)) {
                    abort(419, 'Modulo già inviato o scaduto. Non è consentito tornare indietro e reinviare la stessa operazione.');
                }
            }
        }

        $response = $next($request);

        if ($isMutation && $this->shouldRotateSessionAfterMutation($request, $response)) {
            $request->session()->regenerateToken();
            $request->session()->migrate(false);
        }

        if ($this->isHtmlResponse($response)) {
            $this->applyNoStoreHeaders($response);

            if ($request->hasSession() && $request->session()->isStarted()) {
                $this->injectFormNonces($request, $response);
            }
        }

        return $response;
    }

    private function shouldRotateSessionAfterMutation(Request $request, Response $response): bool
    {
        if ($request->expectsJson() || $request->ajax()) {
            return false;
        }

        if (! $request->hasSession() || ! $request->session()->isStarted()) {
            return false;
        }

        // Logout already invalidates the session and regenerates its token.
        if ($request->routeIs('identity.logout')) {
            return false;
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 400) {
            return false;
        }

        // Keep the current CSRF token on validation error redirects so the user can fix inputs.
        if ($request->session()->has('errors')) {
            return false;
        }

        return true;
    }

    private function isHtmlResponse(Response $response): bool
    {
        $contentType = (string) $response->headers->get('Content-Type', '');

        if ($contentType !== '') {
            return str_contains(strtolower($contentType), 'text/html');
        }

        return $response instanceof IlluminateResponse;
    }

    private function applyNoStoreHeaders(Response $response): void
    {
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    private function injectFormNonces(Request $request, Response $response): void
    {
        $content = $response->getContent();
        if (! is_string($content) || $content === '' || ! str_contains($content, 'name="_token"')) {
            return;
        }

        $nonces = $this->activeNonces($request);
        $now = time();
        $updated = false;

        $injected = preg_replace_callback(
            '/<input\b(?=[^>]*\btype=["\']hidden["\'])(?=[^>]*\bname=["\']_token["\'])[^>]*>/i',
            static function (array $matches) use (&$nonces, &$updated, $now): string {
                $nonce = bin2hex(random_bytes(16));
                $nonces[$nonce] = $now;
                $updated = true;

                return $matches[0].'<input type="hidden" name="'.self::NONCE_FIELD.'" value="'.$nonce.'">';
            },
            $content,
        );

        if (! $updated || ! is_string($injected)) {
            return;
        }

        if (count($nonces) > self::MAX_ACTIVE_NONCES) {
            $nonces = array_slice($nonces, -self::MAX_ACTIVE_NONCES, null, true);
        }

        $request->session()->put(self::SESSION_KEY, $nonces);

        // setContent() replaces the view the page was made from with plain text: whoever reads it next still needs the view.
        $view = $response instanceof IlluminateResponse ? $response->original : null;
        $response->setContent($injected);
        if ($response instanceof IlluminateResponse) {
            $response->original = $view;
        }
    }

    private function consumeNonce(Request $request, string $nonce): bool
    {
        if (preg_match('/^[a-f0-9]{32}$/', $nonce) !== 1) {
            return false;
        }

        $nonces = $this->activeNonces($request);

        if (! array_key_exists($nonce, $nonces)) {
            return false;
        }

        unset($nonces[$nonce]);
        $request->session()->put(self::SESSION_KEY, $nonces);

        return true;
    }

    /**
     * @return array<string, int>
     */
    private function activeNonces(Request $request): array
    {
        $raw = $request->session()->get(self::SESSION_KEY, []);
        if (! is_array($raw)) {
            return [];
        }

        $cutoff = time() - self::NONCE_TTL_SECONDS;
        $valid = [];

        foreach ($raw as $token => $issuedAt) {
            if (is_string($token) && is_int($issuedAt) && $issuedAt >= $cutoff) {
                $valid[$token] = $issuedAt;
            }
        }

        return $valid;
    }
}
