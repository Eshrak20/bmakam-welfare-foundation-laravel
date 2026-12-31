<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use App\Rules\AdminCaptcha;
use App\Services\AdminLoginHistoryService;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public string $captchaQuestion = '';

    public function mount(): void
    {
        $this->refreshCaptcha();

        parent::mount();
    }

    public function form(Schema $schema): Schema
    {
        return parent::form($schema)->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            TextInput::make('captcha')
                ->label($this->captchaQuestion)
                ->required()
                ->numeric()
                ->inputMode('numeric')
                ->rule(new AdminCaptcha),
            $this->getRememberFormComponent(),
        ])->statePath('data');
    }

    public function authenticate(): ?LoginResponse
    {
        $response = parent::authenticate();
        $user = Filament::auth()->user();

        if ($response !== null && $user instanceof User) {
            app(AdminLoginHistoryService::class)->record($user, 'password');
        }

        return $response;
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('google')
                ->label('Continue with Google')
                ->url(route('admin.auth.google.redirect'))
                ->outlined(),
            $this->getAuthenticateFormAction(),
        ];
    }

    public function getSubheading(): string|HtmlString|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getSubheading();
        }

        return new HtmlString(
            'Sign in with your approved account, or <a class="fi-link" href="'.e(route('admin.auth.google.redirect')).'">continue with Google</a>.'
        );
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        if (! $user instanceof User) {
            return parent::isUserAllowedToAccessPanel($user);
        }

        if (! (bool) $user->is_active) {
            $this->throwPanelAccessValidationException('Your account is awaiting administrator approval. Please contact an administrator.');
        }

        if ($user->email_verified_at === null) {
            $this->throwPanelAccessValidationException('Your email address is not verified. Please verify your email before accessing the admin panel.');
        }

        if (! $user->hasRole(config('rbac.super_admin_role')) && ! $user->can('admin.access')) {
            $this->throwPanelAccessValidationException('You do not have permission to access the admin panel.');
        }

        return $user->canAccessPanel(Filament::getCurrentOrDefaultPanel());
    }

    private function refreshCaptcha(): void
    {
        $first = random_int(1, 20);
        $second = random_int(1, 20);

        $this->captchaQuestion = "What is {$first} + {$second}?";
        session()->put('admin-login.captcha.answer', $first + $second);
    }

    private function throwPanelAccessValidationException(string $message): never
    {
        throw ValidationException::withMessages([
            'data.email' => $message,
        ]);
    }
}
