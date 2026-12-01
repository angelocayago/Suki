@extends('layouts.app')

@section('content')
@if($returnRefundRequest->isSellerReview())
    @include('partials.seller-review-return')
@elseif($returnRefundRequest->isAdminReview())
    @include('partials.admin-review-return')
@else
@php($rr = $returnRefundRequest)
<div class="min-h-screen bg-[#F6F9F7] pb-10 pt-8 sm:pt-10"><div class="mx-auto max-w-6xl scroll-mt-32 space-y-6 px-4">
    <a href="{{ route('buyer.return-refunds.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F6F5B] transition hover:text-[#173F35]">← Returns / Refunds</a>
    <x-ui.page-hero eyebrow="Historical return / refund request" icon="archive" :title="'Return / Refund RR-'.$rr->id">
        <x-slot:badges>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold {{ $rr->status === 'ADMIN_APPROVED' ? 'text-[#1F6F5B]' : 'text-gray-700' }} shadow-sm">
                <i data-lucide="{{ $rr->status === 'ADMIN_APPROVED' ? 'circle-check' : ($rr->status === 'ADMIN_REJECTED' ? 'circle-x' : 'clock') }}" aria-hidden="true" class="h-4 w-4"></i>{{ $rr->status === 'ADMIN_APPROVED' ? 'Approved — Refund Due' : str_replace('_', ' ', $rr->status) }}
            </span>
        </x-slot:badges>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-3.5 w-3.5" />Submitted {{ \App\Support\ManilaTime::format($rr->created_at) ?? 'date unavailable' }} PHT</span>
        </x-slot:meta>
    </x-ui.page-hero>
    <x-ui.return-progress :request="$rr" historical />
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Item & order" icon="package">
                <div class="flex flex-col gap-5 sm:flex-row">
                    <x-ui.item-thumb :path="$rr->item?->image" :name="$rr->item?->product_name ?? 'Item'" size="h-24 w-24" />
                    <dl class="grid flex-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <x-ui.field label="Item / order" :value="($rr->item?->product_name ?? 'Item').' · #'.($rr->order?->reference ?? $rr->order?->order_number ?? $rr->order_id)" wide />
                        <x-ui.field label="Quantity" :value="$rr->quantity" />
                        <x-ui.field label="Your reason" :value="$rr->buyer_reason" />
                    </dl>
                </div>
            </x-ui.card>
            <x-ui.card title="Your details" icon="message-square-text">
                <p class="whitespace-pre-wrap rounded-xl border border-[#E7EDE9] bg-[#F6F9F7] p-4 text-sm leading-6 text-[#33443D]">{{ $rr->buyer_description }}</p>
            </x-ui.card>
            <x-ui.card title="Decisions" icon="scale" tone="neutral">
                <dl class="grid gap-4">
                    <x-ui.field label="Seller recommendation / note" :value="$rr->seller_recommendation ? $rr->seller_recommendation.' — '.$rr->seller_note : 'Awaiting seller response.'" />
                    <x-ui.field label="Admin reason" :value="$rr->admin_reason ?? 'No decision recorded.'" />
                </dl>
            </x-ui.card>
            <x-ui.card title="Evidence" icon="images">
                <ul class="space-y-2">
                    @forelse($evidence as $file)
                        <li><a class="inline-flex items-center gap-2 text-sm font-semibold text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ route('return-refunds.evidence.show', [$rr, $file]) }}"><x-ui.icon name="file-down" />View private evidence{{ $file->description ? ': '.$file->description : '' }}</a></li>
                    @empty
                        <li class="flex items-center gap-2 text-sm text-gray-500"><x-ui.icon name="image-off" />No evidence attached.</li>
                    @endforelse
                </ul>
            </x-ui.card>
        </div>
        <aside class="space-y-6 lg:sticky lg:top-24" aria-label="Refund summary">
            <x-ui.card title="Refund summary" icon="wallet" padding="p-5">
                <dl>
                    <div class="suki-tint rounded-2xl bg-gradient-to-br from-[#E8F5EF] to-[#F6F9F7] p-5 ring-1 ring-inset ring-[#1F6F5B]/15">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-[#52635B]">{{ $rr->status==='ADMIN_APPROVED'?'Refund Due':'Requested Refund' }}</dt>
                        <dd class="mt-2 text-2xl font-bold text-[#173F35]">{{ $rr->status==='ADMIN_APPROVED' && $rr->refund_minor!==null ? '₱'.number_format($rr->refund_minor/100,2) : ($refundQuote===null?'Requires financial review':'₱'.number_format($refundQuote/100,2)) }}<span class="mt-1 block text-xs font-medium text-[#52635B]">@if($rr->status==='ADMIN_REJECTED') — Rejected; no refund obligation @elseif($rr->status!=='ADMIN_APPROVED') — Awaiting Decision @endif</span></dd>
                    </div>
                </dl>
            </x-ui.card>
        </aside>
    </div>
</div></div>
@include('partials.return-journey')
@endif
@endsection
