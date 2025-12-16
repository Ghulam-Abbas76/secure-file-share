<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the UNIQUE constraint on sha256_hash to allow duplicate content
        // (same file can be uploaded multiple times, creating versions)
        try {
            Schema::table('files', function (Blueprint $table) {
                $table->dropUnique(['sha256_hash']);
            });
        } catch (\Exception $e) {
            // If the constraint doesn't exist or has a different name, try via raw SQL
            \DB::statement('ALTER TABLE files DROP INDEX files_sha256_hash_unique');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            // Restore UNIQUE constraint if rolling back
            $table->unique('sha256_hash');
        });
    }
};
