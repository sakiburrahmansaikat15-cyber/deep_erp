<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    public function __construct(private readonly Request $request)
    {
    }

    /**
     * @param  array<string,mixed>  $metadata
     */
    public function log(
        string $event,
        ?Authenticatable $actor = null,
        ?object $auditable = null,
        array $metadata = [],
    ): AuditLog {
        $requestId = $this->request->headers->get('X-Request-Id')
            ?? $this->request->headers->get('X-Correlation-Id')
            ?? (string) Str::uuid();

        /** @var \App\Models\User|null $user */
        $user = $actor instanceof \App\Models\User ? $actor : null;

        return AuditLog::create([
            'company_id' => $user?->company_id,
            'branch_id' => $user?->branch_id,
            'department_id' => $user?->department_id,
            'actor_id' => $user?->id,
            'actor_type' => $user ? $user::class : ($actor ? $actor::class : null),
            'event' => $event,
            'auditable_id' => $auditable?->id ?? null,
            'auditable_type' => $auditable ? $auditable::class : null,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent(),
            'request_id' => $requestId,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }
}

