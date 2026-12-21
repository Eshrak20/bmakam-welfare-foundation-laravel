<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Donation extends Model
{
    protected $fillable = ['donor_name', 'email', 'phone', 'amount', 'category', 'payment_method', 'transaction_id', 'message', 'status'];

    protected function casts(): array { return ['amount' => 'decimal:2']; }

    protected static function booted(): void
    {
        static::addGlobalScope('newest', fn (Builder $query) => $query->latest());
    }
}
