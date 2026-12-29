<?php

declare(strict_types=1);

namespace App\Support;

final class PdfPageCounter
{
    public static function countFromFile(string $path): ?int
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $content = file_get_contents($path);

        if (! is_string($content) || $content === '') {
            return null;
        }

        return self::countFromContent($content);
    }

    public static function countFromContent(string $content): ?int
    {
        if (! str_starts_with($content, '%PDF-')) {
            return null;
        }

        $count = self::extractCountFromText($content);
        if ($count !== null) {
            return $count;
        }

        $decompressedStreams = self::extractDecompressedObjectStreams($content);
        if ($decompressedStreams !== '') {
            return self::extractCountFromText($decompressedStreams);
        }

        return null;
    }

    private static function extractCountFromText(string $text): ?int
    {
        $maxCount = 0;

        if (preg_match_all('/<<[^<>]*\/Type\s*\/Pages\b[^<>]*\/Count\s+(\d+)|<<[^<>]*\/Count\s+(\d+)[^<>]*\/Type\s*\/Pages\b/s', $text, $matches) > 0) {
            foreach (array_merge($matches[1], $matches[2]) as $rawCount) {
                if ($rawCount !== '' && (int) $rawCount > $maxCount) {
                    $maxCount = (int) $rawCount;
                }
            }
        }

        if ($maxCount > 0) {
            return $maxCount;
        }

        $pageObjects = preg_match_all('/\/Type\s*\/Page\b(?!s)/', $text);

        return is_int($pageObjects) && $pageObjects > 0 ? $pageObjects : null;
    }

    private static function extractDecompressedObjectStreams(string $content): string
    {
        if (preg_match_all('/<<[^<>]*\/Type\s*\/ObjStm\b[^<>]*>>\s*stream\r?\n(.*?)\r?\nendstream/s', $content, $matches) <= 0) {
            return '';
        }

        $chunks = [];

        foreach ($matches[1] as $rawStream) {
            $decoded = @gzuncompress($rawStream);
            if (! is_string($decoded)) {
                $decoded = @gzinflate($rawStream);
            }

            if (is_string($decoded) && $decoded !== '') {
                $chunks[] = $decoded;
            }
        }

        return implode("\n", $chunks);
    }
}
