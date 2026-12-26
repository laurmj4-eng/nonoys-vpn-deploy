<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const STALE_PACK = 'allnetwork-xray-20261223-v1';

    private const NEW_PACK = 'allnetwork-xray-20261226-v4';

    private const PREV_PACK = 'allsim-xray-1-10-20261226-v10';

    private const NOTES = 'PH All Network Noload - Xray (One Shield v8.95 Networks[10]): VLESS WS+TLS d29727uf9911st.cloudfront.net:443, path /hsvzn17j, base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true, abdo HTTP proxy pinned to 163.70.130.39:8080 with Host d29727uf9911st.cloudfront.net:443. Served under the 2026-12-23 v1 pack_version so devices holding the stale cached v1 copy overwrite it on the next update check; the v8.95 composed config is byte-identical to the v8.90 copy (sha256 f0a29ae4...), cv bumped to 2.2 so the refreshed bundle metadata reaches clients. Carrier zero-rating/no-load activation requires device test.';

    private const OLD_NOTES = 'PH All Network Noload - Xray (One Shield v8.90 Networks[10]): VLESS WS+TLS d29727uf9911st.cloudfront.net:443, path /hsvzn17j, base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true, abdo HTTP proxy pinned to 163.70.130.39:8080 with Host d29727uf9911st.cloudfront.net:443. Served under the 2026-12-23 v1 pack_version so devices holding the stale cached v1 copy overwrite it on the next update check; the v8.90 composed config is byte-identical to the v8.89 copy (sha256 f0a29ae4...). Carrier zero-rating/no-load activation requires device test.';

    /**
     * Keep exactly one PH All Network Noload add-on in extra_packs: the app
     * never deletes old extra packs and lists them sorted by pack_version, so
     * cached copies of the 2026-12-23 v1 slot stay selected forever. The v8.95
     * refresh re-publishes its config under the same v1 pack_version (new
     * config_version 2.2 metadata, same xray_sha256 as v8.90) and retires the
     * v4 row from extra_packs so the manifest exposes exactly one add-on.
     */
    public function up(): void
    {
        $prev = ConfigPack::where('pack_version', self::PREV_PACK)->first();
        if (! $prev) {
            return;
        }

        $xrayPath = storage_path('app/seed/nonoy-xray-allnetwork-v895.json');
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
                    'config_version' => '2.2',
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
        $oldPath = storage_path('app/seed/nonoy-xray-allnetwork-v890.json');
        $oldXray = is_file($oldPath) ? (string) file_get_contents($oldPath) : '';

        DB::transaction(function () use ($oldXray) {
            $stale = ConfigPack::where('pack_version', self::STALE_PACK)->first();
            if ($stale && trim($oldXray) !== '') {
                $stale->fill([
                    'config_version' => '2.1',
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
