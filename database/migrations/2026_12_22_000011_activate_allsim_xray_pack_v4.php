<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261222-v4';

    private const PREV_PACK = 'allsim-xray-1-10-20261221-v3';

    private const NOTES = 'Config 1.4 version — release metadata update: real country flags on server/config rows, clean config labels (Config 1.4 version), config-release popup with release notes, APK dashboard app version, and server-driven access countdown controlled from the admin dashboard. Xray routing: v3 All Sim Free | No Blocking 10x VLESS -> abdo HTTP pairs + roundRobin, no probes, keepalive 30/10 + tcpUserTimeout 15000, 512KB buffers, handshake 8s, QUIC UDP/443 blocked.';

    /**
     * Production data migration for existing deployments: annotate prior
     * packs with simple config versions and publish Config 1.4
     * (allsim-xray-1-10-20261222-v4) so installed apps hot-apply the new
     * config metadata and show the "Config 1.4 version" release popup.
     *
     * Fresh installs have no v3 row here, so this is a no-op and the
     * DatabaseSeeder creates v3/v4 directly.
     */
    public function up(): void
    {
        // Backfill simple version labels/country metadata on historical packs.
        ConfigPack::where('pack_version', 'tnt-20261218')
            ->whereNull('config_version')
            ->update(['config_version' => '1.0', 'country_code' => 'PH', 'country_name' => 'Philippines']);
        ConfigPack::where('pack_version', 'allsim-xray-1-10-20261221')
            ->whereNull('config_version')
            ->update(['config_version' => '1.1', 'country_code' => 'PH', 'country_name' => 'Philippines']);
        ConfigPack::where('pack_version', 'allsim-xray-1-10-20261221-v2')
            ->whereNull('config_version')
            ->update(['config_version' => '1.2', 'country_code' => 'PH', 'country_name' => 'Philippines']);
        ConfigPack::where('pack_version', self::PREV_PACK)
            ->whereNull('config_version')
            ->update(['config_version' => '1.3', 'country_code' => 'PH', 'country_name' => 'Philippines']);

        $prev = ConfigPack::where('pack_version', self::PREV_PACK)->first();
        if (! $prev) {
            return;
        }

        $template = (string) $prev->template;
        $payloadB64 = (string) $prev->payload_b64;
        $payload = base64_decode($payloadB64);
        $xray = (string) $prev->xray_config;
        if ($xray === '') {
            $xrayPath = storage_path('app/seed/nonoy-xray-allsim-v3.json');
            if (is_file($xrayPath)) {
                $xray = (string) file_get_contents($xrayPath);
            }
        }
        if (trim($xray) === '') {
            return;
        }

        DB::transaction(function () use ($prev, $template, $payloadB64, $payload, $xray) {
            ConfigPack::query()->update(['is_active' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.4',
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
