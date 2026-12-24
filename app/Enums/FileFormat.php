<?php

declare(strict_types=1);

namespace App\Enums;

enum FileFormat: string
{
    case Pdf = 'pdf';
    case Docx = 'docx';
    case Pptx = 'pptx';
    case Png = 'png';
    case Jpg = 'jpg';

    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Docx => 'Documento Word (DOCX)',
            self::Pptx => 'Presentazione PowerPoint (PPTX)',
            self::Png => 'Immagine PNG',
            self::Jpg => 'Immagine JPG',
        };
    }

    public function mimeType(): string
    {
        return $this->allowedMimeTypes()[0];
    }

    /**
     * @return list<string>
     */
    public function allowedMimeTypes(): array
    {
        return match ($this) {
            self::Pdf => ['application/pdf'],
            self::Docx => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            self::Pptx => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            self::Png => ['image/png'],
            self::Jpg => ['image/jpeg'],
        };
    }

    /**
     * @return list<string>
     */
    public function allowedExtensions(): array
    {
        return match ($this) {
            self::Pdf => ['pdf'],
            self::Docx => ['docx'],
            self::Pptx => ['pptx'],
            self::Png => ['png'],
            self::Jpg => ['jpg', 'jpeg'],
        };
    }

    /**
     * @return list<string>
     */
    public static function allAllowedMimeTypes(): array
    {
        $mimeTypes = [];

        foreach (self::cases() as $format) {
            foreach ($format->allowedMimeTypes() as $mimeType) {
                $mimeTypes[] = $mimeType;
            }
        }

        return $mimeTypes;
    }

    public static function fromExtension(string $extension): ?self
    {
        $normalized = strtolower(ltrim(trim($extension), '.'));

        return match ($normalized) {
            'pdf' => self::Pdf,
            'docx' => self::Docx,
            'pptx' => self::Pptx,
            'png' => self::Png,
            'jpg', 'jpeg' => self::Jpg,
            default => null,
        };
    }
}
