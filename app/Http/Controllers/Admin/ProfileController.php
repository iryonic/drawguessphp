<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Admin;
use App\Models\LoginAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        $lockouts = LoginAttempt::query()
            ->where('attempt_time', '>', now()->subMinutes(10))
            ->selectRaw('ip_address, COUNT(*) as attempts, MAX(attempt_time) as last_attempt')
            ->groupBy('ip_address')
            ->orderByDesc('attempts')
            ->get();

        return view('admin.profile', [
            'admin' => $admin,
            'admins' => Admin::query()->orderBy('id')->get(),
            'lockouts' => $lockouts,
            'total_attempts' => LoginAttempt::query()->count(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();
        $validated = $request->validated();

        if (! Hash::check($validated['current_password'], $admin->password_hash)) {
            return back()->with('error', 'Current password verification failed.');
        }

        $newUsername = trim($validated['username']);
        if ($newUsername === '') {
            return back()->with('error', 'Username cannot be empty.');
        }

        $usernameTaken = Admin::query()
            ->where('username', $newUsername)
            ->whereKeyNot($admin->id)
            ->exists();

        if ($usernameTaken) {
            return back()->with('error', 'Error updating profile: Username already taken.');
        }

        $updates = ['username' => $newUsername];
        $newPassword = $validated['password'] ?? null;

        if (! empty($newPassword)) {
            $updates['password_hash'] = Hash::make($newPassword);
            $success = 'Profile updated successfully (including password).';
        } else {
            $success = 'Username updated successfully.';
        }

        $admin->update($updates);
        $request->session()->regenerate();

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', $success);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        /** @var Admin $currentAdmin */
        $currentAdmin = Auth::guard('admin')->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_username' => ['required', 'string', 'min:3', 'max:50', 'unique:admins,username'],
            'new_password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $currentAdmin->password_hash)) {
            return back()->with('error', 'Current password verification failed.');
        }

        Admin::query()->create([
            'username' => trim($validated['new_username']),
            'password_hash' => Hash::make($validated['new_password']),
            'created_at' => now(),
        ]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', "Created new admin account \"{$validated['new_username']}\".");
    }

    public function destroyAdmin(Admin $adminUser): RedirectResponse
    {
        /** @var Admin $currentAdmin */
        $currentAdmin = Auth::guard('admin')->user();

        if ($adminUser->id === $currentAdmin->id) {
            return back()->with('error', 'You cannot delete your own active admin account.');
        }

        if (Admin::query()->count() <= 1) {
            return back()->with('error', 'At least one admin account must remain.');
        }

        $username = $adminUser->username;
        $adminUser->delete();

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', "Deleted admin account \"{$username}\".");
    }

    public function clearLockouts(): RedirectResponse
    {
        $cleared = LoginAttempt::query()->delete();

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', "Cleared {$cleared} failed login attempt record(s).");
    }
}
