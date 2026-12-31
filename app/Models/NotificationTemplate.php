<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotificationTemplate extends Model
{
    protected $fillable=['event_key','subject','content','is_active'];
    protected function casts(): array { return ['subject'=>'array','content'=>'array','is_active'=>'boolean']; }
}
