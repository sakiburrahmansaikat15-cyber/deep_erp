<?php

namespace App\Listeners\Audit;

use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Registered;

class LogUserRegistered
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function handle(Registered $event): void
    {
        $this->audit->log('auth.registered', $event->user, $event->user);
    }
}

