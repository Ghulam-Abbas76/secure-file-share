<?php

namespace App\Http\Controllers;

use App\Models\File as FileModel;
use App\Models\FileVersion;
use App\Models\DownloadLog;
use App\Models\AuditLog;
use App\Services\FileEncryptionService;
use App\Services\DocxConversionService;
use App\Services\FileAccessManager;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Str;

class FileController extends Controller
{
    /**
     * Show the edit form for a file (name and expiry)
     */
    public function edit(FileModel $file)
    {
        // Only owner or admin can edit
        if (!(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())) {
            abort(403, 'Unauthorized to edit this file.');
        }
        return view('files.edit', ['file' => $file]);
    }

    /**
     * Update file name and expiry
     */
    public function update(Request $request, FileModel $file)
    {
        // Only owner or admin can update
        if (!(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())) {
            abort(403, 'Unauthorized to update this file.');
        }

        $request->validate([
            'original_filename' => ['required', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'user_timezone' => ['nullable', 'string'],
        ]);

        $file->original_filename = $request->input('original_filename');

        if ($request->filled('expires_at')) {
            $userTimezone = $request->input('user_timezone', config('app.timezone'));
            $expiresAt = \Carbon\Carbon::createFromFormat('Y-m-d\\TH:i', $request->input('expires_at'), $userTimezone)
                ->setTimezone('UTC');
            $file->expires_at = $expiresAt;
        } else {
            $file->expires_at = null;
        }

        $file->save();

        // Audit edit (record the change)
        AuditLog::create([
            'user_id' => Auth::id(),
            'file_id' => $file->id,
            'action' => 'edit',
            'ip_address' => $this->getClientIp(),
            'user_agent' => request()->userAgent(),
            'meta' => json_encode([
                'original_filename' => $file->original_filename,
                'expires_at' => $file->expires_at?->toIso8601String(),
            ]),
        ]);

        return redirect()->route('files.list')->with('success', 'File updated successfully.');
    }
    protected FileEncryptionService $encryptionService;
    protected DocxConversionService $docxConverter;
    protected FileAccessManager $accessManager;

    public function __construct(
        FileEncryptionService $encryptionService,
        DocxConversionService $docxConverter,
        FileAccessManager $accessManager
    ) {
        $this->encryptionService = $encryptionService;
        $this->docxConverter = $docxConverter;
        $this->accessManager = $accessManager;
    }

    /**
     * Show upload form
     */
    public function showUploadForm(): View
    {
        return view('files.upload');
    }

    /**
     * Handle file upload
     */
    public function store(Request $request): RedirectResponse
    {
        // Transform datetime-local format (YYYY-MM-DDTHH:mm) to Y-m-d H:i format
        if ($request->filled('expires_at')) {
            $expiresAt = str_replace('T', ' ', $request->input('expires_at'));
            $request->merge(['expires_at' => $expiresAt]);
        }

        $request->validate([
            'file' => [
                'required',
                'file',
                'max:100000', // 100MB
                'mimetypes:image/jpeg,image/png,image/gif,application/pdf,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip'
            ],
            'expires_at' => ['nullable', 'date_format:Y-m-d H:i', 'after:now'],
            'user_timezone' => ['nullable', 'string'],
        ]);

        try {
            $uploadedFile = $request->file('file');

            // Optional: scan uploaded file with ClamAV (if explicitly enabled)
            if (env('ENABLE_CLAMAV', false)) {
                try {
                    $tmpPath = $uploadedFile->getRealPath();
                    if ($tmpPath && is_file($tmpPath)) {
                        // Check if clamscan is available
                        exec('clamscan --version 2>&1', $versionOutput, $versionCode);
                        if ($versionCode === 0) {
                            exec('clamscan --no-summary ' . escapeshellarg($tmpPath) . ' 2>&1', $scanOut, $scanCode);
                            if ($scanCode === 1) {
                                Log::warning('Upload blocked - ClamAV detected infection', ['file' => $uploadedFile->getClientOriginalName()]);
                                return back()->with('error', 'Upload blocked: file appears to be infected.');
                            } elseif ($scanCode !== 0) {
                                Log::warning('ClamAV scan returned non-zero code', ['code' => $scanCode, 'output' => $scanOut]);
                            }
                        } else {
                            Log::info('ClamAV not available on server, skipping scan');
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('ClamAV scan failed or not available', ['error' => $e->getMessage()]);
                }
            } else {
                Log::info('ClamAV scanning is disabled (ENABLE_CLAMAV not set)');
            }

            // Encrypt file
            $encryptedData = $this->encryptionService->encryptFile($uploadedFile);

            // Convert expires_at to UTC Carbon instance for storage
            $expiresAt = null;
            if ($request->filled('expires_at')) {
                // Get user's timezone (browser timezone)
                $userTimezone = $request->input('user_timezone', config('app.timezone'));
                
                // Parse input as user's local time (from datetime-local input), then convert to UTC
                $expiresAt = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $request->input('expires_at'), $userTimezone)
                    ->setTimezone('UTC');
                
                \Illuminate\Support\Facades\Log::info('Expiry time conversion', [
                    'input' => $request->input('expires_at'),
                    'user_timezone' => $userTimezone,
                    'stored_utc' => $expiresAt->toIso8601String(),
                ]);
            }

            $originalFilename = $uploadedFile->getClientOriginalName();
            $userId = Auth::id();

            // Check if user already has a file with this name
            $existingFile = FileModel::where('user_id', $userId)
                ->where('original_filename', $originalFilename)
                ->first();

            if ($existingFile) {
                // Archive the current version
                $existingFile->archiveAsVersion();

                // Update the existing file with new content (new version)
                $newVersionNumber = $existingFile->getNextVersionNumber();
                $existingFile->update([
                    'stored_filename' => $encryptedData['stored_filename'],
                    'mime_type' => $uploadedFile->getMimeType(),
                    'file_size' => $encryptedData['file_size'],
                    'sha256_hash' => $encryptedData['sha256_hash'],
                    'encrypted_key' => $encryptedData['encrypted_key'],
                    'iv' => $encryptedData['iv'],
                    'expires_at' => $expiresAt,
                    'is_available' => true,
                    'version' => $newVersionNumber,
                ]);

                $file = $existingFile;

                Log::info('File version created', [
                    'file_id' => $file->id,
                    'user_id' => $userId,
                    'filename' => $originalFilename,
                    'version' => $newVersionNumber,
                    'size' => $encryptedData['file_size'],
                ]);

                // Audit log for version upload
                AuditLog::create([
                    'user_id' => $userId,
                    'file_id' => $file->id,
                    'action' => 'upload_version',
                    'ip_address' => $this->getClientIp(),
                    'user_agent' => request()->userAgent(),
                    'meta' => json_encode([
                        'original_filename' => $file->original_filename,
                        'version' => $newVersionNumber,
                        'file_size' => $file->file_size,
                    ]),
                ]);
            } else {
                // Store file metadata in database as new file
                $file = Auth::user()->files()->create([
                    'original_filename' => $originalFilename,
                    'stored_filename' => $encryptedData['stored_filename'],
                    'mime_type' => $uploadedFile->getMimeType(),
                    'file_size' => $encryptedData['file_size'],
                    'sha256_hash' => $encryptedData['sha256_hash'],
                    'encrypted_key' => $encryptedData['encrypted_key'],
                    'iv' => $encryptedData['iv'],
                    'expires_at' => $expiresAt,
                    'is_available' => true,
                    'version' => 1,
                ]);

                Log::info('File uploaded successfully', [
                    'file_id' => $file->id,
                    'user_id' => $userId,
                    'filename' => $originalFilename,
                    'size' => $encryptedData['file_size'],
                ]);

                // Audit log
                AuditLog::create([
                    'user_id' => $userId,
                    'file_id' => $file->id,
                    'action' => 'upload',
                    'ip_address' => $this->getClientIp(),
                    'user_agent' => request()->userAgent(),
                    'meta' => json_encode([
                        'original_filename' => $file->original_filename,
                        'stored_filename' => $file->stored_filename,
                        'file_size' => $file->file_size,
                    ]),
                ]);
            }

            return redirect()->route('files.list')->with('success', 'File uploaded successfully!');
        } catch (\Exception $e) {
            Log::error('File upload failed', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to upload file: ' . $e->getMessage());
        }
    }

    /**
     * List user's files
     */
    public function list(): View
    {
        $userId = Auth::id();

        // Active files uploaded by the current user (not expired) - exclude shared files
        $activeFiles = FileModel::where('is_available', true)
            ->where('user_id', $userId) // Only files uploaded by this user
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with(['sharedUsers', 'user'])
            ->orderByDesc('created_at')
            ->get();

        // Expired files in grace period (expired, but within 7 days) - only user's own files
        $expiredFiles = FileModel::where('is_available', true)
            ->where('user_id', $userId) // Only files uploaded by this user
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->where('expires_at', '>', now()->subDays(7))
            ->with(['sharedUsers', 'user'])
            ->orderByDesc('expires_at')
            ->get();

        return view('files.list', [
            'files' => $activeFiles,
            'expiredFiles' => $expiredFiles,
        ]);
    }

    /**
     * Show files shared with the current user
     */
    public function sharedWithMe(): View
    {
        $userId = Auth::id();

        // Get files where user has accepted notification and has valid access
        $sharedFiles = FileModel::whereHas('sharedUsers', function ($q) use ($userId) {
            $q->where('users.id', $userId)
              ->where('file_user_access.is_revoked', false);
        })
        ->where('user_id', '!=', $userId) // Exclude own files
        ->where('is_available', true)
        ->where(function ($q) {
            $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
        })
        ->with(['user', 'sharedUsers' => function ($q) use ($userId) {
            $q->where('users.id', $userId);
        }])
        ->orderByDesc('created_at')
        ->get();

        return view('files.shared-with-me', [
            'files' => $sharedFiles,
        ]);
    }

    /**
     * Download file
     */
    public function download(FileModel $file): StreamedResponse|RedirectResponse|View
    {
        // Check authorization: only owner, admin, or shared with 'edit' permission may download
        if (!Auth::user()->hasFilePermission($file, 'edit')) {
            abort(403, 'Unauthorized to download this file.');
        }

        // Check if file is available
        if (!$file->isAvailable()) {
            return back()->with('error', 'File is no longer available or has expired.');
        }

        // Check password protection (if shared with this user)
        $accessCheck = $this->accessManager->checkAccess($file, Auth::user());
        if (!$accessCheck['allowed'] && $accessCheck['requiresPassword']) {
            // Return modal view that shows password prompt
            return view('files.password-required', [
                'file' => $file,
                'accessType' => 'download',
            ]);
        }

        try {
            // Prevent directory traversal
            if (strpos($file->stored_filename, '..') !== false || strpos($file->stored_filename, '/') !== false) {
                throw new \Exception('Invalid file path detected.');
            }

            // Decrypt file
            $decryptedContent = $this->encryptionService->decryptFile($file);

            // Log download
            DownloadLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
            ]);

            // Audit download
            AuditLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'action' => 'download',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode(['filename' => $file->original_filename]),
            ]);

            // Update download count
            $file->increment('download_count');
            $file->update(['downloaded_at' => now()]);

            Log::info('File downloaded', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'filename' => $file->original_filename,
            ]);

