@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $totalDevices = (int) $stats['total_devices'];
        $onlineDevices = (int) $stats['connected'];
        $withAccess = (int) $stats['with_access'];
        $noAccess = (int) $stats['no_access'];
        $coreLive = $onlineDevices > 0;
        $coreState = $coreLive ? 'live' : 'idle';
        $ratio = function (int $count) use ($totalDevices): int {
            if ($totalDevices <= 0) {
                return 0;
            }

            return max(0, min(100, (int) round($count / $totalDevices * 100)));
        };
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Device control</h1>
            <p class="page-sub">Add time, unlock unlimited access, or cut off a device. Changes apply on the app's next heartbeat (within 60 seconds).</p>
        </div>
        <span class="chip">{{ $stats['total_devices'] }} devices · {{ $stats['connected'] }} online</span>
    </div>

    <section class="deck card" aria-label="Core telemetry">
        <div class="deck-core">
            <div class="rc-shell rc-shell--hero">
                <span class="rc-radar" aria-hidden="true"></span>
                @include('partials.robot-core', ['state' => $coreState, 'uid' => 'hero'])
            </div>
            <div class="deck-core-caption">
                <span class="hud-led {{ $coreLive ? 'is-live' : '' }}" aria-hidden="true"></span>
                <span class="deck-core-state">{{ $coreLive ? 'Core linked' : 'Core standby' }}</span>
                <span class="deck-core-sub">{{ $onlineDevices }} / {{ $totalDevices }} nodes online</span>
            </div>
        </div>

        <div class="deck-panel">
            <div class="deck-head">
                <h2 class="card-title">Core telemetry</h2>
                <span class="chip">{{ $coreLive ? 'link active' : 'awaiting nodes' }}</span>
            </div>

            <div class="stats">
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Total Devices</span>
                        <span class="stat-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></svg>
                        </span>
                    </div>
                    <span class="stat-value accent">{{ $stats['total_devices'] }}</span>
                    <span class="stat-hint">Registered installs</span>
                    <span class="stat-meter is-bus" aria-hidden="true"><i></i></span>
                </div>
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">Online Now</span>
                        <span class="stat-icon is-success" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5a10 10 0 0 1 14 0"/><path d="M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19" r="1"/></svg>
                        </span>
                    </div>
                    <span class="stat-value accent">{{ $stats['connected'] }}</span>
                    <span class="stat-hint">Active VPN sessions</span>
                    <span class="stat-meter is-success" aria-hidden="true"><i style="width: {{ $ratio($onlineDevices) }}%"></i></span>
                </div>
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">With Access</span>
                        <span class="stat-icon is-success" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="M11 12l8-8"/><path d="M16 7l2.5 2.5"/><path d="M18.5 4.5L21 7"/></svg>
                        </span>
                    </div>
                    <span class="stat-value accent">{{ $stats['with_access'] }}</span>
                    <span class="stat-hint">Timed or unlimited</span>
                    <span class="stat-meter" aria-hidden="true"><i style="width: {{ $ratio($withAccess) }}%"></i></span>
                </div>
                <div class="stat">
                    <div class="stat-top">
                        <span class="stat-label">No Time</span>
                        <span class="stat-icon is-error" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/><path d="M4.5 4.5l15 15"/></svg>
                        </span>
                    </div>
                    <span class="stat-value is-error">{{ $stats['no_access'] }}</span>
                    <span class="stat-hint">Blocked until time added</span>
                    <span class="stat-meter is-error" aria-hidden="true"><i style="width: {{ $ratio($noAccess) }}%"></i></span>
                </div>
            </div>
        </div>
    </section>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Registered Devices</h2>
            <span class="card-meta">
                {{ count($devices) }} devices
                @if (!empty($stats['latest_release']))
                    · app {{ $stats['latest_release']->version_name }}
                @endif
                @if (!empty($stats['active_pack']))
                    · pack {{ $stats['active_pack']->pack_version }}
                @endif
            </span>
        </div>

        <div class="device-grid">
            @forelse ($devices as $device)
                @php
                    $isRawConnected = $device->status === 'connected';
                    $accessUnlimited = (bool) $device->access_unlimited;
                    $accessActive = $device->accessActive();
                    $accessCounting = $device->accessCounting();
                    $accessExpiry = $device->accessExpiresAtProjected();
                    $isConnected = $accessActive && $isRawConnected && $device->isConnected();
                    $isStale = $isConnected && $device->isStale();
                    $isExpiredSession = $accessActive && $isRawConnected && ! $device->isConnected();
                    $seconds = (int) ($device->timeLeftSeconds());
                    $sessionLabel = sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
                    $accessPill = $accessUnlimited || ($accessActive && $accessCounting)
                        ? 'pill-success'
                        : ($accessActive ? 'pill-warning' : 'pill-error');
                    $accessSeconds = (int) ($device->accessRemainingSeconds() ?? 0);
                    $deviceName = $device->device_name ?: 'Unknown device';
                    $hardware = trim(($device->manufacturer ?? '') . ' ' . ($device->model ?? ''));
                    $countryLine = trim(($device->country_name ?? '') . ($device->country_code ? ' ('.$device->country_code.')' : '')) ?: 'Unknown country';
                    $gaugeTone = $accessUnlimited
                        ? 'gauge--success'
                        : ($accessActive
                            ? ($accessCounting ? 'gauge--accent' : 'gauge--warning gauge--paused')
                            : 'gauge--error');
                    if ($accessUnlimited) {
                        $gaugePct = 100;
                    } elseif ($accessActive) {
                        $bankSeconds = max(1, ((int) ($device->access_days ?? 0)) * 86400);
                        $gaugePct = max(2, min(100, (int) round($accessSeconds / $bankSeconds * 100)));
                    } else {
                        $gaugePct = 0;
                    }
                @endphp
                <article class="device-card{{ $isConnected ? ' is-online' : '' }}">
                    <div class="device-head">
                        <span class="flag-badge" aria-hidden="true">{{ $device->countryFlag() }}</span>
                        <div class="device-id">
                            <h3 class="device-name">{{ $deviceName }}</h3>
                            <p class="device-sub">
                                {{ $countryLine }}
                                @if ($hardware !== '')
                                    · {{ $hardware }}
                                @endif
                                @if ($device->android_release)
                                    · Android {{ $device->android_release }}
                                @endif
                            </p>
                        </div>
                        @if ($isStale)
                            <span class="pill pill-warning">Stale</span>
                        @elseif ($isConnected)
                            <span class="pill pill-success">Connected</span>
                        @elseif ($isExpiredSession)
                            <span class="pill pill-error">Session ended</span>
                        @else
                            <span class="pill pill-muted">Disconnected</span>
                        @endif
                    </div>

                    <div class="device-meta">
                        <div class="meta-item">
                            <span class="meta-label">App</span>
                            <span class="meta-value mono">{{ $device->app_version_name ?: '—' }}@if ($device->app_version_code) <span class="muted">vc {{ $device->app_version_code }}</span>@endif</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Pack</span>
                            <span class="meta-value mono">{{ $device->pack_version ?: '—' }}</span>
                        </div>
                        <div class="meta-item meta-wide">
                            <span class="meta-label">Device ID</span>
                            <span class="meta-value mono">{{ $device->device_id }}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Last seen</span>
                            <span class="meta-value" @if ($device->last_seen_at) title="{{ $device->last_seen_at->format('Y-m-d H:i:s') }}" @endif>
                                {{ $device->last_seen_at ? $device->last_seen_at->diffForHumans() : '—' }}
                            </span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Session</span>
                            <span class="meta-value">
                                @if ($isConnected)
                                    Online · {{ $sessionLabel }} left
                                @elseif ($isExpiredSession)
                                    Session lease ended
                                @else
                                    Offline
                                @endif
                            </span>
                        </div>
                    </div>

                    <section class="access-box" aria-label="Access for {{ $deviceName }}">
                        <div class="access-top">
                            <span class="access-label">Access · time left</span>
                            <div class="access-pills">
                                <span class="pill {{ $device->logs_unlocked ? 'pill-success' : 'pill-muted' }}" title="Admin-controlled device log access">{{ $device->logs_unlocked ? 'LOGS UNLOCKED' : 'LOGS LOCKED' }}</span>
                                <span class="pill {{ $accessPill }}">{{ $device->accessStateLabel() }}</span>
                            </div>
                        </div>
                        <div class="access-time">
                            <div class="gauge {{ $gaugeTone }}" style="--pct: {{ $gaugePct }};" aria-hidden="true">
                                <span class="gauge-core">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
                                </span>
                            </div>
                            <div class="access-time-main">
                                @if ($accessUnlimited)
                                    <span class="time-left is-unlimited">UNLIMITED</span>
                                    <span class="access-expiry">No expiry — this device can connect anytime.</span>
                                @elseif ($accessActive)
                                    <span class="time-left" data-seconds="{{ $accessSeconds }}" data-paused="{{ $accessCounting ? '0' : '1' }}" data-expired-label="NO TIME">{{ $device->accessTimeLabel() }}</span>
                                    @if ($accessCounting)
                                        <span class="access-expiry">
                                            Counting down while connected
                                            @if ($accessExpiry)
                                                · projected end {{ $accessExpiry->format('M j, Y H:i') }}
                                            @endif
                                            .
                                        </span>
                                    @else
                                        <span class="access-expiry">Paused while disconnected — the countdown resumes when this device connects.</span>
                                    @endif
                                @else
                                    <span class="time-left expired">NO TIME</span>
                                    <span class="access-expiry">
                                        @if ($device->access_days)
                                            Time used up ({{ $device->access_days }} day(s) granted). Add days or make it unlimited.
                                        @else
                                            No time granted. The app shows NO TIME and blocks connecting until you add days or unlimited.
                                        @endif
                                    </span>
                                @endif
                            </div>
                        </div>

                        <form class="quick-add" method="POST" action="{{ route('admin.devices.access', $device) }}">
                            @csrf
                            <label class="sr-only" for="days-{{ $device->id }}">Days for {{ $deviceName }}</label>
                            <div class="day-input-row">
                                <input id="days-{{ $device->id }}" name="days" type="number" min="1" max="3650" step="1" inputmode="numeric" value="{{ old('days', 1) }}" required aria-label="Days to add">
                                <button type="submit" class="btn btn-primary">{{ $accessUnlimited ? 'Set days' : 'Add time' }}</button>
                            </div>
                            <div class="preset-row" role="group" aria-label="Quick day presets">
                                <button type="button" class="preset" data-days="7" aria-pressed="false">+7 days · ₱20</button>
                                <button type="button" class="preset" data-days="15" aria-pressed="false">+15 days · ₱40</button>
                                <button type="button" class="preset" data-days="30" aria-pressed="false">+30 days · ₱70</button>
                                <button type="button" class="preset" data-days="60" aria-pressed="false">+60 days · ₱120</button>
                            </div>
                        </form>

                        <div class="access-actions">
                            @if ($isConnected)
                                <form method="POST" action="{{ route('admin.devices.extend', $device) }}">
                                    @csrf
                                    <input type="hidden" name="minutes" value="60">
                                    <button type="submit" class="btn btn-sm">+1h session</button>
                                </form>
                                <form method="POST" action="{{ route('admin.devices.extend', $device) }}">
                                    @csrf
                                    <input type="hidden" name="minutes" value="720">
                                    <button type="submit" class="btn btn-sm">+12h</button>
                                </form>
                            @endif
                            @if (! $accessUnlimited)
                                <form method="POST" action="{{ route('admin.devices.access', $device) }}">
                                    @csrf
                                    <input type="hidden" name="unlimited" value="1">
                                    <button type="submit" class="btn btn-sm">Make unlimited</button>
                                </form>
                            @endif
                            @if ($device->hasAccessGrant())
                                <form method="POST" action="{{ route('admin.devices.access.revoke', $device) }}" onsubmit="return confirm('Remove all time from this device? It will be blocked until you add time.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Remove time</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.devices.logs', $device) }}" aria-label="{{ $device->logs_unlocked ? 'Lock logs for' : 'Unlock logs for' }} {{ $deviceName }}">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $device->logs_unlocked ? 'btn-danger' : '' }}">{{ $device->logs_unlocked ? 'Lock logs' : 'Unlock logs' }}</button>
                            </form>
                            @if ($isRawConnected || $device->session_expires_at !== null)
                                <form method="POST" action="{{ route('admin.devices.disconnect', $device) }}" onsubmit="return confirm('End the VPN session for this device?');">
                                    @csrf
                                    <button type="submit" class="btn btn-sm">Disconnect</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.devices.destroy', $device) }}" onsubmit="return confirm('Delete this device and its history?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </div>
                    </section>
                </article>
            @empty
                <div class="empty-wrap">
                    <div class="empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18.5h3"/><path d="M9.5 8.5h5"/></svg>
                    </div>
                    <div class="empty-title">No devices yet.</div>
                    <div class="empty-text">
                        Open Nonoy VPN on the phone once with data on. It registers automatically and shows up
                        here with
                        @if ((int) config('nonoy.default_access_days', 1) > 0)
                            <strong>{{ (int) config('nonoy.default_access_days', 1) }} free day{{ (int) config('nonoy.default_access_days', 1) === 1 ? '' : 's' }}</strong>
                            of access (counts down only while connected); add days or make it unlimited to extend.
                        @else
                            <strong>No time</strong>; add days or make it unlimited to let it connect.
                        @endif
                    </div>
                    <span class="empty-code">register → POST /api/v1/devices/register · heartbeat every 60s</span>
                </div>
            @endforelse
        </div>
    </div>
@endsection
