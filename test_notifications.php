<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Notification Badge Test ===\n\n";

// Get all users
$users = App\Models\User::all();
foreach ($users as $user) {
    $count = App\Models\Notification::where('to_user_id', $user->id)
        ->whereNull('read_at')
        ->count();
    
    echo "User: {$user->name} (ID: {$user->id})\n";
    echo "Unread notifications: {$count}\n";
    
    if ($count > 0) {
        $notifications = App\Models\Notification::where('to_user_id', $user->id)
            ->whereNull('read_at')
            ->get();
        
        foreach ($notifications as $n) {
            echo "  - Type: {$n->type}, Created: {$n->created_at}\n";
        }
    }
    echo "\n";
}
