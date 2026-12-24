<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261221-v2';

    private const PREV_PACK = 'allsim-xray-1-10-20261221';

    /**
     * Production data migration for existing deployments: publish the
     * stabilized All Sim Free | No Blocking Xray config v2 so installed 0.7.89
     * apps hot-apply it on their next resume (signed manifest
     * pack_update_available=true, no APK rebuild).
     *
     * v2: single VLESS_Main WS+TLS outbound (effective /hsvzn17j path + UUID)
     * chained through one multi-server abdo HTTP outbound so each flow fails
     * over across the 10 abdo proxies (5 retry picks per attempt) instead of a
     * plain roundRobin balancer that has no per-flow failover. No observatory
     * probes, mux disabled, UDP/443 QUIC blocked, tuned keepalive/user-timeout
     * and 512 KB buffers.
     *
     * Fresh installs have no v1 row, so this is a no-op there and the
     * DatabaseSeeder creates v2 directly.
     */
    public function up(): void
    {
        $prev = ConfigPack::where('pack_version', self::PREV_PACK)->first();
        if (! $prev) {
            return;
        }

        $xrayPath = storage_path('app/seed/nonoy-xray-allcountryfree-1-10.json');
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

        DB::transaction(function () use ($prev, $xray, $template, $payloadB64, $payload) {
            ConfigPack::query()->update(['is_active' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'template' => $template,
                    'payload_b64' => $payloadB64,
                    'token_scheme' => $prev->token_scheme ?: 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', (string) $payload),
                    'xray_config' => $xray,
                    'xray_sha256' => hash('sha256', $xray),
                    'notes' => 'All Sim Free | No Blocking - Xray 1-10 v2: single VLESS WS+TLS outbound via multi-server abdo HTTP outbound (per-flow failover across 10 IPs), no balancer/probes/mux, QUIC UDP/443 blocked, tuned keepalive/user-timeout + 512KB buffers.',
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
