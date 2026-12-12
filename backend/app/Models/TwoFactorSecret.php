<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TwoFactorSecret extends Model
{
    protected $fillable = [
        'user_id',
        'encrypted_secret',
        'recovery_codes',
        'enabled',
        'enabled_at',
    ];

    protected $casts = [
        'recovery_codes' => 'array',
        'enabled' => 'boolean',
        'enabled_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
