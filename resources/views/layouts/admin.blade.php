<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#040B16">
    <title>@yield('title', 'Admin') · Nonoy VPN Update Control</title>
    @include('partials.hud-shell')
    @include('partials.hud-controls')
</head>
<body>
    <a class="skip" href="#main">Skip to content</a>

    <div class="hud-fx" aria-hidden="true">
        <span class="fx-aurora"></span>
        <span class="fx-grid"></span>
        <span class="fx-scan"></span>
        <span class="fx-corner tl"></span>
        <span class="fx-corner tr"></span>
        <span class="fx-corner bl"></span>
        <span class="fx-corner br"></span>
    </div>

    <div class="wrap">
        <header class="topbar">
            <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="Nonoy VPN Update Control">
                <span class="brand-logo" aria-hidden="true">
                    @include('partials.robot-core', ['state' => 'live', 'uid' => 'top', 'mini' => true])
                </span>
                <span class="brand-text">
                    <span class="brand-mark"><span>NONOY</span> VPN <em>·</em> CONTROL</span>
                    <span class="brand-sub">Robotics ops console</span>
                </span>
            </a>

            <div class="topbar-status" aria-hidden="true">
                <span class="hud-led is-live"></span>
                <span>Core link</span>
                <span class="mono" data-hud-clock>--:--:--</span>
            </div>

            <nav class="nav" aria-label="Admin navigation">
                <a class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.6"/><rect x="14" y="3" width="7" height="7" rx="1.6"/><rect x="3" y="14" width="7" height="7" rx="1.6"/><rect x="14" y="14" width="7" height="7" rx="1.6"/></svg>
                    Dashboard
                </a>
                <a class="{{ request()->routeIs('admin.active-users') ? 'is-active' : '' }}" href="{{ route('admin.active-users') }}" @if(request()->routeIs('admin.active-users')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><path d="M16.5 6.5a3 3 0 0 1 0 5.6"/><path d="M17.5 14.5a4.7 4.7 0 0 1 3 4.5"/></svg>
                    Active Users
                </a>
                <a class="{{ request()->routeIs('admin.releases*') ? 'is-active' : '' }}" href="{{ route('admin.releases') }}" @if(request()->routeIs('admin.releases*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15.5V4"/><path d="M7.5 8.5 12 4l4.5 4.5"/><path d="M4.5 15.5V19a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-3.5"/></svg>
                    Releases
                </a>
                <a class="{{ request()->routeIs('admin.packs*') ? 'is-active' : '' }}" href="{{ route('admin.packs') }}" @if(request()->routeIs('admin.packs*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8 12 3 3 8v8l9 5 9-5V8z"/><path d="M3.3 7.9 12 13l8.7-5.1"/><path d="M12 13v8"/></svg>
                    Packs
                </a>
                <a class="{{ request()->routeIs('admin.settings*') ? 'is-active' : '' }}" href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1.03 1.56V21a2 2 0 1 1-4 0v-.09A1.7 1.7 0 0 0 8.98 19.4a1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-1.56-1.03H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.6 8.98a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1.03-1.56V3a2 2 0 1 1 4 0v.09A1.7 1.7 0 0 0 15 4.6a1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.4 9c.14.36.46.63.84.78H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51 1.02z"/></svg>
                    Settings
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v9"/><path d="M6.6 6.6a8 8 0 1 0 10.8 0"/></svg>
                        Logout
                    </button>
                </form>
            </nav>
        </header>

        <main id="main">
            @if (session('status'))
                <div class="banner banner-success" role="status" aria-live="polite">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="banner banner-error" role="alert">
                    <strong>Request rejected.</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="footnote">Nonoy VPN update control · robotics ops console · authorized operator access only</footer>
    </div>

    <script>
        (function () {
            function pad(n) { return String(n).padStart(2, '0'); }
            function fmt(sec) {
                sec = Math.max(0, Math.floor(sec));
                var d = Math.floor(sec / 86400);
                var h = Math.floor((sec % 86400) / 3600);
                var m = Math.floor((sec % 3600) / 60);
                var s = sec % 60;
                if (d > 0) {
                    return d + 'd ' + pad(h) + ':' + pad(m) + ':' + pad(s);
                }
                return pad(h) + ':' + pad(m) + ':' + pad(s);
            }
            function expiredLabel(el) {
                return el.getAttribute('data-expired-label') || '00:00:00';
            }
            function tick() {
                var nodes = document.querySelectorAll('.time-left[data-seconds]');
                for (var i = 0; i < nodes.length; i++) {
                    var el = nodes[i];
                    if (el.getAttribute('data-paused') === '1') {
                        continue;
                    }
                    var sec = parseInt(el.getAttribute('data-seconds'), 10);
                    if (isNaN(sec)) { sec = 0; }
                    if (sec <= 0) {
                        el.textContent = expiredLabel(el);
                        el.classList.add('expired');
                        el.setAttribute('data-seconds', '0');
                        continue;
                    }
                    sec = sec - 1;
                    el.setAttribute('data-seconds', String(sec));
                    if (sec <= 0) {
                        el.textContent = expiredLabel(el);
                        el.classList.add('expired');
                    } else {
                        el.textContent = fmt(sec);
                        el.classList.remove('expired');
                    }
                }
            }
            function clock() {
                var node = document.querySelector('[data-hud-clock]');
                if (!node) { return; }
                var d = new Date();
                node.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
            }
            function init() {
                var nodes = document.querySelectorAll('.time-left[data-seconds]');
                for (var i = 0; i < nodes.length; i++) {
                    var el = nodes[i];
                    var sec = parseInt(el.getAttribute('data-seconds'), 10);
                    if (isNaN(sec) || sec <= 0) {
                        el.textContent = expiredLabel(el);
                        el.classList.add('expired');
                        el.setAttribute('data-seconds', '0');
                    } else {
                        el.textContent = fmt(sec);
                        el.classList.remove('expired');
                    }
                }
                setInterval(tick, 1000);
                clock();
                setInterval(clock, 1000);

                var presets = document.querySelectorAll('.preset[data-days]');
                for (var j = 0; j < presets.length; j++) {
                    presets[j].addEventListener('click', function () {
                        var btn = this;
                        var form = btn.closest('form');
                        if (!form) { return; }
                        var input = form.querySelector('input[name="days"]');
                        if (!input) { return; }
                        input.value = btn.getAttribute('data-days');
                        var group = btn.parentNode.querySelectorAll('.preset');
                        for (var k = 0; k < group.length; k++) {
                            group[k].classList.remove('is-picked');
                            group[k].setAttribute('aria-pressed', 'false');
                        }
                        btn.classList.add('is-picked');
                        btn.setAttribute('aria-pressed', 'true');
                        input.focus();
                    });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
</body>
</html>
