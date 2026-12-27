<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\File;
use App\Models\Group;
use App\Models\GroupMember;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'bio',
        'department',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the role associated with the user.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get all files uploaded by the user.
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /**
     * Get all download logs for the user.
     */
    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class);
    }

    /**
     * Check if user is admin.
     */
    public function isAdmin(): bool
    {
        // Check role_id directly (1 = admin) or load relationship
        return $this->role_id === 1 || $this->role?->name === 'admin';
    }

    /**
     * Check if user is regular user.
     */
    public function isUser(): bool
    {
        return $this->role?->name === 'user';
    }

    /**
     * Files shared with this user.
     */
    public function sharedFiles()
    {
        return $this->belongsToMany(File::class, 'file_user_access')
            ->using(FileUserAccess::class)
            ->withPivot('permission', 'password_hash', 'password_mode', 'is_revoked', 'revoked_at', 'revoked_by')
            ->withTimestamps();
    }

    /**
     * Check if the user has a particular permission for a file.
     *
     * @param \App\Models\File $file
     * @param string $required 'read' or 'edit'
     */
    public function hasFilePermission(File $file, string $required = 'read'): bool
    {
        // Owner always has all permissions
        if ($file->user_id === $this->id) {
            return true;
        }

        // Admin bypass
        if ($this->isAdmin()) {
            return true;
        }

        // A revoked share must block access, even if the user is also in a group
        $share = $file->sharedUsers()->where('user_id', $this->id)->first();
        if ($share && $share->pivot->isRevoked()) {
            return false;
        }

        $perm = $file->permissionForUser($this);
        if ($perm === null) {
            return $this->hasGroupFileAccess($file, $required);
        }

        if ($required === 'read') {
            return in_array($perm, ['read', 'edit'], true);
        }

        // required == 'edit'
        return $perm === 'edit';
    }

    /**
     * Determine access via groups the file is attached to.
     */
    private function hasGroupFileAccess(File $file, string $required): bool
    {
        $groupSubquery = function ($q) use ($file) {
            $q->select('group_id')->from('group_files')->where('file_id', $file->id);
        };

        $isApprovedMember = GroupMember::where('user_id', $this->id)
            ->where('status', 'approved')
            ->whereIn('group_id', $groupSubquery)
            ->exists();

        if (! $isApprovedMember) {
            return false;
        }

        if ($required === 'read') {
            return true;
        }

        // Only group owner/admin (or app admin) should have edit-level actions via group
        $isGroupManager = GroupMember::where('user_id', $this->id)
            ->where('status', 'approved')
            ->whereIn('role', ['owner', 'admin'])
            ->whereIn('group_id', $groupSubquery)
            ->exists();

        return $isGroupManager;
    }

    public function groupsOwned()
    {
        return $this->hasMany(Group::class, 'owner_id');
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->using(GroupMember::class)
            ->withPivot(['role', 'status', 'invited_by', 'approved_at'])
            ->withTimestamps();
    }
}
