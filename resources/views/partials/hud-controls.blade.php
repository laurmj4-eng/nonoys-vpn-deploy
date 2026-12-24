<style>
    /* =====================================================================
       Nonoy Core HUD — control surfaces (device nodes, gauges, tables,
       forms, actions). Same tokens as hud-shell.blade.php.
       ===================================================================== */

    /* ── Device nodes ────────────────────────────────────────────────── */
    .device-grid { display: grid; grid-template-columns: 1fr; gap: 12px; }
    @media (min-width: 980px) { .device-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }
    .device-card {
        position: relative; display: flex; flex-direction: column; gap: 12px; min-width: 0; padding: 14px;
        background: linear-gradient(180deg, rgba(12, 30, 50, 0.92), rgba(7, 20, 36, 0.94));
        border: 1px solid var(--line); border-radius: 14px;
        transition: border-color var(--ease), box-shadow var(--ease);
    }
    @media (min-width: 768px) { .device-card { padding: 16px; } }
    .device-card:hover { border-color: rgba(34, 211, 238, 0.34); box-shadow: 0 0 0 1px rgba(34, 211, 238, 0.08) inset; }
    .device-card.is-online { border-color: rgba(52, 211, 153, 0.26); box-shadow: 0 1px 0 rgba(52, 211, 153, 0.12) inset; }
    .device-card.is-online::before {
        content: ""; position: absolute; top: -1px; left: 16px; right: 16px; height: 1px;
        background: linear-gradient(90deg, transparent, rgba(52, 211, 153, 0.65), transparent);
    }
    .device-head { display: flex; align-items: flex-start; gap: 10px; }
    .flag-badge {
        width: 40px; height: 40px; flex: 0 0 40px; display: grid; place-items: center;
        font-size: 21px; line-height: 1; border-radius: 11px;
        background: radial-gradient(circle at 50% 35%, rgba(34, 211, 238, 0.16), rgba(6, 18, 32, 0.9) 75%);
        border: 1px solid var(--line);
    }
    .device-id { min-width: 0; flex: 1 1 auto; }
    .device-name { margin: 0; font-size: 15px; font-weight: 600; color: var(--text); line-height: 1.3; overflow-wrap: anywhere; }
    .device-sub { margin: 3px 0 0; font-size: 11px; color: var(--tertiary); line-height: 1.45; overflow-wrap: anywhere; }
    .device-head > .pill { flex: 0 0 auto; margin-top: 2px; }
    .device-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 12px; }
    .meta-item { min-width: 0; }
    .meta-item.meta-wide { grid-column: 1 / -1; }
    .meta-label { display: block; font-size: 9.5px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: var(--tertiary); }
    .meta-value { display: block; margin-top: 2px; font-size: 12px; color: var(--secondary); overflow-wrap: anywhere; }

    /* ── Access cell ─────────────────────────────────────────────────── */
    .access-box {
        display: flex; flex-direction: column; gap: 10px; padding: 12px;
        background: linear-gradient(180deg, rgba(4, 13, 24, 0.65), rgba(3, 10, 20, 0.45));
        border: 1px solid var(--line); border-radius: var(--radius-inner);
    }
    .access-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
    .access-label { font-size: 9.5px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: var(--tertiary); }
    .access-pills { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; justify-content: flex-end; margin-left: auto; }
    .access-time { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .access-time-main { min-width: 0; flex: 1 1 auto; display: flex; flex-direction: column; gap: 3px; }
    .time-left {
        font-family: var(--mono); font-variant-numeric: tabular-nums; color: var(--bright);
        white-space: nowrap; font-size: 21px; font-weight: 700; letter-spacing: -0.01em;
    }
    .time-left.is-unlimited { color: var(--success); }
    .time-left.expired { color: var(--error); }
    .access-expiry { font-size: 11px; color: var(--tertiary); line-height: 1.4; }

    .gauge {
        --pct: 0; --gauge-color: var(--accent);
        position: relative; width: 58px; height: 58px; flex: 0 0 58px; border-radius: 50%;
        display: grid; place-items: center;
        background: conic-gradient(var(--gauge-color) calc(var(--pct) * 1%), rgba(86, 150, 190, 0.16) 0);
        box-shadow: 0 0 0 1px var(--line) inset, 0 0 16px rgba(34, 211, 238, 0.08);
    }
    .gauge::before {
        content: ""; position: absolute; inset: 5px; border-radius: 50%;
        background: radial-gradient(circle at 50% 35%, #0D2136, #050F1B 72%);
        border: 1px solid rgba(86, 150, 190, 0.25);
    }
    .gauge-core { position: relative; display: grid; place-items: center; color: var(--gauge-color); }
    .gauge-core svg { width: 18px; height: 18px; display: block; }
    .gauge--success { --gauge-color: var(--success); }
    .gauge--accent { --gauge-color: var(--accent); }
    .gauge--warning { --gauge-color: var(--warning); }
    .gauge--error { --gauge-color: var(--error); }
    .gauge--paused { opacity: 0.82; }

    .quick-add { display: flex; flex-direction: column; gap: 8px; margin: 0; }
    .day-input-row { display: flex; gap: 8px; align-items: stretch; }
    .day-input-row input {
        width: 92px; min-height: 44px; padding: 10px 12px; border-radius: var(--radius-ctl);
        border: 1px solid var(--line-strong); background: var(--field); color: var(--text);
        font-family: var(--mono); font-size: 16px; font-weight: 600; text-align: center;
        box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.35);
    }
    .day-input-row input:focus { border-color: rgba(34, 211, 238, 0.6); box-shadow: 0 0 0 2px rgba(34, 211, 238, 0.14); outline: none; }
    .day-input-row .btn { flex: 1 1 auto; min-height: 44px; }
    .preset-row { display: flex; flex-wrap: wrap; gap: 6px; }
    .preset {
        min-height: 34px; padding: 0 10px; border-radius: 8px; cursor: pointer;
        border: 1px solid var(--line); background: rgba(15, 37, 57, 0.7); color: var(--secondary);
        font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase;
        font-family: var(--sans); transition: color var(--ease), border-color var(--ease), background var(--ease);
    }
    .preset:hover, .preset.is-picked { color: var(--bright); border-color: rgba(34, 211, 238, 0.45); background: rgba(34, 211, 238, 0.10); }
    .access-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .access-actions form { margin: 0; display: inline-flex; }

    /* ── Buttons ─────────────────────────────────────────────────────── */
    .actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .actions form { margin: 0; display: inline-flex; }
    .row-actions { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
    .row-actions form { margin: 0; display: inline-flex; }
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 6px;
        min-height: 40px; padding: 0 14px; border-radius: var(--radius-ctl); border: 1px solid var(--line-strong);
        background: linear-gradient(180deg, rgba(17, 41, 62, 0.95), rgba(11, 28, 46, 0.95)); color: var(--bright);
        font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
        cursor: pointer; font-family: var(--sans); white-space: nowrap;
        transition: border-color var(--ease), background var(--ease), transform var(--ease), box-shadow var(--ease);
    }
    @media (min-width: 768px) { .btn { min-height: 38px; } }
    .btn:hover { border-color: rgba(34, 211, 238, 0.55); box-shadow: 0 0 0 1px rgba(34, 211, 238, 0.14) inset, 0 0 16px rgba(34, 211, 238, 0.10); }
    .btn:active { transform: scale(0.98); }
    .btn:disabled { opacity: 0.45; cursor: not-allowed; box-shadow: none; }
    .btn:disabled:hover { border-color: var(--line-strong); box-shadow: none; }
    .btn-sm { min-height: 36px; padding: 0 11px; font-size: 9.5px; border-radius: 9px; }
    .btn-primary {
        background: linear-gradient(180deg, rgba(34, 211, 238, 0.22), rgba(34, 211, 238, 0.10));
        color: var(--bright); border-color: rgba(34, 211, 238, 0.45);
    }
    .btn-primary:hover { background: linear-gradient(180deg, rgba(34, 211, 238, 0.30), rgba(34, 211, 238, 0.14)); }
    .btn-danger { color: #FCA5A5; border-color: rgba(248, 113, 113, 0.35); background: rgba(248, 113, 113, 0.06); }
    .btn-danger:hover { border-color: rgba(248, 113, 113, 0.6); box-shadow: 0 0 0 1px rgba(248, 113, 113, 0.12) inset; }
    .btn-block { width: 100%; }

    /* ── Forms ───────────────────────────────────────────────────────── */
    .form-grid { display: grid; grid-template-columns: 1fr; gap: 12px; }
    @media (min-width: 720px) { .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; } }
    .field { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .field.full { grid-column: 1 / -1; }
    .field label, .plan-field label { font-size: 10px; font-weight: 700; letter-spacing: 0.13em; text-transform: uppercase; color: var(--secondary); }
    .field input[type="text"],
    .field input[type="number"],
    .field input[type="url"],
    .field input[type="password"],
    .field select,
    .field textarea,
    .plan-field input[type="number"],
    .inline-input {
        width: 100%; padding: 11px 12px; border-radius: var(--radius-ctl); border: 1px solid var(--line-strong);
        background: var(--field); color: var(--text); font-size: 16px; font-family: var(--sans);
        outline: none; transition: border-color var(--ease), box-shadow var(--ease);
        box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.30);
    }
    @media (min-width: 768px) {
        .field input[type="text"], .field input[type="number"], .field input[type="url"],
        .field input[type="password"], .field select, .field textarea,
        .plan-field input[type="number"], .inline-input { font-size: 14px; }
    }
    .field textarea { min-height: 88px; resize: vertical; line-height: 1.5; }
    .field textarea.mono, .field input.mono, .inline-input.mono { font-family: var(--mono); font-size: 13px; }
    .field input:focus, .field select:focus, .field textarea:focus, .plan-field input:focus, .inline-input:focus {
        border-color: rgba(34, 211, 238, 0.6);
        box-shadow: 0 0 0 2px rgba(34, 211, 238, 0.14), 0 0 18px rgba(34, 211, 238, 0.10);
    }
    .field-hint { font-size: 11px; color: var(--tertiary); line-height: 1.5; }
    .check-row { display: flex; flex-wrap: wrap; gap: 14px 18px; align-items: center; padding-top: 4px; }
    .check { display: inline-flex; align-items: center; gap: 8px; font-size: 12px; color: var(--secondary); cursor: pointer; min-height: 36px; }
    .check input { width: 18px; height: 18px; accent-color: var(--accent); }
    .form-actions { margin-top: 14px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }

    /* ── ADD TIME plan rows (settings) ───────────────────────────────── */
    .plan-row {
        display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; padding: 10px;
        border: 1px solid var(--line); border-radius: var(--radius-inner);
        background: rgba(4, 13, 24, 0.35);
    }
    .plan-field { flex: 1 1 120px; min-width: 0; display: flex; flex-direction: column; gap: 5px; }
    .plan-field label { font-size: 11px; letter-spacing: 0.08em; }
    .plan-field-check { flex: 0 1 auto; }
    .plan-field-check .check { min-height: 44px; font-size: 12px; font-weight: 700; letter-spacing: 0.06em; }
    .plan-field-remove { flex: 0 0 auto; }
    .link-preview {
        display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-top: 2px;
        padding: 9px 11px; border: 1px solid var(--line); border-radius: var(--radius-ctl);
        background: rgba(4, 13, 24, 0.45); font-size: 11px;
    }
    .link-preview-label { color: var(--tertiary); text-transform: uppercase; letter-spacing: 0.1em; font-size: 9.5px; font-weight: 700; }
    .link-preview-url { min-width: 0; overflow-wrap: anywhere; font-family: var(--mono); font-size: 10.5px; color: var(--bright); }
    .link-preview-open {
        display: inline-flex; align-items: center; justify-content: center; min-height: 36px; margin-left: auto;
        padding: 0 10px; border-radius: 8px; border: 1px solid var(--line-strong);
        font-size: 10px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; white-space: nowrap;
    }
    @media (max-width: 559px) {
        .plan-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; align-items: end; }
        .plan-field { flex: initial; }
        .plan-field-check { grid-column: 1 / -1; }
        .plan-field-remove { grid-column: 1 / -1; }
        .plan-field-remove .btn { width: 100%; }
        .link-preview-open { width: 100%; margin-left: 0; min-height: 44px; }
    }

    /* ── Tables (collapse to cards < 780px) ──────────────────────────── */
    .table-wrap {
        width: 100%; overflow-x: auto; overflow-y: hidden; -webkit-overflow-scrolling: touch;
        border: 1px solid var(--line); border-radius: var(--radius-inner);
        background: linear-gradient(180deg, rgba(4, 12, 23, 0.55), rgba(3, 10, 20, 0.35));
    }
    table { width: 100%; border-collapse: collapse; min-width: 820px; }
    th, td { padding: 11px 12px; text-align: left; vertical-align: top; border-bottom: 1px solid rgba(23, 64, 92, 0.65); }
    th {
        font-size: 10px; font-weight: 700; letter-spacing: 0.13em; text-transform: uppercase;
        color: var(--tertiary); background: linear-gradient(180deg, rgba(17, 41, 62, 0.96), rgba(13, 32, 51, 0.96));
        white-space: nowrap; position: sticky; top: 0; z-index: 1;
    }
    tr:last-child td { border-bottom: none; }
    tbody tr { transition: background var(--ease); }
    tbody tr:hover { background: rgba(34, 211, 238, 0.05); }
    @media (max-width: 779px) {
        .table-wrap { border: none; border-radius: 0; background: transparent; overflow: visible; }
        table.responsive { min-width: 0; display: block; }
        table.responsive thead { display: none; }
        table.responsive tbody { display: block; }
        table.responsive tr {
            display: block; margin-bottom: 10px; padding: 6px 12px;
            background: rgba(11, 27, 46, 0.9); border: 1px solid var(--line); border-radius: var(--radius-inner);
        }
        table.responsive td {
            display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
            padding: 8px 0; text-align: right; border-bottom: 1px solid rgba(23, 64, 92, 0.5);
            overflow-wrap: anywhere;
        }
        table.responsive tr td:last-child { border-bottom: none; }
        table.responsive td::before {
            content: attr(data-label); flex: 0 0 38%; text-align: left; padding-top: 2px;
            font-size: 9.5px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
            color: var(--tertiary);
        }
        table.responsive td > * { min-width: 0; }
        table.responsive td.cell-block { display: block; text-align: left; }
        table.responsive td.cell-block::before { display: block; margin-bottom: 4px; }
        table.responsive td .actions,
        table.responsive td .row-actions { justify-content: flex-end; }
        table.responsive td.cell-block .actions,
        table.responsive td.cell-block .row-actions { justify-content: flex-start; }
        table.responsive td.empty { display: block; text-align: center; }
        table.responsive td.empty::before { display: none; }
    }
    .cell-main { color: var(--text); font-weight: 600; }
    .cell-sub { display: block; margin-top: 3px; font-size: 11px; color: var(--secondary); line-height: 1.45; }
    @media (min-width: 780px) {
        td.mono, td .cell-sub.mono { white-space: nowrap; overflow-wrap: normal; }
        td.cell-wide { min-width: 200px; }
    }
    .muted { color: var(--tertiary); }
    .mono { font-family: var(--mono); font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }

    /* ── Pills / chips ───────────────────────────────────────────────── */
    .pill {
        display: inline-flex; align-items: center; gap: 5px; padding: 4px 8px; border-radius: 999px;
        font-size: 9px; font-weight: 700; letter-spacing: 0.10em; text-transform: uppercase;
        white-space: nowrap; border: 1px solid transparent;
    }
    .pill::before { content: ""; width: 5px; height: 5px; border-radius: 50%; background: currentColor; opacity: 0.85; }
    .pill-success { color: #86EFAC; background: rgba(52, 211, 153, 0.12); border-color: rgba(52, 211, 153, 0.30); }
    .pill-warning { color: #FDE68A; background: rgba(251, 191, 36, 0.12); border-color: rgba(251, 191, 36, 0.30); }
    .pill-error { color: #FCA5A5; background: rgba(248, 113, 113, 0.12); border-color: rgba(248, 113, 113, 0.30); }
    .pill-muted { color: #A9C3D4; background: rgba(100, 135, 159, 0.12); border-color: rgba(100, 135, 159, 0.30); }
    .pill-tnt { color: #FDBA74; background: rgba(251, 146, 60, 0.12); border-color: rgba(251, 146, 60, 0.30); }
    .chip {
        display: inline-flex; align-items: center; gap: 6px; padding: 4px 9px; border-radius: 999px;
        border: 1px solid var(--line); background: rgba(3, 10, 20, 0.4);
        font-family: var(--mono); font-size: 10px; color: var(--secondary); white-space: nowrap;
    }
    .flag { font-size: 16px; line-height: 1; color: var(--bright); }

    /* ── Details / inline edit ───────────────────────────────────────── */
    details { margin-bottom: 8px; }
    details > summary {
        cursor: pointer; list-style: none; padding: 9px 11px; border-radius: 10px;
        border: 1px solid var(--line); background: rgba(3, 10, 20, 0.30); color: var(--secondary);
        font-size: 11px; user-select: none; display: flex; align-items: center; gap: 8px;
        min-height: 36px; transition: border-color var(--ease), color var(--ease), background var(--ease);
    }
    details > summary::-webkit-details-marker { display: none; }
    details > summary::before { content: "\25B8"; color: var(--accent); font-size: 11px; transition: transform var(--ease); }
    details[open] > summary { border-color: rgba(34, 211, 238, 0.40); color: var(--bright); background: rgba(34, 211, 238, 0.06); }
    details[open] > summary::before { transform: rotate(90deg); }
    details > summary:hover { border-color: var(--line-strong); }
    .row-edit { margin: 6px 0 0; min-width: 220px; }
    @media (max-width: 779px) { .row-edit { min-width: 0; width: 100%; } }
    .row-edit[open] { width: 100%; max-width: 360px; }
    .row-edit .sub-form { margin-top: 10px; display: flex; flex-direction: column; gap: 10px; }
    .details-spaced { margin-bottom: 10px; }
    .details-body { margin-top: 10px; }

    /* ── Misc ────────────────────────────────────────────────────────── */
    .inline-form { margin: 0; display: inline; }
    .empty { padding: 22px 12px; text-align: center; color: var(--tertiary); font-size: 12px; }
    .empty-wrap { padding: 30px 14px 28px; text-align: center; grid-column: 1 / -1; }
    .empty-icon {
        width: 46px; height: 46px; margin: 0 auto 14px; display: grid; place-items: center;
        border-radius: 13px; color: var(--accent); background: var(--accent-soft);
        border: 1px solid rgba(34, 211, 238, 0.28);
        box-shadow: 0 0 22px rgba(34, 211, 238, 0.10);
    }
    .empty-icon svg { width: 22px; height: 22px; display: block; }
    .empty-title { font-size: 14px; font-weight: 700; color: var(--text); letter-spacing: 0.01em; }
    .empty-text { margin: 7px auto 0; max-width: 560px; font-size: 12px; color: var(--secondary); line-height: 1.65; }
    .empty-code {
        display: inline-block; margin-top: 12px; padding: 4px 9px; border-radius: 7px;
        background: rgba(3, 10, 20, 0.55); border: 1px solid var(--line);
        font-family: var(--mono); font-size: 10.5px; color: var(--bright); overflow-wrap: anywhere;
    }
    .footnote {
        margin-top: 22px; font-size: 9.5px; letter-spacing: 0.13em; text-transform: uppercase;
        color: var(--tertiary); text-align: center;
    }

    /* ── Mobile / touch polish ───────────────────────────────────────── */
    details > summary { overflow-wrap: anywhere; }
    @media (max-width: 767px) {
        .btn { min-height: 46px; padding: 0 16px; font-size: 11px; }
        .btn-sm { min-height: 44px; padding: 0 12px; font-size: 10px; }
        .preset { min-height: 44px; padding: 0 12px; font-size: 10.5px; }
        .check { min-height: 44px; }
        details > summary { min-height: 44px; padding: 10px 12px; }
        .field label, .plan-field label { font-size: 11px; }
        .field-hint { font-size: 12px; }
        .day-input-row input { width: 84px; min-width: 0; }
        .form-actions .btn { flex: 1 1 auto; }
        table.responsive td a { display: inline-flex; align-items: center; min-height: 44px; }
    }
    @media (max-width: 519px) {
        .card { padding: 12px; border-radius: 14px; }
        .device-card { padding: 12px; }
        .access-box { padding: 10px; }
        .device-head { flex-wrap: wrap; row-gap: 8px; }
        .device-head > .pill { order: 3; margin-left: 50px; margin-top: 0; }
        .access-pills { margin-left: 0; justify-content: flex-start; }
        .access-time { gap: 10px; }
        .gauge { width: 52px; height: 52px; flex-basis: 52px; }
        .access-actions { gap: 8px; }
        .access-actions form { flex: 1 1 calc(50% - 4px); display: flex; }
        .access-actions .btn { flex: 1 1 auto; width: 100%; }
        .row-actions { width: 100%; }
        .row-actions form, .row-actions .row-edit { flex: 1 1 auto; }
        .row-actions .btn { width: 100%; }
        .details-body .btn { width: 100%; }
    }

    /* ── Motion & accessibility gate ─────────────────────────────────── */
    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        *, *::before, *::after { animation: none !important; transition: none !important; }
        .fx-scan, .rc-radar { display: none !important; }
        .rc-scanline, .rc-antenna-halo { opacity: 0 !important; }
        .btn:active { transform: none !important; }
    }
</style>
