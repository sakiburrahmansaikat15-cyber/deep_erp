<?php

namespace App\Listeners\Audit;

use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function handle(Failed $event): void
    {
        // Never log secrets. Only minimal, security-relevant metadata.
        $this->audit->log('auth.failed', $event->user, $event->user, [
            'guard' => $event->guard,
            'email' => $event->credentials['email'] ?? null,
        ]);
    }
}

