<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameInterest extends Model
{
    protected $table = 'refer_name_interests';
    protected $fillable = ['refer_name_id','interest_name','description','sort_order'];
    protected function casts(): array { return ['sort_order'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
