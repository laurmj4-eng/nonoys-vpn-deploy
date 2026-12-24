<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allnetwork-xray-20261223-v1';

    private const PREV_PACK = 'allsim-xray-1-10-20261223-v7';

    private const NOTES = 'PH All Network Noload - Xray (One Shield v8.77 Networks[10]) resolved for Nonoy: VLESS WS+TLS d33x2x6emdifaa.cloudfront.net:443, path /hsvzn17j, UUID 1aa10d40-1829-4a4b-ba90-bf53997d9938, dialed through abdo HTTP proxy pinned to the hostname A record 163.70.130.39:8080 (iorg-fba-edge-shv-02-mnl1.facebook.com, AS32934 Meta Manila) with original headers Host d33x2x6emdifaa.cloudfront.net:443, FBAV/0.0, X-iorg-bsid strongteam. Placeholders [server]/[id]/[port] resolved and /sandok + placeholder UUID already mapped because Nonoy Java applies no home-fragment substitution; hostname pinned to IP because Nonoy API 33+ in-VPN self-test TUN only excludes pre-resolved IPs, so an abdo hostname would need DNS after VPN up. Carrier zero-rating requires a device-side test on the SIM.';

    /**
     * Production data migration for existing deployments: publish the One
     * Shield "PH All Network Noload - Xray" profile for Nonoy so installed
     * 0.8.1 apps hot-apply it on their next update check, no APK rebuild.
     *
     * Fresh installs have no v7 row here, so this is a no-op and the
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
        $xrayPath = storage_path('app/seed/nonoy-xray-allnetwork-noload.json');
        $xray = is_file($xrayPath) ? (string) file_get_contents($xrayPath) : '';
        if (trim($xray) === '') {
            return;
        }

        DB::transaction(function () use ($prev, $template, $payloadB64, $payload, $xray) {
            ConfigPack::query()->update(['is_active' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '1.8',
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
