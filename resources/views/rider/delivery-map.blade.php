@extends('layouts.rider')
@section('title', 'Delivery map')
@section('page-heading', 'Delivery map')

@section('content')
@php
    $dest = $payload['destination'];
    $addressText = trim(implode(', ', array_filter([$order?->street_address, $order?->barangay, $order?->municipality, $order?->province])));
    $navTarget = $dest ? $dest['lat'].','.$dest['lng'] : $addressText;
@endphp
@include('partials.delivery-map-assets')

<div class="mx-auto max-w-5xl space-y-4">
    <a href="{{ route('rider.deliveries') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#155244] hover:underline">
        <i data-lucide="arrow-left" class="h-4 w-4" aria-hidden="true"></i> My deliveries
    </a>

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-[#5B7268]">Tracking {{ $shipment->tracking_code }}</p>
            <h1 class="text-2xl font-bold text-[#12261E]">{{ $order?->recipient_name ? "Deliver to ".$order->recipient_name : "Delivery map" }}</h1>
        </div>
        <span id="rider-map-status" class="suki-map-status" data-tone="idle" role="status" aria-live="polite">Loading location…</span>
    </header>

    <div id="rider-map" class="suki-map h-[55vh] min-h-[20rem] shadow-sm ring-1 ring-[#DCE8E2]" aria-label="Map showing your position, the route and the customer’s location">
        <p>Loading map…</p>
    </div>
    <p id="rider-map-meta" class="text-sm text-[#44564D]" aria-live="polite"></p>

    @if($canShare)
        <section id="rider-share" class="suki-share" data-state="idle" aria-label="Live location sharing">
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-[#12261E]">Share live location with the customer</p>
                <p id="rider-share-text" class="text-sm text-[#5B7268]">Your position is shared only while this page is open and the delivery is active.</p>
            </div>
            <button type="button" id="rider-share-start" class="suki-btn suki-btn-primary"><i data-lucide="navigation" class="h-4 w-4" aria-hidden="true"></i> Start sharing</button>
            <button type="button" id="rider-share-stop" class="suki-btn suki-btn-outline" hidden><i data-lucide="pause" class="h-4 w-4" aria-hidden="true"></i> Stop</button>
        </section>
    @endif

    <section class="grid gap-4 md:grid-cols-2">
        <article class="rounded-2xl border border-[#DCE8E2] bg-white p-5">
            <h2 class="flex items-center gap-2 font-semibold text-[#12261E]"><i data-lucide="map-pin" class="h-4 w-4 text-[#C2410C]" aria-hidden="true"></i> Drop-off</h2>
            <p class="mt-2 font-medium">{{ $order?->recipient_name ?? 'Recipient unavailable' }}</p>
            <p class="text-sm text-[#44564D]">{{ $addressText ?: 'Address unavailable' }}</p>
            @if(!$dest)<p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">The customer has not pinned this address on a map. Navigation uses the written address.</p>@endif
            <div class="mt-4 flex flex-wrap gap-2">
                @if($order?->recipient_phone)
                    <a href="tel:{{ $order->recipient_phone }}" class="suki-btn suki-btn-outline"><i data-lucide="phone" class="h-4 w-4" aria-hidden="true"></i> Call</a>
                @endif
                @if($navTarget)
                    <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ urlencode($navTarget) }}&amp;travelmode=driving" target="_blank" rel="noopener" class="suki-btn suki-btn-primary">
                        <i data-lucide="route" class="h-4 w-4" aria-hidden="true"></i> Navigate
                    </a>
                @endif
            </div>
        </article>
        <article class="rounded-2xl border border-[#DCE8E2] bg-white p-5">
            <h2 class="flex items-center gap-2 font-semibold text-[#12261E]"><i data-lucide="store" class="h-4 w-4 text-[#1D4ED8]" aria-hidden="true"></i> Pickup</h2>
            <p class="mt-2 font-medium">{{ $shipment->sellerOrder?->seller?->name ?? 'Seller unavailable' }}</p>
            <p class="text-sm text-[#44564D]">Order {{ $order?->order_number }} · {{ str_replace('_', ' ', ucfirst(strtolower($payload['status'] ?? ''))) }}</p>
            @if($order?->payment_method === 'cod')
                <p class="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#FEF6E4] px-3 py-2 text-sm font-semibold text-[#8A5A12]">
                    <i data-lucide="banknote" class="h-4 w-4" aria-hidden="true"></i> Collect ₱{{ number_format(((int) ($shipment->cod_amount_minor ?? 0)) / 100, 2) }} cash on delivery
                </p>
            @endif
        </article>
    </section>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const dataUrl = @json(route('rider.shipments.map-data', $shipment));
    const map = new SukiDeliveryMap(document.getElementById('rider-map'), {
        viewer: 'rider',
        statusElement: document.getElementById('rider-map-status'),
        metaElement: document.getElementById('rider-map-meta'),
    });
    map.update(@json($payload));

    let timer = null, failures = 0;
    const poll = async () => {
        clearTimeout(timer);
        if (document.hidden) return;
        try {
            const response = await fetch(dataUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (response.status === 401 || response.status === 403 || response.status === 404 || response.status === 419) return; // stop polling
            if (!response.ok) throw new Error();
            map.update(await response.json());
            failures = 0;
        } catch (_) { failures++; }
        timer = setTimeout(poll, Math.min(60000, 10000 * (2 ** Math.min(failures, 2))));
    };
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); else clearTimeout(timer); });
    timer = setTimeout(poll, 10000);

    @if($canShare)
    const box = document.getElementById('rider-share'), text = document.getElementById('rider-share-text');
    const startBtn = document.getElementById('rider-share-start'), stopBtn = document.getElementById('rider-share-stop');
    const share = new SukiRiderShare(@json(route('rider.shipments.location.store', $shipment)), (state, message) => {
        box.dataset.state = state;
        text.textContent = message;
        if (state === 'sharing') setTimeout(poll, 500);
        if (['denied', 'closed', 'unsupported'].includes(state)) { startBtn.hidden = false; stopBtn.hidden = true; }
    });
    startBtn.addEventListener('click', () => { share.start(); startBtn.hidden = true; stopBtn.hidden = false; });
    stopBtn.addEventListener('click', () => {
        share.stop(); startBtn.hidden = false; stopBtn.hidden = true;
        box.dataset.state = 'idle'; text.textContent = 'Sharing paused. The customer sees your last reported position.';
    });
    window.addEventListener('pagehide', () => share.stop());
    @endif
})();
</script>
@endpush
