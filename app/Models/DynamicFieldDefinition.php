<?php
namespace App\Models;
use App\Enums\DynamicFieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class DynamicFieldDefinition extends Model
{
    protected $fillable=['entity_type','category_id','group_id','internal_key','labels','descriptions','placeholders','help_text','field_type','is_required','is_active','default_value','validation_rules','min_value','max_value','conditional_rules','permissions','public_api_visible','public_api_approved','sort_order'];
    protected function casts(): array { return ['field_type'=>DynamicFieldType::class,'labels'=>'array','descriptions'=>'array','placeholders'=>'array','help_text'=>'array','is_required'=>'boolean','is_active'=>'boolean','default_value'=>'array','validation_rules'=>'array','conditional_rules'=>'array','permissions'=>'array','public_api_visible'=>'boolean','public_api_approved'=>'boolean','min_value'=>'decimal:4','max_value'=>'decimal:4','sort_order'=>'integer']; }
    public function category(): BelongsTo { return $this->belongsTo(DynamicFieldCategory::class,'category_id'); }
    public function group(): BelongsTo { return $this->belongsTo(DynamicFieldGroup::class,'group_id'); }
    public function options(): HasMany { return $this->hasMany(DynamicFieldOption::class,'field_id')->orderBy('sort_order'); }
    public function values(): HasMany { return $this->hasMany(DynamicFieldValue::class,'field_id'); }
    public function versions(): HasMany { return $this->hasMany(DynamicFieldDefinitionVersion::class,'field_id')->latest('changed_at'); }
}
