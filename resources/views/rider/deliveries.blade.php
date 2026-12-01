@extends('layouts.rider')

@section('title', 'My Deliveries')

@section('content')

@if(session('success'))
    <div class="mb-4 rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-700"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="POST" action="{{ route('rider.availability.update') }}" class="mb-4 flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 text-sm">
    @csrf
    <span class="font-semibold text-gray-800">Availability</span>
    <select name="availability" class="rounded-lg border-gray-300 text-sm">
        <option value="ONLINE" @selected(($availability ?? 'ONLINE') === 'ONLINE')>Online</option>
        <option value="OFFLINE" @selected(($availability ?? 'ONLINE') === 'OFFLINE')>Offline</option>
    </select>
    <button class="rounded-lg bg-[#173F35] px-3 py-2 text-xs font-semibold text-white">Update</button>
</form>

@if(($hubTransferAssignments ?? collect())->isNotEmpty())
    <section class="mb-5 rounded-xl border border-[#DDE6E1] bg-white p-4">
        <h2 class="font-semibold text-[#173F35]">Pending Hub-Transfer Assignments</h2>
        <div class="mt-3 space-y-3">
            @foreach($hubTransferAssignments as $assignment)
                <article class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#E5ECE8] p-3">
                    <div><p class="text-sm font-semibold">{{ $assignment->shipment?->sellerOrder?->order?->order_number }} · {{ $assignment->shipment?->tracking_code }}</p><p class="text-xs text-[#617169]">{{ $assignment->originHub?->name ?? 'Main Sorting Center' }} → {{ $assignment->destinationHub?->name ?? 'Destination hub unavailable' }} · {{ $assignment->status }}</p><p class="text-xs text-[#617169]">Destination: {{ collect([$assignment->shipment?->sellerOrder?->order?->barangay, $assignment->shipment?->sellerOrder?->order?->municipality, $assignment->shipment?->sellerOrder?->order?->province])->filter()->implode(', ') }}</p></div>
                    <a href="{{ route('rider.shipment-scanner', ['tracking_code' => $assignment->shipment?->tracking_code, 'mode' => 'hub_transfer_dispatch']) }}" class="rounded-lg bg-[#1F6F5B] px-4 py-2 text-xs font-semibold text-white">{{ $assignment->status === 'ACCEPTED' ? 'Scan to Dispatch' : 'Scan to Accept Transfer' }}</a>
                </article>
            @endforeach
        </div>
    </section>
@endif

