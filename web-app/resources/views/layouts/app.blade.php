<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Cakeku">
    <meta name="theme-color" content="#FAFAFA" id="meta-theme-color">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>{{ $title ?? 'Cakeku: Catat Keuangan Aku.' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function() {
            const pref = localStorage.getItem('cakeku_theme') || 'system';
            const isDark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (isDark) {
                document.documentElement.classList.add('dark');
                document.getElementById('meta-theme-color')?.setAttribute('content', '#09090B');
            }
        })();
    </script>
</head>
<body class="bg-[#FAFAFA] dark:bg-[#09090B] text-[#09090B] dark:text-[#FAFAFA] antialiased min-h-dvh">
    <div x-data="{
        offline: !navigator.onLine,
        installPrompt: null,
        toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('cakeku_theme', isDark ? 'dark' : 'light');
            document.getElementById('meta-theme-color')?.setAttribute('content', isDark ? '#09090B' : '#FAFAFA');
        },
        async installPwa() {
            if (!this.installPrompt) return;
            this.installPrompt.prompt();
            await this.installPrompt.userChoice;
            this.installPrompt = null;
        }
    }"
    @online.window="offline = false"
    @offline.window="offline = true"
    @beforeinstallprompt.window.prevent="installPrompt = $event"
    class="max-w-[430px] mx-auto min-h-dvh sm:border-x sm:border-zinc-200/80 dark:sm:border-zinc-800/90 bg-[#FAFAFA] dark:bg-[#09090B] relative pb-28 pt-[env(safe-area-inset-top)]">

        <!-- Offline Pill -->
        <div x-show="offline" x-cloak class="sticky top-2 z-50 flex justify-center px-4">
            <span class="px-3 py-1 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 text-xs font-medium border border-amber-200 dark:border-amber-800">
                Sedang Offline
            </span>
        </div>

        <!-- Install PWA Banner -->
        <div x-show="installPrompt" x-cloak class="px-4 pt-2">
            <div class="flex items-center justify-between p-3 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800">
                <div class="text-xs">
                    <p class="font-semibold text-zinc-900 dark:text-zinc-100">Pasang Cakeku di Layar Utama</p>
                    <p class="text-zinc-600 dark:text-zinc-400">Buka lebih cepat dari layar utama HP</p>
                </div>
                <x-button @click="installPwa()" variant="primary" class="min-h-[36px] px-3 py-1.5 text-xs">Pasang</x-button>
            </div>
        </div>

        <!-- Flash Toast -->
        @if(session('toast'))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 3500)" x-show="show" x-transition class="fixed top-4 inset-x-0 z-50 flex justify-center px-4 pointer-events-none">
                <div class="max-w-[390px] w-full px-4 py-3 rounded-2xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 text-xs font-medium shadow-sm flex items-center justify-between pointer-events-auto">
                    <span>{{ session('toast') }}</span>
                    <button type="button" @click="show = false" class="ml-3 text-zinc-300 dark:text-zinc-600 hover:underline">Tutup</button>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="px-4 pt-3">
                <div role="alert" class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                    @foreach($errors->all() as $err)
                        <p>{{ $err }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        <main>
            {{ $slot }}
        </main>

        @auth
            @if(auth()->user()->isActive() && !auth()->user()->must_change_password)
                <x-bottom-nav />
                <x-voice-sheet />
            @endif
        @endauth
    </div>
</body>
</html>
