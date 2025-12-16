<?php
require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$file = \App\Models\File::orderByDesc('id')->first();

echo "Latest file: " . $file->original_filename . "\n";
echo "Expires at (stored in DB): " . $file->expires_at . "\n";
echo "Expires at ISO8601: " . $file->getExpiryTimestampForJs() . "\n";
echo "Current time UTC: " . \Carbon\Carbon::now('UTC')->toIso8601String() . "\n";
echo "Time remaining: " . ($file->expires_at ? $file->expires_at->diffInMinutes(\Carbon\Carbon::now('UTC')) : 'N/A') . " minutes\n";
