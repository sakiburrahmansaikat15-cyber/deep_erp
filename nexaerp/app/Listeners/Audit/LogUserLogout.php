<?php

namespace App\Listeners\Audit;

use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Logout;

class LogUserLogout
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function handle(Logout $event): void
    {
        $this->audit->log('auth.logout', $event->user, $event->user, [
            'guard' => $event->guard,
        ]);
    }
}

