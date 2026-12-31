<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameExperience extends Model
{
    protected $table = 'refer_name_experiences';
    protected $fillable = ['refer_name_id','organization_name','designation','employment_type','start_date','end_date','currently_working','description','sort_order'];
    protected function casts(): array { return ['start_date'=>'date','end_date'=>'date','currently_working'=>'boolean','sort_order'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
