@php
    $rr = $returnRefundRequest;
    $statusTone = match ($rr->status) { 'ADMIN_APPROVED' => 'success', 'ADMIN_REJECTED' => 'danger', default => 'neutral' };
@endphp
<div class="mx-auto max-w-6xl scroll-mt-32 space-y-6 px-4 pb-10 pt-8 sm:pt-10">
    <a class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-[#1F6F5B] transition hover:text-[#173F35] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]" href="{{ route($role.'.return-refunds.index') }}">
        <x-ui.icon name="arrow-left" />Returns / Refunds
    </a>

    <x-ui.page-hero eyebrow="Historical return / refund request" icon="archive" :title="'Return / Refund RR-'.$rr->id">
        <x-slot:badges>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#173F35] shadow-sm">
                <i data-lucide="{{ $statusTone === 'success' ? 'circle-check' : ($statusTone === 'danger' ? 'circle-x' : 'archive') }}" aria-hidden="true" class="h-4 w-4 text-slate-500"></i>{{ $rr->statusLabel() }}
            </span>
        </x-slot:badges>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-3.5 w-3.5" />Submitted {{ \App\Support\ManilaTime::format($rr->created_at) ?? 'date unavailable' }} PHT</span>
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="receipt" class="h-3.5 w-3.5" />Order {{ $rr->order?->order_number ?? $rr->order_id }}</span>
        </x-slot:meta>
    </x-ui.page-hero>

    @if(session('success'))<p role="status" class="suki-tint flex items-center gap-3 rounded-xl border border-[#1F6F5B]/20 bg-[#E8F5EF] px-4 py-3 text-sm font-medium text-[#1F6F5B]"><x-ui.icon name="circle-check" class="h-5 w-5" />{{ session('success') }}</p>@endif
    @if($errors->any())<div role="alert" class="suki-tint space-y-1 rounded-xl border border-[#B42318]/20 bg-[#FEECEB] px-4 py-3 text-sm text-[#B42318]">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <p role="note" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700"><x-ui.icon name="archive" class="mt-0.5 h-5 w-5" />This older request was created under a previous review process and is now read-only. Contact SUKI support through Complaints if you need help.</p>

    <x-ui.return-progress :request="$rr" historical />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Item & order" icon="package">
                <div class="flex flex-col gap-5 sm:flex-row">
                    <x-ui.item-thumb :path="$rr->item?->image" :name="$rr->item?->product_name ?? 'Historical item'" size="h-24 w-24" />
                    <dl class="grid flex-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <x-ui.field label="Product" :value="$rr->item?->product_name ?? 'Historical item'" wide />
                        <x-ui.field label="Purchased variant" :value="$rr->item?->variant_name ?? $rr->item?->product_variant_id" />
                        <x-ui.field label="Order" :value="$rr->order?->order_number ?? $rr->order_id" />
                        <x-ui.field label="Quantity" :value="$rr->quantity" />
                        <x-ui.field label="Buyer" :value="$rr->buyer?->full_name ?: $rr->buyer?->name" />
                        <x-ui.field label="Seller" :value="$rr->seller?->name" />
                        <x-ui.field label="Original merchandise" :value="'₱'.number_format(($rr->item?->unit_price_minor * $rr->quantity)/100, 2)" />
                    </dl>
                </div>
            </x-ui.card>

            <x-ui.card title="Reason" icon="message-square-text">
                <span class="suki-tint inline-flex items-center gap-1.5 rounded-full bg-[#FEF6E4] px-3 py-1 text-xs font-semibold text-[#7A4F0E] ring-1 ring-inset ring-[#B7791F]/20"><x-ui.icon name="tag" class="h-3.5 w-3.5" />{{ $rr->buyer_reason }}</span>
                <p class="mt-4 whitespace-pre-wrap rounded-xl border border-[#E7EDE9] bg-[#F6F9F7] p-4 text-sm leading-6 text-[#33443D]">{{ $rr->buyer_description }}</p>
            </x-ui.card>

            @if($rr->admin_decision)
                <x-ui.card title="Admin decision" icon="scale" tone="neutral">
                    <blockquote class="whitespace-pre-wrap border-l-4 border-slate-300 pl-4 text-sm italic leading-6 text-[#33443D]">{{ $rr->admin_reason }}</blockquote>
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-[#6B7C74]"><x-ui.icon name="clock" class="h-3.5 w-3.5" />{{ \App\Support\ManilaTime::format($rr->decided_at) }} PHT</p>
                </x-ui.card>
            @endif

            <x-ui.card title="Private evidence" icon="images">
                <ul class="space-y-2">
                    @forelse($evidence as $file)
                        <li><a class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ route('return-refunds.evidence.show', [$rr, $file]) }}"><x-ui.icon name="file-down" />View private evidence{{ $file->description ? ': '.$file->description : '' }}</a></li>
                    @empty
                        <li class="flex items-center gap-2 text-sm text-[#6B7C74]"><x-ui.icon name="image-off" />No evidence attached.</li>
                    @endforelse
                </ul>
            </x-ui.card>

            <x-ui.card title="Request history" icon="history">
                <x-ui.return-timeline :events="$rr->events()->orderBy('created_at')->orderBy('id')->get()" />
            </x-ui.card>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24" aria-label="Refund summary and actions">
            <x-ui.card title="Refund summary" icon="wallet" padding="p-5">
                <x-ui.money-panel :label="$rr->status === 'ADMIN_APPROVED' ? 'Approved amount' : 'Requested amount'" :amount="'₱'.number_format(($rr->refund_minor ?? $refundQuote ?? 0)/100, 2)" tone="neutral">
                    <p>Original discounts apply; shipping is excluded. Approval does not confirm that payment has been made.</p>
                </x-ui.money-panel>
            </x-ui.card>
            @if(in_array($role, ['buyer','seller'], true) && $rr->status === 'ADMIN_APPROVED')
                <x-ui.card title="Actions" icon="mouse-pointer-click" padding="p-5">
                    <p class="text-sm text-[#52635B]">Contact the other party through SUKI SHOP Chat to arrange the refund and any item return.</p>
                    <form class="mt-3" method="POST" action="{{ route($role.'.messages.context.seller-order.store', $rr->seller_order_id) }}">@csrf<x-ui.button variant="secondary" icon="message-circle" block>{{ $role === 'buyer' ? 'Chat with Seller' : 'Chat with Buyer' }}</x-ui.button></form>
                </x-ui.card>
            @endif
        </aside>
    </div>
</div>
