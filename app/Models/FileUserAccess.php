<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Hash;

class FileUserAccess extends Pivot
{
    /**
     * The attributes that aren't mass assignable.
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_revoked' => 'boolean',
            'revoked_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the file this access record belongs to.
     */
    public function file()
    {
        return $this->belongsTo(File::class);
    }

    /**
     * Get the user this access record belongs to.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if this shared file has password protection.
     */
    public function isPasswordProtected(): bool
    {
        return !is_null($this->password_hash);
    }

    /**
     * Set the password for this share (hashes it before storing).
     */
    public function setPassword(?string $password): void
    {
        if ($password) {
            $this->password_hash = Hash::make($password);
        } else {
            $this->password_hash = null;
        }
    }

    /**
     * Verify a password against the stored hash.
     */
    public function verifyPassword(string $password): bool
    {
        if (!$this->isPasswordProtected()) {
            return true; // No password required
        }

        return Hash::check($password, $this->password_hash);
    }

    /**
     * Get the session key for tracking password unlocks (for 'once' mode).
     */
    public function getSessionKey(): string
    {
        return "file_access_{$this->file_id}_{$this->user_id}";
    }

    /**
     * Check if this access is 'once' mode and already unlocked in current session.
     */
    public function isUnlockedInSession(): bool
    {
        // For 'once' mode: check for persistent session flag
        if ($this->password_mode === 'once' && session()->has($this->getSessionKey())) {
            return true;
        }
        
        // For 'always' mode: check for temporary redirect flag (10 seconds after verification)
        if ($this->password_mode === 'always') {
            $redirectKey = $this->getSessionKey() . '_redirect';
            if (session()->has($redirectKey)) {
                $expiry = session()->get($redirectKey);
                if (time() <= $expiry) {
                    return true;
                }
                // Expired, clean up
                session()->forget($redirectKey);
            }
        }
        
        return false;
    }

    /**
     * Mark this access as unlocked in the current session (for 'once' mode).
     */
    public function unlockInSession(): void
    {
        if ($this->password_mode === 'once') {
            // 'Once' mode: set permanent session flag (persists entire session)
            session()->put($this->getSessionKey(), true);
        } else {
            // 'Always' mode: set short-lived flag (10 seconds) just for redirect
            session()->put($this->getSessionKey() . '_redirect', time() + 10);
        }
    }

    /**
     * Clear the session unlock flag.
     */
    public function clearSessionUnlock(): void
    {
        session()->forget($this->getSessionKey());
    }

    public function isRevoked(): bool
    {
        return (bool) $this->is_revoked;
    }

    public function revoke(int $revokedBy): bool
    {
        $this->is_revoked = true;
        $this->revoked_at = now();
        $this->revoked_by = $revokedBy;
        $result = $this->save();
        
        if ($result) {
            $this->clearSessionUnlock();
        }
        
        return $result;
    }

    public function restore(): bool
    {
        $this->is_revoked = false;
        $this->revoked_at = null;
        $this->revoked_by = null;
        return $this->save();
    }
}
