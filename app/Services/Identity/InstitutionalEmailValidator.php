<?php

declare(strict_types=1);

namespace App\Services\Identity;

final class InstitutionalEmailValidator
{
    public static function allowedStudentDomain(): string
    {
        $configured = config('recapp.allowed_student_email_domain', 'studenti.poliba.it');

        return is_string($configured) && trim($configured) !== ''
            ? strtolower(trim($configured))
            : 'studenti.poliba.it';
    }

    public static function adminEmailDomain(): string
    {
        $adminEmail = config('recapp.admin.email', 'admin@poliba.it');
        if (is_string($adminEmail) && str_contains($adminEmail, '@')) {
            $parts = explode('@', strtolower(trim($adminEmail)), 2);
            if ($parts[1] !== '') {
                return $parts[1];
            }
        }

        return 'poliba.it';
    }

    /**
     * Client-side JS/HTML regex pattern (without delimiters) for student registration.
     */
    public static function studentClientPattern(): string
    {
        $escapedDomain = preg_quote(self::allowedStudentDomain(), '/');

        return '^[a-zA-Z0-9._%+-]+@'.$escapedDomain.'$';
    }

    /**
     * Server-side PCRE regex for student registration.
     */
    public static function studentServerRegex(): string
    {
        return '/'.self::studentClientPattern().'/i';
    }

    /**
     * Client-side JS/HTML regex pattern for password reset (student domain + institutional admin domain).
     */
    public static function resetClientPattern(): string
    {
        $domains = array_values(array_unique([
            self::allowedStudentDomain(),
            self::adminEmailDomain(),
        ]));

        $escaped = array_map(
            static fn (string $domain): string => preg_quote($domain, '/'),
            $domains,
        );

        return '^[a-zA-Z0-9._%+-]+@(?:'.implode('|', $escaped).')$';
    }

    /**
     * Server-side PCRE regex for password reset.
     */
    public static function resetServerRegex(): string
    {
        return '/'.self::resetClientPattern().'/i';
    }

    public static function isValidStudentEmail(string $email): bool
    {
        return preg_match(self::studentServerRegex(), trim($email)) === 1;
    }

    public static function isValidResetEmail(string $email): bool
    {
        return preg_match(self::resetServerRegex(), trim($email)) === 1;
    }
}
