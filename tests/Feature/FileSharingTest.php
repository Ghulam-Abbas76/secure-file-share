<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\User;
use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FileSharingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Bind a simple mock for FileEncryptionService so downloads don't fail
        $this->app->instance(FileEncryptionService::class, new class extends FileEncryptionService {
            public function decryptFile(\App\Models\File $file): string
            {
                return 'dummy-content';
            }

            public function deleteFile(\App\Models\File $file): bool
            {
                return true;
            }
        });
    }

    protected function createRoles(): void
    {
        // Create default roles used by application
        \App\Models\Role::create(['name' => 'admin', 'description' => 'Administrator']);
        \App\Models\Role::create(['name' => 'user', 'description' => 'Regular user']);
    }

    public function test_shared_user_sees_shared_file_in_list()
    {
        $this->createRoles();
        $userRole = \App\Models\Role::where('name', 'user')->first();

        $owner = User::factory()->create(['role_id' => $userRole->id]);
        $sharedUser = User::factory()->create(['role_id' => $userRole->id]);

        $file = File::create([
            'user_id' => $owner->id,
            'original_filename' => 'secret.txt',
            'stored_filename' => 'secret.enc',
            'mime_type' => 'text/plain',
            'file_size' => 123,
            'sha256_hash' => 'abc',
            'encrypted_key' => 'key',
            'iv' => 'iv',
            'is_available' => true,
        ]);

        // share with read permission
        $file->sharedUsers()->attach($sharedUser->id, ['permission' => 'read']);

        $response = $this->actingAs($sharedUser)->get(route('files.list'));
        $response->assertStatus(200);
        $response->assertSee('secret.txt');
    }

    public function test_shared_user_can_download_with_read_permission()
    {
        $this->createRoles();
        $userRole = \App\Models\Role::where('name', 'user')->first();

        $owner = User::factory()->create(['role_id' => $userRole->id]);
        $sharedUser = User::factory()->create(['role_id' => $userRole->id]);

        $file = File::create([
            'user_id' => $owner->id,
            'original_filename' => 'secret2.txt',
            'stored_filename' => 'secret2.enc',
            'mime_type' => 'text/plain',
            'file_size' => 123,
            'sha256_hash' => 'abc',
            'encrypted_key' => 'key',
            'iv' => 'iv',
            'is_available' => true,
        ]);

        $file->sharedUsers()->attach($sharedUser->id, ['permission' => 'read']);

        // Downloads should be blocked for read-only users (403). They may preview instead.
        $response = $this->actingAs($sharedUser)->get(route('files.download', $file->id));
        $response->assertStatus(403);

        // Read-only users should be able to preview the file in-app
        $preview = $this->actingAs($sharedUser)->get(route('files.preview', $file->id));
        $preview->assertStatus(200);
        $preview->assertSee($file->original_filename);
    }

    public function test_shared_user_cannot_delete_with_read_permission_but_can_with_edit()
    {
        $this->createRoles();
        $userRole = \App\Models\Role::where('name', 'user')->first();

        $owner = User::factory()->create(['role_id' => $userRole->id]);
        $sharedUser = User::factory()->create(['role_id' => $userRole->id]);

        $file = File::create([
            'user_id' => $owner->id,
            'original_filename' => 'secret3.txt',
            'stored_filename' => 'secret3.enc',
            'mime_type' => 'text/plain',
            'file_size' => 123,
            'sha256_hash' => 'abc',
            'encrypted_key' => 'key',
            'iv' => 'iv',
            'is_available' => true,
        ]);

        // attach read permission and assert cannot delete
        $file->sharedUsers()->attach($sharedUser->id, ['permission' => 'read']);
        $response = $this->actingAs($sharedUser)->withSession(['_token' => 'test-csrf-token'])->post(route('files.delete', $file->id), ['_token' => 'test-csrf-token']);
        $response->assertStatus(403);

        // upgrade to edit and assert deletion succeeds
        $file->sharedUsers()->sync([$sharedUser->id => ['permission' => 'edit']]);
        // Refresh model to ensure latest pivot is loaded
        $file->refresh();
        $this->assertTrue($sharedUser->hasFilePermission($file, 'edit'));

        $response = $this->actingAs($sharedUser)->withSession(['_token' => 'test-csrf-token'])->post(route('files.delete', $file->id), ['_token' => 'test-csrf-token']);
        $response->assertRedirect();
    }
}
