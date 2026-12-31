<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

class UserVerification extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'otp',
        'purpose',
        'attempts',
        'expired_at',
        'session_id',
        'verified_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expired_at->isPast();
    }

    public function matches(string $otp): bool
    {
        return Hash::check($otp, $this->otp);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereNull('verified_at')
            ->where('expired_at', '>', now());
    }

    protected function casts(): array
    {
        return [
            'expired_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
