<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\User;
use App\Models\FileUserAccess;
use App\Services\FileAccessManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PasswordProtectedSharingTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $sharedUser;
    protected File $file;
    protected FileAccessManager $accessManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['name' => 'File Owner']);
        $this->sharedUser = User::factory()->create(['name' => 'Shared User']);
        $this->accessManager = app(FileAccessManager::class);
    }

    /** @test */
    public function owner_can_access_own_file_without_password()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        $result = $this->accessManager->checkAccess($file, $this->owner);

        $this->assertTrue($result['allowed']);
        $this->assertFalse($result['requiresPassword']);
    }

    /** @test */
    public function unshared_user_cannot_access_file()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        $result = $this->accessManager->checkAccess($file, $this->sharedUser);

        $this->assertFalse($result['allowed']);
        $this->assertFalse($result['requiresPassword']);
    }

    /** @test */
    public function shared_file_without_password_grants_access()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        // Share without password
        $file->sharedUsers()->attach($this->sharedUser->id, ['permission' => 'read']);

        $result = $this->accessManager->checkAccess($file, $this->sharedUser);

        $this->assertTrue($result['allowed']);
        $this->assertFalse($result['requiresPassword']);
    }

    /** @test */
    public function shared_file_with_password_requires_password()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        // Share with password
        $file->sharedUsers()->attach($this->sharedUser->id, [
            'permission' => 'read',
            'password_hash' => 'dummy_hash', // Will be set properly by setPassword
            'password_mode' => 'always',
        ]);

        // Get the pivot and set password properly
        $access = $file->sharedUsers()->where('user_id', $this->sharedUser->id)->first();
        $access->pivot->setPassword('secret123');
        $access->pivot->save();

        // Without password
        $result = $this->accessManager->checkAccess($file, $this->sharedUser);
        $this->assertFalse($result['allowed']);
        $this->assertTrue($result['requiresPassword']);

        // With wrong password
        $result = $this->accessManager->checkAccess($file, $this->sharedUser, 'wrongpassword');
        $this->assertFalse($result['allowed']);
        $this->assertTrue($result['requiresPassword']);

        // With correct password
        $result = $this->accessManager->checkAccess($file, $this->sharedUser, 'secret123');
        $this->assertTrue($result['allowed']);
        $this->assertFalse($result['requiresPassword']);
    }

    /** @test */
    public function password_once_mode_unlocks_in_session()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        // Share with password in 'once' mode
        $file->sharedUsers()->attach($this->sharedUser->id, [
            'permission' => 'read',
            'password_mode' => 'once',
        ]);

        $access = $file->sharedUsers()->where('user_id', $this->sharedUser->id)->first();
        $access->pivot->setPassword('secret123');
        $access->pivot->save();

        // First access - requires password
        $result = $this->accessManager->checkAccess($file, $this->sharedUser);
        $this->assertTrue($result['requiresPassword']);

        // Verify password (this should unlock session)
        $result = $this->accessManager->checkAccess($file, $this->sharedUser, 'secret123');
        $this->assertTrue($result['allowed']);

        // Second access - should NOT require password (session still valid)
        $result = $this->accessManager->checkAccess($file, $this->sharedUser);
        $this->assertTrue($result['allowed']);
        $this->assertFalse($result['requiresPassword']);
    }

    /** @test */
    public function password_always_mode_always_requires_password()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        // Share with password in 'always' mode
        $file->sharedUsers()->attach($this->sharedUser->id, [
            'permission' => 'read',
            'password_mode' => 'always',
        ]);

        $access = $file->sharedUsers()->where('user_id', $this->sharedUser->id)->first();
        $access->pivot->setPassword('secret123');
        $access->pivot->save();

        // First access - requires password
        $result = $this->accessManager->checkAccess($file, $this->sharedUser);
        $this->assertTrue($result['requiresPassword']);

        // Verify password
        $result = $this->accessManager->checkAccess($file, $this->sharedUser, 'secret123');
        $this->assertTrue($result['allowed']);

        // Second access - should STILL require password (always mode)
        $result = $this->accessManager->checkAccess($file, $this->sharedUser);
        $this->assertTrue($result['requiresPassword']);
    }

    /** @test */
    public function file_user_access_pivot_methods_work()
    {
        $file = File::create([
            'user_id' => $this->owner->id,
            'original_filename' => 'test.pdf',
            'stored_filename' => 'stored_test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1000,
            'sha256_hash' => 'abc123',
            'encrypted_key' => 'key',
            'iv' => 'iv',
        ]);

        $file->sharedUsers()->attach($this->sharedUser->id, ['permission' => 'read']);
        $access = $file->sharedUsers()->where('user_id', $this->sharedUser->id)->first();

        // No password initially
        $this->assertFalse($access->pivot->isPasswordProtected());

        // Set password
        $access->pivot->setPassword('mypassword');
        $this->assertTrue($access->pivot->isPasswordProtected());

        // Verify password
        $this->assertTrue($access->pivot->verifyPassword('mypassword'));
        $this->assertFalse($access->pivot->verifyPassword('wrongpassword'));

        // Session key
        $key = $access->pivot->getSessionKey();
        $this->assertStringContainsString((string)$file->id, $key);
        $this->assertStringContainsString((string)$this->sharedUser->id, $key);
    }
}
