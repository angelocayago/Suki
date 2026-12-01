{{--
    Request history for a return/refund. Maps event codes to readable labels; the original
    code stays visible as a small chip. Unknown codes fall back to title case.
--}}
@props(['events'])
@php
    $labels = [
        'SUBMITTED' => ['Request submitted', 'brand'],
        'SELLER_RESPONDED' => ['Seller responded', 'brand'],
        'EVIDENCE_REQUESTED' => ['More evidence requested', 'warning'],
        'ESCALATED' => ['Escalated for review', 'warning'],
        'RETURN_AUTHORIZED' => ['Return authorized by Seller', 'success'],
        'RETURN_PICKUP_QUEUED' => ['Pickup queued', 'brand'],
        'RETURN_PICKUP_ASSIGNED' => ['Rider assigned for pickup', 'brand'],
        'RETURN_PICKUP_ACCEPTED' => ['Rider accepted the pickup', 'brand'],
        'RETURN_PICKUP_DECLINED' => ['Rider declined the pickup', 'warning'],
        'PICKED_UP' => ['Item picked up', 'brand'],
        'RECEIVED_AT_RETURN_HUB' => ['Received at return hub', 'brand'],
        'IN_TRANSIT_TO_SELLER' => ['In transit to Seller', 'brand'],
        'DELIVERED_TO_SELLER' => ['Delivered to Seller', 'brand'],
        'RECEIVED_BY_SELLER' => ['Received by Seller', 'brand'],
        'RETURN_DETAILS_SUBMITTED' => ['Return parcel details submitted', 'brand'],
        'RETURN_SHIPPED' => ['Return parcel shipped', 'brand'],
        'RETURN_RECEIVED' => ['Returned parcel received', 'brand'],
        'INSPECTED' => ['Item inspected', 'brand'],
        'SELLER_APPROVED' => ['Approved by Seller', 'success'],
        'SELLER_REJECTED' => ['Rejected by Seller', 'danger'],
        'ADMIN_APPROVED' => ['Approved (historical review)', 'success'],
        'ADMIN_REJECTED' => ['Rejected (historical review)', 'danger'],
        'COD_REFUND_PAID' => ['COD refund recorded as paid', 'success'],
    ];
    $items = collect($events)->map(function ($event) use ($labels) {
        [$title, $tone] = $labels[$event->action] ?? [str((string) $event->action)->lower()->replace('_', ' ')->title()->toString(), 'brand'];
        $time = \App\Support\ManilaTime::format($event->created_at);
        return ['title' => $title, 'code' => $event->action, 'tone' => $tone, 'time' => $time ? $time.' PHT' : null];
    })->all();
@endphp
<x-ui.timeline :items="$items" {{ $attributes }} />
