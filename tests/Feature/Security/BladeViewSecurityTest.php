<?php

declare(strict_types=1);

use App\Http\Middleware\SanitizeHtmlInput;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * @return list<string>
 */
function bladeViewPaths(): array
{
    $files = File::allFiles(resource_path('views'));
    $paths = [];

    foreach ($files as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php')) {
            $paths[] = $file->getPathname();
        }
    }

    sort($paths);

    return $paths;
}

test('no blade view uses unescaped output, x-html, or innerHTML', function (): void {
    $violations = [];

    foreach (bladeViewPaths() as $path) {
        $content = File::get($path);

        if (preg_match('/\{!!|x-html\b|innerHTML\b|outerHTML\b|document\.write\b/i', $content) === 1) {
            $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
        }
    }

    expect($violations)->toBe([]);
});

test('no blade view contains raw script tags, style tags, or inline style attributes', function (): void {
    $violations = [];

    foreach (bladeViewPaths() as $path) {
        $content = File::get($path);

        if (preg_match('/<\s*script\b|<\s*style\b|\bstyle\s*=\s*["\']/i', $content) === 1) {
            $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
        }
    }

    expect($violations)->toBe([]);
});

test('no blade view contains inline HTML event handler attributes', function (): void {
    $violations = [];

    foreach (bladeViewPaths() as $path) {
        $content = File::get($path);

        if (preg_match('/\bon(?:click|change|submit|error|load|input|keyup|keydown|focus|blur|mouseover)\s*=/i', $content) === 1) {
            $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
        }
    }

    expect($violations)->toBe([]);
});

test('every mutating POST form in blade views includes @csrf', function (): void {
    $violations = [];

    foreach (bladeViewPaths() as $path) {
        $content = File::get($path);

        if (preg_match_all('/<form\b[^>]*method\s*=\s*["\']POST["\'][^>]*>(.*?)<\/form>/is', $content, $matches) > 0) {
            foreach ($matches[1] as $formBody) {
                if (preg_match('/@csrf\b/', $formBody) !== 1) {
                    $violations[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
                }
            }
        }
    }

    expect($violations)->toBe([]);
});

test('all text inputs and textareas use shared sanitized UI components', function (): void {
    $allowedFiles = [
        'resources/views/components/ui/input.blade.php',
        'resources/views/components/ui/textarea.blade.php',
        'resources/views/components/ui/select.blade.php',
        'resources/views/components/ui/password-field.blade.php',
        'resources/views/components/ui/honeypot.blade.php',
    ];

    $violations = [];

    foreach (bladeViewPaths() as $path) {
        $relative = str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $path));
        if (in_array($relative, $allowedFiles, true)) {
            continue;
        }

        $content = File::get($path);
        if (preg_match_all('/<(input|textarea|select)\b([^>]*)>/is', $content, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $match) {
                $tag = strtolower($match[1]);
                $attrs = $match[2];

                if ($tag === 'input' && preg_match('/type\s*=\s*["\'](?:hidden|checkbox|radio|file)["\']/i', $attrs) === 1) {
                    continue;
                }

                if (str_contains($attrs, 'data-safe-input')) {
                    continue;
                }

                $violations[] = $relative.': <'.$tag.'>';
            }
        }
    }

    expect($violations)->toBe([]);
    expect(File::get(resource_path('views/components/ui/input.blade.php')))->toContain('data-safe-input');
    expect(File::get(resource_path('views/components/ui/textarea.blade.php')))->toContain('data-safe-input');
});

test('@script and @css directives push scripts and styles into Blade stacks', function (): void {
    $compiled = Blade::compileString(
        "@script\nconsole.log('ok');\n@endscript\n@css\n.demo { color: red; }\n@endcss"
    );

    expect($compiled)
        ->toContain("\$__env->startPush('scripts')")
        ->toContain('<script>')
        ->toContain('</script>')
        ->toContain("\$__env->startPush('styles')")
        ->toContain('<style>')
        ->toContain('</style>')
        ->toContain('$__env->stopPush()');
});

test('SanitizeHtmlInput strips XSS payloads while preserving passwords and admin JSON values', function (): void {
    $middleware = new SanitizeHtmlInput;

    $request = Request::create('/materials?q='.urlencode('<script>alert(1)</script>Analisi'), 'POST', [
        'title' => '<img src=x onerror=alert(1)>Appunti <b>Utili</b>',
        'notes' => '<style>body{display:none}</style>javascript:alert(1) Testo ok',
        'nested' => [
            'prompt' => '<svg onload=alert(1)>Domanda 1',
        ],
        'password' => 'P@ss<script>123',
        'password_confirmation' => 'P@ss<script>123',
        'current_password' => 'Old<Pass>!',
        'value' => '<b>not json route</b>',
    ]);

    $captured = null;
    $middleware->handle($request, static function (Request $req) use (&$captured): Response {
        $captured = $req;

        return new Response('ok');
    });

    expect($captured)->not->toBeNull();
    expect($captured->query->get('q'))->toBe('Analisi');
    expect($captured->request->get('title'))->toBe('Appunti Utili');
    expect($captured->request->get('notes'))->toBe('alert(1) Testo ok');
    expect($captured->request->all()['nested']['prompt'])->toBe('Domanda 1');
    expect($captured->request->get('password'))->toBe('P@ss<script>123');
    expect($captured->request->get('password_confirmation'))->toBe('P@ss<script>123');
    expect($captured->request->get('current_password'))->toBe('Old<Pass>!');
    expect($captured->request->get('value'))->toBe('not json route');

    // Admin parameter update must preserve JSON string values intact.
    $adminRequest = Request::create('/admin/parameters/1', 'PATCH', [
        'value' => '{"5":25,"10":50}',
        'description' => '<script>x</script>Parametro',
    ]);
    $route = (new Route('PATCH', '/admin/parameters/{parameter}', static fn (): string => 'ok'))
        ->name('admin.parameters.update');
    $route->bind($adminRequest);
    $adminRequest->setRouteResolver(static fn (): Route => $route);

    $capturedAdmin = null;
    $middleware->handle($adminRequest, static function (Request $req) use (&$capturedAdmin): Response {
        $capturedAdmin = $req;

        return new Response('ok');
    });

    expect($capturedAdmin)->not->toBeNull();
    expect($capturedAdmin->request->get('value'))->toBe('{"5":25,"10":50}');
    expect($capturedAdmin->request->get('description'))->toBe('Parametro');
});

test('SanitizeHtmlInput keeps formulas, code and titles that only look like markup', function (string $text): void {
    $captured = null;
    (new SanitizeHtmlInput)->handle(
        Request::create('/threads/create', 'POST', ['body' => $text]),
        static function (Request $request) use (&$captured): Response {
            $captured = $request->request->get('body');

            return new Response('ok');
        },
    );

    expect($captured)->toBe($text);
})->with([
    'c include' => ["#include <stdio.h>\n#include <math.h>"],
    'comparison without spaces' => ['a<b'],
    'two comparisons' => ['Se a<b e b>c allora a>c'],
    'generics' => ['if (x<3 && y>5) { List<String> l; Map<String, List<Object>> m; }'],
    'question title' => ['JavaScript: cosa sono le closure?'],
    'formula' => ['onda = A sin(wt)'],
]);
