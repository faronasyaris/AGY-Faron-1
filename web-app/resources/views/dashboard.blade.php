<x-app-layout title="Beranda · Cakeku">
    @php
        $prevDate = match($period) {
            'daily' => $refDate->copy()->subDay()->toDateString(),
            'weekly' => $refDate->copy()->subWeek()->toDateString(),
            default => $refDate->copy()->subMonthNoOverflow()->toDateString(),
        };
        $nextDate = match($period) {
            'daily' => $refDate->copy()->addDay()->toDateString(),
            'weekly' => $refDate->copy()->addWeek()->toDateString(),
            default => $refDate->copy()->addMonthNoOverflow()->toDateString(),
        };
        $periodLabel = match($period) {
            'daily' => $refDate->translatedFormat('d M Y'),
            'weekly' => $refDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->format('d M') . ' - ' . $refDate->copy()->endOfWeek(\Carbon\Carbon::SUNDAY)->format('d M Y'),
            default => $refDate->translatedFormat('F Y'),
        };
        $series = $summary['daily_series'] ?? [];
        $maxSeriesVal = max(1, collect($series)->max(fn($p) => max($p['income'], $p['expense'])) ?? 1);
    @endphp
    <div x-data="{
        showManual: false,
        manualType: 'expense',
        manualWalletId: {{ $wallets->first()?->id ?? 'null' }},
        manualCategoryId: null,
        showTransfer: false,
        showNewWallet: false,
        newWalletType: 'ewallet',
        showSettings: false,
        editWallet: null,
        detailTx: null,
        activeSeriesPt: null,
        hideBalance: localStorage.getItem('cakeku_hide_balance') === '1',
        toggleHideBalance() {
            this.hideBalance = !this.hideBalance;
            localStorage.setItem('cakeku_hide_balance', this.hideBalance ? '1' : '0');
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        }
    }" class="px-4 pt-4 space-y-5">
        <!-- Header -->
        <header class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <img src="/icons/icon.svg" alt="Logo Cakeku" width="32" height="32" fetchpriority="high" class="w-8 h-8 rounded-xl">
                <div>
                    <h1 class="text-base font-bold tracking-[-0.02em] leading-none">Cakeku</h1>
                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400 mt-0.5">{{ auth()->user()->name }}</p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.users.index') }}" aria-label="Panel Admin" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                        <x-icon name="users" class="w-5 h-5" />
                    </a>
                @endif
                <button type="button" @click="toggleTheme()" aria-label="Ganti Tema Terang atau Gelap" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                    <x-icon name="sun-moon" class="w-5 h-5" />
                </button>
                <button type="button" @click="showSettings = true" aria-label="Pengaturan Akun" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                    <x-icon name="settings-2" class="w-5 h-5" />
                </button>
                <button type="button" @click="showManual = true" aria-label="Catat Transaksi Manual" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 active:scale-95 transition-transform">
                    <x-icon name="plus" class="w-5 h-5" />
                </button>
            </div>
        </header>

        <!-- Segmented Control + Period Navigator -->
        <div class="space-y-2">
            <div class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-zinc-100 dark:bg-zinc-900 border border-zinc-200/70 dark:border-zinc-800">
                @foreach(['daily' => 'Harian', 'weekly' => 'Mingguan', 'monthly' => 'Bulanan'] as $key => $label)
                    <a href="{{ route('dashboard', ['period' => $key, 'date' => $refDate->toDateString()]) }}" class="min-h-[40px] flex items-center justify-center rounded-xl text-xs font-medium transition-all {{ $period === $key ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 font-semibold shadow-2xs' : 'text-zinc-600 dark:text-zinc-400' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="flex items-center justify-between px-1">
                <a href="{{ route('dashboard', ['period' => $period, 'date' => $prevDate]) }}" aria-label="Periode Sebelumnya" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                    <x-icon name="chevron-left" class="w-4 h-4" />
                </a>
                <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-300 tabular-nums">{{ $periodLabel }}</span>
                <a href="{{ route('dashboard', ['period' => $period, 'date' => $nextDate]) }}" aria-label="Periode Berikutnya" class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-xl text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                    <x-icon name="chevron-right" class="w-4 h-4" />
                </a>
            </div>
        </div>

        <!-- Hero Balance Card -->
        <section class="p-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs text-zinc-600 dark:text-zinc-400">Total Saldo Dompet</p>
                    <p class="text-3xl font-bold tracking-[-0.02em] tabular-nums mt-1 text-zinc-950 dark:text-zinc-50" x-text="hideBalance ? 'Rp.••••••' : '{{ rupiah($totalWalletBalance) }}'"></p>
                </div>
                <button type="button" @click="toggleHideBalance()" :aria-label="hideBalance ? 'Tampilkan Saldo' : 'Sembunyikan Saldo'" class="min-h-[44px] min-w-[44px] -mr-2 -mt-1 flex items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800">
                    <span x-show="!hideBalance"><x-icon name="eye" class="w-4 h-4" /></span>
                    <span x-show="hideBalance" x-cloak><x-icon name="eye-off" class="w-4 h-4" /></span>
                </button>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <div>
                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Pemasukan</p>
                    <p class="text-sm font-semibold tabular-nums text-emerald-700 dark:text-emerald-400 mt-0.5" x-text="hideBalance ? '+Rp.••••' : '{{ rupiah($summary['total_income'] ?? 0, true) }}'"></p>
                </div>
                <div>
                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Pengeluaran</p>
                    <p class="text-sm font-semibold tabular-nums text-rose-600 dark:text-rose-400 mt-0.5" x-text="hideBalance ? '-Rp.••••' : '-{{ rupiah($summary['total_expense'] ?? 0) }}'"></p>
                </div>
            </div>

            @if(count($series) > 1)
                <div class="pt-2 space-y-2">
                    <div class="flex items-center justify-between text-[11px] text-zinc-600 dark:text-zinc-400 min-h-[18px]">
                        <span>Pergerakan harian</span>
                        <span x-show="activeSeriesPt" x-cloak class="tabular-nums font-medium text-zinc-900 dark:text-zinc-100" x-text="activeSeriesPt ? (activeSeriesPt.date + ' · +' + window.formatRupiah(activeSeriesPt.income) + ' / -' + window.formatRupiah(activeSeriesPt.expense)) : ''"></span>
                    </div>
                    <svg viewBox="0 0 {{ count($series) * 14 }} 44" class="w-full h-11 overflow-visible" preserveAspectRatio="none" role="img" aria-label="Grafik arus kas harian">
                        @foreach($series as $idx => $pt)
                            @php
                                $incH = round(($pt['income'] / $maxSeriesVal) * 36);
                                $expH = round(($pt['expense'] / $maxSeriesVal) * 36);
                                $x = $idx * 14;
                            @endphp
                            <g @click="activeSeriesPt = {{ json_encode($pt) }}" class="cursor-pointer">
                                <rect x="{{ $x }}" y="0" width="12" height="44" fill="transparent" />
                                <rect x="{{ $x }}" y="{{ 40 - max(2, $incH) }}" width="4.5" height="{{ max(2, $incH) }}" rx="1.5" class="fill-emerald-600 dark:fill-emerald-500 transition-opacity hover:opacity-100 opacity-85" />
                                <rect x="{{ $x + 5.5 }}" y="{{ 40 - max(2, $expH) }}" width="4.5" height="{{ max(2, $expH) }}" rx="1.5" class="fill-rose-600 dark:fill-rose-500 transition-opacity hover:opacity-100 opacity-85" />
                            </g>
                        @endforeach
                    </svg>
                </div>
            @endif

            @if(!$rustAvailable)
                <p class="text-[11px] text-amber-700 dark:text-amber-400">Ringkasan lanjutan sedang dimuat, menampilkan total dasar.</p>
            @endif
        </section>

        <!-- Horizontal Wallet Strip -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Dompet Saya</h2>
                <div class="flex items-center gap-1">
                    <button type="button" @click="showNewWallet = true" class="text-xs font-semibold text-zinc-800 dark:text-zinc-200 min-h-[44px] px-2.5 flex items-center gap-1 rounded-xl hover:bg-zinc-100 dark:hover:bg-zinc-800">
                        <x-icon name="plus" class="w-3.5 h-3.5" />
                        <span>Dompet</span>
                    </button>
                    <button type="button" @click="showTransfer = true" class="text-xs font-semibold text-sky-700 dark:text-sky-400 min-h-[44px] px-2.5 flex items-center gap-1 rounded-xl hover:bg-sky-50 dark:hover:bg-sky-950/30">
                        <x-icon name="arrow-left-right" class="w-3.5 h-3.5" />
                        <span>Transfer</span>
                    </button>
                </div>
            </div>
            <div class="flex gap-3 overflow-x-auto no-scrollbar pb-1">
                @foreach($wallets as $w)
                    <button type="button" @click="editWallet = {{ json_encode(['id' => $w->id, 'name' => $w->name, 'type' => $w->type, 'initial' => $w->initial_balance, 'is_default' => (bool) $w->is_default]) }}" class="text-left min-w-[152px] min-h-[78px] p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 shrink-0 active:scale-[0.98] transition-all hover:border-zinc-300 dark:hover:border-zinc-700">
                        <div class="flex items-center justify-between gap-2 text-zinc-600 dark:text-zinc-400 mb-2">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <x-icon :name="$w->icon" class="w-4 h-4 shrink-0" />
                                <span class="text-xs font-medium truncate">{{ $w->name }}</span>
                            </div>
                            @if($w->is_default)
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-md bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 shrink-0">Utama</span>
                            @endif
                        </div>
                        <p class="text-sm font-bold tabular-nums text-zinc-950 dark:text-zinc-50" x-text="hideBalance ? 'Rp.••••' : '{{ rupiah($w->current_balance) }}'"></p>
                    </button>
                @endforeach

                <button type="button" @click="showNewWallet = true" class="min-w-[128px] min-h-[78px] p-3.5 rounded-2xl border border-dashed border-zinc-300 dark:border-zinc-700 bg-white/50 dark:bg-zinc-900/40 shrink-0 flex flex-col items-center justify-center gap-1.5 text-zinc-600 dark:text-zinc-400 hover:border-zinc-400 dark:hover:border-zinc-600 active:scale-[0.98] transition-all">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span class="text-xs font-medium">Tambah Dompet</span>
                </button>
            </div>
        </section>

        <!-- Savings Goals Compact Widget -->
        @if($goals->count() > 0)
            <section class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Target Tabungan</h2>
                    <a href="{{ route('analytics.index', ['tab' => 'goals']) }}" class="text-xs font-medium text-zinc-700 dark:text-zinc-300 min-h-[44px] flex items-center">Lihat Semua</a>
                </div>
                <div class="space-y-2">
                    @foreach($goals as $g)
                        @php $pct = $g->target_amount > 0 ? min(100, round(($g->current_amount / $g->target_amount) * 100, 1)) : 0; @endphp
                        <a href="{{ route('analytics.index', ['tab' => 'goals']) }}" class="block p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $g->name }}</span>
                                <span class="tabular-nums font-semibold text-emerald-700 dark:text-emerald-400">{{ $pct }}%</span>
                            </div>
                            <x-progress-bar :percent="$pct" color="emerald" />
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- Recent Transactions -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Transaksi Terbaru</h2>
                <a href="{{ route('transactions.index') }}" class="text-xs font-medium text-zinc-700 dark:text-zinc-300 min-h-[44px] flex items-center">Semua</a>
            </div>

            @if($recentTransactions->isEmpty())
                <x-empty-state icon="receipt-text" title="Belum ada transaksi" subtitle="Tekan tombol + di atas atau tombol mikrofon di bawah untuk mulai mencatat." />
            @else
                <div class="divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 overflow-hidden">
                    @foreach($recentTransactions as $tx)
                        @php
                            $isMaskedDebt = $tx->input_source === 'debt_sync' && !$vaultUnlocked;
                            $title = $isMaskedDebt ? 'Mutasi Brankas' : ($tx->note ?: ($tx->category?->name ?? ucfirst($tx->type)));
                            $signedAmt = $tx->type === 'income' ? rupiah($tx->amount, true) : ($tx->type === 'expense' ? '-' . rupiah($tx->amount) : rupiah($tx->amount));
                            $txPayload = [
                                'id' => $tx->id,
                                'title' => $title,
                                'type' => $tx->type,
                                'amount_formatted' => $signedAmt,
                                'wallet' => $tx->wallet?->name ?? '-',
                                'category' => $isMaskedDebt ? 'Brankas Terkunci' : ($tx->category?->name ?? 'Tanpa Kategori'),
                                'time' => $tx->transacted_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                                'source' => $tx->input_source,
                                'masked' => $isMaskedDebt,
                                'receipt_url' => (!$isMaskedDebt && $tx->receipt_path) ? route('receipts.show', ['type' => 'transaction', 'id' => $tx->id]) : null,
                            ];
                        @endphp
                        <button type="button" @click="detailTx = {{ json_encode($txPayload) }}" class="w-full text-left flex items-center justify-between p-3.5 gap-3 hover:bg-zinc-50 dark:hover:bg-zinc-800/60 transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center shrink-0 {{ $tx->type === 'income' ? 'text-emerald-700 dark:text-emerald-400' : ($tx->type === 'transfer' ? 'text-sky-700 dark:text-sky-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    <x-icon :name="$tx->type === 'income' ? 'arrow-down-left' : ($tx->type === 'transfer' ? 'arrow-left-right' : 'arrow-up-right')" class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-zinc-950 dark:text-zinc-50 truncate">{{ $title }}</p>
                                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400 truncate">
                                        {{ $tx->wallet?->name }} · {{ $tx->transacted_at->setTimezone('Asia/Jakarta')->format('d M H:i') }}
                                    </p>
                                </div>
                            </div>
                            <span class="text-sm font-semibold tabular-nums shrink-0 {{ $tx->type === 'income' ? 'text-emerald-700 dark:text-emerald-400' : ($tx->type === 'transfer' ? 'text-sky-700 dark:text-sky-400' : 'text-zinc-950 dark:text-zinc-50') }}" x-text="hideBalance ? 'Rp.••••' : '{{ $signedAmt }}'"></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- Manual Transaction Bottom Sheet -->
        <x-bottom-sheet show="showManual" title="Catat Transaksi" subtitle="Catat pemasukan atau pengeluaran baru" onClose="showManual = false">
            <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="client_request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
                <input type="hidden" name="type" :value="manualType">

                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800">
                    <button type="button" @click="manualType = 'expense'; manualCategoryId = null" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="manualType === 'expense' ? 'bg-white dark:bg-zinc-800 text-rose-600 dark:text-rose-400 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Pengeluaran</button>
                    <button type="button" @click="manualType = 'income'; manualCategoryId = null" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="manualType === 'income' ? 'bg-white dark:bg-zinc-800 text-emerald-700 dark:text-emerald-400 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Pemasukan</button>
                </div>

                <x-money-input name="amount" label="Nominal Transaksi" placeholder="10.000" :quick-chips="true" />

                <div>
                    <label for="manual-wallet" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Dompet</label>
                    <select id="manual-wallet" name="wallet_id" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        @foreach($wallets as $w)
                            <option value="{{ $w->id }}">{{ $w->name }} ({{ rupiah($w->current_balance) }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="manual-category" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Kategori</label>
                    <select id="manual-category" name="category_id" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        <option value="">Tanpa Kategori</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="manual-note" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Catatan (opsional)</label>
                    <input id="manual-note" type="text" name="note" placeholder="Contoh: Kopi susu pagi" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>

                <x-receipt-picker name="receipt" />

                <div class="flex gap-2 pt-1">
                    <x-button type="button" @click="showManual = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Simpan Transaksi</x-button>
                </div>
            </form>
        </x-bottom-sheet>

        <!-- Transfer Bottom Sheet -->
        <x-bottom-sheet show="showTransfer" title="Transfer Antar Dompet" subtitle="Pindahkan saldo antar dompet Anda" onClose="showTransfer = false">
            <form method="POST" action="{{ route('wallets.transfer') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="client_request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="tf-from" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Dari Dompet</label>
                        <select id="tf-from" name="wallet_id" required class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-sm">
                            @foreach($wallets as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tf-to" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Ke Dompet</label>
                        <select id="tf-to" name="destination_wallet_id" required class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-sm">
                            @foreach($wallets as $w)
                                <option value="{{ $w->id }}" {{ $loop->index === 1 ? 'selected' : '' }}>{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <x-money-input name="amount" label="Nominal Transfer" placeholder="100.000" :quick-chips="true" />
                <div>
                    <label for="tf-note" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Catatan (opsional)</label>
                    <input id="tf-note" type="text" name="note" placeholder="Contoh: Isi saldo e-wallet" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div class="flex gap-2 pt-1">
                    <x-button type="button" @click="showTransfer = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Transfer Sekarang</x-button>
                </div>
            </form>
        </x-bottom-sheet>

        <!-- Add New Wallet Bottom Sheet -->
        <x-bottom-sheet show="showNewWallet" title="Tambah Dompet Baru" subtitle="Pisahkan saldo tunai, rekening bank, atau dompet digital" onClose="showNewWallet = false">
            <form method="POST" action="{{ route('wallets.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="type" :value="newWalletType">

                <div>
                    <label for="nw-name" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Nama Dompet</label>
                    <input id="nw-name" type="text" name="name" placeholder="Contoh: GoPay, SeaBank, Dompet Saku" required maxlength="60" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>

                <div>
                    <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jenis Dompet</span>
                    <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800">
                        <button type="button" @click="newWalletType = 'cash'" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="newWalletType === 'cash' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Tunai</button>
                        <button type="button" @click="newWalletType = 'bank'" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="newWalletType === 'bank' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Bank</button>
                        <button type="button" @click="newWalletType = 'ewallet'" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="newWalletType === 'ewallet' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">E-Wallet</button>
                    </div>
                </div>

                <x-money-input name="initial_balance" label="Saldo Awal (opsional)" placeholder="0" :allow-zero="true" :required="false" :quick-chips="true" />

                <label for="nw-default" class="flex items-center gap-2.5 min-h-[44px] text-xs font-medium text-zinc-700 dark:text-zinc-300">
                    <input id="nw-default" type="checkbox" name="is_default" value="1" class="w-4 h-4">
                    <span>Jadikan dompet utama</span>
                </label>

                <div class="flex gap-2 pt-1">
                    <x-button type="button" @click="showNewWallet = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Tambah Dompet</x-button>
                </div>
            </form>
        </x-bottom-sheet>

        <!-- Manage Wallet Bottom Sheet -->
        <x-bottom-sheet show="editWallet" title="Kelola Dompet" subtitle="Ubah nama, jenis, saldo awal, atau hapus dompet" onClose="editWallet = null">
            <template x-if="editWallet">
                <div class="space-y-4">
                    <form method="POST" :action="'/wallets/' + editWallet.id" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="type" :value="editWallet.type">

                        <div>
                            <label for="ew-name" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Nama Dompet</label>
                            <input id="ew-name" type="text" name="name" x-model="editWallet.name" required maxlength="60" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jenis Dompet</span>
                            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-zinc-100 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800">
                                <button type="button" @click="editWallet.type = 'cash'" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="editWallet.type === 'cash' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Tunai</button>
                                <button type="button" @click="editWallet.type = 'bank'" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="editWallet.type === 'bank' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Bank</button>
                                <button type="button" @click="editWallet.type = 'ewallet'" class="min-h-[40px] rounded-lg text-xs font-semibold transition-all" :class="editWallet.type === 'ewallet' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">E-Wallet</button>
                            </div>
                        </div>

                        <div x-data="{
                            raw: 0,
                            display: '',
                            syncFromWallet() {
                                const v = Number(this.editWallet?.initial || 0);
                                this.raw = v;
                                this.display = v > 0 ? v.toLocaleString('id-ID') : '';
                            }
                        }" x-effect="if (editWallet) syncFromWallet()">
                            <label for="wallet-init-bal" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Saldo Awal</label>
                            <input type="hidden" name="initial_balance" :value="raw">
                            <div class="relative flex items-center">
                                <span class="absolute left-3.5 text-sm font-semibold text-zinc-500 dark:text-zinc-400 pointer-events-none">Rp.</span>
                                <input id="wallet-init-bal" type="text" inputmode="numeric" :value="display" @input="const d = $event.target.value.replace(/\D/g, ''); raw = d ? parseInt(d, 10) : 0; display = raw > 0 ? raw.toLocaleString('id-ID') : ''; $event.target.value = display;" placeholder="0" class="w-full min-h-[48px] pl-11 pr-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base font-semibold tabular-nums">
                            </div>
                        </div>

                        <label for="ew-default" class="flex items-center gap-2.5 min-h-[44px] text-xs font-medium text-zinc-700 dark:text-zinc-300">
                            <input id="ew-default" type="checkbox" name="is_default" value="1" x-model="editWallet.is_default" class="w-4 h-4">
                            <span>Jadikan dompet utama</span>
                        </label>

                        <div class="flex gap-2">
                            <x-button type="button" @click="editWallet = null" variant="secondary" class="flex-1">Batal</x-button>
                            <x-button type="submit" class="flex-1">Simpan Perubahan</x-button>
                        </div>
                    </form>

                    <form method="POST" :action="'/wallets/' + editWallet.id" onsubmit="return confirm('Hapus dompet ini? Hanya dompet tanpa riwayat transaksi yang bisa dihapus.')" class="pt-2 border-t border-zinc-100 dark:border-zinc-800">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" class="w-full">Hapus Dompet</x-button>
                    </form>
                </div>
            </template>
        </x-bottom-sheet>

        <!-- Transaction Detail Bottom Sheet -->
        <x-bottom-sheet show="detailTx" title="Detail Transaksi" onClose="detailTx = null">
            <template x-if="detailTx">
                <div class="space-y-4">
                    <div class="p-4 rounded-2xl bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 space-y-1">
                        <p class="text-xs text-zinc-600 dark:text-zinc-400" x-text="detailTx.title"></p>
                        <p class="text-2xl font-bold tabular-nums text-zinc-950 dark:text-zinc-50" x-text="detailTx.amount_formatted"></p>
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between py-1.5 border-b border-zinc-100 dark:border-zinc-800">
                            <span class="text-zinc-600 dark:text-zinc-400">Dompet</span>
                            <span class="font-medium text-zinc-950 dark:text-zinc-50" x-text="detailTx.wallet"></span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-zinc-100 dark:border-zinc-800">
                            <span class="text-zinc-600 dark:text-zinc-400">Kategori</span>
                            <span class="font-medium text-zinc-950 dark:text-zinc-50" x-text="detailTx.category"></span>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-zinc-100 dark:border-zinc-800">
                            <span class="text-zinc-600 dark:text-zinc-400">Waktu</span>
                            <span class="font-medium tabular-nums text-zinc-950 dark:text-zinc-50" x-text="detailTx.time"></span>
                        </div>
                    </div>
                    <template x-if="detailTx.receipt_url">
                        <a :href="detailTx.receipt_url" target="_blank" class="w-full min-h-[44px] rounded-xl border border-zinc-200 dark:border-zinc-800 flex items-center justify-center gap-2 text-xs font-medium text-zinc-900 dark:text-zinc-100">
                            <x-icon name="image" class="w-4 h-4" />
                            <span>Buka Foto Struk</span>
                        </a>
                    </template>
                    <template x-if="!detailTx.masked">
                        <form method="POST" :action="'/transactions/' + detailTx.id" onsubmit="return confirm('Hapus transaksi ini?')">
                            @csrf @method('DELETE')
                            <x-button type="submit" variant="danger" class="w-full">Hapus Transaksi</x-button>
                        </form>
                    </template>
                </div>
            </template>
        </x-bottom-sheet>

        <!-- Settings Bottom Sheet -->
        <x-bottom-sheet show="showSettings" title="Pengaturan Akun" onClose="showSettings = false">
            <form method="POST" action="{{ route('account.preferences') }}" class="space-y-3">
                @csrf
                <label for="voice-autosave-chk" class="flex items-center justify-between p-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950">
                    <div class="pr-3">
                        <p class="text-xs font-semibold">Simpan otomatis catatan suara</p>
                        <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Langsung simpan transaksi di bawah Rp.1.000.000 saat kalimat sudah jelas</p>
                    </div>
                    <input type="hidden" name="voice_auto_save" value="0">
                    <input id="voice-autosave-chk" type="checkbox" name="voice_auto_save" value="1" {{ auth()->user()->voice_auto_save ? 'checked' : '' }} class="w-5 h-5 shrink-0">
                </label>
                <x-button type="submit" class="w-full">Simpan Pengaturan</x-button>
            </form>
            <div class="grid grid-cols-2 gap-2 pt-3 border-t border-zinc-100 dark:border-zinc-800">
                <a href="{{ route('account.change-password') }}" class="min-h-[44px] rounded-xl bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-xs font-medium text-zinc-900 dark:text-zinc-100">Ganti Password</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button type="submit" variant="danger" class="w-full">Keluar Akun</x-button>
                </form>
            </div>
        </x-bottom-sheet>
    </div>
</x-app-layout>
