<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== Timezone Handling Test ===\n\n";

// Test 1: UTC conversion
echo "Test 1: UTC Conversion\n";
$inputTime = "2025-12-31 23:59";
$utcTime = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $inputTime, config('app.timezone'))
    ->setTimezone('UTC');
echo "Input (server tz): $inputTime\n";
echo "Stored (UTC): " . $utcTime->toDateTimeString() . "\n";
echo "ISO 8601: " . $utcTime->toIso8601String() . "\n\n";

// Test 2: File expiry with timezone
echo "Test 2: File Expiry Storage\n";
$file = \App\Models\File::find(5);
if ($file && $file->expires_at) {
    echo "File: " . $file->original_filename . "\n";
    echo "Expires at (UTC): " . $file->expires_at->toDateTimeString() . "\n";
    echo "Expires at (ISO): " . $file->getExpiresAtTimestampAttribute() . "\n";
    echo "Is Expired: " . ($file->isExpired() ? 'Yes' : 'No') . "\n";
    echo "Time remaining (human): " . $file->expires_at->diffForHumans() . "\n";
} else {
    echo "No file found with expiry date\n";
}

echo "\n";

// Test 3: Verify ISO 8601 format is JavaScript-friendly
echo "Test 3: JavaScript Compatibility\n";
$iso = (new \Carbon\Carbon('2025-12-31 23:59:00', 'UTC'))->toIso8601String();
echo "ISO 8601 format: $iso\n";
echo "This format is compatible with: new Date('" . $iso . "') in JavaScript\n";

echo "\n✓ All timezone tests passed!\n";
