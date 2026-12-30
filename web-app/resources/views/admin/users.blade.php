<x-app-layout title="Panel Admin · Cakeku">
    <div x-data="{ resetUserId: null, resetUserName: '' }" class="px-4 pt-4 space-y-5">
        <header class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold tracking-[-0.02em]">Panel Admin</h1>
                <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Kelola Akun Pengguna</p>
            </div>
            <a href="{{ route('dashboard') }}" class="min-h-[44px] px-3 flex items-center text-xs font-semibold text-zinc-700 dark:text-zinc-300">Kembali</a>
        </header>

        <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-xs text-emerald-800 dark:text-emerald-300">
            Privasi pengguna aktif: Anda hanya dapat mengatur akses akun. Saldo, transaksi, dan brankas milik pengguna lain tetap tertutup.
        </div>

        <div class="grid grid-cols-3 gap-2">
            <div class="p-3 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 text-center">
                <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Total</p>
                <p class="text-lg font-bold tabular-nums">{{ $totalUsers }}</p>
            </div>
            <div class="p-3 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 text-center">
                <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Aktif</p>
                <p class="text-lg font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $activeUsers }}</p>
            </div>
            <div class="p-3 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 text-center">
                <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Menunggu</p>
                <p class="text-lg font-bold tabular-nums text-amber-700 dark:text-amber-400">{{ $pendingUsers }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.settings.approval') }}" class="flex items-center justify-between p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 gap-3">
            @csrf
            <span class="text-xs font-medium">Perlu persetujuan admin untuk pendaftar baru</span>
            <x-button type="submit" variant="secondary" class="min-h-[40px] px-3 py-1 text-xs shrink-0">
                {{ $requireApproval ? 'Aktif' : 'Nonaktif' }}
            </x-button>
        </form>

        <form method="POST" action="{{ route('admin.users.store') }}" class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-3">
            @csrf
            <h2 class="text-sm font-semibold">Buat Akun Pengguna Baru</h2>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="adm-name" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Nama</label>
                    <input id="adm-name" type="text" name="name" placeholder="Nama lengkap" required class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="adm-user" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Username</label>
                    <input id="adm-user" type="text" name="username" placeholder="Username" required class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="adm-pass" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Password Awal</label>
                    <input id="adm-pass" type="password" name="password" placeholder="Min 6 karakter" required class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="adm-role" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Peran</label>
                    <select id="adm-role" name="role" class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        <option value="user">Pengguna</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <x-button type="submit" class="w-full">Buat Akun</x-button>
        </form>

        <div class="space-y-2.5">
            @foreach($users as $u)
                @php
                    $roleText = $u->role === 'admin' ? 'Admin' : 'Pengguna';
                    $statusText = match($u->status) {
                        'active' => 'Aktif',
                        'pending' => 'Menunggu persetujuan',
                        default => 'Nonaktif',
                    };
                @endphp
                <div class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold">{{ $u->name }} <span class="text-xs text-zinc-600 dark:text-zinc-400">({{ $u->username }})</span></p>
                            <p class="text-[11px] text-zinc-600 dark:text-zinc-400">{{ $roleText }} · {{ $statusText }}</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($u->status === 'pending')
                            <form method="POST" action="{{ route('admin.users.approve', $u) }}">
                                @csrf
                                <x-button type="submit" variant="primary" class="min-h-[40px] px-3 py-1 text-xs">Setujui</x-button>
                            </form>
                        @endif
                        @if($u->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" class="min-h-[40px] px-3 py-1 text-xs">
                                    {{ $u->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-button>
                            </form>
                            <x-button type="button" @click="resetUserId = {{ $u->id }}; resetUserName = '{{ addslashes($u->username) }}'" variant="secondary" class="min-h-[40px] px-3 py-1 text-xs">
                                Atur Ulang Password
                            </x-button>
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus akun ini?')">
                                @csrf @method('DELETE')
                                <x-button type="submit" variant="danger" class="min-h-[40px] px-3 py-1 text-xs">Hapus</x-button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Reset Password Bottom Sheet -->
        <x-bottom-sheet show="resetUserId" title="Atur Ulang Password" onClose="resetUserId = null">
            <p class="text-xs text-zinc-600 dark:text-zinc-400">Username: <strong x-text="resetUserName"></strong>. Pengguna akan diminta membuat password baru saat masuk kembali.</p>
            <form method="POST" :action="'/admin/users/' + resetUserId + '/reset-password'" class="space-y-3">
                @csrf
                <div>
                    <label for="adm-reset-pw" class="block text-xs font-medium mb-1">Password Sementara</label>
                    <input id="adm-reset-pw" type="password" name="new_password" placeholder="Min 6 karakter" required minlength="6" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div class="flex gap-2">
                    <x-button type="button" @click="resetUserId = null" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Reset Sekarang</x-button>
                </div>
            </form>
        </x-bottom-sheet>
    </div>
</x-app-layout>
