<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
class DynamicFieldGroupValue extends Model
{
    protected $fillable=['entity_type','entity_id','group_id','item_index','values'];
    protected function casts(): array { return ['values'=>'array','item_index'=>'integer']; }
    public function group(): BelongsTo { return $this->belongsTo(DynamicFieldGroup::class,'group_id'); }
    public function entity(): MorphTo { return $this->morphTo(__FUNCTION__, 'entity_type', 'entity_id'); }
}