@if(($returnPickupAssignments ?? collect())->isNotEmpty())
    <section class="mb-5 rounded-xl border border-[#DDE6E1] bg-white p-4">
        <h2 class="font-semibold text-[#173F35]">Return Pickup Assignments</h2>
        <div class="mt-3 space-y-3">
            @foreach($returnPickupAssignments as $assignment)
                @php $return = $assignment->request; @endphp
                <article class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#E5ECE8] p-3">
                    <div><p class="text-sm font-semibold">RETURN PICKUP · {{ $return?->workflow?->return_reference }}</p><p class="text-xs text-[#617169]">{{ $return?->item?->product_name }} × {{ $return?->quantity }} · {{ $return?->workflow?->returnHub?->name }}</p><p class="text-xs text-[#617169]">Seller destination: {{ $return?->workflow?->return_address }}</p></div>
                    <div class="flex flex-wrap gap-2">
                        <a class="rounded border border-[#1F6F5B] px-3 py-2 text-xs font-semibold text-[#1F6F5B]" href="{{ route('return-refunds.waybill',$return) }}">Waybill</a>
                        @if($assignment->status==='ASSIGNED')
                            <form method="POST" action="{{ route('rider.return-pickups.respond',$assignment) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="ACCEPT"><button class="rounded bg-[#1F6F5B] px-3 py-2 text-xs font-semibold text-white">Accept</button></form>
                            <form method="POST" action="{{ route('rider.return-pickups.respond',$assignment) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="DECLINE"><input class="w-28 rounded border px-2 py-1 text-xs" name="reason" required placeholder="Reason"><button class="rounded border px-3 py-2 text-xs">Decline</button></form>
                        @elseif($return?->workflow?->logistics_state==='FOR_PICKUP')
                            <form method="POST" action="{{ route('rider.return-refunds.pickup',$return) }}">@csrf <input class="w-36 rounded border px-2 py-1 text-xs" name="return_reference" required placeholder="Return reference"><button class="rounded bg-[#1F6F5B] px-3 py-2 text-xs font-semibold text-white">Verify pickup</button></form>
                        @elseif($return?->workflow?->logistics_state==='IN_TRANSIT_TO_SELLER')
                            <form method="POST" action="{{ route('rider.return-refunds.deliver',$return) }}">@csrf <button class="rounded bg-[#1F6F5B] px-3 py-2 text-xs font-semibold text-white">Deliver to seller</button></form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif

@php
    /*
    |--------------------------------------------------------------------------
    | RIDER INFORMATION
    |--------------------------------------------------------------------------
    */

    $riderName = $riderName ?? session('logged_in_rider_name', 'SUKI Rider');

    /*
    |--------------------------------------------------------------------------
    | ALL ORDERS
    |--------------------------------------------------------------------------
    */

    $allOrders = collect($orders ?? session('suki_orders', session('orders', [])));

    if (!($allOrders instanceof \Illuminate\Support\Collection)) {
        $allOrders = collect($allOrders);
    }

    /*
    |--------------------------------------------------------------------------
    | AVAILABLE PICKUPS
    |--------------------------------------------------------------------------
    |
    | Orders that are ready for pickup and do not have a rider assigned yet.
    |
    */

    $availablePickups = $allOrders
        ->filter(function ($order) {
            return ($order['status'] ?? '') === 'ready_for_pickup'
                && empty($order['pickup_rider_index']);
        });

    /*
    |--------------------------------------------------------------------------
    | MY DELIVERIES
    |--------------------------------------------------------------------------
    |
    | Only show orders assigned to the currently logged-in rider.
    | Logistics saves the rider_index when assigning a delivery.
    |
    */

    $riderIndex = $riderId ?? session('logged_in_rider_index');

    $myOrders = $allOrders
        ->filter(function ($order) use ($riderIndex, $riderName) {

            $status = strtolower($order['status'] ?? '');
            $pickupStatuses = ['ready_for_pickup', 'picked_up', 'at_sorting_center'];

            if (in_array($status, $pickupStatuses, true) && isset($order['pickup_rider_index'])) {
                return (string) $order['pickup_rider_index'] === (string) $riderIndex;
            }

            if (isset($order['rider_index'])) {
                return (string) $order['rider_index'] === (string) $riderIndex;
            }

            // Fallback for older orders created before rider_index
            return ($order['rider_name'] ?? '') === $riderName;
        });

    /*
    |--------------------------------------------------------------------------
    | STATUS COUNTS
    |--------------------------------------------------------------------------
    */

    $assignedCount = $myOrders
        ->where('status', 'assigned_to_rider')
        ->count();

    $liveTrackedDelivery = $myOrders->first(fn ($order) => in_array(strtolower($order['status'] ?? ''), ['assigned_to_rider', 'out_for_delivery'], true) && !empty($order['shipment_id']));

    $pickedUpCount = $myOrders
        ->where('status', 'picked_up')
        ->count();

    $sortingCount = $myOrders
        ->where('status', 'at_sorting_center')
        ->count();

    $outForDeliveryCount = $myOrders
        ->where('status', 'out_for_delivery')
        ->count();

    $deliveredCount = $myOrders
        ->whereIn('status', ['delivered', 'completed'])
        ->count();
@endphp

@if($liveTrackedDelivery)
    {{-- Location is shared from the delivery map after an explicit tap (no automatic GPS prompt here). --}}
    <a href="{{ route('rider.shipments.map', $liveTrackedDelivery['shipment_id']) }}"
       class="mb-4 flex items-center gap-3 rounded-xl border border-[#BFE3D1] bg-[#EEF8F3] px-4 py-3 text-sm text-[#155244] transition hover:border-[#1F6F5B] hover:shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1F6F5B]">
        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#173F35] text-white" aria-hidden="true"><i data-lucide="navigation" class="h-4 w-4"></i></span>
        <span class="min-w-0 flex-1"><strong class="block">You have an active delivery</strong>Open the delivery map to see the route and share your live location with the customer.</span>
        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
    </a>
@endif

@push('scripts')
<script>
document.querySelectorAll('[data-copy-address]').forEach(button => button.addEventListener('click', async () => {
  try { await navigator.clipboard.writeText(button.dataset.copyAddress); button.textContent = 'Address copied'; }
  catch (_) { button.textContent = 'Copy unavailable'; }
}));
</script>
@endpush


{{-- ============================================================
     PAGE HEADER
============================================================ --}}

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-800">
        My Deliveries
    </h1>

    <p class="mt-1 text-sm text-gray-500">
        Manage your assigned deliveries and available pickups.
    </p>
</div>


{{-- ============================================================
     STATUS SUMMARY
============================================================ --}}

<div class="grid grid-cols-2 gap-4 mb-8 md:grid-cols-5">

    <div class="p-4 bg-white border border-gray-100 rounded-xl shadow-sm">
        <p class="text-xs text-gray-500">Assigned</p>
        <p class="mt-1 text-2xl font-bold text-gray-800">
            {{ $assignedCount }}
        </p>
    </div>

    <div class="p-4 bg-white border border-gray-100 rounded-xl shadow-sm">
        <p class="text-xs text-gray-500">Picked Up</p>
        <p class="mt-1 text-2xl font-bold text-gray-800">
            {{ $pickedUpCount }}
        </p>
    </div>

    <div class="p-4 bg-white border border-gray-100 rounded-xl shadow-sm">
        <p class="text-xs text-gray-500">Sorting Center</p>
        <p class="mt-1 text-2xl font-bold text-gray-800">
            {{ $sortingCount }}
        </p>
    </div>

    <div class="p-4 bg-white border border-gray-100 rounded-xl shadow-sm">
        <p class="text-xs text-gray-500">Out for Delivery</p>
        <p class="mt-1 text-2xl font-bold text-gray-800">
            {{ $outForDeliveryCount }}
        </p>
    </div>

    <div class="p-4 bg-white border border-gray-100 rounded-xl shadow-sm">
        <p class="text-xs text-gray-500">Delivered</p>
        <p class="mt-1 text-2xl font-bold text-gray-800">
            {{ $deliveredCount }}
        </p>
    </div>

</div>


{{-- ============================================================
     AVAILABLE PICKUPS
============================================================ --}}

<div class="mb-8">

    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-bold text-gray-800">
                Available Pickups
            </h2>

            <p class="text-sm text-gray-500">
                Accept a delivery that is waiting for a rider.
            </p>
        </div>

        <span class="px-3 py-1 text-xs font-semibold text-green-700 bg-green-100 rounded-full">
            {{ $availablePickups->count() }} Available
        </span>
    </div>


    @if ($availablePickups->count())

        <div class="space-y-4">

            @foreach ($availablePickups as $order)

                @php
                    $orderId = $order['id'] ?? $loop->index;
                @endphp

                <div class="p-5 bg-white border border-gray-100 rounded-xl shadow-sm">

                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="font-bold text-gray-800">
                                    Order #{{ $order['order_number'] ?? $orderId }}
                                </h3>

                                <span class="px-2 py-1 text-xs font-medium text-yellow-700 bg-yellow-100 rounded-full">
                                    Ready for Pickup
                                </span>
                            </div>

                            <p class="mt-2 text-sm text-gray-500">
                                {{ $order['customer_name'] ?? 'Customer' }}
                            </p>

                            @if (!empty($order['address']))
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $order['address'] }}
                                </p>
                            @endif
                        </div>


                        {{-- Accept Pickup --}}

                        <form
                            method="POST"
                            action="{{ ($order['source'] ?? 'session') === 'database'
                                ? route('rider.database.pickup.accept', $orderId)
                                : route('rider.pickup.accept', $orderId) }}"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#1F6F5B] rounded-lg hover:bg-[#155244] transition md:w-auto"
                            >
                                Accept Pickup
                            </button>
                        </form>

                    </div>

                </div>

            @endforeach

        </div>

    @else

        <div class="p-8 text-center bg-white border border-gray-100 rounded-xl">

            <div class="flex items-center justify-center w-14 h-14 mx-auto mb-3 rounded-full bg-gray-100">
                <svg
                    class="w-7 h-7 text-gray-400"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0H4"
                    />
                </svg>
            </div>

            <h3 class="font-semibold text-gray-700">
                No available pickups
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                There are currently no orders waiting for a rider.
            </p>

        </div>

    @endif

