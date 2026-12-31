<?php

namespace App\Models;

use App\Enums\ReferNameAccountStatus as StatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferNameAccountStatus extends Model
{
    protected $table = 'refer_name_account_statuses';

    protected $fillable = [
        'refer_name_id', 'changed_by', 'previous_status', 'new_status', 'reason', 'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_status' => StatusEnum::class,
            'new_status' => StatusEnum::class,
            'changed_at' => 'datetime',
        ];
    }

    public function referName(): BelongsTo
    {
        return $this->belongsTo(ReferName::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
