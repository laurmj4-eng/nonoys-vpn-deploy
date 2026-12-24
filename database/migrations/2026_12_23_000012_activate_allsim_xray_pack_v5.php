<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261223-v5';

    private const PREV_PACK = 'allsim-xray-1-10-20261222-v4';

    private const NOTES = 'Config 1.5 version — Xray stability fix: health-checked routing (observatory probes every VLESS_ outbound via https://www.gstatic.com/generate_204 every 30s with enableConcurrency; balancer strategy leastPing) so dead zero-rated abdo proxy paths drop out of rotation instead of black-holing traffic; DoH pinned to https://1.1.1.1/dns-query + https://8.8.8.8/dns-query (removes the dns.google hostname bootstrap dependency); keeps 10x VLESS -> abdo HTTP pairs, keepalive 30/10 + tcpUserTimeout 15000, 512KB buffers, handshake 8s, QUIC UDP/443 blocked.';

    /**
     * Production data migration for existing deployments: publish Config 1.5
     * (allsim-xray-1-10-20261223-v5) so installed apps hot-apply the v5 Xray
     * config (observatory + leastPing health-checked routing, DoH pinned to
     * 1.1.1.1 + 8.8.8.8) on their next update check, no APK rebuild required.
     *
     * Fresh installs have no v4 row here, so this is a no-op and the
     * DatabaseSeeder creates v3/v4/v5 directly.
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
        $xrayPath = storage_path('app/seed/nonoy-xray-allsim-v5.json');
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
                    'config_version' => '1.5',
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
