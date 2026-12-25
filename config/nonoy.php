<?php

$privateB64 = env('NONOY_PRIVATE_KEY_B64');
$privateFromEnv = is_string($privateB64) && $privateB64 !== ''
    ? base64_decode($privateB64, true)
    : false;
$privatePath = storage_path('app/keys/manifest_private.pem');
$publicPath = storage_path('app/keys/manifest_public.pem');

return [
    // Single admin key (key-only login). Set ADMIN_KEY in .env / Vercel env.
    'admin_key' => (string) env('ADMIN_KEY', ''),

    // Session lease granted on a connected heartbeat; admin can extend it.
    'session_ttl_minutes' => (int) env('NONOY_SESSION_TTL_MINUTES', 720),

    // Days granted on first registration. Every new installation gets 1 free
    // day of access time (the countdown only runs while the VPN is connected);
    // set 0 to block new devices until the admin grants time. This env value is
    // the fallback only: the admin Settings page (settings table) overrides it.
    'default_access_days' => (int) env('NONOY_DEFAULT_ACCESS_DAYS', 1),
    'geoip_enabled' => (bool) env('NONOY_GEOIP_ENABLED', true),

    // Static app manifest merged into /api/v1/update. Commit + push this file
    // with a new APK and installed clients see the release without touching
    // the admin Release table.
    'release_manifest_path' => (string) env('NONOY_RELEASE_MANIFEST', base_path('release.json')),

    // ECDSA P-256 manifest signing keys (PEM strings).
    'manifest_private_key' => $privateFromEnv !== false
        ? $privateFromEnv
        : (is_file($privatePath) ? (string) file_get_contents($privatePath) : ''),
    'manifest_public_key' => is_file($publicPath)
        ? (string) file_get_contents($publicPath)
        : '',
];
