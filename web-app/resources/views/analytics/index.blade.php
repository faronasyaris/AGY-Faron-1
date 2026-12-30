<x-app-layout title="Analitik & Target · Cakeku">
    <div x-data="{ showGoalModal: false, activeGoalId: null, showContribModal: false }" class="px-4 pt-4 space-y-5">
        <header class="flex items-center justify-between">
            <h1 class="text-lg font-bold tracking-[-0.02em]">Analitik & Target</h1>
            <a href="{{ route('analytics.export') }}" class="min-h-[44px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-medium flex items-center gap-1.5 text-zinc-900 dark:text-zinc-100">
                <x-icon name="download" class="w-4 h-4" />
                <span>Unduh CSV</span>
            </a>
        </header>

        <!-- Sub-tabs -->
        <div class="grid grid-cols-3 gap-1 p-1 rounded-2xl bg-zinc-100 dark:bg-zinc-900 border border-zinc-200/70 dark:border-zinc-800">
            @foreach(['analytics' => 'Analitik', 'budgets' => 'Anggaran', 'goals' => 'Tabungan'] as $k => $lbl)
                <a href="{{ route('analytics.index', ['tab' => $k, 'month' => $month]) }}" class="min-h-[40px] flex items-center justify-center rounded-xl text-xs font-medium {{ $tab === $k ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 font-semibold shadow-2xs' : 'text-zinc-600 dark:text-zinc-400' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        @if($tab === 'analytics')
            @if($periodSummary)
                @php
                    $topExpenseDay = collect($periodSummary['daily_series'] ?? [])->sortByDesc('expense')->first();
                @endphp
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90">
                        <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Rasio Tabungan</p>
                        <p class="text-xl font-bold tabular-nums mt-1 text-emerald-700 dark:text-emerald-400">{{ $periodSummary['savings_rate_percent'] }}%</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90">
                        <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Rata-rata Harian</p>
                        <p class="text-xl font-bold tabular-nums mt-1">{{ rupiah($periodSummary['daily_average_expense']) }}</p>
                    </div>
                </div>

                @if($topExpenseDay && ($topExpenseDay['expense'] ?? 0) > 0)
                    <div class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Pengeluaran Tertinggi</p>
                            <p class="text-sm font-semibold mt-0.5">{{ \Carbon\Carbon::parse($topExpenseDay['date'])->translatedFormat('d M Y') }}</p>
                        </div>
                        <span class="text-sm font-bold tabular-nums text-rose-600 dark:text-rose-400">
                            -{{ rupiah($topExpenseDay['expense']) }}
                        </span>
                    </div>
                @endif

                <section class="space-y-2.5">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-600 dark:text-zinc-400">Rincian per Kategori</h2>
                    <div class="bg-white dark:bg-zinc-900 rounded-2xl border border-zinc-200/80 dark:border-zinc-800/90 divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse($periodSummary['category_breakdown'] as $cb)
                            @php $cat = $categories[$cb['category_id']] ?? null; @endphp
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $cat?->name ?? 'Tanpa Kategori' }} <span class="text-xs text-zinc-600 dark:text-zinc-400">({{ $cb['percentage'] }}%)</span></span>
                                    <span class="font-semibold tabular-nums">{{ rupiah($cb['total']) }}</span>
                                </div>
                                <x-progress-bar :percent="$cb['percentage']" :color="($cb['type'] ?? 'expense') === 'income' ? 'emerald' : 'rose'" />
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-zinc-600 dark:text-zinc-400">Belum ada data kategori bulan ini.</div>
                        @endforelse
                    </div>
                </section>
            @else
                <x-empty-state icon="bar-chart-3" title="Ringkasan Belum Tersedia" subtitle="Layanan hitung sedang dimuat. Muat ulang halaman beberapa saat lagi." />
            @endif

        @elseif($tab === 'budgets')
            <form method="POST" action="{{ route('budgets.store') }}" class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-3">
                @csrf
                <input type="hidden" name="month" value="{{ $month }}">
                <h2 class="text-sm font-semibold">Atur Batas Anggaran ({{ $month }})</h2>
                <div>
                    <label for="budget-cat" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1">Kategori Pengeluaran</label>
                    <select id="budget-cat" name="category_id" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        @foreach($categories->where('type', 'expense') as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-money-input name="limit_amount" label="Batas Anggaran Bulanan" placeholder="500.000" :quick-chips="true" />
                <x-button type="submit" class="w-full">Simpan Anggaran</x-button>
            </form>

            <div class="space-y-2.5">
                @foreach($periodSummary['budget_usage'] ?? [] as $bu)
                    @php $cat = $categories[$bu['category_id']] ?? null; @endphp
                    <div class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-2">
                        <div class="flex justify-between text-xs font-medium">
                            <span>{{ $cat?->name ?? 'Kategori' }}</span>
                            <span class="tabular-nums font-semibold {{ $bu['is_over_budget'] ? 'text-rose-600 dark:text-rose-400' : '' }}">{{ $bu['usage_percent'] }}%</span>
                        </div>
                        <x-progress-bar :percent="$bu['usage_percent']" :color="$bu['is_over_budget'] ? 'rose' : 'emerald'" />
                        <p class="text-[11px] text-zinc-600 dark:text-zinc-400 tabular-nums">
                            Terpakai {{ rupiah($bu['spent_amount']) }} / {{ rupiah($bu['limit_amount']) }}
                        </p>
                    </div>
                @endforeach
            </div>

        @else
            <div class="flex justify-end">
                <x-button @click="showGoalModal = true" variant="primary">+ Target Baru</x-button>
            </div>

            @forelse($goals as $g)
                @php $st = $goalStats[$g->id] ?? null; $pct = $st['progress_percent'] ?? ($g->target_amount > 0 ? round(($g->current_amount / $g->target_amount) * 100, 1) : 0); @endphp
                <div class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold truncate">{{ $g->name }}</h3>
                            <p class="text-[11px] text-zinc-600 dark:text-zinc-400 tabular-nums">Terkumpul {{ rupiah($g->current_amount) }} / {{ rupiah($g->target_amount) }}</p>
                        </div>
                        <span class="text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-400 shrink-0">{{ $pct }}%</span>
                    </div>
                    <x-progress-bar :percent="$pct" color="emerald" />
                    @if($st && isset($st['recommended_daily']) && $st['remaining_amount'] > 0)
                        <p class="text-[11px] text-zinc-600 dark:text-zinc-400 tabular-nums">
                            Saran setoran: {{ rupiah($st['recommended_daily']) }}/hari · {{ rupiah($st['recommended_weekly']) }}/minggu · {{ rupiah($st['recommended_monthly']) }}/bulan
                        </p>
                    @endif
                    <x-button @click="activeGoalId = {{ $g->id }}; showContribModal = true" variant="secondary" class="w-full">Setor / Tarik Dana</x-button>
                </div>
            @empty
                <x-empty-state icon="piggy-bank" title="Belum ada target tabungan" subtitle="Tambahkan target baru untuk mulai memantau tabungan Anda." />
            @endforelse
        @endif

        <!-- New Goal Modal -->
        <x-bottom-sheet show="showGoalModal" title="Buat Target Tabungan" onClose="showGoalModal = false">
            <form method="POST" action="{{ route('goals.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="goal-name" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Nama Target</label>
                    <input id="goal-name" type="text" name="name" placeholder="Contoh: Dana Darurat" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <x-money-input name="target_amount" label="Target Nominal" placeholder="1.000.000" :quick-chips="true" />
                <div>
                    <label for="goal-date" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Tanggal Target (opsional)</label>
                    <input id="goal-date" type="date" name="target_date" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div class="flex gap-2">
                    <x-button type="button" @click="showGoalModal = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Simpan Target</x-button>
                </div>
            </form>
        </x-bottom-sheet>

        <!-- Contribute Goal Modal -->
        <x-bottom-sheet show="showContribModal" title="Setor / Tarik Tabungan" onClose="showContribModal = false">
            <form method="POST" :action="'/goals/' + activeGoalId + '/contribute'" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="contrib-type" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jenis Mutasi</label>
                    <select id="contrib-type" name="type" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        <option value="deposit">Setor ke Tabungan</option>
                        <option value="withdraw">Tarik dari Tabungan</option>
                    </select>
                </div>
                <x-money-input name="amount" label="Nominal" placeholder="100.000" :quick-chips="true" />
                <label for="contrib-sync" class="flex items-center gap-2.5 min-h-[44px] text-xs font-medium text-zinc-700 dark:text-zinc-300">
                    <input id="contrib-sync" type="checkbox" name="sync_wallet" value="1" checked class="w-4 h-4">
                    <span>Sinkronkan dengan saldo dompet</span>
                </label>
                <div>
                    <label for="contrib-wallet" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Dompet</label>
                    <select id="contrib-wallet" name="wallet_id" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        @foreach($wallets as $w)
                            <option value="{{ $w->id }}">{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-receipt-picker name="receipt" />
                <div class="flex gap-2">
                    <x-button type="button" @click="showContribModal = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Simpan</x-button>
                </div>
            </form>
        </x-bottom-sheet>
    </div>
</x-app-layout>
