<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\Admin;
use App\Models\LoginAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $ip = (string) $request->ip();

        $failures = LoginAttempt::query()
            ->where('ip_address', $ip)
            ->where('attempt_time', '>', now()->subMinutes(10))
            ->count();

        if ($failures >= 5) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Too many failed attempts. Account locked for 10 minutes.');
        }

        $validated = $request->validated();
        $admin = Admin::query()
            ->where('username', trim($validated['username']))
            ->first();

        if ($admin && Hash::check($validated['password'], $admin->password_hash)) {
            LoginAttempt::query()->where('ip_address', $ip)->delete();

            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        LoginAttempt::query()->create([
            'ip_address' => $ip,
            'attempt_time' => now(),
        ]);

        return back()
            ->withInput($request->only('username'))
            ->with('error', 'Access Denied: Invalid Username or Password');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login', ['msg' => 'Logged out successfully']);
    }
}
