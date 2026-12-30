<nav aria-label="Navigasi Utama" class="fixed bottom-0 inset-x-0 z-40 max-w-[430px] mx-auto bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md border-t border-zinc-200/80 dark:border-zinc-800/90 pb-[env(safe-area-inset-bottom)]">
    <div class="grid grid-cols-5 items-center h-16 px-1">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center min-h-[44px] gap-1 text-[11px] font-medium transition-colors {{ request()->routeIs('dashboard') ? 'text-zinc-950 dark:text-zinc-50 font-semibold' : 'text-zinc-600 dark:text-zinc-400' }}">
            <x-icon name="home" class="w-5 h-5" />
            <span>Beranda</span>
        </a>

        <a href="{{ route('transactions.index') }}" class="flex flex-col items-center justify-center min-h-[44px] gap-1 text-[11px] font-medium transition-colors {{ request()->routeIs('transactions.*') ? 'text-zinc-950 dark:text-zinc-50 font-semibold' : 'text-zinc-600 dark:text-zinc-400' }}">
            <x-icon name="receipt-text" class="w-5 h-5" />
            <span>Riwayat</span>
        </a>

        <div class="flex items-center justify-center">
            <button type="button" @click="$dispatch('open-voice-sheet')" aria-label="Catat dengan Suara" class="w-14 h-14 -mt-5 rounded-2xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 ring-4 ring-[#FAFAFA] dark:ring-zinc-950 flex items-center justify-center shadow-sm active:scale-95 transition-transform duration-150">
                <x-icon name="mic" class="w-6 h-6" />
            </button>
        </div>

        <a href="{{ route('analytics.index') }}" class="flex flex-col items-center justify-center min-h-[44px] gap-1 text-[11px] font-medium transition-colors {{ request()->routeIs('analytics.*') ? 'text-zinc-950 dark:text-zinc-50 font-semibold' : 'text-zinc-600 dark:text-zinc-400' }}">
            <x-icon name="bar-chart-3" class="w-5 h-5" />
            <span>Analitik</span>
        </a>

        <a href="{{ route('debts.index') }}" class="flex flex-col items-center justify-center min-h-[44px] gap-1 text-[11px] font-medium transition-colors {{ request()->routeIs('debts.*') ? 'text-zinc-950 dark:text-zinc-50 font-semibold' : 'text-zinc-600 dark:text-zinc-400' }}">
            <x-icon name="shield-check" class="w-5 h-5" />
            <span>Hutang</span>
        </a>
    </div>
</nav>
