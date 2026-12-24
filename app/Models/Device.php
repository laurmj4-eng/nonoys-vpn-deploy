<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Device extends Model
{
    protected $guarded = [];

    protected $casts = [
        'app_version_code' => 'integer',
        'session_started_at' => 'datetime',
        'session_expires_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'access_unlimited' => 'boolean',
        'access_days' => 'integer',
        'access_remaining_seconds' => 'integer',
        'access_started_at' => 'datetime',
        'access_counted_at' => 'datetime',
        'access_expires_at' => 'datetime',
        'logs_unlocked' => 'boolean',
        'country_code' => 'string',
        'country_name' => 'string',
    ];

    public function logsUnlocked(): bool
    {
        return (bool) $this->logs_unlocked;
    }

    /** Status is connected AND the session has not expired. */
    public function isConnected(): bool
    {
        return $this->status === 'connected'
            && $this->session_expires_at !== null
            && $this->session_expires_at->isFuture();
    }

    /** Claimed connected but no heartbeat in the last 120 seconds. */
    public function isStale(): bool
    {
        return $this->status === 'connected'
            && $this->last_seen_at !== null
            && $this->last_seen_at->lt(now()->subSeconds(120));
    }

    /** Seconds remaining in the active session lease (0 when none/expired). */
    public function timeLeftSeconds(): int
    {
        if ($this->status !== 'connected' || $this->session_expires_at === null) {
            return 0;
        }

        $seconds = (int) round(now()->diffInSeconds($this->session_expires_at, false));

        return max(0, $seconds);
    }

    /**
     * End of the interval that should be charged for an open counting segment.
     * Time only burns while the device last reported `connected`, and stops at
     * a short grace past the last heartbeat so a device that vanished cannot
     * drain its bank while offline.
     */
    private function countedUntil(Carbon $now): Carbon
    {
        if ($this->access_counted_at === null) {
            return $now->copy();
        }

        $until = $this->access_counted_at->copy();

        if ($this->status !== 'connected') {
            return $until;
        }

        $limit = $now->copy();
        if ($this->last_seen_at !== null) {
            $grace = $this->last_seen_at->copy()->addSeconds(180);
            if ($grace->lt($limit)) {
                $limit = $grace;
            }
        }

        if ($limit->gt($until)) {
            $until = $limit;
        }

        return $until;
    }

    /**
     * Seconds of granted access remaining in the time bank. Null means
     * unlimited; 0 means no usable time (never granted, revoked, or used up).
     * While a connected counting segment is open the value includes the
     * seconds elapsed since access_counted_at, so displays tick live.
     */
    public function accessRemainingSeconds(): ?int
    {
        if ($this->access_unlimited) {
            return null;
        }

        $remaining = max(0, (int) ($this->access_remaining_seconds ?? 0));
        if ($remaining <= 0 || $this->access_counted_at === null) {
            return $remaining;
        }

        $until = $this->countedUntil(now());
        if ($until->gt($this->access_counted_at)) {
            $remaining = max(0, $remaining - ($until->getTimestamp() - $this->access_counted_at->getTimestamp()));
        }

        return $remaining;
    }

    /** True while the countdown is running: connected, session active, finite time left. */
    public function accessCounting(): bool
    {
        return ! $this->access_unlimited
            && $this->access_counted_at !== null
            && $this->isConnected()
            && (int) ($this->access_remaining_seconds ?? 0) > 0
            && $this->accessRemainingSeconds() > 0;
    }

    /** True when the access bank has usable time left (or is unlimited). */
    public function accessActive(): bool
    {
        return $this->access_unlimited || $this->accessRemainingSeconds() > 0;
    }

    /** True when the device has no usable time (no grant, revoked or used up). */
    public function accessExpired(): bool
    {
        return ! $this->accessActive();
    }

    /** True when any grant exists (time left, unlimited or used up). */
    public function hasAccessGrant(): bool
    {
        return $this->access_unlimited
            || $this->access_days !== null
            || $this->access_started_at !== null
            || (int) ($this->access_remaining_seconds ?? 0) > 0
            || $this->access_counted_at !== null;
    }

    /**
     * Projected expiry only while the device is connected and counting.
     * Null while paused because the time bank does not drain offline.
     */
    public function accessExpiresAtProjected(): ?Carbon
    {
        if (! $this->accessCounting()) {
            return null;
        }

        return now()->addSeconds((int) $this->accessRemainingSeconds());
    }

    /** Short status label for the admin dashboard. */
    public function accessStateLabel(): string
    {
        if ($this->access_unlimited) {
            return 'Unlimited';
        }

        if ($this->accessActive()) {
            return $this->accessCounting() ? 'Active' : 'Paused';
        }

        return ($this->access_days === null && $this->access_started_at === null) ? 'No time' : 'Expired';
    }

    /** Countdown label for the admin dashboard: UNLIMITED, NO TIME or Xd HH:MM:SS. */
    public function accessTimeLabel(): string
    {
        if ($this->access_unlimited) {
            return 'UNLIMITED';
        }

        if (! $this->accessActive()) {
            return 'NO TIME';
        }

        $seconds = max(0, (int) $this->accessRemainingSeconds());
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return $days > 0
            ? sprintf('%dd %02d:%02d:%02d', $days, $hours, $minutes, $secs)
            : sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }

    /**
     * Settle elapsed connected time into the access bank and stop counting.
     * Elapsed time is only charged while the device's last status is connected
     * and stops a short grace past its last heartbeat.
     */
    public function accountAccess(?Carbon $now = null): void
    {
        $now = $now ?: now();
        if ($this->access_unlimited) {
            $this->access_counted_at = null;
            return;
        }
        if ($this->access_counted_at === null) {
            return;
        }

        $until = $this->countedUntil($now);
        if ($until->gt($this->access_counted_at)) {
            $elapsed = $until->getTimestamp() - $this->access_counted_at->getTimestamp();
            $this->access_remaining_seconds = max(0, (int) ($this->access_remaining_seconds ?? 0) - $elapsed);
        }
        $this->access_counted_at = null;
    }

    /** Start counting again only when connected with an active session and time left. */
    public function syncAccessCounting(?Carbon $now = null): void
    {
        $now = $now ?: now();
        if ($this->access_unlimited || ! $this->isConnected() || (int) ($this->access_remaining_seconds ?? 0) <= 0) {
            $this->access_counted_at = null;
            return;
        }

        $this->access_counted_at = $now;
    }

    /** Reset a finite grant starting now (ignores any existing remaining time). */
    public function grantAccessDays(int $days): void
    {
        $now = now();
        $this->access_unlimited = false;
        $this->access_days = $days;
        $this->access_remaining_seconds = max(0, $days) * 86400;
        $this->access_started_at = $now;
        $this->access_expires_at = null;
        $this->access_counted_at = null;
        $this->syncAccessCounting($now);

        if ($this->exists) {
            $this->save();
        }
    }

    /**
     * Admin "Add time": settle elapsed time, then add days to the remaining
     * bank. When no usable time is left (or the grant was unlimited) a fresh
     * bank starts from the added days.
     */
    public function extendAccessDays(int $days): void
    {
        $now = now();
        $this->accountAccess($now);

        $remaining = (int) ($this->access_remaining_seconds ?? 0);
        $hasActiveFinite = ! $this->access_unlimited && $remaining > 0;

        if ($hasActiveFinite) {
            $this->access_remaining_seconds = $remaining + max(0, $days) * 86400;
            $this->access_days = (int) ($this->access_days ?? 0) + $days;
            $this->access_started_at = $this->access_started_at ?? $now;
        } else {
            $this->access_remaining_seconds = max(0, $days) * 86400;
            $this->access_days = $days;
            $this->access_started_at = $now;
        }
        $this->access_unlimited = false;
        $this->access_expires_at = null;
        $this->syncAccessCounting($now);

        if ($this->exists) {
            $this->save();
        }
    }

    /**
     * Access-time grant: add a number of seconds to the access time bank.
     * Settles elapsed connected time first so the addition is exact. An
     * unlimited grant is left untouched (returns 0).
     */
    public function extendAccessSeconds(int $seconds): int
    {
        $now = now();
        $this->accountAccess($now);

        $seconds = max(0, (int) $seconds);
        if ($this->access_unlimited || $seconds === 0) {
            if ($this->exists) {
                $this->save();
            }

            return 0;
        }

        $remaining = max(0, (int) ($this->access_remaining_seconds ?? 0));
        $hadActiveFinite = $remaining > 0;

        $this->access_remaining_seconds = $remaining + $seconds;
        $this->access_started_at = $hadActiveFinite ? ($this->access_started_at ?? $now) : $now;
        $this->access_unlimited = false;
        $this->access_expires_at = null;
        $this->syncAccessCounting($now);

        if ($this->exists) {
            $this->save();
        }

        return $seconds;
    }

    public function grantUnlimitedAccess(): void
    {
        $this->access_unlimited = true;
        $this->access_days = null;
        $this->access_remaining_seconds = null;
        $this->access_started_at = now();
        $this->access_expires_at = null;
        $this->access_counted_at = null;

        if ($this->exists) {
            $this->save();
        }
    }

    public function revokeAccess(): void
    {
        $this->access_unlimited = false;
        $this->access_days = null;
        $this->access_remaining_seconds = 0;
        $this->access_started_at = null;
        $this->access_expires_at = null;
        $this->access_counted_at = null;

        if ($this->exists) {
            $this->save();
        }
    }

    public function countryFlag(): string
    {
        $code = strtoupper(trim((string) ($this->country_code ?? '')));

        if (! preg_match('/^[A-Z]{2}$/', $code)) {
            return '🌐';
        }

        $flag = '';
        foreach (str_split($code) as $letter) {
            $flag .= mb_chr(0x1F1E6 + (ord($letter) - ord('A')), 'UTF-8');
        }

        return $flag !== '' ? $flag : '🌐';
    }

    /** Human label for the admin dashboard pill. */
    public function stateLabel(): string
    {
        if ($this->status === 'connected') {
            if (! $this->isConnected()) {
                return 'EXPIRED';
            }

            return $this->isStale() ? 'STALE' : 'CONNECTED';
        }

        return 'DISCONNECTED';
    }
}
