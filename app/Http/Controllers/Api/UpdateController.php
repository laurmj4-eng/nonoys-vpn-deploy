<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigPack;
use App\Models\Device;
use App\Models\Release;
use App\Models\Setting;
use App\Services\ManifestSigner;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UpdateController extends Controller
{
    public function ping(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'ok' => true,
            'service' => 'nonoy-update',
            'time' => now()->toIso8601String(),
        ]);
    }

    public function show(Request $request, ManifestSigner $signer): Response
    {
        $vc = (int) $request->query('vc', 0);
        $pack = (string) $request->query('pack', '');

        $latest = Release::where('is_active', true)
            ->orderByDesc('version_code')
            ->first();
        $activePack = ConfigPack::where('is_active', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        $dbApp = $latest ? [
            'version_code' => $latest->version_code,
            'version_name' => $latest->version_name,
            'apk_url' => $this->safeApkUrl($latest->apk_url, $latest->apk_sha256),
            'apk_sha256' => $this->normalizeSha256($latest->apk_sha256),
            'apk_size' => $latest->apk_size,
            'changelog' => $latest->changelog,
            'mandatory' => (bool) $latest->mandatory,
        ] : null;

        // A committed release.json is the publish button: push the web repo and
        // every installed app sees the new version on its next open. On a tie the
        // file wins so a release can be published without an admin Release row.
        $app = $this->pickNewerApp($this->fileApp(), $dbApp);

        // Config payloads are only released to a registered device that still
        // has active access time (unlimited or remaining seconds > 0). Unknown
        // or expired devices still receive the app update metadata, but the
        // pack, extra packs and ALL COUNTRY bundle come back null/empty.
        $deviceId = trim((string) $request->query('device_id', ''));
        $device = $deviceId !== '' ? Device::where('device_id', $deviceId)->first() : null;
        $allowed = $device !== null && $device->accessActive();

        $packData = ($allowed && $activePack) ? $this->packPayload($activePack) : null;

        // Add-on packs ride in the same signed manifest but never replace the
        // active primary pack: inactive is_extra rows become separate
        // selectable configs in the app's config list.
        $extraPacks = $allowed
            ? ConfigPack::where('is_extra', true)
                ->where('is_active', false)
                ->orderBy('id')
                ->get()
                ->map(fn (ConfigPack $pack) => $this->packPayload($pack))
                ->values()
                ->all()
            : [];

        $data = [
            'app' => $app,
            'pack' => $packData,
            'extra_packs' => $extraPacks,
            'oneshield_bundle' => $allowed ? $this->oneShieldBundlePayload($deviceId) : null,
            'update_available' => $app ? $app['version_code'] > $vc : false,
            'pack_update_available' => $allowed && $activePack ? $activePack->pack_version !== $pack : false,
            'profile_url' => Setting::facebookProfileUrl(),
            'add_time_plans' => Setting::addTimePlans(),
            'sim_reminder' => Setting::simReminder(),
        ];

        $canonical = $signer->canonical($data);
        $signature = $signer->sign($data);

        $payload = json_encode([
            'server_time' => now()->toIso8601String(),
            'data' => $data,
            'payload_b64' => base64_encode($canonical),
            'signature' => $signature,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response($payload, 200, ['Content-Type' => 'application/json']);
    }

    /**
     * Device-gated download of the One Shield ALL COUNTRY bundle. The file is
     * no longer publicly served; only a registered device with active access
     * time can fetch it. Replacing storage/app/oneshield-all.json publishes a
     * new bundle without rebuilding the APK; the signed sha256 changes so the
     * app re-downloads it on its next update check.
     */
    public function oneShieldBundle(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $deviceId = trim((string) $request->query('device_id', ''));
        $device = $deviceId !== '' ? Device::where('device_id', $deviceId)->first() : null;
        if ($device === null || ! $device->accessActive()) {
            return response()->json(['ok' => false, 'error' => 'device_not_active'], 403);
        }

        $path = $this->oneShieldBundlePath();
        $raw = $path !== null ? file_get_contents($path) : false;
        if ($raw === false || $raw === '') {
            return response()->json(['ok' => false, 'error' => 'bundle_unavailable'], 404);
        }

        return response($raw, 200, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Signed descriptor for the server-delivered One Shield ALL COUNTRY
     * bundle.
     *
     * @return array<string, mixed>|null
     */
    private function oneShieldBundlePayload(string $deviceId): ?array
    {
        $path = $this->oneShieldBundlePath();
        if ($path === null) {
            return null;
        }
        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['configs']) || ! is_array($decoded['configs'])
            || count($decoded['configs']) === 0) {
            return null;
        }

        return [
            'pack' => (string) ($decoded['pack'] ?? 'oneshield'),
            'generated' => (string) ($decoded['generated'] ?? ''),
            'count' => count($decoded['configs']),
            'sha256' => hash('sha256', $raw),
            'url' => '/api/v1/oneshield-all?device_id='.rawurlencode($deviceId),
        ];
    }

    private function oneShieldBundlePath(): ?string
    {
        $candidates = [
            storage_path('app/oneshield-all.json'),
            storage_path('app/seed/nonoy-xray-oneshield-v886-all.json'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Signed manifest shape for one config pack (primary or add-on).
     *
     * @return array<string, mixed>
     */
    private function packPayload(ConfigPack $pack): array
    {
        return [
            'pack_version' => $pack->pack_version,
            'label' => $pack->label,
            'config_version' => $pack->config_version,
            'country_code' => $pack->country_code,
            'country_name' => $pack->country_name,
            'notes' => $pack->notes,
            'template' => $pack->template,
            'payload_b64' => $pack->payload_b64,
            'token_scheme' => $pack->token_scheme,
            'template_sha256' => $pack->template_sha256,
            'payload_sha256' => $pack->payload_sha256,
            'xray_config' => $pack->xray_config,
            'xray_sha256' => $pack->xray_sha256,
        ];
    }

    /**
     * App manifest committed at the repo root. The app object may be the whole
     * file or nested under "app"; every field is optional except version_code.
     *
     * @return array<string, mixed>|null
     */
    private function fileApp(): ?array
    {
        $path = (string) config('nonoy.release_manifest_path', base_path('release.json'));
        if ($path === '' || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $raw = file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return null;
        }
        if (isset($decoded['app']) && is_array($decoded['app'])) {
            $decoded = $decoded['app'];
        }

        $versionCode = filter_var($decoded['version_code'] ?? null, FILTER_VALIDATE_INT);
        $versionName = $decoded['version_name'] ?? null;
        if ($versionCode === false || $versionCode < 1 || ! is_string($versionName) || trim($versionName) === '') {
            return null;
        }

        $url = $decoded['apk_url'] ?? null;
        $sha = $decoded['apk_sha256'] ?? null;
        $size = filter_var($decoded['apk_size'] ?? 0, FILTER_VALIDATE_INT);

        return [
            'version_code' => $versionCode,
            'version_name' => trim($versionName),
            'apk_url' => $this->safeApkUrl($url, $sha),
            'apk_sha256' => $this->normalizeSha256($sha),
            'apk_size' => $size === false || $size < 0 ? 0 : $size,
            'changelog' => isset($decoded['changelog']) && is_string($decoded['changelog']) ? $decoded['changelog'] : null,
            'mandatory' => ! empty($decoded['mandatory']),
        ];
    }

    /**
     * Only advertise an APK URL when it is HTTPS and paired with a valid
     * SHA-256, so every in-app update can be hash-verified before install.
     */
    private function safeApkUrl(mixed $url, mixed $sha): ?string
    {
        if (! is_string($url) || ! preg_match('#^https://#i', trim($url))) {
            return null;
        }
        if ($this->normalizeSha256($sha) === null) {
            return null;
        }

        return trim($url);
    }

    private function normalizeSha256(mixed $sha): ?string
    {
        return is_string($sha) && preg_match('/^[a-fA-F0-9]{64}$/', $sha) ? strtolower($sha) : null;
    }

    /**
     * Newest app wins; the file wins ties so pushing release.json is enough.
     *
     * @param  array<string, mixed>|null  $fileApp
     * @param  array<string, mixed>|null  $dbApp
     * @return array<string, mixed>|null
     */
    private function pickNewerApp(?array $fileApp, ?array $dbApp): ?array
    {
        if ($fileApp === null) {
            return $dbApp;
        }
        if ($dbApp === null) {
            return $fileApp;
        }

        return $fileApp['version_code'] >= $dbApp['version_code'] ? $fileApp : $dbApp;
    }
}
