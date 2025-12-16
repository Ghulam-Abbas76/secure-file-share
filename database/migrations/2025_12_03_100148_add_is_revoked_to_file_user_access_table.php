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
            $table->boolean('is_revoked')->default(false)->after('password_mode');
            $table->timestamp('revoked_at')->nullable()->after('is_revoked');
            $table->unsignedBigInteger('revoked_by')->nullable()->after('revoked_at');
            $table->index(['file_id', 'is_revoked']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('file_user_access', function (Blueprint $table) {
            $table->dropIndex(['file_id', 'is_revoked']);
            $table->dropColumn(['is_revoked', 'revoked_at', 'revoked_by']);
        });
    }
};
