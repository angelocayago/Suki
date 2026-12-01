@php
    $rr = $returnRefundRequest;
    $statusTone = match ($rr->status) { 'ADMIN_APPROVED' => 'success', 'ADMIN_REJECTED' => 'danger', default => 'warning' };
    $statusIcon = match ($rr->status) { 'ADMIN_APPROVED' => 'circle-check', 'ADMIN_REJECTED' => 'circle-x', 'RETURN_AUTHORIZED' => 'truck', default => 'clock' };
    $orderNumber = $rr->order?->order_number ?? $rr->order?->reference ?? $rr->order_id;
    $orderLink = $role === 'buyer' && $rr->order?->order_number && Route::has('buyer.order-details') ? route('buyer.order-details', $rr->order->order_number) : null;
    $decided = $rr->decided_at || $rr->seller_responded_at;
    $logisticsIcons = ['FOR_PICKUP' => 'package', 'PICKED_UP' => 'truck', 'RECEIVED_AT_RETURN_HUB' => 'warehouse', 'IN_TRANSIT_TO_SELLER' => 'truck', 'DELIVERED_TO_SELLER' => 'store', 'RECEIVED_BY_SELLER' => 'package-check', 'INSPECTED' => 'scan-search'];
    $showWaybill = $role === 'buyer' && app(\App\Services\ReturnWaybillService::class)->canPrint($rr);
    $showPickupLabel = $role === 'buyer' && $rr->status === 'RETURN_AUTHORIZED' && $workflow?->return_reference;
    $showComplaint = $role === 'buyer' && $rr->status === 'ADMIN_REJECTED' && $rr->order;
