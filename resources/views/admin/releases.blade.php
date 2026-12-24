@extends('layouts.admin')

@section('title', 'Releases')

@section('content')
    @php
        $activeRelease = $activeReleaseId !== null
            ? $releases->first(fn ($release) => (int) $release->id === (int) $activeReleaseId)
            : null;
        $mandatoryCount = $releases->filter(fn ($release) => (bool) $release->mandatory)->count();
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">App Release Control</h1>
            <p class="page-sub">Signed update manifest source. The active release is served to clients from <span class="mono">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: config('app.url') }}</span>.</p>
        </div>
        <span class="chip">{{ count($releases) }} releases</span>
    </div>

    <div class="hud-summary" aria-label="Release summary">
        <div class="hud-tile is-live">
            <span class="hud-tile-label">Active release</span>
            <span class="hud-tile-value">{{ $activeRelease ? 'v'.$activeRelease->version_name : '—' }}</span>
            <span class="hud-tile-sub">{{ $activeRelease ? 'vc '.$activeRelease->version_code.' · live manifest' : 'No release active' }}</span>
        </div>
        <div class="hud-tile">
            <span class="hud-tile-label">Published</span>
            <span class="hud-tile-value">{{ count($releases) }}</span>
            <span class="hud-tile-sub">versions in the manifest feed</span>
        </div>
        <div class="hud-tile">
            <span class="hud-tile-label">Mandatory</span>
            <span class="hud-tile-value">{{ $mandatoryCount }}</span>
            <span class="hud-tile-sub">force-update flagged</span>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Published Releases</h2>
            <span class="card-meta">One release is active as the live update source</span>
        </div>

        <div class="table-wrap">
            <table class="responsive">
                <thead>
                    <tr>
                        <th>VC</th>
                        <th>Version</th>
                        <th>APK</th>
                        <th>SHA256</th>
                        <th>Size</th>
                        <th>Mandatory</th>
                        <th>Active</th>
                        <th>Published At</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($releases as $release)
                        @php
                            $sha = (string) ($release->apk_sha256 ?? '');
                            $shaShort = $sha !== '' ? substr($sha, 0, 16) . '…' : '—';
                            $isActive = $activeReleaseId !== null && (int) $activeReleaseId === (int) $release->id;
                        @endphp
                        <tr>
                            <td data-label="VC" class="mono">{{ $release->version_code }}</td>
                            <td data-label="Version" class="cell-block">
                                <div class="cell-main">{{ $release->version_name }}</div>
                                @if (!empty($release->changelog))
                                    <span class="cell-sub">{{ \Illuminate\Support\Str::limit((string) $release->changelog, 90) }}</span>
                                @endif
                            </td>
                            <td data-label="APK">
                                @if (!empty($release->apk_url))
                                    <a href="{{ $release->apk_url }}" target="_blank" rel="noopener noreferrer">APK link</a>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td data-label="SHA256" class="mono" @if($sha !== '') title="{{ $sha }}" @endif>{{ $shaShort }}</td>
                            <td data-label="Size" class="mono">{{ $release->apk_size ? number_format((int) $release->apk_size) . ' B' : '—' }}</td>
                            <td data-label="Mandatory">
                                @if ($release->mandatory)
                                    <span class="pill pill-warning">Yes</span>
                                @else
                                    <span class="pill pill-muted">No</span>
                                @endif
                            </td>
                            <td data-label="Active">
                                @if ($isActive)
                                    <span class="pill pill-success">Active</span>
                                @else
                                    <span class="pill pill-muted">Inactive</span>
                                @endif
                            </td>
                            <td data-label="Published At" class="mono">{{ $release->published_at ? $release->published_at->format('Y-m-d H:i:s') : '—' }}</td>
                            <td data-label="Action">
                                @if (! $isActive)
                                    <form method="POST" action="{{ route('admin.releases.activate', $release) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary">Activate</button>
                                    </form>
                                @else
                                    <span class="pill pill-success">Live</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="empty">No releases published yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Edit Release</h2>
            <span class="card-meta">Update APK URL, hash, size, changelog or mandatory flag</span>
        </div>

        @forelse ($releases as $release)
            @php
                $isActive = $activeReleaseId !== null && (int) $activeReleaseId === (int) $release->id;
            @endphp
            <details class="details-spaced">
                <summary class="mono">v{{ $release->version_code }} · {{ $release->version_name }} · {{ $isActive ? 'active' : 'inactive' }}</summary>
                <form method="POST" action="{{ route('admin.releases.update', $release) }}" class="details-body">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="edit-version-name-{{ $release->id }}">Version Name</label>
                            <input id="edit-version-name-{{ $release->id }}" name="version_name" type="text" required value="{{ $release->version_name }}">
                        </div>
                        <div class="field full">
                            <label for="edit-apk-url-{{ $release->id }}">APK URL</label>
                            <input id="edit-apk-url-{{ $release->id }}" name="apk_url" type="url" value="{{ $release->apk_url }}" placeholder="https://.../app-release.apk">
                        </div>
                        <div class="field">
                            <label for="edit-apk-sha-{{ $release->id }}">APK SHA256</label>
                            <input id="edit-apk-sha-{{ $release->id }}" name="apk_sha256" type="text" class="mono" value="{{ $release->apk_sha256 }}" placeholder="64 hex chars">
                        </div>
                        <div class="field">
                            <label for="edit-apk-size-{{ $release->id }}">APK Size (bytes)</label>
                            <input id="edit-apk-size-{{ $release->id }}" name="apk_size" type="number" min="0" step="1" class="mono" value="{{ $release->apk_size }}">
                        </div>
                        <div class="field full">
                            <label for="edit-changelog-{{ $release->id }}">Changelog</label>
                            <textarea id="edit-changelog-{{ $release->id }}" name="changelog" rows="3">{{ $release->changelog }}</textarea>
                        </div>
                        <div class="field full">
                            <div class="check-row">
                                <label class="check">
                                    <input type="checkbox" name="mandatory" value="1" {{ $release->mandatory ? 'checked' : '' }}>
                                    <span>Mandatory update</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">Save Release</button>
                    </div>
                </form>
            </details>
        @empty
            <p class="muted">No releases to edit.</p>
        @endforelse
    </div>

    <div class="card">
        <div class="card-head">
            <h2 class="card-title">Publish Release</h2>
            <span class="card-meta">Register a new app version for the updater</span>
        </div>

        <form method="POST" action="{{ route('admin.releases.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="version_code">Version Code</label>
                    <input id="version_code" name="version_code" type="number" min="1" step="1" required value="{{ old('version_code') }}" class="mono">
                </div>
                <div class="field">
                    <label for="version_name">Version Name</label>
                    <input id="version_name" name="version_name" type="text" required value="{{ old('version_name') }}" placeholder="e.g. 1.0.2">
                </div>
                <div class="field full">
                    <label for="apk_url">APK URL</label>
                    <input id="apk_url" name="apk_url" type="url" value="{{ old('apk_url') }}" placeholder="https://.../app-release.apk">
                </div>
                <div class="field">
                    <label for="apk_sha256">APK SHA256</label>
                    <input id="apk_sha256" name="apk_sha256" type="text" value="{{ old('apk_sha256') }}" class="mono" placeholder="64 hex chars">
                    <div class="field-hint">64-character hex digest of the APK file.</div>
                </div>
                <div class="field">
                    <label for="apk_size">APK Size (bytes)</label>
                    <input id="apk_size" name="apk_size" type="number" min="0" step="1" value="{{ old('apk_size') }}" class="mono" placeholder="e.g. 18432000">
                </div>
                <div class="field full">
                    <label for="changelog">Changelog</label>
                    <textarea id="changelog" name="changelog" rows="4" placeholder="What changed in this release">{{ old('changelog') }}</textarea>
                </div>
                <div class="field full">
                    <div class="check-row">
                        <label class="check">
                            <input type="checkbox" name="mandatory" value="1" {{ old('mandatory') ? 'checked' : '' }}>
                            <span>Mandatory update</span>
                        </label>
                        <label class="check">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                            <span>Set active on publish</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Publish Release</button>
            </div>
        </form>
    </div>
@endsection
