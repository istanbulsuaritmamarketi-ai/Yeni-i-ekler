@props(['active' => false, 'icon' => ''])

@php
$classes = ($active ?? false)
            ? 'group flex items-center px-3.5 py-2.5 bg-rose-600 text-white font-bold rounded-xl shadow-sm transition duration-150 text-xs'
            : 'group flex items-center px-3.5 py-2.5 text-emerald-100/75 hover:text-white hover:bg-white/10 rounded-xl font-medium transition duration-150 text-xs';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    @if($icon)
        <i class="{{ $icon }} mr-3 w-5 text-center text-sm {{ ($active ?? false) ? 'text-white' : 'text-emerald-300/80 group-hover:text-emerald-200' }}"></i>
    @endif
    <span class="truncate">{{ $slot }}</span>
</a>
