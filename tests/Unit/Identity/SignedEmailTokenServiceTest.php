<?php

declare(strict_types=1);

use App\Exceptions\InvalidEmailTokenException;
use App\Models\User;
use App\Services\Identity\SignedEmailTokenService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

test('issues and verifies stateless registration JWT without exposing user ID or plaintext email in claims', function (): void {
    $service = app(SignedEmailTokenService::class);

    $user = new User([
        'name' => 'Mario Rossi',
        'username' => 'm.rossi',
        'email' => 'm.rossi@studenti.poliba.it',
        'password' => 'hashed-password-value',
    ]);
    $user->id = 987654;

    $token = $service->issueRegistrationToken($user);
    $segments = explode('.', $token);

    expect($segments)->toHaveCount(3);

    $decodedPayloadJson = base64_decode(strtr($segments[1], '-_', '+/'), true);
    expect($decodedPayloadJson)->toBeString()
        ->not->toContain('987654')
        ->not->toContain('m.rossi@studenti.poliba.it')
        ->not->toContain('user_id');

    $payload = $service->verifyToken($token, SignedEmailTokenService::PURPOSE_EMAIL_VERIFICATION);

    expect($payload->purpose)->toBe(SignedEmailTokenService::PURPOSE_EMAIL_VERIFICATION)
        ->and($payload->email)->toBe('m.rossi@studenti.poliba.it')
        ->and($payload->passwordFingerprint)->toBeNull()
        ->and($payload->expiresAt->getTimestamp() - $payload->issuedAt->getTimestamp())->toBe(1800);
});

test('password reset JWT embeds SHA-256 hash of HMAC password fingerprint and rejects tampered signatures or wrong purpose', function (): void {
    $service = app(SignedEmailTokenService::class);

    $user = new User([
        'name' => 'Lucia Bianchi',
        'username' => 'l.bianchi',
        'email' => 'l.bianchi@studenti.poliba.it',
    ]);
    $user->setRawAttributes([
        'id' => 4242,
        'email' => 'l.bianchi@studenti.poliba.it',
        'password' => '$2y$10$examplehashvalueforunitverification12345678901234567890',
    ]);

    $token = $service->issuePasswordResetToken($user);
    $payload = $service->verifyToken($token, SignedEmailTokenService::PURPOSE_PASSWORD_RESET);

    expect($payload->passwordFingerprint)
        ->toBe($service->passwordFingerprint($user->password))
        ->toHaveLength(64);

    // Tamper signature
    $tampered = substr($token, 0, -4).'AAAA';
    expect(fn () => $service->verifyToken($tampered, SignedEmailTokenService::PURPOSE_PASSWORD_RESET))
        ->toThrow(InvalidEmailTokenException::class, 'Firma del token non valida.');

    // Wrong purpose
    expect(fn () => $service->verifyToken($token, SignedEmailTokenService::PURPOSE_EMAIL_VERIFICATION))
        ->toThrow(InvalidEmailTokenException::class, 'Tipologia del token non valida');
});

test('JWT expires after 30 minutes and reports expired flag with normalized email', function (): void {
    $service = app(SignedEmailTokenService::class);
    $now = CarbonImmutable::parse('2026-12-27 12:00:00');
    CarbonImmutable::setTestNow($now);

    try {
        $user = new User([
            'name' => 'Paolo Verdi',
            'username' => 'p.verdi',
            'email' => 'p.verdi@studenti.poliba.it',
            'password' => 'secret',
        ]);

        $token = $service->issueRegistrationToken($user);

        CarbonImmutable::setTestNow($now->addMinutes(30)->addSecond());

        try {
            $service->verifyToken($token, SignedEmailTokenService::PURPOSE_EMAIL_VERIFICATION);
            test()->fail('Expected InvalidEmailTokenException for expired token.');
        } catch (InvalidEmailTokenException $exception) {
            expect($exception->expired)->toBeTrue()
                ->and($exception->email)->toBe('p.verdi@studenti.poliba.it');
        }
    } finally {
        CarbonImmutable::setTestNow();
    }
});
