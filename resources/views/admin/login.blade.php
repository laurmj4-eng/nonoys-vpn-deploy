<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#040B16">
    <title>Admin Access · Nonoy VPN Update Control</title>
    @include('partials.hud-shell')
    @include('partials.hud-controls')
    <style>
        body.auth-page {
            min-height: 100vh; min-height: 100dvh;
            display: flex; align-items: center; justify-content: center;
            padding: calc(26px + env(safe-area-inset-top)) 16px calc(30px + env(safe-area-inset-bottom));
        }
        .auth-shell {
            position: relative; z-index: 1; width: 100%; max-width: 470px;
            display: flex; flex-direction: column; align-items: center;
        }
        .auth-core {
            width: min(196px, 54vw); aspect-ratio: 1; margin-bottom: 2px;
            animation: auth-boot 700ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .auth-brand { display: flex; align-items: center; gap: 11px; margin: 4px 0 16px; justify-content: center; }
        .auth-brand .brand-logo { width: 38px; height: 38px; flex-basis: 38px; }
        .auth-card {
            width: 100%; margin-bottom: 0; padding: 24px 22px 18px; border-radius: 18px;
            background: linear-gradient(180deg, rgba(15, 37, 57, 0.96), rgba(7, 20, 36, 0.97));
            box-shadow: 0 1px 0 rgba(125, 233, 251, 0.07) inset, 0 26px 60px rgba(0, 0, 0, 0.5);
            animation: auth-rise 620ms cubic-bezier(0.22, 1, 0.36, 1) 120ms both;
        }
        .eyebrow {
            margin: 0 0 7px; font-size: 9.5px; font-weight: 700; letter-spacing: 0.18em;
            text-transform: uppercase; color: var(--tertiary);
        }
        .auth-title {
            margin: 0 0 20px; font-size: 20px; font-weight: 700; letter-spacing: 0.15em;
            text-transform: uppercase; color: var(--bright);
        }
        .auth-btn { width: 100%; min-height: 46px; margin-top: 8px; letter-spacing: 0.18em; }
        .auth-meta {
            margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--line);
            display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap;
            font-size: 9.5px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--tertiary);
        }
        .auth-meta .hud-led { margin-right: 6px; }
        .footer-note {
            margin-top: 16px; text-align: center; font-size: 9.5px; letter-spacing: 0.14em;
            text-transform: uppercase; color: var(--tertiary);
        }
        @keyframes auth-boot { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }
        @keyframes auth-rise { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        @media (max-height: 640px) {
            .auth-core { width: min(128px, 36vw); margin-bottom: 0; }
            .auth-card { padding: 18px 16px 14px; }
            .auth-title { margin-bottom: 14px; }
        }
        @media (max-width: 359px) {
            .auth-card { padding: 20px 16px 16px; }
        }
    </style>
</head>
<body class="auth-page">
    <div class="hud-fx" aria-hidden="true">
        <span class="fx-aurora"></span>
        <span class="fx-grid"></span>
        <span class="fx-scan"></span>
        <span class="fx-corner tl"></span>
        <span class="fx-corner tr"></span>
        <span class="fx-corner bl"></span>
        <span class="fx-corner br"></span>
    </div>

    <main class="auth-shell">
        <div class="auth-core rc-shell" aria-hidden="true">
            <span class="rc-radar"></span>
            @include('partials.robot-core', ['state' => 'idle', 'uid' => 'auth'])
        </div>

        <div class="brand auth-brand">
            <span class="brand-logo" aria-hidden="true">
                @include('partials.robot-core', ['state' => 'live', 'uid' => 'authmini', 'mini' => true])
            </span>
            <span class="brand-text">
                <span class="brand-mark"><span>NONOY</span> VPN <em>·</em> UPDATE CONTROL</span>
                <span class="brand-sub">Restricted operator surface</span>
            </span>
        </div>

        <section class="card auth-card">
            <p class="eyebrow">Authentication required</p>
            <h1 class="auth-title">Admin Access</h1>

            <form method="POST" action="{{ route('admin.login.post') }}">
                @csrf
                <div class="field">
                    <label for="key">Admin key</label>
                    <input id="key" name="key" type="password" autocomplete="off" autofocus required placeholder="nonoys-key=••••••••">
                </div>

                @if ($errors->has('key'))
                    <div class="banner banner-error" role="alert" aria-live="polite" style="margin: 10px 0 0;">{{ $errors->first('key') }}</div>
                @endif

                <button type="submit" class="btn btn-primary btn-block auth-btn">Unlock Control</button>
            </form>

            <div class="auth-meta">
                <span><span class="hud-led is-live"></span>HUD channel</span>
                <span>Keyed access</span>
            </div>
        </section>

        <p class="footer-note">Nonoy VPN update control · admin key required</p>
    </main>
</body>
</html>
