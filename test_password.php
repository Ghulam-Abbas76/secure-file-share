<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';

// Run the application to bootstrap it
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

// Query database
$file = \App\Models\File::find(26);
if (!$file) {
    die("File 26 not found\n");
}

echo "File: " . $file->original_filename . "\n";

$shared = $file->sharedUsers()->first();
if (!$shared) {
    die("File not shared\n");
}

echo "Shared with: " . $shared->name . " (ID: " . $shared->id . ")\n";
echo "Permission: " . $shared->pivot->permission . "\n";
echo "Password hash exists: " . (!is_null($shared->pivot->password_hash) ? "YES" : "NO") . "\n";

if ($shared->pivot->password_hash) {
    echo "Password hash length: " . strlen($shared->pivot->password_hash) . "\n";
    echo "Password hash (first 50 chars): " . substr($shared->pivot->password_hash, 0, 50) . "\n";
    echo "Password mode: " . $shared->pivot->password_mode . "\n";
    
    // Test password verification
    $test_password = "test123"; // Try common test password
    $result = \Illuminate\Support\Facades\Hash::check($test_password, $shared->pivot->password_hash);
    echo "Hash::check('test123', hash) = " . ($result ? "TRUE" : "FALSE") . "\n";
}
?>
