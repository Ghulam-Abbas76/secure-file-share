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
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('original_filename');
            $table->string('stored_filename'); // Encrypted filename stored on disk
            $table->string('mime_type');
            $table->bigInteger('file_size'); // Original file size
            $table->string('sha256_hash')->unique(); // SHA-256 hash of original file
            $table->text('encrypted_key'); // Encrypted AES key for this file
            $table->string('iv', 24); // Initialization Vector (base64 encoded)
            $table->timestamp('expires_at')->nullable(); // File expiration time
            $table->timestamp('downloaded_at')->nullable();
            $table->integer('download_count')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->softDeletes();

            // Indexes for performance
            $table->index('user_id');
            $table->index('expires_at');
            $table->index('is_available');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
