<?php

namespace App\Console\Commands;

use App\Models\File as FileModel;
use App\Services\FileEncryptionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class DeleteExpiredFiles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'files:delete-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete expired files and their encrypted data';

    protected FileEncryptionService $encryptionService;

    /**
     * Execute the console command.
     */
    public function handle(FileEncryptionService $encryptionService): int
    {
        $this->encryptionService = $encryptionService;

        // Find files expired more than 7 days ago (grace period passed)
        $toDelete = FileModel::whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->subDays(7))
            ->where('is_available', true)
            ->get();

        if ($toDelete->isEmpty()) {
            $this->info('No files to delete.');
            return Command::SUCCESS;
        }

        $count = 0;
        foreach ($toDelete as $file) {
            try {
                // Delete encrypted file from storage
                $this->encryptionService->deleteFile($file);
                // Permanently delete from DB
                $file->delete();
                $count++;
                Log::info('Auto-deleted expired file', [
                    'file_id' => $file->id,
                    'filename' => $file->original_filename,
                    'expired_at' => $file->expires_at,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to auto-delete expired file', [
                    'file_id' => $file->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Deleted {$count} expired files.");
        return Command::SUCCESS;
    }
}
