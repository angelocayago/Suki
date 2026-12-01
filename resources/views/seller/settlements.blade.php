@extends('layouts.seller')
@section('title','Settlements')
@section('content')
@php
    $peso = fn (int $minor) => ($minor < 0 ? '−' : '').'₱'.number_format(abs($minor) / 100, 2);
    $typeLabels = ['SALE_EARNING' => 'Order earning', 'EARNING_RELEASE' => 'Earning release', 'REFUND_ADJUSTMENT' => 'Refund adjustment'];
@endphp
<div class="mx-auto max-w-6xl space-y-6">
    <x-ui.page-hero eyebrow="Seller Centre" icon="landmark" title="Settlements" subtitle="Product proceeds exclude the ₱50 shipping fee. Approved refund adjustments remain separate immutable entries." />

    @if(($data['earningRelease']['status'] ?? 'READY') !== 'READY')<p class="suki-tint flex items-start gap-3 rounded-xl border border-[#B7791F]/25 bg-[#FEF6E4] px-4 py-3 text-sm text-[#7A4F0E]" role="status"><x-ui.icon name="triangle-alert" class="mt-0.5 h-5 w-5" />{{ $data['earningRelease']['message'] }}</p>@endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Available" :value="$peso((int) $data['wallet']['available_minor'])" icon="wallet" helper="Released earnings" />
        <x-ui.stat-card label="Held" :value="$peso((int) $data['wallet']['held_minor'])" icon="lock" tone="warning" helper="Waiting for completion or review" />
        <x-ui.stat-card label="Paid out" :value="$peso((int) $data['wallet']['paid_out_minor'])" icon="banknote" tone="neutral" helper="Recorded payouts" />
    </div>

    <x-ui.card title="Settlement ledger" icon="receipt" helper="Gross products, commission and Seller discounts per ledger entry.">
        @if(count($data['rows']))
            {{-- Desktop / tablet table --}}
            <div class="-mx-5 -mb-5 hidden overflow-x-auto border-t border-[#EEF2EF] sm:-mx-6 sm:-mb-6 md:block">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F6F9F7] text-[11px] font-semibold uppercase tracking-wide text-[#6B7C74]">
                        <tr><th scope="col" class="px-5 py-3">Reference</th><th scope="col" class="px-5 py-3 text-right">Gross products</th><th scope="col" class="px-5 py-3 text-right">Commission</th><th scope="col" class="px-5 py-3 text-right">Seller discount</th><th scope="col" class="px-5 py-3 text-right">Net / adjustment</th><th scope="col" class="px-5 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-[#EEF2EF]">
                        @foreach($data['rows'] as $row)
                            @php($net = (int) $row['entry']->amount_minor)
                            <tr class="transition hover:bg-[#F6F9F7]">
                                <td class="px-5 py-4"><span class="font-semibold text-[#173F35]">{{ $row['entry']->reference }}</span><small class="block text-xs text-[#6B7C74]">{{ $typeLabels[$row['entry']->type] ?? str($row['entry']->type)->lower()->replace('_', ' ')->headline() }}</small>@if($row['entry']->type === 'EARNING_RELEASE')<small class="block text-xs text-[#6B7C74]">Original earning released · not a new sale</small>@endif</td>
                                <td class="px-5 py-4 text-right tabular-nums">₱{{ number_format($row['gross']/100,2) }}</td>
                                <td class="px-5 py-4 text-right tabular-nums text-[#52635B]">₱{{ number_format($row['commission']/100,2) }}</td>
                                <td class="px-5 py-4 text-right tabular-nums text-[#52635B]">₱{{ number_format($row['discount']/100,2) }}</td>
                                <td @class(['px-5 py-4 text-right font-semibold tabular-nums', 'text-[#B42318]' => $net < 0, 'text-[#173F35]' => $net >= 0])>{{ $peso($net) }}</td>
                                <td class="px-5 py-4"><x-ui.status-badge :status="$row['entry']->status" size="sm" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Mobile stacked cards --}}
            <ul class="-mx-5 -mb-5 sm:-mx-6 sm:-mb-6 divide-y divide-[#EEF2EF] border-t border-[#EEF2EF] md:hidden">
                @foreach($data['rows'] as $row)
                    @php($net = (int) $row['entry']->amount_minor)
                    <li class="space-y-3 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0"><p class="break-words font-semibold text-[#173F35]">{{ $row['entry']->reference }}</p><p class="text-xs text-[#6B7C74]">{{ $typeLabels[$row['entry']->type] ?? str($row['entry']->type)->lower()->replace('_', ' ')->headline() }}</p></div>
                            <x-ui.status-badge :status="$row['entry']->status" size="sm" />
                        </div>
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <x-ui.field label="Gross products" :value="'₱'.number_format($row['gross']/100,2)" />
                            <x-ui.field label="Commission" :value="'₱'.number_format($row['commission']/100,2)" />
                            <x-ui.field label="Seller discount" :value="'₱'.number_format($row['discount']/100,2)" />
                            <x-ui.field label="Net / adjustment" :value="$peso($net)" />
                        </dl>
                    </li>
                @endforeach
            </ul>
        @else
            <div><x-ui.empty-state icon="receipt" title="No settlement ledger entries." message="Earnings appear here once your orders are completed." class="border-0 py-8">
                <x-ui.button :href="route('seller.orders')" variant="secondary" icon="package">View orders</x-ui.button>
            </x-ui.empty-state></div>
        @endif
    </x-ui.card>
</div>
@endsection
