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
        // Add version column to files table
        Schema::table('files', function (Blueprint $table) {
            $table->integer('version')->default(1)->after('is_available');
        });

        // Create file_versions table to store old versions
        Schema::create('file_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained('files')->onDelete('cascade');
            $table->integer('version_number');
            $table->string('stored_filename'); // Encrypted filename stored on disk
            $table->string('mime_type');
            $table->bigInteger('file_size');
            $table->string('sha256_hash');
            $table->text('encrypted_key'); // Encrypted AES key for this version
            $table->string('iv', 24); // Initialization Vector (base64 encoded)
            $table->timestamps();

            // Indexes
            $table->index('file_id');
            $table->unique(['file_id', 'version_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_versions');

        Schema::table('files', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
