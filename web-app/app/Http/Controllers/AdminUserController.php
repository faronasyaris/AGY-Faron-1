<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\ProvisionNewUserAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        // Zero-Leakage: strictly select non-financial user metadata only
        $users = User::select([
            'id',
            'name',
            'username',
            'role',
            'status',
            'must_change_password',
            'created_at',
            'last_login_at',
        ])->orderByDesc('created_at')->get();

        $requireApproval = AppSetting::getBool('require_admin_approval', true);

        return view('admin.users', [
            'users' => $users,
            'totalUsers' => $users->count(),
            'activeUsers' => $users->where('status', 'active')->count(),
            'pendingUsers' => $users->where('status', 'pending')->count(),
            'requireApproval' => $requireApproval,
        ]);
    }

    public function store(Request $request, ProvisionNewUserAccount $provisioner): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:user,admin'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'status' => 'active',
            'must_change_password' => true,
        ]);

        $provisioner->handle($user);

        return back()->with('toast', "Akun {$user->username} berhasil dibuat.");
    }

    public function approve(User $user): RedirectResponse
    {
        $user->update(['status' => 'active']);
        return back()->with('toast', "Akun {$user->username} disetujui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['admin' => 'Tidak dapat menonaktifkan akun sendiri.']);
        }

        $newStatus = $user->status === 'active' ? 'suspended' : 'active';
        $user->update(['status' => $newStatus]);

        if ($newStatus === 'suspended') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $label = $newStatus === 'active' ? 'aktif' : 'nonaktif';
        return back()->with('toast', "Status {$user->username} diubah menjadi {$label}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $user->update([
            'password' => Hash::make($data['new_password']),
            'must_change_password' => true,
        ]);

        // Force logout all active sessions of this user
        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('toast', "Password {$user->username} direset. Sesi aktif user telah dihapus.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['admin' => 'Tidak dapat menghapus akun sendiri.']);
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return back()->with('toast', 'Akun user dihapus.');
    }

    public function toggleApprovalSetting(): RedirectResponse
    {
        $current = AppSetting::getBool('require_admin_approval', true);
        AppSetting::setVal('require_admin_approval', $current ? 'false' : 'true');

        return back()->with('toast', 'Pengaturan persetujuan registrasi diperbarui.');
    }
}
