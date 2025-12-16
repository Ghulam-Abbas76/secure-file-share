<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== App Diagnostics ===\n\n";

// Check files
$files = App\Models\File::with('sharedUsers')->get();
echo "Total Files: " . $files->count() . "\n";

foreach ($files as $file) {
    echo "\nFile: {$file->original_filename} (ID: {$file->id})\n";
    echo "  Owner: User #{$file->user_id}\n";
    echo "  Shared with: " . $file->sharedUsers->count() . " users\n";
    
    foreach ($file->sharedUsers as $user) {
        $pivot = $user->pivot;
        echo "    - {$user->name} (ID: {$user->id})\n";
        echo "      Permission: {$pivot->permission}\n";
        echo "      Password: " . ($pivot->isPasswordProtected() ? 'Yes' : 'No') . "\n";
        echo "      Revoked: " . ($pivot->is_revoked ? 'Yes' : 'No') . "\n";
        if ($pivot->is_revoked) {
            echo "      Revoked at: {$pivot->revoked_at}\n";
        }
    }
}

// Check notifications
echo "\n\n=== Notifications ===\n";
$notifications = App\Models\Notification::with(['file', 'fromUser', 'toUser'])->latest()->take(10)->get();
echo "Recent Notifications: " . $notifications->count() . "\n";

foreach ($notifications as $notif) {
    echo "\n  {$notif->type} (ID: {$notif->id})\n";
    echo "    From: {$notif->fromUser->name}\n";
    echo "    To: {$notif->toUser->name}\n";
    echo "    File: {$notif->file->original_filename}\n";
    echo "    Status: {$notif->status}\n";
    echo "    Read: " . ($notif->read_at ? 'Yes' : 'No') . "\n";
}

echo "\n\n=== Database Check ===\n";
try {
    DB::connection()->getPdo();
    echo "Database: Connected ✓\n";
} catch (\Exception $e) {
    echo "Database: Failed ✗\n";
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\n\n=== Done ===\n";
