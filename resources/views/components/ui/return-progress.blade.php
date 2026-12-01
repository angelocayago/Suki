{{--
    Display-only progress for a return/refund request, derived from the request status,
    seller_recommendation, workflow logistics_state / inspected_at and pickup events. Writes nothing.
    - historical=true: only "Submitted" and the final status.
    - Refund only, or a Return with no pickup workflow row, or a closed Return with no pickup
      activity (e.g. approved before the pickup flow existed): compact Submitted → Seller decision → Refund outcome.
    - Return with a pickup workflow: full 7-step pickup → hub → inspection flow.
--}}
@props(['request', 'workflow' => null, 'historical' => false])
@php
    $status = (string) $request->status;
    $approved = $status === 'ADMIN_APPROVED';
    $rejected = $status === 'ADMIN_REJECTED';
    $closed = $approved || $rejected;
    $sellerSaidYes = $request->seller_recommendation === 'APPROVE';
    $pickupEvents = ['RETURN_AUTHORIZED', 'RETURN_PICKUP_QUEUED', 'RETURN_PICKUP_ASSIGNED', 'RETURN_PICKUP_ACCEPTED', 'PICKED_UP', 'RECEIVED_AT_RETURN_HUB', 'IN_TRANSIT_TO_SELLER', 'DELIVERED_TO_SELLER', 'RECEIVED_BY_SELLER', 'INSPECTED'];
    // A pending Return with a workflow row still expects a pickup; a closed one counts only with real pickup activity.
    $hasPickupFlow = $workflow !== null && (
        ! $closed
        || filled($workflow->logistics_state) || filled($workflow->return_reference) || $workflow->inspected_at
        || $status === 'RETURN_AUTHORIZED'
        || $request->events->pluck('action')->intersect($pickupEvents)->isNotEmpty()
    );
    $steps = [['label' => 'Submitted', 'icon' => 'send', 'state' => 'done', 'note' => \App\Support\ManilaTime::format($request->created_at, 'M j, Y')]];

    if ($historical || ! in_array($request->type, ['RETURN', 'REFUND'], true)) {
        $steps[] = ['label' => $request->statusLabel(), 'icon' => 'flag', 'state' => $approved ? 'done' : ($rejected ? 'failed' : 'current'), 'note' => $closed ? 'Final status' : 'Awaiting decision'];
    } elseif ($request->type === 'REFUND') {
        $steps[] = [
            'label' => $approved ? 'Seller approved' : ($rejected ? 'Seller rejected' : 'Seller decision'),
            'icon' => 'scale',
            'state' => $approved ? 'done' : ($rejected ? 'failed' : 'current'),
            'note' => $approved ? 'Refund approved' : ($rejected ? 'Refund rejected' : null),
        ];
    } elseif (! $hasPickupFlow) {
        $steps[] = [
            'label' => $rejected ? 'Seller rejected' : ($approved || $sellerSaidYes ? 'Seller approved' : 'Seller decision'),
            'icon' => 'badge-check',
            'state' => $rejected ? 'failed' : ($approved || $sellerSaidYes ? 'done' : 'current'),
        ];
        $steps[] = [
            'label' => $rejected ? 'Refund rejected' : 'Refund approved',
            'icon' => 'banknote',
            'state' => $approved ? 'done' : ($rejected ? 'failed' : ($sellerSaidYes ? 'current' : 'upcoming')),
        ];
    } else {
        $order = ['FOR_PICKUP' => 0, 'AWAITING_BUYER_DROPOFF' => 0, 'PICKED_UP' => 1, 'RECEIVED_AT_RETURN_HUB' => 2, 'IN_TRANSIT_TO_SELLER' => 2, 'DELIVERED_TO_SELLER' => 3, 'RECEIVED_BY_SELLER' => 3, 'INSPECTED' => 4];
        $reached = $order[(string) $workflow?->logistics_state] ?? -1;
        $inspected = (bool) $workflow?->inspected_at || $reached >= 4;
        $sellerApproved = $sellerSaidYes || $status === 'RETURN_AUTHORIZED' || $reached >= 0 || $inspected;
        $rejectedAtReview = $rejected && ! $sellerApproved;
        $rejectedAtInspection = $rejected && $inspected;

        $flow = [
            ['label' => 'Seller approved', 'icon' => 'badge-check', 'done' => $sellerApproved],
            ['label' => 'Pickup', 'icon' => 'truck', 'done' => $reached >= 1 || $inspected],
            ['label' => 'At hub', 'icon' => 'warehouse', 'done' => $reached >= 2 || $inspected],
            ['label' => 'Delivered to Seller', 'icon' => 'store', 'done' => $reached >= 3 || $inspected],
            ['label' => 'Inspected', 'icon' => 'scan-search', 'done' => $inspected],
            ['label' => $rejected ? 'Refund rejected' : 'Refund approved', 'icon' => 'banknote', 'done' => $approved],
        ];
        $currentAssigned = false;
        foreach ($flow as $index => $step) {
            if ($step['done']) { $state = 'done'; }
            elseif ($rejectedAtReview && $index === 0) { $state = 'failed'; $step['label'] = 'Seller rejected'; }
            elseif ($rejectedAtInspection && $index === 5) { $state = 'failed'; }
            elseif (! $closed && ! $currentAssigned) { $state = 'current'; $currentAssigned = true; }
            else { $state = 'upcoming'; }
            $steps[] = ['label' => $step['label'], 'icon' => $step['icon'], 'state' => $state];
        }
    }
@endphp
<x-ui.stepper :steps="$steps" label="Return / refund progress" data-progress-variant="{{ count($steps) > 3 ? 'full' : 'compact' }}" {{ $attributes }} />
