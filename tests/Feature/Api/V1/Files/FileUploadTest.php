<?php

namespace Tests\Feature\Api\V1\Files;

use App\Enums\BackupSessionStatus;
use App\Models\BackupSession;
use App\Models\FileVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FileUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private BackupSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = User::factory()->withAiConsent()->create();
        $this->session = BackupSession::factory()->for($this->user)->create();
        Sanctum::actingAs($this->user);
    }

    private function upload(array $overrides = [], string $name = 'report.pdf', string $content = 'file body'): TestResponse
    {
        $payload = array_merge([
            'file' => UploadedFile::fake()->createWithContent($name, $content),
            'client_upload_id' => (string) Str::uuid(),
            'relative_path' => '/Documents/'.$name,
            'sha256' => hash('sha256', $content),
        ], $overrides);

        return $this->post(
            "/api/v1/backup-sessions/{$this->session->public_id}/files",
            $payload,
            ['Accept' => 'application/json'],
        );
    }

    public function test_upload_creates_a_file_and_version_and_stores_the_object(): void
    {
        $response = $this->upload(['client_file_id' => 'device-file-1']);

        $response
            ->assertAccepted()
            ->assertJsonPath('data.version.version_number', 1)
            ->assertJsonPath('data.version.ai_status', 'queued')
            ->assertJsonPath('data.file.latest_version.version_number', 1)
            ->assertJsonStructure(['meta' => ['poll']]);

        $version = FileVersion::firstOrFail();
        Storage::disk('local')->assertExists($version->storage_key);

        $this->assertDatabaseHas('files', ['user_id' => $this->user->id, 'client_file_id' => 'device-file-1', 'version_count' => 1]);
        $this->assertSame(1, $this->session->fresh()->files_uploaded);
        $this->assertGreaterThan(0, $this->session->fresh()->bytes_uploaded);
    }

    public function test_upload_never_exposes_the_storage_key(): void
    {
        $response = $this->upload();
        $version = FileVersion::firstOrFail();

        $response->assertDontSee($version->storage_key);
        $response->assertJsonMissingPath('data.version.storage_key');
        $response->assertJsonMissingPath('data.version.disk');
    }

    public function test_a_second_upload_for_the_same_client_file_creates_version_two(): void
    {
        $this->upload(['client_file_id' => 'device-file-1'], content: 'v1')->assertAccepted();
        $this->upload(['client_file_id' => 'device-file-1'], content: 'v2 changed')
            ->assertAccepted()
            ->assertJsonPath('data.version.version_number', 2)
            ->assertJsonPath('data.file.latest_version.version_number', 2);

        $this->assertSame(2, FileVersion::count());
        $this->assertDatabaseHas('files', ['client_file_id' => 'device-file-1', 'version_count' => 2]);
    }

    public function test_repeated_client_upload_id_is_idempotent(): void
    {
        $uploadId = (string) Str::uuid();

        $first = $this->upload(['client_upload_id' => $uploadId, 'client_file_id' => 'f1'])->assertAccepted();

        $this->upload(['client_upload_id' => $uploadId, 'client_file_id' => 'f1'], content: 'different')
            ->assertOk()
            ->assertJsonPath('data.version.id', $first->json('data.version.id'));

        $this->assertSame(1, FileVersion::count());
    }

    public function test_checksum_mismatch_is_rejected(): void
    {
        $this->upload(['sha256' => hash('sha256', 'something else')])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'CHECKSUM_MISMATCH');

        $this->assertSame(0, FileVersion::count());
    }

    public function test_path_traversal_is_rejected(): void
    {
        $this->upload(['relative_path' => '/Documents/../../etc/passwd'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['relative_path']);
    }

    public function test_ai_status_reflects_consent_type_and_size(): void
    {
        // Not consented.
        $noConsent = User::factory()->create();
        $session = BackupSession::factory()->for($noConsent)->create();
        Sanctum::actingAs($noConsent);
        $this->post("/api/v1/backup-sessions/{$session->public_id}/files", [
            'file' => UploadedFile::fake()->createWithContent('a.pdf', 'x'),
            'client_upload_id' => (string) Str::uuid(),
            'relative_path' => '/a.pdf',
            'sha256' => hash('sha256', 'x'),
        ], ['Accept' => 'application/json'])->assertJsonPath('data.version.ai_status', 'not_consented');

        Sanctum::actingAs($this->user);

        // Images are supported via the vision path -> queued.
        $this->upload(['client_file_id' => 'img'], name: 'photo.png')
            ->assertJsonPath('data.version.ai_status', 'queued');

        // Genuinely unsupported type (audio) -> skipped_type.
        $this->upload(['client_file_id' => 'song'], name: 'track.mp3')
            ->assertJsonPath('data.version.ai_status', 'skipped_type');

        // Explicitly not requested.
        $this->upload(['client_file_id' => 'nr', 'request_ai_indexing' => false])
            ->assertJsonPath('data.version.ai_status', 'not_requested');
    }

    public function test_oversized_files_are_backed_up_but_skipped_for_ai(): void
    {
        $content = str_repeat('a', 10 * 1024 * 1024 + 16); // just over the 10 MB AI limit
        $this->upload(['client_file_id' => 'big'], name: 'big.pdf', content: $content)
            ->assertAccepted()
            ->assertJsonPath('data.version.ai_status', 'skipped_size');
    }

    public function test_upload_to_a_closed_session_is_rejected(): void
    {
        $closed = BackupSession::factory()->for($this->user)->status(BackupSessionStatus::Completed)->create();

        $this->post("/api/v1/backup-sessions/{$closed->public_id}/files", [
            'file' => UploadedFile::fake()->createWithContent('a.pdf', 'x'),
            'client_upload_id' => (string) Str::uuid(),
            'relative_path' => '/a.pdf',
            'sha256' => hash('sha256', 'x'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CONFLICT');
    }

    public function test_a_user_cannot_upload_to_another_users_session(): void
    {
        $otherSession = BackupSession::factory()->create();

        $this->post("/api/v1/backup-sessions/{$otherSession->public_id}/files", [
            'file' => UploadedFile::fake()->createWithContent('a.pdf', 'x'),
            'client_upload_id' => (string) Str::uuid(),
            'relative_path' => '/a.pdf',
            'sha256' => hash('sha256', 'x'),
        ], ['Accept' => 'application/json'])->assertNotFound();

        $this->assertSame(0, FileVersion::count());
    }
}
