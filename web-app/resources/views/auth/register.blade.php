<x-app-layout title="Daftar · Cakeku">
    <div class="min-h-dvh flex flex-col justify-center px-6 py-10">
        <div class="mb-6 flex flex-col items-center text-center">
            <img src="/icons/icon.svg" alt="Logo Cakeku" width="48" height="48" fetchpriority="high" class="w-12 h-12 rounded-2xl mb-3">
            <h1 class="text-xl font-bold tracking-[-0.02em] text-zinc-950 dark:text-zinc-50">Buat Akun Cakeku</h1>
            <p class="text-xs text-zinc-600 dark:text-zinc-400 mt-1">Catat Keuangan Aku.</p>
        </div>

        <form method="POST" action="{{ route('register.post') }}" class="space-y-4 bg-white dark:bg-zinc-900 p-5 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90">
            @csrf
            <div>
                <label for="reg-name" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Nama Lengkap</label>
                <input id="reg-name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
            </div>
            <div>
                <label for="reg-username" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Username</label>
                <input id="reg-username" type="text" name="username" value="{{ old('username') }}" required autocomplete="username" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
            </div>
            <div>
                <label for="reg-password" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Password</label>
                <input id="reg-password" type="password" name="password" required autocomplete="new-password" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
            </div>
            <div>
                <label for="reg-password-confirm" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Konfirmasi Password</label>
                <input id="reg-password-confirm" type="password" name="password_confirmation" required autocomplete="new-password" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
            </div>

            <x-button type="submit" class="w-full">Daftar Akun</x-button>
        </form>

        <p class="text-center text-xs text-zinc-600 dark:text-zinc-400 mt-6">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-zinc-950 dark:text-zinc-50 underline underline-offset-4">Masuk</a>
        </p>
    </div>
</x-app-layout>
