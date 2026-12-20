<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'subject', 'message', 'status'];

    protected static function booted(): void
    {
        static::addGlobalScope('newest', fn (Builder $query) => $query->latest());
    }
}
