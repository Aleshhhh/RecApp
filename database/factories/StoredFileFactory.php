<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FileFormat;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = (string) Str::uuid();
        $format = FileFormat::Pdf;

        return [
            'uuid' => $uuid,
            'uploader_id' => User::factory(),
            'disk' => 's3',
            'storage_path' => sprintf('materials/%s.%s', $uuid, $format->value),
            'original_name' => fake()->slug(3).'.'.$format->value,
            'mime_type' => $format->allowedMimeTypes()[0],
            'format' => $format,
            'size_bytes' => fake()->numberBetween(1024, 5 * 1024 * 1024),
            'page_count' => fake()->numberBetween(1, 120),
            'sha256_hash' => hash('sha256', $uuid),
        ];
    }

    public function format(FileFormat $format): static
    {
        return $this->state(function () use ($format): array {
            $uuid = (string) Str::uuid();

            return [
                'uuid' => $uuid,
                'storage_path' => sprintf('materials/%s.%s', $uuid, $format->value),
                'original_name' => fake()->slug(3).'.'.$format->value,
                'mime_type' => $format->allowedMimeTypes()[0],
                'format' => $format,
                'page_count' => $format === FileFormat::Pdf ? fake()->numberBetween(1, 120) : null,
                'sha256_hash' => hash('sha256', $uuid),
            ];
        });
    }
}
