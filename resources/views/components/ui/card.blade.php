{{--
    White section card with a header row: icon in a tinted circle, title, optional helper text,
    and an optional `actions` slot on the right. `heading` sets the heading level (h2 default).
    Omit `icon` (or pass lucide=false) on pages that do not load Lucide.
--}}
@props(['title' => null, 'icon' => null, 'helper' => null, 'heading' => 'h2', 'tone' => 'brand', 'lucide' => true, 'padding' => 'p-5 sm:p-6'])
@php
    $tints = [
        'brand' => 'bg-[#E8F5EF] text-[#1F6F5B]',
        'warning' => 'bg-[#FEF6E4] text-[#B7791F]',
        'danger' => 'bg-[#FEECEB] text-[#B42318]',
        'neutral' => 'bg-slate-100 text-slate-600',
    ];
@endphp
<section {{ $attributes->class(['rounded-2xl border border-[#DCE5E0] bg-white shadow-sm', $padding]) }}>
    @if($title)
        <div class="mb-4 flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                @if($icon && $lucide)
                    <span class="suki-tint grid h-10 w-10 shrink-0 place-items-center rounded-full {{ $tints[$tone] ?? $tints['brand'] }}" aria-hidden="true">
                        <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
                    </span>
                @endif
                <div class="min-w-0">
                    <{{ $heading }} class="text-base font-semibold leading-6 text-[#173F35]">{{ $title }}</{{ $heading }}>
                    @if($helper)<p class="mt-0.5 text-xs leading-5 text-[#52635B]">{{ $helper }}</p>@endif
                </div>
            </div>
            @isset($actions)<div class="shrink-0">{{ $actions }}</div>@endisset
        </div>
    @endif
    {{ $slot }}
</section>
