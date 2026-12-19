<?php

return [
    'min_supported_app_version' => env('HOMEBREW_MIN_APP_VERSION', '2.5.1'),
    'community_min_app_version' => env('HOMEBREW_COMMUNITY_MIN_APP_VERSION', env('HOMEBREW_MIN_APP_VERSION', '2.5.1')),
    'first_device_trial_bytes' => (int) env('HOMEBREW_FIRST_DEVICE_TRIAL_BYTES', 50 * 1024 * 1024 * 1024),
    'first_device_trial_days' => (int) env('HOMEBREW_FIRST_DEVICE_TRIAL_DAYS', 3),
    // console_state user binding strategy:
    // - enforce: ignore user_id from payload and use approved device binding
    // - shadow: keep legacy payload user_id behavior while logging divergence
    'console_state_user_binding_mode' => env('HOMEBREW_CONSOLE_STATE_USER_BINDING_MODE', 'enforce'),
    'github_repo' => env('HOMEBREW_GITHUB_REPO', 'arthur-moebios/NPShopHomebrew'),
    'github_asset_name' => env('HOMEBREW_GITHUB_ASSET_NAME', 'NPShopSwitch.nro'),
    'tinfoil_public_key_path' => env('HOMEBREW_TINFOIL_PUBLIC_KEY_PATH', 'public/public.key'),
    'tinfoil_use_zlib' => env('HOMEBREW_TINFOIL_USE_ZLIB', false),
    'b2_tiny_range_proxy_max_bytes' => (int) env('HOMEBREW_B2_TINY_RANGE_PROXY_MAX_BYTES', 256 * 1024),
];
