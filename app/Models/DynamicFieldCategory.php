<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class DynamicFieldCategory extends Model
{
    protected $fillable=['entity_type','internal_key','name','description','is_active','sort_order'];
    protected function casts(): array { return ['name'=>'array','description'=>'array','is_active'=>'boolean','sort_order'=>'integer']; }
    public function fields(): HasMany { return $this->hasMany(DynamicFieldDefinition::class,'category_id'); }
    public function groups(): HasMany { return $this->hasMany(DynamicFieldGroup::class,'category_id'); }
}
