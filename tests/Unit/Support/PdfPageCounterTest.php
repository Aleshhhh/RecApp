<?php

declare(strict_types=1);

use App\Support\PdfPageCounter;

test('counts pages from root /Type /Pages /Count dictionary', function (): void {
    $pdf = <<<'PDF'
%PDF-1.4
1 0 obj
<< /Type /Catalog /Pages 2 0 R >>
endobj
2 0 obj
<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 12 >>
endobj
3 0 obj
<< /Type /Pages /Kids [5 0 R] /Count 4 >>
endobj
%%EOF
PDF;

    expect(PdfPageCounter::countFromContent($pdf))->toBe(12);
});

test('counts pages from individual /Type /Page objects when /Count is absent', function (): void {
    $pdf = <<<'PDF'
%PDF-1.4
1 0 obj << /Type /Pages /Kids [2 0 R 3 0 R 4 0 R] >> endobj
2 0 obj << /Type /Page /Parent 1 0 R >> endobj
3 0 obj << /Type /Page /Parent 1 0 R >> endobj
4 0 obj << /Type /Page /Parent 1 0 R >> endobj
%%EOF
PDF;

    expect(PdfPageCounter::countFromContent($pdf))->toBe(3);
});

test('counts pages inside compressed FlateDecode object streams', function (): void {
    $innerStream = '1 0 2 50 << /Type /Pages /Count 7 /Kids [3 0 R] >> << /Type /Catalog >>';
    $compressed = gzcompress($innerStream);
    expect($compressed)->not->toBeFalse();

    $pdf = "%PDF-1.5\n10 0 obj\n<< /Type /ObjStm /Filter /FlateDecode /Length ".strlen((string) $compressed)." >>\nstream\n".$compressed."\nendstream\nendobj\n%%EOF";

    expect(PdfPageCounter::countFromContent($pdf))->toBe(7);
});

test('returns null for minimal synthetic PDF without page objects or non-PDF content', function (): void {
    expect(PdfPageCounter::countFromContent("%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF"))->toBeNull()
        ->and(PdfPageCounter::countFromContent('not a pdf'))->toBeNull();
});

test('counts pages from a file on disk', function (): void {
    $tmp = tempnam(sys_get_temp_dir(), 'recapp_pdf_pages_');
    expect($tmp)->not->toBeFalse();

    file_put_contents((string) $tmp, "%PDF-1.4\n1 0 obj << /Type /Pages /Count 5 >> endobj\n%%EOF");

    try {
        expect(PdfPageCounter::countFromFile((string) $tmp))->toBe(5);
    } finally {
        @unlink((string) $tmp);
    }
});