            // Stream file to user with hardened headers
            $headers = [
                'Content-Type' => $file->mime_type,
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'DENY',
                'Referrer-Policy' => 'no-referrer',
                'Content-Security-Policy' => "default-src 'none';",
            ];

            return response()->streamDownload(function () use ($decryptedContent) {
                echo $decryptedContent;
            }, $file->original_filename, $headers);
        } catch (\Exception $e) {
            Log::error('File download failed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to download file: ' . $e->getMessage());
        }
    }

    /**
     * Preview file in-app (read-only for view permission, editable if edit permission)
     */
    public function preview(FileModel $file)
    {
        // Check authorization: owner/admin or shared with at least 'read'
        if (!Auth::user()->hasFilePermission($file, 'read')) {
            abort(403, 'Unauthorized to preview this file.');
        }

        if (!$file->isAvailable()) {
            return back()->with('error', 'File is no longer available or has expired.');
        }

        // Check password protection (if shared with this user)
        $accessCheck = $this->accessManager->checkAccess($file, Auth::user());
        if (!$accessCheck['allowed'] && $accessCheck['requiresPassword']) {
            // Return modal view that shows password prompt
            return view('files.password-required', [
                'file' => $file,
                'accessType' => 'preview',
            ]);
        }

        // For 'always' mode: clear the temporary redirect flag after successful access
        // This ensures next access will require password again
        $sharedUser = $file->sharedUsers()->where('user_id', Auth::id())->first();
        if ($sharedUser && $sharedUser->pivot && $sharedUser->pivot->password_mode === 'always') {
            session()->forget("file_access_{$file->id}_" . Auth::id() . "_redirect");
        }

        // The PDF viewer loads its content in a second request, so allow it for 60 seconds
        if ($sharedUser) {
            session()->put("pdf_view_{$file->id}_" . Auth::id(), time() + 60);
        }

        try {
            // Decrypt file content
            $decryptedContent = $this->encryptionService->decryptFile($file);

            // Prepare payload for view: base64 for binary types
            $isImage = str_starts_with($file->mime_type, 'image/');
            $isPdf = $file->mime_type === 'application/pdf';
            $isDocx = $file->mime_type === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ||
                      $file->mime_type === 'application/msword';

            $data = null;
            if ($isImage || $isPdf) {
                $data = 'data:' . $file->mime_type . ';base64,' . base64_encode($decryptedContent);
            } elseif ($isDocx) {
                // Convert DOCX to HTML for preview
                $data = $this->docxConverter->convertToHtml($decryptedContent);
            } else {
                // For text types, keep as string
                $data = $decryptedContent;
            }

            // Audit preview
            AuditLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'action' => 'preview',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode(['mime_type' => $file->mime_type]),
            ]);

            return view('files.preview', [
                'file' => $file,
                'content' => $data,
                'isImage' => $isImage,
                'isPdf' => $isPdf,
                'isDocx' => $isDocx,
                'canDownload' => Auth::user()->hasFilePermission($file, 'edit'),
                'canEdit' => Auth::user()->hasFilePermission($file, 'edit'),
            ]);
        } catch (\Exception $e) {
            Log::error('File preview failed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to preview file: ' . $e->getMessage());
        }
    }

    /**
     * Get PDF content for PDF.js viewer (permission-gated, logs access)
     */
    public function getPdfContent(FileModel $file)
    {
        // Check authorization: at least 'read' permission
        if (!Auth::user()->hasFilePermission($file, 'read')) {
            abort(403, 'Unauthorized to view this file.');
        }

        // Only serve PDFs
        if ($file->mime_type !== 'application/pdf') {
            abort(400, 'This endpoint is for PDF files only.');
        }

        if (!$file->isAvailable()) {
            abort(410, 'File is no longer available or has expired.');
        }

        // Do not serve a password-protected PDF unless the preview was just unlocked
        $accessCheck = $this->accessManager->checkAccess($file, Auth::user());
        if (!$accessCheck['allowed']
            && time() > session()->get("pdf_view_{$file->id}_" . Auth::id(), 0)) {
            abort(403, 'Unlock this file with its password first.');
        }

        try {
            // Decrypt file
            $decryptedContent = $this->encryptionService->decryptFile($file);

            // Determine user's permission level
            $permission = $file->permissionForUser(Auth::user()) ?? 'owner';

            // Log view event
            Log::info('PDF viewed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'filename' => $file->original_filename,
                'permission' => $permission,
            ]);

            // Audit PDF view
            AuditLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'action' => 'pdf_view',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode(['permission' => $permission]),
            ]);

            // Return as base64 data URI for embedding in PDF.js
            $base64 = base64_encode($decryptedContent);
            return response()->json([
                'data' => "data:application/pdf;base64,{$base64}",
                'filename' => $file->original_filename,
                'canDownload' => Auth::user()->hasFilePermission($file, 'edit'),
            ]);
        } catch (\Exception $e) {
            Log::error('PDF content retrieval failed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Failed to retrieve PDF content'], 500);
        }
    }

    /**
     * Show file versions
     */
    public function showVersions(FileModel $file)
    {
        // Check authorization: owner or admin
        if (!(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())) {
            abort(403, 'Unauthorized to view file versions.');
        }

        $versions = $file->versions()->get();

        return view('files.versions', ['file' => $file, 'versions' => $versions]);
    }

    /**
     * Restore a specific version
     */
    public function restoreVersion(FileModel $file, $versionId): RedirectResponse
    {
        // Check authorization: owner or admin
        if (!(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())) {
            abort(403, 'Unauthorized to restore file versions.');
        }

        try {
            $version = FileVersion::findOrFail($versionId);

            if ($version->file_id !== $file->id) {
                abort(404, 'Version not found for this file.');
            }

            // Restore the version
            $file->restoreVersion($version);

            Log::info('File version restored', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'restored_version' => $version->version_number,
            ]);

            // Audit restore
            AuditLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'action' => 'restore_version',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode([
                    'filename' => $file->original_filename,
                    'restored_version' => $version->version_number,
                    'new_version' => $file->version,
                ]),
            ]);

            return redirect()->route('files.versions', $file->id)->with('success', 'Version restored successfully.');
        } catch (\Exception $e) {
            Log::error('File version restore failed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to restore version: ' . $e->getMessage());
        }
    }

    /**
     * Delete a specific version
     */
    public function deleteVersion(FileModel $file, $versionId): RedirectResponse
    {
        // Check authorization: owner or admin
        if (!(Auth::user()->id === $file->user_id || Auth::user()->isAdmin())) {
            abort(403, 'Unauthorized to delete file versions.');
        }

        try {
            $version = FileVersion::findOrFail($versionId);

            if ($version->file_id !== $file->id) {
                abort(404, 'Version not found for this file.');
            }

            $versionNumber = $version->version_number;

            // Delete the old encrypted file from storage
            $this->encryptionService->deleteFile((object)['stored_filename' => $version->stored_filename]);

            // Delete the version record
            $version->delete();

            Log::info('File version deleted', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'deleted_version' => $versionNumber,
            ]);

            // Audit delete version
            AuditLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'action' => 'delete_version',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode([
                    'filename' => $file->original_filename,
                    'deleted_version' => $versionNumber,
                ]),
            ]);

            return redirect()->route('files.versions', $file->id)->with('success', 'Version deleted successfully.');
        } catch (\Exception $e) {
            Log::error('File version deletion failed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to delete version: ' . $e->getMessage());
        }
    }

    /**
     * Delete file (soft delete)
     */
    public function delete(FileModel $file): RedirectResponse
    {
        // Check authorization: owner, admin, or shared with edit permission
        if (!Auth::user()->hasFilePermission($file, 'edit')) {
            abort(403, 'Unauthorized to delete this file.');
        }

        try {
            // Delete encrypted file from storage
            $this->encryptionService->deleteFile($file);

            // Soft delete from database
            $file->delete();

            Log::info('File deleted', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'filename' => $file->original_filename,
            ]);

            // Audit delete
            AuditLog::create([
                'user_id' => Auth::id(),
                'file_id' => $file->id,
                'action' => 'delete',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode(['filename' => $file->original_filename]),
            ]);

            return back()->with('success', 'File deleted successfully.');
        } catch (\Exception $e) {
            Log::error('File deletion failed', [
                'file_id' => $file->id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to delete file: ' . $e->getMessage());
        }
    }

    /**
     * Verify password for protected shared file
     */
    public function verifyPassword(FileModel $file, Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
            'accessType' => ['required', 'in:preview,download'],
        ]);

        \Illuminate\Support\Facades\Log::info('Password verification endpoint called', [
            'file_id' => $file->id,
            'user_id' => Auth::id(),
            'password_length' => strlen($request->input('password')),
            'access_type' => $request->input('accessType'),
        ]);

        // Ensure the request is authenticated for AJAX calls
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required'
            ], 401);
        }

        $result = $this->accessManager->checkAccess(
            $file,
            Auth::user(),
            $request->input('password')
        );

        \Illuminate\Support\Facades\Log::info('checkAccess result', [
            'file_id' => $file->id,
            'user_id' => Auth::id(),
            'result' => $result,
        ]);

        if ($result['allowed']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['message'],
        ], 401);
    }

    /**
     * Get client IP address
     */
    private function getClientIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if ((bool)filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
}
