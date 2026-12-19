<?php

return [
    'versions_url' => env(
        'SWITCH_CHEATS_VERSIONS_URL',
        'https://raw.githubusercontent.com/HamletDuFromage/switch-cheats-db/master/versions.json'
    ),
    'cheats_base_url' => env(
        'SWITCH_CHEATS_CHEATS_BASE_URL',
        'https://raw.githubusercontent.com/HamletDuFromage/switch-cheats-db/master/cheats'
    ),
    'title_limit' => (int) env('SWITCH_CHEATS_TITLE_LIMIT', 20),
    'per_title_limit' => (int) env('SWITCH_CHEATS_PER_TITLE_LIMIT', 0),
    'http_timeout' => (int) env('SWITCH_CHEATS_HTTP_TIMEOUT', 30),
    'cache_minutes' => (int) env('SWITCH_CHEATS_CACHE_MINUTES', 30),
    'local_contents_path' => env(
        'SWITCH_CHEATS_LOCAL_CONTENTS_PATH',
        storage_path('app/switch-cheats/contents')
    ),
    'ultrahand_local_path' => env(
        'SWITCH_CHEATS_ULTRAHAND_LOCAL_PATH',
        storage_path('app/switch-cheats/ultrahand')
    ),
    'ultrahand_b2_prefix' => trim((string) env('SWITCH_CHEATS_ULTRAHAND_B2_PREFIX', 'switch-cheats/ultrahand'), '/'),
    'contents_b2_prefix' => trim((string) env('SWITCH_CHEATS_CONTENTS_B2_PREFIX', 'switch-cheats/contents'), '/'),
    'persist_local_cache' => filter_var(env('SWITCH_CHEATS_PERSIST_LOCAL_CACHE', false), FILTER_VALIDATE_BOOL),
    'prefer_ultrahand' => filter_var(env('SWITCH_CHEATS_PREFER_ULTRAHAND', true), FILTER_VALIDATE_BOOL),
    'seed_zip_url' => env(
        'SWITCH_CHEATS_SEED_ZIP_URL',
        'https://github.com/HamletDuFromage/switch-cheats-db/releases/download/2025-05-25/contents_complete.zip'
    ),
    'fallback_zip_urls' => [
        env('SWITCH_CHEATS_FALLBACK_ZIP_URL_1', 'https://github.com/tomvita/NXCheatCode/releases/latest/download/titles.zip'),
    ],
    'gbatemp' => [
        'base_url' => env(
            'SWITCH_CHEATS_GBATEMP_BASE_URL',
            'https://raw.githubusercontent.com/HamletDuFromage/switch-cheats-db/master/cheats_gbatemp'
        ),
    ],
    'cheatslips' => [
        'base_url' => env('SWITCH_CHEATS_CHEATSLIPS_BASE_URL', 'https://www.cheatslips.com/api/v1/cheats'),
        'token_url' => env('SWITCH_CHEATS_CHEATSLIPS_TOKEN_URL', 'https://www.cheatslips.com/api/v1/token'),
        'api_token' => env('SWITCH_CHEATS_CHEATSLIPS_API_TOKEN'),
        'email' => env('SWITCH_CHEATS_CHEATSLIPS_EMAIL'),
        'password' => env('SWITCH_CHEATS_CHEATSLIPS_PASSWORD'),
        'sample_title_id' => env('SWITCH_CHEATS_CHEATSLIPS_SAMPLE_TITLE_ID', '0100000000010000'),
        'sample_build_id' => env('SWITCH_CHEATS_CHEATSLIPS_SAMPLE_BUILD_ID', '3CA12DFAAF9C82DA'),
    ],
    'nxcheat' => [
        'repo' => env('SWITCH_CHEATS_NXCHEAT_REPO', 'tomvita/NXCheatCode'),
    ],
    'seed_title_count' => (int) env('SWITCH_CHEATS_SEED_TITLE_COUNT', 10),
    'seed_cheats_per_title' => (int) env('SWITCH_CHEATS_SEED_CHEATS_PER_TITLE', 4),
    'seed_release_tag' => env('SWITCH_CHEATS_SEED_RELEASE_TAG', '2025-05-25'),
    'zip_timeout' => (int) env('SWITCH_CHEATS_ZIP_TIMEOUT', 60),
];
