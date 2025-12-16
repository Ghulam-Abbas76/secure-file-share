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
        Schema::table('file_user_access', function (Blueprint $table) {
            // Add password protection for shared files
            $table->text('password_hash')->nullable()->after('permission');
            
            // Password mode: 'once' (unlock once per session) or 'always' (require password every time)
            $table->enum('password_mode', ['once', 'always'])->default('always')->after('password_hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('file_user_access', function (Blueprint $table) {
            $table->dropColumn(['password_hash', 'password_mode']);
        });
    }
};