</div>


{{-- ============================================================
     MY ASSIGNED DELIVERIES
============================================================ --}}

<div>

    <div class="mb-4">
        <h2 class="text-lg font-bold text-gray-800">
            My Assigned Deliveries
        </h2>

        <p class="text-sm text-gray-500">
            Track and update your current deliveries.
        </p>
    </div>


    @if ($myOrders->count())

        <div class="space-y-4">

            @foreach ($myOrders as $order)

                @php
                    $orderId = $order['id'] ?? $loop->index;
                    $status = $order['status'] ?? 'assigned_to_rider';

                    $statusLabels = [
                        'assigned_to_rider' => 'Assigned to Rider',
                        'ready_for_pickup' => !empty($order['pickup_accepted_at']) ? 'Pickup Accepted' : 'Pickup Assigned',
                        'picked_up' => 'Picked Up',
                        'at_sorting_center' => 'At Sorting Center',
                        'out_for_delivery' => 'Out for Delivery',
                        'delivered' => 'Delivered',
                        'completed' => 'Completed',
                    ];

                    $statusLabel = $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status));
                @endphp


                <div class="p-5 bg-white border border-gray-100 rounded-xl shadow-sm">

                    <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">

                        {{-- Order Details --}}

                        <div class="flex-1">

                            <div class="flex flex-wrap items-center gap-2">

                                <h3 class="font-bold text-gray-800">
                                    Order #{{ $order['order_number'] ?? $orderId }}
                                </h3>

                                <span class="px-2.5 py-1 text-xs font-semibold text-green-700 bg-green-100 rounded-full">
                                    {{ $statusLabel }}
                                </span>

                            </div>


                            <div class="mt-3 space-y-1">

                                <p class="text-sm text-gray-600">
                                    <span class="font-medium">Customer:</span>
                                    {{ $order['customer_name'] ?? 'Customer' }}
                                </p>

                                @if (!empty($order['address']))
                                    <p class="text-sm text-gray-600">
                                        <span class="font-medium">Address:</span>
                                        {{ $order['address'] }}
                                    </p>
                                    <div class="flex flex-wrap items-center gap-3">
                                        <button type="button" data-copy-address="{{ $order['navigation_address'] ?? $order['address'] }}" class="text-xs font-semibold text-[#1F6F5B] underline">Copy address for navigation</button>
                                        @if(!empty($order['shipment_id']) && in_array($status, ['assigned_to_rider', 'out_for_delivery', 'ready_for_pickup', 'picked_up'], true))
                                            <a href="{{ route('rider.shipments.map', $order['shipment_id']) }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#173F35] underline"><i data-lucide="map" class="h-3.5 w-3.5" aria-hidden="true"></i>Open map</a>
                                        @endif
                                    </div>
                                @endif
                                @if(in_array($status, ['ready_for_pickup', 'picked_up'], true) && !empty($order['pickup_address']))
                                    <p class="mt-2 text-sm text-gray-600"><span class="font-medium">Pickup:</span> {{ $order['pickup_address'] }}</p>
                                    <button type="button" data-copy-address="{{ $order['pickup_address'] }}" class="text-xs font-semibold text-[#1F6F5B] underline">Copy pickup address</button>
                                @endif

                                @if (isset($order['total']))
                                    <p class="text-sm text-gray-600">
                                        <span class="font-medium">{{ ($order['source'] ?? '') === 'database' ? (($order['payment_method'] ?? '') === 'cod' ? 'Shipment COD due:' : 'Subtotal + shipping (before discounts):') : 'Total:' }}</span>
                                        ₱{{ number_format((float) $order['total'], 2) }}
                                    </p>
                                @endif

                            </div>

                        </div>


                        {{-- Status Action --}}

                        <div class="w-full lg:w-auto">

                            @if ($status === 'ready_for_pickup' && ($order['source'] ?? '') === 'database' && empty($order['pickup_accepted_at']))

                                <form method="POST" action="{{ route('rider.database.pickup.accept', $orderId) }}" class="mb-2">
                                    @csrf
                                    <button type="submit" class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#1F6F5B] rounded-lg hover:bg-[#155244] transition lg:w-auto">
                                        Accept Pickup
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('rider.database.pickup.decline', $orderId) }}" onsubmit="return confirm('Decline this assigned pickup?');">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg border border-red-200 px-4 py-2 text-xs font-semibold text-red-700">Decline Pickup</button>
                                </form>

                            @elseif ($status === 'ready_for_pickup')
                                @if(($order['source'] ?? '') === 'database')
                                    <a href="{{ route('rider.shipment-scanner', !empty($order['tracking_code']) ? ['tracking_code' => $order['tracking_code'], 'mode' => 'pickup'] : ['mode' => 'pickup']) }}" class="inline-flex w-full items-center justify-center rounded-lg bg-[#1F6F5B] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#155244] lg:w-auto">
                                        Scan to Confirm Collection
                                    </a>
                                @else
                                <form method="POST" action="{{ ($order['source'] ?? 'session') === 'database'
                                    ? route('rider.database.order.status', $orderId)
                                    : route('rider.order.status', $orderId) }}">
                                    @csrf
                                    <input type="hidden" name="status" value="picked_up">
                                    <button type="submit" class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#1F6F5B] rounded-lg hover:bg-[#155244] transition lg:w-auto">
                                        Confirm Parcel Collection
                                    </button>
                                </form>
                                @endif
                            @elseif ($status === 'assigned_to_rider')

                                @if(($order['source'] ?? '') === 'database' && empty($order['delivery_accepted_at']))
                                    <form method="POST" action="{{ route('rider.database.delivery.accept', $orderId) }}" class="mb-2">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg border border-[#1F6F5B] px-4 py-2 text-sm font-semibold text-[#1F6F5B]">Accept Delivery</button>
                                    </form>
                                    <form method="POST" action="{{ route('rider.database.delivery.decline', $orderId) }}" class="mb-2" onsubmit="return confirm('Decline this delivery assignment?');">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700">Decline Delivery</button>
                                    </form>
                                @endif

                                @if(($order['source'] ?? '') !== 'database' || !empty($order['delivery_accepted_at']))
                                    @if(($order['source'] ?? '') === 'database')
                                        <a href="{{ route('rider.shipment-scanner', !empty($order['tracking_code']) ? ['tracking_code' => $order['tracking_code'], 'mode' => 'last_mile_dispatch'] : ['mode' => 'last_mile_dispatch']) }}" class="inline-flex w-full items-center justify-center rounded-lg bg-[#1F6F5B] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#155244] lg:w-auto">
                                            Scan to Start Delivery
                                        </a>
                                    @else
                                    <form
                                        method="POST"
                                        action="{{ ($order['source'] ?? 'session') === 'database'
                                            ? route('rider.database.order.status', $orderId)
                                            : route('rider.order.status', $orderId) }}"
                                    >
                                        @csrf

                                        <input
                                            type="hidden"
                                            name="status"
                                            value="out_for_delivery"
                                        >

                                        <button
                                            type="submit"
                                            class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#1F6F5B] rounded-lg hover:bg-[#155244] transition lg:w-auto"
                                        >
                                            Mark Out for Delivery
                                        </button>
                                    </form>
                                    @endif
                                @endif


                            @elseif ($status === 'picked_up')
                                @if(($order['source'] ?? '') === 'database')
                                    <a href="{{ route('rider.shipment-scanner', !empty($order['tracking_code']) ? ['tracking_code' => $order['tracking_code'], 'mode' => 'sorting_center_arrival'] : ['mode' => 'sorting_center_arrival']) }}" class="inline-flex w-full items-center justify-center rounded-lg bg-[#1F6F5B] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#155244] lg:w-auto">
                                        Scan Arrival at Sorting Center
                                    </a>
                                @else
                                <form
                                    method="POST"
                                    action="{{ ($order['source'] ?? 'session') === 'database'
                                        ? route('rider.database.order.status', $orderId)
                                        : route('rider.order.status', $orderId) }}"
                                >
                                    @csrf

                                    <input
                                        type="hidden"
                                        name="status"
                                        value="at_sorting_center"
                                    >

                                    <button
                                        type="submit"
                                        class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#1F6F5B] rounded-lg hover:bg-[#155244] transition lg:w-auto"
                                    >
                                        Send to Sorting Center
                                    </button>
                                </form>
                                @endif

                            @elseif ($status === 'at_sorting_center')

                                <span class="inline-flex px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg">
                                    Processing at Sorting Center
                                </span>


                            @elseif ($status === 'out_for_delivery')

                                <form
                                    method="POST"
                                    enctype="multipart/form-data"
                                    data-delivery-completion
                                    data-order="{{ $order['order_number'] ?? $orderId }}"
                                    data-buyer="{{ $order['customer_name'] ?? $order['shipping_address']['name'] ?? 'Not recorded' }}"
                                    data-cod-required="{{ ($order['payment_method'] ?? '') === 'cod' ? 'true' : 'false' }}"
                                    data-cod-amount="{{ isset($order['cod_amount_minor']) ? '₱'.number_format($order['cod_amount_minor'] / 100, 2) : 'Not recorded' }}"
                                    action="{{ ($order['source'] ?? 'session') === 'database'
                                        ? route('rider.database.order.status', $orderId)
                                        : route('rider.order.status', $orderId) }}"
                                >
                                    @csrf

                                    <input
                                        type="hidden"
                                        name="status"
                                        value="delivered"
                                    >

                                    @if(($order['source'] ?? '') === 'database')
                                        @include('rider.delivery-proof-upload', ['proofId' => 'delivery-proof-'.$orderId])
                                        <input name="received_by" required maxlength="150" placeholder="Received by" class="mb-2 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                                        <input name="delivery_note" maxlength="1000" placeholder="Delivery note (optional)" class="mb-2 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                                        @if(($order['payment_method'] ?? '') === 'cod')
                                            <label class="mb-3 block text-sm"><input type="checkbox" name="cod_collected" value="1" required> COD collected: ₱{{ number_format($order['cod_amount_minor'] / 100, 2) }}</label>
                                        @else
                                            <p class="mb-3 text-sm">No COD collection required.</p>
                                        @endif
                                    @endif

                                    <button
                                        type="submit"
                                        class="w-full px-5 py-2.5 text-sm font-semibold text-white bg-[#1F6F5B] rounded-lg hover:bg-[#155244] transition lg:w-auto"
                                    >
                                        Mark as Delivered
                                    </button>
                                </form>

                                @if (($order['source'] ?? 'session') === 'database')
                                    <form method="POST" action="{{ route('rider.database.delivery.failed', $orderId) }}" class="mt-2 flex gap-2">
                                        @csrf
                                        <select name="failure_reason" required class="rounded-lg border border-gray-200 px-3 py-2 text-xs"><option value="">Select failure reason</option><option value="buyer_unavailable">Buyer unavailable</option><option value="buyer_unreachable">Buyer unreachable</option><option value="incorrect_address">Incorrect/incomplete address</option><option value="access_issue">Delivery access issue</option><option value="buyer_requested_reschedule">Buyer requested reschedule</option><option value="buyer_refused">Buyer refused delivery</option><option value="other">Other</option></select>
                                        <input name="failure_notes" maxlength="1000" placeholder="Notes (required for Other)" class="rounded-lg border border-gray-200 px-3 py-2 text-xs">
                                        <button type="submit" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white">Record Failure</button>
                                    </form>
                                    <form method="POST" action="{{ route('rider.database.delivery.issue', $orderId) }}" class="mt-2 grid gap-2">
                                        @csrf
                                        <select name="issue_category" required class="rounded-lg border border-gray-200 px-3 py-2 text-xs"><option value="">Report delivery issue</option><option value="buyer_unreachable">Buyer unreachable</option><option value="wrong_or_incomplete_address">Wrong or incomplete address</option><option value="damaged_parcel">Damaged parcel</option><option value="other">Other</option></select>
                                        <input name="issue_details" maxlength="1000" placeholder="Details (optional)" class="rounded-lg border border-gray-200 px-3 py-2 text-xs">
                                        <button type="submit" class="rounded-lg border border-amber-300 px-3 py-2 text-xs font-semibold text-amber-800">Save Issue Report</button>
                                    </form>
                                @endif


                            @elseif ($status === 'delivered')

                                <span class="inline-flex px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg">
                                    Awaiting Buyer Confirmation
                                </span>


                            @elseif ($status === 'completed')

                                <span class="inline-flex px-4 py-2 text-sm font-semibold text-green-700 bg-green-100 rounded-lg">
                                    Delivery Completed
                                </span>

                            @endif

                            @if (($order['source'] ?? 'session') === 'database')
                                <form method="POST" action="{{ route('rider.messages.context.shipment.store', $orderId) }}" class="mt-2 inline-flex w-full lg:w-auto">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg border border-[#1F6F5B] px-4 py-2 text-sm font-semibold text-[#1F6F5B] hover:bg-[#F6F9F7]">Message Support</button>
                                </form>
                                <a href="{{ route('rider.complaints.create', $orderId) }}" class="mt-2 inline-flex w-full items-center justify-center rounded-lg border border-[#DCE5E0] px-4 py-2 text-sm font-semibold text-[#1F6F5B] hover:bg-[#F6F9F7] lg:w-auto">Submit Complaint</a>
                            @endif

                        </div>

                    </div>

                </div>

            @endforeach

        </div>

    @else

        <div class="p-8 text-center bg-white border border-gray-100 rounded-xl">

            <h3 class="font-semibold text-gray-700">
                No assigned deliveries
            </h3>

            <p class="mt-1 text-sm text-gray-500">
                Your accepted deliveries will appear here.
            </p>

        </div>

    @endif

</div>

@include('rider.delivery-proof-upload-script')
@include('rider.delivery-completion-dialog')
@endsection
