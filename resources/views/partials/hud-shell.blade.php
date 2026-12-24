<style>
    /* =====================================================================
       Nonoy Core HUD — shared shell layer (tokens, backdrop, topbar,
       panels, telemetry). Tokens live in DESIGN.md — keep both in sync.
       ===================================================================== */
    :root {
        --bg: #040B16;
        --bg-deep: #020812;
        --panel: #0B1B2E;
        --panel-2: #0F2539;
        --field: #071522;
        --line: rgba(86, 150, 190, 0.22);
        --line-strong: rgba(86, 150, 190, 0.42);
        --accent: #22D3EE;
        --accent-soft: rgba(34, 211, 238, 0.12);
        --accent-2: #67E8F9;
        --bright: #7DE9FB;
        --text: #E8F5FF;
        --secondary: #9DBDD2;
        --tertiary: #64879F;
        --success: #34D399;
        --warning: #FBBF24;
        --error: #F87171;
        --tnt: #FB923C;
        --mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        --sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        --radius: 16px;
        --radius-inner: 12px;
        --radius-ctl: 10px;
        --shadow-panel: 0 1px 0 rgba(125, 233, 251, 0.05) inset, 0 14px 34px rgba(0, 0, 0, 0.34);
        --ease: 180ms ease;
    }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    html, body { margin: 0; padding: 0; min-height: 100%; }
    body {
        position: relative;
        background-color: var(--bg);
        background-image:
            radial-gradient(900px 420px at 15% -10%, rgba(34, 211, 238, 0.10), transparent 60%),
            radial-gradient(700px 380px at 100% 0%, rgba(56, 189, 248, 0.06), transparent 55%),
            linear-gradient(180deg, #040D19 0%, #030A14 50%, #02060D 100%);
        color: var(--text);
        font-family: var(--sans);
        font-size: 14px;
        line-height: 1.45;
        -webkit-font-smoothing: antialiased;
        -webkit-tap-highlight-color: transparent;
        overflow-x: hidden;
    }
    a { color: var(--bright); text-decoration: none; }
    a:hover { color: var(--accent); }
    :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .sr-only {
        position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
        overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
    }
    .skip {
        position: absolute; left: -999px; top: 8px; z-index: 60; padding: 10px 14px;
        background: var(--panel-2); border: 1px solid var(--accent); border-radius: 10px; color: var(--bright);
    }
    .skip:focus { left: 12px; }
    .wrap { position: relative; z-index: 1; max-width: 1240px; margin: 0 auto; padding: 12px 14px 44px; }
    @media (min-width: 768px) { .wrap { padding: 18px 22px 52px; } }

    /* ── HUD backdrop (fixed, behind all content) ─────────────────────── */
    .hud-fx { position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }
    .fx-grid {
        position: absolute; inset: 0;
        background-image:
            linear-gradient(rgba(23, 64, 92, 0.17) 1px, transparent 1px),
            linear-gradient(90deg, rgba(23, 64, 92, 0.17) 1px, transparent 1px);
        background-size: 32px 32px;
        -webkit-mask-image: radial-gradient(ellipse 92% 72% at 50% 0%, #000 25%, transparent 86%);
        mask-image: radial-gradient(ellipse 92% 72% at 50% 0%, #000 25%, transparent 86%);
    }
    .fx-aurora {
        position: absolute; left: 0; right: 0; top: 0; height: 80vh;
        background:
            radial-gradient(55% 50% at 50% 12%, rgba(34, 211, 238, 0.13), transparent 70%),
            radial-gradient(35% 35% at 86% 0%, rgba(56, 189, 248, 0.08), transparent 70%);
        animation: fx-aurora 10s ease-in-out infinite;
    }
    .fx-scan {
        position: absolute; left: 0; right: 0; top: 0; height: 140px;
        background: linear-gradient(180deg, transparent, rgba(34, 211, 238, 0.045) 55%, rgba(125, 233, 251, 0.085) 96%, transparent);
        animation: fx-scan 16s linear infinite;
    }
    .fx-corner { position: absolute; width: 24px; height: 24px; border: 1px solid rgba(34, 211, 238, 0.30); }
    .fx-corner.tl { top: 10px; left: 10px; border-right: 0; border-bottom: 0; border-top-left-radius: 7px; }
    .fx-corner.tr { top: 10px; right: 10px; border-left: 0; border-bottom: 0; border-top-right-radius: 7px; }
    .fx-corner.bl { bottom: 10px; left: 10px; border-right: 0; border-top: 0; border-bottom-left-radius: 7px; }
    .fx-corner.br { bottom: 10px; right: 10px; border-left: 0; border-top: 0; border-bottom-right-radius: 7px; }
    @media (max-width: 520px) { .fx-corner { display: none; } }
    @keyframes fx-scan { 0% { transform: translateY(-150px); } 100% { transform: translateY(112vh); } }
    @keyframes fx-aurora { 0%, 100% { opacity: 0.75; } 50% { opacity: 1; } }

    /* ── Telemetry LED ───────────────────────────────────────────────── */
    .hud-led {
        display: inline-block; width: 7px; height: 7px; flex: 0 0 7px; border-radius: 50%;
        background: var(--accent); box-shadow: 0 0 10px rgba(34, 211, 238, 0.8);
        animation: led-breathe 2.8s ease-in-out infinite; vertical-align: middle;
    }
    .hud-led.is-live { background: var(--success); box-shadow: 0 0 12px rgba(52, 211, 153, 0.85); }
    @keyframes led-breathe { 0%, 100% { opacity: 0.55; } 50% { opacity: 1; } }

    /* ── RobotCore emblem ────────────────────────────────────────────── */
    .rc { display: block; width: 100%; height: auto; overflow: visible; }
    .rc--idle { --rc-core: #22D3EE; --rc-core-bright: #7DE9FB; --rc-eye: #22D3EE; }
    .rc--live { --rc-core: #67E8F9; --rc-core-bright: #CFF9FF; --rc-eye: #34D399; }
    .rc--alert { --rc-core: #FBBF24; --rc-core-bright: #FDE68A; --rc-eye: #FBBF24; }
    .rc-halo { opacity: 0.85; transform-box: view-box; transform-origin: 120px 120px; animation: rc-breathe 5.4s ease-in-out infinite; }
    .rc-rim { fill: none; stroke: var(--rc-core); opacity: 0.5; }
    .rc-rim-dim { fill: none; stroke: var(--rc-core); opacity: 0.26; }
    .rc-tick { stroke: var(--rc-core); stroke-width: 1; opacity: 0.42; stroke-linecap: round; }
    .rc-tick--major { stroke: var(--rc-core-bright); stroke-width: 1.7; opacity: 0.8; }
    .rc-arc { fill: none; stroke: var(--rc-core); opacity: 0.8; }
    .rc-arc--soft { opacity: 0.45; }
    .rc-hex { fill: none; stroke: var(--rc-core); opacity: 0.45; stroke-linejoin: round; }
    .rc-glint { fill: none; stroke: #DFF8FF; opacity: 0.20; }
    .rc-antenna { stroke: var(--rc-core); opacity: 0.8; }
    .rc-antenna-tip { fill: var(--rc-eye); }
    .rc-antenna-halo {
        fill: var(--rc-eye); opacity: 0.24; transform-box: view-box; transform-origin: 120px 68.5px;
        animation: rc-ping 2.8s ease-out infinite;
    }
    .rc-led { fill: var(--rc-eye); animation: rc-led 2.6s ease-in-out infinite; }
    .rc-ledbar { fill: var(--rc-eye); opacity: 0.85; animation: rc-led 2.6s ease-in-out infinite; }
    .rc-eyes { transform-box: view-box; transform-origin: 120px 119px; animation: rc-blink 7.2s infinite; }
    .rc-socket { fill: #04121F; stroke: rgba(34, 211, 238, 0.30); stroke-width: 1; }
    .rc-iris { stroke: rgba(125, 233, 251, 0.45); stroke-width: 0.8; }
    .rc-pupil { fill: var(--rc-eye); }
    .rc-eye-glow { fill: var(--rc-eye); opacity: 0.30; animation: rc-eye-pulse 3.4s ease-in-out infinite; }
    .rc-hi { fill: #EAFBFF; opacity: 0.85; }
    .rc-grille { stroke: var(--rc-core); stroke-width: 1.7; stroke-linecap: round; opacity: 0.7; }
    .rc-gloss { fill: none; stroke: #CFF9FF; opacity: 0.18; stroke-linecap: round; }
    .rc-rivet { fill: var(--rc-core-bright); opacity: 0.5; }
    .rc-scanline { opacity: 0; animation: rc-scan 6.4s cubic-bezier(0.45, 0.05, 0.35, 1) infinite; }
    .rc-spin, .rc-spin-rev, .rc-spin-slow { transform-box: view-box; transform-origin: 120px 120px; }
    .rc-spin { animation: rc-rotate 28s linear infinite; }
    .rc-spin-rev { animation: rc-rotate-rev 46s linear infinite; }
    .rc-spin-slow { animation: rc-rotate 110s linear infinite; }
    .rc--live .rc-spin { animation-duration: 7s; }
    .rc--live .rc-spin-rev { animation-duration: 15s; }
    .rc--live .rc-spin-slow { animation-duration: 48s; }
    .rc--live .rc-eye-glow { animation-duration: 1.9s; }
    .rc--alert .rc-spin { animation-duration: 3.6s; }
    @keyframes rc-rotate { to { transform: rotate(360deg); } }
    @keyframes rc-rotate-rev { to { transform: rotate(-360deg); } }
    @keyframes rc-breathe { 0%, 100% { opacity: 0.55; transform: scale(0.97); } 50% { opacity: 1; transform: scale(1.03); } }
    @keyframes rc-blink { 0%, 90%, 100% { transform: scaleY(1); } 93%, 96% { transform: scaleY(0.12); } }
    @keyframes rc-eye-pulse { 0%, 100% { opacity: 0.22; } 50% { opacity: 0.55; } }
    @keyframes rc-led { 0%, 64%, 100% { opacity: 1; } 74% { opacity: 0.3; } 84% { opacity: 1; } }
    @keyframes rc-scan { 0% { transform: translateY(84px); opacity: 0; } 10% { opacity: 0.85; } 62% { opacity: 0.5; } 100% { transform: translateY(146px); opacity: 0; } }
    @keyframes rc-ping { 0% { opacity: 0.45; transform: scale(0.6); } 70%, 100% { opacity: 0; transform: scale(2.2); } }

    /* ── Core shell (core + radar sweep + glow) ──────────────────────── */
    .rc-shell { position: relative; display: grid; place-items: center; }
    .rc-shell .rc { position: relative; width: 100%; height: auto; }
    .rc-radar {
        position: absolute; inset: 2%; border-radius: 50%; pointer-events: none;
        background: conic-gradient(from 0deg, transparent 0deg 268deg, rgba(34, 211, 238, 0.10) 320deg, rgba(34, 211, 238, 0.34) 359deg, transparent 360deg);
        -webkit-mask-image: radial-gradient(circle, transparent 0 34%, #000 56%, rgba(0, 0, 0, 0.4) 82%, transparent 100%);
        mask-image: radial-gradient(circle, transparent 0 34%, #000 56%, rgba(0, 0, 0, 0.4) 82%, transparent 100%);
        animation: rc-rotate 7.5s linear infinite;
    }
    .rc-radar::after { content: ""; position: absolute; inset: 13%; border-radius: 50%; border: 1px dashed rgba(34, 211, 238, 0.20); }
    .rc-shell--hero { width: min(226px, 62vw); aspect-ratio: 1; }
    .rc-shell--hero .rc { animation: rc-boot 700ms cubic-bezier(0.22, 1, 0.36, 1) both; }
    @media (min-width: 920px) { .rc-shell--hero { width: 246px; } }
    @media (prefers-reduced-motion: reduce) { .rc-shell--hero .rc { animation: none; } }
    @keyframes rc-boot { from { opacity: 0; transform: scale(0.92); } to { opacity: 1; transform: scale(1); } }
    .rc-shell--hero::before {
        content: ""; position: absolute; inset: 6%; border-radius: 50%;
        background: radial-gradient(circle at 50% 42%, rgba(34, 211, 238, 0.22), rgba(34, 211, 238, 0.06) 48%, transparent 72%);
    }

    /* ── Top bar ─────────────────────────────────────────────────────── */
    .topbar {
        position: sticky; top: 8px; z-index: 30;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px 14px; padding: 10px 12px; margin-bottom: 18px;
        background: linear-gradient(180deg, rgba(12, 30, 50, 0.92), rgba(7, 20, 35, 0.92));
        backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px);
        border: 1px solid var(--line); border-radius: var(--radius);
        box-shadow: 0 1px 0 rgba(125, 233, 251, 0.08) inset, 0 14px 34px rgba(0, 0, 0, 0.42);
    }
    .topbar::before {
        content: ""; position: absolute; left: 18px; right: 18px; top: -1px; height: 1px;
        background: linear-gradient(90deg, transparent, rgba(125, 233, 251, 0.55), transparent);
    }
    @media (min-width: 768px) { .topbar { top: 12px; padding: 12px 16px; } }
    .brand { display: flex; align-items: center; gap: 10px; color: inherit; min-width: 0; }
    .brand:hover { color: inherit; }
    .brand-logo {
        width: 38px; height: 38px; flex: 0 0 38px; display: grid; place-items: center; padding: 3px;
        border-radius: 11px; border: 1px solid rgba(34, 211, 238, 0.32);
        background: radial-gradient(circle at 50% 35%, rgba(34, 211, 238, 0.20), rgba(9, 24, 41, 0.9) 72%);
        box-shadow: 0 0 18px rgba(34, 211, 238, 0.14), 0 1px 0 rgba(125, 233, 251, 0.14) inset;
    }
    @media (min-width: 768px) { .brand-logo { width: 42px; height: 42px; flex-basis: 42px; } }
    .brand-logo svg { width: 100%; height: 100%; display: block; }
    .brand-text { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
    .brand-mark {
        font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase;
        color: var(--text); white-space: nowrap;
    }
    @media (min-width: 768px) { .brand-mark { font-size: 14px; letter-spacing: 0.16em; } }
    .brand-mark span { color: var(--accent); }
    .brand-mark em { font-style: normal; color: var(--tertiary); padding: 0 2px; }
    .brand-sub { font-size: 9px; letter-spacing: 0.16em; text-transform: uppercase; color: var(--tertiary); }
    @media (min-width: 768px) { .brand-sub { font-size: 10px; letter-spacing: 0.2em; } }
    .topbar-status {
        margin-left: auto; display: inline-flex; align-items: center; gap: 7px;
        font-size: 9.5px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--tertiary);
        white-space: nowrap;
    }
    .topbar-status .mono { color: var(--secondary); letter-spacing: 0.06em; font-size: 10.5px; }
    .nav {
        display: flex; align-items: center; gap: 6px; width: 100%;
        overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none;
        padding-bottom: 1px;
    }
    .nav::-webkit-scrollbar { display: none; }
    @media (min-width: 768px) { .nav { width: auto; overflow: visible; flex-wrap: wrap; } }
    .nav a, .btn-logout {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 38px;
        font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
        color: var(--secondary); padding: 0 12px; border-radius: 999px; white-space: nowrap;
        border: 1px solid transparent; background: transparent; font-family: var(--sans);
        cursor: pointer; transition: color var(--ease), border-color var(--ease), background var(--ease);
    }
    .nav a svg, .btn-logout svg { width: 13px; height: 13px; display: block; }
    @media (max-width: 520px) {
        .nav { gap: 4px; }
        .nav a, .btn-logout { padding: 0 9px; min-height: 36px; font-size: 9.5px; letter-spacing: 0.08em; gap: 5px; }
        .nav a svg, .btn-logout svg { width: 12px; height: 12px; }
    }
    .nav a:hover, .btn-logout:hover {
        color: var(--bright); border-color: var(--line); background: rgba(34, 211, 238, 0.05);
    }
    .nav a.is-active {
        color: var(--bright); background: var(--accent-soft);
        border-color: rgba(34, 211, 238, 0.38); box-shadow: 0 0 16px rgba(34, 211, 238, 0.10) inset;
    }
    .nav form { margin: 0; display: inline-flex; }
    .btn-logout { border-color: var(--line); }
    .btn-logout:hover { color: var(--error); border-color: rgba(248, 113, 113, 0.5); background: rgba(248, 113, 113, 0.07); }

    /* ── Page heading ────────────────────────────────────────────────── */
    .page-head {
        display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between;
        gap: 10px 16px; margin: 2px 2px 16px;
    }
    .page-title {
        margin: 0; font-size: 20px; font-weight: 700; letter-spacing: 0.01em;
        color: var(--text); line-height: 1.2;
    }
    @media (min-width: 768px) { .page-title { font-size: 22px; } }
    .page-sub { margin: 6px 0 0; max-width: 62ch; font-size: 12px; color: var(--secondary); line-height: 1.55; }
    .page-sub .mono { color: var(--secondary); }

    /* ── Cards / HUD panels ──────────────────────────────────────────── */
    .card {
        position: relative;
        background: linear-gradient(180deg, rgba(13, 33, 54, 0.90), rgba(8, 22, 39, 0.92));
        border: 1px solid var(--line); border-radius: var(--radius);
        padding: 14px; margin-bottom: 16px; box-shadow: var(--shadow-panel);
    }
    .card::before, .card::after {
        content: ""; position: absolute; width: 15px; height: 15px; pointer-events: none;
    }
    .card::before {
        top: -1px; left: -1px;
        border-top: 2px solid rgba(34, 211, 238, 0.55); border-left: 2px solid rgba(34, 211, 238, 0.55);
        border-top-left-radius: var(--radius);
    }
    .card::after {
        bottom: -1px; right: -1px;
        border-bottom: 2px solid rgba(34, 211, 238, 0.55); border-right: 2px solid rgba(34, 211, 238, 0.55);
        border-bottom-right-radius: var(--radius);
    }
    @media (min-width: 768px) { .card { padding: 20px; margin-bottom: 20px; } }
    .card-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px 12px;
        margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--line);
    }
    .card-title {
        margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 0.16em;
        text-transform: uppercase; color: var(--secondary);
    }
    .card-meta { font-size: 11px; color: var(--tertiary); }

    /* ── Banners ─────────────────────────────────────────────────────── */
    .banner {
        padding: 11px 14px; border-radius: var(--radius-inner); margin-bottom: 14px; font-size: 12.5px;
        border: 1px solid var(--line); background: var(--panel-2); line-height: 1.5;
    }
    .banner-success { color: #A7F3D0; border-color: rgba(52, 211, 153, 0.35); background: rgba(52, 211, 153, 0.08); }
    .banner-error { color: #FECACA; border-color: rgba(248, 113, 113, 0.35); background: rgba(248, 113, 113, 0.08); }
    .banner ul { margin: 6px 0 0 18px; padding: 0; }

    /* ── Telemetry deck (dashboard hero) ─────────────────────────────── */
    .deck { display: grid; gap: 12px; }
    @media (min-width: 920px) {
        .deck { grid-template-columns: minmax(230px, 280px) minmax(0, 1fr); gap: 24px; align-items: center; }
    }
    .deck-core { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 2px 0; }
    .deck-core-caption {
        display: flex; align-items: center; justify-content: center; flex-wrap: wrap;
        gap: 5px 8px; text-align: center;
    }
    .deck-core-state { font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase; color: var(--bright); }
    .deck-core-sub { flex-basis: 100%; font-size: 10.5px; color: var(--tertiary); letter-spacing: 0.04em; }
    .deck-panel { min-width: 0; }
    .deck-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 10px; }

    /* ── Stat tiles ──────────────────────────────────────────────────── */
    .stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 359px) { .stats { grid-template-columns: 1fr; } }
    @media (min-width: 900px) { .stats { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; } }
    .deck .stats { margin-bottom: 0; }
    @media (min-width: 920px) { .deck .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .stat {
        position: relative; overflow: hidden; min-width: 0;
        background: linear-gradient(180deg, rgba(15, 37, 57, 0.95), rgba(10, 26, 44, 0.95));
        border: 1px solid var(--line); border-radius: 14px; padding: 12px 13px 11px;
    }
    .stat::before {
        content: ""; position: absolute; left: 0; right: 0; top: 0; height: 2px;
        background: linear-gradient(90deg, var(--accent), rgba(34, 211, 238, 0));
        opacity: 0.85;
    }
    .stat-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
    .stat-label {
        display: block; font-size: 9.5px; font-weight: 700; letter-spacing: 0.13em;
        text-transform: uppercase; color: var(--tertiary); line-height: 1.3;
    }
    .stat-icon {
        width: 26px; height: 26px; flex: 0 0 26px; display: grid; place-items: center;
        border-radius: 8px; color: var(--accent); background: var(--accent-soft);
        border: 1px solid rgba(34, 211, 238, 0.20);
    }
    .stat-icon svg { width: 14px; height: 14px; display: block; }
    .stat-icon.is-error { color: var(--error); background: rgba(248, 113, 113, 0.10); border-color: rgba(248, 113, 113, 0.24); }
    .stat-icon.is-success { color: var(--success); background: rgba(52, 211, 153, 0.10); border-color: rgba(52, 211, 153, 0.24); }
    .stat-value {
        display: block; font-size: 24px; font-weight: 700; color: var(--text);
        font-family: var(--mono); line-height: 1.1; font-variant-numeric: tabular-nums;
    }
    .stat-value.accent { color: var(--accent); }
    .stat-value.is-error { color: var(--error); }
    .stat-hint { display: block; margin-top: 4px; font-size: 10px; color: var(--tertiary); }
    .stat-meter {
        display: block; margin-top: 8px; height: 3px; border-radius: 999px;
        background: rgba(86, 150, 190, 0.16); overflow: hidden;
    }
    .stat-meter i {
        display: block; height: 100%; border-radius: 999px; width: 0;
        background: linear-gradient(90deg, rgba(34, 211, 238, 0.65), var(--accent));
        transition: width 600ms ease;
    }
    .stat-meter.is-success i { background: linear-gradient(90deg, rgba(52, 211, 153, 0.65), var(--success)); }
    .stat-meter.is-error i { background: linear-gradient(90deg, rgba(248, 113, 113, 0.65), var(--error)); }
    .stat-meter.is-bus i {
        width: 100%;
        background: linear-gradient(90deg, rgba(34, 211, 238, 0.30), rgba(125, 233, 251, 0.85), rgba(34, 211, 238, 0.30));
    }

    /* ── HUD summary tiles (releases / packs headers) ────────────────── */
    .hud-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin-bottom: 16px; }
    @media (max-width: 600px) { .hud-summary { grid-template-columns: 1fr; } }
    .hud-tile {
        position: relative; overflow: hidden; min-width: 0;
        background: linear-gradient(180deg, rgba(15, 37, 57, 0.95), rgba(10, 26, 44, 0.92));
        border: 1px solid var(--line); border-radius: 14px; padding: 11px 13px 11px 15px;
    }
    .hud-tile::before {
        content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 2px;
        background: linear-gradient(180deg, var(--accent), transparent); opacity: 0.8;
    }
    .hud-tile-label { display: block; font-size: 9px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: var(--tertiary); }
    .hud-tile-value { display: block; margin-top: 4px; font-family: var(--mono); font-variant-numeric: tabular-nums; font-size: 17px; font-weight: 700; color: var(--text); overflow-wrap: anywhere; }
    .hud-tile.is-live .hud-tile-value { color: var(--bright); }
    .hud-tile-sub { display: block; margin-top: 2px; font-size: 10.5px; color: var(--secondary); }

    /* ── Mobile / touch polish ───────────────────────────────────────── */
    .wrap {
        padding: 12px max(14px, env(safe-area-inset-right)) calc(44px + env(safe-area-inset-bottom)) max(14px, env(safe-area-inset-left));
    }
    @media (min-width: 768px) {
        .wrap {
            padding: 18px max(22px, env(safe-area-inset-right)) calc(52px + env(safe-area-inset-bottom)) max(22px, env(safe-area-inset-left));
        }
    }
    .page-head > div { min-width: 0; }
    .chip { max-width: 100%; }

    @media (max-width: 767px) {
        .wrap { padding-top: calc(10px + env(safe-area-inset-top)); }
        .topbar {
            top: calc(4px + env(safe-area-inset-top));
            padding: 8px 10px; gap: 8px; margin-bottom: 14px; border-radius: 14px;
        }
        .brand { gap: 8px; }
        .brand-logo { width: 34px; height: 34px; flex-basis: 34px; border-radius: 10px; }
        .brand-mark { font-size: 10px; letter-spacing: 0.08em; }
        .brand-sub { font-size: 8px; letter-spacing: 0.12em; }
        .topbar-status { gap: 5px; }
        .topbar-status .mono { font-size: 10px; }
        .nav { gap: 5px; padding-bottom: 2px; }
        .nav a, .btn-logout {
            min-height: 44px; padding: 0 11px; font-size: 10px; letter-spacing: 0.08em; gap: 5px;
        }
        .page-head { margin: 0 2px 14px; }
        .page-title { font-size: 21px; }
        .page-sub { font-size: 12.5px; }
        .hud-summary { gap: 8px; margin-bottom: 14px; }
    }
    @media (max-width: 519px) {
        .nav a, .btn-logout { padding: 0 10px; font-size: 9.5px; }
        .brand-mark { letter-spacing: 0.06em; }
        .topbar-status > span:not(.hud-led):not(.mono) { display: none; }
        .chip { white-space: normal; line-height: 1.35; padding: 5px 10px; }
        .hud-tile { padding: 10px 12px 10px 14px; }
    }
</style>
