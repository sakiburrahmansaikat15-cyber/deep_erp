<?php

use App\Models\AuditLog;
use App\Models\User;

test('successful login writes an audit log entry', function () {
    $user = User::factory()->create([
        'password' => bcrypt('N3w!Passw0rd2025'),
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'N3w!Passw0rd2025',
    ])->assertRedirect('/dashboard');

    expect(
        AuditLog::query()
            ->where('event', 'auth.login')
            ->where('actor_id', $user->id)
            ->exists()
    )->toBeTrue();
});

