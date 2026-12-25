@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    @php
        $dayLabel = (int) $defaultAccessDays === 1 ? '1 day' : (int) $defaultAccessDays.' days';
        $value = old('default_access_days', $defaultAccessDays);
        $profileUrlValue = old('facebook_profile_url', $facebookProfileUrl);
        $plansValue = old('plans', $addTimePlans);
        if (!is_array($plansValue) || count($plansValue) === 0) {
            $plansValue = $addTimePlans;
        }
        $plansValue = array_values($plansValue);
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Settings</h1>
            <p class="page-sub">Control what a brand-new installation gets the first time it registers, the Facebook page link the app opens for the FACEBOOK PAGE support button and ADD TIME, the load plans shown in the app, and the SIM reminder popup text. Free-day and plan changes apply to new device responses after save; existing device balances are not reset.</p>
        </div>
        <span class="chip">{{ $dayLabel }} free for new users</span>
    </div>

    <div class="hud-summary" aria-label="Free trial summary">
        <div class="hud-tile is-live">
            <span class="hud-tile-label">Free days for new users</span>
            <span class="hud-tile-value">{{ (int) $defaultAccessDays }}</span>
            <span class="hud-tile-sub">{{ $dayLabel }} granted on first install</span>
        </div>
        <div class="hud-tile">
            <span class="hud-tile-label">Source</span>
            <span class="hud-tile-value" style="font-size: 13px;">{{ $source }}</span>
            <span class="hud-tile-sub">admin setting overrides env default</span>
        </div>
        <div class="hud-tile">
            <span class="hud-tile-label">Countdown</span>
            <span class="hud-tile-value">Paused</span>
            <span class="hud-tile-sub">free time burns only while connected</span>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">App settings</h2>
            <span class="card-meta">Applies on next app open / heartbeat</span>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" id="settings-form">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="default_access_days">Free days for a new user</label>
                    <input id="default_access_days" name="default_access_days" type="number" min="0" max="365" step="1" required
                           value="{{ $value }}" class="mono" inputmode="numeric">
                    <div class="field-hint">Default is <strong>1</strong> day. Set <strong>0</strong> to give no free time (paid activation only). Free time counts down only while the VPN is connected. After free time is used up, the user gets the ADD TIME screen to pay via GCash/Maya and message you on Facebook.</div>
                </div>
                <div class="field" style="grid-column: 1 / -1;">
                    <label for="facebook_profile_url">Facebook page link (support and ADD TIME)</label>
                    <input id="facebook_profile_url" name="facebook_profile_url" type="url" required
                           value="{{ $profileUrlValue }}" placeholder="https://www.facebook.com/profile.php?id=..."
                           maxlength="500" inputmode="url" autocomplete="off">
                    <div class="field-hint">
                        Powers the app's FACEBOOK PAGE support button (“If you have any questions, just click this link”) and is opened when a user taps a load plan or “Message us on Facebook”. Must be a Facebook or Messenger <strong>https</strong> link (facebook.com, m.me, or messenger.com).
                        Current source: <strong>{{ $facebookSource }}</strong>. Changes sync to the app on its next register, heartbeat, or update check.
                    </div>
                    <div class="link-preview">
                        <span class="link-preview-label">Target link</span>
                        <a id="facebook-link-preview" class="link-preview-url" href="{{ $facebookProfileUrl }}" target="_blank" rel="noopener noreferrer">{{ $facebookProfileUrl }}</a>
                        <a id="facebook-link-open" class="link-preview-open" href="{{ $facebookProfileUrl }}" target="_blank" rel="noopener noreferrer">Open ›</a>
                    </div>
                    @error('facebook_profile_url')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field" style="grid-column: 1 / -1;">
                    <label for="sim_reminder_title">SIM reminder title (shown in app)</label>
                    <input id="sim_reminder_title" name="sim_reminder_title" type="text" required
                           value="{{ old('sim_reminder_title', $simReminder['title']) }}"
                           maxlength="80" autocomplete="off">
                    @error('sim_reminder_title')
                        <div class="field-error">{{ $message }}</div>
                    @enderror

                    <label for="sim_reminder_text" style="margin-top:12px;">SIM reminder text (shown in app)</label>
                    <textarea id="sim_reminder_text" name="sim_reminder_text" rows="8" required
                              maxlength="2000" class="mono">{{ old('sim_reminder_text', $simReminder['text']) }}</textarea>
                    @error('sim_reminder_text')
                        <div class="field-error">{{ $message }}</div>
                    @enderror
                    <div class="field-hint">
                        The <strong>IMPORTANT REMINDER</strong> popup shown when the app opens. It shows on every app open until the user ticks <strong>Don't show this reminder again</strong> and taps I UNDERSTAND. Blank lines separate paragraphs. The app picks up changes on its next update check and shows the reminder again when the text changes (until each user ticks the opt-out again).
                    </div>
                </div>

                <div class="field" style="grid-column: 1 / -1;">
                    <label>ADD TIME plans (shown in app)</label>
                    <div class="field-hint" style="margin-bottom:10px;">Set the price and days for each load plan. The app reads these plans from the server on register, heartbeat, and update check. Keep 1 to 8 plans.</div>
                    @error('plans')
                        <div class="field-error" style="margin-bottom:8px;">{{ $message }}</div>
                    @enderror
                    @foreach (['plans.*.price','plans.*.days','plans.*.popular'] as $planErr)
                        @error($planErr)
                            <div class="field-error" style="margin-bottom:8px;">{{ $message }}</div>
                        @enderror
                    @endforeach
                    <div id="plans-rows" style="display:flex; flex-direction:column; gap:10px;">
                        @foreach ($plansValue as $i => $plan)
                            <div class="plan-row" data-plan-row>
                                <div class="plan-field">
                                    <label for="plan-price-{{ $i }}">Price (₱)</label>
                                    <input id="plan-price-{{ $i }}" type="number" min="1" max="100000" step="1" required class="mono"
                                           name="plans[{{ $i }}][price]" value="{{ (int) ($plan['price'] ?? 0) }}" inputmode="numeric">
                                </div>
                                <div class="plan-field">
                                    <label for="plan-days-{{ $i }}">Days</label>
                                    <input id="plan-days-{{ $i }}" type="number" min="1" max="3650" step="1" required class="mono"
                                           name="plans[{{ $i }}][days]" value="{{ (int) ($plan['days'] ?? 0) }}" inputmode="numeric">
                                </div>
                                <div class="plan-field plan-field-check">
                                    <label class="check">
                                        <input type="checkbox" name="plans[{{ $i }}][popular]" value="1" {{ !empty($plan['popular']) ? 'checked' : '' }}>
                                        <span>BEST VALUE</span>
                                    </label>
                                </div>
                                <div class="plan-field plan-field-remove">
                                    <button type="button" class="btn btn-sm" data-remove-plan aria-label="Remove plan {{ $i + 1 }}">Remove</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div style="margin-top:10px;">
                        <button type="button" class="btn" id="add-plan-btn">+ Add plan</button>
                        <span class="field-hint" style="margin-left:8px;">Max 8 plans.</span>
                    </div>
                </div>

                <div class="field" style="grid-column: 1 / -1;">
                    <label>Good to know</label>
                    <div class="field-hint" style="padding-top: 6px;">
                        • Only brand-new device IDs receive free days once.<br>
                        • Re-registering the same device does not reset or add free days.<br>
                        • You can still add time manually with the +7 / +15 / +30 / +60 day buttons on the dashboard.<br>
                        • Changing the Facebook link or ADD TIME plans updates the app on its next register/heartbeat/update check (no reinstall needed).<br>
                        • Changing the SIM reminder title/text updates the app on its next update check (no reinstall needed); a changed reminder is shown again even to users who previously ticked Don't show this reminder again.
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save settings</button>
            </div>
        </form>
    </div>

    <template id="plan-row-template">
        <div class="plan-row" data-plan-row>
            <div class="plan-field">
                <label>Price (₱)</label>
                <input type="number" min="1" max="100000" step="1" required class="mono" data-name="price" value="0" inputmode="numeric" aria-label="Price in pesos">
            </div>
            <div class="plan-field">
                <label>Days</label>
                <input type="number" min="1" max="3650" step="1" required class="mono" data-name="days" value="1" inputmode="numeric" aria-label="Days">
            </div>
            <div class="plan-field plan-field-check">
                <label class="check">
                    <input type="checkbox" data-name="popular" value="1">
                    <span>BEST VALUE</span>
                </label>
            </div>
            <div class="plan-field plan-field-remove">
                <button type="button" class="btn btn-sm" data-remove-plan aria-label="Remove plan">Remove</button>
            </div>
        </div>
    </template>

    <script>
        (function () {
            var rows = document.getElementById('plans-rows');
            var addBtn = document.getElementById('add-plan-btn');
            var tpl = document.getElementById('plan-row-template');
            if (!rows || !addBtn || !tpl) return;

            function reindex() {
                var list = rows.querySelectorAll('[data-plan-row]');
                list.forEach(function (row, idx) {
                    row.querySelectorAll('input').forEach(function (input) {
                        var name = input.getAttribute('data-name');
                        if (name === 'price') input.name = 'plans[' + idx + '][price]';
                        if (name === 'days') input.name = 'plans[' + idx + '][days]';
                        if (name === 'popular') input.name = 'plans[' + idx + '][popular]';
                        // also fix pre-rendered names
                        if (!name && input.name) {
                            input.name = input.name.replace(/plans\[\d+\]/, 'plans[' + idx + ']');
                        }
                    });
                });
                addBtn.disabled = list.length >= 8;
                var onlyOne = list.length <= 1;
                rows.querySelectorAll('[data-remove-plan]').forEach(function (btn) {
                    btn.disabled = onlyOne;
                    btn.title = onlyOne ? 'At least one plan is required' : '';
                });
            }

            function bindRemove(row) {
                var btn = row.querySelector('[data-remove-plan]');
                if (!btn) return;
                btn.addEventListener('click', function () {
                    var list = rows.querySelectorAll('[data-plan-row]');
                    if (list.length <= 1) return;
                    row.remove();
                    reindex();
                });
            }

            rows.querySelectorAll('[data-plan-row]').forEach(bindRemove);
            reindex();

            addBtn.addEventListener('click', function () {
                var list = rows.querySelectorAll('[data-plan-row]');
                if (list.length >= 8) return;
                var node = tpl.content.firstElementChild.cloneNode(true);
                rows.appendChild(node);
                bindRemove(node);
                reindex();
            });

            var fbInput = document.getElementById('facebook_profile_url');
            var fbPreview = document.getElementById('facebook-link-preview');
            var fbOpen = document.getElementById('facebook-link-open');
            if (fbInput && fbPreview) {
                fbInput.addEventListener('input', function () {
                    var value = fbInput.value.trim();
                    if (!value) return;
                    fbPreview.textContent = value;
                    fbPreview.setAttribute('href', value);
                    if (fbOpen) fbOpen.setAttribute('href', value);
                });
            }
        })();
    </script>
@endsection
