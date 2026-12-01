{{--
    KPI card: icon in a tinted circle, label, large value, optional helper text (slot or `helper`).
    Generic (Seller dashboards and Buyer pages). Tones: brand, warning, danger, neutral.
--}}
@props(['label', 'value', 'icon' => 'chart-no-axes-column', 'tone' => 'brand', 'helper' => null])
@php
    $tints = [
        'brand' => 'bg-[#E8F5EF] text-[#1F6F5B]',
        'warning' => 'bg-[#FEF6E4] text-[#8A5A12]',
        'danger' => 'bg-[#FEECEB] text-[#B42318]',
        'neutral' => 'bg-slate-100 text-slate-600',
    ];
@endphp
<article {{ $attributes->class(['flex min-w-0 items-start gap-4 rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm transition hover:shadow-md']) }}>
    <span class="suki-tint grid h-11 w-11 shrink-0 place-items-center rounded-full {{ $tints[$tone] ?? $tints['brand'] }}" aria-hidden="true"><i data-lucide="{{ $icon }}" class="h-5 w-5"></i></span>
    <div class="min-w-0">
        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#6B7C74]">{{ $label }}</p>
        <p class="mt-1 break-words text-2xl font-bold tracking-tight text-[#173F35]">{{ $value }}</p>
        @if(trim((string) $slot) !== '')<div class="mt-1 text-xs leading-5 text-[#52635B]">{{ $slot }}</div>@elseif($helper)<p class="mt-1 text-xs leading-5 text-[#52635B]">{{ $helper }}</p>@endif
    </div>
</article>
