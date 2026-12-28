<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SanitizeHtmlInput
{
    /**
     * Where students write about their courses, code included: a question on the <table> tag must arrive as
     * it was typed. Blade escapes it on every page (ADR-015).
     *
     * @var list<string>
     */
    public const array VERBATIM_ROUTES = ['community.*', 'materials.*', 'study-plans.*'];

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
     * Complete HTML tags only. Blade escapes every output, so this second layer must never eat
     * text that merely looks like markup: "a<b", "#include <stdio.h>", "List<String>".
     */
    private const string HTML_TAG = '~</?(?:a|abbr|address|article|aside|audio|b|base|blockquote|body|br|button|canvas'
        .'|caption|center|code|dd|details|dialog|div|dl|dt|em|embed|fieldset|figure|font|footer|form|frame|frameset'
        .'|h[1-6]|head|header|hr|html|i|iframe|img|input|label|legend|li|link|main|mark|marquee|math|meta|nav|noscript'
        .'|object|ol|option|p|param|picture|pre|q|s|script|section|select|small|source|span|strike|strong|style|sub'
        .'|summary|sup|svg|table|tbody|td|template|textarea|tfoot|th|thead|title|tr|u|ul|video)'
        .'(?:[\s/]+[a-z][\w:-]*\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'<>]+))*[\s/]*>~';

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

        $verbatim = $request->routeIs(...self::VERBATIM_ROUTES);

        if ($request->query->count() > 0) {
            /** @var array<array-key, mixed> $query */
            $query = $request->query->all();
            $request->query->replace($this->sanitizeArray($query, $except, $verbatim));
        }

        if ($request->request->count() > 0) {
            /** @var array<array-key, mixed> $body */
            $body = $request->request->all();
            $request->request->replace($this->sanitizeArray($body, $except, $verbatim));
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
    private function sanitizeArray(array $data, array $except, bool $verbatim): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, $except, true)) {
                $sanitized[$key] = $value;

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeArray($value, $except, $verbatim);

                continue;
            }

            if (is_string($value)) {
                $sanitized[$key] = $this->sanitizeString($value, $verbatim);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function sanitizeString(string $value, bool $verbatim): string
    {
        if ($value === '') {
            return '';
        }

        // Strip null bytes and non-printable control characters while preserving \t, \n, \r.
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        if ($verbatim) {
            return $clean;
        }

        // Remove full <script> and <style> blocks including their contents.
        $clean = preg_replace('#<\s*(script|style)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $clean) ?? '';

        // Strip any remaining HTML tags.
        $clean = preg_replace(self::HTML_TAG, '', $clean) ?? '';

        // Strip dangerous URI schemes ("JavaScript: a title" is text, "javascript:alert(1)" is not).
        $clean = preg_replace('/\b(?:javascript|vbscript)\s*:(?=\S)|\bdata\s*:\s*text\/html/i', '', $clean) ?? '';

        return $clean;
    }
}
