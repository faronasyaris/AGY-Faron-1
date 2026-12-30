@props(['percent' => 0, 'color' => 'emerald'])
@php
$p = max(0, min(100, (float) $percent));
$barColor = match($color) {
    'rose' => 'bg-rose-600 dark:bg-rose-500',
    'amber' => 'bg-amber-500 dark:bg-amber-400',
    'sky' => 'bg-sky-600 dark:bg-sky-400',
    default => 'bg-emerald-600 dark:bg-emerald-500',
};
@endphp
<div class="w-full h-2 bg-zinc-100 dark:bg-zinc-800 rounded-full overflow-hidden">
    <div class="h-full {{ $barColor }} rounded-full transition-all duration-300" style="width: {{ $p }}%"></div>
</div>
