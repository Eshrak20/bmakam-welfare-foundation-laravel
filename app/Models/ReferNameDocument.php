<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class ReferNameDocument extends Model
{
    use SoftDeletes;
    protected $table = 'refer_name_documents';
    protected $fillable = ['refer_name_id','uploaded_by','document_type','title','file_path','original_filename','mime_type','size'];
    protected function casts(): array { return ['size'=>'integer']; }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
