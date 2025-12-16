<?php

namespace Tests\Feature;

use App\Models\File as FileModel;
use App\Models\User;
use App\Models\FileVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FileVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function can_upload_file_and_see_it_in_list()
    {
        $response = $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('test.pdf', 100, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $response->assertRedirect(route('files.list'));
        $this->assertDatabaseHas('files', [
            'user_id' => $this->user->id,
            'original_filename' => 'test.pdf',
            'version' => 1,
        ]);
    }

    /** @test */
    public function uploading_same_filename_creates_version()
    {
        // First upload
        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('report.pdf', 100, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $firstFile = FileModel::where('user_id', $this->user->id)
            ->where('original_filename', 'report.pdf')
            ->first();
        
        $this->assertEquals(1, $firstFile->version);
        $this->assertCount(0, $firstFile->versions);

        // Second upload of same file
        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('report.pdf', 200, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $file = FileModel::where('user_id', $this->user->id)
            ->where('original_filename', 'report.pdf')
            ->first();

        // File should now be version 2
        $this->assertEquals(2, $file->version);

        // Should have 1 archived version
        $this->assertCount(1, $file->versions);
        $this->assertEquals(1, $file->versions->first()->version_number);
    }

    /** @test */
    public function can_view_file_versions()
    {
        // Create file and its versions
        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('doc.pdf', 200, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $file = FileModel::where('user_id', $this->user->id)
            ->where('original_filename', 'doc.pdf')
            ->first();

        $response = $this->actingAs($this->user)->get(route('files.versions', $file->id));

        $response->assertOk();
        $response->assertViewHas('versions', $file->versions);
    }

    /** @test */
    public function non_owner_cannot_view_versions()
    {
        $otherUser = User::factory()->create();
        
        // Create file with versions
        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('private.pdf', 100, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $file = FileModel::where('user_id', $this->user->id)->first();

        $response = $this->actingAs($otherUser)->get(route('files.versions', $file->id));

        $response->assertStatus(403);
    }

    /** @test */
    public function can_restore_previous_version()
    {
        // Create multiple versions
        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('data.pdf', 100, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('data.pdf', 200, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $file = FileModel::where('user_id', $this->user->id)
            ->where('original_filename', 'data.pdf')
            ->first();

        $oldVersion = $file->versions->first();
        $oldFileSize = $oldVersion->file_size;

        // Restore old version
        $response = $this->actingAs($this->user)->post(
            route('files.restore-version', [$file->id, $oldVersion->id])
        );

        $response->assertRedirect(route('files.versions', $file->id));

        // Refresh file and check version
        $file->refresh();
        
        // Version number should increment
        $this->assertEquals(3, $file->version);
        
        // File size should match old version
        $this->assertEquals($oldFileSize, $file->file_size);
    }

    /** @test */
    public function can_delete_specific_version()
    {
        // Create multiple versions
        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('archive.pdf', 100, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $this->actingAs($this->user)->post(route('files.upload'), [
            'file' => UploadedFile::fake()->create('archive.pdf', 200, 'application/pdf'),
            'expires_at' => null,
            'user_timezone' => 'UTC',
        ]);

        $file = FileModel::where('user_id', $this->user->id)
            ->where('original_filename', 'archive.pdf')
            ->first();

        $versionToDelete = $file->versions->first();

        // Delete version
        $response = $this->actingAs($this->user)->delete(
            route('files.delete-version', [$file->id, $versionToDelete->id])
        );

        $response->assertRedirect(route('files.versions', $file->id));

        // Version should be deleted
        $this->assertDatabaseMissing('file_versions', [
            'id' => $versionToDelete->id,
        ]);
    }
}
