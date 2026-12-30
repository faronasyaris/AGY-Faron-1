@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'subtitle' => ''])
<div class="flex flex-col items-center justify-center text-center py-10 px-6 border border-dashed border-zinc-200 dark:border-zinc-800 rounded-2xl bg-white/50 dark:bg-zinc-900/50">
    <div class="w-11 h-11 rounded-xl bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-500 dark:text-zinc-400 mb-3">
        <x-icon :name="$icon" class="w-5 h-5" />
    </div>
    <p class="text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $title }}</p>
    @if($subtitle)
        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1 max-w-[240px]">{{ $subtitle }}</p>
    @endif
</div>
