<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = [
        'type',
        'file_id',
        'from_user_id',
        'to_user_id',
        'status',
        'token',
        'expires_at',
        'message',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'read_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function markAsRead()
    {
        if ($this->status === 'pending') {
            $this->status = 'read';
            $this->save();
        }
    }
}
