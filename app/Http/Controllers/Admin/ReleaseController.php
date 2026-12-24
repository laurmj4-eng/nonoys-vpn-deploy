<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Release;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReleaseController extends Controller
{
    public function index(): View
    {
        $releases = Release::orderByDesc('version_code')->get();
        $activeReleaseId = Release::where('is_active', true)
            ->orderByDesc('version_code')
            ->value('id');

        return view('admin.releases', compact('releases', 'activeReleaseId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'version_code' => ['required', 'integer', 'min:1', 'unique:releases,version_code'],
            'version_name' => ['required', 'string', 'max:60'],
            'apk_url' => ['nullable', 'url:https', 'max:500'],
            'apk_sha256' => ['nullable', 'required_with:apk_url', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
            'apk_size' => ['nullable', 'integer', 'min:0'],
            'changelog' => ['nullable', 'string'],
            'mandatory' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $active = $request->boolean('is_active');
        if ($active) {
            Release::query()->update(['is_active' => false]);
        }

        Release::create([
            'version_code' => (int) $data['version_code'],
            'version_name' => $data['version_name'],
            'apk_url' => $data['apk_url'] ?? null,
            'apk_sha256' => isset($data['apk_sha256']) ? strtolower($data['apk_sha256']) : null,
            'apk_size' => (int) ($data['apk_size'] ?? 0),
            'changelog' => $data['changelog'] ?? null,
            'mandatory' => $request->boolean('mandatory'),
            'is_active' => $active,
            'published_at' => now(),
        ]);

        return redirect()->route('admin.releases')->with('status', 'Release published.');
    }

    public function update(Request $request, Release $release): RedirectResponse
    {
        $data = $request->validate([
            'version_name' => ['required', 'string', 'max:60'],
            'apk_url' => ['nullable', 'url:https', 'max:500'],
            'apk_sha256' => ['nullable', 'required_with:apk_url', 'string', 'regex:/^[a-fA-F0-9]{64}$/'],
            'apk_size' => ['nullable', 'integer', 'min:0'],
            'changelog' => ['nullable', 'string'],
            'mandatory' => ['nullable', 'boolean'],
        ]);

        $release->version_name = $data['version_name'];
        $release->apk_url = $data['apk_url'] ?? null;
        $release->apk_sha256 = isset($data['apk_sha256']) ? strtolower($data['apk_sha256']) : null;
        $release->apk_size = (int) ($data['apk_size'] ?? 0);
        $release->changelog = $data['changelog'] ?? null;
        $release->mandatory = $request->boolean('mandatory');
        $release->save();

        return redirect()->route('admin.releases')
            ->with('status', 'Release '.$release->version_name.' updated.');
    }

    public function activate(Release $release): RedirectResponse
    {
        Release::query()->where('id', '!=', $release->id)->update(['is_active' => false]);
        $release->is_active = true;
        $release->published_at = now();
        $release->save();

        return redirect()->route('admin.releases')
            ->with('status', 'Release '.$release->version_name.' is now active.');
    }
}
