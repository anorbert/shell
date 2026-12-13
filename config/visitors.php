<?php

return [
    // Only enable after Apache/Laravel trust the actual Cloudflare proxy chain.
    'trust_cloudflare_headers' => (bool) env('VISITOR_TRUST_CLOUDFLARE_HEADERS', false),
    'trusted_proxy_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('VISITOR_TRUSTED_PROXY_IPS', ''))))),
    'event_retention_days' => (int) env('VISITOR_EVENT_RETENTION_DAYS', 90),
    'profile_retention_days' => (int) env('VISITOR_PROFILE_RETENTION_DAYS', 395),
];
