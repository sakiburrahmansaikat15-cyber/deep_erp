<?php

use App\Models\TwoFactorAuthentication;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

test('dashboard requires 2fa challenge when enabled', function () {
    $user = User::factory()->create();

    TwoFactorAuthentication::create([
        'user_id' => $user->id,
        'totp_secret' => 'JBSWY3DPEHPK3PXP',
        'recovery_codes' => [],
        'enabled_at' => now(),
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('two-factor.challenge.create'));
});

test('user can satisfy the 2fa challenge with a valid totp code', function () {
    $user = User::factory()->create();
    $secret = 'JBSWY3DPEHPK3PXP';

    TwoFactorAuthentication::create([
        'user_id' => $user->id,
        'totp_secret' => $secret,
        'recovery_codes' => [],
        'enabled_at' => now(),
    ]);

    $code = (new Google2FA())->getCurrentOtp($secret);

    $this->actingAs($user)
        ->post('/two-factor-challenge', ['code' => $code])
        ->assertSessionHas('2fa_passed', true)
        ->assertRedirect('/dashboard');

    $this->actingAs($user)
        ->withSession(['2fa_passed' => true])
        ->get('/dashboard')
        ->assertOk();
});

test('invalid totp code is rejected', function () {
    $user = User::factory()->create();

    TwoFactorAuthentication::create([
        'user_id' => $user->id,
        'totp_secret' => 'JBSWY3DPEHPK3PXP',
        'recovery_codes' => [],
        'enabled_at' => now(),
    ]);

    $this->actingAs($user)
        ->post('/two-factor-challenge', ['code' => '000000'])
        ->assertSessionHasErrors('code');
});

