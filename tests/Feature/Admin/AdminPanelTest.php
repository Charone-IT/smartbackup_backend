<?php

namespace Tests\Feature\Admin;

use App\Models\File;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_showcase_homepage_is_public_and_contains_product_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Safe without the effort.')
            ->assertSee('Protection that thinks ahead')
            ->assertSee('Your data stays yours');
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')
            ->assertRedirect('/admin/login');
    }

    public function test_regular_user_cannot_access_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_seeded_administrator_can_sign_in_with_configured_credentials(): void
    {
        $this->seed(AdminUserSeeder::class);

        $admin = User::where('email', 'admin@smartbackup.com')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('admin@smartbackup', $admin->password));

        $this->post('/admin/login', [
            'email' => 'admin@smartbackup.com',
            'password' => 'admin@smartbackup',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Service overview');
    }

    public function test_non_admin_credentials_are_rejected_by_admin_login(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);

        $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'Password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_verify_user_and_revoke_device_tokens(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->unverified()->create();
        $user->createToken('Test phone');

        $this->actingAs($admin)
            ->post(route('admin.users.verify', $user))
            ->assertSessionHas('success');

        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->actingAs($admin)
            ->delete(route('admin.users.tokens.destroy', $user))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_suspend_and_reactivate_a_user(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $user->createToken('Test phone');

        $this->actingAs($admin)
            ->post(route('admin.users.active', $user))
            ->assertSessionHas('success');

        $this->assertFalse($user->fresh()->is_active);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->actingAs($admin)
            ->post(route('admin.users.active', $user))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_suspended_user_cannot_log_in_or_use_an_existing_api_token(): void
    {
        $user = User::factory()->create([
            'password' => 'Password123',
            'is_active' => false,
        ]);
        $token = $user->createToken('Existing phone')->plainTextToken;

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Password123',
            'device_name' => 'New phone',
        ])->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth-check')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_admin_can_move_file_to_trash_and_restore_it(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $file = $user->files()->create([
            'client_file_id' => (string) Str::uuid(),
            'name' => 'project-plan.pdf',
            'relative_path' => '/Documents/project-plan.pdf',
            'extension' => 'pdf',
            'mime_type' => 'application/pdf',
            'category' => 'document',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.files.trash', $file->public_id))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('files', ['id' => $file->id]);

        $this->actingAs($admin)
            ->post(route('admin.files.trash', $file->public_id))
            ->assertSessionHas('success');

        $this->assertNull(File::findOrFail($file->id)->deleted_at);
    }

    public function test_admin_management_screens_render_real_records(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->withAiConsent()->create();
        $file = $user->files()->create([
            'client_file_id' => (string) Str::uuid(),
            'name' => 'launch-photo.jpg',
            'relative_path' => '/Photos/launch-photo.jpg',
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'category' => 'image',
        ]);
        $user->backupSessions()->create([
            'client_session_id' => (string) Str::uuid(),
            'status' => 'completed',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
            'files_discovered' => 1,
            'files_uploaded' => 1,
            'bytes_uploaded' => 1024,
        ]);
        $user->searchQueries()->create([
            'query' => 'launch photo',
            'filters' => [],
            'result_count' => 1,
            'duration_ms' => 84,
            'top_score' => 0.95,
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.users.index'))->assertOk()->assertSee($user->email);
        $this->get(route('admin.users.show', $user))->assertOk()->assertSee($user->public_id);
        $this->get(route('admin.files.index'))->assertOk()->assertSee($file->name);
        $this->get(route('admin.backups.index'))->assertOk()->assertSee($user->email);
        $this->get(route('admin.searches.index'))->assertOk()->assertSee('launch photo');
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Change password');
    }

    public function test_admin_can_update_profile_and_password(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'password' => 'Password123',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.settings.profile'), [
                'name' => 'Operations Lead',
                'email' => 'operations@smartbackup.com',
            ])
            ->assertSessionHas('success');

        $this->put(route('admin.settings.password'), [
            'current_password' => 'Password123',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Operations Lead', $admin->name);
        $this->assertSame('operations@smartbackup.com', $admin->email);
        $this->assertTrue(Hash::check('NewPassword456', $admin->password));
    }
}
