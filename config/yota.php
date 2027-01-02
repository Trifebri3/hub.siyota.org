<?php

return [
    'keycloak' => [
        'base_url' => rtrim((string) env('KEYCLOAK_BASE_URL', 'https://id.siyota.or.id'), '/'),
        'realm' => env('KEYCLOAK_REALM', 'yota'),
        'client_id' => env('KEYCLOAK_CLIENT_ID', 'yota-hub'),
        'client_secret' => env('KEYCLOAK_CLIENT_SECRET', ''),
        'redirect_uri' => env('KEYCLOAK_REDIRECT_URI', 'http://localhost:8002/auth/callback'),
        'idp_hint' => env('KEYCLOAK_IDP_HINT', 'google'),
    ],
    'core_api_url' => rtrim((string) env('YOTA_CORE_API_URL', 'http://localhost:8001/api/v1'), '/'),
    'apps' => [
        'public' => env('YOTA_PUBLIC_URL', 'https://siyota.or.id'),
        'hub' => env('APP_URL', 'https://hub.siyota.or.id'),
        'edu' => env('YOTA_EDU_URL', 'https://edu.siyota.or.id'),
        'os' => env('YOTA_OS_URL', 'https://os.siyota.or.id'),
        'ruma' => env('YOTA_RUMA_URL', 'https://ruma.siyota.or.id'),
        'biotag' => rtrim((string) env('YOTA_BIOTAG_URL', 'https://biotag.siyota.or.id'), '/'),
    ],
];
