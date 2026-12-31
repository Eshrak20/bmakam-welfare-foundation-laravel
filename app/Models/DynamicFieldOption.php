<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DynamicFieldOption extends Model
{
    protected $fillable=['field_id','internal_value','labels','sort_order'];
    protected function casts(): array { return ['labels'=>'array','sort_order'=>'integer']; }
    public function field(): BelongsTo { return $this->belongsTo(DynamicFieldDefinition::class,'field_id'); }
}