@endphp
<div class="mx-auto max-w-6xl scroll-mt-32 space-y-6 px-4 pb-10 pt-8 sm:pt-10">
    <a class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-[#1F6F5B] transition hover:text-[#173F35] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]" href="{{ route($role.'.return-refunds.index') }}">
        <x-ui.icon name="arrow-left" />Returns / Refunds
    </a>

    <x-ui.page-hero eyebrow="Return / refund request" icon="rotate-ccw" :title="'Return / Refund RR-'.$rr->id">
        <x-slot:badges>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-sm font-semibold text-[#173F35] shadow-sm">
                <i data-lucide="{{ $statusIcon }}" aria-hidden="true" @class(['h-4 w-4', 'text-[#1F6F5B]' => $statusTone === 'success', 'text-[#B42318]' => $statusTone === 'danger', 'text-[#B7791F]' => $statusTone === 'warning'])></i>{{ $rr->statusLabel() }}
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white ring-1 ring-inset ring-white/25">
                <x-ui.icon :name="$rr->type === 'REFUND' ? 'hand-coins' : 'package-open'" class="h-3.5 w-3.5" />{{ $rr->type === 'REFUND' ? 'Refund only' : 'Return & Refund' }}
            </span>
        </x-slot:badges>
        <x-slot:meta>
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="calendar" class="h-3.5 w-3.5" />Submitted {{ \App\Support\ManilaTime::format($rr->created_at) ?? 'date unavailable' }} PHT</span>
            <span class="inline-flex items-center gap-1.5"><x-ui.icon name="receipt" class="h-3.5 w-3.5" />Order {{ $orderNumber }}</span>
        </x-slot:meta>
    </x-ui.page-hero>

    @if(session('success'))<p role="status" class="flex items-center gap-3 rounded-xl border border-[#1F6F5B]/20 bg-[#E8F5EF] px-4 py-3 text-sm font-medium text-[#1F6F5B] suki-tint"><x-ui.icon name="circle-check" class="h-5 w-5" />{{ session('success') }}</p>@endif
    @if($errors->any())<div role="alert" class="suki-tint space-y-1 rounded-xl border border-[#B42318]/20 bg-[#FEECEB] px-4 py-3 text-sm text-[#B42318]">@foreach($errors->all() as $error)<p class="flex items-start gap-2"><x-ui.icon name="circle-alert" class="mt-0.5" />{{ $error }}</p>@endforeach</div>@endif
    @if(!$ready)<p role="status" class="suki-tint flex items-start gap-3 rounded-xl border border-[#B7791F]/25 bg-[#FEF6E4] px-4 py-3 text-sm text-[#7A4F0E]"><x-ui.icon name="triangle-alert" class="mt-0.5 h-5 w-5" />New Seller decisions are unavailable until activation and schema readiness are verified. Existing requests remain readable.</p>@endif
    @if($role==='admin')<p class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700"><x-ui.icon name="eye" class="mt-0.5 h-5 w-5" />Seller-owned review. Admin monitoring is read-only.</p>@endif

    <x-ui.return-progress :request="$rr" :workflow="$workflow" />

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start">
        <div class="min-w-0 space-y-6">
            <x-ui.card title="Item & order" icon="package" helper="The purchased item covered by this request.">
                <div class="flex flex-col gap-5 sm:flex-row">
                    <x-ui.item-thumb :path="$rr->item?->image" :name="$rr->item?->product_name ?? 'Historical item'" size="h-24 w-24" />
                    <dl class="grid flex-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <x-ui.field label="Product" :value="$rr->item?->product_name ?? 'Historical item'" wide />
                        <x-ui.field label="Purchased variant" :value="$rr->item?->variant_name ?? $rr->item?->product_variant_id" />
                        <x-ui.field label="Quantity" :value="$rr->quantity" />
                        <x-ui.field label="Order">
                            @if($orderLink)<a class="inline-flex items-center gap-1 text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ $orderLink }}">{{ $orderNumber }}<x-ui.icon name="arrow-up-right" class="h-3.5 w-3.5" /></a>@else{{ $orderNumber }}@endif
                        </x-ui.field>
                        <x-ui.field label="Requested resolution" :value="$rr->type==='REFUND' ? 'Refund only (keep the item)' : 'Return & Refund (send the item back)'" />
                        <x-ui.field label="Buyer" :value="$rr->buyer?->full_name ?: $rr->buyer?->name" />
                        <x-ui.field label="Seller" :value="$rr->seller?->name" />
                    </dl>
                </div>
            </x-ui.card>

            <x-ui.card title="Buyer concern" icon="message-square-text" helper="What the Buyer reported when submitting the request.">
                <span class="suki-tint inline-flex items-center gap-1.5 rounded-full bg-[#FEF6E4] px-3 py-1 text-xs font-semibold text-[#7A4F0E] ring-1 ring-inset ring-[#B7791F]/20"><x-ui.icon name="tag" class="h-3.5 w-3.5" />{{ $rr->buyer_reason }}</span>
                <p class="mt-4 whitespace-pre-wrap rounded-xl border border-[#E7EDE9] bg-[#F6F9F7] p-4 text-sm leading-6 text-[#33443D]">{{ $rr->buyer_description }}</p>
                <h3 class="mt-5 text-sm font-semibold text-[#173F35]">Private proof images</h3>
                @if($evidence->count())
                    <ul class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($evidence as $file)
                            <li>
                                <a class="group block overflow-hidden rounded-xl border border-[#DCE5E0] bg-white transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]" href="{{ route('return-refunds.evidence.show',[$rr,$file]) }}">
                                    <span class="relative grid aspect-square place-items-center bg-[#EEF4F0] text-[#1F6F5B]" aria-hidden="true">
                                        @php
                                            $isImage = in_array(strtolower((string) $file->mime), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true);
                                        @endphp
                                        {{-- Icon is always present; an image preview covers it and removes itself if the file cannot be loaded. --}}
                                        <i data-lucide="{{ $isImage ? 'image' : (str_starts_with((string) $file->mime, 'video/') ? 'film' : 'file-text') }}" class="h-8 w-8"></i>
                                        @if($isImage)
                                            <img src="{{ route('return-refunds.evidence.show',[$rr,$file]) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover" data-evidence-preview onerror="this.remove()">
                                        @endif
                                    </span>
                                    <span class="block px-3 py-2 text-xs font-semibold text-[#1F6F5B] group-hover:underline">View private proof image{{ $file->description ? ': '.$file->description : '' }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2 flex items-center gap-2 text-sm text-[#6B7C74]"><x-ui.icon name="image-off" />No proof image attached.</p>
                @endif
            </x-ui.card>

            @if($decided)
                <x-ui.card title="Seller decision" icon="scale" :tone="$rr->status === 'ADMIN_REJECTED' ? 'danger' : 'brand'">
                    <x-slot:actions><x-ui.status-badge :tone="$statusTone" :icon="$statusIcon" size="sm">{{ $rr->statusLabel() }}</x-ui.status-badge></x-slot:actions>
                    <h3 class="text-[11px] font-semibold uppercase tracking-wide text-[#6B7C74]">Seller decision reason</h3>
                    <blockquote class="mt-2 whitespace-pre-wrap border-l-4 border-[#1F6F5B]/40 pl-4 text-sm italic leading-6 text-[#33443D]">{{ $rr->seller_note }}</blockquote>
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-[#6B7C74]"><x-ui.icon name="clock" class="h-3.5 w-3.5" />{{ \App\Support\ManilaTime::format($rr->decided_at ?? $rr->seller_responded_at) }} PHT</p>
                    @if($workflow?->inspected_at && $rr->type==='RETURN')
                        <div class="mt-5 rounded-xl border border-[#E7EDE9] bg-[#F6F9F7] p-4">
                            <h3 class="flex items-center gap-2 text-sm font-semibold text-[#173F35]"><x-ui.icon name="scan-search" />Seller inspection</h3>
                            <p class="mt-2 text-sm text-[#33443D]">Outcome: <strong class="font-semibold">{{ str_replace('_',' ',$workflow->inspection_result) }}</strong></p>
                            <p class="mt-1 whitespace-pre-wrap text-sm text-[#52635B]">{{ $workflow->inspection_note }}</p>
                        </div>
                    @endif
                </x-ui.card>
            @elseif($workflow?->inspected_at && $rr->type==='RETURN')
                <x-ui.card title="Seller inspection" icon="scan-search">
                    <p class="text-sm text-[#33443D]">Outcome: <strong class="font-semibold">{{ str_replace('_',' ',$workflow->inspection_result) }}</strong></p>
                    <p class="mt-1 whitespace-pre-wrap text-sm text-[#52635B]">{{ $workflow->inspection_note }}</p>
                </x-ui.card>
            @endif

            @if($workflow?->logistics_state || $rr->status==='RETURN_AUTHORIZED')
                <x-ui.card title="Pickup & logistics" icon="truck" helper="Seller approves → a Rider picks up the item → return hub → Seller inspects and decides the refund.">
                    @if($workflow?->logistics_state)
                        <p class="flex items-center gap-3 text-sm text-[#33443D]">
                            <span class="suki-tint grid h-9 w-9 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="{{ $logisticsIcons[$workflow->logistics_state] ?? 'route' }}" class="h-4 w-4"></i></span>
                            <span>Pickup / logistics state: <strong class="font-semibold text-[#173F35]">{{ str_replace('_',' ',$workflow->logistics_state) }}</strong></span>
                        </p>
                    @endif
                    @if($rr->status==='RETURN_AUTHORIZED')
                        <div class="suki-tint mt-4 space-y-2 rounded-xl border border-[#1F6F5B]/20 bg-[#E8F5EF] p-4 text-sm text-[#173F35]">
                            <p>Physical return authorized. Logistics will arrange pickup; the refund is decided at inspection. Seller-paid return shipping is virtual/display-only.</p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <p class="inline-flex max-w-full items-center gap-2 rounded-lg bg-white px-3 py-1.5 ring-1 ring-inset ring-[#1F6F5B]/15"><x-ui.icon name="hash" class="h-3.5 w-3.5 text-[#1F6F5B]" /><span class="break-all">Reference: <strong class="font-mono">{{ $workflow?->return_reference }}</strong></span></p>
                                <p class="inline-flex max-w-full items-center gap-2 rounded-lg bg-white px-3 py-1.5 ring-1 ring-inset ring-[#1F6F5B]/15"><x-ui.icon name="warehouse" class="h-3.5 w-3.5 text-[#1F6F5B]" />Hub: {{ $workflow?->returnHub?->name ?? 'Pending hub assignment' }}</p>
                            </div>
                            <p class="font-medium">{{ $workflow?->logistics_state ? str_replace('_',' ',$workflow->logistics_state) : 'Awaiting logistics pickup' }}</p>
                            @if($role==='buyer')<p class="flex items-start gap-2"><x-ui.icon name="package-check" class="mt-0.5" />Keep the item ready for the assigned rider. The rider verifies the secure return reference at pickup.</p>@endif
                        </div>
                    @endif
                </x-ui.card>
            @endif

            @if($role==='seller' && $rr->status==='SUBMITTED')
                <x-ui.card title="Your decision" icon="gavel" helper="Review the Buyer's concern and proof before deciding.">
                    <form method="POST" action="{{ route('seller.return-refunds.decide',$rr) }}" onsubmit="this.querySelector('button[type=submit]').disabled=true">
                        @csrf @method('PATCH')
                        <fieldset @disabled(!$ready) class="space-y-4">
                            <p class="suki-tint rounded-xl bg-[#F6F9F7] p-3 text-sm text-[#52635B]">{{ $rr->type==='REFUND' ? 'Approving a refund-only request approves the refund. The Buyer keeps the item.' : 'Approving a return authorizes physical return pickup only. The refund is decided when you inspect the returned item.' }}</p>
                            <label class="block text-sm font-semibold text-[#173F35]">Decision<select name="decision" required class="mt-1.5 block w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm font-normal focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><option value="" disabled selected>Select Decision</option><option value="APPROVED" @selected(old('decision')==='APPROVED')>Approve</option><option value="REJECTED" @selected(old('decision')==='REJECTED')>Reject</option></select></label>
                            <label class="block text-sm font-semibold text-[#173F35]">Decision reason<textarea name="reason" required maxlength="5000" rows="4" class="mt-1.5 block w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm font-normal focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20">{{ old('reason') }}</textarea></label>
                            <x-ui.button type="submit" icon="check">Finalize Seller decision</x-ui.button>
                        </fieldset>
                    </form>
                </x-ui.card>
            @endif
            @if($role==='seller' && $rr->status==='RETURN_AUTHORIZED' && in_array($workflow?->logistics_state,['IN_TRANSIT_TO_SELLER','DELIVERED_TO_SELLER'],true))
                <x-ui.card title="Returned parcel" icon="package-check" helper="Confirm when the returned parcel reaches you.">
                    <form method="POST" action="{{ route('seller.return-refunds.physical-receipt',$rr) }}">@csrf<x-ui.button variant="secondary" icon="package-check">Confirm physical receipt</x-ui.button></form>
                </x-ui.card>
            @endif
            @if($role==='seller' && $rr->status==='RETURN_AUTHORIZED' && $workflow?->logistics_state==='RECEIVED_BY_SELLER')
                <x-ui.card title="Inspection" icon="scan-search" helper="Your inspection is the refund decision.">
                    <form method="POST" action="{{ route('seller.return-refunds.inspection',$rr) }}" class="space-y-3" onsubmit="this.querySelector('button[type=submit]').disabled=true">@csrf
                        <fieldset @disabled(!$ready) class="space-y-4">
                            <p class="suki-tint rounded-xl bg-[#F6F9F7] p-3 text-sm text-[#52635B]">Your inspection is the refund decision. Restockable or Damaged approves the refund (only Restockable returns the item to stock). Incomplete, Wrong item or Rejected under policy rejects the refund.</p>
                            <label class="block text-sm font-semibold text-[#173F35]">Inspection outcome<select name="outcome" required class="mt-1.5 block w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm font-normal focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><option value="" disabled selected>Select outcome</option><option value="RESTOCKABLE">Restockable — approve refund</option><option value="DAMAGED">Damaged — approve refund</option><option value="INCOMPLETE">Incomplete — reject refund</option><option value="WRONG_ITEM">Wrong item — reject refund</option><option value="REJECTED_UNDER_POLICY">Rejected under policy — reject refund</option></select></label>
                            <label class="block text-sm font-semibold text-[#173F35]">Inspection note<textarea name="note" required maxlength="2000" rows="3" class="mt-1.5 block w-full rounded-xl border border-[#DCE5E0] bg-white px-3 py-2.5 text-sm font-normal focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"></textarea></label>
                            <x-ui.button type="submit" icon="clipboard-check">Record inspection and decide refund</x-ui.button>
                        </fieldset>
                    </form>
                </x-ui.card>
            @endif

            <x-ui.card title="Request history" icon="history">
                <x-ui.return-timeline :events="$rr->events()->orderBy('created_at')->orderBy('id')->get()" />
            </x-ui.card>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24" aria-label="Refund summary and actions">
            <x-ui.card title="Refund summary" icon="wallet" padding="p-5">
                <x-ui.money-panel :label="$rr->status==='ADMIN_APPROVED' ? 'Approved refund due' : 'Requested refund'" :amount="'₱'.number_format(($rr->refund_minor ?? $refundQuote ?? 0)/100,2)" :tone="$rr->status==='ADMIN_REJECTED' ? 'neutral' : 'brand'">
                    <p>Original discounts apply; shipping is excluded. Approval does not confirm payment to the Buyer.</p>
                </x-ui.money-panel>
            </x-ui.card>

            @if($showWaybill || $showPickupLabel || $showComplaint || in_array($role,['buyer','seller'],true))
                <x-ui.card title="Actions" icon="mouse-pointer-click" padding="p-5">
                    <div class="flex flex-col gap-3">
                        @if($showWaybill)
                            <form method="POST" action="{{ route('buyer.return-refunds.waybill.store',$rr) }}" onsubmit="this.querySelector('button').disabled=true">@csrf<x-ui.button type="submit" variant="secondary" icon="printer" block>Print Return Waybill</x-ui.button></form>
                        @endif
                        @if($showPickupLabel)
                            <x-ui.button :href="route('return-refunds.waybill',$rr)" variant="dark" icon="tag" block>View pickup label</x-ui.button>
                        @endif
                        @if(in_array($role,['buyer','seller'],true))<form method="POST" action="{{ route($role.'.messages.context.seller-order.store',$rr->seller_order_id) }}">@csrf<x-ui.button variant="secondary" icon="message-circle" block>{{ $role==='buyer' ? 'Chat with Seller' : 'Chat with Buyer' }}</x-ui.button></form>@endif
                        @if($showComplaint)
                            @php
                                $openComplaint=\App\Models\Complaint::where('complainant_id',$rr->buyer_id)->where('order_id',$rr->order_id)->where('seller_order_id',$rr->seller_order_id)
                                    ->whereNotIn('status',[\App\Enums\ComplaintStatus::Resolved->value,\App\Enums\ComplaintStatus::Dismissed->value])->latest('id')->first();
                                $complaintCategory=$workflow?->inspected_at ? (['WRONG_ITEM'=>'WRONG_ITEM','INCOMPLETE'=>'PRODUCT_QUALITY','DAMAGED'=>'DAMAGED_ITEM'][$workflow->inspection_result] ?? 'SELLER_CONDUCT') : 'SELLER_CONDUCT';
                            @endphp
                            <div class="suki-tint rounded-xl border border-[#B7791F]/25 bg-[#FEF6E4] p-4 text-sm text-[#5C3D0B]">
                                @if($openComplaint)
                                    <p class="flex items-start gap-2"><x-ui.icon name="info" class="mt-0.5" />You already have an open complaint about this order.</p>
                                    <x-ui.button class="mt-3" :href="route('complaints.mine.show',$openComplaint)" variant="secondary" icon="message-square-warning" block>View complaint</x-ui.button>
                                @else
                                    <p class="flex items-start gap-2"><x-ui.icon name="message-square-warning" class="mt-0.5" />Disagree with the Seller's decision? File a complaint and SUKI Admin will review it.</p>
                                    <x-ui.button class="mt-3" :href="route('buyer.complaints.create',['order'=>$rr->order->order_number,'seller_order_id'=>$rr->seller_order_id,'product_id'=>$rr->item?->product_id,'category'=>$complaintCategory])" variant="dark" icon="flag" block>File a complaint</x-ui.button>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @endif
        </aside>
    </div>
</div>
