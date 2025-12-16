<?php

namespace App\Http\Controllers;

use App\Models\TwoFactorAuthentication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Str;

class TwoFactorSettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $twoFactor = $request->user()?->twoFactorAuthentication;

        return Inertia::render('TwoFactor/Edit', [
            'enabled' => (bool) ($twoFactor && $twoFactor->enabled_at),
            'pending' => (bool) ($twoFactor && ! $twoFactor->enabled_at && $twoFactor->totp_secret),
            'qrSvg' => session()->get('two_factor.qr_svg'),
            'recoveryCodes' => session()->get('two_factor.recovery_codes'),
        ]);
    }

    /**
     * Start (or restart) 2FA setup: generate secret + recovery codes and show QR.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $google2fa = new Google2FA();
        $secret = $google2fa->generateSecretKey();

        $recoveryCodes = collect(range(1, 8))
            ->map(fn () => Str::upper(Str::random(10)).'-'.Str::upper(Str::random(10)))
            ->all();

        TwoFactorAuthentication::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'totp_secret' => $secret,
                'recovery_codes' => $recoveryCodes,
                'enabled_at' => null,
                'last_used_at' => null,
            ],
        );

        $appName = config('app.name', 'NexaERP');
        $qrSvg = $google2fa->getQRCodeInline($appName, $user->email, $secret);

        return back()->with('two_factor.qr_svg', $qrSvg)
            ->with('two_factor.recovery_codes', $recoveryCodes);
    }

    /**
     * Confirm 2FA by validating a TOTP code.
     */
    public function confirm(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:10'],
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $twoFactor = $user->twoFactorAuthentication;

        if (! $twoFactor || ! $twoFactor->totp_secret) {
            throw ValidationException::withMessages([
                'code' => 'Start setup first.',
            ]);
        }

        $google2fa = new Google2FA();
        $valid = $google2fa->verifyKey($twoFactor->totp_secret, $request->string('code')->toString());

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'Invalid authentication code.',
            ]);
        }

        $twoFactor->forceFill(['enabled_at' => now()])->save();
        $request->session()->put('2fa_passed', true);

        return redirect()->route('two-factor.edit')->with('status', 'Two-factor authentication enabled.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $twoFactor = $user->twoFactorAuthentication;
        if ($twoFactor) {
            $twoFactor->delete();
        }

        $request->session()->forget('2fa_passed');

        return redirect()->route('two-factor.edit')->with('status', 'Two-factor authentication disabled.');
    }
}
