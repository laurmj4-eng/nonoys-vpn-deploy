<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $defaultAccessDays = Setting::defaultAccessDays();
        $source = Setting::hasOverride(Setting::KEY_DEFAULT_ACCESS_DAYS)
            ? 'Saved in admin settings'
            : 'Environment default (NONOY_DEFAULT_ACCESS_DAYS)';
        $facebookProfileUrl = Setting::facebookProfileUrl();
        $facebookSource = Setting::hasOverride(Setting::KEY_FACEBOOK_PROFILE_URL)
            ? 'Saved in admin settings'
            : 'Default operator profile';
        $addTimePlans = Setting::addTimePlans();
        $simReminder = Setting::simReminder();

        return view('admin.settings', compact(
            'defaultAccessDays',
            'source',
            'facebookProfileUrl',
            'facebookSource',
            'addTimePlans',
            'simReminder'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_access_days' => ['required', 'integer', 'min:0', 'max:365'],
            'facebook_profile_url' => [
                'sometimes',
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || ! Setting::isAllowedFacebookUrl(trim($value))) {
                        $fail('Enter a valid https Facebook or Messenger link (facebook.com, m.me, or messenger.com).');
                    }
                },
            ],
            'plans' => ['sometimes', 'array', 'min:1', 'max:8'],
            'plans.*.price' => ['required', 'integer', 'min:1', 'max:100000'],
            'plans.*.days' => ['required', 'integer', 'min:1', 'max:3650'],
            'plans.*.popular' => ['nullable', 'boolean'],
            'sim_reminder_title' => ['sometimes', 'required', 'string', 'max:80'],
            'sim_reminder_text' => ['sometimes', 'required', 'string', 'max:2000'],
        ]);

        $days = (int) $data['default_access_days'];

        $plansSaved = false;
        $normalizedPlans = null;
        if ($request->has('plans')) {
            $incomingPlans = [];
            foreach (array_values($request->input('plans', [])) as $plan) {
                if (! is_array($plan)) {
                    continue;
                }
                $incomingPlans[] = [
                    'price' => (int) ($plan['price'] ?? 0),
                    'days' => (int) ($plan['days'] ?? 0),
                    'popular' => filter_var($plan['popular'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];
            }
            $normalizedPlans = Setting::normalizeAddTimePlans($incomingPlans);
            if ($normalizedPlans === null) {
                return back()->withErrors(['plans' => 'ADD TIME plans are invalid. Check prices, days, and keep 1 to 8 plans.'])->withInput();
            }
            $plansSaved = true;
        }

        // Persist only after every field (including plans) validated.
        Setting::put(Setting::KEY_DEFAULT_ACCESS_DAYS, (string) $days);

        if (array_key_exists('facebook_profile_url', $data)) {
            Setting::put(Setting::KEY_FACEBOOK_PROFILE_URL, trim($data['facebook_profile_url']));
        }

        if ($plansSaved && $normalizedPlans !== null) {
            Setting::put(Setting::KEY_ADD_TIME_PLANS, json_encode($normalizedPlans, JSON_UNESCAPED_SLASHES));
        }

        $reminderSaved = false;
        if (array_key_exists('sim_reminder_title', $data)) {
            Setting::put(Setting::KEY_SIM_REMINDER_TITLE, trim($data['sim_reminder_title']));
            $reminderSaved = true;
        }
        if (array_key_exists('sim_reminder_text', $data)) {
            $text = trim(str_replace(["\r\n", "\r"], "\n", $data['sim_reminder_text']));
            Setting::put(Setting::KEY_SIM_REMINDER_TEXT, $text);
            $reminderSaved = true;
        }

        $message = $days > 0
            ? 'Free days for new users saved: '.$days.' day(s) on first registration.'
            : 'Free days for new users saved: 0 (new devices get no free time until you add days).';
        if (array_key_exists('facebook_profile_url', $data)) {
            $message .= ' Facebook profile link saved.';
        }
        if ($plansSaved) {
            $message .= ' ADD TIME plans saved.';
        }
        if ($reminderSaved) {
            $message .= ' SIM reminder text saved.';
        }

        return redirect()->route('admin.settings')->with('status', $message);
    }
}
