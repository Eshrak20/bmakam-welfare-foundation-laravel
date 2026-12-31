<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AdminLoginOtpNotification;
use App\Services\AdminLoginHistoryService;
use App\Services\AuthService;
use App\Services\GoogleAuthService;
use App\Services\Integration\IntegrationSettingsService;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $googleAuth,
        private readonly AuthService $auth,
        private readonly IntegrationSettingsService $settings,
        private readonly AdminLoginHistoryService $loginHistory,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        try {
            $frontendUrl = $request->string('frontend_url')->toString();

            return redirect()->away($this->googleAuth->authorizationUrl(
                frontendUrl: $frontendUrl !== '' ? $frontendUrl : null,
            ));
        } catch (RuntimeException $exception) {
            report($exception);

            return $this->frontendFailureRedirect();
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        $code = $request->string('code')->toString();
        $state = $request->string('state')->toString();
        $frontendCallbackUrl = $state !== ''
            ? $this->googleAuth->frontendCallbackUrlForState($state)
            : null;

        if ($state !== '' && $this->googleAuth->isAdminState($state)) {
            return $this->completeAdminCallback($request);
        }

        if ($request->filled('error') || $code === '' || $state === '') {
            return $this->frontendFailureRedirect($frontendCallbackUrl);
        }

        try {
            $user = $this->googleAuth->authenticate($code, $state);
            $this->settings->markChecked('google', true);
            $result = $this->auth->loginUser(
                $user,
                authenticationMethod: 'google',
                establishSession: true,
            );

            return redirect()->away($this->frontendSuccessRedirect(
                $frontendCallbackUrl ?? $this->frontendCallbackUrl(),
                $result['data']['token'],
            ));
        } catch (RuntimeException $exception) {
            report($exception);

            return $this->frontendFailureRedirect($frontendCallbackUrl);
        }
    }

    public function adminRedirect(): RedirectResponse|JsonResponse
    {
        try {
            return redirect()->away($this->googleAuth->authorizationUrl(flow: 'admin'));
        } catch (RuntimeException $exception) {
            return redirect()->to(Filament::getPanel('admin')->getLoginUrl())->with('error', $exception->getMessage());
        }
    }

    public function adminCallback(Request $request): RedirectResponse
    {
        return $this->completeAdminCallback($request);
    }

    private function completeAdminCallback(Request $request): RedirectResponse
    {
        $loginUrl = Filament::getPanel('admin')->getLoginUrl();
        $code = $request->string('code')->toString();
        $state = $request->string('state')->toString();

        if ($code === '' || $state === '') {
            return redirect()->to($loginUrl)->with('error', 'Google authentication was cancelled or is missing required data.');
        }

        try {
            $user = $this->googleAuth->authenticate($code, $state);
            $this->settings->markChecked('google', true);
        } catch (RuntimeException $exception) {
            report($exception);

            return redirect()->to($loginUrl)->with('error', $exception->getMessage());
        }

        if (! $user->canAccessPanel(Filament::getPanel('admin'))) {
            Notification::make()
                ->title('Admin access approval required')
                ->body('Your Google account is registered, but an administrator must approve an admin role and permission before you can sign in.')
                ->warning()
                ->send();

            return redirect()->to($loginUrl);
        }

        EmailAuthentication::make()
            ->codeNotification(AdminLoginOtpNotification::class)
            ->sendCode($user);
        session()->put('admin-google.pending-user-id', $user->getKey());

        return redirect()->route('admin.auth.google.verify');
    }

    public function showAdminVerification(): View|RedirectResponse
    {
        if (! session()->has('admin-google.pending-user-id')) {
            return redirect()->to(Filament::getPanel('admin')->getLoginUrl());
        }

        return view('filament.auth.google-verify');
    }

    public function verifyAdmin(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = User::query()->find(session('admin-google.pending-user-id'));

        if (! $user || ! $user->canAccessPanel(Filament::getPanel('admin'))
            || ! EmailAuthentication::make()->verifyCode($request->string('code')->toString(), $user)) {
            return back()->withErrors(['code' => 'The verification code is invalid or expired.']);
        }

        session()->forget('admin-google.pending-user-id');
        Filament::auth()->login($user, remember: true);
        request()->session()->regenerate();
        $this->loginHistory->record($user, 'google');

        return redirect()->intended(Filament::getPanel('admin')->getUrl());
    }

    private function frontendFailureRedirect(?string $frontendCallbackUrl = null): RedirectResponse
    {
        $url = $frontendCallbackUrl ?? $this->frontendCallbackUrl();

        return redirect()->away($url.'?'.http_build_query(['error' => 'google_auth_failed']));
    }

    private function frontendCallbackUrl(?string $error = null): string
    {
        $url = rtrim((string) config('services.frontend.url'), '/').'/auth/google/callback';

        return $error === null
            ? $url
            : $url.'?'.http_build_query(['error' => $error]);
    }

    private function frontendSuccessRedirect(string $frontendCallbackUrl, string $token): string
    {
        return $frontendCallbackUrl.'#'.http_build_query(['token' => $token]);
    }
}
