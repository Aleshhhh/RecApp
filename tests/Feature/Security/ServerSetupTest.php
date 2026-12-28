<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

// What a server has and a developer's computer does not: somebody else ends HTTPS, and anybody can ask anything (ADR-021).
beforeEach(function (): void {
    app()->detectEnvironment(static fn (): string => 'production');
    $_ENV['TRUSTED_PROXIES'] = 'private_ranges';
    config(['app.url' => 'https://recapp.example', 'trustedproxy' => require config_path('trustedproxy.php')]);
});

// Both lists are kept by the request class, not by the application: the next test would find them.
afterEach(function (): void {
    unset($_ENV['TRUSTED_PROXIES']);
    Request::setTrustedHosts([]);
    Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
});

test('behind the HTTPS entrance every address of a page starts with https', function (): void {
    $forwarded = ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '203.0.113.7'];

    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->get('http://recapp.example/login', $forwarded)->assertOk()
        ->assertSee('action="https://recapp.example/login"', false)
        ->assertDontSee('http://recapp.example', false);
    expect(request()->ip())->toBe('203.0.113.7');

    // Whoever reaches the site directly cannot choose the address the limits look at.
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->get('http://recapp.example/login', $forwarded)->assertOk();
    expect(request()->ip())->toBe('198.51.100.9');
});

test('a site name made up by the visitor gets no page and no email', function (): void {
    $this->get('https://recapp.example/reset-password')->assertOk();

    $this->get('https://evil.example/reset-password')->assertBadRequest();
    $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.5'])
        ->get('https://recapp.example/reset-password', ['X-Forwarded-Host' => 'evil.example'])->assertBadRequest();
});

test('the administrator password of the example is refused on a server', function (): void {
    $seed = fn (): int => $this->artisan('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true])->run();

    expect($seed)->toThrow(RuntimeException::class, 'RECAPP_ADMIN_PASSWORD')
        ->and(User::query()->where('role', UserRole::Admin)->exists())->toBeFalse();

    config(['recapp.admin.password' => 'Una-Password-Nostra-2026!']);

    expect($seed())->toBe(0)
        ->and(User::query()->where('role', UserRole::Admin)->count())->toBe(1);
});
