<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConfigPack;
use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\Release;
use App\Models\Setting;
use App\Services\GeoIpResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:64'],
            'device_name' => ['required', 'string', 'max:120'],
            'manufacturer' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:80'],
            'android_release' => ['nullable', 'string', 'max:32'],
            'android_sdk' => ['nullable', 'string', 'max:16'],
            'app_version_code' => ['nullable', 'integer', 'min:0'],
            'app_version_name' => ['nullable', 'string', 'max:60'],
            'pack_version' => ['nullable', 'string', 'max:60'],
            'config_profile' => ['nullable', 'string', 'max:120'],
            'server_mode' => ['nullable', 'string', 'max:80'],
        ]);

        $device = Device::firstOrNew(['device_id' => $data['device_id']]);
        $isNew = ! $device->exists;

        foreach ([
            'device_name', 'manufacturer', 'model', 'android_release', 'android_sdk',
            'app_version_code', 'app_version_name', 'pack_version',
            'config_profile', 'server_mode',
        ] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $device->{$field} = $data[$field];
            }
        }

        $headerCountry = $request->headers->get('CF-IPCountry') ?? $request->headers->get('X-Country-Code');
        $country = app(GeoIpResolver::class)->resolve($request->ip(), $headerCountry);
        if ($country !== null) {
            $device->country_code = $country['code'];
            $device->country_name = $country['name'];
        }

        if ($isNew) {
            $device->status = 'disconnected';
            $device->app_version_code = $device->app_version_code ?? 0;

            // Admin-editable setting (Settings page) overrides NONOY_DEFAULT_ACCESS_DAYS.
            $defaultDays = Setting::defaultAccessDays();
            if ($defaultDays > 0) {
                $device->grantAccessDays($defaultDays);
            } else {
                // No automatic time: the device is blocked until the admin
                // grants days or unlimited access from the dashboard.
                $device->revokeAccess();
            }
        }

        $device->last_ip = $request->ip();
        $device->save();

        DeviceEvent::create([
            'device_id' => $device->device_id,
            'event' => $isNew ? 'registered' : 'reregistered',
            'meta' => ['device_name' => $device->device_name],
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'logs_unlocked' => (bool) $device->logs_unlocked,
            'profile_url' => Setting::facebookProfileUrl(),
            'add_time_plans' => Setting::addTimePlans(),
            'sim_reminder' => Setting::simReminder(),
            'device' => [
                'device_id' => $device->device_id,
                'device_name' => $device->device_name,
                'status' => $device->status,
                'logs_unlocked' => (bool) $device->logs_unlocked,
                'country_code' => $device->country_code,
                'country_name' => $device->country_name,
                'country_flag' => $device->countryFlag(),
            ],
            'access' => $this->accessPayload($device),
            'session_ttl_seconds' => max(1, (int) config('nonoy.session_ttl_minutes')) * 60,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:64'],
            'status' => ['required', 'in:connected,disconnected'],
            'app_version_code' => ['nullable', 'integer', 'min:0'],
            'app_version_name' => ['nullable', 'string', 'max:60'],
            'pack_version' => ['nullable', 'string', 'max:60'],
            'device_name' => ['nullable', 'string', 'max:120'],
            'config_profile' => ['nullable', 'string', 'max:120'],
            'server_mode' => ['nullable', 'string', 'max:80'],
        ]);

        $device = Device::where('device_id', $data['device_id'])->first();
        if (! $device) {
            return response()->json(['ok' => false, 'error' => 'device_not_registered'], 404);
        }

        foreach (['app_version_code', 'app_version_name', 'pack_version', 'device_name', 'config_profile', 'server_mode'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $device->{$field} = $data[$field];
            }
        }

        $headerCountry = $request->headers->get('CF-IPCountry') ?? $request->headers->get('X-Country-Code');
        $country = app(GeoIpResolver::class)->resolve($request->ip(), $headerCountry);
        if ($country !== null) {
            $device->country_code = $country['code'];
            $device->country_name = $country['name'];
        }

        $now = now();

        // Settle connected time earned since the previous heartbeat before
        // advancing last_seen_at. A disconnected device pauses here and does
        // not burn any access time; a vanished device stops at the grace cap.
        $device->accountAccess($now);

        $device->last_seen_at = $now;
        $device->last_ip = $request->ip();

        if ($data['status'] === 'connected' && ! $device->accessActive()) {
            // No usable time: keep the device offline and return the expired
            // access state so the app shows NO TIME and refuses to connect.
            if ($device->status === 'connected') {
                DeviceEvent::create([
                    'device_id' => $device->device_id,
                    'event' => 'access_blocked',
                    'meta' => ['access_expired' => true, 'remaining_seconds' => 0],
                    'created_at' => $now,
                ]);
            }
            $device->status = 'disconnected';
            $device->session_started_at = null;
            $device->session_expires_at = null;
            $device->access_counted_at = null;
        } elseif ($data['status'] === 'connected') {
            $hasActiveSession = $device->status === 'connected'
                && $device->session_expires_at !== null
                && $device->session_expires_at->isFuture();

            if (! $hasActiveSession) {
                $device->session_started_at = $now;
                $device->session_expires_at = $now->copy()
                    ->addMinutes(max(1, (int) config('nonoy.session_ttl_minutes')));
                DeviceEvent::create([
                    'device_id' => $device->device_id,
                    'event' => 'connected',
                    'meta' => ['ip' => $request->ip()],
                    'created_at' => $now,
                ]);
            }
            $device->status = 'connected';
            $device->access_counted_at = $device->access_unlimited ? null : $now;
        } else {
            if ($device->status === 'connected') {
                DeviceEvent::create([
                    'device_id' => $device->device_id,
                    'event' => 'disconnected',
                    'meta' => [],
                    'created_at' => $now,
                ]);
            }
            $device->status = 'disconnected';
            $device->session_started_at = null;
            $device->session_expires_at = null;
            $device->access_counted_at = null;
        }

        $device->save();

        $latest = Release::where('is_active', true)->orderByDesc('version_code')->first();
        $pack = ConfigPack::where('is_active', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'ok' => true,
            'logs_unlocked' => (bool) $device->logs_unlocked,
            'profile_url' => Setting::facebookProfileUrl(),
            'add_time_plans' => Setting::addTimePlans(),
            'sim_reminder' => Setting::simReminder(),
            'access' => $this->accessPayload($device),
            'time_left_seconds' => $device->timeLeftSeconds(),
            'session_started_at' => optional($device->session_started_at)->toIso8601String(),
            'session_expires_at' => optional($device->session_expires_at)->toIso8601String(),
            'server_time' => $now->toIso8601String(),
            'update' => [
                'app_version_code' => $latest?->version_code,
                'pack_version' => $pack?->pack_version,
                'app_update_available' => $latest ? $latest->version_code > (int) $device->app_version_code : false,
                'pack_update_available' => $pack ? $pack->pack_version !== (string) ($device->pack_version ?? '') : false,
            ],
        ]);
    }

    /**
     * @return array{unlimited: bool, days: ?int, started_at: ?string, expires_at: ?string, remaining_seconds: ?int, expired: bool, counting: bool}
     *
     * Access is a time bank. remaining_seconds is null for unlimited, 0 when
     * there is no usable time (never granted, revoked, or used up), and the
     * paused balance while disconnected. It only drains while `counting` is
     * true (connected heartbeat + active session); expires_at is the projected
     * drain time while counting and null while paused.
     */
    private function accessPayload(Device $device): array
    {
        return [
            'unlimited' => (bool) ($device->access_unlimited ?? false),
            'days' => $device->access_days !== null ? (int) $device->access_days : null,
            'started_at' => optional($device->access_started_at)->toIso8601String(),
            'expires_at' => optional($device->accessExpiresAtProjected())->toIso8601String(),
            'remaining_seconds' => $device->accessRemainingSeconds(),
            'expired' => $device->accessExpired(),
            'counting' => $device->accessCounting(),
        ];
    }
}
