<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'app_account_id',
        'key_hash',
        'label',
        'max_activations',
        'expires_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function appAccount(): BelongsTo
    {
        return $this->belongsTo(AppAccount::class, 'app_account_id');
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return ! $this->isRevoked() && ! $this->isExpired();
    }

    public function statusLabel(): string
    {
        if ($this->isRevoked()) {
            return 'Revoked';
        }
        if ($this->isExpired()) {
            return 'Expired';
        }

        return 'Active';
    }

    /** Signed whole days until expiry; null if the license never expires. */
    public function remainingDays(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expires_at->copy()->startOfDay(), false);
    }

    public function remainingDaysLabel(): string
    {
        if ($this->isRevoked()) {
            return '—';
        }
        $days = $this->remainingDays();
        if ($days === null) {
            return 'No expiry';
        }
        if ($days < 0) {
            return 'Expired';
        }
        if ($days === 0) {
            return 'Last day';
        }

        return $days === 1 ? '1 day' : $days.' days';
    }
}
