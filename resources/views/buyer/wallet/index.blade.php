@extends('layouts.app')
@section('content')
<x-buyer.account-shell active="wallet">
    @php($money = fn(int $minor)=>\App\Support\SellerWalletPage::money($minor))
    @php($typeLabels = ['REFUND_CREDIT'=>'Refund Credit','ORDER_PAYMENT'=>'Order Payment','PAYMENT_REVERSAL'=>'Payment Reversal'])
    @php($typeIcons = ['REFUND_CREDIT'=>'arrow-down-left','ORDER_PAYMENT'=>'shopping-bag','PAYMENT_REVERSAL'=>'undo-2'])
    <div class="space-y-6">
        <x-ui.page-hero eyebrow="My account" icon="wallet" title="Suki Wallet" subtitle="Your internal SUKI SHOP balance. This is not a bank account or confirmation of an external cash transfer.">
            <div class="relative mt-6 grid gap-4 sm:grid-cols-2">
                <section class="rounded-2xl bg-white/10 p-5 ring-1 ring-inset ring-white/20"><h2 class="flex items-center gap-2 text-sm font-semibold text-white/85"><x-ui.icon name="landmark" />Suki Wallet Balance</h2><p class="mt-2 text-3xl font-bold tracking-tight text-white">₱{{ $money($wallet['balance_minor']) }}</p></section>
                <section class="rounded-2xl bg-white/10 p-5 ring-1 ring-inset ring-white/20"><h2 class="flex items-center gap-2 text-sm font-semibold text-white/85"><x-ui.icon name="shopping-cart" />Available to Spend</h2><p class="mt-2 text-3xl font-bold tracking-tight text-white">₱{{ $money($checkoutAvailable ? $wallet['available_minor'] : 0) }}</p>@unless($checkoutAvailable)<p class="mt-2 text-sm text-white/80">Wallet checkout is currently unavailable. Your credited balance is retained.</p>@endunless</section>
            </div>
        </x-ui.page-hero>

        <p class="suki-tint flex items-start gap-3 rounded-xl border border-[#1F6F5B]/20 bg-[#E8F5EF] p-4 text-sm text-[#173F35]"><x-ui.icon name="info" class="mt-0.5 h-5 w-5 text-[#1F6F5B]" />Approved refunds are not spendable until funding is verified and the wallet credit is posted. {{ $checkoutAvailable ? 'Use your available backed balance for eligible single-shop purchases, including shipping.' : 'Wallet payments at Checkout are not available yet.' }}</p>

        <x-ui.card title="Recent Transactions" icon="receipt" helper="Dates are shown in Philippine time (PHT).">
            @if($entries->count())
                <ul class="divide-y divide-[#EEF2EF]">
                    @foreach($entries as $entry)
                        @php($credit = $entry->amount_minor >= 0)
                        <li class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center">
                            <span @class(['suki-tint grid h-10 w-10 shrink-0 place-items-center rounded-full', 'bg-[#E8F5EF] text-[#1F6F5B]' => $credit, 'bg-[#FEECEB] text-[#B42318]' => ! $credit]) aria-hidden="true"><i data-lucide="{{ $typeIcons[$entry->type] ?? 'circle-dollar-sign' }}" class="h-5 w-5"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-[#173F35]">{{ $typeLabels[$entry->type] }}</p>
                                <p class="mt-0.5 text-xs text-[#6B7C74]">{{ \App\Support\ManilaTime::format($entry->created_at) }}</p>
                                <div class="mt-1 text-xs text-[#52635B]">@if($entry->returnRequest)<a class="font-semibold text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ route('buyer.return-refunds.show',$entry->returnRequest) }}">RR-{{ $entry->returnRequest->id }}</a><div class="text-xs text-gray-600">{{ $entry->returnRequest->order?->reference }}</div>@elseif($entry->order){{ $entry->order->order_number ?? $entry->order->reference }}@endif</div>
                            </div>
                            <div class="flex items-center justify-between gap-3 sm:flex-col sm:items-end">
                                <p @class(['whitespace-nowrap text-base font-bold', 'text-[#1F6F5B]' => $credit, 'text-[#B42318]' => ! $credit])>{{ $credit ? '+' : '−' }}₱{{ $money(abs($entry->amount_minor)) }}</p>
                                <x-ui.status-badge :status="$entry->status" size="sm">{{ $entry->status }}</x-ui.status-badge>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state icon="wallet" title="No wallet transactions yet. Your starting balance is ₱0.00." message="Refund credits and wallet payments will appear here." class="border-0 py-8" />
            @endif
            <div class="mt-4">{{ $entries->links() }}</div>
        </x-ui.card>

        <x-ui.card title="Approved Refunds" icon="badge-check">
            @if($fundings->count())
                <ul class="divide-y divide-[#EEF2EF]">
                    @foreach($fundings as $funding)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center gap-3">
                                <span class="suki-tint grid h-9 w-9 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="rotate-ccw" class="h-4 w-4"></i></span>
                                <span class="text-sm font-semibold">@if($funding->returnRequest)<a class="text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ route('buyer.return-refunds.show',$funding->returnRequest) }}">RR-{{ $funding->returnRequest->id }}</a>@endif</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-base font-bold text-[#173F35]">₱{{ $money($funding->buyer_refund_minor) }}</span>
                                <x-ui.status-badge :tone="str_contains($funding->statusLabel(), 'Credited') ? 'success' : 'warning'" size="sm">{{ $funding->statusLabel() }}</x-ui.status-badge>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-ui.empty-state icon="badge-check" title="No refund funding records yet." class="border-0 py-8" />
            @endif
            <div class="mt-4">{{ $fundings->links() }}</div>
        </x-ui.card>

        @if($historical->total())
            <x-ui.card title="Approved Refunds Without a Wallet Funding Record" icon="archive" tone="neutral" helper="These existing approvals are shown for reference only. Funding and wallet credit have not been verified here. They do not increase your spendable balance.">
                <ul class="divide-y divide-[#EEF2EF]">
                    @foreach($historical as $refund)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div><a class="text-sm font-semibold text-[#1F6F5B] underline-offset-2 hover:underline" href="{{ route('buyer.return-refunds.show',$refund) }}">RR-{{ $refund->id }}</a><div class="text-xs text-gray-600">{{ $refund->order?->reference }}</div></div>
                            <div class="flex flex-wrap items-center gap-3"><span class="text-base font-bold text-[#173F35]">₱{{ $money($refund->refund_minor) }}</span><x-ui.status-badge tone="neutral" size="sm">No wallet funding record — not credited here</x-ui.status-badge></div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4">{{ $historical->links() }}</div>
            </x-ui.card>
        @endif
    </div>
</x-buyer.account-shell>
@endsection
