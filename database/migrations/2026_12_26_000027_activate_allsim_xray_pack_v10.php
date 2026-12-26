<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261226-v10';

    private const PREV_PACK = 'allsim-xray-1-10-20261225-v9';

    private const NOTES = 'Config 1.11 version — One Shield v8.95 refresh: All Sim 1-10 composed bundle is byte-identical to v8.90 (effective CloudFront host d29727uf9911st.cloudfront.net:443, VLESS base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true (the fork libgojni derives the hourly UUID; raw probe accepts h-1..h+1), ws path /hsvzn17j, abdo HTTP chain carrying Host d29727uf9911st.cloudfront.net:443 with per-network Facebook edge IPs pinned, roundRobin balancer over 10 VLESS pairs, DoH 1.1.1.1 + 8.8.8.8, DNS direct, UDP/443 block; xray_sha256 4b54f7d5...). The v8.95 pack (35 Servers, 724 Networks) adds GOOGLE CLOUD Server 2 (gcp1-277051097001.europe-west1.run.app), V2ray DNS Server 5 (us.strongteam.co) and XRAY CFR Server 1-6 across d33x2x6emdifaa / d1bretdsqzb5vn / d29727uf9911st, moves the GOOGLE CLOUD pool to gcpapp-277051097001.europe-west1.run.app and refreshes the 118-config One Shield bundle (45 changed, 4 new, 2 retired). Carrier zero-rating/no-load activation requires device test.';

    /**
     * Production data migration for existing deployments: publish Config 1.11
     * (allsim-xray-1-10-20261226-v10) built from the fresh One Shield v8.95
     * pack so installed apps hot-apply the refreshed pack version on their
     * next update check, no APK rebuild required.
     *
     * Fresh installs have no v9 row here, so this is a no-op and the
     * DatabaseSeeder creates the pack directly.
     */
    public function up(): void
    {
        $prev = ConfigPack::where('pack_version', self::PREV_PACK)->first();
        if (! $prev) {
            return;
        }

        $template = (string) $prev->template;
        $payloadB64 = (string) $prev->payload_b64;
        $payload = base64_decode($payloadB64);
        $xrayPath = storage_path('app/seed/nonoy-xray-allsim-v895.json');
        $xray = is_file($xrayPath) ? (string) file_get_contents($xrayPath) : '';
        if (trim($xray) === '') {
            return;
        }

        DB::transaction(function () use ($prev, $template, $payloadB64, $payload, $xray) {
            ConfigPack::query()->update(['is_active' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.11',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => $payloadB64,
                    'token_scheme' => $prev->token_scheme ?: 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', (string) $payload),
                    'xray_config' => $xray,
                    'xray_sha256' => hash('sha256', $xray),
                    'notes' => self::NOTES,
                    'is_active' => true,
                    'published_at' => now(),
                ]
            );
        });
    }

    public function down(): void
    {
        ConfigPack::where('pack_version', self::NEW_PACK)->update(['is_active' => false]);
        $prev = ConfigPack::where('pack_version', self::PREV_PACK)->first();
        if ($prev) {
            ConfigPack::query()->update(['is_active' => false]);
            $prev->is_active = true;
            $prev->save();
        }
    }
};
