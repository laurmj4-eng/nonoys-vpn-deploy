<?php

namespace Database\Seeders;

use App\Models\ConfigPack;
use App\Models\Release;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Idempotent: only inserts the baseline rows when they are missing, so
     * re-running on boot never overwrites admin edits (e.g. deactivating a pack).
     */
    public function run(): void
    {
        $templatePath = storage_path('app/seed/nonoy-profile.template.ovpn');
        $payloadPath = storage_path('app/seed/injector-payload.bin');
        $xrayPath = storage_path('app/seed/nonoy-xray-vless.json');
        $xrayAllPath = storage_path('app/seed/nonoy-xray-allcountryfree-1-10.json');

        if (is_file($templatePath) && is_file($payloadPath)) {
            $template = (string) file_get_contents($templatePath);
            $payload = (string) file_get_contents($payloadPath);
            $xray = is_file($xrayPath) ? (string) file_get_contents($xrayPath) : null;

            $attributes = [
                'label' => 'TNT No-Load - Ovpn CF',
                'template' => $template,
                'payload_b64' => base64_encode($payload),
                'token_scheme' => 'a0(false) AES-GCM',
                'template_sha256' => hash('sha256', $template),
                'payload_sha256' => hash('sha256', $payload),
                'notes' => 'Seeded from Nonoy VPN v2 embedded assets (tnt-20261218).',
                'is_active' => true,
                'published_at' => now(),
            ];

            if ($xray !== null) {
                $attributes['xray_config'] = $xray;
                $attributes['xray_sha256'] = hash('sha256', $xray);
            }

            ConfigPack::firstOrCreate(
                ['pack_version' => 'tnt-20261218'],
                $attributes
            );

            // Backfill existing rows (production may already have this pack row).
            // Only fill when empty; never overwrite an admin-changed value.
            if ($xray !== null) {
                $existing = ConfigPack::where('pack_version', 'tnt-20261218')->first();
                if ($existing && empty($existing->xray_config)) {
                    $existing->xray_config = $xray;
                    $existing->xray_sha256 = hash('sha256', $xray);
                    $existing->save();
                }
            }

            // All Sim Free | No Blocking - Xray 1-10 v2: single VLESS_Main
            // outbound dialed through one multi-server abdo HTTP outbound
            // (per-flow failover across the 10 abdo proxies), no balancer and
            // no observatory probes, QUIC blocked, tuned policy/sockopt. Only
            // created once; subsequent boots never overwrite admin activation
            // edits (migration 2026_12_21_000007 publishes this pack on
            // existing deployments where the v1 row exists).
            $xrayAll = is_file($xrayAllPath) ? (string) file_get_contents($xrayAllPath) : '';
            if (trim($xrayAll) !== '' && ! ConfigPack::where('pack_version', 'allsim-xray-1-10-20261221-v2')->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => 'allsim-xray-1-10-20261221-v2',
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.2',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayAll,
                    'xray_sha256' => hash('sha256', $xrayAll),
                    'notes' => 'All Sim Free | No Blocking - Xray 1-10 v2: single VLESS WS+TLS outbound via multi-server abdo HTTP outbound (per-flow failover across 10 IPs), no balancer/probes/mux, QUIC UDP/443 blocked, tuned keepalive/user-timeout + 512KB buffers.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free | No Blocking - Xray 1-10 v3: app-compatible 10x
            // VLESS -> 10x abdo HTTP pairs (the app excludes all 10 proxy IPs
            // from the TUN) with the v2 tuning: roundRobin without probes,
            // keepalive 30/10 + tcpUserTimeout 15000, 512KB buffers, QUIC
            // blocked. Only created once; migration 000008 publishes it on
            // existing deployments where a v1/v2 row exists.
            $xrayV3Path = storage_path('app/seed/nonoy-xray-allsim-v3.json');
            $xrayV3 = is_file($xrayV3Path) ? (string) file_get_contents($xrayV3Path) : '';
            if (trim($xrayV3) !== '' && ! ConfigPack::where('pack_version', 'allsim-xray-1-10-20261221-v3')->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => 'allsim-xray-1-10-20261221-v3',
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.3',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV3,
                    'xray_sha256' => hash('sha256', $xrayV3),
                    'notes' => 'All Sim Free | No Blocking - Xray 1-10 v3: app-compatible 10x VLESS -> 10x abdo HTTP pairs + roundRobin balancer (no probes), tcpNoDelay + keepalive 30/10 + tcpUserTimeout 15000, handshake 8 + 512KB buffers, QUIC UDP/443 blocked.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free | No Blocking - Xray 1-10 Config 1.4: metadata
            // release on top of v3 (real country flags, simple config version
            // labels, config-release popup notes). Only created once; migration
            // 2026_12_22_000011 publishes it on existing deployments.
            $packV4 = 'allsim-xray-1-10-20261222-v4';
            if (trim($xrayV3) !== '' && ! ConfigPack::where('pack_version', $packV4)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV4,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.4',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV3,
                    'xray_sha256' => hash('sha256', $xrayV3),
                    'notes' => 'Config 1.4 version — release metadata update: real country flags on server/config rows, clean config labels (Config 1.4 version), config-release popup with release notes, APK dashboard app version, and server-driven access countdown controlled from the admin dashboard. Xray routing: v3 All Sim Free | No Blocking 10x VLESS -> abdo HTTP pairs + roundRobin, no probes, keepalive 30/10 + tcpUserTimeout 15000, 512KB buffers, handshake 8s, QUIC UDP/443 blocked.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free | No Blocking - Xray 1-10 v5: health-checked
            // routing on top of v4. Adds a top-level observatory (concurrent
            // probe of every VLESS_ outbound via a 204 URL every 30s) and
            // switches the allsim balancer strategy from blind roundRobin to
            // leastPing, so a zero-rated proxy path that stops answering drops
            // out of rotation instead of black-holing every Nth connection.
            // Also swaps the dns.google DoH entry for https://8.8.8.8/dns-query
            // so DNS bootstrap has no hostname dependency. Only created once;
            // migration 2026_12_23_000012 publishes it on existing deployments.
            $xrayV5Path = storage_path('app/seed/nonoy-xray-allsim-v5.json');
            $xrayV5 = is_file($xrayV5Path) ? (string) file_get_contents($xrayV5Path) : '';
            $packV5 = 'allsim-xray-1-10-20261223-v5';
            if (trim($xrayV5) !== '' && ! ConfigPack::where('pack_version', $packV5)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV5,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.5',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV5,
                    'xray_sha256' => hash('sha256', $xrayV5),
                    'notes' => 'Config 1.5 version — Xray stability fix: health-checked routing (observatory probes every VLESS_ outbound via https://www.gstatic.com/generate_204 every 30s with enableConcurrency; balancer strategy leastPing) so dead zero-rated abdo proxy paths drop out of rotation instead of black-holing traffic; DoH pinned to https://1.1.1.1/dns-query + https://8.8.8.8/dns-query (removes the dns.google hostname bootstrap dependency); keeps 10x VLESS -> abdo HTTP pairs, keepalive 30/10 + tcpUserTimeout 15000, 512KB buffers, handshake 8s, QUIC UDP/443 blocked.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free | No Blocking - Xray 1-10 v6: speed tuning on top
            // of v5. Switches the allsim balancer from leastPing (single
            // lowest-RTT path) to leastLoad (expected 4, maxRTT 3s, fallback
            // VLESS_1) so new connections spread across the 4 best healthy
            // zero-rated proxy paths, and raises policy bufferSize 512 B ->
            // 32768 B for per-connection copy throughput. Keeps the 30s
            // observatory probe, DoH pinned to 1.1.1.1 + 8.8.8.8, 10x VLESS
            // -> abdo HTTP pairs, QUIC block and disabled mux. Only created
            // once; migration 2026_12_23_000013 publishes it on existing
            // deployments where the v5 row exists.
            $xrayV6Path = storage_path('app/seed/nonoy-xray-allsim-v6.json');
            $xrayV6 = is_file($xrayV6Path) ? (string) file_get_contents($xrayV6Path) : '';
            $packV6 = 'allsim-xray-1-10-20261223-v6';
            if (trim($xrayV6) !== '' && ! ConfigPack::where('pack_version', $packV6)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV6,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.6',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV6,
                    'xray_sha256' => hash('sha256', $xrayV6),
                    'notes' => 'Config 1.6 version — Xray speed tuning: balancer switched from leastPing (single lowest-RTT path) to leastLoad with expected 4, maxRTT 3s and fallbackTag VLESS_1 over the same 30s observatory probe, spreading new connections across the 4 best healthy zero-rated proxy paths for higher aggregate throughput; policy bufferSize raised 512 B -> 32768 B for per-connection copy throughput; keeps 10x VLESS -> abdo HTTP pairs, DoH pinned to https://1.1.1.1/dns-query + https://8.8.8.8/dns-query, keepalive 30/10 + tcpUserTimeout 15000, handshake 8s, QUIC UDP/443 blocked, mux disabled (mux breaks the HTTP proxySettings chain).',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free | No Blocking - Xray 1-10 v7: revert the
            // observatory health-check balancer. On Xray 25.7.26 the
            // observatory probes run without an inbound context, so the abdo
            // HTTP outbounds' custom settings.headers abort with
            // "proxy/http: missing inbound or outbound metadata from context"
            // and all 10 VLESS outbounds get marked dead each cycle -> traffic
            // pinned to VLESS_1/abdo-1. v7 drops observatory and leastLoad /
            // leastPing and restores the proven roundRobin balancer (v3) so
            // new connections spread across all 10 VLESS -> abdo pairs. Keeps
            // bufferSize 32768, DoH 1.1.1.1 + 8.8.8.8, QUIC block, mux off.
            // Only created once; migration 2026_12_23_000014 publishes it on
            // existing deployments where the v6 row exists.
            $xrayV7Path = storage_path('app/seed/nonoy-xray-allsim-v7.json');
            $xrayV7 = is_file($xrayV7Path) ? (string) file_get_contents($xrayV7Path) : '';
            $packV7 = 'allsim-xray-1-10-20261223-v7';
            if (trim($xrayV7) !== '' && ! ConfigPack::where('pack_version', $packV7)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV7,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.7',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV7,
                    'xray_sha256' => hash('sha256', $xrayV7),
                    'notes' => 'Config 1.7 version — stability fix after device-log regression: removes the observatory health-check and leastLoad/leastPing balancer (on Xray 25.7.26 probes from the core context fail through the abdo HTTP proxySettings chain because those outbounds carry settings.headers: proxy/http missing inbound or outbound metadata from context, so all 10 VLESS outbounds are marked dead every cycle and all traffic is pinned to VLESS_1/abdo-1), restores the proven roundRobin balancer (v3, no observatory, no fallbackTag) so new connections spread evenly across all 10 VLESS -> abdo paths; keeps bufferSize 32768, DoH pinned to https://1.1.1.1/dns-query + https://8.8.8.8/dns-query, keepalive 30/10 + tcpUserTimeout 15000, handshake 8s, QUIC UDP/443 blocked, mux disabled.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // PH All Network Noload - Xray (One Shield v8.95 Networks[10]):
            // refreshed CloudFront endpoint d29727uf9911st.cloudfront.net:443,
            // base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 dynamicUuid=true,
            // abdo HTTP proxy pinned to 163.70.130.39:8080.
            //
            // Served under the original 2026-12-23 v1 pack_version on purpose:
            // the app never deletes old extra packs and lists them sorted by
            // pack_version, so a device that cached/selected v1 still holds
            // the dead d33x2x6emdifaa CloudFront config. Keeping v1 in
            // extra_packs with the refreshed metadata makes extraPackMatches()
            // fail and applyRemoteExtraPack() overwrite the stale local copy on
            // the next update check without changing the saved selection.
            $xrayAllNetPath = storage_path('app/seed/nonoy-xray-allnetwork-v895.json');
            $xrayAllNet = is_file($xrayAllNetPath) ? (string) file_get_contents($xrayAllNetPath) : '';
            $packAllNet = 'allnetwork-xray-20261223-v1';
            if (trim($xrayAllNet) !== '' && ! ConfigPack::where('pack_version', $packAllNet)->exists()) {
                ConfigPack::create([
                    'pack_version' => $packAllNet,
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '2.2',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayAllNet,
                    'xray_sha256' => hash('sha256', $xrayAllNet),
                    'notes' => 'PH All Network Noload - Xray (One Shield v8.95 Networks[10]): VLESS WS+TLS d29727uf9911st.cloudfront.net:443, path /hsvzn17j, base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true, abdo HTTP proxy pinned to 163.70.130.39:8080 with Host d29727uf9911st.cloudfront.net:443. Served under the 2026-12-23 v1 pack_version so devices holding the stale cached v1 copy overwrite it on the next update check; the v8.95 composed config is byte-identical to the v8.90 copy (sha256 f0a29ae4...), cv bumped to 2.2 so the refreshed bundle metadata reaches clients. Carrier zero-rating/no-load activation requires device test.',
                    'is_active' => false,
                    'is_extra' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free 1-10 v8: One Shield v8.89 refresh. The CloudFront
            // endpoint moved to d29727uf9911st.cloudfront.net with base UUID
            // 14ff7da3-91a8-4343-a6f3-65b7a2eae219 and dynamicUuid=true (the
            // fork libgojni derives the hourly UUID; raw probes accept h-1..h+1),
            // ws path /hsvzn17j, abdo HTTP chain Host d29727uf9911st.cloudfront.net:443
            // with per-network Facebook edge IPs pinned, roundRobin balancer.
            // Only created once; migration 2026_12_24_000021 publishes it on
            // existing deployments where the v7 row exists.
            $xrayV8Path = storage_path('app/seed/nonoy-xray-allsim-v889.json');
            $xrayV8 = is_file($xrayV8Path) ? (string) file_get_contents($xrayV8Path) : '';
            $packV8 = 'allsim-xray-1-10-20261224-v8';
            if (trim($xrayV8) !== '' && ! ConfigPack::where('pack_version', $packV8)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV8,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.9',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV8,
                    'xray_sha256' => hash('sha256', $xrayV8),
                    'notes' => 'Config 1.9 version — One Shield v8.89 refresh: effective CloudFront host d29727uf9911st.cloudfront.net:443, VLESS base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true (the fork libgojni derives the hourly UUID; raw probe accepts h-1..h+1), ws path /hsvzn17j, abdo HTTP chain carrying Host d29727uf9911st.cloudfront.net:443 with per-network Facebook edge IPs pinned, roundRobin balancer over 10 VLESS pairs, DoH 1.1.1.1 + 8.8.8.8, DNS direct, UDP/443 block. Carrier zero-rating/no-load activation requires device test.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free 1-10 v9: One Shield v8.90 refresh. The CloudFront
            // endpoint, dynamic UUID base, ws path and abdo pins are unchanged
            // from v8 (the v8.90 All Sim 1-10 composition is byte-identical);
            // the v8.90 pack rotates the GOOGLE CLOUD server pool to
            // gcpapp-457099807317.europe-west1.run.app used by the all-country
            // bundle. Only created once; migration 2026_12_25_000024 publishes
            // it on existing deployments where the v8 row exists.
            $xrayV9Path = storage_path('app/seed/nonoy-xray-allsim-v890.json');
            $xrayV9 = is_file($xrayV9Path) ? (string) file_get_contents($xrayV9Path) : '';
            $packV9 = 'allsim-xray-1-10-20261225-v9';
            if (trim($xrayV9) !== '' && ! ConfigPack::where('pack_version', $packV9)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV9,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.10',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV9,
                    'xray_sha256' => hash('sha256', $xrayV9),
                    'notes' => 'Config 1.10 version — One Shield v8.90 refresh: All Sim 1-10 composed bundle is byte-identical to v8.89 (effective CloudFront host d29727uf9911st.cloudfront.net:443, VLESS base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true (the fork libgojni derives the hourly UUID; raw probe accepts h-1..h+1), ws path /hsvzn17j, abdo HTTP chain carrying Host d29727uf9911st.cloudfront.net:443 with per-network Facebook edge IPs pinned, roundRobin balancer over 10 VLESS pairs, DoH 1.1.1.1 + 8.8.8.8, DNS direct, UDP/443 block). The v8.90 pack moved the GOOGLE CLOUD server pool to gcpapp-457099807317.europe-west1.run.app for the all-country bundle. Carrier zero-rating/no-load activation requires device test.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // All Sim Free 1-10 v10: One Shield v8.95 refresh. The CloudFront
            // endpoint, dynamic UUID base, ws path and abdo pins are unchanged
            // from v9 (the v8.95 All Sim 1-10 composition is byte-identical);
            // the v8.95 pack (35 Servers, 724 Networks) adds GOOGLE CLOUD
            // Server 2, V2ray DNS Server 5 and XRAY CFR Server 1-6, moves the
            // GOOGLE CLOUD pool to gcpapp-277051097001.europe-west1.run.app
            // used by the 118-config bundle (45 changed, 4 new, 2 retired).
            // Only created once; migration 2026_12_26_000027 publishes it on
            // existing deployments where the v9 row exists.
            $xrayV10Path = storage_path('app/seed/nonoy-xray-allsim-v895.json');
            $xrayV10 = is_file($xrayV10Path) ? (string) file_get_contents($xrayV10Path) : '';
            $packV10 = 'allsim-xray-1-10-20261226-v10';
            if (trim($xrayV10) !== '' && ! ConfigPack::where('pack_version', $packV10)->exists()) {
                ConfigPack::query()->update(['is_active' => false]);
                ConfigPack::create([
                    'pack_version' => $packV10,
                    'label' => 'All Sim Free | No Blocking - Xray 1-10',
                    'config_version' => '1.11',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayV10,
                    'xray_sha256' => hash('sha256', $xrayV10),
                    'notes' => 'Config 1.11 version — One Shield v8.95 refresh: All Sim 1-10 composed bundle is byte-identical to v8.90 (effective CloudFront host d29727uf9911st.cloudfront.net:443, VLESS base UUID 14ff7da3-91a8-4343-a6f3-65b7a2eae219 with dynamicUuid=true (the fork libgojni derives the hourly UUID; raw probe accepts h-1..h+1), ws path /hsvzn17j, abdo HTTP chain carrying Host d29727uf9911st.cloudfront.net:443 with per-network Facebook edge IPs pinned, roundRobin balancer over 10 VLESS pairs, DoH 1.1.1.1 + 8.8.8.8, DNS direct, UDP/443 block; xray_sha256 4b54f7d5...). The v8.95 pack (35 Servers, 724 Networks) adds GOOGLE CLOUD Server 2 (gcp1-277051097001.europe-west1.run.app), V2ray DNS Server 5 (us.strongteam.co) and XRAY CFR Server 1-6 across d33x2x6emdifaa / d1bretdsqzb5vn / d29727uf9911st, moves the GOOGLE CLOUD pool to gcpapp-277051097001.europe-west1.run.app and refreshes the 118-config One Shield bundle (45 changed, 4 new, 2 retired). Carrier zero-rating/no-load activation requires device test.',
                    'is_active' => true,
                    'published_at' => now(),
                ]);
            }

            // PH All Network Noload v2 row is kept as a retired non-extra
            // audit row (the app's update manifest serves the refreshed config
            // under the v1 pack_version above so stale v1 copies overwrite).
            $xrayAllNetV2Path = storage_path('app/seed/nonoy-xray-allnetwork-v889.json');
            $xrayAllNetV2 = is_file($xrayAllNetV2Path) ? (string) file_get_contents($xrayAllNetV2Path) : '';
            $packAllNetV2 = 'allnetwork-xray-20261224-v2';
            if (trim($xrayAllNetV2) !== '' && ! ConfigPack::where('pack_version', $packAllNetV2)->exists()) {
                ConfigPack::create([
                    'pack_version' => $packAllNetV2,
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '2.0',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayAllNetV2,
                    'xray_sha256' => hash('sha256', $xrayAllNetV2),
                    'notes' => 'PH All Network Noload - Xray v2 (One Shield v8.89 Networks[10]): retained audit row; extra_packs serves the same config under allnetwork-xray-20261223-v1.',
                    'is_active' => false,
                    'is_extra' => false,
                    'published_at' => now(),
                ]);
            }

            // PH All Network Noload v3 row is kept as a retired non-extra
            // audit row; extra_packs serves the refreshed v8.90 config under
            // the v1 pack_version above.
            $xrayAllNetV3Path = storage_path('app/seed/nonoy-xray-allnetwork-v890.json');
            $xrayAllNetV3 = is_file($xrayAllNetV3Path) ? (string) file_get_contents($xrayAllNetV3Path) : '';
            $packAllNetV3 = 'allnetwork-xray-20261225-v3';
            if (trim($xrayAllNetV3) !== '' && ! ConfigPack::where('pack_version', $packAllNetV3)->exists()) {
                ConfigPack::create([
                    'pack_version' => $packAllNetV3,
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '2.1',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayAllNetV3,
                    'xray_sha256' => hash('sha256', $xrayAllNetV3),
                    'notes' => 'PH All Network Noload - Xray v3 (One Shield v8.90 Networks[10]): retained audit row; extra_packs serves the same config under allnetwork-xray-20261223-v1.',
                    'is_active' => false,
                    'is_extra' => false,
                    'published_at' => now(),
                ]);
            }

            // PH All Network Noload v4 row is kept as a retired non-extra
            // audit row; extra_packs serves the refreshed v8.95 config under
            // the v1 pack_version above.
            $xrayAllNetV4Path = storage_path('app/seed/nonoy-xray-allnetwork-v895.json');
            $xrayAllNetV4 = is_file($xrayAllNetV4Path) ? (string) file_get_contents($xrayAllNetV4Path) : '';
            $packAllNetV4 = 'allnetwork-xray-20261226-v4';
            if (trim($xrayAllNetV4) !== '' && ! ConfigPack::where('pack_version', $packAllNetV4)->exists()) {
                ConfigPack::create([
                    'pack_version' => $packAllNetV4,
                    'label' => 'PH All Network Noload - Xray',
                    'config_version' => '2.2',
                    'country_code' => 'PH',
                    'country_name' => 'Philippines',
                    'template' => $template,
                    'payload_b64' => base64_encode($payload),
                    'token_scheme' => 'a0(false) AES-GCM',
                    'template_sha256' => hash('sha256', $template),
                    'payload_sha256' => hash('sha256', $payload),
                    'xray_config' => $xrayAllNetV4,
                    'xray_sha256' => hash('sha256', $xrayAllNetV4),
                    'notes' => 'PH All Network Noload - Xray v4 (One Shield v8.95 Networks[10]): retained audit row; extra_packs serves the same config under allnetwork-xray-20261223-v1.',
                    'is_active' => false,
                    'is_extra' => false,
                    'published_at' => now(),
                ]);
            }

            // Backfill metadata on pre-v4 rows without overwriting admin edits.
            $v3 = ConfigPack::where('pack_version', 'allsim-xray-1-10-20261221-v3')->first();
            if ($v3 && empty($v3->config_version)) {
                $v3->config_version = '1.3';
                $v3->country_code = $v3->country_code ?: 'PH';
                $v3->country_name = $v3->country_name ?: 'Philippines';
                $v3->save();
            }
        }

        Release::firstOrCreate(
            ['version_code' => 225],
            [
                'version_name' => '0.7.69',
                'apk_url' => null,
                'apk_sha256' => '103102c631fa2beef50c0d92ab9231ab703740849542691b16669a722cc3c31f',
                'apk_size' => 39715807,
                'changelog' => 'Nonoy VPN v2 - One Shield-style AI-robotics dashboard, in-app injector, TNT no-load only, Termux tunnel fix.',
                'mandatory' => false,
                'is_active' => false,
                'published_at' => now(),
            ]
        );

        Release::firstOrCreate(
            ['version_code' => 226],
            [
                'version_name' => '0.7.70',
                'apk_url' => null,
                'apk_sha256' => '49ffc43d16ce226b048e4109cfc32ee14187265a82221b94e19384e4630c34c9',
                'apk_size' => 39728095,
                'changelog' => "Nonoy VPN v3\n- Device registration + 60 s heartbeat (admin dashboard shows device name and Time Left)\n- Signed update manifest check with in-app update popup (mandatory updates block connect)\n- Remote config-pack hot update verified with ECDSA P-256 + SHA-256\n- Android 6+ in-app APK install flow",
                'mandatory' => false,
                'is_active' => true,
                'published_at' => now(),
            ]
        );
    }
}
