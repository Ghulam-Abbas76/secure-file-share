<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get a user and file
$user = \App\Models\User::first();
$file = \App\Models\File::where('mime_type', 'application/pdf')->first();

if (!$user || !$file) {
    echo "Missing user or PDF file\n";
    exit(1);
}

// Simulate authenticated request using Laravel's HTTP client
Illuminate\Support\Facades\Auth::login($user);

try {
    // Simulate the getPdfContent method logic
    $controller = new \App\Http\Controllers\FileController(
        app(\App\Services\FileEncryptionService::class)
    );
    
    $response = $controller->getPdfContent($file);
    $data = json_decode($response->getContent(), true);
    
    if (isset($data['error'])) {
        echo "Error: " . $data['error'] . "\n";
    } else {
        echo "PDF endpoint working!\n";
        echo "Data length: " . strlen($data['data']) . "\n";
        echo "Filename: " . $data['filename'] . "\n";
        echo "Can download: " . ($data['canDownload'] ? 'Yes' : 'No') . "\n";
    }
} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
