<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allnetwork-xray-20261224-v2';

    private const PREV_PACK = 'allsim-xray-1-10-20261224-v8';

    private const OLD_ALLNET_PACK = 'allnetwork-xray-20261223-v1';

    private const NOTES = 'PH All Network Noload - Xray v2 (One Shield v8.89 Networks[10]): VLESS WS+TLS d29727uf9911st.cloudfront.net:443, path /hsvzn17j, base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true, abdo HTTP proxy pinned to 163.70.130.39:8080 with Host d29727uf9911st.cloudfront.net:443. Carrier zero-rating/no-load activation requires device test.';

    /**
     * Production data migration for existing deployments: publish the v8.89
     * refreshed PH All Network Noload - Xray profile as an add-on ("extra")
     * pack. The previous 2026-12-23 v1 row is retired from the extra_packs
     * list (is_extra=false) so devices only see the refreshed profile.
     *
     * Fresh installs have no v8 row here, so this is a no-op and the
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
        $xrayPath = storage_path('app/seed/nonoy-xray-allnetwork-v889.json');
        $xray = is_file($xrayPath) ? (string) file_get_contents($xrayPath) : '';
        if (trim($xray) === '') {
            return;
        }

        DB::transaction(function () use ($prev, $template, $payloadB64, $payload, $xray) {
            ConfigPack::where('pack_version', self::OLD_ALLNET_PACK)->update(['is_extra' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '2.0',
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
                    'is_active' => false,
                    'is_extra' => true,
                    'published_at' => now(),
                ]
            );
        });
    }

    public function down(): void
    {
        ConfigPack::where('pack_version', self::NEW_PACK)->update(['is_extra' => false]);
        ConfigPack::where('pack_version', self::OLD_ALLNET_PACK)->update(['is_extra' => true]);
    }
};
