@extends('layouts.app')
@section('content')
<section class="buyer-vouchers mx-auto max-w-6xl scroll-mt-32 space-y-6 px-4 pb-10 pt-8 sm:pt-10 text-[#173F35]">
    <x-ui.page-hero eyebrow="Savings" icon="ticket-percent" title="My Vouchers" subtitle="Discover shop offers, claim them, and apply them to eligible merchandise at checkout.">
        <x-slot:actions>
            <a class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white/15 px-4 py-2 text-sm font-semibold text-white ring-1 ring-inset ring-white/25 transition hover:bg-white/25 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto" href="{{ route('buyer.stores.following') }}"><x-ui.icon name="store" />Followed stores</a>
            <a class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#173F35] shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto" href="{{ route('buyer.cart') }}"><x-ui.icon name="shopping-cart" />Shopping cart</a>
        </x-slot:actions>
    </x-ui.page-hero>

    @if(session('success'))<p class="suki-tint flex items-center gap-3 rounded-xl border border-[#1F6F5B]/20 bg-[#E8F5EF] px-4 py-3 text-sm font-medium text-[#1F6F5B]" role="status"><x-ui.icon name="circle-check" class="h-5 w-5" />{{ session('success') }}</p>@endif
    @if($errors->any())<div class="suki-tint flex items-center gap-3 rounded-xl border border-[#B42318]/20 bg-[#FEECEB] px-4 py-3 text-sm text-[#B42318]" role="alert"><x-ui.icon name="circle-alert" class="h-5 w-5" />{{ $errors->first() }}</div>@endif

    <nav class="flex w-full gap-1 overflow-x-auto rounded-2xl border border-[#DCE5E0] bg-white p-1.5 shadow-sm sm:inline-flex sm:w-auto" aria-label="Voucher sections">
        @foreach(['available'=>['Available Vouchers','gift'],'mine'=>['My Vouchers','ticket'],'history'=>['Used / Expired','history']] as $key=>[$label,$icon])
            <a href="{{ route('buyer.vouchers.index',['tab'=>$key]) }}" @if($tab===$key) aria-current="page" @endif @class([
                'inline-flex flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B] sm:flex-none',
                'bg-[#1F6F5B] text-white shadow-sm' => $tab===$key,
                'text-[#52635B] hover:bg-[#F2FBF6] hover:text-[#173F35]' => $tab!==$key,
            ])><x-ui.icon :name="$icon" />{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid gap-5 [grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))]">
        @forelse($vouchers as $voucher)
            @php
                $state = \App\Support\SellerVouchers::status($voucher);
                if($voucher->per_buyer_limit !== null && $voucher->buyer_uses >= $voucher->per_buyer_limit) $state = 'Buyer usage limit reached';
                if($voucher->seller?->status !== 'approved' || $voucher->seller?->owner?->status !== 'active' || $voucher->seller?->owner?->is_suspended) $state = 'Shop unavailable';
                $usable = in_array(strtolower($state), ['active', 'available'], true);
            @endphp
            <article class="flex flex-col overflow-hidden rounded-2xl border border-[#DCE5E0] bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md [overflow-wrap:anywhere]" id="voucher-{{ $voucher->id }}">
                <div class="relative bg-gradient-to-br from-[#173F35] to-[#1F6F5B] px-5 pb-6 pt-5 text-white">
                    <p class="flex items-center gap-2 text-xs font-semibold text-white/80"><x-ui.icon name="store" class="h-3.5 w-3.5" />{{ $voucher->seller?->name ?? 'Issuing shop unavailable' }}</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-white">{{ $voucher->discount_type==='PERCENTAGE' ? \App\Support\SellerVouchers::decimal($voucher->discount_bps).'%' : 'PHP '.number_format($voucher->discount_minor/100,2) }} OFF</h2>
                    @if($voucher->name)<p class="mt-1 font-semibold text-white">{{ $voucher->name }}</p>@endif
                    @if($voucher->description)<p class="mt-1 text-sm text-white/80">{{ $voucher->description }}</p>@endif
                    <span aria-hidden="true" class="absolute -bottom-3 -left-3 h-6 w-6 rounded-full bg-[#F6F9F7]"></span>
                    <span aria-hidden="true" class="absolute -bottom-3 -right-3 h-6 w-6 rounded-full bg-[#F6F9F7]"></span>
                </div>
                <div class="flex flex-1 flex-col border-t-2 border-dashed border-[#C9D8D0] px-5 pb-5 pt-4">
                    <label for="voucher-code-{{ $voucher->id }}" class="text-[11px] font-semibold uppercase tracking-wide text-[#6B7C74]">Voucher code</label>
                    <input class="mt-1.5 w-full rounded-xl border border-dashed border-[#9CB7AB] bg-[#F6F9F7] px-3 py-2 font-mono text-sm font-semibold tracking-wider text-[#173F35] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]" id="voucher-code-{{ $voucher->id }}" readonly value="{{ $voucher->code }}">
                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-xs">
                        <div><dt class="font-semibold text-[#6B7C74]">Minimum spend at this shop</dt><dd class="mt-0.5 font-medium text-[#173F35]">PHP {{ number_format($voucher->minimum_spend_minor/100,2) }}</dd></div>
                        @if($voucher->max_discount_minor !== null)<div><dt class="font-semibold text-[#6B7C74]">Maximum discount</dt><dd class="mt-0.5 font-medium text-[#173F35]">PHP {{ number_format($voucher->max_discount_minor/100,2) }}</dd></div>@endif
                        <div><dt class="font-semibold text-[#6B7C74]">Expires</dt><dd class="mt-0.5 font-medium text-[#173F35]">{{ $voucher->expires_at?->timezone('Asia/Manila')->format('M j, Y g:i A') ?? 'No expiration' }}</dd></div>
                        <div><dt class="font-semibold text-[#6B7C74]">Per-Buyer usage limit</dt><dd class="mt-0.5 font-medium text-[#173F35]">{{ $voucher->per_buyer_limit ?? 'Unlimited' }}</dd></div>
                        <div class="col-span-2"><dt class="font-semibold text-[#6B7C74]">Eligibility</dt><dd class="mt-0.5 font-medium text-[#173F35]">{{ $voucher->audience==='FOLLOWERS' ? 'Followers only when claiming; valid claims survive unfollowing.' : ($voucher->audience==='PUBLIC' ? 'Public shop voucher' : 'Existing code-only voucher') }}</dd></div>
                        <div class="col-span-2"><dt class="font-semibold text-[#6B7C74]">Status</dt><dd class="mt-1"><x-ui.status-badge :tone="$usable ? 'success' : ($tab === 'history' ? 'neutral' : 'warning')" :icon="$usable ? 'circle-check' : 'info'" size="sm">{{ $voucher->claimed ? 'Claimed · ' : '' }}{{ ucfirst($state) }}@if($voucher->buyer_uses) · Used {{ $voucher->buyer_uses }} time(s)@endif</x-ui.status-badge></dd></div>
                    </dl>
                    <div class="mt-auto pt-5">
                        @if($tab==='available')
                            <form method="POST" action="{{ route('buyer.vouchers.claim',$voucher) }}" data-claim-voucher>@csrf<x-ui.button type="submit" icon="gift" block>Claim Voucher</x-ui.button></form>
                        @elseif($tab==='mine')
                            <x-ui.button type="button" variant="secondary" icon="copy" block data-copy-voucher="voucher-code-{{ $voucher->id }}">Copy Code</x-ui.button>
                        @endif
                        <p class="mt-2 text-center min-h-4 text-xs font-medium text-[#1F6F5B]" data-copy-status role="status" aria-live="polite"></p>
                    </div>
                </div>
            </article>
        @empty
            <x-ui.empty-state class="col-span-full" :icon="$tab==='history' ? 'history' : 'ticket'" :title="$tab==='available' ? 'No eligible vouchers to claim. Follow more shops or check back later.' : ($tab==='mine' ? 'No claimed vouchers are currently available to use.' : 'No used or expired vouchers yet.')">
                @if($tab!=='history')<x-ui.button :href="route('buyer.shop')" variant="secondary" icon="store">Browse shops</x-ui.button>@endif
            </x-ui.empty-state>
        @endforelse
    </div>
    <div class="mt-6">{{ $vouchers->links() }}</div>
</section>
@include('buyer.vouchers.script')
@endsection
