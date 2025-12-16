<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'user_id',
        'role',
        'status',
        'invited_by',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner' && $this->status === 'approved';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager' && $this->status === 'approved';
    }

    public function isMember(): bool
    {
        return $this->role === 'member' && $this->status === 'approved';
    }

    public function canInvite(): bool
    {
        return in_array($this->role, ['owner', 'manager']) && $this->status === 'approved';
    }

    public function canApproveMember(): bool
    {
        return in_array($this->role, ['owner', 'manager']) && $this->status === 'approved';
    }

    public function canShareFile(): bool
    {
        return $this->status === 'approved';
    }

    public function canManageRoles(): bool
    {
        return $this->role === 'owner' && $this->status === 'approved';
    }
}
