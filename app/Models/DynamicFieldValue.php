<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
class DynamicFieldValue extends Model
{
    protected $fillable=['entity_type','entity_id','field_id','value'];
    protected function casts(): array { return ['value'=>'array']; }
    public function field(): BelongsTo { return $this->belongsTo(DynamicFieldDefinition::class,'field_id'); }
    public function entity(): MorphTo { return $this->morphTo(__FUNCTION__, 'entity_type', 'entity_id'); }
}
