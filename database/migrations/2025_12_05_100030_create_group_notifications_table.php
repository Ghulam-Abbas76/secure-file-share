<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type'); // group_invite, group_join_request, group_join_approved, group_join_rejected, group_member_removed
            $table->string('status', 20)->default('pending');
            $table->text('message')->nullable(); // minimal info: group name, department
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['to_user_id', 'status']);
            $table->index(['group_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_notifications');
    }
};
