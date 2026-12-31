<?php
namespace App\Models;
use App\Enums\ReferralSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PatientReferral extends Model
{
    protected $table = 'patient_referrals';
    protected $fillable = ['patient_id','referral_source','refer_name_id','referrer_name','referrer_email','referrer_phone','social_media_id','social_media_platform_snapshot','referral_date','details','created_by'];
    protected function casts(): array { return ['referral_source'=>ReferralSource::class,'referral_date'=>'date']; }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function referName(): BelongsTo { return $this->belongsTo(ReferName::class); }
    public function socialMedia(): BelongsTo { return $this->belongsTo(SocialMedia::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
