<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameLanguage extends Model
{
    protected $table = 'refer_name_languages';
    protected $fillable = ['refer_name_id','language_name','proficiency_level','sort_order'];
    protected function casts(): array { return ['sort_order'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
