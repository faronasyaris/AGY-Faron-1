<x-app-layout title="Ganti Password · Cakeku">
    <div class="min-h-dvh flex flex-col justify-center px-6 py-10">
        <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 space-y-4">
            <h1 class="text-lg font-bold text-zinc-950 dark:text-zinc-50">Ganti Password</h1>
            <p class="text-xs text-zinc-600 dark:text-zinc-400">
                Buat password pribadi baru untuk keamanan akun Anda.
            </p>
            <form method="POST" action="{{ route('account.change-password.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="new-pass" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Password Baru</label>
                    <input id="new-pass" type="password" name="password" required autocomplete="new-password" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="new-pass-confirm" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Konfirmasi Password Baru</label>
                    <input id="new-pass-confirm" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <x-button type="submit" class="w-full">Simpan Password Baru</x-button>
            </form>
        </div>
    </div>
</x-app-layout>
