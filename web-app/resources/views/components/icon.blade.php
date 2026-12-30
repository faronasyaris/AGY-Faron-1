@props(['name', 'class' => 'w-5 h-5'])
<i data-lucide="{{ $name }}" aria-hidden="true" {{ $attributes->merge(['class' => $class]) }} stroke-width="1.75"></i>
