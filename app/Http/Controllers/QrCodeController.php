<?php

namespace App\Http\Controllers;

use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class QrCodeController extends Controller
{
    /**
     * Generate QR code data for file sharing
     */
    public function generate(File $file)
    {
        // Check if user has access to this file
        if ($file->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized access to this file.');
        }
        
        // Generate share URL
        $shareUrl = route('share.access', [
            'token' => $file->share_token ?? Str::random(32)
        ]);
        
        // If file doesn't have a share token yet, create one
        if (!$file->share_token) {
            $file->share_token = Str::random(32);
            $file->save();
        }
        
        return response()->json([
            'url' => $shareUrl,
            'filename' => $file->original_filename,
            'expires_at' => $file->expires_at ? $file->expires_at->format('Y-m-d H:i:s') : null,
        ]);
    }
    
    /**
     * Show QR code modal view
     */
    public function show(File $file)
    {
        // Check if user has access to this file
        if ($file->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized access to this file.');
        }
        
        // Generate share URL
        $shareUrl = route('share.access', [
            'token' => $file->share_token ?? Str::random(32)
        ]);
        
        // If file doesn't have a share token yet, create one
        if (!$file->share_token) {
            $file->share_token = Str::random(32);
            $file->save();
        }
        
        return view('files.qrcode', compact('file', 'shareUrl'));
    }
}
