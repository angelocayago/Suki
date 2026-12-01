{{-- Product thumbnail with a neutral placeholder when no image (or a broken one) is available. --}}
@props(['path' => null, 'name' => 'Item', 'size' => 'h-20 w-20'])
@php $url = \App\Support\BuyerPurchases::image($path); @endphp
<div {{ $attributes->class(['relative shrink-0 overflow-hidden rounded-xl bg-[#EEF4F0] ring-1 ring-inset ring-[#DCE5E0]', $size]) }}>
    <span class="absolute inset-0 grid place-items-center text-[#7A9488]" role="img" aria-label="Image unavailable for {{ $name }}" @if($url) hidden @endif>
        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
    </span>
    @if($url)
        <img src="{{ $url }}" alt="{{ $name }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover" onerror="this.hidden=true;this.previousElementSibling.hidden=false;">
    @endif
</div>
