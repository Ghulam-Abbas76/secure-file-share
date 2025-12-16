<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Test the datetime transformation
$datetimeLocal = '2025-12-31T23:59';  // HTML datetime-local format
$transformed = str_replace('T', ' ', $datetimeLocal);
echo "Original (datetime-local): $datetimeLocal\n";
echo "Transformed (Y-m-d H:i): $transformed\n";

// Test if it matches Y-m-d H:i format
if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $transformed)) {
    echo "✓ Format matches Y-m-d H:i\n";
} else {
    echo "✗ Format does not match\n";
}

// Test with validation
$validator = \Illuminate\Support\Facades\Validator::make(
    ['expires_at' => $transformed],
    ['expires_at' => ['date_format:Y-m-d H:i', 'after:now']]
);

if ($validator->passes()) {
    echo "✓ Validation passes\n";
} else {
    echo "✗ Validation fails: " . json_encode($validator->errors()) . "\n";
}
