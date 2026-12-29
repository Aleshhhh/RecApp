<?php

declare(strict_types=1);

namespace App\Services\Materials;

use App\Contracts\DTO\StoredFileData;
use App\Contracts\FileStorageContract;
use App\Contracts\SystemParameterContract;
use App\Enums\FileFormat;
use App\Models\StoredFile;
use Aws\S3\S3Client;
use finfo;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\Process\Exception\ProcessSignaledException;
use ZipArchive;

final class SiloFileStorageService implements FileStorageContract
{
    private const string PDF_MAGIC = '%PDF-';

    private const string PNG_MAGIC = "\x89PNG\r\n\x1A\n";

    private const string JPG_MAGIC = "\xFF\xD8\xFF";

    private const string ZIP_MAGIC = "PK\x03\x04";

    /** Enough for any handout, and a limit to the memory that one file can take. */
    private const int MAX_PAGES_READ = 500;

    /** More than the text of a book of 500 pages: a small PDF can be made to write without end. */
    private const int MAX_OUTPUT_BYTES = 2_000_000;

    /** Of the Poppler program, in KB: past it the program stops, not the server. */
    private const int MAX_MEMORY = 1_000_000;

    public function __construct(
        private readonly SystemParameterContract $parameters,
        private readonly string $disk = 's3',
    ) {}

