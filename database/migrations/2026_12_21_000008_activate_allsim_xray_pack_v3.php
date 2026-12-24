<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261221-v3';

    private const PREV_PACKS = [
        'allsim-xray-1-10-20261221-v2',
        'allsim-xray-1-10-20261221',
    ];

    /**
     * Production data migration for existing deployments: publish the
     * stabilized All Sim Free | No Blocking Xray v3 pack so installed 0.7.89+
     * apps hot-apply it on their next resume (signed manifest
     * pack_update_available=true, no APK rebuild).
     *
     * v3 keeps the app-compatible 10x VLESS -> 10x abdo HTTP pair shape from
     * v1 (the app parses every VLESS/abdo pair and excludes all 10 proxy IPs
     * from the TUN, which its through-tunnel self-test depends on) and adds
     * the v2 tuning: roundRobin balancer without observatory probes, sockopt
     * tcpNoDelay + keepalive 30/10 + tcpUserTimeout 15000 on both hops, policy
     * handshake 8s + 512KB buffers, QUIC UDP/443 blocked.
     *
     * Fresh installs have no v1/v2 row, so this is a no-op there and the
     * DatabaseSeeder creates v3 directly.
     */
    public function up(): void
    {
        $prev = ConfigPack::whereIn('pack_version', self::PREV_PACKS)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
        if (! $prev) {
            return;
        }

        $xrayPath = storage_path('app/seed/nonoy-xray-allsim-v3.json');
        if (! is_file($xrayPath)) {
            return;
        }
        $xray = (string) file_get_contents($xrayPath);
        if (trim($xray) === '') {
            return;
        }

        $template = (string) $prev->template;
        $payloadB64 = (string) $prev->payload_b64;
        $payload = base64_decode($payloadB64);
        $tokenScheme = $prev->token_scheme ?: 'a0(false) AES-GCM';

        DB::transaction(function () use ($template, $payloadB64, $payload, $tokenScheme, $xray) {
            ConfigPack::query()->update(['is_active' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'template' => $template,
                    'payload_b64' => $payloadB64,
                    'token_scheme' => $tokenScheme,
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xray,
                    'xray_sha256' => hash('sha256', $xray),
                    'notes' => 'All Sim Free | No Blocking - Xray 1-10 v3: app-compatible 10x VLESS -> 10x abdo HTTP pairs + roundRobin balancer (no probes), tcpNoDelay + keepalive 30/10 + tcpUserTimeout 15000, handshake 8 + 512KB buffers, QUIC UDP/443 blocked.',
                    'is_active' => true,
                    'published_at' => now(),
                ]
            );
        });
    }

    public function down(): void
    {
        ConfigPack::where('pack_version', self::NEW_PACK)->update(['is_active' => false]);
        $prev = ConfigPack::where('pack_version', self::PREV_PACKS[0])->first()
            ?? ConfigPack::where('pack_version', self::PREV_PACKS[1])->first();
        if ($prev) {
            ConfigPack::query()->update(['is_active' => false]);
            $prev->is_active = true;
            $prev->save();
        }
    }
};
