<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $complaint->reference }} - SUKI</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F6F9F7] text-gray-800">
@php
    $cmpLabel = 'text-[11px] font-semibold uppercase tracking-wide text-gray-500';
    $statusText = str(strtolower($complaint->status->value))->replace('_', ' ')->headline();
@endphp
<main class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
    <a href="{{ route('complaints.mine.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-[#1F6F5B] hover:text-[#173F35] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1F6F5B]">&larr; My complaints</a>

    <x-ui.page-hero eyebrow="Complaint" :title="$complaint->reference" :lucide="false">
        <x-slot:badges>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-1.5 text-xs font-bold text-[#173F35] shadow-sm"><span aria-hidden="true" class="h-2 w-2 rounded-full {{ $complaint->status->isTerminal() ? 'bg-slate-400' : 'bg-amber-500' }}"></span>{{ $statusText }}</span>
        </x-slot:badges>
        <x-slot:meta>
            <span>{{ str(strtolower($complaint->category->value))->replace('_', ' ')->headline() }} &middot; {{ \App\Support\ManilaTime::format($complaint->created_at) }} PHT</span>
        </x-slot:meta>
        @if($complaint->assigned_to)
            <x-slot:actions>
                <form method="POST" action="{{ route('complaints.messages.context.store', $complaint) }}">@csrf<button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-xs font-semibold text-[#173F35] shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:w-auto">Message Admin</button></form>
            </x-slot:actions>
        @endif
    </x-ui.page-hero>

    @if(session('success'))<div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
        <div class="space-y-6">
            <section class="rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-[#173F35]">Complaint</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="{{ $cmpLabel }}">Order</dt><dd class="mt-1 font-semibold text-[#173F35]">{{ $complaint->order->order_number ?? 'Not linked' }}</dd></div>
                    <div><dt class="{{ $cmpLabel }}">Current ERP status</dt><dd class="mt-1 font-semibold text-[#173F35]">{{ $complaint->order->status ?? 'N/A' }}</dd></div>
                    <div><dt class="{{ $cmpLabel }}">Store</dt><dd class="mt-1 font-semibold text-[#173F35]">{{ $complaint->seller->name ?? 'Not linked' }}</dd></div>
                    <div><dt class="{{ $cmpLabel }}">Product</dt><dd class="mt-1 font-semibold text-[#173F35]">{{ $complaint->product->name ?? 'Not linked' }}</dd></div>
                    <div><dt class="{{ $cmpLabel }}">Shipment</dt><dd class="mt-1 font-semibold text-[#173F35]">{{ $complaint->shipment->tracking_code ?? 'Not linked' }}</dd></div>
                    <div><dt class="{{ $cmpLabel }}">Payment</dt><dd class="mt-1 font-semibold text-[#173F35]">{{ $complaint->order->payment_status ?? 'N/A' }}</dd></div>
                </dl>
                <div class="mt-5 border-t border-[#EDF1EF] pt-5"><div class="{{ $cmpLabel }}">Subject</div><p class="mt-2 font-semibold text-[#173F35]">{{ $complaint->subject }}</p></div>
                <div class="mt-5"><div class="{{ $cmpLabel }}">Description</div><p class="mt-2 whitespace-pre-line rounded-xl border border-[#E7EDE9] bg-[#F6F9F7] p-4 text-sm leading-6 text-gray-700">{{ $complaint->description }}</p></div>
            </section>

            <section class="rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-[#173F35]">Status history</h2>
                <p class="mt-1 text-xs text-gray-500">Administrative notes and assignments are private.</p>
                <ol class="mt-5 space-y-5">
                    @forelse($complaint->events as $event)
                        <li class="relative flex gap-4">
                            @unless($loop->last)<span aria-hidden="true" class="absolute left-[7px] top-5 h-[calc(100%+0.5rem)] w-0.5 bg-[#DCE5E0]"></span>@endunless
                            <span aria-hidden="true" class="relative z-10 mt-1 h-4 w-4 shrink-0 rounded-full bg-[#2E8B6F] ring-4 ring-[#E8F5EF]"></span>
                            <div class="min-w-0 text-sm">
                                <div class="font-semibold text-[#173F35]">{{ str(strtolower($event->action))->replace('_', ' ')->headline() }}</div>
                                <div class="mt-0.5 text-xs text-gray-500">{{ \App\Support\ManilaTime::format($event->created_at) }} PHT</div>
                                @if($event->previous_status || $event->new_status)<p class="mt-1 text-gray-700">{{ $event->previous_status?->value ?? 'New' }} &rarr; {{ $event->new_status?->value ?? 'No status change' }}</p>@endif
                                @if($event->waiting_on)<p class="mt-1 inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Waiting for {{ str(strtolower($event->waiting_on->value))->replace('_', ' ')->headline() }}</p>@endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">No history recorded.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        <section class="self-start rounded-2xl border border-[#DCE5E0] bg-white p-6 shadow-sm lg:sticky lg:top-6">
            <h2 class="text-lg font-bold text-[#173F35]">My evidence</h2>
            <p class="mt-1 text-xs text-gray-500">Only you and administrators can access evidence you upload.</p>
            <div class="mt-4 space-y-3">
                @forelse($complaint->evidence as $evidence)
                    <div class="rounded-xl border border-[#E3EAE6] bg-[#F6F9F7] p-4">
                        <div class="break-words font-semibold text-[#173F35]">{{ $evidence->original_name }}</div>
                        <div class="mt-1 text-xs text-gray-500">{{ $evidence->mime_type }} &middot; {{ number_format($evidence->size / 1024, 1) }} KB</div>
                        @if($evidence->description)<p class="mt-2 text-sm text-gray-700">{{ $evidence->description }}</p>@endif
                        <div class="mt-3 flex gap-2 text-sm"><a href="{{ route('complaints.evidence.show', [$complaint, $evidence]) }}" target="_blank" rel="noopener" class="rounded-lg border border-[#1F6F5B]/40 bg-white px-3 py-1.5 font-semibold text-[#1F6F5B] hover:bg-[#F2FBF6]">View</a><a href="{{ route('complaints.evidence.download', [$complaint, $evidence]) }}" class="rounded-lg border border-[#1F6F5B]/40 bg-white px-3 py-1.5 font-semibold text-[#1F6F5B] hover:bg-[#F2FBF6]">Download</a></div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-[#C9D8D0] p-4 text-center text-sm text-gray-500">No evidence uploaded.</p>
                @endforelse
            </div>
            @if(!$complaint->status->isTerminal())<form method="POST" enctype="multipart/form-data" action="{{ route('complaints.evidence.store', $complaint) }}" class="mt-5 space-y-3 border-t border-[#E7EDE9] pt-5">@csrf<input type="file" name="evidence" required accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full rounded-xl border border-dashed border-[#C9D8D0] bg-[#F6F9F7] p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-[#1F6F5B] file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white"><input name="description" maxlength="1000" placeholder="Evidence description (optional)" class="w-full rounded-xl border border-[#DCE5E0] px-3 py-2 text-sm focus:border-[#1F6F5B] focus:outline-none focus:ring-2 focus:ring-[#1F6F5B]/20"><p class="text-xs text-gray-500">JPG, PNG, WebP, or PDF. Maximum 10 MB. Stored privately.</p><button class="w-full rounded-xl bg-[#173F35] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#10302A] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#173F35]">Upload evidence</button></form>@else<div class="mt-5 rounded-xl bg-[#F6F9F7] p-4 text-sm text-gray-600">Evidence uploads are closed for this complaint.</div>@endif
        </section>
    </div>
</main>
</body>
</html>
