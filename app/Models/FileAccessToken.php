<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FileAccessToken extends Model
{
    protected $fillable = [
        'token',
        'file_id',
        'user_id',
        'expires_at',
        'first_access_at',
        'confirmed',
        'confirmation_code',
        'access_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'first_access_at' => 'datetime',
            'confirmed' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isValid(): bool
    {
        return !$this->isExpired() && $this->confirmed;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function requiresConfirmation(): bool
    {
        return !$this->confirmed && !$this->first_access_at;
    }

    public function generateConfirmationCode(): string
    {
        $code = sprintf('%06d', mt_rand(0, 999999));
        $this->confirmation_code = $code;
        $this->save();
        return $code;
    }

    public function verifyConfirmationCode(string $code): bool
    {
        if ($this->confirmation_code === $code) {
            $this->confirmed = true;
            $this->first_access_at = now();
            $this->confirmation_code = null;
            $this->save();
            return true;
        }
        return false;
    }

    public function recordAccess(): void
    {
        $this->increment('access_count');
        
        if (!$this->first_access_at) {
            $this->first_access_at = now();
            $this->save();
        }
    }

    public static function generate(int $fileId, int $userId, int $expiresInDays = 30): self
    {
        return self::create([
            'token' => Str::random(64),
            'file_id' => $fileId,
            'user_id' => $userId,
            'expires_at' => now()->addDays($expiresInDays),
            'confirmed' => false,
        ]);
    }
}
