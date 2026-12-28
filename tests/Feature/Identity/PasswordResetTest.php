<?php

declare(strict_types=1);

use App\Mail\Identity\ResetPasswordMail;
use App\Models\User;
use App\Services\Identity\PasswordResetService;
use App\Services\Identity\SignedEmailTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('guest can view password reset request page with institutional email regex', function (): void {
    $this->get(route('identity.reset-password'))
        ->assertOk()
        ->assertViewIs('identity.reset-password')
        ->assertSee('Recupera la password')
        ->assertSee('pattern="^[a-zA-Z0-9._%+\-]+@(?:studenti\.poliba\.it|poliba\.it)$"', false);
});

test('password reset sends signed JWT link without changing password until link is used, and link is single-use', function (): void {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'marco.reset@studenti.poliba.it',
        'password' => 'VecchiaPassword2026!',
    ]);
    $originalHash = $user->password;

    $this->post(route('identity.reset-password.submit'), [
        'email' => 'MARCO.RESET@studenti.poliba.it',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Password MUST remain completely unchanged if the link is not clicked
    expect($user->fresh()->password)->toBe($originalHash)
        ->and(Hash::check('VecchiaPassword2026!', $user->fresh()->password))->toBeTrue();

    $resetUrl = '';
    Mail::assertSent(ResetPasswordMail::class, static function (ResetPasswordMail $mail) use (&$resetUrl): bool {
        $resetUrl = $mail->resetUrl;

        return $mail->hasTo('marco.reset@studenti.poliba.it')
            && $mail->expiresInMinutes === 30
            && ! str_contains($mail->resetUrl, 'marco.reset@studenti.poliba.it');
    });

    expect($resetUrl)->not->toBe('');
    $jwtToken = basename((string) parse_url($resetUrl, PHP_URL_PATH));
    $jwtPayload = base64_decode(strtr(explode('.', $jwtToken)[1] ?? '', '-_', '+/'), true);
    expect($jwtPayload)->toBeString()
        ->not->toContain('user_id')
        ->not->toContain('"id"')
        ->not->toContain('marco.reset@studenti.poliba.it');

    // Open confirm form via signed JWT URL
    $this->get($resetUrl)
        ->assertOk()
        ->assertViewIs('identity.reset-password-confirm')
        ->assertSee('Imposta nuova password');

    $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

    // Submit new password
    $this->post(route('identity.password.reset.update'), [
        'token' => $token,
        'password' => 'NuovaPassword2026!',
        'password_confirmation' => 'NuovaPassword2026!',
    ])
        ->assertRedirect(route('identity.login'))
        ->assertSessionHas('success');

    $updatedUser = $user->fresh();
    expect(Hash::check('NuovaPassword2026!', $updatedUser->password))->toBeTrue()
        ->and(Hash::check('VecchiaPassword2026!', $updatedUser->password))->toBeFalse();

    // Reusing the same stateless JWT link MUST fail because password fingerprint hash changed
    $this->get($resetUrl)
        ->assertRedirect(route('identity.reset-password'))
        ->assertSessionHasErrors('email');
});

test('expired password reset JWT link is rejected and leaves password unchanged', function (): void {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'scaduto.reset@studenti.poliba.it',
        'password' => 'PasswordOriginale2026!',
    ]);
    $originalHash = $user->password;

    $this->post(route('identity.reset-password.submit'), [
        'email' => $user->email,
    ])->assertRedirect();

    $resetUrl = '';
    Mail::assertSent(ResetPasswordMail::class, static function (ResetPasswordMail $mail) use (&$resetUrl): bool {
        $resetUrl = $mail->resetUrl;

        return true;
    });

    $this->travel(31)->minutes();

    $this->get($resetUrl)
        ->assertRedirect(route('identity.reset-password'))
        ->assertSessionHasErrors('email');

    expect($user->fresh()->password)->toBe($originalHash);
});

test('password reset rejects non-institutional emails', function (): void {
    Mail::fake();

    $this->from(route('identity.reset-password'))
        ->post(route('identity.reset-password.submit'), [
            'email' => 'utente@gmail.com',
        ])
        ->assertRedirect(route('identity.reset-password'))
        ->assertSessionHasErrors('email');

    Mail::assertNothingSent();
});

test('password reset enforces rate limiting of max 1 request per 30 minutes per email regardless of IP, and per IP', function (): void {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'limitato.reset@studenti.poliba.it',
    ]);

    // 1st request from IP 1 succeeds
    $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.1'])
        ->post(route('identity.reset-password.submit'), [
            'email' => $user->email,
        ])
        ->assertRedirect();

    // 2nd request for same email from a DIFFERENT IP within 30 minutes is blocked (429)
    $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.2'])
        ->post(route('identity.reset-password.submit'), [
            'email' => $user->email,
        ])
        ->assertTooManyRequests();

    // After 31 minutes, the same email can request again
    $this->travel(31)->minutes();

    $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.3'])
        ->post(route('identity.reset-password.submit'), [
            'email' => $user->email,
        ])
        ->assertRedirect();

    // Per-IP limit across distinct emails
    for ($i = 0; $i < 10; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.99'])
            ->post(route('identity.reset-password.submit'), [
                'email' => sprintf('ip.limit.%d@studenti.poliba.it', $i),
            ]);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.1.0.99'])
        ->post(route('identity.reset-password.submit'), [
            'email' => 'ip.limit.overflow@studenti.poliba.it',
        ])
        ->assertTooManyRequests();
});

test('a new password signs out the sessions opened with the old one', function (): void {
    $user = User::factory()->create(['email' => 'marco.reset@studenti.poliba.it', 'password' => 'VecchiaPassword2026!']);

    $this->post(route('identity.login.submit'), ['email' => $user->email, 'password' => 'VecchiaPassword2026!'])
        ->assertRedirect(route('dashboard'));
    $this->get(route('identity.profile'))->assertOk();

    app(PasswordResetService::class)->resetPassword(
        app(SignedEmailTokenService::class)->issuePasswordResetToken($user->refresh()),
        'NuovaPassword2026!',
    );
    // The next request of that browser reads the user from the database again.
    app('auth')->forgetGuards();

    $this->get(route('identity.profile'))->assertRedirect(route('identity.login'));
    $this->assertGuest();
});
