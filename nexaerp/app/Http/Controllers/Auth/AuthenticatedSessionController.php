<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Jenssegers\Agent\Agent;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->forget('2fa_passed');

        // Enrich the *new* session id after regeneration.
        $sessionId = $request->session()->getId();
        if ($sessionId) {
            $agent = new Agent();
            $agent->setUserAgent($request->userAgent() ?? '');

            $deviceType = 'unknown';
            if ($agent->isTablet()) {
                $deviceType = 'tablet';
            } elseif ($agent->isMobile()) {
                $deviceType = 'mobile';
            } elseif ($agent->isDesktop()) {
                $deviceType = 'desktop';
            }

            DB::table('sessions')
                ->where('id', $sessionId)
                ->update([
                    'user_id' => $request->user()?->getAuthIdentifier(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'device_name' => $agent->device() ?: null,
                    'device_type' => $deviceType,
                    'platform' => $agent->platform() ?: null,
                    'browser' => $agent->browser() ?: null,
                    'updated_at' => now(),
                ]);
        }

        if ($request->user()?->twoFactorAuthentication?->enabled_at) {
            $request->session()->put('2fa_passed', false);
            return redirect()->route('two-factor.challenge.create');
        }

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->forget('2fa_passed');
        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
