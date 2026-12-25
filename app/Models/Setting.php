<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const KEY_DEFAULT_ACCESS_DAYS = 'default_access_days';

    public const KEY_FACEBOOK_PROFILE_URL = 'facebook_profile_url';

    public const KEY_ADD_TIME_PLANS = 'add_time_plans';

    public const KEY_SIM_REMINDER_TITLE = 'sim_reminder_title';

    public const KEY_SIM_REMINDER_TEXT = 'sim_reminder_text';

    public const DEFAULT_FACEBOOK_PROFILE_URL = 'https://www.facebook.com/profile.php?id=61591163795703';

    public const DEFAULT_SIM_REMINDER_TITLE = 'IMPORTANT REMINDER';

    public const DEFAULT_SIM_REMINDER_TEXT = "Use a SIM card that is NOT linked to GCash, Maya, or any bank account.\n\nSome configs have SIM blocking. If SIM blocking happens, you cannot use mobile data, but you can still receive SMS and calls.\n\nTip: Use a separate SIM for Nonoy VPN so your main number and e-wallet stay safe.\n\nFull walkthrough: tap GUIDE on the home screen (or menu \u{22EE} \u{2192} User guide).";

    /** @var array<int, array{price:int, days:int, popular:bool}> */
    public const DEFAULT_ADD_TIME_PLANS = [
        ['price' => 20, 'days' => 7, 'popular' => false],
        ['price' => 40, 'days' => 15, 'popular' => false],
        ['price' => 70, 'days' => 30, 'popular' => true],
        ['price' => 120, 'days' => 60, 'popular' => false],
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    /**
     * Free days granted to every new installation on first registration.
     * An admin-saved setting wins over the NONOY_DEFAULT_ACCESS_DAYS env
     * default; 0 means new devices get no free time until the admin grants it.
     */
    public static function defaultAccessDays(): int
    {
        $stored = static::query()
            ->where('key', self::KEY_DEFAULT_ACCESS_DAYS)
            ->value('value');

        if ($stored !== null && $stored !== '') {
            return max(0, (int) $stored);
        }

        return max(0, (int) config('nonoy.default_access_days', 1));
    }

    /**
     * Facebook profile/page link opened by the app's ADD TIME flow. Admins can
     * change it from Settings; unsafe or non-Facebook URLs fall back to the
     * built-in operator profile.
     */
    public static function facebookProfileUrl(): string
    {
        $stored = trim((string) static::query()
            ->where('key', self::KEY_FACEBOOK_PROFILE_URL)
            ->value('value'));

        return self::isAllowedFacebookUrl($stored) ? $stored : self::DEFAULT_FACEBOOK_PROFILE_URL;
    }

    /**
     * ADD TIME plans shown by the app (display order). Stored as JSON; invalid
     * or missing data falls back to the built-in defaults.
     *
     * @return array<int, array{price:int, days:int, popular:bool}>
     */
    public static function addTimePlans(): array
    {
        $stored = static::query()
            ->where('key', self::KEY_ADD_TIME_PLANS)
            ->value('value');

        if (! is_string($stored) || trim($stored) === '') {
            return self::DEFAULT_ADD_TIME_PLANS;
        }

        $decoded = json_decode($stored, true);
        $normalized = self::normalizeAddTimePlans($decoded);

        return $normalized ?? self::DEFAULT_ADD_TIME_PLANS;
    }

    /**
     * SIM safety reminder modal shown by the app on open (title + body).
     * Admin-editable from Settings; the short "version" hash lets the app
     * re-show the reminder once when the admin changes the text.
     *
     * @return array{title:string, text:string, version:string}
     */
    public static function simReminder(): array
    {
        $title = trim((string) static::query()
            ->where('key', self::KEY_SIM_REMINDER_TITLE)
            ->value('value'));
        if ($title === '') {
            $title = self::DEFAULT_SIM_REMINDER_TITLE;
        }

        $text = (string) static::query()
            ->where('key', self::KEY_SIM_REMINDER_TEXT)
            ->value('value');
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            $text = self::DEFAULT_SIM_REMINDER_TEXT;
        }

        return [
            'title' => $title,
            'text' => $text,
            'version' => substr(hash('sha256', $title."\n".$text), 0, 16),
        ];
    }

    /**
     * Normalize/validate plans input. Returns null when invalid.
     *
     * @param  mixed  $plans
     * @return array<int, array{price:int, days:int, popular:bool}>|null
     */
    public static function normalizeAddTimePlans(mixed $plans): ?array
    {
        if (! is_array($plans) || count($plans) < 1 || count($plans) > 8) {
            return null;
        }

        $normalized = [];
        foreach (array_values($plans) as $plan) {
            if (! is_array($plan)) {
                return null;
            }

            $price = $plan['price'] ?? null;
            $days = $plan['days'] ?? null;
            $popular = $plan['popular'] ?? false;

            if (filter_var($price, FILTER_VALIDATE_INT) === false || filter_var($days, FILTER_VALIDATE_INT) === false) {
                return null;
            }

            $price = (int) $price;
            $days = (int) $days;
            if ($price < 1 || $price > 100000 || $days < 1 || $days > 3650) {
                return null;
            }

            $normalized[] = [
                'price' => $price,
                'days' => $days,
                'popular' => filter_var($popular, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $normalized;
    }

    public static function isAllowedFacebookUrl(string $url): bool
    {
        if ($url === '' || strlen($url) > 500 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($scheme !== 'https') {
            return false;
        }

        return in_array($host, [
            'facebook.com',
            'www.facebook.com',
            'm.facebook.com',
            'web.facebook.com',
            'm.me',
            'messenger.com',
            'www.messenger.com',
        ], true);
    }

    public static function hasOverride(string $key): bool
    {
        return static::query()->where('key', $key)->exists();
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
