<?php

namespace Tests\Unit;

use App\Enums\AiIndexingStatus;
use App\Models\User;
use App\Services\Files\Extractors\PlainTextExtractor;
use App\Services\Files\Extractors\WordDocumentExtractor;
use App\Services\Files\FileEligibilityService;
use App\Services\Files\FileTextExtractionService;
use Tests\TestCase;
use ZipArchive;

class FileExtractionTest extends TestCase
{
    public function test_plain_text_extractor_reads_supported_types(): void
    {
        $extractor = new PlainTextExtractor;

        $this->assertTrue($extractor->supports('text/plain'));
        $this->assertTrue($extractor->supports('application/json'));
        $this->assertFalse($extractor->supports('application/pdf'));

        $path = tempnam(sys_get_temp_dir(), 'txt');
        file_put_contents($path, 'hello world');
        $this->assertSame('hello world', $extractor->extract($path));
        unlink($path);
    }

    public function test_word_document_extractor_reads_the_document_part(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString(
            'word/document.xml',
            '<w:document><w:body><w:p><w:r><w:t>Hello world</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Second line</w:t></w:r></w:p></w:body></w:document>',
        );
        $zip->close();

        $text = (new WordDocumentExtractor)->extract($path);
        unlink($path);

        $this->assertStringContainsString('Hello world', $text);
        $this->assertStringContainsString('Second line', $text);
    }

    public function test_normalization_strips_control_characters_and_collapses_whitespace(): void
    {
        $service = app(FileTextExtractionService::class);

        $this->assertSame('a b', $service->normalize("a\0\x07  b"));
        // Runs of 3+ newlines collapse to a single paragraph break.
        $this->assertSame("line one\n\nline two", $service->normalize("line one\n\n\n\nline two"));
    }

    public function test_eligibility_initial_status(): void
    {
        $service = new FileEligibilityService;

        $consented = new User;
        $consented->ai_indexing_consent = true;
        $noConsent = new User;
        $noConsent->ai_indexing_consent = false;

        $this->assertSame(AiIndexingStatus::Queued, $service->initialStatus($consented, true, 'application/pdf', 1_000));
        $this->assertSame(AiIndexingStatus::NotRequested, $service->initialStatus($consented, false, 'application/pdf', 1_000));
        $this->assertSame(AiIndexingStatus::NotConsented, $service->initialStatus($noConsent, true, 'application/pdf', 1_000));
        // Images are indexed via the vision path.
        $this->assertSame(AiIndexingStatus::Queued, $service->initialStatus($consented, true, 'image/png', 1_000));
        // Audio remains unsupported.
        $this->assertSame(AiIndexingStatus::SkippedType, $service->initialStatus($consented, true, 'audio/mpeg', 1_000));
        $this->assertSame(AiIndexingStatus::SkippedSize, $service->initialStatus($consented, true, 'application/pdf', 20 * 1024 * 1024));
    }
}
