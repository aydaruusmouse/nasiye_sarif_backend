<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A deposit handed from the main phone to a helper phone (Nasiye Sarif, *277* exchange). */
class ExchangeJob extends Model
{
    public const OPEN = ['pending', 'claimed'];

    /** A helper gets this many tries before the job is marked failed. */
    public const MAX_TRIES = 3;

    /** Claimed this long with no result: the helper died mid-dial, so the money may have moved. */
    public const CLAIM_TIMEOUT_MINUTES = 30;

    protected $fillable = [
        'app_account_id',
        'main_device_id',
        'client_id',
        'usd',
        'slsh',
        'rate',
        'exchanger',
        'tixraac',
        'status',
        'tries',
        'helper_device_id',
        'message',
        'claimed_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'usd' => 'decimal:2',
            'slsh' => 'decimal:0',
            'rate' => 'decimal:0',
            'tries' => 'integer',
            'claimed_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function appAccount(): BelongsTo
    {
        return $this->belongsTo(AppAccount::class, 'app_account_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /** Claimed jobs nobody reported on: never handed out again (could exchange twice). */
    public static function expireStaleClaims(int $accountId): void
    {
        self::query()
            ->where('app_account_id', $accountId)
            ->where('status', 'claimed')
            ->where('claimed_at', '<', now()->subMinutes(self::CLAIM_TIMEOUT_MINUTES))
            ->update([
                'status' => 'unconfirmed',
                'message' => 'Helper phone never reported a result',
                'finished_at' => now(),
            ]);
    }
}
