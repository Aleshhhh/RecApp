<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prevents browser back-button form resubmission and duplicate mutations:
 * 1. Injects a signed single-use code (`_form_nonce`) into every HTML form containing `@csrf`.
 * 2. Aborts with HTTP 419 when a form comes back without its code, with a forged one or with one already used.
 * 3. Sends strict `no-store` headers on HTML responses to disable browser bfcache.
 * 4. Tells the next page which form arrived, so the browser forgets the text it was keeping (ADR-019).
 *
 * It remembers the used codes, not the open ones: a list of open forms would need a limit, and two pages
 * opened at the same moment would overwrite each other's (ADR-018).
 */
final class ProtectFormResubmission
{
    public const string NONCE_FIELD = '_form_nonce';

    /** A day: a session left alone ends long before, and then the CSRF token refuses the form by itself. */
    private const int REMEMBER_USED_SECONDS = 86400;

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

            // Our forms carry both fields. The scripts of the pages send JSON with the CSRF header, and neither field.
            if ($request->hasAny(['_token', self::NONCE_FIELD]) && ! $this->consumeNonce($request)) {
                abort(419, 'Modulo già inviato o scaduto. Non è consentito tornare indietro e reinviare la stessa operazione.');
            }
        }

        $response = $next($request);

        if ($isMutation && $request->hasSession() && $response->isRedirection()) {
            $request->session()->flash('taken_form', $request->url());
        }

        if ($this->isHtmlResponse($response)) {
            $this->applyNoStoreHeaders($response);

            if ($request->hasSession() && $request->session()->isStarted()) {
                $this->injectFormNonces($request, $response);
            }
        }

        return $response;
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

        $injected = preg_replace_callback(
            '/<input\b(?=[^>]*\btype=["\']hidden["\'])(?=[^>]*\bname=["\']_token["\'])[^>]*>/i',
            fn (array $matches): string => $matches[0].'<input type="hidden" name="'.self::NONCE_FIELD.'" value="'.$this->nonce($request, bin2hex(random_bytes(8))).'">',
            $content,
        ) ?? throw new RuntimeException('Codici dei moduli non inseriti: '.preg_last_error_msg());

        // setContent() replaces the view the page was made from with plain text: whoever reads it next still needs the view.
        $view = $response instanceof IlluminateResponse ? $response->original : null;
        $response->setContent($injected);
        if ($response instanceof IlluminateResponse) {
            $response->original = $view;
        }
    }

    private function consumeNonce(Request $request): bool
    {
        $nonce = $request->input(self::NONCE_FIELD);

        if (! is_string($nonce) || ! hash_equals($this->nonce($request, substr($nonce, 0, 16)), $nonce)) {
            return false;
        }

        // add() is atomic: of two identical requests sent at the same moment only one gets through.
        return Cache::add('form-nonce:'.$nonce, true, self::REMEMBER_USED_SECONDS);
    }

    /**
     * A random half followed by its signature, valid only in the session it was made for.
     */
    private function nonce(Request $request, string $random): string
    {
        return $random.substr(hash_hmac('sha256', $request->session()->token().$random, config()->string('app.key')), 0, 16);
    }
}
