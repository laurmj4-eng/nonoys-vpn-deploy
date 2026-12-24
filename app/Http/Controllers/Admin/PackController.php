<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigPack;
use App\Services\PackValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackController extends Controller
{
    public function index(): View
    {
        $packs = ConfigPack::orderByDesc('published_at')->orderByDesc('id')->get();
        $activePackId = ConfigPack::where('is_active', true)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->value('id');

        return view('admin.packs', compact('packs', 'activePackId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pack_version' => ['required', 'string', 'max:60', 'unique:config_packs,pack_version'],
            'label' => ['nullable', 'string', 'max:120'],
            'template' => ['required', 'string'],
            'payload_b64' => ['required', 'string'],
            'token_scheme' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'xray_config' => ['nullable', 'string'],
            'config_version' => ['nullable', 'string', 'max:20'],
            'country_code' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'country_name' => ['nullable', 'string', 'max:60'],
        ]);

        $data['country_code'] = $data['country_code'] ?? null;
        if ($data['country_code']) {
            $data['country_code'] = strtoupper($data['country_code']);
        }
        $data['country_name'] = $data['country_name'] ?? null;

        $payload = base64_decode(preg_replace('/\s+/', '', $data['payload_b64']), true);
        if ($payload === false) {
            return back()->withErrors(['payload_b64' => 'payload_b64 is not valid base64.'])->withInput();
        }

        $errors = app(PackValidator::class)->errors($data['template'], $payload, $data['xray_config'] ?? null);
        $formErrors = [
            'template' => $errors['template'] ?? [],
            'payload_b64' => $errors['payload'] ?? [],
            'xray_config' => $errors['xray'] ?? [],
        ];
        if ($formErrors['template'] !== [] || $formErrors['payload_b64'] !== [] || $formErrors['xray_config'] !== []) {
            return back()->withErrors($formErrors)->withInput();
        }

        $xrayConfig = isset($data['xray_config']) ? trim($data['xray_config']) : '';
        $xrayConfig = $xrayConfig !== '' ? $xrayConfig : null;

        $active = $request->boolean('is_active');
        if ($active) {
            ConfigPack::query()->update(['is_active' => false]);
        }

        ConfigPack::create([
            'pack_version' => $data['pack_version'],
            'label' => $data['label'] ?? null,
            'template' => $data['template'],
            'payload_b64' => base64_encode($payload),
            'token_scheme' => $data['token_scheme'] ?? 'a0(false) AES-GCM',
            'template_sha256' => hash('sha256', $data['template']),
            'payload_sha256' => hash('sha256', $payload),
            'xray_config' => $xrayConfig,
            'xray_sha256' => $xrayConfig !== null ? hash('sha256', $xrayConfig) : null,
            'notes' => $data['notes'] ?? null,
            'config_version' => $data['config_version'] ?? null,
            'country_code' => $data['country_code'] ?? null,
            'country_name' => $data['country_name'] ?? null,
            'is_active' => $active,
            'published_at' => now(),
        ]);

        return redirect()->route('admin.packs')->with('status', 'Config pack published.');
    }

    public function activate(ConfigPack $pack): RedirectResponse
    {
        $payload = base64_decode(preg_replace('/\s+/', '', (string) $pack->payload_b64), true);
        if ($payload === false) {
            $payload = '';
        }

        $errors = app(PackValidator::class)->errors((string) $pack->template, $payload, $pack->xray_config);
        $messages = array_merge($errors['template'] ?? [], $errors['payload'] ?? [], $errors['xray'] ?? []);
        if ($messages !== []) {
            return back()->withErrors(['pack' => 'Pack fails validation: '.implode('; ', $messages)]);
        }

        ConfigPack::query()->where('id', '!=', $pack->id)->update(['is_active' => false]);
        $pack->is_active = true;
        $pack->published_at = now();
        $pack->save();

        return redirect()->route('admin.packs')
            ->with('status', 'Pack '.$pack->pack_version.' is now active.');
    }

    public function update(Request $request, ConfigPack $pack): RedirectResponse
    {
        $request->validate([
            'label' => ['nullable', 'string', 'max:120'],
            'config_version' => ['nullable', 'string', 'max:20'],
            'country_code' => ['nullable', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'country_name' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        $updates = [];
        foreach (['label', 'config_version', 'country_code', 'country_name', 'notes'] as $field) {
            if (! $request->has($field)) {
                continue;
            }
            $value = $request->input($field);
            if ($field === 'country_code' && is_string($value) && trim($value) !== '') {
                $value = strtoupper(trim($value));
            }
            if ($value !== null && $value !== '') {
                $updates[$field] = $value;
            }
        }

        if ($updates !== []) {
            $pack->update($updates);
        }

        return redirect()->route('admin.packs')
            ->with('status', 'Pack metadata updated.');
    }
}
