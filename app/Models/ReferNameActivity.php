<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameActivity extends Model
{
    protected $table = 'refer_name_activities';
    protected $fillable = ['refer_name_id','title','description','sort_order'];
    protected function casts(): array { return ['sort_order'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
