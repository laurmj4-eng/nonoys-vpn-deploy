<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261223-v7';

    private const PREV_PACK = 'allsim-xray-1-10-20261223-v6';

    private const NOTES = 'Config 1.7 version — stability fix after device-log regression: removes the observatory health-check and leastLoad/leastPing balancer (on Xray 25.7.26 probes from the core context fail through the abdo HTTP proxySettings chain because those outbounds carry settings.headers: proxy/http missing inbound or outbound metadata from context, so all 10 VLESS outbounds are marked dead every cycle and all traffic is pinned to VLESS_1/abdo-1), restores the proven roundRobin balancer (v3, no observatory, no fallbackTag) so new connections spread evenly across all 10 VLESS -> abdo paths; keeps bufferSize 32768, DoH pinned to https://1.1.1.1/dns-query + https://8.8.8.8/dns-query, keepalive 30/10 + tcpUserTimeout 15000, handshake 8s, QUIC UDP/443 blocked, mux disabled.';

    /**
     * Production data migration for existing deployments: publish Config 1.7
     * (allsim-xray-1-10-20261223-v7) so installed 0.8.1 apps hot-apply the v7
     * Xray config (roundRobin over all 10 VLESS paths, no observatory) on
     * their next update check, no APK rebuild required.
     *
     * Fresh installs have no v6 row here, so this is a no-op and the
     * DatabaseSeeder creates v3/v4/v5/v6/v7 directly.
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
        $xrayPath = storage_path('app/seed/nonoy-xray-allsim-v7.json');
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
                    'config_version' => '1.7',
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
