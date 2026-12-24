@extends('layouts.admin')

@section('title', 'Packs')

@section('content')
    @php
        $activePack = $activePackId !== null
            ? $packs->first(fn ($pack) => (int) $pack->id === (int) $activePackId)
            : null;
        $configLabel = $activePack && $activePack->config_version ? 'cfg '.$activePack->config_version : '—';
        $countryLabel = $activePack && $activePack->country_code
            ? $activePack->country_code.($activePack->country_name ? ' · '.$activePack->country_name : '')
            : 'no region set';
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Config packs</h1>
            <p class="page-sub">The active pack is signed into every update manifest and delivered to the app. Edit metadata such as config version, country and release notes without republishing bytes.</p>
        </div>
    </div>

    <div class="hud-summary" aria-label="Pack summary">
        <div class="hud-tile is-live">
            <span class="hud-tile-label">Active pack</span>
            <span class="hud-tile-value">{{ $activePack ? $activePack->pack_version : '—' }}</span>
            <span class="hud-tile-sub">{{ $activePack ? ($activePack->label ?: 'signed to the manifest') : 'No pack active' }}</span>
        </div>
        <div class="hud-tile">
            <span class="hud-tile-label">Published</span>
            <span class="hud-tile-value">{{ count($packs) }}</span>
            <span class="hud-tile-sub">packs on the delivery rail</span>
        </div>
        <div class="hud-tile">
            <span class="hud-tile-label">Config</span>
            <span class="hud-tile-value">{{ $configLabel }}</span>
            <span class="hud-tile-sub">{{ $countryLabel }}</span>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Published Packs</h2>
            <span class="card-meta">{{ count($packs) }} packs · one active</span>
        </div>

        <div class="table-wrap">
            <table class="responsive">
                <thead>
                    <tr>
                        <th>Pack Version</th>
                        <th>Label</th>
                        <th>Config</th>
                        <th>Digests</th>
                        <th>Token Scheme</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($packs as $pack)
                        @php
                            $tplSha = (string) ($pack->template_sha256 ?? '');
                            $paySha = (string) ($pack->payload_sha256 ?? '');
                            $xraySha = (string) ($pack->xray_sha256 ?? '');
                            $tplShort = $tplSha !== '' ? substr($tplSha, 0, 12) . '…' : '—';
                            $payShort = $paySha !== '' ? substr($paySha, 0, 12) . '…' : '—';
                            $xrayShort = $xraySha !== '' ? substr($xraySha, 0, 12) . '…' : '—';
                            $isActive = $activePackId !== null && (int) $activePackId === (int) $pack->id;
                        @endphp
                        <tr>
                            <td data-label="Pack" class="mono">{{ $pack->pack_version }}</td>
                            <td data-label="Label" class="cell-block cell-wide">
                                <div class="cell-main">{{ $pack->label ?: '—' }}</div>
                                @if (!empty($pack->notes))
                                    <span class="cell-sub">{{ \Illuminate\Support\Str::limit((string) $pack->notes, 90) }}</span>
                                @endif
                            </td>
                            <td data-label="Config" class="cell-block">
                                <div class="cell-main mono">{{ $pack->config_version ?: '—' }}</div>
                                @if (!empty($pack->country_code))
                                    <span class="cell-sub">{{ $pack->country_code }} {{ $pack->country_name ?: '' }}</span>
                                @endif
                            </td>
                            <td data-label="Digests" class="cell-block">
                                <span class="cell-sub mono" @if($tplSha !== '') title="template: {{ $tplSha }}" @endif>T {{ $tplShort }}</span>
                                <span class="cell-sub mono" @if($paySha !== '') title="payload: {{ $paySha }}" @endif>P {{ $payShort }}</span>
                                <span class="cell-sub mono" @if($xraySha !== '') title="xray: {{ $xraySha }}" @endif>X {{ $xrayShort }}</span>
                            </td>
                            <td data-label="Token">
                                <span class="pill pill-tnt">{{ $pack->token_scheme ?: '—' }}</span>
                            </td>
                            <td data-label="Status">
                                @if ($isActive)
                                    <span class="pill pill-success">Active</span>
                                @else
                                    <span class="pill pill-muted">Inactive</span>
                                @endif
                            </td>
                            <td data-label="Actions" class="cell-block">
                                <div class="row-actions">
                                    @if (! $isActive)
                                        <form method="POST" action="{{ route('admin.packs.activate', $pack) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">Activate</button>
                                        </form>
                                    @endif
                                    <details class="row-edit">
                                        <summary>Edit metadata</summary>
                                        <form method="POST" action="{{ route('admin.packs.update', $pack) }}" class="sub-form">
                                            @csrf
                                            <div class="field">
                                                <label for="pack-label-{{ $pack->id }}">Label</label>
                                                <input id="pack-label-{{ $pack->id }}" type="text" name="label" value="{{ $pack->label ?: '' }}" placeholder="Optional human label">
                                            </div>
                                            <div class="field">
                                                <label for="pack-config-{{ $pack->id }}">Config Version</label>
                                                <input id="pack-config-{{ $pack->id }}" type="text" name="config_version" value="{{ $pack->config_version ?: '' }}" placeholder="1.4">
                                            </div>
                                            <div class="field">
                                                <label for="pack-country-code-{{ $pack->id }}">Country Code</label>
                                                <input id="pack-country-code-{{ $pack->id }}" type="text" name="country_code" value="{{ $pack->country_code ?: '' }}" placeholder="PH" maxlength="2">
                                            </div>
                                            <div class="field">
                                                <label for="pack-country-name-{{ $pack->id }}">Country Name</label>
                                                <input id="pack-country-name-{{ $pack->id }}" type="text" name="country_name" value="{{ $pack->country_name ?: '' }}" placeholder="Philippines">
                                            </div>
                                            <div class="field">
                                                <label for="pack-notes-{{ $pack->id }}">Notes</label>
                                                <textarea id="pack-notes-{{ $pack->id }}" name="notes" rows="2">{{ $pack->notes ?: '' }}</textarea>
                                            </div>
                                            <div class="form-actions">
                                                <button type="submit" class="btn btn-sm btn-primary">Save metadata</button>
                                            </div>
                                        </form>
                                    </details>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="empty">No config packs published yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Publish Pack</h2>
            <span class="card-meta">New template and payload pair for the injector</span>
        </div>

        <form method="POST" action="{{ route('admin.packs.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="pack_version">Pack Version</label>
                    <input id="pack_version" name="pack_version" type="text" required value="{{ old('pack_version') }}" class="mono" placeholder="e.g. pack-2026.12.18-01">
                </div>
                <div class="field">
                    <label for="label">Label</label>
                    <input id="label" name="label" type="text" value="{{ old('label') }}" placeholder="Optional human label">
                </div>
                <div class="field">
                    <label for="config_version">Config Version</label>
                    <input id="config_version" name="config_version" type="text" placeholder="1.4" value="{{ old('config_version') }}">
                </div>
                <div class="field">
                    <label for="country_code">Country Code</label>
                    <input id="country_code" name="country_code" type="text" placeholder="PH" maxlength="2" value="{{ old('country_code') }}">
                </div>
                <div class="field">
                    <label for="country_name">Country Name</label>
                    <input id="country_name" name="country_name" type="text" placeholder="Philippines" value="{{ old('country_name') }}">
                </div>
                <div class="field full">
                    <label for="template">Template</label>
                    <textarea id="template" name="template" rows="8" required class="mono" placeholder="OpenVPN .ovpn template containing __NONOY_TOKEN__">{{ old('template') }}</textarea>
                    <div class="field-hint">OpenVPN .ovpn text with <span class="mono">__NONOY_TOKEN__</span> placeholder.</div>
                </div>
                <div class="field full">
                    <label for="payload_b64">Payload (Base64)</label>
                    <textarea id="payload_b64" name="payload_b64" rows="3" required class="mono" placeholder="Base64 of raw injector payload bytes">{{ old('payload_b64') }}</textarea>
                    <div class="field-hint">payload_b64 = base64 of the raw injector payload bytes.</div>
                </div>
                <div class="field">
                    <label for="token_scheme">Token Scheme</label>
                    <input id="token_scheme" name="token_scheme" type="text" value="{{ old('token_scheme', 'a0(false) AES-GCM') }}" class="mono">
                </div>
                <div class="field full">
                    <label for="xray_config">Xray Config (JSON)</label>
                    <textarea id="xray_config" name="xray_config" rows="4" class="mono" placeholder="Xray-core VLESS config JSON (optional)">{{ old('xray_config') }}</textarea>
                    <div class="field-hint">Optional Xray-core VLESS config JSON; SHA-256 is computed automatically and served as xray_sha256.</div>
                </div>
                <div class="field full">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="2" placeholder="Release notes shown in the app popup (optional)">{{ old('notes') }}</textarea>
                </div>
                <div class="field full">
                    <div class="check-row">
                        <label class="check">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active') ? 'checked' : '' }}>
                            <span>Set active on publish</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Publish Pack</button>
            </div>
        </form>
    </div>
@endsection
