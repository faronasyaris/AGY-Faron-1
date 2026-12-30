@props([
    'name' => 'amount',
    'id' => null,
    'label' => null,
    'value' => 0,
    'placeholder' => '0',
    'required' => true,
    'min' => 0,
    'allowZero' => false,
    'quickChips' => false,
    'xModelRaw' => null,
])
@php
    $inputId = $id ?? ($name . '-' . \Illuminate\Support\Str::random(5));
@endphp
<div x-data="{
    raw: {{ (int) $value }},
    display: '{{ (int) $value > 0 ? number_format((int) $value, 0, ',', '.') : '' }}',
    init() {
        this.$watch('raw', (val) => {
            const num = parseInt(val || 0, 10);
            this.display = num > 0 ? num.toLocaleString('id-ID') : '';
            @if($xModelRaw)
                {{ $xModelRaw }} = num;
            @endif
        });
    },
    onInput(e) {
        const digits = e.target.value.replace(/\D/g, '');
        const num = digits ? parseInt(digits, 10) : 0;
        this.raw = num;
        this.display = num > 0 ? num.toLocaleString('id-ID') : '';
        e.target.value = this.display;
    },
    addAmount(delta) {
        this.raw = (parseInt(this.raw || 0, 10)) + delta;
        this.display = this.raw > 0 ? this.raw.toLocaleString('id-ID') : '';
    },
    resetAmount() {
        this.raw = 0;
        this.display = '';
    }
}" {{ $attributes->only('class') }}>
    @if($label)
        <label for="{{ $inputId }}" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300 mb-1.5">{{ $label }}</label>
    @endif

    <input type="hidden" name="{{ $name }}" :value="{{ $allowZero ? 'raw' : "(raw > 0 ? raw : '')" }}">

    <div class="relative flex items-center">
        <span class="absolute left-3.5 text-sm font-semibold text-zinc-500 dark:text-zinc-400 pointer-events-none select-none">Rp.</span>
        <input
            id="{{ $inputId }}"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            :value="display"
            @input="onInput($event)"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            class="w-full min-h-[48px] pl-11 pr-3.5 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-950 text-base font-semibold tabular-nums text-zinc-950 dark:text-zinc-50 placeholder:text-zinc-400 focus:border-zinc-900 dark:focus:border-zinc-100 transition-colors"
        >
    </div>

    @if($quickChips)
        <div class="flex flex-wrap gap-1.5 mt-2">
            @foreach([10000 => '+10rb', 25000 => '+25rb', 50000 => '+50rb', 100000 => '+100rb'] as $amt => $chipLabel)
                <button type="button" @click="addAmount({{ $amt }})" class="min-h-[34px] px-2.5 rounded-lg border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-medium tabular-nums text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 active:scale-95 transition-transform">
                    {{ $chipLabel }}
                </button>
            @endforeach
            <button type="button" @click="resetAmount()" x-show="raw > 0" class="min-h-[34px] px-2.5 rounded-lg text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40">
                Reset
            </button>
        </div>
    @endif
</div>
