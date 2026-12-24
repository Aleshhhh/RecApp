<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SanitizeHtmlInput
{
    /**
     * Input field names excluded from HTML/tag stripping.
     *
     * @var list<string>
     */
    private const array EXCEPT_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'password_visible',
        'password_confirmation_visible',
        '_token',
    ];

    /**
     * Handle an incoming request by sanitizing string inputs against XSS payloads.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $except = self::EXCEPT_KEYS;
        if ($request->routeIs('admin.parameters.update')) {
            $except[] = 'value';
        }

        if ($request->query->count() > 0) {
            /** @var array<array-key, mixed> $query */
            $query = $request->query->all();
            $request->query->replace($this->sanitizeArray($query, $except));
        }

        if ($request->request->count() > 0) {
            /** @var array<array-key, mixed> $body */
            $body = $request->request->all();
            $request->request->replace($this->sanitizeArray($body, $except));
        }

        return $next($request);
    }

    /**
     * Recursively sanitize array values while preserving exempted keys.
     *
     * @param  array<array-key, mixed>  $data
     * @param  list<string>  $except
     * @return array<array-key, mixed>
     */
    private function sanitizeArray(array $data, array $except): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, $except, true)) {
                $sanitized[$key] = $value;

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value, $except);

                continue;
            }

            if (is_string($value)) {
                $sanitized[$key] = $this->sanitizeString($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function sanitizeString(string $value): string
    {
        if ($value === '') {
            return '';
        }

        // Strip null bytes and non-printable control characters while preserving \t, \n, \r.
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        // Remove full <script> and <style> blocks including their contents.
        $clean = preg_replace('#<\s*(script|style)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $clean) ?? '';

        // Strip any remaining HTML/PHP tags.
        $clean = strip_tags($clean);

        // Strip dangerous URI schemes.
        $clean = preg_replace('/\b(?:javascript|vbscript)\s*:|\bdata\s*:\s*text\/html/i', '', $clean) ?? '';

        return $clean;
    }
}
