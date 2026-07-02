<?php

namespace Tests\Unit;

use App\Enums\FileCategory;
use App\Models\BackupPolicy;
use PHPUnit\Framework\TestCase;

class BackupPolicyLogicTest extends TestCase
{
    public function test_includes_category_treats_an_empty_list_as_all(): void
    {
        $policy = new BackupPolicy;
        $policy->included_types = [];
        $this->assertTrue($policy->includesCategory(FileCategory::Document));
        $this->assertTrue($policy->includesCategory(FileCategory::Video));

        $policy->included_types = ['document'];
        $this->assertTrue($policy->includesCategory(FileCategory::Document));
        $this->assertFalse($policy->includesCategory(FileCategory::Image));
    }

    public function test_excludes_path_matches_by_prefix(): void
    {
        $policy = new BackupPolicy;
        $policy->excluded_paths = ['/Android/data/cache', '/.tmp'];

        $this->assertTrue($policy->excludesPath('/Android/data/cache/app.log'));
        $this->assertTrue($policy->excludesPath('.tmp/scratch'));
        $this->assertFalse($policy->excludesPath('/Documents/report.pdf'));
    }

    public function test_permits_file_checks_size_and_category(): void
    {
        $policy = new BackupPolicy;
        $policy->maximum_file_bytes = 1_000;
        $policy->included_types = ['document'];

        $this->assertTrue($policy->permitsFile(500, FileCategory::Document));
        $this->assertFalse($policy->permitsFile(2_000, FileCategory::Document));
        $this->assertFalse($policy->permitsFile(500, FileCategory::Image));
    }

    public function test_should_request_ai_indexing_reflects_the_flag(): void
    {
        $policy = new BackupPolicy;
        $policy->ai_indexing_enabled = true;
        $this->assertTrue($policy->shouldRequestAiIndexing());

        $policy->ai_indexing_enabled = false;
        $this->assertFalse($policy->shouldRequestAiIndexing());
    }
}