    public function store(UploadedFile $file, int $uploaderId, string $directory = 'materials'): StoredFileData
    {
        $this->assertDailyQuotaAvailable($uploaderId);
        $sizeBytes = $this->assertValidUploadAndSize($file);
        $format = $this->resolveAndValidateFormat($file);
        $canonicalMime = $this->assertRealMimeAndMagicBytes($file, $format);

        $uuid = (string) Str::uuid();
        $cleanDirectory = trim(str_replace(['\\', '..'], ['/', ''], $directory), '/');
        if ($cleanDirectory === '') {
            $cleanDirectory = 'materials';
        }

        $storagePath = sprintf('%s/%s.%s', $cleanDirectory, $uuid, $format->value);
        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName(), $format);

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw new RuntimeException('Impossibile leggere il percorso temporaneo del file caricato.');
        }

        $computedHash = hash_file('sha256', $realPath);
        $sha256Hash = is_string($computedHash) ? $computedHash : null;

        $stream = fopen($realPath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Impossibile aprire lo stream del file caricato.');
        }

        try {
            $stored = Storage::disk($this->disk)->put($storagePath, $stream);
        } finally {
            fclose($stream);
        }

        if (! $stored) {
            throw new RuntimeException(sprintf('Caricamento del file [%s] sullo storage [%s] non riuscito.', $storagePath, $this->disk));
        }

        return new StoredFileData(
            uuid: $uuid,
            storagePath: $storagePath,
            originalName: $originalName,
            mimeType: $canonicalMime,
            format: $format,
            sizeBytes: $sizeBytes,
            disk: $this->disk,
            sha256Hash: $sha256Hash,
        );
    }

    public function temporaryUrl(string $storagePath, int $expirationMinutes = 15, ?string $downloadName = null): string
    {
        if ($expirationMinutes < 1) {
            throw new InvalidArgumentException('La durata di validità dell\'URL firmato deve essere almeno di 1 minuto.');
        }

        $options = $downloadName === null
            ? []
            : ['ResponseContentDisposition' => $this->attachmentDisposition($downloadName, $storagePath)];

        $adapter = Storage::disk($this->disk);
        $diskConfig = config("filesystems.disks.{$this->disk}");

        if (
            $adapter instanceof AwsS3V3Adapter
            && is_array($diskConfig)
            && isset($diskConfig['public_endpoint'])
            && is_string($diskConfig['public_endpoint'])
            && trim($diskConfig['public_endpoint']) !== ''
            && trim($diskConfig['public_endpoint']) !== trim((string) ($diskConfig['endpoint'] ?? ''))
        ) {
            $clientConfig = [
                'version' => 'latest',
                'region' => (string) ($diskConfig['region'] ?? 'eu-south-1'),
                'endpoint' => trim($diskConfig['public_endpoint']),
                'use_path_style_endpoint' => (bool) ($diskConfig['use_path_style_endpoint'] ?? false),
            ];

            $key = is_string($diskConfig['key'] ?? null) ? trim($diskConfig['key']) : '';
            $secret = is_string($diskConfig['secret'] ?? null) ? trim($diskConfig['secret']) : '';
            if ($key !== '' && $secret !== '') {
                $clientConfig['credentials'] = [
                    'key' => $key,
                    'secret' => $secret,
                ];
            }

            $publicClient = new S3Client($clientConfig);
            $command = $publicClient->getCommand('GetObject', [
                'Bucket' => (string) ($diskConfig['bucket'] ?? ''),
                'Key' => ltrim($storagePath, '/'),
                ...$options,
            ]);

            return (string) $publicClient
                ->createPresignedRequest($command, now()->addMinutes($expirationMinutes))
                ->getUri();
        }

        return $adapter->temporaryUrl($storagePath, now()->addMinutes($expirationMinutes), $options);
    }

    private function attachmentDisposition(string $downloadName, string $storagePath): string
    {
        $name = str_replace(['/', '\\'], '_', $downloadName);

        if (pathinfo($name, PATHINFO_EXTENSION) === '') {
            $name .= '.'.pathinfo($storagePath, PATHINFO_EXTENSION);
        }

        $asciiFallback = preg_replace('/[^\x20-\x7E]|%/', '_', Str::ascii($name)) ?? '';

        return HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name, $asciiFallback);
    }

    public function delete(string $storagePath): void
    {
        Storage::disk($this->disk)->delete($storagePath);
    }

    public function exists(string $storagePath): bool
    {
        return Storage::disk($this->disk)->exists($storagePath);
    }

    public function pageCount(string $storagePath): int
    {
        $output = $this->askPoppler($storagePath, static fn (string $file): array => ['pdfinfo', $file]);

        // The last "Pages:" is the real one: before it comes the title, where the author of the PDF can write anything.
        $pages = preg_match('/.*^Pages:\s+(\d+)/ms', $output, $match) === 1 ? (int) $match[1] : 0;

        return $pages <= self::MAX_PAGES ? $pages : 0;
    }

    public function pageTexts(string $storagePath): array
    {
        $output = $this->askPoppler($storagePath, static fn (string $file): array => ['pdftotext', '-enc', 'UTF-8', '-l', (string) self::MAX_PAGES_READ, $file, '-'], partial: true);

        $pages = array_map(
            // Some fonts give control characters in the place of letters.
            static fn (string $page): string => trim((string) preg_replace('/[^\P{C}\n]+/u', ' ', mb_scrub($page))),
            explode("\f", rtrim($output, "\f")),
        );

        return array_filter($pages) === [] ? [] : $pages;
    }

    /**
     * What a Poppler program says of a stored PDF, nothing when it cannot read it. Of an answer without end the
     * beginning, only for who asks for it: the number of pages comes last, and before it the author can forge one.
     *
     * @param  callable(string): non-empty-list<string>  $command
     */
    private function askPoppler(string $storagePath, callable $command, bool $partial = false): string
    {
        $stored = Storage::disk($this->disk)->readStream($storagePath);
        $copy = tmpfile();
        if ($stored === null || $copy === false || stream_copy_to_stream($stored, $copy) === false) {
            throw new RuntimeException(sprintf('Impossibile leggere il file [%s] dallo storage [%s].', $storagePath, $this->disk));
        }

        $command = $command(stream_get_meta_data($copy)['uri']);

        try {
            $process = Process::timeout(15)->start(['sh', '-c', sprintf('ulimit -c 0; ulimit -v %d; exec "$@"', self::MAX_MEMORY), 'sh', ...$command]);
            $written = 0;
            $process->waitUntil(static function (string $type, string $chunk) use (&$written): bool {
                $written += strlen($chunk);

                return $written >= self::MAX_OUTPUT_BYTES;
            });

            if ($written >= self::MAX_OUTPUT_BYTES) {
                $process->stop(0);

                return $partial ? substr($process->output(), 0, self::MAX_OUTPUT_BYTES) : '';
            }

            $result = $process->wait();
        } catch (ProcessTimedOutException|ProcessSignaledException $exception) {
            // Whoever opens the plan must not pay for a PDF that hangs or crashes the program: the log says which one it is.
            report(new RuntimeException("{$command[0]} si è fermato sul file [{$storagePath}].", previous: $exception));

            return '';
        }

        // Not started at all: a problem of the server, not of the file.
        $result->throwIf(in_array($result->exitCode(), [126, 127], true));

        return $result->output();
    }

    private function assertDailyQuotaAvailable(int $uploaderId): void
    {
        $dailyQuota = $this->parameters->getInt('upload.daily_quota_per_student', 10);

        $uploadedToday = StoredFile::query()
            ->where('uploader_id', $uploaderId)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        if ($uploadedToday >= $dailyQuota) {
            throw ValidationException::withMessages([
                'file' => sprintf('Hai raggiunto la quota giornaliera massima di %d file caricabili.', $dailyQuota),
            ]);
        }
    }

    private function assertValidUploadAndSize(UploadedFile $file): int
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => 'Il file caricato non è valido o il trasferimento è stato interrotto.',
            ]);
        }

        $sizeBytes = $file->getSize();
        if (! is_int($sizeBytes) || $sizeBytes <= 0) {
            throw ValidationException::withMessages([
                'file' => 'Il file caricato è vuoto o la dimensione non è determinabile.',
            ]);
        }

        $maxSizeMb = $this->parameters->getInt('upload.max_file_size_mb', 100);
        $maxSizeBytes = $maxSizeMb * 1024 * 1024;

        if ($sizeBytes > $maxSizeBytes) {
            throw ValidationException::withMessages([
                'file' => sprintf('Il file supera la dimensione massima consentita di %d MB.', $maxSizeMb),
            ]);
        }

        return $sizeBytes;
    }

    private function resolveAndValidateFormat(UploadedFile $file): FileFormat
    {
        $extension = $file->getClientOriginalExtension();
        $format = FileFormat::fromExtension($extension);

        if ($format === null) {
            throw ValidationException::withMessages([
                'file' => 'Formato file non supportato. Formati ammessi: PDF, DOCX, PPTX, PNG, JPG.',
            ]);
        }

        return $format;
    }

    private function assertRealMimeAndMagicBytes(UploadedFile $file, FileFormat $format): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                'file' => 'Impossibile ispezionare il contenuto del file caricato.',
            ]);
        }

        $header = file_get_contents($realPath, false, null, 0, 16);
        if ($header === false || $header === '') {
            throw ValidationException::withMessages([
                'file' => 'Impossibile leggere la firma binaria del file caricato.',
            ]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($realPath);
        if (! is_string($detectedMime) || $detectedMime === '') {
            throw ValidationException::withMessages([
                'file' => 'Impossibile determinare il MIME type reale del file.',
            ]);
        }

        $allowedMimes = $format->allowedMimeTypes();

        $valid = match ($format) {
            FileFormat::Pdf => str_starts_with($header, self::PDF_MAGIC) && in_array($detectedMime, $allowedMimes, true),
            FileFormat::Png => str_starts_with($header, self::PNG_MAGIC) && in_array($detectedMime, $allowedMimes, true),
            FileFormat::Jpg => str_starts_with($header, self::JPG_MAGIC) && in_array($detectedMime, $allowedMimes, true),
            FileFormat::Docx => str_starts_with($header, self::ZIP_MAGIC)
                && (in_array($detectedMime, $allowedMimes, true) || $detectedMime === 'application/zip')
                && $this->zipContainsEntry($realPath, 'word/document.xml'),
            FileFormat::Pptx => str_starts_with($header, self::ZIP_MAGIC)
                && (in_array($detectedMime, $allowedMimes, true) || $detectedMime === 'application/zip')
                && $this->zipContainsEntry($realPath, 'ppt/presentation.xml'),
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'file' => sprintf('Il contenuto reale del file non corrisponde al formato dichiarato (%s).', $format->label()),
            ]);
        }

        return $allowedMimes[0];
    }

    private function zipContainsEntry(string $path, string $entryName): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return false;
        }

        try {
            return $zip->locateName($entryName) !== false;
        } finally {
            $zip->close();
        }
    }

    private function sanitizeOriginalName(string $rawName, FileFormat $format): string
    {
        $normalized = str_replace('\\', '/', $rawName);
        $base = basename($normalized);
        $withoutControl = preg_replace('/[\x00-\x1F\x7F]+/', '', $base) ?? '';
        $withoutUnsafe = preg_replace('/[^A-Za-z0-9À-ÖØ-öø-ÿ._ -]+/u', '_', $withoutControl) ?? '';
        $collapsed = trim(preg_replace('/\s+/', ' ', $withoutUnsafe) ?? '');

        if ($collapsed === '' || $collapsed === '.' || $collapsed === '..') {
            return 'materiale.'.$format->value;
        }

        return mb_substr($collapsed, 0, 255);
    }
}
