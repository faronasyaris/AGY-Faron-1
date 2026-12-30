<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\ProvisionNewUserAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['username' => $credentials['username'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        $user = Auth::user();
        $user->update(['last_login_at' => now('Asia/Jakarta')]);

        if (! $user->isActive()) {
            return redirect()->route('account.status');
        }

        if ($user->must_change_password) {
            return redirect()->route('account.change-password');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, ProvisionNewUserAccount $provisioner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $requireApproval = AppSetting::getBool('require_admin_approval', true);
        $status = $requireApproval ? 'pending' : 'active';

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'role' => 'user',
            'status' => $status,
            'must_change_password' => false,
        ]);

        $provisioner->handle($user);

        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->isActive()) {
            return redirect()->route('account.status');
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function accountStatus(): View|RedirectResponse
    {
        $user = Auth::user();
        if ($user->isActive()) {
            return redirect()->route('dashboard');
        }

        return view('auth.status', ['user' => $user]);
    }

    public function showChangePassword(): View
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);

        return redirect()->route('dashboard')->with('toast', 'Password berhasil diperbarui.');
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'voice_auto_save' => ['nullable', 'boolean'],
            'theme_preference' => ['nullable', 'in:light,dark,system'],
        ]);

        $user = $request->user();
        if (array_key_exists('voice_auto_save', $data)) {
            $user->voice_auto_save = (bool) $data['voice_auto_save'];
        }
        if (isset($data['theme_preference'])) {
            $user->theme_preference = $data['theme_preference'];
        }
        $user->save();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('toast', 'Preferensi disimpan.');
    }
}
