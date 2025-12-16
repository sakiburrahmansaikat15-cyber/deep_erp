<?php

namespace App\Listeners\Audit;

use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Login;

class LogUserLogin
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function handle(Login $event): void
    {
        $this->audit->log('auth.login', $event->user, $event->user, [
            'guard' => $event->guard,
            'remember' => (bool) $event->remember,
        ]);
    }
}

