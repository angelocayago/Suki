{{--
    Button or link with consistent sizing. `href` renders an <a>, otherwise a <button>.
    Variants: primary (filled green), dark (deep green), secondary (outlined), danger, ghost.
    Without an explicit `type`, the button keeps the browser default (submit inside a form),
    exactly like the bare <button> elements it replaces.
--}}
@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'iconRight' => null, 'size' => 'md', 'block' => false])
@php
    $variants = [
        'primary' => 'bg-[#1F6F5B] text-white shadow-sm hover:bg-[#155244] hover:shadow-md focus-visible:outline-[#1F6F5B]',
        'dark' => 'bg-[#173F35] text-white shadow-sm hover:bg-[#10302A] hover:shadow-md focus-visible:outline-[#173F35]',
        'secondary' => 'border border-[#1F6F5B]/40 bg-white text-[#1F6F5B] hover:border-[#1F6F5B] hover:bg-[#F2FBF6] focus-visible:outline-[#1F6F5B]',
        'danger' => 'border border-[#B42318]/30 bg-white text-[#B42318] hover:bg-[#FEECEB] focus-visible:outline-[#B42318]',
        'ghost' => 'text-[#1F6F5B] hover:bg-[#E8F5EF] focus-visible:outline-[#1F6F5B]',
    ];
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-150 hover:-translate-y-0.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-60 motion-reduce:transition-none motion-reduce:hover:translate-y-0',
        'min-h-10 px-4 py-2 text-sm' => $size === 'md',
        'min-h-9 px-3 py-1.5 text-xs' => $size === 'sm',
        'min-h-12 px-5 py-3 text-sm' => $size === 'lg',
        'w-full' => $block,
        'w-full sm:w-auto' => ! $block,
        $variants[$variant] ?? $variants['primary'],
    ];
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if($icon)<i data-lucide="{{ $icon }}" aria-hidden="true" class="h-4 w-4 shrink-0"></i>@endif{{ $slot }}@if($iconRight)<i data-lucide="{{ $iconRight }}" aria-hidden="true" class="h-4 w-4 shrink-0"></i>@endif
    </a>
@else
    <button {{ $attributes->class($classes) }}>
        @if($icon)<i data-lucide="{{ $icon }}" aria-hidden="true" class="h-4 w-4 shrink-0"></i>@endif{{ $slot }}@if($iconRight)<i data-lucide="{{ $iconRight }}" aria-hidden="true" class="h-4 w-4 shrink-0"></i>@endif
    </button>
@endif
