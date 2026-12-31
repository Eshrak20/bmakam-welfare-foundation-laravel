<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameEducation extends Model
{
    protected $table = 'refer_name_educations';
    protected $fillable = ['refer_name_id','institution_name','degree','field_of_study','passing_year','description','sort_order'];
    protected function casts(): array { return ['passing_year'=>'integer','sort_order'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
