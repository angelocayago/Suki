@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-[#F6F9F7] pb-10 pt-8 sm:pt-10"><div class="mx-auto max-w-5xl scroll-mt-32 space-y-6 px-4">
    <x-ui.page-hero eyebrow="My account" icon="rotate-ccw" title="Returns / Refunds" subtitle="Track your return and refund requests.">
        <x-slot:actions>
            <a href="{{ route('buyer.my-orders') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#173F35] shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto"><x-ui.icon name="shopping-bag" />My Orders</a>
        </x-slot:actions>
    </x-ui.page-hero>

    @if($requests->count())
        <ul class="space-y-4">
            @foreach($requests as $request)
                @php
                    $tone = match ($request->status) { 'ADMIN_APPROVED' => 'success', 'ADMIN_REJECTED' => 'danger', default => $request->isSimplified() || in_array($request->status, \App\Models\ReturnRefundRequest::ACTIVE_STATUSES, true) ? 'warning' : 'neutral' };
                    $amount = $request->refund_minor;
                @endphp
                <li>
                    <article class="flex flex-col gap-4 rounded-2xl border border-[#DCE5E0] bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md sm:flex-row sm:items-center">
                        <x-ui.item-thumb :path="$request->item?->image" :name="$request->item?->product_name ?? 'Item'" />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-[#52635B]">RR-{{ $request->id }}</span>
                                @if(in_array($request->type, ['RETURN','REFUND'], true))
                                    <span class="suki-tint inline-flex items-center gap-1 rounded-full bg-[#E8F5EF] px-2.5 py-0.5 text-[11px] font-semibold text-[#1F6F5B]"><x-ui.icon :name="$request->type === 'REFUND' ? 'hand-coins' : 'package-open'" class="h-3 w-3" />{{ $request->type === 'REFUND' ? 'Refund only' : 'Return & Refund' }}</span>
                                @endif
                                <x-ui.status-badge :tone="$tone" size="sm">{{ $request->statusLabel() }}</x-ui.status-badge>
                            </div>
                            <h2 class="mt-2 truncate text-base font-semibold text-[#173F35]">{{ $request->item?->product_name ?? 'Item' }}</h2>
                            <p class="mt-0.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6B7C74]">
                                <span class="inline-flex items-center gap-1"><x-ui.icon name="store" class="h-3.5 w-3.5" />{{ $request->seller?->name ?? 'Seller' }}</span>
                                <span class="inline-flex items-center gap-1"><x-ui.icon name="layers" class="h-3.5 w-3.5" />Qty {{ $request->quantity }}</span>
                                <span class="inline-flex items-center gap-1"><x-ui.icon name="calendar" class="h-3.5 w-3.5" />{{ \App\Support\ManilaTime::format($request->created_at, 'M j, Y') }}</span>
                            </p>
                            @if($request->status === 'ADMIN_APPROVED')<p class="mt-2 text-xs font-semibold text-[#1F6F5B]">{{ $request->statusLabel() }}: ₱{{ number_format(($request->refund_minor ?? 0) / 100, 2) }}</p>@endif
                        </div>
                        <div class="flex flex-row items-center justify-between gap-3 border-t border-[#EEF2EF] pt-4 sm:flex-col sm:items-end sm:border-0 sm:pt-0">
                            @if($amount !== null)
                                <p class="text-right"><span class="block text-[11px] font-semibold uppercase tracking-wide text-[#6B7C74]">Refund</span><span class="text-lg font-bold text-[#173F35]">₱{{ number_format($amount / 100, 2) }}</span></p>
                            @endif
                            <x-ui.button :href="route('buyer.return-refunds.show', $request)" variant="secondary" size="sm" icon-right="chevron-right" class="sm:w-auto">View details</x-ui.button>
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>
        @if(method_exists($requests, 'links'))<div>{{ $requests->links() }}</div>@endif
    @else
        <x-ui.empty-state icon="package-search" title="No return or refund requests yet." message="If an item arrives damaged, incorrect or incomplete, you can request a return or refund from the order page.">
            <x-ui.button :href="route('buyer.my-orders')" icon="shopping-bag">Go to My Orders</x-ui.button>
        </x-ui.empty-state>
    @endif
</div></div>
@endsection
