<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PatientReferNameAssignment extends Model
{
    protected $table = 'patient_refer_name_assignments';
    protected $fillable = ['patient_id','refer_name_id','assigned_by','revoked_by','assigned_at','revoked_at','assignment_reason','revocation_reason'];
    protected function casts(): array { return ['assigned_at'=>'datetime','revoked_at'=>'datetime']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
    public function isActive(): bool { return $this->revoked_at === null; }
}
