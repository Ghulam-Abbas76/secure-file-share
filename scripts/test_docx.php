<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get a DOCX file
$file = \App\Models\File::where('mime_type', 'like', '%word%')->first();

if (!$file) {
    echo "No DOCX file found. Available MIME types:\n";
    $files = \App\Models\File::select('mime_type')->distinct()->get();
    foreach ($files as $f) {
        echo "- {$f->mime_type}\n";
    }
    exit(1);
}

echo "Testing DOCX conversion for: {$file->original_filename}\n";
echo "MIME type: {$file->mime_type}\n";

// Get user and authenticate
$user = \App\Models\User::first();
\Illuminate\Support\Facades\Auth::login($user);

try {
    $encryptionService = app(\App\Services\FileEncryptionService::class);
    $docxConverter = app(\App\Services\DocxConversionService::class);
    
    // Decrypt
    $decrypted = $encryptionService->decryptFile($file);
    echo "Decrypted size: " . strlen($decrypted) . " bytes\n";
    
    // Convert
    $html = $docxConverter->convertToHtml($decrypted);
    echo "HTML output length: " . strlen($html) . " bytes\n";
    echo "HTML preview (first 500 chars):\n";
    echo substr($html, 0, 500) . "\n...";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
