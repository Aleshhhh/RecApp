<?php

declare(strict_types=1);

use App\Mail\Identity\ResetPasswordMail;
use App\Mail\Identity\VerifyRegistrationMail;
use Illuminate\Mail\Mailable;

test('the emails greet by name and give the link as a button, as text and in the plain version', function (Mailable $mail, string $label): void {
    $html = $mail->render();

    expect($html)
        ->toContain('Ciao Ada &amp; Bea,')
        ->toContain($label)
        ->toContain('<strong>30 minuti</strong>')
        ->toContain('background-color: #4940cf')
        ->and(substr_count($html, 'href="https://recapp.test/link/abc"'))->toBe(2);

    $mail->assertSeeInText('Ciao Ada & Bea,');
    $mail->assertSeeInText($label.': https://recapp.test/link/abc');
    $mail->assertDontSeeInText('<strong>');
})->with([
    'registration' => fn (): array => [new VerifyRegistrationMail('Ada & Bea', 'https://recapp.test/link/abc', 30), 'Conferma registrazione'],
    'password reset' => fn (): array => [new ResetPasswordMail('Ada & Bea', 'https://recapp.test/link/abc', 30), 'Imposta nuova password'],
]);
