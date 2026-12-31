<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class DynamicFieldGroup extends Model
{
    protected $fillable=['entity_type','category_id','internal_key','label','description','repeatable','is_active','conditional_rules','sort_order'];
    protected function casts(): array { return ['label'=>'array','description'=>'array','repeatable'=>'boolean','is_active'=>'boolean','conditional_rules'=>'array','sort_order'=>'integer']; }
    public function category(): BelongsTo { return $this->belongsTo(DynamicFieldCategory::class,'category_id'); }
    public function fields(): BelongsToMany { return $this->belongsToMany(DynamicFieldDefinition::class,'dynamic_field_group_fields','group_id','field_id')->withPivot('sort_order')->withTimestamps()->orderByPivot('sort_order'); }
}
