<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DynamicFieldDefinitionVersion extends Model
{
    protected $fillable=['field_id','changed_by','previous_configuration','new_configuration','reason','changed_at'];
    protected function casts(): array { return ['previous_configuration'=>'array','new_configuration'=>'array','changed_at'=>'datetime']; }
    public function field(): BelongsTo { return $this->belongsTo(DynamicFieldDefinition::class,'field_id'); }
    public function changedBy(): BelongsTo { return $this->belongsTo(User::class,'changed_by'); }
}
