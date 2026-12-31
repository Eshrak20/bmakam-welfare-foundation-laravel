<?php

namespace App\Models;

use App\Enums\ReferNameAccountStatus;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasEmailAuthentication
{
    use CanResetPassword, HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
        'is_active',
        'email_authentication_enabled',
        'medical_records_access',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_authentication_enabled' => 'boolean',
            'medical_records_access' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'admin' || ! $this->is_active) {
            return false;
        }

        if ($this->hasRole(config('rbac.super_admin_role')) || $this->can('admin.access')) {
            return true;
        }

        return $this->referName?->account_status === ReferNameAccountStatus::Active;
    }

    public function hasEmailAuthentication(): bool
    {
        return (bool) $this->email_authentication_enabled;
    }

    public function toggleEmailAuthentication(bool $condition): void
    {
        $this->forceFill(['email_authentication_enabled' => $condition])->save();
    }

    public function referName(): HasOne
    {
        return $this->hasOne(ReferName::class);
    }
}
