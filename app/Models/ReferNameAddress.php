<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReferNameAddress extends Model
{
    protected $fillable = ['refer_name_id','type','house','building','floor','flat','village','post_office','police_station','district','area','postal_code','custom_fields'];
    protected function casts(): array { return ['custom_fields' => 'array']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
}
