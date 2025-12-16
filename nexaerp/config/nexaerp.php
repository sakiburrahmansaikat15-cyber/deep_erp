<?php

return [
    'rbac' => [
        // Users with this role bypass all permission checks.
        'super_admin_role' => env('NEXAERP_SUPER_ADMIN_ROLE', 'super-admin'),
    ],
    'security' => [
        // Comma-separated list of CIDRs/IPs allowed to access the app.
        // When empty, IP allowlisting is disabled.
        'ip_allowlist' => array_filter(array_map('trim', explode(',', (string) env('NEXAERP_IP_ALLOWLIST', '')))),
    ],
];

