<?php

namespace App\Filament\Auth;

use App\Services\ReferNameActivationService;
use App\Services\ReferNameApplicationService;
use App\Services\ReferNameInvitationService;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;

class ReferNameRegistration extends Register
{
    #[Locked]
    public ?string $invitationToken = null;

    #[Locked]
    public ?string $activationToken = null;

    #[Unexposed]
    public function mount(): void
    {
        $this->invitationToken = request()->query('invitation_token');
        $this->activationToken = request()->query('activation_token');
        parent::mount();
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        if ($this->activationToken !== null) {
            return $schema->components([
                TextInput::make('password')
                    ->label('Create password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->rule(Password::default())
                    ->same('passwordConfirmation'),
                TextInput::make('passwordConfirmation')
                    ->label('Confirm password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->dehydrated(false),
            ]);
        }

        return $schema->components([
            TextInput::make('first_name')->required()->maxLength(100)->autofocus(),
            TextInput::make('middle_name')->maxLength(100),
            TextInput::make('last_name')->required()->maxLength(100),
            TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(table: 'users', column: 'email'),
            TextInput::make('phone')->tel()->maxLength(40),
        ]);
    }

    #[Exposed]
    public function register(): ?RegistrationResponse
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if ($this->isRegisterRateLimited($this->data['email'] ?? '')) {
            return null;
        }

        $data = $this->form->getState();

        if ($this->activationToken !== null) {
            app(ReferNameActivationService::class)->activate(
                $this->activationToken,
                $data['password'],
            );
            Notification::make()
                ->title('Account activated')
                ->body('Your account is active. Sign in using your email and new password.')
                ->success()
                ->send();
            $this->redirect(filament()->getLoginUrl());

            return null;
        }

        if ($this->invitationToken !== null) {
            app(ReferNameInvitationService::class)->accept($this->invitationToken, $data);
        } else {
            app(ReferNameApplicationService::class)->submit($data);
        }

        Notification::make()
            ->title('Application submitted')
            ->body('Your Refer Name application is pending review. No login account is created until approval.')
            ->success()
            ->send();
        $this->redirect(filament()->getLoginUrl());

        return null;
    }

    #[Unexposed]
    public function getTitle(): string
    {
        return $this->activationToken !== null ? 'Activate Refer Name account' : 'Refer Name registration';
    }

    #[Unexposed]
    public function getHeading(): string
    {
        if ($this->activationToken !== null) {
            return 'Set your password';
        }

        return $this->invitationToken !== null ? 'Complete your invitation application' : 'Apply to become a Refer Name';
    }
}
