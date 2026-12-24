<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NEW_PACK = 'allsim-xray-1-10-20261221';

    private const OLD_PACK = 'oneshield-allcountryfree-xray-1-10-20261221';

    /**
     * Production data migration for existing deployments: swap the active
     * One Shield All Country Free pack for the renamed, stabilized
     * All Sim Free | No Blocking pack so installed apps hot-apply it on
     * their next resume (signed manifest pack_update_available=true).
     *
     * Fresh installs have no old row, so this is a no-op there and the
     * DatabaseSeeder creates the new pack directly.
     */
    public function up(): void
    {
        $old = ConfigPack::where('pack_version', self::OLD_PACK)->first();
        if (! $old) {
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

        $templatePath = storage_path('app/seed/nonoy-profile.template.ovpn');
        $payloadPath = storage_path('app/seed/injector-payload.bin');
        $template = $old->template ?: (is_file($templatePath) ? (string) file_get_contents($templatePath) : '');
        $payloadB64 = $old->payload_b64 ?: (is_file($payloadPath) ? base64_encode((string) file_get_contents($payloadPath)) : '');
        $payload = base64_decode($payloadB64);

        DB::transaction(function () use ($old, $xray, $template, $payload, $payloadB64) {
            ConfigPack::query()->update(['is_active' => false]);
            ConfigPack::updateOrCreate(
                ['pack_version' => self::NEW_PACK],
                [
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'template' => $template,
                    'payload_b64' => $payloadB64,
                    'token_scheme' => $old->token_scheme ?: 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xray,
                    'xray_sha256' => hash('sha256', $xray),
                    'notes' => 'All Sim Free | No Blocking - Xray 1-10: 10 VLESS WS+TLS outbounds via abdo HTTP proxies, roundRobin balancer, AsIs routing, TCP keepalive/no-delay.',
                    'is_active' => true,
                    'published_at' => now(),
                ]
            );
        });
    }

    public function down(): void
    {
        ConfigPack::where('pack_version', self::NEW_PACK)->update(['is_active' => false]);
        $old = ConfigPack::where('pack_version', self::OLD_PACK)->first();
        if ($old) {
            ConfigPack::query()->update(['is_active' => false]);
            $old->is_active = true;
            $old->save();
        }
    }
};
