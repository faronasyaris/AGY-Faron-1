<x-app-layout title="Brankas Hutang · Cakeku">
    <div x-data="{ showNew: false, showPay: false, showChangeVaultPw: false, activeDebtId: null, filterTab: 'all' }" class="px-4 pt-4 space-y-4">
        <header class="flex items-center justify-between gap-2">
            <div>
                <h1 class="text-lg font-bold tracking-[-0.02em]">Brankas Hutang</h1>
                <p class="text-[11px] text-emerald-700 dark:text-emerald-400">Brankas terbuka · terkunci otomatis dalam 5 menit</p>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="showChangeVaultPw = true" aria-label="Ubah Password Brankas" class="min-h-[40px] min-w-[40px] flex items-center justify-center rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                    <x-icon name="key-round" class="w-4 h-4" />
                </button>
                <form method="POST" action="{{ route('debts.lock-now') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" class="min-h-[40px] px-3 py-1.5 text-xs">Kunci</x-button>
                </form>
                <x-button @click="showNew = true" class="min-h-[40px] px-3 py-1.5 text-xs">+ Catat</x-button>
            </div>
        </header>

        @if($summary)
            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90">
                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Total Hutang</p>
                    <p class="text-base font-bold tabular-nums text-rose-600 dark:text-rose-400 mt-0.5">{{ rupiah($summary['total_active_payable']) }}</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90">
                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400">Total Piutang</p>
                    <p class="text-base font-bold tabular-nums text-emerald-700 dark:text-emerald-400 mt-0.5">{{ rupiah($summary['total_active_receivable']) }}</p>
                </div>
            </div>
        @endif

        <!-- Interactive Filter Tabs -->
        <div class="grid grid-cols-4 gap-1 p-1 rounded-2xl bg-zinc-100 dark:bg-zinc-900 border border-zinc-200/70 dark:border-zinc-800">
            @foreach(['all' => 'Semua', 'payable' => 'Hutang', 'receivable' => 'Piutang', 'paid' => 'Lunas'] as $fk => $fl)
                <button type="button" @click="filterTab = '{{ $fk }}'" class="min-h-[38px] rounded-xl text-xs font-medium transition-all" :class="filterTab === '{{ $fk }}' ? 'bg-white dark:bg-zinc-800 text-zinc-950 dark:text-zinc-50 font-semibold shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">{{ $fl }}</button>
            @endforeach
        </div>

        @forelse($debts as $d)
            @php
                $st = $debtStats[$d->id] ?? null;
                $pct = $st['progress_percent'] ?? ($d->total_amount > 0 ? round(($d->paid_amount / $d->total_amount) * 100, 1) : 0);
                $dueStatus = $st['due_status'] ?? 'on_track';
                $dueLabel = match($dueStatus) {
                    'overdue' => 'Jatuh Tempo Terlewat',
                    'due_soon' => 'Segera Jatuh Tempo',
                    'paid' => 'Lunas',
                    default => 'Terjadwal',
                };
            @endphp
            <div x-show="filterTab === 'all' || (filterTab === 'paid' && '{{ $d->status }}' === 'paid') || (filterTab === '{{ $d->type }}' && '{{ $d->status }}' !== 'paid')" class="p-4 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800/90 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[10px] font-semibold uppercase px-2 py-0.5 rounded-md {{ $d->type === 'payable' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' }}">
                                {{ $d->type === 'payable' ? 'Hutang' : 'Piutang' }}
                            </span>
                            <span class="text-[10px] font-medium px-2 py-0.5 rounded-md {{ $dueStatus === 'overdue' ? 'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300' : ($dueStatus === 'due_soon' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300') }}">
                                {{ $dueLabel }}
                            </span>
                        </div>
                        <h3 class="text-sm font-semibold mt-1 truncate">{{ $d->counterparty_name }}</h3>
                    </div>
                    <span class="text-sm font-bold tabular-nums shrink-0">{{ $pct }}%</span>
                </div>
                <x-progress-bar :percent="$pct" :color="$d->type === 'payable' ? 'rose' : 'emerald'" />
                <div class="flex justify-between text-[11px] text-zinc-600 dark:text-zinc-400 tabular-nums">
                    <span>Dibayar {{ rupiah($d->paid_amount) }} / {{ rupiah($d->total_amount) }}</span>
                    @if($d->total_installments)
                        <span>Periode {{ $d->paid_installments }}/{{ $d->total_installments }}</span>
                    @endif
                </div>
                @if($st && !empty($st['estimated_per_installment']) && $d->status !== 'paid')
                    <p class="text-[11px] text-zinc-600 dark:text-zinc-400 tabular-nums">
                        Estimasi sisa cicilan: {{ rupiah($st['estimated_per_installment']) }}/periode
                    </p>
                @endif
                @if($d->payments->count() > 0)
                    <details class="text-xs pt-1">
                        <summary class="text-zinc-600 dark:text-zinc-400 font-medium py-1">Riwayat Cicilan ({{ $d->payments->count() }})</summary>
                        <div class="mt-1.5 space-y-1 pl-2 border-l-2 border-zinc-200 dark:border-zinc-800">
                            @foreach($d->payments as $p)
                                <div class="flex items-center justify-between text-[11px] text-zinc-600 dark:text-zinc-400 tabular-nums">
                                    <span>{{ $p->paid_at->setTimezone('Asia/Jakarta')->format('d M Y') }}</span>
                                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ rupiah($p->amount) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
                @if($d->status !== 'paid')
                    <x-button @click="activeDebtId = {{ $d->id }}; showPay = true" variant="secondary" class="w-full">Catat Cicilan</x-button>
                @endif
            </div>
        @empty
            <x-empty-state icon="shield-check" title="Brankas Bersih" subtitle="Belum ada catatan hutang atau piutang." />
        @endforelse

        <!-- New Debt Modal -->
        <x-bottom-sheet show="showNew" title="Catat Hutang / Piutang" onClose="showNew = false">
            <form method="POST" action="{{ route('debts.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="debt-type" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jenis Catatan</label>
                    <select id="debt-type" name="type" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        <option value="payable">Hutang (Saya Berhutang)</option>
                        <option value="receivable">Piutang (Orang Berhutang ke Saya)</option>
                    </select>
                </div>
                <div>
                    <label for="debt-party" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Nama Pihak</label>
                    <input id="debt-party" type="text" name="counterparty_name" placeholder="Nama orang atau lembaga" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <x-money-input name="total_amount" label="Total Nominal" placeholder="500.000" :quick-chips="true" />
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="debt-period" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jadwal Cicilan</label>
                        <select id="debt-period" name="installment_period" class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-sm">
                            <option value="once">Sekali Bayar</option>
                            <option value="weekly">Mingguan</option>
                            <option value="monthly">Bulanan</option>
                        </select>
                    </div>
                    <div>
                        <label for="debt-inst" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jumlah Cicilan</label>
                        <input id="debt-inst" type="number" name="total_installments" min="1" value="1" class="w-full min-h-[48px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base tabular-nums">
                    </div>
                </div>
                <div>
                    <label for="debt-due" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Jatuh Tempo (opsional)</label>
                    <input id="debt-due" type="date" name="due_date" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div class="flex gap-2">
                    <x-button type="button" @click="showNew = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Simpan</x-button>
                </div>
            </form>
        </x-bottom-sheet>

        <!-- Pay Debt Modal -->
        <x-bottom-sheet show="showPay" title="Catat Cicilan" onClose="showPay = false">
            <form method="POST" :action="'/debts/' + activeDebtId + '/pay'" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-money-input name="amount" label="Nominal Cicilan" placeholder="100.000" :quick-chips="true" />
                <label for="pay-sync" class="flex items-center gap-2.5 min-h-[44px] text-xs font-medium text-zinc-700 dark:text-zinc-300">
                    <input id="pay-sync" type="checkbox" name="sync_wallet" value="1" checked class="w-4 h-4">
                    <span>Catat ke saldo dompet (tampil sebagai Mutasi Brankas)</span>
                </label>
                <div>
                    <label for="pay-wallet" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">Dompet</label>
                    <select id="pay-wallet" name="wallet_id" class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                        @foreach($wallets as $w)
                            <option value="{{ $w->id }}">{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-receipt-picker name="receipt" />
                <div class="flex gap-2">
                    <x-button type="button" @click="showPay = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Simpan Cicilan</x-button>
                </div>
            </form>
        </x-bottom-sheet>

        <!-- Change Vault Password Modal -->
        <x-bottom-sheet show="showChangeVaultPw" title="Ubah Password Brankas" onClose="showChangeVaultPw = false">
            <form method="POST" action="{{ route('debts.reset-password') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="cv-login-pw" class="block text-xs font-medium mb-1">Password Login Akun</label>
                    <input id="cv-login-pw" type="password" name="login_password" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="cv-new-pw" class="block text-xs font-medium mb-1">Password Brankas Baru</label>
                    <input id="cv-new-pw" type="password" name="new_vault_password" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div>
                    <label for="cv-new-pw-c" class="block text-xs font-medium mb-1">Konfirmasi Password Baru</label>
                    <input id="cv-new-pw-c" type="password" name="new_vault_password_confirmation" required class="w-full min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base">
                </div>
                <div class="flex gap-2">
                    <x-button type="button" @click="showChangeVaultPw = false" variant="secondary" class="flex-1">Batal</x-button>
                    <x-button type="submit" class="flex-1">Simpan Password</x-button>
                </div>
            </form>
        </x-bottom-sheet>
    </div>
</x-app-layout>
