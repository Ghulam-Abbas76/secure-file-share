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
        Schema::create('file_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique();
            $table->foreignId('file_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->timestamp('expires_at');
            $table->timestamp('first_access_at')->nullable();
            $table->boolean('confirmed')->default(false); // secondary confirmation status
            $table->string('confirmation_code')->nullable(); // for 2FA verification
            $table->integer('access_count')->default(0);
            $table->timestamps();
            
            $table->index(['token', 'expires_at']);
            $table->index(['user_id', 'file_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_access_tokens');
    }
};
