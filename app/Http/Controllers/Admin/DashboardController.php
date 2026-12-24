<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigPack;
use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $devices = Device::query()
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->get()
            ->sortBy(function (Device $device) {
                if ($device->status === 'connected' && $device->isConnected() && $device->accessActive()) {
                    return 0;
                }
                if ($device->status === 'connected') {
                    return 1;
                }

                return 2;
            })
            ->values();

        $stats = [
            'total_devices' => $devices->count(),
            'connected' => $devices->filter(
                fn (Device $device) => $device->isConnected() && $device->accessActive()
            )->count(),
            'with_access' => $devices->filter(
                fn (Device $device) => $device->accessActive()
            )->count(),
            'no_access' => $devices->filter(
                fn (Device $device) => $device->accessExpired()
            )->count(),
            'latest_release' => Release::where('is_active', true)
                ->orderByDesc('version_code')
                ->first(),
            'active_pack' => ConfigPack::where('is_active', true)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->first(),
        ];

        return view('admin.dashboard', compact('devices', 'stats'));
    }

    public function extend(Request $request, Device $device): RedirectResponse
    {
        $data = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:43200'],
        ]);

        $now = now();
        $device->accountAccess($now);
        $hasActive = $device->status === 'connected'
            && $device->session_expires_at !== null
            && $device->session_expires_at->isFuture();

        $base = $hasActive ? $device->session_expires_at->copy() : $now->copy();
        if (! $hasActive) {
            $device->session_started_at = $now;
        }
        $device->status = 'connected';
        $device->session_expires_at = $base->addMinutes((int) $data['minutes']);
        $device->syncAccessCounting($now);
        $device->save();

        DeviceEvent::create([
            'device_id' => $device->device_id,
            'event' => 'admin_extend',
            'meta' => ['minutes' => (int) $data['minutes']],
            'created_at' => $now,
        ]);

        return redirect()->route('admin.dashboard')
            ->with('status', 'Extended '.($device->device_name ?: $device->device_id).' by '.(int) $data['minutes'].' min.');
    }

    public function disconnect(Device $device): RedirectResponse
    {
        $now = now();
        $device->accountAccess($now);
        $device->status = 'disconnected';
        $device->session_started_at = null;
        $device->session_expires_at = null;
        $device->access_counted_at = null;
        $device->save();

        DeviceEvent::create([
            'device_id' => $device->device_id,
            'event' => 'admin_disconnect',
            'meta' => [],
            'created_at' => now(),
        ]);

        return redirect()->route('admin.dashboard')
            ->with('status', 'Disconnected '.($device->device_name ?: $device->device_id).'.');
    }

    public function updateAccess(Request $request, Device $device): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'min:1', 'max:3650', 'required_without:unlimited'],
            'unlimited' => ['nullable', 'boolean'],
        ]);

        $now = now();
        $name = $device->device_name ?: $device->device_id;
        if ($request->boolean('unlimited')) {
            $device->grantUnlimitedAccess();
            $message = 'Unlimited access granted to '.$name.'.';
        } else {
            $device->extendAccessDays((int) $data['days']);
            $message = 'Added '.(int) $data['days'].' day(s) to '.$name
                .' — '.$device->accessTimeLabel().' left (counts down only while connected).';
        }
        $device->save();

        DeviceEvent::create([
            'device_id' => $device->device_id,
            'event' => 'admin_access_grant',
            'meta' => [
                'unlimited' => $request->boolean('unlimited'),
                'days' => $data['days'] ?? null,
                'remaining_seconds' => $device->accessRemainingSeconds(),
                'expires_at' => $device->accessExpiresAtProjected()?->toISOString(),
            ],
            'created_at' => $now,
        ]);

        return redirect()->route('admin.dashboard')->with('status', $message);
    }

    public function revokeAccess(Device $device): RedirectResponse
    {
        $name = $device->device_name ?: $device->device_id;
        $device->revokeAccess();
        $device->status = 'disconnected';
        $device->session_started_at = null;
        $device->session_expires_at = null;
        $device->save();

        DeviceEvent::create([
            'device_id' => $device->device_id,
            'event' => 'admin_access_revoke',
            'meta' => [],
            'created_at' => now(),
        ]);

        return redirect()->route('admin.dashboard')
            ->with('status', 'Access removed for '.$name.' — the device is blocked until you add time.');
    }

    public function toggleLogs(Device $device): RedirectResponse
    {
        $device->logs_unlocked = ! (bool) $device->logs_unlocked;
        $device->save();

        $name = $device->device_name ?: $device->device_id;
        $event = $device->logs_unlocked ? 'admin_logs_unlocked' : 'admin_logs_locked';

        DeviceEvent::create([
            'device_id' => $device->device_id,
            'event' => $event,
            'meta' => ['logs_unlocked' => (bool) $device->logs_unlocked],
            'created_at' => now(),
        ]);

        $message = $device->logs_unlocked
            ? 'Logs unlocked for '.$name.' — the app updates on its next heartbeat.'
            : 'Logs locked for '.$name.'.';

        return redirect()->route('admin.dashboard')->with('status', $message);
    }

    public function destroy(Device $device): RedirectResponse
    {
        DeviceEvent::where('device_id', $device->device_id)->delete();
        $device->delete();

        return redirect()->route('admin.dashboard')
            ->with('status', 'Device '.($device->device_name ?: $device->device_id).' deleted.');
    }
}
