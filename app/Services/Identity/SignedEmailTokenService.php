<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Exceptions\InvalidEmailTokenException;
use App\Models\User;
use Carbon\CarbonImmutable;
use JsonException;
use RuntimeException;

/**
 * Stateless signed JWT generator and verifier for email confirmation and password reset links.
 *
 * - No database token table is required: authenticity is verified strictly via HMAC-SHA256 signature.
 * - No internal table IDs or plaintext user data appear in the JWT claims: the subject claim (`sub`)
 *   is AES-256-GCM encrypted with a key derived from the signing secret.
 */
final class SignedEmailTokenService
{
    public const string PURPOSE_EMAIL_VERIFICATION = 'email_verification';

    public const string PURPOSE_PASSWORD_RESET = 'password_reset';

    private const string ISSUER = 'recapp';

    private const string CIPHER = 'aes-256-gcm';

    public function ttlMinutes(): int
    {
        $ttl = config('recapp.email_links.ttl_minutes', 30);

        return is_numeric($ttl) ? max(1, (int) $ttl) : 30;
    }

    public function issueRegistrationToken(User $user): string
    {
        return $this->issueToken(
            purpose: self::PURPOSE_EMAIL_VERIFICATION,
            email: strtolower(trim($user->email)),
            passwordFingerprint: null,
        );
    }

    public function issuePasswordResetToken(User $user): string
    {
        return $this->issueToken(
            purpose: self::PURPOSE_PASSWORD_RESET,
            email: strtolower(trim($user->email)),
            passwordFingerprint: $this->passwordFingerprint($user->password),
        );
    }

    public function passwordFingerprint(string $passwordHash): string
    {
        $rawFingerprint = hash_hmac('sha256', $passwordHash, $this->signingKey());

        return hash('sha256', 'recapp.pfp.v1|'.$rawFingerprint);
    }

    /**
     * @throws InvalidEmailTokenException
     */
    public function verifyToken(string $token, string $expectedPurpose): EmailTokenPayload
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            throw new InvalidEmailTokenException('Token non valido o malformato.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = $this->decodeJsonSegment($encodedHeader, 'Header JWT non valido.');
        if (($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            throw new InvalidEmailTokenException('Algoritmo o tipo JWT non supportato.');
        }

        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', $encodedHeader.'.'.$encodedPayload, $this->signingKey(), true),
        );

        if (! hash_equals($expectedSignature, $encodedSignature)) {
            throw new InvalidEmailTokenException('Firma del token non valida.');
        }

        $claims = $this->decodeJsonSegment($encodedPayload, 'Payload JWT non valido.');

        if (($claims['iss'] ?? null) !== self::ISSUER) {
            throw new InvalidEmailTokenException('Emittente del token non valido.');
        }

        $purpose = is_string($claims['typ'] ?? null) ? $claims['typ'] : '';
        if ($purpose !== $expectedPurpose) {
            throw new InvalidEmailTokenException('Tipologia del token non valida per questa operazione.');
        }

        $iat = is_int($claims['iat'] ?? null) ? $claims['iat'] : null;
        $exp = is_int($claims['exp'] ?? null) ? $claims['exp'] : null;
        $jti = is_string($claims['jti'] ?? null) && $claims['jti'] !== '' ? $claims['jti'] : null;
        $encryptedSub = is_string($claims['sub'] ?? null) && $claims['sub'] !== '' ? $claims['sub'] : null;

        if ($iat === null || $exp === null || $jti === null || $encryptedSub === null) {
            throw new InvalidEmailTokenException('Claim obbligatori del token mancanti.');
        }

        $subject = $this->decryptSubject($encryptedSub);
        $email = is_string($subject['email'] ?? null) ? strtolower(trim($subject['email'])) : '';
        $passwordFingerprint = is_string($subject['pfp'] ?? null) && $subject['pfp'] !== ''
            ? $subject['pfp']
            : null;

        if ($email === '') {
            throw new InvalidEmailTokenException('Destinatario del token non valido.');
        }

        $now = CarbonImmutable::now()->getTimestamp();
        if ($iat > $now + 60) {
            throw new InvalidEmailTokenException('Timestamp di emissione del token non valido.');
        }

        if ($now >= $exp) {
            throw new InvalidEmailTokenException(
                message: 'Il link è scaduto.',
                expired: true,
                email: $email,
            );
        }

        return new EmailTokenPayload(
            purpose: $purpose,
            email: $email,
            passwordFingerprint: $passwordFingerprint,
            issuedAt: CarbonImmutable::createFromTimestamp($iat),
            expiresAt: CarbonImmutable::createFromTimestamp($exp),
            tokenId: $jti,
        );
    }

