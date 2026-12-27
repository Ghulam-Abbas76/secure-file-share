<?php

namespace Tests\Feature;

use App\Models\File;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FileAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $member;
    private File $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $roleId = \App\Models\Role::where('name', 'user')->value('id');
        $this->owner = User::factory()->create(['role_id' => $roleId]);
        $this->member = User::factory()->create(['role_id' => $roleId]);

        $pdf = UploadedFile::fake()->createWithContent('demo.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->actingAs($this->owner)->post('/files/upload', ['file' => $pdf]);
        $this->file = File::firstOrFail();
    }

    private function share(string $permission, ?string $password = null): void
    {
        $this->file->sharedUsers()->attach($this->member->id, [
            'permission' => $permission,
            'password_hash' => $password ? bcrypt($password) : null,
            'password_mode' => 'always',
        ]);
    }

    public function test_revoked_user_cannot_open_or_download_the_file(): void
    {
        $this->share('edit');
        $this->actingAs($this->member)->get("/files/download/{$this->file->id}")->assertOk();

        $this->actingAs($this->owner)->post("/files/{$this->file->id}/revoke/{$this->member->id}");

        $this->actingAs($this->member)->get("/files/download/{$this->file->id}")->assertForbidden();
        $this->actingAs($this->member)->get("/files/preview/{$this->file->id}")->assertForbidden();
        $this->actingAs($this->member)->get("/files/pdf-content/{$this->file->id}")->assertForbidden();
    }

    public function test_protected_pdf_needs_the_password(): void
    {
        $this->share('read', 'Demo-pass-1');
        $this->actingAs($this->member)->get("/files/pdf-content/{$this->file->id}")->assertForbidden();

        $this->post("/files/{$this->file->id}/verify-password", ['password' => 'Demo-pass-1', 'accessType' => 'preview'])->assertOk();
        $this->get("/files/preview/{$this->file->id}")->assertOk();
        $this->get("/files/pdf-content/{$this->file->id}")->assertOk();
    }

    public function test_protected_download_asks_for_the_password(): void
    {
        $this->share('edit', 'Demo-pass-1');
        $this->actingAs($this->member)->get("/files/download/{$this->file->id}")
            ->assertOk()->assertViewIs('files.password-required');
    }
}
