{{-- Empty state: icon, title, short message, optional action slot. --}}
@props(['icon' => 'inbox', 'title', 'message' => null, 'lucide' => true])
<div {{ $attributes->class(['flex flex-col items-center rounded-2xl border border-dashed border-[#C9D8D0] bg-white px-6 py-12 text-center']) }}>
    @if($lucide)
        <span class="suki-tint grid h-14 w-14 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="{{ $icon }}" class="h-7 w-7"></i></span>
    @endif
    <p class="mt-4 text-base font-semibold text-[#173F35]">{{ $title }}</p>
    @if($message)<p class="mt-1 max-w-md text-sm text-[#52635B]">{{ $message }}</p>@endif
    @if(trim((string) $slot) !== '')<div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
