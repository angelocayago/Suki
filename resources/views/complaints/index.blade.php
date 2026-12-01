<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Complaints - SUKI</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F6F9F7] text-gray-800">
@php
    $portalRoute = match (true) {
        auth()->user()->isSeller() => 'seller.dashboard',
        auth()->user()->isRider() => 'rider.dashboard',
        auth()->user()->isLogistics() => 'logistics.dashboard',
        default => 'buyer.home',
    };
@endphp
<main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6">
    <x-ui.page-hero eyebrow="Support" title="My Complaints" subtitle="Complaints you submitted for marketplace transactions." :lucide="false">
        <x-slot:actions>
            <a href="{{ route($portalRoute) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#173F35] shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto"><span aria-hidden="true">&larr;</span>Return to portal</a>
        </x-slot:actions>
    </x-ui.page-hero>

    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif

    <div class="overflow-hidden rounded-2xl border border-[#DCE5E0] bg-white shadow-sm">
        @if($complaints->count())
            <ul class="divide-y divide-[#EDF1EF]">
                @foreach($complaints as $complaint)
                    <li class="flex flex-col gap-4 p-5 transition hover:bg-[#F6F9F7] sm:flex-row sm:items-center">
                        <span aria-hidden="true" class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M12 7v4M12 14h.01"/></svg></span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-[#173F35]">{{ $complaint->reference }}</span>
                                <x-ui.status-badge :status="$complaint->status->value" :lucide="false" size="sm">{{ str(strtolower($complaint->status->value))->replace('_', ' ')->headline() }}</x-ui.status-badge>
                            </div>
                            <p class="mt-1 truncate text-sm text-gray-600">{{ $complaint->subject }}</p>
                            <dl class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-gray-500">
                                <div class="flex gap-1"><dt class="font-semibold uppercase tracking-wide">Order</dt><dd>{{ $complaint->order->order_number ?? 'Not linked' }}</dd></div>
                                <div class="flex gap-1"><dt class="font-semibold uppercase tracking-wide">Evidence</dt><dd>{{ $complaint->evidence_count }}</dd></div>
                                <div class="flex gap-1"><dt class="font-semibold uppercase tracking-wide">Created</dt><dd>{{ \App\Support\ManilaTime::format($complaint->created_at, 'M d, Y') }}</dd></div>
                            </dl>
                        </div>
                        <a href="{{ route('complaints.mine.show', $complaint) }}" class="inline-flex items-center justify-center gap-1 rounded-xl border border-[#1F6F5B]/40 px-4 py-2 text-sm font-semibold text-[#1F6F5B] transition hover:border-[#1F6F5B] hover:bg-[#F2FBF6] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]">View<span aria-hidden="true">&rarr;</span></a>
                    </li>
                @endforeach
            </ul>
        @else
            <x-ui.empty-state :lucide="false" class="rounded-none border-0" title="You have not submitted any complaints." message="If something goes wrong with an order, you can file a complaint from the order or return page." />
        @endif
        <div class="border-t border-[#E7EDE9] px-5 py-4">{{ $complaints->links() }}</div>
    </div>
</main>
</body>
</html>
