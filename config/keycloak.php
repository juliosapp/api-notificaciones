<?php

return [
    'base_url' => env('KEYCLOAK_BASE_URL', 'http://localhost:8080'),
    'realm' => env('KEYCLOAK_REALM', 'master'),
    'client_id' => env('KEYCLOAK_CLIENT_ID', ''),
    'client_secret' => env('KEYCLOAK_CLIENT_SECRET', ''),
    'algorithms' => ['RS256'],
    'jwks_cache_ttl' => env('KEYCLOAK_JWKS_CACHE_TTL', 86400),
    'required_role' => env('KEYCLOAK_REQUIRED_ROLE', 'notificaciones-api-client'),
];
