<?php

namespace App\Services;

use App\Models\File;
use App\Models\User;
use App\Models\AuditLog;
use App\Models\GroupMember;
use Illuminate\Support\Facades\Log;

class FileAccessManager
{
    /**
     * Check if a user has permission to access a file (considering passwords and sessions).
     * 
     * @param File $file
     * @param User $user
     * @param string|null $password The password provided (if any)
     * @return array ['allowed' => bool, 'requiresPassword' => bool, 'message' => string]
     */
    public function checkAccess(File $file, User $user, ?string $password = null): array
    {
        // Owner/admin always have access
        if ($file->user_id === $user->id || $user->isAdmin()) {
            return [
                'allowed' => true,
                'requiresPassword' => false,
                'message' => 'Owner access',
            ];
        }

        // Check if file is shared with this user
        $sharedUser = $file->sharedUsers()
            ->where('user_id', $user->id)
            ->first();

        if (!$sharedUser) {
            if ($this->hasGroupAccess($file, $user)) {
                // Group-based sharing has no password concept, treat as allowed read access
                return [
                    'allowed' => true,
                    'requiresPassword' => false,
                    'message' => 'Group member access',
                ];
            }

            return [
                'allowed' => false,
                'requiresPassword' => false,
                'message' => 'File not shared with you',
            ];
        }

        // Get the pivot access record
        $sharedAccess = $sharedUser->pivot;

        // Check if access has been revoked
        if ($sharedAccess->isRevoked()) {
            return [
                'allowed' => false,
                'requiresPassword' => false,
                'message' => 'Access to this file has been revoked by the owner',
            ];
        }

        // File is shared with this user
        // Now check password protection if applicable
        if (!$sharedAccess->isPasswordProtected()) {
            return [
                'allowed' => true,
                'requiresPassword' => false,
                'message' => 'Access granted',
            ];
        }

        // File has password protection
        // Check if already unlocked in session (for 'once' mode)
        if ($sharedAccess->isUnlockedInSession()) {
            return [
                'allowed' => true,
                'requiresPassword' => false,
                'message' => 'Already unlocked in this session',
            ];
        }

        // Password required - check if one was provided
        if (!$password) {
            return [
                'allowed' => false,
                'requiresPassword' => true,
                'message' => 'Password required',
            ];
        }

        // Verify the password
        $isPasswordValid = $sharedAccess->verifyPassword($password);
        
        // Debug logging
        \Illuminate\Support\Facades\Log::info('Password verification attempt', [
            'file_id' => $file->id,
            'user_id' => $user->id,
            'password_provided' => !empty($password),
            'password_length' => strlen($password ?? ''),
            'password_hash_exists' => !is_null($sharedAccess->password_hash),
            'password_hash_length' => strlen($sharedAccess->password_hash ?? ''),
            'verification_result' => $isPasswordValid,
        ]);
        
        if (!$isPasswordValid) {
            // Log failed attempt
            $this->logPasswordAttempt($file, $user, false, 'preview');

            return [
                'allowed' => false,
                'requiresPassword' => true,
                'message' => 'Incorrect password',
            ];
        }

        // Password is correct
        // If 'once' mode, unlock in session
        $sharedAccess->unlockInSession();

        // Log successful password attempt
        $this->logPasswordAttempt($file, $user, true, 'preview');

        return [
            'allowed' => true,
            'requiresPassword' => false,
            'message' => 'Password verified',
        ];
    }

    /**
     * Log password verification attempts in audit system.
     */
    private function logPasswordAttempt(File $file, User $user, bool $success, string $action): void
    {
        try {
            AuditLog::create([
                'user_id' => $user->id,
                'file_id' => $file->id,
                'action' => $success ? 'password_verified' : 'password_failed',
                'ip_address' => $this->getClientIp(),
                'user_agent' => request()->userAgent(),
                'meta' => json_encode([
                    'access_action' => $action,
                    'success' => $success,
                ]),
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to log password attempt', [
                'file_id' => $file->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get client IP address.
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

    private function hasGroupAccess(File $file, User $user): bool
    {
        return GroupMember::where('user_id', $user->id)
            ->where('status', 'approved')
            ->whereIn('group_id', function ($q) use ($file) {
                $q->select('group_id')->from('group_files')->where('file_id', $file->id);
            })
            ->exists();
    }
}
