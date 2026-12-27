<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FooterContent extends Model
{
    protected $fillable = [
        'long_description_en',
        'long_description_bn',
        'long_description_ar',

        'highlighted_description_en',
        'highlighted_description_bn',
        'highlighted_description_ar',
    ];

    protected static function booted(): void
    {
        static::creating(function (FooterContent $footerContent): void {
            if (static::query()->exists()) {
                throw new \LogicException('Only one footer content record may exist.');
            }
        });
    }
}