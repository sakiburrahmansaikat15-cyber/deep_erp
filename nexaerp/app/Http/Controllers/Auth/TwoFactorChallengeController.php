<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): Response
    {
        $twoFactor = $request->user()?->twoFactorAuthentication;

        if (! $twoFactor || ! $twoFactor->enabled_at) {
            return Inertia::render('Auth/TwoFactorChallenge', [
                'enabled' => false,
            ]);
        }

        return Inertia::render('Auth/TwoFactorChallenge', [
            'enabled' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:10'],
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $twoFactor = $user->twoFactorAuthentication;

        if (! $twoFactor || ! $twoFactor->enabled_at || ! $twoFactor->totp_secret) {
            throw ValidationException::withMessages([
                'code' => 'Two-factor authentication is not enabled for this account.',
            ]);
        }

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey($twoFactor->totp_secret, $request->string('code')->toString());

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'Invalid authentication code.',
            ]);
        }

        $request->session()->put('2fa_passed', true);

        $twoFactor->forceFill(['last_used_at' => now()])->saveQuietly();

        return redirect()->intended(route('dashboard'));
    }
}
