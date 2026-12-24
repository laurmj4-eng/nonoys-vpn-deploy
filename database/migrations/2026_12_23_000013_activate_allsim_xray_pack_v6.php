<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261223-v6';

    private const PREV_PACK = 'allsim-xray-1-10-20261223-v5';

    private const NOTES = 'Config 1.6 version — Xray speed tuning: balancer switched from leastPing (single lowest-RTT path) to leastLoad with expected 4, maxRTT 3s and fallbackTag VLESS_1 over the same 30s observatory probe, spreading new connections across the 4 best healthy zero-rated proxy paths for higher aggregate throughput; policy bufferSize raised 512 B -> 32768 B for per-connection copy throughput; keeps 10x VLESS -> abdo HTTP pairs, DoH pinned to https://1.1.1.1/dns-query + https://8.8.8.8/dns-query, keepalive 30/10 + tcpUserTimeout 15000, handshake 8s, QUIC UDP/443 blocked, mux disabled (mux breaks the HTTP proxySettings chain).';

    /**
     * Production data migration for existing deployments: publish Config 1.6
     * (allsim-xray-1-10-20261223-v6) so installed 0.8.1 apps hot-apply the v6
     * Xray config (leastLoad expected 4 + 32 KB buffers) on their next update
     * check, no APK rebuild required.
     *
     * Fresh installs have no v5 row here, so this is a no-op and the
     * DatabaseSeeder creates v3/v4/v5/v6 directly.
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
        $xrayPath = storage_path('app/seed/nonoy-xray-allsim-v6.json');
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
                    'config_version' => '1.6',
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
