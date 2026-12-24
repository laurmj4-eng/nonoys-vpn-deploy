@extends('layouts.admin')

@section('title', 'Active Users')

@section('content')
    <style>
        .au-tabs {
            display: flex; flex-wrap: wrap; gap: 8px; margin: 0 2px 16px;
        }
        .au-tab {
            display: inline-flex; align-items: center; gap: 8px; min-height: 36px;
            padding: 0 12px; border-radius: 999px; border: 1px solid var(--line);
            background: rgba(8, 22, 39, 0.75); color: var(--secondary);
            font-size: 11px; font-weight: 700; letter-spacing: 0.06em;
            transition: color var(--ease), border-color var(--ease), background var(--ease);
        }
        .au-tab svg { width: 14px; height: 14px; flex: 0 0 14px; }
        .au-tab:hover { color: var(--bright); border-color: var(--line-strong); }
        .au-tab.is-active {
            color: var(--bright); background: var(--accent-soft);
            border-color: rgba(34, 211, 238, 0.42);
        }
        .au-tab-count {
            display: inline-flex; align-items: center; justify-content: center;
            min-width: 22px; padding: 1px 6px; border-radius: 999px;
            font-family: var(--mono); font-size: 10px; font-weight: 700;
            color: #FDBA74; background: rgba(251, 146, 60, 0.16);
            border: 1px solid rgba(251, 146, 60, 0.35);
        }
        .au-card-head {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 8px 16px; margin-bottom: 14px; padding-bottom: 12px;
            border-bottom: 1px solid var(--line);
        }
        .au-card-title {
            display: inline-flex; align-items: center; gap: 8px;
            margin: 0; font-size: 12px; font-weight: 700; letter-spacing: 0.03em;
            color: var(--text);
        }
        .au-card-title svg { width: 15px; height: 15px; color: var(--accent); }
        .au-card-sub { margin: 4px 0 0 23px; font-size: 11px; color: var(--tertiary); }
        .au-badge {
            color: #FDBA74; border-color: rgba(251, 146, 60, 0.35);
            background: rgba(251, 146, 60, 0.12);
        }
        .au-table { min-width: 0; }
        .au-table th, .au-table td { padding: 11px 14px; }
        .au-table th:first-child, .au-table td:first-child { width: 44px; color: var(--tertiary); }
        .au-table th:last-child, .au-table td:last-child { text-align: right; }
        .au-table .au-count {
            font-family: var(--mono); font-size: 13px; font-weight: 700;
            color: var(--text); font-variant-numeric: tabular-nums;
        }
        .au-name { display: inline-flex; align-items: center; flex-wrap: wrap; gap: 8px; color: var(--text); font-weight: 600; }
        .au-id {
            display: inline-block; padding: 2px 6px; border-radius: 6px;
            font-family: var(--mono); font-size: 10px; font-weight: 600;
            color: var(--secondary); background: rgba(17, 41, 62, 0.85);
            border: 1px solid var(--line);
        }
        .au-flag { font-size: 17px; line-height: 1; flex: 0 0 auto; }
        .au-proto {
            display: inline-block; padding: 3px 7px; border-radius: 6px;
            font-family: var(--mono); font-size: 10px; font-weight: 700; letter-spacing: 0.06em;
            color: var(--secondary); background: rgba(17, 41, 62, 0.85);
            border: 1px solid var(--line);
        }
        .au-empty { padding: 26px 14px; text-align: center; color: var(--tertiary); font-size: 12.5px; }
        @media (max-width: 767px) {
            .au-tab { flex: 1 1 auto; justify-content: center; min-height: 44px; font-size: 10.5px; }
        }
        @media (max-width: 779px) {
            .au-card-sub { margin-left: 0; }
            .au-table th:last-child, .au-table td:last-child { text-align: right; }
        }
        @media (max-width: 519px) {
            .au-tabs { gap: 6px; margin: 0 0 12px; }
            .au-tab { padding: 0 10px; }
        }
    </style>

    <div class="page-head">
        <div>
            <h1 class="page-title">Active Users</h1>
            <p class="page-sub">Connected users by server, payload and country</p>
        </div>
        <span class="chip">{{ $active_total }} active now</span>
    </div>

    <nav class="au-tabs" aria-label="Active users views">
        <a class="au-tab{{ $tab === 'servers' ? ' is-active' : '' }}" href="{{ route('admin.active-users', ['tab' => 'servers']) }}" @if($tab === 'servers') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/></svg>
            Servers <span class="au-tab-count">{{ count($servers) }}</span>
        </a>
        <a class="au-tab{{ $tab === 'payloads' ? ' is-active' : '' }}" href="{{ route('admin.active-users', ['tab' => 'payloads']) }}" @if($tab === 'payloads') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 7v10l8 4 8-4V7l-8-4z"/><path d="M4.3 7.2 12 11l7.7-3.8"/><path d="M12 11v10"/></svg>
            Payloads <span class="au-tab-count">{{ count($payloads) }}</span>
        </a>
        <a class="au-tab{{ $tab === 'country' ? ' is-active' : '' }}" href="{{ route('admin.active-users', ['tab' => 'country']) }}" @if($tab === 'country') aria-current="page" @endif>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a15 15 0 0 1 0 18a15 15 0 0 1 0-18"/></svg>
            Country <span class="au-tab-count">{{ count($countries) }}</span>
        </a>
    </nav>

    <section class="card" aria-label="Active users breakdown">
        @if ($tab === 'payloads')
            <div class="au-card-head">
                <div>
                    <h2 class="au-card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 7v10l8 4 8-4V7l-8-4z"/><path d="M4.3 7.2 12 11l7.7-3.8"/><path d="M12 11v10"/></svg>
                        Payloads · Active Users
                    </h2>
                    <p class="au-card-sub">Connected devices per payload · heartbeat every minute</p>
                </div>
                <span class="chip au-badge">{{ $active_total }} active now</span>
            </div>

            @if (count($payloads) === 0)
                <div class="au-empty">No active devices in the last 2 minutes</div>
            @else
                <div class="table-wrap">
                    <table class="responsive au-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Payload</th>
                                <th>Protocol</th>
                                <th>Users active now</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payloads as $index => $row)
                                @php
                                    $payloadLabel = $row['name'];
                                    $payloadId = null;
                                    if (preg_match('/^(.*?)\s*(?:ID\s*|#)(\d+)\s*$/i', $payloadLabel, $m)) {
                                        $payloadLabel = trim($m[1]);
                                        $payloadId = $m[2];
                                    }
                                @endphp
                                <tr>
                                    <td data-label="#">{{ $index + 1 }}</td>
                                    <td data-label="Payload">
                                        <span class="au-name">
                                            <span>{{ $payloadLabel }}</span>
                                            @if ($payloadId !== null)
                                                <span class="au-id">ID {{ $payloadId }}</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td data-label="Protocol"><span class="au-proto">{{ $row['protocol'] }}</span></td>
                                    <td data-label="Users active now"><span class="au-count">{{ $row['count'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @elseif ($tab === 'country')
            <div class="au-card-head">
                <div>
                    <h2 class="au-card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a15 15 0 0 1 0 18a15 15 0 0 1 0-18"/></svg>
                        Top Countries · Active Users
                    </h2>
                    <p class="au-card-sub">Connected devices per country · heartbeat every minute</p>
                </div>
                <span class="chip au-badge">{{ count($countries) }} countries</span>
            </div>

            @if (count($countries) === 0)
                <div class="au-empty">No active devices in the last 2 minutes</div>
            @else
                <div class="table-wrap">
                    <table class="responsive au-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Country</th>
                                <th>Users active now</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($countries as $index => $row)
                                <tr>
                                    <td data-label="#">{{ $index + 1 }}</td>
                                    <td data-label="Country">
                                        <span class="au-name">
                                            <span class="au-flag" aria-hidden="true">{{ $row['flag'] }}</span>
                                            <span>{{ $row['name'] }}</span>
                                        </span>
                                    </td>
                                    <td data-label="Users active now"><span class="au-count">{{ $row['count'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            <div class="au-card-head">
                <div>
                    <h2 class="au-card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/></svg>
                        Servers · Active Users
                    </h2>
                    <p class="au-card-sub">Connected devices per server · heartbeat every minute</p>
                </div>
                <span class="chip au-badge">{{ $active_total }} active now</span>
            </div>

            @if (count($servers) === 0)
                <div class="au-empty">No active devices in the last 2 minutes</div>
            @else
                <div class="table-wrap">
                    <table class="responsive au-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Server</th>
                                <th>Users active now</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($servers as $index => $row)
                                <tr>
                                    <td data-label="#">{{ $index + 1 }}</td>
                                    <td data-label="Server"><span class="au-name">{{ $row['name'] }}</span></td>
                                    <td data-label="Users active now"><span class="au-count">{{ $row['count'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </section>
@endsection
