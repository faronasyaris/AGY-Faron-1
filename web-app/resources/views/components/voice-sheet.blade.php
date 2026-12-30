@php
    $voiceWallets = auth()->user()->wallets()->get(['id', 'name']);
    $voiceCategories = auth()->user()->categories()->get(['id', 'name', 'type']);
@endphp
<div x-data="{
    open: false,
    listening: false,
    transcript: '',
    parsed: null,
    editAmountDisplay: '',
    error: null,
    loading: false,
    undoToast: null,
    undoTimer: null,
    speechSupported: ('SpeechRecognition' in window || 'webkitSpeechRecognition' in window),
    recognition: null,
    openSheet() {
        this.open = true;
        this.parsed = null;
        this.error = null;
        this.transcript = '';
        this.editAmountDisplay = '';
        this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
    },
    closeSheet() {
        if (this.listening && this.recognition) {
            try { this.recognition.stop(); } catch (e) {}
        }
        this.listening = false;
        this.open = false;
    },
    startListening() {
        if (!this.speechSupported) return;
        this.error = null;
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        this.recognition = new SR();
        this.recognition.lang = 'id-ID';
        this.recognition.interimResults = false;
        this.recognition.maxAlternatives = 1;
        this.listening = true;
        this.recognition.onresult = (e) => {
            const res = e.results[0][0];
            this.transcript = res.transcript;
            this.listening = false;
            this.parseTranscript(res.confidence || null);
        };
        this.recognition.onerror = () => {
            this.listening = false;
            this.error = 'Suara belum terdengar jelas. Coba rekam ulang atau ketik langsung di bawah.';
        };
        this.recognition.onend = () => { this.listening = false; };
        this.recognition.start();
    },
    onEditAmountInput(e) {
        const digits = e.target.value.replace(/\D/g, '');
        const num = digits ? parseInt(digits, 10) : 0;
        if (this.parsed) this.parsed.amount = num > 0 ? num : null;
        this.editAmountDisplay = num > 0 ? num.toLocaleString('id-ID') : '';
        e.target.value = this.editAmountDisplay;
    },
    async parseTranscript(speechConf = null) {
        if (!this.transcript.trim()) return;
        this.loading = true;
        this.error = null;
        try {
            const resp = await fetch('{{ route('voice.parse') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ transcript: this.transcript, speech_confidence: speechConf })
            });
            const data = await resp.json();
            if (!data.ok) {
                this.error = data.error || 'Catatan suara belum bisa dibaca.';
            } else {
                this.parsed = data.parsed;
                this.editAmountDisplay = this.parsed.amount ? Number(this.parsed.amount).toLocaleString('id-ID') : '';
                if (data.voice_auto_save && this.parsed.auto_commit_eligible) {
                    await this.commitParsed(true);
                }
            }
        } catch (e) {
            this.error = 'Koneksi terputus. Periksa jaringan Anda lalu coba lagi.';
        } finally {
            this.loading = false;
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        }
    },
    async commitParsed(isAuto = false) {
        if (!this.parsed || !this.parsed.amount) return;
        this.loading = true;
        const form = new FormData();
        form.append('type', this.parsed.type);
        form.append('amount', this.parsed.amount);
        if (this.parsed.wallet_id) form.append('wallet_id', this.parsed.wallet_id);
        if (this.parsed.category_id) form.append('category_id', this.parsed.category_id);
        form.append('note', this.parsed.note || this.transcript);
        form.append('raw_voice_transcript', this.transcript);
        form.append('client_request_id', crypto.randomUUID());

        const fileInput = this.$el.querySelector('input[name=voice_receipt]');
        if (fileInput && fileInput.files && fileInput.files[0]) {
            form.append('receipt', fileInput.files[0]);
        }

        const resp = await fetch('{{ route('voice.commit') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            body: form
        });
        const data = await resp.json();
        this.loading = false;
        if (data.ok) {
            this.open = false;
            if (isAuto && data.transaction?.id) {
                this.undoToast = { id: data.transaction.id, amount: this.parsed.amount };
                clearTimeout(this.undoTimer);
                this.undoTimer = setTimeout(() => { window.location.reload(); }, 6000);
            } else {
                window.location.reload();
            }
        } else {
            this.error = 'Gagal menyimpan transaksi.';
        }
    },
    async undoAutoSave() {
        if (!this.undoToast) return;
        clearTimeout(this.undoTimer);
        await fetch('/transactions/' + this.undoToast.id, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        });
        this.undoToast = null;
        window.location.reload();
    }
}" @open-voice-sheet.window="openSheet()" @keydown.escape.window="if (open) closeSheet()">
    <!-- 6-second Undo Toast -->
    <div x-show="undoToast" x-cloak x-transition class="fixed top-4 inset-x-0 z-50 flex justify-center px-4">
        <div class="max-w-[390px] w-full px-4 py-3 rounded-2xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 text-xs font-medium flex items-center justify-between shadow-sm">
            <span>Tercatat: <span class="tabular-nums font-semibold" x-text="window.formatRupiah(undoToast?.amount || 0)"></span></span>
            <button type="button" @click="undoAutoSave()" class="font-bold text-amber-400 dark:text-amber-700 ml-3 min-h-[36px] px-2">Urungkan</button>
        </div>
    </div>

    <div x-show="open" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="Catat lewat Suara" class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 backdrop-blur-xs">
        <div @click.away="closeSheet()" class="w-full max-w-[430px] max-h-[88dvh] overflow-y-auto bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-[calc(1.75rem+env(safe-area-inset-bottom))] border-t border-zinc-200 dark:border-zinc-800 space-y-4">
            <div class="w-10 h-1 bg-zinc-300 dark:bg-zinc-700 rounded-full mx-auto"></div>

            <div class="flex items-start justify-between">
                <div>
                    <h3 class="text-base font-semibold text-zinc-950 dark:text-zinc-50">Catat lewat Suara</h3>
                    <p class="text-xs text-zinc-600 dark:text-zinc-400 mt-0.5">Ucapkan atau ketik transaksi, misalnya: beli kopi 25 ribu pakai QRIS</p>
                </div>
                <button type="button" @click="closeSheet()" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 -mt-2 flex items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800">
                    <x-icon name="x" class="w-5 h-5" />
                </button>
            </div>

            <!-- Quick Example Prompts -->
            <div class="flex gap-1.5 overflow-x-auto no-scrollbar" x-show="!parsed">
                @foreach(['beli kopi 25 ribu pakai qris', 'makan siang 35rb tunai', 'terima gaji 5 juta bca'] as $sample)
                    <button type="button" @click="transcript = '{{ $sample }}'; parseTranscript(null)" class="shrink-0 min-h-[34px] px-2.5 rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-[11px] text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                        "{{ $sample }}"
                    </button>
                @endforeach
            </div>

            <div class="space-y-2">
                <label for="voice-transcript-input" class="sr-only">Kalimat transaksi</label>
                <div class="flex items-center gap-2">
                    <button type="button" @click="startListening()" :disabled="!speechSupported || listening" class="min-h-[48px] px-4 rounded-xl bg-zinc-900 dark:bg-zinc-100 text-white dark:text-zinc-950 text-sm font-medium flex items-center gap-2 active:scale-[0.97] shrink-0">
                        <x-icon name="mic" class="w-4 h-4" />
                        <span x-text="listening ? 'Mendengarkan...' : 'Rekam'"></span>
                    </button>
                    <input id="voice-transcript-input" type="text" x-model="transcript" @keydown.enter.prevent="parseTranscript(null)" placeholder="Atau ketik langsung di sini..." class="flex-1 min-w-0 min-h-[48px] px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base text-zinc-900 dark:text-zinc-100">
                </div>
                <div x-show="listening" class="flex items-center gap-1.5 px-1 text-xs text-emerald-700 dark:text-emerald-400">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 dark:bg-emerald-400 animate-pulse"></span>
                    <span>Mendengarkan suara Anda...</span>
                </div>
            </div>

            <div class="flex justify-end" x-show="transcript.length > 0 && !parsed">
                <x-button @click="parseTranscript(null)" variant="secondary" ::disabled="loading">
                    <span x-text="loading ? 'Membaca...' : 'Baca Kalimat'"></span>
                </x-button>
            </div>

            <template x-if="error">
                <div role="alert" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-900 text-xs text-rose-700 dark:text-rose-300" x-text="error"></div>
            </template>

            <template x-if="parsed">
                <div class="p-4 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 space-y-3">
                    <!-- Editable Type Switch -->
                    <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-zinc-200/70 dark:bg-zinc-900">
                        <button type="button" @click="parsed.type = 'expense'" class="min-h-[38px] rounded-lg text-xs font-semibold transition-all" :class="parsed.type === 'expense' ? 'bg-white dark:bg-zinc-800 text-rose-600 dark:text-rose-400 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Pengeluaran</button>
                        <button type="button" @click="parsed.type = 'income'" class="min-h-[38px] rounded-lg text-xs font-semibold transition-all" :class="parsed.type === 'income' ? 'bg-white dark:bg-zinc-800 text-emerald-700 dark:text-emerald-400 shadow-2xs' : 'text-zinc-600 dark:text-zinc-400'">Pemasukan</button>
                    </div>

                    <!-- Editable Indonesian Nominal Input -->
                    <div>
                        <label class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Nominal</label>
                        <div class="relative flex items-center">
                            <span class="absolute left-3.5 text-sm font-semibold text-zinc-500 dark:text-zinc-400 pointer-events-none">Rp.</span>
                            <input type="text" inputmode="numeric" :value="editAmountDisplay" @input="onEditAmountInput($event)" placeholder="0" class="w-full min-h-[48px] pl-11 pr-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-base font-bold tabular-nums text-zinc-950 dark:text-zinc-50">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Dompet</label>
                            <select x-model="parsed.wallet_id" class="w-full min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-sm">
                                @foreach($voiceWallets as $vw)
                                    <option value="{{ $vw->id }}">{{ $vw->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Kategori</label>
                            <select x-model="parsed.category_id" class="w-full min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-sm">
                                <option value="">Tanpa Kategori</option>
                                @foreach($voiceCategories as $vc)
                                    <option value="{{ $vc->id }}">{{ $vc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Catatan</label>
                        <input type="text" x-model="parsed.note" class="w-full min-h-[44px] px-3 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-base">
                    </div>

                    <x-receipt-picker name="voice_receipt" />

                    <template x-if="parsed.warnings && parsed.warnings.length > 0">
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-300 space-y-1">
                            <template x-for="w in parsed.warnings" :key="w">
                                <p x-text="w"></p>
                            </template>
                        </div>
                    </template>

                    <div class="flex items-center gap-2 pt-1">
                        <x-button @click="parsed = null; startListening()" variant="secondary" class="flex-1">Rekam Ulang</x-button>
                        <x-button @click="commitParsed(false)" ::disabled="!parsed.amount || loading" class="flex-1">Simpan</x-button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
