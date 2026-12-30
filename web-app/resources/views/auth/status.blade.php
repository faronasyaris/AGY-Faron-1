<x-app-layout title="Status Akun · Cakeku">
    <div class="min-h-dvh flex flex-col justify-center px-6 py-10 text-center">
        <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 space-y-4">
            <div class="w-12 h-12 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-700 dark:text-amber-400 flex items-center justify-center mx-auto">
                <x-icon name="clock" class="w-6 h-6" />
            </div>
            <h1 class="text-lg font-bold text-zinc-950 dark:text-zinc-50">
                {{ $user->status === 'pending' ? 'Menunggu Persetujuan Admin' : 'Akun Dinonaktifkan' }}
            </h1>
            <p class="text-xs text-zinc-600 dark:text-zinc-400">
                {{ $user->status === 'pending'
                    ? 'Akun Anda sedang menunggu aktivasi oleh administrator.'
                    : 'Akun Anda saat ini sedang ditangguhkan. Hubungi administrator.' }}
            </p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="secondary" class="w-full">Keluar</x-button>
            </form>
        </div>
    </div>
</x-app-layout>
