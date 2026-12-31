<?php

namespace App\Http\Middleware;

use App\Models\LoginHistory;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminSessionIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $hasActiveLogin = LoginHistory::query()
            ->where('user_id', $user->getKey())
            ->where('session_id', $request->session()->getId())
            ->whereNull('logout_at')
            ->exists();

        if (! $user->is_active || ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel()) || ! $hasActiveLogin) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(Filament::getLoginUrl());
        }

        return $next($request);
    }
}
