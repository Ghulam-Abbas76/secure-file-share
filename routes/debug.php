<?php

use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;

// Debug route - check password status
Route::get('/debug/password/{fileId}', function ($fileId) {
    if (!\Illuminate\Support\Facades\Auth::user()->isAdmin()) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }
    
    $file = File::find($fileId);
    if (!$file) {
        return response()->json(['error' => 'File not found'], 404);
    }
    
    $sharedUsers = $file->sharedUsers()->get();
    
    $data = [
        'file_id' => $file->id,
        'filename' => $file->original_filename,
        'shared_with' => [],
    ];
    
    foreach ($sharedUsers as $user) {
        $data['shared_with'][] = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'permission' => $user->pivot->permission,
            'password_hash_exists' => !is_null($user->pivot->password_hash),
            'password_hash_preview' => substr($user->pivot->password_hash ?? '', 0, 30) . '...',
            'password_mode' => $user->pivot->password_mode,
            'password_hash_length' => strlen($user->pivot->password_hash ?? 0),
        ];
    }
    
    return response()->json($data);
})->middleware(['auth']);
?>
