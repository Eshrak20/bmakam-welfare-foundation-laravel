<?php

namespace App\Models;

use App\Enums\ReferNameApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferNameApplicationReview extends Model
{
    protected $fillable = [
        'application_id', 'reviewed_by', 'from_status', 'to_status', 'reason', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => ReferNameApplicationStatus::class,
            'to_status' => ReferNameApplicationStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(ReferNameApplication::class, 'application_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
