<?php

declare(strict_types=1);

use App\Contracts\FileStorageContract;
use App\Enums\FileFormat;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\Admin\SystemParameterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Process\Exceptions\ProcessFailedException;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Process\Factory as ProcessFactory;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessTimedOutException as SymfonyTimeout;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process as SymfonyProcess;

uses(RefreshDatabase::class);

function makeTempUploadedFile(string $clientName, string $bytes, string $clientMime): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'recapp_test_');
    expect($tmpPath)->not->toBeFalse();
    file_put_contents((string) $tmpPath, $bytes);

    return new UploadedFile((string) $tmpPath, $clientName, $clientMime, null, true);
}

function makeTempZipFile(string $clientName, string $entryPath, string $clientMime): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'recapp_zip_');
    expect($tmpPath)->not->toBeFalse();

    $zip = new ZipArchive;
    expect($zip->open((string) $tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE))->toBeTrue();
    $zip->addFromString($entryPath, '<xml/>');
    $zip->close();

    return new UploadedFile((string) $tmpPath, $clientName, $clientMime, null, true);
}

test('stores valid PDF, PNG, JPG, DOCX, and PPTX files with UUID paths and deletes them cleanly', function (): void {
    Storage::fake('s3');
    $user = User::factory()->create();
    $service = app(FileStorageContract::class);

    $pdf = makeTempUploadedFile('appunti.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF", 'application/pdf');
    $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
    $png = makeTempUploadedFile('mappa.png', (string) $pngBytes, 'image/png');
    $jpgBytes = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=', true);
    $jpg = makeTempUploadedFile('foto.jpg', (string) $jpgBytes, 'image/jpeg');
    $docx = makeTempZipFile('dispensa.docx', 'word/document.xml', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    $pptx = makeTempZipFile('slide.pptx', 'ppt/presentation.xml', 'application/vnd.openxmlformats-officedocument.presentationml.presentation');

    $cases = [
        [$pdf, FileFormat::Pdf, 'application/pdf'],
        [$png, FileFormat::Png, 'image/png'],
        [$jpg, FileFormat::Jpg, 'image/jpeg'],
        [$docx, FileFormat::Docx, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        [$pptx, FileFormat::Pptx, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
    ];

    foreach ($cases as [$upload, $expectedFormat, $expectedMime]) {
        $dto = $service->store($upload, $user->id, 'materials');

        expect($dto->format)->toBe($expectedFormat)
            ->and($dto->mimeType)->toBe($expectedMime)
            ->and($dto->disk)->toBe('s3')
            ->and($dto->storagePath)->toBe(sprintf('materials/%s.%s', $dto->uuid, $expectedFormat->value))
            ->and($service->exists($dto->storagePath))->toBeTrue();

        $service->delete($dto->storagePath);
        expect($service->exists($dto->storagePath))->toBeFalse();
    }
});

test('sanitizes original filename removing path traversal and unsafe characters', function (): void {
    Storage::fake('s3');
    $user = User::factory()->create();
    $service = app(FileStorageContract::class);

    $pdf = makeTempUploadedFile('..\\..\\secret/dispensa<script>.pdf', "%PDF-1.4\n%%EOF", 'application/pdf');
    $dto = $service->store($pdf, $user->id);

    expect($dto->originalName)->not->toContain('..')
        ->and($dto->originalName)->not->toContain('/')
        ->and($dto->originalName)->not->toContain('\\')
        ->and($dto->originalName)->not->toContain('<')
        ->and($dto->originalName)->toEndWith('.pdf');
});

test('rejects spoofed magic bytes, mismatched MIME types, and unsupported extensions', function (): void {
    Storage::fake('s3');
    $user = User::factory()->create();
    $service = app(FileStorageContract::class);

    $fakePdf = makeTempUploadedFile('fake.pdf', 'plain text not a pdf', 'application/pdf');
    $fakePng = makeTempUploadedFile('shell.png', '<?php echo 1; ?>', 'image/png');
    $fakeDocx = makeTempZipFile('not-word.docx', 'random/file.xml', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    $phpFile = makeTempUploadedFile('shell.php', '<?php echo 1; ?>', 'text/x-php');

    foreach ([$fakePdf, $fakePng, $fakeDocx, $phpFile] as $badFile) {
        expect(fn () => $service->store($badFile, $user->id))
            ->toThrow(ValidationException::class);
    }
});

test('enforces max file size from system parameters', function (): void {
    Storage::fake('s3');
    $user = User::factory()->create();
    app(SystemParameterService::class)->set('upload.max_file_size_mb', 1);
    $service = app(FileStorageContract::class);

    $oversized = makeTempUploadedFile('huge.pdf', "%PDF-1.4\n".str_repeat('A', 1024 * 1024 + 64), 'application/pdf');

    expect(fn () => $service->store($oversized, $user->id))
        ->toThrow(ValidationException::class);
});

test('enforces daily upload quota ignoring uploads from previous days', function (): void {
    Storage::fake('s3');
    $user = User::factory()->create();
    app(SystemParameterService::class)->set('upload.daily_quota_per_student', 2);

    StoredFile::factory()->create([
        'uploader_id' => $user->id,
        'created_at' => now()->subDay(),
    ]);

    StoredFile::factory()->count(2)->create([
        'uploader_id' => $user->id,
        'created_at' => now(),
    ]);

    $service = app(FileStorageContract::class);
    $pdf = makeTempUploadedFile('extra.pdf', "%PDF-1.4\n%%EOF", 'application/pdf');

    expect(fn () => $service->store($pdf, $user->id))
        ->toThrow(ValidationException::class);
});

test('rejects invalid expiration minutes for temporaryUrl', function (): void {
    Storage::fake('s3');
    $service = app(FileStorageContract::class);

    expect(fn () => $service->temporaryUrl('materials/sample.pdf', 0))
        ->toThrow(InvalidArgumentException::class);
});

test('signs temporaryUrl against public_endpoint when configured on S3 disk', function (): void {
    Storage::forgetDisk('s3');
    config()->set('filesystems.disks.s3', [
        'driver' => 's3',
        'key' => 'test_key',
        'secret' => 'test_secret',
        'region' => 'eu-south-1',
        'bucket' => 'recapp-files',
        'endpoint' => 'http://silo:9000',
        'public_endpoint' => 'http://localhost:9000',
        'use_path_style_endpoint' => true,
        'throw' => false,
    ]);

    $service = app(FileStorageContract::class);
    $url = $service->temporaryUrl('materials/sample.pdf', 15);

    expect($url)
        ->toStartWith('http://localhost:9000/recapp-files/materials/sample.pdf?')
        ->toContain('X-Amz-Signature=')
        ->not->toContain('response-content-disposition');

    $download = $service->temporaryUrl('materials/sample.pdf', 15, 'Relazione finale');
    parse_str((string) parse_url($download, PHP_URL_QUERY), $query);

    expect($query['response-content-disposition'])
        ->toBe('attachment; filename="Relazione finale.pdf"');
});

test('counts the pages of a stored PDF, and says zero when the file cannot be read', function (): void {
    Storage::fake('s3');
    $service = app(FileStorageContract::class);

    Storage::disk('s3')->put('materials/tre.pdf', pdfWithPages(3));
    Storage::disk('s3')->put('materials/rotto.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");

    expect($service->pageCount('materials/tre.pdf'))->toBe(3)
        ->and($service->pageCount('materials/rotto.pdf'))->toBe(0);
})->skip(fn (): bool => (new ExecutableFinder)->find('pdfinfo') === null, 'pdfinfo is only in the Docker image: run this test there.');

test('reads the text of a stored PDF page by page, and nothing from one without text', function (): void {
    Storage::fake('s3');
    $service = app(FileStorageContract::class);
    $page = static fn (string $text): string => "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
    Storage::disk('s3')->put('materials/testo.pdf', pdfWithPages(3, [$page('Prima pagina'), '', $page('Terza pagina')]));
    Storage::disk('s3')->put('materials/foto.pdf', pdfWithPages(2));
    Storage::disk('s3')->put('materials/rotto.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");

    expect($service->pageTexts('materials/testo.pdf'))->toBe(['Prima pagina', '', 'Terza pagina'])
        ->and($service->pageTexts('materials/foto.pdf'))->toBe([])
        ->and($service->pageTexts('materials/rotto.pdf'))->toBe([]);
})->skip(fn (): bool => (new ExecutableFinder)->find('pdftotext') === null, 'pdftotext is only in the Docker image: run this test there.');

test('a PDF that writes without end is read up to a limit', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->put('materials/infinito.pdf', pdfWithPages(1));
    Process::fake(['*' => Process::result(implode("\n", array_fill(0, 400, str_repeat('a', 10_000))))]);

    $pages = app(FileStorageContract::class)->pageTexts('materials/infinito.pdf');

    expect(strlen(implode($pages)))->toBeGreaterThan(1_900_000)->toBeLessThanOrEqual(2_000_000);
});

test('a PDF made to deceive the count is a PDF that cannot be counted, a server without pdfinfo is an error', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->put('materials/tre.pdf', pdfWithPages(3));
    $service = app(FileStorageContract::class);
    $count = static function (mixed $answer) use ($service): int {
        Process::swap(new ProcessFactory);
        Process::fake(static fn () => value($answer));

        return $service->pageCount('materials/tre.pdf');
    };

    // The title comes before the real number, and can hold any text, even so long that the real number is never read.
    expect($count(Process::result("Title:           Appunti\nPages:           9\nPages:           3\nEncrypted:       no\n")))->toBe(3)
        ->and($count(Process::result("Title:           Appunti\nPages:           1\n".str_repeat(str_repeat('a', 10_000)."\n", 300)."Pages:           3\n")))->toBe(0)
        ->and($count(Process::result("Pages:           2000000000\n")))->toBe(0)
        ->and($count(Process::result(errorOutput: 'Command Line Error: Incorrect password', exitCode: 1)))->toBe(0)
        ->and($count(static fn () => (new SymfonyProcess(['sh', '-c', 'kill -SEGV $$']))->run()))->toBe(0)
        ->and($count(static fn () => throw new ProcessTimedOutException(new SymfonyTimeout(new SymfonyProcess(['pdfinfo']), SymfonyTimeout::TYPE_GENERAL), Process::result())))->toBe(0)
        ->and(static fn (): int => $count(Process::result(errorOutput: 'sh: exec: pdfinfo: not found', exitCode: 127)))->toThrow(ProcessFailedException::class);
});
