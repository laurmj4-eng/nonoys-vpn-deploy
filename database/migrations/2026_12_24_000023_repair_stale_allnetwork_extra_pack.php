<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const STALE_PACK = 'allnetwork-xray-20261223-v1';

    private const NEW_PACK = 'allnetwork-xray-20261224-v2';

    private const PREV_PACK = 'allsim-xray-1-10-20261224-v8';

    private const NOTES = 'PH All Network Noload - Xray (One Shield v8.89 Networks[10]): VLESS WS+TLS d29727uf9911st.cloudfront.net:443, path /hsvzn17j, base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true, abdo HTTP proxy pinned to 163.70.130.39:8080 with Host d29727uf9911st.cloudfront.net:443. Served under the 2026-12-23 v1 pack_version so devices holding the stale cached v1 copy (dead d33x2x6emdifaa CloudFront host) overwrite it on the next update check. Carrier zero-rating/no-load activation requires device test.';

    private const OLD_NOTES = 'PH All Network Noload - Xray (One Shield v8.77 Networks[10]) resolved for Nonoy: VLESS WS+TLS d33x2x6emdifaa.cloudfront.net:443, path /hsvzn17j, UUID 1aa10d40-1829-4a4b-ba90-bf53997d9938, abdo pinned 163.70.130.39:8080.';

    /**
     * The app never deletes old extra packs and lists them sorted by
     * pack_version, so devices that downloaded/selected the 2026-12-23 v1
     * PH All Network Noload pack kept using its dead d33x2x6emdifaa
     * CloudFront config even after v2 was published under a new version.
     * Re-publish the refreshed v8.89 config under the v1 pack_version so the
     * app's extraPackMatches() sha256 check fails and applyRemoteExtraPack()
     * overwrites the stale local copy on the next update check (keeping the
     * user's saved selection). v2 is retired from extra_packs so the manifest
     * exposes exactly one PH All Network Noload add-on.
     */
    public function up(): void
    {
        $prev = ConfigPack::where('pack_version', self::PREV_PACK)->first();
        if (! $prev) {
            return;
        }

        $xrayPath = storage_path('app/seed/nonoy-xray-allnetwork-v889.json');
        $xray = is_file($xrayPath) ? (string) file_get_contents($xrayPath) : '';
        if (trim($xray) === '') {
            return;
        }

        $template = (string) $prev->template;
        $payload = (string) base64_decode((string) $prev->payload_b64);

        DB::transaction(function () use ($prev, $xray, $template, $payload) {
            $stale = ConfigPack::where('pack_version', self::STALE_PACK)->first();
            if ($stale) {
                $stale->fill([
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '2.0',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $prev->template,
                    'payload_b64' => $prev->payload_b64,
                    'token_scheme' => $prev->token_scheme ?: 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xray,
                    'xray_sha256' => hash('sha256', $xray),
                    'notes' => self::NOTES,
                    'is_active' => false,
                    'is_extra' => true,
                    'published_at' => now(),
                ]);
                $stale->save();
            }

            ConfigPack::where('pack_version', self::NEW_PACK)->update(['is_extra' => false]);
        });
    }

    public function down(): void
    {
        $oldPath = storage_path('app/seed/nonoy-xray-allnetwork-noload.json');
        $oldXray = is_file($oldPath) ? (string) file_get_contents($oldPath) : '';

        DB::transaction(function () use ($oldXray) {
            $stale = ConfigPack::where('pack_version', self::STALE_PACK)->first();
            if ($stale && trim($oldXray) !== '') {
                $stale->fill([
                    'config_version' => '1.8',
                    'xray_config' => $oldXray,
                    'xray_sha256' => hash('sha256', $oldXray),
                    'notes' => self::OLD_NOTES,
                    'is_extra' => false,
                ]);
                $stale->save();
            }

            ConfigPack::where('pack_version', self::NEW_PACK)->update(['is_extra' => true]);
        });
    }
};
