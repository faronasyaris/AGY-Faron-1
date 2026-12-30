@props(['variant' => 'primary', 'type' => 'button'])
@php
$base = 'inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 rounded-xl text-sm font-medium active:scale-[0.97] transition-all duration-150 disabled:opacity-50';
$styles = match($variant) {
    'secondary' => 'bg-zinc-100 text-zinc-900 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700',
    'ghost' => 'bg-transparent text-zinc-600 hover:bg-zinc-100 dark:text-zinc-400 dark:hover:bg-zinc-800',
    'danger' => 'bg-rose-600 text-white hover:bg-rose-700 dark:bg-rose-500',
    default => 'bg-zinc-900 text-white hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-950 dark:hover:bg-zinc-200',
};
@endphp
<button type="{{ $type }}" {{ $attributes->merge(['class' => "$base $styles"]) }}>
    {{ $slot }}
</button>
