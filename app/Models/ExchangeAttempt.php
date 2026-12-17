<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One *277* dial by a phone; each uses one of that SIM's daily chances. */
class ExchangeAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'app_account_id',
        'device_id',
        'client_attempt_id',
        'usd',
        'slsh',
        'status',
        'source',
        'exchange_job_id',
        'message',
        'attempted_at',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'usd' => 'decimal:2',
            'slsh' => 'decimal:0',
            'attempted_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function appAccount(): BelongsTo
    {
        return $this->belongsTo(AppAccount::class, 'app_account_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(ExchangeJob::class, 'exchange_job_id');
    }
}
