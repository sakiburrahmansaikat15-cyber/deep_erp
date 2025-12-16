<?php

namespace App\Listeners\Sessions;

use Illuminate\Auth\Events\Login;

class UpdateSessionDeviceInfo
{
    public function handle(Login $event): void
    {
        // Persist last login timestamp (quietly to avoid noisy audit loops)
        if ($event->user instanceof \App\Models\User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
    }
}

