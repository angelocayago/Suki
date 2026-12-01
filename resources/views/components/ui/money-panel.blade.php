{{-- Highlighted money summary: label, large amount, optional note slot. --}}
@props(['label', 'amount', 'icon' => 'banknote', 'tone' => 'brand'])
<div {{ $attributes->class([
    'suki-tint rounded-2xl p-5',
    'bg-gradient-to-br from-[#E8F5EF] to-[#F6F9F7] ring-1 ring-inset ring-[#1F6F5B]/15' => $tone === 'brand',
    'bg-[#FEECEB] ring-1 ring-inset ring-[#B42318]/15' => $tone === 'danger',
    'bg-slate-50 ring-1 ring-inset ring-slate-300/40' => $tone === 'neutral',
]) }}>
    <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-[#52635B]">
        <i data-lucide="{{ $icon }}" aria-hidden="true" class="h-4 w-4 text-[#1F6F5B]"></i>{{ $label }}
    </p>
    <p class="mt-2 break-words text-3xl font-bold tracking-tight text-[#173F35]">{{ $amount }}</p>
    @if(trim((string) $slot) !== '')<div class="mt-3 text-xs leading-5 text-[#52635B]">{{ $slot }}</div>@endif
</div>
