<x-app-layout title="Riwayat · Cakeku">
    <div x-data="{ lightboxUrl: null }" @keydown.escape.window="lightboxUrl = null" class="px-4 pt-4 space-y-4">
        <header class="flex items-center justify-between">
            <h1 class="text-lg font-bold tracking-[-0.02em]">Riwayat Transaksi</h1>
            <a href="{{ route('analytics.export') }}" class="min-h-[44px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-medium flex items-center gap-1.5 text-zinc-900 dark:text-zinc-100">
                <x-icon name="download" class="w-4 h-4" />
                <span>Unduh CSV</span>
            </a>
        </header>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('transactions.index') }}" class="space-y-2.5">
            <div class="flex gap-2">
                <label for="search-q" class="sr-only">Cari catatan transaksi</label>
                <input id="search-q" type="text" name="q" value="{{ request('q') }}" placeholder="Cari catatan transaksi..." class="flex-1 min-w-0 min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-base">
                <x-button type="submit" variant="secondary">Cari</x-button>
            </div>
            <div class="flex flex-wrap gap-2">
                <label for="filter-wallet" class="sr-only">Filter Dompet</label>
                <select id="filter-wallet" name="wallet_id" onchange="this.form.submit()" class="min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-medium">
                    <option value="">Semua Dompet</option>
                    @foreach($wallets as $w)
                        <option value="{{ $w->id }}" {{ request('wallet_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                    @endforeach
                </select>
                <label for="filter-type" class="sr-only">Filter Tipe</label>
                <select id="filter-type" name="type" onchange="this.form.submit()" class="min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-medium">
                    <option value="">Semua Tipe</option>
                    <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>Pengeluaran</option>
                    <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>Pemasukan</option>
                    <option value="transfer" {{ request('type') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>
                <label for="filter-receipt" class="min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-medium flex items-center gap-2 shrink-0">
                    <input id="filter-receipt" type="checkbox" name="has_receipt" value="1" onchange="this.form.submit()" {{ request()->boolean('has_receipt') ? 'checked' : '' }} class="w-4 h-4">
                    <span>Ada Struk</span>
                </label>
            </div>
        </form>

        @if($transactions->isEmpty())
            <x-empty-state icon="search" title="Tidak ada transaksi" subtitle="Coba ubah filter atau mulai catat transaksi baru." />
        @else
            @php
                $grouped = $transactions->getCollection()->groupBy(fn ($tx) => $tx->transacted_at->setTimezone('Asia/Jakarta')->format('Y-m-d'));
            @endphp

            <div class="space-y-4">
                @foreach($grouped as $dateKey => $dayTxs)
                    @php
                        $dayIncome = $dayTxs->where('type', 'income')->sum('amount');
                        $dayExpense = $dayTxs->where('type', 'expense')->sum('amount');
                        $dayNet = $dayIncome - $dayExpense;
                    @endphp
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between px-1 text-xs">
                            <span class="font-semibold text-zinc-700 dark:text-zinc-300">
                                {{ \Carbon\Carbon::parse($dateKey, 'Asia/Jakarta')->translatedFormat('D, d M Y') }}
                            </span>
                            <span class="tabular-nums font-semibold {{ $dayNet >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ rupiah($dayNet, true) }}
                            </span>
                        </div>
                        <div class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 overflow-hidden">
                            @foreach($dayTxs as $tx)
                                @php
                                    $isMaskedDebt = $tx->input_source === 'debt_sync' && !$vaultUnlocked;
                                    $title = $isMaskedDebt ? 'Mutasi Brankas' : ($tx->note ?: ($tx->category?->name ?? ucfirst($tx->type)));
                                    $signedAmt = $tx->type === 'income' ? rupiah($tx->amount, true) : ($tx->type === 'expense' ? '-' . rupiah($tx->amount) : rupiah($tx->amount));
                                @endphp
                                <div class="flex items-center justify-between p-3.5 gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-zinc-950 dark:text-zinc-50 truncate">{{ $title }}</p>
                                        <p class="text-[11px] text-zinc-600 dark:text-zinc-400">
                                            {{ $tx->wallet?->name }} · {{ $tx->transacted_at->setTimezone('Asia/Jakarta')->format('H:i') }} WIB
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($tx->receipt_path && !$isMaskedDebt)
                                            <button type="button" @click="lightboxUrl = '{{ route('receipts.show', ['type' => 'transaction', 'id' => $tx->id]) }}'" aria-label="Lihat foto struk" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                                                <x-icon name="image" class="w-4 h-4" />
                                            </button>
                                        @endif
                                        <span class="text-sm font-semibold tabular-nums {{ $tx->type === 'income' ? 'text-emerald-700 dark:text-emerald-400' : ($tx->type === 'transfer' ? 'text-sky-700 dark:text-sky-400' : 'text-zinc-950 dark:text-zinc-50') }}">
                                            {{ $signedAmt }}
                                        </span>
                                        @if(!$isMaskedDebt)
                                            <form method="POST" action="{{ route('transactions.destroy', $tx) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" aria-label="Hapus transaksi" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-zinc-500 hover:text-rose-600 dark:text-zinc-400 dark:hover:text-rose-400">
                                                    <x-icon name="trash-2" class="w-4 h-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if($transactions->hasMorePages())
                <div class="pt-2">
                    <a href="{{ $transactions->nextPageUrl() }}" class="w-full min-h-[48px] rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 flex items-center justify-center text-xs font-semibold text-zinc-900 dark:text-zinc-100">
                        Muat Lebih Banyak
                    </a>
                </div>
            @endif
        @endif

        <!-- Receipt Lightbox Modal -->
        <div x-show="lightboxUrl" x-cloak x-transition.opacity @click="lightboxUrl = null" role="dialog" aria-modal="true" aria-label="Foto Struk" class="fixed inset-0 z-50 bg-black/85 flex flex-col items-center justify-center p-4 gap-3">
            <img :src="lightboxUrl" alt="Foto Struk Transaksi" class="max-h-[80dvh] max-w-full rounded-2xl object-contain">
            <button type="button" @click="lightboxUrl = null" class="min-h-[44px] px-5 rounded-xl bg-white text-zinc-950 text-xs font-semibold">Tutup</button>
        </div>
    </div>
</x-app-layout>
