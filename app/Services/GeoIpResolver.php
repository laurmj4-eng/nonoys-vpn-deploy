<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeoIpResolver
{
    /**
     * @return array<string, string>|null keys: code, name
     */
    public function resolve(?string $ip, ?string $headerCountry = null): ?array
    {
        $code = $this->normalizeCode($headerCountry);
        if ($code !== null) {
            return ['code' => $code, 'name' => $this->nameFor($code)];
        }

        if ($ip === null || trim($ip) === '' || ! $this->isPublicIp($ip)) {
            return null;
        }

        if (app()->runningUnitTests() || ! (bool) config('nonoy.geoip_enabled', true)) {
            return null;
        }

        $cacheKey = 'geoip:'.$ip;
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && isset($cached['code'], $cached['name'])) {
            return $cached;
        }

        try {
            $response = Http::timeout(2)->get("http://ip-api.com/json/{$ip}?fields=status,countryCode,country");
            if (! $response->ok()) {
                return null;
            }

            $data = $response->json();
            if (! is_array($data) || ($data['status'] ?? null) !== 'success') {
                return null;
            }

            $lookupCode = $this->normalizeCode(is_string($data['countryCode'] ?? null) ? $data['countryCode'] : null);
            if ($lookupCode === null) {
                return null;
            }

            $lookupName = isset($data['country']) && is_string($data['country']) && trim($data['country']) !== ''
                ? trim($data['country'])
                : $this->nameFor($lookupCode);

            $result = ['code' => $lookupCode, 'name' => $lookupName];
            Cache::put($cacheKey, $result, now()->addHours(24));

            return $result;
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeCode(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }

        $code = strtoupper(trim($code));
        if (! preg_match('/^[A-Z]{2}$/', $code)) {
            return null;
        }

        return $code;
    }

    private function nameFor(string $code): string
    {
        $names = [
            'PH' => 'Philippines',
            'SG' => 'Singapore',
            'ID' => 'Indonesia',
            'IN' => 'India',
            'DE' => 'Germany',
            'FI' => 'Finland',
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'MY' => 'Malaysia',
            'TH' => 'Thailand',
            'VN' => 'Vietnam',
            'JP' => 'Japan',
            'KR' => 'South Korea',
            'CN' => 'China',
            'HK' => 'Hong Kong',
            'TW' => 'Taiwan',
            'AE' => 'United Arab Emirates',
            'SA' => 'Saudi Arabia',
            'AU' => 'Australia',
            'CA' => 'Canada',
        ];

        return $names[$code] ?? $code;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
