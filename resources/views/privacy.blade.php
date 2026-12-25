<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nonoy VPN — Privacy Policy</title>
<style>
  :root { color-scheme: dark; }
  body { margin: 0; background: #0a1220; color: #dce7f5; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
  main { max-width: 760px; margin: 0 auto; padding: 28px 20px 56px; }
  h1 { font-size: 26px; margin: 0 0 4px; color: #4fd7e8; letter-spacing: .3px; }
  .sub { color: #7f93ad; font-size: 13px; margin-bottom: 26px; }
  h2 { font-size: 17px; margin: 28px 0 8px; color: #9fb7d4; }
  p, li { color: #c8d6e8; }
  ul { padding-left: 20px; }
  code { background: #12203a; padding: 1px 5px; border-radius: 4px; font-size: 13px; }
  .box { border: 1px solid #1e3352; background: #0d1a2e; border-radius: 12px; padding: 14px 16px; margin: 14px 0; }
  a { color: #4fd7e8; }
  footer { margin-top: 32px; color: #7f93ad; font-size: 12px; }
</style>
</head>
<body>
<main>
  <h1>Nonoy VPN — Privacy Policy</h1>
  <div class="sub">Effective: December 25, 2026 · Applies to the Nonoy VPN Android app (package <code>de.blinkt.openvpn</code>) and its update/access server at nonoys-vpn-update.vercel.app</div>

  <div class="box">
    <strong>Short version:</strong> we run an update/access server for the app. It stores the device and
    access-time data listed below so the app can receive config updates and so the admin can manage access time.
    The app shows no ads. We do not log, inspect, or store the contents of your VPN traffic, your DNS queries,
    or your browsing history.
  </div>

  <h2>1. Information the app sends to the developer's server</h2>
  <p>To deliver configuration updates and keep count of access time, the app sends:</p>
  <ul>
    <li>a device identifier generated on the device (<code>device_id</code>);</li>
    <li>device name, manufacturer, model, Android release and SDK level;</li>
    <li>app version code/name and config-pack version;</li>
    <li>the IP address the request arrives from, and the country derived from it (when available);</li>
    <li>connection status heartbeats (<code>connected</code> / <code>disconnected</code>) and session timing;</li>
    <li>access-time balance and history: grants, extensions, consumption, expiry, and admin actions.</li>
  </ul>
  <p>These records are kept on the developer's hosting provider (Vercel) for as long as the app is in
    use, and are used only to run the app's access-time and update functions.</p>

  <h2>2. Payments / loading</h2>
  <p>The app does not process payments inside the app. If you choose to load access time, you may pay
    through GCash or Maya by contacting the operator via Facebook Messenger. The operator then adds time
    manually from the admin website. Payment details you share with GCash/Maya or Messenger are handled by
    those services under their own policies; the developer's server does not collect your payment card or
    wallet credentials.</p>

  <h2>3. Ads</h2>
  <p>Nonoy VPN does not display ads and does not include an advertising SDK.</p>

  <h2>4. VPN traffic</h2>
  <p>The app is a client that connects to VPN servers described by configuration packs you load or the
    developer ships. The developer's server does not carry your traffic and does not log or inspect
    the contents of your tunnel, DNS queries, or browsing traffic. Tunnel servers referenced by a
    configuration pack are operated by whoever provides that pack; their own handling of traffic
    applies when you connect through them.</p>

  <h2>5. Device logs</h2>
  <p>Connection/log details shown in the app stay on your device. The admin may unlock or lock the app's
    logs view for a device from the admin website; that control changes whether the logs view is available
    in the app and does not upload your device logs to the server.</p>

  <h2>6. What is not collected</h2>
  <ul>
    <li>No account, name, e-mail or phone number is required to use the app.</li>
    <li>No VPN traffic content, browsing history, or keystroke logging.</li>
    <li>No location beyond the country inferred from the request IP.</li>
    <li>No advertising identifier collected by the app.</li>
  </ul>

  <h2>7. Sharing and retention</h2>
  <p>The developer's server stores the records in §1 on Vercel's infrastructure (its Postgres database
    runs on Neon). Data is not sold.
    Records can be deleted on request; the app also sends no data while it is not running and has no active
    connection.</p>

  <h2>8. Children</h2>
  <p>The app is not directed to children under 13. Do not use it if you are under 13.</p>

  <h2>9. Changes</h2>
  <p>If this policy changes, the new version will be published at this address with a new effective date.</p>

  <h2>10. Contact</h2>
  <p>For privacy requests (including deletion of a device record), contact the developer using the
    contact e-mail shown on the app's store listing or via the operator's Facebook Messenger.</p>

  <footer>Nonoy VPN — Privacy Policy · https://nonoys-vpn-update.vercel.app/privacy</footer>
</main>
</body>
</html>
