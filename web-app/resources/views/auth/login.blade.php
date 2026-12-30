<x-app-layout title="Masuk · Cakeku">
    <div class="min-h-dvh flex flex-col justify-center px-6 py-10">
        <div class="mb-8 flex flex-col items-center text-center">
            <img src="/icons/icon.svg" alt="Logo Cakeku" width="56" height="56" fetchpriority="high" class="w-14 h-14 rounded-2xl mb-4">
            <h1 class="text-2xl font-bold tracking-[-0.02em] text-zinc-950 dark:text-zinc-50">Cakeku</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400 mt-1">Catat Keuangan Aku.</p>
        </div>

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4 bg-white dark:bg-zinc-900 p-5 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90">
            @csrf
            <div>
                <label for="login-username" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Username</label>
                <input id="login-username" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base text-zinc-900 dark:text-zinc-100">
            </div>

            <div>
                <label for="login-password" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Password</label>
                <input id="login-password" type="password" name="password" required autocomplete="current-password" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base text-zinc-900 dark:text-zinc-100">
            </div>

            <label for="login-remember" class="flex items-center gap-2.5 min-h-[44px] text-xs text-zinc-700 dark:text-zinc-300">
                <input id="login-remember" type="checkbox" name="remember" class="w-4 h-4 rounded border-zinc-300 dark:border-zinc-700">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <x-button type="submit" class="w-full">Masuk ke Akun</x-button>
        </form>

        <p class="text-center text-xs text-zinc-600 dark:text-zinc-400 mt-6">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-zinc-950 dark:text-zinc-50 underline underline-offset-4">Daftar Sekarang</a>
        </p>
    </div>
</x-app-layout>
