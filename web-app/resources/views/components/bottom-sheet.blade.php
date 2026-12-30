@props(['show', 'title' => '', 'subtitle' => null, 'onClose' => ''])
<div
    x-show="{{ $show }}"
    x-cloak
    @keydown.escape.window="if ({{ $show }}) { {{ $onClose }} }"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
    class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 backdrop-blur-xs"
>
    <div
        @click.away="{{ $onClose }}"
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-8 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-8 opacity-0"
        class="w-full max-w-[430px] max-h-[88dvh] overflow-y-auto bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-[calc(1.75rem+env(safe-area-inset-bottom))] border-t border-zinc-200 dark:border-zinc-800 space-y-4 shadow-lg"
    >
        <div class="w-10 h-1 bg-zinc-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-base font-semibold text-zinc-950 dark:text-zinc-50">{{ $title }}</h3>
                @if($subtitle)
                    <p class="text-xs text-zinc-600 dark:text-zinc-400 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button type="button" @click="{{ $onClose }}" aria-label="Tutup dialog" class="min-h-[44px] min-w-[44px] -mr-2 -mt-2 flex items-center justify-center rounded-xl text-zinc-500 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800">
                <x-icon name="x" class="w-5 h-5" aria-hidden="true" />
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
