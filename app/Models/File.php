<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Models\FileVersion;
use App\Models\Group;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class File extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'original_filename',
        'stored_filename',
        'mime_type',
        'file_size',
        'sha256_hash',
        'encrypted_key',
        'iv',
        'expires_at',
        'downloaded_at',
        'download_count',
        'is_available',
        'version',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'downloaded_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'is_available' => 'boolean',
        ];
    }

    /**
     * Get the user who uploaded the file.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all download logs for this file.
     */
    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class);
    }

    /**
     * Users this file is shared with and their permissions.
     */
    public function sharedUsers()
    {
        return $this->belongsToMany(User::class, 'file_user_access')
            ->using(FileUserAccess::class)
            ->withPivot('permission', 'password_hash', 'password_mode', 'is_revoked', 'revoked_at', 'revoked_by')
            ->withTimestamps();
    }

    /**
     * Get all versions of this file.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(FileVersion::class)->orderByDesc('version_number');
    }

    /**
     * Groups this file is attached to.
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_files')
            ->withPivot(['added_by'])
            ->withTimestamps();
    }

    /**
     * Scope a query to files visible to a given user (owner OR shared with).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $userId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVisibleTo($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)
              ->orWhereHas('sharedUsers', function ($q2) use ($userId) {
                  $q2->where('users.id', $userId);
              });
        });
    }

    /**
     * Check if file has expired.
     */
    public function isExpired(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }
        return now()->isAfter($this->expires_at);
    }

    /**
     * Check if file is in grace period (expired, but not yet past 7 days after expiry)
     */
    public function isInGracePeriod(): bool
    {
        if (!$this->isExpired() || !$this->expires_at) {
            return false;
        }
        $graceEnd = $this->expires_at->copy()->addDays(7);
        return now()->lessThanOrEqualTo($graceEnd);
    }

    /**
     * Check if file should be deleted (expired and grace period passed)
     */
    public function shouldBeDeleted(): bool
    {
        if (!$this->isExpired() || !$this->expires_at) {
            return false;
        }
        $graceEnd = $this->expires_at->copy()->addDays(7);
        return now()->greaterThan($graceEnd);
    }

    /**
     * Check if file is still available for download.
     */
    public function isAvailable(): bool
    {
        return $this->is_available && !$this->isExpired();
    }

    /**
     * Mark file as expired/unavailable.
     */
    public function markAsExpired(): void
    {
        $this->update(['is_available' => false]);
    }

    /**
     * Get the permission for a given user, if any.
     *
     * @return string|null 'read'|'edit' or null if not shared
     */
    public function permissionForUser(?User $user): ?string
    {
        if (!$user) return null;
        if ($this->user_id === $user->id) return 'owner';
        $relation = $this->sharedUsers()->where('user_id', $user->id)->first();
        return $relation?->pivot->permission ?? null;
    }

    /**
     * Get expiry time as ISO 8601 string (for frontend JavaScript to convert to user timezone)
     * The database stores times in UTC, so we return the UTC timestamp
     */
    public function getExpiryTimestampForJs(): ?string
    {
        if (!$this->expires_at) return null;
        
        // Return ISO 8601 string that JavaScript can parse
        // The timestamp is stored in UTC, so just convert to ISO format
        return $this->expires_at->toIso8601String();
    }

    /**
     * Get the next version number for this file.
     */
    public function getNextVersionNumber(): int
    {
        return ($this->versions()->max('version_number') ?? $this->version) + 1;
    }

    /**
     * Archive current file as a version before replacing with new upload.
     * Returns the created FileVersion record.
     */
    public function archiveAsVersion(): FileVersion
    {
        $versionNumber = $this->version;

        return FileVersion::create([
            'file_id' => $this->id,
            'version_number' => $versionNumber,
            'stored_filename' => $this->stored_filename,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'sha256_hash' => $this->sha256_hash,
            'encrypted_key' => $this->encrypted_key,
            'iv' => $this->iv,
        ]);
    }

    /**
     * Restore a specific version as the current file.
     * The current file data is archived as the new latest version.
     */
    public function restoreVersion(FileVersion $version): void
    {
        // Archive current file as a new version
        $this->archiveAsVersion();

        // Update to next version number
        $newVersionNumber = $this->getNextVersionNumber();

        // Restore the archived version as current
        $this->update([
            'stored_filename' => $version->stored_filename,
            'mime_type' => $version->mime_type,
            'file_size' => $version->file_size,
            'sha256_hash' => $version->sha256_hash,
            'encrypted_key' => $version->encrypted_key,
            'iv' => $version->iv,
            'version' => $newVersionNumber,
        ]);
    }
}
