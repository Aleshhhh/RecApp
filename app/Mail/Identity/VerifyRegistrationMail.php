<?php

declare(strict_types=1);

namespace App\Mail\Identity;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class VerifyRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @var string */
    public $theme = 'recapp';

    public function __construct(
        public readonly string $recipientName,
        public readonly string $verificationUrl,
        public readonly int $expiresInMinutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Conferma la tua registrazione su RecApp',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.identity.verify-registration',
        );
    }
}
