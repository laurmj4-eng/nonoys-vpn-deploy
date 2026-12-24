<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('admin_authenticated', false)) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate(['key' => ['required', 'string', 'max:200']]);

        $limiterKey = 'admin-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            $seconds = RateLimiter::availableIn($limiterKey);

            return back()->withErrors(['key' => "Too many attempts. Try again in {$seconds}s."]);
        }

        $expected = (string) config('nonoy.admin_key');
        $given = (string) $request->input('key');
        if ($expected === '' || ! hash_equals($expected, $given)) {
            RateLimiter::hit($limiterKey, 60);

            return back()->withErrors(['key' => 'Invalid admin key.']);
        }

        RateLimiter::clear($limiterKey);
        $request->session()->regenerate();
        $request->session()->put('admin_authenticated', true);
        $request->session()->put('admin_key_fp', hash('sha256', $expected));

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['admin_authenticated', 'admin_key_fp']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
