<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Test if file with ID 5 exists and is a PDF
$file = \App\Models\File::find(5);
if ($file) {
    echo "File found: {$file->original_filename}\n";
    echo "MIME type: {$file->mime_type}\n";
    echo "Is PDF: " . ($file->mime_type === 'application/pdf' ? 'Yes' : 'No') . "\n";
} else {
    echo "No file found with ID 5\n";
    $files = \App\Models\File::take(5)->get();
    echo "Available files:\n";
    foreach ($files as $f) {
        echo "- ID: {$f->id}, Name: {$f->original_filename}, MIME: {$f->mime_type}\n";
    }
}