    private function issueToken(string $purpose, string $email, ?string $passwordFingerprint): string
    {
        $now = CarbonImmutable::now();
        $expiresAt = $now->addMinutes($this->ttlMinutes());

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $subjectPayload = ['email' => $email];
        if ($passwordFingerprint !== null) {
            $subjectPayload['pfp'] = $passwordFingerprint;
        }

        $claims = [
            'iss' => self::ISSUER,
            'typ' => $purpose,
            'iat' => $now->getTimestamp(),
            'exp' => $expiresAt->getTimestamp(),
            'jti' => bin2hex(random_bytes(16)),
            'sub' => $this->encryptSubject($subjectPayload),
        ];

        $encodedHeader = $this->encodeJsonSegment($header);
        $encodedPayload = $this->encodeJsonSegment($claims);
        $signature = $this->base64UrlEncode(
            hash_hmac('sha256', $encodedHeader.'.'.$encodedPayload, $this->signingKey(), true),
        );

        return $encodedHeader.'.'.$encodedPayload.'.'.$signature;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function encodeJsonSegment(array $data): string
    {
        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Impossibile serializzare il segmento JWT.', 0, $exception);
        }

        return $this->base64UrlEncode($json);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonSegment(string $segment, string $errorMessage): array
    {
        $raw = $this->base64UrlDecode($segment);
        if ($raw === null) {
            throw new InvalidEmailTokenException($errorMessage);
        }

        try {
            $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidEmailTokenException($errorMessage);
        }

        if (! is_array($decoded)) {
            throw new InvalidEmailTokenException($errorMessage);
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @param  array<string, string>  $subject
     */
    private function encryptSubject(array $subject): string
    {
        try {
            $plaintext = json_encode($subject, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Impossibile serializzare il subject del token.', 0, $exception);
        }

        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $this->encryptionKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if (! is_string($ciphertext) || strlen($tag) !== 16) {
            throw new RuntimeException('Impossibile cifrare il subject del token email.');
        }

        return $this->base64UrlEncode($iv.$tag.$ciphertext);
    }

    /**
     * @return array<string, mixed>
     */
    private function decryptSubject(string $encoded): array
    {
        $binary = $this->base64UrlDecode($encoded);
        if ($binary === null || strlen($binary) <= 28) {
            throw new InvalidEmailTokenException('Subject del token non valido.');
        }

        $iv = substr($binary, 0, 12);
        $tag = substr($binary, 12, 16);
        $ciphertext = substr($binary, 28);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $this->encryptionKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if (! is_string($plaintext)) {
            throw new InvalidEmailTokenException('Impossibile decifrare il subject del token.');
        }

        try {
            $decoded = json_decode($plaintext, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidEmailTokenException('Contenuto del subject del token non valido.');
        }

        if (! is_array($decoded)) {
            throw new InvalidEmailTokenException('Contenuto del subject del token non valido.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function signingKey(): string
    {
        $configuredSecret = config('recapp.email_links.secret');
        if (is_string($configuredSecret) && trim($configuredSecret) !== '') {
            return hash('sha256', trim($configuredSecret), true);
        }

        $appKey = config('app.key');
        if (! is_string($appKey) || trim($appKey) === '') {
            throw new RuntimeException('Chiave di firma JWT mancante: configura RECAPP_MAIL_TOKEN_SECRET o APP_KEY.');
        }

        $rawAppKey = str_starts_with($appKey, 'base64:')
            ? (base64_decode(substr($appKey, 7), true) ?: $appKey)
            : $appKey;

        return hash_hmac('sha256', 'recapp.email_links.jwt.v1', $rawAppKey, true);
    }

    private function encryptionKey(): string
    {
        return hash_hmac('sha256', 'recapp.email_links.sub_enc.v1', $this->signingKey(), true);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): ?string
    {
        if ($data === '' || preg_match('/^[A-Za-z0-9_-]+$/', $data) !== 1) {
            return null;
        }

        $remainder = strlen($data) % 4;
        if ($remainder === 1) {
            return null;
        }

        $padded = $remainder === 0 ? $data : $data.str_repeat('=', 4 - $remainder);
        $decoded = base64_decode(strtr($padded, '-_', '+/'), true);

        return is_string($decoded) ? $decoded : null;
    }
}
