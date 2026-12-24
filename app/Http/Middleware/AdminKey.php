<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('nonoy.admin_key');
        $fingerprint = $request->session()->get('admin_key_fp');

        if (! $request->session()->get('admin_authenticated', false)
            || $expected === ''
            || ! is_string($fingerprint)
            || ! hash_equals(hash('sha256', $expected), $fingerprint)) {
            // Missing session, or the ADMIN_KEY was rotated since login:
            // force a fresh login with the current key.
            $request->session()->forget(['admin_authenticated', 'admin_key_fp']);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        }

        return $next($request);
    }
}
