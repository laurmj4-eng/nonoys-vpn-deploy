<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActiveUsersController extends Controller
{
    public function index(Request $request): View
    {
        $active = Device::query()
            ->where('status', 'connected')
            ->where('last_seen_at', '>=', now()->subSeconds(120))
            ->get();

        $serverCounts = [];
        $payloadCounts = [];
        $countryGroups = [];

        foreach ($active as $device) {
            $server = $device->server_mode ?: 'unknown';
            $serverCounts[$server] = ($serverCounts[$server] ?? 0) + 1;

            $payload = $device->config_profile ?: $device->pack_version ?: 'unknown';
            if (! isset($payloadCounts[$payload])) {
                $protocolSource = strtolower((string) $device->config_profile . ' ' . (string) $device->pack_version);
                $payloadCounts[$payload] = [
                    'name' => $payload,
                    'protocol' => str_contains($protocolSource, 'xray') || str_contains($protocolSource, 'oneshield') ? 'XRAY' : 'OVPN',
                    'count' => 0,
                ];
            }
            $payloadCounts[$payload]['count']++;

            $code = $device->country_code ?: '??';
            if (! isset($countryGroups[$code])) {
                $countryGroups[$code] = [
                    'code' => $code,
                    'name' => $device->country_name ?: $code,
                    'flag' => $device->countryFlag(),
                    'count' => 0,
                ];
            }
            $countryGroups[$code]['count']++;
        }

        arsort($serverCounts);
        $servers = [];
        foreach ($serverCounts as $name => $count) {
            $servers[] = ['name' => (string) $name, 'count' => $count];
        }

        $payloads = array_values($payloadCounts);
        usort($payloads, fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcmp($a['name'], $b['name']));

        $countries = array_values($countryGroups);
        usort($countries, fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcmp($a['name'], $b['name']));

        $tab = in_array($request->query('tab'), ['servers', 'payloads', 'country'], true) ? $request->query('tab') : 'servers';

        return view('admin.active-users', compact('servers', 'payloads', 'countries', 'tab') + ['active_total' => $active->count()]);
    }
}
