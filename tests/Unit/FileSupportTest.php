<?php

namespace Tests\Unit;

use App\Enums\FileCategory;
use App\Support\RelativePath;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FileSupportTest extends TestCase
{
    public function test_relative_path_is_normalized(): void
    {
        $this->assertSame('/Documents/report.pdf', RelativePath::normalize('Documents//report.pdf'));
        $this->assertSame('/Documents/report.pdf', RelativePath::normalize('\\Documents\\report.pdf'));
        $this->assertSame('/a/b', RelativePath::normalize('/a/b/'));
        $this->assertSame('report.pdf', RelativePath::basename('/Documents/report.pdf'));
    }

    public function test_relative_path_rejects_traversal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RelativePath::normalize('/Documents/../secret');
    }

    public function test_relative_path_rejects_single_dot_segments(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RelativePath::normalize('/Documents/./secret');
    }

    public function test_category_is_resolved_from_mime_type(): void
    {
        $this->assertSame(FileCategory::Document, FileCategory::fromMimeType('application/pdf'));
        $this->assertSame(FileCategory::Document, FileCategory::fromMimeType('text/markdown'));
        $this->assertSame(FileCategory::Image, FileCategory::fromMimeType('image/png'));
        $this->assertSame(FileCategory::Video, FileCategory::fromMimeType('video/mp4'));
        $this->assertSame(FileCategory::Audio, FileCategory::fromMimeType('audio/mpeg'));
        $this->assertSame(FileCategory::Archive, FileCategory::fromMimeType('application/zip'));
        $this->assertSame(FileCategory::Archive, FileCategory::fromMimeType('application/vnd.android.package-archive'));
        $this->assertSame(FileCategory::Other, FileCategory::fromMimeType('application/octet-stream'));
    }
}
