<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany as BelongsToManyRelation;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'department',
        'owner_id',
        'allow_file_sharing',
    ];

    protected $casts = [
        'allow_file_sharing' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->using(GroupMember::class)
            ->withPivot(['role', 'status', 'invited_by', 'approved_at'])
            ->withTimestamps();
    }

    public function memberLinks(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(GroupNotification::class);
    }

    public function files(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'group_files')
            ->withPivot(['added_by'])
            ->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(GroupComment::class)->latest();
    }

    public function isOwner(int $userId): bool
    {
        return $this->owner_id === $userId;
    }

    public function isMember(int $userId): bool
    {
        return $this->memberLinks()
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->exists();
    }

    public function getRoleMemberCount(string $role): int
    {
        return $this->memberLinks()
            ->where('role', $role)
            ->where('status', 'approved')
            ->count();
    }
}
