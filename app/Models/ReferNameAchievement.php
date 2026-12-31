<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameAchievement extends Model
{
    protected $table = 'refer_name_achievements';
    protected $fillable = ['refer_name_id','title','description','award_date','issuing_organization','certificate_path','sort_order'];
    protected function casts(): array { return ['award_date'=>'date','sort_order'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
